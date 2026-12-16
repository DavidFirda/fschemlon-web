<?php
/**
 * Payments.
 *  - stripe: hosted Stripe Checkout page (card, Apple Pay, Google Pay). Card data never reach this server.
 *  - demo:   test mode without real money, for trying the sale before Stripe is connected.
 */

defined('ABSPATH') || exit;

/** Creates the payment and returns ['url' => where to send the customer, 'ref' => provider reference]. */
function chemlon_payment_create(array $order, array $c): array
{
    $token = chemlon_order_token($order);
    if (chemlon_payment_provider() === 'demo') {
        return ['url' => chemlon_order_url($order, ['platba' => 'test']), 'ref' => 'demo-' . $order['id']];
    }
    $count = count(chemlon_order_items((int)$order['id']));
    $expires = max(time() + 1830, chemlon_ts($order['expires_at']));
    $session = chemlon_stripe('POST', '/v1/checkout/sessions', [
        'mode' => 'payment',
        'locale' => chemlon_lang() === 'en' ? 'en' : 'sk',
        'customer_email' => $order['email'],
        'client_reference_id' => (string)$order['id'],
        'metadata' => ['order_id' => (string)$order['id'], 'order_number' => $order['number']],
        'payment_intent_data' => [
            /* translators: 1: order number, 2: concert */
            'description' => sprintf(__('Objednávka %1$s – %2$s', 'chemlon'), $order['number'], $c['title']),
            'metadata' => ['order_id' => (string)$order['id']],
        ],
        'line_items' => [[
            'quantity' => 1,
            'price_data' => [
                'currency' => 'eur',
                'unit_amount' => (int)$order['total_cents'],
                'product_data' => ['name' => mb_substr($c['title'] . ' – ' . chemlon_plural($count, __('%d vstupenka', 'chemlon'), __('%d vstupenky', 'chemlon'), __('%d vstupeniek', 'chemlon')), 0, 250)],
            ],
        ]],
        'expires_at' => $expires,
        'success_url' => add_query_arg(['action' => 'chemlon_return', 'o' => $token], admin_url('admin-post.php')) . '&session_id={CHECKOUT_SESSION_ID}',
        'cancel_url' => chemlon_page_url('pokladna'),
    ], 'order-' . $order['id'] . '-' . substr(hash('sha256', $order['expires_at'] . '|' . $order['total_cents'] . '|' . $order['email']), 0, 16));
    return ['url' => (string)$session['url'], 'ref' => (string)$session['id']];
}

/** Asks Stripe whether the order is paid: ['paid' => bool, 'payment_ref' => …, 'amount' => cents]. */
function chemlon_payment_check(array $order): array
{
    if ($order['provider'] !== 'stripe' || $order['provider_ref'] === '') {
        return ['paid' => false, 'payment_ref' => '', 'amount' => 0];
    }
    $s = chemlon_stripe('GET', '/v1/checkout/sessions/' . rawurlencode($order['provider_ref']));
    return [
        'paid' => ($s['payment_status'] ?? '') === 'paid',
        'payment_ref' => (string)($s['payment_intent'] ?? ''),
        'amount' => (int)($s['amount_total'] ?? 0),
    ];
}

/** Returns money to the customer. True when the refund was accepted. */
function chemlon_payment_refund(array $order, int $cents): bool
{
    if ($cents <= 0 || $order['provider'] !== 'stripe') {
        return true;
    }
    if ($order['payment_ref'] === '') {
        throw new RuntimeException('Chýba identifikátor platby, vráťte peniaze ručne v Stripe.');
    }
    $r = chemlon_stripe('POST', '/v1/refunds', [
        'payment_intent' => $order['payment_ref'],
        'amount' => $cents,
        'metadata' => ['order_id' => (string)$order['id']],
    ], 'refund-' . $order['id'] . '-' . $cents);
    chemlon_audit('order.refund', $order['number'] . ' ' . chemlon_money($cents) . ' ' . ($r['status'] ?? ''));
    return in_array($r['status'] ?? '', ['succeeded', 'pending'], true);
}

function chemlon_stripe(string $method, string $path, array $params = [], ?string $idempotencyKey = null): array
{
    $headers = ['Authorization' => 'Bearer ' . chemlon_option('stripe_secret'), 'Stripe-Version' => '2024-06-20'];
    if ($idempotencyKey) {
        $headers['Idempotency-Key'] = $idempotencyKey;
    }
    $url = 'https://api.stripe.com' . $path;
    $args = ['headers' => $headers, 'timeout' => 30];
    if ($method === 'GET') {
        $res = wp_remote_get($params ? $url . '?' . http_build_query($params) : $url, $args);
    } else {
        $args['body'] = http_build_query($params);
        $args['headers']['Content-Type'] = 'application/x-www-form-urlencoded';
        $res = wp_remote_post($url, $args);
    }
    if (is_wp_error($res)) {
        throw new RuntimeException('Platobná brána nie je dostupná: ' . $res->get_error_message());
    }
    $status = (int)wp_remote_retrieve_response_code($res);
    $data = json_decode((string)wp_remote_retrieve_body($res), true) ?: [];
    if ($status >= 400) {
        throw new RuntimeException('Platobná brána: ' . ($data['error']['message'] ?? "chyba $status"));
    }
    return $data;
}

/** Checks the Stripe-Signature header (HMAC-SHA256, 5 minutes tolerance). */
function chemlon_stripe_verify(string $payload, string $header, string $secret): bool
{
    if ($secret === '' || $header === '') {
        return false;
    }
    $t = null;
    $sigs = [];
    foreach (explode(',', $header) as $part) {
        [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
        if ($k === 't') {
            $t = (int)$v;
        } elseif ($k === 'v1') {
            $sigs[] = $v;
        }
    }
    if (!$t || abs(time() - $t) > 300) {
        return false;
    }
    $expected = hash_hmac('sha256', $t . '.' . $payload, $secret);
    foreach ($sigs as $s) {
        if (hash_equals($expected, $s)) {
            return true;
        }
    }
    return false;
}

/** Handles one verified Stripe event. */
function chemlon_stripe_event(array $event): void
{
    global $wpdb;
    $s = $event['data']['object'] ?? [];
    $type = (string)($event['type'] ?? '');
    $orderId = (int)($s['metadata']['order_id'] ?? $s['client_reference_id'] ?? 0);
    if (!$orderId) {
        return;
    }
    if (in_array($type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true) && ($s['payment_status'] ?? '') === 'paid') {
        chemlon_finalize_paid($orderId, (string)($s['payment_intent'] ?? ''), (int)($s['amount_total'] ?? 0), 'webhook');
    } elseif ($type === 'checkout.session.expired') {
        $o = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . chemlon_table('orders') . " WHERE id = %d AND status IN ('hold','pending') AND provider_ref = %s", $orderId, (string)($s['id'] ?? '')), ARRAY_A);
        if ($o) {
            $wpdb->update(chemlon_table('orders'), ['status' => 'expired', 'cancelled_at' => chemlon_now()], ['id' => (int)$o['id']]);
            $wpdb->delete(chemlon_table('seat_locks'), ['order_id' => (int)$o['id']]);
        }
    }
}
