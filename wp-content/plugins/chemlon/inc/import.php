<?php
/**
 * Import of the content of the previous fschemlon.sk app (texts in Slovak and English, photos, groups,
 * programmes, albums, people cards, concerts, settings). Reads import/content.json and import/media/.
 *
 * Run once on a fresh WordPress: Nástroje → Import FS Chemlon, or `wp chemlon import`.
 * It can be run again: what was already imported is skipped (marked with _chemlon_import).
 */

defined('ABSPATH') || exit;

const CHEMLON_IMPORT_DIR = CHEMLON_DIR . '/import';

class Chemlon_Import
{
    /** @var callable */
    private $log;
    private array $data = [];
    private array $media = [];       // old media id => attachment id
    private array $downloads = [];   // old address (/znacka/…zip) => file in the Media library
    private array $pages = [];       // old slug => ['sk' => post id, 'en' => post id]
    private array $albums = [];      // old slug => ['sk' => id, 'en' => id]
    private bool $pll = false;
    private array $persons = [];

    public function __construct(callable $log)
    {
        $this->log = $log;
    }

    private function log(string $msg): void
    {
        ($this->log)($msg);
    }

    public function run(string $dir = CHEMLON_IMPORT_DIR): bool
    {
        $file = $dir . '/content.json';
        if (!is_readable($file)) {
            $this->log('Chýba súbor ' . $file);
            return false;
        }
        $this->data = json_decode((string)file_get_contents($file), true) ?: [];
        if (empty($this->data['pages'])) {
            $this->log('Súbor content.json je prázdny alebo poškodený.');
            return false;
        }
        wp_raise_memory_limit('admin');
        @set_time_limit(600);
        if (!get_option('permalink_structure')) {
            update_option('permalink_structure', '/%postname%/');
        }
        $this->setup_languages();
        $this->import_settings();
        $this->import_media($dir . '/media');
        $this->import_downloads($dir . '/na-stiahnutie');
        $this->import_persons();
        $this->import_pages();
        $this->import_programmes();
        $this->import_albums();
        $this->import_concerts();
        $this->import_front_and_program();
        $this->rewrite_links();
        $this->import_menus();
        $this->import_theme_defaults();
        chemlon_add_next_pages();
        update_option('chemlon_hall_blocked', array_values(array_filter((array)($this->data['hall_unavailable'] ?? []), 'chemlon_is_seat_id')), false);
        update_option('users_can_register', 1);
        update_option('default_role', 'subscriber');
        flush_rewrite_rules();
        chemlon_audit('import', 'obsah z content.json');
        $this->log('Hotovo.');
        return true;
    }

    /* ---------- Languages (Polylang) ---------- */

    private function setup_languages(): void
    {
        if (!function_exists('PLL') || !PLL() || !isset(PLL()->model)) {
            $this->log('Polylang nie je aktívny: importujem len slovenskú verziu. Anglickú doplníte po zapnutí Polylangu opätovným importom.');
            return;
        }
        $model = PLL()->model;
        delete_transient('pll_activation_redirect'); // The languages are set up here, Polylang's wizard is not needed.
        $existing = array_map(fn($l) => $l->slug, $model->get_languages_list());
        foreach ([['sk_SK', 'Slovenčina', 'sk', 0], ['en_GB', 'English', 'en', 1]] as [$locale, $name, $slug, $order]) {
            if (in_array($slug, $existing, true)) {
                continue;
            }
            $args = ['name' => $name, 'slug' => $slug, 'locale' => $locale, 'rtl' => false, 'term_group' => $order, 'flag' => ''];
            $res = isset($model->languages) && method_exists($model->languages, 'add') ? $model->languages->add($args) : $model->add_language($args);
            $this->log(is_wp_error($res) ? 'Jazyk ' . $slug . ': ' . $res->get_error_message() : 'Pridaný jazyk ' . $name);
        }
        if (method_exists($model, 'clean_languages_cache')) {
            $model->clean_languages_cache();
        }
        // WordPress' own translations of both languages (forms, dates, messages of WordPress itself).
        require_once ABSPATH . 'wp-admin/includes/translation-install.php';
        foreach (['sk_SK', 'en_GB'] as $locale) {
            if (!in_array($locale, get_available_languages(), true) && wp_can_install_language_pack()) {
                $this->log(wp_download_language_pack($locale) ? 'Stiahnutý preklad WordPressu ' . $locale : 'Preklad WordPressu ' . $locale . ' sa nepodarilo stiahnuť (doinštalujte ho v Nastavenia → Všeobecné).');
            }
        }
        $this->pll = (bool)$model->get_language('en');
        if (isset(PLL()->options) && method_exists(PLL()->options, 'set')) {
            PLL()->options->set('default_lang', 'sk');
            PLL()->options->set('sync', ['_wp_page_template', 'menu_order', '_thumbnail_id']);
            // /en/ is the English home page (not /en/home/).
            PLL()->options->set('redirect_lang', true);
        }
    }

