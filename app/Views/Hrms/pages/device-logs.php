<?php
/**
 * HRMS - Device Logs & Health
 * Dynamic monitoring page.
 * Device health is calculated by HRMS from attendance imports, punches, and sync runs.
 */

$endpoints = is_array($endpoints ?? null) ? $endpoints : [];
$devices = is_array($devices ?? null) ? $devices : [];
$alerts = is_array($alerts ?? null) ? $alerts : [];
$latestSync = is_array($latest_sync ?? null) ? $latest_sync : [];
$filters = is_array($filters ?? null) ? $filters : [];
$filterBranches = is_array($filter_branches ?? null) ? $filter_branches : [];
$filterTypes = is_array($filter_types ?? null) ? $filter_types : [];
$filterSources = is_array($filter_sources ?? null) ? $filter_sources : [];
$tablesReady = !empty($tables_ready);

$total_devices = (int) ($total_devices ?? count($devices));
$online_devices = (int) ($online_devices ?? 0);
$offline_devices = (int) ($offline_devices ?? 0);
$warning_devices = (int) ($warning_devices ?? 0);
$failed_syncs = (int) ($failed_syncs ?? 0);
$total_logs = (int) ($total_logs ?? 0);
$avg_health = (int) ($avg_health ?? 0);
$generatedLabel = (string) ($generated_label ?? date('M j, Y g:i A'));

$initialData = [
    'devices' => $devices,
    'alerts' => $alerts,
    'latest_sync' => $latestSync,
    'generated_label' => $generatedLabel,
    'total_devices' => $total_devices,
    'online_devices' => $online_devices,
    'offline_devices' => $offline_devices,
    'warning_devices' => $warning_devices,
    'failed_syncs' => $failed_syncs,
    'total_logs' => $total_logs,
    'avg_health' => $avg_health,
    'filter_branches' => $filterBranches,
    'filter_types' => $filterTypes,
    'filter_sources' => $filterSources,
    'filters' => $filters,
    'tables_ready' => $tablesReady,
];
?>

