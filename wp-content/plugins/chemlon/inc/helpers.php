<?php
/**
 * Small helpers shared by the plugin and the theme: dates, money, Slovak plurals, headings with an accent, images.
 */

defined('ABSPATH') || exit;

/** Current local time (site time zone) as 'Y-m-d H:i:s'. All dates of the plugin are stored like this. */
function chemlon_now(): string
{
    return current_time('mysql');
}

/** Local 'Y-m-d H:i:s' → Unix timestamp. Empty or invalid → 0. */
function chemlon_ts(?string $local): int
{
    if (!$local) {
        return 0;
    }
    try {
        return (new DateTimeImmutable($local, wp_timezone()))->getTimestamp();
    } catch (Exception) {
        return 0;
    }
}

/** Unix timestamp → local 'Y-m-d H:i:s'. */
function chemlon_local(int $ts): string
{
    return wp_date('Y-m-d H:i:s', $ts);
}

function chemlon_is_en(): bool
{
    return str_starts_with(determine_locale(), 'en');
}

/** "11. decembra 2026, 19.00" / "Friday 11 December 2026, 7 pm" */
function chemlon_date(?string $local, bool $time = true, bool $weekday = false): string
{
    $ts = chemlon_ts($local);
    if (!$ts) {
        return '';
    }
    $tz = wp_timezone();
    $d = (new DateTimeImmutable('@' . $ts))->setTimezone($tz);
    if (chemlon_is_en()) {
        $out = ($weekday ? $d->format('l') . ' ' : '') . $d->format('j F Y');
        if ($time) {
            $out .= ', ' . ($d->format('i') === '00' ? $d->format('g a') : $d->format('g.i a'));
        }
        return $out;
    }
    $months = ['januára', 'februára', 'marca', 'apríla', 'mája', 'júna', 'júla', 'augusta', 'septembra', 'októbra', 'novembra', 'decembra'];
    $days = ['nedeľa', 'pondelok', 'utorok', 'streda', 'štvrtok', 'piatok', 'sobota'];
    $out = ($weekday ? $days[(int)$d->format('w')] . ' ' : '') . $d->format('j') . '. ' . $months[(int)$d->format('n') - 1] . ' ' . $d->format('Y');
    if ($time) {
        $out .= ', ' . $d->format('G.i');
    }
    return $out;
}

/** Month name for cards: short (dec) or full nominative (december). */
function chemlon_month(int $n, bool $short = false): string
{
    if (chemlon_is_en()) {
        $m = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'][$n - 1];
        return $short ? substr($m, 0, 3) : $m;
    }
    $full = ['január', 'február', 'marec', 'apríl', 'máj', 'jún', 'júl', 'august', 'september', 'október', 'november', 'december'];
    $shortSk = ['jan', 'feb', 'mar', 'apr', 'máj', 'jún', 'júl', 'aug', 'sep', 'okt', 'nov', 'dec'];
    return $short ? $shortSk[$n - 1] : $full[$n - 1];
}

function chemlon_day_name(int $w): string
{
    return chemlon_is_en()
        ? ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'][$w]
        : ['nedeľa', 'pondelok', 'utorok', 'streda', 'štvrtok', 'piatok', 'sobota'][$w];
}

/** Cents → "12,50 €" (Slovak) / "€12.50" (English). */
function chemlon_money(int $cents): string
{
    $v = $cents / 100;
    if (chemlon_is_en()) {
        return '€' . number_format($v, 2, '.', ',');
    }
    return number_format($v, 2, ',', ' ') . ' €';
}

/** "12,50" / "12.5" / "12 €" → cents. */
function chemlon_parse_money(string $s): int
{
    $s = str_replace([' ', "\u{00A0}", '€'], '', trim($s));
    $s = str_replace(',', '.', $s);
    return is_numeric($s) ? (int)round((float)$s * 100) : 0;
}

/**
 * Slovak plural with three forms. Pass the forms through __() so English gets its own words:
 * chemlon_plural($n, __('%d fotka', 'chemlon'), __('%d fotky', 'chemlon'), __('%d fotiek', 'chemlon')).
 */
function chemlon_plural(int $n, string $one, string $few, string $many): string
{
    $form = $n === 1 ? $one : ($n >= 2 && $n <= 4 ? $few : $many);
    return sprintf($form, $n);
}

/**
 * A heading written by the editor with the accent between asterisks:
 * "Uchovávame to, *čo by inak zaniklo*" → the part in asterisks is the red italic.
 */
function chemlon_accent(string $text): string
{
    $safe = esc_html($text);
    return preg_replace('/\*(.+?)\*/u', '<em class="accent">$1</em>', $safe) ?? $safe;
}

