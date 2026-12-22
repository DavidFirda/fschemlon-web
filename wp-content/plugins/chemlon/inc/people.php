<?php
/**
 * People cards (block "Ľudia"): the ensemble's leaders, group leaders, contact persons, band members.
 * Who a person is comes from the shared record (persons.php); a page keeps the list, its order and the
 * position under the name, so one person can have a different position on different pages.
 */

defined('ABSPATH') || exit;

const CHEMLON_PEOPLE_FIELDS = ['name' => 120, 'role' => 160, 'bio' => 3000, 'since' => 80, 'points' => 1500, 'phone' => 40, 'pos' => 10];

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
        $p['pos'] = in_array($p['pos'], ['hore', 'stred'], true) ? $p['pos'] : 'hore';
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

/** Initials for a card without a photo: first and last name without degrees (Mgr., ArtD., …). */
function chemlon_initials(string $name): string
{
    $words = array_values(array_filter(array_map(fn($w) => trim($w, " ,"), preg_split('/\s+/u', $name) ?: []),
        fn($w) => $w !== '' && !str_contains($w, '.') && mb_strtoupper(mb_substr($w, 0, 1)) === mb_substr($w, 0, 1)));
    if (!$words) {
        return mb_strtoupper(mb_substr(trim($name), 0, 1));
    }
    $first = mb_substr($words[0], 0, 1);
    return mb_strtoupper(count($words) > 1 ? $first . mb_substr(end($words), 0, 1) : $first);
}

/** Paragraphs of a biography: an empty line starts a new paragraph. */
function chemlon_bio_html(string $text): string
{
    $out = '';
    foreach (preg_split('/\n\s*\n/', trim($text)) ?: [] as $para) {
        if (trim($para) !== '') {
            $out .= '<p>' . nl2br(esc_html(trim($para)), false) . '</p>';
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
