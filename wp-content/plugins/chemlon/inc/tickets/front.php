<?php
/**
 * The sale on the website: seat choice on a concert page, checkout, payment, order page with tickets,
 * the customer's account and the complaint form.
 *
 * Forms post to wp-admin/admin-post.php (action=chemlon_…). Pages with these functions are ordinary
 * pages with a block (Pokladňa, Objednávka, Môj účet, Reklamácia) so they can be translated in Polylang.
 */

defined('ABSPATH') || exit;

/* ---------- Short messages after a redirect (stored for 5 minutes, key in the address) ---------- */

function chemlon_flash_url(string $url, string $type, string $message): string
{
    $key = strtolower(wp_generate_password(12, false));
    set_transient('chemlon_flash_' . $key, [$type, $message], 5 * MINUTE_IN_SECONDS);
    return add_query_arg('sprava', $key, $url);
}

function chemlon_flashes(): string
{
    $key = isset($_GET['sprava']) ? sanitize_key(wp_unslash($_GET['sprava'])) : '';
    if ($key === '') {
        return '';
    }
    $f = get_transient('chemlon_flash_' . $key);
    if (!is_array($f)) {
        return '';
    }
    delete_transient('chemlon_flash_' . $key);
    return '<p class="alert alert--' . esc_attr($f[0]) . '" role="status">' . esc_html($f[1]) . '</p>';
}

/** Redirect that is never cached and never leaves the site. */
function chemlon_redirect(string $url): never
{
    nocache_headers();
    wp_safe_redirect($url, 303);
    exit;
}

/**
 * Forms of anonymous visitors cannot use WordPress nonces reliably (pages may be cached), so they are
 * protected by checking that the request comes from this site. Signed-in users also need a nonce.
 */
function chemlon_check_form(string $action): void
{
    chemlon_use_lang(isset($_REQUEST['lang']) ? sanitize_key(wp_unslash($_REQUEST['lang'])) : chemlon_default_lang());
    $home = wp_parse_url(home_url(), PHP_URL_HOST);
    $origin = isset($_SERVER['HTTP_ORIGIN']) ? wp_parse_url(sanitize_text_field(wp_unslash($_SERVER['HTTP_ORIGIN'])), PHP_URL_HOST) : null;
    $referer = wp_get_raw_referer();
    $refHost = $referer ? wp_parse_url($referer, PHP_URL_HOST) : null;
    if (($origin && $origin !== $home) || (!$origin && $refHost && $refHost !== $home)) {
        wp_die(esc_html__('Formulár bol odoslaný z inej stránky. Vráťte sa, prosím, späť a skúste to znova.', 'chemlon'), '', ['response' => 403]);
    }
    if (is_user_logged_in() && !wp_verify_nonce(isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : '', $action)) {
        wp_die(esc_html__('Platnosť formulára vypršala. Vráťte sa, prosím, späť, obnovte stránku a skúste to znova.', 'chemlon'), '', ['response' => 403]);
    }
}

function chemlon_post(string $key): string
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim(sanitize_text_field(wp_unslash($_POST[$key]))) : '';
}

/* ---------- Pages with functions: never cached, not indexed ---------- */

add_action('template_redirect', function (): void {
    if (!is_page()) {
        return;
    }
    $id = chemlon_original((int)get_queried_object_id());
    $pages = get_option('chemlon_pages', []);
    foreach (['pokladna', 'objednavka', 'ucet'] as $k) {
        if ((int)($pages[$k] ?? 0) === $id) {
            if (!defined('DONOTCACHEPAGE')) {
                define('DONOTCACHEPAGE', true);
            }
            nocache_headers();
            add_filter('wp_robots', 'wp_robots_no_robots');
            return;
        }
    }
});

/* ---------- 1. Seats chosen on the concert page ---------- */

add_action('admin_post_chemlon_hold', 'chemlon_handle_hold');
add_action('admin_post_nopriv_chemlon_hold', 'chemlon_handle_hold');

