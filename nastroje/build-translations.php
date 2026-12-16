<?php
// Builds English translations (.po for editing, .mo and .l10n.php for WordPress) for the plugin and the theme.
$data = json_decode(shell_exec('php ' . escapeshellarg(__DIR__ . '/extract.php') . ''), true);
$manual = require __DIR__ . '/translations-en.php';
$all = $data['found'] + $manual;
$missing = array_diff_key($data['missing'], $manual);
if ($missing) {
    fwrite(STDERR, "Missing translations:\n" . implode("\n", array_keys($missing)) . "\n");
}
// Also keep manual entries that are not literal __() calls (cancellation reasons).
foreach ($manual as $k => $v) $all[$k] = $v;
ksort($all);

function write_mo(string $file, array $entries): void
{
    ksort($entries, SORT_STRING);
    $n = count($entries);
    $ids = array_keys($entries);
    $strs = array_values($entries);
    $origTable = 28; $transTable = $origTable + $n * 8; $offset = $transTable + $n * 8;
    $oIdx = ''; $tIdx = ''; $oData = ''; $tData = '';
    foreach ($ids as $id) { $oIdx .= pack('VV', strlen($id), $offset + strlen($oData)); $oData .= $id . "\0"; }
    $offset += strlen($oData);
    foreach ($strs as $s) { $tIdx .= pack('VV', strlen($s), $offset + strlen($tData)); $tData .= $s . "\0"; }
    file_put_contents($file, pack('VVVVVVV', 0x950412de, 0, $n, $origTable, $transTable, 0, 0) . $oIdx . $tIdx . $oData . $tData);
}

function po_escape(string $s): string { return '"' . addcslashes($s, "\\\"\n\t") . '"'; }

foreach (['en_GB'] as $locale) {
    $header = "Project-Id-Version: FS Chemlon 1.0.0\nLanguage: $locale\nMIME-Version: 1.0\nContent-Type: text/plain; charset=UTF-8\nContent-Transfer-Encoding: 8bit\nPlural-Forms: nplurals=2; plural=(n != 1);\n";
    $entries = ['' => $header] + $all;
    $po = "# English translation of the FS Chemlon theme and plugin. Source texts are Slovak.\nmsgid \"\"\nmsgstr " . po_escape($header) . "\n\n";
    foreach ($all as $k => $v) $po .= 'msgid ' . po_escape($k) . "\nmsgstr " . po_escape($v) . "\n\n";
    $php = "<?php\nreturn " . var_export(['project-id-version' => 'FS Chemlon', 'language' => $locale, 'plural-forms' => 'nplurals=2; plural=(n != 1);', 'messages' => $all], true) . ";\n";
    foreach ([dirname(__DIR__) . '/wp-content/plugins/chemlon/languages/chemlon-' . $locale, dirname(__DIR__) . '/wp-content/themes/chemlon/languages/' . $locale] as $base) {
        @mkdir(dirname($base), 0755, true);
        file_put_contents($base . '.po', $po);
        write_mo($base . '.mo', $entries);
        file_put_contents($base . '.l10n.php', $php);
    }
}
echo count($all) . " strings\n";
