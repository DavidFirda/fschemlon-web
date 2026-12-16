<?php
/**
 * Photos in the best quality, and help for editors to find and change any picture on the site.
 *
 * Quality: uploaded originals are kept up to 4000 px (WordPress would shrink them to 2560 px),
 * smaller versions are made with JPEG/WebP quality 90 (WordPress uses 82) and the browser may choose
 * versions up to 4000 px wide (WordPress allows only 2048 px), so large and sharp screens get sharp photos.
 *
 * Help for editors: signed-in editors see "Obrázky" in the top bar of the site. It marks every picture
 * with its file name, size in pixels, where it is set and a link to change it, and warns when a photo is
 * too small for the place where it is shown.
 */

defined('ABSPATH') || exit;

add_filter('big_image_size_threshold', fn() => 4000);
add_filter('wp_editor_set_quality', fn() => 90);
add_filter('jpeg_quality', fn() => 90);
add_filter('max_srcset_image_width', fn() => 4000);

add_action('after_setup_theme', function (): void {
    // For full-width photos (home page, page headers) on large and sharp screens.
    add_image_size('chemlon-2560', 2560, 2560);
});

add_filter('image_size_names_choose', function (array $sizes): array {
    return $sizes + ['chemlon-2560' => 'Veľmi veľký (2560 px)'];
});

/* ---------- Where a picture comes from (for the "Obrázky" help) ---------- */

$GLOBALS['chemlon_img_ctx'] = ['place' => '', 'owner' => 0];

/** Sets where the next pictures come from; returns the previous setting to restore it. */
function chemlon_img_ctx(array $ctx): array
{
    $prev = $GLOBALS['chemlon_img_ctx'];
    $GLOBALS['chemlon_img_ctx'] = $ctx + ['place' => '', 'owner' => 0];
    return $prev;
}

/** The help is only for signed-in editors, on the website itself (not in the block editor). */
function chemlon_img_help_on(): bool
{
    static $on = null;
    if ($on === null) {
        $on = !is_admin() && !(defined('REST_REQUEST') && REST_REQUEST) && is_user_logged_in() && current_user_can('edit_posts');
    }
    return $on;
}

/** Data attributes describing a picture: file, original size, place, links to change it. */
function chemlon_img_help_attrs(int $id): array
{
    $ctx = $GLOBALS['chemlon_img_ctx'];
    $owner = (int)($ctx['owner'] ?: get_queried_object_id());
    $path = (string)wp_get_original_image_path($id);
    $size = $path && is_readable($path) ? wp_getimagesize($path) : false;
    $meta = wp_get_attachment_metadata($id) ?: [];
    $attrs = [
        'data-chemlon-img' => (string)$id,
        'data-img-name' => $path ? wp_basename($path) : '',
        'data-img-w' => (string)($size[0] ?? $meta['width'] ?? 0),
        'data-img-h' => (string)($size[1] ?? $meta['height'] ?? 0),
        'data-img-place' => (string)($ctx['place'] ?: 'Obrázok'),
        'data-img-media' => (string)get_edit_post_link($id, 'raw'),
    ];
    if ($owner && current_user_can('edit_post', $owner)) {
        $attrs['data-img-edit'] = (string)get_edit_post_link($owner, 'raw');
    }
    return $attrs;
}

/** Pictures inside page texts (image and gallery blocks). */
add_filter('wp_content_img_tag', function (string $tag, string $context, int $id): string {
    if (!$id || !chemlon_img_help_on() || str_contains($tag, 'data-chemlon-img')) {
        return $tag;
    }
    $prev = chemlon_img_ctx(['place' => 'Obrázok v texte (blok Obrázok alebo Galéria)', 'owner' => (int)get_the_ID()]);
    $attrs = chemlon_img_help_attrs($id);
    chemlon_img_ctx($prev);
    $html = '';
    foreach ($attrs as $k => $v) {
        $html .= ' ' . $k . '="' . esc_attr($v) . '"';
    }
    return preg_replace('/^<img\b/', '<img' . $html, $tag, 1) ?? $tag;
}, 10, 3);

/* ---------- The switch in the top bar ---------- */

add_action('admin_bar_menu', function (WP_Admin_Bar $bar): void {
    if (!chemlon_img_help_on()) {
        return;
    }
    $bar->add_node([
        'id' => 'chemlon-images',
        'title' => '<span class="ab-icon dashicons dashicons-format-image" aria-hidden="true"></span><span class="ab-label">Obrázky</span>',
        'href' => '#chemlon-obrazky',
        'meta' => ['title' => 'Ukázať, odkiaľ je každý obrázok na stránke a ako ho zmeniť'],
    ]);
}, 90);

add_action('wp_enqueue_scripts', function (): void {
    if (!chemlon_img_help_on()) {
        return;
    }
    wp_enqueue_style('chemlon-image-help', CHEMLON_URL . 'assets/css/image-help.css', [], CHEMLON_VERSION);
    wp_enqueue_script('chemlon-image-help', CHEMLON_URL . 'assets/js/image-help.js', [], CHEMLON_VERSION, ['in_footer' => true, 'strategy' => 'defer']);
    wp_localize_script('chemlon-image-help', 'chemlonImageHelp', [
        'logo' => admin_url('customize.php?autofocus[control]=custom_logo&url=' . rawurlencode((string)(is_singular() ? get_permalink() : home_url('/')))),
    ]);
});
