(function (window, document) {
    'use strict';

    var P = window.HRMSPerformance;
    var root = document.querySelector('[data-performance-v1][data-initial-section="team"]');
    if (!P || !root || root.dataset.pageReady === '1') return;
    root.dataset.pageReady = '1';

    var page = { rows: [], reviews: [], reviewAvailable: true, filter: 'all' };

    function count(row, key) {
        var result = Number(row && row[key]);
        return isFinite(result) && result > 0 ? result : 0;
    }

    function uniqueOptions(rows, key, label) {
        var values = {};
        rows.forEach(function (row) {
            var value = String((row.employee || {})[key] || '').trim();
            if (value) values[value] = true;
        });
        return '<option value="">All ' + P.esc(label) + '</option>' + Object.keys(values).sort().map(function (value) {
            return '<option value="' + P.esc(value) + '">' + P.esc(value) + '</option>';
        }).join('');
    }

    function flags(row) {
        var value = (row.summary || {}).manager_adjusted_achievement;
        var numeric = value === null || value === undefined || value === '' ? null : Number(value);
        if (numeric != null && !isFinite(numeric)) numeric = null;
        return {
            score: numeric,
            submitted: count(row, 'submitted_kpi_count'),
            returned: count(row, 'returned_kpi_count'),
            overdue: count(row, 'overdue_kpi_count'),
            low: numeric !== null && numeric < 60
        };
    }

    function requiresAttention(row) {
        var f = flags(row);
        return f.submitted > 0 || f.returned > 0 || f.overdue > 0 || f.low;
    }

    function status(row) {
        var f = flags(row);
        if (f.overdue || f.returned) return { label: 'Needs follow-up', tone: 'warn' };
        if (f.submitted) return { label: 'KPI review pending', tone: 'warn' };
        if (f.low) return { label: 'Below threshold', tone: 'warn' };
        if (f.score === null) return { label: 'Not evaluated', tone: '' };
        return { label: 'Evaluated', tone: 'good' };
    }

    function reviewFor(employeeId) {
        if (!page.reviewAvailable) return null;
        var matches = page.reviews.filter(function (review) {
            return Number(review.employee_id || 0) === Number(employeeId || 0) &&
                String(review.review_type || 'annual') === 'annual';
        }).sort(function (a, b) { return Number(b.id || 0) - Number(a.id || 0); });
        return matches.length ? matches[0] : null;
    }

    function appraisalMarkup(employeeId) {
        if (!page.reviewAvailable) return '<span class="pv-team2-muted">Unavailable</span>';
        var review = reviewFor(employeeId);
        return review ? P.chip(review.status || 'not_started', P.tone(review.status)) : '<span class="pv-team2-muted">Not launched</span>';
    }

    function scoreMarkup(value) {
        if (value === null || value === undefined || value === '' || !isFinite(Number(value))) {
            return '<span class="pv-team2-unrated">Not evaluated<small>No verified score</small></span>';
        }
        var score = Math.max(0, Math.min(100, Number(value)));
        return '<div class="pv-team2-score"><strong>' + score.toFixed(1) + '%</strong><div class="pv-team2-track" aria-label="Verified achievement ' + score.toFixed(1) + ' percent"><span style="width:' + score + '%"></span></div></div>';
    }

    function attentionMarkup(row) {
        var f = flags(row), parts = [];
        if (f.submitted) parts.push('<span class="pv-team2-flag">' + f.submitted + ' to verify</span>');
        if (f.returned) parts.push('<span class="pv-team2-flag warning">' + f.returned + ' returned</span>');
        if (f.overdue) parts.push('<span class="pv-team2-flag warning">' + f.overdue + ' overdue</span>');
        if (f.low) parts.push('<span class="pv-team2-flag warning">Low score</span>');
        return parts.length ? '<div class="pv-team2-flags">' + parts.join('') + '</div>' : '<span class="pv-team2-muted">—</span>';
    }

    function table(rows) {
        if (!page.rows.length) {
            return '<div class="pv-team2-empty"><strong>No employees in your Performance scope</strong><p>Employee visibility depends on your current HRMS role and reporting assignments.</p></div>';
        }
        if (!rows.length) {
            return '<div class="pv-team2-empty"><strong>No matching employees</strong><p>Try another search, status, or department filter.</p><button type="button" class="pv-btn" data-team-clear>Clear filters</button></div>';
        }
        return '<div class="pv-table-wrap pv-team2-table-scroll"><table class="pv-table pv-team2-table"><thead><tr>' +
            '<th>Employee</th><th>Department / Role</th><th>KRAs</th><th>KPIs Verified</th><th>Verified Achievement</th><th>Appraisal</th><th>Attention</th><th>Action</th>' +
            '</tr></thead><tbody>' + rows.map(function (row) {
                var e = row.employee || {};
                var f = flags(row);
                var assigned = count(row, 'objective_count');
                var verified = count(row, 'verified_kpi_count');
                var total = count(row, 'kpi_count');
                var id = Number(e.id || 0);
                return '<tr><td>' + P.person(e) + '</td><td><strong>' + P.esc(e.department_name || 'No department') +
                    '</strong><small>' + P.esc(e.designation_name || 'No designation') + '</small></td>' +
                    '<td><strong>' + assigned + '</strong><small>Assigned</small></td>' +
                    '<td><strong>' + verified + ' / ' + total + '</strong><small>Verified / total</small></td>' +
                    '<td>' + scoreMarkup(f.score) + '</td><td>' + appraisalMarkup(id) + '</td><td>' + attentionMarkup(row) + '</td><td>' +
                    (id > 0 ? '<button class="pv-btn pv-team2-open" type="button" data-pv-route="performance-team-' + id + '">Open Profile ' + P.icon('arrow-up-right') + '</button>' : '<span class="pv-team2-muted">Unavailable</span>') +
                    '</td></tr>';
            }).join('') + '</tbody></table></div>';
    }

    function isMatch(row, values) {
        var e = row.employee || {};
        var query = (String(e.display_name || '') + ' ' + String(e.employee_code || '') + ' ' + String(e.department_name || '') + ' ' + String(e.designation_name || '')).toLowerCase();
        if (values.search && query.indexOf(values.search) < 0) return false;
        if (values.department && String(e.department_name || '') !== values.department) return false;
        if (values.stage && String(e.employment_stage || '') !== values.stage) return false;
        var f = flags(row);
        if (values.filter === 'attention' && !requiresAttention(row)) return false;
        if (values.filter === 'review' && !f.submitted) return false;
        if (values.filter === 'overdue' && !f.overdue) return false;
        if (values.filter === 'not_evaluated' && f.score !== null) return false;
        return true;
    }

    function applyFilters(context) {
        var content = context.content;
        var values = {
            search: String((content.querySelector('[data-team-search]') || {}).value || '').trim().toLowerCase(),
            department: String((content.querySelector('[data-team-department]') || {}).value || ''),
            stage: String((content.querySelector('[data-team-stage]') || {}).value || ''),
            filter: page.filter
        };
        var rows = page.rows.filter(function (row) { return isMatch(row, values); });
        var host = content.querySelector('[data-team-table]');
        if (host) host.innerHTML = table(rows);
        var visible = content.querySelector('[data-team-visible]');
        if (visible) visible.textContent = rows.length + ' of ' + page.rows.length + ' employees';
        content.querySelectorAll('[data-team-tab]').forEach(function (button) {
            var active = button.dataset.teamTab === page.filter;
            button.classList.toggle('active', active);
            button.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        P.lucide();
    }

    function statCard(icon, label, value, detail, mood, fraction) {
        var p = isFinite(Number(fraction)) ? Math.max(0, Math.min(100, Number(fraction))) : 0;
        return '<div class="pv-card pv-team2-stat ' + P.esc(mood || '') + '"><span class="pv-team2-stat-icon">' + P.icon(icon) + '</span><div class="pv-team2-stat-main"><span>' + P.esc(label) + '</span><strong>' + P.esc(value) + '</strong><small>' + P.esc(detail) + '</small><div class="pv-team2-meter"><span style="width:' + p + '%"></span></div></div></div>';
    }

    function shortcut(icon, title, detail, route) {
        return '<button type="button" class="pv-team2-shortcut" ' + (route === 'filter:attention' ? 'data-team-jump="attention"' : 'data-pv-route="' + P.esc(route) + '"') + '><span class="pv-team2-shortcut-icon">' + P.icon(icon) + '</span><span><strong>' + P.esc(title) + '</strong><small>' + P.esc(detail) + '</small></span>' + P.icon('arrow-up-right') + '</button>';
    }

    function render(context) {
        if (context.state.experienceRole === 'employee') {
            context.content.innerHTML = P.empty('Team Performance is available to authorized managers and HR staff.');
            return Promise.resolve();
        }
        page.filter = 'all';
        page.reviewAvailable = true;
        // The team feed is the authoritative scope. An appraisal-permission failure must
        // not turn a valid team workspace into an error or imply that no appraisals exist.
        return Promise.all([
            context.request('/team'),
            context.request('/reviews').catch(function () { page.reviewAvailable = false; return {}; })
        ]).then(function (responses) {
            page.rows = Array.isArray(responses[0].rows) ? responses[0].rows : [];
            var raw = responses[1].reviews || responses[1].rows;
            var ids = {};
            page.rows.forEach(function (row) { ids[Number((row.employee || {}).id || 0)] = true; });
            page.reviews = (Array.isArray(raw) ? raw : []).filter(function (review) {
                return ids[Number(review.employee_id || 0)] === true && String(review.review_type || 'annual') === 'annual';
            });
            var evaluated = page.rows.filter(function (row) { return flags(row).score !== null; }).length;
            var pending = page.rows.reduce(function (n, row) { return n + count(row, 'submitted_kpi_count'); }, 0);
            var overdue = page.rows.reduce(function (n, row) { return n + count(row, 'overdue_kpi_count'); }, 0);
            var activeKras = page.rows.reduce(function (n, row) { return n + count(row, 'objective_count'); }, 0);
            var needAction = page.rows.filter(requiresAttention).length;
            var open = 0;
            page.rows.forEach(function (row) {
                var review = reviewFor((row.employee || {}).id);
                if (review && !/^(draft|not_started|not_sent|cancelled|completed|finalized|archived)$/.test(String(review.status || ''))) open++;
            });
            var canWorkbench = !!context.state.canManageWorkbench;
            var periodInfo = (context.state.bootstrap || {}).periods || [];
            var period = periodInfo.filter(function (p) { return String(p.status || '') === 'active'; })[0] || null;
            context.content.innerHTML = '<div class="pv-team2-page">' +
                P.hero('Team Performance', 'Review verified results, pending KPI work and appraisals across your authorized team.', { icon: 'users-round' }) +
                '<div class="pv-team2-stats">' +
                statCard('users-round', 'Team Members', page.rows.length, evaluated + ' evaluated', 'blue', page.rows.length ? evaluated / page.rows.length * 100 : 0) +
                statCard('target', 'Assigned KRAs', activeKras, 'Assigned in your current scope', 'green', page.rows.length ? Math.min(100, activeKras / page.rows.length * 100) : 0) +
                statCard('clipboard-check', 'Submitted KPIs', pending, overdue + ' overdue KPI' + (overdue === 1 ? '' : 's'), 'orange', page.rows.length ? Math.min(100, pending / page.rows.length * 100) : 0) +
                statCard('file-check-2', 'Open Appraisals', page.reviewAvailable ? open : '—', page.reviewAvailable ? 'Latest launched reviews in scope' : 'Appraisal status unavailable', 'purple', page.rows.length && page.reviewAvailable ? open / page.rows.length * 100 : 0) +
                '</div><div class="pv-team2-shortcuts">' +
                shortcut('clipboard-check', 'Open KPI Reviews', pending + ' submitted for verification', 'performance-objectives') +
                shortcut('users', 'Employees needing action', needAction + ' employee' + (needAction === 1 ? '' : 's') + ' flagged', 'filter:attention') +
                shortcut('file-check-2', 'Appraisals', page.reviewAvailable ? open + ' active review' + (open === 1 ? '' : 's') : 'Open appraisal workspace', 'performance-appraisals') +
                (canWorkbench ? shortcut('briefcase-business', 'Recommendations', 'Decisions and follow-ups', 'performance-workbench') : '') +
                '</div><section class="pv-card pv-team2-register"><div class="pv-team2-tabs" role="tablist" aria-label="Team performance filters">' +
                [['all', 'All Employees', page.rows.length], ['attention', 'Needs Attention', needAction], ['review', 'KPI Reviews', page.rows.filter(function (row) { return flags(row).submitted > 0; }).length], ['overdue', 'Overdue', page.rows.filter(function (row) { return flags(row).overdue > 0; }).length], ['not_evaluated', 'Not Evaluated', page.rows.length - evaluated]].map(function (item) {
                    return '<button type="button" role="tab" data-team-tab="' + item[0] + '" aria-selected="' + (item[0] === page.filter ? 'true' : 'false') + '" class="' + (item[0] === page.filter ? 'active' : '') + '">' + item[1] + ' <small>' + item[2] + '</small></button>';
                }).join('') + '</div><div class="pv-team2-register-head"><div><h2>Employee Performance Register</h2><p>' +
                (period ? 'Active period: ' + P.esc(period.name || 'Current period') + ' · ' : '') +
                'Only authorized employees are shown. An unavailable score is not a low score.</p></div><span class="pv-team2-visible" data-team-visible>' + page.rows.length + ' of ' + page.rows.length + ' employees</span></div>' +
                '<div class="pv-team2-filters"><label class="pv-team2-search">' + P.icon('search') + '<input data-team-search aria-label="Search team employees" placeholder="Search name, code or designation"></label>' +
                '<label class="pv-team2-filter">Department <select data-team-department>' + uniqueOptions(page.rows, 'department_name', 'departments') + '</select></label>' +
                '<label class="pv-team2-filter">Employment stage <select data-team-stage>' + uniqueOptions(page.rows, 'employment_stage', 'stages') + '</select></label>' +
                '<button type="button" class="pv-btn" data-team-clear>' + P.icon('rotate-ccw') + ' Clear</button></div>' +
                (page.reviewAvailable ? '' : '<div class="pv-team2-info" role="status">Appraisal status is unavailable for this login. Team performance remains available; appraisal access is checked separately.</div>') +
                '<div data-team-table>' + table(page.rows) + '</div></section></div>';
            P.lucide();
        });
    }

    var context = P.create(root);
    context.content.addEventListener('input', function (event) {
        if (event.target.matches('[data-team-search]')) applyFilters(context);
    });
    context.content.addEventListener('change', function (event) {
        if (event.target.matches('[data-team-department],[data-team-stage]')) applyFilters(context);
    });
    context.content.addEventListener('click', function (event) {
        var jump = event.target.closest('[data-team-jump]');
        if (jump) {
            event.preventDefault();
            page.filter = jump.dataset.teamJump || 'all';
            applyFilters(context);
            var register = context.content.querySelector('.pv-team2-register');
            if (register && typeof register.scrollIntoView === 'function') register.scrollIntoView({block: 'start', behavior: 'smooth'});
            return;
        }
        var tab = event.target.closest('[data-team-tab]');
        if (tab) {
            event.preventDefault();
            page.filter = tab.dataset.teamTab;
            applyFilters(context);
            return;
        }
        if (event.target.closest('[data-team-clear]')) {
            event.preventDefault();
            page.filter = 'all';
            var search = context.content.querySelector('[data-team-search]');
            var department = context.content.querySelector('[data-team-department]');
            var stage = context.content.querySelector('[data-team-stage]');
            if (search) search.value = '';
            if (department) department.value = '';
            if (stage) stage.value = '';
            applyFilters(context);
        }
    });
    context.boot(render);
})(window, document);
