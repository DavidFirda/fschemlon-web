<?php
/**
 * REST endpoints (wp-json/chemlon/v1/…):
 *  - miesta/{id}          public, seat states of a concert (the seat plan refreshes itself every 30 s)
 *  - stripe               Stripe webhook (checked by its signature)
 *  - admin/miesta/{id}    administration: change seats of a concert
 *  - admin/plan           administration: seats of the hall that are normally not sold
 *  - vstup                check-in at the door
 */

defined('ABSPATH') || exit;

add_action('rest_api_init', function (): void {
    register_rest_route('chemlon/v1', '/miesta/(?P<id>\d+)', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => 'chemlon_rest_seats',
        'args' => ['id' => ['validate_callback' => fn($v) => is_numeric($v)]],
    ]);
    register_rest_route('chemlon/v1', '/stripe', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => 'chemlon_rest_stripe',
    ]);
    register_rest_route('chemlon/v1', '/admin/miesta/(?P<id>\d+)', [
        'methods' => 'POST',
        'permission_callback' => fn() => current_user_can('chemlon_manage_tickets'),
        'callback' => 'chemlon_rest_admin_seats',
    ]);
    register_rest_route('chemlon/v1', '/admin/plan', [
        'methods' => 'POST',
        'permission_callback' => fn() => current_user_can('chemlon_manage_tickets'),
        'callback' => 'chemlon_rest_admin_plan',
    ]);
    register_rest_route('chemlon/v1', '/vstup', [
        'methods' => 'POST',
        'permission_callback' => fn() => current_user_can('chemlon_checkin'),
        'callback' => 'chemlon_rest_checkin',
    ]);
});

function chemlon_rest_seats(WP_REST_Request $r): WP_REST_Response
{
    $c = chemlon_concert((int)$r['id']);
    if (!$c || $c['mode'] !== 'sale' || ($c['status'] === 'draft' && !current_user_can('edit_post', $c['id']))) {
        return new WP_REST_Response(['error' => 'not found'], 404);
    }
    chemlon_expire_stale();
    $hold = chemlon_current_hold();
    $mine = $hold && (int)$hold['concert_id'] === (int)$c['id'] ? (int)$hold['id'] : null;
    $states = [];
    foreach (chemlon_seat_map((int)$c['id'], $mine) as $s) {
        if ($s['state'] !== 'free') {
            $states[$s['id']] = $s['state'];
        }
    }
    $res = new WP_REST_Response(['states' => $states, 'onSale' => chemlon_sale_problem($c) === null]);
    $res->header('Cache-Control', 'no-store');
    return $res;
}

function chemlon_rest_stripe(WP_REST_Request $r): WP_REST_Response
{
    global $wpdb;
    $payload = $r->get_body();
    if (!chemlon_stripe_verify($payload, (string)$r->get_header('stripe_signature'), (string)chemlon_option('stripe_webhook_secret'))) {
        return new WP_REST_Response(['error' => 'invalid signature'], 400);
    }
    $event = json_decode($payload, true);
    if (!is_array($event) || empty($event['id'])) {
        return new WP_REST_Response(['error' => 'invalid payload'], 400);
    }
    $wpdb->suppress_errors(true);
    $new = $wpdb->insert(chemlon_table('payment_events'), ['event_id' => mb_substr((string)$event['id'], 0, 120), 'type' => mb_substr((string)($event['type'] ?? ''), 0, 80), 'created_at' => chemlon_now()]);
    $wpdb->suppress_errors(false);
    if (!$new) {
        return new WP_REST_Response(['received' => true, 'duplicate' => true], 200);
    }
    chemlon_stripe_event($event);
    return new WP_REST_Response(['received' => true], 200);
}

function chemlon_rest_admin_seats(WP_REST_Request $r): WP_REST_Response
{
    $c = chemlon_concert(chemlon_original((int)$r['id']));
    if (!$c) {
        return new WP_REST_Response(['error' => 'not found'], 404);
    }
    $state = (string)$r->get_param('state');
    if (!in_array($state, ['offline', 'blocked', 'free', 'default'], true)) {
        return new WP_REST_Response(['error' => 'state'], 400);
    }
    $ids = array_filter(array_map('trim', explode(',', (string)$r->get_param('seats'))), 'chemlon_is_seat_id');
    $note = sanitize_text_field((string)$r->get_param('note'));
    [$changed, $skipped] = chemlon_set_seats((int)$c['id'], $ids, $state, $note);
    $map = chemlon_seat_map((int)$c['id'], null, true);
    $out = [];
    foreach ($ids as $id) {
        $out[] = $map[$id];
    }
    return new WP_REST_Response(['changed' => $changed, 'skipped' => $skipped, 'seats' => $out]);
}

function chemlon_rest_admin_plan(WP_REST_Request $r): WP_REST_Response
{
    $ids = array_values(array_filter(array_map('trim', explode(',', (string)$r->get_param('seats'))), 'chemlon_is_seat_id'));
    update_option('chemlon_hall_blocked', $ids, false);
    chemlon_audit('hall.plan', count($ids) . ' nepredávaných miest');
    return new WP_REST_Response(['saved' => count($ids)]);
}

function chemlon_rest_checkin(WP_REST_Request $r): WP_REST_Response
{
    global $wpdb;
    $raw = strtoupper(trim((string)$r->get_param('code')));
    $code = preg_replace('/[^A-Z0-9]/', '', str_starts_with($raw, 'FSC:') ? substr($raw, 4) : $raw) ?? '';
    $concertId = (int)$r->get_param('concert');
    $items = chemlon_table('order_items');
    $item = $code !== '' ? $wpdb->get_row($wpdb->prepare("SELECT i.*, o.status, o.number, o.name, o.concert_id FROM $items i JOIN " . chemlon_table('orders') . ' o ON o.id = i.order_id WHERE i.ticket_code = %s', $code), ARRAY_A) : null;
    if (!$item) {
        return new WP_REST_Response(['result' => 'invalid', 'message' => 'Neplatná vstupenka – kód neexistuje.']);
    }
    $base = ['seat' => chemlon_seat_label($item['seat_id']), 'type' => $item['type_name'], 'name' => $item['name'], 'order' => $item['number']];
    if ((int)$item['concert_id'] !== $concertId) {
        return new WP_REST_Response($base + ['result' => 'other', 'message' => 'Vstupenka je na iné podujatie: ' . get_the_title((int)$item['concert_id'])]);
    }
    if ($item['status'] !== 'paid') {
        return new WP_REST_Response($base + ['result' => 'invalid', 'message' => 'Objednávka bola stornovaná – vstupenka neplatí.']);
    }
    if ($item['checked_in_at']) {
        return new WP_REST_Response($base + ['result' => 'used', 'message' => 'Už použitá o ' . wp_date('G:i', chemlon_ts($item['checked_in_at'])) . '.']);
    }
    $updated = $wpdb->query($wpdb->prepare("UPDATE $items SET checked_in_at = %s, checked_in_by = %d WHERE id = %d AND checked_in_at IS NULL", chemlon_now(), get_current_user_id(), $item['id']));
    if (!$updated) {
        return new WP_REST_Response($base + ['result' => 'used', 'message' => 'Vstupenka bola práve použitá.']);
    }
    return new WP_REST_Response($base + ['result' => 'ok', 'message' => 'Platná vstupenka']);
}
