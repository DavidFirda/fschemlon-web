<?php
/** Vstupenky → Reklamácie (30-day deadline by law). */

defined('ABSPATH') || exit;

const CHEMLON_COMPLAINT_STATES = ['new' => 'Nová', 'in_progress' => 'Rieši sa', 'resolved' => 'Vybavená (uznaná)', 'rejected' => 'Zamietnutá'];

function chemlon_admin_complaints(): void
{
    global $wpdb;
    $table = chemlon_table('complaints');
    $id = isset($_GET['id']) ? absint($_GET['id']) : 0;
    if ($id) {
        $r = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id), ARRAY_A);
        if (!$r) {
            echo '<div class="wrap"><h1>Reklamácia sa nenašla</h1></div>';
            return;
        }
        $closed = in_array($r['status'], ['resolved', 'rejected'], true);
        $orderId = $r['order_number'] !== '' ? (int)$wpdb->get_var($wpdb->prepare('SELECT id FROM ' . chemlon_table('orders') . ' WHERE number = %s', $r['order_number'])) : 0;
        ?>
        <div class="wrap chemlon-admin">
          <p><a href="<?php echo esc_url(chemlon_admin_url('chemlon-complaints')); ?>">← Reklamácie</a></p>
          <h1>Reklamácia č. <?php echo (int)$r['id']; ?></h1>
          <div class="chemlon-grid">
            <div class="card chemlon-card">
              <dl class="chemlon-dl">
                <dt>Zákazník</dt><dd><?php echo esc_html($r['name']); ?> · <a href="mailto:<?php echo esc_attr($r['email']); ?>"><?php echo esc_html($r['email']); ?></a></dd>
                <dt>Objednávka</dt><dd><?php echo $orderId ? '<a href="' . esc_url(chemlon_admin_url('chemlon-orders', ['id' => $orderId])) . '">' . esc_html($r['order_number']) . '</a>' : esc_html($r['order_number'] ?: '–'); ?></dd>
                <dt>Prijatá</dt><dd><?php echo esc_html(chemlon_date($r['received_at'])); ?></dd>
                <dt>Vybaviť do</dt><dd><strong><?php echo esc_html(chemlon_date($r['deadline_at'])); ?></strong></dd>
                <?php if ($r['resolved_at']): ?><dt>Vybavená</dt><dd><?php echo esc_html(chemlon_date($r['resolved_at'])); ?></dd><?php endif; ?>
              </dl>
              <h2>Text reklamácie</h2>
              <blockquote class="chemlon-quote"><?php echo nl2br(esc_html($r['message'])); ?></blockquote>
            </div>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="card chemlon-card">
              <h2>Vybavenie</h2>
              <input type="hidden" name="action" value="chemlon_complaint_save"><input type="hidden" name="id" value="<?php echo (int)$id; ?>">
              <?php wp_nonce_field('chemlon_complaint_' . $id); ?>
              <p><label for="st">Stav</label><br><select id="st" name="status"><?php foreach (CHEMLON_COMPLAINT_STATES as $k => $l): ?><option value="<?php echo esc_attr($k); ?>"<?php selected($r['status'], $k); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select></p>
              <p><label for="resp">Odpoveď zákazníkovi</label><br><textarea id="resp" name="response" rows="7" class="large-text"><?php echo esc_textarea($r['response']); ?></textarea><br><span class="description">Pri zamietnutí musíte uviesť dôvod. Ak reklamáciu uznávate s vrátením peňazí, stornujte objednávku s vrátením sumy.</span></p>
              <?php if (!$closed): ?><p><label><input type="checkbox" name="notify" value="1" checked> Pri vybavení poslať odpoveď zákazníkovi e-mailom</label></p><?php endif; ?>
              <p><button class="button button-primary">Uložiť</button></p>
            </form>
          </div>
        </div>
        <?php
        return;
    }
    $rows = $wpdb->get_results("SELECT * FROM $table ORDER BY (status IN ('new','in_progress')) DESC, deadline_at ASC, id DESC LIMIT 200", ARRAY_A);
    echo '<div class="wrap chemlon-admin"><h1>Reklamácie</h1>';
    echo '<p class="description">Reklamáciu treba vybaviť do 30 dní od prijatia. Formulár pre zákazníkov je na stránke Reklamácia.</p>';
    if (!$rows) {
        echo '<p>Žiadne reklamácie.</p></div>';
        return;
    }
    echo '<table class="widefat striped"><thead><tr><th>Č.</th><th>Zákazník</th><th>Objednávka</th><th>Prijatá</th><th>Vybaviť do</th><th>Stav</th></tr></thead><tbody>';
    foreach ($rows as $r) {
        $late = !in_array($r['status'], ['resolved', 'rejected'], true) && chemlon_ts($r['deadline_at']) < time() + 5 * DAY_IN_SECONDS;
        printf('<tr><td><a href="%s"><strong>%d</strong></a></td><td>%s<br><span class="description">%s</span></td><td>%s</td><td>%s</td><td%s>%s</td><td>%s</td></tr>',
            esc_url(chemlon_admin_url('chemlon-complaints', ['id' => $r['id']])), (int)$r['id'], esc_html($r['name']), esc_html($r['email']), esc_html($r['order_number'] ?: '–'),
            esc_html(chemlon_date($r['received_at'], false)), $late ? ' class="chemlon-late"' : '', esc_html(chemlon_date($r['deadline_at'], false)), esc_html(CHEMLON_COMPLAINT_STATES[$r['status']] ?? $r['status']));
    }
    echo '</tbody></table></div>';
}

add_action('admin_post_chemlon_complaint_save', function (): void {
    global $wpdb;
    $id = absint($_POST['id'] ?? 0);
    chemlon_admin_check('chemlon_complaint_' . $id);
    $table = chemlon_table('complaints');
    $r = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id), ARRAY_A);
    $status = sanitize_key($_POST['status'] ?? '');
    if (!$r || !isset(CHEMLON_COMPLAINT_STATES[$status])) {
        wp_safe_redirect(chemlon_admin_url('chemlon-complaints'));
        exit;
    }
    $response = mb_substr(sanitize_textarea_field(wp_unslash($_POST['response'] ?? '')), 0, 5000);
    if ($status === 'rejected' && trim($response) === '') {
        chemlon_admin_notice('error', 'Pri zamietnutí napíšte dôvod.');
        wp_safe_redirect(chemlon_admin_url('chemlon-complaints', ['id' => $id]));
        exit;
    }
    $closing = in_array($status, ['resolved', 'rejected'], true) && !in_array($r['status'], ['resolved', 'rejected'], true);
    $wpdb->update($table, ['status' => $status, 'response' => $response, 'resolved_at' => in_array($status, ['resolved', 'rejected'], true) ? ($r['resolved_at'] ?: chemlon_now()) : null], ['id' => $id]);
    chemlon_audit('complaint.update', '#' . $id . ' ' . $status);
    if ($closing && !empty($_POST['notify']) && $r['email'] !== '') {
        chemlon_mail_complaint('complaint_resolved', $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id), ARRAY_A));
        chemlon_admin_notice('ok', 'Uložené a odpoveď sme poslali zákazníkovi.');
    } else {
        chemlon_admin_notice('ok', 'Uložené.');
    }
    wp_safe_redirect(chemlon_admin_url('chemlon-complaints', ['id' => $id]));
    exit;
});
