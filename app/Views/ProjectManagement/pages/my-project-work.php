<section class="pm-ui-page pm-my-work-page pm-work-redesign-page" data-pm-page-root="my-project-work">
    <header class="pm-work-command-head">
        <nav class="pm-page-breadcrumbs" aria-label="Breadcrumb">
            <button type="button" data-pm-page="dashboard">Dashboard</button><i data-lucide="chevron-right"></i><span>Work</span><i data-lucide="chevron-right"></i><strong>My Work</strong>
        </nav>
        <div class="pm-work-command-row">
            <div>
                <h1 class="pm-ui-title">My Work</h1>
                <p class="pm-ui-subtitle" data-my-work-subtitle>Loading your prioritized project work from the PMS backend.</p>
            </div>
            <div class="pm-actions">
                <button class="pm-btn" type="button" data-pm-action="log-timesheet"><i data-lucide="timer"></i> Log Time</button>
                <button class="pm-btn pm-btn-primary" type="button" data-pm-action="create-work-item"><i data-lucide="plus"></i> Add Work</button>
            </div>
        </div>
        <nav class="pm-work-local-tabs" aria-label="Work views">
            <button type="button" class="pm-is-active" data-pm-page="my-project-work" aria-current="page"><i data-lucide="circle-check-big"></i> My Work</button>
            <button type="button" data-pm-page="work-items"><i data-lucide="list-filter"></i> All Work</button>
            <button type="button" data-pm-page="board"><i data-lucide="columns-3"></i> Board</button>
        </nav>
    </header>

    <div class="pm-my-work-kpi-strip" data-my-work-kpis>
        <div class="pm-my-work-kpi-cell"><span class="pm-work-kpi-icon pm-tone-blue"><i data-lucide="inbox"></i></span><div><small>Assigned</small><strong data-my-kpi="assigned">—</strong><span>Open work assigned to you</span></div></div>
        <div class="pm-my-work-kpi-cell"><span class="pm-work-kpi-icon pm-tone-orange"><i data-lucide="calendar-alert"></i></span><div><small>Due today</small><strong data-my-kpi="due">—</strong><span data-my-kpi-note="due">Items needing attention today</span></div></div>
        <div class="pm-my-work-kpi-cell"><span class="pm-work-kpi-icon pm-tone-red"><i data-lucide="ban"></i></span><div><small>Blocked</small><strong data-my-kpi="blocked">—</strong><span>Assigned work currently blocked</span></div></div>
        <div class="pm-my-work-kpi-cell"><span class="pm-work-kpi-icon pm-tone-green"><i data-lucide="timer"></i></span><div><small>Logged time (week)</small><strong data-my-kpi="logged">—</strong><span>Your project time this week</span></div></div>
    </div>

    <div class="pm-my-work-filter-bar pm-page-filter-toolbar">
        <div class="pm-field pm-my-work-search"><label>Search</label><div class="pm-input-with-icon"><i data-lucide="search"></i><input type="search" placeholder="Search my assigned work" data-my-work-filter="search"></div></div>
        <div class="pm-field"><label>Project</label><select data-my-work-filter="project"><option value="">All my projects</option></select></div>
        <div class="pm-field"><label>Status</label><select data-my-work-filter="status"><option value="">All statuses</option></select></div>
        <div class="pm-field"><label>Type</label><select data-my-work-filter="type"><option value="">All types</option></select></div>
        <div class="pm-field"><label>Attention</label><select data-my-work-filter="attention"><option value="">All assigned</option><option value="overdue">Overdue</option><option value="today">Due today</option><option value="blocked">Blocked</option></select></div>
        <div class="pm-ui-filter-actions"><button class="pm-btn" type="button" data-my-work-action="reset-filters"><i data-lucide="rotate-ccw"></i> Reset</button></div>
    </div>

    <div class="pm-my-work-loading" data-my-work-loading>
        <div class="pm-spinner" aria-hidden="true"></div>
        <div><strong>Loading your project work</strong><span>Assignments, meetings, milestones and timesheets are being prepared.</span></div>
    </div>
    <div class="pm-ui-panel pm-my-work-error" data-my-work-error hidden>
        <div class="pm-ui-panel-body"><strong>Unable to load My Work.</strong><p class="pm-ui-panel-note" data-my-work-error-message>Check the PMS API and try again.</p><button class="pm-btn" type="button" data-my-work-action="reload"><i data-lucide="refresh-cw"></i> Retry</button></div>
    </div>

    <div data-my-work-content hidden>
        <div class="pm-my-work-primary-grid">
            <section class="pm-my-work-queue-panel">
                <header class="pm-my-work-panel-head">
                    <div><h2><i data-lucide="list-todo"></i> My Work Queue</h2><p><span data-my-work-visible>0</span> assigned items · ordered by urgency and due date.</p></div>
                    <button class="pm-btn pm-btn-soft" type="button" data-pm-page="work-items"><i data-lucide="arrow-up-right"></i> Work Items</button>
                </header>
                <div class="pm-my-work-table-head"><span>Work item</span><span>Project</span><span>Status</span><span>Due date</span><span>Priority</span><span>Type</span><span></span></div>
                <div class="pm-my-work-queue" data-my-work-list="work-items"></div>
            </section>

            <aside class="pm-my-work-side-stack">
                <section class="pm-my-work-side-card">
                    <header><div><h3><i data-lucide="calendar-clock"></i> Upcoming Meetings</h3><p>Meetings you organize or attend.</p></div><button class="pm-link-btn" type="button" data-pm-page="meetings">View all</button></header>
                    <div class="pm-my-work-side-list" data-my-work-list="meetings"></div>
                </section>
                <section class="pm-my-work-side-card">
                    <header><div><h3><i data-lucide="activity"></i> Recent Activity</h3><p>Latest updates across your active projects.</p></div><button class="pm-link-btn" type="button" data-my-work-action="reload">Refresh</button></header>
                    <div class="pm-my-work-side-list pm-my-work-activity" data-my-work-list="activity"></div>
                </section>
            </aside>
        </div>

        <div class="pm-my-work-secondary-grid">
            <section class="pm-my-work-side-card">
                <header><div><h3><i data-lucide="list-checks"></i> Meeting Actions</h3><p>Open follow-up actions assigned to you.</p></div></header>
                <div class="pm-my-work-side-list" data-my-work-list="actions"></div>
            </section>
            <section class="pm-my-work-side-card">
                <header><div><h3><i data-lucide="flag"></i> My Milestones</h3><p>Project checkpoints you own.</p></div><button class="pm-link-btn" type="button" data-pm-page="milestones">View all</button></header>
                <div class="pm-my-work-side-list" data-my-work-list="milestones"></div>
            </section>
            <section class="pm-my-work-side-card">
                <header><div><h3><i data-lucide="clock-3"></i> My Timesheets</h3><p>Drafts, submissions and entries needing correction.</p></div><button class="pm-link-btn" type="button" data-pm-page="timesheets">View all</button></header>
                <div class="pm-my-work-side-list" data-my-work-list="timesheets"></div>
            </section>
            <section class="pm-my-work-side-card" data-my-review-panel hidden>
                <header><div><h3><i data-lucide="badge-check"></i> Review Queue</h3><p>Submitted project time awaiting your decision.</p></div><span class="pm-status-chip pm-status-warning" data-my-review-count>0 pending</span></header>
                <div class="pm-my-work-side-list" data-my-work-list="reviews"></div>
            </section>
        </div>
    </div>
