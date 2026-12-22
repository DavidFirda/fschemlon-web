<?php
/**
 * Same layout in both languages: the order of the blocks and their look (variants, edges above sections,
 * photos, switches, choices) are copied from the Slovak page to its English translation. The English texts stay.
 * Nástroje → Import FS Chemlon → „Skopírovať rozloženie do angličtiny“; it also runs once after the update of 17 Dec 2026.
 */
defined('ABSPATH') || exit;

/** Copies the layout of page $from to page $to. Returns log lines. */
function chemlon_copy_layout(int $from, int $to): array
{
    $src = parse_blocks((string)get_post_field('post_content', $from));
    $dst = parse_blocks((string)get_post_field('post_content', $to));
    $defs = chemlon_block_defs();
    $pool = [];
    foreach ($dst as $b) {
        if (!empty($b['blockName'])) {
            $pool[$b['blockName']][] = $b;
        }
    }
    $out = [];
    $log = [];
    foreach ($src as $b) {
        $name = (string)($b['blockName'] ?? '');
        if ($name === '') {
            $out[] = $b; // empty lines between blocks
            continue;
        }
        if (empty($pool[$name])) {
            $out[] = $b;
            $log[] = 'Časť „' . chemlon_layout_block_title($name) . '“ v angličtine chýbala – pridaná so slovenskými textami, preložte ich.';
            continue;
        }
        $t = array_shift($pool[$name]);
        $id = str_starts_with($name, 'chemlon/') ? substr($name, 8) : '';
        if ($id !== '' && isset($defs[$id])) {
            $keys = ['variant', 'edge'];
            foreach ($defs[$id]['fields'] as $f) {
                if (in_array($f[1], ['toggle', 'select', 'number', 'image', 'images'], true)) {
                    $keys[] = $f[0];
                }
            }
            foreach ($keys as $k) {
                if (array_key_exists($k, $b['attrs'])) {
                    $t['attrs'][$k] = $b['attrs'][$k];
                } else {
                    unset($t['attrs'][$k]);
                }
            }
        }
        $out[] = $t;
    }
    foreach ($pool as $name => $left) {
        foreach ($left as $b) {
            $log[] = 'Časť „' . chemlon_layout_block_title($name) . '“ bola len v angličtine – odstránená (staršia verzia stránky je v Revíziách).';
        }
    }
    $new = serialize_blocks($out);
    if (trim($new) !== trim((string)get_post_field('post_content', $to))) {
        wp_update_post(['ID' => $to, 'post_content' => wp_slash($new)]);
        array_unshift($log, 'Rozloženie stránky „' . get_the_title($to) . '“ je teraz rovnaké ako „' . get_the_title($from) . '“.');
    } else {
        array_unshift($log, 'Stránka „' . get_the_title($to) . '“ už má rovnaké rozloženie ako „' . get_the_title($from) . '“.');
    }
    return $log;
}

function chemlon_layout_block_title(string $name): string
{
    $def = chemlon_block_defs()[str_starts_with($name, 'chemlon/') ? substr($name, 8) : ''] ?? null;
    return $def ? $def['title'] : $name;
}

/** Slovak home page → English home page. */
function chemlon_sync_front_layout(): array
{
    $sk = (int)get_option('page_on_front');
    if (!$sk || !chemlon_has_polylang() || !function_exists('pll_get_post')) {
        return ['Úvodná stránka alebo Polylang chýba – nie je čo kopírovať.'];
    }
    if (function_exists('pll_get_post_language') && pll_get_post_language($sk) !== 'sk') {
        $sk = (int)pll_get_post($sk, 'sk') ?: $sk;
    }
    $en = (int)pll_get_post($sk, 'en');
    if (!$en) {
        return ['Úvodná stránka nemá anglický preklad.'];
    }
    return chemlon_copy_layout($sk, $en);
}

/* One-time update of 17 Dec 2026: new title of the support section (if it still had the original one)
   and the English home page laid out like the Slovak one. */
