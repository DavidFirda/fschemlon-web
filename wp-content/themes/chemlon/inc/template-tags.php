<?php
/**
 * Pieces of the templates: page heads, the layout of block content, header and footer helpers.
 */

defined('ABSPATH') || exit;

/**
 * Lays out the blocks of a post: section blocks (Úvod, O súbore …) span the full width with their own
 * background, cards (Ľudia, Programy, Albumy, the sale) sit in the page column, and ordinary text goes
 * into a readable column. $tight = the text starts right under a page head.
 */
function chemlon_theme_content(?WP_Post $post = null, string $content = '', bool $aside = false): void
{
    $post = $post ?: get_post();
    $content = $content !== '' ? $content : (string)($post->post_content ?? '');
    if (!has_blocks($content)) {
        if (trim($content) !== '') {
            echo '<div class="section section--tight"><div class="wrap"><div class="prose">' . wp_filter_content_tags(do_shortcode(wpautop($content))) . '</div></div></div>';
        }
        return;
    }
    $groups = [];
    foreach (parse_blocks($content) as $b) {
        if ($b['blockName'] === null && trim((string)$b['innerHTML']) === '') {
            continue;
        }
        $layout = function_exists('chemlon_block_layout') ? chemlon_block_layout($b) : 'prose';
        $last = count($groups) - 1;
        if ($layout !== 'section' && $last >= 0 && $groups[$last][0] === 'column') {
            $groups[$last][1][] = [$layout, $b];
        } elseif ($layout === 'section') {
            $groups[] = ['section', $b];
        } else {
            $groups[] = ['column', [[$layout, $b]]];
        }
    }
    foreach ($groups as [$kind, $data]) {
        if ($kind === 'section') {
            echo render_block($data); // Rendered by the block (escaped there).
            continue;
        }
        // An empty paragraph (the editor adds one when you click below the last block) must not leave an
        // empty strip in the page, so the column is printed only when something is in it.
        ob_start();
        $prose = [];
        $flush = function () use (&$prose, &$aside, $post): void {
            if ($prose) {
                $html = wp_filter_content_tags(do_shortcode(do_blocks(serialize_blocks($prose))));
                if (trim(wp_strip_all_tags($html, true)) !== '' || str_contains($html, '<img') || str_contains($html, '<iframe')) {
                    $html = chemlon_theme_heading_ids($html);
                    // The first block of text gets the side panel next to it, so the page uses its whole width.
                    $side = $aside && $post ? chemlon_theme_aside($post, $html) : '';
                    $aside = false;
                    echo $side !== '' ? '<div class="page-split"><div class="prose">' . $html . '</div>' . $side . '</div>' : '<div class="prose">' . $html . '</div>';
                }
                $prose = [];
            }
        };
        foreach ($data as [$layout, $b]) {
            if ($layout === 'prose') {
                $prose[] = $b;
                continue;
            }
            $flush();
            $block = render_block($b);
            // The account and the complaint form sit next to the side panel too (links to the documents).
            if ($aside && $post && in_array($b['blockName'], ['chemlon/ucet', 'chemlon/reklamacia'], true) && trim($block) !== '') {
                $side = chemlon_theme_aside($post, '');
                $aside = false;
                $block = $side !== '' ? '<div class="page-split"><div class="page-main">' . $block . '</div>' . $side . '</div>' : $block;
            }
            echo $block;
        }
        $flush();
        $inner = (string)ob_get_clean();
        if (trim($inner) !== '') {
            echo '<div class="section section--tight page-column"><div class="wrap">' . $inner . '</div></div>';
        }
    }
}

/** Pages with the side panel: ordinary pages, groups and programmes; not the checkout and the order (they need the width). */
function chemlon_theme_has_aside(WP_Post $post): bool
{
    if (!function_exists('chemlon_page_id')) {
        return false;
    }
    foreach (['pokladna', 'objednavka'] as $key) {
        if (chemlon_page_id($key) === (int)$post->ID) {
            return false;
        }
    }
    return (bool)apply_filters('chemlon_theme_has_aside', true, $post);
}

