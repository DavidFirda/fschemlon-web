<?php
/** Complaint form. */
defined('ABSPATH') || exit;
if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST)) {
    echo '<p class="note">' . esc_html__('Tu sa zobrazí formulár na reklamáciu.', 'chemlon') . '</p>';
    return;
}
$key = isset($_GET['formular']) ? sanitize_key(wp_unslash($_GET['formular'])) : '';
$saved = $key !== '' ? get_transient('chemlon_rf_' . $key) : null;
$errors = $saved['errors'] ?? [];
$v = ($saved['values'] ?? []) + ['name' => '', 'email' => '', 'order_number' => '', 'message' => ''];
$user = wp_get_current_user();
if ($user->ID && $v['email'] === '') {
    $v['email'] = $user->user_email;
    $v['name'] = $user->display_name;
}
$err = fn(string $k) => isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="f-' . $k . '-e"' : '';
$msg = fn(string $k) => isset($errors[$k]) ? '<p class="field-error" id="f-' . esc_attr($k) . '-e">' . esc_html($errors[$k]) . '</p>' : '';
?>
<div id="reklamacia">
<?php echo chemlon_flashes(); ?>
<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="form" novalidate>
  <input type="hidden" name="action" value="chemlon_complaint">

  <?php echo chemlon_lang_field(); ?>
  <?php wp_nonce_field('chemlon_complaint'); ?>
  <div class="hp" aria-hidden="true"><label><?php esc_html_e('Nevypĺňajte', 'chemlon'); ?> <input name="website" tabindex="-1" autocomplete="off"></label></div>
  <div class="field<?php echo isset($errors['name']) ? ' field--error' : ''; ?>"><label for="f-name"><?php esc_html_e('Meno a priezvisko', 'chemlon'); ?></label><input id="f-name" name="name" value="<?php echo esc_attr($v['name']); ?>" autocomplete="name"<?php echo $err('name'); ?>><?php echo $msg('name'); ?></div>
  <div class="field<?php echo isset($errors['email']) ? ' field--error' : ''; ?>"><label for="f-email"><?php esc_html_e('E-mail', 'chemlon'); ?></label><input id="f-email" name="email" type="email" value="<?php echo esc_attr($v['email']); ?>" autocomplete="email"<?php echo $err('email'); ?>><?php echo $msg('email'); ?></div>
  <div class="field"><label for="f-order_number"><?php esc_html_e('Číslo objednávky (ak ho máte)', 'chemlon'); ?></label><input id="f-order_number" name="order_number" value="<?php echo esc_attr($v['order_number']); ?>" placeholder="FS000123"></div>
  <div class="field<?php echo isset($errors['message']) ? ' field--error' : ''; ?>"><label for="f-message"><?php esc_html_e('Čo reklamujete', 'chemlon'); ?></label><textarea id="f-message" name="message" rows="6" required<?php echo $err('message'); ?>><?php echo esc_textarea($v['message']); ?></textarea><?php echo $msg('message'); ?></div>
  <p class="hint"><?php esc_html_e('Údaje použijeme len na vybavenie reklamácie.', 'chemlon'); ?> <a href="<?php echo esc_url(get_privacy_policy_url() ?: chemlon_page_url('gdpr')); ?>"><?php esc_html_e('Ochrana osobných údajov', 'chemlon'); ?></a></p>
  <button class="btn btn--primary" type="submit"><?php esc_html_e('Odoslať reklamáciu', 'chemlon'); ?></button>
</form>
</div>
