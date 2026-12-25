<?php
if (!function_exists('rs6_e')) {
    function rs6_e($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
}
$rs6Permissions = array(
    'setup' => !empty($can_manage_recruitment_setup),
    'forms' => !empty($can_manage_recruitment_forms),
    'scorecards' => !empty($can_manage_recruitment_interview_kits),
    'communications' => !empty($can_manage_recruitment_communications),
);
?>
<section class="erp-page rs6-page"
    data-page="recruitment-settings"
    data-overview="<?= rs6_e(site_url('hrms/admin/recruitment/setup/overview')); ?>"
    data-email-health="<?= rs6_e(site_url('hrms/admin/recruitment/communications/health')); ?>"
    data-email-process="<?= rs6_e(site_url('hrms/admin/recruitment/communications/process-due')); ?>"
    data-base="<?= rs6_e(site_url('hrms/admin/recruitment/setup')); ?>"
    data-permissions="<?= rs6_e(json_encode($rs6Permissions)); ?>">
<style>
.rs6-page{width:100%;max-width:1480px;margin:0 auto;display:grid;gap:.9rem;min-width:0}.rs6-page *{box-sizing:border-box}.rs6-page button,.rs6-page input,.rs6-page select,.rs6-page textarea{font-family:inherit}.rs6-head,.rs6-section-head,.rs6-dialog-head,.rs6-dialog-foot,.rs6-actions{display:flex;align-items:center;justify-content:space-between;gap:.7rem}.rs6-head{align-items:flex-start;flex-wrap:wrap}.rs6-eyebrow{display:flex;align-items:center;gap:.35rem;color:var(--ems-primary);font-size:.67rem;font-weight:650;text-transform:uppercase;letter-spacing:.04em}.rs6-eyebrow i{width:14px}.rs6-head h1{margin:.24rem 0 0;color:var(--ems-text-deep);font-size:1.35rem;font-weight:650}.rs6-head p{margin:.3rem 0 0;color:var(--ems-muted);font-size:.73rem;line-height:1.5;max-width:720px}.rs6-note{display:flex;align-items:flex-start;gap:.55rem;padding:.7rem .8rem;border:1px solid var(--ems-border-soft);border-radius:8px;background:var(--ems-surface-soft);color:var(--ems-muted);font-size:.68rem;line-height:1.45}.rs6-note i{width:16px;color:var(--ems-primary);flex:0 0 auto;margin-top:.08rem}.rs6-shell{border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card);overflow:hidden}.rs6-tabs{display:flex;gap:.16rem;padding:.42rem .5rem 0;border-bottom:1px solid var(--ems-border-soft);overflow-x:auto}.rs6-tab{position:relative;min-height:42px;border:0;border-radius:6px 6px 0 0;background:transparent;color:var(--ems-muted);padding:0 .86rem;display:inline-flex;align-items:center;gap:.42rem;white-space:nowrap;font-size:.72rem;font-weight:600;cursor:pointer}.rs6-tab i{width:15px}.rs6-tab:hover{background:var(--ems-control-hover-bg)}.rs6-tab.active{color:var(--ems-primary);background:var(--ems-primary-soft)}.rs6-tab.active:after{content:"";position:absolute;left:.65rem;right:.65rem;bottom:-1px;height:2px;background:var(--ems-primary)}.rs6-panel{display:none;padding:.95rem}.rs6-panel.active{display:grid;gap:.8rem}.rs6-section-head{align-items:flex-start;flex-wrap:wrap}.rs6-section-head h2{margin:0;color:var(--ems-text-deep);font-size:1rem;font-weight:650}.rs6-section-head p{margin:.25rem 0 0;color:var(--ems-muted);font-size:.7rem;line-height:1.45}.rs6-btn{min-height:36px;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text-deep);padding:0 .72rem;display:inline-flex;align-items:center;justify-content:center;gap:.38rem;font-size:.7rem;font-weight:600;cursor:pointer}.rs6-btn:hover{background:var(--ems-control-hover-bg);border-color:var(--ems-border-control-hover)}.rs6-btn.primary{background:var(--ems-primary);border-color:var(--ems-primary);color:var(--ems-on-primary)}.rs6-btn.icon{width:36px;padding:0}.rs6-btn:disabled{opacity:.55;cursor:not-allowed}.rs6-btn i{width:15px}.rs6-filters{display:grid;grid-template-columns:minmax(220px,1fr) minmax(170px,220px);gap:.55rem;padding:.65rem;border:1px solid var(--ems-border-soft);border-radius:8px;background:var(--ems-surface-soft)}.rs6-search{position:relative}.rs6-search i{position:absolute;left:.65rem;top:50%;transform:translateY(-50%);width:15px;color:var(--ems-muted);pointer-events:none}.rs6-input,.rs6-select,.rs6-textarea{width:100%;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text-deep);padding:.55rem .65rem;font-size:.71rem}.rs6-search .rs6-input{padding-left:2rem}.rs6-input:focus,.rs6-select:focus,.rs6-textarea:focus{outline:2px solid var(--ems-primary-soft);border-color:var(--ems-primary)}.rs6-textarea{min-height:95px;resize:vertical;line-height:1.45}.rs6-card{border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);overflow:hidden}.rs6-table-wrap{overflow:auto}.rs6-table{width:100%;min-width:780px;border-collapse:collapse}.rs6-table th{padding:.64rem .7rem;background:var(--ems-surface-soft);border-bottom:1px solid var(--ems-border-soft);color:var(--ems-muted);font-size:.61rem;font-weight:650;text-transform:uppercase;text-align:left;white-space:nowrap}.rs6-table td{padding:.72rem .7rem;border-bottom:1px solid var(--ems-border-light);color:var(--ems-text);font-size:.69rem;vertical-align:middle}.rs6-table tbody tr:last-child td{border-bottom:0}.rs6-name{display:flex;align-items:center;gap:.58rem}.rs6-icon{width:32px;height:32px;border-radius:8px;display:grid;place-items:center;background:var(--ems-primary-soft);color:var(--ems-primary);flex:0 0 auto}.rs6-icon i{width:15px}.rs6-name strong{display:block;color:var(--ems-text-deep);font-size:.72rem}.rs6-name small,.rs6-muted{display:block;margin-top:.14rem;color:var(--ems-muted);font-size:.62rem;line-height:1.35}.rs6-chip{display:inline-flex;align-items:center;min-height:22px;padding:0 .43rem;border:1px solid var(--ems-border-soft);border-radius:5px;background:var(--ems-surface-soft);color:var(--ems-muted);font-size:.61rem;font-weight:650}.rs6-chip.active{border-color:var(--ems-green-border);background:var(--ems-green-soft);color:var(--ems-green)}.rs6-row-actions{display:flex;justify-content:flex-end;gap:.3rem}.rs6-row-actions .rs6-btn{min-height:30px;padding:0 .52rem;font-size:.64rem}.rs6-menu{position:relative}.rs6-menu summary{list-style:none;width:30px;height:30px;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);display:grid;place-items:center;cursor:pointer}.rs6-menu summary::-webkit-details-marker{display:none}.rs6-menu summary i{width:15px}.rs6-menu-list{position:absolute;right:0;top:34px;z-index:10;min-width:145px;padding:.3rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card)}.rs6-menu-list button{width:100%;min-height:31px;border:0;border-radius:6px;background:transparent;color:var(--ems-text);padding:0 .5rem;text-align:left;font-size:.66rem;cursor:pointer}.rs6-menu-list button:hover{background:var(--ems-control-hover-bg)}.rs6-empty,.rs6-loading{min-height:220px;display:grid;place-items:center;padding:2rem;text-align:center;color:var(--ems-muted);font-size:.7rem}.rs6-empty>div{max-width:420px}.rs6-empty-icon{width:44px;height:44px;margin:0 auto .7rem;border-radius:8px;display:grid;place-items:center;background:var(--ems-primary-soft);color:var(--ems-primary)}.rs6-empty-icon i{width:21px}.rs6-empty h3{margin:0;color:var(--ems-text-deep);font-size:.86rem}.rs6-empty p{margin:.3rem 0 .8rem;line-height:1.5}.rs6-dialog{width:min(760px,calc(100vw - 2rem));max-height:calc(100vh - 2rem);padding:0;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);color:var(--ems-text);box-shadow:var(--ems-shadow-card);overflow:hidden}.rs6-dialog::backdrop{background:rgba(15,23,42,.38);backdrop-filter:blur(5px);-webkit-backdrop-filter:blur(5px)}.rs6-dialog-head,.rs6-dialog-foot{padding:.76rem .88rem;background:var(--ems-surface-soft);border-bottom:1px solid var(--ems-border-soft)}.rs6-dialog-head{display:flex;justify-content:space-between;align-items:flex-start;gap:.7rem}.rs6-dialog-head h3{margin:0;color:var(--ems-text-deep);font-size:.86rem}.rs6-dialog-head p{margin:.15rem 0 0;color:var(--ems-muted);font-size:.62rem}.rs6-dialog-foot{display:flex;justify-content:flex-end;gap:.45rem;border-top:1px solid var(--ems-border-soft);border-bottom:0}.rs6-dialog-body{max-height:calc(100vh - 150px);overflow:auto;padding:.88rem}.rs6-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.65rem}.rs6-field{display:grid;gap:.28rem}.rs6-field.full{grid-column:1/-1}.rs6-field label,.rs6-label{font-size:.63rem;font-weight:650;color:var(--ems-muted)}.rs6-field small{font-size:.6rem;color:var(--ems-muted)}.rs6-check{display:flex;align-items:center;gap:.4rem;font-size:.67rem}.rs6-form-rows{display:grid;gap:.48rem}.rs6-form-row{display:grid;grid-template-columns:1fr 1.25fr 140px 1fr auto auto;gap:.4rem;align-items:center;padding:.48rem;border:1px solid var(--ems-border-soft);border-radius:7px;background:var(--ems-surface-soft)}.rs6-toast{position:fixed;right:20px;bottom:20px;z-index:10000;max-width:390px;padding:.66rem .82rem;border-radius:7px;background:var(--ems-text-deep);color:var(--ems-surface);font-size:.69rem;box-shadow:var(--ems-shadow-card);opacity:0;transform:translateY(8px);pointer-events:none;transition:.18s}.rs6-toast.show{opacity:1;transform:none}.rs6-toast.error{background:var(--ems-red)}
@media(max-width:900px){.rs6-form-row{grid-template-columns:1fr 1fr}.rs6-form-row .rs6-remove{justify-self:end}.rs6-filters{grid-template-columns:1fr}.rs6-form{grid-template-columns:1fr}.rs6-field.full{grid-column:auto}}
@media(max-width:640px){.rs6-panel{padding:.7rem}.rs6-section-head .rs6-btn{width:100%}.rs6-dialog{width:calc(100vw - .8rem);max-height:calc(100vh - .8rem)}.rs6-dialog-body{max-height:calc(100vh - 132px);padding:.7rem}.rs6-form-row{grid-template-columns:1fr}.rs6-dialog-foot .rs6-btn{flex:1}}
.rs6-email-metrics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}.rs6-email-metric{border:1px solid var(--ems-border-soft);border-radius:8px;padding:12px;background:var(--ems-surface-soft);display:grid;gap:5px}.rs6-email-metric>span{color:var(--ems-muted);font-size:11px}.rs6-email-metric>strong{color:var(--ems-text-deep);font-size:21px}@media(max-width:680px){.rs6-email-metrics{grid-template-columns:repeat(2,minmax(0,1fr))}}</style>

