<?php
/**
 * Divadelná sála MsKS Humenné: 16 rows, 409 seats, no aisles inside a row.
 * Seats are numbered from each edge towards the centre on both sides (L = vľavo, P = vpravo).
 * Seat ID: "R8-L5" = row 8, left side, seat 5.
 */

defined('ABSPATH') || exit;

/** [row, seats on the left, seats on the right] */
const CHEMLON_HALL_ROWS = [
    [1, 11, 11], [2, 12, 12], [3, 13, 12], [4, 13, 13], [5, 13, 13], [6, 13, 12], [7, 13, 13], [8, 14, 13],
    [9, 14, 14], [10, 14, 13], [11, 13, 13], [12, 13, 12], [13, 13, 13], [14, 13, 13], [15, 13, 12], [16, 13, 12],
];

/** Seats that are normally not sold (behind technology); the organiser can change it in Plán sály. */
const CHEMLON_HALL_UNAVAILABLE = ['R10-L12', 'R10-L13', 'R10-L14', 'R10-P13', 'R16-L12', 'R16-L13', 'R16-P12'];

/** All seats of the hall in display order: [id, row, side, number, pos, default]. */
function chemlon_hall_seats(): array
{
    static $seats = null;
    if ($seats !== null) {
        return $seats;
    }
    $blocked = get_option('chemlon_hall_blocked', CHEMLON_HALL_UNAVAILABLE);
    $blocked = array_flip(is_array($blocked) ? $blocked : []);
    $seats = [];
    foreach (CHEMLON_HALL_ROWS as [$row, $left, $right]) {
        $pos = 0;
        for ($n = 1; $n <= $left; $n++) {
            $id = "R$row-L$n";
            $seats[$id] = ['id' => $id, 'row' => $row, 'side' => 'L', 'number' => $n, 'pos' => ++$pos, 'default' => isset($blocked[$id]) ? 'unavailable' : 'available'];
        }
        for ($n = $right; $n >= 1; $n--) {
            $id = "R$row-P$n";
            $seats[$id] = ['id' => $id, 'row' => $row, 'side' => 'P', 'number' => $n, 'pos' => ++$pos, 'default' => isset($blocked[$id]) ? 'unavailable' : 'available'];
        }
    }
    return $seats;
}

function chemlon_is_seat_id(string $id): bool
{
    return isset(chemlon_hall_seats()[$id]);
}

/** "Rad 8, vľavo, miesto 5" */
function chemlon_seat_label(string $id): string
{
    if (!preg_match('/^R(\d+)-([LP])(\d+)$/', $id, $m)) {
        return $id;
    }
    /* translators: 1: row, 2: side (vľavo / vpravo), 3: seat number */
    return sprintf(__('Rad %1$s, %2$s, miesto %3$s', 'chemlon'), $m[1], $m[2] === 'L' ? __('vľavo', 'chemlon') : __('vpravo', 'chemlon'), $m[3]);
}
