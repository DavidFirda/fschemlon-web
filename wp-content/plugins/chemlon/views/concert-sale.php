<?php
/**
 * Facts of a concert and the seat plan with the choice of seats. Used by the theme's concert template.
 * @var array $c chemlon_concert()
 */
defined('ABSPATH') || exit;
$ts = chemlon_ts($c['starts_at']);
$types = $c['mode'] === 'sale' ? chemlon_ticket_types((int)$c['id']) : [];
$problem = chemlon_sale_problem($c);
$canPreview = current_user_can('edit_post', $c['id']);
$showSeats = $c['mode'] === 'sale' && $types && $c['status'] !== 'cancelled' && ($problem === null || ($c['status'] === 'draft' && $canPreview));
$previewOnly = $showSeats && $problem !== null;
$cfg = chemlon_concert_cfg($c);
$hold = chemlon_current_hold();
$mine = $hold && (int)$hold['concert_id'] === (int)$c['id'] ? (int)$hold['id'] : null;
$seats = $showSeats ? chemlon_seat_map((int)$c['id'], $mine) : [];
$minPrice = $types ? min(array_map('intval', array_column($types, 'price_cents'))) : 0;
$hasMine = (bool)array_filter($seats, fn($s) => $s['state'] === 'mine');
$stateText = ['free' => __('voľné', 'chemlon'), 'mine' => __('voľné', 'chemlon'), 'taken' => __('obsadené', 'chemlon'), 'blocked' => __('nepredáva sa', 'chemlon')];
?>
<section class="section section--tight" aria-label="<?php esc_attr_e('Informácie o podujatí', 'chemlon'); ?>">
  <div class="wrap">
    <?php echo chemlon_flashes(); ?>
    <?php if ($c['status'] === 'cancelled'): ?><p class="alert alert--error"><?php esc_html_e('Toto podujatie je zrušené. Zakúpené vstupenky vám vrátime automaticky.', 'chemlon'); ?></p><?php endif; ?>
    <dl class="concert-facts">
      <div><dt><?php esc_html_e('Dátum', 'chemlon'); ?></dt><dd><time datetime="<?php echo esc_attr(wp_date('c', $ts)); ?>"><?php echo esc_html(chemlon_date($c['starts_at'], false, true)); ?></time></dd></div>
      <div><dt><?php esc_html_e('Začiatok', 'chemlon'); ?></dt><dd><?php echo esc_html(chemlon_is_en() ? wp_date('g.i a', $ts) : wp_date('G.i', $ts) . ' h'); ?></dd></div>
      <?php if ($c['venue'] !== ''): ?><div><dt><?php esc_html_e('Miesto', 'chemlon'); ?></dt><dd><?php echo esc_html($c['venue']); ?></dd></div><?php endif; ?>
      <?php if ($types): ?>
        <div><dt><?php esc_html_e('Vstupné', 'chemlon'); ?></dt><dd>
          <?php foreach ($types as $t): ?><span class="price-line"><?php echo esc_html(chemlon_type_label($t)); ?>: <?php echo esc_html(chemlon_money((int)$t['price_cents'])); ?><?php if (chemlon_type_label($t, 'note') !== ''): ?> <small class="hint"><?php echo esc_html(chemlon_type_label($t, 'note')); ?></small><?php endif; ?></span><?php endforeach; ?>
        </dd></div>
      <?php endif; ?>
    </dl>
    <?php if ($showSeats && !$previewOnly): ?><p class="concert-buy"><a class="btn btn--primary btn--large" href="#vyber-miest"><?php esc_html_e('Vybrať miesta', 'chemlon'); ?> <?php echo chemlon_icon('sipka-dole'); ?></a></p><?php endif; ?>
  </div>
</section>
<?php
// The description of the concert goes between the facts and the seat plan (the theme prints it).
do_action('chemlon_concert_description', $c);

if ($c['mode'] === 'info'): ?>
  <div class="section section--tight"><div class="wrap">
    <p class="note"><?php esc_html_e('Na toto vystúpenie sa vstupenky cez náš web nepredávajú.', 'chemlon'); ?><?php if ($c['info_url'] !== ''): ?> <a href="<?php echo esc_url($c['info_url']); ?>" rel="noopener" target="_blank"><?php esc_html_e('Informácie a vstupenky u organizátora', 'chemlon'); ?></a>.<?php endif; ?></p>
  </div></div>
