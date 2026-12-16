<?php
/**
 * Administration menu "Vstupenky": overview, orders, seats, discount codes, complaints, check-in,
 * hall plan, settings and the audit log. Concerts themselves are in "Vystúpenia".
 */

defined('ABSPATH') || exit;

add_action('admin_menu', function (): void {
    $manage = 'chemlon_manage_tickets';
    add_menu_page('Vstupenky', 'Vstupenky', 'chemlon_checkin', 'chemlon', 'chemlon_admin_dashboard', 'dashicons-tickets-alt', 6);
    add_submenu_page('chemlon', 'Prehľad predaja', 'Prehľad', 'chemlon_checkin', 'chemlon', 'chemlon_admin_dashboard');
    add_submenu_page('chemlon', 'Objednávky', 'Objednávky', $manage, 'chemlon-orders', 'chemlon_admin_orders');
    add_submenu_page('chemlon', 'Sedadlá a predaj', 'Sedadlá a predaj', $manage, 'chemlon-seats', 'chemlon_admin_seats');
    add_submenu_page('chemlon', 'Kontrola vstupeniek', 'Kontrola pri vstupe', 'chemlon_checkin', 'chemlon-checkin', 'chemlon_admin_checkin');
    add_submenu_page('chemlon', 'Zľavové kódy', 'Zľavové kódy', $manage, 'chemlon-codes', 'chemlon_admin_codes');
    add_submenu_page('chemlon', 'Reklamácie', 'Reklamácie' . chemlon_admin_badge(), $manage, 'chemlon-complaints', 'chemlon_admin_complaints');
    add_submenu_page('chemlon', 'Plán sály', 'Plán sály', $manage, 'chemlon-hall', 'chemlon_admin_hall');
    add_submenu_page('chemlon', 'Nastavenia predaja a webu', 'Nastavenia', 'manage_options', 'chemlon-settings', 'chemlon_admin_settings');
    add_submenu_page('chemlon', 'Záznam zmien', 'Záznam zmien', $manage, 'chemlon-log', 'chemlon_admin_log');
});

/** Number of open complaints next to the menu item. */
function chemlon_admin_badge(): string
{
    global $wpdb;
    $n = (int)$wpdb->get_var('SELECT COUNT(*) FROM ' . chemlon_table('complaints') . " WHERE status IN ('new','in_progress')");
    return $n ? ' <span class="awaiting-mod count-' . $n . '"><span class="pending-count">' . $n . '</span></span>' : '';
}

add_action('admin_enqueue_scripts', function (string $hook): void {
    $screen = get_current_screen();
    $ours = str_contains($hook, 'chemlon') || ($screen && $screen->post_type === 'chemlon_koncert');
    if (!$ours) {
        return;
    }
    wp_enqueue_style('chemlon-admin', CHEMLON_URL . 'assets/css/admin.css', [], CHEMLON_VERSION);
    wp_enqueue_script('chemlon-admin', CHEMLON_URL . 'assets/js/admin.js', [], CHEMLON_VERSION, true);
    wp_localize_script('chemlon-admin', 'chemlonAdmin', [
        'rest' => esc_url_raw(rest_url('chemlon/v1/')),
        'nonce' => wp_create_nonce('wp_rest'),
        'orderUrl' => admin_url('admin.php?page=chemlon-orders&id='),
    ]);
    if (str_contains($hook, 'chemlon-checkin')) {
        wp_enqueue_script('chemlon-jsqr', CHEMLON_URL . 'assets/vendor/jsQR.js', [], '1.4.0', true);
    }
});

function chemlon_admin_url(string $page, array $args = []): string
{
    return add_query_arg(array_merge(['page' => $page], $args), admin_url('admin.php'));
}

/** A message shown once after the next redirect. */
function chemlon_admin_notice(string $type, string $message): void
{
    $list = get_transient('chemlon_notice_' . get_current_user_id()) ?: [];
    $list[] = [$type, $message];
    set_transient('chemlon_notice_' . get_current_user_id(), $list, MINUTE_IN_SECONDS * 5);
}

