<?php
/**
 * Editing a performance (Vystúpenia → Upraviť): date, venue, kind of event, sale and its rules,
 * ticket prices. The description is written in the block editor above.
 * On the English twin only venue and performers are edited; the rest belongs to the Slovak original.
 */

defined('ABSPATH') || exit;

add_action('add_meta_boxes_chemlon_koncert', function (WP_Post $post): void {
    add_meta_box('chemlon-concert', 'Termín, miesto a predaj', 'chemlon_concert_box', 'chemlon_koncert', 'normal', 'high');
    if (chemlon_original($post->ID) === $post->ID) {
        add_meta_box('chemlon-prices', 'Ceny vstupeniek', 'chemlon_prices_box', 'chemlon_koncert', 'normal', 'default');
        add_meta_box('chemlon-sale', 'Predaj', 'chemlon_sale_box', 'chemlon_koncert', 'side', 'high');
    }
});

function chemlon_concert_box(WP_Post $post): void
{
    wp_nonce_field('chemlon_concert_meta', 'chemlon_concert_nonce');
    $orig = chemlon_original($post->ID);
    $m = fn(string $k, int $id = 0) => (string)get_post_meta($id ?: $post->ID, $k, true);
    $venue = $m('_chemlon_venue');
    if ($venue === '' && $post->post_status === 'auto-draft') {
        $venue = (string)chemlon_option('venue_default');
    }
    echo '<div class="chemlon-meta">';
    if ($orig !== $post->ID) {
        printf('<p class="notice notice-info inline">Toto je preklad. Dátum, druh podujatia, predaj a ceny sa nastavujú pri <a href="%s">pôvodnej (slovenskej) verzii</a>. Tu upravíte len texty.</p>', esc_url(get_edit_post_link($orig, 'raw')));
        echo '<p><label for="ch-venue">Miesto</label><input id="ch-venue" name="chemlon[venue]" class="widefat" value="' . esc_attr($venue) . '"></p>';
        echo '<p><label for="ch-perf">Účinkujú</label><input id="ch-perf" name="chemlon[performers]" class="widefat" value="' . esc_attr($m('_chemlon_performers')) . '"></p></div>';
        return;
    }
    $mode = $m('_chemlon_mode') ?: ($post->post_status === 'auto-draft' ? 'sale' : 'info');
    $fee = $m('_chemlon_rule_fee_type');
    $feeValue = $m('_chemlon_rule_fee_value');
    $customRules = $m('_chemlon_rule_pay_limit') || $m('_chemlon_rule_max') || $m('_chemlon_rule_storno_days') !== '' || $fee !== '';
    ?>
    <div class="chemlon-cols">
      <p><label for="ch-start">Začiatok *</label><input id="ch-start" type="datetime-local" name="chemlon[starts_at]" value="<?php echo esc_attr(chemlon_to_dt_local($m('_chemlon_starts_at'))); ?>" required></p>
      <p><label for="ch-venue">Miesto</label><input id="ch-venue" name="chemlon[venue]" class="widefat" value="<?php echo esc_attr($venue); ?>"></p>
    </div>
    <p><label for="ch-perf">Účinkujú</label><input id="ch-perf" name="chemlon[performers]" class="widefat" value="<?php echo esc_attr($m('_chemlon_performers')); ?>" placeholder="napr. FS Chemlon, ĽH Sokolej, DFS Chemloňáčik"></p>
    <fieldset class="chemlon-fieldset">
      <legend>Druh podujatia</legend>
      <label><input type="radio" name="chemlon[mode]" value="sale"<?php checked($mode, 'sale'); ?>> Náš koncert v MsKS Humenné – predaj vstupeniek na miesta cez web</label><br>
      <label><input type="radio" name="chemlon[mode]" value="info"<?php checked($mode, 'info'); ?>> Len informácia v programe (bez predaja)</label>
    </fieldset>
    <p><label for="ch-info">Odkaz na vstupenky u iného organizátora (pri „Len informácia“)</label><input id="ch-info" type="url" name="chemlon[info_url]" class="widefat" value="<?php echo esc_attr($m('_chemlon_info_url')); ?>" placeholder="https://"></p>
    <div class="chemlon-cols">
      <p><label for="ch-from">Začiatok predaja (nepovinné)</label><input id="ch-from" type="datetime-local" name="chemlon[sale_from]" value="<?php echo esc_attr(chemlon_to_dt_local($m('_chemlon_sale_from'))); ?>"><br><span class="description">Prázdne = predaj beží hneď po zverejnení.</span></p>
      <p><label for="ch-until">Koniec predaja (nepovinné)</label><input id="ch-until" type="datetime-local" name="chemlon[sale_until]" value="<?php echo esc_attr(chemlon_to_dt_local($m('_chemlon_sale_until'))); ?>"><br><span class="description">Prázdne = až do začiatku podujatia.</span></p>
    </div>
    <details<?php echo $customRules ? ' open' : ''; ?>>
      <summary><strong>Vlastné pravidlá pre toto podujatie</strong></summary>
      <p class="description">Prázdne polia = platia všeobecné pravidlá z <a href="<?php echo esc_url(chemlon_admin_url('chemlon-settings')); ?>">Nastavení</a> (teraz <?php echo (int)chemlon_option('pay_limit_min'); ?> min na zaplatenie, storno do <?php echo (int)chemlon_option('storno_days'); ?> dní pred koncertom, <?php echo esc_html(chemlon_storno_fee_text()); ?>).</p>
      <div class="chemlon-cols">
        <p><label for="ch-pay">Čas na zaplatenie (minúty)</label><input id="ch-pay" type="number" min="30" max="1440" name="chemlon[pay_limit]" value="<?php echo esc_attr($m('_chemlon_rule_pay_limit') ?: ''); ?>" class="small-text"><br><span class="description">Najmenej 30 minút – toľko vyžaduje Stripe.</span></p>
        <p><label for="ch-max">Najviac vstupeniek v objednávke</label><input id="ch-max" type="number" min="1" max="50" name="chemlon[max]" value="<?php echo esc_attr($m('_chemlon_rule_max') ?: ''); ?>" class="small-text"></p>
        <p><label for="ch-sd">Storno najneskôr (dní pred koncertom)</label><input id="ch-sd" type="number" min="0" max="365" name="chemlon[storno_days]" value="<?php echo esc_attr($m('_chemlon_rule_storno_days')); ?>" class="small-text"><br><span class="description">0 = až do začiatku podujatia.</span></p>
        <p><label for="ch-ft">Stornovací poplatok</label><select id="ch-ft" name="chemlon[fee_type]"><option value="">Podľa nastavení</option><option value="none"<?php selected($fee, 'none'); ?>>Bez poplatku</option><option value="percent"<?php selected($fee, 'percent'); ?>>Percento z ceny</option><option value="fixed"<?php selected($fee, 'fixed'); ?>>Pevná suma za objednávku</option></select></p>
        <p><label for="ch-fv">Výška poplatku (% alebo €)</label><input id="ch-fv" name="chemlon[fee_value]" value="<?php echo esc_attr($fee === 'fixed' ? number_format((int)$feeValue / 100, 2, ',', '') : $feeValue); ?>" class="small-text" inputmode="decimal"></p>
        <p><label for="ch-vat">Sadzba DPH na vstupné</label><select id="ch-vat" name="chemlon[vat]"><?php foreach (['0' => 'Nie sme platitelia DPH', '5' => '5 %', '19' => '19 %', '23' => '23 %'] as $k => $l): ?><option value="<?php echo esc_attr($k); ?>"<?php selected($m('_chemlon_vat_rate') ?: '0', $k); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select></p>
      </div>
    </details>
    <?php
    echo '</div>';
}

