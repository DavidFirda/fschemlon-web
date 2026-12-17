<?php
/** An ordinary page: title (with the featured image as a cover photo), lead and content. */
defined('ABSPATH') || exit;
get_header();
while (have_posts()):
    the_post();
    $post = get_post(); ?>
<article <?php post_class(); ?>>
  <?php chemlon_theme_page_head(['title' => get_the_title(), 'lead' => chemlon_theme_lead($post), 'image' => (int)get_post_thumbnail_id()]); ?>
  <?php chemlon_theme_ready() ? chemlon_theme_content($post, '', chemlon_theme_has_aside($post)) : the_content(); ?>
</article>
<?php endwhile;
get_footer();
