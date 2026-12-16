<?php
/** Checkout: the held seats, ticket types, discount code, customer details, consent and payment. */
defined('ABSPATH') || exit;
if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST)) {
    echo '<p class="note">' . esc_html__('Tu sa zákazníkovi zobrazí pokladňa s vybranými miestami.', 'chemlon') . '</p>';
    return;
}
chemlon_expire_stale();
$order = chemlon_current_hold();
if (!$order) {
    echo chemlon_flashes();
    echo '<div class="panel"><p>' . esc_html__('Čas na dokončenie objednávky vypršal alebo ste ešte nevybrali miesta. Vyberte ich, prosím, znova.', 'chemlon') . '</p><p><a class="btn btn--primary" href="' . esc_url(chemlon_page_url('program')) . '">' . esc_html__('Program a vstupenky', 'chemlon') . '</a></p></div>';
    return;
}
$c = chemlon_concert(chemlon_tr((int)$order['concert_id']));
$items = chemlon_order_items((int)$order['id']);
$types = chemlon_ticket_types((int)$order['concert_id']);
$user = wp_get_current_user();
$saved = get_transient('chemlon_co_' . $order['id']) ?: [];
delete_transient('chemlon_co_' . $order['id']);
$errors = $saved['errors'] ?? [];
$v = ($saved['values'] ?? []) + [
    'name' => $order['name'] ?: ($user->ID ? trim($user->first_name . ' ' . $user->last_name) : ''),
    'email' => $order['email'] ?: ($user->ID ? $user->user_email : ''),
    'phone' => $order['phone'],
    'code' => $order['code'],
];
$expires = chemlon_ts($order['expires_at']);
$deadline = chemlon_storno_deadline($c);
$field = function (string $name, string $label, string $type = 'text', array $o = []) use ($v, $errors): string {
    $id = 'f-' . $name;
    $err = $errors[$name] ?? null;
    $out = '<div class="field' . ($err ? ' field--error' : '') . '"><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label>';
    $out .= '<input id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" type="' . esc_attr($type) . '" value="' . esc_attr((string)($v[$name] ?? '')) . '"';
    foreach (['autocomplete', 'inputmode'] as $k) {
        if (!empty($o[$k])) {
            $out .= ' ' . $k . '="' . esc_attr($o[$k]) . '"';
        }
    }
    if (!empty($o['readonly'])) {
        $out .= ' readonly';
    }
    $out .= $err ? ' aria-invalid="true" aria-describedby="' . esc_attr($id) . '-e"' : (!empty($o['hint']) ? ' aria-describedby="' . esc_attr($id) . '-h"' : '');
    $out .= '>';
    if (!empty($o['hint'])) {
        $out .= '<small class="hint" id="' . esc_attr($id) . '-h">' . esc_html($o['hint']) . '</small>';
    }
    if ($err) {
        $out .= '<p class="field-error" id="' . esc_attr($id) . '-e">' . esc_html($err) . '</p>';
    }
    return $out . '</div>';
};
?>
<div class="checkout-wrap" id="pokladna">
  <p class="checkout-concert"><a href="<?php echo esc_url($c['url']); ?>"><?php echo esc_html($c['title']); ?></a> · <?php echo esc_html(chemlon_date($c['starts_at'])); ?></p>
  <p class="timer" id="timer" data-expires="<?php echo (int)$expires; ?>" data-now="<?php echo (int)time(); ?>" role="timer" aria-live="off">
    <?php esc_html_e('Miesta sú pre vás rezervované ešte', 'chemlon'); ?> <strong id="timer-left"><?php echo esc_html(gmdate('H:i:s', max(0, $expires - time()))); ?></strong>.
  </p>
  <?php echo chemlon_flashes(); ?>
  <?php if (!empty($errors['payment'])): ?><p class="alert alert--error"><?php echo esc_html($errors['payment']); ?></p><?php endif; ?>
  <?php if (!empty($errors['account'])): ?><p class="alert alert--error"><?php echo esc_html($errors['account']); ?></p><?php endif; ?>

  <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="form checkout" novalidate>
    <input type="hidden" name="action" value="chemlon_checkout">

    <?php echo chemlon_lang_field(); ?>
    <?php wp_nonce_field('chemlon_checkout'); ?>
    <fieldset class="panel">
      <legend class="panel-title"><?php esc_html_e('Vstupenky', 'chemlon'); ?></legend>
      <ul class="ticket-lines">
        <?php foreach ($items as $i): ?>
          <li class="ticket-line">
            <span class="ticket-seat"><?php echo esc_html($i['label']); ?></span>
            <?php if (count($types) > 1): ?>
              <label class="sr-only" for="t-<?php echo (int)$i['id']; ?>"><?php echo esc_html(sprintf(__('Druh vstupenky pre %s', 'chemlon'), $i['label'])); ?></label>
              <select id="t-<?php echo (int)$i['id']; ?>" name="type[<?php echo (int)$i['id']; ?>]" class="ticket-type">
                <?php foreach ($types as $t): ?><option value="<?php echo (int)$t['id']; ?>"<?php selected((int)$t['id'], (int)$i['type_id']); ?>><?php echo esc_html(chemlon_type_label($t) . ' – ' . chemlon_money((int)$t['price_cents'])); ?></option><?php endforeach; ?>
              </select>
            <?php else: ?>
              <input type="hidden" name="type[<?php echo (int)$i['id']; ?>]" value="<?php echo (int)$i['type_id']; ?>">
              <span><?php echo esc_html(chemlon_type_label($i, 'type_name')); ?></span>
            <?php endif; ?>
            <span class="ticket-price"><?php echo esc_html(chemlon_money((int)$i['price_cents'])); ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php foreach ($types as $t): if (chemlon_type_label($t, 'note') !== ''): ?><p class="hint"><?php echo esc_html(chemlon_type_label($t) . ': ' . chemlon_type_label($t, 'note')); ?></p><?php endif; endforeach; ?>
      <div class="code-row<?php echo isset($errors['code']) ? ' field--error' : ''; ?>">
        <div class="field">
          <label for="f-code"><?php esc_html_e('Zľavový kód', 'chemlon'); ?></label>
          <input id="f-code" name="code" value="<?php echo esc_attr($v['code']); ?>" autocomplete="off"<?php echo isset($errors['code']) ? ' aria-invalid="true" aria-describedby="f-code-e"' : ''; ?>>
        </div>
        <button class="btn btn--ghost" type="submit" name="do" value="code" formnovalidate><?php esc_html_e('Uplatniť', 'chemlon'); ?></button>
        <?php if (isset($errors['code'])): ?><p class="field-error" id="f-code-e"><?php echo esc_html($errors['code']); ?></p><?php endif; ?>
      </div>
      <dl class="totals">
        <div><dt><?php esc_html_e('Medzisúčet', 'chemlon'); ?></dt><dd><?php echo esc_html(chemlon_money((int)$order['subtotal_cents'])); ?></dd></div>
        <?php if ((int)$order['discount_cents'] > 0): ?><div><dt><?php esc_html_e('Zľava', 'chemlon'); ?> <?php echo esc_html($order['code']); ?></dt><dd>−<?php echo esc_html(chemlon_money((int)$order['discount_cents'])); ?></dd></div><?php endif; ?>
        <div class="total"><dt><?php esc_html_e('Spolu na úhradu', 'chemlon'); ?></dt><dd><?php echo esc_html(chemlon_money((int)$order['total_cents'])); ?></dd></div>
      </dl>
    </fieldset>

    <fieldset class="panel">
      <legend class="panel-title"><?php esc_html_e('Vaše údaje', 'chemlon'); ?></legend>
      <?php if ($user->ID): ?>
        <p class="hint"><?php printf(esc_html__('Nakupujete ako %s. Vstupenky nájdete aj vo svojom účte.', 'chemlon'), '<strong>' . esc_html($user->user_email) . '</strong>'); ?></p>
      <?php else: ?>
        <p class="hint"><?php esc_html_e('Nakupujete bez registrácie. Vstupenky a odkaz na správu objednávky pošleme na e-mail.', 'chemlon'); ?>
          <?php esc_html_e('Máte účet?', 'chemlon'); ?> <a href="<?php echo esc_url(wp_login_url(chemlon_page_url('pokladna'))); ?>"><?php esc_html_e('Prihláste sa', 'chemlon'); ?></a>.</p>
      <?php endif; ?>
      <?php echo $field('name', __('Meno a priezvisko', 'chemlon'), 'text', ['autocomplete' => 'name']); ?>
      <?php echo $field('email', __('E-mail', 'chemlon'), 'email', ['autocomplete' => 'email', 'readonly' => (bool)$user->ID, 'hint' => __('Sem pošleme vstupenky.', 'chemlon')]); ?>
      <?php echo $field('phone', __('Telefón (nepovinný)', 'chemlon'), 'tel', ['autocomplete' => 'tel', 'hint' => __('Len ak by sme vás potrebovali kontaktovať pri zmene podujatia.', 'chemlon')]); ?>
    </fieldset>

    <div class="panel panel--info">
      <p><strong><?php esc_html_e('Storno', 'chemlon'); ?>:</strong> <?php echo esc_html(sprintf(__('objednávku môžete stornovať najneskôr do %1$s (%2$s). Potom storno nie je možné.', 'chemlon'), chemlon_date(chemlon_local($deadline)), chemlon_storno_fee_text($c))); ?></p>
      <p><strong><?php esc_html_e('Odstúpenie od zmluvy', 'chemlon'); ?>:</strong> <?php esc_html_e('na vstupenky na podujatie v presne určenom čase sa podľa § 19 ods. 1 písm. l) zákona č. 108/2024 Z. z. nevzťahuje právo odstúpiť od zmluvy do 14 dní.', 'chemlon'); ?></p>
    </div>

    <div class="field field--check<?php echo isset($errors['terms']) ? ' field--error' : ''; ?>">
      <input type="checkbox" id="f-terms" name="terms" value="1"<?php echo isset($errors['terms']) ? ' aria-invalid="true" aria-describedby="f-terms-e"' : ''; ?>>
      <label for="f-terms"><?php printf(
          /* translators: 1: link to the terms, 2: link to the privacy policy */
          esc_html__('Súhlasím s %1$s a beriem na vedomie %2$s.', 'chemlon'),
          '<a href="' . esc_url(chemlon_page_url('podmienky')) . '" target="_blank">' . esc_html__('obchodnými podmienkami', 'chemlon') . '</a>',
          '<a href="' . esc_url(get_privacy_policy_url() ?: chemlon_page_url('gdpr')) . '" target="_blank">' . esc_html__('spracúvanie osobných údajov', 'chemlon') . '</a>'
      ); ?></label>
      <?php if (isset($errors['terms'])): ?><p class="field-error" id="f-terms-e"><?php echo esc_html($errors['terms']); ?></p><?php endif; ?>
    </div>

    <div class="pay-row">
      <button class="btn btn--primary btn--large" type="submit" name="do" value="pay"><?php echo esc_html(sprintf(__('Objednať s povinnosťou platby %s', 'chemlon'), chemlon_money((int)$order['total_cents']))); ?></button>
      <p class="hint"><?php esc_html_e('Platba prebehne na zabezpečenej stránke platobnej brány. Údaje o karte k nám neprichádzajú.', 'chemlon'); ?></p>
    </div>
  </form>
  <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="cancel-form">
    <input type="hidden" name="action" value="chemlon_checkout_cancel">

    <?php echo chemlon_lang_field(); ?>
    <?php wp_nonce_field('chemlon_checkout_cancel'); ?>
    <button class="btn btn--link" type="submit"><?php esc_html_e('Zrušiť objednávku a uvoľniť miesta', 'chemlon'); ?></button>
  </form>
</div>
