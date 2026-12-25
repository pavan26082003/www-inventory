<?php

/**
 * Employee Master V1 — Simple Employee Directory
 *
 * Reads only the isolated core-HRMS Directory payload.
 * Existing create/verify endpoints are reused for onboarding.
 *
 * PHP target: 7.4.33
 * CodeIgniter target: 4.1.1
 */

if (!function_exists('esc')) {
    function esc($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('hrms_directory_site_url')) {
    function hrms_directory_site_url($path)
    {
        return function_exists('site_url')
            ? site_url($path)
            : '/' . ltrim((string) $path, '/');
    }
}

if (!function_exists('hrms_directory_label')) {
    function hrms_directory_label($value)
    {
        return ucwords(str_replace('_', ' ', trim((string) $value)));
    }
}

if (!function_exists('hrms_directory_initials')) {
    function hrms_directory_initials($name)
    {
        $parts = preg_split('/\s+/', trim((string) $name));
        $initials = '';

        foreach ($parts as $part) {
            if ($part !== '') {
                $initials .= strtoupper(substr($part, 0, 1));
            }
            if (strlen($initials) >= 2) {
                break;
            }
        }

        return $initials !== '' ? $initials : 'NA';
    }
}

$employees = is_array($employees ?? null) ? $employees : array();
$summary = is_array($summary ?? null) ? $summary : array();
$branchesRaw = is_array($branchesRaw ?? null) ? $branchesRaw : array();
$departmentsRaw = is_array($departmentsRaw ?? null) ? $departmentsRaw : array();
$designationsRaw = is_array($designationsRaw ?? null) ? $designationsRaw : array();
$directoryPermissions = is_array($directoryPermissions ?? null) ? $directoryPermissions : array();

$canCreate = !empty($directoryPermissions['can_create']);
$canEdit = !empty($directoryPermissions['can_edit']);
$canImport = !empty($directoryPermissions['can_import']);
$canExport = !empty($directoryPermissions['can_export']);
$canLifecycle = !empty($directoryPermissions['can_lifecycle']);
$canDeactivate = !empty($directoryPermissions['can_deactivate']);
$canViewIdentity = !empty($directoryPermissions['can_view_identity']) || !empty($directoryPermissions['can_export_sensitive']);

$employeeCreateUrl = trim((string) ($employeeCreateUrl ?? ''));
if ($employeeCreateUrl === '') {
    $employeeCreateUrl = hrms_directory_site_url('hrms/admin/employees/store');
}

$employeeVerifyEfactorUrl = trim((string) ($employeeVerifyEfactorUrl ?? ''));
if ($employeeVerifyEfactorUrl === '') {
    $employeeVerifyEfactorUrl = hrms_directory_site_url('hrms/admin/employees/verify-efactor');
}

$employeeLifecycleUrl = trim((string) ($employeeLifecycleUrl ?? ''));
if ($employeeLifecycleUrl === '') {
    $employeeLifecycleUrl = hrms_directory_site_url('hrms/admin/employees/lifecycle');
}

$csrfName = '';
$csrfHash = '';

if (function_exists('csrf_token')) {
    $csrfName = (string) csrf_token();
}
if (function_exists('csrf_hash')) {
    $csrfHash = (string) csrf_hash();
}

$activeEmployeeBrandId = \App\Services\HRMS\FactorOrganizationKey::id(
    $hrms_context['brand_id'] ?? ($brand_id ?? '')
);
$activeEmployeeBranchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize(
    $hrms_context['branch_id'] ?? ($branch_id ?? '')
);
$employmentAssignment = is_array($employmentAssignment ?? null) ? $employmentAssignment : array();
$canSelectEmployeeBranch = !empty($employmentAssignment['can_select_branch']);
$assignmentDefaultBranchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize(
    $employmentAssignment['default_branch_id'] ?? ($employmentAssignment['locked_branch_id'] ?? $activeEmployeeBranchId)
);
$allowedEmployeeBranches = array();
foreach ((array) ($employmentAssignment['authorized_branch_ids'] ?? array()) as $authorizedBranchId) {
    $scopeBranchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($authorizedBranchId);
    if ($scopeBranchId !== '') {
        $allowedEmployeeBranches[$scopeBranchId] = true;
    }
}
if (!$allowedEmployeeBranches) {
    foreach ((array) ($hrms_context['accessible_brands'] ?? array()) as $scope) {
        if (\App\Services\HRMS\FactorOrganizationKey::id($scope['brand_id'] ?? '') === $activeEmployeeBrandId) {
            $scopeBranchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($scope['branch_id'] ?? '');
            if ($scopeBranchId !== '') {
                $allowedEmployeeBranches[$scopeBranchId] = true;
            }
        }
    }
}

$branchOptions = array();
foreach ($branchesRaw as $row) {
    $id = \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['id'] ?? '');
    if ($id === '' || !isset($allowedEmployeeBranches[$id])) {
        continue;
    }
    $branchName = trim((string) ($row['branch_name'] ?? ''));
    $branchOptions[$id] = $branchName !== '' ? $branchName : $id;
}
if ($assignmentDefaultBranchId === '' || !isset($branchOptions[$assignmentDefaultBranchId])) {
    $assignmentDefaultBranchId = $activeEmployeeBranchId !== '' && isset($branchOptions[$activeEmployeeBranchId])
        ? $activeEmployeeBranchId
        : (string) (array_key_first($branchOptions) ?? '');
}

$departmentOptions = array();
foreach ($departmentsRaw as $row) {
    $id = (int) ($row['id'] ?? 0);
    if ($id > 0) {
        $departmentOptions[$id] = array(
            'label' => (string) ($row['department_name'] ?? ('Department #' . $id)),
            'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($row['branch_id'] ?? ''),
        );
    }
}

$designationOptions = array();
foreach ($designationsRaw as $row) {
    $id = (int) ($row['id'] ?? 0);
    if ($id > 0) {
        $designationOptions[$id] = array(
            'label' => (string) ($row['designation_name'] ?? ('Designation #' . $id)),
            'department_id' => (int) ($row['department_id'] ?? 0),
        );
    }
}

$managerOptions = array();
foreach ($employees as $row) {
    if (strtolower((string) ($row['status'] ?? '')) !== 'active') {
        continue;
    }
    $id = (int) ($row['employee_id'] ?? 0);
    if ($id > 0) {
        $managerOptions[$id] = trim((string) ($row['display_name'] ?? $row['name'] ?? ('Employee #' . $id)));
    }
}

$directoryTotal = (int) ($summary['total'] ?? count($employees));
$directoryActive = (int) ($summary['active'] ?? 0);
$directoryInactive = (int) ($summary['inactive'] ?? max(0, $directoryTotal - $directoryActive));
$directoryVerified = (int) ($summary['verified'] ?? 0);
$directoryLogin = (int) ($summary['login_enabled'] ?? 0);
$directoryFieldWfh = (int) ($summary['field_wfh'] ?? 0);
$directoryJoinedMonth = 0;
$directoryMonth = date('Y-m');
foreach ($employees as $directoryRow) {
    $joined = substr(trim((string) ($directoryRow['joining_date'] ?? '')), 0, 7);
    if ($joined === $directoryMonth) {
        $directoryJoinedMonth++;
    }
}
$directoryPercent = function ($count, $total) {
    if ((int) $total <= 0) {
        return 0;
    }
    return (int) round(((int) $count / (int) $total) * 100);
};
?>

<section
    class="erp-page ems-directory-v1"
    data-employee-directory-v1
    data-active-employee-brand-id="<?= esc($activeEmployeeBrandId); ?>"
    data-active-employee-branch-id="<?= esc($activeEmployeeBranchId); ?>"
    data-create-url="<?= esc($employeeCreateUrl); ?>"
    data-verify-url="<?= esc($employeeVerifyEfactorUrl); ?>"
    data-lifecycle-url="<?= esc($employeeLifecycleUrl); ?>"
    data-can-lifecycle="<?= $canLifecycle ? '1' : '0'; ?>"
    data-can-deactivate="<?= $canDeactivate ? '1' : '0'; ?>"
    data-can-edit="<?= $canEdit ? '1' : '0'; ?>"
    data-can-view-identity="<?= $canViewIdentity ? '1' : '0'; ?>"
    data-import-template-url="<?= esc((string) ($employeeImportTemplateUrl ?? '')); ?>"
    data-import-preview-url="<?= esc((string) ($employeeImportPreviewUrl ?? '')); ?>"
    data-import-commit-url="<?= esc((string) ($employeeImportCommitUrl ?? '')); ?>"
    data-import-history-url="<?= esc((string) ($employeeImportHistoryUrl ?? '')); ?>"
    data-import-errors-base-url="<?= esc((string) ($employeeImportErrorsBaseUrl ?? '')); ?>"
    data-export-url="<?= esc((string) ($employeeExportUrl ?? '')); ?>"
    data-csrf-name="<?= esc($csrfName); ?>"
    data-csrf-hash="<?= esc($csrfHash); ?>"
