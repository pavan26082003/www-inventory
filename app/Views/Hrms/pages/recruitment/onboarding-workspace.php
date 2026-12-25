<?php
/**
 * Recruitment Onboarding — dedicated full-page joining workspace.
 * Accepted Offer -> verified pre-offer documents -> HR joining documents -> readiness -> Employee Master.
 * PHP 7.4 compatible.
 */
$csrfName = 'rise_csrf_token';
$csrfHash = '';
try {
    if (function_exists('csrf_token') && function_exists('csrf_hash')) {
        $csrfName = (string) csrf_token();
        $csrfHash = (string) csrf_hash();
    } elseif (function_exists('service')) {
        $security = service('security');
        if (is_object($security)) {
            if (method_exists($security, 'getCSRFTokenName')) $csrfName = (string) $security->getCSRFTokenName();
            if (method_exists($security, 'getCSRFHash')) $csrfHash = (string) $security->getCSRFHash();
        }
    }
} catch (\Throwable $e) {}
$onboardingId = (int) ($onboarding_id ?? 0);
?>
<section class="ob2-page" data-row-root
    data-case-id="<?= (int) $onboardingId ?>"
    data-csrf-name="<?= esc($csrfName) ?>"
    data-csrf-hash="<?= esc($csrfHash) ?>"
    data-list-endpoint="<?= site_url('hrms/admin/recruitment/onboarding') ?>"
    data-preoffer-base="<?= site_url('hrms/admin/recruitment/onboarding/pre-offer') ?>"
    data-preoffer-file-base="<?= site_url('hrms/admin/recruitment/onboarding/pre-offer/document') ?>"
    data-readiness-base="<?= site_url('hrms/admin/recruitment/onboarding/readiness') ?>"
    data-placement-options-base="<?= site_url('hrms/admin/recruitment/onboarding/placement-options') ?>"
    data-placement-update="<?= site_url('hrms/admin/recruitment/onboarding/update-placement') ?>"
    data-convert-endpoint="<?= site_url('hrms/admin/recruitment/onboarding/convert-employee') ?>"
    data-verify-endpoint="<?= site_url('hrms/admin/recruitment/onboarding/verify-efactor') ?>"
    data-uploads-base="<?= site_url('hrms/admin/recruitment/onboarding/uploads') ?>"
    data-upload-endpoint="<?= site_url('hrms/admin/recruitment/onboarding/uploads/upload') ?>"
    data-upload-file-base="<?= site_url('hrms/admin/recruitment/onboarding/uploads/file') ?>"
    data-upload-delete="<?= site_url('hrms/admin/recruitment/onboarding/uploads/delete') ?>">

    <header class="ob2-card ob2-case-header">
        <div class="ob2-case-top">
            <div class="ob2-case-identity">
                <div class="ob2-case-avatar" data-avatar>?</div>
                <div class="ob2-case-copy">
                    <div class="ob2-kicker">Recruitment · Joining workspace</div>
                    <div class="ob2-case-title-line">
                        <h1 data-name>Loading candidate...</h1>
                        <span class="jw-badge" data-status>Loading</span>
                    </div>
                    <p data-meta>Loading onboarding details...</p>
                    <div class="ob2-case-meta">
                        <span><i data-lucide="calendar-days"></i> Joining <b data-joining>—</b></span>
                        <span><i data-lucide="building-2"></i> <b data-branch>—</b></span>
                        <span><i data-lucide="layers"></i> <b data-department>—</b></span>
                    </div>
                </div>
            </div>
            <div class="ob2-actions">
                <button type="button" class="ob2-btn" data-back><i data-lucide="arrow-left"></i> Back to Onboarding</button>
                <button type="button" class="ob2-btn" data-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
            </div>
        </div>
        <div class="ob2-stage" aria-label="Joining progress">
            <div class="jw-step done" data-step="offer"><b><span class="ob2-num">1</span><i data-lucide="check"></i></b><em>Offer accepted</em><small>Accepted offer on file</small></div>
            <div class="jw-step" data-step="documents"><b><span class="ob2-num">2</span><i data-lucide="check"></i></b><em>Documents</em><small>Pre-offer verified</small></div>
            <div class="jw-step" data-step="readiness"><b><span class="ob2-num">3</span><i data-lucide="check"></i></b><em>Joining ready</em><small>Mandatory checks</small></div>
            <div class="jw-step" data-step="employee"><b><span class="ob2-num">4</span><i data-lucide="check"></i></b><em>Employee created</em><small>Employee Master</small></div>
        </div>
    </header>

    <div class="ob2-error" data-page-error hidden></div>

    <div class="ob2-kpis">
        <div class="ob2-card ob2-kpi"><span class="ob2-icon ob2-tone-blue"><i data-lucide="calendar-clock"></i></span><span class="ob2-grow"><span class="ob2-muted">Joining date</span><strong data-kpi-joining>—</strong><small data-kpi-joining-note>From the accepted Offer</small></span></div>
        <div class="ob2-card ob2-kpi"><span class="ob2-icon ob2-tone-orange"><i data-lucide="files"></i></span><span class="ob2-grow"><span class="ob2-muted">Pre-offer documents</span><strong data-kpi-docs>—</strong><small data-kpi-docs-note>Checking documents</small></span></div>
        <div class="ob2-card ob2-kpi"><span class="ob2-icon ob2-tone-green"><i data-lucide="list-checks"></i></span><span class="ob2-grow"><span class="ob2-muted">Readiness checks</span><strong data-kpi-ready>—</strong><small data-kpi-ready-note>Checking readiness</small></span></div>
        <div class="ob2-card ob2-kpi"><span class="ob2-icon ob2-tone-neutral"><i data-lucide="id-card"></i></span><span class="ob2-grow"><span class="ob2-muted">Employee Master</span><strong data-kpi-employee>Pending</strong><small data-kpi-employee-note>Not created yet</small></span></div>
    </div>

    <section class="jw-next" data-next-card>
        <span class="ob2-mini-icon ob2-tone-blue"><i data-lucide="route"></i></span>
        <div class="jw-next-copy">
            <small>Next action</small>
            <h2 data-next-title>Checking joining readiness...</h2>
            <p data-next-text>We are checking the candidate's joining setup and required records.</p>
        </div>
        <div class="jw-next-actions" data-next-actions></div>
    </section>

    <nav class="ob2-card ob2-tabs" role="tablist" aria-label="Onboarding sections">
        <button type="button" class="ob2-tab active" role="tab" aria-selected="true" data-ob-tab="setup"><span class="ob2-tab-icon"><i data-lucide="map-pinned"></i></span><span class="ob2-tab-copy"><strong>Joining setup</strong><small>Placement and joining date</small></span></button>
        <button type="button" class="ob2-tab" role="tab" aria-selected="false" data-ob-tab="documents"><span class="ob2-tab-icon"><i data-lucide="files"></i></span><span class="ob2-tab-copy"><strong>Documents</strong><small>Pre-offer and HR records</small></span></button>
        <button type="button" class="ob2-tab" role="tab" aria-selected="false" data-ob-tab="readiness"><span class="ob2-tab-icon"><i data-lucide="list-checks"></i></span><span class="ob2-tab-copy"><strong>Readiness</strong><small>Items needing attention</small></span></button>
        <button type="button" class="ob2-tab" role="tab" aria-selected="false" data-ob-tab="handoff"><span class="ob2-tab-icon"><i data-lucide="user-plus"></i></span><span class="ob2-tab-copy"><strong>Access &amp; handoff</strong><small>eFactor and Employee Master</small></span></button>
    </nav>

    <div class="ob2-tabpanel" data-ob-panel="setup">
        <div class="ob2-grid">
            <div>
                <section class="ob2-section" data-placement-card>
                    <div class="ob2-section-head">
                        <span class="ob2-mini-icon ob2-tone-blue"><i data-lucide="map-pinned"></i></span>
                        <div class="ob2-grow">
                            <h3>Employee Master placement</h3>
                            <p>Confirm where this candidate will be created. Correct it here if the Recruitment record is outdated.</p>
                        </div>
                        <span class="jw-badge" data-placement-status>Checking</span>
                    </div>
                    <div class="ob2-section-body">
                        <div class="ob2-fields">
                            <label><span>Branch</span><select data-placement-branch><option value="">Select branch</option></select></label>
                            <label><span>Department</span><select data-placement-department><option value="">Select department</option></select></label>
                            <label><span>Designation</span><select data-placement-designation><option value="">Select designation</option></select></label>
                            <label><span>Reporting manager <em>(optional)</em></span><select data-placement-manager><option value="">No manager assigned</option></select></label>
                        </div>
                        <div class="ob2-inline-footer">
                            <small data-placement-note>Select the current active Employee Master placement, then save.</small>
                            <button type="button" class="ob2-btn primary" data-save-placement><i data-lucide="save"></i> Save placement</button>
                        </div>
                    </div>
                </section>
            </div>
            <div>
                <section class="ob2-section">
                    <div class="ob2-section-head">
                        <span class="ob2-mini-icon ob2-tone-orange"><i data-lucide="calendar-days"></i></span>
                        <div class="ob2-grow"><h3>Joining date</h3><p>Offer details</p></div>
                    </div>
                    <div class="ob2-section-body">
                        <div class="ob2-big" data-side-joining>—</div>
                        <p class="ob2-help">Joining date comes from the accepted Offer. If it is missing or must change, review the Offer workflow.</p>
                        <button type="button" class="ob2-btn full" data-open-offers><i data-lucide="external-link"></i> Open Offer &amp; Documents</button>
                    </div>
                </section>
            </div>
        </div>
    </div>

    <div class="ob2-tabpanel" data-ob-panel="documents" hidden>
        <section class="ob2-panel">
            <div class="ob2-panel-head">
                <div class="ob2-panel-title">
                    <h2>Candidate &amp; joining documents</h2>
                    <p>Pre-offer documents remain read-only here. HR can add final joining records without duplicating the candidate checklist.</p>
                </div>
                <button type="button" class="ob2-btn primary" data-open-upload><i data-lucide="upload"></i> Upload HR document</button>
            </div>
        </section>
        <div class="ob2-doc-columns">
            <section class="ob2-section">
                <div class="ob2-doc-panel-head"><div><strong>Pre-offer documents</strong><small>Candidate-provided and verified before the Offer</small></div><span class="jw-badge" data-preoffer-status>Loading</span></div>
                <div class="jw-doc-list" data-preoffer-list><div class="jw-empty">Loading verified documents...</div></div>
            </section>
            <section class="ob2-section">
                <div class="ob2-doc-panel-head"><div><strong>HR &amp; joining documents</strong><small>Appointment, NDA, company forms, asset handover, etc.</small></div></div>
                <div class="jw-doc-list" data-upload-list><div class="jw-empty">No HR documents uploaded yet.</div></div>
            </section>
        </div>
    </div>

    <div class="ob2-tabpanel" data-ob-panel="readiness" hidden>
        <section class="ob2-section">
            <div class="ob2-section-head">
                <span class="ob2-mini-icon ob2-tone-green"><i data-lucide="list-checks"></i></span>
                <div class="ob2-grow">
                    <h3>Items requiring attention</h3>
                    <p>Only unresolved items are shown prominently. Every normal HR blocker has a direct action.</p>
                </div>
                <button type="button" class="ob2-btn small" data-check-readiness><i data-lucide="rotate-cw"></i> Recheck</button>
            </div>
            <div class="ob2-section-body">
                <div class="jw-readiness-summary" data-readiness-summary>Checking readiness...</div>
                <div class="jw-issue-list" data-action-issues><div class="jw-empty">Checking joining requirements...</div></div>
                <details class="ob2-details" data-system-wrap hidden>
                    <summary><span><i data-lucide="shield-alert"></i> System / integrity checks</span><small data-system-count></small></summary>
                    <div class="jw-system-list" data-system-issues></div>
                </details>
                <details class="ob2-details" data-completed-wrap>
                    <summary><span><i data-lucide="circle-check-big"></i> Completed checks</span><small data-completed-count></small></summary>
                    <div class="jw-completed-list" data-completed-checks></div>
                </details>
            </div>
        </section>
    </div>

    <div class="ob2-tabpanel" data-ob-panel="handoff" hidden>
        <div class="ob2-doc-columns">
            <section class="ob2-section">
                <div class="ob2-section-head">
                    <span class="ob2-mini-icon ob2-tone-blue"><i data-lucide="link-2"></i></span>
                    <div class="ob2-grow"><h3>eFactor account</h3><p>Optional access. Employee creation does not wait for login access.</p></div>
                    <span class="jw-badge warn" data-identity-status>Optional</span>
                </div>
                <div class="ob2-section-body">
                    <label class="ob2-field"><span>Existing Factor user ID</span><input class="ob2-input" type="number" min="1" placeholder="Factor user ID" data-factor-user-id></label>
                    <button type="button" class="ob2-btn full" data-verify-identity><i data-lucide="link-2"></i> Verify &amp; link</button>
                    <p class="ob2-help" data-identity-note>The employee can be created first and linked later from Employee Master.</p>
                </div>
            </section>
            <section class="ob2-section ob2-handoff">
                <div class="ob2-section-head">
                    <span class="ob2-mini-icon ob2-tone-green"><i data-lucide="user-plus"></i></span>
                    <div class="ob2-grow"><h3 data-handoff-title>Create Employee</h3><p>Final handoff</p></div>
                </div>
                <div class="ob2-section-body">
                    <p class="ob2-help" data-foot-state>Reviewing readiness...</p>
                    <button type="button" class="ob2-btn primary full" data-convert disabled><i data-lucide="user-plus"></i> Create Employee</button>
                    <button type="button" class="ob2-btn full" data-open-employee hidden><i data-lucide="id-card"></i> Open Employee Record</button>
                </div>
            </section>
        </div>
    </div>

    <div class="ob2-modal" data-upload-modal hidden aria-hidden="true">
        <form class="ob2-modal-card" data-upload-form role="dialog" aria-modal="true" aria-labelledby="ob2UploadTitle">
            <div class="ob2-modal-head">
                <div><div class="ob2-kicker">Joining record</div><h3 id="ob2UploadTitle">Upload HR document</h3></div>
                <button class="ob2-icon-btn" type="button" data-close-upload aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="ob2-fields">
                <label><span>Document type</span><select name="category" required><option value="joining_document">Joining / HR Document</option><option value="asset_handover">Asset Handover Document</option><option value="other">Other HR Document</option></select></label>
                <label><span>Document name</span><input name="document_label" maxlength="180" required placeholder="e.g. Appointment Letter"></label>
                <label class="full"><span>File</span><input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" required><small>PDF, image or Word file · maximum 10 MB</small></label>
                <label class="full"><span>Note <em>Optional</em></span><textarea name="note" maxlength="1000" rows="3" placeholder="Reference, issue details, or HR note"></textarea></label>
            </div>
            <div class="ob2-modal-actions"><button type="button" class="ob2-btn" data-close-upload>Cancel</button><button type="submit" class="ob2-btn primary"><i data-lucide="upload"></i> Upload</button></div>
        </form>
    </div>

    <div class="ob2-modal" data-confirm-modal hidden>
        <div class="ob2-modal-card narrow" role="alertdialog" aria-modal="true" aria-labelledby="ob2ConfirmTitle" aria-describedby="ob2ConfirmCopy">
            <span class="ob2-mini-icon ob2-tone-orange"><i data-lucide="circle-help"></i></span>
            <h3 id="ob2ConfirmTitle" data-confirm-title>Please confirm</h3>
            <p id="ob2ConfirmCopy" data-confirm-copy></p>
            <div class="ob2-modal-actions"><button type="button" class="ob2-btn" data-confirm-cancel>Cancel</button><button type="button" class="ob2-btn primary" data-confirm-ok>Confirm</button></div>
        </div>
    </div>

    <div class="ob2-toast" data-toast hidden role="status" aria-live="polite"></div>
