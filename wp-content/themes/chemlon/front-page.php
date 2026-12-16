<?php
/** Home page: the sections of the page "Úvod" as they are arranged in the block editor. */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) {
    the_post();
    if (chemlon_theme_ready()) {
        chemlon_theme_content(get_post());
    } else {
        the_content();
    }
}
get_footer();
