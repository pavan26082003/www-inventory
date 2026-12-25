<?php
$company = isset($company_name) ? (string) $company_name : 'Procurement';
$poNo = isset($po_no) ? (string) $po_no : '';
$vendorName = isset($vendor_name) ? (string) $vendor_name : 'Vendor';
$amount = isset($amount) ? (float) $amount : 0;
$proforma = isset($proforma_invoice_no) ? (string) $proforma_invoice_no : '';
$submitUrl = isset($submit_url) ? (string) $submit_url : '#';
$error = isset($error_message) ? (string) $error_message : '';
$already = !empty($already_acknowledged);
$message = isset($message) ? (string) $message : 'Confirm you received this advance payment.';
$voucher = isset($receipt_voucher_no) ? (string) $receipt_voucher_no : '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acknowledge advance payment</title>
    <style>
        :root{--bg:#eef2f7;--card:#fff;--text:#0f172a;--muted:#64748b;--line:#e2e8f0;--brand:#25346f;--ok:#16a34a}
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;background:var(--bg);font-family:"Segoe UI",Arial,sans-serif;color:var(--text);padding:18px}
        .wrap{max-width:640px;margin:0 auto}
        .hero{background:linear-gradient(135deg,#0f172a,#1e293b);color:#fff;border-radius:14px 14px 0 0;padding:22px 24px}
        .hero span{display:block;font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:#94a3b8}
        .hero h1{margin:8px 0 0;font-size:24px;font-weight:650}
        .hero .amt{margin-top:14px;display:inline-block;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.12);border-radius:10px;padding:10px 14px}
        .hero .amt strong{display:block;font-size:22px;margin-top:2px}
        .card{background:var(--card);border:1px solid var(--line);border-top:0;border-radius:0 0 14px 14px;padding:22px 24px}
        .meta{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:0 0 16px}
        .meta div{border:1px solid var(--line);border-radius:8px;background:#f8fafc;padding:10px 12px}
        .meta span{display:block;font-size:10px;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);font-weight:700}
        .meta strong{display:block;margin-top:4px;font-size:13px}
        p{color:var(--muted);line-height:1.6;margin:0 0 16px}
        label{display:block;font-size:12px;font-weight:650;margin:0 0 6px;color:var(--text)}
        input{width:100%;border:1px solid var(--line);border-radius:8px;padding:11px 12px;font:inherit;margin:0 0 14px}
        .btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:12px 18px;border-radius:10px;border:0;background:var(--ok);color:#fff;font-weight:700;font-size:14px;cursor:pointer;width:100%}
        .btn:disabled{opacity:.65;cursor:default}
        .err{background:#fef2f2;border:1px solid #fecaca;color:#991b1b;border-radius:8px;padding:10px 12px;margin:0 0 14px;font-size:13px}
        .okbox{background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;border-radius:8px;padding:12px 14px;margin:0 0 8px}
        @media(max-width:560px){.meta{grid-template-columns:1fr}}
    </style>
</head>
<body>
<div class="wrap">
    <div class="hero">
        <span><?= esc($company); ?></span>
        <h1>Advance payment acknowledgement</h1>
        <div class="amt"><span style="font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:#94a3b8;">Amount paid</span><strong>₹<?= esc(number_format($amount, 2)); ?></strong></div>
    </div>
    <div class="card">
        <?php if ($error !== ''): ?><div class="err"><?= esc($error); ?></div><?php endif; ?>
        <div class="meta">
            <div><span>Purchase order</span><strong><?= esc($poNo !== '' ? $poNo : '—'); ?></strong></div>
            <div><span>Vendor</span><strong><?= esc($vendorName); ?></strong></div>
            <div><span>Proforma</span><strong><?= esc($proforma !== '' ? $proforma : '—'); ?></strong></div>
            <div><span>Status</span><strong><?= $already ? 'Already acknowledged' : 'Awaiting your confirmation'; ?></strong></div>
        </div>
        <?php if ($already): ?>
            <div class="okbox"><?= esc($message); ?></div>
            <p>You can close this window. Procurement has been updated.</p>
        <?php else: ?>
            <p><?= esc($message); ?> Confirming updates the advance payment status in procurement automatically.</p>
            <form method="post" action="<?= esc($submitUrl); ?>">
                <label for="receipt_voucher_no">Your receipt / voucher number (optional)</label>
                <input id="receipt_voucher_no" name="receipt_voucher_no" type="text" value="<?= esc($voucher); ?>" placeholder="e.g. RV-1024" autocomplete="off">
                <button class="btn" type="submit">Acknowledge payment received</button>
            </form>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
