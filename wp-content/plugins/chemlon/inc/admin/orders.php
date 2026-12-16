<?php
/**
 * Vstupenky → Objednávky: list with search and filters, detail with cancellation and refund,
 * sending the tickets again, checking the payment in Stripe and internal notes.
 */

defined('ABSPATH') || exit;

function chemlon_admin_orders_table(array $rows): void
{
    if (!$rows) {
        echo '<p>Žiadne objednávky.</p>';
        return;
    }
    echo '<table class="widefat striped chemlon-orders"><thead><tr><th>Číslo</th><th>Koncert</th><th>Zákazník</th><th>Miesta</th><th>Suma</th><th>Stav</th><th>Vytvorená</th></tr></thead><tbody>';
    foreach ($rows as $o) {
        $n = count(chemlon_order_items((int)$o['id']));
        printf(
            '<tr><td><a href="%s"><strong>%s</strong></a></td><td>%s</td><td>%s<br><span class="description">%s</span></td><td>%d</td><td>%s</td><td>%s</td><td>%s</td></tr>',
            esc_url(chemlon_admin_url('chemlon-orders', ['id' => $o['id']])),
            esc_html((string)$o['number']),
            esc_html(get_the_title((int)$o['concert_id'])),
            esc_html($o['name']),
            esc_html($o['email']),
            $n,
            esc_html(chemlon_money((int)$o['total_cents'])),
            chemlon_badge($o['status']),
            esc_html(chemlon_date($o['created_at']))
        );
    }
    echo '</tbody></table>';
}

function chemlon_admin_orders(): void
{
    global $wpdb;
    if (!empty($_GET['id'])) {
        chemlon_admin_order((int)$_GET['id']);
        return;
    }
    chemlon_expire_stale();
    $orders = chemlon_table('orders');
    $where = ["status <> 'hold'"];
    $args = [];
    $cid = isset($_GET['koncert']) ? absint($_GET['koncert']) : 0;
    if ($cid) {
        $where[] = 'concert_id = %d';
        $args[] = $cid;
    }
    $status = isset($_GET['stav']) ? sanitize_key($_GET['stav']) : '';
    if (in_array($status, ['paid', 'pending', 'cancelled', 'expired'], true)) {
        $where[] = 'status = %s';
        $args[] = $status;
    }
    $term = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';
    if ($term !== '') {
        $like = '%' . $wpdb->esc_like($term) . '%';
        $where[] = '(number LIKE %s OR email LIKE %s OR name LIKE %s)';
        array_push($args, $like, $like, $like);
    }
    $page = max(1, isset($_GET['strana']) ? absint($_GET['strana']) : 1);
    $sqlWhere = implode(' AND ', $where);
    $total = (int)$wpdb->get_var($args ? $wpdb->prepare("SELECT COUNT(*) FROM $orders WHERE $sqlWhere", $args) : "SELECT COUNT(*) FROM $orders WHERE $sqlWhere");
    $sql = "SELECT * FROM $orders WHERE $sqlWhere ORDER BY id DESC LIMIT 50 OFFSET " . (($page - 1) * 50);
    $rows = $wpdb->get_results($args ? $wpdb->prepare($sql, $args) : $sql, ARRAY_A);
    $concerts = chemlon_admin_sale_concerts();
    ?>
    <div class="wrap chemlon-admin">
      <h1 class="wp-heading-inline">Objednávky</h1>
      <?php if ($cid): ?><a class="page-title-action" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=chemlon_export&koncert=' . $cid), 'chemlon_export')); ?>">Stiahnuť CSV</a><?php endif; ?>
      <form method="get" class="chemlon-filters">
        <input type="hidden" name="page" value="chemlon-orders">
        <label class="screen-reader-text" for="f-k">Koncert</label>
        <select id="f-k" name="koncert"><option value="">Všetky koncerty</option><?php foreach ($concerts as $c): ?><option value="<?php echo (int)$c['id']; ?>"<?php selected($cid, (int)$c['id']); ?>><?php echo esc_html($c['title'] . ' – ' . chemlon_date($c['starts_at'], false)); ?></option><?php endforeach; ?></select>
        <label class="screen-reader-text" for="f-s">Stav</label>
        <select id="f-s" name="stav"><option value="">Všetky stavy</option><?php foreach (['paid', 'pending', 'cancelled', 'expired'] as $st): ?><option value="<?php echo esc_attr($st); ?>"<?php selected($status, $st); ?>><?php echo esc_html(chemlon_order_status($st)[0]); ?></option><?php endforeach; ?></select>
        <label class="screen-reader-text" for="f-q">Hľadať</label>
        <input id="f-q" type="search" name="s" value="<?php echo esc_attr($term); ?>" placeholder="Číslo, meno alebo e-mail">
        <button class="button">Filtrovať</button>
      </form>
      <p class="description">Spolu: <?php echo (int)$total; ?></p>
      <?php chemlon_admin_orders_table($rows); ?>
      <?php if ($total > 50): ?>
        <p class="chemlon-pages"><?php echo paginate_links(['base' => add_query_arg('strana', '%#%'), 'format' => '', 'current' => $page, 'total' => (int)ceil($total / 50)]); ?></p>
      <?php endif; ?>
    </div>
    <?php
}

