<?php
$acknowledgement = is_array($acknowledgement ?? null) ? $acknowledgement : array('state' => 'invalid', 'message' => 'This acknowledgement link is unavailable.');
$state = (string) ($acknowledgement['state'] ?? 'invalid');
$active = $state === 'active';
$respondUrl = site_url('hrms/public/recruitment/acknowledgement/' . rawurlencode((string) ($token ?? '')) . '/respond');
$esc = static function ($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); };
?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="robots" content="noindex,nofollow,noarchive">
  <title><?= $active ? 'Onboarding acknowledgement' : 'Acknowledgement status' ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600&display=swap" rel="stylesheet">
  <style>
    :root{--ack-font:'Outfit',system-ui,sans-serif;--ack-bg:#f4f6fb;--ack-surface:#fff;--ack-soft:#f8f9fc;--ack-text:#182033;--ack-muted:#667085;--ack-border:#dfe3eb;--ack-primary:#4f46e5;--ack-primary-hover:#4338ca;--ack-primary-soft:#eef2ff;--ack-on-primary:#fff;--ack-success:#027a48;--ack-success-soft:#ecfdf3;--ack-danger:#b42318;--ack-danger-soft:#fef3f2;--ack-shadow:0 16px 40px rgba(16,24,40,.1);--ack-focus:0 0 0 3px rgba(79,70,229,.2)}
    [data-theme="dark"]{--ack-bg:#0e1320;--ack-surface:#161d2d;--ack-soft:#1c2537;--ack-text:#eef2f8;--ack-muted:#aab4c5;--ack-border:#303b50;--ack-primary:#8b83ff;--ack-primary-hover:#a49eff;--ack-primary-soft:#292752;--ack-on-primary:#101424;--ack-success:#6ce9a6;--ack-success-soft:#15352a;--ack-danger:#ff8f87;--ack-danger-soft:#3a2227;--ack-shadow:0 18px 48px rgba(0,0,0,.34);--ack-focus:0 0 0 3px rgba(139,131,255,.28)}
    *{box-sizing:border-box}html,body{margin:0;min-height:100%;overflow-x:hidden}body{font-family:var(--ack-font);background:var(--ack-bg);color:var(--ack-text)}button,input{font:inherit}.ack-shell{width:min(920px,calc(100% - 32px));margin:0 auto;padding:24px 0 48px}.ack-top{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:18px}.ack-brand{display:flex;align-items:center;gap:10px;font-weight:600}.ack-mark{display:grid;place-items:center;width:34px;height:34px;border-radius:8px;background:var(--ack-primary);color:var(--ack-on-primary)}.ack-theme,.ack-button{min-height:40px;padding:0 14px;border:1px solid var(--ack-border);border-radius:6px;background:var(--ack-surface);color:var(--ack-text);font-weight:500;cursor:pointer}.ack-theme:focus-visible,.ack-button:focus-visible,input:focus-visible{outline:none;box-shadow:var(--ack-focus)}.ack-card{overflow:hidden;border:1px solid var(--ack-border);border-radius:8px;background:var(--ack-surface);box-shadow:var(--ack-shadow)}.ack-head{padding:24px 28px;border-bottom:1px solid var(--ack-border);background:var(--ack-soft)}.ack-chip{display:inline-flex;padding:4px 8px;border-radius:5px;background:var(--ack-primary-soft);color:var(--ack-primary);font-size:13px;font-weight:600}.ack-head h1{margin:12px 0 5px;font-size:clamp(24px,4vw,34px);font-weight:600;line-height:1.2}.ack-head p{margin:0;color:var(--ack-muted)}.ack-letter{padding:28px;line-height:1.65;overflow-wrap:anywhere}.ack-letter img,.ack-letter table{max-width:100%}.ack-actions{padding:22px 28px;border-top:1px solid var(--ack-border);background:var(--ack-soft)}.ack-field{display:grid;gap:6px;margin-bottom:14px}.ack-field label{font-size:13px;color:var(--ack-muted)}.ack-field input{width:100%;min-height:42px;padding:0 11px;border:1px solid var(--ack-border);border-radius:6px;background:var(--ack-surface);color:var(--ack-text)}.ack-check{display:flex;align-items:flex-start;gap:10px;color:var(--ack-muted);font-size:14px}.ack-check input{margin-top:3px;accent-color:var(--ack-primary)}.ack-button.primary{margin-top:18px;border-color:var(--ack-primary);background:var(--ack-primary);color:var(--ack-on-primary)}.ack-button.primary:hover{background:var(--ack-primary-hover)}.ack-button:disabled{cursor:not-allowed;opacity:.6}.ack-live{min-height:22px;margin-top:12px;color:var(--ack-muted)}.ack-message{padding:18px;border-radius:8px;background:var(--ack-primary-soft)}.ack-message.success{background:var(--ack-success-soft);color:var(--ack-success)}.ack-message.error{background:var(--ack-danger-soft);color:var(--ack-danger)}.ack-state{padding:46px 28px;text-align:center}.ack-state h1{font-size:28px;font-weight:600}.ack-state p{margin:8px auto 0;max-width:580px;color:var(--ack-muted)}
    @media(max-width:680px){.ack-shell{width:min(100% - 20px,920px);padding-top:12px}.ack-head,.ack-letter,.ack-actions{padding:20px}.ack-button{width:100%}}
  </style>
</head>
<body>
<main class="ack-shell">
  <header class="ack-top"><div class="ack-brand"><span class="ack-mark" aria-hidden="true">HR</span><span><?= $esc($acknowledgement['brand_name'] ?? 'Recruitment') ?></span></div><button class="ack-theme" type="button" data-theme-toggle>Dark theme</button></header>
  <section class="ack-card">
    <?php if ($active): ?>
      <header class="ack-head"><span class="ack-chip">Secure onboarding acknowledgement</span><h1><?= $esc($acknowledgement['title'] ?? 'Onboarding acknowledgement') ?></h1><p>Hello <?= $esc($acknowledgement['candidate_name'] ?? 'Candidate') ?>. Review the complete snapshot before accepting.</p></header>
      <article class="ack-letter" aria-label="Onboarding acknowledgement content"><?= (string) ($acknowledgement['body_html'] ?? '') ?></article>
      <div class="ack-actions">
        <div class="ack-field"><label for="ack-signer">Your full name</label><input id="ack-signer" data-signer maxlength="180" value="<?= $esc($acknowledgement['candidate_name'] ?? '') ?>" autocomplete="name"></div>
        <label class="ack-check"><input type="checkbox" data-accept><span>I have read this complete acknowledgement and confirm my acceptance applies to this exact immutable version.</span></label>
        <button class="ack-button primary" type="button" data-submit>Accept acknowledgement</button>
        <div class="ack-live" role="status" aria-live="polite" data-live></div>
      </div>
    <?php else: ?>
      <div class="ack-state"><div class="ack-message <?= $state === 'resolved' ? 'success' : 'error' ?>"><h1>Acknowledgement status</h1><p><?= $esc($acknowledgement['message'] ?? 'This acknowledgement link is unavailable.') ?></p></div></div>
    <?php endif; ?>
  </section>
</main>
<script>
(function(){'use strict';var root=document.documentElement,toggle=document.querySelector('[data-theme-toggle]'),saved='';try{saved=localStorage.getItem('hrms-theme')||'';}catch(e){}if(saved==='dark'||saved==='light'){root.dataset.theme=saved;}function label(){if(toggle)toggle.textContent=root.dataset.theme==='dark'?'Light theme':'Dark theme';}label();if(toggle)toggle.addEventListener('click',function(){root.dataset.theme=root.dataset.theme==='dark'?'light':'dark';try{localStorage.setItem('hrms-theme',root.dataset.theme);}catch(e){}label();});var submit=document.querySelector('[data-submit]');if(!submit)return;var accept=document.querySelector('[data-accept]'),signer=document.querySelector('[data-signer]'),live=document.querySelector('[data-live]');submit.addEventListener('click',function(){if(!signer.value.trim()){live.textContent='Enter your full name.';signer.focus();return;}if(!accept.checked){live.textContent='Confirm that you reviewed the complete acknowledgement.';accept.focus();return;}submit.disabled=true;live.textContent='Recording your acknowledgement…';var data=new FormData();data.append('signer_name',signer.value.trim());data.append('acknowledge','1');fetch(<?= json_encode($respondUrl) ?>,{method:'POST',body:data,headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(r){return r.json().then(function(j){if(!r.ok||j.success===false)throw new Error(j.message||'Unable to record acknowledgement.');return j;});}).then(function(j){document.querySelector('.ack-actions').innerHTML='<div class="ack-message success" role="status">'+String(j.message).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];})+'</div>';}).catch(function(e){live.textContent=e.message;submit.disabled=false;});});})();
</script>
</body>
</html>
