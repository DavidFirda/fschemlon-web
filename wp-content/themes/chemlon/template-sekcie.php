<?php
/**
 * Template Name: Len časti (bez nadpisu)
 * A page made only of section blocks, like the home page (e.g. Program): no title above, the first
 * section brings its own heading.
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) {
    the_post();
    echo '<h1 class="sr-only">' . esc_html(get_the_title()) . '</h1>';
    chemlon_theme_ready() ? chemlon_theme_content(get_post()) : the_content();
}
get_footer();
