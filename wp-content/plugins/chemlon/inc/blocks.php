<?php
/**
 * Blocks of the site (category "FS Chemlon" in the block inserter).
 *
 * The home page is a page made of section blocks (Úvod s fotkami, Najbližšie vystúpenia, O súbore …).
 * Editors move them, hide them, choose the variant, the shape of the edge above the section and edit
 * the texts in the block sidebar; the editor shows the real section as it will look on the site.
 * Other blocks: Ľudia (people cards), Programy súboru, Albumy, and the pages of the sale.
 */

defined('ABSPATH') || exit;

/** Shapes of the edge between two sections; the edge is drawn at the top of a section in its colour. */
function chemlon_edges(): array
{
    return ['vlna' => 'Vlna', 'obluk' => 'Oblúk', 'sikmo' => 'Šikmo', 'cipka' => 'Čipka', 'rovno' => 'Rovno'];
}

/**
 * Definitions of the blocks. Fields: [key, type, label, default, help].
 * Types: text, textarea, lines (one item per line, parts separated by |), url, toggle, image, images, number,
 * select (the sixth item lists the choices; chemlon_choice() reads the value).
 */
function chemlon_block_defs(): array
{
    return [
        'uvod' => [
            'title' => 'Úvod s fotkami',
            'description' => 'Prvé, čo návštevník uvidí: fotky súboru, nadpis a tlačidlá. Pri najbližšom koncerte s predajom sa ukáže aj odkaz na výber miest.',
            'icon' => 'cover-image',
            'layout' => 'section',
            'edge' => null,
            'variants' => ['slideshow' => 'Fotky sa striedajú', 'single' => 'Jedna fotka'],
            'fields' => [
                ['logo', 'toggle', 'Logo nad nadpisom', false, 'Logo je už v hlavičke nad fotkou, tu je navyše.'],
                ['logo_image', 'image', 'Iné logo nad nadpisom (nepovinné)', 0, 'Bez neho sa použije logo súboru. Najlepšie PNG alebo SVG s priehľadným pozadím.'],
                ['title', 'text', 'Veľký nadpis', 'Piesne a tance *horného Zemplína*', 'Časť medzi *hviezdičkami* bude červenou kurzívou.'],
                ['text', 'textarea', 'Text pod nadpisom', ''],
                ['images', 'images', 'Fotky', [], 'Prvá fotka sa zobrazí hneď a použije sa aj pri zdieľaní na sociálnych sieťach. Na celú šírku obrazovky – ideálne aspoň 2400 px na šírku.', 1920],
                ['button', 'text', 'Hlavné tlačidlo', 'Program a vstupenky'],
                ['button_url', 'url', 'Odkaz hlavného tlačidla', ''],
                ['button2', 'text', 'Druhé tlačidlo', 'Spoznajte súbor'],
                ['button2_url', 'url', 'Odkaz druhého tlačidla', ''],
            ],
        ],
        'vystupenia' => [
            'title' => 'Najbližšie vystúpenia',
            'description' => 'Koncerty a vystúpenia z časti Vystúpenia, s predajom vstupeniek.',
            'icon' => 'calendar-alt',
            'layout' => 'section',
            'edge' => 'vlna',
            'variants' => ['rad' => 'Rad kartičiek (na úvod)', 'mriezka' => 'Všetky vystúpenia (stránka Program)'],
            'fields' => [
                ['title', 'text', 'Nadpis', 'Najbližšie *vystúpenia*'],
                ['text', 'textarea', 'Text pod nadpisom', ''],
                ['more_url', 'url', 'Odkaz „Celý program“', ''],
                ['past', 'toggle', 'Ukázať aj uplynulé vystúpenia', false],
            ],
        ],
        'o-subore' => [
            'title' => 'O súbore',
            'icon' => 'groups',
            'layout' => 'section',
            'edge' => 'rovno',
            'variants' => ['stats' => 'Text, fotka a čísla', 'photos' => 'Text a dve fotky'],
            'fields' => [
                ['title', 'text', 'Nadpis', ''],
                ['lead', 'textarea', 'Úvodný odsek (väčším písmom)', ''],
                ['text', 'textarea', 'Ďalší text', '', 'Prázdny riadok začne nový odsek.'],
                ['image', 'image', 'Hlavná fotka', 0, '', 1200],
                ['image2', 'image', 'Druhá fotka (pri variante s dvoma fotkami)', 0, '', 800],
                ['stats', 'lines', 'Čísla', '', 'Každé na nový riadok: číslo | čo znamená | doplnok. Najviac 4. {roky} = roky na javisku, {krajiny} = počet krajín.'],
                ['card_pos', 'select', 'Poloha tabuľky s číslami', 'vpravo', '', ['vlavo' => 'Vľavo', 'stred' => 'V strede', 'vpravo' => 'Vpravo']],
                ['card_overlap', 'toggle', 'Tabuľka zasahuje do fotky', true, 'Vypnite, ak má byť tabuľka celá pod fotkou.'],
                ['button', 'text', 'Tlačidlo', 'Celý profil súboru'],
                ['button_url', 'url', 'Odkaz tlačidla', ''],
                ['button2', 'text', 'Druhé tlačidlo', 'História od roku 1971'],
                ['button2_url', 'url', 'Odkaz druhého tlačidla', ''],
            ],
        ],
        'zlozky' => [
            'title' => 'Zložky súboru',
            'description' => 'Stránky so šablónou „Zložka súboru“ v poradí podľa ich poradia. Fotka je obrázok stránky, text je jej zhrnutie.',
            'icon' => 'screenoptions',
            'layout' => 'section',
            'edge' => 'obluk',
            'variants' => ['mozaika' => 'Mozaika – prvá zložka veľká', 'mriezka' => 'Rovnaké karty'],
            'fields' => [
                ['title', 'text', 'Nadpis', 'Zložky *súboru*'],
                ['text', 'textarea', 'Text pod nadpisom', ''],
            ],
        ],
        'deti' => [
            'title' => 'Pre deti a rodičov',
            'description' => 'Cesta detí cez SZUŠ Kudlovská do Chemloňáčika s odkazmi na stránku školy (EduPage).',
            'icon' => 'smiley',
            'layout' => 'section',
            'edge' => 'vlna',
            'fields' => [
                ['title', 'text', 'Nadpis', ''],
                ['text', 'textarea', 'Text', ''],
                ['steps', 'lines', 'Kroky', '', 'Každý na nový riadok: názov | popis'],
                ['image', 'image', 'Fotka', 0, '', 1200],
                ['card_pos', 'select', 'Poloha karty s odkazmi', 'stred', '', ['vlavo' => 'Vľavo', 'stred' => 'V strede', 'vpravo' => 'Vpravo']],
                ['card_overlap', 'toggle', 'Karta zasahuje do fotky', true, 'Vypnite, ak má byť karta celá pod fotkou.'],
                ['kids_url', 'url', 'Chemloňáčik na stránke školy (EduPage)', ''],
                ['news_url', 'url', 'Novinky školy', ''],
                ['album_url', 'url', 'Fotoalbum školy', ''],
                ['page_url', 'url', 'Odkaz „Všetko o Chemloňáčiku“', ''],
                ['contact_url', 'url', 'Odkaz „Opýtať sa na zápis“', ''],
            ],
        ],
        'vyrocie' => [
            'title' => 'Výročie',
            'description' => 'Spomienka na výročie s plagátom a odkazom na fotky. Kedykoľvek ju odstránite.',
            'icon' => 'awards',
            'layout' => 'section',
            'edge' => 'rovno',
            'fields' => [
                ['title', 'text', 'Nadpis', ''],
                ['text', 'textarea', 'Text', ''],
                ['image', 'image', 'Plagát alebo fotka', 0, '', 800],
                ['link', 'url', 'Odkaz', ''],
                ['link_label', 'text', 'Text odkazu', 'Viac'],
            ],
        ],
        'svet' => [
            'title' => 'Kde sme hrali',
            'icon' => 'admin-site-alt3',
            'layout' => 'section',
            'edge' => 'vlna',
            'fields' => [
                ['title', 'text', 'Nadpis', '', '{krajiny} = počet krajín zo zoznamu.'],
                ['text', 'textarea', 'Text', ''],
                ['countries', 'textarea', 'Krajiny', '', 'Oddelené čiarkou.'],
                ['awards', 'lines', 'Ocenenia', '', 'Každé na nový riadok: rok | ocenenie | miesto | kto'],
                ['image', 'image', 'Fotka v pozadí', 0, 'Na celú šírku obrazovky – ideálne aspoň 2400 px na šírku.', 1920],
                ['history_url', 'url', 'Odkaz „Celá história súboru“', ''],
            ],
        ],
        'galeria' => [
            'title' => 'Fotogaléria',
            'icon' => 'format-gallery',
            'layout' => 'section',
            'edge' => 'vlna',
            'variants' => ['albumy' => 'Najnovšie albumy', 'fotky' => 'Pás fotiek'],
            'fields' => [
                ['title', 'text', 'Nadpis', 'Z javiska *aj zo zákulisia*'],
                ['images', 'images', 'Fotky pre pás fotiek', [], '', 1200],
                ['more_url', 'url', 'Odkaz „Všetky albumy“', ''],
            ],
        ],
        'pozvite' => [
            'title' => 'Pozvite nás',
            'icon' => 'megaphone',
            'layout' => 'section',
            'edge' => 'rovno',
            'fields' => [
                ['title', 'text', 'Nadpis', ''],
                ['text', 'textarea', 'Text', ''],
                ['person', 'text', 'Kto dvíha telefón', ''],
                ['phone', 'text', 'Telefón', '', 'Prázdne = telefón z nastavení.'],
                ['image', 'image', 'Fotka v pozadí', 0, 'Na celú šírku obrazovky – ideálne aspoň 2400 px na šírku.', 1920],
                ['button', 'text', 'Tlačidlo', 'Informácie pre organizátorov'],
                ['button_url', 'url', 'Odkaz tlačidla', ''],
            ],
        ],
        'podpora' => [
            'title' => 'Podpora a partneri',
            'icon' => 'heart',
            'layout' => 'section',
            'edge' => 'vlna',
            'fields' => [
                ['title', 'text', 'Nadpis', '', 'Prázdne = „Podporte nás“.'],
                ['text', 'textarea', 'Text', ''],
                ['thanks', 'text', 'Poďakovanie na konci textu', '', 'Prázdne = „Za každú vašu podporu ďakujeme.“ Pomlčka (-) = bez poďakovania.'],
                ['iban', 'text', 'IBAN', '', 'Prázdne = IBAN z nastavení.'],
                ['qr', 'toggle', 'QR kód na platbu (PAY by square)', true, 'Banková aplikácia po naskenovaní vyplní IBAN, príjemcu a správu, sumu zadá darca.'],
                ['qr_note', 'text', 'Správa pre prijímateľa v QR kóde', '', 'Prázdne = „Podpora FS Chemlon“.'],
                ['partners', 'lines', 'Partneri', '', 'Každý na nový riadok: názov | odkaz | popis'],
                ['festivals', 'lines', 'Festivaly', '', 'Každý na nový riadok: názov | popis'],
            ],
        ],
        'programy' => [
            'title' => 'Programy súboru',
            'description' => 'Kartičky programov z časti Programy súboru.',
            'icon' => 'format-audio',
            'layout' => 'auto',
            'edge' => 'rovno',
            'variants' => ['sekcia' => 'Samostatná časť s nadpisom', 'zoznam' => 'Len kartičky v texte stránky'],
            'fields' => [
                ['title', 'text', 'Nadpis', 'Naše *programy*'],
                ['text', 'textarea', 'Text pod nadpisom', ''],
                ['button', 'text', 'Tlačidlo', 'Informácie pre organizátorov'],
                ['button_url', 'url', 'Odkaz tlačidla', ''],
            ],
        ],
        'ludia' => [
            'title' => 'Ľudia (kartičky)',
            'description' => 'Kartičky s fotkou, menom a pozíciou. Po kliknutí sa rozbalí krátky životopis.',
            'icon' => 'id-alt',
            'layout' => 'wide',
            'people' => true,
            'fields' => [
                ['heading', 'text', 'Nadpis nad kartičkami', ''],
                ['arrange', 'select', 'Usporiadanie', 'rad', 'V rade je na širokej obrazovke najviac šesť osôb, ďalšie sa ukážu potiahnutím radu myšou (na mobile prstom). Mriežka ukáže všetkých naraz.', ['rad' => 'V rade s posúvaním', 'mriezka' => 'Mriežka']],
                ['shape', 'select', 'Tvar fotky', 'zaobleny', '', ['zaobleny' => 'Zaoblený obdĺžnik', 'obluk' => 'Oblúk', 'stvorec' => 'Štvorec', 'kruh' => 'Malý krúžok']],
                ['size', 'select', 'Veľkosť fotky', 'stredna', 'V rade určuje, koľko osôb sa zmestí na tablete a mobile (na počítači je ich v rade vždy šesť).', ['mala' => 'Malá', 'stredna' => 'Stredná', 'velka' => 'Veľká']],
                ['hover', 'toggle', 'Rozbaliť aj podržaním kurzora', false, 'Kartička sa rozbalí ťuknutím alebo kliknutím; s touto voľbou aj vtedy, keď na nej chvíľu podržíte kurzor.'],
                ['phone_under', 'toggle', 'Telefón hneď pod pozíciou', false, 'Inak je telefón až v rozbalenej kartičke.'],
            ],
        ],
        'dalej' => [
            'title' => 'Pokračujte ďalej (odkazy na stránky)',
            'description' => 'Kartičky s fotkou, ktoré vedú na ďalšie stránky webu, napríklad z O súbore na Históriu.',
            'icon' => 'excerpt-view',
            'layout' => 'wide',
            'fields' => [
                ['title', 'text', 'Nadpis', '', 'Prázdne = „Pokračujte ďalej“.'],
                ['links', 'lines', 'Stránky', '', 'Každá na nový riadok: odkaz | nadpis | krátky popis. Odkaz skopírujte z adresy stránky. Nadpis a popis sú nepovinné, fotka sa vezme z titulnej fotky stránky.'],
            ],
        ],
        'albumy' => [
            'title' => 'Albumy fotografií',
            'description' => 'Všetky albumy z časti Fotogaléria.',
            'icon' => 'images-alt2',
            'layout' => 'wide',
            'fields' => [],
        ],
        'pokladna' => ['title' => 'Pokladňa (predaj vstupeniek)', 'icon' => 'cart', 'layout' => 'wide', 'fields' => [], 'dynamic' => true],
        'objednavka' => ['title' => 'Objednávka a vstupenky', 'icon' => 'tickets-alt', 'layout' => 'wide', 'fields' => [], 'dynamic' => true],
        'ucet' => ['title' => 'Môj účet (objednávky zákazníka)', 'icon' => 'admin-users', 'layout' => 'wide', 'fields' => [], 'dynamic' => true],
        'reklamacia' => ['title' => 'Formulár reklamácie', 'icon' => 'email-alt', 'layout' => 'wide', 'fields' => [], 'dynamic' => true],
    ];
}

