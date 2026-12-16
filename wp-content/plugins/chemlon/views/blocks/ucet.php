<?php
/** The customer's account: orders and sign-in. Accounts are ordinary WordPress users (subscribers). */
defined('ABSPATH') || exit;
if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST)) {
    echo '<p class="note">' . esc_html__('Tu sa zákazníkovi zobrazia jeho objednávky alebo prihlásenie.', 'chemlon') . '</p>';
    return;
}
echo chemlon_flashes();
$user = wp_get_current_user();
if (!$user->ID): ?>
  <div class="account-login panel">
    <h2 class="panel-title"><?php esc_html_e('Prihlásenie', 'chemlon'); ?></h2>
    <p><?php esc_html_e('Po prihlásení uvidíte všetky svoje objednávky a vstupenky. Nakupovať môžete aj bez účtu – odkaz na objednávku vám vždy príde e-mailom.', 'chemlon'); ?></p>
    <?php wp_login_form(['redirect' => chemlon_page_url('ucet'), 'label_username' => __('E-mail', 'chemlon'), 'label_password' => __('Heslo', 'chemlon'), 'label_remember' => __('Zapamätať si ma', 'chemlon'), 'label_log_in' => __('Prihlásiť sa', 'chemlon')]); ?>
    <p class="hint"><a href="<?php echo esc_url(wp_lostpassword_url(chemlon_page_url('ucet'))); ?>"><?php esc_html_e('Zabudli ste heslo?', 'chemlon'); ?></a>
      <?php if (get_option('users_can_register')): ?> · <a href="<?php echo esc_url(wp_registration_url()); ?>"><?php esc_html_e('Vytvoriť účet', 'chemlon'); ?></a><?php endif; ?></p>
  </div>
<?php return; endif;
$orders = chemlon_customer_orders($user);
?>
<div class="account">
  <p class="lead"><?php echo esc_html($user->display_name); ?> · <?php echo esc_html($user->user_email); ?></p>
  <h2 class="h3"><?php esc_html_e('Moje objednávky', 'chemlon'); ?></h2>
  <?php if (!$orders): ?>
    <p class="empty"><?php esc_html_e('Zatiaľ tu nie sú žiadne objednávky.', 'chemlon'); ?> <a href="<?php echo esc_url(chemlon_page_url('program')); ?>"><?php esc_html_e('Pozrite si program', 'chemlon'); ?></a>.</p>
  <?php else: ?>
    <ul class="order-list">
      <?php foreach ($orders as $o): $c = chemlon_concert(chemlon_tr((int)$o['concert_id'])); if (!$c) { continue; } ?>
        <li>
          <a class="order-row" href="<?php echo esc_url(chemlon_order_url($o)); ?>">
            <span class="order-row-main"><strong><?php echo esc_html($c['title']); ?></strong><span><?php echo esc_html(chemlon_date($c['starts_at'])); ?> · <?php echo esc_html($o['number']); ?></span></span>
            <span class="order-row-side"><?php echo chemlon_badge($o['status']); ?><span><?php echo esc_html(chemlon_money((int)$o['total_cents'])); ?></span></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
  <div class="actions">
    <a class="btn btn--ghost btn--small" href="<?php echo esc_url(wp_lostpassword_url(chemlon_page_url('ucet'))); ?>"><?php esc_html_e('Zmeniť heslo', 'chemlon'); ?></a>
    <a class="btn btn--ghost btn--small" href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>"><?php esc_html_e('Odhlásiť sa', 'chemlon'); ?></a>
  </div>
  <details class="panel">
    <summary class="panel-title"><?php esc_html_e('Zrušenie účtu', 'chemlon'); ?></summary>
    <p><?php esc_html_e('Pošleme vám e-mail na potvrdenie. Po potvrdení vymažeme váš účet a osobné údaje v objednávkach. Čísla objednávok a sumy musíme uchovať pre účtovníctvo.', 'chemlon'); ?></p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
      <input type="hidden" name="action" value="chemlon_erase_request">

      <?php echo chemlon_lang_field(); ?>
      <?php wp_nonce_field('chemlon_erase_request'); ?>
      <button class="btn btn--danger btn--small" type="submit"><?php esc_html_e('Požiadať o vymazanie údajov', 'chemlon'); ?></button>
    </form>
  </details>
</div>
