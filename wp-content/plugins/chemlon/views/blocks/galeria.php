<?php
/** Gallery on the home page: newest albums or a strip of photos. @var array $a @var array $def */
defined('ABSPATH') || exit;
$albums = chemlon_variant($a, $def) === 'albumy' ? chemlon_albums(4) : [];
$photos = array_values(array_filter(array_map('intval', (array)$a['images']), 'wp_attachment_is_image'));
if (!$albums && !$photos) {
    return;
}
$more = chemlon_link($a['more_url'], chemlon_page_url('galeria'));
?>
<section class="section" data-section="gallery" aria-labelledby="galeria-h">
  <div class="wrap">
    <div class="section-head">
      <div>
        <h2 id="galeria-h" data-reveal><?php echo chemlon_accent($a['title']); ?></h2>
      </div>
      <?php if ($more): ?><a class="more" href="<?php echo esc_url($more); ?>"><?php esc_html_e('Všetky albumy', 'chemlon'); ?> <?php echo chemlon_icon('sipka'); ?></a><?php endif; ?>
    </div>
    <?php if ($albums): ?>
      <ul class="albums"><?php foreach ($albums as $p) { echo chemlon_view('partials/album-card', ['p' => $p]); } ?></ul>
    <?php else: ?>
      <div class="strip" data-lightbox-group>
        <?php foreach (array_slice($photos, 0, 8) as $i => $pid): ?>
          <a href="<?php echo esc_url((string)wp_get_attachment_image_url($pid, 'full')); ?>" data-lightbox data-reveal="clip" data-reveal-delay="<?php echo (int)($i % 4); ?>"><?php echo chemlon_img($pid, $i === 0 ? 'large' : 'medium_large', $i === 0 ? '(min-width: 800px) 50vw, 100vw' : '(min-width: 800px) 25vw, 50vw'); ?></a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