/** Block attributes from the field definitions. */
/** Value of a select field, or its default when the stored value is not one of the choices. */
function chemlon_choice(array $a, array $def, string $key): string
{
    foreach ($def['fields'] as $f) {
        if ($f[0] === $key && is_array($f[5] ?? null)) {
            $v = (string)($a[$key] ?? '');
            return array_key_exists($v, $f[5]) ? $v : (string)$f[3];
        }
    }
    return '';
}

function chemlon_block_attributes(array $def): array
{
    $attrs = [];
    foreach ($def['fields'] as $f) {
        [$key, $type, , $default] = $f + [null, null, null, ''];
        $attrs[$key] = match ($type) {
            'toggle' => ['type' => 'boolean', 'default' => (bool)$default],
            'image', 'number' => ['type' => 'number', 'default' => (int)$default],
            'images' => ['type' => 'array', 'default' => [], 'items' => ['type' => 'number']],
            default => ['type' => 'string', 'default' => (string)$default],
        };
    }
    if (!empty($def['variants'])) {
        $attrs['variant'] = ['type' => 'string', 'default' => (string)array_key_first($def['variants'])];
    }
    if (array_key_exists('edge', $def) && $def['edge'] !== null) {
        $attrs['edge'] = ['type' => 'string', 'default' => $def['edge']];
    }
    if (!empty($def['people'])) {
        $attrs['people'] = ['type' => 'array', 'default' => []];
    }
    return $attrs;
}

