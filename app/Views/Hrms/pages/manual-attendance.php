<?php

/**
 * HRMS Manual Attendance partial
 * Slim premium redesign using HRMS global CSS variables.
 * Database-driven. No dummy data.
 * Loaded into #appContent by HRMS_Assets/js/hrms.js.
 */

if (!function_exists('hrms_view_esc')) {
    function hrms_view_esc($value): string
    {
        if (function_exists('esc')) {
            return esc($value);
        }
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('hrms_view_json')) {
    function hrms_view_json($value): string
    {
        return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}

if (!function_exists('hrms_attendance_label')) {
    function hrms_attendance_label($value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '—';
        }
        return ucwords(str_replace('_', ' ', $value));
    }
}

if (!function_exists('hrms_format_date_label')) {
    function hrms_format_date_label($date): string
    {
        $time = strtotime((string) $date);
        return $time ? date('M d, Y', $time) : '—';
    }
}

if (!function_exists('hrms_initials')) {
    function hrms_initials($name): string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return '—';
        }
        $parts = preg_split('/\s+/', $name);
        $first = strtoupper(substr($parts[0] ?? '', 0, 1));
        $last = strtoupper(substr($parts[count($parts) - 1] ?? '', 0, 1));
        return substr($first . ($last !== $first ? $last : ''), 0, 2);
    }
}

if (!function_exists('hrms_selected_option')) {
    function hrms_selected_option($expected, $actual): string
    {
        return (string) $expected === (string) $actual ? ' selected' : '';
    }
}

$manual = is_array($manual_attendance ?? null) ? $manual_attendance : [];
$filters = is_array($attendance_filters ?? null) ? $attendance_filters : [];
$endpoints = is_array($attendance_endpoints ?? null) ? $attendance_endpoints : [];
$context = is_array($attendance_context ?? null) ? $attendance_context : [];
$employees = is_array($manual['employees'] ?? null) ? $manual['employees'] : [];
$recent = is_array($manual['recent_entries'] ?? null) ? $manual['recent_entries'] : [];
$activeFilters = is_array($manual['filters'] ?? null) ? $manual['filters'] : [];
$date = (string) ($manual['date'] ?? $activeFilters['date'] ?? $context['today'] ?? date('Y-m-d'));
$dateTime = strtotime($date) ?: time();
$selectedDay = date('d', $dateTime);
$selectedMonth = date('m', $dateTime);
$selectedYear = date('Y', $dateTime);
$currentYear = (int) date('Y');
$statusOptions = [
    'present' => 'Present',
    'late' => 'Late',
    'absent' => 'Absent',
    'half_day' => 'Half Day',
    'on_leave' => 'On Leave',
    'week_off' => 'Week Off',
    'holiday' => 'Holiday',
    'work_from_home' => 'WFH',
    'missed_punch' => 'Missed Punch',
];

