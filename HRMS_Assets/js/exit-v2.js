(function(){
  'use strict';

  var API = window.HRMSExitV2 = window.HRMSExitV2 || {};
  var state = {
    root:null, shell:null, rows:[], requests:[], current:null, currentRequest:null, currentTab:'overview',
    filters:{q:'',status:'',department:'',type:'',owner:'',view:''},
    employeeRows:[], selectedEmployee:null, busy:false, confirmAction:null
  };

  function root(){ return document.querySelector('[data-exit2-page]'); }
  function esc(v){ return String(v == null ? '' : v).replace(/[&<>'"]/g,function(c){return ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'})[c];}); }
  function human(v){
    var map={draft:'Draft',submitted:'Submitted',offboarding:'Offboarding',completed:'Completed',rejected:'Rejected',cancelled:'Cancelled',withdrawn:'Withdrawn',withdrawal_pending:'Withdrawal Pending',on_hold:'On Hold',resignation:'Resignation',termination:'Termination',retirement:'Retirement',contract_end:'Contract End',other:'Other',pending:'Pending',in_progress:'In Progress',blocked:'Blocked',skipped:'Skipped',manager:'Manager',employee:'Employee',it_admin:'IT / Admin',finance:'Finance',hr:'HR',ready:'Ready',finalized:'Finalized',settlement:'Settlement',overview:'Overview',offboarding:'Offboarding',interview:'Interview',documents:'Documents',timeline:'Timeline'};
    return map[v] || String(v || '').replace(/_/g,' ').replace(/\b\w/g,function(x){return x.toUpperCase();});
  }
  function money(v){
    var n=Number(v||0);if(!isFinite(n))n=0;
    try{return '₹'+n.toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2});}catch(e){return '₹'+n.toFixed(2);}
  }
  function initials(name){
    var parts=String(name||'Employee').trim().split(/\s+/).filter(Boolean);return ((parts[0]||'E').charAt(0)+(parts[1]||'').charAt(0)).toUpperCase();
  }
  function date(v){
    if(!v)return '—';var d=new Date(String(v).slice(0,10)+'T00:00:00');if(isNaN(d.getTime()))return esc(v);return d.toLocaleDateString(undefined,{day:'2-digit',month:'short',year:'numeric'});
  }
  function dt(v){
    if(!v)return '—';var d=new Date(String(v).replace(' ','T'));if(isNaN(d.getTime()))return esc(v);return d.toLocaleString(undefined,{day:'2-digit',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit'});
  }
  function today(){ var d=new Date();d.setHours(0,0,0,0);return d; }
  function dateObj(v){ if(!v)return null;var d=new Date(String(v).slice(0,10)+'T00:00:00');return isNaN(d.getTime())?null:d; }
  function daysUntil(v){ var d=dateObj(v);if(!d)return null;return Math.ceil((d.getTime()-today().getTime())/86400000); }
  function pct(v){return Math.max(0,Math.min(100,Number(v||0)));}
  function icons(){ if(window.lucide&&typeof window.lucide.createIcons==='function')window.lucide.createIcons(); }
  function setBusy(v){state.busy=!!v; if(state.root) state.root.classList.toggle('is-busy',state.busy);}
  function can(key){return state.root && state.root.dataset[key]==='1';}
  function endpoint(name){ return state.root ? String(state.root.dataset[name]||'') : ''; }

  /* Shared building blocks — same visual language as Attendance Settings V2. */
  function hero(icon,kicker,title,copy,actions){
    return '<header class="exit2-card exit2-hero"><div class="exit2-icon"><i data-lucide="'+icon+'"></i></div><div class="exit2-grow"><div class="exit2-kicker">'+esc(kicker)+'</div><h1>'+esc(title)+'</h1><p>'+esc(copy)+'</p></div>'+(actions?'<div class="exit2-actions">'+actions+'</div>':'')+'</header>';
  }
  function kpi(icon,tone,label,value,note){
    return '<div class="exit2-card exit2-kpi"><span class="exit2-icon'+(tone?' exit2-tone-'+tone:'')+'"><i data-lucide="'+icon+'"></i></span><span class="exit2-grow"><span class="exit2-muted">'+esc(label)+'</span><strong>'+esc(value)+'</strong><small>'+esc(note)+'</small></span></div>';
  }
  function miniIcon(icon,tone){ return '<span class="exit2-mini-icon'+(tone?' exit2-tone-'+tone:'')+'"><i data-lucide="'+icon+'"></i></span>'; }
  function callout(tone,icon,title,body,extra){
    return '<div class="exit2-callout'+(tone?' '+tone:'')+'"'+(extra||'')+'><i data-lucide="'+icon+'"></i><div>'+(title?'<strong>'+esc(title)+'</strong>':'')+'<p>'+esc(body)+'</p></div></div>';
  }
  function emptyState(icon,title,copy,extra){
    return '<div class="exit2-empty-state">'+miniIcon(icon,'')+'<strong>'+esc(title)+'</strong><span>'+esc(copy||'')+'</span>'+(extra||'')+'</div>';
  }
  function emptyInline(icon,title,copy,extra){
    return '<div class="exit2-empty-inline">'+miniIcon(icon,'')+'<strong>'+esc(title)+'</strong>'+(copy?'<span>'+esc(copy)+'</span>':'')+(extra||'')+'</div>';
  }

  async function request(url,opt){
    opt=opt||{};
    var cfg={credentials:'same-origin',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}};
    if(opt.method)cfg.method=opt.method;
    if(opt.body!==undefined){cfg.headers['Content-Type']='application/json';cfg.body=JSON.stringify(opt.body);}
    var res=await fetch(url,cfg), text=await res.text(), json={};
    try{json=text?JSON.parse(text):{};}catch(e){throw new Error('The server returned an invalid response.');}
    if(!res.ok||json.success===false){var er=new Error(json.message||('Request failed ('+res.status+')'));er.status=res.status;throw er;}
    return json.data!==undefined?json.data:json;
  }
  function toast(msg,error){
    var host=document.querySelector('.exit2-toast-host');
    if(!host){host=document.createElement('div');host.className='exit2-toast-host';document.body.appendChild(host);}
    var el=document.createElement('div');el.className='exit2-toast'+(error?' error':'');el.textContent=msg;host.appendChild(el);setTimeout(function(){el.remove();},5000);
  }
  function pageError(message){
    var old=state.shell.querySelector('.exit2-error');if(old)old.remove();
    var el=document.createElement('div');el.className='exit2-error';el.textContent=message||'Unable to load Exit Management.';state.shell.prepend(el);
  }
  function clearPageError(){var old=state.shell&&state.shell.querySelector('.exit2-error');if(old)old.remove();}

  function stageClass(row){
    var status=String(row.status||'');
    if(status==='completed')return 'completed';
    if(status==='offboarding')return 'offboarding';
    if(status==='withdrawal_pending')return 'on_hold';
    if(status==='withdrawn')return 'completed';
    if(status==='on_hold')return 'on_hold';
    return 'review';
  }
  function stageLabel(row){
    var status=String(row.status||'');
    if(status==='on_hold') return 'On Hold';
    if(status==='draft') return 'Draft';
    if(status==='submitted') return 'Review';
    if(status==='offboarding') return 'Offboarding';
    if(status==='withdrawal_pending') return 'Withdrawal Pending';
    if(status==='withdrawn') return 'Withdrawn';
    if(status==='completed') return 'Completed';
    return human(status);
  }
  function statusChip(row){ return '<span class="exit2-status '+esc(stageClass(row))+'">'+esc(stageLabel(row))+'</span>'; }
  function person(row){
    return '<div class="exit2-person"><span class="exit2-avatar">'+esc(initials(row.employee_name))+'</span><span class="exit2-person-copy"><strong>'+esc(row.employee_name||'Employee')+'</strong><small>'+esc([row.designation_name,row.department_name].filter(Boolean).join(' · ')||row.employee_code||'')+'</small></span></div>';
  }
  function progressMarkup(row){
    var p=row.progress||{},required=Number(p.required||0),complete=Number(p.completed||0),percent=pct(p.percent||0);
    if(!required)return '<span class="exit2-muted">Not started</span>';
    return '<div class="exit2-progress-cell"><div class="exit2-progress-copy"><span>'+complete+' / '+required+' required</span><strong>'+percent+'%</strong></div><div class="exit2-progress-bar"><span style="width:'+percent+'%"></span></div></div>';
  }
  function owner(row){return row.hr_owner_name||row.manager_name||'Unassigned';}
  function lwd(row){return row.confirmed_last_working_date||row.requested_last_working_date||'';}
  function nextSummary(row){
    var s=String(row.status||'');
    if(s==='draft')return {title:'Submit exit for review',owner:'HR'};
    if(s==='submitted')return {title:'Review and approve exit',owner:owner(row)};
    if(s==='on_hold')return {title:'Exit is on hold',owner:owner(row)};
    if(s==='offboarding'){
      if(Number(row.blocked_tasks||0)>0)return {title:Number(row.blocked_tasks)+' blocked task'+(Number(row.blocked_tasks)===1?'':'s'),owner:'Resolve blocker'};
      var remaining=Number((row.progress||{}).remaining||0);
      if(remaining>0)return {title:remaining+' required task'+(remaining===1?'':'s')+' remaining',owner:owner(row)};
      return {title:'Review completion readiness',owner:owner(row)};
    }
    if(s==='completed')return {title:'Exit completed',owner:owner(row)};
    return {title:human(s),owner:owner(row)};
  }
  function attentionRows(){
    return state.rows.filter(function(r){
      if(r.status==='submitted'||r.status==='on_hold'||r.status==='withdrawal_pending'||Number(r.blocked_tasks||0)>0)return true;
      if(r.status==='offboarding'){
        var du=daysUntil(lwd(r));return du!==null&&du<=7&&Number((r.progress||{}).remaining||0)>0;
      }
      return false;
    });
  }

  function requestAttentionMarkup(r){
    var age=dt(r.created_at);
    return '<button type="button" class="exit2-attention-row" data-exit2-request-open="'+r.id+'">'+miniIcon('inbox','blue')+'<span class="exit2-attention-person"><strong>'+esc(r.employee_name||'Employee')+'</strong><small>'+esc(r.request_code||'Employee request')+'</small></span><span class="exit2-attention-action"><strong>Resignation request submitted</strong><small>Requested LWD '+esc(date(r.requested_last_working_date))+' · '+esc(age)+'</small></span><span class="exit2-attention-owner"><span class="exit2-source-pill">Requests</span></span><span class="exit2-attention-arrow"><i data-lucide="arrow-right"></i></span></button>';
  }

  var VIEWS=[{k:'',label:'All exits',st:null},{k:'review',label:'In review',st:['draft','submitted']},{k:'offboarding',label:'Offboarding',st:['offboarding']},{k:'hold',label:'On hold / withdrawal',st:['on_hold','withdrawal_pending']},{k:'completed',label:'Completed',st:['completed']},{k:'closed',label:'Closed',st:['withdrawn','rejected','cancelled']}];
  function inView(r,k){var v=VIEWS.filter(function(x){return x.k===k;})[0];return !v||!v.st||v.st.indexOf(String(r.status))>=0;}
  function filteredRows(){
    var f=state.filters,q=f.q.toLowerCase();
    return state.rows.filter(function(r){
      if(f.view&&!inView(r,f.view))return false;
      if(q&&[r.employee_name,r.employee_code,r.case_number,r.department_name,r.designation_name].join(' ').toLowerCase().indexOf(q)<0)return false;
      if(f.status&&String(r.status)!==f.status)return false;
      if(f.department&&String(r.department_name||'')!==f.department)return false;
      if(f.type&&String(r.exit_type||'')!==f.type)return false;
      if(f.owner&&String(r.hr_owner_name||'')!==f.owner)return false;
      return true;
    });
  }
  function uniqOptions(key,labelFn){
    var seen={},out=[];state.rows.forEach(function(r){var raw=labelFn?labelFn(r):r[key];if(!raw||seen[raw])return;seen[raw]=1;out.push(raw);});return out.sort();
  }
  function optionList(values,current,placeholder,humanize){
    return '<option value="">'+esc(placeholder)+'</option>'+values.map(function(v){return '<option value="'+esc(v)+'" '+(String(v)===String(current)?'selected':'')+'>'+esc(humanize?human(v):v)+'</option>';}).join('');
  }

  function renderHome(){
    var active=state.rows.filter(function(r){return ['draft','submitted','offboarding','on_hold','withdrawal_pending'].indexOf(r.status)>=0;}).length;
    var attention=attentionRows(), requestAttention=Array.isArray(state.requests)?state.requests:[];
    var requestVisible=requestAttention.slice(0,4), remainingSlots=Math.max(0,4-requestVisible.length), attentionVisible=attention.slice(0,remainingSlots);
    var attentionCount=requestAttention.length+attention.length;
    var now=new Date(), month=now.getMonth(), year=now.getFullYear();
    var leaving=state.rows.filter(function(r){var d=dateObj(lwd(r));return d&&d.getMonth()===month&&d.getFullYear()===year&&r.status!=='completed'&&r.status!=='cancelled'&&r.status!=='rejected';}).length;
    var completed=state.rows.filter(function(r){return r.status==='completed';}).length;
    var rows=filteredRows();
    var departments=uniqOptions('department_name');
    var owners=uniqOptions('hr_owner_name');
    var types=uniqOptions('exit_type');
    var statuses=['draft','submitted','offboarding','on_hold','withdrawal_pending','completed','withdrawn','rejected','cancelled'];
    var attentionMarkup=requestVisible.map(requestAttentionMarkup).join('')+attentionVisible.map(function(r){var n=nextSummary(r);return '<button type="button" class="exit2-attention-row" data-exit2-open="'+r.id+'">'+(Number(r.blocked_tasks||0)>0?miniIcon('triangle-alert','red'):miniIcon('clock-alert','orange'))+'<span class="exit2-attention-person"><strong>'+esc(r.employee_name)+'</strong><small>'+esc(r.case_number||human(r.exit_type))+'</small></span><span class="exit2-attention-action"><strong>'+esc(n.title)+'</strong><small>'+esc(stageLabel(r))+' · LWD '+esc(date(lwd(r)))+'</small></span><span class="exit2-attention-owner">'+esc(n.owner)+'</span><span class="exit2-attention-arrow"><i data-lucide="arrow-right"></i></span></button>';}).join('');

    state.shell.innerHTML=''
      +hero('door-open','HRMS / EXIT MANAGEMENT','Exit Management','Employee separations, offboarding tasks and final settlement in one workspace.',(can('canManageTemplates')?'<button type="button" class="exit2-btn" data-exit2-templates><i data-lucide="list-checks"></i> Task Templates</button>':'')+(can('canCreate')?'<button type="button" class="exit2-btn primary" data-exit2-start><i data-lucide="plus"></i> Start Exit</button>':''))
      +'<div class="exit2-kpis" aria-label="Exit summary">'
        +kpi('users','','Active exits',active,'Draft, review and offboarding')
        +kpi('bell-ring','green','Need attention',attentionCount,'New requests, reviews and blockers')
        +kpi('calendar-clock','orange','Leaving this month',leaving,'Confirmed or requested last working day')
        +kpi('circle-check','blue','Completed',completed,'Loaded history')
      +'</div>'
      +(attentionCount?'<section class="exit2-panel"><div class="exit2-panel-head"><div class="exit2-panel-title"><h2>Needs Attention</h2><p>Resignation requests and active exits that need an HR decision or action.</p></div><span class="exit2-count">'+attentionCount+'</span></div><div class="exit2-attention-list">'+attentionMarkup+'</div></section>':'')
      +'<section class="exit2-panel"><div class="exit2-panel-head"><div class="exit2-panel-title"><h2>All Exits</h2><p>Search and manage every Exit Management case.</p></div><span class="exit2-count">'+rows.length+'</span></div>'
      +'<div class="exit2-task-filters" role="tablist" aria-label="Exit views">'+VIEWS.map(function(v){var n=state.rows.filter(function(r){return inView(r,v.k);}).length;return '<button type="button" class="exit2-filter-chip '+(state.filters.view===v.k?'active':'')+'" data-exit2-view="'+v.k+'" role="tab" aria-selected="'+(state.filters.view===v.k?'true':'false')+'">'+esc(v.label)+' <span>'+n+'</span></button>';}).join('')+'</div>'
      +'<div class="exit2-toolbar"><div class="exit2-search-wrap"><i data-lucide="search"></i><input class="exit2-input" data-exit2-q placeholder="Search employee or case" value="'+esc(state.filters.q)+'"></div><select class="exit2-select" data-exit2-status>'+optionList(statuses,state.filters.status,'All statuses',true)+'</select><select class="exit2-select" data-exit2-department>'+optionList(departments,state.filters.department,'All departments')+'</select><select class="exit2-select" data-exit2-type>'+optionList(types,state.filters.type,'All exit types',true)+'</select><select class="exit2-select" data-exit2-owner>'+optionList(owners,state.filters.owner,'All HR owners')+'</select><button class="exit2-btn small" data-exit2-clear><i data-lucide="rotate-ccw"></i>Clear</button></div>'
      +'<div class="exit2-table-wrap">'+(rows.length?'<table class="exit2-table"><thead><tr><th>Employee</th><th>Exit type</th><th>Last working day</th><th>Progress</th><th>Status</th><th>HR owner</th><th>Next action</th></tr></thead><tbody>'+rows.map(function(r){var n=nextSummary(r),du=daysUntil(lwd(r));return '<tr class="exit2-row-link" tabindex="0" data-exit2-open="'+r.id+'" aria-label="Open exit case: '+esc(r.employee_name)+'"><td>'+person(r)+'</td><td>'+esc(human(r.exit_type))+'</td><td><span class="exit2-date"><strong>'+esc(date(lwd(r)))+'</strong><small>'+(du===null?'Not confirmed':du<0?Math.abs(du)+' day'+(Math.abs(du)===1?'':'s')+' ago':du===0?'Today':du+' day'+(du===1?'':'s')+' away')+'</small></span></td><td>'+progressMarkup(r)+'</td><td>'+statusChip(r)+'</td><td>'+esc(r.hr_owner_name||'Unassigned')+'</td><td><span class="exit2-date"><strong>'+esc(n.title)+'</strong><small>'+esc(n.owner)+'</small></span></td></tr>';}).join('')+'</tbody></table>':emptyInline('search-x','No exits match these filters',requestAttention.length?'Review the employee requests above or start a new employee exit.':'Clear the filters or start a new employee exit.'))+'</div></section>';
    wireHome();icons();
  }

  function wireHome(){
    var q=state.shell.querySelector('[data-exit2-q]');if(q)q.addEventListener('input',function(){state.filters.q=q.value.trim();renderHome();var nq=state.shell.querySelector('[data-exit2-q]');if(nq){nq.focus();nq.setSelectionRange(nq.value.length,nq.value.length);}});
    ['status','department','type','owner'].forEach(function(k){var el=state.shell.querySelector('[data-exit2-'+k+']');if(el)el.addEventListener('change',function(){state.filters[k]=el.value;renderHome();});});
  }

  /* Lifecycle in three action stages, the same pattern as the Inventory Inwards receipt:
     Review (request and approval) -> Offboard & Settle (tasks, clearances, F&F) -> Close Exit (complete and update master). */
  function lifecycle(c){
    var steps=[{label:'Review',note:'Request and approval'},{label:'Offboard & Settle',note:'Tasks, clearances and F&F'},{label:'Close Exit',note:'Complete and update master'}];
    var status=String(c.status||''),approved=!!c.approved_at,ready=!!(c.readiness&&c.readiness.ready);
    var current=0,doneUpTo=0;
    if(status==='draft'||status==='submitted'||(status==='on_hold'&&!approved)){current=1;}
    else if(status==='offboarding'||status==='withdrawal_pending'||(status==='on_hold'&&approved)){current=(status==='offboarding'&&ready)?3:2;}
    else if(status==='completed'){doneUpTo=3;}
    else{doneUpTo=approved?1:0;}
    if(current)doneUpTo=current-1;
    return '<div class="exit2-stage">'+steps.map(function(s,i){var n=i+1,cls=n<=doneUpTo?'is-done':(n===current?'is-current':'');return '<span class="'+cls+'"><b>'+(cls==='is-done'?'<i data-lucide="check"></i>':n)+'</b><em>'+esc(s.label)+'</em><small>'+esc(s.note)+'</small></span>';}).join('')+'</div>';
  }
  function currentNext(c){
    var status=String(c.status||''),tasks=Array.isArray(c.tasks)?c.tasks:[],readiness=c.readiness||{};
    if(status==='draft')return {title:'Submit this exit for HR review',meta:'Complete the request details, then submit.',action:'submit',label:'Submit Exit'};
    if(status==='submitted')return {title:'Review and confirm the exit terms',meta:'Confirm last working day and notice details before offboarding starts.',action:'approve',label:'Review Exit'};
    if(status==='on_hold')return {title:'This exit is on hold',meta:c.hold_reason||'Resume the case when HR is ready to continue.',action:'resume',label:'Resume Exit'};
    if(status==='offboarding'){
      var task=tasks.find(function(t){return t.status==='blocked'&&Number(t.is_required)===1;})||tasks.find(function(t){return Number(t.is_required)===1&&t.status!=='completed'&&t.status!=='skipped';})||tasks.find(function(t){return t.status!=='completed'&&t.status!=='skipped';});
      if(task)return {title:task.title,meta:(task.owner_name||task.owner_department_name||human(task.workstream))+' · Due '+date(task.due_date),action:'task',task:task,label:'Open Task'};
      if(readiness.ready)return {title:'All required offboarding work is complete',meta:'The case is ready to complete.',action:'complete',label:'Complete Exit'};
      if(!readiness.last_working_day_reached)return {title:'Offboarding work is complete',meta:'Completion is available on or after '+date(c.confirmed_last_working_date)+'.',action:null};
      return {title:'Review completion readiness',meta:'Resolve any remaining blockers before completion.',action:null};
    }
    if(status==='completed')return {title:'Exit completed',meta:'This separation is now a historical record.',action:null};
    if(status==='withdrawal_pending')return {title:'Withdrawal request awaiting HR review',meta:c.withdrawal_reason||'Approve to restore payroll eligibility, or decline to continue offboarding.',action:can('canApprove')?'review_withdrawal':null,label:'Review Withdrawal'};
    if(status==='withdrawn')return {title:'Exit withdrawn',meta:'Employee remains active and is eligible for normal Monthly Payroll.',action:null};
    if(status==='rejected')return {title:'Exit request rejected',meta:c.rejection_reason||'No further action is required.',action:null};
    if(status==='cancelled')return {title:'Exit cancelled',meta:c.cancel_reason||'No further action is required.',action:null};
    return {title:human(status),meta:'Review this exit record.',action:null};
  }
  function caseActions(c){
    var s=String(c.status||''),html='';
    if(s==='submitted'&&can('canApprove'))html+='<button class="exit2-btn primary" data-exit2-approve><i data-lucide="badge-check"></i>Review Exit</button>';
    if(s==='offboarding'&&c.readiness&&c.readiness.ready&&can('canComplete'))html+='<button class="exit2-btn primary" data-exit2-complete><i data-lucide="circle-check-big"></i>Complete Exit</button>';
    if(s==='on_hold'&&can('canApprove'))html+='<button class="exit2-btn" data-exit2-resume><i data-lucide="play"></i>Resume</button>';
    if((s==='submitted'||s==='offboarding')&&can('canApprove'))html+='<button class="exit2-btn" data-exit2-hold><i data-lucide="pause"></i>Hold</button>';
    if((s==='offboarding'||(s==='on_hold'&&c.approved_at))&&String(c.exit_type||'')==='resignation')html+='<button class="exit2-btn" data-exit2-withdraw-request><i data-lucide="undo-2"></i>Request Withdrawal</button>';
    if(s==='withdrawal_pending'&&can('canApprove')){
      html+='<button class="exit2-btn primary" data-exit2-withdraw-approve><i data-lucide="badge-check"></i>Approve Withdrawal</button>';
      html+='<button class="exit2-btn danger" data-exit2-withdraw-decline><i data-lucide="x"></i>Decline Withdrawal</button>';
    }
    if(['draft','submitted','offboarding','on_hold','withdrawal_pending'].indexOf(s)>=0&&can('canApprove'))html+='<button class="exit2-btn ghost" data-exit2-cancel>Cancel</button>';
    return html;
  }

  function showSettlementTab(c){
    var s=String(c.status||'');
    return s==='offboarding'||s==='withdrawal_pending'||s==='completed'||s==='withdrawn'||!!c.approved_at||!!(c.settlement&&c.settlement.header);
  }

  var TAB_META={overview:{icon:'file-text',note:'Case profile'},offboarding:{icon:'list-checks',note:'Tasks and proof'},settlement:{icon:'wallet',note:'Full and final'},interview:{icon:'messages-square',note:'Exit feedback'},documents:{icon:'files',note:'Letters and records'},timeline:{icon:'history',note:'Audit trail'}};
  function caseKpis(c){
    var r=c.readiness||{},required=Number(r.required||0),done=Number(r.completed||0);
    var du=daysUntil(lwd(c)),lwdValue=du===null?'—':(du<0?'Reached':du===0?'Today':du+' day'+(du===1?'':'s'));
    var lwdHint=du===null?'Not confirmed':(du<0?Math.abs(du)+' day'+(Math.abs(du)===1?'':'s')+' ago · ':'')+date(lwd(c));
    var shortfall=Number(c.notice_shortfall_days||0);
    var st=c.settlement&&c.settlement.header?c.settlement.header:null;
    return '<div class="exit2-kpis" aria-label="Case summary">'
      +kpi('list-checks','neutral','Required tasks',required?done+' / '+required:'—',required?(required-done>0?(required-done)+' remaining':'All complete'):'Not started')
      +kpi('calendar-clock','green','Last working day',lwdValue,lwdHint)
      +kpi('hourglass','orange','Notice served',(Number(c.notice_served_days||0))+' / '+(Number(c.notice_required_days||0))+' days',shortfall>0?shortfall+' day'+(shortfall===1?'':'s')+' shortfall':(Number(c.notice_waived)?'Notice waived':'No shortfall'))
      +kpi('wallet','','Net settlement',st?money(st.net_settlement):'—',st?human(st.status):'Not started')
      +'</div>';
  }
  function renderCase(){
    var c=state.current;if(!c){renderHome();return;}
    var next=currentNext(c),tabs=['overview','offboarding'];
    if(showSettlementTab(c))tabs.push('settlement');
    tabs=tabs.concat(['interview','documents','timeline']);
    state.shell.innerHTML=''
      +'<div class="exit2-card exit2-case-header"><div class="exit2-case-top"><div class="exit2-case-identity"><span class="exit2-case-avatar">'+esc(initials(c.employee_name))+'</span><div class="exit2-case-copy"><div class="exit2-kicker">EXIT MANAGEMENT / CASES</div><div class="exit2-case-title-line"><h1>'+esc(c.employee_name||'Employee Exit')+'</h1>'+statusChip(c)+(c.status==='on_hold'?'<span class="exit2-status on_hold">Exception</span>':'')+'</div><p>'+esc([c.designation_name,c.department_name].filter(Boolean).join(' · ')||c.case_number||'')+'</p><div class="exit2-case-meta"><span><i data-lucide="file-output"></i>'+esc(human(c.exit_type))+'</span><span><i data-lucide="calendar-days"></i>LWD '+esc(date(lwd(c)))+'</span><span><i data-lucide="user-round"></i>Manager '+esc(c.manager_name||'Unassigned')+'</span><span><i data-lucide="briefcase-business"></i>HR '+esc(c.hr_owner_name||'Unassigned')+'</span><span><i data-lucide="hash"></i>'+esc(c.case_number||'')+'</span></div></div></div><div class="exit2-actions">'+caseActions(c)+'<button type="button" class="exit2-btn" data-exit2-back><i data-lucide="arrow-left"></i> All Exits</button></div></div>'+lifecycle(c)+'</div>'
      +caseKpis(c)
      +'<section class="exit2-next">'+miniIcon(next.action?'flag':'info',next.action?'blue':'')+'<div><small>NEXT ACTION</small><strong>'+esc(next.title)+'</strong><p>'+esc(next.meta||'')+'</p></div><span class="exit2-next-side">'+statusChip(c)+'</span>'+(next.action?'<button type="button" class="exit2-btn primary" data-exit2-next="'+esc(next.action)+'">'+esc(next.label||'Open')+'<i data-lucide="arrow-right"></i></button>':'')+'</section>'
      +'<div class="exit2-card exit2-tabs" role="tablist">'+tabs.map(function(t){var m=TAB_META[t]||{icon:'file',note:''};return '<button type="button" class="exit2-tab '+(state.currentTab===t?'active':'')+'" data-exit2-tab="'+t+'" role="tab" aria-selected="'+(state.currentTab===t?'true':'false')+'"><span class="exit2-tab-icon"><i data-lucide="'+m.icon+'"></i></span><span class="exit2-tab-copy"><strong>'+esc(human(t))+'</strong><small>'+esc(m.note)+'</small></span></button>';}).join('')+'</div>'
      +'<div data-exit2-tab-body>'+renderTab(c,state.currentTab)+'</div>';
    wireCase();icons();
  }

  function renderTab(c,tab){
    if(tab==='overview')return renderOverview(c);
    if(tab==='offboarding')return renderOffboarding(c);
    if(tab==='settlement')return renderSettlement(c);
    if(tab==='interview')return renderSpecialTask(c,'exit_interview','Exit Interview','Record and complete the employee exit interview when required.','messages-square');
    if(tab==='documents')return renderSpecialTask(c,'exit_documents','Exit Documents','Prepare and confirm the documents required for the separation.','files');
    if(tab==='timeline')return renderTimeline(c);
    return renderOverview(c);
  }
  function kv(label,value){return '<div class="exit2-kv"><span>'+esc(label)+'</span><strong>'+esc(value||'—')+'</strong></div>';}
  function renderOverview(c){
    var r=c.readiness||{},streams=r.workstreams||{},streamOrder=['manager','it_admin','finance','hr','employee'];
    var progress=streamOrder.filter(function(k){return streams[k];}).map(function(k){var s=streams[k]||{},total=Number(s.required||s.total||0),done=Number(s.required_completed||s.completed||0),p=total?Math.round(done/total*100):0;return '<div class="exit2-stream-progress"><strong>'+esc(human(k))+'</strong><div class="exit2-mini-bar"><i style="width:'+p+'%"></i></div><span>'+done+' / '+total+'</span></div>';}).join('');
    var source=c.source_request&&c.source_request.id?'<section class="exit2-section"><div class="exit2-section-head">'+miniIcon('inbox','blue')+'<div class="exit2-grow"><h3>Request Source</h3><p>This exit entered from the employee Requests page.</p></div><span class="exit2-source-pill">Requests</span></div><div class="exit2-section-body"><div class="exit2-kv-grid">'+kv('Request',c.source_request.request_code||('#'+c.source_request.id))+kv('Submitted',dt(c.source_request.created_at))+kv('Requester',c.source_request.requester_name||c.employee_name)+kv('Requested LWD',date((c.source_request.payload||{}).requested_last_working_date||c.requested_last_working_date))+'</div></div></section>':'';
    var er=c.source_er_case||{};
    var erSource=er.id?'<section class="exit2-section"><div class="exit2-section-head">'+miniIcon('git-branch','orange')+'<div class="exit2-grow"><h3>Source</h3><p>High-level referral only. Investigation details stay in Employee Relations.</p></div><span class="exit2-source-pill">Employee Relations</span></div><div class="exit2-section-body"><div class="exit2-kv-grid">'+kv('Source','Employee Relations')+kv('Related Case',er.case_number||('ER #'+er.id))+kv('ER Status',human(er.status))+'</div><div style="margin-top:12px"><button class="exit2-btn" data-exit2-open-er="'+er.id+'"><i data-lucide="external-link"></i> Open ER Case</button></div></div></section>':'';
    return '<section class="exit2-section"><div class="exit2-section-head">'+miniIcon('file-text','')+'<div class="exit2-grow"><h3>Exit Details</h3><p>Confirmed separation terms and ownership.</p></div></div><div class="exit2-facts">'+kv('Exit type',human(c.exit_type))+kv('Requested LWD',date(c.requested_last_working_date))+kv('Confirmed LWD',date(c.confirmed_last_working_date))+kv('Notice required',(c.notice_required_days||0)+' days')+kv('Notice served',(c.notice_served_days||0)+' days')+kv('Notice shortfall',(c.notice_shortfall_days||0)+' days')+kv('Manager',c.manager_name||'Unassigned')+kv('HR owner',c.hr_owner_name||'Unassigned')+'</div></section><div class="exit2-grid"><div><section class="exit2-section"><div class="exit2-section-head">'+miniIcon('message-square-text','blue')+'<div class="exit2-grow"><h3>Exit Reason</h3><p>The business record behind this separation.</p></div></div><div class="exit2-section-body"><p class="exit2-reason">'+esc(c.reason_text||'No reason recorded.')+'</p></div></section>'+erSource+source+'</div><div><section class="exit2-section"><div class="exit2-section-head">'+miniIcon('list-checks','green')+'<div class="exit2-grow"><h3>Offboarding Progress</h3><p>Required workstream completion.</p></div></div><div class="exit2-section-body"><div class="exit2-mini-progress">'+(progress||emptyInline('list-todo','Offboarding has not started','Approve the exit to generate the checklist.'))+'</div></div></section>'+renderReadiness(c)+'</div></div>';
  }
  function taskStateIcon(t){var s=String(t.status||'pending'),icon=s==='completed'?'check':s==='blocked'?'triangle-alert':s==='in_progress'?'loader-circle':'circle';return '<span class="exit2-task-state '+esc(s)+'"><i data-lucide="'+icon+'"></i></span>';}
  function taskOwner(t){return t.owner_name||t.owner_department_name||human(t.workstream);}
  function overdue(t){var d=daysUntil(t.due_date);return d!==null&&d<0&&t.status!=='completed'&&t.status!=='skipped';}
  function renderTaskRow(t){return '<button class="exit2-task-row" data-exit2-task="'+t.id+'">'+taskStateIcon(t)+'<span class="exit2-task-copy"><strong>'+esc(t.title)+'</strong><small>'+esc(taskOwner(t))+' · '+esc(human(t.status))+(Number(t.is_required)===1?' · Required':' · Optional')+'</small></span><span class="exit2-task-due '+(overdue(t)?'overdue':'')+'">'+esc(date(t.due_date))+'</span></button>';}
  function taskStatusChip(t){var s=String(t.status||'pending');return '<span class="exit2-task-chip '+esc(s)+'">'+esc(s==='skipped'?'Waived':human(s))+'</span>';}
  function renderOffboarding(c){
    var tasks=Array.isArray(c.tasks)?c.tasks:[],finished=tasks.filter(function(t){return t.status==='completed'||t.status==='skipped';}).length;
    var active=String(c.status)==='offboarding',manage=active&&can('canCustomizeTasks'), required=tasks.filter(function(t){return Number(t.is_required)===1;}).length;
    var filters=['all','pending','in_progress','completed','skipped'];var f=state.taskFilter||'all';
    var visible=tasks.filter(function(t){return f==='all'||t.status===f;});
    var rows=visible.map(function(t){var editable=active&&can('canManageTasks'),done=t.status==='completed',skipped=t.status==='skipped';
      return '<tr class="exit2-row-link" tabindex="0" data-exit2-task="'+t.id+'" aria-label="Open task: '+esc(t.title)+'"><td class="exit2-task-name-cell"><div class="exit2-task-person"><span class="exit2-task-glyph"><i data-lucide="'+(done?'check-check':skipped?'minus-circle':'clipboard-check')+'"></i></span><span><strong>'+esc(t.title)+'</strong><small>'+esc(t.description||human(t.workstream))+'</small></span></div></td>'
        +'<td>'+esc(taskOwner(t))+'</td><td>'+esc(date(t.due_date))+'</td><td>'+taskStatusChip(t)+'</td>'
        +'<td><span class="exit2-proof-count"><i data-lucide="paperclip"></i>'+Number(t.evidence_count||0)+(t.proof_mode==='required'?' · Required':'')+'</span></td>'
        +'<td><div class="exit2-row-actions">'+(editable&&!done&&!skipped?'<button type="button" class="exit2-btn small primary" data-exit2-task-complete="'+t.id+'"><i data-lucide="check"></i>Complete</button>':'')
        +'<button type="button" class="exit2-icon-btn" data-exit2-task="'+t.id+'" aria-label="Open task"><i data-lucide="chevron-right"></i></button></div></td></tr>';
    }).join('');
    return '<section class="exit2-panel exit2-offboarding-panel"><div class="exit2-panel-head"><div class="exit2-panel-title"><h2>Offboarding Tasks</h2><p>Complete tasks in one click; supporting proof is '+(tasks.some(function(t){return t.proof_mode==='required';})?'required only for marked tasks':'optional by default')+'.</p></div><div class="exit2-actions">'
      +(can('canManageTemplates')?'<button class="exit2-btn" data-exit2-templates><i data-lucide="settings-2"></i>Templates</button>':'')
      +(manage?'<button class="exit2-btn primary" data-exit2-add-task><i data-lucide="plus"></i>Add Task</button>':'')+'</div></div>'
      +'<div class="exit2-task-progress"><div><strong>'+finished+' / '+tasks.length+'</strong><span>tasks completed or waived</span></div><div class="exit2-progress-bar"><span style="width:'+(tasks.length?Math.round(finished/tasks.length*100):0)+'%"></span></div><span class="exit2-progress-required">'+required+' required</span></div>'
      +'<div class="exit2-task-filters">'+filters.map(function(k){return '<button class="exit2-filter-chip '+(f===k?'active':'')+'" data-exit2-task-filter="'+k+'">'+esc(human(k))+' <span>'+ (k==='all'?tasks.length:tasks.filter(function(x){return x.status===k;}).length)+'</span></button>';}).join('')+'</div>'
      +'<div class="exit2-table-wrap">'+(tasks.length?'<table class="exit2-table exit2-tasks-table"><thead><tr><th>Task</th><th>Assigned to</th><th>Due date</th><th>Status</th><th>Proof</th><th>Actions</th></tr></thead><tbody>'+rows+'</tbody></table>':emptyInline('clipboard-list','No tasks on this exit','Create a custom task or confirm that no offboarding tasks are applicable.',(manage?'<button type="button" class="exit2-btn" data-exit2-empty-approve><i data-lucide="check"></i> Approve empty checklist</button>':'')))+'</div></section>';
  }
  function renderSpecialTask(c,key,title,copy,icon){
    var tasks=(c.tasks||[]).filter(function(t){return t.task_key===key;});
    return '<section class="exit2-section"><div class="exit2-section-head">'+miniIcon(icon,'')+'<div class="exit2-grow"><h3>'+esc(title)+'</h3><p>'+esc(copy)+'</p></div></div><div class="exit2-section-body">'+(tasks.length?'<div class="exit2-task-list">'+tasks.map(renderTaskRow).join('')+'</div>'+callout('','info','','This step is tracked through the offboarding task above. Open it to update its status or attach proof.',' style="margin-top:12px"'):emptyInline('clipboard-x','No '+title.toLowerCase()+' task','This exit does not require one.'))+'</div></section>';
  }
  function renderTimeline(c){
    var rows=Array.isArray(c.activity)?c.activity:[];
    if(!rows.length)return emptyState('history','No activity recorded yet','Case actions will appear here as they happen.');
    return '<section class="exit2-section"><div class="exit2-section-head">'+miniIcon('history','blue')+'<div class="exit2-grow"><h3>Timeline</h3><p>Audited events for this exit.</p></div></div><div class="exit2-section-body"><div class="exit2-timeline">'+rows.map(function(a){return '<div class="exit2-timeline-item"><span class="exit2-timeline-dot"><i data-lucide="activity"></i></span><span class="exit2-timeline-copy"><strong>'+esc(a.title||human(a.event_key))+'</strong><p>'+esc(a.description||'')+'</p><time>'+esc(dt(a.created_at))+(a.actor_name?' · '+esc(a.actor_name):'')+'</time></span></div>';}).join('')+'</div></div></section>';
  }
  function renderSettlement(c){
    var bundle=c.settlement||{},header=bundle.header||null,lines=Array.isArray(bundle.lines)?bundle.lines:[],totals=bundle.totals||{};
    var canEdit=can('canApprove');
    if(!bundle.available){
      return emptyState('wallet','Settlement not available',bundle.message||'Settlement tables are not installed.');
    }
    if(!header){
      var canCreate=!!bundle.can_create;
      return '<section class="exit2-section"><div class="exit2-section-head">'+miniIcon('wallet','orange')+'<div class="exit2-grow"><h3>Settlement</h3><p>Exit pay through the confirmed last working day is calculated here, not in Monthly Payroll.</p></div></div><div class="exit2-section-body">'+emptyInline('wallet','No settlement worksheet yet',canCreate?'Approval creates a draft automatically. You can also calculate it now.':'Settlement opens after the exit is approved into Offboarding.',(canCreate&&canEdit?'<button type="button" class="exit2-btn primary" data-exit2-settlement-ensure><i data-lucide="calculator"></i> Calculate / Refresh</button>':''))+'</div></section>';
    }
    var st=String(header.status||'draft');
    var attReady=!!Number(header.attendance_locked||header.attendance_ready);
    var blocker=!attReady?(header.attendance_message||'Attendance is not finalized for the settlement period.'):'';
    var earnings=lines.filter(function(l){return String(l.direction||l.line_type)==='earning';});
    var deductions=lines.filter(function(l){return String(l.direction||l.line_type)==='deduction';});
    var actions='';
    if(canEdit&&(st==='draft'||st==='ready')){
      actions+='<button class="exit2-btn" data-exit2-settlement-recalc><i data-lucide="refresh-cw"></i>Calculate / Refresh</button>';
      if(st==='draft')actions+='<button class="exit2-btn" data-exit2-settlement-ready'+(attReady?'':' disabled')+'><i data-lucide="circle-check"></i>Mark Ready</button>';
      actions+='<button class="exit2-btn primary" data-exit2-settlement-finalize'+(attReady?'':' disabled')+'><i data-lucide="lock"></i>Finalize</button>';
    }
    if(canEdit&&(st==='finalized'||st==='cancelled')){
      actions+='<button class="exit2-btn" data-exit2-settlement-reopen><i data-lucide="unlock"></i>Reopen Settlement</button>';
    }
    var lineRows=function(list){return list.length?list.map(function(l){return '<div class="exit2-kv"><span>'+esc(l.label||l.component_key)+'</span><strong>'+esc(money(l.amount))+'</strong></div>';}).join(''):'<div class="exit2-kv is-wide"><span>No lines</span><strong>—</strong></div>';};
    var strip='<div class="exit2-kpi-strip" aria-label="Settlement summary">'
      +'<div class="exit2-strip-item"><span class="exit2-muted">Salary through LWD</span><strong>'+esc(money(header.salary_through_lwd||totals.salary_through_lwd))+'</strong></div>'
      +'<div class="exit2-strip-item"><span class="exit2-muted">LOP deduction</span><strong>'+esc(money(header.lop_amount||totals.lop_amount))+'</strong></div>'
      +'<div class="exit2-strip-item"><span class="exit2-muted">Overtime</span><strong>'+esc(money(header.overtime_amount||totals.overtime_amount))+'</strong></div>'
      +'<div class="exit2-strip-item"><span class="exit2-muted">Gross earnings</span><strong>'+esc(money(header.gross_earnings||totals.gross_earnings))+'</strong></div></div>';
    return strip+'<div class="exit2-grid"><div><section class="exit2-section"><div class="exit2-section-head">'+miniIcon('wallet','orange')+'<div class="exit2-grow"><h3>Settlement</h3><p>Salary through the last working day using Attendance LOP and approved overtime.</p></div><span class="exit2-status '+(st==='finalized'?'completed':st==='cancelled'?'on_hold':'offboarding')+'">'+esc(human(st))+'</span></div><div class="exit2-section-body"><div class="exit2-kv-grid">'
      +kv('Status',human(st))+kv('Last Working Date',date(header.confirmed_last_working_date||c.confirmed_last_working_date))
      +kv('Salary Structure',header.salary_structure_id?('#'+header.salary_structure_id):'Missing')
      +kv('Attendance Readiness',attReady?'Finalized / Locked':'Not Ready')
      +kv('Salary Through LWD',money(header.salary_through_lwd||totals.salary_through_lwd))
      +kv('LOP',(Number(header.lop_days||0).toFixed(2))+' days · '+money(header.lop_amount||totals.lop_amount))
      +kv('Approved Hourly OT',(Number(header.approved_overtime_minutes||0))+' min')
      +kv('Approved Full-Day OT',Number(header.full_day_overtime_days||0).toFixed(2)+' days')
      +kv('OT Amount',money(header.overtime_amount||totals.overtime_amount))
      +kv('Net Settlement',money(header.net_settlement||totals.net_settlement))
      +'</div>'+(st==='cancelled'?callout('warning','octagon-x','Cancelled',header.cancel_reason||'Settlement cancelled.'):'')
      +(blocker?callout('warning','triangle-alert','Not ready to finalize',blocker):'')
      +(c.excludes_from_payroll?callout('','info','','Excluded from normal Monthly Payroll. Pay for this period belongs to Settlement only.'):'')
      +(actions?'<div class="exit2-actions exit2-actions-start">'+actions+'</div>':'')
      +'</div></section></div><div><section class="exit2-section"><div class="exit2-section-head">'+miniIcon('trending-up','green')+'<div class="exit2-grow"><h3>Earnings</h3><p>Supported payroll earnings through LWD.</p></div></div><div class="exit2-section-body"><div class="exit2-kv-grid">'+lineRows(earnings)+'</div></div></section><section class="exit2-section"><div class="exit2-section-head">'+miniIcon('trending-down','red')+'<div class="exit2-grow"><h3>Deductions</h3><p>LOP and supported recurring deductions.</p></div></div><div class="exit2-section-body"><div class="exit2-kv-grid">'+lineRows(deductions)+'</div><div class="exit2-kv-grid exit2-kv-totals">'+kv('Gross earnings',money(header.gross_earnings||totals.gross_earnings))+kv('Total deductions',money(header.total_deductions||totals.total_deductions))+kv('Net Settlement',money(header.net_settlement||totals.net_settlement))+'</div></div></section></div></div>';
  }
  function renderReadiness(c){
    var r=c.readiness||{},required=Number(r.required||0),done=Number(r.completed||0),blockers=Array.isArray(r.blockers)?r.blockers:[];
    var checks=[];
    if(required){checks.push({ok:done===required,label:done===required?'All required tasks completed or waived':(required-done)+' required task'+(required-done===1?'':'s')+' remaining'});}else{checks.push({ok:!!r.empty_checklist_approved||!!((c.tasks||[]).length),label:r.empty_checklist_approved?'Empty checklist approved':(c.tasks||[]).length?'No mandatory tasks outstanding':'Add tasks or approve an empty checklist'});}
    checks.push({ok:!!r.last_working_day_reached,label:r.last_working_day_reached?'Confirmed last working day reached':'Last working day: '+date(r.confirmed_last_working_date)});
    var settleState=String(r.settlement_status||'');
    checks.push({ok:settleState==='finalized',label:settleState==='finalized'?'Full & Final Settlement finalized':'Finalize the Full & Final Settlement (currently '+human(settleState||'not started')+')'});
    if(blockers.filter(function(b){return b.status==='blocked';}).length)checks.push({ok:false,label:'Blocked task requires attention'});
    var cls=r.ready?'success':(blockers.length?'warning':'');
    var readyNote=r.ready?'Ready to complete. Completing the exit will update Employee Master and close the active employment assignments.':c.status==='completed'?'This exit is complete and read-only.':'Complete Exit becomes available only when all required checks pass.';
    var readyIcon=r.ready?'circle-check':(c.status==='completed'?'lock':'info');
    return '<section class="exit2-section"><div class="exit2-section-head">'+miniIcon('shield-check','green')+'<div class="exit2-grow"><h3>Completion Readiness</h3><p>Calculated from required work, not another workflow stage.</p></div></div><div class="exit2-section-body"><div class="exit2-readiness"><div class="exit2-readiness-top"><div><strong>'+done+' / '+required+'</strong><span> required tasks complete</span></div>'+statusChip(c)+'</div><div class="exit2-progress-bar"><span style="width:'+(required?Math.round(done/required*100):0)+'%"></span></div><div class="exit2-checks">'+checks.map(function(x){return '<div class="exit2-check '+(x.ok?'good':'bad')+'"><i data-lucide="'+(x.ok?'check-circle-2':'circle-alert')+'"></i><span>'+esc(x.label)+'</span></div>';}).join('')+'</div>'+callout(cls,readyIcon,'',readyNote)+(r.ready&&can('canComplete')?'<button type="button" class="exit2-btn primary" data-exit2-complete><i data-lucide="circle-check-big"></i> Complete Exit</button>':'')+'</div></div></section>';
  }

  function wireCase(){
    state.shell.querySelectorAll('[data-exit2-tab]').forEach(function(b){b.addEventListener('click',function(){state.currentTab=b.dataset.exit2Tab;renderCase();});});
    state.shell.querySelectorAll('[data-exit2-open-er]').forEach(function(b){b.addEventListener('click',function(){
      var erId=Number(b.dataset.exit2OpenEr||0);if(!erId)return;
      try{sessionStorage.setItem('hrmsErV2OpenCaseId',String(erId));}catch(e){}
      if(window.HRMS_ADMIN&&typeof window.HRMS_ADMIN.navigate==='function'){window.HRMS_ADMIN.navigate('employee-relations-v2');}
      else{window.location.hash='employee-relations-v2';}
    });});
  }

  async function loadRows(){
    clearPageError();
    try{
      var reqPromise=can('canApprove')&&endpoint('requestsUrl')?request(endpoint('requestsUrl')):Promise.resolve({rows:[]});
      var results=await Promise.all([request(endpoint('casesUrl')+'?limit=250'),reqPromise]);
      state.rows=(results[0]&&results[0].rows)||[];
      state.requests=(results[1]&&results[1].rows)||[];
      renderHome();
    }catch(e){state.shell.innerHTML=emptyState('triangle-alert','Unable to load Exit Management',e.message,'<button type="button" class="exit2-btn" data-exit2-retry><i data-lucide="refresh-cw"></i> Retry</button>');icons();}
  }
  async function openCase(id, preferredTab){
    if(!id)return;setBusy(true);clearPageError();
    try{var data=await request(endpoint('caseUrl').replace(/\/$/,'')+'/'+encodeURIComponent(id));state.current=data.case||null;state.currentTab=preferredTab||'overview';try{sessionStorage.setItem('hrmsExitV2OpenCaseId',String(id));}catch(e){}renderCase();}
    catch(e){toast(e.message,true);}
    finally{setBusy(false);}
  }
  function backHome(){state.current=null;state.currentTab='overview';try{sessionStorage.removeItem('hrmsExitV2OpenCaseId');}catch(e){}loadRows();}
  async function refreshCurrent(message, preferredTab){
    var id=state.current&&state.current.id;var tab=preferredTab||state.currentTab||'overview';
    if(!id)return loadRows();
    await openCase(id, tab);
    if(message)toast(message);
  }

  async function settlementAction(action, message, reason){
    var c=state.current;if(!c||state.busy)return;setBusy(true);
    try{
      var body={};if(reason){body.reason=reason;body.note=reason;}
      var data=await request(endpoint('caseUrl').replace(/\/$/,'')+'/'+c.id+'/settlement/'+action,{method:'POST',body:body});
      if(data&&data.settlement){state.current.settlement=data.settlement;}
      closeConfirm();
      await refreshCurrent(message||'Settlement updated.','settlement');
    }catch(e){toast(e.message,true);}
    finally{setBusy(false);}
  }
  async function withdrawalAction(action, reason){
    var c=state.current;if(!c||state.busy)return;setBusy(true);
    try{
      await request(endpoint('caseUrl').replace(/\/$/,'')+'/'+c.id+'/withdrawal/'+action,{method:'POST',body:reason?{reason:reason,note:reason}:{}});
      closeConfirm();
      await refreshCurrent(action==='approve'?'Withdrawal approved. Open settlement was cancelled.':(action==='decline'?'Withdrawal declined. Offboarding resumes.':'Withdrawal requested.'));
    }catch(e){toast(e.message,true);}
    finally{setBusy(false);}
  }

  function drawer(){return state.root.querySelector('[data-exit2-drawer]');}
  function openDrawer(title,subtitle,body,footer,eyebrow){
    var d=drawer(),ov=state.root.querySelector('[data-exit2-overlay]');if(!d)return;
    state.root.querySelector('[data-exit2-drawer-title]').textContent=title||'Details';
    state.root.querySelector('[data-exit2-drawer-subtitle]').textContent=subtitle||'';
    state.root.querySelector('[data-exit2-drawer-eyebrow]').textContent=eyebrow||'Exit Management';
    state.root.querySelector('[data-exit2-drawer-body]').innerHTML=body||'';
    state.root.querySelector('[data-exit2-drawer-foot]').innerHTML=footer||'';
    ov.hidden=false;d.classList.add('open');d.setAttribute('aria-hidden','false');state.root.querySelector('[data-exit2-drawer-body]').scrollTop=0;icons();
  }
  function closeDrawer(){var d=drawer(),ov=state.root.querySelector('[data-exit2-overlay]');if(d){d.classList.remove('open');d.setAttribute('aria-hidden','true');}if(ov)ov.hidden=true;state.selectedEmployee=null;}
  function field(label,control,full){return '<label class="exit2-field '+(full?'full':'')+'"><span>'+label+'</span>'+control+'</label>';}
  /* Numbered form section — same structure as the Attendance Settings editors. raw=true renders free content instead of the 2-column field grid. */
  function fsec(num,title,desc,inner,raw){return '<section class="exit2-fsec"><div class="exit2-fsec-head"><b>'+num+'</b><div><h4>'+esc(title)+'</h4>'+(desc?'<p>'+esc(desc)+'</p>':'')+'</div></div><div class="'+(raw?'exit2-fsec-body':'exit2-fields')+'">'+inner+'</div></section>';}

  async function reviewEmployeeRequest(id){
    if(!id||state.busy)return;setBusy(true);
    try{var data=await request(endpoint('requestUrl').replace(/\/$/,'')+'/'+encodeURIComponent(id));state.currentRequest=data.request||null;if(!state.currentRequest)throw new Error('Exit request was not found.');requestDrawer(state.currentRequest);}
    catch(e){toast(e.message,true);}
    finally{setBusy(false);}
  }
  function requestDrawer(r){
    var body='<div class="exit2-form"><div class="exit2-request-hero"><span class="exit2-avatar">'+esc(initials(r.employee_name))+'</span><div class="exit2-grow"><h3>'+esc(r.employee_name||'Employee')+'</h3><p>'+esc([r.designation_name,r.department_name].filter(Boolean).join(' · ')||r.employee_code||'')+'</p></div><span class="exit2-source-pill">Requests</span></div>'+fsec(1,'Request details','What the employee submitted.','<div class="exit2-kv-grid">'+kv('Request',r.request_code||('#'+r.id))+kv('Submitted',dt(r.created_at))+kv('Exit type',human(r.exit_type||'resignation'))+kv('Requested LWD',date(r.requested_last_working_date))+kv('Status',human(r.status))+kv('Routed to',r.assigned_to_name||human(r.assigned_to_type||'hr'))+'</div>',true)+fsec(2,'Employee reason','In the employee\'s own words.','<p class="exit2-reason">'+esc(r.description||'No reason provided.')+'</p>',true)+callout('','info','','Taking this request into Exit Management creates a submitted case for HR review. It does not approve the resignation yet.')+'</div>';
    var footer='<button class="exit2-btn danger ghost" data-exit2-request-reject="'+r.id+'">Reject Request</button><button class="exit2-btn" data-exit2-request-return="'+r.id+'">Return for Info</button><button class="exit2-btn primary" data-exit2-request-take="'+r.id+'"><i data-lucide="arrow-right"></i>Take into Exit Management</button>';
    openDrawer('Review Resignation Request','Employee-submitted request · '+(r.request_code||''),body,footer,'Requests Intake');
  }
  async function takeEmployeeRequest(id){
    if(!id||state.busy)return;setBusy(true);
    try{var data=await request(endpoint('requestUrl').replace(/\/$/,'')+'/'+id+'/take',{method:'POST',body:{note:'Taken into Exit Management V2 for HR review.'}});var caseId=Number(data.exit_id||(data.case&&data.case.id)||0);closeDrawer();state.currentRequest=null;toast(data.idempotent?'This request is already linked to Exit Management.':'Request taken into Exit Management.');if(caseId)await openCase(caseId);else await loadRows();}
    catch(e){toast(e.message,true);}
    finally{setBusy(false);}
  }
  async function requestIntakeAction(id,action,reason){
    if(!id||state.busy)return;setBusy(true);
    try{await request(endpoint('requestUrl').replace(/\/$/,'')+'/'+id+'/'+action,{method:'POST',body:{reason:reason}});closeDrawer();closeConfirm();state.currentRequest=null;toast(action==='return'?'Request returned for more information.':'Resignation request rejected.');await loadRows();}
    catch(e){toast(e.message,true);}
    finally{setBusy(false);}
  }

  function startExit(){
    state.employeeRows=[];state.selectedEmployee=null;
    var body='<form class="exit2-form" data-exit2-start-form>'
      +fsec(1,'Employee','Find the active employee who is leaving.',field('Employee <b>*</b>','<div class="exit2-search-wrap"><i data-lucide="search"></i><input class="exit2-input" data-exit2-employee-q placeholder="Search employee, code or email" autocomplete="off"></div>',true)+'<div class="exit2-employee-search-results is-wide" data-exit2-employees><div class="exit2-empty-inline">Start typing to find an active employee.</div></div><input type="hidden" name="employee_id" data-exit2-employee-id>')
      +fsec(2,'Exit details','Type and requested last working day.',field('Exit type','<div class="exit2-radio-row">'+['resignation','termination','retirement','contract_end','other'].map(function(v,i){return '<label class="exit2-radio"><input type="radio" name="exit_type" value="'+v+'" '+(i===0?'checked':'')+'><span>'+esc(human(v))+'</span></label>';}).join('')+'</div>',true)+field('Requested last working day <b>*</b>','<input class="exit2-input" type="date" name="requested_last_working_date" required>')+field('Replacement required','<select class="exit2-select" name="replacement_required"><option value="0">No</option><option value="1">Yes</option></select>'))
      +fsec(3,'Reason','Recorded on the case and in the audit trail.',field('Reason <b>*</b>','<textarea class="exit2-textarea" name="reason_text" rows="4" required placeholder="Why is this employee leaving?"></textarea>',true))
      +callout('','info','','Creating the exit submits it for HR review. Approval will confirm the last working day and start offboarding.')+'</form>';
    var footer='<button class="exit2-btn" data-exit2-drawer-close>Cancel</button><button class="exit2-btn primary" data-exit2-create-submit><i data-lucide="arrow-right"></i>Create & Submit</button>';
    openDrawer('Start Exit','Record the separation and send it for HR review.',body,footer,'New Exit');
    var q=state.root.querySelector('[data-exit2-employee-q]'),timer=null;if(q){q.focus();q.addEventListener('input',function(){clearTimeout(timer);timer=setTimeout(function(){loadEmployees(q.value.trim());},220);});loadEmployees('');}
  }
  async function loadEmployees(q){
    var host=state.root.querySelector('[data-exit2-employees]');if(!host)return;host.innerHTML='<div class="exit2-empty-inline">Searching employees…</div>';
    try{var data=await request(endpoint('employeesUrl')+'?q='+encodeURIComponent(q||''));state.employeeRows=data.rows||[];host.innerHTML=state.employeeRows.length?state.employeeRows.slice(0,50).map(function(e){return '<button type="button" class="exit2-employee-option '+(state.selectedEmployee&&String(state.selectedEmployee.id)===String(e.id)?'selected':'')+'" data-exit2-employee="'+e.id+'"><span><strong>'+esc(e.display_name)+'</strong><small>'+esc([e.employee_code,e.designation_name,e.department_name].filter(Boolean).join(' · '))+'</small></span><i data-lucide="chevron-right"></i></button>';}).join(''):'<div class="exit2-empty-inline"><strong>No eligible employees found</strong>Employees with an active V2 exit are excluded.</div>';icons();}
    catch(e){host.innerHTML='<div class="exit2-empty-inline">'+esc(e.message)+'</div>';}
  }
  async function createAndSubmit(){
    var form=state.root.querySelector('[data-exit2-start-form]');if(!form||state.busy)return;
    var employeeId=form.querySelector('[name=employee_id]').value;if(!employeeId){toast('Choose an employee first.',true);return;}if(!form.reportValidity())return;
    var fd=new FormData(form),payload={};fd.forEach(function(v,k){payload[k]=v;});payload.employee_id=Number(payload.employee_id);payload.replacement_required=Number(payload.replacement_required||0);
    setBusy(true);
    try{var created=await request(endpoint('createUrl'),{method:'POST',body:payload}),c=created.case;if(!c||!c.id)throw new Error('The exit case was not created.');var submitted=await request(endpoint('caseUrl').replace(/\/$/,'')+'/'+c.id+'/submit',{method:'POST',body:{reason_text:payload.reason_text,requested_last_working_date:payload.requested_last_working_date}});closeDrawer();toast('Exit created and submitted for review.');await openCase((submitted.case||c).id);}
    catch(e){toast(e.message,true);}
    finally{setBusy(false);}
  }

  function approvalDrawer(){
    var c=state.current;if(!c)return;
    var body='<form class="exit2-form" data-exit2-approval-form>'+fsec(1,'Employee and request','The separation being reviewed.','<div class="exit2-kv-grid">'+kv('Employee',c.employee_name||'')+kv('Exit type',human(c.exit_type))+kv('Requested LWD',date(c.requested_last_working_date))+kv('Manager',c.manager_name||'Unassigned')+'</div>',true)+'<section class="exit2-fsec"><div class="exit2-fsec-head"><b>2</b><div><h4>Confirmed terms</h4><p>These become the official dates and notice.</p></div></div><div class="exit2-fields">'+field('Confirmed last working day <b>*</b>','<input class="exit2-input" type="date" name="confirmed_last_working_date" value="'+esc(c.requested_last_working_date||'')+'" required>')+field('Replacement required','<select class="exit2-select" name="replacement_required"><option value="0" '+(!Number(c.replacement_required)?'selected':'')+'>No</option><option value="1" '+(Number(c.replacement_required)?'selected':'')+'>Yes</option></select>')+field('Notice required (days)','<input class="exit2-input" type="number" min="0" name="notice_required_days" value="'+esc(c.notice_required_days||30)+'">')+field('Notice served (days)','<input class="exit2-input" type="number" min="0" name="notice_served_days" value="'+esc(c.notice_served_days||30)+'">')+field('Notice waiver','<select class="exit2-select" name="notice_waived"><option value="0">No waiver</option><option value="1">Waived</option></select>')+'</div></section>'+fsec(3,'Approval note','Optional. Saved with the approval.',field('Approval note','<textarea class="exit2-textarea" name="approval_note" rows="3" placeholder="Optional HR note"></textarea>',true))+callout('','info','','Approving will confirm the separation terms, generate the offboarding checklist, and move the case directly into Offboarding.')+'</form>';
    var footer='<button class="exit2-btn danger" data-exit2-reject>Reject</button><button class="exit2-btn" data-exit2-drawer-close>Cancel</button><button class="exit2-btn primary" data-exit2-approve-submit><i data-lucide="badge-check"></i>Approve Exit</button>';
    openDrawer('Review Exit','Confirm the last working day and notice terms. Approving starts offboarding.',body,footer,'HR Review');
  }
  async function approveExit(){
    var form=state.root.querySelector('[data-exit2-approval-form]');if(!form||state.busy)return;if(!form.reportValidity())return;var fd=new FormData(form),payload={};fd.forEach(function(v,k){payload[k]=v;});payload.notice_required_days=Number(payload.notice_required_days||0);payload.notice_served_days=Number(payload.notice_served_days||0);payload.notice_waived=Number(payload.notice_waived||0);payload.replacement_required=Number(payload.replacement_required||0);
    setBusy(true);try{await request(endpoint('caseUrl').replace(/\/$/,'')+'/'+state.current.id+'/approve',{method:'POST',body:payload});closeDrawer();await refreshCurrent('Exit approved. Offboarding has started.');}catch(e){toast(e.message,true);}finally{setBusy(false);}
  }
  async function submitDraft(){
    var c=state.current;if(!c||state.busy)return;setBusy(true);try{await request(endpoint('caseUrl').replace(/\/$/,'')+'/'+c.id+'/submit',{method:'POST',body:{reason_text:c.reason_text,requested_last_working_date:c.requested_last_working_date}});await refreshCurrent('Exit submitted for review.');}catch(e){toast(e.message,true);}finally{setBusy(false);}
  }

  function openTaskEditor(title,content,footer,subtitle,eyebrow){
    state.root.querySelector('[data-exit2-editor-title]').textContent=title;
    var sub=state.root.querySelector('[data-exit2-editor-subtitle]');if(sub)sub.textContent=subtitle||'';
    var eb=state.root.querySelector('[data-exit2-editor-eyebrow]');if(eb)eb.textContent=eyebrow||'Offboarding';
    state.root.querySelector('[data-exit2-editor-content]').innerHTML=content;
    state.root.querySelector('[data-exit2-editor-footer]').innerHTML=footer;
    state.root.querySelector('[data-exit2-editor-overlay]').hidden=false;icons();
  }
  function closeTaskEditor(){var m=state.root.querySelector('[data-exit2-editor-overlay]');if(m)m.hidden=true;state.editorMode=null;state.editorId=0;}
  function taskForm(task){
    var isNew=!task,c=state.current||{},t=task||{},active=String(c.status)==='offboarding',canEdit=active&&can('canManageTasks'),canCustomize=active&&can('canCustomizeTasks');
    var controls=function(value,items){return items.map(function(x){return '<option value="'+esc(x[0])+'"'+(String(value)===String(x[0])?' selected':'')+'>'+esc(x[1])+'</option>';}).join('');};
    var workstreams=[['hr','HR'],['manager','Reporting Manager'],['it_admin','IT / Administration'],['finance','Finance'],['employee','Employee']];
    var proofModes=[['none','No proof needed'],['optional','Optional (recommended)'],['required','Proof required']];
    var candidates=[[0,'Unassigned']];
    [[c.manager_employee_id,c.manager_name],[c.hr_owner_employee_id,c.hr_owner_name],[c.employee_id,c.employee_name],[t.owner_employee_id,t.owner_name]].forEach(function(x){if(Number(x[0])>0&&!candidates.some(function(y){return Number(y[0])===Number(x[0]);}))candidates.push([x[0],x[1]||'Employee #'+x[0]]);});
    var body='<form class="exit2-task-editor-form" data-exit2-task-editor-form>'
      +fsec(1,'Task details','What needs to be done.',
        '<label class="exit2-field full"><span>Task title <b>*</b></span><input class="exit2-input" required maxlength="180" name="title" value="'+esc(t.title||'')+'" placeholder="e.g. Return access card"></label>'
        +'<label class="exit2-field full"><span>Description (optional)</span><textarea class="exit2-textarea" maxlength="1500" name="description" rows="3" placeholder="What needs to be done?">'+esc(t.description||'')+'</textarea></label>')
      +fsec(2,'Owner and schedule','Who is responsible and by when.',
        '<label class="exit2-field"><span>Task owner / team</span><select class="exit2-select" name="workstream">'+controls(t.workstream||'hr',workstreams)+'</select></label>'
        +'<label class="exit2-field"><span>Due date (optional)</span><input class="exit2-input" type="date" name="due_date" value="'+esc((t.due_date||'').slice(0,10))+'"></label>'
        +'<label class="exit2-field full"><span>Assign employee (optional)</span><input class="exit2-input" data-exit2-owner-search placeholder="Search employee by name or code..." autocomplete="off"><select class="exit2-select" name="owner_employee_id" data-exit2-owner-select>'+controls(t.owner_employee_id||0,candidates)+'</select></label>')
      +fsec(3,'Requirements','Whether it blocks completion and what proof is expected.',
        '<label class="exit2-field"><span>Requirement</span><select class="exit2-select" name="is_required">'+controls(Number(t.is_required??1),[[1,'Required'],[0,'Optional']])+'</select></label>'
        +'<label class="exit2-field"><span>Supporting proof</span><select class="exit2-select" name="proof_mode">'+controls(t.proof_mode||'optional',proofModes)+'</select></label>')
      +'</form>';
    var proofHtml='';
    if (!isNew && Number(t.evidence_count||0)>0) proofHtml+='<div class="exit2-existing-proof"><strong>Saved proof</strong>'+((t.evidence||[]).map(function(e){return '<a href="'+esc(endpoint('proofUrl')+'/'+e.id+'/download')+'" target="_blank" rel="noopener"><i data-lucide="file-down"></i>'+esc(e.original_name)+'</a>';}).join(''))+'</div>';
    if (!isNew && canEdit && t.proof_mode!=='none' && !['completed','skipped'].includes(t.status)) proofHtml+='<div class="exit2-upload-area"><label class="exit2-field"><span>Attach proof (PDF, JPG, PNG or WebP; max 10 MB)</span><input type="file" data-exit2-proof-file accept=".pdf,.jpg,.jpeg,.png,.webp"></label><button class="exit2-btn small" data-exit2-proof-upload><i data-lucide="paperclip"></i>Upload Proof</button></div>';
    if (proofHtml) body+=fsec(4,'Proof of completion','Files are stored with the audit trail.',proofHtml,true);
    if (!isNew) body+=callout('','info','','Task status: '+human(t.status)+'. '+(t.proof_mode==='required'?'Proof is required before completion.':'Proof is optional unless configured as required.'));
    var footer='<button class="exit2-btn" data-exit2-editor-close>Close</button>';
    if(canCustomize && !isNew && t.status==='skipped')footer+='<button class="exit2-btn" data-exit2-task-reopen="'+t.id+'">Reopen Task</button>';
    if(canCustomize && !isNew && t.status==='completed')footer+='<button class="exit2-btn" data-exit2-task-reopen="'+t.id+'">Reopen Task</button>';
    if(canCustomize && !isNew && !['completed','skipped'].includes(t.status))footer+='<button class="exit2-btn" data-exit2-task-waive="'+t.id+'">Not Applicable</button>';
    if(canEdit && !isNew && !['completed','skipped'].includes(t.status))footer+='<button class="exit2-btn primary" data-exit2-task-complete="'+t.id+'">Mark Complete</button>';
    if(canCustomize && (isNew||!['completed','skipped'].includes(t.status)))footer+='<button class="exit2-btn primary" data-exit2-task-save><i data-lucide="save"></i>'+(isNew?'Add Task':'Save Changes')+'</button>';
    state.editorMode=isNew?'create':'edit';state.editorId=Number(t.id||0);
    openTaskEditor(isNew?'Add Custom Task':'Offboarding Task',body,footer,isNew?'Add a one-off task to this employee\'s checklist.':[c.employee_name,human(t.status)].filter(Boolean).join(' · '),'Offboarding');
    loadTaskOwners('');
    var q=state.root.querySelector('[data-exit2-owner-search]'),timer=null;
    if(q)q.addEventListener('input',function(){clearTimeout(timer);timer=setTimeout(function(){loadTaskOwners(q.value.trim());},230);});
  }
  async function loadTaskOwners(q){
    var select=state.root.querySelector('[data-exit2-owner-select]');if(!select)return;
    var previous=select.value,existing={};Array.from(select.options).forEach(function(opt){existing[opt.value]=opt.textContent;});
    try{var result=await request(endpoint('employeesUrl')+'?q='+encodeURIComponent(q||'')+'&limit=50');var rows=result.rows||[];
      var opts={'0':'Unassigned'};if(previous!=='0'&&existing[previous])opts[previous]=existing[previous];
      rows.forEach(function(row){opts[String(row.id)]=row.display_name||row.employee_name||row.name||('Employee #'+row.id);});
      select.innerHTML=Object.keys(opts).map(function(id){return '<option value="'+esc(id)+'"'+(id===previous?' selected':'')+'>'+esc(opts[id])+'</option>';}).join('');
    }catch(e){/* Manual default owners remain selectable if directory lookup fails. */}
  }
  async function saveTask(){
    var form=state.root.querySelector('[data-exit2-task-editor-form]');if(!form||state.busy)return;
    if(!form.reportValidity())return;
    var payload={};new FormData(form).forEach(function(v,k){payload[k]=v;});payload.is_required=Number(payload.is_required||0);
    var url=state.editorMode==='create'?endpoint('caseUrl')+'/'+state.current.id+'/tasks/create':endpoint('taskUrl')+'/'+state.editorId+'/edit';
    setBusy(true);try{await request(url,{method:'POST',body:payload});var wasCreate=state.editorMode==='create';closeTaskEditor();await refreshCurrent(wasCreate?'Custom task added.':'Task updated.');}catch(e){toast(e.message,true);}finally{setBusy(false);}
  }
  async function markTaskComplete(id){
    var task=(state.current.tasks||[]).find(function(x){return Number(x.id)===Number(id);});if(!task||state.busy)return;
    if(task.proof_mode==='required'&&Number(task.evidence_count||0)<1){taskForm(task);toast('Attach proof before completing this task.',true);return;}
    setBusy(true);try{await request(endpoint('taskUrl')+'/'+id+'/update',{method:'POST',body:{status:'completed'}});closeTaskEditor();await refreshCurrent('Task marked complete.');}catch(e){toast(e.message,true);}finally{setBusy(false);}
  }
  async function uploadTaskProof(){
    var f=state.root.querySelector('[data-exit2-proof-file]');if(!f||!f.files||!f.files.length){toast('Choose a proof file first.',true);return;}
    var file=f.files[0];if(file.size>10485760){toast('File must be 10 MB or smaller.',true);return;}
    var id=state.editorId,fd=new FormData();fd.append('proof',file);setBusy(true);
    try{var url=endpoint('taskUrl')+'/'+id+'/proof';var res=await fetch(url,{method:'POST',credentials:'same-origin',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},body:fd});var json=await res.json();if(!res.ok||json.success===false)throw new Error(json.message||'Proof upload failed.');closeTaskEditor();await refreshCurrent('Proof uploaded. You can now complete the task.');}catch(e){toast(e.message,true);}finally{setBusy(false);}
  }
  async function changeTaskStatus(id,status,reason){if(state.busy)return;setBusy(true);try{await request(endpoint('taskUrl')+'/'+id+'/update',{method:'POST',body:{status:status,waiver_reason:reason||''}});closeTaskEditor();closeConfirm();await refreshCurrent(status==='skipped'?'Task marked Not Applicable.':'Task reopened.');}catch(e){toast(e.message,true);}finally{setBusy(false);}}
  function templateForm(t){t=t||{};var values=function(k,items){return items.map(function(x){return '<option value="'+esc(x[0])+'"'+(String(t[k]??'')===String(x[0])?' selected':'')+'>'+esc(x[1])+'</option>';}).join('');};
    state.editorMode='template';state.editorId=Number(t.id||0);
    openTaskEditor(t.id?'Edit Task Template':'Add Task Template','<form class="exit2-task-editor-form" data-exit2-template-form>'+fsec(1,'Task','The default task added to new exits.','<label class="exit2-field full"><span>Task title <b>*</b></span><input class="exit2-input" required maxlength="180" name="title" value="'+esc(t.title||'')+'"></label><label class="exit2-field full"><span>Description</span><textarea class="exit2-textarea" rows="3" name="description">'+esc(t.description||'')+'</textarea></label>')+'<section class="exit2-fsec"><div class="exit2-fsec-head"><b>2</b><div><h4>Rules and assignment</h4><p>When it applies and who owns it.</p></div></div><div class="exit2-fields"><label class="exit2-field"><span>Exit type</span><select class="exit2-select" name="exit_type">'+values('exit_type',[['all','All exit types'],['resignation','Resignation'],['termination','Termination'],['retirement','Retirement'],['contract_end','Contract end'],['other','Other']])+'</select></label><label class="exit2-field"><span>Workstream</span><select class="exit2-select" name="workstream">'+values('workstream',[['hr','HR'],['manager','Manager'],['it_admin','IT / Admin'],['finance','Finance'],['employee','Employee']])+'</select></label><label class="exit2-field"><span>Assigned to</span><select class="exit2-select" name="owner_rule">'+values('owner_rule',[['unassigned','Unassigned'],['manager','Reporting manager'],['hr_owner','HR owner'],['employee','Employee'],['department','Department']])+'</select></label><label class="exit2-field"><span>Department key (if used)</span><input class="exit2-input" name="department_key" value="'+esc(t.department_key||'')+'"></label><label class="exit2-field"><span>Due date offset (from LWD)</span><input class="exit2-input" type="number" min="-365" max="365" name="due_offset_days" value="'+esc(t.due_offset_days??0)+'"></label><label class="exit2-field"><span>Proof</span><select class="exit2-select" name="proof_mode">'+values('proof_mode',[['optional','Optional'],['required','Required'],['none','Not used']])+'</select></label><label class="exit2-field"><span>Task required?</span><select class="exit2-select" name="is_required">'+values('is_required',[[1,'Yes'],[0,'No']])+'</select></label><label class="exit2-field"><span>Include in new exits?</span><select class="exit2-select" name="is_active">'+values('is_active',[[1,'Active'],[0,'Inactive']])+'</select></label></div></section></form>', '<button class="exit2-btn" data-exit2-templates>Back to Templates</button><button class="exit2-btn primary" data-exit2-template-save>Save Template</button>','Applies to future exits only.','Task Templates');
  }
  async function openTemplates(){state.editorMode='templates';state.editorId=0;openTaskEditor('Company Task Templates',(typeof window.hrmsLoadingHtml==='function'?window.hrmsLoadingHtml('inline','Loading task templates'):''),'<button class="exit2-btn" data-exit2-editor-close>Close</button><button class="exit2-btn primary" data-exit2-template-new><i data-lucide="plus"></i>New Template Task</button>','Default offboarding checklist for new exits.','Exit Settings');try{var data=await request(endpoint('templatesUrl'));var rows=data.rows||[];state.templates=rows;state.root.querySelector('[data-exit2-editor-content]').innerHTML=callout('','info','','These defaults apply to future exits. Existing employee checklists are not changed.')+fsec(1,'Default tasks',rows.length+(rows.length===1?' template':' templates'),'<div class="exit2-template-list">'+rows.map(function(t){return '<button class="exit2-template-row" data-exit2-template-edit="'+t.id+'"><span><strong>'+esc(t.title)+'</strong><small>'+esc(human(t.workstream))+' · '+esc(human(t.exit_type))+' · '+(Number(t.is_active)===1?'Active':'Inactive')+'</small></span><span class="exit2-task-chip '+(Number(t.is_active)===1?'completed':'skipped')+'">'+(Number(t.is_active)===1?'Active':'Disabled')+'</span><i data-lucide="chevron-right"></i></button>';}).join('')+'</div>',true);icons();}catch(e){toast(e.message,true);}}
  async function saveTemplate(){var form=state.root.querySelector('[data-exit2-template-form]');if(!form||state.busy)return;if(!form.reportValidity())return;var payload={};new FormData(form).forEach(function(v,k){payload[k]=v;});var url=state.editorId?endpoint('templatesUrl')+'/'+state.editorId+'/update':endpoint('templatesUrl')+'/create';setBusy(true);try{await request(url,{method:'POST',body:payload});toast('Template saved for future exits.');await openTemplates();}catch(e){toast(e.message,true);}finally{setBusy(false);}}

  function showConfirm(title,copy,needsReason,onConfirm,label){
    var modal=state.root.querySelector('[data-exit2-confirm]');state.confirmAction=onConfirm;state.root.querySelector('[data-exit2-confirm-title]').textContent=title;state.root.querySelector('[data-exit2-confirm-copy]').textContent=copy;var wrap=state.root.querySelector('[data-exit2-confirm-reason-wrap]'),reason=state.root.querySelector('[data-exit2-confirm-reason]');wrap.hidden=!needsReason;reason.value='';var ok=state.root.querySelector('[data-exit2-confirm-ok]');ok.textContent=label||'Confirm';var destructive=/^(reject|cancel|waive|decline|put on hold|return)/i.test(label||'');ok.className='exit2-btn '+(destructive?'danger':'primary');var mi=state.root.querySelector('.exit2-modal-icon');if(mi)mi.className='exit2-modal-icon '+(destructive?'exit2-tone-red':'exit2-tone-blue');modal.hidden=false;if(needsReason)reason.focus();else ok.focus();
  }
  function closeConfirm(){var m=state.root.querySelector('[data-exit2-confirm]');if(m)m.hidden=true;state.confirmAction=null;}
  async function caseAction(action,reason){
    var c=state.current;if(!c||state.busy)return;setBusy(true);try{await request(endpoint('caseUrl').replace(/\/$/,'')+'/'+c.id+'/'+action,{method:'POST',body:reason?{reason:reason}:{}});closeDrawer();closeConfirm();await refreshCurrent(human(action)+' completed.');}catch(e){toast(e.message,true);}finally{setBusy(false);}
  }
  async function completeExit(){
    var c=state.current;if(!c||state.busy)return;setBusy(true);try{await request(endpoint('caseUrl').replace(/\/$/,'')+'/'+c.id+'/complete',{method:'POST',body:{}});closeConfirm();await refreshCurrent('Exit completed. Employee Master has been updated.');}catch(e){toast(e.message,true);}finally{setBusy(false);}
  }

  function delegatedClick(e){
    if(e.target&&e.target.matches&&e.target.matches('[data-exit2-editor-overlay]')){closeTaskEditor();return;}
    var t=e.target.closest('[data-exit2-start],[data-exit2-view],[data-exit2-open],[data-exit2-request-open],[data-exit2-request-take],[data-exit2-request-return],[data-exit2-request-reject],[data-exit2-back],[data-exit2-clear],[data-exit2-tab],[data-exit2-drawer-close],[data-exit2-employee],[data-exit2-create-submit],[data-exit2-approve],[data-exit2-approve-submit],[data-exit2-reject],[data-exit2-task],[data-exit2-task-save],[data-exit2-next],[data-exit2-hold],[data-exit2-resume],[data-exit2-cancel],[data-exit2-complete],[data-exit2-retry],[data-exit2-withdraw-request],[data-exit2-withdraw-approve],[data-exit2-withdraw-decline],[data-exit2-settlement-ensure],[data-exit2-settlement-recalc],[data-exit2-settlement-ready],[data-exit2-settlement-finalize],[data-exit2-settlement-reopen],[data-exit2-editor-close],[data-exit2-add-task],[data-exit2-task-complete],[data-exit2-task-save],[data-exit2-task-filter],[data-exit2-task-waive],[data-exit2-task-reopen],[data-exit2-proof-upload],[data-exit2-empty-approve],[data-exit2-templates],[data-exit2-template-new],[data-exit2-template-edit],[data-exit2-template-save]');
    if(!t)return;
    if(t.matches('[data-exit2-start]')){startExit();return;}
    if(t.matches('[data-exit2-view]')){state.filters.view=t.dataset.exit2View||'';renderHome();return;}
    if(t.matches('[data-exit2-open]')){openCase(Number(t.dataset.exit2Open));return;}
    if(t.matches('[data-exit2-request-open]')){reviewEmployeeRequest(Number(t.dataset.exit2RequestOpen));return;}
    if(t.matches('[data-exit2-request-take]')){takeEmployeeRequest(Number(t.dataset.exit2RequestTake));return;}
    if(t.matches('[data-exit2-request-return]')){var rid=Number(t.dataset.exit2RequestReturn);closeDrawer();showConfirm('Return request for information','Tell the employee what information HR needs before this resignation can continue.',true,function(reason){return requestIntakeAction(rid,'return',reason);},'Return Request');return;}
    if(t.matches('[data-exit2-request-reject]')){var rejectId=Number(t.dataset.exit2RequestReject);closeDrawer();showConfirm('Reject resignation request','Close this employee resignation request without creating an Exit case.',true,function(reason){return requestIntakeAction(rejectId,'reject',reason);},'Reject Request');return;}
    if(t.matches('[data-exit2-back]')){backHome();return;}
    if(t.matches('[data-exit2-clear]')){state.filters={q:'',status:'',department:'',type:'',owner:'',view:''};renderHome();return;}
    if(t.matches('[data-exit2-drawer-close]')){closeDrawer();return;}
    if(t.matches('[data-exit2-employee]')){var id=Number(t.dataset.exit2Employee),row=state.employeeRows.find(function(x){return Number(x.id)===id;});state.selectedEmployee=row||null;var hidden=state.root.querySelector('[data-exit2-employee-id]');if(hidden)hidden.value=row?row.id:'';state.root.querySelectorAll('[data-exit2-employee]').forEach(function(b){b.classList.toggle('selected',Number(b.dataset.exit2Employee)===id);});return;}
    if(t.matches('[data-exit2-create-submit]')){createAndSubmit();return;}
    if(t.matches('[data-exit2-approve]')){approvalDrawer();return;}
    if(t.matches('[data-exit2-approve-submit]')){approveExit();return;}
    if(t.matches('[data-exit2-reject]')){closeDrawer();showConfirm('Reject exit request','The request will remain in history but will not enter offboarding.',true,function(reason){return caseAction('reject',reason);},'Reject Exit');return;}
    if(t.matches('[data-exit2-editor-close]')){closeTaskEditor();return;}
    if(t.matches('[data-exit2-add-task]')){taskForm(null);return;}
    if(t.matches('[data-exit2-task-filter]')){state.taskFilter=t.dataset.exit2TaskFilter;renderCase();return;}
    if(t.matches('[data-exit2-task-complete]')){markTaskComplete(Number(t.dataset.exit2TaskComplete));return;}
    if(t.matches('[data-exit2-task-waive]')){var taskId=Number(t.dataset.exit2TaskWaive);showConfirm('Mark task Not Applicable','Record why this task is unnecessary. The original task remains in the audit history.',true,function(reason){return changeTaskStatus(taskId,'skipped',reason);},'Waive Task');return;}
    if(t.matches('[data-exit2-task-reopen]')){changeTaskStatus(Number(t.dataset.exit2TaskReopen),'pending');return;}
    if(t.matches('[data-exit2-proof-upload]')){uploadTaskProof();return;}
    if(t.matches('[data-exit2-empty-approve]')){showConfirm('Approve empty checklist','Confirm that this particular exit genuinely needs no offboarding tasks. Settlement and LWD checks still apply.',true,async function(reason){try{await request(endpoint('caseUrl')+'/'+state.current.id+'/tasks/approve-empty',{method:'POST',body:{reason:reason}});closeConfirm();await refreshCurrent('Empty checklist approved.');}catch(e){toast(e.message,true);}},'Approve No Tasks');return;}
    if(t.matches('[data-exit2-templates]')){openTemplates();return;}
    if(t.matches('[data-exit2-template-new]')){templateForm(null);return;}
    if(t.matches('[data-exit2-template-edit]')){var tpl=(state.templates||[]).find(function(x){return Number(x.id)===Number(t.dataset.exit2TemplateEdit);});if(tpl)templateForm(tpl);return;}
    if(t.matches('[data-exit2-template-save]')){saveTemplate();return;}
    if(t.matches('[data-exit2-task]')){var taskId=Number(t.dataset.exit2Task),task=(state.current.tasks||[]).find(function(x){return Number(x.id)===taskId;});if(task){state.root.dataset.exit2OpenTaskId=String(task.id);taskForm(task);}return;}
    if(t.matches('[data-exit2-task-save]')){saveTask();return;}
    if(t.matches('[data-exit2-next]')){var a=t.dataset.exit2Next;if(a==='approve')approvalDrawer();else if(a==='submit')submitDraft();else if(a==='resume')caseAction('resume');else if(a==='complete')showConfirm('Complete employee exit','This will update Employee Master, close active assignments and disable HRMS login.',false,function(){return completeExit();},'Complete Exit');else if(a==='review_withdrawal'){state.currentTab='overview';renderCase();}else if(a==='task'){var n=currentNext(state.current);if(n.task){state.root.dataset.exit2OpenTaskId=String(n.task.id);taskForm(n.task);}}return;}
    if(t.matches('[data-exit2-hold]')){showConfirm('Put exit on hold','The case stays at its current lifecycle context and can be resumed later.',true,function(reason){return caseAction('hold',reason);},'Put On Hold');return;}
    if(t.matches('[data-exit2-resume]')){caseAction('resume');return;}
    if(t.matches('[data-exit2-cancel]')){showConfirm('Cancel exit','Cancel this exit case. This action is recorded in the timeline.',true,function(reason){return caseAction('cancel',reason);},'Cancel Exit');return;}
    if(t.matches('[data-exit2-complete]')){showConfirm('Complete employee exit','This will update Employee Master, close active assignments and disable HRMS login.',false,function(){return completeExit();},'Complete Exit');return;}
    if(t.matches('[data-exit2-withdraw-request]')){showConfirm('Request exit withdrawal','The employee asks to withdraw resignation. HR must approve before offboarding and Settlement are cancelled.',true,function(reason){return withdrawalAction('request',reason);},'Request Withdrawal');return;}
    if(t.matches('[data-exit2-withdraw-approve]')){showConfirm('Approve withdrawal','This marks the withdrawal done, stops incomplete offboarding, and cancels the open Settlement. A payroll month that is already paid is left unchanged. Finalized Settlement must be reopened first.',true,function(note){return withdrawalAction('approve',note);},'Approve Withdrawal');return;}
    if(t.matches('[data-exit2-withdraw-decline]')){showConfirm('Decline withdrawal','Offboarding continues and the employee remains excluded from Monthly Payroll.',true,function(note){return withdrawalAction('decline',note);},'Decline Withdrawal');return;}
    if(t.matches('[data-exit2-settlement-ensure]')){settlementAction('ensure','Settlement draft calculated.');return;}
    if(t.matches('[data-exit2-settlement-recalc]')){settlementAction('recalculate','Settlement recalculated.');return;}
    if(t.matches('[data-exit2-settlement-ready]')){settlementAction('ready','Settlement marked Ready.');return;}
    if(t.matches('[data-exit2-settlement-finalize]')){showConfirm('Finalize Exit Settlement','Finalized Settlement cannot be cancelled by withdrawal until reopened. Finance payment remains out of scope.',false,function(){return settlementAction('finalize','Settlement finalized.');},'Finalize Settlement');return;}
    if(t.matches('[data-exit2-settlement-reopen]')){showConfirm('Reopen Exit Settlement','Settlement returns to Draft so it can be recalculated or cancelled by withdrawal.',true,function(reason){return settlementAction('reopen','Settlement reopened.',reason);},'Reopen Settlement');return;}
    if(t.matches('[data-exit2-retry]')){loadRows();return;}
  }

  function wireGlobal(){
    if(state.root.dataset.exit2Wired==='1')return;state.root.dataset.exit2Wired='1';
    state.root.addEventListener('click',delegatedClick);
    state.root.addEventListener('keydown',function(e){if((e.key==='Enter'||e.key===' ')&&e.target&&e.target.matches&&e.target.matches('tr.exit2-row-link')){e.preventDefault();e.target.click();}});
    state.root.querySelector('[data-exit2-overlay]').addEventListener('click',closeDrawer);
    state.root.querySelector('[data-exit2-drawer-close]').addEventListener('click',closeDrawer);
    state.root.querySelector('[data-exit2-confirm-cancel]').addEventListener('click',closeConfirm);
    state.root.querySelector('[data-exit2-confirm-ok]').addEventListener('click',function(){if(!state.confirmAction)return;var wrap=state.root.querySelector('[data-exit2-confirm-reason-wrap]'),reason=state.root.querySelector('[data-exit2-confirm-reason]').value.trim();if(!wrap.hidden&&!reason){toast('A reason is required.',true);return;}state.confirmAction(reason);});
    if(!API._documentWired){API._documentWired=true;document.addEventListener('keydown',function(e){if(e.key!=='Escape'||!state.root||!state.root.isConnected)return;var modal=state.root.querySelector('[data-exit2-confirm]');if(modal&&!modal.hidden){closeConfirm();return;}var editor=state.root.querySelector('[data-exit2-editor-overlay]');if(editor&&!editor.hidden){closeTaskEditor();return;}var d=drawer();if(d&&d.classList.contains('open'))closeDrawer();});}
  }

  API.init=function(){
    state.root=root();if(!state.root)return;state.shell=state.root.querySelector('[data-exit2-shell]');state.rows=[];state.requests=[];state.current=null;state.currentRequest=null;state.currentTab='overview';state.filters={q:'',status:'',department:'',type:'',owner:'',view:''};wireGlobal();
    /* Use the shared HRMS route loader instead of a page-specific loading card. */
    if(state.shell&&typeof window.hrmsLoadingHtml==='function')state.shell.innerHTML=window.hrmsLoadingHtml('page','Loading Exit Management');
    var stored=0;try{stored=Number(sessionStorage.getItem('hrmsExitV2OpenCaseId')||0);}catch(e){}
    if(stored>0)openCase(stored);else loadRows();icons();
  };
})();