<section class="erp-page device-logs-page ed-page" data-ems-device-page>
    <style>
        .ed-page {
            width: 100%;
            max-width: 1440px;
            min-width: 0;
            overflow-x: clip;
            display: grid;
            gap: 0.875rem;
            color: var(--ems-text);
        }

        .ed-page,
        .ed-page * { box-sizing: border-box; }

        .ed-page i[data-lucide],
        .ed-page svg {
            width: 1rem;
            height: 1rem;
            stroke-width: 2.1;
            flex: 0 0 auto;
        }

        .ed-action-row,
        .ed-filter-actions,
        .ed-preview-actions {
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.5rem;
            flex-wrap: wrap;
            min-width: 0;
        }

        .ed-hero-meta {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-top: 0.5rem;
        }

        .ed-live-dot {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            min-height: 1.75rem;
            padding: 0 0.625rem;
            border-radius: 999px;
            border: 1px solid var(--ems-border-card);
            background: var(--ems-surface-soft);
            color: var(--ems-muted);
            font-size: 0.75rem;
            font-weight: 500;
            white-space: nowrap;
        }

        .ed-live-dot::before {
            content: "";
            width: 0.45rem;
            height: 0.45rem;
            border-radius: 999px;
            background: var(--ems-green);
            box-shadow: 0 0 0 0.25rem var(--ems-green-soft);
        }

        .ed-kpi-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 0.75rem;
        }

        .ed-kpi {
            min-width: 0;
            min-height: 6.65rem;
            padding: 0.875rem;
            border: 1px solid var(--ems-border-card);
            border-radius: var(--ems-radius-md);
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.75rem;
            overflow: hidden;
        }

        .ed-kpi[data-kpi-filter] { cursor: pointer; }
        .ed-kpi[data-kpi-filter]:hover { background: var(--ems-surface-soft); }

        .ed-kpi-copy { min-width: 0; }

        .ed-kpi-label {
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

        .ed-kpi-value {
            display: block;
            margin-top: 0.7rem;
            color: var(--ems-text-deep);
            font-size: 1.55rem;
            line-height: 1;
            font-weight: 600;
            letter-spacing: -0.03em;
        }

        .ed-kpi-note {
            display: block;
            margin-top: 0.55rem;
            color: var(--ems-muted);
            font-size: 0.75rem;
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .ed-kpi-icon {
            width: 2.25rem;
            height: 2.25rem;
            border-radius: var(--ems-radius-md);
            display: grid;
            place-items: center;
            flex: 0 0 auto;
            color: var(--ems-blue);
            background: var(--ems-blue-soft);
        }

        .ed-kpi-icon.green { color: var(--ems-green); background: var(--ems-green-soft); }
        .ed-kpi-icon.orange { color: var(--ems-orange); background: var(--ems-orange-soft); }
        .ed-kpi-icon.red { color: var(--ems-red); background: var(--ems-red-soft); }
        .ed-kpi-icon.cyan { color: var(--ems-cyan); background: var(--ems-cyan-soft); }
        .ed-kpi-icon.violet { color: var(--ems-purple); background: var(--ems-purple-soft); }

        .ed-toolbar {
            display: grid;
            grid-template-columns: minmax(155px, 0.7fr) minmax(190px, 1.05fr) minmax(145px, 0.7fr) minmax(145px, 0.7fr) minmax(145px, 0.7fr) minmax(130px, 0.6fr) auto;
            gap: 0.625rem;
            align-items: end;
            padding: 0.875rem;
            border: 1px solid var(--ems-border-card);
            border-radius: var(--ems-radius-md);
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
            min-width: 0;
        }

        .ed-field {
            min-width: 0;
            display: grid;
            gap: 0.35rem;
        }

        .ed-field label {
            color: var(--ems-muted);
            font-size: 0.72rem;
            font-weight: 500;
        }

        .ed-input,
        .ed-select {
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

        .ed-input:focus,
        .ed-select:focus {
            border-color: var(--ems-border-focus);
            box-shadow: var(--ems-shadow-focus);
            background: var(--ems-surface);
        }

        .ed-btn {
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
            transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }

        .ed-btn:hover {
            background: var(--ems-control-hover-bg);
            border-color: var(--ems-border-control-hover);
        }

        .ed-btn.primary {
            background: var(--ems-primary-gradient);
            border-color: transparent;
            color: var(--ems-surface);
            box-shadow: var(--ems-shadow-active);
        }

        .ed-btn.ghost {
            background: transparent;
            border-color: transparent;
            color: var(--ems-blue);
            padding: 0 0.45rem;
        }

        .ed-btn:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }

        .ed-alert {
            padding: 0.875rem 1rem;
            border: 1px solid var(--ems-border-card);
            border-radius: var(--ems-radius-md);
            background: var(--ems-orange-soft);
            color: var(--ems-orange);
            font-size: 0.8125rem;
            font-weight: 500;
            line-height: 1.5;
        }

        .ed-workspace {
            display: grid;
            grid-template-columns: minmax(0, 1.08fr) minmax(360px, 0.92fr);
            gap: 0.875rem;
            align-items: stretch;
            height: clamp(560px, calc(100vh - 360px), 780px);
            min-height: 560px;
            min-width: 0;
            overflow: hidden;
        }

        .ed-panel {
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

        .ed-panel-head {
            flex: 0 0 auto;
            min-height: 4.5rem;
            padding: 0.875rem 1rem;
            border-bottom: 1px solid var(--ems-border-light);
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.75rem;
        }

        .ed-panel-title { min-width: 0; }

        .ed-panel-title h3 {
            margin: 0;
            color: var(--ems-text-deep);
            font-size: 0.95rem;
            font-weight: 600;
            line-height: 1.25;
        }

        .ed-panel-title p {
            margin: 0.3rem 0 0;
            color: var(--ems-muted);
            font-size: 0.75rem;
            font-weight: 500;
            line-height: 1.45;
        }

        .ed-panel-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            overflow-x: hidden;
            padding: 0.875rem;
            scrollbar-width: thin;
            scrollbar-color: var(--ems-border-control-hover) transparent;
        }

        .ed-panel-body::-webkit-scrollbar { width: 0.4rem; }
        .ed-panel-body::-webkit-scrollbar-thumb { background: var(--ems-border-control-hover); border-radius: 999px; }

        .ed-device-list,
        .ed-preview-shell,
        .ed-alert-list,
        .ed-checklist,
        .ed-timeline-list { display: grid; gap: 0.7rem; }

        .ed-device-card {
            width: 100%;
            min-width: 0;
            padding: 0.875rem;
            border: 1px solid var(--ems-border-card);
            border-radius: var(--ems-radius-md);
            background: var(--ems-surface);
            color: var(--ems-text);
            display: grid;
            gap: 0.75rem;
            text-align: left;
            cursor: pointer;
            transition: background 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .ed-device-card:hover,
        .ed-device-card.is-active {
            background: var(--ems-surface-soft);
            border-color: var(--ems-border-control-hover);
            box-shadow: var(--ems-shadow-card);
        }

        .ed-device-card.is-active { outline: 0.125rem solid var(--ems-primary-soft); }

        .ed-device-main,
        .ed-preview-head {
            display: grid;
            grid-template-columns: auto minmax(0, 1fr) auto;
            gap: 0.75rem;
            align-items: start;
        }

        .ed-device-icon,
        .ed-preview-icon,
        .ed-info-icon {
            border-radius: var(--ems-radius-md);
            display: grid;
            place-items: center;
            color: var(--ems-blue);
            background: var(--ems-blue-soft);
        }

        .ed-device-icon { width: 2.375rem; height: 2.375rem; }
        .ed-preview-icon { width: 2.5rem; height: 2.5rem; }
        .ed-info-icon { width: 1.9rem; height: 1.9rem; border-radius: var(--ems-radius-sm); }
        .ed-info-icon.green { color: var(--ems-green); background: var(--ems-green-soft); }
        .ed-info-icon.orange { color: var(--ems-orange); background: var(--ems-orange-soft); }
        .ed-info-icon.red { color: var(--ems-red); background: var(--ems-red-soft); }
        .ed-info-icon.cyan { color: var(--ems-cyan); background: var(--ems-cyan-soft); }
        .ed-info-icon.violet { color: var(--ems-purple); background: var(--ems-purple-soft); }
        .ed-info-icon.slate { color: var(--ems-muted); background: var(--ems-surface-soft); }

        .ed-device-id,
        .ed-preview-title { min-width: 0; }

        .ed-device-id strong,
        .ed-preview-title strong {
            display: block;
            color: var(--ems-text-deep);
            font-size: 0.875rem;
            font-weight: 600;
            line-height: 1.25;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .ed-preview-title strong { font-size: 0.95rem; }

        .ed-device-id span,
        .ed-preview-title span {
            display: block;
            margin-top: 0.25rem;
            color: var(--ems-muted);
            font-size: 0.74rem;
            font-weight: 500;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .ed-chip {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            min-height: 1.45rem;
            padding: 0.15rem 0.5rem;
            border-radius: 5px;
            font-size: 0.72rem;
            font-weight: 600;
            line-height: 1;
            white-space: nowrap;
        }

        .ed-chip::before {
            content: "";
            width: 0.35rem;
            height: 0.35rem;
            border-radius: 999px;
            background: currentColor;
        }

        .ed-chip.online,
        .ed-chip.green,
        .ed-chip.completed,
        .ed-chip.processed,
        .ed-chip.matched { color: var(--ems-green); background: var(--ems-green-soft); }
        .ed-chip.warning,
        .ed-chip.orange,
        .ed-chip.running,
        .ed-chip.pending,
        .ed-chip.unmatched { color: var(--ems-orange); background: var(--ems-orange-soft); }
        .ed-chip.offline,
        .ed-chip.red,
        .ed-chip.failed,
        .ed-chip.skipped { color: var(--ems-red); background: var(--ems-red-soft); }
        .ed-chip.blue { color: var(--ems-blue); background: var(--ems-blue-soft); }
        .ed-chip.slate { color: var(--ems-muted); background: var(--ems-surface-soft); }

        .ed-device-metrics,
        .ed-detail-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.5rem;
        }

        .ed-detail-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }

        .ed-mini,
        .ed-detail {
            min-width: 0;
            padding: 0.55rem;
            border: 1px solid var(--ems-border-light);
            border-radius: var(--ems-radius-sm);
            background: var(--ems-surface-soft);
        }

        .ed-detail { padding: 0.7rem; }

        .ed-mini span,
        .ed-detail span {
            display: block;
            color: var(--ems-muted);
            font-size: 0.68rem;
            font-weight: 500;
        }

        .ed-mini strong,
        .ed-detail strong {
            display: block;
            margin-top: 0.3rem;
            color: var(--ems-text-deep);
            font-size: 0.78rem;
            font-weight: 600;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .ed-health-row { display: grid; gap: 0.4rem; }

        .ed-health-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            color: var(--ems-muted);
            font-size: 0.72rem;
            font-weight: 500;
        }

        .ed-health-meta strong { color: var(--ems-text-deep); font-weight: 600; }

        .ed-health-track {
            width: 100%;
            height: 0.4rem;
            border-radius: 999px;
            background: var(--ems-border-light);
            overflow: hidden;
        }

        .ed-health-fill {
            width: var(--health, 0%);
            height: 100%;
            border-radius: inherit;
            background: var(--ems-green);
        }

        .ed-health-fill.warning { background: var(--ems-orange); }
        .ed-health-fill.offline { background: var(--ems-red); }

        .ed-preview-card {
            border: 1px solid var(--ems-border-card);
            border-radius: var(--ems-radius-md);
            background: var(--ems-surface);
            overflow: hidden;
        }

        .ed-preview-head {
            padding: 0.875rem;
            border-bottom: 1px solid var(--ems-border-light);
            background: var(--ems-surface-soft);
        }

        .ed-preview-body { padding: 0.875rem; display: grid; gap: 0.75rem; }

        .ed-section-label {
            margin: 0;
            color: var(--ems-text-deep);
            font-size: 0.83rem;
            font-weight: 600;
        }

        .ed-info-item {
            min-width: 0;
            padding: 0.7rem;
            border: 1px solid var(--ems-border-light);
            border-radius: var(--ems-radius-sm);
            background: var(--ems-surface-soft);
            display: grid;
            grid-template-columns: auto minmax(0, 1fr);
            gap: 0.65rem;
            align-items: start;
        }

        .ed-info-item strong {
            display: block;
            color: var(--ems-text-deep);
            font-size: 0.8rem;
            font-weight: 600;
            line-height: 1.25;
        }

        .ed-info-item span span {
            display: block;
            margin-top: 0.25rem;
            color: var(--ems-muted);
            font-size: 0.72rem;
            font-weight: 500;
            line-height: 1.45;
        }

        .ed-empty,
        .ed-loading {
            padding: 1.25rem 0.875rem;
            border: 1px dashed var(--ems-border-control);
            border-radius: var(--ems-radius-md);
            background: var(--ems-surface-soft);
            color: var(--ems-muted);
            text-align: center;
            font-size: 0.8125rem;
            font-weight: 500;
            line-height: 1.5;
        }

        .ed-loading { border-style: solid; }

        .ed-toast {
            position: fixed;
            right: 1rem;
            bottom: 1rem;
            z-index: 2700;
            max-width: min(360px, calc(100vw - 2rem));
            padding: 0.75rem 0.875rem;
            border: 1px solid var(--ems-border-card);
            border-radius: var(--ems-radius-sm);
            background: var(--ems-surface);
            color: var(--ems-text-deep);
            box-shadow: var(--ems-shadow-card-hover);
            font-size: 0.8125rem;
            font-weight: 500;
            opacity: 0;
            transform: translateY(0.5rem);
            pointer-events: none;
            transition: opacity 0.18s ease, transform 0.18s ease;
        }

        .ed-toast.is-visible { opacity: 1; transform: translateY(0); }

        @media (max-width: 1380px) {
            .ed-kpi-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .ed-toolbar { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .ed-filter-actions { justify-content: flex-start; }
        }

        @media (max-width: 1100px) {
            .ed-workspace {
                grid-template-columns: 1fr;
                height: auto;
                min-height: 0;
                overflow: visible;
            }
            .ed-panel { min-height: 430px; height: auto; }
            .ed-panel-body { max-height: 560px; }
        }

        @media (max-width: 760px) {
            .ed-kpi-grid,
            .ed-toolbar,
            .ed-device-metrics,
            .ed-detail-grid { grid-template-columns: 1fr; }

            .ed-filter-actions,
            .ed-filter-actions .ed-btn,
            .ed-action-row,
            .ed-action-row .ed-btn,
            .ed-preview-actions,
            .ed-preview-actions .ed-btn { width: 100%; }

            .ed-filter-actions .ed-btn,
            .ed-action-row .ed-btn,
            .ed-preview-actions .ed-btn { justify-content: center; }

            .ed-device-main,
            .ed-preview-head { grid-template-columns: auto minmax(0, 1fr); }

            .ed-device-main .ed-chip,
            .ed-preview-head .ed-chip {
                grid-column: 1 / -1;
                justify-self: start;
            }
        }
    </style>

    <header class="erp-page-hero">
        <div class="erp-page-hero-copy">
            <span class="erp-page-eyebrow">Logs &amp; Monitoring</span>
            <h2 class="erp-page-title">Device Logs &amp; Health</h2>
            <p class="erp-page-desc">Monitor attendance devices by checking whether attendance data is actually arriving, when sync last ran, and which devices need operational review.</p>
            <div class="ed-hero-meta">
                <span class="ed-live-dot"><span data-hero-online><?= (int) $online_devices; ?></span> online</span>
                <span class="ed-chip <?= $tablesReady ? 'green' : 'orange'; ?>" data-table-state><?= $tablesReady ? 'Tables ready' : 'Tables need setup'; ?></span>
                <span class="ed-chip slate">Updated <span data-generated-label><?= esc($generatedLabel); ?></span></span>
            </div>
        </div>
        <div class="erp-page-actions ed-action-row">
            <button type="button" class="ed-btn" data-device-action="refresh"><i data-lucide="refresh-cw"></i> Refresh</button>
            <button type="button" class="ed-btn primary" data-device-action="sync"><i data-lucide="cloud-download"></i> Run Attendance Sync</button>
        </div>
    </header>

    <?php if (!$tablesReady): ?>
        <div class="ed-alert">Device monitoring tables are not fully available. Please confirm attendance imports, punches, sync run, and device mapping tables exist in <code>hrms_db</code>.</div>
    <?php endif; ?>

    <section class="ed-kpi-grid" aria-label="Device health summary">
        <article class="ed-kpi" data-kpi-filter="all">
            <div class="ed-kpi-copy"><span class="ed-kpi-label">Total Devices</span><strong class="ed-kpi-value" data-kpi="total_devices"><?= (int) $total_devices; ?></strong><span class="ed-kpi-note">Registered or detected</span></div>
            <span class="ed-kpi-icon"><i data-lucide="router"></i></span>
        </article>
        <article class="ed-kpi" data-kpi-filter="online">
            <div class="ed-kpi-copy"><span class="ed-kpi-label">Online</span><strong class="ed-kpi-value" data-kpi="online_devices"><?= (int) $online_devices; ?></strong><span class="ed-kpi-note">Attendance data received</span></div>
            <span class="ed-kpi-icon green"><i data-lucide="wifi"></i></span>
        </article>
        <article class="ed-kpi" data-kpi-filter="warning">
            <div class="ed-kpi-copy"><span class="ed-kpi-label">Warnings</span><strong class="ed-kpi-value" data-kpi="warning_devices"><?= (int) $warning_devices; ?></strong><span class="ed-kpi-note">Delayed / no data today</span></div>
            <span class="ed-kpi-icon orange"><i data-lucide="triangle-alert"></i></span>
        </article>
        <article class="ed-kpi" data-kpi-filter="offline">
            <div class="ed-kpi-copy"><span class="ed-kpi-label">Offline</span><strong class="ed-kpi-value" data-kpi="offline_devices"><?= (int) $offline_devices; ?></strong><span class="ed-kpi-note">No recent attendance data</span></div>
            <span class="ed-kpi-icon red"><i data-lucide="wifi-off"></i></span>
        </article>
        <article class="ed-kpi">
            <div class="ed-kpi-copy"><span class="ed-kpi-label">Logs Today</span><strong class="ed-kpi-value" data-kpi="total_logs"><?= number_format((int) $total_logs); ?></strong><span class="ed-kpi-note">Imports/punches received</span></div>
            <span class="ed-kpi-icon cyan"><i data-lucide="list-checks"></i></span>
        </article>
        <article class="ed-kpi">
            <div class="ed-kpi-copy"><span class="ed-kpi-label">Avg Health</span><strong class="ed-kpi-value"><span data-kpi="avg_health"><?= (int) $avg_health; ?></span>%</strong><span class="ed-kpi-note"><span data-kpi="failed_syncs"><?= (int) $failed_syncs; ?></span> failed items</span></div>
            <span class="ed-kpi-icon violet"><i data-lucide="activity"></i></span>
        </article>
    </section>

    <section class="ed-toolbar" aria-label="Device filters">
        <div class="ed-field">
            <label for="edDeviceDate">Attendance date</label>
            <input id="edDeviceDate" type="date" class="ed-input" data-device-filter="date" value="<?= esc((string) ($filters['date'] ?? date('Y-m-d')), 'attr'); ?>">
        </div>
        <div class="ed-field">
            <label for="edDeviceSearch">Search device</label>
            <input id="edDeviceSearch" type="search" class="ed-input" data-device-filter="search" placeholder="Search device, branch, source...">
        </div>
        <div class="ed-field">
            <label for="edDeviceSource">Source</label>
            <select id="edDeviceSource" class="ed-select" data-device-filter="source_code"><option value="all">All sources</option></select>
        </div>
        <div class="ed-field">
            <label for="edDeviceBranch">Branch</label>
            <select id="edDeviceBranch" class="ed-select" data-device-filter="branch"><option value="all">All branches</option></select>
        </div>
        <div class="ed-field">
            <label for="edDeviceType">Type</label>
            <select id="edDeviceType" class="ed-select" data-device-filter="type"><option value="all">All types</option></select>
        </div>
        <div class="ed-field">
            <label for="edDeviceStatus">Status</label>
            <select id="edDeviceStatus" class="ed-select" data-device-filter="status">
                <option value="all">All status</option>
                <option value="online">Online</option>
                <option value="warning">Warning</option>
                <option value="offline">Offline</option>
            </select>
        </div>
        <div class="ed-filter-actions">
            <button type="button" class="ed-btn" data-device-action="clear-filters"><i data-lucide="x"></i> Clear</button>
        </div>
    </section>

    <section class="ed-workspace" aria-label="Device monitoring workspace">
        <article class="ed-panel">
            <div class="ed-panel-head">
                <div class="ed-panel-title">
                    <h3>Device queue</h3>
                    <p>Device health is based on attendance data received, sync timing, and failed imports.</p>
                </div>
                <span class="ed-chip blue" data-device-visible-count><?= count($devices); ?> shown</span>
            </div>
            <div class="ed-panel-body">
                <div class="ed-device-list" data-device-list>
                    <div class="ed-loading">Loading device health...</div>
                </div>
            </div>
        </article>

        <aside class="ed-panel">
            <div class="ed-panel-head">
                <div class="ed-panel-title">
                    <h3>Device health preview</h3>
                    <p>Selected device status, recent attendance data, and sync evidence.</p>
                </div>
                <span class="ed-chip slate">Live view</span>
            </div>
            <div class="ed-panel-body">
                <div class="ed-preview-shell" data-device-preview>
                    <div class="ed-empty">Select a device to inspect details.</div>
                </div>
                <div class="ed-preview-shell" style="margin-top:0.75rem;">
                    <h4 class="ed-section-label">Recent alerts</h4>
                    <div class="ed-alert-list" data-device-alerts></div>
                </div>
            </div>
        </aside>
    </section>

    <div class="ed-toast" data-device-toast></div>

    <script>
        (function () {
            var root = document.currentScript.closest('[data-ems-device-page]');
            if (!root) return;

            var endpoints = <?= json_encode($endpoints, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?> || {};
            var state = {
                data: <?= json_encode($initialData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?> || {},
                selectedId: null,
                details: {},
                loading: false
            };

            var fields = {
                date: root.querySelector('[data-device-filter="date"]'),
                search: root.querySelector('[data-device-filter="search"]'),
                source_code: root.querySelector('[data-device-filter="source_code"]'),
                branch: root.querySelector('[data-device-filter="branch"]'),
                type: root.querySelector('[data-device-filter="type"]'),
                status: root.querySelector('[data-device-filter="status"]')
            };
            var listEl = root.querySelector('[data-device-list]');
            var previewEl = root.querySelector('[data-device-preview]');
            var alertsEl = root.querySelector('[data-device-alerts]');
            var countBadge = root.querySelector('[data-device-visible-count]');
            var toast = root.querySelector('[data-device-toast]');
            var toastTimer = null;
            var searchTimer = null;

            function escapeHtml(value) {
                return String(value == null ? '' : value)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function numberFormat(value) {
                var n = parseInt(value, 10);
                if (isNaN(n)) n = 0;
                return n.toLocaleString ? n.toLocaleString() : String(n);
            }

            function showToast(message, type) {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === 'function') {
                    window.HRMS_ADMIN.showToast(message, type || 'info');
                    return;
                }
                if (!toast) return;
                toast.textContent = message;
                toast.classList.add('is-visible');
                clearTimeout(toastTimer);
                toastTimer = setTimeout(function () { toast.classList.remove('is-visible'); }, 2600);
            }

            function appendAuthQuery(url) {
                var out = new URL(url, window.location.origin);
                var current = new URLSearchParams(window.location.search || '');
                current.forEach(function (value, key) {
                    if (!out.searchParams.has(key) && (key === 'user_id' || key === 'appuser')) out.searchParams.set(key, value);
                });
                return out;
            }

            function refreshIcons() {
                if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
            }

            function localToday() {
                var d = new Date();
                var m = String(d.getMonth() + 1).padStart(2, '0');
                var day = String(d.getDate()).padStart(2, '0');
                return d.getFullYear() + '-' + m + '-' + day;
            }

            function getFilters() {
                return {
                    date: fields.date ? fields.date.value : '',
                    search: fields.search ? fields.search.value : '',
                    source_code: fields.source_code ? fields.source_code.value : 'all',
                    branch: fields.branch ? fields.branch.value : 'all',
                    type: fields.type ? fields.type.value : 'all',
                    status: fields.status ? fields.status.value : 'all',
                    limit: 500
                };
            }

            function setFilters(filters) {
                filters = filters || {};
                Object.keys(fields).forEach(function (key) {
                    if (!fields[key]) return;
                    if (filters[key] !== undefined && filters[key] !== null && filters[key] !== '') fields[key].value = filters[key];
                });
            }

            function statusClass(value) {
                value = String(value || '').toLowerCase();
                if (value === 'completed' || value === 'processed' || value === 'matched') return value;
                if (value === 'failed' || value === 'skipped') return value;
                if (value === 'running' || value === 'pending' || value === 'unmatched') return value;
                if (value === 'online' || value === 'warning' || value === 'offline') return value;
                return 'slate';
            }

            function healthClass(device) {
                var status = String(device && device.status || '').toLowerCase();
                return status === 'offline' ? 'offline' : (status === 'warning' ? 'warning' : '');
            }

            function optionHtml(value, label, current) {
                return '<option value="' + escapeHtml(value) + '"' + (String(value) === String(current) ? ' selected' : '') + '>' + escapeHtml(label || value) + '</option>';
            }

            function renderFilterOptions(data) {
                var current = getFilters();
                if (fields.source_code) {
                    var sources = data.filter_sources || {};
                    var html = optionHtml('all', 'All sources', current.source_code);
                    Object.keys(sources).forEach(function (key) { html += optionHtml(key, sources[key], current.source_code); });
                    fields.source_code.innerHTML = html;
                }
                if (fields.branch) {
                    var branches = data.filter_branches || [];
                    fields.branch.innerHTML = optionHtml('all', 'All branches', current.branch) + branches.map(function (v) { return optionHtml(v, v, current.branch); }).join('');
                }
                if (fields.type) {
                    var types = data.filter_types || [];
                    fields.type.innerHTML = optionHtml('all', 'All types', current.type) + types.map(function (v) { return optionHtml(v, v, current.type); }).join('');
                }
                if (fields.status) fields.status.value = current.status || 'all';
            }

            function renderKpis(data) {
                ['total_devices', 'online_devices', 'warning_devices', 'offline_devices', 'total_logs', 'avg_health', 'failed_syncs'].forEach(function (key) {
                    root.querySelectorAll('[data-kpi="' + key + '"]').forEach(function (el) {
                        var value = parseInt(data[key] || 0, 10) || 0;
                        el.textContent = key === 'avg_health' ? String(value) : numberFormat(value);
                    });
                });
                var online = root.querySelector('[data-hero-online]');
                if (online) online.textContent = numberFormat(data.online_devices || 0);
                var generated = root.querySelector('[data-generated-label]');
                if (generated) generated.textContent = data.generated_label || 'now';
                if (countBadge) countBadge.textContent = numberFormat((data.devices || []).length) + ' shown';
            }

            function deviceIcon(device) {
                var type = String(device && device.type || '').toLowerCase();
                var source = String(device && device.source_code || '').toLowerCase();
                if (type.indexOf('face') !== -1 || source.indexOf('face') !== -1) return 'scan-face';
                if (type.indexOf('finger') !== -1 || source.indexOf('bio') !== -1) return 'fingerprint';
                return 'router';
            }

            function renderDeviceList(data) {
                var devices = data.devices || [];
                if (!listEl) return;

                if (!devices.length) {
                    listEl.innerHTML = '<div class="ed-empty">No device records found for the selected filters. Run attendance sync or check device mapping/data source.</div>';
                    renderPreview(null);
                    if (countBadge) countBadge.textContent = '0 shown';
                    return;
                }

                listEl.innerHTML = devices.map(function (device) {
                    var id = String(device.external_device_id || device.code || '');
                    var status = String(device.status || 'offline').toLowerCase();
                    var statusLabel = device.status_label || (status.charAt(0).toUpperCase() + status.slice(1));
                    var health = Math.max(0, Math.min(100, parseInt(device.health || 0, 10) || 0));
                    var active = state.selectedId === id ? ' is-active' : '';
                    return '' +
                        '<button type="button" class="ed-device-card' + active + '" data-device-id="' + escapeHtml(id) + '">' +
                            '<div class="ed-device-main">' +
                                '<span class="ed-device-icon"><i data-lucide="' + escapeHtml(deviceIcon(device)) + '"></i></span>' +
                                '<span class="ed-device-id"><strong>' + escapeHtml(device.name || id || 'Device') + '</strong><span>' + escapeHtml((device.code || '-') + ' · ' + (device.source_label || device.type || 'Attendance Source')) + '</span></span>' +
                                '<span class="ed-chip ' + escapeHtml(statusClass(status)) + '">' + escapeHtml(statusLabel) + '</span>' +
                            '</div>' +
                            '<div class="ed-device-metrics">' +
                                miniBox('Branch', device.branch || 'Unassigned') +
                                miniBox('Last data', device.last_ping || 'never') +
                                miniBox('Today logs', numberFormat(device.logs_today || 0)) +
                                miniBox('Failed', numberFormat(device.failed_syncs || 0)) +
                            '</div>' +
                            '<div class="ed-health-row">' +
                                '<div class="ed-health-meta"><span>' + escapeHtml(device.health_note || 'Device health') + '</span><strong>' + health + '%</strong></div>' +
                                '<div class="ed-health-track"><span class="ed-health-fill ' + escapeHtml(healthClass(device)) + '" style="--health:' + health + '%;"></span></div>' +
                            '</div>' +
                        '</button>';
                }).join('');

                if (!state.selectedId || !findDevice(state.selectedId)) state.selectedId = String(devices[0].external_device_id || devices[0].code || '');
                markActiveCard();
                renderPreview(findDevice(state.selectedId));
                if (countBadge) countBadge.textContent = numberFormat(devices.length) + ' shown';
                refreshIcons();
            }

            function miniBox(label, value) {
                return '<span class="ed-mini"><span>' + escapeHtml(label) + '</span><strong>' + escapeHtml(value) + '</strong></span>';
            }

            function detailBox(label, value) {
                return '<span class="ed-detail"><span>' + escapeHtml(label) + '</span><strong>' + escapeHtml(value == null || value === '' ? '-' : value) + '</strong></span>';
            }

            function infoItem(tone, icon, title, message) {
                return '<div class="ed-info-item"><span class="ed-info-icon ' + escapeHtml(tone || 'blue') + '"><i data-lucide="' + escapeHtml(icon || 'info') + '"></i></span><span><strong>' + escapeHtml(title || '') + '</strong><span>' + escapeHtml(message || '') + '</span></span></div>';
            }

            function findDevice(id) {
                id = String(id || '');
                var devices = state.data.devices || [];
                for (var i = 0; i < devices.length; i++) {
                    if (String(devices[i].external_device_id || devices[i].code || '') === id) return devices[i];
                }
                return null;
            }

            function markActiveCard() {
                root.querySelectorAll('[data-device-id]').forEach(function (card) {
                    card.classList.toggle('is-active', card.getAttribute('data-device-id') === state.selectedId);
                });
            }

            function renderAlerts(data) {
                var alerts = (data && data.alerts) || [];
                if (!alertsEl) return;
                if (!alerts.length) {
                    alertsEl.innerHTML = infoItem('green', 'check-circle-2', 'No alerts', 'No device issues detected for the selected filters.');
                    refreshIcons();
                    return;
                }
                alertsEl.innerHTML = alerts.map(function (alert) {
                    return infoItem(alert.tone || 'blue', alert.icon || 'info', alert.title || 'Alert', alert.message || '');
                }).join('');
                refreshIcons();
            }

            function renderTimeline(title, rows, type) {
                if (!rows || !rows.length) {
                    return '<h4 class="ed-section-label">' + escapeHtml(title) + '</h4>' + infoItem('slate', 'database', 'No records', 'No recent ' + title.toLowerCase() + ' found for this device.');
                }
                var html = '<h4 class="ed-section-label">' + escapeHtml(title) + '</h4><div class="ed-timeline-list">';
                rows.forEach(function (row) {
                    if (type === 'imports') {
                        html += infoItem(statusClass(row.status), row.status === 'failed' ? 'circle-alert' : 'database', (row.employee || 'Employee') + ' · ' + (row.employee_code || '-'), (row.time || '-') + ' · ' + (row.source || 'Source') + ' · ' + (row.status || '-'));
                    } else if (type === 'punches') {
                        html += infoItem('blue', 'clock', (row.employee || 'Employee') + ' · ' + (row.employee_code || '-'), (row.punch_type || 'Punch') + ' at ' + (row.punch_time || '-'));
                    } else {
                        html += infoItem(statusClass(row.status), row.status === 'failed' ? 'circle-alert' : 'refresh-cw', (row.source || 'Sync') + ' · ' + (row.status || '-'), (row.finished_label || row.started_at || '-') + ' · Imported ' + numberFormat(row.imported_count || 0) + ', Updated ' + numberFormat(row.updated_count || 0) + ', Failed ' + numberFormat(row.failed_count || 0));
                    }
                });
                html += '</div>';
                return html;
            }

            function renderPreview(device) {
                if (!previewEl) return;
                if (!device) {
                    previewEl.innerHTML = '<div class="ed-empty">Select a device to inspect details.</div>';
                    return;
                }

                var id = String(device.external_device_id || device.code || '');
                var detail = state.details[id] || {};
                var health = Math.max(0, Math.min(100, parseInt(device.health || 0, 10) || 0));
                var status = String(device.status || 'offline').toLowerCase();
                var failed = parseInt(device.failed_syncs || 0, 10) || 0;
                var logsToday = parseInt(device.logs_today || 0, 10) || 0;
                var detailLoading = detail.loading ? '<div class="ed-loading">Loading latest device evidence...</div>' : '';

                previewEl.innerHTML = '' +
                    '<article class="ed-preview-card">' +
                        '<div class="ed-preview-head">' +
                            '<span class="ed-preview-icon"><i data-lucide="' + escapeHtml(deviceIcon(device)) + '"></i></span>' +
                            '<span class="ed-preview-title"><strong>' + escapeHtml(device.name || id || 'Device') + '</strong><span>' + escapeHtml((device.code || '-') + ' · ' + id) + '</span></span>' +
                            '<span class="ed-chip ' + escapeHtml(statusClass(status)) + '">' + escapeHtml(device.status_label || status) + '</span>' +
                        '</div>' +
                        '<div class="ed-preview-body">' +
                            '<div class="ed-health-row">' +
                                '<div class="ed-health-meta"><span>' + escapeHtml(device.health_note || 'Current health score') + '</span><strong>' + health + '%</strong></div>' +
                                '<div class="ed-health-track"><span class="ed-health-fill ' + escapeHtml(healthClass(device)) + '" style="--health:' + health + '%;"></span></div>' +
                            '</div>' +
                            '<div class="ed-detail-grid">' +
                                detailBox('Branch', device.branch || 'Unassigned') +
                                detailBox('Type', device.type || 'Attendance Device') +
                                detailBox('Source', device.source_label || device.source_code || '-') +
                                detailBox('Registered', device.registered ? 'Yes' : 'Detected') +
                                detailBox('Last attendance', device.last_attendance_label || device.last_ping || '-') +
                                detailBox('Last sync', device.last_sync || '-') +
                                detailBox('Logs today', numberFormat(logsToday)) +
                                detailBox('Failed items', numberFormat(failed)) +
                                detailBox('Check-ins today', numberFormat(device.checkins_today || 0)) +
                                detailBox('Check-outs today', numberFormat(device.checkouts_today || 0)) +
                            '</div>' +
                            '<h4 class="ed-section-label">Operational readiness</h4>' +
                            '<div class="ed-checklist">' +
                                infoItem(status === 'online' ? 'green' : (status === 'offline' ? 'red' : 'orange'), status === 'online' ? 'check-circle-2' : (status === 'offline' ? 'wifi-off' : 'triangle-alert'), device.status_label || 'Device status', device.health_note || '') +
                                infoItem(failed > 0 ? 'orange' : 'green', failed > 0 ? 'circle-alert' : 'shield-check', failed > 0 ? failed + ' failed items' : 'No failed items today', failed > 0 ? 'Review failed imports before payroll processing.' : 'No failed imports or failed sync runs detected for the selected date.') +
                                infoItem(logsToday > 0 ? 'green' : 'blue', logsToday > 0 ? 'list-checks' : 'database', numberFormat(logsToday) + ' logs today', logsToday > 0 ? 'Attendance data is available for the selected date.' : 'No attendance data received for the selected date yet.') +
                            '</div>' +
                            detailLoading +
                            (detail.data ? renderTimeline('Recent imports', detail.data.recent_imports || [], 'imports') : '') +
                            (detail.data ? renderTimeline('Recent punches', detail.data.recent_punches || [], 'punches') : '') +
                            (detail.data ? renderTimeline('Recent sync runs', detail.data.recent_sync_runs || [], 'sync') : '') +
                            '<div class="ed-preview-actions">' +
                                '<button type="button" class="ed-btn" data-device-action="refresh"><i data-lucide="refresh-cw"></i> Refresh</button>' +
                                '<button type="button" class="ed-btn primary" data-device-action="sync"><i data-lucide="cloud-download"></i> Run Sync</button>' +
                            '</div>' +
                        '</div>' +
                    '</article>';
                refreshIcons();
            }

            async function loadDeviceDetail(device) {
                if (!device || !endpoints.detail) return;
                var id = String(device.external_device_id || device.code || '');
                if (!id || state.details[id]) return;
                state.details[id] = { loading: true };
                renderPreview(device);
                try {
                    var url = appendAuthQuery(String(endpoints.detail).replace(/\/+$/, '') + '/' + encodeURIComponent(id));
                    var response = await fetch(url.toString(), {
                        method: 'GET',
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                    });
                    var json = await response.json();
                    if (!response.ok || !json.success) throw new Error((json && json.message) || 'Unable to load device detail.');
                    state.details[id] = { loading: false, data: json.data || {} };
                } catch (error) {
                    state.details[id] = { loading: false, data: null };
                    showToast(error.message || 'Unable to load device detail.', 'error');
                }
                if (state.selectedId === id) renderPreview(findDevice(id) || device);
            }

            function renderAll(data) {
                state.data = data || {};
                renderFilterOptions(state.data);
                renderKpis(state.data);
                renderDeviceList(state.data);
                renderAlerts(state.data);
                refreshIcons();
            }

            async function fetchDeviceData(silent) {
                if (!endpoints.data) {
                    showToast('Device data endpoint is not configured.', 'error');
                    return;
                }
                if (!silent && listEl) listEl.innerHTML = '<div class="ed-loading">Refreshing device health...</div>';
                var url = appendAuthQuery(endpoints.data);
                var filters = getFilters();
                Object.keys(filters).forEach(function (key) {
                    if (filters[key] !== undefined && filters[key] !== null && filters[key] !== '') url.searchParams.set(key, filters[key]);
                });
                try {
                    var response = await fetch(url.toString(), {
                        method: 'GET',
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                    });
                    var json = await response.json();
                    if (!response.ok || !json.success) throw new Error((json && json.message) || 'Unable to load device logs.');
                    state.details = {};
                    renderAll(json.data || {});
                    var selected = findDevice(state.selectedId);
                    if (selected) loadDeviceDetail(selected);
                } catch (error) {
                    showToast(error.message || 'Unable to refresh device health.', 'error');
                    renderAll(state.data || {});
                }
            }

            async function runAttendanceSync(button) {
                if (!endpoints.sync) {
                    showToast('Attendance sync endpoint is not configured.', 'error');
                    return;
                }
                var original = button ? button.innerHTML : '';
                if (button) {
                    button.disabled = true;
                    button.innerHTML = '<i data-lucide="loader-circle"></i> Syncing';
                    refreshIcons();
                }
                try {
                    showToast('Running attendance sync...', 'info');
                    var filters = getFilters();
                    var body = new URLSearchParams();
                    body.set('sync_mode', 'manual');
                    body.set('limit', '200');
                    if (filters.date) {
                        body.set('date', filters.date);
                        body.set('attendance_date', filters.date);
                    }
                    var response = await fetch(appendAuthQuery(endpoints.sync).toString(), {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'Accept': 'application/json'
                        },
                        body: body.toString()
                    });
                    var json = await response.json();
                    if (!response.ok || !json.success) throw new Error((json && json.message) || 'Attendance sync failed.');
                    showToast(json.message || 'Attendance sync completed.', 'success');
                    await fetchDeviceData(true);
                } catch (error) {
                    showToast(error.message || 'Attendance sync failed.', 'error');
                } finally {
                    if (button) {
                        button.disabled = false;
                        button.innerHTML = original;
                        refreshIcons();
                    }
                }
            }

            root.addEventListener('click', function (event) {
                var deviceCard = event.target.closest('[data-device-id]');
                if (deviceCard && root.contains(deviceCard)) {
                    state.selectedId = deviceCard.getAttribute('data-device-id') || '';
                    markActiveCard();
                    var device = findDevice(state.selectedId);
                    renderPreview(device);
                    loadDeviceDetail(device);
                    return;
                }

                var button = event.target.closest('[data-device-action]');
                if (!button || !root.contains(button)) return;
                var action = button.getAttribute('data-device-action');
                if (action === 'refresh') fetchDeviceData(false);
                if (action === 'sync') runAttendanceSync(button);
                if (action === 'clear-filters') {
                    if (fields.date) fields.date.value = localToday();
                    if (fields.search) fields.search.value = '';
                    if (fields.source_code) fields.source_code.value = 'all';
                    if (fields.branch) fields.branch.value = 'all';
                    if (fields.type) fields.type.value = 'all';
                    if (fields.status) fields.status.value = 'all';
                    fetchDeviceData(false);
                }
            });

            ['date', 'source_code', 'branch', 'type', 'status'].forEach(function (key) {
                if (fields[key]) fields[key].addEventListener('change', function () { fetchDeviceData(false); });
            });
            if (fields.search) {
                fields.search.addEventListener('input', function () {
                    clearTimeout(searchTimer);
                    searchTimer = setTimeout(function () { fetchDeviceData(true); }, 250);
                });
            }

            root.querySelectorAll('[data-kpi-filter]').forEach(function (card) {
                card.addEventListener('click', function () {
                    var status = card.getAttribute('data-kpi-filter') || 'all';
                    if (fields.status) fields.status.value = status;
                    fetchDeviceData(false);
                });
            });

            setFilters(state.data.filters || {});
            if (fields.date && !fields.date.value) fields.date.value = localToday();
            renderAll(state.data || {});
            var first = (state.data.devices || [])[0];
            if (first) {
                state.selectedId = String(first.external_device_id || first.code || '');
                markActiveCard();
                renderPreview(first);
                loadDeviceDetail(first);
            }

            /* Page partials now render lightweight first; load live device data immediately through AJAX. */
            if (endpoints.data) {
                fetchDeviceData(true);
            }

            refreshIcons();
        })();
    </script>
</section>
