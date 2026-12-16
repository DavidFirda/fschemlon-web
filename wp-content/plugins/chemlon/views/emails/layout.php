<?php
/** E-mail frame. @var string $body HTML  @var string $subject */
defined('ABSPATH') || exit;
$site = get_bloginfo('name');
?><!doctype html>
<html lang="<?php echo esc_attr(chemlon_lang()); ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title><?php echo esc_html($subject); ?></title></head>
<body style="margin:0;padding:0;background:#FBF7F0;font-family:-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1A1D2E;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FBF7F0;padding:24px 12px;"><tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#FFFFFF;border-radius:14px;border:1px solid #E5DACB;">
<tr><td style="height:8px;background:#0045A4;border-radius:14px 14px 0 0;"></td></tr>
<tr><td style="padding:28px 28px 8px;font-size:22px;font-weight:700;color:#0045A4;font-family:Georgia,'Times New Roman',serif;"><?php echo esc_html($site); ?></td></tr>
<tr><td style="padding:8px 28px 28px;font-size:16px;line-height:1.6;"><?php echo $body; // Built by the templates from escaped values. ?></td></tr>
</table>
<p style="font-size:13px;color:#545A72;margin:16px 0 0;"><?php echo esc_html(chemlon_option('org_name')); ?> · <?php echo esc_html(chemlon_org('org_address')); ?> · <?php esc_html_e('IČO', 'chemlon'); ?> <?php echo esc_html(chemlon_org('org_ico')); ?></p>
</td></tr></table>
</body></html>
