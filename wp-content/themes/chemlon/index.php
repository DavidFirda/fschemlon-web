<?php
/** Fallback for lists (search, archives). The site itself uses pages, concerts, programmes and albums. */
defined('ABSPATH') || exit;
get_header();
$title = is_search() ? sprintf(__('Hľadanie: %s', 'chemlon'), get_search_query()) : wp_get_document_title(); ?>
<header class="page-head"><div class="wrap"><h1><?php echo esc_html(is_search() || is_archive() ? $title : get_bloginfo('name')); ?></h1><?php get_search_form(); ?></div></header>
<div class="section section--tight"><div class="wrap">
  <?php if (have_posts()): ?>
    <ul class="search-results">
      <?php while (have_posts()): the_post(); ?>
        <li><a href="<?php the_permalink(); ?>"><strong><?php the_title(); ?></strong></a><?php if (has_excerpt()): ?><br><span class="hint"><?php echo esc_html(get_the_excerpt()); ?></span><?php endif; ?></li>
      <?php endwhile; ?>
    </ul>
    <?php the_posts_pagination(); ?>
  <?php else: ?>
    <p class="empty"><?php esc_html_e('Nič sme nenašli.', 'chemlon'); ?></p>
  <?php endif; ?>
</div></div>
<?php get_footer();
