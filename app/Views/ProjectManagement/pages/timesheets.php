<section class="pm-ui-page pm-timesheets-page pm-timesheet-workspace" data-pm-page-root="timesheets">
    <div class="pm-projects-hero pm-ts-hero pm-page-command-header">
        <nav class="pm-page-breadcrumbs" aria-label="Breadcrumb">
            <button type="button" data-pm-page="dashboard">Dashboard</button><i data-lucide="chevron-right"></i><span>Timesheets</span>
        </nav>
        <div class="pm-page-title-row">
            <div class="pm-page-command-copy">
                <h1 class="pm-ui-title">Timesheets</h1>
                <p class="pm-ui-subtitle">Log project time, submit entries for review, and keep work-item time totals synchronized.</p>
            </div>
            <div class="pm-actions">
            <button class="pm-btn" type="button" data-ts-action="export"><i data-lucide="download"></i> Export CSV</button>
                <button class="pm-btn pm-btn-primary" type="button" data-ts-action="new"><i data-lucide="plus"></i> Log Time</button>
            </div>
        </div>
    </div>

    <div class="pm-ts-kpis">
        <article class="pm-kpi-card"><div class="pm-kpi-icon"><i data-lucide="calendar-range"></i></div><div><span>This week</span><strong data-ts-kpi="week">0h</strong><small>Filtered project time</small></div></article>
        <article class="pm-kpi-card"><div class="pm-kpi-icon warning"><i data-lucide="send"></i></div><div><span>Submitted</span><strong data-ts-kpi="submitted">0h</strong><small>Waiting for review</small></div></article>
        <article class="pm-kpi-card"><div class="pm-kpi-icon success"><i data-lucide="badge-check"></i></div><div><span>Approved</span><strong data-ts-kpi="approved">0h</strong><small>Accepted project time</small></div></article>
        <article class="pm-kpi-card"><div class="pm-kpi-icon danger"><i data-lucide="circle-x"></i></div><div><span>Rejected</span><strong data-ts-kpi="rejected">0h</strong><small>Needs correction</small></div></article>
    </div>

    <section class="pm-ui-panel pm-ts-filter-panel pm-page-filter-toolbar">
        <div class="pm-filter-grid pm-ts-filter-grid">
            <div class="pm-field"><label>Search</label><input type="search" placeholder="Member, project, work item, notes..." data-ts-filter="search"></div>
            <div class="pm-field"><label>Project</label><select data-ts-filter="project"><option value="">All projects</option></select></div>
            <div class="pm-field"><label>Member</label><select data-ts-filter="member"><option value="">All members</option></select></div>
            <div class="pm-field"><label>Status</label><select data-ts-filter="status"><option value="">All statuses</option><option value="draft">Draft</option><option value="submitted">Submitted</option><option value="approved">Approved</option><option value="rejected">Rejected</option></select></div>
            <div class="pm-field"><label>From</label><input type="date" data-ts-filter="from"></div>
            <div class="pm-field"><label>To</label><input type="date" data-ts-filter="to"></div>
            <div class="pm-field pm-field-action"><label>&nbsp;</label><button class="pm-btn" type="button" data-ts-action="clear"><i data-lucide="rotate-ccw"></i> Clear</button></div>
        </div>
        <div class="pm-ts-week-bar">
            <span class="pm-ts-week-label">Week</span>
            <button class="pm-btn pm-btn-soft" type="button" data-ts-action="week-prev" aria-label="Previous week"><i data-lucide="chevron-left"></i></button>
            <button class="pm-btn" type="button" data-ts-action="week-current">This week</button>
            <button class="pm-btn pm-btn-soft" type="button" data-ts-action="week-next" aria-label="Next week"><i data-lucide="chevron-right"></i></button>
            <strong data-ts-week-range>All dates</strong>
        </div>
    </section>

    <div class="pm-ts-truncation" data-ts-truncation hidden></div>

    <div class="pm-ts-layout">
        <main class="pm-ui-panel pm-ts-register-panel">
            <div class="pm-ui-panel-head">
                <div><h2 class="pm-ui-panel-title"><i data-lucide="list-checks"></i> Time entries</h2><p class="pm-ui-panel-note">Draft entries can be edited. Submitted entries wait for project review. Approved entries are locked.</p></div>
                <span class="pm-status-chip pm-status-info" data-ts-visible>0 entries</span>
            </div>
            <div class="pm-ts-table-wrap">
                <table class="pm-ts-table">
                    <thead><tr><th>Date</th><th>Member / Work</th><th>Project</th><th>Hours</th><th>Status</th><th>Review</th><th></th></tr></thead>
                    <tbody data-ts-list></tbody>
                </table>
            </div>
            <div class="pm-empty-state" data-ts-empty hidden><i data-lucide="timer-off"></i><strong>No time entries found</strong><span>Log project time or clear the filters.</span></div>
        </main>

        <aside class="pm-ts-rail">
            <section class="pm-ui-panel">
                <div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title"><i data-lucide="folder-clock"></i> Time by project</h3><p class="pm-ui-panel-note">Current filtered register.</p></div></div>
                <div class="pm-ui-scroll-list" data-ts-by-project></div>
            </section>
            <section class="pm-ui-panel">
                <div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title"><i data-lucide="clipboard-check"></i> Review queue</h3><p class="pm-ui-panel-note">Submitted entries you can approve or reject.</p></div><span class="pm-status-chip pm-status-warning" data-ts-review-count>0</span></div>
                <div class="pm-ui-scroll-list" data-ts-review></div>
            </section>
        </aside>
    </div>

    <div class="pm-ts-editor-backdrop" data-ts-editor-close hidden></div>
    <aside class="pm-ts-editor" data-ts-editor aria-hidden="true">
        <div class="pm-ts-editor-head"><div><span class="pm-page-eyebrow"><i data-lucide="clock-3"></i> Timesheet entry</span><h2 data-ts-editor-title>Log Time</h2></div><button class="pm-drawer-close" type="button" data-ts-editor-close aria-label="Close"><i data-lucide="x"></i></button></div>
        <form class="pm-ts-editor-body" data-ts-form>
            <input type="hidden" data-ts-id>
            <div class="pm-field"><label>Project *</label><select data-ts-form-field="project"><option value="">Select project</option></select></div>
            <div class="pm-field"><label>Work Item</label><select data-ts-form-field="work" disabled><option value="">Select project first</option></select><small class="pm-field-hint">Optional. Work Item time totals update from these same records.</small></div>
            <div class="pm-field"><label>Your Project Membership *</label><select data-ts-form-field="member" disabled><option value="">Select project first</option></select><small class="pm-field-hint">The Log Time permission records your own project time only.</small></div>
            <div class="pm-drawer-grid-2">
                <div class="pm-field"><label>Work Date *</label><input type="date" data-ts-form-field="date"></div>
                <div class="pm-field"><label>Hours *</label><input type="number" min="0.01" max="24" step="0.25" placeholder="2.5" data-ts-form-field="hours"></div>
            </div>
            <div class="pm-field" data-ts-new-status-field><label>Save As</label><select data-ts-form-field="status"><option value="draft">Draft</option><option value="submitted">Submit for Review</option></select></div>
            <div class="pm-field"><label>Work Summary</label><textarea rows="5" placeholder="What project work was completed?" data-ts-form-field="notes"></textarea></div>
            <div class="pm-ts-rejection-note" data-ts-rejection hidden></div>
            <div class="pm-actions pm-ts-editor-actions"><button class="pm-btn" type="button" data-ts-editor-close>Cancel</button><button class="pm-btn pm-btn-primary" type="submit"><i data-lucide="save"></i> Save Entry</button></div>
        </form>
    </aside>

    <style>
    /* Timesheet-only UI/behavior stays in this page. Shared shell, form and button primitives remain global. */
    .pm-timesheet-workspace{display:grid;gap:14px}
    .pm-ts-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
    .pm-ts-filter-panel{padding:12px}
    .pm-ts-filter-grid{grid-template-columns:minmax(180px,1.4fr) repeat(3,minmax(130px,1fr)) repeat(2,minmax(125px,.8fr)) auto;align-items:end}
    .pm-ts-layout{display:grid;grid-template-columns:minmax(0,1.8fr) minmax(280px,.72fr);gap:12px;align-items:start}
    .pm-ts-rail{display:grid;gap:12px;position:sticky;top:0}
    .pm-ts-table-wrap{overflow:auto}
    .pm-ts-table{width:100%;border-collapse:collapse;min-width:840px}
    .pm-ts-table th{padding:10px 12px;text-align:left;color:var(--pm-text-muted);font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.055em;border-bottom:1px solid var(--pm-border);background:var(--pm-surface-soft)}
    .pm-ts-table td{padding:11px 12px;border-bottom:1px solid var(--pm-border);vertical-align:top;font-size:12px;color:var(--pm-text)}
    .pm-ts-table tbody tr:hover{background:var(--pm-surface-soft)}
    .pm-ts-person{display:grid;gap:3px}.pm-ts-person strong{font-size:12px}.pm-ts-person span{font-size:11px;color:var(--pm-text-muted)}
    .pm-ts-project{display:grid;gap:3px}.pm-ts-project strong{font-size:12px}.pm-ts-project span{font-size:10px;color:var(--pm-text-muted)}
    .pm-ts-hours{font-size:13px;font-weight:700;white-space:nowrap}
    .pm-ts-row-actions{display:flex;gap:5px;justify-content:flex-end;flex-wrap:wrap}.pm-ts-row-actions .pm-btn{min-height:28px;padding:4px 7px;font-size:10px}
    .pm-ts-review-meta{display:grid;gap:2px;font-size:10px;color:var(--pm-text-muted);max-width:180px}
    .pm-ts-rejected-reason{color:var(--pm-danger);font-size:10px;line-height:1.35;margin-top:4px}
    .pm-ts-editor-backdrop{position:fixed;inset:0;background:rgba(15,23,42,.36);z-index:120}
    .pm-ts-editor{position:fixed;z-index:121;top:0;right:0;width:min(520px,96vw);height:100vh;background:var(--pm-surface);border-left:1px solid var(--pm-border);box-shadow:var(--pm-shadow-md);transform:translateX(102%);transition:transform .18s ease;display:grid;grid-template-rows:auto 1fr}
    .pm-ts-editor.pm-is-open{transform:translateX(0)}
    .pm-ts-editor-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:18px;border-bottom:1px solid var(--pm-border)}
    .pm-ts-editor-head h2{margin:5px 0 0;font-size:20px;color:var(--pm-text)}
    .pm-ts-editor-body{padding:16px 18px;overflow:auto;display:grid;gap:12px;align-content:start}
    .pm-ts-editor-actions{justify-content:flex-end;padding-top:4px}
    .pm-ts-rejection-note{padding:10px;border:1px solid var(--pm-danger-border,var(--pm-border));border-radius:8px;background:var(--pm-danger-soft,var(--pm-surface-soft));font-size:11px;color:var(--pm-text)}
    .pm-timesheet-workspace .pm-ui-row{align-items:flex-start}
    .pm-ts-week-bar{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:10px;padding-top:10px;border-top:1px solid var(--pm-border)}
    .pm-ts-week-bar .pm-ts-week-label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.055em;color:var(--pm-text-muted)}
    .pm-ts-week-bar .pm-btn{min-height:28px;padding:4px 9px;font-size:11px}
    .pm-ts-week-bar strong{font-size:12px;color:var(--pm-text)}
    .pm-ts-truncation{padding:9px 12px;border:1px solid var(--pm-warning-border,var(--pm-border));border-radius:8px;background:var(--pm-warning-soft,var(--pm-surface-soft));font-size:11px;color:var(--pm-text)}
    @media(max-width:1180px){.pm-ts-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.pm-ts-filter-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.pm-ts-layout{grid-template-columns:1fr}.pm-ts-rail{grid-template-columns:repeat(2,minmax(0,1fr));position:static}}
    @media(max-width:720px){.pm-ts-kpis,.pm-ts-filter-grid,.pm-ts-rail{grid-template-columns:1fr}.pm-ts-editor{width:100vw}.pm-ts-hero{align-items:flex-start}.pm-ts-hero .pm-actions{width:100%;justify-content:flex-start}}
    .pm-timesheets-page tr.pm-is-deep-linked td{background:var(--pm-primary-soft);border-top:1px solid var(--pm-primary);border-bottom:1px solid var(--pm-primary)}
