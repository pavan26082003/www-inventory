<?php
/**
 * Public candidate application. One form; split into pages only when it would exceed ~2 screens.
 * Styles: HRMS_Assets/css/careers-public.css. PHP 7.4.
 * Data: $token, $form, $schema, $sourceToken, $sourceContext, $referralToken, $referralContext, $company, $jobSummary.
 */
require_once __DIR__ . '/careers/helpers.php';

if (!function_exists('cp_field_group')) {
    function cp_field_group(array $field)
    {
        $key = strtolower((string) ($field['key'] ?? ''));
        $type = strtolower((string) ($field['type'] ?? 'text'));
        if ($type === 'file') { return 'documents'; }
        if (preg_match('/(name|email|mobile|phone|address|city|state|country|dob|birth|gender)/', $key)) { return 'personal'; }
        if (preg_match('/(experience|company|designation|role|ctc|salary|notice|skill|linkedin|portfolio|qualification|education)/', $key)) { return 'professional'; }
        return 'additional';
    }
}
if (!function_exists('cp_input_type')) {
    function cp_input_type($key, $type)
    {
        $key = strtolower((string) $key); $type = strtolower((string) $type);
        if (preg_match('/(mobile|phone|telephone)/', $key)) { return 'tel'; }
        return in_array($type, array('text', 'email', 'number', 'date', 'tel', 'url'), true) ? $type : 'text';
    }
}
if (!function_exists('cp_autocomplete')) {
    function cp_autocomplete($key)
    {
        $map = array('full_name' => 'name', 'name' => 'name', 'email' => 'email', 'mobile' => 'tel', 'phone' => 'tel', 'current_company' => 'organization');
        return $map[$key] ?? '';
    }
}
if (!function_exists('cp_field_help')) {
    function cp_field_help($key, $type)
    {
        $key = strtolower((string) $key);
        if ($type === 'file') { return 'PDF, DOC, DOCX, JPG, PNG or WEBP. Maximum 10 MB.'; }
        if ($key === 'email') { return 'Use an email address you check regularly.'; }
        if (preg_match('/(mobile|phone)/', $key)) { return 'Include the number HR should use for follow-up.'; }
        if (strpos($key, 'experience') !== false) { return 'Total professional experience in years.'; }
        if (strpos($key, 'notice') !== false) { return 'Your current notice period in days.'; }
        return '';
    }
}
if (!function_exists('cp_is_internal_title')) {
    function cp_is_internal_title($value)
    {
        $value = trim((string) preg_replace('/\s+Application$/i', '', (string) $value));
        return $value !== '' && (bool) preg_match('/^(?:RP|REQ|TEST|CASE)[A-Z0-9_-]*\b|\bwithin\s+plan\b/i', $value);
    }
}

$form = is_array($form ?? null) ? $form : array();
$jobSummary = is_array($jobSummary ?? null) ? $jobSummary : array();
$cp = cp_company($company ?? array());
$token = (string) ($token ?? '');
$fields = is_array($schema['fields'] ?? null) ? $schema['fields'] : array();
$sourceToken = (string) ($sourceToken ?? '');
$sourceContext = is_array($sourceContext ?? null) ? $sourceContext : array();
$referralToken = (string) ($referralToken ?? '');
$referralContext = is_array($referralContext ?? null) ? $referralContext : array();
$isReferral = !empty($referralContext['referral_link_id']);
$sourceLabel = $isReferral ? 'Employee Referral' : trim((string) ($sourceContext['source_label'] ?? ''));

$jobTitle = cp_role_title($form['job_title'] ?? '', $jobSummary['designation_name'] ?? '');
if (cp_is_internal_title($jobTitle)) { $jobTitle = ''; }
$formTitle = trim((string) ($form['form_title'] ?? ''));
if ($formTitle === '' || cp_is_internal_title($formTitle)) { $formTitle = $jobTitle !== '' ? $jobTitle . ' application' : 'Application form'; }
$formDescription = trim((string) ($form['form_description'] ?? ''));
if ($formDescription === '') { $formDescription = 'Complete the steps below. The recruitment team will review your profile for this opportunity.'; }
$heading = $jobTitle !== '' ? 'Apply for ' . $jobTitle : $formTitle;

