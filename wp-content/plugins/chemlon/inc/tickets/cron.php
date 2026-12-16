<?php
/**
 * Background jobs (WP-Cron): every 5 minutes unpaid orders expire, once a day old orders are anonymised
 * and temporary files are removed. On a live site WP-Cron should be run by the server's cron
 * (see NASADENIE.md), so it does not depend on visitors.
 */

defined('ABSPATH') || exit;

add_filter('cron_schedules', function (array $s): array {
    $s['chemlon_5min'] = ['interval' => 5 * MINUTE_IN_SECONDS, 'display' => 'Každých 5 minút'];
    return $s;
});

function chemlon_schedule_cron(): void
{
    if (!wp_next_scheduled('chemlon_expire_orders')) {
        wp_schedule_event(time() + 60, 'chemlon_5min', 'chemlon_expire_orders');
    }
    if (!wp_next_scheduled('chemlon_daily')) {
        wp_schedule_event(strtotime('tomorrow 03:17'), 'daily', 'chemlon_daily');
    }
}
add_action('init', 'chemlon_schedule_cron');

add_action('chemlon_expire_orders', 'chemlon_expire_stale');

add_action('chemlon_daily', function (): void {
    global $wpdb;
    chemlon_anonymize_old();
    // Processed Stripe events older than 90 days are no longer needed.
    $wpdb->query($wpdb->prepare('DELETE FROM ' . chemlon_table('payment_events') . ' WHERE created_at < %s', chemlon_local(time() - 90 * DAY_IN_SECONDS)));
    // Leftovers of e-mail attachments.
    $dir = trailingslashit(wp_upload_dir()['basedir']) . 'chemlon-tmp';
    foreach (glob($dir . '/*/*') ?: [] as $f) {
        if (filemtime($f) < time() - DAY_IN_SECONDS) {
            @unlink($f);
            @rmdir(dirname($f));
        }
    }
});
