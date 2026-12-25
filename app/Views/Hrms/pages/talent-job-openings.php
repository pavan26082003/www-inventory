<?php if (!function_exists('tmj_e')) { function tmj_e($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); } } ?>
<section class="tmj-page" data-page="talent-job-openings"
         data-endpoint="<?= site_url('hrms/admin/talent/jobs') ?>"
         data-lookups="<?= site_url('hrms/admin/talent/lookups') ?>"
         data-create="<?= site_url('hrms/admin/talent/jobs/create') ?>"
         data-update="<?= site_url('hrms/admin/talent/jobs/update') ?>"
         data-status="<?= site_url('hrms/admin/talent/jobs/status') ?>">
<style>
.tmj-page{--j-surface:var(--ems-surface);--j-soft:var(--ems-surface-soft);--j-control:var(--ems-control-bg);--j-hover:var(--ems-control-hover-bg);--j-text:var(--ems-text);--j-deep:var(--ems-text-deep);--j-muted:var(--ems-muted);--j-border:var(--ems-border-card);--j-line:var(--ems-border);--j-primary:var(--ems-primary);--j-primary-soft:var(--ems-primary-soft);--j-gradient:var(--ems-primary-gradient);--j-shadow:var(--ems-shadow-card);--j-shadow-hover:var(--ems-shadow-card-hover);display:grid;gap:18px;color:var(--j-text)}
.tmj-page *{box-sizing:border-box}.tmj-nav{display:flex;gap:6px;padding:6px;border:1px solid var(--j-border);border-radius:14px;background:var(--j-soft);overflow:auto;scrollbar-width:none}.tmj-nav::-webkit-scrollbar{display:none}.tmj-nav a{min-height:34px;display:inline-flex;align-items:center;gap:7px;padding:0 12px;border-radius:10px;color:var(--j-muted);font-size:12px;font-weight:700;white-space:nowrap}.tmj-nav a.active{background:var(--j-surface);color:var(--j-primary);box-shadow:var(--j-shadow)}.tmj-nav svg{width:15px;height:15px}
.tmj-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;flex-wrap:wrap}.tmj-title{display:flex;align-items:center;gap:13px;min-width:0}.tmj-title-icon{width:46px;height:46px;flex:0 0 46px;border-radius:13px;display:grid;place-items:center;background:color-mix(in srgb,var(--j-primary) 12%,var(--j-surface));border:1px solid color-mix(in srgb,var(--j-primary) 18%,var(--j-border));color:var(--j-primary);box-shadow:var(--j-shadow)}.tmj-title-icon svg{width:21px;height:21px;stroke-width:2.1}.tmj-title h1{margin:0;color:var(--j-deep);font-size:clamp(24px,3vw,32px);font-weight:650;letter-spacing:-.035em;line-height:1}.tmj-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.tmj-btn{min-height:38px;border:1px solid var(--ems-border-control);border-radius:11px;background:var(--j-surface);color:var(--j-deep);display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:0 13px;font-size:12.5px;font-weight:750;cursor:pointer;text-decoration:none;transition:.18s ease}.tmj-btn svg{width:15px;height:15px}.tmj-btn:hover{background:var(--j-hover);transform:translateY(-1px);box-shadow:var(--j-shadow-hover)}.tmj-btn.primary{border-color:transparent;background:var(--j-gradient);color:#fff}.tmj-btn.danger{color:var(--ems-red)}.tmj-btn.ghost{background:transparent}.tmj-btn[disabled]{opacity:.55;cursor:not-allowed;transform:none}
.tmj-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px}.tmj-stat{--stat-c:var(--j-primary);position:relative;min-height:84px;border:1px solid color-mix(in srgb,var(--stat-c) 18%,var(--j-border));border-radius:14px;background:color-mix(in srgb,var(--stat-c) 6%,var(--j-surface));box-shadow:var(--j-shadow);padding:15px 16px;cursor:pointer;text-align:left;display:grid;grid-template-columns:52px minmax(0,1fr);align-items:center;gap:14px;transition:.18s ease}.tmj-stat:hover,.tmj-stat.active{border-color:color-mix(in srgb,var(--stat-c) 34%,var(--j-border));background:color-mix(in srgb,var(--stat-c) 9%,var(--j-surface));transform:translateY(-1px);box-shadow:var(--j-shadow-hover)}.tmj-stat.active{box-shadow:0 0 0 3px color-mix(in srgb,var(--stat-c) 13%,transparent),var(--j-shadow)}.tmj-stat:focus-visible{outline:0;box-shadow:var(--ems-shadow-focus),var(--j-shadow)}.tmj-stat-chip{width:46px;height:46px;border-radius:12px;display:grid;place-items:center;background:color-mix(in srgb,var(--stat-c) 14%,var(--j-surface));color:var(--stat-c);border:1px solid color-mix(in srgb,var(--stat-c) 20%,var(--j-border));font-size:15px;font-weight:700;line-height:1}.tmj-stat-copy{min-width:0;display:grid;gap:3px}.tmj-stat-title{color:var(--j-deep);font-size:13.5px;font-weight:700;letter-spacing:-.01em}.tmj-stat-sub{color:var(--j-muted);font-size:11.5px;font-weight:600;line-height:1.35}.tmj-stat.total{--stat-c:var(--ems-primary)}.tmj-stat.open{--stat-c:var(--ems-green)}.tmj-stat.draft{--stat-c:var(--ems-orange)}.tmj-stat.paused{--stat-c:var(--ems-purple)}.tmj-stat.closed{--stat-c:var(--ems-red)}.tmj-stat.remaining{--stat-c:var(--ems-blue)}
.tmj-filter{display:flex;align-items:center;gap:10px;padding:12px;border:1px solid var(--j-border);border-radius:14px;background:var(--j-surface);box-shadow:var(--j-shadow);flex-wrap:wrap}.tmj-search{flex:1;min-width:220px;display:flex;align-items:center;gap:9px;height:40px;border:1px solid var(--ems-border-control);border-radius:11px;background:var(--j-control);padding:0 12px;color:var(--j-muted)}.tmj-search svg{width:16px;height:16px}.tmj-input,.tmj-select,.tmj-textarea{width:100%;border:1px solid var(--ems-border-control);border-radius:11px;background:var(--j-control);color:var(--j-deep);font-size:13px;font-weight:650}.tmj-input,.tmj-select{height:40px;padding:0 12px}.tmj-textarea{min-height:96px;padding:11px 12px;resize:vertical}.tmj-input:focus,.tmj-select:focus,.tmj-textarea:focus{outline:0;border-color:var(--ems-border-focus);box-shadow:var(--ems-shadow-focus);background:var(--j-surface)}
.tmj-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:12px}.tmj-card{position:relative;border:1px solid var(--j-border);border-radius:14px;background:var(--j-surface);box-shadow:var(--j-shadow);padding:15px;display:grid;gap:13px;min-width:0;transition:.18s ease}.tmj-card:hover{transform:translateY(-1px);box-shadow:var(--j-shadow-hover);border-color:color-mix(in srgb,var(--j-primary) 24%,var(--j-border))}.tmj-card-top{display:flex;align-items:flex-start;justify-content:space-between;gap:12px}.tmj-card h3{margin:0;color:var(--j-deep);font-size:15px;font-weight:650;letter-spacing:-.02em}.tmj-card small{display:block;margin-top:4px;color:var(--j-muted);font-size:11.5px;font-weight:650}.tmj-pill{display:inline-flex;align-items:center;height:25px;padding:0 9px;border-radius:999px;background:color-mix(in srgb,var(--c,var(--j-primary)) 12%,var(--j-surface));color:var(--c,var(--j-primary));font-size:10.5px;font-weight:850;text-transform:capitalize;white-space:nowrap}.tmj-pill.green{--c:var(--ems-green)}.tmj-pill.orange{--c:var(--ems-orange)}.tmj-pill.red{--c:var(--ems-red)}.tmj-pill.blue{--c:var(--ems-blue)}.tmj-pill.purple{--c:var(--ems-purple)}
.tmj-meta{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.tmj-meta div{border:1px solid var(--j-line);border-radius:11px;background:var(--j-soft);padding:9px}.tmj-meta span{display:block;color:var(--j-muted);font-size:10.5px;font-weight:800;text-transform:uppercase;letter-spacing:.04em}.tmj-meta strong{display:block;margin-top:3px;color:var(--j-deep);font-size:13px;font-weight:650}.tmj-progress{display:grid;gap:7px}.tmj-progress-head{display:flex;justify-content:space-between;gap:10px;color:var(--j-muted);font-size:11.5px;font-weight:750}.tmj-bar{height:8px;border-radius:999px;background:var(--j-soft);overflow:hidden;border:1px solid var(--j-line)}.tmj-bar span{display:block;height:100%;width:0;background:var(--j-gradient);border-radius:999px}.tmj-card-actions{display:flex;gap:7px;flex-wrap:wrap}.tmj-empty{border:1px dashed var(--j-border);border-radius:14px;background:var(--j-surface);padding:28px;text-align:center;color:var(--j-muted);font-size:13px;font-weight:750}.tmj-alert{padding:11px 12px;border:1px solid var(--j-border);border-radius:12px;background:var(--j-soft);color:var(--j-muted);font-size:12px;font-weight:700}
.tmj-drawer-backdrop{position:fixed;inset:0;z-index:1600;background:rgba(0,0,0,.28);display:none}.tmj-drawer-backdrop.open{display:block}.tmj-drawer{position:fixed;top:0;right:0;width:min(620px,100%);height:100vh;background:var(--j-surface);border-left:1px solid var(--j-border);box-shadow:-20px 0 60px rgba(0,0,0,.18);padding:20px;display:grid;grid-template-rows:auto 1fr auto;gap:14px;transform:translateX(104%);transition:.22s ease;z-index:1601}.tmj-drawer.open{transform:translateX(0)}.tmj-drawer-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px}.tmj-drawer-head h2{margin:0;color:var(--j-deep);font-size:20px;font-weight:650;letter-spacing:-.03em}.tmj-drawer-body{overflow:auto;display:grid;gap:14px;padding-right:3px}.tmj-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:11px}.tmj-field{display:grid;gap:7px}.tmj-field.full{grid-column:1/-1}.tmj-field label{color:var(--j-deep);font-size:12px;font-weight:750}.tmj-drawer-foot{display:flex;align-items:center;justify-content:flex-end;gap:8px;flex-wrap:wrap;border-top:1px solid var(--j-line);padding-top:12px}.tmj-toast{position:fixed;right:22px;bottom:22px;z-index:1900;max-width:360px;padding:12px 14px;border-radius:12px;background:var(--j-deep);color:var(--j-surface);box-shadow:var(--j-shadow-hover);font-size:13px;font-weight:750;display:none}.tmj-toast.show{display:block}
@media(max-width:720px){.tmj-page{gap:14px}.tmj-head{flex-direction:column}.tmj-actions,.tmj-btn{width:100%}.tmj-stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.tmj-grid{grid-template-columns:1fr}.tmj-form-grid,.tmj-meta{grid-template-columns:1fr}.tmj-drawer{padding:16px}.tmj-drawer-foot .tmj-btn{width:100%}}@media(max-width:430px){.tmj-stats{grid-template-columns:1fr}.tmj-filter{padding:10px}.tmj-search{min-width:100%}}
</style>

