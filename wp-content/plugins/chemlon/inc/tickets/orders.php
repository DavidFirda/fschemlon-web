<?php
/**
 * Orders: holding seats, totals and discount codes, payment, cancellation, anonymisation.
 *
 * Life of an order: hold (seats chosen, customer fills in the form) → pending (sent to the payment
 * gateway) → paid. Unpaid orders expire after the time limit and their seats are freed.
 */

defined('ABSPATH') || exit;

/** Error with a message that is safe to show to the customer. */
class Chemlon_User_Error extends RuntimeException
{
}

function chemlon_secret(): string
{
    if (defined('CHEMLON_SECRET') && strlen((string)CHEMLON_SECRET) >= 32) {
        return (string)CHEMLON_SECRET;
    }
    $s = (string)get_option('chemlon_secret');
    if (strlen($s) < 32) {
        $s = bin2hex(random_bytes(32));
        update_option('chemlon_secret', $s, false);
    }
    return $s;
}

/* ---------- Orders and their signed links (the link itself is not stored) ---------- */

function chemlon_get_order(int $id): ?array
{
    global $wpdb;
    $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . chemlon_table('orders') . ' WHERE id = %d', $id), ARRAY_A);
    return $row ?: null;
}

function chemlon_order_token(array $order): string
{
    $mac = rtrim(strtr(base64_encode(hash_hmac('sha256', 'order:' . $order['id'] . ':' . $order['token_nonce'], chemlon_secret(), true)), '+/', '-_'), '=');
    return $order['id'] . '-' . substr($mac, 0, 32);
}

function chemlon_order_by_token(string $token): ?array
{
    if (!preg_match('/^(\d+)-[A-Za-z0-9_-]{32}$/', $token, $m)) {
        return null;
    }
    $order = chemlon_get_order((int)$m[1]);
    return $order && hash_equals(chemlon_order_token($order), $token) ? $order : null;
}

/** Link to the order page (in the language the order was made in). */
function chemlon_order_url(array $order, array $args = []): string
{
    $id = (int)(get_option('chemlon_pages', [])['objednavka'] ?? 0);
    $page = $id ? chemlon_tr($id, $order['lang'] ?: chemlon_default_lang()) : 0;
    $url = $page ? get_permalink($page) : home_url('/');
    return add_query_arg(array_merge(['o' => chemlon_order_token($order)], $args), $url);
}

function chemlon_tickets_url(array $order): string
{
    return chemlon_order_url($order, ['vstupenky' => 1]);
}

/* ---------- Concert rules (per concert, otherwise the general settings) ---------- */

function chemlon_concert_cfg(array $c): array
{
    $payLimit = (int)$c['pay_limit_min'] ?: chemlon_option_int('pay_limit_min') ?: 60;
    $feeType = $c['storno_fee_type'] ?: (string)chemlon_option('storno_fee_type');
    return [
        'pay_limit' => max(30, $payLimit),
        'storno_days' => $c['storno_days'] !== '' ? (int)$c['storno_days'] : chemlon_option_int('storno_days'),
        'fee_type' => in_array($feeType, ['none', 'percent', 'fixed'], true) ? $feeType : 'none',
        'fee_value' => $c['storno_fee_type'] ? (int)$c['storno_fee_value'] : chemlon_option_int('storno_fee_value'),
        'max' => max(1, (int)$c['max_per_order'] ?: chemlon_option_int('max_per_order') ?: 10),
    ];
}

/** Null when tickets can be bought, otherwise the reason for the customer. */
function chemlon_sale_problem(array $c): ?string
{
    $now = time();
    if ($c['mode'] !== 'sale') {
        return __('Na toto podujatie sa vstupenky cez náš web nepredávajú.', 'chemlon');
    }
    if ($c['status'] === 'cancelled') {
        return __('Podujatie je zrušené.', 'chemlon');
    }
    if ($c['status'] !== 'published') {
        return __('Predaj ešte nie je spustený.', 'chemlon');
    }
    if (chemlon_ts($c['starts_at']) <= $now) {
        return __('Podujatie sa už začalo.', 'chemlon');
    }
    if ($c['sale_from'] && chemlon_ts($c['sale_from']) > $now) {
        /* translators: %s: date */
        return sprintf(__('Predaj sa začne %s.', 'chemlon'), chemlon_date($c['sale_from']));
    }
    if ($c['sale_until'] && chemlon_ts($c['sale_until']) < $now) {
        return __('Online predaj sa už skončil.', 'chemlon');
    }
    if (!chemlon_ticket_types((int)$c['id'])) {
        return __('Ceny vstupeniek ešte nie sú nastavené.', 'chemlon');
    }
    return null;
}

