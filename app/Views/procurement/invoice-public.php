<?php
$po = isset($po) && is_array($po) ? $po : array();
$invoiceType = isset($invoice_type) ? (string) $invoice_type : 'final';
$old = isset($old) && is_array($old) ? $old : array();
$errorMessage = isset($error_message) ? (string) $error_message : '';
$tokenValue = '';
if (isset($token) && is_array($token) && isset($token['token'])) {
    $tokenValue = (string) $token['token'];
} elseif (isset($token) && is_string($token)) {
    $tokenValue = $token;
}
$submitUrl = site_url('procurement/invoice/public/' . rawurlencode($tokenValue));
function proc_public_invoice_old($old, $key, $default = '') { return isset($old[$key]) ? $old[$key] : $default; }
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Upload Vendor Invoice</title>
    <style>
        :root{--bg:#f6f7fb;--card:#ffffff;--text:#111827;--muted:#6b7280;--line:#e5e7eb;--brand:#111827;--brand-contrast:#ffffff;--danger:#b91c1c;--shadow:0 18px 42px rgba(15,23,42,.10)}
        *{box-sizing:border-box}body{margin:0;min-height:100vh;background:var(--bg);font-family:Arial,Helvetica,sans-serif;color:var(--text);display:grid;place-items:center;padding:18px}.wrap{width:min(760px,100%);display:grid;gap:14px}.card{background:var(--card);border:1px solid var(--line);border-radius:8px;box-shadow:var(--shadow);padding:18px}.head h1{margin:0;font-size:24px;line-height:1.25}.head p{margin:8px 0 0;color:var(--muted);line-height:1.6}.summary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}.box{border:1px solid var(--line);border-radius:6px;padding:10px;color:var(--muted);font-size:12px;min-width:0}.box strong{display:block;color:var(--text);font-size:14px;margin-top:4px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.form{display:grid;gap:12px}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}label{display:grid;gap:6px;color:var(--muted);font-size:13px;font-weight:600}input,select,textarea{width:100%;border:1px solid var(--line);border-radius:6px;padding:10px 11px;font:inherit;color:var(--text);background:var(--card)}textarea{min-height:80px;resize:vertical}.btn{border:1px solid var(--brand);background:var(--brand);color:var(--brand-contrast);border-radius:6px;padding:11px 14px;font-weight:700;cursor:pointer}.alert{border:1px solid color-mix(in srgb,var(--danger) 30%,var(--line));background:color-mix(in srgb,var(--danger) 8%,var(--card));color:var(--danger);border-radius:6px;padding:10px;line-height:1.5}.note{color:var(--muted);font-size:12px;line-height:1.6}@media(max-width:720px){.summary,.grid{grid-template-columns:1fr}}
    </style>
</head>
<body>
    <main class="wrap">
        <section class="card head">
            <h1>Upload <?= esc(ucfirst($invoiceType)); ?> Invoice</h1>
            <p>Please upload a clear invoice copy and enter the invoice details. Unclear or incomplete invoices may be returned for correction.</p>
        </section>

        <section class="card summary">
            <div class="box">PO Number<strong><?= esc($po['po_no'] ?? ''); ?></strong></div>
            <div class="box">Vendor<strong><?= esc($po['vendor_name'] ?? ''); ?></strong></div>
            <div class="box">PO Amount<strong>₹<?= number_format((float) ($po['total_amount'] ?? 0), 2); ?></strong></div>
        </section>

        <section class="card">
            <?php if ($errorMessage !== ''): ?>
                <div class="alert"><?= esc($errorMessage); ?></div>
                <br>
            <?php endif; ?>
            <form class="form" method="post" enctype="multipart/form-data" action="<?= esc($submitUrl, 'attr'); ?>">
                <input type="hidden" name="invoice_type" value="<?= esc($invoiceType, 'attr'); ?>">
                <div class="grid">
                    <label>Invoice Number
                        <input type="text" name="invoice_no" value="<?= esc(proc_public_invoice_old($old, 'invoice_no'), 'attr'); ?>" required>
                    </label>
                    <label>Invoice Date
                        <input type="date" name="invoice_date" value="<?= esc(proc_public_invoice_old($old, 'invoice_date', date('Y-m-d')), 'attr'); ?>" required>
                    </label>
                    <label>Taxable Amount
                        <input type="number" step="0.01" min="0" name="subtotal_amount" value="<?= esc(proc_public_invoice_old($old, 'subtotal_amount'), 'attr'); ?>">
                    </label>
                    <label>Tax Amount
                        <input type="number" step="0.01" min="0" name="tax_amount" value="<?= esc(proc_public_invoice_old($old, 'tax_amount'), 'attr'); ?>">
                    </label>
                    <label>Total Amount
                        <input type="number" step="0.01" min="0" name="total_amount" value="<?= esc(proc_public_invoice_old($old, 'total_amount'), 'attr'); ?>" required>
                    </label>
                    <label>Document Quality
                        <select name="document_quality" required>
                            <option value="clear">Clear</option>
                            <option value="partially_readable">Partially readable</option>
                        </select>
                    </label>
                    <label>GRN / Delivery Reference
                        <input type="text" name="grn_reference" value="<?= esc(proc_public_invoice_old($old, 'grn_reference'), 'attr'); ?>">
                    </label>
                    <label>Invoice File
                        <input type="file" name="invoice_file" accept=".pdf,.jpg,.jpeg,.png,.webp,.xls,.xlsx" required>
                    </label>
                </div>
                <label>Remarks
                    <textarea name="remarks"><?= esc(proc_public_invoice_old($old, 'remarks')); ?></textarea>
                </label>
                <button class="btn" type="submit">Submit Invoice</button>
                <p class="note">Accepted file types: PDF, JPG, PNG, WEBP, XLS and XLSX. Maximum size: 10 MB.</p>
            </form>
        </section>
    </main>
</body>
</html>
