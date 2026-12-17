<?php
/**
 * Writes the embroidery bands used by the theme's CSS (wp-content/themes/chemlon/assets/img/vysivka-*.svg)
 * from the motifs in the plugin (inc/vysivka.php). Run after changing a motif:
 *   php vysivka-svg.php /path/to/wp-content
 */
$root = rtrim($argv[1] ?? (__DIR__ . '/../wp-content'), '/');
define('ABSPATH', __DIR__ . '/');
function esc_attr($s) { return htmlspecialchars((string)$s, ENT_QUOTES); }
require $root . '/plugins/chemlon/inc/vysivka.php';
foreach (['pas', 'stlpec', 'ruza'] as $name) {
    $file = $root . '/themes/chemlon/assets/img/vysivka-' . $name . '.svg';
    file_put_contents($file, chemlon_vysivka_mask($name));
    [$w, $h] = chemlon_vysivka_size($name);
    echo "$file ($w x $h stitches)\n";
}
