<?php
/**
 * HRMS Monthly Attendance partial
 * Premium redesign using EMS global CSS variables.
 * Loaded into #appContent by HRMS_Assets/js/hrms.js.
 * PHP 7.4.33 compatible.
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

if (!function_exists('hrms_format_date_label')) {
    function hrms_format_date_label($date): string
    {
        $time = strtotime((string) $date);
        return $time ? date('M d, Y', $time) : '—';
    }
}

if (!function_exists('hrms_format_month_label')) {
    function hrms_format_month_label($date): string
    {
        $time = strtotime((string) $date);
        return $time ? date('F Y', $time) : '—';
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

if (!function_exists('hrms_minutes_label')) {
    function hrms_minutes_label($minutes): string
    {
        $minutes = (int) ($minutes ?? 0);
        if ($minutes <= 0) {
            return '0m';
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

if (!function_exists('hrms_number_clean')) {
    function hrms_number_clean($value): string
    {
        $value = (float) ($value ?? 0);
        return rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');
    }
}

if (!function_exists('hrms_monthly_row_tone')) {
    function hrms_monthly_row_tone(array $row): string
    {
        $status = strtolower((string) ($row['status'] ?? ''));
        $percentage = (float) ($row['attendance_percentage'] ?? 0);
        $lateDays = (float) ($row['late_days'] ?? 0);
        $absentDays = (float) ($row['absent_days'] ?? 0);

        if ($status === 'not_calculated' || $status === 'draft') {
            return 'review';
        }
        if ($percentage > 0 && $percentage < 70) {
            return 'danger';
        }
        if ($percentage < 85 || $lateDays >= 3 || $absentDays >= 2) {
            return 'warning';
        }
        return 'good';
    }
}

$monthly = is_array($monthly_attendance ?? null) ? $monthly_attendance : [];
$filters = is_array($attendance_filters ?? null) ? $attendance_filters : [];
$endpoints = is_array($attendance_endpoints ?? null) ? $attendance_endpoints : [];
$context = is_array($attendance_context ?? null) ? $attendance_context : [];
$selectedFilters = is_array($monthly['filters'] ?? null) ? $monthly['filters'] : [];
$overview = is_array($monthly['overview'] ?? null) ? $monthly['overview'] : [];
$heatmap = is_array($monthly['heatmap'] ?? null) ? $monthly['heatmap'] : [];
$rows = is_array($monthly['rows'] ?? null) ? $monthly['rows'] : [];
$month = (string) ($monthly['month'] ?? $context['month'] ?? date('Y-m-01'));
$monthInput = date('Y-m', strtotime($month ?: date('Y-m-01')));
$monthDays = (int) date('t', strtotime($month ?: date('Y-m-01')));
$firstWeekday = (int) date('N', strtotime(date('Y-m-01', strtotime($month ?: date('Y-m-01')))));
$heatByDate = [];
foreach ($heatmap as $item) {
    if (!empty($item['date'])) {
        $heatByDate[(string) $item['date']] = $item;
    }
}

$derivedPayableDays = 0.0;
$derivedReviewCount = 0;
$needsAttentionRows = [];
foreach ($rows as $row) {
    $derivedPayableDays += (float) ($row['payable_days'] ?? 0);
    $tone = hrms_monthly_row_tone($row);
    if ($tone !== 'good') {
        $derivedReviewCount++;
        $needsAttentionRows[] = $row;
    }
}
usort($needsAttentionRows, static function ($a, $b) {
    $aScore = ((float) ($a['attendance_percentage'] ?? 0)) + (((float) ($a['late_days'] ?? 0)) * -4) + (((float) ($a['absent_days'] ?? 0)) * -6);
    $bScore = ((float) ($b['attendance_percentage'] ?? 0)) + (((float) ($b['late_days'] ?? 0)) * -4) + (((float) ($b['absent_days'] ?? 0)) * -6);
    return $aScore <=> $bScore;
});
$needsAttentionRows = array_slice($needsAttentionRows, 0, 6);
?>
<section class="hma-month-page" data-att-monthly-page>
    <style>
        /* Monthly Attendance — scoped page CSS using hrms.css EMS variables */
        .hma-month-page {
            --hma-surface: var(--ems-surface);
            --hma-surface-soft: var(--ems-surface-soft);
            --hma-control: var(--ems-control-bg);
            --hma-control-hover: var(--ems-control-hover-bg);
            --hma-text: var(--ems-text);
            --hma-text-deep: var(--ems-text-deep);
            --hma-muted: var(--ems-muted);
            --hma-muted-2: var(--ems-muted-2);
            --hma-border: var(--ems-border-card);
            --hma-border-control: var(--ems-border-control);
            --hma-primary: var(--ems-primary);
            --hma-primary-dark: var(--ems-primary-dark);
            --hma-primary-soft: var(--ems-primary-soft);
            --hma-green: var(--ems-green);
            --hma-blue: var(--ems-blue);
            --hma-orange: var(--ems-orange);
            --hma-red: var(--ems-red);
            --hma-purple: var(--ems-purple);
            --hma-shadow: var(--ems-shadow-card);
            --hma-shadow-hover: var(--ems-shadow-card-hover);
            --hma-radius-xl: var(--ems-radius-xl);
            --hma-radius-lg: var(--ems-radius-lg);
            --hma-radius-md: var(--ems-radius-md);
            --hma-radius-sm: var(--ems-radius-sm);
            width: 100%;
            color: var(--hma-text);
            overflow-x: hidden;
        }

        .hma-month-page * { box-sizing: border-box; min-width: 0; }
        .hma-month-page.is-loading { pointer-events: none; }
        .hma-month-page.is-loading .hma-card,
        .hma-month-page.is-loading .hma-filter-card,
        .hma-month-page.is-loading .hma-employee-card { opacity: .64; }

        .hma-stack { display: grid; gap: 14px; width: 100%; }

        .hma-topbar {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: end;
            gap: 14px;
            padding: 18px;
            border: 1px solid var(--hma-border);
            border-radius: var(--hma-radius-xl);
            background:
                radial-gradient(circle at top left, color-mix(in srgb, var(--hma-primary) 12%, transparent), transparent 34%),
                var(--hma-surface);
            box-shadow: var(--hma-shadow);
        }

        .hma-kicker {
            width: fit-content;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-height: 28px;
            padding: 0 11px;
            border-radius: 999px;
            border: 1px solid var(--hma-border-control);
            background: var(--hma-primary-soft);
            color: var(--hma-primary-dark);
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .02em;
            text-transform: uppercase;
        }

        .hma-kicker svg { width: 14px; height: 14px; stroke-width: 2.2; }

        .hma-title h2 {
            margin: 10px 0 0;
            color: var(--hma-text-deep);
            font-size: clamp(22px, 2.4vw, 30px);
            font-weight: 600;
            letter-spacing: -.04em;
            line-height: 1.05;
        }

        .hma-title-meta {
            margin-top: 8px;
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            color: var(--hma-muted);
            font-size: 12px;
            font-weight: 550;
        }

        .hma-actions {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .hma-month-control { position: relative; }
        .hma-month-native {
            position: absolute;
            inset: 0;
            opacity: 0;
            pointer-events: none;
        }

        .hma-btn,
        .hma-month-pill,
        .hma-input,
        .hma-select {
            min-height: 42px;
            border: 1px solid var(--hma-border-control);
            border-radius: var(--hma-radius-md);
            background: var(--hma-surface);
            color: var(--hma-text-deep);
            outline: 0;
            font-size: 12.5px;
            font-weight: 550;
            transition: background .18s ease, border-color .18s ease, box-shadow .18s ease, transform .18s ease;
        }

        .hma-btn,
        .hma-month-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 0 14px;
            white-space: nowrap;
        }

        .hma-btn:hover,
        .hma-month-pill:hover,
        .hma-input:hover,
        .hma-select:hover { background: var(--hma-control-hover); border-color: var(--ems-border-control-hover); }
        .hma-btn:focus-visible,
        .hma-month-pill:focus-visible,
        .hma-input:focus,
        .hma-select:focus { box-shadow: var(--ems-shadow-focus); border-color: var(--ems-border-focus); }
        .hma-btn svg,
        .hma-month-pill svg { width: 16px; height: 16px; stroke-width: 2.1; }

        .hma-btn.primary {
            color: var(--ems-surface);
            border-color: transparent;
            background: var(--ems-primary-gradient);
        }

        .hma-btn.primary:hover { transform: translateY(-1px); }
        .hma-btn.ghost { background: var(--hma-control); }
        .hma-month-pill { min-width: 188px; }

        .hma-filter-card,
        .hma-card,
        .hma-employee-card {
            border: 1px solid var(--hma-border);
            border-radius: var(--hma-radius-xl);
            background: var(--hma-surface);
            box-shadow: var(--hma-shadow);
        }

        .hma-filter-card { padding: 12px; }
        .hma-filter-grid {
            display: grid;
            grid-template-columns: minmax(220px, 1.45fr) repeat(5, minmax(130px, 1fr)) auto;
            gap: 10px;
            align-items: end;
        }

        .hma-field { display: grid; gap: 6px; }
        .hma-field label {
            color: var(--hma-muted);
            font-size: 10.5px;
            font-weight: 600;
            letter-spacing: .05em;
            text-transform: uppercase;
        }

        .hma-control-wrap { position: relative; }
        .hma-control-wrap svg {
            position: absolute;
            left: 12px;
            top: 50%;
            width: 15px;
            height: 15px;
            color: var(--hma-muted);
            transform: translateY(-50%);
            pointer-events: none;
        }
        .hma-input,
        .hma-select {
            width: 100%;
            padding: 0 12px;
            background: var(--hma-control);
        }
        .hma-control-wrap .hma-input { padding-left: 36px; }
        .hma-filter-clear { min-width: 116px; }
        .hma-filter-clear .hma-btn { width: 100%; }

        .hma-stat-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 12px;
        }

        .hma-stat {
            min-height: 112px;
            padding: 14px;
            display: grid;
            align-content: space-between;
            gap: 10px;
            overflow: hidden;
            position: relative;
        }
        .hma-stat::after {
            content: "";
            position: absolute;
            right: -24px;
            top: -34px;
            width: 88px;
            height: 88px;
            border-radius: 50%;
            background: var(--hma-primary-soft);
            opacity: .9;
        }
        .hma-stat.warning::after { background: color-mix(in srgb, var(--hma-orange) 16%, transparent); }
        .hma-stat.danger::after { background: color-mix(in srgb, var(--hma-red) 13%, transparent); }
        .hma-stat.blue::after { background: color-mix(in srgb, var(--hma-blue) 13%, transparent); }
        .hma-stat.purple::after { background: color-mix(in srgb, var(--hma-purple) 12%, transparent); }

        .hma-stat-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            position: relative;
            z-index: 1;
        }
        .hma-stat-icon {
            width: 34px;
            height: 34px;
            border-radius: var(--hma-radius-md);
            display: grid;
            place-items: center;
            color: var(--hma-primary);
            background: var(--hma-primary-soft);
        }
        .hma-stat.warning .hma-stat-icon { color: var(--hma-orange); background: color-mix(in srgb, var(--hma-orange) 15%, transparent); }
        .hma-stat.danger .hma-stat-icon { color: var(--hma-red); background: color-mix(in srgb, var(--hma-red) 12%, transparent); }
        .hma-stat.blue .hma-stat-icon { color: var(--hma-blue); background: color-mix(in srgb, var(--hma-blue) 12%, transparent); }
        .hma-stat.purple .hma-stat-icon { color: var(--hma-purple); background: color-mix(in srgb, var(--hma-purple) 14%, transparent); }
        .hma-stat-icon svg { width: 18px; height: 18px; stroke-width: 2.1; }

        .hma-stat label {
            position: relative;
            z-index: 1;
            color: var(--hma-muted);
            font-size: 11px;
            font-weight: 550;
            letter-spacing: .01em;
        }
        .hma-stat strong {
            position: relative;
            z-index: 1;
            display: block;
            margin-top: 8px;
            color: var(--hma-text-deep);
            font-size: clamp(20px, 2vw, 25px);
            font-weight: 600;
            letter-spacing: -.035em;
            line-height: 1;
        }
        .hma-stat small {
            position: relative;
            z-index: 1;
            display: block;
            margin-top: 6px;
            color: var(--hma-muted);
            font-size: 11.5px;
            font-weight: 550;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .hma-mini-strip {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 10px;
        }
        .hma-mini-chip {
            min-height: 52px;
            padding: 10px 12px;
            border: 1px solid var(--hma-border);
            border-radius: var(--hma-radius-lg);
            background: var(--hma-surface);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            box-shadow: var(--hma-shadow);
        }
        .hma-mini-chip span { color: var(--hma-muted); font-size: 11.5px; font-weight: 550; }
        .hma-mini-chip strong { color: var(--hma-text-deep); font-size: 13px; font-weight: 600; }

        .hma-board {
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) minmax(320px, .65fr);
            gap: 14px;
            align-items: stretch;
        }

        .hma-card { overflow: hidden; }
        .hma-card-head {
            min-height: 58px;
            padding: 14px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            border-bottom: 1px solid var(--hma-border);
        }
        .hma-card-title { min-width: 0; }
        .hma-card-title strong {
            display: block;
            color: var(--hma-text-deep);
            font-size: 14.5px;
            font-weight: 600;
            letter-spacing: -.02em;
        }
        .hma-card-title span {
            display: block;
            margin-top: 4px;
            color: var(--hma-muted);
            font-size: 11.5px;
            font-weight: 550;
        }
        .hma-count-badge {
            min-height: 28px;
            padding: 0 10px;
            border-radius: 999px;
            background: var(--hma-primary-soft);
            color: var(--hma-primary-dark);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .hma-calendar {
            padding: 14px;
            display: grid;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            gap: 8px;
        }
        .hma-weekday {
            min-height: 24px;
            display: grid;
            place-items: center;
            color: var(--hma-muted);
            font-size: 10.5px;
            font-weight: 600;
            letter-spacing: .04em;
            text-transform: uppercase;
        }
        .hma-day {
            min-height: 76px;
            padding: 9px;
            border: 1px solid var(--hma-border);
            border-radius: var(--hma-radius-md);
            background: var(--hma-surface-soft);
            display: grid;
            align-content: space-between;
            gap: 8px;
            transition: transform .16s ease, box-shadow .16s ease, border-color .16s ease;
        }
        .hma-day:hover { transform: translateY(-1px); box-shadow: 0 8px 22px color-mix(in srgb, var(--hma-text-deep) 8%, transparent); }
        .hma-day.empty { opacity: .34; pointer-events: none; }
        .hma-day.excellent,
        .hma-day.good { background: color-mix(in srgb, var(--hma-green) 9%, var(--hma-surface)); border-color: color-mix(in srgb, var(--hma-green) 18%, var(--hma-border)); }
        .hma-day.average { background: color-mix(in srgb, var(--hma-blue) 8%, var(--hma-surface)); border-color: color-mix(in srgb, var(--hma-blue) 18%, var(--hma-border)); }
        .hma-day.warning { background: color-mix(in srgb, var(--hma-orange) 10%, var(--hma-surface)); border-color: color-mix(in srgb, var(--hma-orange) 20%, var(--hma-border)); }
        .hma-day.danger { background: color-mix(in srgb, var(--hma-red) 8%, var(--hma-surface)); border-color: color-mix(in srgb, var(--hma-red) 18%, var(--hma-border)); }
        .hma-day-top { display: flex; justify-content: space-between; gap: 8px; align-items: center; }
        .hma-day strong { color: var(--hma-text-deep); font-size: 13px; font-weight: 600; }
        .hma-day-percent { color: var(--hma-text-deep); font-size: 11px; font-weight: 600; }
        .hma-day small { color: var(--hma-muted); font-size: 10.5px; font-weight: 550; }

        .hma-attention-list {
            padding: 12px;
            display: grid;
            gap: 9px;
            max-height: 456px;
            overflow-y: auto;
            scrollbar-width: thin;
        }
        .hma-attention-item {
            border: 1px solid var(--hma-border);
            border-radius: var(--hma-radius-lg);
            background: var(--hma-surface-soft);
            padding: 11px;
            display: grid;
            gap: 9px;
        }
        .hma-attention-main {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .hma-person { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .hma-avatar {
            width: 38px;
            height: 38px;
            border-radius: 13px;
            display: grid;
            place-items: center;
            color: var(--ems-surface);
            background: var(--ems-primary-gradient);
            font-size: 11.5px;
            font-weight: 600;
            flex: 0 0 auto;
        }
        .hma-person-copy { min-width: 0; display: grid; gap: 3px; }
        .hma-person-copy strong {
            color: var(--hma-text-deep);
            font-size: 12.5px;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .hma-person-copy small {
            color: var(--hma-muted);
            font-size: 11px;
            font-weight: 550;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .hma-attention-score {
            color: var(--hma-orange);
            background: color-mix(in srgb, var(--hma-orange) 12%, transparent);
            border: 1px solid color-mix(in srgb, var(--hma-orange) 18%, transparent);
            border-radius: 999px;
            min-height: 26px;
            padding: 0 9px;
            display: inline-flex;
            align-items: center;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }
        .hma-attention-meta {
            display: flex;
            gap: 7px;
            flex-wrap: wrap;
        }

        .hma-chip {
            min-height: 24px;
            padding: 0 8px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--hma-muted);
            background: var(--hma-surface);
            border: 1px solid var(--hma-border);
            font-size: 10.5px;
            font-weight: 550;
            white-space: nowrap;
        }
        .hma-chip.good { color: var(--hma-green); background: color-mix(in srgb, var(--hma-green) 10%, transparent); border-color: color-mix(in srgb, var(--hma-green) 18%, transparent); }
        .hma-chip.warn { color: var(--hma-orange); background: color-mix(in srgb, var(--hma-orange) 11%, transparent); border-color: color-mix(in srgb, var(--hma-orange) 18%, transparent); }
        .hma-chip.bad { color: var(--hma-red); background: color-mix(in srgb, var(--hma-red) 9%, transparent); border-color: color-mix(in srgb, var(--hma-red) 16%, transparent); }
        .hma-chip.info { color: var(--hma-blue); background: color-mix(in srgb, var(--hma-blue) 10%, transparent); border-color: color-mix(in srgb, var(--hma-blue) 18%, transparent); }

        .hma-summary-head { margin-top: 2px; }
        .hma-summary-list {
            padding: 12px;
            display: grid;
            gap: 10px;
        }
        .hma-employee-card {
            padding: 13px;
            display: grid;
            grid-template-columns: minmax(210px, 1.4fr) minmax(150px, .85fr) minmax(200px, 1.05fr) minmax(170px, .9fr) minmax(130px, .65fr);
            gap: 12px;
            align-items: center;
            box-shadow: none;
            transition: background .16s ease, border-color .16s ease, transform .16s ease;
        }
        .hma-employee-card:hover { transform: translateY(-1px); background: var(--hma-surface-soft); border-color: color-mix(in srgb, var(--hma-primary) 20%, var(--hma-border)); }
        .hma-card-label {
            display: block;
            color: var(--hma-muted);
            font-size: 10px;
            font-weight: 600;
            letter-spacing: .05em;
            text-transform: uppercase;
            margin-bottom: 7px;
        }
        .hma-team strong,
        .hma-work strong,
        .hma-attendance strong {
            color: var(--hma-text-deep);
            font-size: 12.5px;
            font-weight: 600;
        }
        .hma-team small,
        .hma-work small,
        .hma-attendance small {
            display: block;
            margin-top: 4px;
            color: var(--hma-muted);
            font-size: 11px;
            font-weight: 550;
        }
        .hma-days-row { display: flex; flex-wrap: wrap; gap: 6px; }
        .hma-status-wrap { display: flex; justify-content: flex-end; }
        .hma-status-pill {
            min-height: 28px;
            padding: 0 10px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--hma-green);
            background: color-mix(in srgb, var(--hma-green) 10%, transparent);
            border: 1px solid color-mix(in srgb, var(--hma-green) 18%, transparent);
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }
        .hma-status-pill.warning { color: var(--hma-orange); background: color-mix(in srgb, var(--hma-orange) 11%, transparent); border-color: color-mix(in srgb, var(--hma-orange) 18%, transparent); }
        .hma-status-pill.danger { color: var(--hma-red); background: color-mix(in srgb, var(--hma-red) 9%, transparent); border-color: color-mix(in srgb, var(--hma-red) 16%, transparent); }
        .hma-status-pill.info { color: var(--hma-blue); background: color-mix(in srgb, var(--hma-blue) 10%, transparent); border-color: color-mix(in srgb, var(--hma-blue) 18%, transparent); }

        .hma-empty {
            display: none;
            padding: 28px;
            text-align: center;
            color: var(--hma-muted);
            font-size: 13px;
            font-weight: 550;
        }
        .hma-empty.is-visible { display: block; }

        .hma-toast {
            position: fixed;
            right: 26px;
            bottom: 26px;
            z-index: 99999;
            max-width: 360px;
            padding: 13px 16px;
            border-radius: var(--hma-radius-lg);
            color: var(--ems-surface);
            background: var(--hma-text-deep);
            box-shadow: 0 20px 50px color-mix(in srgb, var(--hma-text-deep) 28%, transparent);
            transform: translateY(18px);
            opacity: 0;
            pointer-events: none;
            transition: .22s ease;
            font-weight: 550;
            font-size: 12.5px;
        }
        .hma-toast.show { transform: translateY(0); opacity: 1; }

        @media (max-width: 1360px) {
            .hma-filter-grid { grid-template-columns: minmax(220px, 1fr) repeat(3, minmax(130px, 1fr)); }
            .hma-filter-clear { grid-column: auto; }
            .hma-stat-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .hma-mini-strip { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .hma-employee-card { grid-template-columns: minmax(220px, 1.2fr) minmax(150px, .9fr) minmax(220px, 1fr); }
            .hma-status-wrap { justify-content: flex-start; }
        }
        @media (max-width: 1180px) {
            .hma-topbar { grid-template-columns: 1fr; align-items: start; }
            .hma-actions { justify-content: flex-start; }
            .hma-board { grid-template-columns: 1fr; }
            .hma-attention-list { max-height: none; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 860px) {
            .hma-filter-grid { grid-template-columns: 1fr 1fr; }
            .hma-stat-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .hma-mini-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .hma-calendar { gap: 6px; padding: 10px; }
            .hma-day { min-height: 58px; padding: 7px; border-radius: var(--hma-radius-sm); }
            .hma-day small { display: none; }
            .hma-attention-list { grid-template-columns: 1fr; }
            .hma-employee-card { grid-template-columns: 1fr; gap: 11px; }
            .hma-card-label { margin-bottom: 5px; }
        }
        @media (max-width: 580px) {
            .hma-actions, .hma-month-control, .hma-month-pill, .hma-btn { width: 100%; }
            .hma-filter-grid { grid-template-columns: 1fr; }
            .hma-stat-grid, .hma-mini-strip { grid-template-columns: 1fr; }
            .hma-topbar { padding: 14px; }
            .hma-calendar { gap: 4px; }
            .hma-day { min-height: 48px; padding: 6px; }
            .hma-day-percent { font-size: 9.5px; }
            .hma-toast { left: 16px; right: 16px; bottom: 16px; max-width: none; }
        }
    </style>

    <div class="hma-stack">
        <header class="hma-topbar" aria-label="Monthly attendance toolbar">
            <div class="hma-title">
                <span class="hma-kicker"><i data-lucide="calendar-check-2"></i> Attendance Month</span>
                <h2>Monthly Attendance</h2>
                <div class="hma-title-meta">
                    <span data-month-picker-label><?= hrms_view_esc(hrms_format_month_label($month)); ?></span>
                    <span>·</span>
                    <span data-footer-info><?= count($rows); ?> employees</span>
                    <span>·</span>
                    <span data-review-count><?= number_format((int) $derivedReviewCount); ?> need review</span>
                </div>
            </div>
            <div class="hma-actions">
                <div class="hma-month-control">
                    <button type="button" class="hma-month-pill" data-action="open-month-picker" aria-label="Select attendance month">
                        <i data-lucide="calendar-days"></i>
                        <span data-month-picker-label><?= hrms_view_esc(hrms_format_month_label($month)); ?></span>
                    </button>
                    <input type="month" class="hma-month-native" value="<?= hrms_view_esc($monthInput); ?>" data-filter="month" aria-label="Attendance month">
                </div>
                <button type="button" class="hma-btn ghost" data-action="refresh"><i data-lucide="refresh-cw"></i>Refresh</button>
                <button type="button" class="hma-btn primary" data-action="export"><i data-lucide="download"></i>Export</button>
            </div>
        </header>

        <section class="hma-filter-card" aria-label="Monthly attendance filters">
            <div class="hma-filter-grid">
                <div class="hma-field">
                    <label>Search</label>
                    <div class="hma-control-wrap">
                        <i data-lucide="search"></i>
                        <input type="search" class="hma-input" data-filter="search" value="<?= hrms_view_esc($selectedFilters['search'] ?? ''); ?>" placeholder="Search employee or code">
                    </div>
                </div>

                <div class="hma-field">
                    <label>Branch</label>
                    <select class="hma-select" data-filter="branch_id" aria-label="Branch">
                        <option value="">All Branches</option>
                        <?php foreach (($filters['branches'] ?? []) as $item): ?>
                            <?php $id = (int) ($item['id'] ?? 0); ?>
                            <option value="<?= $id; ?>"<?= hrms_selected_attr($id, $selectedFilters['branch_id'] ?? ''); ?>><?= hrms_view_esc($item['branch_name'] ?? ''); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="hma-field">
                    <label>Department</label>
                    <select class="hma-select" data-filter="department_id" aria-label="Department">
                        <option value="">All Departments</option>
                        <?php foreach (($filters['departments'] ?? []) as $item): ?>
                            <?php $id = (int) ($item['id'] ?? 0); ?>
                            <option value="<?= $id; ?>" data-branch-id="<?= (int) ($item['branch_id'] ?? 0); ?>"<?= hrms_selected_attr($id, $selectedFilters['department_id'] ?? ''); ?>><?= hrms_view_esc($item['department_name'] ?? ''); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="hma-field">
                    <label>Designation</label>
                    <select class="hma-select" data-filter="designation_id" aria-label="Designation">
                        <option value="">All Designations</option>
                        <?php foreach (($filters['designations'] ?? []) as $item): ?>
                            <?php $id = (int) ($item['id'] ?? 0); ?>
                            <option value="<?= $id; ?>" data-branch-id="<?= (int) ($item['branch_id'] ?? 0); ?>" data-department-id="<?= (int) ($item['department_id'] ?? 0); ?>"<?= hrms_selected_attr($id, $selectedFilters['designation_id'] ?? ''); ?>><?= hrms_view_esc($item['designation_name'] ?? ''); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="hma-field">
                    <label>Shift</label>
                    <select class="hma-select" data-filter="shift_id" aria-label="Shift">
                        <option value="">All Shifts</option>
                        <?php foreach (($filters['shifts'] ?? []) as $item): ?>
                            <?php $id = (int) ($item['id'] ?? 0); ?>
                            <option value="<?= $id; ?>" data-branch-id="<?= (int) ($item['branch_id'] ?? 0); ?>"<?= hrms_selected_attr($id, $selectedFilters['shift_id'] ?? ''); ?>><?= hrms_view_esc($item['shift_name'] ?? ''); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="hma-field">
                    <label>Review</label>
                    <select class="hma-select" data-filter="status" aria-label="Review status">
                        <?php $selectedStatus = (string) ($selectedFilters['status'] ?? ''); ?>
                        <option value=""<?= hrms_selected_attr('', $selectedStatus); ?>>All</option>
                        <option value="low_attendance"<?= hrms_selected_attr('low_attendance', $selectedStatus); ?>>Low Attendance</option>
                        <option value="high_late"<?= hrms_selected_attr('high_late', $selectedStatus); ?>>High Late</option>
                        <option value="payroll_review"<?= hrms_selected_attr('payroll_review', $selectedStatus); ?>>Payroll Review</option>
                        <option value="not_calculated"<?= hrms_selected_attr('not_calculated', $selectedStatus); ?>>Not Calculated</option>
                        <option value="calculated"<?= hrms_selected_attr('calculated', $selectedStatus); ?>>Calculated</option>
                        <option value="locked"<?= hrms_selected_attr('locked', $selectedStatus); ?>>Locked</option>
                    </select>
                </div>

                <div class="hma-field hma-filter-clear">
                    <label>Reset</label>
                    <button type="button" class="hma-btn ghost" data-action="clear"><i data-lucide="filter-x"></i>Clear</button>
                </div>
            </div>
        </section>

        <section class="hma-stat-grid" aria-label="Monthly attendance summary">
            <article class="hma-card hma-stat">
                <div class="hma-stat-head"><label>Total Staff</label><span class="hma-stat-icon"><i data-lucide="users-round"></i></span></div>
                <div><strong data-overview="total_staff"><?= number_format((int) ($overview['total_staff'] ?? 0)); ?></strong><small>Selected staff</small></div>
            </article>
            <article class="hma-card hma-stat blue">
                <div class="hma-stat-head"><label>Attendance %</label><span class="hma-stat-icon"><i data-lucide="gauge"></i></span></div>
                <div><strong data-overview="attendance_percentage"><?= hrms_number_clean($overview['attendance_percentage'] ?? 0); ?>%</strong><small>Present vs working</small></div>
            </article>
            <article class="hma-card hma-stat">
                <div class="hma-stat-head"><label>Present Days</label><span class="hma-stat-icon"><i data-lucide="user-check"></i></span></div>
                <div><strong data-overview="present_days"><?= hrms_number_clean($overview['present_days'] ?? 0); ?></strong><small>Present + late</small></div>
            </article>
            <article class="hma-card hma-stat warning">
                <div class="hma-stat-head"><label>Late Days</label><span class="hma-stat-icon"><i data-lucide="clock-3"></i></span></div>
                <div><strong data-overview="late_days"><?= hrms_number_clean($overview['late_days'] ?? 0); ?></strong><small data-overview="total_late_minutes_label"><?= hrms_minutes_label($overview['total_late_minutes'] ?? 0); ?></small></div>
            </article>
            <article class="hma-card hma-stat danger">
                <div class="hma-stat-head"><label>Absent Days</label><span class="hma-stat-icon"><i data-lucide="user-x"></i></span></div>
                <div><strong data-overview="absent_days"><?= hrms_number_clean($overview['absent_days'] ?? 0); ?></strong><small>Monthly total</small></div>
            </article>
            <article class="hma-card hma-stat purple">
                <div class="hma-stat-head"><label>Payable Days</label><span class="hma-stat-icon"><i data-lucide="wallet-cards"></i></span></div>
                <div><strong data-derived="payable_days"><?= hrms_number_clean($derivedPayableDays); ?></strong><small>Employee summary</small></div>
            </article>
        </section>

        <section class="hma-mini-strip" aria-label="Monthly quick metrics">
            <div class="hma-mini-chip"><span>Leave</span><strong data-overview="leave_days"><?= hrms_number_clean($overview['leave_days'] ?? 0); ?></strong></div>
            <div class="hma-mini-chip"><span>Week Off</span><strong data-overview="week_off_days"><?= hrms_number_clean($overview['week_off_days'] ?? 0); ?></strong></div>
            <div class="hma-mini-chip"><span>Holiday</span><strong data-overview="holiday_days"><?= hrms_number_clean($overview['holiday_days'] ?? 0); ?></strong></div>
            <div class="hma-mini-chip"><span>Half Day</span><strong data-overview="half_days"><?= hrms_number_clean($overview['half_days'] ?? 0); ?></strong></div>
            <div class="hma-mini-chip"><span>Work</span><strong data-overview="total_work_minutes_label"><?= hrms_minutes_label($overview['total_work_minutes'] ?? 0); ?></strong></div>
            <div class="hma-mini-chip"><span>Overtime</span><strong data-overview="total_overtime_minutes_label"><?= hrms_minutes_label($overview['total_overtime_minutes'] ?? 0); ?></strong></div>
        </section>

        <section class="hma-board">
            <article class="hma-card">
                <div class="hma-card-head">
                    <div class="hma-card-title"><strong>Calendar Heatmap</strong><span data-calendar-subtitle><?= hrms_view_esc(hrms_format_month_label($month)); ?> · <?= (int) $monthDays; ?> days</span></div>
                    <span class="hma-count-badge">Daily strength</span>
                </div>
                <div class="hma-calendar" data-heatmap>
                    <?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday): ?>
                        <div class="hma-weekday"><?= hrms_view_esc($weekday); ?></div>
                    <?php endforeach; ?>
                    <?php for ($i = 1; $i < $firstWeekday; $i++): ?>
                        <div class="hma-day empty" aria-hidden="true"></div>
                    <?php endfor; ?>
                    <?php for ($day = 1; $day <= $monthDays; $day++): ?>
                        <?php
                        $dateKey = date('Y-m-d', strtotime(date('Y-m-01', strtotime($month)) . ' +' . ($day - 1) . ' days'));
                        $item = $heatByDate[$dateKey] ?? ['day' => $day, 'percentage' => 0, 'total' => 0, 'attended' => 0, 'tone' => 'danger'];
                        $tone = (string) ($item['tone'] ?? 'danger');
                        ?>
                        <div class="hma-day <?= hrms_view_esc($tone); ?>" title="<?= hrms_view_esc(hrms_format_date_label($dateKey)); ?>">
                            <div class="hma-day-top"><strong><?= (int) $day; ?></strong><span class="hma-day-percent"><?= hrms_number_clean($item['percentage'] ?? 0); ?>%</span></div>
                            <small><?= number_format((int) ($item['attended'] ?? 0)); ?>/<?= number_format((int) ($item['total'] ?? 0)); ?> staff</small>
                        </div>
                    <?php endfor; ?>
                </div>
            </article>

            <article class="hma-card">
                <div class="hma-card-head">
                    <div class="hma-card-title"><strong>Needs Attention</strong><span>Low attendance, late days, missing monthly calculation</span></div>
                    <span class="hma-count-badge" data-review-count><?= number_format((int) $derivedReviewCount); ?></span>
                </div>
                <div class="hma-attention-list" data-risk-list>
                    <?php if (empty($needsAttentionRows)): ?>
                        <div class="hma-empty is-visible">No review items found for this month.</div>
                    <?php endif; ?>
                    <?php foreach ($needsAttentionRows as $row): ?>
                        <?php $percentage = (float) ($row['attendance_percentage'] ?? 0); ?>
                        <div class="hma-attention-item">
                            <div class="hma-attention-main">
                                <div class="hma-person">
                                    <span class="hma-avatar"><?= hrms_view_esc(hrms_initials($row['display_name'] ?? '')); ?></span>
                                    <span class="hma-person-copy">
                                        <strong class="hrms-user-profile-link" data-hrms-profile-user-id="<?= (int) ($row['user_id'] ?? ($row['employee_id'] ?? 0)); ?>" data-hrms-profile-user-name="<?= hrms_view_esc($row['display_name'] ?? ''); ?>"><?= hrms_view_esc($row['display_name'] ?? '—'); ?></strong>
                                        <small><?= hrms_view_esc($row['employee_code'] ?? '—'); ?><?= !empty($row['department_name']) ? ' · ' . hrms_view_esc($row['department_name']) : ''; ?></small>
                                    </span>
                                </div>
                                <span class="hma-attention-score"><?= hrms_number_clean($percentage); ?>%</span>
                            </div>
                            <div class="hma-attention-meta">
                                <span class="hma-chip bad">Absent <?= hrms_number_clean($row['absent_days'] ?? 0); ?></span>
                                <span class="hma-chip warn">Late <?= hrms_number_clean($row['late_days'] ?? 0); ?></span>
                                <span class="hma-chip info"><?= hrms_view_esc(hrms_attendance_label($row['status'] ?? 'not_calculated')); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </article>
        </section>

        <section class="hma-card hma-summary-head">
            <div class="hma-card-head">
                <div class="hma-card-title"><strong>Employee Monthly Summary</strong><span data-footer-info>Showing <?= count($rows); ?> employees for <?= hrms_view_esc(hrms_format_month_label($month)); ?></span></div>
                <span class="hma-count-badge" data-row-count><?= count($rows); ?> rows</span>
            </div>
            <div class="hma-summary-list" data-summary-list>
                <?php foreach ($rows as $row): ?>
                    <?php
                    $percentage = (float) ($row['attendance_percentage'] ?? 0);
                    $tone = hrms_monthly_row_tone($row);
                    $statusClass = $tone === 'danger' ? 'danger' : ($tone === 'warning' || $tone === 'review' ? 'warning' : '');
                    ?>
                    <article class="hma-employee-card">
                        <div class="hma-person">
                            <span class="hma-avatar"><?= hrms_view_esc(hrms_initials($row['display_name'] ?? '')); ?></span>
                            <span class="hma-person-copy">
                                <strong class="hrms-user-profile-link" data-hrms-profile-user-id="<?= (int) ($row['user_id'] ?? ($row['employee_id'] ?? 0)); ?>" data-hrms-profile-user-name="<?= hrms_view_esc($row['display_name'] ?? ''); ?>"><?= hrms_view_esc($row['display_name'] ?? '—'); ?></strong>
                                <small><?= hrms_view_esc($row['employee_code'] ?? '—'); ?><?= !empty($row['branch_name']) ? ' · ' . hrms_view_esc($row['branch_name']) : ''; ?></small>
                            </span>
                        </div>
                        <div class="hma-team">
                            <span class="hma-card-label">Team</span>
                            <strong><?= hrms_view_esc($row['department_name'] ?? '—'); ?></strong>
                            <small><?= hrms_view_esc($row['designation_name'] ?? '—'); ?></small>
                        </div>
                        <div>
                            <span class="hma-card-label">Days</span>
                            <div class="hma-days-row">
                                <span class="hma-chip good">P <?= hrms_number_clean($row['present_days'] ?? 0); ?></span>
                                <span class="hma-chip bad">A <?= hrms_number_clean($row['absent_days'] ?? 0); ?></span>
                                <span class="hma-chip info">L <?= hrms_number_clean($row['leave_days'] ?? 0); ?></span>
                                <span class="hma-chip">WO <?= hrms_number_clean($row['week_off_days'] ?? 0); ?></span>
                            </div>
                        </div>
                        <div class="hma-attendance">
                            <span class="hma-card-label">Attendance</span>
                            <strong><?= hrms_number_clean($percentage); ?>%</strong>
                            <small>Payable <?= hrms_number_clean($row['payable_days'] ?? 0); ?> · Late <?= hrms_minutes_label($row['total_late_minutes'] ?? 0); ?></small>
                        </div>
                        <div class="hma-status-wrap">
                            <span class="hma-status-pill <?= hrms_view_esc($statusClass); ?>"><?= hrms_view_esc(hrms_attendance_label($row['status'] ?? 'not_calculated')); ?></span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <div class="hma-empty<?= empty($rows) ? ' is-visible' : ''; ?>" data-empty>No monthly attendance records found for the selected filters.</div>
        </section>

        <div class="hma-toast" data-att-toast></div>
    </div>

    <script>
        (function() {
            const root = document.currentScript.closest('[data-att-monthly-page]');
            if (!root) return;

            const state = {
                endpoints: <?= hrms_view_json($endpoints); ?>,
                filterOptions: <?= hrms_view_json($filters); ?>,
                overview: <?= hrms_view_json($overview); ?>,
                heatmap: <?= hrms_view_json($heatmap); ?>,
                rows: <?= hrms_view_json($rows); ?>,
                month: <?= hrms_view_json($month); ?>
            };

            const list = root.querySelector('[data-summary-list]');
            const empty = root.querySelector('[data-empty]');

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
                return value ? value.replace(/_/g, ' ').replace(/\b\w/g, function(m) { return m.toUpperCase(); }) : '—';
            }

            function attInitials(name) {
                name = String(name || '').trim();
                if (!name) return '—';
                const parts = name.split(/\s+/);
                const first = (parts[0] || '').charAt(0).toUpperCase();
                const last = (parts[parts.length - 1] || '').charAt(0).toUpperCase();
                return (first + (last !== first ? last : '')).slice(0, 2);
            }

            function numberClean(value) {
                const number = Number(value || 0);
                if (!Number.isFinite(number)) return '0';
                return Number.isInteger(number) ? number.toLocaleString() : number.toFixed(1).replace(/\.0$/, '');
            }

            function minutesLabel(minutes) {
                minutes = parseInt(minutes || 0, 10);
                if (!minutes) return '0m';
                const h = Math.floor(minutes / 60);
                const m = minutes % 60;
                if (h && m) return h + 'h ' + m + 'm';
                return h ? h + 'h' : m + 'm';
            }

            function monthStart(value) {
                value = String(value || '').trim();
                if (/^\d{4}-\d{2}$/.test(value)) return value + '-01';
                if (/^\d{4}-\d{2}-\d{2}$/.test(value)) return value.slice(0, 7) + '-01';
                const d = new Date();
                return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-01';
            }

            function monthInputValue(value) { return monthStart(value).slice(0, 7); }

            function monthLabel(value) {
                const d = new Date(monthStart(value).replace(/-/g, '/'));
                if (Number.isNaN(d.getTime())) return '—';
                return d.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
            }

            function dayLabel(value) {
                const d = new Date(String(value || '').replace(/-/g, '/'));
                if (Number.isNaN(d.getTime())) return '';
                return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            }

            function rowTone(row) {
                const status = String(row.status || '').toLowerCase();
                const pct = Number(row.attendance_percentage || 0);
                const late = Number(row.late_days || 0);
                const absent = Number(row.absent_days || 0);
                if (status === 'not_calculated' || status === 'draft') return 'review';
                if (pct > 0 && pct < 70) return 'danger';
                if (pct < 85 || late >= 3 || absent >= 2) return 'warning';
                return 'good';
            }

            function statusClass(row) {
                const tone = rowTone(row);
                if (tone === 'danger') return ' danger';
                if (tone === 'warning' || tone === 'review') return ' warning';
                return '';
            }

            function attQuery(params) {
                const query = new URLSearchParams();
                Object.keys(params || {}).forEach(function(key) {
                    const value = params[key];
                    if (value !== undefined && value !== null && String(value) !== '' && String(value) !== '0') query.set(key, value);
                });
                return query.toString();
            }

            async function attFetchJson(url, options) {
                const response = await fetch(url, Object.assign({
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                }, options || {}));
                const text = await response.text();
                let json = {};
                try { json = text ? JSON.parse(text) : {}; } catch (e) { throw new Error(text || 'Invalid server response.'); }
                if (!response.ok || json.success === false) throw new Error(json.message || json.error || 'Request failed.');
                return json.data || json.result || json;
            }

            function showToast(message, isError) {
                const toast = root.querySelector('[data-att-toast]');
                if (!toast) return;
                toast.textContent = message || '';
                toast.style.background = isError ? 'var(--ems-red)' : 'var(--ems-text-deep)';
                toast.classList.add('show');
                clearTimeout(root.__attToastTimer);
                root.__attToastTimer = setTimeout(function() { toast.classList.remove('show'); }, 3200);
            }

            function refreshIcons() {
                if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
            }

            function collectFilters() {
                const data = { limit: 200 };
                root.querySelectorAll('[data-filter]').forEach(function(el) {
                    const key = el.dataset.filter;
                    data[key] = key === 'month' ? monthStart(el.value) : el.value;
                });
                return data;
            }

            function optionLabel(item, keys) {
                for (let i = 0; i < keys.length; i++) {
                    const key = keys[i];
                    if (item && item[key] != null && String(item[key]).trim() !== '') return String(item[key]);
                }
                return '—';
            }

            function rebuildSelect(filterName, items, placeholder, labelKeys, selectedValue, predicate, dataAttrs) {
                const select = root.querySelector('[data-filter="' + filterName + '"]');
                if (!select) return;
                const previous = selectedValue != null ? String(selectedValue) : String(select.value || '');
                const available = Array.isArray(items) ? items.filter(function(item) { return !predicate || predicate(item); }) : [];
                let html = '<option value="">' + attEscape(placeholder) + '</option>';
                available.forEach(function(item) {
                    const id = String(item.id || '');
                    if (!id) return;
                    let attrs = '';
                    (dataAttrs || []).forEach(function(attr) { attrs += ' data-' + attr.name + '="' + attEscape(item[attr.source] || '') + '"'; });
                    html += '<option value="' + attEscape(id) + '"' + attrs + (id === previous ? ' selected' : '') + '>' + attEscape(optionLabel(item, labelKeys)) + '</option>';
                });
                select.innerHTML = html;
                let hasPrevious = false;
                Array.prototype.forEach.call(select.options, function(option) { if (option.value === previous) hasPrevious = true; });
                select.value = hasPrevious ? previous : '';
            }

            function syncDependentFilters(changedFilter) {
                const branchId = String((root.querySelector('[data-filter="branch_id"]') || {}).value || '');
                let departmentId = String((root.querySelector('[data-filter="department_id"]') || {}).value || '');
                let designationId = String((root.querySelector('[data-filter="designation_id"]') || {}).value || '');
                let shiftId = String((root.querySelector('[data-filter="shift_id"]') || {}).value || '');

                if (changedFilter === 'branch_id') { departmentId = ''; designationId = ''; shiftId = ''; }
                if (changedFilter === 'department_id') { designationId = ''; }

                rebuildSelect('department_id', state.filterOptions.departments || [], 'All Departments', ['department_name', 'name'], departmentId, function(item) {
                    return !branchId || String(item.branch_id || '') === branchId;
                }, [{ name: 'branch-id', source: 'branch_id' }]);

                departmentId = String((root.querySelector('[data-filter="department_id"]') || {}).value || '');

                rebuildSelect('designation_id', state.filterOptions.designations || [], 'All Designations', ['designation_name', 'name'], designationId, function(item) {
                    return (!branchId || String(item.branch_id || '') === branchId) && (!departmentId || String(item.department_id || '') === departmentId);
                }, [{ name: 'branch-id', source: 'branch_id' }, { name: 'department-id', source: 'department_id' }]);

                rebuildSelect('shift_id', state.filterOptions.shifts || [], 'All Shifts', ['shift_name', 'name'], shiftId, function(item) {
                    return !branchId || String(item.branch_id || '') === branchId;
                }, [{ name: 'branch-id', source: 'branch_id' }]);
            }

            function normalizePayload(payload, filters) {
                payload = payload || {};
                if (payload.monthly_attendance && typeof payload.monthly_attendance === 'object') payload = payload.monthly_attendance;
                return {
                    month: payload.month || payload.attendance_month || (filters ? filters.month : state.month),
                    overview: payload.overview || payload.stats || {},
                    heatmap: Array.isArray(payload.heatmap) ? payload.heatmap : [],
                    rows: Array.isArray(payload.rows) ? payload.rows : []
                };
            }

            function updateOverview(overview) {
                state.overview = overview || {};
                const map = {
                    total_staff: numberClean(state.overview.total_staff || 0),
                    attendance_percentage: numberClean(state.overview.attendance_percentage || 0) + '%',
                    present_days: numberClean(state.overview.present_days || 0),
                    late_days: numberClean(state.overview.late_days || 0),
                    absent_days: numberClean(state.overview.absent_days || 0),
                    leave_days: numberClean(state.overview.leave_days || 0),
                    week_off_days: numberClean(state.overview.week_off_days || 0),
                    holiday_days: numberClean(state.overview.holiday_days || 0),
                    half_days: numberClean(state.overview.half_days || 0),
                    total_work_minutes_label: minutesLabel(state.overview.total_work_minutes || 0),
                    total_late_minutes_label: minutesLabel(state.overview.total_late_minutes || 0),
                    total_overtime_minutes_label: minutesLabel(state.overview.total_overtime_minutes || 0)
                };
                Object.keys(map).forEach(function(key) {
                    root.querySelectorAll('[data-overview="' + key + '"]').forEach(function(el) { el.textContent = map[key]; });
                });
            }

            function renderHeatmap(items) {
                state.heatmap = Array.isArray(items) ? items : [];
                const wrap = root.querySelector('[data-heatmap]');
                if (!wrap) return;
                const monthDate = monthStart(state.month);
                const date = new Date(monthDate + 'T00:00:00');
                const days = new Date(date.getFullYear(), date.getMonth() + 1, 0).getDate();
                const first = (new Date(date.getFullYear(), date.getMonth(), 1).getDay() + 6) % 7;
                const byDate = {};
                state.heatmap.forEach(function(item) { if (item && item.date) byDate[item.date] = item; });
                let html = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].map(function(d) { return '<div class="hma-weekday">' + d + '</div>'; }).join('');
                for (let i = 0; i < first; i++) html += '<div class="hma-day empty" aria-hidden="true"></div>';
                for (let day = 1; day <= days; day++) {
                    const key = date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(day).padStart(2, '0');
                    const item = byDate[key] || { day: day, percentage: 0, total: 0, attended: 0, tone: 'danger' };
                    const tone = attEscape(item.tone || 'danger');
                    html += '<div class="hma-day ' + tone + '" title="' + attEscape(dayLabel(key)) + '">' +
                        '<div class="hma-day-top"><strong>' + day + '</strong><span class="hma-day-percent">' + numberClean(item.percentage || 0) + '%</span></div>' +
                        '<small>' + Number(item.attended || 0).toLocaleString() + '/' + Number(item.total || 0).toLocaleString() + ' staff</small>' +
                        '</div>';
                }
                wrap.innerHTML = html;
                const subtitle = root.querySelector('[data-calendar-subtitle]');
                if (subtitle) subtitle.textContent = monthLabel(state.month) + ' · ' + days + ' days';
            }

            function reviewRows(rows) {
                rows = Array.isArray(rows) ? rows.slice() : [];
                const review = rows.filter(function(row) { return rowTone(row) !== 'good'; });
                review.sort(function(a, b) {
                    const aScore = Number(a.attendance_percentage || 0) - (Number(a.late_days || 0) * 4) - (Number(a.absent_days || 0) * 6);
                    const bScore = Number(b.attendance_percentage || 0) - (Number(b.late_days || 0) * 4) - (Number(b.absent_days || 0) * 6);
                    return aScore - bScore;
                });
                return review;
            }

            function renderRiskList(rows) {
                const wrap = root.querySelector('[data-risk-list]');
                if (!wrap) return;
                const review = reviewRows(rows);
                root.querySelectorAll('[data-review-count]').forEach(function(el) { el.textContent = review.length.toLocaleString(); });
                if (!review.length) {
                    wrap.innerHTML = '<div class="hma-empty is-visible">No review items found for this month.</div>';
                    return;
                }
                wrap.innerHTML = review.slice(0, 6).map(function(row) {
                    return '<div class="hma-attention-item">' +
                        '<div class="hma-attention-main"><div class="hma-person">' +
                        '<span class="hma-avatar">' + attEscape(attInitials(row.display_name || row.employee_name || row.name)) + '</span>' +
                        '<span class="hma-person-copy"><strong class="hrms-user-profile-link" data-hrms-profile-user-id="' + attEscape(row.user_id || row.employee_id || row.id || '') + '" data-hrms-profile-user-name="' + attEscape(row.display_name || row.employee_name || row.name || '') + '">' + attEscape(row.display_name || row.employee_name || row.name || '—') + '</strong>' +
                        '<small>' + attEscape(row.employee_code || '—') + (row.department_name ? ' · ' + attEscape(row.department_name) : '') + '</small></span></div>' +
                        '<span class="hma-attention-score">' + numberClean(row.attendance_percentage || 0) + '%</span></div>' +
                        '<div class="hma-attention-meta"><span class="hma-chip bad">Absent ' + numberClean(row.absent_days || 0) + '</span><span class="hma-chip warn">Late ' + numberClean(row.late_days || 0) + '</span><span class="hma-chip info">' + attEscape(attLabel(row.status || 'not_calculated')) + '</span></div>' +
                        '</div>';
                }).join('');
            }

            function renderRows(rows) {
                state.rows = Array.isArray(rows) ? rows : [];
                let payable = 0;
                state.rows.forEach(function(row) { payable += Number(row.payable_days || 0); });
                root.querySelectorAll('[data-derived="payable_days"]').forEach(function(el) { el.textContent = numberClean(payable); });
                root.querySelectorAll('[data-row-count]').forEach(function(el) { el.textContent = state.rows.length.toLocaleString() + ' rows'; });
                root.querySelectorAll('[data-footer-info]').forEach(function(el) { el.textContent = 'Showing ' + state.rows.length.toLocaleString() + ' employees for ' + monthLabel(state.month); });

                list.innerHTML = state.rows.map(function(row) {
                    const pct = Number(row.attendance_percentage || 0);
                    return '<article class="hma-employee-card">' +
                        '<div class="hma-person"><span class="hma-avatar">' + attEscape(attInitials(row.display_name || row.employee_name || row.name)) + '</span><span class="hma-person-copy"><strong class="hrms-user-profile-link" data-hrms-profile-user-id="' + attEscape(row.user_id || row.employee_id || row.id || '') + '" data-hrms-profile-user-name="' + attEscape(row.display_name || row.employee_name || row.name || '') + '">' + attEscape(row.display_name || row.employee_name || row.name || '—') + '</strong><small>' + attEscape(row.employee_code || '—') + (row.branch_name ? ' · ' + attEscape(row.branch_name) : '') + '</small></span></div>' +
                        '<div class="hma-team"><span class="hma-card-label">Team</span><strong>' + attEscape(row.department_name || '—') + '</strong><small>' + attEscape(row.designation_name || '—') + '</small></div>' +
                        '<div><span class="hma-card-label">Days</span><div class="hma-days-row"><span class="hma-chip good">P ' + numberClean(row.present_days || 0) + '</span><span class="hma-chip bad">A ' + numberClean(row.absent_days || 0) + '</span><span class="hma-chip info">L ' + numberClean(row.leave_days || 0) + '</span><span class="hma-chip">WO ' + numberClean(row.week_off_days || 0) + '</span></div></div>' +
                        '<div class="hma-attendance"><span class="hma-card-label">Attendance</span><strong>' + numberClean(pct) + '%</strong><small>Payable ' + numberClean(row.payable_days || 0) + ' · Late ' + minutesLabel(row.total_late_minutes || 0) + '</small></div>' +
                        '<div class="hma-status-wrap"><span class="hma-status-pill' + statusClass(row) + '">' + attEscape(attLabel(row.status || 'not_calculated')) + '</span></div>' +
                        '</article>';
                }).join('');
                empty.classList.toggle('is-visible', state.rows.length === 0);
                renderRiskList(state.rows);
            }

            function updateMonthPickerLabel() {
                const input = root.querySelector('[data-filter="month"]');
                const labels = root.querySelectorAll('[data-month-picker-label]');
                labels.forEach(function(label) { label.textContent = input ? monthLabel(input.value) : monthLabel(state.month); });
            }

            function setLoading(value) { root.classList.toggle('is-loading', !!value); }

            async function loadData() {
                if (!state.endpoints.monthly_data) {
                    showToast('Monthly data endpoint missing from controller.', true);
                    return;
                }
                const filters = collectFilters();
                const qs = attQuery(filters);
                try {
                    setLoading(true);
                    const data = await attFetchJson(state.endpoints.monthly_data + (qs ? '?' + qs : ''));
                    const payload = normalizePayload(data, filters);
                    state.month = payload.month || filters.month;
                    const monthInput = root.querySelector('[data-filter="month"]');
                    if (monthInput) monthInput.value = monthInputValue(state.month);
                    updateMonthPickerLabel();
                    updateOverview(payload.overview);
                    renderHeatmap(payload.heatmap);
                    renderRows(payload.rows);
                    refreshIcons();
                } catch (e) {
                    showToast(e.message || 'Unable to load monthly attendance.', true);
                } finally {
                    setLoading(false);
                }
            }

            root.querySelectorAll('[data-filter]').forEach(function(el) {
                const handler = function() {
                    clearTimeout(root.__timer);
                    syncDependentFilters(el.dataset.filter);
                    if (el.dataset.filter === 'month') updateMonthPickerLabel();
                    root.__timer = setTimeout(loadData, el.dataset.filter === 'search' ? 260 : 0);
                };
                el.addEventListener('change', handler);
                if (el.dataset.filter === 'month' || el.dataset.filter === 'search') el.addEventListener('input', handler);
            });

            root.addEventListener('click', function(e) {
                const btn = e.target.closest('[data-action]');
                if (!btn) return;
                const action = btn.dataset.action;
                if (action === 'open-month-picker') {
                    const input = root.querySelector('[data-filter="month"]');
                    if (input) {
                        if (typeof input.showPicker === 'function') input.showPicker();
                        else { input.focus(); input.click(); }
                    }
                }
                if (action === 'refresh') loadData();
                if (action === 'clear') {
                    root.querySelectorAll('[data-filter]').forEach(function(el) {
                        if (el.dataset.filter !== 'month') el.value = '';
                    });
                    syncDependentFilters('branch_id');
                    loadData();
                }
                if (action === 'export') {
                    if (state.endpoints.export_monthly) {
                        const qs = attQuery(collectFilters());
                        window.location.href = state.endpoints.export_monthly + (qs ? '?' + qs : '');
                    } else {
                        showToast('Monthly export endpoint missing.', true);
                    }
                }
            });

            syncDependentFilters('init');
            updateMonthPickerLabel();
            updateOverview(state.overview);
            renderRiskList(state.rows);
            refreshIcons();
        })();
    </script>
</section>
