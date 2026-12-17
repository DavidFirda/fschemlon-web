<?php
/**
 * Template Name: Zložka súboru
 * A page of one group (tanečná zložka, Hačure, Bosoročky, Sokolej, Chemloňáčik). Pages with this
 * template appear in the section "Zložky súboru" on the home page and in the footer, in page order.
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()):
    the_post();
    $post = get_post();
    ?>
<article <?php post_class('group-page'); ?>>
  <?php chemlon_theme_page_head(['title' => get_the_title(), 'lead' => chemlon_theme_lead($post), 'image' => (int)get_post_thumbnail_id()]); ?>
  <?php chemlon_theme_ready() ? chemlon_theme_content($post, '', chemlon_theme_has_aside($post)) : the_content(); ?>
</article>
<?php endwhile;
get_footer();
