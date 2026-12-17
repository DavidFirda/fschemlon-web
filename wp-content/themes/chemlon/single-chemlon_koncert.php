<?php
/** A concert or performance: photo, facts, description and the seat plan with the sale. */
defined('ABSPATH') || exit;
get_header();
while (have_posts()):
    the_post();
    $post = get_post();
    $c = chemlon_theme_ready() ? chemlon_concert($post->ID) : null; ?>
<article <?php post_class(); ?>>
  <?php chemlon_theme_page_head(['title' => get_the_title(), 'lead' => $c ? $c['performers'] : '', 'image' => $c ? (int)$c['image_id'] : 0, 'class' => 'concert-head']); ?>
  <?php
  add_action('chemlon_concert_description', function () use ($post): void {
      if (trim($post->post_content) !== '') {
          chemlon_theme_content($post, '', true);
      }
  });
  echo $c ? chemlon_concert_page($post->ID) : apply_filters('the_content', get_the_content()); // Escaped in the plugin's view.
  ?>
</article>
<?php endwhile;
get_footer();
