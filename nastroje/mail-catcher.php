<?php
/*
 * Len na testovanie (nenahrávať na ostrý web): skopírujte do wp-content/mu-plugins/. E-maily sa neodošlú,
 * zapíšu sa do súboru, ktorý číta e2e.py (CHEMLON_MAIL_LOG).
 */
add_filter('pre_wp_mail', function ($null, $atts) {
    $file = getenv('CHEMLON_MAIL_LOG') ?: '/tmp/chemlon-mail.log';
    $line = json_encode(['to' => $atts['to'], 'subject' => $atts['subject'], 'attachments' => array_map('basename', (array)$atts['attachments']), 'len' => strlen($atts['message']), 'body' => mb_substr(wp_strip_all_tags($atts['message']), 0, 600)], JSON_UNESCAPED_UNICODE);
    file_put_contents($file, $line . "\n", FILE_APPEND);
    return true;
}, 10, 2);
