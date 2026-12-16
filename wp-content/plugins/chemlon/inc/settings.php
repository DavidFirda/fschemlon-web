<?php
/**
 * Settings of the site and of the ticket sale (one option, chemlon_settings).
 * Edited in Vstupenky → Nastavenia. Secrets can also be set in wp-config.php:
 *   define('CHEMLON_STRIPE_SECRET', 'sk_live_…');
 *   define('CHEMLON_STRIPE_WEBHOOK_SECRET', 'whsec_…');
 */

defined('ABSPATH') || exit;

function chemlon_defaults(): array
{
    return [
        // Organiser (seller of the tickets)
        'org_name' => 'Folklórny súbor Chemlon Humenné, občianske združenie',
        'org_address' => '',
        'org_ico' => '',
        'org_dic' => '',
        'org_register' => 'registrované Ministerstvom vnútra SR',
        'org_register_en' => 'registered with the Ministry of the Interior of the Slovak Republic',
        'iban' => 'SK24 1100 0000 0026 2306 6312',
        'founded_year' => '1971',
        // Contacts and social networks (header, footer, people cards)
        'contact_email' => '',
        'contact_phone' => '+421 915 704 567',
        'contact_address' => 'Humenné',
        'facebook_url' => 'https://www.facebook.com/folklornysuborchemlonhumenne/',
        'instagram_url' => 'https://www.instagram.com/fs_chemlon/',
        'youtube_url' => '',
        'footer_text' => 'Tanec, spev a hudba zo Zemplína od roku 1971.',
        'footer_text_en' => 'Dance, song and music from Zemplín since 1971.',
        'venue_default' => 'MsKS Humenné – divadelná sála, Gorkého 1, Humenné',
        // Sale rules (each concert can override them)
        'pay_limit_min' => 60,
        'storno_days' => 14,
        'storno_fee_type' => 'none',
        'storno_fee_value' => 0,
        'max_per_order' => 10,
        'rule_no_orphan' => 0,
        'guest_checkout' => 1,
        'anonymize_days' => 180,
        // Payments
        'payment_provider' => 'demo',
        'stripe_secret' => '',
        'stripe_webhook_secret' => '',
        // E-mails
        'mail_from' => '',
        'mail_from_name' => 'FS Chemlon',
        'mail_bcc' => '',
    ];
}

function chemlon_option(string $key): mixed
{
    // get_option() is cached by WordPress (autoloaded), so reading it on every call is cheap.
    $saved = get_option('chemlon_settings', []);
    $cache = array_merge(chemlon_defaults(), is_array($saved) ? $saved : []);
    if ($key === 'stripe_secret' && defined('CHEMLON_STRIPE_SECRET')) {
        return (string)CHEMLON_STRIPE_SECRET;
    }
    if ($key === 'stripe_webhook_secret' && defined('CHEMLON_STRIPE_WEBHOOK_SECRET')) {
        return (string)CHEMLON_STRIPE_WEBHOOK_SECRET;
    }
    return $cache[$key] ?? null;
}

/** A text setting in the current language: key_en on the English site when it is filled in. */
function chemlon_option_l(string $key): string
{
    if (chemlon_lang() === 'en') {
        $en = (string)chemlon_option($key . '_en');
        if (trim($en) !== '') {
            return $en;
        }
    }
    return (string)chemlon_option($key);
}

function chemlon_option_int(string $key): int
{
    return (int)chemlon_option($key);
}

function chemlon_update_options(array $values): void
{
    $saved = get_option('chemlon_settings', []);
    $saved = is_array($saved) ? $saved : [];
    foreach ($values as $k => $v) {
        if (array_key_exists($k, chemlon_defaults())) {
            $saved[$k] = $v;
        }
    }
    update_option('chemlon_settings', $saved, true);
}

/** Organiser details that are not filled in yet show a visible placeholder in the terms. */
function chemlon_org(string $key): string
{
    $v = trim((string)chemlon_option($key));
    if ($v !== '') {
        return $v;
    }
    return match ($key) {
        'org_address' => __('[doplňte sídlo]', 'chemlon'),
        'org_ico' => __('[doplňte IČO]', 'chemlon'),
        'contact_email' => __('[doplňte e-mail]', 'chemlon'),
        'contact_phone' => __('[doplňte telefón]', 'chemlon'),
        default => '',
    };
}

/** Payment provider in use: 'stripe' when it is switched on and has a key, otherwise the test mode. */
function chemlon_payment_provider(): string
{
    return chemlon_option('payment_provider') === 'stripe' && (string)chemlon_option('stripe_secret') !== '' ? 'stripe' : 'demo';
}

/**
 * Pages with the functions of the sale (checkout, order, account, complaint). Created by the import or
 * in Vstupenky → Nastavenia; stored as IDs of the Slovak pages.
 */
function chemlon_page_id(string $key): int
{
    $pages = get_option('chemlon_pages', []);
    $id = (int)($pages[$key] ?? 0);
    return $id ? chemlon_tr($id) : 0;
}

function chemlon_page_url(string $key, array $args = []): string
{
    $id = chemlon_page_id($key);
    $url = $id ? get_permalink($id) : home_url('/');
    return $args ? add_query_arg($args, $url) : $url;
}
