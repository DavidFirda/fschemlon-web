<?php
/** A photo album: description, photos with a lightbox, other albums. */
defined('ABSPATH') || exit;
get_header();
while (have_posts()):
    the_post();
    $post = get_post();
    $ready = chemlon_theme_ready();
    $photos = $ready ? chemlon_album_photos($post->ID) : [];
    if ($ready) {
        $galleryOwner = chemlon_gallery_ids((string)$post->post_content) ? $post->ID : chemlon_original($post->ID);
        chemlon_img_ctx(['place' => 'Fotka v albume (blok Galéria v albume)', 'owner' => $galleryOwner]);
    }
    $others = $ready ? chemlon_albums(4, $post->ID) : []; ?>
<article <?php post_class(); ?>>
  <?php chemlon_theme_page_head(['title' => get_the_title(), 'lead' => chemlon_theme_lead($post), 'meta' => $ready ? chemlon_album_meta($post->ID, count($photos)) : '']); ?>
  <?php // Without its gallery the album may have no text at all; then nothing is printed (not the gallery twice).
  if ($ready && trim($rest = chemlon_without_galleries_raw($post->post_content)) !== ''): chemlon_theme_content($post, $rest); endif; ?>
  <div class="section section--tight">
    <div class="wrap">
      <?php if ($photos): ?>
        <div class="gallery gallery--full" data-lightbox-group>
          <?php foreach ($photos as $pid): ?>
            <a href="<?php echo esc_url((string)wp_get_attachment_image_url($pid, 'full')); ?>" data-lightbox><?php echo chemlon_img($pid, 'medium_large', '(min-width: 900px) 33vw, 50vw'); ?></a>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="empty"><?php esc_html_e('V tomto albume zatiaľ nie sú fotky.', 'chemlon'); ?></p>
      <?php endif; ?>
      <?php if ($others): ?>
        <h2 class="h3 albums-more"><?php esc_html_e('Ďalšie albumy', 'chemlon'); ?></h2>
        <ul class="albums"><?php foreach ($others as $p) { echo chemlon_view('partials/album-card', ['p' => $p]); } ?></ul>
      <?php endif; ?>
    </div>
  </div>
</article>
<?php endwhile;
get_footer();
