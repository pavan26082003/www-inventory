(function (window, document) {
    'use strict';
    var P = window.HRMSPerformance;
    var root = document.querySelector('[data-performance-v1][data-initial-section="workbench"]');
    if (!P || !root || root.dataset.pageReady === '1') return;
    root.dataset.pageReady = '1';

    var model = {items: [], tab: 'pending', selected: '', page: 1, size: 10, search: '', type: '', scope: 'team', canManage: false};
    var context = P.create(root);
    function typeLabel(type) {
        return ({increment: 'Salary Increment', promotion: 'Promotion', promotion_increment: 'Promotion + Increment',
            bonus: 'Bonus / Reward', role_change: 'Role Change', training: 'Skill Development',
            pip: 'Performance Improvement Plan', recognition: 'Recognition', confirm_probation: 'Confirm Probation',
            extend_probation: 'Extend Probation', do_not_confirm: 'Do Not Confirm', contract_renewal: 'Contract Renewal',
            contract_non_renewal: 'Contract Non-renewal', no_action: 'No Action'})[type] || P.label(type);
    }
    function typeOf(row) { return String((row.recommendation || {}).recommendation_type || (row.recommendation || {}).outcome_type || ''); }
    function decisionOf(row) { return String(row.outcome ? row.outcome.decision || 'pending' : 'pending'); }
    function executionOf(row) { return String(row.outcome ? row.outcome.execution_status || 'not_started' : 'not_started'); }
    function keyOf(row) { return row.kind + ':' + row.id; }
    function escape(value) { return P.esc(value); }
    function rec(row) { return row.recommendation || {}; }
    function link(row) { return 'performance-workbench-' + row.kind + '-' + row.id; }
    function formatDate(value) { return value ? escape(String(value).slice(0, 10)) : '—'; }
    function build(recs, outcomes) {
        var by = {};
        outcomes.forEach(function (outcome) {
            var id = Number(outcome.recommendation_id || 0);
            if (id && (!by[id] || Number(outcome.id) > Number(by[id].id))) by[id] = outcome;
        });
        var rows = recs.map(function (r) {
            var outcome = by[Number(r.id)] || null;
            return {kind: outcome ? 'outcome' : 'recommendation', id: Number(outcome ? outcome.id : r.id), recommendation: r, outcome: outcome};
        });
        outcomes.forEach(function (o) {
            if (!Number(o.recommendation_id || 0)) rows.push({kind: 'outcome', id: Number(o.id), recommendation: o, outcome: o});
        });
        return rows;
    }
    function tabOf(row) {
        var d = decisionOf(row), e = executionOf(row);
        if (e === 'completed') return 'completed';
        if (/^(returned|rejected)$/.test(d)) return 'returned';
        if (/^(approved|modified)$/.test(d)) return 'approved';
        return 'pending';
    }
    function counts() {
        return model.items.reduce(function (r, item) { r[tabOf(item)]++; return r; }, {pending: 0, approved: 0, returned: 0, completed: 0});
    }
    function matching() {
        return model.items.filter(function (item) {
            var r = rec(item), s = [r.employee_name, r.employee_code, r.department_name, typeLabel(typeOf(item)), r.manager_name].join(' ').toLowerCase();
            return (model.tab === 'all' || tabOf(item) === model.tab) && (!model.type || typeOf(item) === model.type) && (!model.search || s.indexOf(model.search) !== -1);
        });
    }
    function detail(item) {
        if (!item) return '<div class="pv-ref-empty"><span>' + P.icon('panel-right') + '</span><strong>Select a recommendation</strong><p>Review its decision, supporting evidence and downstream impact.</p></div>';
        var r = rec(item), o = item.outcome || {}, type = typeOf(item), d = decisionOf(item), e = executionOf(item);
        var props = [{label: 'Recommendation', val: typeLabel(type)}, {label: 'Source', val: P.label(r.source_type || 'appraisal')},
            {label: 'Appraisal result', val: r.appraisal_score_snapshot == null ? 'Not available' : String(r.appraisal_score_snapshot) + ' / ' + (r.appraisal_scale_max_snapshot || 10)},
            {label: 'Recommended by', val: r.manager_name || 'Not recorded'}, {label: 'Recommended on', val: r.created_at || r.updated_at || ''},
            {label: 'Decision', val: P.label(d)}, {label: 'Execution', val: P.label(e)}];
        var salary = type === 'increment' || type === 'promotion_increment', master = /^(confirm_probation|extend_probation|do_not_confirm|promotion|promotion_increment|role_change)$/.test(type);
        return '<div class="pv-ref-detail-head"><div class="pv-ref-avatar">' + escape(String(r.employee_name || 'E').split(/\s+/).slice(0, 2).map(function (w) {return w.slice(0, 1);}).join('')) + '</div><div><h3>' + escape(r.employee_name || 'Employee') + '</h3><small>' + escape(r.employee_code || '') + '</small></div></div>' +
            '<div class="pv-ref-subtabs"><span>Details</span><a href="#' + escape(link(item)) + '">Full review &amp; history ' + P.icon('arrow-up-right') + '</a></div>' +
            '<div class="pv-ref-fields">' + props.map(function (x) { return '<div><span>' + escape(x.label) + '</span><strong>' + escape(x.val || '—') + '</strong></div>'; }).join('') + '</div>' +
            '<section class="pv-ref-notes"><h4>Justification</h4><p>' + escape(r.comments || r.recommendation_comments || 'No justification provided.') + '</p></section>' +
            '<section class="pv-ref-notes"><h4>Proposed change</h4><p>' + escape(r.recommended_value || o.approved_value || 'Open the full review for proposed details.') + '</p></section>' +
            '<section class="pv-ref-notes"><h4>Downstream effects</h4><p>' + (master ? 'Employee Master · ' : '') + (salary ? 'Salary Structure / Payroll · ' : '') + (!master && !salary ? 'Performance action record · ' : '') + 'Only after an authorized execution succeeds.</p></section>' +
            '<div class="pv-ref-detail-footer"><a class="pv-btn" href="#' + escape('performance-team-' + Number(r.employee_id || 0)) + '">Employee profile</a>' +
            '<a class="pv-btn primary" href="#' + escape(link(item)) + '">' + (model.canManage && tabOf(item) === 'pending' ? 'Review Decision' : (model.canManage && tabOf(item) === 'approved' ? 'Review Execution' : 'View Details')) + ' ' + P.icon('arrow-right') + '</a></div>';
    }
    function table(rows) {
        if (!rows.length) return P.empty('No recommendations match these filters.');
        return '<div class="pv-table-wrap pv-ref-table-wrap"><table class="pv-table pv-ref-table"><thead><tr><th>Employee</th><th>Appraisal</th><th>Recommendation</th><th>Recommended by</th><th>Decision / Execution</th><th>Action</th></tr></thead><tbody>' + rows.map(function (item) {
            var r = rec(item), value = r.appraisal_score_snapshot;
            return '<tr class="' + (model.selected === keyOf(item) ? 'pv-ref-selected' : '') + '" data-ref-key="' + escape(keyOf(item)) + '">' +
                '<td><strong>' + escape(r.employee_name || 'Employee') + '</strong><small>' + escape(r.employee_code || '') + '</small></td>' +
                '<td>' + (value == null ? '<span class="pv-muted">—</span>' : '<strong>' + escape(Number(value).toFixed(1)) + '</strong>') + '</td>' +
                '<td><strong>' + escape(typeLabel(typeOf(item))) + '</strong><small>' + escape(r.recommended_value || '') + '</small></td>' +
                '<td>' + escape(r.manager_name || '—') + '<small>' + formatDate(r.created_at) + '</small></td>' +
                '<td>' + P.chip(decisionOf(item), P.tone(decisionOf(item))) + '<small>' + escape(P.label(executionOf(item))) + '</small></td>' +
                '<td><button class="pv-btn" type="button" data-ref-select="' + escape(keyOf(item)) + '">Details</button></td></tr>';
        }).join('') + '</tbody></table></div>';
    }
    function refreshData() {
        var countsData = counts(), list = matching(), totalPages = Math.max(1, Math.ceil(list.length / model.size));
        if (!list.some(function (r) { return keyOf(r) === model.selected; })) {
            model.selected = list.length ? keyOf(list[0]) : '';
        }
        model.page = Math.max(1, Math.min(model.page, totalPages));
        var visible = list.slice((model.page - 1) * model.size, model.page * model.size);
        var tabs = [['pending', 'Pending', countsData.pending], ['approved', 'Approved', countsData.approved], ['returned', 'Returned / Rejected', countsData.returned], ['completed', 'Completed', countsData.completed], ['all', 'All', model.items.length]];
        var holder = context.content.querySelector('[data-ref-body]');
        if (!holder) return;
        holder.innerHTML = '<div class="pv-ref-workarea"><section class="pv-card pv-ref-main"><div class="pv-ref-tabs">' + tabs.map(function (x) {
            return '<button class="' + (model.tab === x[0] ? 'active' : '') + '" data-ref-tab="' + x[0] + '">' + escape(x[1]) + ' <b>' + x[2] + '</b></button>';
        }).join('') + '</div><div class="pv-ref-filters"><label class="pv-field"><span>Search</span><input class="pv-input" data-ref-search placeholder="Employee, code or recommendation" value="' + escape(model.search) + '"></label>' +
            '<label class="pv-field"><span>Recommendation type</span><select class="pv-input" data-ref-type><option value="">All types</option>' +
            Object.keys(model.items.reduce(function (m, item) {m[typeOf(item)] = true;return m;}, {})).filter(Boolean).sort().map(function (t) {return '<option value="' + escape(t) + '"' + (model.type === t ? ' selected' : '') + '>' + escape(typeLabel(t)) + '</option>';}).join('') + '</select></label></div>' +
            table(visible) + '<div class="pv-ref-pagination"><span>Showing ' + (list.length ? ((model.page - 1) * model.size + 1) : 0) + '–' + Math.min(model.page * model.size, list.length) + ' of ' + list.length + '</span><div><button class="pv-btn" data-ref-page="prev" ' + (model.page === 1 ? 'disabled' : '') + '>Previous</button><span>Page ' + model.page + ' / ' + totalPages + '</span><button class="pv-btn" data-ref-page="next" ' + (model.page >= totalPages ? 'disabled' : '') + '>Next</button></div></div></section>' +
            '<aside class="pv-card pv-ref-detail" aria-label="Selected recommendation details" data-ref-detail>' + detail(model.items.find(function (r) {return keyOf(r) === model.selected;})) + '</aside></div>';
        P.lucide();
    }
    function initial(data) {
        model.items = build(data.recommendations || [], data.outcomes || data.rows || []);
        model.canManage = !!data.can_manage_outcomes;
        model.scope = data.scope || 'team';
        var counters = counts();
        if (!model.items.some(function (r) {return keyOf(r) === model.selected;})) {
            var first = model.items.find(function (r) {return tabOf(r) === model.tab;});
            model.selected = first ? keyOf(first) : (model.items[0] ? keyOf(model.items[0]) : '');
        }
        context.content.innerHTML = P.hero('Workbench', 'Review recommendations, decisions and execution statuses.', {icon: 'briefcase-business'}) +
            '<div class="pv-grid pv-ref-stats">' + [['briefcase-business', 'Total Recommendations', model.items.length, 'All governed actions'], ['clock-3', 'Pending Decision', counters.pending, 'Requires review'], ['badge-check', 'Approved', counters.approved, 'Awaiting execution'], ['undo-2', 'Returned / Rejected', counters.returned, 'Needs action'], ['flag', 'Completed', counters.completed, 'Execution recorded']].map(function (s, i) {
                return '<section class="pv-card pv-ref-stat pv-ref-stat-' + i + '"><span class="pv-ref-stat-icon">' + P.icon(s[0]) + '</span><div><small>' + escape(s[1]) + '</small><strong>' + s[2] + '</strong><span>' + escape(s[3]) + '</span></div></section>';
            }).join('') + '</div><div class="pv-outcome-note">' + P.icon('shield-check') + '<span>Recommendation, authorization and execution are separate. Approved actions never change Employee Master or Payroll until the explicit execution succeeds.</span></div><div data-ref-body></div>';
        refreshData();
    }
    function load() {return context.request('/outcomes').then(initial);}
    context.content.addEventListener('click', function (event) {
        var tab = event.target.closest('[data-ref-tab]'), chosen = event.target.closest('[data-ref-select]'), page = event.target.closest('[data-ref-page]');
        if (tab) {model.tab = tab.dataset.refTab;model.page = 1;var first = matching()[0];model.selected = first ? keyOf(first) : '';refreshData();}
        if (chosen) {model.selected = chosen.dataset.refSelect;refreshData();}
        if (page) {model.page += page.dataset.refPage === 'next' ? 1 : -1;refreshData();}
    });
    context.content.addEventListener('input', function (event) {
        if (event.target.matches('[data-ref-search]')) {
            var position = event.target.selectionStart;model.search = event.target.value.toLowerCase().trim();model.page = 1;refreshData();
            var input = context.content.querySelector('[data-ref-search]');if (input) {input.focus();input.setSelectionRange(position, position);}
        }
    });
    context.content.addEventListener('change', function (event) {
        if (event.target.matches('[data-ref-type]')) {model.type = event.target.value;model.page = 1;refreshData();}
    });
    context.boot(load);
})(window, document);
