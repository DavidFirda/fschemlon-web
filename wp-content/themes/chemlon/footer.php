<?php
/** Site footer: logo and socials, contact (with the menu „Pätička – pri kontakte“), optional groups, tickets and documents, support. */
defined('ABSPATH') || exit;
$ready = chemlon_theme_ready();
$edge = (string)get_theme_mod('chemlon_footer_edge', 'vlna');
$socials = chemlon_theme_socials();
?>
</main>
<footer class="site-footer"<?php echo $edge !== 'rovno' ? ' data-edge="edge--' . esc_attr($edge) . '"' : ''; ?>>
  <?php if ($edge !== 'rovno'): ?><div class="edge edge--<?php echo esc_attr($edge); ?>" aria-hidden="true"></div><?php endif; ?>
  <span class="pas" aria-hidden="true"></span>
  <div class="wrap footer-grid">
    <div class="footer-brand">
      <span class="footer-logo" role="img" aria-label="<?php echo esc_attr(get_bloginfo('name')); ?>"></span>
      <?php if ($ready && ($claim = chemlon_option_l('footer_text')) !== ''): ?><p class="footer-claim"><?php echo esc_html($claim); ?></p><?php endif; ?>
      <?php if ($socials): ?>
        <p class="footer-follow"><?php esc_html_e('Sledujte nás', 'chemlon'); ?></p>
        <ul class="footer-socials">
          <?php foreach ($socials as $ic => [$href, $label]): ?><li><a class="footer-social" href="<?php echo esc_url($href); ?>" rel="noopener" target="_blank"><?php echo chemlon_icon($ic); ?><?php echo esc_html($label); ?></a></li><?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
    <?php if ($ready): ?>
    <div class="footer-contact">
      <h2 class="footer-title"><?php esc_html_e('Kontakt', 'chemlon'); ?></h2>
      <?php if ($phone = (string)chemlon_option('contact_phone')): ?><p class="footer-phone"><a href="tel:<?php echo esc_attr(chemlon_tel($phone)); ?>"><?php echo esc_html($phone); ?></a></p><?php endif; ?>
      <?php if ($mail = (string)chemlon_option('contact_email')): ?><p class="footer-mail"><a href="mailto:<?php echo esc_attr($mail); ?>"><?php echo esc_html($mail); ?></a></p><?php endif; ?>
      <?php wp_nav_menu(['theme_location' => 'footer', 'container' => false, 'menu_class' => 'footer-links', 'depth' => 1, 'fallback_cb' => false]); ?>
      <?php if ($yt = (string)chemlon_option('youtube_url')): ?><ul class="footer-links"><li><a href="<?php echo esc_url($yt); ?>" rel="noopener" target="_blank">YouTube</a></li></ul><?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if ($ready && get_theme_mod('chemlon_footer_groups', false) && ($groups = chemlon_group_pages())): ?>
    <nav aria-labelledby="pata-zlozky">
      <h2 class="footer-title" id="pata-zlozky"><?php esc_html_e('Zložky', 'chemlon'); ?></h2>
      <ul class="footer-links"><?php foreach ($groups as $g): ?><li><a href="<?php echo esc_url(get_permalink($g)); ?>"><?php echo esc_html(get_the_title($g)); ?></a></li><?php endforeach; ?></ul>
    </nav>
    <?php endif; ?>
    <nav aria-labelledby="pata-vstupenky">
      <h2 class="footer-title" id="pata-vstupenky"><?php esc_html_e('Vstupenky', 'chemlon'); ?></h2>
      <?php wp_nav_menu(['theme_location' => 'legal', 'container' => false, 'menu_class' => 'footer-links', 'depth' => 1, 'fallback_cb' => false]); ?>
    </nav>
    <?php if ($ready): ?>
    <div>
      <h2 class="footer-title"><?php esc_html_e('Podpora', 'chemlon'); ?></h2>
      <?php if ($iban = (string)chemlon_option('iban')): ?><p class="footer-small"><?php esc_html_e('Číslo účtu', 'chemlon'); ?></p><p class="iban"><?php echo esc_html($iban); ?></p><?php endif; ?>
      <p class="footer-small"><?php echo esc_html(chemlon_option('org_name')); ?><?php if (chemlon_option('org_address')): ?><br><?php echo esc_html(chemlon_option('org_address')); ?><?php endif; ?><?php if (chemlon_option('org_ico')): ?><br><?php esc_html_e('IČO', 'chemlon'); ?> <?php echo esc_html(chemlon_option('org_ico')); ?><?php endif; ?></p>
    </div>
    <?php endif; ?>
  </div>
  <div class="wrap footer-bottom">
    <p>© <?php echo esc_html(wp_date('Y')); ?> <?php echo esc_html(get_bloginfo('name')); ?></p>
    <p><?php esc_html_e('Web používa len nevyhnutné cookies.', 'chemlon'); ?></p>
    <?php if (function_exists('chemlon_language_links') && ($langs = chemlon_language_links())): ?>
      <p class="footer-langs"><?php foreach ($langs as $l): ?><a href="<?php echo esc_url($l['url']); ?>" lang="<?php echo esc_attr($l['slug']); ?>" hreflang="<?php echo esc_attr($l['slug']); ?>"<?php echo $l['current'] ? ' aria-current="true"' : ''; ?>><?php echo esc_html($l['name']); ?></a><?php endforeach; ?></p>
    <?php endif; ?>
  </div>
</footer>
<button class="to-top" type="button" data-to-top aria-label="<?php esc_attr_e('Späť hore', 'chemlon'); ?>" title="<?php esc_attr_e('Späť hore', 'chemlon'); ?>"><?php echo chemlon_icon('sipka'); ?></button>
<?php wp_footer(); ?>
</body>
</html>
