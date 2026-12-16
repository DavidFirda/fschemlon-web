<?php
/** @var array $r complaint @var string $format */
defined('ABSPATH') || exit;
$rejected = $r['status'] === 'rejected';
$lines = array_values(array_filter([
    sprintf(__('Dobrý deň, %s,', 'chemlon'), $r['name']),
    /* translators: 1: number, 2: date */
    $rejected ? sprintf(__('vaša reklamácia č. %1$d bola zamietnutá dňa %2$s.', 'chemlon'), $r['id'], chemlon_date((string)$r['resolved_at'])) : sprintf(__('vaša reklamácia č. %1$d bola vybavená dňa %2$s.', 'chemlon'), $r['id'], chemlon_date((string)$r['resolved_at'])),
    $r['response'] !== '' ? __('Vyjadrenie:', 'chemlon') . "\n" . $r['response'] : '',
    $rejected ? __('Ak s vybavením nesúhlasíte, môžete nás požiadať o nápravu a následne sa obrátiť na subjekt alternatívneho riešenia sporov, napríklad Slovenskú obchodnú inšpekciu (www.soi.sk).', 'chemlon') : '',
    __('S pozdravom', 'chemlon') . "\n" . get_bloginfo('name'),
]));
echo $format === 'text' ? implode("\n\n", $lines) : '<p>' . implode('</p><p>', array_map(fn($l) => nl2br(esc_html($l)), $lines)) . '</p>';
