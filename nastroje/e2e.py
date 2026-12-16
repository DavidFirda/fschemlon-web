"""End-to-end test of the ticket sale on the WordPress test site (demo payments, Stripe webhook, admin)."""
import hashlib, hmac, json, re, subprocess, sys, time
import os
import requests

# Settings: address of the local site, path to WordPress, administrator login. Mail must not really be sent:
# put a mu-plugin that catches wp_mail() into the site and point MAIL_LOG to its log (see the README of nastroje).
BASE = os.environ.get('CHEMLON_BASE', 'http://127.0.0.1:8100')
HERE = os.path.dirname(os.path.abspath(__file__))
MAIL_LOG = os.environ.get('CHEMLON_MAIL_LOG', '/tmp/chemlon-mail.log')
DEBUG_LOG = os.environ.get('CHEMLON_DEBUG_LOG', os.path.join(os.environ.get('CHEMLON_WP', '/var/www/html'), 'wp-content', 'debug.log'))
ADMIN = (os.environ.get('CHEMLON_ADMIN', 'admin'), os.environ.get('CHEMLON_ADMIN_PASS', 'velmi-dlhe-heslo-123'))
ok = 0
fail = 0


def check(name, cond, info=''):
    global ok, fail
    if cond:
        ok += 1
        print('  ok  ', name)
    else:
        fail += 1
        print('  FAIL', name, info)


def wp(code, admin=False, user=None):
    env = dict(os.environ)
    if admin:
        env['WPADMIN'] = '1'
    if user:
        env['WPUSER'] = str(user)
    r = subprocess.run(['php', os.path.join(HERE, 'wp.php'), code], capture_output=True, text=True, env=env)
    return r.stdout.strip().splitlines()[-1] if r.stdout.strip() else r.stderr


concert = json.loads(wp('include ' + json.dumps(os.path.join(HERE, 'make-concert.php')) + ';'))
CID = concert['id']
wp(f'global $wpdb; $wpdb->query("DELETE FROM {{$wpdb->prefix}}chemlon_seat_locks"); $wpdb->query("DELETE FROM {{$wpdb->prefix}}chemlon_order_items"); $wpdb->query("DELETE FROM {{$wpdb->prefix}}chemlon_orders"); $wpdb->query("DELETE FROM {{$wpdb->prefix}}chemlon_seat_states"); $wpdb->query("DELETE FROM {{$wpdb->prefix}}chemlon_codes"); $wpdb->query("DELETE FROM {{$wpdb->prefix}}chemlon_payment_events"); chemlon_update_options(["payment_provider" => "demo", "contact_email" => "info@example.sk"]); $wpdb->query("DELETE FROM {{$wpdb->prefix}}options WHERE option_name LIKE \'%chemlon_r%\'"); echo "reset";')
open(MAIL_LOG, 'w').close()
H = {'Referer': BASE + '/', 'Origin': BASE}
POST = BASE + '/wp-admin/admin-post.php'

print('1. Concert page and seat plan')
s = requests.Session()
r = s.get(concert['url'])
check('concert page 200', r.status_code == 200)
check('seat plan present', 'id="seat-form"' in r.text and r.text.count('class="seat-input"') == 409, r.text.count('class="seat-input"'))
check('blocked seats disabled', 'value="R10-L12" id="s-R10-L12" data-row="10"' in r.text and 'seat seat--blocked' in r.text)
api = s.get(BASE + f'/wp-json/chemlon/v1/miesta/{CID}').json()
check('seat API', api.get('onSale') is True and api['states'].get('R10-L12') == 'blocked', api)