add_action('admin_notices', function (): void {
    $list = get_transient('chemlon_notice_' . get_current_user_id());
    if (!$list) {
        return;
    }
    delete_transient('chemlon_notice_' . get_current_user_id());
    foreach ($list as [$type, $msg]) {
        $cls = ['ok' => 'success', 'error' => 'error', 'info' => 'info', 'warn' => 'warning'][$type] ?? 'info';
        echo '<div class="notice notice-' . esc_attr($cls) . ' is-dismissible"><p>' . esc_html($msg) . '</p></div>';
    }
});

/** Checks capability and nonce of an administration form; stops otherwise. */
function chemlon_admin_check(string $action, string $cap = 'chemlon_manage_tickets'): void
{
    if (!current_user_can($cap)) {
        wp_die('Na túto akciu nemáte oprávnenie.', '', ['response' => 403]);
    }
    check_admin_referer($action);
}

/** Concerts on sale for selects in the administration, newest first. */
function chemlon_admin_sale_concerts(bool $upcomingOnly = false): array
{
    $args = [
        'post_type' => 'chemlon_koncert',
        'post_status' => ['publish', 'draft', 'future', 'private'],
        'numberposts' => 100,
        'meta_key' => '_chemlon_starts_at',
        'orderby' => 'meta_value',
        'order' => $upcomingOnly ? 'ASC' : 'DESC',
        'meta_query' => [['key' => '_chemlon_mode', 'value' => 'sale']],
        'lang' => function_exists('pll_default_language') ? pll_default_language() : '',
    ];
    if ($upcomingOnly) {
        $args['meta_query'][] = ['key' => '_chemlon_starts_at', 'value' => wp_date('Y-m-d 00:00:00'), 'compare' => '>=', 'type' => 'DATETIME'];
    }
    return array_values(array_filter(array_map(fn($p) => chemlon_concert($p->ID), get_posts($args)), fn($c) => $c && $c['id'] === $c['post_id']));
}

