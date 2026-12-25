<section class="pm-ui-page pm-board-page pm-work-redesign-page" data-pm-page-root="board">
    <header class="pm-work-command-head">
        <nav class="pm-page-breadcrumbs" aria-label="Breadcrumb">
            <button type="button" data-pm-page="dashboard">Dashboard</button><i data-lucide="chevron-right"></i><span>Work</span><i data-lucide="chevron-right"></i><strong>Board</strong>
        </nav>
        <div class="pm-work-command-row">
            <div>
                <h1 class="pm-ui-title">Execution Board</h1>
                <p class="pm-ui-subtitle">Visualize and manage Work Items across the selected project workflow.</p>
            </div>
            <div class="pm-actions">
                <div class="pm-board-view-toggle" role="tablist" aria-label="Board view toggle">
                    <button class="pm-board-view-btn pm-is-active" type="button" data-board-view-switch="kanban"><i data-lucide="columns-3"></i> Board</button>
                    <button class="pm-board-view-btn" type="button" data-board-view-switch="list"><i data-lucide="list"></i> List</button>
                </div>
                <div class="pm-saved-view-bar" data-pm-saved-views="board">
                    <select class="pm-saved-view-select" data-pm-saved-view-select aria-label="Saved board views"><option value="">Saved views</option></select>
                    <button class="pm-btn" type="button" data-pm-saved-view-save><i data-lucide="bookmark-plus"></i> Save</button>
                    <button class="pm-btn pm-btn-ghost" type="button" data-pm-saved-view-update disabled>Update</button>
                    <button class="pm-btn pm-btn-ghost" type="button" data-pm-saved-view-delete disabled>Delete</button>
                </div>
                <button class="pm-btn pm-btn-primary" type="button" data-pm-action="create-work-item"><i data-lucide="plus"></i> New Work Item</button>
            </div>
        </div>
        <nav class="pm-work-local-tabs" aria-label="Work views">
            <button type="button" data-pm-page="my-project-work"><i data-lucide="circle-check-big"></i> My Work</button>
            <button type="button" data-pm-page="work-items"><i data-lucide="list-filter"></i> All Work</button>
            <button type="button" class="pm-is-active" data-pm-page="board" aria-current="page"><i data-lucide="columns-3"></i> Board</button>
        </nav>
    </header>

    <div class="pm-board-filter-surface pm-page-filter-toolbar">
        <div class="pm-field pm-board-search-field"><label>Search</label><div class="pm-input-with-icon"><i data-lucide="search"></i><input type="search" data-board-search placeholder="Search work items..."></div></div>
        <div class="pm-field"><label>Project</label><select data-board-project><option value="">All projects</option></select></div>
        <div class="pm-field"><label>Owner</label><select data-board-owner><option value="">All owners</option></select></div>
        <div class="pm-field"><label>Priority</label><select data-board-priority><option value="">All priorities</option><option>Critical</option><option>High</option><option>Normal</option><option>Low</option></select></div>
        <div class="pm-field"><label>Workflow Source</label><input value="Project configuration" data-board-workflow-label disabled></div>
        <div class="pm-ui-filter-actions"><button class="pm-btn" type="button" data-board-action="clear-filters"><i data-lucide="rotate-ccw"></i> Reset</button></div>
    </div>

    <div class="pm-board-summary" aria-label="Board summary">
        <div class="pm-board-stat"><small>Total Work Items</small><strong data-board-stat="total">0</strong><span>Across visible stages</span></div>
        <div class="pm-board-stat"><small>In Progress</small><strong data-board-stat="active">0</strong><span>Active execution</span></div>
        <div class="pm-board-stat pm-board-stat-warning"><small>Due This Week</small><strong data-board-stat="due">0</strong><span>Upcoming deadlines</span></div>
        <div class="pm-board-stat pm-board-stat-danger"><small>Overdue</small><strong data-board-stat="overdue">0</strong><span>Needs attention</span></div>
        <div class="pm-board-stat pm-board-stat-success"><small>Done</small><strong data-board-stat="done">0</strong><span>Completed work</span></div>
    </div>

    <div class="pm-board-view-panel pm-is-active" data-board-panel="kanban">
        <div class="pm-board-scroll" data-board-scroll><div class="pm-board-columns" data-board-columns></div></div>
    </div>

    <div class="pm-board-view-panel" data-board-panel="list">
        <section class="pm-board-list-panel">
            <div class="pm-board-table-wrap"><table class="pm-board-table"><thead><tr><th><input type="checkbox" aria-label="Select all"></th><th>ID</th><th>Work item</th><th>Type</th><th>Status</th><th>Priority</th><th>Assignee</th><th>Due</th><th>Project</th><th>Actions</th></tr></thead><tbody data-board-list></tbody></table></div>
        </section>
    </div>

    <div class="pm-board-activity-source" data-board-activity hidden></div>

    <div class="pm-board-dialog-backdrop" data-board-dialog-close aria-hidden="true"></div>
    <section class="pm-board-dialog" data-board-dialog role="dialog" aria-modal="true" aria-label="Move work item" aria-hidden="true">
        <div class="pm-board-dialog-head"><div><h2 class="pm-board-dialog-title" data-board-dialog-title>Move Work Item</h2><p class="pm-board-dialog-sub" data-board-dialog-sub>Select the next status and record the movement note.</p></div><button class="pm-drawer-close" type="button" data-board-dialog-close aria-label="Close move dialog"><i data-lucide="x"></i></button></div>
        <div class="pm-board-dialog-body"><div class="pm-board-focus-card" data-board-dialog-card></div><div class="pm-field"><label>Move to</label><select data-board-target-status></select></div><div class="pm-field"><label data-board-note-label>Movement note</label><textarea rows="4" data-board-move-note placeholder="Add the reason or completion note"></textarea></div></div>
        <div class="pm-board-dialog-foot"><button class="pm-btn" type="button" data-board-dialog-close>Cancel</button><button class="pm-btn pm-btn-primary" type="button" data-board-action="apply-move"><i data-lucide="move-right"></i> Apply Movement</button></div>
    </section>