<header class="rs6-head">
    <span class="rs6-head-icon"><i data-lucide="settings-2"></i></span>
    <div class="rs6-head-copy">
        <div class="rs6-eyebrow">HRMS / Recruitment configuration</div>
        <h1>Recruitment Settings</h1>
        <p>Keep only the settings used by the simplified recruitment workflow: candidate application questions and interview evaluation scorecards.</p>
    </div>
</header>
<div class="rs6-note"><i data-lucide="shield-check"></i><div><strong>Letters and milestone emails are workflow-managed.</strong> HR uploads the final LOI and Offer Letter in the candidate flow, while milestone emails use the governed recruitment workflow. Custom Letter Studio, acknowledgement templates and message-template editing are no longer part of Recruitment Settings.</div></div>

<div class="rs6-shell">
    <nav class="rs6-tabs" role="tablist" aria-label="Recruitment settings">
        <button class="rs6-tab active" type="button" role="tab" aria-selected="true" data-tab="forms"><i data-lucide="clipboard-list"></i>Application Form</button>
        <button class="rs6-tab" type="button" role="tab" aria-selected="false" data-tab="scorecards"><i data-lucide="list-checks"></i>Optional Scorecards</button>
        <button class="rs6-tab" type="button" role="tab" aria-selected="false" data-tab="email"><i data-lucide="mail"></i>Email Delivery</button>
    </nav>

    <section class="rs6-panel active" role="tabpanel" data-panel="forms">
        <div class="rs6-split">
            <div class="rs6-pane">
                <div class="rs6-pane-head">
                    <div><h2>Candidate Application Form</h2><p>Questions candidates complete when applying for a published job.</p></div>
                    <?php if (!empty($can_manage_recruitment_forms) || !empty($can_manage_recruitment_setup)): ?>
                        <button class="rs6-btn primary" type="button" data-edit-form><i data-lucide="pencil"></i>Edit Form</button>
                    <?php endif; ?>
                </div>
                <div class="rs6-filters">
                    <label class="rs6-search"><i data-lucide="search"></i><input class="rs6-input" type="search" placeholder="Search application form..." data-search="forms"></label>
                    <select class="rs6-select" data-filter="forms"><option value="all">All statuses</option><option value="active">Active</option></select>
                </div>
                <div class="rs6-pane-scroll" data-list="forms"><div class="rs6-loading">Loading application form...</div></div>
            </div>
            <div class="rs6-pane rs6-pane-detail" data-detail="forms"></div>
        </div>
    </section>

    <section class="rs6-panel" role="tabpanel" data-panel="scorecards">
        <div class="rs6-split">
            <div class="rs6-pane">
                <div class="rs6-pane-head">
                    <div><h2>Interview Scorecards</h2><p>Optional evaluation criteria for interviewer panels.</p></div>
                    <?php if (!empty($can_manage_recruitment_interview_kits) || !empty($can_manage_recruitment_setup)): ?>
                        <button class="rs6-btn primary" type="button" data-new-scorecard><i data-lucide="plus"></i>New Scorecard</button>
                    <?php endif; ?>
                </div>
                <div class="rs6-filters">
                    <label class="rs6-search"><i data-lucide="search"></i><input class="rs6-input" type="search" placeholder="Search scorecards..." data-search="scorecards"></label>
                    <select class="rs6-select" data-filter="scorecards"><option value="all">All statuses</option><option value="active">Active</option><option value="inactive">Inactive</option></select>
                </div>
                <div class="rs6-pane-scroll" data-list="scorecards"><div class="rs6-loading">Loading interview scorecards...</div></div>
            </div>
            <div class="rs6-pane rs6-pane-detail" data-detail="scorecards"></div>
        </div>
    </section>
    <section class="rs6-panel rs6-panel-card" role="tabpanel" data-panel="email">
       <div class="rs6-section-head"><div><h2>Recruitment Email Delivery</h2><p>Queue visibility and worker recovery. An HR action never waits for SMTP.</p></div><button class="rs6-btn" type="button" data-email-refresh><i data-lucide="refresh-cw"></i>Refresh</button></div>
       <div class="rs6-card" data-email-content><div class="rs6-loading">Loading queue health…</div></div>
       <?php if (!empty($can_manage_recruitment_setup)): ?>
       <div class="rs6-actions" style="justify-content:flex-end;padding-top:12px"><button class="rs6-btn primary" type="button" data-email-process><i data-lucide="send"></i>Process Next Due Email</button></div>
       <?php endif; ?>
       <div class="rs6-note" style="margin-top:12px"><div><strong>Required production setup:</strong> Schedule <code>POST /hrms/admin/recruitment/communications/process-due</code> with an environment-based scheduler token and brand ID. This screen cannot confirm the host cron or SMTP credentials. Never automatically resend messages marked delivery-outcome-unknown.</div></div>
    </section>
