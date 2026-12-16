<?php
/** Order page: status, overview, cancellation, tickets with QR codes, and the test payment. */
defined('ABSPATH') || exit;
if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST)) {
    echo '<p class="note">' . esc_html__('Tu sa zákazníkovi zobrazí jeho objednávka a vstupenky (odkaz z e-mailu).', 'chemlon') . '</p>';
    return;
}
$token = isset($_GET['o']) ? sanitize_text_field(wp_unslash($_GET['o'])) : '';
$order = $token !== '' ? chemlon_order_by_token($token) : null;
if (!$order || $order['status'] === 'hold' && !isset($_GET['platba'])) {
    echo '<div class="panel"><p>' . esc_html__('Objednávka sa nenašla. Skontrolujte odkaz z e-mailu.', 'chemlon') . '</p><p><a href="' . esc_url(chemlon_page_url('ucet')) . '">' . esc_html__('Moje objednávky', 'chemlon') . '</a></p></div>';
    return;
}
$c = chemlon_concert(chemlon_tr((int)$order['concert_id']));
$items = chemlon_order_items((int)$order['id']);
$paid = $order['status'] === 'paid';

// Test payment (until Stripe is connected)
if (isset($_GET['platba']) && chemlon_payment_provider() === 'demo' && in_array($order['status'], ['hold', 'pending', 'expired'], true)): ?>
  <div class="panel">
    <h2><?php esc_html_e('Testovacia platba', 'chemlon'); ?></h2>
    <p><?php esc_html_e('Toto je náhrada platobnej brány na skúšanie. Žiadne peniaze sa nestrhnú. Po napojení Stripe sa tu zobrazí skutočná platobná stránka.', 'chemlon'); ?></p>
    <p><?php echo esc_html(sprintf(__('Objednávka %s', 'chemlon'), $order['number'])); ?> · <?php echo esc_html($c['title']); ?></p>
    <p class="total-big"><?php echo esc_html(chemlon_money((int)$order['total_cents'])); ?></p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="actions">
      <input type="hidden" name="action" value="chemlon_demo_pay">

      <?php echo chemlon_lang_field(); ?>
      <input type="hidden" name="o" value="<?php echo esc_attr($token); ?>">
      <?php wp_nonce_field('chemlon_demo_pay'); ?>
      <button class="btn btn--primary" name="do" value="pay"><?php esc_html_e('Zaplatiť (test)', 'chemlon'); ?></button>
      <button class="btn btn--ghost" name="do" value="back"><?php esc_html_e('Späť do objednávky', 'chemlon'); ?></button>
    </form>
  </div>
<?php return; endif;