add_action('init', function (): void {
    wp_register_script('chemlon-blocks', CHEMLON_URL . 'assets/js/blocks.js', ['wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-server-side-render', 'wp-data', 'wp-core-data', 'wp-i18n'], CHEMLON_VERSION, true);
    $schema = [];
    foreach (chemlon_block_defs() as $id => $def) {
        $attrs = chemlon_block_attributes($def);
        register_block_type('chemlon/' . $id, [
            'api_version' => 3,
            'title' => $def['title'],
            'category' => 'chemlon',
            'icon' => $def['icon'],
            'description' => $def['description'] ?? '',
            'attributes' => $attrs,
            'supports' => ['html' => false, 'multiple' => empty($def['dynamic'])],
            'editor_script_handles' => ['chemlon-blocks'],
            'render_callback' => fn(array $a) => chemlon_render_block($id, $a),
        ]);
        $schema[$id] = [
            'title' => $def['title'],
            'description' => $def['description'] ?? '',
            'icon' => $def['icon'],
            'fields' => array_map(fn($f) => ['key' => $f[0], 'type' => $f[1], 'label' => $f[2], 'help' => $f[4] ?? '', 'min' => is_int($f[5] ?? null) ? $f[5] : 0, 'options' => is_array($f[5] ?? null) ? $f[5] : null], $def['fields']),
            'variants' => $def['variants'] ?? null,
            'edge' => array_key_exists('edge', $def) && $def['edge'] !== null,
            'dynamic' => !empty($def['dynamic']),
            'people' => !empty($def['people']),
            'attributes' => $attrs,
        ];
    }
    wp_add_inline_script('chemlon-blocks', 'window.chemlonBlocks = ' . wp_json_encode(['blocks' => $schema, 'edges' => chemlon_edges()]) . ';', 'before');
});

