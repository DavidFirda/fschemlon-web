<?php
/** Vstupenky → Zľavové kódy. */

defined('ABSPATH') || exit;

function chemlon_admin_codes(): void
{
    global $wpdb;
    $rows = $wpdb->get_results('SELECT * FROM ' . chemlon_table('codes') . ' ORDER BY id DESC', ARRAY_A);
    $concerts = chemlon_admin_sale_concerts(true);
    $v = get_transient('chemlon_code_form_' . get_current_user_id()) ?: [];
    delete_transient('chemlon_code_form_' . get_current_user_id());
    $v += ['code' => '', 'kind' => 'percent', 'value' => '', 'concert_id' => '', 'valid_from' => '', 'valid_until' => '', 'max_uses' => '', 'note' => ''];
    ?>
    <div class="wrap chemlon-admin">
      <h1>Zľavové kódy</h1>
      <div class="chemlon-grid">
        <div>
          <?php if (!$rows): ?><p>Zatiaľ žiadne kódy.</p><?php else: ?>
          <table class="widefat striped"><thead><tr><th>Kód</th><th>Zľava</th><th>Platí na</th><th>Platnosť</th><th>Použitý</th><th>Stav</th><th></th></tr></thead><tbody>
          <?php foreach ($rows as $d): ?>
            <tr>
              <td><code><?php echo esc_html($d['code']); ?></code><?php echo $d['note'] ? '<br><span class="description">' . esc_html($d['note']) . '</span>' : ''; ?></td>
              <td><?php echo $d['kind'] === 'percent' ? (int)$d['value'] . ' %' : esc_html(chemlon_money((int)$d['value'])); ?></td>
              <td><?php echo $d['concert_id'] ? esc_html(get_the_title((int)$d['concert_id'])) : 'všetky koncerty'; ?></td>
              <td><?php echo esc_html(($d['valid_from'] ? 'od ' . chemlon_date($d['valid_from']) . ' ' : '') . ($d['valid_until'] ? 'do ' . chemlon_date($d['valid_until']) : '')) ?: 'bez obmedzenia'; ?></td>
              <td><?php echo (int)$d['used_count']; ?><?php echo $d['max_uses'] !== null ? ' / ' . (int)$d['max_uses'] : ''; ?></td>
              <td><?php echo $d['active'] ? 'aktívny' : 'vypnutý'; ?></td>
              <td>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="chemlon-inline"><input type="hidden" name="action" value="chemlon_code_toggle"><input type="hidden" name="id" value="<?php echo (int)$d['id']; ?>"><?php wp_nonce_field('chemlon_code_' . $d['id']); ?><button class="button button-small"><?php echo $d['active'] ? 'Vypnúť' : 'Zapnúť'; ?></button></form>
                <?php if (!(int)$d['used_count']): ?><form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="chemlon-inline" data-confirm="Zmazať kód <?php echo esc_attr($d['code']); ?>?"><input type="hidden" name="action" value="chemlon_code_delete"><input type="hidden" name="id" value="<?php echo (int)$d['id']; ?>"><?php wp_nonce_field('chemlon_code_' . $d['id']); ?><button class="button-link chemlon-danger">Zmazať</button></form><?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody></table>
          <?php endif; ?>
        </div>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="card chemlon-card">
          <h2>Nový kód</h2>
          <input type="hidden" name="action" value="chemlon_code_create">
          <?php wp_nonce_field('chemlon_code_create'); ?>
          <p><label for="c-code">Kód</label><br><input id="c-code" name="code" value="<?php echo esc_attr($v['code']); ?>" class="regular-text" placeholder="prázdne = vytvorí sa náhodný"></p>
          <p><label for="c-kind">Druh zľavy</label><br><select id="c-kind" name="kind"><option value="percent"<?php selected($v['kind'], 'percent'); ?>>Percentá</option><option value="fixed"<?php selected($v['kind'], 'fixed'); ?>>Pevná suma (€) z objednávky</option></select></p>
          <p><label for="c-value">Výška (% alebo €)</label><br><input id="c-value" name="value" value="<?php echo esc_attr($v['value']); ?>" class="small-text" inputmode="decimal" required></p>
          <p><label for="c-concert">Platí na</label><br><select id="c-concert" name="concert_id"><option value="">všetky koncerty</option><?php foreach ($concerts as $c): ?><option value="<?php echo (int)$c['id']; ?>"<?php selected((int)$v['concert_id'], (int)$c['id']); ?>><?php echo esc_html($c['title'] . ' – ' . chemlon_date($c['starts_at'], false)); ?></option><?php endforeach; ?></select></p>
          <p><label for="c-from">Platí od</label><br><input id="c-from" type="datetime-local" name="valid_from" value="<?php echo esc_attr($v['valid_from']); ?>"></p>
          <p><label for="c-until">Platí do</label><br><input id="c-until" type="datetime-local" name="valid_until" value="<?php echo esc_attr($v['valid_until']); ?>"></p>
          <p><label for="c-max">Najviac použití (objednávok)</label><br><input id="c-max" type="number" min="1" name="max_uses" value="<?php echo esc_attr($v['max_uses']); ?>" class="small-text"></p>
          <p><label for="c-note">Poznámka (len pre vás)</label><br><input id="c-note" name="note" value="<?php echo esc_attr($v['note']); ?>" class="regular-text"></p>
          <p><button class="button button-primary">Vytvoriť kód</button></p>
        </form>
      </div>
    </div>
    <?php
}

