<?php if (!function_exists('tm_e')) { function tm_e($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); } } ?>
<section class="talent-page talent-sync-page" data-kind="sync" data-endpoint="<?= site_url('hrms/admin/talent/employee-sync') ?>">

<style>
.talent-page{
  --tm-bg:var(--ems-surface);
  --tm-soft:var(--ems-surface-soft);
  --tm-control:var(--ems-control-bg);
  --tm-hover:var(--ems-control-hover-bg);
  --tm-text:var(--ems-text);
  --tm-deep:var(--ems-text-deep);
  --tm-muted:var(--ems-muted);
  --tm-border:var(--ems-border-card);
  --tm-border-soft:var(--ems-border-soft);
  --tm-primary:var(--ems-primary);
  --tm-primary-soft:var(--ems-primary-soft);
  --tm-shadow:var(--ems-shadow-card);
  --tm-focus:var(--ems-shadow-focus);
  --tm-radius:14px;
  --tm-radius-lg:16px;
  display:grid;
  gap:14px;
  color:var(--tm-text);
}
.talent-page *{box-sizing:border-box}
.tm-page-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.tm-page-title{display:flex;align-items:center;gap:10px;min-width:0}
.tm-page-title .tm-title-icon{width:38px;height:38px;display:grid;place-items:center;border-radius:12px;background:var(--tm-primary-soft);color:var(--tm-primary);flex:0 0 auto}
.tm-page-title .tm-title-icon svg{width:18px;height:18px}
.tm-page-title h1{margin:0;color:var(--tm-deep);font-size:clamp(22px,2.4vw,30px);line-height:1.08;font-weight:600;letter-spacing:-.035em}
.tm-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.tm-btn{min-height:38px;border:1px solid var(--ems-border-control);border-radius:12px;background:var(--tm-bg);color:var(--tm-deep);display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:0 13px;font-size:12.5px;font-weight:600;cursor:pointer;text-decoration:none;transition:background .18s ease,border-color .18s ease,transform .18s ease}
.tm-btn:hover{background:var(--tm-hover);border-color:var(--ems-border-control-hover);transform:translateY(-1px)}
.tm-btn.primary{border-color:transparent;background:var(--ems-primary-gradient);color:#fff}
.tm-btn svg,.tm-subnav svg,.tm-chip svg{width:15px;height:15px}
.tm-subnav{display:flex;align-items:center;gap:5px;padding:5px;border:1px solid var(--tm-border);border-radius:var(--tm-radius-lg);background:var(--tm-soft);overflow:auto;scrollbar-width:none}
.tm-subnav::-webkit-scrollbar{display:none}
.tm-subnav a{height:34px;display:inline-flex;align-items:center;gap:6px;padding:0 11px;border-radius:11px;color:var(--tm-muted);font-size:12px;font-weight:600;white-space:nowrap;text-decoration:none;flex:0 0 auto}
.tm-subnav a.active{background:var(--tm-bg);color:var(--tm-primary);box-shadow:var(--tm-shadow)}
.tm-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px}
.tm-grid.tight{grid-template-columns:repeat(auto-fit,minmax(180px,1fr))}
.tm-panel{background:var(--tm-bg);border:1px solid var(--tm-border);border-radius:var(--tm-radius-lg);box-shadow:var(--tm-shadow);padding:15px;min-width:0;overflow:hidden}
.tm-panel-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px}
.tm-panel-head h2,.tm-panel h2,.tm-card h3,.tm-lane-head h3{margin:0;color:var(--tm-deep);font-size:15px;font-weight:600;letter-spacing:-.02em}
.tm-count{min-width:26px;height:24px;padding:0 8px;border-radius:999px;display:inline-flex;align-items:center;justify-content:center;background:var(--tm-primary-soft);color:var(--tm-primary);font-size:11px;font-weight:600}
.tm-card{background:var(--tm-bg);border:1px solid var(--tm-border);border-radius:var(--tm-radius);box-shadow:var(--tm-shadow);padding:14px;min-width:0}
.tm-card.soft{background:var(--tm-soft)}
.tm-card-line{display:flex;align-items:flex-start;justify-content:space-between;gap:10px}
.tm-main strong{display:block;color:var(--tm-deep);font-size:13.5px;font-weight:600;line-height:1.25;word-break:break-word}
.tm-main small{display:block;margin-top:4px;color:var(--tm-muted);font-size:12px;font-weight:500;line-height:1.35;word-break:break-word}
.tm-meta{display:flex;flex-wrap:wrap;gap:7px;margin-top:11px}
.tm-chip{min-height:24px;padding:4px 8px;border-radius:999px;background:color-mix(in srgb,var(--c,var(--tm-primary)) 11%,var(--tm-bg));color:var(--c,var(--tm-primary));display:inline-flex;align-items:center;gap:5px;font-size:11px;font-weight:600;text-transform:capitalize;line-height:1}
.tm-chip.green{--c:var(--ems-green)}.tm-chip.orange{--c:var(--ems-orange)}.tm-chip.red{--c:var(--ems-red)}.tm-chip.blue{--c:var(--ems-blue)}.tm-chip.purple{--c:var(--ems-purple)}.tm-chip.muted{--c:var(--tm-muted)}
.tm-stat strong{display:block;color:var(--tm-deep);font-size:24px;font-weight:600;letter-spacing:-.035em;line-height:1}
.tm-stat span{display:block;margin-top:8px;color:var(--tm-muted);font-size:12px;font-weight:500;line-height:1.35}
.tm-workflow{display:grid;grid-template-columns:repeat(6,minmax(110px,1fr));gap:8px}
.tm-step{position:relative;padding:13px;border:1px solid var(--tm-border);border-radius:var(--tm-radius);background:var(--tm-bg);min-height:82px}
.tm-step span{display:inline-grid;place-items:center;width:24px;height:24px;border-radius:9px;background:var(--tm-primary-soft);color:var(--tm-primary);font-size:11px;font-weight:600}
.tm-step strong{display:block;margin-top:9px;color:var(--tm-deep);font-size:12.5px;font-weight:600}
.tm-step small{display:block;margin-top:3px;color:var(--tm-muted);font-size:11.5px;font-weight:500}
.tm-lanes{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:12px;align-items:start}
.tm-lane{background:var(--tm-soft);border:1px solid var(--tm-border);border-radius:var(--tm-radius-lg);padding:12px;min-width:0}
.tm-lane-head{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:10px}
.tm-lane-list{display:grid;gap:9px}
.tm-card-actions{display:flex;gap:7px;flex-wrap:wrap;margin-top:12px}
.tm-mini-btn{height:30px;border:1px solid var(--ems-border-control);border-radius:10px;background:var(--tm-control);color:var(--tm-deep);display:inline-flex;align-items:center;justify-content:center;padding:0 10px;font-size:11.5px;font-weight:600;text-decoration:none}
.tm-mini-btn:hover{background:var(--tm-hover)}
.tm-progress{height:8px;border-radius:999px;overflow:hidden;background:var(--tm-soft);border:1px solid var(--tm-border-soft);margin-top:11px}
.tm-progress span{height:100%;display:block;border-radius:999px;background:var(--tm-primary);width:0%}
.tm-split{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(280px,.85fr);gap:12px;align-items:start}
.tm-form{display:grid;gap:10px}
.tm-form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px}
.tm-field{display:grid;gap:5px;color:var(--tm-muted);font-size:11.5px;font-weight:600}
.tm-input,.tm-select{width:100%;min-height:39px;border:1px solid var(--ems-border-control);border-radius:12px;background:var(--tm-control);color:var(--tm-deep);padding:0 11px;font-size:12.5px;font-weight:500;outline:none}
.tm-input:focus,.tm-select:focus{border-color:var(--ems-border-focus);box-shadow:var(--tm-focus);background:var(--tm-bg)}
.tm-check-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:8px}
.tm-check{min-height:38px;border:1px solid var(--tm-border);border-radius:12px;background:var(--tm-bg);display:flex;align-items:center;gap:8px;padding:8px 10px;color:var(--tm-deep);font-size:12px;font-weight:500}
.tm-check input{accent-color:var(--tm-primary)}
.tm-code{display:block;width:100%;overflow:auto;white-space:nowrap;margin-top:10px;padding:10px 12px;border-radius:12px;border:1px solid var(--tm-border);background:var(--tm-soft);color:var(--tm-deep);font-size:12px;font-weight:500}
.tm-empty{padding:18px;border:1px dashed var(--tm-border);border-radius:var(--tm-radius);color:var(--tm-muted);background:var(--tm-soft);font-size:13px;font-weight:500;text-align:center}
.tm-state{display:grid;place-items:center;min-height:120px}
@media(max-width:1180px){.tm-workflow{grid-template-columns:repeat(3,1fr)}.tm-split{grid-template-columns:1fr}}
@media(max-width:760px){.tm-page-head{align-items:flex-start;flex-direction:column}.tm-actions,.tm-btn{width:100%}.tm-grid,.tm-grid.tight,.tm-lanes{grid-template-columns:1fr}.tm-workflow{grid-template-columns:1fr}.tm-panel,.tm-card{padding:13px}.tm-subnav a{height:33px;padding:0 10px}.tm-page-title h1{font-size:22px}}
</style>


