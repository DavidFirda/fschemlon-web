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
