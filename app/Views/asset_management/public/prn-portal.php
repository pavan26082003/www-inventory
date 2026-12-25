<?php
if(!function_exists('ams_prn_safe')){
    function ams_prn_safe($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
}
$d=is_array($data??null)?$data:array();
$err=(string)($error??'');
$token=(string)($token??'');
$isReplacement=(string)($d['resolution']??'')==='replacement';
$printUrl=site_url('asset-management/prn/print/'.$token);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Purchase Return Note · <?= ams_prn_safe($d['return_no']??'') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= ams_prn_safe(base_url('AssetManagementAssets/css/ams-procurement-public.css')) ?>?v=<?= (int) (@filemtime(ROOTPATH . 'AssetManagementAssets/css/ams-procurement-public.css') ?: 1) ?>">
</head>
<body>
<main class="vp-shell">
    <div class="vp-topbar"><div class="vp-brand"><div class="vp-brand-mark">AM</div><div class="vp-brand-copy"><strong>Asset Management</strong><span>Secure vendor return portal</span></div></div><div class="vp-secure">PRN response · Secure link</div></div>
    <header class="vp-hero"><div><div class="vp-eyebrow">Purchase Return Note</div><h1><?= ams_prn_safe($d['product_name']??'Physical asset return') ?></h1><p><?= ams_prn_safe($d['vendor_name']??'') ?> · <?= (int)($d['quantity']??0) ?> unit(s) · <?= $isReplacement?'Replacement':'Return & refund' ?></p></div><div class="vp-ref"><span>PRN reference</span><strong><?= ams_prn_safe($d['return_no']??'') ?></strong></div></header>

    <div class="vp-grid">
        <section class="vp-card">
            <div class="vp-card-head"><h2>Review and respond</h2><p>Accept or reject this return. Acceptance requires a signed acknowledgment.</p></div>
            <div class="vp-card-body">
                <?php if($err!==''): ?><div class="vp-alert error"><?= ams_prn_safe($err) ?></div><?php endif; ?>
                <form method="post" action="<?= ams_prn_safe(site_url('asset-management/prn/public/'.$token)) ?>" enctype="multipart/form-data" class="vp-form" id="prn-form">
                    <?php if(function_exists('csrf_field'))echo csrf_field(); ?>
                    <div class="vp-section-title">Vendor decision</div>
                    <div class="vp-decision full">
                        <label><input type="radio" name="decision" value="accept" checked><span><strong>Accept PRN</strong><small>Agree to the requested <?= $isReplacement?'replacement':'return and refund' ?>.</small></span></label>
                        <label><input type="radio" name="decision" value="reject"><span><strong>Reject PRN</strong><small>Provide the reason for rejection.</small></span></label>
                    </div>
                    <div class="vp-divider"></div>
                    <div id="prn-accept-fields" class="full">
                        <div class="vp-form">
                            <label class="vp-field"><span>Acknowledgment number</span><input name="acknowledgement_no" maxlength="100" required placeholder="ACK / RMA reference"></label>
                            <label class="vp-field"><span>RMA / vendor reference</span><input name="rma_no" maxlength="100" placeholder="Optional separate RMA number"></label>
                            <label class="vp-field full"><span>Signed vendor acknowledgment</span><small>Required. PDF, image or document up to the configured upload limit.</small><input type="file" name="acknowledgement_file" required accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx"></label>
                        </div>
                    </div>
                    <label class="vp-field full vp-hidden" id="prn-reject-field"><span>Rejection reason</span><textarea name="reject_reason" placeholder="Explain why this PRN cannot be accepted…"></textarea></label>
                    <div class="vp-actions"><a class="vp-btn" target="_blank" rel="noopener" href="<?= ams_prn_safe($printUrl) ?>">View / print PRN</a><button type="submit" class="vp-btn success" id="prn-submit">Accept PRN</button></div>
                </form>
            </div>
        </section>

        <aside class="vp-card">
            <div class="vp-card-head"><h2>Return summary</h2><p>References and reason supplied by the buyer.</p></div>
            <div class="vp-card-body">
                <div class="vp-summary">
                    <div class="vp-summary-row"><span>Procurement</span><strong><?= ams_prn_safe($d['procurement_no']??'—') ?></strong></div>
                    <div class="vp-summary-row"><span>Purchase order</span><strong><?= ams_prn_safe($d['po_no']??'—') ?></strong></div>
                    <div class="vp-summary-row"><span>Original GRN</span><strong><?= ams_prn_safe($d['source_grn_no']??'—') ?></strong></div>
                    <div class="vp-summary-row"><span>Invoice</span><strong><?= ams_prn_safe($d['source_invoice_no']??'—') ?></strong></div>
                    <div class="vp-summary-row"><span>Quantity</span><strong><?= (int)($d['quantity']??0) ?></strong></div>
                    <div class="vp-summary-row"><span>Resolution</span><strong><?= $isReplacement?'Replacement':'Return & refund' ?></strong></div>
                    <?php if($isReplacement): ?><div class="vp-summary-row"><span>Replace by</span><strong><?= ams_prn_safe($d['replacement_due_date']??'—') ?></strong></div><?php endif; ?>
                </div>
                <div class="vp-note"><strong>Reason</strong><br><?= nl2br(ams_prn_safe($d['reason']??'—')) ?></div>
                <?php if($isReplacement): ?><div class="vp-note"><strong>Replacement commitment</strong><br><?= nl2br(ams_prn_safe($d['replacement_policy_snapshot']??'—')) ?></div><?php endif; ?>
            </div>
        </aside>
    </div>
    <div class="vp-footer">Your response and acknowledgment are retained against <?= ams_prn_safe($d['return_no']??'this PRN') ?>.</div>
</main>
<script>
(function(){
 const form=document.getElementById('prn-form');if(!form)return;
 const accept=document.getElementById('prn-accept-fields'),reject=document.getElementById('prn-reject-field'),btn=document.getElementById('prn-submit');
 function sync(){const rejected=(form.querySelector('[name="decision"]:checked')?.value||'accept')==='reject';accept.classList.toggle('vp-hidden',rejected);reject.classList.toggle('vp-hidden',!rejected);accept.querySelectorAll('input').forEach(x=>x.required=!rejected&&x.name!=='rma_no');reject.querySelector('textarea').required=rejected;btn.className='vp-btn '+(rejected?'danger':'success');btn.textContent=rejected?'Reject PRN':'Accept PRN';}
 form.querySelectorAll('[name="decision"]').forEach(x=>x.addEventListener('change',sync));sync();
})();
</script>
</body>
</html>