$statusCounts = [];
foreach ($statusOptions as $key => $label) {
    $statusCounts[$key] = 0;
}
foreach ($employees as $employeeRow) {
    $currentStatus = (string) ($employeeRow['current_status'] ?? $employeeRow['attendance_status'] ?? $employeeRow['status'] ?? 'absent');
    if (!array_key_exists($currentStatus, $statusCounts)) {
        $statusCounts[$currentStatus] = 0;
    }
    $statusCounts[$currentStatus]++;
}
?>
<section class="att-page ma-slim" data-att-manual-page>
    <style>
        /* Manual Attendance — slim premium UI. Uses existing HRMS global variables only. */
        .ma-slim {
            --ma-card: var(--ems-surface);
            --ma-card-soft: var(--ems-surface-soft);
            --ma-control: var(--ems-control-bg);
            --ma-control-hover: var(--ems-control-hover-bg);
            --ma-text: var(--ems-text);
            --ma-text-deep: var(--ems-text-deep);
            --ma-soft: var(--ems-text-soft);
            --ma-muted: var(--ems-muted);
            --ma-muted-2: var(--ems-muted-2);
            --ma-border: var(--ems-border-card);
            --ma-border-soft: var(--ems-border-light);
            --ma-border-control: var(--ems-border-control);
            --ma-border-focus: var(--ems-border-focus);
            --ma-primary: var(--ems-primary);
            --ma-primary-soft: var(--ems-primary-soft);
            --ma-gradient: var(--ems-primary-gradient);
            --ma-blue: var(--ems-blue);
            --ma-green: var(--ems-green);
            --ma-orange: var(--ems-orange);
            --ma-red: var(--ems-red);
            --ma-purple: var(--ems-purple);
            --ma-shadow: var(--ems-shadow-card);
            --ma-focus: var(--ems-shadow-focus);
            --ma-radius-xl: var(--ems-radius-xl);
            --ma-radius-lg: var(--ems-radius-lg);
            --ma-radius-md: var(--ems-radius-md);
            width: 100%;
            color: var(--ma-text);
            overflow: hidden;
        }

        .ma-slim *,
        .ma-slim *::before,
        .ma-slim *::after {
            box-sizing: border-box;
            min-width: 0;
        }

        .ma-slim.is-loading { pointer-events: none; }
        .ma-slim.is-loading .ma-panel { opacity: .66; }
        .ma-slim.is-saving [data-action="save-selected"],
        .ma-slim.is-saving [data-action="save-all"],
        .ma-slim.is-saving [data-action="save-row"] { opacity: .68; pointer-events: none; }

        .ma-content {
            display: grid;
            gap: 12px;
            width: 100%;
            overflow: hidden;
        }

        .ma-panel {
            background: var(--ma-card);
            border: 1px solid var(--ma-border);
            border-radius: var(--ma-radius-xl);
            box-shadow: var(--ma-shadow);
            overflow: hidden;
        }

        .ma-topbar {
            padding: 14px;
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: center;
            gap: 14px;
        }

        .ma-title-row {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .ma-title-icon {
            width: 42px;
            height: 42px;
            display: grid;
            place-items: center;
            flex: 0 0 auto;
            border-radius: 14px;
            color: var(--ma-primary);
            background: var(--ma-primary-soft);
        }

        .ma-title-icon svg { width: 20px; height: 20px; stroke-width: 2.1; }

        .ma-page-title {
            margin: 0;
            color: var(--ma-text-deep);
            font-size: clamp(20px, 2vw, 25px);
            font-weight: 600;
            line-height: 1.1;
            letter-spacing: -.035em;
        }

        .ma-page-subtitle {
            margin-top: 4px;
            color: var(--ma-muted);
            font-size: 12.5px;
            font-weight: 550;
            line-height: 1.35;
        }

        .ma-head-actions,
        .ma-work-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            flex-wrap: wrap;
        }

        .ma-btn,
        .ma-input,
        .ma-select,
        .ma-search,
        .ma-date-select {
            min-height: 38px;
            border: 1px solid var(--ma-border-control);
            border-radius: 12px;
            background: var(--ma-control);
            color: var(--ma-text-deep);
            font-size: 12.5px;
            font-weight: 550;
            outline: 0;
            transition: background .16s ease, border-color .16s ease, box-shadow .16s ease, transform .16s ease;
        }

        .ma-btn {
            padding: 0 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            white-space: nowrap;
            cursor: pointer;
            background: var(--ma-card);
        }

        .ma-btn svg,
        .ma-search svg { width: 15px; height: 15px; stroke-width: 2.1; flex: 0 0 auto; }
        .ma-btn:hover { background: var(--ma-control-hover); border-color: var(--ems-border-control-hover); transform: translateY(-1px); }
        .ma-btn-primary { color: #fff; background: var(--ma-gradient); border-color: transparent; }
        .ma-btn-primary:hover { background: var(--ma-gradient); }
        .ma-btn-soft { color: var(--ma-primary); background: var(--ma-primary-soft); border-color: var(--ma-border-soft); }
        .ma-btn-tiny { min-height: 34px; padding: 0 10px; border-radius: 10px; }

        .ma-field label,
        .ma-sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        .ma-input,
        .ma-select,
        .ma-date-select {
            width: 100%;
            padding: 0 10px;
        }

        .ma-input:focus,
        .ma-select:focus,
        .ma-date-select:focus,
        .ma-search:focus-within,
        .ma-time-input:focus {
            background: var(--ma-card);
            border-color: var(--ma-border-focus);
            box-shadow: var(--ma-focus);
        }

        .ma-date-group {
            min-width: 255px;
            display: grid;
            grid-template-columns: 74px 96px 76px;
            gap: 6px;
            padding: 3px;
            border: 1px solid var(--ma-border-control);
            border-radius: 14px;
            background: var(--ma-control);
        }

        .ma-date-select {
            min-height: 34px;
            border-color: transparent;
            background: var(--ma-card);
            border-radius: 10px;
        }

        .ma-metrics {
            padding: 0 14px 14px;
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 8px;
        }

        .ma-metric {
            min-height: 62px;
            padding: 10px 12px;
            border: 1px solid var(--ma-border-soft);
            border-radius: 15px;
            background: var(--ma-card-soft);
        }

        .ma-metric span {
            display: block;
            color: var(--ma-muted);
            font-size: 11.5px;
            font-weight: 550;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .ma-metric strong {
            display: block;
            margin-top: 5px;
            color: var(--ma-text-deep);
            font-size: 18px;
            line-height: 1;
            font-weight: 600;
            letter-spacing: -.02em;
        }

        .ma-filterbar {
            padding: 12px;
            display: grid;
            grid-template-columns: minmax(230px, 1.15fr) repeat(5, minmax(130px, .8fr)) minmax(104px, .55fr) auto;
            gap: 8px;
            align-items: center;
        }

        .ma-search {
            height: 38px;
            padding: 0 11px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .ma-search svg { color: var(--ma-muted); }
        .ma-search input {
            width: 100%;
            height: 36px;
            border: 0;
            outline: 0;
            background: transparent;
            color: var(--ma-text-deep);
            font-size: 12.5px;
            font-weight: 550;
        }

        .ma-work-head {
            padding: 12px 14px;
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: center;
            gap: 12px;
            border-bottom: 1px solid var(--ma-border-soft);
            background: var(--ma-card);
        }

        .ma-section-title strong {
            display: block;
            color: var(--ma-text-deep);
            font-size: 14.5px;
            font-weight: 600;
            line-height: 1.2;
        }

        .ma-section-title span {
            display: block;
            margin-top: 3px;
            color: var(--ma-muted);
            font-size: 12px;
            font-weight: 550;
        }

        .ma-chip,
        .ma-select-all {
            height: 34px;
            padding: 0 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            border: 1px solid var(--ma-border-control);
            border-radius: 999px;
            background: var(--ma-card-soft);
            color: var(--ma-text-deep);
            font-size: 12px;
            font-weight: 550;
            white-space: nowrap;
        }

        .ma-chip strong { color: var(--ma-primary); font-weight: 600; }
        .ma-select-all { cursor: pointer; user-select: none; }
        .ma-check { width: 15px; height: 15px; flex: 0 0 auto; accent-color: var(--ma-primary); }

        .ma-table-wrap {
            padding: 10px;
            overflow: hidden;
        }

        .ma-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            table-layout: fixed;
        }

        .ma-table thead th {
            padding: 0 8px 8px;
            color: var(--ma-muted);
            font-size: 10.5px;
            font-weight: 600;
            letter-spacing: .04em;
            text-transform: uppercase;
            text-align: left;
        }

        .ma-table tbody tr {
            background: var(--ma-card);
        }

        .ma-table tbody td {
            padding: 7px 8px;
            border-top: 1px solid var(--ma-border-soft);
            border-bottom: 1px solid var(--ma-border-soft);
            color: var(--ma-text);
            font-size: 12.5px;
            font-weight: 550;
            vertical-align: middle;
        }

        .ma-table tbody td:first-child {
            border-left: 1px solid var(--ma-border-soft);
            border-radius: 13px 0 0 13px;
        }

        .ma-table tbody td:last-child {
            border-right: 1px solid var(--ma-border-soft);
            border-radius: 0 13px 13px 0;
        }

        .ma-table tbody tr + tr td { border-top-width: 1px; }
        .ma-table tbody tr:hover td { background: var(--ma-card-soft); border-color: var(--ma-border-control); }
        .ma-table tbody tr.ma-row-dirty td { border-color: var(--ma-border-focus); background: var(--ma-card-soft); }

        .ma-employee {
            display: flex;
            align-items: center;
            gap: 9px;
        }

        .ma-avatar {
            width: 32px;
            height: 32px;
            display: grid;
            place-items: center;
            flex: 0 0 auto;
            border-radius: 11px;
            color: var(--ma-primary);
            background: var(--ma-primary-soft);
            font-size: 11.5px;
            font-weight: 600;
        }

        .ma-employee strong,
        .ma-cell-title {
            display: block;
            color: var(--ma-text-deep);
            font-size: 12.8px;
            font-weight: 600;
            line-height: 1.2;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .ma-employee small,
        .ma-cell-sub {
            display: block;
            margin-top: 2px;
            color: var(--ma-muted);
            font-size: 11px;
            font-weight: 550;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .ma-status-pill {
            height: 26px;
            padding: 0 9px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            max-width: 100%;
            border-radius: 999px;
            border: 1px solid var(--ma-border-soft);
            background: var(--ma-card-soft);
            color: var(--ma-muted);
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .ma-status-pill.present,
        .ma-status-pill.applied,
        .ma-status-pill.approved { color: var(--ma-green); background: var(--ma-primary-soft); }
        .ma-status-pill.late,
        .ma-status-pill.half-day,
        .ma-status-pill.pending { color: var(--ma-orange); }
        .ma-status-pill.absent,
        .ma-status-pill.missed-punch,
        .ma-status-pill.rejected,
        .ma-status-pill.failed { color: var(--ma-red); }
        .ma-status-pill.on-leave,
        .ma-status-pill.week-off,
        .ma-status-pill.holiday,
        .ma-status-pill.work-from-home { color: var(--ma-blue); }

        .ma-row-select,
        .ma-note-input,
        .ma-time-input {
            width: 100%;
            min-height: 34px;
            border: 1px solid var(--ma-border-control);
            border-radius: 10px;
            background: var(--ma-control);
            color: var(--ma-text-deep);
            outline: 0;
            font-size: 12px;
            font-weight: 550;
        }

        .ma-row-select { padding: 0 9px; }
        .ma-note-input { padding: 0 9px; }
        .ma-time-pair {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px;
        }

        .ma-time-box {
            display: flex;
            align-items: center;
            gap: 5px;
            min-width: 0;
        }

        .ma-time-box span {
            flex: 0 0 auto;
            color: var(--ma-muted);
            font-size: 10.5px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .ma-time-input {
            height: 34px;
            padding: 0 8px;
            text-align: center;
            letter-spacing: .02em;
        }

        .ma-shift-text {
            color: var(--ma-text-deep);
            font-size: 12px;
            font-weight: 600;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .ma-upload { display: inline-flex; align-items: center; gap: 7px; }
        .ma-upload textarea { display: none; }
        .ma-file-native {
            position: absolute;
            width: 1px;
            height: 1px;
            opacity: 0;
            pointer-events: none;
        }
        .ma-file-name {
            max-width: 130px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            color: var(--ma-muted);
            font-size: 11.5px;
            font-weight: 550;
        }

        .ma-empty {
            display: none;
            margin: 8px 0 0;
            padding: 18px;
            text-align: center;
            border: 1px dashed var(--ma-border-control);
            border-radius: var(--ma-radius-lg);
            background: var(--ma-card-soft);
            color: var(--ma-muted);
            font-size: 13px;
            font-weight: 550;
        }
        .ma-empty.is-visible { display: block; }

        .ma-recent-list {
            padding: 10px;
            display: grid;
            gap: 8px;
        }

        .ma-recent-item {
            display: grid;
            grid-template-columns: minmax(170px, 1fr) minmax(126px, .65fr) minmax(180px, 1fr) minmax(120px, .55fr);
            gap: 8px;
            align-items: center;
            padding: 10px;
            border: 1px solid var(--ma-border-soft);
            border-radius: 14px;
            background: var(--ma-card-soft);
        }

        .ma-toast {
            position: fixed;
            right: 24px;
            bottom: 24px;
            z-index: 5000;
            max-width: min(420px, calc(100vw - 32px));
            padding: 12px 14px;
            border-radius: 14px;
            color: #fff;
            background: var(--ma-text-deep);
            font-size: 13px;
            font-weight: 550;
            box-shadow: var(--ems-shadow-card-hover);
            opacity: 0;
            transform: translateY(10px);
            pointer-events: none;
            transition: opacity .18s ease, transform .18s ease;
        }
        .ma-toast.show { opacity: 1; transform: translateY(0); }

        @media (max-width: 1380px) {
            .ma-filterbar { grid-template-columns: minmax(240px, 1fr) repeat(3, minmax(130px, 1fr)); }
            .ma-filterbar .ma-field:nth-child(n+6) { grid-column: span 1; }
            .ma-metrics { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }

        @media (max-width: 1180px) {
            .ma-table colgroup,
            .ma-table thead { display: none; }
            .ma-table,
            .ma-table tbody,
            .ma-table tr,
            .ma-table td { display: block; width: 100%; }
            .ma-table tbody { display: grid; gap: 8px; }
            .ma-table tbody td {
                border: 0 !important;
                padding: 5px 0;
                background: transparent !important;
            }
            .ma-table tbody tr {
                display: grid;
                grid-template-columns: 34px minmax(0, 1fr) minmax(130px, .55fr);
                gap: 8px;
                padding: 10px;
                border: 1px solid var(--ma-border-soft);
                border-radius: 15px;
                background: var(--ma-card-soft);
            }
            .ma-table tbody tr:hover { border-color: var(--ma-border-control); }
            .ma-table tbody tr.ma-row-dirty { border-color: var(--ma-border-focus); background: var(--ma-card); }
            .ma-table td[data-label]::before {
                content: attr(data-label);
                display: block;
                margin-bottom: 4px;
                color: var(--ma-muted);
                font-size: 10.5px;
                font-weight: 600;
                letter-spacing: .03em;
                text-transform: uppercase;
            }
            .ma-select-cell { grid-row: span 2; }
            .ma-employee-cell { grid-column: 2 / 4; }
            .ma-status-cell,
            .ma-punch-cell,
            .ma-shift-cell,
            .ma-note-cell { grid-column: 2 / 4; }
            .ma-action-cell { grid-column: 2 / 4; }
            .ma-recent-item { grid-template-columns: 1fr 1fr; }
        }

        @media (max-width: 760px) {
            .ma-topbar,
            .ma-work-head { grid-template-columns: 1fr; }
            .ma-head-actions,
            .ma-work-actions { justify-content: flex-start; }
            .ma-head-actions > *,
            .ma-work-actions > *,
            .ma-upload { width: 100%; }
            .ma-btn { width: 100%; }
            .ma-date-group { min-width: 0; width: 100%; grid-template-columns: 1fr 1.2fr 1fr; }
            .ma-filterbar,
            .ma-metrics { grid-template-columns: 1fr; }
            .ma-table tbody tr { grid-template-columns: 28px minmax(0, 1fr); }
            .ma-employee-cell,
            .ma-status-cell,
            .ma-punch-cell,
            .ma-shift-cell,
            .ma-note-cell,
            .ma-action-cell { grid-column: 2 / -1; }
            .ma-time-pair { grid-template-columns: 1fr; }
            .ma-recent-item { grid-template-columns: 1fr; }
        }
    </style>

    <div class="ma-content">
        <section class="ma-panel" aria-label="Manual attendance header">
            <div class="ma-topbar">
                <div class="ma-title-row">
                    <span class="ma-title-icon"><i data-lucide="calendar-clock"></i></span>
                    <div>
                        <h1 class="ma-page-title">Manual Attendance</h1>
                        <p class="ma-page-subtitle">Update attendance only for the selected employees.</p>
                    </div>
                </div>
                <div class="ma-head-actions">
                    <input type="hidden" data-filter="date" value="<?= hrms_view_esc($date); ?>">
                    <div class="ma-date-group" aria-label="Attendance date selector">
                        <select class="ma-date-select" data-date-part="day" aria-label="Day">
                            <?php for ($i = 1; $i <= 31; $i++): $v = str_pad((string) $i, 2, '0', STR_PAD_LEFT); ?>
                                <option value="<?= $v; ?>"<?= hrms_selected_option($v, $selectedDay); ?>><?= $v; ?></option>
                            <?php endfor; ?>
                        </select>
                        <select class="ma-date-select" data-date-part="month" aria-label="Month">
                            <?php for ($i = 1; $i <= 12; $i++): $v = str_pad((string) $i, 2, '0', STR_PAD_LEFT); ?>
                                <option value="<?= $v; ?>"<?= hrms_selected_option($v, $selectedMonth); ?>><?= date('M', mktime(0, 0, 0, $i, 1)); ?></option>
                            <?php endfor; ?>
                        </select>
                        <select class="ma-date-select" data-date-part="year" aria-label="Year">
                            <?php for ($y = $currentYear - 2; $y <= $currentYear + 1; $y++): ?>
                                <option value="<?= $y; ?>"<?= hrms_selected_option((string) $y, $selectedYear); ?>><?= $y; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <button type="button" class="ma-btn" data-action="reload"><i data-lucide="refresh-cw"></i>Refresh</button>
                </div>
            </div>
            <div class="ma-metrics">
                <div class="ma-metric"><span>Loaded Employees</span><strong data-loaded-count><?= number_format(count($employees)); ?></strong></div>
                <div class="ma-metric"><span>Selected</span><strong data-selected-count>0</strong></div>
                <div class="ma-metric"><span>Present</span><strong data-summary-status="present"><?= number_format((int) ($statusCounts['present'] ?? 0)); ?></strong></div>
                <div class="ma-metric"><span>Late</span><strong data-summary-status="late"><?= number_format((int) ($statusCounts['late'] ?? 0)); ?></strong></div>
                <div class="ma-metric"><span>Absent</span><strong data-summary-status="absent"><?= number_format((int) ($statusCounts['absent'] ?? 0)); ?></strong></div>
                <div class="ma-metric"><span>Recent Entries</span><strong data-recent-count><?= number_format(count($recent)); ?></strong></div>
            </div>
        </section>

        <section class="ma-panel" aria-label="Manual attendance filters">
            <div class="ma-filterbar">
                <div class="ma-search">
                    <i data-lucide="search"></i>
                    <input type="search" data-filter="search" value="<?= hrms_view_esc($activeFilters['search'] ?? ''); ?>" placeholder="Search employee">
                </div>
                <div class="ma-field">
                    <label>Branch</label>
                    <select class="ma-select" data-filter="branch_id">
                        <option value="">All Branches</option>
                        <?php foreach (($filters['branches'] ?? []) as $item): ?>
                            <option value="<?= (int) ($item['id'] ?? 0); ?>"<?= hrms_selected_option($item['id'] ?? 0, $activeFilters['branch_id'] ?? ''); ?>><?= hrms_view_esc($item['branch_name'] ?? ''); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="ma-field">
                    <label>Department</label>
                    <select class="ma-select" data-filter="department_id">
                        <option value="">All Departments</option>
                        <?php foreach (($filters['departments'] ?? []) as $item): ?>
                            <option value="<?= (int) ($item['id'] ?? 0); ?>"<?= hrms_selected_option($item['id'] ?? 0, $activeFilters['department_id'] ?? ''); ?>><?= hrms_view_esc($item['department_name'] ?? ''); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="ma-field">
                    <label>Designation</label>
                    <select class="ma-select" data-filter="designation_id">
                        <option value="">All Designations</option>
                        <?php foreach (($filters['designations'] ?? []) as $item): ?>
                            <option value="<?= (int) ($item['id'] ?? 0); ?>"<?= hrms_selected_option($item['id'] ?? 0, $activeFilters['designation_id'] ?? ''); ?>><?= hrms_view_esc($item['designation_name'] ?? ''); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="ma-field">
                    <label>Shift</label>
                    <select class="ma-select" data-filter="shift_id">
                        <option value="">All Shifts</option>
                        <?php foreach (($filters['shifts'] ?? []) as $item): ?>
                            <option value="<?= (int) ($item['id'] ?? 0); ?>"<?= hrms_selected_option($item['id'] ?? 0, $activeFilters['shift_id'] ?? ''); ?>><?= hrms_view_esc($item['shift_name'] ?? ''); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="ma-field">
                    <label>Status</label>
                    <select class="ma-select" data-filter="status">
                        <option value="">All Status</option>
                        <?php foreach ($statusOptions as $value => $label): ?>
                            <option value="<?= hrms_view_esc($value); ?>"<?= hrms_selected_option($value, $activeFilters['status'] ?? ''); ?>><?= hrms_view_esc($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="ma-field">
                    <label>Limit</label>
                    <select class="ma-select" data-filter="limit">
                        <option value="100"<?= hrms_selected_option('100', $activeFilters['limit'] ?? '100'); ?>>100</option>
                        <option value="200"<?= hrms_selected_option('200', $activeFilters['limit'] ?? ''); ?>>200</option>
                        <option value="500"<?= hrms_selected_option('500', $activeFilters['limit'] ?? ''); ?>>500</option>
                    </select>
                </div>
                <button type="button" class="ma-btn" data-action="clear"><i data-lucide="filter-x"></i>Clear</button>
            </div>
        </section>

        <section class="ma-panel" aria-label="Manual attendance workspace">
            <div class="ma-work-head">
                <div class="ma-section-title">
                    <strong>Attendance Workspace</strong>
                    <span data-footer-info>Loaded <?= number_format(count($employees)); ?> employees for <?= hrms_view_esc(hrms_format_date_label($date)); ?></span>
                </div>
                <div class="ma-work-actions">
                    <label class="ma-select-all"><input type="checkbox" class="ma-check" data-select-all> Select all</label>
                    <span class="ma-chip"><strong data-selected-count>0</strong> selected</span>
                    <button type="button" class="ma-btn ma-btn-soft" data-action="save-all"><i data-lucide="layers"></i>Save all</button>
                    <button type="button" class="ma-btn ma-btn-primary" data-action="save-selected"><i data-lucide="send"></i>Save selected <span data-selected-count-badge>(0)</span></button>
                    <form class="ma-upload" data-import-form enctype="multipart/form-data">
                        <input type="file" class="ma-file-native" name="attendance_file" accept=".csv" aria-label="Import CSV file">
                        <textarea name="remarks" placeholder="Import remarks"></textarea>
                        <button type="button" class="ma-btn" data-action="pick-import-file"><i data-lucide="upload"></i>Choose CSV</button>
                        <span class="ma-file-name" data-import-file-name>No file selected</span>
                    </form>
                </div>
            </div>

            <div class="ma-table-wrap">
                <table class="ma-table">
                    <colgroup>
                        <col style="width: 38px;">
                        <col style="width: 23%;">
                        <col style="width: 15%;">
                        <col style="width: 18%;">
                        <col style="width: 13%;">
                        <col style="width: 22%;">
                        <col style="width: 84px;">
                    </colgroup>
                    <thead>
                        <tr>
                            <th></th>
                            <th>Employee</th>
                            <th>Mark As</th>
                            <th>In / Out</th>
                            <th>Shift</th>
                            <th>Reason</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody data-table-body>
                        <?php foreach ($employees as $row): ?>
                            <?php
                                $userId = (int) ($row['user_id'] ?? ($row['employee_id'] ?? 0));
                                $current = (string) ($row['current_status'] ?? $row['attendance_status'] ?? $row['status'] ?? 'absent');
                                $checkIn = substr((string) ($row['check_in_at'] ?? $row['check_in'] ?? ''), 11, 5);
                                $checkOut = substr((string) ($row['check_out_at'] ?? $row['check_out'] ?? ''), 11, 5);
                                if ($checkIn === '' && preg_match('/^\d{2}:\d{2}/', (string) ($row['check_in_at'] ?? ''))) {
                                    $checkIn = substr((string) ($row['check_in_at'] ?? ''), 0, 5);
                                }
                                if ($checkOut === '' && preg_match('/^\d{2}:\d{2}/', (string) ($row['check_out_at'] ?? ''))) {
                                    $checkOut = substr((string) ($row['check_out_at'] ?? ''), 0, 5);
                                }
                            ?>
                            <tr data-user-id="<?= $userId; ?>">
                                <td class="ma-select-cell"><input type="checkbox" class="ma-check" data-row-check aria-label="Select employee"></td>
                                <td class="ma-employee-cell" data-label="Employee">
                                    <div class="ma-employee">
                                        <span class="ma-avatar"><?= hrms_view_esc(hrms_initials($row['display_name'] ?? '')); ?></span>
                                        <span>
                                            <strong class="hrms-user-profile-link" data-hrms-profile-user-id="<?= $userId; ?>"><?= hrms_view_esc($row['display_name'] ?? '—'); ?></strong>
                                            <small><?= hrms_view_esc($row['employee_code'] ?? '—'); ?><?= !empty($row['branch_name']) ? ' • ' . hrms_view_esc($row['branch_name']) : ''; ?></small>
                                        </span>
                                    </div>
                                </td>
                                <td class="ma-status-cell" data-label="Mark As">
                                    <select class="ma-row-select" data-row-field="status" aria-label="Mark attendance status">
                                        <?php foreach ($statusOptions as $value => $label): ?>
                                            <option value="<?= hrms_view_esc($value); ?>"<?= hrms_selected_option($value, $current); ?>><?= hrms_view_esc($label); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <span class="ma-cell-sub">Now: <?= hrms_view_esc(hrms_attendance_label($current)); ?></span>
                                </td>
                                <td class="ma-punch-cell" data-label="In / Out">
                                    <div class="ma-time-pair">
                                        <label class="ma-time-box"><span>In</span><input type="text" inputmode="numeric" maxlength="5" class="ma-time-input" data-row-field="check_in_time" placeholder="09:30" value="<?= hrms_view_esc($checkIn); ?>"></label>
                                        <label class="ma-time-box"><span>Out</span><input type="text" inputmode="numeric" maxlength="5" class="ma-time-input" data-row-field="check_out_time" placeholder="18:30" value="<?= hrms_view_esc($checkOut); ?>"></label>
                                    </div>
                                </td>
                                <td class="ma-shift-cell" data-label="Shift">
                                    <input type="hidden" data-row-field="shift_id" value="<?= (int) ($row['shift_id'] ?? 0); ?>">
                                    <span class="ma-shift-text"><?= hrms_view_esc($row['shift_name'] ?? '—'); ?></span>
                                </td>
                                <td class="ma-note-cell" data-label="Reason">
                                    <input type="text" class="ma-note-input" data-row-field="reason" placeholder="Reason / note">
                                </td>
                                <td class="ma-action-cell" data-label="Action">
                                    <button type="button" class="ma-btn ma-btn-soft ma-btn-tiny" data-action="save-row"><i data-lucide="save"></i>Save</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="ma-empty<?= empty($employees) ? ' is-visible' : ''; ?>" data-empty>No employees found for manual attendance.</div>
            </div>
        </section>

        <section class="ma-panel" aria-label="Recent manual attendance entries">
            <div class="ma-work-head">
                <div class="ma-section-title"><strong>Recent Manual Entries</strong><span>Latest saved entries for selected filters.</span></div>
                <span class="ma-chip"><strong data-recent-count><?= number_format(count($recent)); ?></strong> rows</span>
            </div>
            <div class="ma-recent-list" data-recent-body>
                <?php foreach ($recent as $row): ?>
                    <article class="ma-recent-item">
                        <div><span class="ma-cell-title hrms-user-profile-link" data-hrms-profile-user-id="<?= (int) ($row['user_id'] ?? ($row['employee_id'] ?? 0)); ?>"><?= hrms_view_esc($row['display_name'] ?? '—'); ?></span><span class="ma-cell-sub"><?= hrms_view_esc($row['employee_code'] ?? ''); ?></span></div>
                        <div><span class="ma-status-pill <?= hrms_view_esc(str_replace('_', '-', (string) ($row['attendance_status'] ?? ''))); ?>"><?= hrms_view_esc(hrms_attendance_label($row['attendance_status'] ?? '')); ?></span><span class="ma-cell-sub"><?= hrms_view_esc(hrms_format_date_label($row['attendance_date'] ?? '')); ?></span></div>
                        <div><span class="ma-cell-sub"><?= hrms_view_esc($row['reason'] ?? '—'); ?></span></div>
                        <div><span class="ma-status-pill <?= hrms_view_esc(str_replace('_', '-', (string) ($row['validation_status'] ?? 'pending'))); ?>"><?= hrms_view_esc(hrms_attendance_label($row['validation_status'] ?? 'pending')); ?></span><span class="ma-cell-sub"><?= hrms_view_esc($row['created_by_name'] ?? '—'); ?></span></div>
                    </article>
                <?php endforeach; ?>
            </div>
            <div class="ma-empty<?= empty($recent) ? ' is-visible' : ''; ?>" data-recent-empty>No recent manual entries found.</div>
        </section>
    </div>

    <div class="ma-toast" data-att-toast></div>

    <script>
        (function() {
            var root = document.currentScript.closest('[data-att-manual-page]');
            if (!root) return;

            var state = {
                endpoints: <?= hrms_view_json($endpoints); ?> || {},
                employees: <?= hrms_view_json($employees); ?> || [],
                recent: <?= hrms_view_json($recent); ?> || [],
                date: <?= hrms_view_json($date); ?>
            };
            var statusOptions = <?= hrms_view_json($statusOptions); ?> || {};
            var body = root.querySelector('[data-table-body]');
            var recentBody = root.querySelector('[data-recent-body]');
            var empty = root.querySelector('[data-empty]');
            var recentEmpty = root.querySelector('[data-recent-empty]');

            function attEscape(value) {
                return String(value == null ? '' : value)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function attLabel(value) {
                value = String(value == null ? '' : value).trim();
                if (!value) return '—';
                return value.replace(/_/g, ' ').replace(/\b\w/g, function(m) { return m.toUpperCase(); });
            }

            function attStatusClass(value) {
                return String(value || '').toLowerCase().replace(/_/g, '-').replace(/\s+/g, '-');
            }

            function attInitials(name) {
                name = String(name || '').trim();
                if (!name) return '—';
                var parts = name.split(/\s+/);
                var first = (parts[0] || '').charAt(0).toUpperCase();
                var last = (parts[parts.length - 1] || '').charAt(0).toUpperCase();
                return (first + (last !== first ? last : '')).slice(0, 2);
            }

            function attDateLabel(value) {
                var date = new Date(String(value || '').replace(/-/g, '/') + ' 00:00:00');
                if (Number.isNaN(date.getTime())) return '—';
                return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            }

            function attTimeFromDateTime(value) {
                value = String(value || '');
                if (/^\d{2}:\d{2}/.test(value)) return value.slice(0, 5);
                var parts = value.split(' ');
                if (parts.length > 1 && /^\d{2}:\d{2}/.test(parts[1])) return parts[1].slice(0, 5);
                return '';
            }

            function normalizeTime(value) {
                value = String(value || '').trim();
                if (!value) return '';
                value = value.replace(/[^0-9:]/g, '');
                if (/^\d{1,2}:\d{1,2}$/.test(value)) {
                    var split = value.split(':');
                    var hh = Math.min(23, Math.max(0, parseInt(split[0], 10) || 0));
                    var mm = Math.min(59, Math.max(0, parseInt(split[1], 10) || 0));
                    return String(hh).padStart(2, '0') + ':' + String(mm).padStart(2, '0');
                }
                var digits = value.replace(/:/g, '');
                if (digits.length === 3) digits = '0' + digits;
                if (digits.length >= 4) {
                    var h = Math.min(23, Math.max(0, parseInt(digits.slice(0, 2), 10) || 0));
                    var m = Math.min(59, Math.max(0, parseInt(digits.slice(2, 4), 10) || 0));
                    return String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0');
                }
                return value;
            }

            function getEndpoint(name) {
                return state.endpoints && state.endpoints[name] ? String(state.endpoints[name]) : '';
            }

            function setLoading(isLoading) {
                root.classList.toggle('is-loading', !!isLoading);
                root.querySelectorAll('[data-action], [data-filter], [data-row-field], [data-row-check], [data-select-all], [data-date-part]').forEach(function(el) {
                    el.disabled = !!isLoading;
                });
            }

            function setSaving(isSaving) {
                root.classList.toggle('is-saving', !!isSaving);
                root.querySelectorAll('[data-action="save-selected"], [data-action="save-all"], [data-action="save-row"]').forEach(function(btn) {
                    btn.disabled = !!isSaving;
                });
            }

            function attShowToast(message, isError) {
                var toast = root.querySelector('[data-att-toast]');
                if (!toast) return;
                toast.textContent = message || '';
                toast.style.background = isError ? 'var(--ems-red)' : 'var(--ems-text-deep)';
                toast.classList.add('show');
                clearTimeout(root.__attToastTimer);
                root.__attToastTimer = setTimeout(function() { toast.classList.remove('show'); }, 3000);
            }

            function attRefreshIcons() {
                if (window.lucide && typeof window.lucide.createIcons === 'function') {
                    window.lucide.createIcons();
                }
            }

            function safeJson(text) {
                try { return text ? JSON.parse(text) : {}; }
                catch (e) { throw new Error(text || 'Invalid server response.'); }
            }

            async function attFetchJson(url, options) {
                var response = await fetch(url, Object.assign({
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                }, options || {}));
                var text = await response.text();
                var json = safeJson(text);
                if (!response.ok || json.success === false) {
                    throw new Error(json.message || json.error || 'Request failed.');
                }
                return json.data || json.result || json;
            }

            async function attPostJson(url, payload) {
                return attFetchJson(url, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(payload || {})
                });
            }

            function currentDateValue() {
                var input = root.querySelector('[data-filter="date"]');
                return input && input.value ? input.value : (state.date || new Date().toISOString().slice(0, 10));
            }

            function syncDatePartsFromValue(value) {
                var parts = String(value || '').split('-');
                if (parts.length !== 3) return;
                var year = root.querySelector('[data-date-part="year"]');
                var month = root.querySelector('[data-date-part="month"]');
                var day = root.querySelector('[data-date-part="day"]');
                if (year) year.value = parts[0];
                if (month) month.value = parts[1];
                if (day) day.value = parts[2];
            }

            function syncDateValueFromParts() {
                var year = root.querySelector('[data-date-part="year"]');
                var month = root.querySelector('[data-date-part="month"]');
                var day = root.querySelector('[data-date-part="day"]');
                var input = root.querySelector('[data-filter="date"]');
                if (!year || !month || !day || !input) return currentDateValue();
                var y = year.value || new Date().getFullYear();
                var m = month.value || '01';
                var d = day.value || '01';
                var maxDay = new Date(parseInt(y, 10), parseInt(m, 10), 0).getDate();
                if (parseInt(d, 10) > maxDay) {
                    d = String(maxDay).padStart(2, '0');
                    day.value = d;
                }
                input.value = y + '-' + m + '-' + d;
                state.date = input.value;
                return input.value;
            }

            function collectFilters() {
                var data = { limit: 200, recent_limit: 30 };
                syncDateValueFromParts();
                root.querySelectorAll('[data-filter]').forEach(function(el) {
                    data[el.dataset.filter] = el.value || '';
                });
                if (!data.date) data.date = currentDateValue();
                return data;
            }

            function attQuery(params) {
                var query = new URLSearchParams();
                Object.keys(params || {}).forEach(function(key) {
                    var value = params[key];
                    if (value !== undefined && value !== null && String(value) !== '' && String(value) !== '0') {
                        query.set(key, value);
                    }
                });
                return query.toString();
            }

            function normalizePayload(payload) {
                payload = payload || {};
                if (payload.manual_attendance && typeof payload.manual_attendance === 'object') payload = payload.manual_attendance;
                if (payload.data && typeof payload.data === 'object' && !payload.employees && !payload.rows && !payload.recent_entries) payload = payload.data;

                var employees = [];
                if (Array.isArray(payload.employees)) employees = payload.employees;
                else if (Array.isArray(payload.rows)) employees = payload.rows;
                else if (Array.isArray(payload.records)) employees = payload.records;
                else if (Array.isArray(payload.users)) employees = payload.users;

                var recent = [];
                if (Array.isArray(payload.recent_entries)) recent = payload.recent_entries;
                else if (Array.isArray(payload.recent)) recent = payload.recent;
                else if (Array.isArray(payload.manual_entries)) recent = payload.manual_entries;

                return { date: payload.date || payload.attendance_date || currentDateValue(), employees: employees, recent_entries: recent };
            }

            function statusOptionsHtml(current) {
                current = String(current || 'present');
                var html = '';
                var hasCurrent = false;
                Object.keys(statusOptions || {}).forEach(function(value) {
                    if (String(value) === current) hasCurrent = true;
                    html += '<option value="' + attEscape(value) + '"' + (String(value) === current ? ' selected' : '') + '>' + attEscape(statusOptions[value]) + '</option>';
                });
                if (!hasCurrent && current) html = '<option value="' + attEscape(current) + '" selected>' + attEscape(attLabel(current)) + '</option>' + html;
                return html;
            }

            function renderEmployees(rows) {
                rows = Array.isArray(rows) ? rows : [];
                state.employees = rows;
                if (!body) return;

                body.innerHTML = rows.map(function(row) {
                    var userId = row.user_id || row.employee_id || row.id || '';
                    var displayName = row.display_name || row.employee_name || row.name || '—';
                    var code = row.employee_code || row.emp_code || row.code || '—';
                    var branch = row.branch_name || '';
                    var shiftName = row.shift_name || row.shift || '—';
                    var shiftId = row.shift_id || '';
                    var current = row.current_status || row.status || row.attendance_status || 'absent';
                    var checkIn = attTimeFromDateTime(row.check_in_at || row.check_in || row.first_in || '');
                    var checkOut = attTimeFromDateTime(row.check_out_at || row.check_out || row.last_out || '');

                    return '<tr data-user-id="' + attEscape(userId) + '">' +
                        '<td class="ma-select-cell"><input type="checkbox" class="ma-check" data-row-check aria-label="Select ' + attEscape(displayName) + '"></td>' +
                        '<td class="ma-employee-cell" data-label="Employee"><div class="ma-employee"><span class="ma-avatar">' + attEscape(attInitials(displayName)) + '</span><span><strong class="hrms-user-profile-link" data-hrms-profile-user-id="' + attEscape(userId) + '" data-hrms-profile-user-name="' + attEscape(displayName) + '">' + attEscape(displayName) + '</strong><small>' + attEscape(code + (branch ? ' • ' + branch : '')) + '</small></span></div></td>' +
                        '<td class="ma-status-cell" data-label="Mark As"><select class="ma-row-select" data-row-field="status" aria-label="Mark attendance status">' + statusOptionsHtml(current) + '</select><span class="ma-cell-sub">Now: ' + attEscape(attLabel(current)) + '</span></td>' +
                        '<td class="ma-punch-cell" data-label="In / Out"><div class="ma-time-pair"><label class="ma-time-box"><span>In</span><input type="text" inputmode="numeric" maxlength="5" class="ma-time-input" data-row-field="check_in_time" placeholder="09:30" value="' + attEscape(checkIn) + '"></label><label class="ma-time-box"><span>Out</span><input type="text" inputmode="numeric" maxlength="5" class="ma-time-input" data-row-field="check_out_time" placeholder="18:30" value="' + attEscape(checkOut) + '"></label></div></td>' +
                        '<td class="ma-shift-cell" data-label="Shift"><input type="hidden" data-row-field="shift_id" value="' + attEscape(shiftId) + '"><span class="ma-shift-text">' + attEscape(shiftName) + '</span></td>' +
                        '<td class="ma-note-cell" data-label="Reason"><input type="text" class="ma-note-input" data-row-field="reason" placeholder="Reason / note"></td>' +
                        '<td class="ma-action-cell" data-label="Action"><button type="button" class="ma-btn ma-btn-soft ma-btn-tiny" data-action="save-row"><i data-lucide="save"></i>Save</button></td>' +
                        '</tr>';
                }).join('');

                if (empty) empty.classList.toggle('is-visible', rows.length === 0);
                var info = root.querySelector('[data-footer-info]');
                if (info) info.textContent = 'Loaded ' + rows.length.toLocaleString() + ' employees for ' + attDateLabel(currentDateValue());
                root.querySelectorAll('[data-loaded-count]').forEach(function(el) { el.textContent = rows.length.toLocaleString(); });
                renderStatusSummary(rows);
                var selectAll = root.querySelector('[data-select-all]');
                if (selectAll) { selectAll.checked = false; selectAll.indeterminate = false; }
                updateSelectedCount();
                attRefreshIcons();
            }

            function renderStatusSummary(rows) {
                var counts = { present: 0, late: 0, absent: 0 };
                rows.forEach(function(row) {
                    var status = String(row.current_status || row.status || row.attendance_status || 'absent');
                    if (counts[status] !== undefined) counts[status]++;
                });
                Object.keys(counts).forEach(function(key) {
                    root.querySelectorAll('[data-summary-status="' + key + '"]').forEach(function(el) {
                        el.textContent = counts[key].toLocaleString();
                    });
                });
            }

            function renderRecent(rows) {
                rows = Array.isArray(rows) ? rows : [];
                state.recent = rows;
                if (!recentBody) return;
                recentBody.innerHTML = rows.map(function(row) {
                    var name = row.display_name || row.employee_name || row.name || '—';
                    var code = row.employee_code || row.emp_code || '';
                    var status = row.attendance_status || row.status || 'present';
                    var validation = row.validation_status || row.approval_status || 'applied';
                    var createdBy = row.created_by_name || row.updated_by_name || row.admin_name || '—';
                    var dateText = attDateLabel(row.attendance_date || row.date || currentDateValue());
                    return '<article class="ma-recent-item">' +
                        '<div><span class="ma-cell-title">' + attEscape(name) + '</span><span class="ma-cell-sub">' + attEscape(code) + '</span></div>' +
                        '<div><span class="ma-status-pill ' + attStatusClass(status) + '">' + attEscape(attLabel(status)) + '</span><span class="ma-cell-sub">' + attEscape(dateText) + '</span></div>' +
                        '<div><span class="ma-cell-sub">' + attEscape(row.reason || row.manual_reason || row.remarks || '—') + '</span></div>' +
                        '<div><span class="ma-status-pill ' + attStatusClass(validation) + '">' + attEscape(attLabel(validation)) + '</span><span class="ma-cell-sub">' + attEscape(createdBy) + '</span></div>' +
                        '</article>';
                }).join('');
                if (recentEmpty) recentEmpty.classList.toggle('is-visible', rows.length === 0);
                root.querySelectorAll('[data-recent-count]').forEach(function(el) { el.textContent = rows.length.toLocaleString(); });
            }

            function updateSelectedCount() {
                var selected = root.querySelectorAll('[data-row-check]:checked').length;
                var total = root.querySelectorAll('[data-row-check]').length;
                root.querySelectorAll('[data-selected-count]').forEach(function(el) { el.textContent = selected.toLocaleString(); });
                root.querySelectorAll('[data-selected-count-badge]').forEach(function(el) { el.textContent = '(' + selected.toLocaleString() + ')'; });
                var selectAll = root.querySelector('[data-select-all]');
                if (selectAll) {
                    selectAll.checked = total > 0 && selected === total;
                    selectAll.indeterminate = selected > 0 && selected < total;
                }
            }

            function rowPayload(tr) {
                if (!tr) return null;
                var userId = tr.dataset.userId || '';
                var payload = { user_id: userId, employee_id: userId, attendance_date: currentDateValue(), date: currentDateValue() };
                tr.querySelectorAll('[data-row-field]').forEach(function(el) { payload[el.dataset.rowField] = el.value || ''; });
                payload.check_in_time = normalizeTime(payload.check_in_time || '');
                payload.check_out_time = normalizeTime(payload.check_out_time || '');
                payload.attendance_status = payload.status || 'present';
                payload.manual_reason = payload.reason || '';
                return payload;
            }

            function selectedRowPayloads() {
                var rows = [];
                root.querySelectorAll('[data-row-check]:checked').forEach(function(check) {
                    var payload = rowPayload(check.closest('tr'));
                    if (payload && payload.user_id) rows.push(payload);
                });
                return rows;
            }

            function allRowPayloads() {
                var rows = [];
                root.querySelectorAll('[data-table-body] tr').forEach(function(tr) {
                    var payload = rowPayload(tr);
                    if (payload && payload.user_id) rows.push(payload);
                });
                return rows;
            }

            async function loadData() {
                var url = getEndpoint('manual_data');
                if (!url) {
                    syncDateValueFromParts();
                    renderEmployees(state.employees || []);
                    renderRecent(state.recent || []);
                    attShowToast('Manual attendance data endpoint missing from controller.', true);
                    return;
                }
                try {
                    setLoading(true);
                    var filters = collectFilters();
                    var qs = attQuery(filters);
                    var data = await attFetchJson(url + (qs ? '?' + qs : ''));
                    var payload = normalizePayload(data);
                    state.date = payload.date || filters.date;
                    var dateInput = root.querySelector('[data-filter="date"]');
                    if (dateInput && state.date) dateInput.value = state.date;
                    syncDatePartsFromValue(state.date);
                    renderEmployees(payload.employees);
                    renderRecent(payload.recent_entries);
                } catch (e) {
                    attShowToast(e.message || 'Unable to load manual attendance data.', true);
                } finally {
                    setLoading(false);
                }
            }

            async function saveRows(rows, preferSingle) {
                rows = Array.isArray(rows) ? rows.filter(function(row) { return row && row.user_id; }) : [];
                if (!rows.length) {
                    attShowToast('Select at least one employee.', true);
                    return;
                }
                var bulkUrl = getEndpoint('manual_bulk_save');
                var singleUrl = getEndpoint('manual_save');
                if (!bulkUrl && !singleUrl) {
                    attShowToast('Manual attendance save endpoint missing from controller.', true);
                    return;
                }
                try {
                    setSaving(true);
                    if ((preferSingle || rows.length === 1) && singleUrl) {
                        await attPostJson(singleUrl, rows[0]);
                    } else if (bulkUrl) {
                        await attPostJson(bulkUrl, {
                            attendance_date: currentDateValue(),
                            date: currentDateValue(),
                            items: rows,
                            rows: rows,
                            entry_mode: rows.length > 1 ? 'bulk' : 'single',
                            source: 'manual',
                            remarks: 'Manual attendance updated from admin page'
                        });
                    } else {
                        for (var i = 0; i < rows.length; i++) await attPostJson(singleUrl, rows[i]);
                    }
                    attShowToast(rows.length.toLocaleString() + ' manual attendance row(s) saved.');
                    await loadData();
                } catch (e) {
                    attShowToast(e.message || 'Unable to save manual attendance.', true);
                } finally {
                    setSaving(false);
                }
            }

            root.addEventListener('click', function(e) {
                var btn = e.target.closest('[data-action]');
                if (!btn) return;
                var action = btn.dataset.action;
                if (action === 'reload') { loadData(); return; }
                if (action === 'clear') {
                    root.querySelectorAll('[data-filter]').forEach(function(el) { if (el.dataset.filter !== 'date') el.value = ''; });
                    loadData();
                    return;
                }
                if (action === 'pick-import-file') {
                    var fileInput = root.querySelector('[data-import-form] input[type="file"]');
                    if (fileInput) fileInput.click();
                    return;
                }
                if (action === 'save-row') {
                    var tr = btn.closest('tr');
                    var payload = rowPayload(tr);
                    if (payload) saveRows([payload], true);
                    return;
                }
                if (action === 'save-selected') { saveRows(selectedRowPayloads(), false); return; }
                if (action === 'save-all') { saveRows(allRowPayloads(), false); }
            });

            root.addEventListener('change', function(e) {
                if (!e.target) return;
                if (e.target.matches('[data-date-part]')) {
                    syncDateValueFromParts();
                    clearTimeout(root.__manualFilterTimer);
                    root.__manualFilterTimer = setTimeout(loadData, 0);
                    return;
                }
                if (e.target.matches('[data-row-check]')) { updateSelectedCount(); return; }
                if (e.target.matches('[data-row-field]')) {
                    var tr = e.target.closest('tr');
                    var check = tr ? tr.querySelector('[data-row-check]') : null;
                    if (check) check.checked = true;
                    if (tr) tr.classList.add('ma-row-dirty');
                    updateSelectedCount();
                    return;
                }
                if (e.target.matches('[data-filter]')) {
                    clearTimeout(root.__manualFilterTimer);
                    root.__manualFilterTimer = setTimeout(loadData, 0);
                }
            });

            root.addEventListener('input', function(e) {
                if (!e.target) return;
                if (e.target.matches('[data-filter="search"]')) {
                    clearTimeout(root.__manualFilterTimer);
                    root.__manualFilterTimer = setTimeout(loadData, 300);
                    return;
                }
                if (e.target.matches('.ma-time-input')) {
                    var value = e.target.value.replace(/[^0-9:]/g, '').slice(0, 5);
                    e.target.value = value;
                }
            });

            root.addEventListener('blur', function(e) {
                if (e.target && e.target.matches('.ma-time-input')) {
                    e.target.value = normalizeTime(e.target.value);
                    var tr = e.target.closest('tr');
                    var check = tr ? tr.querySelector('[data-row-check]') : null;
                    if (check) check.checked = true;
                    if (tr) tr.classList.add('ma-row-dirty');
                    updateSelectedCount();
                }
            }, true);

            var selectAll = root.querySelector('[data-select-all]');
            if (selectAll) {
                selectAll.addEventListener('change', function() {
                    root.querySelectorAll('[data-row-check]').forEach(function(check) { check.checked = selectAll.checked; });
                    updateSelectedCount();
                });
            }

            var importForm = root.querySelector('[data-import-form]');
            if (importForm) {
                var importFileInput = importForm.querySelector('input[type="file"]');
                var importFileName = root.querySelector('[data-import-file-name]');
                if (importFileInput) {
                    importFileInput.addEventListener('change', function() {
                        var fileName = importFileInput.files && importFileInput.files.length ? importFileInput.files[0].name : 'No file selected';
                        if (importFileName) importFileName.textContent = fileName;
                        if (importFileInput.files && importFileInput.files.length) {
                            if (typeof importForm.requestSubmit === 'function') importForm.requestSubmit();
                            else importForm.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
                        }
                    });
                }
                importForm.addEventListener('submit', async function(e) {
                    e.preventDefault();
                    var importUrl = getEndpoint('manual_import');
                    if (!importUrl) { attShowToast('Manual attendance import endpoint missing from controller.', true); return; }
                    var fileInput = importForm.querySelector('input[type="file"]');
                    if (fileInput && !fileInput.value) { attShowToast('Please choose a CSV file before import.', true); return; }
                    var form = new FormData(importForm);
                    form.set('attendance_date', currentDateValue());
                    form.set('date', currentDateValue());
                    try {
                        setSaving(true);
                        var response = await fetch(importUrl, { method: 'POST', credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, body: form });
                        var text = await response.text();
                        var json = safeJson(text);
                        if (!response.ok || json.success === false) throw new Error(json.message || json.error || 'Import failed.');
                        attShowToast('Attendance import completed.');
                        importForm.reset();
                        if (importFileName) importFileName.textContent = 'No file selected';
                        await loadData();
                    } catch (err) {
                        attShowToast(err.message || 'Unable to import manual attendance.', true);
                    } finally {
                        setSaving(false);
                    }
                });
            }

            document.addEventListener('hrms:global-date-change', function(event) {
                var incomingDate = event && event.detail ? (event.detail.date || event.detail.value || '') : '';
                if (!incomingDate) return;
                var dateInput = root.querySelector('[data-filter="date"]');
                if (dateInput) {
                    dateInput.value = incomingDate;
                    state.date = incomingDate;
                    syncDatePartsFromValue(incomingDate);
                    loadData();
                }
            });

            syncDatePartsFromValue(currentDateValue());
            syncDateValueFromParts();
            updateSelectedCount();
            attRefreshIcons();
            loadData();
        })();
    </script>
</section>
