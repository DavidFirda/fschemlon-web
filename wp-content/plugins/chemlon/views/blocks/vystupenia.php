<?php
/** Upcoming performances: a rail on the home page or the full programme. @var array $a @var array $def */
defined('ABSPATH') || exit;
$grid = chemlon_variant($a, $def) === 'mriezka';
$concerts = chemlon_upcoming_concerts($grid ? 0 : 8);
$past = $a['past'] ? chemlon_past_concerts(12) : [];
$more = chemlon_link($a['more_url'], $grid ? '' : chemlon_page_url('program'));
?>
<section class="section section--program<?php echo $grid ? ' section--programme-page' : ''; ?>" data-section="program" aria-labelledby="program-h">
  <div class="wrap">
    <div class="section-head">
      <div>
        <h2 id="program-h" data-reveal><?php echo chemlon_accent($a['title']); ?></h2>
        <?php if (trim($a['text']) !== ''): ?><p class="lead"><?php echo esc_html($a['text']); ?></p><?php endif; ?>
      </div>
      <?php if (!$grid): ?>
      <div class="section-head-side">
        <?php if ($more): ?><a class="more" href="<?php echo esc_url($more); ?>"><?php esc_html_e('Celý program', 'chemlon'); ?> <?php echo chemlon_icon('sipka'); ?></a><?php endif; ?>
        <?php if (count($concerts) > 2): ?>
        <div class="rail-nav" aria-hidden="true">
          <button type="button" class="rail-btn" data-rail-prev tabindex="-1">←</button>
          <button type="button" class="rail-btn" data-rail-next tabindex="-1">→</button>
        </div>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
    <?php if ($concerts): ?>
      <div class="<?php echo $grid ? 'shows-grid' : 'rail'; ?>"<?php echo $grid ? '' : ' data-rail'; ?>>
        <?php foreach ($concerts as $c) { echo chemlon_view('partials/concert-card', ['c' => $c]); } ?>
      </div>
    <?php else: ?>
      <p class="lead empty"><?php esc_html_e('Program na najbližšie obdobie pripravujeme. Sledujte nás aj na sociálnych sieťach.', 'chemlon'); ?></p>
    <?php endif; ?>
    <?php if ($past): ?>
      <h3 class="h3 past-h"><?php esc_html_e('Uplynulé vystúpenia', 'chemlon'); ?></h3>
      <ul class="past">
        <?php foreach ($past as $c): ?><li><span class="past-date"><?php echo esc_html(wp_date('j. n. Y', chemlon_ts($c['starts_at']))); ?></span> <?php echo esc_html($c['title']); ?><?php echo $c['venue'] !== '' ? ', ' . esc_html($c['venue']) : ''; ?></li><?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</section>