print('2. Gap rule and holding seats')
r = s.post(POST, data={'action': 'chemlon_hold', 'koncert': CID, 'seats[]': ['R8-L5', 'R8-L7']}, headers=H, allow_redirects=False)
check('gap refused', r.status_code == 303 and 'sprava=' in r.headers['Location'], r.headers.get('Location'))
page = s.get(r.headers['Location']).text
check('gap message shown', 'nechali voľné miesto' in page)
r = s.post(POST, data={'action': 'chemlon_hold', 'koncert': CID, 'seats[]': ['R8-L5', 'R8-L6']}, headers={'Referer': 'https://evil.example/'}, allow_redirects=False)
check('foreign referer refused', r.status_code == 403)
r = s.post(POST, data={'action': 'chemlon_hold', 'koncert': CID, 'seats[]': ['R8-L5', 'R8-L6']}, headers=H, allow_redirects=False)
check('hold redirects to checkout', r.status_code == 303 and r.headers['Location'].rstrip('/').endswith('/pokladna'), r.headers.get('Location'))
check('hold cookie set', 'chemlon_hold' in s.cookies)
co = s.get(BASE + '/pokladna/').text
check('checkout shows seats', 'Rad 8, vľavo, miesto 5' in co and 'Rad 8, vľavo, miesto 6' in co)
check('checkout timer', 'id="timer"' in co)
other = requests.get(BASE + f'/wp-json/chemlon/v1/miesta/{CID}').json()
check('seats taken for others', other['states'].get('R8-L5') == 'taken')
mine = s.get(BASE + f'/wp-json/chemlon/v1/miesta/{CID}').json()
check('seats mine for buyer', mine['states'].get('R8-L5') == 'mine')
r2 = requests.post(POST, data={'action': 'chemlon_hold', 'koncert': CID, 'seats[]': ['R8-L6']}, headers=H, allow_redirects=False)
check('double sale impossible', 'sprava=' in r2.headers.get('Location', ''))

print('3. Discount code and validation')
wp('global $wpdb; $wpdb->insert(chemlon_table("codes"), ["code" => "ZLAVA20", "kind" => "percent", "value" => 20, "created_at" => chemlon_now(), "active" => 1, "used_count" => 0]); echo 1;')
items = re.findall(r'name="type\[(\d+)\]"', co)
types = re.findall(r'<option value="(\d+)"', co)
check('ticket type selects', len(items) == 2 and len(types) >= 3, (items, types))
data = {'action': 'chemlon_checkout', 'do': 'code', 'code': 'zlava20', 'name': 'Ján Test', 'email': 'jan@example.sk', 'phone': ''}
data.update({f'type[{i}]': types[0] for i in items})
r = s.post(POST, data=data, headers=H, allow_redirects=False)
co = s.get(r.headers['Location'].split('#')[0]).text
check('code applied', 'ZLAVA20' in co and '19,20' in co, re.findall(r'Spolu na úhradu</dt><dd>([^<]+)', co))
data['do'] = 'pay'
r = s.post(POST, data=data, headers=H, allow_redirects=False)
co = s.get(r.headers['Location'].split('#')[0]).text
check('terms required', 'súhlas s obchodnými podmienkami' in co)

print('4. Payment (test mode) and tickets')
data['terms'] = '1'
r = s.post(POST, data=data, headers=H, allow_redirects=False)
loc = r.headers.get('Location', '')
check('redirect to test payment', 'platba=test' in loc, loc)
pay = s.get(loc).text
token = re.search(r'name="o" value="([^"]+)"', pay).group(1)
check('test payment page', 'Zaplatiť (test)' in pay)
r = s.post(POST, data={'action': 'chemlon_demo_pay', 'o': token, 'do': 'pay'}, headers=H, allow_redirects=False)
order_page = s.get(r.headers['Location']).text
check('order paid', 'Vstupenky sú pripravené' in order_page and 'Zaplatená' in order_page)
check('thank-you message', 'Testovacia platba prebehla' in order_page)
tickets = s.get(BASE + '/objednavka/', params={'o': token, 'vstupenky': 1}).text
check('tickets with QR', tickets.count('data-qr="FSC:') == 2)
check('qrcode script', 'qrcode.js' in tickets)
mails = [json.loads(l) for l in open(MAIL_LOG) if l.strip()]
conf = [m for m in mails if m['subject'].startswith('Vstupenky:')]
check('confirmation e-mail with terms', conf and conf[0]['to'] == 'jan@example.sk' and 'obchodne-podmienky.html' in conf[0]['attachments'], mails)
check('hold cookie cleared', not s.cookies.get('chemlon_hold'))
sold = requests.get(BASE + f'/wp-json/chemlon/v1/miesta/{CID}').json()['states']
check('seats sold', sold.get('R8-L5') == 'taken' and sold.get('R8-L6') == 'taken')

