<?php
/**
 * Vstupenky → Sedadlá a predaj (seats of one concert, sales overview, cancelling a concert)
 * and Vstupenky → Plán sály (seats that are normally not sold).
 */

defined('ABSPATH') || exit;

const CHEMLON_ADMIN_STATES = ['free' => 'voľné', 'blocked' => 'nepredáva sa', 'offline' => 'predané mimo webu', 'held' => 'čaká na platbu', 'sold' => 'predané cez web'];

/** The hall as buttons for the administration. */
function chemlon_admin_seat_grid(array $seats): void
{
    $rows = [];
    foreach ($seats as $s) {
        $rows[$s['row']][] = $s;
    }
    echo '<div class="hall-scroll" id="hall-scroll"><div class="hall hall--admin"><div class="stage">Pódium</div>';
    foreach ($rows as $rowNo => $list) {
        echo '<div class="seat-row" role="group" aria-label="Rad ' . (int)$rowNo . '">';
        echo '<button type="button" class="row-label row-pick" data-row="' . (int)$rowNo . '" aria-label="Vybrať celý rad ' . (int)$rowNo . '">' . (int)$rowNo . '</button><div class="row-seats">';
        foreach ($list as $s) {
            $order = $s['order'] ?? null;
            $note = (string)($s['note'] ?? '');
            $label = chemlon_seat_label($s['id']);
            printf(
                '<button type="button" class="aseat aseat--%1$s%2$s" data-id="%3$s" data-row="%4$d" data-pos="%5$d" data-state="%1$s" data-label="%6$s" data-note="%7$s"%8$s aria-pressed="false" title="%9$s">%10$d</button>',
                esc_attr($s['state']),
                $note !== '' ? ' has-note' : '',
                esc_attr($s['id']),
                (int)$s['row'],
                (int)$s['pos'],
                esc_attr($label),
                esc_attr($note),
                $order ? ' data-order-id="' . (int)$order['id'] . '" data-order-number="' . esc_attr($order['number']) . '" data-order-name="' . esc_attr($order['name']) . '"' : '',
                esc_attr($label . ' – ' . (CHEMLON_ADMIN_STATES[$s['state']] ?? $s['state']) . ($note !== '' ? ' – ' . $note : '')),
                (int)$s['number']
            );
        }
        echo '</div><span class="row-label row-label--end" aria-hidden="true">' . (int)$rowNo . '</span></div>';
    }
    echo '<div class="hall-sides" aria-hidden="true"><span>vľavo</span><span>vpravo</span></div></div></div>';
}