/** Headings of a text get ids, so the side panel can link to them. */
function chemlon_theme_heading_ids(string $html): string
{
    $used = [];
    return (string)preg_replace_callback('~<h2\b([^>]*)>(.*?)</h2>~is', function ($m) use (&$used) {
        if (preg_match('~\sid=~i', $m[1])) {
            return $m[0];
        }
        $id = sanitize_title(wp_strip_all_tags($m[2])) ?: 'cast';
        $base = $id;
        for ($i = 2; isset($used[$id]); $i++) {
            $id = $base . '-' . $i;
        }
        $used[$id] = true;
        return '<h2' . $m[1] . ' id="' . esc_attr($id) . '">' . $m[2] . '</h2>';
    }, $html);
}

/**
 * Side panel of a page: "Na tejto stránke" (headings of the text, when there are at least two),
 * links to related pages and a short contact. Related pages: other groups on a group page, the documents
 * on a ticket or legal page, otherwise the menu "Bočný panel – ďalšie stránky".
 */
function chemlon_theme_aside(WP_Post $post, string $html): string
{
    $parts = [];
    preg_match_all('~<h2\b[^>]*\sid="([^"]+)"[^>]*>(.*?)</h2>~is', $html, $hm, PREG_SET_ORDER);
    if (count($hm) >= 2) {
        $items = '';
        foreach ($hm as $h) {
            $items .= '<li><a href="#' . esc_attr($h[1]) . '">' . esc_html(wp_strip_all_tags($h[2])) . '</a></li>';
        }
        $parts[] = '<nav class="side-box side-toc" aria-labelledby="side-toc-h"><h2 class="side-box-title" id="side-toc-h">' . esc_html__('Na tejto stránke', 'chemlon') . '</h2><ol>' . $items . '</ol></nav>';
    }

    $links = [];
    $title = __('Ďalej na webe', 'chemlon');
    $menuLinks = function (string $location) use ($post): array {
        $out = [];
        $locations = get_nav_menu_locations();
        if (empty($locations[$location])) {
            return $out;
        }
        // get_nav_menu_locations() already gives the menus of the page's language (Polylang).
        foreach ((array)wp_get_nav_menu_items((int)$locations[$location]) as $it) {
            if ((int)$it->object_id === (int)$post->ID && $it->object === 'page') {
                continue;
            }
            $out[] = [$it->url, $it->title];
        }
        return $out;
    };
    if (get_page_template_slug($post) === 'template-zlozka.php') {
        $title = __('Ďalšie zložky', 'chemlon');
        foreach (chemlon_group_pages() as $g) {
            if ((int)$g->ID !== (int)$post->ID) {
                $links[] = [get_permalink($g), get_the_title($g)];
            }
        }
    } else {
        $legal = $menuLinks('legal');
        $legalIds = [];
        $locations = get_nav_menu_locations();
        if (!empty($locations['legal'])) {
            foreach ((array)wp_get_nav_menu_items((int)$locations['legal']) as $it) {
                $legalIds[] = (int)$it->object_id;
            }
        }
        if (in_array((int)$post->ID, $legalIds, true)) {
            $title = __('Vstupenky a dokumenty', 'chemlon');
            $links = $legal;
        } else {
            $links = $menuLinks('related');
            if (!$links) {
                foreach (['o-subore', 'historia', 'program', 'galeria', 'pre-organizatorov', 'kontakt'] as $key) {
                    $id = function_exists('chemlon_page_id') ? chemlon_page_id($key) : 0;
                    if ($id && $id !== (int)$post->ID) {
                        $links[] = [get_permalink($id), get_the_title($id)];
                    }
                }
            }
        }
    }
    if ($links) {
        $items = '';
        foreach ($links as [$url, $label]) {
            $items .= '<li><a href="' . esc_url($url) . '"><span>' . esc_html($label) . '</span>' . chemlon_icon('sipka') . '</a></li>';
        }
        $parts[] = '<nav class="side-box side-links" aria-labelledby="side-links-h"><h2 class="side-box-title" id="side-links-h">' . esc_html($title) . '</h2><ul>' . $items . '</ul></nav>';
    }

    $kontakt = function_exists('chemlon_page_id') ? chemlon_page_id('kontakt') : 0;
    $phone = (string)chemlon_option('contact_phone');
    $mail = (string)chemlon_option('contact_email');
    if ($kontakt !== (int)$post->ID && ($phone !== '' || $mail !== '')) {
        $c = '<div class="side-box side-contact"><h2 class="side-box-title">' . esc_html__('Máte otázku?', 'chemlon') . '</h2>';
        if ($phone !== '') {
            $c .= '<p class="side-phone"><a href="tel:' . esc_attr(chemlon_tel($phone)) . '">' . chemlon_icon('telefon') . esc_html($phone) . '</a></p>';
        }
        if ($mail !== '') {
            $c .= '<p class="side-mail"><a href="mailto:' . esc_attr($mail) . '">' . esc_html($mail) . '</a></p>';
        }
        $parts[] = $c . '</div>';
    }
    return $parts ? '<aside class="page-aside">' . implode('', $parts) . '</aside>' : '';
}

