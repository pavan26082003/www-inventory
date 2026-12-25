<?php
/**
 * Recruitment Onboarding — simplified Phase 5 workspace.
 * Accepted Offer -> verified pre-offer documents (read-only) -> HR uploads -> readiness -> Employee Master.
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
?>
<section class="ros-page" data-ros-root
    data-csrf-name="<?= esc($csrfName) ?>"
    data-csrf-hash="<?= esc($csrfHash) ?>"
    data-list-endpoint="<?= site_url('hrms/admin/recruitment/onboarding') ?>"
    data-preoffer-base="<?= site_url('hrms/admin/recruitment/onboarding/pre-offer') ?>"
    data-preoffer-file-base="<?= site_url('hrms/admin/recruitment/onboarding/pre-offer/document') ?>"
    data-readiness-base="<?= site_url('hrms/admin/recruitment/onboarding/readiness') ?>"
    data-ready-endpoint="<?= site_url('hrms/admin/recruitment/onboarding/ready') ?>"
    data-convert-endpoint="<?= site_url('hrms/admin/recruitment/onboarding/convert-employee') ?>"
    data-verify-endpoint="<?= site_url('hrms/admin/recruitment/onboarding/verify-efactor') ?>"
    data-uploads-base="<?= site_url('hrms/admin/recruitment/onboarding/uploads') ?>"
    data-upload-endpoint="<?= site_url('hrms/admin/recruitment/onboarding/uploads/upload') ?>"
    data-upload-file-base="<?= site_url('hrms/admin/recruitment/onboarding/uploads/file') ?>"
    data-upload-delete="<?= site_url('hrms/admin/recruitment/onboarding/uploads/delete') ?>">

    <header class="ros-head">
        <div>
            <div class="ros-eyebrow"><i data-lucide="user-check"></i> Recruitment</div>
            <h1>Onboarding</h1>
            <p>Accepted candidates, verified pre-offer records, joining documents and Employee Master handoff.</p>
        </div>
        <button class="ros-btn ros-btn-light" type="button" data-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
    </header>

    <div class="ros-kpis" data-kpis></div>

    <section class="ros-card ros-list-card">
        <div class="ros-toolbar">
            <div class="ros-search"><i data-lucide="search"></i><input type="search" placeholder="Search candidate, job, department..." data-search></div>
            <select data-status-filter>
                <option value="">All statuses</option>
                <option value="in_progress">In progress</option>
                <option value="verification_pending">Verification pending</option>
                <option value="ready_to_join">Ready</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
            </select>
        </div>
        <div class="ros-table-wrap">
            <table class="ros-table">
                <thead><tr><th>Candidate</th><th>Role</th><th>Joining</th><th>Pre-Offer</th><th>Status</th><th></th></tr></thead>
                <tbody data-rows><tr><td colspan="6" class="ros-empty">Loading onboarding cases...</td></tr></tbody>
            </table>
        </div>
    </section>

    <div class="ros-overlay" data-overlay hidden></div>
    <aside class="ros-drawer" data-drawer aria-hidden="true">
        <div class="ros-drawer-head">
            <div>
                <span class="ros-kicker">Candidate onboarding</span>
                <h2 data-detail-name>Candidate</h2>
                <p data-detail-meta></p>
            </div>
            <button type="button" class="ros-icon-btn" data-close aria-label="Close"><i data-lucide="x"></i></button>
        </div>

        <div class="ros-progress">
            <span class="done"><b>1</b> Offer Accepted</span><i data-lucide="chevron-right"></i>
            <span class="done"><b>2</b> Documents Verified</span><i data-lucide="chevron-right"></i>
            <span><b>3</b> Joining Readiness</span><i data-lucide="chevron-right"></i>
            <span><b>4</b> Employee Master</span>
        </div>

        <div class="ros-drawer-body">
            <section class="ros-section">
                <div class="ros-section-head"><div><h3><i data-lucide="shield-check"></i> Pre-Offer Documents</h3><p>Candidate documents already verified before the formal Offer. Read-only during onboarding.</p></div><span class="ros-badge" data-preoffer-status>Loading</span></div>
                <div class="ros-doc-list" data-preoffer-list><div class="ros-empty">Loading verified documents...</div></div>
            </section>

            <section class="ros-section">
                <div class="ros-section-head"><div><h3><i data-lucide="folder-up"></i> HR & Joining Documents</h3><p>Upload final joining records or manually prepared asset handover documents. HRMS does not generate letters.</p></div><button type="button" class="ros-btn ros-btn-primary" data-open-upload><i data-lucide="upload"></i> Upload Document</button></div>
                <div class="ros-doc-list" data-upload-list><div class="ros-empty">No HR documents uploaded yet.</div></div>
            </section>

            <section class="ros-section">
                <div class="ros-section-head"><div><h3><i data-lucide="badge-check"></i> Joining Readiness</h3><p>Only the accepted Offer, verified pre-offer documents, approved placement and joining date are mandatory. eFactor identity can be linked now or later.</p></div><button type="button" class="ros-btn ros-btn-light" data-check-readiness><i data-lucide="rotate-cw"></i> Check</button></div>
                <div class="ros-readiness" data-readiness><div class="ros-empty">Checking readiness...</div></div>
                <div class="ros-identity" data-identity-box>
                    <div><strong>Optional eFactor identity</strong><small>Link an existing eFactor user now, or complete this later from Employee Master.</small></div>
                    <input type="number" min="1" placeholder="Factor user ID" data-factor-user-id>
                    <button type="button" class="ros-btn ros-btn-light" data-verify-identity>Verify</button>
                </div>
            </section>
        </div>

        <div class="ros-drawer-foot">
            <div class="ros-foot-state" data-foot-state>Reviewing readiness...</div>
            <div class="ros-foot-actions">
                <button type="button" class="ros-btn ros-btn-light" data-mark-ready disabled><i data-lucide="check-circle-2"></i> Mark Ready</button>
                <button type="button" class="ros-btn ros-btn-primary" data-convert disabled><i data-lucide="user-plus"></i> Create Employee</button>
            </div>
        </div>
    </aside>

    <div class="ros-modal-backdrop" data-upload-modal hidden>
        <form class="ros-modal" data-upload-form>
            <div class="ros-modal-head"><div><span class="ros-kicker">Onboarding record</span><h3>Upload HR Document</h3></div><button class="ros-icon-btn" type="button" data-close-upload><i data-lucide="x"></i></button></div>
            <div class="ros-form-grid">
                <label><span>Document type</span><select name="category" required><option value="joining_document">Joining / HR Document</option><option value="asset_handover">Asset Handover Document</option><option value="other">Other HR Document</option></select></label>
                <label><span>Document name</span><input name="document_label" maxlength="180" required placeholder="e.g. Signed asset handover acknowledgement"></label>
                <label class="ros-span-2"><span>File</span><input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" required><small>PDF, image or Word file · maximum 10 MB</small></label>
                <label class="ros-span-2"><span>Note <em>Optional</em></span><textarea name="note" maxlength="1000" rows="3" placeholder="Reference, issue details, or HR note"></textarea></label>
            </div>
            <div class="ros-modal-actions"><button type="button" class="ros-btn ros-btn-light" data-close-upload>Cancel</button><button type="submit" class="ros-btn ros-btn-primary"><i data-lucide="upload"></i> Upload</button></div>
        </form>
    </div>

    <div class="ros-toast" data-toast hidden></div>
</section>

<style>
.ros-page{--r-bg:var(--hrms-page-bg,#f5f7fb);--r-card:var(--hrms-card-bg,#fff);--r-text:var(--hrms-text,#172033);--r-muted:var(--hrms-muted,#697386);--r-border:var(--hrms-border,#e3e8ef);--r-primary:var(--primary-color,#6757d9);--r-soft:rgba(103,87,217,.09);--r-green:#16845b;--r-green-soft:#eaf8f1;--r-amber:#a66b00;--r-amber-soft:#fff6df;--r-red:#c23b43;--r-red-soft:#fff0f1;color:var(--r-text);padding:4px 0 28px}.ros-head{display:flex;justify-content:space-between;gap:18px;align-items:flex-start;margin-bottom:18px}.ros-head h1{margin:4px 0 5px;font-size:26px;letter-spacing:-.02em}.ros-head p,.ros-section-head p,.ros-detail-meta{margin:0;color:var(--r-muted);font-size:13px}.ros-eyebrow,.ros-kicker{display:flex;align-items:center;gap:6px;color:var(--r-primary);font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.09em}.ros-eyebrow svg{width:14px}.ros-btn{border:1px solid var(--r-border);background:var(--r-card);color:var(--r-text);border-radius:7px;min-height:38px;padding:0 13px;display:inline-flex;align-items:center;justify-content:center;gap:7px;font:inherit;font-size:13px;font-weight:700;cursor:pointer}.ros-btn svg{width:16px}.ros-btn-primary{background:var(--r-primary);border-color:var(--r-primary);color:#fff}.ros-btn-light:hover{background:var(--r-bg)}.ros-btn:disabled{opacity:.45;cursor:not-allowed}.ros-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:14px}.ros-kpi,.ros-card,.ros-section{background:var(--r-card);border:1px solid var(--r-border);border-radius:8px}.ros-kpi{padding:16px}.ros-kpi span{display:block;color:var(--r-muted);font-size:12px;font-weight:700}.ros-kpi strong{display:block;margin-top:7px;font-size:24px}.ros-list-card{overflow:hidden}.ros-toolbar{display:flex;gap:10px;padding:13px;border-bottom:1px solid var(--r-border)}.ros-search{height:40px;flex:1;max-width:520px;border:1px solid var(--r-border);border-radius:7px;display:flex;align-items:center;gap:8px;padding:0 11px;background:var(--r-card)}.ros-search svg{width:16px;color:var(--r-muted)}.ros-search input,.ros-toolbar select,.ros-form-grid input,.ros-form-grid select,.ros-form-grid textarea,.ros-identity input{border:0;outline:0;background:transparent;color:var(--r-text);font:inherit;width:100%}.ros-toolbar select{width:auto;min-width:180px;border:1px solid var(--r-border);border-radius:7px;padding:0 10px}.ros-table-wrap{overflow:auto}.ros-table{width:100%;border-collapse:collapse;min-width:780px}.ros-table th{padding:11px 16px;text-align:left;background:var(--r-bg);color:var(--r-muted);font-size:11px;text-transform:uppercase;letter-spacing:.05em}.ros-table td{padding:14px 16px;border-top:1px solid var(--r-border);font-size:13px;vertical-align:middle}.ros-table tbody tr{cursor:pointer}.ros-table tbody tr:hover{background:rgba(103,87,217,.025)}.ros-person{display:flex;align-items:center;gap:10px}.ros-avatar{width:36px;height:36px;border-radius:50%;display:grid;place-items:center;background:var(--r-soft);color:var(--r-primary);font-weight:800}.ros-person strong,.ros-role strong{display:block}.ros-person small,.ros-role small{display:block;color:var(--r-muted);margin-top:2px}.ros-badge{display:inline-flex;align-items:center;border-radius:999px;padding:5px 9px;background:var(--r-soft);color:var(--r-primary);font-size:11px;font-weight:800;text-transform:capitalize}.ros-badge.success{background:var(--r-green-soft);color:var(--r-green)}.ros-badge.warn{background:var(--r-amber-soft);color:var(--r-amber)}.ros-badge.danger{background:var(--r-red-soft);color:var(--r-red)}.ros-empty{text-align:center;color:var(--r-muted);padding:24px;font-size:13px}.ros-overlay{position:fixed;inset:0;background:rgba(15,23,42,.35);backdrop-filter:blur(4px);z-index:1090}.ros-drawer{position:fixed;top:0;right:0;width:min(920px,94vw);height:100vh;background:var(--r-bg);z-index:1100;transform:translateX(102%);transition:transform .22s ease;display:flex;flex-direction:column;box-shadow:-18px 0 50px rgba(15,23,42,.14)}.ros-drawer.open{transform:none}.ros-drawer-head{padding:20px 22px 15px;background:var(--r-card);border-bottom:1px solid var(--r-border);display:flex;justify-content:space-between;align-items:flex-start}.ros-drawer-head h2{margin:4px 0 5px;font-size:23px}.ros-icon-btn{width:38px;height:38px;border:1px solid var(--r-border);border-radius:7px;background:var(--r-card);display:grid;place-items:center;cursor:pointer;color:var(--r-muted)}.ros-icon-btn svg{width:18px}.ros-progress{display:flex;align-items:center;gap:7px;padding:12px 22px;background:var(--r-card);border-bottom:1px solid var(--r-border);overflow:auto;color:var(--r-muted);font-size:11px;font-weight:700;white-space:nowrap}.ros-progress span{display:flex;align-items:center;gap:6px}.ros-progress span b{width:21px;height:21px;border-radius:50%;display:grid;place-items:center;background:var(--r-bg);border:1px solid var(--r-border);font-size:10px}.ros-progress span.done{color:var(--r-green)}.ros-progress span.done b{background:var(--r-green-soft);border-color:#bce7d2}.ros-progress svg{width:13px}.ros-drawer-body{padding:16px 18px 110px;overflow:auto;display:grid;gap:13px}.ros-section{padding:16px}.ros-section-head{display:flex;justify-content:space-between;gap:14px;align-items:flex-start;margin-bottom:13px}.ros-section-head h3{margin:0 0 4px;font-size:15px;display:flex;align-items:center;gap:8px}.ros-section-head h3 svg{width:17px;color:var(--r-primary)}.ros-doc-list{display:grid;gap:8px}.ros-doc-row{border:1px solid var(--r-border);border-radius:7px;padding:11px 12px;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:10px;align-items:center}.ros-doc-main{display:flex;gap:10px;min-width:0}.ros-doc-icon{width:34px;height:34px;border-radius:7px;background:var(--r-bg);display:grid;place-items:center;color:var(--r-primary);flex:0 0 auto}.ros-doc-icon svg{width:16px}.ros-doc-main strong{display:block;font-size:13px}.ros-doc-main small{display:block;margin-top:3px;color:var(--r-muted);font-size:11px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.ros-doc-actions{display:flex;align-items:center;gap:6px}.ros-mini-btn{border:1px solid var(--r-border);background:var(--r-card);border-radius:6px;padding:6px 8px;font-size:11px;font-weight:700;color:var(--r-text);cursor:pointer}.ros-mini-btn.danger{color:var(--r-red)}.ros-readiness{display:grid;gap:7px}.ros-rule{display:grid;grid-template-columns:22px minmax(0,1fr);gap:9px;padding:9px 10px;border:1px solid var(--r-border);border-radius:7px}.ros-rule-icon{width:21px;height:21px;border-radius:50%;display:grid;place-items:center;background:var(--r-bg)}.ros-rule.pass .ros-rule-icon{background:var(--r-green-soft);color:var(--r-green)}.ros-rule.fail .ros-rule-icon{background:var(--r-red-soft);color:var(--r-red)}.ros-rule.optional .ros-rule-icon{background:var(--r-amber-soft);color:var(--r-amber)}.ros-rule strong{font-size:12px}.ros-rule small{display:block;color:var(--r-muted);margin-top:2px;font-size:11px}.ros-identity{display:grid;grid-template-columns:minmax(0,1fr) 150px auto;gap:10px;align-items:center;border-top:1px solid var(--r-border);margin-top:13px;padding-top:13px}.ros-identity small{display:block;color:var(--r-muted);margin-top:2px}.ros-identity input{height:38px;border:1px solid var(--r-border);border-radius:7px;padding:0 10px}.ros-drawer-foot{position:absolute;left:0;right:0;bottom:0;background:var(--r-card);border-top:1px solid var(--r-border);padding:12px 18px;display:flex;justify-content:space-between;align-items:center;gap:12px}.ros-foot-state{color:var(--r-muted);font-size:12px}.ros-foot-actions{display:flex;gap:8px}.ros-modal-backdrop{position:fixed;inset:0;background:rgba(15,23,42,.58);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);z-index:1400;display:grid;place-items:center;padding:18px}.ros-modal{width:min(650px,96vw);max-height:min(92vh,720px);display:flex;flex-direction:column;background:var(--ems-surface,#ffffff);opacity:1;border:1px solid var(--r-border);border-radius:9px;box-shadow:0 28px 80px rgba(15,23,42,.28);overflow:hidden;isolation:isolate}.ros-modal-head{display:flex;justify-content:space-between;align-items:flex-start;padding:18px;border-bottom:1px solid var(--r-border)}.ros-modal-head h3{margin:4px 0 0;font-size:19px}.ros-form-grid{padding:18px;display:grid;grid-template-columns:1fr 1fr;gap:13px}.ros-form-grid label{display:grid;gap:6px;font-size:12px;font-weight:700}.ros-form-grid label span em{font-style:normal;color:var(--r-muted);font-weight:500}.ros-form-grid input,.ros-form-grid select,.ros-form-grid textarea{border:1px solid var(--r-border);border-radius:7px;padding:9px 10px}.ros-form-grid small{color:var(--r-muted);font-weight:500}.ros-span-2{grid-column:span 2}.ros-modal-actions{display:flex;justify-content:flex-end;gap:8px;padding:12px 16px;border-top:1px solid var(--r-border);background:var(--ems-surface,#ffffff);position:sticky;bottom:0;z-index:2}.ros-toast{position:fixed;right:24px;bottom:24px;z-index:1300;background:#172033;color:#fff;padding:11px 14px;border-radius:7px;box-shadow:0 12px 30px rgba(15,23,42,.2);font-size:12px}.ros-page.ros-lock-scroll~*{}body.ros-modal-open{overflow:hidden}@media(max-width:800px){.ros-kpis{grid-template-columns:1fr 1fr}.ros-head{align-items:center}.ros-drawer{width:100vw}.ros-identity{grid-template-columns:1fr}.ros-form-grid{grid-template-columns:1fr}.ros-span-2{grid-column:auto}.ros-drawer-foot{flex-direction:column;align-items:stretch}.ros-foot-actions{display:grid;grid-template-columns:1fr 1fr}.ros-toolbar{flex-wrap:wrap}.ros-search{max-width:none;flex-basis:100%}}@media(max-width:520px){.ros-kpis{grid-template-columns:1fr 1fr}.ros-kpi{padding:12px}.ros-kpi strong{font-size:20px}.ros-section-head{flex-direction:column}.ros-section-head .ros-btn{width:100%}}
</style>

<script>
(function(){
'use strict';
var root=document.querySelector('[data-ros-root]'); if(!root)return;
var state={rows:[],filtered:[],current:null,capabilities:{},readiness:null};
var $=function(q){return root.querySelector(q);};
var els={kpis:$('[data-kpis]'),rows:$('[data-rows]'),search:$('[data-search]'),status:$('[data-status-filter]'),overlay:$('[data-overlay]'),drawer:$('[data-drawer]'),name:$('[data-detail-name]'),meta:$('[data-detail-meta]'),preStatus:$('[data-preoffer-status]'),preList:$('[data-preoffer-list]'),uploadList:$('[data-upload-list]'),readiness:$('[data-readiness]'),foot:$('[data-foot-state]'),markReady:$('[data-mark-ready]'),convert:$('[data-convert]'),factor:$('[data-factor-user-id]'),uploadModal:$('[data-upload-modal]'),uploadForm:$('[data-upload-form]'),toast:$('[data-toast]')};
var ep={list:root.dataset.listEndpoint,pre:root.dataset.preofferBase,preFile:root.dataset.preofferFileBase,ready:root.dataset.readyEndpoint,readiness:root.dataset.readinessBase,convert:root.dataset.convertEndpoint,verify:root.dataset.verifyEndpoint,uploads:root.dataset.uploadsBase,upload:root.dataset.uploadEndpoint,uploadFile:root.dataset.uploadFileBase,uploadDelete:root.dataset.uploadDelete};
function esc(v){return String(v==null?'':v).replace(/[&<>'"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c];});}
function initials(n){var a=String(n||'').trim().split(/\s+/).filter(Boolean);return ((a[0]||'?').charAt(0)+(a[1]||'').charAt(0)).toUpperCase();}
function nice(v){return String(v||'').replace(/_/g,' ').replace(/\b\w/g,function(c){return c.toUpperCase();});}
function date(v){if(!v)return '—';var d=new Date(String(v).replace(' ','T'));return isNaN(d.getTime())?String(v).slice(0,10):d.toLocaleDateString(undefined,{day:'2-digit',month:'short',year:'numeric'});}
function bytes(n){n=Number(n||0);if(n<1024)return n+' B';if(n<1048576)return (n/1024).toFixed(1)+' KB';return (n/1048576).toFixed(1)+' MB';}
function csrfHeaders(){var h={'X-Requested-With':'XMLHttpRequest'};var n=root.dataset.csrfName,hv=root.dataset.csrfHash;if(n&&hv)h[n]=hv;return h;}
function updateCsrf(r){var h=r.headers.get('X-CSRF-TOKEN')||r.headers.get('X-CSRF-HASH');if(h)root.dataset.csrfHash=h;}
function api(url,opts){opts=opts||{};opts.headers=Object.assign({},csrfHeaders(),opts.headers||{});return fetch(url,opts).then(function(r){updateCsrf(r);return r.json().catch(function(){return {success:false,message:'Unexpected server response.'};}).then(function(j){if(!r.ok||!j.success)throw new Error(j.message||'Request failed.');return j.data||{};});});}
function post(url,payload){return api(url,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload||{})});}
function toast(msg){els.toast.textContent=msg;els.toast.hidden=false;clearTimeout(toast.t);toast.t=setTimeout(function(){els.toast.hidden=true;},2600);}
function icon(){if(window.lucide&&lucide.createIcons)lucide.createIcons();}
function renderKpis(){var rows=state.rows,total=rows.length,inProgress=0,ready=0,completed=0;rows.forEach(function(r){var s=String(r.onboarding_status||'');if(s==='completed')completed++;else if(s==='ready_to_join')ready++;else if(s!=='cancelled')inProgress++;});els.kpis.innerHTML=[['Accepted / Active',total],['In Progress',inProgress],['Ready',ready],['Completed',completed]].map(function(k){return '<div class="ros-kpi"><span>'+esc(k[0])+'</span><strong>'+k[1]+'</strong></div>';}).join('');}
function statusClass(s){s=String(s||'');return s==='completed'||s==='ready_to_join'?'success':s==='cancelled'?'danger':s==='verification_pending'?'warn':'';}
function applyFilters(){var q=String(els.search.value||'').toLowerCase().trim(),st=String(els.status.value||'');state.filtered=state.rows.filter(function(r){if(st&&String(r.onboarding_status)!==st)return false;if(!q)return true;return [r.candidate_name,r.candidate_email,r.job_title,r.department_name,r.designation_name,r.branch_name].join(' ').toLowerCase().indexOf(q)>=0;});renderRows();}
function renderRows(){if(!state.filtered.length){els.rows.innerHTML='<tr><td colspan="6" class="ros-empty">No onboarding cases match this view.</td></tr>';return;}els.rows.innerHTML=state.filtered.map(function(r){var name=r.candidate_name||((r.candidate_first_name||'')+' '+(r.candidate_last_name||'')).trim()||'Candidate';var pre=(Number(r.pending_required_documents||0)===0&&Number(r.verified_required_documents||0)>0)?'Verified':'Pre-offer';return '<tr data-open="'+Number(r.id)+'"><td><div class="ros-person"><span class="ros-avatar">'+esc(initials(name))+'</span><div><strong>'+esc(name)+'</strong><small>'+esc(r.candidate_email||'')+'</small></div></div></td><td><div class="ros-role"><strong>'+esc(r.job_title||r.designation_name||'—')+'</strong><small>'+esc([r.department_name,r.branch_name].filter(Boolean).join(' · '))+'</small></div></td><td>'+esc(date(r.joining_date||r.offer_joining_date))+'</td><td><span class="ros-badge success">'+esc(pre)+'</span></td><td><span class="ros-badge '+statusClass(r.onboarding_status)+'">'+esc(nice(r.onboarding_status||'in_progress'))+'</span></td><td>›</td></tr>';}).join('');}
function load(){els.rows.innerHTML='<tr><td colspan="6" class="ros-empty">Loading onboarding cases...</td></tr>';api(ep.list).then(function(d){state.rows=d.rows||[];state.capabilities=d.capabilities||{};renderKpis();applyFilters();icon();}).catch(function(e){els.rows.innerHTML='<tr><td colspan="6" class="ros-empty">'+esc(e.message)+'</td></tr>';});}
function openCase(id){state.current=state.rows.find(function(r){return Number(r.id)===Number(id);});if(!state.current)return;var r=state.current,name=r.candidate_name||'Candidate';els.name.textContent=name;els.meta.textContent=[r.job_title||r.designation_name,r.department_name,r.branch_name,'Joining '+date(r.joining_date||r.offer_joining_date)].filter(Boolean).join(' · ');els.overlay.hidden=false;els.drawer.classList.add('open');els.drawer.setAttribute('aria-hidden','false');document.body.classList.add('ros-modal-open');loadPreOffer();loadUploads();loadReadiness();icon();}
function closeCase(){els.overlay.hidden=true;els.drawer.classList.remove('open');els.drawer.setAttribute('aria-hidden','true');document.body.classList.remove('ros-modal-open');state.current=null;}
function loadPreOffer(){if(!state.current)return;els.preList.innerHTML='<div class="ros-empty">Loading verified documents...</div>';api(ep.pre+'/'+Number(state.current.id)).then(function(d){var summary=d.summary||{},rows=d.documents||[];els.preStatus.textContent=summary.verified?'Verified':'Needs Review';els.preStatus.className='ros-badge '+(summary.verified?'success':'warn');if(!rows.length){els.preList.innerHTML='<div class="ros-empty">No pre-offer document record found.</div>';return;}els.preList.innerHTML=rows.map(function(x){var st=String(x.status||'missing'),canFile=Number(x.candidate_size_bytes||0)>0;return '<div class="ros-doc-row"><div class="ros-doc-main"><span class="ros-doc-icon"><i data-lucide="file-check-2"></i></span><div><strong>'+esc(x.document_label||'Document')+'</strong><small>'+esc(nice(st))+(x.review_note?' · '+esc(x.review_note):'')+'</small></div></div><div class="ros-doc-actions"><span class="ros-badge '+(st==='verified'||st==='not_applicable'?'success':'warn')+'">'+esc(nice(st))+'</span>'+(canFile?'<a class="ros-mini-btn" target="_blank" href="'+esc(ep.preFile+'/'+Number(x.id)+'/file')+'">View</a>':'')+'</div></div>';}).join('');icon();}).catch(function(e){els.preStatus.textContent='Unavailable';els.preStatus.className='ros-badge danger';els.preList.innerHTML='<div class="ros-empty">'+esc(e.message)+'</div>';});}
function loadUploads(){if(!state.current)return;api(ep.uploads+'/'+Number(state.current.id)).then(function(d){var rows=d.rows||[];if(!rows.length){els.uploadList.innerHTML='<div class="ros-empty">No HR documents uploaded yet.</div>';return;}els.uploadList.innerHTML=rows.map(function(x){return '<div class="ros-doc-row"><div class="ros-doc-main"><span class="ros-doc-icon"><i data-lucide="file-text"></i></span><div><strong>'+esc(x.document_label)+'</strong><small>'+esc(nice(x.category))+' · '+esc(x.original_name)+' · '+esc(bytes(x.size_bytes))+(x.uploaded_by_name?' · '+esc(x.uploaded_by_name):'')+'</small></div></div><div class="ros-doc-actions"><a class="ros-mini-btn" target="_blank" href="'+esc(ep.uploadFile+'/'+Number(x.id)+'/preview')+'">View</a><a class="ros-mini-btn" href="'+esc(ep.uploadFile+'/'+Number(x.id)+'/download')+'">Download</a>'+(state.capabilities.can_manage?'<button type="button" class="ros-mini-btn danger" data-delete-upload="'+Number(x.id)+'">Delete</button>':'')+'</div></div>';}).join('');icon();}).catch(function(e){els.uploadList.innerHTML='<div class="ros-empty">'+esc(e.message)+'</div>';});}
function loadReadiness(){if(!state.current)return;els.readiness.innerHTML='<div class="ros-empty">Checking readiness...</div>';api(ep.readiness+'/'+Number(state.current.id)).then(function(d){state.readiness=d;var rules=d.rules||[];els.readiness.innerHTML=rules.map(function(r){var st=String(r.state||'fail'),ico=st==='pass'?'check':'optional'===st?'info':'x';return '<div class="ros-rule '+esc(st)+'"><span class="ros-rule-icon"><i data-lucide="'+ico+'"></i></span><div><strong>'+esc(r.label||r.key)+'</strong><small>'+esc(st==='pass'?'Ready':(r.blocker||r.recommended_action||nice(st)))+'</small></div></div>';}).join('')||'<div class="ros-empty">No readiness rules returned.</div>';var approved=!!d.readiness_approved,ready=!!d.ready,conversion=!!d.conversion_ready;els.markReady.disabled=!ready||approved||!state.capabilities.can_approve_readiness;els.convert.disabled=!conversion||!state.capabilities.can_convert;els.foot.textContent=conversion?'Ready to create Employee Master record.':approved?'Readiness approved; resolve any remaining blocker.':ready?'All mandatory gates passed. Mark this candidate ready.':'Resolve the failed readiness items.';if(state.current.main_user_id)els.factor.value=state.current.main_user_id;icon();}).catch(function(e){els.readiness.innerHTML='<div class="ros-empty">'+esc(e.message)+'</div>';els.foot.textContent='Unable to evaluate readiness.';});}
function openUpload(){if(!state.current)return;els.uploadForm.reset();els.uploadModal.hidden=false;document.body.classList.add('ros-modal-open');}
function closeUpload(){els.uploadModal.hidden=true;if(!els.drawer.classList.contains('open'))document.body.classList.remove('ros-modal-open');}
function upload(ev){ev.preventDefault();if(!state.current)return;var f=new FormData(els.uploadForm);f.append('onboarding_id',Number(state.current.id));var n=root.dataset.csrfName,h=root.dataset.csrfHash;if(n&&h)f.append(n,h);var btn=els.uploadForm.querySelector('[type="submit"]');btn.disabled=true;fetch(ep.upload,{method:'POST',headers:{'X-Requested-With':'XMLHttpRequest'},body:f}).then(function(r){updateCsrf(r);return r.json().then(function(j){if(!r.ok||!j.success)throw new Error(j.message||'Upload failed.');return j.data||{};});}).then(function(){toast('Onboarding document uploaded.');closeUpload();loadUploads();}).catch(function(e){toast(e.message);}).finally(function(){btn.disabled=false;});}
function deleteUpload(id){if(!confirm('Delete this onboarding document record and file?'))return;post(ep.uploadDelete,{upload_id:Number(id)}).then(function(){toast('Document deleted.');loadUploads();}).catch(function(e){toast(e.message);});}
function markReady(){if(!state.current)return;post(ep.ready,{onboarding_id:Number(state.current.id)}).then(function(){toast('Candidate marked ready.');loadReadiness();load();}).catch(function(e){toast(e.message);});}
function convert(){if(!state.current||!confirm('Create the Employee Master record for this candidate?'))return;els.convert.disabled=true;post(ep.convert,{onboarding_id:Number(state.current.id)}).then(function(d){toast('Employee created successfully'+(d.employee_id?' #'+d.employee_id:'')+'.');load();loadReadiness();}).catch(function(e){toast(e.message);loadReadiness();});}
function verifyIdentity(){if(!state.current)return;var id=Number(els.factor.value||0);if(id<=0){toast('Enter a valid Factor user ID.');return;}post(ep.verify,{onboarding_id:Number(state.current.id),factor_user_id:id}).then(function(){toast('eFactor identity verified.');loadReadiness();}).catch(function(e){toast(e.message);});}
root.addEventListener('click',function(e){var r=e.target.closest('[data-open]');if(r){openCase(r.dataset.open);return;}if(e.target.closest('[data-close]')||e.target===els.overlay){closeCase();return;}if(e.target.closest('[data-refresh]')){load();return;}if(e.target.closest('[data-open-upload]')){openUpload();return;}if(e.target.closest('[data-close-upload]')){closeUpload();return;}if(e.target.closest('[data-check-readiness]')){loadReadiness();return;}if(e.target.closest('[data-mark-ready]')){markReady();return;}if(e.target.closest('[data-convert]')){convert();return;}if(e.target.closest('[data-verify-identity]')){verifyIdentity();return;}var del=e.target.closest('[data-delete-upload]');if(del){deleteUpload(del.dataset.deleteUpload);return;}});
els.search.addEventListener('input',applyFilters);els.status.addEventListener('change',applyFilters);els.uploadForm.addEventListener('submit',upload);document.addEventListener('keydown',function(e){if(e.key==='Escape'){if(!els.uploadModal.hidden)closeUpload();else if(els.drawer.classList.contains('open'))closeCase();}});load();icon();
})();
</script>
