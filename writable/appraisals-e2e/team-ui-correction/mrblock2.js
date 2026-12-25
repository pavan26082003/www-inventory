
(function () {
    'use strict';
    var page = document.querySelector('[data-tr-page]');
    if (!page || page.getAttribute('data-tr-ready') === '1') return;
    page.setAttribute('data-tr-ready', '1');

    var endpoints = {};
    try { endpoints = JSON.parse(page.getAttribute('data-tr-endpoints') || '{}'); } catch (e) { endpoints = {}; }
    var canManage = page.getAttribute('data-tr-can-manage') === '1';
    var canSubmit = page.getAttribute('data-tr-can-submit') === '1';
    var canSendBack = page.getAttribute('data-tr-can-send-back') === '1';
    var initialAssignmentId = parseInt(new URLSearchParams(window.location.search || '').get('assignment_id') || '0', 10) || 0;
    // Root cause: fixed split height + overflow:hidden clipped the review body; answer_json as [] broke reads and empty render output looked like blank section borders.
    var state = { data: null, selectedId: initialAssignmentId, loading: false, busy: false, kpiError: false, lastFocus: null, mode: 'action', viewMode: initialAssignmentId > 0 ? 'review' : 'queue', queueScrollTop: 0, drafts: Object.create(null), dirty: Object.create(null) };
    var els = {
        kpis: page.querySelector('[data-tr-kpis]'),
        list: page.querySelector('[data-tr-list]'),
        detail: page.querySelector('[data-tr-detail]'),
        actionsDock: page.querySelector('[data-tr-actions-dock]'),
        count: page.querySelector('[data-tr-count]'),
        toast: page.querySelector('[data-tr-toast]'),
        scope: page.querySelector('[data-tr-scope]'),
        sendBackModal: page.querySelector('[data-tr-sendback-modal]'),
        sendBackSub: page.querySelector('[data-tr-sendback-subtitle]'),
        sendBackReason: page.querySelector('[data-tr-sendback-reason]'),
        sendBackWarning: page.querySelector('[data-tr-sendback-warning]'),
        sendBackNote: page.querySelector('[data-tr-sendback-note]'),
        localCycle: page.querySelector('[data-tr-local-filter="cycle"]'),
        localDepartment: page.querySelector('[data-tr-local-filter="department"]'),
        localDue: page.querySelector('[data-tr-local-filter="due"]'),
        localSort: page.querySelector('[data-tr-local-filter="sort"]'),
        submitModal: page.querySelector('[data-tr-submit-modal]'),
        submitSub: page.querySelector('[data-tr-submit-subtitle]'),
        submitBody: page.querySelector('[data-tr-submit-body]'),
        submitConfirm: page.querySelector('[data-tr-submit-confirm]'),
        unsavedModal: page.querySelector('[data-tr-unsaved-modal]'),
    };

    function asObj(v) { return (v && typeof v === 'object' && !Array.isArray(v)) ? v : {}; }
    function applyViewMode() {
        page.setAttribute('data-tr-view', state.viewMode === 'review' ? 'review' : 'queue');
        if (state.viewMode === 'queue' && els.actionsDock) {
            els.actionsDock.innerHTML = '';
            els.actionsDock.hidden = true;
        }
    }
    function openUnsavedModal() {
        if (!els.unsavedModal) { backToQueue(); return; }
        state.lastFocus = document.activeElement;
        els.unsavedModal.hidden = false;
        icons();
    }
    function closeUnsavedModal() {
        if (!els.unsavedModal) return;
        els.unsavedModal.hidden = true;
        if (state.lastFocus && state.lastFocus.focus) state.lastFocus.focus();
    }
    function requestBackToQueue() {
        if (state.selectedId && state.dirty[state.selectedId]) {
            openUnsavedModal();
            return;
        }
        backToQueue();
    }
    function backToQueue() {
        saveLocalDraft();
        state.viewMode = 'queue';
        page.classList.remove('tr-mobile-detail');
        applyViewMode();
        renderQueueOnly();
        if (els.list) {
            requestAnimationFrame(function () {
                els.list.scrollTop = state.queueScrollTop || 0;
            });
        }
        window.scrollTo({ top: 0, behavior: 'auto' });
    }
    applyViewMode();

    page.querySelector('[data-tr-reload]')?.addEventListener('click', function () { saveLocalDraft(); loadData(true); });
    page.querySelector('[data-tr-apply]')?.addEventListener('click', function () { saveLocalDraft(); state.selectedId = 0; state.viewMode = 'queue'; applyViewMode(); loadData(true); });
    page.querySelector('[data-tr-clear]')?.addEventListener('click', function () {
        saveLocalDraft();
        page.querySelectorAll('[data-tr-filter],[data-tr-local-filter]').forEach(function (field) { field.value = field.tagName === 'SELECT' ? 'all' : ''; });
        if (els.localSort) els.localSort.value = 'due';
        state.selectedId = 0;
        state.viewMode = 'queue';
        applyViewMode();
        loadData(true);
    });
    page.querySelectorAll('[data-tr-local-filter]').forEach(function (field) {
        field.addEventListener('change', function () { renderQueueOnly(); });
    });
    if (els.detail) {
        els.detail.addEventListener('input', handleDraftChange);
        els.detail.addEventListener('change', handleDraftChange);
    }
    page.addEventListener('click', function (event) {
        var modeButton = event.target.closest('[data-tr-mode]');
        if (modeButton) { event.preventDefault(); state.mode = modeButton.getAttribute('data-tr-mode') || 'action'; page.querySelectorAll('[data-tr-mode]').forEach(function (btn) { btn.classList.toggle('is-active', btn === modeButton); }); renderQueueOnly(); return; }
        var item = event.target.closest('[data-tr-assignment]');
        if (item) {
            event.preventDefault();
            saveLocalDraft();
            if (els.list) state.queueScrollTop = els.list.scrollTop;
            state.selectedId = parseInt(item.getAttribute('data-tr-assignment') || '0', 10) || 0;
            state.viewMode = 'review';
            applyViewMode();
            loadData(true);
            return;
        }
        if (event.target.closest('[data-tr-back-queue]') || event.target.closest('[data-tr-mobile-back]')) { event.preventDefault(); requestBackToQueue(); return; }
        if (event.target.closest('[data-tr-unsaved-close]') || event.target.closest('[data-tr-unsaved-stay]')) { event.preventDefault(); closeUnsavedModal(); return; }
        if (event.target.closest('[data-tr-unsaved-discard]')) {
            event.preventDefault();
            closeUnsavedModal();
            if (state.selectedId) {
                delete state.dirty[state.selectedId];
                delete state.drafts[state.selectedId];
            }
            state.viewMode = 'queue';
            page.classList.remove('tr-mobile-detail');
            applyViewMode();
            renderQueueOnly();
            if (els.list) {
                requestAnimationFrame(function () { els.list.scrollTop = state.queueScrollTop || 0; });
            }
            window.scrollTo({ top: 0, behavior: 'auto' });
            return;
        }
        if (event.target.closest('[data-tr-sendback-close]')) { event.preventDefault(); closeSendBackModal(); return; }
        if (event.target.closest('[data-tr-sendback-submit]')) { event.preventDefault(); submitSendBackModal(); return; }
        if (event.target.closest('[data-tr-submit-close]')) { event.preventDefault(); closeSubmitModal(); return; }
        if (event.target.closest('[data-tr-submit-confirm]')) { event.preventDefault(); confirmSubmitModal(); return; }
        if (event.target === els.sendBackModal) { closeSendBackModal(); return; }
        if (event.target === els.submitModal) { closeSubmitModal(); return; }
        if (event.target === els.unsavedModal) { closeUnsavedModal(); return; }
        var action = event.target.closest('[data-tr-action]');
        if (action) { event.preventDefault(); submitAction(action.getAttribute('data-tr-action')); }
    });
    if (window.__HRMS_TEAM_REVIEWS_ESCAPE__) {
        document.removeEventListener('keydown', window.__HRMS_TEAM_REVIEWS_ESCAPE__);
    }
    window.__HRMS_TEAM_REVIEWS_ESCAPE__ = function (event) {
        if (event.key !== 'Escape') return;
        if (els.unsavedModal && !els.unsavedModal.hidden) closeUnsavedModal();
        if (els.sendBackModal && !els.sendBackModal.hidden) closeSendBackModal();
        if (els.submitModal && !els.submitModal.hidden) closeSubmitModal();
    };
    document.addEventListener('keydown', window.__HRMS_TEAM_REVIEWS_ESCAPE__);

    loadData(false);

    function authUrl(url) {
        var out = new URL(url || '', window.location.origin);
        var current = new URLSearchParams(window.location.search || '');
        current.forEach(function (value, key) {
            if ((key === 'user_id' || key === 'appuser') && !out.searchParams.has(key)) out.searchParams.set(key, value);
        });
        return out.toString();
    }
    function parseJson(res) {
        return res.text().then(function (text) {
            var json = {};
            try { json = text ? JSON.parse(text) : {}; } catch (e) { json = {}; }
            if (!res.ok || json.success === false) throw new Error(json.message || ('Request failed with status ' + res.status));
            return json;
        });
    }
    function filterParams() {
        var params = new URLSearchParams();
        page.querySelectorAll('[data-tr-filter]').forEach(function (field) {
            var key = field.getAttribute('data-tr-filter');
            var value = String(field.value || '').trim();
            if (value && value !== 'all') params.set(key, value);
        });
        if (state.selectedId > 0) params.set('assignment_id', String(state.selectedId));
        return params;
    }
    function loadData(preserveScroll) {
        if (!endpoints.data || state.loading) return;
        var scrollY = preserveScroll ? window.scrollY : 0;
        state.loading = true;
        if (!state.data) setListLoading();
        if (!state.data || state.kpiError) renderKpisLoading();
        var params = filterParams();
        fetch(authUrl(endpoints.data + (params.toString() ? '?' + params.toString() : '')), {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
            .then(parseJson)
            .then(function (json) {
                state.data = json.data || {};
                state.kpiError = false;
                if (state.data.selected_assignment && state.data.selected_assignment.id) {
                    state.selectedId = parseInt(state.data.selected_assignment.id, 10) || 0;
                }
                renderAll();
                if (preserveScroll) window.scrollTo(0, scrollY);
            })
            .catch(function (error) {
                state.kpiError = true;
                showToast(error.message || 'Unable to load team reviews.', true);
                renderKpisError();
                if (els.list) els.list.innerHTML = '<div class="tr-state"><strong>Unable to load reviews</strong><p>' + esc(error.message || 'Please reload and try again.') + '</p></div>';
                if (els.detail) els.detail.innerHTML = '<div class="tr-state"><strong>Review workspace unavailable</strong><p>Data could not be loaded. Use Reload to try again.</p></div>';
                if (els.actionsDock) { els.actionsDock.innerHTML = ''; els.actionsDock.hidden = true; }
            })
            .finally(function () { state.loading = false; icons(); });
    }
    function setBusy(on) {
        state.busy = !!on;
        page.classList.toggle('tr-busy', state.busy);
        syncActionButtons();
    }
    function syncActionButtons() {
        var detail = (state.data && state.data.selected_assignment) || {};
        var progress = managerProgress(detail.manager_sections || []);
        var blockSubmit = progress.requiredMissing > 0;
        page.querySelectorAll('[data-tr-action]').forEach(function (btn) {
            var action = btn.getAttribute('data-tr-action');
            if (action === 'submit') btn.disabled = state.busy || blockSubmit;
            else if (action === 'goto-missing') btn.disabled = state.busy || blockSubmit <= 0;
            else btn.disabled = state.busy;
        });
        if (els.submitConfirm) els.submitConfirm.disabled = state.busy;
    }
    function renderAll() {
        var data = state.data || {};
        renderKpis(data.summary || {});
        if (els.scope) els.scope.textContent = data.can_manage_all ? 'HR/Admin queue' : 'Manager queue';
        populateLocalFilters(data.assignments || []);
        updateModeCounts(data.assignments || []);
        renderList(applyClientView(data.assignments || []));
        renderDetail(data.selected_assignment || null);
        restoreLocalDraft();
        icons();
    }
    function updateModeCounts(rows) {
        var counts = { action: 0, waiting: 0, completed: 0, all: rows.length };
        rows.forEach(function (row) {
            var status = String(row.status || '');
            if (['self_submitted','manager_draft'].indexOf(status) !== -1) counts.action++;
            if (['not_started','self_draft','sent_back_to_employee'].indexOf(status) !== -1) counts.waiting++;
            if (['manager_submitted','hr_calibration','finalized','published','locked'].indexOf(status) !== -1) counts.completed++;
        });
        Object.keys(counts).forEach(function (key) { var el = page.querySelector('[data-tr-mode-count="' + key + '"]'); if (el) el.textContent = counts[key]; });
    }
    function renderQueueOnly() {
        if (!state.data) return;
        renderList(applyClientView(state.data.assignments || []));
        icons();
    }
    function populateLocalFilters(rows) {
        populateSelect(els.localCycle, rows, function (row) { return String(row.cycle_id || row.cycle_name || ''); }, function (row) { return row.cycle_name || 'Cycle'; });
        populateSelect(els.localDepartment, rows, function (row) { return String(row.department_id || row.department_name || ''); }, function (row) { return row.department_name || 'Department'; });
    }
    function populateSelect(select, rows, valueFn, labelFn) {
        if (!select || select.getAttribute('data-tr-populated') === '1') return;
        var current = select.value || 'all';
        var map = Object.create(null);
        rows.forEach(function (row) {
            var value = String(valueFn(row) || '').trim();
            if (!value || map[value]) return;
            map[value] = String(labelFn(row) || value);
        });
        Object.keys(map).sort(function (a, b) { return map[a].localeCompare(map[b]); }).forEach(function (value) {
            var option = document.createElement('option');
            option.value = value;
            option.textContent = map[value];
            select.appendChild(option);
        });
        select.value = current;
        select.setAttribute('data-tr-populated', '1');
    }
    function applyClientView(rows) {
        var cycle = els.localCycle ? els.localCycle.value : 'all';
        var department = els.localDepartment ? els.localDepartment.value : 'all';
        var due = els.localDue ? els.localDue.value : 'all';
        var sort = els.localSort ? els.localSort.value : 'due';
        var out = rows.filter(function (row) {
            if (cycle !== 'all' && String(row.cycle_id || row.cycle_name || '') !== cycle) return false;
            if (department !== 'all' && String(row.department_id || row.department_name || '') !== department) return false;
            if (due !== 'all' && dueState(row) !== due) return false;
            var status = String(row.status || '');
            if (state.mode === 'action' && ['self_submitted','manager_draft'].indexOf(status) === -1) return false;
            if (state.mode === 'waiting' && ['not_started','self_draft','sent_back_to_employee'].indexOf(status) === -1) return false;
            if (state.mode === 'completed' && ['manager_submitted','hr_calibration','finalized','published','locked'].indexOf(status) === -1) return false;
            return true;
        });
        out.sort(queueSorter(sort));
        return out;
    }
    function queueSorter(sort) {
        return function (a, b) {
            if (sort === 'name') return String(a.employee_name || '').localeCompare(String(b.employee_name || ''));
            if (sort === 'department') {
                var dep = String(a.department_name || '').localeCompare(String(b.department_name || ''));
                return dep || String(a.employee_name || '').localeCompare(String(b.employee_name || ''));
            }
            if (sort === 'status') {
                var st = String(a.status_label || a.status || '').localeCompare(String(b.status_label || b.status || ''));
                return st || dueTimestamp(a) - dueTimestamp(b);
            }
            var urgency = dueRank(a) - dueRank(b);
            return urgency || dueTimestamp(a) - dueTimestamp(b) || String(a.employee_name || '').localeCompare(String(b.employee_name || ''));
        };
    }
    function dueState(row) {
        if (row.is_overdue) return 'overdue';
        var raw = row.due_state || row.manager_due_state || '';
        raw = String(raw).toLowerCase();
        if (raw === 'today' || raw === 'due_today') return 'today';
        if (raw === 'soon' || raw === 'due_soon') return 'soon';
        var ts = dueTimestamp(row);
        if (!isFinite(ts) || ts === Number.MAX_SAFE_INTEGER) return 'not_set';
        var now = new Date();
        var today = new Date(now.getFullYear(), now.getMonth(), now.getDate()).getTime();
        var days = Math.ceil((ts - today) / 86400000);
        if (days < 0) return 'overdue';
        if (days === 0) return 'today';
        if (days <= 3) return 'soon';
        return 'on_track';
    }
    function dueRank(row) {
        var ranks = { overdue: 0, today: 1, soon: 2, on_track: 3, not_set: 4 };
        var key = dueState(row);
        return Object.prototype.hasOwnProperty.call(ranks, key) ? ranks[key] : 4;
    }
    function dueTimestamp(row) {
        var value = row.manager_review_due || row.manager_review_due_at || row.manager_review_due_date || '';
        var ts = value ? new Date(value).getTime() : NaN;
        return isFinite(ts) ? ts : Number.MAX_SAFE_INTEGER;
    }
    function renderKpisLoading() {
        if (!els.kpis) return;
        els.kpis.innerHTML = '<article class="tr-kpi-card"><div><span>Loading</span><strong>â€”</strong></div><span class="tr-icon blue"><i data-lucide="loader-circle"></i></span><small>Fetching review workloadâ€¦</small></article>';
    }
    function renderKpisError() {
        if (!els.kpis) return;
        els.kpis.innerHTML = '<article class="tr-kpi-card"><div><span>Summary unavailable</span><strong>â€”</strong></div><span class="tr-icon red"><i data-lucide="alert-circle"></i></span><small>Could not load KPI summary</small></article>';
    }
    function renderKpis(summary) {
        if (!els.kpis) return;
        var needsAction = parseInt(summary.ready_for_review || 0, 10) || 0;
        var items = [
            { value: needsAction, label: 'Needs Action', note: 'Ready reviews and active drafts', icon: 'circle-alert', tone: 'purple' },
            { value: summary.overdue_reviews || 0, label: 'Overdue', note: 'Manager reviews past due', icon: 'clock-alert', tone: 'red' },
            { value: summary.waiting_self_review || 0, label: 'Waiting', note: 'Waiting for employee action', icon: 'hourglass', tone: 'orange' },
            { value: summary.submitted_to_hr || 0, label: 'Completed', note: 'Submitted to downstream workflow', icon: 'circle-check', tone: 'green' }
        ];
        els.kpis.innerHTML = items.map(function (item) {
            return '<article class="tr-kpi-card"><div><span>' + esc(item.label) + '</span><strong>' + esc(String(item.value || 0)) + '</strong></div><span class="tr-icon ' + esc(item.tone) + '"><i data-lucide="' + esc(item.icon) + '"></i></span><small>' + esc(item.note) + '</small></article>';
        }).join('');
    }
    function setListLoading() {
        if (els.list) els.list.innerHTML = '<div class="tr-state"><strong>Loading team reviews</strong><p>Please wait while assigned reviews are loaded.</p></div>';
    }
    function renderList(rows) {
        if (els.count) els.count.textContent = String(rows.length || 0);
        if (!els.list) return;
        if (!rows.length) {
            var msg = 'No team reviews match the selected search, cycle, department, status, or due-state filters.';
            els.list.innerHTML = '<div class="tr-state"><strong>No reviews to show</strong><p>' + esc(msg) + '</p></div>';
            return;
        }
        var groups = groupRows(rows);
        els.list.innerHTML = groups.map(function (group) {
            return '<div class="tr-queue-group"><div class="tr-queue-group-head"><strong>' + esc(group.label) + '</strong><span>' + esc(group.rows.length) + ' employee(s)</span></div>' + group.rows.map(renderQueueCard).join('') + '</div>';
        }).join('');
    }
    function groupRows(rows) {
        var order = ['overdue', 'today', 'soon', 'on_track', 'draft', 'waiting', 'sent_back', 'submitted', 'other'];
        var labels = {
            overdue: 'Overdue â€” action required',
            today: 'Due today',
            soon: 'Due soon',
            on_track: 'On track',
            draft: 'Manager drafts',
            waiting: 'Waiting for employee self-review',
            sent_back: 'Sent back for rework',
            submitted: 'Submitted / read-only',
            other: 'Other'
        };
        var buckets = {};
        order.forEach(function (key) { buckets[key] = []; });
        rows.forEach(function (row) { buckets[queueGroupKey(row)].push(row); });
        return order.filter(function (key) { return buckets[key].length; }).map(function (key) {
            return { key: key, label: labels[key], rows: buckets[key] };
        });
    }
    function queueGroupKey(row) {
        var status = String(row.status || '');
        if (status === 'manager_draft') return 'draft';
        if (status === 'not_started' || status === 'self_draft') return 'waiting';
        if (status.indexOf('sent_back') === 0) return 'sent_back';
        if (status === 'manager_submitted' || status === 'hr_calibration' || status === 'finalized' || status === 'published') return 'submitted';
        if (status === 'self_submitted') {
            var due = dueState(row);
            if (due === 'not_set') return 'on_track';
            return due;
        }
        return 'other';
    }
    function renderQueueCard(row) {
        var id = parseInt(row.id || 0, 10) || 0;
        var active = id === state.selectedId ? ' active' : '';
        var due = dueState(row);
        var urgency = urgencyChip(due);
        var status = String(row.status || '');
        var actionLabel = state.dirty[id] || status === 'manager_draft' ? 'Continue' : 'Review';
        var unsaved = state.dirty[id] ? '<span class="erp-chip tr-unsaved-chip">Unsaved draft</span>' : '';
        return '<div class="tr-review-item' + active + '">' +
            '<button type="button" class="tr-review-item-main" data-tr-assignment="' + esc(row.id) + '">' +
            '<div class="tr-review-top"><div class="tr-review-main"><span class="tr-icon ' + statusTone(row.status) + '"><i data-lucide="user-round-check"></i></span><div><div class="tr-name">' + esc(row.employee_name || 'Employee') + '</div><div class="tr-meta">' + esc(row.employee_code || '') + ' Â· ' + esc(row.department_name || '') + ' Â· ' + esc(row.cycle_name || '') + '</div></div></div><span class="erp-chip ' + chipTone(row.status) + '">' + esc(row.status_label || row.status || '') + '</span></div>' +
            '<div class="tr-review-foot"><span class="erp-chip slate">Due: ' + esc(row.manager_review_due_label || 'Not set') + '</span>' + unsaved + '<span class="tr-queue-urgency">' + urgency + '</span></div>' +
            '</button>' +
            '<button type="button" class="erp-btn primary tr-queue-action" data-tr-assignment="' + esc(row.id) + '">' + esc(actionLabel) + '</button>' +
            '</div>';
    }
    function urgencyChip(due) {
        if (due === 'overdue') return '<span class="erp-chip red">Overdue</span>';
        if (due === 'today') return '<span class="erp-chip orange">Due today</span>';
        if (due === 'soon') return '<span class="erp-chip amber">Due soon</span>';
        if (due === 'not_set') return '<span class="erp-chip slate">No due date</span>';
        return '<span class="erp-chip emerald">On track</span>';
    }
    function renderDetail(detail) {
        if (!els.detail) return;
        if (!detail) {
            els.detail.innerHTML = '<div class="tr-state"><strong>No employee selected</strong><p>Select an employee from the review queue and choose Review to open the manager review.</p></div>';
            if (els.actionsDock) { els.actionsDock.innerHTML = ''; els.actionsDock.hidden = true; }
            return;
        }
        if (state.viewMode === 'review') applyViewMode();
        var canEdit = !!detail.can_review && canManage;
        var status = String(detail.status || '');
        var waitingSelf = status === 'not_started' || status === 'self_draft' || status === 'sent_back_to_employee';
        var selfReview = detail.self_review || {};
        var manager = detail.manager_review || {};
        var rec = manager.recommendation_json || {};
        var progress = managerProgress(detail.manager_sections || []);
        var questionAvg = rec.question_average_rating != null ? rec.question_average_rating : 'â€”';
        var lastSaved = manager.updated_at_label || manager.updated_at || '';
        var mergedSections = mergeReviewSections(detail.self_sections || [], detail.manager_sections || []);
        var html = renderEmployeeContext(detail) + workflowRail(detail) + readinessBanner(detail);
        var actionHtml = '';
        if (canEdit && !waitingSelf) {
            var summaryText = progress.requiredMissing > 0
                ? esc(progress.requiredMissing) + ' required response(s) remaining'
                : 'Ready to submit.';
            var submitDisabled = progress.requiredMissing > 0 ? ' disabled' : '';
            actionHtml = '<div class="tr-actions tr-primary-actions" aria-label="Manager review actions"><span class="tr-actions-summary">' + summaryText + (lastSaved ? ' Â· Last saved ' + esc(lastSaved) : '') + ' <span class="tr-dirty" data-tr-dirty-indicator ' + (state.dirty[state.selectedId] ? '' : 'hidden') + '><i data-lucide="circle-dot"></i> Unsaved changes</span></span>' +
                (progress.requiredMissing > 0 ? '<button type="button" class="erp-btn" data-tr-action="goto-missing"><i data-lucide="arrow-down"></i> Go to missing question</button>' : '') +
                (canSendBack ? '<button type="button" class="erp-btn" data-tr-action="send-back"><i data-lucide="rotate-ccw"></i> Return to Employee</button>' : '') +
                '<button type="button" class="erp-btn" data-tr-action="save"><i data-lucide="save"></i> Save Draft</button>' +
                (canSubmit ? '<button type="button" class="erp-btn primary" data-tr-action="submit"' + submitDisabled + '><i data-lucide="send"></i> Submit Manager Review</button>' : '') + '</div>';
        }
        if (waitingSelf) {
            html += '<div class="tr-state"><strong>Manager review is waiting</strong><p>The employee must submit or resubmit the self-review before manager inputs are available.</p></div>';
        } else {
            if ((detail.attendance_weight_pct || 0) > 0) html += attendanceSignal(detail.attendance_evidence, detail.attendance_weight_pct);
            html += '<div class="tr-workspace-note"><i data-lucide="layout-list"></i><span>The review follows the template HR configured. Required manager questions are highlighted. Employee-only questions stay read-only, shared questions compare both sides, and manager-only questions show only your response area.</span></div>';
            if (!ratingScaleUsable(detail.rating_scale || {})) {
                html += ratingScaleBlockNote(detail.rating_scale || {});
            }
            html += renderMergedSections(mergedSections, canEdit && ratingScaleUsable(detail.rating_scale || {}), detail.rating_scale || {});
            html += renderOverallAssessment(detail, manager, rec, questionAvg, canEdit);
            html += '<details class="tr-rec-disclosure" ' + (hasRecommendation(rec) ? 'open' : '') + '><summary>Manager Recommendations Â· Optional workflow guidance</summary>' + renderRecommendations(manager, rec, canEdit) + '</details>';
            html += '<details class="tr-disclosure"><summary><span class="tr-disclosure-copy"><i data-lucide="folder-search"></i><span>Employee evidence & attendance</span><small>Overall self-review context and supporting records</small></span></summary><div class="tr-disclosure-body">' + selfReviewSummary(detail, selfReview) + attendancePanel(detail.attendance_evidence, detail.attendance_weight_pct) + '</div></details>';
            html += submitReadiness(detail, progress, manager);
        }
        els.detail.innerHTML = html;
        if (!waitingSelf && mergedSections.length > 0 && !els.detail.querySelector('.tr-question-text')) {
            els.detail.insertAdjacentHTML('afterbegin', '<div class="tr-state tr-render-diagnostic"><strong>Question content did not render</strong><p>Expected ' + esc(String(mergedSections.length)) + ' section(s) but no question text nodes were found. Data may be present; check the browser console or reload. Section borders without text usually indicate a render failure rather than missing API data.</p></div>');
        }
        if (els.actionsDock) {
            if (state.viewMode === 'review' && canEdit && !waitingSelf && actionHtml) {
                els.actionsDock.innerHTML = actionHtml;
                els.actionsDock.hidden = false;
            } else {
                els.actionsDock.innerHTML = '';
                els.actionsDock.hidden = true;
            }
        }
        syncActionButtons();
    }

    function renderEmployeeContext(detail) {
        var period = (detail.review_period_start_label || detail.review_period_start || 'â€”') + ' â€“ ' + (detail.review_period_end_label || detail.review_period_end || 'â€”');
        return '<section class="tr-context" aria-label="Employee and appraisal context"><div class="tr-context-head"><div class="tr-context-person"><button type="button" class="tr-mobile-back" data-tr-back-queue aria-label="Back to review queue"><i data-lucide="arrow-left"></i></button><div><h3 class="tr-context-title">' + esc(detail.employee_name || 'Employee') + '</h3><p class="tr-context-sub">' + esc((detail.designation_name || 'Employee') + ' Â· ' + (detail.department_name || 'No department')) + '</p></div></div><span class="erp-chip ' + chipTone(detail.status) + '">' + esc(detail.status_label || detail.status || '') + '</span></div><div class="tr-context-meta"><span>' + esc(detail.cycle_name || 'Cycle') + '</span><span>' + esc(period) + '</span><span>Template: ' + esc(detail.template_name || 'â€”') + '</span><span>Due: ' + esc(detail.manager_review_due_label || 'Not set') + '</span></div></section>';
    }
    function detailCard(label, value) { return '<div class="tr-detail-card"><span>' + esc(label) + '</span><strong>' + esc(value || 'â€”') + '</strong></div>'; }
    function workflowRail(detail) {
        var status = String(detail.status || '');
        var stages = [['assigned','Assigned'],['self','Self Review'],['manager','Manager Review'],['approval','Approval'],['calibration','Calibration'],['management','Management'],['published','Published']];
        var rank = 0;
        if (['self_submitted','manager_draft'].indexOf(status) !== -1) rank = 2;
        else if (status === 'manager_submitted') rank = 3;
        else if (status === 'hr_calibration') rank = 4;
        else if (status === 'finalized') rank = 5;
        else if (status === 'published' || status === 'locked') rank = 6;
        else rank = status === 'not_started' || status === 'self_draft' || status === 'sent_back_to_employee' ? 1 : 0;
        return '<div class="tr-workflow-rail" aria-label="Appraisal workflow">' + stages.map(function (st, i) { var cls = i < rank ? ' done' : (i === rank ? ' current' : ''); var icon = i < rank ? 'circle-check' : (i === rank ? 'circle-dot' : 'circle'); return '<span class="tr-workflow-step' + cls + '"><i data-lucide="' + icon + '"></i>' + esc(st[1]) + '</span>'; }).join('') + '</div>';
    }
    function readinessBanner(detail) {
        var reason = detail.lock_reason || {}, code = String(reason.code || ''), tone = code === 'editable' ? 'ready' : (code === 'waiting_self_review' ? 'waiting' : (code === 'sent_back_to_employee' ? 'sent-back' : 'locked'));
        var extra = '';
        if (code === 'sent_back_to_employee') { var mgr = detail.manager_review || {}, rec = mgr.recommendation_json || {}, sentReason = rec.sent_back_reason || mgr.comments || ''; if (sentReason) extra = '<p><strong>Return reason:</strong> ' + esc(sentReason) + '</p>'; }
        if (code === 'submitted_or_locked') { var submitted = detail.manager_review_submitted_at_label || detail.manager_submitted_at_label || ''; if (submitted) extra = '<p>Submitted ' + esc(submitted) + ' Â· Current owner: ' + esc(nextStageLabel(detail.status)) + '</p>'; }
        return '<div class="tr-banner ' + esc(tone) + '"><i data-lucide="' + (tone === 'ready' ? 'clipboard-check' : 'info') + '"></i><div><strong>' + esc(reason.title || 'Review status') + '</strong><p>' + esc(reason.message || '') + '</p>' + extra + '</div></div>';
    }
    function attendanceSignal(e, weight) { e=e||{}; return '<div class="tr-status-line">' + statusBox('Attendance', e.has_data ? ((e.attendance_percentage || 0) + '%') : 'No data') + statusBox('Cycle weight', weight + '%') + statusBox('Late', e.late_days || 0) + statusBox('Absent', e.absent_days || 0) + '</div>'; }
    function statusBox(label, value) { return '<div class="tr-status-box"><span>' + esc(label) + '</span><strong>' + esc(String(value)) + '</strong></div>'; }
    function hasRecommendation(rec) { return !!(rec && ((rec.promotion && rec.promotion !== 'none') || (rec.pip && rec.pip !== 'none') || String(rec.hike_band || '').trim())); }
    function submitReadiness(detail, progress, manager) { return '<div class="tr-submit-readiness"><strong>Submission readiness</strong><div class="tr-submit-readiness-row"><span>Manager questions</span><strong>' + esc(progress.answered + ' / ' + progress.total) + '</strong></div><div class="tr-submit-readiness-row"><span>Required responses remaining</span><strong>' + esc(progress.requiredMissing) + '</strong></div><div class="tr-submit-readiness-row"><span>Overall manager rating</span><strong>' + esc(manager.overall_rating != null ? ratingDisplay(detail.rating_scale || {}, manager.overall_rating) : 'Required') + '</strong></div></div>'; }
    function selfReviewSummary(detail, selfReview) {
        var evidenceCount = countEvidence(detail.self_sections || []);
        var attendance = detail.attendance_evidence || {};
        var attendanceScore = attendance.has_data ? (attendance.attendance_evidence_score || attendance.attendance_percentage || 'â€”') : 'â€”';
        var submitted = selfReview.submitted_at_label || detail.self_review_submitted_at_label || 'Not submitted';
        var completion = (detail.self_answered_count || 0) + ' / ' + (detail.self_question_count || 0);
        return '<section class="tr-summary" aria-label="Employee self-review summary">' +
            '<h4>Employee self-review summary</h4>' +
            '<div class="tr-summary-grid">' +
            detailCard('Overall self-rating', selfReview.overall_rating != null ? selfReview.overall_rating : 'Not rated') +
            detailCard('Completion', completion) +
            detailCard('Submitted', submitted) +
            detailCard('Evidence files', evidenceCount) +
            detailCard('Attendance score', attendanceScore) +
            '</div>' +
            (selfReview.strengths ? '<div class="tr-summary-note"><span>Strengths</span>' + esc(selfReview.strengths) + '</div>' : '') +
            (selfReview.improvement_areas ? '<div class="tr-summary-note"><span>Improvement areas</span>' + esc(selfReview.improvement_areas) + '</div>' : '') +
            (selfReview.comments ? '<div class="tr-summary-note"><span>Employee comments</span>' + esc(selfReview.comments) + '</div>' : '') +
            '</section>';
    }
    function attendancePanel(e, cycleWeight) {
        e = e || {};
        var weight = cycleWeight != null ? parseFloat(cycleWeight) : parseFloat(e.weight_pct || e.attendance_weight_pct || 0);
        if (!isFinite(weight)) weight = 0;
        var policy = weight > 0
            ? 'Attendance contributes <strong>' + esc(weight) + '%</strong> to this cycle\'s final score.'
            : 'Attendance is advisory for this cycle and does not affect the final score.';
        var tone = e.risk_level === 'healthy' ? 'green' : (e.risk_level === 'watch' ? 'orange' : (e.risk_level === 'risk' ? 'red' : 'slate'));
        if (!e.has_data) {
            return '<div class="tr-section"><div class="tr-section-head"><h4>Attendance evidence</h4><span class="erp-chip slate">No data</span></div><div class="tr-section-body"><div class="tr-attendance-policy"><i data-lucide="info"></i> ' + policy + '</div><div class="tr-state"><strong>No attendance evidence</strong><p>' + esc(e.message || 'No attendance records found for this appraisal period.') + '</p></div></div></div>';
        }
        return '<div class="tr-section"><div class="tr-section-head"><h4>Attendance evidence</h4><span class="erp-chip ' + tone + '">Score ' + esc(e.attendance_evidence_score || 0) + '</span></div><div class="tr-section-body">' +
            '<div class="tr-attendance-policy"><i data-lucide="info"></i> ' + policy + '</div>' +
            '<p class="tr-assessment-help">Read-only attendance summary for this review period. Corrections belong in the Attendance workflow.</p>' +
            '<div class="tr-status-line">' +
            statusBox('Attendance %', (e.attendance_percentage || 0) + '%') +
            statusBox('Cycle weight', weight + '%') +
            statusBox('Present / working', (e.present_days || 0) + ' / ' + (e.working_days || 0)) +
            statusBox('Late / absent', (e.late_days || 0) + ' / ' + (e.absent_days || 0)) +
            statusBox('Missed / manual', (e.missed_punch_days || 0) + ' / ' + (e.manual_days || 0)) +
            statusBox('Risk status', e.risk_level || 'â€”') +
            '</div></div></div>';
    }
    function buildSelfQuestionMap(sections) { var map={}; sections.forEach(function(sec){(sec.questions||[]).forEach(function(q){map[String(q.question_id)]=q;});}); return map; }
    function mergeReviewSections(selfSections, managerSections) {
        var orderKeys = [], sections = Object.create(null);
        function sectionKey(sec) { return sec.section_id != null ? ('id:' + sec.section_id) : (sec.section_key || ('name:' + String(sec.section_name || 'General').trim().toLowerCase())); }
        function orderOf(sec) { var n = parseInt(sec.section_order, 10); return isFinite(n) ? n : 999; }
        function ensure(sec) {
            var key = sectionKey(sec);
            if (!sections[key]) {
                sections[key] = {
                    section_id: sec.section_id,
                    section_name: sec.section_name || 'General',
                    section_order: orderOf(sec),
                    items: [],
                    map: Object.create(null)
                };
                orderKeys.push(key);
            } else {
                sections[key].section_order = Math.min(sections[key].section_order, orderOf(sec));
            }
            return sections[key];
        }
        function questionOrderOf(q) { var n = parseInt(q.sort_order, 10); return isFinite(n) ? n : 999; }
        function add(list, side) {
            (list || []).forEach(function (sec) {
                var target = ensure(sec);
                (sec.questions || []).forEach(function (q) {
                    var id = q.question_id != null ? String(q.question_id) : '';
                    if (!id) return;
                    if (!target.map[id]) {
                        target.map[id] = {
                            question_id: q.question_id,
                            employee: null,
                            manager: null,
                            base: q,
                            sort_order: questionOrderOf(q)
                        };
                        target.items.push(target.map[id]);
                    } else {
                        target.map[id].sort_order = Math.min(target.map[id].sort_order, questionOrderOf(q));
                    }
                    target.map[id][side] = q;
                    if (side === 'manager') target.map[id].base = q;
                });
            });
        }
        add(selfSections, 'employee');
        add(managerSections, 'manager');
        return orderKeys.map(function (key) { return sections[key]; })
            .filter(function (sec) { return sec.items.length > 0; })
            .map(function (sec) {
                sec.items.sort(function (a, b) {
                    if (a.sort_order !== b.sort_order) return a.sort_order - b.sort_order;
                    return String(a.question_id).localeCompare(String(b.question_id));
                });
                sec._firstQuestionOrder = sec.items.length ? sec.items[0].sort_order : 999;
                return sec;
            })
            .sort(function (a, b) {
                if (a.section_order !== b.section_order) return a.section_order - b.section_order;
                if (a._firstQuestionOrder !== b._firstQuestionOrder) return a._firstQuestionOrder - b._firstQuestionOrder;
                return String(a.section_name).localeCompare(String(b.section_name));
            });
    }
    function countEvidence(sections) { var count=0; sections.forEach(function(sec){(sec.questions||[]).forEach(function(q){var files=q.evidence_files||asObj((q.answer||{}).answer_json).evidence_files||[];count+=files.length;});});return count; }
    function sectionStats(section) { var total=0,answered=0,requiredMissing=0,weight=section.total_weight||0;(section.questions||[]).forEach(function(q){total++;if(q.is_answered)answered++;if(q.is_required&&!q.is_answered)requiredMissing++;});return {total:total,answered:answered,requiredMissing:requiredMissing,weight:weight}; }
    function managerProgress(sections) { var total=0,answered=0,requiredMissing=0;sections.forEach(function(sec){var x=sectionStats(sec);total+=x.total;answered+=x.answered;requiredMissing+=x.requiredMissing;});return {total:total,answered:answered,requiredMissing:requiredMissing}; }
    function renderMergedSections(sections, canEdit, scale) {
        if (!sections.length) return '<div class="tr-state"><strong>No template questions configured</strong><p>This template has no review questions. You can still provide an overall manager assessment if permitted.</p></div>';
        var sequence = 0;
        return sections.filter(function (section) { return section.items && section.items.length > 0; }).map(function (section) {
            var managerQuestions = section.items.filter(function (item) { return !!item.manager; });
            var stats = {
                total: managerQuestions.length,
                answered: managerQuestions.filter(function (i) { return i.manager && i.manager.is_answered; }).length,
                requiredMissing: managerQuestions.filter(function (i) { return i.manager && i.manager.is_required && !i.manager.is_answered; }).length
            };
            var chipText = stats.total
                ? esc(stats.answered + ' / ' + stats.total + ' complete')
                : esc(section.items.length + ' question' + (section.items.length === 1 ? '' : 's'));
            var itemsHtml = section.items.map(function (item) {
                sequence++;
                try {
                    return renderQuestionComparison(item, sequence, canEdit, scale);
                } catch (err) {
                    var q = item.base || item.manager || item.employee || {};
                    return '<div class="tr-question tr-question-error"><div class="tr-section-head"><h4>' + esc(section.section_name || 'General') + '</h4></div><div class="tr-question-text">' + esc(q.question_text || 'Question') + '</div><div class="tr-banner waiting"><strong>Could not render this question</strong><p>' + esc(err && err.message ? err.message : 'Unexpected render error.') + '</p></div></div>';
                }
            }).join('');
            return '<div class="tr-section"><div class="tr-section-head"><h4>' + esc(section.section_name || 'General') + '</h4><span class="erp-chip purple">' + chipText + '</span></div><div class="tr-section-body">' + itemsHtml + '</div></div>';
        }).join('');
    }
    function renderQuestionComparison(item, num, canEdit, scale) {
        var q = item.base || item.manager || item.employee || {}, selfQ = item.employee, managerQ = item.manager;
        var mode = managerQ && selfQ ? 'shared' : (managerQ ? 'manager' : 'employee');
        var meta = q.meta || {}, help = meta.help_text || meta.rating_guidance || '';
        var required = managerQ && parseInt(managerQ.is_required || 0, 10) ? 'Required manager response' : (selfQ && parseInt(selfQ.is_required || 0, 10) ? 'Required employee response' : 'Optional');
        var missingRequired = !!(managerQ && parseInt(managerQ.is_required || 0, 10) && !managerQ.is_answered);
        var cols = '';
        if (mode === 'employee') cols = '<div class="tr-compare-col"><span class="tr-compare-label">Employee response</span>' + renderEmployeeAnswer(selfQ, scale, true) + '</div>';
        else if (mode === 'manager') cols = '<div class="tr-compare-col"><span class="tr-compare-label">Manager response required</span>' + renderManagerAnswer(managerQ, null, canEdit, scale) + '</div>';
        else cols = '<div class="tr-compare-col"><span class="tr-compare-label">Employee</span>' + renderEmployeeAnswer(selfQ, scale, false) + '</div><div class="tr-compare-col"><span class="tr-compare-label">Manager</span>' + renderManagerAnswer(managerQ, selfQ, canEdit, scale) + '</div>';
        return '<div class="tr-question audience-' + mode + (missingRequired ? ' required-missing' : '') + '"><div class="tr-question-top"><div class="tr-question-main"><span class="tr-q-num">' + esc(num) + '</span><div><div class="tr-question-text">' + esc(q.question_text || '') + '</div><div class="tr-question-meta"><span class="tr-audience-chip">' + esc(mode === 'shared' ? 'Employee + Manager' : (mode === 'manager' ? 'Manager only' : 'Employee only')) + '</span> Â· ' + esc(q.question_type_label || '') + ' Â· ' + esc(q.weight_pct || 0) + '% weight Â· ' + esc(required) + (help ? ' Â· ' + esc(help) : '') + '</div></div></div>' + (missingRequired ? '<span class="tr-question-required"><span class="erp-chip orange">Response required</span></span>' : '') + '</div><div class="tr-compare ' + (mode === 'shared' ? '' : 'single') + '">' + cols + '</div></div>';
    }

    function managerQuestionGroup(q) {
        var type = String(q && q.question_type || 'text').toLowerCase();
        if (['rating_5','rating_10','competency','behavior','leadership','manager_only','hr_only'].indexOf(type) !== -1) return 'rating';
        if (type === 'yes_no') return 'yes_no';
        if (type === 'dropdown') return 'dropdown';
        if (type === 'kra' || type === 'goal') return 'goal';
        if (type === 'numeric') return 'numeric';
        if (type === 'evidence') return 'evidence';
        if (type === 'attendance') return 'attendance';
        return 'text';
    }
    function renderEmployeeAnswer(q, scale, employeeOnly) {
        if (!q) return employeeOnly ? '<div class="tr-readonly">No employee response recorded.</div>' : '<div class="tr-readonly">No employee response.</div>';
        var a = q.answer || {}, aj = asObj(a.answer_json), meta = q.meta || {}, group = managerQuestionGroup(q), html = '';
        if (group === 'rating' || group === 'goal') {
            if (a.rating_value != null) html += '<div class="tr-rating-value">' + esc(ratingDisplay(scale || {}, a.rating_value)) + '</div>';
        }
        if (group === 'yes_no' || group === 'dropdown') {
            if (a.answer_text) html += '<div class="tr-readonly">' + esc(a.answer_text) + '</div>';
            if (aj.note) html += '<div class="tr-readonly">Note: ' + esc(aj.note) + '</div>';
        } else if (group === 'goal' || group === 'numeric') {
            html += '<div class="tr-kra-grid">' +
                detailCard(meta.target_label || 'Target', aj.target_value || meta.target_value || 'â€”') +
                detailCard('Actual' + (meta.measurement_unit ? ' (' + meta.measurement_unit + ')' : ''), aj.actual_value || 'â€”') +
                detailCard('Outcome note', aj.variance_note || a.answer_text || 'â€”') +
                '</div>';
            if (a.answer_text && aj.variance_note) html += '<div class="tr-readonly">' + esc(a.answer_text) + '</div>';
        } else if (group === 'attendance') {
            html += '<div class="tr-readonly">' + esc(a.answer_text || 'No attendance explanation provided.') + '</div>';
        } else if (a.answer_text) {
            html += '<div class="tr-readonly">' + esc(a.answer_text) + '</div>';
        }
        if (!html.trim()) html = '<div class="tr-readonly">No answer provided.</div>';
        html += evidenceList(q);
        return html;
    }
    function evidenceList(q) {
        var a = q.answer || {};
        var aj = asObj(a.answer_json);
        var files = q.evidence_files || aj.evidence_files || [];
        if (!files.length) return '';
        return '<div class="tr-file-list">' + files.map(function (f) {
            var url = fileUrl(f.file_url || f.download_url || '');
            if (!url) return '';
            var fname = f.original_name || f.stored_name || 'Evidence file';
            return '<div class="tr-file-link"><span title="' + esc(fname) + '"><i data-lucide="paperclip"></i> ' + esc(fname) + '<small>' + esc(f.size_label || f.mime_type || '') + '</small></span><span><a href="' + esc(url) + '" target="_blank" rel="noopener noreferrer">View</a> Â· <a href="' + esc(url) + '" download>Download</a></span></div>';
        }).join('') + '</div>';
    }
    function renderManagerAnswer(q, selfQ, canEdit, scale) {
        if (!canEdit) return renderManagerReadonly(q);
        var a = q.answer || {}, meta = q.meta || {}, group = managerQuestionGroup(q);
        if (group === 'rating' || group === 'goal') {
            if (!ratingScaleUsable(scale)) {
                var prefixBlocked = '';
                if (group === 'goal') {
                    prefixBlocked = '<div class="tr-kra-grid">' +
                        detailCard(meta.target_label || 'Target', asObj(a.answer_json).target_value || meta.target_value || 'â€”') +
                        detailCard('Employee actual', asObj(((selfQ || {}).answer || {}).answer_json).actual_value || 'â€”') +
                        detailCard('Measurement', meta.measurement_unit || 'Not set') +
                        '</div>';
                }
                return prefixBlocked + ratingScaleBlockNote(scale);
            }
            var max = parseInt(scale.max, 10);
            var prefix = '';
            if (group === 'goal') {
                prefix = '<div class="tr-kra-grid">' +
                    detailCard(meta.target_label || 'Target', asObj(a.answer_json).target_value || meta.target_value || 'â€”') +
                    detailCard('Employee actual', asObj(((selfQ || {}).answer || {}).answer_json).actual_value || 'â€”') +
                    detailCard('Measurement', meta.measurement_unit || 'Not set') +
                    '</div>';
            }
            return prefix + ratingSegments('tr-rating-' + q.question_id, max, a.rating_value, 'data-tr-answer-rating', q.question_id, false, scale) +
                '<label class="erp-field"><span>Manager comment</span><textarea class="tr-textarea" data-tr-answer-text="' + esc(q.question_id) + '" placeholder="Manager evidence or commentsâ€¦">' + esc(a.answer_text || '') + '</textarea></label>';
        }
        if (group === 'yes_no') {
            return yesNoSegments('tr-yn-' + q.question_id, a.answer_text, q.question_id, false, meta.yes_label || 'Yes', meta.no_label || 'No') +
                '<label class="erp-field"><span>Optional note</span><textarea class="tr-textarea" data-tr-answer-json-key="note" data-tr-answer-json-id="' + esc(q.question_id) + '" placeholder="Optional noteâ€¦">' + esc(asObj(a.answer_json).note || '') + '</textarea></label>';
        }
        if (group === 'dropdown') {
            var opts = '<option value="">' + esc(meta.dropdown_placeholder || 'Select option') + '</option>';
            (q.options || []).forEach(function (opt) { opts += '<option value="' + esc(opt) + '" ' + selected(a.answer_text, opt) + '>' + esc(opt) + '</option>'; });
            return '<label class="erp-field"><span>Manager selection</span><select class="tr-select" data-tr-answer-text="' + esc(q.question_id) + '">' + opts + '</select></label>' +
                '<label class="erp-field"><span>Optional note</span><textarea class="tr-textarea" data-tr-answer-json-key="note" data-tr-answer-json-id="' + esc(q.question_id) + '" placeholder="Optional noteâ€¦">' + esc(asObj(a.answer_json).note || '') + '</textarea></label>';
        }
        if (group === 'numeric') {
            var ajNum = asObj(a.answer_json);
            return '<div class="tr-kra-grid">' +
                detailCard(meta.target_label || 'Target', meta.target_value || ajNum.target_value || 'â€”') +
                detailCard('Employee actual', (asObj(((selfQ || {}).answer || {}).answer_json).actual_value || 'â€”') + (meta.measurement_unit ? ' ' + meta.measurement_unit : '')) +
                detailCard('Comparison', label(meta.numeric_comparison || 'higher_better')) +
                '</div>' +
                '<label class="erp-field"><span>Manager verified actual</span><input class="tr-input" inputmode="decimal" data-tr-answer-json-key="actual_value" data-tr-answer-json-id="' + esc(q.question_id) + '" value="' + esc(ajNum.actual_value || '') + '" placeholder="Enter verified actual"></label>' +
                '<label class="erp-field"><span>Manager comment</span><textarea class="tr-textarea" data-tr-answer-text="' + esc(q.question_id) + '" placeholder="Explain variance, quality, or verification contextâ€¦">' + esc(a.answer_text || '') + '</textarea></label>';
        }
        if (group === 'evidence') {
            return '<label class="erp-field"><span>Manager evidence assessment</span><textarea class="tr-textarea" data-tr-answer-text="' + esc(q.question_id) + '" placeholder="Comment on the evidence providedâ€¦">' + esc(a.answer_text || '') + '</textarea></label>';
        }
        if (group === 'attendance') {
            return '<label class="erp-field"><span>Manager attendance context</span><textarea class="tr-textarea" data-tr-answer-text="' + esc(q.question_id) + '" placeholder="Add attendance context or verified exception notesâ€¦">' + esc(a.answer_text || '') + '</textarea></label>';
        }
        var maxLength = parseInt(meta.max_length || 2000, 10) || 2000;
        if (meta.response_mode === 'short') {
            return '<label class="erp-field"><span>Manager response</span><input class="tr-input" maxlength="' + esc(maxLength) + '" data-tr-answer-text="' + esc(q.question_id) + '" value="' + esc(a.answer_text || '') + '" placeholder="Short response"></label>';
        }
        return '<label class="erp-field"><span>Manager response</span><textarea class="tr-textarea" maxlength="' + esc(maxLength) + '" data-tr-answer-text="' + esc(q.question_id) + '" placeholder="Manager responseâ€¦">' + esc(a.answer_text || '') + '</textarea></label>';
    }
    function renderManagerReadonly(q) {
        var a = q.answer || {}, aj = asObj(a.answer_json), meta = q.meta || {}, group = managerQuestionGroup(q), parts = [];
        if (a.rating_value != null) parts.push('Rating: ' + a.rating_value);
        if (group === 'numeric' && aj.actual_value) parts.push('Actual: ' + aj.actual_value + (meta.measurement_unit ? ' ' + meta.measurement_unit : ''));
        if (a.answer_text) parts.push(a.answer_text);
        if (aj.note) parts.push('Note: ' + aj.note);
        return '<div class="tr-readonly">' + esc(parts.length ? parts.join(' Â· ') : 'No manager answer yet.') + '</div>';
    }
    function scaleAnchor(scale, value){var list=(scale&&scale.anchors)||[];for(var i=0;i<list.length;i++){if(String(list[i].value)===String(value))return list[i];}var labels=(scale&&scale.labels)||{};return {value:value,label:labels[String(value)]||('Rating '+value),description:''};}
    function ratingDisplay(scale,value){if(value==null||value==='')return 'Not rated';var a=scaleAnchor(scale,value);return String(value)+' â€” '+String(a.label||('Rating '+value));}
    function ratingScaleUsable(scale){scale=scale||{};if(scale.valid===false||scale.error)return false;var min=parseInt(scale.min,10),max=parseInt(scale.max,10);return isFinite(min)&&isFinite(max)&&max>min&&max<=10;}
    function ratingScaleBlockNote(scale){return '<div class="tr-state"><strong>Rating scale unavailable</strong><p>'+esc((scale&&scale.error)||'This published cycle has no usable frozen rating scale. Manager rating input is blocked until HR repairs the cycle scale.')+'</p></div>';}
    function scaleGuideHtml(scale) {
        if (!ratingScaleUsable(scale)) return '';
        var min = parseInt(scale.min, 10), max = parseInt(scale.max, 10), ranges = [], i;
        function isGeneric(label, value) {
            return !label || /^rating\s*\d+$/i.test(String(label)) || String(label) === String(value);
        }
        // Prefer meaningful anchors (skip filler "Rating N"); expand description ranges when present.
        for (i = min; i <= max; i++) {
            var a = scaleAnchor(scale, i), label = String(a.label || ''), desc = String(a.description || '').trim();
            if (isGeneric(label, i) && !desc) continue;
            var from = i, to = i;
            var m = desc.match(/^(\d+)\s*[-â€“]\s*(\d+)$/);
            if (m) {
                from = parseInt(m[1], 10);
                to = parseInt(m[2], 10);
                i = Math.max(i, to);
            } else {
                // Merge consecutive identical non-generic labels.
                while (i + 1 <= max) {
                    var next = scaleAnchor(scale, i + 1);
                    if (String(next.label || '') !== label || isGeneric(next.label, i + 1)) break;
                    i++;
                    to = i;
                }
            }
            if (!isGeneric(label, from)) ranges.push({ from: from, to: to, label: label });
        }
        if (!ranges.length) {
            var start = min, currentLabel = scaleAnchor(scale, min).label || '';
            for (i = min + 1; i <= max + 1; i++) {
                var lab = i <= max ? (scaleAnchor(scale, i).label || '') : null;
                if (i > max || lab !== currentLabel) {
                    ranges.push({ from: start, to: i - 1, label: currentLabel || ('Rating ' + start) });
                    start = i;
                    currentLabel = lab || '';
                }
            }
        }
        if (!ranges.length) return '';
        return '<details class="tr-scale-guide"><summary>Scale guide</summary><ul>' + ranges.map(function (r) {
            var rangeText = r.from === r.to ? String(r.from) : (r.from + 'â€“' + r.to);
            return '<li>' + esc(rangeText + '   ' + r.label) + '</li>';
        }).join('') + '</ul></details>';
    }
    function ratingSelectedHtml(scale, value) {
        return '<p class="tr-rating-selected">Selected: ' + esc(value != null && value !== '' ? ratingDisplay(scale, value) : 'Not rated') + '</p>';
    }
    function ratingSegments(name, max, value, attr, qid, locked, scale) {
        if (!ratingScaleUsable(scale) && !(isFinite(max) && max > 0)) return ratingScaleBlockNote(scale);
        var html = '<fieldset class="tr-rating-group"><legend>Rating</legend>';
        for (var i = parseInt((scale || {}).min || 1, 10); i <= max; i++) {
            var checked = selected(value, String(i)) === 'selected' ? ' checked' : '';
            html += '<label class="tr-rating-opt"><input type="radio" name="' + esc(name) + '" value="' + i + '" ' + attr + '="' + esc(qid) + '"' + checked + (locked ? ' disabled' : '') + '><span>' + i + '</span></label>';
        }
        return html + '</fieldset>' + ratingSelectedHtml(scale || {}, value) + scaleGuideHtml(scale || {});
    }
    function overallRatingSegments(scale, value) {
        if (!ratingScaleUsable(scale)) return ratingScaleBlockNote(scale);
        var max = parseInt(scale.max, 10), min = parseInt(scale.min, 10), html = '<fieldset class="tr-rating-group"><legend>Manager overall rating</legend>';
        for (var i = min; i <= max; i++) {
            var checked = selected(value, String(i)) === 'selected' ? ' checked' : '';
            html += '<label class="tr-rating-opt"><input type="radio" name="tr-overall-rating" value="' + i + '" data-tr-field="overall_rating"' + checked + '><span>' + i + '</span></label>';
        }
        return html + '</fieldset>' + ratingSelectedHtml(scale, value) + scaleGuideHtml(scale);
    }
    function yesNoSegments(name, value, qid, locked, yesLabel, noLabel) {
        yesLabel = yesLabel || 'Yes'; noLabel = noLabel || 'No';
        var html = '<fieldset class="tr-segment-group"><legend>Choose one</legend>';
        [yesLabel, noLabel].forEach(function (option) {
            var checked = String(value || '') === String(option) ? ' checked' : '';
            html += '<label class="tr-segment-opt"><input type="radio" name="' + esc(name) + '" value="' + esc(option) + '" data-tr-answer-text="' + esc(qid) + '"' + checked + (locked ? ' disabled' : '') + '><span>' + esc(option) + '</span></label>';
        });
        return html + '</fieldset>';
    }
    function renderOverallAssessment(detail, manager, rec, questionAvg, canEdit) {
        var scale = detail.rating_scale || {};
        var scaleOk = ratingScaleUsable(scale);
        var locked = !canEdit || !scaleOk;
        var ratingControl = (canEdit && scaleOk)
            ? overallRatingSegments(scale, manager.overall_rating)
            : (!scaleOk
                ? ratingScaleBlockNote(scale)
                : '<div class="tr-readonly">' + esc(manager.overall_rating != null ? ratingDisplay(scale, manager.overall_rating) : 'Not rated') + '</div>');
        return '<section class="tr-assessment" aria-label="Manager overall assessment">' +
            '<h4>Manager overall assessment</h4>' +
            '<p class="tr-assessment-help">Official manager score for approval and calibration. Per-question ratings are supporting evidence. Question average reference: <strong>' + esc(questionAvg) + '</strong></p>' +
            '<div><span class="tr-compare-label">Manager overall rating</span>' + ratingControl + '</div>' +
            '<div class="tr-summary-grid">' +
            fieldTextarea('Key strengths', 'strengths', manager.strengths, locked) +
            fieldTextarea('Improvement concerns', 'improvement_areas', manager.improvement_areas, locked) +
            fieldTextarea('Overall manager comments', 'comments', manager.comments, locked) +
            '</div></section>';
    }
    function fieldTextarea(label, field, value, locked) {
        return '<label class="erp-field"><span>' + esc(label) + '</span><textarea class="tr-textarea" data-tr-field="' + esc(field) + '" ' + (locked ? 'disabled' : '') + ' placeholder="' + esc(label) + 'â€¦">' + esc(value || '') + '</textarea></label>';
    }
    function renderRecommendations(manager, rec, canEdit) {
        var locked = !canEdit;
        var dis = locked ? 'disabled' : '';
        return '<section class="tr-assessment" aria-label="Recommendations">' +
            '<h4>Recommendations</h4>' +
            '<div class="tr-rec-groups">' +
            '<div class="tr-rec-group"><h5>Career action</h5><label class="erp-field"><span>Promotion recommendation</span><select class="tr-select" data-tr-recommendation="promotion" ' + dis + '><option value="none">No recommendation</option><option value="recommended" ' + selected(rec.promotion, 'recommended') + '>Recommended</option><option value="defer" ' + selected(rec.promotion, 'defer') + '>Defer</option></select></label></div>' +
            '<div class="tr-rec-group"><h5>Compensation action</h5><label class="erp-field"><span>Increment / hike band</span><input class="tr-input" data-tr-recommendation="hike_band" value="' + esc(rec.hike_band || '') + '" placeholder="Example: 8â€“10%" ' + dis + '></label></div>' +
            '<div class="tr-rec-group"><h5>Corrective action</h5><label class="erp-field"><span>PIP recommendation</span><select class="tr-select" data-tr-recommendation="pip" ' + dis + '><option value="none">No PIP</option><option value="recommended" ' + selected(rec.pip, 'recommended') + '>Recommend PIP</option></select></label></div>' +
            '</div></section>';
    }
    function handleDraftChange(event) {
        if (!state.selectedId || !event.target.closest('[data-tr-answer-rating],[data-tr-answer-text],[data-tr-answer-note],[data-tr-answer-json-key],[data-tr-field],[data-tr-recommendation]')) return;
        var firstChange = !state.dirty[state.selectedId];
        state.dirty[state.selectedId] = true;
        state.drafts[state.selectedId] = collectPayload();
        updateDirtyIndicator();
        if (firstChange) renderQueueOnly();
    }
    function saveLocalDraft() {
        if (!state.selectedId || !els.detail || !els.detail.querySelector('[data-tr-field],[data-tr-answer-rating],[data-tr-answer-text],[data-tr-answer-json-key],[data-tr-recommendation]')) return;
        state.drafts[state.selectedId] = collectPayload();
    }
    function restoreLocalDraft() {
        var draft = state.drafts[state.selectedId];
        if (!draft || !els.detail) { updateDirtyIndicator(); return; }
        Object.keys(draft.answers || {}).forEach(function (id) {
            var answer = draft.answers[id] || {};
            if (answer.rating_value != null) {
                var rating = els.detail.querySelector('[data-tr-answer-rating="' + cssAttr(id) + '"][value="' + cssAttr(answer.rating_value) + '"]');
                if (rating) rating.checked = true;
            }
            var textEl = els.detail.querySelector('[data-tr-answer-text="' + cssAttr(id) + '"]');
            if (textEl) {
                if (textEl.type === 'radio') {
                    var selectedText = els.detail.querySelector('[data-tr-answer-text="' + cssAttr(id) + '"][value="' + cssAttr(answer.answer_text || '') + '"]');
                    if (selectedText) selectedText.checked = true;
                } else {
                    textEl.value = answer.answer_text || '';
                }
            }
            var noteEl = els.detail.querySelector('[data-tr-answer-note="' + cssAttr(id) + '"]');
            if (noteEl) noteEl.value = (asObj(answer.answer_json).note || '');
            els.detail.querySelectorAll('[data-tr-answer-json-id="' + cssAttr(id) + '"]').forEach(function (jsonEl) {
                var key = jsonEl.getAttribute('data-tr-answer-json-key');
                if (key) jsonEl.value = (asObj(answer.answer_json)[key] || '');
            });
        });
        Object.keys(draft).forEach(function (key) {
            if (key === 'answers' || key === 'recommendation' || key === 'assignment_id') return;
            var field = els.detail.querySelector('[data-tr-field="' + cssAttr(key) + '"]');
            if (!field) return;
            if (field.type === 'radio') {
                var radio = els.detail.querySelector('[data-tr-field="' + cssAttr(key) + '"][value="' + cssAttr(draft[key]) + '"]');
                if (radio) radio.checked = true;
            } else {
                field.value = draft[key] == null ? '' : draft[key];
            }
        });
        Object.keys(draft.recommendation || {}).forEach(function (key) {
            var field = els.detail.querySelector('[data-tr-recommendation="' + cssAttr(key) + '"]');
            if (field) field.value = draft.recommendation[key] == null ? '' : draft.recommendation[key];
        });
        updateDirtyIndicator();
    }
    function updateDirtyIndicator() {
        var indicator = page.querySelector('[data-tr-dirty-indicator]');
        if (indicator) indicator.hidden = !state.dirty[state.selectedId];
    }
    function cssAttr(value) {
        return String(value == null ? '' : value).replace(/\\/g, '\\\\').replace(/"/g, '\\"');
    }
    function collectPayload() {
        var payload = { assignment_id: state.selectedId, answers: {}, recommendation: {} };
        page.querySelectorAll('[data-tr-answer-rating]').forEach(function (el) {
            if (!el.checked) return;
            var id = el.getAttribute('data-tr-answer-rating');
            payload.answers[id] = payload.answers[id] || {};
            payload.answers[id].rating_value = el.value;
        });
        page.querySelectorAll('[data-tr-answer-text]').forEach(function (el) {
            if (el.type === 'radio' && !el.checked) return;
            var id = el.getAttribute('data-tr-answer-text');
            payload.answers[id] = payload.answers[id] || {};
            payload.answers[id].answer_text = el.value;
        });
        page.querySelectorAll('[data-tr-answer-note]').forEach(function (el) {
            var id = el.getAttribute('data-tr-answer-note');
            payload.answers[id] = payload.answers[id] || {};
            payload.answers[id].answer_json = asObj(payload.answers[id].answer_json);
            payload.answers[id].answer_json.note = el.value;
        });
        page.querySelectorAll('[data-tr-answer-json-key]').forEach(function (el) {
            var id = el.getAttribute('data-tr-answer-json-id');
            var key = el.getAttribute('data-tr-answer-json-key');
            if (!id || !key) return;
            payload.answers[id] = payload.answers[id] || {};
            payload.answers[id].answer_json = asObj(payload.answers[id].answer_json);
            payload.answers[id].answer_json[key] = el.value;
        });
        page.querySelectorAll('[data-tr-field]').forEach(function (el) {
            if (el.type === 'radio' && !el.checked) return;
            payload[el.getAttribute('data-tr-field')] = el.value;
        });
        page.querySelectorAll('[data-tr-recommendation]').forEach(function (el) {
            payload.recommendation[el.getAttribute('data-tr-recommendation')] = el.value;
        });
        return payload;
    }
    function submitAction(action) {
        if (!state.selectedId) { showToast('Select a team review first.', true); return; }
        if (state.busy) return;
        if (action === 'goto-missing') { gotoMissingQuestion(); return; }
        if (action === 'send-back') { openSendBackModal(); return; }
        if (action === 'submit') { openSubmitModal(); return; }
        postAction('save', collectPayload());
    }
    function gotoMissingQuestion() {
        if (!els.detail) return;
        var target = els.detail.querySelector('.tr-question.required-missing');
        if (!target) return;
        target.scrollIntoView({ behavior: 'smooth', block: 'center' });
        var input = target.querySelector('input:not([type="hidden"]), textarea, select');
        if (input) setTimeout(function () { input.focus({ preventScroll: true }); }, 350);
    }
    function openSendBackModal() {
        if (!els.sendBackModal) return;
        var detail = (state.data && state.data.selected_assignment) || {};
        if (els.sendBackSub) els.sendBackSub.textContent = (detail.employee_name || 'Employee') + ' Â· ' + (detail.cycle_name || 'Cycle');
        if (els.sendBackReason) els.sendBackReason.value = '';
        if (els.sendBackNote) els.sendBackNote.value = '';
        state.lastFocus = document.activeElement;
        els.sendBackModal.hidden = false;
        setTimeout(function () { if (els.sendBackReason) els.sendBackReason.focus(); }, 50);
        icons();
    }
    function closeSendBackModal() {
        if (!els.sendBackModal) return;
        els.sendBackModal.hidden = true;
        if (state.lastFocus && state.lastFocus.focus) state.lastFocus.focus();
    }
    function submitSendBackModal() {
        var reason = String((els.sendBackReason && els.sendBackReason.value) || '').trim();
        if (reason.length < 10) { showToast('Enter a clear send-back reason with at least 10 characters.', true); return; }
        var payload = collectPayload();
        payload.reason = reason;
        payload.send_back_to = 'employee';
        payload.supporting_note = String((els.sendBackNote && els.sendBackNote.value) || '').trim();
        closeSendBackModal();
        postAction('send-back', payload);
    }
    function openSubmitModal() {
        if (!els.submitModal) return;
        var detail = (state.data && state.data.selected_assignment) || {};
        var payload = collectPayload();
        var progress = managerProgress(detail.manager_sections || []);
        if (els.submitSub) els.submitSub.textContent = (detail.employee_name || 'Employee') + ' Â· ' + (detail.cycle_name || 'Cycle');
        var warn = progress.requiredMissing > 0 ? '<div class="tr-modal-warn">' + esc(progress.requiredMissing) + ' required manager answer(s) are still missing. Submission may be rejected by the server.</div>' : '';
        var rec = payload.recommendation || {};
        if (els.submitBody) {
            els.submitBody.innerHTML = warn +
                '<div class="tr-detail-grid">' +
                detailCard('Employee', detail.employee_name) +
                detailCard('Cycle', detail.cycle_name) +
                detailCard('Manager completion', progress.answered + ' / ' + progress.total) +
                detailCard('Required remaining', progress.requiredMissing) +
                detailCard('Overall rating', payload.overall_rating || 'Not set') +
                detailCard('Promotion', rec.promotion || 'none') +
                detailCard('PIP', rec.pip || 'none') +
                detailCard('Hike band', rec.hike_band || 'â€”') +
                '</div>' +
                '<p class="tr-assessment-help">After submission, this manager review moves to the configured approval or calibration stage. You will not be able to edit manager answers unless sent back through workflow.</p>';
        }
        state.lastFocus = document.activeElement;
        els.submitModal.hidden = false;
        icons();
    }
    function closeSubmitModal() {
        if (!els.submitModal) return;
        els.submitModal.hidden = true;
        if (state.lastFocus && state.lastFocus.focus) state.lastFocus.focus();
    }
    function confirmSubmitModal() {
        var payload = collectPayload();
        if (!String(payload.overall_rating || '').trim()) {
            showToast('Manager overall rating is required before submitting.', true);
            return;
        }
        closeSubmitModal();
        postAction('submit', payload);
    }
    function postAction(action, payload) {
        var url = action === 'submit' ? endpoints.submit : (action === 'send-back' ? endpoints.sendBack : endpoints.save);
        if (!url || state.busy) return;
        setBusy(true);
        fetch(authUrl(url), {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        })
            .then(parseJson)
            .then(function (json) {
                showToast(json.message || (action === 'save' ? 'Draft saved.' : 'Saved.'));
                delete state.drafts[state.selectedId];
                delete state.dirty[state.selectedId];
                if (json.data && json.data.selected_assignment) state.data.selected_assignment = json.data.selected_assignment;
                loadData(true);
            })
            .catch(function (error) { showToast(error.message || 'Unable to complete team review action.', true); })
            .finally(function () { setBusy(false); });
    }
    function nextStageLabel(status) {
        status = String(status || '');
        if (status === 'manager_submitted') return 'HR calibration / approval';
        if (status === 'hr_calibration') return 'HR calibration';
        if (status === 'finalized') return 'final results';
        if (status === 'published') return 'published results';
        if (status === 'sent_back_to_employee') return 'employee revision';
        return 'next workflow stage';
    }
    function fileUrl(path) {
        path = String(path || '');
        if (!path || path.indexOf('http://') === 0 || path.indexOf('https://') === 0 || path.indexOf('data:') === 0) return path;
        if (path.indexOf('/') === 0 || path.indexOf('hrms/') === 0) return '/' + path.replace(/^\/+/, '');
        return '';
    }
    function statusTone(status) {
        status = String(status || '');
        if (status.indexOf('submitted') !== -1) return 'green';
        if (status.indexOf('draft') !== -1) return 'purple';
        if (status.indexOf('sent_back') !== -1 || status.indexOf('not_started') !== -1) return 'orange';
        if (status.indexOf('final') !== -1 || status.indexOf('publish') !== -1) return 'cyan';
        return 'blue';
    }
    function chipTone(status) {
        status = String(status || '');
        if (status.indexOf('submitted') !== -1 || status === 'published') return 'emerald';
        if (status.indexOf('draft') !== -1) return 'violet';
        if (status.indexOf('sent_back') !== -1 || status.indexOf('not_started') !== -1) return 'amber';
        if (status.indexOf('cancel') !== -1) return 'red';
        return 'blue';
    }
    function selected(value, expected) { return String(value == null ? '' : parseFloat(value) || value) === String(expected) ? 'selected' : ''; }
    function showToast(message, error) {
        if (!els.toast) return;
        els.toast.textContent = message || '';
        els.toast.classList.toggle('error', !!error);
        els.toast.classList.add('show');
        setTimeout(function () { els.toast.classList.remove('show'); }, 3200);
    }
    function icons() { if (window.lucide && window.lucide.createIcons) window.lucide.createIcons(); }
    function esc(v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (ch) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[ch]); }); }
})();
