<?php
/** "Pokračujte ďalej": cards with a photo that lead to other pages. @var array $a */
defined('ABSPATH') || exit;
$origin = (string)preg_replace('~^(https?://[^/]+).*$~', '$1', home_url());
$cards = [];
foreach (chemlon_lines($a['links'], 3) as [$url, $title, $text]) {
    $url = trim($url);
    if ($url === '') {
        continue;
    }
    $abs = str_starts_with($url, '/') ? $origin . $url : $url;
    $id = url_to_postid($abs);
    $cards[] = [
        'url' => $abs,
        'title' => $title !== '' ? $title : ($id ? get_the_title($id) : $url),
        'text' => $text !== '' ? $text : ($id ? (string)get_post_field('post_excerpt', $id) : ''),
        'image' => $id ? chemlon_page_picture($id) : 0,
    ];
}
if (!$cards) {
    return;
}
$heading = trim($a['title']) !== '' ? $a['title'] : __('Pokračujte ďalej', 'chemlon');
$hid = 'dalej-' . wp_unique_id();
?>
<section class="next-pages" aria-labelledby="<?php echo esc_attr($hid); ?>">
  <h2 class="next-pages-title" id="<?php echo esc_attr($hid); ?>"><?php echo chemlon_accent($heading); ?></h2>
  <ul class="next-cards" role="list">
    <?php foreach ($cards as $c): ?>
    <li>
      <a class="next-card" href="<?php echo esc_url($c['url']); ?>">
        <span class="next-card-photo<?php echo $c['image'] ? '' : ' next-card-photo--empty'; ?>"><?php if ($c['image']) { echo chemlon_img($c['image'], 'medium_large', '(min-width: 1100px) 25vw, (min-width: 700px) 45vw, 90vw'); } ?></span>
        <span class="next-card-body">
          <span class="next-card-title"><?php echo esc_html($c['title']); ?></span>
          <?php if ($c['text'] !== ''): ?><span class="next-card-text"><?php echo esc_html($c['text']); ?></span><?php endif; ?>
          <span class="next-card-go"><?php esc_html_e('Pokračovať', 'chemlon'); ?> <?php echo chemlon_icon('sipka'); ?></span>
        </span>
      </a>
    </li>
    <?php endforeach; ?>
  </ul>
</section>