function chemlon_admin_dashboard(): void
{
    global $wpdb;
    if (!current_user_can('chemlon_manage_tickets')) {
        wp_safe_redirect(chemlon_admin_url('chemlon-checkin'));
        exit;
    }
    chemlon_expire_stale();
    $orders = chemlon_table('orders');
    $items = chemlon_table('order_items');
    $concerts = array_slice(chemlon_admin_sale_concerts(true), 0, 6);
    $legal = (int)(get_option('chemlon_pages', [])['podmienky'] ?? 0);
    $legalPost = $legal ? get_post($legal) : null;
    $checklist = [
        [chemlon_option('org_address') !== '' && chemlon_option('org_ico') !== '', 'Doplňte názov, sídlo a IČO občianskeho združenia', chemlon_admin_url('chemlon-settings')],
        [chemlon_option('contact_email') !== '' && chemlon_option('contact_phone') !== '', 'Doplňte kontaktný e-mail a telefón', chemlon_admin_url('chemlon-settings')],
        [chemlon_payment_provider() === 'stripe', 'Napojte platobnú bránu Stripe (teraz beží testovací režim)', chemlon_admin_url('chemlon-settings') . '#platby'],
        [chemlon_payment_provider() !== 'stripe' || chemlon_option('stripe_webhook_secret') !== '', 'Nastavte webhook Stripe', chemlon_admin_url('chemlon-settings') . '#platby'],
        [$legalPost && $legalPost->post_modified > $legalPost->post_date, 'Skontrolujte a uložte obchodné podmienky (ideálne s advokátom)', $legal ? get_edit_post_link($legal, 'raw') : ''],
        [is_ssl(), 'Web musí bežať na HTTPS (SSL certifikát na hostingu)', ''],
        [defined('DISABLE_WP_CRON') && DISABLE_WP_CRON, 'Spúšťajte WP-Cron z cronu servera každých 5 minút (návod v NASADENIE.md)', ''],
    ];
    $recent = $wpdb->get_results("SELECT * FROM $orders WHERE status IN ('paid','cancelled') ORDER BY id DESC LIMIT 8", ARRAY_A);
    $openComplaints = (int)$wpdb->get_var('SELECT COUNT(*) FROM ' . chemlon_table('complaints') . " WHERE status IN ('new','in_progress')");
    ?>
    <div class="wrap chemlon-admin">
      <h1>Prehľad predaja</h1>
      <?php if (chemlon_payment_provider() === 'demo'): ?><div class="notice notice-warning inline"><p><strong>Testovací režim:</strong> platby nie sú skutočné. Stripe zapnete v <a href="<?php echo esc_url(chemlon_admin_url('chemlon-settings')); ?>#platby">Nastaveniach</a>.</p></div><?php endif; ?>
      <?php if ($openComplaints): ?><div class="notice notice-info inline"><p>Otvorené reklamácie: <strong><?php echo (int)$openComplaints; ?></strong>. <a href="<?php echo esc_url(chemlon_admin_url('chemlon-complaints')); ?>">Zobraziť</a> (lehota na vybavenie je 30 dní).</p></div><?php endif; ?>
      <div class="chemlon-grid">
        <div class="card chemlon-card">
          <h2>Najbližšie koncerty s predajom</h2>
          <?php if (!$concerts): ?>
            <p>Žiadny koncert s predajom. <a href="<?php echo esc_url(admin_url('post-new.php?post_type=chemlon_koncert')); ?>">Pridať vystúpenie</a></p>
          <?php else: ?>
            <table class="widefat striped"><thead><tr><th>Koncert</th><th>Predané</th><th>Voľné</th><th>Tržba</th><th></th></tr></thead><tbody>
            <?php foreach ($concerts as $c):
                $counts = chemlon_seat_counts((int)$c['id'], true);
                $sold = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $items i JOIN $orders o ON o.id = i.order_id WHERE o.concert_id = %d AND o.status = 'paid'", $c['id']));
                $revenue = (int)$wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(total_cents),0) FROM $orders WHERE concert_id = %d AND status = 'paid'", $c['id'])); ?>
              <tr>
                <td><strong><a href="<?php echo esc_url(get_edit_post_link($c['id'], 'raw')); ?>"><?php echo esc_html($c['title']); ?></a></strong><br><span class="description"><?php echo esc_html(chemlon_date($c['starts_at'])); ?><?php echo $c['status'] === 'draft' ? ' · koncept' : ''; ?></span></td>
                <td><?php echo (int)$sold; ?><?php echo $counts['offline'] ? ' + ' . (int)$counts['offline'] . ' mimo webu' : ''; ?></td>
                <td><?php echo (int)$counts['free']; ?></td>
                <td><?php echo esc_html(chemlon_money($revenue)); ?></td>
                <td><a href="<?php echo esc_url(chemlon_admin_url('chemlon-seats', ['koncert' => $c['id']])); ?>">Sedadlá</a> · <a href="<?php echo esc_url(chemlon_admin_url('chemlon-seats', ['koncert' => $c['id'], 'prehlad' => 1])); ?>">Prehľad</a></td>
              </tr>
            <?php endforeach; ?>
            </tbody></table>
          <?php endif; ?>
        </div>
        <div class="card chemlon-card">
          <h2>Pred spustením predaja</h2>
          <ul class="chemlon-checklist">
            <?php foreach ($checklist as [$done, $text, $url]): ?>
              <li class="<?php echo $done ? 'is-done' : ''; ?>"><span class="dashicons <?php echo $done ? 'dashicons-yes-alt' : 'dashicons-marker'; ?>" aria-hidden="true"></span> <?php echo $url && !$done ? '<a href="' . esc_url($url) . '">' . esc_html($text) . '</a>' : esc_html($text); ?><?php echo $done ? ' <span class="screen-reader-text">(hotovo)</span>' : ''; ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
      <h2>Posledné objednávky</h2>
      <?php chemlon_admin_orders_table($recent); ?>
    </div>
    <?php
}