function chemlon_admin_order(int $id): void
{
    $o = chemlon_get_order($id);
    if (!$o) {
        echo '<div class="wrap"><h1>Objednávka sa nenašla</h1></div>';
        return;
    }
    $c = chemlon_concert((int)$o['concert_id']);
    $items = chemlon_order_items($id);
    $fee = chemlon_storno_fee($c, (int)$o['total_cents']);
    $post = admin_url('admin-post.php');
    ?>
    <div class="wrap chemlon-admin">
      <p><a href="<?php echo esc_url(chemlon_admin_url('chemlon-orders')); ?>">← Objednávky</a></p>
      <h1>Objednávka <?php echo esc_html((string)$o['number']); ?> <?php echo chemlon_badge($o['status']); ?></h1>
      <div class="chemlon-grid">
        <div class="card chemlon-card">
          <h2><?php echo esc_html($c['title']); ?></h2>
          <p><?php echo esc_html(chemlon_date($c['starts_at'], true, true)); ?> · <?php echo esc_html($c['venue']); ?></p>
          <table class="widefat striped"><thead><tr><th>Miesto</th><th>Druh</th><th>Cena</th><th>Kód vstupenky</th><th>Vstup</th></tr></thead><tbody>
          <?php foreach ($items as $i): ?>
            <tr><td><?php echo esc_html($i['label']); ?></td><td><?php echo esc_html($i['type_name']); ?></td><td><?php echo esc_html(chemlon_money((int)$i['price_cents'])); ?></td><td><code><?php echo esc_html((string)$i['ticket_code']); ?></code></td><td><?php echo $i['checked_in_at'] ? esc_html(chemlon_date($i['checked_in_at'])) : '–'; ?></td></tr>
          <?php endforeach; ?>
          </tbody></table>
          <p>Medzisúčet <?php echo esc_html(chemlon_money((int)$o['subtotal_cents'])); ?><?php if ((int)$o['discount_cents']): ?> · zľava <?php echo esc_html($o['code']); ?> −<?php echo esc_html(chemlon_money((int)$o['discount_cents'])); ?><?php endif; ?> · <strong>spolu <?php echo esc_html(chemlon_money((int)$o['total_cents'])); ?></strong></p>
          <dl class="chemlon-dl">
            <dt>Zákazník</dt><dd><?php echo esc_html($o['name']); ?>, <a href="mailto:<?php echo esc_attr($o['email']); ?>"><?php echo esc_html($o['email']); ?></a><?php echo $o['phone'] ? ', ' . esc_html($o['phone']) : ''; ?><?php echo $o['user_id'] ? ' (registrovaný)' : ' (bez registrácie)'; ?></dd>
            <dt>Vytvorená</dt><dd><?php echo esc_html(chemlon_date($o['created_at'])); ?>, jazyk <?php echo esc_html(strtoupper($o['lang'])); ?></dd>
            <?php if ($o['paid_at']): ?><dt>Zaplatená</dt><dd><?php echo esc_html(chemlon_date($o['paid_at'])); ?> · <?php echo esc_html($o['provider']); ?> <code><?php echo esc_html($o['payment_ref']); ?></code></dd><?php endif; ?>
            <?php if ($o['terms_accepted_at']): ?><dt>Súhlas s podmienkami</dt><dd><?php echo esc_html(chemlon_date($o['terms_accepted_at'])); ?></dd><?php endif; ?>
            <?php if ($o['cancelled_at']): ?><dt>Stornovaná</dt><dd><?php echo esc_html(chemlon_date($o['cancelled_at'])); ?> – <?php echo esc_html($o['cancel_reason']); ?><?php echo (int)$o['refund_cents'] ? ', vrátené ' . esc_html(chemlon_money((int)$o['refund_cents'])) : ''; ?></dd><?php endif; ?>
            <?php if ($o['anonymized_at']): ?><dt>Anonymizovaná</dt><dd><?php echo esc_html(chemlon_date($o['anonymized_at'])); ?></dd><?php endif; ?>
          </dl>
          <?php if ($o['status'] === 'paid' && $o['email'] !== ''): ?><p><a href="<?php echo esc_url(chemlon_order_url($o)); ?>" target="_blank" rel="noopener">Stránka objednávky pre zákazníka ↗</a></p><?php endif; ?>
        </div>
        <div>
          <?php if (in_array($o['status'], ['paid', 'pending'], true)): ?>
          <form method="post" action="<?php echo esc_url($post); ?>" class="card chemlon-card" data-confirm="Naozaj stornovať objednávku <?php echo esc_attr((string)$o['number']); ?>?">
            <h2>Storno a vrátenie peňazí</h2>
            <input type="hidden" name="action" value="chemlon_admin_cancel"><input type="hidden" name="id" value="<?php echo (int)$id; ?>">
            <?php wp_nonce_field('chemlon_admin_cancel_' . $id); ?>
            <?php if ($o['status'] === 'paid'): ?>
              <p><label for="refund">Vrátiť zákazníkovi (€)</label><br><input id="refund" name="refund" value="<?php echo esc_attr(number_format(((int)$o['total_cents'] - $fee) / 100, 2, ',', '')); ?>" class="small-text" inputmode="decimal"> <span class="description">celá suma <?php echo esc_html(chemlon_money((int)$o['total_cents'])); ?><?php echo $fee ? ', po stornopoplatku ' . esc_html(chemlon_money((int)$o['total_cents'] - $fee)) : ''; ?></span></p>
            <?php endif; ?>
            <p><label for="reason">Dôvod (uvidí ho zákazník)</label><br><input id="reason" name="reason" class="regular-text" value="Storno usporiadateľom"></p>
            <p><label><input type="checkbox" name="notify" value="1" checked> Poslať zákazníkovi e-mail</label></p>
            <p><button class="button button-secondary chemlon-danger">Stornovať objednávku</button></p>
          </form>
          <?php endif; ?>
          <?php if ($o['status'] === 'paid'): ?>
          <form method="post" action="<?php echo esc_url($post); ?>" class="card chemlon-card">
            <h2>Poslať vstupenky znova</h2>
            <input type="hidden" name="action" value="chemlon_admin_resend"><input type="hidden" name="id" value="<?php echo (int)$id; ?>">
            <?php wp_nonce_field('chemlon_admin_resend_' . $id); ?>
            <p><label for="email">E-mail</label><br><input id="email" type="email" name="email" class="regular-text" value="<?php echo esc_attr($o['email']); ?>"></p>
            <p><label><input type="checkbox" name="new_link" value="1"> Vytvoriť nový odkaz (starý prestane platiť)</label></p>
            <p><button class="button">Poslať</button></p>
          </form>
          <?php endif; ?>
          <?php if ($o['provider'] === 'stripe' && $o['status'] !== 'paid'): ?>
          <form method="post" action="<?php echo esc_url($post); ?>" class="card chemlon-card">
            <h2>Platba</h2>
            <input type="hidden" name="action" value="chemlon_admin_check"><input type="hidden" name="id" value="<?php echo (int)$id; ?>">
            <?php wp_nonce_field('chemlon_admin_check_' . $id); ?>
            <p>Ak zákazník tvrdí, že zaplatil, overte platbu priamo v Stripe.</p>
            <p><button class="button">Overiť platbu v Stripe</button></p>
          </form>
          <?php endif; ?>
          <form method="post" action="<?php echo esc_url($post); ?>" class="card chemlon-card">
            <h2>Interná poznámka</h2>
            <input type="hidden" name="action" value="chemlon_admin_note"><input type="hidden" name="id" value="<?php echo (int)$id; ?>">
            <?php wp_nonce_field('chemlon_admin_note_' . $id); ?>
            <p><label class="screen-reader-text" for="note">Poznámka</label><textarea id="note" name="note" rows="4" class="large-text"><?php echo esc_textarea($o['admin_note']); ?></textarea></p>
            <p><button class="button">Uložiť poznámku</button></p>
          </form>
        </div>
      </div>
    </div>
    <?php
}

