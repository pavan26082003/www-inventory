<?php
$dashboardPermissions = is_array($pm_context['permissions'] ?? null) ? $pm_context['permissions'] : array();
$canCreateProject = in_array('*', $dashboardPermissions, true)
    || in_array('project_management.projects.create', $dashboardPermissions, true)
    || in_array('project_management.projects.manage', $dashboardPermissions, true);
?>
<section class="pm-ui-page pm-dashboard-page pm-planning-dashboard" data-pm-page-root="dashboard">
    <header class="pm-planning-masthead">
        <div class="pm-planning-intro">
            <span class="pm-page-eyebrow"><i data-lucide="radar"></i> Planning control</span>
            <h1>What needs a decision this week?</h1>
            <p>Exceptions are ranked before routine activity, using the projects, work, milestones, and ownership already in PMS.</p>
            <div class="pm-ui-meta-row">
                <span class="pm-status-chip pm-status-info pm-dashboard-scope-note" data-dashboard-scope><i data-lucide="shield-check"></i> Loading scope</span>
                <span class="pm-status-chip" data-dashboard-window><i data-lucide="calendar-range"></i> Next 7 days</span>
                <span class="pm-status-chip" data-dashboard-project-count>— projects</span>
            </div>
            <div class="pm-actions">
                <button class="pm-btn pm-btn-primary" type="button" data-pm-page="timeline"><i data-lucide="gantt-chart-square"></i> Open timeline</button>
                <button class="pm-btn" type="button" data-pm-page="calendar"><i data-lucide="calendar-days"></i> Calendar</button>
                <?php if ($canCreateProject): ?>
                    <button class="pm-btn" type="button" data-pm-action="open-new-project"><i data-lucide="plus"></i> New project</button>
                <?php endif; ?>
                <button class="pm-btn pm-btn-soft" type="button" data-pm-dashboard-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
            </div>
        </div>

        <aside class="pm-planning-decision-card" aria-label="Decision count">
            <span class="pm-planning-decision-kicker"><span class="pm-planning-signal"></span> Requires attention</span>
            <strong data-dashboard-summary="decisions_required">—</strong>
            <p>Planning exceptions across project health, blocked work, reviews, and milestones.</p>
            <div class="pm-planning-decision-meta">
                <span><b data-dashboard-summary="due_this_week">—</b> due in 7 days</span>
                <span><b data-dashboard-summary="active_projects">—</b> active projects</span>
            </div>
        </aside>
    </header>

    <div class="pm-planning-metrics" aria-label="Planning exception totals">
        <button class="pm-planning-metric pm-is-danger" type="button" data-pm-page="projects">
            <span>At-risk projects</span><strong data-dashboard-summary="at_risk_projects">—</strong><small>Open the portfolio watchlist</small>
        </button>
        <button class="pm-planning-metric pm-is-danger" type="button" data-pm-page="work-items">
            <span>Blocked work</span><strong data-dashboard-summary="blocked_work">—</strong><small><b data-dashboard-summary="overdue_work">—</b> other items overdue</small>
        </button>
        <button class="pm-planning-metric pm-is-warning" type="button" data-pm-page="work-items">
            <span>Pending reviews</span><strong data-dashboard-summary="pending_reviews">—</strong><small>Waiting for a decision</small>
        </button>
        <button class="pm-planning-metric pm-is-warning" type="button" data-pm-page="milestones">
            <span>Milestones at risk</span><strong data-dashboard-summary="at_risk_milestones">—</strong><small>Delayed, blocked, or overdue</small>
        </button>
    </div>

    <div class="pm-planning-primary-grid">
        <section class="pm-ui-panel pm-planning-decision-panel">
            <div class="pm-ui-panel-head">
                <div><h2 class="pm-ui-panel-title"><i data-lucide="list-filter"></i> Decision queue</h2><p class="pm-ui-panel-note">Highest-impact exceptions first. Each row names the owner, timing, and reason it needs attention.</p></div>
                <button class="pm-btn pm-btn-soft" type="button" data-pm-page="work-items">All work</button>
            </div>
            <div class="pm-ui-panel-body">
                <div class="pm-ui-scroll-list pm-planning-decision-list" data-dashboard-decisions><div class="pm-dashboard-loading"><span class="pm-spinner"></span> Ranking exceptions…</div></div>
            </div>
        </section>

        <aside class="pm-ui-panel pm-planning-pressure-panel">
            <div class="pm-ui-panel-head"><div><h2 class="pm-ui-panel-title"><i data-lucide="gauge"></i> Delivery pressure</h2><p class="pm-ui-panel-note">Where attention is accumulating across the current scope.</p></div></div>
            <div class="pm-ui-panel-body">
                <div class="pm-planning-pressure" data-dashboard-pressure><div class="pm-dashboard-loading"><span class="pm-spinner"></span> Loading pressure…</div></div>
                <div class="pm-planning-health" data-dashboard-health></div>
            </div>
        </aside>
    </div>

    <section class="pm-ui-panel pm-planning-watchlist-panel">
        <div class="pm-ui-panel-head">
            <div><h2 class="pm-ui-panel-title"><i data-lucide="scan-eye"></i> Project watchlist</h2><p class="pm-ui-panel-note">Projects are ordered by health, blocked work, and delivery date—not alphabetically.</p></div>
            <button class="pm-btn pm-btn-soft" type="button" data-pm-page="projects">Open projects</button>
        </div>
        <div class="pm-ui-panel-body pm-planning-table-body" data-dashboard-projects><div class="pm-dashboard-loading"><span class="pm-spinner"></span> Loading project watchlist…</div></div>
    </section>

    <div class="pm-planning-secondary-grid">
        <section class="pm-ui-panel">
            <div class="pm-ui-panel-head"><div><h2 class="pm-ui-panel-title"><i data-lucide="flag"></i> Milestone watch</h2><p class="pm-ui-panel-note">Open checkpoints ordered by delivery urgency.</p></div><button class="pm-btn pm-btn-soft" type="button" data-pm-page="milestones">All milestones</button></div>
            <div class="pm-ui-panel-body"><div class="pm-ui-scroll-list" data-dashboard-milestones><div class="pm-dashboard-loading"><span class="pm-spinner"></span> Loading milestones…</div></div></div>
        </section>
        <section class="pm-ui-panel">
            <div class="pm-ui-panel-head"><div><h2 class="pm-ui-panel-title"><i data-lucide="activity"></i> Recent movement</h2><p class="pm-ui-panel-note">Context for decisions, kept secondary to the exception queue.</p></div></div>
            <div class="pm-ui-panel-body"><div class="pm-ui-scroll-list" data-dashboard-activity><div class="pm-dashboard-loading"><span class="pm-spinner"></span> Loading activity…</div></div></div>
        </section>
    </div>
