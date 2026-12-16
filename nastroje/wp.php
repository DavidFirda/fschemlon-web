<?php
// Tiny CLI runner for the test site: php tools/wp.php 'php code using WordPress'
if (PHP_SAPI !== 'cli') exit;
$_SERVER['HTTP_HOST'] = parse_url(getenv('CHEMLON_BASE') ?: 'http://localhost:8888', PHP_URL_HOST) . (($p = parse_url(getenv('CHEMLON_BASE') ?: 'http://localhost:8888', PHP_URL_PORT)) ? ':' . $p : '');
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SERVER_NAME'] = '127.0.0.1';
$_SERVER['REQUEST_METHOD'] = 'GET';
define('WP_ADMIN', getenv('WPADMIN') === '1');
require rtrim(getenv('CHEMLON_WP') ?: '/var/www/html', '/') . '/wp-load.php';
if (getenv('WPADMIN') === '1') { require_once ABSPATH . 'wp-admin/includes/admin.php'; }
if (getenv('WPUSER')) { wp_set_current_user((int)getenv('WPUSER')); }
eval($argv[1]);