print('5. Check-in at the door')
codes = re.findall(r'data-qr="FSC:([A-Z0-9]+)"', tickets)
res = wp(f'$r = new WP_REST_Request("POST", "/chemlon/v1/vstup"); $r->set_param("code", "FSC:{codes[0]}"); $r->set_param("concert", {CID}); echo json_encode(chemlon_rest_checkin($r)->get_data(), JSON_UNESCAPED_UNICODE);', user=1)
check('valid ticket', '"result":"ok"' in res, res)
res = wp(f'$r = new WP_REST_Request("POST", "/chemlon/v1/vstup"); $r->set_param("code", "{codes[0][:4]} {codes[0][4:8]} {codes[0][8:]}"); $r->set_param("concert", {CID}); echo json_encode(chemlon_rest_checkin($r)->get_data(), JSON_UNESCAPED_UNICODE);', user=1)
check('second scan = used', '"result":"used"' in res, res)
res = wp(f'$r = new WP_REST_Request("POST", "/chemlon/v1/vstup"); $r->set_param("code", "XXXX"); $r->set_param("concert", {CID}); echo json_encode(chemlon_rest_checkin($r)->get_data(), JSON_UNESCAPED_UNICODE);', user=1)
check('unknown code', '"result":"invalid"' in res, res)
r = requests.post(BASE + '/wp-json/chemlon/v1/vstup', data={'code': codes[1], 'concert': CID})
check('check-in needs login', r.status_code in (401, 403), r.status_code)

print('6. Cancellation by the customer')
r = s.post(POST, data={'action': 'chemlon_cancel', 'o': token, 'confirm': '1'}, headers=H, allow_redirects=False)
page = s.get(r.headers['Location']).text
check('used tickets cannot be cancelled', 'už boli použité' in page)
# a second order to cancel
s2 = requests.Session()
s2.post(POST, data={'action': 'chemlon_hold', 'koncert': CID, 'seats[]': ['R5-P1', 'R5-P2', 'R5-P3']}, headers=H, allow_redirects=False)
co2 = s2.get(BASE + '/pokladna/').text
items2 = re.findall(r'name="type\[(\d+)\]"', co2)
d2 = {'action': 'chemlon_checkout', 'do': 'pay', 'name': 'Eva Testová', 'email': 'eva@example.sk', 'terms': '1'}
d2.update({f'type[{i}]': types[1] for i in items2})
loc = s2.post(POST, data=d2, headers=H, allow_redirects=False).headers['Location']
tok2 = re.search(r'name="o" value="([^"]+)"', s2.get(loc).text).group(1)
s2.post(POST, data={'action': 'chemlon_demo_pay', 'o': tok2, 'do': 'pay'}, headers=H)
r = s2.post(POST, data={'action': 'chemlon_cancel', 'o': tok2, 'confirm': '1'}, headers=H, allow_redirects=False)
page = s2.get(r.headers['Location']).text
check('customer cancel ok', 'Objednávku sme stornovali' in page and 'Stornovaná' in page, re.findall(r'class="alert[^>]*>([^<]+)', page))
free = requests.get(BASE + f'/wp-json/chemlon/v1/miesta/{CID}').json()['states']
check('seats freed after cancel', 'R5-P1' not in free)
mails = [json.loads(l) for l in open(MAIL_LOG) if l.strip()]
check('cancel e-mail', any(m['subject'].startswith('Storno objednávky') and m['to'] == 'eva@example.sk' for m in mails))

print('7. Expiry of unpaid orders')
s3 = requests.Session()
s3.post(POST, data={'action': 'chemlon_hold', 'koncert': CID, 'seats[]': ['R12-L1']}, headers=H, allow_redirects=False)
res = wp('global $wpdb; $wpdb->query("UPDATE {$wpdb->prefix}chemlon_orders SET expires_at = \'2020-01-01 00:00:00\' WHERE status = \'hold\'"); chemlon_expire_stale(); echo $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}chemlon_orders WHERE status=\'expired\'");')
check('hold expired', res.strip() == '1', res)
free = requests.get(BASE + f'/wp-json/chemlon/v1/miesta/{CID}').json()['states']
check('expired seat free again', 'R12-L1' not in free)
co3 = s3.get(BASE + '/pokladna/').text
check('checkout says time ran out', 'Čas na dokončenie objednávky vypršal' in co3)

