<?php
/**
 * Plugin Name:       FS Chemlon – obsah a vstupenky
 * Description:       Obsah webu Folklórneho súboru Chemlon (vystúpenia, programy, albumy, časti úvodnej stránky, kartičky ľudí) a predaj vstupeniek na miesta v divadelnej sále MsKS Humenné so Stripe.
 * Version:           1.0.0
 * Requires at least: 6.8
 * Requires PHP:      8.1
 * Author:            FS Chemlon
 * License:           GPL-2.0-or-later
 * Text Domain:       chemlon
 * Domain Path:       /languages
 */

defined('ABSPATH') || exit;

const CHEMLON_VERSION = '1.0.0';
const CHEMLON_DB_VERSION = 1;
define('CHEMLON_DIR', __DIR__);
define('CHEMLON_FILE', __FILE__);
define('CHEMLON_URL', plugin_dir_url(__FILE__));

foreach ([
    'helpers', 'i18n', 'settings', 'icons', 'vysivka', 'qr', 'post-types', 'people', 'persons', 'blocks', 'layout', 'shortcodes',
    'tickets/schema', 'tickets/hall', 'tickets/seats', 'tickets/orders', 'tickets/stripe', 'tickets/mail',
    'tickets/front', 'tickets/rest', 'tickets/cron', 'tickets/privacy',
    'hardening', 'images', 'import',
] as $file) {
    require CHEMLON_DIR . "/inc/$file.php";
}
if (is_admin()) {
    foreach (['menu', 'concert-meta', 'orders', 'seats', 'codes', 'complaints', 'checkin', 'settings-page', 'log', 'import-page'] as $file) {
        require CHEMLON_DIR . "/inc/admin/$file.php";
    }
}
if (defined('WP_CLI') && WP_CLI) {
    require CHEMLON_DIR . '/inc/cli.php';
}

register_activation_hook(__FILE__, 'chemlon_activate');
register_deactivation_hook(__FILE__, 'chemlon_deactivate');

function chemlon_activate(): void
{
    chemlon_install_tables();
    chemlon_add_roles();
    chemlon_register_post_types();
    chemlon_schedule_cron();
    flush_rewrite_rules();
}

function chemlon_deactivate(): void
{
    wp_clear_scheduled_hook('chemlon_expire_orders');
    wp_clear_scheduled_hook('chemlon_daily');
    flush_rewrite_rules();
}

add_action('plugins_loaded', function (): void {
    if ((int)get_option('chemlon_db_version') < CHEMLON_DB_VERSION) {
        chemlon_install_tables();
        chemlon_add_roles();
    }
});

add_action('init', function (): void {
    load_plugin_textdomain('chemlon', false, dirname(plugin_basename(__FILE__)) . '/languages');
}, 1);

/**
 * Roles and capabilities.
 *  - chemlon_manage_tickets: concerts on sale, orders, seats, codes, complaints, settings of the sale.
 *  - chemlon_checkin: checking tickets at the door (role Uvádzač has only this).
 */
function chemlon_add_roles(): void
{
    add_role('chemlon_uvadzac', 'Uvádzač', ['read' => true, 'chemlon_checkin' => true]);
    foreach (['administrator', 'editor'] as $name) {
        $role = get_role($name);
        if ($role) {
            $role->add_cap('chemlon_manage_tickets');
            $role->add_cap('chemlon_checkin');
        }
    }
}
