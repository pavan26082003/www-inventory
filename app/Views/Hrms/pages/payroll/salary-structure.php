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
$componentDefinitions = isset($componentDefinitions) && is_array($componentDefinitions) ? $componentDefinitions : [];
$componentDefinitionSchemaReady = !empty($componentDefinitionSchemaReady);
$stats = isset($stats) && is_array($stats) ? $stats : [];
$salaryMonth = isset($salaryMonth) && preg_match('/^\d{4}-(0[1-9]|1[0-2])-01$/', (string) $salaryMonth)
    ? (string) $salaryMonth : date('Y-m-01');
$salaryMonthLabel = date('F Y', strtotime($salaryMonth));
$missingSalaryEmployees = is_array($missingSalaryEmployees ?? null) ? $missingSalaryEmployees : [];
$salaryReadinessEmployees = is_array($salaryReadinessEmployees ?? null) ? $salaryReadinessEmployees : [];
$salaryHistoryForEmployee = [];
foreach ($salaryStructures as $historyRow) {
    $salaryHistoryForEmployee[(int) ($historyRow['user_id'] ?? 0)][] = $historyRow;
}
$componentsEligibleForBulk = [];
$componentCountByGroup = [];
foreach ($componentDefinitions as $definition) {
    $group = (string) ($definition['component_group'] ?? 'variable_earning');
    $componentCountByGroup[$group] = ($componentCountByGroup[$group] ?? 0) + 1;
    if (($definition['status'] ?? '') === 'active'
        && ($definition['source_module'] ?? '') === 'payroll'
        && ($definition['eligibility_mode'] ?? '') === 'all'
        && ($definition['frequency'] ?? '') === 'monthly'
        && in_array($group, ['variable_earning', 'employee_deduction'], true)
        && in_array(($definition['calculation_type'] ?? ''), ['fixed', 'percentage'], true)) {
        $componentsEligibleForBulk[] = $definition;
    }
}

$preparedStructures = [];
$salaryBranchOptions = [];
$salaryDepartmentOptions = [];
$salaryActiveNames = [];
$salaryRevisionThisMonth = 0;
$salaryScheduledRevisions = 0;
$salaryDraftCount = 0;
$salaryActiveCount = 0;
$salaryMonthEnd = date('Y-m-t', strtotime($salaryMonth));
foreach ($salaryStructures as $structure) {
    $structure['statutory_config'] = hrms_salary_json($structure['statutory_config_json'] ?? '');
    $structure['component_config'] = hrms_salary_json($structure['component_config_json'] ?? '');
    $preparedStructures[] = $structure;
    $branchName = trim((string) ($structure['branch_name'] ?? ''));
    $departmentName = trim((string) ($structure['department_name'] ?? ''));
    if ($branchName !== '') {
        $salaryBranchOptions[$branchName] = $branchName;
    }
    if ($departmentName !== '') {
        $salaryDepartmentOptions[$departmentName] = $departmentName;
    }
    $structureStatus = (string) ($structure['status'] ?? '');
    if ($structureStatus === 'draft') {
        $salaryDraftCount++;
    }
    if ($structureStatus === 'active') {
        $salaryActiveCount++;
    }
    if (!empty($structure['is_effective_for_payroll_month'])) {
        $structureName = trim((string) ($structure['structure_name'] ?? ''));
        if ($structureName !== '') {
            $salaryActiveNames[$structureName] = true;
        }
    }
    $effectiveFrom = (string) ($structure['effective_from'] ?? '');
    if ($effectiveFrom >= $salaryMonth && $effectiveFrom <= $salaryMonthEnd) {
        $salaryRevisionThisMonth++;
    } elseif ($effectiveFrom > $salaryMonthEnd && $structureStatus === 'active') {
        $salaryScheduledRevisions++;
    }
}
ksort($salaryBranchOptions);
ksort($salaryDepartmentOptions);
$salaryListRows = [];
foreach ($preparedStructures as $structure) {
    $listUserId = (int) ($structure['user_id'] ?? 0);
    if ($listUserId <= 0) {
        continue;
    }
    $listFrom = (string) ($structure['effective_from'] ?? '');
    $listTo = (string) ($structure['effective_to'] ?? '');
    $resolutionDate = $salaryMonth;
    $joiningDate = (string) ($structure['joining_date'] ?? '');
    if ($joiningDate !== '' && $joiningDate > $resolutionDate) {
        $resolutionDate = $joiningDate;
    }
    $structure['_covers_month'] = (($structure['status'] ?? '') === 'active' && $listFrom !== '' && $listFrom <= $resolutionDate && ($listTo === '' || $listTo >= $resolutionDate)) ? 1 : 0;
    if (!isset($salaryListRows[$listUserId])) {
        $salaryListRows[$listUserId] = $structure;
        continue;
    }
    $currentListRow = $salaryListRows[$listUserId];
    $incomingCovers = !empty($structure['_covers_month']);
    $currentCovers = !empty($currentListRow['_covers_month']);
    $incomingFrom = (string) ($structure['effective_from'] ?? '');
    $currentFrom = (string) ($currentListRow['effective_from'] ?? '');
    $incomingWins = ($incomingCovers && !$currentCovers)
        || ($incomingCovers === $currentCovers && ($incomingFrom > $currentFrom || ($incomingFrom === $currentFrom && (int) ($structure['id'] ?? 0) > (int) ($currentListRow['id'] ?? 0))));
    if ($incomingWins) {
        $salaryListRows[$listUserId] = $structure;
    }
}
uasort($salaryListRows, function ($left, $right) {
    return strcasecmp((string) ($left['display_name'] ?? ''), (string) ($right['display_name'] ?? ''));
});
$salaryCoveringCount = 0;
foreach ($salaryListRows as $listRow) {
    if (!empty($listRow['_covers_month'])) {
        $salaryCoveringCount++;
    }
}

$saveEndpoint = hrms_salary_site_url('hrms/admin/payroll/salary-structure/save');
$componentSaveEndpoint = hrms_salary_site_url('hrms/admin/payroll/components/save');
$companyApplyEndpoint = hrms_salary_site_url('hrms/admin/payroll/components/apply-month');
$payrollConfigOnly = false;
try {
    $payrollConfigOnly = (string) service('request')->getGet('payroll_config') === '1';
} catch (Throwable $payrollConfigError) {
    $payrollConfigOnly = false;
}
?>



