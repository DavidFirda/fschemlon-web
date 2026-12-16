<?php
/**
 * Languages. The site is Slovak; the English version is made with the free Polylang plugin.
 * Without Polylang everything works in Slovak only. Fixed texts of the theme and the plugin are
 * translated by languages/*.l10n.php; texts written in the administration are translated in Polylang
 * (each page, concert, programme and album has its English twin).
 */

defined('ABSPATH') || exit;

function chemlon_has_polylang(): bool
{
    return function_exists('pll_current_language') && function_exists('pll_get_post');
}

/** Language of a form being handled (admin-post.php has no language of its own). */
$GLOBALS['chemlon_lang_override'] = null;

/**
 * Query arguments for lists of the current language. Polylang adds the language itself on pages of the site,
 * but not when the block editor asks for a preview, so lists ask for it explicitly.
 */
function chemlon_lang_query(): array
{
    return chemlon_has_polylang() ? ['lang' => chemlon_lang()] : [];
}

/** 'sk' or 'en'. */
function chemlon_lang(): string
{
    if (!empty($GLOBALS['chemlon_lang_override'])) {
        return $GLOBALS['chemlon_lang_override'];
    }
    if (chemlon_has_polylang()) {
        $l = pll_current_language('slug');
        if ($l) {
            return $l;
        }
    }
    return chemlon_is_en() ? 'en' : 'sk';
}

function chemlon_default_lang(): string
{
    if (function_exists('pll_default_language')) {
        return pll_default_language('slug') ?: 'sk';
    }
    return 'sk';
}

/** The same post in another language (or in the current one). Falls back to the post itself. */
function chemlon_tr(int $postId, ?string $lang = null): int
{
    if (!$postId || !chemlon_has_polylang()) {
        return $postId;
    }
    $t = pll_get_post($postId, $lang ?? chemlon_lang());
    return $t ? (int)$t : $postId;
}

/**
 * The Slovak original of a post. Ticket sales, seats and orders always belong to the original concert,
 * so the English page of a concert sells the very same seats.
 */
function chemlon_original(int $postId): int
{
    if (!$postId || !chemlon_has_polylang()) {
        return $postId;
    }
    $t = pll_get_post($postId, chemlon_default_lang());
    return $t ? (int)$t : $postId;
}

/**
 * Sets the language for the rest of a form request: messages, e-mails and the pages we redirect to.
 * Only languages of the site are accepted.
 */
function chemlon_use_lang(string $lang): void
{
    $known = function_exists('pll_languages_list') ? (array)pll_languages_list() : ['sk'];
    if (!$known) {
        $known = ['sk'];
    }
    if (!in_array($lang, $known, true)) {
        $lang = chemlon_default_lang();
    }
    $GLOBALS['chemlon_lang_override'] = $lang;
    chemlon_switch_locale(chemlon_locale_of($lang));
}

/*
 * Switching the language of texts. WordPress switches only to locales whose core translation is installed;
 * our own texts must switch even without it, so the locale is then forced for our text domain only.
 */
$GLOBALS['chemlon_forced_locale'] = null;
$GLOBALS['chemlon_locale_stack'] = [];

add_filter('determine_locale', fn($l) => $GLOBALS['chemlon_forced_locale'] ?? $l, 99);

function chemlon_reload_textdomain(): void
{
    unload_textdomain('chemlon', true);
    load_plugin_textdomain('chemlon', false, 'chemlon/languages');
}

function chemlon_switch_locale(string $locale): void
{
    $current = determine_locale();
    if ($locale === $current) {
        $GLOBALS['chemlon_locale_stack'][] = ['none', null];
        return;
    }
    if (switch_to_locale($locale)) {
        $GLOBALS['chemlon_locale_stack'][] = ['core', null];
        return;
    }
    $GLOBALS['chemlon_locale_stack'][] = ['forced', $GLOBALS['chemlon_forced_locale']];
    $GLOBALS['chemlon_forced_locale'] = $locale;
    chemlon_reload_textdomain();
}

function chemlon_restore_locale(): void
{
    [$mode, $previous] = array_pop($GLOBALS['chemlon_locale_stack']) ?? ['none', null];
    if ($mode === 'core') {
        restore_previous_locale();
    } elseif ($mode === 'forced') {
        $GLOBALS['chemlon_forced_locale'] = $previous;
        chemlon_reload_textdomain();
    }
}

/** Hidden field with the language of the page a form is on. */
function chemlon_lang_field(): string
{
    return '<input type="hidden" name="lang" value="' . esc_attr(chemlon_lang()) . '">';
}

/** Locale of a language slug (for e-mails in the customer's language). */
function chemlon_locale_of(string $lang): string
{
    if ($lang === 'sk') {
        return 'sk_SK';
    }
    if (function_exists('PLL') && PLL()->model) {
        $l = PLL()->model->get_language($lang);
        if ($l && !empty($l->locale)) {
            return $l->locale;
        }
    }
    return 'en_US';
}

/** Runs $fn with texts in the given language (e-mails to a customer who bought on the English site). */
function chemlon_with_lang(string $lang, callable $fn): mixed
{
    $before = $GLOBALS['chemlon_lang_override'];
    $GLOBALS['chemlon_lang_override'] = $lang;
    chemlon_switch_locale(chemlon_locale_of($lang));
    try {
        return $fn();
    } finally {
        chemlon_restore_locale();
        $GLOBALS['chemlon_lang_override'] = $before;
    }
}

/**
 * Links to the other language versions of the current page, for the switch in the header.
 * Returns [['slug' => 'en', 'name' => 'English', 'url' => …, 'current' => bool], …].
 */
function chemlon_language_links(): array
{
    if (!function_exists('pll_the_languages')) {
        return [];
    }
    $raw = pll_the_languages(['raw' => 1, 'hide_if_empty' => 0, 'hide_if_no_translation' => 0, 'echo' => 0]);
    if (!is_array($raw)) {
        return [];
    }
    $out = [];
    foreach ($raw as $l) {
        $out[] = ['slug' => $l['slug'], 'name' => $l['name'], 'url' => $l['url'], 'current' => !empty($l['current_lang'])];
    }
    return $out;
}

/** Translatable post types for Polylang. */
add_filter('pll_get_post_types', function (array $types, bool $isSettings): array {
    foreach (['chemlon_koncert', 'chemlon_program', 'chemlon_album'] as $t) {
        $types[$t] = $t;
    }
    return $types;
}, 10, 2);

/**
 * Date, sale and rules of a concert live on the Slovak original only (the English page reads them from
 * there). Polylang must not copy or synchronise them between the twins; venue and performers are texts
 * and each language keeps its own.
 */
add_filter('pll_copy_post_metas', function (array $keys): array {
    return array_values(array_filter($keys, fn($k) => !str_starts_with((string)$k, '_chemlon_') || in_array($k, ['_chemlon_venue', '_chemlon_performers'], true)));
});