add_action('enqueue_block_editor_assets', function (): void {
    // Persons have Slovak and English texts: the block edits those of the page's language.
    $post = get_post();
    $lang = chemlon_has_polylang() ? (string)(($post ? pll_get_post_language($post->ID) : '') ?: sanitize_key($_GET['new_lang'] ?? '')) : '';
    wp_add_inline_script('chemlon-blocks', 'window.chemlonBlocks.lang = ' . wp_json_encode($lang === 'en' ? 'en' : 'sk') . ';', 'before');
    wp_enqueue_style('chemlon-blocks-editor', CHEMLON_URL . 'assets/css/blocks-editor.css', [], CHEMLON_VERSION);
});

add_action('wp_enqueue_scripts', function (): void {
    wp_register_script('chemlon-qrcode', CHEMLON_URL . 'assets/vendor/qrcode.js', [], '1.0', ['in_footer' => true]);
});

add_filter('block_categories_all', function (array $cats): array {
    array_unshift($cats, ['slug' => 'chemlon', 'title' => 'FS Chemlon', 'icon' => null]);
    return $cats;
});

/**
 * How a block sits on a page: 'section' = full width with its own background, 'wide' = in the page
 * column but outside the text, 'prose' = ordinary text. The theme uses this to lay out pages.
 */