function chemlon_ticket_types(int $concertId, bool $activeOnly = true): array
{
    global $wpdb;
    $sql = 'SELECT * FROM ' . chemlon_table('ticket_types') . ' WHERE concert_id = %d' . ($activeOnly ? ' AND active = 1' : '') . ' ORDER BY sort, price_cents DESC, id';
    return $wpdb->get_results($wpdb->prepare($sql, $concertId), ARRAY_A);
}

/** Name of a ticket type or of a bought item in the current language. */
function chemlon_type_label(array $row, string $field = 'name'): string
{
    $en = trim((string)($row[$field . '_en'] ?? ''));
    return chemlon_lang() === 'en' && $en !== '' ? $en : (string)($row[$field] ?? '');
}

function chemlon_storno_deadline(array $c): int
{
    return chemlon_ts($c['starts_at']) - chemlon_concert_cfg($c)['storno_days'] * DAY_IN_SECONDS;
}

function chemlon_storno_fee(array $c, int $total): int
{
    $cfg = chemlon_concert_cfg($c);
    return match ($cfg['fee_type']) {
        'percent' => min($total, (int)round($total * $cfg['fee_value'] / 100)),
        'fixed' => min($total, $cfg['fee_value']),
        default => 0,
    };
}

function chemlon_storno_fee_text(?array $c = null): string
{
    if ($c) {
        $cfg = chemlon_concert_cfg($c);
        [$type, $value] = [$cfg['fee_type'], $cfg['fee_value']];
    } else {
        [$type, $value] = [(string)chemlon_option('storno_fee_type'), chemlon_option_int('storno_fee_value')];
    }
    return match ($type) {
        /* translators: %s: percent */
        'percent' => sprintf(__('%s %% z ceny objednávky', 'chemlon'), $value),
        /* translators: %s: amount */
        'fixed' => sprintf(__('%s za objednávku', 'chemlon'), chemlon_money($value)),
        default => __('bez poplatku', 'chemlon'),
    };
}

/* ---------- Holding seats ---------- */

/** Cancels unpaid orders whose time ran out and frees their seats. Cheap; also runs from WP-Cron. */
function chemlon_expire_stale(): void
{
    global $wpdb;
    $orders = chemlon_table('orders');
    $ids = $wpdb->get_col($wpdb->prepare("SELECT id FROM $orders WHERE status IN ('hold','pending') AND expires_at < %s", chemlon_now()));
    if (!$ids) {
        return;
    }
    foreach ($ids as $id) {
        $updated = $wpdb->query($wpdb->prepare("UPDATE $orders SET status = 'expired', cancelled_at = %s WHERE id = %d AND status IN ('hold','pending')", chemlon_now(), (int)$id));
        if ($updated) {
            $wpdb->delete(chemlon_table('seat_locks'), ['order_id' => (int)$id]);
        }
    }
}

const CHEMLON_HOLD_COOKIE = 'chemlon_hold';

/** The order this browser is working on (seats held, not paid yet). */
function chemlon_current_hold(): ?array
{
    $token = isset($_COOKIE[CHEMLON_HOLD_COOKIE]) ? sanitize_text_field(wp_unslash($_COOKIE[CHEMLON_HOLD_COOKIE])) : '';
    if ($token === '') {
        return null;
    }
    $o = chemlon_order_by_token($token);
    if (!$o || !in_array($o['status'], ['hold', 'pending'], true) || chemlon_ts($o['expires_at']) < time()) {
        return null;
    }
    return $o;
}