function chemlon_prices_box(WP_Post $post): void
{
    $types = chemlon_ticket_types($post->ID, false);
    ?>
    <p class="description">Zákazník si pri každom mieste vyberie druh vstupenky. Zmena ceny platí len pre nové objednávky. Druh, ktorý už niekto kúpil, sa pri zmazaní len skryje. Vstupenka za 0 € (napr. čestná) sa dá objednať aj bez platby.</p>
    <table class="widefat chemlon-prices">
      <thead><tr><th>Názov</th><th>Cena (€)</th><th>Poznámka pre zákazníka</th><th>Po anglicky (názov / poznámka)</th><th>Poradie</th><th>Predáva sa</th><th>Zmazať</th></tr></thead>
      <tbody>
      <?php foreach ($types as $t): $k = (int)$t['id']; ?>
        <tr>
          <td><input name="chemlon_types[<?php echo $k; ?>][name]" value="<?php echo esc_attr($t['name']); ?>" aria-label="Názov"></td>
          <td><input name="chemlon_types[<?php echo $k; ?>][price]" value="<?php echo esc_attr(number_format((int)$t['price_cents'] / 100, 2, ',', '')); ?>" class="small-text" inputmode="decimal" aria-label="Cena"></td>
          <td><input name="chemlon_types[<?php echo $k; ?>][note]" value="<?php echo esc_attr($t['note']); ?>" placeholder="napr. do 15 rokov" aria-label="Poznámka"></td>
          <td><input name="chemlon_types[<?php echo $k; ?>][name_en]" value="<?php echo esc_attr($t['name_en']); ?>" placeholder="Adult" aria-label="Názov po anglicky"> <input name="chemlon_types[<?php echo $k; ?>][note_en]" value="<?php echo esc_attr($t['note_en']); ?>" placeholder="up to 15 years" aria-label="Poznámka po anglicky"></td>
          <td><input type="number" name="chemlon_types[<?php echo $k; ?>][sort]" value="<?php echo (int)$t['sort']; ?>" class="tiny-text" aria-label="Poradie"></td>
          <td><input type="checkbox" name="chemlon_types[<?php echo $k; ?>][active]" value="1"<?php checked((int)$t['active'], 1); ?> aria-label="Predáva sa"></td>
          <td><input type="checkbox" name="chemlon_types[<?php echo $k; ?>][delete]" value="1" aria-label="Zmazať"></td>
        </tr>
      <?php endforeach; ?>
        <tr class="chemlon-new-row">
          <td><input name="chemlon_types[new][name]" placeholder="+ nový druh, napr. Dospelí" aria-label="Nový druh – názov"></td>
          <td><input name="chemlon_types[new][price]" class="small-text" inputmode="decimal" placeholder="0,00" aria-label="Cena"></td>
          <td><input name="chemlon_types[new][note]" aria-label="Poznámka"></td>
          <td><input name="chemlon_types[new][name_en]" placeholder="Adult" aria-label="Názov po anglicky"> <input name="chemlon_types[new][note_en]" aria-label="Poznámka po anglicky"></td>
          <td><input type="number" name="chemlon_types[new][sort]" value="<?php echo count($types); ?>" class="tiny-text" aria-label="Poradie"></td>
          <td><input type="checkbox" name="chemlon_types[new][active]" value="1" checked aria-label="Predáva sa"></td>
          <td></td>
        </tr>
      </tbody>
    </table>
    <?php
}

