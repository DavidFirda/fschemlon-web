<?php
/** Vstupenky → Kontrola pri vstupe: QR scanner with the phone camera (needs https) or typing the code. */

defined('ABSPATH') || exit;

function chemlon_admin_checkin(): void
{
    global $wpdb;
    $concerts = array_values(array_filter(chemlon_admin_sale_concerts(), fn($c) => $c['status'] === 'published' && chemlon_ts($c['starts_at']) > time() - DAY_IN_SECONDS && chemlon_ts($c['starts_at']) < time() + 14 * DAY_IN_SECONDS));
    usort($concerts, fn($a, $b) => strcmp($a['starts_at'], $b['starts_at']));
    $selected = isset($_GET['koncert']) ? absint($_GET['koncert']) : (int)($concerts[0]['id'] ?? 0);
    echo '<div class="wrap chemlon-admin chemlon-checkin-page"><h1>Kontrola vstupeniek</h1>';
    if (!$concerts) {
        echo '<p>Dnes ani v najbližších dňoch nie je žiadne zverejnené podujatie s predajom.</p></div>';
        return;
    }
    $orders = chemlon_table('orders');
    $items = chemlon_table('order_items');
    $sold = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $items i JOIN $orders o ON o.id = i.order_id WHERE o.concert_id = %d AND o.status = 'paid'", $selected));
    $in = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $items i JOIN $orders o ON o.id = i.order_id WHERE o.concert_id = %d AND o.status = 'paid' AND i.checked_in_at IS NOT NULL", $selected));
    ?>
    <form method="get" class="chemlon-filters">
      <input type="hidden" name="page" value="chemlon-checkin">
      <label for="ci-c">Podujatie</label>
      <select id="ci-c" name="koncert" data-autosubmit><?php foreach ($concerts as $c): ?><option value="<?php echo (int)$c['id']; ?>"<?php selected($selected, (int)$c['id']); ?>><?php echo esc_html($c['title'] . ' – ' . chemlon_date($c['starts_at'])); ?></option><?php endforeach; ?></select>
      <noscript><button class="button">Zobraziť</button></noscript>
    </form>
    <div class="checkin" id="checkin" data-concert="<?php echo (int)$selected; ?>">
      <div class="checkin-scan card">
        <div class="scan-box">
          <video id="ci-video" playsinline muted hidden></video>
          <canvas id="ci-canvas" hidden></canvas>
          <p class="scan-placeholder" id="ci-placeholder">Kamera je vypnutá.</p>
        </div>
        <p>
          <button class="button button-primary button-hero" type="button" id="ci-start">Zapnúť kameru</button>
          <button class="button" type="button" id="ci-stop" hidden>Vypnúť kameru</button>
        </p>
        <form id="ci-form" class="chemlon-code-row">
          <label for="ci-code">Alebo napíšte kód vstupenky</label>
          <input id="ci-code" name="code" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="napr. ABCD EFGH JKLM" class="regular-text">
          <button class="button" type="submit">Overiť</button>
        </form>
      </div>
      <div class="checkin-result" id="ci-result" role="status" aria-live="assertive">
        <p class="ci-title">Pripravené</p>
        <p class="ci-detail">Naskenujte QR kód zo vstupenky.</p>
      </div>
      <p class="checkin-stats">Prišlo <strong id="ci-in"><?php echo (int)$in; ?></strong> z <?php echo (int)$sold; ?> predaných vstupeniek (cez web).</p>
    </div>
    </div>
    <?php
}
