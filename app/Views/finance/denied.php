<?php defined('SYSTEMPATH') || exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Finance access</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600&display=swap" rel="stylesheet">
  <style>
    body { margin: 0; font-family: Outfit, sans-serif; background: #111; color: #f5f5f5; }
    main { max-width: 520px; margin: 12vh auto; padding: 28px; border: 1px solid #333; background: #1a1a1a; }
    a { color: #f5f5f5; }
  </style>
</head>
<body>
  <main>
    <h1>Finance</h1>
    <p><?= esc($message ?? 'You do not have access to Finance.') ?></p>
    <p><a href="<?= esc(site_url('dashboard/applications')) ?>">Return to applications</a></p>
  </main>
</body>
</html>