add_action('admin_post_chemlon_admin_cancel', function (): void {
    $id = absint($_POST['id'] ?? 0);
    chemlon_admin_check('chemlon_admin_cancel_' . $id);
    $o = chemlon_get_order($id);
    if (!$o || !in_array($o['status'], ['paid', 'pending'], true)) {
        chemlon_admin_notice('error', 'Túto objednávku už nemožno stornovať.');
    } else {
        $refund = $o['status'] === 'paid' ? min((int)$o['total_cents'], max(0, chemlon_parse_money(sanitize_text_field(wp_unslash($_POST['refund'] ?? '0'))))) : 0;
        $reason = sanitize_text_field(wp_unslash($_POST['reason'] ?? '')) ?: 'Storno usporiadateľom';
        try {
            chemlon_cancel_order($o, $refund, $reason, !empty($_POST['notify']));
            chemlon_audit('order.admin_cancel', $o['number'] . ' refund ' . $refund);
            chemlon_admin_notice('ok', 'Objednávku sme stornovali' . ($refund ? ' a vrátili ' . chemlon_money($refund) . '.' : '.'));
        } catch (Throwable $e) {
            chemlon_admin_notice('error', $e->getMessage());
        }
    }
    wp_safe_redirect(chemlon_admin_url('chemlon-orders', ['id' => $id]));
    exit;
});

