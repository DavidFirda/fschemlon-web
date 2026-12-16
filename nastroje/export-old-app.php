<?php
/*
 * Exports the content of the standalone FS Chemlon app (version 5) into content.json for the WordPress importer.
 * Texts are converted from the app's Markdown to WordPress block markup. Run from the CLI:
 *   php export-old-app.php /path/to/old/app /path/to/output-dir
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit(1);
}
[$_, $appDir, $outDir] = $argv + [null, null, null];
if (!$appDir || !$outDir) {
    fwrite(STDERR, "usage: php export-old-app.php APP_DIR OUT_DIR\n");
    exit(1);
}
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_METHOD'] = 'GET';
ob_start();
require $appDir . '/bootstrap.php';
ob_end_clean();

@mkdir($outDir . '/media', 0755, true);

/** Markdown → block markup. Placeholders [[token]] become [chemlon_udaj] shortcodes; [[ludia]] / [[programy]] become markers. */
function to_blocks(string $md): string
{
    $md = str_replace(["\r\n", "\r"], "\n", $md);
    $md = preg_replace('/^\s*\[\[(ludia|programy)\]\]\s*$/mu', '@@$1@@', $md);
    $md = preg_replace('/\[\[([a-z_]+)\]\]/', '@@T:$1@@', $md);
    // The app's md() fills tokens; ours are already replaced by markers, which md() leaves alone.
    $html = md($md);
    $html = preg_replace('/@@T:([a-z_]+)@@/', '[chemlon_udaj kluc="$1"]', $html);
    $out = [];
    // md() writes one block element per line (lists span several lines).
    if (!preg_match_all('~<(p|h[2-4]|ul|ol|blockquote|figure)\b[^>]*>.*?</\1>|<hr>~s', $html, $m)) {
        return '';
    }
    foreach ($m[0] as $el) {
        if (preg_match('~^<p>@@(ludia|programy)@@</p>$~', $el, $mm)) {
            $out[] = '@@' . $mm[1] . '@@';
            continue;
        }
        if (str_starts_with($el, '<p')) {
            $out[] = "<!-- wp:paragraph -->\n$el\n<!-- /wp:paragraph -->";
        } elseif (preg_match('~^<h([2-4])~', $el, $h)) {
            $lvl = (int)$h[1];
            $el = preg_replace('~^<h' . $lvl . '>~', '<h' . $lvl . ' class="wp-block-heading">', $el);
            $out[] = '<!-- wp:heading' . ($lvl !== 2 ? ' {"level":' . $lvl . '}' : '') . " -->\n$el\n<!-- /wp:heading -->";
        } elseif (preg_match('~^<(ul|ol)>~', $el, $l)) {
            $items = [];
            preg_match_all('~<li>(.*?)</li>~s', $el, $li);
            foreach ($li[1] as $it) {
                $items[] = "<!-- wp:list-item -->\n<li>$it</li>\n<!-- /wp:list-item -->";
            }
            $tag = $l[1];
            $out[] = '<!-- wp:list' . ($tag === 'ol' ? ' {"ordered":true}' : '') . " -->\n<$tag class=\"wp-block-list\">" . implode("\n", $items) . "</$tag>\n<!-- /wp:list -->";
        } elseif (str_starts_with($el, '<blockquote')) {
            $inner = preg_replace('~^<blockquote>|</blockquote>$~', '', $el);
            $out[] = "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\"><!-- wp:paragraph -->\n$inner\n<!-- /wp:paragraph --></blockquote>\n<!-- /wp:quote -->";
        } elseif ($el === '<hr>') {
            $out[] = "<!-- wp:separator -->\n<hr class=\"wp-block-separator has-alpha-channel-opacity\"/>\n<!-- /wp:separator -->";
        } else {
            $out[] = "<!-- wp:html -->\n$el\n<!-- /wp:html -->";
        }
    }
    // Links the app wrote root-relative stay root-relative; the importer rewrites known slugs.
    return implode("\n\n", $out);
}

$settings = settings_all();
$media = [];
foreach (q('SELECT * FROM media ORDER BY id')->fetchAll() as $m) {
    $src = PUBLIC_DIR . '/' . $m['path'];
    if (!is_file($src)) {
        continue;
    }
    $name = basename($m['path']);
    copy($src, $outDir . '/media/' . $name);
    $media[] = ['id' => (int)$m['id'], 'file' => $name, 'alt' => $m['alt'], 'alt_en' => $m['alt_en'] ?? '', 'album' => $m['album_id'] ? (int)$m['album_id'] : null, 'sort' => (int)($m['sort'] ?? 0)];
}

$pages = [];
foreach (q('SELECT * FROM pages ORDER BY id')->fetchAll() as $p) {
    $pages[] = [
        'id' => (int)$p['id'], 'slug' => $p['slug'], 'kind' => $p['kind'],
        'title' => $p['title'], 'title_en' => $p['title_en'] ?? '',
        'lead' => $p['lead'], 'lead_en' => $p['lead_en'] ?? '',
        'content' => to_blocks($p['body']), 'content_en' => trim((string)($p['body_en'] ?? '')) !== '' ? to_blocks($p['body_en']) : '',
        'image' => $p['image_id'] ? (int)$p['image_id'] : null,
        'gallery' => media_ids($p['gallery']),
        'sort' => (int)$p['sort'], 'in_menu' => (bool)$p['in_menu'], 'published' => (bool)$p['published'],
        'people' => people_decode($p['people'] ?? '[]'),
        'people_title' => $p['people_title'] ?? '', 'people_title_en' => $p['people_title_en'] ?? '',
    ];
}

$albums = [];
foreach (q('SELECT * FROM albums ORDER BY sort, id')->fetchAll() as $a) {
    $albums[] = [
        'id' => (int)$a['id'], 'slug' => $a['slug'], 'title' => $a['title'], 'title_en' => $a['title_en'] ?? '',
        'description' => $a['description'], 'description_en' => $a['description_en'] ?? '',
        'cover' => $a['cover_id'] ? (int)$a['cover_id'] : null, 'event_date' => $a['event_date'], 'sort' => (int)$a['sort'],
        'published' => (bool)$a['published'],
        'media' => array_map('intval', array_column(q('SELECT id FROM media WHERE album_id = ? ORDER BY sort, id', [$a['id']])->fetchAll(), 'id')),
    ];
}

$concerts = [];
foreach (q('SELECT * FROM concerts ORDER BY starts_at')->fetchAll() as $c) {
    $c['types'] = q('SELECT * FROM ticket_types WHERE concert_id = ? ORDER BY sort, id', [$c['id']])->fetchAll();
    $c['description_blocks'] = trim($c['description']) !== '' ? to_blocks($c['description']) : '';
    $c['description_blocks_en'] = trim((string)($c['description_en'] ?? '')) !== '' ? to_blocks($c['description_en']) : '';
    $concerts[] = $c;
}

$hall = q("SELECT id FROM hall_seats WHERE default_state = 'unavailable' ORDER BY row, pos")->fetchAll();

file_put_contents($outDir . '/content.json', json_encode([
    'version' => 1,
    'exported_at' => date('c'),
    'settings' => $settings,
    'home_layout' => home_layout(),
    'media' => $media,
    'pages' => $pages,
    'albums' => $albums,
    'concerts' => $concerts,
    'hall_unavailable' => array_column($hall, 'id'),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo 'pages ' . count($pages) . ', media ' . count($media) . ', albums ' . count($albums) . ', concerts ' . count($concerts) . "\n";
