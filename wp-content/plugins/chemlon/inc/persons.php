<?php
/**
 * Osoby: one record for each person of the ensemble (leaders, contacts, musicians). Name, photo, biography,
 * since when, points and phone are written once and shown the same wherever the person appears. The block
 * "Ľudia" on a page keeps only who is there, in which order, and the position under the name on that page.
 */

defined('ABSPATH') || exit;

const CHEMLON_PERSON = 'chemlon_osoba';

/** Fields of a person kept in post meta: key => [label, control, has an English version, help]. */
function chemlon_person_fields(): array
{
    return [
        'role' => ['Hlavná pozícia', 'text', true, 'Ukáže sa pod menom, keď na stránke nenapíšete inú. Na každej stránke môže byť pozícia iná.'],
        'bio' => ['Krátky životopis', 'textarea', true, 'Ukáže sa po rozbalení kartičky. Prázdny riadok = nový odsek.'],
        'since' => ['Od kedy', 'text', true, 'Napríklad: Od roku 1999'],
        'points' => ['Body', 'textarea', true, 'Každý na nový riadok.'],
        'phone' => ['Telefón', 'text', false, ''],
        'pos' => ['Výrez fotky', 'select', false, ''],
    ];
}

/** Persons are read through the REST API only by people who edit pages (the public site shows only those placed on a page). */
class Chemlon_Persons_Controller extends WP_REST_Posts_Controller
{
    public function get_items_permissions_check($request)
    {
        return current_user_can('edit_pages') ? parent::get_items_permissions_check($request) : new WP_Error('rest_forbidden', 'Osoby vidia len redaktori.', ['status' => rest_authorization_required_code()]);
    }

    public function get_item_permissions_check($request)
    {
        return current_user_can('edit_pages') ? parent::get_item_permissions_check($request) : new WP_Error('rest_forbidden', 'Osoby vidia len redaktori.', ['status' => rest_authorization_required_code()]);
    }
}

add_action('init', function (): void {
    register_post_type(CHEMLON_PERSON, [
        'labels' => [
            'name' => 'Osoby',
            'singular_name' => 'Osoba',
            'menu_name' => 'Osoby',
            'add_new' => 'Pridať osobu',
            'add_new_item' => 'Pridať osobu',
            'edit_item' => 'Upraviť osobu',
            'new_item' => 'Nová osoba',
            'search_items' => 'Hľadať osoby',
            'not_found' => 'Žiadne osoby',
            'all_items' => 'Všetky osoby',
            'featured_image' => 'Fotka',
            'set_featured_image' => 'Vybrať fotku',
            'remove_featured_image' => 'Odstrániť fotku',
            'use_featured_image' => 'Použiť ako fotku',
        ],
        'description' => 'Vedenie, kontaktné osoby a členovia. Údaje sa píšu raz a sú všade rovnaké.',
        'public' => false,
        'show_ui' => true,
        'show_in_rest' => true,
        'rest_controller_class' => 'Chemlon_Persons_Controller',
        'capability_type' => 'page',
        'map_meta_cap' => true,
        'menu_position' => 8,
        'menu_icon' => 'dashicons-groups',
        'supports' => ['title', 'thumbnail', 'custom-fields'],
        'rewrite' => false,
    ]);
    foreach (chemlon_person_fields() as $key => [, $control, $en]) {
        foreach ($en ? [$key, $key . '_en'] : [$key] as $k) {
            register_post_meta(CHEMLON_PERSON, 'chemlon_' . $k, [
                'type' => 'string',
                'single' => true,
                'default' => '',
                'show_in_rest' => true,
                'sanitize_callback' => $control === 'textarea' ? 'sanitize_textarea_field' : 'sanitize_text_field',
                'auth_callback' => fn() => current_user_can('edit_pages'),
            ]);
        }
    }
});