</section>

<script>
(function () {
    'use strict';

    var root = document.querySelector('[data-pm-page-root="dashboard"]');
    var PM = window.ProjectManagement || {};
    if (!root || typeof PM.apiGet !== 'function') return;

    function esc(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
    }

    function num(value) {
        var parsed = parseInt(value, 10);
        return Number.isNaN(parsed) ? 0 : parsed;
    }

    function label(value) {
        return String(value || '').replace(/_/g, ' ').replace(/\b\w/g, function (letter) { return letter.toUpperCase(); });
    }

    function parseDate(value) {
        if (!value) return null;
        var date = new Date(String(value).slice(0, 10) + 'T00:00:00');
        return Number.isNaN(date.getTime()) ? null : date;
    }

    function dateLabel(value) {
        var date = parseDate(value);
        return date ? new Intl.DateTimeFormat('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }).format(date) : 'No date';
    }

    function relativeTime(value) {
        if (!value) return '';
        var date = new Date(String(value).replace(' ', 'T'));
        if (Number.isNaN(date.getTime())) return String(value);
        var mins = Math.max(0, Math.floor((Date.now() - date.getTime()) / 60000));
        if (mins < 1) return 'just now';
        if (mins < 60) return mins + ' min ago';
        if (mins < 1440) return Math.floor(mins / 60) + 'h ago';
        if (mins < 10080) return Math.floor(mins / 1440) + 'd ago';
        return dateLabel(value);
    }

    function isOverdue(value) {
        var due = parseDate(value);
        if (!due) return false;
        var today = new Date();
        today.setHours(0, 0, 0, 0);
        return due.getTime() < today.getTime();
    }

    function emptyState(title, copy) {
        return '<div class="pm-dashboard-empty"><i data-lucide="circle-check-big"></i><strong>' + esc(title) + '</strong><span>' + esc(copy) + '</span></div>';
    }

    function statusClass(value) {
        var key = String(value || '').toLowerCase();
        if (/block|delay|critical|overdue/.test(key)) return 'pm-status-blocked';
        if (/risk|high|review|inspection|quality|approval/.test(key)) return 'pm-status-warning';
        if (/done|complete|healthy|approved|on track/.test(key)) return 'pm-status-active';
        return 'pm-status-info';
    }

    function attentionForWork(item) {
        var status = String(item.status || '').toLowerCase();
        if (item.is_blocked || /block|rework|exception/.test(status)) return { label: 'Blocked', score: 50 };
        if (item.is_overdue || isOverdue(item.due_date)) return { label: 'Overdue', score: 45 };
        if (/review|inspection|quality|approval|validation/.test(status)) return { label: 'Decision', score: 40 };
        if (String(item.priority || '').toLowerCase() === 'critical') return { label: 'Critical', score: 35 };
        if (String(item.priority || '').toLowerCase() === 'high') return { label: 'High priority', score: 25 };
        return { label: 'Due soon', score: 15 };
    }

    function decisionRows(data) {
        var rows = [];
        (data.priority_work || []).forEach(function (item) {
            var attention = attentionForWork(item);
            rows.push({ kind: 'Work', id: item.id, projectId: item.project_id, title: item.title || 'Untitled work item', project: item.project_title || 'Project', owner: item.owner_name || 'Unassigned', due: item.due_date, reason: attention.label, score: attention.score });
        });
        (data.projects || []).forEach(function (item) {
            var health = String(item.health || '').toLowerCase();
            var risky = /risk|block|delay/.test(health);
            var overdue = isOverdue(item.due_date) && String(item.status || '').toLowerCase() !== 'completed';
            if (!risky && !overdue && num(item.blocked_count) === 0) return;
            rows.push({ kind: 'Project', projectId: item.id, title: item.title || 'Untitled project', project: item.project_code || 'Project', owner: item.owner_name || 'Unassigned', due: item.due_date, reason: risky ? label(item.health) : (overdue ? 'Overdue' : 'Blocked work'), score: risky ? 48 : 42 });
        });
        (data.milestones || []).forEach(function (item) {
            var health = String(item.health || item.status || '').toLowerCase();
            var risky = /risk|block|delay/.test(health);
            var overdue = isOverdue(item.due_date);
            if (!risky && !overdue) return;
            rows.push({ kind: 'Milestone', projectId: item.project_id, title: item.title || 'Milestone', project: item.project_title || 'Project', owner: item.owner_name || 'Unassigned', due: item.due_date, reason: overdue ? 'Overdue' : label(item.health), score: overdue ? 44 : 38 });
        });
        rows.sort(function (a, b) {
            if (a.score !== b.score) return b.score - a.score;
            return String(a.due || '9999-12-31').localeCompare(String(b.due || '9999-12-31'));
        });
        return rows.slice(0, 10);
    }

    function renderSummary(data) {
        var summary = data.summary || {};
        root.querySelectorAll('[data-dashboard-summary]').forEach(function (node) {
            node.textContent = String(num(summary[node.getAttribute('data-dashboard-summary') || '']));
        });
        var scope = data.scope || {};
        var windowData = data.planning_window || {};
        var scopeNode = root.querySelector('[data-dashboard-scope]');
        var projectCount = root.querySelector('[data-dashboard-project-count]');
        var windowNode = root.querySelector('[data-dashboard-window]');
        if (scopeNode) scopeNode.innerHTML = '<i data-lucide="shield-check"></i> ' + esc(scope.label || 'Project scope');
        if (projectCount) projectCount.textContent = num(scope.project_count) + ' accessible project' + (num(scope.project_count) === 1 ? '' : 's');
        if (windowNode) windowNode.innerHTML = '<i data-lucide="calendar-range"></i> ' + esc(windowData.label || 'Next 7 days') + (windowData.end_date ? ' · through ' + esc(dateLabel(windowData.end_date)) : '');
    }

    function renderDecisions(data) {
        var host = root.querySelector('[data-dashboard-decisions]');
        if (!host) return;
        var rows = decisionRows(data);
        if (!rows.length) {
            host.innerHTML = emptyState('No planning exceptions', 'Nothing in the current scope needs an immediate decision.');
            return;
        }
        host.innerHTML = rows.map(function (item) {
            var open = item.kind === 'Work'
                ? 'data-dashboard-work-id="' + esc(item.id) + '"'
                : 'data-pm-action="open-project-page" data-project-id="' + esc(item.projectId) + '"';
            return '<button class="pm-planning-decision-row" type="button" ' + open + ' data-pm-search-item data-pm-search-text="' + esc([item.title, item.project, item.owner, item.reason].join(' ')) + '">' +
                '<span class="pm-planning-kind">' + esc(item.kind) + '</span>' +
                '<span class="pm-planning-decision-copy"><strong>' + esc(item.title) + '</strong><small>' + esc(item.project + ' · ' + item.owner + ' · ' + (item.due ? dateLabel(item.due) : 'No due date')) + '</small></span>' +
                '<span class="pm-status-chip ' + statusClass(item.reason) + '">' + esc(item.reason) + '</span><i data-lucide="arrow-up-right"></i>' +
            '</button>';
        }).join('');
    }

    function renderPressure(data) {
        var host = root.querySelector('[data-dashboard-pressure]');
        if (!host) return;
        var summary = data.summary || {};
        var rows = [
            { label: 'Blocked or overdue work', value: num(summary.blocked_work) + num(summary.overdue_work), page: 'work-items', tone: 'danger' },
            { label: 'Due in the planning window', value: num(summary.due_this_week), page: 'calendar', tone: 'warning' },
            { label: 'Awaiting review', value: num(summary.pending_reviews), page: 'work-items', tone: 'warning' }
        ];
        host.innerHTML = rows.map(function (item) {
            return '<button class="pm-planning-pressure-row pm-is-' + item.tone + '" type="button" data-pm-page="' + item.page + '"><span>' + esc(item.label) + '</span><strong>' + item.value + '</strong><i data-lucide="chevron-right"></i></button>';
        }).join('');
    }

    function renderHealth(items) {
        var host = root.querySelector('[data-dashboard-health]');
        if (!host) return;
        if (!items || !items.length) {
            host.innerHTML = '<p class="pm-planning-health-empty">Health appears when projects are available.</p>';
            return;
        }
        var total = items.reduce(function (sum, item) { return sum + num(item.project_count); }, 0) || 1;
        host.innerHTML = '<div class="pm-planning-health-label"><span>Portfolio health</span><span>' + total + ' projects</span></div><div class="pm-planning-health-bar">' + items.map(function (item) {
            var key = String(item.health || 'healthy').toLowerCase();
            var tone = /block|delay/.test(key) ? 'danger' : (/risk/.test(key) ? 'warning' : 'success');
            return '<span class="pm-is-' + tone + '" style="width:' + Math.max(2, Math.round((num(item.project_count) / total) * 100)) + '%" title="' + esc(label(key) + ': ' + num(item.project_count)) + '"></span>';
        }).join('') + '</div><div class="pm-planning-health-legend">' + items.map(function (item) {
            return '<span><i class="pm-ui-dot ' + (/block|delay/.test(String(item.health).toLowerCase()) ? 'red' : (/risk/.test(String(item.health).toLowerCase()) ? 'orange' : 'green')) + '"></i>' + esc(label(item.health)) + ' <b>' + num(item.project_count) + '</b></span>';
        }).join('') + '</div>';
    }

    function renderProjects(items) {
        var host = root.querySelector('[data-dashboard-projects]');
        if (!host) return;
        if (!items || !items.length) {
            host.innerHTML = emptyState('No projects in scope', 'Create or join a project to begin planning.');
            return;
        }
        host.innerHTML = '<div class="pm-ui-table-wrap"><table class="pm-ui-table pm-planning-watchlist"><thead><tr><th>Project</th><th>Health</th><th>Open / blocked</th><th>Progress</th><th>Due</th><th>Owner</th><th><span class="pm-sr-only">Open</span></th></tr></thead><tbody>' + items.map(function (item) {
            var health = item.health || 'healthy';
            return '<tr data-pm-search-item data-pm-search-text="' + esc([item.project_code, item.title, item.owner_name, health].join(' ')) + '"><td><span class="pm-planning-code">' + esc(item.project_code || 'PROJECT') + '</span><strong>' + esc(item.title || 'Untitled project') + '</strong></td><td><span class="pm-status-chip ' + statusClass(health) + '">' + esc(label(health)) + '</span></td><td><strong>' + num(item.open_work_count) + '</strong> / <span class="pm-planning-blocked-count">' + num(item.blocked_count) + '</span></td><td><div class="pm-planning-progress-label"><span>' + num(item.progress) + '%</span></div><div class="pm-ui-progress" style="--pm-pct:' + Math.max(0, Math.min(100, num(item.progress))) + '%"><span></span></div></td><td><span class="pm-planning-date' + (isOverdue(item.due_date) ? ' pm-is-overdue' : '') + '">' + esc(dateLabel(item.due_date)) + '</span></td><td>' + esc(item.owner_name || 'Unassigned') + '</td><td><button class="pm-icon-btn" type="button" data-pm-action="open-project-page" data-project-id="' + esc(item.id) + '" aria-label="Open ' + esc(item.title || 'project') + '"><i data-lucide="arrow-up-right"></i></button></td></tr>';
        }).join('') + '</tbody></table></div>';
    }

    function renderMilestones(items) {
        var host = root.querySelector('[data-dashboard-milestones]');
        if (!host) return;
        if (!items || !items.length) {
            host.innerHTML = emptyState('No open milestones', 'There are no upcoming milestones in the current scope.');
            return;
        }
        host.innerHTML = items.map(function (item) {
            var health = isOverdue(item.due_date) ? 'Overdue' : (item.health || item.status || 'Planned');
            return '<button class="pm-ui-row pm-ui-row-button" type="button" data-pm-page="milestones" data-pm-search-item><span class="pm-ui-dot ' + (/overdue|block|delay/.test(String(health).toLowerCase()) ? 'red' : (/risk/.test(String(health).toLowerCase()) ? 'orange' : 'green')) + '"></span><span class="pm-dashboard-row-main"><strong class="pm-ui-row-title">' + esc(item.title || 'Milestone') + '</strong><small class="pm-ui-row-sub">' + esc((item.project_title || 'Project') + ' · ' + dateLabel(item.due_date) + ' · ' + num(item.progress) + '%') + '</small></span><span class="pm-status-chip ' + statusClass(health) + '">' + esc(label(health)) + '</span></button>';
        }).join('');
    }

    function renderActivity(items) {
        var host = root.querySelector('[data-dashboard-activity]');
        if (!host) return;
        if (!items || !items.length) {
            host.innerHTML = emptyState('No recent movement', 'Project changes will appear here as work progresses.');
            return;
        }
        host.innerHTML = items.slice(0, 6).map(function (item) {
            var action = label(item.action_key || item.object_type || 'Activity');
            return '<button class="pm-ui-row pm-ui-row-button" type="button" data-pm-action="open-project-page" data-project-id="' + esc(item.project_id || '') + '" data-pm-search-item><span class="pm-ui-dot cyan"></span><span class="pm-dashboard-row-main"><strong class="pm-ui-row-title">' + esc(item.message || action) + '</strong><small class="pm-ui-row-sub">' + esc((item.actor_name || 'PMS') + ' · ' + (item.project_title || 'Project') + ' · ' + relativeTime(item.created_at)) + '</small></span><span class="pm-planning-code">' + esc(action) + '</span></button>';
        }).join('');
    }

    function render(data) {
        renderSummary(data);
        renderDecisions(data);
        renderPressure(data);
        renderHealth(data.health_snapshot || []);
        renderProjects(data.projects || []);
        renderMilestones(data.milestones || []);
        renderActivity(data.activity || []);
        if (typeof PM.initLucide === 'function') PM.initLucide();
        if (typeof PM.applySearch === 'function') PM.applySearch();
    }

    function showError(message) {
        ['decisions', 'pressure', 'projects', 'milestones', 'activity'].forEach(function (key) {
            var host = root.querySelector('[data-dashboard-' + key + ']');
            if (host) host.innerHTML = emptyState('Planning data unavailable', message || 'Unable to load planning data.');
        });
        if (typeof PM.showToast === 'function') PM.showToast('Planning unavailable', message || 'Unable to load planning data.', 'danger');
    }

    function load() {
        var refresh = root.querySelector('[data-pm-dashboard-refresh]');
        if (refresh) refresh.disabled = true;
        return PM.apiGet('dashboard/data').then(function (data) {
            render(data || {});
            if (refresh) refresh.disabled = false;
            return true;
        }).catch(function (error) {
            if (refresh) refresh.disabled = false;
            showError(error.message || 'Unable to load planning data.');
            return false;
        });
    }

    root.addEventListener('click', function (event) {
        var refresh = event.target.closest('[data-pm-dashboard-refresh]');
        if (refresh) {
            event.preventDefault();
            load().then(function (ok) {
                if (ok && typeof PM.showToast === 'function') PM.showToast('Planning refreshed', 'Current exceptions and delivery signals were reloaded.', 'success');
            });
            return;
        }
        var work = event.target.closest('[data-dashboard-work-id]');
        if (work && typeof PM.openWorkItemDetail === 'function') {
            event.preventDefault();
            PM.openWorkItemDetail(work.getAttribute('data-dashboard-work-id'));
        }
    });

    window.PMSDashboardPage = { reload: load };
    load();
}());
</script>