print('8. Stripe webhook')
secret = 'whsec_test123'
wp(f'chemlon_update_options(["payment_provider" => "stripe", "stripe_secret" => "sk_test_dummy", "stripe_webhook_secret" => "{secret}"]); echo 1;')
oid = wp(f'global $wpdb; $wpdb->insert(chemlon_table("orders"), ["token_nonce" => "x", "concert_id" => {CID}, "email" => "web@example.sk", "name" => "Webhook Test", "status" => "pending", "lang" => "en", "created_at" => chemlon_now(), "expires_at" => chemlon_local(time() + 3600), "provider" => "stripe", "provider_ref" => "cs_test_1", "total_cents" => 1200, "subtotal_cents" => 1200, "admin_note" => ""]); $id = $wpdb->insert_id; $wpdb->update(chemlon_table("orders"), ["number" => "FS" . str_pad($id, 6, "0", STR_PAD_LEFT)], ["id" => $id]); $wpdb->insert(chemlon_table("seat_locks"), ["concert_id" => {CID}, "seat_id" => "R3-L1", "order_id" => $id]); $wpdb->insert(chemlon_table("order_items"), ["order_id" => $id, "seat_id" => "R3-L1", "type_name" => "Dospelí", "type_name_en" => "Adults", "price_cents" => 1200]); echo $id;')
event = {'id': 'evt_test_' + str(time.time()), 'type': 'checkout.session.completed', 'data': {'object': {'id': 'cs_test_1', 'payment_status': 'paid', 'payment_intent': 'pi_test_1', 'amount_total': 1200, 'metadata': {'order_id': oid}}}}
payload = json.dumps(event)
t = str(int(time.time()))
sig = hmac.new(secret.encode(), (t + '.' + payload).encode(), hashlib.sha256).hexdigest()
r = requests.post(BASE + '/wp-json/chemlon/v1/stripe', data=payload, headers={'Content-Type': 'application/json', 'Stripe-Signature': f't={t},v1={sig}'})
check('webhook accepted', r.status_code == 200 and r.json().get('received'), r.text)
r = requests.post(BASE + '/wp-json/chemlon/v1/stripe', data=payload, headers={'Content-Type': 'application/json', 'Stripe-Signature': f't={t},v1={sig}'})
check('duplicate event ignored', r.json().get('duplicate') is True, r.text)
r = requests.post(BASE + '/wp-json/chemlon/v1/stripe', data=payload, headers={'Content-Type': 'application/json', 'Stripe-Signature': f't={t},v1=bad'})
check('bad signature refused', r.status_code == 400)
st = wp(f'echo chemlon_get_order({oid})["status"];')
check('order paid by webhook', st.strip() == 'paid', st)
mails = [json.loads(l) for l in open(MAIL_LOG) if l.strip()]
en_mail = [m for m in mails if m['to'] == 'web@example.sk']
check('English confirmation with both terms', en_mail and en_mail[0]['subject'].startswith('Tickets:') and len(en_mail[0]['attachments']) == 2, en_mail)
wp('chemlon_update_options(["payment_provider" => "demo", "stripe_secret" => "", "stripe_webhook_secret" => ""]); echo 1;')

print('9. English site')
en = requests.get(concert['en_url'].replace(BASE, BASE)).text
check('English concert page', 'Choose your *seats*'.replace('*', '') in re.sub('<[^>]+>', '', en) or 'Choose your' in en, re.findall(r'<h2 id="vyber-h">(.*?)</h2>', en))
check('English prices', 'Adults' in en and '€12.00' in en, re.findall(r'price-line">([^<]+)', en))
enh = requests.get(BASE + '/en/').text
check('English home', 'Songs and dances' in enh and 'lang="en-GB"' in enh)
check('English nav', 'My account' in enh or 'Sign in' in enh, re.findall(r'nav-account"><a[^>]*>([^<]+)', enh))

