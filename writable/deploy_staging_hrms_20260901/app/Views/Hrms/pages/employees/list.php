<?php

/**
 * HRMS Employee List partial
 * File: app/Views/Hrms/pages/employee-list.php
 *
 * Premium DB-driven employee directory page.
 * - No dummy/fallback employee records are created here.
 * - Uses EMS global CSS variables for light/dark theme consistency.
 * - Designed to be injected into the HRMS index main-content area.
 */

if (!function_exists('esc')) {
    function esc($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('hrms_emp_site_url')) {
    function hrms_emp_site_url($path)
    {
        return function_exists('site_url') ? site_url($path) : '/' . ltrim((string) $path, '/');
    }
}

if (!function_exists('hrms_emp_public_photo')) {
    function hrms_emp_public_photo($path)
    {
        $path = trim((string) $path);
        if ($path === '') {
            return '';
        }
        if (preg_match('#^(https?:)?//#i', $path) || strpos($path, 'data:') === 0) {
            return $path;
        }
        return function_exists('base_url') ? base_url(ltrim($path, '/')) : '/' . ltrim($path, '/');
    }
}

if (!function_exists('hrms_emp_status_class')) {
    function hrms_emp_status_class($value)
    {
        $value = strtolower(trim((string) $value));
        $value = str_replace([' ', '/', '_'], '-', $value);
        return preg_replace('/[^a-z0-9\-]/', '', $value) ?: 'active';
    }
}

if (!function_exists('hrms_emp_raw_status')) {
    function hrms_emp_raw_status($value)
    {
        $status = strtolower(trim((string) $value));
        $status = str_replace([' ', '-'], '_', $status);

        switch ($status) {
            case 'inactive':
            case 'blocked':
            case 'resigned':
                return $status;
            default:
                return 'active';
        }
    }
}

if (!function_exists('hrms_emp_title_status')) {
    function hrms_emp_title_status($value)
    {
        return ucwords(str_replace('_', ' ', hrms_emp_raw_status($value)));
    }
}

if (!function_exists('hrms_emp_pick')) {
    function hrms_emp_pick(array $row, array $keys, $default = '')
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row) && $row[$key] !== null && $row[$key] !== '') {
                return $row[$key];
            }
        }

        return $default;
    }
}

if (!function_exists('hrms_emp_iso_date')) {
    function hrms_emp_iso_date($value)
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '-' || strtolower($value) === 'not assigned') {
            return '';
        }

        $ts = strtotime($value);
        return $ts ? date('Y-m-d', $ts) : '';
    }
}

if (!function_exists('hrms_emp_display_date')) {
    function hrms_emp_display_date($value)
    {
        $iso = hrms_emp_iso_date($value);
        return $iso !== '' ? date('M d, Y', strtotime($iso)) : 'Not set';
    }
}

if (!function_exists('hrms_emp_initials')) {
    function hrms_emp_initials($name)
    {
        $name = trim((string) $name);
        if ($name === '') {
            return 'NA';
        }

        $parts = preg_split('/\s+/', $name);
        $initials = '';

        foreach ($parts as $part) {
            if ($part !== '') {
                $initials .= strtoupper(substr($part, 0, 1));
            }
            if (strlen($initials) >= 2) {
                break;
            }
        }

        return $initials ?: 'NA';
    }
}

if (!function_exists('hrms_emp_split_name')) {
    function hrms_emp_split_name($fullName)
    {
        $fullName = trim((string) $fullName);
        if ($fullName === '') {
            return ['', ''];
        }

        $parts = preg_split('/\s+/', $fullName);
        $first = array_shift($parts) ?: '';
        $last = trim(implode(' ', $parts));

        return [$first, $last];
    }
}

if (!function_exists('hrms_emp_route_template')) {
    function hrms_emp_route_template($template, $fallbackPath)
    {
        $template = trim((string) $template);
        if ($template !== '') {
            return $template;
        }

        return hrms_emp_site_url($fallbackPath);
    }
}

if (!function_exists('hrms_emp_option_label')) {
    function hrms_emp_option_label(array $row, array $labelKeys, $fallback = 'Untitled')
    {
        $label = trim((string) hrms_emp_pick($row, $labelKeys, ''));
        return $label !== '' ? $label : $fallback;
    }
}

$todayLabel = $todayLabel ?? date('M d, Y');
$employees = is_array($employees ?? null) ? $employees : [];
$branchesRaw = is_array($branchesRaw ?? null) ? $branchesRaw : [];
$departmentsRaw = is_array($departmentsRaw ?? null) ? $departmentsRaw : [];
$designationsRaw = is_array($designationsRaw ?? null) ? $designationsRaw : [];
$rolesRaw = is_array($rolesRaw ?? null) ? $rolesRaw : [];
$summary = is_array($summary ?? null) ? $summary : [];
$directoryPermissions = is_array($directoryPermissions ?? null) ? $directoryPermissions : [];
$canCreateEmployee = !empty($directoryPermissions['can_create']);
$canEditEmployee = !empty($directoryPermissions['can_edit']);
$canExportEmployees = !empty($directoryPermissions['can_export']);
$canExportSensitive = !empty($directoryPermissions['can_export_sensitive']);
$canViewTestDemo = !empty($directoryPermissions['can_view_test_demo']);
$canSelectEmployees = !empty($directoryPermissions['can_select']);

$employeeCreateUrl = hrms_emp_route_template($employeeCreateUrl ?? '', 'hrms/admin/employees/store');
$employeeVerifyEfactorUrl = hrms_emp_route_template($employeeVerifyEfactorUrl ?? '', 'hrms/admin/employees/verify-efactor');
$employeeFactorDocumentTypesUrl = hrms_emp_route_template($employeeFactorDocumentTypesUrl ?? '', 'hrms/admin/employees/factor-assets/document-types');
$employeeFactorDocumentsUrl = hrms_emp_route_template($employeeFactorDocumentsUrl ?? '', 'hrms/admin/employees/factor-assets/{factorUserId}/documents');
$employeeFactorDocumentSaveUrl = hrms_emp_route_template($employeeFactorDocumentSaveUrl ?? '', 'hrms/admin/employees/factor-assets/{factorUserId}/documents/save');
$employeeFactorBankAccountsUrl = hrms_emp_route_template($employeeFactorBankAccountsUrl ?? '', 'hrms/admin/employees/factor-assets/{factorUserId}/bank-accounts');
$employeeFactorBankAccountSaveUrl = hrms_emp_route_template($employeeFactorBankAccountSaveUrl ?? '', 'hrms/admin/employees/factor-assets/{factorUserId}/bank-accounts/save');
$employeeFactorBankAccountDeleteUrl = hrms_emp_route_template($employeeFactorBankAccountDeleteUrl ?? '', 'hrms/admin/employees/factor-assets/{factorUserId}/bank-accounts/delete/{bankAccountId}');
$employeeIntakeLinkUrl = hrms_emp_route_template($employeeIntakeLinkUrl ?? '', 'hrms/admin/recruitment/setup/application-forms/create-link');

if (empty($employeeUpdateUrl ?? '')) {
    $employeeUpdateUrl = !empty($employeeUpdateBase ?? '')
        ? rtrim((string) $employeeUpdateBase, '/') . '/{id}'
        : hrms_emp_site_url('hrms/admin/employees/update/{id}');
}

if (empty($employeeDeactivateUrl ?? '')) {
    $employeeDeactivateUrl = !empty($employeeDeactivateBase ?? '')
        ? rtrim((string) $employeeDeactivateBase, '/') . '/{id}'
        : hrms_emp_site_url('hrms/admin/employees/deactivate/{id}');
}

if (empty($employeeDeleteUrl ?? '')) {
    $employeeDeleteUrl = !empty($employeeDeleteBase ?? '')
        ? rtrim((string) $employeeDeleteBase, '/') . '/{id}'
        : hrms_emp_site_url('hrms/admin/employees/delete/{id}');
}

$branchOptions = [];
foreach ($branchesRaw as $branch) {
    $id = (int) ($branch['id'] ?? 0);
    if ($id > 0) {
        $branchOptions[] = [
            'id' => $id,
            'label' => hrms_emp_option_label($branch, ['branch_name', 'name', 'title'], 'Branch #' . $id),
        ];
    }
}

$departmentOptions = [];
foreach ($departmentsRaw as $department) {
    $id = (int) ($department['id'] ?? 0);
    if ($id > 0) {
        $departmentOptions[] = [
            'id' => $id,
            'branch_id' => (int) ($department['branch_id'] ?? 0),
            'label' => hrms_emp_option_label($department, ['department_name', 'name', 'title'], 'Department #' . $id),
        ];
    }
}

$designationOptions = [];
foreach ($designationsRaw as $designation) {
    $id = (int) ($designation['id'] ?? 0);
    if ($id > 0) {
        $designationOptions[] = [
            'id' => $id,
            'department_id' => (int) ($designation['department_id'] ?? 0),
            'label' => hrms_emp_option_label($designation, ['designation_name', 'name', 'title'], 'Designation #' . $id),
        ];
    }
}

$branchFilterOptions = [];
foreach ($branchOptions as $option) {
    $label = trim((string) ($option['label'] ?? ''));
    if ($label !== '') {
        $branchFilterOptions[$label] = $label;
    }
}

$departmentFilterOptions = [];
foreach ($departmentOptions as $option) {
    $label = trim((string) ($option['label'] ?? ''));
    if ($label !== '') {
        $departmentFilterOptions[$label] = $label;
    }
}

$designationFilterOptions = [];
foreach ($designationOptions as $option) {
    $label = trim((string) ($option['label'] ?? ''));
    if ($label !== '') {
        $designationFilterOptions[$label] = $label;
    }
}

/*
 * Filter dropdowns are DB-driven.
 * If branch/department/designation option arrays are not passed by the controller,
 * derive labels from the already-loaded employee DB rows. This is not demo/fallback data.
 */
foreach ($employees as $employee) {
    $branchLabel = trim((string) hrms_emp_pick($employee, ['branch', 'branch_name'], ''));
    $departmentLabel = trim((string) hrms_emp_pick($employee, ['department', 'department_name'], ''));
    $designationLabel = trim((string) hrms_emp_pick($employee, ['designation', 'designation_name'], ''));

    if ($branchLabel !== '' && strtolower($branchLabel) !== 'not assigned') {
        $branchFilterOptions[$branchLabel] = $branchLabel;
    }

    if ($departmentLabel !== '' && strtolower($departmentLabel) !== 'not assigned') {
        $departmentFilterOptions[$departmentLabel] = $departmentLabel;
    }

    if ($designationLabel !== '' && strtolower($designationLabel) !== 'not assigned') {
        $designationFilterOptions[$designationLabel] = $designationLabel;
    }
}

ksort($branchFilterOptions);
ksort($departmentFilterOptions);
ksort($designationFilterOptions);

$totalEmployees = isset($totalEmployees) ? (int) $totalEmployees : count($employees);
$activeEmployees = (int) ($summary['active'] ?? 0);
$inactiveEmployees = (int) ($summary['inactive'] ?? 0);
$loginEnabled = (int) ($summary['login_enabled'] ?? 0);
$missingDevice = (int) ($summary['missing_device'] ?? 0);
$assignedEmployees = (int) ($summary['assigned'] ?? 0);
$approvedWorkforce = (int) ($summary['approved_workforce'] ?? 0);
$reviewRequired = (int) ($summary['review_required'] ?? 0);
$testDemoEmployees = (int) ($summary['test_demo'] ?? 0);

$currentMonth = date('Y-m');
$newHiresThisMonth = 0;
$tenureYears = [];
$activeDepartmentNames = [];
$structureReviewCount = 0;
$employeeRecords = [];

foreach ($employees as $employee) {
    $dbId = (int) hrms_emp_pick($employee, ['employee_id', 'db_id', 'user_id'], 0);
    $employeeCode = trim((string) hrms_emp_pick($employee, ['employee_code', 'id'], ''));
    $name = trim((string) hrms_emp_pick($employee, ['name', 'display_name'], ''));
    [$derivedFirst, $derivedLast] = hrms_emp_split_name($name);

    $firstName = trim((string) hrms_emp_pick($employee, ['first_name'], $derivedFirst));
    $lastName = trim((string) hrms_emp_pick($employee, ['last_name'], $derivedLast));
    $branchName = trim((string) hrms_emp_pick($employee, ['branch', 'branch_name'], 'Not Assigned'));
    $departmentName = trim((string) hrms_emp_pick($employee, ['department', 'department_name'], 'Not Assigned'));
    $designationName = trim((string) hrms_emp_pick($employee, ['designation', 'designation_name'], 'Not Assigned'));
    $statusRaw = hrms_emp_raw_status(hrms_emp_pick($employee, ['raw_status', 'status', 'employment_status'], 'active'));
    $joiningDate = hrms_emp_iso_date(hrms_emp_pick($employee, ['joining_date', 'joining'], ''));

    if ($joiningDate !== '') {
        if (date('Y-m', strtotime($joiningDate)) === $currentMonth) {
            $newHiresThisMonth++;
        }

        $days = max(0, (time() - strtotime($joiningDate)) / 86400);
        $tenureYears[] = $days / 365.25;
    }

    if ($statusRaw === 'active' && $departmentName !== '' && strtolower($departmentName) !== 'not assigned') {
        $activeDepartmentNames[$departmentName] = true;
    }

    $recordClassification = trim((string) hrms_emp_pick($employee, ['record_classification'], 'workforce'));
    $qualityState = trim((string) hrms_emp_pick($employee, ['quality_state'], 'review_required'));
    $organizationUnitName = trim((string) hrms_emp_pick($employee, ['organization_unit_name'], ''));
    $positionName = trim((string) hrms_emp_pick($employee, ['position_name'], ''));
    $seatCode = trim((string) hrms_emp_pick($employee, ['seat_code'], ''));
    $assignmentCount = (int) hrms_emp_pick($employee, ['active_primary_assignment_count'], 0);

    if ($statusRaw === 'active' && $qualityState !== 'ready' && $recordClassification !== 'test_demo') {
        $structureReviewCount++;
    }

    $employeeRecords[$dbId > 0 ? $dbId : $employeeCode] = [
        'employee_id' => $dbId,
        'employee_code' => $employeeCode,
        'first_name' => $firstName,
        'last_name' => $lastName,
        'display_name' => trim($firstName . ' ' . $lastName) ?: $name,
        'work_email' => (string) hrms_emp_pick($employee, ['work_email', 'email'], ''),
        'personal_email' => (string) hrms_emp_pick($employee, ['personal_email'], ''),
        'mobile' => (string) hrms_emp_pick($employee, ['mobile', 'phone'], ''),
        'biometric_code' => (string) hrms_emp_pick($employee, ['biometric_code', 'device_user_id'], ''),
        'branch_id' => (int) hrms_emp_pick($employee, ['branch_id'], 0),
        'department_id' => (int) hrms_emp_pick($employee, ['department_id'], 0),
        'designation_id' => (int) hrms_emp_pick($employee, ['designation_id'], 0),
        'branch_name' => $branchName,
        'department_name' => $departmentName,
        'designation_name' => $designationName,
        'organization_unit_name' => $organizationUnitName,
        'position_name' => $positionName,
        'seat_code' => $seatCode,
        'active_primary_assignment_count' => $assignmentCount,
        'record_classification' => $recordClassification,
        'quality_state' => $qualityState,
        'identity_status' => (string) hrms_emp_pick($employee, ['identity_status'], 'review_required'),
        'joining_date' => $joiningDate,
        'joining_label' => hrms_emp_display_date($joiningDate),
        'employment_type' => (string) hrms_emp_pick($employee, ['employment_type'], 'full_time'),
        'status' => $statusRaw,
        'can_login' => (int) hrms_emp_pick($employee, ['can_login'], 0),
        'factor_user_id' => (int) hrms_emp_pick($employee, ['factor_user_id'], 0),
        'factor_verified_at' => (string) hrms_emp_pick($employee, ['factor_verified_at'], ''),
        'external_email' => (string) hrms_emp_pick($employee, ['external_email'], ''),
        'profile_photo_path' => (string) hrms_emp_pick($employee, ['profile_photo_path', 'photo'], ''),
        'profile_photo_url' => hrms_emp_public_photo(hrms_emp_pick($employee, ['profile_photo_url', 'profile_photo_path', 'photo'], '')),
    ];
}

$avgTenure = count($tenureYears) > 0 ? round(array_sum($tenureYears) / count($tenureYears), 1) : 0;
$activeDepartments = count($departmentOptions) > 0 ? count($departmentOptions) : count($activeDepartmentNames);
$visibleEmployees = count($employees);

$employeeRecordsJson = json_encode(
    $employeeRecords,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE
);
if ($employeeRecordsJson === false) {
    log_message('error', 'HRMS employee list JSON encode failed: ' . json_last_error_msg());
    $employeeRecordsJson = '{}';
}

$hrmsEmpCsrfName = '';
$hrmsEmpCsrfHash = '';

if (function_exists('csrf_token')) {
    $hrmsEmpCsrfName = (string) csrf_token();
}

if (function_exists('csrf_hash')) {
    $hrmsEmpCsrfHash = (string) csrf_hash();
}

if (($hrmsEmpCsrfName === '' || $hrmsEmpCsrfHash === '') && function_exists('service')) {
    try {
        $hrmsEmpSecurity = service('security');
        if (is_object($hrmsEmpSecurity)) {
            if ($hrmsEmpCsrfName === '' && method_exists($hrmsEmpSecurity, 'getCSRFTokenName')) {
                $hrmsEmpCsrfName = (string) $hrmsEmpSecurity->getCSRFTokenName();
            }
            if ($hrmsEmpCsrfHash === '' && method_exists($hrmsEmpSecurity, 'getCSRFHash')) {
                $hrmsEmpCsrfHash = (string) $hrmsEmpSecurity->getCSRFHash();
            }
        }
    } catch (Throwable $e) {
        // Keep the view safe if security service is not available in this context.
    }
}

if (($hrmsEmpCsrfName === '' || $hrmsEmpCsrfHash === '') && function_exists('get_instance')) {
    try {
        $hrmsEmpCi = get_instance();
        if (isset($hrmsEmpCi->security) && is_object($hrmsEmpCi->security)) {
            if ($hrmsEmpCsrfName === '' && method_exists($hrmsEmpCi->security, 'get_csrf_token_name')) {
                $hrmsEmpCsrfName = (string) $hrmsEmpCi->security->get_csrf_token_name();
            }
            if ($hrmsEmpCsrfHash === '' && method_exists($hrmsEmpCi->security, 'get_csrf_hash')) {
                $hrmsEmpCsrfHash = (string) $hrmsEmpCi->security->get_csrf_hash();
            }
        }
    } catch (Throwable $e) {
        // Keep the view safe if legacy security service is not available.
    }
}

if ($hrmsEmpCsrfName === '') {
    $hrmsEmpCsrfName = 'rise_csrf_token';
}
?>

