<?php
/**
 * Vstupenky → Nastavenia: organiser, contacts, rules of the sale, Stripe, e-mails and the pages
 * with the functions of the sale.
 */

defined('ABSPATH') || exit;

function chemlon_admin_settings(): void
{
    if (!current_user_can('manage_options')) {
        wp_die('Na túto stránku nemáte oprávnenie.');
    }
    $o = fn(string $k) => esc_attr((string)chemlon_option($k));
    $pages = get_option('chemlon_pages', []);
    $webhook = rest_url('chemlon/v1/stripe');
    $fromConfig = defined('CHEMLON_STRIPE_SECRET');
    $text = function (string $key, string $label, string $hint = '', string $type = 'text', string $cls = 'regular-text') use ($o): void {
        printf('<tr><th scope="row"><label for="s-%1$s">%2$s</label></th><td><input id="s-%1$s" name="s[%1$s]" type="%3$s" value="%4$s" class="%5$s">%6$s</td></tr>', esc_attr($key), esc_html($label), esc_attr($type), $o($key), esc_attr($cls), $hint ? '<p class="description">' . wp_kses_post($hint) . '</p>' : '');
    };
    ?>
    <div class="wrap chemlon-admin">
      <h1>Nastavenia predaja a webu</h1>
      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="chemlon_settings_save">
        <?php wp_nonce_field('chemlon_settings'); ?>

        <h2>Usporiadateľ (predávajúci)</h2>
        <p class="description">Tieto údaje sa dopĺňajú do obchodných podmienok, potvrdení objednávok a vstupeniek.</p>
        <table class="form-table" role="presentation">
          <?php $text('org_name', 'Presný názov združenia'); ?>
          <?php $text('org_address', 'Sídlo'); ?>
          <?php $text('org_ico', 'IČO', '', 'text', 'small-text'); ?>
          <?php $text('org_dic', 'DIČ (nepovinné)', '', 'text', 'small-text'); ?>
          <?php $text('org_register', 'Registrácia', 'Napr. registrované Ministerstvom vnútra SR.'); ?>
          <?php $text('org_register_en', 'Registrácia po anglicky'); ?>
          <?php $text('iban', 'IBAN na podporu'); ?>
          <?php $text('founded_year', 'Rok založenia', 'Z neho sa počíta {roky} v textoch úvodnej stránky.', 'number', 'small-text'); ?>
        </table>

        <h2>Kontakty a sociálne siete</h2>
        <table class="form-table" role="presentation">
          <?php $text('contact_email', 'E-mail', 'Zobrazí sa v pätičke a podmienkach. Odpovede zákazníkov na e-maily idú sem.', 'email'); ?>
          <?php $text('contact_phone', 'Telefón'); ?>
          <?php $text('contact_address', 'Mesto / adresa v pätičke'); ?>
          <?php $text('facebook_url', 'Facebook', '', 'url'); ?>
          <?php $text('instagram_url', 'Instagram', '', 'url'); ?>
          <?php $text('youtube_url', 'YouTube', '', 'url'); ?>
          <?php $text('footer_text', 'Veta v pätičke'); ?>
          <?php $text('footer_text_en', 'Veta v pätičke po anglicky'); ?>
          <?php $text('venue_default', 'Predvolené miesto koncertov'); ?>
        </table>

        <h2 id="predaj">Pravidlá predaja</h2>
        <p class="description">Platia pre všetky koncerty, pokiaľ pri koncerte nenastavíte vlastné.</p>
        <table class="form-table" role="presentation">
          <?php $text('pay_limit_min', 'Čas na zaplatenie (minúty)', 'Po tomto čase sa nezaplatená objednávka zruší a miesta sa uvoľnia. Najmenej 30.', 'number', 'small-text'); ?>
          <?php $text('max_per_order', 'Najviac vstupeniek v jednej objednávke', '', 'number', 'small-text'); ?>
          <?php $text('storno_days', 'Storno zákazníkom najneskôr (dní pred koncertom)', '0 = až do začiatku.', 'number', 'small-text'); ?>
          <tr><th scope="row"><label for="s-fee">Stornovací poplatok</label></th><td>
            <select id="s-fee" name="s[storno_fee_type]"><?php foreach (['none' => 'Bez poplatku', 'percent' => 'Percento z ceny objednávky', 'fixed' => 'Pevná suma za objednávku'] as $k => $l): ?><option value="<?php echo esc_attr($k); ?>"<?php selected(chemlon_option('storno_fee_type'), $k); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select>
            <label for="s-feev" class="screen-reader-text">Výška poplatku</label><input id="s-feev" name="s[storno_fee_value]" class="small-text" inputmode="decimal" value="<?php echo esc_attr(chemlon_option('storno_fee_type') === 'fixed' ? number_format(chemlon_option_int('storno_fee_value') / 100, 2, ',', '') : (string)chemlon_option_int('storno_fee_value')); ?>"> <span class="description">% alebo €</span>
          </td></tr>
          <tr><th scope="row">Pravidlá výberu miest</th><td>
            <label><input type="checkbox" name="s[rule_no_orphan]" value="1"<?php checked(chemlon_option_int('rule_no_orphan'), 1); ?>> Nedovoliť nechať osamotené voľné miesto vedľa výberu</label><br>
            <span class="description">Medzery medzi vybranými miestami v rade nie sú dovolené nikdy.</span>
          </td></tr>
          <tr><th scope="row">Nákup bez registrácie</th><td><label><input type="checkbox" name="s[guest_checkout]" value="1"<?php checked(chemlon_option_int('guest_checkout'), 1); ?>> Povoliť (odporúčané – odkaz na objednávku príde e-mailom)</label></td></tr>
          <?php $text('anonymize_days', 'Anonymizovať objednávky (dní po koncerte)', 'Meno, e-mail a telefón sa vymažú, číslo a suma ostanú. 0 = nikdy.', 'number', 'small-text'); ?>
        </table>

        <h2 id="platby">Platby – Stripe</h2>
        <table class="form-table" role="presentation">
          <tr><th scope="row">Platobná brána</th><td>
            <label><input type="radio" name="s[payment_provider]" value="demo"<?php checked(chemlon_option('payment_provider'), 'demo'); ?>> Testovací režim (žiadne skutočné platby)</label><br>
            <label><input type="radio" name="s[payment_provider]" value="stripe"<?php checked(chemlon_option('payment_provider'), 'stripe'); ?>> Stripe Checkout (karta, Apple Pay, Google Pay)</label>
          </td></tr>
          <?php if ($fromConfig): ?>
            <tr><th scope="row">Kľúče Stripe</th><td><p>Kľúče sú nastavené v súbore <code>wp-config.php</code> (konštanty CHEMLON_STRIPE_SECRET a CHEMLON_STRIPE_WEBHOOK_SECRET).</p></td></tr>
          <?php else: ?>
            <tr><th scope="row"><label for="s-sk">Tajný kľúč (sk_live_… / sk_test_…)</label></th><td><input id="s-sk" name="s[stripe_secret]" type="password" class="regular-text" autocomplete="off" placeholder="<?php echo chemlon_option('stripe_secret') ? '•••••••• (uložený, zmeníte ho prepísaním)' : ''; ?>"><p class="description">Bezpečnejšie je dať kľúče do wp-config.php (návod v NASADENIE.md). Prázdne pole kľúč nezmení.</p></td></tr>
            <tr><th scope="row"><label for="s-wh">Podpisový kľúč webhooku (whsec_…)</label></th><td><input id="s-wh" name="s[stripe_webhook_secret]" type="password" class="regular-text" autocomplete="off" placeholder="<?php echo chemlon_option('stripe_webhook_secret') ? '•••••••• (uložený)' : ''; ?>"></td></tr>
          <?php endif; ?>
          <tr><th scope="row">Adresa webhooku</th><td><code><?php echo esc_html($webhook); ?></code><p class="description">V Stripe → Developers → Webhooks pridajte túto adresu s udalosťami <code>checkout.session.completed</code>, <code>checkout.session.async_payment_succeeded</code> a <code>checkout.session.expired</code>.</p></td></tr>
        </table>

        <h2>E-maily</h2>
        <table class="form-table" role="presentation">
          <?php $text('mail_from', 'Odosielateľ (e-mail)', 'Napr. vstupenky@fschemlon.sk – adresa vašej domény. Na spoľahlivé doručovanie odporúčame plugin WP Mail SMTP.', 'email'); ?>
          <?php $text('mail_from_name', 'Meno odosielateľa'); ?>
          <?php $text('mail_bcc', 'Kópia každého e-mailu zákazníkovi (nepovinné)', '', 'email'); ?>
        </table>

        <h2>Stránky s funkciami predaja</h2>
        <p class="description">Vytvorí ich import obsahu. Ak ich vytvárate ručne, vložte na ne príslušný blok (FS Chemlon → Pokladňa, Objednávka, Môj účet, Formulár reklamácie).</p>
        <table class="form-table" role="presentation">
          <?php foreach (['program' => 'Program a vstupenky', 'pokladna' => 'Pokladňa', 'objednavka' => 'Objednávka a vstupenky', 'ucet' => 'Môj účet', 'reklamacia' => 'Reklamácia', 'podmienky' => 'Obchodné podmienky', 'gdpr' => 'Ochrana osobných údajov', 'kontakt' => 'Kontakt', 'o-subore' => 'O súbore', 'galeria' => 'Galéria', 'pre-organizatorov' => 'Pre organizátorov'] as $k => $l): ?>
            <tr><th scope="row"><label for="p-<?php echo esc_attr($k); ?>"><?php echo esc_html($l); ?></label></th><td><?php wp_dropdown_pages(['name' => 'pages[' . $k . ']', 'id' => 'p-' . $k, 'selected' => (int)($pages[$k] ?? 0), 'show_option_none' => '— žiadna —', 'option_none_value' => '0', 'lang' => chemlon_default_lang()]); ?></td></tr>
          <?php endforeach; ?>
        </table>
        <?php submit_button('Uložiť nastavenia'); ?>
      </form>
    </div>
    <?php
}

