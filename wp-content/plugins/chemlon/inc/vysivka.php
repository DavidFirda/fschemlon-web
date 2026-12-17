<?php
/**
 * Cross-stitch motifs from the ensemble's embroidered shirts (roses, leaves, tulip, buds).
 * Every motif is a grid: T = dark stitch, S = light stitch, . = no stitch. One cell is one cross.
 *
 * chemlon_vysivka('ruza') prints an inline SVG in the colours of the site (CSS classes .vysivka-t, .vysivka-s),
 * chemlon_vysivka_mask('pas') builds the one-colour SVG used as a CSS mask for the repeating bands
 * (light stitches are half transparent there). nastroje/vysivka-svg.php writes those mask files into the theme.
 */

defined('ABSPATH') || exit;

function chemlon_vysivka_grids(): array
{
    static $grids = null;
    if ($grids !== null) {
        return $grids;
    }
    $g = fn(string $s): array => array_values(array_filter(explode("\n", $s), fn($r) => trim($r) !== ''));
    $grids = [
        // Round rose with three rings of petals.
        'ruza' => $g('
....TT.TT....
..TTSSTSSTT..
.TSSSTSTSSST.
.TSTTSSSTTST.
TSTSSTTTSSTST
TSSSTSSSTSSST
.TSTSTSTSTST.
TSSSTSSSTSSST
TSTSSTTTSSTST
.TSTTSSSTTST.
.TSSSTSTSSST.
..TTSSTSSTT..
....TT.TT....'),
        // Small rose.
        'ruzicka' => $g('
..TT.TT..
.TSSTSST.
TSTTSTTST
TSTSSSTST
.SSSTSSS.
TSTSSSTST
TSTTSTTST
.TSSTSST.
..TT.TT..'),
        // Upright leaf.
        'list' => $g('
..T..
.TTT.
TSTST
TSTST
TSTST
.TTT.
..T..
..T..'),
        'tulipan' => $g('
.T...T.
TST.TST
TSSTSST
TSSSSST
.TSSST.
..TTT..
...T...'),
        'pupok' => $g('
.T.T.
TSTST
.TST.
..T..'),
        // Band of standing roses with two leaves, as on the hem of the shirt. Repeats sideways.
        'pas' => $g('
......TT.TT......
.....TSSTSST.....
....TSTTSTTST....
....TSTSSSTST....
.....SSSTSSS.....
....TSTSSSTST....
....TSTTSTTST....
.....TSSTSST.....
......TT.TT......
.TTT....T....TTT.
.TTST...T...TSTT.
.TSTST..T..TSTST.
..TSTST.T.TSTST..
...TSTSTTTSTST...
....TSTTTTTST....
.......TTT.......'),
        // Column from the front of the shirt: rose, leaves, tulip. Repeats downwards.
        'stlpec' => $g('
.....TT.TT.....
....TSSTSST....
...TSTTSTTST...
...TSTSSSTST...
....SSSTSSS....
...TSTSSSTST...
...TSTTSTTST...
....TSSTSST....
.....TT.TT.....
TTT....T....TTT
TTST...T...TSTT
TSTST..T..TSTST
.TSTST.T.TSTST.
..TSTSTTTSTST..
...TSTTTTTST...
......TTT......
.......T.......
.....T.T.T.....
....TSTTTST....
....TSSTSST....
....TSSSSST....
.T.T.TSSST.T.T.
TSTST.TTT.TSTST
.TST...T...TST.
..T....T....T..
.......T.......'),
    ];
    return $grids;
}

/** Path of crosses for one kind of stitch; one cell is 10 units. */
/** Which embroidery the site uses (Customize → FS Chemlon → Vzor výšivky): 'ruze' = roses from the shirts, 'kriziky' = the original crosses. */
function chemlon_vzor(): string
{
    return get_theme_mod('chemlon_vzor', 'ruze') === 'kriziky' ? 'kriziky' : 'ruze';
}

function chemlon_vysivka_path(array $rows, string $kind): string
{
    $d = '';
    foreach ($rows as $y => $row) {
        $len = strlen($row);
        for ($x = 0; $x < $len; $x++) {
            if ($row[$x] === $kind) {
                $a = $x * 10 + 1.7;
                $b = $y * 10 + 1.7;
                $d .= sprintf('M%.1f %.1fl6.6 6.6m0 -6.6l-6.6 6.6', $a, $b);
            }
        }
    }
    return $d;
}

/** Size of a motif in stitches: [width, height]. */
function chemlon_vysivka_size(string $name): array
{
    $rows = chemlon_vysivka_grids()[$name] ?? [];
    return [$rows ? max(array_map('strlen', $rows)) : 0, count($rows)];
}

/** Inline SVG of a motif in the colours of the site. Decorative: hidden from screen readers. */
function chemlon_vysivka(string $name, string $class = ''): string
{
    $rows = chemlon_vysivka_grids()[$name] ?? null;
    if (!$rows) {
        return '';
    }
    [$w, $h] = chemlon_vysivka_size($name);
    return sprintf(
        '<svg class="vysivka vysivka--%1$s%2$s" viewBox="0 0 %3$d %4$d" aria-hidden="true" focusable="false"><path class="vysivka-s" d="%5$s"/><path class="vysivka-t" d="%6$s"/></svg>',
        esc_attr($name),
        $class !== '' ? ' ' . esc_attr($class) : '',
        $w * 10,
        $h * 10,
        chemlon_vysivka_path($rows, 'S'),
        chemlon_vysivka_path($rows, 'T')
    );
}

/** One-colour SVG for CSS masks: dark stitches solid, light stitches half transparent. */
function chemlon_vysivka_mask(string $name): string
{
    $rows = chemlon_vysivka_grids()[$name] ?? [];
    [$w, $h] = chemlon_vysivka_size($name);
    return sprintf(
        '<svg xmlns="http://www.w3.org/2000/svg" width="%1$d" height="%2$d" viewBox="0 0 %1$d %2$d"><g fill="none" stroke="#000" stroke-width="3" stroke-linecap="round"><path stroke-opacity=".5" d="%3$s"/><path d="%4$s"/></g></svg>',
        $w * 10,
        $h * 10,
        chemlon_vysivka_path($rows, 'S'),
        chemlon_vysivka_path($rows, 'T')
    ) . "\n";
}
