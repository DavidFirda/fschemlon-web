<?php
/**
 * Seat states of one concert and the rules of choosing seats.
 * Public states: free, taken, blocked, mine. The administration also sees: sold, held, offline.
 */

defined('ABSPATH') || exit;

function chemlon_seat_map(int $concertId, ?int $myOrderId = null, bool $admin = false): array
{
    global $wpdb;
    $overrides = [];
    foreach ($wpdb->get_results($wpdb->prepare('SELECT seat_id, state, note FROM ' . chemlon_table('seat_states') . ' WHERE concert_id = %d', $concertId), ARRAY_A) as $r) {
        $overrides[$r['seat_id']] = $r;
    }
    $locks = [];
    $sql = 'SELECT l.seat_id, l.order_id, o.status, o.number, o.name FROM ' . chemlon_table('seat_locks') . ' l JOIN ' . chemlon_table('orders') . ' o ON o.id = l.order_id WHERE l.concert_id = %d';
    foreach ($wpdb->get_results($wpdb->prepare($sql, $concertId), ARRAY_A) as $r) {
        $locks[$r['seat_id']] = $r;
    }
    $map = [];
    foreach (chemlon_hall_seats() as $s) {
        $state = $s['default'] === 'unavailable' ? 'blocked' : 'free';
        $ov = $overrides[$s['id']]['state'] ?? null;
        if ($ov === 'open') {
            $state = 'free';
        } elseif ($ov === 'blocked') {
            $state = 'blocked';
        } elseif ($ov === 'offline') {
            $state = $admin ? 'offline' : 'taken';
        }
        $lock = $locks[$s['id']] ?? null;
        if ($lock) {
            if ($myOrderId !== null && (int)$lock['order_id'] === $myOrderId) {
                $state = 'mine';
            } elseif ($admin) {
                $state = $lock['status'] === 'paid' ? 'sold' : 'held';
            } else {
                $state = 'taken';
            }
        }
        $item = ['id' => $s['id'], 'row' => $s['row'], 'side' => $s['side'], 'number' => $s['number'], 'pos' => $s['pos'], 'state' => $state];
        if ($admin) {
            $item['default'] = $s['default'];
            $item['override'] = $ov;
            $item['note'] = $overrides[$s['id']]['note'] ?? '';
            $item['order'] = $lock ? ['id' => (int)$lock['order_id'], 'number' => (string)$lock['number'], 'name' => (string)$lock['name']] : null;
        }
        $map[$s['id']] = $item;
    }
    return $map;
}

/**
 * Checks a customer's choice. Returns an error for the customer, or null when the choice is fine.
 * Rule: inside one row there may be no free seat between the chosen seats.
 * Optional stricter rule (rule_no_orphan): no single free seat may be left next to the choice.
 */
function chemlon_validate_selection(int $concertId, array $seatIds, int $max, ?int $myOrderId = null): ?string
{
    $seatIds = array_values(array_unique(array_filter($seatIds, 'is_string')));
    if (!$seatIds) {
        return __('Vyberte aspoň jedno miesto.', 'chemlon');
    }
    if (count($seatIds) > $max) {
        /* translators: %d: most tickets in one order */
        return sprintf(__('Naraz môžete kúpiť najviac %d vstupeniek.', 'chemlon'), $max);
    }
    $map = chemlon_seat_map($concertId, $myOrderId);
    $rows = [];
    foreach ($map as $s) {
        $rows[$s['row']][$s['pos']] = $s;
    }
    $selected = [];
    foreach ($seatIds as $id) {
        if (!isset($map[$id])) {
            return __('Vybrané miesto neexistuje.', 'chemlon');
        }
        if (!in_array($map[$id]['state'], ['free', 'mine'], true)) {
            /* translators: %s: seat, e.g. Rad 8, vľavo, miesto 5 */
            return sprintf(__('%s už nie je voľné. Vyberte, prosím, iné miesto.', 'chemlon'), chemlon_seat_label($id));
        }
        $selected[$map[$id]['row']][] = $map[$id]['pos'];
    }
    $isFree = fn(int $row, int $pos) => isset($rows[$row][$pos]) && in_array($rows[$row][$pos]['state'], ['free', 'mine'], true);

    foreach ($selected as $row => $positions) {
        sort($positions);
        $chosen = array_flip($positions);
        for ($p = $positions[0]; $p <= end($positions); $p++) {
            if (!isset($chosen[$p]) && $isFree($row, $p)) {
                /* translators: %d: row */
                return sprintf(__('V rade %d ste medzi vybranými miestami nechali voľné miesto. Vyberte miesta vedľa seba.', 'chemlon'), $row);
            }
        }
        if (chemlon_option_int('rule_no_orphan') === 1) {
            $occupied = fn(int $pos) => !isset($rows[$row][$pos]) || isset($chosen[$pos]) || !$isFree($row, $pos);
            foreach ([$positions[0] - 1, end($positions) + 1] as $n) {
                if (isset($rows[$row][$n]) && !isset($chosen[$n]) && $isFree($row, $n) && $occupied($n - 1) && $occupied($n + 1)) {
                    /* translators: %d: row */
                    return sprintf(__('V rade %d by po vašom výbere ostalo osamotené voľné miesto. Posuňte výber o jedno miesto.', 'chemlon'), $row);
                }
            }
        }
    }
    return null;
}

/** ['free' => …, 'taken' => …, 'blocked' => …, 'total' => …] for the public, or admin states. */
function chemlon_seat_counts(int $concertId, bool $admin = false): array
{
    $c = ['free' => 0, 'taken' => 0, 'blocked' => 0, 'sold' => 0, 'held' => 0, 'offline' => 0, 'total' => 0];
    foreach (chemlon_seat_map($concertId, null, $admin) as $s) {
        $c['total']++;
        $c[$s['state']] = ($c[$s['state']] ?? 0) + 1;
    }
    return $c;
}

/**
 * Changes seats of a concert in the administration (sold outside the web, not for sale, open, default).
 * Seats bought or being bought on the web are skipped. Returns [changed, skipped].
 */
function chemlon_set_seats(int $concertId, array $seatIds, string $state, string $note): array
{
    global $wpdb;
    $map = chemlon_seat_map($concertId, null, true);
    $changed = 0;
    $skipped = 0;
    $table = chemlon_table('seat_states');
    foreach (array_unique($seatIds) as $id) {
        if (!isset($map[$id])) {
            continue;
        }
        if (in_array($map[$id]['state'], ['sold', 'held'], true)) {
            $skipped++;
            continue;
        }
        $wpdb->delete($table, ['concert_id' => $concertId, 'seat_id' => $id]);
        $default = $map[$id]['default'];
        $store = match ($state) {
            'offline' => 'offline',
            'blocked' => $default === 'unavailable' ? null : 'blocked',
            'free' => $default === 'unavailable' ? 'open' : null,
            default => null,
        };
        if ($store !== null) {
            $wpdb->insert($table, ['concert_id' => $concertId, 'seat_id' => $id, 'state' => $store, 'note' => mb_substr($note, 0, 160)]);
        } elseif ($note !== '' && $state !== 'default') {
            // A note on a seat that stays in its default state is kept as a "note only" override.
            $wpdb->insert($table, ['concert_id' => $concertId, 'seat_id' => $id, 'state' => $default === 'unavailable' ? 'blocked' : 'open', 'note' => mb_substr($note, 0, 160)]);
        }
        $changed++;
    }
    chemlon_audit('seats.set', sprintf('koncert %d: %s × %d%s', $concertId, $state, $changed, $note !== '' ? ' – ' . $note : ''));
    return [$changed, $skipped];
}
