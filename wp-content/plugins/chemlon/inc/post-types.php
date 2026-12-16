<?php
/**
 * Content types: Vystúpenia (concerts and other performances), Programy súboru, Albumy fotografií.
 * Group pages (Zložky súboru) are ordinary pages with the page template "Zložka súboru".
 */

defined('ABSPATH') || exit;

add_action('init', 'chemlon_register_post_types');

function chemlon_register_post_types(): void
{
    register_post_type('chemlon_koncert', [
        'labels' => [
            'name' => 'Vystúpenia',
            'singular_name' => 'Vystúpenie',
            'menu_name' => 'Vystúpenia',
            'add_new' => 'Pridať vystúpenie',
            'add_new_item' => 'Pridať vystúpenie',
            'edit_item' => 'Upraviť vystúpenie',
            'new_item' => 'Nové vystúpenie',
            'view_item' => 'Zobraziť vystúpenie',
            'search_items' => 'Hľadať vystúpenia',
            'not_found' => 'Žiadne vystúpenia',
            'all_items' => 'Všetky vystúpenia',
        ],
        'description' => 'Koncerty a vystúpenia súboru. Pri vlastných koncertoch v MsKS Humenné sa tu predávajú vstupenky na miesta.',
        'public' => true,
        'show_in_rest' => true,
        'menu_position' => 5,
        'menu_icon' => 'dashicons-calendar-alt',
        'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'revisions'],
        'has_archive' => false,
        'rewrite' => ['slug' => 'koncert', 'with_front' => false],
    ]);

    register_post_type('chemlon_program', [
        'labels' => [
            'name' => 'Programy súboru',
            'singular_name' => 'Program súboru',
            'menu_name' => 'Programy súboru',
            'add_new' => 'Pridať program',
            'add_new_item' => 'Pridať program',
            'edit_item' => 'Upraviť program',
            'all_items' => 'Všetky programy',
            'not_found' => 'Žiadne programy',
        ],
        'description' => 'Programy na objednávku (celovečerné aj krátke). Zobrazujú sa ako kartičky na stránke Program a Pre organizátorov.',
        'public' => true,
        'show_in_rest' => true,
        'menu_position' => 6,
        'menu_icon' => 'dashicons-format-audio',
        'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'page-attributes', 'revisions'],
        'hierarchical' => false,
        'has_archive' => false,
        'rewrite' => ['slug' => 'programy', 'with_front' => false],
    ]);

    register_post_type('chemlon_album', [
        'labels' => [
            'name' => 'Albumy fotografií',
            'singular_name' => 'Album',
            'menu_name' => 'Fotogaléria',
            'add_new' => 'Pridať album',
            'add_new_item' => 'Pridať album',
            'edit_item' => 'Upraviť album',
            'all_items' => 'Všetky albumy',
            'not_found' => 'Žiadne albumy',
        ],
        'description' => 'Fotky vložte do bloku Galéria (môžete ich pretiahnuť naraz). Obrázok albumu je titulná fotka.',
        'public' => true,
        'show_in_rest' => true,
        'menu_position' => 7,
        'menu_icon' => 'dashicons-format-gallery',
        'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'page-attributes', 'revisions'],
        'has_archive' => false,
        'rewrite' => ['slug' => 'galeria', 'with_front' => false],
        // New albums start with an empty gallery block, so photos can be dropped in right away.
        'template' => [['core/gallery', ['linkTo' => 'media', 'sizeSlug' => 'medium_large']]],
    ]);

    add_post_type_support('page', 'excerpt');

    foreach (chemlon_concert_meta_keys() as $key => $type) {
        register_post_meta('chemlon_koncert', $key, [
            'type' => $type,
            'single' => true,
            'show_in_rest' => false,
            'auth_callback' => fn() => current_user_can('edit_posts'),
        ]);
    }
    register_post_meta('chemlon_album', '_chemlon_event_date', ['type' => 'string', 'single' => true, 'auth_callback' => fn() => current_user_can('edit_posts')]);
}

/** Meta of a concert. Shared values are kept on the Slovak original and mirrored to its translations. */
function chemlon_concert_meta_keys(): array
{
    return [
        '_chemlon_starts_at' => 'string',      // local 'Y-m-d H:i:s'
        '_chemlon_venue' => 'string',
        '_chemlon_performers' => 'string',
        '_chemlon_mode' => 'string',           // sale | info
        '_chemlon_info_url' => 'string',
        '_chemlon_cancelled' => 'boolean',
        '_chemlon_sale_from' => 'string',
        '_chemlon_sale_until' => 'string',
        '_chemlon_rule_pay_limit' => 'integer',
        '_chemlon_rule_max' => 'integer',
        '_chemlon_rule_storno_days' => 'string', // '' = from the settings
        '_chemlon_rule_fee_type' => 'string',
        '_chemlon_rule_fee_value' => 'integer',
        '_chemlon_vat_rate' => 'integer',
    ];
}