// Tickets
if (isset($_GET['vstupenky'])):
    if (!$paid) {
        echo '<div class="panel"><p>' . esc_html__('Vstupenky sú dostupné len pri zaplatenej objednávke.', 'chemlon') . '</p></div>';
        return;
    }
    wp_enqueue_script('chemlon-qrcode'); ?>
  <div class="tickets-head no-print">
    <p class="order-number"><?php echo esc_html(sprintf(__('Objednávka %s', 'chemlon'), $order['number'])); ?></p>
    <h2><?php esc_html_e('Vaše vstupenky', 'chemlon'); ?></h2>
    <p class="lead"><?php esc_html_e('Pri vstupe ukážte QR kód. Každá vstupenka platí na jeden vstup.', 'chemlon'); ?></p>
    <p><button class="btn btn--ghost" type="button" data-print><?php esc_html_e('Vytlačiť alebo uložiť ako PDF', 'chemlon'); ?></button> <a class="btn btn--link" href="<?php echo esc_url(chemlon_order_url($order)); ?>"><?php esc_html_e('Späť na objednávku', 'chemlon'); ?></a></p>
  </div>
  <div class="tickets">
    <?php foreach ($items as $n => $i): ?>
      <article class="ticket" aria-label="<?php echo esc_attr(sprintf(__('Vstupenka %d', 'chemlon'), $n + 1)); ?>">
        <div class="ticket-main">
          <p class="ticket-org"><?php echo esc_html(sprintf(__('%s uvádza', 'chemlon'), 'FS Chemlon')); ?></p>
          <h3 class="ticket-title"><?php echo esc_html($c['title']); ?></h3>
          <p class="ticket-when"><?php echo esc_html(chemlon_date($c['starts_at'], true, true)); ?></p>
          <p class="ticket-where"><?php echo esc_html($c['venue']); ?></p>
          <p class="ticket-seat-big"><?php echo esc_html($i['label']); ?></p>
          <p class="ticket-type"><?php echo esc_html(chemlon_type_label($i, 'type_name')); ?> · <?php echo esc_html(chemlon_money((int)$i['price_cents'])); ?></p>
        </div>
        <div class="ticket-qr">
          <div class="qr" data-qr="FSC:<?php echo esc_attr($i['ticket_code']); ?>" role="img" aria-label="<?php echo esc_attr(sprintf(__('QR kód vstupenky %s', 'chemlon'), $i['ticket_code'])); ?>"></div>
          <p class="ticket-code"><?php echo esc_html(implode(' ', str_split((string)$i['ticket_code'], 4))); ?></p>
        </div>
        <div class="stitch stitch--ticket" aria-hidden="true"></div>
      </article>
    <?php endforeach; ?>
    <p class="hint"><?php echo esc_html(sprintf(__('Usporiadateľ: %1$s, IČO %2$s. Objednávka %3$s.', 'chemlon'), chemlon_option('org_name'), chemlon_org('org_ico'), $order['number'])); ?></p>
  </div>
<?php return; endif;

