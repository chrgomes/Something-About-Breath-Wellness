<?php
/** @var string $subject @var string $bodyHtml @var ?string $ctaLabel @var ?string $ctaUrl @var array $vars */
$accent = preg_match('/^#[0-9a-f]{6}$/i', setting('email_accent_color')) ? setting('email_accent_color') : '#b0109f';
$logo = media_url((int) setting('logo_id')) ?: '/assets/images/brand/logo.png';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title><?= e($subject) ?></title>
</head>
<body style="margin:0;padding:0;background:#f6f0e8;font-family:Georgia,'Times New Roman',serif;color:#1c191c;">
<div style="display:none;max-height:0;overflow:hidden;"><?= e($subject) ?></div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6f0e8;">
<tr><td align="center" style="padding:32px 16px;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;">
    <tr><td align="center" style="padding:0 0 24px;">
      <?php if ($logo): ?>
        <img src="<?= e(absolute_url($logo)) ?>" alt="<?= e($vars['business_name']) ?>" width="200" style="width:200px;max-width:60%;height:auto;border:0;">
      <?php else: ?>
        <span style="font-size:24px;letter-spacing:.5px;color:#1c191c;"><?= e($vars['business_name']) ?></span>
      <?php endif; ?>
    </td></tr>
    <tr><td style="background:#fffdf8;border-radius:16px;padding:36px 32px;border:1px solid #e6dfd2;">
      <h1 style="margin:0 0 20px;font-size:24px;line-height:1.3;font-weight:normal;color:#1c191c;"><?= e($subject) ?></h1>
      <div style="font-family:Helvetica,Arial,sans-serif;font-size:16px;line-height:1.6;color:#3a3338;">
        <?= str_replace('<p>', '<p style="margin:0 0 16px;">', $bodyHtml) ?>
      </div>
      <?php if ($ctaUrl && $ctaLabel): ?>
      <table role="presentation" cellpadding="0" cellspacing="0" style="margin:24px 0 8px;"><tr><td style="border-radius:999px;background:<?= e($accent) ?>;">
        <a href="<?= e($ctaUrl) ?>" style="display:inline-block;padding:14px 28px;font-family:Helvetica,Arial,sans-serif;font-size:15px;font-weight:bold;color:#ffffff;text-decoration:none;border-radius:999px;"><?= e($ctaLabel) ?></a>
      </td></tr></table>
      <?php endif; ?>
    </td></tr>
    <tr><td style="padding:24px 16px;text-align:center;font-family:Helvetica,Arial,sans-serif;font-size:13px;line-height:1.6;color:#6f6a60;">
      <strong style="color:#1c191c;"><?= e($vars['business_name']) ?></strong><br>
      <?php if ($vars['contact_email']): ?><a href="mailto:<?= e($vars['contact_email']) ?>" style="color:#6f6a60;"><?= e($vars['contact_email']) ?></a><?php endif; ?>
      <?php if ($vars['contact_phone']): ?> · <?= e($vars['contact_phone']) ?><?php endif; ?><br>
      <a href="<?= e($vars['website_url']) ?>" style="color:#6f6a60;"><?= e(preg_replace('#^https?://#', '', $vars['website_url'])) ?></a>
      <p style="margin:12px 0 0;"><?= e(setting('email_footer')) ?></p>
      <p style="margin:8px 0 0;font-size:12px;"><?= e(setting('policy_wellness_disclaimer')) ?></p>
    </td></tr>
  </table>
</td></tr>
</table>
</body>
</html>