function chemlon_admin_seats(): void
{
    $cid = isset($_GET['koncert']) ? chemlon_original(absint($_GET['koncert'])) : 0;
    $c = $cid ? chemlon_concert($cid) : null;
    $concerts = chemlon_admin_sale_concerts();
    echo '<div class="wrap chemlon-admin">';
    if (!$c) {
        echo '<h1>Sedadlá a predaj</h1>';
        if (!$concerts) {
            echo '<p>Zatiaľ nie je žiadne vystúpenie s predajom vstupeniek. Pri vystúpení zvoľte „Náš koncert – predaj vstupeniek cez web“.</p></div>';
            return;
        }
        echo '<table class="widefat striped"><thead><tr><th>Koncert</th><th>Dátum</th><th></th></tr></thead><tbody>';
        foreach ($concerts as $k) {
            printf('<tr><td><strong>%s</strong>%s</td><td>%s</td><td><a class="button" href="%s">Sedadlá</a> <a class="button" href="%s">Prehľad predaja</a></td></tr>',
                esc_html($k['title']), $k['status'] !== 'published' ? ' <span class="description">(' . esc_html($k['status'] === 'cancelled' ? 'zrušené' : 'koncept') . ')</span>' : '',
                esc_html(chemlon_date($k['starts_at'])),
                esc_url(chemlon_admin_url('chemlon-seats', ['koncert' => $k['id']])), esc_url(chemlon_admin_url('chemlon-seats', ['koncert' => $k['id'], 'prehlad' => 1])));
        }
        echo '</tbody></table></div>';
        return;
    }
    $tabs = '<nav class="nav-tab-wrapper"><a class="nav-tab' . (empty($_GET['prehlad']) ? ' nav-tab-active' : '') . '" href="' . esc_url(chemlon_admin_url('chemlon-seats', ['koncert' => $cid])) . '">Sedadlá</a><a class="nav-tab' . (!empty($_GET['prehlad']) ? ' nav-tab-active' : '') . '" href="' . esc_url(chemlon_admin_url('chemlon-seats', ['koncert' => $cid, 'prehlad' => 1])) . '">Prehľad predaja</a></nav>';
    echo '<p><a href="' . esc_url(chemlon_admin_url('chemlon-seats')) . '">← Koncerty s predajom</a> · <a href="' . esc_url(get_edit_post_link($cid, 'raw')) . '">Upraviť vystúpenie</a> · <a href="' . esc_url($c['url']) . '" target="_blank" rel="noopener">Zobraziť na webe ↗</a></p>';
    echo '<h1>' . esc_html($c['title']) . ' <span class="description">' . esc_html(chemlon_date($c['starts_at'])) . '</span></h1>' . $tabs;
    if (!empty($_GET['prehlad'])) {
        chemlon_admin_report($c);
        echo '</div>';
        return;
    }
    $seats = chemlon_seat_map($cid, null, true);
    $counts = array_count_values(array_column($seats, 'state'));
    ?>
    <p class="description">Kliknutím vyberte jedno alebo viac miest (Shift + klik vyberie úsek v rade, číslo radu vyberie celý rad). Potom zvoľte, čo s nimi. Miesta predané cez web tu meniť nemôžete – na to stornujte objednávku.</p>
    <div class="seat-editor" id="seat-editor" data-mode="concert" data-concert="<?php echo (int)$cid; ?>">
      <ul class="admin-legend" aria-label="Legenda a počty">
        <?php foreach (['free' => 'Voľné', 'sold' => 'Predané cez web', 'held' => 'Čaká na platbu', 'offline' => 'Predané mimo webu / rezervované', 'blocked' => 'Nepredáva sa'] as $st => $label): ?>
          <li><i class="aseat aseat--<?php echo esc_attr($st); ?>"></i><?php echo esc_html($label); ?> <strong data-count="<?php echo esc_attr($st); ?>"><?php echo (int)($counts[$st] ?? 0); ?></strong></li>
        <?php endforeach; ?>
      </ul>
      <?php chemlon_admin_seat_grid($seats); ?>
      <div class="seat-toolbar" role="region" aria-label="Úprava vybraných miest">
        <p class="seat-toolbar-count" aria-live="polite"><strong id="ed-count">Nič nie je vybraté</strong> <span id="ed-list" class="description"></span></p>
        <div class="seat-toolbar-row">
          <label class="screen-reader-text" for="ed-note">Poznámka k vybraným miestam</label>
          <input id="ed-note" maxlength="120" class="regular-text" placeholder="Poznámka (nepovinná), napr. rezervácia – primátor">
          <button type="button" class="button button-primary" data-set="offline" disabled>Predané mimo webu</button>
          <button type="button" class="button" data-set="blocked" disabled>Nepredávať</button>
          <button type="button" class="button" data-set="free" disabled>Uvoľniť na predaj</button>
          <button type="button" class="button" data-set="default" disabled>Predvolené</button>
          <button type="button" class="button-link" data-clear disabled>Zrušiť výber</button>
        </div>
        <p class="seat-info" id="ed-info" aria-live="polite"></p>
      </div>
    </div>
    </div>
    <?php
}