<style>
.pm-board-page{display:grid;gap:14px}.pm-work-command-head{display:grid;gap:10px}.pm-work-command-row{display:flex;align-items:flex-end;justify-content:space-between;gap:20px}.pm-work-command-row .pm-ui-title{margin:0}.pm-work-local-tabs{display:inline-grid;grid-template-columns:repeat(3,minmax(130px,1fr));align-self:start;width:min(440px,100%);border:1px solid var(--pm-border);border-radius:var(--pm-radius-control);background:var(--pm-surface);overflow:hidden}.pm-work-local-tabs button{min-height:40px;padding:0 14px;border:0;border-right:1px solid var(--pm-border-soft);background:transparent;color:var(--pm-text-muted);font:inherit;font-size:13px;font-weight:600;display:flex;align-items:center;justify-content:center;gap:8px;cursor:pointer}.pm-work-local-tabs button:last-child{border-right:0}.pm-work-local-tabs button.pm-is-active{background:var(--pm-primary-soft);color:var(--pm-primary);box-shadow:inset 0 -2px 0 var(--pm-primary)}.pm-work-local-tabs svg{width:15px;height:15px}.pm-board-view-toggle{display:inline-flex;align-items:center;border:1px solid var(--pm-border);border-radius:var(--pm-radius-control);overflow:hidden;background:var(--pm-surface)}.pm-board-view-btn{min-height:36px;padding:0 10px;border:0;border-right:1px solid var(--pm-border-soft);background:transparent;color:var(--pm-text-muted);font:inherit;font-size:12px;font-weight:600;display:flex;align-items:center;gap:6px;cursor:pointer}.pm-board-view-btn:last-child{border-right:0}.pm-board-view-btn.pm-is-active{background:var(--pm-primary-soft);color:var(--pm-primary)}.pm-board-view-btn svg{width:14px;height:14px}.pm-board-filter-surface{display:grid;grid-template-columns:minmax(220px,1.25fr) repeat(4,minmax(150px,.8fr)) auto;gap:10px;align-items:end;padding:12px;border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);background:var(--pm-surface)}.pm-board-filter-surface .pm-field{margin:0}.pm-input-with-icon{position:relative}.pm-input-with-icon>svg{position:absolute;left:11px;top:50%;width:15px;height:15px;transform:translateY(-50%);color:var(--pm-text-soft);pointer-events:none}.pm-input-with-icon input{padding-left:34px}.pm-board-summary{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);background:var(--pm-surface);overflow:hidden}.pm-board-stat{position:relative;padding:12px 14px;border-right:1px solid var(--pm-border-soft);min-height:84px}.pm-board-stat:last-child{border-right:0}.pm-board-stat small{display:block;color:var(--pm-text-muted);font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.04em}.pm-board-stat strong{display:block;margin-top:7px;color:var(--pm-text);font-size:25px;line-height:1;font-weight:700}.pm-board-stat span{display:block;margin-top:6px;color:var(--pm-text-soft);font-size:11px}.pm-board-stat-warning strong{color:var(--pm-warning)}.pm-board-stat-danger strong{color:var(--pm-danger)}.pm-board-stat-success strong{color:var(--pm-success)}.pm-board-view-panel{display:none}.pm-board-view-panel.pm-is-active{display:block}.pm-board-scroll{overflow-x:auto;overflow-y:visible;padding-bottom:4px}.pm-board-columns{display:grid;grid-auto-flow:column;grid-auto-columns:minmax(250px,1fr);gap:10px;min-width:max-content}.pm-board-col{width:270px;min-height:520px;display:flex;flex-direction:column;border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);background:var(--pm-surface-soft);overflow:hidden}.pm-board-col-head{min-height:46px;padding:10px 12px;display:flex;align-items:center;justify-content:space-between;gap:10px;border-bottom:1px solid var(--pm-border)}.pm-board-col-title{margin:0;font-size:13px;font-weight:700;color:var(--pm-text)}.pm-board-col-note{display:none}.pm-board-col-count{min-width:22px;height:22px;padding:0 7px;border-radius:999px;background:var(--pm-surface);border:1px solid var(--pm-border);display:grid;place-items:center;color:var(--pm-text-muted);font-size:10px;font-weight:700}.pm-board-col-actions{display:flex;align-items:center;gap:4px}.pm-board-col-icon-btn{width:26px;height:26px;border:0;border-radius:6px;background:transparent;color:var(--pm-text-muted);display:grid;place-items:center;cursor:pointer}.pm-board-col-icon-btn:hover{background:var(--pm-primary-soft);color:var(--pm-primary)}.pm-board-cards{display:grid;gap:8px;padding:8px;align-content:start;flex:1}.pm-board-card{position:relative;border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);background:var(--pm-surface);box-shadow:var(--pm-shadow-sm);overflow:hidden}.pm-board-card-open{width:100%;display:grid;gap:8px;padding:10px;border:0;background:transparent;color:inherit;text-align:left;cursor:pointer}.pm-board-card-open:hover{background:var(--pm-surface-soft)}.pm-board-card-top{display:flex;align-items:flex-start;justify-content:space-between;gap:8px}.pm-board-code{color:var(--pm-text-muted);font-size:10px;font-weight:700;text-transform:uppercase}.pm-board-card-title{margin-top:2px;color:var(--pm-text);font-size:12px;line-height:1.35;font-weight:700}.pm-board-card-summary{margin:0;color:var(--pm-text-muted);font-size:10px;line-height:1.4;display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:2;overflow:hidden}.pm-board-card-meta{display:flex;align-items:center;gap:5px;flex-wrap:wrap}.pm-board-card-foot{display:flex;align-items:center;justify-content:space-between;gap:8px}.pm-board-card-owner{display:flex;align-items:center;gap:6px;min-width:0}.pm-board-avatar{width:22px;height:22px;border-radius:50%;display:grid;place-items:center;background:var(--pm-primary-soft);color:var(--pm-primary);font-size:9px;font-weight:700;flex:0 0 auto}.pm-board-card-owner span{font-size:10px;color:var(--pm-text-muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.pm-board-card-due{font-size:10px;color:var(--pm-text-muted);white-space:nowrap}.pm-board-card-progress{height:4px;border-radius:999px;background:var(--pm-border-soft);overflow:hidden}.pm-board-card-progress span{display:block;height:100%;width:var(--pm-board-progress,20%);background:var(--pm-primary);border-radius:inherit}.pm-board-card-menu{position:absolute;top:7px;right:7px;width:26px;height:26px;border:0;border-radius:6px;background:var(--pm-surface);color:var(--pm-text-muted);display:grid;place-items:center;cursor:pointer;box-shadow:0 0 0 1px var(--pm-border-soft)}.pm-board-card-menu:hover{color:var(--pm-primary);background:var(--pm-primary-soft)}.pm-board-col-add{min-height:38px;border:0;border-top:1px solid var(--pm-border);background:var(--pm-surface);color:var(--pm-text-muted);font:inherit;font-size:11px;font-weight:600;display:flex;align-items:center;justify-content:center;gap:6px;cursor:pointer}.pm-board-col-add:hover{color:var(--pm-primary);background:var(--pm-primary-soft)}.pm-board-empty{min-height:90px;padding:16px;display:grid;place-items:center;text-align:center;color:var(--pm-text-muted);font-size:11px}.pm-board-list-panel{border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);background:var(--pm-surface);overflow:hidden}.pm-board-table-wrap{overflow:auto}.pm-board-table{width:100%;min-width:980px;border-collapse:collapse}.pm-board-table th{padding:10px 12px;background:var(--pm-surface-soft);border-bottom:1px solid var(--pm-border);text-align:left;color:var(--pm-text-soft);font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.04em}.pm-board-table td{padding:10px 12px;border-bottom:1px solid var(--pm-border-soft);font-size:12px;color:var(--pm-text)}.pm-board-row-main{font-weight:700}.pm-board-row-sub{margin-top:2px;color:var(--pm-text-muted);font-size:10px}.pm-board-mini-btn{min-height:28px;padding:0 8px;border:1px solid var(--pm-border);border-radius:6px;background:var(--pm-surface);color:var(--pm-text);font:inherit;font-size:10px;cursor:pointer}.pm-board-mini-btn:hover{border-color:var(--pm-primary);color:var(--pm-primary)}.pm-board-dialog-backdrop{position:fixed;inset:0;background:color-mix(in srgb,var(--pm-text) 42%,transparent);z-index:90;display:none}.pm-board-dialog{position:fixed;z-index:91;left:50%;top:50%;transform:translate(-50%,-50%);width:min(560px,calc(100vw - 32px));background:var(--pm-surface);border:1px solid var(--pm-border);box-shadow:var(--pm-shadow-md);border-radius:var(--pm-radius-card);display:none}.pm-board-dialog.pm-is-open,.pm-board-dialog-backdrop.pm-is-open{display:block}.pm-board-dialog-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:16px;border-bottom:1px solid var(--pm-border)}.pm-board-dialog-title{margin:0;font-size:17px;font-weight:700}.pm-board-dialog-sub{margin:4px 0 0;color:var(--pm-text-muted);font-size:12px}.pm-board-dialog-body{padding:16px;display:grid;gap:12px;max-height:calc(100vh - 220px);overflow:auto}.pm-board-dialog-foot{padding:14px 16px;border-top:1px solid var(--pm-border);display:flex;justify-content:flex-end;gap:8px}.pm-board-focus-card{border:1px solid var(--pm-border);background:var(--pm-surface-soft);border-radius:var(--pm-radius-card);padding:12px;display:grid;gap:7px}@media(max-width:1180px){.pm-board-filter-surface{grid-template-columns:repeat(3,minmax(0,1fr))}.pm-board-summary{grid-template-columns:repeat(2,minmax(0,1fr))}.pm-board-stat{border-bottom:1px solid var(--pm-border-soft)}.pm-work-command-row{align-items:flex-start;flex-direction:column}}@media(max-width:760px){.pm-board-filter-surface,.pm-board-summary{grid-template-columns:1fr}.pm-work-local-tabs{width:100%}.pm-work-command-row .pm-actions{width:100%;flex-wrap:wrap}.pm-board-columns{grid-auto-columns:minmax(250px,86vw)}}

