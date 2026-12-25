<?php
/**
 * Recruitment Onboarding — case register.
 * Each onboarding case opens in a dedicated full-page workspace.
 * UI language shared with Exit Management V2 / Employee Relations V2
 * (HRMS_Assets/css/recruitment-onboarding-v2.css). PHP 7.4 compatible.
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
<section class="ob2-page" data-ros-list-root
    data-csrf-name="<?= esc($csrfName) ?>"
    data-csrf-hash="<?= esc($csrfHash) ?>"
    data-list-endpoint="<?= site_url('hrms/admin/recruitment/onboarding') ?>">

    <header class="ob2-card ob2-hero">
        <div class="ob2-icon"><i data-lucide="user-check"></i></div>
        <div class="ob2-grow">
            <div class="ob2-kicker">Recruitment</div>
            <h1>Onboarding</h1>
            <p>Accepted candidates moving through joining readiness and the Employee Master handoff.</p>
        </div>
        <div class="ob2-actions">
            <button class="ob2-btn" type="button" data-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
        </div>
    </header>

    <div class="ob2-kpis" data-kpis></div>

    <section class="ob2-panel" data-attention-panel hidden>
        <div class="ob2-panel-head">
            <div class="ob2-panel-title">
                <h2>Needs attention</h2>
                <p>Cases with documents to review, a pending verification or a joining date close by.</p>
            </div>
            <span class="ob2-count" data-attention-count>0</span>
        </div>
        <div class="ob2-attention-list" data-attention></div>
    </section>

    <section class="ob2-panel">
        <div class="ob2-panel-head">
            <div class="ob2-panel-title">
                <h2>Onboarding cases</h2>
                <p data-result-note>Open a case to complete placement, documents and readiness.</p>
            </div>
        </div>
        <div class="ob2-filters" data-status-chips role="group" aria-label="Filter by status"></div>
        <div class="ob2-toolbar">
            <label class="ob2-search-wrap">
                <i data-lucide="search"></i>
                <input class="ob2-input" type="search" placeholder="Search candidate, job, department..." aria-label="Search onboarding cases" data-search>
            </label>
            <select class="ob2-select" aria-label="Filter by branch" data-branch-filter><option value="">All branches</option></select>
            <select class="ob2-select" aria-label="Filter by department" data-department-filter><option value="">All departments</option></select>
            <button class="ob2-btn" type="button" data-reset-filters><i data-lucide="rotate-ccw"></i> Reset</button>
        </div>
        <div class="ob2-table-wrap">
            <table class="ob2-table">
                <thead><tr><th>Candidate</th><th>Role</th><th>Joining</th><th>Documents</th><th>Status</th><th><span class="ob2-sr">Open</span></th></tr></thead>
                <tbody data-rows><tr><td colspan="6"><?= view('Hrms/partials/route-loader', ['loader_compact' => true, 'loader_label' => 'Loading onboarding cases']); ?></td></tr></tbody>
            </table>
        </div>
    </section>
</section>

<script>
(function(){
'use strict';
var root=document.querySelector('[data-ros-list-root]');if(!root)return;
var state={rows:[],filtered:[],status:''};
var $=function(q){return root.querySelector(q);};
var els={kpis:$('[data-kpis]'),rows:$('[data-rows]'),search:$('[data-search]'),chips:$('[data-status-chips]'),branch:$('[data-branch-filter]'),dept:$('[data-department-filter]'),attPanel:$('[data-attention-panel]'),att:$('[data-attention]'),attCount:$('[data-attention-count]'),note:$('[data-result-note]')};
var STATUSES=[['','All'],['in_progress','In progress'],['verification_pending','Verification pending'],['ready_to_join','Ready'],['completed','Completed'],['cancelled','Cancelled']];
function esc(v){return String(v==null?'':v).replace(/[&<>'"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c];});}
function initials(n){var a=String(n||'').trim().split(/\s+/).filter(Boolean);return ((a[0]||'?').charAt(0)+(a[1]||'').charAt(0)).toUpperCase();}
function nice(v){return String(v||'').replace(/_/g,' ').replace(/\b\w/g,function(c){return c.toUpperCase();});}
function parse(v){if(!v)return null;var d=new Date(String(v).replace(' ','T'));return isNaN(d.getTime())?null:d;}
function date(v){var d=parse(v);return !d?(v?String(v).slice(0,10):'—'):d.toLocaleDateString(undefined,{day:'2-digit',month:'short',year:'numeric'});}
function daysTo(v){var d=parse(v);if(!d)return null;var t=new Date();t.setHours(0,0,0,0);d.setHours(0,0,0,0);return Math.round((d-t)/86400000);}
function rel(v){var n=daysTo(v);if(n===null)return 'Date not set';if(n===0)return 'Today';if(n===1)return 'Tomorrow';if(n>1)return 'In '+n+' days';return Math.abs(n)+' day'+(n===-1?'':'s')+' ago';}
function api(url){return fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(r){return r.json().catch(function(){return {success:false,message:'Unexpected server response.'};}).then(function(j){if(!r.ok||!j.success)throw new Error(j.message||'Request failed.');return j.data||{};});});}
function icon(){if(window.lucide&&lucide.createIcons)lucide.createIcons();}
function statusClass(s){s=String(s||'');return s==='completed'||s==='ready_to_join'?'success':s==='cancelled'?'danger':s==='verification_pending'?'warn':'info';}
function nameOf(r){return r.candidate_name||((r.candidate_first_name||'')+' '+(r.candidate_last_name||'')).trim()||'Candidate';}
function docs(r){var req=Number(r.required_documents||0),ver=Number(r.verified_required_documents||0),pend=Number(r.pending_required_documents||0);return {req:req,ver:ver,pend:pend};}
function joinDate(r){return r.joining_date||r.offer_joining_date||'';}
function isOpen(r){var s=String(r.onboarding_status||'');return s!=='completed'&&s!=='cancelled';}
function attentionReason(r){if(!isOpen(r))return null;var d=docs(r),n=daysTo(joinDate(r));if(String(r.onboarding_status)==='verification_pending')return {tone:'orange',icon:'shield-alert',text:'Verification is pending before the case can move ahead.'};if(d.pend>0)return {tone:'orange',icon:'file-warning',text:d.pend+' required document'+(d.pend===1?'':'s')+' need review.'};if(n!==null&&n<=7&&String(r.onboarding_status)!=='ready_to_join')return {tone:'red',icon:'calendar-clock',text:n<0?'Joining date has passed and the case is not ready.':'Joining '+rel(joinDate(r)).toLowerCase()+' and the case is not ready.'};return null;}
function kpi(ic,tone,label,value,note){return '<div class="ob2-card ob2-kpi"><span class="ob2-icon ob2-tone-'+tone+'"><i data-lucide="'+ic+'"></i></span><span class="ob2-grow"><span class="ob2-muted">'+esc(label)+'</span><strong>'+esc(value)+'</strong><small>'+esc(note)+'</small></span></div>';}
function renderKpis(){var total=0,inProgress=0,ready=0,completed=0;state.rows.forEach(function(r){var s=String(r.onboarding_status||'');if(s==='cancelled')return;total++;if(s==='completed')completed++;else if(s==='ready_to_join')ready++;else inProgress++;});els.kpis.innerHTML=kpi('users','blue','Cases',total,'Excluding cancelled')+kpi('loader','orange','In progress',inProgress,'Being completed by HR')+kpi('badge-check','green','Ready to join',ready,'All checks complete')+kpi('user-check','neutral','Completed',completed,'Employee record created');}
function renderChips(){var counts={};state.rows.forEach(function(r){var s=String(r.onboarding_status||'in_progress');counts[s]=(counts[s]||0)+1;});els.chips.innerHTML=STATUSES.map(function(s){var n=s[0]===''?state.rows.length:(counts[s[0]]||0);return '<button type="button" class="ob2-chip'+(state.status===s[0]?' active':'')+'" data-status="'+esc(s[0])+'" aria-pressed="'+(state.status===s[0]?'true':'false')+'">'+esc(s[1])+' <span>'+n+'</span></button>';}).join('');}
function fillSelect(sel,label,values){var cur=sel.value;var list=Array.from(new Set(values.filter(Boolean))).sort(function(a,b){return String(a).localeCompare(String(b));});sel.innerHTML='<option value="">'+esc(label)+'</option>'+list.map(function(v){return '<option value="'+esc(v)+'">'+esc(v)+'</option>';}).join('');if(list.indexOf(cur)>=0)sel.value=cur;}
function renderAttention(){var items=state.rows.map(function(r){return {r:r,a:attentionReason(r)};}).filter(function(x){return x.a;}).slice(0,6);els.attPanel.hidden=!items.length;els.attCount.textContent=String(items.length);els.att.innerHTML=items.map(function(x){var r=x.r,name=nameOf(r);return '<button type="button" class="ob2-attention-row" data-open-workspace="'+Number(r.id)+'"><span class="ob2-mini-icon ob2-tone-'+x.a.tone+'"><i data-lucide="'+x.a.icon+'"></i></span><span><strong>'+esc(name)+'</strong><small>'+esc(r.job_title||r.designation_name||'Role not set')+'</small></span><span><small>'+esc(x.a.text)+'</small></span><i class="ob2-attention-arrow" data-lucide="chevron-right"></i></button>';}).join('');}
function applyFilters(){var q=String(els.search.value||'').toLowerCase().trim(),b=String(els.branch.value||''),d=String(els.dept.value||'');state.filtered=state.rows.filter(function(r){if(state.status&&String(r.onboarding_status||'in_progress')!==state.status)return false;if(b&&String(r.branch_name||'')!==b)return false;if(d&&String(r.department_name||'')!==d)return false;if(!q)return true;return [r.candidate_name,r.candidate_email,r.job_title,r.department_name,r.designation_name,r.branch_name].join(' ').toLowerCase().indexOf(q)>=0;});els.note.textContent=state.filtered.length+' of '+state.rows.length+' case'+(state.rows.length===1?'':'s')+' shown. Open a case to complete placement, documents and readiness.';renderChips();renderRows();}
function docCell(r){var d=docs(r);if(d.req<=0)return '<span class="ob2-muted">No required documents</span>';var pct=Math.max(0,Math.min(100,Math.round(d.ver/d.req*100)));return '<div class="ob2-progress-cell"><div class="ob2-progress-copy"><span>'+d.ver+' of '+d.req+' verified</span>'+(d.pend>0?'<span class="ob2-status warn">'+d.pend+' to review</span>':'')+'</div><div class="ob2-bar"><span style="width:'+pct+'%"></span></div></div>';}
function renderRows(){if(!state.filtered.length){els.rows.innerHTML='<tr><td colspan="6"><div class="ob2-empty-inline"><strong>No onboarding cases</strong>No case matches this view.</div></td></tr>';return;}els.rows.innerHTML=state.filtered.map(function(r){var id=Number(r.id),name=nameOf(r),jd=joinDate(r);return '<tr data-open-workspace="'+id+'" tabindex="0" aria-label="Open onboarding workspace for '+esc(name)+'"><td><div class="ob2-person"><span class="ob2-avatar">'+esc(initials(name))+'</span><div class="ob2-person-copy"><strong>'+esc(name)+'</strong><small>'+esc(r.candidate_email||'')+'</small></div></div></td><td><div class="ob2-person-copy"><strong>'+esc(r.job_title||r.designation_name||'—')+'</strong><small>'+esc([r.department_name,r.branch_name].filter(Boolean).join(' · '))+'</small></div></td><td class="ob2-date"><strong>'+esc(date(jd))+'</strong><small>'+esc(rel(jd))+'</small></td><td>'+docCell(r)+'</td><td><span class="ob2-status '+statusClass(r.onboarding_status)+'">'+esc(nice(r.onboarding_status||'in_progress'))+'</span></td><td><span class="ob2-icon-btn" aria-hidden="true"><i data-lucide="arrow-right"></i></span></td></tr>';}).join('');icon();}
function load(){els.rows.innerHTML='<tr><td colspan="6">'+hrmsLoadingHtml('panel','Loading onboarding cases')+'</td></tr>';api(root.dataset.listEndpoint).then(function(d){state.rows=d.rows||[];renderKpis();renderAttention();fillSelect(els.branch,'All branches',state.rows.map(function(r){return r.branch_name;}));fillSelect(els.dept,'All departments',state.rows.map(function(r){return r.department_name;}));applyFilters();icon();}).catch(function(e){els.rows.innerHTML='<tr><td colspan="6"><div class="ob2-empty-inline"><strong>Unable to load cases</strong>'+esc(e.message)+'</div></td></tr>';});}
function open(id){id=Number(id||0);if(id<=0)return;if(window.HRMS_ADMIN&&typeof window.HRMS_ADMIN.navigate==='function'){window.HRMS_ADMIN.navigate('recruitment-onboarding-workspace',{id:id});}else{var u=new URL(window.location.href);u.searchParams.set('id',String(id));u.hash='recruitment-onboarding-workspace';window.location.href=u.toString();}}
root.addEventListener('click',function(e){var row=e.target.closest('[data-open-workspace]');if(row){open(row.dataset.openWorkspace);return;}var chip=e.target.closest('[data-status]');if(chip&&els.chips.contains(chip)){state.status=chip.dataset.status||'';applyFilters();return;}if(e.target.closest('[data-reset-filters]')){state.status='';els.search.value='';els.branch.value='';els.dept.value='';applyFilters();return;}if(e.target.closest('[data-refresh]'))load();});
root.addEventListener('keydown',function(e){if(e.key!=='Enter'&&e.key!==' ')return;var row=e.target.closest('tr[data-open-workspace]');if(row){e.preventDefault();open(row.dataset.openWorkspace);}});
els.search.addEventListener('input',applyFilters);els.branch.addEventListener('change',applyFilters);els.dept.addEventListener('change',applyFilters);load();icon();
})();
</script>