function chemlon_set_hold_cookie(?array $order): void
{
    if (headers_sent()) {
        return;
    }
    $value = $order ? chemlon_order_token($order) : '';
    setcookie(CHEMLON_HOLD_COOKIE, $value, [
        'expires' => $order ? time() + 2 * DAY_IN_SECONDS : time() - 3600,
        'path' => COOKIEPATH ?: '/',
        'domain' => COOKIE_DOMAIN ?: '',
        'secure' => is_ssl(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    if ($order) {
        $_COOKIE[CHEMLON_HOLD_COOKIE] = $value;
    } else {
        unset($_COOKIE[CHEMLON_HOLD_COOKIE]);
    }
}

function chemlon_release_hold(int $orderId, string $reason = 'Zrušené zákazníkom pred platbou'): void
{
    global $wpdb;
    $done = $wpdb->query($wpdb->prepare('UPDATE ' . chemlon_table('orders') . " SET status = 'cancelled', cancelled_at = %s, cancel_reason = %s WHERE id = %d AND status IN ('hold','pending')", chemlon_now(), $reason, $orderId));
    if ($done) {
        $wpdb->delete(chemlon_table('seat_locks'), ['order_id' => $orderId]);
    }
}

/** Holds the chosen seats for the time limit. Throws Chemlon_User_Error with a message for the customer. */
function chemlon_create_hold(array $c, array $seatIds): array
{
    global $wpdb;
    chemlon_expire_stale();
    if ($problem = chemlon_sale_problem($c)) {
        throw new Chemlon_User_Error($problem);
    }
    if ($prev = chemlon_current_hold()) {
        chemlon_release_hold((int)$prev['id'], 'Nahradené novým výberom miest');
    }
    $cfg = chemlon_concert_cfg($c);
    $seatIds = array_values(array_unique(array_filter(array_map('strval', $seatIds), 'chemlon_is_seat_id')));
    if ($err = chemlon_validate_selection((int)$c['id'], $seatIds, $cfg['max'])) {
        throw new Chemlon_User_Error($err);
    }
    $types = chemlon_ticket_types((int)$c['id']);
    $type = $types[0];
    $user = wp_get_current_user();
    $orders = chemlon_table('orders');

    $wpdb->query('START TRANSACTION');
    $ok = $wpdb->insert($orders, [
        'token_nonce' => wp_generate_password(16, false),
        'concert_id' => (int)$c['id'],
        'user_id' => $user->ID ?: null,
        'email' => $user->ID ? $user->user_email : '',
        'name' => $user->ID ? trim($user->first_name . ' ' . $user->last_name) ?: $user->display_name : '',
        'status' => 'hold',
        'lang' => chemlon_lang(),
        'created_at' => chemlon_now(),
        'expires_at' => chemlon_local(time() + $cfg['pay_limit'] * 60),
        'admin_note' => '',
    ]);
    $id = (int)$wpdb->insert_id;
    if (!$ok || !$id) {
        $wpdb->query('ROLLBACK');
        throw new Chemlon_User_Error(__('Objednávku sa nepodarilo vytvoriť. Skúste to, prosím, znova.', 'chemlon'));
    }
    $wpdb->update($orders, ['number' => 'FS' . str_pad((string)$id, 6, '0', STR_PAD_LEFT)], ['id' => $id]);
    foreach ($seatIds as $seatId) {
        // The primary key (concert, seat) makes this fail when someone else took the seat a moment ago.
        $locked = $wpdb->insert(chemlon_table('seat_locks'), ['concert_id' => (int)$c['id'], 'seat_id' => $seatId, 'order_id' => $id]);
        if (!$locked) {
            $wpdb->query('ROLLBACK');
            // Without transactions (MyISAM) clean up by hand.
            $wpdb->delete(chemlon_table('seat_locks'), ['order_id' => $id]);
            $wpdb->delete(chemlon_table('order_items'), ['order_id' => $id]);
            $wpdb->delete($orders, ['id' => $id]);
            /* translators: %s: seat */
            throw new Chemlon_User_Error(sprintf(__('%s už nie je voľné. Vyberte, prosím, iné miesto.', 'chemlon'), chemlon_seat_label($seatId)));
        }
        $wpdb->insert(chemlon_table('order_items'), [
            'order_id' => $id, 'seat_id' => $seatId, 'type_id' => (int)$type['id'],
            'type_name' => $type['name'], 'type_name_en' => $type['name_en'], 'price_cents' => (int)$type['price_cents'],
        ]);
    }
    $wpdb->query('COMMIT');
    $order = chemlon_recalc((int)$id);
    chemlon_set_hold_cookie($order);
    return $order;
}

/* ---------- Items, discount codes, totals ---------- */

function chemlon_order_items(int $orderId): array
{
    global $wpdb;
    $items = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . chemlon_table('order_items') . ' WHERE order_id = %d', $orderId), ARRAY_A);
    $seats = chemlon_hall_seats();
    usort($items, fn($a, $b) => [$seats[$a['seat_id']]['row'] ?? 0, $seats[$a['seat_id']]['pos'] ?? 0] <=> [$seats[$b['seat_id']]['row'] ?? 0, $seats[$b['seat_id']]['pos'] ?? 0]);
    foreach ($items as &$i) {
        $i['label'] = chemlon_seat_label($i['seat_id']);
    }
    return $items;
}

/** Returns [code row, error]. */
function chemlon_find_code(string $code, array $c): array
{
    global $wpdb;
    $code = trim($code);
    if ($code === '') {
        return [null, null];
    }
    $d = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . chemlon_table('codes') . ' WHERE UPPER(code) = UPPER(%s)', $code), ARRAY_A);
    $now = chemlon_now();
    if (!$d || !$d['active']) {
        return [null, __('Tento zľavový kód neexistuje alebo už neplatí.', 'chemlon')];
    }
    if ($d['concert_id'] && (int)$d['concert_id'] !== (int)$c['id']) {
        return [null, __('Tento zľavový kód neplatí na toto podujatie.', 'chemlon')];
    }
    if (($d['valid_from'] && $d['valid_from'] > $now) || ($d['valid_until'] && $d['valid_until'] < $now)) {
        return [null, __('Platnosť tohto zľavového kódu sa skončila alebo ešte nezačala.', 'chemlon')];
    }
    if ($d['max_uses'] !== null && (int)$d['used_count'] >= (int)$d['max_uses']) {
        return [null, __('Tento zľavový kód je už vyčerpaný.', 'chemlon')];
    }
    return [$d, null];
}

