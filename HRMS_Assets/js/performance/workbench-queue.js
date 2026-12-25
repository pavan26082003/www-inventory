(function (window, document) {
    'use strict';
    var P = window.HRMSPerformance;
    var root = document.querySelector('[data-performance-v1][data-initial-section="workbench"]');
    if (!P || !root || root.dataset.pageReady === '1') return;
    root.dataset.pageReady = '1';
    var context = P.create(root);
    var state = {items: [], filter: 'action', search: '', type: '', canManage: false};
    var typeLabels = {increment: 'Salary increment', promotion: 'Promotion', promotion_increment: 'Promotion + increment', bonus: 'Bonus / reward', role_change: 'Role change', training: 'Development plan', pip: 'Improvement plan', recognition: 'Recognition', confirm_probation: 'Confirm probation', extend_probation: 'Extend probation', do_not_confirm: 'Do not confirm', contract_renewal: 'Contract renewal', contract_non_renewal: 'Contract non-renewal', no_action: 'No change'};
    function esc(value) { return P.esc(value == null ? '' : value); }
    function type(item) { return String((item.recommendation || {}).recommendation_type || (item.outcome || {}).outcome_type || ''); }
    function typeLabel(item) { return typeLabels[type(item)] || P.label(type(item)); }
    function route(item) { return '#performance-workbench-' + item.kind + '-' + item.id; }
    function stage(item) {
        var outcome = item.outcome || {};
        if (!outcome.id && String((item.recommendation || {}).status || 'recommended') !== 'recommended') return 'returned';
        if (String(outcome.execution_status || '') === 'completed') return 'completed';
        if (/^(returned|rejected)$/.test(String(outcome.decision || ''))) return 'returned';
        if (/^(approved|modified)$/.test(String(outcome.decision || ''))) return 'execution';
        return 'decision';
    }
    function executionBlocker(item) {
        if (stage(item) !== 'execution') return null;
        var o = item.outcome || {}, kind = type(item);
        if (!/^(increment|promotion_increment|promotion|role_change|confirm_probation|pip|training|recognition|no_action)$/.test(kind)) {
            return {kind: 'unsupported', label: 'Manual follow-up needed', detail: 'No governed execution integration is available for this action.'};
        }
        if (kind !== 'increment' && kind !== 'promotion_increment') return null;
        if (!o.effective_date) return {kind: 'date', label: 'Effective date missing', detail: 'Authorized correction required before salary execution'};
        var preview = o.salary_execution_preview || {};
        if (preview.ready) return null;
        var status = String(preview.salary_status || '');
        if (status === 'missing') return {kind: 'salary', label: 'Salary setup required', detail: String(preview.message || 'Active salary structure missing')};
        return {kind: 'review', label: 'Execution blocked', detail: String(preview.message || 'Review execution prerequisites')};
    }
    function stageLabel(item) { return executionBlocker(item) ? (state.canManage ? 'Execution blocked' : 'Awaiting prerequisites') : (state.canManage ? {decision: 'Decision needed', execution: 'Ready for execution', completed: 'Completed', returned: 'Returned / rejected'} : {decision: 'Awaiting decision', execution: 'Awaiting execution', completed: 'Completed', returned: 'Returned / rejected'})[stage(item)]; }
    function initials(name) { return String(name || 'E').split(/\s+/).slice(0, 2).map(function (part) { return part.slice(0, 1); }).join('').toUpperCase(); }
    function build(recommendations, outcomes) {
        var latest = {};
        outcomes.forEach(function (outcome) { var id = Number(outcome.recommendation_id || 0); if (id && (!latest[id] || Number(outcome.id) > Number(latest[id].id))) latest[id] = outcome; });
        var items = recommendations.map(function (recommendation) { var outcome = latest[Number(recommendation.id)] || null; return {kind: outcome ? 'outcome' : 'recommendation', id: Number(outcome ? outcome.id : recommendation.id), recommendation: recommendation, outcome: outcome}; });
        outcomes.forEach(function (outcome) { if (!Number(outcome.recommendation_id || 0)) items.push({kind: 'outcome', id: Number(outcome.id), recommendation: outcome, outcome: outcome}); });
        return items.sort(function (a, b) { return Number(b.id) - Number(a.id); });
    }
    function totals() { return state.items.reduce(function (result, item) { result[stage(item)]++; return result; }, {decision: 0, execution: 0, returned: 0, completed: 0}); }
    function matching() {
        return state.items.filter(function (item) {
            var r = item.recommendation || {}, s = [r.employee_name, r.employee_code, r.manager_name, typeLabel(item)].join(' ').toLowerCase(), current = stage(item);
            return (state.filter === 'all' || (state.filter === 'action' && /^(decision|execution)$/.test(current)) || state.filter === current) && (!state.type || type(item) === state.type) && (!state.search || s.indexOf(state.search) >= 0);
        });
    }
    function queueItem(item) {
        var r = item.recommendation || {}, o = item.outcome || {}, current = stage(item), block = executionBlocker(item);
        var name = r.employee_name || o.employee_name || 'Employee';
        var next = current === 'decision' ? (state.canManage ? 'Record authorized decision' : 'Await authorized decision') :
            current === 'execution' ? (block ? block.label : (state.canManage ? 'Apply approved action' : 'Await execution')) :
            current === 'completed' ? 'Execution recorded' : 'No action pending';
        var action = current === 'decision' && state.canManage ? 'Review decision' : current === 'execution' && !block && state.canManage ? 'Execute' : block ? 'Review blocker' : 'Open';
        var value = r.recommended_value || o.approved_value || '—';
        return '<tr><td><a class="pv-work-row-person" href="' + esc(route(item)) + '"><span class="pv-work-avatar">' + esc(initials(name)) + '</span><span><strong>' + esc(name) + '</strong><small>' + esc(r.employee_code || o.employee_code || 'Employee record') + '</small></span></a></td>' +
            '<td><strong>' + esc(typeLabel(item)) + '</strong><small>' + esc(value) + '</small></td>' +
            '<td><span class="pv-work-stage pv-work-stage-' + esc(current) + (block ? ' is-blocked' : '') + '">' + esc(stageLabel(item)) + '</span></td>' +
            '<td><strong>' + esc(next) + '</strong>' + (block ? '<small>' + esc(block.detail) + '</small>' : '') + '</td>' +
            '<td class="pv-work-col-date">' + esc(String(r.created_at || r.updated_at || o.decided_at || '').slice(0, 10) || '—') + '</td>' +
            '<td class="pv-work-col-action"><a class="pv-btn" href="' + esc(route(item)) + '">' + esc(action) + ' ' + P.icon('arrow-right') + '</a></td></tr>';
    }
    function renderRows() {
        var body = context.content.querySelector('[data-work-rows]'), found = context.content.querySelector('[data-work-result]');
        if (!body) return;
        var rows = matching();
        if (found) found.textContent = rows.length + ' of ' + state.items.length + ' records';
        body.innerHTML = rows.length ? rows.map(queueItem).join('') : '<tr><td colspan="6"><div class="pv-work-empty">No matching recommendations in this view.</div></td></tr>';
        P.lucide();
    }
    function renderBody() {
        var host = context.content.querySelector('[data-work-body]');
        if (!host) return;
        host.innerHTML = '<section class="pv-card pv-work-register"><div class="pv-work-register-head"><div><h2>' + esc(state.filter === 'action' ? 'Recommendations requiring follow-up' : state.filter === 'all' ? 'All Recommendations' : P.label(state.filter)) + '</h2><p>Open a record for the complete decision and execution workflow.</p></div><span class="pv-muted" data-work-result></span></div>' +
            '<div class="pv-work-toolbar"><label class="pv-work-search"><span>Search</span><input class="pv-input" data-work-search placeholder="Employee, code, recommendation…" value="' + esc(state.search) + '"></label><label class="pv-work-type"><span>Action type</span><select class="pv-input" data-work-type><option value="">All actions</option>' + Object.keys(state.items.reduce(function (all, item) { all[type(item)] = true; return all; }, {})).filter(Boolean).sort().map(function (name) { return '<option value="' + esc(name) + '"' + (state.type === name ? ' selected' : '') + '>' + esc(typeLabels[name] || P.label(name)) + '</option>'; }).join('') + '</select></label></div>' +
            '<div class="pv-table-wrap pv-work-table-scroll"><table class="pv-table pv-work-table"><thead><tr><th>Employee</th><th>Recommendation</th><th>Stage</th><th>Next step</th><th>Created</th><th>Action</th></tr></thead><tbody data-work-rows></tbody></table></div></section>';
        renderRows();
    }
    function render(data) {
        state.items = build(data.recommendations || [], data.outcomes || data.rows || []);
        state.canManage = !!data.can_manage_outcomes;
        if (!state.canManage && state.filter === 'action') state.filter = 'all';
        var n = totals(), blocked = state.items.filter(function (item) { return !!executionBlocker(item); }).length;
        var ready = n.execution - blocked;
        var cards = state.canManage ? [
            ['Decisions awaiting review', n.decision, 'Authorized decision pending', 'clipboard-check'],
            ['Ready to execute', ready, 'Approved with prerequisites ready', 'check-check'],
            ['Execution blocked', blocked, 'Prerequisites need attention', 'shield-alert'],
            ['Completed', n.completed, 'Execution audit recorded', 'circle-check']
        ] : [
            ['Awaiting decision', n.decision, 'Manager proposals under review', 'clipboard-check'],
            ['Awaiting execution', n.execution, 'Approved actions not applied', 'clock'],
            ['Returned / rejected', n.returned, 'Decision closed without execution', 'undo-2'],
            ['Completed', n.completed, 'Execution recorded', 'circle-check']
        ];
        context.content.innerHTML = '<div class="pv-work-v3">' +
            P.hero('Workbench', state.canManage ? 'Manage recommendations, decisions, and approved execution from one place.' : 'Track recommendations and the outcomes you are permitted to view.', {icon: 'briefcase-business'}) +
            '<div class="pv-work-v3-cards">' + cards.map(function (card) { return '<div class="pv-card pv-work-v3-stat"><span class="pv-work-v3-stat-icon">' + P.icon(card[3]) + '</span><div><span>' + esc(card[0]) + '</span><strong>' + esc(card[1]) + '</strong><small>' + esc(card[2]) + '</small></div></div>'; }).join('') + '</div>' +
            '<nav class="pv-work-filters" aria-label="Workbench status">' +
            (state.canManage ? [['action', 'Needs follow-up', n.decision + n.execution], ['decision', 'Decisions', n.decision], ['execution', 'Execution', n.execution], ['completed', 'Completed', n.completed], ['returned', 'Returned', n.returned], ['all', 'All', state.items.length]] : [['all', 'All', state.items.length], ['decision', 'Awaiting decision', n.decision], ['execution', 'Awaiting execution', n.execution], ['completed', 'Completed', n.completed], ['returned', 'Returned', n.returned]]).map(function (entry) { return '<button type="button" data-work-filter="' + entry[0] + '" class="' + (state.filter === entry[0] ? 'active' : '') + '">' + esc(entry[1]) + ' <b>' + entry[2] + '</b></button>'; }).join('') +
            '</nav><div data-work-body></div><p class="pv-work-v3-note">' + P.icon('shield-check') + ' A recommendation is not a decision. Approval does not apply a salary or employee-record change; execution is a separate authorized step.</p></div>';
        renderBody();
    }
    context.content.addEventListener('click', function (event) {
        var filter = event.target.closest('[data-work-filter]');
        if (filter) { state.filter = filter.dataset.workFilter; context.content.querySelectorAll('[data-work-filter]').forEach(function (button) { button.classList.toggle('active', button === filter); }); renderBody(); }
    });
    context.content.addEventListener('input', function (event) {
        if (!event.target.matches('[data-work-search]')) return;
        state.search = event.target.value.toLowerCase().trim(); renderRows();
    });
    context.content.addEventListener('change', function (event) { if (event.target.matches('[data-work-type]')) { state.type = event.target.value; renderRows(); } });
    context.boot(function () { return context.request('/outcomes').then(render); });
})(window, document);
