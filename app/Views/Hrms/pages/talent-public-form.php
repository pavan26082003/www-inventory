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
$formDescription = $form['form_description'] ?? 'Please fill the details carefully. HR will review your submission.';
$fields = is_array($schema['fields'] ?? null) ? $schema['fields'] : array();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= hrms_public_e($formTitle) ?></title>
    <style>
        :root{--bg:#f3faf5;--surface:#fff;--soft:#f6fbf8;--text:#0f231d;--deep:#071812;--muted:#60776f;--border:#d8e7dd;--primary:#00966c;--primary-soft:#dff4eb;--grad:linear-gradient(135deg,#00a884,#008c66);--shadow:0 1px 2px rgba(15,35,29,.06),0 1px 8px rgba(15,35,29,.04);--focus:0 0 0 4px rgba(0,150,108,.12)}
        *{box-sizing:border-box}body{margin:0;min-height:100vh;font-family:Outfit,system-ui,-apple-system,Segoe UI,sans-serif;background:radial-gradient(circle at top left,rgba(0,150,108,.12),transparent 34%),var(--bg);color:var(--text);display:grid;place-items:center;padding:24px}.public-form{width:min(880px,100%);display:grid;gap:16px}.hero,.card{background:var(--surface);border:1px solid var(--border);border-radius:24px;box-shadow:var(--shadow)}.hero{padding:28px}.kicker{display:inline-flex;height:30px;align-items:center;padding:0 12px;border-radius:999px;background:var(--primary-soft);color:var(--primary);font-size:11px;font-weight:900;text-transform:uppercase;letter-spacing:.05em}.hero h1{margin:12px 0 0;color:var(--deep);font-size:clamp(26px,4vw,42px);font-weight:950;letter-spacing:-.055em;line-height:1}.hero p{max-width:680px;margin:10px 0 0;color:var(--muted);font-size:14px;font-weight:650;line-height:1.6}.card{padding:22px}.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.field{display:grid;gap:7px}.field.full{grid-column:1/-1}.field label{color:var(--deep);font-size:12px;font-weight:900}.field small{color:var(--muted);font-weight:700}.input{width:100%;min-height:44px;border:1px solid var(--border);border-radius:14px;background:var(--soft);color:var(--deep);padding:0 13px;font:inherit;font-size:14px;font-weight:650}.input[type=file]{padding:10px 13px}textarea.input{min-height:96px;padding-top:12px;resize:vertical}.input:focus{outline:0;background:var(--surface);box-shadow:var(--focus);border-color:rgba(0,150,108,.35)}.actions{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-top:18px}.btn{min-height:46px;border:0;border-radius:15px;background:var(--grad);color:#fff;padding:0 20px;font-size:14px;font-weight:900;cursor:pointer}.status{font-size:13px;font-weight:800;color:var(--muted)}.status.ok{color:#008c66}.status.err{color:#b91c1c}@media(max-width:700px){body{padding:16px}.hero,.card{border-radius:20px;padding:20px}.form-grid{grid-template-columns:1fr}}
    </style>
</head>
<body>
<main class="public-form">
    <section class="hero">
        <span class="kicker"><?= hrms_public_e(str_replace('_', ' ', $form['form_type'] ?? 'public form')) ?></span>
        <h1><?= hrms_public_e($formTitle) ?></h1>
        <p><?= hrms_public_e($formDescription) ?></p>
    </section>

    <section class="card">
        <form id="hrmsPublicTalentForm" enctype="multipart/form-data">
            <?php if (function_exists('csrf_field')): ?>
                <?= csrf_field() ?>
            <?php endif; ?>
            <div class="form-grid">
                <?php foreach ($fields as $field): ?>
                    <?php
                    $key = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) ($field['key'] ?? ''));
                    if ($key === '') { continue; }
                    $label = (string) ($field['label'] ?? $key);
                    $type = (string) ($field['type'] ?? 'text');
                    $required = !empty($field['required']);
                    $isFull = in_array($type, array('textarea','file'), true);
                    ?>
                    <div class="field <?= $isFull ? 'full' : '' ?>">
                        <label for="field_<?= hrms_public_e($key) ?>"><?= hrms_public_e($label) ?><?= $required ? ' *' : '' ?></label>
                        <?php if ($type === 'textarea'): ?>
                            <textarea class="input" id="field_<?= hrms_public_e($key) ?>" name="<?= hrms_public_e($key) ?>" <?= $required ? 'required' : '' ?>></textarea>
                        <?php elseif ($type === 'select'): ?>
                            <select class="input" id="field_<?= hrms_public_e($key) ?>" name="<?= hrms_public_e($key) ?>" <?= $required ? 'required' : '' ?>>
                                <option value="">Select</option>
                                <?php foreach ((array) ($field['options'] ?? array()) as $option): ?>
                                    <option value="<?= hrms_public_e($option['value'] ?? '') ?>"><?= hrms_public_e($option['label'] ?? ($option['value'] ?? '')) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php elseif ($type === 'file'): ?>
                            <input class="input" type="file" id="field_<?= hrms_public_e($key) ?>" name="<?= hrms_public_e($key) ?>" <?= $required ? 'required' : '' ?>>
                            <small>Maximum recommended size: 10 MB.</small>
                        <?php else: ?>
                            <input class="input" type="<?= hrms_public_e(in_array($type, array('text','email','number','date','tel','url'), true) ? $type : 'text') ?>" id="field_<?= hrms_public_e($key) ?>" name="<?= hrms_public_e($key) ?>" <?= $required ? 'required' : '' ?>>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="actions">
                <button class="btn" type="submit">Submit Details</button>
                <span class="status" id="formStatus">Your details will be reviewed by HR.</span>
            </div>
        </form>
    </section>
</main>
<script>
(function(){
    var form = document.getElementById('hrmsPublicTalentForm');
    var status = document.getElementById('formStatus');
    if (!form) return;
    form.addEventListener('submit', function(event){
        event.preventDefault();
        status.className = 'status';
        status.textContent = 'Submitting...';
        fetch("<?= site_url('hrms/public/talent/form/' . hrms_public_e($token) . '/submit') ?>", {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: {'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}
        }).then(function(res){ return res.json().then(function(json){ json._status = res.status; return json; }); })
          .then(function(json){
              if (!json.success) throw new Error(json.message || 'Unable to submit form.');
              status.className = 'status ok';
              status.textContent = json.message || 'Submitted successfully.';
              form.reset();
          }).catch(function(error){
              status.className = 'status err';
              status.textContent = error.message || 'Unable to submit form.';
          });
    });
})();
</script>
</body>
</html>