<nav class="tm-subnav" aria-label="Talent Management navigation">
  <a data-route="talent-overview" href="#talent-overview"><i data-lucide="layout-dashboard"></i><span>Overview</span></a>
  <a data-route="talent-hiring-requests" href="#talent-hiring-requests"><i data-lucide="send"></i><span>Hiring</span></a>
  <a data-route="talent-job-openings" href="#talent-job-openings"><i data-lucide="briefcase-business"></i><span>Jobs</span></a>
  <a data-route="talent-candidates" href="#talent-candidates"><i data-lucide="users"></i><span>Candidates</span></a>
  <a data-route="talent-interviews" href="#talent-interviews"><i data-lucide="calendar-days"></i><span>Interviews</span></a>
  <a data-route="talent-offers" href="#talent-offers"><i data-lucide="file-check-2"></i><span>Offers</span></a>
  <a data-route="talent-onboarding" href="#talent-onboarding"><i data-lucide="user-plus"></i><span>Onboarding</span></a>
  <a data-route="talent-employee-sync" href="#talent-employee-sync"><i data-lucide="badge-check"></i><span>Employee Setup</span></a>
  <a data-route="talent-public-forms" href="#talent-public-forms"><i data-lucide="link"></i><span>Forms</span></a>
  <a data-route="talent-exit-management" href="#talent-exit-management"><i data-lucide="log-out"></i><span>Exit</span></a>
