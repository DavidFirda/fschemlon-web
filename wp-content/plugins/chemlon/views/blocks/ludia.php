<?php
/**
 * People cards: photo, name and role. A card with more to say (biography, since when, points, phone)
 * opens on click – or after holding the pointer on it – and shows it next to the photo.
 * @var array $a @var array $def
 */
defined('ABSPATH') || exit;
$people = chemlon_people_clean((array)($a['people'] ?? []));
if (!$people) {
    return;
}
$arrange = chemlon_choice($a, $def, 'arrange');
$shape = chemlon_choice($a, $def, 'shape');
$size = chemlon_choice($a, $def, 'size');
$tone = chemlon_choice($a, $def, 'tone');
$phoneUnder = !empty($a['phone_under']);
$hid = 'ludia-' . wp_unique_id();
$imgCtx = chemlon_img_ctx(['place' => 'Fotka osoby (blok Ľudia na tejto stránke)'] + $GLOBALS['chemlon_img_ctx']);
$photoSizes = ['mala' => '11rem', 'stredna' => '14rem', 'velka' => '18rem'][$size];
?>
<section class="people-block" aria-labelledby="<?php echo esc_attr($hid); ?>" data-arrange="<?php echo esc_attr($arrange); ?>" data-shape="<?php echo esc_attr($shape); ?>" data-size="<?php echo esc_attr($size); ?>" data-tone="<?php echo esc_attr($tone); ?>"<?php echo !empty($a['hover']) ? ' data-hover' : ''; ?>>
  <?php if (trim($a['heading']) !== ''): ?><h2 class="people-heading" id="<?php echo esc_attr($hid); ?>"><?php echo chemlon_accent($a['heading']); ?></h2><?php else: ?><h2 class="sr-only" id="<?php echo esc_attr($hid); ?>"><?php esc_html_e('Ľudia', 'chemlon'); ?></h2><?php endif; ?>
  <ul class="leaders" role="list">
    <?php foreach ($people as $i => $x):
        $photo = $x['photo'] && wp_attachment_is_image($x['photo']) ? $x['photo'] : 0;
        $phone = $x['phone'] !== '' ? '<a href="tel:' . esc_attr(chemlon_tel($x['phone'])) . '">' . chemlon_icon('telefon') . ' ' . esc_html($x['phone']) . '</a>' : '';
        $more = $x['bio'] !== '' || $x['since'] !== '' || $x['points'] || ($phone !== '' && !$phoneUnder);
        $id = $hid . '-' . $i;
        $tag = $more ? 'button' : 'div'; ?>
      <li class="leader<?php echo $more ? ' has-more' : ''; ?>">
        <div class="leader-card">
          <<?php echo $tag; ?> class="leader-face"<?php echo $more ? ' type="button" aria-expanded="false" aria-controls="' . esc_attr($id) . '"' : ''; ?>>
            <span class="leader-photo<?php echo $photo ? '' : ' leader-photo--empty'; ?>"<?php echo $x['pos'] === 'stred' ? ' data-pos="stred"' : ''; ?>>
              <?php if ($photo): ?>
                <?php echo chemlon_img($photo, 'medium_large', '(min-width: 700px) ' . $photoSizes . ', 60vw', ''); ?>
              <?php else: ?>
                <span class="leader-initials" aria-hidden="true"><?php echo esc_html(chemlon_initials($x['name'])); ?></span>
              <?php endif; ?>
              <?php if ($more): ?><span class="leader-plus" aria-hidden="true"></span><?php endif; ?>
            </span>
            <span class="leader-caption">
              <span class="leader-name"><?php echo esc_html($x['name']); ?></span>
              <?php if ($x['role'] !== ''): ?><span class="leader-role"><?php echo esc_html($x['role']); ?></span><?php endif; ?>
            </span>
          </<?php echo $tag; ?>>
          <?php if ($phone !== '' && $phoneUnder): ?><p class="leader-phone"><?php echo $phone; ?></p><?php endif; ?>
          <?php if ($more): ?>
            <div class="leader-more" id="<?php echo esc_attr($id); ?>">
              <?php if (chemlon_vzor() === 'ruze') { echo chemlon_vysivka('ruzicka', 'leader-rose'); } ?>
              <p class="leader-more-name" aria-hidden="true"><?php echo esc_html($x['name']); ?></p>
              <?php if ($x['role'] !== ''): ?><p class="leader-more-role" aria-hidden="true"><?php echo esc_html($x['role']); ?></p><?php endif; ?>
              <?php if ($x['since'] !== ''): ?><p class="leader-chips"><span><?php echo esc_html($x['since']); ?></span></p><?php endif; ?>
              <?php if ($x['bio'] !== ''): ?><div class="leader-bio"><?php echo chemlon_bio_html($x['bio']); ?></div><?php endif; ?>
              <?php if ($x['points']): ?><ul class="leader-points"><?php foreach ($x['points'] as $pt): ?><li><?php echo esc_html($pt); ?></li><?php endforeach; ?></ul><?php endif; ?>
              <?php if ($phone !== '' && !$phoneUnder): ?><p class="leader-phone"><?php echo $phone; ?></p><?php endif; ?>
            </div>
          <?php endif; ?>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>
  <?php if ($arrange === 'rad' && count($people) > 1): ?>
    <div class="people-foot" hidden>
      <span class="people-progress" aria-hidden="true"><span></span></span>
      <button type="button" class="people-arrow" data-people="-1" aria-label="<?php esc_attr_e('Predchádzajúce osoby', 'chemlon'); ?>"><?php echo chemlon_icon('sipka'); ?></button>
      <button type="button" class="people-arrow" data-people="1" aria-label="<?php esc_attr_e('Ďalšie osoby', 'chemlon'); ?>"><?php echo chemlon_icon('sipka'); ?></button>
    </div>
  <?php endif; ?>
</section>
<?php chemlon_img_ctx($imgCtx);
