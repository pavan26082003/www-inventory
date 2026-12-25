(function (window, document) {
    'use strict';

    var P = window.HRMSPerformance;
    var root = document.querySelector('[data-performance-v1][data-initial-section="overview"]');
    if (!P || !root || root.dataset.pageReady === '1') return;
    root.dataset.pageReady = '1';

    var page = {tab: 'members', query: '', department: '', status: '', rows: [], reviews: [], employee: null};
    var CLOSED_REVIEWS = {draft: true, completed: true, finalized: true, cancelled: true};
    function number(value) { var n = Number(value); return isFinite(n) && n > 0 ? n : 0; }
    function hasScore(value) { return value !== null && value !== undefined && value !== '' && isFinite(Number(value)); }
    function count(rows, field) { return rows.reduce(function (sum, row) { return sum + number(row[field]); }, 0); }
    function percent(part, total) { return total > 0 ? Math.min(100, Math.max(0, part * 100 / total)) : 0; }
    function icon(name) { return P.icon(name); }
    function escape(text) { return P.esc(text); }
    function isOpen(review) { return !!review && !CLOSED_REVIEWS[String(review.status || '').toLowerCase()]; }
    function labelStatus(status) {
        var labels = {not_sent: 'Not launched', draft: 'Draft', employee_review: 'Employee review', manager_review: 'Manager review', completed: 'Completed', finalized: 'Finalized', ready_for_manager_completion: 'Manager completion', pending_hr_verification: 'HR verification'};
        return labels[String(status || '')] || P.label(status || 'Not launched');
    }
    function latest(reviews) {
        return (reviews || []).slice().sort(function (a, b) { return number(b.id) - number(a.id); })[0] || null;
    }
    function scopedReviews(rows) {
        var seen = {}, reviews = [];
        rows.forEach(function (row) {
            (row.reviews || []).forEach(function (review) {
                var id = number(review.id);
                if (!id || seen[id]) return;
                seen[id] = true;
                reviews.push(review);
            });
        });
        return reviews;
    }
    function rowState(row) {
        var score = (row.summary || {}).manager_adjusted_achievement;
        if (number(row.overdue_kpi_count) > 0) return {key: 'overdue', text: 'Overdue KPI', tone: 'bad'};
        if (number(row.submitted_kpi_count) > 0) return {key: 'review', text: 'Review required', tone: 'warn'};
        if (number(row.returned_kpi_count) > 0) return {key: 'returned', text: 'KPI returned', tone: 'warn'};
        if (hasScore(score) && Number(score) < 60) return {key: 'low', text: 'Low verified score', tone: 'warn'};
        if (hasScore(score)) return {key: 'evaluated', text: 'Evaluated', tone: 'good'};
        if (number(row.objective_count) > 0) return {key: 'progress', text: 'KRA assigned', tone: ''};
        return {key: 'not_started', text: 'Not evaluated', tone: ''};
    }
    function latestReview(row) { return latest(row.reviews); }
    function button(route, text, primary) {
        return '<button type="button" class="pv-btn' + (primary ? ' primary' : '') + '" data-pv-route="' + escape(route) + '">' + escape(text) + '</button>';
    }
    function meter(current, total) {
        var pct = percent(current, total);
        return '<div class="pv-ov-meter" role="progressbar" aria-label="' + escape(current + ' of ' + total) + '" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' + Math.round(pct) + '"><span style="width:' + pct.toFixed(1) + '%"></span></div>';
    }
    function statCard(iconName, title, value, detail, current, total, kind) {
        return '<article class="pv-ov-stat pv-card pv-ov-' + escape(kind || 'blue') + '"><span class="pv-ov-stat-icon">' + icon(iconName) + '</span><div class="pv-ov-stat-content"><span class="pv-ov-stat-title">' + escape(title) + '</span><strong class="pv-ov-stat-value">' + escape(value) + '</strong><small>' + escape(detail) + '</small>' +
            (total != null ? meter(current, total) : '') + '</div></article>';
    }
    function shortcut(iconName, label, detail, route, kind) {
        return '<button type="button" class="pv-ov-shortcut pv-ov-' + escape(kind || 'blue') + '" data-pv-route="' + escape(route) + '"><span class="pv-ov-shortcut-icon">' + icon(iconName) + '</span><span class="pv-ov-shortcut-copy"><strong>' + escape(label) + '</strong><small>' + escape(detail) + '</small></span>' + icon('arrow-up-right') + '</button>';
    }
    function header(title, subtitle, options) {
        return P.hero(title, subtitle, {icon: 'users-round', actions: options || ''});
    }
    var TABS = [['members', 'Team Members'], ['kras', 'KRA Progress'], ['appraisals', 'Appraisal Status'], ['attention', 'Requires Attention']];
    function tabMarkup(options) {
        return '<div class="pv-ov-tabs" role="tablist" aria-label="Performance overview sections">' + options.map(function (option) {
            var active = page.tab === option[0];
            return '<button type="button" role="tab" data-pv-ov-tab="' + escape(option[0]) + '" aria-selected="' + (active ? 'true' : 'false') + '" class="' + (active ? 'active' : '') + '">' + escape(option[1]) +
                (option[2] != null ? ' <span>' + escape(option[2]) + '</span>' : '') + '</button>';
        }).join('') + '</div>';
    }
    function tabCounts() {
        var rows = page.rows, reviews = page.reviews.filter(function (review) { return String(review.status || '') !== 'draft'; });
        return {
            members: rows.length,
            kras: count(rows, 'objective_count'),
            appraisals: reviews.filter(isOpen).length,
            attention: rows.filter(function (row) { return ATTENTION[rowState(row).key]; }).length
        };
    }
    var ATTENTION = {overdue: 4, review: 3, returned: 2, low: 1};
    function attentionReason(row, state) {
        if (state.key === 'overdue') return number(row.overdue_kpi_count) + ' overdue KPI' + (number(row.overdue_kpi_count) === 1 ? '' : 's');
        if (state.key === 'review') return number(row.submitted_kpi_count) + ' KPI' + (number(row.submitted_kpi_count) === 1 ? '' : 's') + ' awaiting verification';
        if (state.key === 'returned') return number(row.returned_kpi_count) + ' returned KPI' + (number(row.returned_kpi_count) === 1 ? '' : 's');
        return 'Verified score ' + Number((row.summary || {}).manager_adjusted_achievement).toFixed(1) + '%';
    }
    function attentionPanel(rows) {
        var items = rows.map(function (row) { return {row: row, state: rowState(row)}; }).filter(function (item) { return ATTENTION[item.state.key]; })
            .sort(function (a, b) { return ATTENTION[b.state.key] - ATTENTION[a.state.key]; });
        var list = items.slice(0, 5).map(function (item) {
            var employee = item.row.employee || {}, tone = item.state.tone === 'bad' ? 'red' : 'orange';
            return '<button type="button" class="pv-ov-attn" data-pv-route="performance-team-' + number(employee.id) + '"><span class="pv-ov-mini pv-ov-tone-' + tone + '">' + icon(item.state.key === 'overdue' ? 'alarm-clock' : item.state.key === 'low' ? 'trending-down' : 'clipboard-check') + '</span>' +
                '<span class="pv-ov-attn-who"><strong>' + escape(employee.display_name || 'Employee') + '</strong><small>' + escape(employee.designation_name || employee.department_name || 'Employee') + '</small></span>' +
                '<span class="pv-ov-attn-why">' + P.chip(item.state.text, item.state.tone) + '<small>' + escape(attentionReason(item.row, item.state)) + '</small></span>' + icon('chevron-right') + '</button>';
        }).join('');
        return '<section class="pv-card pv-ov-panel"><div class="pv-ov-panel-head"><div><h2>Needs attention</h2><p>Employees with overdue, returned or awaiting-review KPIs, or a low verified score.</p></div><span class="pv-ov-count">' + items.length + '</span></div>' +
            (list ? '<div class="pv-ov-attn-list">' + list + '</div>' : P.empty('Nothing needs attention right now.')) + '</section>';
    }
    function shortcutsPanel(calls, title) {
        return '<section class="pv-card pv-ov-panel"><div class="pv-ov-panel-head"><div><h2>' + escape(title || 'Quick actions') + '</h2><p>Jump straight to the work that needs you.</p></div></div>' +
            '<nav class="pv-ov-shortcuts" aria-label="Performance quick actions">' + calls.map(function (call) { return shortcut.apply(null, call); }).join('') + '</nav></section>';
    }
    function titleBar(title, description, route, actionLabel) {
        return '<div class="pv-ov-panel-head"><div><h2>' + escape(title) + '</h2><p>' + escape(description) + '</p></div>' +
            (route ? button(route, actionLabel || 'View all') : '') + '</div>';
    }
    function teamFilters(rows) {
        var departments = {};
        rows.forEach(function (row) {
            var dept = String((row.employee || {}).department_name || '').trim();
            if (dept) departments[dept] = true;
        });
        return '<div class="pv-ov-filters"><label class="pv-ov-search">' + icon('search') + '<input type="search" data-pv-ov-search placeholder="Search employee, code or role" aria-label="Search employees" value="' + escape(page.query) + '"></label>' +
            '<label class="pv-ov-filter"><select data-pv-ov-department aria-label="Filter department"><option value="">All departments</option>' +
            Object.keys(departments).sort().map(function (dept) { return '<option value="' + escape(dept) + '"' + (page.department === dept ? ' selected' : '') + '>' + escape(dept) + '</option>'; }).join('') + '</select></label>' +
            '<label class="pv-ov-filter"><select data-pv-ov-status aria-label="Filter status">' +
            [['', 'All statuses'], ['review', 'Review required'], ['returned', 'Returned'], ['overdue', 'Overdue'], ['low', 'Low verified score'], ['evaluated', 'Evaluated'], ['progress', 'KRA assigned'], ['not_started', 'Not evaluated']].map(function (entry) {
                return '<option value="' + escape(entry[0]) + '"' + (page.status === entry[0] ? ' selected' : '') + '>' + escape(entry[1]) + '</option>';
            }).join('') + '</select></label><span class="pv-ov-result" data-pv-ov-result aria-live="polite"></span></div>';
    }
    function scoreCell(row) {
        var score = (row.summary || {}).manager_adjusted_achievement;
        if (!hasScore(score)) return '<span class="pv-ov-muted">Not evaluated</span>';
        var n = Math.min(100, Math.max(0, Number(score)));
        return '<div class="pv-ov-score"><span>' + escape(Number(score).toFixed(1)) + '%</span>' + meter(n, 100) + '</div>';
    }
    function teamTable(rows) {
        if (!rows.length) return P.empty('No employees match these filters.');
        var extraHeaders = page.tab === 'kras' ? '<th>KPIs verified</th><th>Pending review</th><th>Returned</th>' : page.tab === 'appraisals' ? '<th>Current appraisal</th><th>Current stage</th><th>Assigned manager</th>' : page.tab === 'attention' ? '<th>Reason</th><th>Overdue KPIs</th><th>Pending review</th>' : '<th>KPIs verified</th><th>Verified achievement</th><th>Appraisal</th>';
        return '<div class="pv-table-wrap pv-ov-table-scroll"><table class="pv-table pv-ov-table"><thead><tr><th>Employee</th><th>Department</th><th>Assigned KRAs</th>' + extraHeaders + '<th>Action</th></tr></thead><tbody>' +
            rows.map(function (row) {
                var employee = row.employee || {}, review = latestReview(row), state = rowState(row);
                var action = button('performance-team-' + number(employee.id), 'View profile');
                var other = page.tab === 'kras' ? '<td>' + number(row.verified_kpi_count) + ' / ' + number(row.kpi_count) + '</td><td>' + number(row.submitted_kpi_count) + '</td><td>' + number(row.returned_kpi_count) + '</td>' :
                    page.tab === 'appraisals' ? '<td>' + (review ? escape(review.appraisal_cycle_name || review.period_name || 'Appraisal') : '<span class="pv-ov-muted">Not launched</span>') + '</td><td>' + P.chip(labelStatus(review && review.status), P.tone(review && review.status)) + '</td><td>' + escape(review && review.manager_name || '—') + '</td>' :
                    page.tab === 'attention' ? '<td>' + P.chip(state.text, state.tone) + '</td><td>' + number(row.overdue_kpi_count) + '</td><td>' + number(row.submitted_kpi_count) + '</td>' :
                    '<td>' + number(row.verified_kpi_count) + ' / ' + number(row.kpi_count) + '</td><td>' + scoreCell(row) + '</td><td>' + P.chip(labelStatus(review && review.status), P.tone(review && review.status)) + '</td>';
                return '<tr><td>' + P.person(employee) + '</td><td>' + escape(employee.department_name || 'Not assigned') + '</td><td>' + number(row.objective_count) + '</td>' + other + '<td>' + action + '</td></tr>';
            }).join('') + '</tbody></table></div>';
    }
    function filteredRows() {
        return page.rows.filter(function (row) {
            var employee = row.employee || {}, state = rowState(row);
            var queryHaystack = [employee.display_name, employee.employee_code, employee.designation_name, employee.department_name].join(' ').toLowerCase();
            return (!page.query || queryHaystack.indexOf(page.query.toLowerCase()) >= 0) &&
                (!page.department || String(employee.department_name || '') === page.department) &&
                (!page.status || state.key === page.status) &&
                (page.tab !== 'attention' || ['review', 'returned', 'overdue', 'low'].indexOf(state.key) !== -1);
        });
    }
    function renderTeamContent() {
        var host = root.querySelector('[data-pv-ov-content]');
        if (!host) return;
        var contentInfo = {
            members: ['Team Members', 'Employees in your authorized Performance scope.'],
            kras: ['KRA & KPI Progress', 'Assigned KRAs and verified KPI counts, without changing scoring rules.'],
            appraisals: ['Appraisal Status', 'Latest appraisal record per employee. Open the appraisal workspace for the full workflow.'],
            attention: ['Requires Attention', 'Only returned, overdue, submitted or low-scoring verified items appear here.']
        }[page.tab];
        var counts = tabCounts();
        host.innerHTML = titleBar(contentInfo[0], contentInfo[1], page.tab === 'appraisals' ? 'performance-appraisals' : 'performance-team', page.tab === 'appraisals' ? 'Open Appraisals' : 'View Team Performance') +
            tabMarkup(TABS.map(function (tab) { return [tab[0], tab[1], counts[tab[0]]]; })) +
            teamFilters(page.rows) + '<div data-pv-ov-results></div>';
        updateTeamResults();
    }
    function updateTeamResults() {
        var target = root.querySelector('[data-pv-ov-results]');
        if (!target) return;
        var rows = filteredRows();
        target.innerHTML = teamTable(rows);
        var label = root.querySelector('[data-pv-ov-result]');
        if (label) label.textContent = rows.length + ' of ' + page.rows.length + ' employees';
        P.lucide();
    }
    function renderTeam(context) {
        return context.request('/team').then(function (response) {
            page.rows = response.rows || response.team || [];
            // Use authorized team employees' review records, rather than filtering by the
            // launch-time manager_id. That filter can lose visibility after a manager change.
            page.reviews = scopedReviews(page.rows);
            var rows = page.rows, total = rows.length, evaluated = rows.filter(function (row) { return hasScore((row.summary || {}).manager_adjusted_achievement); }).length;
            var kras = count(rows, 'objective_count'), kpis = count(rows, 'kpi_count'), verified = count(rows, 'verified_kpi_count');
            var pending = count(rows, 'submitted_kpi_count'), returned = count(rows, 'returned_kpi_count'), overdue = count(rows, 'overdue_kpi_count');
            var launched = page.reviews.filter(function (review) { return String(review.status || '') !== 'draft'; });
            var open = launched.filter(isOpen).length;
            var isAdmin = context.state.role === 'admin';
            var heading = isAdmin ? 'Performance Overview' : 'My Team Performance';
            var description = isAdmin ? 'Monitor organization-wide performance and outstanding review actions.' : 'Monitor your direct reports, KPI reviews and appraisal activity.';
            var calls = [
                ['clipboard-check', 'Review submitted KPIs', pending + ' awaiting verification', 'performance-objectives', 'orange'],
                ['file-check-2', 'Appraisals', open + ' currently open', 'performance-appraisals', 'purple'],
                ['users', 'Team Performance', total + ' employees in scope', 'performance-team', 'blue']
            ];
            if (context.state.canManageWorkbench) calls.push(['list-checks', 'Recommendations', 'Open Workbench', 'performance-workbench', 'green']);
            context.content.innerHTML = '<div class="pv-ov-page">' + header(heading, description) +
                '<div class="pv-ov-stats">' +
                statCard('users', isAdmin ? 'Employees in Scope' : 'Team Members', total, evaluated + ' with verified scores', evaluated, total, 'blue') +
                statCard('target', 'Assigned KRAs', kras, verified + ' / ' + kpis + ' KPIs verified', verified, kpis, 'green') +
                statCard('shield-alert', 'KPIs Awaiting Review', pending, returned + ' returned · ' + overdue + ' overdue', null, null, 'orange') +
                statCard('clipboard-check', 'Open Appraisals', open, launched.length + ' launched appraisals in scope', open, launched.length, 'purple') +
                '</div><div class="pv-ov-grid">' + attentionPanel(rows) + shortcutsPanel(calls) + '</div>' +
                '<section class="pv-card pv-ov-register"><div data-pv-ov-content></div></section></div>';
            renderTeamContent();
        });
    }
    function objectiveStats(objectives) {
        var result = {total: 0, completed: 0, verified: 0, kpis: 0, submitted: 0, returned: 0, overdue: 0};
        var today = new Date();
        var day = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0') + '-' + String(today.getDate()).padStart(2, '0');
        (objectives || []).forEach(function (objective) {
            if (String(objective.status || '') === 'cancelled') return;
            result.total++;
            if (String(objective.status || '') === 'completed') result.completed++;
            ((objective.kpi_summary || {}).kpis || []).forEach(function (kpi) {
                var status = String(kpi.status || '');
                if (status === 'cancelled') return;
                result.kpis++;
                if (['verified', 'adjusted'].indexOf(String(kpi.verification_status || '')) !== -1) result.verified++;
                if (status === 'submitted') result.submitted++;
                if (status === 'returned' || String(kpi.verification_status || '') === 'returned') result.returned++;
                if (kpi.due_date && String(kpi.due_date).slice(0, 10) < day && ['verified', 'cancelled'].indexOf(status) === -1) result.overdue++;
            });
        });
        return result;
    }
    function renderEmployee(context) {
        return context.request('/profile/' + context.state.actor).then(function (profile) {
            page.employee = profile;
            var achievement = profile.achievement || {}, objectives = achievement.objectives || [];
            var stats = objectiveStats(objectives), score = (achievement.summary || {}).manager_adjusted_achievement;
            var currentReview = latest(profile.reviews || []);
            var status = labelStatus(currentReview && currentReview.status);
            var currentObjectives = objectives.filter(function (o) {return String(o.status || '') !== 'cancelled';});
            context.content.innerHTML = '<div class="pv-ov-page">' + header('My Performance', 'Track your KRAs, verified achievements and appraisal tasks.') +
                '<div class="pv-ov-stats">' +
                statCard('target', 'Assigned KRAs', stats.total, stats.completed + ' completed', stats.completed, stats.total, 'blue') +
                statCard('list-checks', 'KPI Verification', stats.verified + ' / ' + stats.kpis, stats.submitted + ' awaiting review', stats.verified, stats.kpis, 'green') +
                statCard('gauge', 'Verified Achievement', hasScore(score) ? Number(score).toFixed(1) + '%' : '—', hasScore(score) ? 'Manager-verified performance' : 'Not yet evaluated', null, null, 'orange') +
                statCard('clipboard-check', 'Latest Appraisal', status, currentReview ? 'Current appraisal status' : 'No appraisal launched', null, null, 'purple') + '</div>' +
                '<div class="pv-ov-grid single">' + shortcutsPanel([
                    ['target', 'My KRAs & KPIs', stats.total + ' assigned KRAs', 'performance-objectives', 'blue'],
                    ['clipboard-check', 'My Appraisals', status, 'performance-appraisals', 'purple']
                ]) + '</div><section class="pv-card pv-ov-register">' +
                titleBar('My Assigned KRAs', 'See assigned work and open the full page to update progress.', 'performance-objectives', 'Open KRAs & KPIs') +
                '<div class="pv-ov-objectives">' + (currentObjectives.length ? currentObjectives.slice(0, 8).map(function (objective) {
                    var kpi = objective.kpi_summary || {};
                    return '<div class="pv-ov-objective"><span class="pv-ov-objective-icon">' + icon('target') + '</span><div class="pv-ov-objective-copy"><strong>' + escape(objective.title || 'Untitled KRA') + '</strong><small>' + escape(P.label(objective.status || 'not_started')) + ' · ' + number(kpi.verified_kpi_count || kpi.verified_count || (kpi.kpis || []).filter(function (entry) {return ['verified','adjusted'].indexOf(String(entry.verification_status || '')) !== -1;}).length) + ' / ' + (kpi.kpis || []).length + ' KPIs verified</small></div>' + button('performance-objectives', 'Open') + '</div>';
                }).join('') : P.empty('No KRAs are currently assigned to you.')) + '</div>' +
                '<div class="pv-ov-personal-footer"><span>' + icon('info') + ' ' + escape(stats.returned + ' returned · ' + stats.overdue + ' overdue · ' + stats.submitted + ' waiting for manager review') + '</span>' +
                button('performance-appraisals', 'View appraisal status') + '</div></section></div>';
        });
    }
    var context = P.create(root);
    root.addEventListener('click', function (event) {
        var button = event.target.closest('[data-pv-ov-tab]');
        if (!button) return;
        page.tab = button.dataset.pvOvTab;
        page.status = '';
        root.querySelectorAll('[data-pv-ov-tab]').forEach(function (tab) {
            tab.classList.toggle('active', tab === button);
            tab.setAttribute('aria-selected', tab === button ? 'true' : 'false');
        });
        renderTeamContent();
    });
    root.addEventListener('input', function (event) {
        if (!event.target.matches('[data-pv-ov-search]')) return;
        page.query = event.target.value.trim();
        updateTeamResults();
    });
    root.addEventListener('change', function (event) {
        if (event.target.matches('[data-pv-ov-department]')) page.department = event.target.value;
        else if (event.target.matches('[data-pv-ov-status]')) page.status = event.target.value;
        else return;
        updateTeamResults();
    });
    context.boot(function (active) {
        return active.state.experienceRole === 'employee' ? renderEmployee(active) : renderTeam(active);
    });
})(window, document);