</nav>
<header class="tm-page-head">
  <div class="tm-page-title">
    <span class="tm-title-icon"><i data-lucide="badge-check"></i></span>
    <h1>Employee Setup</h1>
  </div>
  <div class="tm-actions">
    <button type="button" class="tm-btn" onclick="window.location.reload()"><i data-lucide="refresh-cw"></i> Refresh</button>
  </div>
</header>
<main data-content></main>

<script>
(function(){
  "use strict";
  var root = document.currentScript.closest('.talent-page');
  if (!root) return;

  var kind = root.getAttribute('data-kind') || 'overview';
  var endpoint = root.getAttribute('data-endpoint') || '';
  var createEndpoint = root.getAttribute('data-create-link-endpoint') || '';
  var lookupsEndpoint = root.getAttribute('data-lookups-endpoint') || '';

  function esc(v){return String(v == null ? '' : v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c];});}
  function label(v){return esc(String(v || 'not set').replace(/_/g,' '));}
  function n(v){var x=parseInt(v,10);return isNaN(x)?0:x;}
  function pct(done,total){done=n(done);total=n(total);if(total<=0)return 0;return Math.max(0,Math.min(100,Math.round((done/total)*100)));}
  function chip(v, forced){var s=String(v||'pending').toLowerCase(); var cls=forced||'blue'; if(/approved|open|active|accepted|completed|synced|hired|eligible|selected|success|ready/.test(s)) cls='green'; if(/pending|draft|submitted|review|progress|notice|scheduled|sent|hold|paused/.test(s)) cls='orange'; if(/reject|failed|cancel|expired|exited|not_eligible|withdrawn|no_show|inactive/.test(s)) cls='red'; if(/former|rehire|duplicate|review_required/.test(s)) cls='purple'; if(/unknown|none|null/.test(s)) cls='muted'; return '<span class="tm-chip '+cls+'">'+label(s)+'</span>';}
  function main(title, sub){return '<div class="tm-main"><strong>'+esc(title||'—')+'</strong>'+(sub?'<small>'+esc(sub)+'</small>':'')+'</div>';}
  function empty(text){return '<div class="tm-empty">'+esc(text||'No records found.')+'</div>';}
  function setLoading(){var el=root.querySelector('[data-content]'); if(el) el.innerHTML='<div class="tm-state">'+empty('Loading...')+'</div>';}
  function setError(msg){var el=root.querySelector('[data-content]'); if(el) el.innerHTML='<div class="tm-state">'+empty(msg||'Unable to load data.')+'</div>';}
  function iconRefresh(){ if(window.lucide && window.lucide.createIcons) window.lucide.createIcons(); }
  function getJson(url, opt){return fetch(url,Object.assign({credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}}, opt||{})).then(function(r){return r.json().then(function(j){ if(!r.ok || !j.success) throw new Error((j && j.message) || 'Request failed'); return j.data || {}; });});}
  function groupBy(rows, key, fallback){var out={};(rows||[]).forEach(function(r){var k=String(r[key]||fallback||'other'); if(!out[k]) out[k]=[]; out[k].push(r);}); return out;}
  function renderCards(container, rows, renderer, emptyText){container.innerHTML = (rows && rows.length) ? rows.map(renderer).join('') : empty(emptyText);}

  function renderOverview(data){
    var cards = data.cards || {};
    var pipeline = data.pipeline || {};
    var recent = data.recent_items || data.recent_activity || [];
    var html = '';
    html += '<div class="tm-grid tight">';
    [['Hiring Pending',cards.hiring_pending],['Open Jobs',cards.open_jobs],['Candidates',cards.active_candidates],['Onboarding',cards.onboarding_pending],['Employee Setup',cards.employee_sync_pending],['Exit Process',cards.exit_in_process],['Rehire Flagged',cards.rehire_candidates]].forEach(function(i){html+='<article class="tm-card tm-stat"><strong>'+esc(i[1]||0)+'</strong><span>'+esc(i[0])+'</span></article>';});
    html += '</div>';
    html += '<section class="tm-panel"><div class="tm-panel-head"><h2>Workflow</h2></div><div class="tm-workflow">';
    [['1','Demand','Hiring need'],['2','Hiring','Job cards'],['3','Candidates','Pipeline'],['4','Onboarding','Joining tasks'],['5','Employee Setup','Main user sync'],['6','Exit','Clearance']].forEach(function(s){html+='<article class="tm-step"><span>'+s[0]+'</span><strong>'+s[1]+'</strong><small>'+s[2]+'</small></article>';});
    html += '</div></section>';
    html += '<div class="tm-split"><section class="tm-panel"><div class="tm-panel-head"><h2>Candidate Pipeline</h2></div><div class="tm-grid tight">';
    ['new','screening','shortlisted','interview','selected','offered','onboarding','hired'].forEach(function(k){html+='<article class="tm-card soft tm-stat"><strong>'+esc(pipeline[k]||0)+'</strong><span>'+label(k)+'</span></article>';});
    html += '</div></section><section class="tm-panel"><div class="tm-panel-head"><h2>Recent Activity</h2><span class="tm-count">'+esc(recent.length||0)+'</span></div><div class="tm-lane-list">';
    html += recent.length ? recent.slice(0,8).map(function(r){return '<article class="tm-card"><div class="tm-card-line">'+main(r.title, r.item_type || r.action_key)+' '+chip(r.status||'active')+'</div><div class="tm-meta"><span class="tm-chip muted">'+esc(r.created_at||'—')+'</span></div></article>';}).join('') : empty('No activity yet.');
    html += '</div></section></div>';
    root.querySelector('[data-content]').innerHTML = html;
  }

  function renderHiring(rows){
    var groups = groupBy(rows,'status','submitted');
    var lanes = [['submitted','Pending'],['under_review','Under Review'],['approved','Approved'],['converted_to_job','Converted'],['rejected','Rejected']];
    var html = '<div class="tm-lanes">';
    lanes.forEach(function(l){var arr=groups[l[0]]||[]; html+='<section class="tm-lane"><div class="tm-lane-head"><h3>'+l[1]+'</h3><span class="tm-count">'+arr.length+'</span></div><div class="tm-lane-list">'; html+=arr.length?arr.map(function(r){return '<article class="tm-card">'+main(r.request_title, r.department_name || r.designation_name || '')+'<div class="tm-meta">'+chip(r.status)+'<span class="tm-chip muted">'+esc(r.vacancies||0)+' vacancies</span><span class="tm-chip muted">'+label(r.hiring_type)+'</span></div><div class="tm-card-actions"><a class="tm-mini-btn" href="#talent-job-openings">Job card</a></div></article>';}).join(''):empty('No requests.'); html+='</div></section>';});
    html += '</div>'; root.querySelector('[data-content]').innerHTML=html;
  }

  function renderJobs(rows){
    var html = '<div class="tm-grid">';
    html += rows.length ? rows.map(function(r){var remaining=Math.max(0,n(r.openings)-n(r.hired_count)); return '<article class="tm-card"><div class="tm-card-line">'+main(r.job_title, r.department_name || r.designation_name || r.job_code)+' '+chip(r.status)+'</div><div class="tm-grid tight" style="margin-top:12px"><div class="tm-card soft tm-stat"><strong>'+esc(r.openings||0)+'</strong><span>Openings</span></div><div class="tm-card soft tm-stat"><strong>'+esc(r.hired_count||0)+'</strong><span>Hired</span></div><div class="tm-card soft tm-stat"><strong>'+esc(remaining)+'</strong><span>Remaining</span></div></div><div class="tm-meta"><span class="tm-chip muted">'+esc(r.applications_count||0)+' applications</span>'+chip(r.is_public==1?'public enabled':'internal','blue')+'</div><div class="tm-card-actions"><a class="tm-mini-btn" href="#talent-candidates">Candidates</a><a class="tm-mini-btn" href="#talent-public-forms">Public form</a></div></article>';}).join('') : empty('No job openings found.');
    html += '</div>'; root.querySelector('[data-content]').innerHTML=html;
  }

  function renderCandidates(rows){
    var groups = groupBy(rows,'candidate_status','new');
    var lanes = [['new','New'],['screening','Screening'],['shortlisted','Shortlisted'],['interview','Interview'],['selected','Selected'],['offered','Offered'],['onboarding','Onboarding'],['hired','Hired'],['rejected','Rejected']];
    var html='<div class="tm-lanes">';
    lanes.forEach(function(l){var arr=groups[l[0]]||[]; html+='<section class="tm-lane"><div class="tm-lane-head"><h3>'+l[1]+'</h3><span class="tm-count">'+arr.length+'</span></div><div class="tm-lane-list">'; html+=arr.length?arr.map(function(r){return '<article class="tm-card">'+main(r.display_name, r.job_title || r.email || r.mobile)+'<div class="tm-meta">'+chip(r.candidate_status)+'<span class="tm-chip muted">'+label(r.source||'manual')+'</span>'+(n(r.is_former_employee)===1?'<span class="tm-chip purple"><i data-lucide="history"></i> Former employee</span>':'')+'</div>'+(n(r.is_former_employee)===1?'<div class="tm-meta">'+chip(r.rehire_eligibility||'review_required')+'</div>':'')+'<div class="tm-card-actions"><a class="tm-mini-btn" href="#talent-interviews">Interview</a><a class="tm-mini-btn" href="#talent-offers">Offer</a></div></article>';}).join(''):empty('No candidates.'); html+='</div></section>';});
    html+='</div>'; root.querySelector('[data-content]').innerHTML=html;
  }

  function renderInterviews(rows){
    var groups = groupBy(rows,'status','scheduled');
    var lanes = [['scheduled','Scheduled'],['completed','Completed'],['rescheduled','Rescheduled'],['cancelled','Cancelled'],['no_show','No Show']];
    var html='<div class="tm-lanes">';
    lanes.forEach(function(l){var arr=groups[l[0]]||[]; html+='<section class="tm-lane"><div class="tm-lane-head"><h3>'+l[1]+'</h3><span class="tm-count">'+arr.length+'</span></div><div class="tm-lane-list">'; html+=arr.length?arr.map(function(r){return '<article class="tm-card">'+main(r.candidate_name, r.job_title || r.candidate_email)+'<div class="tm-meta">'+chip(r.status)+'<span class="tm-chip muted">'+esc(r.round_name||'Round')+'</span><span class="tm-chip muted">'+esc(r.interview_at||'—')+'</span></div><div class="tm-meta"><span class="tm-chip muted">'+esc(r.interviewer_name||'Interviewer not assigned')+'</span>'+chip(r.result||'pending')+'</div></article>';}).join(''):empty('No interviews.'); html+='</div></section>';});
    html+='</div>'; root.querySelector('[data-content]').innerHTML=html;
  }

  function renderOffers(rows){
    var groups = groupBy(rows,'offer_status','draft');
    var lanes = [['draft','Draft'],['sent','Sent'],['accepted','Accepted'],['rejected','Rejected'],['expired','Expired'],['cancelled','Cancelled']];
    var html='<div class="tm-lanes">';
    lanes.forEach(function(l){var arr=groups[l[0]]||[]; html+='<section class="tm-lane"><div class="tm-lane-head"><h3>'+l[1]+'</h3><span class="tm-count">'+arr.length+'</span></div><div class="tm-lane-list">'; html+=arr.length?arr.map(function(r){return '<article class="tm-card">'+main(r.candidate_name, r.job_title || r.candidate_email)+'<div class="tm-meta">'+chip(r.offer_status)+'<span class="tm-chip muted">Joining '+esc(r.joining_date||'—')+'</span><span class="tm-chip muted">'+label(r.initial_employment_stage||'probation')+'</span></div><div class="tm-card-actions"><a class="tm-mini-btn" href="#talent-onboarding">Onboarding</a></div></article>';}).join(''):empty('No offers.'); html+='</div></section>';});
    html+='</div>'; root.querySelector('[data-content]').innerHTML=html;
  }

  function renderOnboarding(rows){
    var html='<div class="tm-grid">';
    html += rows.length ? rows.map(function(r){var p=pct(r.completed_tasks,r.total_tasks); return '<article class="tm-card"><div class="tm-card-line">'+main(r.candidate_name || r.employee_name, label(r.onboarding_type))+' '+chip(r.onboarding_status)+'</div><div class="tm-meta"><span class="tm-chip muted">Joining '+esc(r.joining_date||'—')+'</span><span class="tm-chip muted">'+esc(n(r.completed_tasks))+' / '+esc(n(r.total_tasks))+' tasks</span></div><div class="tm-progress"><span style="width:'+p+'%"></span></div><div class="tm-card-actions"><a class="tm-mini-btn" href="#talent-employee-sync">Employee setup</a></div></article>';}).join('') : empty('No onboarding records found.');
    html+='</div>'; root.querySelector('[data-content]').innerHTML=html;
  }

  function renderSync(rows){
    var groups = groupBy(rows,'main_user_sync_status','pending');
    var lanes = [['failed','Failed'],['duplicate','Duplicate'],['pending','Pending'],['synced','Synced']];
    var html='<div class="tm-lanes">';
    lanes.forEach(function(l){var arr=groups[l[0]]||[]; html+='<section class="tm-lane"><div class="tm-lane-head"><h3>'+l[1]+'</h3><span class="tm-count">'+arr.length+'</span></div><div class="tm-lane-list">'; html+=arr.length?arr.map(function(r){return '<article class="tm-card">'+main(r.display_name, r.employee_code || r.work_email)+'<div class="tm-meta">'+chip(r.main_user_sync_status)+'<span class="tm-chip muted">Main ID '+esc(r.external_user_id||'not linked')+'</span></div><div class="tm-meta"><span class="tm-chip muted">'+esc(r.department_name||'No department')+'</span></div><div class="tm-card-actions"><a class="tm-mini-btn" href="#talent-public-forms">Send form</a></div></article>';}).join(''):empty('No employees.'); html+='</div></section>';});
    html+='</div>'; root.querySelector('[data-content]').innerHTML=html;
  }

  function renderForms(rows){
    var list = '<section class="tm-panel"><div class="tm-panel-head"><h2>Active Form Links</h2><span class="tm-count">'+rows.length+'</span></div><div class="tm-grid">';
    list += rows.length ? rows.map(function(r){return '<article class="tm-card">'+main(r.form_title || r.form_type, r.job_title || label(r.reference_type || 'general'))+'<div class="tm-meta">'+chip(r.status)+'<span class="tm-chip muted">'+esc(r.submissions_count||0)+' submissions</span><span class="tm-chip muted">Expires '+esc(r.expires_at||'No expiry')+'</span></div><code class="tm-code">'+esc(r.token||'')+'</code></article>';}).join('') : empty('No public form links found.');
    list += '</div></section>';
    var builder = '<section class="tm-panel"><div class="tm-panel-head"><h2>Generate Form Link</h2></div><form class="tm-form" data-form-builder action="'+esc(createEndpoint)+'"><div class="tm-form-grid"><label class="tm-field">Form Type<select class="tm-select" name="form_type"><option value="candidate_application">Candidate Application</option><option value="employee_profile_sync">Employee Verification</option></select></label><label class="tm-field">Job Opening<select class="tm-select" name="reference_id" data-job-select><option value="">Loading jobs...</option></select></label><label class="tm-field">Form Title<input class="tm-input" name="form_title" value="Candidate Application Form"></label></div><div class="tm-check-grid" data-field-list></div><button class="tm-btn primary" type="submit"><i data-lucide="link"></i> Generate Link</button><code class="tm-code" data-generated-link hidden></code></form></section>';
    root.querySelector('[data-content]').innerHTML='<div class="tm-split">'+builder+list+'</div>';
    initBuilder();
  }

  function renderExit(rows){
    var groups = groupBy(rows,'status','submitted');
    var lanes = [['submitted','Requests'],['notice_period','Notice'],['clearance_pending','Clearance'],['final_settlement_pending','Settlement'],['ready_to_exit','Ready'],['completed','Exited']];
    var html='<div class="tm-lanes">';
    lanes.forEach(function(l){var arr=groups[l[0]]||[]; html+='<section class="tm-lane"><div class="tm-lane-head"><h3>'+l[1]+'</h3><span class="tm-count">'+arr.length+'</span></div><div class="tm-lane-list">'; html+=arr.length?arr.map(function(r){var p=pct(r.completed_items,r.total_items); return '<article class="tm-card">'+main(r.employee_name, r.employee_code || r.department_name)+'<div class="tm-meta">'+chip(r.status)+'<span class="tm-chip muted">'+label(r.exit_type)+'</span><span class="tm-chip muted">Last day '+esc(r.approved_last_working_date||r.requested_last_working_date||'—')+'</span></div><div class="tm-progress"><span style="width:'+p+'%"></span></div><div class="tm-meta">'+chip(r.rehire_eligibility||'review_required')+'</div></article>';}).join(''):empty('No exit records.'); html+='</div></section>';});
    html+='</div>'; root.querySelector('[data-content]').innerHTML=html;
  }

  function initBuilder(){
    var form=root.querySelector('[data-form-builder]'); if(!form) return;
    var defaults=[
      ['full_name','Full Name','text',true],['email','Email','email',true],['mobile','Mobile','text',true],['resume','Resume','file',true],['total_experience_years','Total Experience','number',false],['current_company','Current Company','text',false],['expected_ctc','Expected CTC','number',false],['notice_period_days','Notice Period Days','number',false],['portfolio_url','Portfolio URL','url',false],['certifications','Certifications','textarea',false]
    ];
    var fieldList=form.querySelector('[data-field-list]');
    fieldList.innerHTML=defaults.map(function(f){return '<label class="tm-check"><input type="checkbox" data-field-check value="'+esc(f[0])+'" data-label="'+esc(f[1])+'" data-type="'+esc(f[2])+'" '+(f[3]?'data-required checked':'')+'> '+esc(f[1])+'</label>';}).join('');
    getJson(lookupsEndpoint).then(function(data){var jobs=data.open_jobs||[]; var select=form.querySelector('[data-job-select]'); select.innerHTML='<option value="">Select job opening</option>'+jobs.map(function(j){return '<option value="'+esc(j.id)+'">'+esc(j.job_title)+' ('+esc(j.hired_count||0)+'/'+esc(j.openings||0)+')</option>';}).join('');}).catch(function(){var select=form.querySelector('[data-job-select]'); if(select) select.innerHTML='<option value="">Unable to load jobs</option>';});
    form.addEventListener('submit',function(ev){ev.preventDefault(); var fd=new FormData(form); var fields=[]; form.querySelectorAll('[data-field-check]:checked').forEach(function(cb){fields.push({key:cb.value,label:cb.getAttribute('data-label')||cb.value,type:cb.getAttribute('data-type')||'text',required:cb.hasAttribute('data-required')});}); var payload={form_type:fd.get('form_type')||'candidate_application',reference_type:'job',reference_id:fd.get('reference_id')||'',form_title:fd.get('form_title')||'',form_schema:{fields:fields}}; var out=form.querySelector('[data-generated-link]'); if(out){out.hidden=false;out.textContent='Generating...';}
      fetch(form.action,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest','Accept':'application/json'},body:JSON.stringify(payload)}).then(function(r){return r.json();}).then(function(j){ if(out) out.textContent=j.success?(j.data.public_url||'Link generated'):(j.message||'Failed'); load();}).catch(function(){ if(out) out.textContent='Unable to generate link.'; });
    });
  }

  function render(data){var rows=data.rows||[]; if(kind==='overview') return renderOverview(data); if(kind==='hiring') return renderHiring(rows); if(kind==='jobs') return renderJobs(rows); if(kind==='candidates') return renderCandidates(rows); if(kind==='interviews') return renderInterviews(rows); if(kind==='offers') return renderOffers(rows); if(kind==='onboarding') return renderOnboarding(rows); if(kind==='sync') return renderSync(rows); if(kind==='forms') return renderForms(rows); if(kind==='exit') return renderExit(rows);}
  function load(){ if(!endpoint) return; setLoading(); getJson(endpoint).then(function(data){render(data);iconRefresh();}).catch(function(e){setError(e.message || 'Unable to load data.');}); }

  var route = (window.location.hash || '').replace(/^#/,'');
  root.querySelectorAll('.tm-subnav a').forEach(function(a){a.classList.toggle('active', a.getAttribute('data-route')===route);});
  load();
})();
</script>

</section>
