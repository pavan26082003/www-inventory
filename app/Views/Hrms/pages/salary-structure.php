<?php

/**
 * HRMS Salary Structure partial
 * File: app/Views/Hrms/pages/salary-structure.php
 * PHP 7.4.33 compatible.
 */

if (!function_exists('esc')) {
    function esc($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('hrms_salary_money')) {
    function hrms_salary_money($value)
    {
        return '₹' . number_format((float) $value, 2);
    }
}

if (!function_exists('hrms_salary_date')) {
    function hrms_salary_date($value)
    {
        $ts = strtotime((string) $value);
        return $ts ? date('M d, Y', $ts) : 'Not set';
    }
}

if (!function_exists('hrms_salary_json')) {
    function hrms_salary_json($value)
    {
        if (is_array($value)) {
            return $value;
        }
        $decoded = json_decode((string) $value, true);
        return is_array($decoded) ? $decoded : [];
    }
}

if (!function_exists('hrms_salary_site_url')) {
    function hrms_salary_site_url($path)
    {
        if (function_exists('site_url')) {
            return site_url($path);
        }
        return '/index.php/' . ltrim((string) $path, '/');
    }
}

$templates = isset($templates) && is_array($templates) ? $templates : [];
$salaryStructures = isset($salaryStructures) && is_array($salaryStructures) ? $salaryStructures : [];
$employees = isset($employees) && is_array($employees) ? $employees : [];
$employeeBankAccounts = isset($employeeBankAccounts) && is_array($employeeBankAccounts) ? $employeeBankAccounts : [];
$stats = isset($stats) && is_array($stats) ? $stats : [];

$preparedStructures = [];
foreach ($salaryStructures as $structure) {
    $structure['statutory_config'] = hrms_salary_json($structure['statutory_config_json'] ?? '');
    $structure['component_config'] = hrms_salary_json($structure['component_config_json'] ?? '');
    $preparedStructures[] = $structure;
}

$activePayrollSlug = 'salary-structure';

$payrollNav = [
    ['label' => 'Overview', 'slug' => 'payroll-overview', 'icon' => 'layout-dashboard'],
    ['label' => 'Salary Structure', 'slug' => 'salary-structure', 'icon' => 'wallet-cards'],
    ['label' => 'Process Payroll', 'slug' => 'process-payroll', 'icon' => 'calculator'],

    ['label' => 'Records', 'slug' => 'payroll-records', 'icon' => 'history'],
];

$saveEndpoint = hrms_salary_site_url('hrms/admin/payroll/salary-structure/save');
?>



<section class="salary-structure-page" data-salary-page data-save-url="<?= esc($saveEndpoint); ?>" data-structures='<?= esc(json_encode($preparedStructures)); ?>' data-bank-accounts='<?= esc(json_encode($employeeBankAccounts)); ?>'>
    <style>
        .salary-structure-page,
        .salary-structure-page * {
            box-sizing: border-box;
        }

        .salary-structure-page {
            --salary-surface: var(--ems-surface);
            --salary-soft: var(--ems-surface-soft);
            --salary-control: var(--ems-control-bg);
            --salary-control-hover: var(--ems-control-hover-bg);
            --salary-border: var(--ems-border-card);
            --salary-border-soft: var(--ems-border-soft);
            --salary-border-light: var(--ems-border-light);
            --salary-border-control: var(--ems-border-control);
            --salary-border-hover: var(--ems-border-control-hover);
            --salary-text: var(--ems-text);
            --salary-deep: var(--ems-text-deep);
            --salary-muted: var(--ems-muted);
            --salary-muted-2: var(--ems-muted-2);
            --salary-primary: var(--ems-primary);
            --salary-primary-soft: var(--ems-primary-soft);
            --salary-primary-gradient: var(--ems-primary-gradient);
            --salary-blue: var(--ems-blue);
            --salary-purple: var(--ems-purple);
            --salary-orange: var(--ems-orange);
            --salary-red: var(--ems-red);
            --salary-green: var(--ems-green);
            --salary-shadow: var(--ems-shadow-card);
            --salary-shadow-hover: var(--ems-shadow-card-hover);
            --salary-focus: var(--ems-shadow-focus);
            --salary-radius-xl: var(--ems-radius-xl);
            --salary-radius-lg: var(--ems-radius-lg);
            --salary-radius-md: var(--ems-radius-md);
            width: 100%;
            max-width: 100%;
            min-width: 0;
            overflow-x: clip;
            color: var(--salary-text);
        }

        .salary-structure-page i[data-lucide],
        .salary-structure-page svg {
            width: 17px;
            height: 17px;
            stroke-width: 2.25;
            flex: 0 0 auto;
        }

        .salary-shell {
            display: grid;
            gap: 18px;
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }

        .payroll-nav {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 6px;
            border: 1px solid var(--salary-border);
            border-radius: 16px;
            background: var(--salary-soft);
            box-shadow: var(--salary-shadow);
            overflow-x: auto;
            scrollbar-width: none;
        }

        .payroll-nav::-webkit-scrollbar {
            display: none;
        }

        .payroll-nav a {
            min-height: 38px;
            padding: 0 13px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border-radius: 12px;
            color: var(--salary-muted);
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
            text-decoration: none;
            transition: background .16s ease, color .16s ease, transform .16s ease;
        }

        .payroll-nav a:hover {
            background: var(--salary-control-hover);
            color: var(--salary-deep);
            transform: translateY(-1px);
        }

        .payroll-nav a.active {
            background: var(--salary-surface);
            color: var(--salary-primary);
            box-shadow: var(--salary-shadow);
        }

        .payroll-nav a i[data-lucide] {
            width: 15px;
            height: 15px;
        }

        .salary-hero {
            display: block;
            width: 100%;
            max-width: 100%;
            min-width: 0;
            padding: 8px 0 2px;
            background: transparent;
            border: 0;
            box-shadow: none;
        }

        .salary-hero-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            flex-wrap: wrap;
            min-width: 0;
        }

        .salary-heading {
            display: flex;
            align-items: center;
            gap: 16px;
            min-width: 0;
        }

        .salary-page-icon {
            width: 60px;
            height: 60px;
            flex: 0 0 auto;
            display: grid;
            place-items: center;
            border-radius: 20px;
            color: var(--salary-primary);
            background: color-mix(in srgb, var(--salary-primary) 10%, var(--salary-surface));
            border: 1px solid color-mix(in srgb, var(--salary-primary) 20%, var(--salary-border));
        }

        .salary-page-icon svg,
        .salary-page-icon i[data-lucide] {
            width: 27px;
            height: 27px;
            stroke-width: 2.35;
        }

        .salary-title-wrap {
            display: grid;
            gap: 8px;
            min-width: 0;
        }

        .salary-kicker {
            display: none;
        }

        .salary-title {
            margin: 0;
            color: var(--salary-deep);
            font-size: clamp(24px, 2.1vw, 32px);
            font-weight: 650;
            letter-spacing: -.035em;
            line-height: 1.05;
        }

        .salary-subtitle {
            margin: 0;
            color: var(--salary-muted);
            font-size: 13.5px;
            font-weight: 550;
            max-width: 680px;
            line-height: 1.5;
        }

        .salary-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
            flex-wrap: wrap;
            min-width: 0;
        }

        .salary-btn,
        .icon-btn {
            min-height: 46px;
            border: 1px solid var(--salary-border-control);
            border-radius: 14px;
            background: var(--salary-surface);
            color: var(--salary-deep);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 0 15px;
            font-size: 13.5px;
            font-weight: 650;
            cursor: pointer;
            text-decoration: none;
            white-space: nowrap;
            transition: background .18s ease, border-color .18s ease, color .18s ease, transform .18s ease, box-shadow .18s ease;
        }

        .salary-btn:hover,
        .icon-btn:hover {
            transform: translateY(-1px);
            background: var(--salary-control-hover);
            border-color: var(--salary-border-hover);
            color: var(--salary-primary);
        }

        .salary-btn.primary {
            color: var(--salary-surface);
            border-color: transparent;
            background: var(--salary-primary-gradient);
            box-shadow: var(--ems-shadow-pro);
        }

        .salary-btn.soft {
            color: var(--salary-primary);
            border-color: color-mix(in srgb, var(--salary-primary) 18%, var(--salary-border-control));
            background: color-mix(in srgb, var(--salary-primary) 9%, var(--salary-surface));
        }

        .salary-stats {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 14px;
        }

        .salary-stat-card {
            position: relative;
            min-width: 0;
            min-height: 126px;
            overflow: hidden;
            display: grid;
            align-content: space-between;
            gap: 10px;
            padding: 18px;
            border: 1px solid var(--salary-border);
            border-radius: 22px;
            background: var(--salary-surface);
            box-shadow: var(--salary-shadow);
            transition: transform .18s ease, box-shadow .18s ease;
        }

        .salary-stat-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--salary-shadow-hover);
        }

        .salary-stat-card::after {
            content: "";
            position: absolute;
            right: -54px;
            top: -66px;
            width: 148px;
            height: 148px;
            border-radius: 999px;
            background: color-mix(in srgb, var(--salary-primary) 8%, transparent);
            pointer-events: none;
        }

        .salary-stat-card:nth-child(2)::after {
            background: color-mix(in srgb, var(--salary-blue) 8%, transparent);
        }

        .salary-stat-card:nth-child(3)::after {
            background: color-mix(in srgb, var(--salary-red) 8%, transparent);
        }

        .salary-stat-card:nth-child(4)::after {
            background: color-mix(in srgb, var(--salary-purple) 8%, transparent);
        }

        .salary-stat-card:nth-child(5)::after {
            background: color-mix(in srgb, var(--salary-orange) 8%, transparent);
        }

        .salary-stat-card .meta {
            position: relative;
            z-index: 1;
            display: flex;
            justify-content: space-between;
            gap: 10px;
            align-items: center;
            color: var(--salary-muted);
            font-size: 12.5px;
            font-weight: 650;
        }

        .salary-stat-card .value {
            position: relative;
            z-index: 1;
            color: var(--salary-deep);
            font-size: clamp(22px, 2.1vw, 31px);
            font-weight: 650;
            letter-spacing: -.06em;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1;
        }

        .salary-stat-card .note {
            position: relative;
            z-index: 1;
            color: var(--salary-muted);
            font-size: 12px;
            font-weight: 650;
        }

        .salary-chip {
            width: 38px;
            height: 38px;
            flex: 0 0 auto;
            display: grid;
            place-items: center;
            border-radius: 14px;
            color: var(--salary-primary);
            background: color-mix(in srgb, var(--salary-primary) 11%, var(--salary-surface));
            border: 1px solid color-mix(in srgb, var(--salary-primary) 16%, var(--salary-border));
        }

        .salary-chip.blue {
            color: var(--salary-blue);
            background: color-mix(in srgb, var(--salary-blue) 10%, var(--salary-surface));
            border-color: color-mix(in srgb, var(--salary-blue) 16%, var(--salary-border));
        }

        .salary-chip.purple {
            color: var(--salary-purple);
            background: color-mix(in srgb, var(--salary-purple) 10%, var(--salary-surface));
            border-color: color-mix(in srgb, var(--salary-purple) 16%, var(--salary-border));
        }

        .salary-chip.orange {
            color: var(--salary-orange);
            background: color-mix(in srgb, var(--salary-orange) 10%, var(--salary-surface));
            border-color: color-mix(in srgb, var(--salary-orange) 16%, var(--salary-border));
        }

        .salary-chip.red {
            color: var(--salary-red);
            background: color-mix(in srgb, var(--salary-red) 9%, var(--salary-surface));
            border-color: color-mix(in srgb, var(--salary-red) 14%, var(--salary-border));
        }

        .salary-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            min-width: 0;
            padding: 7px;
            border: 1px solid var(--salary-border);
            border-radius: 20px;
            background: var(--salary-surface);
            box-shadow: var(--salary-shadow);
        }

        .salary-tab {
            min-height: 42px;
            border: 1px solid transparent;
            border-radius: 14px;
            background: transparent;
            color: var(--salary-muted);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 0 13px;
            font-size: 12.8px;
            font-weight: 650;
            white-space: nowrap;
            cursor: pointer;
            transition: .18s ease;
        }

        .salary-tab:hover {
            color: var(--salary-primary);
            background: var(--salary-control-hover);
        }

        .salary-tab.active {
            color: var(--salary-surface);
            border-color: transparent;
            background: var(--salary-primary-gradient);
            box-shadow: var(--ems-shadow-pro);
        }

        .salary-panel {
            display: none;
            min-width: 0;
        }

        .salary-panel.active {
            display: grid;
            gap: 16px;
        }

        .salary-card,
        .salary-form-section,
        .salary-toggle-card,
        .salary-preview-card {
            min-width: 0;
            border: 1px solid var(--salary-border);
            background: var(--salary-surface);
            box-shadow: var(--salary-shadow);
        }

        .salary-card {
            border-radius: 24px;
            padding: 20px;
            overflow: hidden;
        }

        .salary-card-head {
            display: flex;
            justify-content: space-between;
            gap: 14px;
            align-items: flex-start;
            flex-wrap: wrap;
            margin-bottom: 16px;
        }

        .salary-card-title {
            margin: 0;
            color: var(--salary-deep);
            font-size: 15px;
            font-weight: 650;
            letter-spacing: -.015em;
            display: flex;
            gap: 9px;
            align-items: center;
        }

        .salary-card-note {
            margin: 6px 0 0;
            color: var(--salary-muted);
            font-size: 12.5px;
            font-weight: 650;
            line-height: 1.55;
        }

        .salary-filters {
            display: grid;
            grid-template-columns: minmax(240px, 1.5fr) repeat(2, minmax(130px, .8fr)) minmax(110px, .45fr);
            gap: 10px;
            margin-bottom: 14px;
            min-width: 0;
        }

        .salary-input,
        .salary-select,
        .salary-textarea {
            width: 100%;
            min-width: 0;
            min-height: 44px;
            border: 1px solid var(--salary-border-control);
            border-radius: 14px;
            background: var(--salary-control);
            color: var(--salary-deep);
            padding: 0 13px;
            font-size: 13px;
            font-weight: 650;
            outline: 0;
        }

        .salary-textarea {
            min-height: 86px;
            padding: 12px 13px;
            resize: vertical;
        }

        .salary-input::placeholder {
            color: var(--ems-muted-5);
        }

        .salary-input:focus,
        .salary-select:focus,
        .salary-textarea:focus {
            background: var(--salary-surface);
            border-color: var(--ems-border-focus);
            box-shadow: var(--salary-focus);
        }

        .salary-field {
            display: grid;
            gap: 7px;
            min-width: 0;
        }

        .salary-field label {
            color: var(--salary-muted);
            font-size: 12px;
            font-weight: 650;
        }

        .salary-form-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.45fr) minmax(330px, .75fr);
            gap: 16px;
            align-items: start;
        }

        .salary-form-section {
            border-radius: 22px;
            padding: 17px;
            display: grid;
            gap: 14px;
            background: linear-gradient(180deg, var(--salary-surface), var(--salary-soft));
        }

        .salary-form-section h4 {
            margin: 0;
            color: var(--salary-deep);
            font-size: 14px;
            font-weight: 650;
            letter-spacing: -.025em;
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .salary-form-row {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 11px;
        }

        .salary-form-row.two {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .salary-form-row.four {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }

        .salary-toggle-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .salary-toggle-card {
            border-radius: 20px;
            padding: 15px;
            display: grid;
            gap: 12px;
        }

        .salary-toggle-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            min-width: 0;
        }

        .salary-toggle-title {
            margin: 0;
            color: var(--salary-deep);
            font-size: 13px;
            font-weight: 650;
            letter-spacing: -.02em;
        }

        .salary-toggle-desc {
            margin: 4px 0 0;
            color: var(--salary-muted);
            font-size: 11.5px;
            font-weight: 650;
            line-height: 1.45;
        }

        .salary-switch {
            position: relative;
            display: inline-flex;
            width: 48px;
            height: 28px;
            flex: 0 0 auto;
        }

        .salary-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .salary-slider {
            position: absolute;
            cursor: pointer;
            inset: 0;
            background: var(--salary-border-soft);
            transition: .2s;
            border-radius: 999px;
            border: 1px solid var(--salary-border-control);
        }

        .salary-slider:before {
            content: '';
            position: absolute;
            width: 22px;
            height: 22px;
            left: 2px;
            top: 2px;
            background: var(--salary-surface);
            transition: .2s;
            border-radius: 50%;
            box-shadow: var(--salary-shadow);
        }

        .salary-switch input:checked+.salary-slider {
            background: var(--salary-primary-gradient);
            border-color: transparent;
        }

        .salary-switch input:checked+.salary-slider:before {
            transform: translateX(20px);
        }

        .salary-toggle-body {
            display: none;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            padding-top: 11px;
            border-top: 1px dashed var(--salary-border);
        }

        .salary-toggle-card.is-on {
            border-color: color-mix(in srgb, var(--salary-primary) 20%, var(--salary-border));
        }

        .salary-toggle-card.is-on .salary-toggle-body {
            display: grid;
        }

        .salary-preview {
            position: sticky;
            top: 14px;
            display: grid;
            gap: 12px;
        }

        .salary-preview-card {
            border-radius: 24px;
            padding: 17px;
            display: grid;
            gap: 13px;
            background: linear-gradient(180deg, var(--salary-surface), var(--salary-soft));
        }

        .preview-total {
            border-radius: 18px;
            padding: 16px;
            display: grid;
            gap: 5px;
            color: var(--salary-surface);
            background: var(--salary-primary-gradient);
            box-shadow: var(--ems-shadow-pro);
        }

        .preview-total span {
            font-size: 12px;
            font-weight: 650;
            opacity: .88;
        }

        .preview-total strong {
            font-size: 28px;
            font-weight: 650;
            letter-spacing: -.06em;
        }

        .preview-line {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            align-items: center;
            font-size: 13px;
            font-weight: 650;
            padding: 9px 0;
            border-bottom: 1px dashed var(--salary-border);
        }

        .preview-line:last-child {
            border-bottom: 0;
        }

        .preview-line span {
            color: var(--salary-muted);
            font-weight: 650;
        }

        .preview-line strong {
            color: var(--salary-deep);
        }

        .preview-line.danger strong {
            color: var(--salary-red);
        }

        .preview-line.good strong {
            color: var(--salary-primary);
        }

        .salary-table-wrap {
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
        }

        .salary-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 8px;
            table-layout: fixed;
        }

        .salary-table th {
            text-align: left;
            color: var(--salary-muted);
            font-size: 11px;
            font-weight: 650;
            text-transform: uppercase;
            letter-spacing: .04em;
            padding: 0 10px 6px;
        }

        .salary-table td {
            background: var(--salary-surface);
            border-top: 1px solid var(--salary-border);
            border-bottom: 1px solid var(--salary-border);
            color: var(--salary-text);
            padding: 12px 10px;
            font-size: 12px;
            font-weight: 650;
            vertical-align: middle;
            overflow-wrap: anywhere;
        }

        .salary-table td:first-child {
            border-left: 1px solid var(--salary-border);
            border-radius: 14px 0 0 14px;
        }

        .salary-table td:last-child {
            border-right: 1px solid var(--salary-border);
            border-radius: 0 14px 14px 0;
        }

        .employee-cell {
            display: flex;
            gap: 10px;
            align-items: center;
            min-width: 0;
        }

        .avatar {
            width: 38px;
            height: 38px;
            border-radius: 14px;
            background: color-mix(in srgb, var(--salary-primary) 10%, var(--salary-surface));
            color: var(--salary-primary);
            display: grid;
            place-items: center;
            font-weight: 650;
            flex: 0 0 auto;
        }

        .employee-name {
            color: var(--salary-deep);
            font-weight: 650;
            overflow-wrap: anywhere;
        }

        .employee-meta {
            color: var(--salary-muted);
            font-size: 11px;
            font-weight: 650;
            margin-top: 3px;
        }

        .pill-row {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }

        .pill {
            border-radius: 999px;
            padding: 5px 8px;
            font-size: 10px;
            font-weight: 650;
            color: var(--salary-muted);
            background: var(--salary-soft);
            border: 1px solid var(--salary-border-light);
            white-space: nowrap;
        }

        .pill.on {
            color: var(--salary-primary);
            background: color-mix(in srgb, var(--salary-primary) 10%, var(--salary-surface));
            border-color: color-mix(in srgb, var(--salary-primary) 16%, var(--salary-border));
        }

        .pill.off {
            color: var(--salary-red);
            background: color-mix(in srgb, var(--salary-red) 8%, var(--salary-surface));
            border-color: color-mix(in srgb, var(--salary-red) 14%, var(--salary-border));
        }

        .pill.info {
            color: var(--salary-blue);
            background: color-mix(in srgb, var(--salary-blue) 9%, var(--salary-surface));
            border-color: color-mix(in srgb, var(--salary-blue) 14%, var(--salary-border));
        }

        .salary-bank-helper {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            margin-top: 10px;
            padding: 10px 12px;
            border: 1px solid var(--salary-border-light);
            border-radius: var(--salary-radius-md);
            background: var(--salary-soft);
            color: var(--salary-muted);
            font-size: 12px;
            line-height: 1.45;
        }

        .salary-bank-helper svg,
        .salary-bank-helper i[data-lucide] {
            width: 15px;
            height: 15px;
            color: var(--salary-primary);
            margin-top: 1px;
            flex: 0 0 auto;
        }

        .salary-bank-note {
            display: block;
            margin-top: 6px;
            color: var(--salary-muted);
            font-size: 11px;
            line-height: 1.35;
        }

        .empty-card {
            padding: 28px;
            text-align: center;
            color: var(--salary-muted);
            font-weight: 650;
            border: 1px dashed var(--salary-border);
            border-radius: 18px;
            background: var(--salary-soft);
        }

        .salary-alert {
            display: none;
            border-radius: 16px;
            padding: 12px 14px;
            font-size: 13px;
            font-weight: 650;
            border: 1px solid var(--salary-border);
        }

        .salary-alert.success {
            display: block;
            color: var(--salary-primary);
            background: color-mix(in srgb, var(--salary-primary) 10%, var(--salary-surface));
        }

        .salary-alert.error {
            display: block;
            color: var(--salary-red);
            background: color-mix(in srgb, var(--salary-red) 9%, var(--salary-surface));
        }

        .action-row {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            justify-content: flex-end;
        }


        .salary-structure-page strong {
            font-weight: 650;
        }

        .salary-table .action-row .icon-btn {
            min-height: 34px;
            padding: 0 10px;
            border-radius: 11px;
            font-size: 11.5px;
        }

        .salary-card,
        .salary-form-section,
        .salary-toggle-card,
        .salary-preview-card {
            transition: border-color .18s ease, box-shadow .18s ease, transform .18s ease;
        }

        .salary-toggle-card:hover,
        .salary-preview-card:hover {
            border-color: var(--salary-border-hover);
            box-shadow: var(--salary-shadow-hover);
            transform: translateY(-1px);
        }

        .salary-table td strong {
            font-weight: 650;
        }

        @media (max-width: 1200px) {
            .salary-filters {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .salary-stats {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }

            .salary-form-grid {
                grid-template-columns: 1fr;
            }

            .salary-preview {
                position: static;
            }
        }

        @media (max-width: 900px) {

            .salary-filters,
            .salary-form-row,
            .salary-form-row.two,
            .salary-form-row.four,
            .salary-toggle-grid {
                grid-template-columns: 1fr;
            }

            .salary-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .salary-toggle-body {
                grid-template-columns: 1fr;
            }

            .salary-structure-page .payroll-nav a {
                flex: 1 1 160px;
            }
        }

        @media (max-width: 520px) {
            .payroll-nav {
                display: grid;
                grid-template-columns: 1fr;
            }

            .payroll-nav a {
                width: 100%;
                flex: unset;
                white-space: normal;
            }
        }

        @media (max-width: 720px) {
            .salary-hero-top {
                align-items: stretch;
                flex-direction: column;
            }

            .salary-heading {
                align-items: flex-start;
            }

            .salary-page-icon {
                width: 52px;
                height: 52px;
                border-radius: 18px;
            }

            .salary-actions {
                width: 100%;
            }

            .salary-actions .salary-btn {
                flex: 1 1 100%;
            }

            .salary-stats {
                grid-template-columns: 1fr;
            }

            .salary-tabs {
                display: grid;
                grid-template-columns: 1fr;
            }

            .salary-tab {
                width: 100%;
            }

            .salary-table thead {
                display: none;
            }

            .salary-table,
            .salary-table tbody,
            .salary-table tr,
            .salary-table td {
                display: block;
                width: 100%;
            }

            .salary-table tr {
                background: var(--salary-surface);
                border: 1px solid var(--salary-border);
                border-radius: 18px;
                padding: 10px;
                margin-bottom: 10px;
            }

            .salary-table td {
                border: 0 !important;
                border-radius: 0 !important;
                padding: 8px 4px;
            }

            .salary-table td::before {
                content: attr(data-label);
                display: block;
                color: var(--salary-muted);
                font-size: 10px;
                font-weight: 650;
                text-transform: uppercase;
                margin-bottom: 3px;
            }
        }


        /* =========================================================
           Salary Structure polish — UI preference normalization
           Keeps the payroll component area compact, even and scrollable
           ========================================================= */
        .salary-structure-page {
            font-family: "Outfit", ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            overflow-x: hidden;
        }

        .salary-assignment-card {
            display: grid;
            gap: 14px;
        }

        .salary-col-employee {
            width: 26%;
        }

        .salary-col-action {
            width: 14%;
        }

        .salary-shell,
        .salary-hero,
        .salary-card,
        .salary-form-section,
        .salary-toggle-card,
        .salary-preview-card,
        .salary-stat-card,
        .salary-table-wrap,
        .salary-tabs,
        .preview-total,
        .empty-card,
        .salary-alert,
        .salary-table tr {
            border-radius: 8px !important;
        }

        .salary-btn,
        .icon-btn,
        .salary-tab,
        .salary-input,
        .salary-select,
        .salary-textarea,
        .salary-table .action-row .icon-btn {
            border-radius: 6px !important;
        }

        .pill,
        .salary-chip {
            border-radius: 5px !important;
        }

        .salary-page-icon,
        .avatar {
            border-radius: 8px !important;
        }

        .salary-title,
        .salary-card-title,
        .salary-form-section h4,
        .salary-toggle-title,
        .salary-field label,
        .salary-input,
        .salary-select,
        .salary-textarea,
        .salary-tab,
        .salary-btn,
        .employee-name,
        .employee-meta,
        .pill,
        .preview-line,
        .preview-total span,
        .salary-alert,
        .salary-table th,
        .salary-table td {
            font-weight: 500 !important;
        }

        .salary-title,
        .salary-card-title,
        .salary-form-section h4,
        .salary-stat-card .value,
        .preview-total strong,
        .employee-name,
        .salary-table td strong {
            font-weight: 600 !important;
        }

        .salary-components-section {
            max-height: 620px;
            overflow-y: auto;
            overflow-x: hidden;
            padding-right: 12px;
            scrollbar-width: thin;
            scrollbar-color: var(--salary-border-hover) transparent;
        }

        .salary-components-section::-webkit-scrollbar {
            width: 8px;
        }

        .salary-components-section::-webkit-scrollbar-thumb {
            background: var(--salary-border-hover);
            border-radius: 8px;
        }

        .salary-components-section::-webkit-scrollbar-track {
            background: transparent;
        }

        .salary-components-section h4 {
            position: sticky;
            top: 0;
            z-index: 2;
            padding: 2px 0 10px;
            background: linear-gradient(180deg, var(--salary-surface), var(--salary-soft));
        }

        .salary-toggle-grid {
            grid-template-columns: repeat(2, minmax(260px, 1fr));
            gap: 10px;
            align-items: start;
        }

        .salary-toggle-card {
            padding: 11px 12px;
            gap: 10px;
            min-width: 0;
            min-height: 76px;
            background: var(--salary-surface);
        }

        .salary-toggle-card:hover,
        .salary-preview-card:hover {
            transform: none;
        }

        .salary-toggle-head {
            align-items: center;
            gap: 10px;
        }

        .salary-toggle-title {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 0;
            line-height: 1.25;
            font-size: 13px;
        }

        .salary-toggle-title svg,
        .salary-toggle-title i[data-lucide] {
            width: 17px;
            height: 17px;
            flex: 0 0 auto;
            color: var(--salary-primary);
        }

        .salary-toggle-desc {
            margin-top: 4px;
            font-size: 11.5px;
            font-weight: 400 !important;
            line-height: 1.45;
        }

        .salary-switch {
            width: 42px;
            height: 24px;
        }

        .salary-slider:before {
            width: 18px;
            height: 18px;
            left: 2px;
            top: 2px;
        }

        .salary-switch input:checked + .salary-slider:before {
            transform: translateX(18px);
        }

        .salary-toggle-body {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 9px;
            padding: 10px;
            border: 1px solid var(--salary-border-light);
            border-radius: 8px;
            background: var(--salary-soft);
        }

        .salary-toggle-body .salary-field {
            gap: 5px;
        }

        .salary-toggle-body .salary-input,
        .salary-toggle-body .salary-select {
            min-height: 38px;
            padding: 0 10px;
            font-size: 12px;
        }

        .salary-input-gap {
            margin-top: 8px;
        }

        .salary-form-row,
        .salary-form-row.two,
        .salary-form-row.four {
            gap: 10px;
        }

        .salary-input,
        .salary-select {
            min-height: 42px;
        }

        .salary-table-wrap {
            overflow-x: auto;
            overflow-y: visible;
            -webkit-overflow-scrolling: touch;
        }

        .salary-table td:first-child {
            border-radius: 8px 0 0 8px !important;
        }

        .salary-table td:last-child {
            border-radius: 0 8px 8px 0 !important;
        }

        @media (max-width: 1100px) {
            .salary-toggle-grid {
                grid-template-columns: 1fr;
            }

            .salary-components-section {
                max-height: 560px;
            }
        }

        @media (max-width: 720px) {
            .salary-components-section {
                max-height: none;
                overflow: visible;
                padding-right: 0;
            }

            .salary-toggle-grid,
            .salary-toggle-body {
                grid-template-columns: 1fr;
            }

            .salary-toggle-card {
                min-height: 0;
            }

            .salary-tabs {
                display: flex !important;
                flex-wrap: nowrap !important;
                overflow-x: auto;
                scrollbar-width: none;
            }

            .salary-tabs::-webkit-scrollbar {
                display: none;
            }

            .salary-tab {
                flex: 0 0 auto;
                width: auto !important;
            }
        }

    </style>

    <div class="salary-shell">
        <nav class="payroll-nav" aria-label="Payroll navigation">
            <?php foreach ($payrollNav as $nav): ?>
                <a href="#<?= esc($nav['slug']); ?>"
                    class="<?= $nav['slug'] === $activePayrollSlug ? 'active' : ''; ?>"
                    data-route="<?= esc($nav['slug']); ?>">
                    <i data-lucide="<?= esc($nav['icon']); ?>"></i>
                    <span><?= esc($nav['label']); ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <header class="salary-hero">
            <div class="salary-hero-top">
                <div class="salary-heading">
                    <span class="salary-page-icon"><i data-lucide="wallet-cards"></i></span>
                    <div class="salary-title-wrap">
                        <span class="salary-kicker">Payroll Setup</span>
                        <h2 class="salary-title">Salary Structure</h2>
                        <p class="salary-subtitle">Manage salary breakup, payroll components, effective dates, and revisions.</p>
                    </div>
                </div>
                <div class="salary-actions">
                    <button type="button" class="salary-btn soft" data-salary-tab-open="assign"><i data-lucide="plus-circle"></i> Assign Salary</button>
                    <button type="button" class="salary-btn primary" form="salaryStructureForm" data-submit-salary><i data-lucide="save"></i> Save Salary</button>
                </div>
            </div>
        </header>

        <section class="salary-stats">
            <article class="salary-stat-card">
                <div class="meta"><span>Active Employees</span><span class="salary-chip"><i data-lucide="users"></i></span></div>
                <div class="value"><?= (int) ($stats['active_employees'] ?? 0); ?></div>
                <div class="note">Payroll eligible staff</div>
            </article>
            <article class="salary-stat-card">
                <div class="meta"><span>Salary Assigned</span><span class="salary-chip blue"><i data-lucide="check-circle"></i></span></div>
                <div class="value"><?= (int) ($stats['assigned_employees'] ?? 0); ?></div>
                <div class="note">Active structures</div>
            </article>
            <article class="salary-stat-card">
                <div class="meta"><span>Salary Missing</span><span class="salary-chip red"><i data-lucide="alert-circle"></i></span></div>
                <div class="value"><?= (int) ($stats['pending_mapping'] ?? 0); ?></div>
                <div class="note">Needs setup</div>
            </article>
            <article class="salary-stat-card">
                <div class="meta"><span>Monthly Gross</span><span class="salary-chip purple"><i data-lucide="wallet"></i></span></div>
                <div class="value"><?= hrms_salary_money($stats['monthly_gross_total'] ?? 0); ?></div>
                <div class="note">Active gross</div>
            </article>
            <article class="salary-stat-card">
                <div class="meta"><span>Statutory Enabled</span><span class="salary-chip orange"><i data-lucide="landmark"></i></span></div>
                <div class="value"><?= (int) ($stats['statutory_enabled'] ?? 0); ?></div>
                <div class="note">Mapped components</div>
            </article>
        </section>

        <nav class="salary-tabs" aria-label="Salary tabs">
            <button type="button" class="salary-tab active" data-salary-tab="list"><i data-lucide="list-checks"></i> Employee Salaries</button>
            <button type="button" class="salary-tab" data-salary-tab="assign"><i data-lucide="wallet-cards"></i> Assign / Revise Salary</button>
            <button type="button" class="salary-tab" data-salary-tab="statutory"><i data-lucide="scale"></i> Components</button>
            <button type="button" class="salary-tab" data-salary-tab="history"><i data-lucide="history"></i> Revision History</button>
        </nav>

        <section class="salary-panel active" data-panel="list">
            <div class="salary-card">
                <div class="salary-card-head">
                    <div>
                        <h3 class="salary-card-title"><i data-lucide="users"></i> Employee Salary List</h3>
                    </div>
                </div>
                <div class="salary-filters">
                    <input class="salary-input" type="search" data-salary-search placeholder="Search employee, code, department...">
                    <select class="salary-select" data-filter-status>
                        <option value="">All status</option>
                        <option value="active">Active</option>
                        <option value="draft">Draft</option>
                        <option value="inactive">Inactive</option>
                    </select>
                    <select class="salary-select" data-filter-statutory>
                        <option value="">All statutory</option>
                        <option value="pf">PF enabled</option>
                        <option value="esi">ESI enabled</option>
                        <option value="tds">TDS enabled</option>
                        <option value="pt">PT enabled</option>
                    </select>
                    <button type="button" class="salary-btn" data-clear-filters><i data-lucide="rotate-ccw"></i> Reset</button>
                </div>
                <div class="salary-table-wrap">
                    <?php if (!empty($preparedStructures)): ?>
                        <table class="salary-table" data-salary-table>
                            <thead>
                                <tr>
                                    <th class="salary-col-employee">Employee</th>
                                    <th>Gross</th>
                                    <th>Breakup</th>
                                    <th>Statutory</th>
                                    <th>Payroll Bank</th>
                                    <th>Effective</th>
                                    <th>Status</th>
                                    <th class="salary-col-action">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($preparedStructures as $row):
                                    $stat = $row['statutory_config'];
                                    $employeeText = strtolower(($row['display_name'] ?? '') . ' ' . ($row['employee_code'] ?? '') . ' ' . ($row['department_name'] ?? '') . ' ' . ($row['designation_name'] ?? ''));
                                    $initials = strtoupper(substr((string) ($row['display_name'] ?? 'E'), 0, 1));
                                ?>
                                    <tr data-search="<?= esc($employeeText); ?>" data-status="<?= esc($row['status'] ?? ''); ?>" data-pf="<?= !empty($row['pf_enabled']) ? '1' : '0'; ?>" data-esi="<?= !empty($row['esi_enabled']) ? '1' : '0'; ?>" data-tds="<?= !empty($row['tds_enabled']) ? '1' : '0'; ?>" data-pt="<?= !empty($row['professional_tax_enabled']) ? '1' : '0'; ?>">
                                        <td data-label="Employee">
                                            <div class="employee-cell"><span class="avatar"><?= esc($initials); ?></span>
                                                <div>
                                                    <div class="employee-name"><?= esc($row['display_name'] ?? 'Employee'); ?></div>
                                                    <div class="employee-meta"><?= esc($row['employee_code'] ?? ''); ?> · <?= esc($row['department_name'] ?? 'No department'); ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td data-label="Gross"><strong><?= hrms_salary_money($row['monthly_gross'] ?? 0); ?></strong>
                                            <div class="employee-meta">CTC <?= hrms_salary_money($row['monthly_ctc'] ?? ($row['monthly_gross'] ?? 0)); ?></div>
                                        </td>
                                        <td data-label="Breakup">
                                            <div class="employee-meta">Basic <?= hrms_salary_money($row['basic_amount'] ?? 0); ?></div>
                                            <div class="employee-meta">HRA <?= hrms_salary_money($row['hra_amount'] ?? 0); ?></div>
                                        </td>
                                        <td data-label="Statutory">
                                            <div class="pill-row"><span class="pill <?= !empty($row['pf_enabled']) ? 'on' : 'off'; ?>">PF <?= !empty($row['pf_enabled']) ? 'On' : 'Off'; ?></span><span class="pill <?= !empty($row['esi_enabled']) ? 'on' : 'off'; ?>">ESI <?= !empty($row['esi_enabled']) ? 'On' : 'Off'; ?></span><span class="pill <?= !empty($row['tds_enabled']) ? 'on' : 'off'; ?>">TDS <?= !empty($row['tds_enabled']) ? 'On' : 'Off'; ?></span><span class="pill <?= !empty($row['professional_tax_enabled']) ? 'on' : 'off'; ?>">PT <?= !empty($row['professional_tax_enabled']) ? 'On' : 'Off'; ?></span></div>
                                        </td>
                                        <td data-label="Payroll Bank">
                                            <strong><?= esc($row['payroll_bank_account_label'] ?? 'Not selected'); ?></strong>
                                            <div class="employee-meta"><span class="pill <?= (($row['bank_selection_status'] ?? '') === 'verified') ? 'on' : ((($row['bank_selection_status'] ?? '') === 'missing') ? 'off' : 'info'); ?>"><?= esc(ucfirst(str_replace('_', ' ', (string) ($row['bank_selection_status'] ?? 'missing')))); ?></span></div>
                                        </td>
                                        <td data-label="Effective"><strong><?= hrms_salary_date($row['effective_from'] ?? ''); ?></strong>
                                            <div class="employee-meta">To <?= hrms_salary_date($row['effective_to'] ?? ''); ?></div>
                                        </td>
                                        <td data-label="Status"><span class="pill info"><?= esc(ucfirst((string) ($row['status'] ?? 'active'))); ?></span></td>
                                        <td data-label="Action">
                                            <div class="action-row"><button type="button" class="icon-btn" data-edit-salary="<?= (int) ($row['id'] ?? 0); ?>"><i data-lucide="pencil"></i>Edit</button><button type="button" class="icon-btn" data-revise-salary="<?= (int) ($row['id'] ?? 0); ?>"><i data-lucide="git-branch"></i>Revise</button></div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="empty-card">No salary structures found. Assign a salary to continue.</div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="salary-panel" data-panel="assign">
            <div class="salary-alert" data-salary-alert></div>
            <form id="salaryStructureForm" class="salary-form-grid" data-salary-form>
                <input type="hidden" name="id" value="">
                <div class="salary-card salary-assignment-card">
                    <div class="salary-form-section">
                        <h4><i data-lucide="user-round"></i> Employee & Effective Date</h4>
                        <div class="salary-form-row">
                            <div class="salary-field"><label>Employee</label><select class="salary-select" name="user_id" required>
                                    <option value="">Select employee</option><?php foreach ($employees as $employee): ?><option value="<?= (int) ($employee['id'] ?? 0); ?>"><?= esc(($employee['employee_code'] ?? '') . ' - ' . ($employee['display_name'] ?? 'Employee')); ?></option><?php endforeach; ?>
                                </select></div>
                            <div class="salary-field"><label>Structure Name</label><input class="salary-input" name="structure_name" placeholder="Monthly salary structure"></div>
                            <div class="salary-field"><label>Status</label><select class="salary-select" name="status">
                                    <option value="active">Active</option>
                                    <option value="draft">Draft</option>
                                    <option value="inactive">Inactive</option>
                                </select></div>
                        </div>
                        <div class="salary-form-row">
                            <div class="salary-field"><label>Effective From</label><input class="salary-input" type="date" name="effective_from" value="<?= esc(date('Y-m-01')); ?>" required></div>
                            <div class="salary-field"><label>Effective To</label><input class="salary-input" type="date" name="effective_to"></div>
                            <div class="salary-field"><label>Monthly CTC</label><input class="salary-input" type="number" step="0.01" name="monthly_ctc" data-money-input placeholder="0.00"></div>
                        </div>
                    </div>

                    <div class="salary-form-section">
                        <h4><i data-lucide="wallet-cards"></i> Salary Payment Account</h4>
                        <div class="salary-form-row three">
                            <div class="salary-field"><label>Payment Mode</label><select class="salary-select" name="payroll_payment_mode">
                                    <option value="bank_transfer">Bank Transfer</option>
                                    <option value="cash">Cash</option>
                                    <option value="cheque">Cheque</option>
                                    <option value="hold">Hold Payment</option>
                                </select><span class="salary-bank-note">Finance will use this mode when processing the payroll request.</span></div>
                            <div class="salary-field"><label>Payroll Bank Account</label><select class="salary-select" name="payroll_bank_account_id" data-payroll-bank-select>
                                    <option value="">Select employee first</option>
                                </select><span class="salary-bank-note">Fetched from eFactor user bank accounts marked for payroll credit.</span></div>
                            <div class="salary-field"><label>Bank Verification Required</label><select class="salary-select" name="bank_verification_required">
                                    <option value="1">Yes - require verified bank</option>
                                    <option value="0">No - allow pending bank</option>
                                </select><span class="salary-bank-note">Keep enabled for normal salary disbursement.</span></div>
                        </div>
                        <div class="salary-bank-helper" data-bank-helper><i data-lucide="info"></i><span>Select an employee to load payroll bank accounts from eFactor.</span></div>
                    </div>

                    <div class="salary-form-section">
                        <h4><i data-lucide="indian-rupee"></i> Earnings Breakup</h4>
                        <div class="salary-form-row three">
                            <div class="salary-field"><label>Monthly Gross</label><input class="salary-input" type="number" step="0.01" name="monthly_gross" data-money-input required placeholder="30000"></div>
                            <div class="salary-field"><label>Basic Salary</label><input class="salary-input" type="number" step="0.01" name="basic_amount" data-money-input placeholder="15000"></div>
                            <div class="salary-field"><label>HRA</label><input class="salary-input" type="number" step="0.01" name="hra_amount" data-money-input placeholder="6000"></div>
                        </div>
                        <div class="salary-form-row four">
                            <div class="salary-field"><label>DA</label><input class="salary-input" type="number" step="0.01" name="da_amount" data-money-input></div>
                            <div class="salary-field"><label>Conveyance</label><input class="salary-input" type="number" step="0.01" name="conveyance_amount" data-money-input></div>
                            <div class="salary-field"><label>Medical</label><input class="salary-input" type="number" step="0.01" name="medical_amount" data-money-input></div>
                            <div class="salary-field"><label>Special Allowance</label><input class="salary-input" type="number" step="0.01" name="special_allowance_amount" data-money-input></div>
                        </div>
                        <div class="salary-form-row four">
                            <div class="salary-field"><label>Shift Allowance</label><input class="salary-input" type="number" step="0.01" name="shift_allowance_amount" data-money-input></div>
                            <div class="salary-field"><label>Other Allowance</label><input class="salary-input" type="number" step="0.01" name="allowance_amount" data-money-input></div>
                            <div class="salary-field"><label>Fixed Incentive</label><input class="salary-input" type="number" step="0.01" name="fixed_incentive_amount" data-money-input></div>
                            <div class="salary-field"><label>Other Earnings</label><input class="salary-input" type="number" step="0.01" name="other_earnings_amount" data-money-input></div>
                        </div>
                    </div>

                    <div class="salary-form-section salary-components-section">
                        <h4><i data-lucide="sliders-horizontal"></i> Payroll Components</h4>
                        <div class="salary-toggle-grid">
                            <?php
                            $toggleCards = [
                                ['pf_enabled', 'PF Contribution', 'Employee and employer PF calculation.', 'landmark'],
                                ['vpf_enabled', 'VPF', 'Optional employee-side voluntary PF deduction.', 'piggy-bank'],
                                ['esi_enabled', 'ESI Contribution', 'Employee and employer ESI calculation.', 'heart-pulse'],
                                ['professional_tax_enabled', 'Professional Tax', 'State-wise professional tax deduction.', 'receipt-indian-rupee'],
                                ['tds_enabled', 'TDS / Income Tax', 'Monthly TDS or tax deduction.', 'file-text'],
                                ['lwf_enabled', 'Labour Welfare Fund', 'State-wise employee/employer LWF.', 'hand-coins'],
                                ['gratuity_enabled', 'Gratuity Provision', 'Employer-side gratuity provision for CTC view.', 'shield-check'],
                                ['statutory_bonus_enabled', 'Statutory Bonus', 'Bonus/provision toggle.', 'badge-percent'],
                                ['loan_advance_enabled', 'Loan / Advance Recovery', 'Recurring recovery deduction.', 'credit-card'],
                                ['insurance_enabled', 'Insurance / Group Policy', 'Employee insurance premium deduction.', 'umbrella'],
                                ['canteen_transport_enabled', 'Canteen / Transport', 'Recurring facility recovery.', 'bus'],
                                ['reimbursement_enabled', 'Reimbursement / Claims', 'Paid separately as reimbursement.', 'wallet'],
                                ['leave_encashment_enabled', 'Leave Encashment', 'Leave encashment payout.', 'calendar-check'],
                                ['minimum_wage_check_enabled', 'Minimum Wage Check', 'Information-only validation check.', 'badge-check'],
                                ['overtime_enabled', 'Overtime Eligible', 'Allow OT calculation in payroll draft.', 'timer'],
                                ['bonus_enabled', 'Reward / Bonus Eligible', 'Enable bonus and reward component.', 'gift'],
                                ['unused_cl_reward_enabled', 'Unused CL Reward', 'Reward employee for unused casual leave.', 'sparkles'],
                            ];
                            foreach ($toggleCards as $card): ?>
                                <div class="salary-toggle-card" data-toggle-card="<?= esc($card[0]); ?>">
                                    <div class="salary-toggle-head">
                                        <div>
                                            <h5 class="salary-toggle-title"><i data-lucide="<?= esc($card[3]); ?>"></i> <?= esc($card[1]); ?></h5>
                                            <p class="salary-toggle-desc"><?= esc($card[2]); ?></p>
                                        </div>
                                        <label class="salary-switch"><input type="checkbox" name="<?= esc($card[0]); ?>" value="1" data-toggle-input="<?= esc($card[0]); ?>"><span class="salary-slider"></span></label>
                                    </div>
                                    <div class="salary-toggle-body" data-toggle-body="<?= esc($card[0]); ?>">
                                        <?php if ($card[0] === 'pf_enabled'): ?>
                                            <div class="salary-field"><label>UAN</label><input class="salary-input" name="uan"></div>
                                            <div class="salary-field"><label>PF Base</label><select class="salary-select" name="pf_base">
                                                    <option value="basic_da">Basic + DA</option>
                                                    <option value="basic">Basic</option>
                                                    <option value="gross">Gross</option>
                                                    <option value="custom">Custom</option>
                                                </select></div>
                                            <div class="salary-field"><label>Employee %</label><input class="salary-input" type="number" step="0.01" name="pf_employee_rate" value="12" data-money-input></div>
                                            <div class="salary-field"><label>Employer %</label><input class="salary-input" type="number" step="0.01" name="pf_employer_rate" value="12" data-money-input></div>
                                            <div class="salary-field"><label>Ceiling Applied</label><select class="salary-select" name="pf_ceiling_enabled">
                                                    <option value="1">Yes</option>
                                                    <option value="0">No</option>
                                                </select></div>
                                            <div class="salary-field"><label>Ceiling / Custom Wage</label><input class="salary-input" type="number" step="0.01" name="pf_ceiling_amount" value="15000" data-money-input><input class="salary-input salary-input-gap" type="number" step="0.01" name="pf_custom_wage_amount" placeholder="Custom wage" data-money-input></div>
                                        <?php elseif ($card[0] === 'vpf_enabled'): ?>
                                            <div class="salary-field"><label>VPF %</label><input class="salary-input" type="number" step="0.01" name="vpf_employee_rate" data-money-input></div>
                                            <div class="salary-field"><label>Fixed VPF Amount</label><input class="salary-input" type="number" step="0.01" name="vpf_monthly_amount" data-money-input></div>
                                        <?php elseif ($card[0] === 'esi_enabled'): ?>
                                            <div class="salary-field"><label>ESI Number</label><input class="salary-input" name="esi_number"></div>
                                            <div class="salary-field"><label>Wage Limit</label><input class="salary-input" type="number" step="0.01" name="esi_wage_limit" value="21000" data-money-input></div>
                                            <div class="salary-field"><label>Employee %</label><input class="salary-input" type="number" step="0.01" name="esi_employee_rate" value="0.75" data-money-input></div>
                                            <div class="salary-field"><label>Employer %</label><input class="salary-input" type="number" step="0.01" name="esi_employer_rate" value="3.25" data-money-input></div>
                                        <?php elseif ($card[0] === 'professional_tax_enabled'): ?>
                                            <div class="salary-field"><label>State</label><input class="salary-input" name="pt_state" value="Andhra Pradesh"></div>
                                            <div class="salary-field"><label>Monthly PT</label><input class="salary-input" type="number" step="0.01" name="professional_tax_amount" value="200" data-money-input></div>
                                        <?php elseif ($card[0] === 'tds_enabled'): ?>
                                            <div class="salary-field"><label>PAN</label><input class="salary-input" name="pan"></div>
                                            <div class="salary-field"><label>Tax Regime</label><select class="salary-select" name="tax_regime">
                                                    <option value="new">New</option>
                                                    <option value="old">Old</option>
                                                </select></div>
                                            <div class="salary-field"><label>Monthly TDS</label><input class="salary-input" type="number" step="0.01" name="tds_monthly_amount" data-money-input></div>
                                            <div class="salary-field"><label>Annual Taxable Estimate</label><input class="salary-input" type="number" step="0.01" name="annual_taxable_income" data-money-input></div>
                                        <?php elseif ($card[0] === 'lwf_enabled'): ?>
                                            <div class="salary-field"><label>LWF State</label><input class="salary-input" name="lwf_state"></div>
                                            <div class="salary-field"><label>Employee LWF</label><input class="salary-input" type="number" step="0.01" name="lwf_employee_amount" data-money-input></div>
                                            <div class="salary-field"><label>Employer LWF</label><input class="salary-input" type="number" step="0.01" name="lwf_employer_amount" data-money-input></div>
                                        <?php elseif ($card[0] === 'gratuity_enabled'): ?>
                                            <div class="salary-field"><label>Gratuity %</label><input class="salary-input" type="number" step="0.01" name="gratuity_rate" value="4.81" data-money-input></div>
                                        <?php elseif ($card[0] === 'statutory_bonus_enabled'): ?>
                                            <div class="salary-field"><label>Monthly Bonus Amount</label><input class="salary-input" type="number" step="0.01" name="statutory_bonus_amount" data-money-input></div>
                                        <?php elseif ($card[0] === 'loan_advance_enabled'): ?>
                                            <div class="salary-field"><label>Recovery Amount</label><input class="salary-input" type="number" step="0.01" name="loan_advance_amount" data-money-input></div>
                                        <?php elseif ($card[0] === 'insurance_enabled'): ?>
                                            <div class="salary-field"><label>Insurance Premium</label><input class="salary-input" type="number" step="0.01" name="insurance_amount" data-money-input></div>
                                        <?php elseif ($card[0] === 'canteen_transport_enabled'): ?>
                                            <div class="salary-field"><label>Monthly Recovery</label><input class="salary-input" type="number" step="0.01" name="canteen_transport_amount" data-money-input></div>
                                        <?php elseif ($card[0] === 'reimbursement_enabled'): ?>
                                            <div class="salary-field"><label>Reimbursement Amount</label><input class="salary-input" type="number" step="0.01" name="reimbursement_amount" data-money-input></div>
                                        <?php elseif ($card[0] === 'leave_encashment_enabled'): ?>
                                            <div class="salary-field"><label>Leave Encashment</label><input class="salary-input" type="number" step="0.01" name="leave_encashment_amount" data-money-input></div>
                                        <?php elseif ($card[0] === 'minimum_wage_check_enabled'): ?>
                                            <div class="salary-field"><label>Monthly Minimum Wage</label><input class="salary-input" type="number" step="0.01" name="minimum_wage_monthly" data-money-input></div>
                                        <?php else: ?>
                                            <div class="salary-field"><label>Enabled in payroll draft</label><input class="salary-input" value="Yes" readonly></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <aside class="salary-preview">
                    <div class="salary-preview-card">
                        <div class="preview-total"><span>Estimated net before attendance</span><strong data-preview="net">₹0.00</strong></div>
                        <div class="preview-line"><span>Monthly Gross</span><strong data-preview="gross">₹0.00</strong></div>
                        <div class="preview-line"><span>Employer Cost / CTC</span><strong data-preview="ctc">₹0.00</strong></div>
                        <div class="preview-line danger"><span>Employee Deductions</span><strong data-preview="deductions">₹0.00</strong></div>
                        <div class="preview-line"><span>Employer Contributions</span><strong data-preview="employer">₹0.00</strong></div>
                        <div class="preview-line good"><span>Extra Payouts</span><strong data-preview="extras">₹0.00</strong></div>
                    </div>
                    <div class="salary-preview-card">
                        <h3 class="salary-card-title"><i data-lucide="info"></i> Components Included</h3>
                        <p class="salary-card-note">PF, VPF, ESI, Professional Tax, TDS, LWF, Gratuity, Statutory Bonus, Loan/Advance, Insurance, Canteen/Transport, Reimbursement, Leave Encashment, OT, Bonus, Unused CL Reward.</p>
                    </div>
                </aside>
            </form>
        </section>

        <section class="salary-panel" data-panel="statutory">
            <div class="salary-card">
                <div class="salary-card-head">
                    <div>
                        <h3 class="salary-card-title"><i data-lucide="scale"></i> Payroll Components</h3>
                    </div>
                </div>
                <div class="salary-toggle-grid">
                    <div class="salary-toggle-card">
                        <h5 class="salary-toggle-title">Employee deductions</h5>
                        <p class="salary-toggle-desc">PF, VPF, ESI, Professional Tax, TDS, LWF, loan/advance, insurance, canteen/transport, LOP and late deductions reduce net salary.</p>
                    </div>
                    <div class="salary-toggle-card">
                        <h5 class="salary-toggle-title">Employer contributions</h5>
                        <p class="salary-toggle-desc">Employer PF, employer ESI, employer LWF, gratuity provision, and statutory bonus provision increase company cost but do not reduce employee net pay.</p>
                    </div>
                    <div class="salary-toggle-card">
                        <h5 class="salary-toggle-title">Extra payouts</h5>
                        <p class="salary-toggle-desc">Overtime, bonus/reward, unused CL reward, reimbursement, and leave encashment increase payable amount when enabled.</p>
                    </div>
                    <div class="salary-toggle-card">
                        <h5 class="salary-toggle-title">Validation Checks</h5>
                        <p class="salary-toggle-desc">Minimum wage and eligibility checks keep salary setup ready before processing.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="salary-panel" data-panel="history">
            <div class="salary-card">
                <div class="salary-card-head">
                    <div>
                        <h3 class="salary-card-title"><i data-lucide="history"></i> Revision History</h3>
                    </div>
                </div>
                <div class="salary-table-wrap">
                    <table class="salary-table">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Gross</th>
                                <th>Effective From</th>
                                <th>Effective To</th>
                                <th>Updated</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($preparedStructures as $row): ?>
                                <tr>
                                    <td data-label="Employee"><?= esc($row['display_name'] ?? 'Employee'); ?></td>
                                    <td data-label="Gross"><?= hrms_salary_money($row['monthly_gross'] ?? 0); ?></td>
                                    <td data-label="Effective From"><?= hrms_salary_date($row['effective_from'] ?? ''); ?></td>
                                    <td data-label="Effective To"><?= hrms_salary_date($row['effective_to'] ?? ''); ?></td>
                                    <td data-label="Updated"><?= hrms_salary_date($row['updated_at'] ?? $row['created_at'] ?? ''); ?></td>
                                    <td data-label="Status"><span class="pill info"><?= esc(ucfirst((string) ($row['status'] ?? 'active'))); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>

    <script>
        (function() {
            var page = document.querySelector('[data-salary-page]');
            if (!page || page.dataset.ready === '1') return;
            page.dataset.ready = '1';
            var form = page.querySelector('[data-salary-form]');
            var structures = [];
            try {
                structures = JSON.parse(page.getAttribute('data-structures') || '[]');
            } catch (e) {
                structures = [];
            }
            var bankAccounts = {};
            try {
                bankAccounts = JSON.parse(page.getAttribute('data-bank-accounts') || '{}');
            } catch (e) {
                bankAccounts = {};
            }

            function money(v) {
                var n = Number(v || 0);
                return '₹' + n.toLocaleString('en-IN', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            function val(name) {
                var el = form ? form.querySelector('[name="' + name + '"]') : null;
                return el ? Number(el.value || 0) : 0;
            }

            function checked(name) {
                var el = form ? form.querySelector('[name="' + name + '"]') : null;
                return !!(el && el.checked);
            }

            function setPreview(key, value) {
                var el = page.querySelector('[data-preview="' + key + '"]');
                if (el) el.textContent = money(value);
            }

            function openTab(name) {
                page.querySelectorAll('[data-salary-tab]').forEach(function(b) {
                    b.classList.toggle('active', b.dataset.salaryTab === name);
                });
                page.querySelectorAll('[data-panel]').forEach(function(p) {
                    p.classList.toggle('active', p.dataset.panel === name);
                });
                if (window.lucide) window.lucide.createIcons();
            }
            page.querySelectorAll('[data-salary-tab], [data-salary-tab-open]').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    openTab(btn.dataset.salaryTab || btn.dataset.salaryTabOpen);
                });
            });
            page.querySelectorAll('[data-payroll-page]').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    var slug = btn.dataset.payrollPage;
                    if (slug === 'salary-structure') return;
                    if (window.HRMSAdmin && typeof window.HRMSAdmin.loadPage === 'function') {
                        window.HRMSAdmin.loadPage(slug);
                        return;
                    }
                    window.location.hash = slug;
                });
            });

            function setBankHelper(message, type) {
                var helper = page.querySelector('[data-bank-helper] span');
                var wrap = page.querySelector('[data-bank-helper]');
                if (helper) helper.textContent = message;
                if (wrap) wrap.dataset.status = type || 'info';
            }

            function updateBankOptions(selectedId) {
                if (!form) return;
                var employeeSelect = form.querySelector('[name="user_id"]');
                var bankSelect = form.querySelector('[data-payroll-bank-select]');
                if (!employeeSelect || !bankSelect) return;
                var userId = employeeSelect.value || '';
                var accounts = bankAccounts[userId] || [];
                bankSelect.innerHTML = '';
                if (!userId) {
                    var choose = document.createElement('option');
                    choose.value = '';
                    choose.textContent = 'Select employee first';
                    bankSelect.appendChild(choose);
                    bankSelect.disabled = true;
                    setBankHelper('Select an employee to load payroll bank accounts from eFactor.', 'info');
                    return;
                }
                if (!accounts.length) {
                    var empty = document.createElement('option');
                    empty.value = '';
                    empty.textContent = 'No payroll bank account found';
                    bankSelect.appendChild(empty);
                    bankSelect.disabled = true;
                    setBankHelper('No active payroll bank account was found in eFactor for this employee. Add or verify bank details in eFactor before sending payroll to Finance.', 'missing');
                    return;
                }
                var blank = document.createElement('option');
                blank.value = '';
                blank.textContent = 'Use default payroll account';
                bankSelect.appendChild(blank);
                accounts.forEach(function(account) {
                    var opt = document.createElement('option');
                    opt.value = String(account.id || '');
                    opt.textContent = account.label || ((account.bank_name || 'Bank') + ' · ' + (account.account_number_masked || 'Account hidden'));
                    opt.dataset.status = account.verification_status || 'pending';
                    if (selectedId && Number(selectedId) === Number(account.id || 0)) {
                        opt.selected = true;
                    } else if (!selectedId && Number(account.payroll_primary || 0) === 1 && !bankSelect.value) {
                        opt.selected = true;
                    }
                    bankSelect.appendChild(opt);
                });
                bankSelect.disabled = false;
                updateBankHelperFromSelection();
            }

            function updateBankHelperFromSelection() {
                var bankSelect = form ? form.querySelector('[data-payroll-bank-select]') : null;
                if (!bankSelect || bankSelect.disabled) return;
                var opt = bankSelect.options[bankSelect.selectedIndex];
                if (!opt || !opt.value) {
                    setBankHelper('Finance will use the default payroll-enabled eFactor bank account for this employee.', 'info');
                    return;
                }
                var status = opt.dataset.status || 'pending';
                var label = opt.textContent || 'Selected bank account';
                setBankHelper(label + ' selected. Verification status: ' + status.replace(/_/g, ' ') + '.', status);
            }

            function syncToggles() {
                page.querySelectorAll('[data-toggle-card]').forEach(function(card) {
                    var key = card.dataset.toggleCard;
                    var input = card.querySelector('[data-toggle-input="' + key + '"]');
                    card.classList.toggle('is-on', !!(input && input.checked));
                });
            }

            function calcPreview() {
                var gross = val('monthly_gross'),
                    basic = val('basic_amount'),
                    hra = val('hra_amount'),
                    da = val('da_amount'),
                    allowance = val('allowance_amount');
                var ctc = val('monthly_ctc') || gross;
                var deductions = 0,
                    employer = 0,
                    extras = 0;
                if (checked('pf_enabled')) {
                    var pfBase = basic + da;
                    if ((form.querySelector('[name="pf_base"]') || {}).value === 'basic') pfBase = basic;
                    if ((form.querySelector('[name="pf_base"]') || {}).value === 'gross') pfBase = gross;
                    if ((form.querySelector('[name="pf_base"]') || {}).value === 'custom') pfBase = val('pf_custom_wage_amount') || pfBase;
                    var ceiling = (form.querySelector('[name="pf_ceiling_enabled"]') || {}).value !== '0';
                    if (ceiling) pfBase = Math.min(pfBase, val('pf_ceiling_amount') || 15000);
                    deductions += pfBase * ((val('pf_employee_rate') || 12) / 100);
                    employer += pfBase * ((val('pf_employer_rate') || 12) / 100);
                }
                if (checked('vpf_enabled')) {
                    deductions += val('vpf_monthly_amount') || ((basic + allowance) * ((val('vpf_employee_rate') || 0) / 100));
                }
                if (checked('esi_enabled') && gross <= (val('esi_wage_limit') || 21000)) {
                    deductions += gross * ((val('esi_employee_rate') || .75) / 100);
                    employer += gross * ((val('esi_employer_rate') || 3.25) / 100);
                }
                if (checked('professional_tax_enabled')) deductions += val('professional_tax_amount') || 200;
                if (checked('tds_enabled')) deductions += val('tds_monthly_amount');
                if (checked('lwf_enabled')) {
                    deductions += val('lwf_employee_amount');
                    employer += val('lwf_employer_amount');
                }
                if (checked('gratuity_enabled')) employer += basic * ((val('gratuity_rate') || 4.81) / 100);
                if (checked('statutory_bonus_enabled')) {
                    extras += val('statutory_bonus_amount');
                    employer += val('statutory_bonus_amount');
                }
                if (checked('loan_advance_enabled')) deductions += val('loan_advance_amount');
                if (checked('insurance_enabled')) deductions += val('insurance_amount');
                if (checked('canteen_transport_enabled')) deductions += val('canteen_transport_amount');
                if (checked('reimbursement_enabled')) extras += val('reimbursement_amount');
                if (checked('leave_encashment_enabled')) extras += val('leave_encashment_amount');
                setPreview('gross', gross);
                setPreview('ctc', ctc + employer);
                setPreview('deductions', deductions);
                setPreview('employer', employer);
                setPreview('extras', extras);
                setPreview('net', gross + extras - deductions);
            }
            page.addEventListener('input', function(e) {
                if (e.target.matches('input, select')) {
                    syncToggles();
                    calcPreview();
                }
            });
            page.addEventListener('change', function(e) {
                if (e.target.matches('[name="user_id"]')) updateBankOptions('');
                if (e.target.matches('[data-payroll-bank-select]')) updateBankHelperFromSelection();
                if (e.target.matches('input, select')) {
                    syncToggles();
                    calcPreview();
                }
            });

            function fillForm(row, revise) {
                if (!form || !row) return;
                form.reset();
                var statutory = row.statutory_config || {};
                var components = row.component_config || {};
                var earnings = components.earnings || {};
                var deductions = components.deductions || {};
                var map = {
                    id: revise ? '' : row.id,
                    user_id: row.user_id,
                    payroll_payment_mode: row.payroll_payment_mode || 'bank_transfer',
                    payroll_bank_account_id: row.payroll_bank_account_id || '',
                    bank_verification_required: (typeof row.bank_verification_required === 'undefined' ? 1 : row.bank_verification_required),
                    structure_name: revise ? ((row.structure_name || 'Salary') + ' Revision') : row.structure_name,
                    status: row.status || 'active',
                    effective_from: revise ? new Date().toISOString().slice(0, 10) : row.effective_from,
                    effective_to: revise ? '' : row.effective_to,
                    monthly_ctc: row.monthly_ctc || row.monthly_gross,
                    monthly_gross: row.monthly_gross,
                    basic_amount: row.basic_amount,
                    hra_amount: row.hra_amount,
                    da_amount: earnings.da_amount,
                    conveyance_amount: earnings.conveyance_amount,
                    medical_amount: earnings.medical_amount,
                    special_allowance_amount: earnings.special_allowance_amount,
                    shift_allowance_amount: earnings.shift_allowance_amount,
                    allowance_amount: earnings.other_allowance_amount || row.allowance_amount,
                    fixed_incentive_amount: earnings.fixed_incentive_amount,
                    other_earnings_amount: earnings.other_earnings_amount || row.other_earnings_amount,
                    reimbursement_amount: earnings.reimbursement_amount,
                    leave_encashment_amount: earnings.leave_encashment_amount,
                    loan_advance_amount: deductions.loan_advance_amount,
                    insurance_amount: deductions.insurance_amount,
                    canteen_transport_amount: deductions.canteen_transport_amount,
                    other_deduction_amount: deductions.other_deduction_amount
                };
                Object.keys(map).forEach(function(name) {
                    var el = form.querySelector('[name="' + name + '"]');
                    if (el && map[name] !== null && typeof map[name] !== 'undefined') el.value = map[name];
                });
                updateBankOptions(map.payroll_bank_account_id || '');
                Object.keys(statutory).forEach(function(key) {
                    var toggle = form.querySelector('[name="' + key + '_enabled"]');
                    if (toggle) toggle.checked = !!statutory[key].enabled;
                    Object.keys(statutory[key] || {}).forEach(function(sub) {
                        var fieldName = key + '_' + sub;
                        if (key === 'pf' && sub === 'uan') fieldName = 'uan';
                        if (key === 'pf' && sub === 'base') fieldName = 'pf_base';
                        if (key === 'pf' && sub === 'ceiling_enabled') fieldName = 'pf_ceiling_enabled';
                        if (key === 'pf' && sub === 'ceiling_amount') fieldName = 'pf_ceiling_amount';
                        if (key === 'pf' && sub === 'custom_wage_amount') fieldName = 'pf_custom_wage_amount';
                        if (key === 'esi' && sub === 'esi_number') fieldName = 'esi_number';
                        if (key === 'professional_tax' && sub === 'monthly_amount') fieldName = 'professional_tax_amount';
                        if (key === 'professional_tax' && sub === 'state') fieldName = 'pt_state';
                        if (key === 'tds' && sub === 'monthly_amount') fieldName = 'tds_monthly_amount';
                        if (key === 'tds' && sub === 'pan') fieldName = 'pan';
                        if (key === 'tds' && sub === 'tax_regime') fieldName = 'tax_regime';
                        if (key === 'tds' && sub === 'annual_taxable_income') fieldName = 'annual_taxable_income';
                        if (key === 'lwf' && sub === 'employee_amount') fieldName = 'lwf_employee_amount';
                        if (key === 'lwf' && sub === 'employer_amount') fieldName = 'lwf_employer_amount';
                        if (key === 'lwf' && sub === 'state') fieldName = 'lwf_state';
                        if (key === 'gratuity' && sub === 'rate') fieldName = 'gratuity_rate';
                        if (key === 'statutory_bonus' && sub === 'monthly_amount') fieldName = 'statutory_bonus_amount';
                        if (key === 'minimum_wage_check' && sub === 'monthly_minimum') fieldName = 'minimum_wage_monthly';
                        var field = form.querySelector('[name="' + fieldName + '"]');
                        if (field && typeof statutory[key][sub] !== 'object') field.value = statutory[key][sub];
                    });
                });
                ['overtime_enabled', 'bonus_enabled', 'unused_cl_reward_enabled'].forEach(function(name) {
                    var el = form.querySelector('[name="' + name + '"]');
                    if (el) el.checked = !!Number(row[name] || 0);
                });
                syncToggles();
                calcPreview();
                openTab('assign');
            }
            page.querySelectorAll('[data-edit-salary]').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    var id = Number(btn.dataset.editSalary || 0);
                    fillForm(structures.find(function(r) {
                        return Number(r.id) === id;
                    }), false);
                });
            });
            page.querySelectorAll('[data-revise-salary]').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    var id = Number(btn.dataset.reviseSalary || 0);
                    fillForm(structures.find(function(r) {
                        return Number(r.id) === id;
                    }), true);
                });
            });
            var alert = page.querySelector('[data-salary-alert]');

            function showAlert(type, msg) {
                if (!alert) return;
                alert.className = 'salary-alert ' + type;
                alert.textContent = msg;
            }
            if (form) {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    var url = page.getAttribute('data-save-url');
                    var fd = new FormData(form);
                    fetch(url, {
                            method: 'POST',
                            body: fd,
                            credentials: 'same-origin',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        })
                        .then(function(r) {
                            return r.json();
                        })
                        .then(function(json) {
                            if (!json || json.success === false) throw new Error((json && json.message) || 'Unable to save salary structure.');
                            showAlert('success', json.message || 'Salary structure saved.');
                        })
                        .catch(function(err) {
                            showAlert('error', err.message || 'Unable to save salary structure.');
                        });
                });
            }
            page.querySelector('[data-submit-salary]').addEventListener('click', function() {
                if (form) form.requestSubmit();
            });
            if (form) updateBankOptions('');
            var search = page.querySelector('[data-salary-search]');

            function applyFilters() {
                var q = (search ? search.value : '').toLowerCase().trim();
                var status = (page.querySelector('[data-filter-status]') || {}).value || '';
                var stat = (page.querySelector('[data-filter-statutory]') || {}).value || '';
                page.querySelectorAll('[data-salary-table] tbody tr').forEach(function(tr) {
                    var ok = true;
                    if (q && (tr.dataset.search || '').indexOf(q) === -1) ok = false;
                    if (status && tr.dataset.status !== status) ok = false;
                    if (stat && tr.dataset[stat] !== '1') ok = false;
                    tr.style.display = ok ? '' : 'none';
                });
            }
            page.querySelectorAll('[data-salary-search], [data-filter-status], [data-filter-statutory]').forEach(function(el) {
                el.addEventListener('input', applyFilters);
                el.addEventListener('change', applyFilters);
            });
            var reset = page.querySelector('[data-clear-filters]');
            if (reset) reset.addEventListener('click', function() {
                page.querySelectorAll('[data-salary-search], [data-filter-status], [data-filter-statutory]').forEach(function(el) {
                    el.value = '';
                });
                applyFilters();
            });
            syncToggles();
            calcPreview();
            if (window.lucide) window.lucide.createIcons();
        })();
    </script>
</section>