<?php
/** @var WP_Post $p album */
defined('ABSPATH') || exit;
$photos = chemlon_album_photos($p->ID);
$cover = chemlon_album_cover($p->ID);
$imgCtx = chemlon_img_ctx(['place' => 'Titulná fotka albumu (album → Obrázok, inak prvá fotka)', 'owner' => (int)$p->ID]);
?>
<li class="album-item">
  <a class="album" href="<?php echo esc_url(get_permalink($p)); ?>">
    <div class="album-cover">
      <?php echo $cover ? chemlon_img($cover, 'medium_large', '(min-width: 1000px) 25vw, (min-width: 600px) 45vw, 92vw', '') : chemlon_icon('ruzica', 'album-empty'); ?>
      <span class="album-count"><?php echo esc_html(chemlon_plural(count($photos), __('%d fotka', 'chemlon'), __('%d fotky', 'chemlon'), __('%d fotiek', 'chemlon'))); ?></span>
    </div>
    <h3 class="album-title"><?php echo esc_html(get_the_title($p)); ?></h3>
    <?php $date = (string)get_post_meta(chemlon_original($p->ID), '_chemlon_event_date', true); if ($date && ($ts = chemlon_ts($date . ' 12:00:00'))): ?>
      <p class="album-date"><?php echo esc_html(chemlon_month((int)wp_date('n', $ts)) . ' ' . wp_date('Y', $ts)); ?></p>
    <?php endif; ?>
  </a>
</li>
<?php chemlon_img_ctx($imgCtx);
