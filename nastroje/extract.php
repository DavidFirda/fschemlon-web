<?php
// Lists all translatable strings (domain chemlon) of the plugin and the theme and matches them with the
// dictionary of the old app. Output: JSON {found: {sk: en}, missing: [sk]}.
$root = dirname(__DIR__);
$dirs = [$root . '/wp-content/plugins/chemlon', $root . '/wp-content/themes/chemlon'];
$funcs = ['__', '_e', 'esc_html__', 'esc_html_e', 'esc_attr__', 'esc_attr_e', '_x'];
$strings = [];
foreach ($dirs as $dir) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($it as $f) {
        if ($f->getExtension() !== 'php' || str_contains($f->getPathname(), '/import/')) continue;
        $t = token_get_all(file_get_contents($f->getPathname()));
        for ($i = 0; $i < count($t); $i++) {
            if (is_array($t[$i]) && $t[$i][0] === T_STRING && in_array($t[$i][1], $funcs, true)) {
                $j = $i + 1;
                while (is_array($t[$j]) && $t[$j][0] === T_WHITESPACE) $j++;
                if ($t[$j] !== '(') continue;
                $j++;
                while (is_array($t[$j]) && $t[$j][0] === T_WHITESPACE) $j++;
                if (is_array($t[$j]) && $t[$j][0] === T_CONSTANT_ENCAPSED_STRING) {
                    $s = eval('return ' . $t[$j][1] . ';');
                    $strings[$s] = basename($f->getPathname());
                }
            }
        }
    }
}
$dict = require __DIR__ . '/slovnik-en.php';
$norm = fn($s) => preg_replace('/\s+/u', ' ', trim($s));
$nd = [];
foreach ($dict as $k => $v) $nd[$norm($k)] = $v;
$found = []; $missing = [];
foreach ($strings as $s => $file) {
    if (isset($nd[$norm($s)])) $found[$s] = $nd[$norm($s)];
    else $missing[$s] = $file;
}
echo json_encode(['count' => count($strings), 'found' => $found, 'missing' => $missing], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