add_action('admin_init', function (): void {
    if ((int)get_option('chemlon_upgrade', 0) >= 20261217 || !current_user_can('edit_pages') || wp_doing_ajax()) {
        return;
    }
    update_option('chemlon_upgrade', 20261217);
    global $wpdb;
    $ids = $wpdb->get_col("SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status <> 'trash' AND post_content LIKE '%wp:chemlon/podpora%'");
    $titles = ['Kroje, cesty *a skúšobne*' => 'Podporte nás', 'Costumes, travel *and rehearsal rooms*' => 'Support us'];
    foreach ($ids as $id) {
        $blocks = parse_blocks((string)get_post_field('post_content', (int)$id));
        $changed = false;
        foreach ($blocks as &$b) {
            if (($b['blockName'] ?? '') === 'chemlon/podpora' && isset($titles[$b['attrs']['title'] ?? ''])) {
                $b['attrs']['title'] = $titles[$b['attrs']['title']];
                $changed = true;
            }
        }
        unset($b);
        if ($changed) {
            wp_update_post(['ID' => (int)$id, 'post_content' => wp_slash(serialize_blocks($blocks))]);
        }
    }
    chemlon_sync_front_layout();
});

/** A photo for a card that leads to a page: its featured image, else a photo from its blocks, else the first photo of the home page. */
function chemlon_page_picture(int $id): int
{
    if ($thumb = (int)get_post_thumbnail_id($id)) {
        return $thumb;
    }
    foreach ([$id, (int)get_option('page_on_front')] as $pid) {
        if (!$pid) {
            continue;
        }
        foreach (parse_blocks((string)get_post_field('post_content', $pid)) as $b) {
            $attrs = $b['attrs'] ?? [];
            if (!empty($attrs['image'])) {
                return (int)$attrs['image'];
            }
            if (!empty($attrs['images'][0])) {
                return (int)$attrs['images'][0];
            }
        }
    }
    return 0;
}