<section class="ems-employee-page" data-ems-employee-page data-csrf-name="<?= esc($hrmsEmpCsrfName); ?>" data-csrf-hash="<?= esc($hrmsEmpCsrfHash); ?>">
    <style>
        .ems-employee-page {
            --emp-card: var(--ems-surface);
            --emp-card-soft: var(--ems-surface-soft);
            --emp-control: var(--ems-control-bg);
            --emp-control-hover: var(--ems-control-hover-bg);
            --emp-text: var(--ems-text);
            --emp-text-deep: var(--ems-text-deep);
            --emp-muted: var(--ems-muted);
            --emp-muted-2: var(--ems-muted-2);
            --emp-border: var(--ems-border);
            --emp-border-card: var(--ems-border-card);
            --emp-border-control: var(--ems-border-control);
            --emp-border-control-hover: var(--ems-border-control-hover);
            --emp-primary: var(--ems-primary);
            --emp-primary-dark: var(--ems-primary-dark);
            --emp-primary-soft: var(--ems-primary-soft);
            --emp-primary-gradient: var(--ems-primary-gradient);
            --emp-green: var(--ems-green);
            --emp-red: var(--ems-red);
            --emp-orange: var(--ems-orange);
            --emp-blue: var(--ems-blue);
            --emp-on-primary: var(--ems-surface);
            --emp-shadow: var(--ems-shadow-card);
            --emp-shadow-hover: var(--ems-shadow-card-hover);
            --emp-shadow-focus: var(--ems-shadow-focus);
            --emp-radius-xl: var(--ems-radius-xl);
            --emp-radius-lg: var(--ems-radius-lg);
            --emp-radius-md: var(--ems-radius-md);
            width: 100%;
            max-width: 100%;
            min-width: 0;
            overflow-x: clip;
            color: var(--emp-text);
        }

        .ems-employee-page *,
        .ems-employee-page *::before,
        .ems-employee-page *::after {
            box-sizing: border-box;
        }

        .emp-page-shell {
            width: 100%;
            max-width: 100%;
            min-width: 0;
            display: grid;
            gap: 18px;
        }

        .emp-page-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            padding: 2px 0 4px;
        }

        .emp-title h1 {
            margin: 0;
            color: var(--emp-text-deep);
            font-size: clamp(22px, 2.1vw, 30px);
            font-weight: 650;
            letter-spacing: -0.045em;
            line-height: 1.05;
        }

        .emp-title-meta {
            margin-top: 8px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--emp-muted);
            font-size: 12px;
            font-weight: 600;
        }

        .emp-title-meta svg {
            width: 15px;
            height: 15px;
            color: var(--emp-primary);
        }

        .emp-actions,
        .emp-row-actions,
        .emp-pagination,
        .emp-filter-actions,
        .emp-modal-actions,
        .emp-tabs {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .emp-btn,
        .emp-icon-btn,
        .emp-page-btn,
        .emp-filter-select,
        .emp-input,
        .emp-select,
        .emp-textarea {
            border: 1px solid var(--emp-border-control);
            background: var(--emp-card);
            color: var(--emp-text-deep);
            outline: 0;
            transition: transform .18s ease, border-color .18s ease, background .18s ease, box-shadow .18s ease, color .18s ease;
        }

        .emp-btn {
            min-height: 42px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 0 15px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
        }

        .emp-btn:hover,
        .emp-icon-btn:hover,
        .emp-page-btn:hover {
            transform: translateY(-1px);
            background: var(--emp-control-hover);
            border-color: var(--emp-border-control-hover);
        }

        .emp-btn-primary {
            border-color: transparent;
            color: var(--emp-on-primary);
            background: var(--emp-primary-gradient);
            box-shadow: 0 12px 22px color-mix(in srgb, var(--emp-primary) 18%, transparent);
        }

        .emp-btn-primary:hover {
            background: var(--emp-primary-gradient);
        }

        .emp-btn-danger {
            color: var(--emp-red);
            background: color-mix(in srgb, var(--emp-red) 7%, var(--emp-card));
        }

        .emp-btn svg,
        .emp-icon-btn svg,
        .emp-page-btn svg {
            width: 17px;
            height: 17px;
        }

        .emp-metrics-card,
        .emp-directory-card {
            width: 100%;
            max-width: 100%;
            min-width: 0;
            border: 1px solid var(--emp-border-card);
            border-radius: 8px;
            background: var(--emp-card);
            box-shadow: var(--emp-shadow);
            overflow: visible;
        }

        .emp-metrics-card {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            overflow: hidden;
        }

        .emp-metric {
            position: relative;
            min-width: 0;
            padding: 21px 24px;
            display: grid;
            gap: 8px;
        }

        .emp-metric:not(:last-child) {
            border-right: 1px solid var(--emp-border);
        }

        .emp-metric-label {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--emp-muted);
            font-size: 12px;
            font-weight: 600;
        }

        .emp-metric-label svg {
            width: 16px;
            height: 16px;
            color: var(--emp-primary);
        }

        .emp-metric strong {
            color: var(--emp-text-deep);
            font-size: clamp(25px, 3vw, 35px);
            font-weight: 600;
            letter-spacing: -0.055em;
            line-height: 1;
        }

        .emp-metric small {
            color: var(--emp-muted-2);
            font-size: 12px;
            font-weight: 550;
        }

        .emp-metric .emp-good {
            color: var(--emp-primary);
            font-weight: 650;
        }

        .emp-metric .emp-bad {
            color: var(--emp-red);
            font-weight: 650;
        }

        .emp-directory-head {
            display: grid;
            grid-template-columns: minmax(190px, auto) minmax(0, 1fr);
            align-items: center;
            gap: 14px;
            padding: 18px 20px;
            border-bottom: 1px solid var(--emp-border);
        }

        .emp-directory-title {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
            color: var(--emp-muted);
            font-size: 13px;
            font-weight: 600;
        }

        .emp-directory-title b {
            color: var(--emp-text-deep);
            font-weight: 600;
        }

        .emp-directory-title svg {
            width: 18px;
            height: 18px;
            color: var(--emp-primary);
        }

        .emp-selected-count {
            color: var(--emp-primary);
            font-weight: 600;
        }

        .emp-filter-bar {
            width: 100%;
            min-width: 0;
            display: grid;
            grid-template-columns:
                minmax(220px, 1.25fr) minmax(130px, .75fr) minmax(150px, .85fr) minmax(150px, .85fr) minmax(125px, .65fr) auto;
            gap: 10px;
            align-items: center;
        }

        .emp-search-wrap {
            position: relative;
            min-width: 0;
        }

        .emp-search-wrap svg {
            position: absolute;
            left: 13px;
            top: 50%;
            transform: translateY(-50%);
            width: 17px;
            height: 17px;
            color: var(--emp-muted);
            pointer-events: none;
        }

        .emp-search-wrap .emp-input {
            padding-left: 40px;
        }

        .emp-input,
        .emp-select,
        .emp-filter-select,
        .emp-textarea {
            width: 100%;
            min-height: 42px;
            border-radius: 8px;
            padding: 0 13px;
            font-size: 13px;
            font-weight: 550;
        }

        .emp-input:focus,
        .emp-select:focus,
        .emp-filter-select:focus,
        .emp-textarea:focus {
            border-color: var(--emp-primary);
            box-shadow: var(--emp-shadow-focus);
            background: var(--emp-card);
        }

        .emp-textarea {
            min-height: 88px;
            resize: vertical;
            padding: 12px 13px;
            line-height: 1.5;
        }

        .emp-table-frame {
            width: 100%;
            max-width: 100%;
            min-width: 0;
            overflow: visible;
        }

        .emp-table {
            width: 100%;
            max-width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
        }

        .emp-table th {
            height: 48px;
            padding: 0 18px;
            background: var(--emp-card-soft);
            border-bottom: 1px solid var(--emp-border);
            color: var(--emp-muted);
            text-align: left;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
        }

        .emp-table th[data-sort] {
            cursor: pointer;
        }

        .emp-table th[data-sort] svg {
            display: inline-block;
            width: 12px;
            height: 12px;
            margin-left: 5px;
            vertical-align: -2px;
            opacity: .62;
        }

        .emp-table td {
            padding: 14px 18px;
            border-bottom: 1px solid var(--emp-border);
            color: var(--emp-text);
            font-size: 13px;
            font-weight: 550;
            vertical-align: middle;
            min-width: 0;
        }

        .emp-table tbody tr {
            transition: background .16s ease;
        }

        .emp-table tbody tr:hover {
            background: color-mix(in srgb, var(--emp-primary) 4%, transparent);
        }

        .emp-table tbody tr:last-child td {
            border-bottom: 0;
        }

        .emp-table.is-compact td {
            padding-top: 10px;
            padding-bottom: 10px;
        }

        .emp-col-check {
            width: 46px;
        }

        .emp-col-employee {
            width: 30%;
        }

        .emp-col-dept {
            width: 18%;
        }

        .emp-col-role {
            width: 19%;
        }

        .emp-col-status {
            width: 120px;
        }

        .emp-col-join {
            width: 132px;
        }

        .emp-col-actions {
            width: 82px;
            text-align: right !important;
        }

        .emp-check {
            width: 16px;
            height: 16px;
            accent-color: var(--emp-primary);
        }

        .emp-person {
            min-width: 0;
            display: flex;
            align-items: center;
            gap: 11px;
        }

        .emp-avatar {
            width: 36px;
            height: 36px;
            flex: 0 0 36px;
            border-radius: 8px;
            display: grid;
            place-items: center;
            color: var(--emp-primary);
            background: color-mix(in srgb, var(--emp-primary) 12%, var(--emp-card));
            border: 1px solid color-mix(in srgb, var(--emp-primary) 16%, var(--emp-border));
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            padding: 0;
            overflow: hidden;
            line-height: 1;
        }

        .emp-avatar img {
            width: 100%;
            height: 100%;
            display: block;
            object-fit: cover;
            border-radius: inherit;
        }

        button.emp-avatar:hover {
            background: color-mix(in srgb, var(--emp-primary) 18%, var(--emp-card));
            transform: translateY(-1px);
        }

        .emp-person-main {
            min-width: 0;
        }

        .emp-name {
            display: block;
            color: var(--emp-text-deep);
            font-size: 13.5px;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .emp-name-action {
            width: 100%;
            padding: 0;
            border: 0;
            background: transparent;
            text-align: left;
            cursor: pointer;
        }

        .emp-name-action:hover {
            color: var(--emp-primary);
        }

        .emp-code {
            display: block;
            margin-top: 3px;
            color: var(--emp-muted);
            font-size: 11.5px;
            font-weight: 550;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .emp-cell-main {
            display: block;
            color: var(--emp-text-deep);
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .emp-cell-sub {
            display: block;
            margin-top: 3px;
            color: var(--emp-muted);
            font-size: 11.5px;
            font-weight: 550;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .emp-badge {
            min-height: 28px;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 0 10px;
            border-radius: 5px;
            color: var(--emp-green);
            background: color-mix(in srgb, var(--emp-green) 12%, var(--emp-card));
            font-size: 11.5px;
            font-weight: 650;
            white-space: nowrap;
        }

        .emp-badge::before {
            content: "";
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: currentColor;
        }

        .emp-badge.inactive,
        .emp-badge.blocked,
        .emp-badge.resigned {
            color: var(--emp-red);
            background: color-mix(in srgb, var(--emp-red) 10%, var(--emp-card));
        }

        .emp-badge.probation,
        .emp-badge.on-probation {
            color: var(--emp-orange);
            background: color-mix(in srgb, var(--emp-orange) 13%, var(--emp-card));
        }

        .emp-row-actions {
            justify-content: flex-end;
            position: relative;
        }

        .emp-icon-btn {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            display: inline-grid;
            place-items: center;
            cursor: pointer;
        }

        .emp-action-menu {
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            z-index: 40;
            width: 218px;
            padding: 8px;
            border: 1px solid var(--emp-border-card);
            border-radius: 8px;
            background: var(--emp-card);
            box-shadow: var(--emp-shadow-hover);
            display: none;
        }

        .emp-action-menu.is-open {
            display: block;
        }

        .emp-action-menu button {
            width: 100%;
            min-height: 39px;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: var(--emp-text);
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 0 10px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            text-align: left;
        }

        .emp-action-menu button:hover {
            background: var(--emp-control-hover);
            color: var(--emp-primary);
        }

        .emp-action-menu .is-danger {
            color: var(--emp-red);
        }

        .emp-action-menu hr {
            margin: 7px 4px;
            border: 0;
            border-top: 1px solid var(--emp-border);
        }

        .emp-action-menu svg {
            width: 16px;
            height: 16px;
        }

        .emp-empty {
            display: none;
            margin: 18px;
            padding: 34px 22px;
            border: 1px dashed var(--emp-border-card);
            border-radius: 8px;
            background: var(--emp-card-soft);
            color: var(--emp-muted);
            text-align: center;
            font-size: 13px;
            font-weight: 600;
        }

        .emp-empty.is-visible {
            display: block;
        }

        .emp-empty svg {
            width: 30px;
            height: 30px;
            margin: 0 auto 10px;
            color: var(--emp-primary);
        }

        .emp-footer {
            min-height: 66px;
            padding: 14px 18px;
            border-top: 1px solid var(--emp-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            color: var(--emp-muted);
            font-size: 12.5px;
            font-weight: 600;
        }

        .emp-pagination {
            justify-content: flex-end;
        }

        .emp-page-btn {
            min-width: 34px;
            height: 34px;
            padding: 0 10px;
            border-radius: 8px;
            display: inline-grid;
            place-items: center;
            cursor: pointer;
            font-size: 12.5px;
            font-weight: 600;
        }

        .emp-page-btn.is-active {
            color: var(--emp-on-primary);
            border-color: transparent;
            background: var(--emp-primary-gradient);
        }

        .emp-page-size {
            width: auto;
            min-width: 104px;
            min-height: 34px;
            border-radius: 8px;
        }

        .emp-toast {
            position: fixed;
            left: calc(var(--sidebar-w, 280px) + 24px);
            bottom: 24px;
            z-index: 10100;
            max-width: min(420px, calc(100vw - 48px));
            padding: 13px 15px;
            border: 1px solid var(--emp-border-card);
            border-radius: 8px;
            background: var(--emp-card);
            box-shadow: var(--emp-shadow-hover);
            color: var(--emp-text-deep);
            font-size: 13px;
            font-weight: 600;
            display: none;
        }

        .emp-toast.is-visible {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .emp-toast.is-error {
            color: var(--emp-red);
        }

        .emp-modal {
            position: fixed;
            top: var(--ems-navbar-h, 78px);
            left: var(--sidebar-w, 280px);
            right: 0;
            bottom: 0;
            z-index: 10000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: clamp(12px, 3vw, 32px);
            overflow: auto;
        }

        .emp-modal.is-open {
            display: flex;
        }

        .emp-modal-backdrop {
            position: fixed;
            top: var(--ems-navbar-h, 78px);
            left: var(--sidebar-w, 280px);
            right: 0;
            bottom: 0;
            background: var(--ems-backdrop-bg);
            backdrop-filter: blur(10px);
        }

        .emp-modal-card {
            position: relative;
            z-index: 1;
            width: min(1040px, 100%);
            max-height: min(86vh, 860px);
            border: 1px solid var(--emp-border-card);
            border-radius: 8px;
            background: var(--emp-card);
            box-shadow: 0 24px 70px color-mix(in srgb, var(--emp-text-deep) 18%, transparent);
            overflow: hidden;
        }

        .emp-modal-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 18px;
            padding: 24px 28px 18px;
            border-bottom: 1px solid var(--emp-border);
            background:
                radial-gradient(circle at 8% 0%, color-mix(in srgb, var(--emp-primary) 11%, transparent) 0 34%, transparent 35%),
                linear-gradient(135deg, var(--emp-card), var(--emp-card-soft));
        }

        .emp-modal-kicker {
            color: var(--emp-primary);
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .emp-modal-head h2 {
            margin: 6px 0 0;
            color: var(--emp-text-deep);
            font-size: clamp(21px, 2vw, 27px);
            font-weight: 600;
            letter-spacing: -0.04em;
        }

        .emp-modal-head p {
            margin: 7px 0 0;
            color: var(--emp-muted);
            font-size: 13px;
            font-weight: 550;
            line-height: 1.55;
        }

        .emp-modal-close {
            width: 42px;
            height: 42px;
            border-radius: 8px;
            border: 1px solid var(--emp-border-control);
            background: var(--emp-card);
            color: var(--emp-text-deep);
            display: grid;
            place-items: center;
            cursor: pointer;
            flex: 0 0 auto;
        }

        .emp-modal-close:hover {
            background: var(--emp-control-hover);
        }

        .emp-form {
            max-height: calc(min(86vh, 860px) - 112px);
            overflow: auto;
        }

        .emp-tabs {
            padding: 0 28px;
            border-bottom: 1px solid var(--emp-border);
            background: var(--emp-card);
            gap: 0;
        }

        .emp-tab-btn {
            min-height: 54px;
            border: 0;
            border-bottom: 2px solid transparent;
            background: transparent;
            color: var(--emp-muted);
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 0 18px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .emp-tab-btn span {
            width: 22px;
            height: 22px;
            border-radius: 5px;
            display: grid;
            place-items: center;
            border: 1px solid var(--emp-border-control);
            font-size: 11px;
        }

        .emp-tab-btn.is-active {
            color: var(--emp-primary);
            border-bottom-color: var(--emp-primary);
        }

        .emp-tab-btn.is-active span {
            color: var(--emp-on-primary);
            border-color: transparent;
            background: var(--emp-primary-gradient);
        }

        .emp-form-body {
            padding: 24px 28px 10px;
        }

        .emp-form-section {
            display: none;
        }

        .emp-form-section.is-active {
            display: block;
        }

        .emp-section-title {
            margin: 0 0 18px;
            color: var(--emp-text-deep);
            font-size: 17px;
            font-weight: 600;
            letter-spacing: -0.025em;
        }

        .emp-form-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
        }

        .emp-field.full {
            grid-column: 1 / -1;
        }

        .emp-field.double {
            grid-column: span 2;
        }

        .emp-field label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 8px;
            color: var(--emp-muted);
            font-size: 12px;
            font-weight: 650;
        }

        .emp-field label b {
            color: var(--emp-red);
        }

        .emp-help {
            margin-top: 7px;
            color: var(--emp-muted-2);
            font-size: 11.5px;
            font-weight: 550;
            line-height: 1.45;
        }

        .emp-system-note {
            min-height: 42px;
            display: flex;
            align-items: center;
            padding: 0 12px;
            border: 1px solid var(--emp-border-control);
            border-radius: 6px;
            background: var(--emp-card-soft);
            color: var(--emp-muted);
            font-size: 12px;
            font-weight: 560;
            line-height: 1.35;
        }

        .emp-efactor-card {
            border: 1px solid var(--emp-border-control);
            border-radius: 8px;
            background: var(--emp-card-soft);
            padding: 12px;
        }

        .emp-efactor-grid {
            display: grid;
            grid-template-columns: minmax(120px, .7fr) minmax(160px, 1fr) minmax(150px, 1fr) auto;
            gap: 10px;
            align-items: center;
        }

        .emp-efactor-status {
            margin-top: 8px;
            color: var(--emp-muted-2);
            font-size: 12px;
            font-weight: 560;
        }

        .emp-efactor-status.is-verified {
            color: var(--emp-green);
        }

        .emp-efactor-status.is-error {
            color: var(--emp-red);
        }

        .emp-switch {
            min-height: 52px;
            padding: 0 14px;
            border: 1px solid var(--emp-border-control);
            border-radius: 8px;
            background: var(--emp-card-soft);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .emp-switch strong {
            color: var(--emp-text-deep);
            font-size: 13px;
            font-weight: 600;
        }

        .emp-switch small {
            display: block;
            margin-top: 3px;
            color: var(--emp-muted);
            font-size: 11.5px;
            font-weight: 550;
        }

        .emp-switch input {
            width: 18px;
            height: 18px;
            accent-color: var(--emp-primary);
        }
        .emp-assets-panel {
            display: grid;
            gap: 14px;
        }

        .emp-assets-gate,
        .emp-doc-editor,
        .emp-doc-list-panel {
            border: 1px solid var(--emp-border-control);
            border-radius: 8px;
            background: var(--emp-card-soft);
            padding: 14px;
        }

        .emp-assets-gate {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            color: var(--emp-muted);
            font-size: 12.5px;
            font-weight: 500;
            line-height: 1.5;
        }

        .emp-assets-gate strong {
            display: block;
            color: var(--emp-text-deep);
            font-size: 13px;
            font-weight: 600;
        }

        .emp-assets-gate.is-ready {
            color: var(--emp-green);
        }

        .emp-doc-editor[aria-disabled="true"] {
            opacity: .72;
            pointer-events: none;
            position: relative;
        }

        .emp-assets-panel.is-locked .emp-doc-editor,
        .emp-assets-panel.is-locked .emp-doc-list-panel {
            filter: grayscale(.12);
        }

        .emp-doc-test-note.is-ready {
            border-color: color-mix(in srgb, var(--emp-green) 28%, var(--emp-border-control));
            color: var(--emp-green);
            background: var(--emp-card);
        }

        .emp-doc-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 12px;
        }

        .emp-doc-title {
            margin: 0;
            color: var(--emp-text-deep);
            font-size: 14px;
            font-weight: 600;
        }

        .emp-doc-note {
            margin: 3px 0 0;
            color: var(--emp-muted);
            font-size: 12px;
            font-weight: 500;
        }

        .emp-doc-test-note,
        .emp-doc-schema-summary {
            margin-top: 8px;
            padding: 10px 12px;
            border: 1px solid var(--emp-border-control);
            border-radius: 6px;
            background: var(--emp-card);
            color: var(--emp-muted);
            font-size: 12px;
            font-weight: 500;
            line-height: 1.5;
        }

        .emp-doc-test-note strong,
        .emp-doc-schema-summary strong {
            color: var(--emp-text-deep);
            font-weight: 600;
        }

        .emp-doc-dynamic-grid,
        .emp-doc-file-grid {
            grid-column: 1 / -1;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            min-width: 0;
        }

        .emp-doc-file-grid {
            padding-top: 2px;
        }

        .emp-doc-file-slot {
            min-width: 0;
            display: grid;
            gap: 6px;
            padding: 10px;
            border: 1px dashed var(--emp-border-control);
            border-radius: 8px;
            background: var(--emp-card);
        }

        .emp-doc-file-slot strong {
            color: var(--emp-text-deep);
            font-size: 12.5px;
            font-weight: 600;
        }

        .emp-doc-file-slot span,
        .emp-doc-field-help {
            color: var(--emp-muted);
            font-size: 11.5px;
            font-weight: 500;
            line-height: 1.45;
        }

        .emp-doc-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
        }

        .emp-doc-grid .emp-field.full {
            grid-column: 1 / -1;
        }

        .emp-doc-grid .emp-field.double,
        .emp-doc-dynamic-grid .emp-field.double,
        .emp-doc-file-grid .emp-doc-file-slot.double {
            grid-column: span 2;
        }

        .emp-doc-dynamic-grid .emp-field.full,
        .emp-doc-file-grid .emp-doc-file-slot.full {
            grid-column: 1 / -1;
        }

        .emp-doc-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 12px;
        }

        .emp-doc-list {
            display: grid;
            gap: 10px;
            max-height: 280px;
            overflow-y: auto;
            padding-right: 4px;
        }

        .emp-doc-card {
            border: 1px solid var(--emp-border-control);
            border-radius: 8px;
            background: var(--emp-card);
            padding: 12px;
            display: grid;
            gap: 8px;
        }

        .emp-doc-card-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
        }

        .emp-doc-card strong {
            color: var(--emp-text-deep);
            font-size: 13px;
            font-weight: 600;
        }

        .emp-doc-card small {
            color: var(--emp-muted);
            font-size: 11.5px;
            font-weight: 500;
        }

        .emp-doc-detail-list {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 6px;
        }

        .emp-doc-detail-item {
            min-width: 0;
            padding: 7px 8px;
            border: 1px solid var(--emp-border-control);
            border-radius: 6px;
            background: var(--emp-card-soft);
        }

        .emp-doc-detail-item span {
            display: block;
            color: var(--emp-muted);
            font-size: 10.5px;
            font-weight: 500;
        }

        .emp-doc-detail-item strong {
            display: block;
            margin-top: 2px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            color: var(--emp-text-deep);
            font-size: 11.5px;
            font-weight: 600;
        }

        .emp-doc-file-list {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .emp-doc-file {
            min-height: 28px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 0 8px;
            border: 1px solid var(--emp-border-control);
            border-radius: 6px;
            background: var(--emp-card-soft);
            color: var(--emp-muted);
            font-size: 11.5px;
            font-weight: 500;
        }

        .emp-doc-file svg {
            width: 14px;
            height: 14px;
        }

        .emp-status-chip {
            display: inline-flex;
            align-items: center;
            min-height: 22px;
            padding: 0 7px;
            border-radius: 5px;
            background: var(--emp-primary-soft);
            color: var(--emp-primary);
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .emp-status-chip.is-pending,
        .emp-status-chip.is-not-submitted {
            color: var(--emp-orange);
            background: color-mix(in srgb, var(--emp-orange) 10%, var(--emp-card));
        }

        .emp-status-chip.is-verified {
            color: var(--emp-green);
            background: color-mix(in srgb, var(--emp-green) 10%, var(--emp-card));
        }

        .emp-status-chip.is-rejected,
        .emp-status-chip.is-expired {
            color: var(--emp-red);
            background: color-mix(in srgb, var(--emp-red) 10%, var(--emp-card));
        }

        .emp-assets-empty {
            border: 1px dashed var(--emp-border-control);
            border-radius: 8px;
            background: var(--emp-card-soft);
            color: var(--emp-muted);
            padding: 18px;
            text-align: center;
            font-size: 12.5px;
            font-weight: 500;
        }


        .emp-form-footer {
            position: sticky;
            bottom: 0;
            z-index: 3;
            margin-top: 18px;
            padding: 18px 28px;
            border-top: 1px solid var(--emp-border);
            background: color-mix(in srgb, var(--emp-card) 92%, transparent);
            backdrop-filter: blur(12px);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
        }

        .emp-form-note {
            color: var(--emp-muted);
            font-size: 12px;
            font-weight: 660;
            line-height: 1.45;
        }

        .emp-form-note b {
            color: var(--emp-red);
        }



        .emp-col-actions {
            width: 172px;
            text-align: right !important;
        }

        .emp-row-actions {
            justify-content: flex-end;
            position: relative;
            flex-wrap: nowrap;
            gap: 7px;
        }

        .emp-icon-btn.is-soft-danger {
            color: var(--emp-red);
            background: color-mix(in srgb, var(--emp-red) 7%, var(--emp-card));
            border-color: color-mix(in srgb, var(--emp-red) 18%, var(--emp-border-control));
        }

        .emp-icon-btn.is-warning {
            color: var(--emp-orange);
            background: color-mix(in srgb, var(--emp-orange) 9%, var(--emp-card));
            border-color: color-mix(in srgb, var(--emp-orange) 20%, var(--emp-border-control));
        }

        .emp-icon-btn.is-soft-danger:hover,
        .emp-icon-btn.is-warning:hover {
            transform: translateY(-1px);
        }

        @media (max-width: 1180px) {
            .emp-metrics-card {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .emp-metric:nth-child(2) {
                border-right: 0;
            }

            .emp-metric:nth-child(-n+2) {
                border-bottom: 1px solid var(--emp-border);
            }

            .emp-filter-bar {
                grid-template-columns: 1fr 1fr;
            }

            .emp-col-join {
                display: none;
            }
        }

        @media (max-width: 980px) {

            .emp-page-head,
            .emp-directory-head,
            .emp-footer {
                align-items: stretch;
                flex-direction: column;
            }

            .emp-actions {
                justify-content: flex-start;
            }

            .emp-filter-bar {
                grid-template-columns: 1fr;
            }

            .emp-col-dept {
                display: none;
            }

            .emp-modal,
            .emp-modal-backdrop {
                left: 0;
                top: var(--ems-navbar-mobile-h, 72px);
            }

            .emp-toast {
                left: 16px;
                right: 16px;
            }
        }

        @media (max-width: 760px) {
            .emp-actions>.emp-btn {
                flex: 1 1 calc(50% - 6px);
            }

            .emp-actions>.emp-btn-primary {
                flex-basis: 100%;
            }

            .emp-metrics-card {
                grid-template-columns: 1fr;
            }

            .emp-metric {
                border-right: 0 !important;
            }

            .emp-metric:not(:last-child) {
                border-bottom: 1px solid var(--emp-border);
            }

            .emp-table thead {
                display: none;
            }

            .emp-table,
            .emp-table tbody,
            .emp-table tr,
            .emp-table td {
                display: block;
                width: 100%;
            }

            .emp-table tbody {
                padding: 10px;
                display: grid;
                gap: 10px;
            }

            .emp-table tr {
                border: 1px solid var(--emp-border-card);
                border-radius: 8px;
                background: var(--emp-card);
                overflow: visible;
            }

            .emp-table td {
                border-bottom: 0;
                padding: 10px 14px;
            }

            .emp-table td.emp-mobile-hide {
                display: none;
            }

            .emp-table td[data-mobile-label] {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 16px;
            }

            .emp-table td[data-mobile-label]::before {
                content: attr(data-mobile-label);
                color: var(--emp-muted);
                font-size: 11.5px;
                font-weight: 600;
            }

            .emp-table td.emp-mobile-main {
                padding-top: 14px;
            }

            .emp-row-actions {
                justify-content: flex-start;
            }

            .emp-action-menu {
                left: 0;
                right: auto;
            }

            .emp-form-grid {
                grid-template-columns: 1fr;
            }

            .emp-field.double {
                grid-column: auto;
            }

            .emp-tabs {
                overflow-x: auto;
                flex-wrap: nowrap;
                padding: 0 16px;
            }

            .emp-tab-btn {
                flex: 0 0 auto;
                padding: 0 13px;
            }

            .emp-modal-card {
                border-radius: 8px;
            }

            .emp-modal-head,
            .emp-form-body,
            .emp-form-footer {
                padding-left: 18px;
                padding-right: 18px;
            }

            .emp-form-footer {
                align-items: stretch;
                flex-direction: column;
            }

            .emp-modal-actions {
                width: 100%;
            }

            .emp-modal-actions .emp-btn {
                flex: 1;
            }
        }

        @media (max-width: 520px) {
            .emp-actions>.emp-btn {
                flex-basis: 100%;
            }

            .emp-directory-title {
                align-items: flex-start;
                flex-direction: column;
            }

            .emp-pagination {
                justify-content: flex-start;
            }

            .emp-page-size {
                width: 100%;
            }
        }

        /* ─────────────────────────────────────────────────────────
           Department-style Employee Stat Cards
           Matches the independent card style used in Departments.
        ───────────────────────────────────────────────────────── */
        .emp-metrics-card {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
            border: 0;
            border-radius: 0;
            background: transparent;
            box-shadow: none;
            overflow: visible;
        }

        .emp-metric {
            min-height: 156px;
            padding: 28px;
            border: 1px solid var(--emp-border-card);
            border-radius: var(--emp-radius-xl);
            background: var(--emp-card);
            box-shadow: var(--emp-shadow);
            display: flex;
            align-items: center;
            gap: 22px;
            transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
        }

        .emp-metric:hover {
            transform: translateY(-2px);
            box-shadow: var(--emp-shadow-hover);
            border-color: var(--emp-border-control-hover);
        }

        .emp-metric:not(:last-child) {
            border-right: 1px solid var(--emp-border-card);
        }

        .emp-stat-icon {
            width: 70px;
            height: 70px;
            border-radius: 8px;
            display: grid;
            place-items: center;
            flex: 0 0 auto;
            color: var(--emp-primary);
            background: color-mix(in srgb, var(--emp-primary) 13%, var(--emp-card));
        }

        .emp-stat-icon.green {
            color: var(--emp-green);
            background: color-mix(in srgb, var(--emp-green) 14%, var(--emp-card));
        }

        .emp-stat-icon.orange {
            color: var(--emp-orange);
            background: color-mix(in srgb, var(--emp-orange) 16%, var(--emp-card));
        }

        .emp-stat-icon.blue {
            color: var(--emp-blue);
            background: color-mix(in srgb, var(--emp-blue) 13%, var(--emp-card));
        }

        .emp-stat-icon svg {
            width: 32px;
            height: 32px;
        }

        .emp-stat-copy {
            min-width: 0;
        }

        .emp-stat-label {
            display: block;
            color: var(--emp-muted);
            font-size: 12px;
            font-weight: 600;
        }

        .emp-metric strong {
            display: block;
            margin-top: 10px;
            color: var(--emp-text);
            font-size: 34px;
            font-weight: 600;
            letter-spacing: -0.05em;
            line-height: 1;
        }

        .emp-metric small {
            display: block;
            margin-top: 12px;
            color: var(--emp-muted);
            font-size: 12px;
            font-weight: 650;
            line-height: 1.35;
        }

        @media (max-width: 1180px) {
            .emp-metrics-card {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .emp-metric:nth-child(2),
            .emp-metric:nth-child(-n+2),
            .emp-metric:not(:last-child) {
                border-right: 1px solid var(--emp-border-card);
                border-bottom: 1px solid var(--emp-border-card);
            }
        }

        @media (max-width: 760px) {
            .emp-metrics-card {
                grid-template-columns: 1fr;
            }

            .emp-metric {
                min-height: 132px;
                padding: 22px;
                gap: 16px;
            }

            .emp-stat-icon {
                width: 56px;
                height: 56px;
            }

            .emp-stat-icon svg {
                width: 26px;
                height: 26px;
            }
        }

        /* ─────────────────────────────────────────────────────────
           FINAL FILTER TOOLBAR OVERRIDE
           Desktop: Search + Branch + Designation + Department + Status in one row.
           Tablet/mobile: wraps cleanly.
        ───────────────────────────────────────────────────────── */
        .emp-directory-head {
            display: block;
            padding: 20px 22px;
            border-bottom: 1px solid var(--emp-border);
            background:
                radial-gradient(circle at 0% 0%, color-mix(in srgb, var(--emp-primary) 7%, transparent) 0 28%, transparent 29%),
                var(--emp-card);
        }

        .emp-directory-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
            min-width: 0;
            color: var(--emp-muted);
            font-size: 13px;
            font-weight: 600;
        }

        .emp-filter-bar {
            width: 100%;
            min-width: 0;
            display: grid;
            grid-template-columns:
                minmax(240px, 1.45fr) minmax(140px, .85fr) minmax(160px, .95fr) minmax(160px, .95fr) minmax(130px, .75fr);
            gap: 12px;
            align-items: center;
            padding: 14px;
            border: 1px solid var(--emp-border-card);
            border-radius: 8px;
            background: linear-gradient(135deg, var(--emp-card-soft), var(--emp-card));
            box-shadow: inset 0 1px 0 color-mix(in srgb, var(--emp-card) 80%, transparent);
        }

        .emp-search-wrap {
            position: relative;
            min-width: 0;
        }

        .emp-search-wrap svg {
            position: absolute;
            left: 15px;
            top: 50%;
            z-index: 1;
            transform: translateY(-50%);
            width: 18px;
            height: 18px;
            color: var(--emp-muted);
            pointer-events: none;
        }

        .emp-search-wrap .emp-input {
            padding-left: 44px;
        }

        .emp-filter-select,
        .emp-filter-bar .emp-input {
            width: 100%;
            min-height: 48px;
            border-radius: 8px;
            border: 1px solid var(--emp-border-control);
            background-color: var(--emp-card);
            color: var(--emp-text-deep);
            font-size: 13.5px;
            font-weight: 600;
            box-shadow: 0 1px 2px color-mix(in srgb, var(--emp-text-deep) 5%, transparent);
        }

        .emp-filter-select {
            appearance: none;
            -webkit-appearance: none;
            padding: 0 42px 0 16px;
            background-image:
                linear-gradient(45deg, transparent 50%, var(--emp-muted) 50%),
                linear-gradient(135deg, var(--emp-muted) 50%, transparent 50%);
            background-position:
                calc(100% - 20px) 50%,
                calc(100% - 14px) 50%;
            background-size: 6px 6px, 6px 6px;
            background-repeat: no-repeat;
        }

        .emp-filter-bar .emp-input::placeholder {
            color: var(--emp-muted);
            font-weight: 600;
        }

        .emp-filter-select:hover,
        .emp-filter-bar .emp-input:hover {
            border-color: var(--emp-border-control-hover);
            background-color: var(--emp-card);
        }

        .emp-filter-select:focus,
        .emp-filter-bar .emp-input:focus {
            border-color: var(--emp-primary);
            background-color: var(--emp-card);
            box-shadow: var(--emp-shadow-focus);
        }

        @media (max-width: 1180px) {
            .emp-directory-head {
                display: block;
            }

            .emp-filter-bar {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }

            .emp-search-wrap {
                grid-column: span 2;
            }
        }

        @media (max-width: 900px) {
            .emp-filter-bar {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .emp-search-wrap {
                grid-column: 1 / -1;
            }
        }

        @media (max-width: 640px) {
            .emp-directory-head {
                padding: 16px;
            }

            .emp-filter-bar {
                grid-template-columns: 1fr;
                padding: 12px;
                border-radius: 8px;
            }

            .emp-search-wrap {
                grid-column: auto;
            }

            .emp-filter-select,
            .emp-filter-bar .emp-input {
                min-height: 46px;
                border-radius: 8px;
            }
        }
    

        /* ─────────────────────────────────────────────────────────
           Final Employee Directory UI Pass
           Clean SaaS proportions, compact radius, controlled list height,
           and square quick-profile imagery.
        ───────────────────────────────────────────────────────── */
        .ems-employee-page {
            max-width: 1440px;
            margin: 0 auto;
        }

        .emp-page-shell {
            gap: 14px;
        }

        .emp-page-head {
            align-items: flex-start;
            padding: 18px 20px;
            border: 1px solid var(--emp-border-card);
            border-radius: var(--emp-radius-md);
            background: var(--emp-card);
            box-shadow: var(--emp-shadow);
        }

        .emp-eyebrow {
            display: inline-flex;
            align-items: center;
            margin-bottom: 6px;
            color: var(--emp-muted);
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .emp-title h1 {
            font-size: clamp(22px, 2vw, 28px);
            font-weight: 600;
            letter-spacing: -0.025em;
            line-height: 1.18;
        }

        .emp-title p {
            max-width: 680px;
            margin: 8px 0 0;
            color: var(--emp-muted);
            font-size: 13px;
            font-weight: 500;
            line-height: 1.55;
        }

        .emp-btn,
        .emp-icon-btn,
        .emp-page-btn,
        .emp-input,
        .emp-select,
        .emp-filter-select,
        .emp-textarea {
            border-radius: var(--emp-radius-sm);
        }

        .emp-btn {
            min-height: 38px;
            padding: 0 13px;
            font-size: 12.5px;
            font-weight: 600;
        }

        .emp-metrics-card {
            grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            gap: 12px;
        }

        .emp-metric {
            min-height: 112px;
            padding: 16px;
            gap: 12px;
            border-radius: var(--emp-radius-md);
        }

        .emp-stat-icon {
            width: 44px;
            height: 44px;
            border-radius: var(--emp-radius-md);
        }

        .emp-stat-icon svg {
            width: 22px;
            height: 22px;
        }

        .emp-stat-label {
            font-size: 11.5px;
            font-weight: 600;
        }

        .emp-metric strong {
            margin-top: 6px;
            font-size: 25px;
            font-weight: 600;
            letter-spacing: -0.02em;
        }

        .emp-metric small {
            margin-top: 7px;
            font-size: 12px;
            font-weight: 500;
        }

        .emp-directory-card {
            border-radius: var(--emp-radius-md);
            overflow: hidden;
        }

        .emp-directory-head {
            padding: 14px;
            background: var(--emp-card);
        }

        .emp-filter-bar {
            grid-template-columns: minmax(220px, 1.4fr) repeat(4, minmax(130px, .85fr)) auto;
            gap: 10px;
            padding: 10px;
            border-radius: var(--emp-radius-md);
            background: var(--emp-card-soft);
        }

        .emp-filter-select,
        .emp-filter-bar .emp-input {
            min-height: 40px;
            border-radius: var(--emp-radius-sm);
            font-size: 13px;
            font-weight: 500;
            box-shadow: none;
        }

        .emp-filter-bar .emp-input::placeholder {
            font-weight: 500;
        }

        .emp-filter-reset {
            min-height: 40px;
            background: var(--emp-card);
        }

        .emp-filter-summary {
            margin-top: 10px;
            color: var(--emp-muted);
            font-size: 12px;
            font-weight: 500;
            line-height: 1.45;
        }

        .emp-table-frame {
            max-height: min(64vh, 640px);
            overflow-y: auto;
            overflow-x: hidden;
        }

        .emp-table th {
            position: sticky;
            top: 0;
            z-index: 2;
            height: 44px;
            font-size: 11px;
            font-weight: 600;
        }

        .emp-table td {
            padding: 12px 16px;
            font-size: 13px;
            font-weight: 500;
        }

        .emp-avatar {
            width: 38px;
            height: 38px;
            flex-basis: 38px;
            border-radius: var(--emp-radius-md);
            font-weight: 600;
        }

        .emp-avatar img {
            border-radius: inherit;
        }

        .emp-name,
        .emp-cell-main {
            font-weight: 600;
        }

        .emp-code,
        .emp-cell-sub {
            font-weight: 500;
        }

        .emp-badge {
            min-height: 24px;
            padding: 0 8px;
            border-radius: 5px;
            font-size: 11.5px;
            font-weight: 600;
        }

        .emp-icon-btn {
            width: 34px;
            height: 34px;
        }

        .emp-empty {
            border-radius: var(--emp-radius-md);
        }

        .emp-footer {
            min-height: 56px;
            padding: 12px 16px;
            font-weight: 500;
        }

        .emp-modal-card,
        .emp-action-menu,
        .emp-toast {
            border-radius: var(--emp-radius-md);
        }

        .emp-modal-close,
        .emp-tab-btn span,
        .emp-switch {
            border-radius: var(--emp-radius-sm);
        }

        .hrms-employee-popover .hm-quick-head {
            align-items: flex-start;
        }

        .hrms-employee-popover .hm-quick-avatar {
            width: 72px;
            height: 72px;
            flex: 0 0 72px;
            border-radius: var(--emp-radius-md) !important;
            overflow: hidden;
        }

        .hrms-employee-popover .hm-quick-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: inherit !important;
        }

        @media (max-width: 1180px) {
            .emp-filter-bar {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .emp-filter-reset {
                width: 100%;
            }
        }

        @media (max-width: 760px) {
            .emp-table-frame {
                max-height: none;
                overflow: visible;
            }

            .emp-metrics-card {
                grid-template-columns: 1fr !important;
            }

            .emp-filter-bar {
                grid-template-columns: 1fr;
            }

            .emp-page-head {
                padding: 16px;
            }
        }


        /* ─────────────────────────────────────────────────────────
           Radius correction pass
           User preference: no sharp edges and no oversized rounding.
           Components stay between 5px and 8px.
        ───────────────────────────────────────────────────────── */
        .ems-employee-page {
            --emp-radius-xl: 8px;
            --emp-radius-lg: 8px;
            --emp-radius-md: 8px;
            --emp-radius-sm: 6px;
        }

        .ems-employee-page .emp-page-head,
        .ems-employee-page .emp-metrics-card,
        .ems-employee-page .emp-directory-card,
        .ems-employee-page .emp-metric,
        .ems-employee-page .emp-stat-icon,
        .ems-employee-page .emp-filter-bar,
        .ems-employee-page .emp-table-frame,
        .ems-employee-page .emp-empty,
        .ems-employee-page .emp-footer,
        .ems-employee-page .emp-modal-card,
        .ems-employee-page .emp-action-menu,
        .ems-employee-page .emp-toast {
            border-radius: 8px !important;
        }

        .ems-employee-page .emp-btn,
        .ems-employee-page .emp-icon-btn,
        .ems-employee-page .emp-page-btn,
        .ems-employee-page .emp-filter-select,
        .ems-employee-page .emp-input,
        .ems-employee-page .emp-select,
        .ems-employee-page .emp-textarea,
        .ems-employee-page .emp-modal-close,
        .ems-employee-page .emp-tab-btn span,
        .ems-employee-page .emp-switch {
            border-radius: 6px !important;
        }

        .ems-employee-page .emp-badge,
        .ems-employee-page .emp-status,
        .ems-employee-page .emp-chip,
        .hrms-employee-popover .hm-chip {
            border-radius: 5px !important;
        }

        .ems-employee-page .emp-avatar,
        .ems-employee-page .emp-avatar img,
        .hrms-employee-popover .hm-quick-avatar,
        .hrms-employee-popover .hm-quick-avatar img,
        .hrms-employee-popover .hm-account-avatar,
        .hrms-employee-popover .hm-account-avatar img {
            border-radius: 8px !important;
        }

        .ems-employee-page .emp-avatar,
        .hrms-employee-popover .hm-quick-avatar {
            overflow: hidden;
        }



        @media (max-width: 980px) {
            .emp-doc-grid,
            .emp-doc-dynamic-grid,
            .emp-doc-file-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 680px) {
            .emp-assets-gate,
            .emp-doc-toolbar,
            .emp-doc-card-head {
                flex-direction: column;
                align-items: flex-start;
            }
            .emp-doc-grid,
            .emp-doc-dynamic-grid,
            .emp-doc-file-grid {
                grid-template-columns: 1fr;
            }
            .emp-doc-grid .emp-field.double,
            .emp-doc-dynamic-grid .emp-field.double,
            .emp-doc-file-grid .emp-doc-file-slot.double {
                grid-column: 1 / -1;
            }
            .emp-doc-actions {
                justify-content: stretch;
            }
            .emp-doc-actions .emp-btn {
                width: 100%;
            }
        }



        /* Employee Directory consolidated workspace */
        .ems-employee-page {
            --emp-detail-width: 520px;
        }

        .emp-page-head {
            min-height: 92px;
        }

        .emp-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 8px;
        }

        .emp-metrics-card {
            grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)) !important;
            gap: 10px;
        }

        .emp-metric {
            min-height: 92px;
            padding: 14px;
            align-items: center;
        }

        .emp-stat-icon {
            width: 38px;
            height: 38px;
            flex: 0 0 38px;
        }

        .emp-stat-icon svg {
            width: 18px;
            height: 18px;
        }

        .emp-metric strong {
            margin-top: 3px;
            font-size: 22px;
        }

        .emp-metric small {
            margin-top: 3px;
            line-height: 1.35;
        }

        .emp-directory-head {
            padding: 12px;
        }

        .emp-filter-bar {
            grid-template-columns: minmax(240px, 1.4fr) repeat(5, minmax(120px, .72fr)) auto;
            align-items: center;
        }

        .emp-table-frame {
            min-height: 330px;
            max-height: min(58vh, 600px);
        }

        .emp-table tbody tr {
            transition: background-color .16s ease;
        }

        .emp-table .emp-col-employee {
            min-width: 260px;
        }

        .emp-table .emp-col-dept {
            min-width: 190px;
        }

        .emp-table .emp-col-role {
            min-width: 190px;
        }

        .emp-row-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 6px;
        }

        .emp-name-action {
            text-align: left;
        }

        html.emp-overlay-open { overflow: hidden; }

        .emp-detail-shell[hidden] {
            display: none !important;
        }

        .emp-detail-shell {
            position: fixed;
            inset: 0;
            z-index: 10080;
            display: flex;
            justify-content: flex-end;
        }

        .emp-detail-backdrop {
            position: absolute;
            inset: 0;
            background: color-mix(in srgb, var(--emp-text-deep) 24%, transparent);
        }

        .emp-detail-drawer {
            position: relative;
            z-index: 1;
            width: min(var(--emp-detail-width), calc(100vw - 24px));
            height: 100%;
            display: grid;
            grid-template-rows: auto auto minmax(0, 1fr) auto;
            background: var(--emp-card);
            border-left: 1px solid var(--emp-border-card);
            box-shadow: var(--emp-shadow-hover);
            overflow: hidden;
        }

        .emp-detail-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
            padding: 18px;
            border-bottom: 1px solid var(--emp-border);
        }

        .emp-detail-person {
            display: flex;
            min-width: 0;
            gap: 12px;
            align-items: center;
        }

        .emp-detail-avatar {
            width: 52px;
            height: 52px;
            flex: 0 0 52px;
            display: grid;
            place-items: center;
            overflow: hidden;
            border-radius: 8px;
            background: var(--emp-primary-soft);
            color: var(--emp-primary);
            font-weight: 600;
        }

        .emp-detail-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .emp-detail-name {
            margin: 0;
            color: var(--emp-text-deep);
            font-size: 18px;
            font-weight: 600;
            line-height: 1.25;
        }

        .emp-detail-meta {
            margin-top: 3px;
            color: var(--emp-muted);
            font-size: 12px;
            line-height: 1.45;
        }

        .emp-detail-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 8px;
        }

        .emp-detail-tabs {
            display: flex;
            gap: 4px;
            padding: 8px 12px 0;
            border-bottom: 1px solid var(--emp-border);
            background: var(--emp-card);
            overflow-x: auto;
        }

        .emp-detail-tab {
            min-height: 34px;
            padding: 0 10px;
            border: 0;
            border-bottom: 2px solid transparent;
            background: transparent;
            color: var(--emp-muted);
            font: inherit;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
        }

        .emp-detail-tab.is-active {
            border-bottom-color: var(--emp-primary);
            color: var(--emp-primary);
        }

        .emp-detail-body {
            min-height: 0;
            overflow-y: auto;
            overscroll-behavior: contain;
            padding: 16px 18px 24px;
        }

        .emp-detail-panel[hidden] {
            display: none !important;
        }

        .emp-detail-summary {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .emp-detail-field {
            min-width: 0;
            padding: 11px 12px;
            border: 1px solid var(--emp-border-card);
            border-radius: 8px;
            background: var(--emp-card-soft);
        }

        .emp-detail-field span {
            display: block;
            color: var(--emp-muted);
            font-size: 10.5px;
            font-weight: 600;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        .emp-detail-field strong {
            display: block;
            margin-top: 5px;
            color: var(--emp-text-deep);
            font-size: 12.5px;
            font-weight: 600;
            line-height: 1.4;
            overflow-wrap: anywhere;
        }

        .emp-detail-note {
            margin-top: 12px;
            padding: 12px;
            border: 1px solid var(--emp-border-card);
            border-radius: 8px;
            background: var(--emp-card-soft);
            color: var(--emp-muted);
            font-size: 12px;
            line-height: 1.5;
        }

        .emp-detail-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 12px 16px;
            border-top: 1px solid var(--emp-border);
            background: var(--emp-card);
        }

        .emp-detail-footer-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .emp-filter-summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .emp-export-card {
            width: min(720px, 100%);
        }

        .emp-export-form {
            display: grid;
            gap: 18px;
            padding: 22px 28px 24px;
        }

        .emp-export-fieldset {
            margin: 0;
            padding: 0;
            border: 0;
        }

        .emp-export-fieldset legend {
            margin-bottom: 10px;
            color: var(--emp-text-deep);
            font-size: 13px;
            font-weight: 600;
        }

        .emp-export-fieldset > label,
        .emp-export-columns label {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--emp-text);
            font-size: 13px;
            font-weight: 500;
        }

        .emp-export-fieldset > label + label {
            margin-top: 9px;
        }

        .emp-export-columns {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px 16px;
        }

        .emp-export-note {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            padding: 11px 12px;
            border: 1px solid var(--emp-border-card);
            border-radius: 8px;
            background: var(--emp-card-soft);
            color: var(--emp-muted);
            font-size: 12px;
            line-height: 1.45;
        }

        .emp-export-note svg {
            width: 17px;
            height: 17px;
            flex: 0 0 auto;
            color: var(--emp-primary);
        }

        @media (max-width: 1180px) {
            .emp-metrics-card {
                grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            }
            .emp-filter-bar {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .emp-search-wrap {
                grid-column: 1 / -1;
            }
        }

        @media (max-width: 760px) {
            .emp-metrics-card {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            }
            .emp-detail-drawer {
                width: 100%;
            }
            .emp-detail-summary {
                grid-template-columns: 1fr;
            }
            .emp-detail-footer {
                align-items: stretch;
                flex-direction: column-reverse;
            }
            .emp-detail-footer-actions,
            .emp-detail-footer-actions .emp-btn,
            .emp-detail-footer > .emp-btn {
                width: 100%;
            }
            .emp-export-columns {
                grid-template-columns: 1fr;
            }
            .emp-export-form {
                padding: 18px;
            }
        }
</style> 

    <div class="emp-page-shell">
        <header class="emp-page-head">
            <div class="emp-title">
                <span class="emp-eyebrow">Employees</span>
                <h1>Employee Directory</h1>
                <p>Search, review, and maintain employee identity, employment details, and current organization placement.</p>
            </div>

            <div class="emp-actions">
                <button type="button" class="emp-btn" data-emp-action="reload">
                    <i data-lucide="refresh-cw"></i>
                    Reload
                </button>
                <?php if ($canExportEmployees): ?>
                    <button type="button" class="emp-btn" data-emp-action="export">
                        <i data-lucide="download"></i>
                        Export
                    </button>
                <?php endif; ?>
                <?php if ($canCreateEmployee): ?>
                    <button type="button" class="emp-btn emp-btn-primary" data-emp-action="add">
                        <i data-lucide="user-plus"></i>
                        Add Employee
                    </button>
                <?php endif; ?>
            </div>
        </header>

        <div class="emp-metrics-card" aria-label="Employee summary">
            <div class="emp-metric">
                <span class="emp-stat-icon primary"><i data-lucide="users-round"></i></span>
                <div class="emp-stat-copy">
                    <span class="emp-stat-label">Workforce Records</span>
                    <strong><?= (int) $approvedWorkforce; ?></strong>
                    <small>Non-demo employees in scope</small>
                </div>
            </div>

            <div class="emp-metric">
                <span class="emp-stat-icon green"><i data-lucide="user-check"></i></span>
                <div class="emp-stat-copy">
                    <span class="emp-stat-label">Active</span>
                    <strong><?= (int) $activeEmployees; ?></strong>
                    <small>Currently active employees</small>
                </div>
            </div>

            <div class="emp-metric">
                <span class="emp-stat-icon blue"><i data-lucide="badge-check"></i></span>
                <div class="emp-stat-copy">
                    <span class="emp-stat-label">Assigned Seats</span>
                    <strong><?= (int) $assignedEmployees; ?></strong>
                    <small>Authoritative primary assignments</small>
                </div>
            </div>

            <div class="emp-metric">
                <span class="emp-stat-icon orange"><i data-lucide="triangle-alert"></i></span>
                <div class="emp-stat-copy">
                    <span class="emp-stat-label">Review Required</span>
                    <strong><?= (int) $reviewRequired; ?></strong>
                    <small>Identity or assignment decision needed</small>
                </div>
            </div>

            <?php if ($canViewTestDemo): ?>
                <div class="emp-metric">
                    <span class="emp-stat-icon primary"><i data-lucide="flask-conical"></i></span>
                    <div class="emp-stat-copy">
                        <span class="emp-stat-label">Test / Demo</span>
                        <strong><?= (int) $testDemoEmployees; ?></strong>
                        <small>Quarantined from workforce KPIs</small>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <article class="emp-directory-card">
            <div class="emp-directory-head">
                <!-- <div class="emp-directory-title">
                    <i data-lucide="users"></i>
                    <span>Total Employee: <b data-emp-count-label><?= (int) $visibleEmployees; ?> employees</b></span>
                    <span class="emp-selected-count" data-emp-selected-count></span>
                </div> -->

                <div class="emp-filter-bar">
                    <label class="emp-search-wrap">
                        <i data-lucide="search"></i>
                        <input type="search" class="emp-input" placeholder="Search name, code, email or phone" data-emp-filter="search">
                    </label>

                    <select class="emp-filter-select" data-emp-filter="scope" aria-label="Filter by directory scope">
                        <option value="workforce">Workforce</option>
                        <option value="review">Review Required</option>
                        <?php if ($canViewTestDemo): ?>
                            <option value="test_demo">Test / Demo</option>
                            <option value="all">All Records</option>
                        <?php endif; ?>
                    </select>

                    <select class="emp-filter-select" data-emp-filter="branch" aria-label="Filter by branch">
                        <option value="">All Branches</option>
                        <?php foreach ($branchFilterOptions as $branchLabel): ?>
                            <option value="<?= esc($branchLabel); ?>"><?= esc($branchLabel); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <select class="emp-filter-select" data-emp-filter="designation" aria-label="Filter by designation">
                        <option value="">All Designations</option>
                        <?php foreach ($designationFilterOptions as $designationLabel): ?>
                            <option value="<?= esc($designationLabel); ?>"><?= esc($designationLabel); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <select class="emp-filter-select" data-emp-filter="department" aria-label="Filter by department">
                        <option value="">All Departments</option>
                        <?php foreach ($departmentFilterOptions as $departmentLabel): ?>
                            <option value="<?= esc($departmentLabel); ?>"><?= esc($departmentLabel); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <select class="emp-filter-select" data-emp-filter="status" aria-label="Filter by status">
                        <option value="">All Status</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="blocked">Blocked</option>
                        <option value="resigned">Resigned</option>
                    </select>

                    <button type="button" class="emp-btn emp-filter-reset" data-emp-action="reset">
                        <i data-lucide="rotate-ccw"></i>
                        Clear
                    </button>
                </div>

                <div class="emp-filter-summary">
                    <span data-emp-filter-summary>Showing <?= (int) $approvedWorkforce; ?> employees · Workforce · All branches · All departments · All status</span>
                    <?php if ($canSelectEmployees): ?>
                        <span class="emp-selected-count" data-emp-selected-count></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="emp-table-frame">
                <table class="emp-table" data-emp-table>
                    <thead>
                        <tr>
                            <?php if ($canSelectEmployees): ?>
                                <th class="emp-col-check"><input type="checkbox" class="emp-check" data-emp-select-all aria-label="Select employees on this page"></th>
                            <?php endif; ?>
                            <th class="emp-col-employee" data-sort="name" role="button" tabindex="0" aria-sort="none">Employee <i data-lucide="chevrons-up-down"></i></th>
                            <th class="emp-col-dept" data-sort="organization" role="button" tabindex="0" aria-sort="none">Organization <i data-lucide="chevrons-up-down"></i></th>
                            <th class="emp-col-role" data-sort="position" role="button" tabindex="0" aria-sort="none">Position &amp; Seat <i data-lucide="chevrons-up-down"></i></th>
                            <th class="emp-col-status" data-sort="status" role="button" tabindex="0" aria-sort="none">Status <i data-lucide="chevrons-up-down"></i></th>
                            <th class="emp-col-join" data-sort="quality" role="button" tabindex="0" aria-sort="none">Data Quality <i data-lucide="chevrons-up-down"></i></th>
                            <th class="emp-col-actions">Actions</th>
                        </tr>
                    </thead>

                    <tbody data-emp-table-body>
                        <?php foreach ($employees as $employee): ?>
                            <?php
                            $dbId = (int) hrms_emp_pick($employee, ['employee_id', 'db_id', 'user_id'], 0);
                            $employeeCode = trim((string) hrms_emp_pick($employee, ['employee_code', 'id'], $dbId > 0 ? 'EMP' . $dbId : ''));
                            $name = trim((string) hrms_emp_pick($employee, ['name', 'display_name'], 'Unnamed Employee'));
                            $branchName = trim((string) hrms_emp_pick($employee, ['branch', 'branch_name'], 'Not Assigned'));
                            $departmentName = trim((string) hrms_emp_pick($employee, ['department', 'department_name'], 'Not Assigned'));
                            $designationName = trim((string) hrms_emp_pick($employee, ['designation', 'designation_name'], 'Not Assigned'));
                            $statusRaw = hrms_emp_raw_status(hrms_emp_pick($employee, ['raw_status', 'status', 'employment_status'], 'active'));
                            $statusLabel = hrms_emp_title_status($statusRaw);
                            $joiningDate = hrms_emp_iso_date(hrms_emp_pick($employee, ['joining_date', 'joining'], ''));
                            $joiningLabel = hrms_emp_display_date($joiningDate);
                            $workEmail = (string) hrms_emp_pick($employee, ['work_email', 'email'], '');
                            $mobile = (string) hrms_emp_pick($employee, ['mobile', 'phone'], '');
                            $employmentType = trim((string) hrms_emp_pick($employee, ['employment_type'], 'full_time'));
                            $employmentTypeLabel = ucwords(str_replace('_', ' ', $employmentType));
                            $avatar = trim((string) hrms_emp_pick($employee, ['avatar'], hrms_emp_initials($name)));
                            $photoUrl = hrms_emp_public_photo(hrms_emp_pick($employee, ['profile_photo_url', 'profile_photo_path', 'photo'], ''));
                            $organizationUnitName = trim((string) hrms_emp_pick($employee, ['organization_unit_name'], ''));
                            $positionName = trim((string) hrms_emp_pick($employee, ['position_name'], ''));
                            $seatCode = trim((string) hrms_emp_pick($employee, ['seat_code'], ''));
                            $recordClassification = trim((string) hrms_emp_pick($employee, ['record_classification'], 'workforce'));
                            $qualityState = trim((string) hrms_emp_pick($employee, ['quality_state'], 'review_required'));
                            $organizationDisplay = $organizationUnitName !== ''
                                ? $organizationUnitName
                                : ($departmentName !== '' && strtolower($departmentName) !== 'not assigned' ? $departmentName : '');
                            $organizationSub = $organizationUnitName !== ''
                                ? (($departmentName !== '' && strtolower($departmentName) !== 'not assigned' && strcasecmp($departmentName, $organizationUnitName) !== 0)
                                    ? ($departmentName . ($branchName && strtolower($branchName) !== 'not assigned' ? ' · ' . $branchName : ''))
                                    : ($branchName && strtolower($branchName) !== 'not assigned' ? $branchName : 'Organization unit'))
                                : (($departmentName !== '' && strtolower($departmentName) !== 'not assigned')
                                    ? 'Compatibility department only'
                                    : 'Not mapped to an organization unit');
                            $positionDisplay = ($positionName !== '' && strtolower($positionName) !== 'position not assigned')
                                ? $positionName
                                : (($designationName !== '' && strtolower($designationName) !== 'not assigned') ? $designationName : '');
                            $positionSub = ($seatCode !== '' && strtolower($seatCode) !== 'seat not assigned')
                                ? $seatCode
                                : 'No approved primary seat';
                            $qualityLabel = $qualityState === 'ready'
                                ? 'Ready'
                                : ($qualityState === 'historical' ? 'Historical' : 'Review Required');
                            $search = strtolower(trim(implode(' ', [$employeeCode, $name, $branchName, $departmentName, $designationName, $organizationDisplay, $positionDisplay, $seatCode, $statusLabel, $joiningLabel, $workEmail, $mobile])));
                            ?>
                            <tr
                                data-emp-row
                                data-emp-key="<?= esc($dbId > 0 ? $dbId : $employeeCode); ?>"
                                data-employee-id="<?= (int) $dbId; ?>"
                                data-name="<?= esc(strtolower($name)); ?>"
                                data-branch="<?= esc($branchName); ?>"
                                data-branch-id="<?= (int) hrms_emp_pick($employee, ['branch_id'], 0); ?>"
                                data-department="<?= esc($departmentName); ?>"
                                data-department-id="<?= (int) hrms_emp_pick($employee, ['department_id'], 0); ?>"
                                data-designation="<?= esc($designationName); ?>"
                                data-designation-id="<?= (int) hrms_emp_pick($employee, ['designation_id'], 0); ?>"
                                data-organization="<?= esc($organizationDisplay); ?>"
                                data-position="<?= esc($positionDisplay); ?>"
                                data-seat="<?= esc($seatCode); ?>"
                                data-status="<?= esc($statusRaw); ?>"
                                data-quality="<?= esc($qualityState); ?>"
                                data-record-classification="<?= esc($recordClassification); ?>"
                                data-employment-type="<?= esc($employmentType); ?>"
                                data-joining="<?= esc($joiningDate); ?>"
                                data-search="<?= esc($search); ?>">
                                <?php if ($canSelectEmployees): ?>
                                    <td class="emp-mobile-hide"><input type="checkbox" class="emp-check" data-emp-select aria-label="Select <?= esc($name); ?>"></td>
                                <?php endif; ?>
                                <td class="emp-mobile-main">
                                    <div class="emp-person">
                                        <button
                                            type="button"
                                            class="emp-avatar"
                                            data-hrms-employee-card
                                            data-hrms-profile-user-id="<?= (int) $dbId; ?>"
                                            data-hrms-profile-user-name="<?= esc($name); ?>"
                                            data-initials="<?= esc($avatar); ?>"
                                            aria-label="Open quick profile for <?= esc($name); ?>">
                                            <?php if ($photoUrl !== ''): ?>
                                                <img src="<?= esc($photoUrl); ?>" alt="<?= esc($name); ?> profile photo" loading="lazy">
                                            <?php else: ?>
                                                <?= esc($avatar); ?>
                                            <?php endif; ?>
                                        </button>
                                        <span class="emp-person-main">
                                            <button
                                                type="button"
                                                class="emp-name emp-name-action"
                                                data-emp-action="view"
                                                data-emp-id="<?= esc($dbId > 0 ? $dbId : $employeeCode); ?>"
                                                aria-label="Open employee details for <?= esc($name); ?>">
                                                <?= esc($name); ?>
                                            </button>
                                            <span class="emp-code"><?= esc($employeeCode ?: 'No employee code'); ?><?= $workEmail !== '' ? ' · ' . esc($workEmail) : ''; ?></span>
                                        </span>
                                    </div>
                                </td>
                                <td data-mobile-label="Organization" class="emp-col-dept">
                                    <span class="emp-cell-main"><?= esc($organizationDisplay ?: 'Not assigned'); ?></span>
                                    <span class="emp-cell-sub"><?= esc($organizationSub); ?></span>
                                </td>
                                <td data-mobile-label="Position">
                                    <span class="emp-cell-main"><?= esc($positionDisplay ?: 'Not assigned'); ?></span>
                                    <span class="emp-cell-sub"><?= esc($positionSub); ?></span>
                                </td>
                                <td data-mobile-label="Status">
                                    <span class="emp-badge <?= esc(hrms_emp_status_class($statusLabel)); ?>"><?= esc($statusLabel); ?></span>
                                </td>
                                <td data-mobile-label="Data Quality" class="emp-col-join">
                                    <span class="emp-badge <?= $qualityState === 'ready' ? '' : 'probation'; ?>"><?= esc($qualityLabel); ?></span>
                                    <span class="emp-cell-sub"><?= $recordClassification === 'test_demo' ? 'Excluded from workforce KPIs' : esc($joiningLabel); ?></span>
                                </td>
                                <td data-mobile-label="Actions">
                                    <div class="emp-row-actions" aria-label="Employee actions">
                                        <button type="button" class="emp-icon-btn" data-emp-action="view" data-emp-id="<?= esc($dbId > 0 ? $dbId : $employeeCode); ?>" title="View employee" aria-label="View employee">
                                            <i data-lucide="eye"></i>
                                        </button>
                                        <?php if ($canEditEmployee): ?>
                                            <button type="button" class="emp-icon-btn" data-emp-action="movement" data-emp-id="<?= esc($dbId > 0 ? $dbId : $employeeCode); ?>" title="Start employee movement" aria-label="Start movement for <?= esc($name); ?>">
                                                <i data-lucide="git-pull-request-arrow"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="emp-empty" data-emp-empty>
                    <i data-lucide="search-x"></i>
                    <div>No employees found for the selected filters.</div>
                </div>
            </div>

            <footer class="emp-footer">
                <div data-emp-footer-info>Showing <?= (int) min($visibleEmployees, 10); ?> of <?= (int) $totalEmployees; ?> employees</div>
                <div class="emp-pagination">
                    <button type="button" class="emp-page-btn" data-emp-page="prev" aria-label="Previous page"><i data-lucide="chevron-left"></i></button>
                    <span class="emp-pagination" data-emp-page-list></span>
                    <button type="button" class="emp-page-btn" data-emp-page="next" aria-label="Next page"><i data-lucide="chevron-right"></i></button>
                    <select class="emp-select emp-page-size" data-emp-page-size aria-label="Page size">
                        <option value="10">10 / page</option>
                        <option value="20">20 / page</option>
                        <option value="50">50 / page</option>
                    </select>
                </div>
            </footer>
        </article>
    </div>

    <?php if ($canExportEmployees): ?>
        <div class="emp-modal" data-emp-export-modal aria-hidden="true">
            <div class="emp-modal-backdrop" data-emp-export-close></div>
            <div class="emp-modal-card emp-export-card" role="dialog" aria-modal="true" aria-labelledby="empExportTitle">
                <div class="emp-modal-head">
                    <div>
                        <div class="emp-modal-kicker">Permission-aware export</div>
                        <h2 id="empExportTitle">Configure Employee Export</h2>
                        <p>Choose the record scope and fields. The export uses the Directory filters currently applied.</p>
                    </div>
                    <button type="button" class="emp-modal-close" data-emp-export-close aria-label="Close export configuration">
                        <i data-lucide="x"></i>
                    </button>
                </div>
                <form class="emp-export-form" data-emp-export-form>
                    <fieldset class="emp-export-fieldset">
                        <legend>Records</legend>
                        <label><input type="radio" name="export_scope" value="filtered" checked> All filtered employees</label>
                        <?php if ($canSelectEmployees): ?>
                            <label><input type="radio" name="export_scope" value="selected"> Selected employees only</label>
                        <?php endif; ?>
                    </fieldset>
                    <fieldset class="emp-export-fieldset">
                        <legend>Columns</legend>
                        <div class="emp-export-columns">
                            <label><input type="checkbox" name="export_column" value="employee_code" checked> Employee code</label>
                            <label><input type="checkbox" name="export_column" value="display_name" checked> Employee name</label>
                            <label><input type="checkbox" name="export_column" value="organization_unit_name" checked> Organization unit</label>
                            <label><input type="checkbox" name="export_column" value="position_name" checked> Position</label>
                            <label><input type="checkbox" name="export_column" value="seat_code" checked> Seat</label>
                            <label><input type="checkbox" name="export_column" value="status" checked> Lifecycle status</label>
                            <label><input type="checkbox" name="export_column" value="quality_state" checked> Data quality</label>
                            <label><input type="checkbox" name="export_column" value="joining_date"> Joining date</label>
                            <label><input type="checkbox" name="export_column" value="work_email"> Work email</label>
                            <?php if ($canExportSensitive): ?>
                                <label><input type="checkbox" name="export_column" value="mobile"> Mobile number</label>
                                <label><input type="checkbox" name="export_column" value="identity_status"> Identity status</label>
                            <?php endif; ?>
                        </div>
                    </fieldset>
                    <div class="emp-export-note">
                        <i data-lucide="shield-check"></i>
                        Test/demo rows remain excluded unless that Directory scope is explicitly selected.
                    </div>
                    <div class="emp-modal-actions">
                        <button type="button" class="emp-btn" data-emp-export-close>Cancel</button>
                        <button type="submit" class="emp-btn emp-btn-primary">
                            <i data-lucide="download"></i>
                            Export CSV
                        </button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <div class="emp-modal" data-emp-modal aria-hidden="true">
        <div class="emp-modal-backdrop" data-emp-modal-close></div>
        <div class="emp-modal-card" role="dialog" aria-modal="true" aria-labelledby="empModalTitle">
            <div class="emp-modal-head">
                <div>
                    <div class="emp-modal-kicker" data-emp-modal-kicker>Employee Registration</div>
                    <h2 id="empModalTitle" data-emp-modal-title>Add Employee</h2>
                    <p data-emp-modal-copy>Verify the employee identity first, then complete employment and access details. Employee code is generated automatically.</p>
                </div>
                <button type="button" class="emp-modal-close" data-emp-modal-close aria-label="Close form">
                    <i data-lucide="x"></i>
                </button>
            </div>

            <form class="emp-form" method="post" action="<?= esc($employeeCreateUrl); ?>" data-emp-form>
                <input type="hidden" name="id" data-emp-field="id" value="">
                <input type="hidden" name="employee_id" data-emp-field="employee_id" value="">

                <div class="emp-tabs" role="tablist" aria-label="Employee form sections">
                    <button type="button" class="emp-tab-btn is-active" data-emp-tab="personal"><span>1</span>Personal Details</button>
                    <button type="button" class="emp-tab-btn" data-emp-tab="work"><span>2</span>Work Details</button>
                    <button type="button" class="emp-tab-btn" data-emp-tab="access"><span>3</span>Access & Status</button>
                    <button type="button" class="emp-tab-btn is-locked" data-emp-tab="assets" data-emp-assets-tab title="Verify eFactor user to unlock bank accounts and personal documents"><span><i data-lucide="lock" data-emp-assets-tab-icon></i></span>Bank & Documents</button>
                </div>

                <div class="emp-form-body">
                    <section class="emp-form-section is-active" data-emp-section="personal">
                        <h3 class="emp-section-title">Profile Information</h3>
                        <div class="emp-form-grid">
                            <div class="emp-field">
                                <label>Employee Code</label>
                                <div class="emp-system-note" data-emp-generated-code>Auto-generated on save</div>
                                <input type="hidden" name="employee_code" data-emp-field="employee_code" value="">
                            </div>
                            <div class="emp-field">
                                <label>First Name <b>*</b></label>
                                <input type="text" class="emp-input" name="first_name" data-emp-field="first_name" required placeholder="First name">
                            </div>
                            <div class="emp-field">
                                <label>Last Name</label>
                                <input type="text" class="emp-input" name="last_name" data-emp-field="last_name" placeholder="Last name">
                            </div>
                            <div class="emp-field">
                                <label>Work Email <b>*</b></label>
                                <input type="email" class="emp-input" name="work_email" data-emp-field="work_email" placeholder="name@company.com">
                            </div>
                            <div class="emp-field">
                                <label>Personal Email</label>
                                <input type="email" class="emp-input" name="personal_email" data-emp-field="personal_email" placeholder="personal@email.com">
                            </div>
                            <div class="emp-field">
                                <label>Mobile Number</label>
                                <input type="text" class="emp-input" name="mobile" data-emp-field="mobile" placeholder="+91 98765 43210">
                            </div>
                            <div class="emp-field">
                                <label>Attendance Device Mapping</label>
                                <div class="emp-system-note">Map biometric, face, RFID, or device IDs later from Attendance Device Mapping.</div>
                            </div>
                        </div>
                    </section>

                    <section class="emp-form-section" data-emp-section="work">
                        <h3 class="emp-section-title">Employment Information</h3>
                        <div class="emp-system-note" data-emp-assignment-lock hidden>
                            Organization, position, seat, reporting manager, and location changes are locked here. Use Employee Movements for governed assignment changes.
                        </div>
                        <div class="emp-form-grid">
                            <div class="emp-field">
                                <label>Branch <b>*</b></label>
                                <select class="emp-select" name="branch_id" data-emp-field="branch_id">
                                    <option value="">Select Branch</option>
                                    <?php foreach ($branchOptions as $option): ?>
                                        <option value="<?= (int) $option['id']; ?>"><?= esc($option['label']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="emp-field">
                                <label>Department <b>*</b></label>
                                <select class="emp-select" name="department_id" data-emp-field="department_id">
                                    <option value="">Select Department</option>
                                    <?php foreach ($departmentOptions as $option): ?>
                                        <option value="<?= (int) $option['id']; ?>" data-branch-id="<?= (int) $option['branch_id']; ?>"><?= esc($option['label']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="emp-field">
                                <label>Designation <b>*</b></label>
                                <select class="emp-select" name="designation_id" data-emp-field="designation_id">
                                    <option value="">Select Designation</option>
                                    <?php foreach ($designationOptions as $option): ?>
                                        <option value="<?= (int) $option['id']; ?>" data-department-id="<?= (int) $option['department_id']; ?>"><?= esc($option['label']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="emp-field">
                                <label>Joining Date <b>*</b></label>
                                <input type="date" class="emp-input" name="joining_date" data-emp-field="joining_date">
                            </div>
                            <div class="emp-field">
                                <label>Employment Type</label>
                                <select class="emp-select" name="employment_type" data-emp-field="employment_type">
                                    <option value="full_time">Full Time</option>
                                    <option value="part_time">Part Time</option>
                                    <option value="contract">Contract</option>
                                    <option value="intern">Intern</option>
                                    <option value="consultant">Consultant</option>
                                </select>
                            </div>
                        </div>
                    </section>

                    <section class="emp-form-section" data-emp-section="access">
                        <h3 class="emp-section-title">Access & Status</h3>
                        <div class="emp-form-grid">
                            <div class="emp-field double">
                                <label>eFactor Account Linking</label>
                                <div class="emp-efactor-card" data-emp-efactor-card>
                                    <div class="emp-efactor-grid">
                                        <input type="number" min="1" class="emp-input" name="factor_user_id" data-emp-field="factor_user_id" placeholder="eFactor User ID">
                                        <input type="email" class="emp-input" name="efactor_email" data-emp-field="efactor_email" placeholder="eFactor email">
                                        <input type="text" class="emp-input" name="efactor_mobile" data-emp-field="efactor_mobile" placeholder="eFactor mobile">
                                        <button type="button" class="emp-btn" data-emp-action="verify-efactor">
                                            <i data-lucide="shield-check"></i>
                                            Verify
                                        </button>
                                    </div>
                                    <div class="emp-efactor-status" data-emp-efactor-status>Not verified. Enter User ID, email, and mobile. All three must match before saving employee.</div>
                                </div>
                            </div>
                            <div class="emp-field">
                                <label>Status</label>
                                <select class="emp-select" name="status" data-emp-field="status">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="blocked">Blocked</option>
                                    <option value="resigned">Resigned</option>
                                </select>
                            </div>
                            <div class="emp-field double">
                                <label>Login Access</label>
                                <label class="emp-switch">
                                    <span>
                                        <strong>ERP Access Required</strong>
                                        <small>Always enabled for manual employee creation. HRMS will create/update erp_users after eFactor verification.</small>
                                    </span>
                                    <input type="checkbox" name="can_login" value="1" data-emp-field="can_login" checked>
                                </label>
                            </div>
                        </div>
                    </section>


                    <section class="emp-form-section" data-emp-section="assets">
                        <h3 class="emp-section-title">Bank Accounts & Personal Documents</h3>
                        <div class="emp-assets-panel">
                            <div class="emp-assets-gate" data-emp-assets-gate>
                                <div>
                                    <strong>Verify eFactor account first</strong>
                                    <span data-emp-assets-gate-text>Bank accounts and documents are stored in factor_db2. Verify eFactor first to unlock employee KYC and payroll bank details.</span>
                                </div>
                                <span class="emp-status-chip is-pending" data-emp-assets-gate-chip>Waiting</span>
                            </div>

                            <div class="emp-doc-editor emp-bank-editor" data-emp-bank-editor aria-disabled="true">
                                <div class="emp-doc-toolbar">
                                    <div>
                                        <h4 class="emp-doc-title">Payroll bank account</h4>
                                        <p class="emp-doc-note">Enter the employee bank account once here. Salary Structure will only select from saved verified/payroll-enabled accounts.</p>
                                        <div class="emp-doc-test-note" data-emp-bank-helper-note><strong>Locked:</strong> verify an eFactor user first. Account number is stored as encrypted/hash + masked display.</div>
                                    </div>
                                    <button type="button" class="emp-btn" data-emp-action="reset-factor-bank">Clear</button>
                                </div>
                                <input type="hidden" data-emp-bank-field="bank_account_id" value="">
                                <div class="emp-doc-grid">
                                    <div class="emp-field">
                                        <label>Account Holder Name <b>*</b></label>
                                        <input type="text" class="emp-input" data-emp-bank-field="account_holder_name" placeholder="Name as per bank">
                                    </div>
                                    <div class="emp-field">
                                        <label>Bank Name <b>*</b></label>
                                        <input type="text" class="emp-input" data-emp-bank-field="bank_name" placeholder="Example: HDFC Bank">
                                    </div>
                                    <div class="emp-field">
                                        <label>Branch Name</label>
                                        <input type="text" class="emp-input" data-emp-bank-field="branch_name" placeholder="Branch / city">
                                    </div>
                                    <div class="emp-field">
                                        <label>IFSC Code <b>*</b></label>
                                        <input type="text" class="emp-input" data-emp-bank-field="ifsc_code" placeholder="HDFC0001234" maxlength="20">
                                    </div>
                                    <div class="emp-field">
                                        <label>Account Type</label>
                                        <select class="emp-select" data-emp-bank-field="account_type">
                                            <option value="salary">Salary</option>
                                            <option value="savings">Savings</option>
                                            <option value="current">Current</option>
                                            <option value="nre">NRE</option>
                                            <option value="nro">NRO</option>
                                            <option value="other">Other</option>
                                        </select>
                                    </div>
                                    <div class="emp-field">
                                        <label>Verification Status</label>
                                        <select class="emp-select" data-emp-bank-field="verification_status">
                                            <option value="pending">Pending</option>
                                            <option value="verified">Verified</option>
                                            <option value="not_submitted">Not Submitted</option>
                                            <option value="rejected">Rejected</option>
                                        </select>
                                    </div>
                                    <div class="emp-field">
                                        <label>Account Number <b>*</b></label>
                                        <input type="password" class="emp-input" data-emp-bank-field="account_number" autocomplete="off" placeholder="Enter account number">
                                        <div class="emp-help">For edit, leave blank to keep the existing account number.</div>
                                    </div>
                                    <div class="emp-field">
                                        <label>Confirm Account Number <b>*</b></label>
                                        <input type="password" class="emp-input" data-emp-bank-field="confirm_account_number" autocomplete="off" placeholder="Re-enter account number">
                                    </div>
                                    <div class="emp-field full">
                                        <label class="emp-switch">
                                            <span>
                                                <strong>Use for Payroll</strong>
                                                <small>Allow Salary Structure and Payroll to select this account for salary credit.</small>
                                            </span>
                                            <input type="checkbox" data-emp-bank-field="allow_payroll_credit" checked>
                                        </label>
                                    </div>
                                    <div class="emp-field full">
                                        <label class="emp-switch">
                                            <span>
                                                <strong>Primary Payroll Account</strong>
                                                <small>Make this the default payroll account for this employee. Other payroll accounts will be unset as primary.</small>
                                            </span>
                                            <input type="checkbox" data-emp-bank-field="is_primary_payroll" checked>
                                        </label>
                                    </div>
                                </div>
                                <div class="emp-doc-actions">
                                    <button type="button" class="emp-btn" data-emp-action="refresh-factor-banks">Refresh Bank Accounts</button>
                                    <button type="button" class="emp-btn emp-btn-primary" data-emp-action="save-factor-bank" data-emp-bank-save disabled aria-disabled="true" title="Verify eFactor user to enable bank save">
                                        <i data-lucide="lock" data-emp-bank-save-icon></i>
                                        <span data-emp-bank-save-text>Locked Until Verified</span>
                                    </button>
                                </div>
                            </div>

                            <div class="emp-doc-list-panel emp-bank-list-panel">
                                <div class="emp-doc-toolbar">
                                    <div>
                                        <h4 class="emp-doc-title">Saved bank accounts</h4>
                                        <p class="emp-doc-note">Only masked account numbers are displayed. Payroll accounts are marked for Salary Structure selection.</p>
                                    </div>
                                </div>
                                <div class="emp-doc-list" data-emp-bank-list>
                                    <div class="emp-assets-empty">Verify eFactor user to view saved bank accounts.</div>
                                </div>
                            </div>

                            <div class="emp-doc-editor" data-emp-doc-editor aria-disabled="true">
                                <div class="emp-doc-toolbar">
                                    <div>
                                        <h4 class="emp-doc-title">Add / update document</h4>
                                        <p class="emp-doc-note">Select Aadhaar, PAN, passport, bank proof, or custom document. The form fields and softcopy slots change by document type.</p>
                                        <div class="emp-doc-test-note" data-emp-doc-helper-note><strong>Locked:</strong> verify an eFactor user first. After verification, enter document text details, attach softcopies, and save them to factor_db2.</div>
                                    </div>
                                    <button type="button" class="emp-btn" data-emp-action="reset-factor-document">Clear</button>
                                </div>
                                <input type="hidden" data-emp-doc-field="document_id" value="">
                                <div class="emp-doc-grid">
                                    <div class="emp-field double">
                                        <label>Document Type <b>*</b></label>
                                        <select class="emp-select" data-emp-doc-field="document_type_code">
                                            <option value="">Loading document types...</option>
                                        </select>
                                    </div>
                                    <div class="emp-field">
                                        <label>Source Module</label>
                                        <input type="text" class="emp-input" value="HRMS" readonly>
                                    </div>
                                    <div class="emp-doc-schema-summary" data-emp-doc-schema-summary>
                                        Select a document type to preview its required text fields and softcopy slots.
                                    </div>
                                    <div class="emp-doc-dynamic-grid" data-emp-doc-dynamic-fields></div>
                                    <div class="emp-doc-file-grid" data-emp-doc-file-fields></div>
                                </div>
                                <div class="emp-doc-actions">
                                    <button type="button" class="emp-btn" data-emp-action="refresh-factor-documents">Refresh</button>
                                    <button type="button" class="emp-btn emp-btn-primary" data-emp-action="save-factor-document" data-emp-doc-save disabled aria-disabled="true" title="Verify eFactor user to enable document save">
                                        <i data-lucide="lock" data-emp-doc-save-icon></i>
                                        <span data-emp-doc-save-text>Locked Until Verified</span>
                                    </button>
                                </div>
                            </div>

                            <div class="emp-doc-list-panel">
                                <div class="emp-doc-toolbar">
                                    <div>
                                        <h4 class="emp-doc-title">Saved documents</h4>
                                        <p class="emp-doc-note">Files are stored by source module as HRMS personal documents.</p>
                                    </div>
                                </div>
                                <div class="emp-doc-list" data-emp-doc-list>
                                    <div class="emp-assets-empty">Verify eFactor user to view saved documents.</div>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>

                <div class="emp-form-footer">
                    <div class="emp-form-note">Employee code is auto-generated. Manual creation is allowed only after eFactor verification.</div>
                    <div class="emp-modal-actions">
                        <button type="button" class="emp-btn" data-emp-modal-close>Cancel</button>
                        <button type="submit" class="emp-btn emp-btn-primary" data-emp-submit>Save Employee</button>
                    </div>
                </div>
            </form>
        </div>
    </div>


    <div class="emp-toast" data-emp-toast></div>

    <script type="application/json" data-emp-records>
        <?= $employeeRecordsJson ?: '{}'; ?>
    </script>

    <script>
        (function() {
            const root = document.currentScript.closest('[data-ems-employee-page]');
            if (!root) return;

            root.querySelectorAll('.emp-avatar img').forEach(function(img) {
                img.addEventListener('error', function() {
                    var avatar = img.closest('.emp-avatar');
                    var initials = avatar ? (avatar.getAttribute('data-initials') || 'EM') : 'EM';
                    img.remove();
                    if (avatar && !avatar.textContent.trim()) {
                        avatar.textContent = initials;
                    }
                });
            });

            const rows = Array.from(root.querySelectorAll('[data-emp-row]'));
            const table = root.querySelector('[data-emp-table]');
            const searchFilter = root.querySelector('[data-emp-filter="search"]');
            const scopeFilter = root.querySelector('[data-emp-filter="scope"]');
            const branchFilter = root.querySelector('[data-emp-filter="branch"]');
            const departmentFilter = root.querySelector('[data-emp-filter="department"]');
            const designationFilter = root.querySelector('[data-emp-filter="designation"]');
            const statusFilter = root.querySelector('[data-emp-filter="status"]');
            const emptyState = root.querySelector('[data-emp-empty]');
            const footerInfo = root.querySelector('[data-emp-footer-info]');
            const countLabel = root.querySelector('[data-emp-count-label]');
            const filterSummary = root.querySelector('[data-emp-filter-summary]');
            const selectedLabel = root.querySelector('[data-emp-selected-count]');
            const pageList = root.querySelector('[data-emp-page-list]');
            const pageSizeSelect = root.querySelector('[data-emp-page-size]');
            const selectAll = root.querySelector('[data-emp-select-all]');
            const exportModal = root.querySelector('[data-emp-export-modal]');
            const exportForm = root.querySelector('[data-emp-export-form]');
            const modal = root.querySelector('[data-emp-modal]');
            const form = root.querySelector('[data-emp-form]');
            let modalReturnFocus = null;
            const intakeModal = root.querySelector('[data-emp-intake-modal]');
            const intakeForm = root.querySelector('[data-emp-intake-form]');
            const intakeSubmitBtn = root.querySelector('[data-emp-intake-submit]');
            const intakeResult = root.querySelector('[data-emp-intake-result]');
            const efactorStatus = root.querySelector('[data-emp-efactor-status]');
            const assetsGate = root.querySelector('[data-emp-assets-gate]');
            const assetsGateText = root.querySelector('[data-emp-assets-gate-text]');
            const assetsGateChip = root.querySelector('[data-emp-assets-gate-chip]');
            const assetsPanel = root.querySelector('.emp-assets-panel');
            const assetsTab = root.querySelector('[data-emp-assets-tab]');
            const docEditor = root.querySelector('[data-emp-doc-editor]');
            const docList = root.querySelector('[data-emp-doc-list]');
            const docDynamicFields = root.querySelector('[data-emp-doc-dynamic-fields]');
            const docFileFields = root.querySelector('[data-emp-doc-file-fields]');
            const docSchemaSummary = root.querySelector('[data-emp-doc-schema-summary]');
            const docHelperNote = root.querySelector('[data-emp-doc-helper-note]');
            const docSaveBtn = root.querySelector('[data-emp-doc-save]');
            const docSaveText = root.querySelector('[data-emp-doc-save-text]');
            const docSaveIcon = root.querySelector('[data-emp-doc-save-icon]');
            const bankEditor = root.querySelector('[data-emp-bank-editor]');
            const bankList = root.querySelector('[data-emp-bank-list]');
            const bankHelperNote = root.querySelector('[data-emp-bank-helper-note]');
            const bankSaveBtn = root.querySelector('[data-emp-bank-save]');
            const bankSaveText = root.querySelector('[data-emp-bank-save-text]');
            const bankSaveIcon = root.querySelector('[data-emp-bank-save-icon]');
            const toast = root.querySelector('[data-emp-toast]');
            const submitBtn = root.querySelector('[data-emp-submit]');
            const recordsNode = root.querySelector('[data-emp-records]');
            const directoryStateKey = 'hrms.employee-directory.state:' + window.location.pathname;

            const employeeRecords = recordsNode ? JSON.parse(recordsNode.textContent || '{}') : {};

            function normalizeLabel(value) {
                const text = String(value || '').trim();
                if (!text) return '—';
                return text.replace(/_/g, ' ').replace(/\b\w/g, function(char) { return char.toUpperCase(); });
            }

            function navigateDirectoryRoute(route, params) {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.navigate === 'function') {
                    window.HRMS_ADMIN.navigate(route, params || {});
                    return;
                }
                if (window.HRMS && typeof window.HRMS.loadPage === 'function') {
                    window.HRMS.loadPage(route, params || {});
                    return;
                }
                const query = new URLSearchParams(params || {}).toString();
                window.location.hash = route + (query ? '?' + query : '');
            }

            function openEmployeeDetails(key) {
                const record = employeeRecords[key] || employeeRecords[String(key)] || null;
                const employeeId = record ? Number(record.employee_id || 0) : Number(key || 0);
                if (!employeeId) {
                    showToast('Employee details are unavailable for this record.', true);
                    return;
                }
                saveDirectoryState();
                navigateDirectoryRoute('employee-details', { employee_id: employeeId });
            }

            const urls = {
                create: <?= json_encode($employeeCreateUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>,
                update: <?= json_encode($employeeUpdateUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>,
                verifyEfactor: <?= json_encode($employeeVerifyEfactorUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>,
                factorDocumentTypes: <?= json_encode($employeeFactorDocumentTypesUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>,
                factorDocuments: <?= json_encode($employeeFactorDocumentsUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>,
                factorDocumentSave: <?= json_encode($employeeFactorDocumentSaveUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>,
                factorBankAccounts: <?= json_encode($employeeFactorBankAccountsUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>,
                factorBankAccountSave: <?= json_encode($employeeFactorBankAccountSaveUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>,
                factorBankAccountDelete: <?= json_encode($employeeFactorBankAccountDeleteUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>,
                createIntakeLink: <?= json_encode($employeeIntakeLinkUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>,
                deactivate: <?= json_encode($employeeDeactivateUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>,
                delete: <?= json_encode($employeeDeleteUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>
            };

            const csrf = {
                name: root.getAttribute('data-csrf-name') || <?= json_encode($hrmsEmpCsrfName, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?> || '',
                hash: root.getAttribute('data-csrf-hash') || <?= json_encode($hrmsEmpCsrfHash, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?> || ''
            };

            let filteredRows = rows.slice();
            let page = 1;
            let pageSize = parseInt(pageSizeSelect ? pageSizeSelect.value : '10', 10) || 10;
            let sortKey = '';
            let sortDir = 1;
            let currentFactorUserId = 0;
            let factorDocumentTypesLoaded = false;
            let factorDocumentTypes = [];

            const fallbackDocumentSchemas = {
                aadhaar: {
                    fields: [
                        { key: 'aadhaar_number', label: 'Aadhaar Number', type: 'text', required: true, placeholder: '12 digit Aadhaar number', pattern: '^[0-9]{12}$', help: 'Stored later as hash + last 4, not plain display data.' },
                        { key: 'name_on_aadhaar', label: 'Name on Aadhaar', type: 'text', required: true, placeholder: 'Name printed on Aadhaar' },
                        { key: 'dob', label: 'Date of Birth', type: 'date', required: false },
                        { key: 'gender', label: 'Gender', type: 'select', required: false, options: ['Male', 'Female', 'Other'] },
                        { key: 'address', label: 'Address on Aadhaar', type: 'textarea', required: true, className: 'full', placeholder: 'Full address printed on Aadhaar' },
                        { key: 'pincode', label: 'PIN Code', type: 'text', required: false, placeholder: 'Postal code' }
                    ],
                    files: [
                        { key: 'front', label: 'Aadhaar Front', required: true, help: 'Upload front side softcopy.' },
                        { key: 'back', label: 'Aadhaar Back', required: true, help: 'Upload back side softcopy.' }
                    ]
                },
                pan: {
                    fields: [
                        { key: 'pan_number', label: 'PAN Number', type: 'text', required: true, placeholder: 'ABCDE1234F', pattern: '^[A-Z]{5}[0-9]{4}[A-Z]{1}$' },
                        { key: 'name_on_pan', label: 'Name on PAN', type: 'text', required: true, placeholder: 'Name printed on PAN' },
                        { key: 'father_name', label: 'Father\'s Name', type: 'text', required: false },
                        { key: 'dob', label: 'Date of Birth', type: 'date', required: false }
                    ],
                    files: [
                        { key: 'pan_card', label: 'PAN Card Softcopy', required: true }
                    ]
                },
                passport: {
                    fields: [
                        { key: 'passport_number', label: 'Passport Number', type: 'text', required: true },
                        { key: 'name_on_passport', label: 'Name on Passport', type: 'text', required: true },
                        { key: 'nationality', label: 'Nationality', type: 'text', required: false, placeholder: 'Indian' },
                        { key: 'issue_date', label: 'Issue Date', type: 'date', required: true },
                        { key: 'expiry_date', label: 'Expiry Date', type: 'date', required: true },
                        { key: 'place_of_issue', label: 'Place of Issue', type: 'text', required: false }
                    ],
                    files: [
                        { key: 'passport_front', label: 'Passport Front Page', required: true },
                        { key: 'passport_address', label: 'Passport Address Page', required: false }
                    ]
                },
                voter_id: {
                    fields: [
                        { key: 'voter_id_number', label: 'Voter ID Number', type: 'text', required: true },
                        { key: 'name_on_voter_id', label: 'Name on Voter ID', type: 'text', required: true },
                        { key: 'state', label: 'State', type: 'text', required: false }
                    ],
                    files: [
                        { key: 'voter_id_file', label: 'Voter ID Softcopy', required: true }
                    ]
                },
                driving_license: {
                    fields: [
                        { key: 'license_number', label: 'License Number', type: 'text', required: true },
                        { key: 'name_on_license', label: 'Name on License', type: 'text', required: true },
                        { key: 'issue_date', label: 'Issue Date', type: 'date', required: false },
                        { key: 'expiry_date', label: 'Expiry Date', type: 'date', required: true },
                        { key: 'issuing_authority', label: 'Issuing Authority', type: 'text', required: false }
                    ],
                    files: [
                        { key: 'license_file', label: 'Driving License Softcopy', required: true }
                    ]
                },
                address_proof: {
                    fields: [
                        { key: 'proof_name', label: 'Address Proof Name', type: 'text', required: true, placeholder: 'Electricity bill, rent agreement, etc.' },
                        { key: 'document_number', label: 'Reference Number', type: 'text', required: false },
                        { key: 'address', label: 'Address on Proof', type: 'textarea', required: true, className: 'full' },
                        { key: 'issue_date', label: 'Issue Date', type: 'date', required: false }
                    ],
                    files: [
                        { key: 'address_proof_file', label: 'Address Proof Softcopy', required: true }
                    ]
                },
                cancelled_cheque: {
                    fields: [
                        { key: 'account_holder_name', label: 'Account Holder Name', type: 'text', required: true },
                        { key: 'bank_name', label: 'Bank Name', type: 'text', required: true },
                        { key: 'ifsc_code', label: 'IFSC Code', type: 'text', required: true },
                        { key: 'account_number_last4', label: 'Account Last 4', type: 'text', required: false }
                    ],
                    files: [
                        { key: 'cancelled_cheque', label: 'Cancelled Cheque', required: true }
                    ]
                },
                bank_passbook: {
                    fields: [
                        { key: 'account_holder_name', label: 'Account Holder Name', type: 'text', required: true },
                        { key: 'bank_name', label: 'Bank Name', type: 'text', required: true },
                        { key: 'branch_name', label: 'Branch Name', type: 'text', required: false },
                        { key: 'ifsc_code', label: 'IFSC Code', type: 'text', required: true }
                    ],
                    files: [
                        { key: 'passbook_file', label: 'Passbook Softcopy', required: true }
                    ]
                },
                bank_statement: {
                    fields: [
                        { key: 'account_holder_name', label: 'Account Holder Name', type: 'text', required: true },
                        { key: 'bank_name', label: 'Bank Name', type: 'text', required: true },
                        { key: 'statement_period', label: 'Statement Period', type: 'text', required: false, placeholder: 'Example: Jan 2026' }
                    ],
                    files: [
                        { key: 'statement_file', label: 'Bank Statement Softcopy', required: true }
                    ]
                },
                education_certificate: {
                    fields: [
                        { key: 'qualification', label: 'Qualification', type: 'text', required: true },
                        { key: 'institution_name', label: 'Institution Name', type: 'text', required: false },
                        { key: 'passing_year', label: 'Passing Year', type: 'text', required: false },
                        { key: 'remarks', label: 'Notes', type: 'textarea', required: false, className: 'full' }
                    ],
                    files: [
                        { key: 'certificate_file', label: 'Certificate / Marksheet', required: true }
                    ]
                },
                experience_letter: {
                    fields: [
                        { key: 'company_name', label: 'Company Name', type: 'text', required: true },
                        { key: 'designation', label: 'Designation', type: 'text', required: false },
                        { key: 'from_date', label: 'From Date', type: 'date', required: false },
                        { key: 'to_date', label: 'To Date', type: 'date', required: false },
                        { key: 'remarks', label: 'Notes', type: 'textarea', required: false, className: 'full' }
                    ],
                    files: [
                        { key: 'experience_letter_file', label: 'Experience Letter Softcopy', required: true }
                    ]
                },
                profile_photo: {
                    fields: [
                        { key: 'photo_title', label: 'Photo Title', type: 'text', required: false, placeholder: 'Profile photo' }
                    ],
                    files: [
                        { key: 'profile_photo', label: 'Profile Photo', required: true, accept: '.jpg,.jpeg,.png,.webp' }
                    ]
                },
                nominee_proof: {
                    fields: [
                        { key: 'nominee_name', label: 'Nominee Name', type: 'text', required: true },
                        { key: 'relationship', label: 'Relationship', type: 'text', required: true },
                        { key: 'document_number', label: 'Document Number / Reference ID', type: 'text', required: false }
                    ],
                    files: [
                        { key: 'nominee_proof_file', label: 'Nominee Proof Softcopy', required: true }
                    ]
                },
                custom: {
                    fields: [
                        { key: 'custom_document_name', label: 'Document Name', type: 'text', required: true, placeholder: 'Example: Police verification certificate' },
                        { key: 'document_number', label: 'Document Number / Reference ID', type: 'text', required: false },
                        { key: 'issued_by', label: 'Issued By', type: 'text', required: false },
                        { key: 'issue_date', label: 'Issue Date', type: 'date', required: false },
                        { key: 'expiry_date', label: 'Expiry Date', type: 'date', required: false },
                        { key: 'notes', label: 'Notes / Text Details', type: 'textarea', required: false, className: 'full' }
                    ],
                    files: [
                        { key: 'document_file', label: 'Document Softcopy', required: false },
                        { key: 'supporting_file', label: 'Supporting File', required: false }
                    ]
                }
            };

            function normalize(value) {
                return String(value || '').toLowerCase().trim();
            }

            function saveDirectoryState() {
                try {
                    const selectedIds = Array.from(root.querySelectorAll('[data-emp-select]:checked')).map(function(field) {
                        const row = field.closest('[data-emp-row]');
                        return row ? String(row.dataset.empKey || '') : '';
                    }).filter(Boolean);
                    const state = {
                        search: searchFilter ? searchFilter.value : '',
                        scope: scopeFilter ? scopeFilter.value : 'workforce',
                        branch: branchFilter ? branchFilter.value : '',
                        department: departmentFilter ? departmentFilter.value : '',
                        designation: designationFilter ? designationFilter.value : '',
                        status: statusFilter ? statusFilter.value : '',
                        page: page,
                        pageSize: pageSize,
                        sortKey: sortKey,
                        sortDir: sortDir,
                        selectedIds: selectedIds,
                        scrollY: window.scrollY || 0
                    };
                    window.sessionStorage.setItem(directoryStateKey, JSON.stringify(state));
                } catch (error) {
                    // State preservation is progressive enhancement.
                }
            }

            function restoreDirectoryState() {
                try {
                    const saved = JSON.parse(window.sessionStorage.getItem(directoryStateKey) || 'null');
                    if (!saved || typeof saved !== 'object') return 0;

                    const setSelect = function(field, value) {
                        if (!field) return;
                        const requested = String(value || '');
                        const exists = Array.from(field.options || []).some(function(option) {
                            return option.value === requested;
                        });
                        if (exists) field.value = requested;
                    };

                    if (searchFilter) searchFilter.value = String(saved.search || '');
                    setSelect(scopeFilter, saved.scope || 'workforce');
                    setSelect(branchFilter, saved.branch || '');
                    setSelect(departmentFilter, saved.department || '');
                    setSelect(designationFilter, saved.designation || '');
                    setSelect(statusFilter, saved.status || '');
                    pageSize = [10, 20, 50].indexOf(Number(saved.pageSize)) !== -1 ? Number(saved.pageSize) : pageSize;
                    if (pageSizeSelect) pageSizeSelect.value = String(pageSize);
                    page = Math.max(1, Number(saved.page) || 1);
                    sortKey = ['name', 'organization', 'position', 'status', 'quality'].indexOf(String(saved.sortKey || '')) !== -1
                        ? String(saved.sortKey || '')
                        : '';
                    sortDir = Number(saved.sortDir) === -1 ? -1 : 1;

                    const selectedIds = Array.isArray(saved.selectedIds) ? saved.selectedIds.map(String) : [];
                    root.querySelectorAll('[data-emp-select]').forEach(function(field) {
                        const row = field.closest('[data-emp-row]');
                        field.checked = !!row && selectedIds.indexOf(String(row.dataset.empKey || '')) !== -1;
                    });

                    return Math.max(0, Number(saved.scrollY) || 0);
                } catch (error) {
                    return 0;
                }
            }

            function openExportModal() {
                if (!exportModal) return;
                exportModal.classList.add('is-open');
                exportModal.setAttribute('aria-hidden', 'false');
                document.documentElement.style.overflow = 'hidden';
                const first = exportModal.querySelector('input');
                if (first) window.setTimeout(function() { first.focus(); }, 60);
            }

            function closeExportModal() {
                if (!exportModal) return;
                exportModal.classList.remove('is-open');
                exportModal.setAttribute('aria-hidden', 'true');
                document.documentElement.style.overflow = '';
            }

            function buildUrl(template, id) {
                template = String(template || '').trim();
                id = encodeURIComponent(String(id || '').trim());

                if (!id) {
                    throw new Error('Missing employee ID.');
                }

                const placeholders = ['{id}', '%7Bid%7D', '%7BID%7D', encodeURIComponent('{id}')];

                for (let i = 0; i < placeholders.length; i += 1) {
                    if (template.indexOf(placeholders[i]) !== -1) {
                        return template.replace(placeholders[i], id);
                    }
                }

                return template.replace(/\/+$/, '') + '/' + id;
            }

            function showToast(message, isError) {
                if (!toast) {
                    alert(message);
                    return;
                }

                toast.className = 'emp-toast is-visible' + (isError ? ' is-error' : '');
                toast.innerHTML = '<i data-lucide="' + (isError ? 'circle-alert' : 'circle-check') + '"></i><span>' + message + '</span>';
                if (window.lucide) lucide.createIcons({
                    attrs: {
                        'stroke-width': 2
                    }
                });

                window.clearTimeout(showToast._timer);
                showToast._timer = window.setTimeout(function() {
                    toast.className = 'emp-toast';
                    toast.textContent = '';
                }, 3200);
            }

            function refreshPage() {
                if (window.HRMS && typeof window.HRMS.loadPage === 'function') {
                    window.HRMS.loadPage('employee-list');
                    return;
                }

                if (typeof window.loadHrmsPage === 'function') {
                    window.loadHrmsPage('employee-list');
                    return;
                }

                window.location.reload();
            }

            function closeMenus() {
                root.querySelectorAll('[data-emp-menu].is-open').forEach(function(menu) {
                    menu.classList.remove('is-open');
                });
                root.querySelectorAll('[data-emp-menu-toggle]').forEach(function(button) {
                    button.setAttribute('aria-expanded', 'false');
                });
            }

            function updateSelectedCount() {
                const selected = root.querySelectorAll('[data-emp-select]:checked').length;
                if (selectedLabel) {
                    selectedLabel.textContent = selected ? selected + ' selected' : '';
                }

                if (selectAll) {
                    const visibleSelectable = filteredRows.filter(function(row) {
                        return row.style.display !== 'none';
                    });
                    const selectedVisible = visibleSelectable.filter(function(row) {
                        const checkbox = row.querySelector('[data-emp-select]');
                        return checkbox && checkbox.checked;
                    });
                    selectAll.checked = visibleSelectable.length > 0 && selectedVisible.length === visibleSelectable.length;
                    selectAll.indeterminate = selectedVisible.length > 0 && selectedVisible.length < visibleSelectable.length;
                }
            }

            function compareRows(a, b, key) {
                let av = a.dataset[key] || '';
                let bv = b.dataset[key] || '';

                if (key === 'joining') {
                    av = av ? Date.parse(av) : 0;
                    bv = bv ? Date.parse(bv) : 0;
                    return (av - bv) * sortDir;
                }

                return av.localeCompare(bv) * sortDir;
            }

            function renderPagination(total) {
                if (!pageList) return;

                const pages = Math.max(1, Math.ceil(total / pageSize));
                page = Math.min(Math.max(1, page), pages);
                pageList.innerHTML = '';

                const windowSize = 5;
                let start = Math.max(1, page - 2);
                let end = Math.min(pages, start + windowSize - 1);
                start = Math.max(1, end - windowSize + 1);

                for (let i = start; i <= end; i++) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'emp-page-btn' + (i === page ? ' is-active' : '');
                    btn.dataset.empPage = String(i);
                    btn.textContent = String(i);
                    pageList.appendChild(btn);
                }
            }

            function applyFilters(resetPage) {
                const query = normalize(searchFilter ? searchFilter.value : '');
                const scope = scopeFilter ? scopeFilter.value : 'workforce';
                const branch = branchFilter ? branchFilter.value : '';
                const department = departmentFilter ? departmentFilter.value : '';
                const designation = designationFilter ? designationFilter.value : '';
                const status = statusFilter ? statusFilter.value : '';

                filteredRows = rows.filter(function(row) {
                    const matchQuery = !query || normalize(row.dataset.search).includes(query);
                    const recordClassification = row.dataset.recordClassification || 'workforce';
                    const quality = row.dataset.quality || 'review_required';
                    const matchScope = scope === 'all'
                        || (scope === 'test_demo' && recordClassification === 'test_demo')
                        || (scope === 'review' && recordClassification !== 'test_demo' && quality !== 'ready' && quality !== 'historical')
                        || (scope === 'workforce' && recordClassification !== 'test_demo');
                    const matchBranch = !branch || row.dataset.branch === branch;
                    const matchDepartment = !department || row.dataset.department === department;
                    const matchDesignation = !designation || row.dataset.designation === designation;
                    const matchStatus = !status || row.dataset.status === status;

                    return matchQuery && matchScope && matchBranch && matchDepartment && matchDesignation && matchStatus;
                });

                if (sortKey) {
                    filteredRows.sort(function(a, b) {
                        return compareRows(a, b, sortKey);
                    });
                }

                if (resetPage !== false) page = 1;
                renderRows();
            }

            function getSelectedText(field, fallback) {
                if (!field || !field.value) return fallback;
                const option = field.options && field.selectedIndex >= 0 ? field.options[field.selectedIndex] : null;
                return option ? option.textContent.trim() : String(field.value || '').trim();
            }

            function updateFilterSummary(total) {
                if (!filterSummary) return;

                const parts = [];
                const query = searchFilter && searchFilter.value.trim() ? 'Search: ' + searchFilter.value.trim() : '';
                if (query) parts.push(query);
                parts.push(getSelectedText(scopeFilter, 'Workforce'));
                parts.push(getSelectedText(branchFilter, 'All branches'));
                parts.push(getSelectedText(departmentFilter, 'All departments'));
                parts.push(getSelectedText(designationFilter, 'All designations'));
                parts.push(getSelectedText(statusFilter, 'All status'));

                filterSummary.textContent = 'Showing ' + total + ' employee' + (total === 1 ? '' : 's') + ' · ' + parts.join(' · ');
            }

            function renderRows() {
                const total = filteredRows.length;
                const start = (page - 1) * pageSize;
                const end = start + pageSize;
                const pageRows = filteredRows.slice(start, end);
                const tbody = root.querySelector('[data-emp-table-body]');

                rows.forEach(function(row) {
                    row.style.display = 'none';
                });

                if (tbody) {
                    pageRows.forEach(function(row) {
                        row.style.display = '';
                        tbody.appendChild(row);
                    });
                }

                if (emptyState) {
                    emptyState.classList.toggle('is-visible', total === 0);
                }

                if (footerInfo) {
                    footerInfo.textContent = total ?
                        'Showing ' + (start + 1) + ' to ' + Math.min(end, total) + ' of ' + total + ' employees' :
                        'Showing 0 employees';
                }

                if (countLabel) {
                    countLabel.textContent = total + ' employees';
                }

                updateFilterSummary(total);
                renderPagination(total);
                updateSelectedCount();
                saveDirectoryState();
            }

            function switchTab(tab) {
                root.querySelectorAll('[data-emp-tab]').forEach(function(btn) {
                    btn.classList.toggle('is-active', btn.dataset.empTab === tab);
                });
                root.querySelectorAll('[data-emp-section]').forEach(function(section) {
                    section.classList.toggle('is-active', section.dataset.empSection === tab);
                });
            }

            function setField(name, value) {
                const field = form ? form.querySelector('[data-emp-field="' + name + '"]') : null;
                if (!field) return;

                if (field.type === 'checkbox') {
                    field.checked = String(value) === '1' || value === true;
                    return;
                }

                field.value = value == null ? '' : String(value);
            }


            function setEfactorStatus(message, state) {
                if (!efactorStatus) return;
                efactorStatus.classList.remove('is-verified', 'is-error');
                if (state === 'verified') efactorStatus.classList.add('is-verified');
                if (state === 'error') efactorStatus.classList.add('is-error');
                efactorStatus.textContent = message || 'Not verified. Required before ERP/login access.';
            }

            function copyWorkIdentityToEfactor() {
                if (!form) return;
                const efactorEmail = form.querySelector('[data-emp-field="efactor_email"]');
                const workEmail = form.querySelector('[data-emp-field="work_email"]');
                const efactorMobile = form.querySelector('[data-emp-field="efactor_mobile"]');
                const mobile = form.querySelector('[data-emp-field="mobile"]');
                if (efactorEmail && !efactorEmail.value.trim() && workEmail && workEmail.value.trim()) {
                    efactorEmail.value = workEmail.value.trim();
                }
                if (efactorMobile && !efactorMobile.value.trim() && mobile && mobile.value.trim()) {
                    efactorMobile.value = mobile.value.trim();
                }
            }

            async function verifyEfactorUser() {
                if (!form || !urls.verifyEfactor) return;
                copyWorkIdentityToEfactor();

                const factorIdField = form.querySelector('[data-emp-field="factor_user_id"]');
                const factorEmailField = form.querySelector('[data-emp-field="efactor_email"]');
                const factorMobileField = form.querySelector('[data-emp-field="efactor_mobile"]');
                const factorId = factorIdField ? factorIdField.value.trim() : '';
                const factorEmail = factorEmailField ? factorEmailField.value.trim() : '';
                const factorMobile = factorMobileField ? factorMobileField.value.trim() : '';

                if (!factorId || !factorEmail || !factorMobile) {
                    setEfactorStatus('Enter eFactor User ID, email, and mobile number. All three must match the same eFactor account.', 'error');
                    if (!factorId && factorIdField) factorIdField.focus();
                    else if (!factorEmail && factorEmailField) factorEmailField.focus();
                    else if (!factorMobile && factorMobileField) factorMobileField.focus();
                    showToast('eFactor verification requires User ID + email + mobile number.', true);
                    return;
                }

                const data = new FormData();
                ['id', 'employee_id', 'factor_user_id', 'efactor_email', 'efactor_mobile', 'work_email', 'mobile'].forEach(function(name) {
                    const field = form.querySelector('[data-emp-field="' + name + '"]');
                    if (field && field.value) data.append(name, field.value);
                });

                setEfactorStatus('Verifying eFactor ID, email, and mobile...', '');
                try {
                    const payload = await postForm(urls.verifyEfactor, data);
                    const user = payload && payload.data && payload.data.user ? payload.data.user : (payload && payload.user ? payload.user : null);
                    if (user) {
                        setField('factor_user_id', user.id || '');
                        setField('efactor_email', user.email || '');
                        setField('efactor_mobile', user.phone || '');
                        if (!form.querySelector('[data-emp-field="first_name"]').value && user.first_name) setField('first_name', user.first_name);
                        if (!form.querySelector('[data-emp-field="last_name"]').value && user.last_name) setField('last_name', user.last_name);
                        if (!form.querySelector('[data-emp-field="work_email"]').value && user.email) setField('work_email', user.email);
                        if (!form.querySelector('[data-emp-field="mobile"]').value && user.phone) setField('mobile', user.phone);
                        setEfactorStatus('Verified: ' + (user.display_name || user.email || ('eFactor #' + user.id)), 'verified');
                        setAssetsState(user.id || 0);
                        loadFactorDocumentTypes();
                        loadFactorDocuments(user.id || 0);
                        loadFactorBankAccounts(user.id || 0);
                        showToast('eFactor user verified.', false);
                    } else {
                        const verifiedId = form.querySelector('[data-emp-field="factor_user_id"]') ? form.querySelector('[data-emp-field="factor_user_id"]').value : '';
                        setEfactorStatus('Verified eFactor account.', 'verified');
                        setAssetsState(verifiedId || 0);
                        loadFactorDocumentTypes();
                        loadFactorDocuments(verifiedId || 0);
                        loadFactorBankAccounts(verifiedId || 0);
                    }
                } catch (error) {
                    setEfactorStatus(error.message || 'Unable to verify eFactor user.', 'error');
                    showToast(error.message || 'Unable to verify eFactor user.', true);
                }
            }

            function openIntakeModal() {
                if (!intakeModal || !intakeForm) return;
                intakeForm.reset();
                if (intakeResult) intakeResult.textContent = 'After eFactor verification, the secure public form link will appear here.';
                intakeModal.classList.add('is-open');
                intakeModal.setAttribute('aria-hidden', 'false');
                document.documentElement.style.overflow = 'hidden';
                window.setTimeout(function() {
                    const field = intakeForm.querySelector('[name="prefill_email"]');
                    if (field) field.focus();
                }, 80);
                if (window.lucide) lucide.createIcons({ attrs: { 'stroke-width': 2 } });
            }

            function closeIntakeModal() {
                if (!intakeModal) return;
                intakeModal.classList.remove('is-open');
                intakeModal.setAttribute('aria-hidden', 'true');
                document.documentElement.style.overflow = '';
            }

            async function submitIntakeForm(event) {
                event.preventDefault();
                if (!intakeForm) return;

                if (typeof intakeForm.reportValidity === 'function' && !intakeForm.reportValidity()) {
                    showToast('Complete required eFactor and work details before generating the link.', true);
                    return;
                }

                const originalText = intakeSubmitBtn ? intakeSubmitBtn.textContent : '';
                if (intakeSubmitBtn) {
                    intakeSubmitBtn.disabled = true;
                    intakeSubmitBtn.textContent = 'Generating...';
                }

                try {
                    const data = new FormData(intakeForm);
                    const expiresOn = data.get('expires_on');
                    if (expiresOn) {
                        data.append('expires_at', expiresOn + ' 23:59:59');
                    }
                    const payload = await postForm(urls.createIntakeLink || intakeForm.action, data);
                    const link = (payload && payload.data && payload.data.public_url) || payload.public_url || '';
                    if (intakeResult) {
                        intakeResult.textContent = link || 'Employee intake link generated.';
                    }
                    if (link && navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(link).catch(function() {});
                    }
                    showToast(link ? 'Employee intake link generated and copied.' : 'Employee intake link generated.', false);
                } catch (error) {
                    showToast(error.message || 'Unable to generate employee intake link.', true);
                } finally {
                    if (intakeSubmitBtn) {
                        intakeSubmitBtn.disabled = false;
                        intakeSubmitBtn.textContent = originalText;
                    }
                }
            }

            function openModal(mode, key, returnFocus) {
                if (!modal || !form) return;

                modalReturnFocus = returnFocus && typeof returnFocus.focus === 'function'
                    ? returnFocus
                    : document.activeElement && typeof document.activeElement.focus === 'function'
                    ? document.activeElement
                    : null;
                closeMenus();
                form.reset();
                resetFactorDocumentForm();
                resetFactorBankForm();
                setAssetsState(0);
                switchTab('personal');

                const title = root.querySelector('[data-emp-modal-title]');
                const kicker = root.querySelector('[data-emp-modal-kicker]');
                const copy = root.querySelector('[data-emp-modal-copy]');
                const record = key ? employeeRecords[key] : null;
                const isEdit = mode === 'edit' && record;
                const employeeId = isEdit ? record.employee_id : '';
                const assignmentLock = root.querySelector('[data-emp-assignment-lock]');
                const governedFields = ['branch_id', 'department_id', 'designation_id'];

                form.action = isEdit ? buildUrl(urls.update, employeeId) : urls.create;
                form.dataset.empMode = isEdit ? 'edit' : 'add';
                if (title) title.textContent = isEdit ? 'Edit Employee' : 'Add Employee';
                if (kicker) kicker.textContent = isEdit ? 'Employee Update' : 'Manual Employee Entry';
                if (copy) copy.innerHTML = isEdit ? 'Update permitted identity, contact, lifecycle, and access fields. Assignment changes continue through Employee Movements.' : 'Verify the employee identity first, then complete employment and access details. Employee code is generated automatically.';
                if (submitBtn) submitBtn.textContent = isEdit ? 'Update Employee' : 'Save Employee';
                if (assignmentLock) assignmentLock.hidden = !isEdit;
                governedFields.forEach(function(name) {
                    const field = form.querySelector('[data-emp-field="' + name + '"]');
                    if (field) {
                        field.disabled = !!isEdit;
                        field.setAttribute('aria-disabled', isEdit ? 'true' : 'false');
                    }
                });

                setField('id', employeeId || '');
                setField('employee_id', employeeId || '');
                setField('employee_code', isEdit ? record.employee_code : '');
                setField('first_name', isEdit ? record.first_name : '');
                setField('last_name', isEdit ? record.last_name : '');
                setField('work_email', isEdit ? record.work_email : '');
                setField('personal_email', isEdit ? record.personal_email : '');
                setField('mobile', isEdit ? record.mobile : '');
                setField('branch_id', isEdit ? record.branch_id : '');
                setField('department_id', isEdit ? record.department_id : '');
                setField('designation_id', isEdit ? record.designation_id : '');
                setField('joining_date', isEdit ? record.joining_date : '');
                setField('employment_type', isEdit ? record.employment_type : 'full_time');
                setField('status', isEdit ? record.status : 'active');
                setField('can_login', isEdit ? record.can_login : 1);
                setField('factor_user_id', isEdit ? record.factor_user_id : '');
                setField('efactor_email', isEdit ? (record.external_email || record.work_email) : '');
                setField('efactor_mobile', isEdit ? record.mobile : '');
                setEfactorStatus(isEdit && record.factor_user_id ? 'Verified eFactor user #' + record.factor_user_id : 'Not verified. Required before saving employee.', isEdit && record.factor_user_id ? 'verified' : '');
                setAssetsState(isEdit && record.factor_user_id ? record.factor_user_id : 0);
                loadFactorDocumentTypes();
                if (isEdit && record.factor_user_id) {
                    loadFactorDocuments(record.factor_user_id);
                    loadFactorBankAccounts(record.factor_user_id);
                }

                modal.classList.add('is-open');
                modal.setAttribute('aria-hidden', 'false');
                document.documentElement.style.overflow = 'hidden';

                window.setTimeout(function() {
                    // The form opens on Personal Details, so focus a control that is
                    // visible in that active section. Focusing the hidden eFactor ID
                    // field left keyboard users behind the modal on the launch button.
                    const focusField = form.querySelector('[data-emp-field="first_name"]');
                    if (focusField) focusField.focus();
                }, 80);

                if (window.lucide) lucide.createIcons({
                    attrs: {
                        'stroke-width': 2
                    }
                });
            }

            function closeModal() {
                if (!modal) return;
                modal.classList.remove('is-open');
                modal.setAttribute('aria-hidden', 'true');
                document.documentElement.style.overflow = '';
                const returnFocus = modalReturnFocus;
                modalReturnFocus = null;
                if (returnFocus && returnFocus.isConnected) {
                    window.setTimeout(function() { returnFocus.focus(); }, 0);
                }
            }

            function readCookie(name) {
                name = String(name || '').trim();
                if (!name || !document.cookie) return '';
                const pairs = document.cookie.split(';');
                for (let i = 0; i < pairs.length; i += 1) {
                    const part = pairs[i].trim();
                    const eq = part.indexOf('=');
                    if (eq < 0) continue;
                    const key = part.substring(0, eq);
                    if (key === name) {
                        try {
                            return decodeURIComponent(part.substring(eq + 1));
                        } catch (error) {
                            return part.substring(eq + 1);
                        }
                    }
                }
                return '';
            }

            function readMetaContent(names) {
                names = Array.isArray(names) ? names : [names];
                for (let i = 0; i < names.length; i += 1) {
                    const name = String(names[i] || '').trim();
                    if (!name) continue;
                    const node = document.querySelector('meta[name="' + name.replace(/"/g, '') + '"]');
                    if (node && node.getAttribute('content')) {
                        return node.getAttribute('content');
                    }
                }
                return '';
            }

            function detectCsrfName() {
                return csrf.name ||
                    window.HRMS_CSRF_NAME ||
                    window.csrfTokenName ||
                    window.csrfName ||
                    readMetaContent(['csrf-token-name', 'csrf-name']) ||
                    'rise_csrf_token';
            }

            function detectCsrfHash() {
                return csrf.hash ||
                    window.HRMS_CSRF_HASH ||
                    window.csrfHash ||
                    window.csrfToken ||
                    readMetaContent(['csrf-token', 'csrf-hash']) ||
                    readCookie('rise_csrf_cookie') ||
                    readCookie('csrf_cookie_name') ||
                    '';
            }

            function setCsrf(name, hash) {
                if (name) csrf.name = String(name);
                if (hash) csrf.hash = String(hash);
                if (csrf.name) root.setAttribute('data-csrf-name', csrf.name);
                if (csrf.hash) root.setAttribute('data-csrf-hash', csrf.hash);
            }

            function appendHrmsBridgeParams(url) {
                const raw = String(url || '').trim();
                if (!raw) return raw;

                try {
                    const target = new URL(raw, window.location.href);
                    const current = new URLSearchParams(window.location.search || '');
                    ['user_id', 'appuser'].forEach(function(key) {
                        const value = current.get(key);
                        if (value && !target.searchParams.has(key)) {
                            target.searchParams.set(key, value);
                        }
                    });
                    return target.toString();
                } catch (error) {
                    return raw;
                }
            }

            function applyCsrfToFormData(formData) {
                if (!formData || typeof formData.set !== 'function') return;

                const name = detectCsrfName();
                const hash = detectCsrfHash();
                if (!hash) return;

                if (name) {
                    formData.set(name, hash);
                }

                if (!csrf.name) {
                    ['rise_csrf_token', 'csrf_test_name'].forEach(function(fallbackName) {
                        if (fallbackName && fallbackName !== name && !formData.has(fallbackName)) {
                            formData.append(fallbackName, hash);
                        }
                    });
                }
            }

            function applyCsrfHeaders(headers) {
                const hash = detectCsrfHash();
                if (!hash) return headers;
                headers['X-CSRF-TOKEN'] = hash;
                headers['X-CSRF-HASH'] = hash;
                return headers;
            }

            function updateCsrfFromPayload(payload) {
                let nextName = '';
                let nextHash = '';

                if (payload && typeof payload === 'object') {
                    nextName = payload.csrf_name || payload.csrfName || '';
                    nextHash = payload.csrf_hash || payload.csrfHash || payload.csrf_token || payload.csrfToken || '';
                    if (payload.csrf && typeof payload.csrf === 'object') {
                        nextName = nextName || payload.csrf.name || payload.csrf.token_name || '';
                        nextHash = nextHash || payload.csrf.hash || payload.csrf.token || '';
                    }
                }

                nextHash = nextHash || readCookie('rise_csrf_cookie') || readCookie('csrf_cookie_name') || '';
                if (nextName || nextHash) {
                    setCsrf(nextName, nextHash);
                }
            }

            function parseJsonResponse(text) {
                try {
                    return text ? JSON.parse(text) : null;
                } catch (error) {
                    return null;
                }
            }

            async function postForm(actionUrl, formData) {
                formData = formData || new FormData();
                applyCsrfToFormData(formData);

                const headers = applyCsrfHeaders({
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                });

                const response = await fetch(appendHrmsBridgeParams(actionUrl), {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: headers,
                    body: formData
                });

                const text = await response.text();
                const payload = parseJsonResponse(text);
                updateCsrfFromPayload(payload);

                if (!response.ok || (payload && payload.success === false)) {
                    const message = (payload && payload.message) || text || (response.status === 403 ? 'Request forbidden. Refresh the page and try again.' : 'Request failed.');
                    throw new Error(message);
                }

                return payload || {
                    success: true,
                    message: 'Saved successfully.'
                };
            }


            async function getJson(url) {
                const response = await fetch(appendHrmsBridgeParams(url), {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });
                const text = await response.text();
                const payload = parseJsonResponse(text);
                updateCsrfFromPayload(payload);
                if (!response.ok || (payload && payload.success === false)) {
                    throw new Error((payload && payload.message) || text || 'Request failed.');
                }
                return payload || { success: true, data: {} };
            }

            function buildFactorUrl(template, factorUserId) {
                template = String(template || '').trim();
                factorUserId = encodeURIComponent(String(factorUserId || '').trim());
                if (!template || !factorUserId) {
                    throw new Error('Missing eFactor user ID.');
                }
                return template
                    .replace('{factorUserId}', factorUserId)
                    .replace('%7BfactorUserId%7D', factorUserId)
                    .replace('%7BFACTORUSERID%7D', factorUserId);
            }

            function buildFactorBankUrl(template, factorUserId, bankAccountId) {
                template = String(template || '').trim();
                factorUserId = encodeURIComponent(String(factorUserId || '').trim());
                bankAccountId = encodeURIComponent(String(bankAccountId || '').trim());
                if (!template || !factorUserId) {
                    throw new Error('Missing eFactor user ID.');
                }
                return template
                    .replace('{factorUserId}', factorUserId)
                    .replace('%7BfactorUserId%7D', factorUserId)
                    .replace('%7BFACTORUSERID%7D', factorUserId)
                    .replace('{bankAccountId}', bankAccountId)
                    .replace('%7BbankAccountId%7D', bankAccountId)
                    .replace('%7BBANKACCOUNTID%7D', bankAccountId);
            }

            function getBankField(name) {
                return root.querySelector('[data-emp-bank-field="' + name + '"]');
            }

            function getBankFieldValue(name) {
                const field = getBankField(name);
                if (!field) return '';
                if (field.type === 'checkbox') return field.checked ? '1' : '0';
                return String(field.value || '').trim();
            }

            function setBankField(name, value) {
                const field = getBankField(name);
                if (!field) return;
                if (field.type === 'checkbox') {
                    field.checked = String(value) === '1' || value === 1 || value === true;
                    return;
                }
                field.value = value == null ? '' : String(value);
            }

            function resetFactorBankForm() {
                setBankField('bank_account_id', '');
                setBankField('account_holder_name', '');
                setBankField('bank_name', '');
                setBankField('branch_name', '');
                setBankField('ifsc_code', '');
                setBankField('account_type', 'salary');
                setBankField('verification_status', 'pending');
                setBankField('account_number', '');
                setBankField('confirm_account_number', '');
                setBankField('allow_payroll_credit', 1);
                setBankField('is_primary_payroll', 1);
            }

            function validateBankForm() {
                if (!currentFactorUserId) {
                    switchTab('access');
                    throw new Error('Verify an existing eFactor user before adding bank details.');
                }
                const required = [
                    ['account_holder_name', 'Account holder name'],
                    ['bank_name', 'Bank name'],
                    ['ifsc_code', 'IFSC code']
                ];
                const missing = [];
                required.forEach(function(pair) {
                    if (!getBankFieldValue(pair[0])) missing.push(pair[1]);
                });
                const bankId = getBankFieldValue('bank_account_id');
                const accountNumber = getBankFieldValue('account_number');
                const confirmAccountNumber = getBankFieldValue('confirm_account_number');
                if (!bankId && !accountNumber) missing.push('Account number');
                if (accountNumber || confirmAccountNumber) {
                    if (accountNumber !== confirmAccountNumber) {
                        throw new Error('Account number and confirm account number do not match.');
                    }
                    const cleanAccount = accountNumber.replace(/[^A-Za-z0-9]/g, '');
                    if (cleanAccount.length < 6 || cleanAccount.length > 32) {
                        throw new Error('Account number must be 6 to 32 letters/digits.');
                    }
                }
                const ifsc = getBankFieldValue('ifsc_code').toUpperCase();
                if (ifsc && !/^[A-Z]{4}0[A-Z0-9]{6}$/.test(ifsc)) {
                    throw new Error('Enter a valid IFSC code, for example HDFC0001234.');
                }
                if (missing.length) {
                    throw new Error('Complete required bank fields: ' + missing.join(', '));
                }
            }

            function bankStatusChip(status) {
                status = normalizeCode(status || 'pending');
                const label = status.replace(/_/g, ' ').replace(/\b\w/g, function(ch) { return ch.toUpperCase(); });
                let cls = 'emp-status-chip';
                if (status === 'verified') cls += ' is-verified';
                else if (status === 'rejected') cls += ' is-rejected';
                else cls += ' is-pending';
                return '<span class="' + cls + '">' + escapeHtml(label) + '</span>';
            }

            function renderBankAccounts(items) {
                if (!bankList) return;
                if (!items || !items.length) {
                    bankList.innerHTML = '<div class="emp-assets-empty">No bank accounts saved yet. Add payroll bank details above.</div>';
                    return;
                }
                bankList.innerHTML = '';
                items.forEach(function(item) {
                    const card = document.createElement('div');
                    card.className = 'emp-doc-card';
                    card.dataset.bankPayload = JSON.stringify(item || {});
                    const bankName = item.bank_name || 'Bank Account';
                    const masked = item.account_number_masked || ('XXXX' + (item.account_number_last4 || ''));
                    const payrollText = parseInt(item.allow_payroll_credit || 0, 10) === 1 ? 'Payroll enabled' : 'Payroll disabled';
                    const primaryText = parseInt(item.is_primary_payroll || item.is_primary || 0, 10) === 1 ? 'Primary payroll' : 'Secondary';
                    card.innerHTML =
                        '<div class="emp-doc-card-head">' +
                            '<div><strong>' + escapeHtml(bankName) + ' · ' + escapeHtml(masked) + '</strong><br>' +
                            '<small>' + escapeHtml(item.account_holder_name || '') + ' · ' + escapeHtml(item.ifsc_code || '') + '</small></div>' +
                            bankStatusChip(item.verification_status || 'pending') +
                        '</div>' +
                        '<div class="emp-doc-detail-list">' +
                            '<div class="emp-doc-detail-item"><span>Branch</span><strong>' + escapeHtml(item.branch_name || 'Not set') + '</strong></div>' +
                            '<div class="emp-doc-detail-item"><span>Account Type</span><strong>' + escapeHtml(item.account_type || 'salary') + '</strong></div>' +
                            '<div class="emp-doc-detail-item"><span>Payroll</span><strong>' + escapeHtml(payrollText) + '</strong></div>' +
                            '<div class="emp-doc-detail-item"><span>Priority</span><strong>' + escapeHtml(primaryText) + '</strong></div>' +
                        '</div>' +
                        '<div class="emp-doc-actions">' +
                            '<button type="button" class="emp-btn" data-emp-action="edit-factor-bank">Edit</button>' +
                            '<button type="button" class="emp-btn emp-btn-danger" data-emp-action="delete-factor-bank">Delete</button>' +
                        '</div>';
                    bankList.appendChild(card);
                });
                if (window.lucide) lucide.createIcons({ attrs: { 'stroke-width': 2 } });
            }

            async function loadFactorBankAccounts(factorUserId) {
                factorUserId = parseInt(factorUserId || currentFactorUserId || 0, 10) || 0;
                if (!factorUserId || !urls.factorBankAccounts) return;
                if (bankList) bankList.innerHTML = '<div class="emp-assets-empty">Loading bank accounts...</div>';
                try {
                    const payload = await getJson(buildFactorBankUrl(urls.factorBankAccounts, factorUserId, ''));
                    const items = (payload && payload.data && payload.data.bank_accounts) || payload.bank_accounts || [];
                    renderBankAccounts(items);
                } catch (error) {
                    if (bankList) bankList.innerHTML = '<div class="emp-assets-empty">Unable to load bank accounts.</div>';
                    showToast(error.message || 'Unable to load bank accounts.', true);
                }
            }

            async function saveFactorBankAccount() {
                try {
                    validateBankForm();
                } catch (error) {
                    showToast(error.message || 'Bank form is incomplete.', true);
                    return;
                }
                const formData = new FormData();
                ['bank_account_id', 'account_holder_name', 'bank_name', 'branch_name', 'ifsc_code', 'account_type', 'verification_status', 'account_number', 'confirm_account_number', 'allow_payroll_credit', 'is_primary_payroll'].forEach(function(name) {
                    formData.append(name, getBankFieldValue(name));
                });
                formData.append('factor_user_id', String(currentFactorUserId));
                const originalText = bankSaveText ? bankSaveText.textContent : '';
                if (bankSaveBtn) bankSaveBtn.disabled = true;
                if (bankSaveText) bankSaveText.textContent = 'Saving...';
                if (bankSaveIcon) bankSaveIcon.setAttribute('data-lucide', 'loader-2');
                if (window.lucide) lucide.createIcons({ attrs: { 'stroke-width': 2 } });
                try {
                    const payload = await postForm(buildFactorBankUrl(urls.factorBankAccountSave, currentFactorUserId, ''), formData);
                    showToast((payload && payload.message) || 'Bank account saved.', false);
                    resetFactorBankForm();
                    await loadFactorBankAccounts(currentFactorUserId);
                } catch (error) {
                    showToast(error.message || 'Unable to save bank account.', true);
                } finally {
                    if (bankSaveBtn) bankSaveBtn.disabled = false;
                    if (bankSaveText) bankSaveText.textContent = originalText || 'Save Bank Account';
                    if (bankSaveIcon) bankSaveIcon.setAttribute('data-lucide', 'save');
                    if (window.lucide) lucide.createIcons({ attrs: { 'stroke-width': 2 } });
                }
            }

            function editFactorBankAccount(button) {
                const card = button ? button.closest('.emp-doc-card') : null;
                if (!card || !card.dataset.bankPayload) return;
                try {
                    const item = JSON.parse(card.dataset.bankPayload || '{}');
                    setBankField('bank_account_id', item.id || '');
                    setBankField('account_holder_name', item.account_holder_name || '');
                    setBankField('bank_name', item.bank_name || '');
                    setBankField('branch_name', item.branch_name || '');
                    setBankField('ifsc_code', item.ifsc_code || '');
                    setBankField('account_type', item.account_type || 'salary');
                    setBankField('verification_status', item.verification_status || 'pending');
                    setBankField('account_number', '');
                    setBankField('confirm_account_number', '');
                    setBankField('allow_payroll_credit', parseInt(item.allow_payroll_credit || 0, 10) === 1);
                    setBankField('is_primary_payroll', parseInt(item.is_primary_payroll || item.is_primary || 0, 10) === 1);
                    showToast('Bank account loaded. Leave account number blank to keep existing number.', false);
                } catch (error) {}
            }

            async function deleteFactorBankAccount(button) {
                const card = button ? button.closest('.emp-doc-card') : null;
                if (!card || !card.dataset.bankPayload) return;
                let item = {};
                try { item = JSON.parse(card.dataset.bankPayload || '{}'); } catch (error) {}
                const id = parseInt(item.id || 0, 10) || 0;
                if (!id) return;
                if (!window.confirm('Delete this bank account from active payroll selection?')) return;
                const formData = new FormData();
                formData.append('bank_account_id', String(id));
                formData.append('factor_user_id', String(currentFactorUserId));
                try {
                    const payload = await postForm(buildFactorBankUrl(urls.factorBankAccountDelete, currentFactorUserId, id), formData);
                    showToast((payload && payload.message) || 'Bank account deleted.', false);
                    await loadFactorBankAccounts(currentFactorUserId);
                    resetFactorBankForm();
                } catch (error) {
                    showToast(error.message || 'Unable to delete bank account.', true);
                }
            }

            function getDocField(name) {
                return root.querySelector('[data-emp-doc-field="' + name + '"]');
            }

            function getDocFieldValue(name) {
                const field = getDocField(name);
                return field ? String(field.value || '').trim() : '';
            }

            function setDocField(name, value) {
                const field = getDocField(name);
                if (!field) return;
                field.value = value == null ? '' : String(value);
            }

            function parseSchema(value, fallback) {
                if (Array.isArray(value)) return value;
                if (value && typeof value === 'object') {
                    if (Array.isArray(value.fields)) return value.fields;
                    if (Array.isArray(value.files)) return value.files;
                    return fallback || [];
                }
                if (typeof value === 'string' && value.trim()) {
                    try {
                        const decoded = JSON.parse(value);
                        return parseSchema(decoded, fallback);
                    } catch (error) {}
                }
                return fallback || [];
            }

            function fallbackSchema(typeCode) {
                typeCode = normalizeCode(typeCode || 'custom');
                return fallbackDocumentSchemas[typeCode] || fallbackDocumentSchemas.custom;
            }

            function normalizeCode(value) {
                return String(value || '').toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
            }

            function normalizeDocumentType(item) {
                const code = normalizeCode(item.document_type_code || item.code || 'custom') || 'custom';
                const fallback = fallbackSchema(code);
                const parsedFields = parseSchema(item.field_schema || item.field_schema_json || item.fields, []);
                const parsedFiles = parseSchema(item.file_schema || item.file_schema_json || item.files, []);
                return {
                    id: item.id || 0,
                    document_type_code: code,
                    document_type_name: item.document_type_name || item.name || code.replace(/_/g, ' '),
                    document_category: item.document_category || 'custom',
                    description: item.description || '',
                    is_custom_allowed: parseInt(item.is_custom_allowed || 0, 10) === 1,
                    fields: parsedFields.length ? parsedFields : fallback.fields,
                    files: parsedFiles.length ? parsedFiles : fallback.files
                };
            }

            function getSelectedDocumentType() {
                const code = normalizeCode(getDocFieldValue('document_type_code'));
                if (!code) return null;
                for (let i = 0; i < factorDocumentTypes.length; i += 1) {
                    if (factorDocumentTypes[i].document_type_code === code) return factorDocumentTypes[i];
                }
                const fallback = fallbackSchema(code);
                return {
                    document_type_code: code,
                    document_type_name: code.replace(/_/g, ' '),
                    document_category: 'custom',
                    fields: fallback.fields,
                    files: fallback.files
                };
            }

            function renderDynamicField(field) {
                if (!field || !field.key) return '';
                const key = escapeHtml(field.key);
                const label = escapeHtml(field.label || field.key.replace(/_/g, ' '));
                const required = field.required ? ' <b>*</b>' : '';
                const placeholder = escapeHtml(field.placeholder || '');
                const pattern = field.pattern ? ' pattern="' + escapeHtml(field.pattern) + '"' : '';
                const requiredAttr = field.required ? ' required' : '';
                const cls = field.className === 'full' ? ' full' : (field.className === 'double' ? ' double' : '');
                const help = field.help ? '<span class="emp-doc-field-help">' + escapeHtml(field.help) + '</span>' : '';
                const type = String(field.type || 'text').toLowerCase();
                let input = '';

                if (type === 'textarea') {
                    input = '<textarea class="emp-textarea" data-emp-doc-dynamic-field="' + key + '" placeholder="' + placeholder + '"' + requiredAttr + '></textarea>';
                } else if (type === 'select') {
                    const options = Array.isArray(field.options) ? field.options : [];
                    input = '<select class="emp-select" data-emp-doc-dynamic-field="' + key + '"' + requiredAttr + '><option value="">Select</option>' +
                        options.map(function(option) {
                            const value = typeof option === 'object' ? (option.value || option.label || '') : option;
                            const text = typeof option === 'object' ? (option.label || option.value || '') : option;
                            return '<option value="' + escapeHtml(value) + '">' + escapeHtml(text) + '</option>';
                        }).join('') +
                        '</select>';
                } else {
                    const inputType = ['date', 'number', 'email', 'tel'].indexOf(type) >= 0 ? type : 'text';
                    input = '<input type="' + inputType + '" class="emp-input" data-emp-doc-dynamic-field="' + key + '" placeholder="' + placeholder + '"' + pattern + requiredAttr + '>';
                }

                return '<div class="emp-field' + cls + '"><label>' + label + required + '</label>' + input + help + '</div>';
            }

            function renderFileSlot(file) {
                if (!file || !file.key) return '';
                const key = escapeHtml(file.key);
                const label = escapeHtml(file.label || file.key.replace(/_/g, ' '));
                const accept = escapeHtml(file.accept || '.pdf,.jpg,.jpeg,.png,.webp');
                const required = file.required ? 'Required' : 'Optional';
                const help = file.help ? escapeHtml(file.help) : 'Attach PDF, JPG, PNG, or WEBP. Files are stored under the verified eFactor user folder.';
                const requiredAttr = file.required ? ' data-required="1"' : '';
                const cls = file.className === 'full' ? ' full' : (file.className === 'double' ? ' double' : '');
                return '<div class="emp-doc-file-slot' + cls + '">' +
                    '<strong>' + label + ' · ' + required + '</strong>' +
                    '<input type="file" class="emp-input" name="document_files[' + key + ']" data-emp-doc-file-slot="' + key + '" accept="' + accept + '"' + requiredAttr + '>' +
                    '<span>' + help + '</span>' +
                '</div>';
            }

            function renderDocumentSchema() {
                const type = getSelectedDocumentType();
                if (!docDynamicFields || !docFileFields) return;
                if (!type) {
                    docDynamicFields.innerHTML = '';
                    docFileFields.innerHTML = '';
                    if (docSchemaSummary) docSchemaSummary.textContent = 'Select a document type to preview its required text fields and softcopy slots.';
                    return;
                }

                const fields = Array.isArray(type.fields) ? type.fields : fallbackSchema(type.document_type_code).fields;
                const files = Array.isArray(type.files) ? type.files : fallbackSchema(type.document_type_code).files;
                docDynamicFields.innerHTML = fields.length ? fields.map(renderDynamicField).join('') : '<div class="emp-assets-empty">No text fields configured for this document type.</div>';
                docFileFields.innerHTML = files.length ? files.map(renderFileSlot).join('') : '<div class="emp-assets-empty">No softcopy slots configured for this document type.</div>';
                if (docSchemaSummary) {
                    docSchemaSummary.innerHTML = '<strong>' + escapeHtml(type.document_type_name || 'Document') + '</strong> · ' +
                        escapeHtml(type.document_category || 'custom') + ' · ' +
                        fields.length + ' text field' + (fields.length === 1 ? '' : 's') + ' · ' +
                        files.length + ' file slot' + (files.length === 1 ? '' : 's') + '. Fill required details and save after eFactor verification.';
                }
            }

            function setDynamicDocumentValues(values) {
                if (!values || typeof values !== 'object') return;
                Object.keys(values).forEach(function(key) {
                    const field = root.querySelector('[data-emp-doc-dynamic-field="' + key.replace(/"/g, '') + '"]');
                    if (field) field.value = values[key] == null ? '' : String(values[key]);
                });
            }

            function resetFactorDocumentForm() {
                setDocField('document_id', '');
                setDocField('document_type_code', '');
                renderDocumentSchema();
            }

            function setAssetsState(factorUserId, message) {
                currentFactorUserId = parseInt(factorUserId || 0, 10) || 0;
                const ready = currentFactorUserId > 0;
                if (docEditor) docEditor.setAttribute('aria-disabled', ready ? 'false' : 'true');
                if (assetsPanel) assetsPanel.classList.toggle('is-locked', !ready);
                if (assetsTab) {
                    assetsTab.classList.toggle('is-locked', !ready);
                    assetsTab.title = ready ? 'Personal documents are unlocked for verified eFactor user #' + currentFactorUserId : 'Verify eFactor user to unlock personal documents';
                    const icon = assetsTab.querySelector('[data-emp-assets-tab-icon]');
                    if (icon) icon.setAttribute('data-lucide', ready ? 'folder-check' : 'lock');
                }
                if (assetsGate) assetsGate.classList.toggle('is-ready', ready);
                if (assetsGateText) {
                    assetsGateText.textContent = ready
                        ? 'Unlocked for eFactor user #' + currentFactorUserId + '. Documents save to factor_db2 and files/users/' + currentFactorUserId + '/hrms/personal_docs/.'
                        : 'Verify an existing eFactor user first. Documents are stored in factor_db2 and files save under files/users/{eFactor User ID}/hrms/personal_docs/.';
                }
                if (assetsGateChip) {
                    assetsGateChip.className = 'emp-status-chip ' + (ready ? 'is-verified' : 'is-pending');
                    assetsGateChip.textContent = ready ? 'Unlocked' : 'Locked';
                }
                if (docHelperNote) {
                    docHelperNote.classList.toggle('is-ready', ready);
                    docHelperNote.innerHTML = ready
                        ? '<strong>Ready:</strong> enter document text details, attach softcopies, and click Save Document.'
                        : '<strong>Locked:</strong> verify an eFactor user first. After verification, enter document details and save them to factor_db2.';
                }
                if (docSaveBtn) {
                    docSaveBtn.disabled = !ready;
                    docSaveBtn.setAttribute('aria-disabled', ready ? 'false' : 'true');
                    docSaveBtn.title = ready ? 'Save personal document to factor_db2' : 'Verify eFactor user to enable document save';
                }
                if (docSaveText) docSaveText.textContent = ready ? 'Save Document' : 'Locked Until Verified';
                if (docSaveIcon) docSaveIcon.setAttribute('data-lucide', ready ? 'save' : 'lock');
                if (bankEditor) bankEditor.setAttribute('aria-disabled', ready ? 'false' : 'true');
                if (bankHelperNote) {
                    bankHelperNote.classList.toggle('is-ready', ready);
                    bankHelperNote.innerHTML = ready
                        ? '<strong>Ready:</strong> enter bank details and save the payroll account.'
                        : '<strong>Locked:</strong> verify an eFactor user first. Account number is stored as encrypted/hash + masked display.';
                }
                if (bankSaveBtn) {
                    bankSaveBtn.disabled = !ready;
                    bankSaveBtn.setAttribute('aria-disabled', ready ? 'false' : 'true');
                    bankSaveBtn.title = ready ? 'Save bank account to factor_db2' : 'Verify eFactor user to enable bank save';
                }
                if (bankSaveText) bankSaveText.textContent = ready ? 'Save Bank Account' : 'Locked Until Verified';
                if (bankSaveIcon) bankSaveIcon.setAttribute('data-lucide', ready ? 'save' : 'lock');
                if (!ready && bankList) {
                    bankList.innerHTML = '<div class="emp-assets-empty">Verify eFactor user to view saved bank accounts.</div>';
                }
                if (!ready && docList) {
                    docList.innerHTML = '<div class="emp-assets-empty">Verify eFactor user to view saved documents.</div>';
                }
                if (window.lucide) lucide.createIcons({ attrs: { 'stroke-width': 2 } });
                if (message && ready) showToast(message, false);
            }

            async function loadFactorDocumentTypes(forceReload) {
                const select = getDocField('document_type_code');
                if (!select || (!forceReload && factorDocumentTypesLoaded) || !urls.factorDocumentTypes) return;
                const selected = getDocFieldValue('document_type_code');
                try {
                    const payload = await getJson(urls.factorDocumentTypes);
                    const items = (payload && payload.data && payload.data.document_types) || payload.document_types || [];
                    factorDocumentTypes = (items.length ? items : Object.keys(fallbackDocumentSchemas).map(function(code) {
                        const schema = fallbackDocumentSchemas[code];
                        return {
                            document_type_code: code,
                            document_type_name: code.replace(/_/g, ' '),
                            document_category: code === 'custom' ? 'custom' : 'identity',
                            fields: schema.fields,
                            files: schema.files
                        };
                    })).map(normalizeDocumentType);
                    select.innerHTML = '<option value="">Select Document Type</option>';
                    factorDocumentTypes.forEach(function(item) {
                        const option = document.createElement('option');
                        option.value = item.document_type_code || '';
                        option.textContent = item.document_type_name || option.value;
                        option.dataset.category = item.document_category || '';
                        select.appendChild(option);
                    });
                    if (selected) select.value = selected;
                    factorDocumentTypesLoaded = true;
                    renderDocumentSchema();
                } catch (error) {
                    factorDocumentTypes = [normalizeDocumentType({ document_type_code: 'custom', document_type_name: 'Custom Document', document_category: 'custom' })];
                    select.innerHTML = '<option value="">Select Document Type</option><option value="custom">Custom Document</option>';
                    renderDocumentSchema();
                    showToast(error.message || 'Unable to load document types.', true);
                }
            }

            function statusChip(status) {
                const raw = String(status || 'not_submitted').toLowerCase().replace(/[^a-z0-9_\-]/g, '-').replace(/_/g, '-');
                const label = String(status || 'not_submitted').replace(/_/g, ' ');
                return '<span class="emp-status-chip is-' + raw + '">' + label + '</span>';
            }

            function escapeHtml(value) {
                return String(value == null ? '' : value)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function publicFileUrl(path) {
                path = String(path || '').trim();
                if (!path) return '';
                if (/^(https?:)?\/\//i.test(path)) return path;
                return '/' + path.replace(/^\/+/, '');
            }

            function prettifyDocKey(key) {
                return String(key || '').replace(/_/g, ' ').replace(/\w/g, function(ch) { return ch.toUpperCase(); });
            }

            function safeDocValue(key, value) {
                value = String(value == null ? '' : value).trim();
                if (!value) return '';
                const sensitive = /aadhaar|pan|passport|voter|license|account|number/i.test(String(key || ''));
                if (sensitive && value.length > 4) {
                    return '•••• ' + value.slice(-4);
                }
                return value;
            }

            function renderDocTextDetails(details) {
                if (!details || typeof details !== 'object') return '';
                const skip = { captured_from_module: true, captured_at: true };
                const keys = Object.keys(details).filter(function(key) {
                    return !skip[key] && details[key] != null && String(details[key]).trim() !== '';
                }).slice(0, 6);
                if (!keys.length) return '';
                return '<div class="emp-doc-detail-list">' + keys.map(function(key) {
                    return '<div class="emp-doc-detail-item"><span>' + escapeHtml(prettifyDocKey(key)) + '</span><strong>' + escapeHtml(safeDocValue(key, details[key])) + '</strong></div>';
                }).join('') + '</div>';
            }

            function renderFactorDocuments(items) {
                if (!docList) return;
                if (!items || !items.length) {
                    docList.innerHTML = '<div class="emp-assets-empty">No personal documents saved yet for this eFactor user.</div>';
                    return;
                }
                docList.innerHTML = '';
                items.forEach(function(item) {
                    const card = document.createElement('div');
                    card.className = 'emp-doc-card';
                    const files = Array.isArray(item.files) ? item.files : [];
                    const fileHtml = files.length ? files.map(function(file) {
                        const label = escapeHtml(file.file_label || 'file');
                        const name = escapeHtml(file.original_name || file.stored_name || 'Document file');
                        const path = publicFileUrl(file.file_url || file.file_path || '');
                        const link = path ? '<a class="emp-doc-file" href="' + escapeHtml(path) + '" target="_blank" rel="noopener"><i data-lucide="paperclip"></i>' + label + ' · ' + name + '</a>' : '<span class="emp-doc-file"><i data-lucide="paperclip"></i>' + label + ' · ' + name + '</span>';
                        return link;
                    }).join('') : '<span class="emp-doc-file"><i data-lucide="file-x"></i>No file uploaded</span>';
                    const detailsHtml = renderDocTextDetails(item.text_details || item.document_data || {});
                    const titleText = (item.text_details && item.text_details.custom_document_name) ? item.text_details.custom_document_name : (item.document_type_name || item.document_type_code || 'Document');
                    card.innerHTML =
                        '<div class="emp-doc-card-head">' +
                            '<div><strong>' + escapeHtml(titleText) + '</strong><br>' +
                            '<small>' + escapeHtml(item.document_type_name || item.document_type_code || 'Document') + ' · ' + escapeHtml(item.document_category || 'custom') + (item.document_number_last4 ? ' · last 4: ' + escapeHtml(item.document_number_last4) : '') + '</small></div>' +
                            statusChip(item.verification_status || 'not_submitted') +
                        '</div>' +
                        detailsHtml +
                        '<div class="emp-doc-file-list">' + fileHtml + '</div>' +
                        '<div class="emp-doc-actions"><button type="button" class="emp-btn" data-emp-action="edit-factor-document" data-doc-id="' + escapeHtml(item.id || '') + '">Add file / edit</button></div>';
                    card.dataset.docPayload = JSON.stringify(item || {});
                    docList.appendChild(card);
                });
                if (window.lucide) lucide.createIcons({ attrs: { 'stroke-width': 2 } });
            }

            async function loadFactorDocuments(factorUserId) {
                factorUserId = parseInt(factorUserId || currentFactorUserId || 0, 10) || 0;
                if (!factorUserId || !urls.factorDocuments) return;
                if (docList) docList.innerHTML = '<div class="emp-assets-empty">Loading documents...</div>';
                try {
                    const payload = await getJson(buildFactorUrl(urls.factorDocuments, factorUserId));
                    const items = (payload && payload.data && payload.data.documents) || payload.documents || [];
                    renderFactorDocuments(items);
                } catch (error) {
                    if (docList) docList.innerHTML = '<div class="emp-assets-empty">Unable to load documents. ' + escapeHtml(error.message || '') + '</div>';
                }
            }

            function collectDocumentFields() {
                const values = {};
                root.querySelectorAll('[data-emp-doc-dynamic-field]').forEach(function(field) {
                    const key = field.getAttribute('data-emp-doc-dynamic-field') || '';
                    if (!key) return;
                    values[key] = String(field.value || '').trim();
                });
                return values;
            }

            function getDocumentNumberValue(values) {
                const priority = [
                    'aadhaar_number', 'pan_number', 'passport_number', 'voter_id_number', 'license_number',
                    'account_number', 'certificate_number', 'document_number', 'reference_number', 'employee_id_number'
                ];
                for (let i = 0; i < priority.length; i += 1) {
                    const key = priority[i];
                    if (values[key]) return values[key];
                }
                return '';
            }

            function validateDocumentForm(type) {
                if (!currentFactorUserId) {
                    switchTab('access');
                    throw new Error('Verify an existing eFactor user before adding personal documents.');
                }
                if (!type || !getDocFieldValue('document_type_code')) {
                    throw new Error('Select document type.');
                }
                const missing = [];
                root.querySelectorAll('[data-emp-doc-dynamic-field]').forEach(function(field) {
                    if (field.required && !String(field.value || '').trim()) {
                        const label = field.closest('.emp-field') ? field.closest('.emp-field').querySelector('label') : null;
                        missing.push(label ? label.textContent.replace('*', '').trim() : 'Required field');
                    }
                    if (field.pattern && field.value) {
                        try {
                            const regex = new RegExp(field.pattern);
                            if (!regex.test(String(field.value || '').trim())) {
                                const label = field.closest('.emp-field') ? field.closest('.emp-field').querySelector('label') : null;
                                missing.push((label ? label.textContent.replace('*', '').trim() : 'Field') + ' format');
                            }
                        } catch (error) {}
                    }
                });
                root.querySelectorAll('[data-emp-doc-file-slot][data-required="1"]').forEach(function(field) {
                    if (!field.files || !field.files.length) {
                        const slot = field.closest('.emp-doc-file-slot');
                        const title = slot ? slot.querySelector('strong') : null;
                        missing.push(title ? title.textContent.replace('· Required', '').trim() : 'Required file');
                    }
                });
                if (missing.length) {
                    throw new Error('Complete required document inputs: ' + missing.slice(0, 4).join(', ') + (missing.length > 4 ? '...' : ''));
                }
            }

            async function saveFactorDocument() {
                const type = getSelectedDocumentType();
                try {
                    validateDocumentForm(type);
                } catch (error) {
                    showToast(error.message || 'Document form is incomplete.', true);
                    return;
                }

                const values = collectDocumentFields();
                const formData = new FormData();
                formData.append('factor_user_id', String(currentFactorUserId));
                formData.append('document_id', getDocFieldValue('document_id'));
                formData.append('document_type_code', getDocFieldValue('document_type_code'));
                formData.append('document_type_name', type && type.document_type_name ? type.document_type_name : '');
                formData.append('document_category', type && type.document_category ? type.document_category : 'custom');
                formData.append('document_fields_json', JSON.stringify(values));
                formData.append('document_number', getDocumentNumberValue(values));
                formData.append('name_on_document', values.name_on_aadhaar || values.name_on_pan || values.name_on_passport || values.name_on_voter_id || values.name_on_license || values.account_holder_name || values.candidate_name || values.nominee_name || values.custom_document_name || '');
                formData.append('issue_date', values.issue_date || '');
                formData.append('expiry_date', values.expiry_date || '');
                formData.append('issue_country', values.issue_country || values.country || 'IN');
                formData.append('issue_state', values.issue_state || values.state || '');

                root.querySelectorAll('[data-emp-doc-file-slot]').forEach(function(input) {
                    const label = input.getAttribute('data-emp-doc-file-slot') || 'single';
                    if (input.files && input.files.length) {
                        formData.append('document_files[' + label + ']', input.files[0]);
                    }
                });

                const url = buildFactorUrl(urls.factorDocumentSave, currentFactorUserId);
                const originalText = docSaveText ? docSaveText.textContent : '';
                if (docSaveBtn) docSaveBtn.disabled = true;
                if (docSaveText) docSaveText.textContent = 'Saving...';
                if (docSaveIcon) docSaveIcon.setAttribute('data-lucide', 'loader-2');
                if (window.lucide) lucide.createIcons({ attrs: { 'stroke-width': 2 } });

                try {
                    const payload = await postForm(url, formData);
                    showToast((payload && payload.message) || 'Personal document saved.', false);
                    await loadFactorDocuments(currentFactorUserId);
                    resetFactorDocumentForm();
                } catch (error) {
                    showToast(error.message || 'Unable to save personal document.', true);
                } finally {
                    if (docSaveBtn) docSaveBtn.disabled = false;
                    if (docSaveText) docSaveText.textContent = originalText || 'Save Document';
                    if (docSaveIcon) docSaveIcon.setAttribute('data-lucide', 'save');
                    if (window.lucide) lucide.createIcons({ attrs: { 'stroke-width': 2 } });
                }
            }

            function editFactorDocument(button) {
                const card = button ? button.closest('.emp-doc-card') : null;
                if (!card || !card.dataset.docPayload) return;
                try {
                    const item = JSON.parse(card.dataset.docPayload || '{}');
                    setDocField('document_id', item.id || '');
                    setDocField('document_type_code', item.document_type_code || '');
                    renderDocumentSchema();
                    setDynamicDocumentValues(item.text_details || item.document_data || {});
                    showToast('Document loaded. You can update details or add a new file version.', false);
                } catch (error) {}
            }

            async function submitEmployeeForm(event) {
                event.preventDefault();
                if (!form) return;

                const factorUser = form.querySelector('[data-emp-field="factor_user_id"]');
                const factorEmail = form.querySelector('[data-emp-field="efactor_email"]');
                const factorMobile = form.querySelector('[data-emp-field="efactor_mobile"]');
                if ((factorUser && !factorUser.value.trim()) || (factorEmail && !factorEmail.value.trim()) || (factorMobile && !factorMobile.value.trim())) {
                    switchTab('access');
                    if (factorUser && !factorUser.value.trim()) factorUser.focus();
                    else if (factorEmail && !factorEmail.value.trim()) factorEmail.focus();
                    else if (factorMobile && !factorMobile.value.trim()) factorMobile.focus();
                    showToast('Verify eFactor using User ID, email, and mobile number before saving employee.', true);
                    return;
                }

                const firstName = form.querySelector('[data-emp-field="first_name"]');
                if (firstName && !firstName.value.trim()) {
                    switchTab('personal');
                    firstName.focus();
                    showToast('First name is required. Verify eFactor to auto-fill it.', true);
                    return;
                }

                const branch = form.querySelector('[data-emp-field="branch_id"]');
                if (branch && !branch.disabled && !branch.value) {
                    switchTab('work');
                    branch.focus();
                    showToast('Branch is required.', true);
                    return;
                }
                const department = form.querySelector('[data-emp-field="department_id"]');
                if (department && !department.disabled && !department.value) {
                    switchTab('work');
                    department.focus();
                    showToast('Department is required.', true);
                    return;
                }
                const designation = form.querySelector('[data-emp-field="designation_id"]');
                if (designation && !designation.disabled && !designation.value) {
                    switchTab('work');
                    designation.focus();
                    showToast('Designation is required.', true);
                    return;
                }
                const joiningDate = form.querySelector('[data-emp-field="joining_date"]');
                if (joiningDate && !joiningDate.value) {
                    switchTab('work');
                    joiningDate.focus();
                    showToast('Joining date is required.', true);
                    return;
                }

                const loginAccess = form.querySelector('[data-emp-field="can_login"]');
                if (loginAccess) loginAccess.checked = true;
                copyWorkIdentityToEfactor();
                const originalText = submitBtn ? submitBtn.textContent : '';
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Saving...';
                }

                try {
                    const payload = await postForm(form.action, new FormData(form));
                    showToast((payload && payload.message) || 'Employee saved successfully.', false);
                    closeModal();
                    window.setTimeout(refreshPage, 650);
                } catch (error) {
                    showToast(error.message || 'Unable to save employee.', true);
                } finally {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = originalText;
                    }
                }
            }

            async function submitEmployeeAction(kind, key) {
                const record = employeeRecords[key];
                const id = record ? record.employee_id : parseInt(key, 10);

                if (!id || Number.isNaN(id)) {
                    showToast('This row has no database employee ID. Refresh and try again.', true);
                    return;
                }

                const isDelete = kind === 'delete';
                const message = isDelete ?
                    'This permanently deletes the employee if no protected attendance/payroll records block it. Continue?' :
                    'Deactivate this employee and disable login access?';

                if (!window.confirm(message)) return;

                const formData = new FormData();
                formData.append('id', id);
                formData.append('employee_id', id);

                try {
                    const payload = await postForm(buildUrl(isDelete ? urls.delete : urls.deactivate, id), formData);
                    showToast((payload && payload.message) || (isDelete ? 'Employee deleted.' : 'Employee deactivated.'), false);
                    window.setTimeout(refreshPage, 650);
                } catch (error) {
                    showToast(error.message || 'Action failed.', true);
                }
            }

            function exportCsv() {
                if (!exportForm) return;
                const scopeField = exportForm.querySelector('input[name="export_scope"]:checked');
                const exportScope = scopeField ? scopeField.value : 'filtered';
                const selectedColumns = Array.from(exportForm.querySelectorAll('input[name="export_column"]:checked')).map(function(field) {
                    return field.value;
                });

                if (!selectedColumns.length) {
                    showToast('Select at least one export column.', true);
                    return;
                }

                let exportRows = filteredRows.slice();
                if (exportScope === 'selected') {
                    exportRows = exportRows.filter(function(row) {
                        const field = row.querySelector('[data-emp-select]');
                        return field && field.checked;
                    });
                }

                if (!exportRows.length) {
                    showToast(exportScope === 'selected' ? 'Select at least one employee to export.' : 'No employees match the current filters.', true);
                    return;
                }

                const definitions = {
                    employee_code: { label: 'Employee Code', value: function(record) { return record.employee_code || ''; } },
                    display_name: { label: 'Employee Name', value: function(record, row) { return record.display_name || row.dataset.name || ''; } },
                    organization_unit_name: { label: 'Organization Unit', value: function(record, row) { return record.organization_unit_name || row.dataset.organization || ''; } },
                    position_name: { label: 'Position', value: function(record, row) { return record.position_name || row.dataset.position || ''; } },
                    seat_code: { label: 'Seat Code', value: function(record, row) { return record.seat_code || row.dataset.seat || ''; } },
                    status: { label: 'Lifecycle Status', value: function(record, row) { return record.status || row.dataset.status || ''; } },
                    quality_state: { label: 'Data Quality', value: function(record, row) { return record.quality_state || row.dataset.quality || ''; } },
                    joining_date: { label: 'Joining Date', value: function(record, row) { return record.joining_date || row.dataset.joining || ''; } },
                    work_email: { label: 'Work Email', value: function(record) { return record.work_email || ''; } },
                    mobile: { label: 'Mobile Number', value: function(record) { return record.mobile || ''; } },
                    identity_status: { label: 'Identity Status', value: function(record) { return record.identity_status || ''; } }
                };
                const columns = selectedColumns.filter(function(key) { return !!definitions[key]; });
                const escapeCsv = function(value) {
                    return '"' + String(value == null ? '' : value).replace(/"/g, '""') + '"';
                };
                const lines = [
                    columns.map(function(key) { return escapeCsv(definitions[key].label); }).join(',')
                ];

                exportRows.forEach(function(row) {
                    const key = row.dataset.empKey;
                    const record = employeeRecords[key] || employeeRecords[String(key)] || {};
                    lines.push(columns.map(function(column) {
                        return escapeCsv(definitions[column].value(record, row));
                    }).join(','));
                });

                const blob = new Blob(['\ufeff' + lines.join('\r\n')], {
                    type: 'text/csv;charset=utf-8;'
                });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'employee-directory-' + new Date().toISOString().slice(0, 10) + '.csv';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(url);
                closeExportModal();
                showToast(exportRows.length + ' employee' + (exportRows.length === 1 ? '' : 's') + ' exported.', false);
            }

            [searchFilter, scopeFilter, branchFilter, departmentFilter, designationFilter, statusFilter].forEach(function(field) {
                if (!field) return;
                field.addEventListener(field.tagName === 'INPUT' ? 'input' : 'change', applyFilters);
            });

            if (exportForm) {
                exportForm.addEventListener('submit', function(event) {
                    event.preventDefault();
                    exportCsv();
                });
            }

            if (intakeForm) {
                intakeForm.addEventListener('submit', submitIntakeForm);
            }

            if (form) {
                form.addEventListener('input', function(event) {
                    if (event.target && ['work_email', 'mobile', 'factor_user_id', 'efactor_email', 'efactor_mobile'].indexOf(event.target.getAttribute('data-emp-field')) !== -1) {
                        setEfactorStatus('Not verified. Required before ERP/login access.', '');
                        setAssetsState(0);
                    }
                });
            }

            root.addEventListener('click', function(event) {
                const exportClose = event.target.closest('[data-emp-export-close]');
                if (exportClose && root.contains(exportClose)) {
                    closeExportModal();
                    return;
                }

                const closeButton = event.target.closest('[data-emp-modal-close]');
                if (closeButton && root.contains(closeButton)) {
                    closeModal();
                    return;
                }

                const intakeClose = event.target.closest('[data-emp-intake-close]');
                if (intakeClose && root.contains(intakeClose)) {
                    closeIntakeModal();
                    return;
                }

                const tabButton = event.target.closest('[data-emp-tab]');
                if (tabButton && root.contains(tabButton)) {
                    const targetTab = tabButton.dataset.empTab || 'personal';
                    if (targetTab === 'assets' && !currentFactorUserId) {
                        switchTab('access');
                        showToast('Verify an existing eFactor user to unlock Bank & Documents.', true);
                        return;
                    }
                    switchTab(targetTab);
                    return;
                }

                const pageButton = event.target.closest('[data-emp-page]');
                if (pageButton && root.contains(pageButton)) {
                    const target = pageButton.dataset.empPage;
                    const totalPages = Math.max(1, Math.ceil(filteredRows.length / pageSize));
                    if (target === 'prev') page = Math.max(1, page - 1);
                    else if (target === 'next') page = Math.min(totalPages, page + 1);
                    else page = parseInt(target, 10) || 1;
                    renderRows();
                    saveDirectoryState();
                    return;
                }

                const actionButton = event.target.closest('[data-emp-action]');
                if (!actionButton || !root.contains(actionButton)) return;

                const action = actionButton.dataset.empAction;
                const key = actionButton.dataset.empId;

                if (action === 'add') {
                    openModal('add', null, actionButton);
                    return;
                }

                if (action === 'view') {
                    openEmployeeDetails(key);
                    return;
                }

                if (action === 'movement') {
                    const record = employeeRecords[key] || employeeRecords[String(key)] || {};
                    const employeeId = Number(record.employee_id || key || 0);
                    if (!employeeId) {
                        showToast('Employee movement is unavailable for this record.', true);
                        return;
                    }
                    saveDirectoryState();
                    navigateDirectoryRoute('employee-movements', { employee_id: employeeId });
                    return;
                }

                if (action === 'reload') {
                    if (window.HRMS && typeof window.HRMS.loadPage === 'function') {
                        window.HRMS.loadPage('employee-list');
                    } else if (typeof window.loadHrmsPage === 'function') {
                        window.loadHrmsPage('employee-list');
                    } else {
                        window.location.reload();
                    }
                    return;
                }

                if (action === 'intake-link') {
                    openIntakeModal();
                    return;
                }

                if (action === 'verify-efactor') {
                    verifyEfactorUser();
                    return;
                }

                if (action === 'save-factor-bank') {
                    saveFactorBankAccount();
                    return;
                }

                if (action === 'refresh-factor-banks') {
                    loadFactorBankAccounts(currentFactorUserId);
                    return;
                }

                if (action === 'reset-factor-bank') {
                    resetFactorBankForm();
                    return;
                }

                if (action === 'edit-factor-bank') {
                    editFactorBankAccount(actionButton);
                    return;
                }

                if (action === 'delete-factor-bank') {
                    deleteFactorBankAccount(actionButton);
                    return;
                }

                if (action === 'save-factor-document') {
                    saveFactorDocument();
                    return;
                }

                if (action === 'refresh-factor-documents') {
                    factorDocumentTypesLoaded = false;
                    loadFactorDocumentTypes(true);
                    loadFactorDocuments(currentFactorUserId);
                    return;
                }

                if (action === 'reset-factor-document') {
                    resetFactorDocumentForm();
                    return;
                }

                if (action === 'edit-factor-document') {
                    editFactorDocument(actionButton);
                    return;
                }

                if (action === 'edit') {
                    openModal('edit', key, actionButton);
                    return;
                }

                if (action === 'reset') {
                    if (searchFilter) searchFilter.value = '';
                    if (scopeFilter) scopeFilter.value = 'workforce';
                    if (branchFilter) branchFilter.value = '';
                    if (departmentFilter) departmentFilter.value = '';
                    if (designationFilter) designationFilter.value = '';
                    if (statusFilter) statusFilter.value = '';
                    applyFilters();
                    return;
                }

                if (action === 'export') {
                    openExportModal();
                    return;
                }

                if (action === 'deactivate' || action === 'delete') {
                    submitEmployeeAction(action, key);
                    return;
                }

                root.dispatchEvent(new CustomEvent('ems:employee-action', {
                    bubbles: true,
                    detail: {
                        action: action,
                        employeeId: key || null
                    }
                }));
            });

            document.addEventListener('click', function(event) {
                if (!root.contains(event.target)) closeMenus();
            });

            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    closeMenus();
                    closeExportModal();
                    closeModal();
                    closeIntakeModal();
                }
            });

            function activateSort(head) {
                if (!head) return;
                    const key = head.dataset.sort;
                    if (sortKey === key) sortDir *= -1;
                    else {
                        sortKey = key;
                        sortDir = 1;
                    }
                    filteredRows.sort(function(a, b) {
                        return compareRows(a, b, key);
                    });
                    root.querySelectorAll('[data-sort]').forEach(function(item) {
                        item.setAttribute('aria-sort', item === head ? (sortDir === 1 ? 'ascending' : 'descending') : 'none');
                    });
                    renderRows();
                    saveDirectoryState();
            }

            root.querySelectorAll('[data-sort]').forEach(function(head) {
                head.addEventListener('click', function() {
                    activateSort(head);
                });
                head.addEventListener('keydown', function(event) {
                    if (event.key !== 'Enter' && event.key !== ' ') return;
                    event.preventDefault();
                    activateSort(head);
                });
            });

            if (pageSizeSelect) {
                pageSizeSelect.addEventListener('change', function() {
                    pageSize = parseInt(pageSizeSelect.value, 10) || 10;
                    page = 1;
                    renderRows();
                    saveDirectoryState();
                });
            }

            if (selectAll) {
                selectAll.addEventListener('change', function() {
                    filteredRows.forEach(function(row) {
                        if (row.style.display === 'none') return;
                        const checkbox = row.querySelector('[data-emp-select]');
                        if (checkbox) checkbox.checked = selectAll.checked;
                    });
                    updateSelectedCount();
                    saveDirectoryState();
                });
            }

            root.querySelectorAll('[data-emp-select]').forEach(function(checkbox) {
                checkbox.addEventListener('change', function() {
                    updateSelectedCount();
                    saveDirectoryState();
                });
            });

            if (form) {
                form.addEventListener('submit', submitEmployeeForm);
                form.addEventListener('change', function(event) {
                    if (event.target && event.target.matches('[data-emp-doc-field="document_type_code"]')) {
                        renderDocumentSchema();
                    }
                    if (event.target && event.target.matches('[data-emp-bank-field="ifsc_code"]')) {
                        event.target.value = String(event.target.value || '').toUpperCase();
                    }
                });
            }

            const restoredScrollY = restoreDirectoryState();
            applyFilters(false);
            if (restoredScrollY > 0) {
                window.requestAnimationFrame(function() {
                    window.scrollTo({ top: restoredScrollY, behavior: 'auto' });
                });
            }

            try {
                const currentUrl = new URL(window.location.href);
                const editEmployeeId = currentUrl.searchParams.get('edit_employee_id');
                if (editEmployeeId && employeeRecords[editEmployeeId]) {
                    openModal('edit', editEmployeeId);
                    currentUrl.searchParams.delete('edit_employee_id');
                    window.history.replaceState(window.history.state || {}, '', currentUrl.toString());
                }
            } catch (error) {
                // Direct edit handoff is optional when URL APIs are unavailable.
            }

            if (window.lucide) {
                lucide.createIcons({
                    attrs: {
                        'stroke-width': 2
                    }
                });
            }
        })();
    </script>
</section>
