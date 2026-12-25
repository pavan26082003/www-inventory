<?php
$title = isset($title) ? (string) $title : 'Purchase Order Updated';
$message = isset($message) ? (string) $message : 'Your response has been recorded.';
$poNo = isset($po_no) ? (string) $po_no : '';
$invoiceNo = isset($invoice_no) ? (string) $invoice_no : '';
$tone = isset($tone) ? (string) $tone : 'accept';
$accent = $tone === 'reject' ? '#b42318' : '#15803d';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title); ?></title>
    <style>
        :root{--bg:#f6f7fb;--card:#fff;--text:#111827;--muted:#6b7280;--line:#e5e7eb}
        body{margin:0;min-height:100vh;display:grid;place-items:center;background:var(--bg);font-family:Arial,Helvetica,sans-serif;color:var(--text);padding:18px}
        .card{width:min(560px,100%);background:var(--card);border:1px solid var(--line);border-radius:8px;padding:24px;text-align:center}
        .badge{width:54px;height:54px;border-radius:8px;background:color-mix(in srgb, <?= esc($accent, 'attr'); ?> 14%, var(--card));border:1px solid color-mix(in srgb, <?= esc($accent, 'attr'); ?> 35%, var(--line));margin:0 auto 14px}
        h1{margin:0;font-size:24px}p{color:var(--muted);line-height:1.6}.meta{margin-top:8px;font-size:13px;color:var(--text);font-weight:700}
    </style>
</head>
<body>
    <div class="card">
        <div class="badge"></div>
        <h1><?= esc($title); ?></h1>
        <?php if ($poNo !== ''): ?><div class="meta">PO: <?= esc($poNo); ?></div><?php endif; ?>
        <?php if ($invoiceNo !== ''): ?><div class="meta">Invoice: <?= esc($invoiceNo); ?></div><?php endif; ?>
        <p><?= esc($message); ?></p>
        <p>You can close this window.</p>
    </div>
</body>
</html>
