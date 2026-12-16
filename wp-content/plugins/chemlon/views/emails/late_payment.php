<?php
/** @var array $order @var bool $refunded @var string $format */
defined('ABSPATH') || exit;
$lines = [
    __('Dobrý deň,', 'chemlon'),
    /* translators: %s: order number */
    sprintf(__('platba za objednávku %s k nám prišla až po uplynutí času na zaplatenie a vybrané miesta už medzitým kúpil niekto iný. Mrzí nás to.', 'chemlon'), $order['number']),
    $refunded ? __('Celú sumu sme automaticky vrátili na váš platobný prostriedok. Pripísanie môže trvať niekoľko pracovných dní.', 'chemlon') : __('Sumu vám vrátime čo najskôr. Ak ju do 14 dní nedostanete, odpíšte nám na tento e-mail.', 'chemlon'),
    /* translators: %s: link */
    sprintf(__('Vyberte si, prosím, iné miesta na stránke %s.', 'chemlon'), chemlon_page_url('program')),
    __('S pozdravom', 'chemlon') . "\n" . get_bloginfo('name'),
];
echo $format === 'text' ? implode("\n\n", $lines) : '<p>' . implode('</p><p>', array_map(fn($l) => nl2br(esc_html($l)), $lines)) . '</p>';
