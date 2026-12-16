<?php
/**
 * E-mails to customers, sent with wp_mail() (an SMTP plugin such as WP Mail SMTP makes delivery reliable).
 * Every e-mail goes in the language the customer used on the website.
 */

defined('ABSPATH') || exit;

/**
 * Sends an HTML e-mail with a plain-text twin. Attachments: [['name' => …, 'data' => …], …].
 */
function chemlon_mail(string $to, string $subject, string $html, string $text, array $attachments = []): bool
{
    $headers = ['Content-Type: text/html; charset=UTF-8'];
    $from = sanitize_email((string)chemlon_option('mail_from'));
    if ($from !== '') {
        $headers[] = 'From: ' . wp_specialchars_decode((string)chemlon_option('mail_from_name') ?: 'FS Chemlon') . ' <' . $from . '>';
    }
    $replyTo = sanitize_email((string)chemlon_option('contact_email'));
    if ($replyTo !== '') {
        $headers[] = 'Reply-To: ' . $replyTo;
    }
    $bcc = sanitize_email((string)chemlon_option('mail_bcc'));
    if ($bcc !== '') {
        $headers[] = 'Bcc: ' . $bcc;
    }
    $files = [];
    if ($attachments) {
        $dir = trailingslashit(wp_upload_dir()['basedir']) . 'chemlon-tmp/' . wp_generate_password(12, false);
        wp_mkdir_p($dir);
        foreach ($attachments as $a) {
            $path = $dir . '/' . sanitize_file_name($a['name']);
            file_put_contents($path, $a['data']);
            $files[] = $path;
        }
    }
    $alt = function ($phpmailer) use ($text): void {
        $phpmailer->AltBody = $text;
    };
    add_action('phpmailer_init', $alt);
    $ok = wp_mail($to, $subject, chemlon_view('emails/layout', ['body' => $html, 'subject' => $subject]), $headers, $files);
    remove_action('phpmailer_init', $alt);
    foreach ($files as $f) {
        @unlink($f);
    }
    if ($files) {
        @rmdir(dirname($files[0]));
    }
    if (!$ok) {
        chemlon_audit('mail.failed', $subject . ' → ' . $to);
    }
    return $ok;
}

/** The terms of sale as a standalone HTML file (the "durable medium" the law asks for). */
function chemlon_terms_attachment(string $lang): ?array
{
    $id = (int)(get_option('chemlon_pages', [])['podmienky'] ?? 0);
    $id = $id ? chemlon_tr($id, $lang) : 0;
    $post = $id ? get_post($id) : null;
    if (!$post) {
        return null;
    }
    $body = do_shortcode(do_blocks($post->post_content));
    $html = '<!doctype html><meta charset="utf-8"><title>' . esc_html(get_the_title($post)) . '</title>'
        . '<body style="font-family:sans-serif;max-width:46rem;margin:2rem auto;line-height:1.6;padding:0 1rem">'
        . '<h1>' . esc_html(get_the_title($post)) . '</h1>' . wp_kses_post($body) . '</body>';
    return ['name' => ($lang === 'en' ? 'terms-and-conditions' : 'obchodne-podmienky') . '.html', 'data' => $html];
}

/** Confirmation with the tickets after payment, with the terms attached. */
function chemlon_send_order_confirmation(?array $order): bool
{
    if (!$order || $order['email'] === '') {
        return false;
    }
    $lang = $order['lang'] ?: chemlon_default_lang();
    $attachments = [];
    if ($t = chemlon_terms_attachment(chemlon_default_lang())) {
        $attachments[] = $t; // The Slovak terms are the binding ones.
    }
    if ($lang !== chemlon_default_lang() && ($t = chemlon_terms_attachment($lang))) {
        $attachments[] = $t;
    }
    return chemlon_mail_order('order_paid', $order, [], $attachments);
}

/** Sends one of the order e-mails (order_paid, order_cancelled, late_payment) in the order's language. */
function chemlon_mail_order(string $template, array $order, array $extra = [], array $attachments = []): bool
{
    if ($order['email'] === '') {
        return false;
    }
    $lang = $order['lang'] ?: chemlon_default_lang();
    return chemlon_with_lang($lang, function () use ($template, $order, $extra, $attachments, $lang) {
        $c = chemlon_concert(chemlon_tr((int)$order['concert_id'], $lang)) ?? chemlon_concert((int)$order['concert_id']);
        $data = $extra + [
            'order' => $order,
            'c' => $c,
            'items' => chemlon_order_items((int)$order['id']),
            'ticketsUrl' => chemlon_tickets_url($order),
            'orderUrl' => chemlon_order_url($order),
            'deadline' => $c ? chemlon_storno_deadline($c) : 0,
            'fee' => $c ? chemlon_storno_fee_text($c) : '',
        ];
        $subject = match ($template) {
            /* translators: 1: concert, 2: order number */
            'order_paid' => sprintf(__('Vstupenky: %1$s (%2$s)', 'chemlon'), $c['title'] ?? '', $order['number']),
            /* translators: %s: order number */
            'order_cancelled' => sprintf(__('Storno objednávky %s', 'chemlon'), $order['number']),
            /* translators: %s: order number */
            'late_payment' => sprintf(__('Platbu za objednávku %s sme vrátili', 'chemlon'), $order['number']),
            default => (string)$order['number'],
        };
        $html = chemlon_view('emails/' . $template, $data + ['format' => 'html']);
        $text = trim(chemlon_view('emails/' . $template, $data + ['format' => 'text']));
        return chemlon_mail($order['email'], $subject, $html, $text, $attachments);
    });
}

/** Complaint e-mails: received (with the 30-day deadline) and resolved. */
function chemlon_mail_complaint(string $template, array $complaint): bool
{
    return chemlon_with_lang($complaint['lang'] ?: 'sk', function () use ($template, $complaint) {
        /* translators: %d: complaint number */
        $subject = $template === 'complaint_received' ? sprintf(__('Prijali sme vašu reklamáciu č. %d', 'chemlon'), $complaint['id']) : sprintf(__('Vybavenie reklamácie č. %d', 'chemlon'), $complaint['id']);
        $html = chemlon_view('emails/' . $template, ['r' => $complaint, 'format' => 'html']);
        $text = trim(chemlon_view('emails/' . $template, ['r' => $complaint, 'format' => 'text']));
        return chemlon_mail($complaint['email'], $subject, $html, $text);
    });
}