function chemlon_handle_hold(): void
{
    chemlon_check_form('chemlon_hold');
    $postId = isset($_POST['koncert']) ? absint($_POST['koncert']) : 0;
    $c = $postId ? chemlon_concert($postId) : null;
    if (!$c) {
        chemlon_redirect(chemlon_page_url('program'));
    }
    $seats = isset($_POST['seats']) && is_array($_POST['seats']) ? array_slice(array_map('sanitize_text_field', wp_unslash($_POST['seats'])), 0, 50) : [];
    // One visitor cannot keep the whole hall blocked: at most 20 seat holds in 10 minutes from one address.
    $rateKey = 'chemlon_rh_' . md5(chemlon_ip());
    $holds = (int)get_transient($rateKey);
    if ($holds >= 20 && !current_user_can('chemlon_manage_tickets')) {
        chemlon_redirect(chemlon_flash_url($c['url'], 'error', __('Odoslali ste priveľa formulárov. Skúste to, prosím, o hodinu.', 'chemlon')) . '#vyber-miest');
    }
    set_transient($rateKey, $holds + 1, 10 * MINUTE_IN_SECONDS);
    try {
        chemlon_create_hold($c, $seats);
    } catch (Chemlon_User_Error $e) {
        chemlon_redirect(chemlon_flash_url($c['url'], 'error', $e->getMessage()) . '#vyber-miest');
    }
    chemlon_redirect(chemlon_page_url('pokladna'));
}

/* ---------- 2. Checkout ---------- */

add_action('admin_post_chemlon_checkout', 'chemlon_handle_checkout');
add_action('admin_post_nopriv_chemlon_checkout', 'chemlon_handle_checkout');

