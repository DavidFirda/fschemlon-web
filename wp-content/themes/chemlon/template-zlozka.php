<?php
/**
 * Template Name: Zložka súboru
 * A page of one group (tanečná zložka, Hačure, Bosoročky, Sokolej, Chemloňáčik). Pages with this
 * template appear in the section "Zložky súboru" on the home page, in page order. At the bottom of each
 * one, "Spoznajte tiež" leads to the other groups (photo and name, as the ensemble wished on 17 Dec 2026).
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()):
    the_post();
    $post = get_post();
    ?>
<article <?php post_class('group-page'); ?>>
  <?php chemlon_theme_page_head(['title' => get_the_title(), 'lead' => chemlon_theme_lead($post), 'image' => (int)get_post_thumbnail_id()]); ?>
  <?php chemlon_theme_ready() ? chemlon_theme_content($post) : the_content(); ?>
  <?php if (chemlon_theme_ready() && get_theme_mod('chemlon_group_more', true)) { chemlon_theme_other_groups($post); } ?>
</article>
<?php endwhile;
get_footer();
