<?php
/**
 * WP-CLI commands:
 *   wp chemlon import        imports the content of the previous website (import/content.json)
 *   wp chemlon expire        cancels unpaid orders whose time ran out
 *   wp chemlon anonymize     removes personal data from old orders
 */

defined('ABSPATH') || exit;

WP_CLI::add_command('chemlon import', function (): void {
    $ok = (new Chemlon_Import(fn(string $m) => WP_CLI::log($m)))->run();
    $ok ? WP_CLI::success('Obsah je naimportovaný.') : WP_CLI::error('Import sa nepodaril.');
});

WP_CLI::add_command('chemlon expire', function (): void {
    chemlon_expire_stale();
    WP_CLI::success('Hotovo.');
});

WP_CLI::add_command('chemlon anonymize', function (): void {
    WP_CLI::success('Anonymizované objednávky: ' . chemlon_anonymize_old());
});
