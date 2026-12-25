<?php
$po = isset($po) && is_array($po) ? $po : array();
$items = isset($po['items']) && is_array($po['items']) ? $po['items'] : array();
$token = isset($token) ? (string) $token : '';
$invoiceType = isset($invoice_type) ? (string) $invoice_type : 'advance';
$acceptStatus = isset($vendor_accept_status) ? strtolower((string) $vendor_accept_status) : 'pending';
$existingInvoice = isset($existing_invoice) && is_array($existing_invoice) ? $existing_invoice : array();
$old = isset($old) && is_array($old) ? $old : array();
$errorMessage = isset($error_message) ? (string) $error_message : '';
$submitUrl = isset($submit_url) ? (string) $submit_url : site_url('procurement/po/vendor/portal/' . rawurlencode($token));
$rejectUrl = isset($reject_url) ? (string) $reject_url : site_url('procurement/po/vendor/reject/' . rawurlencode($token));
$showInvoiceForm = empty($existingInvoice) && $acceptStatus !== 'rejected';
$alreadyAccepted = in_array($acceptStatus, array('accepted'), true);

if (!function_exists('po_portal_old')) {
    function po_portal_old($old, $key, $default = '')
    {
        return isset($old[$key]) ? $old[$key] : $default;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Purchase Order · <?= esc($po['po_no'] ?? 'PO'); ?></title>
    <script src="<?= base_url('assets/js/erp-dialog.js'); ?>?v=20260729"></script>
    <style>
        :root{--bg:#f5f7fb;--card:#fff;--text:#172033;--muted:#687386;--line:#dce3ec;--brand:#1f5eff;--brand-soft:#eef4ff;--danger:#b42318;--success:#15803d;--shadow:0 12px 28px rgba(20,32,50,.07)}
        *{box-sizing:border-box}body{margin:0;background:var(--bg);font-family:Arial,Helvetica,sans-serif;color:var(--text)}.wrap{max-width:920px;margin:0 auto;padding:18px;display:grid;gap:14px}.card{background:var(--card);border:1px solid var(--line);border-radius:8px;box-shadow:var(--shadow);padding:18px}.head h1{margin:0;font-size:24px;line-height:1.25}.head p{margin:8px 0 0;color:var(--muted);line-height:1.6}.summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}.box{border:1px solid var(--line);border-radius:6px;padding:10px;font-size:12px;color:var(--muted)}.box strong{display:block;color:var(--text);font-size:14px;margin-top:4px}.table-wrap{overflow:auto;border:1px solid var(--line);border-radius:6px}table{width:100%;border-collapse:collapse;font-size:13px}th,td{padding:10px;border-bottom:1px solid var(--line);text-align:left}th{background:#f8fafc;color:var(--muted);font-size:11px;text-transform:uppercase;letter-spacing:.04em}.num{text-align:right;white-space:nowrap}.section-title{margin:0 0 10px;font-size:16px}.form{display:grid;gap:12px}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}label{display:grid;gap:6px;color:var(--muted);font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.04em}input,select,textarea{width:100%;border:1px solid var(--line);border-radius:6px;padding:10px 11px;font:inherit;color:var(--text);background:var(--card);text-transform:none;letter-spacing:normal;font-weight:400}textarea{min-height:80px;resize:vertical}.actions{display:flex;flex-wrap:wrap;gap:10px;align-items:center}.btn{border:1px solid var(--brand);background:var(--brand);color:#fff;border-radius:6px;padding:11px 14px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center}.btn.secondary{background:#fff;color:var(--text);border-color:var(--line)}.btn.danger{background:#fff;color:var(--danger);border-color:color-mix(in srgb,var(--danger) 35%,var(--line))}.alert{border:1px solid color-mix(in srgb,var(--danger) 30%,var(--line));background:color-mix(in srgb,var(--danger) 8%,var(--card));color:var(--danger);border-radius:6px;padding:10px;line-height:1.5}.note{font-size:12px;color:var(--muted);line-height:1.6}.badge{display:inline-flex;align-items:center;padding:4px 8px;border-radius:999px;background:var(--brand-soft);color:var(--brand);font-size:11px;font-weight:700}@media(max-width:760px){.summary,.grid{grid-template-columns:1fr}}
    </style>
</head>
<body>
    <main class="wrap">
        <section class="card head">
            <span class="badge">Vendor PO Portal</span>
            <h1><?= esc($po['po_no'] ?? 'Purchase Order'); ?></h1>
            <p>Review the purchase order details below. To confirm supply, accept the PO and submit your <?= esc(ucfirst($invoiceType)); ?> invoice with payment details.</p>
        </section>

        <section class="card summary">
            <div class="box">Vendor<strong><?= esc($po['vendor_name'] ?? ''); ?></strong></div>
            <div class="box">PO Date<strong><?= esc($po['po_date'] ?? ''); ?></strong></div>
            <div class="box">Payment Terms<strong><?= esc($po['payment_terms'] ?? ($po['quotation_payment_terms'] ?? '-')); ?></strong></div>
            <div class="box">PO Amount<strong>₹<?= number_format((float) ($po['total_amount'] ?? 0), 2); ?></strong></div>
        </section>

        <section class="card">
            <h2 class="section-title">Line Items</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Item</th>
                            <th class="num">Qty</th>
                            <th>UOM</th>
                            <th class="num">Unit Price</th>
                            <th class="num">Line Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($items)): ?>
                            <tr><td colspan="6">No line items available.</td></tr>
                        <?php else: ?>
                            <?php foreach ($items as $index => $item): ?>
                                <tr>
                                    <td><?= (int) $index + 1; ?></td>
                                    <td>
                                        <strong><?= esc($item['item_name'] ?? ''); ?></strong><br>
                                        <span style="color:var(--muted);font-size:12px;"><?= esc($item['item_code'] ?? ''); ?></span>
                                    </td>
                                    <td class="num"><?= esc($item['ordered_qty'] ?? $item['qty'] ?? 0); ?></td>
                                    <td><?= esc($item['uom'] ?? 'Nos'); ?></td>
                                    <td class="num">₹<?= number_format((float) ($item['unit_price'] ?? 0), 2); ?></td>
                                    <td class="num">₹<?= number_format((float) ($item['line_total'] ?? 0), 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <?php if ($acceptStatus === 'rejected'): ?>
            <section class="card">
                <div class="alert">This purchase order has been rejected.</div>
            </section>
        <?php elseif (!empty($existingInvoice)): ?>
            <section class="card">
                <h2 class="section-title">Invoice Already Submitted</h2>
                <p class="note">Invoice <strong><?= esc($existingInvoice['invoice_no'] ?? ''); ?></strong> is already linked to this PO.</p>
            </section>
        <?php elseif ($showInvoiceForm): ?>
            <section class="card">
                <h2 class="section-title"><?= $alreadyAccepted ? 'Submit Invoice' : 'Accept PO &amp; Submit Invoice'; ?></h2>
                <p class="note">Enter your invoice number, payment amounts, and upload a clear soft copy. <?= esc(isset($invoice_route_note) ? (string) $invoice_route_note : 'After submission, the invoice is tagged to this PO.'); ?></p>

                <?php if ($errorMessage !== ''): ?>
                    <div class="alert"><?= esc($errorMessage); ?></div>
                <?php endif; ?>

                <form class="form" method="post" enctype="multipart/form-data" action="<?= esc($submitUrl, 'attr'); ?>">
                    <input type="hidden" name="decision" value="accept">
                    <input type="hidden" name="invoice_type" value="<?= esc($invoiceType, 'attr'); ?>">

                    <div class="grid">
                        <label>Invoice Number
                            <input type="text" name="invoice_no" value="<?= esc(po_portal_old($old, 'invoice_no'), 'attr'); ?>" required>
                        </label>
                        <label>Invoice Date
                            <input type="date" name="invoice_date" value="<?= esc(po_portal_old($old, 'invoice_date', date('Y-m-d')), 'attr'); ?>" required>
                        </label>
                        <label>Taxable Amount
                            <input type="number" step="0.01" min="0" name="subtotal_amount" value="<?= esc(po_portal_old($old, 'subtotal_amount', (string) ($po['subtotal_amount'] ?? '')), 'attr'); ?>">
                        </label>
                        <label>Tax Amount
                            <input type="number" step="0.01" min="0" name="tax_amount" value="<?= esc(po_portal_old($old, 'tax_amount', (string) ($po['tax_amount'] ?? '')), 'attr'); ?>">
                        </label>
                        <label>Total Invoice Amount
                            <input type="number" step="0.01" min="0" name="total_amount" value="<?= esc(po_portal_old($old, 'total_amount', (string) ($po['total_amount'] ?? '')), 'attr'); ?>" required>
                        </label>
                        <label>Advance / Payable Amount
                            <input type="number" step="0.01" min="0" name="advance_amount" value="<?= esc(po_portal_old($old, 'advance_amount', (string) ($po['total_amount'] ?? '')), 'attr'); ?>">
                        </label>
                        <label>Balance Amount
                            <input type="number" step="0.01" min="0" name="balance_amount" value="<?= esc(po_portal_old($old, 'balance_amount'), 'attr'); ?>">
                        </label>
                        <label>Payment Terms (as per invoice)
                            <input type="text" name="payment_terms_note" value="<?= esc(po_portal_old($old, 'payment_terms_note', (string) ($po['payment_terms'] ?? '')), 'attr'); ?>">
                        </label>
                        <label>Bank / UPI / Payment Reference
                            <input type="text" name="payment_reference" value="<?= esc(po_portal_old($old, 'payment_reference'), 'attr'); ?>" placeholder="Account, UPI ID, or payment note">
                        </label>
                        <label>Confirmed Delivery Date
                            <input type="date" name="vendor_confirmed_delivery_date" value="<?= esc(po_portal_old($old, 'vendor_confirmed_delivery_date', (string) ($po['expected_delivery_date'] ?? '')), 'attr'); ?>">
                        </label>
                        <label>Invoice File
                            <input type="file" name="invoice_file" accept=".pdf,.jpg,.jpeg,.png,.webp,.xls,.xlsx" required>
                        </label>
                    </div>

                    <label>Remarks
                        <textarea name="remarks" placeholder="Any payment or delivery notes for Finance"><?= esc(po_portal_old($old, 'remarks')); ?></textarea>
                    </label>

                    <div class="actions">
                        <button class="btn" type="submit"><?= $alreadyAccepted ? 'Submit Invoice to Finance' : 'Accept PO &amp; Submit Invoice'; ?></button>
                        <?php if (!$alreadyAccepted): ?>
                            <a class="btn danger" href="<?= esc($rejectUrl, 'attr'); ?>" id="poRejectLink">Reject PO</a>
                        <?php endif; ?>
                    </div>
                    <p class="note">Accepted file types: PDF, JPG, PNG, WEBP, XLS, XLSX. Maximum size: 10 MB.</p>
                </form>
            </section>
        <?php endif; ?>

        <?php
        $deliveryEnabled = !empty($delivery_workflow_enabled);
        $deliveryCase = isset($delivery_case) && is_array($delivery_case) ? $delivery_case : null;
        if ($alreadyAccepted && $deliveryEnabled):
        ?>
            <section class="card">
                <h2 class="section-title">Delivery Status Update</h2>
                <p class="note">
                    Current delivery date:
                    <strong><?= esc($deliveryCase['current_delivery_date'] ?? ($deliveryCase['approved_revised_date'] ?? ($po['expected_delivery_date'] ?? '-'))); ?></strong>
                    · Case status: <strong><?= esc($deliveryCase['case_status'] ?? 'scheduled'); ?></strong>
                </p>
                <?php if ($errorMessage !== '' && po_portal_old($old, 'portal_action') === 'delay_response'): ?>
                    <div class="alert"><?= esc($errorMessage); ?></div>
                <?php endif; ?>
                <form class="form" method="post" action="<?= esc($submitUrl, 'attr'); ?>">
                    <input type="hidden" name="portal_action" value="delay_response">
                    <div class="grid">
                        <label>Response Type
                            <select name="response_type" required>
                                <option value="">Select</option>
                                <option value="goods_dispatched">Goods dispatched</option>
                                <option value="partial_dispatched">Partial quantity dispatched</option>
                                <option value="request_revised_date">Request revised delivery date</option>
                                <option value="material_unavailable">Material temporarily unavailable</option>
                                <option value="unable_to_fulfil">Unable to fulfil the Purchase Order</option>
                                <option value="delivery_completed">Delivery already completed</option>
                                <option value="transport_delay">Transport delay</option>
                                <option value="other">Other reason</option>
                            </select>
                        </label>
                        <label>Dispatch Date
                            <input type="date" name="dispatch_date" value="<?= esc(po_portal_old($old, 'dispatch_date'), 'attr'); ?>">
                        </label>
                        <label>Dispatch Quantity
                            <input type="number" step="0.01" min="0" name="dispatch_qty" value="<?= esc(po_portal_old($old, 'dispatch_qty'), 'attr'); ?>">
                        </label>
                        <label>Requested Revised Delivery Date
                            <input type="date" name="requested_revised_date" value="<?= esc(po_portal_old($old, 'requested_revised_date'), 'attr'); ?>">
                        </label>
                        <label>Delivery Challan No
                            <input type="text" name="delivery_challan_no" value="<?= esc(po_portal_old($old, 'delivery_challan_no'), 'attr'); ?>">
                        </label>
                        <label>Tracking Number
                            <input type="text" name="tracking_number" value="<?= esc(po_portal_old($old, 'tracking_number'), 'attr'); ?>">
                        </label>
                        <label>Transporter
                            <input type="text" name="transporter" value="<?= esc(po_portal_old($old, 'transporter'), 'attr'); ?>">
                        </label>
                        <label>Delay Reason
                            <input type="text" name="delay_reason" value="<?= esc(po_portal_old($old, 'delay_reason'), 'attr'); ?>">
                        </label>
                    </div>
                    <label>Vendor Remarks
                        <textarea name="vendor_remarks"><?= esc(po_portal_old($old, 'vendor_remarks')); ?></textarea>
                    </label>
                    <div class="actions">
                        <button class="btn secondary" type="submit">Submit Delivery Update</button>
                    </div>
                </form>
            </section>
        <?php endif; ?>
    </main>
    <script>
    (function () {
        var link = document.getElementById('poRejectLink');
        if (!link) return;
        link.addEventListener('click', function (ev) {
            ev.preventDefault();
            var href = link.getAttribute('href');
            var ask = (window.ErpDialog && ErpDialog.confirm)
                ? ErpDialog.confirm('Reject this purchase order?', { danger: true, okLabel: 'Reject' })
                : Promise.resolve(window.confirm('Reject this purchase order?'));
            ask.then(function (ok) {
                if (ok) window.location.href = href;
            });
        });
    })();
    </script>
</body>
</html>
