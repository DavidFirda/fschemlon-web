<?php
/**
 * [chemlon_udaj kluc="org_name"] – details of the organiser and rules of the sale inside page texts
 * (terms of sale, privacy policy). They change in one place: Vstupenky → Nastavenia.
 * Keys: org_name, org_address, org_ico, org_dic, org_register, org_email, org_phone, site_url,
 * storno_days, storno_fee, pay_limit, payment_provider.
 */

defined('ABSPATH') || exit;

add_shortcode('chemlon_udaj', function ($atts): string {
    $key = sanitize_key($atts['kluc'] ?? '');
    $value = match ($key) {
        'org_name' => (string)chemlon_option('org_name'),
        'org_address' => chemlon_org('org_address'),
        'org_ico' => chemlon_org('org_ico'),
        'org_dic' => (string)chemlon_option('org_dic'),
        'org_register' => chemlon_option_l('org_register'),
        'org_email' => chemlon_org('contact_email'),
        'org_phone' => chemlon_org('contact_phone'),
        'site_url' => untrailingslashit(home_url()),
        'storno_days' => (string)chemlon_option_int('storno_days'),
        'storno_fee' => chemlon_storno_fee_text(),
        'pay_limit' => (string)max(30, chemlon_option_int('pay_limit_min')),
        'payment_provider' => chemlon_payment_provider() === 'stripe' ? __('Stripe (Stripe Payments Europe, Ltd., Írsko)', 'chemlon') : __('testovacia platobná brána', 'chemlon'),
        default => '',
    };
    return esc_html($value);
});
