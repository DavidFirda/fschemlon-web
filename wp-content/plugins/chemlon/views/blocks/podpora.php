<?php
/** Support and partners. @var array $a */
defined('ABSPATH') || exit;
$iban = trim($a['iban']) !== '' ? $a['iban'] : (string)chemlon_option('iban');
$partners = array_map(fn($p) => ['name' => $p[0], 'url' => preg_match('#^https?://#i', $p[1]) ? $p[1] : '', 'note' => $p[2]], chemlon_lines($a['partners'], 3));
$festivals = chemlon_lines($a['festivals'], 2);
$title = trim($a['title']) !== '' ? $a['title'] : __('Podporte nás', 'chemlon');
$thanks = trim((string)$a['thanks']);
$thanks = $thanks === '-' ? '' : ($thanks !== '' ? $thanks : __('Za každú vašu podporu ďakujeme.', 'chemlon'));
$text = trim(trim($a['text']) . ' ' . $thanks);
$qr = '';
if ($iban !== '' && !empty($a['qr'])) {
    $holder = (string)chemlon_option('org_name') ?: get_bloginfo('name');
    $note = trim((string)$a['qr_note']) !== '' ? $a['qr_note'] : __('Podpora FS Chemlon', 'chemlon');
    $qr = chemlon_qr_svg(chemlon_paybysquare($iban, $holder, $note), 'pay-qr-code', __('QR kód na platbu PAY by square', 'chemlon'));
}
?>
<section class="section section--tint support-section" data-section="support" aria-labelledby="support-h">
  <div class="wrap support">
    <div class="support-card">
      <?php echo chemlon_vzor() === 'kriziky' ? chemlon_icon('srdce', 'support-heart') : chemlon_vysivka('ruza', 'support-rose'); ?>
      <h2 id="support-h"><?php echo chemlon_accent($title); ?></h2>
      <?php if ($text !== ''): ?><p class="support-text"><?php echo esc_html($text); ?></p><?php endif; ?>
      <?php if ($iban !== ''): ?>
      <div class="pay-box<?php echo $qr ? ' has-qr' : ''; ?>">
        <div class="pay-account">
          <p class="pay-label" id="iban-label"><?php esc_html_e('Číslo účtu (IBAN)', 'chemlon'); ?></p>
          <p class="pay-iban" aria-labelledby="iban-label"><?php echo esc_html($iban); ?></p>
          <button class="btn btn--outline btn--small" type="button" data-copy="<?php echo esc_attr(str_replace(' ', '', $iban)); ?>"><?php esc_html_e('Kopírovať IBAN', 'chemlon'); ?></button>
        </div>
        <?php if ($qr): ?>
        <figure class="pay-qr">
          <?php echo $qr; ?>
          <figcaption><?php esc_html_e('Naskenujte v aplikácii svojej banky', 'chemlon'); ?></figcaption>
        </figure>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
    <div class="support-side">
      <?php if ($partners): ?>
      <h3 class="side-title"><?php esc_html_e('Spolupracujeme', 'chemlon'); ?></h3>
      <ul class="partners">
        <?php foreach ($partners as $pt): ?>
          <li><?php if ($pt['url']): ?><a href="<?php echo esc_url($pt['url']); ?>" rel="noopener" target="_blank"><strong><?php echo esc_html($pt['name']); ?></strong><?php echo chemlon_icon('von'); ?></a><?php else: ?><strong><?php echo esc_html($pt['name']); ?></strong><?php endif; ?><?php if ($pt['note'] !== ''): ?><span><?php echo esc_html($pt['note']); ?></span><?php endif; ?></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <?php if ($festivals): ?>
      <h3 class="side-title"><?php esc_html_e('Spoluorganizujeme festivaly', 'chemlon'); ?></h3>
      <ul class="festivals"><?php foreach ($festivals as [$name, $note]): ?><li><strong><?php echo esc_html($name); ?></strong><?php if ($note !== ''): ?><span><?php echo esc_html($note); ?></span><?php endif; ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
    </div>
  </div>
</section>