add_action('admin_post_chemlon_settings_save', function (): void {
    chemlon_admin_check('chemlon_settings', 'manage_options');
    $in = isset($_POST['s']) && is_array($_POST['s']) ? wp_unslash($_POST['s']) : [];
    $d = chemlon_defaults();
    $out = [];
    foreach ($d as $k => $default) {
        if (in_array($k, ['rule_no_orphan', 'guest_checkout'], true)) {
            $out[$k] = empty($in[$k]) ? 0 : 1;
            continue;
        }
        if (!array_key_exists($k, $in)) {
            continue;
        }
        $v = is_string($in[$k]) ? trim($in[$k]) : '';
        if (in_array($k, ['stripe_secret', 'stripe_webhook_secret'], true)) {
            if ($v !== '') {
                $out[$k] = sanitize_text_field($v);
            }
            continue;
        }
        $out[$k] = match ($k) {
            'pay_limit_min' => max(30, min(1440, (int)$v)),
            'max_per_order' => max(1, min(50, (int)$v)),
            'storno_days' => max(0, min(365, (int)$v)),
            'anonymize_days' => max(0, min(3650, (int)$v)),
            'founded_year' => max(1900, min(2100, (int)$v)),
            'storno_fee_type' => in_array($v, ['none', 'percent', 'fixed'], true) ? $v : 'none',
            'storno_fee_value' => ($in['storno_fee_type'] ?? '') === 'fixed' ? chemlon_parse_money($v) : max(0, min(100, (int)$v)),
            'payment_provider' => $v === 'stripe' ? 'stripe' : 'demo',
            'contact_email', 'mail_from', 'mail_bcc' => sanitize_email($v),
            'facebook_url', 'instagram_url', 'youtube_url' => esc_url_raw($v),
            default => sanitize_text_field($v),
        };
    }
    chemlon_update_options($out);
    $pages = [];
    foreach ((array)($_POST['pages'] ?? []) as $k => $id) {
        $pages[sanitize_key($k)] = absint($id);
    }
    update_option('chemlon_pages', array_merge(get_option('chemlon_pages', []), $pages));
    chemlon_audit('settings.save', implode(', ', array_keys($out)));
    chemlon_admin_notice('ok', 'Nastavenia sú uložené.');
    wp_safe_redirect(chemlon_admin_url('chemlon-settings'));
    exit;
});
