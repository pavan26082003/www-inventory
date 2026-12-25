<?php
/**
 * HRMS - Admin Activity Logs
 * Dynamic audit trail powered by /hrms/admin/logs/activity/data.
 */

$endpoints = is_array($endpoints ?? null) ? $endpoints : [];
$filters = is_array($filters ?? null) ? $filters : [];
$initialModule = (string) ($filters['module'] ?? '');
$initialSearch = (string) ($filters['search'] ?? '');
$initialLimit = (int) ($filters['limit'] ?? 80);
if ($initialLimit <= 0) {
    $initialLimit = 80;
}

$endpointsJson = json_encode($endpoints, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
if ($endpointsJson === false) {
    $endpointsJson = '{}';
}
?>
<section class="erp-page activity-logs-page alm-page" data-alm-page>
    <style>
        .alm-page {
            gap: 0.875rem;
            overflow-x: clip;
        }

        .alm-page * {
            box-sizing: border-box;
        }

        .alm-hero-meta {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-top: 0.75rem;
        }

        .alm-meta-pill {
            min-height: 2rem;
            padding: 0 0.625rem;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            border-radius: var(--ems-radius-sm);
            border: 1px solid var(--ems-border-card);
            background: var(--ems-surface-soft);
            color: var(--ems-muted);
            font-size: 0.75rem;
            font-weight: 600;
        }

        .alm-kpi-icon {
            width: 2.375rem;
            height: 2.375rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: var(--ems-radius-md);
            background: var(--ems-primary-soft);
            color: var(--ems-blue);
        }

        .alm-kpi-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 0.75rem;
            align-items: center;
        }

        .alm-toolbar {
            grid-template-columns: minmax(220px, 1.3fr) minmax(150px, 0.75fr) minmax(120px, 0.45fr) auto;
        }

        .alm-workspace {
            min-height: 520px;
            max-height: min(680px, calc(100vh - 12rem));
            display: grid;
            grid-template-columns: minmax(0, 1.25fr) minmax(320px, 0.75fr);
            gap: 0.875rem;
            align-items: stretch;
        }

        .alm-panel {
            min-width: 0;
            min-height: 0;
            border: 1px solid var(--ems-border-card);
            border-radius: var(--ems-radius-md);
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .alm-panel-head {
            flex: 0 0 auto;
            padding: 0.875rem 1rem;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.75rem;
            border-bottom: 1px solid var(--ems-border-light);
        }

        .alm-panel-head h3 {
            margin: 0;
            color: var(--ems-text-deep);
            font-size: 0.875rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .alm-panel-head p {
            margin: 0.25rem 0 0;
            color: var(--ems-muted);
            font-size: 0.75rem;
            font-weight: 500;
            line-height: 1.45;
        }

        .alm-panel-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            overflow-x: hidden;
            padding: 0.875rem;
            scrollbar-width: thin;
            scrollbar-color: var(--ems-border-control-hover) transparent;
        }

        .alm-list {
            display: grid;
            gap: 0.625rem;
        }

        .alm-row {
            width: 100%;
            min-width: 0;
            padding: 0.875rem;
            border: 1px solid var(--ems-border-card);
            border-radius: var(--ems-radius-md);
            background: var(--ems-surface);
            color: var(--ems-text);
            text-align: left;
            display: grid;
            gap: 0.625rem;
            cursor: pointer;
            transition: border-color 0.15s ease, background 0.15s ease, transform 0.15s ease;
        }

        .alm-row:hover,
        .alm-row.active {
            background: var(--ems-surface-soft);
            border-color: var(--ems-border-control-hover);
        }

        .alm-row.active {
            box-shadow: inset 3px 0 0 var(--ems-blue);
        }

        .alm-row-top,
        .alm-row-bottom,
        .alm-detail-line {
            min-width: 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }

        .alm-row-title {
            min-width: 0;
            display: grid;
            gap: 0.25rem;
        }

        .alm-row-title strong,
        .alm-detail-title strong {
            color: var(--ems-text-deep);
            font-size: 0.8125rem;
            font-weight: 600;
            line-height: 1.25;
        }

        .alm-row-title span,
        .alm-detail-title span,
        .alm-row-bottom span,
        .alm-detail-line span {
            color: var(--ems-muted);
            font-size: 0.75rem;
            font-weight: 500;
            line-height: 1.35;
        }

        .alm-chip {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.25rem;
            min-height: 1.5rem;
            padding: 0 0.5rem;
            border-radius: 5px;
            font-size: 0.6875rem;
            font-weight: 600;
            white-space: nowrap;
            background: var(--ems-surface-soft);
            color: var(--ems-muted);
        }

        .alm-chip.green { color: var(--ems-green); background: var(--ems-green-soft); }
        .alm-chip.blue { color: var(--ems-blue); background: var(--ems-blue-soft); }
        .alm-chip.orange { color: var(--ems-orange); background: var(--ems-orange-soft); }
        .alm-chip.red { color: var(--ems-red); background: var(--ems-red-soft); }
        .alm-chip.purple { color: var(--ems-purple); background: var(--ems-purple-soft); }

        .alm-empty,
        .alm-loading,
        .alm-error {
            min-height: 12rem;
            padding: 1rem;
            border: 1px dashed var(--ems-border-control);
            border-radius: var(--ems-radius-md);
            background: var(--ems-surface-soft);
            color: var(--ems-muted);
            display: grid;
            place-items: center;
            text-align: center;
            font-size: 0.8125rem;
            font-weight: 500;
            line-height: 1.5;
        }

        .alm-error {
            color: var(--ems-red);
            background: var(--ems-red-soft);
            border-color: transparent;
        }

        .alm-detail-card {
            border: 1px solid var(--ems-border-card);
            border-radius: var(--ems-radius-md);
            background: var(--ems-surface-soft);
            padding: 0.875rem;
            display: grid;
            gap: 0.75rem;
            margin-bottom: 0.75rem;
        }

        .alm-avatar {
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 999px;
            background: var(--ems-primary-soft);
            color: var(--ems-blue);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8125rem;
            font-weight: 600;
            flex: 0 0 auto;
        }

        .alm-detail-title {
            min-width: 0;
            display: grid;
            gap: 0.2rem;
        }

        .alm-code-box {
            max-height: 12rem;
            overflow: auto;
            padding: 0.75rem;
            border: 1px solid var(--ems-border-card);
            border-radius: var(--ems-radius-sm);
            background: var(--ems-surface);
            color: var(--ems-text-soft);
            font-size: 0.75rem;
            font-weight: 500;
            line-height: 1.45;
            white-space: pre-wrap;
            word-break: break-word;
        }

        @media (max-width: 1100px) {
            .alm-workspace {
                max-height: none;
                grid-template-columns: 1fr;
            }

            .alm-panel {
                min-height: 420px;
            }
        }

        @media (max-width: 760px) {
            .alm-toolbar {
                grid-template-columns: 1fr;
            }

            .alm-row-top,
            .alm-row-bottom,
            .alm-detail-line {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>

    <section class="erp-page-hero">
        <div class="erp-page-hero-copy">
            <span class="erp-page-eyebrow">Logs & Monitoring</span>
            <h1 class="erp-page-title">Admin Activity Logs</h1>
            <p class="erp-page-desc">Audit trail for HRMS user actions, record changes, IP/device details, and sensitive activity review.</p>
            <div class="alm-hero-meta">
                <span class="alm-meta-pill"><i data-lucide="database"></i> <span data-alm-loaded-count>0</span> loaded</span>
                <span class="alm-meta-pill"><i data-lucide="clock-3"></i> Updated <span data-alm-updated>Now</span></span>
            </div>
        </div>
        <div class="erp-page-actions">
            <button type="button" class="erp-btn" data-alm-action="refresh"><i data-lucide="refresh-cw"></i> Refresh</button>
            <button type="button" class="erp-btn" data-alm-action="export"><i data-lucide="download"></i> Export CSV</button>
        </div>
    </section>

    <section class="erp-kpi-grid">
        <article class="erp-kpi">
            <div class="alm-kpi-row"><div><div class="erp-kpi-label">Total Activities</div><div class="erp-kpi-value" data-alm-kpi="total">0</div><div class="erp-kpi-note">Current filter</div></div><span class="alm-kpi-icon"><i data-lucide="scroll-text"></i></span></div>
        </article>
        <article class="erp-kpi">
            <div class="alm-kpi-row"><div><div class="erp-kpi-label">Modules</div><div class="erp-kpi-value" data-alm-kpi="modules">0</div><div class="erp-kpi-note">Touched areas</div></div><span class="alm-kpi-icon"><i data-lucide="layers"></i></span></div>
        </article>
        <article class="erp-kpi">
            <div class="alm-kpi-row"><div><div class="erp-kpi-label">Active Users</div><div class="erp-kpi-value" data-alm-kpi="users">0</div><div class="erp-kpi-note">Recent actors</div></div><span class="alm-kpi-icon"><i data-lucide="users-round"></i></span></div>
        </article>
        <article class="erp-kpi">
            <div class="alm-kpi-row"><div><div class="erp-kpi-label">Sensitive Actions</div><div class="erp-kpi-value" data-alm-kpi="sensitive">0</div><div class="erp-kpi-note">Update/delete/export</div></div><span class="alm-kpi-icon"><i data-lucide="shield-alert"></i></span></div>
        </article>
    </section>

    <section class="erp-toolbar alm-toolbar">
        <label class="erp-field">
            <span>Search</span>
            <input type="search" class="erp-input" placeholder="Search user, action, module, table..." value="<?= esc($initialSearch); ?>" data-alm-filter="search">
        </label>
        <label class="erp-field">
            <span>Module</span>
            <select class="erp-select" data-alm-filter="module">
                <option value="">All modules</option>
            </select>
        </label>
        <label class="erp-field">
            <span>Limit</span>
            <select class="erp-select" data-alm-filter="limit">
                <?php foreach ([50, 80, 120, 200] as $limit): ?>
                    <option value="<?= $limit; ?>" <?= $initialLimit === $limit ? 'selected' : ''; ?>><?= $limit; ?> rows</option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="erp-page-actions">
            <button type="button" class="erp-btn" data-alm-action="clear"><i data-lucide="x"></i> Clear</button>
            <button type="button" class="erp-btn primary" data-alm-action="apply"><i data-lucide="filter"></i> Apply</button>
        </div>
    </section>

    <section class="alm-workspace">
        <article class="alm-panel">
            <header class="alm-panel-head">
                <div>
                    <h3><i data-lucide="list-checks"></i> Activity feed</h3>
                    <p>Latest audit records from HRMS actions and backend changes.</p>
                </div>
                <span class="alm-chip blue"><span data-alm-list-count>0</span> shown</span>
            </header>
            <div class="alm-panel-body">
                <div class="alm-list" data-alm-list>
                    <div class="alm-loading">Loading activity logs...</div>
                </div>
            </div>
        </article>

        <aside class="alm-panel">
            <header class="alm-panel-head">
                <div>
                    <h3><i data-lucide="file-search"></i> Selected activity</h3>
                    <p>View old/new values, IP address, and user agent.</p>
                </div>
            </header>
            <div class="alm-panel-body" data-alm-detail>
                <div class="alm-empty">Select an activity record to inspect details.</div>
            </div>
        </aside>
    </section>

    <script>
        (function () {
            const root = document.currentScript.closest('[data-alm-page]');
            if (!root) return;

            const endpoints = <?= $endpointsJson; ?> || {};
            const state = { rows: [], selectedId: null, loading: false };
            const filters = {
                search: root.querySelector('[data-alm-filter="search"]'),
                module: root.querySelector('[data-alm-filter="module"]'),
                limit: root.querySelector('[data-alm-filter="limit"]')
            };
            const list = root.querySelector('[data-alm-list]');
            const detail = root.querySelector('[data-alm-detail]');

            function withAuth(url, params) {
                const next = new URL(url, window.location.origin);
                const current = new URLSearchParams(window.location.search || '');
                current.forEach(function (value, key) {
                    if ((key === 'user_id' || key === 'appuser') && !next.searchParams.has(key)) next.searchParams.set(key, value);
                });
                Object.keys(params || {}).forEach(function (key) {
                    const value = params[key];
                    if (value !== undefined && value !== null && value !== '') next.searchParams.set(key, value);
                });
                return next.toString();
            }

            function collectFilters() {
                return {
                    search: filters.search ? filters.search.value.trim() : '',
                    module: filters.module ? filters.module.value : '',
                    limit: filters.limit ? filters.limit.value : '80'
                };
            }

            async function fetchActivityData() {
                if (!endpoints.data || state.loading) return;
                state.loading = true;
                renderLoading();
                try {
                    const response = await fetch(withAuth(endpoints.data, collectFilters()), {
                        method: 'GET',
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                    });
                    const json = await response.json();
                    if (!response.ok || !json.success) throw new Error(json.message || 'Unable to load activity logs.');
                    const data = json.data || {};
                    state.rows = data.activity_logs || data.activityLogs || [];
                    hydrateModuleFilter(data.filter_options || {});
                    updateKpis(state.rows, data);
                    renderList();
                    root.querySelector('[data-alm-updated]').textContent = data.generated_label || new Date().toLocaleTimeString();
                    if (state.rows.length) selectRow(getRowId(state.rows[0]), false);
                    else renderEmptyDetail();
                } catch (error) {
                    renderError(error.message || 'Unable to load activity logs.');
                    toast(error.message || 'Unable to load activity logs.', 'error');
                } finally {
                    state.loading = false;
                    refreshIcons();
                }
            }

            function hydrateModuleFilter(options) {
                if (!filters.module) return;
                const current = filters.module.value;
                const modules = options.modules || {};
                let html = '<option value="">All modules</option>';
                if (Array.isArray(modules)) {
                    modules.forEach(function (label) { html += '<option value="' + escapeHtml(label) + '">' + escapeHtml(label) + '</option>'; });
                } else {
                    Object.keys(modules).forEach(function (key) { html += '<option value="' + escapeHtml(key) + '">' + escapeHtml(modules[key]) + '</option>'; });
                }
                filters.module.innerHTML = html;
                filters.module.value = current;
            }

            function updateKpis(rows, data) {
                const modules = new Set();
                const users = new Set();
                let sensitive = 0;
                rows.forEach(function (row) {
                    if (row.module) modules.add(row.module);
                    if (row.user) users.add(row.user);
                    const text = String((row.action_key || row.action || '') + ' ' + (row.description || '')).toLowerCase();
                    if (text.indexOf('delete') !== -1 || text.indexOf('export') !== -1 || text.indexOf('update') !== -1) sensitive++;
                });
                setText('[data-alm-kpi="total"]', data.total_logs || rows.length || 0);
                setText('[data-alm-kpi="modules"]', modules.size);
                setText('[data-alm-kpi="users"]', users.size);
                setText('[data-alm-kpi="sensitive"]', sensitive);
                setText('[data-alm-loaded-count]', rows.length);
                setText('[data-alm-list-count]', rows.length);
            }

            function renderLoading() {
                if (list) list.innerHTML = '<div class="alm-loading">Loading activity logs...</div>';
            }

            function renderError(message) {
                if (list) list.innerHTML = '<div class="alm-error">' + escapeHtml(message) + '</div>';
                setText('[data-alm-list-count]', '0');
            }

            function renderList() {
                if (!list) return;
                if (!state.rows.length) {
                    list.innerHTML = '<div class="alm-empty">No activity logs found for the selected filters.</div>';
                    return;
                }
                list.innerHTML = state.rows.map(function (row) {
                    const id = getRowId(row);
                    const tone = toneForActivity(row);
                    return '<button type="button" class="alm-row" data-alm-row="' + escapeHtml(id) + '">' +
                        '<div class="alm-row-top"><div class="alm-row-title"><strong>' + escapeHtml(row.description || row.action || 'Activity') + '</strong><span>' + escapeHtml(row.user || 'System') + ' · ' + escapeHtml(row.time || '-') + '</span></div><span class="alm-chip ' + tone + '">' + escapeHtml(row.module || 'System') + '</span></div>' +
                        '<div class="alm-row-bottom"><span>' + escapeHtml(row.record_table || '') + (row.record_id ? ' #' + escapeHtml(row.record_id) : '') + '</span><span>' + escapeHtml(row.ip || '-') + '</span></div>' +
                        '</button>';
                }).join('');
                refreshIcons();
            }

            function selectRow(id, fetchRemote) {
                state.selectedId = String(id || '');
                root.querySelectorAll('[data-alm-row]').forEach(function (el) { el.classList.toggle('active', el.getAttribute('data-alm-row') === state.selectedId); });
                const row = state.rows.find(function (item) { return String(getRowId(item)) === state.selectedId; });
                if (row) renderDetail(row);
                if (fetchRemote !== false) fetchDetail(state.selectedId);
            }

            async function fetchDetail(id) {
                if (!endpoints.detail || !id) return;
                try {
                    const response = await fetch(withAuth(String(endpoints.detail).replace(/\/+$/, '') + '/' + encodeURIComponent(id), {}), {
                        method: 'GET',
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                    });
                    const json = await response.json();
                    if (!response.ok || !json.success) throw new Error(json.message || 'Unable to load activity detail.');
                    if (json.data && json.data.activity) renderDetail(json.data.activity);
                } catch (error) {
                    toast(error.message || 'Unable to load activity detail.', 'error');
                }
            }

            function renderDetail(row) {
                if (!detail) return;
                const oldText = stringify(row.old_value || {});
                const newText = stringify(row.new_value || {});
                detail.innerHTML =
                    '<div class="alm-detail-card">' +
                    '<div class="alm-detail-line"><div style="display:flex;gap:.625rem;align-items:center;min-width:0"><span class="alm-avatar">' + escapeHtml(row.avatar || initials(row.user || 'U')) + '</span><div class="alm-detail-title"><strong>' + escapeHtml(row.user || 'System') + '</strong><span>' + escapeHtml(row.role || 'HRMS User') + '</span></div></div><span class="alm-chip ' + toneForActivity(row) + '">' + escapeHtml(row.module || 'System') + '</span></div>' +
                    '<div class="alm-detail-line"><span>Action</span><strong>' + escapeHtml(row.action || '-') + '</strong></div>' +
                    '<div class="alm-detail-line"><span>Time</span><strong>' + escapeHtml(row.time || '-') + '</strong></div>' +
                    '<div class="alm-detail-line"><span>Record</span><strong>' + escapeHtml(row.record_table || '-') + (row.record_id ? ' #' + escapeHtml(row.record_id) : '') + '</strong></div>' +
                    '<div class="alm-detail-line"><span>IP address</span><strong>' + escapeHtml(row.ip || '-') + '</strong></div>' +
                    '</div>' +
                    '<div class="alm-detail-card"><h3 class="erp-card-title">Old value</h3><pre class="alm-code-box">' + escapeHtml(oldText || '{}') + '</pre></div>' +
                    '<div class="alm-detail-card"><h3 class="erp-card-title">New value</h3><pre class="alm-code-box">' + escapeHtml(newText || '{}') + '</pre></div>' +
                    '<div class="alm-detail-card"><h3 class="erp-card-title">Device / user agent</h3><div class="alm-code-box">' + escapeHtml(row.device || '-') + '</div></div>';
                refreshIcons();
            }

            function renderEmptyDetail() {
                if (detail) detail.innerHTML = '<div class="alm-empty">Select an activity record to inspect details.</div>';
            }

            function exportCsv() {
                const rows = state.rows || [];
                if (!rows.length) { toast('No activity logs available to export.', 'warning'); return; }
                const csvRows = [['ID','Time','User','Module','Action','Record','IP','Description']].concat(rows.map(function (row) {
                    return [row.id || '', row.time || '', row.user || '', row.module || '', row.action || '', (row.record_table || '') + (row.record_id ? ' #' + row.record_id : ''), row.ip || '', row.description || ''];
                }));
                const csv = csvRows.map(function (r) { return r.map(csvCell).join(','); }).join('\n');
                const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                const link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.download = 'hrms-activity-logs.csv';
                document.body.appendChild(link);
                link.click();
                link.remove();
                URL.revokeObjectURL(link.href);
            }

            function getRowId(row) {
                return row.numeric_id || String(row.id || '').replace(/\D+/g, '') || row.id || '';
            }

            function toneForActivity(row) {
                const text = String((row.action_key || row.action || '') + ' ' + (row.description || '')).toLowerCase();
                if (text.indexOf('delete') !== -1 || text.indexOf('failed') !== -1) return 'red';
                if (text.indexOf('export') !== -1) return 'orange';
                if (text.indexOf('update') !== -1 || text.indexOf('save') !== -1) return 'blue';
                if (text.indexOf('create') !== -1 || text.indexOf('approve') !== -1) return 'green';
                return 'purple';
            }

            function setText(selector, value) {
                const el = root.querySelector(selector);
                if (el) el.textContent = value;
            }

            function stringify(value) {
                if (!value || (typeof value === 'object' && !Object.keys(value).length)) return '{}';
                try { return JSON.stringify(value, null, 2); } catch (e) { return String(value); }
            }

            function csvCell(value) {
                return '"' + String(value == null ? '' : value).replace(/"/g, '""') + '"';
            }

            function initials(name) {
                return String(name || 'U').split(/\s+/).filter(Boolean).slice(0, 2).map(function (p) { return p.charAt(0).toUpperCase(); }).join('') || 'U';
            }

            function escapeHtml(value) {
                return String(value == null ? '' : value).replace(/[&<>"']/g, function (char) {
                    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char];
                });
            }

            function toast(message, type) {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === 'function') {
                    window.HRMS_ADMIN.showToast(message, type || 'info');
                }
            }

            function refreshIcons() {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.refreshIcons === 'function') window.HRMS_ADMIN.refreshIcons();
                else if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
            }

            root.addEventListener('click', function (event) {
                const row = event.target.closest('[data-alm-row]');
                if (row) { event.preventDefault(); selectRow(row.getAttribute('data-alm-row'), true); return; }
                const action = event.target.closest('[data-alm-action]');
                if (!action) return;
                event.preventDefault();
                const key = action.getAttribute('data-alm-action');
                if (key === 'refresh' || key === 'apply') fetchActivityData();
                else if (key === 'clear') { if (filters.search) filters.search.value = ''; if (filters.module) filters.module.value = ''; fetchActivityData(); }
                else if (key === 'export') exportCsv();
            });

            if (filters.search) {
                let timer = null;
                filters.search.addEventListener('input', function () {
                    clearTimeout(timer);
                    timer = setTimeout(fetchActivityData, 320);
                });
            }
            ['module','limit'].forEach(function (key) { if (filters[key]) filters[key].addEventListener('change', fetchActivityData); });

            fetchActivityData();
        })();
    </script>
</section>
