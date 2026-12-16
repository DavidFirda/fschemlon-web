<?php
defined('ABSPATH') || exit;
get_header(); ?>
<header class="page-head"><div class="wrap">
  <h1><?php esc_html_e('Stránka sa nenašla', 'chemlon'); ?></h1>
  <p class="lead"><?php esc_html_e('Odkaz je možno starý alebo sa stránka presťahovala.', 'chemlon'); ?></p>
  <p class="actions"><a class="btn btn--primary" href="<?php echo esc_url(chemlon_theme_home()); ?>"><?php esc_html_e('Na úvodnú stránku', 'chemlon'); ?></a><?php if (chemlon_theme_ready()): ?> <a class="btn btn--ghost" href="<?php echo esc_url(chemlon_page_url('program')); ?>"><?php esc_html_e('Program a vstupenky', 'chemlon'); ?></a><?php endif; ?></p>
</div></header>
<?php get_footer();