<?php elseif ($showSeats): ?>
<section class="section section--tint seat-section" id="vyber-miest" aria-labelledby="vyber-h">
  <div class="wrap">
    <div class="section-head"><h2 id="vyber-h"><?php echo chemlon_accent(__('Vyberte si *miesta*', 'chemlon')); ?></h2></div>
    <?php if ($previewOnly): ?><p class="alert alert--info"><?php esc_html_e('Náhľad pre správcu – podujatie ešte nie je zverejnené, predaj nie je spustený.', 'chemlon'); ?></p><?php endif; ?>
    <?php if ($mine): ?><p class="alert alert--info"><?php esc_html_e('Máte rozpracovanú objednávku.', 'chemlon'); ?> <a href="<?php echo esc_url(chemlon_page_url('pokladna')); ?>"><?php esc_html_e('Pokračovať v objednávke', 'chemlon'); ?></a> <?php esc_html_e('alebo vyberte miesta znova.', 'chemlon'); ?></p><?php endif; ?>
    <ul class="rules">
      <li><?php echo esc_html(sprintf(__('Naraz môžete kúpiť najviac %d vstupeniek.', 'chemlon'), $cfg['max'])); ?></li>
      <li><?php esc_html_e('V jednom rade vyberajte miesta vedľa seba, bez voľného miesta medzi nimi.', 'chemlon'); ?></li>
      <li><?php echo esc_html(sprintf(__('Vybrané miesta vám podržíme %d minút na zaplatenie.', 'chemlon'), $cfg['pay_limit'])); ?></li>
      <li><?php echo esc_html(sprintf(__('Objednávku môžete stornovať najneskôr %1$d dní pred koncertom (storno: %2$s).', 'chemlon'), $cfg['storno_days'], chemlon_storno_fee_text($c))); ?></li>
    </ul>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="seat-form" id="seat-form" data-max="<?php echo (int)$cfg['max']; ?>" data-api="<?php echo esc_url(rest_url('chemlon/v1/miesta/' . (int)$c['id'])); ?>" data-noorphan="<?php echo chemlon_option_int('rule_no_orphan') ? '1' : '0'; ?>" data-price="<?php echo (int)$minPrice; ?>">
      <input type="hidden" name="action" value="chemlon_hold">

      <?php echo chemlon_lang_field(); ?>
      <input type="hidden" name="koncert" value="<?php echo (int)$c['post_id']; ?>">
      <?php wp_nonce_field('chemlon_hold'); ?>
      <div class="legend" aria-hidden="true">
        <span><i class="seat seat--free"></i><?php esc_html_e('Voľné', 'chemlon'); ?></span>
        <span><i class="seat seat--selected"></i><?php esc_html_e('Vaše', 'chemlon'); ?></span>
        <span><i class="seat seat--taken"></i><?php esc_html_e('Obsadené', 'chemlon'); ?></span>
        <span><i class="seat seat--blocked"></i><?php esc_html_e('Nepredáva sa', 'chemlon'); ?></span>
      </div>
      <div class="zoom" role="group" aria-label="<?php esc_attr_e('Veľkosť plánu', 'chemlon'); ?>">
        <button type="button" class="btn btn--ghost btn--icon" data-zoom="-1" aria-label="<?php esc_attr_e('Zmenšiť plán', 'chemlon'); ?>">−</button>
        <button type="button" class="btn btn--ghost btn--icon" data-zoom="1" aria-label="<?php esc_attr_e('Zväčšiť plán', 'chemlon'); ?>">+</button>
      </div>
      <div class="hall-scroll" id="hall-scroll">
        <div class="hall">
          <div class="stage"><?php esc_html_e('Pódium', 'chemlon'); ?></div>
          <?php
          $rows = [];
          foreach ($seats as $s) {
              $rows[$s['row']][] = $s;
          }
          foreach ($rows as $rowNo => $list): ?>
            <div class="seat-row" role="group" aria-label="<?php echo esc_attr(sprintf(__('Rad %d', 'chemlon'), $rowNo)); ?>">
              <span class="row-label" aria-hidden="true"><?php echo (int)$rowNo; ?></span>
              <div class="row-seats"><?php foreach ($list as $s):
                  $label = chemlon_seat_label($s['id']);
                  $cls = $s['state'] === 'mine' ? 'free' : $s['state'];
                  ?><input class="seat-input" type="checkbox" name="seats[]" value="<?php echo esc_attr($s['id']); ?>" id="s-<?php echo esc_attr($s['id']); ?>" data-row="<?php echo (int)$s['row']; ?>" data-pos="<?php echo (int)$s['pos']; ?>" data-label="<?php echo esc_attr($label); ?>"<?php checked($s['state'], 'mine'); ?><?php disabled(in_array($s['state'], ['taken', 'blocked'], true)); ?>><label for="s-<?php echo esc_attr($s['id']); ?>" class="seat seat--<?php echo esc_attr($cls); ?>" title="<?php echo esc_attr($label); ?>"><span class="sr-only"><?php echo esc_html($label . ', ' . ($stateText[$s['state']] ?? '')); ?></span><span aria-hidden="true"><?php echo (int)$s['number']; ?></span></label><?php endforeach; ?></div>
              <span class="row-label row-label--end" aria-hidden="true"><?php echo (int)$rowNo; ?></span>
            </div>
          <?php endforeach; ?>
          <div class="hall-sides" aria-hidden="true"><span><?php esc_html_e('vľavo', 'chemlon'); ?></span><span><?php esc_html_e('vpravo', 'chemlon'); ?></span></div>
        </div>
      </div>
      <div class="selection-bar" id="selection-bar">
        <div class="seat-message" id="seat-message" role="alert"></div>
        <div class="selection-info" aria-live="polite">
          <strong id="sel-count"><?php esc_html_e('Žiadne miesto', 'chemlon'); ?></strong>
          <span id="sel-list" class="selection-list"><?php esc_html_e('Kliknite na voľné miesto v pláne.', 'chemlon'); ?></span>
        </div>
        <button class="btn btn--primary" type="submit" id="sel-submit"<?php disabled(!$hasMine || $previewOnly); ?>><?php esc_html_e('Pokračovať', 'chemlon'); ?></button>
      </div>
      <noscript><p class="note"><?php esc_html_e('Bez JavaScriptu nekontrolujeme výber hneď, chybu vám ukážeme po odoslaní.', 'chemlon'); ?></p></noscript>
    </form>
  </div>
</section>
<?php elseif ($problem && $c['mode'] === 'sale' && $c['status'] !== 'cancelled'): ?>
  <div class="section section--tight"><div class="wrap"><p class="note"><?php echo esc_html($problem); ?></p></div></div>
<?php endif;
