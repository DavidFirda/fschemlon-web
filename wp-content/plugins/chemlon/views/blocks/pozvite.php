<?php
/** Invite us. @var array $a */
defined('ABSPATH') || exit;
if (trim($a['title']) === '') {
    return;
}
$phone = trim($a['phone']) !== '' ? $a['phone'] : (string)chemlon_option('contact_phone');
$img = wp_attachment_is_image((int)$a['image']) ? (int)$a['image'] : 0;
?>
<section class="invite" data-section="invite" aria-labelledby="pozvite-h">
  <?php if ($img): ?><div class="invite-photo" aria-hidden="true"><?php echo chemlon_img($img, 'full', '100vw', ''); ?></div><?php endif; ?>
  <span class="pas pas--light" aria-hidden="true"></span>
  <div class="wrap invite-inner">
    <div>
      <h2 id="pozvite-h"><?php echo chemlon_accent($a['title']); ?></h2>
      <?php if (trim($a['text']) !== ''): ?><p class="invite-text"><?php echo esc_html($a['text']); ?></p><?php endif; ?>
    </div>
    <div class="invite-action">
      <?php if ($a['button'] !== ''): ?><a class="btn btn--light btn--large" href="<?php echo esc_url(chemlon_link($a['button_url'], chemlon_page_url('kontakt'))); ?>"><?php echo esc_html($a['button']); ?></a><?php endif; ?>
      <?php if ($phone !== ''): ?><p class="invite-phone"><?php esc_html_e('alebo zavolajte', 'chemlon'); ?> <a href="tel:<?php echo esc_attr(chemlon_tel($phone)); ?>"><?php echo esc_html($phone); ?></a><?php if (trim($a['person']) !== ''): ?><span><?php echo esc_html($a['person']); ?></span><?php endif; ?></p><?php endif; ?>
    </div>
  </div>
  <span class="pas pas--light" aria-hidden="true"></span>
</section>