</div>

<dialog class="rs6-dialog" data-form-dialog>
    <div class="rs6-dialog-head"><div><h3>Candidate Application Form</h3><p>Full Name and Email Address must remain available for candidate identity.</p></div><button class="rs6-btn icon" type="button" data-close="form" aria-label="Close"><i data-lucide="x"></i></button></div>
    <div class="rs6-dialog-body">
        <form class="rs6-form" data-form-editor>
            <div class="rs6-field"><label>Form name</label><input class="rs6-input" name="template_name" required></div>
            <div class="rs6-field full"><label>Description</label><textarea class="rs6-textarea" name="description"></textarea></div>
            <div class="rs6-field full">
                <div class="rs6-actions"><span class="rs6-label">Questions</span><button class="rs6-btn" type="button" data-add-field><i data-lucide="plus"></i>Add Question</button></div>
                <div class="rs6-form-rows" data-form-fields></div>
            </div>
        </form>
    </div>
    <div class="rs6-dialog-foot"><button class="rs6-btn" type="button" data-close="form">Cancel</button><button class="rs6-btn primary" type="button" data-save-form><i data-lucide="save"></i>Save Form</button></div>
</dialog>

<dialog class="rs6-dialog" data-score-dialog>
    <div class="rs6-dialog-head"><div><h3>Interview Scorecard</h3><p>Define the criteria an assigned interviewer will score.</p></div><button class="rs6-btn icon" type="button" data-close="score" aria-label="Close"><i data-lucide="x"></i></button></div>
    <div class="rs6-dialog-body">
        <form class="rs6-form" data-score-form>
            <input type="hidden" name="id">
            <div class="rs6-field"><label>Scorecard name</label><input class="rs6-input" name="kit_name" required></div>
            <div class="rs6-field"><label>Status</label><select class="rs6-select" name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
            <div class="rs6-field full"><label>Interview type / description</label><input class="rs6-input" name="description" placeholder="e.g. Technical Interview"></div>
            <div class="rs6-field full"><label>Evaluation criteria</label><textarea class="rs6-textarea" name="criteria" required placeholder="One criterion per line"></textarea><small>Example: Technical knowledge, Communication, Problem solving, Role fit.</small></div>
            <label class="rs6-check full"><input type="checkbox" name="is_default">Use as the default scorecard</label>
        </form>
    </div>
    <div class="rs6-dialog-foot"><button class="rs6-btn" type="button" data-close="score">Cancel</button><button class="rs6-btn primary" type="button" data-save-score><i data-lucide="save"></i>Save Scorecard</button></div>
