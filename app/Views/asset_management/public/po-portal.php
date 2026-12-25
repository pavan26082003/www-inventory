<?php
if (!function_exists('ams_po_safe')) {
    function ams_po_safe($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
}
$d = is_array($data ?? null) ? $data : array();
$err = isset($error) ? (string) $error : '';
$token = (string) ($token ?? '');
$printUrl = (string) ($d['print_url'] ?? site_url('asset-management/po/print/' . $token));
$paymentTerms = trim((string) ($d['payment_terms'] ?? ''));
$advance = max(0, (float) ($d['advance_amount'] ?? 0));
$requiresAdvance = \App\Models\AssetManagement\AmsProcurementModel::paymentTermsRequireAdvance($paymentTerms, $advance);
if (!$requiresAdvance) {
    $advance = 0;
}
$isPhysical = strtolower((string) ($d['asset_type'] ?? 'physical')) === 'physical';
$qty = $isPhysical ? max(1, (int) ($d['quantity'] ?? 1)) : max(1, (int) ($d['seat_count'] ?? 1));
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Purchase Order · <?= ams_po_safe($d['po_no'] ?? '') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= ams_po_safe(base_url('AssetManagementAssets/css/ams-procurement-public.css')) ?>?v=<?= (int) (@filemtime(ROOTPATH . 'AssetManagementAssets/css/ams-procurement-public.css') ?: 1) ?>">
</head>
<body>
<main class="vp-shell">
    <div class="vp-topbar"><div class="vp-brand"><div class="vp-brand-mark">AM</div><div class="vp-brand-copy"><strong>Asset Management</strong><span>Secure vendor purchase order portal</span></div></div><div class="vp-secure">Purchase order response · Secure link</div></div>
    <header class="vp-hero"><div><div class="vp-eyebrow">Purchase order</div><h1><?= ams_po_safe($d['product_name'] ?? 'Procurement order') ?></h1><p><?= ams_po_safe($d['vendor_name'] ?? '') ?> · <?= ams_po_safe($d['currency'] ?? 'INR') ?> <?= ams_po_safe(number_format((float) ($d['amount'] ?? 0), 2)) ?></p></div><div class="vp-ref"><span>PO reference</span><strong><?= ams_po_safe($d['po_no'] ?? '') ?></strong></div></header>

    <div class="vp-grid">
        <section class="vp-card">
            <div class="vp-card-head"><h2>Review and respond</h2><p><?= $requiresAdvance ? 'Accept the PO and provide acknowledgement details. Attach the proforma/advance invoice for Finance processing.' : 'Accept the PO and provide acknowledgement details. Payment is due after delivery — no advance invoice is required.' ?></p></div>
            <div class="vp-card-body">
                <?php if ($err !== ''): ?><div class="vp-alert error"><?= ams_po_safe($err) ?></div><?php endif; ?>
                <?php if ($advance > 0): ?><div class="vp-alert info">This PO includes an advance requirement of <strong><?= ams_po_safe($d['currency'] ?? 'INR') ?> <?= ams_po_safe(number_format($advance, 2)) ?></strong>. Upload the applicable invoice after accepting.</div><?php endif; ?>
                <form method="post" action="<?= ams_po_safe(site_url('asset-management/po/public/' . $token)) ?>" enctype="multipart/form-data" class="vp-form" id="po-form">
                    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                    <div class="vp-section-title">Decision</div>
                    <div class="vp-decision full">
                        <label><input type="radio" name="decision" value="accept" checked><span><strong>Accept purchase order</strong><small>Confirm fulfilment and provide acknowledgement.</small></span></label>
                        <label><input type="radio" name="decision" value="reject"><span><strong>Reject purchase order</strong><small>Provide a reason so the buyer can revise or close it.</small></span></label>
                    </div>
                    <div class="vp-divider"></div>
                    <div id="po-accept-fields" class="full">
                        <div class="vp-form">
                            <label class="vp-field"><span>Acknowledgement number</span><input name="acknowledgement_no" maxlength="80" placeholder="ACK-…"></label>
                            <label class="vp-field"><span><?= $isPhysical ? 'Expected delivery date' : 'Expected activation date' ?></span><input type="date" name="expected_delivery_date"></label>
                            <label class="vp-field full"><span>Signed PO acknowledgement</span><small>Optional but recommended for a complete audit trail.</small><input type="file" name="acknowledgement_file" accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx"></label>
                            <?php if ($advance > 0): ?>
                            <label class="vp-field"><span>Advance / proforma invoice number</span><input name="advance_invoice_no" maxlength="80" placeholder="PI-…" required></label>
                            <label class="vp-field"><span>Advance invoice amount</span><input type="number" name="advance_invoice_amount" min="0.01" max="<?= ams_po_safe(number_format($advance, 2, '.', '')) ?>" step="0.01" value="<?= ams_po_safe(number_format($advance, 2, '.', '')) ?>" required></label>
                            <?php endif; ?>
                            <label class="vp-field full"><span><?= $advance > 0 ? 'Advance / proforma invoice' : 'Invoice / proforma (optional)' ?></span><input type="file" name="invoice_file" accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx" <?= $advance > 0 ? 'required' : '' ?>></label>
                        </div>
                    </div>
                    <label class="vp-field full vp-hidden" id="po-reject-field"><span>Rejection reason</span><textarea name="reject_reason" placeholder="Explain the commercial, delivery or specification issue…"></textarea></label>
                    <div class="vp-actions"><a class="vp-btn" href="<?= ams_po_safe($printUrl) ?>" target="_blank" rel="noopener">View / print PO</a><button type="submit" class="vp-btn success" id="po-submit">Accept purchase order</button></div>
                </form>
            </div>
        </section>

        <aside class="vp-card">
            <div class="vp-card-head"><h2>PO summary</h2><p>Commercial terms approved by the buyer.</p></div>
            <div class="vp-card-body">
                <div class="vp-summary">
                    <div class="vp-summary-row"><span>Case</span><strong><?= ams_po_safe($d['procurement_no'] ?? '') ?></strong></div>
                    <div class="vp-summary-row"><span>Quotation</span><strong><?= ams_po_safe($d['quotation_no'] ?? '—') ?></strong></div>
                    <div class="vp-summary-row"><span><?= $isPhysical ? 'Quantity' : 'Seats' ?></span><strong><?= $qty ?></strong></div>
                    <div class="vp-summary-row"><span>PO total</span><strong><?= ams_po_safe($d['currency'] ?? 'INR') ?> <?= ams_po_safe(number_format((float) ($d['amount'] ?? 0), 2)) ?></strong></div>
                    <?php if ($requiresAdvance): ?><div class="vp-summary-row"><span>Advance</span><strong><?= ams_po_safe($d['currency'] ?? 'INR') ?> <?= ams_po_safe(number_format($advance, 2)) ?></strong></div><?php endif; ?>
                    <div class="vp-summary-row"><span>Payment terms</span><strong><?= ams_po_safe($paymentTerms !== '' ? $paymentTerms : '—') ?></strong></div>
                    <div class="vp-summary-row"><span>Lead time</span><strong><?= (int) ($d['delivery_days'] ?? 0) > 0 ? (int) $d['delivery_days'] . ' days' : '—' ?></strong></div>
                </div>
                <?php if ($isPhysical && !empty($d['delivery_address'])): ?><div class="vp-note"><strong>Delivery address</strong><br><?= nl2br(ams_po_safe($d['delivery_address'])) ?></div><?php endif; ?>
                <?php if (!empty($d['specifications'])): ?><div class="vp-note"><strong>Specifications / scope</strong><br><?= nl2br(ams_po_safe($d['specifications'])) ?></div><?php endif; ?>
                <?php if (!empty($d['warranty_terms']) || !empty($d['quote_warranty_terms'])): ?><div class="vp-note"><strong>Warranty / support</strong><br><?= nl2br(ams_po_safe($d['warranty_terms'] ?? $d['quote_warranty_terms'])) ?></div><?php endif; ?>
                <?php if (!empty($d['return_terms']) || !empty($d['return_policy'])): ?><div class="vp-note"><strong>Return / cancellation terms</strong><br><?= nl2br(ams_po_safe($d['return_terms'] ?? $d['return_policy'])) ?></div><?php endif; ?>
                <?php if (!empty($d['replacement_terms']) || !empty($d['replacement_policy'])): ?><div class="vp-note"><strong>Replacement commitment</strong><br><?= nl2br(ams_po_safe($d['replacement_terms'] ?? $d['replacement_policy'])) ?></div><?php endif; ?>
            </div>
        </aside>
    </div>
    <div class="vp-footer">This response is recorded against <?= ams_po_safe($d['po_no'] ?? 'this purchase order') ?> and retained in the procurement audit trail.</div>
</main>
<script>
(function(){
 const form=document.getElementById('po-form');if(!form)return;
 const accept=document.getElementById('po-accept-fields'),reject=document.getElementById('po-reject-field'),btn=document.getElementById('po-submit');
 function sync(){const value=form.querySelector('[name="decision"]:checked')?.value||'accept';const isReject=value==='reject';accept.classList.toggle('vp-hidden',isReject);reject.classList.toggle('vp-hidden',!isReject);reject.querySelector('textarea').required=isReject;btn.className='vp-btn '+(isReject?'danger':'success');btn.textContent=isReject?'Reject purchase order':'Accept purchase order';}
 form.querySelectorAll('[name="decision"]').forEach(x=>x.addEventListener('change',sync));sync();
})();
</script>
</body>
</html>