function chemlon_discount_amount(?array $d, int $subtotal): int
{
    if (!$d) {
        return 0;
    }
    return $d['kind'] === 'percent' ? min($subtotal, (int)round($subtotal * (int)$d['value'] / 100)) : min($subtotal, (int)$d['value']);
}

function chemlon_recalc(int $orderId): array
{
    global $wpdb;
    $o = chemlon_get_order($orderId);
    $subtotal = (int)$wpdb->get_var($wpdb->prepare('SELECT COALESCE(SUM(price_cents), 0) FROM ' . chemlon_table('order_items') . ' WHERE order_id = %d', $orderId));
    $d = $o['code_id'] ? $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . chemlon_table('codes') . ' WHERE id = %d', $o['code_id']), ARRAY_A) : null;
    $discount = chemlon_discount_amount($d, $subtotal);
    $wpdb->update(chemlon_table('orders'), ['subtotal_cents' => $subtotal, 'discount_cents' => $discount, 'total_cents' => max(0, $subtotal - $discount)], ['id' => $orderId]);
    return chemlon_get_order($orderId);
}

/* ---------- Payment ---------- */

/**
 * Marks an order as paid. Safe to call more than once (the return page and the webhook both do).
 * When the payment comes after the time limit and the seats were sold to someone else meanwhile,
 * the money goes back automatically.
 */