/** Keys mirrored from the original to its translations (needed to list and sort concerts in every language). */
const CHEMLON_SHARED_META = ['_chemlon_starts_at', '_chemlon_mode', '_chemlon_cancelled', '_chemlon_info_url'];

function chemlon_mirror_concert_meta(int $originalId): void
{
    if (!chemlon_has_polylang() || !function_exists('pll_get_post_translations')) {
        return;
    }
    foreach (pll_get_post_translations($originalId) as $lang => $tid) {
        if ((int)$tid === $originalId) {
            continue;
        }
        foreach (CHEMLON_SHARED_META as $key) {
            update_post_meta((int)$tid, $key, get_post_meta($originalId, $key, true));
        }
    }
}

/**
 * A concert as the site works with it. $postId may be the Slovak or the English post:
 * texts come from that post, date, sale and rules from the Slovak original ('id').
 */
function chemlon_concert(int $postId): ?array
{
    $post = get_post($postId);
    if (!$post || $post->post_type !== 'chemlon_koncert') {
        return null;
    }
    $orig = chemlon_original($postId);
    $o = $orig === $postId ? $post : get_post($orig);
    if (!$o) {
        $o = $post;
        $orig = $postId;
    }
    $m = fn(string $k, int $id = 0) => get_post_meta($id ?: $orig, $k, true);
    $text = fn(string $k) => ($v = (string)get_post_meta($postId, $k, true)) !== '' ? $v : (string)$m($k);
    $cancelled = (bool)$m('_chemlon_cancelled');
    $status = $cancelled ? 'cancelled' : ($o->post_status === 'publish' ? 'published' : 'draft');
    $image = (int)get_post_thumbnail_id($postId) ?: (int)get_post_thumbnail_id($orig);
    return [
        'id' => $orig,
        'post_id' => $postId,
        'title' => get_the_title($post),
        'url' => get_permalink($post),
        'starts_at' => (string)$m('_chemlon_starts_at'),
        'venue' => $text('_chemlon_venue'),
        'performers' => $text('_chemlon_performers'),
        'mode' => $m('_chemlon_mode') === 'sale' ? 'sale' : 'info',
        'info_url' => (string)$m('_chemlon_info_url'),
        'status' => $status,
        'sale_from' => (string)$m('_chemlon_sale_from'),
        'sale_until' => (string)$m('_chemlon_sale_until'),
        'pay_limit_min' => (int)$m('_chemlon_rule_pay_limit'),
        'max_per_order' => (int)$m('_chemlon_rule_max'),
        'storno_days' => (string)$m('_chemlon_rule_storno_days'),
        'storno_fee_type' => (string)$m('_chemlon_rule_fee_type'),
        'storno_fee_value' => (int)$m('_chemlon_rule_fee_value'),
        'vat_rate' => (int)$m('_chemlon_vat_rate'),
        'image_id' => $image,
        'post' => $post,
    ];
}

/**
 * Upcoming concerts in the current language (from today on), cancelled ones included so visitors see it.
 * $limit 0 = all.
 */
function chemlon_upcoming_concerts(int $limit = 0): array
{
    $q = new WP_Query([
        'post_type' => 'chemlon_koncert',
        'post_status' => 'publish',
        'posts_per_page' => $limit > 0 ? $limit : 100,
        'no_found_rows' => true,
        'meta_key' => '_chemlon_starts_at',
        'orderby' => 'meta_value',
        'order' => 'ASC',
        'meta_query' => [['key' => '_chemlon_starts_at', 'value' => wp_date('Y-m-d 00:00:00'), 'compare' => '>=', 'type' => 'DATETIME']],
    ] + chemlon_lang_query());
    return array_values(array_filter(array_map(fn($p) => chemlon_concert($p->ID), $q->posts)));
}