function chemlon_handle_checkout(): void
{
    global $wpdb;
    chemlon_check_form('chemlon_checkout');
    chemlon_expire_stale();
    $order = chemlon_current_hold();
    if (!$order) {
        chemlon_redirect(chemlon_flash_url(chemlon_page_url('program'), 'error', __('Čas na zaplatenie vypršal a miesta sme uvoľnili. Vyberte ich, prosím, znova.', 'chemlon')));
    }
    $c = chemlon_concert((int)$order['concert_id']);
    if ($problem = chemlon_sale_problem($c)) {
        chemlon_release_hold((int)$order['id'], 'Predaj ukončený');
        chemlon_set_hold_cookie(null);
        chemlon_redirect(chemlon_flash_url(chemlon_page_url('program'), 'error', $problem));
    }
    $user = wp_get_current_user();
    $orders = chemlon_table('orders');
    $errors = [];
    $values = ['name' => chemlon_post('name'), 'email' => strtolower(chemlon_post('email')), 'phone' => chemlon_post('phone'), 'code' => chemlon_post('code')];
    if ($user->ID) {
        $values['email'] = $user->user_email;
    }

    // Ticket type of every seat
    $types = [];
    foreach (chemlon_ticket_types((int)$c['id']) as $t) {
        $types[(int)$t['id']] = $t;
    }
    $chosen = isset($_POST['type']) && is_array($_POST['type']) ? array_map('absint', wp_unslash($_POST['type'])) : [];
    foreach (chemlon_order_items((int)$order['id']) as $item) {
        $t = $types[$chosen[$item['id']] ?? 0] ?? null;
        if ($t) {
            $wpdb->update(chemlon_table('order_items'), ['type_id' => (int)$t['id'], 'type_name' => $t['name'], 'type_name_en' => $t['name_en'], 'price_cents' => (int)$t['price_cents']], ['id' => (int)$item['id'], 'order_id' => (int)$order['id']]);
        }
    }

    // Discount code
    $codeId = null;
    $codeText = '';
    if ($values['code'] !== '') {
        [$d, $err] = chemlon_find_code($values['code'], $c);
        if ($err) {
            $errors['code'] = $err;
        } else {
            $codeId = (int)$d['id'];
            $codeText = $d['code'];
        }
    }
    $wpdb->update($orders, ['code_id' => $codeId, 'code' => $codeText, 'name' => mb_substr($values['name'], 0, 120), 'phone' => mb_substr($values['phone'], 0, 40), 'email' => mb_substr($values['email'], 0, 190)], ['id' => (int)$order['id']]);
    $order = chemlon_recalc((int)$order['id']);

    $action = chemlon_post('do');
    if ($action === 'code' || $action === 'recalc') {
        $msg = ($action === 'code' && !$errors && $values['code'] !== '') ? __('Zľavový kód sme uplatnili.', 'chemlon') : '';
        chemlon_checkout_back($order, $errors, $values, $msg);
    }

    if (!$user->ID && !chemlon_option_int('guest_checkout')) {
        $errors['account'] = __('Na nákup sa, prosím, prihláste alebo zaregistrujte.', 'chemlon');
    }
    if (mb_strlen($values['name']) < 3) {
        $errors['name'] = __('Napíšte meno a priezvisko.', 'chemlon');
    }
    if (!is_email($values['email'])) {
        $errors['email'] = __('Napíšte platný e-mail. Pošleme na neho vstupenky.', 'chemlon');
    }
    if ($values['phone'] !== '' && !preg_match('/^[0-9 +()\/-]{6,20}$/', $values['phone'])) {
        $errors['phone'] = __('Telefón môže obsahovať len číslice, medzery a znak +.', 'chemlon');
    }
    if (chemlon_post('terms') !== '1') {
        $errors['terms'] = __('Na dokončenie nákupu potrebujeme váš súhlas s obchodnými podmienkami.', 'chemlon');
    }
    if ($errors) {
        chemlon_checkout_back($order, $errors, $values);
    }

    $provider = chemlon_payment_provider();
    $data = ['user_id' => $user->ID ?: null, 'status' => 'pending', 'lang' => chemlon_lang(), 'terms_accepted_at' => chemlon_now(), 'provider' => $provider];
    // Stripe needs at least 30 minutes for a payment page.
    if (chemlon_ts($order['expires_at']) < time() + 31 * MINUTE_IN_SECONDS) {
        $data['expires_at'] = chemlon_local(time() + 31 * MINUTE_IN_SECONDS);
    }
    $wpdb->update($orders, $data, ['id' => (int)$order['id']]);
    $order = chemlon_get_order((int)$order['id']);

    if ((int)$order['total_cents'] === 0) {
        $wpdb->update($orders, ['provider' => 'free'], ['id' => (int)$order['id']]);
        chemlon_finalize_paid((int)$order['id'], 'zdarma', 0, 'free');
        chemlon_set_hold_cookie(null);
        chemlon_redirect(chemlon_flash_url(chemlon_order_url($order), 'ok', sprintf(__('Hotovo. Vstupenky sme poslali na %s.', 'chemlon'), $order['email'])));
    }
    try {
        $p = chemlon_payment_create($order, $c);
    } catch (Throwable $e) {
        error_log('[chemlon] payment_create: ' . $e->getMessage());
        chemlon_checkout_back($order, ['payment' => __('Platobná brána momentálne neodpovedá. Skúste to, prosím, o chvíľu znova. Vaše miesta ostávajú rezervované.', 'chemlon')], $values);
    }
    $wpdb->update($orders, ['provider_ref' => $p['ref']], ['id' => (int)$order['id']]);
    nocache_headers();
    // Stripe's payment page is on another domain, so wp_safe_redirect() would refuse it.
    wp_redirect($p['url'], 303); // phpcs:ignore WordPress.Security.SafeRedirect
    exit;
}

/** Back to the checkout with errors and the values the customer typed. */
function chemlon_checkout_back(array $order, array $errors, array $values, string $message = ''): never
{
    set_transient('chemlon_co_' . $order['id'], ['errors' => $errors, 'values' => $values], 10 * MINUTE_IN_SECONDS);
    $url = chemlon_page_url('pokladna');
    if ($message !== '') {
        $url = chemlon_flash_url($url, 'ok', $message);
    }
    chemlon_redirect($url . '#pokladna');
}

add_action('admin_post_chemlon_checkout_cancel', 'chemlon_handle_checkout_cancel');
add_action('admin_post_nopriv_chemlon_checkout_cancel', 'chemlon_handle_checkout_cancel');

