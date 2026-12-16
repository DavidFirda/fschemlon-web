<?php
/** Groups of the ensemble (pages with the template "Zložka súboru"). @var array $a @var array $def */
defined('ABSPATH') || exit;
$groups = chemlon_group_pages();
if (!$groups) {
    return;
}
$grid = chemlon_variant($a, $def) === 'mriezka';
?>
<section class="section section--tint" id="zlozky" data-section="groups" aria-labelledby="zlozky-h">
  <div class="wrap">
    <div class="section-head section-head--stack">
      <h2 id="zlozky-h" data-reveal><?php echo chemlon_accent($a['title']); ?></h2>
      <?php if (trim($a['text']) !== ''): ?><p class="lead"><?php echo esc_html($a['text']); ?></p><?php endif; ?>
    </div>
    <ul class="groups groups--<?php echo $grid ? 'grid' : 'mosaic'; ?>">
      <?php foreach ($groups as $i => $g):
          $img = (int)get_post_thumbnail_id($g) ?: (int)get_post_thumbnail_id(chemlon_original($g->ID));
          $icon = chemlon_group_icon(get_post_field('post_name', chemlon_original($g->ID)));
          $big = $i === 0 && !$grid;
          $imgCtx = chemlon_img_ctx(['place' => 'Obrázok stránky zložky (stránka zložky → Obrázok)', 'owner' => (int)$g->ID]); ?>
        <li class="group-item">
          <a class="group" href="<?php echo esc_url(get_permalink($g)); ?>">
            <div class="group-media<?php echo $img ? '' : ' group-media--art'; ?>">
              <?php echo $img ? chemlon_img($img, $big ? 'large' : 'medium_large', $big ? '(min-width: 1100px) 60vw, 100vw' : '(min-width: 1100px) 30vw, (min-width: 700px) 45vw, 92vw', '') : chemlon_icon($icon, 'group-art'); ?>
            </div>
            <div class="group-body">
              <span class="group-icon" aria-hidden="true"><?php echo chemlon_icon($icon); ?></span>
              <h3 class="group-title"><?php echo esc_html(get_the_title($g)); ?></h3>
              <?php if (has_excerpt($g)): ?><p class="group-lead"><?php echo esc_html(get_the_excerpt($g)); ?></p><?php endif; ?>
              <span class="group-more"><?php esc_html_e('Viac o zložke', 'chemlon'); ?> <?php echo chemlon_icon('sipka'); ?></span>
            </div>
          </a>
        </li>
      <?php chemlon_img_ctx($imgCtx); endforeach; ?>
    </ul>
  </div>
</section>