function chemlon_sale_box(WP_Post $post): void
{
    $c = chemlon_concert($post->ID);
    if (!$c || $c['mode'] !== 'sale') {
        echo '<p class="description">Predaj sa zapne pri druhu podujatia „Náš koncert … predaj vstupeniek“.</p>';
        return;
    }
    $counts = chemlon_seat_counts($post->ID, true);
    $problem = chemlon_sale_problem($c);
    echo '<p>' . ($problem ? '<span class="dashicons dashicons-clock" aria-hidden="true"></span> ' . esc_html($problem) : '<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> <strong>Predaj beží.</strong>') . '</p>';
    printf('<p>Predané cez web: <strong>%d</strong><br>Čaká na platbu: %d<br>Mimo webu: %d<br>Voľné: <strong>%d</strong></p>', $counts['sold'], $counts['held'], $counts['offline'], $counts['free']);
    printf('<p><a class="button" href="%s">Sedadlá</a> <a class="button" href="%s">Prehľad predaja</a></p>', esc_url(chemlon_admin_url('chemlon-seats', ['koncert' => $post->ID])), esc_url(chemlon_admin_url('chemlon-seats', ['koncert' => $post->ID, 'prehlad' => 1])));
}

add_action('save_post_chemlon_koncert', function (int $postId, WP_Post $post): void {
    global $wpdb;
    if (!isset($_POST['chemlon_concert_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['chemlon_concert_nonce'])), 'chemlon_concert_meta')) {
        return;
    }
    if (wp_is_post_revision($postId) || wp_is_post_autosave($postId) || !current_user_can('edit_post', $postId)) {
        return;
    }
    $in = isset($_POST['chemlon']) && is_array($_POST['chemlon']) ? wp_unslash($_POST['chemlon']) : [];
    $s = fn(string $k) => isset($in[$k]) && is_string($in[$k]) ? sanitize_text_field($in[$k]) : '';
    update_post_meta($postId, '_chemlon_venue', mb_substr($s('venue'), 0, 200));
    update_post_meta($postId, '_chemlon_performers', mb_substr($s('performers'), 0, 300));
    if (chemlon_original($postId) !== $postId) {
        return; // A translation: the rest belongs to the original.
    }
    $starts = chemlon_from_dt_local($s('starts_at'));
    if ($starts) {
        update_post_meta($postId, '_chemlon_starts_at', $starts);
    }
    update_post_meta($postId, '_chemlon_mode', $s('mode') === 'sale' ? 'sale' : 'info');
    update_post_meta($postId, '_chemlon_info_url', esc_url_raw($s('info_url')));
    update_post_meta($postId, '_chemlon_sale_from', chemlon_from_dt_local($s('sale_from')) ?? '');
    update_post_meta($postId, '_chemlon_sale_until', chemlon_from_dt_local($s('sale_until')) ?? '');
    update_post_meta($postId, '_chemlon_rule_pay_limit', $s('pay_limit') === '' ? 0 : max(30, min(1440, (int)$s('pay_limit'))));
    update_post_meta($postId, '_chemlon_rule_max', $s('max') === '' ? 0 : max(1, min(50, (int)$s('max'))));
    update_post_meta($postId, '_chemlon_rule_storno_days', $s('storno_days') === '' ? '' : (string)max(0, min(365, (int)$s('storno_days'))));
    $feeType = in_array($s('fee_type'), ['none', 'percent', 'fixed'], true) ? $s('fee_type') : '';
    update_post_meta($postId, '_chemlon_rule_fee_type', $feeType);
    update_post_meta($postId, '_chemlon_rule_fee_value', $feeType === 'fixed' ? chemlon_parse_money($s('fee_value')) : max(0, min(100, (int)$s('fee_value'))));
    update_post_meta($postId, '_chemlon_vat_rate', in_array((int)$s('vat'), [0, 5, 19, 23], true) ? (int)$s('vat') : 0);
    if (get_post_meta($postId, '_chemlon_cancelled', true) === '') {
        update_post_meta($postId, '_chemlon_cancelled', 0);
    }

    // Ticket prices
    $types = isset($_POST['chemlon_types']) && is_array($_POST['chemlon_types']) ? wp_unslash($_POST['chemlon_types']) : [];
    $table = chemlon_table('ticket_types');
    $items = chemlon_table('order_items');
    foreach ($types as $key => $t) {
        if (!is_array($t)) {
            continue;
        }
        $row = [
            'name' => mb_substr(sanitize_text_field($t['name'] ?? ''), 0, 120),
            'name_en' => mb_substr(sanitize_text_field($t['name_en'] ?? ''), 0, 120),
            'note' => mb_substr(sanitize_text_field($t['note'] ?? ''), 0, 200),
            'note_en' => mb_substr(sanitize_text_field($t['note_en'] ?? ''), 0, 200),
            'price_cents' => max(0, chemlon_parse_money((string)($t['price'] ?? '0'))),
            'sort' => (int)($t['sort'] ?? 0),
            'active' => empty($t['active']) ? 0 : 1,
        ];
        if ($key === 'new') {
            if ($row['name'] !== '') {
                $wpdb->insert($table, $row + ['concert_id' => $postId]);
            }
            continue;
        }
        $id = (int)$key;
        if (!empty($t['delete'])) {
            $used = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $items WHERE type_id = %d", $id));
            $used ? $wpdb->update($table, ['active' => 0], ['id' => $id, 'concert_id' => $postId]) : $wpdb->delete($table, ['id' => $id, 'concert_id' => $postId]);
            continue;
        }
        if ($row['name'] !== '') {
            $wpdb->update($table, $row, ['id' => $id, 'concert_id' => $postId]);
        }
    }
    chemlon_mirror_concert_meta($postId);
    chemlon_audit('concert.save', get_the_title($postId));
}, 10, 2);

/* ---------- List of performances: date, venue and sale in columns, sorted by date ---------- */

add_filter('manage_chemlon_koncert_posts_columns', function (array $cols): array {
    $new = [];
    foreach ($cols as $k => $v) {
        $new[$k] = $v;
        if ($k === 'title') {
            $new['chemlon_when'] = 'Termín';
            $new['chemlon_sale'] = 'Predaj';
        }
    }
    unset($new['date']);
    return $new;
});

add_action('manage_chemlon_koncert_posts_custom_column', function (string $col, int $postId): void {
    $c = chemlon_concert($postId);
    if (!$c) {
        return;
    }
    if ($col === 'chemlon_when') {
        echo esc_html(chemlon_date($c['starts_at'])) . '<br><span class="description">' . esc_html($c['venue']) . '</span>';
    }
    if ($col === 'chemlon_sale') {
        if ($c['status'] === 'cancelled') {
            echo '<strong>zrušené</strong>';
        } elseif ($c['mode'] !== 'sale') {
            echo 'len informácia';
        } else {
            $counts = chemlon_seat_counts((int)$c['id'], true);
            printf('<a href="%s">predané %d, voľné %d</a>', esc_url(chemlon_admin_url('chemlon-seats', ['koncert' => $c['id']])), $counts['sold'] + $counts['offline'], $counts['free']);
        }
    }
}, 10, 2);

add_action('pre_get_posts', function (WP_Query $q): void {
    if (is_admin() && $q->is_main_query() && $q->get('post_type') === 'chemlon_koncert' && !$q->get('orderby')) {
        // Concerts without a date yet stay in the list (NOT EXISTS), the rest by date, newest first.
        $q->set('meta_query', ['relation' => 'OR', 'when' => ['key' => '_chemlon_starts_at', 'compare' => 'EXISTS'], ['key' => '_chemlon_starts_at', 'compare' => 'NOT EXISTS']]);
        $q->set('orderby', 'when');
        $q->set('order', 'DESC');
    }
});