/** Header of a page: a photo with the kerchief edge when the page has a featured image, else plain. */
function chemlon_theme_page_head(array $o): void
{
    $o += ['title' => '', 'lead' => '', 'image' => 0, 'meta' => '', 'class' => ''];
    if ($o['image'] && wp_attachment_is_image($o['image'])) {
        $prev = function_exists('chemlon_img_ctx') ? chemlon_img_ctx(['place' => 'Obrázok stránky (v editore vpravo: Obrázok)', 'owner' => (int)get_queried_object_id()]) : null;
        echo '<header class="cover ' . esc_attr($o['class']) . '"><div class="cover-media">' . chemlon_img((int)$o['image'], 'chemlon-hero', '100vw', '', false) . '</div><div class="wrap cover-content">';
        echo '<h1>' . esc_html($o['title']) . '</h1>';
        if ($o['lead'] !== '') {
            echo '<p class="lead">' . esc_html($o['lead']) . '</p>';
        }
        echo '</div>' . chemlon_kerchief_edge('cover-edge') . '</header>';
        if ($prev !== null) {
            chemlon_img_ctx($prev);
        }
        return;
    }
    echo '<header class="page-head ' . esc_attr($o['class']) . '"><div class="wrap">';
    echo '<h1>' . esc_html($o['title']) . '</h1>';
    if ($o['lead'] !== '') {
        echo '<p class="lead">' . esc_html($o['lead']) . '</p>';
    }
    if ($o['meta'] !== '') {
        echo '<p class="album-meta">' . esc_html($o['meta']) . '</p>';
    }
    echo '</div></header>';
}

/** Lead under the title: the page's excerpt written by the editor (never generated from the text). */
function chemlon_theme_lead(WP_Post $post): string
{
    return has_excerpt($post) ? (string)$post->post_excerpt : '';
}

/** Pages of the sale show a note about the test mode while Stripe is not connected. */
function chemlon_theme_is_sale_page(): bool
{
    if (is_singular('chemlon_koncert')) {
        return true;
    }
    if (is_page()) {
        $id = chemlon_original((int)get_queried_object_id());
        $pages = get_option('chemlon_pages', []);
        return in_array($id, array_map('intval', [$pages['pokladna'] ?? 0, $pages['objednavka'] ?? 0, $pages['program'] ?? 0]), true);
    }
    return false;
}

/** Home address in the current language. */
function chemlon_theme_home(): string
{
    return function_exists('pll_home_url') ? pll_home_url() : home_url('/');
}