</dialog>

<dialog class="rs6-confirm" data-confirm-dialog>
    <div class="rs6-confirm-body"><h3 data-confirm-title>Confirm</h3><p data-confirm-text></p></div>
    <div class="rs6-confirm-foot"><button class="rs6-btn" type="button" data-confirm-no>Cancel</button><button class="rs6-btn primary" type="button" data-confirm-yes>Confirm</button></div>
</dialog>

<div class="rs6-toast" data-toast aria-live="polite"></div>
<script>
(function(){'use strict';
var root=document.currentScript.closest('.rs6-page');if(!root)return;
var api=root.dataset.base,state={},active='forms',perms={},toastTimer=0,sel={score:0},confirmYes=null;
try{perms=JSON.parse(root.dataset.permissions||'{}')}catch(e){}
function can(k){return !!(perms.setup||perms[k])}
function qs(s,c){return(c||root).querySelector(s)}
function qsa(s,c){return Array.prototype.slice.call((c||root).querySelectorAll(s))}
function esc(v){return String(v==null?'':v).replace(/[&<>'"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]})}
function label(v){return String(v||'').replace(/_/g,' ').replace(/\b\w/g,function(c){return c.toUpperCase()})}
function icons(){if(window.lucide)window.lucide.createIcons()}
function ico(n){return'<i data-lucide="'+esc(n)+'"></i>'}
function dt(v){if(!v)return'—';var d=new Date(String(v).replace(' ','T'));return isNaN(d.getTime())?esc(v):d.toLocaleDateString(undefined,{year:'numeric',month:'short',day:'numeric'})}
function toast(m,bad){var e=qs('[data-toast]');clearTimeout(toastTimer);e.textContent=m;e.className='rs6-toast show'+(bad?' error':'');toastTimer=setTimeout(function(){e.className='rs6-toast'},3200)}
function openDialog(d){if(!d)return;if(d.showModal)d.showModal();else d.setAttribute('open','');document.documentElement.style.overflow='hidden';icons()}
function closeDialog(d){if(!d)return;if(d.open&&d.close)d.close();else d.removeAttribute('open');document.documentElement.style.overflow=''}
function request(url,opt){return fetch(url,opt).then(function(r){return r.text().then(function(t){var p={};try{p=t?JSON.parse(t):{}}catch(e){throw Error('The server returned an invalid response.')}if(!r.ok||p.success===false)throw Error(p.message||'Request failed.');return p.data||p})})}
function post(path,p){return request(api+path,{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify(p)})}
function chip(s){s=s==='active'?'active':'inactive';return'<span class="rs6-chip '+s+'">'+label(s)+'</span>'}
function table(head,body){return'<div class="rs6-table-wrap"><table class="rs6-table"><thead><tr>'+head.map(function(x){return'<th>'+esc(x)+'</th>'}).join('')+'</tr></thead><tbody>'+body+'</tbody></table></div>'}
function empty(icon,title,message,action,allowed){return'<div class="rs6-empty"><div><span class="rs6-empty-icon">'+ico(icon)+'</span><h3>'+esc(title)+'</h3><p>'+esc(message)+'</p>'+(allowed?'<button class="rs6-btn primary" type="button" data-empty="'+esc(action)+'">'+ico('plus')+'Create</button>':'')+'</div></div>'}
function loadEmail(){var box=qs('[data-email-content]');if(!box)return;box.innerHTML='<div class="rs6-loading">Loading email queue…</div>';request(root.dataset.emailHealth,{headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(d){var c=d.counts||{},pending=Number(c.pending||0)+Number(c.retrying||0),uncertain=Number(d.delivery_outcome_unknown||0);var metrics=[['Queued',pending],['Sent',c.sent||0],['Failed',c.failed||0],['Skipped / Disabled',Number(c.skipped||0)+Number(c.suppressed||0)+Number(c.disabled||0)]];box.innerHTML='<div class="rs6-email-metrics">'+metrics.map(function(m){return'<div class="rs6-email-metric"><span>'+esc(m[0])+'</span><strong>'+esc(m[1])+'</strong></div>'}).join('')+'</div><div class="rs6-note" style="margin-top:12px"><div><strong>Last transport attempt:</strong> '+esc(d.last_transport_attempt||'None recorded')+'<br><strong>Oldest scheduled email:</strong> '+esc(d.oldest_queued||'None')+'<br><strong>Worker:</strong> '+esc(d.worker_status||'Not verified')+'<br><strong>Scheduler token configured:</strong> '+(d.scheduler_token_configured?'Yes':'No')+'<br><strong>Sending in progress:</strong> '+esc(c.sending||0)+'<br><strong>Delivery-outcome-unknown (manual review):</strong> '+esc(uncertain)+'</div></div>'+'<div class="rs6-note" style="margin-top:12px"><div><strong>Recent delivery problems:</strong><br>'+((d.recent_delivery_issues||[]).length?d.recent_delivery_issues.map(function(issue){return'<div style="margin-top:7px">#'+esc(issue.id)+' · '+esc(issue.event_type)+' · '+esc(issue.status)+' · '+esc(issue.failure_reason||'No reason recorded')+'</div>'}).join(''):'None recorded')+'</div></div>'}).catch(function(e){box.innerHTML='<div class="rs6-note"><div><strong>Unable to load email status.</strong> '+esc(e.message)+'</div></div>'})}
function askConfirm(title,text,yes){var d=qs('[data-confirm-dialog]');qs('[data-confirm-title]').textContent=title;qs('[data-confirm-text]').textContent=text;confirmYes=yes;openDialog(d)}
function processEmails(){var button=qs('[data-email-process]');if(!button||button.disabled)return;askConfirm('Process due emails','Process due Recruitment emails using the configured SMTP transport? Only pending/retrying messages are processed; unknown outcomes are not resent.',function(){button.disabled=true;request(root.dataset.emailProcess,{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify({limit:1})}).then(function(d){toast('Processed '+(d.processed||0)+' email(s); sent '+(d.sent||0)+', failed '+(d.failed||0)+'.');loadEmail()}).catch(function(e){toast(e.message,true);loadEmail()}).finally(function(){button.disabled=false})})}
function tab(name){if(['forms','scorecards','email'].indexOf(name)<0)name='forms';active=name;if(name==='email')loadEmail();qsa('[data-tab]').forEach(function(b){var on=b.dataset.tab===name;b.classList.toggle('active',on);b.setAttribute('aria-selected',on?'true':'false')});qsa('[data-panel]').forEach(function(p){p.classList.toggle('active',p.dataset.panel===name)});if(history.replaceState)history.replaceState(null,'','#settings-'+name);icons()}
function formWrap(){return state.application_forms&&state.application_forms.template?state.application_forms.template:{}}
function formSearch(){return String(qs('[data-search="forms"]').value||'').trim().toLowerCase()}
function fieldTypeLabel(t){return label(t||'text')}
function detailHead(icon,title,sub,chips,actions){return'<div class="rs6-detail-head"><span class="rs6-hero-icon">'+ico(icon)+'</span><div class="rs6-detail-title"><h2>'+esc(title)+'</h2><p>'+esc(sub||'')+'</p>'+(chips?'<div class="rs6-chips">'+chips+'</div>':'')+'</div><div class="rs6-detail-actions">'+(actions||'')+'</div></div>'}
function infoCards(items){return'<div class="rs6-info-grid">'+items.map(function(i){return'<div class="rs6-info"><span>'+esc(i[0])+'</span><b>'+(i[2]?i[1]:esc(i[1]))+'</b></div>'}).join('')+'</div>'}
function renderForm(){var wrap=formWrap(),r=wrap.template||{},fields=wrap.fields||[],q=formSearch(),status=qs('[data-filter="forms"]').value||'all',list=qs('[data-list="forms"]'),detail=qs('[data-detail="forms"]');var name=r.template_name||'Candidate Application Form',desc=r.description||'Candidate application form';var hay=[name,desc].join(' ').toLowerCase();if((q&&hay.indexOf(q)<0)||(status!=='all'&&(r.status||'active')!==status)){list.innerHTML=empty('clipboard-list','No matching application form','Try another search or status filter.','form',false);detail.innerHTML='';icons();return}
list.innerHTML='<div class="rs6-records"><button type="button" class="rs6-record active"><span class="rs6-icon">'+ico('clipboard-list')+'</span><span class="rs6-record-main"><strong>'+esc(name)+'</strong><small>'+fields.length+' question'+(fields.length===1?'':'s')+' · Updated '+dt(r.updated_at||r.created_at)+'</small></span>'+chip(r.status||'active')+'</button></div>';
var edit=can('forms')?'<button class="rs6-btn primary" type="button" data-action="edit-form">'+ico('pencil')+'Edit form</button>':'<span class="rs6-muted">View only</span>';
var qrows=fields.length?'<ol class="rs6-qlist">'+fields.map(function(f){return'<li><div class="rs6-q-main"><strong>'+esc(f.label||f.key||'Question')+'</strong><small>'+esc(f.key||'')+((f.options||[]).length?' · '+esc((f.options||[]).join(', ')):'')+'</small></div><span class="rs6-chip">'+esc(fieldTypeLabel(f.type))+'</span>'+(f.required?'<span class="rs6-chip required">Required</span>':'<span class="rs6-chip">Optional</span>')+'</li>'}).join('')+'</ol>':'<div class="rs6-empty-inline">No questions saved yet. Edit the form to add them.</div>';
detail.innerHTML=detailHead('clipboard-list',name,desc,chip(r.status||'active'),edit)+'<div class="rs6-detail-body">'+infoCards([['Questions',String(fields.length)],['Used by','Published jobs & candidate invitations'],['Last updated',dt(r.updated_at||r.created_at),true]])+'<section class="rs6-sec"><div class="rs6-sec-head"><span class="rs6-sec-no"></span><h3>Application questions</h3></div>'+qrows+'</section></div>';bindDynamic();icons()}
function scoreSearch(){return String(qs('[data-search="scorecards"]').value||'').trim().toLowerCase()}
function criteriaLabels(r){return(r.criteria||[]).map(function(x){return typeof x==='string'?x:(x.label||'')}).filter(Boolean)}
function renderScorecards(){var q=scoreSearch(),filter=qs('[data-filter="scorecards"]').value||'all',all=state.interview_kits||[],rows=all.filter(function(r){var hay=[r.kit_name,r.description].join(' ').toLowerCase();return(!q||hay.indexOf(q)>=0)&&(filter==='all'||r.status===filter)}),list=qs('[data-list="scorecards"]'),detail=qs('[data-detail="scorecards"]');
if(!rows.length){list.innerHTML=empty('list-checks',q?'No matching scorecards':'No interview scorecards yet',q?'Try another search or filter.':'Create a reusable evaluation scorecard for interview panels.','scorecard',can('scorecards'));detail.innerHTML='<div class="rs6-empty"><div><span class="rs6-empty-icon">'+ico('list-checks')+'</span><h3>Select a scorecard</h3><p>Scorecard details appear here.</p></div></div>';bindDynamic();icons();return}
if(!rows.some(function(r){return Number(r.id)===Number(sel.score)}))sel.score=rows[0].id;
list.innerHTML='<div class="rs6-records">'+rows.map(function(r){var on=Number(r.id)===Number(sel.score);return'<button type="button" class="rs6-record'+(on?' active':'')+'" data-action="pick-score" data-id="'+Number(r.id||0)+'"><span class="rs6-icon">'+ico('list-checks')+'</span><span class="rs6-record-main"><strong>'+esc(r.kit_name||'Untitled Scorecard')+'</strong><small>'+esc(r.description||'General interview')+' · '+((r.criteria||[]).length||0)+' criteria'+(r.is_default?' · Default':'')+'</small></span>'+chip(r.status||'active')+'</button>'}).join('')+'</div>';
var r=findScore(sel.score)||rows[0],crit=criteriaLabels(r);
var actions=can('scorecards')?'<button class="rs6-btn" type="button" data-action="toggle-score" data-id="'+Number(r.id||0)+'" data-status="'+(r.status==='active'?'inactive':'active')+'">'+(r.status==='active'?'Deactivate':'Activate')+'</button><button class="rs6-btn primary" type="button" data-action="edit-score" data-id="'+Number(r.id||0)+'">'+ico('pencil')+'Edit</button>':'<span class="rs6-muted">View only</span>';
detail.innerHTML=detailHead('list-checks',r.kit_name||'Untitled Scorecard',r.description||'General interview',chip(r.status||'active')+(r.is_default?'<span class="rs6-chip">Default</span>':''),actions)+'<div class="rs6-detail-body">'+infoCards([['Criteria',String(crit.length)],['Interview type',r.description||'General interview'],['Last updated',dt(r.updated_at||r.created_at),true]])+'<section class="rs6-sec"><div class="rs6-sec-head"><span class="rs6-sec-no"></span><h3>Evaluation criteria</h3></div>'+(crit.length?'<ol class="rs6-qlist">'+crit.map(function(x){return'<li><div class="rs6-q-main"><strong>'+esc(x)+'</strong></div></li>'}).join('')+'</ol>':'<div class="rs6-empty-inline">No criteria defined.</div>')+'</section></div>';bindDynamic();icons()}function render(){renderForm();renderScorecards();icons()}
function findScore(id){return(state.interview_kits||[]).find(function(r){return Number(r.id)===Number(id)})||null}
function addField(x){x=x||{key:'',label:'',type:'text',required:false,options:[]};var row=document.createElement('div');row.className='rs6-form-row';row.innerHTML='<input class="rs6-input" name="field_key" placeholder="field_key" value="'+esc(x.key||'')+'"><input class="rs6-input" name="field_label" placeholder="Question label" value="'+esc(x.label||'')+'"><select class="rs6-select" name="field_type">'+['text','email','number','date','textarea','select','file','checkbox','url'].map(function(t){return'<option value="'+t+'"'+(x.type===t?' selected':'')+'>'+label(t)+'</option>'}).join('')+'</select><input class="rs6-input" name="field_options" placeholder="Options, comma separated" value="'+esc((x.options||[]).join(', '))+'"><label class="rs6-check"><input type="checkbox" name="field_required"'+(x.required?' checked':'')+'>Required</label><button class="rs6-btn icon rs6-remove" type="button" aria-label="Remove">'+ico('trash-2')+'</button>';qs('[data-form-fields]').appendChild(row);qs('.rs6-remove',row).onclick=function(){row.remove()};icons()}
function openForm(){if(!can('forms')){toast('You do not have permission to manage the candidate form.',true);return}var wrap=formWrap(),r=wrap.template||{},f=qs('[data-form-editor]');f.elements.template_name.value=r.template_name||'Candidate Application Form';f.elements.description.value=r.description||'';qs('[data-form-fields]').innerHTML='';(wrap.fields||[]).forEach(addField);if(!(wrap.fields||[]).length){addField({key:'full_name',label:'Full Name',type:'text',required:true});addField({key:'email',label:'Email Address',type:'email',required:true})}openDialog(qs('[data-form-dialog]'))}
function saveForm(){var f=qs('[data-form-editor]');if(!f.reportValidity())return;var fields=qsa('.rs6-form-row',qs('[data-form-fields]')).map(function(r){return{key:qs('[name="field_key"]',r).value.trim(),label:qs('[name="field_label"]',r).value.trim(),type:qs('[name="field_type"]',r).value,required:qs('[name="field_required"]',r).checked,options:qs('[name="field_options"]',r).value.split(',').map(function(v){return v.trim()}).filter(Boolean)}}).filter(function(x){return x.key||x.label});post('/application-forms/template/save',{template_name:f.elements.template_name.value.trim(),description:f.elements.description.value.trim(),fields:fields}).then(function(){closeDialog(qs('[data-form-dialog]'));toast('Application form saved.');return load()}).catch(function(e){toast(e.message,true)})}
function openScore(row){if(!can('scorecards')){toast('You do not have permission to manage scorecards.',true);return}row=row||{};var f=qs('[data-score-form]');f.reset();f.elements.id.value=row.id||'';f.elements.kit_name.value=row.kit_name||'';f.elements.description.value=row.description||'';f.elements.status.value=row.status||'active';f.elements.is_default.checked=!!row.is_default;f.elements.criteria.value=(row.criteria||[]).map(function(x){return typeof x==='string'?x:(x.label||'')}).filter(Boolean).join('\n');openDialog(qs('[data-score-dialog]'))}
function saveScore(){var f=qs('[data-score-form]');if(!f.reportValidity())return;post('/interview-kit/save',{id:Number(f.elements.id.value||0),kit_name:f.elements.kit_name.value.trim(),description:f.elements.description.value.trim(),status:f.elements.status.value,is_default:f.elements.is_default.checked,criteria:f.elements.criteria.value.split(/\r?\n/).map(function(x){return x.trim()}).filter(Boolean)}).then(function(){closeDialog(qs('[data-score-dialog]'));toast('Interview scorecard saved.');return load()}).catch(function(e){toast(e.message,true)})}
function toggleScore(id,status){post('/status',{type:'interview_kit',id:Number(id),status:status}).then(function(){toast('Scorecard status updated.');return load()}).catch(function(e){toast(e.message,true)})}
function bindDynamic(){qsa('[data-empty]').forEach(function(b){b.onclick=function(){if(b.dataset.empty==='scorecard')openScore(null)}});qsa('[data-action]').forEach(function(b){b.onclick=function(){var a=b.dataset.action;if(a==='edit-form')openForm();else if(a==='edit-score')openScore(findScore(b.dataset.id));else if(a==='toggle-score')toggleScore(b.dataset.id,b.dataset.status);else if(a==='pick-score'){sel.score=Number(b.dataset.id);renderScorecards();return}var d=b.closest('details');if(d)d.open=false}})}
function load(){return request(root.dataset.overview,{headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(d){state=d||{};render();if((state._warnings||[]).length)toast('Some optional Recruitment settings are unavailable.',true)}).catch(function(e){qsa('[data-list]').forEach(function(t){t.innerHTML=empty('triangle-alert','Unable to load Recruitment Settings',e.message,'',false)});qsa('[data-detail]').forEach(function(t){t.innerHTML=''});icons()})}
qsa('[data-tab]').forEach(function(b){b.onclick=function(){tab(b.dataset.tab)}});
qs('[data-search="forms"]').oninput=renderForm;qs('[data-filter="forms"]').onchange=renderForm;qs('[data-search="scorecards"]').oninput=renderScorecards;qs('[data-filter="scorecards"]').onchange=renderScorecards;
var editForm=qs('[data-edit-form]');if(editForm)editForm.onclick=openForm;var newScore=qs('[data-new-scorecard]');if(newScore)newScore.onclick=function(){openScore(null)};qs('[data-add-field]').onclick=function(){addField()};qs('[data-save-form]').onclick=saveForm;qs('[data-save-score]').onclick=saveScore;
qsa('[data-close]').forEach(function(b){b.onclick=function(){closeDialog(qs(b.dataset.close==='form'?'[data-form-dialog]':'[data-score-dialog]'))}});
qsa('dialog').forEach(function(d){d.addEventListener('close',function(){document.documentElement.style.overflow=''});d.addEventListener('click',function(ev){if(ev.target===d&&d.hasAttribute('data-confirm-dialog'))closeDialog(d)})});var cNo=qs('[data-confirm-no]'),cYes=qs('[data-confirm-yes]');cNo.onclick=function(){confirmYes=null;closeDialog(qs('[data-confirm-dialog]'))};cYes.onclick=function(){var fn=confirmYes;confirmYes=null;closeDialog(qs('[data-confirm-dialog]'));if(fn)fn()};
var refreshMail=qs('[data-email-refresh]');if(refreshMail)refreshMail.onclick=loadEmail;var sendDue=qs('[data-email-process]');if(sendDue)sendDue.onclick=processEmails;var initial=location.hash.replace('#settings-','');tab(['forms','scorecards','email'].indexOf(initial)>=0?initial:'forms');load();icons();
}());
</script>
<link rel="stylesheet" href="<?= rs6_e(base_url('HRMS_Assets/css/recruitment-settings-v2.css')); ?>?v=<?= defined('FCPATH') ? (int) @filemtime(FCPATH . 'HRMS_Assets/css/recruitment-settings-v2.css') : 20261214; ?>">
</section>
