<?php
/**
 * Vzhľad → Prispôsobiť → FS Chemlon: the edge above the footer, the dark-mode button and the language
 * switch. (The order, texts and edges of the home page sections are edited on the home page itself.)
 */

defined('ABSPATH') || exit;

add_action('customize_register', function (WP_Customize_Manager $wp): void {
    $wp->add_section('chemlon', ['title' => 'FS Chemlon', 'priority' => 30, 'description' => 'Poradie, texty a prechody častí úvodnej stránky upravíte priamo na stránke Úvod v editore blokov.']);

    $wp->add_setting('chemlon_logo_style', ['default' => 'farebne', 'sanitize_callback' => fn($v) => in_array($v, ['farebne', 'jednofarebne', 'napis'], true) ? $v : 'farebne']);
    $wp->add_control('chemlon_logo_style', ['section' => 'title_tagline', 'priority' => 8, 'label' => 'Vstavané logo súboru', 'type' => 'select',
        'choices' => ['farebne' => 'Farebná čižma a nápis Chemlon', 'jednofarebne' => 'Čižma vo farbe nápisu', 'napis' => 'Len nápis Chemlon'],
        'description' => 'Platí v hlavičke, v pätičke a nad nadpisom úvodu. Keď nižšie nahráte vlastné logo, použije sa to.']);
    foreach ([
        'chemlon_logo_band_white' => ['#2F6BD1', 'Pás na klobúku, keď je logo biele', 'Na fotkách, v pätičke a v tmavom režime. Predvolená je modrá, červená z kresby je #DA3832.'],
        'chemlon_logo_band' => ['#DA3832', 'Pás na klobúku, keď je logo farebné', 'Na svetlých stránkach. Predvolená je červená.'],
    ] as $key => [$color, $label, $help]) {
        $wp->add_setting($key, ['default' => $color, 'sanitize_callback' => 'sanitize_hex_color']);
        $wp->add_control(new WP_Customize_Color_Control($wp, $key, ['section' => 'title_tagline', 'priority' => 8, 'label' => $label, 'description' => $help,
            'active_callback' => fn() => get_theme_mod('chemlon_logo_style', 'farebne') === 'farebne' && !get_theme_mod('custom_logo')]));
    }
    $wp->add_setting('chemlon_logo_colors', ['default' => false, 'sanitize_callback' => 'rest_sanitize_boolean']);
    $wp->add_control('chemlon_logo_colors', ['section' => 'title_tagline', 'priority' => 9, 'label' => 'Logo vo vlastných farbách', 'type' => 'checkbox',
        'description' => 'Bez zaškrtnutia web logo prefarbí (modré v hlavičke, biele na fotkách) – logo musí mať priehľadné pozadie (PNG alebo WebP). Týka sa len vlastného nahratého loga.']);

    $wp->add_setting('chemlon_share_image', ['default' => 0, 'sanitize_callback' => 'absint']);
    $wp->add_control(new WP_Customize_Media_Control($wp, 'chemlon_share_image', ['section' => 'chemlon', 'mime_type' => 'image', 'label' => 'Obrázok pri zdieľaní na sociálnych sieťach',
        'description' => 'Použije sa pri stránkach bez vlastného obrázka. Ideálne 1200 × 630 px. Bez neho sa použije obrázok s logom súboru.']));

    $wp->add_setting('chemlon_vzor', ['default' => 'ruze', 'sanitize_callback' => fn($v) => in_array($v, ['ruze', 'kriziky'], true) ? $v : 'ruze']);
    $wp->add_control('chemlon_vzor', ['section' => 'chemlon', 'label' => 'Vzor výšivky', 'type' => 'select',
        'choices' => ['ruze' => 'Ružičky z košele (nový)', 'kriziky' => 'Krížiky (pôvodný)'],
        'description' => 'Platí pre celý web: pás nad pätičkou, pod nadpismi stránok, oddeľovač v texte, kartičky ľudí bez fotky a ozdoba v časti Podpora (ruža alebo srdce).']);
    $wp->add_setting('chemlon_footer_groups', ['default' => false, 'sanitize_callback' => fn($v) => (bool)$v]);
    $wp->add_control('chemlon_footer_groups', ['section' => 'chemlon', 'type' => 'checkbox', 'label' => 'Stĺpec „Zložky“ v pätičke',
        'description' => 'Zoznam stránok zložiek. Odkazy v stĺpci Kontakt (Kontakt, Pre organizátorov) upravíte v Menu → „Pätička – odkazy pod kontaktom“. Názov združenia, e-mail a číslo účtu sú v Chemlon → Nastavenia.']);
    $wp->add_setting('chemlon_group_more', ['default' => true, 'sanitize_callback' => 'rest_sanitize_boolean']);
    $wp->add_control('chemlon_group_more', ['section' => 'chemlon', 'type' => 'checkbox', 'label' => '„Spoznajte tiež“ na stránkach zložiek',
        'description' => 'Pod textom každej zložky kartičky s fotkou ostatných zložiek.']);
    $wp->add_setting('chemlon_footer_edge', ['default' => 'vlna', 'sanitize_callback' => fn($v) => in_array($v, ['vlna', 'obluk', 'sikmo', 'cipka', 'rovno'], true) ? $v : 'vlna']);
    $wp->add_control('chemlon_footer_edge', ['section' => 'chemlon', 'label' => 'Prechod nad pätičkou', 'type' => 'select', 'choices' => ['vlna' => 'Vlna', 'obluk' => 'Oblúk', 'sikmo' => 'Šikmo', 'cipka' => 'Čipka', 'rovno' => 'Rovno']]);

    $wp->add_setting('chemlon_theme_toggle', ['default' => true, 'sanitize_callback' => 'rest_sanitize_boolean']);
    $wp->add_setting('chemlon_nav_account', ['default' => true, 'sanitize_callback' => 'rest_sanitize_boolean']);
    $wp->add_control('chemlon_nav_account', ['section' => 'chemlon', 'label' => 'Odkaz „Prihlásiť sa / Môj účet“ v hlavičke', 'type' => 'checkbox',
        'description' => 'Ostatné odkazy v hlavičke upravíte v časti Menu (Hlavné menu).']);
    $wp->add_setting('chemlon_nav_tickets', ['default' => false, 'sanitize_callback' => 'rest_sanitize_boolean']);
    $wp->add_control('chemlon_nav_tickets', ['section' => 'chemlon', 'label' => 'Červené tlačidlo „Vstupenky“ v hlavičke', 'type' => 'checkbox']);
    $wp->add_control('chemlon_theme_toggle', ['section' => 'chemlon', 'label' => 'Tlačidlo tmavého režimu v hlavičke', 'type' => 'checkbox']);
    $wp->add_setting('chemlon_header_socials', ['default' => 'logo', 'sanitize_callback' => fn($v) => in_array($v, ['logo', 'vpravo', 'menu'], true) ? $v : 'logo']);
    $wp->add_control('chemlon_header_socials', ['section' => 'chemlon', 'type' => 'select', 'label' => 'Ikonky sietí (Facebook, Instagram) v hlavičke',
        'choices' => ['logo' => 'Hneď pri logu', 'vpravo' => 'Vpravo, pred prepínačom jazyka', 'menu' => 'Len v menu na mobile a tablete'],
        'description' => 'Na mobile a tablete sú ikonky vždy v menu (pod odkazmi). Adresy sietí sú v Chemlon → Nastavenia.']);

    $wp->add_setting('chemlon_lang_switch', ['default' => true, 'sanitize_callback' => 'rest_sanitize_boolean']);
    $wp->add_control('chemlon_lang_switch', ['section' => 'chemlon', 'label' => 'Prepínač SK / EN v hlavičke (keď je zapnutý Polylang)', 'type' => 'checkbox']);
});