$department = trim((string) ($jobSummary['department_name'] ?? ''));
$location = trim((string) ($jobSummary['branch_name'] ?? ''));
$employment = trim((string) ($jobSummary['employment_type'] ?? '')) !== '' ? cp_label($jobSummary['employment_type']) : '';

$backUrl = '';
if ($sourceToken !== '') {
    $backUrl = site_url('hrms/public/recruitment/job/' . rawurlencode($sourceToken));
    if ($referralToken !== '') { $backUrl .= '?ref=' . rawurlencode($referralToken); }
}

$groupedFields = array('personal' => array(), 'professional' => array(), 'documents' => array(), 'additional' => array());
foreach ($fields as $field) { $groupedFields[cp_field_group((array) $field)][] = $field; }
$groupMeta = array(
    'personal' => array('Personal information', 'How the recruitment team can identify and contact you.', 'user-round'),
    'professional' => array('Professional information', 'A concise view of your experience and availability.', 'briefcase-business'),
    'documents' => array('Resume and documents', 'Attach the files requested for this application.', 'file-up'),
    'additional' => array('Additional information', 'Other details requested for this application.', 'list-plus'),
);
$activeGroups = array();
foreach ($groupedFields as $gk => $gf) { if (!empty($gf)) { $activeGroups[] = $gk; } }
$requiredTotal = 0;
foreach ($fields as $f) { if (!empty($f['required'])) { $requiredTotal++; } }

$cp_title = $heading . ' · ' . $cp['company_name'];
$cp_description = 'Apply securely to ' . $cp['company_name'] . '.';
$cp_nav = array();
if ($cp['careers_url'] !== '') { $cp_nav[] = array('label' => 'All jobs', 'href' => $cp['careers_url'], 'key' => 'jobs'); }
if ($backUrl !== '') { $cp_nav[] = array('label' => 'This role', 'href' => $backUrl, 'key' => 'role'); }
$cp_nav[] = array('label' => 'Apply', 'href' => '#top', 'key' => 'apply');
$cp_active = 'apply';
$cp_cta = null;
$submitUrl = site_url('hrms/public/recruitment/form/' . rawurlencode($token) . '/submit');
?>
<!doctype html>
<html lang="en" data-theme="light" data-ems-theme="light">
<head>
<?php include __DIR__ . '/careers/head.php'; ?>
</head>
<body class="cp-body cp-application-page" id="top">
<?php include __DIR__ . '/careers/nav.php'; ?>