<nav class="tmj-nav" aria-label="Talent Management navigation">
  <a href="#talent-overview"><i data-lucide="layout-dashboard"></i> Overview</a>
  <a href="#talent-hiring-requests"><i data-lucide="send"></i> Hiring</a>
  <a class="active" href="#talent-job-openings"><i data-lucide="briefcase-business"></i> Jobs</a>
  <a href="#talent-candidates"><i data-lucide="users"></i> Candidates</a>
  <a href="#talent-interviews"><i data-lucide="calendar-days"></i> Interviews</a>
  <a href="#talent-offers"><i data-lucide="file-check-2"></i> Offers</a>
  <a href="#talent-onboarding"><i data-lucide="user-plus"></i> Onboarding</a>
  <a href="#talent-public-forms"><i data-lucide="link"></i> Public Forms</a>
  <a href="#talent-exit-management"><i data-lucide="log-out"></i> Exit</a>
</nav>

<div class="tmj-head">
  <div class="tmj-title">
    <span class="tmj-title-icon"><i data-lucide="briefcase-business"></i></span>
    <div>
      <h1>Jobs</h1>
    </div>
  </div>
  <div class="tmj-actions">
    <button class="tmj-btn primary" type="button" data-add-job><i data-lucide="plus"></i> Add Job</button>
    <button class="tmj-btn" type="button" data-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
  </div>
