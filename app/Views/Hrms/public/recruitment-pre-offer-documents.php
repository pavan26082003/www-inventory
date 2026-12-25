<?php
$detail = is_array($preOffer ?? null) ? $preOffer : array();
$token = is_array($detail['token'] ?? null) ? $detail['token'] : array();
$requirements = is_array($detail['requirements'] ?? null) ? $detail['requirements'] : array();
$summary = is_array($detail['summary'] ?? null) ? $detail['summary'] : array();
$company = trim((string)($token['company_name'] ?? 'Company')) ?: 'Company';
$candidate = trim((string)($token['candidate_name'] ?? 'Candidate')) ?: 'Candidate';
$job = trim((string)($token['job_title'] ?? 'Position')) ?: 'Position';
$deadline = trim((string)($token['submission_deadline'] ?? ''));
$deadlineLabel = $deadline !== '' && strtotime($deadline) ? date('d M Y', strtotime($deadline)) : 'Not specified';
$submitted = !empty($summary['candidate_submitted']);
$caseStatus = (string)($token['case_status'] ?? '');
$canEdit = in_array($caseStatus, array('sent','correction_requested'), true);
$verifiedCase = !empty($summary['offer_ready']) || $caseStatus === 'verified';
$csrf = function_exists('csrf_field') ? csrf_field() : '';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow,noarchive">
<title>Pre-Offer Documents · <?= esc($company) ?></title>
<style>
:root{color-scheme:light;--bg:#f5f7fb;--card:#fff;--text:#182230;--muted:#667085;--line:#e4e7ec;--soft:#f8fafc;--primary:#5b55d6;--primary-soft:#efedff;--ok:#087e5b;--ok-soft:#e8f8f1;--warn:#b54708;--warn-soft:#fff4e5;--shadow:0 14px 40px rgba(16,24,40,.08)}*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}.shell{width:min(980px,calc(100% - 32px));margin:34px auto 54px}.brand{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:18px}.brand strong{font-size:18px}.brand span{font-size:12px;color:var(--muted)}.card{background:var(--card);border:1px solid var(--line);border-radius:12px;box-shadow:var(--shadow)}.hero{padding:26px}.eyebrow{font-size:11px;font-weight:750;letter-spacing:.08em;text-transform:uppercase;color:var(--primary)}h1{font-size:26px;margin:7px 0 6px;letter-spacing:-.03em}p{margin:0;color:var(--muted);line-height:1.55}.meta{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-top:22px}.meta div{background:var(--soft);border:1px solid var(--line);border-radius:9px;padding:12px}.meta span{display:block;font-size:11px;color:var(--muted);margin-bottom:4px}.meta strong{font-size:13px}.notice{margin-top:14px;padding:13px 14px;border-radius:9px;background:var(--primary-soft);border:1px solid #d9d5ff;color:#3f3a8f;font-size:13px;line-height:1.55}.notice.ok{background:var(--ok-soft);border-color:#b7ead8;color:var(--ok)}.section{margin-top:14px;padding:20px}.section-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:14px}.section-head h2{font-size:16px;margin:0 0 4px}.section-head small{color:var(--muted)}.loi{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:14px;border:1px solid var(--line);border-radius:9px;background:var(--soft)}.loi strong{display:block;font-size:13px}.loi span{display:block;font-size:11px;color:var(--muted);margin-top:3px}.btn{appearance:none;border:1px solid var(--line);border-radius:7px;background:#fff;color:var(--text);min-height:38px;padding:0 14px;font:inherit;font-size:13px;font-weight:650;display:inline-flex;align-items:center;justify-content:center;gap:7px;text-decoration:none;cursor:pointer}.btn.primary{background:var(--primary);border-color:var(--primary);color:#fff}.btn:disabled{opacity:.55;cursor:not-allowed}.docs{display:grid;gap:10px}.doc{border:1px solid var(--line);border-radius:10px;padding:14px;display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:14px}.doc-title{display:flex;align-items:flex-start;gap:10px}.num{width:28px;height:28px;border-radius:7px;background:var(--primary-soft);color:var(--primary);display:grid;place-items:center;font-size:12px;font-weight:750;flex:0 0 auto}.doc strong{display:block;font-size:13px}.doc small{display:block;color:var(--muted);font-size:11px;margin-top:4px;word-break:break-word}.status{display:inline-flex;align-items:center;min-height:24px;border-radius:999px;padding:0 9px;font-size:11px;font-weight:700;background:var(--warn-soft);color:var(--warn);margin-top:7px}.status.done{background:var(--ok-soft);color:var(--ok)}.upload{display:flex;align-items:center;gap:8px}.upload input{max-width:230px;font-size:12px}.footer-actions{display:flex;justify-content:flex-end;align-items:center;gap:10px;margin-top:14px;padding:17px 20px}.progress{font-size:12px;color:var(--muted);margin-right:auto}.toast{position:fixed;right:18px;bottom:18px;max-width:min(380px,calc(100vw - 36px));background:#101828;color:#fff;border-radius:8px;padding:11px 14px;font-size:12px;box-shadow:var(--shadow);display:none;z-index:20}.toast.show{display:block}.toast.bad{background:#b42318}@media(max-width:700px){.shell{width:min(100% - 20px,980px);margin:14px auto 30px}.hero,.section{padding:16px}.meta{grid-template-columns:1fr}.doc{grid-template-columns:1fr}.upload{align-items:stretch;flex-direction:column}.upload input{max-width:none;width:100%}.upload .btn{width:100%}.footer-actions{position:sticky;bottom:0;background:#fff;border-top:1px solid var(--line);flex-wrap:wrap}.progress{width:100%;margin:0}.btn.primary{flex:1}}
</style>
</head>
<body>
<main class="shell" data-preoffer-page
 data-upload-base="<?= esc(site_url('hrms/public/recruitment/pre-offer/document')) ?>"
 data-submit-endpoint="<?= esc(site_url('hrms/public/recruitment/pre-offer/submit')) ?>">
 <div class="brand"><strong><?= esc($company) ?></strong><span>Secure candidate document portal</span></div>
 <section class="card hero">
   <div class="eyebrow">Pre-Offer Verification</div>
   <h1>Hello, <?= esc($candidate) ?></h1>
   <p>You have been selected to proceed with document verification for <strong><?= esc($job) ?></strong>. Please upload the documents requested by HR.</p>
   <div class="meta">
     <div><span>Position</span><strong><?= esc($job) ?></strong></div>
     <div><span>Application</span><strong><?= esc((string)($token['job_code'] ?? '')) ?></strong></div>
     <div><span>Submission deadline</span><strong><?= esc($deadlineLabel) ?></strong></div>
   </div>
   <?php if (trim((string)($token['instructions'] ?? '')) !== ''): ?>
   <div class="notice"><strong>HR instructions</strong><br><?= nl2br(esc((string)$token['instructions'])) ?></div>
   <?php endif; ?>
   <?php if ($verifiedCase): ?><div class="notice ok"><strong>Verification complete.</strong> HR has verified the required documents. No further upload action is required.</div>
   <?php elseif ($caseStatus === 'correction_requested'): ?><div class="notice"><strong>Correction requested.</strong> Replace the document(s) marked Rejected, then submit again for HR review.</div>
   <?php elseif ($submitted): ?><div class="notice ok"><strong>Documents submitted.</strong> HR is reviewing your files. Uploads are temporarily locked until HR requests a correction.</div><?php endif; ?>
 </section>
 <section class="card section">
   <div class="section-head"><div><h2>Letter of Intent</h2><small>The same LOI was attached to your email.</small></div></div>
   <div class="loi"><div><strong><?= esc((string)($token['loi_original_name'] ?? 'Letter-of-Intent.pdf')) ?></strong><span>PDF · Version <?= esc((string)($token['loi_version'] ?? 1)) ?></span></div><a class="btn" href="<?= esc(site_url('hrms/public/recruitment/pre-offer/loi')) ?>" target="_blank" rel="noopener">View LOI</a></div>
 </section>
 <section class="card section">
   <div class="section-head"><div><h2>Required Documents</h2><small>PDF, JPG, PNG, WebP, DOC or DOCX · maximum 10 MB per file.</small></div></div>
   <div class="docs">
   <?php foreach ($requirements as $i => $doc):
       $hasFile = trim((string)($doc['candidate_storage_path'] ?? '')) !== '';
       $docStatus = (string)($doc['status'] ?? 'missing');
       $finalized = in_array($docStatus, array('verified','not_applicable'), true);
       $rejected = $docStatus === 'rejected';
       $rowCanEdit = $canEdit && !$finalized && ($caseStatus !== 'correction_requested' || $rejected || !$hasFile);
       $statusLabel = $docStatus === 'not_applicable' ? 'Not Applicable' : ucwords(str_replace('_',' ', $docStatus));
       if ($docStatus === 'missing') { $statusLabel = 'Required'; }
   ?>
     <article class="doc" data-doc-id="<?= (int)$doc['id'] ?>" data-doc-status="<?= esc($docStatus) ?>">
       <div class="doc-title"><span class="num"><?= (int)$i + 1 ?></span><div><strong><?= esc((string)$doc['document_label']) ?></strong><small data-file-name><?= $hasFile ? esc((string)$doc['candidate_original_name']) : ($docStatus === 'not_applicable' ? 'No file required' : 'No file uploaded yet') ?></small><span class="status<?= in_array($docStatus,array('verified','not_applicable'),true) ? ' done' : '' ?>" data-status><?= esc($statusLabel) ?></span><?php if ($rejected && trim((string)($doc['review_note'] ?? '')) !== ''): ?><small style="color:#b42318;margin-top:7px"><strong>HR feedback:</strong> <?= esc((string)$doc['review_note']) ?></small><?php endif; ?></div></div>
       <?php if ($rowCanEdit): ?>
       <form class="upload" data-upload-form enctype="multipart/form-data">
         <?= $csrf ?>
         <input type="file" name="document_file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" required>
         <button class="btn" type="submit"><?= $hasFile ? 'Replace' : 'Upload' ?></button>
       </form>
       <?php else: ?><div><small style="color:var(--muted)"><?= $verifiedCase || $finalized ? 'Finalized by HR' : 'Waiting for HR review' ?></small></div><?php endif; ?>
     </article>
   <?php endforeach; ?>
   </div>
 </section>
 <section class="card footer-actions">
   <span class="progress"><strong data-uploaded-count><?= (int)($summary['uploaded'] ?? 0) ?></strong> / <?= (int)($summary['required'] ?? count($requirements)) ?> documents uploaded</span>
   <?php if ($canEdit): ?><form data-submit-form style="margin:0"><?= $csrf ?><button class="btn primary" type="submit" <?= empty($summary['all_uploaded']) ? 'disabled' : '' ?>><?= $caseStatus === 'correction_requested' ? 'Submit Corrections' : 'Submit Documents' ?></button></form><?php endif; ?>
 </section>
</main>
<div class="toast" data-toast></div>
<script>
(function(){
var root=document.querySelector('[data-preoffer-page]'),toast=document.querySelector('[data-toast]');if(!root)return;
function show(msg,bad){toast.textContent=msg||'';toast.className='toast show'+(bad?' bad':'');clearTimeout(window.__preToast);window.__preToast=setTimeout(function(){toast.className='toast';},3600);}
function updateCsrf(d){if(!d||!d.csrf||!d.csrf.name)return;document.querySelectorAll('input[name="'+d.csrf.name.replace(/"/g,'')+'"]').forEach(function(i){i.value=d.csrf.hash||'';});}
function json(r){return r.json().catch(function(){return{};}).then(function(d){updateCsrf(d);if(!r.ok||d.success===false)throw new Error(d.message||'Request failed.');return d;});}
function sync(){var docs=Array.prototype.slice.call(document.querySelectorAll('[data-doc-id]')),n=docs.filter(function(x){var st=String(x.getAttribute('data-doc-status')||'');return ['uploaded','submitted','verified','not_applicable'].indexOf(st)>=0||!!x.querySelector('[data-file-name]')&&x.querySelector('[data-file-name]').textContent!=='No file uploaded yet';}).length,total=docs.length,c=document.querySelector('[data-uploaded-count]'),b=document.querySelector('[data-submit-form] button');if(c)c.textContent=n;if(b)b.disabled=n<total;}
document.querySelectorAll('[data-upload-form]').forEach(function(form){form.addEventListener('submit',function(e){e.preventDefault();var card=form.closest('[data-doc-id]'),id=card.getAttribute('data-doc-id'),btn=form.querySelector('button'),file=form.querySelector('input[type=file]');if(!file.files||!file.files[0]){show('Choose a document first.',true);return;}btn.disabled=true;var fd=new FormData(form);fetch(root.dataset.uploadBase+'/'+encodeURIComponent(id)+'/upload',{method:'POST',body:fd,credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'}}).then(json).then(function(){card.querySelector('[data-file-name]').textContent=file.files[0].name;var st=card.querySelector('[data-status]');st.textContent='Uploaded';st.classList.remove('done');card.setAttribute('data-doc-status','uploaded');btn.textContent='Replace';file.value='';sync();show('Document uploaded.');}).catch(function(err){show(err.message,true);}).finally(function(){btn.disabled=false;});});});
var submit=document.querySelector('[data-submit-form]');if(submit)submit.addEventListener('submit',function(e){e.preventDefault();var b=submit.querySelector('button');b.disabled=true;fetch(root.dataset.submitEndpoint,{method:'POST',body:new FormData(submit),credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'}}).then(json).then(function(d){show(d.message||'Documents submitted.');setTimeout(function(){location.reload();},700);}).catch(function(err){show(err.message,true);sync();});});
sync();
})();
</script>
</body>
</html>
