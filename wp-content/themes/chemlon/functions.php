<?php
/**
 * FS Chemlon theme. The look of the site; content types, blocks and the ticket sale are in the plugin
 * "FS Chemlon – obsah a vstupenky", which this theme needs.
 */

defined('ABSPATH') || exit;

const CHEMLON_THEME_VERSION = '1.0.0';

require __DIR__ . '/inc/template-tags.php';
require __DIR__ . '/inc/customizer.php';

add_action('after_setup_theme', function (): void {
    load_theme_textdomain('chemlon', get_template_directory() . '/languages');
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets']);
    add_theme_support('responsive-embeds');
    // Logo: Vzhľad → Prispôsobiť → Identita webu. Without one, the built-in logo is used (boot with the hat + "Chemlon").
    add_theme_support('custom-logo', ['flex-width' => true, 'flex-height' => true, 'unlink-homepage-logo' => true]);
    add_theme_support('editor-styles');
    add_editor_style(['assets/css/site.css', 'assets/css/editor.css']);
    remove_theme_support('core-block-patterns');
    register_nav_menus([
        'primary' => 'Hlavné menu',
        'footer' => 'Pätička – odkazy pod kontaktom',
        'legal' => 'Pätička – vstupenky a dokumenty',
    ]);
    set_post_thumbnail_size(1200, 800, true);
    add_image_size('chemlon-hero', 2000, 1333);
});

/** Pages need the plugin; without it the visitor sees a short message instead of a broken page. */
function chemlon_theme_ready(): bool
{
    return function_exists('chemlon_view');
}

add_action('admin_notices', function (): void {
    if (!chemlon_theme_ready() && current_user_can('activate_plugins')) {
        echo '<div class="notice notice-error"><p>Téma FS Chemlon potrebuje plugin <strong>FS Chemlon – obsah a vstupenky</strong>. Zapnite ho v časti Pluginy.</p></div>';
    }
});

add_action('wp_enqueue_scripts', function (): void {
    $uri = get_template_directory_uri();
    wp_enqueue_style('chemlon', $uri . '/assets/css/site.css', [], CHEMLON_THEME_VERSION);
    wp_enqueue_script('chemlon', $uri . '/assets/js/site.js', [], CHEMLON_THEME_VERSION, ['in_footer' => true, 'strategy' => 'defer']);
    // Core block styles are needed only for the few core blocks in texts; the global presets are not used.
    wp_dequeue_style('classic-theme-styles');
});

/** Runs before the first paint: marks JS and applies the remembered dark theme without flashing. */
add_action('wp_head', function (): void {
    $boot = (string)file_get_contents(get_template_directory() . '/assets/js/boot.js');
    echo '<script>' . $boot . "</script>\n"; // Our own file, not user input.
}, 1);

add_action('wp_head', function (): void {
    $uri = get_template_directory_uri() . '/assets';
    echo '<meta name="theme-color" content="#FBF7F0">' . "\n";
    echo '<link rel="preload" href="' . esc_url($uri . '/fonts/fraunces-latin.woff2') . '" as="font" type="font/woff2" crossorigin>' . "\n";
    echo '<link rel="preload" href="' . esc_url($uri . '/fonts/instrument-sans-latin.woff2') . '" as="font" type="font/woff2" crossorigin>' . "\n";
    echo '<link rel="preload" href="' . esc_url($uri . '/fonts/literata-latin.woff2') . '" as="font" type="font/woff2" crossorigin>' . "\n";
    if (!has_site_icon()) {
        echo '<link rel="icon" href="' . esc_url($uri . '/img/favicon.svg') . '" type="image/svg+xml">' . "\n";
        echo '<link rel="icon" href="' . esc_url($uri . '/img/favicon.ico') . '" sizes="48x48">' . "\n";
        echo '<link rel="apple-touch-icon" href="' . esc_url($uri . '/img/apple-touch-icon.png') . '">' . "\n";
    }
    chemlon_theme_meta();
    chemlon_theme_logo_css();
}, 2);

/**
 * The uploaded logo replaces the built-in one everywhere (header, home page, footer, login).
 * By default it is coloured by the site (blue in the header, white on photos) – it needs a transparent
 * background; with "Logo vo vlastných farbách" it is shown as it is.
 */
function chemlon_theme_logo_url(): array
{
    $id = (int)get_theme_mod('custom_logo');
    if (!$id || !wp_attachment_is_image($id)) {
        return [];
    }
    $src = wp_get_attachment_image_src($id, 'full');
    return $src ? ['url' => $src[0], 'w' => (int)$src[1], 'h' => (int)$src[2]] : [];
}

/**
 * The logo as HTML: the built-in one is an SVG whose colours come from the CSS (blue lettering on light
 * pages, white on photos; the boot in its own colours). An uploaded logo is a mask, see above.
 * Each file assets/img/logo-*.svg holds one symbol „logo“; its parts read --cizma-* and currentColor.
 */
function chemlon_theme_logo(string $class, string $label = ''): string
{
    $aria = $label !== '' ? ' role="img" aria-label="' . esc_attr($label) . '"' : ' aria-hidden="true"';
    if (chemlon_theme_logo_url()) {
        return '<span class="' . esc_attr($class) . '"' . $aria . '></span>';
    }
    $style = chemlon_theme_logo_style();
    [$w, $h] = $style === 'napis' ? [1945, 468] : [2576, 660];
    $src = get_template_directory_uri() . '/assets/img/logo-' . $style . '.svg?v=6#logo';
    return '<svg class="' . esc_attr($class . ' logo-svg logo-svg--' . $style) . '" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '"' . $aria . ' focusable="false"><use href="' . esc_url($src) . '"/></svg>';
}

