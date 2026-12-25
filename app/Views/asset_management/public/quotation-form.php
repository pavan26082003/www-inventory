<?php
if (!function_exists('ams_vq_safe')) {
    function ams_vq_safe($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
}
$d = is_array($data ?? null) ? $data : array();
$token = (string) ($token ?? '');
$err = isset($error) ? (string) $error : '';
$isDigital = strtolower((string) ($d['asset_type'] ?? 'physical')) === 'digital';
$qty = $isDigital ? max(1, (int) ($d['seat_count'] ?? 1)) : max(1, (int) ($d['quantity'] ?? 1));
$deadline = trim((string) ($d['rfq_response_deadline'] ?? ''));
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Quotation · <?= ams_vq_safe($d['rfq_no'] ?? $d['procurement_no'] ?? '') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= ams_vq_safe(base_url('AssetManagementAssets/css/ams-procurement-public.css')) ?>?v=<?= (int) (@filemtime(ROOTPATH . 'AssetManagementAssets/css/ams-procurement-public.css') ?: 1) ?>">
</head>
<body>
<main class="vp-shell">
    <div class="vp-topbar">
        <div class="vp-brand"><div class="vp-brand-mark">AM</div><div class="vp-brand-copy"><strong>Asset Management</strong><span>Secure vendor response portal</span></div></div>
        <div class="vp-secure">Secure RFQ response · Single-use link</div>
    </div>

    <header class="vp-hero">
        <div><div class="vp-eyebrow">Request for quotation</div><h1><?= ams_vq_safe($d['product_name'] ?? 'Procurement requirement') ?></h1><p><?= ams_vq_safe($d['manufacturer'] ?? '') ?><?= !empty($d['model_name']) ? ' · ' . ams_vq_safe($d['model_name']) : '' ?> · <?= $isDigital ? 'Digital asset / subscription' : 'Physical asset' ?></p></div>
        <div class="vp-ref"><span>RFQ reference</span><strong><?= ams_vq_safe($d['rfq_no'] ?? $d['procurement_no'] ?? '—') ?></strong></div>
    </header>

    <div class="vp-grid">
        <section class="vp-card">
            <div class="vp-card-head"><h2>Submit your quotation</h2><p>Provide complete commercial terms. Your response becomes part of the procurement audit trail and cannot be resubmitted using this link.</p></div>
            <div class="vp-card-body">
                <?php if ($err !== ''): ?><div class="vp-alert error"><?= ams_vq_safe($err) ?></div><?php endif; ?>
                <form method="post" action="<?= ams_vq_safe(site_url('asset-management/quotation/public/' . $token)) ?>" enctype="multipart/form-data" class="vp-form" id="vq-form">
                    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                    <div class="vp-section-title">Commercial offer</div>
                    <label class="vp-field"><span>Your quotation reference</span><input name="vendor_quotation_ref" maxlength="80" placeholder="e.g. QT/2026/104"></label>
                    <label class="vp-field"><span><?= $isDigital ? 'Seats / licenses quoted' : 'Quantity quoted' ?></span><input type="number" name="quantity_quoted" min="1" value="<?= $qty ?>" required></label>
                    <label class="vp-field"><span>Unit / seat price</span><input type="number" name="unit_price" id="vq-unit" step="0.01" min="0.01" required></label>
                    <label class="vp-field"><span>Currency</span><select name="currency"><option value="<?= ams_vq_safe($d['currency'] ?? 'INR') ?>"><?= ams_vq_safe($d['currency'] ?? 'INR') ?></option></select></label>
                    <label class="vp-field"><span>Discount amount</span><input type="number" name="discount_amount" id="vq-discount" step="0.01" min="0" value="0"></label>
                    <label class="vp-field"><span>Tax / GST amount</span><input type="number" name="tax_amount" id="vq-tax" step="0.01" min="0" value="0"></label>
                    <label class="vp-field"><span>Freight / delivery</span><input type="number" name="freight_amount" id="vq-freight" step="0.01" min="0" value="0"></label>
                    <label class="vp-field"><span><?= $isDigital ? 'Activation lead time (days)' : 'Delivery lead time (days)' ?></span><input type="number" name="delivery_days" min="<?= $isDigital ? '0' : '1' ?>" <?= $isDigital ? '' : 'required' ?>></label>

                    <div class="vp-total">
                        <div><span>Subtotal</span><strong id="vq-subtotal">0.00</strong></div><div><span>Discount</span><strong id="vq-discount-out">0.00</strong></div><div><span>Tax + freight</span><strong id="vq-extra">0.00</strong></div><div class="grand"><span>Grand total</span><strong id="vq-total">0.00</strong></div>
                    </div>

                    <div class="vp-divider"></div><div class="vp-section-title">Payment, warranty and return terms</div>
                    <label class="vp-field"><span>Payment terms</span><select name="payment_terms" id="vq-payment-terms" required><option value="">Select…</option><option>100% after delivery</option><option>100% after delivery / activation</option><option>100% advance</option><option>50% advance / 50% after delivery</option><option>30% advance / 70% after delivery</option><option>Advance + balance after delivery</option><option>Net 15</option><option>Net 30</option><option>Net 45</option></select></label>
                    <label class="vp-field" id="vq-advance-wrap"><span>Advance percentage</span><small>Required only when payment terms include an advance.</small><input type="number" name="advance_percent" id="vq-advance-percent" min="0" max="100" step="0.01" value="0"></label>
                    <label class="vp-field"><span><?= $isDigital ? 'Support / coverage months' : 'Warranty months' ?></span><input type="number" name="warranty_months" min="0" value="<?= $isDigital ? '12' : '12' ?>"></label>
                    <label class="vp-field"><span>Quotation valid until</span><input type="date" name="valid_until"></label>
                    <label class="vp-field full"><span><?= $isDigital ? 'Support / service terms' : 'Warranty terms' ?></span><textarea name="warranty_terms" placeholder="Coverage, exclusions, SLA, on-site/carry-in support…"></textarea></label>
                    <label class="vp-field full"><span><?= $isDigital ? 'Cancellation / refund policy' : 'Return policy' ?></span><textarea name="return_policy" placeholder="Eligibility window, restocking conditions, refund/credit rules…"></textarea></label>
                    <label class="vp-field full"><span><?= $isDigital ? 'Plan change / migration policy' : 'Replacement policy' ?></span><textarea name="replacement_policy" placeholder="Replacement lead time, DOA policy, equivalent model rules…"></textarea></label>
                    <label class="vp-field full"><span>Quotation & supporting documents</span><small>Attach the formal quotation and any product sheets, warranty terms, compliance certificates or commercial supporting files. Up to 10 files; each file is subject to the configured upload limit.</small><input type="file" name="quotation_files[]" multiple accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx"></label>
                    <label class="vp-field full"><span>Notes / exclusions</span><textarea name="notes" placeholder="Any assumptions, exclusions, dependencies or special commercial notes…"></textarea></label>
                    <div class="vp-actions"><button type="submit" class="vp-btn primary">Submit quotation</button></div>
                </form>
            </div>
        </section>

        <aside class="vp-card">
            <div class="vp-card-head"><h2>RFQ summary</h2><p>Please quote against this exact requirement.</p></div>
            <div class="vp-card-body">
                <div class="vp-summary">
                    <div class="vp-summary-row"><span>Vendor</span><strong><?= ams_vq_safe($d['vendor_name'] ?? '') ?></strong></div>
                    <div class="vp-summary-row"><span>Case</span><strong><?= ams_vq_safe($d['procurement_no'] ?? '') ?></strong></div>
                    <div class="vp-summary-row"><span>Category</span><strong><?= ams_vq_safe($d['category'] ?? '') ?></strong></div>
                    <div class="vp-summary-row"><span><?= $isDigital ? 'Seats' : 'Quantity' ?></span><strong><?= $qty ?></strong></div>
                    <div class="vp-summary-row"><span>Deadline</span><strong><?= ams_vq_safe($deadline !== '' ? $deadline : 'As soon as possible') ?></strong></div>
                    <div class="vp-summary-row"><span>Contact</span><strong><?= ams_vq_safe($d['delivery_contact'] ?? 'Buyer / Asset Admin') ?></strong></div>
                </div>
                <?php if (!$isDigital && !empty($d['delivery_address'])): ?><div class="vp-note"><strong>Delivery address</strong><br><?= nl2br(ams_vq_safe($d['delivery_address'])) ?></div><?php endif; ?>
                <?php if (!empty($d['specifications'])): ?><div class="vp-note"><strong>Specifications / scope</strong><br><?= nl2br(ams_vq_safe($d['specifications'])) ?></div><?php endif; ?>
                <?php if (!empty($d['rfq_terms'])): ?><div class="vp-note"><strong>RFQ instructions</strong><br><?= nl2br(ams_vq_safe($d['rfq_terms'])) ?></div><?php endif; ?>
            </div>
        </aside>
    </div>
    <div class="vp-footer">This secure form is intended only for the invited vendor and procurement case shown above.</div>
</main>
<script>
(function(){
  const form=document.getElementById('vq-form'); if(!form)return;
  const n=(name)=>Number(form.elements[name]?.value||0);
  const out=(id,v)=>{const el=document.getElementById(id);if(el)el.textContent=v.toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2});};
  function calc(){const qty=Math.max(1,n('quantity_quoted'));const sub=qty*n('unit_price');const disc=n('discount_amount');const tax=n('tax_amount');const freight=n('freight_amount');out('vq-subtotal',sub);out('vq-discount-out',disc);out('vq-extra',tax+freight);out('vq-total',Math.max(0,sub-disc+tax+freight));}
  ['quantity_quoted','unit_price','discount_amount','tax_amount','freight_amount'].forEach(k=>form.elements[k]?.addEventListener('input',calc));calc();
  const terms=form.elements.payment_terms, advanceWrap=document.getElementById('vq-advance-wrap'), advanceInput=document.getElementById('vq-advance-percent');
  function termsNeedAdvance(v){v=String(v||'').toLowerCase(); if(/100%\s*after\s*(delivery|activation)/.test(v)||/\bnet\s*\d+/.test(v)) return false; return /advance/.test(v);}
  function syncAdvance(){const need=termsNeedAdvance(terms?.value); if(advanceWrap) advanceWrap.hidden=!need; if(advanceInput){ advanceInput.required=!!need; if(!need) advanceInput.value='0'; }}
  terms?.addEventListener('change',syncAdvance); syncAdvance();
})();
</script>
</body>
</html>
