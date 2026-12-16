<?php
/** @var array $order @var array $c @var string $format */
defined('ABSPATH') || exit;
$refund = (int)$order['refund_cents'];
$lines = [
    $order['name'] !== '' ? sprintf(__('Dobrý deň, %s,', 'chemlon'), $order['name']) : __('Dobrý deň,', 'chemlon'),
    /* translators: 1: order number, 2: concert, 3: date, 4: reason */
    sprintf(__('objednávka %1$s na podujatie %2$s (%3$s) bola stornovaná. Dôvod: %4$s.', 'chemlon'), $order['number'], $c['title'], chemlon_date($c['starts_at']), __($order['cancel_reason'], 'chemlon')),
    /* translators: %s: amount */
    $refund > 0 ? sprintf(__('Sumu %s vrátime na platobný prostriedok, ktorým ste platili, do 14 dní. Pripísanie na účet môže trvať ešte niekoľko pracovných dní podľa vašej banky.', 'chemlon'), chemlon_money($refund)) : __('Pri tomto storne sa nevracia žiadna suma.', 'chemlon'),
    __('Vstupenky z tejto objednávky už neplatia.', 'chemlon'),
    __('S pozdravom', 'chemlon') . "\n" . get_bloginfo('name'),
];
echo $format === 'text' ? implode("\n\n", $lines) : '<p>' . implode('</p><p>', array_map(fn($l) => nl2br(esc_html($l)), $lines)) . '</p>';