</section>

<style>
.pm-my-work-page{display:grid;gap:16px}.pm-work-command-head{display:grid;gap:10px}.pm-work-command-row{display:flex;align-items:flex-end;justify-content:space-between;gap:20px}.pm-work-command-row .pm-ui-title{margin:0}.pm-work-local-tabs{display:inline-grid;grid-template-columns:repeat(3,minmax(130px,1fr));align-self:start;width:min(440px,100%);border:1px solid var(--pm-border);border-radius:var(--pm-radius-control);background:var(--pm-surface);overflow:hidden}.pm-work-local-tabs button{min-height:40px;padding:0 14px;border:0;border-right:1px solid var(--pm-border-soft);background:transparent;color:var(--pm-text-muted);font:inherit;font-size:13px;font-weight:600;display:flex;align-items:center;justify-content:center;gap:8px;cursor:pointer}.pm-work-local-tabs button:last-child{border-right:0}.pm-work-local-tabs button.pm-is-active{background:var(--pm-primary-soft);color:var(--pm-primary);box-shadow:inset 0 -2px 0 var(--pm-primary)}.pm-work-local-tabs svg{width:15px;height:15px}.pm-my-work-kpi-strip{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);background:var(--pm-surface);overflow:hidden}.pm-my-work-kpi-cell{min-width:0;padding:14px 16px;display:grid;grid-template-columns:30px minmax(0,1fr);gap:10px;border-right:1px solid var(--pm-border-soft)}.pm-my-work-kpi-cell:last-child{border-right:0}.pm-my-work-kpi-cell small{display:block;color:var(--pm-text-muted);font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.04em}.pm-my-work-kpi-cell strong{display:block;margin-top:6px;color:var(--pm-text);font-size:25px;line-height:1;font-weight:700}.pm-my-work-kpi-cell div>span{display:block;margin-top:5px;color:var(--pm-text-soft);font-size:11px}.pm-work-kpi-icon{width:28px;height:28px;border-radius:6px;display:grid;place-items:center;background:var(--pm-primary-soft);color:var(--pm-primary)}.pm-work-kpi-icon svg{width:15px;height:15px}.pm-work-kpi-icon.pm-tone-orange{background:var(--pm-warning-soft);color:var(--pm-warning)}.pm-work-kpi-icon.pm-tone-red{background:var(--pm-danger-soft);color:var(--pm-danger)}.pm-work-kpi-icon.pm-tone-green{background:var(--pm-success-soft);color:var(--pm-success)}.pm-my-work-filter-bar{display:grid;grid-template-columns:minmax(220px,1.3fr) repeat(4,minmax(130px,.8fr)) auto;gap:10px;align-items:end;padding:12px;border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);background:var(--pm-surface)}.pm-my-work-filter-bar .pm-field{margin:0}.pm-input-with-icon{position:relative}.pm-input-with-icon>svg{position:absolute;left:11px;top:50%;width:15px;height:15px;transform:translateY(-50%);color:var(--pm-text-soft);pointer-events:none}.pm-input-with-icon input{padding-left:34px}.pm-my-work-loading{display:flex;align-items:center;gap:12px;min-height:90px;padding:18px;border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);background:var(--pm-surface)}.pm-my-work-loading>div:last-child{display:grid;gap:3px}.pm-my-work-loading span{color:var(--pm-text-muted);font-size:12px}.pm-my-work-primary-grid{display:grid;grid-template-columns:minmax(0,1.55fr) minmax(300px,.65fr);gap:14px;align-items:start}.pm-my-work-queue-panel,.pm-my-work-side-card{border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);background:var(--pm-surface);box-shadow:var(--pm-shadow-sm);overflow:hidden}.pm-my-work-panel-head,.pm-my-work-side-card>header{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:13px 14px;border-bottom:1px solid var(--pm-border-soft)}.pm-my-work-panel-head h2,.pm-my-work-side-card h3{margin:0;color:var(--pm-text);font-size:15px;font-weight:700;display:flex;align-items:center;gap:7px}.pm-my-work-panel-head svg,.pm-my-work-side-card h3 svg{width:16px;height:16px}.pm-my-work-panel-head p,.pm-my-work-side-card header p{margin:4px 0 0;color:var(--pm-text-muted);font-size:11px}.pm-my-work-table-head,.pm-my-work-row{display:grid;grid-template-columns:minmax(280px,1.6fr) minmax(150px,.8fr) 110px 120px 100px 90px 28px;gap:10px;align-items:center}.pm-my-work-table-head{padding:9px 14px;background:var(--pm-surface-soft);border-bottom:1px solid var(--pm-border);color:var(--pm-text-soft);font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.04em}.pm-my-work-row{width:100%;padding:10px 14px;border:0;border-bottom:1px solid var(--pm-border-soft);background:transparent;text-align:left;color:var(--pm-text);cursor:pointer}.pm-my-work-row:hover{background:var(--pm-surface-soft)}.pm-my-work-row:last-child{border-bottom:0}.pm-my-work-item-cell{display:grid;gap:3px;min-width:0}.pm-my-work-item-line{display:flex;align-items:center;gap:7px;min-width:0}.pm-my-work-row-code{color:var(--pm-primary);font-size:11px;font-weight:700;white-space:nowrap}.pm-my-work-item-title{font-size:12px;font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.pm-my-work-item-cell small{color:var(--pm-text-muted);font-size:10px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.pm-my-work-project-cell{display:grid;gap:2px}.pm-my-work-project-cell strong{font-size:11px}.pm-my-work-project-cell small{color:var(--pm-text-muted);font-size:10px}.pm-my-work-due-cell{display:grid;gap:2px;white-space:nowrap;font-size:11px}.pm-my-work-due-danger{color:var(--pm-danger);font-weight:700}.pm-my-work-due-warning{color:var(--pm-warning);font-weight:700}.pm-my-work-row-more{width:28px;height:28px;border:0;border-radius:6px;background:transparent;color:var(--pm-text-muted);display:grid;place-items:center}.pm-my-work-side-stack{display:grid;gap:12px}.pm-my-work-side-list{padding:2px 12px 10px}.pm-my-work-side-list .pm-ui-row{padding:10px 2px;border-top:1px solid var(--pm-border-soft)}.pm-my-work-side-list .pm-ui-row:first-child{border-top:0}.pm-my-work-secondary-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-top:14px}.pm-my-work-activity{display:block}.pm-my-work-activity .pm-ui-row{display:grid;grid-template-columns:18px minmax(0,1fr);gap:8px}.pm-my-work-empty{display:grid;justify-items:start;gap:4px;padding:18px 4px;color:var(--pm-text-muted)}.pm-my-work-empty strong{color:var(--pm-text);font-size:13px}.pm-my-work-empty i{width:18px;height:18px;color:var(--pm-text-soft)}@media(max-width:1180px){.pm-my-work-primary-grid{grid-template-columns:1fr}.pm-my-work-side-stack{grid-template-columns:repeat(2,minmax(0,1fr))}.pm-my-work-filter-bar{grid-template-columns:repeat(3,minmax(0,1fr))}.pm-my-work-secondary-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:900px){.pm-my-work-kpi-strip{grid-template-columns:repeat(2,minmax(0,1fr))}.pm-my-work-kpi-cell{border-bottom:1px solid var(--pm-border-soft)}.pm-work-command-row{align-items:flex-start;flex-direction:column}.pm-my-work-table-head{display:none}.pm-my-work-row{grid-template-columns:1fr 110px 28px}.pm-my-work-row>[data-my-col="project"],.pm-my-work-row>[data-my-col="due"],.pm-my-work-row>[data-my-col="priority"],.pm-my-work-row>[data-my-col="type"]{display:none}.pm-my-work-side-stack{grid-template-columns:1fr}}@media(max-width:680px){.pm-my-work-filter-bar,.pm-my-work-secondary-grid,.pm-my-work-kpi-strip{grid-template-columns:1fr}.pm-my-work-kpi-cell{border-right:0}.pm-work-local-tabs{width:100%}.pm-work-command-row .pm-actions{width:100%;display:grid;grid-template-columns:1fr 1fr}.pm-my-work-row{grid-template-columns:1fr 28px}.pm-my-work-row>[data-my-col="status"]{display:none}}

/* Phase 1 responsive alignment correction */

.pm-my-work-page{min-width:0;max-width:100%;container-type:inline-size}.pm-my-work-page>*{min-width:0}.pm-my-work-primary-grid,.pm-my-work-queue-panel,.pm-my-work-side-stack,.pm-my-work-filter-bar{min-width:0;max-width:100%}.pm-my-work-filter-bar>*{min-width:0}.pm-my-work-filter-bar input,.pm-my-work-filter-bar select{width:100%;min-width:0}.pm-my-work-row>*{min-width:0}
@container (max-width:1260px){.pm-my-work-primary-grid{grid-template-columns:1fr}.pm-my-work-side-stack{grid-template-columns:repeat(2,minmax(0,1fr))}.pm-my-work-filter-bar{grid-template-columns:repeat(3,minmax(0,1fr))}.pm-my-work-secondary-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@container (max-width:980px){.pm-my-work-table-head{display:none}.pm-my-work-row{grid-template-columns:minmax(0,1fr) 110px 100px 28px}.pm-my-work-row>[data-my-col="project"],.pm-my-work-row>[data-my-col="priority"],.pm-my-work-row>[data-my-col="type"]{display:none}.pm-my-work-kpi-strip{grid-template-columns:repeat(2,minmax(0,1fr))}.pm-my-work-kpi-cell{border-bottom:1px solid var(--pm-border-soft)}.pm-work-command-row{align-items:flex-start;flex-direction:column}}
@container (max-width:720px){.pm-my-work-side-stack,.pm-my-work-secondary-grid,.pm-my-work-filter-bar{grid-template-columns:1fr}.pm-my-work-row{grid-template-columns:minmax(0,1fr) 28px}.pm-my-work-row>[data-my-col="status"],.pm-my-work-row>[data-my-col="due"]{display:none}.pm-my-work-kpi-strip{grid-template-columns:1fr}.pm-my-work-kpi-cell{border-right:0}.pm-work-local-tabs{width:100%;grid-template-columns:repeat(3,minmax(0,1fr))}.pm-work-local-tabs button{padding-inline:8px}.pm-work-command-row .pm-actions{width:100%;display:grid;grid-template-columns:1fr 1fr}}

</style>
<script>
(function () {
    'use strict';

    var root = document.querySelector('[data-pm-page-root="my-project-work"]');
    if (!root || !window.ProjectManagement) return;

    var state = { data: null, workItems: [] };
    var api = window.ProjectManagement;

    function qs(selector) { return root.querySelector(selector); }
    function qsa(selector) { return Array.prototype.slice.call(root.querySelectorAll(selector)); }
    function esc(value) {
        return String(value == null ? '' : value).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
    }
    function label(value) {
        return String(value || '').replace(/_/g, ' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); });
    }
    function chipClass(value) {
        var v = String(value || '').toLowerCase();
        if (v.indexOf('block') !== -1 || v.indexOf('reject') !== -1 || v.indexOf('delay') !== -1 || v === 'critical') return 'pm-status-blocked';
        if (v.indexOf('review') !== -1 || v.indexOf('risk') !== -1 || v.indexOf('submit') !== -1 || v === 'high') return 'pm-status-warning';
        if (v.indexOf('progress') !== -1 || v.indexOf('scheduled') !== -1 || v.indexOf('question') !== -1) return 'pm-status-info';
        if (v.indexOf('done') !== -1 || v.indexOf('complete') !== -1 || v.indexOf('approve') !== -1 || v.indexOf('convert') !== -1 || v === 'healthy') return 'pm-status-active';
        return '';
    }
    function dotClass(value) {
        var v = String(value || '').toLowerCase();
        if (v.indexOf('block') !== -1 || v.indexOf('reject') !== -1 || v.indexOf('delay') !== -1 || v === 'critical') return 'red';
        if (v.indexOf('review') !== -1 || v.indexOf('risk') !== -1 || v.indexOf('submit') !== -1 || v === 'high') return 'orange';
        if (v.indexOf('done') !== -1 || v.indexOf('complete') !== -1 || v.indexOf('approve') !== -1) return 'green';
        return 'cyan';
    }
    function emptyHtml(icon, title, note) {
        return '<div class="pm-my-work-empty"><i data-lucide="' + esc(icon) + '"></i><strong>' + esc(title) + '</strong><span>' + esc(note) + '</span></div>';
    }
    function formatDate(value, withTime) {
        if (!value) return 'Not set';
        var normalized = String(value).replace(' ', 'T');
        var date = new Date(normalized);
        if (isNaN(date.getTime())) return String(value);
        var opts = withTime ? { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' } : { day: '2-digit', month: 'short', year: 'numeric' };
        return new Intl.DateTimeFormat(undefined, opts).format(date);
    }
    function relativeTime(value) {
        if (!value) return '';
        var date = new Date(String(value).replace(' ', 'T'));
        if (isNaN(date.getTime())) return formatDate(value, true);
        var diff = Date.now() - date.getTime();
        var mins = Math.floor(diff / 60000);
        if (mins < 1) return 'Just now';
        if (mins < 60) return mins + 'm ago';
        var hours = Math.floor(mins / 60);
        if (hours < 24) return hours + 'h ago';
        var days = Math.floor(hours / 24);
        if (days < 7) return days + 'd ago';
        return formatDate(value, false);
    }
    function dueText(item) {
        if (!item || !item.due_date) return '<span>No due date</span>';
        if (item.is_overdue) return '<span class="pm-my-work-due-danger">Overdue · ' + esc(formatDate(item.due_date, false)) + '</span>';
        if (item.is_due_today) return '<span class="pm-my-work-due-warning">Due today</span>';
        return '<span>Due ' + esc(formatDate(item.due_date, false)) + '</span>';
    }
    function renderKpis(summary) {
        summary = summary || {};
        var assigned = qs('[data-my-kpi="assigned"]');
        var due = qs('[data-my-kpi="due"]');
        var blocked = qs('[data-my-kpi="blocked"]');
        var logged = qs('[data-my-kpi="logged"]');
        if (assigned) assigned.textContent = String(summary.assigned_open || 0);
        if (due) due.textContent = String(summary.due_today || 0);
        if (blocked) blocked.textContent = String(summary.blocked || 0);
        if (logged) logged.textContent = String(summary.this_week_hours || 0) + 'h';
        var dueNote = qs('[data-my-kpi-note="due"]');
        if (dueNote) dueNote.textContent = (summary.overdue || 0) + ' overdue · ' + (summary.due_today || 0) + ' due today';
    }
    function fillSelect(selector, values, firstLabel) {
        var select = qs(selector);
        if (!select) return;
        var current = select.value;
        var unique = [];
        (values || []).forEach(function (entry) {
            if (!entry || !entry.value || unique.some(function (x) { return String(x.value) === String(entry.value); })) return;
            unique.push(entry);
        });
        unique.sort(function (a, b) { return String(a.label).localeCompare(String(b.label)); });
        select.innerHTML = '<option value="">' + esc(firstLabel) + '</option>' + unique.map(function (entry) { return '<option value="' + esc(entry.value) + '">' + esc(entry.label) + '</option>'; }).join('');
        if (unique.some(function (entry) { return String(entry.value) === String(current); })) select.value = current;
    }
    function hydrateFilters(data) {
        fillSelect('[data-my-work-filter="project"]', (data.projects || []).map(function (p) { return { value: p.project_id, label: (p.project_code ? p.project_code + ' · ' : '') + p.project_title }; }), 'All my projects');
        fillSelect('[data-my-work-filter="status"]', (data.work_items || []).map(function (w) { return { value: w.status, label: label(w.status) }; }), 'All statuses');
        fillSelect('[data-my-work-filter="type"]', (data.work_items || []).map(function (w) { return { value: w.work_type, label: w.work_type }; }), 'All types');
    }
    function filteredWorkItems() {
        var search = (qs('[data-my-work-filter="search"]') || {}).value || '';
        var project = (qs('[data-my-work-filter="project"]') || {}).value || '';
        var status = (qs('[data-my-work-filter="status"]') || {}).value || '';
        var type = (qs('[data-my-work-filter="type"]') || {}).value || '';
        var attention = (qs('[data-my-work-filter="attention"]') || {}).value || '';
        search = search.trim().toLowerCase();
        return (state.workItems || []).filter(function (item) {
            var haystack = [item.item_code, item.title, item.project_title, item.work_type, item.assigned_team_name, item.status, item.priority].join(' ').toLowerCase();
            if (search && haystack.indexOf(search) === -1) return false;
            if (project && String(item.project_id) !== String(project)) return false;
            if (status && String(item.status) !== String(status)) return false;
            if (type && String(item.work_type) !== String(type)) return false;
            if (attention === 'overdue' && !item.is_overdue) return false;
            if (attention === 'today' && !item.is_due_today) return false;
            if (attention === 'blocked' && !item.is_blocked) return false;
            return !item.is_closed;
        });
    }
    function renderWorkQueue() {
        var host = qs('[data-my-work-list="work-items"]');
        if (!host) return;
        var items = filteredWorkItems();
        var visible = qs('[data-my-work-visible]');
        if (visible) visible.textContent = String(items.length);
        if (!items.length) {
            host.innerHTML = emptyHtml('check-circle-2', 'No assigned work matches', 'Adjust the filters or create a new project Work Item.');
            refreshIcons();
            return;
        }
        host.innerHTML = items.map(function (item) {
            var due = item.is_overdue ? '<span class="pm-my-work-due-danger">' + esc(formatDate(item.due_date, false)) + '</span><small>Overdue</small>' : (item.is_due_today ? '<span class="pm-my-work-due-warning">Today</span><small>Due today</small>' : '<span>' + esc(formatDate(item.due_date, false)) + '</span><small>' + (item.due_date ? 'Due date' : 'Not scheduled') + '</small>');
            return '<button class="pm-my-work-row" type="button" data-pm-action="open-work-item-detail" data-work-id="' + esc(item.id) + '">' +
                '<span class="pm-my-work-item-cell"><span class="pm-my-work-item-line"><span class="pm-my-work-row-code">' + esc(item.item_code || 'WORK') + '</span><span class="pm-my-work-item-title">' + esc(item.title || 'Work Item') + '</span></span><small>' + esc(item.description || item.summary || 'Open project work') + '</small></span>' +
                '<span class="pm-my-work-project-cell" data-my-col="project"><strong>' + esc(item.project_title || 'Project') + '</strong><small>' + esc(item.assigned_team_name || item.project_code || '') + '</small></span>' +
                '<span data-my-col="status"><span class="pm-status-chip ' + chipClass(item.status) + '">' + esc(label(item.status)) + '</span></span>' +
                '<span class="pm-my-work-due-cell" data-my-col="due">' + due + '</span>' +
                '<span data-my-col="priority"><span class="pm-status-chip ' + chipClass(item.priority) + '">' + esc(label(item.priority || 'Normal')) + '</span></span>' +
                '<span data-my-col="type"><span class="pm-status-chip">' + esc(item.work_type || 'Task') + '</span></span>' +
                '<span class="pm-my-work-row-more"><i data-lucide="chevron-right"></i></span>' +
            '</button>';
        }).join('');
        refreshIcons();
    }
    function renderMeetings(meetings) {
        var host = qs('[data-my-work-list="meetings"]');
        if (!host) return;
        meetings = (meetings || []).slice(0, 8);
        if (!meetings.length) { host.innerHTML = emptyHtml('calendar-check', 'No upcoming meetings', 'Meetings you attend or organize will appear here.'); refreshIcons(); return; }
        host.innerHTML = meetings.map(function (meeting) {
            return '<button class="pm-ui-row pm-click-row pm-my-work-row" type="button" data-pm-action="open-meeting-detail" data-meeting-id="' + esc(meeting.id) + '"><span class="pm-ui-dot cyan"></span><div class="pm-my-work-row-main"><div class="pm-ui-row-title">' + esc(meeting.title || 'Meeting') + '</div><div class="pm-ui-row-sub">' + esc(meeting.project_title || 'Project') + ' · ' + esc(formatDate(meeting.scheduled_at, true)) + '</div><div class="pm-my-work-row-meta"><span class="pm-status-chip ' + chipClass(meeting.status) + '">' + esc(label(meeting.status)) + '</span>' + (Number(meeting.open_action_count || 0) ? '<span class="pm-status-chip">' + esc(meeting.open_action_count) + ' open actions</span>' : '') + '</div></div><i data-lucide="chevron-right"></i></button>';
        }).join('');
        refreshIcons();
    }
    function renderActions(actions) {
        var host = qs('[data-my-work-list="actions"]');
        if (!host) return;
        actions = (actions || []).slice(0, 8);
        if (!actions.length) { host.innerHTML = emptyHtml('badge-check', 'No open meeting actions', 'Assigned follow-up actions will appear here.'); refreshIcons(); return; }
        host.innerHTML = actions.map(function (action) {
            return '<div class="pm-ui-row"><span class="pm-ui-dot ' + (action.is_overdue ? 'red' : 'orange') + '"></span><div class="pm-my-work-row-main"><div class="pm-ui-row-title">' + esc(action.title || 'Meeting Action') + '</div><div class="pm-ui-row-sub">' + esc(action.project_title || 'Project') + ' · ' + (action.is_overdue ? '<span class="pm-my-work-due-danger">Overdue</span>' : esc(action.due_date ? 'Due ' + formatDate(action.due_date, false) : 'No due date')) + '</div><div class="pm-my-work-row-meta"><span class="pm-status-chip ' + chipClass(action.priority) + '">' + esc(label(action.priority || 'Normal')) + '</span><span class="pm-status-chip">' + esc(action.meeting_title || 'Meeting') + '</span></div></div><div class="pm-my-work-row-actions"><button class="pm-btn pm-btn-soft" type="button" data-pm-action="open-meeting-detail" data-meeting-id="' + esc(action.meeting_id) + '">Meeting</button><button class="pm-btn" type="button" data-my-work-action="complete-action" data-action-id="' + esc(action.id) + '">Done</button>' + (!Number(action.work_item_id || 0) ? '<button class="pm-btn pm-btn-primary" type="button" data-my-work-action="convert-action" data-action-id="' + esc(action.id) + '">Convert</button>' : '') + '</div></div>';
        }).join('');
        refreshIcons();
    }
    function renderMilestones(milestones) {
        var host = qs('[data-my-work-list="milestones"]');
        if (!host) return;
        milestones = (milestones || []).slice(0, 8);
        if (!milestones.length) { host.innerHTML = emptyHtml('flag', 'No milestones assigned', 'Milestones you own will appear here.'); refreshIcons(); return; }
        host.innerHTML = milestones.map(function (m) {
            var progress = Math.max(0, Math.min(100, Number(m.progress || 0)));
            return '<div class="pm-ui-row"><span class="pm-ui-dot ' + dotClass(m.health || m.status) + '"></span><div class="pm-my-work-row-main"><div class="pm-ui-row-title">' + esc(m.title || 'Milestone') + '</div><div class="pm-ui-row-sub">' + esc(m.project_title || 'Project') + ' · ' + (m.is_overdue ? '<span class="pm-my-work-due-danger">Overdue</span>' : esc(m.due_date ? 'Due ' + formatDate(m.due_date, false) : 'No due date')) + '</div><div class="pm-my-work-row-meta"><span class="pm-status-chip ' + chipClass(m.status) + '">' + esc(label(m.status)) + '</span><span class="pm-status-chip ' + chipClass(m.health) + '">' + esc(label(m.health)) + '</span><div class="pm-my-work-progress"><span data-my-progress="' + progress + '"></span></div><span class="pm-ui-panel-note">' + progress + '%</span></div></div><button class="pm-btn pm-btn-soft" type="button" data-pm-action="open-project-page" data-project-id="' + esc(m.project_id) + '">Project</button></div>';
        }).join('');
        Array.prototype.slice.call(host.querySelectorAll('[data-my-progress]')).forEach(function (bar) {
            bar.style.width = Math.max(0, Math.min(100, Number(bar.getAttribute('data-my-progress') || 0))) + '%';
        });
        refreshIcons();
    }
    function renderTimesheets(timesheets) {
        var host = qs('[data-my-work-list="timesheets"]');
        if (!host) return;
        var attention = (timesheets || []).filter(function (row) { return ['draft', 'submitted', 'rejected'].indexOf(String(row.status || '').toLowerCase()) !== -1; }).slice(0, 8);
        if (!attention.length) { host.innerHTML = emptyHtml('clock-3', 'No timesheet follow-up', 'Draft, submitted or rejected entries will appear here.'); refreshIcons(); return; }
        host.innerHTML = attention.map(function (row) {
            var status = String(row.status || '').toLowerCase();
            var action = status === 'draft' ? '<button class="pm-btn pm-btn-primary" type="button" data-my-work-action="submit-timesheet" data-timesheet-id="' + esc(row.id) + '">Submit</button>' : (status === 'rejected' ? '<button class="pm-btn pm-btn-soft" type="button" data-pm-page="timesheets">Correct</button>' : '<span class="pm-status-chip pm-status-warning">Awaiting review</span>');
            return '<div class="pm-ui-row"><span class="pm-ui-dot ' + dotClass(status) + '"></span><div class="pm-my-work-row-main"><div class="pm-ui-row-title">' + esc(row.project_title || 'Project') + (row.item_code ? ' · ' + esc(row.item_code) : '') + '</div><div class="pm-ui-row-sub">' + esc(row.hours || 0) + 'h · ' + esc(formatDate(row.work_date, false)) + (row.notes ? ' · ' + esc(row.notes) : '') + '</div><div class="pm-my-work-row-meta"><span class="pm-status-chip ' + chipClass(status) + '">' + esc(label(status)) + '</span>' + (row.rejection_reason ? '<span class="pm-status-chip pm-status-blocked">' + esc(row.rejection_reason) + '</span>' : '') + '</div></div><div class="pm-my-work-row-actions">' + action + '</div></div>';
        }).join('');
        refreshIcons();
    }
    function renderReviews(rows) {
        var panel = qs('[data-my-review-panel]');
        var host = qs('[data-my-work-list="reviews"]');
        var count = qs('[data-my-review-count]');
        rows = rows || [];
        if (panel) panel.hidden = !rows.length;
        if (count) count.textContent = rows.length + ' pending';
        if (!host) return;
        if (!rows.length) { host.innerHTML = ''; return; }
        host.innerHTML = rows.slice(0, 8).map(function (row) {
            return '<div class="pm-ui-row"><span class="pm-ui-dot orange"></span><div class="pm-my-work-row-main"><div class="pm-ui-row-title">' + esc(row.display_name || 'Project Member') + ' · ' + esc(row.hours || 0) + 'h</div><div class="pm-ui-row-sub">' + esc(row.project_title || 'Project') + (row.item_code ? ' · ' + esc(row.item_code) : '') + ' · ' + esc(formatDate(row.work_date, false)) + '</div></div><div class="pm-my-work-row-actions"><button class="pm-btn pm-btn-soft" type="button" data-my-work-action="reject-timesheet" data-timesheet-id="' + esc(row.id) + '">Reject</button><button class="pm-btn pm-btn-primary" type="button" data-my-work-action="approve-timesheet" data-timesheet-id="' + esc(row.id) + '">Approve</button></div></div>';
        }).join('');
        refreshIcons();
    }
    function renderActivity(rows) {
        var host = qs('[data-my-work-list="activity"]');
        if (!host) return;
        rows = (rows || []).slice(0, 16);
        if (!rows.length) { host.innerHTML = emptyHtml('activity', 'No project activity yet', 'Activity from your active projects will appear here.'); refreshIcons(); return; }
        host.innerHTML = rows.map(function (event) {
            return '<div class="pm-ui-row"><span class="pm-ui-dot ' + dotClass(event.action_key) + '"></span><div class="pm-my-work-row-main"><div class="pm-ui-row-title">' + esc(event.message || 'Project updated') + '</div><div class="pm-ui-row-sub">' + esc(event.project_title || 'Project') + ' · ' + esc(event.actor_name || 'ERP User') + ' · ' + esc(relativeTime(event.created_at)) + '</div></div><button class="pm-btn pm-btn-soft" type="button" data-pm-action="open-project-page" data-project-id="' + esc(event.project_id) + '">Open</button></div>';
        }).join('');
        refreshIcons();
    }
    function refreshIcons() { if (window.ProjectManagement && typeof window.ProjectManagement.initLucide === 'function') window.ProjectManagement.initLucide(); }
    function render(data) {
        state.data = data || {};
        state.workItems = Array.isArray(state.data.work_items) ? state.data.work_items : [];
        renderKpis(state.data.summary || {});
        hydrateFilters(state.data);
        var identity = state.data.identity || {};
        var subtitle = qs('[data-my-work-subtitle]');
        if (subtitle) subtitle.textContent = (identity.display_name || 'ERP User') + ' · ' + (identity.project_count || 0) + ' active project membership' + (Number(identity.project_count || 0) === 1 ? '' : 's') + ' · project work only.';
        renderWorkQueue();
        renderMeetings(state.data.meetings || []);
        renderActions(state.data.meeting_actions || []);
        renderMilestones(state.data.milestones || []);
        renderTimesheets(state.data.timesheets || []);
        renderReviews(state.data.review_queue || []);
        renderActivity(state.data.activity || []);
    }
    function load() {
        var loading = qs('[data-my-work-loading]');
        var content = qs('[data-my-work-content]');
        var error = qs('[data-my-work-error]');
        if (loading) loading.hidden = false;
        if (content) content.hidden = true;
        if (error) error.hidden = true;
        api.apiGet('my-work/data').then(function (data) {
            render(data || {});
            if (loading) loading.hidden = true;
            if (content) content.hidden = false;
            refreshIcons();
        }).catch(function (err) {
            if (loading) loading.hidden = true;
            if (error) error.hidden = false;
            var msg = qs('[data-my-work-error-message]');
            if (msg) msg.textContent = err.message || 'The My Project Work API could not be loaded.';
            refreshIcons();
        });
    }
    function resetFilters() {
        qsa('[data-my-work-filter]').forEach(function (node) { node.value = ''; });
        renderWorkQueue();
    }
    function postAction(path, payload, successTitle, successMessage) {
        return api.apiPost(path, payload || {}).then(function () {
            api.showToast(successTitle, successMessage, 'success');
            return load();
        }).catch(function (err) {
            api.showToast('Action failed', err.message || 'The PMS backend rejected this action.', 'danger');
        });
    }

    root.addEventListener('input', function (event) {
        if (event.target.matches('[data-my-work-filter]')) renderWorkQueue();
    });
    root.addEventListener('change', function (event) {
        if (event.target.matches('[data-my-work-filter]')) renderWorkQueue();
    });
    root.addEventListener('click', function (event) {
        var button = event.target.closest('[data-my-work-action]');
        if (!button) return;
        event.preventDefault();
        var action = button.getAttribute('data-my-work-action');
        if (action === 'reload') { load(); return; }
        if (action === 'reset-filters') { resetFilters(); return; }
        if (action === 'complete-action') {
            postAction('meetings/action-items/update/' + encodeURIComponent(button.getAttribute('data-action-id') || ''), { status: 'done' }, 'Action completed', 'The meeting action was marked Done.');
            return;
        }
        if (action === 'convert-action') {
            postAction('meetings/action-items/convert/' + encodeURIComponent(button.getAttribute('data-action-id') || ''), {}, 'Work item created', 'The meeting action was converted into project work.');
            return;
        }
        if (action === 'submit-timesheet') {
            postAction('timesheets/submit/' + encodeURIComponent(button.getAttribute('data-timesheet-id') || ''), {}, 'Timesheet submitted', 'The time entry was submitted for review.');
            return;
        }
        if (action === 'approve-timesheet') {
            postAction('timesheets/review/' + encodeURIComponent(button.getAttribute('data-timesheet-id') || ''), { decision: 'approved' }, 'Timesheet approved', 'The submitted time entry was approved.');
            return;
        }
        if (action === 'reject-timesheet') {
            var reason = window.prompt('Rejection reason');
            if (reason === null) return;
            reason = String(reason || '').trim();
            if (!reason) { api.showToast('Reason required', 'Enter a reason before rejecting project time.', 'warning'); return; }
            postAction('timesheets/review/' + encodeURIComponent(button.getAttribute('data-timesheet-id') || ''), { decision: 'rejected', reason: reason }, 'Timesheet rejected', 'The member can now correct and resubmit the entry.');
        }
    });

    window.PMSMyProjectWorkPage = { reload: load };
    load();
}());
</script>
</section>

<style>
/* Work module adaptive density: scale against the usable PMS content width, not the browser viewport. */
.pm-my-work-page{--pm-work-gap:clamp(10px,1cqi,16px);--pm-work-pad:clamp(10px,.9cqi,14px);--pm-work-control:clamp(34px,3.1cqi,40px);gap:var(--pm-work-gap)}
.pm-my-work-page .pm-work-command-head{gap:clamp(7px,.65cqi,10px)}
.pm-my-work-page .pm-ui-title{font-size:clamp(24px,2.15cqi,32px);line-height:1.08}
.pm-my-work-page .pm-ui-subtitle{font-size:clamp(11px,.9cqi,13px);line-height:1.35}
.pm-my-work-page .pm-work-command-row{gap:clamp(10px,1.2cqi,20px)}
.pm-my-work-page .pm-work-local-tabs{width:min(clamp(360px,33cqi,440px),100%)}
.pm-my-work-page .pm-work-local-tabs button{min-height:var(--pm-work-control);font-size:clamp(11px,.9cqi,13px);padding-inline:clamp(8px,.9cqi,14px)}
.pm-my-work-page .pm-my-work-kpi-cell{padding:clamp(10px,.95cqi,14px) clamp(11px,1.05cqi,16px);grid-template-columns:clamp(26px,2.1cqi,30px) minmax(0,1fr);gap:clamp(7px,.65cqi,10px)}
.pm-my-work-page .pm-work-kpi-icon{width:clamp(26px,2.15cqi,30px);height:clamp(26px,2.15cqi,30px)}
.pm-my-work-page .pm-my-work-kpi-cell strong{font-size:clamp(21px,1.9cqi,25px)}
.pm-my-work-page .pm-my-work-kpi-cell small,.pm-my-work-page .pm-my-work-kpi-cell div>span{font-size:clamp(9px,.78cqi,11px)}
.pm-my-work-page .pm-my-work-filter-bar{gap:clamp(7px,.7cqi,10px);padding:var(--pm-work-pad)}
.pm-my-work-page .pm-my-work-filter-bar input,.pm-my-work-page .pm-my-work-filter-bar select,.pm-my-work-page .pm-my-work-filter-bar .pm-btn{min-height:var(--pm-work-control);font-size:clamp(11px,.9cqi,13px)}
.pm-my-work-page .pm-my-work-primary-grid{gap:clamp(10px,.9cqi,14px)}
.pm-my-work-page .pm-my-work-panel-head,.pm-my-work-page .pm-my-work-side-card>header{padding:clamp(10px,.9cqi,13px) clamp(11px,1cqi,14px)}
.pm-my-work-page .pm-my-work-table-head,.pm-my-work-page .pm-my-work-row{grid-template-columns:minmax(240px,1.6fr) minmax(130px,.8fr) minmax(92px,.55fr) minmax(104px,.6fr) minmax(82px,.48fr) minmax(72px,.42fr) 28px;gap:clamp(6px,.62cqi,10px)}
.pm-my-work-page .pm-my-work-table-head{padding:clamp(7px,.62cqi,9px) clamp(10px,1cqi,14px);font-size:clamp(9px,.68cqi,10px)}
.pm-my-work-page .pm-my-work-row{padding:clamp(8px,.72cqi,10px) clamp(10px,1cqi,14px)}
.pm-my-work-page .pm-my-work-item-title{font-size:clamp(11px,.86cqi,12px)}
.pm-my-work-page .pm-my-work-row-code,.pm-my-work-page .pm-my-work-project-cell strong,.pm-my-work-page .pm-my-work-due-cell{font-size:clamp(10px,.78cqi,11px)}
.pm-my-work-page .pm-my-work-item-cell small,.pm-my-work-page .pm-my-work-project-cell small{font-size:clamp(9px,.7cqi,10px)}
@container (max-width:1320px){.pm-my-work-page .pm-my-work-primary-grid{grid-template-columns:1fr}.pm-my-work-page .pm-my-work-side-stack{grid-template-columns:repeat(2,minmax(0,1fr))}.pm-my-work-page .pm-my-work-filter-bar{grid-template-columns:repeat(3,minmax(0,1fr))}}
@container (max-width:1040px){.pm-my-work-page .pm-my-work-kpi-strip{grid-template-columns:repeat(2,minmax(0,1fr))}.pm-my-work-page .pm-my-work-table-head{display:none}.pm-my-work-page .pm-my-work-row{grid-template-columns:minmax(0,1fr) minmax(92px,.45fr) minmax(82px,.4fr) 28px}.pm-my-work-page .pm-my-work-row>[data-my-col="project"],.pm-my-work-page .pm-my-work-row>[data-my-col="priority"],.pm-my-work-page .pm-my-work-row>[data-my-col="type"]{display:none}}
@container (max-width:760px){.pm-my-work-page .pm-my-work-filter-bar{grid-template-columns:repeat(2,minmax(0,1fr))}.pm-my-work-page .pm-my-work-side-stack,.pm-my-work-page .pm-my-work-secondary-grid{grid-template-columns:1fr}.pm-my-work-page .pm-work-command-row{align-items:flex-start;flex-direction:column}.pm-my-work-page .pm-work-command-row .pm-actions{width:100%;display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}.pm-my-work-page .pm-my-work-row{grid-template-columns:minmax(0,1fr) minmax(86px,.4fr) 28px}.pm-my-work-page .pm-my-work-row>[data-my-col="due"]{display:none}}
@container (max-width:520px){.pm-my-work-page .pm-my-work-filter-bar,.pm-my-work-page .pm-my-work-kpi-strip{grid-template-columns:1fr}.pm-my-work-page .pm-work-local-tabs{width:100%;grid-template-columns:repeat(3,minmax(0,1fr))}.pm-my-work-page .pm-work-command-row .pm-actions{grid-template-columns:1fr}.pm-my-work-page .pm-my-work-row{grid-template-columns:minmax(0,1fr) 28px}.pm-my-work-page .pm-my-work-row>[data-my-col="status"]{display:none}}
</style>
<style>
/* Selected Work design lock — My Work */
.pm-my-work-page{width:100%;max-width:1440px;margin:0 auto;display:grid;gap:14px;container-type:inline-size}
.pm-my-work-page .pm-work-command-head{display:grid;gap:12px}
.pm-my-work-page .pm-page-breadcrumbs{min-height:24px}
.pm-my-work-page .pm-work-command-row{align-items:center}
.pm-my-work-page .pm-ui-title{font-size:30px;line-height:1.08;letter-spacing:-.02em}
.pm-my-work-page .pm-ui-subtitle{margin-top:4px;font-size:13px}
.pm-my-work-page .pm-actions .pm-btn{min-height:40px;padding-inline:16px}
.pm-my-work-page .pm-work-local-tabs{width:430px;min-height:40px;border-color:var(--pm-border)}
.pm-my-work-page .pm-work-local-tabs button{min-height:40px;font-size:13px}
.pm-my-work-page .pm-my-work-kpi-strip{min-height:104px}
.pm-my-work-page .pm-my-work-kpi-cell{grid-template-columns:32px minmax(0,1fr);padding:16px 18px;align-items:start}
.pm-my-work-page .pm-work-kpi-icon{width:30px;height:30px}
.pm-my-work-page .pm-my-work-kpi-cell small{font-size:10px}
.pm-my-work-page .pm-my-work-kpi-cell strong{margin-top:8px;font-size:27px}
.pm-my-work-page .pm-my-work-kpi-cell div>span{font-size:11px}
.pm-my-work-page .pm-my-work-filter-bar{grid-template-columns:minmax(220px,1.25fr) repeat(4,minmax(130px,.8fr)) auto;gap:10px;padding:12px 14px}
.pm-my-work-page .pm-my-work-primary-grid{grid-template-columns:minmax(0,1.8fr) minmax(300px,.72fr);gap:14px}
.pm-my-work-page .pm-my-work-panel-head,.pm-my-work-page .pm-my-work-side-card>header{padding:14px 16px}
.pm-my-work-page .pm-my-work-table-head,.pm-my-work-page .pm-my-work-row{grid-template-columns:minmax(290px,1.7fr) minmax(150px,.82fr) 108px 116px 92px 78px 28px;gap:10px}
.pm-my-work-page .pm-my-work-table-head{padding:9px 16px}
.pm-my-work-page .pm-my-work-row{padding:10px 16px;min-height:62px}
.pm-my-work-page .pm-my-work-item-title{font-size:12px}
.pm-my-work-page .pm-my-work-side-stack{gap:12px}
.pm-my-work-page .pm-my-work-side-card{box-shadow:none}
.pm-my-work-page .pm-my-work-side-list{padding:4px 14px 10px}
.pm-my-work-page .pm-my-work-secondary-grid{margin-top:0}
@container (max-width:1160px){
  .pm-my-work-page .pm-my-work-primary-grid{grid-template-columns:1fr}
  .pm-my-work-page .pm-my-work-side-stack{grid-template-columns:repeat(2,minmax(0,1fr))}
  .pm-my-work-page .pm-my-work-filter-bar{grid-template-columns:repeat(3,minmax(0,1fr))}
}
@container (max-width:900px){
  .pm-my-work-page .pm-work-command-row{align-items:flex-start;flex-direction:column}
  .pm-my-work-page .pm-work-command-row .pm-actions{width:100%;justify-content:flex-start}
  .pm-my-work-page .pm-my-work-kpi-strip{grid-template-columns:repeat(2,minmax(0,1fr))}
  .pm-my-work-page .pm-my-work-table-head{display:none}
  .pm-my-work-page .pm-my-work-row{grid-template-columns:minmax(0,1fr) 108px 100px 28px}
  .pm-my-work-page .pm-my-work-row>[data-my-col="project"],.pm-my-work-page .pm-my-work-row>[data-my-col="priority"],.pm-my-work-page .pm-my-work-row>[data-my-col="type"]{display:none}
}
@container (max-width:680px){
  .pm-my-work-page .pm-ui-title{font-size:26px}
  .pm-my-work-page .pm-work-local-tabs{width:100%}
  .pm-my-work-page .pm-my-work-filter-bar{grid-template-columns:repeat(2,minmax(0,1fr))}
  .pm-my-work-page .pm-my-work-side-stack,.pm-my-work-page .pm-my-work-secondary-grid{grid-template-columns:1fr}
  .pm-my-work-page .pm-my-work-row{grid-template-columns:minmax(0,1fr) 92px 28px}
  .pm-my-work-page .pm-my-work-row>[data-my-col="due"]{display:none}
}
@container (max-width:460px){
  .pm-my-work-page .pm-work-command-row .pm-actions,.pm-my-work-page .pm-my-work-filter-bar,.pm-my-work-page .pm-my-work-kpi-strip{grid-template-columns:1fr}
  .pm-my-work-page .pm-work-command-row .pm-actions{display:grid}
  .pm-my-work-page .pm-my-work-row{grid-template-columns:minmax(0,1fr) 28px}
  .pm-my-work-page .pm-my-work-row>[data-my-col="status"]{display:none}
}
</style>
