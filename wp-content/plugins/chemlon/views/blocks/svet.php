<?php
/** Where we performed: countries and awards. @var array $a */
defined('ABSPATH') || exit;
$countries = array_values(array_filter(array_map('trim', preg_split('/[,\n]+/', (string)$a['countries']) ?: [])));
$awards = chemlon_lines($a['awards'], 4);
if (!$countries && !$awards) {
    return;
}
$img = wp_attachment_is_image((int)$a['image']) ? (int)$a['image'] : 0;
?>
<section class="section section--night world" data-section="world" aria-labelledby="svet-h">
  <?php if ($img): ?><div class="world-photo" aria-hidden="true"><?php echo chemlon_img($img, 'full', '100vw', ''); ?></div><?php endif; ?>
  <div class="wrap world-inner">
    <div class="world-head">
      <h2 id="svet-h" data-reveal><?php echo chemlon_accent(chemlon_fill_vars($a['title'], count($countries))); ?></h2>
      <?php if (trim($a['text']) !== ''): ?><p class="lead"><?php echo esc_html($a['text']); ?></p><?php endif; ?>
    </div>
    <?php if ($countries): ?>
    <ul class="countries"><?php foreach ($countries as $ct): ?><li><?php echo esc_html($ct); ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <?php if ($awards): ?>
    <div class="awards">
      <h3 class="awards-title"><?php esc_html_e('Ocenenia', 'chemlon'); ?></h3>
      <ol class="award-list">
        <?php foreach ($awards as [$year, $title, $place, $who]): ?>
          <li><span class="award-year"><?php echo esc_html($year); ?></span><div><p class="award-name"><?php echo esc_html($title); ?></p><p class="award-meta"><?php echo esc_html($place); ?><?php if ($who !== ''): ?><span><?php echo esc_html($who); ?></span><?php endif; ?></p></div></li>
        <?php endforeach; ?>
      </ol>
      <?php if (trim($a['history_url']) !== ''): ?><p><a class="more more--on-dark" href="<?php echo esc_url(chemlon_link($a['history_url'])); ?>"><?php esc_html_e('Celá história súboru', 'chemlon'); ?> <?php echo chemlon_icon('sipka'); ?></a></p><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
