<?php
/**
 * People cards (block "Ľudia"): the ensemble's leaders, group leaders, contact persons, band members.
 * Every page keeps its own list, so one person can have a different role on different pages; the
 * English page has its own block with English roles.
 */

defined('ABSPATH') || exit;

const CHEMLON_PEOPLE_FIELDS = ['name' => 120, 'role' => 160, 'since' => 80, 'points' => 1500, 'phone' => 40];

/** Cleans a list of people from the block. Points become a list of lines. */
function chemlon_people_clean(array $rows): array
{
    $out = [];
    foreach ($rows as $r) {
        if (!is_array($r)) {
            continue;
        }
        $p = [];
        foreach (CHEMLON_PEOPLE_FIELDS as $k => $max) {
            $v = is_string($r[$k] ?? null) ? trim(str_replace("\r\n", "\n", $r[$k])) : '';
            $p[$k] = mb_substr($v, 0, $max);
        }
        $p['phone'] = preg_replace('/[^0-9+ \/]/', '', $p['phone']) ?? '';
        $p['photo'] = (int)($r['photo'] ?? 0);
        $p['points'] = array_values(array_filter(array_map(fn($l) => trim(ltrim(trim($l), '-•*')), explode("\n", $p['points'])), fn($l) => $l !== ''));
        if ($p['name'] !== '') {
            $out[] = $p;
        }
        if (count($out) >= 40) {
            break;
        }
    }
    return $out;
}

/** Number of countries in the "Kde sme hrali" section of the current page (for {krajiny} in other sections). */
function chemlon_countries_count(): int
{
    static $count = null;
    if ($count !== null) {
        return $count;
    }
    $count = 0;
    $post = get_post(get_queried_object_id()) ?: get_post();
    if ($post) {
        foreach (parse_blocks($post->post_content) as $b) {
            if ($b['blockName'] === 'chemlon/svet') {
                $count = count(array_filter(array_map('trim', preg_split('/[,\n]+/', (string)($b['attrs']['countries'] ?? '')) ?: [])));
                break;
            }
        }
    }
    return $count ?: 25;
}
