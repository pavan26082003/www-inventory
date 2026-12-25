<?php
$form = isset($form) && is_array($form) ? $form : array();
$error = (string) ($error ?? '');
$done = !empty($done);
$thanks = (string) ($thanks ?? 'Thank you. Our team will contact you shortly.');
$code = (string) ($form['code'] ?? '');
$campaign = (string) ($form['campaign'] ?? '');
$theme = (string) ($form['theme'] ?? '');
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $campaign !== '' ? esc($campaign) : 'Contact us' ?></title>
  <link rel="stylesheet" href="<?= base_url('crm-sales-ui/assets/css/app.css') ?>">
  <style>
    body { margin: 0; background: var(--bg); color: var(--text); }
    .lead-wrap { max-width: 440px; margin: 32px auto; padding: 0 16px 40px; }
    .lead-wrap h1 { font-size: 22px; margin: 0 0 6px; }
    .lead-wrap .card { padding: 0; }
    .lead-wrap .card-b { padding: 18px; }
  </style>
</head>
<body>
  <div class="lead-wrap">
    <div class="card">
      <div class="card-b">
        <?php if ($done): ?>
          <h1>Thank you</h1>
          <p class="page-sub"><?= esc($thanks) ?></p>
        <?php elseif ($code === ''): ?>
          <h1>Link unavailable</h1>
          <p class="page-sub"><?= esc($error !== '' ? $error : 'This link is not valid.') ?></p>
        <?php else: ?>
          <?php if ($theme !== ''): ?><span class="chip"><?= esc($theme) ?></span><?php endif; ?>
          <h1><?= $campaign !== '' ? esc($campaign) : 'Interested in this?' ?></h1>
          <p class="page-sub">Tell us how we can contact you.</p>
          <?php if ($error !== ''): ?><p class="page-sub" style="color:var(--danger)"><?= esc($error) ?></p><?php endif; ?>
          <form method="post" action="<?= esc(site_url('l/' . $code)) ?>">
            <?= csrf_field() ?>
            <div class="field"><label>Name *</label><input class="input" name="name" required maxlength="120"></div>
            <div class="field"><label>Mobile number *</label><input class="input" name="phone" required inputmode="tel" maxlength="16"></div>
            <div class="field"><label>Email</label><input class="input" name="email" type="email" maxlength="160"></div>
            <div class="field"><label>Company</label><input class="input" name="company" maxlength="160"></div>
            <div class="field"><label>Requirement</label><textarea class="input" name="message" rows="3" maxlength="1000"></textarea></div>
            <button class="btn btn-primary" type="submit">Submit</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</body>
</html>