</section>

<script>
(function(){
'use strict';
var root=document.querySelector('[data-row-root]');if(!root)return;
var caseId=Number(root.dataset.caseId||0),state={current:null,capabilities:{},readiness:null,preoffer:null,placement:null};
var $=function(q){return root.querySelector(q);};
var els={name:$('[data-name]'),avatar:$('[data-avatar]'),status:$('[data-status]'),meta:$('[data-meta]'),joining:$('[data-joining]'),sideJoining:$('[data-side-joining]'),department:$('[data-department]'),branch:$('[data-branch]'),error:$('[data-page-error]'),preStatus:$('[data-preoffer-status]'),preList:$('[data-preoffer-list]'),uploadList:$('[data-upload-list]'),readinessSummary:$('[data-readiness-summary]'),actionIssues:$('[data-action-issues]'),systemWrap:$('[data-system-wrap]'),systemCount:$('[data-system-count]'),systemIssues:$('[data-system-issues]'),completedWrap:$('[data-completed-wrap]'),completedCount:$('[data-completed-count]'),completedChecks:$('[data-completed-checks]'),foot:$('[data-foot-state]'),convert:$('[data-convert]'),openEmployee:$('[data-open-employee]'),handoffTitle:$('[data-handoff-title]'),factor:$('[data-factor-user-id]'),identityStatus:$('[data-identity-status]'),identityNote:$('[data-identity-note]'),placementStatus:$('[data-placement-status]'),placementBranch:$('[data-placement-branch]'),placementDepartment:$('[data-placement-department]'),placementDesignation:$('[data-placement-designation]'),placementManager:$('[data-placement-manager]'),placementNote:$('[data-placement-note]'),placementSave:$('[data-save-placement]'),placementCard:$('[data-placement-card]'),nextCard:$('[data-next-card]'),nextTitle:$('[data-next-title]'),nextText:$('[data-next-text]'),nextActions:$('[data-next-actions]'),uploadModal:$('[data-upload-modal]'),uploadForm:$('[data-upload-form]'),toast:$('[data-toast]'),kJoining:$('[data-kpi-joining]'),kJoiningNote:$('[data-kpi-joining-note]'),kDocs:$('[data-kpi-docs]'),kDocsNote:$('[data-kpi-docs-note]'),kReady:$('[data-kpi-ready]'),kReadyNote:$('[data-kpi-ready-note]'),kEmp:$('[data-kpi-employee]'),kEmpNote:$('[data-kpi-employee-note]'),confirm:$('[data-confirm-modal]'),cTitle:$('[data-confirm-title]'),cCopy:$('[data-confirm-copy]'),cOk:$('[data-confirm-ok]')};
var ep={list:root.dataset.listEndpoint,pre:root.dataset.preofferBase,preFile:root.dataset.preofferFileBase,readiness:root.dataset.readinessBase,placementOptions:root.dataset.placementOptionsBase,placementUpdate:root.dataset.placementUpdate,convert:root.dataset.convertEndpoint,verify:root.dataset.verifyEndpoint,uploads:root.dataset.uploadsBase,upload:root.dataset.uploadEndpoint,uploadFile:root.dataset.uploadFileBase,uploadDelete:root.dataset.uploadDelete};
function esc(v){return String(v==null?'':v).replace(/[&<>'"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c];});}
function initials(n){var a=String(n||'').trim().split(/\s+/).filter(Boolean);return ((a[0]||'?').charAt(0)+(a[1]||'').charAt(0)).toUpperCase();}
function nice(v){return String(v||'').replace(/_/g,' ').replace(/\b\w/g,function(c){return c.toUpperCase();});}
function date(v){if(!v)return '—';var d=new Date(String(v).replace(' ','T'));return isNaN(d.getTime())?String(v).slice(0,10):d.toLocaleDateString(undefined,{day:'2-digit',month:'short',year:'numeric'});}
function bytes(n){n=Number(n||0);if(n<1024)return n+' B';if(n<1048576)return (n/1024).toFixed(1)+' KB';return (n/1048576).toFixed(1)+' MB';}
function statusClass(s){s=String(s||'');return s==='completed'||s==='ready_to_join'?'success':s==='cancelled'?'danger':s==='verification_pending'?'warn':'';}
function csrfHeaders(){var h={'X-Requested-With':'XMLHttpRequest'},n=root.dataset.csrfName,hv=root.dataset.csrfHash;if(n&&hv)h[n]=hv;return h;}
function updateCsrf(r){var h=r.headers.get('X-CSRF-TOKEN')||r.headers.get('X-CSRF-HASH');if(h)root.dataset.csrfHash=h;}
function api(url,opts){opts=opts||{};opts.headers=Object.assign({},csrfHeaders(),opts.headers||{});return fetch(url,opts).then(function(r){updateCsrf(r);return r.json().catch(function(){return {success:false,message:'Unexpected server response.'};}).then(function(j){if(!r.ok||!j.success)throw new Error(j.message||'Request failed.');return j.data||{};});});}
function post(url,payload){return api(url,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload||{})});}
function icon(){if(window.lucide&&lucide.createIcons)lucide.createIcons();}
function toast(msg){els.toast.textContent=msg;els.toast.hidden=false;clearTimeout(toast.t);toast.t=setTimeout(function(){els.toast.hidden=true;},2800);}
function showError(msg){els.error.textContent=msg;els.error.hidden=false;}
function clearError(){els.error.hidden=true;els.error.textContent='';}
function setStep(name,stateName){var el=root.querySelector('[data-step="'+name+'"]');if(!el)return;el.classList.remove('done','current');if(stateName)el.classList.add(stateName);}
function ruleByKey(key){var rules=(state.readiness&&state.readiness.rules)||[];return rules.find(function(r){return String(r.key||'')===key;})||null;}
function rulePassed(key){var r=ruleByKey(key);return !!(r&&String(r.state||'')==='pass');}
function daysTo(v){if(!v)return null;var d=new Date(String(v).replace(' ','T'));if(isNaN(d.getTime()))return null;var t=new Date();t.setHours(0,0,0,0);d.setHours(0,0,0,0);return Math.round((d-t)/86400000);}
function rel(v){var n=daysTo(v);if(n===null)return 'Date not set';if(n===0)return 'Today';if(n===1)return 'Tomorrow';if(n>1)return 'In '+n+' days';return Math.abs(n)+' day'+(n===-1?'':'s')+' ago';}
function updateKpis(){var r=state.current||{},jd=r.joining_date||r.offer_joining_date||'';els.kJoining.textContent=date(jd);els.kJoiningNote.textContent=jd?rel(jd):'Not set on the accepted Offer';var docRows=state.preoffer&&Array.isArray(state.preoffer.documents)?state.preoffer.documents:null;if(docRows&&docRows.length){var ok=docRows.filter(function(x){var s=String(x.status||'');return s==='verified'||s==='not_applicable';}).length;els.kDocs.textContent=ok+' / '+docRows.length;els.kDocsNote.textContent=ok===docRows.length?'All verified':(docRows.length-ok)+' still to review';}else if(rulePassed('pre_offer_documents')){els.kDocs.textContent='Verified';els.kDocsNote.textContent='No separate checklist required';}else{els.kDocs.textContent='—';els.kDocsNote.textContent=docRows?'No document record':'Checking documents';}var rules=(state.readiness&&state.readiness.rules)||[];if(rules.length){var passed=rules.filter(function(x){return String(x.state||'')==='pass';}).length;els.kReady.textContent=passed+' / '+rules.length;els.kReadyNote.textContent=state.readiness.conversion_ready?'All mandatory checks passed':'Mandatory checks still open';}else{els.kReady.textContent='—';els.kReadyNote.textContent=state.readiness?'No checks returned':'Checking readiness';}var emp=currentEmployeeId();els.kEmp.textContent=emp>0?'Created':(state.readiness&&state.readiness.conversion_ready?'Ready':'Pending');els.kEmpNote.textContent=emp>0?'Employee #'+emp:(state.readiness&&state.readiness.conversion_ready?'Ready to create':'Not created yet');}
function showTab(name){root.querySelectorAll('[data-ob-tab]').forEach(function(b){var on=b.dataset.obTab===name;b.classList.toggle('active',on);b.setAttribute('aria-selected',on?'true':'false');});root.querySelectorAll('[data-ob-panel]').forEach(function(p){p.hidden=p.dataset.obPanel!==name;});}
var askResolve=null;
function ask(title,copy,okLabel){return new Promise(function(res){if(askResolve)askResolve(false);askResolve=res;els.cTitle.textContent=title;els.cCopy.textContent=copy;els.cOk.textContent=okLabel||'Confirm';els.confirm.hidden=false;document.body.classList.add('ob2-modal-open');els.cOk.focus();});}
function closeAsk(v){els.confirm.hidden=true;document.body.classList.remove('ob2-modal-open');var r=askResolve;askResolve=null;if(r)r(v);}
function refreshSteps(){var docs=rulePassed('pre_offer_documents'),ready=!!(state.readiness&&state.readiness.conversion_ready),completed=state.current&&String(state.current.onboarding_status||'')==='completed';setStep('offer','done');setStep('documents',docs?'done':'current');setStep('readiness',ready?'done':docs?'current':'');setStep('employee',completed?'done':ready?'current':'');updateKpis();}
function currentEmployeeId(){var r=state.current||{};return Number(r.converted_user_id||r.user_id||0);}
function renderHeader(){var r=state.current||{},name=r.candidate_name||((r.candidate_first_name||'')+' '+(r.candidate_last_name||'')).trim()||'Candidate';els.name.textContent=name;els.avatar.textContent=initials(name);els.status.textContent=nice(r.onboarding_status||'in_progress');els.status.className='jw-badge '+statusClass(r.onboarding_status);els.meta.textContent=[r.job_title||r.designation_name,r.designation_name&&r.job_title&&r.designation_name!==r.job_title?r.designation_name:'',r.candidate_email].filter(Boolean).join(' · ');var jd=date(r.joining_date||r.offer_joining_date);els.joining.textContent=jd;els.sideJoining.textContent=jd;els.department.textContent=r.department_name||'—';els.branch.textContent=r.branch_name||'—';if(r.main_user_id)els.factor.value=r.main_user_id;refreshSteps();}
function loadCase(){clearError();return api(ep.list).then(function(d){state.capabilities=d.capabilities||{};var rows=d.rows||[];state.current=rows.find(function(r){return Number(r.id)===caseId;})||null;if(!state.current)throw new Error('This onboarding case could not be found or is no longer available.');renderHeader();return Promise.all([loadPreOffer(),loadUploads(),loadPlacementOptions(),loadReadiness()]);}).catch(function(e){showError(e.message);els.name.textContent='Onboarding unavailable';els.meta.textContent='Return to the Onboarding list and try again.';});}
function loadPreOffer(){if(!state.current)return Promise.resolve();els.preList.innerHTML='<div class="jw-empty">Loading verified documents...</div>';return api(ep.pre+'/'+caseId).then(function(d){state.preoffer=d||{};var summary=d.summary||{},rows=d.documents||[];els.preStatus.textContent=summary.verified?'Verified':'Review';els.preStatus.className='jw-badge '+(summary.verified?'success':'warn');if(!rows.length){els.preList.innerHTML='<div class="jw-empty">No separate pre-offer document record for this candidate.</div>';syncPreofferStatus();return;}els.preList.innerHTML=rows.map(function(x){var st=String(x.status||'missing'),canFile=Number(x.candidate_size_bytes||0)>0;return '<div class="jw-doc-row"><div class="jw-doc-main"><span class="jw-doc-icon"><i data-lucide="file-check-2"></i></span><div><strong>'+esc(x.document_label||'Document')+'</strong><small>'+esc(nice(st))+(x.review_note?' · '+esc(x.review_note):'')+'</small></div></div><div class="jw-doc-actions"><span class="jw-badge '+(st==='verified'||st==='not_applicable'?'success':'warn')+'">'+esc(nice(st))+'</span>'+(canFile?'<a class="jw-mini-btn" target="_blank" href="'+esc(ep.preFile+'/'+Number(x.id)+'/file')+'">View</a>':'')+'</div></div>';}).join('');syncPreofferStatus();icon();}).catch(function(e){state.preoffer=null;els.preStatus.textContent='Unavailable';els.preStatus.className='jw-badge danger';els.preList.innerHTML='<div class="jw-empty">'+esc(e.message)+'</div>';});}
function syncPreofferStatus(){updateKpis();var r=ruleByKey('pre_offer_documents');if(!r)return;var rows=state.preoffer&&Array.isArray(state.preoffer.documents)?state.preoffer.documents:[];if(String(r.state||'')==='pass'){els.preStatus.textContent='Verified';els.preStatus.className='jw-badge success';if(state.preoffer&&!(state.preoffer.documents||[]).length)els.preList.innerHTML='<div class="jw-empty">No separate checklist is required for this historical accepted Offer.</div>';}}
function loadUploads(){if(!state.current)return Promise.resolve();return api(ep.uploads+'/'+caseId).then(function(d){var rows=d.rows||[];if(!rows.length){els.uploadList.innerHTML='<div class="jw-empty">No HR documents uploaded yet.</div>';return;}els.uploadList.innerHTML=rows.map(function(x){return '<div class="jw-doc-row"><div class="jw-doc-main"><span class="jw-doc-icon"><i data-lucide="file-text"></i></span><div><strong>'+esc(x.document_label||'Document')+'</strong><small>'+esc(nice(x.category))+' · '+esc(x.original_name||'')+' · '+esc(bytes(x.size_bytes))+(x.uploaded_by_name?' · '+esc(x.uploaded_by_name):'')+'</small></div></div><div class="jw-doc-actions"><a class="jw-mini-btn" target="_blank" href="'+esc(ep.uploadFile+'/'+Number(x.id)+'/preview')+'">View</a><a class="jw-mini-btn" href="'+esc(ep.uploadFile+'/'+Number(x.id)+'/download')+'">Download</a>'+(state.capabilities.can_manage?'<button type="button" class="jw-mini-btn danger" data-delete-upload="'+Number(x.id)+'">Delete</button>':'')+'</div></div>';}).join('');icon();}).catch(function(e){els.uploadList.innerHTML='<div class="jw-empty">'+esc(e.message)+'</div>';});}
function option(v,label,selected){return '<option value="'+Number(v||0)+'"'+(selected?' selected':'')+'>'+esc(label||'')+'</option>';}
function branchOption(v,label,selected){return '<option value="'+esc(String(v||''))+'"'+(selected?' selected':'')+'>'+esc(label||'')+'</option>';}
function renderPlacement(){var d=state.placement||{},cur=d.current||{},branches=Array.isArray(d.branches)?d.branches:[],deps=Array.isArray(d.departments)?d.departments:[],desigs=Array.isArray(d.designations)?d.designations:[],managers=Array.isArray(d.managers)?d.managers:[],bid=String(cur.branch_id||''),did=Number(cur.department_id||0),sid=Number(cur.designation_id||0),mid=Number(cur.reporting_manager_user_id||0);els.placementBranch.innerHTML='<option value="">Select branch</option>'+branches.map(function(x){return branchOption(x.id,x.branch_name,String(x.id)===bid);}).join('');var filteredDeps=deps.filter(function(x){return !bid||String(x.branch_id)===bid;});if(did&&!filteredDeps.some(function(x){return Number(x.id)===did;}))did=0;els.placementDepartment.innerHTML='<option value="">Select department</option>'+filteredDeps.map(function(x){return option(x.id,x.department_name,Number(x.id)===did);}).join('');var filteredDes=desigs.filter(function(x){return !did||Number(x.department_id)===did;});if(sid&&!filteredDes.some(function(x){return Number(x.id)===sid;}))sid=0;els.placementDesignation.innerHTML='<option value="">Select designation</option>'+filteredDes.map(function(x){return option(x.id,x.designation_name,Number(x.id)===sid);}).join('');els.placementManager.innerHTML='<option value="">No manager assigned</option>'+managers.map(function(x){var label=x.display_name||('Employee #'+Number(x.id));if(x.employee_code)label+=' · '+x.employee_code;return option(x.id,label,Number(x.id)===mid);}).join('');var resolved=!!cur.resolved;els.placementStatus.textContent=resolved?'Ready':'Needs Fix';els.placementStatus.className='jw-badge '+(resolved?'success':'danger');els.placementNote.textContent=d.schema_ready===false?'Placement correction needs the included onboarding placement SQL patch before it can be saved.':(cur.source==='onboarding_override'?'Using the saved Joining placement override.':'Current placement comes from the accepted Offer / Recruitment Job. Change it here only if it is no longer correct.');els.placementSave.disabled=!state.capabilities.can_manage||d.schema_ready===false;updateHeaderPlacementLabels();}
function updateHeaderPlacementLabels(){if(!state.placement)return;var bid=String(els.placementBranch.value||''),did=Number(els.placementDepartment.value||0),branches=state.placement.branches||[],deps=state.placement.departments||[];var b=branches.find(function(x){return String(x.id)===bid;}),d=deps.find(function(x){return Number(x.id)===did;});if(b)els.branch.textContent=b.branch_name||'—';if(d)els.department.textContent=d.department_name||'—';}
function loadPlacementOptions(){if(!state.current)return Promise.resolve();els.placementStatus.textContent='Checking';els.placementStatus.className='jw-badge';return api(ep.placementOptions+'/'+caseId).then(function(d){state.placement=d||{};renderPlacement();icon();}).catch(function(e){state.placement=null;els.placementStatus.textContent='Unavailable';els.placementStatus.className='jw-badge danger';els.placementNote.textContent=e.message;els.placementSave.disabled=true;});}
function refreshPlacementDepartments(){var d=state.placement||{},bid=String(els.placementBranch.value||''),deps=Array.isArray(d.departments)?d.departments:[];els.placementDepartment.innerHTML='<option value="">Select department</option>'+deps.filter(function(x){return String(x.branch_id)===bid;}).map(function(x){return option(x.id,x.department_name,false);}).join('');els.placementDesignation.innerHTML='<option value="">Select designation</option>';updateHeaderPlacementLabels();}
function refreshPlacementDesignations(){var d=state.placement||{},did=Number(els.placementDepartment.value||0),rows=Array.isArray(d.designations)?d.designations:[];els.placementDesignation.innerHTML='<option value="">Select designation</option>'+rows.filter(function(x){return Number(x.department_id)===did;}).map(function(x){return option(x.id,x.designation_name,false);}).join('');updateHeaderPlacementLabels();}
function savePlacement(){var bid=String(els.placementBranch.value||''),did=Number(els.placementDepartment.value||0),sid=Number(els.placementDesignation.value||0),mid=Number(els.placementManager.value||0);if(!bid||!did||!sid){toast('Select Branch, Department and Designation.');return;}els.placementSave.disabled=true;post(ep.placementUpdate,{onboarding_id:caseId,branch_id:bid,department_id:did,designation_id:sid,reporting_manager_user_id:mid}).then(function(){toast('Employee Master placement saved.');return Promise.all([loadCaseHeaderOnly(),loadPlacementOptions(),loadReadiness()]);}).catch(function(e){toast(e.message);}).finally(function(){if(state.placement&&state.placement.schema_ready!==false)els.placementSave.disabled=!state.capabilities.can_manage;});}
function actionButton(rule){var key=String(rule.key||''),block=String(rule.blocker||'').toLowerCase();if(key==='workforce_assignment'||(key==='exceptions'&&/(placement|branch|department|designation)/.test(block)))return '<button type="button" class="jw-btn" data-focus-placement><i data-lucide="map-pinned"></i> Fix Placement</button>';if(key==='pre_offer_documents')return '<button type="button" class="jw-btn" data-open-offers><i data-lucide="files"></i> Complete Documents</button>';if(key==='joining_date')return '<button type="button" class="jw-btn" data-open-offers><i data-lucide="calendar-days"></i> Review Joining Date</button>';if(key==='candidate_response')return '<button type="button" class="jw-btn" data-open-offers><i data-lucide="badge-check"></i> Review Acceptance</button>';if(key==='accepted_offer'||key==='offer_snapshot'||key==='lineage')return '<button type="button" class="jw-btn" data-open-offers><i data-lucide="external-link"></i> Open Offer</button>';if(key==='schema'||key==='exceptions')return '<button type="button" class="jw-btn" data-check-readiness><i data-lucide="refresh-cw"></i> Recheck</button>';if(key==='not_converted'&&currentEmployeeId()>0)return '<button type="button" class="jw-btn" data-open-employee><i data-lucide="id-card"></i> Open Employee</button>';return '<button type="button" class="jw-btn" data-check-readiness><i data-lucide="refresh-cw"></i> Recheck</button>';}
function issueHtml(r){var st=String(r.state||'fail'),msg=r.blocker||r.recommended_action||nice(st);return '<div class="jw-issue '+esc(st)+'"><span class="jw-issue-icon"><i data-lucide="'+(st==='optional'?'info':'triangle-alert')+'"></i></span><div class="jw-issue-copy"><strong>'+esc(r.label||r.key)+'</strong><small>'+esc(msg)+'</small></div><div class="jw-issue-actions">'+actionButton(r)+'</div></div>';}
function systemHtml(r){return '<div class="jw-system-row"><div><strong>'+esc(r.label||r.key)+'</strong><small>'+esc(r.blocker||r.recommended_action||'Needs attention')+'</small></div><div>'+actionButton(r)+'</div></div>';}
function completedHtml(r){return '<div class="jw-complete-row"><span><i data-lucide="check"></i></span><div style="flex:1"><strong>'+esc(r.label||r.key)+'</strong><small>Ready</small></div></div>';}
function updateIdentity(rules){var r=rules.find(function(x){return String(x.key||'')==='identity';});if(!r)return;if(String(r.state||'')==='pass'){els.identityStatus.textContent='Linked';els.identityStatus.className='jw-badge success';els.identityNote.textContent='eFactor/ERP identity is verified for this candidate.';}else{els.identityStatus.textContent='Optional';els.identityStatus.className='jw-badge warn';els.identityNote.textContent='No verified eFactor identity is linked yet. This does not block Employee creation.';}}
function updateHandoff(d,rules){var employeeId=currentEmployeeId(),conversion=!!d.conversion_ready;if(employeeId>0){els.convert.hidden=true;els.openEmployee.hidden=false;els.handoffTitle.textContent='Employee Created';els.foot.textContent='Employee #'+employeeId+' has already been created from this onboarding case.';return;}els.convert.hidden=false;els.openEmployee.hidden=true;els.handoffTitle.textContent='Create Employee';els.convert.disabled=!conversion||!state.capabilities.can_convert;els.foot.textContent=conversion?'All mandatory checks passed. Create the Employee Master record when you are ready.':'Resolve the remaining mandatory items shown in the workspace.';}
function updateNextAction(d,userFails,systemFails){var employeeId=currentEmployeeId();els.nextCard.classList.remove('ready','attention','blocked');if(employeeId>0){els.nextCard.classList.add('ready');els.nextTitle.textContent='Employee record created';els.nextText.textContent='The Recruitment handoff is complete. Open the Employee record to continue normal HRMS management.';els.nextActions.innerHTML='<button type="button" class="jw-btn primary" data-open-employee><i data-lucide="id-card"></i> Open Employee</button>';return;}if(d.conversion_ready){els.nextCard.classList.add('ready');els.nextTitle.textContent='Ready to create employee';els.nextText.textContent='All mandatory joining checks are complete. eFactor access can still be linked later.';els.nextActions.innerHTML='<button type="button" class="jw-btn primary" data-convert><i data-lucide="user-plus"></i> Create Employee</button>';return;}var first=userFails[0]||systemFails[0];if(first){els.nextCard.classList.add(systemFails.length&&!userFails.length?'blocked':'attention');els.nextTitle.textContent=first.label||'Joining action required';els.nextText.textContent=first.blocker||first.recommended_action||'Resolve this item to continue.';els.nextActions.innerHTML=actionButton(first);return;}els.nextCard.classList.add('attention');els.nextTitle.textContent='Review joining setup';els.nextText.textContent='Recheck the candidate readiness before creating the employee.';els.nextActions.innerHTML='<button type="button" class="jw-btn" data-check-readiness><i data-lucide="refresh-cw"></i> Recheck</button>';}
function loadReadiness(){if(!state.current)return Promise.resolve();els.readinessSummary.textContent='Checking readiness...';els.actionIssues.innerHTML='<div class="jw-empty">Checking joining requirements...</div>';return api(ep.readiness+'/'+caseId).then(function(d){state.readiness=d||{};var rules=Array.isArray(d.rules)?d.rules:[],systemKeys=['schema','lineage','offer_snapshot','exceptions'],employeeId=currentEmployeeId();var fails=rules.filter(function(r){return String(r.state||'')==='fail';});var userFails=fails.filter(function(r){return systemKeys.indexOf(String(r.key||''))<0&&!(String(r.key||'')==='not_converted'&&employeeId>0);});var systemFails=fails.filter(function(r){return systemKeys.indexOf(String(r.key||''))>=0;});var passed=rules.filter(function(r){return String(r.state||'')==='pass';});if(userFails.length){els.readinessSummary.className='jw-readiness-summary bad';els.readinessSummary.textContent=userFails.length+' joining item'+(userFails.length===1?'':'s')+' need HR action before Employee creation.';els.actionIssues.innerHTML=userFails.map(issueHtml).join('');}else if(systemFails.length){els.readinessSummary.className='jw-readiness-summary bad';els.readinessSummary.textContent='Normal joining tasks are complete, but '+systemFails.length+' system/integrity check'+(systemFails.length===1?'':'s')+' still need attention.';els.actionIssues.innerHTML='<div class="jw-empty">No normal HR joining tasks are outstanding.</div>';}else{els.readinessSummary.className='jw-readiness-summary good';els.readinessSummary.textContent='All mandatory joining checks are complete.';els.actionIssues.innerHTML='<div class="jw-empty">No unresolved joining actions.</div>';}
els.systemWrap.hidden=systemFails.length===0;els.systemCount.textContent=systemFails.length?systemFails.length+' issue'+(systemFails.length===1?'':'s'):'';els.systemIssues.innerHTML=systemFails.map(systemHtml).join('');els.completedCount.textContent=passed.length+' ready';els.completedChecks.innerHTML=passed.map(completedHtml).join('');updateIdentity(rules);updateHandoff(d,rules);updateNextAction(d,userFails,systemFails);syncPreofferStatus();refreshSteps();icon();}).catch(function(e){state.readiness=null;els.readinessSummary.className='jw-readiness-summary bad';els.readinessSummary.textContent='Unable to evaluate readiness.';els.actionIssues.innerHTML='<div class="jw-empty">'+esc(e.message)+'</div>';els.foot.textContent='Readiness could not be checked.';refreshSteps();});}
function openUpload(){if(!state.current)return;els.uploadForm.reset();els.uploadModal.hidden=false;els.uploadModal.setAttribute('aria-hidden','false');document.body.classList.add('ob2-modal-open');}
function closeUpload(){els.uploadModal.hidden=true;els.uploadModal.setAttribute('aria-hidden','true');document.body.classList.remove('ob2-modal-open');}
function upload(ev){ev.preventDefault();if(!state.current)return;var f=new FormData(els.uploadForm);f.append('onboarding_id',caseId);var n=root.dataset.csrfName,h=root.dataset.csrfHash;if(n&&h)f.append(n,h);var btn=els.uploadForm.querySelector('[type="submit"]');btn.disabled=true;fetch(ep.upload,{method:'POST',headers:{'X-Requested-With':'XMLHttpRequest'},body:f}).then(function(r){updateCsrf(r);return r.json().then(function(j){if(!r.ok||!j.success)throw new Error(j.message||'Upload failed.');return j.data||{};});}).then(function(){toast('Onboarding document uploaded.');closeUpload();loadUploads();}).catch(function(e){toast(e.message);}).finally(function(){btn.disabled=false;});}
function deleteUpload(id){ask('Delete this document?','The onboarding document record and its file will be permanently removed.','Delete document').then(function(ok){if(!ok)return;post(ep.uploadDelete,{upload_id:Number(id)}).then(function(){toast('Document deleted.');loadUploads();}).catch(function(e){toast(e.message);});});}
function loadCaseHeaderOnly(){return api(ep.list).then(function(d){state.capabilities=d.capabilities||state.capabilities;var rows=d.rows||[];var row=rows.find(function(r){return Number(r.id)===caseId;});if(row){state.current=row;renderHeader();}});}
function convert(){if(!state.current)return;ask('Create Employee Master record?','This creates the employee record for this candidate from the accepted Offer and the confirmed placement.','Create Employee').then(function(ok){if(!ok)return;els.convert.disabled=true;post(ep.convert,{onboarding_id:caseId}).then(function(d){toast('Employee created successfully'+(d.employee_id?' #'+d.employee_id:'')+'.');return Promise.all([loadCaseHeaderOnly(),loadReadiness()]);}).catch(function(e){toast(e.message);loadReadiness();});});}
function verifyIdentity(){if(!state.current)return;var id=Number(els.factor.value||0);if(id<=0){toast('Enter a valid Factor user ID.');return;}post(ep.verify,{onboarding_id:caseId,factor_user_id:id,email:state.current.candidate_email||'',mobile:state.current.candidate_mobile||''}).then(function(){toast('eFactor identity verified.');return Promise.all([loadCaseHeaderOnly(),loadReadiness()]);}).catch(function(e){toast(e.message);});}
function openOffers(){var r=state.current||{},appId=Number(r.application_id||0),candidateId=Number(r.candidate_id||0);try{if(appId>0)sessionStorage.setItem('hrms_recruitment_open_application_id',String(appId));if(candidateId>0)sessionStorage.setItem('hrms_recruitment_open_candidate_id',String(candidateId));}catch(e){}if(window.HRMS_ADMIN&&typeof window.HRMS_ADMIN.navigate==='function'){window.HRMS_ADMIN.navigate('recruitment-candidate-pipeline',{tab:null,id:null});return;}window.location.hash='recruitment-candidate-pipeline';}
function openEmployee(){var id=currentEmployeeId();if(id<=0){toast('Employee record has not been created yet.');return;}if(window.HRMS_ADMIN&&typeof window.HRMS_ADMIN.navigate==='function'){window.HRMS_ADMIN.navigate('employee-details',{employee_id:id});}else{var u=new URL(window.location.href);u.searchParams.set('employee_id',String(id));u.hash='employee-details';window.location.href=u.toString();}}
root.addEventListener('click',function(e){var tab=e.target.closest('[data-ob-tab]');if(tab){showTab(tab.dataset.obTab);return;}if(e.target.closest('[data-confirm-ok]')){closeAsk(true);return;}if(e.target.closest('[data-confirm-cancel]')){closeAsk(false);return;}if(e.target.closest('[data-back]')){if(window.HRMS_ADMIN&&typeof window.HRMS_ADMIN.navigate==='function'){window.HRMS_ADMIN.navigate('recruitment-onboarding',{id:null});}else{window.location.hash='#recruitment-onboarding';}return;}if(e.target.closest('[data-refresh]')){loadCase();return;}if(e.target.closest('[data-open-upload]')){openUpload();return;}if(e.target.closest('[data-close-upload]')){closeUpload();return;}if(e.target.closest('[data-check-readiness]')){loadReadiness();return;}if(e.target.closest('[data-save-placement]')){savePlacement();return;}if(e.target.closest('[data-focus-placement]')){showTab('setup');els.placementCard.scrollIntoView({behavior:'smooth',block:'center'});setTimeout(function(){els.placementBranch.focus();},350);return;}if(e.target.closest('[data-open-offers]')){openOffers();return;}if(e.target.closest('[data-open-employee]')){openEmployee();return;}if(e.target.closest('[data-convert]')){convert();return;}if(e.target.closest('[data-verify-identity]')){verifyIdentity();return;}var del=e.target.closest('[data-delete-upload]');if(del){deleteUpload(del.dataset.deleteUpload);}});
els.placementBranch.addEventListener('change',refreshPlacementDepartments);els.placementDepartment.addEventListener('change',refreshPlacementDesignations);els.uploadForm.addEventListener('submit',upload);document.addEventListener('keydown',function(e){if(e.key!=='Escape')return;if(!els.confirm.hidden){closeAsk(false);return;}if(!els.uploadModal.hidden)closeUpload();});els.confirm.hidden=true;els.uploadModal.hidden=true;els.uploadModal.setAttribute('aria-hidden','true');loadCase();icon();
})();
</script>
