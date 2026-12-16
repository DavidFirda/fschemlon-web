<?php
/**
 * Hand-drawn symbols of the ensemble: group icons, the embroidery star, heart and sprig ornaments and
 * a few interface icons. Every symbol takes its colour from the text around it (currentColor).
 */

defined('ABSPATH') || exit;

function chemlon_icon(string $name, string $class = ''): string
{
    static $icons = null;
    $icons ??= [
        // Groups (64 × 64). Classes: t = line, v = filled shape, p = dot, k = small diamond.
        'tanec' => ['0 0 64 64', '<path class="t" d="M9 13C20 5 44 5 55 13" stroke-width="3"/><circle class="v" cx="20" cy="24" r="5"/><path class="t" d="M20 29V41M20 33L32 36M20 41L14 56M20 41L26 54"/><circle class="v" cx="45" cy="24" r="5"/><path class="t" d="M45 29V38M45 33L33 36M45 38L34 55C40 58 50 58 56 55Z"/><circle class="p" cx="32.5" cy="36" r="2.6"/>'],
        'hudba' => ['0 0 64 64', '<path class="t" d="M30 10C26.5 10 25.5 13 27 15C28.2 16.5 30 16 30.5 14.5"/><path class="t" d="M29.8 10H36.2L35.4 25H30.6Z"/><path class="t" d="M33 24C26.5 24 22 27.5 22 32C22 34.6 24.6 36.2 24.6 38C24.6 39.8 20.5 41.6 20.5 45.6C20.5 51 26.4 55 33 55C39.6 55 45.5 51 45.5 45.6C45.5 41.6 41.4 39.8 41.4 38C41.4 36.2 44 34.6 44 32C44 27.5 39.5 24 33 24Z"/><path class="t" d="M27.5 35C26 38 26 42 27.5 45M38.5 35C40 38 40 42 38.5 45M29 41H37" stroke-width="1.8"/><path class="t" d="M32 25L33 51M7.4 59.4L28.6 39" stroke-width="1.3"/><path class="t" d="M5 58L31 33" stroke-width="2.4"/><path class="k" d="M50 18L53 21L50 24L47 21Z"/>'],
        'spev-muzi' => ['0 0 64 64', '<path class="t" d="M44 22C48 14 50 9 49 5C45 8 42 14 41 21"/><path class="t" d="M20 40C20 22 24 15 32 15C40 15 44 22 44 40"/><path class="v" d="M19.6 34H44.4V40H19.6Z"/><path class="t" d="M11 44C11 40.7 20.4 38 32 38C43.6 38 53 40.7 53 44C53 47.3 43.6 50 32 50C20.4 50 11 47.3 11 44Z"/><path class="k" d="M32 33L35 36L32 39L29 36Z"/>'],
        'spev-zeny' => ['0 0 64 64', '<path class="t" d="M12 34A20 20 0 0 1 52 34" stroke-width="3"/><circle class="v" cx="32" cy="13" r="4.6"/><circle class="v" cx="18" cy="21" r="3.6"/><circle class="v" cx="46" cy="21" r="3.6"/><circle class="v" cx="12.5" cy="33" r="3"/><circle class="v" cx="51.5" cy="33" r="3"/><path class="t" d="M15 38C11 45 17 49 13 57M22 39C19 46 24 50 21 59M42 39C45 46 40 50 43 59M49 38C53 45 47 49 51 57"/><path class="k" d="M32 26L36 30L32 34L28 30Z"/>'],
        'deti' => ['0 0 64 64', '<path class="v" d="M20 13C20 9 23 7 24.5 10C26 6 30 6 31 10C33 8 35.5 10 35 14Z"/><circle class="t" cx="27" cy="21" r="8"/><path class="v" d="M19.5 19L10 22L19.5 25Z"/><path class="v" d="M22 28C20 31 22 34 25 33C26 31 25 28 22 28Z"/><circle class="p" cx="29" cy="19.5" r="2"/><path class="t" d="M27 29C19 32 14 39 14 46C14 53 20 58 28 58C37 58 43 52 44 44M44 44C51 41 54 33 51 24M44 44C53 44 58 37 57 29"/><path class="t" d="M44 44C52 48 59 46 61 40M23 58V62M32 58V62" stroke-width="2.2"/><path class="k" d="M31 41L34 44L31 47L28 44Z"/>'],
        // Ornaments
        'ruzica' => ['0 0 120 120', '<path class="p" d="M60 4L69.86 36.2L99.6 20.4L83.8 50.14L116 60L83.8 69.86L99.6 99.6L69.86 83.8L60 116L50.14 83.8L20.4 99.6L36.2 69.86L4 60L36.2 50.14L20.4 20.4L50.14 36.2Z"/>'],
        'srdce' => ['0 0 100 100', '<path class="p" d="M50 88C22 68 12 48 12 34C12 20 23 11 34 11C42 11 48 16 50 22C52 16 58 11 66 11C77 11 88 20 88 34C88 48 78 68 50 88Z"/>'],
        'vetvicka' => ['0 0 100 100', '<path class="t" d="M16 94C16 66 28 52 44 46C62 39 74 26 76 8" stroke-width="3"/><path class="p" d="M44 46C28 40 22 26 30 16C44 20 52 34 44 46ZM44 46C60 46 72 56 70 70C54 68 44 58 44 46Z"/>'],
        // Interface
        'sipka' => ['0 0 24 24', '<path class="t" d="M4 12h15M13 6l6 6-6 6" stroke-width="2.2"/>'],
        'sipka-dole' => ['0 0 24 24', '<path class="t" d="M12 4v15M6 13l6 6 6-6" stroke-width="2.2"/>'],
        'von' => ['0 0 24 24', '<path class="t" d="M7 17 17 7M9 7h8v8" stroke-width="2.2"/>'],
        'facebook' => ['0 0 24 24', '<path class="p" d="M24 12.07C24 5.4 18.63 0 12 0S0 5.4 0 12.07C0 18.1 4.39 23.1 10.13 24v-8.44H7.08v-3.49h3.05V9.41c0-3.02 1.79-4.69 4.53-4.69 1.31 0 2.68.24 2.68.24v2.96h-1.51c-1.49 0-1.96.93-1.96 1.89v2.26h3.33l-.53 3.49h-2.8V24C19.61 23.1 24 18.1 24 12.07Z"/>'],
        'instagram' => ['0 0 24 24', '<rect class="t" x="3" y="3" width="18" height="18" rx="5.2" stroke-width="2"/><circle class="t" cx="12" cy="12" r="4.1" stroke-width="2"/><circle class="p" cx="17.3" cy="6.7" r="1.25"/>'],
        'telefon' => ['0 0 24 24', '<path class="t" d="M6.6 3.5h3l1.5 4.2-2 1.4a11 11 0 0 0 5.8 5.8l1.4-2 4.2 1.5v3a2 2 0 0 1-2.2 2A16.5 16.5 0 0 1 4.6 5.7a2 2 0 0 1 2-2.2Z" stroke-width="1.9"/>'],
        'slnko' => ['0 0 24 24', '<circle class="t" cx="12" cy="12" r="4.2" stroke-width="2"/><path class="t" d="M12 2.5v2.2M12 19.3v2.2M2.5 12h2.2M19.3 12h2.2M5.3 5.3l1.6 1.6M17.1 17.1l1.6 1.6M5.3 18.7l1.6-1.6M17.1 6.9l1.6-1.6" stroke-width="2"/>'],
        'mesiac' => ['0 0 24 24', '<path class="t" d="M20 14.6A8.5 8.5 0 0 1 9.4 4a8.5 8.5 0 1 0 10.6 10.6Z" stroke-width="2"/><path class="k" d="M16.5 3.5l.9 1.8 1.8.9-1.8.9-.9 1.8-.9-1.8-1.8-.9 1.8-.9Z"/>'],
    ];
    if (!isset($icons[$name])) {
        return '';
    }
    [$box, $inner] = $icons[$name];
    return '<svg class="ikona ikona--' . esc_attr($name) . ($class !== '' ? ' ' . esc_attr($class) : '') . '" viewBox="' . $box . '" aria-hidden="true" focusable="false">' . $inner . '</svg>';
}

/** Symbol of a group page, chosen from its address so new pages get a sensible one. */
function chemlon_group_icon(string $slug): string
{
    return match (true) {
        str_contains($slug, 'tanec') => 'tanec',
        str_contains($slug, 'hudba'), str_contains($slug, 'sokolej') => 'hudba',
        str_contains($slug, 'bosoro'), str_contains($slug, 'dievc'), str_contains($slug, 'zen') => 'spev-zeny',
        str_contains($slug, 'chemlonac'), str_contains($slug, 'det'), str_contains($slug, 'dfs') => 'deti',
        default => 'spev-muzi',
    };
}

/** The wavy lower edge of a header photo, like the hem of a kerchief (šatka). */
function chemlon_kerchief_edge(string $class = ''): string
{
    return '<svg class="satka' . ($class !== '' ? ' ' . esc_attr($class) : '') . '" viewBox="0 0 1440 140" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M0 140L0 96C240 38 566 6 900 34C1142 54 1302 86 1440 70L1440 140Z"/></svg>';
}
