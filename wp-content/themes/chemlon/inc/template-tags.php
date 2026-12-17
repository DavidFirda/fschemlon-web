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
function chemlon_theme_content(?WP_Post $post = null, string $content = ''): void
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
        $flush = function () use (&$prose): void {
            if ($prose) {
                $html = wp_filter_content_tags(do_shortcode(do_blocks(serialize_blocks($prose))));
                if (trim(wp_strip_all_tags($html, true)) !== '' || str_contains($html, '<img') || str_contains($html, '<iframe')) {
                    echo '<div class="prose">' . chemlon_theme_heading_ids($html) . '</div>';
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
            echo render_block($b);
        }
        $flush();
        $inner = (string)ob_get_clean();
        if (trim($inner) !== '') {
            echo '<div class="section section--tight page-column"><div class="wrap">' . $inner . '</div></div>';
        }
    }
}

/** Headings of a text get ids, so a link can lead to them (#nazov-casti). */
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

/** "Spoznajte tiež" under a group page: cards with the photo and name of the other groups. */
function chemlon_theme_other_groups(WP_Post $post): void
{
    $self = chemlon_original($post->ID);
    $others = array_values(array_filter(chemlon_group_pages(), fn($g) => chemlon_original($g->ID) !== $self));
    if (!$others) {
        return;
    }
    ?>
<section class="section section--tint other-groups" aria-labelledby="spoznajte-h">
  <div class="wrap">
    <h2 class="next-pages-title" id="spoznajte-h"><?php esc_html_e('Spoznajte tiež', 'chemlon'); ?></h2>
    <ul class="next-cards next-cards--groups" role="list">
      <?php foreach ($others as $g):
          $img = (int)get_post_thumbnail_id($g) ?: (int)get_post_thumbnail_id(chemlon_original($g->ID)); ?>
      <li>
        <a class="next-card" href="<?php echo esc_url(get_permalink($g)); ?>">
          <span class="next-card-photo<?php echo $img ? '' : ' next-card-photo--empty'; ?>"><?php if ($img) { echo chemlon_img($img, 'medium_large', '(min-width: 1100px) 25vw, (min-width: 600px) 45vw, 120px'); } ?></span>
          <span class="next-card-body">
            <span class="next-card-title"><?php echo esc_html(get_the_title($g)); ?></span>
            <span class="next-card-go"><?php esc_html_e('Viac o zložke', 'chemlon'); ?> <?php echo chemlon_icon('sipka'); ?></span>
          </span>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
    <?php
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

/** Facebook and Instagram as icons in the header on a computer (on phones and tablets they are in the menu). */
function chemlon_theme_header_socials(string $where): void
{
    $socials = chemlon_theme_socials();
    if (!$socials) {
        return;
    }
    echo '<ul class="header-socials header-socials--' . esc_attr($where) . '" role="list">';
    foreach ($socials as $ic => [$href, $label]) {
        echo '<li><a href="' . esc_url($href) . '" rel="noopener" target="_blank" title="' . esc_attr($label) . '">' . chemlon_icon($ic) . '<span class="sr-only">' . esc_html($label) . '</span></a></li>';
    }
    echo '</ul>';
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