    private function lang(int $postId, string $lang): void
    {
        if ($this->pll) {
            pll_set_post_language($postId, $lang);
        }
    }

    private function link(int $sk, int $en): void
    {
        if ($this->pll && $sk && $en) {
            pll_save_post_translations(['sk' => $sk, 'en' => $en]);
        }
    }

    /* ---------- Settings ---------- */

    private function import_settings(): void
    {
        $s = $this->data['settings'] ?? [];
        $map = ['org_name', 'org_dic', 'org_register', 'org_register_en', 'iban', 'founded_year', 'contact_email', 'contact_phone', 'contact_address', 'facebook_url', 'instagram_url', 'youtube_url', 'footer_text', 'footer_text_en', 'venue_default', 'pay_limit_min', 'storno_days', 'storno_fee_type', 'storno_fee_value', 'max_per_order', 'rule_no_orphan', 'guest_checkout', 'anonymize_days', 'mail_from_name'];
        $out = [];
        foreach ($map as $k) {
            if (isset($s[$k]) && $s[$k] !== '') {
                $out[$k] = $s[$k];
            }
        }
        // "[doplňte IČO]" placeholders of the old app stay empty here; the site shows its own placeholder.
        foreach (['org_address', 'org_ico'] as $k) {
            if (isset($s[$k]) && !str_starts_with((string)$s[$k], '[')) {
                $out[$k] = $s[$k];
            }
        }
        $current = get_option('chemlon_settings', []);
        chemlon_update_options(array_merge($out, is_array($current) ? $current : []));
        update_option('blogname', $s['site_name'] ?? 'Folklórny súbor Chemlon');
        update_option('blogdescription', $s['tagline'] ?? '');
        update_option('timezone_string', 'Europe/Bratislava');
        update_option('date_format', 'j. n. Y');
        update_option('time_format', 'G:i');
        update_option('start_of_week', 1);
        // English site name and tagline (Polylang → Jazyky → Preklady reťazcov).
        if ($this->pll && class_exists('PLL_MO')) {
            $en = PLL()->model->get_language('en');
            $mo = new PLL_MO();
            $mo->import_from_db($en);
            foreach ([[$s['site_name'] ?? '', $s['site_name_en'] ?? ''], [$s['tagline'] ?? '', $s['tagline_en'] ?? '']] as [$from, $to]) {
                if ($from !== '' && $to !== '') {
                    $mo->add_entry($mo->make_entry($from, $to));
                }
            }
            $mo->export_to_db($en);
        }
        $this->log('Nastavenia: ' . count($out) . ' hodnôt.');
    }

    /* ---------- Photos ---------- */