/* Phase 1 responsive alignment correction */

.pm-board-page{min-width:0;max-width:100%;container-type:inline-size}.pm-board-page>*{min-width:0}.pm-board-filter-surface,.pm-board-summary,.pm-board-view-panel,.pm-board-scroll,.pm-board-columns{min-width:0;max-width:100%}.pm-board-filter-surface>*{min-width:0}.pm-board-filter-surface input,.pm-board-filter-surface select{width:100%;min-width:0}.pm-board-view-panel{overflow:hidden}.pm-board-scroll{width:100%;overflow-x:auto;overscroll-behavior-inline:contain;scrollbar-gutter:stable}.pm-board-columns{width:100%;grid-auto-columns:minmax(220px,1fr);min-width:0}.pm-board-col{width:auto;min-width:0}.pm-board-card,.pm-board-card-open,.pm-board-card-top,.pm-board-card-foot{min-width:0}
@container (max-width:1450px){.pm-board-filter-surface{grid-template-columns:repeat(3,minmax(0,1fr))}.pm-board-filter-surface .pm-ui-filter-actions{grid-column:1/-1;justify-content:flex-start}.pm-board-columns{grid-auto-columns:minmax(215px,1fr)}.pm-board-col{min-width:215px}}
@container (max-width:1120px){.pm-board-summary{grid-template-columns:repeat(3,minmax(0,1fr))}.pm-board-stat:nth-child(3){border-right:0}.pm-board-stat:nth-child(-n+3){border-bottom:1px solid var(--pm-border-soft)}.pm-board-columns{grid-auto-columns:minmax(240px,42vw)}.pm-board-col{min-width:240px}}
@container (max-width:760px){.pm-board-filter-surface{grid-template-columns:repeat(2,minmax(0,1fr))}.pm-board-summary{grid-template-columns:repeat(2,minmax(0,1fr))}.pm-board-stat:nth-child(3){border-right:1px solid var(--pm-border-soft)}.pm-board-stat:nth-child(odd){border-right:1px solid var(--pm-border-soft)}.pm-board-stat:nth-child(even){border-right:0}.pm-board-columns{grid-auto-columns:minmax(250px,86vw)}.pm-work-local-tabs{width:100%;grid-template-columns:repeat(3,minmax(0,1fr))}.pm-work-local-tabs button{padding-inline:8px}}
@container (max-width:520px){.pm-board-filter-surface,.pm-board-summary{grid-template-columns:1fr}.pm-board-stat{border-right:0!important}.pm-work-command-row .pm-actions{width:100%;display:grid;grid-template-columns:1fr 1fr}}

