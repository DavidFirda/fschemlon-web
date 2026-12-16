<?php
/** Vstupenky → Záznam zmien (who did what in the sale). */

defined('ABSPATH') || exit;

function chemlon_admin_log(): void
{
    global $wpdb;
    $page = max(1, isset($_GET['strana']) ? absint($_GET['strana']) : 1);
    $table = chemlon_table('log');
    $total = (int)$wpdb->get_var("SELECT COUNT(*) FROM $table");
    $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table ORDER BY id DESC LIMIT 100 OFFSET %d", ($page - 1) * 100), ARRAY_A);
    echo '<div class="wrap chemlon-admin"><h1>Záznam zmien</h1><table class="widefat striped"><thead><tr><th>Kedy</th><th>Kto</th><th>Akcia</th><th>Podrobnosti</th><th>IP</th></tr></thead><tbody>';
    foreach ($rows as $r) {
        printf('<tr><td>%s</td><td>%s</td><td><code>%s</code></td><td>%s</td><td>%s</td></tr>', esc_html($r['created_at']), esc_html($r['user_email'] ?: 'systém / zákazník'), esc_html($r['action']), esc_html($r['details']), esc_html($r['ip']));
    }
    echo '</tbody></table>';
    if ($total > 100) {
        echo '<p class="chemlon-pages">' . paginate_links(['base' => add_query_arg('strana', '%#%'), 'format' => '', 'current' => $page, 'total' => (int)ceil($total / 100)]) . '</p>';
    }
    echo '</div>';
}
