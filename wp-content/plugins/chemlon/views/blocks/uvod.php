<?php
/** Hero with photos. @var array $a @var array $def */
defined('ABSPATH') || exit;
$slides = array_values(array_filter(array_map('intval', (array)$a['images']), 'wp_attachment_is_image'));
if (chemlon_variant($a, $def) === 'single') {
    $slides = array_slice($slides, 0, 1);
}
$next = null;
foreach (chemlon_upcoming_concerts(8) as $c) {
    if (chemlon_sale_problem($c) === null) {
        $next = $c;
        break;
    }
}
$count = count($slides);
?>
<section class="hero" id="hero" data-section="hero" aria-labelledby="hero-h" data-slide-ms="7000">
  <div class="hero-slides">
    <?php foreach ($slides as $i => $sid): ?>
      <div class="hero-slide<?php echo $i === 0 ? ' is-active' : ''; ?>" data-slide>
        <?php echo chemlon_img($sid, 'full', '100vw', $i === 0 ? null : '', $i !== 0); ?>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="hero-curtain" aria-hidden="true"></div>
  <div class="wrap hero-content">
    <div class="hero-main">
      <?php if ($a['logo']):
          $logo = wp_attachment_is_image((int)$a['logo_image']) ? (int)$a['logo_image'] : 0; ?>
        <?php if ($logo): ?><span class="hero-logo hero-logo--image"><?php echo chemlon_img($logo, 'medium_large', '20rem', '', false); ?></span>
        <?php else: echo function_exists('chemlon_theme_logo') ? chemlon_theme_logo('hero-logo') : ''; endif; ?>
      <?php endif; ?>
      <h1 id="hero-h"><span class="sr-only"><?php echo esc_html(get_bloginfo('name')); ?>: </span><?php echo chemlon_accent($a['title']); ?></h1>
      <?php if (trim($a['text']) !== ''): ?><p class="hero-lead"><?php echo esc_html($a['text']); ?></p><?php endif; ?>
      <div class="actions actions--pair hero-actions">
        <?php if ($a['button'] !== ''): ?><a class="btn btn--primary btn--large" href="<?php echo esc_url(chemlon_link($a['button_url'], chemlon_page_url('program'))); ?>"><?php echo esc_html($a['button']); ?></a><?php endif; ?>
        <?php if ($a['button2'] !== ''): ?><a class="btn btn--on-dark btn--large" href="<?php echo esc_url(chemlon_link($a['button2_url'], chemlon_page_url('o-subore'))); ?>"><?php echo esc_html($a['button2']); ?></a><?php endif; ?>
      </div>
      <?php if ($count > 1): ?>
      <div class="hero-controls">
        <div class="hero-dots" role="group" aria-label="<?php esc_attr_e('Fotografie na úvode', 'chemlon'); ?>">
          <?php for ($i = 0; $i < $count; $i++): ?>
            <button type="button" class="hero-dot" data-dot="<?php echo (int)$i; ?>" aria-label="<?php echo esc_attr(sprintf(__('Fotografia %1$d z %2$d', 'chemlon'), $i + 1, $count)); ?>"<?php echo $i === 0 ? ' aria-current="true"' : ''; ?>></button>
          <?php endfor; ?>
        </div>
        <button type="button" class="hero-pause" data-pause aria-label="<?php esc_attr_e('Zastaviť prehrávanie fotografií', 'chemlon'); ?>"><span aria-hidden="true">❚❚</span></button>
      </div>
      <?php endif; ?>
    </div>
    <?php if ($next): ?>
      <a class="hero-ticket" href="<?php echo esc_url($next['url']); ?>">
        <span class="hero-ticket-label"><?php esc_html_e('Najbližší koncert s predajom vstupeniek', 'chemlon'); ?></span>
        <span class="hero-ticket-title"><?php echo esc_html($next['title']); ?></span>
        <span class="hero-ticket-when"><?php echo esc_html(chemlon_date($next['starts_at'], true, true)); ?></span>
        <span class="hero-ticket-cta"><?php esc_html_e('Vybrať miesta', 'chemlon'); ?> <?php echo chemlon_icon('sipka'); ?></span>
      </a>
    <?php endif; ?>
  </div>
</section>