/** The other language for the switch in the header: [slug, name, url] or null. */
function chemlon_theme_other_language(): ?array
{
    if (!function_exists('chemlon_language_links') || !get_theme_mod('chemlon_lang_switch', true)) {
        return null;
    }
    foreach (chemlon_language_links() as $l) {
        if (!$l['current']) {
            return $l;
        }
    }
    return null;
}

function chemlon_theme_socials(): array
{
    if (!chemlon_theme_ready()) {
        return [];
    }
    return array_filter([
        'facebook' => [(string)chemlon_option('facebook_url'), 'Facebook'],
        'instagram' => [(string)chemlon_option('instagram_url'), 'Instagram'],
    ], fn($s) => $s[0] !== '');
}

/** Description and sharing picture when no SEO plugin takes care of it. */
function chemlon_theme_meta(): void
{
    if (defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('THE_SEO_FRAMEWORK_VERSION') || class_exists('AIOSEO\Plugin\AIOSEO')) {
        return;
    }
    $desc = get_bloginfo('description');
    $share = (int)get_theme_mod('chemlon_share_image');
    $image = $share && ($src = wp_get_attachment_image_url($share, 'large')) ? $src : get_template_directory_uri() . '/assets/img/og-chemlon.jpg';
    $title = wp_get_document_title();
    if (is_singular()) {
        $post = get_queried_object();
        if ($post instanceof WP_Post) {
            if (has_excerpt($post)) {
                $desc = wp_strip_all_tags($post->post_excerpt);
            }
            $thumb = (int)get_post_thumbnail_id($post);
            if (!$thumb && is_front_page() && function_exists('chemlon_gallery_ids')) {
                foreach (parse_blocks($post->post_content) as $b) {
                    if ($b['blockName'] === 'chemlon/uvod' && !empty($b['attrs']['images'][0])) {
                        $thumb = (int)$b['attrs']['images'][0];
                        break;
                    }
                }
            }
            if ($thumb && ($src = wp_get_attachment_image_url($thumb, 'large'))) {
                $image = $src;
            }
        }
    }
    $locale = function_exists('chemlon_lang') && chemlon_lang() === 'en' ? 'en_GB' : 'sk_SK';
    printf("<meta name=\"description\" content=\"%s\">\n", esc_attr($desc));
    printf("<meta property=\"og:title\" content=\"%s\">\n<meta property=\"og:description\" content=\"%s\">\n<meta property=\"og:image\" content=\"%s\">\n<meta property=\"og:locale\" content=\"%s\">\n<meta property=\"og:type\" content=\"website\">\n", esc_attr($title), esc_attr($desc), esc_url($image), esc_attr($locale));
}

/** Pages of the sale are not indexed. */
add_filter('wp_robots', function (array $robots): array {
    if (function_exists('chemlon_original') && is_page()) {
        $pages = get_option('chemlon_pages', []);
        $id = chemlon_original((int)get_queried_object_id());
        if (in_array($id, array_map('intval', [$pages['pokladna'] ?? 0, $pages['objednavka'] ?? 0, $pages['ucet'] ?? 0]), true)) {
            $robots['noindex'] = true;
            $robots['follow'] = true;
        }
    }
    return $robots;
});

/** Fallback for the main menu before menus are set up. */
function chemlon_theme_menu_fallback(): string
{
    $out = '';
    foreach (['program' => __('Program', 'chemlon'), 'o-subore' => __('O súbore', 'chemlon'), 'galeria' => __('Galéria', 'chemlon'), 'kontakt' => __('Kontakt', 'chemlon')] as $key => $label) {
        $id = function_exists('chemlon_page_id') ? chemlon_page_id($key) : 0;
        if ($id) {
            $out .= '<li><a href="' . esc_url(get_permalink($id)) . '"' . (is_page($id) ? ' aria-current="page"' : '') . '>' . esc_html($label) . '</a></li>';
        }
    }
    return $out;
}