function chemlon_block_layout(array $block): string
{
    $name = (string)($block['blockName'] ?? '');
    if (!str_starts_with($name, 'chemlon/')) {
        return 'prose';
    }
    $id = substr($name, 8);
    $def = chemlon_block_defs()[$id] ?? null;
    if (!$def) {
        return 'prose';
    }
    if ($def['layout'] === 'auto') {
        return ($block['attrs']['variant'] ?? 'sekcia') === 'zoznam' ? 'wide' : 'section';
    }
    return $def['layout'];
}

/** Renders a block from its view and adds the edge above sections. */
function chemlon_render_block(string $id, array $a): string
{
    $def = chemlon_block_defs()[$id];
    foreach (chemlon_block_attributes($def) as $k => $spec) {
        if (!array_key_exists($k, $a)) {
            $a[$k] = $spec['default'];
        }
    }
    $prev = chemlon_img_ctx(['place' => 'Blok „' . $def['title'] . '“ – zmeníte ho v editore tejto stránky', 'owner' => (int)(get_the_ID() ?: get_queried_object_id())]);
    $render = fn() => chemlon_view('blocks/' . $id, ['a' => $a, 'def' => $def]);
    // The editor's preview has no language of its own: it shows the block in the language of the edited page.
    $lang = '';
    if (chemlon_has_polylang() && wp_is_serving_rest_request() && ($pid = (int)get_the_ID())) {
        $lang = (string)pll_get_post_language($pid);
    }
    $html = $lang !== '' ? chemlon_with_lang($lang, $render) : $render();
    chemlon_img_ctx($prev);
    $edge = $a['edge'] ?? 'rovno';
    if ($html !== '' && isset(chemlon_edges()[$edge]) && $edge !== 'rovno') {
        $html = preg_replace('~(<section\b[^>]*>)~', '$1<div class="edge edge--' . $edge . '" aria-hidden="true"></div>', $html, 1);
        $html = preg_replace('~<section\b~', '<section data-edge="edge--' . $edge . '"', $html, 1);
    }
    return (string)$html;
}

/** Variant of a block, limited to the defined ones. */
function chemlon_variant(array $a, array $def): string
{
    $v = (string)($a['variant'] ?? '');
    return isset($def['variants'][$v]) ? $v : (string)array_key_first($def['variants'] ?? ['' => '']);
}

/** Paragraphs from a textarea (blank line = new paragraph). */
function chemlon_paragraphs(string $text): string
{
    return wpautop(esc_html(trim($text)));
}

/** Link written by the editor: absolute, or root-relative (/kontakt). */
function chemlon_link(string $url, string $fallback = ''): string
{
    $url = trim($url);
    if ($url === '') {
        return $fallback;
    }
    if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
        // A path may already start with the folder the site lives in (example.sk/web/…): do not add it twice.
        $base = rtrim((string)wp_parse_url((string)get_option('home'), PHP_URL_PATH), '/');
        if ($base !== '' && ($url === $base || str_starts_with($url, $base . '/'))) {
            $url = substr($url, strlen($base)) ?: '/';
        }
        return home_url($url);
    }
    return $url;
}
