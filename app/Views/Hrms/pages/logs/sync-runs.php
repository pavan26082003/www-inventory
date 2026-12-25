<?php
/**
 * HRMS - Sync Runs
 * Operational history for attendance import/sync attempts.
 */

$endpoints = is_array($endpoints ?? null) ? $endpoints : [];
$syncRuns = is_array($sync_runs ?? null) ? $sync_runs : (is_array($syncRuns ?? null) ? $syncRuns : []);
$latestSync = is_array($latest_sync ?? null) ? $latest_sync : [];
$filters = is_array($filters ?? null) ? $filters : [];
$filterSources = is_array($filter_sources ?? null) ? $filter_sources : [];
$filterModes = is_array($filter_modes ?? null) ? $filter_modes : [];
$tablesReady = !empty($tables_ready);

$initialData = [
    'sync_runs' => $syncRuns,
    'latest_sync' => $latestSync,
    'generated_label' => (string) ($generated_label ?? date('M j, Y g:i A')),
    'total_runs' => (int) ($total_runs ?? count($syncRuns)),
    'successful_runs' => (int) ($successful_runs ?? 0),
    'failed_runs' => (int) ($failed_runs ?? 0),
    'running_runs' => (int) ($running_runs ?? 0),
    'partial_runs' => (int) ($partial_runs ?? 0),
    'total_imported' => (int) ($total_imported ?? 0),
    'total_updated' => (int) ($total_updated ?? 0),
    'total_unmatched' => (int) ($total_unmatched ?? 0),
    'total_failed_records' => (int) ($total_failed_records ?? 0),
    'avg_duration' => (string) ($avg_duration ?? '-'),
    'filter_sources' => $filterSources,
    'filter_modes' => $filterModes,
    'filters' => $filters,
    'tables_ready' => $tablesReady,
];
?>