    private function import_media(string $dir): void
    {
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $done = 0;
        foreach ($this->data['media'] ?? [] as $m) {
            $existing = get_posts(['post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_chemlon_import', 'meta_value' => 'media:' . $m['id'], 'lang' => '']);
            if ($existing) {
                $this->media[(int)$m['id']] = (int)$existing[0];
                continue;
            }
            $src = $dir . '/' . basename($m['file']);
            if (!is_readable($src)) {
                $this->log('Chýba fotka ' . $m['file']);
                continue;
            }
            $upload = wp_upload_bits(basename($m['file']), null, (string)file_get_contents($src));
            if (!empty($upload['error'])) {
                $this->log('Fotka ' . $m['file'] . ': ' . $upload['error']);
                continue;
            }
            $id = wp_insert_attachment([
                'post_mime_type' => wp_check_filetype($upload['file'])['type'] ?: 'image/jpeg',
                'post_title' => mb_substr($m['alt'] ?: pathinfo($m['file'], PATHINFO_FILENAME), 0, 120),
                'post_status' => 'inherit',
            ], $upload['file']);
            if (is_wp_error($id) || !$id) {
                continue;
            }
            wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $upload['file']));
            update_post_meta($id, '_wp_attachment_image_alt', $m['alt']);
            update_post_meta($id, '_chemlon_alt_en', $m['alt_en'] ?? '');
            update_post_meta($id, '_chemlon_import', 'media:' . $m['id']);
            $this->media[(int)$m['id']] = (int)$id;
            $done++;
        }
        $this->log('Fotky: ' . $done . ' nových, spolu ' . count($this->media) . '.');
    }

    /** Packs for organisers and the press (logos, photos) → Media library, so the links on the pages work. */
    private function import_downloads(string $dir): void
    {
        foreach (glob($dir . '/*.zip') ?: [] as $src) {
            $name = basename($src);
            $existing = get_posts(['post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_chemlon_import', 'meta_value' => 'file:' . $name, 'lang' => '']);
            $id = $existing ? (int)$existing[0] : 0;
            if ($id) {
                chemlon_refresh_download($id, $src);
            }
            if (!$id) {
                $upload = wp_upload_bits($name, null, (string)file_get_contents($src));
                if (!empty($upload['error'])) {
                    $this->log('Súbor ' . $name . ': ' . $upload['error']);
                    continue;
                }
                $id = wp_insert_attachment(['post_mime_type' => 'application/zip', 'post_title' => pathinfo($name, PATHINFO_FILENAME), 'post_status' => 'inherit'], $upload['file']);
                if (is_wp_error($id) || !$id) {
                    continue;
                }
                update_post_meta($id, '_chemlon_import', 'file:' . $name);
            }
            $this->downloads['/znacka/' . $name] = wp_make_link_relative((string)wp_get_attachment_url($id));
        }
    }

    private function m(?int $old): int
    {
        return $old ? ($this->media[$old] ?? 0) : 0;
    }

    /* ---------- Posts ---------- */

    /** Creates a post unless it was imported before; returns its ID. */
    private function post(string $key, array $args, string $lang): int
    {
        $found = get_posts(['post_type' => $args['post_type'], 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_chemlon_import', 'meta_value' => $key, 'lang' => '']);
        if ($found) {
            return (int)$found[0];
        }
        $meta = $args['meta'] ?? [];
        unset($args['meta']);
        $id = wp_insert_post(wp_slash($args + ['post_status' => 'publish', 'comment_status' => 'closed', 'ping_status' => 'closed']), true);
        if (is_wp_error($id)) {
            $this->log($key . ': ' . $id->get_error_message());
            return 0;
        }
        update_post_meta($id, '_chemlon_import', $key);
        foreach ($meta as $k => $v) {
            update_post_meta($id, $k, $v);
        }
        $this->lang($id, $lang);
        return (int)$id;
    }

    private function block(string $name, array $attrs = []): string
    {
        return '<!-- wp:' . $name . ($attrs ? ' ' . serialize_block_attributes($attrs) : '') . ' /-->';
    }

    private function gallery(array $ids): string
    {
        $ids = array_values(array_filter(array_map([$this, 'm'], $ids)));
        if (!$ids) {
            return '';
        }
        $inner = '';
        foreach ($ids as $id) {
            $url = (string)wp_get_attachment_image_url($id, 'large');
            $full = (string)wp_get_attachment_image_url($id, 'full');
            $alt = (string)get_post_meta($id, '_wp_attachment_image_alt', true);
            $inner .= "\n<!-- wp:image {\"id\":$id,\"sizeSlug\":\"large\",\"linkDestination\":\"media\"} -->\n<figure class=\"wp-block-image size-large\"><a href=\"" . esc_url($full) . '"><img src="' . esc_url($url) . '" alt="' . esc_attr($alt) . "\" class=\"wp-image-$id\"/></a></figure>\n<!-- /wp:image -->";
        }
        return "<!-- wp:gallery {\"linkTo\":\"media\",\"sizeSlug\":\"large\"} -->\n<figure class=\"wp-block-gallery has-nested-images columns-default is-cropped\">$inner\n</figure>\n<!-- /wp:gallery -->";
    }

    /** Persons with the data shown the same everywhere; existing ones are not rewritten. */
    private function import_persons(): void
    {
        $new = 0;
        foreach ((array)($this->data['persons'] ?? []) as $p) {
            $id = chemlon_find_person($p['name']);
            if (!$id) {
                $id = chemlon_create_person(['photo' => $this->m($p['photo'] ?? null)] + $p);
                $new++;
            }
            $this->persons[chemlon_person_key($p['name'])] = $id;
        }
        $this->log('Osoby: ' . count($this->persons) . ' (nové ' . $new . ').');
    }

    /** People of a page in one language: who, and the position there. */
    private function people(array $people, string $heading, string $lang): string
    {
        $rows = [];
        foreach ($people as $p) {
            $pick = fn(string $k) => $lang === 'en' && trim((string)($p[$k . '_en'] ?? '')) !== '' ? $p[$k . '_en'] : (string)($p[$k] ?? '');
            $id = $this->persons[chemlon_person_key($p['name'])] ?? 0;
            if ($id) {
                $rows[] = ['id' => $id, 'role' => $pick('role')];
            }
        }
        $phones = (bool)array_filter($people, fn($p) => !empty($p['phone_here']));
        return $this->block('chemlon/ludia', ['heading' => $heading, 'people' => $rows] + ($phones ? ['phone_under' => true] : []));
    }

    /** Page text with people and programme cards where the old text had [[ludia]] / [[programy]]. */
    private function content(array $p, string $lang): string
    {
        $text = $lang === 'en' && $p['content_en'] !== '' ? $p['content_en'] : $p['content'];
        $people = $p['people'] ? $this->people($p['people'], $lang === 'en' && $p['people_title_en'] !== '' ? $p['people_title_en'] : $p['people_title'], $lang) : '';
        $programmes = $this->block('chemlon/programy', ['variant' => 'zoznam']);
        $has = str_contains($text, '@@ludia@@');
        $text = str_replace(['@@ludia@@', '@@programy@@'], [$people, $programmes], $text);
        if (!$has && $people !== '') {
            $text .= "\n\n" . $people;
        }
        if ($p['gallery']) {
            $text .= "\n\n" . $this->gallery($p['gallery']);
        }
        return $text;
    }

    private function en_slug(array $p): string
    {
        $map = ['o-subore' => 'about-us', 'historia' => 'history', 'galeria' => 'gallery', 'kontakt' => 'contact', 'pre-organizatorov' => 'for-organisers',
            'obchodne-podmienky' => 'terms-and-conditions', 'ochrana-osobnych-udajov' => 'privacy-policy', 'cookies' => 'cookies-en', 'reklamacny-poriadok' => 'complaints-procedure',
            'tanecna-zlozka' => 'dance-company', 'hacure' => 'hacure-male-singers', 'bosorocky' => 'bosorocky-female-singers', 'ludova-hudba-sokolej' => 'sokolej-folk-band', 'dfs-chemlonacik' => 'chemlonacik-children'];
        return $map[$p['slug']] ?? sanitize_title(($p['title_en'] ?: $p['title']) . '-en');
    }

    private function import_pages(): void
    {
        $n = 0;
        foreach ($this->data['pages'] as $p) {
            if ($p['kind'] === 'programme' || !$p['published']) {
                continue;
            }
            $args = fn(string $lang) => [
                'post_type' => 'page',
                'post_title' => $lang === 'en' && $p['title_en'] !== '' ? $p['title_en'] : $p['title'],
                'post_name' => $lang === 'en' ? $this->en_slug($p) : $p['slug'],
                'post_excerpt' => $lang === 'en' && $p['lead_en'] !== '' ? $p['lead_en'] : $p['lead'],
                'post_content' => $this->content($p, $lang),
                'menu_order' => (int)$p['sort'],
                'page_template' => $p['kind'] === 'group' ? 'template-zlozka.php' : '',
                'meta' => array_filter(['_thumbnail_id' => $this->m($p['image'])]),
            ];
            $sk = $this->post('page:' . $p['slug'], $args('sk'), 'sk');
            $en = $this->pll ? $this->post('page:' . $p['slug'] . ':en', $args('en'), 'en') : 0;
            $this->link($sk, $en);
            $this->pages[$p['slug']] = ['sk' => $sk, 'en' => $en];
            $n++;
        }
        // Albums on the gallery page
        foreach (['galeria'] as $slug) {
            foreach (['sk', 'en'] as $l) {
                $id = $this->pages[$slug][$l] ?? 0;
                if ($id && !str_contains((string)get_post_field('post_content', $id), 'chemlon/albumy')) {
                    wp_update_post(['ID' => $id, 'post_content' => get_post_field('post_content', $id) . "\n\n" . $this->block('chemlon/albumy')]);
                }
            }
        }
        // Pages with the functions of the sale
        $functional = [
            'pokladna' => ['Pokladňa', 'Checkout', 'checkout', 'chemlon/pokladna'],
            'objednavka' => ['Objednávka', 'Your order', 'order', 'chemlon/objednavka'],
            'ucet' => ['Môj účet', 'My account', 'my-account', 'chemlon/ucet'],
            'reklamacia' => ['Reklamácia', 'Complaint', 'complaint', 'chemlon/reklamacia'],
        ];
        $leads = [
            'reklamacia' => ['Napíšte nám, čo sa stalo. Prijatie potvrdíme e-mailom a reklamáciu vybavíme najneskôr do 30 dní.', 'Tell us what happened. We will confirm receipt by e-mail and settle the complaint within 30 days at the latest.'],
        ];
        foreach ($functional as $key => [$sk, $en, $enSlug, $block]) {
            $skId = $this->post('page:' . $key, ['post_type' => 'page', 'post_title' => $sk, 'post_name' => $key, 'post_excerpt' => $leads[$key][0] ?? '', 'post_content' => $this->block($block)], 'sk');
            $enId = $this->pll ? $this->post('page:' . $key . ':en', ['post_type' => 'page', 'post_title' => $en, 'post_name' => $enSlug, 'post_excerpt' => $leads[$key][1] ?? '', 'post_content' => $this->block($block)], 'en') : 0;
            $this->link($skId, $enId);
            $this->pages[$key] = ['sk' => $skId, 'en' => $enId];
        }
        $opt = get_option('chemlon_pages', []);
        foreach (['pokladna' => 'pokladna', 'objednavka' => 'objednavka', 'ucet' => 'ucet', 'reklamacia' => 'reklamacia', 'podmienky' => 'obchodne-podmienky', 'gdpr' => 'ochrana-osobnych-udajov', 'kontakt' => 'kontakt', 'o-subore' => 'o-subore', 'galeria' => 'galeria', 'pre-organizatorov' => 'pre-organizatorov', 'cookies' => 'cookies', 'reklamacny-poriadok' => 'reklamacny-poriadok', 'historia' => 'historia'] as $k => $slug) {
            if (!empty($this->pages[$slug]['sk'])) {
                $opt[$k] = $this->pages[$slug]['sk'];
            }
        }
        update_option('chemlon_pages', $opt);
        if (!empty($this->pages['ochrana-osobnych-udajov']['sk'])) {
            update_option('wp_page_for_privacy_policy', $this->pages['ochrana-osobnych-udajov']['sk']);
        }
        $this->log('Stránky: ' . $n . ' (+ pokladňa, objednávka, účet, reklamácia).');
    }

    private function import_programmes(): void
    {
        foreach ($this->data['pages'] as $p) {
            if ($p['kind'] !== 'programme' || !$p['published']) {
                continue;
            }
            $slug = preg_replace('/^program-/', '', $p['slug']);
            $args = fn(string $lang) => [
                'post_type' => 'chemlon_program',
                'post_title' => $lang === 'en' && $p['title_en'] !== '' ? $p['title_en'] : $p['title'],
                'post_name' => $lang === 'en' ? sanitize_title(($p['title_en'] ?: $p['title']) . '-programme') : $slug,
                'post_excerpt' => $lang === 'en' && $p['lead_en'] !== '' ? $p['lead_en'] : $p['lead'],
                'post_content' => $this->content($p, $lang),
                'menu_order' => (int)$p['sort'],
                'meta' => array_filter(['_thumbnail_id' => $this->m($p['image'])]),
            ];
            $sk = $this->post('programme:' . $p['slug'], $args('sk'), 'sk');
            $en = $this->pll ? $this->post('programme:' . $p['slug'] . ':en', $args('en'), 'en') : 0;
            $this->link($sk, $en);
            $this->pages[$p['slug']] = ['sk' => $sk, 'en' => $en];
        }
        $this->log('Programy súboru: hotovo.');
    }

    private function import_albums(): void
    {
        foreach ($this->data['albums'] as $a) {
            if (!$a['published']) {
                continue;
            }
            $desc = fn(string $t) => trim($t) !== '' ? "<!-- wp:paragraph -->\n<p>" . esc_html($t) . "</p>\n<!-- /wp:paragraph -->\n\n" : '';
            $sk = $this->post('album:' . $a['slug'], [
                'post_type' => 'chemlon_album', 'post_title' => $a['title'], 'post_name' => $a['slug'], 'menu_order' => (int)$a['sort'],
                'post_content' => $desc($a['description']) . $this->gallery($a['media']),
                'meta' => array_filter(['_thumbnail_id' => $this->m($a['cover']), '_chemlon_event_date' => (string)$a['event_date']]),
            ], 'sk');
            $en = $this->pll ? $this->post('album:' . $a['slug'] . ':en', [
                'post_type' => 'chemlon_album', 'post_title' => $a['title_en'] ?: $a['title'], 'post_name' => sanitize_title(($a['title_en'] ?: $a['title']) . '-en'), 'menu_order' => (int)$a['sort'],
                'post_content' => $desc($a['description_en'] ?: $a['description']),
                'meta' => array_filter(['_thumbnail_id' => $this->m($a['cover'])]),
            ], 'en') : 0;
            $this->link($sk, $en);
            $this->albums[$a['slug']] = ['sk' => $sk, 'en' => $en];
        }
        $this->log('Albumy: ' . count($this->albums) . '.');
    }

    private function import_concerts(): void
    {
        global $wpdb;
        foreach ($this->data['concerts'] as $c) {
            $args = fn(string $lang) => [
                'post_type' => 'chemlon_koncert',
                'post_title' => $lang === 'en' && ($c['title_en'] ?? '') !== '' ? $c['title_en'] : $c['title'],
                'post_name' => $lang === 'en' ? sanitize_title(($c['title_en'] ?: $c['title']) . '-' . substr($c['starts_at'], 0, 10) . '-en') : $c['slug'],
                'post_status' => $c['status'] === 'draft' ? 'draft' : 'publish',
                'post_content' => $lang === 'en' && $c['description_blocks_en'] !== '' ? $c['description_blocks_en'] : $c['description_blocks'],
                'meta' => [
                    '_chemlon_starts_at' => $c['starts_at'],
                    '_chemlon_venue' => $lang === 'en' && ($c['venue_en'] ?? '') !== '' ? $c['venue_en'] : $c['venue'],
                    '_chemlon_performers' => $lang === 'en' && ($c['performers_en'] ?? '') !== '' ? $c['performers_en'] : $c['performers'],
                    '_chemlon_mode' => $c['mode'],
                    '_chemlon_info_url' => $c['info_url'],
                    '_chemlon_cancelled' => $c['status'] === 'cancelled' ? 1 : 0,
                ] + ($lang === 'sk' ? [
                    '_chemlon_sale_from' => (string)$c['sale_from'], '_chemlon_sale_until' => (string)$c['sale_until'],
                    '_chemlon_rule_pay_limit' => (int)$c['pay_limit_min'], '_chemlon_rule_max' => (int)$c['max_per_order'],
                    '_chemlon_rule_storno_days' => $c['storno_days'] === null ? '' : (string)$c['storno_days'],
                    '_chemlon_rule_fee_type' => (string)$c['storno_fee_type'], '_chemlon_rule_fee_value' => (int)$c['storno_fee_value'],
                    '_chemlon_vat_rate' => (int)$c['vat_rate'],
                ] : []) + array_filter(['_thumbnail_id' => $this->m($c['image_id'] ? (int)$c['image_id'] : null)]),
            ];
            $existing = get_posts(['post_type' => 'chemlon_koncert', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_chemlon_import', 'meta_value' => 'concert:' . $c['slug'], 'lang' => '']);
            $sk = $this->post('concert:' . $c['slug'], $args('sk'), 'sk');
            $en = $this->pll ? $this->post('concert:' . $c['slug'] . ':en', $args('en'), 'en') : 0;
            $this->link($sk, $en);
            if (!$existing && $sk) {
                foreach ($c['types'] as $t) {
                    $wpdb->insert(chemlon_table('ticket_types'), ['concert_id' => $sk, 'name' => $t['name'], 'name_en' => $t['name_en'] ?? '', 'price_cents' => (int)$t['price_cents'], 'note' => $t['note'], 'note_en' => $t['note_en'] ?? '', 'sort' => (int)$t['sort'], 'active' => (int)$t['active']]);
                }
            }
        }
        $this->log('Vystúpenia: ' . count($this->data['concerts']) . '.');
    }

    /* ---------- Home page and the Program page ---------- */

    private function url(string $slug, string $lang): string
    {
        $id = $this->pages[$slug][$lang] ?? $this->pages[$slug]['sk'] ?? 0;
        return $id ? wp_make_link_relative((string)get_permalink($id)) : '';
    }

    private function import_front_and_program(): void
    {
        $s = $this->data['settings'];
        $edge = fn(?string $e) => ['oblúk' => 'obluk', 'šikmo' => 'sikmo', 'čipka' => 'cipka', 'vlna' => 'vlna', 'rovno' => 'rovno'][$e ?? 'rovno'] ?? 'rovno';
        $ids = fn(string $csv) => array_values(array_filter(array_map(fn($x) => $this->m((int)$x), explode(',', $csv))));
        // Photos from the albums (not portraits or posters) for the strip and the background of "Kde sme hrali".
        $albumPhotos = array_values(array_filter($this->data['media'], fn($m) => !empty($m['album']) && !str_starts_with($m['file'], 'plagat')));
        $strip = array_values(array_filter(array_map(fn($m) => $this->m((int)$m['id']), array_slice(array_reverse($albumPhotos), 0, 10))));
        $sections = function (string $lang) use ($s, $edge, $ids, $strip): string {
            $t = fn(string $k) => $lang === 'en' && trim((string)($s[$k . '_en'] ?? '')) !== '' ? (string)$s[$k . '_en'] : (string)($s[$k] ?? '');
            $en = $lang === 'en';
            $out = [];
            foreach ($this->data['home_layout'] as $sec) {
                if (empty($sec['on'])) {
                    continue;
                }
                $e = $edge($sec['e'] ?? null);
                $v = (string)($sec['v'] ?? '');
                $out[] = match ($sec['id']) {
                    'hero' => $this->block('chemlon/uvod', ['variant' => $v ?: 'slideshow', 'logo' => false, 'title' => $t('hero_title'), 'text' => $t('hero_text'), 'images' => $ids((string)$s['hero_slides']), 'button' => $en ? 'Programme and tickets' : 'Program a vstupenky', 'button2' => $en ? 'Meet the ensemble' : 'Spoznajte súbor']),
                    'program' => $this->block('chemlon/vystupenia', ['variant' => 'rad', 'edge' => $e, 'title' => $t('program_title')]),
                    'about' => $this->block('chemlon/o-subore', ['variant' => $v ?: 'stats', 'edge' => $e, 'title' => $t('about_title'), 'lead' => $t('about_lead'), 'text' => $t('about_text'), 'image' => $this->m((int)$s['about_image']), 'image2' => $this->m((int)$s['about_image2']), 'stats' => $t('stats'), 'button' => $en ? 'More about the ensemble' : 'Celý profil súboru', 'button2' => $en ? 'History since 1971' : 'História od roku 1971', 'button2_url' => $this->url('historia', $lang)]),
                    'groups' => $this->block('chemlon/zlozky', ['variant' => $v ?: 'mozaika', 'edge' => $e, 'title' => $t('groups_title'), 'text' => $t('groups_text')]),
                    'kids' => $this->block('chemlon/deti', ['edge' => $e, 'title' => $t('kids_title'), 'text' => $t('kids_text'), 'steps' => $t('kids_steps'), 'image' => $this->m((int)$s['kids_image']), 'kids_url' => (string)$s['kids_url'], 'news_url' => (string)$s['kids_news_url'], 'album_url' => (string)$s['kids_album_url'], 'page_url' => $this->url('dfs-chemlonacik', $lang)]),
                    'world' => $this->block('chemlon/svet', ['edge' => $e, 'title' => $t('world_title'), 'text' => $t('world_text'), 'countries' => $t('countries'), 'awards' => $t('awards'), 'image' => $strip[1] ?? 0, 'history_url' => $this->url('historia', $lang)]),
                    'gallery' => $this->block('chemlon/galeria', ['variant' => $v ?: 'albumy', 'edge' => $e, 'title' => $t('gallery_title'), 'images' => array_slice($strip, 0, 8)]),
                    'anniversary' => $this->block('chemlon/vyrocie', ['edge' => $e, 'title' => $t('anniv_title'), 'text' => $t('anniv_text'), 'image' => $this->m((int)$s['anniv_image']), 'link' => !empty($this->albums['vyrocny-koncert-55'][$lang]) ? wp_make_link_relative((string)get_permalink($this->albums['vyrocny-koncert-55'][$lang])) : '', 'link_label' => $t('anniv_link_label')]),
                    'invite' => $this->block('chemlon/pozvite', ['edge' => $e, 'title' => $t('invite_title'), 'text' => $t('invite_text'), 'person' => $t('invite_person'), 'image' => $this->m((int)$s['invite_image']), 'button' => $en ? 'Information for organisers' : 'Informácie pre organizátorov', 'button_url' => $this->url('pre-organizatorov', $lang)]),
                    'support' => $this->block('chemlon/podpora', ['edge' => $e, 'title' => $t('support_title'), 'text' => $t('support_text'), 'partners' => $t('partners'), 'festivals' => $t('festivals')]),
                    default => '',
                };
            }
            return implode("\n\n", array_filter($out));
        };
        $sk = $this->post('page:uvod', ['post_type' => 'page', 'post_title' => 'Úvod', 'post_name' => 'uvod', 'post_content' => $sections('sk')], 'sk');
        $en = $this->pll ? $this->post('page:uvod:en', ['post_type' => 'page', 'post_title' => 'Home', 'post_name' => 'home', 'post_content' => $sections('en')], 'en') : 0;
        $this->link($sk, $en);
        if ($sk) {
            update_option('show_on_front', 'page');
            update_option('page_on_front', $sk);
            if ($this->pll && method_exists(PLL()->model, 'clean_languages_cache')) {
                PLL()->model->clean_languages_cache(); // The languages remember their home page.
            }
        }

        $program = function (string $lang): string {
            $en = $lang === 'en';
            return $this->block('chemlon/vystupenia', ['variant' => 'mriezka', 'edge' => 'rovno', 'past' => true,
                'title' => $en ? 'Programme *and tickets*' : 'Program *a vstupenky*',
                'text' => $en ? 'Buy tickets for our concerts in the MsKS Humenné theatre hall here and choose your seats. For other performances you will find information about the event.' : 'Vstupenky na naše koncerty v divadelnej sále MsKS Humenné kúpite tu, aj s výberom miesta. Pri ostatných vystúpeniach nájdete informácie o podujatí.'])
                . "\n\n" . $this->block('chemlon/programy', ['variant' => 'sekcia', 'edge' => 'vlna',
                    'title' => $en ? 'Our *programmes*' : 'Naše *programy*',
                    'text' => $en ? 'Full-evening programmes and a short wedding performance. We adapt them to your stage and the time you have.' : 'Celovečerné programy aj krátke vystúpenie na svadbu. Prispôsobíme ich priestoru aj času, ktorý máte.',
                    'button' => $en ? 'Information for organisers' : 'Informácie pre organizátorov',
                    'button_url' => $this->url('pre-organizatorov', $lang)]);
        };
        $psk = $this->post('page:program', ['post_type' => 'page', 'post_title' => 'Program', 'post_name' => 'program', 'post_content' => $program('sk'), 'meta' => ['_wp_page_template' => 'template-sekcie.php']], 'sk');
        $pen = $this->pll ? $this->post('page:program:en', ['post_type' => 'page', 'post_title' => 'Programme', 'post_name' => 'programme', 'post_content' => $program('en'), 'meta' => ['_wp_page_template' => 'template-sekcie.php']], 'en') : 0;
        $this->link($psk, $pen);
        $this->pages['program'] = ['sk' => $psk, 'en' => $pen];
        $opt = get_option('chemlon_pages', []);
        $opt['program'] = $psk;
        update_option('chemlon_pages', $opt);
        $this->log('Úvodná stránka a Program: hotovo.');
    }

    /** Links of the old app (/kontakt, /galeria/album …) → addresses of the new pages in each language. */
    private function rewrite_links(): void
    {
        $all = [];
        foreach ($this->pages as $slug => $ids) {
            foreach ($ids as $lang => $id) {
                if ($id) {
                    $all[$lang]['/' . $slug] = wp_make_link_relative((string)get_permalink($id));
                }
            }
        }
        foreach ($this->albums as $slug => $ids) {
            foreach ($ids as $lang => $id) {
                if ($id) {
                    $all[$lang]['/galeria/' . $slug] = wp_make_link_relative((string)get_permalink($id));
                }
            }
        }
        foreach (['/prihlasenie' => 'ucet', '/ucet' => 'ucet', '/registracia' => 'ucet'] as $old => $key) {
            foreach (['sk', 'en'] as $lang) {
                if (!empty($this->pages[$key][$lang])) {
                    $all[$lang][$old] = wp_make_link_relative((string)get_permalink($this->pages[$key][$lang]));
                }
            }
        }
        $posts = get_posts(['post_type' => ['page', 'chemlon_program', 'chemlon_album', 'chemlon_koncert'], 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => '_chemlon_import', 'lang' => '']);
        foreach ($posts as $post) {
            $lang = str_ends_with((string)get_post_meta($post->ID, '_chemlon_import', true), ':en') ? 'en' : 'sk';
            $map = $all[$lang] ?? [];
            $map += $this->downloads;
            // The first export wrote some links as "tools/kontakt"; both forms lead to the same page.
            $new = preg_replace_callback('~href="(?:tools)?(/[a-z0-9/_.-]*)"~', function ($m) use ($map) {
                $path = rtrim($m[1], '/');
                return isset($map[$path]) ? 'href="' . esc_attr($map[$path]) . '"' : $m[0];
            }, $post->post_content);
            if ($new !== $post->post_content) {
                wp_update_post(['ID' => $post->ID, 'post_content' => wp_slash($new)]);
            }
        }
    }

    /** Look of the site as the ensemble chose it; only settings that were never saved are set. */
    private function import_theme_defaults(): void
    {
        $saved = get_theme_mods() ?: [];
        foreach (['chemlon_vzor' => 'kriziky', 'chemlon_footer_edge' => 'rovno', 'chemlon_nav_tickets' => false, 'chemlon_nav_account' => true, 'chemlon_footer_groups' => false] as $mod => $value) {
            if (!array_key_exists($mod, $saved)) {
                set_theme_mod($mod, $value);
            }
        }
    }

    /* ---------- Menus ---------- */

    private function import_menus(): void
    {
        $theme = get_stylesheet();
        $defs = [
            // The footer shows Kontakt and Pre organizátorov in the Kontakt column (17 Dec 2026).
            'primary' => ['Hlavné menu', 'Main menu', ['o-subore', 'program', '#zlozky', 'galeria', 'kontakt']],
            'footer' => ['Pätička – web', 'Footer – website', ['kontakt', 'pre-organizatorov']],
            'legal' => ['Pätička – vstupenky a dokumenty', 'Footer – tickets and documents', ['ucet', 'reklamacia', 'obchodne-podmienky', 'ochrana-osobnych-udajov', 'cookies', 'reklamacny-poriadok']],
        ];
        $locations = get_theme_mod('nav_menu_locations', []);
        $pllMenus = [];
        foreach ($defs as $loc => [$skName, $enName, $items]) {
            foreach ($this->pll ? ['sk', 'en'] : ['sk'] as $lang) {
                $name = $lang === 'en' ? $enName : $skName;
                $menu = wp_get_nav_menu_object($name);
                $menuId = $menu ? (int)$menu->term_id : (int)wp_create_nav_menu($name);
                if (!$menu) {
                    foreach ($items as $i => $slug) {
                        if ($slug === '#zlozky') {
                            $home = $this->pll && function_exists('pll_home_url') ? pll_home_url($lang) : home_url('/');
                            wp_update_nav_menu_item($menuId, 0, ['menu-item-title' => $lang === 'en' ? 'Groups' : 'Zložky', 'menu-item-url' => wp_make_link_relative($home) . '#zlozky', 'menu-item-type' => 'custom', 'menu-item-status' => 'publish', 'menu-item-position' => $i + 1]);
                            continue;
                        }
                        $pid = $this->pages[$slug][$lang] ?? 0;
                        if ($pid) {
                            wp_update_nav_menu_item($menuId, 0, ['menu-item-object-id' => $pid, 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish', 'menu-item-position' => $i + 1]);
                        }
                    }
                }
                if ($lang === 'sk') {
                    $locations[$loc] = $menuId;
                }
                $pllMenus[$loc][$lang] = $menuId;
            }
        }
        set_theme_mod('nav_menu_locations', $locations);
        if ($this->pll && isset(PLL()->options) && method_exists(PLL()->options, 'set')) {
            $all = PLL()->options->get('nav_menus') ?: [];
            $all[$theme] = $pllMenus;
            PLL()->options->set('nav_menus', $all);
        }
        $this->log('Menu: hlavné, pätička – pri kontakte, pätička – dokumenty, bočný panel.');
    }
}

/** Runs the import and returns the log lines. */
function chemlon_run_import(): array
{
    $lines = [];
    $import = new Chemlon_Import(function (string $m) use (&$lines): void {
        $lines[] = $m;
    });
    $import->run();
    return $lines;
}