function chemlon_past_concerts(int $limit = 12): array
{
    $q = new WP_Query([
        'post_type' => 'chemlon_koncert',
        'post_status' => 'publish',
        'posts_per_page' => $limit,
        'no_found_rows' => true,
        'meta_key' => '_chemlon_starts_at',
        'orderby' => 'meta_value',
        'order' => 'DESC',
        'meta_query' => [['key' => '_chemlon_starts_at', 'value' => wp_date('Y-m-d 00:00:00'), 'compare' => '<', 'type' => 'DATETIME']],
    ] + chemlon_lang_query());
    return array_values(array_filter(array_map(fn($p) => chemlon_concert($p->ID), $q->posts)));
}

/** Group pages (page template "Zložka súboru") in the current language, in their page order. */
function chemlon_group_pages(): array
{
    return get_posts([
        'post_type' => 'page',
        'post_status' => 'publish',
        'numberposts' => 30,
        'meta_key' => '_wp_page_template',
        'meta_value' => 'template-zlozka.php',
        'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC'],
    ] + chemlon_lang_query());
}

function chemlon_programmes(): array
{
    return get_posts(['post_type' => 'chemlon_program', 'post_status' => 'publish', 'numberposts' => 30, 'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC']] + chemlon_lang_query());
}

/** Albums, newest event first. */
function chemlon_albums(int $limit = 0, int $exclude = 0): array
{
    return get_posts([
        'post_type' => 'chemlon_album',
        'post_status' => 'publish',
        'numberposts' => $limit > 0 ? $limit : 200,
        'exclude' => $exclude ? [$exclude] : [],
        'orderby' => ['menu_order' => 'ASC', 'date' => 'DESC'],
    ] + chemlon_lang_query());
}

/**
 * Photos of an album: images of the gallery blocks in its text. The English twin uses the photos of the
 * Slovak album unless it has a gallery of its own, so photos are added only once.
 */
function chemlon_album_photos(int $postId): array
{
    $ids = chemlon_gallery_ids((string)get_post_field('post_content', $postId));
    if (!$ids) {
        $orig = chemlon_original($postId);
        if ($orig !== $postId) {
            $ids = chemlon_gallery_ids((string)get_post_field('post_content', $orig));
        }
    }
    return $ids;
}

/** Attachment IDs of all core/gallery (and core/image) blocks in a text, in order. */
function chemlon_gallery_ids(string $content): array
{
    $ids = [];
    $walk = function (array $blocks) use (&$walk, &$ids): void {
        foreach ($blocks as $b) {
            if ($b['blockName'] === 'core/gallery' && !empty($b['attrs']['ids'])) {
                foreach ((array)$b['attrs']['ids'] as $id) {
                    $ids[] = (int)$id;
                }
            }
            if ($b['blockName'] === 'core/image' && !empty($b['attrs']['id'])) {
                $ids[] = (int)$b['attrs']['id'];
            }
            if (!empty($b['innerBlocks'])) {
                $walk($b['innerBlocks']);
            }
        }
    };
    $walk(parse_blocks($content));
    return array_values(array_unique(array_filter($ids, fn($id) => wp_attachment_is_image($id))));
}

/** The text of an album without its galleries (the photos are shown as our own grid with a lightbox). */
function chemlon_without_galleries(string $content): string
{
    $out = '';
    foreach (parse_blocks($content) as $b) {
        if ($b['blockName'] === 'core/gallery') {
            continue;
        }
        $out .= render_block($b);
    }
    return $out;
}

/** The same, as block markup (for the theme's layout of the content). */
function chemlon_without_galleries_raw(string $content): string
{
    return serialize_blocks(array_values(array_filter(parse_blocks($content), fn($b) => $b['blockName'] !== 'core/gallery')));
}

/** "6 fotiek · máj 2016" under an album card. */
function chemlon_album_meta(int $postId, int $count): string
{
    $out = chemlon_plural($count, __('%d fotka', 'chemlon'), __('%d fotky', 'chemlon'), __('%d fotiek', 'chemlon'));
    $date = (string)get_post_meta(chemlon_original($postId), '_chemlon_event_date', true);
    if ($date && ($ts = chemlon_ts($date . ' 12:00:00'))) {
        $out .= ' · ' . chemlon_month((int)wp_date('n', $ts)) . ' ' . wp_date('Y', $ts);
    }
    return $out;
}

/** Album cover: featured image, else the first photo. */
function chemlon_album_cover(int $postId): int
{
    $id = (int)get_post_thumbnail_id($postId) ?: (int)get_post_thumbnail_id(chemlon_original($postId));
    if ($id) {
        return $id;
    }
    $photos = chemlon_album_photos($postId);
    return $photos[0] ?? 0;
}