$deadline = chemlon_storno_deadline($c);
$fee = chemlon_storno_fee($c, (int)$order['total_cents']);
$cancelProblem = chemlon_customer_cancel_problem($order, $c);
$hold = chemlon_current_hold();
$isHold = $hold && (int)$hold['id'] === (int)$order['id'];
?>
<div class="order-view">
  <p class="order-number"><?php echo esc_html(sprintf(__('Objednávka %s', 'chemlon'), $order['number'])); ?></p>
  <h2><?php echo esc_html($c['title']); ?></h2>
  <p class="lead"><?php echo esc_html(chemlon_date($c['starts_at'], true, true)); ?> · <?php echo esc_html($c['venue']); ?></p>
  <p><?php echo chemlon_badge($order['status']); ?></p>
  <?php echo chemlon_flashes(); ?>

  <?php if ($paid): ?>
    <div class="panel panel--success">
      <p><strong><?php esc_html_e('Vstupenky sú pripravené.', 'chemlon'); ?></strong> <?php esc_html_e('Pri vstupe ukážte QR kód na mobile alebo vytlačený.', 'chemlon'); ?></p>
      <p><a class="btn btn--primary" href="<?php echo esc_url(chemlon_tickets_url($order)); ?>"><?php esc_html_e('Zobraziť vstupenky', 'chemlon'); ?></a></p>
    </div>
  <?php elseif ($order['status'] === 'pending' && $isHold): ?>
    <div class="panel"><p><?php esc_html_e('Objednávka čaká na platbu.', 'chemlon'); ?></p><p><a class="btn btn--primary" href="<?php echo esc_url(chemlon_page_url('pokladna')); ?>"><?php esc_html_e('Pokračovať v platbe', 'chemlon'); ?></a></p></div>
  <?php elseif ($order['status'] === 'pending'): ?>
    <div class="panel"><p><?php echo esc_html(sprintf(__('Platbu zatiaľ spracúvame. Ak ste platbu dokončili, obnovte stránku o chvíľu. Ak nie, objednávka sa po %s automaticky zruší.', 'chemlon'), chemlon_date((string)$order['expires_at']))); ?></p></div>
  <?php elseif ($order['status'] === 'cancelled'): ?>
    <div class="panel"><p><?php echo esc_html(sprintf(__('Objednávka bola stornovaná %s.', 'chemlon'), chemlon_date((string)$order['cancelled_at']))); ?>
      <?php if ((int)$order['refund_cents'] > 0): ?><?php echo esc_html(sprintf(__('Vrátená suma: %s na platobný prostriedok, ktorým ste platili.', 'chemlon'), chemlon_money((int)$order['refund_cents']))); ?><?php endif; ?></p></div>
  <?php elseif ($order['status'] === 'expired'): ?>
    <div class="panel"><p><?php esc_html_e('Objednávka nebola zaplatená včas a miesta sme uvoľnili.', 'chemlon'); ?></p><p><a class="btn btn--primary" href="<?php echo esc_url($c['url']); ?>"><?php esc_html_e('Vybrať miesta znova', 'chemlon'); ?></a></p></div>
  <?php endif; ?>

  <div class="panel">
    <h3 class="panel-title"><?php esc_html_e('Prehľad', 'chemlon'); ?></h3>
    <ul class="ticket-lines">
      <?php foreach ($items as $i): ?><li class="ticket-line"><span class="ticket-seat"><?php echo esc_html($i['label']); ?></span><span><?php echo esc_html(chemlon_type_label($i, 'type_name')); ?></span><span class="ticket-price"><?php echo esc_html(chemlon_money((int)$i['price_cents'])); ?></span></li><?php endforeach; ?>
    </ul>
    <dl class="totals">
      <?php if ((int)$order['discount_cents'] > 0): ?><div><dt><?php esc_html_e('Zľava', 'chemlon'); ?> <?php echo esc_html($order['code']); ?></dt><dd>−<?php echo esc_html(chemlon_money((int)$order['discount_cents'])); ?></dd></div><?php endif; ?>
      <div class="total"><dt><?php echo $paid ? esc_html__('Zaplatené', 'chemlon') : esc_html__('Spolu', 'chemlon'); ?></dt><dd><?php echo esc_html(chemlon_money((int)$order['total_cents'])); ?></dd></div>
    </dl>
    <p class="hint"><?php echo esc_html(sprintf(__('Meno: %1$s · E-mail: %2$s', 'chemlon'), $order['name'], $order['email'])); ?><?php echo $order['paid_at'] ? ' · ' . esc_html(sprintf(__('Zaplatené %s', 'chemlon'), chemlon_date($order['paid_at']))) : ''; ?></p>
  </div>

  <?php if ($paid): ?>
  <div class="panel" id="storno">
    <h3 class="panel-title"><?php esc_html_e('Storno objednávky', 'chemlon'); ?></h3>
    <?php if ($cancelProblem): ?>
      <p><?php echo esc_html($cancelProblem); ?></p>
    <?php else: ?>
      <p><?php echo esc_html(sprintf(__('Objednávku môžete stornovať do %1$s. Storno: %2$s. Vrátime vám %3$s do 14 dní na kartu, ktorou ste platili. Stornuje sa celá objednávka.', 'chemlon'), chemlon_date(chemlon_local($deadline)), chemlon_storno_fee_text($c), chemlon_money((int)$order['total_cents'] - $fee))); ?></p>
      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="form">
        <input type="hidden" name="action" value="chemlon_cancel">

        <?php echo chemlon_lang_field(); ?>
        <input type="hidden" name="o" value="<?php echo esc_attr($token); ?>">
        <?php wp_nonce_field('chemlon_cancel'); ?>
        <div class="field field--check">
          <input type="checkbox" id="f-confirm" name="confirm" value="1" required>
          <label for="f-confirm"><?php echo esc_html(sprintf(__('Áno, chcem stornovať celú objednávku %s.', 'chemlon'), $order['number'])); ?></label>
        </div>
        <button class="btn btn--danger" type="submit"><?php esc_html_e('Stornovať objednávku', 'chemlon'); ?></button>
      </form>
    <?php endif; ?>
  </div>
  <?php endif; ?>
  <p class="hint"><?php esc_html_e('Problém s objednávkou?', 'chemlon'); ?> <a href="<?php echo esc_url(chemlon_page_url('reklamacia')); ?>"><?php esc_html_e('Napíšte nám', 'chemlon'); ?></a>.</p>
</div>
