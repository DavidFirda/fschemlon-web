<?php
/**
 * Deleting the plugin keeps orders and settings: orders are accounting records. To remove everything,
 * add define('CHEMLON_DELETE_DATA', true); to wp-config.php before deleting the plugin.
 */
defined('WP_UNINSTALL_PLUGIN') || exit;

if (!defined('CHEMLON_DELETE_DATA') || !CHEMLON_DELETE_DATA) {
    return;
}
global $wpdb;
foreach (['ticket_types', 'seat_states', 'codes', 'orders', 'order_items', 'seat_locks', 'complaints', 'log', 'payment_events'] as $t) {
    $wpdb->query('DROP TABLE IF EXISTS ' . $wpdb->prefix . 'chemlon_' . $t);
}
foreach (['chemlon_settings', 'chemlon_pages', 'chemlon_hall_blocked', 'chemlon_secret', 'chemlon_db_version'] as $o) {
    delete_option($o);
}
remove_role('chemlon_uvadzac');