/** The "Pokračujte ďalej" block that leads from a page to related ones (as the ensemble wished on 17 Dec 2026). */
function chemlon_next_pages_block(string $slug, string $lang): string
{
    $sets = [
        'o-subore' => [
            ['historia', 'História od roku 1971', 'Ako súbor vznikol, kto ho viedol a kam ho cesty zaviedli.', 'History since 1971', 'How the ensemble began, who led it and where it travelled.'],
            ['galeria', 'Galéria', 'Fotky z koncertov, festivalov a zájazdov.', 'Gallery', 'Photos from concerts, festivals and tours.'],
            ['pre-organizatorov', 'Pozvite nás', 'Programy na festivaly, slávnosti aj svadby.', 'Invite us', 'Programmes for festivals, celebrations and weddings.'],
            ['program', 'Program a vstupenky', 'Najbližšie vystúpenia a predaj vstupeniek.', 'Programme and tickets', 'Upcoming performances and tickets.'],
        ],
        'historia' => [
            ['o-subore', 'O súbore', 'Kto sme dnes, čo tancujeme a spievame.', 'About the ensemble', 'Who we are today and what we dance and sing.'],
            ['galeria', 'Galéria', 'Fotky z koncertov, festivalov a zájazdov.', 'Gallery', 'Photos from concerts, festivals and tours.'],
            ['program', 'Program a vstupenky', 'Najbližšie vystúpenia a predaj vstupeniek.', 'Programme and tickets', 'Upcoming performances and tickets.'],
        ],
    ];
    $lines = [];
    foreach ($sets[$slug] ?? [] as [$key, $sk, $skText, $en, $enText]) {
        $pages = get_option('chemlon_pages', []);
        $id = (int)($pages[$key] ?? 0);
        if ($id && $lang === 'en' && function_exists('pll_get_post')) {
            $id = (int)pll_get_post($id, 'en');
        }
        if ($id) {
            $lines[] = wp_make_link_relative((string)get_permalink($id)) . ' | ' . ($lang === 'en' ? $en : $sk) . ' | ' . ($lang === 'en' ? $enText : $skText);
        }
    }
    if (!$lines) {
        return '';
    }
    return '<!-- wp:chemlon/dalej ' . wp_json_encode(['links' => implode("\n", $lines)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ' /-->';
}

/** Adds the "Pokračujte ďalej" block at the end of O súbore and História (both languages) when the page has none. */
function chemlon_add_next_pages(): void
{
    $pages = get_option('chemlon_pages', []);
    foreach (['o-subore', 'historia'] as $slug) {
        $sk = (int)($pages[$slug] ?? 0);
        if (!$sk) {
            continue;
        }
        $ids = ['sk' => $sk];
        if (function_exists('pll_get_post') && ($en = (int)pll_get_post($sk, 'en'))) {
            $ids['en'] = $en;
        }
        foreach ($ids as $lang => $id) {
            $content = (string)get_post_field('post_content', $id);
            if (str_contains($content, 'wp:chemlon/dalej')) {
                continue;
            }
            $block = chemlon_next_pages_block($slug, $lang);
            if ($block !== '') {
                wp_update_post(['ID' => $id, 'post_content' => wp_slash(rtrim($content) . "\n\n" . $block)]);
            }
        }
    }
}

/** The main menu in both languages: O súbore, Program, Zložky, Galéria, Kontakt (items added by hand stay, after them). Missing ones come back unless $restore is false. */
function chemlon_restore_main_menu(bool $restore = true): void
{
    $locations = get_theme_mod('nav_menu_locations', []);
    $menus = ['sk' => (int)($locations['primary'] ?? 0)];
    if (function_exists('PLL') && isset(PLL()->options)) {
        $all = PLL()->options->get('nav_menus') ?: [];
        $menus = ['sk' => (int)($all[get_stylesheet()]['primary']['sk'] ?? $menus['sk']), 'en' => (int)($all[get_stylesheet()]['primary']['en'] ?? 0)];
    }
    $pages = get_option('chemlon_pages', []);
    foreach ($menus as $lang => $menuId) {
        if (!$menuId || !wp_get_nav_menu_object($menuId)) {
            continue;
        }
        $items = (array)wp_get_nav_menu_items($menuId, ['post_status' => 'any']);
        $used = [];
        $pos = 1;
        foreach (['o-subore', 'program', '#zlozky', 'galeria', 'kontakt'] as $key) {
            $found = null;
            if ($key === '#zlozky') {
                foreach ($items as $it) {
                    if (str_ends_with((string)$it->url, '#zlozky')) {
                        $found = $it;
                    }
                }
            } else {
                $pid = (int)($pages[$key] ?? 0);
                if ($pid && $lang !== 'sk' && function_exists('pll_get_post')) {
                    $pid = (int)pll_get_post($pid, $lang);
                }
                if (!$pid) {
                    continue;
                }
                foreach ($items as $it) {
                    if ($it->object === 'page' && (int)$it->object_id === $pid) {
                        $found = $it;
                    }
                }
            }
            if ($found) {
                wp_update_post(['ID' => (int)$found->ID, 'menu_order' => $pos]);
                $used[] = (int)$found->ID;
            } elseif (!$restore) {
                continue;
            } elseif ($key === '#zlozky') {
                $home = function_exists('pll_home_url') ? pll_home_url($lang) : home_url('/');
                wp_update_nav_menu_item($menuId, 0, ['menu-item-title' => $lang === 'en' ? 'Groups' : 'Zložky', 'menu-item-url' => wp_make_link_relative($home) . '#zlozky', 'menu-item-type' => 'custom', 'menu-item-status' => 'publish', 'menu-item-position' => $pos]);
            } else {
                wp_update_nav_menu_item($menuId, 0, ['menu-item-object-id' => $pid, 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish', 'menu-item-position' => $pos]);
            }
            $pos++;
        }
        foreach ($items as $it) {
            if (!in_array((int)$it->ID, $used, true)) {
                wp_update_post(['ID' => (int)$it->ID, 'menu_order' => $pos++]);
            }
        }
    }
}

/* One-time update of 17 Dec 2026 (afternoon): the whole main menu and the Vstupenky button back,
   "Pokračujte ďalej" cards on O súbore and História. */
add_action('admin_init', function (): void {
    if ((int)get_option('chemlon_upgrade', 0) >= 20261218 || !current_user_can('edit_pages') || wp_doing_ajax()) {
        return;
    }
    update_option('chemlon_upgrade', 20261218);
    chemlon_restore_main_menu();
    set_theme_mod('chemlon_nav_tickets', true);
    set_theme_mod('chemlon_nav_account', true);
    chemlon_add_next_pages();
}, 20);

/* Addresses of the ensemble's Facebook and Instagram as the ensemble gave them (17 Dec 2026, evening).
   Only replaces the earlier addresses from the import; an address typed in the settings stays. */
add_action('init', function (): void {
    if (get_option('chemlon_social_urls') === '20261217') {
        return;
    }
    $s = get_option('chemlon_settings', []);
    if (is_array($s)) {
        $new = ['facebook_url' => ['https://www.facebook.com/folklornysuborchemlonhumenne/', 'https://www.facebook.com/folklornysuborchemlonhumenne'], 'instagram_url' => ['https://www.instagram.com/fs_chemlon/', 'https://www.instagram.com/fs_chemlon']];
        foreach ($new as $key => [$old, $url]) {
            if (($s[$key] ?? '') === $old) {
                $s[$key] = $url;
            }
        }
        update_option('chemlon_settings', $s);
    }
    update_option('chemlon_social_urls', '20261217');
});

/* ---------- Packs for organisers (logos, photos) ---------- */

/** Puts a newer pack from the plugin over the copy in the Media library; its address stays the same. */
function chemlon_refresh_download(int $id, string $src): bool
{
    $file = (string)get_attached_file($id);
    if ($file === '' || !is_readable($src) || (is_file($file) && md5_file($file) === md5_file($src))) {
        return false;
    }
    if (!wp_mkdir_p(dirname($file)) || !copy($src, $file)) {
        return false;
    }
    $meta = wp_get_attachment_metadata($id);
    wp_update_attachment_metadata($id, array_merge(is_array($meta) ? $meta : [], ['filesize' => filesize($file)]));
    return true;
}

/* New logo with the boot (22 Dec 2026): the pack "Logá súboru" imported earlier is replaced once. */
add_action('admin_init', function (): void {
    if (get_option('chemlon_znacka') === '20261222b' || !current_user_can('upload_files') || wp_doing_ajax()) {
        return;
    }
    update_option('chemlon_znacka', '20261222b');
    $found = get_posts(['post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_chemlon_import', 'meta_value' => 'file:fschemlon-znacka.zip', 'lang' => '']);
    if ($found) {
        chemlon_refresh_download((int)$found[0], CHEMLON_IMPORT_DIR . '/na-stiahnutie/fschemlon-znacka.zip');
    }
});

/** The English menus made by the import get their places back when Polylang has none for English. */
function chemlon_assign_english_menus(): void
{
    if (!function_exists('PLL') || !isset(PLL()->options) || !PLL()->model->get_language('en')) {
        return;
    }
    $all = PLL()->options->get('nav_menus') ?: [];
    $theme = get_stylesheet();
    foreach (['primary' => 'Main menu', 'footer' => 'Footer – website', 'legal' => 'Footer – tickets and documents'] as $loc => $name) {
        $menu = empty($all[$theme][$loc]['en']) ? wp_get_nav_menu_object($name) : false;
        if ($menu) {
            $all[$theme][$loc]['en'] = (int)$menu->term_id;
        }
    }
    PLL()->options->set('nav_menus', $all);
}

/* As the ensemble wished on 22 Dec 2026: menu O súbore, Program, Zložky, Galéria, Kontakt, Môj účet without the
   Vstupenky button, and the red section "Festival, mestské slávnosti…" with a straight edge. Once; then it is up to the editors. */
add_action('admin_init', function (): void {
    if ((int)get_option('chemlon_upgrade', 0) >= 20261222 || !current_user_can('edit_pages') || wp_doing_ajax()) {
        return;
    }
    update_option('chemlon_upgrade', 20261222);
    chemlon_assign_english_menus();
    chemlon_restore_main_menu(false);
    set_theme_mod('chemlon_nav_tickets', false);
    global $wpdb;
    foreach ($wpdb->get_results("SELECT ID, post_content FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status IN ('publish','draft','private') AND post_content LIKE '%wp:chemlon/pozvite%'") as $p) {
        $blocks = parse_blocks($p->post_content);
        $changed = false;
        foreach ($blocks as &$b) {
            if ($b['blockName'] === 'chemlon/pozvite' && ($b['attrs']['edge'] ?? '') === 'cipka') {
                $b['attrs']['edge'] = 'rovno';
                $changed = true;
            }
        }
        unset($b);
        if ($changed) {
            wp_update_post(['ID' => (int)$p->ID, 'post_content' => wp_slash(serialize_blocks($blocks))]);
        }
    }
}, 25);
