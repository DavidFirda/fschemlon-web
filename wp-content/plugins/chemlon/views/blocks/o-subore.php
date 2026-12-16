<?php
/** About the ensemble. @var array $a @var array $def */
defined('ABSPATH') || exit;
$countries = chemlon_countries_count();
$stats = array_slice(array_map(fn($p) => ['value' => chemlon_fill_vars($p[0], $countries), 'label' => $p[1], 'note' => $p[2]], chemlon_lines($a['stats'], 3)), 0, 4);
$a1 = wp_attachment_is_image((int)$a['image']) ? (int)$a['image'] : 0;
$a2 = wp_attachment_is_image((int)$a['image2']) ? (int)$a['image2'] : 0;
$photos = chemlon_variant($a, $def) === 'photos';
?>
<section class="section section--about" data-section="about" aria-labelledby="o-h">
  <div class="wrap about">
    <div class="about-copy">
      <h2 id="o-h" data-reveal><?php echo chemlon_accent($a['title']); ?></h2>
      <?php if (trim($a['lead']) !== ''): ?><p class="about-lead"><?php echo esc_html($a['lead']); ?></p><?php endif; ?>
      <div class="about-text"><?php echo chemlon_paragraphs($a['text']); ?></div>
      <div class="actions actions--pair">
        <?php if ($a['button'] !== ''): ?><a class="btn btn--blue" href="<?php echo esc_url(chemlon_link($a['button_url'], chemlon_page_url('o-subore'))); ?>"><?php echo esc_html($a['button']); ?></a><?php endif; ?>
        <?php if ($a['button2'] !== '' && $a['button2_url'] !== ''): ?><a class="btn btn--outline" href="<?php echo esc_url(chemlon_link($a['button2_url'])); ?>"><?php echo esc_html($a['button2']); ?></a><?php endif; ?>
      </div>
    </div>
    <?php if ($photos): ?>
      <?php if ($a1): ?>
      <div class="about-photos<?php echo $a2 ? '' : ' about-photos--single'; ?>">
        <figure class="ph-a" data-reveal="clip"><?php echo chemlon_img($a1, 'large', '(min-width: 960px) 40vw, 90vw'); ?></figure>
        <?php if ($a2): ?><figure class="ph-b" data-reveal="clip" data-reveal-delay="2"><?php echo chemlon_img($a2, 'medium_large', '(min-width: 960px) 25vw, 55vw'); ?></figure><?php endif; ?>
      </div>
      <?php endif; ?>
    <?php else: ?>
    <div class="about-side<?php echo $a1 ? '' : ' about-side--plain'; ?>" data-card="<?php echo esc_attr(chemlon_choice($a, $def, 'card_pos')); ?>" data-overlap="<?php echo $a['card_overlap'] ? '1' : '0'; ?>">
      <?php if ($a1): ?><figure class="about-photo" data-reveal="clip"><?php echo chemlon_img($a1, 'large', '(min-width: 960px) 40vw, 90vw'); ?></figure><?php endif; ?>
      <?php if ($stats): ?>
      <ul class="stats" data-reveal data-reveal-delay="1">
        <?php foreach ($stats as $st): ?>
          <li><span class="stat-value"><?php echo esc_html($st['value']); ?></span><span class="stat-label"><?php echo esc_html($st['label']); ?></span><?php if ($st['note'] !== ''): ?><span class="stat-note"><?php echo esc_html($st['note']); ?></span><?php endif; ?></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