function chemlon_handle_checkout_cancel(): void
{
    chemlon_check_form('chemlon_checkout_cancel');
    $order = chemlon_current_hold();
    if ($order) {
        chemlon_release_hold((int)$order['id']);
        chemlon_set_hold_cookie(null);
        $c = chemlon_concert(chemlon_tr((int)$order['concert_id']));
        chemlon_redirect(chemlon_flash_url($c ? $c['url'] : chemlon_page_url('program'), 'info', __('Objednávku sme zrušili a miesta uvoľnili.', 'chemlon')));
    }
    chemlon_redirect(chemlon_page_url('program'));
}

/* ---------- 3. Back from the payment gateway; test payment ---------- */

add_action('admin_post_chemlon_return', 'chemlon_handle_return');
add_action('admin_post_nopriv_chemlon_return', 'chemlon_handle_return');

function chemlon_handle_return(): void
{
    $order = chemlon_order_by_token(isset($_GET['o']) ? sanitize_text_field(wp_unslash($_GET['o'])) : '');
    if (!$order) {
        chemlon_redirect(home_url('/'));
    }
    if ($order['status'] !== 'paid' && $order['provider'] === 'stripe') {
        try {
            $check = chemlon_payment_check($order);
            if ($check['paid']) {
                chemlon_finalize_paid((int)$order['id'], $check['payment_ref'], $check['amount'], 'return');
            }
        } catch (Throwable $e) {
            error_log('[chemlon] payment_check: ' . $e->getMessage());
        }
        $order = chemlon_get_order((int)$order['id']);
    }
    chemlon_forget_hold_of($order);
    chemlon_use_lang($order['lang']);
    if ($order['status'] === 'paid') {
        /* translators: %s: e-mail */
        chemlon_redirect(chemlon_flash_url(chemlon_order_url($order), 'ok', sprintf(__('Ďakujeme! Platba prebehla a vstupenky sme poslali na %s.', 'chemlon'), $order['email'])));
    }
    chemlon_redirect(chemlon_flash_url(chemlon_order_url($order), 'info', __('Platbu zatiaľ spracúvame. Stránku o chvíľu obnovte.', 'chemlon')));
}

function chemlon_forget_hold_of(array $order): void
{
    $hold = chemlon_current_hold();
    if (!$hold || (int)$hold['id'] === (int)$order['id']) {
        chemlon_set_hold_cookie(null);
    }
}

add_action('admin_post_chemlon_demo_pay', 'chemlon_handle_demo_pay');
add_action('admin_post_nopriv_chemlon_demo_pay', 'chemlon_handle_demo_pay');

function chemlon_handle_demo_pay(): void
{
    chemlon_check_form('chemlon_demo_pay');
    $order = chemlon_order_by_token(chemlon_post('o'));
    if (!$order || chemlon_payment_provider() !== 'demo') {
        chemlon_redirect(home_url('/'));
    }
    chemlon_use_lang($order['lang']);
    if (chemlon_post('do') === 'pay' && in_array($order['status'], ['hold', 'pending', 'expired'], true)) {
        chemlon_finalize_paid((int)$order['id'], 'test-' . bin2hex(random_bytes(4)), (int)$order['total_cents'], 'demo');
        chemlon_forget_hold_of($order);
        $order = chemlon_get_order((int)$order['id']);
        if ($order['status'] === 'paid') {
            /* translators: %s: e-mail */
            chemlon_redirect(chemlon_flash_url(chemlon_order_url($order), 'ok', sprintf(__('Testovacia platba prebehla. Vstupenky sme poslali na %s.', 'chemlon'), $order['email'])));
        }
        chemlon_redirect(chemlon_order_url($order));
    }
    chemlon_redirect(chemlon_page_url('pokladna'));
}

/* ---------- 4. Cancellation by the customer ---------- */

add_action('admin_post_chemlon_cancel', 'chemlon_handle_cancel');
add_action('admin_post_nopriv_chemlon_cancel', 'chemlon_handle_cancel');