add_filter('use_block_editor_for_post_type', fn($use, $type) => $type === CHEMLON_PERSON ? false : $use, 10, 2);
add_filter('enter_title_here', fn($text, $post) => $post->post_type === CHEMLON_PERSON ? 'Meno a priezvisko aj s titulmi' : $text, 10, 2);

/** Shared data of a person in one language; an empty English text falls back to the Slovak one. */
function chemlon_person(int $id, ?string $lang = null): ?array
{
    $post = get_post($id);
    if (!$post || $post->post_type !== CHEMLON_PERSON || $post->post_status !== 'publish') {
        return null;
    }
    $out = ['name' => $post->post_title, 'photo' => (int)get_post_thumbnail_id($post)];
    foreach (chemlon_person_fields() as $key => [, , $en]) {
        $out[$key] = (string)get_post_meta($id, 'chemlon_' . $key, true);
        if ($en && ($lang ?? chemlon_lang()) === 'en') {
            $v = (string)get_post_meta($id, 'chemlon_' . $key . '_en', true);
            $out[$key] = trim($v) !== '' ? $v : $out[$key];
        }
    }
    return $out;
}

/** Rows of the block with the shared data filled in. Rows from before Dec 2026 carry their own data and stay as they are. */
function chemlon_people_rows(array $rows): array
{
    $out = [];
    // The editor sends unsaved changes of a person along, so its preview shows them at once.
    $preview = wp_is_serving_rest_request() && current_user_can('edit_pages');
    foreach ($rows as $r) {
        if (!is_array($r)) {
            continue;
        }
        if (empty($r['id'])) {
            $out[] = $r;
            continue;
        }
        $p = chemlon_person((int)$r['id']);
        if (!$p) {
            continue;
        }
        if ($preview && is_array($r['live'] ?? null)) {
            $p = array_merge($p, array_intersect_key($r['live'], $p));
        }
        if (is_string($r['role'] ?? null) && trim($r['role']) !== '') {
            $p['role'] = $r['role'];
        }
        $out[] = $p;
    }
    return $out;
}

/** The same person under different spellings: "Bc. Michal Gnip, DiS. art." and "Michal Gnip". */
function chemlon_person_key(string $name): string
{
    $words = array_filter(preg_split('/[\s,]+/u', $name) ?: [], fn($w) => $w !== '' && !str_contains($w, '.') && $w !== 'ArtD' && $w !== 'PhD');
    return strtolower(remove_accents(implode(' ', $words) ?: $name));
}

