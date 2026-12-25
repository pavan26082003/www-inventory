(function(){
  'use strict';

  /* Employee Relations V2 — same UI language as Exit Management V2 and Attendance Settings V2.
     Lifecycle: Open -> Resolved -> Closed. Holds and cancellation are exceptions, not stages. */
  var API = window.HRMSEmployeeRelationsV2 = window.HRMSEmployeeRelationsV2 || {};
  var state = {
    root:null, shell:null, rows:[], requests:[], current:null, tab:'overview', people:[], selectedPerson:null,
    busy:false, confirmAction:null,
    filters:{q:'',status:'',priority:'',category:'',confidentiality:''}
  };

  /* ---------- Helpers ---------- */
  function q(s,c){return (c||document).querySelector(s);}
  function qa(s,c){return Array.prototype.slice.call((c||document).querySelectorAll(s));}
  function esc(v){return String(v==null?'':v).replace(/[&<>'"]/g,function(c){return ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'})[c];});}
  var LABELS={open:'Open',resolved:'Resolved',closed:'Closed',on_hold:'On Hold',cancelled:'Cancelled',hr_restricted:'HR restricted',confidential:'Confidential',strictly_confidential:'Confidential',workplace_concern:'Workplace Concern',grievance:'Grievance',conduct:'Conduct',misconduct:'Conduct',harassment:'Harassment',policy:'Policy',other:'Other',low:'Low',normal:'Normal',high:'High',urgent:'Urgent',note:'Note',statement:'Statement',interview:'Interview',evidence:'Evidence',finding:'Finding',no_action:'No Action Required',warning:'Warning',disciplinary_action:'Disciplinary Action',performance_action:'Performance Action',mediation:'Mediation',policy_clarification:'Policy Clarification',transfer:'Transfer / Role Change',exit_process:'Historical Exit Outcome'};
  function human(v){return LABELS[v]||String(v||'').replace(/_/g,' ').replace(/\b\w/g,function(x){return x.toUpperCase();});}
  function date(v){if(!v)return '—';var d=new Date(String(v).slice(0,10)+'T00:00:00');return isNaN(d.getTime())?esc(v):d.toLocaleDateString(undefined,{day:'2-digit',month:'short',year:'numeric'});}
  function dt(v){if(!v)return '—';var d=new Date(String(v).replace(' ','T'));return isNaN(d.getTime())?esc(v):d.toLocaleString(undefined,{day:'2-digit',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit'});}
  function initials(n){var p=String(n||'ER').trim().split(/\s+/);return ((p[0]||'E').charAt(0)+(p[1]||'').charAt(0)).toUpperCase();}
  function icons(){if(window.lucide&&typeof window.lucide.createIcons==='function')window.lucide.createIcons();}
  function can(k){return !!state.root&&state.root.dataset[k]==='1';}
  function endpoint(k){return state.root?String(state.root.dataset[k]||''):'';}
  function setBusy(v){state.busy=!!v;if(state.root)state.root.classList.toggle('is-busy',state.busy);}
  function isStrict(c){var s=String(c.confidentiality||'').toLowerCase();return s==='confidential'||s==='strictly_confidential';}
  async function request(url,opt){
    opt=opt||{};
    var cfg={credentials:'same-origin',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}};
    if(opt.method)cfg.method=opt.method;
    if(opt.body!==undefined){cfg.headers['Content-Type']='application/json';cfg.body=JSON.stringify(opt.body);}
    var r=await fetch(url,cfg),t=await r.text(),j={};
    try{j=t?JSON.parse(t):{};}catch(e){throw new Error('The server returned an invalid response.');}
    if(!r.ok||j.success===false)throw new Error(j.message||('Request failed ('+r.status+')'));
    return j.data!==undefined?j.data:j;
  }
  function toast(msg,bad){
    var h=q('.er2-toast-host');
    if(!h){h=document.createElement('div');h.className='er2-toast-host';document.body.appendChild(h);}
    var e=document.createElement('div');e.className='er2-toast'+(bad?' error':'');e.textContent=msg;h.appendChild(e);
    setTimeout(function(){e.remove();},4500);
  }

  /* ---------- Shared building blocks ---------- */
  function hero(icon,kicker,title,copy,actions){
    return '<header class="er2-card er2-hero"><div class="er2-icon"><i data-lucide="'+icon+'"></i></div><div class="er2-grow"><div class="er2-kicker">'+esc(kicker)+'</div><h1>'+esc(title)+'</h1><p>'+esc(copy)+'</p></div>'+(actions?'<div class="er2-actions">'+actions+'</div>':'')+'</header>';
  }
  function kpi(icon,tone,label,value,note){
    return '<div class="er2-card er2-kpi"><span class="er2-icon'+(tone?' er2-tone-'+tone:'')+'"><i data-lucide="'+icon+'"></i></span><span class="er2-grow"><span class="er2-muted">'+esc(label)+'</span><strong>'+esc(value)+'</strong><small>'+esc(note)+'</small></span></div>';
  }
  function miniIcon(icon,tone){return '<span class="er2-mini-icon'+(tone?' er2-tone-'+tone:'')+'"><i data-lucide="'+icon+'"></i></span>';}
  function callout(tone,icon,title,body){
    return '<div class="er2-callout'+(tone?' '+tone:'')+'"><i data-lucide="'+icon+'"></i><div>'+(title?'<strong>'+esc(title)+'</strong>':'')+'<p>'+esc(body)+'</p></div></div>';
  }
  function emptyState(icon,title,copy,extra){
    return '<div class="er2-empty-state">'+miniIcon(icon,'')+'<strong>'+esc(title)+'</strong><span>'+esc(copy||'')+'</span>'+(extra||'')+'</div>';
  }
  function emptyInline(icon,title,copy,extra){
    return '<div class="er2-empty-inline">'+miniIcon(icon,'')+'<strong>'+esc(title)+'</strong>'+(copy?'<span>'+esc(copy)+'</span>':'')+(extra||'')+'</div>';
  }
  function section(icon,tone,title,desc,right,body){
    return '<section class="er2-section"><div class="er2-section-head">'+miniIcon(icon,tone)+'<div class="er2-grow"><h3>'+esc(title)+'</h3>'+(desc?'<p>'+esc(desc)+'</p>':'')+'</div>'+(right||'')+'</div><div class="er2-section-body">'+body+'</div></section>';
  }
  function field(label,control,full){return '<label class="er2-field '+(full?'full':'')+'"><span>'+label+'</span>'+control+'</label>';}
  function fsec(num,title,desc,inner,raw){
    return '<section class="er2-fsec"><div class="er2-fsec-head"><b>'+num+'</b><div><h4>'+esc(title)+'</h4>'+(desc?'<p>'+esc(desc)+'</p>':'')+'</div></div><div class="'+(raw?'er2-fsec-body':'er2-fields')+'">'+inner+'</div></section>';
  }
  function kv(label,value){return '<div class="er2-kv"><span>'+esc(label)+'</span><strong>'+esc(value||'—')+'</strong></div>';}
  function statusChip(s){return '<span class="er2-status '+esc(s)+'">'+esc(human(s))+'</span>';}
  function priorityChip(p){return '<span class="er2-priority '+esc(p)+'">'+esc(human(p))+'</span>';}
  function person(name,sub){
    return '<div class="er2-person"><span class="er2-avatar">'+esc(initials(name))+'</span><span class="er2-person-copy"><strong>'+esc(name||'Not specified')+'</strong><small>'+esc(sub||'')+'</small></span></div>';
  }

  /* ---------- Landing ---------- */
  function isAttention(c){
    return (c.status==='open'||c.status==='on_hold')&&(Number(c.required_open||0)>0||c.priority==='urgent'||c.priority==='high'||!c.case_owner_user_id);
  }
  function currentNext(c){
    var s=String(c.status||'');
    if(s==='on_hold')return {title:'Resume case',meta:'Case is currently on hold'};
    if(s==='open'&&!c.resolution)return {title:'Continue investigation',meta:'Record statements, evidence and findings'};
    if(s==='open'&&c.resolution)return {title:'Resolve case',meta:'Resolution is recorded and ready to finalize'};
    if(s==='resolved'){var r=c.readiness||{};return r.ready?{title:'Close case',meta:'Resolution and required follow-up are complete'}:{title:'Complete follow-up actions',meta:(r.required_open||0)+' required action(s) remaining'};}
    if(s==='closed')return {title:'Case completed',meta:'Historical read-only Employee Relations record'};
    if(s==='cancelled')return {title:'Case cancelled',meta:'No further action is required'};
    return {title:human(s),meta:''};
  }
  function attentionItems(){
    var a=[];
    state.requests.forEach(function(r){a.push({kind:'request',id:r.id,name:r.display_name||'Employee request',sub:r.request_code||'',title:'New ER request',meta:human(r.request_type),owner:'HR intake',tone:'blue',icon:'inbox'});});
    state.rows.forEach(function(c){
      if(!isAttention(c))return;
      var pending=Number(c.required_open||0)>0;
      a.push({kind:'case',id:c.id,name:c.case_number||('ER case #'+c.id),sub:human(c.category_code),title:pending?c.required_open+' required action(s) pending':(!c.case_owner_user_id?'Unassigned case':'Priority case needs review'),meta:c.title,owner:c.owner_name||'Unassigned',tone:(c.priority==='urgent'?'red':'orange'),icon:(c.priority==='urgent'?'triangle-alert':'clock-alert')});
    });
    return a;
  }
  var VIEWS=[['','All Cases'],['open','Open'],['attention','Needs Attention'],['resolved','Resolved'],['closed','Closed'],['on_hold','On Hold']];
  function inView(c,k){
    if(!k)return true;
    if(k==='attention')return isAttention(c);
    return c.status===k;
  }
  function opt(k){return function(v){return '<option value="'+v+'"'+(state.filters[k]===v?' selected':'')+'>'+esc(human(v))+'</option>';};}
  function renderLanding(){
    var open=state.rows.filter(function(x){return x.status==='open'||x.status==='on_hold';}).length,
        res=state.rows.filter(function(x){return x.status==='resolved';}).length,
        closed=state.rows.filter(function(x){return x.status==='closed';}).length,
        att=attentionItems(),visible=att.slice(0,5);
    state.shell.innerHTML=''
      +hero('shield-alert','HRMS / EMPLOYEE RELATIONS','Employee Relations','Workplace concerns, investigations and resolutions in one confidential workspace.',
        '<button type="button" class="er2-btn" data-er2-refresh><i data-lucide="refresh-cw"></i> Refresh</button>'+(can('canIntake')?'<button type="button" class="er2-btn primary" data-er2-new><i data-lucide="plus"></i> New Case</button>':''))
      +'<div class="er2-kpis" aria-label="Employee Relations summary">'
        +kpi('folder-open','','Open cases',open,'Awaiting resolution')
        +kpi('bell-ring','orange','Needs attention',att.length,'Requests and urgent cases')
        +kpi('circle-check','green','Resolved',res,'Follow-up and closure')
        +kpi('archive','blue','Closed',closed,'Completed cases')
      +'</div>'
      +(att.length?'<section class="er2-panel"><div class="er2-panel-head"><div class="er2-panel-title"><h2>Needs Attention</h2><p>Employee requests and cases that need an HR decision or action.</p></div><span class="er2-count">'+att.length+'</span></div><div class="er2-attention-list">'+visible.map(function(x){
          return '<button type="button" class="er2-attention-row" data-er2-attention="'+x.kind+'" data-id="'+x.id+'">'+miniIcon(x.icon,x.tone)+'<span class="er2-attention-person"><strong>'+esc(x.name)+'</strong><small>'+esc(x.sub)+'</small></span><span class="er2-attention-action"><strong>'+esc(x.title)+'</strong><small>'+esc(x.meta)+'</small></span><span class="er2-attention-owner">'+esc(x.owner)+'</span><span class="er2-attention-arrow"><i data-lucide="arrow-right"></i></span></button>';
        }).join('')+'</div></section>':'')
      +'<section class="er2-panel"><div class="er2-panel-head"><div class="er2-panel-title"><h2>Case Register</h2><p>Browse and manage cases within your permitted scope.</p></div><span class="er2-count" data-er2-count>'+filteredRows().length+'</span></div>'
      +'<div class="er2-task-filters" role="tablist" aria-label="Case views">'+VIEWS.map(function(v){
          var n=state.rows.filter(function(r){return inView(r,v[0]);}).length;
          return '<button type="button" class="er2-filter-chip '+(state.filters.status===v[0]?'active':'')+'" data-er2-status-tab="'+v[0]+'" role="tab" aria-selected="'+(state.filters.status===v[0]?'true':'false')+'">'+esc(v[1])+' <span>'+n+'</span></button>';
        }).join('')+'</div>'
      +'<div class="er2-toolbar er2-toolbar-4"><div class="er2-search-wrap"><i data-lucide="search"></i><input class="er2-input" data-er2-filter="q" placeholder="Search case ID, subject or employee" value="'+esc(state.filters.q)+'"></div>'
        +'<select class="er2-select" data-er2-filter="category" aria-label="Filter category"><option value="">All categories</option>'+['workplace_concern','grievance','conduct','harassment','policy','other'].map(opt('category')).join('')+'</select>'
        +'<select class="er2-select" data-er2-filter="priority" aria-label="Filter priority"><option value="">All priorities</option>'+['urgent','high','normal','low'].map(opt('priority')).join('')+'</select>'
        +'<select class="er2-select" data-er2-filter="confidentiality" aria-label="Filter access level"><option value="">All access levels</option>'+['hr_restricted','confidential'].map(opt('confidentiality')).join('')+'</select>'
        +'<button type="button" class="er2-btn small" data-er2-clear><i data-lucide="rotate-ccw"></i>Reset</button></div>'
      +'<div class="er2-table-wrap">'+caseTable()+'</div></section>';
    bindLanding();icons();
  }
  function caseTable(){
    var rows=filteredRows();
    if(!rows.length)return emptyInline('search-x','No cases match the selected filters','Try clearing the filters or changing the search.');
    return '<table class="er2-table"><thead><tr><th>Case / concern</th><th>Employee</th><th>Category</th><th>Priority</th><th>Status</th><th>Case owner</th><th>Updated</th><th><span class="er2-sr">Open</span></th></tr></thead><tbody>'+rows.map(function(c){
      var n=c.subject_name||c.affected_name||'Not specified',sub=[c.subject_designation,c.subject_department].filter(Boolean).join(' · ');
      return '<tr class="er2-row-link" data-er2-case="'+c.id+'" tabindex="0" role="button" aria-label="Open case '+esc(c.case_number||c.id)+'"><td><span class="er2-case-no">'+esc(c.case_number||('#'+c.id))+'</span><strong class="er2-case-subject">'+esc(c.title)+'</strong>'+(isStrict(c)?'<span class="er2-conf-marker"><i data-lucide="lock-keyhole"></i> Confidential</span>':'')+'</td><td>'+person(n,sub)+'</td><td>'+esc(human(c.category_code))+'</td><td>'+priorityChip(c.priority)+'</td><td>'+statusChip(c.status)+'</td><td><span class="er2-owner">'+esc(c.owner_name||'Unassigned')+'</span></td><td>'+esc(date(c.updated_at||c.created_at))+'</td><td><i data-lucide="chevron-right"></i></td></tr>';
    }).join('')+'</tbody></table>';
  }
  function filteredRows(){
    var f=state.filters,qv=f.q.toLowerCase();
    return state.rows.filter(function(c){
      return (!qv||[c.case_number,c.title,c.subject_name,c.affected_name].join(' ').toLowerCase().indexOf(qv)>=0)
        &&inView(c,f.status)
        &&(!f.priority||c.priority===f.priority)
        &&(!f.category||c.category_code===f.category)
        &&(!f.confidentiality||c.confidentiality===f.confidentiality);
    });
  }
  function updateTable(){
    var wrap=q('.er2-table-wrap',state.shell);if(wrap){wrap.innerHTML=caseTable();icons();}
    var n=q('[data-er2-count]',state.shell);if(n)n.textContent=filteredRows().length;
  }
  function bindLanding(){
    var add=q('[data-er2-new]',state.shell);if(add)add.onclick=openNewCase;
    var refreshBtn=q('[data-er2-refresh]',state.shell);if(refreshBtn)refreshBtn.onclick=function(){load();};
    var table=q('.er2-table-wrap',state.shell);
    if(table){
      table.onclick=function(e){var row=e.target.closest('[data-er2-case]');if(row&&table.contains(row))openCase(Number(row.dataset.er2Case));};
      table.onkeydown=function(e){if(e.key==='Enter'||e.key===' '){var row=e.target.closest('[data-er2-case]');if(row){e.preventDefault();openCase(Number(row.dataset.er2Case));}}};
    }
    qa('[data-er2-attention]',state.shell).forEach(function(el){el.onclick=function(){el.dataset.er2Attention==='request'?openRequest(Number(el.dataset.id)):openCase(Number(el.dataset.id));};});
    qa('[data-er2-status-tab]',state.shell).forEach(function(el){el.onclick=function(){
      state.filters.status=el.dataset.er2StatusTab;
      qa('[data-er2-status-tab]',state.shell).forEach(function(x){var on=x===el;x.classList.toggle('active',on);x.setAttribute('aria-selected',on?'true':'false');});
      updateTable();
    };});
    qa('[data-er2-filter]',state.shell).forEach(function(el){var ev=el.tagName==='INPUT'?'input':'change';el.addEventListener(ev,function(){state.filters[el.dataset.er2Filter]=el.value;updateTable();});});
    var clear=q('[data-er2-clear]',state.shell);if(clear)clear.onclick=function(){state.filters={q:'',status:'',priority:'',category:'',confidentiality:''};renderLanding();};
  }
  async function load(){
    setBusy(true);
    try{
      var ps=[request(endpoint('casesUrl'))];if(can('canIntake'))ps.push(request(endpoint('requestsUrl')));
      var all=await Promise.all(ps);
      state.rows=all[0].rows||[];state.requests=all[1]?(all[1].rows||[]):[];
      renderLanding();
      var stored=0;try{stored=Number(sessionStorage.getItem('hrmsErV2OpenCaseId')||0);}catch(ignore){}
      if(stored)await openCase(stored);
    }catch(e){
      state.shell.innerHTML=emptyState('triangle-alert','Unable to load Employee Relations',e.message,'<button type="button" class="er2-btn" data-er2-retry><i data-lucide="refresh-cw"></i> Retry</button>');
      var rb=q('[data-er2-retry]',state.shell);if(rb)rb.onclick=function(){load();};
      icons();
    }finally{setBusy(false);}
  }
  async function openCase(id){
    setBusy(true);
    try{
      var d=await request(endpoint('caseUrl')+'/'+id);state.current=d.case||d;state.tab='overview';
      try{sessionStorage.setItem('hrmsErV2OpenCaseId',String(id));}catch(ignore){}
      renderCase();
    }catch(e){toast(e.message,true);}
    finally{setBusy(false);}
  }

  /* ---------- Case page ---------- */
  /* Three action stages, the same pattern as Exit Management and Inventory Inwards. */
  function lifecycle(c){
    var steps=[{label:'Investigate',note:'Record statements and findings'},{label:'Resolve & Follow Up',note:'Outcome and corrective actions'},{label:'Close Case',note:'Archive as a read-only record'}];
    var s=String(c.status||''),ready=!!(c.readiness&&c.readiness.ready),current=0,doneUpTo=0;
    if(s==='open'||s==='on_hold')current=1;
    else if(s==='resolved')current=ready?3:2;
    else if(s==='closed')doneUpTo=3;
    if(current)doneUpTo=current-1;
    return '<div class="er2-stage">'+steps.map(function(st,i){
      var n=i+1,cls=n<=doneUpTo?'is-done':(n===current?'is-current':'');
      return '<span class="'+cls+'"><b>'+(cls==='is-done'?'<i data-lucide="check"></i>':n)+'</b><em>'+esc(st.label)+'</em><small>'+esc(st.note)+'</small></span>';
    }).join('')+'</div>';
  }
  function caseActions(c){
    var a=[];
    if(c.status==='on_hold'&&can('canInvestigate'))a.push('<button type="button" class="er2-btn" data-er2-action="resume"><i data-lucide="play"></i>Resume</button>');
    if((c.status==='open'||c.status==='resolved')&&can('canInvestigate'))a.push('<button type="button" class="er2-btn" data-er2-action="hold"><i data-lucide="pause"></i>Hold</button>');
    if(c.status!=='closed'&&c.status!=='cancelled'&&can('canIntake'))a.push('<button type="button" class="er2-btn ghost" data-er2-action="cancel">Cancel</button>');
    return a.join('');
  }
  function nextButton(c){
    var rd=c.readiness||{};
    if(c.status==='on_hold'&&can('canInvestigate'))return '<button type="button" class="er2-btn primary" data-er2-action="resume">Resume Case<i data-lucide="arrow-right"></i></button>';
    if(c.status==='open'&&can('canInvestigate')&&!c.resolution)return '<button type="button" class="er2-btn primary" data-er2-add-entry>Record Investigation<i data-lucide="arrow-right"></i></button>';
    if(c.status==='open'&&can('canDecide')&&c.resolution)return '<button type="button" class="er2-btn primary" data-er2-action="resolve">Resolve Case<i data-lucide="arrow-right"></i></button>';
    if(c.status==='resolved'&&can('canDecide'))return '<button type="button" class="er2-btn '+(rd.ready?'primary':'')+'" data-er2-action="close" '+(rd.ready?'':'disabled')+'>Close Case<i data-lucide="arrow-right"></i></button>';
    return '';
  }
  var TAB_META={
    overview:{label:'Overview',icon:'file-text',note:'Case profile'},
    investigation:{label:'Investigation',icon:'search',note:'Journal and findings'},
    people:{label:'People',icon:'users',note:'Involved parties'},
    resolution:{label:'Resolution',icon:'clipboard-check',note:'Outcome and decision'},
    actions:{label:'Follow-up',icon:'list-checks',note:'Corrective actions'},
    documents:{label:'Evidence',icon:'files',note:'Reference records'},
    timeline:{label:'Timeline',icon:'history',note:'Audit trail'}
  };
  function caseKpis(c){
    var actions=c.actions||[],done=actions.filter(function(x){return x.status==='completed'||x.status==='skipped';}).length,requiredOpen=actions.filter(function(x){return Number(x.is_required)&&x.status!=='completed'&&x.status!=='skipped';}).length;
    var high=c.priority==='high'||c.priority==='urgent';
    return '<div class="er2-kpis" aria-label="Case summary">'
      +kpi('flag',high?'orange':'neutral','Priority',human(c.priority||'normal'),human(c.category_code))
      +kpi('users','','People involved',(c.people||[]).length,'Recorded on this case')
      +kpi('notebook-pen','blue','Investigation entries',(c.entries||[]).length,(c.resolution?'Resolution recorded':'No resolution yet'))
      +kpi('list-checks','green','Follow-up actions',actions.length?done+' / '+actions.length:'—',actions.length?(requiredOpen?requiredOpen+' required open':'No required work open'):'None needed so far')
      +'</div>';
  }
  function renderCase(){
    var c=state.current,n=currentNext(c),cc=String(c.confidentiality||'hr_restricted'),strict=isStrict(c);
    var subject=c.subject_name||c.affected_name||'';
    state.shell.innerHTML=''
      +'<div class="er2-card er2-case-header"><div class="er2-case-top"><div class="er2-case-identity"><span class="er2-case-avatar">'+esc(initials(subject||c.title))+'</span><div class="er2-case-copy"><div class="er2-kicker">EMPLOYEE RELATIONS / CASES</div><div class="er2-case-title-line"><h1>'+esc(c.title)+'</h1>'+statusChip(c.status)+'</div><p>'+esc(subject?('Concerning '+subject):'No subject employee recorded')+'</p><div class="er2-case-meta"><span><i data-lucide="hash"></i>'+esc(c.case_number||('#'+c.id))+'</span><span><i data-lucide="tag"></i>'+esc(human(c.category_code))+'</span><span><i data-lucide="user-round"></i>'+esc(c.owner_name?('Owner '+c.owner_name):'Unassigned')+'</span><span><i data-lucide="calendar-days"></i>Opened '+esc(date(c.opened_at||c.created_at))+'</span><span><i data-lucide="'+(strict?'lock-keyhole':'shield-check')+'"></i>'+esc(human(cc))+'</span></div></div></div><div class="er2-actions">'+caseActions(c)+'<button type="button" class="er2-btn" data-er2-back><i data-lucide="arrow-left"></i> All Cases</button></div></div>'+lifecycle(c)+'</div>'
      +caseKpis(c)
      +'<section class="er2-next">'+miniIcon(nextButton(c)?'flag':'info',nextButton(c)?'blue':'')+'<div><small>NEXT ACTION</small><strong>'+esc(n.title)+'</strong><p>'+esc(n.meta||'')+'</p></div><span class="er2-next-side">'+priorityChip(c.priority)+'</span>'+nextButton(c)+'</section>'
      +'<div class="er2-card er2-tabs" role="tablist">'+Object.keys(TAB_META).map(function(t){
          var m=TAB_META[t],on=state.tab===t;
          return '<button type="button" class="er2-tab '+(on?'active':'')+'" data-er2-tab="'+t+'" role="tab" aria-selected="'+(on?'true':'false')+'"><span class="er2-tab-icon"><i data-lucide="'+m.icon+'"></i></span><span class="er2-tab-copy"><strong>'+esc(m.label)+'</strong><small>'+esc(m.note)+'</small></span></button>';
        }).join('')+'</div>'
      +'<div data-er2-tab-body>'+tabBody(c)+'</div>';
    bindCase();icons();
  }
  function tabBody(c){
    if(state.tab==='overview')return overview(c);
    if(state.tab==='investigation')return investigation(c);
    if(state.tab==='people')return peopleTab(c);
    if(state.tab==='resolution')return resolution(c);
    if(state.tab==='actions')return actionsTab(c);
    if(state.tab==='documents')return documentsTab(c);
    return timeline(c);
  }
  function readinessPanel(c){
    var rd=c.readiness||{},r=c.resolution||{},actions=c.actions||[],requiredOpen=Number(rd.required_open||0);
    var requiredTotal=actions.filter(function(x){return Number(x.is_required);}).length,requiredDone=Math.max(0,requiredTotal-requiredOpen);
    var checks=[
      {ok:!!r.id,label:r.id?'Resolution recorded':'Record the formal resolution'},
      {ok:requiredOpen===0,label:requiredOpen===0?'All required follow-up actions complete':requiredOpen+' required follow-up action'+(requiredOpen===1?'':'s')+' remaining'},
      {ok:c.status==='resolved'||c.status==='closed',label:(c.status==='resolved'||c.status==='closed')?'Case marked resolved':'Mark the case resolved'}
    ];
    var ready=!!rd.ready&&c.status==='resolved';
    var note=c.status==='closed'?'This case is closed and read-only.':(ready?'Ready to close. Closing makes this case a read-only historical record.':'Close Case becomes available only when every check passes.');
    var noteIcon=ready?'circle-check':(c.status==='closed'?'lock':'info');
    return '<div class="er2-readiness"><div class="er2-readiness-top"><strong>'+requiredDone+' / '+requiredTotal+'</strong><span>required actions complete</span>'+statusChip(c.status)+'</div><div class="er2-progress-bar"><span style="width:'+(requiredTotal?Math.round(requiredDone/requiredTotal*100):(r.id?100:0))+'%"></span></div><div class="er2-checks">'+checks.map(function(x){return '<div class="er2-check '+(x.ok?'good':'bad')+'"><i data-lucide="'+(x.ok?'circle-check':'circle-alert')+'"></i><span>'+esc(x.label)+'</span></div>';}).join('')+'</div>'+callout(ready?'success':'',noteIcon,'',note)+'</div>';
  }
  function overview(c){
    var src=c.source_request||{},ex=c.linked_exit||{};
    var facts='<section class="er2-section"><div class="er2-section-head">'+miniIcon('file-text','')+'<div class="er2-grow"><h3>Case Details</h3><p>Who reported, who is affected and who owns the case.</p></div></div><div class="er2-facts">'
      +kv('Category',human(c.category_code))+kv('Priority',human(c.priority))+kv('Access level',human(c.confidentiality||'hr_restricted'))+kv('Opened',date(c.opened_at||c.created_at))
      +kv('Reported by',c.reporter_name||'Not specified')+kv('Subject',c.subject_name||'Not specified')+kv('Affected employee',c.affected_name||'Not specified')+kv('Case owner',c.owner_name||'Unassigned')
      +'</div></section>';
    var desc=section('message-square-text','blue','Concern Description','The concern as recorded when the case was opened.','','<div class="er2-copy-block">'+esc(c.description||c.summary||'No description available.')+'</div>');
    var source=section(src.id?'inbox':'user-round-cog',src.id?'orange':'','Case Source',src.id?'This case entered from the employee Requests page.':'Opened directly by HR.',src.id?'<span class="er2-source-pill">Requests</span>':'',
      '<div class="er2-kv-grid">'+(src.id?kv('Request',src.request_code||('#'+src.id))+kv('Submitted',dt(src.created_at)):kv('Created by',c.created_by_name||'HR')+kv('Opened',date(c.opened_at||c.created_at)))+'</div>'+(ex.id?'<div style="margin-top:12px"><button type="button" class="er2-btn" data-er2-open-exit="'+ex.id+'"><i data-lucide="external-link"></i> Open related Exit</button></div>':''));
    var addPerson=(can('canInvestigate')&&c.status==='open')?'<button type="button" class="er2-btn small" data-er2-add-person><i data-lucide="plus"></i>Add</button>':'';
    var people=section('users','green','People Involved',(c.people||[]).length+' recorded on this case.',addPerson,peopleRows((c.people||[]).slice(0,4))+((c.people||[]).length>4?'<div class="er2-side-foot">Showing 4 of '+(c.people||[]).length+'. Open the People tab for everyone.</div>':''));
    var ready=section('shield-check','green','Case Readiness','Calculated from the resolution and required actions.','',readinessPanel(c));
    return facts+'<div class="er2-grid"><div>'+desc+source+'</div><div>'+people+ready+'</div></div>';
  }
  function peopleRows(rows){
    if(!rows.length)return emptyInline('users','No additional people recorded','Add witnesses, managers or other involved employees.');
    return '<div class="er2-rows">'+rows.map(function(p){
      return '<div class="er2-row"><span class="er2-avatar">'+esc(initials(p.employee_name||p.person_name))+'</span><span class="er2-row-copy"><strong>'+esc(p.employee_name||p.person_name||'Person')+'</strong><small>'+esc(p.notes||'No notes recorded')+'</small></span><span class="er2-source-pill">'+esc(human(p.relationship))+'</span></div>';
    }).join('')+'</div>';
  }
  function peopleTab(c){
    var add=(can('canInvestigate')&&c.status==='open')?'<button type="button" class="er2-btn primary small" data-er2-add-person><i data-lucide="plus"></i>Add Person</button>':'';
    return section('users','green','People Involved','Reporters, concerned employees, managers and witnesses.',add,peopleRows(c.people||[]));
  }
  var ENTRY_ICONS={note:'sticky-note',statement:'message-square-text',interview:'users',evidence:'file-search',finding:'clipboard-check'};
  function investigation(c){
    var rows=c.entries||[];
    var add=(can('canInvestigate')&&c.status==='open')?'<button type="button" class="er2-btn primary small" data-er2-add-entry><i data-lucide="plus"></i>Add Entry</button>':'';
    var body=rows.length?'<div class="er2-feed">'+rows.map(function(e){
      return '<article class="er2-feed-item">'+miniIcon(ENTRY_ICONS[e.entry_type]||'file-text','blue')+'<div class="er2-feed-body"><div class="er2-feed-meta"><span class="er2-entry-type">'+esc(human(e.entry_type))+'</span><time>'+esc(dt(e.created_at))+'</time></div><strong>'+esc(e.title)+'</strong>'+(e.body_text?'<p>'+esc(e.body_text)+'</p>':'')+(e.reference_code?'<span class="er2-evidence-ref"><i data-lucide="paperclip"></i> Reference: '+esc(e.reference_code)+'</span>':'')+'<small>Recorded by '+esc(e.created_by_name||'HR')+'</small></div></article>';
    }).join('')+'</div>':emptyInline('clipboard-list','No investigation entries yet','Record a note, interview, statement or finding to begin.');
    return section('search','blue','Investigation Journal','Chronological notes, interviews, statements, references and findings.',add,body);
  }
  function resolution(c){
    var r=c.resolution||{};
    var edit=(can('canDecide')&&c.status==='open')?'<button type="button" class="er2-btn primary small" data-er2-resolution><i data-lucide="clipboard-check"></i>'+(r.id?'Edit Resolution':'Record Resolution')+'</button>':'';
    var body=r.id
      ?'<div class="er2-decision"><i data-lucide="circle-check"></i><div><span>Recorded outcome</span><strong>'+esc(human(r.outcome_code))+'</strong></div></div><div class="er2-copy-block" style="margin-top:12px">'+esc(r.summary||'No decision notes recorded.')+'</div><div class="er2-kv-grid" style="margin-top:12px">'+kv('Decided by',r.decided_by_name||'HR')+kv('Case status',human(c.status))+'</div>'
      :emptyInline('clipboard-check','No resolution recorded','Complete the investigation, then record the formal HR outcome.');
    return '<div class="er2-grid"><div>'+section('clipboard-check','green','Resolution & Decision','Formal outcome and rationale recorded by HR.',edit,body)+'</div><div>'+section('shield-check','green','Closure Readiness','Follow-up actions are managed in their own tab.','',readinessPanel(c))+'</div></div>';
  }
  function actionsTab(c){
    var a=c.actions||[];
    var add=(can('canDecide')&&c.status!=='closed'&&c.status!=='cancelled')?'<button type="button" class="er2-btn primary small" data-er2-add-action><i data-lucide="plus"></i>Add Action</button>':'';
    var editable=state.current&&['closed','cancelled'].indexOf(state.current.status)===-1&&(can('canInvestigate')||can('canDecide'));
    var body=a.length?'<div class="er2-rows">'+a.map(function(x){
      var done=x.status==='completed',tag=editable?'button type="button"':'div',end=editable?'button':'div';
      return '<'+tag+' class="er2-row"'+(editable?' data-er2-action-row="'+x.id+'"':'')+'>'+miniIcon(done?'check-check':'clipboard-check',done?'green':'')+'<span class="er2-row-copy"><strong>'+esc(x.title)+'</strong><small>'+esc((x.owner_name||'Unassigned')+(x.due_date?' · Due '+date(x.due_date):'')+(Number(x.is_required)?' · Required':' · Optional'))+'</small></span>'+statusChip(x.status)+'</'+end+'>';
    }).join('')+'</div>':emptyInline('list-checks','No follow-up actions','Actions are only needed when the resolution requires them.');
    return section('list-checks','orange','Follow-up Actions','Assigned corrective work, deadlines and completion status.',add,body);
  }
  function documentsTab(c){
    var rows=(c.entries||[]).filter(function(x){return x.reference_code||x.document_id;});
    var add=(can('canInvestigate')&&c.status==='open')?'<button type="button" class="er2-btn small" data-er2-add-entry><i data-lucide="plus"></i>Record Reference</button>':'';
    var body=rows.length?'<div class="er2-rows">'+rows.map(function(x){
      return '<div class="er2-row">'+miniIcon('file-text','blue')+'<span class="er2-row-copy"><strong>'+esc(x.title)+'</strong><small>'+esc((x.reference_code||x.document_id)+' · '+date(x.created_at))+'</small></span><span class="er2-entry-type">'+esc(human(x.entry_type))+'</span></div>';
    }).join('')+'</div>':emptyInline('file-search','No evidence references recorded','Add an investigation entry and provide a secure document ID or reference.');
    return section('files','blue','Evidence References','Recorded reference IDs only — this is not a document-upload area.',add,body);
  }
  function timeline(c){
    var rows=c.activity||[];
    if(!rows.length)return emptyState('history','No activity recorded yet','Case actions will appear here as they happen.');
    return section('history','blue','Timeline','Audited events for this case.','','<div class="er2-timeline">'+rows.map(function(a){
      return '<div class="er2-timeline-item"><span class="er2-timeline-dot"><i data-lucide="activity"></i></span><span class="er2-timeline-copy"><strong>'+esc(a.title)+'</strong><p>'+esc(a.description||'')+'</p><time>'+esc((a.actor_name||'System')+' · '+dt(a.created_at))+'</time></span></div>';
    }).join('')+'</div>');
  }
  function bindCase(){
    q('[data-er2-back]',state.shell).onclick=function(){state.current=null;try{sessionStorage.removeItem('hrmsErV2OpenCaseId');}catch(ignore){}renderLanding();};
    qa('[data-er2-tab]',state.shell).forEach(function(b){b.onclick=function(){
      state.tab=b.dataset.er2Tab;
      q('[data-er2-tab-body]',state.shell).innerHTML=tabBody(state.current);
      qa('[data-er2-tab]',state.shell).forEach(function(x){var on=x.dataset.er2Tab===state.tab;x.classList.toggle('active',on);x.setAttribute('aria-selected',on?'true':'false');});
      bindTab();icons();
    };});
    qa('[data-er2-action]',state.shell).forEach(function(b){b.onclick=function(){handleCaseAction(b.dataset.er2Action);};});
    bindTab();
  }
  function bindTab(){
    qa('[data-er2-add-entry]',state.shell).forEach(function(b){b.onclick=openEntry;});
    qa('[data-er2-add-person]',state.shell).forEach(function(b){b.onclick=openPerson;});
    var r=q('[data-er2-resolution]',state.shell);if(r)r.onclick=openResolution;
    var a=q('[data-er2-add-action]',state.shell);if(a)a.onclick=openAction;
    qa('[data-er2-action-row]',state.shell).forEach(function(x){x.onclick=function(){openActionUpdate(Number(x.dataset.er2ActionRow));};});
    qa('[data-er2-open-exit]',state.shell).forEach(function(btn){btn.onclick=function(e){e.stopPropagation();openLinkedExit(Number(btn.dataset.er2OpenExit));};});
  }
  function openLinkedExit(exitId){
    if(!exitId)return;
    try{sessionStorage.setItem('hrmsExitV2OpenCaseId',String(exitId));}catch(ignore){}
    var hash=endpoint('exitPageHash')||'exit-management-v2';
    if(window.HRMS_ADMIN&&typeof window.HRMS_ADMIN.navigate==='function')window.HRMS_ADMIN.navigate(hash);else window.location.hash=hash;
  }

  /* ---------- Drawers ---------- */
  function openDrawer(title,sub,body,foot,eyebrow){
    var d=q('[data-er2-drawer]'),o=q('[data-er2-overlay]');
    q('[data-er2-drawer-title]').textContent=title;
    q('[data-er2-drawer-subtitle]').textContent=sub||'';
    q('[data-er2-drawer-eyebrow]').textContent=eyebrow||'Employee Relations';
    q('[data-er2-drawer-body]').innerHTML=body||'';
    q('[data-er2-drawer-foot]').innerHTML=foot||'';
    o.hidden=false;d.classList.add('open');d.setAttribute('aria-hidden','false');
    q('[data-er2-drawer-body]').scrollTop=0;icons();
    var first=q('input:not([type=hidden]),select,textarea',q('[data-er2-drawer-body]'));if(first)first.focus();
  }
  function closeDrawer(){q('[data-er2-overlay]').hidden=true;var d=q('[data-er2-drawer]');d.classList.remove('open');d.setAttribute('aria-hidden','true');}
  var CATEGORY_OPTIONS='<option value="workplace_concern">Workplace Concern</option><option value="grievance">Grievance</option><option value="conduct">Conduct</option><option value="harassment">Harassment</option><option value="policy">Policy</option><option value="other">Other</option>';
  function personSearchBlock(){
    return field('Employee','<div class="er2-search-wrap"><i data-lucide="search"></i><input class="er2-input" data-er2-person-search placeholder="Search employee by name or code" autocomplete="off"></div>',true)
      +'<div class="er2-employee-search-results is-wide" data-er2-person-results hidden></div>';
  }
  function openNewCase(){
    state.selectedPerson=null;
    var body='<div class="er2-form">'
      +fsec(1,'Concern','A short, factual summary of what was raised.',
        field('Case title <b>*</b>','<input class="er2-input" data-f="title" placeholder="Short, factual case title">',true)
        +field('Category','<select class="er2-select" data-f="category">'+CATEGORY_OPTIONS+'</select>')
        +field('Priority','<select class="er2-select" data-f="priority"><option value="normal">Normal</option><option value="high">High</option><option value="urgent">Urgent</option><option value="low">Low</option></select>'))
      +fsec(2,'Access and employee','Who can see the case and who it concerns.',
        field('Access level','<select class="er2-select" data-f="confidentiality"><option value="hr_restricted">HR Restricted (standard)</option>'+(can('canConfidential')?'<option value="confidential">Confidential (restricted permission)</option>':'')+'</select>',true)
        +personSearchBlock())
      +fsec(3,'Description','Recorded on the case and in the audit trail.',
        field('Description <b>*</b>','<textarea class="er2-textarea" rows="5" data-f="description" placeholder="Record the workplace concern factually"></textarea>',true))
      +callout('','info','','Opening a case does not add workflow stages. Investigation, resolution and follow-up all happen inside the case.')
      +'</div>';
    openDrawer('New Employee Relations Case','Open a confidential HR case.',body,'<button type="button" class="er2-btn" data-er2-cancel>Cancel</button><button type="button" class="er2-btn primary" data-er2-save-new><i data-lucide="arrow-right"></i>Open Case</button>','New Case');
    q('[data-er2-cancel]').onclick=closeDrawer;q('[data-er2-save-new]').onclick=saveNewCase;bindPersonSearch();
  }
  function bindPersonSearch(){
    var inp=q('[data-er2-person-search]');if(!inp)return;var timer;
    inp.oninput=function(){
      clearTimeout(timer);
      timer=setTimeout(async function(){
        try{
          var d=await request(endpoint('peopleUrl')+'?q='+encodeURIComponent(inp.value));state.people=d.rows||[];
          var box=q('[data-er2-person-results]');box.hidden=false;
          box.innerHTML=state.people.length?state.people.map(function(p){
            return '<button type="button" class="er2-employee-option'+(state.selectedPerson&&Number(state.selectedPerson.id)===Number(p.id)?' selected':'')+'" data-person="'+p.id+'"><span><strong>'+esc(p.display_name)+'</strong><small>'+esc([p.employee_code,p.designation_name,p.department_name].filter(Boolean).join(' · '))+'</small></span></button>';
          }).join(''):'<div class="er2-empty-inline"><strong>No employees found</strong></div>';
          qa('[data-person]',box).forEach(function(b){b.onclick=function(){
            state.selectedPerson=state.people.find(function(p){return Number(p.id)===Number(b.dataset.person);});
            inp.value=state.selectedPerson?state.selectedPerson.display_name:'';box.hidden=true;
          };});
        }catch(e){toast(e.message,true);}
      },250);
    };
  }
  async function saveNewCase(){
    var body={title:q('[data-f="title"]').value,category_code:q('[data-f="category"]').value,priority:q('[data-f="priority"]').value,confidentiality:q('[data-f="confidentiality"]').value,description:q('[data-f="description"]').value,subject_user_id:state.selectedPerson?Number(state.selectedPerson.id):0,affected_user_id:state.selectedPerson?Number(state.selectedPerson.id):0};
    try{setBusy(true);var d=await request(endpoint('createUrl'),{method:'POST',body:body});closeDrawer();toast('Employee Relations case opened.');await refresh();openCase(Number((d.case||{}).id));}
    catch(e){toast(e.message,true);}
    finally{setBusy(false);}
  }
  async function openRequest(id){
    try{
      var d=await request(endpoint('requestUrl')+'/'+id),r=d.request||d;
      var body='<div class="er2-form"><div class="er2-request-hero"><span class="er2-avatar">'+esc(initials(r.display_name))+'</span><div class="er2-grow"><h3>'+esc(r.display_name||'Employee')+'</h3><p>'+esc([r.designation_name,r.department_name].filter(Boolean).join(' · ')||r.employee_code||'')+'</p></div><span class="er2-source-pill">Requests</span></div>'
        +fsec(1,'Request details','What the employee submitted.','<div class="er2-kv-grid">'+kv('Request',r.request_code||('#'+id))+kv('Type',human(r.request_type))+kv('Submitted',dt(r.created_at))+kv('Status',human(r.status||'submitted'))+'</div>',true)
        +fsec(2,'Concern','In the employee\'s own words.','<p class="er2-reason">'+esc(r.description||r.title||'No description provided.')+'</p>',true)
        +callout('','info','','Taking this request into Employee Relations opens a confidential case for HR. It does not decide the concern.')+'</div>';
      openDrawer('Review Employee Request',r.request_code||'',body,'<button type="button" class="er2-btn danger ghost" data-r-reject>Close Request</button><button type="button" class="er2-btn" data-r-return>Return for Info</button><button type="button" class="er2-btn primary" data-r-take><i data-lucide="arrow-right"></i>Take into ER</button>','Request Intake');
      q('[data-r-take]').onclick=function(){requestAction(id,'take','');};
      q('[data-r-return]').onclick=function(){closeDrawer();confirmBox('Return for information','Tell the employee what additional information is needed.',true,function(reason){requestAction(id,'return',reason);},'Return Request');};
      q('[data-r-reject]').onclick=function(){closeDrawer();confirmBox('Close request','Close this intake without creating an Employee Relations case.',true,function(reason){requestAction(id,'reject',reason);},'Close Request');};
    }catch(e){toast(e.message,true);}
  }
  async function requestAction(id,a,reason){
    try{
      setBusy(true);
      var d=await request(endpoint('requestUrl')+'/'+id+'/'+a,{method:'POST',body:{reason:reason,note:reason}});
      closeDrawer();closeConfirm();await refresh();
      if(a==='take'&&d.case_id)openCase(Number(d.case_id));else renderLanding();
      toast(a==='take'?'Request taken into Employee Relations.':'Request updated.');
    }catch(e){toast(e.message,true);}
    finally{setBusy(false);}
  }
  function openEntry(){
    var body='<div class="er2-form">'
      +fsec(1,'Entry','What kind of record this is and who may see it.',
        field('Entry type','<select class="er2-select" data-f="entry_type"><option value="note">Note</option><option value="statement">Statement</option><option value="interview">Interview</option><option value="evidence">Evidence Reference</option><option value="finding">Finding</option></select>')
        +field('Access level','<select class="er2-select" data-f="entry_confidentiality"><option value="hr_restricted">HR Restricted</option>'+(can('canConfidential')?'<option value="confidential">Confidential</option>':'')+'</select>')
        +field('Title <b>*</b>','<input class="er2-input" data-f="entry_title">',true))
      +fsec(2,'Details','The substance of the entry and any reference.',
        field('Details','<textarea class="er2-textarea" rows="6" data-f="entry_body"></textarea>',true)
        +field('Document / reference ID','<input class="er2-input" data-f="entry_ref" placeholder="Optional document ID or reference">',true))
      +'</div>';
    openDrawer('Add Investigation Entry','Keep investigation work inside the case.',body,'<button type="button" class="er2-btn" data-er2-cancel>Cancel</button><button type="button" class="er2-btn primary" data-er2-save-entry><i data-lucide="save"></i>Save Entry</button>','Investigation');
    q('[data-er2-cancel]').onclick=closeDrawer;
    q('[data-er2-save-entry]').onclick=async function(){
      try{
        await request(endpoint('caseUrl')+'/'+state.current.id+'/entries',{method:'POST',body:{entry_type:q('[data-f="entry_type"]').value,confidentiality:q('[data-f="entry_confidentiality"]').value,title:q('[data-f="entry_title"]').value,body_text:q('[data-f="entry_body"]').value,reference_code:q('[data-f="entry_ref"]').value}});
        closeDrawer();await reloadCurrent();toast('Investigation entry saved.');
      }catch(e){toast(e.message,true);}
    };
  }
  function openPerson(){
    state.selectedPerson=null;
    var body='<div class="er2-form">'
      +fsec(1,'Person','Who they are and how they relate to the case.',
        field('Relationship','<select class="er2-select" data-f="relationship"><option value="witness">Witness</option><option value="manager">Manager</option><option value="subject">Subject</option><option value="affected">Affected Employee</option><option value="other">Other</option></select>',true)
        +personSearchBlock())
      +fsec(2,'Notes','Optional context about their involvement.',field('Notes','<textarea class="er2-textarea" rows="4" data-f="person_notes"></textarea>',true))
      +'</div>';
    openDrawer('Add Person','Add a witness, manager or other involved person.',body,'<button type="button" class="er2-btn" data-er2-cancel>Cancel</button><button type="button" class="er2-btn primary" data-er2-save-person><i data-lucide="user-plus"></i>Add Person</button>','People');
    q('[data-er2-cancel]').onclick=closeDrawer;bindPersonSearch();
    q('[data-er2-save-person]').onclick=async function(){
      if(!state.selectedPerson){toast('Select an employee.',true);return;}
      try{
        await request(endpoint('caseUrl')+'/'+state.current.id+'/people',{method:'POST',body:{relationship:q('[data-f="relationship"]').value,employee_id:Number(state.selectedPerson.id),notes:q('[data-f="person_notes"]').value}});
        closeDrawer();await reloadCurrent();toast('Person added.');
      }catch(e){toast(e.message,true);}
    };
  }
  function openResolution(){
    var r=state.current.resolution||{};
    var body='<div class="er2-form">'
      +fsec(1,'Outcome','The formal HR outcome of this case.',
        field('Outcome <b>*</b>','<select class="er2-select" data-f="outcome">'+['no_action','warning','disciplinary_action','performance_action','mediation','policy_clarification','transfer','other'].map(function(x){return '<option value="'+x+'"'+(r.outcome_code===x?' selected':'')+'>'+human(x)+'</option>';}).join('')+'</select>',true))
      +fsec(2,'Rationale','Why this outcome was reached.',
        field('Resolution summary <b>*</b>','<textarea class="er2-textarea" rows="6" data-f="resolution_summary">'+esc(r.summary||'')+'</textarea>',true)
        +field('Internal notes','<textarea class="er2-textarea" rows="4" data-f="resolution_notes">'+esc(r.notes||'')+'</textarea>',true))
      +callout('','info','','The outcome is part of the case, not another workflow stage. Resolve the case afterwards to start follow-up.')
      +'</div>';
    openDrawer('Record Resolution','Capture the outcome and the reasoning behind it.',body,'<button type="button" class="er2-btn" data-er2-cancel>Cancel</button><button type="button" class="er2-btn primary" data-er2-save-resolution><i data-lucide="save"></i>Save Resolution</button>','Resolution');
    q('[data-er2-cancel]').onclick=closeDrawer;
    q('[data-er2-save-resolution]').onclick=async function(){
      try{
        await request(endpoint('caseUrl')+'/'+state.current.id+'/resolution',{method:'POST',body:{outcome_code:q('[data-f="outcome"]').value,summary:q('[data-f="resolution_summary"]').value,notes:q('[data-f="resolution_notes"]').value}});
        closeDrawer();await reloadCurrent();state.tab='resolution';renderCase();toast('Resolution saved.');
      }catch(e){toast(e.message,true);}
    };
  }
  function openAction(){
    var body='<div class="er2-form">'
      +fsec(1,'Action','What needs to happen.',
        field('Action <b>*</b>','<input class="er2-input" data-f="action_title">',true)
        +field('Description','<textarea class="er2-textarea" rows="4" data-f="action_desc"></textarea>',true))
      +fsec(2,'Schedule','When it is due and whether it blocks closure.',
        field('Due date','<input type="date" class="er2-input" data-f="action_due">')
        +field('Required?','<select class="er2-select" data-f="action_required"><option value="1">Required</option><option value="0">Optional</option></select>'))
      +'</div>';
    openDrawer('Add Follow-up Action','Only create actions that HR genuinely needs to track.',body,'<button type="button" class="er2-btn" data-er2-cancel>Cancel</button><button type="button" class="er2-btn primary" data-er2-save-action><i data-lucide="plus"></i>Add Action</button>','Follow-up');
    q('[data-er2-cancel]').onclick=closeDrawer;
    q('[data-er2-save-action]').onclick=async function(){
      try{
        await request(endpoint('caseUrl')+'/'+state.current.id+'/actions',{method:'POST',body:{title:q('[data-f="action_title"]').value,description:q('[data-f="action_desc"]').value,due_date:q('[data-f="action_due"]').value,is_required:q('[data-f="action_required"]').value==='1'}});
        closeDrawer();await reloadCurrent();state.tab='actions';renderCase();toast('Follow-up action added.');
      }catch(e){toast(e.message,true);}
    };
  }
  function openActionUpdate(id){
    var a=(state.current.actions||[]).find(function(x){return Number(x.id)===id;});if(!a)return;
    var body='<div class="er2-form">'
      +fsec(1,'Action','The corrective work being tracked.','<div class="er2-kv-grid">'+kv('Action',a.title)+kv('Owner',a.owner_name||'Unassigned')+kv('Due',date(a.due_date))+kv('Requirement',Number(a.is_required)?'Required':'Optional')+'</div>'+(a.description?'<p class="er2-reason" style="margin-top:4px">'+esc(a.description)+'</p>':''),true)
      +fsec(2,'Status','Update progress and leave a note.',
        field('Status','<select class="er2-select" data-f="action_status">'+['pending','in_progress','blocked','completed'].map(function(x){return '<option value="'+x+'"'+(a.status===x?' selected':'')+'>'+human(x)+'</option>';}).join('')+(Number(a.is_required)?'':'<option value="skipped"'+(a.status==='skipped'?' selected':'')+'>Skipped</option>')+'</select>',true)
        +field('Completion / status note','<textarea class="er2-textarea" rows="4" data-f="action_note">'+esc(a.completion_note||'')+'</textarea>',true))
      +'</div>';
    openDrawer('Follow-up Action',a.title,body,'<button type="button" class="er2-btn" data-er2-cancel>Cancel</button><button type="button" class="er2-btn primary" data-er2-update-action><i data-lucide="save"></i>Save</button>','Action');
    q('[data-er2-cancel]').onclick=closeDrawer;
    q('[data-er2-update-action]').onclick=async function(){
      try{
        await request(endpoint('actionUrl')+'/'+id+'/update',{method:'POST',body:{status:q('[data-f="action_status"]').value,completion_note:q('[data-f="action_note"]').value}});
        closeDrawer();await reloadCurrent();state.tab='actions';renderCase();toast('Action updated.');
      }catch(e){toast(e.message,true);}
    };
  }

  /* ---------- Case actions and confirmation ---------- */
  function handleCaseAction(a){
    if(a==='resume'){performCaseAction(a,'');return;}
    var configs={
      hold:['Put case on hold','Add the reason this case is temporarily paused.',true,'Put On Hold'],
      cancel:['Cancel case','Cancel this Employee Relations case. This is recorded in the timeline.',true,'Cancel Case'],
      resolve:['Resolve case','Mark the HR outcome as resolved. Follow-up actions may still continue before closure.',false,'Resolve Case'],
      close:['Close case','Close this case and make it a historical, read-only record.',false,'Close Case']
    };
    var c=configs[a];if(!c)return;
    confirmBox(c[0],c[1],c[2],function(reason){performCaseAction(a,reason);},c[3]);
  }
  async function performCaseAction(a,reason){
    try{
      setBusy(true);
      await request(endpoint('caseUrl')+'/'+state.current.id+'/'+a,{method:'POST',body:{reason:reason}});
      closeConfirm();await reloadCurrent();toast(human(a)+' completed.');
    }catch(e){toast(e.message,true);}
    finally{setBusy(false);}
  }
  function confirmBox(title,copy,needsReason,fn,label){
    state.confirmAction=fn;
    var m=q('[data-er2-confirm]');
    q('[data-er2-confirm-title]').textContent=title;
    q('[data-er2-confirm-copy]').textContent=copy;
    q('[data-er2-confirm-reason-wrap]').hidden=!needsReason;
    q('[data-er2-confirm-reason]').value='';
    var ok=q('[data-er2-confirm-ok]');ok.textContent=label||'Confirm';
    var destructive=/^(cancel|close request|return|put on hold)/i.test(label||'');
    ok.className='er2-btn '+(destructive?'danger':'primary');
    var mi=q('.er2-modal-icon');if(mi)mi.className='er2-modal-icon '+(destructive?'er2-tone-red':'er2-tone-blue');
    m.hidden=false;icons();
    if(needsReason)q('[data-er2-confirm-reason]').focus();else ok.focus();
  }
  function closeConfirm(){q('[data-er2-confirm]').hidden=true;state.confirmAction=null;}
  async function reloadCurrent(){
    if(!state.current)return;
    var d=await request(endpoint('caseUrl')+'/'+state.current.id);state.current=d.case||d;renderCase();
  }
  async function refresh(){
    var ps=[request(endpoint('casesUrl'))];if(can('canIntake'))ps.push(request(endpoint('requestsUrl')));
    var all=await Promise.all(ps);state.rows=all[0].rows||[];state.requests=all[1]?(all[1].rows||[]):[];
  }
  function bindGlobal(){
    q('[data-er2-drawer-close]').onclick=closeDrawer;
    q('[data-er2-overlay]').onclick=closeDrawer;
    q('[data-er2-confirm-cancel]').onclick=closeConfirm;
    q('[data-er2-confirm-ok]').onclick=function(){
      if(!state.confirmAction)return;
      var reason=q('[data-er2-confirm-reason]').value;
      if(!q('[data-er2-confirm-reason-wrap]').hidden&&!reason.trim()){toast('Reason is required.',true);return;}
      var fn=state.confirmAction;fn(reason);
    };
    if(!API._documentWired){
      API._documentWired=true;
      document.addEventListener('keydown',function(e){
        if(e.key!=='Escape'||!state.root||!state.root.isConnected)return;
        var modal=q('[data-er2-confirm]',state.root);if(modal&&!modal.hidden){closeConfirm();return;}
        var d=q('[data-er2-drawer]',state.root);if(d&&d.classList.contains('open'))closeDrawer();
      });
    }
  }
  API.init=function(){
    state.root=q('[data-er2-page]');if(!state.root)return;
    state.shell=q('[data-er2-shell]',state.root);
    state.rows=[];state.requests=[];state.current=null;state.tab='overview';
    state.filters={q:'',status:'',priority:'',category:'',confidentiality:''};
    bindGlobal();
    /* Use the shared HRMS route loader instead of a page-specific loading card. */
    if(typeof window.hrmsLoadingHtml==='function')state.shell.innerHTML=window.hrmsLoadingHtml('page','Loading Employee Relations');
    load();
  };
})();
