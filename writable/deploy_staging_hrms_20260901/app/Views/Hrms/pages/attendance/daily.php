<?php

/**
 * HRMS Daily Attendance partial
 * Database-driven. No dummy data.
 * Loaded into #appContent by HRMS_Assets/js/hrms.js.
 * UI redesigned: compact header, smart filters, KPI strip, no horizontal scroll.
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
        $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
        if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
            $flags |= JSON_INVALID_UTF8_SUBSTITUTE;
        }
        $json = json_encode($value, $flags);
        if ($json === false) {
            log_message('error', 'HRMS daily attendance JSON encode failed: ' . json_last_error_msg());
            $json = '{}';
        }

        return $json;
    }
}

if (!function_exists('hrms_selected_attr')) {
    function hrms_selected_attr($expected, $actual): string
    {
        return (string) $expected === (string) $actual ? ' selected' : '';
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


if (!function_exists('hrms_attendance_source_label')) {
    function hrms_attendance_source_label(array $row): string
    {
        $key = strtolower(trim((string) ($row['attendance_source_key'] ?? $row['source'] ?? 'pending')));
        $key = str_replace(['-', ' '], '_', $key);
        $map = [
            'device_field' => 'Device + Field',
            'device_field_pending' => 'Device + Field Review',
            'device_field_tracking' => 'Device + Field Tracking',
            'field_work' => 'Mobile / Field Attendance',
            'field_work_pending' => 'Field Review',
            'field_work_tracking' => 'Field Tracking Active',
            'device_incomplete' => 'Device Incomplete',
            'evidence_exception' => 'Evidence Review',
            'device' => 'Device',
            'manual' => 'Manual',
            'bulk_import' => 'Bulk Import',
            'correction' => 'Correction',
            'system' => 'System',
            'pending' => 'Pending',
        ];
        return $map[$key] ?? hrms_attendance_label($key);
    }
}

if (!function_exists('hrms_attendance_evidence_label')) {
    function hrms_attendance_evidence_label($value): string
    {
        $value = strtolower(trim((string) $value));
        if ($value === '') {
            return '';
        }
        $map = [
            'manager_approved' => 'Manager Approved',
            'auto_resolved' => 'Auto Resolved',
            'verified' => 'Verified',
            'pending_review' => 'Pending Review',
            'tracking_active' => 'Tracking Active',
            'tracking_stopped' => 'Tracking Stopped',
            'exception' => 'Exception',
            'derived' => 'Derived',
        ];
        return $map[$value] ?? hrms_attendance_label($value);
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


if (!function_exists('hrms_attendance_photo_url')) {
    function hrms_attendance_photo_url(array $row): string
    {
        $keys = [
            'profile_photo_url',
            'profile_photo_path',
            'photo_url',
            'avatar_url',
            'employee_photo_url',
            'profile_image_url',
            'profile_image',
            'photo',
        ];

        foreach ($keys as $key) {
            $value = trim((string) ($row[$key] ?? ''));
            if ($value === '') {
                continue;
            }

            if (preg_match('#^(https?:)?//#i', $value) || strpos($value, 'data:image') === 0 || strpos($value, '/') === 0) {
                return $value;
            }

            if (function_exists('base_url')) {
                return base_url($value);
            }

            return $value;
        }

        return '';
    }
}

if (!function_exists('hrms_normalize_attendance_status')) {
    function hrms_normalize_attendance_status($status): string
    {
        $status = strtolower(trim((string) $status));
        $status = str_replace(['-', ' '], '_', $status);

        $map = [
            '' => 'pending',
            'null' => 'pending',
            'none' => 'pending',
            'not_marked' => 'pending',
            'not_confirmed' => 'pending',
            'unconfirmed' => 'pending',
            'no_record' => 'pending',
            'pending_attendance' => 'pending',
            'pending_approval' => 'pending',
            'leave' => 'on_leave',
            'onleave' => 'on_leave',
            'weekoff' => 'week_off',
            'weekly_off' => 'week_off',
            'missedpunch' => 'missed_punch',
            'missed' => 'missed_punch',
            'halfday' => 'half_day',
            'half' => 'half_day',
            'wfh' => 'work_from_home',
        ];

        return $map[$status] ?? ($status !== '' ? $status : 'pending');
    }
}

if (!function_exists('hrms_percent')) {
    function hrms_percent($value, $total): string
    {
        $value = (float) ($value ?? 0);
        $total = (float) ($total ?? 0);

        if ($total <= 0) {
            return '0';
        }

        $percent = ($value / $total) * 100;
        return rtrim(rtrim(number_format($percent, 1, '.', ''), '0'), '.');
    }
}

if (!function_exists('hrms_format_minutes')) {
    function hrms_format_minutes($minutes): string
    {
        $minutes = (int) ($minutes ?? 0);
        if ($minutes <= 0) {
            return '—';
        }

        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;

        if ($hours > 0 && $mins > 0) {
            return $hours . 'h ' . $mins . 'm';
        }
        if ($hours > 0) {
            return $hours . 'h';
        }
        return $mins . 'm';
    }
}

if (!function_exists('hrms_daily_stats_normalized')) {
    function hrms_daily_stats_normalized(array $rows, array $stats, int $totalEmployees): array
    {
        $statusCounts = [
            'present_count' => 0,
            'late_count' => 0,
            'absent_count' => 0,
            'on_leave_count' => 0,
            'week_off_count' => 0,
            'missed_punch_count' => 0,
            'half_day_count' => 0,
            'holiday_count' => 0,
            'work_from_home_count' => 0,
            'pending_count' => 0,
        ];

        foreach ($rows as $row) {
            $status = hrms_normalize_attendance_status($row['status'] ?? ($row['attendance_status'] ?? ''));
            $key = $status . '_count';
            if (array_key_exists($key, $statusCounts)) {
                $statusCounts[$key]++;
            }
            if ($status !== 'late' && (int) ($row['late_minutes'] ?? 0) > 0) {
                $statusCounts['late_count']++;
            }
        }

        $aliases = [
            'total_employees' => ['total_employees', 'total_staff', 'employees_total', 'filtered_employee_count', 'employee_count', 'total'],
            'present_count' => ['present_count', 'present', 'present_total'],
            'late_count' => ['late_count', 'late', 'late_total'],
            'absent_count' => ['absent_count', 'absent', 'absent_total'],
            'on_leave_count' => ['on_leave_count', 'leave_count', 'on_leave', 'leave', 'leave_total'],
            'week_off_count' => ['week_off_count', 'weekoff_count', 'week_off', 'weekoff', 'weekly_off_count'],
            'missed_punch_count' => ['missed_punch_count', 'missed_punch', 'missed_count'],
            'half_day_count' => ['half_day_count', 'half_day', 'halfday_count'],
            'holiday_count' => ['holiday_count', 'holiday'],
            'work_from_home_count' => ['work_from_home_count', 'wfh_count', 'work_from_home'],
            'pending_count' => ['pending_count', 'pending_attendance_count', 'pending_attendance', 'unconfirmed_count', 'not_marked_count', 'no_record_count'],
        ];

        $normalized = [];
        foreach ($aliases as $target => $sourceKeys) {
            $value = null;
            foreach ($sourceKeys as $sourceKey) {
                if (array_key_exists($sourceKey, $stats) && $stats[$sourceKey] !== '' && $stats[$sourceKey] !== null) {
                    $value = $stats[$sourceKey];
                    break;
                }
            }
            if ($value === null && array_key_exists($target, $statusCounts)) {
                $value = $statusCounts[$target];
            }
            $normalized[$target] = (int) ($value ?? 0);
        }

        if ($normalized['total_employees'] <= 0) {
            $normalized['total_employees'] = $totalEmployees > 0 ? $totalEmployees : count($rows);
        }

        $normalized['leave_count'] = $normalized['on_leave_count'];

        foreach (['present', 'late', 'absent', 'on_leave', 'week_off', 'pending'] as $name) {
            $countKey = $name . '_count';
            $percentKey = $name . '_percent';
            $legacyPercentKey = $name === 'on_leave' ? 'leave_percent' : $percentKey;
            $serverKey = isset($stats[$percentKey]) ? $percentKey : $legacyPercentKey;
            $normalized[$percentKey] = isset($stats[$serverKey]) && $stats[$serverKey] !== ''
                ? rtrim(rtrim(number_format((float) $stats[$serverKey], 1, '.', ''), '0'), '.')
                : hrms_percent($normalized[$countKey] ?? 0, $normalized['total_employees']);
            if ($name === 'on_leave') {
                $normalized['leave_percent'] = $normalized[$percentKey];
            }
        }

        return $normalized;
    }
}

$daily = is_array($daily_attendance ?? null) ? $daily_attendance : [];
$filters = is_array($attendance_filters ?? null) ? $attendance_filters : [];
$endpoints = is_array($attendance_endpoints ?? null) ? $attendance_endpoints : [];
$context = is_array($attendance_context ?? null) ? $attendance_context : [];
$selectedFilters = is_array($daily['filters'] ?? null) ? $daily['filters'] : [];
$rows = is_array($daily['rows'] ?? null) ? $daily['rows'] : [];
$stats = is_array($daily['stats'] ?? null) ? $daily['stats'] : (is_array($daily['summary'] ?? null) ? $daily['summary'] : []);
$date = (string) ($daily['date'] ?? $context['today'] ?? date('Y-m-d'));
$totalRows = (int) (
    $daily['total_employees']
    ?? $daily['filtered_employee_count']
    ?? $stats['total_employees']
    ?? $daily['total']
    ?? count($rows)
);
$stats = hrms_daily_stats_normalized($rows, $stats, $totalRows);
$totalRows = (int) ($stats['total_employees'] ?? $totalRows);

$statusOptions = [
    '' => 'All Status',
    'present' => 'Present',
    'late' => 'Late',
    'absent' => 'Absent',
    'pending' => 'Pending',
    'missed_punch' => 'Missed Punch',
    'on_leave' => 'On Leave',
    'week_off' => 'Week Off',
    'half_day' => 'Half Day',
    'work_from_home' => 'WFH',
    'holiday' => 'Holiday',
];

$statCards = [
    ['key' => 'total_employees', 'label' => 'Total Staff', 'icon' => 'users-round', 'tone' => 'base', 'sub' => 'Filtered staff'],
    ['key' => 'present_count', 'label' => 'Present', 'icon' => 'badge-check', 'tone' => 'good', 'sub' => 'Checked in'],
    ['key' => 'late_count', 'label' => 'Late', 'icon' => 'timer', 'tone' => 'warn', 'sub' => 'After grace'],
    ['key' => 'absent_count', 'label' => 'Absent', 'icon' => 'user-x', 'tone' => 'bad', 'sub' => 'Marked absent'],
    ['key' => 'pending_count', 'label' => 'Pending', 'icon' => 'circle-dashed', 'tone' => 'warn', 'sub' => 'No record yet'],
    ['key' => 'missed_punch_count', 'label' => 'Missed Punch', 'icon' => 'scan-line', 'tone' => 'info', 'sub' => 'Needs check'],
];

$quickStats = [
    ['key' => 'on_leave_count', 'label' => 'Leave'],
    ['key' => 'week_off_count', 'label' => 'Week Off'],
    ['key' => 'half_day_count', 'label' => 'Half Day'],
    ['key' => 'work_from_home_count', 'label' => 'WFH'],
    ['key' => 'holiday_count', 'label' => 'Holiday'],
];
?>

<section class="erp-page ad-page" data-att-daily-page>
    <style>
        /* Updated Daily Attendance UI - scoped and PHP 7.4 safe */
        .ad-page {
            --ad-surface: var(--ems-surface);
            --ad-surface-soft: var(--ems-surface-soft);
            --ad-control: var(--ems-control-bg, var(--ad-surface-soft));
            --ad-control-hover: var(--ems-control-hover-bg, var(--ad-surface-soft));
            --ad-text: var(--ems-text);
            --ad-text-deep: var(--ems-text-deep);
            --ad-muted: var(--ems-muted);
            --ad-border: var(--ems-border-card);
            --ad-border-control: var(--ems-border-control, var(--ad-border));
            --ad-focus: var(--ems-border-focus, var(--ad-primary));
            --ad-primary: var(--ems-primary);
            --ad-primary-soft: var(--ems-primary-soft);
            --ad-green: var(--ems-green);
            --ad-red: var(--ems-red);
            --ad-orange: var(--ems-orange);
            --ad-blue: var(--ems-blue, var(--ad-primary));
            --ad-purple: var(--ems-purple, var(--ad-primary));
            --ad-shadow: var(--ems-shadow-card);
            --ad-shadow-focus: var(--ems-shadow-focus);
            --ad-radius-xl: var(--ems-radius-md, 8px);
            --ad-radius-lg: var(--ems-radius-md, 8px);
            --ad-radius-md: var(--ems-radius-md, 8px);
            --ad-radius-sm: var(--ems-radius-sm, 6px);
            width: 100%;
            max-width: 100%;
            margin: 0;
            padding: 0;
            color: var(--ad-text);
            overflow-x: hidden;
        }

        .ad-page * { box-sizing: border-box; min-width: 0; }
        .ad-page.is-loading { pointer-events: none; }
        .ad-page.is-loading .ad-card,
        .ad-page.is-loading .ad-filter-panel,
        .ad-page.is-loading .ad-table-panel { opacity: .68; }
        .ad-page.is-loading [data-action="refresh"] svg { animation: adSpin .8s linear infinite; }
        @keyframes adSpin { to { transform: rotate(360deg); } }

        .ad-shell {
            display: grid;
            gap: 12px;
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
        }

        .ad-head,
        .ad-filter-panel,
        .ad-card,
        .ad-table-panel,
        .ad-drawer {
            background: var(--ad-surface);
            border: 1px solid var(--ad-border);
            border-radius: var(--ad-radius-xl);
            box-shadow: var(--ad-shadow);
        }

        .ad-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px;
        }

        .ad-title {
            display: flex;
            align-items: center;
            gap: 11px;
        }

        .ad-title-icon {
            width: 38px;
            height: 38px;
            display: grid;
            place-items: center;
            border-radius: var(--ad-radius-md);
            color: var(--ad-primary);
            background: color-mix(in srgb, var(--ad-primary) 10%, transparent);
            border: 1px solid color-mix(in srgb, var(--ad-primary) 18%, transparent);
            flex: 0 0 auto;
        }

        .ad-title-icon svg { width: 18px; height: 18px; stroke-width: 2; }

        .ad-title h2 {
            margin: 0;
            color: var(--ad-text-deep);
            font-size: 18px;
            line-height: 1.15;
            font-weight: 600;
            letter-spacing: -.025em;
        }

        .ad-title span {
            display: block;
            margin-top: 3px;
            color: var(--ad-muted);
            font-size: 12px;
            line-height: 1.2;
            font-weight: 550;
            display: flex;
            justify-content: center;
        }

        .ad-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            flex-wrap: wrap;
        }

        .ad-btn,
        .ad-icon-btn,
        .ad-input,
        .ad-select,
        .ad-search {
            min-height: 38px;
            border: 1px solid var(--ad-border-control);
            border-radius: var(--ad-radius-md);
            background: var(--ad-control);
            color: var(--ad-text-deep);
            outline: 0;
            font-size: 12.5px;
            font-weight: 550;
            transition: border-color .16s ease, box-shadow .16s ease, background .16s ease, transform .16s ease;
        }

        .ad-btn,
        .ad-icon-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 0 13px;
            cursor: pointer;
            white-space: nowrap;
        }

        .ad-btn:hover,
        .ad-icon-btn:hover,
        .ad-date-btn:hover {
            background: var(--ad-control-hover);
            border-color: var(--ems-border-control-hover);
            transform: translateY(-1px);
        }

        .ad-icon-btn {
            width: 38px;
            padding: 0;
            flex: 0 0 auto;
        }

        .ad-btn svg,
        .ad-icon-btn svg,
        .ad-search svg { width: 15px; height: 15px; stroke-width: 2; }

        .ad-date-wrap {
            position: relative;
            display: inline-flex;
            min-width: 164px;
        }

        .ad-date-btn {
            width: 100%;
            min-height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 0 13px;
            border: 1px solid var(--ad-border-control);
            border-radius: var(--ad-radius-md);
            background: var(--ad-control);
            color: var(--ad-text-deep);
            cursor: pointer;
            font-size: 12.5px;
            font-weight: 550;
        }

        .ad-date-input {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            pointer-events: none;
        }

        .ad-filter-panel { padding: 12px; }

        .ad-filter-grid {
            display: grid;
            grid-template-columns: minmax(190px, 1.25fr) repeat(5, minmax(126px, 1fr)) auto;
            gap: 9px;
            align-items: center;
        }

        .ad-field label {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
        }

        .ad-input,
        .ad-select {
            width: 100%;
            padding: 0 11px;
        }

        .ad-input:focus,
        .ad-select:focus,
        .ad-search:focus-within {
            border-color: var(--ad-focus);
            box-shadow: var(--ad-shadow-focus);
            background: var(--ad-surface);
        }

        .ad-search {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 0 11px;
        }

        .ad-search input {
            width: 100%;
            border: 0;
            outline: 0;
            background: transparent;
            color: var(--ad-text-deep);
            font-size: 12.5px;
            font-weight: 550;
        }

        .ad-stats {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 10px;
        }

        .ad-card {
            min-height: 86px;
            padding: 13px;
            display: flex;
            align-items: center;
            gap: 11px;
            overflow: hidden;
        }

        .ad-card-icon {
            width: 38px;
            height: 38px;
            display: grid;
            place-items: center;
            border-radius: var(--ad-radius-md);
            flex: 0 0 auto;
            color: var(--ad-primary);
            background: color-mix(in srgb, var(--ad-primary) 10%, transparent);
            border: 1px solid color-mix(in srgb, var(--ad-primary) 17%, transparent);
        }

        .ad-card.good .ad-card-icon { color: var(--ad-green); background: color-mix(in srgb, var(--ad-green) 10%, transparent); border-color: color-mix(in srgb, var(--ad-green) 18%, transparent); }
        .ad-card.warn .ad-card-icon { color: var(--ad-orange); background: color-mix(in srgb, var(--ad-orange) 12%, transparent); border-color: color-mix(in srgb, var(--ad-orange) 20%, transparent); }
        .ad-card.bad .ad-card-icon { color: var(--ad-red); background: color-mix(in srgb, var(--ad-red) 10%, transparent); border-color: color-mix(in srgb, var(--ad-red) 18%, transparent); }
        .ad-card.info .ad-card-icon { color: var(--ad-blue); background: color-mix(in srgb, var(--ad-blue) 10%, transparent); border-color: color-mix(in srgb, var(--ad-blue) 18%, transparent); }

        .ad-card-icon svg { width: 18px; height: 18px; stroke-width: 2; }

        .ad-card-text { flex: 1; }
        .ad-card-label {
            color: var(--ad-muted);
            font-size: 11px;
            line-height: 1.15;
            font-weight: 550;
        }
        .ad-card-value {
            margin-top: 6px;
            color: var(--ad-text-deep);
            font-size: 23px;
            line-height: 1;
            letter-spacing: -.035em;
            font-weight: 600;
        }
        .ad-card-sub {
            margin-top: 5px;
            color: var(--ad-muted);
            font-size: 10.5px;
            line-height: 1.2;
            font-weight: 550;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .ad-chip-row {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .ad-mini-chip {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            min-height: 30px;
            padding: 0 11px;
            border-radius: 5px;
            background: var(--ad-surface);
            border: 1px solid var(--ad-border);
            color: var(--ad-muted);
            box-shadow: var(--ad-shadow);
            font-size: 11.5px;
            font-weight: 550;
        }

        .ad-mini-chip strong {
            color: var(--ad-text-deep);
            font-weight: 600;
        }

        .ad-table-panel { overflow: hidden; }

        .ad-table-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 13px 14px;
            border-bottom: 1px solid var(--ad-border);
        }

        .ad-table-title strong {
            display: block;
            color: var(--ad-text-deep);
            font-size: 14.5px;
            line-height: 1.15;
            font-weight: 600;
        }

        .ad-table-title span {
            display: block;
            margin-top: 3px;
            color: var(--ad-muted);
            font-size: 11.5px;
            line-height: 1.25;
            font-weight: 550;
        }

        .ad-table-wrap {
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
            overflow-y: auto;
            max-height: 62vh;
        }

        .ad-table {
            width: 100%;
            min-width: 0;
            table-layout: fixed;
            border-collapse: separate;
            border-spacing: 0;
        }

        .ad-table th,
        .ad-table td {
            border-bottom: 1px solid var(--ad-border);
            text-align: left;
            vertical-align: middle;
        }

        .ad-table th {
            position: sticky;
            top: 0;
            z-index: 1;
            padding: 10px 12px;
            background: var(--ad-surface-soft);
            color: var(--ad-muted);
            font-size: 10.5px;
            line-height: 1;
            font-weight: 600;
            letter-spacing: .035em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .ad-table td {
            padding: 11px 12px;
            color: var(--ad-text);
            font-size: 12px;
            line-height: 1.35;
            font-weight: 550;
        }

        .ad-table tr { transition: background .14s ease; }
        .ad-table tbody tr:hover { background: var(--ad-surface-soft); }
        .ad-table tbody tr:last-child td { border-bottom: 0; }

        .ad-table tbody tr[data-employee-row] {
            cursor: pointer;
        }

        .ad-table tbody tr[data-employee-row]:focus-visible {
            outline: 0;
            box-shadow: inset 0 0 0 2px var(--ad-focus);
        }


        .ad-table th:nth-child(1), .ad-table td:nth-child(1) { width: 26%; }
        .ad-table th:nth-child(2), .ad-table td:nth-child(2) { width: 25%; }
        .ad-table th:nth-child(3), .ad-table td:nth-child(3) { width: 15%; }
        .ad-table th:nth-child(4), .ad-table td:nth-child(4) { width: 20%; }
        .ad-table th:nth-child(5), .ad-table td:nth-child(5) { width: 14%; }

        .ad-employee {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .ad-avatar {
            width: 34px;
            height: 34px;
            display: grid;
            place-items: center;
            border-radius: var(--ad-radius-md);
            background: var(--ems-primary);
            color: var(--ems-on-primary);
            font-size: 11px;
            line-height: 1;
            font-weight: 600;
            flex: 0 0 auto;
            overflow: hidden;
            border: 0;
        }

        .ad-avatar-btn {
            cursor: pointer;
            padding: 0;
            transition: transform .16s ease, box-shadow .16s ease;
        }

        .ad-avatar-btn:hover {
            transform: translateY(-1px);
            box-shadow: var(--ad-shadow-focus);
        }

        .ad-avatar img,
        .ad-profile-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .ad-avatar-fallback {
            display: grid;
            place-items: center;
            width: 100%;
            height: 100%;
        }

        .ad-avatar.has-image {
            background: var(--ad-surface-soft);
            color: var(--ad-text-deep);
            border: 1px solid var(--ad-border);
        }

        .ad-avatar.has-image .ad-avatar-fallback {
            display: none;
        }

        .ad-avatar.has-image.is-broken img {
            display: none;
        }

        .ad-avatar.has-image.is-broken .ad-avatar-fallback {
            display: grid;
        }

        .ad-main,
        .ad-sub,
        .ad-line {
            display: block;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .ad-main {
            color: var(--ad-text-deep);
            font-size: 12.5px;
            line-height: 1.25;
            font-weight: 600;
        }

        .ad-sub {
            margin-top: 2px;
            color: var(--ad-muted);
            font-size: 11px;
            line-height: 1.25;
            font-weight: 550;
        }

        .ad-stack {
            display: grid;
            gap: 3px;
        }

        .ad-line b {
            color: var(--ad-muted);
            font-size: 10.5px;
            font-weight: 600;
            margin-right: 4px;
        }

        .ad-status-cell {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .ad-status-wrap {
            min-width: 0;
        }

        .ad-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 24px;
            max-width: 100%;
            padding: 0 9px;
            border-radius: 5px;
            border: 1px solid transparent;
            font-size: 10.5px;
            line-height: 1;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .ad-badge.present { color: var(--ad-green); background: color-mix(in srgb, var(--ad-green) 11%, transparent); border-color: color-mix(in srgb, var(--ad-green) 20%, transparent); }
        .ad-badge.late,
        .ad-badge.pending,
        .ad-badge.missed-punch { color: var(--ad-orange); background: color-mix(in srgb, var(--ad-orange) 12%, transparent); border-color: color-mix(in srgb, var(--ad-orange) 22%, transparent); }
        .ad-badge.absent { color: var(--ad-red); background: color-mix(in srgb, var(--ad-red) 10%, transparent); border-color: color-mix(in srgb, var(--ad-red) 19%, transparent); }
        .ad-badge.on-leave,
        .ad-badge.week-off,
        .ad-badge.holiday,
        .ad-badge.half-day,
        .ad-badge.work-from-home { color: var(--ad-blue); background: color-mix(in srgb, var(--ad-blue) 10%, transparent); border-color: color-mix(in srgb, var(--ad-blue) 19%, transparent); }

        .ad-source {
            display: block;
            margin-top: 4px;
            color: var(--ad-muted);
            font-size: 10.5px;
            line-height: 1.1;
            font-weight: 550;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .ad-view-btn {
            width: 30px;
            height: 30px;
            border: 1px solid var(--ad-border-control);
            border-radius: var(--ad-radius-sm);
            background: var(--ad-control);
            color: var(--ad-text-deep);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex: 0 0 auto;
        }

        .ad-view-btn svg { width: 14px; height: 14px; stroke-width: 2; }
        .ad-view-btn:hover { background: var(--ad-control-hover); border-color: var(--ems-border-control-hover); }

        .ad-empty {
            display: none;
            padding: 36px 18px;
            text-align: center;
            color: var(--ad-muted);
            font-size: 13px;
            font-weight: 550;
        }
        .ad-empty.is-visible { display: block; }

        .ad-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 14px;
            border-top: 1px solid var(--ad-border);
            color: var(--ad-muted);
            font-size: 11.5px;
            font-weight: 550;
        }
        .ad-footer strong { color: var(--ad-text-deep); font-weight: 600; }

        .ad-drawer-mask {
            position: fixed;
            inset: 0;
            z-index: 99990;
            display: none;
            background: color-mix(in srgb, var(--ems-backdrop, var(--ad-text-deep)) 62%, transparent);
            padding: 18px;
        }
        .ad-drawer-mask.is-open {
            display: flex;
            justify-content: flex-end;
        }
        .ad-drawer {
            width: min(430px, 100%);
            max-height: 100%;
            overflow-y: auto;
            padding: 14px;
        }
        .ad-drawer-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--ad-border);
        }
        .ad-drawer-head strong {
            color: var(--ad-text-deep);
            font-size: 15px;
            line-height: 1.2;
            font-weight: 600;
        }
        .ad-drawer-body { display: grid; gap: 10px; padding-top: 12px; }
        .ad-detail-card {
            padding: 12px;
            border-radius: var(--ad-radius-lg);
            border: 1px solid var(--ad-border);
            background: var(--ad-surface-soft);
        }
        .ad-detail-card span {
            display: block;
            color: var(--ad-muted);
            font-size: 10.5px;
            line-height: 1.1;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .03em;
        }
        .ad-detail-card strong,
        .ad-detail-card p {
            margin: 5px 0 0;
            color: var(--ad-text-deep);
            font-size: 12.5px;
            line-height: 1.45;
            font-weight: 550;
        }
        .ad-detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .ad-profile-popover {
            position: fixed;
            z-index: 99998;
            width: min(360px, calc(100vw - 28px));
            display: none;
            padding: 12px;
            border: 1px solid var(--ad-border);
            border-radius: var(--ad-radius-md);
            background: var(--ad-surface);
            color: var(--ad-text);
            box-shadow: var(--ad-shadow);
        }

        .ad-profile-popover.is-open {
            display: block;
        }

        .ad-profile-head {
            display: flex;
            gap: 12px;
            align-items: flex-start;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--ad-border);
        }

        .ad-profile-photo {
            width: 58px;
            height: 58px;
            display: grid;
            place-items: center;
            flex: 0 0 auto;
            overflow: hidden;
            border-radius: var(--ad-radius-md);
            border: 1px solid var(--ad-border);
            background: var(--ad-surface-soft);
            color: var(--ad-text-deep);
            font-size: 14px;
            font-weight: 600;
        }

        .ad-profile-photo.has-image .ad-avatar-fallback {
            display: none;
        }

        .ad-profile-photo.has-image.is-broken img {
            display: none;
        }

        .ad-profile-photo.has-image.is-broken .ad-avatar-fallback {
            display: grid;
        }

        .ad-profile-copy {
            min-width: 0;
            flex: 1;
        }

        .ad-profile-copy strong {
            display: block;
            color: var(--ad-text-deep);
            font-size: 14px;
            line-height: 1.2;
            font-weight: 600;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .ad-profile-copy span {
            display: block;
            margin-top: 3px;
            color: var(--ad-muted);
            font-size: 11.5px;
            font-weight: 550;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .ad-profile-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
            padding: 10px 0;
        }

        .ad-profile-item {
            padding: 9px;
            border-radius: var(--ad-radius-sm);
            border: 1px solid var(--ad-border);
            background: var(--ad-surface-soft);
        }

        .ad-profile-item span {
            display: block;
            color: var(--ad-muted);
            font-size: 10px;
            font-weight: 600;
            letter-spacing: .03em;
            text-transform: uppercase;
        }

        .ad-profile-item strong {
            display: block;
            margin-top: 4px;
            color: var(--ad-text-deep);
            font-size: 12px;
            font-weight: 600;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .ad-profile-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }

        .ad-toast {
            position: fixed;
            right: 22px;
            bottom: 22px;
            z-index: 99999;
            max-width: 360px;
            padding: 12px 14px;
            border-radius: var(--ad-radius-lg);
            background: var(--ad-text-deep);
            color: var(--ems-on-primary);
            box-shadow: var(--ad-shadow);
            transform: translateY(16px);
            opacity: 0;
            pointer-events: none;
            transition: .2s ease;
            font-size: 12.5px;
            font-weight: 550;
        }
        .ad-toast.show { transform: translateY(0); opacity: 1; }
        .ad-toast.error { background: var(--ad-red); }

        @media (max-width: 1280px) {
            .ad-filter-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .ad-filter-clear { grid-column: auto; }
            .ad-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }

        @media (max-width: 860px) {
            .ad-head { align-items: flex-start; flex-direction: column; }
            .ad-actions, .ad-date-wrap, .ad-btn { width: 100%; }
            .ad-actions { display: grid; grid-template-columns: 1fr 1fr auto; }
            .ad-filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .ad-search-field { grid-column: 1 / -1; }
            .ad-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .ad-table-head { flex-direction: column; align-items: flex-start; }
            .ad-table-wrap { max-height: none; }
            .ad-table th:nth-child(3), .ad-table td:nth-child(3) { display: none; }
            .ad-table th:nth-child(1), .ad-table td:nth-child(1) { width: 34%; }
            .ad-table th:nth-child(2), .ad-table td:nth-child(2) { width: 28%; }
            .ad-table th:nth-child(4), .ad-table td:nth-child(4) { width: 22%; }
            .ad-table th:nth-child(5), .ad-table td:nth-child(5) { width: 16%; }
        }

        @media (max-width: 620px) {
            .ad-filter-grid,
            .ad-stats,
            .ad-detail-grid,
            .ad-profile-grid,
            .ad-profile-actions { grid-template-columns: 1fr; }
            .ad-actions { grid-template-columns: 1fr; }
            .ad-table thead { display: none; }
            .ad-table, .ad-table tbody, .ad-table tr, .ad-table td { display: block; width: 100% !important; }
            .ad-table tr {
                padding: 11px;
                border-bottom: 1px solid var(--ad-border);
            }
            .ad-table td {
                padding: 7px 0;
                border-bottom: 0;
            }
            .ad-status-cell { align-items: flex-start; }
            .ad-footer { flex-direction: column; align-items: flex-start; }
            .ad-drawer-mask { padding: 10px; }
            .ad-toast { left: 14px; right: 14px; bottom: 14px; max-width: none; }
        }
    
        /* Daily Attendance V1 — HRMS enterprise consistency layer */
        .ad-page {
            width: 100%;
            max-width: 1440px;
            margin: 0 auto;
            padding: 0;
            color: var(--ad-text);
            overflow-x: hidden;
        }
        .ad-shell { gap: 1rem; }
        .ad-head {
            padding: 0;
            border: 0;
            box-shadow: none;
            background: transparent;
            border-radius: 0;
        }
        .ad-title {
            align-items: center;
            gap: .875rem;
        }
        .ad-title-icon {
            width: 2.5rem;
            height: 2.5rem;
            flex: 0 0 2.5rem;
            border-radius: 8px;
            color: var(--ad-blue);
            background: var(--ems-blue-soft);
            border: 1px solid var(--ad-border);
        }
        .ad-title-icon svg { width: 1.05rem; height: 1.05rem; }
        .ad-title h1 { margin: 0; }
        .ad-title .erp-page-desc strong { color: var(--ad-text-deep); font-weight: 600; }

        .ad-actions { gap: .5rem; }
        .ad-btn,
        .ad-icon-btn,
        .ad-input,
        .ad-select,
        .ad-search,
        .ad-date-btn {
            min-height: 2.5rem;
            border-radius: 6px;
            font-size: .8125rem;
            font-weight: 500;
        }
        .ad-btn,
        .ad-date-btn { padding: 0 .875rem; }
        .ad-btn:hover,
        .ad-icon-btn:hover,
        .ad-date-btn:hover {
            transform: none;
        }
        .ad-btn-primary {
            color: var(--ems-on-primary);
            background: var(--ems-primary);
            border-color: var(--ems-primary);
        }
        .ad-btn-primary:hover {
            color: var(--ems-on-primary);
            background: var(--ems-primary);
            border-color: var(--ems-primary);
        }
        .ad-date-wrap { min-width: 10.75rem; }

        .ad-filter-panel {
            padding: .75rem;
            border-radius: 8px;
        }
        .ad-filter-grid {
            grid-template-columns: repeat(5, minmax(0, 1fr)) auto;
            gap: .65rem;
            align-items: end;
        }
        .ad-search-field { grid-column: 1 / -2; }
        .ad-filter-clear { grid-column: -2 / -1; grid-row: 1; }
        .ad-field {
            display: grid;
            gap: .3rem;
        }
        .ad-field label {
            position: static;
            width: auto;
            height: auto;
            overflow: visible;
            clip: auto;
            white-space: normal;
            color: var(--ad-muted);
            font-size: .6875rem;
            font-weight: 500;
        }
        .ad-input,
        .ad-select { padding: 0 .7rem; }
        .ad-search { padding: 0 .7rem; }

        .ad-stats {
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: .65rem;
        }
        .ad-card {
            min-height: 5.45rem;
            padding: .8rem .85rem;
            border-radius: 8px;
            box-shadow: var(--ems-shadow-sm);
        }
        .ad-card-icon {
            width: 2.05rem;
            height: 2.05rem;
            border-radius: 8px;
        }
        .ad-card-icon svg { width: .95rem; height: .95rem; }
        .ad-card-label {
            font-size: .65rem;
            font-weight: 600;
            letter-spacing: .02em;
            text-transform: uppercase;
        }
        .ad-card-value {
            margin-top: .05rem;
            font-size: 1.3rem;
            font-weight: 600;
            letter-spacing: -.02em;
        }
        .ad-card-sub {
            margin-top: .12rem;
            font-size: .68rem;
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .ad-chip-row {
            gap: .4rem;
            margin-top: -.25rem;
        }
        .ad-mini-chip {
            min-height: 1.5rem;
            padding: 0 .45rem;
            border-radius: 5px;
            font-size: .68rem;
            font-weight: 500;
        }

        .ad-table-panel { border-radius: 8px; }
        .ad-table-head {
            min-height: 3rem;
            padding: .65rem .8rem;
        }
        .ad-table-title strong {
            font-size: .8125rem;
            font-weight: 600;
        }
        .ad-table-title span {
            margin-top: .08rem;
            font-size: .7rem;
            font-weight: 500;
        }
        .ad-table-wrap {
            max-height: 24rem;
            overflow-y: auto;
            overflow-x: auto;
            scrollbar-width: thin;
        }
        .ad-table {
            min-width: 52rem;
        }
        .ad-table th {
            position: sticky;
            top: 0;
            z-index: 2;
            background: var(--ad-surface-soft);
            padding: .65rem .75rem;
            font-size: .65rem;
            font-weight: 600;
            letter-spacing: .02em;
        }
        .ad-table td {
            padding: .65rem .75rem;
            font-size: .75rem;
        }
        .ad-table tbody tr { min-height: 4rem; }
        .ad-main { font-size: .78rem; font-weight: 600; }
        .ad-sub,
        .ad-source,
        .ad-line { font-size: .68rem; }
        .ad-avatar {
            width: 2.15rem;
            height: 2.15rem;
            flex-basis: 2.15rem;
            border-radius: 8px;
        }
        .ad-badge {
            min-height: 1.5rem;
            padding: 0 .42rem;
            border-radius: 5px;
            font-size: .66rem;
            font-weight: 600;
        }
        .ad-view-btn {
            width: 2.1rem;
            height: 2.1rem;
            border-radius: 6px;
        }
        .ad-footer {
            min-height: 2.65rem;
            padding: .6rem .8rem;
            font-size: .7rem;
        }

        .ad-drawer {
            width: min(25rem, 92vw);
            border-radius: 8px 0 0 8px;
        }
        .ad-drawer-head {
            min-height: 3rem;
            padding: .7rem .8rem;
        }
        .ad-drawer-head strong { font-size: .8125rem; font-weight: 600; }
        .ad-drawer-body { padding: .8rem; }
        .ad-detail-card,
        .ad-profile-card {
            border-radius: 8px;
        }

        .ad-toast.warning {
            border-color: var(--ad-orange);
            color: var(--ad-text-deep);
            background: var(--ad-surface);
        }

        @media (max-width: 1180px) {
            .ad-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .ad-filter-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .ad-search-field { grid-column: 1 / -2; }
            .ad-filter-clear { grid-column: -2 / -1; grid-row: 1; }
        }
        @media (max-width: 820px) {
            .ad-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .ad-filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .ad-search-field { grid-column: 1 / -2; }
            .ad-filter-clear { grid-column: -2 / -1; grid-row: 1; }
            .ad-actions,
            .ad-actions .ad-btn,
            .ad-actions .ad-date-wrap { width: 100%; }
        }
        @media (max-width: 620px) {
            .ad-stats,
            .ad-filter-grid { grid-template-columns: 1fr; }
            .ad-search-field,
            .ad-filter-clear { grid-column: auto; grid-row: auto; }
            .ad-table-wrap { max-height: 28rem; }
        }

    </style>

    <div class="ad-shell">
        <header class="erp-page-hero ad-head">
            <div class="erp-page-hero-copy ad-title">
                <span class="ad-title-icon"><i data-lucide="calendar-check-2"></i></span>
                <div>
                    <span class="erp-page-eyebrow">Attendance</span>
                    <h1 class="erp-page-title">Daily Attendance</h1>
                    <p class="erp-page-desc">Review synchronized punches and HRMS-calculated attendance for <strong data-date-label><?= hrms_view_esc(hrms_format_date_label($date)); ?></strong>.</p>
                </div>
            </div>

            <div class="erp-page-actions ad-actions" aria-label="Daily attendance actions">
                <div class="ad-date-wrap">
                    <button type="button" class="ad-date-btn" data-action="open-date" aria-label="Choose attendance date">
                        <i data-lucide="calendar-days"></i>
                        <span data-date-filter-label><?= hrms_view_esc(hrms_format_date_label($date)); ?></span>
                    </button>
                    <input type="date" class="ad-date-input" value="<?= hrms_view_esc($date); ?>" data-filter="date" aria-label="Attendance date">
                </div>
                <button type="button" class="ad-btn" data-action="export"><i data-lucide="download"></i><span>Export</span></button>
                <button type="button" class="ad-btn ad-btn-primary" data-action="refresh"><i data-lucide="refresh-cw"></i><span>Refresh</span></button>
            </div>
        </header>

        <section class="ad-filter-panel" aria-label="Daily attendance filters">
            <div class="ad-filter-grid">
                <div class="ad-field ad-search-field">
                    <label for="adDailySearch">Search</label>
                    <div class="ad-search">
                        <i data-lucide="search"></i>
                        <input id="adDailySearch" type="search" placeholder="Search employee" value="<?= hrms_view_esc($selectedFilters['search'] ?? ''); ?>" data-filter="search">
                    </div>
                </div>

                <div class="ad-field">
                    <label>Branch</label>
                    <select class="ad-select" data-filter="branch_id">
                        <option value="">All Branches</option>
                        <?php foreach (($filters['branches'] ?? []) as $item): ?>
                            <?php $id = (int) ($item['id'] ?? 0); ?>
                            <option value="<?= $id; ?>"<?= hrms_selected_attr($id, $selectedFilters['branch_id'] ?? ''); ?>><?= hrms_view_esc($item['branch_name'] ?? ''); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="ad-field">
                    <label>Department</label>
                    <select class="ad-select" data-filter="department_id">
                        <option value="">All Departments</option>
                        <?php foreach (($filters['departments'] ?? []) as $item): ?>
                            <?php $id = (int) ($item['id'] ?? 0); ?>
                            <option value="<?= $id; ?>" data-branch-id="<?= (int) ($item['branch_id'] ?? 0); ?>"<?= hrms_selected_attr($id, $selectedFilters['department_id'] ?? ''); ?>><?= hrms_view_esc($item['department_name'] ?? ''); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="ad-field">
                    <label>Designation</label>
                    <select class="ad-select" data-filter="designation_id">
                        <option value="">All Designations</option>
                        <?php foreach (($filters['designations'] ?? []) as $item): ?>
                            <?php $id = (int) ($item['id'] ?? 0); ?>
                            <option value="<?= $id; ?>" data-branch-id="<?= (int) ($item['branch_id'] ?? 0); ?>" data-department-id="<?= (int) ($item['department_id'] ?? 0); ?>"<?= hrms_selected_attr($id, $selectedFilters['designation_id'] ?? ''); ?>><?= hrms_view_esc($item['designation_name'] ?? ''); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="ad-field">
                    <label>Shift</label>
                    <select class="ad-select" data-filter="shift_id">
                        <option value="">All Shifts</option>
                        <?php foreach (($filters['shifts'] ?? []) as $item): ?>
                            <?php $id = (int) ($item['id'] ?? 0); ?>
                            <option value="<?= $id; ?>" data-branch-id="<?= (int) ($item['branch_id'] ?? 0); ?>"<?= hrms_selected_attr($id, $selectedFilters['shift_id'] ?? ''); ?>><?= hrms_view_esc($item['shift_name'] ?? ''); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="ad-field">
                    <label>Status</label>
                    <select class="ad-select" data-filter="status">
                        <?php foreach ($statusOptions as $value => $label): ?>
                            <option value="<?= hrms_view_esc($value); ?>"<?= hrms_selected_attr($value, $selectedFilters['status'] ?? ''); ?>><?= hrms_view_esc($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="button" class="ad-btn ad-filter-clear" data-action="clear"><i data-lucide="x"></i><span>Clear</span></button>
            </div>
        </section>

        <section class="ad-stats" aria-label="Daily attendance summary">
            <?php foreach ($statCards as $card): ?>
                <article class="erp-kpi ad-card <?= hrms_view_esc($card['tone']); ?>">
                    <span class="ad-card-icon"><i data-lucide="<?= hrms_view_esc($card['icon']); ?>"></i></span>
                    <div class="ad-card-text">
                        <div class="ad-card-label"><?= hrms_view_esc($card['label']); ?></div>
                        <div class="ad-card-value" data-stat="<?= hrms_view_esc($card['key']); ?>"><?= number_format((int) ($stats[$card['key']] ?? 0)); ?></div>
                        <div class="ad-card-sub"><?= hrms_view_esc($card['sub']); ?></div>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>

        <div class="ad-chip-row" aria-label="Additional daily attendance counts">
            <?php foreach ($quickStats as $chip): ?>
                <span class="ad-mini-chip"><?= hrms_view_esc($chip['label']); ?> <strong data-stat="<?= hrms_view_esc($chip['key']); ?>"><?= number_format((int) ($stats[$chip['key']] ?? 0)); ?></strong></span>
            <?php endforeach; ?>
        </div>

        <section class="ad-table-panel">
            <div class="ad-table-head">
                <div class="ad-table-title">
                    <strong>Attendance List</strong>
                    <span data-footer-info>Showing <?= number_format(count($rows)); ?> of <?= number_format($totalRows); ?> employees</span>
                </div>
            </div>

            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Team</th>
                            <th>Shift</th>
                            <th>Punch</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody data-attendance-rows>
                        <?php foreach ($rows as $index => $row): ?>
                            <?php
                                $employeeName = (string) ($row['display_name'] ?? $row['employee_name'] ?? $row['name'] ?? '—');
                                $status = hrms_normalize_attendance_status($row['status'] ?? ($row['attendance_status'] ?? ''));
                                $statusClass = str_replace('_', '-', $status);
                            ?>
                            <?php $employeePhoto = hrms_attendance_photo_url($row); ?>
                            <tr data-row-index="<?= (int) $index; ?>" data-employee-row="1" tabindex="0" aria-label="Open <?= hrms_view_esc($employeeName); ?> employee details">
                                <td>
                                    <div class="ad-employee">
                                        <button type="button" class="ad-avatar ad-avatar-btn<?= $employeePhoto !== '' ? ' has-image' : ''; ?>" data-action="profile-pop" data-row-index="<?= (int) $index; ?>" aria-label="Quick profile for <?= hrms_view_esc($employeeName); ?>">
                                            <?php if ($employeePhoto !== ''): ?>
                                                <img src="<?= hrms_view_esc($employeePhoto); ?>" alt="<?= hrms_view_esc($employeeName); ?>">
                                            <?php endif; ?>
                                            <span class="ad-avatar-fallback"><?= hrms_view_esc(hrms_initials($employeeName)); ?></span>
                                        </button>
                                        <span>
                                            <strong class="ad-main"><?= hrms_view_esc($employeeName); ?></strong>
                                            <small class="ad-sub"><?= hrms_view_esc($row['employee_code'] ?? '—'); ?></small>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <strong class="ad-main"><?= hrms_view_esc($row['department_name'] ?? '—'); ?></strong>
                                    <small class="ad-sub"><?= hrms_view_esc($row['designation_name'] ?? ($row['branch_name'] ?? '—')); ?></small>
                                </td>
                                <td>
                                    <strong class="ad-main"><?= hrms_view_esc($row['shift_name'] ?? '—'); ?></strong>
                                    <small class="ad-sub"><?= hrms_view_esc($row['shift_code'] ?? '—'); ?></small>
                                </td>
                                <td>
                                    <span class="ad-line"><b>In</b><?= hrms_view_esc($row['check_in_display'] ?? '—'); ?></span>
                                    <span class="ad-line"><b>Out</b><?= hrms_view_esc($row['check_out_display'] ?? '—'); ?></span>
                                    <span class="ad-sub">Work <?= hrms_view_esc(hrms_format_minutes($row['work_minutes'] ?? 0)); ?></span>
                                </td>
                                <td>
                                    <div class="ad-status-cell">
                                        <span class="ad-status-wrap">
                                            <span class="ad-badge <?= hrms_view_esc($statusClass); ?>"><?= hrms_view_esc(hrms_attendance_label($status)); ?></span>
                                            <span class="ad-source"><?= hrms_view_esc(hrms_attendance_source_label($row)); ?><?= !empty($row['evidence_status']) ? ' · ' . hrms_view_esc(hrms_attendance_evidence_label($row['evidence_status'])) : ''; ?></span>
                                        </span>
                                        <button type="button" class="ad-view-btn" data-action="view" data-row-index="<?= (int) $index; ?>" aria-label="View attendance details"><i data-lucide="panel-right-open"></i></button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="ad-empty<?= count($rows) === 0 ? ' is-visible' : ''; ?>" data-empty>No attendance records found.</div>

            <footer class="ad-footer">
                <span data-footer-info-bottom>Showing <?= number_format(count($rows)); ?> of <?= number_format($totalRows); ?> employees</span>
                <span>Pending <strong data-stat="pending_count"><?= number_format((int) ($stats['pending_count'] ?? 0)); ?></strong></span>
            </footer>
        </section>
    </div>

    <div class="ad-drawer-mask" data-drawer-mask>
        <aside class="ad-drawer" role="dialog" aria-modal="true" aria-label="Attendance details">
            <div class="ad-drawer-head">
                <strong>Attendance Details</strong>
                <button type="button" class="ad-icon-btn" data-action="close-drawer" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="ad-drawer-body" data-detail-body></div>
        </aside>
    </div>

    <div class="ad-profile-popover" data-profile-popover hidden></div>

    <div class="ad-toast" data-toast></div>

    <script>
        (function() {
            const script = document.currentScript;
            const root = script ? script.closest('[data-att-daily-page]') : document.querySelector('[data-att-daily-page]');
            if (!root || root.__adDailyReady) return;
            root.__adDailyReady = true;

            const initialData = <?= hrms_view_json([
                'date' => $date,
                'rows' => $rows,
                'stats' => $stats,
                'total' => $totalRows,
                'endpoints' => $endpoints,
            ]); ?>;

            const state = {
                date: initialData.date || '',
                rows: Array.isArray(initialData.rows) ? initialData.rows : [],
                stats: initialData.stats || {},
                total: Number(initialData.total || 0),
                endpoints: initialData.endpoints || {}
            };

            const body = root.querySelector('[data-attendance-rows]');
            const empty = root.querySelector('[data-empty]');
            const drawerMask = root.querySelector('[data-drawer-mask]');
            const detailBody = root.querySelector('[data-detail-body]');
            const profilePopover = root.querySelector('[data-profile-popover]');

            function esc(value) {
                return String(value == null ? '' : value)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function initials(name) {
                const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
                if (!parts.length) return '—';
                const first = parts[0].charAt(0).toUpperCase();
                const last = parts.length > 1 ? parts[parts.length - 1].charAt(0).toUpperCase() : '';
                return (first + (last && last !== first ? last : '')).slice(0, 2);
            }

            function appBaseUrl() {
                const configured = window.HRMS_ADMIN && window.HRMS_ADMIN.baseUrl ? String(window.HRMS_ADMIN.baseUrl) : '';
                const bodyBase = document.body && document.body.dataset.baseUrl ? String(document.body.dataset.baseUrl) : '';
                const base = configured || bodyBase || window.location.origin;
                return base.replace(/\/index\.php.*$/i, '').replace(/\/+$/, '');
            }

            function photoUrl(row) {
                const keys = ['profile_photo_url', 'profile_photo_path', 'photo_url', 'avatar_url', 'employee_photo_url', 'profile_image_url', 'profile_image', 'photo'];
                for (let i = 0; i < keys.length; i++) {
                    const value = String(row && row[keys[i]] ? row[keys[i]] : '').trim();
                    if (!value) continue;
                    if (/^(https?:)?\/\//i.test(value) || value.indexOf('data:image') === 0 || value.charAt(0) === '/') return value;
                    return appBaseUrl() + '/' + value.replace(/^\/+/, '');
                }
                return '';
            }

            function avatarHtml(row, name, index, sizeClass) {
                const url = photoUrl(row || {});
                const classes = 'ad-avatar ad-avatar-btn' + (url ? ' has-image' : '') + (sizeClass ? ' ' + sizeClass : '');
                return '<button type="button" class="' + classes + '" data-action="profile-pop" data-row-index="' + esc(index) + '" aria-label="Quick profile for ' + esc(name) + '">' +
                    (url ? '<img src="' + esc(url) + '" alt="' + esc(name) + '">' : '') +
                    '<span class="ad-avatar-fallback">' + esc(initials(name)) + '</span>' +
                    '</button>';
            }

            function profilePhotoHtml(row, name) {
                const url = photoUrl(row || {});
                const classes = 'ad-profile-photo' + (url ? ' has-image' : '');
                return '<div class="' + classes + '">' +
                    (url ? '<img src="' + esc(url) + '" alt="' + esc(name) + '">' : '') +
                    '<span class="ad-avatar-fallback">' + esc(initials(name)) + '</span>' +
                    '</div>';
            }

            function normalizeStatus(status) {
                status = String(status || '').trim().toLowerCase().replace(/[\s-]+/g, '_');
                const map = {
                    '': 'pending',
                    'null': 'pending',
                    'none': 'pending',
                    'not_marked': 'pending',
                    'unconfirmed': 'pending',
                    'no_record': 'pending',
                    'pending_attendance': 'pending',
                    'leave': 'on_leave',
                    'onleave': 'on_leave',
                    'weekoff': 'week_off',
                    'weekly_off': 'week_off',
                    'missedpunch': 'missed_punch',
                    'halfday': 'half_day',
                    'wfh': 'work_from_home'
                };
                return map[status] || status || 'pending';
            }

            function label(value) {
                const status = normalizeStatus(value);
                return status.split('_').map(function(part) {
                    return part.charAt(0).toUpperCase() + part.slice(1);
                }).join(' ');
            }


            function sourceLabel(row) {
                const raw = String((row && (row.attendance_source_key || row.source || row.attendance_source)) || 'pending').trim().toLowerCase().replace(/[\s-]+/g, '_');
                const map = {
                    device_field: 'Device + Field',
                    device_field_pending: 'Device + Field Review',
                    device_field_tracking: 'Device + Field Tracking',
                    field_work: 'Mobile / Field Attendance',
                    field_work_pending: 'Field Review',
                    field_work_tracking: 'Field Tracking Active',
                    device_incomplete: 'Device Incomplete',
                    evidence_exception: 'Evidence Review',
                    bulk_import: 'Bulk Import',
                    device: 'Device',
                    manual: 'Manual',
                    correction: 'Correction',
                    system: 'System',
                    pending: 'Pending'
                };
                return map[raw] || raw.split('_').map(function(part) { return part.charAt(0).toUpperCase() + part.slice(1); }).join(' ');
            }

            function evidenceLabel(value) {
                const raw = String(value || '').trim().toLowerCase().replace(/[\s-]+/g, '_');
                if (!raw) return '';
                const map = {
                    manager_approved: 'Manager Approved',
                    auto_resolved: 'Auto Resolved',
                    verified: 'Verified',
                    pending_review: 'Pending Review',
                    tracking_active: 'Tracking Active',
                    tracking_stopped: 'Tracking Stopped',
                    exception: 'Exception',
                    derived: 'Derived'
                };
                return map[raw] || raw.split('_').map(function(part) { return part.charAt(0).toUpperCase() + part.slice(1); }).join(' ');
            }

            function sourceWithEvidence(row) {
                const evidence = evidenceLabel(row && row.evidence_status);
                return sourceLabel(row) + (evidence ? ' · ' + evidence : '');
            }

            function statusClass(status) {
                return normalizeStatus(status).replace(/_/g, '-');
            }

            function formatDate(date) {
                if (!date) return '—';
                const parsed = new Date(date + 'T00:00:00');
                if (isNaN(parsed.getTime())) return date;
                return parsed.toLocaleDateString(undefined, { month: 'short', day: '2-digit', year: 'numeric' });
            }

            function formatMinutes(minutes) {
                minutes = Number(minutes || 0);
                if (!minutes) return '—';
                const hours = Math.floor(minutes / 60);
                const mins = minutes % 60;
                if (hours && mins) return hours + 'h ' + mins + 'm';
                if (hours) return hours + 'h';
                return mins + 'm';
            }

            function refreshIcons() {
                if (window.lucide && typeof window.lucide.createIcons === 'function') {
                    window.lucide.createIcons();
                }
            }

            function toast(message, tone) {
                const el = root.querySelector('[data-toast]');
                if (!el) return;
                const normalizedTone = tone === true ? 'error' : String(tone || '');
                el.textContent = message;
                el.classList.toggle('error', normalizedTone === 'error');
                el.classList.toggle('warning', normalizedTone === 'warning');
                el.classList.add('show');
                clearTimeout(root.__toastTimer);
                root.__toastTimer = setTimeout(function() {
                    el.classList.remove('show');
                }, 3200);
            }

            function collectFilters() {
                const filters = { limit: 500 };
                root.querySelectorAll('[data-filter]').forEach(function(input) {
                    filters[input.dataset.filter] = String(input.value || '').trim();
                });
                filters.attendance_date = filters.date || state.date;
                return filters;
            }

            function queryString(filters) {
                const params = new URLSearchParams();
                Object.keys(filters).forEach(function(key) {
                    if (filters[key] !== '' && filters[key] !== null && filters[key] !== undefined) {
                        params.append(key, filters[key]);
                    }
                });
                return params.toString();
            }

            function unwrapResponse(json) {
                if (!json) return {};
                if (json.success === false || json.status === false) {
                    throw new Error(json.message || 'Unable to load attendance data.');
                }
                if (json.data && typeof json.data === 'object') return json.data;
                return json;
            }

            function normalizeStats(stats, rows, total) {
                stats = stats || {};
                const normalized = {
                    total_employees: Number(stats.total_employees || stats.total_staff || total || rows.length || 0),
                    present_count: Number(stats.present_count || 0),
                    late_count: Number(stats.late_count || 0),
                    absent_count: Number(stats.absent_count || 0),
                    on_leave_count: Number(stats.on_leave_count || stats.leave_count || 0),
                    week_off_count: Number(stats.week_off_count || 0),
                    missed_punch_count: Number(stats.missed_punch_count || 0),
                    half_day_count: Number(stats.half_day_count || 0),
                    holiday_count: Number(stats.holiday_count || 0),
                    work_from_home_count: Number(stats.work_from_home_count || 0),
                    pending_count: Number(stats.pending_count || 0)
                };
                normalized.leave_count = normalized.on_leave_count;
                return normalized;
            }

            function updateStats(stats) {
                state.stats = normalizeStats(stats, state.rows, state.total);
                root.querySelectorAll('[data-stat]').forEach(function(el) {
                    const key = el.dataset.stat;
                    el.textContent = Number(state.stats[key] || 0).toLocaleString();
                });
            }

            function renderRows(rows) {
                state.rows = Array.isArray(rows) ? rows : [];
                if (!body) return;

                body.innerHTML = state.rows.map(function(row, index) {
                    const employeeName = row.display_name || row.employee_name || row.name || '—';
                    const status = normalizeStatus(row.status || row.attendance_status || '');
                    const employeeId = row.user_id || row.employee_id || row.id || '';
                    const employeeCode = row.employee_code || '—';
                    const branch = row.branch_name || '—';
                    const department = row.department_name || '—';
                    const designation = row.designation_name || branch;
                    const shiftName = row.shift_name || '—';
                    const shiftCode = row.shift_code || '—';
                    const checkIn = row.check_in_display || row.first_in_display || '—';
                    const checkOut = row.check_out_display || row.last_out_display || '—';
                    const source = sourceWithEvidence(row);

                    return '<tr data-row-index="' + index + '" data-employee-row="1" tabindex="0" aria-label="Open ' + esc(employeeName) + ' employee details">' +
                        '<td><div class="ad-employee">' + avatarHtml(row, employeeName, index) + '<span><strong class="ad-main">' + esc(employeeName) + '</strong><small class="ad-sub">' + esc(employeeCode) + '</small></span></div></td>' +
                        '<td><strong class="ad-main">' + esc(department) + '</strong><small class="ad-sub">' + esc(designation) + '</small></td>' +
                        '<td><strong class="ad-main">' + esc(shiftName) + '</strong><small class="ad-sub">' + esc(shiftCode) + '</small></td>' +
                        '<td><span class="ad-line"><b>In</b>' + esc(checkIn) + '</span><span class="ad-line"><b>Out</b>' + esc(checkOut) + '</span><span class="ad-sub">Work ' + esc(row.work_display || formatMinutes(row.work_minutes || 0)) + '</span></td>' +
                        '<td><div class="ad-status-cell"><span class="ad-status-wrap"><span class="ad-badge ' + esc(statusClass(status)) + '">' + esc(label(status)) + '</span><span class="ad-source">' + esc(source) + '</span></span><button type="button" class="ad-view-btn" data-action="view" data-row-index="' + index + '" aria-label="View attendance details"><i data-lucide="panel-right-open"></i></button></div></td>' +
                        '</tr>';
                }).join('');

                if (empty) empty.classList.toggle('is-visible', state.rows.length === 0);
                updateFooter();
                refreshIcons();
            }

            function updateDateLabels() {
                const labelText = formatDate(state.date);
                root.querySelectorAll('[data-date-label], [data-date-filter-label]').forEach(function(el) {
                    el.textContent = labelText;
                });
                const dateInput = root.querySelector('[data-filter="date"]');
                if (dateInput) dateInput.value = state.date || '';
            }

            function updateFooter() {
                const showing = state.rows.length;
                const total = Number(state.total || state.stats.total_employees || showing || 0);
                const text = 'Showing ' + showing.toLocaleString() + ' of ' + total.toLocaleString() + ' employees';
                root.querySelectorAll('[data-footer-info], [data-footer-info-bottom]').forEach(function(el) {
                    el.textContent = text;
                });
            }

            function setLoading(loading) {
                root.classList.toggle('is-loading', !!loading);
                root.querySelectorAll('[data-action="refresh"], [data-action="export"]').forEach(function(btn) {
                    btn.disabled = !!loading;
                });
            }

            function syncDependentFilters(changed) {
                const branch = root.querySelector('[data-filter="branch_id"]');
                const department = root.querySelector('[data-filter="department_id"]');
                const designation = root.querySelector('[data-filter="designation_id"]');
                const shift = root.querySelector('[data-filter="shift_id"]');
                const branchId = branch ? String(branch.value || '') : '';
                const departmentId = department ? String(department.value || '') : '';

                if (department) {
                    Array.prototype.forEach.call(department.options, function(option) {
                        if (!option.value) { option.hidden = false; return; }
                        const matches = !branchId || String(option.dataset.branchId || '') === branchId;
                        option.hidden = !matches;
                    });
                    if (department.selectedOptions[0] && department.selectedOptions[0].hidden) department.value = '';
                }

                if (designation) {
                    Array.prototype.forEach.call(designation.options, function(option) {
                        if (!option.value) { option.hidden = false; return; }
                        const matchesBranch = !branchId || String(option.dataset.branchId || '') === branchId;
                        const matchesDepartment = !departmentId || String(option.dataset.departmentId || '') === departmentId;
                        option.hidden = !(matchesBranch && matchesDepartment);
                    });
                    if (designation.selectedOptions[0] && designation.selectedOptions[0].hidden) designation.value = '';
                }

                if (shift) {
                    Array.prototype.forEach.call(shift.options, function(option) {
                        if (!option.value) { option.hidden = false; return; }
                        const matches = !branchId || String(option.dataset.branchId || '') === branchId;
                        option.hidden = !matches;
                    });
                    if (shift.selectedOptions[0] && shift.selectedOptions[0].hidden) shift.value = '';
                }
            }

            async function loadData() {
                if (!state.endpoints.daily_data) {
                    updateStats(state.stats);
                    renderRows(state.rows);
                    return;
                }

                const filters = collectFilters();
                const qs = queryString(filters);
                const previousRows = state.rows.slice();

                try {
                    setLoading(true);
                    const response = await fetch(state.endpoints.daily_data + (qs ? '?' + qs : ''), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin'
                    });
                    const json = await response.json();
                    if (!response.ok) throw new Error(json.message || 'Unable to load attendance data.');
                    const data = unwrapResponse(json);
                    const rows = Array.isArray(data.rows) ? data.rows : [];
                    const filteredCount = Number(
                        data.filtered_employee_count
                        ?? data.total
                        ?? 0
                    );
                    const populationTotal = Number(
                        data.total_employees
                        ?? (data.stats && data.stats.total_employees)
                        ?? filteredCount
                        ?? rows.length
                    );
                    const stats = normalizeStats(
                        data.stats || data.summary || {},
                        rows,
                        populationTotal > 0 ? populationTotal : filteredCount
                    );

                    state.date = data.date || filters.date || state.date;
                    state.total = filteredCount;
                    state.stats = stats;

                    // Legitimate empty filter/search: rows=[] and filtered_employee_count=0 → show empty state.
                    // Broken refresh: rows=[] but filtered_employee_count>0 → keep last known good rows.
                    if (rows.length === 0 && filteredCount > 0 && previousRows.length > 0) {
                        console.warn(
                            '[HRMS Daily Attendance] Refresh inconsistency: filtered_employee_count='
                            + filteredCount + ' but rows=[].'
                        );
                        state.rows = previousRows;
                        toast('Attendance refresh returned no rows. Showing the last loaded data.', true);
                    } else {
                        state.rows = rows;
                    }

                    updateDateLabels();
                    updateStats(state.stats);
                    renderRows(state.rows);
                } catch (error) {
                    if (previousRows.length > 0) {
                        state.rows = previousRows;
                        renderRows(state.rows);
                    }
                    toast(error.message || 'Unable to load attendance data.', true);
                } finally {
                    setLoading(false);
                }
            }

            function navigateEmployeeDetails(row) {
                const employeeId = row && (row.user_id || row.employee_id || row.id) ? String(row.user_id || row.employee_id || row.id) : '';
                if (!employeeId) {
                    toast('Employee profile is not linked for this attendance row.', true);
                    return;
                }

                const next = new URL(window.location.href);
                next.searchParams.set('employee_id', employeeId);
                next.searchParams.delete('message_to');
                next.hash = 'employee-details';

                if (next.toString() !== window.location.href) {
                    window.history.pushState({}, '', next.toString());
                }

                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === 'function') {
                    window.HRMS_ADMIN.renderCurrentRoute();
                } else {
                    window.location.hash = 'employee-details';
                }
            }

            function openProfilePopover(row, anchor) {
                if (!profilePopover || !row || !anchor) return;
                const status = normalizeStatus(row.status || row.attendance_status || '');
                const employeeName = row.display_name || row.employee_name || row.name || '—';
                const employeeCode = row.employee_code || '—';
                const employeeId = row.user_id || row.employee_id || row.id || '';
                const checkIn = row.check_in_display || row.first_in_display || '—';
                const checkOut = row.check_out_display || row.last_out_display || '—';
                const workTime = row.work_display || formatMinutes(row.work_minutes || 0);
                const team = [row.department_name || '', row.designation_name || '', row.branch_name || ''].filter(Boolean).join(' · ') || '—';

                profilePopover.innerHTML =
                    '<div class="ad-profile-head">' +
                        profilePhotoHtml(row, employeeName) +
                        '<div class="ad-profile-copy"><strong>' + esc(employeeName) + '</strong><span>' + esc(employeeCode) + '</span><span>' + esc(team) + '</span></div>' +
                    '</div>' +
                    '<div class="ad-profile-grid">' +
                        profileItem('Status', '<span class="ad-badge ' + esc(statusClass(status)) + '">' + esc(label(status)) + '</span>') +
                        profileItem('Shift', esc(row.shift_name || '—')) +
                        profileItem('Check In', esc(checkIn)) +
                        profileItem('Check Out', esc(checkOut)) +
                        profileItem('Work Time', esc(workTime)) +
                        profileItem('Late', esc(Number(row.late_minutes || 0).toLocaleString() + 'm')) +
                    '</div>' +
                    '<div class="ad-profile-actions">' +
                        '<button type="button" class="ad-btn" data-action="open-employee" data-employee-id="' + esc(employeeId) + '"><i data-lucide="user-round"></i><span>Employee Details</span></button>' +
                        '<button type="button" class="ad-btn" data-action="view" data-row-index="' + esc(state.rows.indexOf(row)) + '"><i data-lucide="panel-right-open"></i><span>Attendance</span></button>' +
                    '</div>';

                profilePopover.hidden = false;
                profilePopover.classList.add('is-open');
                positionProfilePopover(profilePopover, anchor);
                refreshIcons();
            }

            function profileItem(labelText, valueHtml) {
                return '<div class="ad-profile-item"><span>' + esc(labelText) + '</span><strong>' + valueHtml + '</strong></div>';
            }

            function positionProfilePopover(popover, anchor) {
                const rect = anchor.getBoundingClientRect();
                const width = Math.min(360, window.innerWidth - 28);
                let left = rect.left;
                let top = rect.bottom + 10;

                left = Math.max(14, Math.min(left, window.innerWidth - width - 14));
                popover.style.width = width + 'px';
                popover.style.left = left + 'px';
                popover.style.top = top + 'px';

                requestAnimationFrame(function() {
                    const popRect = popover.getBoundingClientRect();
                    if (popRect.bottom > window.innerHeight - 14) {
                        popover.style.top = Math.max(14, rect.top - popRect.height - 10) + 'px';
                    }
                });
            }

            function closeProfilePopover() {
                if (!profilePopover) return;
                profilePopover.hidden = true;
                profilePopover.classList.remove('is-open');
                profilePopover.innerHTML = '';
            }


            function resolverSummary(row) {
                const raw = row && row.calculation_breakdown_json ? row.calculation_breakdown_json : '';
                if (!raw) return '—';
                try {
                    const parsed = typeof raw === 'string' ? JSON.parse(raw) : raw;
                    if (parsed && parsed.resolver === 'attendance_evidence_resolver') {
                        const count = Array.isArray(parsed.segments) ? parsed.segments.length : 0;
                        return (parsed.reason || 'Attendance evidence resolved.') + (count ? ' Segments: ' + count + '.' : '');
                    }
                } catch (e) {}
                return '—';
            }

            function openDrawer(row) {
                if (!drawerMask || !detailBody || !row) return;
                const status = normalizeStatus(row.status || row.attendance_status || '');
                const employeeName = row.display_name || row.employee_name || row.name || '—';
                const employeeCode = row.employee_code || '—';
                const source = sourceWithEvidence(row);
                const checkIn = row.check_in_display || row.first_in_display || '—';
                const checkOut = row.check_out_display || row.last_out_display || '—';

                detailBody.innerHTML =
                    '<div class="ad-employee">' + avatarHtml(row, employeeName, Math.max(0, state.rows.indexOf(row))) + '<span><strong class="ad-main">' + esc(employeeName) + '</strong><small class="ad-sub">' + esc(employeeCode) + '</small></span></div>' +
                    '<div class="ad-detail-grid">' +
                        detailItem('Status', '<span class="ad-badge ' + esc(statusClass(status)) + '">' + esc(label(status)) + '</span>') +
                        detailItem('Date', esc(formatDate(state.date || row.attendance_date || ''))) +
                        detailItem('Check In', esc(checkIn)) +
                        detailItem('Check Out', esc(checkOut)) +
                        detailItem('Work Time', esc(row.work_display || formatMinutes(row.work_minutes || 0))) +
                        detailItem('Late', esc(Number(row.late_minutes || 0).toLocaleString() + 'm')) +
                        detailItem('Shift', esc(row.shift_name || '—')) +
                        detailItem('Source', esc(source)) +
                        detailItem('Evidence', esc(evidenceLabel(row.evidence_status) || '—')) +
                    '</div>' +
                    detailItem('Team', esc((row.branch_name || '—') + ' · ' + (row.department_name || '—') + ' · ' + (row.designation_name || '—'))) +
                    detailItem('Resolver', esc(resolverSummary(row))) +
                    detailItem('Notes', esc(row.notes || row.manual_reason || '—'));

                drawerMask.classList.add('is-open');
                refreshIcons();
            }

            function detailItem(labelText, valueHtml) {
                return '<div class="ad-detail-card"><span>' + esc(labelText) + '</span><strong>' + valueHtml + '</strong></div>';
            }

            function closeDrawer() {
                if (drawerMask) drawerMask.classList.remove('is-open');
            }


            let attendanceRefreshPromise = null;

            function collectSyncFilters() {
                const filters = collectFilters();
                return {
                    date: filters.date || state.date || '',
                    branch_id: filters.branch_id || ''
                };
            }

            async function syncExternalAttendance() {
                if (!state.endpoints.external_sync) {
                    throw new Error('Attendance API sync endpoint is not configured.');
                }

                const syncFilters = collectSyncFilters();
                const qs = queryString(syncFilters);
                const response = await fetch(state.endpoints.external_sync + (qs ? '?' + qs : ''), {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin'
                });

                let json = null;
                try {
                    json = await response.json();
                } catch (error) {
                    throw new Error('Attendance API returned an invalid response.');
                }

                if (!response.ok || !json || json.success === false) {
                    throw new Error((json && json.message) || 'Attendance API sync failed.');
                }

                return json;
            }

            function refreshAttendance(options) {
                options = options || {};
                const showSuccessToast = options.showSuccessToast !== false;
                const showErrorToast = options.showErrorToast !== false;

                if (attendanceRefreshPromise) {
                    return attendanceRefreshPromise;
                }

                attendanceRefreshPromise = (async function() {
                    setLoading(true);
                    let syncResult = null;
                    let syncError = null;

                    try {
                        syncResult = await syncExternalAttendance();
                    } catch (error) {
                        syncError = error;
                    }

                    // Always refresh the HRMS-owned daily view, even when the
                    // external Attendance API is temporarily unavailable.
                    await loadData();

                    if (syncError) {
                        if (showErrorToast) {
                            toast(syncError.message || 'Attendance API sync failed. Showing the latest HRMS data.', true);
                        }
                    } else if (showSuccessToast) {
                        const syncData = syncResult && syncResult.data && typeof syncResult.data === 'object'
                            ? syncResult.data
                            : {};
                        const tone = syncData.partial_failure ? 'warning' : 'success';
                        toast((syncResult && syncResult.message) || 'Attendance refreshed.', tone);
                    }

                    return {
                        synced: !syncError,
                        error: syncError
                    };
                })().finally(function() {
                    attendanceRefreshPromise = null;
                    setLoading(false);
                });

                return attendanceRefreshPromise;
            }

            function exportCsv() {
                const lines = [[
                    'Employee Code', 'Employee', 'Branch', 'Department', 'Designation', 'Shift', 'Check In', 'Check Out', 'Work Minutes', 'Late Minutes', 'Status', 'Source'
                ]];
                state.rows.forEach(function(row) {
                    lines.push([
                        row.employee_code || '',
                        row.display_name || row.employee_name || row.name || '',
                        row.branch_name || '',
                        row.department_name || '',
                        row.designation_name || '',
                        row.shift_name || '',
                        row.check_in_display || row.first_in_display || '',
                        row.check_out_display || row.last_out_display || '',
                        row.work_minutes || 0,
                        row.late_minutes || 0,
                        normalizeStatus(row.status || row.attendance_status || ''),
                        row.source || row.attendance_source || ''
                    ]);
                });

                const csv = lines.map(function(line) {
                    return line.map(function(cell) {
                        return '"' + String(cell == null ? '' : cell).replace(/"/g, '""') + '"';
                    }).join(',');
                }).join('\n');

                const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.download = 'daily-attendance-' + (state.date || 'export') + '.csv';
                document.body.appendChild(link);
                link.click();
                link.remove();
                URL.revokeObjectURL(url);
            }

            root.addEventListener('click', function(event) {
                const actionEl = event.target.closest('[data-action]');
                if (actionEl && root.contains(actionEl)) {
                    const action = actionEl.dataset.action;

                    if (action === 'profile-pop') {
                        event.preventDefault();
                        event.stopPropagation();
                        const index = Number(actionEl.dataset.rowIndex || -1);
                        openProfilePopover(state.rows[index], actionEl);
                        return;
                    }

                    if (action === 'open-employee') {
                        event.preventDefault();
                        event.stopPropagation();
                        const employeeId = actionEl.dataset.employeeId || '';
                        const row = state.rows.find(function(item) { return String(item.user_id || item.employee_id || item.id || '') === String(employeeId); }) || { user_id: employeeId };
                        closeProfilePopover();
                        navigateEmployeeDetails(row);
                        return;
                    }

                    if (action === 'open-date') {
                        const dateInput = root.querySelector('[data-filter="date"]');
                        if (dateInput && typeof dateInput.showPicker === 'function') dateInput.showPicker();
                        else if (dateInput) { dateInput.focus(); dateInput.click(); }
                    }
                    if (action === 'refresh') refreshAttendance({ showSuccessToast: true, showErrorToast: true });
                    if (action === 'export') exportCsv();
                    if (action === 'clear') {
                        root.querySelectorAll('[data-filter]').forEach(function(input) {
                            if (input.dataset.filter !== 'date') input.value = '';
                        });
                        syncDependentFilters('branch_id');
                        loadData();
                    }
                    if (action === 'view') {
                        const index = Number(actionEl.dataset.rowIndex || -1);
                        closeProfilePopover();
                        openDrawer(state.rows[index]);
                    }
                    if (action === 'close-drawer') closeDrawer();
                    return;
                }

                if (profilePopover && profilePopover.classList.contains('is-open') && !event.target.closest('[data-profile-popover]')) {
                    closeProfilePopover();
                }

                const rowEl = event.target.closest('tr[data-employee-row]');
                if (rowEl && root.contains(rowEl) && !event.target.closest('button,a,input,select,textarea')) {
                    const index = Number(rowEl.dataset.rowIndex || -1);
                    navigateEmployeeDetails(state.rows[index]);
                }
            });

            root.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    closeProfilePopover();
                    closeDrawer();
                    return;
                }
                const rowEl = event.target.closest('tr[data-employee-row]');
                if (rowEl && (event.key === 'Enter' || event.key === ' ')) {
                    event.preventDefault();
                    const index = Number(rowEl.dataset.rowIndex || -1);
                    navigateEmployeeDetails(state.rows[index]);
                }
            });

            root.addEventListener('error', function(event) {
                const img = event.target;
                if (!img || img.tagName !== 'IMG') return;
                const holder = img.closest('.ad-avatar, .ad-profile-photo');
                if (holder && root.contains(holder)) holder.classList.add('is-broken');
            }, true);

            if (drawerMask) {
                drawerMask.addEventListener('click', function(event) {
                    if (event.target === drawerMask) closeDrawer();
                });
            }

            root.querySelectorAll('[data-filter]').forEach(function(input) {
                const handler = function() {
                    clearTimeout(root.__filterTimer);
                    if (input.dataset.filter === 'date') {
                        state.date = input.value || state.date;
                        updateDateLabels();
                    }
                    syncDependentFilters(input.dataset.filter);
                    root.__filterTimer = setTimeout(loadData, input.dataset.filter === 'search' ? 240 : 0);
                };
                input.addEventListener('change', handler);
                if (input.dataset.filter === 'search' || input.dataset.filter === 'date') {
                    input.addEventListener('input', handler);
                }
            });

            syncDependentFilters('branch_id');
            renderRows(state.rows);
            updateStats(state.stats);
            updateFooter();
            refreshIcons();

            // Page-load refresh: fetch the selected date's latest raw punches
            // through the HRMS Attendance HTTP integration, then reload the
            // HRMS-owned daily attendance data. Failures are intentionally
            // silent here so the page remains usable with its last synced data.
            refreshAttendance({ showSuccessToast: false, showErrorToast: false });
        })();
    </script>
</section>