add_action('admin_post_chemlon_admin_resend', function (): void {
    global $wpdb;
    $id = absint($_POST['id'] ?? 0);
    chemlon_admin_check('chemlon_admin_resend_' . $id);
    $o = chemlon_get_order($id);
    if ($o && $o['status'] === 'paid') {
        if (!empty($_POST['new_link'])) {
            $wpdb->update(chemlon_table('orders'), ['token_nonce' => wp_generate_password(16, false)], ['id' => $id]);
        }
        $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
        if ($email !== '' && $email !== $o['email']) {
            $wpdb->update(chemlon_table('orders'), ['email' => $email], ['id' => $id]);
        }
        $o = chemlon_get_order($id);
        $ok = chemlon_send_order_confirmation($o);
        chemlon_audit('order.resend', $o['number'] . ' → ' . $o['email']);
        chemlon_admin_notice($ok ? 'ok' : 'error', $ok ? 'Potvrdenie so vstupenkami sme poslali na ' . $o['email'] . '.' : 'E-mail sa nepodarilo odoslať. Skontrolujte nastavenie odosielania e-mailov (SMTP).');
    }
    wp_safe_redirect(chemlon_admin_url('chemlon-orders', ['id' => $id]));
    exit;
});

add_action('admin_post_chemlon_admin_note', function (): void {
    global $wpdb;
    $id = absint($_POST['id'] ?? 0);
    chemlon_admin_check('chemlon_admin_note_' . $id);
    $wpdb->update(chemlon_table('orders'), ['admin_note' => mb_substr(sanitize_textarea_field(wp_unslash($_POST['note'] ?? '')), 0, 2000)], ['id' => $id]);
    chemlon_admin_notice('ok', 'Poznámku sme uložili.');
    wp_safe_redirect(chemlon_admin_url('chemlon-orders', ['id' => $id]));
    exit;
});

add_action('admin_post_chemlon_admin_check', function (): void {
    $id = absint($_POST['id'] ?? 0);
    chemlon_admin_check('chemlon_admin_check_' . $id);
    $o = chemlon_get_order($id);
    try {
        $check = chemlon_payment_check($o);
        if ($check['paid'] && $o['status'] !== 'paid') {
            $r = chemlon_finalize_paid($id, $check['payment_ref'], $check['amount'], 'admin');
            chemlon_admin_notice('ok', 'Platba je v Stripe potvrdená (' . $r . ').');
        } else {
            chemlon_admin_notice('info', $check['paid'] ? 'Objednávka je zaplatená.' : 'Stripe platbu nepotvrdil.');
        }
    } catch (Throwable $e) {
        chemlon_admin_notice('error', $e->getMessage());
    }
    wp_safe_redirect(chemlon_admin_url('chemlon-orders', ['id' => $id]));
    exit;
});

/** CSV of all paid (and later cancelled) orders of a concert: a backup list for the door and for accounting. */
add_action('admin_post_chemlon_export', function (): void {
    global $wpdb;
    if (!current_user_can('chemlon_manage_tickets')) {
        wp_die('Na túto akciu nemáte oprávnenie.', '', ['response' => 403]);
    }
    check_admin_referer('chemlon_export');
    $cid = absint($_GET['koncert'] ?? 0);
    $c = chemlon_concert($cid);
    if (!$c) {
        wp_die('Koncert sa nenašiel.');
    }
    chemlon_audit('concert.export', $c['title']);
    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="objednavky-' . sanitize_file_name(get_post_field('post_name', $cid)) . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Objednávka', 'Stav', 'Meno', 'E-mail', 'Telefón', 'Miesto', 'Druh', 'Cena', 'Zľava objednávky', 'Spolu objednávka', 'Vrátené', 'Zaplatené', 'Kód vstupenky', 'Vstup'], ';');
    $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . chemlon_table('orders') . " WHERE concert_id = %d AND status IN ('paid','cancelled') AND paid_at IS NOT NULL ORDER BY id", $cid), ARRAY_A);
    $f = fn(int $cents) => number_format($cents / 100, 2, ',', '');
    foreach ($rows as $o) {
        foreach (chemlon_order_items((int)$o['id']) as $i) {
            fputcsv($out, [$o['number'], chemlon_order_status($o['status'])[0], $o['name'], $o['email'], $o['phone'], $i['label'], $i['type_name'], $f((int)$i['price_cents']), $f((int)$o['discount_cents']), $f((int)$o['total_cents']), $f((int)$o['refund_cents']), $o['paid_at'], $i['ticket_code'], $i['checked_in_at'] ?? ''], ';');
        }
    }
    fclose($out);
    exit;
});
