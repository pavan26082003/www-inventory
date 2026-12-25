<?php
/**
 * HRMS - Face Logs
 * Dynamic monitoring page for face recognition attendance imports.
 */

$endpoints = is_array($endpoints ?? null) ? $endpoints : [];
$filterOptions = is_array($filter_options ?? null) ? $filter_options : [];
$filters = is_array($filters ?? null) ? $filters : [];
$tablesReady = !empty($tables_ready);
$filterDate = trim((string) (($filters['date'] ?? '') ?: date('Y-m-d')));
?>

<section class="erp-page flm-page" data-flm-page>
    <style>
        .flm-page {
            color: var(--ems-text);
            overflow-x: clip;
        }

        .flm-page * {
            box-sizing: border-box;
        }

        .flm-page i[data-lucide],
        .flm-page svg {
            width: 1rem;
            height: 1rem;
            stroke-width: 2.1;
        }

        .flm-alert {
            padding: 0.875rem 1rem;
            border: 1px solid var(--ems-border-card);
            border-radius: var(--ems-radius-md);
            background: var(--ems-orange-soft, var(--ems-surface-soft));
            color: var(--ems-orange);
            font-size: 0.8125rem;
            font-weight: 500;
        }

        .flm-toolbar {
            grid-template-columns: 1.1fr 0.85fr 0.85fr 0.85fr 0.9fr auto auto;
        }

        .flm-search-wrap {
            position: relative;
        }

        .flm-search-wrap i {
            position: absolute;
            left: 0.75rem;
            top: 50%;
            color: var(--ems-muted);
            transform: translateY(-50%);
            pointer-events: none;
        }

        .flm-search-wrap .erp-input {
            padding-left: 2.25rem;
        }

        .flm-workspace {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(320px, 0.45fr);
            gap: 0.875rem;
            align-items: stretch;
            min-height: 32rem;
            max-height: 42rem;
        }

        .flm-panel {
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

        .flm-panel-head {
            flex: 0 0 auto;
            min-height: 3.875rem;
            padding: 0.875rem 1rem;
            border-bottom: 1px solid var(--ems-border-light);
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.75rem;
        }

        .flm-panel-title {
            min-width: 0;
        }

        .flm-panel-title h3 {
            margin: 0;
            color: var(--ems-text-deep);
            font-size: 0.9375rem;
            font-weight: 600;
            letter-spacing: -0.02em;
        }

        .flm-panel-title p {
            margin: 0.25rem 0 0;
            color: var(--ems-muted);
            font-size: 0.75rem;
            font-weight: 500;
            line-height: 1.45;
        }

        .flm-panel-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            overflow-x: hidden;
            padding: 0.875rem;
            scrollbar-width: thin;
            scrollbar-color: var(--ems-border-control-hover) transparent;
        }

        .flm-list {
            display: grid;
            gap: 0.625rem;
        }

        .flm-row {
            width: 100%;
            border: 1px solid var(--ems-border-card);
            border-radius: var(--ems-radius-md);
            background: var(--ems-surface);
            color: var(--ems-text);
            padding: 0.875rem;
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 0.75rem;
            text-align: left;
            transition: background 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .flm-row:hover,
        .flm-row.is-selected {
            background: var(--ems-primary-soft);
            border-color: var(--ems-border-focus);
        }

        .flm-person {
            min-width: 0;
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
        }

        .flm-avatar {
            width: 2.375rem;
            height: 2.375rem;
            flex: 0 0 auto;
            border-radius: 999px;
            display: grid;
            place-items: center;
            color: var(--ems-primary);
            background: var(--ems-primary-soft);
            font-size: 0.75rem;
            font-weight: 600;
            overflow: hidden;
        }

        .flm-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .flm-main-copy {
            min-width: 0;
        }

        .flm-main-copy strong {
            display: block;
            overflow: hidden;
            color: var(--ems-text-deep);
            font-size: 0.875rem;
            font-weight: 600;
            line-height: 1.25;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .flm-main-copy span,
        .flm-main-copy small {
            display: block;
            margin-top: 0.25rem;
            color: var(--ems-muted);
            font-size: 0.75rem;
            font-weight: 500;
            line-height: 1.35;
        }

        .flm-row-meta {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            flex-wrap: wrap;
            gap: 0.375rem;
            margin-top: 0.625rem;
        }

        .flm-row-side {
            min-width: 6.25rem;
            display: grid;
            justify-items: end;
            gap: 0.5rem;
        }

        .flm-confidence {
            width: 6.25rem;
            display: grid;
            gap: 0.35rem;
        }

        .flm-confidence strong {
            color: var(--ems-text-deep);
            font-size: 0.75rem;
            font-weight: 600;
            text-align: right;
        }

        .flm-meter {
            height: 0.3125rem;
            border-radius: 999px;
            background: var(--ems-border-light);
            overflow: hidden;
        }

        .flm-meter span {
            display: block;
            width: var(--value);
            height: 100%;
            border-radius: inherit;
            background: var(--tone);
        }

        .flm-chip {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 1.5rem;
            padding: 0.125rem 0.5rem;
            border-radius: 5px;
            font-size: 0.75rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .flm-chip.matched,
        .flm-chip.processed,
        .flm-chip.high {
            color: var(--ems-green);
            background: var(--ems-green-soft);
        }

        .flm-chip.low-confidence,
        .flm-chip.warning,
        .flm-chip.medium {
            color: var(--ems-orange);
            background: var(--ems-orange-soft);
        }

        .flm-chip.failed,
        .flm-chip.rejected,
        .flm-chip.low {
            color: var(--ems-red);
            background: var(--ems-red-soft);
        }

        .flm-chip.manual-review,
        .flm-chip.pending {
            color: var(--ems-blue);
            background: var(--ems-blue-soft);
        }

        .flm-chip.cyan {
            color: var(--ems-cyan);
            background: var(--ems-cyan-soft);
        }

        .flm-chip.slate {
            color: var(--ems-muted);
            background: var(--ems-slate-soft, var(--ems-surface-soft));
        }

        .flm-detail-card {
            display: grid;
            gap: 0.875rem;
        }

        .flm-detail-head {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
        }

        .flm-detail-avatar {
            width: 3rem;
            height: 3rem;
            border-radius: 999px;
            background: var(--ems-primary-soft);
            color: var(--ems-primary);
            display: grid;
            place-items: center;
            font-size: 0.875rem;
            font-weight: 600;
            overflow: hidden;
            flex: 0 0 auto;
        }

        .flm-detail-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .flm-detail-id {
            min-width: 0;
        }

        .flm-detail-id h3 {
            margin: 0;
            color: var(--ems-text-deep);
            font-size: 1rem;
            font-weight: 600;
            letter-spacing: -0.02em;
        }

        .flm-detail-id p {
            margin: 0.25rem 0 0;
            color: var(--ems-muted);
            font-size: 0.75rem;
            font-weight: 500;
            line-height: 1.45;
        }

        .flm-detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.5rem;
        }

        .flm-mini {
            min-width: 0;
            padding: 0.625rem;
            border: 1px solid var(--ems-border-light);
            border-radius: var(--ems-radius-sm);
            background: var(--ems-surface-soft);
        }

        .flm-mini span {
            display: block;
            color: var(--ems-muted);
            font-size: 0.6875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .flm-mini strong {
            display: block;
            margin-top: 0.25rem;
            color: var(--ems-text-deep);
            font-size: 0.8125rem;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .flm-notes {
            width: 100%;
            min-height: 5.25rem;
            border: 1px solid var(--ems-border-control);
            border-radius: var(--ems-radius-sm);
            background: var(--ems-control-bg);
            color: var(--ems-text-deep);
            padding: 0.625rem 0.75rem;
            resize: vertical;
            outline: 0;
            font-size: 0.8125rem;
            font-weight: 500;
        }

        .flm-notes:focus {
            border-color: var(--ems-border-focus);
            box-shadow: var(--ems-shadow-focus);
            background: var(--ems-surface);
        }

        .flm-detail-actions {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.5rem;
        }

        .flm-btn-danger {
            color: var(--ems-red);
            background: var(--ems-red-soft);
            border-color: transparent;
        }

        .flm-btn-success {
            color: var(--ems-green);
            background: var(--ems-green-soft);
            border-color: transparent;
        }

        .flm-section {
            padding-top: 0.875rem;
            border-top: 1px solid var(--ems-border-light);
        }

        .flm-section h4 {
            margin: 0 0 0.5rem;
            color: var(--ems-text-deep);
            font-size: 0.8125rem;
            font-weight: 600;
        }

        .flm-codebox {
            max-height: 10rem;
            overflow: auto;
            border: 1px solid var(--ems-border-light);
            border-radius: var(--ems-radius-sm);
            background: var(--ems-surface-soft);
            color: var(--ems-text);
            padding: 0.75rem;
            font-size: 0.75rem;
            line-height: 1.55;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .flm-punch-list {
            display: grid;
            gap: 0.5rem;
        }

        .flm-punch {
            padding: 0.625rem;
            border: 1px solid var(--ems-border-light);
            border-radius: var(--ems-radius-sm);
            background: var(--ems-surface-soft);
            display: flex;
            justify-content: space-between;
            gap: 0.75rem;
            color: var(--ems-text);
            font-size: 0.75rem;
            font-weight: 500;
        }

        .flm-empty {
            min-height: 12rem;
            display: grid;
            place-items: center;
            padding: 1.25rem;
            border: 1px dashed var(--ems-border-control);
            border-radius: var(--ems-radius-md);
            background: var(--ems-surface-soft);
            color: var(--ems-muted);
            text-align: center;
            font-size: 0.8125rem;
            font-weight: 500;
        }

        .flm-statusbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: wrap;
            padding: 0.75rem 0.875rem;
            border: 1px solid var(--ems-border-card);
            border-radius: var(--ems-radius-md);
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
        }

        .flm-statusbar span {
            color: var(--ems-muted);
            font-size: 0.75rem;
            font-weight: 500;
        }

        .flm-statusbar strong {
            color: var(--ems-text-deep);
            font-weight: 600;
        }

        @media (max-width: 1180px) {
            .flm-workspace {
                grid-template-columns: 1fr;
                max-height: none;
            }

            .flm-panel {
                min-height: 28rem;
                max-height: 36rem;
            }
        }

        @media (max-width: 860px) {
            .flm-toolbar {
                grid-template-columns: 1fr;
            }

            .flm-row {
                grid-template-columns: 1fr;
            }

            .flm-row-side {
                justify-items: stretch;
            }

            .flm-confidence {
                width: 100%;
            }

            .flm-confidence strong {
                text-align: left;
            }

            .flm-detail-grid,
            .flm-detail-actions {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <header class="erp-page-hero">
        <div class="erp-page-hero-copy">
            <span class="erp-page-eyebrow">Logs & Monitoring</span>
            <h2 class="erp-page-title">Face Logs</h2>
            <p class="erp-page-desc">Review face/import attendance records, confidence score, failed matches, manual review records, and linked attendance punches.</p>
        </div>
        <div class="erp-page-actions">
            <span class="erp-pill info" data-flm-generated>Loading...</span>
            <button type="button" class="erp-btn" data-flm-action="refresh"><i data-lucide="refresh-cw"></i> Refresh</button>
            <button type="button" class="erp-btn" data-flm-action="export"><i data-lucide="download"></i> Export CSV</button>
            <button type="button" class="erp-btn primary" data-flm-action="sync"><i data-lucide="cloud-download"></i> Sync Face API</button>
        </div>
    </header>

    <?php if (!$tablesReady): ?>
        <div class="flm-alert">Face import table is missing. Ensure <code>hrms_external_attendance_imports</code> exists in <code>hrms_db</code>.</div>
    <?php endif; ?>

    <section class="erp-kpi-grid" aria-label="Face log summary">
        <article class="erp-kpi"><span class="erp-kpi-label">Total Attempts</span><span class="erp-kpi-value" data-flm-kpi="total_attempts">0</span><span class="erp-kpi-note">Current filter</span></article>
        <article class="erp-kpi"><span class="erp-kpi-label">Matched</span><span class="erp-kpi-value" data-flm-kpi="successful">0</span><span class="erp-kpi-note">Processed records</span></article>
        <article class="erp-kpi"><span class="erp-kpi-label">Low Confidence</span><span class="erp-kpi-value" data-flm-kpi="low_confidence">0</span><span class="erp-kpi-note">Needs review</span></article>
        <article class="erp-kpi"><span class="erp-kpi-label">Manual Review</span><span class="erp-kpi-value" data-flm-kpi="manual_review">0</span><span class="erp-kpi-note">Unmatched/pending</span></article>
        <article class="erp-kpi"><span class="erp-kpi-label">Failed / Rejected</span><span class="erp-kpi-value" data-flm-kpi="failed">0</span><span class="erp-kpi-note">Action required</span></article>
    </section>

    <section class="erp-toolbar flm-toolbar">
        <div class="erp-field flm-search-wrap">
            <label>Search</label>
            <i data-lucide="search"></i>
            <input type="search" class="erp-input" data-flm-filter="search" placeholder="Employee, code, device, status...">
        </div>
        <div class="erp-field">
            <label>Date</label>
            <input type="date" class="erp-input" data-flm-filter="date" value="<?= esc($filterDate); ?>">
        </div>
        <div class="erp-field">
            <label>Source</label>
            <select class="erp-select" data-flm-filter="source_code">
                <option value="all">All sources</option>
                <?php foreach (($filterOptions['sources'] ?? []) as $sourceCode => $sourceLabel): ?>
                    <option value="<?= esc($sourceCode); ?>"><?= esc($sourceLabel); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="erp-field">
            <label>Result</label>
            <select class="erp-select" data-flm-filter="result">
                <option value="all">All results</option>
                <option value="matched">Matched</option>
                <option value="low_confidence">Low confidence</option>
                <option value="manual_review">Manual review</option>
                <option value="failed">Failed</option>
                <option value="rejected">Rejected</option>
            </select>
        </div>
        <div class="erp-field">
            <label>Confidence</label>
            <select class="erp-select" data-flm-filter="confidence">
                <option value="all">All confidence</option>
                <option value="high">High ≥ 80%</option>
                <option value="medium">Medium 50–79%</option>
                <option value="low">Low &lt; 50%</option>
            </select>
        </div>
        <button type="button" class="erp-btn" data-flm-action="reset"><i data-lucide="rotate-ccw"></i> Clear</button>
        <button type="button" class="erp-btn primary" data-flm-action="apply"><i data-lucide="filter"></i> Apply</button>
    </section>

    <section class="flm-statusbar">
        <span><strong data-flm-count>0</strong> records loaded</span>
        <span>Source: <strong>All attendance import sources</strong></span>
        <span>Review actions update import status and audit history.</span>
    </section>

    <section class="flm-workspace">
        <article class="flm-panel">
            <div class="flm-panel-head">
                <div class="flm-panel-title">
                    <h3>Recognition activity</h3>
                    <p>Click a record to view device, confidence, raw payload, and linked punches.</p>
                </div>
                <button type="button" class="erp-btn" data-flm-action="review-queue"><i data-lucide="badge-alert"></i> Review queue</button>
            </div>
            <div class="flm-panel-body">
                <div class="flm-list" data-flm-list></div>
                <div class="flm-empty" data-flm-empty hidden>No face logs found for the selected filters.</div>
            </div>
        </article>

        <aside class="flm-panel">
            <div class="flm-panel-head">
                <div class="flm-panel-title">
                    <h3>Selected log</h3>
                    <p>Review import status before approving or rejecting.</p>
                </div>
            </div>
            <div class="flm-panel-body">
                <div class="flm-empty" data-flm-detail-empty>Select a face log to view full details.</div>
                <div class="flm-detail-card" data-flm-detail hidden>
                    <div class="flm-detail-head">
                        <div class="flm-detail-avatar" data-flm-detail-avatar>?</div>
                        <div class="flm-detail-id">
                            <h3 data-flm-detail-name>-</h3>
                            <p data-flm-detail-meta>-</p>
                            <div class="flm-row-meta"><span class="flm-chip slate" data-flm-detail-result>-</span><span class="flm-chip slate" data-flm-detail-import>-</span></div>
                        </div>
                    </div>

                    <div class="flm-detail-grid">
                        <div class="flm-mini"><span>Confidence</span><strong data-flm-detail-confidence>-</strong></div>
                        <div class="flm-mini"><span>Attendance</span><strong data-flm-detail-attendance>-</strong></div>
                        <div class="flm-mini"><span>Device</span><strong data-flm-detail-device>-</strong></div>
                        <div class="flm-mini"><span>Time</span><strong data-flm-detail-time>-</strong></div>
                        <div class="flm-mini"><span>Branch</span><strong data-flm-detail-branch>-</strong></div>
                        <div class="flm-mini"><span>Source</span><strong data-flm-detail-source>-</strong></div>
                    </div>

                    <div class="flm-section">
                        <h4>Review note</h4>
                        <textarea class="flm-notes" data-flm-notes placeholder="Add reason or verification note..."></textarea>
                        <div class="flm-detail-actions" style="margin-top: .625rem;">
                            <button type="button" class="erp-btn flm-btn-danger" data-flm-action="reject"><i data-lucide="x-circle"></i> Reject</button>
                            <button type="button" class="erp-btn flm-btn-success" data-flm-action="approve"><i data-lucide="check-circle"></i> Approve</button>
                        </div>
                    </div>

                    <div class="flm-section">
                        <h4>Linked punches</h4>
                        <div class="flm-punch-list" data-flm-punches></div>
                    </div>

                    <div class="flm-section">
                        <h4>Raw payload</h4>
                        <pre class="flm-codebox" data-flm-raw>{}</pre>
                    </div>
                </div>
            </div>
        </aside>
    </section>

    <div class="erp-toast" data-flm-toast></div>

    <script>
        (function () {
            const root = document.currentScript.closest('[data-flm-page]');
            if (!root) return;

            const endpoints = <?= json_encode($endpoints, JSON_UNESCAPED_SLASHES); ?> || {};
            const state = { rows: [], selectedId: null, selectedDetail: null, loading: false };
            const listEl = root.querySelector('[data-flm-list]');
            const emptyEl = root.querySelector('[data-flm-empty]');
            const detailEl = root.querySelector('[data-flm-detail]');
            const detailEmptyEl = root.querySelector('[data-flm-detail-empty]');
            const toastEl = root.querySelector('[data-flm-toast]');
            const filters = {
                search: root.querySelector('[data-flm-filter="search"]'),
                date: root.querySelector('[data-flm-filter="date"]'),
                result: root.querySelector('[data-flm-filter="result"]'),
                confidence: root.querySelector('[data-flm-filter="confidence"]'),
                source_code: root.querySelector('[data-flm-filter="source_code"]')
            };

            function escapeHtml(value) {
                return String(value == null ? '' : value)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function withAuth(url, params) {
                const out = new URL(url || window.location.href, window.location.origin);
                const current = new URLSearchParams(window.location.search || '');
                current.forEach(function (value, key) {
                    if ((key === 'user_id' || key === 'appuser') && !out.searchParams.has(key)) {
                        out.searchParams.set(key, value);
                    }
                });
                Object.keys(params || {}).forEach(function (key) {
                    const value = params[key];
                    if (value !== undefined && value !== null && value !== '') out.searchParams.set(key, value);
                });
                return out.toString();
            }

            function toast(message, type) {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === 'function') {
                    window.HRMS_ADMIN.showToast(message, type || 'info');
                    return;
                }
                if (!toastEl) return;
                toastEl.textContent = message;
                toastEl.classList.toggle('error', type === 'error');
                toastEl.classList.add('show');
                clearTimeout(root.__flmToast);
                root.__flmToast = setTimeout(function () { toastEl.classList.remove('show'); }, 2400);
            }

            function refreshIcons() {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.refreshIcons === 'function') window.HRMS_ADMIN.refreshIcons();
                else if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
            }

            function chipClass(result) {
                return String(result || '').toLowerCase().replace(/\s+/g, '-');
            }

            function confidenceBand(score) {
                score = Number(score || 0);
                if (score >= 80) return 'high';
                if (score >= 50) return 'medium';
                return 'low';
            }

            function confidenceTone(score) {
                const band = confidenceBand(score);
                if (band === 'high') return 'var(--ems-green)';
                if (band === 'medium') return 'var(--ems-orange)';
                return 'var(--ems-red)';
            }

            function collectFilters() {
                return {
                    date: filters.date ? filters.date.value : '',
                    result: filters.result ? filters.result.value : 'all',
                    confidence: filters.confidence ? filters.confidence.value : 'all',
                    source_code: filters.source_code ? filters.source_code.value : 'all',
                    search: filters.search ? filters.search.value.trim() : '',
                    limit: 200
                };
            }

            async function parseJsonResponse(response) {
                const text = await response.text();
                let json = null;
                try { json = text ? JSON.parse(text) : {}; } catch (e) { json = null; }
                if (!response.ok || !json || json.success === false) {
                    throw new Error((json && json.message) || ('Request failed with status ' + response.status));
                }
                return json;
            }

            async function fetchData() {
                if (!endpoints.data) {
                    toast('Face logs data endpoint is missing.', 'error');
                    return;
                }
                state.loading = true;
                if (listEl) listEl.innerHTML = '<div class="flm-empty">Loading face logs...</div>';
                try {
                    const json = await fetch(withAuth(endpoints.data, collectFilters()), {
                        method: 'GET',
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                    }).then(parseJsonResponse);
                    const data = json.data || {};
                    state.rows = data.face_logs || data.faceLogs || [];
                    updateSummary(data);
                    renderList();
                    if (state.rows.length) selectLog(state.rows[0].id, false);
                    else clearDetail();
                } catch (error) {
                    if (listEl) listEl.innerHTML = '<div class="flm-empty">Unable to load face logs. ' + escapeHtml(error.message || '') + '</div>';
                    toast(error.message || 'Unable to load face logs.', 'error');
                } finally {
                    state.loading = false;
                    refreshIcons();
                }
            }

            function updateSummary(data) {
                const map = {
                    total_attempts: data.total_attempts || 0,
                    successful: data.successful || 0,
                    low_confidence: data.low_confidence || 0,
                    manual_review: data.manual_review || 0,
                    failed: (Number(data.failed || 0) + Number(data.spoof_alerts || 0))
                };
                Object.keys(map).forEach(function (key) {
                    const el = root.querySelector('[data-flm-kpi="' + key + '"]');
                    if (el) el.textContent = Number(map[key] || 0).toLocaleString();
                });
                const countEl = root.querySelector('[data-flm-count]');
                if (countEl) countEl.textContent = Number(state.rows.length || 0).toLocaleString();
                const generated = root.querySelector('[data-flm-generated]');
                if (generated) generated.textContent = data.generated_label ? ('Updated ' + data.generated_label) : 'Loaded';
            }

            function renderList() {
                if (!listEl) return;
                if (!state.rows.length) {
                    listEl.innerHTML = '';
                    if (emptyEl) emptyEl.hidden = false;
                    return;
                }
                if (emptyEl) emptyEl.hidden = true;
                listEl.innerHTML = state.rows.map(function (row) {
                    const score = Number(row.confidence || 0);
                    const result = row.result || '-';
                    const resultClass = chipClass(result);
                    const band = confidenceBand(score);
                    return '<button type="button" class="flm-row" data-flm-log-id="' + escapeHtml(row.id) + '">' +
                        '<div class="flm-person">' +
                            '<span class="flm-avatar">' + (row.photo ? '<img src="' + escapeHtml(row.photo) + '" alt="">' : escapeHtml(row.avatar || '?')) + '</span>' +
                            '<div class="flm-main-copy">' +
                                '<strong>' + escapeHtml(row.employee || 'Unknown Person') + '</strong>' +
                                '<span>' + escapeHtml((row.code || '-') + ' · ' + (row.department || '-') + ' · ' + (row.branch || '-')) + '</span>' +
                                '<small>' + escapeHtml((row.device || '-') + ' · ' + (row.time || '-')) + '</small>' +
                                '<div class="flm-row-meta">' +
                                    '<span class="flm-chip ' + resultClass + '">' + escapeHtml(result) + '</span>' +
                                    '<span class="flm-chip slate">' + escapeHtml(row.attendance || '-') + '</span>' +
                                    '<span class="flm-chip cyan">' + escapeHtml(row.source_label || row.source_code || 'Source') + '</span>' +
                                    '<span class="flm-chip ' + band + '">' + score + '%</span>' +
                                '</div>' +
                            '</div>' +
                        '</div>' +
                        '<div class="flm-row-side">' +
                            '<span class="flm-chip ' + chipClass(row.import_status || 'pending') + '">' + escapeHtml(row.import_status || 'pending') + '</span>' +
                            '<div class="flm-confidence"><strong>' + score + '%</strong><div class="flm-meter"><span style="--value:' + Math.max(0, Math.min(score, 100)) + '%;--tone:' + confidenceTone(score) + '"></span></div></div>' +
                        '</div>' +
                    '</button>';
                }).join('');
                refreshIcons();
            }

            function clearDetail() {
                state.selectedId = null;
                state.selectedDetail = null;
                if (detailEl) detailEl.hidden = true;
                if (detailEmptyEl) detailEmptyEl.hidden = false;
            }

            function setText(selector, value) {
                const el = root.querySelector(selector);
                if (el) el.textContent = value || '-';
            }

            function renderDetail(detail) {
                detail = detail || {};
                const log = detail.log || state.rows.find(function (row) { return String(row.id) === String(state.selectedId); }) || null;
                if (!log) { clearDetail(); return; }
                if (detailEl) detailEl.hidden = false;
                if (detailEmptyEl) detailEmptyEl.hidden = true;

                root.querySelectorAll('[data-flm-log-id]').forEach(function (btn) {
                    btn.classList.toggle('is-selected', String(btn.getAttribute('data-flm-log-id')) === String(log.id));
                });

                const avatar = root.querySelector('[data-flm-detail-avatar]');
                if (avatar) avatar.innerHTML = log.photo ? '<img src="' + escapeHtml(log.photo) + '" alt="">' : escapeHtml(log.avatar || '?');
                setText('[data-flm-detail-name]', log.employee || 'Unknown Person');
                setText('[data-flm-detail-meta]', (log.code || '-') + ' · ' + (log.role || 'Employee'));
                const result = root.querySelector('[data-flm-detail-result]');
                if (result) { result.textContent = log.result || '-'; result.className = 'flm-chip ' + chipClass(log.result || 'slate'); }
                const importStatus = root.querySelector('[data-flm-detail-import]');
                if (importStatus) { importStatus.textContent = log.import_status || 'pending'; importStatus.className = 'flm-chip ' + chipClass(log.import_status || 'pending'); }
                setText('[data-flm-detail-confidence]', Number(log.confidence || 0) + '%');
                setText('[data-flm-detail-attendance]', (log.attendance || '-') + ' · ' + (log.attendance_time || '-'));
                setText('[data-flm-detail-device]', log.device || '-');
                setText('[data-flm-detail-time]', log.time || '-');
                setText('[data-flm-detail-branch]', log.branch || '-');
                setText('[data-flm-detail-source]', log.source_label || log.source_code || '-');
                const notes = root.querySelector('[data-flm-notes]');
                if (notes && !notes.matches(':focus')) notes.value = log.error_message || '';

                const punches = detail.linked_punches || [];
                const punchEl = root.querySelector('[data-flm-punches]');
                if (punchEl) {
                    punchEl.innerHTML = punches.length ? punches.map(function (punch) {
                        return '<div class="flm-punch"><span>' + escapeHtml((punch.punch_type || '-') + ' · ' + (punch.punch_time || '-')) + '</span><strong>' + escapeHtml(punch.device_identifier || '-') + '</strong></div>';
                    }).join('') : '<div class="flm-empty" style="min-height: 5rem;">No linked punches found for this log.</div>';
                }

                const rawEl = root.querySelector('[data-flm-raw]');
                if (rawEl) rawEl.textContent = JSON.stringify(detail.raw_payload || {}, null, 2);
                refreshIcons();
            }

            async function selectLog(id, showNotice) {
                state.selectedId = id;
                const local = state.rows.find(function (row) { return String(row.id) === String(id); });
                renderDetail({ log: local || null, linked_punches: [], raw_payload: {} });
                if (!endpoints.detail || !id) return;
                try {
                    const json = await fetch(withAuth(String(endpoints.detail).replace(/\/+$/, '') + '/' + encodeURIComponent(id), {}), {
                        method: 'GET',
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                    }).then(parseJsonResponse);
                    state.selectedDetail = json.data || {};
                    renderDetail(state.selectedDetail);
                    if (showNotice) toast('Face log detail loaded.', 'success');
                } catch (error) {
                    toast(error.message || 'Unable to load face log detail.', 'error');
                }
            }

            async function postReview(action) {
                const id = state.selectedId;
                const endpoint = action === 'approve' ? endpoints.approve : endpoints.reject;
                if (!id || !endpoint) {
                    toast('Select a face log first.', 'warning');
                    return;
                }
                const notes = root.querySelector('[data-flm-notes]');
                const body = new URLSearchParams();
                body.set('notes', notes ? notes.value : '');
                try {
                    const json = await fetch(withAuth(String(endpoint).replace(/\/+$/, '') + '/' + encodeURIComponent(id), {}), {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: body.toString()
                    }).then(parseJsonResponse);
                    toast(json.message || 'Face log updated.', 'success');
                    await fetchData();
                    if (id) selectLog(id, false);
                } catch (error) {
                    toast(error.message || 'Unable to update face log.', 'error');
                }
            }

            async function syncFaceApi() {
                if (!endpoints.sync) { toast('Sync endpoint is missing.', 'error'); return; }
                try {
                    toast('Syncing face attendance...', 'info');
                    const body = new URLSearchParams();
                    body.set('sync_mode', 'manual');
                    const json = await fetch(withAuth(endpoints.sync, {}), {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: body.toString()
                    }).then(parseJsonResponse);
                    toast(json.message || 'Face attendance synced.', 'success');
                    fetchData();
                } catch (error) {
                    toast(error.message || 'Face sync failed.', 'error');
                }
            }

            function exportCsv() {
                if (!state.rows.length) { toast('No face logs to export.', 'warning'); return; }
                const headers = ['ID','Time','Employee','Code','Branch','Department','Device','Source','Confidence','Result','Attendance','Import Status'];
                const lines = [headers].concat(state.rows.map(function (row) {
                    return [row.id,row.time,row.employee,row.code,row.branch,row.department,row.device,(row.source_label || row.source_code || ''),row.confidence,row.result,row.attendance,row.import_status].map(function (value) {
                        return '"' + String(value == null ? '' : value).replace(/"/g, '""') + '"';
                    });
                })).map(function (line) { return line.join(','); });
                const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
                const link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.download = 'hrms-face-logs.csv';
                document.body.appendChild(link);
                link.click();
                link.remove();
                toast('Face logs exported.', 'success');
            }

            root.addEventListener('click', function (event) {
                const row = event.target.closest('[data-flm-log-id]');
                if (row) {
                    event.preventDefault();
                    selectLog(row.getAttribute('data-flm-log-id'), true);
                    return;
                }
                const actionBtn = event.target.closest('[data-flm-action]');
                if (!actionBtn) return;
                const action = actionBtn.getAttribute('data-flm-action');
                if (action === 'refresh' || action === 'apply') fetchData();
                else if (action === 'reset') {
                    if (filters.search) filters.search.value = '';
                    if (filters.result) filters.result.value = 'all';
                    if (filters.confidence) filters.confidence.value = 'all';
                    if (filters.source_code) filters.source_code.value = 'all';
                    fetchData();
                } else if (action === 'sync') syncFaceApi();
                else if (action === 'approve') postReview('approve');
                else if (action === 'reject') postReview('reject');
                else if (action === 'export') exportCsv();
                else if (action === 'review-queue') {
                    if (filters.result) filters.result.value = 'manual_review';
                    fetchData();
                }
            });

            let searchTimer = null;
            if (filters.search) {
                filters.search.addEventListener('input', function () {
                    clearTimeout(searchTimer);
                    searchTimer = setTimeout(fetchData, 260);
                });
            }
            ['date', 'result', 'confidence', 'source_code'].forEach(function (key) {
                if (filters[key]) filters[key].addEventListener('change', fetchData);
            });

            fetchData();
            refreshIcons();
        })();
    </script>
</section>