function chemlon_admin_report(array $c): void
{
    global $wpdb;
    $orders = chemlon_table('orders');
    $items = chemlon_table('order_items');
    $id = (int)$c['id'];
    $paid = $wpdb->get_results($wpdb->prepare("SELECT * FROM $orders WHERE concert_id = %d AND status = 'paid'", $id), ARRAY_A);
    $byType = $wpdb->get_results($wpdb->prepare("SELECT i.type_name, COUNT(*) AS n, SUM(i.price_cents) AS total FROM $items i JOIN $orders o ON o.id = i.order_id WHERE o.concert_id = %d AND o.status = 'paid' GROUP BY i.type_name ORDER BY total DESC", $id), ARRAY_A);
    $tickets = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $items i JOIN $orders o ON o.id = i.order_id WHERE o.concert_id = %d AND o.status = 'paid'", $id));
    $checked = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $items i JOIN $orders o ON o.id = i.order_id WHERE o.concert_id = %d AND o.status = 'paid' AND i.checked_in_at IS NOT NULL", $id));
    $refunds = (int)$wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(refund_cents),0) FROM $orders WHERE concert_id = %d AND status = 'cancelled'", $id));
    $retained = (int)$wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(total_cents - refund_cents),0) FROM $orders WHERE concert_id = %d AND status = 'cancelled' AND paid_at IS NOT NULL", $id));
    $counts = chemlon_seat_counts($id, true);
    $revenue = array_sum(array_map('intval', array_column($paid, 'total_cents')));
    $capacity = $counts['total'] - $counts['blocked'];
    $paidCount = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $orders WHERE concert_id = %d AND status IN ('paid','cancelled') AND paid_at IS NOT NULL", $id));
    ?>
    <div class="chemlon-stats">
      <div class="card"><span class="chemlon-num"><?php echo (int)$tickets; ?></span> vstupeniek predaných cez web (<?php echo count($paid); ?> objednávok)</div>
      <div class="card"><span class="chemlon-num"><?php echo (int)$counts['offline']; ?></span> miest predaných mimo webu / rezervovaných</div>
      <div class="card"><span class="chemlon-num"><?php echo (int)$counts['free']; ?></span> voľných z <?php echo (int)$capacity; ?> v predaji</div>
      <div class="card"><span class="chemlon-num"><?php echo esc_html(chemlon_money($revenue)); ?></span> tržba (po zľavách)</div>
      <div class="card"><span class="chemlon-num"><?php echo esc_html(chemlon_money($refunds)); ?></span> vrátené pri storne<?php echo $retained ? ', ponechané poplatky ' . esc_html(chemlon_money($retained)) : ''; ?></div>
      <div class="card"><span class="chemlon-num"><?php echo (int)$checked; ?></span> prišlo na podujatie (QR)</div>
    </div>
    <h2>Podľa druhu vstupenky</h2>
    <table class="widefat striped" style="max-width:40rem"><thead><tr><th>Druh</th><th>Počet</th><th>Spolu (pred zľavou)</th></tr></thead><tbody>
      <?php foreach ($byType as $t): ?><tr><td><?php echo esc_html($t['type_name']); ?></td><td><?php echo (int)$t['n']; ?></td><td><?php echo esc_html(chemlon_money((int)$t['total'])); ?></td></tr><?php endforeach; ?>
      <?php if (!$byType): ?><tr><td colspan="3">Zatiaľ nič.</td></tr><?php endif; ?>
    </tbody></table>
    <p>
      <a class="button" href="<?php echo esc_url(chemlon_admin_url('chemlon-orders', ['koncert' => $id])); ?>">Objednávky koncertu</a>
      <?php if ($paidCount): ?><a class="button" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=chemlon_export&koncert=' . $id), 'chemlon_export')); ?>">Stiahnuť zoznam (CSV) – záloha pri vstupe</a><?php endif; ?>
    </p>
    <?php if ($c['status'] !== 'cancelled'): ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="card chemlon-card chemlon-danger-zone">
      <h2>Zrušenie podujatia</h2>
      <input type="hidden" name="action" value="chemlon_cancel_concert"><input type="hidden" name="id" value="<?php echo (int)$id; ?>">
      <?php wp_nonce_field('chemlon_cancel_concert_' . $id); ?>
      <p>Zrušenie stornuje všetky objednávky (<?php echo count($paid); ?> zaplatených), vráti zákazníkom celú sumu cez Stripe a pošle im e-mail. Nedá sa vrátiť späť.</p>
      <p><label for="confirm">Na potvrdenie napíšte <strong>ZRUŠIŤ</strong></label><br><input id="confirm" name="confirm" autocomplete="off" class="regular-text"></p>
      <p><button class="button chemlon-danger">Zrušiť podujatie a vrátiť peniaze</button></p>
    </form>
    <?php endif;
}

add_action('admin_post_chemlon_cancel_concert', function (): void {
    $id = absint($_POST['id'] ?? 0);
    chemlon_admin_check('chemlon_cancel_concert_' . $id);
    $c = chemlon_concert($id);
    if (!$c) {
        wp_die('Koncert sa nenašiel.');
    }
    if (mb_strtoupper(trim(sanitize_text_field(wp_unslash($_POST['confirm'] ?? '')))) !== 'ZRUŠIŤ') {
        chemlon_admin_notice('error', 'Na potvrdenie napíšte presne ZRUŠIŤ.');
    } else {
        [$done, $failed] = chemlon_cancel_concert($c);
        chemlon_admin_notice($failed ? 'error' : 'ok', "Podujatie je zrušené. Stornovali sme $done objednávok a peniaze vrátili." . ($failed ? ' Nepodarilo sa: ' . implode('; ', $failed) : ''));
    }
    wp_safe_redirect(chemlon_admin_url('chemlon-seats', ['koncert' => $id, 'prehlad' => 1]));
    exit;
});

function chemlon_admin_hall(): void
{
    $seats = [];
    foreach (chemlon_hall_seats() as $s) {
        $s['state'] = $s['default'] === 'unavailable' ? 'blocked' : 'free';
        $seats[] = $s;
    }
    ?>
    <div class="wrap chemlon-admin">
      <h1>Plán sály – predvolene nepredávané miesta</h1>
      <p class="description">Divadelná sála MsKS Humenné, 16 radov, 409 miest. Kliknutím na miesto ho prepnete medzi „voľné“ a „nepredáva sa“, kliknutím na číslo radu celý rad. Zmena platí pre koncerty, pri ktorých ste miesta neupravili inak. Pri konkrétnom koncerte ich môžete aj tak sprístupniť v časti Sedadlá a predaj.</p>
      <div class="seat-editor" id="seat-editor" data-mode="hall">
        <ul class="admin-legend"><li><i class="aseat aseat--free"></i>Voľné <strong data-count="free"></strong></li><li><i class="aseat aseat--blocked"></i>Nepredáva sa <strong data-count="blocked"></strong></li></ul>
        <?php chemlon_admin_seat_grid($seats); ?>
        <p><button type="button" class="button button-primary" data-save-hall>Uložiť plán sály</button></p>
        <p class="seat-info" id="ed-info" aria-live="polite"></p>
      </div>
    </div>
    <?php
}