<section class="erp-page salary-structure-page" data-salary-page data-payroll-config="<?= $payrollConfigOnly ? '1' : '0'; ?>" data-save-url="<?= esc($saveEndpoint); ?>" data-component-save-url="<?= esc($componentSaveEndpoint); ?>" data-structures='<?= esc(json_encode($preparedStructures)); ?>' data-bank-accounts='<?= esc(json_encode($employeeBankAccounts)); ?>' data-component-definitions='<?= esc(json_encode($componentDefinitions)); ?>' data-payroll-month="<?= esc(substr($salaryMonth, 0, 7)); ?>" data-apply-company-url="<?= esc($companyApplyEndpoint); ?>" data-csrf-name="<?= function_exists('csrf_token') ? esc(csrf_token()) : ''; ?>">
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

    
        /* Salary Structure V2 — compact enterprise workflow */
        .salary-structure-page{width:100%;max-width:1440px;min-width:0;margin:0 auto;gap:1rem;overflow-x:hidden;font-family:"Outfit",var(--ems-font,system-ui)}
        .salary-shell{gap:1rem}
        .salary-hero{padding:1.125rem 1.25rem!important;border:1px solid var(--ems-border-card)!important;border-radius:8px!important;background:var(--ems-surface)!important}
        .salary-heading{gap:.875rem}.salary-page-icon{width:2.5rem!important;height:2.5rem!important;flex:0 0 2.5rem!important;border:1px solid var(--ems-border-card)!important;border-radius:8px!important;background:var(--ems-surface-soft)!important;color:var(--ems-blue)!important}.salary-page-icon svg{width:1rem!important;height:1rem!important}
        .salary-title{font-size:clamp(1.25rem,2vw,1.5rem)!important;line-height:1.15!important}.salary-subtitle{font-size:.8125rem!important}
        .salary-actions{display:flex;align-items:center;gap:.5rem;flex-wrap:wrap}.salary-btn{min-height:2.5rem!important;padding:0 .875rem!important;border:1px solid var(--ems-border-control)!important;border-radius:6px!important;background:var(--ems-control-bg)!important;color:var(--ems-text-deep)!important;font-size:.8125rem!important;font-weight:600!important;box-shadow:none!important;transform:none!important}.salary-btn:hover{background:var(--ems-control-hover-bg)!important}.salary-btn.primary{border-color:var(--ems-primary)!important;background:var(--ems-primary)!important;color:var(--ems-on-primary)!important}
        .salary-stats{grid-template-columns:repeat(5,minmax(0,1fr));gap:.65rem!important}.salary-stat-card{min-height:5.45rem!important;position:relative;padding:.8rem .85rem!important;border:1px solid var(--ems-border-card)!important;border-radius:8px!important;background:var(--ems-surface)!important;box-shadow:var(--ems-shadow-card)!important}.salary-stat-card>div{min-width:0;display:grid;gap:.1rem;padding-right:2.35rem}.salary-stat-card .erp-kpi-label{font-size:.65rem!important;font-weight:600!important}.salary-stat-card .erp-kpi-value{font-size:1.28rem!important;font-weight:600!important;line-height:1.1}.salary-stat-card .erp-kpi-note{font-size:.67rem!important;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.salary-stat-icon{position:absolute;top:.8rem;right:.8rem;width:2rem;height:2rem;display:grid;place-items:center;border-radius:8px}.salary-stat-icon svg{width:.92rem!important;height:.92rem!important}.salary-stat-icon.blue{background:var(--ems-blue-soft);color:var(--ems-blue)}.salary-stat-icon.green{background:var(--ems-green-soft);color:var(--ems-green)}.salary-stat-icon.orange{background:var(--ems-orange-soft);color:var(--ems-orange)}
        .salary-tabs{min-height:3.15rem!important;padding:.38rem!important;gap:.3rem!important;border:1px solid var(--ems-border-card)!important;border-radius:8px!important;background:var(--ems-surface)!important;box-shadow:none!important}.salary-tab{min-height:2.35rem!important;padding:0 .8rem!important;border-radius:6px!important;color:var(--ems-muted)!important;font-size:.75rem!important;font-weight:500!important}.salary-tab.active{border-color:var(--ems-primary)!important;background:var(--ems-primary)!important;color:var(--ems-on-primary)!important;box-shadow:none!important}
        .salary-card{padding:0!important;border:1px solid var(--ems-border-card)!important;border-radius:8px!important;background:var(--ems-surface)!important;box-shadow:none!important}.salary-card-head{min-height:3.2rem;margin:0!important;padding:.65rem .8rem;border-bottom:1px solid var(--ems-border-light);align-items:center}.salary-card-title{font-size:.8125rem!important;font-weight:600!important}.salary-card-note{margin:.08rem 0 0!important;font-size:.67rem!important;font-weight:500!important;line-height:1.35}
        .salary-filters{grid-template-columns:minmax(14rem,1.4fr) repeat(3,minmax(8.5rem,.7fr)) auto auto!important;gap:.6rem!important;margin:0!important;padding:.75rem;border-bottom:1px solid var(--ems-border-light)}.salary-input,.salary-select,.salary-textarea{min-height:2.5rem!important;border:1px solid var(--ems-border-control)!important;border-radius:6px!important;background:var(--ems-control-bg)!important;color:var(--ems-text)!important;padding:0 .7rem!important;font-size:.8125rem!important;font-weight:500!important}.salary-field label{font-size:.6875rem!important;font-weight:500!important;color:var(--ems-muted)!important}
        .salary-list-scroll{max-height:none;overflow:auto!important;scrollbar-width:thin}.salary-employee-table{width:100%!important;min-width:980px!important;table-layout:auto!important;border-collapse:separate!important;border-spacing:0!important}.salary-employee-table th{position:sticky;top:0;z-index:2;padding:.62rem .75rem!important;border-bottom:1px solid var(--ems-border-light);background:var(--ems-surface-soft);color:var(--ems-muted);font-size:.62rem!important;font-weight:600!important;letter-spacing:.04em;text-transform:uppercase;white-space:nowrap}.salary-employee-table td{padding:.72rem .75rem!important;border:0!important;border-bottom:1px solid var(--ems-border-light)!important;border-radius:0!important;background:var(--ems-surface)!important;font-size:.75rem!important;vertical-align:middle;white-space:nowrap}.salary-employee-table tbody tr:last-child td{border-bottom:0!important}.salary-employee-table tbody tr:hover td{background:var(--ems-control-hover-bg)!important}.salary-employee-table th:nth-child(n),.salary-employee-table td:nth-child(n){width:auto!important}.salary-col-text{max-width:10.5rem;overflow:hidden;text-overflow:ellipsis}.salary-money{text-align:right;font-variant-numeric:tabular-nums;font-weight:600;color:var(--ems-text-deep)}.salary-chip-row{display:flex;gap:.28rem;align-items:center}
        .employee-cell{gap:.55rem!important}.avatar{width:2rem!important;height:2rem!important;flex:0 0 2rem!important;border:1px solid var(--ems-border-light)!important;border-radius:8px!important;background:var(--ems-surface-soft)!important;color:var(--ems-text-deep)!important;font-size:.62rem!important}.employee-name{font-size:.73rem!important;font-weight:600!important;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.employee-meta{font-size:.61rem!important;font-weight:500!important;color:var(--ems-muted)!important;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.salary-setup-line{display:grid;gap:.18rem;min-width:0}.pill{min-height:1.45rem!important;padding:0 .4rem!important;border-radius:5px!important;font-size:.61rem!important;font-weight:600!important}.salary-manage-btn{width:auto!important;min-height:2rem!important;padding:0 .7rem!important;justify-content:center}.icon-btn{min-height:2.15rem!important;border-radius:6px!important;font-size:.67rem!important;font-weight:600!important}
        .salary-form-grid{width:100%!important;max-width:none!important;grid-template-columns:minmax(0,1.55fr) minmax(18rem,.65fr)!important;gap:.75rem!important;align-items:start}.salary-assignment-card{padding:.75rem!important;gap:.75rem!important;overflow:visible!important}.salary-form-section{padding:.75rem!important;gap:.7rem!important;border:1px solid var(--ems-border-light)!important;border-radius:8px!important;background:var(--ems-surface)!important;box-shadow:none!important}.salary-form-section h4{min-height:1.8rem;padding-bottom:.45rem;border-bottom:1px solid var(--ems-border-light);font-size:.76rem!important;font-weight:600!important}.salary-form-row,.salary-form-row.two,.salary-form-row.three,.salary-form-row.four{gap:.6rem!important}
        .salary-components-section{max-height:none!important;overflow:visible!important;padding-right:.75rem!important}.salary-components-section h4{position:static!important;padding:0 0 .45rem!important;background:transparent!important}.salary-toggle-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:.55rem!important}.salary-toggle-card{min-height:0!important;padding:.65rem!important;gap:.55rem!important;border:1px solid var(--ems-border-light)!important;border-radius:8px!important;background:var(--ems-surface-soft)!important;box-shadow:none!important}.salary-toggle-card.is-on{border-color:var(--ems-border-focus)!important}.salary-toggle-title{font-size:.71rem!important;font-weight:600!important}.salary-toggle-desc{font-size:.61rem!important;font-weight:500!important}.salary-toggle-body{padding:.6rem!important;border:1px solid var(--ems-border-light)!important;border-radius:6px!important;background:var(--ems-surface)!important}
        .salary-switch{width:2.35rem!important;height:1.35rem!important}.salary-slider{border-radius:6px!important;background:var(--ems-border-control)!important}.salary-slider:before{width:.95rem!important;height:.95rem!important;left:.14rem!important;top:.14rem!important;border-radius:5px!important;box-shadow:none!important}.salary-switch input:checked+.salary-slider{background:var(--ems-primary)!important;border-color:var(--ems-primary)!important}.salary-switch input:checked+.salary-slider:before{transform:translateX(.96rem)!important}
        .salary-toggle-card[data-toggle-card="minimum_wage_check_enabled"]{display:none!important}
        .salary-kpi-set[hidden]{display:none!important}
        .salary-elig-groups{display:grid;gap:.55rem}
        .salary-elig-group{border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface);overflow:hidden}
        .salary-elig-head{width:100%;min-height:3rem;padding:.6rem .7rem;border:0;background:var(--ems-surface-soft);display:flex;align-items:center;justify-content:space-between;gap:.6rem;text-align:left;cursor:pointer;color:var(--ems-text-deep)}
        .salary-elig-head strong{display:block;font-size:.74rem;font-weight:600}
        .salary-elig-head small{display:block;margin-top:.08rem;color:var(--ems-muted);font-size:.62rem;font-weight:500}
        .salary-elig-count{color:var(--ems-muted);font-size:.64rem;font-weight:600;white-space:nowrap}
        .salary-elig-body{padding:.65rem;display:grid;gap:.55rem}
        .salary-elig-body[hidden]{display:none!important}
        .salary-elig-note{margin:0;color:var(--ems-muted);font-size:.64rem;line-height:1.4}
        .salary-fixed-list{display:grid;gap:.35rem}
        .salary-fixed-list span{min-height:2.1rem;padding:.35rem .55rem;border:1px solid var(--ems-border-light);border-radius:6px;display:flex;align-items:center;justify-content:space-between;gap:.5rem;font-size:.68rem}
        .salary-fixed-list b{color:var(--ems-muted);font-size:.6rem;font-weight:600}
        .salary-copy-row{display:flex;align-items:center;justify-content:space-between;gap:.6rem;flex-wrap:wrap}
        .salary-copy-row .salary-select{min-width:16rem;max-width:24rem}
        .salary-history-month{border-top:1px solid var(--ems-border-light)}
        .salary-history-month h3{margin:0;padding:.7rem .8rem;background:var(--ems-surface-soft);color:var(--ems-text-deep);font-size:.74rem;font-weight:600}
        .salary-history-row{padding:.7rem .8rem;border-top:1px solid var(--ems-border-light);display:grid;grid-template-columns:5.5rem minmax(0,1.4fr) minmax(8rem,.8fr) minmax(8rem,.7fr) auto;gap:.7rem;align-items:center}
        @media (max-width: 800px){.salary-history-row{grid-template-columns:1fr 1fr;}.salary-history-row>div:nth-child(2){grid-column:1/-1}}
        .salary-history-date{color:var(--ems-muted);font-size:.64rem;font-weight:600}
        .salary-history-date strong{display:block;color:var(--ems-text-deep);font-size:.78rem}
        .salary-delta{color:var(--ems-green);font-size:.62rem;font-weight:600}
        .salary-delta.is-down{color:var(--ems-red)}
        .salary-employee-table td{overflow-wrap:normal!important;word-break:normal!important}
        .salary-employee-table th.salary-money{text-align:right!important}
        .salary-table-wrap.salary-list-scroll{overflow-x:auto!important}
        @media (max-width: 900px){.salary-employee-table td{white-space:normal!important}}
        .salary-preview{width:100%;min-width:0;position:sticky!important;top:.75rem!important;gap:.6rem!important}.salary-preview-card{padding:.75rem!important;gap:.55rem!important;border:1px solid var(--ems-border-card)!important;border-radius:8px!important;background:var(--ems-surface)!important;box-shadow:none!important}.salary-preview-head{display:flex;align-items:flex-start;justify-content:space-between;gap:.5rem}.salary-preview-head h3{margin:.06rem 0 0;color:var(--ems-text-deep);font-size:.78rem;font-weight:600}.salary-preview-kicker{display:block;color:var(--ems-muted);font-size:.6rem;font-weight:600;text-transform:uppercase;letter-spacing:.03em}.preview-total{padding:.7rem!important;border:1px solid var(--ems-border-light)!important;border-radius:8px!important;background:var(--ems-surface-soft)!important;color:var(--ems-text-deep)!important;box-shadow:none!important}.preview-total span{font-size:.62rem!important;color:var(--ems-muted)!important;opacity:1!important}.preview-total strong{font-size:1.35rem!important;font-weight:600!important;letter-spacing:-.02em!important}.preview-line{min-height:2rem;padding:.35rem 0!important;border-bottom:1px solid var(--ems-border-light)!important;font-size:.66rem!important}.salary-preview-divider{height:1px;background:var(--ems-border-light)}.salary-balance-btn{width:100%;justify-content:center}[data-difference-line].is-balanced strong{color:var(--ems-green)!important}[data-difference-line].is-warning strong{color:var(--ems-orange)!important}
        .salary-component-groups{padding:.75rem;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.65rem}.salary-component-group{min-width:0;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface);overflow:hidden}.salary-component-group>header{min-height:3rem;padding:.6rem .65rem;border-bottom:1px solid var(--ems-border-light);display:flex;align-items:center;gap:.5rem}.salary-component-group>header>div{min-width:0}.salary-component-group>header strong{display:block;color:var(--ems-text-deep);font-size:.72rem;font-weight:600}.salary-component-group>header small{display:block;margin-top:.05rem;color:var(--ems-muted);font-size:.6rem}.salary-group-icon{width:1.85rem;height:1.85rem;flex:0 0 1.85rem;display:grid;place-items:center;border-radius:8px}.salary-group-icon svg{width:.82rem!important;height:.82rem!important}.salary-group-icon.red{background:var(--ems-red-soft);color:var(--ems-red)}.salary-group-icon.blue{background:var(--ems-blue-soft);color:var(--ems-blue)}.salary-group-icon.green{background:var(--ems-green-soft);color:var(--ems-green)}.salary-group-icon.orange{background:var(--ems-orange-soft);color:var(--ems-orange)}.salary-component-list{display:grid}.salary-component-list span{min-height:2.25rem;padding:.45rem .65rem;border-bottom:1px solid var(--ems-border-light);display:flex;align-items:center;justify-content:space-between;gap:.5rem;color:var(--ems-text);font-size:.65rem}.salary-component-list span:last-child{border-bottom:0}.salary-component-list b{color:var(--ems-muted);font-size:.59rem;font-weight:600;text-align:right}.salary-component-limited{background:var(--ems-surface-soft)}
        .salary-drawer-layer{position:fixed;inset:0;z-index:2400;display:grid;grid-template-columns:minmax(0,1fr) minmax(22rem,28rem)}.salary-drawer-layer[hidden]{display:none!important}.salary-drawer-backdrop{border:0;background:var(--ems-backdrop);cursor:default}.salary-drawer{min-width:0;height:100%;display:grid;grid-template-rows:auto minmax(0,1fr) auto;border-left:1px solid var(--ems-border-card);background:var(--ems-surface);box-shadow:var(--ems-shadow-card)}.salary-drawer-head{min-height:4.4rem;padding:.75rem .85rem;border-bottom:1px solid var(--ems-border-light);display:flex;align-items:flex-start;justify-content:space-between;gap:.7rem}.salary-drawer-kicker{display:block;color:var(--ems-blue);font-size:.6rem;font-weight:600;text-transform:uppercase;letter-spacing:.03em}.salary-drawer-head h3{margin:.08rem 0 0;color:var(--ems-text-deep);font-size:.92rem;font-weight:600}.salary-drawer-head p{margin:.08rem 0 0;color:var(--ems-muted);font-size:.64rem}.salary-drawer-body{min-height:0;padding:.75rem;overflow-y:auto;overflow-x:hidden;display:grid;align-content:start;gap:.65rem}.salary-drawer-section{border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface);overflow:hidden}.salary-drawer-section h4{margin:0;padding:.55rem .65rem;border-bottom:1px solid var(--ems-border-light);color:var(--ems-text-deep);font-size:.72rem;font-weight:600}.salary-drawer-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}.salary-drawer-field{min-width:0;padding:.55rem .65rem;border-right:1px solid var(--ems-border-light);border-bottom:1px solid var(--ems-border-light)}.salary-drawer-field:nth-child(2n){border-right:0}.salary-drawer-field-wide{grid-column:1/-1!important;border-right:0!important}.salary-drawer-field span{display:block;color:var(--ems-muted);font-size:.59rem}.salary-drawer-field strong{display:block;margin-top:.08rem;color:var(--ems-text-deep);font-size:.68rem;font-weight:600;overflow-wrap:anywhere}.salary-drawer-chip-row{padding:.6rem .65rem;display:flex;flex-wrap:wrap;gap:.35rem}.salary-drawer-foot{min-height:4rem;padding:.65rem .8rem;border-top:1px solid var(--ems-border-light);display:flex;align-items:center;justify-content:space-between;gap:.65rem}.salary-drawer-foot>span{max-width:14rem;color:var(--ems-muted);font-size:.6rem;line-height:1.35}.salary-drawer-foot>div{display:flex;align-items:center;gap:.4rem}
        @media(max-width:1180px){.salary-stats{grid-template-columns:repeat(3,minmax(0,1fr))}.salary-form-grid{grid-template-columns:minmax(0,1.4fr) minmax(16rem,.6fr)!important}.salary-toggle-grid{grid-template-columns:1fr!important}.salary-component-groups{grid-template-columns:1fr}}
        @media(max-width:900px){.salary-form-grid{grid-template-columns:1fr!important}.salary-preview{position:static!important}.salary-list-scroll{max-height:none;overflow:visible!important}.salary-employee-table,.salary-employee-table tbody{display:block;width:100%}.salary-employee-table thead{display:none}.salary-employee-table tr{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr));gap:.35rem .7rem;padding:.65rem;border-bottom:1px solid var(--ems-border-light)}.salary-employee-table td{width:auto!important;padding:.2rem 0!important;border:0!important;background:transparent!important}.salary-employee-table td:first-child{grid-column:1/-1}.salary-employee-table td::before{content:attr(data-label);display:block;margin-bottom:.08rem;color:var(--ems-muted);font-size:.56rem;font-weight:600;text-transform:uppercase}}
        @media(max-width:760px){.salary-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.salary-filters{grid-template-columns:1fr!important}.salary-form-row,.salary-form-row.two,.salary-form-row.three,.salary-form-row.four{grid-template-columns:1fr!important}.salary-drawer-layer{grid-template-columns:1fr}.salary-drawer-backdrop{display:none}.salary-drawer{width:100%}}
        @media(max-width:560px){.salary-stats{grid-template-columns:1fr}.salary-tabs{overflow-x:auto;flex-wrap:nowrap!important}.salary-tab{flex:0 0 auto}.salary-employee-table tr{grid-template-columns:1fr}.salary-employee-table td:first-child{grid-column:auto}.salary-drawer-grid{grid-template-columns:1fr}.salary-drawer-field{border-right:0}.salary-drawer-foot{align-items:flex-start;flex-direction:column}.salary-drawer-foot>div,.salary-drawer-foot .salary-btn{width:100%}}

    
        /* Salary Structure V3 — repaired panels + compact payroll setup */
        .salary-panel{
            min-width:0
        }
        .salary-panel.active{
            display:block!important
        }
        .salary-panel[data-panel="assign"].active .salary-form-grid{
            display:grid!important
        }
        .salary-panel[data-panel="statutory"].active,
        .salary-panel[data-panel="history"].active{
            display:block!important
        }

        .salary-setup-line{
            display:flex!important;
            flex-direction:column;
            align-items:flex-start;
            justify-content:center;
            gap:.28rem!important;
            min-width:0
        }
        .salary-bank-state{
            max-width:100%;
            display:inline-flex;
            align-items:center;
            gap:.28rem;
            color:var(--ems-muted);
            font-size:.64rem;
            font-weight:600;
            line-height:1.2;
            white-space:nowrap
        }
        .salary-bank-state svg{
            width:.78rem!important;
            height:.78rem!important;
            flex:0 0 .78rem
        }
        .salary-bank-state.is-verified{color:var(--ems-green)}
        .salary-bank-state.is-missing{color:var(--ems-red)}
        .salary-bank-state.is-pending{color:var(--ems-orange)}

        .salary-mini-chips{
            width:100%;
            min-width:0;
            display:flex;
            align-items:center;
            gap:.22rem;
            flex-wrap:wrap
        }
        .salary-mini-chip{
            min-height:1.25rem;
            padding:0 .32rem;
            display:inline-flex;
            align-items:center;
            border:1px solid var(--ems-border-light);
            border-radius:5px;
            background:var(--ems-surface-soft);
            color:var(--ems-muted);
            font-size:.56rem;
            font-weight:600;
            line-height:1
        }
        .salary-setup-empty{
            color:var(--ems-muted);
            font-size:.59rem;
            line-height:1.25
        }

        /* Keep status chips compact instead of inheriting stretch from grid contexts. */
        .salary-employee-table .pill{
            width:max-content!important;
            max-width:100%;
            justify-self:start
        }

        /* Assign / Revise must use the full available page width. */
        .salary-panel[data-panel="assign"]{
            width:100%;
            min-width:0
        }
        .salary-panel[data-panel="assign"] .salary-form-grid{
            width:100%!important;
            min-width:0!important;
            max-width:none!important;
            grid-template-columns:minmax(0,1.55fr) minmax(18rem,.65fr)!important;
            align-items:start
        }
        .salary-panel[data-panel="assign"] .salary-assignment-card,
        .salary-panel[data-panel="assign"] .salary-preview{
            min-width:0
        }

        /* Drawer should always be visible above the fixed HRMS shell when opened. */
        .salary-drawer-layer{
            z-index:2700!important
        }

        @media(max-width:980px){
            .salary-panel[data-panel="assign"] .salary-form-grid{
                grid-template-columns:1fr!important
            }
            .salary-panel[data-panel="assign"] .salary-preview{
                position:static!important
            }
        }

    
        /* Salary Structure V4 — balanced assign workspace and drawer fit */
        .salary-panel[data-panel="assign"] .salary-form-grid{
            grid-template-columns:minmax(0,1.55fr) minmax(19rem,.65fr)!important;
            grid-auto-flow:row;
            align-items:start
        }
        .salary-components-wide{
            grid-column:1/-1;
            min-width:0;
            padding:0!important;
            overflow:visible!important
        }
        .salary-components-full{
            width:100%;
            min-width:0;
            margin:0;
            border:0!important;
            border-radius:0!important;
            background:transparent!important
        }
        .salary-components-full>h4{
            padding:.7rem .8rem!important;
            margin:0!important;
            border-bottom:1px solid var(--ems-border-light)!important
        }
        .salary-components-full .salary-toggle-grid{
            padding:.75rem;
            grid-template-columns:repeat(3,minmax(0,1fr))!important
        }

        .salary-checks-card{gap:0!important}
        .salary-check-list{display:grid}
        .salary-check-list>div{
            min-height:2.25rem;
            padding:.42rem 0;
            border-bottom:1px solid var(--ems-border-light);
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:.6rem
        }
        .salary-check-list>div:last-child{border-bottom:0}
        .salary-check-list span{
            color:var(--ems-muted);
            font-size:.62rem
        }
        .salary-check-list strong{
            min-width:0;
            max-width:65%;
            color:var(--ems-text-deep);
            font-size:.64rem;
            font-weight:600;
            text-align:right;
            white-space:nowrap;
            overflow:hidden;
            text-overflow:ellipsis
        }
        .salary-check-list strong.is-good{color:var(--ems-green)}
        .salary-check-list strong.is-warning{color:var(--ems-orange)}
        .salary-check-list strong.is-danger{color:var(--ems-red)}

        .salary-drawer-layer{
            position:fixed!important;
            inset:0!important;
            width:100vw;
            height:100vh;
            height:100dvh;
            max-height:100dvh;
            overflow:hidden!important
        }
        .salary-drawer{
            height:100%!important;
            max-height:100dvh;
            min-height:0;
            overflow:hidden!important
        }
        .salary-drawer-body{
            min-height:0!important;
            overflow-y:auto!important;
            overscroll-behavior:contain;
            padding-bottom:1rem!important
        }
        .salary-drawer-foot{
            flex:0 0 auto;
            min-height:4.6rem!important;
            padding:.7rem .85rem max(.95rem, env(safe-area-inset-bottom))!important;
            background:var(--ems-surface);
            position:relative;
            z-index:2
        }
        .salary-drawer-foot .salary-btn{
            min-height:2.35rem!important
        }

        @media(max-width:1180px){
            .salary-components-full .salary-toggle-grid{
                grid-template-columns:repeat(2,minmax(0,1fr))!important
            }
        }
        @media(max-width:980px){
            .salary-panel[data-panel="assign"] .salary-form-grid{
                grid-template-columns:1fr!important
            }
            .salary-components-wide{grid-column:1}
        }
        @media(max-width:650px){
            .salary-components-full .salary-toggle-grid{
                grid-template-columns:1fr!important
            }
        }


        /* Payroll component master */
        .payroll-component-master{padding:0!important;overflow:hidden;border-radius:8px!important}
        .payroll-component-head{min-height:4.6rem;padding:.85rem 1rem;border-bottom:1px solid var(--salary-border-light);display:flex;align-items:center;justify-content:space-between;gap:1rem}
        .payroll-component-schema-note{margin:.8rem 1rem 0;padding:.7rem .8rem;border:1px solid var(--salary-border-control);border-radius:8px;background:var(--salary-soft);display:flex;align-items:flex-start;gap:.6rem;color:var(--salary-muted)}
        .payroll-component-schema-note>i{margin-top:.08rem;color:var(--salary-orange)}
        .payroll-component-schema-note div{display:grid;gap:.12rem}.payroll-component-schema-note strong{color:var(--salary-deep);font-size:.72rem;font-weight:600}.payroll-component-schema-note span{font-size:.63rem;line-height:1.45}.payroll-component-schema-note code{font-family:inherit;color:var(--salary-deep);font-weight:600}
        .payroll-component-toolbar{padding:.75rem 1rem;border-bottom:1px solid var(--salary-border-light);display:flex;align-items:center;justify-content:space-between;gap:.75rem;flex-wrap:wrap}
        .payroll-component-search{min-width:min(22rem,100%);height:2.45rem;padding:0 .7rem;border:1px solid var(--salary-border-control);border-radius:6px;background:var(--salary-control);display:flex;align-items:center;gap:.45rem}.payroll-component-search input{width:100%;min-width:0;border:0;outline:0;background:transparent;color:var(--salary-deep);font:inherit;font-size:.69rem}.payroll-component-search i{color:var(--salary-muted)}
        .payroll-component-filters{display:flex;align-items:center;gap:.35rem;flex-wrap:wrap}.payroll-component-filters button{min-height:2rem;padding:0 .65rem;border:1px solid var(--salary-border-control);border-radius:6px;background:var(--salary-surface);color:var(--salary-muted);font-size:.63rem;font-weight:600;cursor:pointer}.payroll-component-filters button.is-active{color:var(--salary-surface);background:var(--salary-primary);border-color:var(--salary-primary)}
        .payroll-component-groups{padding:.8rem 1rem 1rem;display:grid;gap:.75rem}.payroll-component-section{border:1px solid var(--salary-border-light);border-radius:8px;background:var(--salary-surface);overflow:hidden}.payroll-component-section>header{min-height:3.4rem;padding:.65rem .75rem;border-bottom:1px solid var(--salary-border-light);display:grid;grid-template-columns:auto minmax(0,1fr) auto;align-items:center;gap:.65rem;background:var(--salary-soft)}.payroll-component-section>header>div{min-width:0}.payroll-component-section>header strong{display:block;color:var(--salary-deep);font-size:.72rem;font-weight:600}.payroll-component-section>header small{display:block;margin-top:.08rem;color:var(--salary-muted);font-size:.61rem;line-height:1.35}.payroll-component-group-icon{width:1.9rem;height:1.9rem;display:grid;place-items:center;border:1px solid var(--salary-border-light);border-radius:8px;background:var(--salary-surface);color:var(--salary-primary)}.payroll-component-count{min-width:1.7rem;height:1.7rem;padding:0 .4rem;border-radius:5px;background:var(--salary-control);color:var(--salary-muted);display:inline-flex;align-items:center;justify-content:center;font-size:.61rem;font-weight:600}
        .payroll-component-list{display:grid}.payroll-component-row{min-height:3.9rem;padding:.55rem .7rem;border-bottom:1px solid var(--salary-border-light);display:grid;grid-template-columns:minmax(13rem,1.35fr) minmax(7rem,.8fr) minmax(7rem,.8fr) minmax(7rem,.8fr) auto auto;align-items:center;gap:.65rem}.payroll-component-row:last-child{border-bottom:0}.payroll-component-main{min-width:0}.payroll-component-main strong{display:block;color:var(--salary-deep);font-size:.69rem;font-weight:600}.payroll-component-main span{display:block;margin-top:.08rem;color:var(--salary-muted);font-size:.58rem}.payroll-component-meta{min-width:0}.payroll-component-meta span{display:block;color:var(--salary-muted-2);font-size:.55rem}.payroll-component-meta strong{display:block;margin-top:.06rem;color:var(--salary-text);font-size:.62rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.payroll-component-status{justify-self:start}.payroll-component-actions{justify-self:end}.payroll-component-system{display:inline-flex;align-items:center;gap:.28rem;color:var(--salary-muted);font-size:.58rem;font-weight:600}.payroll-component-system svg{width:.72rem!important;height:.72rem!important}.payroll-component-empty{min-height:12rem;margin:.8rem 1rem 1rem;border:1px dashed var(--salary-border-control);border-radius:8px;display:grid;place-items:center;align-content:center;gap:.25rem;color:var(--salary-muted);text-align:center}.payroll-component-empty strong{color:var(--salary-deep);font-size:.72rem}.payroll-component-empty span{font-size:.62rem}
        .component-drawer-form{display:grid;gap:.7rem}.component-drawer-form .salary-field label{font-size:.62rem}.component-drawer-form .salary-input,.component-drawer-form .salary-select,.component-drawer-form .salary-textarea{min-height:2.4rem;border-radius:6px;font-size:.68rem}.component-drawer-form .salary-textarea{min-height:5.25rem}.component-drawer-row{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.55rem}.component-drawer-note{padding:.65rem .7rem;border:1px solid var(--salary-border-light);border-radius:8px;background:var(--salary-soft);color:var(--salary-muted);font-size:.61rem;line-height:1.45}.component-drawer-note strong{color:var(--salary-deep);font-weight:600}.component-drawer-flags{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.5rem}.component-drawer-check{min-height:2.4rem;padding:.5rem .6rem;border:1px solid var(--salary-border-light);border-radius:6px;background:var(--salary-soft);display:flex;align-items:center;gap:.45rem;color:var(--salary-text);font-size:.63rem;font-weight:600}
        @media(max-width:1080px){.payroll-component-row{grid-template-columns:minmax(12rem,1.4fr) repeat(2,minmax(7rem,.8fr)) auto auto}.payroll-component-row .payroll-component-meta:nth-of-type(4){display:none}}
        @media(max-width:760px){.payroll-component-head{align-items:flex-start;flex-direction:column}.payroll-component-toolbar{align-items:stretch;flex-direction:column}.payroll-component-search{min-width:0}.payroll-component-row{grid-template-columns:minmax(0,1fr) auto}.payroll-component-meta{display:none}.payroll-component-status{justify-self:end}.payroll-component-actions{grid-column:2}.component-drawer-row,.component-drawer-flags{grid-template-columns:1fr}}

        /* Salary Structure V5: approved premium payroll layout, scoped to this page. */
        .salary-structure-page{font-family:'Outfit',var(--ems-font,system-ui);overflow-x:hidden}
        .salary-shell{gap:.8rem!important}
        .salary-hero{display:flex!important;align-items:center!important;justify-content:space-between!important;gap:1rem!important}
        .salary-page-icon{width:2.55rem!important;height:2.55rem!important;border-radius:8px!important;background:var(--ems-primary-soft)!important;color:var(--ems-primary)!important}
        .salary-page-icon svg{width:1.2rem!important;height:1.2rem!important}
        .salary-title{font-size:1.3rem!important;font-weight:600!important;letter-spacing:-.02em!important}
        .salary-subtitle{max-width:54rem!important;font-size:.75rem!important;line-height:1.45!important}
        .salary-actions{gap:.5rem!important;display:flex;align-items:center;flex-wrap:wrap}
        .salary-month-target{display:flex;flex-direction:column;gap:.2rem;min-width:9rem}
        .salary-month-target label{font-size:.61rem;color:var(--ems-muted);font-weight:600}
        .salary-month-target input{width:100%;height:2.35rem;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text);padding:0 .5rem;font:inherit;font-size:.72rem}
        .salary-stats{grid-template-columns:repeat(5,minmax(0,1fr));gap:.65rem!important}
        .salary-stat-card{min-height:5.75rem!important;box-shadow:none!important}
        .salary-stat-card:nth-child(2){background:var(--ems-green-soft)!important}
        .salary-stat-card:nth-child(3){background:var(--ems-orange-soft)!important}
        .salary-stat-card:nth-child(4){background:var(--ems-purple-soft)!important}
        .salary-stat-card:nth-child(5){background:var(--ems-blue-soft)!important}
        .salary-stats .erp-kpi-value{font-weight:600!important}
        .salary-tabs{gap:.4rem!important;flex-wrap:wrap}
        .salary-tab.active{background:var(--ems-surface-soft)!important;color:var(--ems-primary)!important;border-color:var(--ems-border-focus)!important}
        .salary-panel[data-panel="assign"] .salary-form-grid{grid-template-columns:minmax(0,1.7fr) minmax(17rem,.65fr)!important;gap:.75rem!important}
        .salary-preview{min-width:0;position:sticky!important;top:1rem!important}
        .salary-form-section h4{font-size:.82rem!important;min-height:2rem!important}
        .salary-preview-card,.salary-form-section,.salary-card{border-radius:8px!important;box-shadow:none!important}
        .salary-preview-card .preview-total{border-radius:8px;background:var(--ems-blue-soft)!important}
        .salary-preview-card .preview-total strong{color:var(--ems-blue)!important}
        .salary-live-note{padding:.55rem 0 0;color:var(--ems-muted);font-size:.67rem;line-height:1.5}
        .salary-bank-optional{display:flex;align-items:center;gap:.4rem;background:var(--ems-blue-soft);color:var(--ems-text);padding:.55rem .7rem;border-radius:6px;font-size:.7rem;line-height:1.45}
        .salary-bank-optional svg{color:var(--ems-blue)}
        .salary-missing-panel{padding:0!important;border-color:var(--ems-border-card)!important}
        .salary-missing-head{padding:.85rem 1rem;display:flex;align-items:center;justify-content:space-between;gap:.7rem;flex-wrap:wrap;border-bottom:1px solid var(--ems-border-light)}
        .salary-missing-head h3{margin:0;color:var(--ems-text-deep);font-weight:600;font-size:.86rem}
        .salary-missing-head p{margin:.25rem 0 0;color:var(--ems-muted);font-size:.69rem}
        .salary-missing-head .pill{border-radius:5px}
        .salary-missing-list{max-height:17rem;overflow-y:auto;overscroll-behavior:contain}
        .salary-missing-row{min-height:3.2rem;padding:.6rem 1rem;display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,1fr) auto;align-items:center;gap:.65rem;border-bottom:1px solid var(--ems-border-light)}
        .salary-missing-row:last-child{border-bottom:0}
        .salary-missing-row strong{font-size:.74rem;color:var(--ems-text-deep);font-weight:600;display:block}
        .salary-missing-row small{font-size:.64rem;color:var(--ems-muted);display:block}
        .salary-missing-row .reason{font-size:.67rem;color:var(--ems-orange)}
        .salary-empty-good{padding:1rem;color:var(--ems-green);font-size:.72rem}
        .salary-structure-page[data-active-tab="statutory"] .salary-stats{display:none}
        .salary-component-kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:.55rem;padding:.85rem 1rem;border-bottom:1px solid var(--ems-border-light)}
        .salary-component-kpis article{border:1px solid var(--ems-border-light);border-radius:8px;padding:.7rem;display:grid;gap:.25rem;min-width:0;background:var(--ems-surface-soft)}
        .salary-component-kpis article strong{font-size:1.2rem;font-weight:600;color:var(--ems-text-deep)}
        .salary-component-kpis article span{font-size:.65rem;color:var(--ems-muted)}
        .salary-bulk-area{padding:.85rem 1rem;display:flex;align-items:end;gap:.6rem;flex-wrap:wrap;border-bottom:1px solid var(--ems-border-light);background:var(--ems-blue-soft)}
        .salary-bulk-area .salary-field{min-width:12rem;flex:1 1 12rem}
        .salary-bulk-area .salary-field:nth-child(2){flex:2 1 16rem}
        .salary-bulk-help{width:100%;font-size:.66rem;line-height:1.4;color:var(--ems-muted)}
        .salary-bulk-result{font-size:.68rem;min-height:1.2rem;color:var(--ems-text-deep)}
        .payroll-component-groups{grid-template-columns:minmax(0,1fr)!important}
        .payroll-component-row{grid-template-columns:minmax(12rem,1.35fr) minmax(7rem,.8fr) minmax(7rem,.8fr) minmax(7rem,.8fr) auto auto!important}
        .payroll-component-section>header{background:var(--ems-surface)!important}
        .payroll-component-section[data-component-section="fixed_earning"]>header .payroll-component-group-icon{background:var(--ems-green-soft);color:var(--ems-green)}
        .payroll-component-section[data-component-section="variable_earning"]>header .payroll-component-group-icon{background:var(--ems-purple-soft);color:var(--ems-purple)}
        .payroll-component-section[data-component-section="employee_deduction"]>header .payroll-component-group-icon{background:var(--ems-orange-soft);color:var(--ems-orange)}
        .payroll-component-section[data-component-section="employer_cost"]>header .payroll-component-group-icon{background:var(--ems-blue-soft);color:var(--ems-blue)}
        .salary-revision-tip{padding:.75rem 1rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-blue-soft);font-size:.7rem;color:var(--ems-text);line-height:1.45}
        .salary-table-wrap{max-width:100%;overflow:auto}
        .salary-form-grid,.salary-panel,.salary-card,.salary-form-section{min-width:0}
        @media(max-width:1180px){.salary-component-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}.salary-panel[data-panel="assign"] .salary-form-grid{grid-template-columns:minmax(0,1fr)!important}.salary-preview{position:static!important}}
        @media(max-width:860px){.salary-hero{flex-direction:column;align-items:stretch!important}.salary-stats{grid-template-columns:repeat(2,minmax(0,1fr))!important}.salary-missing-row{grid-template-columns:minmax(0,1fr) auto}.salary-missing-row .reason{grid-column:1}.salary-component-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.payroll-component-row{grid-template-columns:minmax(0,1fr) auto!important}.payroll-component-meta{display:none}.salary-component-kpis article{min-height:4.3rem}}
        @media(max-width:600px){.salary-stats,.salary-component-kpis{grid-template-columns:1fr 1fr!important}.salary-month-target{width:100%}.salary-bulk-area .salary-field{flex:1 1 100%}.salary-missing-row{gap:.3rem}.salary-preview-card{position:static}}
        .salary-structure-page[data-payroll-config="1"] .salary-hero,
        .salary-structure-page[data-payroll-config="1"] .salary-tabs,
        .salary-structure-page[data-payroll-config="1"] [data-kpi-set="list"],
        .salary-structure-page[data-payroll-config="1"] [data-kpi-set="history"],
        .salary-structure-page[data-payroll-config="1"] [data-panel="list"],
        .salary-structure-page[data-payroll-config="1"] [data-panel="assign"],
        .salary-structure-page[data-payroll-config="1"] [data-panel="history"] { display: none !important; }
        .salary-structure-page[data-payroll-config="1"] [data-panel="statutory"] { display: block !important; }
        .salary-structure-page[data-payroll-config="1"] [data-kpi-set="statutory"] { display: grid !important; }
        .salary-template-list { display: grid; gap: 8px; margin-bottom: 12px; }
        .salary-template-row { display: flex; justify-content: space-between; gap: 12px; padding: 10px 12px; border: 1px solid var(--ems-border); border-radius: 8px; background: var(--ems-surface); }
        .salary-template-row strong { display: block; font-size: 13px; }
        .salary-template-row small { color: var(--ems-muted); font-size: 12px; }
    </style>

    <div class="salary-shell">
        <header class="erp-page-hero salary-hero">
            <div class="erp-page-hero-copy salary-heading">
                <span class="salary-page-icon"><i data-lucide="wallet-cards"></i></span>
                <div class="salary-title-wrap">
                    <span class="erp-page-eyebrow">Payroll</span>
                    <h1 class="erp-page-title salary-title">Salary Structure</h1>
                    <p class="erp-page-desc salary-subtitle">Company components and templates stay here. Assign or revise an employee's salary from Employee Details, Salary and Payroll.</p>
                </div>
            </div>
            <div class="erp-page-actions salary-actions">
                <div class="salary-month-target"><label for="salaryAsOfMonth">Payroll month (start / joining date)</label><input id="salaryAsOfMonth" type="month" data-salary-month value="<?= esc(substr($salaryMonth, 0, 7)); ?>" max="<?= esc(date('Y-m')); ?>"></div>
                <button type="button" class="salary-btn" data-open-employee-salary=""><i data-lucide="plus"></i><span>Assign in Employee Details</span></button>
                <button type="button" class="salary-btn primary" form="salaryStructureForm" data-submit-salary data-header-save hidden><i data-lucide="save"></i><span>Save Salary</span></button>
            </div>
        </header>

        <section class="erp-kpi-grid salary-stats salary-kpi-set" data-kpi-set="list">
            <article class="erp-kpi salary-stat-card"><div><span class="erp-kpi-label">Total Employees</span><strong class="erp-kpi-value"><?= (int) ($stats['active_employees'] ?? 0); ?></strong><span class="erp-kpi-note">Eligible for <?= esc($salaryMonthLabel); ?></span></div><span class="salary-stat-icon blue"><i data-lucide="users"></i></span></article>
            <article class="erp-kpi salary-stat-card"><div><span class="erp-kpi-label">Salary Assigned</span><strong class="erp-kpi-value"><?= (int) ($stats['assigned_employees'] ?? 0); ?></strong><span class="erp-kpi-note">Payroll-effective assignments</span></div><span class="salary-stat-icon green"><i data-lucide="badge-check"></i></span></article>
            <article class="erp-kpi salary-stat-card"><div><span class="erp-kpi-label">Pending Setup</span><strong class="erp-kpi-value"><?= (int) ($stats['pending_mapping'] ?? 0); ?></strong><span class="erp-kpi-note">Missing for <?= esc($salaryMonthLabel); ?></span></div><span class="salary-stat-icon orange"><i data-lucide="triangle-alert"></i></span></article>
            <article class="erp-kpi salary-stat-card"><div><span class="erp-kpi-label">Active Structures</span><strong class="erp-kpi-value"><?= (int) $salaryCoveringCount; ?></strong><span class="erp-kpi-note">Covering <?= esc($salaryMonthLabel); ?></span></div><span class="salary-stat-icon blue"><i data-lucide="layers"></i></span></article>
            <article class="erp-kpi salary-stat-card"><div><span class="erp-kpi-label">Gross Payroll</span><strong class="erp-kpi-value"><?= hrms_salary_money($stats['monthly_gross_total'] ?? 0); ?></strong><span class="erp-kpi-note">Selected month salary gross</span></div><span class="salary-stat-icon green"><i data-lucide="indian-rupee"></i></span></article>
        </section>
        <section class="erp-kpi-grid salary-stats salary-kpi-set" data-kpi-set="statutory" hidden>
            <article class="erp-kpi salary-stat-card"><div><span class="erp-kpi-label">Total Components</span><strong class="erp-kpi-value"><?= count($componentDefinitions); ?></strong><span class="erp-kpi-note">Company payroll catalog</span></div><span class="salary-stat-icon blue"><i data-lucide="component"></i></span></article>
            <article class="erp-kpi salary-stat-card"><div><span class="erp-kpi-label">Fixed Earnings</span><strong class="erp-kpi-value"><?= (int) ($componentCountByGroup['fixed_earning'] ?? 0); ?></strong><span class="erp-kpi-note">Recurring salary components</span></div><span class="salary-stat-icon green"><i data-lucide="wallet-cards"></i></span></article>
            <article class="erp-kpi salary-stat-card"><div><span class="erp-kpi-label">Variable Earnings</span><strong class="erp-kpi-value"><?= (int) (($componentCountByGroup['variable_earning'] ?? 0) + ($componentCountByGroup['reimbursement'] ?? 0)); ?></strong><span class="erp-kpi-note">Source-driven payouts</span></div><span class="salary-stat-icon orange"><i data-lucide="badge-plus"></i></span></article>
            <article class="erp-kpi salary-stat-card"><div><span class="erp-kpi-label">Employee Deductions</span><strong class="erp-kpi-value"><?= (int) ($componentCountByGroup['employee_deduction'] ?? 0); ?></strong><span class="erp-kpi-note">Statutory and recurring</span></div><span class="salary-stat-icon blue"><i data-lucide="hand-coins"></i></span></article>
            <article class="erp-kpi salary-stat-card"><div><span class="erp-kpi-label">Employer Costs</span><strong class="erp-kpi-value"><?= (int) ($componentCountByGroup['employer_cost'] ?? 0); ?></strong><span class="erp-kpi-note">Employer contributions</span></div><span class="salary-stat-icon green"><i data-lucide="landmark"></i></span></article>
        </section>
        <section class="erp-kpi-grid salary-stats salary-kpi-set" data-kpi-set="history" hidden>
            <article class="erp-kpi salary-stat-card"><div><span class="erp-kpi-label">Total Revisions</span><strong class="erp-kpi-value"><?= count($preparedStructures); ?></strong><span class="erp-kpi-note">Saved salary structures</span></div><span class="salary-stat-icon blue"><i data-lucide="history"></i></span></article>
            <article class="erp-kpi salary-stat-card"><div><span class="erp-kpi-label">This Month</span><strong class="erp-kpi-value"><?= (int) $salaryRevisionThisMonth; ?></strong><span class="erp-kpi-note">Effective in <?= esc($salaryMonthLabel); ?></span></div><span class="salary-stat-icon green"><i data-lucide="calendar"></i></span></article>
            <article class="erp-kpi salary-stat-card"><div><span class="erp-kpi-label">Scheduled</span><strong class="erp-kpi-value"><?= (int) $salaryScheduledRevisions; ?></strong><span class="erp-kpi-note">Active after this month</span></div><span class="salary-stat-icon orange"><i data-lucide="clock"></i></span></article>
            <article class="erp-kpi salary-stat-card"><div><span class="erp-kpi-label">Draft Changes</span><strong class="erp-kpi-value"><?= (int) $salaryDraftCount; ?></strong><span class="erp-kpi-note">Not yet active</span></div><span class="salary-stat-icon blue"><i data-lucide="file-pen"></i></span></article>
            <article class="erp-kpi salary-stat-card"><div><span class="erp-kpi-label">Active Structures</span><strong class="erp-kpi-value"><?= (int) $salaryActiveCount; ?></strong><span class="erp-kpi-note">Status is active</span></div><span class="salary-stat-icon green"><i data-lucide="badge-check"></i></span></article>
        </section>

        <nav class="salary-tabs" aria-label="Salary tabs">
            <button type="button" class="salary-tab active" data-salary-tab="list"><i data-lucide="list-checks"></i> Employee Salary</button>
            <button type="button" class="salary-tab" data-salary-tab="assign"><i data-lucide="wallet-cards"></i> Assign / Review Salary</button>
            <button type="button" class="salary-tab" data-salary-tab="statutory"><i data-lucide="scale"></i> Components</button>
            <button type="button" class="salary-tab" data-salary-tab="history"><i data-lucide="history"></i> Revision History</button>
        </nav>

        <section class="salary-panel active" data-panel="list">
            <div class="salary-card salary-missing-panel">
                <div class="salary-missing-head"><div><h3>Employees needing salary assignment</h3><p>Matches Process Payroll salary eligibility for the month. New joiners use their joining date; bank details remain optional.</p></div><span class="pill <?= count($missingSalaryEmployees) ? 'off' : 'on'; ?>"><?= count($missingSalaryEmployees); ?> missing · <?= esc($salaryMonthLabel); ?></span></div>
                <?php if ($missingSalaryEmployees): ?>
                    <div class="salary-missing-list">
                        <?php foreach ($missingSalaryEmployees as $missing):
                            $uid = (int) ($missing['employee_id'] ?? 0);
                            $previousRows = $salaryHistoryForEmployee[$uid] ?? [];
                            $reason = 'No salary structure assigned';
                            if ($previousRows) {
                                $reason = 'Salary exists, but none is effective at payroll month start or employee joining date';
                                foreach ($previousRows as $previous) {
                                    if (($previous['status'] ?? '') !== 'active') { $reason = 'Existing salary is draft or inactive'; break; }
                                }
                            }
                        ?>
                            <div class="salary-missing-row"><div><strong><?= esc($missing['display_name'] ?? 'Employee'); ?></strong><small><?= esc($missing['employee_code'] ?? ''); ?> · <?= esc($missing['department_name'] ?? 'Not assigned'); ?></small></div><span class="reason"><?= esc($reason); ?></span><button type="button" class="salary-btn" data-quick-assign="<?= $uid; ?>"><i data-lucide="plus"></i> Assign Salary</button></div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?><div class="salary-empty-good"><i data-lucide="check-circle"></i> All eligible employees have a valid salary assignment for the selected month.</div><?php endif; ?>
            </div>
            <div class="salary-card">
                <div class="salary-card-head">
                    <div>
                        <h3 class="salary-card-title"><i data-lucide="users"></i> Employee Salary List</h3><p class="salary-card-note"><span data-salary-visible-count><?= count($salaryListRows); ?></span> employees for <?= esc($salaryMonthLabel); ?>. Older revisions stay in Revision History.</p>
                    </div>
                </div>
                <div class="salary-filters">
                    <input class="salary-input" type="search" data-salary-search placeholder="Search by name, code, department...">
                    <select class="salary-select" data-filter-branch>
                        <option value="">All branches</option>
                        <?php foreach ($salaryBranchOptions as $branchOption): ?><option value="<?= esc($branchOption); ?>"><?= esc($branchOption); ?></option><?php endforeach; ?>
                    </select>
                    <select class="salary-select" data-filter-department>
                        <option value="">All departments</option>
                        <?php foreach ($salaryDepartmentOptions as $departmentOption): ?><option value="<?= esc($departmentOption); ?>"><?= esc($departmentOption); ?></option><?php endforeach; ?>
                    </select>
                    <select class="salary-select" data-filter-status>
                        <option value="">All status</option>
                        <option value="active">Active</option>
                        <option value="draft">Draft</option>
                        <option value="inactive">Inactive</option>
                    </select>
                    <button type="button" class="salary-btn" data-export-salary><i data-lucide="download"></i> Export</button>
                    <button type="button" class="salary-btn" data-clear-filters><i data-lucide="rotate-ccw"></i> Reset</button>
                </div>
                <div class="salary-table-wrap salary-list-scroll">
                    <?php if (!empty($salaryListRows)): ?>
                        <table class="salary-table salary-employee-table" data-salary-table>
                            <thead><tr><th>Employee</th><th>Department</th><th>Designation</th><th>Effective</th><th class="salary-money">Monthly CTC</th><th class="salary-money">Gross</th><th>Status</th><th>Bank</th><th>Statutory</th><th></th></tr></thead>
                            <tbody>
                                <?php foreach ($salaryListRows as $row):
                                    $stat = $row['statutory_config'];
                                    $employeeText = strtolower(($row['display_name'] ?? '') . ' ' . ($row['employee_code'] ?? '') . ' ' . ($row['department_name'] ?? '') . ' ' . ($row['designation_name'] ?? '') . ' ' . ($row['branch_name'] ?? ''));
                                    $nameParts = preg_split('/\s+/', trim((string) ($row['display_name'] ?? 'Employee')));
                                    $initials = '';
                                    foreach (array_slice($nameParts, 0, 2) as $namePart) {
                                        if ($namePart !== '') $initials .= strtoupper(substr($namePart, 0, 1));
                                    }
                                    $initials = $initials !== '' ? $initials : 'E';
                                    $enabledStatutory = array();
                                    if (!empty($row['pf_enabled'])) $enabledStatutory[] = 'PF';
                                    if (!empty($row['esi_enabled'])) $enabledStatutory[] = 'ESI';
                                    if (!empty($row['professional_tax_enabled'])) $enabledStatutory[] = 'PT';
                                    if (!empty($row['tds_enabled'])) $enabledStatutory[] = 'TDS';
                                    if (!empty($stat['vpf']['enabled'])) $enabledStatutory[] = 'VPF';
                                    if (!empty($stat['lwf']['enabled'])) $enabledStatutory[] = 'LWF';
                                    $bankStatus = (string) ($row['bank_selection_status'] ?? 'missing');
                                    $bankLabel = $bankStatus === 'verified' ? 'Ready' : ($bankStatus === 'missing' ? 'Not set' : 'Pending');
                                    $status = (string) ($row['status'] ?? 'active');
                                ?>
                                    <tr data-salary-row data-search="<?= esc($employeeText); ?>" data-status="<?= esc($status); ?>" data-branch="<?= esc((string) ($row['branch_name'] ?? '')); ?>" data-department="<?= esc((string) ($row['department_name'] ?? '')); ?>" data-pf="<?= !empty($row['pf_enabled']) ? '1' : '0'; ?>" data-esi="<?= !empty($row['esi_enabled']) ? '1' : '0'; ?>" data-tds="<?= !empty($row['tds_enabled']) ? '1' : '0'; ?>" data-pt="<?= !empty($row['professional_tax_enabled']) ? '1' : '0'; ?>">
                                        <td data-label="Employee"><div class="employee-cell"><span class="avatar"><?= esc($initials); ?></span><div><div class="employee-name"><?= esc($row['display_name'] ?? 'Employee'); ?></div><div class="employee-meta"><?= esc($row['employee_code'] ?? ''); ?></div></div></div></td>
                                        <td class="salary-col-text" data-label="Department"><?= esc($row['department_name'] ?? '—'); ?></td>
                                        <td class="salary-col-text" data-label="Designation"><?= esc($row['designation_name'] ?? '—'); ?></td>
                                        <td data-label="Effective"><?= hrms_salary_date($row['effective_from'] ?? ''); ?></td>
                                        <td class="salary-money" data-label="Monthly CTC"><?= hrms_salary_money($row['monthly_ctc'] ?? ($row['monthly_gross'] ?? 0)); ?></td>
                                        <td class="salary-money" data-label="Gross"><?= hrms_salary_money($row['monthly_gross'] ?? 0); ?></td>
                                        <td data-label="Status"><span class="pill <?= $status === 'active' ? 'on' : ($status === 'draft' ? 'info' : 'off'); ?>"><?= esc(ucfirst($status)); ?></span></td>
                                        <td data-label="Bank"><span class="pill <?= $bankStatus === 'verified' ? 'on' : ($bankStatus === 'missing' ? 'off' : 'info'); ?>"><?= esc($bankLabel); ?></span></td>
                                        <td data-label="Statutory"><?php if ($enabledStatutory): ?><span class="salary-chip-row"><?php foreach ($enabledStatutory as $statLabel): ?><span class="pill on"><?= esc($statLabel); ?></span><?php endforeach; ?></span><?php else: ?><span class="pill off">None</span><?php endif; ?></td>
                                        <td data-label="Action"><button type="button" class="icon-btn salary-manage-btn" data-manage-salary="<?= (int) ($row['id'] ?? 0); ?>"><i data-lucide="panel-right-open"></i><span>Manage</span></button></td>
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
                <?= function_exists('csrf_field') ? csrf_field() : ''; ?>
                <input type="hidden" name="id" value=""><input type="hidden" name="revision_of_id" value=""><input type="hidden" name="structure_name" value="">
                <div class="salary-card salary-assignment-card">
                    <div class="salary-form-section">
                        <h4><i data-lucide="user-round"></i> Employee & Effective Date</h4>
                        <div class="salary-form-row two">
                            <div class="salary-field"><label>Employee</label><select class="salary-select" name="user_id" required>
                                    <option value="">Select employee</option><?php foreach ($employees as $employee): ?><option value="<?= (int) ($employee['id'] ?? 0); ?>"><?= esc(($employee['employee_code'] ?? '') . ' - ' . ($employee['display_name'] ?? 'Employee')); ?></option><?php endforeach; ?>
                                </select></div>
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
                                </select><span class="salary-bank-note">Recorded for reference only. The admin confirms payment outside HRMS.</span></div>
                            <div class="salary-field"><label>Payroll Bank Account</label><select class="salary-select" name="payroll_bank_account_id" data-payroll-bank-select>
                                    <option value="">Select employee first</option>
                                </select><span class="salary-bank-note">Fetched from eFactor user bank accounts marked for payroll credit.</span></div>
                            <div class="salary-field"><label>Bank Verification Required</label><select class="salary-select" name="bank_verification_required">
                                    <option value="0" selected>No — bank details are optional</option>
                                    <option value="1">Yes — internal bank verification preference</option>
                                </select><span class="salary-bank-note">This preference must not block standalone payroll processing.</span></div>
                        </div>
                        <div class="salary-bank-optional"><i data-lucide="info"></i><span>No bank account is required to assign salary, generate payroll, finalize, or mark payment done.</span></div>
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

                    
                </div>

                <aside class="salary-preview">
                    <div class="salary-preview-card salary-live-summary">
                        <div class="salary-preview-head"><div><span class="salary-preview-kicker">Live salary summary</span><h3>Structure reconciliation</h3></div><span class="pill info" data-reconcile-status>Enter salary</span></div>
                        <div class="preview-total"><span>Estimated net pay (before attendance)</span><strong data-preview="net">₹0.00</strong></div>
                        <div class="preview-line"><span>Monthly Gross</span><strong data-preview="gross">₹0.00</strong></div>
                        <div class="preview-line"><span>Breakup Total</span><strong data-preview="breakup">₹0.00</strong></div>
                        <div class="preview-line" data-difference-line><span>Breakup Difference</span><strong data-preview="difference">₹0.00</strong></div>
                        <button type="button" class="salary-btn salary-balance-btn" data-balance-gross><i data-lucide="scale"></i><span>Balance Other Allowance</span></button>
                        <div class="salary-preview-divider"></div>
                        <div class="preview-line danger"><span>Employee Deductions</span><strong data-preview="deductions">₹0.00</strong></div>
                        <div class="preview-line"><span>Employer Contributions</span><strong data-preview="employer">₹0.00</strong></div>
                        <div class="preview-line"><span>Calculated Company Cost</span><strong data-preview="company_cost">₹0.00</strong></div>
                        <div class="preview-line"><span>Configured Monthly CTC</span><strong data-preview="configured_ctc">₹0.00</strong></div>
                        <div class="preview-line good"><span>Extra Payouts</span><strong data-preview="extras">₹0.00</strong></div><p class="salary-live-note">Preview only. Payroll calculates attendance, LOP, approved OT and final statutory amounts when generating the draft.</p>
                    </div>
                    <div class="salary-preview-card">
                        <div class="salary-preview-head"><div><span class="salary-preview-kicker">Effective dating</span><h3>Revision guidance</h3></div><i data-lucide="git-branch"></i></div>
                        <p class="salary-card-note">Use <strong>Revise</strong> to start a new non-overlapping effective period. The previous period is closed automatically, unless a finalized payroll month would be affected. Use Edit only for permitted corrections.</p>
                    </div>

                    <div class="salary-preview-card salary-checks-card">
                        <div class="salary-preview-head">
                            <div>
                                <span class="salary-preview-kicker">Structure checks</span>
                                <h3>Save readiness</h3>
                            </div>
                            <i data-lucide="list-checks"></i>
                        </div>
                        <div class="salary-check-list">
                            <div><span>Employee</span><strong data-check-employee>Not selected</strong></div>
                            <div><span>Effective period</span><strong data-check-effective>Not set</strong></div>
                            <div><span>Bank details (optional)</span><strong data-check-bank>Not required</strong></div>
                            <div><span>Salary breakup</span><strong data-check-breakup>Enter salary</strong></div>
                        </div>
                    </div>
                </aside>
                <div class="salary-card salary-components-wide">