<section class="erp-page sr-page" data-hrms-sync-runs-page>
    <style>
        .sr-page {
            width: 100%;
            max-width: 1440px;
            min-width: 0;
            display: grid;
            gap: 0.875rem;
            overflow-x: clip;
            color: var(--ems-text);
        }

        .sr-page,
        .sr-page * { box-sizing: border-box; }

        .sr-page i[data-lucide],
        .sr-page svg {
            width: 1rem;
            height: 1rem;
            stroke-width: 2.1;
            flex: 0 0 auto;
        }

        .sr-hero-meta,
        .sr-actions,
        .sr-filter-actions {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
            min-width: 0;
        }

        .sr-live-pill {
            min-height: 1.75rem;
            padding: 0 0.625rem;
            border: 1px solid var(--ems-border-card);
            border-radius: 999px;
            background: var(--ems-surface-soft);
            color: var(--ems-muted);
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.75rem;
            font-weight: 500;
            white-space: nowrap;
        }

        .sr-live-pill::before {
            content: "";
            width: 0.45rem;
            height: 0.45rem;
            border-radius: 999px;
            background: var(--ems-blue);
            box-shadow: 0 0 0 0.25rem var(--ems-blue-soft);
        }

        .sr-kpis {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 0.75rem;
        }

        .sr-kpi {
            min-width: 0;
            min-height: 6.25rem;
            border: 1px solid var(--ems-border-card);
            border-radius: var(--ems-radius-md);
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
            padding: 0.875rem;
            display: flex;
            justify-content: space-between;
            gap: 0.75rem;
            overflow: hidden;
        }

        .sr-kpi[data-status-filter] { cursor: pointer; }
        .sr-kpi[data-status-filter]:hover { background: var(--ems-surface-soft); }

        .sr-kpi-label {
            display: block;
            color: var(--ems-muted);
            font-size: 0.675rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sr-kpi-value {
            display: block;
            margin-top: 0.7rem;
            color: var(--ems-text-deep);
            font-size: 1.5rem;
            font-weight: 600;
            letter-spacing: -0.03em;
            line-height: 1;
        }

        .sr-kpi-note {
            display: block;
            margin-top: 0.55rem;
            color: var(--ems-muted);
            font-size: 0.75rem;
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sr-kpi-icon {
            width: 2.25rem;
            height: 2.25rem;
            border-radius: var(--ems-radius-md);
            display: grid;
            place-items: center;
            color: var(--ems-blue);
            background: var(--ems-blue-soft);
            flex: 0 0 auto;
        }

        .sr-kpi-icon.green { color: var(--ems-green); background: var(--ems-green-soft); }
        .sr-kpi-icon.red { color: var(--ems-red); background: var(--ems-red-soft); }
        .sr-kpi-icon.orange { color: var(--ems-orange); background: var(--ems-orange-soft); }
        .sr-kpi-icon.violet { color: var(--ems-purple); background: var(--ems-purple-soft); }
        .sr-kpi-icon.cyan { color: var(--ems-cyan); background: var(--ems-cyan-soft); }

        .sr-toolbar {
            display: grid;
            grid-template-columns: minmax(145px, 0.75fr) minmax(145px, 0.75fr) minmax(130px, 0.65fr) minmax(145px, 0.8fr) minmax(130px, 0.65fr) minmax(180px, 1fr) auto;
            gap: 0.625rem;
            align-items: end;
            min-width: 0;
            padding: 0.875rem;
            border: 1px solid var(--ems-border-card);
            border-radius: var(--ems-radius-md);
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
        }

        .sr-field {
            min-width: 0;
            display: grid;
            gap: 0.35rem;
        }

        .sr-field label {
            color: var(--ems-muted);
            font-size: 0.72rem;
            font-weight: 500;
        }

        .sr-input,
        .sr-select {
            width: 100%;
            min-width: 0;
            min-height: 2.375rem;
            border: 1px solid var(--ems-border-control);
            border-radius: var(--ems-radius-sm);
            background: var(--ems-control-bg);
            color: var(--ems-text-deep);
            padding: 0 0.7rem;
            outline: 0;
            font-size: 0.8125rem;
            font-weight: 500;
        }

        .sr-input:focus,
        .sr-select:focus {
            border-color: var(--ems-border-focus);
            box-shadow: var(--ems-shadow-focus);
            background: var(--ems-surface);
        }

        .sr-btn {
            min-height: 2.375rem;
            border: 1px solid var(--ems-border-control);
            border-radius: var(--ems-radius-sm);
            background: var(--ems-surface);
            color: var(--ems-text-deep);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            padding: 0 0.75rem;
            font-size: 0.8125rem;
            font-weight: 600;
            line-height: 1;
            white-space: nowrap;
            cursor: pointer;
            transition: background 0.15s ease, border-color 0.15s ease;
        }

        .sr-btn:hover {
            background: var(--ems-control-hover-bg);
            border-color: var(--ems-border-control-hover);
        }

        .sr-btn.primary {
            color: var(--ems-surface);
            border-color: transparent;
            background: var(--ems-primary-gradient);
            box-shadow: var(--ems-shadow-pro);
        }

        .sr-btn:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }

        .sr-workspace {
            min-width: 0;
            height: clamp(500px, calc(100vh - 360px), 620px);
            min-height: 500px;
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) minmax(340px, 0.65fr);
            gap: 0.875rem;
            align-items: stretch;
        }

        .sr-panel {
            min-width: 0;
            min-height: 0;
            height: 100%;
            border: 1px solid var(--ems-border-card);
            border-radius: var(--ems-radius-md);
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .sr-panel-head {
            flex: 0 0 auto;
            padding: 0.875rem 1rem;
            border-bottom: 1px solid var(--ems-border-light);
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .sr-panel-title {
            margin: 0;
            color: var(--ems-text-deep);
            font-size: 0.9rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .sr-panel-note {
            margin: 0.25rem 0 0;
            color: var(--ems-muted);
            font-size: 0.75rem;
            font-weight: 500;
            line-height: 1.45;
        }

        .sr-panel-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            overflow-x: hidden;
            padding: 0.75rem;
            scrollbar-width: thin;
            scrollbar-color: var(--ems-border-control-hover) transparent;
        }

        .sr-run-list {
            display: grid;
            gap: 0.625rem;
        }

        .sr-run-card {
            width: 100%;
            min-width: 0;
            text-align: left;
            border: 1px solid var(--ems-border-light);
            border-radius: var(--ems-radius-md);
            background: var(--ems-surface);
            color: var(--ems-text);
            padding: 0.875rem;
            display: grid;
            gap: 0.75rem;
            cursor: pointer;
            transition: background 0.15s ease, border-color 0.15s ease, transform 0.15s ease;
        }

        .sr-run-card:hover,
        .sr-run-card.active {
            background: var(--ems-surface-soft);
            border-color: var(--ems-border-control-hover);
        }

        .sr-run-card.active { transform: translateY(-1px); }

        .sr-run-top,
        .sr-run-bottom {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.75rem;
            min-width: 0;
        }

        .sr-run-id {
            min-width: 0;
            display: grid;
            gap: 0.25rem;
        }

        .sr-run-id strong {
            color: var(--ems-text-deep);
            font-size: 0.875rem;
            font-weight: 600;
            line-height: 1.2;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sr-run-id span,
        .sr-run-meta,
        .sr-metric span {
            color: var(--ems-muted);
            font-size: 0.75rem;
            font-weight: 500;
        }

        .sr-run-metrics {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.5rem;
        }

        .sr-metric {
            min-width: 0;
            padding: 0.55rem 0.6rem;
            border-radius: var(--ems-radius-sm);
            background: var(--ems-surface-soft);
            display: grid;
            gap: 0.25rem;
        }

        .sr-metric strong {
            color: var(--ems-text-deep);
            font-size: 0.9rem;
            font-weight: 600;
            line-height: 1;
        }

        .sr-chip {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.25rem;
            min-height: 1.5rem;
            padding: 0 0.5rem;
            border-radius: 5px;
            font-size: 0.72rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .sr-chip.emerald { color: var(--ems-green); background: var(--ems-green-soft); }
        .sr-chip.amber { color: var(--ems-orange); background: var(--ems-orange-soft); }
        .sr-chip.red { color: var(--ems-red); background: var(--ems-red-soft); }
        .sr-chip.blue { color: var(--ems-blue); background: var(--ems-blue-soft); }
        .sr-chip.cyan { color: var(--ems-cyan); background: var(--ems-cyan-soft); }
        .sr-chip.slate { color: var(--ems-muted); background: var(--ems-surface-soft); border: 1px solid var(--ems-border-light); }

        .sr-detail-empty,
        .sr-empty,
        .sr-state {
            min-height: 220px;
            border: 1px dashed var(--ems-border-control);
            border-radius: var(--ems-radius-md);
            background: var(--ems-surface-soft);
            color: var(--ems-muted);
            display: grid;
            place-items: center;
            text-align: center;
            padding: 1.25rem;
            font-size: 0.8125rem;
            font-weight: 500;
            line-height: 1.5;
        }

        .sr-detail {
            display: grid;
            gap: 0.75rem;
        }

        .sr-detail-card {
            border: 1px solid var(--ems-border-light);
            border-radius: var(--ems-radius-md);
            background: var(--ems-surface);
            padding: 0.875rem;
            display: grid;
            gap: 0.7rem;
        }

        .sr-detail-card h4 {
            margin: 0;
            color: var(--ems-text-deep);
            font-size: 0.83rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.45rem;
        }

        .sr-info-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.625rem;
        }

        .sr-info {
            min-width: 0;
            display: grid;
            gap: 0.25rem;
        }

        .sr-info span {
            color: var(--ems-muted);
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .sr-info strong,
        .sr-info code {
            color: var(--ems-text-deep);
            font-size: 0.8125rem;
            font-weight: 500;
            overflow-wrap: anywhere;
        }

        .sr-alert {
            border-radius: var(--ems-radius-md);
            padding: 0.75rem;
            display: grid;
            gap: 0.25rem;
            background: var(--ems-surface-soft);
            border: 1px solid var(--ems-border-light);
        }

        .sr-alert strong { color: var(--ems-text-deep); font-size: 0.8125rem; font-weight: 600; }
        .sr-alert span { color: var(--ems-muted); font-size: 0.75rem; font-weight: 500; line-height: 1.45; }
        .sr-alert.red { background: var(--ems-red-soft); }
        .sr-alert.amber { background: var(--ems-orange-soft); }
        .sr-alert.blue { background: var(--ems-blue-soft); }
        .sr-alert.cyan { background: var(--ems-cyan-soft); }

        .sr-import-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 0.5rem;
            align-items: start;
            padding: 0.625rem 0;
            border-bottom: 1px solid var(--ems-border-light);
        }

        .sr-import-row:last-child { border-bottom: 0; }

        .sr-import-row strong {
            display: block;
            color: var(--ems-text-deep);
            font-size: 0.8125rem;
            font-weight: 600;
        }

        .sr-import-row span {
            display: block;
            margin-top: 0.2rem;
            color: var(--ems-muted);
            font-size: 0.72rem;
            font-weight: 500;
            line-height: 1.4;
        }

        .sr-summary-json {
            max-height: 240px;
            overflow: auto;
            padding: 0.75rem;
            border-radius: var(--ems-radius-sm);
            background: var(--ems-surface-soft);
            color: var(--ems-text-deep);
            font-size: 0.75rem;
            font-weight: 500;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        @media (max-width: 1280px) {
            .sr-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .sr-toolbar { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .sr-filter-actions { grid-column: 1 / -1; justify-content: flex-end; }
        }

        @media (max-width: 980px) {
            .sr-workspace {
                grid-template-columns: 1fr;
                height: auto;
                min-height: 0;
            }

            .sr-panel {
                height: auto;
                min-height: 420px;
                max-height: 620px;
            }
        }

        @media (max-width: 720px) {
            .sr-kpis { grid-template-columns: 1fr; }
            .sr-toolbar { grid-template-columns: 1fr; }
            .sr-filter-actions { justify-content: stretch; }
            .sr-filter-actions .sr-btn { flex: 1 1 auto; }
            .sr-run-top, .sr-run-bottom { flex-direction: column; }
            .sr-run-metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .sr-info-grid { grid-template-columns: 1fr; }
        }
    </style>

    <section class="erp-page-hero">
        <div class="erp-page-hero-copy">
            <span class="erp-page-eyebrow">HRMS / Logs & Monitoring</span>
            <h1 class="erp-page-title">Sync Runs</h1>
            <p class="erp-page-desc">Track every attendance import run, identify failed or partial syncs, and confirm whether device/API attendance data reached HRMS.</p>
            <div class="sr-hero-meta">
                <span class="sr-live-pill" data-sr-generated>Updated <?= esc($initialData['generated_label']) ?></span>
                <?php if (!$tablesReady): ?>
                    <span class="sr-chip amber">Sync table not ready</span>
                <?php endif; ?>
            </div>
        </div>
        <div class="erp-page-actions sr-actions">
            <button type="button" class="sr-btn" data-sr-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
            <?php if (!empty($endpoints['sync'])): ?>
                <button type="button" class="sr-btn primary" data-sr-run-sync><i data-lucide="radio-tower"></i> Run Attendance Sync</button>
            <?php endif; ?>
        </div>
    </section>

    <section class="sr-kpis" aria-label="Sync run summary">
        <article class="sr-kpi" data-status-filter="all"><div><span class="sr-kpi-label">Total Runs</span><strong class="sr-kpi-value" data-sr-kpi="total_runs"><?= esc((string) $initialData['total_runs']) ?></strong><span class="sr-kpi-note">Current result set</span></div><span class="sr-kpi-icon"><i data-lucide="history"></i></span></article>
        <article class="sr-kpi" data-status-filter="completed"><div><span class="sr-kpi-label">Successful</span><strong class="sr-kpi-value" data-sr-kpi="successful_runs"><?= esc((string) $initialData['successful_runs']) ?></strong><span class="sr-kpi-note">Completed cleanly</span></div><span class="sr-kpi-icon green"><i data-lucide="check-circle-2"></i></span></article>
        <article class="sr-kpi" data-status-filter="partial"><div><span class="sr-kpi-label">Partial Review</span><strong class="sr-kpi-value" data-sr-kpi="partial_runs"><?= esc((string) $initialData['partial_runs']) ?></strong><span class="sr-kpi-note">Unmatched or failed rows</span></div><span class="sr-kpi-icon orange"><i data-lucide="circle-alert"></i></span></article>
        <article class="sr-kpi" data-status-filter="failed"><div><span class="sr-kpi-label">Failed Runs</span><strong class="sr-kpi-value" data-sr-kpi="failed_runs"><?= esc((string) $initialData['failed_runs']) ?></strong><span class="sr-kpi-note">Sync did not complete</span></div><span class="sr-kpi-icon red"><i data-lucide="triangle-alert"></i></span></article>
        <article class="sr-kpi"><div><span class="sr-kpi-label">Imported</span><strong class="sr-kpi-value" data-sr-kpi="total_imported"><?= esc((string) $initialData['total_imported']) ?></strong><span class="sr-kpi-note">Attendance records</span></div><span class="sr-kpi-icon cyan"><i data-lucide="download-cloud"></i></span></article>
        <article class="sr-kpi"><div><span class="sr-kpi-label">Avg Duration</span><strong class="sr-kpi-value" data-sr-kpi="avg_duration"><?= esc((string) $initialData['avg_duration']) ?></strong><span class="sr-kpi-note">Completed runs</span></div><span class="sr-kpi-icon violet"><i data-lucide="timer"></i></span></article>
    </section>

    <section class="sr-toolbar" aria-label="Sync run filters">
        <div class="sr-field"><label for="srDateFrom">From</label><input class="sr-input" type="date" id="srDateFrom" data-sr-filter="date_from" value="<?= esc((string) ($filters['date_from'] ?? '')) ?>"></div>
        <div class="sr-field"><label for="srDateTo">To</label><input class="sr-input" type="date" id="srDateTo" data-sr-filter="date_to" value="<?= esc((string) ($filters['date_to'] ?? '')) ?>"></div>
        <div class="sr-field"><label for="srStatus">Status</label><select class="sr-select" id="srStatus" data-sr-filter="status"><option value="all">All statuses</option><option value="completed">Completed</option><option value="partial">Partial review</option><option value="failed">Failed</option><option value="running">Running</option><option value="skipped">Skipped</option></select></div>
        <div class="sr-field"><label for="srSource">Source</label><select class="sr-select" id="srSource" data-sr-filter="source_code"><option value="all">All sources</option></select></div>
        <div class="sr-field"><label for="srMode">Mode</label><select class="sr-select" id="srMode" data-sr-filter="sync_mode"><option value="all">All modes</option></select></div>
        <div class="sr-field"><label for="srSearch">Search</label><input class="sr-input" type="search" id="srSearch" data-sr-filter="search" placeholder="Run ID, source, error"></div>
        <div class="sr-filter-actions"><button type="button" class="sr-btn" data-sr-clear><i data-lucide="x"></i> Clear</button><button type="button" class="sr-btn" data-sr-apply><i data-lucide="search"></i> Apply</button></div>
    </section>

    <section class="sr-workspace">
        <article class="sr-panel">
            <div class="sr-panel-head">
                <div><h2 class="sr-panel-title"><i data-lucide="list-checks"></i> Sync history</h2><p class="sr-panel-note">Latest import attempts from device/API attendance sources.</p></div>
                <span class="sr-chip slate" data-sr-count><?= esc((string) count($syncRuns)) ?> rows</span>
            </div>
            <div class="sr-panel-body"><div class="sr-run-list" data-sr-list></div></div>
        </article>

        <aside class="sr-panel">
            <div class="sr-panel-head">
                <div><h2 class="sr-panel-title"><i data-lucide="panel-right-open"></i> Run details</h2><p class="sr-panel-note">Select a sync run to inspect counts, errors, and related import rows.</p></div>
            </div>
            <div class="sr-panel-body" data-sr-detail><div class="sr-detail-empty">Select a sync run from the list to view full details.</div></div>
        </aside>
    </section>

    <script>
        (function () {
            'use strict';

            var root = document.querySelector('[data-hrms-sync-runs-page]');
            if (!root || root.dataset.ready === '1') return;
            root.dataset.ready = '1';

            var initial = <?= json_encode($initialData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?> || {};
            var endpoints = <?= json_encode($endpoints, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?> || {};
            var state = { runs: initial.sync_runs || [], selectedId: null, loading: false, detailLoading: false };
            var timer = null;

            var listEl = root.querySelector('[data-sr-list]');
            var detailEl = root.querySelector('[data-sr-detail]');
            var countEl = root.querySelector('[data-sr-count]');
            var generatedEl = root.querySelector('[data-sr-generated]');

            function esc(value) {
                return String(value == null ? '' : value).replace(/[&<>"']/g, function (ch) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[ch];
                });
            }

            function getFilter(name) {
                var el = root.querySelector('[data-sr-filter="' + name + '"]');
                return el ? String(el.value || '').trim() : '';
            }

            function setFilter(name, value) {
                var el = root.querySelector('[data-sr-filter="' + name + '"]');
                if (el) el.value = value == null ? '' : String(value);
            }

            function buildUrl(base, params) {
                var url = new URL(base || window.location.href, window.location.origin);
                var current = new URLSearchParams(window.location.search || '');
                current.forEach(function (value, key) {
                    if (!url.searchParams.has(key) && (key === 'user_id' || key === 'appuser')) url.searchParams.set(key, value);
                });
                Object.keys(params || {}).forEach(function (key) {
                    if (params[key] !== '' && params[key] !== null && params[key] !== undefined) url.searchParams.set(key, params[key]);
                });
                return url.toString();
            }

            function toast(message, type) {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === 'function') {
                    window.HRMS_ADMIN.showToast(message, type || 'info');
                    return;
                }
                console.log(message);
            }

            function refreshIcons() {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.refreshIcons === 'function') window.HRMS_ADMIN.refreshIcons();
                else if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
            }

            function parseJson(response) {
                return response.text().then(function (text) {
                    var json = null;
                    try { json = text ? JSON.parse(text) : {}; } catch (e) { json = null; }
                    if (!response.ok || !json || json.success === false) {
                        throw new Error((json && json.message) || ('Request failed with status ' + response.status));
                    }
                    return json;
                });
            }

            function payloadData(json) {
                return (json && json.data) ? json.data : (json || {});
            }

            function tone(run) {
                return run && run.status_tone ? run.status_tone : 'slate';
            }

            function renderOptions(selector, items, current, defaultLabel) {
                var el = root.querySelector(selector);
                if (!el) return;
                var html = '<option value="all">' + esc(defaultLabel) + '</option>';
                Object.keys(items || {}).forEach(function (key) {
                    html += '<option value="' + esc(key) + '">' + esc(items[key]) + '</option>';
                });
                el.innerHTML = html;
                el.value = current || 'all';
            }

            function updateKpis(data) {
                ['total_runs', 'successful_runs', 'failed_runs', 'partial_runs', 'total_imported', 'avg_duration'].forEach(function (key) {
                    var el = root.querySelector('[data-sr-kpi="' + key + '"]');
                    if (el) el.textContent = data[key] == null ? '0' : data[key];
                });
                if (countEl) countEl.textContent = String((data.sync_runs || []).length) + ' rows';
                if (generatedEl) generatedEl.textContent = 'Updated ' + (data.generated_label || 'now');
            }

            function renderList() {
                var rows = state.runs || [];
                if (!listEl) return;

                if (!rows.length) {
                    listEl.innerHTML = '<div class="sr-empty"><div>No sync runs found for the selected filters.</div></div>';
                    return;
                }

                listEl.innerHTML = rows.map(function (run) {
                    var active = String(run.id) === String(state.selectedId) ? ' active' : '';
                    return '<button type="button" class="sr-run-card' + active + '" data-run-id="' + esc(run.id) + '">' +
                        '<div class="sr-run-top"><div class="sr-run-id"><strong>' + esc(run.run_no || ('SYNC-' + run.id)) + '</strong><span>' + esc(run.source_label || run.source || 'Attendance Source') + ' · ' + esc(run.sync_mode || 'Manual') + '</span></div><span class="sr-chip ' + esc(tone(run)) + '">' + esc(run.status_label || run.status || 'Unknown') + '</span></div>' +
                        '<div class="sr-run-metrics"><div class="sr-metric"><strong>' + esc(run.imported_count || 0) + '</strong><span>Imported</span></div><div class="sr-metric"><strong>' + esc(run.updated_count || 0) + '</strong><span>Updated</span></div><div class="sr-metric"><strong>' + esc(run.unmatched_count || 0) + '</strong><span>Unmatched</span></div><div class="sr-metric"><strong>' + esc(run.failed_count || 0) + '</strong><span>Failed</span></div></div>' +
                        '<div class="sr-run-bottom"><span class="sr-run-meta">Started ' + esc(run.started_label || run.started_at || '-') + '</span><span class="sr-run-meta">Duration ' + esc(run.duration || '-') + '</span></div>' +
                    '</button>';
                }).join('');
                refreshIcons();
            }

            function renderDetailFromRun(run, extra) {
                extra = extra || {};
                if (!detailEl) return;
                if (!run) {
                    detailEl.innerHTML = '<div class="sr-detail-empty">Select a sync run from the list to view full details.</div>';
                    return;
                }

                var alerts = extra.alerts || [];
                var imports = extra.related_imports || [];
                var summary = extra.summary || run.summary_json || {};
                var hasSummary = summary && Object.keys(summary).length > 0;

                var html = '<div class="sr-detail">';
                html += '<section class="sr-detail-card"><h4><i data-lucide="info"></i> Sync summary</h4><div class="sr-info-grid">' +
                    info('Run', run.run_no || ('SYNC-' + run.id)) +
                    info('Status', run.status_label || run.status || '-') +
                    info('Source', run.source_label || run.source || '-') +
                    info('Mode', run.sync_mode || '-') +
                    info('Started', run.started_label || run.started_at || '-') +
                    info('Finished', run.finished_label || '-') +
                    info('Duration', run.duration || '-') +
                    info('Company', run.external_company_id || '-') +
                    '</div></section>';

                html += '<section class="sr-detail-card"><h4><i data-lucide="bar-chart-3"></i> Record counts</h4><div class="sr-info-grid">' +
                    info('Imported', run.imported_count || 0) +
                    info('Updated', run.updated_count || 0) +
                    info('Skipped', run.skipped_count || 0) +
                    info('Unmatched', run.unmatched_count || 0) +
                    info('Failed', run.failed_count || 0) +
                    info('Total Processed', run.total_processed || 0) +
                    '</div></section>';

                if (run.error_message) {
                    html += '<section class="sr-detail-card"><h4><i data-lucide="triangle-alert"></i> Error message</h4><div class="sr-alert red"><strong>Sync error</strong><span>' + esc(run.error_message) + '</span></div></section>';
                }

                if (alerts.length) {
                    html += '<section class="sr-detail-card"><h4><i data-lucide="bell-ring"></i> Alerts</h4>' + alerts.map(function (alert) {
                        return '<div class="sr-alert ' + esc(alert.type || 'blue') + '"><strong>' + esc(alert.title || 'Notice') + '</strong><span>' + esc(alert.message || '') + '</span></div>';
                    }).join('') + '</section>';
                }

                html += '<section class="sr-detail-card"><h4><i data-lucide="list-tree"></i> Related imports</h4>';
                if (imports.length) {
                    html += imports.map(function (row) {
                        return '<div class="sr-import-row"><div><strong>' + esc(row.employee || 'Employee') + '</strong><span>' + esc(row.employee_code || '-') + ' · Device ' + esc(row.device_id || '-') + ' · ' + esc(row.time || '-') + '</span></div><span class="sr-chip ' + statusTone(row.status) + '">' + esc(labelize(row.status || 'pending')) + '</span></div>';
                    }).join('');
                } else {
                    html += '<div class="sr-detail-empty">No related import rows found for this sync run.</div>';
                }
                html += '</section>';

                if (hasSummary) {
                    html += '<section class="sr-detail-card"><h4><i data-lucide="braces"></i> Raw summary</h4><pre class="sr-summary-json">' + esc(JSON.stringify(summary, null, 2)) + '</pre></section>';
                }

                html += '</div>';
                detailEl.innerHTML = html;
                refreshIcons();
            }

            function info(label, value) {
                return '<div class="sr-info"><span>' + esc(label) + '</span><strong>' + esc(value) + '</strong></div>';
            }

            function labelize(value) {
                return String(value || '').replace(/[._-]/g, ' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); });
            }

            function statusTone(status) {
                status = String(status || '').toLowerCase();
                if (status === 'processed' || status === 'matched' || status === 'completed') return 'emerald';
                if (status === 'failed' || status === 'rejected') return 'red';
                if (status === 'unmatched' || status === 'pending') return 'amber';
                if (status === 'skipped') return 'slate';
                return 'blue';
            }

            function selectedRunFromState(id) {
                id = String(id || state.selectedId || '');
                for (var i = 0; i < state.runs.length; i++) {
                    if (String(state.runs[i].id) === id) return state.runs[i];
                }
                return null;
            }

            function selectRun(id, loadDetail) {
                state.selectedId = id;
                renderList();
                var run = selectedRunFromState(id);
                renderDetailFromRun(run);
                if (loadDetail !== false && run && endpoints.detail) fetchDetail(id);
            }

            function fetchData() {
                if (!endpoints.data || state.loading) return;
                state.loading = true;
                if (listEl) listEl.innerHTML = '<div class="sr-state">Loading sync runs...</div>';

                var params = {
                    date_from: getFilter('date_from'),
                    date_to: getFilter('date_to'),
                    status: getFilter('status') || 'all',
                    source_code: getFilter('source_code') || 'all',
                    sync_mode: getFilter('sync_mode') || 'all',
                    search: getFilter('search'),
                    limit: 250
                };

                fetch(buildUrl(endpoints.data, params), { method: 'GET', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(parseJson)
                    .then(function (json) {
                        var data = payloadData(json);
                        state.runs = data.sync_runs || data.syncRuns || [];
                        updateKpis(data);
                        renderOptions('[data-sr-filter="source_code"]', data.filter_sources || {}, params.source_code, 'All sources');
                        renderOptions('[data-sr-filter="sync_mode"]', data.filter_modes || {}, params.sync_mode, 'All modes');
                        renderList();
                        if (state.runs.length) selectRun(state.selectedId && selectedRunFromState(state.selectedId) ? state.selectedId : state.runs[0].id, true);
                        else renderDetailFromRun(null);
                    })
                    .catch(function (error) {
                        if (listEl) listEl.innerHTML = '<div class="sr-state">Unable to load sync runs. ' + esc(error.message || '') + '</div>';
                        toast(error.message || 'Unable to load sync runs.', 'error');
                    })
                    .finally(function () { state.loading = false; });
            }

            function fetchDetail(id) {
                if (!endpoints.detail || !id) return;
                var base = String(endpoints.detail).replace(/\/+$/, '') + '/' + encodeURIComponent(String(id));
                fetch(buildUrl(base, {}), { method: 'GET', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(parseJson)
                    .then(function (json) {
                        var data = payloadData(json);
                        if (String(state.selectedId) !== String(id)) return;
                        renderDetailFromRun(data.run || selectedRunFromState(id), data);
                    })
                    .catch(function (error) { toast(error.message || 'Unable to load sync run detail.', 'error'); });
            }

            function runAttendanceSync() {
                if (!endpoints.sync) return;
                var btn = root.querySelector('[data-sr-run-sync]');
                if (btn) { btn.disabled = true; btn.innerHTML = '<i data-lucide="loader-2"></i> Syncing...'; refreshIcons(); }
                var date = getFilter('date_to') || getFilter('date_from') || new Date().toISOString().slice(0, 10);
                fetch(buildUrl(endpoints.sync, { limit: 200, date: date, attendance_date: date }), { method: 'GET', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(parseJson)
                    .then(function () { toast('Attendance sync completed. Refreshing sync runs.', 'success'); fetchData(); })
                    .catch(function (error) { toast(error.message || 'Attendance sync failed.', 'error'); })
                    .finally(function () { if (btn) { btn.disabled = false; btn.innerHTML = '<i data-lucide="radio-tower"></i> Run Attendance Sync'; refreshIcons(); } });
            }

            root.addEventListener('click', function (event) {
                var runCard = event.target.closest('[data-run-id]');
                if (runCard) { event.preventDefault(); selectRun(runCard.getAttribute('data-run-id'), true); return; }
                var kpi = event.target.closest('[data-status-filter]');
                if (kpi) { setFilter('status', kpi.getAttribute('data-status-filter') || 'all'); fetchData(); return; }
                if (event.target.closest('[data-sr-refresh]')) { fetchData(); return; }
                if (event.target.closest('[data-sr-apply]')) { fetchData(); return; }
                if (event.target.closest('[data-sr-clear]')) {
                    ['date_from', 'date_to', 'search'].forEach(function (key) { setFilter(key, ''); });
                    ['status', 'source_code', 'sync_mode'].forEach(function (key) { setFilter(key, 'all'); });
                    fetchData();
                    return;
                }
                if (event.target.closest('[data-sr-run-sync]')) { runAttendanceSync(); }
            });

            root.addEventListener('input', function (event) {
                if (!event.target.matches('[data-sr-filter="search"]')) return;
                clearTimeout(timer);
                timer = setTimeout(fetchData, 300);
            });

            root.addEventListener('change', function (event) {
                if (!event.target.matches('[data-sr-filter]')) return;
                if (event.target.matches('[data-sr-filter="search"]')) return;
                fetchData();
            });

            renderOptions('[data-sr-filter="source_code"]', initial.filter_sources || {}, (initial.filters || {}).source_code || 'all', 'All sources');
            renderOptions('[data-sr-filter="sync_mode"]', initial.filter_modes || {}, (initial.filters || {}).sync_mode || 'all', 'All modes');
            setFilter('status', (initial.filters || {}).status || 'all');
            setFilter('source_code', (initial.filters || {}).source_code || 'all');
            setFilter('sync_mode', (initial.filters || {}).sync_mode || 'all');
            state.runs = initial.sync_runs || [];
            updateKpis(initial);
            renderList();
            if (state.runs.length) selectRun(state.runs[0].id, true);

            /* Page partials now render lightweight first; load live sync run data immediately through AJAX. */
            if (endpoints.data) {
                fetchData();
            }

            refreshIcons();
        })();
    </script>
</section>