<main>
  <div class="cp-wrap cp-page cp-joined-page">
    <header class="cp-hero2" aria-labelledby="applicationHeading">
      <div class="cp-hero2-in is-single">
        <div>
          <?php if ($backUrl !== ''): ?><nav class="cp-crumbs" aria-label="Breadcrumb"><a href="<?= cp_e($backUrl) ?>"><i data-lucide="arrow-left"></i>Back to role</a></nav><?php endif; ?>
          <span class="cp-eyebrow">Secure application</span>
          <h1 id="applicationHeading"><?= cp_e($heading) ?></h1>
          <p class="cp-lead"><?= cp_e($formDescription) ?></p>
        </div>

      </div>
    </header>
    <div class="cp-apply-layout" data-application-layout>
      <div class="cp-apply-main">
        <form class="cp-card cp-form-card" id="hrmsPublicRecruitmentForm" enctype="multipart/form-data" novalidate>
          <?php if (function_exists('csrf_field')): ?><?= csrf_field() ?><?php endif; ?>
          <?php if ($sourceToken !== ''): ?><input type="hidden" name="source_token" value="<?= cp_e($sourceToken) ?>"><?php endif; ?>
          <?php if ($referralToken !== ''): ?><input type="hidden" name="referral_token" value="<?= cp_e($referralToken) ?>"><?php endif; ?>
          <noscript><div class="cp-fields"><div class="cp-note is-warn cp-field is-full"><i data-lucide="alert-triangle"></i><span>JavaScript is required to submit this application.</span></div></div></noscript>

          <div class="cp-form-top"><strong>Application form</strong><span data-pf-page-info><?= (int) $requiredTotal ?> required field<?= $requiredTotal === 1 ? '' : 's' ?> marked *</span></div>

          <div data-pf-sections>
          <?php $panelNo = 0; foreach ($groupedFields as $groupKey => $groupFields): if (empty($groupFields)) { continue; } $panelNo++; $meta = $groupMeta[$groupKey]; ?>
            <section class="cp-sec" data-pf-step="<?= cp_e($groupKey) ?>" data-pf-title="<?= cp_e($meta[0]) ?>" aria-labelledby="pfGroup_<?= cp_e($groupKey) ?>">
              <div class="cp-sec-head"><span class="cp-num"><?= (int) $panelNo ?></span><div><h2 id="pfGroup_<?= cp_e($groupKey) ?>"><?= cp_e($meta[0]) ?></h2><p><?= cp_e($meta[1]) ?></p></div></div>
              <?php $threeFields = $groupKey === 'personal' && count($groupFields) === 3;
              foreach ($groupFields as $candidateField) { if (in_array(strtolower((string) ($candidateField['type'] ?? 'text')), array('file', 'textarea'), true)) { $threeFields = false; } } ?>
              <div class="cp-fields<?= $threeFields ? ' is-three' : '' ?>">
              <?php foreach ($groupFields as $field):
                  $key = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) ($field['key'] ?? ''));
                  if ($key === '') { continue; }
                  $label = (string) ($field['label'] ?? $key);
                  $type = strtolower((string) ($field['type'] ?? 'text'));
                  $required = !empty($field['required']);
                  $isFull = in_array($type, array('textarea', 'file'), true);
                  $help = cp_field_help($key, $type);
                  $auto = cp_autocomplete($key);
                  $describe = 'help_' . $key . ' error_' . $key;
              ?>
                <div class="cp-field<?= $isFull ? ' is-full' : '' ?>" data-field="<?= cp_e($key) ?>">
                  <label for="field_<?= cp_e($key) ?>"><?= cp_e($label) ?><?php if ($required): ?><span class="cp-req" aria-hidden="true">*</span><span class="cp-sr"> required</span><?php endif; ?></label>
                  <?php if ($type === 'textarea'): ?>
                    <textarea class="cp-control" id="field_<?= cp_e($key) ?>" name="<?= cp_e($key) ?>" <?= $required ? 'required' : '' ?> aria-describedby="<?= cp_e($describe) ?>"></textarea>
                  <?php elseif ($type === 'select'): ?>
                    <select class="cp-control" id="field_<?= cp_e($key) ?>" name="<?= cp_e($key) ?>" <?= $required ? 'required' : '' ?> aria-describedby="<?= cp_e($describe) ?>"><option value="">Select <?= cp_e(strtolower($label)) ?></option><?php foreach ((array) ($field['options'] ?? array()) as $option): ?><option value="<?= cp_e(is_array($option) ? ($option['value'] ?? '') : $option) ?>"><?= cp_e(is_array($option) ? ($option['label'] ?? ($option['value'] ?? '')) : $option) ?></option><?php endforeach; ?></select>
                  <?php elseif ($type === 'file'): ?>
                    <input class="cp-native-file" type="file" id="field_<?= cp_e($key) ?>" name="<?= cp_e($key) ?>" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.webp" <?= $required ? 'required' : '' ?> aria-describedby="<?= cp_e($describe) ?>" data-file-input>
                    <label class="cp-upload" for="field_<?= cp_e($key) ?>" data-dropzone><span class="cp-upload-ico"><i data-lucide="upload-cloud"></i></span><span><strong>Choose <?= cp_e(strtolower($label)) ?></strong><span class="cp-upload-sub">Click to browse, or drag and drop a file here</span></span></label>
                    <div class="cp-file-chip" data-file-selected hidden><i data-lucide="file-check-2"></i><span data-file-name></span><button type="button" data-file-remove>Remove</button></div>
                  <?php else: ?>
                    <input class="cp-control" type="<?= cp_e(cp_input_type($key, $type)) ?>" id="field_<?= cp_e($key) ?>" name="<?= cp_e($key) ?>" placeholder=" " <?= $required ? 'required' : '' ?><?= $auto !== '' ? ' autocomplete="' . cp_e($auto) . '"' : '' ?><?= $type === 'number' ? ' inputmode="decimal" min="0" step="any"' : '' ?> aria-describedby="<?= cp_e($describe) ?>">
                  <?php endif; ?>
                  <small class="cp-help" id="help_<?= cp_e($key) ?>"><?= cp_e($help) ?></small>
                  <span class="cp-error" id="error_<?= cp_e($key) ?>" data-field-error aria-live="polite"></span>
                </div>
              <?php endforeach; ?>
              </div>
            </section>
          <?php endforeach; ?>

            <section class="cp-sec" data-pf-step="confirm" data-pf-title="Confirm &amp; submit" aria-labelledby="pfGroup_confirm">
              <div class="cp-sec-head"><span class="cp-num"><?= (int) ($panelNo + 1) ?></span><div><h2 id="pfGroup_confirm">Confirm and submit</h2><p>Your application and attachments are shared only with the recruitment team.</p></div></div>
              <label class="cp-consent"><input type="checkbox" data-pf-consent><span>I confirm the information I have provided is accurate and I agree to be contacted by <?= cp_e($cp['company_name']) ?> about this application.</span></label>
            </section>
          </div>

          <div class="cp-actions">
            <div class="cp-actions-copy" id="formStatus" data-pf-copy role="status" aria-live="polite"></div>
            <div class="cp-actions-btns">
              <button class="cp-btn" type="button" data-pf-prev hidden><i data-lucide="arrow-left"></i>Back</button>
              <button class="cp-btn is-primary" type="button" data-pf-next hidden>Continue<i data-lucide="arrow-right"></i></button>
              <button class="cp-btn is-primary" type="submit" data-submit disabled><i data-lucide="send"></i><span data-submit-label>Submit application</span></button>
            </div>
          </div>
        </form>

        <section class="cp-card cp-done" id="formDone" hidden tabindex="-1" aria-live="polite">
          <span class="cp-done-ico"><i data-lucide="circle-check-big"></i></span>
          <h2>Application submitted</h2>
          <p>Thank you<?= $jobTitle !== '' ? ' for applying for ' . cp_e($jobTitle) : '' ?> at <?= cp_e($cp['company_name']) ?>. Your application was received. The recruitment team will review it and contact you if your profile is shortlisted.</p>
          <div class="cp-done-actions">
            <?php if ($cp['careers_url'] !== ''): ?><a class="cp-btn is-primary" href="<?= cp_e($cp['careers_url']) ?>"><i data-lucide="layout-grid"></i>Browse more roles</a><?php endif; ?>
            <?php if ($backUrl !== ''): ?><a class="cp-btn" href="<?= cp_e($backUrl) ?>"><i data-lucide="arrow-left"></i>Back to role</a><?php endif; ?>
          </div>
        </section>
      </div>

      <aside class="cp-rail" aria-label="Application overview" data-pf-rail>
        <div class="cp-rail-inner">
        <section class="cp-card cp-role-card">
          <small>Applying to</small>
          <h2><?= cp_e($cp['company_name']) ?></h2>
          <?php if ($jobTitle !== ''): ?><div class="cp-role-title"><?= cp_e($jobTitle) ?></div><?php endif; ?>
          <div class="cp-meta">
            <?php if ($department !== ''): ?><span><i data-lucide="building-2"></i><?= cp_e($department) ?></span><?php endif; ?>
            <?php if ($location !== ''): ?><span><i data-lucide="map-pin"></i><?= cp_e($location) ?></span><?php endif; ?>
            <?php if ($employment !== ''): ?><span><i data-lucide="clock-3"></i><?= cp_e($employment) ?></span><?php endif; ?>
          </div>
          <?php if ($isReferral): ?><div class="cp-note is-green"><i data-lucide="users"></i><span>Employee referral recognised. Attribution is retained automatically.</span></div>
          <?php elseif ($sourceLabel !== ''): ?><div class="cp-note"><i data-lucide="waypoints"></i><span>Application source: <?= cp_e($sourceLabel) ?></span></div><?php endif; ?>
          <div class="cp-note"><i data-lucide="lock-keyhole"></i><span>Your details are shared only with the recruitment team.</span></div>
        </section>

        <nav class="cp-card cp-stepper" aria-label="Application progress" data-pf-stepper>
          <div class="cp-stepper-title">Progress <span data-pf-pct>0%</span></div>
          <div class="cp-progress" role="progressbar" aria-label="Required application details and confirmation" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><i data-pf-progress></i></div>
          <?php $no = 1; foreach ($activeGroups as $gk): ?>
            <button type="button" class="cp-stepper-item" data-pf-indicator="<?= cp_e($gk) ?>"><span class="cp-no"><?= (int) $no ?></span><span><?= cp_e($groupMeta[$gk][0]) ?></span><span class="cp-st" data-pf-state></span></button>
          <?php $no++; endforeach; ?>
          <button type="button" class="cp-stepper-item" data-pf-indicator="confirm"><span class="cp-no"><?= (int) $no ?></span><span>Confirm &amp; submit</span><span class="cp-st" data-pf-state></span></button>
        </nav>
        </div>
      </aside>
    </div>
  </div>
