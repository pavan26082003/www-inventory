<?php
if (!function_exists('hrms_public_e')) {
    function hrms_public_e($value) {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
$formTitle = $form['form_title'] ?? '';
if ($formTitle === '') {
    $formTitle = ($form['job_title'] ?? '') !== '' ? ($form['job_title'] . ' Application') : 'Submit Your Details';
}
$formDescription = $form['form_description'] ?? 'Please complete the details below. HR will review your submission.';
$fields = is_array($schema['fields'] ?? null) ? $schema['fields'] : array();
$prefillContext = is_array($schema['intake_context'] ?? null) ? $schema['intake_context'] : array();
$formTypeLabel = str_replace('_', ' ', (string) ($form['form_type'] ?? 'public form'));
?>
<!doctype html>
<html lang="en" data-theme="light" data-ems-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= hrms_public_e($formTitle) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;550;600&display=swap" rel="stylesheet">
<style>
:root{
  color-scheme:light;
  --pf-bg:var(--ems-body-bg,#f3f6fa);--pf-surface:var(--ems-surface,#ffffff);--pf-soft:var(--ems-surface-soft,#f8fafc);--pf-control:var(--ems-control-bg,#ffffff);--pf-hover:var(--ems-control-hover-bg,#f8fafc);--pf-text:var(--ems-text,#101828);--pf-deep:var(--ems-text-deep,#101828);--pf-muted:var(--ems-muted,#667085);--pf-border:var(--ems-border-card,#d9dee8);--pf-line:var(--ems-border-light,#eef2f7);--pf-control-border:var(--ems-border-control,#c8d0dc);--pf-primary:var(--ems-primary,#344054);--pf-primary-soft:var(--ems-primary-soft,#eef2f7);--pf-gradient:var(--ems-primary-gradient,linear-gradient(135deg,#344054,#1f2937));--pf-shadow:var(--ems-shadow-card,0 1px 2px rgba(16,24,40,.05));--pf-focus:var(--ems-shadow-focus,0 0 0 3px rgba(37,99,235,.12));--pf-red:var(--ems-red,#dc2626);--pf-green:var(--ems-green,#059669)
}
*{box-sizing:border-box}html{min-height:100%;color-scheme:light}body{margin:0;color-scheme:light;min-height:100vh;font-family:"Outfit",ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;background:var(--pf-bg);color:var(--pf-text);padding:1.5rem;text-rendering:geometricPrecision;-webkit-font-smoothing:antialiased}.wrap{width:min(980px,100%);margin:0 auto;display:grid;gap:1rem}.hero,.form-card,.success-card{background:var(--pf-surface);border:1px solid var(--pf-border);border-radius:8px;box-shadow:var(--pf-shadow)}.hero{padding:1.5rem;display:grid;grid-template-columns:1fr auto;gap:1rem;align-items:start}.kicker{width:max-content;min-height:1.875rem;display:inline-flex;align-items:center;padding:0 .75rem;border-radius:5px;background:var(--pf-primary-soft);color:var(--pf-primary);font-size:.7rem;font-weight:600;text-transform:uppercase;letter-spacing:.06em}.hero h1{margin:.8rem 0 0;color:var(--pf-deep);font-size:clamp(1.75rem,4vw,2.4rem);font-weight:600;letter-spacing:-.04em;line-height:1.08}.hero p{max-width:700px;margin:.75rem 0 0;color:var(--pf-muted);font-size:.92rem;font-weight:500;line-height:1.6}.badge-box{min-width:160px;border:1px solid var(--pf-line);border-radius:8px;background:var(--pf-soft);padding:.875rem}.badge-box small{display:block;color:var(--pf-muted);font-size:.7rem;font-weight:600;text-transform:uppercase;letter-spacing:.05em}.badge-box strong{display:block;margin-top:.3rem;color:var(--pf-deep);font-size:1rem;font-weight:600}.form-card{padding:1.25rem}.section-title{display:flex;align-items:center;gap:.625rem;margin-bottom:1rem}.section-title span{width:2rem;height:2rem;display:grid;place-items:center;border-radius:8px;background:var(--pf-primary-soft);color:var(--pf-primary);font-weight:600}.section-title h2{margin:0;color:var(--pf-deep);font-size:1rem;font-weight:600;letter-spacing:-.015em}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.9rem}.field{display:grid;gap:.45rem}.field.full{grid-column:1/-1}.label-row{display:flex;justify-content:space-between;gap:.5rem;align-items:center}.field label{color:var(--pf-deep);font-size:.8rem;font-weight:500}.req{color:var(--pf-red)}.hint{color:var(--pf-muted);font-size:.72rem;font-weight:500}.input{width:100%;min-height:2.75rem;border:1px solid var(--pf-control-border);border-radius:6px;background:var(--pf-control);color:var(--pf-deep);padding:0 .875rem;font:inherit;font-size:.9rem;font-weight:500}.input[type=file]{padding:.7rem .875rem;height:auto}.input[type=checkbox]{width:1.05rem;height:1.05rem;min-height:1.05rem;accent-color:var(--pf-primary)}textarea.input{min-height:6.25rem;padding-top:.75rem;resize:vertical}.input:focus{outline:0;background:var(--pf-surface);border-color:var(--pf-primary);box-shadow:var(--pf-focus)}.check-field{min-height:2.75rem;display:flex;align-items:center;gap:.625rem;border:1px solid var(--pf-control-border);border-radius:6px;background:var(--pf-control);padding:0 .875rem}.actions{display:flex;align-items:center;gap:.75rem;flex-wrap:wrap;margin-top:1.25rem}.btn{min-height:2.75rem;border:0;border-radius:6px;background:var(--pf-gradient);color:var(--pf-surface);padding:0 1.25rem;font-size:.9rem;font-weight:600;cursor:pointer;box-shadow:var(--pf-shadow)}.btn:disabled{opacity:.65;cursor:not-allowed}.status{font-size:.82rem;font-weight:500;color:var(--pf-muted)}.status.ok{color:var(--pf-green)}.status.err{color:var(--pf-red)}.success-card{display:none;padding:1.75rem;text-align:center}.success-card.show{display:block}.success-icon{width:3rem;height:3rem;border-radius:8px;background:var(--pf-primary-soft);color:var(--pf-primary);display:grid;place-items:center;margin:0 auto .875rem;font-size:1.4rem;font-weight:600}.success-card h2{margin:0;color:var(--pf-deep);font-size:1.35rem;font-weight:600}.success-card p{margin:.625rem auto 0;color:var(--pf-muted);max-width:520px;font-size:.9rem;font-weight:500;line-height:1.6}@media(max-width:760px){body{padding:1rem}.hero{grid-template-columns:1fr;padding:1.25rem}.form-card{padding:1rem}.grid{grid-template-columns:1fr}.badge-box{min-width:0}.actions .btn{width:100%}}
</style>
</head>
<body>
<main class="wrap">
  <section class="hero">
    <div>
      <span class="kicker"><?= hrms_public_e($formTypeLabel) ?></span>
      <h1><?= hrms_public_e($formTitle) ?></h1>
      <p><?= hrms_public_e($formDescription) ?></p>
    </div>
    <aside class="badge-box"><small>Secure form</small><strong>Token verified</strong></aside>
  </section>

  <section class="success-card" id="successCard">
    <div class="success-icon">✓</div>
    <h2>Submitted successfully</h2>
    <p>Your details have been submitted. HR will review the information, verify your eFactor registration, and then create the employee record.</p>
  </section>

  <section class="form-card" id="formCard">
    <div class="section-title"><span>1</span><h2>Details</h2></div>
    <form id="hrmsPublicTalentForm" enctype="multipart/form-data">
      <?php if (function_exists('csrf_field')): ?><?= csrf_field() ?><?php endif; ?>
      <div class="grid">
        <?php foreach ($fields as $field): ?>
          <?php
          $key = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) ($field['key'] ?? ''));
          if ($key === '') { continue; }
          $label = (string) ($field['label'] ?? $key);
          $type = (string) ($field['type'] ?? 'text');
          $required = !empty($field['required']);
          $placeholder = (string) ($field['placeholder'] ?? '');
          $prefillValue = '';
          if ($key === 'email' && !empty($prefillContext['prefill_email'])) { $prefillValue = (string) $prefillContext['prefill_email']; }
          if ($key === 'mobile' && !empty($prefillContext['prefill_mobile'])) { $prefillValue = (string) $prefillContext['prefill_mobile']; }
          $isLockedPrefill = in_array($key, array('email','mobile'), true) && $prefillValue !== '' && ($form['form_type'] ?? '') === 'employee_intake';
          $isFull = in_array($type, array('textarea','file'), true);
          ?>
          <div class="field <?= $isFull ? 'full' : '' ?>">
            <?php if ($type === 'checkbox'): ?>
              <div class="check-field">
                <input type="checkbox" id="field_<?= hrms_public_e($key) ?>" name="<?= hrms_public_e($key) ?>" value="1" <?= $required ? 'required' : '' ?>>
                <label for="field_<?= hrms_public_e($key) ?>"><?= hrms_public_e($label) ?><?= $required ? ' <span class="req">*</span>' : '' ?></label>
              </div>
            <?php else: ?>
              <div class="label-row"><label for="field_<?= hrms_public_e($key) ?>"><?= hrms_public_e($label) ?><?= $required ? ' <span class="req">*</span>' : '' ?></label><?php if ($type === 'file'): ?><span class="hint">Max 10 MB</span><?php endif; ?></div>
              <?php if ($type === 'textarea'): ?>
                <textarea class="input" id="field_<?= hrms_public_e($key) ?>" name="<?= hrms_public_e($key) ?>" placeholder="<?= hrms_public_e($placeholder) ?>" <?= $required ? 'required' : '' ?>></textarea>
              <?php elseif ($type === 'select'): ?>
                <select class="input" id="field_<?= hrms_public_e($key) ?>" name="<?= hrms_public_e($key) ?>" <?= $required ? 'required' : '' ?>>
                  <option value="">Select</option>
                  <?php foreach ((array) ($field['options'] ?? array()) as $option): ?>
                    <option value="<?= hrms_public_e($option['value'] ?? '') ?>"><?= hrms_public_e($option['label'] ?? ($option['value'] ?? '')) ?></option>
                  <?php endforeach; ?>
                </select>
              <?php elseif ($type === 'file'): ?>
                <input class="input" type="file" id="field_<?= hrms_public_e($key) ?>" name="<?= hrms_public_e($key) ?>" <?= $required ? 'required' : '' ?>>
              <?php else: ?>
                <input class="input" type="<?= hrms_public_e(in_array($type, array('text','email','number','date','tel','url'), true) ? $type : 'text') ?>" id="field_<?= hrms_public_e($key) ?>" name="<?= hrms_public_e($key) ?>" value="<?= hrms_public_e($prefillValue) ?>" placeholder="<?= hrms_public_e($placeholder) ?>" <?= $required ? 'required' : '' ?> <?= $isLockedPrefill ? 'readonly' : '' ?>>
                <?php if ($isLockedPrefill): ?><span class="hint">Locked to the eFactor account selected by HR.</span><?php endif; ?>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="actions">
        <button class="btn" type="submit" id="submitBtn">Submit Details</button>
        <span class="status" id="formStatus">Your details will be reviewed by HR.</span>
      </div>
    </form>
  </section>
</main>
<script>
(function(){var form=document.getElementById('hrmsPublicTalentForm'),status=document.getElementById('formStatus'),btn=document.getElementById('submitBtn'),success=document.getElementById('successCard'),card=document.getElementById('formCard');if(!form)return;form.addEventListener('submit',function(event){event.preventDefault();status.className='status';status.textContent='Submitting...';btn.disabled=true;fetch("<?= site_url('hrms/public/talent/form/' . hrms_public_e($token) . '/submit') ?>",{method:'POST',body:new FormData(form),credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}}).then(function(res){return res.json().then(function(json){json._status=res.status;return json;});}).then(function(json){if(!json.success)throw new Error(json.message||'Unable to submit form.');status.className='status ok';status.textContent=json.message||'Submitted successfully.';card.style.display='none';success.classList.add('show');form.reset();}).catch(function(error){status.className='status err';status.textContent=error.message||'Unable to submit form.';btn.disabled=false;});});})();
</script>
</body>
</html>
