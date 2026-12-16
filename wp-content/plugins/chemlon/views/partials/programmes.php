<?php
/** Cards of the ensemble's programmes. @var WP_Post[] $items */
defined('ABSPATH') || exit;
if (!$items) {
    return;
}
?>
<ul class="programmes">
  <?php foreach ($items as $pg): $img = (int)get_post_thumbnail_id($pg) ?: (int)get_post_thumbnail_id(chemlon_original($pg->ID)); $imgCtx = chemlon_img_ctx(['place' => 'Obrázok programu (Programy súboru → Obrázok)', 'owner' => (int)$pg->ID]); ?>
    <li class="programme">
      <a class="programme-link" href="<?php echo esc_url(get_permalink($pg)); ?>">
        <?php if ($img): ?><span class="programme-photo"><?php echo chemlon_img($img, 'medium_large', '(min-width: 900px) 30vw, 90vw', ''); ?></span><?php endif; ?>
        <span class="programme-body">
          <span class="programme-title"><?php echo esc_html(get_the_title($pg)); ?></span>
          <?php if (has_excerpt($pg)): ?><span class="programme-lead"><?php echo esc_html(get_the_excerpt($pg)); ?></span><?php endif; ?>
          <span class="programme-more"><?php esc_html_e('Viac o programe', 'chemlon'); ?> <?php echo chemlon_icon('sipka'); ?></span>
        </span>
      </a>
    </li>
  <?php chemlon_img_ctx($imgCtx); endforeach; ?>
</ul>