</main>

<?php include __DIR__ . '/careers/footer.php'; ?>
<script>
(function(){
'use strict';
var form=document.getElementById('hrmsPublicRecruitmentForm'),done=document.getElementById('formDone');
if(!form)return;
var panels=[].slice.call(form.querySelectorAll('[data-pf-step]')),keys=panels.map(function(p){return p.getAttribute('data-pf-step');}),
  pages=[panels.map(function(_,i){return i;})],pageIdx=0,submitting=false,dirty=false,lastW=window.innerWidth;
var nextBtn=form.querySelector('[data-pf-next]'),prevBtn=form.querySelector('[data-pf-prev]'),submitBtn=form.querySelector('[data-submit]'),consent=form.querySelector('[data-pf-consent]'),
  copy=form.querySelector('[data-pf-copy]'),info=form.querySelector('[data-pf-page-info]'),bar=document.querySelector('[data-pf-progress]'),pct=document.querySelector('[data-pf-pct]'),
  indicators=[].slice.call(document.querySelectorAll('[data-pf-indicator]')),requiredHint=info?info.textContent:'';
function icons(){if(window.cpIcons)cpIcons();}
function wrap(input){return input&&input.closest('[data-field]');}
function setError(input,msg){var w=wrap(input);if(!w)return;w.classList.add('is-invalid');w.classList.remove('is-valid');var e=w.querySelector('[data-field-error]');if(e)e.textContent=msg;input.setAttribute('aria-invalid','true');}
function clearError(input){var w=wrap(input);if(!w)return;w.classList.remove('is-invalid');w.classList.remove('is-valid');var e=w.querySelector('[data-field-error]');if(e)e.textContent='';input.removeAttribute('aria-invalid');}
function fileMessage(input){if(!input.files||!input.files.length)return input.required?'Please choose a file.':'';var f=input.files[0],ext=String(f.name||'').split('.').pop().toLowerCase();if(['pdf','doc','docx','jpg','jpeg','png','webp'].indexOf(ext)<0)return'Use a PDF, Word document, JPG, PNG or WEBP file.';if(f.size<=0||f.size>10*1024*1024)return'The file must be larger than 0 bytes and no more than 10 MB.';return'';}
function message(input){if(input.hasAttribute('data-file-input'))return fileMessage(input);if(typeof input.value==='string'&&input.required&&!input.value.trim())return'This field is required.';if(!input.checkValidity()){if(input.validity.valueMissing)return'This field is required.';if(input.validity.typeMismatch)return input.type==='email'?'Enter a valid email address.':'Enter a valid '+input.type+' value.';if(input.validity.rangeUnderflow)return'Enter a value of '+input.min+' or more.';if(input.validity.badInput)return'Enter a valid value.';return'Check this value.';}return'';}
function controls(panel){return[].slice.call(panel.querySelectorAll('input,select,textarea')).filter(function(i){return i.name&&i.type!=='hidden'&&i.type!=='checkbox';});}
function validateInput(input,quiet){var m=message(input);if(quiet)return m;if(m){setError(input,m);}else{clearError(input);var w=wrap(input);if(w&&(input.value||(input.files&&input.files.length)))w.classList.add('is-valid');}return m;}
function validatePanel(i,quiet){var first=null,bad=[];controls(panels[i]).forEach(function(input){var m=validateInput(input,quiet);if(m){bad.push({input:input,message:m,panel:i});if(!first)first=input;}});return bad;}
function allBad(quiet){var out=[];panels.forEach(function(p,i){validatePanel(i,quiet).forEach(function(b){out.push(b);});});return out;}
function labelOf(input){var w=wrap(input),l=w&&w.querySelector('label');return l?l.firstChild.textContent.replace('*','').trim():input.name;}
function pageOf(panelIdx){for(var p=0;p<pages.length;p++){if(pages[p].indexOf(panelIdx)>-1)return p;}return 0;}

/* ---- progress, per-section state, action-bar message, submit gate ---- */
var raf=0;function refresh(){if(raf)return;raf=requestAnimationFrame(function(){raf=0;update();});}
function update(){
  var bad=allBad(true),req=0,reqBad=0;
  panels.forEach(function(p){controls(p).forEach(function(i){if(i.required)req++;});});
  bad.forEach(function(b){if(b.input.required)reqBad++;});
  var confirmed=!!(consent&&consent.checked),pc=Math.round((req-reqBad+(confirmed?1:0))/(req+1)*100);
  if(bad.length)pc=Math.min(pc,99);
  if(bar){bar.style.setProperty('--cp-pct',pc);bar.parentNode.setAttribute('aria-valuenow',String(pc));}if(pct)pct.textContent=pc+'%';
  indicators.forEach(function(el){var k=el.getAttribute('data-pf-indicator'),i=keys.indexOf(k),st=el.querySelector('[data-pf-state]'),text='',ok=false;
    if(k==='confirm'){ok=!!(consent&&consent.checked);text=ok?'Done':'Pending';}
    else{var cs=controls(panels[i]),sb=bad.filter(function(b){return b.panel===i;}).length,filled=cs.some(function(c){return c.hasAttribute('data-file-input')?(c.files&&c.files.length):String(c.value||'').trim()!=='';}),hasReq=cs.some(function(c){return c.required;});
      ok=sb===0&&filled;text=sb>0?sb+' left':(filled?'Done':(hasReq?'Pending':'Optional'));}
    el.classList.toggle('is-done',ok);el.classList.toggle('is-active',pages.length>1&&pages[pageIdx].indexOf(i)>-1);if(st)st.textContent=text;});
  var ready=bad.length===0&&consent&&consent.checked;
  if(submitBtn)submitBtn.disabled=submitting||!ready;
  if(copy){var msg='',cls='cp-actions-copy';
    if(submitting){msg='Submitting your application securely…';}
    else if(copy.getAttribute('data-sticky')){msg=copy.getAttribute('data-sticky');cls+=' is-error';}
    else if(bad.length){var r=bad.length;msg='';cls+='';copy.textContent='';var s=document.createElement('span');s.textContent=r+' detail'+(r===1?'':'s')+' still to complete or correct. ';var a=document.createElement('button');a.type='button';a.className='cp-status-link';a.textContent='Go to first';a.addEventListener('click',function(){var b=allBad(true)[0];if(b){goTo(b.panel,b.input);validateInput(b.input,false);}});copy.appendChild(s);copy.appendChild(a);copy.className=cls;return;}
    else if(!(consent&&consent.checked)){msg='Tick the confirmation to enable Submit.';}
    else{msg='All required details are complete. Ready to submit.';cls+=' is-success';}
    copy.textContent=msg;copy.className=cls;}
}

/* ---- one big form; split only when it would run past ~2 screens ---- */
function showPage(i,scroll){
  pageIdx=Math.max(0,Math.min(pages.length-1,i));
  panels.forEach(function(p,k){p.hidden=pages[pageIdx].indexOf(k)<0;});
  var multi=pages.length>1,last=pageIdx===pages.length-1;
  prevBtn.hidden=!multi||pageIdx===0;nextBtn.hidden=!multi||last;submitBtn.hidden=multi&&!last;
  if(info)info.textContent=multi?('Page '+(pageIdx+1)+' of '+pages.length+' · '+requiredHint):requiredHint;
  icons();update();
  if(scroll){var top=form.getBoundingClientRect().top+window.pageYOffset-84;window.scrollTo({top:Math.max(0,top),behavior:'smooth'});}
}
function paginate(){
  var vh=window.innerHeight||800,keep=pageIdx;
  panels.forEach(function(p){p.hidden=false;});
  var hs=panels.map(function(p){return p.offsetHeight;}),total=hs.reduce(function(a,b){return a+b;},0);
  pages=[panels.map(function(_,i){return i;})];
  if(total>vh*1.9&&panels.length>1){
    var n=Math.min(panels.length,Math.max(2,Math.ceil(total/(vh*1.4)))),target=total/n,acc=0,cur=[];pages=[];
    panels.forEach(function(_,i){if(cur.length&&pages.length<n-1&&acc+hs[i]/2>target){pages.push(cur);cur=[];acc=0;}cur.push(i);acc+=hs[i];});
    pages.push(cur);
  }
  showPage(Math.min(keep,pages.length-1),false);
}
function goTo(panelIdx,input){
  showPage(pageOf(panelIdx),false);
  var el=panels[panelIdx];setTimeout(function(){var top=(input||el).getBoundingClientRect().top+window.pageYOffset-120;window.scrollTo({top:Math.max(0,top),behavior:'smooth'});if(input&&input.focus){try{input.focus({preventScroll:true});}catch(e){input.focus();}}},40);
}
nextBtn.addEventListener('click',function(){
  var bad=[];pages[pageIdx].forEach(function(i){validatePanel(i,false).forEach(function(b){bad.push(b);});});
  if(bad.length){copy.setAttribute('data-sticky','Please fix the highlighted fields to continue.');update();bad[0].input.focus();return;}
  copy.removeAttribute('data-sticky');showPage(pageIdx+1,true);
});
prevBtn.addEventListener('click',function(){copy.removeAttribute('data-sticky');showPage(pageIdx-1,true);});
indicators.forEach(function(el){el.addEventListener('click',function(){var i=keys.indexOf(el.getAttribute('data-pf-indicator'));if(i<0)return;if(pageOf(i)>pageIdx){var ok=true;for(var p=pageIdx;p<pageOf(i);p++){pages[p].forEach(function(k){if(validatePanel(k,true).length)ok=false;});}if(!ok){copy.setAttribute('data-sticky','Complete the earlier details first.');update();return;}}goTo(i);});});
form.addEventListener('keydown',function(e){if(e.key==='Enter'&&e.target&&e.target.tagName==='INPUT'&&e.target.type!=='file'&&e.target.type!=='checkbox'){e.preventDefault();if(!nextBtn.hidden)nextBtn.click();}});
form.addEventListener('input',function(e){dirty=true;var t=e.target;if(t&&t.name&&wrap(t))clearError(t);copy.removeAttribute('data-sticky');refresh();});
form.addEventListener('change',function(){copy.removeAttribute('data-sticky');refresh();});
form.addEventListener('focusout',function(e){var t=e.target;if(t&&t.name&&wrap(t)&&t.type!=='file'&&(t.value||'').length){validateInput(t,false);refresh();}});
if(consent)consent.addEventListener('change',refresh);
[].slice.call(form.querySelectorAll('[data-file-input]')).forEach(function(input){var w=wrap(input),sel=w.querySelector('[data-file-selected]'),nm=w.querySelector('[data-file-name]'),rm=w.querySelector('[data-file-remove]'),dz=w.querySelector('[data-dropzone]');
  function upd(){var has=input.files&&input.files.length;if(nm)nm.textContent=has?input.files[0].name:'';if(sel)sel.hidden=!has;if(dz)dz.hidden=!!has&&!fileMessage(input);dirty=true;var m=fileMessage(input);if(m)setError(input,m);else{clearError(input);}if(has&&!m)w.classList.add('is-valid');icons();refresh();}
  input.addEventListener('change',upd);if(rm)rm.addEventListener('click',function(){input.value='';if(dz)dz.hidden=false;upd();input.focus();});
  if(dz){['dragenter','dragover'].forEach(function(ev){dz.addEventListener(ev,function(e){e.preventDefault();dz.classList.add('is-drag');});});['dragleave','drop'].forEach(function(ev){dz.addEventListener(ev,function(e){e.preventDefault();dz.classList.remove('is-drag');});});dz.addEventListener('drop',function(e){if(e.dataTransfer&&e.dataTransfer.files&&e.dataTransfer.files.length){try{input.files=e.dataTransfer.files;upd();}catch(err){}}});}
});
window.addEventListener('beforeunload',function(e){if(dirty&&!submitting&&done&&done.hidden){e.preventDefault();e.returnValue='';}});
var rt=0;window.addEventListener('resize',function(){clearTimeout(rt);rt=setTimeout(function(){if(!dirty&&Math.abs(window.innerWidth-lastW)>40){lastW=window.innerWidth;paginate();}},250);});

form.addEventListener('submit',function(e){e.preventDefault();if(submitting)return;
  var bad=allBad(false);
  if(bad.length){copy.setAttribute('data-sticky','Please complete the required details before submitting.');goTo(bad[0].panel,bad[0].input);update();return;}
  if(!consent||!consent.checked){copy.setAttribute('data-sticky','Please confirm your details are accurate before submitting.');update();if(consent)consent.focus();return;}
  copy.removeAttribute('data-sticky');submitting=true;submitBtn.disabled=true;submitBtn.setAttribute('aria-busy','true');var label=submitBtn.querySelector('[data-submit-label]');if(label)label.innerHTML='<span class="cp-spin" aria-hidden="true"></span> Submitting…';update();
  fetch(<?= json_encode($submitUrl) ?>,{method:'POST',body:new FormData(form),credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}})
  .then(function(r){return r.text().then(function(t){var j={};try{j=t?JSON.parse(t):{};}catch(err){}j._status=r.status;if(!r.ok||j.success===false){var f=new Error(j.message||'Unable to submit the application right now.');f.payload=j;throw f;}return j;});})
  .then(function(j){if(!j.success)throw new Error(j.message||'The recruitment service did not confirm submission.');dirty=false;form.hidden=true;if(done){done.hidden=false;done.focus();}var rail=document.querySelector('[data-pf-rail]'),layout=document.querySelector('[data-application-layout]');if(rail)rail.hidden=true;if(layout)layout.classList.add('is-complete');window.scrollTo({top:0,behavior:'smooth'});icons();})
  .catch(function(err){var errs=(err.payload||{}).errors||{},first=null,firstPanel=-1;Object.keys(errs).forEach(function(k){var input=form.elements[k];if(input){setError(input,String(errs[k]||'Check this field.'));if(!first){first=input;}var p=input.closest('[data-pf-step]');if(p&&firstPanel<0)firstPanel=keys.indexOf(p.getAttribute('data-pf-step'));}});
    submitting=false;submitBtn.removeAttribute('aria-busy');if(label)label.textContent='Submit application';copy.setAttribute('data-sticky',err.message||'Unable to submit the application right now.');if(firstPanel>=0)goTo(firstPanel,first);update();});
});
icons();paginate();
if(document.fonts&&document.fonts.ready){document.fonts.ready.then(function(){if(!dirty)paginate();});}
window.addEventListener('load',function(){if(!dirty)paginate();});
})();
</script>
</body>
</html>
