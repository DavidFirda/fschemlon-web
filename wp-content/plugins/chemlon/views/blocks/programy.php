<?php
/** The ensemble's programmes. @var array $a @var array $def */
defined('ABSPATH') || exit;
$items = chemlon_programmes();
if (!$items) {
    return;
}
if (chemlon_variant($a, $def) === 'zoznam') {
    echo chemlon_view('partials/programmes', ['items' => $items]);
    return;
}
?>
<section class="section section--tint programmes-section" aria-labelledby="programy-h">
  <div class="wrap">
    <div class="section-head">
      <div>
        <h2 id="programy-h"><?php echo chemlon_accent($a['title']); ?></h2>
        <?php if (trim($a['text']) !== ''): ?><p class="lead"><?php echo esc_html($a['text']); ?></p><?php endif; ?>
      </div>
      <?php if ($a['button'] !== '' && ($url = chemlon_link($a['button_url'], chemlon_page_url('pre-organizatorov')))): ?><a class="btn btn--ghost" href="<?php echo esc_url($url); ?>"><?php echo esc_html($a['button']); ?></a><?php endif; ?>
    </div>
    <?php echo chemlon_view('partials/programmes', ['items' => $items]); ?>
  </div>
</section>