function chemlon_finalize_paid(int $orderId, string $paymentRef, ?int $amount, string $source): string
{
    global $wpdb;
    $orders = chemlon_table('orders');
    $o = chemlon_get_order($orderId);
    if (!$o) {
        return 'missing';
    }
    if ($o['status'] === 'paid') {
        return 'already';
    }
    $result = 'ok';
    if ($amount !== null && $amount !== (int)$o['total_cents']) {
        $result = 'amount';
    } elseif (!in_array($o['status'], ['hold', 'pending'], true)) {
        // Expired or cancelled meanwhile: take the seats back only if nobody else has them.
        foreach (chemlon_order_items($orderId) as $i) {
            $owner = $wpdb->get_var($wpdb->prepare('SELECT order_id FROM ' . chemlon_table('seat_locks') . ' WHERE concert_id = %d AND seat_id = %s', $o['concert_id'], $i['seat_id']));
            if ($owner && (int)$owner !== $orderId) {
                $result = 'conflict';
                break;
            }
        }
        if ($result === 'ok') {
            foreach (chemlon_order_items($orderId) as $i) {
                if (!$wpdb->insert(chemlon_table('seat_locks'), ['concert_id' => (int)$o['concert_id'], 'seat_id' => $i['seat_id'], 'order_id' => $orderId])) {
                    $owner = $wpdb->get_var($wpdb->prepare('SELECT order_id FROM ' . chemlon_table('seat_locks') . ' WHERE concert_id = %d AND seat_id = %s', $o['concert_id'], $i['seat_id']));
                    if ((int)$owner !== $orderId) {
                        $wpdb->delete(chemlon_table('seat_locks'), ['order_id' => $orderId]);
                        $result = 'conflict';
                        break;
                    }
                }
            }
        }
    }

    if ($result === 'ok') {
        $changed = $wpdb->query($wpdb->prepare("UPDATE $orders SET status = 'paid', paid_at = %s, payment_ref = %s, expires_at = NULL, cancelled_at = NULL, cancel_reason = '' WHERE id = %d AND status <> 'paid'", chemlon_now(), $paymentRef, $orderId));
        if (!$changed) {
            return 'already';
        }
        foreach ($wpdb->get_col($wpdb->prepare('SELECT id FROM ' . chemlon_table('order_items') . ' WHERE order_id = %d AND ticket_code IS NULL', $orderId)) as $itemId) {
            do {
                $code = chemlon_code(12);
            } while ($wpdb->get_var($wpdb->prepare('SELECT 1 FROM ' . chemlon_table('order_items') . ' WHERE ticket_code = %s', $code)));
            $wpdb->update(chemlon_table('order_items'), ['ticket_code' => $code], ['id' => (int)$itemId]);
        }
        if ($o['code_id']) {
            $wpdb->query($wpdb->prepare('UPDATE ' . chemlon_table('codes') . ' SET used_count = used_count + 1 WHERE id = %d', $o['code_id']));
        }
        chemlon_audit('order.paid', $o['number'] . ' (' . $source . ')');
        chemlon_send_order_confirmation(chemlon_get_order($orderId));
        return 'ok';
    }

    // The payment cannot be accepted: return it.
    $wpdb->update($orders, ['payment_ref' => $paymentRef], ['id' => $orderId]);
    $o = chemlon_get_order($orderId);
    $refunded = false;
    try {
        $refunded = chemlon_payment_refund($o, $amount ?? (int)$o['total_cents']);
    } catch (Throwable $e) {
        error_log('[chemlon] refund failed for ' . $o['number'] . ': ' . $e->getMessage());
    }
    $wpdb->update($orders, [
        'status' => 'cancelled',
        'cancelled_at' => chemlon_now(),
        'refund_cents' => $refunded ? ($amount ?? (int)$o['total_cents']) : 0,
        'cancel_reason' => $result === 'conflict' ? 'Platba prišla po čase na zaplatenie, miesta už boli predané' : 'Suma platby nesedí s objednávkou',
        'admin_note' => trim($o['admin_note'] . "\n" . ($refunded ? 'Platba automaticky vrátená.' : 'POZOR: platbu treba vrátiť ručne v Stripe.')),
    ], ['id' => $orderId]);
    $wpdb->delete(chemlon_table('seat_locks'), ['order_id' => $orderId]);
    chemlon_audit('order.late_payment', $o['number'] . ' ' . $result . ($refunded ? ' refunded' : ' REFUND MANUALLY'));
    if ($o['email'] !== '') {
        chemlon_mail_order('late_payment', chemlon_get_order($orderId), ['refunded' => $refunded]);
    }
    return $result;
}

/* ---------- Cancellation ---------- */

/** Null when the customer may cancel the order, otherwise the reason. */
function chemlon_customer_cancel_problem(array $order, array $c): ?string
{
    global $wpdb;
    if (in_array($order['status'], ['hold', 'pending'], true)) {
        return null;
    }
    if ($order['status'] !== 'paid') {
        return __('Túto objednávku už nie je možné stornovať.', 'chemlon');
    }
    if ($c['status'] === 'cancelled') {
        return __('Podujatie je zrušené, peniaze vám vrátime automaticky.', 'chemlon');
    }
    if (time() > chemlon_storno_deadline($c)) {
        /* translators: %s: date */
        return sprintf(__('Lehota na storno uplynula %s.', 'chemlon'), chemlon_date(chemlon_local(chemlon_storno_deadline($c))));
    }
    if ((int)$wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . chemlon_table('order_items') . ' WHERE order_id = %d AND checked_in_at IS NOT NULL', $order['id'])) > 0) {
        return __('Vstupenky z tejto objednávky už boli použité.', 'chemlon');
    }
    return null;
}

