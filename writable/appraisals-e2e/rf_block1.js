
(function () {
    'use strict';
    var page = document.querySelector('[data-rf-page]');
    if (!page || page.dataset.ready === '1') return;
    page.dataset.ready = '1';

    var endpoints = {};
    try { endpoints = JSON.parse(page.getAttribute('data-rf-endpoints') || '{}'); } catch (ignore) { endpoints = {}; }
    var permissions = {
        department: page.getAttribute('data-rf-can-department') === '1',
        management: page.getAttribute('data-rf-can-management') === '1',
        calibration: page.getAttribute('data-rf-can-calibration') === '1',
        results: page.getAttribute('data-rf-can-results') === '1',
        build: page.getAttribute('data-rf-can-build') === '1'
    };
    var state = {
        busy: false,
        datasets: { approval: {}, calibration: {}, results: {} },
        items: [],
        visibleItems: [],
        selectedKey: '',
        selected: null,
        mode: 'needs',
        filters: {
            q: '',
            cycle_id: (parseInt(page.getAttribute('data-rf-initial-cycle-id') || '0', 10) > 0 ? String(parseInt(page.getAttribute('data-rf-initial-cycle-id'), 10)) : ''),
            stage: (function () {
                var stage = String(page.getAttribute('data-rf-initial-stage') || '').toLowerCase();
                var allowed = ['department', 'calibration', 'management', 'publish', 'published', 'locked', 'attention'];
                return allowed.indexOf(stage) >= 0 ? stage : 'all';
            })(),
            status: 'all',
            sort: 'priority'
        },
        letterFilters: { q: '', type: 'all', status: 'all' },
        batchSummary: null,
        deepLink: {
            assignmentId: parseInt(page.getAttribute('data-rf-initial-assignment-id') || '0', 10) || 0,
            calibrationId: parseInt(page.getAttribute('data-rf-initial-calibration-id') || '0', 10) || 0,
            resultId: parseInt(page.getAttribute('data-rf-initial-result-id') || '0', 10) || 0,
            stage: String(page.getAttribute('data-rf-initial-stage') || '').toLowerCase(),
            consumed: false
        },
        modal: null,
        lastFocus: null,
        activeView: String(page.getAttribute('data-rf-initial-tab') || 'queue'),
        selectedResults: {}
    };
    var els = {
        kpis: page.querySelector('[data-rf-kpis]'),
        filter: page.querySelector('[data-rf-filter]'),
        cycle: page.querySelector('[data-rf-cycle]'),
        count: page.querySelector('[data-rf-count]'),
        queue: page.querySelector('[data-rf-queue]'),
        detail: page.querySelector('[data-rf-detail]'),
        detailScroll: page.querySelector('[data-rf-detail-scroll]'),
        preview: page.querySelector('[data-rf-preview]'),
        scope: page.querySelector('[data-rf-scope]'),
        modal: page.querySelector('[data-rf-modal]'),
        modalTitle: page.querySelector('[data-rf-modal-title]'),
        modalSubtitle: page.querySelector('[data-rf-modal-subtitle]'),
        modalBody: page.querySelector('[data-rf-modal-body]'),
        modalConfirm: page.querySelector('[data-rf-modal-confirm]'),
        toast: page.querySelector('[data-rf-toast]'),
        tabs: page.querySelectorAll('[data-rf-tab]'),
        views: page.querySelectorAll('[data-rf-view]'),
        workspace: page.querySelector('[data-rf-workspace]'),
        resultsTable: page.querySelector('[data-rf-results-table]'),
        lettersTable: page.querySelector('[data-rf-letters-table]'),
        selectedCount: page.querySelector('[data-rf-selected-count]'),
        resultCount: page.querySelector('[data-rf-result-count]'),
        batchSummary: page.querySelector('[data-rf-batch-summary]'),
        letterFilter: page.querySelector('[data-rf-letter-filter]'),
        letterCount: page.querySelector('[data-rf-letter-count]')
    };

    function icons() { if (window.lucide && window.lucide.createIcons) window.lucide.createIcons(); }
    function esc(value) { return String(value == null ? '' : value).replace(/[&<>"']/g, function (char) { return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'})[char]; }); }
    function label(value) { return String(value == null ? '' : value).replace(/[_-]+/g, ' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); }); }
    function valueFirst() { for (var i = 0; i < arguments.length; i++) if (arguments[i] !== null && arguments[i] !== undefined && arguments[i] !== '') return arguments[i]; return null; }
    function numberOrNull(value) { if (value === null || value === undefined || value === '') return null; var n = parseFloat(value); return isNaN(n) ? null : n; }
    function formatNumber(value) { var n = numberOrNull(value); return n === null ? 'â€”' : String(Math.round(n * 100) / 100); }
    function formatPercent(value) { var n = numberOrNull(value); return n === null ? 'â€”' : (Math.round(n * 10) / 10) + '%'; }
    function safeUrl(value) { value = String(value || '').trim(); return /^(https?:\/\/|\/)/i.test(value) ? value : ''; }
    function dateValue(value) { if (!value) return null; var date = new Date(value); return isNaN(date.getTime()) ? null : date; }
    function ratingDisplay(value, maximum) { var n = numberOrNull(value); var max = numberOrNull(maximum); if (n === null) return 'â€”'; return max !== null ? formatNumber(n) + '/' + formatNumber(max) : formatNumber(n); }
    function effectiveRatingScale(detail) {
        detail = detail || {};
        return valueFirst(
            detail.calibration && detail.calibration.rating_scale,
            detail.approval && detail.approval.rating_scale,
            detail.result && detail.result.rating_scale,
            detail.calibrationSettings && detail.calibrationSettings.rating_scale,
            {}
        ) || {};
    }
    function ratingScaleUsable(scale) {
        scale = scale || {};
        if (scale.valid === false) return false;
        var min = parseInt(scale.min, 10);
        var max = parseInt(scale.max, 10);
        return isFinite(min) && isFinite(max) && max > min && max <= 10;
    }
    function ratingScaleBlockHtml(scale, actionLabel) {
        var message = String((scale && scale.error) || ('A usable frozen rating scale is required before ' + (actionLabel || 'this action') + '.'));
        return '<div class="rf-note"><h4>Rating scale unavailable</h4><p>' + esc(message) + ' Scoring and calibration actions are blocked until the cycle scale is repaired.</p></div>';
    }
    function ratingLabel(value, detail) {
        var n = numberOrNull(value);
        if (n === null) return 'â€”';
        var scale = effectiveRatingScale(detail);
        if (!ratingScaleUsable(scale)) return formatNumber(n) + ' (scale unavailable)';
        var anchors = scale.anchors || [];
        var anchor = anchors.find(function (row) { return numberOrNull(row.value) === n; });
        return formatNumber(n) + (anchor && anchor.label ? ' â€” ' + anchor.label : '');
    }
    function ratingOptions(detail, selected) {
        var scale = effectiveRatingScale(detail), anchors = scale.anchors || [], html='';
        if (!ratingScaleUsable(scale)) {
            return '<option value="" disabled selected>Scale unavailable</option>';
        }
        var min = parseInt(scale.min, 10), max = parseInt(scale.max, 10);
        for (var value=min; value<=max; value++) {
            var anchor=anchors.find(function(row){return parseInt(row.value,10)===value;})||{};
            var text=value + (anchor.label ? ' â€” ' + anchor.label : '');
            html += '<option value="' + value + '"' + (String(value)===String(selected)?' selected':'') + '>' + esc(text) + '</option>';
        }
        return html;
    }
    function percentDisplay(value) { var n = numberOrNull(value); return n === null ? 'â€”' : formatPercent(n); }
    function initials(name) { var parts = String(name || 'E').trim().split(/\s+/).filter(Boolean).slice(0, 2); return parts.map(function (x) { return x.charAt(0).toUpperCase(); }).join('') || 'E'; }
    function toast(message, error) { if (window.HrmsToast) { window.HrmsToast(message, error ? 'error' : 'success'); return; } els.toast.textContent = message || (error ? 'Action failed.' : 'Action completed.'); els.toast.classList.toggle('is-error', !!error); els.toast.classList.add('is-visible'); window.clearTimeout(toast.timer); toast.timer = window.setTimeout(function () { els.toast.classList.remove('is-visible'); }, 3200); }
    function setBusy(value) { state.busy = !!value; page.classList.toggle('rf-busy', state.busy); }
    function fetchJson(url, options) {
        if (!url) return Promise.reject(new Error('Required endpoint is not configured.'));
        options = options || {};
        options.credentials = 'same-origin';
        options.headers = Object.assign({'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}, options.headers || {});
        return fetch(url, options).then(function (response) { return response.json().catch(function () { return {}; }).then(function (json) { if (!response.ok || !json || json.success === false) throw new Error((json && json.message) || ('Request failed (' + response.status + ')')); return json; }); });
    }
    function queryUrl(base, params) { var url = new URL(base, window.location.origin); Object.keys(params || {}).forEach(function (key) { var value = params[key]; if (value !== '' && value !== null && value !== undefined && value !== 'all' && value !== 0) url.searchParams.set(key, value); }); return url.toString(); }
    function toneForStatus(status) { status = String(status || '').toLowerCase(); if (['blue','green','orange','red','purple','slate'].indexOf(status) >= 0) return status; if (status.indexOf('reject') >= 0 || status.indexOf('fail') >= 0) return 'red'; if (status.indexOf('send') >= 0 || status.indexOf('pending') >= 0 || status.indexOf('block') >= 0 || status.indexOf('attention') >= 0) return 'orange'; if (status.indexOf('publish') >= 0 || status.indexOf('approve') >= 0 || status.indexOf('complete') >= 0 || status.indexOf('final') >= 0 || status.indexOf('acknowledge') >= 0) return 'green'; if (status.indexOf('management') >= 0 || status.indexOf('calibration') >= 0) return 'purple'; return 'blue'; }
    function chip(text, status) { return '<span class="rf-chip ' + toneForStatus(status || text) + '">' + esc(text || 'Pending') + '</span>'; }
    function stat(name, value) { return '<div class="rf-stat"><span>' + esc(name) + '</span><strong>' + esc(value == null || value === '' ? 'â€”' : value) + '</strong></div>'; }
    function score(name, value) { return '<div class="rf-score"><span>' + esc(name) + '</span><strong>' + esc(value == null || value === '' ? 'â€”' : value) + '</strong></div>'; }

    function itemKey(row, source) {
        var assignmentId = parseInt(row.assignment_id || 0, 10);
        if (assignmentId > 0) return 'assignment:' + assignmentId;
        var userId = parseInt(row.employee_user_id || row.user_id || 0, 10);
        var cycleId = parseInt(row.cycle_id || 0, 10);
        if (userId > 0 && cycleId > 0) return 'user:' + userId + ':cycle:' + cycleId;
        return source + ':' + String(row.id || Math.random());
    }
    function mergeDatasets() {
        var map = {};
        function absorb(rows, source) {
            (rows || []).forEach(function (row) {
                var key = itemKey(row, source);
                if (!map[key]) map[key] = { key: key, approval: null, calibration: null, result: null };
                map[key][source] = row;
            });
        }
        absorb(state.datasets.approval.rows, 'approval');
        absorb(state.datasets.calibration.rows, 'calibration');
        absorb(state.datasets.results.rows, 'result');
        state.items = Object.keys(map).map(function (key) {
            var item = map[key];
            var base = item.approval || item.calibration || item.result || {};
            item.assignmentId = parseInt(valueFirst(item.approval && item.approval.assignment_id, item.calibration && item.calibration.assignment_id, item.result && item.result.assignment_id, 0), 10) || 0;
            item.calibrationId = parseInt(item.calibration && item.calibration.id || 0, 10) || 0;
            item.resultId = parseInt(item.result && item.result.id || 0, 10) || 0;
            item.employeeName = valueFirst(base.employee_name, item.approval && item.approval.employee_name, item.calibration && item.calibration.employee_name, item.result && item.result.employee_name, 'Employee');
            item.employeeCode = valueFirst(base.employee_code, item.approval && item.approval.employee_code, item.calibration && item.calibration.employee_code, item.result && item.result.employee_code, '');
            item.departmentName = valueFirst(base.department_name, item.approval && item.approval.department_name, item.calibration && item.calibration.department_name, item.result && item.result.department_name, 'No department');
            item.designationName = valueFirst(base.designation_name, item.approval && item.approval.designation_name, item.calibration && item.calibration.designation_name, item.result && item.result.designation_name, 'Employee');
            item.cycleName = valueFirst(base.cycle_name, item.approval && item.approval.cycle_name, item.calibration && item.calibration.cycle_name, item.result && item.result.cycle_name, 'Cycle');
            item.cycleId = parseInt(valueFirst(base.cycle_id, item.approval && item.approval.cycle_id, item.calibration && item.calibration.cycle_id, item.result && item.result.cycle_id, 0), 10) || 0;
            item.stage = deriveStage(item);
            item.status = deriveStatus(item);
            item.stageLabel = stageLabel(item.stage);
            var mergedFinalScore = valueFirst(item.result && valueFirst(item.result.final_score_pct,item.result.final_score), item.approval && item.approval.final_score, item.calibration && item.calibration.weighted_score, null);
            item.score = mergedFinalScore === null ? 'â€”' : percentDisplay(mergedFinalScore);
            item.grade = valueFirst(item.result && item.result.final_grade, item.approval && (item.approval.result_final_grade || item.approval.final_grade), item.calibration && item.calibration.final_grade, 'â€”');
            item.recommendation = valueFirst(item.approval && item.approval.recommendation_summary && item.approval.recommendation_summary.primary_label, item.result && item.result.recommendation_summary && item.result.recommendation_summary.primary_label, 'Not set');
            item.dueRaw = valueFirst(base.due_at, base.due_date, base.review_due_date, base.approval_due_date, base.calibration_due_date, base.publish_due_date, item.approval && valueFirst(item.approval.due_at,item.approval.due_date,item.approval.approval_due_date), item.calibration && valueFirst(item.calibration.due_at,item.calibration.due_date,item.calibration.calibration_due_date), item.result && valueFirst(item.result.due_at,item.result.due_date,item.result.publish_due_date), '');
            item.dueDate = dateValue(item.dueRaw);
            item.dueLabel = valueFirst(base.due_date_label, base.due_at_label, base.review_due_date_label, item.approval && valueFirst(item.approval.due_date_label,item.approval.approval_due_date_label), item.calibration && valueFirst(item.calibration.due_date_label,item.calibration.calibration_due_date_label), item.result && valueFirst(item.result.due_date_label,item.result.publish_due_date_label), item.dueDate ? item.dueDate.toLocaleDateString([], {month:'short',day:'numeric',year:'numeric'}) : 'Not scheduled');
            var today = new Date(); today.setHours(0,0,0,0);
            var dueDay = item.dueDate ? new Date(item.dueDate.getTime()) : null; if (dueDay) dueDay.setHours(0,0,0,0);
            item.daysToDue = dueDay ? Math.round((dueDay.getTime() - today.getTime()) / 86400000) : null;
            item.dueTone = item.daysToDue !== null && item.daysToDue < 0 ? 'overdue' : (item.daysToDue !== null && item.daysToDue <= 3 ? 'soon' : 'normal');
            return item;
        });
        var order = {department:1,calibration:2,management:3,publish:4,attention:5,published:6,locked:7,completed:8};
        state.items.sort(function (a, b) { var diff = (order[a.stage] || 99) - (order[b.stage] || 99); return diff || String(a.employeeName).localeCompare(String(b.employeeName)); });
    }
    function deriveStage(item) {
        var approval = item.approval || {};
        var calibration = item.calibration || {};
        var result = item.result || {};
        var nextStatus = String(approval.next_status || '').toLowerCase();
        var nextStep = String(approval.next_step_key || '').toLowerCase();
        var resultStatus = String(result.status || approval.final_result_status || '').toLowerCase();
        var calibrationStatus = String(calibration.status || approval.calibration_status || '').toLowerCase();
        var assignmentStatus = String(approval.assignment_status || calibration.assignment_status || '').toLowerCase();
        var managementStatus = String(approval.management_approval_status || '').toLowerCase();
        var departmentStatus = String(approval.department_approval_status || '').toLowerCase();
        // A Management return is an intentional handoff back to HR Calibration,
        // not a generic error/attention state.
        if (managementStatus === 'sent_back' && assignmentStatus === 'hr_calibration') return 'calibration';
        if (nextStatus === 'rejected' || (nextStatus === 'sent_back' && assignmentStatus !== 'hr_calibration') || departmentStatus === 'rejected' || managementStatus === 'rejected') return 'attention';
        if (resultStatus === 'locked') return 'locked';
        if (resultStatus === 'published') return 'published';
        // Management is current only while the step is still open.
        if (result.management_approval_pending && managementStatus !== 'approved' && managementStatus !== 'skipped') return 'management';
        if (nextStep === 'department_head' || (departmentStatus === 'pending' && assignmentStatus === 'manager_submitted')) return 'department';
        if ((calibration.id || nextStep === 'hr_calibration') && calibrationStatus !== 'finalized' && !result.id) return 'calibration';
        if ((nextStep === 'management' || (calibrationStatus === 'finalized' && !!result.id)) && (managementStatus === 'pending' || managementStatus === 'not_ready' || managementStatus === '')) return 'management';
        if (nextStep === 'publish' || (result.id && (resultStatus === 'finalized' || resultStatus === 'draft' || result.can_publish || managementStatus === 'approved' || managementStatus === 'skipped'))) return 'publish';
        if (calibrationStatus === 'finalized' && managementStatus === 'pending') return 'management';
        return 'completed';
    }
    function deriveStatus(item) { var row = item.approval || item.calibration || item.result || {}; return valueFirst(row.next_status, row.status, item.result && item.result.status, 'pending'); }
    function stageLabel(stage) { return ({department:'Department Approval',calibration:'HR Calibration',management:'Management Approval',publish:'Ready to Publish',published:'Published',locked:'Locked',attention:'Needs Attention',completed:'Completed'})[stage] || 'Workflow'; }
    function canActOnStage(stage) {
        if (stage === 'department') return permissions.department;
        if (stage === 'calibration') return permissions.calibration;
        if (stage === 'management') return permissions.management;
        if (stage === 'publish') return permissions.results;
        if (stage === 'attention') return permissions.department || permissions.management || permissions.calibration || permissions.results;
        return false;
    }
    function itemMode(item) {
        if (item.stage === 'publish') return permissions.results ? 'publish' : 'waiting';
        if (['published','locked','completed'].indexOf(item.stage) >= 0) return 'completed';
        if (canActOnStage(item.stage)) return 'needs';
        return 'waiting';
    }

    function buildCycleOptions() {
        var options = {};
        (state.datasets.approval.cycles || []).forEach(function (cycle) { options[String(cycle.id)] = cycle.label || cycle.cycle_name || ('Cycle #' + cycle.id); });
        state.items.forEach(function (item) { if (item.cycleId) options[String(item.cycleId)] = item.cycleName; });
        var selected = state.filters.cycle_id || '';
        els.cycle.innerHTML = '<option value="">All cycles</option>' + Object.keys(options).sort(function (a, b) { return String(options[a]).localeCompare(String(options[b])); }).map(function (id) { return '<option value="' + esc(id) + '">' + esc(options[id]) + '</option>'; }).join('');
        els.cycle.value = String(selected);
    }
    function applyFilters() {
        var query = String(state.filters.q || '').toLowerCase();
        state.visibleItems = state.items.filter(function (item) {
            if (state.mode && state.mode !== 'all' && itemMode(item) !== state.mode) return false;
            if (state.filters.cycle_id && String(item.cycleId) !== String(state.filters.cycle_id)) return false;
            if (state.filters.stage !== 'all' && item.stage !== state.filters.stage) return false;
            if (state.filters.status !== 'all') {
                var hay = [item.status, item.approval && item.approval.next_status, item.calibration && item.calibration.status, item.result && item.result.status].join(' ').toLowerCase();
                if (hay.indexOf(state.filters.status) < 0) return false;
            }
            if (query) {
                var text = [item.employeeName,item.employeeCode,item.departmentName,item.designationName,item.cycleName,item.stageLabel,item.recommendation].join(' ').toLowerCase();
                if (text.indexOf(query) < 0) return false;
            }
            return true;
        });
        var stageOrder = {department:1,calibration:2,management:3,publish:4,attention:5,published:6,locked:7,completed:8};
        state.visibleItems.sort(function (a, b) {
            if (state.filters.sort === 'employee') return String(a.employeeName).localeCompare(String(b.employeeName));
            if (state.filters.sort === 'department') return String(a.departmentName).localeCompare(String(b.departmentName)) || String(a.employeeName).localeCompare(String(b.employeeName));
            if (state.filters.sort === 'due') {
                var ad = a.dueDate ? a.dueDate.getTime() : Number.MAX_SAFE_INTEGER;
                var bd = b.dueDate ? b.dueDate.getTime() : Number.MAX_SAFE_INTEGER;
                return ad - bd || (stageOrder[a.stage] || 99) - (stageOrder[b.stage] || 99) || String(a.employeeName).localeCompare(String(b.employeeName));
            }
            return (stageOrder[a.stage] || 99) - (stageOrder[b.stage] || 99) || ((a.dueDate ? a.dueDate.getTime() : Number.MAX_SAFE_INTEGER) - (b.dueDate ? b.dueDate.getTime() : Number.MAX_SAFE_INTEGER)) || String(a.employeeName).localeCompare(String(b.employeeName));
        });
        els.count.textContent = String(state.visibleItems.length);
        renderKpis();
        renderQueue();
        renderFinalResults();
        renderLetterCenter();
        if (state.selectedKey && !state.visibleItems.some(function (item) { return item.key === state.selectedKey; })) {
            state.selectedKey = '';
            state.selected = null;
            renderEmptyDetail();
        }
    }
    function renderKpis() {
        var counts = {needs:0,waiting:0,publish:0,completed:0};
        state.items.forEach(function (item) { var mode = itemMode(item); if (counts.hasOwnProperty(mode)) counts[mode]++; });
        var cards = [
            ['needs','Needs My Action',counts.needs,'Approvals or calibration you can act on','circle-alert','rf-tone-orange'],
            ['waiting','Waiting',counts.waiting,'Workflow owned by another role','clock-3','rf-tone-blue'],
            ['publish','Ready to Publish',counts.publish,'Final result awaiting publication','send','rf-tone-purple'],
            ['completed','Completed',counts.completed,'Published, locked, or closed records','badge-check','rf-tone-green']
        ];
        els.kpis.innerHTML = cards.map(function (card) { return '<button type="button" class="rf-kpi' + (state.mode === card[0] ? ' is-active' : '') + '" data-rf-mode="' + esc(card[0]) + '"><div><span>' + esc(card[1]) + '</span><strong>' + esc(card[2]) + '</strong></div><span class="rf-kpi-icon ' + card[5] + '"><i data-lucide="' + card[4] + '"></i></span><small>' + esc(card[3]) + '</small></button>'; }).join('');
        icons();
    }
    function renderQueueCard(item) {
        var active = item.key === state.selectedKey ? ' is-active' : '';
        var attention = item.stage === 'attention' ? ' is-attention' : '';
        var dueClass = item.dueTone === 'overdue' ? ' is-overdue' : (item.dueTone === 'soon' ? ' is-soon' : '');
        var duePrefix = item.daysToDue === null ? '' : (item.daysToDue < 0 ? Math.abs(item.daysToDue) + 'd overdue Â· ' : (item.daysToDue === 0 ? 'Due today Â· ' : item.daysToDue + 'd left Â· '));
        return '<button type="button" class="rf-queue-card' + active + attention + '" data-rf-key="' + esc(item.key) + '">' +
            '<div class="rf-card-top"><div class="rf-person"><span class="rf-person-icon"><i data-lucide="user-round-check"></i></span><div><strong>' + esc(item.employeeName) + '</strong><span>' + esc(item.employeeCode) + ' Â· ' + esc(item.departmentName) + '<br>' + esc(item.cycleName) + '</span><span class="rf-card-due' + dueClass + '"><i data-lucide="clock-3"></i>' + esc(duePrefix + item.dueLabel) + '</span></div></div>' + chip(item.stageLabel, item.stage) + '</div>' +
            '<div class="rf-mini-grid"><div class="rf-mini"><span>Score / grade</span><strong>' + esc(item.score) + ' Â· ' + esc(item.grade) + '</strong></div><div class="rf-mini"><span>Recommendation</span><strong>' + esc(item.recommendation) + '</strong></div><div class="rf-mini"><span>Next action</span><strong>' + esc(nextActionLabel(item)) + '</strong></div></div></button>';
    }
    function nextActionLabel(item) { return ({department:'Approve / return / reject',calibration:'Calibrate and finalize',management:'Approve / return to HR',publish:'Publish employee result',published:'Documents / acknowledgement',locked:'Closed governance',attention:'Resolve workflow issue',completed:'Review record'})[item.stage] || 'Review'; }
    function renderQueue() {
        if (!state.visibleItems.length) { els.queue.innerHTML = '<div class="rf-state"><strong>No workflow records found</strong><p>Change the filters or wait for manager-submitted appraisals to enter the approval workflow.</p></div>'; return; }
        var order = ['department','calibration','management','publish','attention','published','locked','completed'];
        var grouped = {};
        order.forEach(function (key) { grouped[key] = []; });
        state.visibleItems.forEach(function (item) { (grouped[item.stage] || grouped.completed).push(item); });
        els.queue.innerHTML = order.filter(function (key) { return grouped[key].length; }).map(function (key) { return '<section class="rf-group"><div class="rf-group-head"><strong>' + esc(stageLabel(key)) + '</strong><span>' + grouped[key].length + ' item(s)</span></div>' + grouped[key].map(renderQueueCard).join('') + '</section>'; }).join('');
        icons();
    }

    function syncFilterForm() {
        if (!els.filter) return;
        var cycleField = els.filter.querySelector('[name="cycle_id"]');
        var stageField = els.filter.querySelector('[name="stage"]');
        var statusField = els.filter.querySelector('[name="status"]');
        var sortField = els.filter.querySelector('[name="sort"]');
        var qField = els.filter.querySelector('[name="q"]');
        if (cycleField) cycleField.value = state.filters.cycle_id || '';
        if (stageField) stageField.value = state.filters.stage || 'all';
        if (statusField) statusField.value = state.filters.status || 'all';
        if (sortField) sortField.value = state.filters.sort || 'priority';
        if (qField) qField.value = state.filters.q || '';
    }

    function loadAll(keepSelection) {
        if (state.busy) return Promise.resolve();
        setBusy(true);
        els.queue.innerHTML = '<div class="rf-state"><strong>Loading workflow queue</strong><p>Combining approval, calibration, and final-result records.</p></div>';
        var common = { cycle_id: state.filters.cycle_id, q: state.filters.q };
        return Promise.all([
            fetchJson(queryUrl(endpoints.approvalData, common)).catch(function (e) { return {success:false,error:e}; }),
            fetchJson(queryUrl(endpoints.calibrationData, common)).catch(function (e) { return {success:false,error:e}; }),
            fetchJson(queryUrl(endpoints.resultsData, common)).catch(function (e) { return {success:false,error:e}; })
        ]).then(function (responses) {
            state.datasets.approval = responses[0].success === false ? {} : (responses[0].data || {});
            state.datasets.calibration = responses[1].success === false ? {} : (responses[1].data || {});
            state.datasets.results = responses[2].success === false ? {} : (responses[2].data || {});
            var errors = responses.filter(function (r) { return r.success === false && r.error; });
            if (errors.length === 3) throw errors[0].error;
            mergeDatasets();
            buildCycleOptions();
            applyFilters();
            renderFinalResults();
            renderLetterCenter();
            els.scope.textContent = state.datasets.approval.scope || state.datasets.results.scope || 'Permission-scoped queue';
            if (!state.deepLink.consumed && (state.deepLink.assignmentId || state.deepLink.calibrationId || state.deepLink.resultId || state.deepLink.stage)) {
                state.deepLink.consumed = true;
                syncFilterForm();
                var target = state.items.find(function (item) {
                    return (state.deepLink.assignmentId && item.assignmentId === state.deepLink.assignmentId)
                        || (state.deepLink.calibrationId && item.calibrationId === state.deepLink.calibrationId)
                        || (state.deepLink.resultId && item.resultId === state.deepLink.resultId);
                });
                if (!target && state.deepLink.stage) {
                    target = state.items.find(function (item) { return item.stage === state.deepLink.stage; }) || null;
                }
                if (target) {
                    var preferResults = state.activeView === 'results'
                        || state.deepLink.stage === 'publish'
                        || state.deepLink.stage === 'published'
                        || (!!state.deepLink.resultId && !state.deepLink.assignmentId && !state.deepLink.calibrationId);
                    if (preferResults && (target.resultId || ['publish','published','locked'].indexOf(target.stage) >= 0)) {
                        state.selectedResults = {};
                        state.selectedResults[target.key] = true;
                        setView('results');
                        // Also open queue detail so the exact record is visible if user switches back.
                        return selectItem(target.key, false).then(function () { setView('results'); });
                    }
                    setView('queue');
                    return selectItem(target.key, false);
                }
                if (state.deepLink.stage === 'publish' || state.deepLink.stage === 'published') {
                    setView('results');
                }
            }
            if (keepSelection && state.selectedKey && state.items.some(function (item) { return item.key === state.selectedKey; })) return selectItem(state.selectedKey, true);
            if (state.visibleItems.length) return selectItem(state.visibleItems[0].key, true);
            renderEmptyDetail();
            return null;
        }).catch(function (error) {
            els.queue.innerHTML = '<div class="rf-state"><strong>Unable to load appraisal workflow</strong><p>' + esc(error.message || 'The appraisal APIs did not return a usable response.') + '</p></div>';
            toast(error.message || 'Unable to load appraisal workflow.', true);
        }).finally(function () { setBusy(false); icons(); });
    }
    function selectItem(key, preserveScroll) {
        var item = state.items.filter(function (row) { return row.key === key; })[0];
        if (!item) return Promise.resolve();
        state.selectedKey = key;
        renderQueue();
        if (els.workspace) els.workspace.classList.add('is-detail-mode');
        els.preview.textContent = item.stageLabel;
        els.detail.innerHTML = '<div class="rf-state"><strong>Loading employee workspace</strong><p>Fetching the latest approval, calibration, and result details.</p></div>';
        var scrollTop = preserveScroll && els.detailScroll ? els.detailScroll.scrollTop : 0;
        var calls = [];
        calls.push(item.assignmentId ? fetchJson(queryUrl(endpoints.approvalData, {assignment_id:item.assignmentId})).catch(function () { return null; }) : Promise.resolve(null));
        calls.push(item.calibrationId ? fetchJson(queryUrl(endpoints.calibrationData, {calibration_id:item.calibrationId})).catch(function () { return null; }) : Promise.resolve(null));
        calls.push(item.resultId ? fetchJson(queryUrl(endpoints.resultsData, {result_id:item.resultId})).catch(function () { return null; }) : Promise.resolve(null));
        calls.push(item.calibrationId && endpoints.calibrationAdjustmentHistory ? fetchJson(queryUrl(endpoints.calibrationAdjustmentHistory, {calibration_id:item.calibrationId})).catch(function () { return null; }) : Promise.resolve(null));
        return Promise.all(calls).then(function (responses) {
            state.selected = {
                item: item,
                approval: responses[0] && responses[0].data ? responses[0].data.selected_assignment : null,
                calibration: responses[1] && responses[1].data ? responses[1].data.selected_calibration : null,
                calibrationSettings: responses[1] && responses[1].data ? responses[1].data.settings : {},
                result: responses[2] && responses[2].data ? responses[2].data.selected_result : null,
                canPublish: !!(responses[2] && responses[2].data && responses[2].data.can_publish),
                notifications: responses[2] && responses[2].data ? responses[2].data.notifications : null
            };
            var historyPayload = responses[3] && responses[3].data ? responses[3].data : null;
            if (state.selected.calibration && historyPayload) {
                state.selected.calibration.adjustment_history = historyPayload.rows || historyPayload.adjustments || historyPayload.history || [];
            }
            renderDetail();
            if (preserveScroll && els.detailScroll) els.detailScroll.scrollTop = scrollTop;
        }).catch(function (error) { els.detail.innerHTML = '<div class="rf-state"><strong>Unable to load employee details</strong><p>' + esc(error.message || 'Select another employee or reload the page.') + '</p></div>'; });
    }
    function renderEmptyDetail() { els.preview.textContent = 'Nothing selected'; els.detail.innerHTML = '<div class="rf-state"><strong>No appraisal selected</strong><p>Select an employee from the unified queue to review the current stage and complete the next action.</p></div>'; }

    function renderStages(detail) {
        var item = detail.item;
        var approval = detail.approval || {};
        var calibration = detail.calibration || {};
        var result = detail.result || {};
        var supplied = detail.workflowStages || approval.workflow_stages || calibration.workflow_stages || result.workflow_stages || [];
        var defaults = [
            {key:'self',label:'Self review'},
            {key:'manager',label:'Manager review'},
            {key:'department',label:'Department'},
            {key:'calibration',label:'Calibration'},
            {key:'management',label:'Management'},
            {key:'publish',label:'Published'},
            {key:'locked',label:'Locked'}
        ];
        var normalizedStage = item.stage === 'published' ? 'publish' : item.stage;
        var order = defaults.map(function (stage) { return stage.key; });
        var currentIndex = order.indexOf(normalizedStage);
        function normalizeStatus(value) {
            value = String(value || '').toLowerCase();
            if (['complete','completed','submitted','approved','finalized','published','locked'].indexOf(value) >= 0) return 'done';
            if (['current','active','in_progress','pending_action'].indexOf(value) >= 0) return 'current';
            if (['sent_back','returned'].indexOf(value) >= 0) return 'sent-back';
            if (['rejected','failed','blocked'].indexOf(value) >= 0) return 'failed';
            if (value === 'skipped' || value === 'not_required') return 'skipped';
            return '';
        }
        var suppliedMap = {};
        (supplied || []).forEach(function (stage) {
            suppliedMap[String(stage.key || stage.stage_key || stage.code || '').toLowerCase()] = stage;
        });
        return '<div class="rf-stage-rail">' + defaults.map(function (stage, index) {
            var source = suppliedMap[stage.key] || {};
            var cls = normalizeStatus(source.status || source.condition || source.state);
            if (!cls) {
                if (item.stage === 'attention' && index >= 2 && index <= 4) cls = 'problem';
                else if (currentIndex >= 0 && index < currentIndex) cls = 'done';
                else if (index === currentIndex) cls = 'current';
                if (stage.key === 'self' && (approval.self_submitted_at || String(approval.self_review_status || '').toLowerCase() === 'submitted')) cls = 'done';
                if (stage.key === 'manager' && (approval.manager_submitted_at || String(approval.manager_review_status || '').toLowerCase() === 'submitted')) cls = 'done';
                if (stage.key === 'publish' && String(result.status || '').toLowerCase() === 'published') cls = 'done';
                if (stage.key === 'locked' && String(result.status || '').toLowerCase() === 'locked') cls = 'done';
            }
            var text = source.status_label || source.condition_label || ({done:'Complete',current:'Current',problem:'Attention','sent-back':'Sent back',failed:'Failed',skipped:'Skipped'})[cls] || 'Upcoming';
            return '<div class="rf-stage ' + esc(cls) + '"><span>' + esc(source.label || source.stage_label || stage.label) + '</span><strong>' + esc(text) + '</strong></div>';
        }).join('') + '</div>';
    }
    function evidenceFiles(files) {
        if (!files || !files.length) return '';
        return '<div class="rf-file-list">' + files.map(function (file) { var url = safeUrl(file.file_url || file.download_url || file.file_path || ''); var name = file.original_name || file.stored_name || 'Evidence file'; return url ? '<a class="rf-file" href="' + esc(url) + '" target="_blank" rel="noopener noreferrer"><i data-lucide="paperclip"></i>' + esc(name) + '</a>' : '<span class="rf-chip slate"><i data-lucide="paperclip"></i>' + esc(name) + '</span>'; }).join('') + '</div>';
    }
    function answerText(answer) {
        if (answer.answer_text) return answer.answer_text;
        try { var parsed = typeof answer.answer_json === 'string' ? JSON.parse(answer.answer_json) : answer.answer_json; if (parsed && parsed.selected_option) return parsed.selected_option; if (parsed && parsed.value) return parsed.value; } catch (ignore) {}
        return 'No written answer';
    }
    function answerList(title, answers) {
        answers = answers || [];
        return '<div><h3>' + esc(title) + '</h3><div class="rf-list">' + (answers.length ? answers.map(function (answer) { return '<article class="rf-answer"><strong>' + esc(answer.question_text || 'Question') + '</strong><p>' + esc((answer.rating_value != null && answer.rating_value !== '' ? 'Rating ' + answer.rating_value + ' Â· ' : '') + answerText(answer)) + '</p>' + evidenceFiles(answer.evidence_files || []) + '</article>'; }).join('') : '<div class="rf-note"><p>No answers recorded.</p></div>') + '</div></div>';
    }
    function answerKey(answer, index) { return String(valueFirst(answer.question_id,answer.template_question_id,answer.question_key,index)); }
    function renderReviewAnswer(labelText, answer, detail) {
        if (!answer) return '<div class="rf-review-answer"><span>' + esc(labelText) + '</span><p>Not applicable / no response required.</p></div>';
        var text = answerText(answer);
        var rating = numberOrNull(answer.rating_value);
        var prefix = rating !== null ? '<strong>' + esc(ratingLabel(rating,detail)) + '</strong>' : '';
        return '<div class="rf-review-answer"><span>' + esc(labelText) + '</span>' + prefix + '<p>' + esc(text) + '</p>' + evidenceFiles(answer.evidence_files || []) + '</div>';
    }
    function groupedReview(detail) {
        var selfRows = valueFirst(detail.calibration && detail.calibration.self_review_answers,detail.approval && detail.approval.self_review_answers,detail.result && detail.result.self_review_answers,[]) || [];
        var managerRows = valueFirst(detail.calibration && detail.calibration.manager_review_answers,detail.approval && detail.approval.manager_review_answers,detail.result && detail.result.manager_review_answers,[]) || [];
        var map={}, order=[];
        function absorb(rows,kind){ (rows||[]).forEach(function(row,index){ var key=answerKey(row,index), section=String(row.section_name||'General'); if(!map[section]){map[section]={};order.push(section);} if(!map[section][key])map[section][key]={question:row}; map[section][key][kind]=row; }); }
        absorb(selfRows,'self'); absorb(managerRows,'manager');
        if (!order.length) return '<div class="rf-note"><p>No detailed review responses are available for this record.</p></div>';
        return order.map(function(section){ var rows=Object.keys(map[section]).map(function(key){return map[section][key];}); return '<section class="rf-review-section"><div class="rf-section-head"><div><h3>' + esc(section) + '</h3><p class="rf-help">Employee and manager responses shown in the original template structure.</p></div></div>' + rows.map(function(pair){ var question=pair.question||pair.self||pair.manager||{}; return '<article class="rf-review-question"><strong>' + esc(question.question_text||'Question') + '</strong><div class="rf-review-compare">' + renderReviewAnswer('Employee',pair.self,detail) + renderReviewAnswer('Manager',pair.manager,detail) + '</div></article>'; }).join('') + '</section>'; }).join('');
    }
    function workflowTimeline(detail) {
        var events=[];
        ((detail.approval&&detail.approval.approval_history)||[]).forEach(function(row){events.push({date:valueFirst(row.acted_at,row.created_at,''),label:(row.step_label||label(row.step_key))+' Â· '+(row.status_label||label(row.status)),actor:row.acted_by_name||'System',note:row.remarks||''});});
        ((detail.calibration&&detail.calibration.adjustment_history)||[]).forEach(function(row){events.push({date:valueFirst(row.created_at,row.proposed_at,''),label:'Calibration adjustment '+label(row.status||'proposed'),actor:valueFirst(row.proposed_by_name,row.created_by_name,'HR'),note:valueFirst(row.reason,row.adjustment_reason,'')});});
        var result=detail.result||{}, ack=result.acknowledgement||{};
        if(result.published_at) events.push({date:result.published_at,label:'Final result published',actor:valueFirst(result.published_by_name,'HR'),note:''});
        if(result.locked_at) events.push({date:result.locked_at,label:'Final result locked',actor:valueFirst(result.locked_by_name,'HR'),note:''});
        if(ack.acknowledged_at) events.push({date:ack.acknowledged_at,label:'Employee acknowledged result',actor:'Employee',note:ack.acknowledgement_note||''});
        events.sort(function(a,b){var ad=dateValue(a.date),bd=dateValue(b.date);return (bd?bd.getTime():0)-(ad?ad.getTime():0);});
        if(!events.length)return '<div class="rf-note"><p>No workflow history has been recorded yet.</p></div>';
        return '<div class="rf-timeline">'+events.map(function(row){var d=dateValue(row.date);return '<div class="rf-timeline-item"><span class="rf-timeline-dot"></span><div><strong>'+esc(row.label)+'</strong><span>'+esc(row.actor)+(d?' Â· '+esc(d.toLocaleString()):'')+'</span>'+(row.note?'<p>'+esc(row.note)+'</p>':'')+'</div></div>';}).join('')+'</div>';
    }
    function recommendationList(detail) {
        var recs = (detail.approval && detail.approval.recommendations) || (detail.result && detail.result.recommendations) || [];
        if (!recs.length) return '<div class="rf-note"><h4>No structured recommendations</h4><p>Recommendations will appear after manager review or HR calibration.</p></div>';
        return '<div class="rf-list">' + recs.map(function (rec) { return '<article class="rf-reco"><div class="rf-section-head"><strong>' + esc(rec.recommendation_type_label || label(rec.recommendation_type)) + '</strong>' + chip(rec.recommendation_status_label || label(rec.recommendation_status || 'recommended'), rec.recommendation_status) + '</div><p>' + esc(rec.recommendation_detail_label || rec.recommendation_note || 'No additional details.') + '</p></article>'; }).join('') + '</div>';
    }
    function approvalHistory(detail) {
        var rows = detail.approval && detail.approval.approval_history || [];
        if (!rows.length) return '<div class="rf-note"><p>No approval history has been recorded.</p></div>';
        return '<div class="rf-list">' + rows.map(function (row) { return '<article class="rf-event"><span class="rf-event-icon"><i data-lucide="history"></i></span><div><strong>' + esc(row.step_label || label(row.step_key)) + ' Â· ' + esc(row.status_label || label(row.status)) + '</strong><span>' + esc(row.acted_by_name || 'System') + ' Â· ' + esc(row.acted_at_label || row.created_at_label || '') + '</span>' + (row.remarks ? '<p>' + esc(row.remarks) + '</p>' : '') + '</div></article>'; }).join('') + '</div>';
    }
    function attendanceSection(detail) {
        var attendance = valueFirst(detail.calibration && detail.calibration.attendance_evidence, detail.approval && detail.approval.attendance_evidence, detail.result && detail.result.attendance_evidence, {}) || {};
        if (!attendance.has_data) return '<div class="rf-note"><h4>Attendance evidence</h4><p>' + esc(attendance.message || 'No attendance data is available for this review period.') + '</p></div>';
        return '<div class="rf-stat-grid">' + stat('Attendance score', valueFirst(attendance.attendance_evidence_score, attendance.attendance_percentage)) + stat('Attendance %', (attendance.attendance_percentage || 0) + '%') + stat('Present / working', (attendance.present_days || 0) + ' / ' + (attendance.working_days || 0)) + stat('Late / absent', (attendance.late_days || 0) + ' / ' + (attendance.absent_days || 0)) + stat('Missed punches', attendance.missed_punch_days || 0) + stat('Risk', label(attendance.risk_level || 'none')) + '</div>';
    }
    function breakdownSection(detail) {
        var source = detail.result || detail.calibration || {};
        var preview = source.score_preview || {};
        var rows = source.score_breakdown || preview.breakdown || preview.score_breakdown || [];
        if (!rows.length) return '<div class="rf-note"><h4>Score breakdown</h4><p>The backend has not returned a stored component breakdown for this record.</p></div>';
        return '<div class="rf-breakdown">' + rows.map(function (row) { var n = numberOrNull(row.score); return '<div class="rf-break-row"><div><span>' + esc(row.label || row.key || 'Score') + (row.excluded ? ' Â· Excluded' : '') + '</span><progress max="100" value="' + esc(n === null ? 0 : Math.max(0, Math.min(100, n))) + '"></progress></div><span>' + esc(n === null ? 'â€”' : n.toFixed(1) + '%') + '</span><span>' + esc(formatPercent(valueFirst(row.effective_weight,row.weight,row.configured_weight))) + '</span></div>'; }).join('') + '</div>';
    }
    function lettersSection(result) {
        var rows = result && result.letters || [];
        if (!rows.length) return '<div class="rf-note"><p>No appraisal letters generated.</p></div>';
        return '<div class="rf-list">' + rows.map(function (row) { var url = safeUrl(row.url || row.preview_url || row.download_url || ''); return '<article class="rf-letter"><div class="rf-section-head"><strong>' + esc(row.letter_type_label || label(row.letter_type || 'appraisal')) + '</strong>' + chip(row.status_label || label(row.status), row.status) + '</div><span>' + esc(row.generated_at_label || row.created_at_label || '') + '</span>' + (url ? '<a class="rf-file" href="' + esc(url) + '" target="_blank" rel="noopener"><i data-lucide="file-text"></i> Open letter</a>' : '') + '</article>'; }).join('') + '</div>';
    }
    function actionRequestsSection(result) {
        var rows = result && result.action_requests || [];
        if (!rows.length) return '<div class="rf-note"><p>No downstream action requests created.</p></div>';
        return '<div class="rf-list">' + rows.map(function (row) { return '<article class="rf-action-request"><div class="rf-section-head"><strong>' + esc(row.action_type_label || label(row.action_type || row.request_type)) + '</strong>' + chip(row.status_label || label(row.status), row.status) + '</div><span>' + esc(row.target_module_label || row.target_module || '') + (row.message ? ' Â· ' + row.message : '') + '</span></article>'; }).join('') + '</div>';
    }
    function resultGovernanceSection(result) {
        result = result || {};
        var ack = result.acknowledgement || {};
        var ackLabel = ack.acknowledged ? 'Acknowledged' : (ack.disputed ? 'Disputed' : 'Pending');
        var ackTone = ack.acknowledged ? 'green' : (ack.disputed ? 'red' : 'orange');
        var publishText = result.published_at_label && result.published_at_label !== 'Not set' ? result.published_at_label : 'Not published';
        var lockText = result.locked_at_label && result.locked_at_label !== 'Not set' ? result.locked_at_label : 'Not locked';
        return '<div class="rf-stat-grid">' + stat('Published', publishText) + stat('Locked', lockText) + stat('Acknowledgement', ackLabel) + stat('Acknowledged at', ack.acknowledged_at_label || 'Not set') + '</div><div class="rf-two"><div class="rf-note"><div class="rf-section-head"><h4>Employee acknowledgement</h4>' + chip(ackLabel, ackTone) + '</div><p>' + esc(ack.acknowledgement_note || (ack.acknowledged ? 'The employee confirmed the published appraisal result.' : 'Waiting for the employee to view and acknowledge the result.')) + '</p></div><div class="rf-note"><h4>Publish readiness</h4><p>' + esc(result.publish_block_reason || (result.can_publish ? 'All required gates are complete and the result can be published.' : 'No additional publish message was returned.')) + '</p></div></div>';
    }
    function disclosure(title, subtitle, body, open) {
        return '<details class="rf-disclosure"' + (open ? ' open' : '') + '><summary><span class="rf-disclosure-title"><i data-lucide="folder-open"></i><span><strong>' + esc(title) + '</strong><span>' + esc(subtitle || '') + '</span></span></span><i class="rf-disclosure-chevron" data-lucide="chevron-down"></i></summary><div class="rf-disclosure-body">' + body + '</div></details>';
    }
    function adjustmentHistory(detail) {
        var row = detail.calibration || {};
        var rows = row.adjustment_history || row.adjustments || [];
        if (!rows.length) return '<div class="rf-note"><p>No score adjustments have been proposed for this appraisal.</p></div>';
        return '<div class="rf-list">' + rows.map(function (item) {
            var previous = valueFirst(item.previous_score,item.current_score,'â€”');
            var proposed = valueFirst(item.proposed_score,item.new_score,'â€”');
            var difference = numberOrNull(item.difference);
            if (difference === null && numberOrNull(previous) !== null && numberOrNull(proposed) !== null) difference = numberOrNull(proposed) - numberOrNull(previous);
            var status = valueFirst(item.status,item.adjustment_status,'proposed');
            return '<article class="rf-event"><span class="rf-event-icon"><i data-lucide="sparkles"></i></span><div><div class="rf-section-head"><strong>' + esc(formatNumber(previous)) + ' â†’ ' + esc(formatNumber(proposed)) + (difference === null ? '' : ' (' + (difference > 0 ? '+' : '') + esc(formatNumber(difference)) + ')') + '</strong>' + chip(label(status),status) + '</div><span>' + esc(valueFirst(item.proposed_by_name,item.created_by_name,'HR')) + ' Â· ' + esc(valueFirst(item.created_at_label,item.proposed_at_label,'')) + '</span><p>' + esc(valueFirst(item.reason,item.adjustment_reason,'No reason recorded.')) + '</p></div></article>';
        }).join('') + '</div>';
    }


    function renderDetail() {
        var detail = state.selected;
        if (!detail) { renderEmptyDetail(); return; }
        var item = detail.item;
        var approval = detail.approval || {};
        var calibration = detail.calibration || {};
        var result = detail.result || {};
        var period = valueFirst(result.review_period_label, calibration.review_period_label, (approval.review_period_start_label || '') + (approval.review_period_end_label ? ' â†’ ' + approval.review_period_end_label : ''), 'Not set');
        var currentOwner = item.stage === 'department' ? 'Department / Functional Approver' : (item.stage === 'calibration' ? 'HR' : (item.stage === 'management' ? 'Management Approver' : (item.stage === 'publish' ? 'HR Publishing' : 'Completed Workflow')));
        var html = '';
        html += '<section class="rf-context"><div class="rf-context-head"><div><h3>' + esc(item.employeeName) + '</h3><p class="rf-help">' + esc(item.designationName) + ' Â· ' + esc(item.departmentName) + '<br>' + esc(item.cycleName) + ' Â· ' + esc(period) + '</p></div>' + chip(item.stageLabel,item.stage) + '</div></section>';
        var assignmentChipLabel = approval.assignment_status_label || label(approval.assignment_status || item.status);
        var assignmentChipTone = item.status;
        if (String(approval.assignment_status || '').toLowerCase() === 'finalized' && (item.stage === 'management' || item.stage === 'publish')) {
            assignmentChipLabel = 'HR Calibration Finalized';
            assignmentChipTone = 'calibration';
        }
        html += '<section class="rf-stage-banner"><div><h3>' + esc(item.stageLabel) + '</h3><p>Current owner: ' + esc(currentOwner) + (item.dueLabel && item.dueLabel !== 'Not scheduled' ? ' Â· Due ' + esc(item.dueLabel) : '') + '</p></div><div>' + chip(assignmentChipLabel, assignmentChipTone) + '</div></section>';
        html += '<section class="rf-section"><div class="rf-section-head"><div><h3>Workflow</h3><p class="rf-help">One continuous appraisal path. Only the current responsible role can act.</p></div></div>' + renderStages(detail) + '</section>';
        html += renderDecision(detail);

        // Supporting evidence is intentionally secondary to the current decision.
        html += disclosure('Detailed Review Responses','Employee and manager answers grouped by the original template sections',groupedReview(detail),false);
        html += disclosure('Attendance & Score Breakdown','Read-only calculation and attendance evidence',attendanceSection(detail) + breakdownSection(detail),item.stage === 'calibration');
        html += disclosure('Recommendations','Manager and HR career, compensation, development, and performance-support recommendations',recommendationList(detail),false);
        html += disclosure('Calibration Adjustment History','Original and proposed scores, reasons, actors, and immutable status history',adjustmentHistory(detail),item.stage === 'calibration' && !!(calibration.adjustment_history || []).length);
        if (result.id || item.stage === 'publish' || item.stage === 'published' || item.stage === 'locked') {
            html += disclosure('Publication & Employee Acknowledgement','Visibility, publication, lock, and employee acknowledgement state',resultGovernanceSection(result),item.stage === 'published');
            html += disclosure('Documents & Downstream Actions','Versioned letters plus Employee Master, Payroll, Training, Promotion, or PIP requests','<div class="rf-two"><div><h3>Documents</h3>' + lettersSection(result) + '</div><div><h3>Downstream Actions</h3>' + actionRequestsSection(result) + '</div></div>',item.stage === 'locked');
        }
        html += disclosure('Workflow Timeline','Approvals, calibration changes, publication, lock, and acknowledgement in one chronology',workflowTimeline(detail),false);
        els.detail.innerHTML = html;
        icons();
    }

    function renderDecision(detail) {
        var item = detail.item;
        if (item.stage === 'department' || item.stage === 'management') return approvalDecision(detail);
        if (item.stage === 'calibration') return calibrationDecision(detail);
        if (item.stage === 'publish' || item.stage === 'published' || item.stage === 'locked') return resultDecision(detail);
        return '<section class="rf-decision rf-sticky-decision"><div class="rf-state"><strong>No action is required from you</strong><p>This record is waiting on another workflow owner or is already complete. Review the timeline for context.</p></div></section>';
    }

    function outcomeMetrics(detail, stage) {
        var approval=detail.approval||{}, calibration=detail.calibration||{}, result=detail.result||{};
        var manager=valueFirst(calibration.manager_rating,calibration.manager_overall_rating,approval.manager_overall_rating,result.manager_rating,null);
        var weighted=valueFirst(calibration.weighted_score,calibration.calculated_score,approval.weighted_score,result.weighted_score,null);
        var hr=valueFirst(calibration.hr_final_rating,approval.hr_final_rating,result.final_rating,null);
        var finalScore=valueFirst(result.final_score,approval.final_score,calibration.final_score,weighted,null);
        var grade=valueFirst(result.final_grade,approval.result_final_grade,approval.final_grade,calibration.final_grade,'â€”');
        if(stage==='department') return '<div class="rf-outcome-hero"><div class="rf-outcome-primary"><span>Manager Proposed Outcome</span><strong>'+esc(ratingLabel(manager,detail))+'</strong></div><div class="rf-outcome-metric"><span>Weighted Score</span><strong>'+esc(percentDisplay(weighted))+'</strong></div><div class="rf-outcome-metric"><span>Recommendation</span><strong>'+esc(detail.item.recommendation||'Not set')+'</strong></div><div class="rf-outcome-metric"><span>Evidence</span><strong>'+esc(valueFirst(approval.evidence_count,calibration.evidence_count,0))+' files</strong></div></div>';
        return '<div class="rf-outcome-hero"><div class="rf-outcome-primary"><span>Final Proposed Outcome</span><strong>'+esc(percentDisplay(finalScore))+'</strong></div><div class="rf-outcome-metric"><span>Grade</span><strong>'+esc(grade)+'</strong></div><div class="rf-outcome-metric"><span>Manager Rating</span><strong>'+esc(ratingLabel(manager,detail))+'</strong></div><div class="rf-outcome-metric"><span>HR Rating</span><strong>'+esc(ratingLabel(hr,detail))+'</strong></div></div>';
    }

    function approvalDecision(detail) {
        var approval = detail.approval || {};
        var stage = detail.item.stage;
        var deptPending = String(approval.department_approval_status || '') === 'pending';
        var mgmtPending = String(approval.management_approval_status || '') === 'pending';
        var allowed = (stage === 'department' && permissions.department && deptPending) || (stage === 'management' && permissions.management && mgmtPending);
        var title = stage === 'department' ? 'Department / Functional Approval' : 'Management Final Approval';
        var helper = stage === 'department' ? 'Validate the manager outcome and decide whether the appraisal can move to HR Calibration.' : 'Review the final calibrated proposal. Normal cases should be decidable without reopening every evidence panel.';
        var html = '<section class="rf-decision rf-sticky-decision"><div class="rf-section-head"><div><h3>' + esc(title) + '</h3><p class="rf-help">' + esc(helper) + '</p></div>' + chip(detail.item.stageLabel,detail.item.stage) + '</div>' + outcomeMetrics(detail,stage);
        if (!allowed) {
            var reason = 'Read-only for your permission scope';
            if (stage === 'management' && !mgmtPending) {
                reason = String(approval.management_approval_status || '') === 'approved'
                    ? 'Management approval is already complete. Continue in Ready to Publish.'
                    : ('Management approval is ' + label(approval.management_approval_status || 'not ready') + '.');
            } else if (stage === 'department' && !deptPending) {
                reason = String(approval.department_approval_status || '') === 'approved'
                    ? 'Department approval is already complete.'
                    : ('Department approval is ' + label(approval.department_approval_status || 'not ready') + '.');
            } else if ((stage === 'management' && !permissions.management) || (stage === 'department' && !permissions.department)) {
                reason = 'Read-only for your permission scope';
            }
            return html + '<div class="rf-actions"><span class="rf-chip slate">' + esc(reason) + '</span></div></section>';
        }
        html += '<div class="rf-actions"><span class="rf-action-summary">' + esc(stage === 'department' ? 'Approve, return for correction, or reject this department decision.' : 'Approve the final result, return it to HR Calibration, or reject it.') + '</span>';
        html += '<button type="button" class="erp-btn primary" data-rf-approval="approve"><i data-lucide="check"></i> ' + esc(stage === 'management' ? 'Approve Final Result' : 'Approve') + '</button>';
        html += '<button type="button" class="erp-btn warning" data-rf-approval="send_back"><i data-lucide="undo-2"></i> ' + esc(stage === 'management' ? 'Return to HR Calibration' : 'Return for Correction') + '</button>';
        html += '<button type="button" class="erp-btn danger" data-rf-approval="reject"><i data-lucide="x-circle"></i> Reject</button></div></section>';
        return html;
    }

    function selectOptions(values, selected) { return values.map(function (value) { return '<option value="' + esc(value) + '"' + (String(value) === String(selected) ? ' selected' : '') + '>' + esc(label(value)) + '</option>'; }).join(''); }

    function calibrationDecision(detail) {
        var row = detail.calibration || {};
        if (!row.id) return '<section class="rf-decision"><div class="rf-state"><strong>Calibration record is not ready</strong><p>Department approval must complete before HR Calibration can begin.</p></div></section>';
        var blocked = !!row.department_approval_blocked;
        var finalized = !!row.is_finalized || String(row.status || '') === 'finalized';
        var editable = permissions.calibration && !blocked && !finalized;
        var disabled = editable ? '' : ' disabled';
        var rec = row.recommendation_payload || row.recommendation_json || {};
        var selfRating=valueFirst(row.self_rating,null), managerRating=valueFirst(row.manager_rating,row.manager_overall_rating,null), weighted=valueFirst(row.weighted_score,row.calculated_score,null), hrRating=valueFirst(row.hr_final_rating,managerRating,'');
        var active=row.active_adjustment||{};
        var proposed=valueFirst(active.proposed_score,row.proposed_score,null);
        var html = '<section class="rf-decision"><div class="rf-section-head"><div><h3>HR Calibration</h3><p class="rf-help">Compare ratings, review fairness evidence, propose any audited score adjustment, and finalize the HR outcome.</p></div>' + chip(row.status_label || label(row.status),row.status) + '</div>';
        if (blocked) html += '<div class="rf-note"><h4>Calibration blocked</h4><p>' + esc(row.department_approval_block_reason || 'Department approval is pending.') + '</p></div>';
        html += '<div class="rf-outcome-hero"><div class="rf-outcome-primary"><span>Weighted Score</span><strong>'+esc(percentDisplay(weighted))+'</strong></div><div class="rf-outcome-metric"><span>Employee</span><strong>'+esc(ratingLabel(selfRating,detail))+'</strong></div><div class="rf-outcome-metric"><span>Manager</span><strong>'+esc(ratingLabel(managerRating,detail))+'</strong></div><div class="rf-outcome-metric"><span>Active Adjustment</span><strong>'+esc(proposed!==null?percentDisplay(proposed):'None')+'</strong></div></div>';
        var scale = effectiveRatingScale(detail);
        var scaleOk = ratingScaleUsable(scale);
        if (!scaleOk) {
            html += ratingScaleBlockHtml(scale, 'HR calibration');
            editable = false;
            disabled = ' disabled';
        }
        html += '<div class="rf-form-grid"><label class="erp-field"><span>HR calibrated rating</span><select class="erp-select" data-rf-cal-field="hr_final_rating"'+disabled+'><option value="">Select rating</option>'+ratingOptions(detail,hrRating)+'</select></label><label class="erp-field"><span>Final grade</span><input class="erp-input" data-rf-cal-field="final_grade" value="'+esc(row.final_grade||'')+'" placeholder="Derived or confirmed grade"'+disabled+'></label></div>';
        html += '<label class="erp-field"><span>Calibration note <strong aria-hidden="true">*</strong></span><textarea class="erp-textarea" data-rf-cal-field="calibration_note" placeholder="Explain fairness checks, changes, and the final HR rationaleâ€¦"'+disabled+'>'+esc(row.calibration_note||'')+'</textarea></label>';
        html += '<details class="rf-disclosure"><summary><span class="rf-disclosure-title"><i data-lucide="briefcase-business"></i><span><strong>Recommendations</strong><span>Career, compensation, development, and performance support</span></span></span><i class="rf-disclosure-chevron" data-lucide="chevron-down"></i></summary><div class="rf-disclosure-body"><div class="rf-form-grid"><label class="erp-field"><span>Salary increment</span><select class="erp-select" data-rf-cal-field="salary_increment_recommendation"'+disabled+'>'+selectOptions(['none','recommended','defer'],valueFirst(row.salary_increment_recommendation,rec.salary_increment_recommendation,'none'))+'</select></label><label class="erp-field"><span>Increment %</span><input class="erp-input" type="number" min="0" step="0.01" data-rf-cal-field="salary_increment_percent" value="'+esc(valueFirst(row.salary_increment_percent,rec.salary_increment_percent,''))+'"'+disabled+'></label><label class="erp-field"><span>Promotion</span><select class="erp-select" data-rf-cal-field="promotion_recommendation"'+disabled+'>'+selectOptions(['none','recommended','defer'],valueFirst(row.promotion_recommendation,rec.promotion_recommendation,'none'))+'</select></label><label class="erp-field"><span>PIP</span><select class="erp-select" data-rf-cal-field="pip_recommendation"'+disabled+'>'+selectOptions(['none','recommended'],valueFirst(row.pip_recommendation,rec.pip_recommendation,'none'))+'</select></label><label class="erp-field"><span>Training</span><select class="erp-select" data-rf-cal-field="training_recommendation"'+disabled+'>'+selectOptions(['none','recommended','defer'],valueFirst(row.training_recommendation,rec.training_recommendation,'none'))+'</select></label><label class="erp-field"><span>Training area</span><input class="erp-input" data-rf-cal-field="training_area" value="'+esc(valueFirst(row.training_area,rec.training_area,''))+'"'+disabled+'></label><label class="erp-field"><span>Effective date</span><input class="erp-input" type="date" data-rf-cal-field="recommendation_effective_date" value="'+esc(String(valueFirst(row.recommendation_effective_date,rec.recommendation_effective_date,'')).slice(0,10))+'"'+disabled+'></label></div><label class="erp-field"><span>Recommendation note</span><textarea class="erp-textarea" data-rf-cal-field="recommendation_note"'+disabled+'>'+esc(valueFirst(row.recommendation_note,rec.recommendation_note,''))+'</textarea></label></div></details>';
        html += editable ? '<div class="rf-actions"><span class="rf-action-summary">The weighted formula stays immutable. Any score adjustment is proposed separately with a required reason and audit history.</span><button type="button" class="erp-btn" data-rf-cal-action="save"><i data-lucide="save"></i> Save Draft</button><button type="button" class="erp-btn" data-rf-cal-action="adjust"><i data-lucide="sparkles"></i> Propose Adjustment</button><button type="button" class="erp-btn primary" data-rf-cal-action="finalize"><i data-lucide="check-circle-2"></i> Finalize Calibration</button></div>' : '<div class="rf-actions"><span class="rf-chip slate">Read-only calibration</span></div>';
        return html + '</section>';
    }

    function resultDecision(detail) {
        var result = detail.result || {};
        var stage = detail.item.stage;
        if (!result.id) return '<section class="rf-decision rf-sticky-decision"><div class="rf-state"><strong>Final result is not ready</strong><p>Finalize HR Calibration and complete Management Approval first.</p></div></section>';
        var canPublish = permissions.results && detail.canPublish && !!result.can_publish;
        var canLock = permissions.results && detail.canPublish && !!result.can_lock;
        var canLetter = permissions.results && (String(result.status) === 'published' || String(result.status) === 'locked');
        var canActions = permissions.results && !!result.can_generate_action_requests;
        var html = '<section class="rf-decision rf-sticky-decision"><div class="rf-section-head"><div><h3>' + esc(stage === 'publish' ? 'Ready to Publish' : (stage === 'locked' ? 'Locked Result Governance' : 'Published Result Follow-up')) + '</h3><p class="rf-help">' + esc(stage === 'publish' ? 'Verify the final gates, then make the result visible to the employee.' : 'Publication is complete. Manage acknowledgement, documents, lock state, and downstream actions.') + '</p></div>' + chip(result.status_label || label(result.status),result.status) + '</div>' + outcomeMetrics(detail,'result');
        if (stage === 'publish') {
            html += '<div class="rf-note"><h4>Publication checklist</h4><p>' + esc(result.publish_block_reason || (canPublish ? 'All required workflow gates are complete. Publishing makes the result immediately visible to the employee.' : 'The result is not yet eligible for publication.')) + '</p></div><div class="rf-actions">';
            if (canPublish) html += '<button type="button" class="erp-btn primary" data-rf-result-action="publish"><i data-lucide="send"></i> Publish Result</button>';
            else html += '<span class="rf-chip orange">Publication blocked</span>';
            return html + '</div></section>';
        }
        html += '<div class="rf-actions"><span class="rf-action-summary">Post-publication actions are secondary to the official result. They do not change the published score.</span>';
        if (canLetter) html += '<select class="erp-select" data-rf-letter-type><option value="appraisal">Appraisal Letter</option><option value="increment">Increment Letter</option><option value="promotion">Promotion Letter</option><option value="confirmation">Confirmation Letter</option><option value="transfer">Transfer Letter</option><option value="pip">PIP Letter</option><option value="training">Training Letter</option></select><button type="button" class="erp-btn" data-rf-result-action="letter"><i data-lucide="file-text"></i> Generate Document</button>';
        if (canLock) html += '<button type="button" class="erp-btn" data-rf-result-action="lock"><i data-lucide="lock-keyhole"></i> Lock Result</button>';
        if (canActions) html += '<button type="button" class="erp-btn" data-rf-result-action="generate-actions"><i data-lucide="briefcase-business"></i> Create Downstream Actions</button>';
        if (permissions.results && result.action_requests_enabled && (result.action_requests || []).length) html += '<button type="button" class="erp-btn" data-rf-result-action="process-actions"><i data-lucide="play"></i> Process Queue</button><button type="button" class="erp-btn" data-rf-result-action="retry-actions"><i data-lucide="rotate-cw"></i> Retry Failed</button>';
        if (!canLock && !canLetter && !canActions) html += '<span class="rf-chip slate">No additional result action available</span>';
        return html + '</div></section>';
    }

    function collectCalibrationPayload() {
        var row = state.selected && state.selected.calibration || {};
        var payload = {
            calibration_id: row.id || 0,
            hr_final_rating: valueFirst(row.hr_final_rating,row.proposed_score,row.weighted_score,row.calculated_score,row.manager_rating,row.manager_overall_rating,'')
        };
        page.querySelectorAll('[data-rf-cal-field]').forEach(function (field) { payload[field.getAttribute('data-rf-cal-field')] = field.value; });
        return payload;
    }
    function openModal(config) {
        state.modal = config;
        state.lastFocus = document.activeElement;
        els.modalTitle.textContent = config.title || 'Confirm action';
        els.modalSubtitle.textContent = config.subtitle || '';
        els.modalBody.innerHTML = config.body || '';
        els.modalConfirm.textContent = config.confirmLabel || 'Confirm';
        els.modalConfirm.className = 'erp-btn ' + (config.danger ? 'danger' : 'primary');
        els.modal.hidden = false;
        window.setTimeout(function () { var target = els.modalBody.querySelector('textarea,input,select') || els.modalConfirm; if (target) target.focus(); }, 30);
        icons();
    }
    function closeModal() { if (state.busy) return; els.modal.hidden = true; state.modal = null; if (state.lastFocus && state.lastFocus.focus) state.lastFocus.focus(); }
    function confirmApproval(action) {
        var step = state.selected.item.stage === 'management' ? 'management' : 'department_head';
        var required = action !== 'approve';
        var isManagement = step === 'management';
        var title = action === 'approve'
            ? (isManagement ? 'Approve Final Result' : 'Approve Department Review')
            : (action === 'send_back'
                ? (isManagement ? 'Return to HR Calibration' : 'Return for Correction')
                : 'Reject Appraisal');
        var note = action === 'approve'
            ? (isManagement ? 'The calibrated result will pass the final management gate and become ready for HR publication.' : 'The appraisal will move to HR Calibration.')
            : (action === 'send_back'
                ? (isManagement ? 'The current management step will close, HR Calibration will reopen with its previous values preserved, and HR must re-finalize before a new management approval is created.' : 'Choose whether the correction belongs to the employee self-review or the manager review.')
                : 'Rejection is recorded as a final workflow decision for this approval step and requires a clear reason.');
        var destination = '';
        if (action === 'send_back' && !isManagement) {
            destination = '<label class="erp-field"><span>Return to</span><select class="erp-select" data-rf-modal-destination><option value="employee">Employee self-review</option><option value="manager">Manager review</option></select></label>';
        }
        openModal({
            type:'approval', action:action, step:step,
            title:title,
            subtitle:state.selected.item.employeeName + ' Â· ' + state.selected.item.cycleName,
            body:'<div class="rf-note"><h4>' + esc(title) + '</h4><p>' + esc(note) + '</p></div>' + destination + '<label class="erp-field"><span>' + (required ? 'Reason' : 'Decision note') + '</span><textarea class="erp-textarea" data-rf-modal-remarks placeholder="' + (required ? 'Explain what must be corrected and whyâ€¦' : 'Optional approval commentâ€¦') + '"></textarea></label>',
            confirmLabel: action === 'approve' ? (isManagement ? 'Approve Final Result' : 'Approve') : (action === 'send_back' ? (isManagement ? 'Return to HR Calibration' : 'Return for Correction') : 'Reject'),
            danger:action === 'reject'
        });
    }
    function confirmCalibrationFinalize() {
        var payload = collectCalibrationPayload();
        if (!payload.calibration_id) { toast('Select a calibration record first.', true); return; }
        if (!String(payload.hr_final_rating || '').trim()) { toast('Enter the HR calibrated rating.', true); return; }
        if (String(payload.calibration_note || '').trim().length < 10) { toast('Enter a meaningful calibration note with at least 10 characters.', true); return; }
        openModal({type:'calibration-finalize',payload:payload,title:'Finalize HR Calibration',subtitle:state.selected.item.employeeName + ' Â· ' + state.selected.item.cycleName,body:'<div class="rf-stat-grid">' + stat('HR rating',payload.hr_final_rating) + stat('Final grade',payload.final_grade || 'Backend derived') + stat('Promotion',label(payload.promotion_recommendation || 'none')) + stat('Increment',label(payload.salary_increment_recommendation || 'none')) + '</div><div class="rf-note"><h4>Calibration note</h4><p>' + esc(payload.calibration_note) + '</p></div><div class="rf-note"><p>Finalizing creates or updates Final Results and prepares the Management Approval step.</p></div>',confirmLabel:'Finalize Calibration'});
    }
    function confirmAdjustment() {
        var detail = state.selected || {};
        var row = detail.calibration || {};
        var result = detail.result || {};
        var settings = detail.calibrationSettings || {};
        var preview = row.score_preview || result.score_preview || {};
        var current = numberOrNull(valueFirst(preview.weighted_score,row.weighted_score,row.calculated_score,result.weighted_score,result.final_score));
        var active = row.active_adjustment || {};
        var initialProposed = numberOrNull(valueFirst(active.proposed_score,current));
        var maximum = 100;
        var minimum = 0;
        var maxAdjustment = numberOrNull(valueFirst(row.max_adjustment_pct,settings.max_adjustment_pct,settings.visibility_rules && settings.visibility_rules.final_score_rules && settings.visibility_rules.final_score_rules.max_hr_adjustment_pct,15));
        openModal({
            type:'adjustment', currentScore:current, minimum:minimum, maximum:maximum, maxAdjustment:maxAdjustment,
            title:'Propose Score Adjustment',
            subtitle:detail.item.employeeName + ' Â· ' + detail.item.cycleName,
            body:'<div class="rf-adjust-preview"><div class="rf-stat"><span>Weighted score</span><strong>' + esc(percentDisplay(current)) + '</strong></div><div class="rf-stat"><span>Proposed score</span><strong data-rf-adjust-preview-score>' + esc(percentDisplay(initialProposed)) + '</strong></div><div class="rf-stat"><span>Difference</span><strong data-rf-adjust-difference>' + esc(initialProposed !== null && current !== null ? ((initialProposed-current)>0?'+':'') + formatNumber(initialProposed-current) + ' pts' : 'â€”') + '</strong></div><div class="rf-stat"><span>Allowed change</span><strong>Â±' + esc(formatNumber(maxAdjustment)) + ' points</strong></div></div><label class="erp-field"><span>Proposed final score</span><input class="erp-input" type="number" min="0" max="100" step="0.01" value="' + esc(initialProposed === null ? '' : initialProposed) + '" data-rf-adjust-score></label><div class="rf-note"><h4>Why a separate proposal?</h4><p>The weighted formula remains unchanged. Every HR adjustment requires a reason, must stay inside the configured point limit, and remains visible in the audit history.</p></div><label class="erp-field"><span>Reason <strong aria-hidden="true">*</strong></span><textarea class="erp-textarea" data-rf-adjust-reason placeholder="Explain the fairness, consistency, policy, or evidence basis for this adjustmentâ€¦">' + esc(active.reason || '') + '</textarea></label>',
            confirmLabel:'Save Proposal'
        });
        updateAdjustmentPreview();
    }

    function updateAdjustmentPreview() {
        if (!state.modal || state.modal.type !== 'adjustment') return;
        var input = els.modalBody.querySelector('[data-rf-adjust-score]');
        var preview = els.modalBody.querySelector('[data-rf-adjust-preview-score]');
        var differenceEl = els.modalBody.querySelector('[data-rf-adjust-difference]');
        var proposed = input ? numberOrNull(input.value) : null;
        var current = numberOrNull(state.modal.currentScore);
        if (preview) preview.textContent = percentDisplay(proposed);
        if (differenceEl) {
            var difference = proposed !== null && current !== null ? proposed - current : null;
            differenceEl.textContent = difference === null ? 'â€”' : (difference > 0 ? '+' : '') + formatNumber(difference) + ' pts';
        }
    }


    function confirmResult(action) {
        var result = state.selected && state.selected.result || {};
        var copy = {
            publish:['Publish Final Result','Publishing immediately makes the official score, grade, feedback, and employee-visible documents available to the employee. Acknowledgement remains a separate action and downstream payroll/promotion/PIP/training requests are not executed automatically.','Publish Result'],
            lock:['Lock Final Result','The published result will become a closed, read-only record.','Lock Result'],
            letter:['Generate Appraisal Letter','A new letter version will be generated for this result.','Generate Letter'],
            'generate-actions':['Create Downstream Actions','Employee Master, Payroll, Training, or PIP requests will be generated from recommendations.','Create Requests'],
            'process-actions':['Process Action Queue','Queued downstream action requests will be processed now.','Process Queue'],
            'retry-actions':['Retry Failed Actions','Failed or queued action requests will be retried.','Retry Failed']
        }[action];
        openModal({type:'result',action:action,resultId:result.id,title:copy[0],subtitle:state.selected.item.employeeName + ' Â· ' + state.selected.item.cycleName,body:'<div class="rf-note"><h4>' + esc(copy[0]) + '</h4><p>' + esc(copy[1]) + '</p></div>',confirmLabel:copy[2],danger:action === 'lock'});
    }

    function performModalAction() {
        if (!state.modal || state.busy) return;
        var modal = state.modal;
        if (modal.type === 'approval') {
            var remarksField = els.modalBody.querySelector('[data-rf-modal-remarks]');
            var remarks = remarksField ? String(remarksField.value || '').trim() : '';
            var destinationField = els.modalBody.querySelector('[data-rf-modal-destination]');
            var destination = destinationField ? String(destinationField.value || '') : '';
            if (modal.action !== 'approve' && remarks.length < 5) { toast('Enter a clear reason with at least 5 characters before continuing.', true); return; }
            return performRequest(endpoints.approvalAction,{assignment_id:state.selected.item.assignmentId,step_key:modal.step,action:modal.action,remarks:remarks,send_back_to:destination},'Approval action saved.');
        }
        if (modal.type === 'calibration-finalize') return performRequest(endpoints.calibrationFinalize,modal.payload,'Calibration finalized.');
        if (modal.type === 'adjustment') {
            var scoreField = els.modalBody.querySelector('[data-rf-adjust-score]');
            var reasonField = els.modalBody.querySelector('[data-rf-adjust-reason]');
            var proposed = scoreField ? numberOrNull(scoreField.value) : null;
            var reason = reasonField ? String(reasonField.value || '').trim() : '';
            if (proposed === null) { toast('Enter a valid proposed score.', true); return; }
            if (proposed < state.modal.minimum || proposed > state.modal.maximum) { toast('The proposed score must stay within the configured rating scale.', true); return; }
            var current = numberOrNull(state.modal.currentScore);
            if (current !== null && Math.abs(proposed - current) < 0.0001) { toast('Enter a score that differs from the current score.', true); return; }
            if (state.modal.maxAdjustment !== null && current !== null && Math.abs(proposed - current) > state.modal.maxAdjustment) { toast('The proposed adjustment exceeds the configured policy limit.', true); return; }
            if (reason.length < 8) { toast('Enter a meaningful adjustment reason with at least 8 characters.', true); return; }
            if (!endpoints.calibrationAdjust) { toast('The calibration adjustment endpoint is unavailable.', true); return; }
            return performRequest(endpoints.calibrationAdjust,{calibration_id:state.selected.item.calibrationId,proposed_score:proposed,reason:reason},'Score adjustment proposed.');
        }
        if (modal.type === 'bulk-letters') return performBulkLetters();
        if (modal.type === 'bulk-publish') return performBulkPublish();
        if (modal.type === 'result') {
            var resultId = modal.resultId;
            if (modal.action === 'publish') return performRequest(endpoints.resultPublish,{result_id:resultId},'Final result published.');
            if (modal.action === 'lock') return performRequest(endpoints.resultLock,{result_id:resultId},'Final result locked.');
            if (modal.action === 'letter') { var select = page.querySelector('[data-rf-letter-type]'); return performRequest(endpoints.letterGenerate,{result_id:resultId,letter_type:select ? select.value : 'appraisal'},'Appraisal letter generated.'); }
            if (modal.action === 'generate-actions') return performRequest(endpoints.actionsGenerate,{result_id:resultId},'Action requests created.');
            if (modal.action === 'process-actions') return performRequest(endpoints.actionsProcess,{result_id:resultId,retry:0},'Action requests processed.');
            if (modal.action === 'retry-actions') return performRequest(endpoints.actionsProcess,{result_id:resultId,retry:1},'Failed action requests retried.');
        }
    }
    function performRequest(url, payload, successMessage) {
        setBusy(true);
        return fetchJson(url,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)}).then(function (json) { closeModalForce(); toast(json.message || successMessage); setBusy(false); return loadAll(true); }).catch(function (error) { toast(error.message || 'Action failed.', true); }).finally(function () { setBusy(false); });
    }
    function closeModalForce() { els.modal.hidden = true; state.modal = null; }
    function saveCalibrationDraft() {
        var payload = collectCalibrationPayload();
        if (!payload.calibration_id) { toast('Select a calibration record first.', true); return; }
        setBusy(true);
        fetchJson(endpoints.calibrationSave,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)}).then(function (json) { toast(json.message || 'Calibration draft saved.'); setBusy(false); return loadAll(true); }).catch(function (error) { toast(error.message || 'Unable to save calibration.', true); }).finally(function () { setBusy(false); });
    }
    function buildMissingQueue() {
        if (!permissions.build) return;
        openModal({type:'build',title:'Workflow Recovery',subtitle:'Backfill missing workflow steps for eligible legacy records',body:'<div class="rf-note"><h4>Recovery tool</h4><p>This is not part of the normal appraisal workflow. Existing approval steps are not duplicated. Use it only when older eligible records are missing approval queue entries.</p></div>',confirmLabel:'Run Recovery'});
    }
    function performBuild() {
        setBusy(true);
        fetchJson(endpoints.approvalBackfill,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({cycle_id:state.filters.cycle_id || 0})}).then(function (json) { toast(json.message || 'Approval queue built.'); closeModalForce(); setBusy(false); return loadAll(false); }).catch(function (error) { toast(error.message || 'Unable to build approval queue.', true); }).finally(function () { setBusy(false); });
    }

    function setView(view) {
        view = view || 'queue';
        state.activeView = view;
        try { sessionStorage.setItem('hrms_appraisal_ws_tab_review-finalize', view); } catch (ignore) {}
        Array.prototype.forEach.call(els.tabs || [], function (tab) { tab.classList.toggle('is-active', tab.getAttribute('data-rf-tab') === view); });
        Array.prototype.forEach.call(els.views || [], function (panel) { panel.hidden = panel.getAttribute('data-rf-view') !== view; });
        if (view === 'results') { renderFinalResults(); renderBatchSummary(); }
        if (view === 'letters') renderLetterCenter();
        icons();
    }
    function resultItems() {
        return state.items.filter(function (item) { return item.resultId || ['publish','published','locked'].indexOf(item.stage) >= 0; });
    }
    function resultEligible(item, action) {
        if (!permissions.results) return false;
        if (action === 'publish') return item.stage === 'publish' && item.resultId > 0;
        if (action === 'letters') return (item.stage === 'published' || item.stage === 'locked') && item.resultId > 0;
        return false;
    }
    function selectedResultItems(action) {
        return resultItems().filter(function (item) { return !!state.selectedResults[item.key] && resultEligible(item, action); });
    }
    function syncBulkButtons() {
        var count = Object.keys(state.selectedResults).filter(function (key) { return state.selectedResults[key]; }).length;
        if (els.selectedCount) els.selectedCount.textContent = String(count);
        page.querySelectorAll('[data-rf-bulk-action]').forEach(function (button) {
            var action = button.getAttribute('data-rf-bulk-action');
            button.disabled = selectedResultItems(action).length === 0;
        });
    }
    function setBatchSummary(title, outcomes) {
        outcomes = outcomes || [];
        state.batchSummary = {title:title || 'Batch outcome', outcomes:outcomes, createdAt:new Date()};
        renderBatchSummary();
    }
    function renderBatchSummary() {
        if (!els.batchSummary) return;
        var summary = state.batchSummary;
        if (!summary || !summary.outcomes || !summary.outcomes.length) { els.batchSummary.hidden = true; els.batchSummary.innerHTML = ''; return; }
        var successful = summary.outcomes.filter(function (row) { return row.success; }).length;
        var failed = summary.outcomes.length - successful;
        els.batchSummary.hidden = false;
        els.batchSummary.innerHTML = '<div class="rf-batch-head"><div><h3>' + esc(summary.title) + '</h3><p class="rf-help">' + esc(successful + ' successful Â· ' + failed + ' failed Â· ' + summary.createdAt.toLocaleTimeString([], {hour:'numeric',minute:'2-digit'})) + '</p></div><button type="button" class="erp-icon-btn" data-rf-dismiss-batch aria-label="Dismiss batch summary"><i data-lucide="x"></i></button></div><div class="rf-stat-grid">' + stat('Processed',summary.outcomes.length) + stat('Successful',successful) + stat('Failed',failed) + '</div><div class="rf-batch-outcomes">' + summary.outcomes.map(function (row) { return '<article class="rf-batch-row"><div><strong>' + esc(row.employeeName || ('Result #' + row.resultId)) + '</strong><span>' + esc(row.message || (row.success ? 'Completed successfully.' : 'Action failed.')) + '</span></div>' + chip(row.success ? 'Success' : 'Failed',row.success ? 'green' : 'red') + '</article>'; }).join('') + '</div>';
        icons();
    }
    function normalizeBulkOutcomes(json, rows, successMessage) {
        var data = json && json.data ? json.data : (json || {});
        var raw = data.outcomes || data.results || data.items || [];
        if ((!Array.isArray(raw) || !raw.length) && (Array.isArray(data.published) || Array.isArray(data.generated) || Array.isArray(data.failed))) {
            raw = [];
            (data.published || []).forEach(function (entry) { raw.push(Object.assign({success:true,status:'published'},entry)); });
            (data.generated || []).forEach(function (entry) { raw.push(Object.assign({success:true,status:'generated'},entry)); });
            (data.failed || []).forEach(function (entry) { raw.push(Object.assign({success:false,status:'failed'},entry)); });
        }
        if (!Array.isArray(raw) || !raw.length) return rows.map(function (item) { return {resultId:item.resultId,employeeName:item.employeeName,success:true,message:json && json.message ? json.message : successMessage}; });
        return raw.map(function (entry) {
            var resultId = parseInt(valueFirst(entry.result_id,entry.id,0),10) || 0;
            var item = rows.find(function (candidate) { return candidate.resultId === resultId; }) || {};
            var status = String(valueFirst(entry.status,entry.outcome,'')).toLowerCase();
            var success = entry.success === true || ['success','published','generated','completed','already_published'].indexOf(status) >= 0;
            return {resultId:resultId,employeeName:valueFirst(entry.employee_name,item.employeeName,'Result #' + resultId),success:success,message:valueFirst(entry.message,entry.error_message,success ? successMessage : 'Action failed.')};
        });
    }
    function renderFinalResults() {
        if (!els.resultsTable) return;
        var rows = resultItems();
        if (els.resultCount) els.resultCount.textContent = String(rows.length);
        if (!rows.length) {
            els.resultsTable.innerHTML = '<div class="rf-state"><strong>No final results yet</strong><p>Results appear after calibration and any required management approval are complete.</p></div>';
            syncBulkButtons();
            return;
        }
        var html = '<table class="rf-table"><thead><tr><th><input class="rf-check" type="checkbox" data-rf-check-all aria-label="Select all visible eligible results"' + (permissions.results ? '' : ' disabled') + '></th><th>Employee</th><th>Final</th><th>Grade</th><th>Status</th><th>Acknowledgement</th><th>Letters</th><th>Action</th></tr></thead><tbody>';
        html += rows.map(function (item) {
            var result = item.result || {};
            var ack = result.acknowledgement || {};
            var selected = !!state.selectedResults[item.key];
            var selectable = resultEligible(item,'publish') || resultEligible(item,'letters');
            var letterCount = (result.letters || []).length;
            var actionBtn = '';
            if (item.stage === 'management') actionBtn = '<button type="button" class="erp-btn primary" data-rf-open-stage="' + esc(item.key) + '"><i data-lucide="shield-check"></i> Review &amp; Approve</button>';
            else if (item.stage === 'calibration') actionBtn = '<button type="button" class="erp-btn" data-rf-open-stage="' + esc(item.key) + '"><i data-lucide="sliders-horizontal"></i> Open Calibration</button>';
            else if (item.stage === 'publish' && permissions.results) actionBtn = '<button type="button" class="erp-btn primary" data-rf-open-stage="' + esc(item.key) + '"><i data-lucide="send"></i> Publish eligible</button>';
            else if (item.stage === 'published' || item.stage === 'locked') actionBtn = '<button type="button" class="erp-btn" data-rf-open-stage="' + esc(item.key) + '"><i data-lucide="eye"></i> View</button>';
            else actionBtn = '<button type="button" class="erp-btn" data-rf-open-stage="' + esc(item.key) + '"><i data-lucide="arrow-up-right"></i> Open</button>';
            return '<tr class="' + (selected ? 'is-selected' : '') + '"><td><input class="rf-check" type="checkbox" data-rf-result-check="' + esc(item.key) + '"' + (selected ? ' checked' : '') + (selectable ? '' : ' disabled') + '></td><td><strong>' + esc(item.employeeName) + '</strong><br><span class="rf-help">' + esc(item.employeeCode) + ' Â· ' + esc(item.departmentName) + '</span></td><td>' + esc(item.score) + '</td><td>' + esc(item.grade) + '</td><td>' + chip(item.stageLabel,item.stage) + '</td><td>' + chip(ack.acknowledged ? 'Acknowledged' : (ack.disputed ? 'Disputed' : 'Pending'),ack.acknowledged ? 'green' : (ack.disputed ? 'red' : 'orange')) + '</td><td>' + esc(letterCount) + '</td><td>' + actionBtn + '</td></tr>';
        }).join('');
        html += '</tbody></table>';
        els.resultsTable.innerHTML = html;
        syncBulkButtons();
        renderBatchSummary();
        icons();
    }
    function renderLetterCenter() {
        if (!els.lettersTable) return;
        var rows = [];
        resultItems().forEach(function (item) {
            ((item.result && item.result.letters) || []).forEach(function (letter) { rows.push({item:item,letter:letter}); });
        });
        var q = String(state.letterFilters.q || '').toLowerCase();
        rows = rows.filter(function (row) {
            var type = String(row.letter.letter_type || 'appraisal').toLowerCase();
            var status = String(row.letter.status || 'generated').toLowerCase();
            if (state.letterFilters.type !== 'all' && type !== state.letterFilters.type) return false;
            if (state.letterFilters.status !== 'all' && status !== state.letterFilters.status) return false;
            if (q) {
                var text = [row.item.employeeName,row.item.employeeCode,row.item.cycleName,row.item.departmentName,row.letter.letter_type_label,type,status].join(' ').toLowerCase();
                if (text.indexOf(q) < 0) return false;
            }
            return true;
        });
        if (els.letterCount) els.letterCount.textContent = String(rows.length);
        if (!rows.length) {
            els.lettersTable.innerHTML = '<div class="rf-state"><strong>No matching letters</strong><p>Generate letters from eligible results or change the Letter Center filters.</p></div>';
            return;
        }
        var html = '<table class="rf-table"><thead><tr><th>Employee</th><th>Cycle</th><th>Letter type</th><th>Version</th><th>Status</th><th>Generated</th><th>File</th></tr></thead><tbody>';
        html += rows.map(function (row) {
            var url = safeUrl(row.letter.url || row.letter.preview_url || row.letter.download_url || '');
            return '<tr><td><strong>' + esc(row.item.employeeName) + '</strong><br><span class="rf-help">' + esc(row.item.employeeCode) + '</span></td><td>' + esc(row.item.cycleName) + '</td><td>' + esc(row.letter.letter_type_label || label(row.letter.letter_type || 'appraisal')) + '</td><td>' + esc(valueFirst(row.letter.version_no,row.letter.version,'â€”')) + '</td><td>' + chip(row.letter.status_label || label(row.letter.status || 'generated'),row.letter.status) + '</td><td>' + esc(valueFirst(row.letter.generated_at_label,row.letter.created_at_label,'â€”')) + '</td><td>' + (url ? '<a class="rf-file" href="' + esc(url) + '" target="_blank" rel="noopener"><i data-lucide="download"></i> Open</a>' : 'â€”') + '</td></tr>';
        }).join('');
        html += '</tbody></table>';
        els.lettersTable.innerHTML = html;
        icons();
    }
    function openBulkLetters() {
        var rows = selectedResultItems('letters');
        if (!rows.length) { toast('Select at least one published or locked result.', true); return; }
        openModal({type:'bulk-letters',title:'Generate Appraisal Letters',subtitle:rows.length + ' eligible result(s) selected',body:'<div class="rf-stat-grid">' + stat('Selected',rows.length) + stat('Eligible',rows.length) + stat('Ineligible',Math.max(0,Object.keys(state.selectedResults).filter(function (key) { return state.selectedResults[key]; }).length - rows.length)) + '</div><label class="erp-field"><span>Letter type</span><select class="erp-select" data-rf-bulk-letter-type><option value="appraisal">Appraisal Letter</option><option value="increment">Increment Letter</option><option value="promotion">Promotion Letter</option><option value="confirmation">Confirmation Letter</option><option value="transfer">Transfer Letter</option><option value="pip">PIP Letter</option><option value="training">Training Letter</option></select></label><label class="erp-field"><span>Effective date</span><input class="erp-input" type="date" data-rf-bulk-effective-date></label><label class="erp-field"><span>Optional note</span><textarea class="erp-textarea" data-rf-bulk-note placeholder="Internal batch noteâ€¦"></textarea></label>',confirmLabel:'Generate Letters'});
    }
    function openBulkPublish() {
        var rows = selectedResultItems('publish');
        if (!rows.length) { toast('Select at least one result that is ready to publish.', true); return; }
        openModal({type:'bulk-publish',title:'Publish Selected Results',subtitle:rows.length + ' result(s) will become visible to employees',body:'<div class="rf-note"><h4>Immediate employee visibility</h4><p>Publishing reveals the final result immediately. Acknowledgement remains a separate optional action.</p></div><div class="rf-stat-grid">' + stat('Ready to publish',rows.length) + stat('Other selected',Math.max(0,Object.keys(state.selectedResults).filter(function (key) { return state.selectedResults[key]; }).length - rows.length)) + '</div>',confirmLabel:'Publish Results'});
    }
    function performBulkLetters() {
        var rows = selectedResultItems('letters');
        var typeField = els.modalBody.querySelector('[data-rf-bulk-letter-type]');
        var dateField = els.modalBody.querySelector('[data-rf-bulk-effective-date]');
        var noteField = els.modalBody.querySelector('[data-rf-bulk-note]');
        var payload = {result_ids:rows.map(function (item) { return item.resultId; }),letter_type:typeField ? typeField.value : 'appraisal',effective_date:dateField ? dateField.value : '',note:noteField ? String(noteField.value || '').trim() : ''};
        if (!rows.length) { toast('No eligible results remain selected.', true); return; }
        setBusy(true);
        return fetchJson(endpoints.lettersBulk,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)}).then(function (json) {
            closeModalForce();
            var outcomes = normalizeBulkOutcomes(json,rows,'Letter generated.');
            state.selectedResults = {};
            setBatchSummary('Letter generation batch',outcomes);
            toast(outcomes.filter(function (row) { return row.success; }).length + ' letter(s) generated.');
            setBusy(false);
            return loadAll(true);
        }).catch(function (error) {
            closeModalForce();
            setBatchSummary('Letter generation batch',rows.map(function (item) { return {resultId:item.resultId,employeeName:item.employeeName,success:false,message:error.message || 'Letter generation failed.'}; }));
            toast(error.message || 'Bulk letter generation failed.', true);
        }).finally(function () { setBusy(false); });
    }
    function performBulkPublish() {
        var rows = selectedResultItems('publish');
        if (!rows.length) return;
        setBusy(true);
        var endpoint = endpoints.resultsBulkPublish || endpoints.resultPublish;
        var request = endpoints.resultsBulkPublish
            ? fetchJson(endpoint,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({result_ids:rows.map(function(item){return item.resultId;})})})
            : Promise.allSettled(rows.map(function (item) { return fetchJson(endpoint,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({result_id:item.resultId})}); })).then(function(results){return {data:{outcomes:results.map(function(result,index){return {result_id:rows[index].resultId,success:result.status==='fulfilled',message:result.status==='fulfilled'?valueFirst(result.value&&result.value.message,'Published successfully.'):valueFirst(result.reason&&result.reason.message,'Publication failed.')};})}};});
        return request.then(function (json) {
            closeModalForce();
            var outcomes = normalizeBulkOutcomes(json,rows,'Published successfully.');
            state.selectedResults = {};
            setBatchSummary('Publication batch',outcomes);
            var successful = outcomes.filter(function (row) { return row.success; }).length;
            toast(successful + ' of ' + outcomes.length + ' result(s) published.', successful === 0);
            setBusy(false);
            return loadAll(true);
        }).catch(function(error){
            closeModalForce();
            setBatchSummary('Publication batch',rows.map(function(item){return {resultId:item.resultId,employeeName:item.employeeName,success:false,message:error.message||'Publication failed.'};}));
            toast(error.message||'Bulk publication failed.',true);
        }).finally(function () { setBusy(false); });
    }



    page.addEventListener('click', function (event) {
        var tab = event.target.closest('[data-rf-tab]');
        if (tab) { setView(tab.getAttribute('data-rf-tab')); return; }
        if (event.target.closest('[data-rf-mobile-back]')) { if (els.workspace) els.workspace.classList.remove('is-detail-mode'); return; }
        if (event.target.closest('[data-rf-go-results]')) { setView('results'); return; }
        var selectAction = event.target.closest('[data-rf-select-action]');
        if (selectAction) { var mode = selectAction.getAttribute('data-rf-select-action'); state.selectedResults={}; resultItems().forEach(function (item) { if (resultEligible(item,mode)) state.selectedResults[item.key]=true; }); renderFinalResults(); return; }
        if (event.target.closest('[data-rf-clear-selection]')) { state.selectedResults={}; renderFinalResults(); return; }
        if (event.target.closest('[data-rf-dismiss-batch]')) { state.batchSummary=null; renderBatchSummary(); return; }
        var bulkAction = event.target.closest('[data-rf-bulk-action]');
        if (bulkAction) { if (bulkAction.getAttribute('data-rf-bulk-action') === 'letters') openBulkLetters(); else openBulkPublish(); return; }
        var modeCard = event.target.closest('[data-rf-mode]');
        if (modeCard) { state.mode = String(modeCard.getAttribute('data-rf-mode') || 'needs'); applyFilters(); return; }
        var openStage = event.target.closest('[data-rf-open-stage]');
        if (openStage) {
            event.preventDefault();
            var openKey = openStage.getAttribute('data-rf-open-stage') || '';
            var openItem = state.items.find(function (candidate) { return candidate.key === openKey; });
            if (openItem && openItem.stage) {
                state.filters.stage = openItem.stage === 'published' || openItem.stage === 'locked' ? 'all' : openItem.stage;
                if (els.filter && els.filter.stage) els.filter.stage.value = state.filters.stage;
                state.mode = 'all';
                applyFilters();
            }
            setView('queue');
            selectItem(openKey, false);
            return;
        }
        var queueCard = event.target.closest('[data-rf-key]');
        if (queueCard) { selectItem(queueCard.getAttribute('data-rf-key'), false); return; }
        var approval = event.target.closest('[data-rf-approval]');
        if (approval) { confirmApproval(approval.getAttribute('data-rf-approval')); return; }
        var calAction = event.target.closest('[data-rf-cal-action]');
        if (calAction) { var calMode = calAction.getAttribute('data-rf-cal-action'); if (calMode === 'save') saveCalibrationDraft(); else if (calMode === 'adjust') confirmAdjustment(); else confirmCalibrationFinalize(); return; }
        var resultAction = event.target.closest('[data-rf-result-action]');
        if (resultAction) { confirmResult(resultAction.getAttribute('data-rf-result-action')); return; }
        if (event.target.closest('[data-rf-reload]')) { loadAll(true); return; }
        if (event.target.closest('[data-rf-clear]')) { state.filters = {q:'',cycle_id:'',stage:'all',status:'all',sort:'priority'}; els.filter.reset(); buildCycleOptions(); applyFilters(); return; }
        if (event.target.closest('[data-rf-build]')) { buildMissingQueue(); return; }
        if (event.target.closest('[data-rf-export]')) { window.open(queryUrl(endpoints.resultsExport,{cycle_id:state.filters.cycle_id,q:state.filters.q,status:state.filters.status}),'_blank','noopener'); return; }
        if (event.target.closest('[data-rf-modal-close]')) { closeModal(); return; }
        if (event.target.closest('[data-rf-modal-confirm]')) { if (state.modal && state.modal.type === 'build') performBuild(); else performModalAction(); }
    });
    page.addEventListener('input', function (event) { if (event.target.matches('[data-rf-adjust-score]')) updateAdjustmentPreview(); });
    page.addEventListener('change', function (event) {
        var check = event.target.closest('[data-rf-result-check]');
        if (check) { state.selectedResults[check.getAttribute('data-rf-result-check')] = !!check.checked; renderFinalResults(); return; }
        if (event.target.matches('[data-rf-check-all]')) { resultItems().forEach(function (item) { if (resultEligible(item,'publish') || resultEligible(item,'letters')) state.selectedResults[item.key]=!!event.target.checked; }); renderFinalResults(); }
    });
    els.filter.addEventListener('submit', function (event) {
        event.preventDefault();
        var form = new FormData(els.filter);
        state.filters = {q:String(form.get('q') || '').trim(),cycle_id:String(form.get('cycle_id') || ''),stage:String(form.get('stage') || 'all'),status:String(form.get('status') || 'all'),sort:String(form.get('sort') || 'priority')};
        loadAll(false);
    });
    if (els.letterFilter) els.letterFilter.addEventListener('submit', function (event) {
        event.preventDefault();
        var form = new FormData(els.letterFilter);
        state.letterFilters = {q:String(form.get('q') || '').trim(),type:String(form.get('type') || 'all'),status:String(form.get('status') || 'all')};
        renderLetterCenter();
    });
    page.addEventListener('keydown', function (event) { if (event.key === 'Escape' && !els.modal.hidden) closeModal(); });

    setView(['queue','results','letters'].indexOf(state.activeView) >= 0 ? state.activeView : 'queue');
    syncFilterForm();
    loadAll(false);
})();