</div>

<div class="tmj-stats" data-stats></div>

<div class="tmj-filter">
  <label class="tmj-search"><i data-lucide="search"></i><input class="tmj-input" type="search" data-search placeholder="Search job title, code or department"></label>
  <select class="tmj-select" data-status-filter style="max-width:190px"><option value="">All status</option><option value="draft">Draft</option><option value="open">Open</option><option value="paused">Paused</option><option value="closed">Closed</option><option value="cancelled">Cancelled</option></select>
  <a class="tmj-btn" href="#talent-public-forms"><i data-lucide="link"></i> Manage Public Forms</a>
</div>

<div class="tmj-grid" data-grid><div class="tmj-empty">Loading jobs...</div></div>

<div class="tmj-drawer-backdrop" data-drawer-backdrop></div>
<aside class="tmj-drawer" data-drawer aria-hidden="true">
  <div class="tmj-drawer-head">
    <h2 data-drawer-title>Add Job</h2>
    <button class="tmj-btn ghost" type="button" data-close-drawer><i data-lucide="x"></i></button>
  </div>
  <div class="tmj-drawer-body">
    <div class="tmj-alert" data-drawer-note>Jobs are internal HR hiring cards. Public form generation is managed from Public Forms.</div>
    <form data-job-form>
      <input type="hidden" name="id" data-job-id>
      <div class="tmj-form-grid">
        <div class="tmj-field"><label>Job Title *</label><input class="tmj-input" name="job_title" required></div>
        <div class="tmj-field"><label>Job Code</label><input class="tmj-input" name="job_code"></div>
        <div class="tmj-field"><label>Branch</label><select class="tmj-select" name="branch_id" data-branch-select><option value="">Select branch</option></select></div>
        <div class="tmj-field"><label>Department</label><select class="tmj-select" name="department_id" data-department-select><option value="">Select department</option></select></div>
        <div class="tmj-field"><label>Designation</label><select class="tmj-select" name="designation_id" data-designation-select><option value="">Select designation</option></select></div>
        <div class="tmj-field"><label>Openings *</label><input class="tmj-input" type="number" min="1" name="openings" value="1" required></div>
        <div class="tmj-field"><label>Employment Type</label><select class="tmj-select" name="employment_type"><option value="full_time">Full Time</option><option value="part_time">Part Time</option><option value="contract">Contract</option><option value="intern">Intern</option><option value="consultant">Consultant</option></select></div>
        <div class="tmj-field"><label>Status</label><select class="tmj-select" name="status"><option value="draft">Draft</option><option value="open">Open</option><option value="paused">Paused</option><option value="closed">Closed</option><option value="cancelled">Cancelled</option></select></div>
        <div class="tmj-field"><label>Min Experience</label><input class="tmj-input" type="number" step="0.1" min="0" name="min_experience_years"></div>
        <div class="tmj-field"><label>Max Experience</label><input class="tmj-input" type="number" step="0.1" min="0" name="max_experience_years"></div>
        <div class="tmj-field"><label>Min Salary</label><input class="tmj-input" type="number" step="0.01" min="0" name="min_salary"></div>
        <div class="tmj-field"><label>Max Salary</label><input class="tmj-input" type="number" step="0.01" min="0" name="max_salary"></div>
        <div class="tmj-field full"><label>Job Description</label><textarea class="tmj-textarea" name="job_description"></textarea></div>
        <div class="tmj-field full"><label>Requirements</label><textarea class="tmj-textarea" name="requirements"></textarea></div>
      </div>
    </form>
  </div>
  <div class="tmj-drawer-foot">
    <button class="tmj-btn" type="button" data-close-drawer>Cancel</button>
    <button class="tmj-btn primary" type="button" data-save-job><i data-lucide="save"></i> Save Job</button>
  </div>