<div class="salary-form-section salary-components-section salary-components-full">
                        <div class="salary-copy-row">
                            <h4><i data-lucide="sliders-horizontal"></i> Payroll Components &amp; Eligibility</h4>
                            <select class="salary-select" data-copy-structure>
                                <option value="">Copy from existing structure</option>
                                <?php foreach ($preparedStructures as $copyRow): ?>
                                    <option value="<?= (int) ($copyRow['id'] ?? 0); ?>"><?= esc(($copyRow['display_name'] ?? 'Employee') . ' · ' . hrms_salary_date($copyRow['effective_from'] ?? '') . ' · ' . hrms_salary_money($copyRow['monthly_gross'] ?? 0)); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <p class="salary-elig-note">Components are defined on the Components tab. This form only marks what applies to this employee. Fixed amounts stay in the earnings breakup. Overtime, casual-leave reward, and other bonuses stay off until you enable them here.</p>
                            <?php
                        $salaryCatalogByKey = [];
                        foreach ($componentDefinitions as $salaryCatalogRow) {
                            $salaryCatalogByKey[(string) ($salaryCatalogRow['component_key'] ?? '')] = $salaryCatalogRow;
                        }
                        $salaryFixedComponents = [];
                        foreach ($componentDefinitions as $salaryCatalogRow) {
                            if (($salaryCatalogRow['component_group'] ?? '') === 'fixed_earning' && ($salaryCatalogRow['status'] ?? '') === 'active') {
                                $salaryFixedComponents[] = $salaryCatalogRow;
                            }
                        }
                            $toggleCards = [
                            ['pf_enabled', 'PF Contribution', 'Employee and employer PF. Employer PF follows this switch.', 'landmark', 'statutory'],
                            ['vpf_enabled', 'VPF', 'Optional employee-side voluntary PF deduction.', 'piggy-bank', 'statutory'],
                            ['esi_enabled', 'ESI Contribution', 'Employee and employer ESI. Employer ESI follows this switch.', 'heart-pulse', 'statutory'],
                            ['professional_tax_enabled', 'Professional Tax', 'Configured monthly professional tax for this employee.', 'receipt-indian-rupee', 'statutory'],
                            ['tds_enabled', 'TDS / Income Tax', 'Configured monthly TDS. This is not an automatic income-tax engine.', 'file-text', 'statutory'],
                            ['gratuity_enabled', 'Gratuity Provision', 'Employer provision from Basic. Included in company cost.', 'shield-check', 'statutory'],
                            ['statutory_bonus_enabled', 'Statutory Bonus Provision', 'Configured monthly amount for the statutory bonus provision.', 'badge-percent', 'statutory'],
                            ['lwf_enabled', 'Labour Welfare Fund', 'Employee and employer LWF for this person.', 'hand-coins', 'recurring'],
                            ['loan_advance_enabled', 'Loan / Advance Recovery', 'Recurring recovery deducted from this salary.', 'credit-card', 'recurring'],
                            ['insurance_enabled', 'Insurance / Group Policy', 'Employee insurance premium deduction.', 'umbrella', 'recurring'],
                            ['canteen_transport_enabled', 'Canteen / Transport', 'Recurring facility recovery.', 'bus', 'recurring'],
                            ['overtime_enabled', 'Overtime', 'Pays approved attendance overtime only when this person is eligible.', 'timer', 'variable'],
                            ['unused_cl_reward_enabled', 'No Leave / Unused CL', 'Pays the casual-leave reward only when this person is eligible.', 'sparkles', 'variable'],
                            ['bonus_enabled', 'Statutory Bonus Payout', 'Releases the employee statutory bonus amount configured above.', 'gift', 'variable'],
                            ['leave_encashment_enabled', 'Leave Encashment', 'Pays the leave-encashment amount on this structure.', 'calendar-check', 'variable'],
                            ['reimbursement_enabled', 'Reimbursement / Claims', 'Pays the reimbursement amount on this structure.', 'wallet', 'variable'],
                            ['minimum_wage_check_enabled', 'Minimum Wage Check', 'Stored configuration only. Payroll does not enforce this value.', 'badge-check', 'variable'],
                        ];
                        $salaryCoveredKeys = ['basic', 'hra', 'special_allowance', 'employee_pf', 'employer_pf', 'vpf', 'employee_esi', 'employer_esi', 'professional_tax', 'tds', 'lop_deduction', 'gratuity_provision', 'statutory_bonus_provision', 'overtime', 'no_leave_bonus', 'leave_encashment', 'reimbursement_claims'];
                        foreach ($componentDefinitions as $salaryCatalogRow) {
                            $salaryCatalogKey = (string) ($salaryCatalogRow['component_key'] ?? '');
                            if ($salaryCatalogKey === '' || in_array($salaryCatalogKey, $salaryCoveredKeys, true) || ($salaryCatalogRow['status'] ?? '') !== 'active') {
                                continue;
                            }
                            if (in_array(($salaryCatalogRow['component_group'] ?? ''), ['fixed_earning', 'employer_cost'], true)) {
                                continue;
                            }
                            $salaryAssignGroup = ($salaryCatalogRow['component_group'] ?? '') === 'employee_deduction' ? 'recurring' : 'variable';
                            $salaryCatalogDesc = trim((string) ($salaryCatalogRow['description'] ?? ''));
                            if ($salaryCatalogDesc === '') {
                                $salaryCatalogDesc = 'Eligibility for this catalog component. The amount still comes from its source.';
                            }
                            $toggleCards[] = ['eligibility[' . $salaryCatalogKey . ']', (string) ($salaryCatalogRow['component_name'] ?? $salaryCatalogKey), $salaryCatalogDesc, 'badge-plus', $salaryAssignGroup, 'eligibility_' . preg_replace('/[^a-z0-9_]+/', '_', $salaryCatalogKey)];
                        }
                        $salaryEligibilityGroups = [
                            'fixed' => ['Fixed Earnings', 'Amounts are entered in the earnings breakup above.'],
                            'statutory' => ['Statutory Deductions', 'PF, ESI, professional tax, TDS, and employer provisions.'],
                            'recurring' => ['Recurring Deductions', 'Loan, insurance, LWF, and other recoveries for this employee.'],
                            'variable' => ['Variable Pay Eligibility', 'Overtime, casual-leave reward, and other bonuses. Off means this person is not paid that component.'],
                        ];
                        $salaryInactiveBonuses = [];
                        foreach (['referral_bonus' => 'Referral Bonus', 'performance_bonus' => 'Performance Bonus'] as $salaryBonusKey => $salaryBonusLabel) {
                            if (($salaryCatalogByKey[$salaryBonusKey]['status'] ?? 'inactive') !== 'active') {
                                $salaryInactiveBonuses[] = $salaryBonusLabel;
                            }
                        }
                        ?>
                        <div class="salary-elig-groups">
                            <?php foreach ($salaryEligibilityGroups as $salaryGroupKey => $salaryGroupMeta):
                                $salaryGroupCards = [];
                                foreach ($toggleCards as $salaryToggleCard) {
                                    if (($salaryToggleCard[4] ?? '') === $salaryGroupKey) {
                                        $salaryGroupCards[] = $salaryToggleCard;
                                    }
                                }
                                $salaryGroupCount = $salaryGroupKey === 'fixed' ? count($salaryFixedComponents) : count($salaryGroupCards);
                            ?>
                                <section class="salary-elig-group">
                                    <button type="button" class="salary-elig-head" data-elig-toggle aria-expanded="true">
                                        <span><strong><?= esc($salaryGroupMeta[0]); ?></strong><small><?= esc($salaryGroupMeta[1]); ?></small></span>
                                        <span class="salary-elig-count"><?= (int) $salaryGroupCount; ?> components</span>
                                    </button>
                                    <div class="salary-elig-body">
                                        <?php if ($salaryGroupKey === 'fixed'): ?>
                                            <div class="salary-fixed-list">
                                                <?php if ($salaryFixedComponents): ?>
                                                    <?php foreach ($salaryFixedComponents as $salaryFixedComponent): ?>
                                                        <span><?= esc($salaryFixedComponent['component_name'] ?? 'Component'); ?><b>Amount in breakup</b></span>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <span>No active fixed components<b>Add them on Components</b></span>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <?php if ($salaryGroupKey === 'statutory'): ?>
                                                <p class="salary-elig-note">Loss of pay is calculated from attendance for every employee. It is not an eligibility switch.</p>
                                            <?php endif; ?>
                                            <?php if ($salaryGroupKey === 'variable' && $salaryInactiveBonuses): ?>
                                                <p class="salary-elig-note"><?= esc(implode(' and ', $salaryInactiveBonuses)); ?> <?= count($salaryInactiveBonuses) === 1 ? 'is' : 'are'; ?> inactive in Components. Activate <?= count($salaryInactiveBonuses) === 1 ? 'it' : 'them'; ?> there, then the eligibility switch appears here.</p>
                                            <?php endif; ?>
                                            <div class="salary-toggle-grid">
                                                <?php foreach ($salaryGroupCards as $card):
                                                    $salaryToggleKey = (string) ($card[5] ?? $card[0]);
                                                    $salaryEligibilityField = strpos((string) $card[0], 'eligibility[') === 0;
                                                ?>
                                                    <div class="salary-toggle-card" data-toggle-card="<?= esc($salaryToggleKey); ?>">
                                    <div class="salary-toggle-head">
                                        <div>
                                            <h5 class="salary-toggle-title"><i data-lucide="<?= esc($card[3]); ?>"></i> <?= esc($card[1]); ?></h5>
                                            <p class="salary-toggle-desc"><?= esc($card[2]); ?></p>
                                        </div>
                                                            <label class="salary-switch"><?php if ($salaryEligibilityField): ?><input type="hidden" name="<?= esc($card[0]); ?>" value="0"><?php endif; ?><input type="checkbox" name="<?= esc($card[0]); ?>" value="1" data-toggle-input="<?= esc($salaryToggleKey); ?>"><span class="salary-slider"></span></label>
                                    </div>
                                                        <div class="salary-toggle-body" data-toggle-body="<?= esc($salaryToggleKey); ?>">
                                        <?php if ($card[0] === 'pf_enabled'): ?>
                                            <div class="salary-field"><label>UAN</label><input class="salary-input" name="uan"></div>
                                                                <div class="salary-field"><label>PF Base</label><select class="salary-select" name="pf_base"><option value="basic_da">Basic + DA</option><option value="basic">Basic</option><option value="gross">Gross</option><option value="custom">Custom</option></select></div>
                                            <div class="salary-field"><label>Employee %</label><input class="salary-input" type="number" step="0.01" name="pf_employee_rate" value="12" data-money-input></div>
                                            <div class="salary-field"><label>Employer %</label><input class="salary-input" type="number" step="0.01" name="pf_employer_rate" value="12" data-money-input></div>
                                                                <div class="salary-field"><label>Ceiling Applied</label><select class="salary-select" name="pf_ceiling_enabled"><option value="1">Yes</option><option value="0">No</option></select></div>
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
                                                                <div class="salary-field"><label>Tax Regime</label><select class="salary-select" name="tax_regime"><option value="new">New</option><option value="old">Old</option></select></div>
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
                                                            <?php elseif ($card[0] === 'unused_cl_reward_enabled'): ?>
                                                                <div class="salary-field"><label>Monthly reward amount</label><input class="salary-input" type="number" step="0.01" name="unused_cl_reward_amount" value="<?= (($salaryCatalogByKey['no_leave_bonus']['status'] ?? '') === 'active' && (float) ($salaryCatalogByKey['no_leave_bonus']['amount'] ?? 0) > 0) ? esc(number_format((float) $salaryCatalogByKey['no_leave_bonus']['amount'], 2, '.', '')) : ''; ?>" data-money-input></div>
                                                            <?php elseif ($card[0] === 'overtime_enabled'): ?>
                                                                <div class="salary-field"><label>Amount source</label><input class="salary-input" value="Approved attendance overtime" readonly></div>
                                                            <?php elseif ($salaryEligibilityField): ?>
                                                                <div class="salary-field"><label>Amount source</label><input class="salary-input" value="Payroll input from the source module" readonly></div>
                                        <?php else: ?>
                                                                <div class="salary-field"><label>Payroll treatment</label><input class="salary-input" value="Included when enabled" readonly></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                                        <?php endif; ?>
                                    </div>
                                </section>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </form>
        </section>

        <section class="salary-panel<?= $payrollConfigOnly ? ' active' : ''; ?>" data-panel="statutory">
            <?php if ($payrollConfigOnly): ?>
                <div class="salary-card">
                    <div class="salary-card-head"><div><h3 class="salary-card-title"><i data-lucide="layers"></i> Salary templates</h3><p class="salary-card-note">Existing company templates. Employee assignment stays in Employee Details.</p></div></div>
                    <?php if (!empty($templates)): ?>
                        <div class="salary-template-list">
                            <?php foreach ($templates as $template): ?>
                                <div class="salary-template-row"><div><strong><?= esc($template['template_name'] ?? 'Template'); ?></strong><small><?= esc($template['template_code'] ?? ''); ?></small></div><span><?= (int) ($template['assigned_employees'] ?? 0); ?> assigned</span></div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="salary-card-note">No active salary templates are saved for this company.</p>
                    <?php endif; ?>
                    <p class="salary-card-note">Company PF, ESI, professional tax and TDS rates already stored in payroll statutory settings are applied by the payroll calculator. Employee exceptions stay on Employee Details → Employee Setup → Statutory &amp; Tax.</p>
                </div>
            <?php endif; ?>
            <?php
            $componentGroups = [
                'fixed_earning' => ['label' => 'Fixed Earnings', 'note' => 'Recurring salary amounts maintained in each employee Salary Structure.', 'icon' => 'wallet-cards'],
                'variable_earning' => ['label' => 'Variable Earnings', 'note' => 'Company definitions for attendance, recruitment, performance and other event-driven payouts.', 'icon' => 'badge-plus'],
                'reimbursement' => ['label' => 'Reimbursements', 'note' => 'Approved source-module claims that should reach Payroll as monthly inputs.', 'icon' => 'receipt'],
                'employee_deduction' => ['label' => 'Employee Deductions', 'note' => 'Amounts that reduce employee net pay.', 'icon' => 'minus-circle'],
                'employer_cost' => ['label' => 'Employer Cost', 'note' => 'Employer-side contributions and provisions.', 'icon' => 'building-2'],
            ];
            $componentsByGroup = [];
            foreach ($componentDefinitions as $componentDefinition) {
                $groupKey = (string) ($componentDefinition['component_group'] ?? 'variable_earning');
                if (!isset($componentsByGroup[$groupKey])) {
                    $componentsByGroup[$groupKey] = [];
                }
                $componentsByGroup[$groupKey][] = $componentDefinition;
            }
            ?>
            <div class="salary-card payroll-component-master">
                <div class="salary-component-kpis">
                    <article><span>Total components</span><strong><?= count($componentDefinitions); ?></strong></article>
                    <article><span>Fixed earnings</span><strong><?= (int) ($componentCountByGroup['fixed_earning'] ?? 0); ?></strong></article>
                    <article><span>Variable earnings</span><strong><?= (int) ($componentCountByGroup['variable_earning'] ?? 0); ?></strong></article>
                    <article><span>Employee deductions</span><strong><?= (int) ($componentCountByGroup['employee_deduction'] ?? 0); ?></strong></article>
                    <article><span>Employer costs</span><strong><?= (int) ($componentCountByGroup['employer_cost'] ?? 0); ?></strong></article>
                </div>
                <div class="payroll-component-head">
                    <div>
                        <h3 class="salary-card-title"><i data-lucide="blocks"></i> Payroll Components</h3>
                        <p class="salary-card-note">Maintain company-wide fixed/variable earnings, deductions and employer costs. Use Apply to Month for explicit payroll-owned monthly bonus or deduction inputs.</p>
                    </div>
                    <button type="button" class="salary-btn" data-add-payroll-component <?= !$componentDefinitionSchemaReady ? 'disabled' : ''; ?>><i data-lucide="plus"></i><span>Add Variable Component</span></button>
                </div>

                <?php if (!$componentDefinitionSchemaReady): ?>
                    <div class="payroll-component-schema-note" role="status">
                        <i data-lucide="triangle-alert"></i>
                        <div><strong>Payroll component database patch required.</strong><span>The catalog below is a safe preview. Apply <code>HRMS_PAYROLL_COMPONENT_DEFINITIONS_20261008.sql</code> before editing component definitions.</span></div>
                    </div>
                <?php endif; ?>

                <div class="salary-bulk-area">
                    <div class="salary-field"><label>Payroll month</label><input type="month" class="salary-input" data-bulk-month value="<?= esc(substr($salaryMonth,0,7)); ?>" max="<?= esc(date('Y-m')); ?>"></div>
                    <div class="salary-field"><label>Company-wide monthly bonus / deduction</label><select class="salary-select" data-bulk-component><option value="">Select an active company-wide component</option><?php foreach ($componentsEligibleForBulk as $def): ?><option value="<?= (int) ($def['id'] ?? 0); ?>"><?= esc(($def['component_name'] ?? 'Component') . ' — ' . ($def['component_group'] === 'employee_deduction' ? 'Deduction' : 'Bonus') . ' — ' . ($def['calculation_type'] === 'fixed' ? hrms_salary_money($def['amount'] ?? 0) : number_format((float) ($def['percentage_value'] ?? 0),2) . '% ' . ($def['calculation_base'] ?? 'gross'))); ?></option><?php endforeach; ?></select></div>
                    <button type="button" class="salary-btn primary" data-apply-month <?= !$componentDefinitionSchemaReady ? 'disabled' : ''; ?>><i data-lucide="check"></i> Apply to Month</button>
                    <div class="salary-bulk-help">Creates or updates auditable monthly Payroll Inputs for all salary-configured employees. Only available before a payroll run exists. Reapplying the same component/month updates instead of duplicating; employee-specific and source-driven rules are unaffected.</div>
                    <div class="salary-bulk-result" data-bulk-result aria-live="polite"></div>
                </div>
                <div class="payroll-component-toolbar">
                    <label class="payroll-component-search"><i data-lucide="search"></i><input type="search" placeholder="Search components..." data-component-search></label>
                    <div class="payroll-component-filters" role="group" aria-label="Component filters">
                        <button type="button" class="is-active" data-component-filter="">All</button>
                        <button type="button" data-component-filter="fixed_earning">Fixed</button>
                        <button type="button" data-component-filter="variable_earning">Variable</button>
                        <button type="button" data-component-filter="employee_deduction">Deductions</button>
                        <button type="button" data-component-filter="employer_cost">Employer Cost</button>
                    </div>
                </div>

                <div class="payroll-component-groups" data-component-groups>
                    <?php foreach ($componentGroups as $groupKey => $groupMeta): ?>
                        <?php $groupRows = $componentsByGroup[$groupKey] ?? []; if (empty($groupRows)) continue; ?>
                        <section class="payroll-component-section" data-component-section="<?= esc($groupKey); ?>">
                            <header>
                                <span class="payroll-component-group-icon"><i data-lucide="<?= esc($groupMeta['icon']); ?>"></i></span>
                                <div><strong><?= esc($groupMeta['label']); ?></strong><small><?= esc($groupMeta['note']); ?></small></div>
                                <span class="payroll-component-count"><?= count($groupRows); ?></span>
                            </header>
                            <div class="payroll-component-list">
                                <?php foreach ($groupRows as $component):
                                    $componentId = (int) ($component['id'] ?? 0);
                                    $componentKey = (string) ($component['component_key'] ?? '');
                                    $sourceLabel = ucwords(str_replace('_', ' ', (string) ($component['source_module'] ?? 'payroll')));
                                    $calculationLabel = ucwords(str_replace('_', ' ', (string) ($component['calculation_type'] ?? 'configured')));
                                    $statusLabel = ucfirst((string) ($component['status'] ?? 'active'));
                                    $integration = (string) ($component['integration_status'] ?? 'definition_only');
                                    $integrationLabel = $integration === 'connected' ? 'Connected' : ($integration === 'legacy' ? 'Legacy path' : 'Definition only');
                                    $editable = $componentDefinitionSchemaReady && empty($component['is_locked']);
                                    $searchText = strtolower(($component['component_name'] ?? '') . ' ' . $componentKey . ' ' . $sourceLabel . ' ' . $groupMeta['label']);
                                ?>
                                    <article class="payroll-component-row" data-component-row data-component-id="<?= $componentId; ?>" data-component-key="<?= esc($componentKey); ?>" data-component-group="<?= esc($groupKey); ?>" data-component-search-text="<?= esc($searchText); ?>">
                                        <div class="payroll-component-main">
                                            <strong><?= esc($component['component_name'] ?? 'Component'); ?></strong>
                                            <span><?= esc($componentKey); ?></span>
                                        </div>
                                        <div class="payroll-component-meta"><span>Source</span><strong><?= esc($sourceLabel); ?></strong></div>
                                        <div class="payroll-component-meta"><span>Calculation</span><strong><?= esc($calculationLabel); ?></strong></div>
                                        <div class="payroll-component-meta"><span>Integration</span><strong><?= esc($integrationLabel); ?></strong></div>
                                        <div class="payroll-component-status"><span class="salary-mini-chip"><?= esc($statusLabel); ?></span></div>
                                        <div class="payroll-component-actions">
                                            <?php if ($editable): ?>
                                                <button type="button" class="icon-btn" data-edit-payroll-component="<?= $componentId; ?>" aria-label="Edit <?= esc($component['component_name'] ?? 'component'); ?>"><i data-lucide="pencil"></i></button>
                                            <?php else: ?>
                                                <span class="payroll-component-system" title="System-controlled component"><i data-lucide="lock-keyhole"></i> System</span>
                                            <?php endif; ?>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        </section>
                    <?php endforeach; ?>
                </div>
                <div class="payroll-component-empty" data-component-empty hidden><i data-lucide="search-x"></i><strong>No components match this view.</strong><span>Clear the search or change the category filter.</span></div>
            </div>
        </section>

        <section class="salary-panel" data-panel="history">
            <div class="salary-card">
                <div class="salary-card-head">
                    <div>
                        <h3 class="salary-card-title"><i data-lucide="history"></i> Revision History</h3>
                    </div>
                </div>
                <div class="salary-revision-tip">Each row is a saved salary structure. Payroll uses the active structure that covers the month start. Status here is active, draft, or inactive.</div>
                <?php
                $salaryHistoryMonths = [];
                $salaryPriorGross = [];
                $salaryHistoryRows = $preparedStructures;
                usort($salaryHistoryRows, function ($left, $right) {
                    return strcmp((string) ($left['effective_from'] ?? ''), (string) ($right['effective_from'] ?? ''));
                });
                foreach ($salaryHistoryRows as $historyRow) {
                    $historyUserId = (int) ($historyRow['user_id'] ?? 0);
                    $historyGross = (float) ($historyRow['monthly_gross'] ?? 0);
                    $historyRow['previous_gross'] = array_key_exists($historyUserId, $salaryPriorGross) ? $salaryPriorGross[$historyUserId] : null;
                    $salaryPriorGross[$historyUserId] = $historyGross;
                    $historyFrom = (string) ($historyRow['effective_from'] ?? '');
                    $historyMonth = $historyFrom !== '' ? date('F Y', strtotime($historyFrom)) : 'No effective date';
                    $salaryHistoryMonths[$historyMonth][] = $historyRow;
                }
                foreach ($salaryHistoryMonths as $historyMonth => $historyMonthRows) {
                    $salaryHistoryMonths[$historyMonth] = array_reverse($historyMonthRows);
                }
                $salaryHistoryMonths = array_reverse($salaryHistoryMonths, true);
                ?>
                <?php if (!$salaryHistoryMonths): ?>
                    <div class="empty-card">No salary structures to show.</div>
                <?php else: ?>
                    <?php foreach ($salaryHistoryMonths as $historyMonth => $historyMonthRows): ?>
                        <section class="salary-history-month">
                            <h3><?= esc($historyMonth); ?> <span class="salary-elig-count"><?= count($historyMonthRows); ?> revisions</span></h3>
                            <?php foreach ($historyMonthRows as $historyRow):
                                $historyStatus = (string) ($historyRow['status'] ?? 'active');
                                $historyPrevious = $historyRow['previous_gross'];
                                $historyGross = (float) ($historyRow['monthly_gross'] ?? 0);
                                $historyDelta = $historyPrevious === null ? null : ($historyGross - (float) $historyPrevious);
                            ?>
                                <article class="salary-history-row">
                                    <div class="salary-history-date"><strong><?= $historyRow['effective_from'] ? esc(date('M d', strtotime((string) $historyRow['effective_from']))) : '—'; ?></strong><span><?= $historyRow['effective_from'] ? esc(date('Y', strtotime((string) $historyRow['effective_from']))) : ''; ?></span></div>
                                    <div>
                                        <strong><?= esc($historyRow['display_name'] ?? 'Employee'); ?></strong>
                                        <div class="employee-meta"><?= esc($historyRow['employee_code'] ?? ''); ?><?= !empty($historyRow['designation_name']) ? ' · ' . esc($historyRow['designation_name']) : ''; ?></div>
                                        <div class="employee-meta"><?= !empty($historyRow['effective_to']) ? 'Until ' . hrms_salary_date($historyRow['effective_to']) : 'Open ended'; ?></div>
                </div>
                                    <div>
                                        <strong><?= hrms_salary_money($historyGross); ?></strong>
                                        <?php if ($historyDelta !== null && abs($historyDelta) >= 0.01): ?>
                                            <div class="salary-delta<?= $historyDelta < 0 ? ' is-down' : ''; ?>"><?= $historyDelta > 0 ? '+' : ''; ?><?= hrms_salary_money($historyDelta); ?><?php if ((float) $historyPrevious > 0): ?> · <?= $historyDelta > 0 ? '+' : ''; ?><?= number_format(($historyDelta / (float) $historyPrevious) * 100, 1); ?>%<?php endif; ?></div>
                                        <?php else: ?>
                                            <div class="employee-meta"><?= $historyPrevious === null ? 'First structure' : 'No gross change'; ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div><span class="pill <?= $historyStatus === 'active' ? 'on' : ($historyStatus === 'draft' ? 'info' : 'off'); ?>"><?= esc(ucfirst($historyStatus)); ?></span></div>
                                    <div><button type="button" class="icon-btn" data-manage-salary="<?= (int) ($historyRow['id'] ?? 0); ?>"><i data-lucide="panel-right-open"></i><span>View</span></button></div>
                                </article>
                            <?php endforeach; ?>
                        </section>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <div class="salary-drawer-layer" data-salary-drawer hidden>
            <button type="button" class="salary-drawer-backdrop" data-close-salary-drawer aria-label="Close salary details"></button>
            <aside class="salary-drawer" role="dialog" aria-modal="true" aria-labelledby="salaryDrawerTitle">
                <header class="salary-drawer-head"><div><span class="salary-drawer-kicker">Employee salary structure</span><h3 id="salaryDrawerTitle" data-drawer-title>Salary details</h3><p data-drawer-subtitle>Compensation, payroll setup and effective history.</p></div><button type="button" class="icon-btn" data-close-salary-drawer aria-label="Close salary details"><i data-lucide="x"></i></button></header>
                <div class="salary-drawer-body" data-drawer-body></div>
                <footer class="salary-drawer-foot"><span>Use Revise for a new effective period. Edit changes the selected structure directly.</span><div><button type="button" class="salary-btn" data-drawer-edit><i data-lucide="pencil"></i><span>Edit</span></button><button type="button" class="salary-btn primary" data-drawer-revise><i data-lucide="git-branch"></i><span>Revise Salary</span></button></div></footer>
            </aside>
        </div>


        <div class="salary-drawer-layer" data-component-drawer hidden>
            <button type="button" class="salary-drawer-backdrop" data-close-component-drawer aria-label="Close payroll component editor"></button>
            <aside class="salary-drawer" role="dialog" aria-modal="true" aria-labelledby="componentDrawerTitle">
                <header class="salary-drawer-head">
                    <div><span class="salary-drawer-kicker">Payroll component</span><h3 id="componentDrawerTitle" data-component-drawer-title>Component definition</h3><p data-component-drawer-subtitle>Define the company rule; monthly source modules calculate event-driven amounts.</p></div>
                    <button type="button" class="icon-btn" data-close-component-drawer aria-label="Close payroll component editor"><i data-lucide="x"></i></button>
                </header>
                <div class="salary-drawer-body">
                    <form class="component-drawer-form" data-component-form>
                        <?= function_exists('csrf_field') ? csrf_field() : ''; ?>
                        <input type="hidden" name="id">
                        <div class="salary-field"><label>Component Name</label><input class="salary-input" name="component_name" required></div>
                        <div class="salary-field"><label>Component Key</label><input class="salary-input" name="component_key" required placeholder="e.g. no_leave_bonus"></div>
                        <div class="component-drawer-row">
                            <div class="salary-field"><label>Category</label><select class="salary-select" name="component_group"><option value="variable_earning">Variable Earning</option><option value="reimbursement">Reimbursement</option><option value="employee_deduction">Employee Deduction</option><option value="employer_cost">Employer Cost</option></select></div>
                            <div class="salary-field"><label>Source</label><select class="salary-select" name="source_module"><option value="payroll">Payroll</option><option value="attendance">Attendance</option><option value="recruitment">Recruitment</option><option value="performance">Performance</option><option value="field_operations">Field Operations</option><option value="leave_exit">Leave / Exit</option><option value="salary_structure">Salary Structure</option></select></div>
                        </div>
                        <div class="component-drawer-row">
                            <div class="salary-field"><label>Calculation</label><select class="salary-select" name="calculation_type"><option value="fixed">Fixed Amount</option><option value="percentage">Percentage</option><option value="source_amount">Approved Source Amount</option><option value="configured">Configured</option><option value="statutory">Statutory</option></select></div>
                            <div class="salary-field"><label>Calculation Base</label><select class="salary-select" name="calculation_base"><option value="none">Not Applicable</option><option value="basic">Basic Salary</option><option value="gross">Monthly Gross</option><option value="ctc">Monthly CTC</option><option value="payable_days">Payable Days</option><option value="approved_amount">Approved Source Amount</option></select></div>
                        </div>
                        <div class="component-drawer-row">
                            <div class="salary-field"><label>Fixed Amount</label><input class="salary-input" type="number" step="0.01" min="0" name="amount" value="0"></div>
                            <div class="salary-field"><label>Percentage</label><input class="salary-input" type="number" step="0.01" min="0" name="percentage_value" value="0"></div>
                        </div>
                        <div class="component-drawer-row">
                            <div class="salary-field"><label>Frequency</label><select class="salary-select" name="frequency"><option value="monthly">Monthly</option><option value="one_time">One Time</option><option value="per_event">Per Event</option><option value="per_payroll">Per Payroll</option></select></div>
                            <div class="salary-field"><label>Eligibility</label><select class="salary-select" name="eligibility_mode"><option value="all">All Eligible Employees</option><option value="salary_structure">Employee Salary Structure</option><option value="source_driven">Source Module Decides</option></select></div>
                        </div>
                        <div class="salary-field"><label>Source Trigger / Milestone</label><input class="salary-input" name="trigger_key" placeholder="e.g. referral milestone completed"></div>
                        <div class="salary-field"><label>Description</label><textarea class="salary-textarea" name="description" placeholder="Explain how this component should be used."></textarea></div>
                        <div class="component-drawer-row">
                            <div class="salary-field"><label>Status</label><select class="salary-select" name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
                        </div>
                        <div class="component-drawer-flags">
                            <label class="component-drawer-check"><input type="checkbox" name="affects_net_pay" value="1" checked> Affects employee net pay</label>
                            <label class="component-drawer-check"><input type="checkbox" name="is_taxable" value="1" checked> Taxable earning/deduction</label>
                        </div>
                        <div class="component-drawer-note" data-component-integration-note><strong>Definition layer:</strong> Saving a component defines the company payroll rule. Attendance, Recruitment, Performance, Claims or another source still needs to create the monthly Payroll Input before it affects a payroll run.</div>
                    </form>
                </div>
                <footer class="salary-drawer-foot">
                    <span data-component-save-hint>Company-level component definition.</span>
                    <div><button type="button" class="salary-btn" data-close-component-drawer>Cancel</button><button type="button" class="salary-btn primary" data-save-component><i data-lucide="save"></i><span>Save Component</span></button></div>
                </footer>
            </aside>
        </div>
    </div>

    <script>
        (function() {
            var page = document.querySelector('[data-salary-page]');
            if (!page || page.dataset.ready === '1') return;
            page.dataset.ready = '1';
            page.dataset.activeTab = 'list';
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
            var componentDefinitions = [];
            try {
                componentDefinitions = JSON.parse(page.getAttribute('data-component-definitions') || '[]');
            } catch (e) {
                componentDefinitions = [];
            }
            var componentFilter = '';
            var monthSelect = page.querySelector('[data-salary-month]');

            function money(v) {
                var n = Number(v || 0);
                return '₹' + n.toLocaleString('en-IN', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            function esc(v) {
                return String(v == null ? '' : v).replace(/[&<>"']/g, function(c) {
                    return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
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
                page.dataset.activeTab = name;
                page.querySelectorAll('[data-salary-tab]').forEach(function(b) {
                    b.classList.toggle('active', b.dataset.salaryTab === name);
                });
                page.querySelectorAll('[data-panel]').forEach(function(p) {
                    p.classList.toggle('active', p.dataset.panel === name);
                });

                var headerSave = page.querySelector('[data-header-save]');
                if (headerSave) headerSave.hidden = name !== 'assign';
                page.querySelectorAll('[data-kpi-set]').forEach(function(set) {
                    var key = set.getAttribute('data-kpi-set');
                    set.hidden = !(key === name || (name === 'assign' && key === 'list'));
                });

                if (window.lucide) window.lucide.createIcons();
            }
            function gotoSalaryMonth(value) {
                if (!/^\d{4}-(0[1-9]|1[0-2])$/.test(value)) return;
                var u = new URL(window.location.href);
                u.searchParams.set('month', value + '-01');
                window.history.replaceState(null, '', u.pathname + u.search + u.hash);
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === 'function') {
                    window.HRMS_ADMIN.renderCurrentRoute();
                } else { window.location.reload(); }
            }
            if (monthSelect) monthSelect.addEventListener('change', function(){ gotoSalaryMonth(monthSelect.value); });
            function openEmployeeSalary(userId) {
                userId = String(userId || '');
                if (!userId) return;
                try { sessionStorage.setItem('hrms_employee_open_tab', 'salary'); } catch (e) {}
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.navigate === 'function') {
                    window.HRMS_ADMIN.navigate('employee-details', { employee_id: userId });
                    return;
                }
                var url = new URL(window.location.href);
                url.searchParams.set('employee_id', userId);
                url.hash = 'employee-details';
                window.location.href = url.toString();
            }
            page.querySelectorAll('[data-open-employee-salary]').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    var selected = page.querySelector('[data-salary-table] tbody tr.is-selected');
                    var userId = selected ? selected.getAttribute('data-user-id') : '';
                    if (!userId) {
                        showAlert('error', 'Select an employee row, or use Assign Salary on that employee.');
                        return;
                    }
                    openEmployeeSalary(userId);
                });
            });
            page.querySelectorAll('[data-quick-assign]').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    openEmployeeSalary(btn.dataset.quickAssign || '');
                });
            });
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
                    setBankHelper('Bank details are not available. You can still save salary and process standalone payroll.', 'info');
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
                    setBankHelper('Default bank account is optional; external payments are confirmed separately in Process Payroll.', 'info');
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
                var gross = val('monthly_gross');
                var basic = val('basic_amount');
                var hra = val('hra_amount');
                var da = val('da_amount');
                var conveyance = val('conveyance_amount');
                var medical = val('medical_amount');
                var special = val('special_allowance_amount');
                var shiftAllowance = val('shift_allowance_amount');
                var allowance = val('allowance_amount');
                var fixedIncentive = val('fixed_incentive_amount');
                var otherEarnings = val('other_earnings_amount');

                var configuredCtc = val('monthly_ctc') || gross;
                var breakup = basic + hra + da + conveyance + medical + special + shiftAllowance + allowance + fixedIncentive + otherEarnings;
                var difference = gross - breakup;

                var deductions = 0;
                var employer = 0;
                var extras = 0;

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

                if (checked('vpf_enabled')) deductions += val('vpf_monthly_amount') || ((basic + allowance) * ((val('vpf_employee_rate') || 0) / 100));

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
                    if (checked('bonus_enabled')) extras += val('statutory_bonus_amount');
                    employer += val('statutory_bonus_amount');
                }

                if (checked('loan_advance_enabled')) deductions += val('loan_advance_amount');
                if (checked('insurance_enabled')) deductions += val('insurance_amount');
                if (checked('canteen_transport_enabled')) deductions += val('canteen_transport_amount');
                if (checked('reimbursement_enabled')) extras += val('reimbursement_amount');
                if (checked('leave_encashment_enabled')) extras += val('leave_encashment_amount');

                setPreview('gross', gross);
                setPreview('breakup', breakup);
                setPreview('difference', difference);
                setPreview('configured_ctc', configuredCtc);
                setPreview('company_cost', gross + employer);
                setPreview('deductions', deductions);
                setPreview('employer', employer);
                setPreview('extras', extras);
                setPreview('net', gross + extras - deductions);

                var status = page.querySelector('[data-reconcile-status]');
                var differenceLine = page.querySelector('[data-difference-line]');
                var balanced = Math.abs(difference) < 0.01;

                if (status) {
                    status.textContent = gross <= 0 ? 'Enter salary' : (balanced ? 'Balanced' : 'Review breakup');
                    status.className = 'pill ' + (gross <= 0 ? 'info' : (balanced ? 'on' : 'off'));
                }

                if (differenceLine) {
                    differenceLine.classList.toggle('is-balanced', balanced && gross > 0);
                    differenceLine.classList.toggle('is-warning', !balanced && gross > 0);
                }

                var employeeSelect = form ? form.querySelector('[name="user_id"]') : null;
                var employeeCheck = page.querySelector('[data-check-employee]');
                if (employeeCheck) {
                    var employeeLabel = employeeSelect && employeeSelect.value && employeeSelect.options[employeeSelect.selectedIndex]
                        ? employeeSelect.options[employeeSelect.selectedIndex].text
                        : 'Not selected';
                    employeeCheck.textContent = employeeLabel;
                    employeeCheck.className = employeeSelect && employeeSelect.value ? 'is-good' : 'is-warning';
                }

                var effectiveCheck = page.querySelector('[data-check-effective]');
                if (effectiveCheck) {
                    var fromEl = form ? form.querySelector('[name="effective_from"]') : null;
                    var toEl = form ? form.querySelector('[name="effective_to"]') : null;
                    var fromValue = fromEl ? String(fromEl.value || '') : '';
                    var toValue = toEl ? String(toEl.value || '') : '';
                    effectiveCheck.textContent = fromValue ? (fromValue + ' → ' + (toValue || 'Current')) : 'Not set';
                    effectiveCheck.className = fromValue ? 'is-good' : 'is-warning';
                }

                var bankCheck = page.querySelector('[data-check-bank]');
                if (bankCheck) {
                    var bankSelect = form ? form.querySelector('[name="payroll_bank_account_id"]') : null;
                    var paymentMode = form ? form.querySelector('[name="payroll_payment_mode"]') : null;
                    var mode = paymentMode ? String(paymentMode.value || '') : '';
                    if (mode && mode !== 'bank_transfer') {
                        bankCheck.textContent = mode.replace(/_/g, ' ');
                        bankCheck.className = 'is-good';
                    } else if (bankSelect && bankSelect.value) {
                        bankCheck.textContent = bankSelect.options[bankSelect.selectedIndex]
                            ? bankSelect.options[bankSelect.selectedIndex].text
                            : 'Selected';
                        bankCheck.className = 'is-good';
                    } else {
                        bankCheck.textContent = 'Optional — no account';
                        bankCheck.className = 'is-good';
                    }
                }

                var breakupCheck = page.querySelector('[data-check-breakup]');
                if (breakupCheck) {
                    breakupCheck.textContent = gross <= 0
                        ? 'Enter salary'
                        : (balanced ? 'Balanced' : ('Difference ' + money(difference)));
                    breakupCheck.className = gross <= 0 ? 'is-warning' : (balanced ? 'is-good' : 'is-warning');
                }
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

            var balanceButton = page.querySelector('[data-balance-gross]');
            if (balanceButton) {
                balanceButton.addEventListener('click', function() {
                    if (!form) return;
                    var gross = val('monthly_gross');
                    var fixedWithoutOther =
                        val('basic_amount') + val('hra_amount') + val('da_amount') +
                        val('conveyance_amount') + val('medical_amount') +
                        val('special_allowance_amount') + val('shift_allowance_amount') +
                        val('fixed_incentive_amount') + val('other_earnings_amount');
                    var other = form.querySelector('[name="allowance_amount"]');
                    if (other) other.value = Math.max(0, gross - fixedWithoutOther).toFixed(2);
                    calcPreview();
                });
            }

            function salaryStatusChip(enabled, labelText) {
                return '<span class="pill ' + (enabled ? 'on' : 'off') + '">' + esc(labelText) + ' ' + (enabled ? 'On' : 'Off') + '</span>';
            }

            function openSalaryDrawer(row) {
                if (!row) return;
                var drawer = page.querySelector('[data-salary-drawer]');
                var body = page.querySelector('[data-drawer-body]');
                if (!drawer || !body) return;

                var statutory = row.statutory_config || {};
                var components = row.component_config || {};
                var earnings = components.earnings || {};

                page.querySelector('[data-drawer-title]').textContent = row.display_name || 'Employee';
                page.querySelector('[data-drawer-subtitle]').textContent =
                    [row.employee_code || '', row.department_name || '', row.designation_name || ''].filter(Boolean).join(' · ') || 'Salary structure';

                var statHtml = '';
                statHtml += salaryStatusChip(!!Number(row.pf_enabled || 0), 'PF');
                statHtml += salaryStatusChip(!!Number(row.esi_enabled || 0), 'ESI');
                statHtml += salaryStatusChip(!!Number(row.professional_tax_enabled || 0), 'PT');
                statHtml += salaryStatusChip(!!Number(row.tds_enabled || 0), 'TDS');
                statHtml += salaryStatusChip(!!(statutory.vpf && statutory.vpf.enabled), 'VPF');
                statHtml += salaryStatusChip(!!(statutory.lwf && statutory.lwf.enabled), 'LWF');

                body.innerHTML =
                    '<section class="salary-drawer-section"><h4>Compensation</h4><div class="salary-drawer-grid">' +
                    '<div class="salary-drawer-field"><span>Monthly CTC</span><strong>' + money(row.monthly_ctc || row.monthly_gross || 0) + '</strong></div>' +
                    '<div class="salary-drawer-field"><span>Monthly Gross</span><strong>' + money(row.monthly_gross || 0) + '</strong></div>' +
                    '<div class="salary-drawer-field"><span>Basic</span><strong>' + money(row.basic_amount || 0) + '</strong></div>' +
                    '<div class="salary-drawer-field"><span>HRA</span><strong>' + money(row.hra_amount || 0) + '</strong></div>' +
                    '<div class="salary-drawer-field"><span>Other Allowance</span><strong>' + money(earnings.other_allowance_amount || row.allowance_amount || 0) + '</strong></div>' +
                    '<div class="salary-drawer-field"><span>Other Earnings</span><strong>' + money(earnings.other_earnings_amount || row.other_earnings_amount || 0) + '</strong></div>' +
                    '</div></section>' +
                    '<section class="salary-drawer-section"><h4>Statutory & Payroll Applicability</h4><div class="salary-drawer-chip-row">' + statHtml + '</div></section>' +
                    '<section class="salary-drawer-section"><h4>Payment Setup</h4><div class="salary-drawer-grid">' +
                    '<div class="salary-drawer-field"><span>Payment mode</span><strong>' + esc(String(row.payroll_payment_mode || 'bank_transfer').replace(/_/g, ' ')) + '</strong></div>' +
                    '<div class="salary-drawer-field"><span>Bank status</span><strong>' + esc(String(row.bank_selection_status || 'missing').replace(/_/g, ' ')) + '</strong></div>' +
                    '<div class="salary-drawer-field salary-drawer-field-wide"><span>Payroll account</span><strong>' + esc(row.payroll_bank_account_label || 'Not selected') + '</strong></div>' +
                    '</div></section>' +
                    '<section class="salary-drawer-section"><h4>Effective Period</h4><div class="salary-drawer-grid">' +
                    '<div class="salary-drawer-field"><span>Status</span><strong>' + esc(String(row.status || 'active')) + '</strong></div>' +
                    '<div class="salary-drawer-field"><span>Effective from</span><strong>' + esc(row.effective_from || 'Not set') + '</strong></div>' +
                    '<div class="salary-drawer-field"><span>Effective to</span><strong>' + esc(row.effective_to || 'Current / no end date') + '</strong></div>' +
                    '</div></section>';

                drawer.dataset.structureId = String(row.id || '');
                drawer.hidden = false;
                if (window.lucide) window.lucide.createIcons();
            }

            function closeSalaryDrawer() {
                var drawer = page.querySelector('[data-salary-drawer]');
                if (drawer) drawer.hidden = true;
            }

            function fillForm(row, revise) {
                if (!form || !row) return;
                form.reset();
                var statutory = row.statutory_config || {};
                var components = row.component_config || {};
                var earnings = components.earnings || {};
                var deductions = components.deductions || {};
                var map = {
                    id: revise ? '' : row.id,
                    revision_of_id: revise ? row.id : '',
                    user_id: row.user_id,
                    payroll_payment_mode: row.payroll_payment_mode || 'bank_transfer',
                    payroll_bank_account_id: row.payroll_bank_account_id || '',
                    bank_verification_required: (typeof row.bank_verification_required === 'undefined' ? 0 : row.bank_verification_required),
                    structure_name: revise ? ((row.structure_name || 'Salary') + ' Revision') : row.structure_name,
                    status: row.status || 'active',
                    effective_from: revise ? (page.dataset.payrollMonth + '-01') : row.effective_from,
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
                    allowance_amount: typeof earnings.other_allowance_amount !== 'undefined' ? earnings.other_allowance_amount : row.allowance_amount,
                    fixed_incentive_amount: earnings.fixed_incentive_amount,
                    other_earnings_amount: typeof earnings.other_earnings_amount !== 'undefined' ? earnings.other_earnings_amount : row.other_earnings_amount,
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
                        if (key === 'unused_cl_reward' && sub === 'monthly_amount') fieldName = 'unused_cl_reward_amount';
                        var field = form.querySelector('[name="' + fieldName + '"]');
                        if (field && typeof statutory[key][sub] !== 'object') field.value = statutory[key][sub];
                    });
                });
                ['overtime_enabled', 'bonus_enabled', 'unused_cl_reward_enabled'].forEach(function(name) {
                    var el = form.querySelector('[name="' + name + '"]');
                    if (el && el.type === 'checkbox') el.checked = !!Number(row[name] || 0);
                });
                var eligibility = components.eligibility || {};
                Object.keys(eligibility).forEach(function(key) {
                    form.querySelectorAll('[name="eligibility[' + key + ']"]').forEach(function(el) {
                        if (el.type === 'checkbox') {
                            el.checked = String(eligibility[key]) === '1' || eligibility[key] === 1 || eligibility[key] === true;
                        }
                    });
                });
                syncToggles();
                calcPreview();
                openTab('assign');
            }

            function findComponent(id) {
                id = Number(id || 0);
                return componentDefinitions.find(function(row) { return Number(row.id || 0) === id; }) || null;
            }

            function componentDrawer() {
                return page.querySelector('[data-component-drawer]');
            }

            function closeComponentDrawer() {
                var drawer = componentDrawer();
                if (drawer) drawer.hidden = true;
            }

            function setComponentFormValue(formEl, name, value) {
                var field = formEl.querySelector('[name="' + name + '"]');
                if (!field) return;
                if (field.type === 'checkbox') {
                    field.checked = !!Number(value || 0);
                } else {
                    field.value = value == null ? '' : String(value);
                }
            }

            function openComponentDrawer(row) {
                var drawer = componentDrawer();
                var componentForm = page.querySelector('[data-component-form]');
                if (!drawer || !componentForm) return;
                componentForm.reset();
                var isNew = !row;
                row = row || {
                    id: '', component_key: '', component_name: '', component_group: 'variable_earning', source_module: 'payroll',
                    calculation_type: 'fixed', calculation_base: 'none', amount: '0.00', percentage_value: '0.00',
                    frequency: 'monthly', eligibility_mode: 'source_driven', trigger_key: '', description: '', status: 'active',
                    affects_net_pay: 1, is_taxable: 1, integration_status: 'definition_only'
                };
                ['id','component_key','component_name','component_group','source_module','calculation_type','calculation_base','amount','percentage_value','frequency','eligibility_mode','trigger_key','description','status','affects_net_pay','is_taxable'].forEach(function(name) {
                    setComponentFormValue(componentForm, name, row[name]);
                });
                var title = drawer.querySelector('[data-component-drawer-title]');
                if (title) title.textContent = isNew ? 'Add variable component' : (row.component_name || 'Component definition');
                var subtitle = drawer.querySelector('[data-component-drawer-subtitle]');
                if (subtitle) subtitle.textContent = isNew ? 'Create a company-level variable payroll definition.' : ((row.component_key || '') + ' · ' + String(row.source_module || 'payroll').replace(/_/g, ' '));
                var locked = !!Number(row.is_locked || 0);
                ['component_key','component_group','source_module','calculation_type','calculation_base','frequency','eligibility_mode'].forEach(function(name) {
                    var field = componentForm.querySelector('[name="' + name + '"]');
                    if (field) field.disabled = locked;
                });
                var saveBtn = drawer.querySelector('[data-save-component]');
                if (saveBtn) saveBtn.disabled = locked;
                var note = drawer.querySelector('[data-component-integration-note]');
                if (note) {
                    var state = String(row.integration_status || 'definition_only');
                    if (state === 'connected') note.innerHTML = '<strong>Connected:</strong> This component is already used by the current payroll calculation path. Change company definitions carefully.';
                    else if (state === 'legacy') note.innerHTML = '<strong>Legacy path:</strong> The current salary structure has an older recurring field for this item. The source-driven Payroll Input flow should replace that path before the legacy field is retired.';
                    else note.innerHTML = '<strong>Definition layer:</strong> Saving this rule does not create a monthly payout by itself. The source module must generate a Payroll Input before it affects payroll.';
                }
                drawer.hidden = false;
                if (window.lucide) window.lucide.createIcons();
            }

            function applyComponentFilters() {
                var searchEl = page.querySelector('[data-component-search]');
                var q = String(searchEl ? searchEl.value : '').toLowerCase().trim();
                var visible = 0;
                page.querySelectorAll('[data-component-section]').forEach(function(section) {
                    var sectionVisible = 0;
                    section.querySelectorAll('[data-component-row]').forEach(function(row) {
                        var group = row.dataset.componentGroup || '';
                        var searchText = row.dataset.componentSearchText || '';
                        var ok = (!componentFilter || group === componentFilter) && (!q || searchText.indexOf(q) !== -1);
                        row.hidden = !ok;
                        if (ok) { visible++; sectionVisible++; }
                    });
                    section.hidden = sectionVisible === 0;
                });
                var empty = page.querySelector('[data-component-empty]');
                if (empty) empty.hidden = visible !== 0;
            }

            page.querySelectorAll('[data-component-filter]').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    componentFilter = btn.dataset.componentFilter || '';
                    page.querySelectorAll('[data-component-filter]').forEach(function(b) { b.classList.toggle('is-active', b === btn); });
                    applyComponentFilters();
                });
            });
            var applyButton = page.querySelector('[data-apply-month]');
            if (applyButton) applyButton.addEventListener('click', function() {
                var comp = page.querySelector('[data-bulk-component]');
                var m = page.querySelector('[data-bulk-month]');
                var result = page.querySelector('[data-bulk-result]');
                if (!comp || !comp.value || !m || !/^\d{4}-\d{2}$/.test(m.value)) {
                    if (result) result.textContent = 'Choose a month and an eligible monthly bonus or deduction.';
                    return;
                }
                var selectedName = comp.options[comp.selectedIndex].textContent;
                var message = 'Apply "' + selectedName + '" to all eligible employees for ' + m.value + '? This changes payroll inputs and can affect salary payments. Continue only after verifying the company rule.';
                if (!window.confirm(message)) return;
                var fd = new FormData();
                fd.append('month', m.value + '-01');
                fd.append('component_id', comp.value);
                fd.append('confirm', 'yes');
                var token = form ? form.querySelector('input[name="'+(page.dataset.csrfName||'')+'"]') : null;
                if (token) fd.append(token.name, token.value);
                applyButton.disabled = true;
                if (result) result.textContent = 'Applying monthly inputs…';
                fetch(page.dataset.applyCompanyUrl, {method:'POST', body:fd, credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}})
                  .then(function(r){return r.json().then(function(j){if (!r.ok || !j || j.success !== true) throw Error((j && j.message)||'Unable to apply component.');return j;});})
                  .then(function(j){if(result)result.textContent=(j.message || 'Applied')+' Reload the month to inspect payroll inputs before generating the draft.';})
                  .catch(function(e){if(result)result.textContent=e.message;})
                  .finally(function(){applyButton.disabled=false;});
            });
            var componentSearch = page.querySelector('[data-component-search]');
            if (componentSearch) componentSearch.addEventListener('input', applyComponentFilters);
            var addComponentButton = page.querySelector('[data-add-payroll-component]');
            if (addComponentButton) addComponentButton.addEventListener('click', function() { openComponentDrawer(null); });
            page.querySelectorAll('[data-edit-payroll-component]').forEach(function(btn) {
                btn.addEventListener('click', function() { openComponentDrawer(findComponent(btn.dataset.editPayrollComponent)); });
            });
            page.querySelectorAll('[data-close-component-drawer]').forEach(function(btn) {
                btn.addEventListener('click', closeComponentDrawer);
            });
            var saveComponentButton = page.querySelector('[data-save-component]');
            if (saveComponentButton) {
                saveComponentButton.addEventListener('click', function() {
                    var componentForm = page.querySelector('[data-component-form]');
                    if (!componentForm || !componentForm.reportValidity()) return;
                    var url = page.getAttribute('data-component-save-url');
                    var fd = new FormData(componentForm);
                    ['affects_net_pay','is_taxable'].forEach(function(name) {
                        var box = componentForm.querySelector('[name="' + name + '"]');
                        if (box && !box.checked) fd.set(name, '0');
                    });
                    componentForm.querySelectorAll('select:disabled,input:disabled').forEach(function(field) {
                        if (field.name) fd.set(field.name, field.value);
                    });
                    saveComponentButton.disabled = true;
                    fetch(url, {method:'POST', body:fd, credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'}})
                        .then(function(r) { return r.json(); })
                        .then(function(json) {
                            if (!json || json.success === false) throw new Error((json && json.message) || 'Unable to save payroll component.');
                            try { sessionStorage.setItem('hrms_salary_open_tab', 'statutory'); } catch (e) {}
                            closeComponentDrawer();
                            if (window.HRMSAdmin && typeof window.HRMSAdmin.loadPage === 'function') {
                                window.HRMSAdmin.loadPage('salary-structure');
                            } else {
                                window.location.reload();
                            }
                        })
                        .catch(function(err) { showAlert('error', err.message || 'Unable to save payroll component.'); })
                        .finally(function() { saveComponentButton.disabled = false; });
                });
            }

            page.addEventListener('click', function(e) {
                var manage = e.target.closest('[data-manage-salary]');
                if (manage) {
                    var id = Number(manage.getAttribute('data-manage-salary') || 0);
                    openSalaryDrawer(structures.find(function(r) { return Number(r.id) === id; }));
                    return;
                }

                if (e.target.closest('[data-close-salary-drawer]')) {
                    closeSalaryDrawer();
                    return;
                }

                var drawer = page.querySelector('[data-salary-drawer]');
                var drawerId = drawer ? Number(drawer.dataset.structureId || 0) : 0;

                if (e.target.closest('[data-drawer-edit]') && drawerId) {
                    closeSalaryDrawer();
                    fillForm(structures.find(function(r) { return Number(r.id) === drawerId; }), false);
                    return;
                }

                if (e.target.closest('[data-drawer-revise]') && drawerId) {
                    closeSalaryDrawer();
                    fillForm(structures.find(function(r) { return Number(r.id) === drawerId; }), true);
                }
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeSalaryDrawer();
                    closeComponentDrawer();
                }
            });

            page.querySelectorAll('[data-edit-salary], [data-revise-salary]').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    var id = Number(btn.dataset.editSalary || btn.dataset.reviseSalary || 0);
                    var row = structures.find(function(r) { return Number(r.id) === id; }) || {};
                    openEmployeeSalary(row.user_id || '');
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
                    var employeeField = form.querySelector('[name="user_id"]');
                    var userId = employeeField ? employeeField.value : '';
                    if (userId) {
                        openEmployeeSalary(userId);
                        return;
                    }
                    showAlert('error', 'Open the employee record and use Salary and Payroll.');
                    return;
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
                            showAlert('success', (json.message || 'Salary structure saved.') + ' Reload the page to see updated eligibility and revision history.');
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
                var branch = (page.querySelector('[data-filter-branch]') || {}).value || '';
                var department = (page.querySelector('[data-filter-department]') || {}).value || '';
                var visible = 0;

                page.querySelectorAll('[data-salary-table] tbody tr').forEach(function(tr) {
                    var ok = true;
                    if (q && (tr.dataset.search || '').indexOf(q) === -1) ok = false;
                    if (status && tr.dataset.status !== status) ok = false;
                    if (branch && (tr.dataset.branch || '') !== branch) ok = false;
                    if (department && (tr.dataset.department || '') !== department) ok = false;
                    tr.hidden = !ok;
                    if (ok) visible++;
                });

                var count = page.querySelector('[data-salary-visible-count]');
                if (count) count.textContent = String(visible);
            }

            page.querySelectorAll('[data-salary-search], [data-filter-status], [data-filter-branch], [data-filter-department]').forEach(function(el) {
                el.addEventListener('input', applyFilters);
                el.addEventListener('change', applyFilters);
            });
            var reset = page.querySelector('[data-clear-filters]');
            if (reset) reset.addEventListener('click', function() {
                page.querySelectorAll('[data-salary-search], [data-filter-status], [data-filter-branch], [data-filter-department]').forEach(function(el) {
                    el.value = '';
                });
                applyFilters();
            });
            var exportButton = page.querySelector('[data-export-salary]');
            if (exportButton) exportButton.addEventListener('click', function() {
                var lines = [['Employee', 'Department', 'Designation', 'Effective', 'Monthly CTC', 'Gross', 'Status', 'Bank', 'Statutory']];
                page.querySelectorAll('[data-salary-table] tbody tr').forEach(function(tr) {
                    if (tr.hidden) return;
                    var cells = tr.querySelectorAll('td');
                    var values = [];
                    for (var i = 0; i < cells.length - 1; i++) {
                        values.push((cells[i].innerText || '').replace(/\s+/g, ' ').trim());
                    }
                    lines.push(values);
                });
                var csv = lines.map(function(row) {
                    return row.map(function(value) {
                        return '"' + String(value || '').replace(/"/g, '""') + '"';
                    }).join(',');
                }).join('\n');
                var blob = new Blob([csv], { type: 'text/csv;charset=utf-8' });
                var link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.download = 'salary-structures.csv';
                document.body.appendChild(link);
                link.click();
                link.remove();
            });
            page.querySelectorAll('[data-elig-toggle]').forEach(function(button) {
                button.addEventListener('click', function() {
                    var body = button.parentElement ? button.parentElement.querySelector('.salary-elig-body') : null;
                    if (!body) return;
                    body.hidden = !body.hidden;
                    button.setAttribute('aria-expanded', body.hidden ? 'false' : 'true');
                });
            });
            var copySelect = page.querySelector('[data-copy-structure]');
            if (copySelect && form) copySelect.addEventListener('change', function() {
                var structureId = Number(copySelect.value || 0);
                if (!structureId) return;
                var source = structures.find(function(row) { return Number(row.id) === structureId; });
                if (!source) return;
                var keepEmployee = (form.querySelector('[name="user_id"]') || {}).value || '';
                fillForm(source, false);
                var idField = form.querySelector('[name="id"]');
                var revisionField = form.querySelector('[name="revision_of_id"]');
                var employeeField = form.querySelector('[name="user_id"]');
                if (idField) idField.value = '';
                if (revisionField) revisionField.value = '';
                var nameField = form.querySelector('[name="structure_name"]');
                if (nameField) nameField.value = '';
                if (employeeField && keepEmployee) {
                    employeeField.value = keepEmployee;
                    updateBankOptions('');
                }
                copySelect.value = '';
            });
            syncToggles();
            calcPreview();
            if (page.getAttribute('data-payroll-config') === '1') {
                openTab('statutory');
            } else {
            try {
                var requestedSalaryTab = sessionStorage.getItem('hrms_salary_open_tab') || '';
                if (requestedSalaryTab) {
                    sessionStorage.removeItem('hrms_salary_open_tab');
                    openTab(requestedSalaryTab);
                }
            } catch (e) {}
            }
            if (window.lucide) window.lucide.createIcons();

            // PMS Workbench deep-link: preselect employee for Assign / Revise Salary.
            (function preselectEmployeeFromPms() {
                if (page.getAttribute('data-payroll-config') === '1') return;
                var userId = '';
                try { userId = sessionStorage.getItem('hrms_salary_preselect_user_id') || ''; } catch (e) {}
                try {
                    var hash = String(window.location.hash || '');
                    var q = hash.indexOf('?') >= 0 ? hash.slice(hash.indexOf('?') + 1) : '';
                    var params = new URLSearchParams(q + '&' + String(window.location.search || '').replace(/^\?/, ''));
                    userId = params.get('user_id') || params.get('employee_id') || userId;
                } catch (e2) {}
                if (!userId) return;
                try { sessionStorage.removeItem('hrms_salary_preselect_user_id'); } catch (e3) {}
                openEmployeeSalary(userId);
            })();
        })();
    </script>
</section>
