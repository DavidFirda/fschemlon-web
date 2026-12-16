<?php
/** Card of one concert or performance. @var array $c chemlon_concert() */
defined('ABSPATH') || exit;
$ts = chemlon_ts($c['starts_at']);
$problem = chemlon_sale_problem($c);
$onSale = $problem === null;
$cancelled = $c['status'] === 'cancelled';
$cls = $cancelled ? ' show--cancelled' : ($onSale ? ' show--sale' : '');
?>
<?php $imgCtx = chemlon_img_ctx(['place' => 'Obrázok vystúpenia (Vystúpenia → Obrázok)', 'owner' => (int)$c['post_id']]); ?>
<a class="show<?php echo esc_attr($cls); ?>" href="<?php echo esc_url($c['url']); ?>">
  <?php if ($c['image_id']): ?>
  <div class="show-media">
    <?php echo chemlon_img($c['image_id'], 'medium_large', '(min-width: 1100px) 30vw, (min-width: 700px) 44vw, 82vw', ''); ?>
    <div class="show-date" aria-hidden="true">
      <span class="show-day"><?php echo esc_html(wp_date('j', $ts)); ?></span>
      <span class="show-month"><?php echo esc_html(chemlon_month((int)wp_date('n', $ts), true)); ?></span>
    </div>
  </div>
  <?php else: ?>
  <div class="show-poster" aria-hidden="true">
    <?php echo chemlon_icon('ruzica', 'show-poster-star'); ?>
    <span class="show-poster-day"><?php echo esc_html(wp_date('j', $ts)); ?></span>
    <span class="show-poster-month"><?php echo esc_html(chemlon_month((int)wp_date('n', $ts))); ?><br><?php echo esc_html(chemlon_day_name((int)wp_date('w', $ts))); ?></span>
  </div>
  <?php endif; ?>
  <div class="show-body">
    <h3 class="show-title"><?php echo esc_html($c['title']); ?></h3>
    <p class="show-meta"><time datetime="<?php echo esc_attr(wp_date('c', $ts)); ?>"><?php echo esc_html(chemlon_date($c['starts_at'], true, true)); ?></time></p>
    <?php if ($c['venue'] !== ''): ?><p class="show-meta"><?php echo esc_html($c['venue']); ?></p><?php endif; ?>
    <?php if ($c['performers'] !== ''): ?><p class="show-meta"><?php echo esc_html($c['performers']); ?></p><?php endif; ?>
  </div>
  <div class="show-foot">
    <?php if ($cancelled): ?>
      <span class="badge badge--error"><?php esc_html_e('Zrušené', 'chemlon'); ?></span>
    <?php elseif ($onSale): ?>
      <span class="show-cta"><?php esc_html_e('Vybrať miesta', 'chemlon'); ?> <?php echo chemlon_icon('sipka'); ?></span>
    <?php elseif ($c['mode'] === 'sale'): ?>
      <span class="show-status"><?php echo esc_html($problem); ?></span>
    <?php else: ?>
      <span class="show-cta"><?php esc_html_e('Podrobnosti', 'chemlon'); ?> <?php echo chemlon_icon('sipka'); ?></span>
    <?php endif; ?>
  </div>
</a>
<?php chemlon_img_ctx($imgCtx);