</style>
    <script>
    (function () {
        var root = document.querySelector('[data-pm-page-root="board"]');
        // Bail on the pre-shell pass without consuming the ready flag, so the
        // shell's bootstrap re-run is the one that actually initialises the page.
        if (!root || !window.ProjectManagement || root.dataset.boardReady === '1') { return; }
        root.dataset.boardReady = '1';

        var projectSelect = root.querySelector('[data-board-project]');
        var ownerSelect = root.querySelector('[data-board-owner]');
        var prioritySelect = root.querySelector('[data-board-priority]');
        var searchInput = root.querySelector('[data-board-search]');
        var columnsNode = root.querySelector('[data-board-columns]');
        var listNode = root.querySelector('[data-board-list]');
        var activityNode = root.querySelector('[data-board-activity]');
        var dialog = root.querySelector('[data-board-dialog]');
        var dialogBackdrop = root.querySelector('.pm-board-dialog-backdrop');
        var pendingMove = null;
        var dialogRestoreFocusTo = null;
        var pendingSavedView = null;
        var cards = [];
        var activity = [];
        var boardConfig = { label: 'Project workflow', columns: ['To Do', 'In Progress', 'Review', 'Done'], notes: [], finalStatus: 'Done' };
        var boardPermissions = [];
        var boardLoadError = '';
        var boardLoading = false;
        var context = window.ProjectManagementContext || {};
        var PM = window.ProjectManagement || {};
        var initialProjectId = '';
        if (typeof URLSearchParams !== 'undefined') {
            try { initialProjectId = String(new URLSearchParams(window.location.search || '').get('pm_board_project_id') || ''); } catch (ignore) {}
        }

        function esc(v) { return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;'); }
        function initials(v) { var t = String(v || 'PM').trim().split(/\s+/).map(function (p) { return p.charAt(0); }).join('').substring(0, 2); return t.toUpperCase() || 'PM'; }
        function statusClass(v) { v = String(v || '').toLowerCase(); if (/done|completed|approved|closed|released|deployed|delivered|accepted|verified|customer[ -]?sign[ -]?off/.test(v)) { return 'pm-status-completed'; } if (/blocked|rework|exception|critical|high/.test(v)) { return 'pm-status-danger'; } if (/review|qa|pending|medium|normal/.test(v)) { return 'pm-status-pending'; } if (/progress|active|production|site work|installation|travel/.test(v)) { return 'pm-status-info'; } return ''; }
        function isBlockedStatus(status) { return /blocked|rework|exception/i.test(String(status || '')); }
        function isFinalStatus(status) {
            var value = String(status || '').trim().toLowerCase();
            var finalColumn = String(boardConfig.finalStatus || '').trim().toLowerCase();
            if (finalColumn && value === finalColumn) { return true; }
            return /done|completed|closed|released|deployed|delivered|accepted|verified|customer[ -]?sign[ -]?off/i.test(value);
        }
        function isTerminalStatus(status) {
            return String(status || '').trim().toLowerCase() === 'cancelled' || isFinalStatus(status);
        }
        function statusMatches(itemStatus, column) {
            var a = String(itemStatus || '').toLowerCase();
            var b = String(column || '').toLowerCase();
            if (a === b) { return true; }
            if (/review|qa/.test(b) && /review|qa/.test(a)) { return true; }
            if (/done|completed|closed/.test(b) && /done|completed|closed/.test(a)) { return true; }
            if (b === 'blocked' && isBlockedStatus(a)) { return true; }
            return false;
        }
        function itemFromApi(row) {
            row = row || {};
            return {
                id: row.id || '', code: row.code || row.item_code || 'WI', title: row.title || 'Untitled work item',
                type: row.type || row.work_type || 'Task', project: row.project || row.project_title || 'Project', projectId: row.project_id || '',
                templateKey: row.template_key || '', status: row.status || 'To Do', priority: row.priority || 'Normal', owner: row.owner || row.owner_name || '',
                ownerUserId: row.owner_user_id || row.assignee_user_id || '', teamId: row.assigned_team_id || row.team_id || '', teamName: row.assigned_team_name || row.team_name || '',
                isAssignedToCurrentUser: Number(row.is_assigned_to_current_user || 0) === 1,
                relationshipCount: parseInt(row.relationship_count || '0', 10) || 0,
                activeBlockerCount: parseInt(row.active_blocker_count || '0', 10) || 0,
                relationshipBlocked: Number(row.is_relationship_blocked || 0) === 1,
                summary: row.description || row.summary || '', estimate: row.estimate || row.estimate_text || '', due: row.due || row.due_date || '',
                checklistDone: parseInt(row.checklist_done || row.checklist_completed_count || row.completed_checklist_count || '0', 10) || 0,
                checklistTotal: parseInt(row.checklist_total || row.checklist_count || row.total_checklist_count || '0', 10) || 0,
                progressPercent: Math.max(0, Math.min(100, parseInt(row.progress_percent || row.progress || '0', 10) || 0))
            };
        }
        function dependencyBadge(item) {
            var count = parseInt((item || {}).activeBlockerCount || '0', 10) || 0;
            if (!(item || {}).relationshipBlocked && count <= 0) { return ''; }
            count = count || 1;
            return '<span class="pm-status-chip pm-status-warning"><i data-lucide="git-branch"></i> ' + esc(String(count)) + ' blocker' + (count === 1 ? '' : 's') + '</span>';
        }
        function activityFromApi(row) {
            row = row || {};
            return { title: row.action_key || 'Activity', sub: row.message || '', icon: row.action_key === 'work_item_moved' ? 'move-right' : 'activity' };
        }
        function setOwnerOptions() {
            if (!ownerSelect) { return; }
            var current = ownerSelect.value;
            var owners = [];
            cards.forEach(function (item) { if (item.owner && owners.indexOf(item.owner) === -1) { owners.push(item.owner); } });
            owners.sort();
            ownerSelect.innerHTML = '<option value="">All owners</option>' + owners.map(function (owner) { return '<option value="' + esc(owner) + '">' + esc(owner) + '</option>'; }).join('');
            if (current && owners.indexOf(current) !== -1) { ownerSelect.value = current; }
        }
        function updateProjectOptions(projects, selectedProjectId) {
            if (!projectSelect || !Array.isArray(projects)) { return; }
            var current = selectedProjectId || projectSelect.value;
            projectSelect.innerHTML = '<option value="">All projects</option>' + projects.map(function (project) {
                var id = project.id || project.project_id || '';
                var title = project.title || project.project_title || 'Project';
                var code = project.code || project.project_code || '';
                var templateKey = project.template_key || '';
                return '<option value="' + esc(id) + '" data-template-key="' + esc(templateKey) + '">' + esc(title + (code ? ' · ' + code : '')) + '</option>';
            }).join('');
            if (current) { projectSelect.value = String(current); }
        }
        function loadBackendBoard() {
            if (!window.ProjectManagement || !window.ProjectManagement.apiGet) { return Promise.resolve(); }
            var projectId = projectSelect ? (projectSelect.value || initialProjectId) : initialProjectId;
            var query = projectId ? ('project_id=' + encodeURIComponent(projectId)) : '';
            boardLoading = true;
            boardLoadError = '';
            cards = [];
            activity = [];
            render();
            return window.ProjectManagement.apiGet('board/data' + (query ? '?' + query : '')).then(function (data) {
                cards = (data.items || []).map(itemFromApi);
                activity = (data.activity || []).map(activityFromApi);
                boardPermissions = Array.isArray(data.permissions) ? data.permissions.map(function (key) { return String(key || ''); }) : [];
                boardLoadError = '';
                boardLoading = false;
                var config = data.configuration || {};
                var project = data.project || {};
                var configuredColumns = Array.isArray(config.workflow_columns) && config.workflow_columns.length ? config.workflow_columns.slice() : ['To Do', 'In Progress', 'Review', 'Done'];
                var columns = Array.isArray(data.columns) && data.columns.length ? data.columns.slice() : configuredColumns.slice();
                boardConfig = { label: project.title ? (project.title + ' workflow') : 'Accessible project work', columns: columns, notes: [], finalStatus: configuredColumns[configuredColumns.length - 1] || 'Done' };
                var workflowLabel = root.querySelector('[data-board-workflow-label]');
                if (workflowLabel) workflowLabel.value = project.title ? 'Project-owned workflow' : 'Mixed accessible workflows';
                updateProjectOptions(data.projects || [], projectId);
                if (projectSelect && projectId) projectSelect.value = String(projectId);
                if (typeof URL !== 'undefined' && window.history && window.history.replaceState) {
                    try {
                        var boardUrl = new URL(window.location.href);
                        if (projectId) boardUrl.searchParams.set('pm_board_project_id', String(projectId));
                        else boardUrl.searchParams.delete('pm_board_project_id');
                        window.history.replaceState({}, '', boardUrl.toString());
                    } catch (ignore) {}
                }
                initialProjectId = '';
                setOwnerOptions();
                if (pendingSavedView) {
                    var pending = pendingSavedView;
                    pendingSavedView = null;
                    if (ownerSelect) ownerSelect.value = String((pending.filters || {}).owner || '');
                    if (prioritySelect) prioritySelect.value = String((pending.filters || {}).priority || '');
                    if (searchInput) searchInput.value = String((pending.filters || {}).search || '');
                    switchView(String(pending.layout_key || 'kanban'));
                }
                render();
            }).catch(function (error) {
                cards = [];
                activity = [];
                boardPermissions = [];
                boardLoading = false;
                boardLoadError = error.message || 'Unable to load board data from PMS backend.';
                render();
                window.ProjectManagement.showToast('Board data unavailable', error.message || 'Unable to load board data from PMS backend.', 'danger');
            });
        }
        function filteredCards() {
            var owner = ownerSelect ? ownerSelect.value : '';
            var priority = prioritySelect ? prioritySelect.value : '';
            var query = searchInput ? String(searchInput.value || '').toLowerCase() : '';
            return cards.filter(function (item) {
                var hay = [item.code, item.title, item.type, item.project, item.teamName, item.owner, item.status, item.priority, item.summary].join(' ').toLowerCase();
                return (!owner || item.owner === owner) && (!priority || item.priority === priority) && (!query || hay.indexOf(query) !== -1);
            });
        }
        function projectWorkflowSelected() { return !!(projectSelect && projectSelect.value); }
        function hasBoardProjectPermission(key) { return boardPermissions.indexOf(String(key || '')) !== -1; }
        function canMoveItem(item) {
            if (!projectWorkflowSelected()) { return false; }
            if (PM.hasModulePermission && !PM.hasModulePermission(['project_management.board.move'])) { return false; }
            if (hasBoardProjectPermission('work_items.move_all')) { return true; }
            if (hasBoardProjectPermission('work_items.move_assigned')) {
                return !!((item || {}).isAssignedToCurrentUser);
            }
            return false;
        }
        function movementColumns(item) {
            var columns = (boardConfig.columns || []).slice();
            ['Blocked', 'Rework'].forEach(function (status) { if (columns.indexOf(status) === -1) { columns.push(status); } });
            if (item && item.status && columns.indexOf(item.status) === -1) { columns.push(item.status); }
            return columns;
        }
        function renderCard(item, columns) {
            var canMove = canMoveItem(item);
            var ownerLabel = item.teamName ? (item.teamName + (item.owner ? ' · ' + item.owner : '')) : (item.owner || 'Unassigned');
            var dueLabel = item.due || 'Not set';
            var checklistTotal = parseInt(item.checklistTotal || '0', 10) || 0;
            var checklistDone = Math.min(checklistTotal, parseInt(item.checklistDone || '0', 10) || 0);
            var progress = checklistTotal > 0 ? Math.round((checklistDone / checklistTotal) * 100) : (parseInt(item.progressPercent || '0', 10) || 0);
            var progressHtml = checklistTotal > 0 || progress > 0
                ? '<div class="pm-board-card-progress-row"><span>' + esc(checklistTotal > 0 ? (checklistDone + '/' + checklistTotal) : (progress + '%')) + '</span><progress class="pm-board-card-progress" max="100" value="' + esc(String(progress)) + '"></progress></div>'
                : '';
            return '<article class="pm-board-card" data-board-card="' + esc(item.code) + '">' +
                (canMove ? '<button class="pm-board-card-menu" type="button" data-board-action="move" data-board-code="' + esc(item.code) + '" aria-label="Move ' + esc(item.code) + '"><i data-lucide="ellipsis-vertical"></i></button>' : '') +
                '<button class="pm-board-card-open" type="button" data-board-action="details" data-board-code="' + esc(item.code) + '">' +
                    '<div class="pm-board-card-top"><div><div class="pm-board-code">' + esc(item.code) + '</div><div class="pm-board-card-title">' + esc(item.title) + '</div></div></div>' +
                    '<p class="pm-board-card-summary">' + esc(item.summary || 'No description added yet.') + '</p>' +
                    '<div class="pm-board-card-meta"><span class="pm-board-project-tag">' + esc(item.project) + '</span><span class="pm-status-chip ' + statusClass(item.priority) + '">' + esc(item.priority) + '</span>' + dependencyBadge(item) + '</div>' +
                    '<div class="pm-board-card-foot"><span class="pm-board-card-owner"><span class="pm-board-avatar">' + esc(initials(item.owner || item.teamName)) + '</span><span>' + esc(ownerLabel) + '</span></span><span class="pm-board-card-due">' + esc(dueLabel) + '</span></div>' +
                    progressHtml +
                '</button>' +
            '</article>';
        }
        function renderColumns(items) {
            if (!columnsNode) { return; }
            if (boardLoading) {
                columnsNode.innerHTML = '<div class="pm-board-empty" role="status"><strong>Loading board</strong><span>Reading project workflow and accessible work…</span></div>';
                return;
            }
            if (boardLoadError) {
                columnsNode.innerHTML = '<div class="pm-board-empty"><strong>Board unavailable</strong><span>' + esc(boardLoadError) + '</span></div>';
                return;
            }
            var columns = boardConfig.columns || [];
            ['1','2','3','4','5'].forEach(function (count) { columnsNode.classList.remove('pm-board-column-count-' + count); });
            columnsNode.classList.remove('pm-board-many-columns');
            if (columns.length > 5) {
                columnsNode.classList.add('pm-board-many-columns');
            } else {
                columnsNode.classList.add('pm-board-column-count-' + String(Math.max(1, columns.length || 1)));
            }
            columnsNode.innerHTML = columns.map(function (column) {
                var colItems = items.filter(function (item) { return statusMatches(item.status, column); });
                return '<section class="pm-board-col" data-board-column="' + esc(column) + '">' +
                    '<div class="pm-board-col-head"><h3 class="pm-board-col-title">' + esc(column) + '</h3><div class="pm-board-col-actions"><span class="pm-board-col-count">' + esc(String(colItems.length)) + '</span><button class="pm-board-col-icon-btn" type="button" data-pm-action="create-work-item" aria-label="Add Work Item"><i data-lucide="plus"></i></button></div></div>' +
                    '<div class="pm-board-cards">' + (colItems.length ? colItems.map(function (item) { return renderCard(item, movementColumns(item)); }).join('') : '<div class="pm-board-empty">No Work Items in this stage.</div>') + '</div>' +
                    '<button class="pm-board-col-add" type="button" data-pm-action="create-work-item"><i data-lucide="plus"></i> Add Work Item</button>' +
                '</section>';
            }).join('');
        }
        function renderList(items) {
            if (!listNode) { return; }
            if (boardLoading) {
                listNode.innerHTML = '<tr><td colspan="10"><div class="pm-board-empty" role="status"><strong>Loading work items</strong><span>Reading board rows…</span></div></td></tr>';
                return;
            }
            if (boardLoadError) {
                listNode.innerHTML = '<tr><td colspan="10"><div class="pm-board-empty"><strong>Board unavailable</strong><span>' + esc(boardLoadError) + '</span></div></td></tr>';
                return;
            }
            listNode.innerHTML = items.length ? items.map(function (item) {
                return '<tr><td><input type="checkbox" aria-label="Select ' + esc(item.code) + '"></td><td><strong>' + esc(item.code) + '</strong></td><td><div class="pm-board-row-main">' + esc(item.title) + '</div><div class="pm-board-row-sub">' + esc(item.summary || 'No description') + '</div>' + dependencyBadge(item) + '</td><td><span class="pm-status-chip ' + statusClass(item.type) + '">' + esc(item.type) + '</span></td><td><span class="pm-status-chip ' + statusClass(item.status) + '">' + esc(item.status) + '</span></td><td><span class="pm-status-chip ' + statusClass(item.priority) + '">' + esc(item.priority) + '</span></td><td>' + esc(item.teamName ? (item.teamName + (item.owner ? ' · ' + item.owner : '')) : (item.owner || 'Unassigned')) + '</td><td>' + esc(item.due || '—') + '</td><td>' + esc(item.project) + '</td><td><button class="pm-board-mini-btn" type="button" data-board-action="details" data-board-code="' + esc(item.code) + '">Open</button> ' + (canMoveItem(item) ? '<button class="pm-board-mini-btn" type="button" data-board-action="move" data-board-code="' + esc(item.code) + '">Move</button>' : '<span class="pm-status-chip">' + (projectWorkflowSelected() ? 'Read only' : 'Select project to move') + '</span>') + '</td></tr>';
            }).join('') : '<tr><td colspan="10"><div class="pm-board-empty">No work items match the current board/filter.</div></td></tr>';
        }
        function renderStats(items) {
            var today = new Date();
            today.setHours(0, 0, 0, 0);
            var weekEnd = new Date(today.getTime());
            weekEnd.setDate(weekEnd.getDate() + 7);
            function dueDate(item) {
                if (!item || !item.dueDate) return null;
                var value = new Date(String(item.dueDate).slice(0, 10) + 'T00:00:00');
                return isNaN(value.getTime()) ? null : value;
            }
            var map = {
                total: items.length,
                active: items.filter(function (item) { return /progress|production|site work|evidence collection|installation|travel|service work|execution|active/i.test(item.status); }).length,
                due: items.filter(function (item) { var d = dueDate(item); return d && !isFinalStatus(item.status) && d >= today && d <= weekEnd; }).length,
                overdue: items.filter(function (item) { var d = dueDate(item); return d && !isFinalStatus(item.status) && d < today; }).length,
                done: items.filter(function (item) { return isFinalStatus(item.status); }).length
            };
            Object.keys(map).forEach(function (key) { root.querySelectorAll('[data-board-stat="' + key + '"]').forEach(function (node) { node.textContent = String(map[key]); }); });
            var label = root.querySelector('[data-board-template-label]');
            if (label) { label.textContent = boardConfig.label || 'Project Board'; }
        }
        function renderActivity() {
            if (!activityNode) { return; }
            if (boardLoading) {
                activityNode.innerHTML = '<div class="pm-board-empty" role="status"><strong>Loading activity</strong><span>Reading recent board movement…</span></div>';
                return;
            }
            if (boardLoadError) {
                activityNode.innerHTML = '<div class="pm-board-empty"><strong>Activity unavailable</strong><span>' + esc(boardLoadError) + '</span></div>';
                return;
            }
            activityNode.innerHTML = activity.length ? activity.slice(0, 7).map(function (entry) {
                return '<div class="pm-board-activity-item"><span class="pm-board-activity-dot"><i data-lucide="' + esc(entry.icon || 'activity') + '"></i></span><div><div class="pm-board-activity-title">' + esc(entry.title) + '</div><div class="pm-board-activity-sub">' + esc(entry.sub) + '</div></div></div>';
            }).join('') : '<div class="pm-board-empty">No board movement activity yet.</div>';
        }
        function render() {
            var items = filteredCards();
            renderStats(items);
            renderColumns(items);
            renderList(items);
            renderActivity();
            if (window.lucide) { window.lucide.createIcons(); }
        }
        function switchView(view) {
            root.querySelectorAll('[data-board-view-switch]').forEach(function (btn) { btn.classList.toggle('pm-is-active', btn.getAttribute('data-board-view-switch') === view); });
            root.querySelectorAll('[data-board-panel]').forEach(function (panel) { panel.classList.toggle('pm-is-active', panel.getAttribute('data-board-panel') === view); });
        }
        function openMoveDialog(code, target) {
            if (!projectWorkflowSelected()) {
                if (window.ProjectManagement) window.ProjectManagement.showToast('Select a project', 'Choose one project before moving work so the correct project-owned workflow is enforced.', 'warning');
                return;
            }
            var item = cards.find(function (card) { return card.code === code; });
            if (!item) { return; }
            if (!canMoveItem(item)) {
                if (window.ProjectManagement) window.ProjectManagement.showToast('Read-only board', 'Your module/project role does not allow moving this work item.', 'warning');
                return;
            }
            var columns = movementColumns(item);
            pendingMove = { item: item, target: target || '' };
            var cardNode = root.querySelector('[data-board-dialog-card]');
            var targetNode = root.querySelector('[data-board-target-status]');
            var noteNode = root.querySelector('[data-board-move-note]');
            if (cardNode) { cardNode.innerHTML = '<strong>' + esc(item.code + ' · ' + item.title) + '</strong><span>' + esc(item.status + ' → ' + (target || 'Select target')) + '</span>'; }
            if (targetNode) { targetNode.innerHTML = columns.filter(function (column) { return !statusMatches(item.status, column); }).map(function (column) { return '<option value="' + esc(column) + '"' + (target === column ? ' selected' : '') + '>' + esc(column) + '</option>'; }).join(''); }
            if (noteNode) { noteNode.value = ''; }
            updateMoveLabel();
            if (dialog) { dialog.classList.add('pm-is-open'); dialog.setAttribute('aria-hidden', 'false'); }
            if (dialogBackdrop) { dialogBackdrop.classList.add('pm-is-open'); }
            // This dialog is page-owned, so the shell's overlay handling never sees it.
            // Give it the same Escape-to-close, focus entry and focus restoration the
            // shell drawer and the Agile dialog already have.
            dialogRestoreFocusTo = document.activeElement;
            document.addEventListener('keydown', onDialogKeydown, true);
            if (targetNode) { window.setTimeout(function () { try { targetNode.focus(); } catch (ignore) {} }, 0); }
        }
        function onDialogKeydown(event) {
            if (event.key !== 'Escape') { return; }
            event.preventDefault();
            closeMoveDialog();
        }
        function closeMoveDialog() {
            if (dialog) { dialog.classList.remove('pm-is-open'); dialog.setAttribute('aria-hidden', 'true'); }
            if (dialogBackdrop) { dialogBackdrop.classList.remove('pm-is-open'); }
            pendingMove = null;
            document.removeEventListener('keydown', onDialogKeydown, true);
            var restoreTo = dialogRestoreFocusTo;
            dialogRestoreFocusTo = null;
            if (restoreTo && typeof restoreTo.focus === 'function' && document.body.contains(restoreTo)) {
                try { restoreTo.focus(); } catch (ignore) {}
            }
        }
        function updateMoveLabel() {
            var targetNode = root.querySelector('[data-board-target-status]');
            var labelNode = root.querySelector('[data-board-note-label]');
            var noteNode = root.querySelector('[data-board-move-note]');
            var target = targetNode ? targetNode.value : '';
            var label = 'Movement note (optional)';
            if (isBlockedStatus(target)) { label = 'Blocked / Rework reason'; }
            else if (isFinalStatus(target)) { label = 'Completion note'; }
            else if (pendingMove && isTerminalStatus(pendingMove.item.status) && !isTerminalStatus(target)) { label = 'Reopen reason'; }
            else if (/review|qa|inspection/i.test(target)) { label = 'Review note (optional)'; }
            if (labelNode) { labelNode.textContent = label; }
            if (noteNode) { noteNode.placeholder = 'Add ' + label.toLowerCase(); }
        }
        function applyMove() {
            if (!pendingMove || !window.ProjectManagement) { return; }
            var item = pendingMove.item;
            if (!canMoveItem(item)) {
                window.ProjectManagement.showToast('Read-only board', 'Your module/project role does not allow moving this work item.', 'warning');
                closeMoveDialog();
                return;
            }
            var targetNode = root.querySelector('[data-board-target-status]');
            var noteNode = root.querySelector('[data-board-move-note]');
            var target = targetNode ? targetNode.value : pendingMove.target;
            var note = noteNode ? noteNode.value.trim() : '';
            var needsReopen = isTerminalStatus(item.status) && !isTerminalStatus(target);
            var required = isBlockedStatus(target) || isFinalStatus(target) || needsReopen;
            if (required && !note) {
                window.ProjectManagement.showToast('Movement note required', 'Add the required reason/note before moving this work item.', 'warning');
                return;
            }
            var payload = { status: target, movement_note: note, from_status: item.status, project_id: item.projectId || '' };
            if (isBlockedStatus(target)) { payload.blocked_reason = note; }
            else if (isFinalStatus(target)) { payload.completion_note = note; }
            else if (needsReopen) { payload.reopen_reason = note; }
            else if (/review|qa|inspection/i.test(target) && note) { payload.review_note = note; }
            window.ProjectManagement.apiPost('work-items/move/' + encodeURIComponent(item.id), payload).then(function () {
                closeMoveDialog();
                window.ProjectManagement.showToast('Card moved', item.code + ' moved to ' + target + '.', 'success');
                loadBackendBoard();
                document.dispatchEvent(new CustomEvent('pm:work-item-changed', { detail: { id: item.id, projectId: item.projectId || '' } }));
            }).catch(function (error) {
                window.ProjectManagement.showToast('Move failed', error.message || 'The backend rejected this movement. The board was not changed.', 'danger');
            });
        }
        function openDetails(code) {
            var item = cards.find(function (card) { return card.code === code; });
            if (!item || !window.ProjectManagement || !window.ProjectManagement.openWorkItemDetail) { return; }
            var button = document.createElement('button');
            button.setAttribute('data-work-id', item.id || '');
            button.setAttribute('data-work-title', item.title);
            button.setAttribute('data-work-code', item.code);
            button.setAttribute('data-work-project', item.project);
            button.setAttribute('data-work-project-id', item.projectId || '');
            button.setAttribute('data-work-type', item.type);
            button.setAttribute('data-work-status', item.status);
            button.setAttribute('data-work-priority', item.priority);
            button.setAttribute('data-work-owner', item.owner || '');
            window.ProjectManagement.openWorkItemDetail(button);
        }

        root.addEventListener('click', function (event) {
            var viewBtn = event.target.closest('[data-board-view-switch]');
            if (viewBtn) { event.preventDefault(); switchView(viewBtn.getAttribute('data-board-view-switch') || 'kanban'); return; }
            var actionButton = event.target.closest('[data-board-action]');
            if (!actionButton) { return; }
            event.preventDefault();
            var action = actionButton.getAttribute('data-board-action');
            if (action === 'reset' || action === 'clear-filters') {
                if (ownerSelect) { ownerSelect.value = ''; }
                if (prioritySelect) { prioritySelect.value = ''; }
                if (searchInput) { searchInput.value = ''; }
                render(); return;
            }
            if (action === 'details') { openDetails(actionButton.getAttribute('data-board-code')); return; }
            if (action === 'move') { openMoveDialog(actionButton.getAttribute('data-board-code'), ''); return; }
            if (action === 'quick-move') { openMoveDialog(actionButton.getAttribute('data-board-code'), actionButton.getAttribute('data-board-target')); return; }
            if (action === 'apply-move') { applyMove(); }
        });
        root.querySelectorAll('[data-board-dialog-close]').forEach(function (node) { node.addEventListener('click', function (event) { event.preventDefault(); closeMoveDialog(); }); });
        var targetNode = root.querySelector('[data-board-target-status]');
        if (targetNode) { targetNode.addEventListener('change', updateMoveLabel); }
        if (projectSelect) { projectSelect.addEventListener('change', function () { initialProjectId = ''; loadBackendBoard(); }); }
        [ownerSelect, prioritySelect].forEach(function (control) { if (control) { control.addEventListener('change', render); } });
        if (searchInput) { searchInput.addEventListener('input', render); }
        root.addEventListener('pm:apply-saved-view', function (event) {
            var detail = event.detail || {};
            if (detail.page_key !== 'board') { return; }
            var filters = detail.filters || {};
            pendingSavedView = { filters: filters, layout_key: detail.layout_key || 'kanban' };
            var wantedProject = String(filters.project || '');
            if (projectSelect) { projectSelect.value = wantedProject; }
            loadBackendBoard();
        });
        function onWorkItemChanged() { if (document.body.contains(root)) { loadBackendBoard(); } }
        document.addEventListener('pm:work-item-changed', onWorkItemChanged);

        // Without this the listener — and the whole board closure behind it —
        // was retained for every visit to the Board for the life of the tab.
        function teardownBoardPage() {
            document.removeEventListener('pm:work-item-changed', onWorkItemChanged);
            document.removeEventListener('keydown', onDialogKeydown, true);
        }
        if (PM && typeof PM.registerPageTeardown === 'function') { PM.registerPageTeardown(teardownBoardPage); }

        loadBackendBoard();
    })();
    </script>
</section>

<style>
/* Board adaptive density: scale column/card geometry from usable PMS content width. */
.pm-board-page{--pm-work-gap:clamp(10px,1cqi,16px);--pm-work-pad:clamp(10px,.9cqi,14px);--pm-work-control:clamp(34px,3.1cqi,40px);gap:var(--pm-work-gap)}
.pm-board-page .pm-work-command-head{gap:clamp(7px,.65cqi,10px)}
.pm-board-page .pm-ui-title{font-size:clamp(24px,2.15cqi,32px);line-height:1.08}
.pm-board-page .pm-ui-subtitle{font-size:clamp(11px,.9cqi,13px);line-height:1.35}
.pm-board-page .pm-work-command-row{gap:clamp(10px,1.2cqi,20px)}
.pm-board-page .pm-work-local-tabs{width:min(clamp(360px,33cqi,440px),100%)}
.pm-board-page .pm-work-local-tabs button{min-height:var(--pm-work-control);font-size:clamp(11px,.9cqi,13px);padding-inline:clamp(8px,.9cqi,14px)}
.pm-board-page .pm-board-filter-surface{grid-template-columns:minmax(180px,1.25fr) repeat(4,minmax(110px,.8fr)) auto;gap:clamp(7px,.7cqi,10px);padding:var(--pm-work-pad)}
.pm-board-page .pm-board-filter-surface input,.pm-board-page .pm-board-filter-surface select,.pm-board-page .pm-board-filter-surface .pm-btn{min-height:var(--pm-work-control);font-size:clamp(11px,.88cqi,13px)}
.pm-board-page .pm-board-stat{padding:clamp(10px,.9cqi,12px) clamp(10px,1cqi,14px);min-height:clamp(72px,6.4cqi,84px)}
.pm-board-page .pm-board-stat strong{font-size:clamp(20px,1.85cqi,25px)}
.pm-board-page .pm-board-stat small,.pm-board-page .pm-board-stat span{font-size:clamp(9px,.74cqi,11px)}
.pm-board-page .pm-board-columns{grid-auto-columns:clamp(220px,18cqi,285px);gap:clamp(8px,.72cqi,10px)}
.pm-board-page .pm-board-col{min-width:0;width:auto;min-height:clamp(430px,40cqi,520px)}
.pm-board-page .pm-board-col-head{min-height:clamp(40px,3.5cqi,46px);padding:clamp(8px,.72cqi,10px) clamp(9px,.86cqi,12px)}
.pm-board-page .pm-board-col-title{font-size:clamp(11px,.9cqi,13px)}
.pm-board-page .pm-board-cards{gap:clamp(6px,.62cqi,8px);padding:clamp(6px,.62cqi,8px)}
.pm-board-page .pm-board-card-open{gap:clamp(6px,.62cqi,8px);padding:clamp(8px,.78cqi,10px)}
.pm-board-page .pm-board-card-title{font-size:clamp(11px,.88cqi,12px)}
.pm-board-page .pm-board-card-summary,.pm-board-page .pm-board-card-owner span,.pm-board-page .pm-board-card-due,.pm-board-page .pm-board-code{font-size:clamp(9px,.72cqi,10px)}
.pm-board-page .pm-board-avatar{width:clamp(20px,1.75cqi,22px);height:clamp(20px,1.75cqi,22px)}
@container (max-width:1450px){.pm-board-page .pm-board-filter-surface{grid-template-columns:repeat(3,minmax(0,1fr))}.pm-board-page .pm-board-filter-surface .pm-ui-filter-actions{grid-column:1/-1;justify-content:flex-start}.pm-board-page .pm-board-columns{grid-auto-columns:clamp(215px,22cqi,260px)}}
@container (max-width:1120px){.pm-board-page .pm-board-summary{grid-template-columns:repeat(3,minmax(0,1fr))}.pm-board-page .pm-board-columns{grid-auto-columns:clamp(230px,38cqi,280px)}}
@container (max-width:780px){.pm-board-page .pm-board-filter-surface,.pm-board-page .pm-board-summary{grid-template-columns:repeat(2,minmax(0,1fr))}.pm-board-page .pm-work-command-row{align-items:flex-start;flex-direction:column}.pm-board-page .pm-board-columns{grid-auto-columns:clamp(240px,82cqi,300px)}.pm-board-page .pm-work-local-tabs{width:100%;grid-template-columns:repeat(3,minmax(0,1fr))}}
@container (max-width:520px){.pm-board-page .pm-board-filter-surface,.pm-board-page .pm-board-summary{grid-template-columns:1fr}.pm-board-page .pm-work-command-row .pm-actions{width:100%;display:grid;grid-template-columns:1fr}.pm-board-page .pm-board-columns{grid-auto-columns:minmax(250px,88cqi)}}
</style>
<style>
/* Selected Work design lock — Execution Board */
.pm-board-page{width:100%;max-width:1440px;margin:0 auto;display:grid;gap:14px;container-type:inline-size}
.pm-board-page .pm-work-command-head{display:grid;gap:12px}
.pm-board-page .pm-work-command-row{align-items:center}
.pm-board-page .pm-ui-title{font-size:30px;line-height:1.08;letter-spacing:-.02em}
.pm-board-page .pm-ui-subtitle{margin-top:4px;font-size:13px}
.pm-board-page .pm-work-local-tabs{width:430px;min-height:40px}
.pm-board-page .pm-work-local-tabs button{min-height:40px;font-size:13px}
.pm-board-page .pm-actions{gap:8px;flex-wrap:wrap;justify-content:flex-end}
.pm-board-page .pm-board-view-toggle,.pm-board-page .pm-saved-view-bar{min-height:38px}
.pm-board-page .pm-board-view-btn,.pm-board-page .pm-saved-view-bar .pm-btn,.pm-board-page .pm-saved-view-bar select,.pm-board-page .pm-actions>.pm-btn{min-height:38px;font-size:11px}
.pm-board-page .pm-saved-view-bar .pm-btn-ghost{padding-inline:8px}
.pm-board-page .pm-board-filter-surface{grid-template-columns:minmax(190px,1.35fr) repeat(4,minmax(120px,.8fr)) auto;gap:9px;padding:12px 14px}
.pm-board-page .pm-board-filter-surface label{font-size:9px}
.pm-board-page .pm-board-filter-surface input,.pm-board-page .pm-board-filter-surface select,.pm-board-page .pm-board-filter-surface .pm-btn{min-height:36px;font-size:11px}
.pm-board-page .pm-board-summary{grid-template-columns:repeat(5,minmax(0,1fr));min-height:92px}
.pm-board-page .pm-board-stat{min-height:92px;padding:14px 16px}
.pm-board-page .pm-board-stat strong{font-size:27px;margin-top:7px}
.pm-board-page .pm-board-stat small{font-size:9px}
.pm-board-page .pm-board-stat span{font-size:10px}
.pm-board-page .pm-board-view-panel{min-width:0;overflow:hidden}
.pm-board-page .pm-board-scroll{width:100%;overflow-x:auto;overflow-y:visible;padding-bottom:4px;scrollbar-gutter:stable}
.pm-board-page .pm-board-columns{width:100%;min-width:0;display:grid;gap:10px;grid-auto-flow:row}
.pm-board-page .pm-board-columns.pm-board-column-count-1{grid-template-columns:minmax(0,1fr)}
.pm-board-page .pm-board-columns.pm-board-column-count-2{grid-template-columns:repeat(2,minmax(0,1fr))}
.pm-board-page .pm-board-columns.pm-board-column-count-3{grid-template-columns:repeat(3,minmax(0,1fr))}
.pm-board-page .pm-board-columns.pm-board-column-count-4{grid-template-columns:repeat(4,minmax(0,1fr))}
.pm-board-page .pm-board-columns.pm-board-column-count-5{grid-template-columns:repeat(5,minmax(0,1fr))}
.pm-board-page .pm-board-columns.pm-board-many-columns{grid-auto-flow:column;grid-template-columns:none;grid-auto-columns:260px;min-width:max-content}
.pm-board-page .pm-board-col{width:auto;min-width:0;min-height:520px;border-radius:8px;background:var(--pm-surface-soft)}
.pm-board-page .pm-board-col-head{min-height:46px;padding:10px 12px;background:var(--pm-surface)}
.pm-board-page .pm-board-col-title{font-size:12px}
.pm-board-page .pm-board-cards{gap:8px;padding:8px}
.pm-board-page .pm-board-card{box-shadow:none}
.pm-board-page .pm-board-card-open{padding:10px;gap:8px}
.pm-board-page .pm-board-card-title{font-size:11px;line-height:1.35}
.pm-board-page .pm-board-card-summary{font-size:9px;line-height:1.35}
.pm-board-page .pm-board-project-tag{display:inline-flex;align-items:center;max-width:128px;min-height:20px;padding:0 7px;border-radius:5px;background:var(--pm-primary-soft);color:var(--pm-primary);font-size:9px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.pm-board-page .pm-board-card-meta{gap:5px}
.pm-board-page .pm-board-card-owner span,.pm-board-page .pm-board-card-due,.pm-board-page .pm-board-code{font-size:9px}
.pm-board-page .pm-board-card-progress-row{display:grid;grid-template-columns:28px minmax(0,1fr);align-items:center;gap:7px;color:var(--pm-text-muted);font-size:9px}
.pm-board-page .pm-board-card-progress{display:block;width:100%;height:4px;border:0;border-radius:999px;overflow:hidden;background:var(--pm-border-soft);appearance:none}
.pm-board-page .pm-board-card-progress::-webkit-progress-bar{background:var(--pm-border-soft);border-radius:999px}
.pm-board-page .pm-board-card-progress::-webkit-progress-value{background:var(--pm-primary);border-radius:999px}
.pm-board-page .pm-board-card-progress::-moz-progress-bar{background:var(--pm-primary);border-radius:999px}
.pm-board-page .pm-board-col-add{min-height:38px;font-size:10px}
@container (max-width:1180px){
  .pm-board-page .pm-board-filter-surface{grid-template-columns:repeat(3,minmax(0,1fr))}
  .pm-board-page .pm-board-filter-surface .pm-ui-filter-actions{grid-column:1/-1;justify-content:flex-start}
  .pm-board-page .pm-board-columns:not(.pm-board-column-count-1):not(.pm-board-column-count-2):not(.pm-board-column-count-3){grid-auto-flow:column;grid-template-columns:none;grid-auto-columns:minmax(230px,38cqi);min-width:max-content}
}
@container (max-width:880px){
  .pm-board-page .pm-work-command-row{align-items:flex-start;flex-direction:column}
  .pm-board-page .pm-actions{justify-content:flex-start}
  .pm-board-page .pm-board-summary{grid-template-columns:repeat(3,minmax(0,1fr))}
  .pm-board-page .pm-board-filter-surface{grid-template-columns:repeat(2,minmax(0,1fr))}
  .pm-board-page .pm-board-columns{grid-auto-flow:column!important;grid-template-columns:none!important;grid-auto-columns:minmax(240px,72cqi)!important;min-width:max-content!important}
}
@container (max-width:620px){
  .pm-board-page .pm-ui-title{font-size:26px}
  .pm-board-page .pm-work-local-tabs{width:100%}
  .pm-board-page .pm-board-summary,.pm-board-page .pm-board-filter-surface{grid-template-columns:1fr}
  .pm-board-page .pm-actions{width:100%}
  .pm-board-page .pm-saved-view-bar{width:100%;overflow:auto}
  .pm-board-page .pm-board-columns{grid-auto-columns:minmax(250px,88cqi)!important}
}
</style>
