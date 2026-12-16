<?php
/** Order confirmation with tickets. @var array $order @var array $c @var array $items @var string $ticketsUrl @var string $orderUrl @var int $deadline @var string $fee @var string $format */
defined('ABSPATH') || exit;
$when = chemlon_date($c['starts_at'], true, true);
$dl = chemlon_date(chemlon_local($deadline));
$hi = $order['name'] !== '' ? sprintf(__('Dobrý deň, %s,', 'chemlon'), $order['name']) : __('Dobrý deň,', 'chemlon');
/* translators: %s: order number */
$thanks = sprintf(__('ďakujeme za nákup. Platba prebehla a objednávka %s je potvrdená.', 'chemlon'), $order['number']);
/* translators: 1: date, 2: fee */
$storno = sprintf(__('Objednávku môžete stornovať najneskôr do %1$s (%2$s).', 'chemlon'), $dl, $fee);
$law = __('Na vstupenky na podujatie v presne určenom čase sa podľa § 19 ods. 1 písm. l) zákona č. 108/2024 Z. z. nevzťahuje právo odstúpiť od zmluvy do 14 dní. Obchodné podmienky sú v prílohe tohto e-mailu.', 'chemlon');
$seller = sprintf('%s: %s, %s, %s %s%s', __('Predávajúci a usporiadateľ', 'chemlon'), chemlon_option('org_name'), chemlon_org('org_address'), __('IČO', 'chemlon'), chemlon_org('org_ico'), chemlon_option('contact_email') ? ', ' . chemlon_option('contact_email') : '');
$paidAt = chemlon_date((string)$order['paid_at']);
if ($format === 'text') {
    echo $hi . "\n\n" . $thanks . "\n\n" . $c['title'] . "\n" . $when . "\n" . $c['venue'] . "\n\n";
    echo __('Vstupenky (QR kódy) nájdete tu:', 'chemlon') . "\n" . $ticketsUrl . "\n\n";
    foreach ($items as $i) {
        echo '- ' . $i['label'] . ', ' . chemlon_type_label($i, 'type_name') . ', ' . chemlon_money((int)$i['price_cents']) . "\n";
    }
    if ((int)$order['discount_cents'] > 0) {
        echo __('Zľava', 'chemlon') . ' ' . $order['code'] . ': −' . chemlon_money((int)$order['discount_cents']) . "\n";
    }
    echo __('Zaplatené spolu', 'chemlon') . ': ' . chemlon_money((int)$order['total_cents']) . ', ' . $paidAt . "\n\n";
    echo $storno . "\n" . $orderUrl . "\n\n" . $law . "\n\n" . $seller . "\n\n" . __('Tešíme sa na vás!', 'chemlon') . "\n" . get_bloginfo('name');
    return;
}
?>
<p><?php echo esc_html($hi); ?></p>
<p><?php echo esc_html($thanks); ?></p>
<p style="font-size:20px;font-weight:700;margin:20px 0 4px;"><?php echo esc_html($c['title']); ?></p>
<p style="margin:0 0 16px;"><?php echo esc_html($when); ?><br><?php echo esc_html($c['venue']); ?></p>
<p style="margin:24px 0;"><a href="<?php echo esc_url($ticketsUrl); ?>" style="display:inline-block;background:#DE2410;color:#FFFFFF;text-decoration:none;padding:14px 24px;border-radius:999px;font-weight:700;"><?php esc_html_e('Zobraziť vstupenky s QR kódmi', 'chemlon'); ?></a></p>
<table role="presentation" width="100%" cellpadding="6" cellspacing="0" style="border-top:1px solid #DED4C7;font-size:15px;">
<?php foreach ($items as $i): ?><tr><td><?php echo esc_html($i['label']); ?></td><td><?php echo esc_html(chemlon_type_label($i, 'type_name')); ?></td><td align="right"><?php echo esc_html(chemlon_money((int)$i['price_cents'])); ?></td></tr><?php endforeach; ?>
<?php if ((int)$order['discount_cents'] > 0): ?><tr><td colspan="2"><?php esc_html_e('Zľava', 'chemlon'); ?> <?php echo esc_html($order['code']); ?></td><td align="right">−<?php echo esc_html(chemlon_money((int)$order['discount_cents'])); ?></td></tr><?php endif; ?>
<tr><td colspan="2" style="border-top:1px solid #DED4C7;"><strong><?php esc_html_e('Zaplatené spolu', 'chemlon'); ?></strong> (<?php echo esc_html($paidAt); ?>)</td><td align="right" style="border-top:1px solid #DED4C7;"><strong><?php echo esc_html(chemlon_money((int)$order['total_cents'])); ?></strong></td></tr>
</table>
<p><strong><?php esc_html_e('Storno', 'chemlon'); ?>:</strong> <?php echo esc_html($storno); ?> <a href="<?php echo esc_url($orderUrl); ?>" style="color:#0045A4;"><?php esc_html_e('Stránka objednávky', 'chemlon'); ?></a></p>
<p style="font-size:14px;color:#5B5148;"><?php echo esc_html($law); ?><br><?php echo esc_html($seller); ?></p>
<p><?php esc_html_e('Tešíme sa na vás!', 'chemlon'); ?><br><?php echo esc_html(get_bloginfo('name')); ?></p>