/** Built-in logo: farebne (coloured boot), jednofarebne (boot in the colour of the lettering), napis (lettering only). */
function chemlon_theme_logo_style(): string
{
    $style = (string)get_theme_mod('chemlon_logo_style', 'farebne');
    return in_array($style, ['farebne', 'jednofarebne', 'napis'], true) ? $style : 'farebne';
}

function chemlon_theme_logo_css(): void
{
    $logo = chemlon_theme_logo_url();
    if (!$logo) {
        // Band on the hat: its colour on the white logo (photos, footer, dark mode) and on the coloured one.
        $css = '';
        foreach (['--pas-biele' => 'chemlon_logo_band_white', '--pas-farebne' => 'chemlon_logo_band'] as $var => $mod) {
            $color = sanitize_hex_color((string)get_theme_mod($mod, ''));
            $css .= $color ? $var . ':' . $color . ';' : '';
        }
        echo $css !== '' ? '<style id="chemlon-logo">:root{' . $css . '}</style>' . "\n" : '';
        return;
    }
    $url = esc_url($logo['url']);
    $ratio = $logo['w'] && $logo['h'] ? $logo['w'] . ' / ' . $logo['h'] : '4 / 1';
    echo '<style id="chemlon-logo">:root{--logo-mask:url("' . $url . '");--logo-img:url("' . $url . '");--logo-ratio:' . esc_attr($ratio) . '}</style>' . "\n";
}

/**
 * Does the page open with a photo? Then the header lies over it with a white logo and menu.
 * That is a page starting with the block "Úvod s fotkami", or a page, group, programme or concert with a photo.
 * On every other page the header is transparent too, just with dark text.
 */
function chemlon_theme_hero_header(): bool
{
    static $on = null;
    if ($on !== null) {
        return $on;
    }
    $on = false;
    $post = get_queried_object();
    if (!$post instanceof WP_Post || !is_singular()) {
        return $on;
    }
    if (has_blocks($post->post_content)) {
        foreach (parse_blocks($post->post_content) as $b) {
            if ($b['blockName'] !== null) {
                if ($b['blockName'] === 'chemlon/uvod') {
                    return $on = true;
                }
                break;
            }
        }
    }
    if (is_front_page() || is_page_template('template-sekcie.php') || is_singular('chemlon_album')) {
        return $on;
    }
    $ready = chemlon_theme_ready();
    if (is_singular('chemlon_koncert')) {
        $c = $ready ? chemlon_concert($post->ID) : null;
        $image = $c ? (int)$c['image_id'] : 0;
    } else {
        $image = (int)get_post_thumbnail_id($post);
        if (!$image && $ready && is_singular('chemlon_program')) {
            $image = (int)get_post_thumbnail_id(chemlon_original($post->ID));
        }
    }
    return $on = $image > 0 && wp_attachment_is_image($image);
}

add_filter('body_class', function (array $classes): array {
    if (chemlon_theme_hero_header()) {
        $classes[] = 'has-hero-header';
    }
    if (get_theme_mod('chemlon_logo_colors') && chemlon_theme_logo_url()) {
        $classes[] = 'has-color-logo';
    }
    if (get_theme_mod('chemlon_vzor', 'ruze') === 'kriziky') {
        $classes[] = 'vzor-kriziky';
    }
    return $classes;
});

add_filter('document_title_separator', fn() => '–');

/* ---------- Leaner output ---------- */
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('admin_print_scripts', 'print_emoji_detection_script');
remove_action('admin_print_styles', 'print_emoji_styles');
remove_action('wp_head', 'wp_generator');
remove_action('wp_head', 'wlwmanifest_link');
remove_action('wp_head', 'rsd_link');
remove_action('wp_head', 'wp_shortlink_wp_head');
add_filter('the_generator', '__return_empty_string');

/* ---------- Login page in the colours of the ensemble ---------- */
add_action('login_enqueue_scripts', function (): void {
    $own = chemlon_theme_logo_url();
    $logo = esc_url($own ? $own['url'] : get_template_directory_uri() . '/assets/img/logo-chemlon.svg');
    echo '<style>
      body.login { background: #FBF7F0; font-family: "Instrument Sans", system-ui, sans-serif; }
      body.login h1 a, body.login .wp-login-logo a { background: none; display: block; width: auto; height: 78px; margin: 0 auto 1.5rem; text-indent: 0; overflow: hidden; font-size: 0; }
      body.login h1 a::before { content: ""; display: block; width: 300px; height: 78px; margin: 0 auto; background: #0045A4; -webkit-mask: url("' . $logo . '") center / contain no-repeat; mask: url("' . $logo . '") center / contain no-repeat; }
      .login form { border-radius: 14px; border-color: #E5DACB; box-shadow: none; }
      .wp-core-ui .button-primary { background: #DE2410; border-color: #DE2410; border-radius: 999px; }
      .wp-core-ui .button-primary:hover, .wp-core-ui .button-primary:focus { background: #B81C0B; border-color: #B81C0B; }
      .login #backtoblog a, .login #nav a { color: #0045A4; }
    </style>';
});
add_filter('login_headerurl', fn() => home_url('/'));
add_filter('login_headertext', fn() => get_bloginfo('name'));

/** Body classes: the dark theme is applied by boot.js; this marks pages of the sale. */
add_filter('body_class', function (array $classes): array {
    if (chemlon_theme_ready() && chemlon_theme_is_sale_page()) {
        $classes[] = 'is-sale-page';
    }
    return $classes;
});

/** Links to a part of a page (/#zlozky) are never "the current page" in the menu. */
add_filter('nav_menu_link_attributes', function (array $atts): array {
    if (!empty($atts['href']) && str_contains((string)$atts['href'], '#')) {
        unset($atts['aria-current']);
    }
    return $atts;
});
