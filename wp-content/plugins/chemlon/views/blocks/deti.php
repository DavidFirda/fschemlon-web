<?php
/** For children and parents. @var array $a @var array $def */
defined('ABSPATH') || exit;
$steps = chemlon_lines($a['steps'], 2);
$img = wp_attachment_is_image((int)$a['image']) ? (int)$a['image'] : 0;
$links = array_filter([
    ['url' => $a['kids_url'], 'label' => __('Chemloňáčik na stránke školy', 'chemlon')],
    ['url' => $a['news_url'], 'label' => __('Novinky školy', 'chemlon')],
    ['url' => $a['album_url'], 'label' => __('Fotoalbum školy', 'chemlon')],
], fn($l) => trim($l['url']) !== '');
?>
<section class="section kids" data-section="kids" aria-labelledby="deti-h">
  <div class="wrap kids-grid">
    <div class="kids-visual" data-card="<?php echo esc_attr(chemlon_choice($a, $def, 'card_pos')); ?>" data-overlap="<?php echo $a['card_overlap'] ? '1' : '0'; ?>">
      <?php if ($img): ?><figure class="kids-photo" data-reveal="clip"><?php echo chemlon_img($img, 'large', '(min-width: 960px) 40vw, 92vw'); ?></figure><?php endif; ?>
      <?php if ($links): ?>
      <div class="kids-card">
        <p class="kids-card-title"><?php esc_html_e('DFS Chemloňáčik a SZUŠ Kudlovská', 'chemlon'); ?></p>
        <p class="kids-card-text"><?php esc_html_e('Aktuality, fotky a zápis zverejňuje škola na svojej stránke EduPage.', 'chemlon'); ?></p>
        <ul class="kids-links">
          <?php foreach ($links as $l): ?><li><a href="<?php echo esc_url($l['url']); ?>" rel="noopener" target="_blank"><?php echo esc_html($l['label']); ?> <?php echo chemlon_icon('von'); ?></a></li><?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>
    </div>
    <div class="kids-copy">
      <h2 id="deti-h" data-reveal><?php echo chemlon_accent($a['title']); ?></h2>
      <?php if (trim($a['text']) !== ''): ?><p class="lead"><?php echo esc_html($a['text']); ?></p><?php endif; ?>
      <?php if ($steps): ?>
      <ol class="kid-steps">
        <?php foreach ($steps as $st): ?><li><h3 class="step-title"><?php echo esc_html($st[0]); ?></h3><?php if ($st[1] !== ''): ?><p><?php echo esc_html($st[1]); ?></p><?php endif; ?></li><?php endforeach; ?>
      </ol>
      <?php endif; ?>
      <div class="actions actions--pair">
        <?php if (trim($a['page_url']) !== ''): ?><a class="btn btn--blue" href="<?php echo esc_url(chemlon_link($a['page_url'])); ?>"><?php esc_html_e('Všetko o Chemloňáčiku', 'chemlon'); ?></a><?php endif; ?>
        <a class="btn btn--outline" href="<?php echo esc_url(chemlon_link($a['contact_url'], chemlon_page_url('kontakt'))); ?>"><?php esc_html_e('Opýtať sa na zápis', 'chemlon'); ?></a>
      </div>
    </div>
  </div>
</section>
