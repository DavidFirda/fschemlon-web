<?php
/** One of the ensemble's programmes (to book for festivals, celebrations, weddings). */
defined('ABSPATH') || exit;
get_header();
while (have_posts()):
    the_post();
    $post = get_post();
    $image = (int)get_post_thumbnail_id() ?: (chemlon_theme_ready() ? (int)get_post_thumbnail_id(chemlon_original($post->ID)) : 0); ?>
<article <?php post_class(); ?>>
  <?php chemlon_theme_page_head(['title' => get_the_title(), 'lead' => chemlon_theme_lead($post), 'image' => $image]); ?>
  <?php chemlon_theme_ready() ? chemlon_theme_content($post, '', chemlon_theme_has_aside($post)) : the_content(); ?>
  <?php if (chemlon_theme_ready()): ?>
  <div class="section section--tight"><div class="wrap">
    <p class="actions"><a class="btn btn--primary" href="<?php echo esc_url(chemlon_page_url('pre-organizatorov')); ?>"><?php esc_html_e('Informácie pre organizátorov', 'chemlon'); ?></a> <a class="btn btn--ghost" href="<?php echo esc_url(chemlon_page_url('program')); ?>"><?php esc_html_e('Všetky programy', 'chemlon'); ?></a></p>
  </div></div>
  <?php endif; ?>
</article>
<?php endwhile;
get_footer();