>
    <style>
        .ems-directory-v1 {
            --ed-surface: var(--ems-surface);
            --ed-surface-soft: var(--ems-surface-soft);
            --ed-control: var(--ems-control-bg);
            --ed-control-hover: var(--ems-control-hover-bg);
            --ed-text: var(--ems-text);
            --ed-text-deep: var(--ems-text-deep);
            --ed-muted: var(--ems-muted);
            --ed-muted-2: var(--ems-muted-2);
            --ed-border: var(--ems-border);
            --ed-border-card: var(--ems-border-card);
            --ed-border-control: var(--ems-border-control);
            --ed-primary: var(--ems-primary);
            --ed-primary-dark: var(--ems-primary-dark);
            --ed-primary-soft: var(--ems-primary-soft);
            --ed-success: var(--ems-green);
            --ed-warning: var(--ems-orange);
            --ed-danger: var(--ems-red);
            --ed-info: var(--ems-blue);
            --ed-shadow: var(--ems-shadow-card);
            --ed-shadow-focus: var(--ems-shadow-focus);
            width: 100%;
            max-width: 100%;
            min-width: 0;
            overflow-x: clip;
            color: var(--ed-text);
            font-family: "Outfit", var(--ems-font, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif);
        }

        .ems-directory-v1 *,
        .ems-directory-v1 *::before,
        .ems-directory-v1 *::after {
            box-sizing: border-box;
        }

        .ed-shell {
            display: grid;
            gap: 14px;
            width: 100%;
            min-width: 0;
        }

        .ed-header {
            min-height: 106px;
            padding: 20px 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            border: 1px solid var(--ed-border-card);
            border-radius: 8px;
            background: var(--ed-surface);
            box-shadow: var(--ed-shadow);
        }

        .ed-heading {
            min-width: 0;
            flex: 1 1 auto;
        }

        .ed-heading-row {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
        }

        .ed-eyebrow {
            margin: 0 0 4px;
            color: var(--ed-muted);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .ed-heading-icon {
            width: 54px;
            height: 54px;
            display: grid;
            place-items: center;
            flex: 0 0 54px;
            border-radius: 10px;
            background: var(--ed-primary-soft);
            color: var(--ed-primary);
            border: 0;
        }

        .ed-heading-icon svg {
            width: 26px;
            height: 26px;
        }

        .ed-heading h1,
        .ed-heading h2 {
            margin: 0;
            color: var(--ed-text-deep);
            font-size: 24px;
            line-height: 1.1;
            font-weight: 700;
        }

        .ed-heading p {
            margin: 6px 0 0;
            color: var(--ed-muted);
            font-size: 12.5px;
            line-height: 1.4;
            overflow-wrap: anywhere;
        }

        .ed-header-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            flex: 0 0 auto;
            flex-wrap: wrap;
        }

        .ed-btn {
            min-height: 39px;
            border-radius: 8px;
            border: 1px solid var(--ed-border-control);
            background: var(--ed-control);
            color: var(--ed-text);
            padding: 0 13px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            font: inherit;
            font-size: 12px;
            font-weight: 650;
            cursor: pointer;
            transition: border-color .16s ease, background .16s ease, color .16s ease;
        }

        .ed-btn:hover {
            background: var(--ed-control-hover);
            border-color: var(--ed-primary);
        }

        .ed-btn:focus-visible,
        .ed-input:focus-visible,
        .ed-select:focus-visible {
            outline: none;
            box-shadow: var(--ed-shadow-focus);
            border-color: var(--ed-primary);
        }

        .ed-btn.is-primary {
            color: var(--ems-surface);
            background: var(--ed-primary);
            border-color: var(--ed-primary);
        }

        .ed-btn.is-primary:hover {
            background: var(--ed-primary-dark);
            border-color: var(--ed-primary-dark);
        }

        .ed-btn:disabled {
            opacity: .72;
            cursor: progress;
        }

        .ed-spin {
            width: 14px;
            height: 14px;
            border: 2px solid color-mix(in srgb, currentColor 35%, transparent);
            border-top-color: currentColor;
            border-radius: 50%;
            animation: ed-spin .7s linear infinite;
        }

        @keyframes ed-spin {
            to { transform: rotate(360deg); }
        }

        .ed-metrics {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
        }

        .ed-metric {
            min-width: 0;
            height: 83px;
            padding: 14px 16px;
            border: 1px solid var(--ed-border-card);
            border-radius: 8px;
            background: var(--ed-surface);
            box-shadow: var(--ed-shadow);
            display: grid;
            grid-template-columns: 46px minmax(0, 1fr) auto;
            gap: 12px;
            align-items: center;
            cursor: pointer;
            text-align: left;
            font: inherit;
            color: inherit;
            width: 100%;
            appearance: none;
            -webkit-appearance: none;
        }

        .ed-metric:hover {
            border-color: var(--ed-primary);
        }

        .ed-metric.is-selected {
            border-color: var(--ed-primary);
            box-shadow: 0 0 0 1px color-mix(in srgb, var(--ed-primary) 28%, transparent);
            background: color-mix(in srgb, var(--ed-primary-soft) 55%, var(--ed-surface));
        }

        .ed-metric-main {
            display: contents;
        }

        .ed-metric-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: grid;
            place-items: center;
            background: var(--ed-primary-soft);
            color: var(--ed-primary);
        }

        .ed-metric-icon svg {
            width: 20px;
            height: 20px;
        }

        .ed-metric.is-purple .ed-metric-icon { background: var(--ed-primary-soft); color: var(--ed-primary); }
        .ed-metric.is-green .ed-metric-icon { background: var(--ems-green-soft); color: var(--ems-green); }
        .ed-metric.is-amber .ed-metric-icon,
        .ed-metric.is-orange .ed-metric-icon { background: var(--ems-orange-soft); color: var(--ems-orange); }
        .ed-metric.is-blue .ed-metric-icon { background: var(--ems-blue-soft); color: var(--ems-blue); }

        .ed-metric-copy { min-width: 0; }

        .ed-metric-label {
            display: block;
            color: var(--ed-muted);
            font-size: 11px;
            font-weight: 500;
            line-height: 1.3;
            overflow-wrap: anywhere;
        }

        .ed-metric strong {
            display: block;
            margin-top: 3px;
            color: var(--ed-text-deep);
            font-size: 24px;
            font-weight: 700;
            line-height: 1;
            font-variant-numeric: tabular-nums;
        }

        .ed-metric small {
            display: block;
            margin-top: 4px;
            color: var(--ed-muted);
            font-size: 9.5px;
            font-weight: 500;
            line-height: 1.3;
            overflow-wrap: anywhere;
        }

        .ed-metric small.is-up { color: var(--ems-green); }
        .ed-metric small svg { display: none; }

        .ed-spark {
            height: 38px;
            display: flex;
            align-items: end;
            gap: 3px;
            color: var(--ed-primary);
        }

        .ed-spark i {
            display: block;
            width: 5px;
            border-radius: 4px;
            background: currentColor;
        }

        .ed-metric.is-purple .ed-spark { color: var(--ed-primary); }
        .ed-metric.is-green .ed-spark { color: var(--ems-green); }
        .ed-metric.is-amber .ed-spark,
        .ed-metric.is-orange .ed-spark { color: var(--ems-orange); }
        .ed-metric.is-blue .ed-spark { color: var(--ems-blue); }
        .ed-spark i:nth-child(1) { height: 12px; }
        .ed-spark i:nth-child(2) { height: 20px; }
        .ed-spark i:nth-child(3) { height: 28px; }
        .ed-spark i:nth-child(4) { height: 36px; }
        .ed-spark i:nth-child(5) { height: 25px; }
        .ed-spark i:nth-child(n+6) { display: none; }

        .ed-directory-card {
            min-width: 0;
            border: 1px solid var(--ed-border-card);
            border-radius: 8px;
            background: var(--ed-surface);
            box-shadow: var(--ed-shadow);
            overflow: hidden;
        }

        .ed-filters {
            padding: 14px;
            border-bottom: 1px solid var(--ed-border);
            display: grid;
            gap: 10px;
        }

        .ed-search-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 12px;
            align-items: center;
        }

        .ed-result-count {
            color: var(--ed-muted);
            font-size: 13px;
            font-weight: 500;
            white-space: nowrap;
        }

        .ed-search-wrap {
            position: relative;
        }

        .ed-search-wrap > svg {
            position: absolute;
            left: 11px;
            top: 50%;
            transform: translateY(-50%);
            width: 15px;
            height: 15px;
            color: var(--ed-muted);
            pointer-events: none;
        }

        .ed-input,
        .ed-select {
            width: 100%;
            min-height: 36px;
            border: 1px solid var(--ed-border-control);
            border-radius: 6px;
            background: var(--ed-control);
            color: var(--ed-text);
            padding: 8px 10px;
            font: inherit;
            font-size: 13px;
        }

        .ed-search-wrap .ed-input {
            padding-left: 34px;
        }

        .ed-filter-grid {
            display: flex;
            flex-wrap: nowrap;
            gap: 8px;
            align-items: center;
            width: 100%;
            min-width: 0;
            overflow-x: auto;
            padding-bottom: 2px;
            scrollbar-width: thin;
        }

        .ed-filter-grid .ed-select {
            flex: 1 1 0;
            min-width: 118px;
            max-width: none;
        }

        .ed-filter-grid .ed-btn {
            flex: 0 0 auto;
            white-space: nowrap;
        }

        .ed-table-wrap {
            width: 100%;
            max-width: 100%;
            max-height: 560px;
            overflow-x: auto;
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: var(--ed-border-control) var(--ed-surface-soft);
        }

        .ed-table {
            width: 100%;
            min-width: 0;
            table-layout: fixed;
            border-collapse: collapse;
        }

        .ed-col-person { width: 17%; }
        .ed-col-code { width: 11%; }
        .ed-col-dept { width: 10%; }
        .ed-col-role { width: 10%; }
        .ed-col-manager { width: 11%; }
        .ed-col-branch { width: 8%; }
        .ed-col-mode,
        .ed-col-type { width: 8%; }
        .ed-col-status { width: 8%; }
        .ed-col-identity { width: 9%; }
        .ed-col-actions { width: 8%; }

        .ed-table th,
        .ed-table td {
            padding: 10px 8px;
            text-align: left;
            vertical-align: middle;
            border-bottom: 1px solid var(--ed-border);
            font-size: 12.5px;
            overflow: hidden;
        }

        .ed-table th {
            position: sticky;
            top: 0;
            z-index: 2;
            background: var(--ed-surface-soft);
            color: var(--ed-muted);
            font-weight: 600;
            line-height: 1.25;
            white-space: normal;
        }

        .ed-clip {
            display: block;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .ed-table tbody tr {
            background: var(--ed-surface);
            cursor: pointer;
        }

        .ed-table tbody tr:hover,
        .ed-table tbody tr:focus-visible {
            background: var(--ed-surface-soft);
            outline: none;
        }

        .ed-table tbody tr:focus-visible {
            box-shadow: inset 0 0 0 2px var(--ed-primary);
        }

        .ed-person {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
            max-width: 100%;
        }

        .ed-avatar {
            width: 34px;
            height: 34px;
            flex: 0 0 34px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--ed-primary-soft);
            color: var(--ed-primary);
            font-size: 11px;
            font-weight: 600;
        }

        .ed-avatar.is-2 { background: var(--ems-green-soft); color: var(--ems-green); }
        .ed-avatar.is-3 { background: var(--ems-orange-soft); color: var(--ems-orange); }
        .ed-avatar.is-4 { background: var(--ems-blue-soft); color: var(--ems-blue); }
        .ed-avatar.is-5 { background: var(--ems-purple-soft); color: var(--ems-purple); }

        .ed-person-copy {
            min-width: 0;
        }

        .ed-person-copy strong {
            display: block;
            color: var(--ed-text-deep);
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
        }

        .ed-person-copy span {
            display: block;
            margin-top: 2px;
            color: var(--ed-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
        }

        .ed-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            min-height: 24px;
            padding: 3px 8px;
            border-radius: 999px;
            border: 1px solid var(--ed-border);
            background: var(--ed-surface-soft);
            color: var(--ed-muted);
            white-space: nowrap;
            font-size: 11px;
            font-weight: 500;
        }

        .ed-chip svg { width: 12px; height: 12px; }

        .ed-chip.is-success {
            color: var(--ed-success);
            background: var(--ems-green-soft);
            border-color: var(--ems-green-border);
        }

        .ed-chip.is-warning {
            color: var(--ed-warning);
            background: var(--ems-orange-soft);
            border-color: var(--ems-orange-border);
        }

        .ed-chip.is-danger {
            color: var(--ed-danger);
            background: var(--ems-red-soft);
            border-color: var(--ems-red-border);
        }

        .ed-chip.is-info {
            color: var(--ed-info);
            background: var(--ems-blue-soft);
            border-color: var(--ems-blue-border);
        }

        .ed-empty {
            padding: 44px 18px;
            text-align: center;
            color: var(--ed-muted);
        }

        .ed-empty svg {
            width: 26px;
            height: 26px;
            margin-bottom: 10px;
        }

        .ed-empty strong {
            display: block;
            color: var(--ed-text-deep);
            font-weight: 600;
            margin-bottom: 4px;
        }

        .ed-empty-links {
            display: flex;
            justify-content: center;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 12px;
        }

        .ed-empty-links a {
            min-height: 32px;
            padding: 6px 10px;
            border: 1px solid var(--ems-border-control);
            border-radius: 6px;
            background: var(--ems-surface);
            color: var(--ems-text);
            font-size: 12px;
            font-weight: 500;
            text-decoration: none;
        }

        .ed-guide {
            margin: 0 0 12px;
            padding: 10px 12px;
            border: 1px solid var(--ems-border-light);
            border-radius: 8px;
            background: var(--ems-surface-soft);
            color: var(--ems-muted);
            font-size: 12px;
            line-height: 1.5;
        }

        .ed-guide a {
            color: var(--ems-primary);
            font-weight: 600;
        }

        .ed-actions-cell { position: relative; text-align: center; }
        .ed-table th:last-child,
        .ed-table td.ed-actions-cell {
            width: 8%;
            min-width: 84px;
            padding: 10px 12px 10px 8px;
            overflow: visible;
            white-space: nowrap;
            text-align: center;
        }
        .ed-phone-actions { display: none; }
        .ed-desktop-kebab { display: inline-flex; }
        .ed-phone-kebab { display: none; }
        .ed-lifecycle-backdrop {
            position: fixed; inset: 0; background: rgba(16,24,40,.42); z-index: 80;
        }
        .ed-lifecycle-modal {
            position: fixed; left: 50%; top: 50%; transform: translate(-50%,-50%);
            width: min(440px, calc(100vw - 24px)); max-height: calc(100vh - 32px);
            overflow: auto; z-index: 81; background: var(--ed-surface);
            border: 1px solid var(--ed-border-card); border-radius: 10px;
            box-shadow: 0 18px 48px rgba(16,24,40,.18); padding: 18px;
            display: grid; gap: 12px;
        }
        .ed-lifecycle-modal[hidden],
        .ed-lifecycle-backdrop[hidden] {
            display: none !important;
        }
        .ed-lifecycle-modal h3 { margin: 0; font-size: 18px; color: var(--ed-text-deep); }
        .ed-lifecycle-modal p { margin: 0; color: var(--ed-muted); font-size: 13px; line-height: 1.45; }
        .ed-lifecycle-meta { display: grid; gap: 4px; padding: 10px 12px; border-radius: 8px; background: var(--ed-surface-soft); border: 1px solid var(--ed-border); font-size: 12px; }
        .ed-lifecycle-actions { display: flex; justify-content: flex-end; gap: 8px; flex-wrap: wrap; }
        .ed-btn.is-danger { background: var(--ems-red); border-color: var(--ems-red); color: #fff; }
        .ed-btn.is-danger:hover { filter: brightness(.96); }
        textarea.ed-input {
            min-height: 84px;
            padding: 10px 12px;
            resize: vertical;
            line-height: 1.4;
        }

        .ed-kebab {
            width: 32px;
            height: 32px;
            border: 0;
            border-radius: 6px;
            background: transparent;
            color: var(--ed-muted);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .ed-kebab:hover,
        .ed-kebab[aria-expanded="true"] {
            background: var(--ed-control-hover);
            color: var(--ed-text-deep);
        }

        .ed-kebab svg { width: 16px; height: 16px; }

        .ed-row-menu {
            position: fixed;
            z-index: 40;
            display: flex;
            flex-direction: column;
            gap: 2px;
            width: 196px;
            min-width: 196px;
            max-width: min(220px, calc(100vw - 16px));
            padding: 6px;
            border: 1px solid var(--ed-border-card);
            border-radius: 8px;
            background: var(--ed-surface);
            box-shadow: 0 10px 28px rgba(16, 24, 40, .14);
            box-sizing: border-box;
        }

        .ed-row-menu[hidden] { display: none !important; }

        .ed-row-menu button {
            display: block;
            width: 100%;
            border: 0;
            background: transparent;
            color: var(--ed-text);
            border-radius: 6px;
            padding: 8px 10px;
            text-align: left;
            font: inherit;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            white-space: nowrap;
        }

        .ed-row-menu button:hover { background: var(--ed-control-hover); }

        .ed-transfer-status { color: var(--ed-muted); font-size: 12.5px; line-height: 1.5; }
        .ed-transfer-results { max-height: 250px; overflow-y: auto; border: 1px solid var(--ed-border-card); border-radius: 8px; }
        .ed-transfer-result { padding: 8px 10px; border-bottom: 1px solid var(--ed-border); font-size: 12px; }
        .ed-transfer-result:last-child { border-bottom: 0; }
        .ed-transfer-result strong { display: block; color: var(--ed-text-deep); font-weight: 600; }
        .ed-transfer-result span { color: var(--ed-muted); }
        .ed-transfer-row { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
        .ed-transfer-drawer .ed-drawer-foot { justify-content: flex-end; }

        .ed-backdrop {
            position: fixed;
            inset: 0;
            z-index: 9997;
            background: var(--ems-overlay);
        }

        .ed-drawer {
            position: fixed;
            top: 0;
            right: 0;
            bottom: 0;
            z-index: 9998;
            width: min(560px, 100vw);
            background: var(--ed-surface);
            border-left: 1px solid var(--ed-border-card);
            box-shadow: var(--ems-shadow-drawer);
            display: grid;
            grid-template-rows: auto minmax(0, 1fr) auto;
        }

        .ed-drawer[hidden],
        .ed-backdrop[hidden] {
            display: none;
        }

        html.has-employee-drawer {
            overflow: hidden;
        }

        .ed-drawer > form[data-ed-create-form] {
            min-height: 0;
            overflow: hidden;
            display: grid;
            grid-template-rows: minmax(0, 1fr) auto;
        }

        .ed-drawer-body {
            min-height: 0;
            overflow-y: auto;
            overscroll-behavior: contain;
        }

        .ed-drawer-head {
            padding: 16px 18px;
            border-bottom: 1px solid var(--ed-border);
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
        }

        .ed-drawer-head h3 {
            margin: 0;
            color: var(--ed-text-deep);
            font-size: 18px;
            font-weight: 600;
        }

        .ed-drawer-head p {
            margin: 4px 0 0;
            color: var(--ed-muted);
            font-size: 12.5px;
        }

        .ed-drawer-body {
            overflow: auto;
            padding: 16px 18px;
            display: grid;
            align-content: start;
            gap: 14px;
            scrollbar-width: thin;
            scrollbar-color: var(--ed-border-control) var(--ed-surface-soft);
        }

        .ed-section {
            padding: 14px;
            border: 1px solid var(--ed-border-card);
            border-radius: 8px;
            background: var(--ed-surface);
        }

        .ed-section h4 {
            margin: 0 0 10px;
            color: var(--ed-text-deep);
            font-size: 13px;
            font-weight: 600;
        }

        .ed-section-copy {
            margin: -3px 0 11px;
            color: var(--ed-muted);
            font-size: 12px;
            line-height: 1.45;
        }

        .ed-form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .ed-field {
            display: grid;
            gap: 5px;
            min-width: 0;
        }

        .ed-field.is-full {
            grid-column: 1 / -1;
        }

        .ed-field label {
            color: var(--ed-muted);
            font-size: 11.5px;
            font-weight: 500;
        }

        .ed-identity-state {
            margin-top: 10px;
            padding: 9px 10px;
            border: 1px solid var(--ed-border);
            border-radius: 6px;
            color: var(--ed-muted);
            background: var(--ed-surface-soft);
            font-size: 12px;
            line-height: 1.45;
        }

        .ed-identity-state.is-verified {
            color: var(--ed-success);
            background: var(--ems-green-soft);
            border-color: var(--ems-green-border);
        }

        .ed-identity-state.is-error {
            color: var(--ed-danger);
            background: var(--ems-red-soft);
            border-color: var(--ems-red-border);
        }

        .ed-identity-state.is-warning {
            color: var(--ed-warning);
            background: var(--ems-orange-soft);
            border-color: var(--ems-orange-border);
        }

        .ed-drawer-foot {
            padding: 12px 18px;
            border-top: 1px solid var(--ed-border);
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            background: var(--ed-surface);
        }

        .ed-inline-note {
            color: var(--ed-muted);
            font-size: 11.5px;
            line-height: 1.45;
        }

        .ed-check-row {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            margin-top: 10px;
            color: var(--ed-text);
            font-size: 13px;
            line-height: 1.45;
        }

        .ed-check-row input {
            margin-top: 2px;
            accent-color: var(--ed-primary);
        }

        .ed-hidden-row {
            display: none !important;
        }

        @media (max-width: 1100px) {
            .ed-metrics {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .ed-filter-grid .ed-select {
                min-width: 108px;
            }
        }

        @media (max-width: 720px) {
            .ed-header {
                flex-direction: column;
                align-items: stretch;
                min-height: 0;
                padding: 16px;
                gap: 12px;
            }

            .ed-heading-row {
                align-items: flex-start;
            }

            .ed-heading-icon {
                width: 44px;
                height: 44px;
                flex-basis: 44px;
            }

            .ed-heading-icon svg {
                width: 22px;
                height: 22px;
            }

            .ed-heading h1,
            .ed-heading h2 {
                font-size: 22px;
            }

            .ed-header-actions {
                width: 100%;
                justify-content: flex-start;
            }

            .ed-header-actions .ed-btn {
                flex: 1 1 auto;
                min-height: 44px;
            }

            .ed-metrics {
                grid-template-columns: 1fr 1fr;
            }

            .ed-search-row {
                grid-template-columns: 1fr;
            }

            .ed-filter-grid {
                flex-wrap: wrap;
            }

            .ed-filter-grid .ed-select {
                flex: 1 1 calc(50% - 8px);
                min-width: 140px;
            }

            .ed-filter-grid .ed-btn {
                flex: 1 1 100%;
            }

            .ed-form-grid {
                grid-template-columns: 1fr;
            }

            .ed-field.is-full {
                grid-column: auto;
            }
        }

        @media (max-width: 480px) {
            .ed-metrics {
                grid-template-columns: 1fr;
            }

            .ed-filter-grid .ed-select {
                flex: 1 1 100%;
            }

            .ed-drawer {
                width: 100vw;
            }
        }
    </style>

    <div class="ed-shell">
        <header class="ed-header">
            <div class="ed-heading">
                <div class="ed-heading-row">
                    <span class="ed-heading-icon"><i data-lucide="users"></i></span>
                    <div>
                        <div class="ed-eyebrow">Employees / Workforce</div>
                        <h1>Employee Directory</h1>
                        <p>Find employees, review core employment information, and open the employee record.</p>
                    </div>
                </div>
            </div>

            <div class="ed-header-actions">
                <?php if ($canExport): ?>
                    <button type="button" class="ed-btn" data-ed-action="open-export"><i data-lucide="download"></i>Export</button>
                <?php endif; ?>
                <?php if ($canImport): ?>
                    <button type="button" class="ed-btn" data-ed-action="open-import"><i data-lucide="upload"></i>Import</button>
                <?php endif; ?>
                <button type="button" class="ed-btn" data-ed-action="reload">
                    <i data-lucide="refresh-cw"></i>
                    Reload
                </button>
                <?php if ($canCreate): ?>
                    <button type="button" class="ed-btn is-primary" data-ed-action="add">
                        <i data-lucide="plus"></i>
                        Add Employee
                    </button>
                <?php endif; ?>
            </div>
        </header>

        <div class="ed-metrics" aria-label="Employee summary">
            <button type="button" class="ed-metric is-purple is-selected" data-ed-metric="total" aria-pressed="true">
                <span class="ed-metric-main">
                    <span class="ed-metric-icon"><i data-lucide="users"></i></span>
                    <span class="ed-metric-copy">
                        <span class="ed-metric-label">Total Employees</span>
                        <strong><?= $directoryTotal; ?></strong>
                        <small class="<?= $directoryJoinedMonth > 0 ? 'is-up' : ''; ?>">+<?= $directoryJoinedMonth; ?> this month</small>
                    </span>
                </span>
                <span class="ed-spark" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
            </button>
            <button type="button" class="ed-metric is-green" data-ed-metric="active" aria-pressed="false">
                <span class="ed-metric-main">
                    <span class="ed-metric-icon"><i data-lucide="user-check"></i></span>
                    <span class="ed-metric-copy">
                        <span class="ed-metric-label">Active Employees</span>
                        <strong><?= $directoryActive; ?></strong>
                        <small><?= $directoryPercent($directoryActive, $directoryTotal); ?>% of total</small>
                    </span>
                </span>
                <span class="ed-spark" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
            </button>
            <button type="button" class="ed-metric is-amber" data-ed-metric="inactive" aria-pressed="false">
                <span class="ed-metric-main">
                    <span class="ed-metric-icon"><i data-lucide="user-x"></i></span>
                    <span class="ed-metric-copy">
                        <span class="ed-metric-label">Inactive Employees</span>
                        <strong><?= $directoryInactive; ?></strong>
                        <small><?= $directoryPercent($directoryInactive, $directoryTotal); ?>% of total</small>
                    </span>
                </span>
                <span class="ed-spark" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
            </button>
            <button type="button" class="ed-metric is-blue" data-ed-metric="field_wfh" aria-pressed="false">
                <span class="ed-metric-main">
                    <span class="ed-metric-icon"><i data-lucide="map-pinned"></i></span>
                    <span class="ed-metric-copy">
                        <span class="ed-metric-label">Field / WFH</span>
                        <strong><?= $directoryFieldWfh; ?></strong>
                        <small><?= $directoryPercent($directoryFieldWfh, $directoryTotal); ?>% attendance mode</small>
                    </span>
                </span>
                <span class="ed-spark" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
            </button>
        </div>

        <article class="ed-directory-card">
            <div class="ed-filters">
                <div class="ed-search-row">
                    <div class="ed-search-wrap">
                        <i data-lucide="search"></i>
                        <input
                            class="ed-input"
                            type="search"
                            placeholder="Search name, code, email, department, designation, manager, GRID ID or Factor ID..."
                            aria-label="Search employees"
                            autocomplete="off"
                            data-ed-filter="search"
                        >
                    </div>
                    <div class="ed-result-tools"><span class="ed-result-count" data-ed-result-count><?= count($employees); ?> employees</span><button type="button" class="ed-btn ed-phone-filter" data-ed-phone-filter aria-controls="ed-directory-filters" aria-expanded="false"><i data-lucide="sliders-horizontal"></i>Filters <span data-ed-filter-count hidden></span></button></div>
                </div>

                <div class="ed-filter-grid" id="ed-directory-filters">
                    <select class="ed-select" data-ed-filter="branch" aria-label="Branch">
                        <option value="">All branches</option>
                        <?php foreach ($branchOptions as $id => $label): ?>
                            <option value="<?= esc($id); ?>"><?= esc($label); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <select class="ed-select" data-ed-filter="department" aria-label="Department">
                        <option value="">All departments</option>
                        <?php foreach ($departmentOptions as $id => $option): ?>
                            <option value="<?= (int) $id; ?>" data-branch-id="<?= esc((string) $option['branch_id']); ?>"><?= esc($option['label']); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <select class="ed-select" data-ed-filter="designation" aria-label="Designation">
                        <option value="">All designations</option>
                        <?php foreach ($designationOptions as $id => $option): ?>
                            <option value="<?= (int) $id; ?>" data-department-id="<?= (int) $option['department_id']; ?>"><?= esc($option['label']); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <select class="ed-select" data-ed-filter="status" aria-label="Employment status">
                        <option value="">All statuses</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="blocked">Blocked</option>
                        <option value="resigned">Resigned</option>
                        <option value="terminated">Terminated</option>
                        <option value="retired">Retired</option>
                    </select>

                    <select class="ed-select" data-ed-filter="work_mode" aria-label="Attendance work mode">
                        <option value="">All work modes</option>
                        <option value="office">Office / On-site</option>
                        <option value="wfh">Work From Home</option>
                        <option value="field">Field</option>
                        <option value="hybrid">Hybrid</option>
                        <option value="field_wfh">Field / WFH / Hybrid</option>
                    </select>

                    <select class="ed-select" data-ed-filter="identity" aria-label="Identity">
                        <option value="">All identities</option>
                        <option value="verified">Verified</option>
                        <option value="not_linked">Not linked</option>
                    </select>

                    <button type="button" class="ed-btn" data-ed-action="clear-filters">
                        <i data-lucide="rotate-ccw"></i>
                        Clear
                    </button>
                </div>
            </div>

            <div class="ed-table-wrap">
                <table class="ed-table">
                    <colgroup>
                        <col class="ed-col-person">
                        <col class="ed-col-code">
                        <col class="ed-col-dept">
                        <col class="ed-col-role">
                        <col class="ed-col-manager">
                        <col class="ed-col-branch">
                        <col class="ed-col-mode">
                        <col class="ed-col-status">
                        <col class="ed-col-identity">
                        <col class="ed-col-actions">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Code</th>
                            <th>Department</th>
                            <th>Designation</th>
                            <th>Reporting Manager</th>
                            <th>Branch</th>
                            <th>Work Mode</th>
                            <th>Status</th>
                            <th>Identity</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody data-ed-rows>
                        <?php foreach ($employees as $employee): ?>
                            <?php
                                $employeeId = (int) ($employee['employee_id'] ?? 0);
                                $name = trim((string) ($employee['display_name'] ?? $employee['name'] ?? 'Employee'));
                                $identity = (string) ($employee['identity_status'] ?? 'not_linked');
                                $identityVerified = ($identity === 'linked' || $identity === 'verified');
                                $status = strtolower((string) ($employee['status'] ?? ''));
                                $managerName = trim((string) ($employee['reporting_manager_name'] ?? ''));
                                $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($employee['factor_branch_id'] ?? ($employee['branch_id'] ?? ''));
                                $branchName = trim((string) ($employee['branch_name'] ?? ''));
                                $workMode = strtolower(trim((string) ($employee['attendance_work_mode'] ?? 'office')));
                                if ($workMode === '') {
                                    $workMode = 'office';
                                }
                                $workModeLabel = trim((string) ($employee['attendance_work_mode_label'] ?? ''));
                                if ($workModeLabel === '') {
                                    $workModeLabel = hrms_directory_label($workMode === 'wfh' ? 'work_from_home' : $workMode);
                                }
                                $gridId = $canViewIdentity ? trim((string) ($employee['grid_id'] ?? '')) : '';
                                $factorUserId = $canViewIdentity ? (int) ($employee['factor_user_id'] ?? 0) : 0;
                                $assignedBranchIds = isset($employee['assigned_branch_ids']) && is_array($employee['assigned_branch_ids'])
                                    ? $employee['assigned_branch_ids']
                                    : array($branchId);
                                $assignedBranchCsv = implode(',', array_values(array_filter(array_map(static function ($id) {
                                    return \App\Services\HRMS\Authorization\FactorBranchId::normalize($id);
                                }, $assignedBranchIds))));
                                $searchBlob = strtolower(trim(
                                    $name . ' ' .
                                    (string) ($employee['employee_code'] ?? '') . ' ' .
                                    (string) ($employee['work_email'] ?? '') . ' ' .
                                    (string) ($employee['department_name'] ?? '') . ' ' .
                                    (string) ($employee['designation_name'] ?? '') . ' ' .
                                    $managerName . ' ' .
                                    $branchName . ' ' .
                                    $workModeLabel . ' ' .
                                    ($gridId !== '' ? $gridId . ' ' : '') .
                                    ($factorUserId > 0 ? (string) $factorUserId : '')
                                ));
                            ?>
                            <tr
                                data-ed-row
                                data-employee-id="<?= $employeeId; ?>"
                                data-employee-name="<?= esc($name); ?>"
                                data-employee-code="<?= esc((string) ($employee['employee_code'] ?? '')); ?>"
                                tabindex="0"
                                data-search="<?= esc($searchBlob); ?>"
                                data-branch="<?= esc($branchId); ?>"
                                data-assigned-branches="<?= esc($assignedBranchCsv !== '' ? $assignedBranchCsv : $branchId); ?>"
                                data-department="<?= (int) ($employee['department_id'] ?? 0); ?>"
                                data-designation="<?= (int) ($employee['designation_id'] ?? 0); ?>"
                                data-employment="<?= esc((string) ($employee['employment_type'] ?? '')); ?>"
                                data-status="<?= esc($status); ?>"
                                data-work-mode="<?= esc($workMode); ?>"
                                data-identity="<?= esc($identityVerified ? 'verified' : ($identity !== '' ? $identity : 'not_linked')); ?>"
                            >
                                <td>
                                    <div class="ed-person">
                                        <span class="ed-avatar is-<?= (($employeeId % 5) + 1); ?>"><?= esc(hrms_directory_initials($name)); ?></span>
                                        <span class="ed-person-copy">
                                            <strong><?= esc($name); ?></strong>
                                            <span><?= esc((string) ($employee['work_email'] ?? 'No work email')); ?></span>
                                        </span>
                                    </div>
                                </td>
                                <?php $employeeCode = (string) ($employee['employee_code'] ?? ''); ?>
                                <?php $departmentName = (string) ($employee['department_name'] ?? ''); ?>
                                <?php $designationName = (string) ($employee['designation_name'] ?? ''); ?>
                                <td><span class="ed-clip" title="<?= esc($employeeCode !== '' ? $employeeCode : '—'); ?>"><?= esc($employeeCode !== '' ? $employeeCode : '—'); ?></span></td>
                                <td><span class="ed-clip" title="<?= esc($departmentName !== '' ? $departmentName : 'Not assigned'); ?>"><?= esc($departmentName !== '' ? $departmentName : 'Not assigned'); ?></span></td>
                                <td><span class="ed-clip" title="<?= esc($designationName !== '' ? $designationName : 'Not assigned'); ?>"><?= esc($designationName !== '' ? $designationName : 'Not assigned'); ?></span></td>
                                <td><span class="ed-clip" title="<?= esc($managerName !== '' ? $managerName : '—'); ?>"><?= esc($managerName !== '' ? $managerName : '—'); ?></span></td>
                                <td><span class="ed-clip" title="<?= esc($branchName !== '' ? $branchName : 'Not assigned'); ?>"><?= esc($branchName !== '' ? $branchName : 'Not assigned'); ?></span></td>
                                <td><span class="ed-chip <?= $workMode === 'office' ? '' : 'is-info'; ?>"><?= esc($workModeLabel); ?></span></td>
                                <td>
                                    <span class="ed-chip <?= $status === 'active' ? 'is-success' : ($status === 'blocked' || $status === 'terminated' ? 'is-danger' : 'is-warning'); ?>">
                                        <?= esc(hrms_directory_label($status)); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($canViewIdentity): ?>
                                        <?php if ($identityVerified): ?>
                                            <span class="ed-chip is-success"><i data-lucide="badge-check"></i>Verified</span>
                                        <?php elseif ($identity === '' || $identity === 'not_linked'): ?>
                                            <span class="ed-chip is-warning"><i data-lucide="link-2-off"></i>Not linked</span>
                                        <?php else: ?>
                                            <span class="ed-chip is-warning"><i data-lucide="link-2-off"></i><?= esc(hrms_directory_label($identity)); ?></span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="ed-clip">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="ed-actions-cell">
                                    <div class="ed-phone-actions">
                                        <button type="button" class="ed-btn ed-phone-open" data-ed-action="view" data-employee-id="<?= $employeeId; ?>">View Profile <i data-lucide="chevron-right"></i></button>
                                        <button type="button" class="ed-kebab ed-phone-kebab" data-ed-row-menu aria-label="Actions for <?= esc($name); ?>" aria-expanded="false" aria-haspopup="menu">
                                            <i data-lucide="ellipsis"></i>
                                        </button>
                                    </div>
                                    <button type="button" class="ed-kebab ed-desktop-kebab" data-ed-row-menu aria-label="Actions for <?= esc($name); ?>" aria-expanded="false" aria-haspopup="menu">
                                        <i data-lucide="ellipsis"></i>
                                    </button>
                                    <div class="ed-row-menu" role="menu" hidden>
                                        <button type="button" role="menuitem" data-ed-action="view" data-employee-id="<?= $employeeId; ?>">Open Profile</button>
                                        <?php if ($canEdit): ?>
                                            <button type="button" role="menuitem" data-ed-action="edit" data-employee-id="<?= $employeeId; ?>">Edit Employee</button>
                                        <?php endif; ?>
                                        <button type="button" role="menuitem" data-ed-action="attendance-setup" data-employee-id="<?= $employeeId; ?>">Attendance Setup</button>
                                        <?php if ($canDeactivate && $status === 'active'): ?>
                                            <button type="button" role="menuitem" data-ed-action="make-inactive" data-employee-id="<?= $employeeId; ?>">Make Inactive</button>
                                        <?php endif; ?>
                                        <?php if ($canLifecycle && in_array($status, array('inactive', 'blocked'), true)): ?>
                                            <button type="button" role="menuitem" data-ed-action="reactivate" data-employee-id="<?= $employeeId; ?>">Reactivate</button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <?php
                $directoryHasEmployees = !empty($employees);
                $directoryMissingDepartments = count($departmentOptions) === 0;
                $directoryMissingDesignations = count($designationOptions) === 0;
                ?>
                <div class="ed-empty" data-ed-empty <?= $directoryHasEmployees ? 'hidden' : ''; ?>>
                    <div data-ed-empty-company <?= $directoryHasEmployees ? 'hidden' : ''; ?>>
                        <i data-lucide="users"></i>
                        <strong>No employees yet</strong>
                        <span>This company does not have any employee records.</span>
                        <?php if ($directoryMissingDepartments || $directoryMissingDesignations): ?>
                            <span>Create <?= $directoryMissingDepartments ? 'a department' : ''; ?><?= ($directoryMissingDepartments && $directoryMissingDesignations) ? ' and ' : ''; ?><?= $directoryMissingDesignations ? 'a designation' : ''; ?> before adding an employee. The directory stays available either way.</span>
                            <div class="ed-empty-links">
                                <?php if ($directoryMissingDepartments): ?><a href="#departments" data-route="departments">Open Departments</a><?php endif; ?>
                                <?php if ($directoryMissingDesignations): ?><a href="#designations" data-route="designations">Open Designations</a><?php endif; ?>
                            </div>
                        <?php else: ?>
                            <span>Departments and designations are ready. Use Add Employee when you want to create the first record.</span>
                        <?php endif; ?>
                    </div>
                    <div data-ed-empty-filter <?= $directoryHasEmployees ? '' : 'hidden'; ?>>
                        <strong>No employees match these filters</strong>
                        <span>Clear a filter to see the directory again.</span>
                    </div>
                </div>
            </div>
        </article>
    </div>

    <?php if ($canImport || $canExport): ?>
        <div class="ed-backdrop" data-ed-transfer-backdrop hidden></div>
        <aside class="ed-drawer ed-transfer-drawer" data-ed-transfer-drawer hidden aria-label="Employee import and export">
            <div class="ed-drawer-head">
                <div><h3 data-ed-transfer-title>Employee Transfer</h3><p>Use the Employee Master record; no digital identity is required.</p></div>
                <button type="button" class="ed-btn" data-ed-action="close-transfer" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="ed-drawer-body">
                <?php if ($canImport): ?>
                    <section class="ed-section" data-ed-import-section hidden>
                        <h4>Import employees</h4>
                        <p class="ed-section-copy">Preview and validate a CSV or XLSX file, then confirm valid rows. Identity and HRMS access remain off.</p>
                        <div class="ed-field"><label for="ed-import-file">Employee file (max 5 MB, 5,000 rows)</label>
                            <input class="ed-input" id="ed-import-file" type="file" accept=".csv,.xlsx" data-ed-import-file></div>
                        <div class="ed-transfer-row">
                            <button type="button" class="ed-btn" data-ed-action="template">Download Template</button>
                            <button type="button" class="ed-btn" data-ed-action="preview-import">Preview File</button>
                        </div>
                        <p class="ed-transfer-status" data-ed-import-status role="status">Choose a file to preview.</p>
                        <div class="ed-transfer-results" data-ed-import-results hidden></div>
                        <div class="ed-transfer-row">
                            <button type="button" class="ed-btn is-primary" data-ed-action="confirm-import" disabled>Confirm Valid Rows</button>
                            <button type="button" class="ed-btn" data-ed-action="download-import-errors" hidden>Download Errors</button>
                        </div>
                    </section>
                    <section class="ed-section" data-ed-import-history-section hidden>
                        <h4>Recent imports</h4>
                        <div class="ed-transfer-results" data-ed-import-history></div>
                    </section>
                <?php endif; ?>
                <?php if ($canExport): ?>
                    <section class="ed-section" data-ed-export-section hidden>
                        <h4>Export employees</h4>
                        <p class="ed-section-copy">Downloads a CSV of permitted Employee Master fields. Bank accounts, IDs, salary and documents are excluded.</p>
                        <div class="ed-field"><label for="ed-export-scope">Scope</label>
                            <select class="ed-select" id="ed-export-scope" data-ed-export-scope>
                                <option value="filtered">Current filters</option>
                                <option value="active">All active employees</option>
                                <option value="all">All employees</option>
                            </select></div>
                        <div class="ed-transfer-row"><button type="button" class="ed-btn is-primary" data-ed-action="download-export">Download CSV</button></div>
                        <p class="ed-transfer-status" data-ed-export-status role="status"></p>
                    </section>
                <?php endif; ?>
            </div>
            <div class="ed-drawer-foot"><button type="button" class="ed-btn" data-ed-action="close-transfer">Close</button></div>
        </aside>
    <?php endif; ?>

    <div class="ed-lifecycle-backdrop" data-ed-lifecycle-backdrop hidden></div>
    <div class="ed-lifecycle-modal" data-ed-lifecycle-modal hidden role="dialog" aria-modal="true" aria-labelledby="ed-lifecycle-title">
        <h3 id="ed-lifecycle-title" data-ed-lifecycle-title>Change employment status</h3>
        <div class="ed-lifecycle-meta">
            <strong data-ed-lifecycle-employee>—</strong>
            <span>Current status: <b data-ed-lifecycle-current>—</b></span>
            <span>New status: <b data-ed-lifecycle-next>—</b></span>
        </div>
        <p data-ed-lifecycle-copy>This updates HRMS employment status only. Factor identity and other application grants are not deleted.</p>
        <div class="ed-field is-full">
            <label for="ed-lifecycle-reason">Reason <span class="ed-inline-note">(required)</span></label>
            <textarea class="ed-input" id="ed-lifecycle-reason" data-ed-lifecycle-reason rows="3" maxlength="500" placeholder="Describe why this employment status is changing"></textarea>
        </div>
        <div class="ed-lifecycle-actions">
            <button type="button" class="ed-btn" data-ed-action="close-lifecycle">Cancel</button>
            <button type="button" class="ed-btn is-danger" data-ed-action="confirm-lifecycle">Confirm</button>
        </div>
    </div>

    <?php if ($canCreate): ?>
        <div class="ed-backdrop" data-ed-backdrop hidden></div>

        <aside class="ed-drawer" data-ed-drawer hidden aria-label="Add employee">
            <div class="ed-drawer-head">
                <div>
                    <h3>Add Employee</h3>
                    <p>Create the employment record first. eFactor identity and HRMS access are optional.</p>
                </div>
                <button type="button" class="ed-btn" data-ed-action="close-add" aria-label="Close">
                    <i data-lucide="x"></i>
                </button>
            </div>

            <form data-ed-create-form>
                <div class="ed-drawer-body">
                    <section class="ed-section">
                        <h4>1. Personal Information</h4>
                        <div class="ed-form-grid">
                            <div class="ed-field">
                                <label>First Name</label>
                                <input class="ed-input" type="text" name="first_name" required>
                            </div>
                            <div class="ed-field">
                                <label>Last Name</label>
                                <input class="ed-input" type="text" name="last_name">
                            </div>
                            <div class="ed-field">
                                <label>Work Email</label>
                                <input class="ed-input" type="email" name="work_email">
                            </div>
                            <div class="ed-field">
                                <label>Mobile</label>
                                <input class="ed-input" type="text" name="mobile">
                            </div>
                            <div class="ed-field">
                                <label>Employee Code</label>
                                <input class="ed-input" type="text" name="employee_code" placeholder="Auto if blank">
                            </div>
                            <div class="ed-field">
                                <label>Joining Date</label>
                                <input class="ed-input" type="date" name="joining_date" required>
                            </div>
                        </div>
                    </section>

                    <section class="ed-section">
                        <h4>2. Employment Details</h4>
                        <?php if (count($departmentOptions) === 0 || count($designationOptions) === 0 || count($branchOptions) === 0): ?>
                            <p class="ed-guide">
                                <?php if (count($branchOptions) === 0): ?>No authorized branch is available for your role. <?php endif; ?>
                                <?php if (count($departmentOptions) === 0): ?>Add a department in <a href="#departments" data-route="departments">Departments</a>. <?php endif; ?>
                                <?php if (count($designationOptions) === 0): ?>Add a designation in <a href="#designations" data-route="designations">Designations</a>. <?php endif; ?>
                            </p>
                        <?php endif; ?>
                        <div class="ed-form-grid">
                            <?php if ($canSelectEmployeeBranch): ?>
                                <div class="ed-field">
                                    <label>Primary Branch</label>
                                    <select class="ed-select" name="branch_id" data-ed-create-branch data-default-branch="<?= esc($assignmentDefaultBranchId); ?>" required>
                                        <option value="">Select branch</option>
                                        <?php foreach ($branchOptions as $id => $label): ?>
                                            <option value="<?= esc($id); ?>" <?= $id === $assignmentDefaultBranchId ? 'selected' : ''; ?>><?= esc($label); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            <?php else: ?>
                                <input type="hidden" name="branch_id" value="<?= esc($assignmentDefaultBranchId); ?>" data-ed-create-branch data-default-branch="<?= esc($assignmentDefaultBranchId); ?>">
                            <?php endif; ?>

                            <div class="ed-field">
                                <label>Department</label>
                                <select class="ed-select" name="department_id" data-ed-create-department required>
                                    <option value="">Select department</option>
                                    <?php foreach ($departmentOptions as $id => $option): ?>
                                        <option value="<?= (int) $id; ?>" data-branch-id="<?= esc((string) $option['branch_id']); ?>">
                                            <?= esc($option['label']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="ed-field">
                                <label>Designation</label>
                                <select class="ed-select" name="designation_id" data-ed-create-designation required>
                                    <option value="">Select designation</option>
                                    <?php foreach ($designationOptions as $id => $option): ?>
                                        <option value="<?= (int) $id; ?>" data-department-id="<?= (int) $option['department_id']; ?>">
                                            <?= esc($option['label']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="ed-field">
                                <label>Employment Type</label>
                                <select class="ed-select" name="employment_type" required>
                                    <option value="full_time">Full Time</option>
                                    <option value="part_time">Part Time</option>
                                    <option value="contract">Contract</option>
                                    <option value="intern">Intern</option>
                                    <option value="consultant">Consultant</option>
                                </select>
                            </div>

                            <div class="ed-field">
                                <label>Status</label>
                                <select class="ed-select" name="status">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>

                            <div class="ed-field">
                                <label>Reporting Manager <span class="ed-inline-note">(optional)</span></label>
                                <select class="ed-select" name="reporting_manager_id">
                                    <option value="">No reporting manager</option>
                                    <?php foreach ($managerOptions as $id => $label): ?>
                                        <option value="<?= (int) $id; ?>"><?= esc($label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </section>

                    <section class="ed-section">
                        <h4>3. Attendance Configuration</h4>
                        <p class="ed-section-copy">New employees default to Office / On-site attendance through the company Attendance Rules. After creation, open the employee record → Employment → Attendance &amp; Work Schedule to change Work From Home, Field, or Hybrid mode, shift and related proof settings. Temporary WFH continues to use approved WFH requests without permanently changing the employee mode.</p>
                    </section>

                    <section class="ed-section">
                        <h4>4. eFactor Identity <span class="ed-inline-note">(optional)</span></h4>
                        <p class="ed-section-copy">Employment is valid without a login. Identity and application access can be added now or later.</p>
                        <div class="ed-field">
                            <label>Access setup</label>
                            <select class="ed-select" name="digital_access_mode" data-ed-digital-mode>
                                <option value="none">No HRMS Login</option>
                                <option value="link">Link Existing E-Factor Account</option>
                                <option value="invite">Send Registration Invitation</option>
                            </select>
                        </div>
                        <p class="ed-section-copy" data-ed-invite-note hidden>Invitation needs a saved work email and mobile number. The employee can register using the <a href="https://play.google.com/store/apps/details?id=tech.efactor.ioe&amp;hl=en_IN" target="_blank" rel="noopener noreferrer">eFactor app on Google Play</a>. Their account will need HR verification before access is enabled.</p>
                        <div data-ed-link-fields hidden>
                        <div class="ed-form-grid">
                            <div class="ed-field">
                                <label>eFactor User ID <span class="ed-inline-note">(optional)</span></label>
                                <input class="ed-input" type="number" min="1" name="factor_user_id" placeholder="Optional">
                            </div>
                            <div class="ed-field">
                                <label>eFactor Email <span class="ed-inline-note">(optional)</span></label>
                                <input class="ed-input" type="email" name="efactor_email" placeholder="Optional">
                            </div>
                            <div class="ed-field is-full">
                                <label>eFactor Mobile <span class="ed-inline-note">(optional)</span></label>
                                <input class="ed-input" type="text" name="efactor_mobile" placeholder="Optional">
                            </div>
                        </div>
                        <div class="ed-header-actions">
                            <button type="button" class="ed-btn" data-ed-action="verify-identity">
                                <i data-lucide="shield-check"></i>Verify Identity
                            </button>
                        </div>
                        <div class="ed-identity-state is-warning" data-ed-identity-state>
                            Identity: Not Linked. HRMS Access: No Access.
                        </div>
                        <label class="ed-check-row"><input type="checkbox" name="enable_hrms_access" value="1"> Enable Employee Self-Service after the identity is verified</label>
                        </div>
                        <p class="ed-section-copy" data-ed-invite-note hidden>The saved work email and mobile number will be used for the registration invitation. HRMS access remains disabled until the new identity is verified and linked.</p>
                    </section>

                    <p class="ed-inline-note">
                        Bank, payroll, documents and HRMS access are additional setup. They are not required for a valid Employee Master record.
                    </p>
                </div>

                <div class="ed-drawer-foot">
                    <button type="button" class="ed-btn" data-ed-action="close-add">Cancel</button>
                    <button type="submit" class="ed-btn is-primary" data-ed-save>
                        <i data-lucide="user-plus"></i>
                        Create Employee
                    </button>
                    <input type="hidden" name="create_request_id" data-ed-create-request value="">
                </div>
            </form>
        </aside>
    <?php endif; ?>


    <style>
      /* Phone-only employee directory. Reuse the existing server-rendered records. */
      .ems-directory-v1 .ed-phone-filter, .ems-directory-v1 .ed-phone-open {display:none;}
      html.hrms-phone-view .ems-directory-v1 {padding:8px;gap:8px;}
html.hrms-phone-view .ems-directory-v1 .ed-shell {gap:8px;}
html.hrms-phone-view .ems-directory-v1 .ed-header {display:grid;grid-template-columns:minmax(0,1fr);gap:12px;padding:16px;min-height:0;border:1px solid var(--ed-border-card);border-radius:10px;background:var(--ed-surface);box-shadow:var(--ed-shadow);}
html.hrms-phone-view .ems-directory-v1 .ed-heading-row {gap:12px;align-items:flex-start;}
html.hrms-phone-view .ems-directory-v1 .ed-heading-icon {width:44px;height:44px;flex-basis:44px;border-radius:10px;}
html.hrms-phone-view .ems-directory-v1 .ed-heading-icon svg {width:22px;height:22px;}
html.hrms-phone-view .ems-directory-v1 .ed-eyebrow {font-size:9.5px;margin-bottom:3px;}
html.hrms-phone-view .ems-directory-v1 .ed-heading h1,html.hrms-phone-view .ems-directory-v1 .ed-heading h2 {font-size:22px;line-height:1.15;}
html.hrms-phone-view .ems-directory-v1 .ed-heading p {font-size:12px;line-height:1.4;margin-top:5px;}
html.hrms-phone-view .ems-directory-v1 .ed-header-actions {display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;width:100%;}
html.hrms-phone-view .ems-directory-v1 .ed-header-actions .ed-btn {min-width:0;min-height:44px;padding:0 10px;font-size:12px;}
html.hrms-phone-view .ems-directory-v1 .ed-header-actions .ed-btn.is-primary {grid-column:1/-1;grid-row:1;}
html.hrms-phone-view .ems-directory-v1 .ed-metrics {grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;}
html.hrms-phone-view .ems-directory-v1 .ed-metric {height:auto;min-height:78px;padding:12px;gap:10px;grid-template-columns:36px minmax(0,1fr) auto;align-items:center;}
html.hrms-phone-view .ems-directory-v1 .ed-metric-icon {width:36px;height:36px;border-radius:10px;}
html.hrms-phone-view .ems-directory-v1 .ed-metric-icon svg {width:18px;height:18px;}
html.hrms-phone-view .ems-directory-v1 .ed-metric-copy {min-width:0;}
html.hrms-phone-view .ems-directory-v1 .ed-metric-label {font-size:10.5px;line-height:1.3;white-space:normal;}
html.hrms-phone-view .ems-directory-v1 .ed-metric strong {font-size:22px;line-height:1;}
html.hrms-phone-view .ems-directory-v1 .ed-metric small {font-size:9.5px;line-height:1.3;white-space:normal;}
html.hrms-phone-view .ems-directory-v1 .ed-spark {height:32px;}
html.hrms-phone-view .ems-directory-v1 .ed-spark i {width:4px;}
html.hrms-phone-view .ems-directory-v1 .ed-directory-card {overflow:visible;box-shadow:none;background:transparent;border:0;}
html.hrms-phone-view .ems-directory-v1 .ed-filters {padding:10px;gap:8px;background:var(--ed-surface);border:1px solid var(--ed-border-card);border-radius:8px;}
html.hrms-phone-view .ems-directory-v1 .ed-search-row {grid-template-columns:minmax(0,1fr);gap:6px;}
html.hrms-phone-view .ems-directory-v1 .ed-result-tools {display:flex;justify-content:space-between;align-items:center;gap:8px;}
html.hrms-phone-view .ems-directory-v1 .ed-phone-filter {display:inline-flex;min-height:42px;}
html.hrms-phone-view .ems-directory-v1 .ed-filter-grid {display:none;flex-wrap:wrap;gap:6px;}
html.hrms-phone-view .ems-directory-v1 .ed-filter-grid .ed-select {flex:1 1 calc(50% - 6px);min-width:0;}
html.hrms-phone-view .ems-directory-v1 .ed-filter-grid .ed-btn {flex:1 1 100%;min-height:42px;}
html.hrms-phone-view .ems-directory-v1 .ed-input,html.hrms-phone-view .ems-directory-v1 .ed-select {min-height:44px;min-width:0;font-size:16px;}
html.hrms-phone-view .ems-directory-v1 .ed-table-wrap {max-height:none;overflow:visible;padding:8px 0 0;}
html.hrms-phone-view .ems-directory-v1 .ed-table,html.hrms-phone-view .ems-directory-v1 .ed-table tbody {display:block;width:100%;min-width:0;}
html.hrms-phone-view .ems-directory-v1 .ed-table colgroup,html.hrms-phone-view .ems-directory-v1 .ed-table thead {display:none;}
html.hrms-phone-view .ems-directory-v1 .ed-table tbody {display:grid;gap:8px;}
html.hrms-phone-view .ems-directory-v1 .ed-table tbody tr {display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px 10px;padding:12px;border:1px solid var(--ed-border-card);border-radius:8px;min-width:0;}
html.hrms-phone-view .ems-directory-v1 .ed-table td {padding:0;border:0;overflow:visible;min-width:0;line-height:1.35;font-size:12px;}
html.hrms-phone-view .ems-directory-v1 .ed-table td:first-child {grid-column:1/-1;padding-bottom:9px;border-bottom:1px solid var(--ed-border);}
html.hrms-phone-view .ems-directory-v1 .ed-person {gap:9px;}
html.hrms-phone-view .ems-directory-v1 .ed-avatar {width:38px;height:38px;flex-basis:38px;}
html.hrms-phone-view .ems-directory-v1 .ed-person-copy strong {font-size:15px;white-space:normal;overflow-wrap:anywhere;}
html.hrms-phone-view .ems-directory-v1 .ed-person-copy span {white-space:normal;overflow-wrap:anywhere;font-size:11px;}
html.hrms-phone-view .ems-directory-v1 .ed-clip {white-space:normal;overflow:visible;overflow-wrap:anywhere;}
html.hrms-phone-view .ems-directory-v1 .ed-table td:nth-child(2)::before,html.hrms-phone-view .ems-directory-v1 .ed-table td:nth-child(3)::before,html.hrms-phone-view .ems-directory-v1 .ed-table td:nth-child(4)::before,html.hrms-phone-view .ems-directory-v1 .ed-table td:nth-child(5)::before,html.hrms-phone-view .ems-directory-v1 .ed-table td:nth-child(6)::before,html.hrms-phone-view .ems-directory-v1 .ed-table td:nth-child(7)::before {display:block;color:var(--ed-muted);font-size:10px;font-weight:500;margin-bottom:2px;}
html.hrms-phone-view .ems-directory-v1 .ed-table td:nth-child(2)::before {content:'Employee code';}
html.hrms-phone-view .ems-directory-v1 .ed-table td:nth-child(3)::before {content:'Department';}
html.hrms-phone-view .ems-directory-v1 .ed-table td:nth-child(4)::before {content:'Designation';}
html.hrms-phone-view .ems-directory-v1 .ed-table td:nth-child(5)::before {content:'Reporting manager';}
html.hrms-phone-view .ems-directory-v1 .ed-table td:nth-child(6)::before {content:'Branch';}
html.hrms-phone-view .ems-directory-v1 .ed-table td:nth-child(7)::before {content:'Work mode';}
html.hrms-phone-view .ems-directory-v1 .ed-table td:nth-child(8),html.hrms-phone-view .ems-directory-v1 .ed-table td:nth-child(9) {align-self:center;}
html.hrms-phone-view .ems-directory-v1 .ed-chip {white-space:normal;max-width:100%;border-radius:5px;}
html.hrms-phone-view .ems-directory-v1 .ed-table td.ed-actions-cell {grid-column:1/-1;width:100%;min-width:0;padding:7px 0 0;border-top:1px solid var(--ed-border);text-align:left;position:relative;}
html.hrms-phone-view .ems-directory-v1 .ed-phone-actions {display:flex;align-items:center;gap:8px;width:100%;}
html.hrms-phone-view .ems-directory-v1 .ed-phone-open {display:flex;flex:1 1 auto;justify-content:space-between;min-height:44px;color:var(--ed-primary);}
html.hrms-phone-view .ems-directory-v1 .ed-desktop-kebab {display:none;}
html.hrms-phone-view .ems-directory-v1 .ed-phone-kebab {display:inline-flex;width:44px;height:44px;border:1px solid var(--ed-border-control);border-radius:8px;background:var(--ed-control);color:var(--ed-text);}
html.hrms-phone-view .ems-directory-v1 .ed-row-menu {width:210px;min-width:210px;max-width:calc(100vw - 16px);z-index:50;}
html.hrms-phone-view .ems-directory-v1 .ed-empty {padding:22px 12px;border:1px solid var(--ed-border-card);border-radius:8px;background:var(--ed-surface);}
html.hrms-phone-view .ems-directory-v1 .ed-lifecycle-modal {top:auto;bottom:0;left:0;right:0;transform:none;width:100%;max-width:none;border-radius:14px 14px 0 0;padding:16px 16px calc(16px + env(safe-area-inset-bottom,0px));}
html.hrms-phone-view .ems-directory-v1 .ed-lifecycle-actions .ed-btn {flex:1 1 0;min-height:44px;}
html.hrms-phone-view .ems-directory-v1 .ed-drawer {width:100%;max-width:100%;border-left:0;grid-template-rows:auto minmax(0,1fr);padding:var(--hrms-safe-top,0px) var(--hrms-safe-right,0px) var(--hrms-safe-bottom,0px) var(--hrms-safe-left,0px);}
html.hrms-phone-view .ems-directory-v1 .ed-transfer-drawer {grid-template-rows:auto minmax(0,1fr) auto;}
html.hrms-phone-view .ems-directory-v1 .ed-drawer-head,html.hrms-phone-view .ems-directory-v1 .ed-drawer-body,html.hrms-phone-view .ems-directory-v1 .ed-drawer-foot {padding:10px;gap:8px;}
html.hrms-phone-view .ems-directory-v1 .ed-drawer-foot .ed-btn {flex:1 1 0;min-height:44px;white-space:normal;}
html.hrms-phone-view .ems-directory-v1 .ed-form-grid {grid-template-columns:minmax(0,1fr);}
html.hrms-phone-view .ems-directory-v1 .ed-section {padding:12px;min-width:0;}
html.hrms-phone-view .ems-directory-v1 .ed-transfer-row .ed-btn {flex:1 1 110px;min-height:42px;}
html.hrms-phone-view .ems-directory-v1.ed-phone-filters-open .ed-filter-grid {display:grid;}
@media(max-width:360px){html.hrms-phone-view .ems-directory-v1 .ed-filter-grid {grid-template-columns:minmax(0,1fr);}}

    </style>
    <script>
        (function () {
            "use strict";

            var root = document.querySelector("[data-employee-directory-v1]");
            if (!root || root.dataset.bound === "1") return;
            root.dataset.bound = "1";

            var rows = Array.prototype.slice.call(root.querySelectorAll("[data-ed-row]"));
            var empty = root.querySelector("[data-ed-empty]");
            var resultCount = root.querySelector("[data-ed-result-count]");
            var filters = {
                search: root.querySelector('[data-ed-filter="search"]'),
                branch: root.querySelector('[data-ed-filter="branch"]'),
                department: root.querySelector('[data-ed-filter="department"]'),
                designation: root.querySelector('[data-ed-filter="designation"]'),
                status: root.querySelector('[data-ed-filter="status"]'),
                work_mode: root.querySelector('[data-ed-filter="work_mode"]'),
                identity: root.querySelector('[data-ed-filter="identity"]')
            };
            var metricButtons = Array.prototype.slice.call(root.querySelectorAll("[data-ed-metric]"));
            var activeMetric = "total";
            var lifecycleModal = root.querySelector("[data-ed-lifecycle-modal]");
            var lifecycleBackdrop = root.querySelector("[data-ed-lifecycle-backdrop]");
            var lifecyclePending = null;
            var lifecycleInFlight = false;
            if (lifecycleModal) lifecycleModal.hidden = true;
            if (lifecycleBackdrop) lifecycleBackdrop.hidden = true;

            var phoneFilter = root.querySelector('[data-ed-phone-filter]');
            var phoneFilterCount = root.querySelector('[data-ed-filter-count]');
            if (phoneFilter) phoneFilter.addEventListener('click', function () {
                var open = phoneFilter.getAttribute('aria-expanded') !== 'true';
                phoneFilter.setAttribute('aria-expanded', open ? 'true' : 'false');
                root.classList.toggle('ed-phone-filters-open', open);
            });
            var drawer = root.querySelector("[data-ed-drawer]");
            var backdrop = root.querySelector("[data-ed-backdrop]");
            var form = root.querySelector("[data-ed-create-form]");
            var identityState = root.querySelector("[data-ed-identity-state]");
            var saveButton = root.querySelector("[data-ed-save]");
            var saveButtonLabel = saveButton ? saveButton.innerHTML : "";
            var createInFlight = false;
            var verifiedFactorUserId = 0;
            var identityBlockingError = false;
            var digitalMode = form ? form.querySelector('[data-ed-digital-mode]') : null;
            var linkFields = root.querySelector('[data-ed-link-fields]');
            var inviteNote = root.querySelector('[data-ed-invite-note]');
            var transferDrawer = root.querySelector('[data-ed-transfer-drawer]');
            var transferBackdrop = root.querySelector('[data-ed-transfer-backdrop]');
            var importFile = root.querySelector('[data-ed-import-file]');
            var importHash = '';
            var lastImportBatch = 0;

            function appendAuth(url) {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.appendAuthQuery === "function") {
                    return window.HRMS_ADMIN.appendAuthQuery(url);
                }
                return url;
            }

            function refreshIcons() {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.refreshIcons === "function") {
                    window.HRMS_ADMIN.refreshIcons();
                } else if (window.lucide && typeof window.lucide.createIcons === "function") {
                    window.lucide.createIcons();
                }
            }

            function toast(message, type) {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === "function") {
                    window.HRMS_ADMIN.showToast(message, type || "info");
                    return;
                }
                if (window.console) console.log(message);
            }

            // Cascading dropdowns: options are rebuilt (not just hidden) so every browser,
            // including native mobile pickers, only offers valid choices.
            function captureOptions(select) {
                if (select._edItems) return select._edItems;
                select._edPlaceholder = select.options.length ? select.options[0].textContent.trim() : "";
                select._edItems = Array.prototype.slice.call(select.options, 1).map(function (option) {
                    return {
                        value: option.value,
                        text: option.textContent.replace(/\s+/g, " ").trim(),
                        branch: option.getAttribute("data-branch-id") || "",
                        department: option.getAttribute("data-department-id") || ""
                    };
                });
                return select._edItems;
            }

            function rebuildSelect(select, allow, opts) {
                if (!select) return;
                opts = opts || {};
                var items = captureOptions(select);
                var current = select.value;
                var keep = false;
                var fragment = document.createDocumentFragment();
                var first = document.createElement("option");
                first.value = "";
                first.textContent = opts.placeholder || select._edPlaceholder;
                fragment.appendChild(first);
                items.forEach(function (item) {
                    if (!allow(item)) return;
                    var option = document.createElement("option");
                    option.value = item.value;
                    option.textContent = item.text + (opts.suffix ? opts.suffix(item) : "");
                    if (item.branch) option.setAttribute("data-branch-id", item.branch);
                    if (item.department) option.setAttribute("data-department-id", item.department);
                    if (item.value === current) keep = true;
                    fragment.appendChild(option);
                });
                select.innerHTML = "";
                select.appendChild(fragment);
                select.value = keep ? current : "";
            }

            // Directory filters: Branch narrows Department, Department narrows Designation.
            function syncFilterOptions() {
                var branchId = filters.branch ? filters.branch.value : "";
                var departmentId = filters.department ? filters.department.value : "";
                if (filters.department) {
                    var departmentKey = "d:" + branchId;
                    if (filters.department._edKey !== departmentKey) {
                        rebuildSelect(filters.department, function (item) {
                            return !branchId || !item.branch || item.branch === branchId;
                        });
                        filters.department._edKey = departmentKey;
                        departmentId = filters.department.value;
                    }
                }
                if (filters.designation) {
                    var designationKey = "g:" + branchId + "|" + departmentId;
                    if (filters.designation._edKey !== designationKey) {
                        var allowedDepartments = {};
                        if (filters.department) {
                            captureOptions(filters.department).forEach(function (item) {
                                if (!branchId || !item.branch || item.branch === branchId) allowedDepartments[item.value] = true;
                            });
                        }
                        rebuildSelect(filters.designation, function (item) {
                            if (departmentId) return item.department === departmentId;
                            return !branchId || !!allowedDepartments[item.department];
                        });
                        filters.designation._edKey = designationKey;
                    }
                }
            }
            function normalize(value) {
                return String(value == null ? "" : value).toLowerCase().trim();
            }

            function applyFilters() {
                syncFilterOptions();
                var search = normalize(filters.search ? filters.search.value : "");
                var branch = filters.branch ? filters.branch.value : "";
                var department = filters.department ? filters.department.value : "";
                var designation = filters.designation ? filters.designation.value : "";
                var status = filters.status ? filters.status.value : "";
                var workMode = filters.work_mode ? filters.work_mode.value : "";
                var identity = filters.identity ? filters.identity.value : "";
                var visible = 0;

                rows.forEach(function (row) {
                    var rowIdentity = row.getAttribute("data-identity") || "";
                    var identityMatch = !identity || (identity === "verified"
                        ? (rowIdentity === "verified" || rowIdentity === "linked")
                        : rowIdentity === identity);
                    var assignedBranches = (row.getAttribute("data-assigned-branches") || row.getAttribute("data-branch") || "")
                        .split(",")
                        .map(function (value) { return String(value || "").trim(); })
                        .filter(Boolean);
                    var branchMatch = !branch || assignedBranches.indexOf(branch) !== -1 || row.getAttribute("data-branch") === branch;
                    var rowMode = row.getAttribute("data-work-mode") || "office";
                    var workModeMatch = !workMode
                        || (workMode === "field_wfh"
                            ? (rowMode === "field" || rowMode === "wfh" || rowMode === "hybrid")
                            : rowMode === workMode);
                    var matches =
                        (!search || normalize(row.getAttribute("data-search")).indexOf(search) !== -1) &&
                        branchMatch &&
                        (!department || row.getAttribute("data-department") === department) &&
                        (!designation || row.getAttribute("data-designation") === designation) &&
                        (!status || row.getAttribute("data-status") === status) &&
                        workModeMatch &&
                        identityMatch;

                    row.classList.toggle("ed-hidden-row", !matches);
                    if (matches) visible++;
                });

                if (phoneFilterCount) {
                    var activeFilters = Object.keys(filters).filter(function (key) {
                        return key !== 'search' && filters[key] && filters[key].value !== '';
                    }).length;
                    phoneFilterCount.hidden = activeFilters === 0;
                    phoneFilterCount.textContent = activeFilters ? '(' + activeFilters + ')' : '';
                }
                if (resultCount) {
                    resultCount.textContent = visible + (visible === 1 ? " employee" : " employees");
                }

                if (empty) {
                    empty.hidden = visible !== 0;
                    var companyEmpty = empty.querySelector("[data-ed-empty-company]");
                    var filterEmpty = empty.querySelector("[data-ed-empty-filter]");
                    var noRows = rows.length === 0;
                    if (companyEmpty) companyEmpty.hidden = !noRows;
                    if (filterEmpty) filterEmpty.hidden = noRows;
                }
            }

            function setMetric(metric) {
                activeMetric = metric || "total";
                metricButtons.forEach(function (button) {
                    var selected = button.getAttribute("data-ed-metric") === activeMetric;
                    button.classList.toggle("is-selected", selected);
                    button.setAttribute("aria-pressed", selected ? "true" : "false");
                });
                if (filters.status) {
                    filters.status.value = activeMetric === "active" || activeMetric === "inactive" ? activeMetric : "";
                }
                if (filters.work_mode) {
                    filters.work_mode.value = activeMetric === "field_wfh" ? "field_wfh" : "";
                }
                applyFilters();
            }

            metricButtons.forEach(function (button) {
                button.addEventListener("click", function () {
                    setMetric(button.getAttribute("data-ed-metric") || "total");
                });
            });

            Object.keys(filters).forEach(function (key) {
                var field = filters[key];
                if (!field) return;
                field.addEventListener(key === "search" ? "input" : "change", function () {
                    if (key === "status" || key === "work_mode") {
                        if (filters.status && filters.status.value === "active" && (!filters.work_mode || !filters.work_mode.value)) {
                            activeMetric = "active";
                        } else if (filters.status && filters.status.value === "inactive" && (!filters.work_mode || !filters.work_mode.value)) {
                            activeMetric = "inactive";
                        } else if (filters.work_mode && filters.work_mode.value === "field_wfh" && (!filters.status || !filters.status.value)) {
                            activeMetric = "field_wfh";
                        } else if ((!filters.status || !filters.status.value) && (!filters.work_mode || !filters.work_mode.value)) {
                            activeMetric = "total";
                        } else {
                            activeMetric = "";
                        }
                        metricButtons.forEach(function (button) {
                            var selected = activeMetric !== "" && button.getAttribute("data-ed-metric") === activeMetric;
                            button.classList.toggle("is-selected", selected);
                            button.setAttribute("aria-pressed", selected ? "true" : "false");
                        });
                    }
                    applyFilters();
                });
            });

            function clearFilters() {
                Object.keys(filters).forEach(function (key) {
                    if (filters[key]) filters[key].value = "";
                });
                setMetric("total");
            }

            function closeLifecycleModal() {
                lifecyclePending = null;
                if (lifecycleModal) lifecycleModal.hidden = true;
                if (lifecycleBackdrop) lifecycleBackdrop.hidden = true;
            }

            function openLifecycleModal(rowOrButton, nextStatus) {
                if (!lifecycleModal) return;
                var row = rowOrButton && rowOrButton.closest
                    ? (rowOrButton.closest("[data-ed-row]") || rowOrButton)
                    : rowOrButton;
                if (!row || !row.getAttribute) {
                    toast("Unable to identify the employee for this status change.", "error");
                    return;
                }
                var employeeId = parseInt(row.getAttribute("data-employee-id") || "0", 10) || 0;
                if (employeeId <= 0 && rowOrButton && rowOrButton.getAttribute) {
                    employeeId = parseInt(rowOrButton.getAttribute("data-employee-id") || "0", 10) || 0;
                    if (employeeId > 0) {
                        row = root.querySelector('[data-ed-row][data-employee-id="' + employeeId + '"]') || row;
                    }
                }
                if (employeeId <= 0) {
                    toast("Unable to identify the employee for this status change.", "error");
                    return;
                }
                nextStatus = nextStatus === "active" ? "active" : "inactive";
                lifecyclePending = {
                    employeeId: employeeId,
                    name: row.getAttribute("data-employee-name") || "Employee",
                    code: row.getAttribute("data-employee-code") || "",
                    current: row.getAttribute("data-status") || "",
                    next: nextStatus
                };
                var title = root.querySelector("[data-ed-lifecycle-title]");
                var employeeLabel = root.querySelector("[data-ed-lifecycle-employee]");
                var currentLabel = root.querySelector("[data-ed-lifecycle-current]");
                var nextLabel = root.querySelector("[data-ed-lifecycle-next]");
                var copy = root.querySelector("[data-ed-lifecycle-copy]");
                var reason = root.querySelector("[data-ed-lifecycle-reason]");
                var confirm = root.querySelector('[data-ed-action="confirm-lifecycle"]');
                if (title) title.textContent = nextStatus === "active" ? "Reactivate employee" : "Make employee inactive";
                if (employeeLabel) {
                    employeeLabel.textContent = lifecyclePending.name
                        + (lifecyclePending.code ? " · " + lifecyclePending.code : "");
                }
                if (currentLabel) currentLabel.textContent = lifecyclePending.current || "—";
                if (nextLabel) nextLabel.textContent = nextStatus;
                if (copy) {
                    copy.textContent = nextStatus === "active"
                        ? "Reactivation restores HRMS employment eligibility when department and capacity rules allow. Login access is not restored automatically."
                        : "Inactive employees keep history, documents and Factor identity. HRMS login participation is disabled. Exit/resignation still uses Exit Management.";
                }
                if (reason) reason.value = "";
                if (confirm) {
                    confirm.disabled = false;
                    confirm.classList.toggle("is-danger", nextStatus !== "active");
                    confirm.classList.toggle("is-primary", nextStatus === "active");
                    confirm.textContent = nextStatus === "active" ? "Reactivate" : "Make Inactive";
                }
                if (lifecycleBackdrop) lifecycleBackdrop.hidden = false;
                lifecycleModal.hidden = false;
                if (reason) reason.focus();
            }

            function submitLifecycle() {
                if (!lifecyclePending || lifecycleInFlight) return;
                var reasonField = root.querySelector("[data-ed-lifecycle-reason]");
                var reason = reasonField ? String(reasonField.value || "").trim() : "";
                if (reason.length < 3) {
                    toast("Enter a reason for this employment status change.", "error");
                    if (reasonField) reasonField.focus();
                    return;
                }
                var endpoint = root.getAttribute("data-lifecycle-url") || "";
                if (!endpoint) {
                    toast("Lifecycle endpoint is not configured.", "error");
                    return;
                }
                lifecycleInFlight = true;
                var confirm = root.querySelector('[data-ed-action="confirm-lifecycle"]');
                if (confirm) confirm.disabled = true;
                var body = {
                    employee_id: lifecyclePending.employeeId,
                    status: lifecyclePending.next,
                    change_reason: reason,
                    reason: reason
                };
                var csrfName = root.getAttribute("data-csrf-name") || "";
                var csrfHash = root.getAttribute("data-csrf-hash") || "";
                if (csrfName && csrfHash) body[csrfName] = csrfHash;
                fetch(appendAuth(endpoint.replace(/\/$/, "") + "/" + lifecyclePending.employeeId), {
                    method: "POST",
                    credentials: "same-origin",
                    headers: {
                        "Content-Type": "application/json",
                        "X-Requested-With": "XMLHttpRequest",
                        "Accept": "application/json"
                    },
                    body: JSON.stringify(body)
                }).then(parseJsonResponse).then(function (json) {
                    toast((json && json.message) || "Employment status updated.", "success");
                    closeLifecycleModal();
                    if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === "function") {
                        window.HRMS_ADMIN.renderCurrentRoute();
                        return;
                    }
                    window.location.reload();
                }).catch(function (error) {
                    toast((error && error.message) || "Unable to update employment status.", "error");
                }).then(function () {
                    lifecycleInFlight = false;
                    if (confirm) confirm.disabled = false;
                });
            }

            function transferStatus(selector, message) {
                var node = root.querySelector(selector);
                if (node) node.textContent = message || '';
            }

            function openTransfer(kind) {
                if (!transferDrawer || !transferBackdrop) return;
                transferDrawer.hidden = false;
                transferBackdrop.hidden = false;
                document.documentElement.classList.add('has-employee-drawer');
                var importSection = root.querySelector('[data-ed-import-section]');
                var historySection = root.querySelector('[data-ed-import-history-section]');
                var exportSection = root.querySelector('[data-ed-export-section]');
                if (importSection) importSection.hidden = kind !== 'import';
                if (historySection) historySection.hidden = kind !== 'import';
                if (exportSection) exportSection.hidden = kind !== 'export';
                var title = root.querySelector('[data-ed-transfer-title]');
                if (title) title.textContent = kind === 'import' ? 'Import Employees' : 'Export Employees';
                if (kind === 'import') loadImportHistory();
                var first = kind === 'import' ? importFile : root.querySelector('[data-ed-export-scope]');
                if (first) first.focus();
                refreshIcons();
            }

            function closeTransfer() {
                if (!transferDrawer || !transferBackdrop) return;
                transferDrawer.hidden = true;
                transferBackdrop.hidden = true;
                document.documentElement.classList.remove('has-employee-drawer');
            }

            function downloadCsv(url, method, body, fallbackName) {
                return fetch(appendAuth(url), {
                    method: method || 'GET', credentials: 'same-origin',
                    headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/csv'},
                    body: body || undefined
                }).then(function (response) {
                    if (!response.ok) {
                        return response.text().then(function (text) {
                            var payload = null;
                            try { payload = JSON.parse(text); } catch (e) {}
                            throw new Error(payload && payload.message ? payload.message : 'Download failed.');
                        });
                    }
                    var disposition = response.headers.get('Content-Disposition') || '';
                    var match = disposition.match(/filename="?([^";]+)"?/i);
                    var name = match ? match[1] : fallbackName;
                    return response.blob().then(function (blob) {
                        var objectUrl = URL.createObjectURL(blob);
                        var link = document.createElement('a');
                        link.href = objectUrl;
                        link.download = name;
                        document.body.appendChild(link);
                        link.click();
                        link.remove();
                        window.setTimeout(function () { URL.revokeObjectURL(objectUrl); }, 1000);
                    });
                });
            }

            function showImportRows(rows) {
                var container = root.querySelector('[data-ed-import-results]');
                if (!container) return;
                container.textContent = '';
                container.hidden = !rows || !rows.length;
                (rows || []).slice(0, 30).forEach(function (row) {
                    var item = document.createElement('div');
                    item.className = 'ed-transfer-result';
                    var title = document.createElement('strong');
                    title.textContent = 'Row ' + row.row + ' · ' + (row.employee_code || 'No code')
                        + (row.result ? ' · ' + row.result : '');
                    var note = document.createElement('span');
                    note.textContent = (row.errors && row.errors.length ? row.errors.join('; ') : '')
                        || (row.warnings && row.warnings.length ? row.warnings.join('; ') : 'Ready to import');
                    item.appendChild(title);
                    item.appendChild(note);
                    container.appendChild(item);
                });
                if (rows && rows.length > 30) {
                    var more = document.createElement('div');
                    more.className = 'ed-transfer-result';
                    more.textContent = (rows.length - 30) + ' more rows are included in the summary.';
                    container.appendChild(more);
                }
            }

            function loadImportHistory() {
                var endpoint = root.getAttribute('data-import-history-url') || '';
                var container = root.querySelector('[data-ed-import-history]');
                if (!endpoint || !container) return;
                container.textContent = 'Loading import history...';
                fetch(appendAuth(endpoint), {credentials: 'same-origin', headers: {'Accept': 'application/json'}})
                    .then(parseJsonResponse).then(function (json) {
                        var batches = json.data || [];
                        container.textContent = '';
                        if (!batches.length) { container.textContent = 'No imports yet.'; return; }
                        batches.forEach(function (batch) {
                            var item = document.createElement('div');
                            item.className = 'ed-transfer-result';
                            var title = document.createElement('strong');
                            title.textContent = batch.original_filename + ' · ' + batch.status;
                            var detail = document.createElement('span');
                            detail.textContent = batch.created_rows + ' created · ' + batch.error_rows + ' invalid · '
                                + batch.failed_rows + ' failed · ' + batch.created_at;
                            item.appendChild(title);
                            item.appendChild(detail);
                            if (Number(batch.error_rows) + Number(batch.failed_rows) > 0) {
                                var button = document.createElement('button');
                                button.type = 'button';
                                button.className = 'ed-row-action';
                                button.setAttribute('data-ed-action', 'history-errors');
                                button.setAttribute('data-batch-id', String(batch.id));
                                button.textContent = 'Download errors';
                                item.appendChild(button);
                            }
                            container.appendChild(item);
                        });
                    }).catch(function (error) { container.textContent = error.message || 'Unable to load import history.'; });
            }

            function previewImport() {
                if (!importFile || !importFile.files || !importFile.files.length) {
                    transferStatus('[data-ed-import-status]', 'Choose a CSV or XLSX file first.'); return;
                }
                importHash = '';
                var confirm = root.querySelector('[data-ed-action="confirm-import"]');
                if (confirm) confirm.disabled = true;
                var body = new FormData();
                body.append('file', importFile.files[0]);
                var csrfName = root.getAttribute('data-csrf-name') || '';
                var csrfHash = root.getAttribute('data-csrf-hash') || '';
                if (csrfName && csrfHash) body.append(csrfName, csrfHash);
                transferStatus('[data-ed-import-status]', 'Validating file...');
                fetch(appendAuth(root.getAttribute('data-import-preview-url')), {
                    method: 'POST', credentials: 'same-origin',
                    headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}, body: body
                }).then(parseJsonResponse).then(function (json) {
                    var result = json.data || {};
                    importHash = result.source_sha256 || '';
                    transferStatus('[data-ed-import-status]', result.total_rows + ' rows · ' + result.ready_rows
                        + ' ready · ' + result.warning_rows + ' with warnings · ' + result.error_rows + ' invalid.');
                    showImportRows(result.rows || []);
                    if (confirm) confirm.disabled = !importHash || !result.ready_rows;
                }).catch(function (error) {
                    transferStatus('[data-ed-import-status]', error.message || 'Unable to preview import.');
                    showImportRows([]);
                });
            }

            function confirmImport() {
                if (!importHash || !importFile || !importFile.files.length) return;
                var button = root.querySelector('[data-ed-action="confirm-import"]');
                if (button) button.disabled = true;
                var body = new FormData();
                body.append('file', importFile.files[0]);
                body.append('source_sha256', importHash);
                var csrfName = root.getAttribute('data-csrf-name') || '';
                var csrfHash = root.getAttribute('data-csrf-hash') || '';
                if (csrfName && csrfHash) body.append(csrfName, csrfHash);
                transferStatus('[data-ed-import-status]', 'Importing valid employees...');
                fetch(appendAuth(root.getAttribute('data-import-commit-url')), {
                    method: 'POST', credentials: 'same-origin',
                    headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}, body: body
                }).then(parseJsonResponse).then(function (json) {
                    var result = json.data || {};
                    lastImportBatch = Number(result.batch_id) || 0;
                    importHash = '';
                    transferStatus('[data-ed-import-status]', result.created_rows + ' created · '
                        + result.error_rows + ' invalid · ' + result.failed_rows + ' failed.');
                    showImportRows(result.rows || []);
                    var errors = root.querySelector('[data-ed-action="download-import-errors"]');
                    if (errors) errors.hidden = !(lastImportBatch && (result.error_rows || result.failed_rows));
                    loadImportHistory();
                    toast('Employee import completed.', 'success');
                }).catch(function (error) {
                    transferStatus('[data-ed-import-status]', error.message || 'Import failed. Check recent imports before retrying.');
                    loadImportHistory();
                });
            }

            function downloadExport() {
                var scope = root.querySelector('[data-ed-export-scope]');
                var mode = scope ? scope.value : 'filtered';
                var body = new FormData();
                if (mode === 'active') body.append('active_only', '1');
                if (mode === 'filtered') {
                    ['branch', 'department', 'designation', 'status', 'search'].forEach(function (key) {
                        var field = filters[key];
                        if (field && field.value) body.append(key === 'search' || key === 'status' ? key : key + '_id', field.value);
                    });
                }
                var csrfName = root.getAttribute('data-csrf-name') || '';
                var csrfHash = root.getAttribute('data-csrf-hash') || '';
                if (csrfName && csrfHash) body.append(csrfName, csrfHash);
                transferStatus('[data-ed-export-status]', 'Preparing CSV...');
                downloadCsv(root.getAttribute('data-export-url'), 'POST', body, 'employee_master.csv')
                    .then(function () { transferStatus('[data-ed-export-status]', 'Export downloaded.'); })
                    .catch(function (error) { transferStatus('[data-ed-export-status]', error.message || 'Export failed.'); });
            }

            function openDrawer() {
                if (!drawer || !backdrop) return;
                drawer.hidden = false;
                backdrop.hidden = false;
                document.documentElement.classList.add("has-employee-drawer");
                refreshIcons();
            }

            function closeDrawer() {
                if (!drawer || !backdrop) return;
                drawer.hidden = true;
                backdrop.hidden = true;
                document.documentElement.classList.remove("has-employee-drawer");
            }

            function resetVerification(message, tone) {
                verifiedFactorUserId = 0;
                identityBlockingError = tone === "error";

                if (identityState) {
                    identityState.classList.remove("is-verified", "is-error", "is-warning");
                    if (tone === "error") identityState.classList.add("is-error");
                    if (tone === "warning") identityState.classList.add("is-warning");
                    identityState.textContent = message || "Identity has not been verified.";
                }
            }

            function syncDigitalMode() {
                var mode = digitalMode ? digitalMode.value : 'none';
                if (linkFields) linkFields.hidden = mode !== 'link';
                if (inviteNote) inviteNote.hidden = mode !== 'invite';
                if (mode !== 'link') {
                    resetVerification(
                        mode === 'invite'
                            ? 'Registration invitation will be sent after the employment record is created.'
                            : 'Identity: Not Linked. HRMS Access: No Access.',
                        'warning'
                    );
                }
            }

            function buildPostData(sourceForm) {
                var data = new FormData(sourceForm || form);
                var csrfName = root.getAttribute("data-csrf-name") || "";
                var csrfHash = root.getAttribute("data-csrf-hash") || "";

                if (csrfName && csrfHash && !data.has(csrfName)) {
                    data.append(csrfName, csrfHash);
                }

                return data;
            }

            function parseJsonResponse(response) {
                return response.text().then(function (text) {
                    var json = null;
                    try {
                        json = text ? JSON.parse(text) : {};
                    } catch (e) {
                        json = null;
                    }

                    if (!response.ok || !json || json.success === false) {
                        var message = json && json.message
                            ? json.message
                            : "Request failed with status " + response.status;
                        var error = new Error(message);
                        error.status = response.status;
                        error.payload = json;
                        throw error;
                    }

                    return json;
                });
            }

            function verifyIdentity() {
                if (!form) return;

                var factorUserId = form.elements.factor_user_id ? form.elements.factor_user_id.value : "";
                var email = form.elements.efactor_email ? form.elements.efactor_email.value.trim() : "";
                var mobile = form.elements.efactor_mobile ? form.elements.efactor_mobile.value.trim() : "";

                if (!factorUserId && !email && !mobile) {
                    resetVerification("Enter an eFactor User ID, email address, or mobile number.", "warning");
                    return;
                }

                resetVerification("Verifying eFactor identity...", "");

                fetch(appendAuth(root.getAttribute("data-verify-url")), {
                    method: "POST",
                    credentials: "same-origin",
                    headers: {
                        "X-Requested-With": "XMLHttpRequest",
                        "Accept": "application/json"
                    },
                    body: buildPostData(form)
                })
                    .then(parseJsonResponse)
                    .then(function (json) {
                        var data = json.data || json;
                        var user = data.user || {};

                        verifiedFactorUserId = parseInt(user.id || factorUserId, 10) || 0;

                        if (!verifiedFactorUserId) {
                            throw new Error("Verified identity did not return an eFactor User ID.");
                        }

                        if (form.elements.factor_user_id) {
                            form.elements.factor_user_id.value = String(verifiedFactorUserId);
                        }
                        if (form.elements.first_name && user.first_name) {
                            form.elements.first_name.value = user.first_name;
                        }
                        if (form.elements.last_name && user.last_name) {
                            form.elements.last_name.value = user.last_name;
                        }
                        if (form.elements.work_email && user.email) {
                            form.elements.work_email.value = user.email;
                        }
                        if (form.elements.mobile && user.phone) {
                            form.elements.mobile.value = user.phone;
                        }

                        identityBlockingError = false;

                        if (identityState) {
                            identityState.classList.remove("is-error", "is-warning");
                            identityState.classList.add("is-verified");
                            identityState.textContent = "eFactor identity verified. User #" + verifiedFactorUserId
                                + " Â· " + (user.display_name || user.email || "Matched account");
                        }
                    })
                    .catch(function (error) {
                        var verifyPayload = error && error.payload ? error.payload : null;
                        var verifyData = verifyPayload && verifyPayload.data ? verifyPayload.data : {};
                        console.error("[HRMS verify-efactor]", {
                            http: error && error.status ? error.status : 0,
                            message: error && error.message ? error.message : "",
                            reason: verifyData.reason || "",
                            reference: verifyData.reference || "",
                            debug: verifyData.debug || null
                        });
                        var canInvite = error && error.status === 404;

                        resetVerification(
                            canInvite
                                ? "No matching eFactor account found. Create this employee without a linked identity and link it later."
                                : (error && error.message ? error.message : "Unable to verify eFactor identity."),
                            canInvite ? "warning" : "error"
                        );
                    });
            }

            function filterCreateDepartments() {
                if (!form) return;
                var branch = form.querySelector("[data-ed-create-branch]");
                var department = form.querySelector("[data-ed-create-department]");
                if (!branch || !department) return;

                var branchId = branch.value;
                department.setCustomValidity('');

                // Only this branch's departments (plus company-wide ones that belong to no branch).
                rebuildSelect(department, function (item) {
                    return !!branchId && (!item.branch || item.branch === branchId);
                }, {
                    placeholder: branchId ? "Select department" : "Select a branch first",
                    suffix: function (item) { return branchId && !item.branch ? " (all branches)" : ""; }
                });

                filterCreateDesignations();
            }

            function filterCreateDesignations() {
                if (!form) return;

                var department = form.querySelector("[data-ed-create-department]");
                var designation = form.querySelector("[data-ed-create-designation]");
                if (!department || !designation) return;

                var departmentId = department.value;
                designation.setCustomValidity('');

                // Designations belong to a department, so nothing is offered until one is chosen.
                rebuildSelect(designation, function (item) {
                    return !!departmentId && item.department === departmentId;
                }, {
                    placeholder: departmentId ? "Select designation" : "Select a department first"
                });
            }

            function mintCreateRequestId() {
                var id = "ec" + Date.now().toString(36) + Math.random().toString(36).slice(2, 12);
                var field = form ? form.querySelector("[data-ed-create-request]") : null;
                if (field) field.value = id;
                return id;
            }

            function setSaveBusy(busy) {
                if (!saveButton) return;
                saveButton.disabled = !!busy;
                saveButton.setAttribute("aria-busy", busy ? "true" : "false");
                saveButton.innerHTML = busy
                    ? '<span class="ed-spin" aria-hidden="true"></span> Saving...'
                    : saveButtonLabel;
                if (!busy) refreshIcons();
            }

            function createEmployee(event) {
                event.preventDefault();
                if (createInFlight) return;

                if (!form.checkValidity()) {
                    form.reportValidity();
                    return;
                }

                // Preflight matches the server requirement. No inactive/stale options allowed.
                var department = form.querySelector('[data-ed-create-department]');
                var designation = form.querySelector('[data-ed-create-designation]');
                if (department && (!department.value || (department.selectedOptions[0] && department.selectedOptions[0].hidden))) {
                    department.setCustomValidity('Choose an active department for the selected branch.');
                    department.reportValidity();
                    return;
                }
                if (designation && (!designation.value || (designation.selectedOptions[0] && designation.selectedOptions[0].hidden))) {
                    designation.setCustomValidity('Choose an active designation from this department.');
                    designation.reportValidity();
                    return;
                }
                var selectedMode = digitalMode ? digitalMode.value : 'none';
                if (selectedMode === 'invite') {
                    var emailField = form.elements.work_email;
                    var mobileField = form.elements.mobile;
                    var mail = emailField ? emailField.value.trim() : '';
                    var digits = mobileField ? mobileField.value.replace(/\D/g, '') : '';
                    if (!mail || !emailField.checkValidity()) {
                        emailField.setCustomValidity('Enter a valid work email to send the registration invitation.');
                        emailField.reportValidity();
                        return;
                    }
                    if (digits.length < 8) {
                        mobileField.setCustomValidity('Enter a valid employee mobile number for registration.');
                        mobileField.reportValidity();
                        return;
                    }
                }
                createInFlight = true;
                setSaveBusy(true);
                var requestField = form.querySelector("[data-ed-create-request]");
                if (requestField && !requestField.value) mintCreateRequestId();

                var data = buildPostData(form);
                var mode = digitalMode ? digitalMode.value : 'none';
                data.set('digital_access_mode', mode);
                if (mode === 'link' && verifiedFactorUserId > 0) {
                    data.set("factor_user_id", String(verifiedFactorUserId));
                    data.set("verify_factor_identity", "1");
                } else {
                    data.delete("factor_user_id");
                    data.set("verify_factor_identity", "0");
                }

                fetch(appendAuth(root.getAttribute("data-create-url")), {
                    method: "POST",
                    credentials: "same-origin",
                    headers: {
                        "X-Requested-With": "XMLHttpRequest",
                        "Accept": "application/json"
                    },
                    body: data
                })
                    .then(parseJsonResponse)
                    .then(function (json) {
                        var payload = json.data || json;
                        var warning = payload.invitation_warning || '';
                        toast(warning ? 'Employee created. ' + warning : (json.message || "Employee created successfully."), warning ? 'warning' : 'success');
                        closeDrawer();

                        if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === "function") {
                            window.HRMS_ADMIN.renderCurrentRoute();
                        } else {
                            window.location.reload();
                        }
                    })
                    .catch(function (error) {
                        createInFlight = false;
                        setSaveBusy(false);
                        toast(error && error.message ? error.message : "Unable to create employee.", "error");
                    });
            }

            root.addEventListener("click", function (event) {
                var button = event.target.closest("[data-ed-action]");
                if (!button) return;

                var action = button.getAttribute("data-ed-action");

                if (action === "reload") {
                    if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === "function") {
                        window.HRMS_ADMIN.renderCurrentRoute();
                    } else {
                        window.location.reload();
                    }
                    return;
                }

                if (action === 'open-import') { openTransfer('import'); return; }
                if (action === 'open-export') { openTransfer('export'); return; }
                if (action === 'close-transfer') { closeTransfer(); return; }
                if (action === 'preview-import') { previewImport(); return; }
                if (action === 'confirm-import') { confirmImport(); return; }
                if (action === 'download-export') { downloadExport(); return; }
                if (action === 'template') {
                    downloadCsv(root.getAttribute('data-import-template-url'), 'GET', null, 'employee_import_template.csv')
                        .catch(function (error) { transferStatus('[data-ed-import-status]', error.message || 'Template download failed.'); });
                    return;
                }
                if (action === 'download-import-errors' || action === 'history-errors') {
                    var batchId = action === 'history-errors'
                        ? Number(button.getAttribute('data-batch-id')) : lastImportBatch;
                    if (batchId > 0) {
                        var base = root.getAttribute('data-import-errors-base-url') || '';
                        downloadCsv(base + batchId + '/errors', 'GET', null, 'employee_import_errors.csv')
                            .catch(function (error) { transferStatus('[data-ed-import-status]', error.message || 'Error report download failed.'); });
                    }
                    return;
                }

                if (action === "clear-filters") {
                    clearFilters();
                    return;
                }

                if (action === "add") {
                    if (createInFlight) return;
                    if (form) {
                        form.reset();
                        var defaultBranch = form.querySelector('[data-ed-create-branch]');
                        if (defaultBranch) {
                            var authorizedDefault = String(root.getAttribute('data-active-employee-branch-id') || '');
                            var found = false;
                            if (defaultBranch.tagName === 'SELECT') {
                                Array.prototype.forEach.call(defaultBranch.options, function (option) {
                                    if (option.value === authorizedDefault) found = true;
                                });
                                defaultBranch.value = found ? authorizedDefault : (defaultBranch.getAttribute('data-default-branch') || '');
                            } else {
                                // Branch HR has no selector. Keep the verified server-side assignment.
                                defaultBranch.value = defaultBranch.getAttribute('data-default-branch') || '';
                            }
                        }
                        mintCreateRequestId();
                        setSaveBusy(false);
                        resetVerification(
                            "Identity: Not Linked. HRMS Access: No Access.",
                            "warning"
                        );
                        filterCreateDepartments();
                        filterCreateDesignations();
                    }
                    openDrawer();
                    return;
                }

                if (action === "close-add") {
                    closeDrawer();
                    return;
                }

                if (action === "verify-identity") {
                    verifyIdentity();
                    return;
                }

                if (action === "view" || action === "edit" || action === "attendance-setup") {
                    var targetId = parseInt(button.getAttribute("data-employee-id") || "0", 10) || 0;
                    openEmployee(targetId, action === "attendance-setup" ? "attendance" : (action === "edit" ? "edit" : ""));
                    return;
                }

                if (action === "make-inactive" || action === "reactivate") {
                    event.preventDefault();
                    event.stopPropagation();
                    closeRowMenus();
                    openLifecycleModal(button, action === "reactivate" ? "active" : "inactive");
                    return;
                }

                if (action === "close-lifecycle") {
                    closeLifecycleModal();
                    return;
                }

                if (action === "confirm-lifecycle") {
                    submitLifecycle();
                }
            });

            function closeRowMenus(except) {
                root.querySelectorAll(".ed-row-menu").forEach(function (menu) {
                    if (except && menu === except) return;
                    menu.hidden = true;
                    var cell = menu.closest(".ed-actions-cell") || menu.parentElement;
                    if (!cell) return;
                    cell.querySelectorAll("[data-ed-row-menu]").forEach(function (toggle) {
                        toggle.setAttribute("aria-expanded", "false");
                    });
                });
            }

            function openEmployee(employeeId, section) {
                employeeId = parseInt(employeeId || "0", 10) || 0;
                if (employeeId <= 0) return;
                closeRowMenus();
                var params = {
                    employee_id: employeeId,
                    message_to: null
                };
                if (section) params.section = section;
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.navigate === "function") {
                    window.HRMS_ADMIN.navigate("employee-details", params);
                    return;
                }
                var url = new URL(window.location.href);
                url.searchParams.set("employee_id", String(employeeId));
                if (section) url.searchParams.set("section", section);
                url.hash = "employee-details";
                window.location.href = url.toString();
            }

            root.addEventListener("click", function (event) {
                var menuToggle = event.target.closest("[data-ed-row-menu]");
                if (menuToggle) {
                    event.preventDefault();
                    event.stopPropagation();
                    var cell = menuToggle.closest(".ed-actions-cell") || menuToggle.parentElement;
                    var menu = cell ? cell.querySelector(".ed-row-menu") : null;
                    var willOpen = menu && menu.hidden;
                    closeRowMenus();
                    if (menu && willOpen) {
                        var rect = menuToggle.getBoundingClientRect();
                        var menuWidth = 196;
                        var left = Math.round(rect.right - menuWidth);
                        if (left < 8) left = 8;
                        if (left + menuWidth > window.innerWidth - 8) {
                            left = Math.max(8, window.innerWidth - menuWidth - 8);
                        }
                        menu.style.position = "fixed";
                        menu.style.top = Math.round(rect.bottom + 4) + "px";
                        menu.style.left = left + "px";
                        menu.style.right = "auto";
                        menu.style.width = menuWidth + "px";
                        menu.hidden = false;
                        menuToggle.setAttribute("aria-expanded", "true");
                    }
                    return;
                }
                if (event.target.closest(".ed-row-menu, .ed-phone-open, .ed-lifecycle-modal")) return;
                closeRowMenus();
                if (event.target.closest("[data-ed-action]")) return;
                var row = event.target.closest("[data-ed-row]");
                if (!row || !root.contains(row)) return;
                if (event.target.closest(".ed-actions-cell")) return;
                openEmployee(row.getAttribute("data-employee-id"));
            });

            root.addEventListener("keydown", function (event) {
                var row = event.target.closest("[data-ed-row]");
                if (!row || event.target !== row) return;
                if (event.key !== "Enter" && event.key !== " ") return;
                event.preventDefault();
                openEmployee(row.getAttribute("data-employee-id"));
            });

            document.addEventListener("click", function (event) {
                if (!root.contains(event.target)) closeRowMenus();
            });

            if (backdrop) {
                backdrop.addEventListener("click", closeDrawer);
            }
            if (transferBackdrop) transferBackdrop.addEventListener('click', closeTransfer);
            if (importFile) importFile.addEventListener('change', function () {
                importHash = '';
                var button = root.querySelector('[data-ed-action="confirm-import"]');
                if (button) button.disabled = true;
                transferStatus('[data-ed-import-status]', 'File changed. Preview it before importing.');
            });

            if (form) {
                form.addEventListener("submit", createEmployee);
                form.addEventListener("keydown", function (event) {
                    if (event.key === "Enter" && createInFlight) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                });

                var branch = form.querySelector("[data-ed-create-branch]");
                var department = form.querySelector("[data-ed-create-department]");

                if (branch) branch.addEventListener("change", filterCreateDepartments);
                if (department) department.addEventListener("change", filterCreateDesignations);
                if (digitalMode) digitalMode.addEventListener('change', syncDigitalMode);
                syncDigitalMode();

                ["factor_user_id", "efactor_email", "efactor_mobile"].forEach(function (name) {
                    var field = form.elements[name];
                    if (!field) return;
                    field.addEventListener("input", function () {
                        if (verifiedFactorUserId > 0 || identityBlockingError) {
                            resetVerification(
                                "Identity values changed. Employee will be created without a linked identity unless you verify again.",
                                "warning"
                            );
                            refreshIcons();
                        }
                    });
                });
            }

            document.addEventListener("keydown", function (event) {
                if (event.key === "Escape" && drawer && !drawer.hidden) {
                    closeDrawer();
                }
                if (event.key === 'Escape' && transferDrawer && !transferDrawer.hidden) closeTransfer();
                if (event.key === "Escape" && lifecycleModal && !lifecycleModal.hidden) closeLifecycleModal();
            });

            if (lifecycleBackdrop) {
                lifecycleBackdrop.addEventListener("click", closeLifecycleModal);
            }

            refreshIcons();
            applyFilters();
        })();
    </script>
</section>