function chemlon_handle_cancel(): void
{
    chemlon_check_form('chemlon_cancel');
    $order = chemlon_order_by_token(chemlon_post('o'));
    if (!$order) {
        chemlon_redirect(home_url('/'));
    }
    chemlon_use_lang($order['lang']);
    $back = chemlon_order_url($order);
    $c = chemlon_concert((int)$order['concert_id']);
    if ($problem = chemlon_customer_cancel_problem($order, $c)) {
        chemlon_redirect(chemlon_flash_url($back, 'error', $problem));
    }
    if (chemlon_post('confirm') !== '1') {
        chemlon_redirect(chemlon_flash_url($back, 'error', __('Storno potvrďte zaškrtnutím políčka.', 'chemlon')) . '#storno');
    }
    try {
        if ($order['status'] === 'paid') {
            $refund = (int)$order['total_cents'] - chemlon_storno_fee($c, (int)$order['total_cents']);
            chemlon_cancel_order($order, $refund, 'Storno zákazníkom', true);
            chemlon_audit('order.customer_cancel', $order['number'] . ' refund ' . $refund);
            /* translators: %s: amount */
            $msg = __('Objednávku sme stornovali.', 'chemlon') . ($refund > 0 ? ' ' . sprintf(__('Sumu %s vrátime na vašu kartu do 14 dní.', 'chemlon'), chemlon_money($refund)) : '');
        } else {
            chemlon_release_hold((int)$order['id']);
            chemlon_forget_hold_of($order);
            $msg = __('Objednávku sme zrušili a miesta uvoľnili.', 'chemlon');
        }
        chemlon_redirect(chemlon_flash_url($back, 'ok', $msg));
    } catch (Chemlon_User_Error $e) {
        chemlon_redirect(chemlon_flash_url($back, 'error', $e->getMessage()));
    } catch (Throwable $e) {
        error_log('[chemlon] cancel: ' . $e->getMessage());
        chemlon_redirect(chemlon_flash_url($back, 'error', __('Storno sa nepodarilo dokončiť. Napíšte nám, prosím, a vyriešime to.', 'chemlon')));
    }
}

/* ---------- 5. Complaint ---------- */

add_action('admin_post_chemlon_complaint', 'chemlon_handle_complaint');
add_action('admin_post_nopriv_chemlon_complaint', 'chemlon_handle_complaint');

function chemlon_handle_complaint(): void
{
    global $wpdb;
    chemlon_check_form('chemlon_complaint');
    $back = wp_get_referer() ?: chemlon_page_url('reklamacia');
    $back = remove_query_arg(['sprava'], $back);
    if (chemlon_post('website') !== '') {
        chemlon_redirect($back); // honeypot
    }
    $ipKey = 'chemlon_rk_' . md5(chemlon_ip());
    $count = (int)get_transient($ipKey);
    if ($count >= 5) {
        chemlon_redirect(chemlon_flash_url($back, 'error', __('Odoslali ste priveľa formulárov. Skúste to, prosím, o hodinu.', 'chemlon')));
    }
    $data = [
        'name' => chemlon_post('name'),
        'email' => sanitize_email(chemlon_post('email')),
        'order_number' => strtoupper(chemlon_post('order_number')),
        'message' => isset($_POST['message']) ? trim(sanitize_textarea_field(wp_unslash($_POST['message']))) : '',
    ];
    $errors = [];
    if (mb_strlen($data['name']) < 3) {
        $errors['name'] = __('Napíšte meno a priezvisko.', 'chemlon');
    }
    if (!is_email($data['email'])) {
        $errors['email'] = __('Napíšte platný e-mail, aby sme vám mohli odpovedať.', 'chemlon');
    }
    if (mb_strlen($data['message']) < 10) {
        $errors['message'] = __('Opíšte, prosím, čo reklamujete.', 'chemlon');
    }
    if ($errors) {
        $key = strtolower(wp_generate_password(12, false));
        set_transient('chemlon_rf_' . $key, ['errors' => $errors, 'values' => $data], 10 * MINUTE_IN_SECONDS);
        chemlon_redirect(add_query_arg('formular', $key, $back) . '#reklamacia');
    }
    set_transient($ipKey, $count + 1, HOUR_IN_SECONDS);
    $now = chemlon_now();
    $wpdb->insert(chemlon_table('complaints'), [
        'order_number' => mb_substr($data['order_number'], 0, 20),
        'name' => mb_substr($data['name'], 0, 120),
        'email' => mb_substr($data['email'], 0, 190),
        'message' => mb_substr($data['message'], 0, 5000),
        'status' => 'new',
        'response' => '',
        'lang' => chemlon_lang(),
        'received_at' => $now,
        'deadline_at' => chemlon_local(time() + 30 * DAY_IN_SECONDS),
    ]);
    $id = (int)$wpdb->insert_id;
    $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . chemlon_table('complaints') . ' WHERE id = %d', $id), ARRAY_A);
    chemlon_mail_complaint('complaint_received', $r);
    $notify = sanitize_email((string)chemlon_option('contact_email')) ?: get_option('admin_email');
    wp_mail($notify, 'Nová reklamácia č. ' . $id, $data['name'] . ' <' . $data['email'] . ">\n" . $data['order_number'] . "\n\n" . $data['message'] . "\n\n" . admin_url('admin.php?page=chemlon-complaints&id=' . $id));
    chemlon_audit('complaint.new', '#' . $id);
    /* translators: %s: e-mail */
    chemlon_redirect(chemlon_flash_url($back, 'ok', sprintf(__('Ďakujeme. Reklamáciu sme prijali a potvrdenie sme poslali na %s.', 'chemlon'), $data['email'])));
}