print('10. Complaint form')
r = requests.post(POST, data={'action': 'chemlon_complaint', 'name': 'Peter Test', 'email': 'peter@example.sk', 'order_number': 'FS000001', 'message': 'Vstupenka mi neprišla e-mailom.'}, headers={'Referer': BASE + '/reklamacia/', 'Origin': BASE}, allow_redirects=False)
page = requests.get(r.headers['Location']).text
check('complaint accepted', 'Reklamáciu sme prijali' in page)
mails = [json.loads(l) for l in open(MAIL_LOG) if l.strip()]
check('complaint e-mails', any('Prijali sme vašu reklamáciu' in m['subject'] for m in mails) and any('Nová reklamácia' in m['subject'] for m in mails))
r = requests.post(POST, data={'action': 'chemlon_complaint', 'name': 'P', 'email': 'zle', 'message': 'x'}, headers={'Referer': BASE + '/reklamacia/', 'Origin': BASE}, allow_redirects=False)
page = requests.get(r.headers['Location'].split('#')[0]).text
check('complaint validation', 'Napíšte platný e-mail' in page)

print('11. Administration pages')
a = requests.Session()
a.get(BASE + '/wp-login.php')
r = a.post(BASE + '/wp-login.php', data={'log': ADMIN[0], 'pwd': ADMIN[1], 'wp-submit': 'Log In', 'redirect_to': BASE + '/wp-admin/', 'testcookie': '1'}, allow_redirects=True)
check('admin login', 'wp-admin' in r.url, r.url)
for path in ['admin.php?page=chemlon', 'admin.php?page=chemlon-orders', f'admin.php?page=chemlon-orders&koncert={CID}', f'admin.php?page=chemlon-seats&koncert={CID}', f'admin.php?page=chemlon-seats&koncert={CID}&prehlad=1', 'admin.php?page=chemlon-codes', 'admin.php?page=chemlon-complaints', 'admin.php?page=chemlon-complaints&id=1', 'admin.php?page=chemlon-hall', 'admin.php?page=chemlon-settings', 'admin.php?page=chemlon-log', 'admin.php?page=chemlon-checkin', 'tools.php?page=chemlon-import', 'edit.php?post_type=chemlon_koncert', f'post.php?post={CID}&action=edit', 'customize.php']:
    r = a.get(BASE + '/wp-admin/' + path)
    bad = re.findall(r'(Fatal error|Warning:|Notice:|Deprecated:)[^<]{0,160}', r.text)
    check('admin ' + path, r.status_code == 200 and not bad, (r.status_code, bad[:2]))
orders = a.get(BASE + '/wp-admin/admin.php?page=chemlon-orders').text
oid1 = re.search(r'chemlon-orders&#038;id=(\d+)|chemlon-orders&id=(\d+)', orders)
check('orders listed', 'FS0' in orders)
seats = a.get(BASE + f'/wp-admin/admin.php?page=chemlon-seats&koncert={CID}').text
check('seat editor', seats.count('class="aseat aseat--') >= 409 and 'data-concert="%d"' % CID in seats)
nonce = re.search(r"chemlonAdmin = \{[^}]*\"nonce\":\"([a-f0-9]+)\"", seats).group(1)
r = a.post(BASE + f'/wp-json/chemlon/v1/admin/miesta/{CID}', data={'seats': 'R1-L1,R1-L2,R8-L5', 'state': 'offline', 'note': 'primátor'}, headers={'X-WP-Nonce': nonce})
check('admin seat change (sold seat skipped)', r.status_code == 200 and r.json().get('changed') == 2 and r.json().get('skipped') == 1, r.text[:200])
pub = requests.get(BASE + f'/wp-json/chemlon/v1/miesta/{CID}').json()['states']
check('offline seats taken publicly', pub.get('R1-L1') == 'taken')
r = requests.post(BASE + f'/wp-json/chemlon/v1/admin/miesta/{CID}', data={'seats': 'R1-L3', 'state': 'offline'})
check('admin seat API needs login', r.status_code in (401, 403))
edit = a.get(BASE + f'/wp-admin/post.php?post={CID}&action=edit').text
check('concert meta boxes', 'chemlon_concert_nonce' in edit or 'Termín, miesto a predaj' in edit)

print('12. Errors in the log')
log = open(DEBUG_LOG).read() if __import__('os').path.exists(DEBUG_LOG) else ''
errs = [l for l in log.splitlines() if 'chemlon' in l.lower() and ('PHP' in l or 'error' in l.lower())]
check('no PHP errors from chemlon', not errs, errs[:5])

print(f'\n{ok} ok, {fail} failed')
sys.exit(1 if fail else 0)
