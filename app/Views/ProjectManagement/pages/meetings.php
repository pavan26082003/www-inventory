<section class="pm-ui-page pm-meetings-page pm-meetings-workspace" data-pm-page-root="meetings">
    <div class="pm-projects-hero pm-meetings-hero pm-page-command-header">
        <nav class="pm-page-breadcrumbs" aria-label="Breadcrumb">
            <button type="button" data-pm-page="dashboard">Dashboard</button><i data-lucide="chevron-right"></i><span>Meetings</span>
        </nav>
        <div class="pm-page-title-row">
            <div class="pm-page-command-copy">
                <h1 class="pm-ui-title">Meetings</h1>
                <p class="pm-ui-subtitle">Plan project meetings, capture attendees, minutes and decisions, and track follow-up actions through completion.</p>
            </div>
            <div class="pm-actions pm-meeting-hero-actions">
                <div class="pm-board-view-toggle" role="tablist" aria-label="Meeting view">
                    <button class="pm-board-view-btn pm-is-active" type="button" data-pm-meeting-view="list"><i data-lucide="list"></i> List</button>
                    <button class="pm-board-view-btn" type="button" data-pm-meeting-view="calendar"><i data-lucide="calendar-days"></i> Calendar</button>
                </div>
                <button class="pm-btn pm-btn-primary" type="button" data-pm-action="create-meeting"><i data-lucide="calendar-plus"></i> New Meeting</button>
            </div>
        </div>
    </div>

    <div class="pm-meeting-kpis" data-meeting-kpis>
        <article class="pm-kpi-card"><div class="pm-kpi-icon"><i data-lucide="calendar-days"></i></div><div><span>Total meetings</span><strong data-meeting-kpi="total">0</strong><small>Filtered register</small></div></article>
        <article class="pm-kpi-card"><div class="pm-kpi-icon info"><i data-lucide="clock"></i></div><div><span>Upcoming</span><strong data-meeting-kpi="upcoming">0</strong><small>Scheduled</small></div></article>
        <article class="pm-kpi-card"><div class="pm-kpi-icon warning"><i data-lucide="activity"></i></div><div><span>In progress</span><strong data-meeting-kpi="active">0</strong><small>Meeting underway</small></div></article>
        <article class="pm-kpi-card"><div class="pm-kpi-icon success"><i data-lucide="check-circle-2"></i></div><div><span>Completed</span><strong data-meeting-kpi="completed">0</strong><small>Meeting closed</small></div></article>
        <article class="pm-kpi-card"><div class="pm-kpi-icon danger"><i data-lucide="list-todo"></i></div><div><span>Open actions</span><strong data-meeting-kpi="followup">0</strong><small>Still need follow-up</small></div></article>
    </div>

    <div class="pm-ui-panel pm-meeting-filter-card pm-page-filter-toolbar">
        <div class="pm-filter-grid pm-meeting-filter-grid">
            <div class="pm-field"><label>Search</label><input type="search" placeholder="Meeting, agenda, project, organizer..." data-meeting-filter="search"></div>
            <div class="pm-field"><label>Project</label><select data-meeting-filter="project"><option value="">All projects</option></select></div>
            <div class="pm-field"><label>Type</label><select data-meeting-filter="type"><option value="">All types</option></select></div>
            <div class="pm-field"><label>Status</label><select data-meeting-filter="status"><option value="">All statuses</option><option value="scheduled">Scheduled</option><option value="in_progress">In Progress</option><option value="completed">Completed</option><option value="follow_up_due">Follow-up Due</option><option value="cancelled">Cancelled</option></select></div>
            <div class="pm-field"><label>Date</label><select data-meeting-filter="date"><option value="">Any date</option><option value="today">Today</option><option value="week">This week</option><option value="month">This month</option></select></div>
            <div class="pm-field pm-field-action"><label>&nbsp;</label><button class="pm-btn" type="button" data-meeting-clear><i data-lucide="rotate-ccw"></i> Clear</button></div>
        </div>
    </div>

    <div class="pm-meeting-layout">
        <main class="pm-meeting-main">
            <section class="pm-ui-panel pm-meeting-list-panel" data-meeting-panel="list">
                <div class="pm-ui-panel-head">
                    <div>
                        <h3 class="pm-ui-panel-title">Meeting register</h3>
                        <p class="pm-ui-panel-note">Project meetings with live attendee and action-item counts.</p>
                    </div>
                    <span class="pm-status-chip pm-status-info" data-meeting-visible-count>0 visible</span>
                </div>
                <div class="pm-meeting-list" data-meeting-list></div>
                <div class="pm-empty-state" data-meeting-empty hidden><i data-lucide="calendar-x"></i><strong>No meetings found</strong><span>Create a meeting or clear the filters.</span></div>
            </section>

            <section class="pm-ui-panel pm-meeting-calendar-panel" data-meeting-panel="calendar" hidden>
                <div class="pm-ui-panel-head">
                    <div>
                        <h3 class="pm-ui-panel-title">Meeting calendar</h3>
                        <p class="pm-ui-panel-note">Current-month project meeting schedule.</p>
                    </div>
                    <span class="pm-status-chip" data-meeting-calendar-label>Current month</span>
                </div>
                <div class="pm-meeting-calendar" data-meeting-calendar></div>
            </section>
        </main>

        <aside class="pm-meeting-rail">
            <section class="pm-ui-panel pm-meeting-detail-panel" data-meeting-detail>
                <div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Meeting details</h3><p class="pm-ui-panel-note">Select a meeting to load its real detail.</p></div></div>
                <div class="pm-meeting-detail-empty"><i data-lucide="calendar-days"></i><strong>Select meeting</strong><span>Agenda, attendees, minutes and decisions will appear here.</span></div>
            </section>

            <section class="pm-ui-panel pm-meeting-action-panel">
                <div class="pm-ui-panel-head">
                    <div><h3 class="pm-ui-panel-title">Action follow-up</h3><p class="pm-ui-panel-note">Assign, close, or convert meeting actions into work items.</p></div>
                    <button class="pm-btn pm-btn-soft" type="button" data-pm-action="add-action-item" data-meeting-action-add disabled>Add</button>
                </div>
                <div class="pm-meeting-action-list" data-meeting-actions>
                    <div class="pm-ui-row"><span class="pm-ui-dot orange"></span><div><div class="pm-ui-row-title">Select a meeting</div><div class="pm-ui-row-sub">Real action items will appear here.</div></div></div>
                </div>
            </section>
        </aside>
    </div>

    <style>
    /* Meetings-only behavior/layout additions stay with this page. Shared shell and drawer primitives remain global. */
    .pm-meetings-page .pm-meeting-detail-body .pm-meeting-attendee-strip{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
    .pm-meetings-page .pm-meeting-action-real{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:10px;align-items:start;padding:12px 0;border-bottom:1px solid var(--pm-border)}
    .pm-meetings-page .pm-meeting-action-real:last-child{border-bottom:0}
    .pm-meetings-page .pm-meeting-action-copy{min-width:0;display:grid;gap:5px}
    .pm-meetings-page .pm-meeting-action-copy strong{font-size:13px;color:var(--pm-text);line-height:1.35}
    .pm-meetings-page .pm-meeting-action-copy p{margin:0;font-size:12px;color:var(--pm-text-muted);line-height:1.45}
    .pm-meetings-page .pm-meeting-action-meta{display:flex;flex-wrap:wrap;gap:6px 10px;font-size:11px;color:var(--pm-text-muted)}
    .pm-meetings-page .pm-meeting-action-meta span{display:inline-flex;align-items:center;gap:4px}
    .pm-meetings-page .pm-meeting-action-controls{display:flex;flex-wrap:wrap;justify-content:flex-end;gap:6px;max-width:180px}
    .pm-meetings-page .pm-meeting-action-controls .pm-btn{min-height:30px;padding:5px 8px;font-size:11px}
    .pm-meetings-page .pm-meeting-action-linked{font-size:11px;color:var(--pm-text-muted)}
    .pm-meetings-page .pm-meeting-loading{padding:24px;text-align:center;color:var(--pm-text-muted);font-size:12px}
    .pm-meetings-page .pm-meeting-row-side .pm-meeting-counts{display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end;color:var(--pm-text-muted);font-size:11px}
    .pm-meetings-page .pm-meeting-row-open{display:inline-flex;align-items:center;gap:4px;color:var(--pm-primary);font-size:11px;font-weight:600}
    .pm-meetings-page .pm-meeting-detail-actions{flex-wrap:wrap}
    @media (max-width:720px){.pm-meeting-member-picker{grid-template-columns:1fr}.pm-meetings-page .pm-meeting-action-real{grid-template-columns:1fr}.pm-meetings-page .pm-meeting-action-controls{justify-content:flex-start;max-width:none}}
    </style>

    <script>
    (function () {
        var root = document.querySelector('[data-pm-page-root="meetings"]');
        // The shell re-runs this script once it is ready, so bail out on the
        // pre-shell pass rather than binding this page's handlers twice.
        if (!root || !window.ProjectManagement) return;
        var listUrl = <?= json_encode(site_url('project-management/meetings/data')) ?>;
        var detailBase = <?= json_encode(site_url('project-management/meetings/')) ?>;
        var state = { items: [], filtered: [], selectedId: null, detail: null, detailToken: 0, view: 'list' };
        var loadErrorMessage = '';

        function esc(value) {
            return String(value == null ? '' : value).replace(/[&<>"']/g, function (match) {
                return ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#039;' })[match];
            });
        }
        function norm(value){return String(value || '').toLowerCase().replace(/[^a-z0-9]+/g,'_').replace(/^_|_$/g,'')}
        function label(value){return String(value || '').replace(/_/g,' ').replace(/\b\w/g,function(c){return c.toUpperCase()})}
        function dateObj(item){var raw=item && item.scheduled_at?item.scheduled_at:'';var d=raw?new Date(String(raw).replace(' ','T')):null;return d&&!isNaN(d.getTime())?d:null}
        function dateText(item){var d=dateObj(item);if(!d)return 'Date not set';return d.toLocaleDateString('en-IN',{day:'2-digit',month:'short',year:'numeric'})+' · '+d.toLocaleTimeString('en-IN',{hour:'2-digit',minute:'2-digit'})}
        function dayKey(item){var d=dateObj(item);if(!d)return '';return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0')}
        function isThisWeek(d){if(!d)return false;var now=new Date(),start=new Date(now);start.setDate(now.getDate()-now.getDay());start.setHours(0,0,0,0);var end=new Date(start);end.setDate(start.getDate()+7);return d>=start&&d<end}
        function isThisMonth(d){var now=new Date();return !!d&&d.getFullYear()===now.getFullYear()&&d.getMonth()===now.getMonth()}
        function statusClass(status){status=norm(status);if(status==='completed')return 'pm-status-active';if(status==='follow_up_due')return 'pm-status-warning';if(status==='cancelled')return 'pm-status-failed';if(status==='in_progress')return 'pm-status-info';return ''}
        function priorityClass(priority){priority=norm(priority);if(priority==='critical')return 'pm-status-failed';if(priority==='high')return 'pm-status-warning';if(priority==='low')return '';return 'pm-status-info'}
        function searchText(item){return [item.title,item.project_title,item.project_code,item.meeting_type,item.status,item.agenda,item.minutes,item.decisions,item.created_by_name].join(' ').toLowerCase()}

        function populateFilters(){
            var projects={},types={};
            state.items.forEach(function(item){if(item.project_id)projects[String(item.project_id)]=item.project_title||item.project_code||('Project #'+item.project_id);if(item.meeting_type)types[item.meeting_type]=true});
            var p=root.querySelector('[data-meeting-filter="project"]');var pv=p?p.value:'';
            if(p){p.innerHTML='<option value="">All projects</option>'+Object.keys(projects).sort(function(a,b){return projects[a].localeCompare(projects[b])}).map(function(id){return '<option value="'+esc(id)+'">'+esc(projects[id])+'</option>'}).join('');p.value=pv}
            var t=root.querySelector('[data-meeting-filter="type"]');var tv=t?t.value:'';
            if(t){t.innerHTML='<option value="">All types</option>'+Object.keys(types).sort().map(function(type){return '<option value="'+esc(type)+'">'+esc(type)+'</option>'}).join('');t.value=tv}
        }
        function applyFilters(){
            var q=(root.querySelector('[data-meeting-filter="search"]')||{}).value||'';
            var project=(root.querySelector('[data-meeting-filter="project"]')||{}).value||'';
            var type=(root.querySelector('[data-meeting-filter="type"]')||{}).value||'';
            var status=(root.querySelector('[data-meeting-filter="status"]')||{}).value||'';
            var date=(root.querySelector('[data-meeting-filter="date"]')||{}).value||'';
            q=q.trim().toLowerCase();
            state.filtered=state.items.filter(function(item){var d=dateObj(item);if(q&&searchText(item).indexOf(q)===-1)return false;if(project&&String(item.project_id)!==String(project))return false;if(type&&String(item.meeting_type)!==String(type))return false;if(status&&norm(item.status)!==norm(status))return false;if(date==='today'){var n=new Date(),today=n.getFullYear()+'-'+String(n.getMonth()+1).padStart(2,'0')+'-'+String(n.getDate()).padStart(2,'0');if(dayKey(item)!==today)return false}if(date==='week'&&!isThisWeek(d))return false;if(date==='month'&&!isThisMonth(d))return false;return true});
            if(!state.filtered.some(function(item){return String(item.id)===String(state.selectedId)})){state.selectedId=state.filtered.length?String(state.filtered[0].id):null;state.detail=null}
            render();
            if(state.selectedId) loadDetail(state.selectedId); else renderDetail();
        }
        function renderKpis(){
            var total=state.filtered.length;
            var upcoming=state.filtered.filter(function(m){return norm(m.status)==='scheduled'}).length;
            var active=state.filtered.filter(function(m){return norm(m.status)==='in_progress'}).length;
            var completed=state.filtered.filter(function(m){return norm(m.status)==='completed'}).length;
            var followup=state.filtered.reduce(function(sum,m){return sum+(parseInt(m.open_action_count||0,10)||0)},0);
            [['total',total],['upcoming',upcoming],['active',active],['completed',completed],['followup',followup]].forEach(function(entry){var n=root.querySelector('[data-meeting-kpi="'+entry[0]+'"]');if(n)n.textContent=entry[1]})
        }
        function meetingRow(item){
            var selected=String(item.id)===String(state.selectedId)?' pm-is-selected':'';
            return '<button class="pm-meeting-row'+selected+'" type="button" data-meeting-id="'+esc(item.id)+'"><div class="pm-meeting-row-main"><span class="pm-meeting-type-dot"></span><div><small>'+esc(item.meeting_type||'Project Meeting')+'</small><strong>'+esc(item.title||'Meeting')+'</strong><p>'+esc(item.agenda||'Agenda not added yet.')+'</p><div class="pm-meeting-row-meta"><span><i data-lucide="folder"></i>'+esc(item.project_title||'Project')+'</span><span><i data-lucide="user"></i>'+esc(item.created_by_name||'Organizer')+'</span><span><i data-lucide="calendar-clock"></i>'+esc(dateText(item))+'</span></div></div></div><div class="pm-meeting-row-side"><span class="pm-status-chip '+statusClass(item.status)+'">'+esc(label(item.status||'scheduled'))+'</span><div class="pm-meeting-counts"><span>'+esc(String(item.attendee_count||0))+' attendees</span><span>'+esc(String(item.open_action_count||0))+' open actions</span></div><span class="pm-meeting-row-open">Open <i data-lucide="arrow-right"></i></span></div></button>';
        }
        function renderList(){var list=root.querySelector('[data-meeting-list]');if(list)list.innerHTML=state.filtered.map(meetingRow).join('');var visible=root.querySelector('[data-meeting-visible-count]');if(visible)visible.textContent=state.filtered.length+' visible';var empty=root.querySelector('[data-meeting-empty]');if(empty){empty.hidden=state.filtered.length>0;var head=empty.querySelector('strong'),icon=empty.querySelector('[data-lucide]');if(head)head.textContent=loadErrorMessage?'Meetings could not be loaded':'No meetings found';if(icon)icon.setAttribute('data-lucide',loadErrorMessage?'triangle-alert':'calendar-x');empty.classList.toggle('is-error',!!loadErrorMessage);empty.querySelector('span').textContent=loadErrorMessage||'Create a meeting or clear the filters.'}}
        function renderCalendar(){
            var node=root.querySelector('[data-meeting-calendar]');if(!node)return;var now=new Date(),first=new Date(now.getFullYear(),now.getMonth(),1),start=new Date(first);start.setDate(1-first.getDay());var byDay={};state.filtered.forEach(function(m){var k=dayKey(m);if(k)(byDay[k]=byDay[k]||[]).push(m)});
            var html='<div class="pm-meeting-calendar-days">'+['Sun','Mon','Tue','Wed','Thu','Fri','Sat'].map(function(d){return '<span>'+d+'</span>'}).join('')+'</div><div class="pm-meeting-calendar-grid">';
            for(var i=0;i<42;i++){var d=new Date(start);d.setDate(start.getDate()+i);var key=d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0');var faded=d.getMonth()!==now.getMonth()?' pm-is-muted':'';html+='<div class="pm-meeting-calendar-cell'+faded+'"><strong>'+d.getDate()+'</strong>'+(byDay[key]||[]).slice(0,3).map(function(m){return '<button type="button" data-meeting-id="'+esc(m.id)+'"><span></span>'+esc(m.title||'Meeting')+'</button>'}).join('')+'</div>'}
            html+='</div>';node.innerHTML=html;var labelNode=root.querySelector('[data-meeting-calendar-label]');if(labelNode)labelNode.textContent=now.toLocaleDateString('en-IN',{month:'long',year:'numeric'})
        }
        function renderDetail(){
            var detailHost=root.querySelector('[data-meeting-detail]'),actionsHost=root.querySelector('[data-meeting-actions]'),add=root.querySelector('[data-meeting-action-add]');if(!detailHost||!actionsHost)return;
            var selected=state.filtered.find(function(m){return String(m.id)===String(state.selectedId)});
            if(!selected){detailHost.innerHTML='<div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Meeting details</h3><p class="pm-ui-panel-note">Select a meeting.</p></div></div><div class="pm-meeting-detail-empty"><i data-lucide="calendar-days"></i><strong>Select meeting</strong><span>Agenda, attendees, minutes and decisions will appear here.</span></div>';actionsHost.innerHTML='<div class="pm-ui-row"><span class="pm-ui-dot orange"></span><div><div class="pm-ui-row-title">Select a meeting</div><div class="pm-ui-row-sub">Real action items will appear here.</div></div></div>';if(add){add.disabled=true;add.removeAttribute('data-meeting-id')}return}
            if(!state.detail||String((state.detail.meeting||{}).id)!==String(selected.id)){detailHost.innerHTML='<div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Meeting details</h3><p class="pm-ui-panel-note">Loading selected meeting...</p></div></div><div class="pm-meeting-loading">Loading attendees, minutes, decisions and actions…</div>';actionsHost.innerHTML='<div class="pm-meeting-loading">Loading action items…</div>';if(add){add.disabled=true}return}
            var d=state.detail,m=d.meeting||selected,attendees=Array.isArray(d.attendees)?d.attendees:[],actions=Array.isArray(d.actions)?d.actions:[],documents=Array.isArray(d.documents)?d.documents:[];
            var documentHtml=documents.length?documents.map(function(doc){return '<div class="pm-ui-row"><span class="pm-ui-dot purple"></span><div><div class="pm-ui-row-title">'+esc(doc.document_title||'Document')+'</div><div class="pm-ui-row-sub">'+esc((doc.document_type||'Document')+' · v'+(doc.version_no||1))+'</div></div><button class="pm-btn pm-btn-soft" type="button" data-pm-action="download-document" data-document-id="'+esc(doc.id)+'"><i data-lucide="download"></i></button></div>'}).join(''):'<div class="pm-ui-panel-note">No documents linked to this meeting.</div>';
            detailHost.innerHTML='<div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Meeting details</h3><p class="pm-ui-panel-note">Persisted project meeting record.</p></div></div><div class="pm-meeting-detail-body"><span class="pm-page-eyebrow"><i data-lucide="calendar-check"></i> Selected meeting</span><h3>'+esc(m.title||'Meeting')+'</h3><div class="pm-ui-chip-row"><span class="pm-status-chip '+statusClass(m.status)+'">'+esc(label(m.status||'scheduled'))+'</span><span class="pm-status-chip">'+esc(m.meeting_type||'Project Meeting')+'</span></div><div class="pm-meeting-detail-grid"><div><span>Project</span><strong>'+esc(m.project_title||'Project')+'</strong></div><div><span>Organizer</span><strong>'+esc(m.created_by_name||'Organizer')+'</strong></div><div><span>Date/time</span><strong>'+esc(dateText(m))+'</strong></div><div><span>Duration</span><strong>'+esc(String(m.duration_minutes||30))+' mins</strong></div></div><section><h4>Attendees</h4><div class="pm-meeting-attendee-strip">'+(attendees.length?attendees.map(function(a){return '<span class="pm-status-chip">'+esc(a.display_name||'Attendee')+'</span>'}).join(''):'<span class="pm-ui-panel-note">No attendees selected.</span>')+'</div></section><section><h4>Agenda</h4><p>'+esc(m.agenda||'Agenda not added yet.')+'</p></section><section><h4>Minutes</h4><p>'+esc(m.minutes||'Minutes not captured yet.')+'</p></section><section><h4>Decisions</h4><p>'+esc(m.decisions||'No decisions recorded yet.')+'</p></section><section><div class="pm-ui-panel-head"><div><h4>Documents</h4><p class="pm-ui-panel-note">Files linked directly to this meeting.</p></div><button class="pm-btn pm-btn-soft" type="button" data-pm-action="upload-document" data-document-project-id="'+esc(m.project_id||'')+'" data-document-link-type="meeting" data-document-link-id="'+esc(m.id)+'"><i data-lucide="paperclip"></i> Attach</button></div><div class="pm-ui-scroll-list">'+documentHtml+'</div></section><div class="pm-meeting-detail-actions"><button class="pm-btn pm-btn-soft" type="button" data-pm-action="open-context-discussion" data-context-type="meeting" data-context-id="'+esc(m.id)+'"><i data-lucide="messages-square"></i> Discuss</button>'+(canManage()?'<button class="pm-btn pm-btn-primary" type="button" data-pm-action="add-action-item" data-meeting-id="'+esc(m.id)+'"><i data-lucide="list-plus"></i> Add Action</button><button class="pm-btn" type="button" data-pm-action="create-meeting" data-meeting-id="'+esc(m.id)+'"><i data-lucide="edit-3"></i> Edit Meeting</button>':'<span class="pm-ui-panel-note">'+esc(lockReason()||'You do not have permission to manage meetings in this project.')+'</span>')+'</div></div>';
            if(add){add.disabled=!canManage();add.setAttribute('data-meeting-id',m.id)}
            if(PM&&typeof PM.applyPermissionState==='function'){PM.applyPermissionState(detailHost);PM.applyPermissionState(actionsHost)}
            actionsHost.innerHTML=actions.length?actions.map(actionRow).join(''):'<div class="pm-ui-row"><span class="pm-ui-dot green"></span><div><div class="pm-ui-row-title">No action items</div><div class="pm-ui-row-sub">Use Add to capture follow-up from this meeting.</div></div></div>';
        }
        // The backend is authoritative; these helpers only stop the page from
        // offering controls that the project role or project lifecycle will reject.
        function canManage(){return !!(state.detail&&state.detail.can_manage)}
        function canConvert(){return !!(state.detail&&state.detail.can_convert_action)}
        function lockReason(){return (state.detail&&state.detail.project_locked)?String(state.detail.project_locked_reason||'This project is closed.'):''}
        function actionRow(a){
            var status=norm(a.status||'open'),linked=parseInt(a.work_item_id||0,10)>0,overdue=false;if(a.due_date&&['done','converted','cancelled'].indexOf(status)===-1){var due=new Date(a.due_date+'T23:59:59');overdue=!isNaN(due.getTime())&&due<new Date()}
            var buttons='';
            if(linked){buttons+='<button class="pm-btn pm-btn-soft" type="button" data-pm-action="open-work-item-detail" data-work-id="'+esc(a.work_item_id)+'">'+esc(a.work_item_code||'Open Work')+'</button>'}
            else if(['open','in_progress'].indexOf(status)!==-1){if(canConvert())buttons+='<button class="pm-btn pm-btn-soft" type="button" data-pm-action="convert-action-item" data-action-id="'+esc(a.id)+'">Convert</button>';if(canManage())buttons+='<button class="pm-btn" type="button" data-pm-action="meeting-action-done" data-action-id="'+esc(a.id)+'">Done</button>'}
            else if(status==='done'&&canManage()){buttons+='<button class="pm-btn" type="button" data-pm-action="meeting-action-reopen" data-action-id="'+esc(a.id)+'">Reopen</button>'}
            buttons+='<button class="pm-btn pm-btn-soft" type="button" data-pm-action="open-context-discussion" data-context-type="meeting_action" data-context-id="'+esc(a.id)+'"><i data-lucide="messages-square"></i> Discuss</button>';
            if(!linked&&canManage()){buttons+='<button class="pm-btn" type="button" data-pm-action="edit-meeting-action" data-meeting-id="'+esc(a.meeting_id)+'" data-action-id="'+esc(a.id)+'">Edit</button>'}
            return '<div class="pm-meeting-action-real"><div class="pm-meeting-action-copy"><div class="pm-ui-chip-row"><span class="pm-status-chip '+priorityClass(a.priority)+'">'+esc(label(a.priority||'normal'))+'</span><span class="pm-status-chip '+statusClass(a.status)+'">'+esc(label(a.status||'open'))+'</span>'+(overdue?'<span class="pm-status-chip pm-status-failed">Overdue</span>':'')+'</div><strong>'+esc(a.title||'Action item')+'</strong><p>'+esc(a.description||'No description added.')+'</p><div class="pm-meeting-action-meta"><span><i data-lucide="user"></i>'+esc(a.owner_name||'Unassigned')+'</span><span><i data-lucide="calendar"></i>'+esc(a.due_date||'No due date')+'</span>'+(linked?'<span class="pm-meeting-action-linked"><i data-lucide="link"></i>'+esc((a.work_item_code||'Work item')+(a.work_item_status?' · '+a.work_item_status:''))+'</span>':'')+'</div></div><div class="pm-meeting-action-controls">'+buttons+'</div></div>';
        }
        function render(){renderKpis();renderList();renderCalendar();renderDetail();if(window.lucide)window.lucide.createIcons()}
        function loadDetail(id){
            var token=++state.detailToken;state.detail=null;renderDetail();
            fetch(detailBase+encodeURIComponent(id),{headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(res){if(!res.ok)throw new Error('HTTP '+res.status);return res.json()}).then(function(json){if(token!==state.detailToken)return;if(!json||!json.success)throw new Error((json&&json.message)||'Meeting detail unavailable');state.detail=json.data||{};renderDetail();if(window.lucide)window.lucide.createIcons()}).catch(function(){if(token!==state.detailToken)return;state.detail=null;var detail=root.querySelector('[data-meeting-detail]');if(detail)detail.innerHTML='<div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Meeting details</h3><p class="pm-ui-panel-note">Unable to load selected meeting.</p></div></div><div class="pm-meeting-detail-empty"><i data-lucide="triangle-alert"></i><strong>Detail unavailable</strong><span>Refresh the page and try again.</span></div>'})
        }
        function load(){
            fetch(listUrl,{headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(res){if(!res.ok)throw new Error('HTTP '+res.status);return res.json()}).then(function(json){state.items=json&&json.data&&Array.isArray(json.data.meetings)?json.data.meetings:[];populateFilters();applyFilters()}).catch(function(){loadErrorMessage='Meetings could not be loaded from the PMS backend.';state.items=[];populateFilters();applyFilters()})
        }
        root.addEventListener('click',function(event){
            var view=event.target.closest('[data-pm-meeting-view]');if(view){state.view=view.getAttribute('data-pm-meeting-view')||'list';root.querySelectorAll('[data-pm-meeting-view]').forEach(function(btn){btn.classList.toggle('pm-is-active',btn===view)});root.querySelector('[data-meeting-panel="list"]').hidden=state.view!=='list';root.querySelector('[data-meeting-panel="calendar"]').hidden=state.view!=='calendar'}
            var meeting=event.target.closest('[data-meeting-id]');if(meeting&&!event.target.closest('[data-pm-action]')){var id=meeting.getAttribute('data-meeting-id');if(id&&String(id)!==String(state.selectedId)){state.selectedId=id;state.detail=null;render();loadDetail(id)}}
            if(event.target.closest('[data-meeting-clear]')){root.querySelectorAll('[data-meeting-filter]').forEach(function(field){field.value=''});applyFilters()}
        });
        root.addEventListener('input',function(event){if(event.target.matches('[data-meeting-filter]'))applyFilters()});
        root.addEventListener('change',function(event){if(event.target.matches('[data-meeting-filter]'))applyFilters()});
        load();
    })();
    </script>
</section>