/** Heading text without the accent asterisks (for titles and screen readers). */
function chemlon_plain(string $text): string
{
    return trim(str_replace('*', '', $text));
}

/** Lines "a | b | c" → [['a','b','c'], …] padded to $parts. */
function chemlon_lines(string $text, int $parts): array
{
    $out = [];
    foreach (preg_split('/\R/', $text) ?: [] as $line) {
        $p = array_map('trim', explode('|', $line, $parts));
        if ($p[0] === '') {
            continue;
        }
        $out[] = array_pad($p, $parts, '');
    }
    return $out;
}

/** Years on stage, from the founding year in the settings. */
function chemlon_years(): int
{
    $founded = (int)chemlon_option('founded_year');
    return $founded > 1900 ? (int)wp_date('Y') - $founded : 0;
}

/** {roky} = years on stage, {krajiny} = number of countries in a text. */
function chemlon_fill_vars(string $text, int $countries = 0): string
{
    return strtr($text, ['{roky}' => (string)chemlon_years(), '{krajiny}' => (string)$countries]);
}

/** Phone number for a tel: link. */
function chemlon_tel(string $phone): string
{
    return preg_replace('/[^0-9+]/', '', $phone) ?? '';
}

/**
 * Image tag for an attachment with srcset. $lazy = false for the first, most important image.
 * $alt null = the alt text from the media library (in the current language when Polylang translates media).
 */
function chemlon_img(int $id, string $size = 'large', string $sizes = '', ?string $alt = null, bool $lazy = true, string $class = ''): string
{
    if (!$id || !wp_attachment_is_image($id)) {
        return '';
    }
    $attr = ['decoding' => 'async', 'loading' => $lazy ? 'lazy' : false];
    if (!$lazy) {
        $attr['fetchpriority'] = 'high';
    }
    if ($sizes !== '') {
        $attr['sizes'] = $sizes;
    }
    if ($alt === null && chemlon_lang() === 'en') {
        // Photos are shared by both languages; their English description is kept separately.
        $en = (string)get_post_meta($id, '_chemlon_alt_en', true);
        if ($en !== '') {
            $alt = $en;
        }
    }
    if ($alt !== null) {
        $attr['alt'] = $alt;
    }
    if ($class !== '') {
        $attr['class'] = $class;
    }
    if (function_exists('chemlon_img_help_on') && chemlon_img_help_on()) {
        $attr += chemlon_img_help_attrs($id);
    }
    return wp_get_attachment_image($id, $size, false, $attr);
}

/** Visitor IP for the audit log and rate limits (no proxy headers: they can be faked). */
function chemlon_ip(): string
{
    return isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
}

/** Writes one line to the audit log (Vstupenky → Záznam zmien). */
function chemlon_audit(string $action, string $details = ''): void
{
    global $wpdb;
    $u = wp_get_current_user();
    $wpdb->insert($wpdb->prefix . 'chemlon_log', [
        'user_id' => $u->ID ?: null,
        'user_email' => $u->ID ? $u->user_email : '',
        'action' => mb_substr($action, 0, 60),
        'details' => mb_substr($details, 0, 1000),
        'ip' => chemlon_ip(),
        'created_at' => chemlon_now(),
    ]);
}

/** Random code from an alphabet without look-alike characters (for ticket codes). */
function chemlon_code(int $len = 12): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $out = '';
    for ($i = 0; $i < $len; $i++) {
        $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $out;
}

/** Renders a PHP view from the plugin's views folder and returns the HTML. */
function chemlon_view(string $name, array $data = []): string
{
    $file = CHEMLON_DIR . '/views/' . $name . '.php';
    if (!is_file($file)) {
        return '';
    }
    extract($data, EXTR_SKIP);
    ob_start();
    include $file;
    return (string)ob_get_clean();
}

/** Status of an order for people: [label, badge colour]. */
function chemlon_order_status(string $status): array
{
    return match ($status) {
        'paid' => [__('Zaplatená', 'chemlon'), 'ok'],
        'pending' => [__('Čaká na platbu', 'chemlon'), 'warn'],
        'hold' => [__('Rozpracovaná', 'chemlon'), 'neutral'],
        'cancelled' => [__('Stornovaná', 'chemlon'), 'error'],
        'expired' => [__('Nezaplatená včas', 'chemlon'), 'neutral'],
        default => [$status, 'neutral'],
    };
}

function chemlon_badge(string $status): string
{
    [$label, $tone] = chemlon_order_status($status);
    return '<span class="badge badge--' . esc_attr($tone) . '">' . esc_html($label) . '</span>';
}
