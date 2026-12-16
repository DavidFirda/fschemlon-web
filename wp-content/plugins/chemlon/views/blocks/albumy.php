<?php
/** All albums. */
defined('ABSPATH') || exit;
$albums = chemlon_albums();
if (!$albums) {
    echo '<p class="empty">' . esc_html__('Albumy pripravujeme.', 'chemlon') . '</p>';
    return;
}
?>
<ul class="albums albums--page"><?php foreach ($albums as $p) { echo chemlon_view('partials/album-card', ['p' => $p]); } ?></ul>