</aside>
<div class="tmj-toast" data-toast></div>

<script>
(function(){
  "use strict";
  var root=document.currentScript.closest('.tmj-page'); if(!root) return;
  var endpoints={list:root.dataset.endpoint,lookups:root.dataset.lookups,create:root.dataset.create,update:root.dataset.update,status:root.dataset.status};
  var state={rows:[],lookups:{},status:'',search:''};
  var grid=root.querySelector('[data-grid]'), stats=root.querySelector('[data-stats]'), drawer=root.querySelector('[data-drawer]'), backdrop=root.querySelector('[data-drawer-backdrop]'), form=root.querySelector('[data-job-form]');
  function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c];});}
  function label(v){return String(v||'not set').replace(/_/g,' ').replace(/\b\w/g,function(c){return c.toUpperCase();});}
  function clsStatus(v){v=String(v||'draft'); if(/open|active|completed|approved/.test(v))return'green'; if(/draft|paused|pending/.test(v))return'orange'; if(/closed|cancelled|rejected/.test(v))return'red'; return'blue';}
  function chip(v){return '<span class="tmj-pill '+clsStatus(v)+'">'+esc(label(v))+'</span>';}
  function money(v){return v?('₹'+Number(v).toLocaleString('en-IN')):'—';}
  function toast(msg){var el=root.querySelector('[data-toast]'); if(!el)return; el.textContent=msg; el.classList.add('show'); setTimeout(function(){el.classList.remove('show');},2600);}
  function request(url, opts){opts=opts||{}; opts.credentials='same-origin'; opts.headers=Object.assign({'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},opts.headers||{}); return fetch(url,opts).then(function(r){return r.json().then(function(j){if(!r.ok||!j.success)throw new Error((j&&j.message)||'Request failed'); return j.data||{};});});}
  function loadLookups(){return request(endpoints.lookups).then(function(data){state.lookups=data||{}; fillSelect('branch',state.lookups.branches||[]); fillSelect('department',state.lookups.departments||[]); fillSelect('designation',state.lookups.designations||[]);}).catch(function(){});}
  function fillSelect(type, rows){var sel=root.querySelector('[data-'+type+'-select]'); if(!sel)return; var first=sel.querySelector('option')?sel.querySelector('option').outerHTML:'<option value="">Select</option>'; sel.innerHTML=first+rows.map(function(r){return '<option value="'+esc(r.id)+'">'+esc(r.name)+'</option>';}).join('');}
  function load(){grid.innerHTML='<div class="tmj-empty">Loading jobs...</div>'; var url=endpoints.list+'?limit=120'; request(url).then(function(data){state.rows=data.rows||[]; render();}).catch(function(e){grid.innerHTML='<div class="tmj-empty">'+esc(e.message||'Unable to load job openings')+'</div>';});}
  function filtered(){return state.rows.filter(function(r){var ok=true; if(state.status)ok=String(r.status)===state.status; if(ok&&state.search){var q=state.search.toLowerCase(); ok=[r.job_title,r.job_code,r.department_name,r.designation_name].join(' ').toLowerCase().indexOf(q)>-1;} return ok;});}
  function renderStats(){var counts={all:state.rows.length,draft:0,open:0,paused:0,closed:0,remaining:0}; state.rows.forEach(function(r){if(counts[r.status]!=null)counts[r.status]++; counts.remaining+=Number(r.remaining_count||Math.max(0,(r.openings||0)-(r.hired_count||0)));}); var items=[['','total','All Jobs','All internal job cards',counts.all],['open','open','Open','Actively hiring',counts.open],['draft','draft','Drafts','Not published yet',counts.draft],['paused','paused','Paused','Hiring temporarily held',counts.paused],['closed','closed','Closed','Completed or stopped',counts.closed],['remaining','remaining','Remaining','Vacancies still open',counts.remaining]]; stats.innerHTML=items.map(function(i){var active=state.status===i[0]?' active':''; return '<button class="tmj-stat '+esc(i[1])+active+'" type="button" data-stat="'+esc(i[0])+'"><span class="tmj-stat-chip">'+esc(i[4])+'</span><span class="tmj-stat-copy"><span class="tmj-stat-title">'+esc(i[2])+'</span><span class="tmj-stat-sub">'+esc(i[3])+'</span></span></button>';}).join('');}
  function render(){renderStats(); var rows=filtered(); if(!rows.length){grid.innerHTML='<div class="tmj-empty">No jobs match the selected filters.</div>'; if(window.lucide)window.lucide.createIcons(); return;} grid.innerHTML=rows.map(card).join(''); if(window.lucide)window.lucide.createIcons();}
  function card(r){var open=Number(r.openings||0), hired=Number(r.hired_count||0), pct=open>0?Math.min(100,Math.round((hired/open)*100)):0; return '<article class="tmj-card" data-card="'+esc(r.id)+'"><div class="tmj-card-top"><div><h3>'+esc(r.job_title||'Untitled job')+'</h3><small>'+esc([r.department_name,r.designation_name].filter(Boolean).join(' · ')||'Department not set')+'</small></div>'+chip(r.status)+'</div><div class="tmj-meta"><div><span>Openings</span><strong>'+esc(open)+'</strong></div><div><span>Remaining</span><strong>'+esc(r.remaining_count||Math.max(0,open-hired))+'</strong></div><div><span>Applications</span><strong>'+esc(r.applications_count||0)+'</strong></div><div><span>Active Forms</span><strong>'+esc(r.active_form_count||0)+'</strong></div></div><div class="tmj-progress"><div class="tmj-progress-head"><span>Hiring progress</span><strong>'+esc(hired)+' / '+esc(open)+'</strong></div><div class="tmj-bar"><span style="width:'+pct+'%"></span></div></div><div class="tmj-card-actions"><button class="tmj-btn" type="button" data-edit="'+esc(r.id)+'"><i data-lucide="pencil"></i> Edit</button><a class="tmj-btn" href="#talent-candidates"><i data-lucide="users"></i> Candidates</a><a class="tmj-btn" href="#talent-public-forms"><i data-lucide="link"></i> Forms</a>'+statusButtons(r)+'</div></article>';}
  function statusButtons(r){var s=String(r.status||''); if(s==='open')return '<button class="tmj-btn" type="button" data-set-status="paused" data-id="'+esc(r.id)+'">Pause</button><button class="tmj-btn danger" type="button" data-set-status="closed" data-id="'+esc(r.id)+'">Close</button>'; if(s==='paused')return '<button class="tmj-btn" type="button" data-set-status="open" data-id="'+esc(r.id)+'">Resume</button><button class="tmj-btn danger" type="button" data-set-status="closed" data-id="'+esc(r.id)+'">Close</button>'; if(s==='draft')return '<button class="tmj-btn" type="button" data-set-status="open" data-id="'+esc(r.id)+'">Open</button>'; if(s==='closed'||s==='cancelled')return '<button class="tmj-btn" type="button" data-set-status="open" data-id="'+esc(r.id)+'">Reopen</button>'; return '';}
  function openDrawer(row){form.reset(); root.querySelector('[data-job-id]').value=row&&row.id?row.id:''; root.querySelector('[data-drawer-title]').textContent=row&&row.id?'Edit Job':'Add Job'; setVal('job_title',row.job_title); setVal('job_code',row.job_code); setVal('branch_id',row.branch_id); setVal('department_id',row.department_id); setVal('designation_id',row.designation_id); setVal('openings',row.openings||1); setVal('hired_count',row.hired_count||0); setVal('employment_type',row.employment_type||'full_time'); setVal('status',row.status||'open'); setVal('min_experience_years',row.min_experience_years); setVal('max_experience_years',row.max_experience_years); setVal('min_salary',row.min_salary); setVal('max_salary',row.max_salary); setVal('job_description',row.job_description); setVal('requirements',row.requirements); drawer.classList.add('open'); backdrop.classList.add('open'); drawer.setAttribute('aria-hidden','false');}
  function closeDrawer(){if(document.activeElement&&drawer.contains(document.activeElement)){document.activeElement.blur();} drawer.classList.remove('open'); backdrop.classList.remove('open'); drawer.setAttribute('aria-hidden','true');}
  function setVal(name,val){var el=form.elements[name]; if(el)el.value=val==null?'':val;}
  function fieldValue(name){var el=form.querySelector('[name="'+name+'"]'); return el ? el.value : '';}
  function formPayload(){return {
    id: fieldValue('id'),
    job_title: fieldValue('job_title'),
    job_code: fieldValue('job_code'),
    branch_id: fieldValue('branch_id'),
    department_id: fieldValue('department_id'),
    designation_id: fieldValue('designation_id'),
    openings: fieldValue('openings'),
    hired_count: fieldValue('hired_count'),
    employment_type: fieldValue('employment_type'),
    status: fieldValue('status'),
    min_experience_years: fieldValue('min_experience_years'),
    max_experience_years: fieldValue('max_experience_years'),
    min_salary: fieldValue('min_salary'),
    max_salary: fieldValue('max_salary'),
    job_description: fieldValue('job_description'),
    requirements: fieldValue('requirements')
  };}
  root.addEventListener('click',function(e){var t=e.target.closest('[data-add-job],[data-refresh],[data-stat],[data-edit],[data-set-status],[data-save-job],[data-close-drawer]'); if(!t)return; if(t.hasAttribute('data-add-job'))openDrawer({}); else if(t.hasAttribute('data-refresh'))load(); else if(t.hasAttribute('data-close-drawer'))closeDrawer(); else if(t.hasAttribute('data-stat')){var v=t.getAttribute('data-stat'); if(v!=='remaining'){state.status=v; root.querySelector('[data-status-filter]').value=v; render();}} else if(t.hasAttribute('data-edit')){var id=Number(t.getAttribute('data-edit')); openDrawer(state.rows.find(function(r){return Number(r.id)===id;})||{});} else if(t.hasAttribute('data-set-status')){changeStatus(t.getAttribute('data-id'),t.getAttribute('data-set-status'));} else if(t.hasAttribute('data-save-job'))saveJob();});
  root.querySelector('[data-search]').addEventListener('input',function(){state.search=this.value||''; render();}); root.querySelector('[data-status-filter]').addEventListener('change',function(){state.status=this.value||''; render();}); backdrop.addEventListener('click',closeDrawer);
  function saveJob(){var payload=formPayload(), id=Number(payload.id||0), url=id?endpoints.update:endpoints.create; if(id){payload.id=id;payload.job_id=id;} request(url,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)}).then(function(){toast(id?'Job updated.':'Job created.'); closeDrawer(); load();}).catch(function(e){toast(e.message||'Unable to save job.');});}
  function changeStatus(id,status){var jobId=Number(id||0); if(!jobId){toast('Job ID is missing.');return;} request(endpoints.status,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({id:jobId,job_id:jobId,status:status})}).then(function(){toast('Job status updated.'); load();}).catch(function(e){toast(e.message||'Unable to update status.');});}
  loadLookups().then(load); if(window.lucide)window.lucide.createIcons();
})();
</script>
</section>
