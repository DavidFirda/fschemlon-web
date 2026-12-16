<?php
/**
 * A few safe defaults for a small site with a ticket sale. A security plugin or the server can do more
 * (see NASADENIE.md); nothing here gets in its way.
 */

defined('ABSPATH') || exit;

// XML-RPC is not used by this site and is a common target of password guessing.
add_filter('xmlrpc_enabled', '__return_false');

// Basic security headers for pages of the site (the server may set stricter ones, e.g. HSTS).
add_action('send_headers', function (): void {
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: SAMEORIGIN');
    // The camera is used only by check-in at the door (in the administration).
    header('Permissions-Policy: camera=(self), microphone=(), geolocation=()');
});

// The list of users is not public (it would show login names).
add_filter('rest_endpoints', function (array $endpoints): array {
    if (!is_user_logged_in()) {
        unset($endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)']);
    }
    return $endpoints;
});

// ?author=1 would reveal the login name of the administrator.
add_action('template_redirect', function (): void {
    if (is_author() && !is_user_logged_in()) {
        wp_safe_redirect(home_url('/'), 301);
        exit;
    }
});