function chemlon_find_person(string $name): int
{
    $key = chemlon_person_key($name);
    foreach (get_posts(['post_type' => CHEMLON_PERSON, 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC', 'lang' => '']) as $p) {
        if (chemlon_person_key($p->post_title) === $key) {
            return (int)$p->ID;
        }
    }
    return 0;
}

/** Creates a person from an array: name, photo and the fields (also with _en). */
function chemlon_create_person(array $p): int
{
    $meta = [];
    foreach (chemlon_person_fields() as $key => [, , $en]) {
        foreach ($en ? [$key, $key . '_en'] : [$key] as $k) {
            if (trim((string)($p[$k] ?? '')) !== '') {
                $meta['chemlon_' . $k] = trim((string)$p[$k]);
            }
        }
    }
    if (!empty($p['photo'])) {
        $meta['_thumbnail_id'] = (int)$p['photo'];
    }
    if (trim((string)($p['notes'] ?? '')) !== '') {
        $meta['_chemlon_notes'] = trim($p['notes']);
    }
    return (int)wp_insert_post(wp_slash(['post_type' => CHEMLON_PERSON, 'post_status' => 'publish', 'post_title' => $p['name'], 'meta_input' => $meta]));
}

/** Pages with a person on a card: [page ID => position there]. */
function chemlon_person_places(int $id): array
{
    static $all = null;
    if ($all === null) {
        global $wpdb;
        $all = [];
        $walk = function (array $blocks, int $page) use (&$walk, &$all): void {
            foreach ($blocks as $b) {
                if ($b['blockName'] === 'chemlon/ludia') {
                    foreach ((array)($b['attrs']['people'] ?? []) as $r) {
                        if (!empty($r['id'])) {
                            $all[(int)$r['id']][$page] = (string)($r['role'] ?? '');
                        }
                    }
                }
                $walk($b['innerBlocks'], $page);
            }
        };
        foreach ($wpdb->get_results("SELECT ID, post_content FROM {$wpdb->posts} WHERE post_status IN ('publish','draft','private') AND post_type <> 'revision' AND post_content LIKE '%wp:chemlon/ludia%' ORDER BY ID") as $p) {
            $walk(parse_blocks($p->post_content), (int)$p->ID);
        }
    }
    return $all[$id] ?? [];
}

/** Title of a page, English pages marked. */
function chemlon_page_label(int $page): string
{
    return get_the_title($page) . (chemlon_has_polylang() && pll_get_post_language($page) === 'en' ? ' (EN)' : '');
}

/* ---------- Administration: form and list ---------- */

add_action('add_meta_boxes_' . CHEMLON_PERSON, function (WP_Post $post): void {
    remove_meta_box('postcustom', CHEMLON_PERSON, 'normal');
    remove_meta_box('slugdiv', CHEMLON_PERSON, 'normal');
    add_meta_box('chemlon-osoba', 'Údaje – rovnaké na celom webe', 'chemlon_person_form', CHEMLON_PERSON, 'normal', 'high');
    add_meta_box('chemlon-osoba-kde', 'Kde sa osoba zobrazuje', 'chemlon_person_places_box', CHEMLON_PERSON, 'side');
});

function chemlon_person_form(WP_Post $post): void
{
    wp_nonce_field('chemlon_osoba', 'chemlon_osoba_nonce');
    $input = function (string $key, string $label, string $control, string $help) use ($post): void {
        $id = 'chemlon_' . $key;
        $v = (string)get_post_meta($post->ID, $id, true);
        echo '<p><label for="' . esc_attr($id) . '"><strong>' . esc_html($label) . '</strong></label><br>';
        if ($control === 'textarea') {
            echo '<textarea class="large-text" rows="5" id="' . esc_attr($id) . '" name="' . esc_attr($id) . '">' . esc_textarea($v) . '</textarea>';
        } elseif ($control === 'select') {
            echo '<select id="' . esc_attr($id) . '" name="' . esc_attr($id) . '"><option value="hore">Tvár hore</option><option value="stred"' . selected($v, 'stred', false) . '>Stred fotky</option></select>';
        } else {
            echo '<input type="text" class="large-text" id="' . esc_attr($id) . '" name="' . esc_attr($id) . '" value="' . esc_attr($v) . '">';
        }
        echo $help !== '' ? '<br><span class="description">' . esc_html($help) . '</span>' : '';
        echo '</p>';
    };
    foreach (chemlon_person_fields() as $key => [$label, $control, , $help]) {
        $input($key, $label, $control, $help);
    }
    echo '<hr><h3>Anglická verzia</h3><p class="description">Čo necháte prázdne, ukáže sa na anglickej stránke po slovensky.</p>';
    foreach (chemlon_person_fields() as $key => [$label, $control, $en]) {
        if ($en) {
            $input($key . '_en', $label . ' (anglicky)', $control, '');
        }
    }
    $notes = (string)get_post_meta($post->ID, '_chemlon_notes', true);
    if ($notes !== '') {
        echo '<hr><h3>Texty z pôvodných kartičiek</h3><p class="description">Na niektorých stránkach mala osoba iný text. Na webe sa nezobrazuje; čo z neho chcete, skopírujte hore.</p><pre style="white-space:pre-wrap">' . esc_html($notes) . '</pre>';
        echo '<p><label><input type="checkbox" name="chemlon_notes_drop" value="1"> Tieto poznámky už nepotrebujem</label></p>';
    }
}

function chemlon_person_places_box(WP_Post $post): void
{
    $places = chemlon_person_places($post->ID);
    if (!$places) {
        echo '<p>Zatiaľ nikde. Na stránku ju pridáte v bloku „Ľudia“ → Pridať osobu.</p>';
        return;
    }
    echo '<ul>';
    foreach ($places as $page => $role) {
        echo '<li><a href="' . esc_url((string)get_edit_post_link($page)) . '">' . esc_html(chemlon_page_label($page)) . '</a>' . ($role !== '' ? '<br><span class="description">' . esc_html($role) . '</span>' : '') . '</li>';
    }
    echo '</ul><p class="description">Pozícia pod menom sa mení na stránke v bloku „Ľudia“.</p>';
}

add_action('save_post_' . CHEMLON_PERSON, function (int $id): void {
    if (!isset($_POST['chemlon_osoba_nonce']) || !wp_verify_nonce(sanitize_key($_POST['chemlon_osoba_nonce']), 'chemlon_osoba') || !current_user_can('edit_post', $id) || wp_is_post_autosave($id)) {
        return;
    }
    foreach (chemlon_person_fields() as $key => [, , $en]) {
        foreach ($en ? [$key, $key . '_en'] : [$key] as $k) {
            if (isset($_POST['chemlon_' . $k])) {
                update_post_meta($id, 'chemlon_' . $k, $_POST['chemlon_' . $k]); // cleaned by the sanitize callback of the field
            }
        }
    }
    if (!empty($_POST['chemlon_notes_drop'])) {
        delete_post_meta($id, '_chemlon_notes');
    }
});

add_filter('manage_' . CHEMLON_PERSON . '_posts_columns', fn(array $c) => ['cb' => $c['cb'] ?? '', 'chemlon_photo' => 'Fotka', 'title' => 'Meno', 'chemlon_role' => 'Hlavná pozícia', 'chemlon_phone' => 'Telefón', 'chemlon_places' => 'Kde sa zobrazuje']);
add_action('manage_' . CHEMLON_PERSON . '_posts_custom_column', function (string $col, int $id): void {
    if ($col === 'chemlon_photo') {
        echo get_the_post_thumbnail($id, [48, 48]) ?: '—';
    } elseif ($col === 'chemlon_role' || $col === 'chemlon_phone') {
        echo esc_html((string)get_post_meta($id, $col, true)) ?: '—';
    } elseif ($col === 'chemlon_places') {
        echo esc_html(implode(', ', array_map('chemlon_page_label', array_keys(chemlon_person_places($id))))) ?: '—';
    }
}, 10, 2);
add_action('pre_get_posts', function (WP_Query $q): void {
    if (is_admin() && $q->is_main_query() && $q->get('post_type') === CHEMLON_PERSON && !$q->get('orderby')) {
        $q->set('orderby', 'title');
        $q->set('order', 'ASC');
    }
});

/* ---------- Cards written before there were persons ---------- */

/** The import used to put the cards inside a paragraph, where the editor cannot reach them: they get out as a block of their own. */
function chemlon_free_people_block(string $content): string
{
    return (string)preg_replace_callback('~<!-- wp:paragraph -->\s*<p>((?:(?!<!-- /?wp:).)*)(<!-- wp:chemlon/ludia (?:(?!-->).)*/-->)((?:(?!<!-- /?wp:).)*)</p>\s*<!-- /wp:paragraph -->~s', function (array $m): string {
        $para = function (string $html): string {
            $html = (string)preg_replace('~^(?:\s|<br\s*/?>)+|(?:\s|<br\s*/?>)+$~', '', $html);
            return $html === '' ? '' : "<!-- wp:paragraph -->\n<p>" . $html . "</p>\n<!-- /wp:paragraph -->";
        };
        return implode("\n\n", array_filter([$para($m[1]), $m[2], $para($m[3])]));
    }, $content);
}

/** Turns cards with their own data into persons. The longest text wins; other texts are kept as a note on the person. */
function chemlon_convert_people(): int
{
    global $wpdb;
    $pages = $wpdb->get_results("SELECT ID, post_content FROM {$wpdb->posts} WHERE post_status IN ('publish','draft','private','future','pending') AND post_type <> 'revision' AND post_content LIKE '%wp:chemlon/ludia%' ORDER BY menu_order, ID");
    foreach ($pages as $p) {
        $free = chemlon_free_people_block($p->post_content);
        if ($free !== '' && $free !== $p->post_content) {
            wp_update_post(['ID' => (int)$p->ID, 'post_content' => wp_slash($free)]);
            $p->post_content = $free;
        }
    }
    $found = [];
    $each = function (array &$blocks, callable $fn) use (&$each): void {
        foreach ($blocks as &$b) {
            if ($b['blockName'] === 'chemlon/ludia') {
                foreach ((array)($b['attrs']['people'] ?? []) as $i => $r) {
                    if (is_array($r) && empty($r['id']) && trim((string)($r['name'] ?? '')) !== '') {
                        $b['attrs']['people'][$i] = $fn($r);
                    }
                }
            }
            $each($b['innerBlocks'], $fn);
        }
    };
    $parsed = [];
    foreach ($pages as $p) {
        $parsed[$p->ID] = parse_blocks($p->post_content);
        $en = chemlon_has_polylang() && pll_get_post_language((int)$p->ID) === 'en' ? '_en' : '';
        $title = get_the_title($p->ID);
        $each($parsed[$p->ID], function (array $r) use (&$found, $en, $title): array {
            $f = &$found[chemlon_person_key($r['name'])];
            $f['name'] = mb_strlen($r['name']) > mb_strlen($f['name'] ?? '') ? trim($r['name']) : $f['name'];
            foreach (['phone', 'pos', 'photo'] as $k) {
                $f[$k] = !empty($f[$k]) ? $f[$k] : ($r[$k] ?? '');
            }
            $f['role' . $en] = !empty($f['role' . $en]) ? $f['role' . $en] : trim((string)($r['role'] ?? ''));
            foreach (['bio', 'since', 'points'] as $k) {
                $v = trim((string)($r[$k] ?? ''));
                if ($v !== '') {
                    $f['texts'][$k . $en][$v] = $title;
                }
            }
            return $r;
        });
    }
    if (!$found) {
        return 0;
    }
    $ids = [];
    foreach ($found as $key => $f) {
        $notes = [];
        foreach ($f['texts'] ?? [] as $k => $texts) {
            $all = array_map('strval', array_keys($texts));
            $best = $all[0];
            if (!str_starts_with($k, 'since')) {
                foreach ($all as $t) {
                    $best = mb_strlen($t) > mb_strlen($best) ? $t : $best;
                }
            }
            $f[$k] = $best;
            foreach ($texts as $t => $where) {
                if ((string)$t !== $best) {
                    $notes[] = $where . ': ' . $t;
                }
            }
        }
        $f['notes'] = implode("\n\n", $notes);
        $ids[$key] = chemlon_find_person($f['name']) ?: chemlon_create_person($f);
    }
    foreach ($parsed as $pageId => $blocks) {
        $before = serialize_blocks($blocks);
        $each($blocks, fn(array $r): array => ($pid = $ids[chemlon_person_key($r['name'])] ?? 0) ? ['id' => $pid, 'role' => trim((string)($r['role'] ?? ''))] : $r);
        $after = serialize_blocks($blocks);
        if ($after !== $before) {
            wp_update_post(['ID' => $pageId, 'post_content' => wp_slash($after)]);
        }
    }
    return count($ids);
}

add_action('admin_init', function (): void {
    if (get_option('chemlon_osoby') === '20261222' || !current_user_can('edit_pages') || wp_doing_ajax()) {
        return;
    }
    update_option('chemlon_osoby', '20261222');
    chemlon_convert_people();
}, 30);