/* ---------- Customers in WordPress ---------- */

/** Customers (subscribers) have nothing to do in the administration: they go to their account page. */
add_action('admin_init', function (): void {
    if (wp_doing_ajax() || !is_user_logged_in() || current_user_can('edit_posts') || current_user_can('chemlon_checkin')) {
        return;
    }
    global $pagenow;
    if (in_array($pagenow, ['admin-post.php', 'profile.php'], true)) {
        return;
    }
    wp_safe_redirect(chemlon_page_url('ucet'));
    exit;
});

add_filter('show_admin_bar', function (bool $show): bool {
    return $show && (current_user_can('edit_posts') || current_user_can('chemlon_checkin'));
});

/** After signing in, customers return to where they came from (checkout) or to their account. */
add_filter('login_redirect', function (string $to, string $requested, $user): string {
    if ($user instanceof WP_User && !user_can($user, 'edit_posts') && !user_can($user, 'chemlon_checkin')) {
        return $requested && !str_contains($requested, 'wp-admin') ? $to : chemlon_page_url('ucet');
    }
    return $to;
}, 10, 3);

/** Account deletion request from the account page (handled by WordPress privacy tools). */
add_action('admin_post_chemlon_erase_request', function (): void {
    check_admin_referer('chemlon_erase_request');
    chemlon_use_lang(isset($_POST['lang']) ? sanitize_key(wp_unslash($_POST['lang'])) : chemlon_default_lang());
    $user = wp_get_current_user();
    if (!$user->ID) {
        chemlon_redirect(chemlon_page_url('ucet'));
    }
    $req = wp_create_user_request($user->user_email, 'remove_personal_data');
    if (!is_wp_error($req)) {
        wp_send_user_request($req);
    }
    chemlon_redirect(chemlon_flash_url(chemlon_page_url('ucet'), 'ok', __('Poslali sme vám e-mail na potvrdenie žiadosti o vymazanie údajov.', 'chemlon')));
});

/* ---------- Concert page ---------- */

/** Facts, description and seat plan of a concert (the theme's concert template calls this). */
function chemlon_concert_page(int $postId): string
{
    $c = chemlon_concert($postId);
    return $c ? chemlon_view('concert-sale', ['c' => $c]) : '';
}

/** Seat plans must never come from a page cache: the server fills in the visitor's own held seats. */
add_action('template_redirect', function (): void {
    if (is_singular('chemlon_koncert') && chemlon_current_hold()) {
        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }
        nocache_headers();
    }
});
