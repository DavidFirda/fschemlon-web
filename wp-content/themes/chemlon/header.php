<?php
/** Site header: logo, social icons (by the logo or on the right; in the menu on phones), main menu, account, tickets, language switch, dark mode, mobile menu. */
defined('ABSPATH') || exit;
$ready = chemlon_theme_ready();
$other = chemlon_theme_other_language();
$socialsAt = $ready && chemlon_theme_socials() ? (string)get_theme_mod('chemlon_header_socials', 'logo') : 'menu';
?><!doctype html>
<html <?php language_attributes(); ?> class="no-js" data-themeable>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#obsah"><?php esc_html_e('Preskočiť na obsah', 'chemlon'); ?></a>
<?php if ($ready && chemlon_payment_provider() === 'demo' && chemlon_theme_is_sale_page()): ?>
<div class="demo-bar" role="note"><?php esc_html_e('Testovací režim – platby nie sú skutočné', 'chemlon'); ?></div>
<?php endif; ?>
<header class="site-header<?php echo chemlon_theme_hero_header() ? ' is-over-hero' : ''; ?>" id="site-header">
  <div class="wrap header-inner socials-<?php echo esc_attr($socialsAt); ?>">
    <a class="brand" href="<?php echo esc_url(chemlon_theme_home()); ?>" aria-label="<?php echo esc_attr(sprintf(__('%s, úvodná stránka', 'chemlon'), get_bloginfo('name'))); ?>">
      <span class="brand-mark" aria-hidden="true"></span>
    </a>
    <?php if ($socialsAt === 'logo') { chemlon_theme_header_socials('logo'); } ?>
    <nav class="main-nav" id="hlavne-menu" aria-label="<?php esc_attr_e('Hlavné menu', 'chemlon'); ?>">
      <ul>
        <?php
        $items = wp_nav_menu(['theme_location' => 'primary', 'container' => false, 'items_wrap' => '%3$s', 'depth' => 1, 'echo' => false, 'fallback_cb' => false]);
        echo $items ?: chemlon_theme_menu_fallback(); // Escaped by WordPress / the fallback.
        if ($ready):
            $logged = is_user_logged_in(); ?>
          <?php if (get_theme_mod('chemlon_nav_account', true)): ?><li class="nav-account"><a href="<?php echo esc_url(chemlon_page_url('ucet')); ?>"<?php echo is_page(chemlon_page_id('ucet')) ? ' aria-current="page"' : ''; ?>><?php echo $logged ? esc_html__('Môj účet', 'chemlon') : esc_html__('Prihlásiť sa', 'chemlon'); ?></a></li><?php endif; ?>
          <?php if (get_theme_mod('chemlon_nav_tickets', true)): ?><li class="nav-cta"><a class="btn btn--primary" href="<?php echo esc_url(chemlon_page_url('program')); ?>"><?php esc_html_e('Vstupenky', 'chemlon'); ?></a></li><?php endif; ?>
        <?php endif; ?>
      </ul>
      <?php if ($ready): ?>
      <div class="nav-foot">
        <span class="pas" aria-hidden="true"></span>
        <?php if ($phone = (string)chemlon_option('contact_phone')): ?><p><a href="tel:<?php echo esc_attr(chemlon_tel($phone)); ?>"><?php echo esc_html($phone); ?></a></p><?php endif; ?>
        <?php if ($mail = (string)chemlon_option('contact_email')): ?><p><a href="mailto:<?php echo esc_attr($mail); ?>"><?php echo esc_html($mail); ?></a></p><?php endif; ?>
        <p class="nav-social"><?php foreach (chemlon_theme_socials() as $ic => [$href, $label]): ?><a href="<?php echo esc_url($href); ?>" rel="noopener" target="_blank"><?php echo chemlon_icon($ic); ?><?php echo esc_html($label); ?></a><?php endforeach; ?></p>
      </div>
      <?php endif; ?>
    </nav>
    <?php if ($socialsAt === 'vpravo') { chemlon_theme_header_socials('vpravo'); } ?>
    <?php if ($other): ?>
    <a class="lang-switch" href="<?php echo esc_url($other['url']); ?>" hreflang="<?php echo esc_attr($other['slug']); ?>" lang="<?php echo esc_attr($other['slug']); ?>"><span aria-hidden="true"><?php echo esc_html(strtoupper($other['slug'])); ?></span><span class="sr-only"><?php echo esc_html($other['name']); ?></span></a>
    <?php endif; ?>
    <?php if (get_theme_mod('chemlon_theme_toggle', true) && $ready): ?>
    <button class="theme-toggle" type="button" data-theme-toggle aria-pressed="false" title="<?php esc_attr_e('Tmavý režim', 'chemlon'); ?>">
      <span class="sr-only"><?php esc_html_e('Tmavý režim', 'chemlon'); ?></span><?php echo chemlon_icon('mesiac', 'theme-moon') . chemlon_icon('slnko', 'theme-sun'); ?>
    </button>
    <?php endif; ?>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="hlavne-menu"><span class="nav-toggle-bars" aria-hidden="true"><span></span><span></span><span></span></span><span class="sr-only"><?php esc_html_e('Menu', 'chemlon'); ?></span></button>
  </div>
</header>
<main id="obsah">
