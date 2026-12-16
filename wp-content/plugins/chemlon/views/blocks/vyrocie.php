<?php
/** Anniversary. @var array $a */
defined('ABSPATH') || exit;
$img = wp_attachment_is_image((int)$a['image']) ? (int)$a['image'] : 0;
?>
<section class="section anniversary" data-section="anniversary" aria-labelledby="vyrocie-h">
  <div class="wrap anniv-grid">
    <?php if ($img): ?><figure class="anniv-poster" data-reveal="clip"><?php echo chemlon_img($img, 'large', '(min-width: 900px) 28vw, 70vw'); ?></figure><?php endif; ?>
    <div class="anniv-copy">
      <h2 id="vyrocie-h" data-reveal><?php echo chemlon_accent($a['title']); ?></h2>
      <?php if (trim($a['text']) !== ''): ?><p class="lead"><?php echo esc_html($a['text']); ?></p><?php endif; ?>
      <?php if (trim($a['link']) !== ''): ?><p><a class="more" href="<?php echo esc_url(chemlon_link($a['link'])); ?>"><?php echo esc_html($a['link_label'] ?: __('Viac', 'chemlon')); ?> <?php echo chemlon_icon('sipka'); ?></a></p><?php endif; ?>
    </div>
  </div>
</section>
