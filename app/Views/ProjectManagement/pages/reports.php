<section class="pm-ui-page pm-reports-page" data-pm-page-root="reports">
    <style>
        .pm-reports-page .pm-reports-toolbar{display:grid;grid-template-columns:minmax(170px,1.2fr) repeat(5,minmax(130px,1fr));gap:10px;align-items:end}.pm-reports-page .pm-report-type-list{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}.pm-reports-page .pm-report-type{display:flex;align-items:flex-start;gap:10px;width:100%;padding:12px;border:1px solid var(--pm-border);border-radius:8px;background:var(--pm-surface);color:var(--pm-text);text-align:left;cursor:pointer}.pm-reports-page .pm-report-type:hover,.pm-reports-page .pm-report-type.is-active{border-color:var(--pm-primary);background:var(--pm-primary-soft)}.pm-reports-page .pm-report-type i{width:18px;height:18px;flex:0 0 18px;margin-top:2px}.pm-reports-page .pm-report-type strong{display:block;font-size:13px}.pm-reports-page .pm-report-type span{display:block;margin-top:3px;font-size:11px;color:var(--pm-text-muted);line-height:1.35}.pm-reports-page .pm-report-scope{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.pm-reports-page .pm-report-table-wrap{max-height:560px;overflow:auto}.pm-reports-page .pm-report-table{min-width:920px}.pm-reports-page .pm-report-table th{position:sticky;top:0;z-index:1;background:var(--pm-surface)}.pm-reports-page .pm-report-empty{padding:42px 20px;text-align:center;color:var(--pm-text-muted)}.pm-reports-page .pm-report-empty strong{display:block;color:var(--pm-text);margin-bottom:4px}.pm-reports-page .pm-report-cell-main{font-weight:600;color:var(--pm-text)}.pm-reports-page .pm-report-cell-sub{margin-top:2px;font-size:11px;color:var(--pm-text-muted)}.pm-reports-page .pm-report-kpi-hours{font-variant-numeric:tabular-nums}.pm-reports-page .pm-report-loading{display:flex;align-items:center;gap:8px;padding:28px;color:var(--pm-text-muted)}.pm-reports-page .pm-report-filter-note{font-size:11px;color:var(--pm-text-muted);margin-top:6px}.pm-reports-page .pm-report-table button.pm-link-button{padding:0;border:0;background:transparent;color:var(--pm-primary);font:inherit;font-weight:600;cursor:pointer;text-align:left}.pm-reports-page .pm-report-table button.pm-link-button:hover{text-decoration:underline}.pm-reports-page .pm-report-truncation{margin:0 0 10px;padding:9px 12px;border:1px solid var(--pm-warning-border,var(--pm-border));border-radius:8px;background:var(--pm-warning-soft,var(--pm-surface-soft));font-size:11px;color:var(--pm-text)}.pm-reports-page .pm-report-table tfoot td{position:sticky;bottom:0;background:var(--pm-surface-soft);border-top:2px solid var(--pm-border);font-weight:700}.pm-reports-page .pm-report-variance-over{color:var(--pm-danger,#b42318)}.pm-reports-page .pm-report-variance-under{color:var(--pm-success,#067647)}@media(max-width:1200px){.pm-reports-page .pm-reports-toolbar{grid-template-columns:repeat(3,minmax(0,1fr))}.pm-reports-page .pm-report-type-list{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:760px){.pm-reports-page .pm-reports-toolbar,.pm-reports-page .pm-report-type-list{grid-template-columns:1fr}.pm-reports-page .pm-ui-kpi-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
    </style>

    <div class="pm-ui-hero-main pm-page-command-header">
        <nav class="pm-page-breadcrumbs" aria-label="Breadcrumb">
            <button type="button" data-pm-page="dashboard">Dashboard</button><i data-lucide="chevron-right"></i><span>Reports</span>
        </nav>
        <div class="pm-page-title-row">
            <div class="pm-page-command-copy">
                <h1 class="pm-ui-title">Reports</h1>
                <p class="pm-ui-subtitle">Analyze project health, delivery, milestones, workload, blocked work, and timesheets across your accessible scope.</p>
            </div>
            <div class="pm-actions">
                <button class="pm-btn" type="button" data-report-action="refresh"><i data-lucide="refresh-cw"></i> Refresh</button>
                <button class="pm-btn pm-btn-primary" type="button" data-report-action="export"><i data-lucide="download"></i> Export CSV</button>
            </div>
        </div>
        <div class="pm-report-scope"><span class="pm-status-chip pm-status-info" data-report-scope>Loading scope…</span><span class="pm-status-chip" data-report-generated>Preparing report…</span></div>
    </div>

    <div class="pm-ui-kpi-grid">
        <div class="pm-ui-kpi"><div class="pm-ui-kpi-top"><span class="pm-ui-kpi-label">Healthy Projects</span><span class="pm-ui-icon green"><i data-lucide="heart-pulse"></i></span></div><strong class="pm-ui-kpi-value" data-report-kpi="healthy_projects">0</strong><span class="pm-ui-kpi-note">Healthy in project/preset scope</span></div>
        <div class="pm-ui-kpi"><div class="pm-ui-kpi-top"><span class="pm-ui-kpi-label">Delayed / Attention</span><span class="pm-ui-icon red"><i data-lucide="clock-alert"></i></span></div><strong class="pm-ui-kpi-value" data-report-kpi="delayed_items">0</strong><span class="pm-ui-kpi-note">Overdue or blocked in project/preset scope</span></div>
        <div class="pm-ui-kpi"><div class="pm-ui-kpi-top"><span class="pm-ui-kpi-label">People With Open Work</span><span class="pm-ui-icon orange"><i data-lucide="users-round"></i></span></div><strong class="pm-ui-kpi-value" data-report-kpi="people_with_open_work">0</strong><span class="pm-ui-kpi-note">Open assignees in project/preset scope</span></div>
        <div class="pm-ui-kpi"><div class="pm-ui-kpi-top"><span class="pm-ui-kpi-label">Timesheet Pending</span><span class="pm-ui-icon purple"><i data-lucide="timer-reset"></i></span></div><strong class="pm-ui-kpi-value pm-report-kpi-hours" data-report-kpi="pending_timesheet_hours">0h</strong><span class="pm-ui-kpi-note">Submitted time in project/preset scope</span></div>
    </div>

    <div class="pm-ui-panel pm-page-filter-toolbar">
        <div class="pm-ui-panel-head"><div><h2 class="pm-ui-panel-title"><i data-lucide="sliders-horizontal"></i> Report filters</h2><p class="pm-ui-panel-note">Filters apply to accessible PMS projects only.</p></div><button class="pm-btn pm-btn-soft" type="button" data-report-action="clear"><i data-lucide="rotate-ccw"></i> Clear</button></div>
        <div class="pm-ui-panel-body">
            <div class="pm-reports-toolbar">
                <div class="pm-field"><label>Project</label><select data-report-filter="project_id"><option value="">All accessible projects</option></select></div>
                <div class="pm-field"><label>Starting Preset</label><select data-report-filter="template_key"><option value="">All presets</option></select></div>
                <div class="pm-field"><label>Status</label><select data-report-filter="status"><option value="">All statuses</option></select></div>
                <div class="pm-field"><label>Owner / Member</label><select data-report-filter="owner_user_id"><option value="">All people</option></select></div>
                <div class="pm-field"><label>From</label><input type="date" data-report-filter="date_from"></div>
                <div class="pm-field"><label>To</label><input type="date" data-report-filter="date_to"></div>
            </div>
            <div class="pm-report-filter-note" data-report-filter-note>Status and date filters adapt to the selected report type.</div>
        </div>
    </div>

    <div class="pm-ui-panel">
        <div class="pm-ui-panel-head"><div><h2 class="pm-ui-panel-title"><i data-lucide="file-chart-column"></i> Report type</h2><p class="pm-ui-panel-note">Choose a useful operational report. No decorative or invented charts.</p></div></div>
        <div class="pm-ui-panel-body"><div class="pm-report-type-list" data-report-types></div></div>
    </div>

    <div class="pm-ui-panel">
        <div class="pm-ui-panel-head"><div><h2 class="pm-ui-panel-title" data-report-title>Project Health</h2><p class="pm-ui-panel-note" data-report-description>Loading report…</p></div><span class="pm-status-chip" data-report-row-count>0 rows</span></div>
        <div class="pm-report-truncation" data-report-truncation hidden></div>
        <div class="pm-ui-table-card">
            <div class="pm-ui-table-wrap pm-report-table-wrap">
                <table class="pm-ui-table pm-report-table">
                    <thead data-report-head></thead>
                    <tbody data-report-body><tr><td><div class="pm-report-loading"><span class="pm-spinner"></span> Loading report…</div></td></tr></tbody>
                    <tfoot data-report-foot></tfoot>
                </table>
            </div>
        </div>
    </div>
</section>

<script>
(function () {
    'use strict';

    var root = document.querySelector('[data-pm-page-root="reports"]');
    var PM = window.ProjectManagement || {};
    if (!root || typeof PM.apiGet !== 'function') return;

    var state = { type: 'project_health', rows: [], reportTypes: [], data: null, loading: false };
    var icons = { project_health:'heart-pulse', delayed_work:'clock-alert', milestone_progress:'flag', workload:'users-round', template_usage:'layout-template', work_completion:'list-checks', timesheet_summary:'timer-reset', blocked_work:'ban' };
    var statusOptions = {
        project_health: ['active','planning','review','on_hold','completed','cancelled','archived'],
        delayed_work: ['backlog','to do','in progress','review','qa review','blocked','rework'],
        milestone_progress: ['planned','in progress','at risk','delayed','completed','cancelled'],
        workload: [],
        template_usage: ['active','planning','review','on_hold','completed','cancelled','archived'],
        work_completion: ['backlog','to do','in progress','review','qa review','blocked','done','completed'],
        timesheet_summary: ['draft','submitted','approved','rejected'],
        blocked_work: ['blocked','rework','exception fix']
    };
    var statusNote = {
        project_health:'Status filters project lifecycle status. Date range applies to project due date. Planned is the sum of work-item effort estimates; story-point estimates are not converted into hours and are reported as unestimated. Actual is approved timesheet time only. Variance is actual minus planned.',
        delayed_work:'Status filters work-item status. Date range applies to work-item due date.',
        milestone_progress:'Status filters milestone status. Date range applies to milestone due date.',
        workload:'Workload is grouped by assignee. Date range limits work due dates and logged time.',
        template_usage:'Status filters project lifecycle status. Date range applies to project creation date.',
        work_completion:'Status filters work-item status. Date range applies to work-item due date.',
        timesheet_summary:'Status filters timesheet lifecycle status. Date range applies to work date.',
        blocked_work:'Status filters blocked/rework work-item status. Date range applies to due date.'
    };

    var columns = {
        project_health:[['project','Project'],['template_name','Starting Preset'],['status','Status'],['health','Health'],['owner_name','Owner'],['progress','Progress'],['open_work','Open Work'],['blocked_work','Blocked'],['overdue_work','Overdue'],['risk_milestones','Risk Milestones'],['planned_hours','Planned'],['approved_actual_hours','Actual (Approved)'],['variance_hours','Variance'],['due_date','Due']],
        delayed_work:[['work','Work Item'],['project_title','Project'],['work_type','Type'],['status','Status'],['priority','Priority'],['owner_name','Owner'],['due_date','Due'],['days_late','Days Late'],['attention_reason','Attention'],['blocked_reason','Reason']],
        milestone_progress:[['title','Milestone'],['project_title','Project'],['status','Status'],['health','Health'],['owner_name','Owner'],['progress','Progress'],['linked_items','Linked'],['linked_completed_items','Completed'],['linked_cancelled_items','Cancelled'],['linked_blocked_items','Blocked'],['due_date','Due']],
        workload:[['owner_name','Person'],['project_count','Projects'],['open_work','Open'],['due_soon','Due 7 Days'],['overdue_work','Overdue'],['blocked_work','Blocked'],['logged_hours','Logged Hours']],
        template_usage:[['template_name','Starting Preset'],['project_count','Projects'],['active_projects','Active'],['attention_projects','Attention'],['open_work','Open Work'],['blocked_work','Blocked']],
        work_completion:[['project','Project'],['total_work','Total Work'],['completed_work','Completed'],['cancelled_work','Cancelled'],['pending_work','Pending'],['blocked_work','Blocked'],['overdue_work','Overdue'],['completion_percent','Effective Completion']],
        timesheet_summary:[['display_name','Member'],['project_title','Project'],['entry_count','Entries'],['total_hours','Total Hours'],['draft_hours','Draft'],['submitted_hours','Submitted'],['approved_hours','Approved'],['rejected_hours','Rejected']],
        blocked_work:[['work','Work Item'],['project_title','Project'],['work_type','Type'],['status','Status'],['priority','Priority'],['owner_name','Owner'],['due_date','Due'],['days_late','Days Late'],['blocked_reason','Blocked Reason']]
    };

    function esc(v){return String(v==null?'':v).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;');}
    function label(v){return String(v||'').replace(/_/g,' ').replace(/\b\w/g,function(c){return c.toUpperCase();});}
    function dateLabel(v){if(!v)return '—';var d=new Date(String(v).replace(' ','T'));if(Number.isNaN(d.getTime()))return String(v);return new Intl.DateTimeFormat('en-IN',{day:'2-digit',month:'short',year:'numeric'}).format(d);}
    function statusClass(v){var s=String(v||'').toLowerCase();if(s.indexOf('block')>=0||s.indexOf('delay')>=0||s.indexOf('overdue')>=0||s.indexOf('critical')>=0||s.indexOf('reject')>=0)return 'pm-status-blocked';if(s.indexOf('risk')>=0||s.indexOf('review')>=0||s.indexOf('high')>=0||s.indexOf('submitted')>=0||s.indexOf('attention')>=0)return 'pm-status-warning';if(s.indexOf('healthy')>=0||s.indexOf('complete')>=0||s.indexOf('done')>=0||s.indexOf('approved')>=0||s.indexOf('active')>=0)return 'pm-status-active';return 'pm-status-info';}
    function selectedFilter(name){var el=root.querySelector('[data-report-filter="'+name+'"]');return el?String(el.value||''):'';}
    function query(){var params=new URLSearchParams();params.set('report_type',state.type);['project_id','template_key','status','owner_user_id','date_from','date_to'].forEach(function(k){var v=selectedFilter(k);if(v)params.set(k,v);});return params.toString();}

    function renderStatusOptions(){var select=root.querySelector('[data-report-filter="status"]');if(!select)return;var current=select.value;var values=statusOptions[state.type]||[];select.innerHTML='<option value="">All statuses</option>'+values.map(function(v){return '<option value="'+esc(v)+'">'+esc(label(v))+'</option>';}).join('');if(values.indexOf(current)>=0)select.value=current;var note=root.querySelector('[data-report-filter-note]');if(note)note.textContent=statusNote[state.type]||'';}
    function fillSelect(selector, rows, valueKey, textFn, first){var select=root.querySelector(selector);if(!select)return;var current=select.value;select.innerHTML='<option value="">'+esc(first)+'</option>'+rows.map(function(r){var value=r[valueKey];return '<option value="'+esc(value)+'">'+esc(textFn(r))+'</option>';}).join('');if([].slice.call(select.options).some(function(o){return o.value===current;}))select.value=current;}
    function renderOptions(data){var opts=data.filter_options||{};fillSelect('[data-report-filter="project_id"]',opts.projects||[],'id',function(r){return (r.code?r.code+' · ':'')+(r.title||'Project');},'All accessible projects');fillSelect('[data-report-filter="template_key"]',opts.templates||[],'key',function(r){return r.label||r.key;},'All presets');fillSelect('[data-report-filter="owner_user_id"]',(opts.owners||[]).filter(function(r){return Number(r.user_id)>0;}),'user_id',function(r){return (r.display_name||'Member')+(r.role_name?' · '+r.role_name:'');},'All people');renderStatusOptions();}
    function renderSummary(data){var s=data.summary||{};root.querySelectorAll('[data-report-kpi]').forEach(function(n){var key=n.getAttribute('data-report-kpi');var value=s[key]||0;n.textContent=key.indexOf('hours')>=0?String(value)+'h':String(value);});var scope=root.querySelector('[data-report-scope]');if(scope)scope.innerHTML='<i data-lucide="shield-check"></i> '+esc((data.scope&&data.scope.label)||'Project scope')+' · '+esc((data.scope&&data.scope.project_count)||0)+' projects';var generated=root.querySelector('[data-report-generated]');if(generated)generated.textContent='Generated '+dateLabel(data.generated_at);}
    function renderTypes(data){state.reportTypes=data.report_types||[];var host=root.querySelector('[data-report-types]');if(!host)return;host.innerHTML=state.reportTypes.map(function(r){return '<button type="button" class="pm-report-type'+(r.key===state.type?' is-active':'')+'" data-report-type="'+esc(r.key)+'"><i data-lucide="'+(icons[r.key]||'file-chart-column')+'"></i><span><strong>'+esc(r.label)+'</strong><span>'+esc(r.description)+'</span></span></button>';}).join('');var meta=state.reportTypes.find(function(r){return r.key===state.type;})||{};var title=root.querySelector('[data-report-title]');var desc=root.querySelector('[data-report-description]');if(title)title.textContent=meta.label||label(state.type);if(desc)desc.textContent=meta.description||'';}
    function cell(row,key){var value=row[key];if(key==='project')return '<div class="pm-report-cell-main">'+esc(row.project_title||'Project')+'</div><div class="pm-report-cell-sub">'+esc(row.project_code||'')+'</div>';if(key==='work')return '<button type="button" class="pm-link-button" data-report-open-work="'+esc(row.id||'')+'" data-work-id="'+esc(row.id||'')+'" data-work-code="'+esc(row.item_code||'')+'" data-work-title="'+esc(row.title||'Work Item')+'" data-work-project="'+esc(row.project_title||'')+'" data-work-type="'+esc(row.work_type||'Task')+'" data-work-status="'+esc(row.status||'')+'" data-work-priority="'+esc(row.priority||'')+'" data-work-owner="'+esc(row.owner_name||'')+'">'+esc(row.title||'Work Item')+'</button><div class="pm-report-cell-sub">'+esc(row.item_code||'')+'</div>';if(key==='status'||key==='health'||key==='priority'||key==='attention_reason')return '<span class="pm-status-chip '+statusClass(value)+'">'+esc(label(value||'—'))+'</span>';if(key==='due_date'||key==='start_date')return esc(dateLabel(value));if(key==='progress'||key==='completion_percent')return '<strong>'+esc(value||0)+'%</strong>';if(key==='planned_hours'){var partial=!!row.planned_is_partial;return esc(Number(value||0).toFixed(2))+'h'+(partial?'<div class="pm-report-cell-sub">Partial · '+esc(row.planned_unestimated_items||0)+' unestimated</div>':'');}if(key==='variance_hours'){var v=Number(value||0);var cls=v>0?'pm-report-variance-over':(v<0?'pm-report-variance-under':'');return '<strong class="'+cls+'">'+(v>0?'+':'')+esc(v.toFixed(2))+'h</strong>';}if(key.indexOf('_hours')>=0||key==='logged_hours')return esc(Number(value||0).toFixed(2))+'h';if(key==='blocked_reason')return esc(value||'—');return esc(value==null||value===''?'—':value);}
    // Column totals reconcile against the rows actually shown. Keys that are
    // percentages, dates or identifiers are deliberately not summed.
    var totalableKeys={open_work:1,blocked_work:1,overdue_work:1,risk_milestones:1,project_count:1,active_projects:1,attention_projects:1,due_soon:1,total_work:1,completed_work:1,cancelled_work:1,pending_work:1,entry_count:1,linked_items:1,linked_completed_items:1,linked_cancelled_items:1,linked_blocked_items:1,days_late:1,logged_hours:1,total_hours:1,draft_hours:1,submitted_hours:1,approved_hours:1,rejected_hours:1,planned_hours:1,approved_actual_hours:1,variance_hours:1};
    function renderFoot(defs){
        var foot=root.querySelector('[data-report-foot]');if(!foot)return;
        if(!state.rows.length){foot.innerHTML='';return;}
        var cells=defs.map(function(c,index){
            var key=c[0];
            if(index===0)return '<td>Totals ('+esc(state.rows.length)+' rows)</td>';
            if(!totalableKeys[key])return '<td></td>';
            var sum=state.rows.reduce(function(a,r){return a+(Number(r[key])||0)},0);
            var isHours=key.indexOf('_hours')>=0;
            return '<td>'+esc(isHours?sum.toFixed(2)+'h':String(sum))+'</td>';
        }).join('');
        foot.innerHTML='<tr>'+cells+'</tr>';
    }
    function renderTruncation(data){
        var box=root.querySelector('[data-report-truncation]');if(!box)return;
        if(data&&data.truncated){
            box.hidden=false;
            box.innerHTML='<strong>Partial report.</strong> Showing the first '+esc(data.row_limit||0)+' rows. Column totals below cover only these rows, and the CSV export contains the same set. Apply a project, owner, status or date filter to narrow the report.';
        }else{box.hidden=true;box.innerHTML='';}
    }
    function renderTable(data){state.rows=data.rows||[];var defs=columns[state.type]||[];var head=root.querySelector('[data-report-head]');var body=root.querySelector('[data-report-body]');var count=root.querySelector('[data-report-row-count]');if(head)head.innerHTML='<tr>'+defs.map(function(c){return '<th>'+esc(c[1])+'</th>';}).join('')+'</tr>';if(count)count.textContent=state.rows.length+' row'+(state.rows.length===1?'':'s');if(!body)return;renderTruncation(data);if(!state.rows.length){body.innerHTML='<tr><td colspan="'+Math.max(1,defs.length)+'"><div class="pm-report-empty"><strong>No report rows</strong><span>No records match the selected report and filters.</span></div></td></tr>';renderFoot(defs);return;}body.innerHTML=state.rows.map(function(r){return '<tr>'+defs.map(function(c){return '<td>'+cell(r,c[0])+'</td>';}).join('')+'</tr>';}).join('');renderFoot(defs);}
    function load(){if(state.loading)return;state.loading=true;var body=root.querySelector('[data-report-body]');if(body)body.innerHTML='<tr><td><div class="pm-report-loading"><span class="pm-spinner"></span> Loading report…</div></td></tr>';PM.apiGet('reports/data?'+query()).then(function(data){state.data=data||{};renderOptions(state.data);renderSummary(state.data);renderTypes(state.data);renderTable(state.data);if(typeof PM.initLucide==='function')PM.initLucide();}).catch(function(err){if(body)body.innerHTML='<tr><td><div class="pm-report-empty"><strong>Report unavailable</strong><span>'+esc(err.message||'Unable to load PMS report.')+'</span></div></td></tr>';if(typeof PM.showToast==='function')PM.showToast('Report failed',err.message||'Unable to load report.','danger');}).finally(function(){state.loading=false;});}
    // Quoting alone does not stop Excel/LibreOffice evaluating a leading = + - @
    // as a formula, and titles, owner names and blocked reasons are user text.
    function csvValue(v){var s=String(v==null?'':v);if(/^[=+\-@\t\r]/.test(s))s='\t'+s;return '"'+s.replace(/"/g,'""')+'"';}
    function exportCsv(){if(!state.rows.length){if(typeof PM.showToast==='function')PM.showToast('Nothing to export','The current report has no rows.','warning');return;}var defs=columns[state.type]||[];var lines=[];var scopeLabel=(state.data&&state.data.scope&&state.data.scope.label)||'';lines.push(csvValue('PMS Report')+','+csvValue(state.type));lines.push(csvValue('Scope')+','+csvValue(scopeLabel));lines.push(csvValue('Generated')+','+csvValue((state.data&&state.data.generated_at)||''));if(state.data&&state.data.truncated)lines.push(csvValue('Notice')+','+csvValue('Partial export: first '+(state.data.row_limit||0)+' rows only.'));lines.push('');lines.push(defs.map(function(c){return csvValue(c[1]);}).join(','));state.rows.forEach(function(r){lines.push(defs.map(function(c){var key=c[0];if(key==='project')return csvValue((r.project_code||'')+' '+(r.project_title||''));if(key==='work')return csvValue((r.item_code||'')+' '+(r.title||''));return csvValue(r[key]);}).join(','));});var blob=new Blob(['\ufeff'+lines.join('\r\n')],{type:'text/csv;charset=utf-8;'});var a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download='pms-'+state.type+'-'+new Date().toISOString().slice(0,10)+'.csv';document.body.appendChild(a);a.click();setTimeout(function(){URL.revokeObjectURL(a.href);a.remove();},0);}
    function clearFilters(){root.querySelectorAll('[data-report-filter]').forEach(function(el){el.value='';});load();}

    root.addEventListener('click',function(e){var type=e.target.closest('[data-report-type]');if(type){state.type=type.getAttribute('data-report-type')||'project_health';var status=root.querySelector('[data-report-filter="status"]');if(status)status.value='';renderStatusOptions();load();return;}var action=e.target.closest('[data-report-action]');if(action){var name=action.getAttribute('data-report-action');if(name==='refresh')load();else if(name==='export')exportCsv();else if(name==='clear')clearFilters();return;}var work=e.target.closest('[data-report-open-work]');if(work&&typeof PM.openWorkItemDetail==='function')PM.openWorkItemDetail(work);});
    root.addEventListener('change',function(e){if(e.target.matches('[data-report-filter]'))load();});

    renderStatusOptions();
    load();
}());
</script>