/** Cancels an order, returns money through the gateway and frees the seats. */
function chemlon_cancel_order(array $order, int $refundCents, string $reason, bool $notify = true): void
{
    global $wpdb;
    $wasPaid = $order['status'] === 'paid';
    if ($wasPaid && $refundCents > 0 && !chemlon_payment_refund($order, $refundCents)) {
        throw new Chemlon_User_Error(__('Platobná brána vrátenie peňazí odmietla. Skúste to neskôr alebo vráťte platbu ručne.', 'chemlon'));
    }
    $wpdb->update(chemlon_table('orders'), [
        'status' => 'cancelled',
        'cancelled_at' => chemlon_now(),
        'cancel_reason' => mb_substr($reason, 0, 200),
        'refund_cents' => $wasPaid ? $refundCents : 0,
        'expires_at' => null,
    ], ['id' => (int)$order['id']]);
    $wpdb->delete(chemlon_table('seat_locks'), ['order_id' => (int)$order['id']]);
    if ($wasPaid && $order['code_id']) {
        $wpdb->query($wpdb->prepare('UPDATE ' . chemlon_table('codes') . ' SET used_count = CASE WHEN used_count > 0 THEN used_count - 1 ELSE 0 END WHERE id = %d', $order['code_id']));
    }
    if ($notify && $wasPaid && $order['email'] !== '') {
        chemlon_mail_order('order_cancelled', chemlon_get_order((int)$order['id']));
    }
}

/** Cancels a whole concert and refunds every paid order in full. Returns [cancelled, failures]. */
function chemlon_cancel_concert(array $c): array
{
    global $wpdb;
    update_post_meta((int)$c['id'], '_chemlon_cancelled', 1);
    chemlon_mirror_concert_meta((int)$c['id']);
    $done = 0;
    $failed = [];
    $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . chemlon_table('orders') . " WHERE concert_id = %d AND status IN ('paid','hold','pending')", $c['id']), ARRAY_A);
    foreach ($rows as $o) {
        try {
            chemlon_cancel_order($o, (int)$o['total_cents'], 'Zrušenie podujatia usporiadateľom', true);
            $done++;
        } catch (Throwable $e) {
            $failed[] = $o['number'] . ': ' . $e->getMessage();
        }
    }
    chemlon_audit('concert.cancel', $c['title'] . ': ' . $done . ' objednávok, chyby ' . count($failed));
    return [$done, $failed];
}

/** Removes personal data from old orders (GDPR). Numbers and amounts stay for accounting. */
function chemlon_anonymize_old(): int
{
    global $wpdb;
    $days = chemlon_option_int('anonymize_days');
    if ($days <= 0) {
        return 0;
    }
    $cut = chemlon_local(time() - $days * DAY_IN_SECONDS);
    $orders = chemlon_table('orders');
    $ids = [];
    foreach ($wpdb->get_results("SELECT id, concert_id FROM $orders WHERE anonymized_at IS NULL AND status NOT IN ('hold','pending')", ARRAY_A) as $o) {
        $starts = (string)get_post_meta((int)$o['concert_id'], '_chemlon_starts_at', true);
        if ($starts !== '' && $starts < $cut) {
            $ids[] = (int)$o['id'];
        }
    }
    foreach ($ids as $id) {
        $wpdb->update($orders, ['name' => 'anonymizované', 'email' => '', 'phone' => '', 'user_id' => null, 'anonymized_at' => chemlon_now()], ['id' => $id]);
    }
    if ($ids) {
        chemlon_audit('orders.anonymize', count($ids) . ' objednávok');
    }
    return count($ids);
}

/** Orders of a signed-in customer: their own and those made with their e-mail before they registered. */
function chemlon_customer_orders(WP_User $user): array
{
    global $wpdb;
    return $wpdb->get_results($wpdb->prepare(
        'SELECT * FROM ' . chemlon_table('orders') . " WHERE (user_id = %d OR (email <> '' AND email = %s)) AND status NOT IN ('hold') ORDER BY created_at DESC LIMIT 100",
        $user->ID,
        $user->user_email
    ), ARRAY_A);
}