</style>

    <script>
    (function(){
        // The shell re-runs this script once it is ready; bail on the pre-shell pass
// rather than binding this page's handlers twice.
var root=document.querySelector('[data-pm-page-root="timesheets"]');if(!root||!window.ProjectManagement)return;
        var context=window.ProjectManagementContext||{};
        var PM=window.ProjectManagement||{};
        var urls={list:<?= json_encode(site_url('project-management/timesheets/data')) ?>,projects:<?= json_encode(site_url('project-management/projects/data')) ?>,project:<?= json_encode(site_url('project-management/projects/')) ?>,store:<?= json_encode(site_url('project-management/timesheets/store')) ?>,update:<?= json_encode(site_url('project-management/timesheets/update/')) ?>,submit:<?= json_encode(site_url('project-management/timesheets/submit/')) ?>,review:<?= json_encode(site_url('project-management/timesheets/review/')) ?>};
        var state={items:[],filtered:[],projects:[],projectDetails:{},editing:null,summary:null,meta:null,weekStart:''};
        var editor=root.querySelector('[data-ts-editor]'),backdrop=root.querySelector('[data-ts-editor-close][class*="backdrop"]'),form=root.querySelector('[data-ts-form]');
        function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(m){return({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'})[m]})}
        function apiPath(url){var base=String(context.apiBaseUrl||context.baseUrl||'').replace(/\/$/,'');url=String(url||'');if(base&&url.indexOf(base)===0)url=url.substring(base.length);return url.replace(/^\//,'')}
        function request(url,options){options=options||{};var method=String(options.method||'GET').toUpperCase(),path=apiPath(url);if(method==='GET'&&typeof PM.apiGet==='function')return PM.apiGet(path);if(method==='POST'&&typeof PM.apiPost==='function')return PM.apiPost(path,options.body||{});return Promise.reject(new Error('Unsupported PMS request method.'))}
        function norm(v){return String(v||'').toLowerCase().replace(/[^a-z0-9]+/g,'_').replace(/^_|_$/g,'')}
        function label(v){return String(v||'').replace(/_/g,' ').replace(/\b\w/g,function(c){return c.toUpperCase()})}
        function hours(minutes){var n=(parseInt(minutes||0,10)||0)/60;return (Math.round(n*100)/100).toFixed(n%1?2:0)+'h'}
        function statusClass(status){status=norm(status);if(status==='approved')return'pm-status-active';if(status==='submitted')return'pm-status-warning';if(status==='rejected')return'pm-status-failed';return''}
        function today(){var d=new Date();return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0')}
        function isThisWeek(date){if(!date)return false;var d=new Date(date+'T12:00:00'),n=new Date(),day=(n.getDay()+6)%7,start=new Date(n);start.setDate(n.getDate()-day);start.setHours(0,0,0,0);var end=new Date(start);end.setDate(start.getDate()+7);return d>=start&&d<end}
        function ymd(d){return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0')}
        // Monday-start week, matching the WEEKDAY()-based week used server-side.
        function weekStartOf(dateStr){var d=dateStr?new Date(dateStr+'T12:00:00'):new Date();if(isNaN(d.getTime()))d=new Date();var day=(d.getDay()+6)%7;d.setDate(d.getDate()-day);d.setHours(12,0,0,0);return d}
        function weekEndOf(start){var e=new Date(start);e.setDate(start.getDate()+6);return e}
        function setWeek(startDate){
            var start=weekStartOf(startDate?ymd(startDate):''),end=weekEndOf(start);
            state.weekStart=ymd(start);
            root.querySelector('[data-ts-filter="from"]').value=ymd(start);
            root.querySelector('[data-ts-filter="to"]').value=ymd(end);
            persistWeek();
            load();
        }
        function shiftWeek(deltaWeeks){var base=state.weekStart?weekStartOf(state.weekStart):weekStartOf('');base.setDate(base.getDate()+(deltaWeeks*7));setWeek(base)}
        // The selected week must survive a reload; it previously lived only in
        // two DOM inputs and reset to "all dates" on every navigation.
        function persistWeek(){
            if(typeof URLSearchParams==='undefined'||!window.history||!window.history.replaceState)return;
            try{
                var url=new URL(window.location.href);
                if(state.weekStart)url.searchParams.set('pm_ts_week',state.weekStart);
                else url.searchParams.delete('pm_ts_week');
                window.history.replaceState({},'',url.toString());
            }catch(err){}
        }
        function restoreWeek(){
            if(typeof URLSearchParams==='undefined')return;
            var saved=String(new URLSearchParams(window.location.search||'').get('pm_ts_week')||'');
            if(!/^\d{4}-\d{2}-\d{2}$/.test(saved))return;
            var start=weekStartOf(saved),end=weekEndOf(start);
            state.weekStart=ymd(start);
            root.querySelector('[data-ts-filter="from"]').value=ymd(start);
            root.querySelector('[data-ts-filter="to"]').value=ymd(end);
        }
        function renderWeekRange(){
            var node=root.querySelector('[data-ts-week-range]');if(!node)return;
            var from=root.querySelector('[data-ts-filter="from"]').value,to=root.querySelector('[data-ts-filter="to"]').value;
            node.textContent=(from||to)?((from||'…')+' → '+(to||'…')):'All dates';
        }
        function searchText(t){return[t.display_name,t.project_title,t.project_code,t.item_code,t.work_item_title,t.notes,t.status].join(' ').toLowerCase()}
        function populateFilters(){
            var projects={},members={};state.items.forEach(function(t){if(t.project_id)projects[String(t.project_id)]=t.project_title||t.project_code||('Project #'+t.project_id);var key=t.user_id?String(t.user_id):('name:'+String(t.display_name||''));if(t.display_name)members[key]=t.display_name});
            var p=root.querySelector('[data-ts-filter="project"]'),pv=p.value;p.innerHTML='<option value="">All projects</option>'+Object.keys(projects).sort(function(a,b){return projects[a].localeCompare(projects[b])}).map(function(id){return'<option value="'+esc(id)+'">'+esc(projects[id])+'</option>'}).join('');p.value=pv;
            var m=root.querySelector('[data-ts-filter="member"]'),mv=m.value;m.innerHTML='<option value="">All members</option>'+Object.keys(members).sort(function(a,b){return members[a].localeCompare(members[b])}).map(function(id){return'<option value="'+esc(id)+'">'+esc(members[id])+'</option>'}).join('');m.value=mv;
        }
        function applyFilters(){var q=(root.querySelector('[data-ts-filter="search"]').value||'').trim().toLowerCase(),project=root.querySelector('[data-ts-filter="project"]').value,status=root.querySelector('[data-ts-filter="status"]').value,member=root.querySelector('[data-ts-filter="member"]').value,from=root.querySelector('[data-ts-filter="from"]').value,to=root.querySelector('[data-ts-filter="to"]').value;state.filtered=state.items.filter(function(t){if(q&&searchText(t).indexOf(q)===-1)return false;if(project&&String(t.project_id)!==String(project))return false;if(status&&norm(t.status)!==norm(status))return false;if(member){var key=t.user_id?String(t.user_id):('name:'+String(t.display_name||''));if(key!==member)return false}if(from&&String(t.work_date||'')<from)return false;if(to&&String(t.work_date||'')>to)return false;return true});render()}
        // Totals prefer the server summary, which is computed over the complete
        // filtered set. Summing the visible rows understated every KPI once the
        // register hit its row cap. When a client-only refinement (free-text
        // search or a name-keyed member) is active the server summary no longer
        // describes what is on screen, so we fall back to the visible rows and
        // say so.
        function clientOnlyFilterActive(){
            var q=(root.querySelector('[data-ts-filter="search"]').value||'').trim();
            var member=root.querySelector('[data-ts-filter="member"]').value||'';
            return q!==''||member.indexOf('name:')===0;
        }
        function renderKpis(){
            var useServer=!!state.summary&&!clientOnlyFilterActive(),values;
            if(useServer){
                values={week:parseInt(state.summary.this_week_minutes||0,10)||0,submitted:parseInt(state.summary.submitted_minutes||0,10)||0,approved:parseInt(state.summary.approved_minutes||0,10)||0,rejected:parseInt(state.summary.rejected_minutes||0,10)||0};
            }else{
                var sum=function(status){return state.filtered.reduce(function(a,t){return a+(norm(t.status)===status?(parseInt(t.minutes||0,10)||0):0)},0)};
                values={week:state.filtered.reduce(function(a,t){return a+(isThisWeek(t.work_date)?(parseInt(t.minutes||0,10)||0):0)},0),submitted:sum('submitted'),approved:sum('approved'),rejected:sum('rejected')};
            }
            ['week','submitted','approved','rejected'].forEach(function(key){var n=root.querySelector('[data-ts-kpi="'+key+'"]');if(n)n.textContent=hours(values[key])});
            var note=root.querySelector('[data-ts-kpi="week"]');
            if(note&&note.parentNode){var small=note.parentNode.querySelector('small');if(small)small.textContent=useServer?'Complete selected period':'Visible rows only'}
        }
        function renderTruncation(){
            var box=root.querySelector('[data-ts-truncation]');if(!box)return;
            var meta=state.meta||{};
            if(meta.truncated){
                box.hidden=false;
                box.innerHTML='<strong>Partial register.</strong> Showing the first '+esc(meta.returned||0)+' of '+esc(meta.total||0)+' matching entries. Narrow the date range, project or member to see the rest. Totals above and the CSV export cover the complete filtered set.';
            }else{box.hidden=true;box.innerHTML=''}
        }
        function rowHtml(t){var st=norm(t.status||'draft'),actions='<button class="pm-btn pm-btn-soft" type="button" data-pm-action="open-context-discussion" data-context-type="timesheet" data-context-id="'+esc(t.id)+'"><i data-lucide="messages-square"></i> Discuss</button>';if((st==='draft'||st==='rejected')&&!!t.is_own){actions+='<button class="pm-btn" type="button" data-ts-action="edit" data-ts-id="'+esc(t.id)+'">Edit</button><button class="pm-btn pm-btn-soft" type="button" data-ts-action="submit" data-ts-id="'+esc(t.id)+'">Submit</button>'}if(st==='submitted'&&t.can_review){actions+='<button class="pm-btn pm-btn-soft" type="button" data-ts-action="approve" data-ts-id="'+esc(t.id)+'">Approve</button><button class="pm-btn" type="button" data-ts-action="reject" data-ts-id="'+esc(t.id)+'">Reject</button>'}var review='';if(st==='approved')review='<span>Reviewed by '+esc(t.reviewed_by_name||'Project reviewer')+'</span><span>'+esc(t.reviewed_at||t.approved_at||'')+'</span>';else if(st==='rejected')review='<span>Rejected by '+esc(t.reviewed_by_name||'Project reviewer')+'</span><span>'+esc(t.reviewed_at||'')+'</span><div class="pm-ts-rejected-reason">'+esc(t.rejection_reason||'Correction requested')+'</div>';else if(st==='submitted')review='<span>Submitted '+esc(t.submitted_at||'')+'</span>';else review='<span>Not submitted</span>';return'<tr data-timesheet-id="'+esc(t.id)+'"><td>'+esc(t.work_date||'—')+'</td><td><div class="pm-ts-person"><strong>'+esc(t.display_name||'Project Member')+'</strong><span>'+(t.item_code?esc(t.item_code+' · '+(t.work_item_title||'Work item')):'Project-level time')+'</span><span>'+esc(t.notes||'No work summary')+'</span></div></td><td><div class="pm-ts-project"><strong>'+esc(t.project_title||'Project')+'</strong><span>'+esc(t.project_code||'')+'</span></div></td><td><span class="pm-ts-hours">'+esc(hours(t.minutes))+'</span></td><td><span class="pm-status-chip '+statusClass(st)+'">'+esc(label(st))+'</span></td><td><div class="pm-ts-review-meta">'+review+'</div></td><td><div class="pm-ts-row-actions">'+actions+'</div></td></tr>'}
        function renderList(){var body=root.querySelector('[data-ts-list]');body.innerHTML=state.filtered.map(rowHtml).join('');root.querySelector('[data-ts-visible]').textContent=state.filtered.length+' entr'+(state.filtered.length===1?'y':'ies');root.querySelector('[data-ts-empty]').hidden=state.filtered.length>0}
        function focusTimesheetDeepLink(){if(typeof URLSearchParams==='undefined')return;var id=Number(new URLSearchParams(window.location.search||'').get('pm_timesheet_id')||0);if(id<=0)return;var row=root.querySelector('[data-timesheet-id="'+id+'"]');if(!row)return;root.querySelectorAll('tr.pm-is-deep-linked').forEach(function(n){n.classList.remove('pm-is-deep-linked')});row.classList.add('pm-is-deep-linked');window.setTimeout(function(){row.scrollIntoView({block:'center',behavior:'smooth'})},30)}
        function renderByProject(){var map={};state.filtered.forEach(function(t){var key=String(t.project_id||0);if(!map[key])map[key]={title:t.project_title||'Project',code:t.project_code||'',minutes:0,count:0};map[key].minutes+=parseInt(t.minutes||0,10)||0;map[key].count++});var arr=Object.keys(map).map(function(k){return map[k]}).sort(function(a,b){return b.minutes-a.minutes});root.querySelector('[data-ts-by-project]').innerHTML=arr.length?arr.map(function(p){return'<div class="pm-ui-row"><span class="pm-ui-dot"></span><div><div class="pm-ui-row-title">'+esc(p.title)+'</div><div class="pm-ui-row-sub">'+esc(p.code)+' · '+p.count+' entr'+(p.count===1?'y':'ies')+'</div></div><span class="pm-status-chip pm-status-info">'+esc(hours(p.minutes))+'</span></div>'}).join(''):'<div class="pm-ui-row"><span class="pm-ui-dot"></span><div><div class="pm-ui-row-title">No project time</div><div class="pm-ui-row-sub">The current filter has no entries.</div></div></div>'}
        function renderReview(){var queue=state.filtered.filter(function(t){return norm(t.status)==='submitted'&&!!t.can_review});root.querySelector('[data-ts-review-count]').textContent=queue.length;root.querySelector('[data-ts-review]').innerHTML=queue.length?queue.map(function(t){return'<div class="pm-ui-row"><span class="pm-ui-dot orange"></span><div><div class="pm-ui-row-title">'+esc(t.display_name||'Member')+' · '+esc(hours(t.minutes))+'</div><div class="pm-ui-row-sub">'+esc(t.project_title||'Project')+(t.item_code?' · '+esc(t.item_code):'')+'</div><div class="pm-actions"><button class="pm-btn pm-btn-soft" type="button" data-ts-action="approve" data-ts-id="'+esc(t.id)+'">Approve</button><button class="pm-btn" type="button" data-ts-action="reject" data-ts-id="'+esc(t.id)+'">Reject</button></div></div></div>'}).join(''):'<div class="pm-ui-row"><span class="pm-ui-dot green"></span><div><div class="pm-ui-row-title">Nothing waiting</div><div class="pm-ui-row-sub">No submitted entries currently require your review.</div></div></div>'}
        function render(){renderKpis();renderList();renderByProject();renderReview();renderTruncation();renderWeekRange();if(window.lucide)window.lucide.createIcons();focusTimesheetDeepLink()}
        // Date, project and status filters are applied server-side so the summary
        // and the truncation counters describe the same set the table shows.
        function serverQuery(extra){
            var params=[];
            var from=root.querySelector('[data-ts-filter="from"]').value,to=root.querySelector('[data-ts-filter="to"]').value;
            var project=root.querySelector('[data-ts-filter="project"]').value,status=root.querySelector('[data-ts-filter="status"]').value;
            var member=root.querySelector('[data-ts-filter="member"]').value;
            if(from)params.push('date_from='+encodeURIComponent(from));
            if(to)params.push('date_to='+encodeURIComponent(to));
            if(project)params.push('project_id='+encodeURIComponent(project));
            if(status)params.push('status='+encodeURIComponent(status));
            if(member&&member.indexOf('name:')!==0)params.push('user_id='+encodeURIComponent(member));
            Object.keys(extra||{}).forEach(function(k){params.push(encodeURIComponent(k)+'='+encodeURIComponent(extra[k]))});
            return params.length?('?'+params.join('&')):'';
        }
        function load(){Promise.all([request(urls.list+serverQuery({limit:250})),request(urls.projects+'?limit=200')]).then(function(r){state.items=Array.isArray(r[0].timesheets)?r[0].timesheets:[];state.summary=r[0].summary&&typeof r[0].summary==='object'?r[0].summary:null;state.meta=r[0].meta&&typeof r[0].meta==='object'?r[0].meta:null;state.projects=Array.isArray(r[1].projects)?r[1].projects:[];populateFilters();applyFilters()}).catch(function(e){state.items=[];state.summary=null;state.meta=null;state.projects=[];populateFilters();applyFilters();var empty=root.querySelector('[data-ts-empty]');empty.hidden=false;empty.querySelector('span').textContent=e.message||'Timesheets could not be loaded.'})}
        function projectDetail(id){if(!id)return Promise.resolve({members:[],work_items:[]});if(state.projectDetails[id])return Promise.resolve(state.projectDetails[id]);return request(urls.project+encodeURIComponent(id)).then(function(d){state.projectDetails[id]=d;return d})}
        function populateProjectForm(selected){var sel=root.querySelector('[data-ts-form-field="project"]');sel.innerHTML='<option value="">Select project</option>'+state.projects.map(function(p){var id=p.id||p.project_id||'',title=p.title||p.name||'Untitled Project',code=p.project_code||p.code||'';return'<option value="'+esc(id)+'"'+(selected&&String(selected)===String(id)?' selected':'')+'>'+esc(title+(code?' · '+code:''))+'</option>'}).join('')}
        function hydrateProjectForm(projectId,selectedWork,selectedUser,selectedName){var work=root.querySelector('[data-ts-form-field="work"]'),member=root.querySelector('[data-ts-form-field="member"]');if(!projectId){work.innerHTML='<option value="">Select project first</option>';member.innerHTML='<option value="">Select project first</option>';work.disabled=true;member.disabled=true;return Promise.resolve()}work.innerHTML='<option value="">Loading...</option>';member.innerHTML='<option value="">Loading...</option>';work.disabled=true;member.disabled=true;return projectDetail(projectId).then(function(d){var items=Array.isArray(d.work_items)?d.work_items:[],members=Array.isArray(d.members)?d.members:[],ownMembers=members.filter(function(m){var uid=m.user_id||'';return context.userId&&String(context.userId)===String(uid)});work.innerHTML='<option value="">No work item / project-level time</option>'+items.map(function(i){var id=i.id||i.work_item_id||'',code=i.item_code||i.code||'WI';return'<option value="'+esc(id)+'"'+(selectedWork&&String(selectedWork)===String(id)?' selected':'')+'>'+esc(code+' · '+(i.title||'Work item'))+'</option>'}).join('');work.disabled=false;if(ownMembers.length){member.innerHTML=ownMembers.map(function(m){var id=m.id||m.project_member_id||'',uid=m.user_id||'',name=m.display_name||'Project Member';return'<option value="'+esc(id)+'" data-user-id="'+esc(uid)+'" data-name="'+esc(name)+'" selected>'+esc(name+(m.role_name?' · '+m.role_name:''))+'</option>'}).join('');member.disabled=false}else{member.innerHTML='<option value="">You are not an active member of this project</option>';member.disabled=true}})}
        function openEditor(item){state.editing=item||null;populateProjectForm(item?item.project_id:'');root.querySelector('[data-ts-id]').value=item?item.id:'';root.querySelector('[data-ts-form-field="date"]').value=item?(item.work_date||today()):today();root.querySelector('[data-ts-form-field="date"]').max=today();root.querySelector('[data-ts-form-field="hours"]').value=item?((parseInt(item.minutes||0,10)||0)/60):'';root.querySelector('[data-ts-form-field="notes"]').value=item?(item.notes||''):'';root.querySelector('[data-ts-form-field="status"]').value='draft';root.querySelector('[data-ts-new-status-field]').hidden=!!item;root.querySelector('[data-ts-editor-title]').textContent=item?'Edit Time Entry':'Log Time';var reject=root.querySelector('[data-ts-rejection]');if(item&&norm(item.status)==='rejected'){reject.hidden=false;reject.innerHTML='<strong>Rejected:</strong> '+esc(item.rejection_reason||'Correction requested. Saving changes returns this entry to Draft.')}else{reject.hidden=true;reject.innerHTML=''};editor.classList.add('pm-is-open');editor.setAttribute('aria-hidden','false');root.querySelector('.pm-ts-editor-backdrop').hidden=false;hydrateProjectForm(item?item.project_id:'',item?item.work_item_id:'',item?item.user_id:'',item?item.display_name:'');if(window.lucide)window.lucide.createIcons()}
        function closeEditor(){editor.classList.remove('pm-is-open');editor.setAttribute('aria-hidden','true');root.querySelector('.pm-ts-editor-backdrop').hidden=true;state.editing=null}
        function saveForm(e){e.preventDefault();var project=root.querySelector('[data-ts-form-field="project"]').value,work=root.querySelector('[data-ts-form-field="work"]').value,member=root.querySelector('[data-ts-form-field="member"]'),opt=member.options[member.selectedIndex],hoursValue=parseFloat(root.querySelector('[data-ts-form-field="hours"]').value||'0'),date=root.querySelector('[data-ts-form-field="date"]').value,notes=root.querySelector('[data-ts-form-field="notes"]').value,status=root.querySelector('[data-ts-form-field="status"]').value;if(!project||!member.value||!hoursValue||hoursValue<=0){window.alert('Project, your active project membership and positive hours are required.');return}var payload={project_id:project,work_item_id:work||null,project_member_id:member.value,user_id:opt?opt.getAttribute('data-user-id'):null,display_name:opt?opt.getAttribute('data-name'):'',hours:hoursValue,work_date:date,notes:notes};var url;if(state.editing){url=urls.update+encodeURIComponent(state.editing.id)}else{url=urls.store;payload.status=status}request(url,{method:'POST',body:payload}).then(function(){closeEditor();load()}).catch(function(err){window.alert(err.message||'Unable to save timesheet.')})}
        function submitEntry(id){request(urls.submit+encodeURIComponent(id),{method:'POST',body:{}}).then(load).catch(function(e){window.alert(e.message||'Unable to submit timesheet.')})}
        function reviewEntry(id,decision){var body={decision:decision};if(decision==='rejected'){var reason=window.prompt('Reason for rejection');if(!reason)return;body.reason=reason}request(urls.review+encodeURIComponent(id),{method:'POST',body:body}).then(load).catch(function(e){window.alert(e.message||'Unable to review timesheet.')})}
        // Spreadsheets evaluate a cell that starts with = + - or @ as a formula,
        // and notes/names/rejection reasons are user-written free text. Quoting
        // alone does not stop that, so the value is prefixed with a tab.
        function csvValue(v){var s=String(v==null?'':v);if(/^[=+\-@\t\r]/.test(s))s='\t'+s;return '"'+s.replace(/"/g,'""')+'"'}
        function buildCsv(rows){return '\ufeff'+rows.map(function(r){return r.map(csvValue).join(',')}).join('\r\n')}
        function downloadCsv(csv,name){var blob=new Blob([csv],{type:'text/csv;charset=utf-8;'}),a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download=name;document.body.appendChild(a);a.click();a.remove();setTimeout(function(){URL.revokeObjectURL(a.href)},500)}
        // Exports the complete filtered set, not the capped on-screen page.
        function exportCsv(){
            var btn=root.querySelector('[data-ts-action="export"]');if(btn)btn.disabled=true;
            request(urls.list+serverQuery({export:1})).then(function(r){
                var items=Array.isArray(r.timesheets)?r.timesheets:[];
                var q=(root.querySelector('[data-ts-filter="search"]').value||'').trim().toLowerCase();
                var member=root.querySelector('[data-ts-filter="member"]').value||'';
                if(q)items=items.filter(function(t){return searchText(t).indexOf(q)!==-1});
                if(member.indexOf('name:')===0)items=items.filter(function(t){return('name:'+String(t.display_name||''))===member});
                var rows=[['Date','Member','Project Code','Project','Work Item','Work Item Title','Hours','Status','Notes','Reviewed By','Rejection Reason']];
                items.forEach(function(t){rows.push([t.work_date||'',t.display_name||'',t.project_code||'',t.project_title||'',t.item_code||'',t.work_item_title||'',((parseInt(t.minutes||0,10)||0)/60).toFixed(2),t.status||'',t.notes||'',t.reviewed_by_name||'',t.rejection_reason||''])});
                var totalMinutes=items.reduce(function(a,t){return a+(parseInt(t.minutes||0,10)||0)},0);
                rows.push([]);
                rows.push(['Total entries',items.length,'','','','',(totalMinutes/60).toFixed(2),'','','','']);
                downloadCsv(buildCsv(rows),'pms-timesheets-'+today()+'.csv');
            }).catch(function(e){window.alert(e.message||'Unable to export timesheets.')}).then(function(){if(btn)btn.disabled=false});
        }
        root.addEventListener('click',function(e){var btn=e.target.closest('[data-ts-action]');if(btn){var action=btn.getAttribute('data-ts-action'),id=btn.getAttribute('data-ts-id'),item=state.items.find(function(t){return String(t.id)===String(id)});if(action==='new')openEditor(null);if(action==='edit'&&item)openEditor(item);if(action==='submit'&&id)submitEntry(id);if(action==='approve'&&id)reviewEntry(id,'approved');if(action==='reject'&&id)reviewEntry(id,'rejected');if(action==='clear'){root.querySelectorAll('[data-ts-filter]').forEach(function(f){f.value=''});state.weekStart='';persistWeek();load()}if(action==='export')exportCsv();if(action==='week-prev')shiftWeek(-1);if(action==='week-next')shiftWeek(1);if(action==='week-current')setWeek(null)}if(e.target.closest('[data-ts-editor-close]'))closeEditor()});
        root.addEventListener('input',function(e){if(e.target.matches('[data-ts-filter="search"]'))applyFilters()});
        root.addEventListener('change',function(e){
            if(e.target.matches('[data-ts-filter="from"]')||e.target.matches('[data-ts-filter="to"]')){state.weekStart='';persistWeek()}
            // Date, project, status and id-keyed member filters are resolved
            // server-side, so they need a reload rather than a local re-filter.
            if(e.target.matches('[data-ts-filter]')&&!e.target.matches('[data-ts-filter="search"]'))load();
            else if(e.target.matches('[data-ts-filter="search"]'))applyFilters();
            if(e.target.matches('[data-ts-form-field="project"]'))hydrateProjectForm(e.target.value,'','','');
        });
        form.addEventListener('submit',saveForm);restoreWeek();load();
    })();
    </script>
</section>
