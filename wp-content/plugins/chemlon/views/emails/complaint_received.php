<?php
/** @var array $r complaint @var string $format */
defined('ABSPATH') || exit;
$lines = [
    sprintf(__('Dobrý deň, %s,', 'chemlon'), $r['name']),
    /* translators: 1: number, 2: date */
    sprintf(__('potvrdzujeme prijatie vašej reklamácie č. %1$d dňa %2$s.', 'chemlon'), $r['id'], chemlon_date($r['received_at'])),
    /* translators: %s: date */
    sprintf(__('Vybavíme ju najneskôr do %s a o výsledku vás budeme informovať e-mailom.', 'chemlon'), chemlon_date($r['deadline_at'], false)),
    __('Text reklamácie:', 'chemlon') . "\n" . $r['message'],
    __('S pozdravom', 'chemlon') . "\n" . get_bloginfo('name'),
];
echo $format === 'text' ? implode("\n\n", $lines) : '<p>' . implode('</p><p>', array_map(fn($l) => nl2br(esc_html($l)), $lines)) . '</p>';