/** datetime-local value → 'Y-m-d H:i:s' or null. */
function chemlon_from_dt_local(string $v): ?string
{
    $v = trim($v);
    if ($v === '' || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/', $v)) {
        return null;
    }
    return str_replace('T', ' ', substr($v, 0, 16)) . ':00';
}

function chemlon_to_dt_local(?string $v): string
{
    return $v ? str_replace(' ', 'T', substr($v, 0, 16)) : '';
}

add_action('admin_post_chemlon_code_create', function (): void {
    global $wpdb;
    chemlon_admin_check('chemlon_code_create');
    $in = fn(string $k) => sanitize_text_field(wp_unslash($_POST[$k] ?? ''));
    $v = ['code' => $in('code'), 'kind' => $in('kind') === 'fixed' ? 'fixed' : 'percent', 'value' => $in('value'), 'concert_id' => $in('concert_id'), 'valid_from' => $in('valid_from'), 'valid_until' => $in('valid_until'), 'max_uses' => $in('max_uses'), 'note' => $in('note')];
    $code = strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', $v['code']) ?? '') ?: chemlon_code(8);
    $value = $v['kind'] === 'percent' ? (int)$v['value'] : chemlon_parse_money($v['value']);
    $error = null;
    if ($v['kind'] === 'percent' && ($value < 1 || $value > 100)) {
        $error = 'Percento musí byť od 1 do 100.';
    } elseif ($v['kind'] === 'fixed' && $value < 1) {
        $error = 'Zadajte sumu zľavy.';
    } elseif ($wpdb->get_var($wpdb->prepare('SELECT id FROM ' . chemlon_table('codes') . ' WHERE UPPER(code) = %s', $code))) {
        $error = 'Taký kód už existuje.';
    }
    if ($error) {
        chemlon_admin_notice('error', $error);
        set_transient('chemlon_code_form_' . get_current_user_id(), $v, MINUTE_IN_SECONDS * 5);
    } else {
        $wpdb->insert(chemlon_table('codes'), [
            'code' => $code, 'kind' => $v['kind'], 'value' => $value,
            'concert_id' => (int)$v['concert_id'] ?: null,
            'valid_from' => chemlon_from_dt_local($v['valid_from']), 'valid_until' => chemlon_from_dt_local($v['valid_until']),
            'max_uses' => $v['max_uses'] === '' ? null : max(1, (int)$v['max_uses']),
            'note' => mb_substr($v['note'], 0, 200), 'created_at' => chemlon_now(), 'active' => 1, 'used_count' => 0,
        ]);
        chemlon_audit('code.create', $code);
        chemlon_admin_notice('ok', "Zľavový kód $code je vytvorený.");
    }
    wp_safe_redirect(chemlon_admin_url('chemlon-codes'));
    exit;
});

add_action('admin_post_chemlon_code_toggle', function (): void {
    global $wpdb;
    $id = absint($_POST['id'] ?? 0);
    chemlon_admin_check('chemlon_code_' . $id);
    $wpdb->query($wpdb->prepare('UPDATE ' . chemlon_table('codes') . ' SET active = 1 - active WHERE id = %d', $id));
    chemlon_audit('code.toggle', (string)$id);
    wp_safe_redirect(chemlon_admin_url('chemlon-codes'));
    exit;
});

add_action('admin_post_chemlon_code_delete', function (): void {
    global $wpdb;
    $id = absint($_POST['id'] ?? 0);
    chemlon_admin_check('chemlon_code_' . $id);
    $wpdb->query($wpdb->prepare('DELETE FROM ' . chemlon_table('codes') . ' WHERE id = %d AND used_count = 0', $id));
    chemlon_audit('code.delete', (string)$id);
    chemlon_admin_notice('ok', 'Nepoužitý kód sme zmazali. Použité kódy sa dajú len vypnúť.');
    wp_safe_redirect(chemlon_admin_url('chemlon-codes'));
    exit;
});
