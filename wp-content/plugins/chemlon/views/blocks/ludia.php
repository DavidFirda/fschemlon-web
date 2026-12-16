<?php
/** People cards. @var array $a */
defined('ABSPATH') || exit;
$people = chemlon_people_clean((array)($a['people'] ?? []));
if (!$people) {
    return;
}
$withPhotos = (bool)array_filter($people, fn($x) => $x['photo'] && wp_attachment_is_image($x['photo']));
$hid = 'ludia-' . wp_unique_id();
$imgCtx = chemlon_img_ctx(['place' => 'Fotka osoby (blok Ľudia na tejto stránke)'] + $GLOBALS['chemlon_img_ctx']);
?>
<section class="people-block" aria-labelledby="<?php echo esc_attr($hid); ?>">
  <?php if (trim($a['heading']) !== ''): ?><h2 class="people-heading" id="<?php echo esc_attr($hid); ?>"><?php echo chemlon_accent($a['heading']); ?></h2><?php else: ?><h2 class="sr-only" id="<?php echo esc_attr($hid); ?>"><?php esc_html_e('Ľudia', 'chemlon'); ?></h2><?php endif; ?>
  <ul class="people<?php echo $withPhotos ? ' people--photos' : ''; ?>">
    <?php foreach ($people as $x): $photo = $x['photo'] && wp_attachment_is_image($x['photo']) ? $x['photo'] : 0; ?>
      <li class="person">
        <?php if ($photo): ?><div class="person-photo"><?php echo chemlon_img($photo, 'medium_large', '(min-width: 900px) 22rem, 90vw', $x['name']); ?></div><?php endif; ?>
        <div class="person-body">
          <h3 class="person-name"><?php echo esc_html($x['name']); ?></h3>
          <?php if ($x['role'] !== ''): ?><p class="person-role"><?php echo esc_html($x['role']); ?></p><?php endif; ?>
          <?php if ($x['since'] !== ''): ?><p class="person-since"><?php echo esc_html($x['since']); ?></p><?php endif; ?>
          <?php if ($x['points']): ?><ul class="person-points"><?php foreach ($x['points'] as $pt): ?><li><?php echo esc_html($pt); ?></li><?php endforeach; ?></ul><?php endif; ?>
          <?php if ($x['phone'] !== ''): ?><p class="person-phone"><a href="tel:<?php echo esc_attr(chemlon_tel($x['phone'])); ?>"><?php echo chemlon_icon('telefon'); ?> <?php echo esc_html($x['phone']); ?></a></p><?php endif; ?>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php chemlon_img_ctx($imgCtx);
