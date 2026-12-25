<?php

/**
 * Employee Master V1 — Simple Employee Record
 *
 * Tabs:
 * - Overview
 * - Employment
 * - Identity & Access
 * - Documents
 * - Activity
 *
 * PHP target: 7.4.33
 * CodeIgniter target: 4.1.1
 */

if (!function_exists('er1_esc')) {
    function er1_esc($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('er1_label')) {
    function er1_label($value, $fallback = 'Not set')
    {
        $value = trim((string) $value);
        if ($value === '') {
            return $fallback;
        }
        return ucwords(str_replace(array('_', '-'), ' ', $value));
    }
}

if (!function_exists('er1_date')) {
    function er1_date($value, $fallback = 'Not set')
    {
        $value = trim((string) $value);
        if ($value === '' || strpos($value, '0000-00-00') === 0) {
            return $fallback;
        }
        $time = strtotime($value);
        return $time ? date('M d, Y', $time) : $fallback;
    }
}

if (!function_exists('er1_datetime')) {
    function er1_datetime($value, $fallback = 'Not recorded')
    {
        $value = trim((string) $value);
        if ($value === '' || strpos($value, '0000-00-00') === 0) {
            return $fallback;
        }
        $time = strtotime($value);
        return $time ? date('M d, Y · h:i A', $time) : $fallback;
    }
}

if (!function_exists('er1_initials')) {
    function er1_initials($name)
    {
        $parts = preg_split('/\s+/', trim((string) $name));
        $out = '';

        foreach ($parts as $part) {
            if ($part !== '') {
                $out .= strtoupper(substr($part, 0, 1));
            }
            if (strlen($out) >= 2) {
                break;
            }
        }

        return $out !== '' ? $out : 'EM';
    }
}

if (!function_exists('er1_value')) {
    function er1_value($value, $fallback = 'Not set')
    {
        $value = trim((string) $value);
        return $value !== '' ? $value : $fallback;
    }
}

/* Employee record V2 presentation helpers (Exit / Employee Relations V2 language). */
if (!function_exists('erx_kv')) {
    function erx_kv($label, $value, $wide = false)
    {
        return '<div class="erx-kv' . ($wide ? ' is-wide' : '') . '"><span>' . er1_esc($label) . '</span><strong>' . er1_esc($value) . '</strong></div>';
    }
}
if (!function_exists('erx_kv_html')) {
    /* $html must already be escaped by the caller. */
    function erx_kv_html($label, $html, $wide = false)
    {
        return '<div class="erx-kv' . ($wide ? ' is-wide' : '') . '"><span>' . er1_esc($label) . '</span><strong>' . $html . '</strong></div>';
    }
}
if (!function_exists('erx_flag')) {
    /* true => Yes, false => No, null => Not applicable. */
    function erx_flag($state)
    {
        if ($state === null) {
            return '<span class="erx-pill">Not applicable</span>';
        }
        return $state ? '<span class="erx-pill is-success">Yes</span>' : '<span class="erx-pill">No</span>';
    }
}
if (!function_exists('erx_person')) {
    function erx_person($label, $name)
    {
        $name = trim((string) $name);
        $has = $name !== '';
        return '<div class="erx-person' . ($has ? '' : ' is-empty') . '"><span class="erx-avatar">' . er1_esc(er1_initials($has ? $name : $label)) . '</span><div><small>' . er1_esc($label) . '</small><strong>' . er1_esc($has ? $name : 'Not assigned') . '</strong></div></div>';
    }
}
if (!function_exists('erx_kpi')) {
    /* $attrs is trusted, pre-escaped attribute markup supplied by the view. */
    function erx_kpi($attrs, $icon, $tone, $label, $value, $caption)
    {
        return '<button type="button" class="erx-kpi" ' . $attrs . '>'
            . '<span class="erx-tile ' . er1_esc($tone) . '"><i data-lucide="' . er1_esc($icon) . '"></i></span>'
            . '<span class="erx-kpi-copy"><small>' . er1_esc($label) . '</small><strong>' . er1_esc($value) . '</strong><em>' . er1_esc($caption) . '</em></span>'
            . '</button>';
    }
}

$employee = is_array($employeeDetails ?? null) ? $employeeDetails : array();
$documents = is_array($documentsSnapshot ?? null) ? $documentsSnapshot : array();
$documentTypes = is_array($documentTypesSnapshot ?? null) ? $documentTypesSnapshot : array();
$bankAccounts = is_array($bankAccountsSnapshot ?? null) ? $bankAccountsSnapshot : array();
$statutoryProfile = is_array($statutoryProfile ?? null) ? $statutoryProfile : array('status' => 'not_configured');
$salaryStructures = is_array($salaryStructures ?? null) ? $salaryStructures : array();
$salaryTemplates = is_array($salaryTemplates ?? null) ? $salaryTemplates : array();
$employeePayrollHistory = is_array($payrollHistory ?? null) ? $payrollHistory : array();
$statutorySaveUrl = trim((string) ($statutorySaveUrl ?? ''));
$salarySaveUrl = trim((string) ($salarySaveUrl ?? ''));
$activity = is_array($auditSnapshot ?? null) ? $auditSnapshot : array();
$attendance = is_array($attendanceSnapshot ?? null) ? $attendanceSnapshot : array();
$attendanceSetup = is_array($attendanceSetupSnapshot ?? null) ? $attendanceSetupSnapshot : array();
$leave = is_array($leaveSnapshot ?? null) ? $leaveSnapshot : array();
$appraisal = is_array($appraisalSnapshot ?? null) ? $appraisalSnapshot : array();
$payroll = is_array($payrollSnapshot ?? null) ? $payrollSnapshot : array();
$payslips = is_array($payslipHistory ?? null) ? $payslipHistory : array();
$requests = is_array($requestsSnapshot ?? null) ? $requestsSnapshot : array();
$employeeRelationsAccess = is_array($employeeRelationsAccess ?? null) ? $employeeRelationsAccess : array();
$employeeRelationsSummary = is_array($employeeRelationsSummary ?? null) ? $employeeRelationsSummary : array();
$employeeRelationsV2History = is_array($employeeRelationsV2History ?? null) ? $employeeRelationsV2History : array();
$employeeExitHistory = is_array($employeeExitHistory ?? null) ? $employeeExitHistory : array();
$employeeExitAccess = is_array($employeeExitAccess ?? null) ? $employeeExitAccess : array();
$canViewEmployeeExitHistory = !empty($employeeExitAccess['can_view']);
$peopleContext = is_array($employeePeopleContext ?? null) ? $employeePeopleContext : array();
$reportingManager = is_array($peopleContext['reporting_manager'] ?? null) ? $peopleContext['reporting_manager'] : array();
$departmentHead = is_array($peopleContext['department_head'] ?? null) ? $peopleContext['department_head'] : array();
$permissions = is_array($employeeProfilePermissions ?? null) ? $employeeProfilePermissions : array();
$accessDenied = !empty($accessDenied);
$accessMessage = trim((string) ($accessMessage ?? ''));
$employeeId = (int) ($employee['id'] ?? $selectedEmployeeId ?? 0);
$name = trim((string) ($employee['display_name'] ?? ''));
if ($name === '') {
    $name = trim((string) ($employee['first_name'] ?? '') . ' ' . (string) ($employee['last_name'] ?? ''));
}
$name = $name !== '' ? $name : 'Employee';
$status = strtolower(trim((string) ($employee['status'] ?? '')));
$isOwnProfile = !empty($isOwnProfile);
$canAccessDirectory = !empty($canAccessDirectory);
$canReviewFaceDuplicate = !empty($permissions['can_review_face_duplicate']);
$canViewAttendanceInsight = !empty($permissions['can_view_attendance']);
$canViewAppraisalInsight = !empty($permissions['can_view_appraisal']);
$canViewPayrollInsight = !empty($permissions['can_view_compensation']);
$canManageCompensation = !empty($permissions['can_manage_compensation']);
$canViewStatutory = !empty($permissions['can_view_statutory']);
$canManageStatutory = !empty($permissions['can_manage_statutory']);
$canViewSalary = !empty($permissions['can_view_salary']);
$canManageSalary = !empty($permissions['can_manage_salary']);
$canViewEmployeeRelationsInsight = !empty($employeeRelationsAccess['can_view']) && !$isOwnProfile;
$canViewHrInsights = $canViewAttendanceInsight || $canViewAppraisalInsight || $canViewPayrollInsight || $canViewEmployeeRelationsInsight;
$canViewIdentityStatus = !empty($permissions['can_view_identity_status']);
$canViewIdentity = !empty($permissions['can_view_identity']);
$canViewAccess = !empty($permissions['can_view_access']);
$canViewAudit = !empty($permissions['can_view_audit']);
$canViewBank = !empty($permissions['can_view_bank']);
$canChangeBank = !empty($permissions['can_change_bank']);
$canManageFactorAssets = !empty($permissions['can_manage_factor_assets']);
$canViewDocuments = !empty($permissions['can_view_documents']);
$canUploadDocuments = !empty($permissions['can_upload_documents']);
$canVerifyDocuments = !empty($permissions['can_verify_documents']);
$canLinkIdentity = !empty($permissions['can_link_identity']);
$canManageAccess = !empty($permissions['can_manage_access']);
$canAssignManagerAccess = !empty($permissions['can_assign_manager_access']);
$canEditBasic = !$isOwnProfile && !empty($permissions['can_edit_basic']);
$canStartMovement = !$isOwnProfile && !empty($permissions['can_start_movement']);
$canLifecycle = !$isOwnProfile && !empty($permissions['can_lifecycle']);
$canDeactivate = !$isOwnProfile && !empty($permissions['can_deactivate']);
$canMakeInactive = $canDeactivate && $status === 'active';
$canReactivate = $canLifecycle && in_array($status, array('inactive', 'blocked'), true);
$canChangeEmployment = $canEditBasic || $canStartMovement || $canMakeInactive || $canReactivate;
$employeeLifecycleUrl = trim((string) ($employeeLifecycleUrl ?? ''));
if ($employeeLifecycleUrl === '') {
    $employeeLifecycleUrl = function_exists('site_url')
        ? site_url('hrms/admin/employees/lifecycle')
        : '/hrms/admin/employees/lifecycle';
}
$factorUserIdForSetup = (int) ($employee['factor_user_id'] ?? 0);
$factorIdentityLinked = !empty($factorIdentityLinked) || $factorUserIdForSetup > 0;
$factorDocumentsAvailable = array_key_exists('factorDocumentsAvailable', get_defined_vars()) ? !empty($factorDocumentsAvailable) : true;
$factorBankAvailable = array_key_exists('factorBankAvailable', get_defined_vars()) ? !empty($factorBankAvailable) : true;
$factorStatutoryAvailable = array_key_exists('factorStatutoryAvailable', get_defined_vars()) ? !empty($factorStatutoryAvailable) : true;
$factorDocumentsMessage = (string) ($factorDocumentsMessage ?? '');
$factorDocumentsDenied = !empty($factorDocumentsDenied);
$factorBankDenied = !empty($factorBankDenied);
$factorStatutoryDenied = !empty($factorStatutoryDenied);
$factorBankMessage = (string) ($factorBankMessage ?? '');
$factorStatutoryMessage = (string) ($factorStatutoryMessage ?? '');
if (!function_exists('er1_factor_failure_label')) {
    function er1_factor_failure_label($message)
    {
        $message = (string) $message;
        if (stripos($message, 'branch scope') !== false) {
            return 'Branch Access Denied';
        }
        if (stripos($message, 'not a member') !== false || stripos($message, 'not in this company') !== false) {
            return 'Company Membership Mismatch';
        }
        if (stripos($message, 'not registered') !== false || stripos($message, 'not active') !== false) {
            return 'Employee Identity Not Linked';
        }
        if (stripos($message, 'storage') !== false || stripos($message, 'not writable') !== false) {
            return 'File Storage Failed';
        }
        if (stripos($message, 'invalid') !== false || stripos($message, 'required') !== false || stripos($message, 'exceeds') !== false) {
            return 'Validation Failed';
        }
        return 'Access Restricted';
    }
}
include __DIR__ . '/employee-setup-state.php';

$branchesRaw = is_array($branchesRaw ?? null) ? $branchesRaw : array();
$branchOptions = array();
foreach ($branchesRaw as $branchRow) {
    $optionId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($branchRow['id'] ?? ($branchRow['factor_branch_id'] ?? ''));
    if ($optionId === '') {
        continue;
    }
    $optionName = trim((string) ($branchRow['branch_name'] ?? ''));
    $branchOptions[$optionId] = $optionName !== '' ? $optionName : $optionId;
}
$primaryBranchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($employee['branch_id'] ?? '');
$additionalBranchIds = isset($employee['additional_branch_ids']) && is_array($employee['additional_branch_ids'])
    ? array_values(array_filter(array_map(static function ($id) {
        return \App\Services\HRMS\Authorization\FactorBranchId::normalize($id);
    }, $employee['additional_branch_ids'])))
    : array();
$additionalBranchLabels = array();
foreach ($additionalBranchIds as $additionalBranchId) {
    $additionalBranchLabels[] = isset($branchOptions[$additionalBranchId])
        ? $branchOptions[$additionalBranchId]
        : $additionalBranchId;
}
$additionalBranchesDisplay = !empty($additionalBranchLabels)
    ? implode(', ', $additionalBranchLabels)
    : 'None';

$attendanceSetupShift = is_array($attendanceSetup['shift'] ?? null) ? $attendanceSetup['shift'] : array();
$attendanceSetupPolicy = is_array($attendanceSetup['attendance_policy'] ?? null) ? $attendanceSetup['attendance_policy'] : array();
$attendanceSetupWeekly = is_array($attendanceSetup['weekly_off_policy'] ?? null) ? $attendanceSetup['weekly_off_policy'] : array();
$attendanceSetupLeave = is_array($attendanceSetup['leave_policy'] ?? null) ? $attendanceSetup['leave_policy'] : array();
$attendanceSetupOvertime = is_array($attendanceSetup['overtime_policy'] ?? null) ? $attendanceSetup['overtime_policy'] : array();
$attendanceSetupProfile = is_array($attendanceSetup['special_profile'] ?? null) ? $attendanceSetup['special_profile'] : array();
$attendanceSetupPolicyConfig = is_array($attendanceSetupPolicy['config'] ?? null) ? $attendanceSetupPolicy['config'] : array();
$attendanceWorkModeKey = 'office';
$attendanceProfileType = strtolower(trim((string) ($attendanceSetupProfile['type'] ?? '')));
if (!empty($attendanceSetupProfile['active'])) {
    if (in_array($attendanceProfileType, array('field_work', 'field', 'mobile', 'out_of_office'), true)) {
        $attendanceWorkModeKey = 'field';
    } elseif (in_array($attendanceProfileType, array('remote', 'work_from_home', 'wfh'), true)) {
        $attendanceWorkModeKey = 'wfh';
    } elseif (in_array($attendanceProfileType, array('hybrid', 'flexible'), true)) {
        $attendanceWorkModeKey = 'hybrid';
    }
}
$attendanceWorkModeLabel = $attendanceWorkModeKey === 'wfh'
    ? 'Work From Home'
    : ($attendanceWorkModeKey === 'field'
        ? 'Field'
        : ($attendanceWorkModeKey === 'hybrid' ? 'Hybrid' : 'Office / On-site'));
$attendanceRuleLabel = static function (array $rule, $fallback = 'System default') {
    if (empty($rule['configured'])) {
        return $fallback;
    }
    $name = trim((string) ($rule['name'] ?? ''));
    $scope = trim((string) ($rule['scope_name'] ?? ''));
    if ($name === '') {
        $name = 'Configured policy';
    }
    return $scope !== '' ? $name . ' · ' . $scope : $name;
};
$attendanceShiftHours = 'Not assigned';
if (!empty($attendanceSetupShift['assigned'])) {
    $startRaw = trim((string) ($attendanceSetupShift['start_time'] ?? ''));
    $endRaw = trim((string) ($attendanceSetupShift['end_time'] ?? ''));
    $startTs = $startRaw !== '' ? strtotime('1970-01-01 ' . $startRaw) : false;
    $endTs = $endRaw !== '' ? strtotime('1970-01-01 ' . $endRaw) : false;
    $attendanceShiftHours = ($startTs ? date('h:i A', $startTs) : er1_value($startRaw, '—'))
        . ' – '
        . ($endTs ? date('h:i A', $endTs) : er1_value($endRaw, '—'));
}
$attendanceProfileLabel = !empty($attendanceSetupProfile['active'])
    ? er1_label($attendanceSetupProfile['name'] ?? ($attendanceSetupProfile['type'] ?? 'Special attendance'))
    : 'Not enabled';
$selfAttendanceSurface = !empty($isOwnProfile);
$showSelfAttendanceTab = $selfAttendanceSurface;
$showEmployeeSetupTab = !empty($canViewSetup) && !$isOwnProfile;
$showIdentityAccessTab = !$isOwnProfile && ($canViewIdentityStatus || $canViewAccess);
$employeeUpdateUrl = $canEditBasic && $employeeId > 0
    ? (function_exists('site_url') ? site_url('hrms/admin/employees/update/' . $employeeId) : '/hrms/admin/employees/update/' . $employeeId)
    : '';
$employeeMovementDataUrl = $canStartMovement
    ? (function_exists('site_url') ? site_url('hrms/admin/employees/movements/data') : '/hrms/admin/employees/movements/data')
    : '';
$employeeMovementApplyUrl = $canStartMovement
    ? (function_exists('site_url') ? site_url('hrms/admin/employees/movements/apply') : '/hrms/admin/employees/movements/apply')
    : '';
$digitalStatus = is_array($employeeDigitalStatus ?? null) ? $employeeDigitalStatus : array();
$identityStatus = $canViewIdentityStatus ? (string) ($digitalStatus['identity_status'] ?? ($employee['identity_status'] ?? 'not_linked')) : '';
$accessStatus = (string) ($digitalStatus['hrms_access_status'] ?? (empty($employee['can_login']) ? 'no_access' : 'employee_self_service'));
$accessLevelChoice = (string) ($digitalStatus['access_level'] ?? 'employee');
if (!in_array($accessLevelChoice, array('employee', 'hr', 'manager'), true)) {
    $accessLevelChoice = 'employee';
}
$canAssignElevatedAccess = !empty($permissions['can_assign_elevated_access']);
$canAssignAdditionalBranches = $canEditBasic
    && !empty($permissions['can_assign_additional_branches'])
    && in_array($accessLevelChoice, array('hr', 'manager'), true);
$accessUrl = $canManageAccess ? trim((string) ($employeeAccessUrl ?? '')) : '';
$accessCheckUrl = $canManageAccess ? trim((string) ($employeeAccessCheckUrl ?? '')) : '';
$accessRepairUrl = $canManageAccess ? trim((string) ($employeeAccessRepairUrl ?? '')) : '';
$accessLegacyUrl = $canManageAccess ? trim((string) ($employeeAccessLegacyRepairUrl ?? '')) : '';
$roles = $canViewAccess && is_array($employee['role_names'] ?? null) ? $employee['role_names'] : array();
$roleLabel = !empty($roles) ? implode(', ', $roles) : 'No HRMS role';
$factorUserId = $canViewIdentity ? (int) ($employee['factor_user_id'] ?? 0) : 0;
$factorIdentityLinked = !empty($factorIdentityLinked) || $factorUserId > 0;
$canEditBank = $factorIdentityLinked && $canChangeBank;
$canEditDocuments = $factorIdentityLinked && $canUploadDocuments;

if (!$canViewBank) {
    $bankAccounts = array();
}
if (!$canViewDocuments) {
    $documents = array();
}
if (!$canViewAudit) {
    $activity = array();
}

$bankSaveUrl = $isOwnProfile && $canChangeBank
    ? trim((string) ($selfBankSaveUrl ?? ''))
    : trim((string) ($factorBankSaveUrl ?? ''));
$documentSaveUrl = $isOwnProfile && $canUploadDocuments
    ? trim((string) ($selfDocumentSaveUrl ?? ''))
    : trim((string) ($factorDocumentSaveUrl ?? ''));
$identityVerifyUrl = $canLinkIdentity ? trim((string) ($employeeIdentityVerifyUrl ?? '')) : '';
$identityLinkUrl = $canLinkIdentity ? trim((string) ($employeeIdentityLinkUrl ?? '')) : '';
$identityInviteUrl = $canLinkIdentity ? trim((string) ($employeeInviteUrl ?? '')) : '';
$canOpenIdentityLink = $canViewIdentity && $canLinkIdentity && $identityVerifyUrl !== '' && $identityLinkUrl !== '';

$verifiedBankCount = 0;
$payrollBank = array();
foreach ($bankAccounts as $bankAccount) {
    if (strtolower((string) ($bankAccount['verification_status'] ?? '')) === 'verified') {
        $verifiedBankCount++;
    }

    if (
        empty($payrollBank)
        && (
            !empty($bankAccount['is_primary_payroll'])
            || !empty($bankAccount['allow_payroll_credit'])
        )
    ) {
        $payrollBank = $bankAccount;
    }
}
if (empty($payrollBank) && !empty($bankAccounts)) {
    $payrollBank = $bankAccounts[0];
}

$verifiedDocumentCount = 0;
foreach ($documents as $document) {
    if (strtolower((string) ($document['verification_status'] ?? '')) === 'verified') {
        $verifiedDocumentCount++;
    }
}

$completionSteps = array();
if (!$isOwnProfile) {
    $completionSteps[] = array(
        'key' => 'identity',
        'label' => 'Identity verified',
        'done' => $canViewIdentityStatus && $factorIdentityLinked,
        'restricted' => !$canViewIdentityStatus,
    );
}
$completionSteps[] = array(
    'key' => 'employment',
    'label' => 'Employment assigned',
    'done' => (
        \App\Services\HRMS\FactorOrganizationKey::id($employee['branch_id'] ?? '') !== ''
        && (int) ($employee['department_id'] ?? 0) > 0
        && (int) ($employee['designation_id'] ?? 0) > 0
    ),
    'restricted' => false,
);

/* Bank/document readiness is private HR/manager information. */
if (!$isOwnProfile && $canViewBank) {
    $completionSteps[] = array(
        'key' => 'bank',
        'label' => 'Bank details submitted',
        'done' => !empty($bankAccounts),
        'restricted' => false,
    );
}
if (!$isOwnProfile && $canViewDocuments) {
    $completionSteps[] = array(
        'key' => 'documents',
        'label' => 'Documents uploaded',
        'done' => !empty($documents),
        'restricted' => false,
    );
}
if (!$isOwnProfile) {
    $completionSteps[] = array(
        'key' => 'access',
        'label' => 'HRMS login enabled',
        'done' => $canViewAccess && !empty($employee['can_login']),
        'restricted' => !$canViewAccess,
    );
}
/* Self attendance readiness is decided by the context endpoint, not the permanent mode label. */

$completionDone = 0;
$completionTotal = 0;
foreach ($completionSteps as $step) {
    if (!empty($step['restricted'])) {
        continue;
    }
    $completionTotal++;
    if (!empty($step['done'])) {
        $completionDone++;
    }
}
$completionPercent = $completionTotal > 0
    ? (int) round(($completionDone / $completionTotal) * 100)
    : 0;

$attendancePercent = (float) ($attendance['attendance_percentage'] ?? 0);
$leaveBalance = (float) ($leave['available_days'] ?? 0);
$appraisalScore = (float) ($appraisal['performance_score'] ?? 0);
$payrollMonth = trim((string) ($payroll['payslip_month'] ?? ''));
$payrollStatus = trim((string) ($payroll['payslip_status'] ?? ''));
$activeErCases = (int) ($employeeRelationsSummary['active_case_count'] ?? 0);
$reportingManagerName = trim((string) ($reportingManager['name'] ?? ($employee['reporting_manager_name'] ?? ($employee['manager_name'] ?? ''))));
$departmentHeadName = trim((string) ($departmentHead['name'] ?? ($employee['department_head_name'] ?? ($employee['hod_name'] ?? ''))));
$probationEnd = trim((string) ($employee['probation_end_date'] ?? ''));
$confirmationDate = trim((string) ($employee['confirmation_date'] ?? ''));
$probationLabel = $confirmationDate !== '' ? 'Confirmed' : ($probationEnd !== '' ? 'In Probation' : 'Not set');

$completionTargetMap = array(
    'identity' => 'identity',
    'employment' => 'employment',
    'bank' => 'bank',
    'documents' => 'documents',
    'access' => 'identity',
    'self_attendance' => 'self-attendance',
);

$csrfName = function_exists('csrf_token') ? (string) csrf_token() : '';
$csrfHash = function_exists('csrf_hash') ? (string) csrf_hash() : '';
$erCompanyTimezone = 'Asia/Kolkata';
try {
    $erBrandForTimezone = \App\Services\HRMS\FactorOrganizationKey::id($employee['brand_id'] ?? '');
    if ($erBrandForTimezone !== '') {
        $erTimezoneRow = \Config\HRMS_Database::ci()->query(
            'SELECT timezone FROM hrms_brand_settings WHERE brand_id = ? LIMIT 1',
            array($erBrandForTimezone)
        )->getRowArray();
        $erTimezoneCandidate = trim((string) ($erTimezoneRow['timezone'] ?? ''));
        if ($erTimezoneCandidate !== '') {
            new DateTimeZone($erTimezoneCandidate);
            $erCompanyTimezone = $erTimezoneCandidate;
        }
    }
} catch (Throwable $e) {
    $erCompanyTimezone = 'Asia/Kolkata';
}
?>

<section
    class="erp-page employee-record-v1<?= !empty($isOwnProfile) ? ' is-own-profile' : ''; ?>"
    data-employee-record-v1
    data-is-own-profile="<?= !empty($isOwnProfile) ? '1' : '0'; ?>"
    data-show-self-attendance="<?= !empty($showSelfAttendanceTab) ? '1' : '0'; ?>"
    data-self-attendance-context-url="<?= er1_esc((string) ($selfAttendanceContextUrl ?? '')); ?>"
    data-self-attendance-punch-url="<?= er1_esc((string) ($selfAttendancePunchUrl ?? '')); ?>"
    data-self-attendance-script="<?= er1_esc(function_exists('base_url') ? base_url('HRMS_Assets/js/hrms-self-attendance.js') . '?v=20261209sa11' : '/HRMS_Assets/js/hrms-self-attendance.js?v=20261209sa11'); ?>"
    data-self-attendance-style="<?= er1_esc(function_exists('base_url') ? base_url('HRMS_Assets/css/hrms-employee-self.css') . '?v=20261209sa11' : '/HRMS_Assets/css/hrms-employee-self.css?v=20261209sa11'); ?>"
    data-bank-save-url="<?= er1_esc($bankSaveUrl); ?>"
    data-document-save-url="<?= er1_esc($documentSaveUrl); ?>"
    data-identity-verify-url="<?= er1_esc($identityVerifyUrl); ?>"
    data-identity-link-url="<?= er1_esc($identityLinkUrl); ?>"
    data-identity-invite-url="<?= er1_esc($identityInviteUrl); ?>"
    data-access-url="<?= er1_esc($accessUrl); ?>"
    data-access-check-url="<?= er1_esc($accessCheckUrl); ?>"
    data-access-repair-url="<?= er1_esc($accessRepairUrl); ?>"
    data-access-legacy-url="<?= er1_esc($accessLegacyUrl); ?>"
    data-employee-update-url="<?= er1_esc($employeeUpdateUrl); ?>"
    data-employee-lifecycle-url="<?= er1_esc($employeeLifecycleUrl); ?>"
    data-employee-movement-data-url="<?= er1_esc($employeeMovementDataUrl); ?>"
    data-employee-movement-apply-url="<?= er1_esc($employeeMovementApplyUrl); ?>"
    data-current-branch-id="<?= \App\Services\HRMS\FactorOrganizationKey::id($employee['branch_id'] ?? ''); ?>"
    data-current-department-id="<?= (int) ($employee['department_id'] ?? 0); ?>"
    data-current-designation-id="<?= (int) ($employee['designation_id'] ?? 0); ?>"
    data-current-manager-id="<?= (int) ($reportingManager['employee_id'] ?? ($employee['manager_user_id'] ?? 0)); ?>"
    data-factor-user-id="<?= $canManageFactorAssets ? (int) $factorUserId : 0; ?>"
    data-employee-id="<?= (int) $employeeId; ?>"
    data-employee-name="<?= er1_esc($name); ?>"
    data-employee-code="<?= er1_esc((string) ($employee['employee_code'] ?? '')); ?>"
    data-employment-status="<?= er1_esc($status !== '' ? $status : 'unknown'); ?>"
    data-access-elevated="<?= !empty($canAssignElevatedAccess) ? '1' : '0'; ?>"
    data-attendance-status-url="<?= er1_esc(function_exists('site_url') ? site_url('hrms/admin/attendance/employees/' . $employeeId . '/status') : '/hrms/admin/attendance/employees/' . $employeeId . '/status'); ?>"
    data-attendance-register-url="<?= er1_esc(function_exists('site_url') ? site_url('hrms/admin/attendance/employees/' . $employeeId . '/register') : '/hrms/admin/attendance/employees/' . $employeeId . '/register'); ?>"
    data-attendance-sync-all-url="<?= er1_esc(function_exists('site_url') ? site_url('hrms/admin/attendance/employees/sync-all') : '/hrms/admin/attendance/employees/sync-all'); ?>"
    data-face-enrollment-url="<?= er1_esc(function_exists('site_url') ? site_url('hrms/admin/attendance/employees/' . $employeeId . '/face') : '/hrms/admin/attendance/employees/' . $employeeId . '/face'); ?>"
    data-face-recognition-url="<?= er1_esc(function_exists('site_url') ? site_url('hrms/admin/attendance/employees/' . $employeeId . '/face-recognition') : '/hrms/admin/attendance/employees/' . $employeeId . '/face-recognition'); ?>"
    data-face-review-url="<?= er1_esc(function_exists('site_url') ? site_url('hrms/admin/attendance/employees/' . $employeeId . '/face-duplicate-review') : '/hrms/admin/attendance/employees/' . $employeeId . '/face-duplicate-review'); ?>"
    data-face-review-allowed="<?= !empty($canReviewFaceDuplicate) ? '1' : '0'; ?>"
    data-face-js-url="<?= er1_esc(function_exists('base_url') ? base_url('HRMS_Assets/js/attendance-face-api.min.js') : '/HRMS_Assets/js/attendance-face-api.min.js'); ?>"
    data-face-model-url="<?= er1_esc(function_exists('base_url') ? base_url('HRMS_Assets/models/attendance-face') : '/HRMS_Assets/models/attendance-face'); ?>"
    data-company-timezone="<?= er1_esc($erCompanyTimezone ?? 'Asia/Kolkata'); ?>"
    data-csrf-name="<?= er1_esc($csrfName); ?>"
    data-csrf-hash="<?= er1_esc($csrfHash); ?>"
>
    <style>
        .employee-record-v1 {
            --er-surface: var(--ems-surface);
            --er-surface-soft: var(--ems-surface-soft);
            --er-control: var(--ems-control-bg);
            --er-control-hover: var(--ems-control-hover-bg);
            --er-text: var(--ems-text);
            --er-text-deep: var(--ems-text-deep);
            --er-muted: var(--ems-muted);
            --er-muted-2: var(--ems-muted-2);
            --er-border: var(--ems-border);
            --er-border-card: var(--ems-border-card);
            --er-border-control: var(--ems-border-control);
            --er-primary: var(--ems-primary);
            --er-primary-dark: var(--ems-primary-dark);
            --er-primary-soft: var(--ems-primary-soft);
            --er-on-primary: var(--ems-on-primary);
            --er-success: var(--ems-green);
            --er-warning: var(--ems-orange);
            --er-danger: var(--ems-red);
            --er-info: var(--ems-blue);
            --er-shadow: var(--ems-shadow-card);
            --er-shadow-focus: var(--ems-shadow-focus);
            width: 100%;
            max-width: 100%;
            min-width: 0;
            overflow-x: clip;
            color: var(--er-text);
        }

        .employee-record-v1 *,
        .employee-record-v1 *::before,
        .employee-record-v1 *::after {
            box-sizing: border-box;
        }

        .er-shell {
            display: grid;
            gap: 14px;
            min-width: 0;
        }

        .er-access,
        .er-hero,
        .er-panel {
            border: 1px solid var(--er-border-card);
            border-radius: 8px;
            background: var(--er-surface);
            box-shadow: var(--er-shadow);
        }

        .er-access {
            padding: 22px;
            display: grid;
            gap: 10px;
            justify-items: start;
        }

        .er-access h2 {
            margin: 0;
            color: var(--er-text-deep);
            font-size: 20px;
            font-weight: 600;
        }

        .er-access p {
            margin: 0;
            color: var(--er-muted);
            font-size: 13px;
        }

        .er-btn {
            min-height: 36px;
            border: 1px solid var(--er-border-control);
            border-radius: 6px;
            background: var(--er-control);
            color: var(--er-text);
            padding: 8px 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            font: inherit;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
        }

        .er-btn:hover {
            background: var(--er-control-hover);
            border-color: var(--er-primary);
        }

        .er-btn:focus-visible,
        .er-tab:focus-visible {
            outline: none;
            box-shadow: var(--er-shadow-focus);
        }

        .er-btn svg,
        .er-tab svg {
            width: 15px;
            height: 15px;
        }

        .er-hero {
            min-height: 106px;
            padding: 20px 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
        }

        .er-hero-copy,
        .er-person {
            min-width: 0;
            display: flex;
            align-items: center;
            gap: 14px;
            flex: 1 1 auto;
        }

        .er-avatar {
            width: 54px;
            height: 54px;
            flex: 0 0 54px;
            border-radius: 10px;
            background: var(--er-primary-soft);
            border: 0;
            color: var(--er-primary);
            display: grid;
            place-items: center;
            font-size: 15px;
            font-weight: 700;
        }

        .er-person-copy {
            min-width: 0;
            flex: 1;
        }

        .er-kicker {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .08em;
            color: var(--er-muted);
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .er-person-copy h1,
        .er-person-copy h2 {
            margin: 0;
            color: var(--er-text-deep);
            font-size: 24px;
            font-weight: 700;
            line-height: 1.1;
        }

        .er-person-copy p {
            margin: 6px 0 0;
            color: var(--er-muted);
            font-size: 12.5px;
            line-height: 1.4;
            overflow-wrap: anywhere;
        }

        .er-chips {
            margin-top: 8px;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
        }

        .er-chip {
            min-height: 28px;
            border-radius: 7px;
            padding: 0 9px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
            font-size: 10.5px;
            font-weight: 700;
            border: 1px solid var(--er-border);
            background: var(--er-surface-soft);
            color: var(--er-muted);
        }

        .er-chip.is-success {
            color: var(--er-success);
            background: var(--ems-green-soft);
            border-color: var(--ems-green-border);
        }

        .er-chip.is-warning {
            color: var(--er-warning);
            background: var(--ems-orange-soft);
            border-color: var(--ems-orange-border);
        }

        .er-chip.is-danger {
            color: var(--er-danger);
            background: var(--ems-red-soft);
            border-color: var(--ems-red-border);
        }

        .er-chip.is-info {
            color: var(--er-info);
            background: var(--ems-blue-soft);
            border-color: var(--ems-blue-border);
        }

        .er-hero-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            flex: 0 0 auto;
            flex-wrap: wrap;
        }

        .er-hero-actions .er-btn {
            min-height: 39px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 650;
            padding: 0 13px;
        }

        .er-employment-panels { display: grid; gap: 12px; }
        .er-employment-panel[hidden] { display: none !important; }

        .er-tabs {
            display: flex;
            align-items: center;
            gap: 5px;
            min-height: 49px;
            padding: 5px 7px;
            overflow-x: auto;
            border-bottom: 1px solid var(--er-border);
            background: var(--er-surface);
            scrollbar-width: thin;
            scrollbar-color: var(--er-border-control) var(--er-surface);
        }

        .er-tab {
            height: 38px;
            flex: 0 0 auto;
            border: 0;
            border-radius: 7px;
            background: transparent;
            color: var(--er-muted);
            padding: 0 14px;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font: inherit;
            font-size: 12px;
            font-weight: 650;
            cursor: pointer;
        }

        .er-tab svg { width: 15px; height: 15px; }

        .er-tab:hover {
            color: var(--er-text-deep);
            background: var(--er-surface-soft);
        }

        .er-tab.is-active {
            background: #23276b;
            color: #fff;
        }

        .er-setup-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 12px;
            padding: 16px 18px;
            border: 1px solid var(--er-border);
            border-radius: 8px;
            background: var(--er-surface);
        }
        .er-setup-head h3 { margin: 0; font-size: 22px; line-height: 1.1; }
        .er-setup-head p { margin: 6px 0 0; color: var(--er-muted); font-size: 12.5px; }
        .er-setup-kicker { display: block; margin-bottom: 4px; font-size: 10px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--er-muted); }
        .er-setup-metrics { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-bottom: 12px; }
        .er-setup-metric { min-height: 72px; padding: 12px; border: 1px solid var(--er-border); border-radius: 8px; background: var(--er-surface); text-align: left; color: var(--er-text); font: inherit; cursor: pointer; display: grid; gap: 4px; }
        .er-setup-metric:hover { border-color: var(--er-primary); }
        .er-setup-metric span { color: var(--er-muted); font-size: 11px; }
        .er-setup-metric strong { font-size: 14px; }
        .er-setup-register { width: 100%; border-collapse: collapse; }
        .er-setup-register th, .er-setup-register td { padding: 10px 12px; border-bottom: 1px solid var(--er-border); text-align: left; font-size: 12px; }
        .er-setup-register th { background: var(--er-surface-soft); color: var(--er-muted); font-size: 10px; letter-spacing: .03em; text-transform: uppercase; }
        .er-setup-groups { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .er-setup-group { border: 1px solid var(--er-border); border-radius: 8px; padding: 12px; }
        .er-setup-group h4 { margin: 0 0 8px; font-size: 13px; }
        .er-fill { display: grid; gap: 14px; }
        .er-fill-section { border: 1px solid var(--er-border); border-radius: 8px; padding: 16px; background: var(--er-surface); }
        .er-fill-title { display: flex; align-items: center; gap: 9px; margin-bottom: 13px; font-size: 14px; font-weight: 700; color: var(--er-text-deep); }
        .er-fill-icon { width: 25px; height: 25px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; background: var(--er-primary-soft); color: var(--er-primary); }
        .er-fill-icon svg { width: 13px; height: 13px; }
        .er-fill-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .er-fill-field { min-width: 0; display: block; }
        .er-fill-field.is-full { grid-column: 1 / -1; }
        .er-fill-field > span { display: block; margin-bottom: 6px; font-size: 12px; font-weight: 600; color: var(--er-text); }
        .er-fill-field .er-input,
        .er-fill-field .er-select { min-height: 39px; border-radius: 6px; padding: 8px 11px; background: var(--er-surface); }
        .er-fill-help { margin: 0; font-size: 11.5px; line-height: 1.55; color: var(--er-muted); }
        .er-fill-actions { display: flex; align-items: center; justify-content: flex-end; gap: 9px; padding-top: 2px; }
        .er-fill-actions .er-form-error { margin-right: auto; }
        @media (max-width: 820px) { .er-fill-grid { grid-template-columns: 1fr; } }
        .er-setup-card.is-open { border-color: var(--er-primary); }
        @media (max-width: 980px) {
            .er-setup-metrics, .er-setup-groups { grid-template-columns: 1fr 1fr; }
            .er-setup-head { align-items: flex-start; flex-direction: column; }
        }
        @media (max-width: 640px) {
            .er-setup-metrics, .er-setup-groups { grid-template-columns: 1fr; }
        }

        .er-setup-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .er-setup-card {
            border: 1px solid var(--er-border);
            border-radius: 8px;
            background: var(--er-surface);
        }

        .er-setup-card[data-er-setup="documents"] { order: 1; }
        .er-setup-card[data-er-setup="bank"] { order: 2; }
        .er-setup-card[data-er-setup="statutory"] { order: 3; }
        .er-setup-card[data-er-setup="salary"] { order: 4; }
        .er-setup-list > [data-er-readiness] { order: 5; }

        .er-setup-toggle {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border: 0;
            background: transparent;
            color: var(--er-text);
            text-align: left;
            cursor: pointer;
            font: inherit;
        }

        .er-setup-copy {
            display: flex;
            flex-direction: column;
            gap: 2px;
            min-width: 0;
            flex: 1;
        }

        .er-setup-copy strong { font-size: 13px; }
        .er-setup-copy span { color: var(--er-muted); font-size: 12px; }

        .er-setup-body { padding: 0 12px 12px; }
        .er-setup-progress {
            height: 6px;
            border-radius: 5px;
            background: var(--er-surface-soft);
            overflow: hidden;
            margin: 8px 0 12px;
        }
        .er-setup-progress span {
            display: block;
            height: 100%;
            background: var(--er-primary);
        }
        .er-setup-body .er-empty { padding: 14px; }

        .er-panel {
            overflow: hidden;
        }

        .er-panel-body {
            padding: 16px;
        }

        /* Attendance & Face — selected PMS-style two-panel layout. Scoped to Employee Details. */
        .employee-record-v1 .er-att-photo-shell {
            display: grid;
            grid-template-columns: minmax(0, 1.15fr) minmax(280px, 0.85fr);
            align-items: start;
            gap: 14px;
            min-width: 0;
        }
        .employee-record-v1 .er-att-photo-card {
            display: flex;
            flex-direction: column;
            min-width: 0;
            height: auto;
            min-height: 0;
            padding: 20px;
            border: 1px solid var(--er-border-card);
            border-radius: 8px;
            background: var(--er-surface);
        }
        .employee-record-v1 .er-att-register-card { align-self: start; }
        .employee-record-v1 .er-att-card-head {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            min-width: 0;
            margin-bottom: 14px;
        }
        .employee-record-v1 .er-att-card-icon {
            width: 40px;
            height: 40px;
            flex: 0 0 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--er-primary);
            background: var(--er-primary-soft);
            border: 1px solid var(--er-border-card);
            border-radius: 8px;
        }
        .employee-record-v1 .er-att-card-icon svg { width: 19px; height: 19px; }
        .employee-record-v1 .er-att-card-copy { min-width: 0; flex: 1 1 auto; }
        .employee-record-v1 .er-att-photo-card h3 {
            font-size: 16px;
            font-weight: 600;
            color: var(--er-text-deep);
            margin: 1px 0 5px;
            line-height: 1.3;
        }
        .employee-record-v1 .er-att-photo-card p {
            margin: 0;
            color: var(--er-muted);
            font-size: 12.5px;
            line-height: 1.55;
        }
        .employee-record-v1 .er-att-state {
            flex: 0 0 auto;
            border: 1px solid var(--er-border);
            border-radius: 5px;
            background: var(--er-surface-soft);
            color: var(--er-muted);
            padding: 5px 7px;
            font-size: 11px;
            line-height: 1.3;
            font-weight: 600;
            white-space: nowrap;
        }
        .employee-record-v1 .er-att-state.is-success {
            color: var(--er-success);
            border-color: var(--ems-green-border);
            background: var(--ems-green-soft);
        }
        .employee-record-v1 .er-att-state.is-warning {
            color: var(--er-danger);
            border-color: var(--ems-red-border);
            background: var(--ems-red-soft);
        }
        .employee-record-v1 .er-att-photo-meta {
            display: grid;
            gap: 0;
            margin: 6px 0 0;
            border-top: 1px solid var(--er-border);
        }
        .employee-record-v1 .er-att-photo-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            min-width: 0;
            padding: 15px 0;
            border-bottom: 1px solid var(--er-border);
            font-size: 12.5px;
        }
        .employee-record-v1 .er-att-photo-row:last-child { border-bottom: 0; }
        .employee-record-v1 .er-att-photo-row span { color: var(--er-muted); }
        .employee-record-v1 .er-att-photo-row strong {
            color: var(--er-text-deep);
            font-weight: 600;
            text-align: right;
            overflow-wrap: anywhere;
        }
        .employee-record-v1 .er-att-register-spacer { flex: 1 1 auto; min-height: 16px; }
        .employee-record-v1 .er-att-photo-note {
            padding: 10px 12px;
            border: 1px solid var(--er-border);
            border-radius: 6px;
            background: var(--er-surface-soft);
            color: var(--er-muted);
            font-size: 12px;
            line-height: 1.55;
        }
        .employee-record-v1 .er-att-photo-note svg {
            flex: 0 0 15px;
            width: 15px;
            height: 15px;
            margin-top: 1px;
            color: var(--er-primary);
        }
        .employee-record-v1 .er-att-photo-note.is-inline { display: flex; align-items: flex-start; gap: 9px; }
        .employee-record-v1 .er-att-photo-actions,
        .employee-record-v1 .er-face-controls {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            padding-top: 12px;
        }
        .employee-record-v1 .er-att-photo-message {
            color: var(--er-muted);
            margin-top: 10px;
            font-size: 12px;
            line-height: 1.5;
            min-height: 17px;
        }
        .employee-record-v1 .er-att-photo-message:empty { display:none; }
        .employee-record-v1 .er-att-photo-message.is-error { color: var(--er-danger); }
        .employee-record-v1 .er-att-photo-message.is-success { color: var(--er-success); }
        .employee-record-v1 .er-face-portrait {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 180px;
            padding: 12px;
            border: 1px solid var(--er-border-card);
            border-radius: 8px;
            background: var(--er-surface-soft);
        }
        .employee-record-v1 .er-face-portrait-empty {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            max-width: 280px;
            color: var(--er-muted);
            text-align: center;
        }
        .employee-record-v1 .er-face-portrait-empty svg { width: 42px; height: 42px; color: var(--er-muted-2); }
        .employee-record-v1 .er-face-portrait-empty strong { color: var(--er-text-deep); font-size: 13px; font-weight: 600; }
        .employee-record-v1 .er-face-portrait-empty span { font-size: 12px; line-height: 1.45; }
        .employee-record-v1 .er-face-samples { width: 100%; display: none; }
        .employee-record-v1 .er-face-samples.is-visible { display: block; }
        .employee-record-v1 .er-face-sample {
            margin: 0;
            display: grid;
            justify-items: center;
            gap: 8px;
            background: transparent;
            border: 0;
        }
        .employee-record-v1 .er-face-sample img {
            display: block;
            max-width: 100%;
            max-height: 340px;
            width: auto;
            height: auto;
            object-fit: contain;
            object-position: center;
            border-radius: 8px;
            background: var(--er-surface-soft);
        }
        .employee-record-v1 .er-face-sample span {
            color: var(--er-muted);
            font-size: 11px;
            font-weight: 600;
        }
        .employee-record-v1 .er-face-stage {
            position: relative;
            width: 100%;
            aspect-ratio: 16 / 9;
            max-height: 42vh;
            overflow: hidden;
            border: 1px solid var(--er-border-card);
            border-radius: 8px;
            background: var(--er-surface-soft);
        }
        .employee-record-v1 .er-face-stage video,
        .employee-record-v1 .er-face-stage img {
            position: absolute;
            inset: 0;
            display: none;
            width: 100%;
            height: 100%;
            object-fit: contain;
            object-position: center;
            background: #111;
        }
        .employee-record-v1 .er-face-modal[data-face-stage="live"] .er-face-stage video { display: block; transform: scaleX(-1); }
        .employee-record-v1 .er-face-modal[data-face-stage="captured"] .er-face-stage img,
        .employee-record-v1 .er-face-modal[data-face-stage="submitting"] .er-face-stage img { display: block; background: var(--er-surface); }
        .employee-record-v1 .er-face-stage-placeholder {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 20px;
            color: var(--er-muted);
            text-align: center;
        }
        .employee-record-v1 .er-face-stage-placeholder svg { width: 40px; height: 40px; color: var(--er-muted-2); }
        .employee-record-v1 .er-face-stage-placeholder span { font-size: 12.5px; line-height: 1.45; max-width: 280px; }
        .employee-record-v1 .er-face-modal[data-face-stage="live"] .er-face-stage-placeholder,
        .employee-record-v1 .er-face-modal[data-face-stage="captured"] .er-face-stage-placeholder,
        .employee-record-v1 .er-face-modal[data-face-stage="submitting"] .er-face-stage-placeholder { display: none; }
        .employee-record-v1 .er-face-guide {
            display: none;
            position: absolute;
            left: 30%;
            right: 30%;
            top: 12%;
            bottom: 12%;
            border: 2px dashed var(--er-primary);
            border-radius: 999px;
            pointer-events: none;
            z-index: 4;
        }
        .employee-record-v1 .er-face-modal[data-face-stage="live"] .er-face-guide { display: block; }
        .employee-record-v1 .er-face-samples.is-visible ~ .er-face-portrait-empty { display: none; }
        .employee-record-v1 .er-face-form { display: grid; gap: 8px; min-width: 0; padding-top: 12px; }
        .employee-record-v1 .er-face-form label { color: var(--er-text); font-size: 12px; }
        .employee-record-v1 .er-face-check {
            display: flex !important;
            flex-direction: row;
            align-items: flex-start;
            gap: 8px;
            line-height: 1.5;
            font-size: 12px;
        }
        .employee-record-v1 .er-face-check input { flex: 0 0 auto; margin: 2px 0 0; accent-color: var(--er-primary); }
        .employee-record-v1 .er-face-check[hidden],
        .employee-record-v1 [data-er-face-revoke-box][hidden],
        .employee-record-v1 [data-er-face-review][hidden] { display:none!important; }
        .employee-record-v1 .er-face-revoke-box {
            display: grid;
            gap: 8px;
            border-top: 1px solid var(--er-border);
            padding-top: 10px;
        }
        .employee-record-v1 .er-face-revoke-box label:not(.er-face-check) { display:grid; gap:6px; }
        .employee-record-v1 .er-face-revoke-box input[type=text] {
            width:100%; min-width:0; border:1px solid var(--er-border-control);
            background:var(--er-control); color:var(--er-text); border-radius:6px;
            padding:9px 10px; font:inherit;
        }
        .employee-record-v1 .er-face-toolbar { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; padding-top: 12px; }
        .employee-record-v1 .er-face-more { position: relative; }
        .employee-record-v1 .er-face-menu {
            position: absolute;
            right: 0;
            top: calc(100% + 6px);
            z-index: 8;
            min-width: 210px;
            display: grid;
            gap: 2px;
            padding: 6px;
            border: 1px solid var(--er-border-card);
            border-radius: 8px;
            background: var(--er-surface);
            box-shadow: 0 10px 28px rgba(15, 23, 42, .12);
        }
        .employee-record-v1 .er-face-menu[hidden] { display: none !important; }
        .employee-record-v1 .er-face-menu button {
            border: 0;
            background: transparent;
            color: var(--er-text);
            text-align: left;
            border-radius: 6px;
            padding: 8px 10px;
            font: inherit;
            font-size: 13px;
            cursor: pointer;
        }
        .employee-record-v1 .er-face-menu button:hover { background: var(--er-surface-soft); }
        .employee-record-v1 .er-face-menu button:disabled { opacity: .5; cursor: not-allowed; }
        .employee-record-v1 .er-face-menu button[hidden],
        .employee-record-v1 .er-face-more[hidden] { display: none !important; }
        .employee-record-v1 [data-er-face-test-modal][data-face-stage="idle"] [data-er-face-test-run],
        .employee-record-v1 [data-er-face-test-modal][data-face-stage="idle"] [data-er-face-test-stop],
        .employee-record-v1 [data-er-face-test-modal][data-face-stage="live"] [data-er-face-test-start],
        .employee-record-v1 [data-er-face-test-modal][data-face-stage="submitting"] [data-er-face-test-start],
        .employee-record-v1 [data-er-face-test-modal][data-face-stage="submitting"] [data-er-face-test-stop] { display: none !important; }
        .employee-record-v1 .er-att-accordion {
            margin-top: 10px;
            border: 1px solid var(--er-border);
            border-radius: 8px;
            background: var(--er-surface);
            overflow: hidden;
        }
        .employee-record-v1 .er-att-accordion > summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 11px 13px;
            cursor: pointer;
            list-style: none;
            color: var(--er-text-deep);
            font-size: 12.5px;
            font-weight: 600;
        }
        .employee-record-v1 .er-att-accordion > summary::-webkit-details-marker { display: none; }
        .employee-record-v1 .er-att-accordion > summary:after { content: '+'; color: var(--er-muted); font-size: 16px; font-weight: 500; }
        .employee-record-v1 .er-att-accordion[open] > summary:after { content: '−'; }
        .employee-record-v1 .er-att-accordion-body { padding: 0 12px 4px; border-top: 1px solid var(--er-border); }
        .employee-record-v1 .er-face-modal {
            position: fixed;
            inset: 0;
            z-index: 80;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 18px;
            background: rgba(15, 23, 42, .46);
        }
        .employee-record-v1 .er-face-modal[hidden] { display: none !important; }
        .employee-record-v1 .er-face-modal-card {
            width: min(720px, 100%);
            max-height: min(92vh, 760px);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            gap: 0;
            border: 1px solid var(--er-border-card);
            border-radius: 8px;
            background: var(--er-surface);
            color: var(--er-text);
        }
        .employee-record-v1 .er-face-modal-body {
            min-height: 0;
            overflow: auto;
            display: grid;
            gap: 12px;
            padding: 0 16px 12px;
        }
        .employee-record-v1 .er-face-modal-foot {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            padding: 12px 16px;
            border-top: 1px solid var(--er-border);
            background: var(--er-surface);
        }
        .employee-record-v1 .er-face-modal[data-face-stage="idle"] [data-er-face-capture],
        .employee-record-v1 .er-face-modal[data-face-stage="idle"] [data-er-face-stop],
        .employee-record-v1 .er-face-modal[data-face-stage="idle"] [data-er-face-retake],
        .employee-record-v1 .er-face-modal[data-face-stage="idle"] [data-er-face-submit],
        .employee-record-v1 .er-face-modal[data-face-stage="idle"] [data-er-face-consent-row],
        .employee-record-v1 .er-face-modal[data-face-stage="live"] [data-er-face-start],
        .employee-record-v1 .er-face-modal[data-face-stage="live"] [data-er-face-retake],
        .employee-record-v1 .er-face-modal[data-face-stage="live"] [data-er-face-submit],
        .employee-record-v1 .er-face-modal[data-face-stage="live"] [data-er-face-consent-row],
        .employee-record-v1 .er-face-modal[data-face-stage="captured"] [data-er-face-start],
        .employee-record-v1 .er-face-modal[data-face-stage="captured"] [data-er-face-capture],
        .employee-record-v1 .er-face-modal[data-face-stage="captured"] [data-er-face-stop],
        .employee-record-v1 .er-face-modal[data-face-stage="submitting"] [data-er-face-start],
        .employee-record-v1 .er-face-modal[data-face-stage="submitting"] [data-er-face-capture],
        .employee-record-v1 .er-face-modal[data-face-stage="submitting"] [data-er-face-stop],
        .employee-record-v1 .er-face-modal[data-face-stage="submitting"] [data-er-face-retake] { display: none !important; }
        .employee-record-v1 .er-face-modal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 14px 16px 12px;
        }
        .employee-record-v1 .er-face-modal-head h3 { margin: 0; font-size: 16px; color: var(--er-text-deep); }
        .employee-record-v1 .er-face-modal .er-face-controls { margin-top: 0; }
        .employee-record-v1 .er-face-controls { margin-top: 0; }
        .employee-record-v1 .er-face-controls .er-btn,
        .employee-record-v1 .er-att-photo-actions .er-btn { min-height: 36px; border-radius: 6px; font-weight: 500; }
        .employee-record-v1 .er-att-photo-card .er-btn:focus-visible,
        .employee-record-v1 .er-att-photo-card input:focus-visible {
            outline: 2px solid var(--er-primary); outline-offset: 2px;
        }
        .employee-record-v1 .er-att-photo-card .er-btn:disabled { opacity: .55; cursor: not-allowed; }
        @media (max-width: 1120px) {
            .employee-record-v1 .er-att-photo-shell { grid-template-columns: minmax(0, 1fr); }
            .employee-record-v1 .er-face-stage { max-height: 36vh; }
        }
        @media (max-width: 520px) {
            .employee-record-v1 .er-att-photo-card { padding: 14px; }
            .employee-record-v1 .er-att-card-head { flex-wrap: wrap; }
            .employee-record-v1 .er-att-card-copy { flex-basis: calc(100% - 52px); }
            .employee-record-v1 .er-att-state { margin-left: 51px; }
            .employee-record-v1 .er-att-photo-actions .er-btn,
            .employee-record-v1 .er-face-toolbar .er-btn,
            .employee-record-v1 .er-face-controls .er-btn { flex: 1 1 130px; justify-content: center; }
            .employee-record-v1 .er-att-photo-row { padding: 12px 0; }
            .employee-record-v1 .er-face-guide { left: 22%; right: 22%; }
            .employee-record-v1 .er-face-modal { padding: 0; align-items: flex-end; }
            .employee-record-v1 .er-face-modal-card { width: 100%; max-height: 94vh; border-radius: 8px 8px 0 0; }
        }

        .er-tab-panel[hidden] {
            display: none;
        }

        .er-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .er-card {
            min-width: 0;
            border: 1px solid var(--er-border);
            border-radius: 8px;
            background: var(--er-surface);
            overflow: hidden;
        }

        .er-card.is-full {
            grid-column: 1 / -1;
        }

        .er-card-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
            padding: 12px 13px;
            border-bottom: 1px solid var(--er-border);
            background: var(--er-surface-soft);
        }

        .er-card-head > div {
            min-width: 0;
        }

        .er-panel-pad {
            padding: 14px 13px 16px;
        }

        .er-card-head h3 {
            margin: 0;
            color: var(--er-text-deep);
            font-size: 13px;
            font-weight: 600;
        }

        .er-card-head p {
            margin: 3px 0 0;
            color: var(--er-muted);
            font-size: 11.5px;
        }

        .er-fields {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .er-field {
            min-width: 0;
            padding: 11px 13px;
            border-bottom: 1px solid var(--er-border);
        }

        .er-field:nth-child(odd) {
            border-right: 1px solid var(--er-border);
        }

        .er-field-label {
            display: block;
            color: var(--er-muted);
            font-size: 11px;
            font-weight: 500;
        }

        .er-field-value {
            display: block;
            margin-top: 4px;
            color: var(--er-text-deep);
            font-size: 12.5px;
            font-weight: 500;
            overflow-wrap: anywhere;
        }

        .er-identity-workflow {
            padding: 13px;
            border-top: 1px solid var(--er-border);
            background: var(--er-surface-soft);
        }

        .er-identity-workflow > p {
            margin: 0 0 10px;
            color: var(--er-muted);
            font-size: 11.5px;
            line-height: 1.45;
        }

        .er-identity-form {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 9px;
        }

        .er-identity-control {
            min-width: 0;
            display: grid;
            gap: 5px;
        }

        .er-identity-control:first-child {
            grid-column: 1 / -1;
        }

        .er-identity-control label {
            color: var(--er-muted);
            font-size: 11px;
            font-weight: 500;
        }

        .er-identity-control input {
            width: 100%;
            min-width: 0;
            min-height: 36px;
            border: 1px solid var(--er-border-control);
            border-radius: 6px;
            background: var(--er-control);
            color: var(--er-text);
            padding: 8px 10px;
            font: inherit;
            font-size: 12.5px;
        }

        .er-identity-control input:focus-visible {
            outline: none;
            border-color: var(--er-primary);
            box-shadow: var(--er-shadow-focus);
        }

        .er-identity-actions {
            margin-top: 10px;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }
        .er-access-summary { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; padding:14px; }
        .er-access-summary .er-field { min-width:0; }
        .er-access-actions { display:flex; align-items:center; gap:10px; flex-wrap:wrap; padding:0 14px 14px; }
        .er-access-actions .er-btn { min-height:36px; border-radius:6px; }
        .er-access-note { margin:0 14px 14px; color:var(--er-muted); font-size:12px; line-height:1.5; }
        .er-access-advanced { margin:0 14px 14px; border-top:1px solid var(--er-border); padding-top:12px; }
        .er-access-advanced summary { cursor:pointer; color:var(--er-muted); font-size:12px; }
        .er-access-advanced .er-identity-workflow { border:0; border-radius:8px; margin-top:10px; }
        @media (max-width:560px) { .er-access-summary { grid-template-columns:1fr; } }

        .er-identity-state:empty,
        .er-identity-state[hidden] { display: none; }
        .er-identity-state {
            margin-top: 10px;
            padding: 9px 10px;
            border: 1px solid var(--ems-orange-border);
            border-radius: 6px;
            background: var(--ems-orange-soft);
            color: var(--er-warning);
            font-size: 11.5px;
            line-height: 1.45;
        }

        .er-identity-state.is-success {
            border-color: var(--ems-green-border);
            background: var(--ems-green-soft);
            color: var(--er-success);
        }

        .er-identity-state.is-error {
            border-color: var(--ems-red-border);
            background: var(--ems-red-soft);
            color: var(--er-danger);
        }

        .er-list {
            display: grid;
        }

        .er-list-row {
            padding: 11px 13px;
            border-bottom: 1px solid var(--er-border);
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 12px;
            align-items: center;
        }

        .er-list-row:last-child,
        .er-field:nth-last-child(-n+2) {
            border-bottom: 0;
        }

        .er-list-main {
            min-width: 0;
        }

        .er-list-main strong {
            display: block;
            color: var(--er-text-deep);
            font-size: 12.5px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .er-list-main span {
            display: block;
            margin-top: 3px;
            color: var(--er-muted);
            font-size: 11.5px;
            line-height: 1.4;
        }

        .er-empty {
            padding: 32px 16px;
            text-align: center;
            color: var(--er-muted);
            font-size: 12.5px;
        }

        .er-empty svg {
            width: 24px;
            height: 24px;
            margin-bottom: 8px;
        }

        .er-empty strong {
            display: block;
            margin-bottom: 4px;
            color: var(--er-text-deep);
            font-weight: 600;
        }

        .er-summary-strip {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 8px;
            margin-bottom: 12px;
        }

        .er-summary-item {
            padding: 10px 11px;
            border: 1px solid var(--er-border);
            border-radius: 8px;
            background: var(--er-surface-soft);
        }

        .er-summary-item span {
            display: block;
            color: var(--er-muted);
            font-size: 10.5px;
        }

        .er-summary-item strong {
            display: block;
            margin-top: 4px;
            color: var(--er-text-deep);
            font-size: 12.5px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }



        .er-completion {
            margin-bottom: 12px;
            padding: 13px;
            border: 1px solid var(--er-border);
            border-radius: 8px;
            background: var(--er-surface-soft);
        }

        .er-completion-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
        }

        .er-completion-head strong {
            display: block;
            color: var(--er-text-deep);
            font-size: 12.5px;
            font-weight: 600;
        }

        .er-completion-head span {
            display: block;
            margin-top: 3px;
            color: var(--er-muted);
            font-size: 11px;
        }

        .er-progress {
            margin-top: 10px;
            height: 6px;
            overflow: hidden;
            border-radius: 5px;
            background: var(--er-control);
            border: 1px solid var(--er-border);
        }

        .er-progress > span {
            display: block;
            height: 100%;
            width: var(--er-progress, 0%);
            background: var(--er-primary);
        }

        .er-completion-steps {
            margin-top: 10px;
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 7px;
        }

        .er-completion-step {
            min-width: 0;
            padding: 8px 9px;
            border: 1px solid var(--er-border);
            border-radius: 6px;
            background: var(--er-surface);
        }

        .er-completion-step span {
            display: flex;
            align-items: center;
            gap: 5px;
            color: var(--er-muted);
            font-size: 10.5px;
            line-height: 1.35;
        }

        .er-completion-step svg {
            width: 13px;
            height: 13px;
            flex: 0 0 13px;
        }

        .er-completion-step.is-done span {
            color: var(--er-success);
        }

        .er-completion-step.is-restricted span {
            color: var(--er-muted-2);
        }

        .er-tab-actions {
            margin-bottom: 11px;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
        }

        .er-tab-actions h3 {
            margin: 0;
            color: var(--er-text-deep);
            font-size: 14px;
            font-weight: 600;
        }

        .er-tab-actions p {
            margin: 3px 0 0;
            color: var(--er-muted);
            font-size: 11.5px;
        }

        .er-bank-summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
            margin-bottom: 11px;
        }

        .er-bank-summary > div {
            padding: 10px 11px;
            border: 1px solid var(--er-border);
            border-radius: 8px;
            background: var(--er-surface-soft);
        }

        .er-bank-summary span {
            display: block;
            color: var(--er-muted);
            font-size: 10.5px;
        }

        .er-bank-summary strong {
            display: block;
            margin-top: 4px;
            color: var(--er-text-deep);
            font-size: 13px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .er-bank-card {
            padding: 12px 13px;
            border-bottom: 1px solid var(--er-border);
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 12px;
            align-items: start;
        }

        .er-bank-card:last-child {
            border-bottom: 0;
        }

        .er-bank-name {
            display: flex;
            align-items: center;
            gap: 7px;
            color: var(--er-text-deep);
            font-size: 12.5px;
            font-weight: 600;
        }

        .er-bank-name svg {
            width: 15px;
            height: 15px;
        }

        .er-bank-meta {
            margin-top: 5px;
            display: flex;
            flex-wrap: wrap;
            gap: 6px 10px;
            color: var(--er-muted);
            font-size: 11px;
            line-height: 1.4;
        }

        .er-doc-groups {
            display: grid;
            gap: 10px;
        }

        .er-doc-group {
            border: 1px solid var(--er-border);
            border-radius: 8px;
            overflow: hidden;
            background: var(--er-surface);
        }

        .er-doc-group-head {
            padding: 9px 11px;
            border-bottom: 1px solid var(--er-border);
            background: var(--er-surface-soft);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .er-doc-group-head strong {
            color: var(--er-text-deep);
            font-size: 12px;
            font-weight: 600;
        }

        .er-doc-row {
            padding: 10px 11px;
            border-bottom: 1px solid var(--er-border);
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 10px;
            align-items: center;
        }

        .er-doc-row:last-child {
            border-bottom: 0;
        }

        .er-doc-files {
            margin-top: 5px;
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .er-file-link {
            min-height: 24px;
            padding: 3px 7px;
            border: 1px solid var(--er-border);
            border-radius: 5px;
            background: var(--er-surface-soft);
            color: var(--er-primary);
            display: inline-flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
            font-size: 10.5px;
            font-weight: 500;
        }

        .er-file-link svg {
            width: 12px;
            height: 12px;
        }

        .er-asset-backdrop {
            position: fixed;
            inset: 0;
            z-index: 9997;
            background: var(--ems-overlay);
        }

        .er-asset-drawer {
            position: fixed;
            top: 0;
            right: 0;
            bottom: 0;
            z-index: 9998;
            width: min(540px, 100vw);
            display: grid;
            grid-template-rows: auto minmax(0, 1fr);
            border-left: 1px solid var(--er-border-card);
            background: var(--er-surface);
            box-shadow: var(--ems-shadow-drawer);
        }

        .er-asset-backdrop[hidden],
        .er-asset-drawer[hidden] {
            display: none;
        }

        html.has-er-asset-drawer {
            overflow: hidden;
        }

        .er-asset-head {
            padding: 13px 15px;
            border-bottom: 1px solid var(--er-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .er-asset-head h3 {
            margin: 0;
            color: var(--er-text-deep);
            font-size: 16px;
            font-weight: 600;
        }

        .er-asset-head p {
            margin: 3px 0 0;
            color: var(--er-muted);
            font-size: 11px;
        }

        .er-asset-drawer > form {
            min-height: 0;
            overflow: hidden;
            display: grid;
            grid-template-rows: minmax(0, 1fr) auto;
        }

        .er-asset-body {
            min-height: 0;
            overflow-y: auto;
            overscroll-behavior: contain;
            padding: 15px;
            display: grid;
            align-content: start;
            gap: 10px;
        }

        .er-asset-foot {
            padding: 12px 15px;
            border-top: 1px solid var(--er-border);
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }

        .er-form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }
        .er-asset-body .er-form-grid,
        [data-er-manage-body] .er-form-grid {
            border: 1px solid var(--er-border);
            border-radius: 8px;
            padding: 16px;
            background: var(--er-surface);
        }

        .er-form-field {
            min-width: 0;
            display: grid;
            gap: 5px;
        }

        .er-form-field.is-full {
            grid-column: 1 / -1;
        }

        .er-form-field label {
            display: block;
            margin-bottom: 6px;
            color: var(--er-text);
            font-size: 12px;
            font-weight: 600;
        }

        .er-input,
        .er-select {
            width: 100%;
            min-height: 39px;
            padding: 8px 11px;
            border: 1px solid var(--er-border-control);
            border-radius: 6px;
            background: var(--er-surface);
            color: var(--er-text);
            font: inherit;
            font-size: 12.5px;
        }

        .er-input:focus-visible,
        .er-select:focus-visible {
            outline: none;
            border-color: var(--er-primary);
            box-shadow: var(--er-shadow-focus);
        }

        .er-form-note {
            padding: 9px 10px;
            border: 1px solid var(--er-border);
            border-radius: 6px;
            background: var(--er-surface-soft);
            color: var(--er-muted);
            font-size: 11px;
            line-height: 1.45;
        }

        .er-attendance {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 14px;
            align-items: center;
            padding: 13px;
            margin-bottom: 12px;
            border: 1px solid var(--er-border);
            border-radius: 8px;
            background: var(--er-surface-soft);
        }

        .er-attendance-title {
            display: flex;
            align-items: center;
            gap: 7px;
            color: var(--er-text-deep);
            font-size: 12.5px;
            font-weight: 600;
        }

        .er-attendance-title svg {
            width: 15px;
            height: 15px;
        }

        .er-attendance-copy {
            margin-top: 3px;
            color: var(--er-muted);
            font-size: 11.5px;
            line-height: 1.45;
        }

        .er-attendance-meta {
            margin-top: 8px;
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .er-attendance-times {
            margin-top: 9px;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 7px;
        }

        .er-attendance-time {
            padding: 8px 9px;
            border: 1px solid var(--er-border);
            border-radius: 6px;
            background: var(--er-surface);
        }

        .er-attendance-time span {
            display: block;
            color: var(--er-muted);
            font-size: 10.5px;
        }

        .er-attendance-time strong {
            display: block;
            margin-top: 3px;
            color: var(--er-text-deep);
            font-size: 12px;
            font-weight: 600;
        }

        .er-attendance-action {
            min-width: 145px;
        }

        .er-attendance-backdrop {
            position: fixed;
            inset: 0;
            z-index: 9997;
            background: var(--ems-overlay);
        }

        .er-attendance-dialog {
            position: fixed;
            top: 50%;
            left: 50%;
            z-index: 9998;
            transform: translate(-50%, -50%);
            width: min(440px, calc(100vw - 32px));
            max-height: calc(100vh - 48px);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            border: 1px solid var(--er-border-card);
            border-radius: 14px;
            background: var(--er-surface);
            box-shadow: var(--ems-shadow-drawer);
        }

        .er-attendance-backdrop[hidden],
        .er-attendance-dialog[hidden] {
            display: none;
        }

        html.has-er-attendance-dialog {
            overflow: hidden;
        }

        .er-attendance-dialog-head,
        .er-attendance-dialog-foot {
            padding: 12px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            border-bottom: 1px solid var(--er-border);
        }

        .er-attendance-dialog-foot {
            border-top: 1px solid var(--er-border);
            border-bottom: 0;
            justify-content: flex-end;
        }

        .er-attendance-dialog-head h3 {
            margin: 0;
            color: var(--er-text-deep);
            font-size: 15px;
            font-weight: 600;
        }

        .er-attendance-dialog-body {
            min-height: 0;
            overflow-y: auto;
            overscroll-behavior: contain;
            padding: 13px 14px;
        }

        .er-proof-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 9px;
        }
        .er-proof[data-er-location-proof][hidden] { display: none !important; }

        .er-proof {
            min-width: 0;
            padding: 11px;
            border: 1px solid var(--er-border);
            border-radius: 8px;
            background: var(--er-surface-soft);
        }

        .er-proof strong {
            display: block;
            color: var(--er-text-deep);
            font-size: 12px;
            font-weight: 600;
        }

        .er-proof p {
            margin: 4px 0 8px;
            color: var(--er-muted);
            font-size: 11px;
            line-height: 1.4;
        }

        .er-proof-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
            margin-top: 8px;
        }

        .er-camera,
        .er-photo-preview {
            width: 100%;
            aspect-ratio: 4 / 3;
            object-fit: cover;
            border: 1px solid var(--er-border);
            border-radius: 8px;
            background: var(--er-control);
        }

        .er-proof-state {
            margin-top: 7px;
            color: var(--er-muted);
            font-size: 11px;
            line-height: 1.35;
        }

        .er-proof-state.is-ready {
            color: var(--er-success);
        }

        .er-proof-state.is-error {
            color: var(--er-danger);
        }

        .er-attendance-error {
            margin-top: 10px;
            padding: 9px 10px;
            border: 1px solid var(--ems-red-border);
            border-radius: 6px;
            background: var(--ems-red-soft);
            color: var(--er-danger);
            font-size: 11.5px;
            line-height: 1.45;
        }

        @media (max-width: 900px) {
            .er-grid {
                grid-template-columns: 1fr;
            }

            .er-card.is-full {
                grid-column: auto;
            }

            .er-summary-strip {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .er-completion-steps {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .er-attendance {
                grid-template-columns: 1fr;
            }

            .er-attendance-action {
                width: 100%;
            }
        }

        @media (max-width: 640px) {
            .er-hero {
                flex-direction: column;
                align-items: stretch;
                min-height: 0;
                padding: 16px;
            }

            .er-hero-copy,
            .er-person {
                align-items: flex-start;
            }

            .er-person-copy h1,
            .er-person-copy h2 {
                font-size: 22px;
            }

            .er-hero-actions {
                width: 100%;
                justify-content: stretch;
            }

            .er-hero-actions .er-btn {
                flex: 1 1 140px;
                width: auto;
            }

            .er-fields,
            .er-summary-strip,
            .er-attendance-times,
            .er-proof-grid,
            .er-bank-summary,
            .er-form-grid,
            .er-identity-form,
            .er-completion-steps {
                grid-template-columns: 1fr;
            }

            .er-form-field.is-full {
                grid-column: auto;
            }

            .er-tab-actions,
            .er-bank-card,
            .er-doc-row {
                grid-template-columns: 1fr;
            }

            .er-tab-actions {
                flex-direction: column;
            }

            .er-field:nth-child(odd) {
                border-right: 0;
            }

            .er-list-row {
                grid-template-columns: 1fr;
            }
        }

        .er-setup-overview { padding: 0; overflow: hidden; }
        .er-setup-overview .er-overview-title { margin: 0; padding: 14px 16px; border-bottom: 1px solid var(--er-border); align-items: center; }
        .er-setup-overview .er-overview-title strong { font-size: 18px; }
        .er-setup-overview .er-icl-metrics { padding: 12px; }
        .er-icl-metrics {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
        }
        .er-icl-metric {
            min-height: 78px;
            padding: 12px 14px;
            border: 1px solid var(--er-border);
            border-radius: 8px;
            background: var(--er-surface);
            color: var(--er-text);
            font: inherit;
            text-align: left;
            cursor: pointer;
            display: grid;
            grid-template-columns: 40px minmax(0, 1fr);
            gap: 10px;
            align-items: center;
        }
        .er-icl-metric:hover { border-color: var(--er-primary); }
        .er-icl-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: grid;
            place-items: center;
            background: var(--er-primary-soft);
            color: var(--er-primary);
        }
        .er-icl-icon svg { width: 18px; height: 18px; }
        .er-icl-icon.is-ready { background: var(--ems-green-soft); color: var(--er-success); }
        .er-icl-icon.is-missing { background: var(--ems-orange-soft); color: var(--er-warning); }
        .er-icl-icon.is-review { background: var(--ems-blue-soft); color: var(--er-info); }
        .er-icl-copy { min-width: 0; display: block; }
        .er-icl-copy span { display: block; color: var(--er-muted); font-size: 11px; }
        .er-icl-copy strong { display: block; margin-top: 2px; font-size: 16px; line-height: 1.1; color: var(--er-text-deep); }
        .er-icl-copy small { display: block; margin-top: 4px; color: var(--er-muted); font-size: 10px; line-height: 1.3; }
        .er-overview-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) minmax(280px, .85fr) minmax(220px, .7fr);
            gap: 12px;
            margin-bottom: 12px;
        }

        .er-overview-card,
        .er-insight-card,
        .er-insight-module,
        .er-open-item {
            border: 1px solid var(--er-border);
            border-radius: 8px;
            background: var(--er-surface);
            min-width: 0;
        }

        .er-overview-card {
            padding: 13px;
        }

        .er-overview-title,
        .er-insight-title {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 11px;
        }

        .er-overview-title strong,
        .er-insight-title strong {
            color: var(--er-text-deep);
            font-size: 13px;
            font-weight: 600;
        }

        .er-overview-title span,
        .er-insight-title span {
            display: block;
            margin-top: 3px;
            color: var(--er-muted);
            font-size: 11px;
            line-height: 1.4;
        }

        .er-snapshot-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0;
            border: 1px solid var(--er-border);
            border-radius: 8px;
            overflow: hidden;
        }
        .er-snapshot-item {
            padding: 10px 12px;
            border-right: 1px solid var(--er-border);
            border-bottom: 1px solid var(--er-border);
        }
        .er-snapshot-item:nth-child(2n) { border-right: 0; }

        .er-snapshot-item span,
        .er-person-role span,
        .er-insight-kpi span,
        .er-metric span {
            display: block;
            color: var(--er-muted);
            font-size: 10.5px;
            font-weight: 500;
        }

        .er-snapshot-item strong,
        .er-person-role strong,
        .er-insight-kpi strong,
        .er-metric strong {
            display: block;
            margin-top: 3px;
            color: var(--er-text-deep);
            font-size: 12.5px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .er-people-list {
            display: grid;
            gap: 8px;
        }

        .er-person-role {
            display: grid;
            grid-template-columns: 32px minmax(0, 1fr);
            align-items: center;
            gap: 9px;
            padding: 8px;
            border: 1px solid var(--er-border);
            border-radius: 6px;
            background: var(--er-surface-soft);
        }

        .er-mini-avatar {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--er-primary-soft);
            color: var(--er-primary);
            font-size: 11px;
            font-weight: 600;
        }

        .er-completion.is-compact {
            margin: 0;
            border: 0;
            padding: 0;
            background: transparent;
        }

        .er-completion.is-compact .er-completion-head {
            margin-bottom: 9px;
        }

        .er-completion.is-compact .er-completion-steps {
            grid-template-columns: 1fr;
            gap: 6px;
            margin-top: 10px;
        }

        .er-completion.is-compact .er-completion-step {
            min-height: 0;
            padding: 7px 8px;
            cursor: pointer;
        }

        .er-completion.is-compact .er-completion-step:hover {
            background: var(--er-control-hover);
        }

        .er-module-strip {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 12px;
        }

        .er-module-card {
            min-width: 0;
            padding: 11px;
            border: 1px solid var(--er-border);
            border-radius: 8px;
            background: var(--er-surface);
            color: var(--er-text);
            font: inherit;
            text-align: left;
            cursor: pointer;
            transition: border-color .15s ease, background .15s ease;
        }

        .er-module-card:hover {
            border-color: var(--er-primary);
            background: var(--er-surface-soft);
        }

        .er-module-card-head {
            display: flex;
            align-items: center;
            gap: 7px;
            color: var(--er-muted);
            font-size: 10.5px;
            font-weight: 500;
        }

        .er-module-card-head svg {
            width: 14px;
            height: 14px;
            color: var(--er-primary);
        }

        .er-module-card strong {
            display: block;
            margin-top: 8px;
            color: var(--er-text-deep);
            font-size: 18px;
            font-weight: 600;
            line-height: 1;
        }

        .er-module-card small {
            display: block;
            margin-top: 5px;
            color: var(--er-muted);
            font-size: 10.5px;
            line-height: 1.35;
        }

        .er-insight-modules {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 12px;
        }

        .er-insight-module {
            padding: 12px;
            display: grid;
            gap: 7px;
            color: var(--er-text);
            font: inherit;
            text-align: left;
            cursor: pointer;
        }

        .er-insight-module:hover {
            border-color: var(--er-primary);
            background: var(--er-surface-soft);
        }

        .er-insight-module-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .er-insight-module-top > span {
            color: var(--er-muted);
            font-size: 11px;
            font-weight: 500;
        }

        .er-insight-module-top svg {
            width: 15px;
            height: 15px;
            color: var(--er-primary);
        }

        .er-insight-module strong {
            color: var(--er-text-deep);
            font-size: 19px;
            font-weight: 600;
        }

        .er-insight-module small {
            color: var(--er-muted);
            font-size: 10.5px;
        }

        .er-insights-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .er-insight-card {
            overflow: hidden;
        }

        .er-insight-card-head {
            padding: 11px 12px;
            border-bottom: 1px solid var(--er-border);
            background: var(--er-surface-soft);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .er-insight-card-head strong {
            color: var(--er-text-deep);
            font-size: 12.5px;
            font-weight: 600;
        }

        .er-insight-card-body {
            padding: 12px;
        }

        .er-metric-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
        }

        .er-metric {
            padding: 9px;
            border: 1px solid var(--er-border);
            border-radius: 6px;
            background: var(--er-surface-soft);
        }

        .er-insight-progress {
            height: 7px;
            margin-top: 10px;
            overflow: hidden;
            border-radius: 999px;
            background: var(--er-surface-soft);
            border: 1px solid var(--er-border);
        }

        .er-insight-progress > span {
            display: block;
            height: 100%;
            width: var(--er-value, 0%);
            background: var(--er-primary);
            border-radius: inherit;
        }

        .er-open-items {
            display: grid;
            gap: 7px;
        }

        .er-open-item {
            padding: 9px 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .er-open-item-copy {
            min-width: 0;
        }

        .er-open-item-copy strong {
            display: block;
            color: var(--er-text-deep);
            font-size: 11.5px;
            font-weight: 600;
        }

        .er-open-item-copy span {
            display: block;
            margin-top: 2px;
            color: var(--er-muted);
            font-size: 10.5px;
        }

        .er-link-btn {
            min-height: 30px;
            padding: 6px 9px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            text-decoration: none;
            border: 1px solid var(--er-border-control);
            border-radius: 6px;
            background: var(--er-control);
            color: var(--er-text);
            font: inherit;
            font-size: 11px;
            font-weight: 500;
            cursor: pointer;
            white-space: nowrap;
        }

        .er-link-btn:hover {
            border-color: var(--er-primary);
            background: var(--er-control-hover);
        }

        .er-payslip-actions {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .er-payslip-list {
            max-height: 320px;
            overflow: auto;
        }

        .er-payslip-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }

        .er-payslip-table th,
        .er-payslip-table td {
            padding: 8px 10px;
            border-bottom: 1px solid var(--er-line, var(--ems-border-light));
            text-align: left;
            white-space: nowrap;
        }

        .er-payslip-table th {
            color: var(--er-muted);
            font-size: 11px;
            font-weight: 600;
        }

        .er-payslip-table td.num,
        .er-payslip-table th.num {
            text-align: right;
            font-variant-numeric: tabular-nums;
        }

        .er-card-note {
            margin: 10px 0 0;
            color: var(--er-muted);
            font-size: 10.5px;
            line-height: 1.45;
        }

        .er-hero-actions .er-btn.is-primary {
            background: var(--er-primary);
            color: var(--ems-on-primary, var(--er-surface));
            border-color: var(--er-primary);
        }

        @media (max-width: 1180px) {
            .er-overview-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .er-overview-card:last-child {
                grid-column: 1 / -1;
            }

            .er-module-strip,
            .er-insight-modules {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 820px) {
            .er-overview-grid,
            .er-insights-grid {
                grid-template-columns: 1fr;
            }

            .er-overview-card:last-child {
                grid-column: auto;
            }

            .er-module-strip,
            .er-insight-modules,
            .er-metric-grid,
            .er-icl-metrics {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 560px) {
            .er-module-strip,
            .er-insight-modules,
            .er-metric-grid,
            .er-icl-metrics,
            .er-snapshot-grid {
                grid-template-columns: 1fr;
            }
            .er-snapshot-item,
            .er-snapshot-item:nth-child(2n) { border-right: 0; }
        }
        .er-relink-modal {
            position: fixed;
            inset: 0;
            z-index: 10050;
            display: grid;
            place-items: center;
            padding: 20px;
            background: rgba(15, 23, 42, .42);
            font-family: "Outfit", sans-serif;
        }
        .er-relink-modal[hidden] { display: none; }
        .er-relink-dialog {
            width: min(420px, 100%);
            background: var(--ems-surface, #fff);
            color: var(--ems-text, #0f172a);
            border: 1px solid var(--ems-border, #e2e8f0);
            border-radius: 8px;
            padding: 18px;
            box-shadow: 0 16px 40px rgba(15, 23, 42, .16);
        }
        .er-relink-dialog h3 { margin: 0 0 8px; font-size: 16px; }
        .er-relink-dialog p, .er-legacy-list { margin: 0; color: var(--ems-muted, #64748b); font-size: 13px; line-height: 1.45; }
        .er-legacy-list { margin-top: 10px; padding-left: 18px; }
        .er-relink-dialog.er-legacy-dialog { width: min(520px, 100%); }
        .er-relink-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px; }
        .er-btn.is-primary { background: var(--er-primary); color: var(--er-on-primary); border-color: transparent; }
        .er-btn:disabled { opacity: .72; cursor: progress; }
        .er-lifecycle-modal {
            position: fixed; left: 50%; top: 50%; transform: translate(-50%, -50%);
            width: min(440px, calc(100vw - 24px)); z-index: 92; background: var(--er-surface, var(--ems-surface));
            border: 1px solid var(--er-border, var(--ems-border-card)); border-radius: 10px;
            box-shadow: 0 18px 48px rgba(16,24,40,.18); padding: 18px; display: grid; gap: 10px;
        }
        .er-lifecycle-modal[hidden],
        .er-asset-backdrop[data-er-lifecycle-backdrop][hidden] {
            display: none !important;
        }
        .er-lifecycle-modal h3 { margin: 0; font-size: 18px; }
        .er-lifecycle-modal p { margin: 0; color: var(--er-muted, var(--ems-muted)); font-size: 13px; line-height: 1.45; }
        .er-lifecycle-meta { display: grid; gap: 4px; padding: 10px 12px; border-radius: 8px; background: var(--er-surface-soft, var(--ems-surface-soft)); border: 1px solid var(--er-border, var(--ems-border)); font-size: 12px; }
        .er-lifecycle-actions { display: flex; justify-content: flex-end; gap: 8px; flex-wrap: wrap; }
        .er-btn.is-danger { background: var(--ems-red); border-color: var(--ems-red); color: #fff; }
        html.hrms-phone-view .employee-record-v1 .er-lifecycle-modal {
            top: auto; bottom: 0; left: 0; right: 0; transform: none; width: 100%;
            border-radius: 14px 14px 0 0; padding: 16px 16px calc(16px + env(safe-area-inset-bottom, 0px));
        }
        html.hrms-phone-view .employee-record-v1 .er-lifecycle-actions .er-btn { flex: 1 1 0; min-height: 44px; }
    </style>

    <style>
        /* Employee record V2 — Overview, Employment, HR Summary, Activity and Company Documents.
           Same visual language as Exit Management V2 and Employee Relations V2: token-driven
           sections, bordered key/value grids, KPI tiles, status pills and timelines. The hero and
           tab navigation above are intentionally unchanged. */
        .employee-record-v1 {
            --erx-muted: var(--ems-text-muted, var(--ems-muted));
            --erx-soft: var(--ems-text-soft, var(--ems-text));
            --erx-line: var(--ems-border-light, var(--ems-border));
        }
        .employee-record-v1 .erx-stack { display: grid; gap: 14px; min-width: 0; align-content: start; }
        .employee-record-v1 .erx-stack > *,
        .employee-record-v1 .erx-col > * { min-width: 0; }

        /* Sections */
        .employee-record-v1 .erx-section {
            background: var(--ems-surface);
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            box-shadow: var(--ems-shadow-card);
            min-width: 0;
            overflow: hidden;
        }
        .employee-record-v1 .erx-section-head {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            border-bottom: 1px solid var(--erx-line);
        }
        .employee-record-v1 .erx-section-title { flex: 1 1 auto; min-width: 0; }
        .employee-record-v1 .erx-section-title h3 { margin: 0; font-size: 15px; font-weight: 600; line-height: 1.3; color: var(--ems-text); }
        .employee-record-v1 .erx-section-title p { margin: 2px 0 0; font-size: 12px; line-height: 1.4; color: var(--erx-muted); }
        .employee-record-v1 .erx-section-head > .er-btn,
        .employee-record-v1 .erx-section-head > .erx-pill { flex: 0 0 auto; }
        .employee-record-v1 .erx-section-body { padding: 14px; min-width: 0; }
        .employee-record-v1 .erx-section-body.is-flush { padding: 0; }

        /* Icon tile */
        .employee-record-v1 .erx-tile {
            flex: 0 0 36px;
            width: 36px;
            height: 36px;
            display: inline-grid;
            place-items: center;
            border-radius: 8px;
            background: var(--ems-purple-soft);
            color: var(--ems-purple);
        }
        .employee-record-v1 .erx-tile svg { width: 18px; height: 18px; }
        .employee-record-v1 .erx-tile.is-blue { background: var(--ems-blue-soft); color: var(--ems-blue); }
        .employee-record-v1 .erx-tile.is-green { background: var(--ems-green-soft); color: var(--ems-green); }
        .employee-record-v1 .erx-tile.is-orange { background: var(--ems-orange-soft); color: var(--ems-orange); }
        .employee-record-v1 .erx-tile.is-red { background: var(--ems-red-soft); color: var(--ems-red); }
        .employee-record-v1 .erx-tile.is-purple { background: var(--ems-purple-soft); color: var(--ems-purple); }

        /* Key / value grid */
        .employee-record-v1 .erx-kv-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            border: 1px solid var(--erx-line);
            border-radius: 8px;
            overflow: hidden;
            background: var(--ems-surface);
        }
        .employee-record-v1 .erx-kv {
            min-width: 0;
            padding: 10px 12px;
            border-right: 1px solid var(--erx-line);
            border-bottom: 1px solid var(--erx-line);
        }
        .employee-record-v1 .erx-kv:nth-child(2n) { border-right: 0; }
        .employee-record-v1 .erx-kv:nth-last-child(-n+2) { border-bottom: 0; }
        .employee-record-v1 .erx-kv:nth-last-child(2):nth-child(even) { border-bottom: 1px solid var(--erx-line); }
        .employee-record-v1 .erx-kv:last-child:nth-child(odd) { grid-column: 1 / -1; border-right: 0; }
        .employee-record-v1 .erx-kv.is-wide { grid-column: 1 / -1; border-right: 0; }
        .employee-record-v1 .erx-kv span { display: block; font-size: 11px; font-weight: 500; letter-spacing: .03em; color: var(--erx-muted); }
        .employee-record-v1 .erx-kv strong { display: block; margin-top: 3px; font-size: 13px; font-weight: 600; line-height: 1.4; color: var(--ems-text); overflow-wrap: anywhere; }
        .employee-record-v1 .erx-kv strong .erx-pill { margin-top: 1px; }
        .employee-record-v1 .erx-subhead {
            margin: 18px 0 8px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: var(--erx-muted);
        }
        .employee-record-v1 .erx-subhead:first-child { margin-top: 0; }
        .employee-record-v1 .erx-note { margin: 12px 0 0; font-size: 12px; line-height: 1.5; color: var(--erx-muted); }
        .employee-record-v1 .erx-note:first-child { margin-top: 0; }

        /* Status pills */
        .employee-record-v1 .erx-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            min-height: 22px;
            padding: 2px 8px;
            border-radius: 5px;
            border: 1px solid var(--ems-border);
            background: var(--ems-surface-soft);
            color: var(--erx-soft);
            font-size: 11px;
            font-weight: 600;
            line-height: 1.3;
            white-space: nowrap;
        }
        .employee-record-v1 .erx-pill.is-success { background: var(--ems-green-soft); border-color: transparent; color: var(--ems-green); }
        .employee-record-v1 .erx-pill.is-warning { background: var(--ems-orange-soft); border-color: transparent; color: var(--ems-orange); }
        .employee-record-v1 .erx-pill.is-danger { background: var(--ems-red-soft); border-color: transparent; color: var(--ems-red); }
        .employee-record-v1 .erx-pill.is-info { background: var(--ems-blue-soft); border-color: transparent; color: var(--ems-blue); }

        /* KPI tiles */
        .employee-record-v1 .erx-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 12px; }
        .employee-record-v1 .erx-kpi,
        .employee-record-v1 .erx-tile-card {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
            padding: 14px;
            text-align: left;
            font: inherit;
            color: var(--ems-text);
            background: var(--ems-surface);
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            box-shadow: var(--ems-shadow-card);
            cursor: pointer;
        }
        .employee-record-v1 .erx-kpi:hover,
        .employee-record-v1 .erx-tile-card:hover { background: var(--ems-surface-soft); border-color: var(--ems-border-control); }
        .employee-record-v1 .erx-kpi:focus-visible,
        .employee-record-v1 .erx-tile-card:focus-visible,
        .employee-record-v1 .erx-check:focus-visible { outline: 2px solid var(--ems-blue); outline-offset: 2px; }
        .employee-record-v1 .erx-kpi-copy,
        .employee-record-v1 .erx-tile-copy { display: grid; gap: 2px; min-width: 0; }
        .employee-record-v1 .erx-kpi-copy small,
        .employee-record-v1 .erx-tile-copy small { font-size: 12px; color: var(--erx-muted); }
        .employee-record-v1 .erx-kpi-copy strong { font-size: 22px; font-weight: 600; line-height: 1.2; color: var(--ems-text); overflow-wrap: anywhere; }
        .employee-record-v1 .erx-tile-copy strong { font-size: 16px; font-weight: 600; line-height: 1.2; color: var(--ems-text); }
        .employee-record-v1 .erx-kpi-copy em,
        .employee-record-v1 .erx-tile-copy em { font-style: normal; font-size: 11px; line-height: 1.35; color: var(--erx-muted); overflow-wrap: anywhere; }
        .employee-record-v1 .erx-tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
        .employee-record-v1 .erx-tiles .erx-tile-card { box-shadow: none; }

        /* Layout */
        .employee-record-v1 .erx-grid { display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(300px, .8fr); gap: 14px; align-items: start; }
        .employee-record-v1 .erx-grid.is-even { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .employee-record-v1 .erx-grid.is-single { grid-template-columns: minmax(0, 1fr); }
        .employee-record-v1 .erx-grid.is-paired { align-items: stretch; }
        .employee-record-v1 .erx-grid.is-paired > .erx-col { display: contents; }
        .employee-record-v1 .erx-grid.is-paired .erx-section { display: flex; flex-direction: column; height: 100%; }
        .employee-record-v1 .erx-grid.is-paired .erx-section > .erx-section-body { flex: 1 1 auto; }
        .employee-record-v1 .erx-grid.is-paired.is-even > .erx-section:last-child:nth-child(odd) { grid-column: 1 / -1; }
        .employee-record-v1 .erx-col { display: grid; gap: 14px; min-width: 0; align-content: start; }

        /* Self-attendance banner */
        .employee-record-v1 .erx-banner {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            background: var(--ems-surface);
            border: 1px solid var(--ems-border-card);
            border-left: 3px solid var(--ems-green);
            border-radius: 8px;
            box-shadow: var(--ems-shadow-card);
        }
        .employee-record-v1 .erx-banner[hidden] { display: none !important; }
        .employee-record-v1 .erx-banner-copy { flex: 1 1 auto; min-width: 0; display: grid; gap: 2px; }
        .employee-record-v1 .erx-banner-copy strong { font-size: 14px; font-weight: 600; color: var(--ems-text); }
        .employee-record-v1 .erx-banner-copy span { font-size: 12px; line-height: 1.4; color: var(--erx-muted); }
        .employee-record-v1 .erx-banner > .er-btn { flex: 0 0 auto; }

        /* People */
        .employee-record-v1 .erx-people { display: grid; gap: 10px; }
        .employee-record-v1 .erx-person {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 12px;
            min-width: 0;
            border: 1px solid var(--erx-line);
            border-radius: 8px;
            background: var(--ems-surface);
        }
        .employee-record-v1 .erx-person > div { min-width: 0; }
        .employee-record-v1 .erx-avatar {
            width: 36px;
            height: 36px;
            flex: 0 0 36px;
            display: grid;
            place-items: center;
            border-radius: 8px;
            border: 1px solid var(--ems-border);
            background: var(--ems-primary-soft);
            color: var(--ems-text);
            font-size: 12px;
            font-weight: 600;
        }
        .employee-record-v1 .erx-person.is-empty .erx-avatar { background: var(--ems-surface-soft); color: var(--erx-muted); }
        .employee-record-v1 .erx-person small { display: block; font-size: 11px; color: var(--erx-muted); }
        .employee-record-v1 .erx-person strong { display: block; margin-top: 2px; font-size: 13px; font-weight: 600; color: var(--ems-text); overflow-wrap: anywhere; }
        .employee-record-v1 .erx-person.is-empty strong { font-weight: 500; color: var(--erx-muted); }

        /* Progress + checklist */
        .employee-record-v1 .erx-progress { height: 6px; margin-bottom: 12px; overflow: hidden; border-radius: 999px; background: var(--ems-border-light, var(--ems-border)); }
        .employee-record-v1 .erx-progress > span { display: block; width: var(--erx-progress, 0%); height: 100%; border-radius: inherit; background: var(--ems-primary); }
        .employee-record-v1 .erx-checklist { display: grid; border: 1px solid var(--erx-line); border-radius: 8px; overflow: hidden; }
        .employee-record-v1 .erx-check {
            display: flex;
            align-items: center;
            gap: 10px;
            width: 100%;
            min-height: 42px;
            padding: 9px 12px;
            border: 0;
            border-bottom: 1px solid var(--erx-line);
            background: var(--ems-surface);
            color: var(--ems-text);
            font: inherit;
            font-size: 13px;
            text-align: left;
        }
        .employee-record-v1 .erx-check:last-child { border-bottom: 0; }
        .employee-record-v1 button.erx-check { cursor: pointer; }
        .employee-record-v1 button.erx-check:hover { background: var(--ems-surface-soft); }
        .employee-record-v1 .erx-check > span { flex: 1 1 auto; min-width: 0; }
        .employee-record-v1 .erx-check svg { width: 16px; height: 16px; flex: 0 0 16px; color: var(--erx-muted); }
        .employee-record-v1 .erx-check.is-done > svg:first-child { color: var(--ems-green); }
        .employee-record-v1 .erx-check.is-restricted { color: var(--erx-muted); }
        .employee-record-v1 .erx-check .erx-check-go { opacity: .6; }

        /* Action rows */
        .employee-record-v1 .erx-rows { display: grid; }
        .employee-record-v1 .erx-rows.is-bordered { margin-top: 0; border: 1px solid var(--erx-line); border-radius: 8px; overflow: hidden; }
        .employee-record-v1 .erx-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 11px 14px;
            border-bottom: 1px solid var(--erx-line);
            min-width: 0;
        }
        .employee-record-v1 .erx-row:last-child { border-bottom: 0; }
        .employee-record-v1 .erx-row-copy { min-width: 0; }
        .employee-record-v1 .erx-row-copy strong { display: block; font-size: 13px; font-weight: 600; color: var(--ems-text); overflow-wrap: anywhere; }
        .employee-record-v1 .erx-row-copy small { display: block; margin-top: 2px; font-size: 12px; line-height: 1.4; color: var(--erx-muted); }

        /* Lifecycle stage strip */
        .employee-record-v1 .erx-stage {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            background: var(--ems-surface-soft);
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            box-shadow: var(--ems-shadow-card);
            overflow: hidden;
        }
        .employee-record-v1 .erx-stage > span {
            min-width: 0;
            padding: 11px 14px;
            border-left: 1px solid var(--ems-border);
            display: grid;
            grid-template-columns: 28px minmax(0, 1fr);
            column-gap: 10px;
            align-items: center;
        }
        .employee-record-v1 .erx-stage > span:first-child { border-left: 0; }
        .employee-record-v1 .erx-stage b {
            grid-row: 1 / span 2;
            width: 28px;
            height: 28px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            border: 1px solid var(--ems-border-control);
            background: var(--ems-surface);
            color: var(--erx-muted);
        }
        .employee-record-v1 .erx-stage b svg { width: 14px; height: 14px; }
        .employee-record-v1 .erx-stage em { font-style: normal; font-size: 13px; font-weight: 600; color: var(--ems-text); }
        .employee-record-v1 .erx-stage small { font-size: 11px; color: var(--erx-muted); overflow-wrap: anywhere; }
        .employee-record-v1 .erx-stage .is-current b { background: var(--ems-primary); border-color: var(--ems-primary); color: var(--ems-on-primary); }
        .employee-record-v1 .erx-stage .is-done b { background: var(--ems-green-soft); border-color: transparent; color: var(--ems-green); }
        .employee-record-v1 .erx-stage .is-exit b { background: var(--ems-orange-soft); border-color: transparent; color: var(--ems-orange); }

        /* Timeline */
        .employee-record-v1 .erx-timeline { list-style: none; margin: 0; padding: 0; display: grid; }
        .employee-record-v1 .erx-timeline-item {
            position: relative;
            display: grid;
            grid-template-columns: 14px minmax(0, 1fr) auto;
            gap: 12px;
            align-items: start;
            padding: 0 0 16px;
        }
        .employee-record-v1 .erx-timeline-item::before { content: ""; position: absolute; left: 6px; top: 16px; bottom: 0; width: 1px; background: var(--erx-line); }
        .employee-record-v1 .erx-timeline-item:last-child { padding-bottom: 0; }
        .employee-record-v1 .erx-timeline-item:last-child::before { display: none; }
        .employee-record-v1 .erx-timeline-dot { width: 13px; height: 13px; margin-top: 2px; border-radius: 50%; border: 3px solid var(--ems-primary); background: var(--ems-surface); }
        .employee-record-v1 .erx-timeline-copy { min-width: 0; }
        .employee-record-v1 .erx-timeline-copy strong { display: block; font-size: 13px; font-weight: 600; color: var(--ems-text); overflow-wrap: anywhere; }
        .employee-record-v1 .erx-timeline-copy small { display: block; margin-top: 2px; font-size: 12px; color: var(--erx-muted); }

        /* Empty state */
        .employee-record-v1 .erx-empty { display: grid; justify-items: center; gap: 4px; padding: 26px 14px; text-align: center; color: var(--erx-muted); font-size: 12px; line-height: 1.5; }
        .employee-record-v1 .erx-empty svg { width: 24px; height: 24px; margin-bottom: 4px; }
        .employee-record-v1 .erx-empty strong { font-size: 14px; font-weight: 600; color: var(--ems-text); }

        /* Payslip register inside a section */
        .employee-record-v1 .erx-section .er-payslip-list { margin: 0; border: 0; border-radius: 0; }
        .employee-record-v1 .erx-section .er-payslip-table th {
            padding: 10px 12px;
            background: var(--ems-surface-soft);
            border-bottom: 1px solid var(--ems-border);
            color: var(--erx-muted);
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .04em;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .employee-record-v1 .erx-section .er-payslip-table td { padding: 11px 12px; border-bottom: 1px solid var(--erx-line); font-size: 13px; color: var(--ems-text); }
        .employee-record-v1 .erx-section .er-payslip-table tbody tr:last-child td { border-bottom: 0; }
        .employee-record-v1 .erx-section .er-payslip-table tbody tr:hover { background: var(--ems-surface-soft); }

        /* Company documents */
        .employee-record-v1 .erx-toolbar { display: grid; grid-template-columns: minmax(180px, 1.6fr) minmax(140px, .7fr); gap: 8px; padding: 12px 14px; border-bottom: 1px solid var(--erx-line); }
        .employee-record-v1 .erx-toolbar .er-input { width: 100%; min-width: 0; min-height: 38px; border-radius: 6px; }
        .employee-record-v1 .erx-doc-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 14px;
            border-bottom: 1px solid var(--erx-line);
            cursor: pointer;
        }
        .employee-record-v1 .erx-doc-row:last-child { border-bottom: 0; }
        .employee-record-v1 .erx-doc-row:hover { background: var(--ems-surface-soft); }
        .employee-record-v1 .erx-doc-main { min-width: 0; display: flex; align-items: center; gap: 12px; }
        .employee-record-v1 .erx-doc-main h4 { margin: 0; font-size: 13px; font-weight: 600; color: var(--ems-text); overflow-wrap: anywhere; }
        .employee-record-v1 .erx-doc-main p { margin: 2px 0 6px; font-size: 12px; color: var(--erx-muted); }
        .employee-record-v1 .erx-detail { border: 1px solid var(--ems-border-card); border-radius: 8px; background: var(--ems-surface); box-shadow: var(--ems-shadow-card); overflow: hidden; }
        .employee-record-v1 .erx-detail[hidden] { display: none !important; }
        .employee-record-v1 .erx-detail-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding: 12px 14px; border-bottom: 1px solid var(--erx-line); }
        .employee-record-v1 .erx-detail-head h4 { margin: 0; font-size: 15px; font-weight: 600; color: var(--ems-text); }
        .employee-record-v1 .erx-detail-head p { margin: 2px 0 0; font-size: 12px; color: var(--erx-muted); }
        .employee-record-v1 .erx-detail-body { padding: 14px; display: grid; gap: 12px; }
        .employee-record-v1 .erx-detail-body p { margin: 0; font-size: 13px; line-height: 1.55; color: var(--erx-soft); }
        .employee-record-v1 .erx-detail-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .employee-record-v1 .erx-callout { display: flex; align-items: flex-start; gap: 10px; padding: 10px 12px; border: 1px solid var(--ems-border); border-radius: 8px; background: var(--ems-surface-soft); color: var(--erx-soft); font-size: 12px; line-height: 1.5; }
        .employee-record-v1 .erx-callout[hidden] { display: none !important; }
        .employee-record-v1 .erx-callout.is-success { border-color: var(--ems-green); background: var(--ems-green-soft); color: var(--ems-text); }

        /* Remaining tabs (Employee Setup, Identity & Access, Attendance & Face): same card language. */
        .employee-record-v1 .er-card { border-color: var(--ems-border-card); box-shadow: var(--ems-shadow-card); }
        .employee-record-v1 .er-card-head { padding: 12px 14px; background: var(--ems-surface); border-bottom: 1px solid var(--erx-line); }
        .employee-record-v1 .er-card-head h3 { font-size: 15px; font-weight: 600; color: var(--ems-text); }
        .employee-record-v1 .er-card-head p { font-size: 12px; color: var(--erx-muted); }
        .employee-record-v1 .er-field { padding: 10px 14px; border-color: var(--erx-line); }
        .employee-record-v1 .er-field-label { font-size: 11px; font-weight: 500; letter-spacing: .03em; color: var(--erx-muted); }
        .employee-record-v1 .er-field-value { margin-top: 3px; font-size: 13px; font-weight: 600; color: var(--ems-text); }
        .employee-record-v1 .er-tab-actions h3 { font-size: 15px; font-weight: 600; color: var(--ems-text); }
        .employee-record-v1 .er-tab-actions p { font-size: 12px; color: var(--erx-muted); }
        .employee-record-v1 .er-setup-head { padding: 14px 16px; border-color: var(--ems-border-card); box-shadow: var(--ems-shadow-card); }
        .employee-record-v1 .er-setup-head h3 { font-size: 19px; font-weight: 600; }
        .employee-record-v1 .er-setup-card { border-color: var(--ems-border-card); box-shadow: var(--ems-shadow-card); overflow: hidden; }
        .employee-record-v1 .er-setup-toggle { padding: 12px 14px; }
        .employee-record-v1 .er-setup-card.is-open { border-color: var(--ems-border-control); }
        .employee-record-v1 .er-setup-body { padding: 4px 14px 14px; }
        .employee-record-v1 .er-icl-metric { border-color: var(--ems-border-card); box-shadow: var(--ems-shadow-card); }
        .employee-record-v1 .er-icl-metric:hover { background: var(--ems-surface-soft); border-color: var(--ems-border-control); }
        .employee-record-v1 .er-icl-icon { border-radius: 8px; }
        .employee-record-v1 .er-v2-page-intro { border-color: var(--ems-border-card); background: var(--ems-surface); box-shadow: var(--ems-shadow-card); }
        .employee-record-v1 .er-v2-page-mark { background: var(--ems-purple-soft); color: var(--ems-purple); }
        .employee-record-v1 .er-v2-eyebrow { color: var(--erx-muted); }
        .employee-record-v1 .er-v2-guided-panel { border-color: var(--ems-border-card); }
        .employee-record-v1 .er-chip { min-height: 22px; padding: 2px 8px; border-radius: 5px; font-size: 11px; font-weight: 600; }
        .employee-record-v1 .er-att-photo-card { border-color: var(--ems-border-card); box-shadow: var(--ems-shadow-card); }

        @media (max-width: 1100px) {
            .employee-record-v1 .erx-grid,
            .employee-record-v1 .erx-grid.is-even { grid-template-columns: minmax(0, 1fr); }
        }
        @media (max-width: 720px) {
            .employee-record-v1 .erx-stage { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .employee-record-v1 .erx-stage > span:nth-child(odd) { border-left: 0; }
            .employee-record-v1 .erx-stage > span:nth-child(n+3) { border-top: 1px solid var(--ems-border); }
            .employee-record-v1 .erx-kv-grid { grid-template-columns: minmax(0, 1fr); }
            .employee-record-v1 .erx-kv,
            .employee-record-v1 .erx-kv:nth-child(2n),
            .employee-record-v1 .erx-kv:nth-last-child(2):nth-child(even) { border-right: 0; border-bottom: 1px solid var(--erx-line); }
            .employee-record-v1 .erx-kv:last-child { border-bottom: 0; }
            .employee-record-v1 .erx-banner { flex-wrap: wrap; }
            .employee-record-v1 .erx-banner > .er-btn { width: 100%; min-height: 44px; }
            .employee-record-v1 .erx-section-head { flex-wrap: wrap; }
            .employee-record-v1 .erx-toolbar { grid-template-columns: minmax(0, 1fr); }
        }
        html.hrms-phone-view .employee-record-v1 .erx-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
        html.hrms-phone-view .employee-record-v1 .erx-kpi { padding: 10px; gap: 8px; }
        html.hrms-phone-view .employee-record-v1 .erx-kpi .erx-tile { flex-basis: 30px; width: 30px; height: 30px; }
        html.hrms-phone-view .employee-record-v1 .erx-kpi-copy strong { font-size: 18px; }
        html.hrms-phone-view .employee-record-v1 .erx-tiles { grid-template-columns: minmax(0, 1fr); }
        html.hrms-phone-view .employee-record-v1 .erx-section-head .er-btn,
        html.hrms-phone-view .employee-record-v1 .erx-row .er-btn,
        html.hrms-phone-view .employee-record-v1 .erx-detail-actions .er-btn { min-height: 44px; }
        html.hrms-phone-view .employee-record-v1 .erx-row { align-items: flex-start; flex-wrap: wrap; }
    </style>

    <?php if ($accessDenied || empty($employee)): ?>
        <article class="er-access">
            <span class="er-chip is-danger"><i data-lucide="shield-alert"></i>Access unavailable</span>
            <h2>Unable to open employee record</h2>
            <p><?php
                $adminFallbackName = trim((string) (($adminProfileFallback['name'] ?? '')));
                if ($accessMessage !== '') {
                    echo er1_esc($accessMessage);
                } elseif ($adminFallbackName !== '') {
                    echo er1_esc($adminFallbackName . ' is a company administrator profile, not an employee record. Open an employee from the directory.');
                } elseif ((int) ($selectedEmployeeId ?? 0) > 0) {
                    echo er1_esc('Employee ' . (int) $selectedEmployeeId . ' could not be reloaded for this company.');
                } else {
                    echo 'Employee record is unavailable.';
                }
            ?></p>
            <?php if ($canAccessDirectory): ?>
                <button type="button" class="er-btn" data-er-action="directory">
                    <i data-lucide="arrow-left"></i>
                    Back to Directory
                </button>
            <?php endif; ?>
        </article>
    <?php else: ?>
        <div class="er-shell">
            <header class="er-hero">
                <div class="er-hero-copy er-person">
                    <span class="er-avatar"><?= er1_esc(er1_initials($name)); ?></span>
                    <div class="er-person-copy">
                        <div class="er-kicker">Employees / Employee Record</div>
                        <h1><?= er1_esc($name); ?></h1>
                        <p>
                            <?= er1_esc(er1_value($employee['employee_code'] ?? '', 'No employee code')); ?>
                            · <?= er1_esc(er1_value($employee['designation_name'] ?? '', 'No designation')); ?>
                            · <?= er1_esc(er1_value($employee['department_name'] ?? '', 'No department')); ?>
                        </p>
                        <div class="er-chips">
                            <span class="er-chip <?= $status === 'active' ? 'is-success' : 'is-warning'; ?>">
                                <?= er1_esc(er1_label($status)); ?>
                            </span>
                            <span class="er-chip <?= $attendanceWorkModeKey === 'office' ? '' : 'is-info'; ?>">
                                <i data-lucide="map-pinned"></i><?= er1_esc($attendanceWorkModeLabel); ?>
                            </span>
                            <?php if ($canViewIdentityStatus): ?>
                                <?php if ($identityStatus === 'linked' || $identityStatus === 'verified'): ?>
                                    <span class="er-chip is-success"><i data-lucide="badge-check"></i>Identity Linked</span>
                                <?php else: ?>
                                    <span class="er-chip is-warning"><i data-lucide="link-2-off"></i>Identity <?= er1_esc(er1_label($identityStatus)); ?></span>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php if ($canViewAccess): ?>
                                <span class="er-chip <?= !empty($employee['can_login']) ? 'is-success' : 'is-danger'; ?>">
                                    <?= er1_esc(er1_label($accessStatus)); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="er-hero-actions">
                    <?php if ($canAccessDirectory): ?>
                        <button type="button" class="er-btn" data-er-action="directory">
                            <i data-lucide="arrow-left"></i>
                            Directory
                        </button>
                    <?php endif; ?>
                    <?php if ($canChangeEmployment): ?>
                        <button type="button" class="er-btn is-primary" data-er-manage-open="employment">
                            <i data-lucide="briefcase-business"></i>
                            Change Employment
                        </button>
                    <?php endif; ?>
                </div>
            </header>

            <article class="er-panel">
                <nav class="er-tabs" aria-label="Employee record sections">
                    <button type="button" class="er-tab is-active" data-er-tab="overview">
                        <i data-lucide="layout-dashboard"></i><?= $isOwnProfile ? 'My Overview' : 'Overview'; ?>
                    </button>
                    <button type="button" class="er-tab" data-er-tab="employment">
                        <i data-lucide="briefcase-business"></i><?= $isOwnProfile ? 'My Employment' : 'Employment'; ?>
                    </button>
                    <?php if ($showSelfAttendanceTab): ?>
                        <button type="button" class="er-tab" data-er-tab="self-attendance">
                            <i data-lucide="map-pin-check"></i>Self Attendance
                        </button>
                    <?php endif; ?>
                    <?php if ($showEmployeeSetupTab): ?>
                        <button type="button" class="er-tab" data-er-tab="setup">
                            <i data-lucide="list-checks"></i>Employee Setup
                        </button>
                    <?php endif; ?>
                    <?php if ($showIdentityAccessTab): ?>
                        <button type="button" class="er-tab" data-er-tab="identity">
                            <i data-lucide="shield-check"></i>Identity &amp; Access
                        </button>
                    <?php endif; ?>
                    <?php if ($canViewHrInsights): ?>
                        <button type="button" class="er-tab" data-er-tab="insights">
                            <i data-lucide="chart-no-axes-combined"></i><?= $isOwnProfile ? 'My HR Summary' : 'HR Insights'; ?>
                        </button>
                    <?php endif; ?>
                    <?php if (!empty($isOwnProfile)): ?>
                        <button type="button" class="er-tab" data-er-tab="company-docs">
                            <i data-lucide="file-text"></i>Company Documents
                        </button>
                    <?php endif; ?>
                    <?php if ($employeeId > 0 && !$isOwnProfile && ($canViewAttendanceInsight || $canEditBasic)): ?>
                        <button type="button" class="er-tab" data-er-tab="photo">
                            <i data-lucide="scan-face"></i>Attendance &amp; Face
                        </button>
                    <?php endif; ?>
                    <?php if ($canViewAudit): ?>
                        <button type="button" class="er-tab" data-er-tab="activity">
                            <i data-lucide="history"></i>Activity
                        </button>
                    <?php endif; ?>
                </nav>

                <?php if (!empty($isOwnProfile)): ?>
                    <nav class="er-mobile-hub" data-er-mobile-hub hidden aria-label="My Profile sections"></nav>
                    <div class="er-mobile-subhead" data-er-mobile-subhead hidden>
                        <button type="button" class="er-btn" data-er-mobile-back><i data-lucide="arrow-left"></i> My Profile</button>
                        <strong data-er-mobile-title>My Profile</strong>
                    </div>
                <?php endif; ?>
                <div class="er-phone-section-picker" data-er-phone-picker hidden>
                    <label for="er-phone-section">Profile section</label>
                    <select id="er-phone-section" class="er-select" data-er-phone-section aria-label="Profile section"></select>
                </div>
                <div class="er-panel-body">
                    <section class="er-tab-panel" data-er-panel="overview">
                        <div class="erx-stack">
                            <?php if ($showSelfAttendanceTab): ?>
                                <article class="erx-banner" data-sa-surface hidden>
                                    <span class="erx-tile is-green"><i data-lucide="map-pin-check"></i></span>
                                    <div class="erx-banner-copy">
                                        <strong>Self Attendance</strong>
                                        <span data-er-attendance-overview-note>Self attendance appears here only when today's attendance profile or an approved work-from-home request allows it.</span>
                                    </div>
                                    <button type="button" class="er-btn is-primary" data-er-tab-jump="self-attendance"><i data-lucide="map-pin-check"></i>Open Self Attendance</button>
                                </article>
                            <?php endif; ?>

                            <?php if ($showEmployeeSetupTab): ?>
                                <?php
                                    $setupIconMap = array(
                                        'documents' => 'files',
                                        'bank' => 'landmark',
                                        'statutory' => 'scale',
                                        'salary' => 'wallet-cards',
                                    );
                                ?>
                                <article class="erx-section">
                                    <header class="erx-section-head">
                                        <span class="erx-tile"><i data-lucide="list-checks"></i></span>
                                        <div class="erx-section-title">
                                            <h3>Employee Setup</h3>
                                            <p><?= (int) $setupReadyCount; ?> of <?= (int) $setupApplicableCount; ?> applicable sections ready. Open a section to continue.</p>
                                        </div>
                                        <button type="button" class="er-btn is-primary" data-er-open-setup="<?= er1_esc($setupNextKey !== '' ? $setupNextKey : 'documents'); ?>">Open Employee Setup</button>
                                    </header>
                                    <div class="erx-section-body">
                                        <div class="erx-tiles">
                                            <?php foreach ($setupSections as $setupSection): ?>
                                                <?php
                                                    $setupState = (string) ($setupSection['state'] ?? '');
                                                    $setupTone = $setupState === 'Ready' ? 'is-green' : ($setupState === 'Needs Review' ? 'is-blue' : ($setupState === 'Not Applicable' ? '' : 'is-orange'));
                                                ?>
                                                <button type="button" class="erx-tile-card" data-er-open-setup="<?= er1_esc($setupSection['key']); ?>">
                                                    <span class="erx-tile <?= er1_esc($setupTone); ?>"><i data-lucide="<?= er1_esc($setupIconMap[$setupSection['key']] ?? 'circle'); ?>"></i></span>
                                                    <span class="erx-tile-copy">
                                                        <small><?= er1_esc($setupSection['title']); ?></small>
                                                        <strong><?= er1_esc($setupState); ?></strong>
                                                        <em><?= er1_esc($setupSection['summary']); ?></em>
                                                    </span>
                                                </button>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </article>
                            <?php endif; ?>

                            <?php if ($canViewHrInsights): ?>
                                <div class="erx-kpis">
                                    <?php if ($canViewAttendanceInsight): ?>
                                        <?= erx_kpi('data-er-nav="monthly-attendance" data-param-employee-id="' . (int) $employeeId . '"', 'calendar-check-2', 'is-blue', 'Attendance', number_format($attendancePercent, 0) . '%', (string) ($attendance['present_days'] ?? '0') . ' present · ' . (string) ($attendance['late_days'] ?? '0') . ' late'); ?>
                                        <?= erx_kpi('data-er-nav="requests" data-param-employee-id="' . (int) $employeeId . '"', 'leaf', 'is-green', 'Leave balance', rtrim(rtrim(number_format($leaveBalance, 1), '0'), '.') . ' days', (int) ($leave['pending_requests'] ?? 0) . ' pending request(s)'); ?>
                                    <?php endif; ?>
                                    <?php if ($canViewAppraisalInsight): ?>
                                        <?= erx_kpi('data-er-nav="performance-team-' . (int) $employeeId . '"', 'chart-no-axes-combined', '', 'Last appraisal', $appraisalScore > 0 ? number_format($appraisalScore, 1) : '—', er1_value($appraisal['badge_label'] ?? '', 'No finalized appraisal')); ?>
                                    <?php endif; ?>
                                    <?php if ($canViewEmployeeRelationsInsight): ?>
                                        <?= erx_kpi('data-er-nav="employee-relations-v2" data-param-employee-id="' . (int) $employeeId . '"', 'shield-alert', 'is-red', 'Open ER cases', (string) (int) $activeErCases, $activeErCases > 0 ? 'Restricted HR follow-up' : 'No active cases'); ?>
                                    <?php endif; ?>
                                    <?php if ($canViewPayrollInsight): ?>
                                        <?= erx_kpi($isOwnProfile ? 'data-er-tab-jump="insights"' : 'data-er-nav="payroll-records" data-param-employee-id="' . (int) $employeeId . '"', 'wallet-cards', 'is-orange', $isOwnProfile ? 'Payslips' : 'Payroll', $payrollStatus !== '' ? er1_label($payrollStatus) : 'Not set', $payrollMonth !== '' ? er1_date($payrollMonth) : 'No payslip recorded'); ?>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <div class="erx-grid">
                                <div class="erx-col">
                                    <article class="erx-section">
                                        <header class="erx-section-head">
                                            <span class="erx-tile"><i data-lucide="id-card"></i></span>
                                            <div class="erx-section-title">
                                                <h3><?= $isOwnProfile ? 'My Employment Snapshot' : 'Employment Snapshot'; ?></h3>
                                                <p>Current Employee Master assignment and lifecycle state.</p>
                                            </div>
                                            <span class="erx-pill <?= $status === 'active' ? 'is-success' : 'is-warning'; ?>"><?= er1_esc(er1_label($status)); ?></span>
                                        </header>
                                        <div class="erx-section-body">
                                            <div class="erx-kv-grid">
                                                <?= erx_kv('Employee code', er1_value($employee['employee_code'] ?? '')); ?>
                                                <?= erx_kv('Joining date', er1_date($employee['joining_date'] ?? '')); ?>
                                                <?= erx_kv('Department', er1_value($employee['department_name'] ?? '')); ?>
                                                <?= erx_kv('Designation', er1_value($employee['designation_name'] ?? '')); ?>
                                                <?= erx_kv('Primary branch', er1_value($employee['branch_name'] ?? '')); ?>
                                                <?php if (in_array($accessLevelChoice, array('hr', 'manager'), true)): ?>
                                                    <?= erx_kv('Additional branches', $additionalBranchesDisplay); ?>
                                                <?php endif; ?>
                                                <?= erx_kv('Employment type', er1_label($employee['employment_type'] ?? '')); ?>
                                                <?= erx_kv('Employment stage', er1_label($employee['employment_stage'] ?? '')); ?>
                                                <?= erx_kv('Probation', $probationLabel); ?>
                                                <?= erx_kv('Work mode', $attendanceWorkModeLabel); ?>
                                            </div>
                                        </div>
                                    </article>

                                    <article class="erx-section">
                                        <header class="erx-section-head">
                                            <span class="erx-tile is-blue"><i data-lucide="contact"></i></span>
                                            <div class="erx-section-title">
                                                <h3>Contact Details</h3>
                                                <p>Name and work contact on the employee master.</p>
                                            </div>
                                        </header>
                                        <div class="erx-section-body">
                                            <div class="erx-kv-grid">
                                                <?= erx_kv('First name', er1_value($employee['first_name'] ?? '')); ?>
                                                <?= erx_kv('Last name', er1_value($employee['last_name'] ?? '')); ?>
                                                <?= erx_kv('Work email', er1_value($employee['work_email'] ?? '')); ?>
                                                <?= erx_kv('Mobile', er1_value($employee['mobile'] ?? '')); ?>
                                            </div>
                                        </div>
                                    </article>
                                </div>

                                <div class="erx-col">
                                    <article class="erx-section">
                                        <header class="erx-section-head">
                                            <span class="erx-tile is-purple"><i data-lucide="users-round"></i></span>
                                            <div class="erx-section-title">
                                                <h3>Reporting Line</h3>
                                                <p>Manager and department leadership.</p>
                                            </div>
                                        </header>
                                        <div class="erx-section-body">
                                            <div class="erx-people">
                                                <?= erx_person('Reporting manager', $reportingManagerName); ?>
                                                <?= erx_person('Department HOD', $departmentHeadName); ?>
                                            </div>
                                        </div>
                                    </article>

                                    <article class="erx-section">
                                        <header class="erx-section-head">
                                            <span class="erx-tile is-green"><i data-lucide="shield-check"></i></span>
                                            <div class="erx-section-title">
                                                <h3><?= $isOwnProfile ? 'My Setup & Access' : 'Setup & Access'; ?></h3>
                                                <p><?= ($canViewBank || $canViewDocuments)
                                                    ? 'Identity, assignment, bank, documents and HRMS access.'
                                                    : 'Identity, assignment and HRMS access.'; ?></p>
                                            </div>
                                            <span class="erx-pill <?= $completionPercent >= 100 ? 'is-success' : 'is-info'; ?>"><?= (int) $completionPercent; ?>%</span>
                                        </header>
                                        <div class="erx-section-body">
                                            <div class="erx-progress" style="--erx-progress:<?= (int) $completionPercent; ?>%;"><span></span></div>
                                            <div class="erx-checklist">
                                                <?php foreach ($completionSteps as $step): ?>
                                                    <?php
                                                        $targetTab = (string) ($completionTargetMap[$step['key']] ?? 'overview');
                                                        $stepRestricted = !empty($step['restricted']);
                                                        $stepDone = !empty($step['done']);
                                                        $stepClass = 'erx-check' . ($stepRestricted ? ' is-restricted' : ($stepDone ? ' is-done' : ''));
                                                        $stepIcon = $stepRestricted ? 'lock-keyhole' : ($stepDone ? 'circle-check' : 'circle');
                                                    ?>
                                                    <?php if ($stepRestricted): ?>
                                                        <div class="<?= $stepClass; ?>"><i data-lucide="<?= $stepIcon; ?>"></i><span><?= er1_esc($step['label']); ?></span></div>
                                                    <?php else: ?>
                                                        <button type="button" class="<?= $stepClass; ?>" data-er-tab-jump="<?= er1_esc($targetTab); ?>"><i data-lucide="<?= $stepIcon; ?>"></i><span><?= er1_esc($step['label']); ?></span><i data-lucide="chevron-right" class="erx-check-go"></i></button>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </article>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="er-tab-panel" data-er-panel="employment" hidden>
                        <?php
                            $erxJoin = trim((string) ($employee['joining_date'] ?? ''));
                            $erxProbStart = trim((string) ($employee['probation_start_date'] ?? ''));
                            $erxProbEnd = trim((string) ($employee['probation_end_date'] ?? ''));
                            $erxConfirm = trim((string) ($employee['confirmation_date'] ?? ''));
                            $erxExit = trim((string) ($employee['exit_date'] ?? ''));
                            $erxProbCaption = ($erxProbStart !== '' || $erxProbEnd !== '')
                                ? ($erxProbEnd !== '' ? 'Ends ' . er1_date($erxProbEnd) : 'Started ' . er1_date($erxProbStart))
                                : 'Not set';
                            $erxStages = array(
                                array('label' => 'Joined', 'icon' => 'log-in', 'caption' => $erxJoin !== '' ? er1_date($erxJoin) : 'Not set', 'state' => $erxJoin !== '' ? 'done' : ''),
                                array('label' => 'Probation', 'icon' => 'hourglass', 'caption' => $erxConfirm !== '' ? 'Completed' : $erxProbCaption, 'state' => $erxConfirm !== '' ? 'done' : (($erxProbStart !== '' || $erxProbEnd !== '') ? 'current' : '')),
                                array('label' => 'Confirmed', 'icon' => 'badge-check', 'caption' => $erxConfirm !== '' ? er1_date($erxConfirm) : 'Not confirmed', 'state' => $erxConfirm !== '' ? 'done' : ''),
                                array('label' => 'Exit', 'icon' => 'log-out', 'caption' => $erxExit !== '' ? er1_date($erxExit) : 'No exit date', 'state' => $erxExit !== '' ? 'exit' : ''),
                            );
                            $erxEvidence = !empty($attendanceSetupProfile['evidence_enabled']);
                            $erxProfileKnown = !empty($attendanceSetupProfile['active']) || !empty($attendanceSetupProfile['id']);
                        ?>
                        <div class="erx-stack">
                            <div class="erx-stage" role="list" aria-label="Employment lifecycle">
                                <?php foreach ($erxStages as $erxStageIndex => $erxStage): ?>
                                    <span class="<?= er1_esc($erxStage['state'] !== '' ? 'is-' . $erxStage['state'] : ''); ?>" role="listitem">
                                        <b><i data-lucide="<?= er1_esc($erxStage['icon']); ?>"></i></b>
                                        <em><?= er1_esc($erxStage['label']); ?></em>
                                        <small><?= er1_esc($erxStage['caption']); ?></small>
                                    </span>
                                <?php endforeach; ?>
                            </div>

                            <div class="erx-grid is-paired <?= $canViewAttendanceInsight ? 'is-even' : 'is-single'; ?>">
                                    <article class="erx-section">
                                        <header class="erx-section-head">
                                            <span class="erx-tile"><i data-lucide="briefcase-business"></i></span>
                                            <div class="erx-section-title">
                                                <h3>Status</h3>
                                                <p>Current employment state.</p>
                                            </div>
                                            <?php if ($canChangeEmployment): ?>
                                                <button type="button" class="er-btn" data-er-manage-open="employment"><i data-lucide="briefcase-business"></i>Change Employment</button>
                                            <?php endif; ?>
                                        </header>
                                        <div class="erx-section-body">
                                            <div class="erx-kv-grid">
                                                <?= erx_kv('Employment type', er1_label($employee['employment_type'] ?? '')); ?>
                                                <?= erx_kv('Employment stage', er1_label($employee['employment_stage'] ?? '')); ?>
                                                <?= erx_kv('Status', er1_label($employee['status'] ?? '')); ?>
                                                <?= erx_kv('Attendance work mode', $attendanceWorkModeLabel); ?>
                                            </div>
                                        </div>
                                    </article>
                                    <?php if ($canViewAttendanceInsight): ?>
                                        <article class="erx-section">
                                            <header class="erx-section-head">
                                                <span class="erx-tile is-blue"><i data-lucide="calendar-clock"></i></span>
                                                <div class="erx-section-title">
                                                    <h3>Shift</h3>
                                                    <p>Attendance setup resolved for this employee as of today.</p>
                                                </div>
                                            </header>
                                            <div class="erx-section-body">
                                                <?php if (!empty($attendanceSetup)): ?>
                                                    <div class="erx-kv-grid">
                                                        <?= erx_kv('Current shift', !empty($attendanceSetupShift['assigned']) ? er1_value($attendanceSetupShift['name'] ?? '', 'Assigned shift') : 'No shift configured'); ?>
                                                        <?= erx_kv('Shift hours', $attendanceShiftHours); ?>
                                                        <?= erx_kv('Shift source', !empty($attendanceSetupShift['assigned']) ? er1_value($attendanceSetupShift['source'] ?? '', 'Assigned') : 'Not assigned'); ?>
                                                        <?= erx_kv('Special profile', $attendanceProfileLabel); ?>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="erx-empty"><i data-lucide="calendar-x-2"></i><strong>Attendance setup unavailable</strong><span>Attendance setup could not be resolved for this employee.</span></div>
                                                <?php endif; ?>
                                            </div>
                                        </article>
                                    <?php endif; ?>
                                    <article class="erx-section">
                                        <header class="erx-section-head">
                                            <span class="erx-tile"><i data-lucide="calendar-days"></i></span>
                                            <div class="erx-section-title">
                                                <h3>Key dates</h3>
                                                <p>Joining, probation, confirmation and exit.</p>
                                            </div>
                                        </header>
                                        <div class="erx-section-body">
                                            <div class="erx-kv-grid">
                                                <?= erx_kv('Joining date', er1_date($employee['joining_date'] ?? '')); ?>
                                                <?= erx_kv('Confirmation date', er1_date($employee['confirmation_date'] ?? '')); ?>
                                                <?= erx_kv('Probation start', er1_date($employee['probation_start_date'] ?? '')); ?>
                                                <?= erx_kv('Probation end', er1_date($employee['probation_end_date'] ?? '')); ?>
                                                <?= erx_kv('Exit date', er1_date($employee['exit_date'] ?? '')); ?>
                                            </div>
                                        </div>
                                    </article>
                                    <?php if ($canViewAttendanceInsight && !empty($attendanceSetup)): ?>
                                        <article class="erx-section">
                                            <header class="erx-section-head">
                                                <span class="erx-tile is-purple"><i data-lucide="scroll-text"></i></span>
                                                <div class="erx-section-title">
                                                    <h3>Policies</h3>
                                                    <p>Attendance rules and working-time limits.</p>
                                                </div>
                                            </header>
                                            <div class="erx-section-body">
                                                <div class="erx-kv-grid">
                                                    <?= erx_kv('Attendance policy', $attendanceRuleLabel($attendanceSetupPolicy)); ?>
                                                    <?= erx_kv('Weekly off', $attendanceRuleLabel($attendanceSetupWeekly)); ?>
                                                    <?= erx_kv('Leave policy', $attendanceRuleLabel($attendanceSetupLeave)); ?>
                                                    <?= erx_kv('Overtime policy', $attendanceRuleLabel($attendanceSetupOvertime)); ?>
                                                </div>
                                                <div class="erx-subhead">Working-time rules</div>
                                                <div class="erx-kv-grid">
                                                    <?= erx_kv('Grace', array_key_exists('grace_minutes', $attendanceSetupPolicyConfig) ? (int) $attendanceSetupPolicyConfig['grace_minutes'] . ' min' : 'Not set'); ?>
                                                    <?= erx_kv('Full day minimum', array_key_exists('minimum_full_day_minutes', $attendanceSetupPolicyConfig) ? (int) $attendanceSetupPolicyConfig['minimum_full_day_minutes'] . ' min' : 'Not set'); ?>
                                                    <?= erx_kv('Half day minimum', array_key_exists('minimum_half_day_minutes', $attendanceSetupPolicyConfig) ? (int) $attendanceSetupPolicyConfig['minimum_half_day_minutes'] . ' min' : 'Not set'); ?>
                                                </div>
                                            </div>
                                        </article>
                                        <article class="erx-section">
                                            <header class="erx-section-head">
                                                <span class="erx-tile is-orange"><i data-lucide="fingerprint"></i></span>
                                                <div class="erx-section-title">
                                                    <h3>Punch evidence</h3>
                                                    <p>Location and photo rules for this employee.</p>
                                                </div>
                                            </header>
                                            <div class="erx-section-body">
                                                <div class="erx-kv-grid">
                                                    <?= erx_kv_html('Enforce configured evidence', erx_flag($erxEvidence ? true : ($erxProfileKnown ? false : null))); ?>
                                                    <?= erx_kv_html('Require GPS coordinates', erx_flag($erxEvidence ? !empty($attendanceSetupProfile['location_required']) : null)); ?>
                                                    <?= erx_kv_html('Require check-in photo', erx_flag($erxEvidence ? !empty($attendanceSetupProfile['check_in_photo_required']) : null)); ?>
                                                    <?= erx_kv_html('Require check-out photo', erx_flag($erxEvidence ? !empty($attendanceSetupProfile['check_out_photo_required']) : null)); ?>
                                                    <?= erx_kv('Maximum GPS accuracy', ($erxEvidence && !empty($attendanceSetupProfile['location_required'])) ? ((float) ($attendanceSetupProfile['maximum_accuracy_meters'] ?? 150) . ' m') : 'Not applicable'); ?>
                                                    <?= erx_kv_html('Manager review required', erx_flag(!empty($attendanceSetupProfile['id']) ? !empty($attendanceSetupProfile['requires_manager_review']) : null)); ?>
                                                </div>
                                            </div>
                                        </article>
                                    <?php endif; ?>
                            </div>
                        </div>
                    </section>

                    <?php if ($showSelfAttendanceTab): ?>
                        <section class="er-tab-panel" data-er-panel="self-attendance" hidden>
                            <div class="sa-clock-page sa-layout sa-premium" data-er-self-attendance data-sa-state="loading">
                                <header class="sa-clock-head">
                                    <span class="sa-clock-badge" aria-hidden="true"><i data-lucide="calendar-check-2"></i></span>
                                    <div class="sa-heading-copy">
                                        <h3>Self Attendance</h3>
                                        <p data-er-attendance-message role="status">Checking today’s attendance…</p>
                                    </div>
                                    <span class="sa-date-chip"><i data-lucide="calendar" aria-hidden="true"></i><span data-sa-report-date>Today</span></span>
                                </header>
                                <div class="sa-workspace-grid">
                                    <article class="sa-clock-card">
                                        <div class="sa-card-eyebrow"><i data-lucide="clock" aria-hidden="true"></i> Time clock <span class="sa-live-dot" aria-hidden="true"></span></div>
                                        <div class="sa-clock-face">
                                            <div class="sa-clock-readout">
                                                <p class="sa-clock-date" data-er-attendance-date></p>
                                                <p class="sa-clock-time" data-er-attendance-clock>--:--</p>
                                                <p class="sa-clock-status" data-er-attendance-ready-label role="status">Checking eligibility</p>
                                            </div>
                                            <div class="sa-analog" data-er-attendance-analog aria-hidden="true">
                                                <?php for ($saTick = 0; $saTick < 60; $saTick++): ?>
                                                    <i class="sa-dial-mark<?= $saTick % 5 === 0 ? ' is-major' : ''; ?>" style="--sa-angle:<?= $saTick * 6; ?>deg"></i>
                                                <?php endfor; ?>
                                                <span class="sa-dial-num is-n">12</span><span class="sa-dial-num is-e">3</span><span class="sa-dial-num is-s">6</span><span class="sa-dial-num is-w">9</span>
                                                <b class="sa-hand is-hour"></b><b class="sa-hand is-minute"></b><b class="sa-hand is-second"></b><i class="sa-cap"></i>
                                            </div>
                                        </div>
                                        <button type="button" class="sa-clock-action" data-er-attendance-open disabled>
                                            <i data-lucide="log-in" aria-hidden="true"></i><span>Check In</span>
                                        </button>
                                        <p class="sa-clock-note">Time shown on this device. Attendance is recorded by HRMS.</p>
                                        <p class="sa-inline-error" data-sa-inline-error role="alert" hidden></p>
                                    </article>
                                    <section class="sa-summary-card" aria-label="Today’s attendance summary">
                                        <div class="sa-panel-head"><span class="sa-panel-icon"><i data-lucide="chart-no-axes-combined" aria-hidden="true"></i></span><div><h4>Today’s working hours</h4><p>Recorded attendance summary</p></div></div>
                                        <div class="sa-summary-hero">
                                            <div><span class="sa-label">Recorded working time</span><strong class="sa-hours" data-er-attendance-hours>—</strong><span class="sa-caption" data-er-attendance-break-caption>Calculated by HRMS</span></div>
                                            <div class="sa-session-count"><span class="sa-label">Completed sessions</span><strong data-er-attendance-sessions>—</strong></div>
                                        </div>
                                        <div class="sa-session-progress" aria-label="Self attendance session steps">
                                            <div class="sa-step" data-sa-step="in"><span class="sa-step-icon"><i data-lucide="log-in" aria-hidden="true"></i></span><div><b>Check in</b><span data-er-attendance-in>—</span></div></div>
                                            <span class="sa-step-connector" aria-hidden="true"></span>
                                            <div class="sa-step" data-sa-step="out"><span class="sa-step-icon"><i data-lucide="log-out" aria-hidden="true"></i></span><div><b>Check out</b><span data-er-attendance-out>—</span></div></div>
                                        </div>
                                        <div class="sa-summary-foot"><span class="sa-label">Recorded attendance status</span><strong data-er-attendance-status>—</strong></div>
                                    </section>
                                </div>
                                <section class="sa-punch-list sa-history-card">
                                    <div class="sa-panel-head"><span class="sa-panel-icon"><i data-lucide="history" aria-hidden="true"></i></span><div><h4>Today’s punches</h4><p>Self attendance activity</p></div><span class="sa-history-count" data-sa-punch-count>—</span></div>
                                    <div data-er-attendance-punches><p>Loading attendance activity…</p></div>
                                </section>
                            </div>
                        </section>
                    <?php endif; ?>

                    <?php if ($canViewHrInsights): ?>
                        <section class="er-tab-panel" data-er-panel="insights" hidden>
                            <div class="erx-stack">
                                <div class="erx-kpis">
                                    <?php if ($canViewAppraisalInsight): ?>
                                        <?= erx_kpi('data-er-nav="performance-team-' . (int) $employeeId . '"', 'chart-no-axes-combined', '', 'PMS / Appraisals', $appraisalScore > 0 ? number_format($appraisalScore, 1) : '—', er1_value($appraisal['badge_label'] ?? '', 'No finalized appraisal yet')); ?>
                                    <?php endif; ?>
                                    <?php if ($canViewAttendanceInsight): ?>
                                        <?= erx_kpi('data-er-nav="monthly-attendance" data-param-employee-id="' . (int) $employeeId . '"', 'calendar-check-2', 'is-blue', 'Attendance', number_format($attendancePercent, 0) . '%', (string) ($attendance['present_days'] ?? '0') . ' present · ' . (string) ($attendance['leave_days'] ?? '0') . ' leave'); ?>
                                    <?php endif; ?>
                                    <?php if ($canViewPayrollInsight): ?>
                                        <?= erx_kpi($isOwnProfile ? 'data-er-tab-jump="insights"' : 'data-er-nav="payroll-records" data-param-employee-id="' . (int) $employeeId . '"', 'wallet-cards', 'is-orange', $isOwnProfile ? 'Payslips' : 'Payroll', $payrollStatus !== '' ? er1_label($payrollStatus) : 'Not set', $payrollMonth !== '' ? er1_date($payrollMonth) : 'No payslip recorded'); ?>
                                    <?php endif; ?>
                                    <?php if ($canViewEmployeeRelationsInsight): ?>
                                        <?= erx_kpi('data-er-nav="employee-relations-v2" data-param-employee-id="' . (int) $employeeId . '"', 'shield-alert', 'is-red', 'Employee Relations', (string) (int) $activeErCases, $activeErCases > 0 ? 'Active restricted case(s)' : 'No active cases'); ?>
                                    <?php endif; ?>
                                </div>

                                <div class="erx-grid is-even is-paired">
                                    <div class="erx-col">
                                        <?php if ($canViewAppraisalInsight): ?>
                                            <article class="erx-section">
                                                <header class="erx-section-head">
                                                    <span class="erx-tile is-purple"><i data-lucide="chart-no-axes-combined"></i></span>
                                                    <div class="erx-section-title"><h3>Performance &amp; Growth</h3><p>Latest appraisal and review context.</p></div>
                                                    <button type="button" class="er-btn" data-er-nav="performance-team-<?= (int) $employeeId; ?>">Open PMS</button>
                                                </header>
                                                <div class="erx-section-body">
                                                    <div class="erx-kv-grid">
                                                        <?= erx_kv('Latest appraisal', $appraisalScore > 0 ? number_format($appraisalScore, 1) : '—'); ?>
                                                        <?= erx_kv('Performance label', er1_value($appraisal['badge_label'] ?? '', 'Not evaluated')); ?>
                                                        <?= erx_kv('Probation', $probationLabel); ?>
                                                        <?= erx_kv('Review period', ($appraisal['period_end'] ?? '') !== '' ? er1_date($appraisal['period_end']) : 'Not available'); ?>
                                                        <?= erx_kv('Reporting manager', $reportingManagerName !== '' ? $reportingManagerName : 'Not assigned'); ?>
                                                        <?= erx_kv('HOD', $departmentHeadName !== '' ? $departmentHeadName : 'Not assigned'); ?>
                                                    </div>
                                                </div>
                                            </article>
                                        <?php endif; ?>

                                        <?php if ($canViewAttendanceInsight): ?>
                                            <article class="erx-section">
                                                <header class="erx-section-head">
                                                    <span class="erx-tile is-blue"><i data-lucide="calendar-check-2"></i></span>
                                                    <div class="erx-section-title"><h3>Attendance Overview</h3><p>Current period attendance and leave position.</p></div>
                                                    <button type="button" class="er-btn" data-er-nav="monthly-attendance" data-param-employee-id="<?= (int) $employeeId; ?>">Open Attendance</button>
                                                </header>
                                                <div class="erx-section-body">
                                                    <div class="erx-progress is-labeled" style="--erx-progress:<?= max(0, min(100, (int) round($attendancePercent))); ?>%;"><span></span></div>
                                                    <div class="erx-kv-grid">
                                                        <?= erx_kv('Attendance', number_format($attendancePercent, 0) . '%'); ?>
                                                        <?= erx_kv('Present', (string) ($attendance['present_days'] ?? '0')); ?>
                                                        <?= erx_kv('Late', (string) ($attendance['late_days'] ?? '0')); ?>
                                                        <?= erx_kv('Absent', (string) ($attendance['absent_days'] ?? '0')); ?>
                                                        <?= erx_kv('Leave', (string) ($attendance['leave_days'] ?? '0')); ?>
                                                        <?= erx_kv('Leave balance', rtrim(rtrim(number_format($leaveBalance, 1), '0'), '.') . ' days'); ?>
                                                    </div>
                                                </div>
                                            </article>
                                        <?php endif; ?>

                                        <?php if ($canViewPayrollInsight): ?>
                                            <article class="erx-section">
                                                <header class="erx-section-head">
                                                    <span class="erx-tile is-orange"><i data-lucide="wallet-cards"></i></span>
                                                    <div class="erx-section-title"><h3><?= $isOwnProfile ? 'My Payslips' : 'Payroll Snapshot'; ?></h3><p><?= $isOwnProfile ? 'Released payslips with PDF download.' : 'Salary structure and latest payslip status.'; ?></p></div>
                                                    <?php if (!$isOwnProfile): ?>
                                                        <button type="button" class="er-btn" data-er-nav="payroll-records" data-param-employee-id="<?= (int) $employeeId; ?>">Open Payroll</button>
                                                    <?php endif; ?>
                                                </header>
                                                <div class="erx-section-body<?= $isOwnProfile && !empty($payslips) ? ' is-flush' : ''; ?>">
                                                    <?php if ($isOwnProfile): ?>
                                                        <?php if (!empty($payslips)): ?>
                                                            <div class="er-payslip-list">
                                                                <table class="er-payslip-table">
                                                                    <thead>
                                                                        <tr>
                                                                            <th>Payroll month</th>
                                                                            <th class="num">Gross</th>
                                                                            <th class="num">Deductions</th>
                                                                            <th class="num">Net pay</th>
                                                                            <th>Released</th>
                                                                            <th>Status</th>
                                                                            <th>PDF</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                    <?php foreach ($payslips as $slip): ?>
                                                                        <?php $slipId = (int) ($slip['id'] ?? 0); ?>
                                                                        <tr>
                                                                            <td data-er-cell="Payroll month"><?= er1_esc(er1_date($slip['payslip_month'] ?? '')); ?></td>
                                                                            <td class="num" data-er-cell="Gross">₹<?= er1_esc(number_format((float) ($slip['gross_earnings'] ?? 0), 2)); ?></td>
                                                                            <td class="num" data-er-cell="Deductions">₹<?= er1_esc(number_format((float) ($slip['employee_deduction_total'] ?? 0), 2)); ?></td>
                                                                            <td class="num" data-er-cell="Net pay">₹<?= er1_esc(number_format((float) ($slip['net_payable'] ?? 0), 2)); ?></td>
                                                                            <td data-er-cell="Released"><?= er1_esc(er1_date($slip['released_at'] ?? '')); ?></td>
                                                                            <td data-er-cell="Status"><span class="erx-pill is-success"><?= er1_esc(er1_label($slip['status'] ?? 'released')); ?></span></td>
                                                                            <td data-er-cell="PDF"><a class="er-link-btn" target="_blank" rel="noopener" href="<?= er1_esc(site_url('hrms/admin/payroll/my-payslip-download/' . $slipId)); ?>">Download PDF</a></td>
                                                                        </tr>
                                                                    <?php endforeach; ?>
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                        <?php else: ?>
                                                            <div class="erx-empty"><i data-lucide="file-badge-2"></i><strong>No released payslips yet</strong><span>A download appears here after HR releases the payslip.</span></div>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <div class="erx-kv-grid">
                                                            <?= erx_kv('Salary structure', er1_label($payroll['structure_status'] ?? '', 'Not set')); ?>
                                                            <?= erx_kv('Latest payslip', $payrollMonth !== '' ? er1_date($payrollMonth) : 'Not available'); ?>
                                                            <?= erx_kv('Payslip status', er1_label($payrollStatus, 'Not set')); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </article>
                                        <?php endif; ?>
                                    </div>

                                    <div class="erx-col">
                                        <?php
                                            $erxOpenItems = array();
                                            foreach ($completionSteps as $step) {
                                                if (!empty($step['restricted']) || !empty($step['done'])) {
                                                    continue;
                                                }
                                                $erxOpenItems[] = array(
                                                    'title' => (string) $step['label'],
                                                    'copy' => 'Complete this Employee Master setup item.',
                                                    'attrs' => 'data-er-tab-jump="' . er1_esc((string) ($completionTargetMap[$step['key']] ?? 'overview')) . '"',
                                                );
                                            }
                                            if ((int) ($leave['pending_requests'] ?? 0) > 0) {
                                                $erxOpenItems[] = array(
                                                    'title' => 'Pending employee requests',
                                                    'copy' => (int) ($leave['pending_requests'] ?? 0) . ' request(s) awaiting action.',
                                                    'attrs' => 'data-er-nav="requests" data-param-employee-id="' . (int) $employeeId . '"',
                                                );
                                            }
                                        ?>
                                        <article class="erx-section">
                                            <header class="erx-section-head">
                                                <span class="erx-tile is-orange"><i data-lucide="list-todo"></i></span>
                                                <div class="erx-section-title"><h3><?= $isOwnProfile ? 'My Open Items' : 'Open Items'; ?></h3><p>Items that still need action.</p></div>
                                                <span class="erx-pill <?= count($erxOpenItems) > 0 ? 'is-warning' : 'is-success'; ?>"><?= count($erxOpenItems); ?> pending</span>
                                            </header>
                                            <div class="erx-section-body<?= count($erxOpenItems) > 0 ? ' is-flush' : ''; ?>">
                                                <?php if (empty($erxOpenItems)): ?>
                                                    <div class="erx-empty"><i data-lucide="circle-check"></i><strong>No immediate setup items</strong><span>The employee record has no visible action items for your access level.</span></div>
                                                <?php else: ?>
                                                    <div class="erx-rows">
                                                        <?php foreach ($erxOpenItems as $erxOpenItem): ?>
                                                            <div class="erx-row">
                                                                <div class="erx-row-copy"><strong><?= er1_esc($erxOpenItem['title']); ?></strong><small><?= er1_esc($erxOpenItem['copy']); ?></small></div>
                                                                <button type="button" class="er-btn" <?= $erxOpenItem['attrs']; ?>>Open</button>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </article>

                                        <?php if ($canViewEmployeeRelationsInsight): ?>
                                            <article class="erx-section">
                                                <header class="erx-section-head">
                                                    <span class="erx-tile is-red"><i data-lucide="shield-alert"></i></span>
                                                    <div class="erx-section-title"><h3>Employee Relations</h3><p>Confidential and permission-gated.</p></div>
                                                    <button type="button" class="er-btn" data-er-nav="employee-relations-v2" data-param-employee-id="<?= (int) $employeeId; ?>">Open ER</button>
                                                </header>
                                                <div class="erx-section-body">
                                                    <div class="erx-kv-grid">
                                                        <?= erx_kv('Active cases', (string) (int) ($employeeRelationsSummary['active_case_count'] ?? 0)); ?>
                                                        <?= erx_kv('Closed cases', (string) (int) ($employeeRelationsSummary['closed_case_count'] ?? 0)); ?>
                                                        <?= erx_kv('Open actions', (string) (int) ($employeeRelationsSummary['open_corrective_action_count'] ?? 0)); ?>
                                                    </div>
                                                    <div class="erx-subhead">Case history</div>
                                                    <?php if (!$employeeRelationsV2History): ?>
                                                        <p class="erx-note">No Employee Relations V2 cases for this employee.</p>
                                                    <?php else: ?>
                                                        <div class="erx-rows is-bordered" aria-label="Confidential Employee Relations case history">
                                                            <?php foreach ($employeeRelationsV2History as $erCase): ?>
                                                                <div class="erx-row">
                                                                    <div class="erx-row-copy">
                                                                        <strong><?= er1_esc($erCase['case_number'] ?? 'ER Case'); ?> · <?= er1_esc(ucwords(str_replace('_', ' ', (string) ($erCase['category_code'] ?? 'Case')))); ?></strong>
                                                                        <small><?= er1_esc(ucwords(str_replace('_', ' ', (string) ($erCase['status'] ?? 'Open')))); ?> · <?= er1_esc(!empty($erCase['closed_at']) ? er1_date($erCase['closed_at']) : er1_date($erCase['opened_at'] ?? '')); ?> · Outcome: <?= er1_esc(ucwords(str_replace('_', ' ', (string) ($erCase['outcome_code'] ?? 'Pending')))); ?></small>
                                                                    </div>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <p class="erx-note">ER information is permission-gated and is not shown in employee self-service.</p>
                                                </div>
                                            </article>
                                        <?php endif; ?>

                                        <?php if ($canViewEmployeeExitHistory && !$isOwnProfile): ?>
                                            <article class="erx-section">
                                                <header class="erx-section-head">
                                                    <span class="erx-tile is-orange"><i data-lucide="log-out"></i></span>
                                                    <div class="erx-section-title"><h3>Exit History</h3><p>Exit Management cases for this employee.</p></div>
                                                    <button type="button" class="er-btn" data-er-nav="exit-v2" data-param-employee-id="<?= (int) $employeeId; ?>">Open Exit</button>
                                                </header>
                                                <div class="erx-section-body<?= $employeeExitHistory ? ' is-flush' : ''; ?>">
                                                    <?php if (!$employeeExitHistory): ?>
                                                        <p class="erx-note">No Exit Management V2 cases recorded for this employee.</p>
                                                    <?php else: ?>
                                                        <div class="erx-rows">
                                                            <?php foreach ($employeeExitHistory as $exitItem): ?>
                                                                <div class="erx-row">
                                                                    <div class="erx-row-copy">
                                                                        <strong><?= er1_esc($exitItem['case_number'] ?? 'Exit Case'); ?> · <?= er1_esc(ucwords(str_replace('_', ' ', (string) ($exitItem['exit_type'] ?? 'Exit')))); ?></strong>
                                                                        <small><?= er1_esc(ucwords(str_replace('_', ' ', (string) ($exitItem['status'] ?? 'Open')))); ?> · Last working day: <?= er1_esc(er1_date($exitItem['confirmed_last_working_date'] ?? '')); ?></small>
                                                                    </div>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </article>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </section>
                    <?php endif; ?>

<style>
/* Identity & Access / Option A — Modern Enterprise. Scoped, token-driven, responsive. */
.employee-record-v1 .er-v2-page-intro {display:flex;align-items:center;gap:14px;flex-wrap:wrap;padding:17px 19px;margin-bottom:14px;border:1px solid var(--er-border-card);border-radius:8px;background:var(--er-surface-soft);}
.employee-record-v1 .er-v2-page-mark {width:47px;height:47px;border-radius:8px;display:grid;place-items:center;flex:none;background:var(--er-primary-soft);color:var(--er-primary);}
.employee-record-v1 .er-v2-page-mark svg {width:23px;height:23px;}
.employee-record-v1 .er-v2-page-copy {min-width:0;flex:1;}
.employee-record-v1 .er-v2-eyebrow {display:block;font-size:10px;font-weight:750;letter-spacing:.1em;color:var(--er-primary);margin-bottom:4px;}
.employee-record-v1 .er-v2-page-copy h2 {margin:0;font-size:19px;line-height:1.3;color:var(--er-text-deep);font-weight:700;}
.employee-record-v1 .er-v2-page-copy p {margin:4px 0 0;font-size:12px;color:var(--er-muted);line-height:1.5;}
.employee-record-v1 .er-v2-live-pill {display:inline-flex;align-items:center;gap:7px;border:1px solid var(--er-border);border-radius:5px;padding:8px 11px;background:var(--er-surface);color:var(--er-muted);font-size:11px;font-weight:650;}
.employee-record-v1 .er-v2-live-pill.is-ready {color:var(--er-success);background:var(--ems-green-soft);border-color:var(--ems-green-border);}
.employee-record-v1 .er-v2-live-pill.is-blocked {color:var(--er-danger);background:var(--ems-red-soft);border-color:var(--ems-red-border);}
.employee-record-v1 .er-v2-guided-grid {grid-template-columns:minmax(0,.97fr) minmax(0,1.03fr);align-items:start;gap:15px;}
.employee-record-v1 .er-v2-guided-panel {min-width:0;box-shadow:var(--er-shadow);border-color:var(--er-border-card);}
.employee-record-v1 .er-v2-guided-head {padding:17px 18px 15px;background:var(--er-surface);border-bottom:1px solid var(--er-border);}
.employee-record-v1 .er-v2-guided-head h3 {display:flex;align-items:center;gap:10px;font-size:14px;font-weight:700;}
.employee-record-v1 .er-v2-guided-head p {font-size:12px;margin:7px 0 0 43px;}
.employee-record-v1 .er-v2-step-number {display:inline-grid;place-items:center;width:32px;height:32px;border-radius:8px;background:var(--er-primary-soft);color:var(--er-primary);font-size:13px;font-weight:750;flex:none;}
.employee-record-v1 .er-v2-step-number.is-secondary {background:var(--ems-blue-soft);color:var(--er-info);}
.employee-record-v1 .er-v2-linked-summary,.employee-record-v1 .er-v2-pending-copy,.employee-record-v1 .er-v2-access-progress,.employee-record-v1 .er-v2-access-settings,.employee-record-v1 .er-v2-access-actions,.employee-record-v1 .er-v2-access-meta {margin:16px 18px;}
.employee-record-v1 .er-v2-linked-summary {margin-top:16px;}
.employee-record-v1 .er-v2-state-row {display:flex;align-items:center;gap:9px;padding:11px 12px;margin:0 0 10px;background:var(--ems-green-soft);border:1px solid var(--ems-green-border);border-radius:6px;color:var(--er-success);font-size:12px;font-weight:700;}
.employee-record-v1 .er-v2-state-row.is-unverified {background:var(--ems-orange-soft);border-color:var(--ems-orange-border);color:var(--er-warning);}
.employee-record-v1 .er-v2-state-row svg {width:18px;height:18px;flex:none;}
.employee-record-v1 .er-v2-linked-summary .er-fields {grid-template-columns:1fr;}
.employee-record-v1 .er-v2-linked-summary .er-field {display:flex;justify-content:space-between;align-items:flex-start;gap:10px;padding:11px 2px;border-bottom:1px solid var(--er-border);min-width:0;}
.employee-record-v1 .er-v2-linked-summary .er-field-label {font-size:11px;flex:none;}
.employee-record-v1 .er-v2-linked-summary .er-field-value {text-align:right;font-size:12px;max-width:72%;overflow-wrap:anywhere;}
.employee-record-v1 .er-v2-linked-summary [data-er-identity-change] {margin-top:14px;}
.employee-record-v1 .er-v2-access-progress {display:grid;gap:0;background:var(--er-surface-soft);border:1px solid var(--er-border);border-radius:8px;padding:0 13px;}
.employee-record-v1 .er-v2-access-progress>div {display:flex;align-items:center;gap:10px;min-height:43px;padding:9px 1px;font-size:12px;border-bottom:1px solid var(--er-border);}
.employee-record-v1 .er-v2-access-progress>div:last-child {border-bottom:0;}
.employee-record-v1 .er-v2-access-progress>div svg {width:18px;height:18px;flex:none;}
.employee-record-v1 .er-v2-access-progress .is-complete {color:var(--er-success);}
.employee-record-v1 .er-v2-access-progress .is-pending {color:var(--er-muted);}
.employee-record-v1 .er-v2-access-progress .is-issue {color:var(--er-danger);}
.employee-record-v1 .er-v2-access-settings {margin-top:17px;}
.employee-record-v1 .er-v2-access-settings select {display:block;width:100%;margin-top:7px;text-align:left;min-height:40px;background:var(--er-control);color:var(--er-text-deep);}
.employee-record-v1 .er-v2-access-settings small {display:block;margin-top:9px;color:var(--er-muted);line-height:1.5;font-size:11px;}
.employee-record-v1 .er-v2-access-actions {display:flex;flex-wrap:wrap;align-items:center;gap:8px;}
.employee-record-v1 .er-v2-access-actions button {min-width:0;flex:1 1 155px;min-height:40px;}
.employee-record-v1 .er-v2-access-actions .er-card-note {flex:1 1 100%;margin-top:2px;font-size:11px;line-height:1.55;}
.employee-record-v1 .er-v2-access-actions .er-btn.is-danger-action {background:var(--ems-red-soft);border-color:var(--ems-red-border);color:var(--er-danger);}
.employee-record-v1 .er-v2-access-actions .er-btn:disabled {opacity:.65;cursor:not-allowed;}
.employee-record-v1 .er-v2-access-meta {display:grid;grid-template-columns:1fr 1fr;gap:14px;border-top:1px solid var(--er-border);padding-top:14px;margin-top:17px;}
.employee-record-v1 .er-v2-access-meta strong {display:block;margin-top:5px;font-size:12px;overflow-wrap:anywhere;}
.employee-record-v1 .er-v2-identity-form[hidden] {display:none !important;}
.employee-record-v1 .er-v2-identity-form {margin:12px 18px 18px;}
.employee-record-v1 .er-v2-pending-copy {line-height:1.6;padding:13px;border-radius:6px;background:var(--ems-orange-soft);border:1px solid var(--ems-orange-border);color:var(--er-text);font-size:12px;}
.employee-record-v1 .er-v2-access-confirm-note {margin-top:12px;padding:11px 12px;border-radius:6px;background:var(--er-primary-soft);color:var(--er-text);font-size:12px;line-height:1.6;}
/* GRID identity: keep all selectors within this tab and use existing HRMS tokens. */
.employee-record-v1 [data-er-panel="identity"] [hidden] {display:none !important;}
.employee-record-v1 .er-v2-guided-grid {grid-template-columns:repeat(2,minmax(0,1fr));}
.employee-record-v1 .er-v2-guided-head {padding:14px 16px;}
.employee-record-v1 .er-v2-linked-summary,.employee-record-v1 .er-v2-identity-form,.employee-record-v1 .er-v2-access-progress,.employee-record-v1 .er-v2-access-settings,.employee-record-v1 .er-v2-access-actions,.employee-record-v1 .er-v2-access-meta {margin:12px 16px;}
.employee-record-v1 .er-v2-grid-card {display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px;border:1px solid var(--er-border);border-radius:8px;background:var(--er-primary-soft);margin:12px 0;}
.employee-record-v1 .er-v2-grid-card>div {min-width:0;flex:1;}
.employee-record-v1 .er-v2-grid-card strong {display:block;margin:4px 0;font-size:16px;color:var(--er-text-deep);overflow-wrap:anywhere;}
.employee-record-v1 .er-v2-grid-card small {display:block;font-size:11px;color:var(--er-muted);line-height:1.45;}
.employee-record-v1 .er-v2-copy-grid {flex:none;padding:7px;min-width:34px;justify-content:center;}
.employee-record-v1 .er-v2-identity-form {border:1px solid var(--er-border);border-radius:8px;padding:12px;}
.employee-record-v1 .er-v2-lookup-form {grid-template-columns:minmax(0,1fr);gap:10px;}
.employee-record-v1 .er-v2-lookup-form select {width:100%;min-width:0;min-height:38px;border:1px solid var(--er-border-control);border-radius:6px;background:var(--er-control);color:var(--er-text);font:inherit;padding:7px 10px;}
.employee-record-v1 .er-v2-lookup-form input {min-height:38px;}
.employee-record-v1 .er-v2-account-preview {margin-top:12px;border:1px solid var(--er-border);border-radius:8px;background:var(--er-surface);padding:12px;}
.employee-record-v1 .er-v2-preview-title {display:flex;align-items:center;gap:8px;color:var(--er-success);overflow-wrap:anywhere;}
.employee-record-v1 .er-v2-preview-title svg {width:18px;height:18px;flex:none;}
.employee-record-v1 .er-v2-preview-fields {display:grid;grid-template-columns:minmax(0, .8fr) minmax(0,1.2fr);gap:8px;padding:12px 0;font-size:12px;}
.employee-record-v1 .er-v2-preview-fields span {color:var(--er-muted);}
.employee-record-v1 .er-v2-preview-fields strong {text-align:right;overflow-wrap:anywhere;min-width:0;color:var(--er-text-deep);}
.employee-record-v1 .er-v2-account-preview .er-btn {width:100%;justify-content:center;}
.employee-record-v1 .er-v2-invite {margin-top:14px;padding-top:12px;border-top:1px solid var(--er-border);}
.employee-record-v1 .er-v2-invite summary {cursor:pointer;font-size:12px;color:var(--er-primary);font-weight:600;line-height:1.5;}
.employee-record-v1 .er-v2-invite .er-identity-control,.employee-record-v1 .er-v2-invite .er-btn {margin-top:10px;}
.employee-record-v1 .er-v2-access-progress>div {min-height:36px;padding:8px 1px;}
.employee-record-v1 .er-v2-lookup-form{overflow-x:hidden;}
.employee-record-v1 .er-lookup-methods{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin:0 0 10px;}
.employee-record-v1 .er-lookup-method{min-height:36px;padding:6px 8px;border-radius:6px;border:1px solid var(--er-border-control);background:var(--er-surface);color:var(--er-text);display:flex;align-items:center;justify-content:center;gap:6px;font:inherit;font-size:12px;font-weight:600;cursor:pointer;}
.employee-record-v1 .er-lookup-method svg,.employee-record-v1 .er-lookup-method i{width:16px;height:16px;flex:none;}
.employee-record-v1 .er-lookup-method.is-selected{background:var(--er-primary);border-color:var(--er-primary);color:var(--er-on-primary);}
.employee-record-v1 .er-lookup-row{display:flex;align-items:flex-end;gap:8px;}
.employee-record-v1 .er-lookup-row .er-identity-control{flex:1 1 auto;min-width:0;margin:0;}
.employee-record-v1 .er-lookup-row .er-btn{height:36px;border-radius:6px;flex:none;white-space:nowrap;}
.employee-record-v1 .er-lookup-row input{height:36px;border-radius:6px;}
@media(max-width:720px){.employee-record-v1 .er-lookup-methods{grid-template-columns:repeat(2,minmax(0,1fr));}}
@media(max-width:560px){.employee-record-v1 .er-lookup-row{flex-direction:column;align-items:stretch;}.employee-record-v1 .er-lookup-row .er-btn{width:100%;justify-content:center;}}
@media(max-width:560px){.employee-record-v1 .er-v2-linked-summary,.employee-record-v1 .er-v2-identity-form,.employee-record-v1 .er-v2-access-progress,.employee-record-v1 .er-v2-access-settings,.employee-record-v1 .er-v2-access-actions,.employee-record-v1 .er-v2-access-meta{margin:10px 12px;}.employee-record-v1 .er-v2-guided-head{padding:12px;}.employee-record-v1 .er-v2-guided-head p{margin-left:0;}.employee-record-v1 .er-v2-access-actions button,.employee-record-v1 .er-v2-identity-form .er-identity-actions .er-btn{flex:1 1 100%;width:100%;justify-content:center;}.employee-record-v1 .er-v2-linked-summary .er-field-value{max-width:65%;}.employee-record-v1 .er-v2-grid-card strong{font-size:14px;}}
@media(max-width:900px){.employee-record-v1 .er-v2-guided-grid{grid-template-columns:1fr;}}
.employee-record-v1 .er-v2-intro-actions{display:flex;align-items:center;gap:8px;margin-left:auto;flex-wrap:wrap;}
@media(max-width:560px){.employee-record-v1 .er-v2-page-intro{padding:14px;}.employee-record-v1 .er-v2-intro-actions,.employee-record-v1 .er-v2-live-pill{width:100%;justify-content:center;}.employee-record-v1 .er-v2-access-meta{grid-template-columns:1fr;}}
</style>
                    <?php if ($showIdentityAccessTab): ?>
                    <section class="er-tab-panel" data-er-panel="identity" hidden>
                        <div class="er-v2-page-intro">
                            <div class="er-v2-page-mark"><i data-lucide="shield-check"></i></div>
                            <div class="er-v2-page-copy"><span class="er-v2-eyebrow">EMPLOYEE SECURITY</span><h2>Identity &amp; Access</h2><p>Verify the linked E-Factor identity, review central eligibility and manage HRMS-specific login and roles.</p></div>
                            <div class="er-v2-intro-actions">
                                <?php if ($canViewAccess && $canManageAccess): ?><span class="er-v2-live-pill" data-er-live-summary><i data-lucide="refresh-cw"></i> Checking access</span><?php endif; ?>
                            </div>
                        </div>
                        <div class="er-grid er-v2-guided-grid">
                            <article class="er-card er-v2-guided-panel">
                                <div class="er-card-head er-v2-guided-head">
                                    <h3><span class="er-v2-step-number">1</span> E-Factor Identity</h3>
                                    <p>Find, verify and link the employee account.</p>
                                </div>
                                <?php if ($canViewIdentity): ?>
                                    <?php if ($factorIdentityLinked): ?>
                                        <div class="er-v2-linked-summary">
                                            <div class="er-v2-state-row" data-er-identity-live-state><i data-lucide="check-circle-2"></i><strong><?= $canManageAccess ? 'Linked identity — checking live Factor status' : 'Identity linked (saved HRMS verification)' ?></strong></div>
                                            <?php $employeeGridId = trim((string) ($employee['grid_id'] ?? '')); ?>
                                            <div class="er-v2-grid-card">
                                                <div><span class="er-field-label">GRID ID</span><strong data-er-linked-grid data-saved-grid="<?= er1_esc($employeeGridId); ?>"><?= er1_esc($employeeGridId !== '' ? $employeeGridId : 'Not yet synchronized'); ?></strong><small data-er-grid-note><?= $employeeGridId !== '' ? 'Verified and saved' : 'Filled automatically once Factor has a GRID ID.'; ?></small></div>
                                                <button type="button" class="er-btn er-v2-copy-grid" data-er-grid-copy aria-label="Copy GRID ID" title="Copy GRID ID" <?= $employeeGridId === '' ? 'hidden' : ''; ?>><i data-lucide="copy"></i></button>
                                            </div>
                                            <div class="er-fields">
                                                <div class="er-field"><span class="er-field-label">Factor User ID</span><span class="er-field-value"><?= (int)($employee['factor_user_id']??0); ?></span></div>
                                                <div class="er-field"><span class="er-field-label">Verified at</span><span class="er-field-value"><?= er1_esc(er1_datetime($employee['factor_verified_at']??'')); ?></span></div>
                                                <div class="er-field"><span class="er-field-label">Email saved at linking</span><span class="er-field-value"><?= er1_esc(er1_value($employee['external_email']??'', 'Not provided')); ?></span></div>
                                            </div>
                                            <?php if ($canOpenIdentityLink): ?>
                                                <button class="er-btn" type="button" data-er-identity-change><i data-lucide="refresh-cw"></i> Change Linked Account</button>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="er-v2-pending-copy">Find an existing E-Factor account or invite the employee to register. Saving an HRMS employee does not grant login.</div>
                                    <?php endif; ?>
                                    <?php if ($canOpenIdentityLink): ?>
                                        <div class="er-identity-workflow er-v2-identity-form" data-er-identity-workflow
                                             data-identity-linked="<?= $factorIdentityLinked?'1':'0'; ?>"
                                             data-linked-factor="<?= (int)($employee['factor_user_id']??0); ?>"
                                             <?= $factorIdentityLinked?'hidden':''; ?>>
                                            <div class="er-identity-form er-v2-lookup-form">
                                                <div class="er-lookup-methods" role="radiogroup" aria-label="Find account using" data-er-identity-methods>
                                                    <button type="button" class="er-lookup-method is-selected" role="radio" aria-checked="true" tabindex="0" data-er-lookup-method="grid_id"><i data-lucide="fingerprint"></i><span>GRID ID</span></button>
                                                    <button type="button" class="er-lookup-method" role="radio" aria-checked="false" tabindex="-1" data-er-lookup-method="efactor_email"><i data-lucide="mail"></i><span>Email</span></button>
                                                    <button type="button" class="er-lookup-method" role="radio" aria-checked="false" tabindex="-1" data-er-lookup-method="efactor_mobile"><i data-lucide="smartphone"></i><span>Mobile</span></button>
                                                    <button type="button" class="er-lookup-method" role="radio" aria-checked="false" tabindex="-1" data-er-lookup-method="factor_user_id"><i data-lucide="user"></i><span>User ID</span></button>
                                                </div>
                                                <div class="er-lookup-row">
                                                    <div class="er-identity-control"><label id="er-lookup-label" for="er-grid-lookup">GRID ID</label><input id="er-grid-lookup" type="text" name="grid_id" maxlength="100" autocomplete="off" spellcheck="false" placeholder="Enter GRID ID" data-er-identity-input data-er-lookup-input></div>
                                                    <button type="button" class="er-btn is-primary" data-er-identity-verify><i data-lucide="search-check"></i><span data-er-verify-label>Find Account</span></button>
                                                </div>
                                            </div>
                                            <div class="er-v2-account-preview" data-er-identity-preview hidden>
                                                <div class="er-v2-preview-title"><i data-lucide="badge-check"></i><strong data-er-preview-name></strong></div>
                                                <div class="er-v2-preview-fields"><span>GRID ID</span><strong data-er-preview-grid></strong><span>Factor User ID</span><strong data-er-preview-id></strong><span>Account email</span><strong data-er-preview-email></strong><span>Account status</span><strong data-er-preview-status></strong><span>Verification</span><strong data-er-preview-verification></strong></div>
                                                <button type="button" class="er-btn is-primary" data-er-identity-confirm hidden disabled><i data-lucide="link-2"></i> Confirm Link</button>
                                            </div>
                                            <?php if ($identityInviteUrl!=='' && !$factorIdentityLinked): ?>
                                                <details class="er-v2-invite"><summary>Employee does not have an account? Send invitation</summary>
                                                    <div class="er-identity-control"><label for="er-grid-invite-email">Saved employee email</label><input id="er-grid-invite-email" type="email" name="efactor_email" value="<?= er1_esc((string)(($employee['work_email']??'') ?: ($employee['personal_email']??''))); ?>" data-er-invite-contact></div>
                                                    <div class="er-identity-control"><label for="er-grid-invite-phone">Saved employee mobile</label><input id="er-grid-invite-phone" type="tel" name="efactor_mobile" value="<?= er1_esc((string)($employee['mobile']??'')); ?>" data-er-invite-contact></div>
                                                    <button type="button" class="er-btn" data-er-identity-invite><i data-lucide="mail"></i> Send Invitation</button>
                                                </details>
                                            <?php endif; ?>
                                            <div class="er-identity-state" data-er-identity-state aria-live="polite" role="status" hidden></div>
                                            <?php if ($factorIdentityLinked): ?>
                                                <button type="button" class="er-btn" data-er-identity-cancel-change>Cancel account change</button>
                                            <?php endif; ?>
                                            <div class="er-relink-modal" data-er-relink-modal hidden>
                                                <div class="er-relink-dialog" role="dialog" aria-modal="true" aria-labelledby="er-v2-relink-title">
                                                    <h3 id="er-v2-relink-title">Replace employee's linked identity?</h3>
                                                    <p data-er-relink-copy>Changing the linked Factor account requires review. Existing HRMS login will remain disabled until the new identity is authorized.</p>
                                                    <div class="er-relink-actions"><button type="button" class="er-btn" data-er-relink-cancel>Cancel</button><button type="button" class="er-btn is-primary" data-er-relink-confirm>Confirm replacement</button></div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php elseif ($canViewIdentityStatus): ?>
                                    <div class="er-v2-pending-copy">Identity status: <?= er1_esc(er1_label($identityStatus)); ?></div>
                                <?php else: ?>
                                    <div class="er-empty"><i data-lucide="lock-keyhole"></i><strong>Identity details restricted</strong></div>
                                <?php endif; ?>
                            </article>
                            <article class="er-card er-v2-guided-panel">
                                <div class="er-card-head er-v2-guided-head">
                                    <h3><span class="er-v2-step-number is-secondary">2</span> HRMS Access</h3>
                                    <p>Review Factor permissions, then manage the employee’s local HRMS login.</p>
                                </div>
                                <?php if ($canViewAccess): ?>
                                    <div class="er-v2-access-progress" data-er-v2-progress aria-live="polite">
                                        <div data-er-v2-progress-identity><i data-lucide="circle"></i> Factor identity linked</div>
                                        <div data-er-v2-progress-membership><i data-lucide="circle"></i> Company membership</div>
                                        <div data-er-v2-progress-module><i data-lucide="circle"></i> HRMS module authorization</div>
                                        <div data-er-v2-progress-login><i data-lucide="circle"></i> HRMS local login</div>
                                    </div>
                                    <div class="er-v2-access-settings">
                                        <label class="er-field-label" for="er-v2-access-role">HRMS Access Level</label>
                                        <select class="er-btn" id="er-v2-access-role" data-er-access-level <?= (!$canManageAccess || (!$canAssignElevatedAccess && $accessLevelChoice !== 'employee'))?'disabled':''; ?>>
                                            <option value="employee" <?= $accessLevelChoice==='employee'?'selected':''; ?>>Employee Access</option>
                                            <?php if ($canAssignElevatedAccess): ?>
                                                <option value="hr" <?= $accessLevelChoice==='hr'?'selected':''; ?>>HR Access</option>
                                                <option value="manager" <?= $accessLevelChoice==='manager'?'selected':''; ?>>Manager Access</option>
                                            <?php elseif ($accessLevelChoice !== 'employee'): ?>
                                                <option value="<?= er1_esc($accessLevelChoice); ?>" selected><?= $accessLevelChoice === 'hr' ? 'HR Access' : 'Manager Access'; ?></option>
                                            <?php endif; ?>
                                        </select>
                                        <small>HR and Manager permissions come from HRMS Roles &amp; Permissions, not Factor module-grant levels.</small>
                                    </div>
                                    <?php if ($canManageAccess && $accessUrl!==''): ?>
                                        <div class="er-v2-access-actions">
                                            <button class="er-btn is-primary" type="button" data-er-access-primary disabled>Checking access…</button>
                                            <button class="er-btn" type="button" data-er-access-update-role hidden>Update Access Level</button>
                                            <div data-er-access-guidance class="er-card-note">Checking Factor eligibility and local login status.</div>
                                        </div>
                                        <div class="er-identity-state" data-er-access-state role="status" aria-live="polite" hidden></div>
                                        <div class="er-relink-modal" data-er-access-confirm-modal hidden>
                                            <div class="er-relink-dialog" role="dialog" aria-modal="true" aria-labelledby="er-access-confirm-title">
                                                <h3 id="er-access-confirm-title">Approve Factor access changes?</h3>
                                                <p data-er-access-confirm-copy>Review the required company membership and HRMS grant before enabling HRMS login.</p>
                                                <div class="er-v2-access-confirm-note">Factor controls company membership and module grants. HRMS controls the local Employee, HR, or Manager role and the login switch.</div>
                                                <div class="er-relink-actions">
                                                    <button type="button" class="er-btn" data-er-access-confirm-cancel>Cancel</button>
                                                    <button type="button" class="er-btn is-primary" data-er-access-confirm-go>Approve &amp; Enable</button>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    <div class="er-v2-access-meta">
                                        <div><span class="er-field-label">Assigned branch</span><strong><?= er1_esc(er1_value($employee['branch_name']??'', 'Not assigned')); ?></strong></div>
                                        <div><span class="er-field-label">Last HRMS login</span><strong><?= er1_esc(er1_datetime($employee['last_login_at']??'')); ?></strong></div>
                                    </div>
                                <?php else: ?>
                                    <div class="er-empty"><i data-lucide="lock-keyhole"></i><strong>HRMS access details restricted</strong></div>
                                <?php endif; ?>
                            </article>
                        </div>
                    </section>
                    <?php endif; ?>

                    <?php if ($showEmployeeSetupTab): ?>
                    <section class="er-tab-panel" data-er-panel="setup" hidden>
                        <div class="er-setup-head">
                            <div>
                                <span class="er-setup-kicker">Employee record</span>
                                <h3>Employee Setup</h3>
                                <p>Manage employee documents, banking, statutory information, and salary in one place.</p>
                            </div>
                            <div>
                                <span class="er-chip"><?= $setupComplete ? 'Setup complete' : ((int) $setupReadyCount . ' of ' . (int) $setupApplicableCount . ' sections ready'); ?></span>
                                <?php if (!$setupComplete && $setupNextKey !== ''): ?>
                                    <button type="button" class="er-btn er-btn-primary" data-er-open-setup="<?= er1_esc($setupNextKey); ?>">Continue Setup</button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="er-icl-metrics">
                            <?php
                                $setupIconMap = array(
                                    'documents' => 'files',
                                    'bank' => 'landmark',
                                    'statutory' => 'scale',
                                    'salary' => 'wallet-cards',
                                );
                            ?>
                            <?php foreach ($setupSections as $setupSection): ?>
                                <?php
                                    $setupState = (string) ($setupSection['state'] ?? '');
                                    $setupTone = $setupState === 'Ready' ? 'is-ready' : ($setupState === 'Needs Review' ? 'is-review' : ($setupState === 'Not Applicable' ? '' : 'is-missing'));
                                ?>
                                <button type="button" class="er-icl-metric" data-er-open-setup="<?= er1_esc($setupSection['key']); ?>">
                                    <span class="er-icl-icon <?= er1_esc($setupTone); ?>"><i data-lucide="<?= er1_esc($setupIconMap[$setupSection['key']] ?? 'circle'); ?>"></i></span>
                                    <span class="er-icl-copy">
                                        <span><?= er1_esc($setupSection['title']); ?></span>
                                        <strong><?= er1_esc($setupState); ?></strong>
                                        <small><?= er1_esc($setupSection['summary']); ?></small>
                                    </span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                        <div class="er-setup-progress" aria-hidden="true"><span style="width: <?= $setupApplicableCount > 0 ? (int) round(($setupReadyCount / $setupApplicableCount) * 100) : 0; ?>%;"></span></div>
                        <div class="er-setup-list">
                    <?php if ($canViewBank): ?>
                    <article class="er-setup-card" data-er-setup="bank">
                        <button type="button" class="er-setup-toggle" data-er-setup-toggle="bank">
                            <i data-lucide="landmark"></i>
                            <span class="er-setup-copy"><strong>02 — Bank Details</strong><span>Accounts and company payroll destination. <?= er1_esc($setupSections ? '' : ''); ?><?php foreach ($setupSections as $setupSection) { if ($setupSection['key'] === 'bank') { echo er1_esc($setupSection['summary']); } } ?></span></span>
                            <span class="er-chip"><?php foreach ($setupSections as $setupSection) { if ($setupSection['key'] === 'bank') { echo er1_esc($setupSection['state']); } } ?></span>
                            <i data-lucide="chevron-down"></i>
                        </button>
                        <div class="er-setup-body" data-er-setup-body="bank" <?= $setupNextKey === 'bank' ? '' : 'hidden'; ?>>
                        <div class="er-tab-actions">
                            <div>
                                <h3>Bank & Payroll</h3>
                                <p>Bank destination and payroll-credit readiness. Salary structures remain owned by Payroll.</p>
                            </div>
                            <?php if ($canEditBank && $bankSaveUrl !== ''): ?>
                                <button type="button" class="er-btn" data-er-asset-open="bank">
                                    <i data-lucide="landmark"></i>
                                    <?= $isOwnProfile ? 'Submit Bank Change' : 'Add Bank Account'; ?>
                                </button>
                            <?php endif; ?>
                        </div>

                        <?php if (!$canViewBank): ?>
                            <article class="er-card is-full">
                                <div class="er-empty">
                                    <i data-lucide="lock-keyhole"></i>
                                    <strong>Bank details are restricted</strong>
                                    <span>Only the employee and authorized HR/Payroll users can view this information.</span>
                                </div>
                            </article>
                        <?php elseif (!$factorIdentityLinked): ?>
                            <article class="er-card is-full">
                                <div class="er-empty">
                                    <i data-lucide="badge-alert"></i>
                                    <strong>Verified eFactor identity required</strong>
                                    <span>Verify this employee's eFactor identity to use this feature.</span>
                                </div>
                            </article>
                        <?php else: ?>
                            <div class="er-bank-summary">
                                <div>
                                    <span>Bank Accounts</span>
                                    <strong><?= count($bankAccounts); ?></strong>
                                </div>
                                <div>
                                    <span>Verified Accounts</span>
                                    <strong><?= (int) $verifiedBankCount; ?></strong>
                                </div>
                                <div>
                                    <span>Payroll Destination</span>
                                    <strong><?= !empty($payrollBank)
                                        ? er1_esc((string) ($payrollBank['bank_name'] ?? 'Configured'))
                                        : 'Not configured'; ?></strong>
                                </div>
                            </div>

                            <article class="er-card is-full">
                                <div class="er-card-head">
                                    <h3>Bank Accounts</h3>
                                    <p>Account numbers are shown only in masked form.</p>
                                </div>

                                <?php if (!empty($factorBankDenied)): ?>
                                    <div class="er-empty">
                                        <i data-lucide="lock-keyhole"></i>
                                        <strong><?= er1_esc(er1_factor_failure_label($factorBankMessage)); ?></strong>
                                        <span><?= er1_esc($factorBankMessage !== '' ? $factorBankMessage : 'You do not have permission to read this sensitive data.'); ?></span>
                                    </div>
                                <?php elseif (!$factorBankAvailable): ?>
                                    <div class="er-empty">
                                        <i data-lucide="badge-alert"></i>
                                        <strong><?= er1_esc(er1_factor_failure_label($factorBankMessage) !== 'Access Restricted' ? er1_factor_failure_label($factorBankMessage) : 'Integration Unavailable'); ?></strong>
                                        <span><?= er1_esc($factorBankMessage !== '' ? $factorBankMessage : 'Factor bank API unavailable'); ?></span>
                                    </div>
                                <?php elseif (empty($bankAccounts)): ?>
                                    <div class="er-empty">
                                        <i data-lucide="landmark"></i>
                                        <strong>No bank details submitted</strong>
                                        <span>Add a bank account when the employee is ready for payroll processing.</span>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($bankAccounts as $bank): ?>
                                        <?php
                                            $bankStatus = strtolower(trim((string) ($bank['verification_status'] ?? 'pending')));
                                            $masked = trim((string) ($bank['account_number_masked'] ?? ''));
                                            if ($masked === '' && !empty($bank['account_number_last4'])) {
                                                $masked = '•••• ' . (string) $bank['account_number_last4'];
                                            }
                                        ?>
                                        <div class="er-bank-card">
                                            <div>
                                                <div class="er-bank-name">
                                                    <i data-lucide="landmark"></i>
                                                    <?= er1_esc(er1_value($bank['bank_name'] ?? '', 'Bank Account')); ?>
                                                </div>
                                                <div class="er-bank-meta">
                                                    <span><?= er1_esc(er1_value($bank['account_holder_name'] ?? '')); ?></span>
                                                    <span><?= er1_esc(er1_value($masked, 'Account number protected')); ?></span>
                                                    <span>IFSC <?= er1_esc(er1_value($bank['ifsc_code'] ?? '')); ?></span>
                                                    <span><?= er1_esc(er1_label($bank['account_type'] ?? 'salary')); ?></span>
                                                </div>
                                                <div class="er-chips">
                                                    <span class="er-chip <?= $bankStatus === 'verified' ? 'is-success' : ($bankStatus === 'rejected' ? 'is-danger' : 'is-warning'); ?>">
                                                        <?= er1_esc(er1_label($bankStatus, 'Pending')); ?>
                                                    </span>
                                                    <?php if (!empty($bank['is_primary_payroll'])): ?>
                                                        <span class="er-chip is-info">Primary Payroll</span>
                                                    <?php elseif (!empty($bank['allow_payroll_credit'])): ?>
                                                        <span class="er-chip is-info">Payroll Credit Enabled</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <?php if ($canEditBank && $bankSaveUrl !== ''): ?>
                                                <button
                                                    type="button"
                                                    class="er-btn"
                                                    data-er-asset-open="bank"
                                                    data-bank-id="<?= (int) ($bank['id'] ?? 0); ?>"
                                                    data-holder="<?= er1_esc($bank['account_holder_name'] ?? ''); ?>"
                                                    data-bank="<?= er1_esc($bank['bank_name'] ?? ''); ?>"
                                                    data-branch="<?= er1_esc($bank['branch_name'] ?? ''); ?>"
                                                    data-ifsc="<?= er1_esc($bank['ifsc_code'] ?? ''); ?>"
                                                    data-type="<?= er1_esc($bank['account_type'] ?? 'salary'); ?>"
                                                    data-payroll="<?= !empty($bank['allow_payroll_credit']) ? '1' : '0'; ?>"
                                                    data-primary="<?= !empty($bank['is_primary_payroll']) ? '1' : '0'; ?>"
                                                >Edit</button>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </article>

                            <div class="er-form-note" style="margin-top:10px;">
                                The payroll destination applies only to this company. Salary assignment is in the Salary Structure section.
                            </div>
                        <?php endif; ?>
                        </div>
                    </article>
                    <?php endif; ?>

                    <?php if ($canViewDocuments): ?>
                    <article class="er-setup-card" data-er-setup="documents">
                        <button type="button" class="er-setup-toggle" data-er-setup-toggle="documents">
                            <i data-lucide="files"></i>
                            <span class="er-setup-copy"><strong>01 — Documents</strong><span><?php foreach ($setupSections as $setupSection) { if ($setupSection['key'] === 'documents') { echo er1_esc($setupSection['summary']); } } ?></span></span>
                            <span class="er-chip"><?php foreach ($setupSections as $setupSection) { if ($setupSection['key'] === 'documents') { echo er1_esc($setupSection['state']); } } ?></span>
                            <i data-lucide="chevron-down"></i>
                        </button>
                        <div class="er-setup-body" data-er-setup-body="documents" <?= $setupNextKey === 'documents' ? '' : 'hidden'; ?>>
                        <div class="er-tab-actions">
                            <div>
                                <h3>Documents</h3>
                                <p>Personal and employment documents linked to the verified eFactor identity.</p>
                            </div>
                            <?php if ($canEditDocuments && $documentSaveUrl !== ''): ?>
                                <button type="button" class="er-btn" data-er-asset-open="document">
                                    <i data-lucide="upload"></i>
                                    Upload Document
                                </button>
                            <?php endif; ?>
                        </div>

                        <?php if (!$canViewDocuments): ?>
                            <article class="er-card is-full">
                                <div class="er-empty">
                                    <i data-lucide="lock-keyhole"></i>
                                    <strong>Documents are restricted</strong>
                                    <span>You do not have permission to view this employee's personal documents.</span>
                                </div>
                            </article>
                        <?php elseif (!$factorIdentityLinked): ?>
                            <article class="er-card is-full">
                                <div class="er-empty">
                                    <i data-lucide="badge-alert"></i>
                                    <strong>Verified eFactor identity required</strong>
                                    <span>Verify this employee's eFactor identity to use this feature.</span>
                                </div>
                            </article>
                        <?php elseif (!empty($factorDocumentsDenied)): ?>
                            <article class="er-card is-full">
                                <div class="er-empty">
                                    <i data-lucide="lock-keyhole"></i>
                                    <strong><?= er1_esc(er1_factor_failure_label($factorDocumentsMessage)); ?></strong>
                                    <span><?= er1_esc($factorDocumentsMessage !== '' ? $factorDocumentsMessage : 'You do not have permission to read this sensitive data.'); ?></span>
                                </div>
                            </article>
                        <?php elseif (!$factorDocumentsAvailable): ?>
                            <article class="er-card is-full">
                                <div class="er-empty">
                                    <i data-lucide="badge-alert"></i>
                                    <strong><?= er1_esc(er1_factor_failure_label($factorDocumentsMessage) !== 'Access Restricted' ? er1_factor_failure_label($factorDocumentsMessage) : 'Integration Unavailable'); ?></strong>
                                    <span><?= er1_esc($factorDocumentsMessage !== '' ? $factorDocumentsMessage : 'Factor documents API unavailable'); ?></span>
                                </div>
                            </article>
                        <?php elseif (empty($documents)): ?>
                            <article class="er-card is-full">
                                <div class="er-empty">
                                    <i data-lucide="files"></i>
                                    <strong>No employee documents uploaded.</strong>
                                    <span>Upload a document when you are ready. Verification can happen later.</span>
                                </div>
                            </article>
                        <?php else: ?>
                            <?php
                                $documentGroups = array();
                                foreach ($documents as $document) {
                                    $category = strtolower(trim((string) ($document['document_category'] ?? 'other')));
                                    if ($category === '') {
                                        $category = 'other';
                                    }

                                    if (!isset($documentGroups[$category])) {
                                        $documentGroups[$category] = array();
                                    }
                                    $documentGroups[$category][] = $document;
                                }

                                $documentCategoryLabels = array(
                                    'identity' => 'Identity',
                                    'personal' => 'Personal',
                                    'employment' => 'Employment',
                                    'education' => 'Education',
                                    'bank' => 'Bank & Payroll',
                                    'bank_payroll' => 'Bank & Payroll',
                                    'tax' => 'Tax',
                                    'address' => 'Address',
                                    'custom' => 'Other',
                                    'other' => 'Other',
                                );
                            ?>

                            <div class="er-doc-groups">
                                <?php foreach ($documentGroups as $category => $rows): ?>
                                    <article class="er-doc-group">
                                        <div class="er-doc-group-head">
                                            <strong><?= er1_esc($documentCategoryLabels[$category] ?? er1_label($category)); ?></strong>
                                            <span class="er-chip"><?= count($rows); ?></span>
                                        </div>

                                        <?php foreach ($rows as $document): ?>
                                            <?php
                                                $docName = trim((string) ($document['document_type_name'] ?? $document['document_type_code'] ?? 'Document'));
                                                $docStatus = strtolower(trim((string) ($document['verification_status'] ?? 'pending')));
                                                $files = is_array($document['files'] ?? null) ? $document['files'] : array();
                                                $last4 = trim((string) ($document['document_number_last4'] ?? ''));
                                            ?>
                                            <div class="er-doc-row">
                                                <div class="er-list-main">
                                                    <strong><?= er1_esc($docName); ?></strong>
                                                    <span>
                                                        <?= $last4 !== '' ? 'Number ending ' . er1_esc($last4) . ' · ' : ''; ?>
                                                        <?= !empty($document['issue_date']) ? 'Issued ' . er1_esc(er1_date($document['issue_date'])) . ' · ' : ''; ?>
                                                        <?= !empty($document['expiry_date']) ? 'Expires ' . er1_esc(er1_date($document['expiry_date'])) . ' · ' : ''; ?>
                                                        Updated <?= er1_esc(er1_datetime($document['updated_at'] ?? $document['created_at'] ?? '')); ?>
                                                    </span>

                                                    <?php if (!empty($files)): ?>
                                                        <div class="er-doc-files">
                                                            <?php foreach ($files as $file): ?>
                                                                <?php
                                                                    $fileUrl = trim((string) ($file['file_url'] ?? ''));
                                                                    $fileName = trim((string) ($file['original_name'] ?? $file['stored_name'] ?? 'Document file'));
                                                                ?>
                                                                <?php if ($fileUrl !== ''): ?>
                                                                    <a class="er-file-link" href="<?= er1_esc($fileUrl); ?>" target="_blank" rel="noopener">
                                                                        <i data-lucide="external-link"></i>
                                                                        <?= er1_esc($fileName); ?>
                                                                    </a>
                                                                <?php else: ?>
                                                                    <span class="er-chip"><?= er1_esc($fileName); ?></span>
                                                                <?php endif; ?>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>

                                                <div class="er-chips">
                                                    <span class="er-chip <?= $docStatus === 'verified' ? 'is-success' : ($docStatus === 'rejected' ? 'is-danger' : 'is-warning'); ?>">
                                                        <?= er1_esc(er1_label($docStatus, 'Pending')); ?>
                                                    </span>
                                                    <?php if ($canEditDocuments && $documentSaveUrl !== ''): ?>
                                                        <button
                                                            type="button"
                                                            class="er-btn"
                                                            data-er-asset-open="document"
                                                            data-document-id="<?= (int) ($document['id'] ?? 0); ?>"
                                                            data-document-type="<?= er1_esc($document['document_type_code'] ?? 'custom'); ?>"
                                                        >Replace</button>
                                                    <?php endif; ?>
                                                    <?php if ($canVerifyDocuments && $factorUserIdForSetup > 0): ?>
                                                        <button type="button" class="er-btn" data-er-doc-action="verified" data-document-id="<?= (int) ($document['id'] ?? 0); ?>">Verify</button>
                                                        <button type="button" class="er-btn" data-er-doc-action="rejected" data-document-id="<?= (int) ($document['id'] ?? 0); ?>">Reject</button>
                                                        <button type="button" class="er-btn" data-er-doc-action="archive" data-document-id="<?= (int) ($document['id'] ?? 0); ?>">Archive</button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        </div>
                    </article>
                    <?php endif; ?>
                    <?php if ($canViewStatutory || $canViewSalary): ?>
                        <?php include __DIR__ . '/statutory-salary.php'; ?>
                    <?php endif; ?>
                        <?php include __DIR__ . '/payroll-readiness.php'; ?>
                        </div>
                    </section>
                    <?php endif; ?>

                    <?php if (!empty($isOwnProfile)): ?>
                        <?php include __DIR__ . '/company_documents.php'; ?>
                    <?php endif; ?>

                    <?php if ($employeeId > 0 && !$isOwnProfile && ($canViewAttendanceInsight || $canEditBasic)): ?>
                    <section class="er-tab-panel" data-er-panel="photo" hidden>
                        <div class="er-tab-actions">
                            <div><h3>Attendance &amp; Face</h3><p>Link this employee to Attendance and manage their biometric face enrollment.</p></div>
                        </div>
                        <div class="er-att-photo-shell" data-er-att-photo>
                            <div class="er-att-photo-card er-att-face-card" data-er-face-card>
                                <div class="er-att-card-head">
                                    <span class="er-att-card-icon" aria-hidden="true"><i data-lucide="scan-face"></i></span>
                                    <div class="er-att-card-copy">
                                        <h3>Biometric Face Enrollment</h3>
                                        <p>One photograph and its descriptor are stored together.</p>
                                    </div>
                                    <span class="er-att-state" data-er-face-current role="status" aria-live="polite">Checking…</span>
                                </div>
                                <div class="er-face-portrait" data-er-face-portrait>
                                    <div class="er-face-samples" data-er-face-samples hidden aria-label="Current enrolled face"></div>
                                    <div class="er-face-portrait-empty" data-er-face-empty>
                                        <i data-lucide="scan-face" aria-hidden="true"></i>
                                        <strong>No face enrolled</strong>
                                        <span>Enroll one photograph before this employee can punch with biometrics.</span>
                                    </div>
                                </div>
                                <div class="er-att-photo-meta">
                                    <div class="er-att-photo-row"><span>Last enrollment</span><strong data-er-face-last>—</strong></div>
                                    <div class="er-att-photo-row"><span>Capture method</span><strong data-er-face-method>—</strong></div>
                                </div>
                                <?php if ($canEditBasic && !$isOwnProfile): ?>
                                    <div class="er-face-toolbar">
                                        <button type="button" class="er-btn is-primary" data-er-face-open-enroll disabled>Enroll Face</button>
                                        <button type="button" class="er-btn" data-er-face-open-test disabled>Test Recognition</button>
                                        <div class="er-face-more">
                                            <button type="button" class="er-btn" data-er-face-more aria-expanded="false" aria-haspopup="menu">More actions</button>
                                            <div class="er-face-menu" data-er-face-menu hidden role="menu">
                                                <button type="button" data-er-face-revoke-open disabled>Revoke enrollment</button>
                                                <?php if (!empty($canReviewFaceDuplicate)): ?>
                                                    <button type="button" data-er-face-review-menu>Open an existing review</button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="er-att-photo-message" data-er-face-card-message role="status" aria-live="polite"></div>
                                <?php else: ?>
                                    <div class="er-att-photo-note is-inline"><i data-lucide="lock-keyhole" aria-hidden="true"></i><span>Face enrollment is restricted to authorized HRMS staff who can manage this employee.</span></div>
                                <?php endif; ?>
                            </div>
                            <div class="er-att-photo-card er-att-register-card">
                                <div class="er-att-card-head">
                                    <span class="er-att-card-icon" aria-hidden="true"><i data-lucide="database"></i></span>
                                    <div class="er-att-card-copy">
                                        <h3>Attendance Registration</h3>
                                        <p>Registration, enrollment and attendance eligibility are separate.</p>
                                    </div>
                                    <span class="er-att-state" data-er-att-status role="status" aria-live="polite">Checking…</span>
                                </div>
                                <div class="er-att-photo-meta">
                                    <div class="er-att-photo-row"><span>Employment</span><strong data-er-att-employment>Checking…</strong></div>
                                    <div class="er-att-photo-row"><span>Employee code</span><strong data-er-att-code>—</strong></div>
                                    <div class="er-att-photo-row"><span>Face enrollment</span><strong data-er-att-face>Checking…</strong></div>
                                    <div class="er-att-photo-row"><span>Ready to punch</span><strong data-er-att-eligible>Checking…</strong></div>
                                </div>
                                <details class="er-att-accordion">
                                    <summary>Integration details</summary>
                                    <div class="er-att-accordion-body">
                                        <div class="er-att-photo-meta">
                                            <div class="er-att-photo-row"><span>Attendance registration</span><strong data-er-att-record-state>Checking…</strong></div>
                                            <div class="er-att-photo-row"><span>Attendance user ID</span><strong data-er-att-id>—</strong></div>
                                            <div class="er-att-photo-row"><span>Enrollment ID</span><strong data-er-face-enrollment-id>—</strong></div>
                                            <div class="er-att-photo-row"><span>Template version</span><strong data-er-face-template>—</strong></div>
                                        </div>
                                    </div>
                                </details>
                                <div class="er-att-photo-note is-inline"><i data-lucide="info" aria-hidden="true"></i><span>Opening this tab links the employee when a registration is missing or out of date. Company-wide sync is in Attendance Settings.</span></div>
                                <?php if ($canEditBasic): ?>
                                    <div class="er-att-photo-actions">
                                        <button type="button" class="er-btn is-primary" data-er-att-register hidden><i data-lucide="user-plus"></i> <span data-er-att-register-label>Register Employee</span></button>
                                        <button type="button" class="er-btn" data-er-att-sync hidden><i data-lucide="refresh-cw"></i> Sync Employee</button>
                                        <button type="button" class="er-btn" data-er-att-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
                                    </div>
                                <?php endif; ?>
                                <div class="er-att-photo-message" data-er-att-message role="status" aria-live="polite"></div>
                            </div>
                        </div>
                        <?php if ($canEditBasic && !$isOwnProfile): ?>
                        <div class="er-face-modal" data-er-face-modal data-face-stage="idle" hidden>
                            <div class="er-face-modal-card" role="dialog" aria-modal="true" aria-labelledby="er-face-modal-title">
                                <div class="er-face-modal-head">
                                    <h3 id="er-face-modal-title" data-er-face-modal-title>Enroll Face</h3>
                                    <button type="button" class="er-btn" data-er-face-modal-close>Close</button>
                                </div>
                                <div class="er-face-modal-body">
                                    <div class="er-face-stage" data-er-face-camera>
                                        <div class="er-face-stage-placeholder">
                                            <i data-lucide="scan-face" aria-hidden="true"></i>
                                            <span>Start the camera, then place one face inside the guide.</span>
                                        </div>
                                        <div class="er-face-guide" aria-hidden="true"></div>
                                        <video data-er-face-video autoplay muted playsinline aria-label="Face enrollment camera preview"></video>
                                        <img data-er-face-preview alt="">
                                    </div>
                                    <div class="er-att-photo-message" data-er-face-message role="status" aria-live="polite"></div>
                                    <label class="er-face-check" data-er-face-consent-row><input type="checkbox" data-er-face-consent> I confirm the employee was informed and agreed to this biometric enrollment.</label>
                                    <p data-er-face-legacy hidden>This enrollment still has the earlier multi-photograph record. Replace Face stores one new photograph and descriptor.</p>
                                </div>
                                <div class="er-face-modal-foot">
                                    <button type="button" class="er-btn is-primary" data-er-face-start>Start Camera</button>
                                    <button type="button" class="er-btn is-primary" data-er-face-capture>Capture Face</button>
                                    <button type="button" class="er-btn" data-er-face-stop>Stop Camera</button>
                                    <button type="button" class="er-btn" data-er-face-retake>Retake</button>
                                    <button type="button" class="er-btn" data-er-face-modal-close>Cancel</button>
                                    <button type="button" class="er-btn is-primary" data-er-face-submit>Enroll Face</button>
                                </div>
                            </div>
                        </div>
                        <div class="er-face-modal" data-er-face-test-modal data-face-stage="idle" hidden>
                            <div class="er-face-modal-card" role="dialog" aria-modal="true" aria-labelledby="er-face-test-title">
                                <div class="er-face-modal-head">
                                    <h3 id="er-face-test-title">Test Recognition</h3>
                                    <button type="button" class="er-btn" data-er-face-test-close>Close</button>
                                </div>
                                <div class="er-face-modal-body">
                                    <div class="er-face-stage" data-er-face-test-camera>
                                        <div class="er-face-stage-placeholder">
                                            <i data-lucide="scan-face" aria-hidden="true"></i>
                                            <span>This checks the enrolled face only. It does not enroll, replace, or punch attendance.</span>
                                        </div>
                                        <div class="er-face-guide" aria-hidden="true"></div>
                                        <video data-er-face-test-video autoplay muted playsinline aria-label="Recognition test camera"></video>
                                    </div>
                                    <div class="er-att-photo-message" data-er-face-test-message role="status" aria-live="polite"></div>
                                </div>
                                <div class="er-face-modal-foot">
                                    <button type="button" class="er-btn is-primary" data-er-face-test-start>Start Camera</button>
                                    <button type="button" class="er-btn is-primary" data-er-face-test-run>Test this frame</button>
                                    <button type="button" class="er-btn" data-er-face-test-stop>Stop Camera</button>
                                    <button type="button" class="er-btn" data-er-face-test-close>Cancel</button>
                                </div>
                            </div>
                        </div>
                        <div class="er-face-modal" data-er-face-review-modal hidden>
                            <div class="er-face-modal-card" role="dialog" aria-modal="true" aria-labelledby="er-face-review-title">
                                <div class="er-face-modal-head">
                                    <h3 id="er-face-review-title">Duplicate face review</h3>
                                    <span class="er-att-state" data-er-face-review-state>Pending</span>
                                    <button type="button" class="er-btn" data-er-face-review-close>Close</button>
                                </div>
                                <?php if (!empty($canReviewFaceDuplicate)): ?>
                                <div data-er-face-review-lookup>
                                    <label class="er-face-check">Review reference
                                        <input type="number" min="1" data-er-face-review-open-id placeholder="Review reference">
                                    </label>
                                    <button type="button" class="er-btn" data-er-face-review-open>Open review</button>
                                </div>
                                <?php endif; ?>
                                <div data-er-face-review hidden>
                                    <p data-er-face-review-text>A possible duplicate is waiting for an authorized reviewer.</p>
                                    <div data-er-face-review-conflicts></div>
                                    <label class="er-face-check">Employee being enrolled — type the employee code from the employee record
                                        <input type="text" data-er-face-review-target maxlength="80" autocomplete="off">
                                    </label>
                                    <label class="er-face-check"><input type="checkbox" data-er-face-review-identity> I verified the person being enrolled and each conflicting employee on the employee record, separately from this camera capture.</label>
                                    <input type="text" data-er-face-review-reason maxlength="250" placeholder="Why these are different people, or why the conflict stands">
                                    <div class="er-face-controls">
                                        <button type="button" class="er-btn" data-er-face-review-distinct>These are different people</button>
                                        <button type="button" class="er-btn" data-er-face-review-conflict>Confirm this is the same conflict</button>
                                    </div>
                                </div>
                                <div data-er-face-handoff hidden>
                                    <p data-er-face-handoff-text>An authorized reviewer can resolve this without using your login.</p>
                                    <label class="er-face-check">Clearance from the reviewer
                                        <input type="number" min="1" data-er-face-handoff-id placeholder="Clearance reference">
                                    </label>
                                    <button type="button" class="er-btn" data-er-face-handoff-submit>Submit this same capture</button>
                                </div>
                            </div>
                        </div>
                        <div class="er-face-modal" data-er-face-revoke-modal hidden>
                            <div class="er-face-modal-card" role="dialog" aria-modal="true" aria-labelledby="er-face-revoke-title">
                                <div class="er-face-modal-head">
                                    <h3 id="er-face-revoke-title">Revoke face enrollment</h3>
                                    <button type="button" class="er-btn" data-er-face-revoke-close>Close</button>
                                </div>
                                <p>This removes the active biometric template. The stored photograph is no longer used for attendance.</p>
                                <label>Reason for revocation
                                    <input type="text" data-er-face-revoke-reason maxlength="250" placeholder="At least eight characters">
                                </label>
                                <label class="er-face-check"><input type="checkbox" data-er-face-revoke-confirm> I confirm removal of the stored biometric template.</label>
                                <div class="er-att-photo-message" data-er-face-revoke-message role="status"></div>
                                <div class="er-face-controls">
                                    <button type="button" class="er-btn" data-er-face-revoke>Revoke enrollment</button>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </section>
                    <?php endif; ?>

                    <section class="er-tab-panel" data-er-panel="activity" hidden>
                        <div class="erx-stack">
                            <article class="erx-section">
                                <header class="erx-section-head">
                                    <span class="erx-tile"><i data-lucide="history"></i></span>
                                    <div class="erx-section-title">
                                        <h3>Activity</h3>
                                        <p>Recent Employee Master changes recorded in the HRMS audit trail.</p>
                                    </div>
                                    <?php if ($canViewAudit && !empty($activity)): ?>
                                        <span class="erx-pill"><?= count($activity); ?> entries</span>
                                    <?php endif; ?>
                                </header>
                                <div class="erx-section-body">
                                    <?php if (!$canViewAudit): ?>
                                        <div class="erx-empty">
                                            <i data-lucide="lock-keyhole"></i>
                                            <strong>Activity is restricted</strong>
                                            <span>You do not have permission to view this employee's audit activity.</span>
                                        </div>
                                    <?php elseif (empty($activity)): ?>
                                        <div class="erx-empty">
                                            <i data-lucide="history"></i>
                                            <strong>No recent activity</strong>
                                            <span>No Employee Master audit entries are available for this employee.</span>
                                        </div>
                                    <?php else: ?>
                                        <ol class="erx-timeline">
                                            <?php foreach ($activity as $row): ?>
                                                <?php
                                                    $action = er1_label($row['action_key'] ?? '', 'Employee activity');
                                                    $module = er1_label($row['module_key'] ?? '', 'Employee Master');
                                                ?>
                                                <li class="erx-timeline-item">
                                                    <span class="erx-timeline-dot"></span>
                                                    <div class="erx-timeline-copy">
                                                        <strong><?= er1_esc($action); ?></strong>
                                                        <small><?= er1_esc($module); ?> · <?= er1_esc(er1_datetime($row['created_at'] ?? '')); ?></small>
                                                    </div>
                                                    <span class="erx-pill">Audit</span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ol>
                                    <?php endif; ?>
                                </div>
                            </article>
                        </div>
                    </section>
                </div>
            </article>
        </div>
    <?php endif; ?>



    <?php if ($canChangeEmployment): ?>
        <?php if ($canChangeEmployment): ?>
        <div class="er-asset-backdrop" data-er-lifecycle-backdrop hidden></div>
        <div class="er-lifecycle-modal" data-er-lifecycle-modal hidden role="dialog" aria-modal="true" aria-labelledby="er-lifecycle-title">
            <h3 id="er-lifecycle-title" data-er-lifecycle-title>Change employment status</h3>
            <div class="er-lifecycle-meta">
                <strong data-er-lifecycle-employee>—</strong>
                <span>Current status: <b data-er-lifecycle-current>—</b></span>
                <span>New status: <b data-er-lifecycle-next>—</b></span>
            </div>
            <p data-er-lifecycle-copy>This updates HRMS employment status only. Factor identity and other application grants are not deleted.</p>
            <label class="er-field-label" for="er-lifecycle-reason">Reason (required)</label>
            <textarea class="er-input" id="er-lifecycle-reason" data-er-lifecycle-reason rows="3" maxlength="500" placeholder="Describe why this employment status is changing"></textarea>
            <div class="er-lifecycle-actions">
                <button type="button" class="er-btn" data-er-lifecycle-close>Cancel</button>
                <button type="button" class="er-btn is-danger" data-er-lifecycle-confirm>Confirm</button>
            </div>
        </div>
        <?php endif; ?>
        <div class="er-asset-backdrop" data-er-manage-backdrop hidden></div>
        <aside class="er-asset-drawer" data-er-manage-drawer hidden aria-label="Manage employee record">
            <div class="er-asset-head">
                <div>
                    <h3 data-er-manage-title>Change Employment</h3>
                    <p data-er-manage-copy>Update profile details, assignment, or employment status.</p>
                </div>
                <button type="button" class="er-btn" data-er-manage-close aria-label="Close"><i data-lucide="x"></i></button>
            </div>

            <form data-er-manage-form>
                <div class="er-asset-body" data-er-manage-body></div>
                <div class="er-asset-foot">
                    <button type="button" class="er-btn" data-er-manage-close>Cancel</button>
                    <button type="submit" class="er-btn is-primary" data-er-manage-save>Save Changes</button>
                </div>
            </form>
        </aside>

        <?php if ($canChangeEmployment): ?>
            <template data-er-manage-template="employment">
                <input type="hidden" name="employee_id" value="<?= (int) $employeeId; ?>">
                <input type="hidden" name="effective_date" value="<?= er1_esc(date('Y-m-d')); ?>">

                <div class="er-form-note">
                    <strong>Current:</strong>
                    <?= er1_esc(er1_value($employee['branch_name'] ?? '', 'No branch')); ?>
                    · <?= er1_esc(er1_value($employee['department_name'] ?? '', 'No department')); ?>
                    · <?= er1_esc(er1_value($employee['designation_name'] ?? '', 'No designation')); ?>
                    · <?= er1_esc(er1_label($status)); ?>
                    · Manager: <?= er1_esc($reportingManagerName !== '' ? $reportingManagerName : 'Not assigned'); ?>
                </div>

                <div class="er-form-grid">
                    <div class="er-form-field is-full">
                        <label>What do you want to change?</label>
                        <select class="er-select" data-er-employment-action required>
                            <?php if ($canEditBasic): ?>
                                <option value="profile">Basic details</option>
                            <?php endif; ?>
                            <?php if ($canStartMovement): ?>
                                <option value="assignment">Assignment / promotion / transfer</option>
                            <?php endif; ?>
                            <?php if ($canMakeInactive): ?>
                                <option value="status_inactive">Make inactive</option>
                            <?php endif; ?>
                            <?php if ($canReactivate): ?>
                                <option value="status_active">Reactivate</option>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>

                <div class="er-employment-panels">
                    <?php if ($canEditBasic): ?>
                        <div class="er-employment-panel" data-er-employment-panel="profile">
                            <div class="er-fill-title"><span class="er-fill-icon"><i data-lucide="user-round"></i></span> Employee details</div>
                            <div class="er-form-grid">
                                <div class="er-form-field">
                                    <label>First Name</label>
                                    <input class="er-input" name="first_name" maxlength="120" value="<?= er1_esc($employee['first_name'] ?? ''); ?>" data-er-req="profile">
                                </div>
                                <div class="er-form-field">
                                    <label>Last Name</label>
                                    <input class="er-input" name="last_name" maxlength="120" value="<?= er1_esc($employee['last_name'] ?? ''); ?>">
                                </div>
                                <div class="er-form-field">
                                    <label>Employee Code</label>
                                    <input class="er-input" name="employee_code" maxlength="80" value="<?= er1_esc($employee['employee_code'] ?? ''); ?>">
                                </div>
                                <div class="er-form-field">
                                    <label>Joining Date</label>
                                    <input class="er-input" type="date" name="joining_date" value="<?= er1_esc($employee['joining_date'] ?? ''); ?>" data-er-req="profile">
                                </div>
                                <div class="er-form-field is-full">
                                    <label>Work Email</label>
                                    <input class="er-input" type="email" name="work_email" maxlength="190" value="<?= er1_esc($employee['work_email'] ?? ''); ?>">
                                </div>
                                <div class="er-form-field is-full">
                                    <label>Personal Email</label>
                                    <input class="er-input" type="email" name="personal_email" maxlength="190" value="<?= er1_esc($employee['personal_email'] ?? ''); ?>">
                                </div>
                                <div class="er-form-field">
                                    <label>Mobile</label>
                                    <input class="er-input" name="mobile" maxlength="40" value="<?= er1_esc($employee['mobile'] ?? ''); ?>">
                                </div>
                                <div class="er-form-field">
                                    <label>Employment Type</label>
                                    <select class="er-select" name="employment_type" data-er-req="profile">
                                        <?php foreach (array('full_time' => 'Full Time', 'part_time' => 'Part Time', 'contract' => 'Contract', 'intern' => 'Intern', 'consultant' => 'Consultant') as $value => $label): ?>
                                            <option value="<?= er1_esc($value); ?>" <?= strtolower((string) ($employee['employment_type'] ?? '')) === $value ? 'selected' : ''; ?>><?= er1_esc($label); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <?php if ($canAssignAdditionalBranches): ?>
                                <div class="er-form-field is-full">
                                    <label>Additional Branches</label>
                                    <select class="er-select" name="additional_branch_ids[]" multiple size="<?= min(5, max(2, count($branchOptions))); ?>">
                                        <?php foreach ($branchOptions as $id => $label): ?>
                                            <?php if ($id === $primaryBranchId) { continue; } ?>
                                            <option value="<?= er1_esc($id); ?>" <?= in_array($id, $additionalBranchIds, true) ? 'selected' : ''; ?>><?= er1_esc($label); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small>Extra branches for HR/manager access. Primary branch stays separate.</small>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="er-form-note">Identity/access changes stay under Identity &amp; Access. Exit status is controlled by Exit Management.</div>
                        </div>
                    <?php endif; ?>

                    <?php if ($canStartMovement): ?>
                        <div class="er-employment-panel" data-er-employment-panel="assignment" hidden>
                            <div class="er-fill-title"><span class="er-fill-icon"><i data-lucide="briefcase-business"></i></span> Assignment change</div>
                            <div class="er-form-grid">
                                <div class="er-form-field is-full">
                                    <label>Change Type</label>
                                    <select class="er-select" name="movement_type" data-er-movement-type data-er-req="assignment">
                                        <option value="">Select employment change</option>
                                        <option value="promotion">Promotion</option>
                                        <option value="transfer">Transfer</option>
                                        <option value="department_change">Department Change</option>
                                        <option value="designation_change">Designation Change</option>
                                        <option value="manager_change">Reporting Manager Change</option>
                                    </select>
                                </div>
                                <div class="er-form-field is-full" data-er-movement-target="branch" hidden>
                                    <label>New Branch</label>
                                    <select class="er-select" name="branch_id" data-er-movement-branch>
                                        <option value="">Select branch</option>
                                    </select>
                                </div>
                                <div class="er-form-field is-full" data-er-movement-target="department" hidden>
                                    <label>New Department</label>
                                    <select class="er-select" name="department_id" data-er-movement-department>
                                        <option value="">Select department</option>
                                    </select>
                                </div>
                                <div class="er-form-field is-full" data-er-movement-target="designation" hidden>
                                    <label>New Designation</label>
                                    <select class="er-select" name="designation_id" data-er-movement-designation>
                                        <option value="">Select designation</option>
                                    </select>
                                </div>
                                <div class="er-form-field is-full" data-er-movement-target="manager" hidden>
                                    <label>New Reporting Manager</label>
                                    <select class="er-select" name="manager_user_id" data-er-movement-manager>
                                        <option value="">Select reporting manager</option>
                                    </select>
                                </div>
                                <div class="er-form-field is-full">
                                    <label>Reason / Note</label>
                                    <textarea class="er-input" name="reason" rows="4" maxlength="1500" data-er-req="assignment" placeholder="Why is this employment change being made?"></textarea>
                                </div>
                            </div>
                            <div class="er-form-note">Applied with today's effective date and written to assignment/audit history.</div>
                        </div>
                    <?php endif; ?>

                    <?php if ($canMakeInactive || $canReactivate): ?>
                        <div class="er-employment-panel" data-er-employment-panel="status" hidden>
                            <div class="er-fill-title"><span class="er-fill-icon"><i data-lucide="user-cog"></i></span> Employment status</div>
                            <div class="er-form-note" data-er-status-copy>
                                <?php if ($canMakeInactive): ?>
                                    Inactive employees keep history, documents and Factor identity. HRMS login participation is disabled. Exit/resignation still uses Exit Management.
                                <?php else: ?>
                                    Reactivation restores HRMS employment eligibility when department and capacity rules allow. Login access is not restored automatically.
                                <?php endif; ?>
                            </div>
                            <div class="er-form-grid">
                                <div class="er-form-field is-full">
                                    <label>Reason (required)</label>
                                    <textarea class="er-input" name="change_reason" rows="4" maxlength="500" data-er-req="status" placeholder="Describe why this employment status is changing"></textarea>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </template>
        <?php endif; ?>

    <?php endif; ?>

    <div class="er-asset-backdrop" data-er-asset-backdrop hidden></div>
    <aside class="er-asset-drawer" data-er-asset-drawer hidden aria-label="Employee bank or document form">
        <div class="er-asset-head">
            <div>
                <h3 data-er-asset-title>Employee Asset</h3>
                <p data-er-asset-copy>Stored against the employee's verified eFactor identity.</p>
            </div>
            <button type="button" class="er-btn" data-er-asset-close aria-label="Close"><i data-lucide="x"></i></button>
        </div>

        <form data-er-asset-form enctype="multipart/form-data">
            <div class="er-asset-body" data-er-asset-body></div>
            <div class="er-asset-foot">
                <button type="button" class="er-btn" data-er-asset-close>Cancel</button>
                <button type="submit" class="er-btn is-primary" data-er-asset-save>Save</button>
            </div>
        </form>
    </aside>

    <template data-er-asset-template="bank">
        <input type="hidden" name="bank_account_id" value="">
        <div class="er-fill-title"><span class="er-fill-icon"><i data-lucide="landmark"></i></span> Bank account</div>
        <div class="er-form-grid">
            <div class="er-form-field is-full">
                <label>Account Holder Name</label>
                <input class="er-input" name="account_holder_name" maxlength="190" required>
            </div>

            <div class="er-form-field">
                <label>Bank Name</label>
                <input class="er-input" name="bank_name" maxlength="190" required>
            </div>

            <div class="er-form-field">
                <label>Branch</label>
                <input class="er-input" name="branch_name" maxlength="190">
            </div>

            <div class="er-form-field">
                <label>IFSC Code</label>
                <input class="er-input" name="ifsc_code" maxlength="11" placeholder="ABCD0123456" required>
            </div>

            <div class="er-form-field">
                <label>Account Type</label>
                <select class="er-select" name="account_type">
                    <option value="salary">Salary</option>
                    <option value="savings">Savings</option>
                    <option value="current">Current</option>
                    <option value="nre">NRE</option>
                    <option value="nro">NRO</option>
                    <option value="other">Other</option>
                </select>
            </div>

            <div class="er-form-field">
                <label>Account Number</label>
                <input class="er-input" name="account_number" maxlength="32" autocomplete="off">
            </div>

            <div class="er-form-field">
                <label>Confirm Account Number</label>
                <input class="er-input" name="confirm_account_number" maxlength="32" autocomplete="off">
            </div>

            <?php if ($canManageFactorAssets): ?>
                <div class="er-form-field">
                    <label>Payroll Credit</label>
                    <select class="er-select" name="allow_payroll_credit">
                        <option value="0">Disabled</option>
                        <option value="1">Enabled</option>
                    </select>
                </div>

                <div class="er-form-field">
                    <label>Primary Payroll Account</label>
                    <select class="er-select" name="is_primary_payroll">
                        <option value="0">No</option>
                        <option value="1">Yes</option>
                    </select>
                </div>
            <?php else: ?>
                <div class="er-form-field is-full">
                    <label>Use for Payroll</label>
                    <select class="er-select" name="is_primary_payroll">
                        <option value="1">Request as payroll account</option>
                        <option value="0">Do not request</option>
                    </select>
                </div>
            <?php endif; ?>
        </div>

        <div class="er-form-note">
            For an existing account, leave Account Number fields blank to keep the protected number unchanged. Employee self-submissions are marked pending for HR/Payroll verification.
        </div>
    </template>

    <template data-er-asset-template="document">
        <input type="hidden" name="document_id" value="">
        <div class="er-fill-title"><span class="er-fill-icon"><i data-lucide="files"></i></span> Document</div>
        <div class="er-form-grid">
            <div class="er-form-field is-full">
                <label>Document Type</label>
                <select class="er-select" name="document_type_code" required>
                    <option value="">Select document type</option>
                    <?php foreach ($documentTypes as $type): ?>
                        <?php
                            $typeCode = trim((string) ($type['document_type_code'] ?? ''));
                            $typeName = trim((string) ($type['document_type_name'] ?? ''));
                            if ($typeCode === '') {
                                continue;
                            }
                        ?>
                        <option value="<?= er1_esc($typeCode); ?>">
                            <?= er1_esc($typeName !== '' ? $typeName : er1_label($typeCode)); ?>
                        </option>
                    <?php endforeach; ?>
                    <option value="custom">Other / Custom</option>
                </select>
            </div>

            <div class="er-form-field is-full">
                <label>Document Number <span class="er-inline-note">(optional)</span></label>
                <input class="er-input" name="document_number" maxlength="120" autocomplete="off">
            </div>

            <div class="er-form-field">
                <label>Issue Date</label>
                <input class="er-input" type="date" name="issue_date">
            </div>

            <div class="er-form-field">
                <label>Expiry Date</label>
                <input class="er-input" type="date" name="expiry_date">
            </div>

            <div class="er-form-field">
                <label>Issue Country</label>
                <input class="er-input" name="issue_country" maxlength="100" value="IN">
            </div>

            <div class="er-form-field">
                <label>Issue State</label>
                <input class="er-input" name="issue_state" maxlength="120">
            </div>

            <div class="er-form-field is-full">
                <label>PDF / Image File</label>
                <input class="er-input" type="file" name="document_file" accept=".pdf,.jpg,.jpeg,.png,.webp" required>
            </div>
        </div>

        <div class="er-form-note">
            Documents are stored through the existing eFactor personal-document storage contract and keep their existing verification state/workflow.
        </div>
    </template>

    <?php if (!empty($isOwnProfile)): ?>
        <div class="er-attendance-backdrop" data-er-attendance-backdrop hidden></div>
        <div class="er-attendance-dialog" data-er-attendance-dialog hidden role="dialog" aria-modal="true">
            <div class="er-attendance-dialog-head">
                <h3 data-er-attendance-dialog-title>Self Attendance</h3>
                <button type="button" class="er-btn" data-er-attendance-close aria-label="Close"><i data-lucide="x"></i></button>
            </div>

            <div class="er-attendance-dialog-body">
                <div class="er-proof-grid">
                    <section class="er-proof" data-er-photo-proof>
                        <strong>Live photo</strong>
                        <p>Use the device camera only when this attendance action asks for a photo.</p>
                        <video class="er-camera" data-er-camera autoplay playsinline muted></video>
                        <img class="er-photo-preview" data-er-photo-preview alt="Captured attendance photo" hidden>
                        <div class="er-proof-actions">
                            <button type="button" class="er-btn" data-er-camera-start><i data-lucide="camera"></i>Start Camera</button>
                            <button type="button" class="er-btn" data-er-photo-capture disabled><i data-lucide="scan-face"></i>Capture</button>
                            <button type="button" class="er-btn" data-er-photo-retake hidden><i data-lucide="refresh-cw"></i>Retake</button>
                        </div>
                        <div class="er-proof-state" data-er-photo-state>Waiting for live photo.</div>
                    </section>
                </div>

                <div class="er-attendance-error" data-er-attendance-error hidden></div>
            </div>

            <div class="er-attendance-dialog-foot">
                <button type="button" class="er-btn" data-er-attendance-close>Cancel</button>
                <button type="button" class="er-btn" data-er-attendance-submit disabled>
                    <i data-lucide="shield-check"></i>
                    <span>Submit Attendance</span>
                </button>
            </div>
        </div>
    <?php endif; ?>

    <style>
      /* Mobile profile workspace. Existing tabs and permission guards remain the only source of controls. */
      html.hrms-phone-view .employee-record-v1 {padding:8px;gap:8px;}
html.hrms-phone-view .employee-record-v1 .er-shell {gap:8px;}
html.hrms-phone-view .employee-record-v1 .er-hero {display:grid;grid-template-columns:minmax(0,1fr);padding:16px;gap:12px;align-items:stretch;min-height:0;}
html.hrms-phone-view .employee-record-v1 .er-hero-copy,html.hrms-phone-view .employee-record-v1 .er-person {align-items:flex-start;gap:12px;}
html.hrms-phone-view .employee-record-v1 .er-avatar {width:44px;height:44px;flex-basis:44px;border-radius:10px;}
html.hrms-phone-view .employee-record-v1 .er-kicker {font-size:9.5px;margin-bottom:3px;}
html.hrms-phone-view .employee-record-v1 .er-person-copy h1,html.hrms-phone-view .employee-record-v1 .er-person-copy h2 {font-size:22px;line-height:1.15;overflow-wrap:anywhere;}
html.hrms-phone-view .employee-record-v1 .er-person-copy p {font-size:12px;line-height:1.4;overflow-wrap:anywhere;}
html.hrms-phone-view .employee-record-v1 .er-chips {gap:5px;flex-wrap:wrap;}
html.hrms-phone-view .employee-record-v1 .er-chip {white-space:normal;max-width:100%;border-radius:7px;}
html.hrms-phone-view .employee-record-v1 .er-hero-actions {display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;width:100%;}
html.hrms-phone-view .employee-record-v1 .er-hero-actions .er-btn {width:100%;min-width:0;min-height:44px;padding:0 12px;font-size:12px;white-space:normal;line-height:1.25;}
html.hrms-phone-view .employee-record-v1 .er-hero-actions .er-btn svg,html.hrms-phone-view .employee-record-v1 .er-tab svg {flex:none;}
html.hrms-phone-view .employee-record-v1 .er-hero-actions .er-btn:only-child,html.hrms-phone-view .employee-record-v1 .er-hero-actions .er-btn.is-primary:only-child {grid-column:1/-1;}
html.hrms-phone-view .employee-record-v1 .er-panel {min-width:0;overflow:visible;}
html.hrms-phone-view .employee-record-v1 .er-tabs {display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:4px;padding:6px;min-height:0;overflow:visible;border-radius:8px 8px 0 0;}
html.hrms-phone-view .employee-record-v1 .er-tab {width:100%;height:auto;min-height:42px;justify-content:flex-start;text-align:left;padding:6px 8px;font-size:12px;line-height:1.3;white-space:normal;border-radius:6px;}
html.hrms-phone-view .employee-record-v1 .er-panel-body {padding:8px;min-width:0;}
html.hrms-phone-view .employee-record-v1 .er-tab-panel {min-width:0;}
html.hrms-phone-view .employee-record-v1 .er-grid,html.hrms-phone-view .employee-record-v1 .er-overview-grid,html.hrms-phone-view .employee-record-v1 .er-insights-grid,html.hrms-phone-view .employee-record-v1 .er-att-photo-shell,html.hrms-phone-view .employee-record-v1 .er-v2-guided-grid,html.hrms-phone-view .employee-record-v1 .er-attendance,html.hrms-phone-view .employee-record-v1 .er-form-grid,html.hrms-phone-view .employee-record-v1 .er-fill-grid,html.hrms-phone-view .employee-record-v1 .er-setup-groups,html.hrms-phone-view .employee-record-v1 .er-bank-summary,html.hrms-phone-view .employee-record-v1 .er-proof-grid,html.hrms-phone-view .employee-record-v1 .er-identity-form {grid-template-columns:minmax(0,1fr);gap:8px;}
html.hrms-phone-view .employee-record-v1 .er-overview-card:last-child,html.hrms-phone-view .employee-record-v1 .er-card.is-full,html.hrms-phone-view .employee-record-v1 .er-form-field.is-full {grid-column:auto;}
html.hrms-phone-view .employee-record-v1 .er-summary-strip,html.hrms-phone-view .employee-record-v1 .er-completion-steps,html.hrms-phone-view .employee-record-v1 .er-setup-metrics,html.hrms-phone-view .employee-record-v1 .er-module-strip,html.hrms-phone-view .employee-record-v1 .er-insight-modules,html.hrms-phone-view .employee-record-v1 .er-metric-grid,html.hrms-phone-view .employee-record-v1 .er-icl-metrics,html.hrms-phone-view .employee-record-v1 .er-attendance-times {grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;}
html.hrms-phone-view .employee-record-v1 .er-fields,html.hrms-phone-view .employee-record-v1 .er-snapshot-grid {grid-template-columns:minmax(0,1fr);}
html.hrms-phone-view .employee-record-v1 .er-field,html.hrms-phone-view .employee-record-v1 .er-snapshot-item {border-right:0;padding:9px 10px;min-width:0;overflow-wrap:anywhere;}
html.hrms-phone-view .employee-record-v1 .er-field-value,html.hrms-phone-view .employee-record-v1 .er-snapshot-item strong,html.hrms-phone-view .employee-record-v1 .er-overview-title,html.hrms-phone-view .employee-record-v1 .er-module-card strong,html.hrms-phone-view .employee-record-v1 .er-module-card small,html.hrms-phone-view .employee-record-v1 .er-insight-module strong {white-space:normal;overflow-wrap:anywhere;}
html.hrms-phone-view .employee-record-v1 .er-card,html.hrms-phone-view .employee-record-v1 .er-overview-card,html.hrms-phone-view .employee-record-v1 .er-insights-card,html.hrms-phone-view .employee-record-v1 .er-setup-card,html.hrms-phone-view .employee-record-v1 .er-fill-section,html.hrms-phone-view .employee-record-v1 .er-att-photo-card {min-width:0;}
html.hrms-phone-view .employee-record-v1 .er-card-head,html.hrms-phone-view .employee-record-v1 .er-setup-head,html.hrms-phone-view .employee-record-v1 .er-tab-actions,html.hrms-phone-view .employee-record-v1 .er-att-photo-card,html.hrms-phone-view .employee-record-v1 .er-fill-section {padding:12px;gap:8px;}
html.hrms-phone-view .employee-record-v1 .er-setup-head,html.hrms-phone-view .employee-record-v1 .er-tab-actions {flex-direction:column;align-items:stretch;}
html.hrms-phone-view .employee-record-v1 .er-setup-head h3 {font-size:18px;}
html.hrms-phone-view .employee-record-v1 .er-setup-toggle {gap:8px;min-height:44px;white-space:normal;flex-wrap:wrap;}
html.hrms-phone-view .employee-record-v1 .er-setup-toggle .er-setup-copy {flex:1 1 calc(100% - 44px);min-width:0;overflow-wrap:anywhere;}
html.hrms-phone-view .employee-record-v1 .er-setup-toggle .er-chip {margin-left:28px;}
html.hrms-phone-view .employee-record-v1 .er-setup-toggle > svg {flex:none;}

html.hrms-phone-view .employee-record-v1 .er-setup-overview .er-icl-metrics {padding:8px;}
html.hrms-phone-view .employee-record-v1 .er-setup-overview .er-overview-title {padding:10px;}
html.hrms-phone-view .employee-record-v1 .er-module-card,html.hrms-phone-view .employee-record-v1 .er-insight-module,html.hrms-phone-view .employee-record-v1 .er-setup-metric {padding:10px;min-width:0;}
html.hrms-phone-view .employee-record-v1 .er-module-card-head {white-space:normal;}
html.hrms-phone-view .employee-record-v1 .er-list-row,html.hrms-phone-view .employee-record-v1 .er-bank-card,html.hrms-phone-view .employee-record-v1 .er-doc-row {grid-template-columns:minmax(0,1fr);gap:8px;}
html.hrms-phone-view .employee-record-v1 .er-btn {min-height:42px;max-width:100%;white-space:normal;}
html.hrms-phone-view .employee-record-v1 .er-input,html.hrms-phone-view .employee-record-v1 .er-select,html.hrms-phone-view .employee-record-v1 .er-identity-control input,html.hrms-phone-view .employee-record-v1 .er-v2-access-settings select,html.hrms-phone-view .employee-record-v1 .er-v2-lookup-form select {min-width:0;max-width:100%;min-height:44px;font-size:16px;}
html.hrms-phone-view .employee-record-v1 .er-v2-page-intro {gap:8px;padding:12px;margin-bottom:8px;}
html.hrms-phone-view .employee-record-v1 .er-v2-page-mark {width:34px;height:34px;}
html.hrms-phone-view .employee-record-v1 .er-v2-page-copy h2 {font-size:17px;}
html.hrms-phone-view .employee-record-v1 .er-v2-live-pill {width:100%;justify-content:center;}
html.hrms-phone-view .employee-record-v1 .er-v2-guided-head {padding:12px;}
html.hrms-phone-view .employee-record-v1 .er-v2-guided-head p {margin:6px 0 0;}
html.hrms-phone-view .employee-record-v1 .er-v2-linked-summary,html.hrms-phone-view .employee-record-v1 .er-v2-pending-copy,html.hrms-phone-view .employee-record-v1 .er-v2-identity-form,html.hrms-phone-view .employee-record-v1 .er-v2-access-progress,html.hrms-phone-view .employee-record-v1 .er-v2-access-settings,html.hrms-phone-view .employee-record-v1 .er-v2-access-actions,html.hrms-phone-view .employee-record-v1 .er-v2-access-meta {margin:10px;}
html.hrms-phone-view .employee-record-v1 .er-v2-linked-summary .er-field {display:grid;grid-template-columns:minmax(0,1fr);gap:3px;}
html.hrms-phone-view .employee-record-v1 .er-v2-linked-summary .er-field-value {max-width:none;text-align:left;}
html.hrms-phone-view .employee-record-v1 .er-v2-access-meta {grid-template-columns:minmax(0,1fr);}
html.hrms-phone-view .employee-record-v1 .er-v2-access-actions button,html.hrms-phone-view .employee-record-v1 .er-v2-identity-form .er-identity-actions .er-btn {flex:1 1 100%;width:100%;min-height:44px;}
html.hrms-phone-view .employee-record-v1 .er-lookup-row {flex-direction:column;align-items:stretch;}
html.hrms-phone-view .employee-record-v1 .er-lookup-row .er-btn {width:100%;}
html.hrms-phone-view .employee-record-v1 .er-lookup-methods {grid-template-columns:repeat(2,minmax(0,1fr));}
html.hrms-phone-view .employee-record-v1 .er-relink-modal {padding:8px;}
html.hrms-phone-view .employee-record-v1 .er-relink-dialog {max-height:calc(100vh - 16px);max-height:calc(100dvh - 16px);overflow:auto;padding:14px;}
html.hrms-phone-view .employee-record-v1 .er-relink-actions {flex-wrap:wrap;}
html.hrms-phone-view .employee-record-v1 .er-relink-actions .er-btn {flex:1 1 120px;}
html.hrms-phone-view .employee-record-v1 .er-asset-drawer {width:100%;max-width:100%;border-left:0;padding:var(--hrms-safe-top,0px) var(--hrms-safe-right,0px) var(--hrms-safe-bottom,0px) var(--hrms-safe-left,0px);}
html.hrms-phone-view .employee-record-v1 .er-asset-head,html.hrms-phone-view .employee-record-v1 .er-asset-body,html.hrms-phone-view .employee-record-v1 .er-asset-foot {padding:10px;gap:8px;}
html.hrms-phone-view .employee-record-v1 .er-asset-foot .er-btn {flex:1 1 0;min-width:0;}
html.hrms-phone-view .employee-record-v1 .er-payslip-list {max-height:none;overflow-x:auto;}
html.hrms-phone-view .employee-record-v1 .er-payslip-table {min-width:0;}
html.hrms-phone-view .employee-record-v1 .er-payslip-table th,html.hrms-phone-view .employee-record-v1 .er-payslip-table td {white-space:normal;overflow-wrap:anywhere;padding:7px 5px;}
html.hrms-phone-view .employee-record-v1 .er-face-modal {padding:8px;align-items:center;}
html.hrms-phone-view .employee-record-v1 .er-face-modal-card {width:100%;max-height:calc(100vh - 16px);max-height:calc(100dvh - 16px);border-radius:8px;}
html.hrms-phone-view .employee-record-v1 .er-face-modal-foot {flex-wrap:wrap;}
html.hrms-phone-view .employee-record-v1 .er-face-modal-foot .er-btn {flex:1 1 120px;}
html.hrms-phone-view .employee-record-v1 .er-attendance-dialog {max-width:calc(100% - 16px);}
html.hrms-phone-view .employee-record-v1 .er-access {padding:12px;}

/* Mobile V2: compact section navigation, readable setup rows and self-profile cards. */
.employee-record-v1 .er-phone-section-picker {display:none;}

html.hrms-phone-view .employee-record-v1 .er-phone-section-picker:not([hidden]) {display:grid;gap:4px;padding:9px 10px;border-bottom:1px solid var(--er-border);background:var(--er-surface-soft);}
html.hrms-phone-view .employee-record-v1 .er-phone-section-picker label {font-size:11px;font-weight:600;color:var(--er-muted);}
html.hrms-phone-view .employee-record-v1 .er-phone-section-picker select {width:100%;min-width:0;min-height:44px;font-weight:600;}
html.hrms-phone-view .employee-record-v1 .er-tabs {display:flex;flex-wrap:nowrap;gap:4px;overflow-x:auto;min-height:0;padding:6px;}
html.hrms-phone-view .employee-record-v1 .er-tab {width:auto;flex:0 0 auto;min-height:44px;white-space:nowrap;}
html.hrms-phone-view .employee-record-v1 .er-panel-body {padding:8px;}
html.hrms-phone-view .employee-record-v1 .er-person-copy {min-width:0;flex:1;}
html.hrms-phone-view .employee-record-v1 .er-hero-actions:empty {display:none;}
html.hrms-phone-view .employee-record-v1 .er-hero-actions .er-btn:only-child {grid-column:1/-1;}
html.hrms-phone-view .employee-record-v1 .er-overview-title,
html.hrms-phone-view .employee-record-v1 .er-insight-title {flex-wrap:wrap;gap:7px;}
html.hrms-phone-view .employee-record-v1 .er-setup-overview .er-overview-title {display:grid;grid-template-columns:minmax(0,1fr);align-items:stretch;padding:10px;}
html.hrms-phone-view .employee-record-v1 .er-setup-overview .er-overview-title .er-btn {width:100%;min-width:0;}
html.hrms-phone-view .employee-record-v1 .er-icl-metrics {grid-template-columns:minmax(0,1fr);gap:6px;margin-bottom:10px;}
html.hrms-phone-view .employee-record-v1 .er-setup-overview .er-icl-metrics {padding:8px;margin-bottom:0;}
html.hrms-phone-view .employee-record-v1 .er-icl-metric {grid-template-columns:32px minmax(0,1fr);gap:10px;min-height:64px;padding:10px;align-items:start;}
html.hrms-phone-view .employee-record-v1 .er-icl-icon {width:32px;height:32px;border-radius:6px;}
html.hrms-phone-view .employee-record-v1 .er-icl-copy span {font-size:12px;line-height:1.3;}
html.hrms-phone-view .employee-record-v1 .er-icl-copy strong {font-size:14px;line-height:1.35;overflow-wrap:anywhere;}
html.hrms-phone-view .employee-record-v1 .er-icl-copy small {font-size:11.5px;line-height:1.45;overflow-wrap:anywhere;}
html.hrms-phone-view .employee-record-v1 .er-setup-head > div:last-child {display:flex;align-items:flex-start;flex-wrap:wrap;gap:8px;}
html.hrms-phone-view .employee-record-v1 .er-setup-head > div:last-child .er-btn {flex:1 1 100%;}
html.hrms-phone-view .employee-record-v1 .er-setup-toggle {display:grid;grid-template-columns:20px minmax(0,1fr) auto;gap:7px;padding:10px;align-items:start;}
html.hrms-phone-view .employee-record-v1 .er-setup-toggle .er-setup-copy {grid-column:2;min-width:0;}
html.hrms-phone-view .employee-record-v1 .er-setup-toggle .er-chip {grid-column:2;grid-row:2;margin:0;justify-self:start;white-space:normal;}
html.hrms-phone-view .employee-record-v1 .er-setup-toggle > :last-child:not(.er-chip) {grid-column:3;grid-row:1;}
html.hrms-phone-view .employee-record-v1 .er-setup-body {padding:0 8px 8px;}
html.hrms-phone-view .employee-record-v1 .er-tab-actions {padding:0;gap:8px;}
html.hrms-phone-view .employee-record-v1 .er-tab-actions .er-btn {width:100%;}
html.hrms-phone-view .employee-record-v1 .er-overview-card:not(.er-setup-overview),
html.hrms-phone-view .employee-record-v1 .er-insight-card-body,
html.hrms-phone-view .employee-record-v1 .er-completion {padding:10px;}
html.hrms-phone-view .employee-record-v1 .er-completion-steps {grid-template-columns:minmax(0,1fr);gap:5px;}
html.hrms-phone-view .employee-record-v1 .er-completion-step span {font-size:12px;}
html.hrms-phone-view .employee-record-v1 .er-module-card strong,
html.hrms-phone-view .employee-record-v1 .er-insight-module strong {font-size:16px;line-height:1.25;overflow-wrap:anywhere;}
html.hrms-phone-view .employee-record-v1 .er-metric,
html.hrms-phone-view .employee-record-v1 .er-summary-item,
html.hrms-phone-view .employee-record-v1 .er-setup-metric {min-width:0;overflow-wrap:anywhere;}
html.hrms-phone-view .employee-record-v1 .er-insight-card-head,
html.hrms-phone-view .employee-record-v1 .er-open-item {flex-wrap:wrap;align-items:flex-start;}
html.hrms-phone-view .employee-record-v1 .er-open-item-copy,
html.hrms-phone-view .employee-record-v1 .er-insight-card-head > strong {min-width:0;overflow-wrap:anywhere;}
html.hrms-phone-view .employee-record-v1 .er-link-btn,
html.hrms-phone-view .employee-record-v1 .er-file-link {min-height:40px;white-space:normal;max-width:100%;overflow-wrap:anywhere;}
html.hrms-phone-view .employee-record-v1 .er-bank-meta,
html.hrms-phone-view .employee-record-v1 .er-list-main,
html.hrms-phone-view .employee-record-v1 .er-doc-row,
html.hrms-phone-view .employee-record-v1 .er-person-role > div {min-width:0;overflow-wrap:anywhere;}
html.hrms-phone-view .employee-record-v1 .er-fill-actions,
html.hrms-phone-view .employee-record-v1 .er-payslip-actions {flex-wrap:wrap;}
html.hrms-phone-view .employee-record-v1 .er-fill-actions .er-btn {flex:1 1 130px;}
html.hrms-phone-view .employee-record-v1 .er-fill-field.is-full {grid-column:1/-1;}
html.hrms-phone-view .employee-record-v1 .er-asset-body .er-form-grid,
html.hrms-phone-view .employee-record-v1 [data-er-manage-body] .er-form-grid {padding:10px;}
html.hrms-phone-view .employee-record-v1 .er-attendance-action {width:100%;min-width:0;}
html.hrms-phone-view .employee-record-v1 .er-attendance-dialog {width:calc(100% - 16px);max-height:calc(100dvh - 16px);}
html.hrms-phone-view .employee-record-v1 .er-attendance-dialog-foot {flex-wrap:wrap;padding:9px;}
html.hrms-phone-view .employee-record-v1 .er-attendance-dialog-foot .er-btn {flex:1 1 110px;min-width:0;}
html.hrms-phone-view .employee-record-v1 .er-attendance-dialog-body {padding:10px;}
html.hrms-phone-view .employee-record-v1 .er-att-photo-row {gap:8px;flex-wrap:wrap;overflow-wrap:anywhere;}
html.hrms-phone-view .employee-record-v1 .er-att-photo-row strong {min-width:0;max-width:100%;overflow-wrap:anywhere;}
html.hrms-phone-view .employee-record-v1 .er-face-more {flex:1 1 130px;min-width:0;}
html.hrms-phone-view .employee-record-v1 .er-face-more > .er-btn {width:100%;}
html.hrms-phone-view .employee-record-v1 .er-face-menu {max-width:100%;min-width:0;}
html.hrms-phone-view .employee-record-v1 .er-payslip-list {max-height:none;overflow:visible;}
html.hrms-phone-view .employee-record-v1 .er-setup-register,
html.hrms-phone-view .employee-record-v1 .er-setup-register tbody {display:block;width:100%;}
html.hrms-phone-view .employee-record-v1 .er-setup-register thead {position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);}
html.hrms-phone-view .employee-record-v1 .er-setup-register tr {display:grid;grid-template-columns:minmax(0,1fr);border:1px solid var(--er-border);border-radius:8px;margin-bottom:8px;overflow:hidden;}
html.hrms-phone-view .employee-record-v1 .er-setup-register td[data-er-cell] {display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:8px;align-items:center;padding:8px 10px;text-align:right;overflow-wrap:anywhere;}
html.hrms-phone-view .employee-record-v1 .er-setup-register td[data-er-cell]::before {content:attr(data-er-cell);color:var(--er-muted);font-size:11px;text-align:left;}
html.hrms-phone-view .employee-record-v1 .er-setup-register td:last-child {border-bottom:0;}
html.hrms-phone-view .employee-record-v1 .er-setup-body .er-setup-metrics,
html.hrms-phone-view .employee-record-v1 [data-er-readiness] .er-metric-grid {grid-template-columns:minmax(0,1fr);gap:6px;}
html.hrms-phone-view .employee-record-v1 .er-setup-card {scroll-margin-top:8px;}

html.hrms-phone-view .employee-record-v1 .er-payslip-table,
html.hrms-phone-view .employee-record-v1 .er-payslip-table tbody {display:block;width:100%;}
html.hrms-phone-view .employee-record-v1 .er-payslip-table thead {position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);}
html.hrms-phone-view .employee-record-v1 .er-payslip-table tr {display:grid;grid-template-columns:minmax(0,1fr);border:1px solid var(--er-border);border-radius:8px;margin-bottom:8px;overflow:hidden;}
html.hrms-phone-view .employee-record-v1 .er-payslip-table td[data-er-cell] {display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:8px;align-items:center;padding:8px 10px;text-align:right;line-height:1.4;}
html.hrms-phone-view .employee-record-v1 .er-payslip-table td[data-er-cell]::before {content:attr(data-er-cell);color:var(--er-muted);font-size:11px;text-align:left;}
html.hrms-phone-view .employee-record-v1 .er-payslip-table td[data-er-cell="PDF"] {display:block;border-bottom:0;}
html.hrms-phone-view .employee-record-v1 .er-payslip-table td[data-er-cell="PDF"]::before {display:none;}
html.hrms-phone-view .employee-record-v1 .er-payslip-table td[data-er-cell="PDF"] .er-link-btn {width:100%;}
html.hrms-phone-view .employee-record-v1.er-phone-picker-ready .er-tabs {display:none;}
html.hrms-phone-view .employee-record-v1[data-is-own-profile="1"] .er-person-copy h2 {font-size:20px;}
    </style>
    <script>
        (function () {
            "use strict";

            var root = document.querySelector("[data-employee-record-v1]");
            if (!root || root.dataset.bound === "1") return;
            root.dataset.bound = "1";

            function refreshIcons() {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.refreshIcons === "function") {
                    window.HRMS_ADMIN.refreshIcons();
                } else if (window.lucide && typeof window.lucide.createIcons === "function") {
                    window.lucide.createIcons();
                }
            }

            function erToast(message, type) {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === "function") {
                    window.HRMS_ADMIN.showToast(message, type || "info");
                    return;
                }
                if (window.console) console.log(message);
            }

            var lifecyclePending = null;
            var lifecycleInFlight = false;
            var lifecycleModal = root.querySelector("[data-er-lifecycle-modal]");
            var lifecycleBackdrop = root.querySelector("[data-er-lifecycle-backdrop]");

            function closeEmployeeLifecycle() {
                lifecyclePending = null;
                if (lifecycleModal) lifecycleModal.hidden = true;
                if (lifecycleBackdrop) lifecycleBackdrop.hidden = true;
            }

            function openEmployeeLifecycle(nextStatus) {
                if (!lifecycleModal) return;
                var employeeId = parseInt(root.getAttribute("data-employee-id") || "0", 10) || 0;
                if (employeeId <= 0) return;
                lifecyclePending = {
                    employeeId: employeeId,
                    name: root.getAttribute("data-employee-name") || "Employee",
                    code: root.getAttribute("data-employee-code") || "",
                    current: root.getAttribute("data-employment-status") || "",
                    next: nextStatus
                };
                var title = root.querySelector("[data-er-lifecycle-title]");
                var employeeLabel = root.querySelector("[data-er-lifecycle-employee]");
                var currentLabel = root.querySelector("[data-er-lifecycle-current]");
                var nextLabel = root.querySelector("[data-er-lifecycle-next]");
                var copy = root.querySelector("[data-er-lifecycle-copy]");
                var reason = root.querySelector("[data-er-lifecycle-reason]");
                var confirm = root.querySelector("[data-er-lifecycle-confirm]");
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
                    confirm.classList.toggle("is-danger", nextStatus !== "active");
                    confirm.classList.toggle("is-primary", nextStatus === "active");
                    confirm.textContent = nextStatus === "active" ? "Reactivate" : "Make Inactive";
                }
                lifecycleModal.hidden = false;
                if (lifecycleBackdrop) lifecycleBackdrop.hidden = false;
                if (reason) reason.focus();
            }

            function submitEmployeeLifecycle() {
                if (!lifecyclePending || lifecycleInFlight) return;
                var reasonField = root.querySelector("[data-er-lifecycle-reason]");
                var reason = reasonField ? String(reasonField.value || "").trim() : "";
                if (reason.length < 3) {
                    erToast("Enter a reason for this employment status change.", "error");
                    if (reasonField) reasonField.focus();
                    return;
                }
                var endpoint = root.getAttribute("data-employee-lifecycle-url") || "";
                if (!endpoint) {
                    erToast("Lifecycle endpoint is not configured.", "error");
                    return;
                }
                lifecycleInFlight = true;
                var confirm = root.querySelector("[data-er-lifecycle-confirm]");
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
                fetch((window.HRMS_ADMIN && typeof window.HRMS_ADMIN.appendAuthQuery === "function"
                    ? window.HRMS_ADMIN.appendAuthQuery(endpoint.replace(/\/$/, "") + "/" + lifecyclePending.employeeId)
                    : (endpoint.replace(/\/$/, "") + "/" + lifecyclePending.employeeId)), {
                    method: "POST",
                    credentials: "same-origin",
                    headers: {
                        "Content-Type": "application/json",
                        "X-Requested-With": "XMLHttpRequest",
                        "Accept": "application/json"
                    },
                    body: JSON.stringify(body)
                }).then(function (response) {
                    return response.json().catch(function () { return {}; }).then(function (json) {
                        if (!response.ok || json.success === false) {
                            throw new Error((json && json.message) || "Unable to update employment status.");
                        }
                        return json;
                    });
                }).then(function (json) {
                    erToast((json && json.message) || "Employment status updated.", "success");
                    closeEmployeeLifecycle();
                    if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === "function") {
                        window.HRMS_ADMIN.renderCurrentRoute();
                        return;
                    }
                    window.location.reload();
                }).catch(function (error) {
                    erToast((error && error.message) || "Unable to update employment status.", "error");
                }).then(function () {
                    lifecycleInFlight = false;
                    if (confirm) confirm.disabled = false;
                });
            }

            root.addEventListener("click", function (event) {
                var openBtn = event.target.closest("[data-er-lifecycle-open]");
                if (openBtn) {
                    event.preventDefault();
                    openEmployeeLifecycle(openBtn.getAttribute("data-er-lifecycle-open") || "inactive");
                    return;
                }
                if (event.target.closest("[data-er-lifecycle-close]")) {
                    event.preventDefault();
                    closeEmployeeLifecycle();
                    return;
                }
                if (event.target.closest("[data-er-lifecycle-confirm]")) {
                    event.preventDefault();
                    submitEmployeeLifecycle();
                }
            });
            if (lifecycleBackdrop) lifecycleBackdrop.addEventListener("click", closeEmployeeLifecycle);
            document.addEventListener("keydown", function (event) {
                if (event.key === "Escape" && lifecycleModal && !lifecycleModal.hidden) {
                    closeEmployeeLifecycle();
                }
            });

            var employeeAsset = {
                mode: ""
            };

            function erAssetNode(selector) {
                return root.querySelector(selector);
            }

            function erAssetOpen(mode, source) {
                var drawer = erAssetNode("[data-er-asset-drawer]");
                var backdrop = erAssetNode("[data-er-asset-backdrop]");
                var form = erAssetNode("[data-er-asset-form]");
                var body = erAssetNode("[data-er-asset-body]");
                var template = erAssetNode('[data-er-asset-template="' + mode + '"]');

                if (!drawer || !backdrop || !form || !body || !template) return;

                employeeAsset.mode = mode;
                form.reset();
                body.innerHTML = "";
                body.appendChild(template.content.cloneNode(true));

                source = source || null;

                var title = erAssetNode("[data-er-asset-title]");
                var copy = erAssetNode("[data-er-asset-copy]");

                if (mode === "bank") {
                    if (title) title.textContent = source && source.getAttribute("data-bank-id")
                        ? "Edit Bank Account"
                        : (root.getAttribute("data-is-own-profile") === "1" ? "Submit Bank Change" : "Add Bank Account");
                    if (copy) copy.textContent = "Bank details are stored against the verified eFactor identity.";

                    if (source) {
                        var values = {
                            bank_account_id: source.getAttribute("data-bank-id"),
                            account_holder_name: source.getAttribute("data-holder"),
                            bank_name: source.getAttribute("data-bank"),
                            branch_name: source.getAttribute("data-branch"),
                            ifsc_code: source.getAttribute("data-ifsc"),
                            account_type: source.getAttribute("data-type"),
                            allow_payroll_credit: source.getAttribute("data-payroll"),
                            is_primary_payroll: source.getAttribute("data-primary")
                        };

                        Object.keys(values).forEach(function (name) {
                            var field = form.elements[name];
                            if (field && values[name] != null) {
                                field.value = String(values[name]);
                            }
                        });
                    }
                } else {
                    if (title) title.textContent = source && source.getAttribute("data-document-id")
                        ? "Replace Document"
                        : "Upload Document";
                    if (copy) copy.textContent = "PDF/image documents continue using the existing eFactor document store.";

                    if (source) {
                        var idField = form.elements.document_id;
                        var typeField = form.elements.document_type_code;
                        if (idField) idField.value = source.getAttribute("data-document-id") || "";
                        if (typeField) typeField.value = source.getAttribute("data-document-type") || "";
                    }
                }

                drawer.hidden = false;
                backdrop.hidden = false;
                document.documentElement.classList.add("has-er-asset-drawer");
                refreshIcons();
            }

            function erAssetClose() {
                var drawer = erAssetNode("[data-er-asset-drawer]");
                var backdrop = erAssetNode("[data-er-asset-backdrop]");
                if (drawer) drawer.hidden = true;
                if (backdrop) backdrop.hidden = true;
                document.documentElement.classList.remove("has-er-asset-drawer");
                employeeAsset.mode = "";
            }

            function erAssetData(form) {
                var data = new FormData(form);
                var csrfName = root.getAttribute("data-csrf-name") || "";
                var csrfHash = root.getAttribute("data-csrf-hash") || "";

                if (csrfName && csrfHash && !data.has(csrfName)) {
                    data.append(csrfName, csrfHash);
                }

                if (employeeAsset.mode === "document") {
                    data.append("source_module", "hrms");
                    data.append("source_reference_type", "employee_master_record");
                    data.append(
                        "source_reference_id",
                        root.getAttribute("data-employee-id") || ""
                    );
                }

                return data;
            }

            function erAssetParse(response) {
                return response.text().then(function (text) {
                    var json = null;
                    try { json = text ? JSON.parse(text) : {}; } catch (e) {}

                    if (!response.ok || !json || json.success === false) {
                        var debug = json && json.data && json.data.debug ? json.data.debug : null;
                        try {
                            console.error("[HRMS verify-efactor]", {
                                http: response.status,
                                message: json && json.message ? json.message : "",
                                reason: json && json.data ? (json.data.reason || "") : "",
                                reference: json && json.data ? (json.data.reference || "") : "",
                                debug: debug
                            });
                        } catch (logError) {}
                        var requestError = new Error(
                            json && json.message
                                ? json.message
                                : "Request failed with status " + response.status
                        );
                        if (json && json.data && json.data.error_reference) {
                            requestError.hrmsAccessDebug = {
                                error_reference: String(json.data.error_reference || ''),
                                failed_stage: String(json.data.failed_stage || 'unknown'),
                                retry_safe: false,
                                retry_safety: json.data.retry_safety ? String(json.data.retry_safety) : 'not_established_check_access_first',
                                http_status: response.status
                            };
                        }
                        throw requestError;
                    }

                    return json;
                });
            }

            var employeeManage = {
                mode: "",
                lifecycleStatus: "",
                movementData: null,
                loading: false
            };

            function erManageNode(selector) {
                return root.querySelector(selector);
            }

            function erToast(message, tone) {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === "function") {
                    window.HRMS_ADMIN.showToast(message, tone || "info");
                }
            }

            function erManageSetBusy(busy) {
                employeeManage.loading = !!busy;
                var save = erManageNode("[data-er-manage-save]");
                if (save) save.disabled = employeeManage.loading;
            }

            function erManageOption(select, value, text, attrs) {
                if (!select) return;
                var option = document.createElement("option");
                option.value = String(value || "");
                option.textContent = text || "";
                Object.keys(attrs || {}).forEach(function (key) {
                    option.setAttribute("data-" + key, String(attrs[key] == null ? "" : attrs[key]));
                });
                select.appendChild(option);
            }

            function erManageMovementData() {
                if (employeeManage.movementData) return Promise.resolve(employeeManage.movementData);
                var endpoint = root.getAttribute("data-employee-movement-data-url") || "";
                if (!endpoint) return Promise.reject(new Error("Employment-change data is not available."));

                erManageSetBusy(true);
                return fetch(erAppendAuth(endpoint), {
                    method: "GET",
                    credentials: "same-origin",
                    headers: {
                        "X-Requested-With": "XMLHttpRequest",
                        "Accept": "application/json"
                    }
                })
                    .then(erAssetParse)
                    .then(function (json) {
                        employeeManage.movementData = json && json.data ? json.data : {};
                        return employeeManage.movementData;
                    })
                    .finally(function () { erManageSetBusy(false); });
            }

            function erManagePopulateMovement(data) {
                data = data || {};
                var branch = erManageNode("[data-er-movement-branch]");
                var department = erManageNode("[data-er-movement-department]");
                var designation = erManageNode("[data-er-movement-designation]");
                var manager = erManageNode("[data-er-movement-manager]");
                var currentEmployeeId = root.getAttribute("data-employee-id") || "";

                [branch, department, designation, manager].forEach(function (select) {
                    if (!select) return;
                    while (select.options.length > 1) select.remove(1);
                });

                (data.branches || []).forEach(function (row) {
                    if (String(row.status || "").toLowerCase() !== "active") return;
                    erManageOption(branch, row.id, row.branch_name || "Branch", {});
                });
                (data.departments || []).forEach(function (row) {
                    if (String(row.status || "").toLowerCase() !== "active") return;
                    erManageOption(department, row.id, row.department_name || "Department", {branch: row.branch_id || ""});
                });
                (data.designations || []).forEach(function (row) {
                    if (String(row.status || "").toLowerCase() !== "active") return;
                    erManageOption(designation, row.id, row.designation_name || "Designation", {department: row.department_id || ""});
                });
                (data.employees || []).forEach(function (row) {
                    if (String(row.status || "").toLowerCase() !== "active") return;
                    if (String(row.id || "") === currentEmployeeId) return;
                    var label = row.display_name || "Employee";
                    if (row.designation_name) label += " · " + row.designation_name;
                    erManageOption(manager, row.id, label, {});
                });

                erManageRenderMovement();
            }

            function erManageFilterSelect(select, attr, value) {
                if (!select) return;
                Array.prototype.forEach.call(select.options, function (option, index) {
                    if (index === 0) return;
                    var owner = option.getAttribute("data-" + attr) || "";
                    option.hidden = !!value && owner !== String(value);
                });
                if (select.selectedIndex > 0 && select.options[select.selectedIndex].hidden) {
                    select.value = "";
                }
            }

            function erManageRenderMovement() {
                var typeField = erManageNode("[data-er-movement-type]");
                if (!typeField) return;
                var type = typeField.value || "";
                var branchWrap = erManageNode('[data-er-movement-target="branch"]');
                var departmentWrap = erManageNode('[data-er-movement-target="department"]');
                var designationWrap = erManageNode('[data-er-movement-target="designation"]');
                var managerWrap = erManageNode('[data-er-movement-target="manager"]');
                var branch = erManageNode("[data-er-movement-branch]");
                var department = erManageNode("[data-er-movement-department]");
                var designation = erManageNode("[data-er-movement-designation]");
                var manager = erManageNode("[data-er-movement-manager]");
                var currentBranch = root.getAttribute("data-current-branch-id") || "";
                var currentDepartment = root.getAttribute("data-current-department-id") || "";

                [branchWrap, departmentWrap, designationWrap, managerWrap].forEach(function (node) { if (node) node.hidden = true; });
                [branch, department, designation, manager].forEach(function (field) { if (field) field.required = false; });

                if (type === "transfer") {
                    if (branchWrap) branchWrap.hidden = false;
                    if (departmentWrap) departmentWrap.hidden = false;
                    if (designationWrap) designationWrap.hidden = false;
                    if (branch) branch.required = true;
                    if (department) department.required = true;
                    if (designation) designation.required = true;
                    erManageFilterSelect(department, "branch", branch ? branch.value : "");
                    erManageFilterSelect(designation, "department", department ? department.value : "");
                } else if (type === "department_change") {
                    if (departmentWrap) departmentWrap.hidden = false;
                    if (designationWrap) designationWrap.hidden = false;
                    if (department) department.required = true;
                    if (designation) designation.required = true;
                    erManageFilterSelect(department, "branch", currentBranch);
                    erManageFilterSelect(designation, "department", department ? department.value : "");
                } else if (type === "promotion") {
                    if (designationWrap) designationWrap.hidden = false;
                    if (designation) designation.required = true;
                    erManageFilterSelect(designation, "department", currentDepartment);
                } else if (type === "designation_change") {
                    if (designationWrap) designationWrap.hidden = false;
                    if (designation) designation.required = true;
                    erManageFilterSelect(designation, "department", currentDepartment);
                } else if (type === "manager_change") {
                    if (managerWrap) managerWrap.hidden = false;
                    if (manager) manager.required = true;
                }
            }

            function erManageSyncEmploymentAction() {
                var actionField = erManageNode("[data-er-employment-action]");
                var action = actionField ? String(actionField.value || "") : "profile";
                var panelKey = action.indexOf("status_") === 0 ? "status" : action;
                var save = erManageNode("[data-er-manage-save]");
                var copy = erManageNode("[data-er-manage-copy]");
                var statusCopy = erManageNode("[data-er-status-copy]");

                root.querySelectorAll("[data-er-employment-panel]").forEach(function (panel) {
                    var active = panel.getAttribute("data-er-employment-panel") === panelKey;
                    panel.hidden = !active;
                    panel.querySelectorAll("input, select, textarea").forEach(function (field) {
                        if (field.hasAttribute("data-er-req")) {
                            field.required = active && field.getAttribute("data-er-req") === panelKey;
                        }
                        if (!active && field.name === "movement_type") field.required = false;
                    });
                });

                if (action === "assignment") {
                    employeeManage.mode = "movement";
                    if (copy) copy.textContent = "Apply an audited assignment, promotion, transfer, or reporting change.";
                    if (save) {
                        save.textContent = "Apply Change";
                        save.classList.remove("is-danger");
                        save.classList.add("is-primary");
                    }
                    erManageMovementData()
                        .then(erManagePopulateMovement)
                        .catch(function (error) {
                            erToast(error && error.message ? error.message : "Unable to load employment-change options.", "error");
                        });
                    return;
                }

                if (action === "status_inactive" || action === "status_active") {
                    employeeManage.mode = "lifecycle";
                    employeeManage.lifecycleStatus = action === "status_active" ? "active" : "inactive";
                    if (copy) {
                        copy.textContent = action === "status_active"
                            ? "Restore HRMS employment eligibility for this employee."
                            : "Mark this employee inactive without deleting history or Factor identity.";
                    }
                    if (statusCopy) {
                        statusCopy.textContent = action === "status_active"
                            ? "Reactivation restores HRMS employment eligibility when department and capacity rules allow. Login access is not restored automatically."
                            : "Inactive employees keep history, documents and Factor identity. HRMS login participation is disabled. Exit/resignation still uses Exit Management.";
                    }
                    if (save) {
                        save.textContent = action === "status_active" ? "Reactivate" : "Make Inactive";
                        save.classList.toggle("is-danger", action !== "status_active");
                        save.classList.toggle("is-primary", action === "status_active");
                    }
                    return;
                }

                employeeManage.mode = "edit";
                employeeManage.lifecycleStatus = "";
                if (copy) copy.textContent = "Correct basic employee master information.";
                if (save) {
                    save.textContent = "Save Employee";
                    save.classList.remove("is-danger");
                    save.classList.add("is-primary");
                }
            }

            function erManageSyncAttendanceModeFields() {
                var modeField = erManageNode("[data-er-attendance-mode]");
                var evidenceField = erManageNode("[data-er-attendance-evidence]");
                var extra = erManageNode("[data-er-attendance-mode-extra]");
                var hybrid = erManageNode("[data-er-attendance-mode-hybrid]");
                if (!modeField) return;
                var mode = String(modeField.value || "office");
                if (hybrid) hybrid.hidden = mode !== "hybrid";
                if (!extra) return;
                var evidenceOn = evidenceField ? String(evidenceField.value || "0") === "1" : false;
                extra.hidden = !evidenceOn;
            }

            function erManageOpen(mode) {
                var drawer = erManageNode("[data-er-manage-drawer]");
                var backdrop = erManageNode("[data-er-manage-backdrop]");
                var form = erManageNode("[data-er-manage-form]");
                var body = erManageNode("[data-er-manage-body]");
                var resolvedMode = mode === "edit" || mode === "movement" ? "employment" : mode;
                var template = erManageNode('[data-er-manage-template="' + resolvedMode + '"]');
                if (!drawer || !backdrop || !form || !body || !template) return;

                employeeManage.mode = resolvedMode;
                employeeManage.lifecycleStatus = "";
                form.reset();
                body.innerHTML = "";
                body.appendChild(template.content.cloneNode(true));

                var title = erManageNode("[data-er-manage-title]");
                var copy = erManageNode("[data-er-manage-copy]");
                var save = erManageNode("[data-er-manage-save]");
                if (resolvedMode === "attendance-mode") {
                    if (title) title.textContent = "Change Attendance Mode";
                    if (copy) copy.textContent = "Manage individual attendance mode assignments.";
                    if (save) {
                        save.textContent = "Save Attendance Mode";
                        save.classList.remove("is-danger");
                        save.classList.add("is-primary");
                    }
                } else {
                    if (title) title.textContent = "Change Employment";
                    if (copy) copy.textContent = "Update profile details, assignment, or employment status.";
                    if (save) {
                        save.textContent = "Save Changes";
                        save.classList.remove("is-danger");
                        save.classList.add("is-primary");
                    }
                }

                drawer.hidden = false;
                backdrop.hidden = false;
                document.documentElement.classList.add("has-er-asset-drawer");
                refreshIcons();

                if (resolvedMode === "attendance-mode") {
                    var attendanceMode = erManageNode("[data-er-attendance-mode]");
                    var attendanceEvidence = erManageNode("[data-er-attendance-evidence]");
                    if (attendanceMode) attendanceMode.addEventListener("change", erManageSyncAttendanceModeFields);
                    if (attendanceEvidence) attendanceEvidence.addEventListener("change", erManageSyncAttendanceModeFields);
                    erManageSyncAttendanceModeFields();
                    return;
                }

                var actionField = erManageNode("[data-er-employment-action]");
                if (actionField) {
                    if (mode === "movement" && actionField.querySelector('option[value="assignment"]')) {
                        actionField.value = "assignment";
                    } else if (mode === "edit" && actionField.querySelector('option[value="profile"]')) {
                        actionField.value = "profile";
                    }
                }
                erManageSyncEmploymentAction();
            }

            function erManageClose() {
                var drawer = erManageNode("[data-er-manage-drawer]");
                var backdrop = erManageNode("[data-er-manage-backdrop]");
                if (drawer) drawer.hidden = true;
                if (backdrop) backdrop.hidden = true;
                document.documentElement.classList.remove("has-er-asset-drawer");
                employeeManage.mode = "";
                erManageSetBusy(false);
            }

            function erManagePayload(form) {
                var data = new FormData(form);
                var csrfName = root.getAttribute("data-csrf-name") || "";
                var csrfHash = root.getAttribute("data-csrf-hash") || "";
                if (csrfName && csrfHash && !data.has(csrfName)) data.append(csrfName, csrfHash);

                if (employeeManage.mode === "movement") {
                    var type = String(data.get("movement_type") || "");
                    data.delete("first_name");
                    data.delete("last_name");
                    data.delete("employee_code");
                    data.delete("joining_date");
                    data.delete("work_email");
                    data.delete("personal_email");
                    data.delete("mobile");
                    data.delete("employment_type");
                    data.delete("change_reason");
                    data.delete("additional_branch_ids[]");
                    if (type === "promotion" || type === "designation_change") {
                        data.delete("branch_id");
                        data.delete("department_id");
                    } else if (type === "department_change") {
                        data.delete("branch_id");
                    } else if (type === "manager_change") {
                        data.delete("branch_id");
                        data.delete("department_id");
                        data.delete("designation_id");
                    }
                } else if (employeeManage.mode === "edit") {
                    data.delete("movement_type");
                    data.delete("branch_id");
                    data.delete("department_id");
                    data.delete("designation_id");
                    data.delete("manager_user_id");
                    data.delete("reason");
                    data.delete("change_reason");
                    data.delete("effective_date");
                }
                return data;
            }

            function erReloadEmployeeRecord() {
                var employeeId = parseInt(root.getAttribute("data-employee-id") || "0", 10) || 0;
                try {
                    var url = new URL(window.location.href);
                    if (employeeId > 0) url.searchParams.set("employee_id", String(employeeId));
                    url.hash = "employee-details";
                    history.replaceState({}, "", url.pathname + url.search + url.hash);
                } catch (reloadError) {}
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === "function") {
                    window.HRMS_ADMIN.renderCurrentRoute();
                } else {
                    window.location.reload();
                }
            }

            var employeeIdentity = {
                verifiedFactorUserId: 0,
                verifiedGridId: "",
                busy: false
            };

            function erIdentityNode(selector) {
                return root.querySelector(selector);
            }

            function erIdentitySetState(message, tone) {
                var state = erIdentityNode("[data-er-identity-state]");
                if (!state) return;
                state.classList.remove("is-success", "is-error");
                if (tone === "success") state.classList.add("is-success");
                if (tone === "error") state.classList.add("is-error");
                state.textContent = message || "";
                state.hidden = !message;
            }

            function erIdentitySetBusy(busy) {
                employeeIdentity.busy = !!busy;
                [
                    "[data-er-identity-verify]",
                    "[data-er-identity-confirm]",
                    "[data-er-identity-invite]"
                ].forEach(function (selector) {
                    var button = erIdentityNode(selector);
                    if (button) button.disabled = employeeIdentity.busy || (selector === "[data-er-identity-confirm]" && employeeIdentity.verifiedFactorUserId <= 0);
                });
                var lookupInput = erIdentityNode("[data-er-lookup-input]");
                if (lookupInput) lookupInput.disabled = employeeIdentity.busy;
                var verifyLabel = erIdentityNode("[data-er-verify-label]");
                if (verifyLabel) verifyLabel.textContent = employeeIdentity.busy ? "Finding…" : "Find Account";
                var verify = erIdentityNode("[data-er-identity-verify]");
                if (verify) verify.setAttribute("aria-busy", employeeIdentity.busy ? "true" : "false");
            }

            function erIdentityData(invite) {
                var data = new FormData();
                var workflow = erIdentityNode("[data-er-identity-workflow]");
                if (!workflow) return data;

                workflow.querySelectorAll(invite ? '[data-er-invite-contact]' : '[data-er-identity-input]').forEach(function (input) {
                    if (input.disabled) return;
                    var value = String(input.value || "").trim();
                    if (input.name && value) data.append(input.name, value);
                });

                data.append("employee_id", root.getAttribute("data-employee-id") || "");

                var csrfName = root.getAttribute("data-csrf-name") || "";
                var csrfHash = root.getAttribute("data-csrf-hash") || "";
                if (csrfName && csrfHash) data.append(csrfName, csrfHash);

                return data;
            }

            function erIdentityHasIdentifier(data) {
                return !!(
                    data.get("grid_id")
                    || data.get("factor_user_id")
                    || data.get("efactor_email")
                    || data.get("efactor_mobile")
                );
            }

            function erIdentityResetPreview(message) {
                employeeIdentity.verifiedFactorUserId = 0;
                employeeIdentity.verifiedGridId = "";
                var confirm = erIdentityNode("[data-er-identity-confirm]");
                var preview = erIdentityNode('[data-er-identity-preview]');
                var modal = erIdentityNode('[data-er-relink-modal]');
                if (confirm) {confirm.hidden = true;confirm.disabled = true;}
                if (preview) preview.hidden = true;
                if (modal) modal.hidden = true;
                erIdentitySetState(message || "", "");
            }

            var erLookupSerial = 0;
            var erLookupSwitching = false;
            var erLookupMeta = {
                grid_id: { label: "GRID ID", placeholder: "Enter GRID ID", type: "text", inputmode: "", pattern: "", maxlength: "100" },
                efactor_email: { label: "Email", placeholder: "Enter email address", type: "email", inputmode: "email", pattern: "", maxlength: "190" },
                efactor_mobile: { label: "Mobile", placeholder: "Enter mobile number", type: "tel", inputmode: "tel", pattern: "", maxlength: "20" },
                factor_user_id: { label: "User ID", placeholder: "Enter numeric Factor User ID", type: "text", inputmode: "numeric", pattern: "[1-9][0-9]*", maxlength: "20" }
            };
            function erSelectLookupMethod(method) {
                var meta = erLookupMeta[method] || erLookupMeta.grid_id;
                var input = erIdentityNode("[data-er-lookup-input]");
                var label = erIdentityNode("#er-lookup-label");
                erLookupSerial += 1;
                erLookupSwitching = true;
                erIdentityResetPreview("");
                if (employeeIdentity.busy) erIdentitySetBusy(false);
                root.querySelectorAll("[data-er-lookup-method]").forEach(function (button) {
                    var active = button.getAttribute("data-er-lookup-method") === method;
                    button.classList.toggle("is-selected", active);
                    button.setAttribute("aria-checked", active ? "true" : "false");
                    button.tabIndex = active ? 0 : -1;
                });
                if (label) label.textContent = meta.label;
                if (input) {
                    input.value = "";
                    input.name = method;
                    input.type = meta.type;
                    input.placeholder = meta.placeholder;
                    input.maxLength = parseInt(meta.maxlength, 10) || 100;
                    if (meta.inputmode) input.setAttribute("inputmode", meta.inputmode); else input.removeAttribute("inputmode");
                    if (meta.pattern) input.setAttribute("pattern", meta.pattern); else input.removeAttribute("pattern");
                }
                erLookupSwitching = false;
            }
            function erVerifyEmployeeIdentity() {
                var endpoint = root.getAttribute("data-identity-verify-url") || "";
                var data = erIdentityData();
                if (!endpoint || employeeIdentity.busy) return;
                if (!erIdentityHasIdentifier(data)) {
                    erIdentitySetState("Enter a GRID ID, User ID, email address, or mobile number.", "error");
                    return;
                }

                var activeInput = erIdentityNode("[data-er-lookup-input]");
                if (activeInput && !activeInput.checkValidity()) {activeInput.reportValidity();return;}
                var serial = ++erLookupSerial;
                erIdentityResetPreview();
                erIdentitySetBusy(true);
                erIdentitySetState("Checking for one canonical E-Factor account...", "");

                fetch(erAppendAuth(endpoint), {
                    method: "POST",
                    credentials: "same-origin",
                    headers: {
                        "X-Requested-With": "XMLHttpRequest",
                        "Accept": "application/json"
                    },
                    body: data
                })
                    .then(erAssetParse)
                    .then(function (json) {
                        if (serial !== erLookupSerial) return;
                        var result = json.data || json;
                        var user = result.user || {};
                        var factorUserId = parseInt(user.id || "0", 10) || 0;
                        if (factorUserId <= 0) {
                            throw new Error("Verified identity did not return a canonical eFactor User ID.");
                        }

                        employeeIdentity.verifiedFactorUserId = factorUserId;
                        employeeIdentity.verifiedGridId = typeof user.grid_id === 'string' ? user.grid_id.trim() : '';
                        var preview = erIdentityNode('[data-er-identity-preview]');
                        var values = {name:user.display_name || user.email || ('User #'+factorUserId),grid:employeeIdentity.verifiedGridId || 'Not assigned in Factor',id:String(factorUserId),email:user.email || 'Not provided',status:user.status || 'Verified',verification:user.verification || 'Verified'};
                        Object.keys(values).forEach(function(key){var field=erIdentityNode('[data-er-preview-'+key+']');if(field)field.textContent=String(values[key]);});
                        if (preview) preview.hidden=false;

                        var label = String(user.display_name || user.email || ("User #" + factorUserId));
                        var workflow = erIdentityNode("[data-er-identity-workflow]");
                        var linked = workflow && workflow.getAttribute("data-identity-linked") === "1";
                        var currentFactor = workflow ? (parseInt(workflow.getAttribute("data-linked-factor") || "0", 10) || 0) : 0;
                        var replacing = linked && factorUserId !== currentFactor;
                        var confirm = erIdentityNode("[data-er-identity-confirm]");
                        if (confirm) {
                            confirm.hidden = false;
                            if (confirm.lastChild && confirm.lastChild.nodeType === 3) {
                                confirm.lastChild.nodeValue = replacing ? "Replace link" : "Confirm Link";
                            }
                        }
                        var scopeNote = "";
                        if (result.membership_state === "missing") scopeNote += " Company membership is missing.";
                        else if (result.membership_state === "active") scopeNote += " Company membership is active.";
                        else if (result.membership_state === "unavailable") scopeNote += " Company membership could not be confirmed.";
                        if (result.module_state === "missing") scopeNote += " HRMS module access is missing and can be granted later.";
                        else if (result.module_state === "active") scopeNote += " HRMS module access is already present.";
                        else if (result.module_state === "unavailable") scopeNote += " Module access could not be confirmed.";
                        if (result.scope_message) scopeNote += " " + result.scope_message;
                        erIdentitySetState(
                            "Account found: " + label + " (User #" + factorUserId + ")." + scopeNote + " " + (result.former_owner_transfer ? "This account is linked to a former system Owner. Confirm Link will release that old HRMS link, deactivate its local roles, and link this employee. Login must be enabled separately." : (replacing ? "Confirm to replace the current link." : "Confirm Link to attach this identity. HRMS login stays off until Give HRMS Access.")),
                            "success"
                        );
                        refreshIcons();
                    })
                    .catch(function (error) {
                        if (serial !== erLookupSerial) return;
                        erIdentityResetPreview();
                        erIdentitySetState(
                            error && error.message ? error.message : "Unable to verify eFactor identity.",
                            "error"
                        );
                    })
                    .then(function () {
                        if (serial !== erLookupSerial) return;
                        erIdentitySetBusy(false);
                    });
            }

            function erConfirmEmployeeIdentity() {
                var workflow = erIdentityNode("[data-er-identity-workflow]");
                var linked = workflow && workflow.getAttribute("data-identity-linked") === "1";
                var currentFactor = workflow ? (parseInt(workflow.getAttribute("data-linked-factor") || "0", 10) || 0) : 0;
                if (linked && employeeIdentity.verifiedFactorUserId > 0 && employeeIdentity.verifiedFactorUserId !== currentFactor) {
                    var modal = erIdentityNode("[data-er-relink-modal]");
                    var copy = erIdentityNode("[data-er-relink-copy]");
                    if (copy) {
                        copy.textContent = "Replace the current link with User #" + employeeIdentity.verifiedFactorUserId + "? This employee record, payroll, attendance and performance history stay in place. The old Factor account’s company and module grants are not revoked automatically; review them separately in Control Center.";
                    }
                    if (modal) modal.hidden = false;
                    return;
                }
                erPostEmployeeIdentity(false);
            }

            function erPostEmployeeIdentity(replaceLink) {
                var endpoint = root.getAttribute("data-identity-link-url") || "";
                if (!endpoint || employeeIdentity.busy || employeeIdentity.verifiedFactorUserId <= 0) return;

                var data = erIdentityData();
                data.set("factor_user_id", String(employeeIdentity.verifiedFactorUserId));
                if (employeeIdentity.verifiedGridId) data.set('grid_id', employeeIdentity.verifiedGridId);
                if (replaceLink) data.set("confirm_replace", "1");
                erIdentitySetBusy(true);
                erIdentitySetState(replaceLink ? "Replacing the verified eFactor link..." : "Re-verifying and linking the canonical eFactor account...", "");

                fetch(erAppendAuth(endpoint), {
                    method: "POST",
                    credentials: "same-origin",
                    headers: {
                        "X-Requested-With": "XMLHttpRequest",
                        "Accept": "application/json"
                    },
                    body: data
                })
                    .then(erAssetParse)
                    .then(function (json) {
                        erIdentitySetState(json.message || "eFactor identity linked successfully.", "success");
                        if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === "function") {
                            window.HRMS_ADMIN.showToast(json.message || "eFactor identity linked successfully.", "success");
                        }
                        erReloadEmployeeRecord();
                    })
                    .catch(function (error) {
                        erIdentityResetPreview();
                        erIdentitySetBusy(false);
                        erIdentitySetState(
                            error && error.message ? error.message : "Unable to link eFactor identity.",
                            "error"
                        );
                    });
            }

            function erInviteEmployeeIdentity() {
                var endpoint = root.getAttribute("data-identity-invite-url") || "";
                var data = erIdentityData(true);
                if (!endpoint || employeeIdentity.busy) return;
                var confirmSave = erIdentityNode('[data-er-invite-save-missing-contacts]');
                if (confirmSave && confirmSave.checked) data.set('confirm_save_invitation_contacts', '1');
                if (!data.get("efactor_email") || !data.get("efactor_mobile")) {
                    erIdentitySetState("Enter the saved employee email and mobile number. Use Change Employment first if either is missing.", "error");
                    return;
                }

                erIdentitySetBusy(true);
                erIdentitySetState("Sending the eFactor app invitation...", "");
                fetch(erAppendAuth(endpoint), {
                    method: "POST",
                    credentials: "same-origin",
                    headers: {
                        "X-Requested-With": "XMLHttpRequest",
                        "Accept": "application/json"
                    },
                    body: data
                })
                    .then(erAssetParse)
                    .then(function (json) {
                        erIdentityResetPreview();
                        erIdentitySetState(
                            (json.message || "Invitation sent.") + " The employee remains unverified until HR verifies and links the registered account.",
                            "success"
                        );
                        if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === "function") {
                            window.HRMS_ADMIN.showToast(json.message || "Invitation sent.", "success");
                        }
                    })
                    .catch(function (error) {
                        erIdentitySetState(
                            error && error.message ? error.message : "Unable to send the invitation.",
                            "error"
                        );
                    })
                    .then(function () {
                        erIdentitySetBusy(false);
                    });
            }

            var erLastAccessAudit = null;
            var erAccessBusy = false;
            var erAccessChecking = false;
            function erAccessSetMessage(message, tone) {
                var node=erIdentityNode('[data-er-access-state]');
                if (!node) return;
                node.hidden=!message;
                node.textContent=message||'';
                node.classList.toggle('is-error',tone==='error');
                node.classList.toggle('is-success',tone==='success');
            }
            function erAccessProgress(selector, complete, issue, detail) {
                var node=erIdentityNode(selector);
                if (!node) return;
                node.classList.toggle('is-complete',!!complete);
                node.classList.toggle('is-issue',!!issue && !complete);
                node.classList.toggle('is-pending',!complete && !issue);
                var icon=node.querySelector('svg, i[data-lucide]');
                if (icon) icon.setAttribute('data-lucide',complete?'check-circle-2':issue?'circle-alert':'circle');
                if (detail) node.title=detail;
            }
            function erAccessLevelChanged() {
                var button=erIdentityNode('[data-er-access-update-role]');
                var level=erIdentityNode('[data-er-access-level]');
                if (!button||!level) return;
                var canUpdate=!!erLastAccessAudit && !!erLastAccessAudit.login_enabled;
                button.hidden=!canUpdate;
                button.disabled=erAccessBusy || !canUpdate || level.value===String(erLastAccessAudit.access_level||'employee');
            }
            function erAccessSummary(data) {
                var badge=erIdentityNode('[data-er-live-summary]');
                var identity=erIdentityNode('[data-er-identity-live-state]');
                if (identity) {
                    var current=identity.querySelector('strong');
                    var verified=!!data.identity_verified;
                    identity.classList.toggle('is-unverified',!verified);
                    if (current)current.textContent=verified?'Linked identity verified by Factor':
                        (data.identity_account_state==='unavailable'?'Linked account — verification unavailable':
                            (data.identity_linked?'Linked Factor account needs review':'Factor identity is not linked'));
                }
                erApplyGridCard(data);
                if (!badge) return;
                var effective=!!data.login_enabled;
                var blocked=!!data.local_login_enabled && !effective;
                badge.classList.toggle('is-ready',effective);
                badge.classList.toggle('is-blocked',blocked);
                var label=data.state==='unavailable' && !Object.prototype.hasOwnProperty.call(data,'local_login_enabled')
                    ? 'Verification unavailable'
                    : (effective?'HRMS access active':(blocked?'Access blocked':'HRMS login not active'));
                badge.textContent=label;
            }
            function erRenderAccessAction(data) {
                var primary=erIdentityNode('[data-er-access-primary]');
                var guidance=erIdentityNode('[data-er-access-guidance]');
                var level=erIdentityNode('[data-er-access-level]');
                var identity=!!data.identity_verified;
                var membership=data.membership_state==='active';
                var module=!!data.factor_allowed;
                var local=!!data.local_login_enabled;
                var checks=Array.isArray(data.checks)?data.checks:[];
                function detail(code){for(var i=0;i<checks.length;i++){if(checks[i].code===code)return checks[i].detail||'';}return '';}
                erAccessProgress('[data-er-v2-progress-identity]',identity,
                    data.identity_account_state==='inactive'||(!!data.identity_linked&&!identity),detail('identity'));
                erAccessProgress('[data-er-v2-progress-membership]',membership,
                    data.membership_state==='revoked',detail('membership'));
                erAccessProgress('[data-er-v2-progress-module]',module,
                    data.grant_state==='revoked'||!!data.central_review_required,detail('module'));
                erAccessProgress('[data-er-v2-progress-login]',!!data.login_enabled,
                    local&&!data.login_enabled,detail('login'));
                erAccessSummary(data);
                if (!primary) return;
                primary.dataset.accessAction='';
                primary.classList.remove('is-danger-action');
                primary.classList.add('is-primary');
                primary.disabled=true;
                if (local) {
                    // Local login may be disabled even if central authorization is revoked/unavailable.
                    primary.textContent='Disable HRMS Login';
                    primary.disabled=erAccessBusy;
                    primary.dataset.accessAction='disable';
                    primary.classList.remove('is-primary');
                    primary.classList.add('is-danger-action');
                    if (guidance) guidance.textContent=data.login_enabled
                        ? 'Local login is active. Disable Login turns off HRMS login and removes the Factor HRMS grant for this brand/branch so Control Center stays in sync.'
                        : 'Local login is switched on, but effective access is blocked. Disable the local switch, then review the Factor reason.';
                } else if (data.state==='unavailable' || data.identity_account_state==='unavailable') {
                    primary.textContent='Verification Unavailable';
                    if (guidance) guidance.textContent='Factor could not complete the eligibility check. Retry before changing access.';
                } else if (!identity) {
                    primary.textContent='Verify Factor Identity First';
                    if (guidance) guidance.textContent='Complete the identity link and ensure the Factor account is active before enabling login.';
                } else if (!data.employee_active) {
                    primary.textContent='Employee Not Active';
                    if (guidance) guidance.textContent='Only active HRMS employees can have login enabled.';
                } else if (data.state==='unavailable') {
                    primary.textContent='Verification Unavailable';
                    if (guidance) guidance.textContent='Factor could not complete the eligibility check. No access grant will be attempted.';
                } else if (data.central_review_required || data.grant_state==='revoked' || data.membership_state==='revoked') {
                    primary.textContent='Central Review Required';
                    if (guidance) guidance.textContent='Factor company, branch, subscription or grant restrictions must be resolved centrally. Reason: '+(data.factor_reason_code||'ACCESS_DENIED');
                } else if (data.requires_owner_approval) {
                    primary.textContent='Owner Approval Required';
                    if (guidance) guidance.textContent='Only an authorized Factor Owner can approve missing company membership.';
                } else if (!data.can_enable) {
                    primary.textContent='Cannot Enable Access';
                    if (guidance) guidance.textContent='Check the assigned branch and Factor authorization. Reason: '+(data.factor_reason_code||'INVALID_SCOPE');
                } else {
                    primary.textContent='Enable HRMS Login';
                    primary.disabled=erAccessBusy;
                    primary.dataset.accessAction='enable';
                    if (guidance) guidance.textContent=data.needs_membership_approval
                        ? 'Enabling requires separate Owner approval for company membership and a Factor HRMS grant if missing.'
                        : (data.needs_grant_approval
                            ? 'Enabling requires a Factor HRMS grant. You will review and approve this central change first.'
                            : 'Factor eligibility is confirmed. This action will apply the selected local HRMS role and enable login.');
                }
                if (level)level.disabled=erAccessBusy || !identity || (level.options.length===0);
                erAccessLevelChanged();
                if (window.lucide && window.lucide.createIcons)window.lucide.createIcons();
            }
            function erApplyGridCard(data) {
                var gridNode=erIdentityNode('[data-er-linked-grid]');
                var gridNote=erIdentityNode('[data-er-grid-note]');
                var gridCopy=erIdentityNode('[data-er-grid-copy]');
                if (!gridNode) return;
                data=data||{};
                var saved=(gridNode.getAttribute('data-saved-grid')||'').trim();
                var live=typeof data.grid_id==='string'?data.grid_id.trim():'';
                var persist=typeof data.grid_persist==='string'?data.grid_persist:'';
                var text=saved||'Not yet synchronized';
                var note=saved?'Verified and saved':'Filled automatically once Factor has a GRID ID.';
                var copy=!!saved;
                if (persist==='conflict' || (saved && live && saved!==live)) {
                    text='GRID ID verification required';
                    note='Saved mapping differs from Factor.';
                    copy=false;
                } else if (live) {
                    text=live;
                    note='Verified and saved';
                    copy=true;
                    gridNode.setAttribute('data-saved-grid', live);
                } else if (saved) {
                    text=saved;
                    note='Verified and saved';
                    copy=true;
                } else if (persist==='not_assigned') {
                    text='Not assigned in Factor';
                    note='Factor confirmed this account has no GRID ID.';
                    copy=false;
                } else if (persist==='unavailable' || persist==='save_failed' || data.identity_account_state==='unavailable') {
                    text='Unable to retrieve GRID ID';
                    note='Factor did not return a GRID ID for this account.';
                    copy=false;
                } else {
                    text='Not yet synchronized';
                    note='Filled automatically once Factor has a GRID ID.';
                    copy=false;
                }
                gridNode.textContent=text;
                if (gridNote) gridNote.textContent=note;
                if (gridCopy) gridCopy.hidden=!copy;
            }
            function erCheckEmployeeAccess() {
                var url=root.getAttribute('data-access-check-url')||'';
                if (!url||erAccessChecking) return Promise.resolve(null);
                erAccessChecking=true;
                return fetch(erAppendAuth(url),{credentials:'same-origin',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}})
                    .then(erAssetParse).then(function(json){
                        var data=json.data||{};
                        erLastAccessAudit=data;
                        erRenderAccessAction(data);
                        return data;
                    }).catch(function(error){
                        erLastAccessAudit={state:'unavailable',identity_account_state:'unavailable'};
                        erRenderAccessAction(erLastAccessAudit);
                        erAccessSetMessage(error.message||'Factor verification unavailable.','error');
                        return null;
                    }).then(function(result){erAccessChecking=false;return result;});
            }
            function erCloseAccessConfirmation() {
                var dialog=erIdentityNode('[data-er-access-confirm-modal]');
                if(dialog)dialog.hidden=true;
            }
            function erConfirmAccessBeforeSave() {
                if (erAccessBusy || !erLastAccessAudit || !erLastAccessAudit.can_enable) return;
                var membership=!!erLastAccessAudit.needs_membership_approval;
                var grant=!!erLastAccessAudit.needs_grant_approval || membership;
                if (!membership&&!grant) {erSaveEmployeeAccess('enable',false);return;}
                var note=erIdentityNode('[data-er-access-confirm-copy]');
                var parts=[];
                if(membership) parts.push('approve branch-scoped company membership in Factor');
                if(grant) parts.push('create a Factor HRMS module grant if one is missing');
                parts.push('enable the local HRMS login with the selected role');
                if(note)note.textContent='This operation may '+parts.join(', then ')+'. Factor independently validates the administrator’s authority. Continue?';
                var dialog=erIdentityNode('[data-er-access-confirm-modal]');
                if(dialog)dialog.hidden=false;
            }
            function erSaveEmployeeAccess(action,centralApproved) {
                var endpoint=root.getAttribute('data-access-url')||'';
                var primary=erIdentityNode('[data-er-access-primary]');
                var level=erIdentityNode('[data-er-access-level]');
                if (!endpoint||!primary||erAccessBusy||!level) return;
                if (action!=='disable' && (!erLastAccessAudit || !erLastAccessAudit.can_enable) && action!=='role')return;
                if (action==='role' && (!erLastAccessAudit || !erLastAccessAudit.login_enabled || level.value===erLastAccessAudit.access_level))return;
                var requested=action==='disable'?'none':level.value;
                if (root.getAttribute('data-access-elevated') !== '1' && requested !== 'none' && requested !== 'employee') {
                    erAccessSetMessage('Only the company Owner can assign HR or Manager access.', 'error');
                    return;
                }
                var form=new FormData();form.append('access_level',requested);
                if (centralApproved && requested!=='none') {
                    if (erLastAccessAudit.needs_membership_approval) {
                        form.append('onboard_membership','1');
                        form.append('confirm_membership','onboard_employee_for_company');
                    }
                    form.append('grant_hrms','1');
                    form.append('confirm_hrms_grant','approve_factor_hrms_grant');
                }
                var csrfName=root.getAttribute('data-csrf-name')||'';
                var csrfHash=root.getAttribute('data-csrf-hash')||'';
                if(csrfName&&csrfHash)form.append(csrfName,csrfHash);
                erAccessBusy=true;erCloseAccessConfirmation();
                primary.disabled=true;
                var updateRole=erIdentityNode('[data-er-access-update-role]');
                if (updateRole) updateRole.disabled=true;
                var old=primary.textContent;
                primary.textContent=action==='disable'?'Disabling…':(action==='role'?'Saving Role…':'Enabling…');
                erAccessSetMessage(action==='disable'?'Disabling only local HRMS login…':
                    (action==='role'?'Updating the local HRMS role…':'Verifying Factor eligibility and enabling local HRMS login…'), '');
                fetch(erAppendAuth(endpoint),{method:'POST',credentials:'same-origin',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},body:form})
                    .then(erAssetParse).then(function(json){
                        erAccessBusy=false;
                        erAccessSetMessage(json.message||'HRMS access updated.','success');
                        erReloadEmployeeRecord();
                    }).catch(function(error){
                        erAccessBusy=false;
                        erAccessSetMessage(error.message||'Unable to change HRMS access.','error');
                        primary.textContent=old;
                        erCheckEmployeeAccess();
                    });
            }
            function erAppendAuth(url) {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.appendAuthQuery === "function") {
                    return window.HRMS_ADMIN.appendAuthQuery(url);
                }
                return url;
            }
            function erLoadSelfAttendance() {
                if (root.getAttribute("data-is-own-profile") !== "1") return;
                var styleUrl = root.getAttribute("data-self-attendance-style") || "";
                if (styleUrl) {
                    var style = document.querySelector('link[data-hrms-self-attendance-style="1"]');
                    if (!style) {
                        style = document.createElement("link");
                        style.rel = "stylesheet";
                        style.setAttribute("data-hrms-self-attendance-style", "1");
                        document.head.appendChild(style);
                    }
                    if (style.getAttribute("href") !== styleUrl) style.setAttribute("href", styleUrl);
                }
                function start() {
                    if (window.HRMSSelfAttendance) window.HRMSSelfAttendance.attach(root);
                }
                if (window.HRMSSelfAttendance && window.HRMSSelfAttendance.version >= 9) {
                    start();
                    return;
                }
                var src = root.getAttribute("data-self-attendance-script") || "";
                var message = root.querySelector("[data-er-attendance-message]");
                if (!src) {
                    if (message) message.textContent = "Self attendance could not be loaded. Refresh HRMS and try again.";
                    return;
                }
                var existing = document.querySelector('script[data-hrms-self-attendance="1"]');
                if (existing && existing.getAttribute("src") === src && window.HRMSSelfAttendance && window.HRMSSelfAttendance.version >= 9) {
                    start();
                    return;
                }
                if (existing) existing.parentNode.removeChild(existing);
                var script = document.createElement("script");
                script.src = src;
                script.async = false;
                script.setAttribute("data-hrms-self-attendance", "1");
                script.onload = start;
                script.onerror = function () {
                    if (message) message.textContent = "Self attendance could not be loaded. Refresh HRMS and try again.";
                };
                document.head.appendChild(script);
            }
            function erOpenAttendance() { if (window.HRMSSelfAttendance) window.HRMSSelfAttendance.open(root); }
            function erCloseAttendance() { if (window.HRMSSelfAttendance) window.HRMSSelfAttendance.close(root); }
            function erCaptureLocation() { if (window.HRMSSelfAttendance) window.HRMSSelfAttendance.captureLocation(root); }
            function erStartCamera() { if (window.HRMSSelfAttendance) window.HRMSSelfAttendance.startCamera(root); }
            function erCapturePhoto() { if (window.HRMSSelfAttendance) window.HRMSSelfAttendance.capturePhoto(root); }
            function erRetakePhoto() { if (window.HRMSSelfAttendance) window.HRMSSelfAttendance.retake(root); }
            function erSubmitAttendance() { if (window.HRMSSelfAttendance) window.HRMSSelfAttendance.submit(root); }
            function goDirectory() {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.navigate === "function") {
                    window.HRMS_ADMIN.navigate("employee-list", {
                        employee_id: null,
                        message_to: null
                    });
                    return;
                }

                var url = new URL(window.location.href);
                url.searchParams.delete("employee_id");
                url.hash = "employee-list";
                window.location.href = url.toString();
            }

            // HRMS-owned attendance registration and protected face enrollment.
            var erAttLoaded = false;
            var erAttBusy = false;
            function erAttNode(sel) { return root.querySelector(sel); }
            function erAttMessage(message, kind) {
                var node = erAttNode('[data-er-att-message]');
                if (!node) return;
                node.textContent = message || '';
                node.classList.toggle('is-error', kind === 'error');
                node.classList.toggle('is-success', kind === 'success');
                if (kind === 'success' && message) {
                    if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === 'function') {
                        window.HRMS_ADMIN.showToast(message, 'success');
                    }
                    window.setTimeout(function () {
                        if (node.textContent === message) {
                            node.textContent = '';
                            node.classList.remove('is-success');
                        }
                    }, 2800);
                }
            }
            function erAttFetch(url, method, data) {
                if (!url) return Promise.reject(new Error('Attendance endpoint is not configured.'));
                var headers = { 'X-Requested-With':'XMLHttpRequest', 'Accept':'application/json' };
                var hash = root.getAttribute('data-csrf-hash') || '';
                var name = root.getAttribute('data-csrf-name') || '';
                if (hash) headers['X-CSRF-TOKEN'] = hash;
                if (data && name && hash) data.append(name, hash);
                var controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
                var timeout = window.setTimeout(function(){ if (controller) controller.abort(); }, 15000);
                return fetch(erAppendAuth(url), {
                    method:method, credentials:'same-origin', headers:headers, body:data||undefined,
                    signal:controller ? controller.signal : undefined
                }).then(function(response){ return response.text().then(function(text){
                    var contentType = String(response.headers.get('content-type') || '').toLowerCase();
                    var json = null;
                    if (contentType.indexOf('application/json') !== -1 || contentType.indexOf('+json') !== -1) {
                        try { json = text ? JSON.parse(text) : {}; } catch (e) { json = null; }
                    }
                    if (!json || typeof json.success === 'undefined') {
                        throw new Error('Attendance service returned a non-JSON response (HTTP ' + response.status + '). Refresh the page or sign in again.');
                    }
                    if(!response.ok || !json.success)throw new Error(json.message || ('Attendance operation failed (HTTP ' + response.status + ').'));
                    return json.data || {};
                }); }).catch(function(error){
                    if (error && error.name === 'AbortError') throw new Error('Attendance service did not respond in time. Select Refresh to retry.');
                    throw error;
                }).then(function(value){ window.clearTimeout(timeout); return value; }, function(error){ window.clearTimeout(timeout); throw error; });
            }
            function erAttSetBusy(busy) {
                erAttBusy = !!busy;
                var card = erAttNode('[data-er-att-photo]');
                if (card) card.setAttribute('aria-busy', erAttBusy ? 'true' : 'false');
                var register = erAttNode('[data-er-att-register]');
                var refresh = erAttNode('[data-er-att-refresh]');
                var sync = erAttNode('[data-er-att-sync]');
                if (register) register.disabled = erAttBusy;
                if (refresh) refresh.disabled = erAttBusy;
                if (sync) sync.disabled = erAttBusy;
            }
            function erAttRender(data) {
                var registered = !!data.registered;
                var registrationLabel = registered
                    ? (data.branch_aligned === false ? 'Branch sync needed' : 'Registered')
                    : (data.status === 'unconfigured'
                        ? 'Database not configured'
                        : (data.status === 'missing_branch' ? 'Branch required' : 'Not registered'));
                var status = erAttNode('[data-er-att-status]');
                if (status) {
                    status.textContent = registrationLabel;
                    status.classList.toggle('is-success', registered && data.branch_aligned !== false);
                    status.classList.toggle('is-warning', !registered || data.branch_aligned === false);
                }
                var record = erAttNode('[data-er-att-record-state]'); if (record) record.textContent = registered ? 'Registered' : 'Not registered';
                var id = erAttNode('[data-er-att-id]'); if(id)id.textContent = registered ? String(data.attendance_user_id || '—') : '—';
                var code = erAttNode('[data-er-att-code]');
                if (code) {
                    code.textContent = String(data.employee_code || data.hrms_employee_code || '—');
                }
                var employment = erAttNode('[data-er-att-employment]');
                var employmentStatus = String(root.getAttribute('data-employment-status') || '');
                var employmentActive = employmentStatus === 'active';
                if (employment) employment.textContent = employmentActive ? 'Eligible' : (employmentStatus ? employmentStatus.replace(/_/g, ' ') : 'Not eligible');
                var face = erAttNode('[data-er-att-face]'); if(face)face.textContent = data.face_enrolled ? 'Enrolled' : 'Not enrolled';
                var eligible = erAttNode('[data-er-att-eligible]');
                var registrationReady = registered && String(data.attendance_status || '') === 'active' && data.branch_aligned !== false;
                var readyToPunch = employmentActive && registrationReady && !!data.face_enrolled;
                if (eligible) {
                    eligible.textContent = readyToPunch
                        ? 'Ready'
                        : (!employmentActive ? 'Not ready — employment is not active' : (!registered ? 'Not ready — registration required' : (!data.face_enrolled ? 'Not ready — face is not enrolled' : 'Not ready — attendance record is not active')));
                }
                var needsRegister = !registered || data.status === 'missing_branch';
                var needsSync = registered && (data.branch_aligned === false || data.code_aligned === false);
                var registerButton = erAttNode('[data-er-att-register]');
                var syncButton = erAttNode('[data-er-att-sync]');
                if (registerButton) registerButton.hidden = !needsRegister;
                if (syncButton) syncButton.hidden = needsRegister || !needsSync;
                var registerLabel = erAttNode('[data-er-att-register-label]');
                if (registerLabel) registerLabel.textContent = 'Register Employee';
                erFaceRefreshState(data);
            }
            function erAttRenderFailure() {
                root.dataset.faceRegistered = '0';
                root.dataset.faceEnrolled = '0';
                var status = erAttNode('[data-er-att-status]');
                if (status) { status.textContent = 'Unable to verify'; status.classList.remove('is-success'); status.classList.add('is-warning'); }
                var record = erAttNode('[data-er-att-record-state]'); if (record) record.textContent = 'Unable to verify';
                var id = erAttNode('[data-er-att-id]'); if (id) id.textContent = '—';
                var code = erAttNode('[data-er-att-code]'); if (code) code.textContent = '—';
                var face = erAttNode('[data-er-att-face]'); if (face) face.textContent = 'Registration unverified';
                var eligible = erAttNode('[data-er-att-eligible]'); if (eligible) eligible.textContent = 'Unable to verify';
                var lastFace = erFaceNode('[data-er-face-last]'); if (lastFace) lastFace.textContent = '—';
                var method = erFaceNode('[data-er-face-method]'); if (method) method.textContent = '—';
                var faceState = erFaceNode('[data-er-face-current]');
                if (faceState) { faceState.textContent = 'Registration Required'; faceState.classList.remove('is-success'); faceState.classList.add('is-warning'); }
                var start = erFaceNode('[data-er-face-start]'); if (start) start.disabled = true;
                erFaceRenderSamples([]);
                erFaceMessage('Registration could not be verified. Refresh Attendance Registration before enrolling a face.', 'error');
            }
            function erAttCanWrite() {
                return !!(erAttNode('[data-er-att-register]') || erAttNode('[data-er-att-sync]'));
            }
            function erAttLoad(force) {
                if(!erAttNode('[data-er-att-photo]') || erAttBusy || (erAttLoaded&&!force))return;
                erAttLoaded=true;
                erAttSetBusy(true);
                erAttMessage('Checking Attendance database registration…');
                erAttFetch(root.getAttribute('data-attendance-status-url'),'GET')
                    .then(function(data){
                        if (data.status === 'unconfigured') {
                            erAttRender(data);
                            erAttMessage('Configure Attendance DB on the server before registering employees.');
                            return null;
                        }
                        if (data.status === 'missing_branch') {
                            erAttRender(data);
                            erAttMessage(data.message || 'Assign an active Factor branch on Employment before Attendance registration.', 'error');
                            return null;
                        }
                        var needsLink = !data.registered;
                        var needsCodeSync = !!data.registered && data.code_aligned === false;
                        var needsBranchSync = !!data.registered && data.branch_aligned === false;
                        if (erAttCanWrite() && (needsLink || needsCodeSync || needsBranchSync)) {
                            erAttMessage(needsLink
                                ? 'Linking this employee to Attendance automatically…'
                                : (needsBranchSync
                                    ? 'Updating Attendance branch to match Employment…'
                                    : 'Updating Attendance employee code to match HRMS…'));
                            return erAttFetch(root.getAttribute('data-attendance-register-url'), 'POST').then(function(){
                                return erAttFetch(root.getAttribute('data-attendance-status-url'), 'GET');
                            }).then(function(synced){
                                erAttRender(synced || data);
                                erAttMessage(needsLink
                                    ? 'Employee linked to Attendance automatically.'
                                    : (needsBranchSync
                                        ? 'Attendance branch aligned with Employment.'
                                        : 'Attendance employee code aligned with HRMS.'), 'success');
                            });
                        }
                        erAttRender(data);
                        erAttMessage('');
                        return null;
                    })
                    .catch(function(e){erAttLoaded=false;erAttRenderFailure();erAttMessage((e.message || 'Unable to verify Attendance registration.') + ' Select Refresh to retry.','error');})
                    .then(function(){erAttSetBusy(false);});
            }
            function erAttSyncAll() {
                var url = root.getAttribute('data-attendance-sync-all-url');
                if (!url || erAttBusy) return;
                erAttSetBusy(true);
                erAttMessage('Registering/syncing all active employees into Attendance…');
                erAttFetch(url, 'POST').then(function(result){
                    var registered = Number((result && result.registered) || 0);
                    var synced = Number((result && result.synced) || 0);
                    var failed = Number((result && result.failed) || 0);
                    return erAttFetch(root.getAttribute('data-attendance-status-url'), 'GET').then(function(data){
                        erAttRender(data);
                        erAttLoaded = true;
                        erAttMessage(
                            'Company sync complete: ' + registered + ' registered, ' + synced + ' updated'
                            + (failed ? ', ' + failed + ' failed' : '') + '.',
                            failed ? 'error' : 'success'
                        );
                    });
                }).catch(function(e){
                    erAttMessage(e.message || 'Unable to sync all employees into Attendance.', 'error');
                }).then(function(){ erAttSetBusy(false); });
            }
            function erAttAction(method,url,data,successMessage) {
                if (erAttBusy) return;
                erAttSetBusy(true);
                erAttMessage('Saving Attendance changes…');
                erAttFetch(url,method,data).then(function(){
                    return erAttFetch(root.getAttribute('data-attendance-status-url'),'GET');
                }).then(function(value){
                    erAttRender(value);erAttLoaded=true;erAttMessage(successMessage,'success');
                }).catch(function(e){erAttMessage(e.message,'error');})
                    .then(function(){erAttSetBusy(false);});
            }
            // Face enrollment is separate from ordinary photographs.
            // Only local face-api model assets are loaded; biometric vectors never enter the UI response.
            var erFaceStream = null;
            var erFaceModelPromise = null;
            var erFaceBusy = false;
            var erFacePendingSamples = null;
            var erFaceReviewId = 0;
            var erFaceMode = 'enroll';
            function erFaceNode(sel) { return root.querySelector(sel); }
            function erFaceClock(value) {
                var raw = String(value || '').trim();
                var match = raw.match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/);
                if (!match) return raw || '—';
                var months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                var hour = Number(match[4]);
                var suffix = hour >= 12 ? 'PM' : 'AM';
                var hour12 = hour % 12 || 12;
                var zone = root.getAttribute('data-company-timezone') || 'Asia/Kolkata';
                return match[3] + ' ' + months[Number(match[2]) - 1] + ' ' + match[1] + ', ' + hour12 + ':' + match[5] + ' ' + suffix + ' (' + zone + ')';
            }
            function erFaceMessage(text, type) {
                [erFaceNode('[data-er-face-message]'), erFaceNode('[data-er-face-card-message]'), erFaceNode('[data-er-face-revoke-message]')].forEach(function (el) {
                    if (!el) return;
                    if (el.hasAttribute('data-er-face-revoke-message') && type !== 'error') return;
                    el.textContent = text || '';
                    el.classList.toggle('is-error', type === 'error');
                    el.classList.toggle('is-success', type === 'success');
                });
                if (type === 'success' && text && window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === 'function') {
                    window.HRMS_ADMIN.showToast(text, 'success');
                }
                if ((type === 'success' || !text) && text) {
                    window.setTimeout(function () {
                        [erFaceNode('[data-er-face-message]'), erFaceNode('[data-er-face-card-message]')].forEach(function (el) {
                            if (el && el.textContent === text) {
                                el.textContent = '';
                                el.classList.remove('is-success');
                            }
                        });
                    }, 2800);
                }
            }
            function erFaceSetModal(selector, open) {
                var modal = erFaceNode(selector);
                if (!modal) return;
                modal.hidden = !open;
                if (!open && (selector === '[data-er-face-modal]' || selector === '[data-er-face-test-modal]')) erFaceStop();
            }
            function erFaceSetStage(stage) {
                var modal = erFaceNode('[data-er-face-modal]');
                if (modal) modal.setAttribute('data-face-stage', stage);
                var consent = erFaceNode('[data-er-face-consent]');
                if (consent && stage !== 'captured' && stage !== 'submitting') consent.checked = false;
            }
            function erFaceSetTestStage(stage) {
                var modal = erFaceNode('[data-er-face-test-modal]');
                if (modal) modal.setAttribute('data-face-stage', stage);
            }
            function erFaceReviewState(state) {
                var node = erFaceNode('[data-er-face-review-state]');
                if (!node) return;
                var labels = { pending: 'Pending', approved: 'Approved', rejected: 'Rejected', expired: 'Expired' };
                node.textContent = labels[state] || 'Pending';
                node.classList.toggle('is-success', state === 'approved');
                node.classList.toggle('is-warning', state === 'rejected' || state === 'expired');
            }
            function erFaceStop() {
                if (erFaceStream) {
                    erFaceStream.getTracks().forEach(function(track){ track.stop(); });
                    erFaceStream = null;
                }
                [erFaceNode('[data-er-face-video]'), erFaceNode('[data-er-face-test-video]')].forEach(function (video) {
                    if (!video) return;
                    video.pause();
                    video.srcObject = null;
                });
                erFaceSetStage('idle');
                erFaceSetTestStage('idle');
                erFaceSyncControls();
            }
            function erFaceSyncControls() {
                var live = !!erFaceStream;
                var ready = root.dataset.faceRegistered === '1';
                var enrolled = root.dataset.faceEnrolled === '1';
                var held = !!(erFacePendingSamples && erFacePendingSamples.length);
                var start = erFaceNode('[data-er-face-start]');
                var capture = erFaceNode('[data-er-face-capture]');
                var retake = erFaceNode('[data-er-face-retake]');
                var submit = erFaceNode('[data-er-face-submit]');
                var test = erFaceNode('[data-er-face-test]');
                var stop = erFaceNode('[data-er-face-stop]');
                if (start) start.disabled = !ready || erFaceBusy || live;
                if (capture) {
                    capture.hidden = erFaceMode === 'test';
                    capture.disabled = erFaceMode === 'test' || !live || erFaceBusy;
                }
                if (retake) {
                    retake.hidden = erFaceMode === 'test';
                    retake.disabled = erFaceMode === 'test' || !held || erFaceBusy;
                }
                if (submit) {
                    submit.hidden = erFaceMode === 'test';
                    var consent = erFaceNode('[data-er-face-consent]');
                    submit.disabled = erFaceMode === 'test' || !held || erFaceBusy || !consent || !consent.checked;
                    submit.textContent = enrolled ? 'Replace Face' : 'Enroll Face';
                }
                if (test) {
                    test.hidden = erFaceMode !== 'test';
                    test.disabled = erFaceMode !== 'test' || !enrolled || !live || erFaceBusy;
                }
                var openEnroll = erFaceNode('[data-er-face-open-enroll]');
                if (openEnroll) {
                    openEnroll.disabled = !ready || erFaceBusy;
                    openEnroll.textContent = enrolled ? 'Replace Face' : 'Enroll Face';
                }
                var openTest = erFaceNode('[data-er-face-open-test]');
                if (openTest) openTest.disabled = !enrolled || erFaceBusy;
                var revokeOpen = erFaceNode('[data-er-face-revoke-open]');
                if (revokeOpen) revokeOpen.hidden = !enrolled;
                var more = erFaceNode('.er-face-more');
                var reviewMenu = erFaceNode('[data-er-face-review-menu]');
                if (more) more.hidden = !enrolled && !reviewMenu;
                if (stop) stop.disabled = !live || erFaceBusy;
            }
            root.addEventListener('change', function (event) {
                if (event.target.matches('[data-er-face-consent]')) erFaceSyncControls();
            });
            function erFaceClearPreview() {
                var preview = erFaceNode('[data-er-face-preview]');
                if (!preview) return;
                preview.removeAttribute('src');
                preview.hidden = true;
            }
            function erFaceRestoreStartControl() {
                var start = erFaceNode('[data-er-face-start]');
                if (start) start.disabled = root.dataset.faceRegistered !== '1' || erFaceBusy;
            }
            function erFaceCameraError(error) {
                var name = error && error.name ? String(error.name) : '';
                if (name === 'NotAllowedError' || name === 'PermissionDeniedError') {
                    return 'Camera permission was denied. Allow camera access for this HTTPS site, then try again.';
                }
                if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
                    return 'No usable camera was found on this device.';
                }
                if (name === 'NotReadableError' || name === 'TrackStartError') {
                    return 'The camera is unavailable or is being used by another application.';
                }
                if (name === 'SecurityError') {
                    return 'The browser blocked camera access. Use HTTPS and review site camera permissions.';
                }
                return error && error.message ? error.message : 'Camera could not be started.';
            }
            function erFaceRenderSamples(images) {
                var holder = erFaceNode('[data-er-face-samples]');
                if (!holder) return;
                var list = Array.isArray(images) ? images.slice() : [];
                list.sort(function(a, b){ return Number(a.sample_index || 0) - Number(b.sample_index || 0); });
                if (!list.length) {
                    holder.innerHTML = '';
                    holder.hidden = true;
                    holder.classList.remove('is-visible');
                    return;
                }
                holder.innerHTML = list.map(function(image, index){
                    var idx = Number(image.sample_index || (index + 1));
                    var url = erAppendAuth(String(image.protected_url || ''));
                    if (!url || /[\\/]files[\\/]attendance/i.test(url)) return '';
                    url += (url.indexOf('?') === -1 ? '?' : '&') + 'cb=' + Date.now();
                    var caption = list.length > 1 ? 'Stored photograph ' + idx : 'Enrolled photograph';
                    return '<figure class="er-face-sample"><img src="' + url.replace(/"/g, '&quot;') + '" alt="' + caption + '"><span>' + caption + '</span></figure>';
                }).join('');
                holder.hidden = false;
                holder.classList.add('is-visible');
            }
            function erFaceRefreshState(data, preserveMessage) {
                if (!erFaceNode('[data-er-face-card]')) return;
                var ready = (data.registered === undefined ? root.dataset.faceRegistered === '1' : !!data.registered)
                    && data.branch_aligned !== false;
                root.dataset.faceRegistered = ready ? '1' : '0';
                root.dataset.faceEnrolled = data.face_enrolled ? '1' : '0';
                var label = erFaceNode('[data-er-face-current]');
                if (label) {
                    label.textContent = !ready
                        ? (data.status === 'missing_branch' ? 'Branch Required' : 'Registration Required')
                        : (data.face_enrolled ? 'Enrolled' : 'Not enrolled');
                    label.classList.toggle('is-success', !!data.face_enrolled);
                    label.classList.toggle('is-warning', !data.face_enrolled);
                }
                var legacy = erFaceNode('[data-er-face-legacy]');
                if (legacy) legacy.hidden = data.capture_method !== 'legacy_multi';
                erFaceRenderSamples(data.face_enrolled ? (data.images || []) : []);
                var method = erFaceNode('[data-er-face-method]');
                if (method) {
                    method.textContent = data.capture_method === 'legacy_multi'
                        ? 'Earlier multi-photograph record'
                        : (data.face_enrolled ? 'Single photograph' : 'Not captured');
                }
                var enrollmentId = erFaceNode('[data-er-face-enrollment-id]');
                if (enrollmentId) enrollmentId.textContent = data.enrollment_id ? String(data.enrollment_id) : '—';
                var template = erFaceNode('[data-er-face-template]');
                var sha = data.images && data.images[0] && data.images[0].sha256 ? String(data.images[0].sha256) : '';
                if (template) template.textContent = sha ? sha.slice(0, 12) : (data.enrollment_id ? String(data.enrollment_id) : '—');
                erFaceSyncControls();
                if (Object.prototype.hasOwnProperty.call(data, 'enrolled_at')) {
                    var lastFace = erFaceNode('[data-er-face-last]');
                    if (lastFace) lastFace.textContent = data.enrolled_at ? erFaceClock(data.enrolled_at) : '—';
                }
                if (preserveMessage) return;
                if (!ready) {
                    erFaceMessage(data.status === 'missing_branch'
                        ? 'Assign an active Factor branch on Employment before face enrollment.'
                        : (data.branch_aligned === false
                            ? 'Update registration so the Factor branch matches Employment.'
                            : 'Register the employee in Attendance before enrollment.'), 'error');
                }
            }
            function erFaceLoadLibrary() {
                if (erFaceModelPromise) return erFaceModelPromise;
                erFaceModelPromise = new Promise(function(resolve, reject){
                    function models() {
                        var url = root.getAttribute('data-face-model-url');
                        if (!url || !window.faceapi) { reject(new Error('Face recognition assets are unavailable.')); return; }
                        Promise.all([
                            faceapi.nets.tinyFaceDetector.loadFromUri(url),
                            faceapi.nets.faceLandmark68Net.loadFromUri(url),
                            faceapi.nets.faceRecognitionNet.loadFromUri(url)
                        ]).then(resolve).catch(reject);
                    }
                    if (window.faceapi) { models(); return; }
                    var script = document.createElement('script');
                    script.src = root.getAttribute('data-face-js-url') || '';
                    script.async = true;
                    script.onload = models;
                    script.onerror = function(){ reject(new Error('Unable to load the local face detection script.')); };
                    document.head.appendChild(script);
                }).catch(function(error){ erFaceModelPromise = null; throw error; });
                return erFaceModelPromise;
            }
            function erFaceRequest(method, body, urlOverride) {
                var url = urlOverride || root.getAttribute('data-face-enrollment-url');
                var csrf = root.getAttribute('data-csrf-hash') || '';
                var headers = {'Accept':'application/json', 'Content-Type':'application/json', 'X-Requested-With':'XMLHttpRequest'};
                if (csrf) headers['X-CSRF-TOKEN'] = csrf;
                var request = {method:method, credentials:'same-origin', headers:headers};
                if (method !== 'GET') request.body = JSON.stringify(body || {});
                return fetch(erAppendAuth(url), request).then(function(response){ return response.text().then(function(raw){
                    var json = null;
                    var contentType = String(response.headers.get('content-type') || '').toLowerCase();
                    if (contentType.indexOf('application/json') !== -1 || contentType.indexOf('+json') !== -1) {
                        try { json=raw ? JSON.parse(raw) : {}; } catch(err) { json=null; }
                    }
                    if (!json || typeof json.success === 'undefined') throw new Error('Face enrollment service returned a non-JSON response (HTTP ' + response.status + '). Refresh the page or sign in again.');
                    if (!response.ok || !json.success) {
                        var msg = json.message || 'Face enrollment request failed.';
                        var state = json.data && json.data.integration_state ? String(json.data.integration_state) : '';
                        var hint = json.data && json.data.debug && json.data.debug.hint ? String(json.data.debug.hint) : '';
                        // Prefer the specific server validation / runtime message; append a short safe hint only when useful.
                        if (hint && msg.indexOf(hint) === -1 && state && state !== 'enrollment_error') {
                            msg = msg + ' (' + hint + ')';
                        } else if (hint && /employee mapping/i.test(msg) && hint.length >= 8) {
                            msg = hint;
                        }
                        var err = new Error(msg);
                        err.faceData = json.data || null;
                        throw err;
                    }
                    return json.data || {};
                }); });
            }
            async function erFaceStart() {
                if (erFaceBusy || root.dataset.faceRegistered !== '1') return;
                if (!window.isSecureContext || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    erFaceMessage('Camera capture requires HTTPS and browser camera permissions.', 'error');
                    erFaceSetStage('idle');
                    return;
                }
                erFaceBusy = true;
                var start = erFaceNode('[data-er-face-start]');
                if (start) start.disabled = true;
                erFaceMessage('Loading the local face recognition models…');
                try {
                    await erFaceLoadLibrary();
                    if (erFaceStream) erFaceStop();
                    var video = erFaceNode('[data-er-face-video]');
                    if (!video) throw new Error('Camera preview is missing.');
                    erFaceStream = await navigator.mediaDevices.getUserMedia({
                        video:{facingMode:'user',width:{ideal:1280},height:{ideal:720}}, audio:false
                    });
                    video.srcObject = erFaceStream;
                    await video.play();
                    erFaceSetStage('live');
                    erFaceMessage('Camera ready. Center one face in the guide, then capture it.');
                } catch(error) {
                    erFaceStop();
                    erFaceMessage(erFaceCameraError(error), 'error');
                } finally {
                    erFaceBusy = false;
                    erFaceSyncControls();
                }
            }
            function erFaceFrame(video) {
                var vw = video.videoWidth || 0;
                var vh = video.videoHeight || 0;
                if (!vw || !vh) throw new Error('The camera frame is not ready yet.');
                var scale = Math.min(1, 1280 / vw);
                var canvas = document.createElement('canvas');
                canvas.width = Math.max(1, Math.round(vw * scale));
                canvas.height = Math.max(1, Math.round(vh * scale));
                var ctx = canvas.getContext('2d');
                if (!ctx) throw new Error('Unable to capture enrollment photograph.');
                ctx.translate(canvas.width, 0);
                ctx.scale(-1, 1);
                ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                return canvas;
            }
            function erFaceApplyEnrollment(result, message) {
                erFacePendingSamples = null;
                erFaceClearPreview();
                erFaceReviewId = 0;
                var review = erFaceNode('[data-er-face-review]');
                if (review) review.hidden = true;
                var reviewReason = erFaceNode('[data-er-face-review-reason]');
                if (reviewReason) reviewReason.value = '';
                erFaceStop();
                erFaceSetModal('[data-er-face-modal]', false);
                erFaceSetModal('[data-er-face-review-modal]', false);
                erFaceSetModal('[data-er-face-revoke-modal]', false);
                var menu = erFaceNode('[data-er-face-menu]');
                if (menu) menu.hidden = true;
                var enrolled = !!result.face_enrolled;
                root.dataset.faceEnrolled = enrolled ? '1' : '0';
                var faceLabel = erFaceNode('[data-er-att-face]');
                if (faceLabel) faceLabel.textContent = enrolled ? 'Enrolled' : 'Not enrolled';
                erFaceRefreshState(result || {}, true);
                erFaceMessage(message, 'success');
                var signedConsent = erFaceNode('[data-er-face-consent]');
                if (signedConsent) signedConsent.checked = false;
            }
            function erFaceRegionQuality(canvas, box) {
                var ctx = canvas.getContext('2d');
                if (!ctx) throw new Error('Unable to check the photograph.');
                var x = Math.max(0, Math.floor(box.x));
                var y = Math.max(0, Math.floor(box.y));
                var w = Math.min(Math.floor(box.width), canvas.width - x);
                var h = Math.min(Math.floor(box.height), canvas.height - y);
                var pixels = ctx.getImageData(x, y, Math.max(1, w), Math.max(1, h)).data;
                var sum = 0, energy = 0, count = 0, previous = null;
                for (var i = 0; i < pixels.length; i += 16) {
                    var luminance = pixels[i] * 0.299 + pixels[i + 1] * 0.587 + pixels[i + 2] * 0.114;
                    sum += luminance;
                    count++;
                    if (previous !== null) energy += Math.abs(luminance - previous);
                    previous = luminance;
                }
                return { mean: count ? sum / count : 0, sharp: count ? energy / count : 0 };
            }
            function erFaceAssess(canvas, face) {
                var box = face.detection && face.detection.box;
                var score = face.detection && typeof face.detection.score === 'number' ? face.detection.score : 0;
                if (!box || box.width < 120 || box.height < 120 || score < 0.75) {
                    throw new Error('Move closer and look at the camera. The face must be clear and confidently detected.');
                }
                if (box.x < 24 || box.y < 24 || (box.x + box.width) > (canvas.width - 24) || (box.y + box.height) > (canvas.height - 24)) {
                    throw new Error('Center the face in the frame, away from the edges.');
                }
                var centerX = box.x + (box.width / 2);
                var centerY = box.y + (box.height / 2);
                if (centerX < canvas.width * 0.2 || centerX > canvas.width * 0.8 || centerY < canvas.height * 0.15 || centerY > canvas.height * 0.85) {
                    throw new Error('Move the face toward the center of the frame.');
                }
                var light = erFaceRegionQuality(canvas, box);
                if (light.mean < 50 || light.mean > 210) {
                    throw new Error('The face is too dark or too bright. Improve the lighting and capture again.');
                }
                if (light.sharp < 4) {
                    throw new Error('The photograph is not sharp enough. Hold still and capture again.');
                }
            }
            async function erFaceDetectFrame(video) {
                video = video || erFaceNode('[data-er-face-video]');
                if (!video) throw new Error('Camera preview is missing.');
                var canvas = erFaceFrame(video);
                var options = new faceapi.TinyFaceDetectorOptions({inputSize:416,scoreThreshold:0.65});
                var all = await faceapi.detectAllFaces(canvas, options).withFaceLandmarks().withFaceDescriptors();
                if (!all || all.length !== 1 || !all[0].descriptor || all[0].descriptor.length !== 128) {
                    throw new Error(all && all.length > 1
                        ? 'Capture rejected. Exactly one face must be in the frame.'
                        : 'Keep exactly one clearly visible face in the camera and capture again.');
                }
                erFaceAssess(canvas, all[0]);
                var jpeg = canvas.toDataURL('image/jpeg', 0.86);
                if (!jpeg || jpeg.indexOf('data:image/jpeg') !== 0) {
                    throw new Error('Unable to encode the enrollment photograph.');
                }
                return { descriptor: Array.from(all[0].descriptor), image: jpeg };
            }
            async function erFaceCapture() {
                if (erFaceBusy || !erFaceStream) return;
                erFaceBusy = true;
                erFaceSyncControls();
                try {
                    erFaceMessage('Checking the face, lighting and sharpness…');
                    var sample = await erFaceDetectFrame();
                    erFacePendingSamples = [sample];
                    var preview = erFaceNode('[data-er-face-preview]');
                    if (preview) preview.src = sample.image;
                    var consent = erFaceNode('[data-er-face-consent]');
                    if (consent) consent.checked = false;
                    erFaceSetStage('captured');
                    erFaceMessage('Photograph ready. Confirm consent, then enroll. Retake if it is not clear.');
                } catch (error) {
                    erFaceSetStage(erFaceStream ? 'live' : 'idle');
                    erFaceMessage(error.message || 'The photograph was not accepted.', 'error');
                } finally {
                    erFaceBusy = false;
                    erFaceSyncControls();
                }
            }
            function erFaceRetake() {
                erFacePendingSamples = null;
                var preview = erFaceNode('[data-er-face-preview]');
                if (preview) preview.removeAttribute('src');
                var consent = erFaceNode('[data-er-face-consent]');
                if (consent) consent.checked = false;
                if (erFaceStream) {
                    erFaceSetStage('live');
                    erFaceMessage('Camera ready. Capture the face again.');
                } else {
                    erFaceSetStage('idle');
                    erFaceMessage('Start the camera to capture again.');
                }
                erFaceSyncControls();
            }
            async function erFaceSubmit() {
                if (erFaceBusy || !erFacePendingSamples || erFacePendingSamples.length !== 1) {
                    erFaceMessage('Capture one face photograph before enrolling.', 'error');
                    return;
                }
                var consent = erFaceNode('[data-er-face-consent]');
                if (!consent || !consent.checked) {
                    erFaceMessage('Confirm biometric consent before enrolling this photograph.', 'error');
                    return;
                }
                erFaceBusy = true;
                erFaceSetStage('submitting');
                var submit = erFaceNode('[data-er-face-submit]');
                if (submit) submit.disabled = true;
                var replacing = root.dataset.faceEnrolled === '1';
                try {
                    erFaceMessage(replacing ? 'Replacing the enrolled face…' : 'Saving the encrypted enrollment…');
                    var payload = {
                        samples: erFacePendingSamples,
                        replace: replacing,
                        consent_confirmed: true
                    };
                    if (erFaceReviewId > 0) payload.duplicate_review_id = erFaceReviewId;
                    var result = await erFaceRequest('POST', payload);
                    erFaceApplyEnrollment(result, replacing
                        ? 'Face replaced. The new photograph and enrollment time are shown.'
                        : 'Face enrolled. The new photograph and enrollment time are shown.');
                } catch(error) {
                    erFaceSetStage('captured');
                    var review = error && error.faceData ? error.faceData : null;
                    if (review && review.integration_state === 'duplicate_review_required' && review.review_id) {
                        erFaceReviewId = 0;
                        if (root.getAttribute('data-face-review-allowed') !== '1') {
                            var reviewModal = erFaceNode('[data-er-face-review-modal]');
                            var handoff = erFaceNode('[data-er-face-handoff]');
                            var handoffText = erFaceNode('[data-er-face-handoff-text]');
                            var decisionBox = erFaceNode('[data-er-face-review]');
                            if (reviewModal) reviewModal.hidden = false;
                            if (decisionBox) decisionBox.hidden = true;
                            erFaceReviewState('pending');
                            if (handoff) handoff.hidden = false;
                            if (handoffText) handoffText.textContent = 'Review ' + review.review_id + ' is waiting. An Owner or a person with duplicate-review permission can resolve it without using your login. Enter the clearance id they give you to submit this same capture.';
                            erFaceMessage('Possible duplicate enrollment. Review ' + review.review_id + ' needs a separately authorized reviewer. No conflicting employee details are shown here.', 'error');
                            return;
                        }
                        erFaceMessage(error.message || 'Possible duplicate enrollment. Manual review is required.', 'error');
                        if (review.previous_enrollment_active) {
                            erFaceStop();
                            erFaceSetStage('captured');
                            erAttFetch(root.getAttribute('data-attendance-status-url'), 'GET').then(function(data){
                                if (data) erFaceRefreshState(data, true);
                                erFaceMessage(error.message || 'Possible duplicate enrollment. The previous enrollment remains active.', 'error');
                            }).catch(function(){});
                        }
                        erFaceLoadReview(review.review_id, error.message || 'Possible duplicate enrollment. Manual review is required.');
                        return;
                    }
                    erFaceMessage(error.message || 'Unable to complete enrollment.', 'error');
                    var preserved = (review && review.previous_enrollment_active)
                        || (error && error.message && error.message.indexOf('previous enrollment remains active') !== -1);
                    if (preserved) {
                        erFaceStop();
                        erFaceSetStage('captured');
                        erAttFetch(root.getAttribute('data-attendance-status-url'), 'GET').then(function(data){
                            if (data) erFaceRefreshState(data, true);
                            erFaceMessage(error.message || 'Face replacement failed. The previous enrollment remains active.', 'error');
                        }).catch(function(){});
                    }
                } finally {
                    erFaceBusy = false;
                    erFaceSyncControls();
                }
            }
            function erFaceTestMessage(text, type) {
                var el = erFaceNode('[data-er-face-test-message]');
                if (!el) return;
                el.textContent = text || '';
                el.classList.toggle('is-error', type === 'error');
                el.classList.toggle('is-success', type === 'success');
            }
            async function erFaceTestStart() {
                if (erFaceBusy || root.dataset.faceEnrolled !== '1') return;
                if (!window.isSecureContext || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    erFaceTestMessage('Camera capture requires HTTPS and browser camera permissions.', 'error');
                    return;
                }
                erFaceBusy = true;
                try {
                    erFaceTestMessage('Loading the local face recognition models…');
                    await erFaceLoadLibrary();
                    erFaceTestMessage('Starting the camera…');
                    if (erFaceStream) erFaceStop();
                    var video = erFaceNode('[data-er-face-test-video]');
                    if (!video) throw new Error('Camera preview is missing.');
                    erFaceStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false });
                    video.srcObject = erFaceStream;
                    await video.play();
                    erFaceSetTestStage('live');
                    erFaceTestMessage('Center one face, then test this frame. Nothing is enrolled or punched.');
                } catch (error) {
                    erFaceStop();
                    erFaceTestMessage(erFaceCameraError(error), 'error');
                } finally {
                    erFaceBusy = false;
                }
            }
            async function erFaceTest() {
                if (erFaceBusy || !erFaceStream || root.dataset.faceEnrolled !== '1') return;
                var video = erFaceNode('[data-er-face-test-video]');
                erFaceBusy = true;
                erFaceSetTestStage('submitting');
                try {
                    erFaceTestMessage('Testing recognition against the enrolled face…');
                    var sample = await erFaceDetectFrame(video);
                    var result = await erFaceRequest('POST', {
                        consent_confirmed: true,
                        descriptor: sample.descriptor
                    }, root.getAttribute('data-face-recognition-url'));
                    erFaceSetTestStage('live');
                    erFaceTestMessage(result.matched
                        ? 'Recognition matched this employee. Attendance was not changed.'
                        : 'Recognition did not match this employee. Attendance was not changed.', result.matched ? 'success' : 'error');
                } catch (error) {
                    erFaceSetTestStage(erFaceStream ? 'live' : 'idle');
                    erFaceTestMessage(error.message || 'Recognition test failed.', 'error');
                } finally {
                    erFaceBusy = false;
                }
            }
            async function erFaceRevoke() {
                if (erFaceBusy || root.dataset.faceEnrolled !== '1') return;
                var confirm=erFaceNode('[data-er-face-revoke-confirm]');
                var reason=erFaceNode('[data-er-face-revoke-reason]');
                if (!confirm || !confirm.checked || !reason || reason.value.trim().length < 8) {
                    erFaceMessage('Confirm revocation and enter a reason of at least eight characters.', 'error');return;
                }
                erFaceBusy=true;
                erFaceMessage('Revoking biometric enrollment…');
                try {
                    var revoked = await erFaceRequest('DELETE',{confirm:true,reason:reason.value.trim()});
                    confirm.checked=false;
                    reason.value='';
                    erFaceApplyEnrollment(revoked, 'Face enrollment revoked. The previous template is no longer active.');
                } catch(error) {
                    erFaceMessage(error.message || 'Unable to revoke enrollment.', 'error');
                } finally {
                    erFaceBusy=false;
                    erFaceRestoreStartControl();
                }
            }
            function erFaceLoadReview(reviewId, fallback) {
                var box = erFaceNode('[data-er-face-review]');
                var text = erFaceNode('[data-er-face-review-text]');
                var list = erFaceNode('[data-er-face-review-conflicts]');
                var modal = erFaceNode('[data-er-face-review-modal]');
                var lookup = erFaceNode('[data-er-face-review-lookup]');
                if (modal) modal.hidden = false;
                if (lookup) lookup.hidden = true;
                erFaceReviewState('pending');
                if (box) { box.hidden = false; box.setAttribute('data-review-id', String(reviewId)); }
                if (text) text.textContent = 'Loading the conflicting enrollment…';
                if (list) list.innerHTML = '';
                var url = root.getAttribute('data-face-review-url') + '/' + encodeURIComponent(String(reviewId));
                erFaceRequest('GET', null, url).then(function(detail){
                    var conflicts = Array.isArray(detail.conflicts) ? detail.conflicts : [];
                    var outside = Number(detail.outside_scope_count || 0);
                    if (!detail.can_decide || outside > 0) {
                        if (text) text.textContent = 'A conflicting enrollment is outside your authorized branch. Employee details are hidden. Someone authorized for every conflicting branch must review it.';
                        var distinct = erFaceNode('[data-er-face-review-distinct]');
                        var conflict = erFaceNode('[data-er-face-review-conflict]');
                        if (distinct) distinct.disabled = true;
                        if (conflict) conflict.disabled = true;
                        return;
                    }
                    if (text) text.textContent = fallback + ' ' + (detail.identity_prompt || '');
                    if (!list) return;
                    list.innerHTML = conflicts.map(function(person){
                        var id = Number(person.hrms_employee_id || 0);
                        var name = String(person.name || 'Employee');
                        var branch = String(person.branch_id || '');
                        var when = String(person.enrolled_at || 'unknown time');
                        return '<label class="er-face-check">Conflicting enrollment ' + Number(person.enrollment_id || 0)
                            + ' for ' + name.replace(/[<>&]/g, '') + ' (' + branch.replace(/[<>&]/g, '') + '), enrolled ' + when.replace(/[<>&]/g, '')
                            + '. Employee code <input type="text" data-er-face-review-code="' + id + '" maxlength="80" autocomplete="off"></label>';
                    }).join('');
                    var distinctBtn = erFaceNode('[data-er-face-review-distinct]');
                    var conflictBtn = erFaceNode('[data-er-face-review-conflict]');
                    if (distinctBtn) distinctBtn.disabled = false;
                    if (conflictBtn) conflictBtn.disabled = false;
                }).catch(function(loadError){
                    var message = loadError.message || fallback;
                    if (text) text.textContent = message;
                    if (/expired/i.test(message)) erFaceReviewState('expired');
                });
            }
            async function erFaceHandoffSubmit() {
                if (erFaceBusy) return;
                var idInput = erFaceNode('[data-er-face-handoff-id]');
                var clearance = idInput ? parseInt(idInput.value || '0', 10) : 0;
                if (!clearance || !erFacePendingSamples) {
                    erFaceMessage('Keep this page open and enter the clearance id from the reviewer.', 'error');
                    return;
                }
                erFaceBusy = true;
                try {
                    var result = await erFaceRequest('POST', {
                        samples: erFacePendingSamples,
                        replace: root.dataset.faceEnrolled === '1',
                        consent_confirmed: true,
                        duplicate_review_id: clearance
                    });
                    var handoff = erFaceNode('[data-er-face-handoff]');
                    if (handoff) handoff.hidden = true;
                    erFaceSetModal('[data-er-face-review-modal]', false);
                    erFaceApplyEnrollment(result, 'Face enrolled with the reviewer clearance. The other employee template was not approved or changed.');
                } catch (error) {
                    erFaceMessage(error.message || 'The clearance did not match this capture.', 'error');
                } finally {
                    erFaceBusy = false;
                    erFaceRestoreStartControl();
                }
            }
            async function erFaceReview(decision) {
                if (erFaceBusy) return;
                var box = erFaceNode('[data-er-face-review]');
                var reviewId = box ? parseInt(box.getAttribute('data-review-id') || '0', 10) : 0;
                var reasonEl = erFaceNode('[data-er-face-review-reason]');
                var reason = reasonEl ? reasonEl.value.trim() : '';
                var identity = erFaceNode('[data-er-face-review-identity]');
                var targetCode = erFaceNode('[data-er-face-review-target]');
                var verified = [];
                root.querySelectorAll('[data-er-face-review-code]').forEach(function(input){
                    verified.push({
                        hrms_employee_id: Number(input.getAttribute('data-er-face-review-code') || 0),
                        employee_code: input.value.trim()
                    });
                });
                if (!reviewId || reason.length < 8) {
                    erFaceMessage('Enter a review reason of at least eight characters.', 'error');
                    return;
                }
                if (decision === 'distinct' && (!identity || !identity.checked || !verified.length || !targetCode || targetCode.value.trim() === '')) {
                    erFaceMessage('Verify the employee identity and enter the employee code of the person being enrolled and each conflicting employee.', 'error');
                    return;
                }
                erFaceBusy = true;
                try {
                    var reviewed = await erFaceRequest('POST', {
                        review_id: reviewId,
                        decision: decision,
                        reason: reason,
                        identity_verified: !!(identity && identity.checked),
                        target_employee_code: targetCode ? targetCode.value.trim() : '',
                        verified_conflicts: verified
                    }, root.getAttribute('data-face-review-url'));
                    if (decision === 'conflict') {
                        erFacePendingSamples = null;
                        erFaceReviewId = 0;
                        erFaceReviewState('rejected');
                        erFaceMessage(reviewed.message || 'Conflict confirmed. No template was approved and the previous enrollment remains active.', 'error');
                        return;
                    }
                    erFaceReviewState('approved');
                    var clearance = Number(reviewed.clearance_id || 0);
                    if (!clearance || !erFacePendingSamples) {
                        erFaceReviewId = clearance;
                        if (box) box.hidden = true;
                        erFaceMessage(reviewed.message || 'Review recorded. Capture the same face again only if this photograph was discarded.', 'success');
                        return;
                    }
                    erFaceReviewId = clearance;
                    if (box) box.hidden = true;
                    var result = await erFaceRequest('POST', {
                        samples: erFacePendingSamples,
                        replace: root.dataset.faceEnrolled === '1',
                        consent_confirmed: true,
                        duplicate_review_id: clearance
                    });
                    erFaceApplyEnrollment(result, 'Face enrolled after a distinct-person review. The other employee template was not approved or changed.');
                } catch (error) {
                    erFaceMessage(error.message || 'Duplicate review could not be saved.', 'error');
                } finally {
                    erFaceBusy = false;
                    erFaceRestoreStartControl();
                }
            }
            function erFaceOpen(mode) {
                if (mode === 'test') {
                    if (root.dataset.faceEnrolled !== '1') return;
                    erFaceStop();
                    erFaceTestMessage('');
                    erFaceSetTestStage('idle');
                    var testModal = erFaceNode('[data-er-face-test-modal]');
                    if (testModal) testModal.hidden = false;
                    if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
                    return;
                }
                if (root.dataset.faceRegistered !== '1') {
                    erFaceMessage('Register the employee in Attendance before enrollment.', 'error');
                    return;
                }
                erFaceMode = 'enroll';
                var title = erFaceNode('[data-er-face-modal-title]');
                if (title) title.textContent = root.dataset.faceEnrolled === '1' ? 'Replace Face' : 'Enroll Face';
                erFacePendingSamples = null;
                erFaceClearPreview();
                erFaceSetStage('idle');
                erFaceSetModal('[data-er-face-modal]', true);
                erFaceSyncControls();
                if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
            }
            function erFaceCloseCapture() {
                erFacePendingSamples = null;
                erFaceClearPreview();
                var enrollModal = erFaceNode('[data-er-face-modal]');
                var testModal = erFaceNode('[data-er-face-test-modal]');
                if (enrollModal) enrollModal.hidden = true;
                if (testModal) testModal.hidden = true;
                erFaceStop();
                erFaceMessage('');
            }
            root.addEventListener('click',function(event){
                var menu = erFaceNode('[data-er-face-menu]');
                if (menu && !event.target.closest('.er-face-more')) menu.hidden = true;
                if(event.target.closest('[data-er-face-more]')){
                    if (menu) {
                        menu.hidden = !menu.hidden;
                        event.target.closest('[data-er-face-more]').setAttribute('aria-expanded', menu.hidden ? 'false' : 'true');
                    }
                    return;
                }
                if(event.target.closest('[data-er-face-open-enroll]')){erFaceOpen('enroll');return;}
                if(event.target.closest('[data-er-face-open-test]')){erFaceOpen('test');return;}
                if(event.target.closest('[data-er-face-test-close]') || event.target === erFaceNode('[data-er-face-test-modal]')){
                    var testModalClose = erFaceNode('[data-er-face-test-modal]');
                    if (testModalClose) testModalClose.hidden = true;
                    erFaceStop();
                    return;
                }
                if(event.target.closest('[data-er-face-test-start]')){erFaceTestStart();return;}
                if(event.target.closest('[data-er-face-test-run]')){erFaceTest();return;}
                if(event.target.closest('[data-er-face-test-stop]')){erFaceStop();erFaceTestMessage('Camera stopped.');return;}
                if(event.target.closest('[data-er-face-modal-close]')){erFaceCloseCapture();return;}
                if(event.target === erFaceNode('[data-er-face-modal]')){erFaceCloseCapture();return;}
                if(event.target.closest('[data-er-face-revoke-open]')){
                    if (menu) menu.hidden = true;
                    var revokeModal = erFaceNode('[data-er-face-revoke-modal]');
                    if (revokeModal) revokeModal.hidden = false;
                    return;
                }
                if(event.target.closest('[data-er-face-revoke-close]') || event.target === erFaceNode('[data-er-face-revoke-modal]')){
                    var revokeModalClose = erFaceNode('[data-er-face-revoke-modal]');
                    if (revokeModalClose) revokeModalClose.hidden = true;
                    return;
                }
                if(event.target.closest('[data-er-face-review-menu]')){
                    if (menu) menu.hidden = true;
                    var reviewModal = erFaceNode('[data-er-face-review-modal]');
                    var lookup = erFaceNode('[data-er-face-review-lookup]');
                    var decision = erFaceNode('[data-er-face-review]');
                    if (reviewModal) reviewModal.hidden = false;
                    if (lookup) lookup.hidden = false;
                    if (decision) decision.hidden = true;
                    erFaceReviewState('pending');
                    return;
                }
                if(event.target.closest('[data-er-face-review-close]') || event.target === erFaceNode('[data-er-face-review-modal]')){
                    var reviewModalClose = erFaceNode('[data-er-face-review-modal]');
                    if (reviewModalClose) reviewModalClose.hidden = true;
                    return;
                }
                if(event.target.closest('[data-er-face-start]')){erFaceStart();return;}
                if(event.target.closest('[data-er-face-capture]')){erFaceCapture();return;}
                if(event.target.closest('[data-er-face-retake]')){erFaceRetake();return;}
                if(event.target.closest('[data-er-face-submit]')){erFaceSubmit();return;}
                if(event.target.closest('[data-er-face-stop]')){erFaceStop();erFaceMessage('Camera stopped. Start it again to capture.');return;}
                if(event.target.closest('[data-er-face-revoke]')){erFaceRevoke();return;}
                if(event.target.closest('[data-er-face-review-distinct]')){erFaceReview('distinct');return;}
                if(event.target.closest('[data-er-face-review-conflict]')){erFaceReview('conflict');return;}
                if(event.target.closest('[data-er-face-review-open]')){
                    var openId = erFaceNode('[data-er-face-review-open-id]');
                    var opened = openId ? parseInt(openId.value || '0', 10) : 0;
                    if (opened > 0) erFaceLoadReview(opened, 'Review the conflicting enrollment. Recording a decision does not enroll the face.');
                    return;
                }
                if(event.target.closest('[data-er-face-handoff-submit]')){erFaceHandoffSubmit();return;}
                var otherTab=event.target.closest('[data-er-tab]');
                if(otherTab && otherTab.getAttribute('data-er-tab') !== 'photo'){
                    erFaceCloseCapture();
                    var reviewModalLeave = erFaceNode('[data-er-face-review-modal]');
                    var revokeModalLeave = erFaceNode('[data-er-face-revoke-modal]');
                    if (reviewModalLeave) reviewModalLeave.hidden = true;
                    if (revokeModalLeave) revokeModalLeave.hidden = true;
                }
            });
            document.addEventListener('keydown', function (event) {
                if (event.key !== 'Escape') return;
                var menuKey = erFaceNode('[data-er-face-menu]');
                var captureModal = erFaceNode('[data-er-face-modal]');
                var testModalKey = erFaceNode('[data-er-face-test-modal]');
                var reviewModalKey = erFaceNode('[data-er-face-review-modal]');
                var revokeModalKey = erFaceNode('[data-er-face-revoke-modal]');
                if (menuKey && !menuKey.hidden) { menuKey.hidden = true; return; }
                if (revokeModalKey && !revokeModalKey.hidden) { revokeModalKey.hidden = true; return; }
                if (reviewModalKey && !reviewModalKey.hidden) { reviewModalKey.hidden = true; return; }
                if (testModalKey && !testModalKey.hidden) { testModalKey.hidden = true; erFaceStop(); return; }
                if (captureModal && !captureModal.hidden) erFaceCloseCapture();
            });
            document.addEventListener('visibilitychange',function(){if(document.hidden)erFaceCloseCapture();});
            window.addEventListener('hashchange',erFaceStop);
            window.addEventListener('pagehide',function(){ erFacePendingSamples = null; erFaceStop(); });
            document.addEventListener('click',function(event){
                if(erFaceStream && event.target.closest('[data-hrms-nav],[data-nav-page],.hrms-sidebar a'))erFaceStop();
            });

            var phonePicker = root.querySelector('[data-er-phone-picker]');
            var phoneSection = root.querySelector('[data-er-phone-section]');
            var mobileHub = root.querySelector('[data-er-mobile-hub]');
            var mobileSubhead = root.querySelector('[data-er-mobile-subhead]');
            var ownPhoneHub = root.getAttribute('data-is-own-profile') === '1' && mobileHub
                && (document.documentElement.classList.contains('hrms-phone-view') || window.matchMedia('(max-width: 820px)').matches);
            if (ownPhoneHub) {
                root.classList.add('er-mobile-hub-ready');
                root.querySelectorAll('.er-tabs [data-er-tab]').forEach(function (tab) {
                    if (tab.hidden && tab.hasAttribute('data-sa-surface')) return;
                    var row = document.createElement('button');
                    row.type = 'button';
                    row.setAttribute('data-er-hub-tab', tab.getAttribute('data-er-tab'));
                    row.textContent = tab.textContent.trim();
                    mobileHub.appendChild(row);
                });
                mobileHub.hidden = false;
                root.querySelectorAll('[data-er-panel]').forEach(function (panel) { panel.hidden = true; });
                history.replaceState({ hrmsProfileTab: '' }, '');
                root.addEventListener('hrms-sa-rendered', function () {
                    var saTab = root.querySelector('[data-er-tab="self-attendance"]');
                    if (!saTab || saTab.hidden || mobileHub.querySelector('[data-er-hub-tab="self-attendance"]')) return;
                    var saRow = document.createElement('button');
                    saRow.type = 'button';
                    saRow.setAttribute('data-er-hub-tab', 'self-attendance');
                    saRow.textContent = saTab.textContent.trim();
                    mobileHub.appendChild(saRow);
                });
                window.addEventListener('popstate', function (event) {
                    if (!root.isConnected) return;
                    var tabKey = event.state && event.state.hrmsProfileTab;
                    if (!tabKey) {
                        erShowProfileHub(true);
                        return;
                    }
                    var popped = root.querySelector('[data-er-tab="' + String(tabKey).replace(/"/g, '') + '"]');
                    if (!popped) return;
                    window.__hrmsProfileHistoryLock = true;
                    activateTab(popped);
                    window.__hrmsProfileHistoryLock = false;
                });
            } else if (phonePicker && phoneSection) {
                root.querySelectorAll('.er-tabs [data-er-tab]').forEach(function (tab) {
                    var option = document.createElement('option');
                    option.value = tab.getAttribute('data-er-tab');
                    option.textContent = tab.textContent.trim();
                    option.selected = tab.classList.contains('is-active');
                    phoneSection.appendChild(option);
                });
                if (phoneSection.options.length) {
                    phonePicker.hidden = false;
                    root.classList.add('er-phone-picker-ready');
                    phoneSection.addEventListener('change', function () {
                        var selected = Array.prototype.find.call(root.querySelectorAll('.er-tabs [data-er-tab]'), function (tab) {
                            return tab.getAttribute('data-er-tab') === phoneSection.value;
                        });
                        if (selected) selected.click();
                    });
                }
            }

            function activateTab(button) {
                var key = button.getAttribute("data-er-tab");
                if (!key) return;
                if (phoneSection) phoneSection.value = key;

                root.querySelectorAll("[data-er-tab]").forEach(function (tab) {
                    tab.classList.toggle("is-active", tab === button);
                });

                root.querySelectorAll("[data-er-panel]").forEach(function (panel) {
                    panel.hidden = panel.getAttribute("data-er-panel") !== key;
                });
                if (key === 'photo') erAttLoad(false);
                if (key === 'identity' && root.getAttribute('data-access-check-url')
                    && root.querySelector('[data-er-access-primary]')) {
                    erCheckEmployeeAccess();
                }

                try {
                    sessionStorage.setItem("hrms_employee_record_tab", key);
                } catch (e) {}

                var strip = button.parentElement;
                if (strip) {
                    var left = button.offsetLeft - Math.max(0, (strip.clientWidth - button.offsetWidth) / 2);
                    strip.scrollLeft = Math.max(0, left);
                }

                if (ownPhoneHub && mobileHub && mobileSubhead) {
                    mobileHub.hidden = true;
                    mobileSubhead.hidden = false;
                    var mobileTitle = mobileSubhead.querySelector('[data-er-mobile-title]');
                    if (mobileTitle) mobileTitle.textContent = (button.textContent || 'My Profile').trim();
                    if (!window.__hrmsProfileHistoryLock) {
                        history.pushState({ hrmsProfileTab: key }, '');
                    }
                }

                refreshIcons();
            }

            function erShowProfileHub(fromPop) {
                if (!ownPhoneHub || !mobileHub) return;
                mobileHub.hidden = false;
                if (mobileSubhead) mobileSubhead.hidden = true;
                root.querySelectorAll('[data-er-panel]').forEach(function (panel) { panel.hidden = true; });
                root.querySelectorAll('[data-er-tab]').forEach(function (tab) { tab.classList.remove('is-active'); });
                if (!fromPop) history.pushState({ hrmsProfileTab: '' }, '');
            }

            function erNavigate(button) {
                if (!button) return;
                var route = String(button.getAttribute("data-er-nav") || "").trim();
                if (!route) return;
                var params = {};
                Array.prototype.forEach.call(button.attributes || [], function (attr) {
                    if (attr.name.indexOf("data-param-") !== 0) return;
                    var key = attr.name.replace("data-param-", "").replace(/-/g, "_");
                    if (attr.value !== "") params[key] = attr.value;
                });
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.navigate === "function") {
                    window.HRMS_ADMIN.navigate(route, params);
                    return;
                }
                var url = new URL(window.location.href);
                Object.keys(params).forEach(function (key) { url.searchParams.set(key, params[key]); });
                url.hash = route;
                window.location.href = url.toString();
            }

            root.addEventListener("click", function (event) {
                if (event.target.closest('[data-er-att-register]')) {
                    erAttAction('POST',root.getAttribute('data-attendance-register-url'),null,'Attendance registration updated.');return;
                }
                if (event.target.closest('[data-er-att-sync]')) {
                    erAttAction('POST',root.getAttribute('data-attendance-register-url'),null,'Employee synchronized with Attendance.');return;
                }
                if (event.target.closest('[data-er-att-refresh]')) { erAttLoad(true);return; }

                var tabJump = event.target.closest("[data-er-tab-jump]");
                if (tabJump) {
                    var targetKey = String(tabJump.getAttribute("data-er-tab-jump") || "");
                    var setupJump = { documents: "documents", bank: "bank", statutory: "statutory", salary: "salary" };
                    if (setupJump[targetKey] && window.HRMSEmployeeSetup && typeof window.HRMSEmployeeSetup.open === "function") {
                        window.HRMSEmployeeSetup.open(targetKey);
                        return;
                    }
                    var targetTab = root.querySelector('[data-er-tab="' + targetKey.replace(/"/g, '') + '"]');
                    if (targetTab) activateTab(targetTab);
                    return;
                }

                var navButton = event.target.closest("[data-er-nav]");
                if (navButton) {
                    erNavigate(navButton);
                    return;
                }

                var action = event.target.closest("[data-er-action]");
                if (action && action.getAttribute("data-er-action") === "directory") {
                    goDirectory();
                    return;
                }

                var manageOpen = event.target.closest("[data-er-manage-open]");
                if (manageOpen) {
                    erManageOpen(manageOpen.getAttribute("data-er-manage-open"));
                    return;
                }

                if (event.target.closest("[data-er-manage-close]")) {
                    erManageClose();
                    return;
                }

                if (event.target.closest('[data-er-grid-copy]')) {
                    var gridText=erIdentityNode('[data-er-linked-grid]');
                    var gridValue=gridText ? (gridText.getAttribute('data-saved-grid')||'').trim() : '';
                    if (!gridValue || !navigator.clipboard || !navigator.clipboard.writeText) {
                        erToast('Select and copy the GRID ID manually.','error');return;
                    }
                    navigator.clipboard.writeText(gridValue).then(function(){erToast('GRID ID copied.','success');}).catch(function(){erToast('Unable to copy. Select the GRID ID manually.','error');});
                    return;
                }
                if (event.target.closest("[data-er-identity-verify]")) {
                    erVerifyEmployeeIdentity();
                    return;
                }

                if (event.target.closest("[data-er-identity-confirm]")) {
                    erConfirmEmployeeIdentity();
                    return;
                }

                if (event.target.closest("[data-er-relink-cancel]")) {
                    var relinkModal = erIdentityNode("[data-er-relink-modal]");
                    if (relinkModal) relinkModal.hidden = true;
                    return;
                }

                if (event.target.closest("[data-er-relink-confirm]")) {
                    var openModal = erIdentityNode("[data-er-relink-modal]");
                    if (openModal) openModal.hidden = true;
                    erPostEmployeeIdentity(true);
                    return;
                }

                if (event.target.closest("[data-er-identity-invite]")) {
                    erInviteEmployeeIdentity();
                    return;
                }

                if (event.target.closest('[data-er-identity-change]')) {
                    if (erLastAccessAudit && erLastAccessAudit.local_login_enabled) {
                        var note=erIdentityNode('[data-er-access-state]');
                        if (note) erAccessSetMessage('Disable HRMS login before replacing the linked Factor account.','error');
                        return;
                    }
                    var changeForm=erIdentityNode('[data-er-identity-workflow]');
                    if (changeForm) {changeForm.hidden=false;var input=changeForm.querySelector('[data-er-identity-input]:not(:disabled)');if(input)input.focus();}
                    return;
                }
                if (event.target.closest('[data-er-identity-cancel-change]')) {
                    var changeForm=erIdentityNode('[data-er-identity-workflow]');
                    if (!employeeIdentity.busy && changeForm){changeForm.hidden=true;erIdentityResetPreview();}
                    return;
                }
                if (event.target.closest('[data-er-access-confirm-cancel]')) {erCloseAccessConfirmation();return;}
                if (event.target.closest('[data-er-access-confirm-go]')) {erSaveEmployeeAccess('enable',true);return;}
                if (event.target.closest('[data-er-access-update-role]')) {
                    erSaveEmployeeAccess('role',false);
                    return;
                }
                if (event.target.closest('[data-er-access-primary]')) {
                    var primary=erIdentityNode('[data-er-access-primary]');
                    var action=primary?primary.getAttribute('data-access-action'):'';
                    if (action==='enable')erConfirmAccessBeforeSave();
                    if (action==='disable')erSaveEmployeeAccess('disable',false);
                    return;
                }

                var docAction = event.target.closest("[data-er-doc-action]");
                if (docAction) {
                    var docActionName = docAction.getAttribute("data-er-doc-action") || "";
                    var docActionId = docAction.getAttribute("data-document-id") || "";
                    var docFactorId = "<?= (int) $factorUserIdForSetup; ?>";
                    if (!docActionName || !docActionId || docFactorId === "0") return;
                    var docVerb = docActionName === "archive" ? "archive" : "verify";
                    var docData = new FormData();
                    var docCsrfName = root.getAttribute("data-csrf-name") || "";
                    var docCsrfHash = root.getAttribute("data-csrf-hash") || "";
                    if (docCsrfName && docCsrfHash) docData.append(docCsrfName, docCsrfHash);
                    if (docVerb === "verify") {
                        docData.append("verification_status", docActionName);
                        if (docActionName === "rejected") docData.append("rejection_reason", "Rejected");
                    }
                    fetch("<?= function_exists('site_url') ? er1_esc(site_url('hrms/admin/employees/factor-assets/')) : ''; ?>" + docFactorId + "/documents/" + docActionId + "/" + docVerb, {
                        method: "POST",
                        body: docData,
                        headers: { "X-Requested-With": "XMLHttpRequest" },
                        credentials: "same-origin"
                    }).then(function (response) { return response.json(); }).then(function (payload) {
                        if (!payload || payload.success !== true) {
                            window.alert((payload && payload.message) ? payload.message : "Document action was not completed.");
                            return;
                        }
                        window.location.reload();
                    }).catch(function () {
                        window.alert("Document action was not completed.");
                    });
                    return;
                }

                var assetOpen = event.target.closest("[data-er-asset-open]");
                if (assetOpen) {
                    erAssetOpen(assetOpen.getAttribute("data-er-asset-open"), assetOpen);
                    return;
                }

                if (event.target.closest("[data-er-asset-close]")) {
                    erAssetClose();
                    return;
                }

                if (event.target.closest("[data-er-mobile-back]")) {
                    erShowProfileHub();
                    return;
                }

                var hubTab = event.target.closest("[data-er-hub-tab]");
                if (hubTab && mobileHub && mobileHub.contains(hubTab)) {
                    var hubTarget = root.querySelector('[data-er-tab="' + String(hubTab.getAttribute('data-er-hub-tab') || '').replace(/"/g, '') + '"]');
                    if (hubTarget) activateTab(hubTarget);
                    return;
                }

                var tab = event.target.closest("[data-er-tab]");
                if (tab) {
                    activateTab(tab);
                }
            });

            // GRID ID fills automatically: when this employee is linked but has no saved GRID ID,
            // ask Factor once on open. The server stores the GRID ID only when Factor returns one.
            (function () {
                var gridNode = erIdentityNode('[data-er-linked-grid]');
                if (!gridNode || (gridNode.getAttribute('data-saved-grid') || '').trim() !== '') return;
                if (!root.getAttribute('data-access-check-url') || !root.querySelector('[data-er-access-primary]')) return;
                window.setTimeout(function () { erCheckEmployeeAccess(); }, 600);
            })();

            var saved = "";
            try {
                saved = sessionStorage.getItem("hrms_employee_record_tab") || "";
            } catch (e) {}

            var routeTab = "";
            try {
                var hashQuery = String(window.location.hash || "").split("?")[1] || "";
                var searchQuery = String(window.location.search || "").replace(/^\?/, "");
                var tabParams = new URLSearchParams(hashQuery || searchQuery);
                routeTab = String(tabParams.get("tab") || "").trim();
            } catch (eTab) {}

            if (routeTab === "company-docs") {
                var companyDocsTab = root.querySelector('[data-er-tab="company-docs"]');
                if (companyDocsTab) activateTab(companyDocsTab);
            } else if (saved && !ownPhoneHub) {
                var savedAlias = { documents: "setup", bank: "setup", statutory: "setup", salary: "setup" };
                var savedName = savedAlias[saved] || saved;
                var savedTab = root.querySelector('[data-er-tab="' + savedName.replace(/"/g, '') + '"]');
                if (savedTab) activateTab(savedTab);
                if (savedAlias[saved] && window.HRMSEmployeeSetup && typeof window.HRMSEmployeeSetup.open === "function") {
                    window.HRMSEmployeeSetup.open(saved);
                }
            }

            if (root.getAttribute("data-er-setup-bound") !== "1") {
                root.setAttribute("data-er-setup-bound", "1");
                window.HRMSEmployeeSetup = window.HRMSEmployeeSetup || {};
                window.HRMSEmployeeSetup.open = function (key) {
                    var tab = root.querySelector('[data-er-tab="setup"]');
                    if (tab) activateTab(tab);
                    var body = root.querySelector('[data-er-setup-body="' + key + '"]');
                    var card = root.querySelector('[data-er-setup="' + key + '"]');
                    if (!body || !card) return;
                    root.querySelectorAll("[data-er-setup-body]").forEach(function (panel) { panel.hidden = panel !== body; });
                    root.querySelectorAll("[data-er-setup]").forEach(function (item) { item.classList.toggle("is-open", item === card); });
                    card.scrollIntoView({ block: "start" });
                };
                root.addEventListener("click", function (event) {
                    var opener = event.target.closest("[data-er-open-setup]");
                    if (opener) {
                        window.HRMSEmployeeSetup.open(opener.getAttribute("data-er-open-setup") || "");
                        return;
                    }
                    var toggle = event.target.closest("[data-er-setup-toggle]");
                    if (!toggle) return;
                    var key = toggle.getAttribute("data-er-setup-toggle") || "";
                    var body = root.querySelector('[data-er-setup-body="' + key + '"]');
                    if (!body) return;
                    var willOpen = body.hidden;
                    root.querySelectorAll("[data-er-setup-body]").forEach(function (panel) { panel.hidden = true; });
                    root.querySelectorAll("[data-er-setup]").forEach(function (item) { item.classList.remove("is-open"); });
                    body.hidden = !willOpen;
                    if (willOpen && toggle.closest("[data-er-setup]")) toggle.closest("[data-er-setup]").classList.add("is-open");
                });
            }
            if (window.HRMSEmployeeSetupPending && window.HRMSEmployeeSetup && typeof window.HRMSEmployeeSetup.open === "function") {
                window.HRMSEmployeeSetup.open(window.HRMSEmployeeSetupPending);
                window.HRMSEmployeeSetupPending = "";
            }

            var erAssetBackdrop = erAssetNode("[data-er-asset-backdrop]");
            if (erAssetBackdrop) {
                erAssetBackdrop.addEventListener("click", erAssetClose);
            }

            var accessRoleSelect=erIdentityNode('[data-er-access-level]');
            if(accessRoleSelect)accessRoleSelect.addEventListener('change',erAccessLevelChanged);

            var erLookupGroup = erIdentityNode("[data-er-identity-methods]");
            if (erLookupGroup) {
                erLookupGroup.addEventListener("click", function (event) {
                    var button = event.target.closest("[data-er-lookup-method]");
                    if (!button || button.disabled) return;
                    erSelectLookupMethod(button.getAttribute("data-er-lookup-method"));
                    var input = erIdentityNode("[data-er-lookup-input]");
                    if (input) input.focus();
                });
                erLookupGroup.addEventListener("keydown", function (event) {
                    var keys = ["ArrowRight", "ArrowDown", "ArrowLeft", "ArrowUp"];
                    if (keys.indexOf(event.key) === -1) return;
                    var buttons = Array.prototype.slice.call(erLookupGroup.querySelectorAll("[data-er-lookup-method]"));
                    var current = buttons.indexOf(document.activeElement);
                    if (current < 0) current = 0;
                    var next = current + (event.key === "ArrowRight" || event.key === "ArrowDown" ? 1 : -1);
                    if (next < 0) next = buttons.length - 1;
                    if (next >= buttons.length) next = 0;
                    event.preventDefault();
                    erSelectLookupMethod(buttons[next].getAttribute("data-er-lookup-method"));
                    buttons[next].focus();
                });
            }
            var erLookupInput = erIdentityNode("[data-er-lookup-input]");
            if (erLookupInput) {
                erLookupInput.addEventListener("keydown", function (event) {
                    if (event.key !== "Enter") return;
                    event.preventDefault();
                    erVerifyEmployeeIdentity();
                });
            }
            root.querySelectorAll("[data-er-identity-input]").forEach(function (input) {
                input.addEventListener("input", function () {
                    if (erLookupSwitching) return;
                    erLookupSerial += 1;
                    if (employeeIdentity.verifiedFactorUserId > 0) {
                        erIdentityResetPreview("Identity values changed. Verify again before linking.");
                    }
                });
            });

            var erManageBackdrop = erManageNode("[data-er-manage-backdrop]");
            if (erManageBackdrop) {
                erManageBackdrop.addEventListener("click", erManageClose);
            }

            var erManageForm = erManageNode("[data-er-manage-form]");
            if (erManageForm) {
                erManageForm.addEventListener("change", function (event) {
                    if (event.target.matches("[data-er-employment-action]")) {
                        erManageSyncEmploymentAction();
                        return;
                    }
                    if (event.target.matches("[data-er-movement-type]")) {
                        erManageRenderMovement();
                        return;
                    }
                    if (event.target.matches("[data-er-movement-branch]")) {
                        var department = erManageNode("[data-er-movement-department]");
                        var designation = erManageNode("[data-er-movement-designation]");
                        erManageFilterSelect(department, "branch", event.target.value || "");
                        if (department) department.value = "";
                        if (designation) designation.value = "";
                        erManageRenderMovement();
                        return;
                    }
                    if (event.target.matches("[data-er-movement-department]")) {
                        var designation = erManageNode("[data-er-movement-designation]");
                        if (designation) designation.value = "";
                        erManageFilterSelect(designation, "department", event.target.value || "");
                    }
                });

                erManageForm.addEventListener("submit", function (event) {
                    event.preventDefault();
                    if (!erManageForm.checkValidity()) {
                        erManageForm.reportValidity();
                        return;
                    }
                    if (employeeManage.loading) return;

                    if (employeeManage.mode === "lifecycle") {
                        var reasonField = erManageNode('[name="change_reason"]');
                        var reason = reasonField ? String(reasonField.value || "").trim() : "";
                        if (reason.length < 3) {
                            erToast("Enter a reason for this employment status change.", "error");
                            if (reasonField) reasonField.focus();
                            return;
                        }
                        var lifecycleEndpoint = root.getAttribute("data-employee-lifecycle-url") || "";
                        var employeeId = parseInt(root.getAttribute("data-employee-id") || "0", 10) || 0;
                        if (!lifecycleEndpoint || employeeId <= 0) {
                            erToast("Lifecycle endpoint is not configured.", "error");
                            return;
                        }
                        erManageSetBusy(true);
                        var lifecycleBody = {
                            employee_id: employeeId,
                            status: employeeManage.lifecycleStatus || "inactive",
                            change_reason: reason,
                            reason: reason
                        };
                        var csrfName = root.getAttribute("data-csrf-name") || "";
                        var csrfHash = root.getAttribute("data-csrf-hash") || "";
                        if (csrfName && csrfHash) lifecycleBody[csrfName] = csrfHash;
                        fetch((window.HRMS_ADMIN && typeof window.HRMS_ADMIN.appendAuthQuery === "function"
                            ? window.HRMS_ADMIN.appendAuthQuery(lifecycleEndpoint.replace(/\/$/, "") + "/" + employeeId)
                            : (lifecycleEndpoint.replace(/\/$/, "") + "/" + employeeId)), {
                            method: "POST",
                            credentials: "same-origin",
                            headers: {
                                "Content-Type": "application/json",
                                "X-Requested-With": "XMLHttpRequest",
                                "Accept": "application/json"
                            },
                            body: JSON.stringify(lifecycleBody)
                        }).then(function (response) {
                            return response.json().catch(function () { return {}; }).then(function (json) {
                                if (!response.ok || json.success === false) {
                                    throw new Error((json && json.message) || "Unable to update employment status.");
                                }
                                return json;
                            });
                        }).then(function (json) {
                            erManageClose();
                            erToast((json && json.message) || "Employment status updated.", "success");
                            erReloadEmployeeRecord();
                        }).catch(function (error) {
                            erManageSetBusy(false);
                            erToast(error && error.message ? error.message : "Unable to update employment status.", "error");
                        });
                        return;
                    }

                    var endpoint = employeeManage.mode === "movement"
                        ? root.getAttribute("data-employee-movement-apply-url")
                        : (employeeManage.mode === "attendance-mode"
                            ? root.getAttribute("data-employee-attendance-mode-url")
                            : root.getAttribute("data-employee-update-url"));
                    if (!endpoint) {
                        erToast("This employee action is not available.", "error");
                        return;
                    }

                    erManageSetBusy(true);
                    fetch(erAppendAuth(endpoint), {
                        method: "POST",
                        credentials: "same-origin",
                        headers: {
                            "X-Requested-With": "XMLHttpRequest",
                            "Accept": "application/json"
                        },
                        body: erManagePayload(erManageForm)
                    })
                        .then(erAssetParse)
                        .then(function (json) {
                            var completedMode = employeeManage.mode;
                            erManageClose();
                            erToast(json.message || (completedMode === "movement"
                                ? "Employment changed."
                                : (completedMode === "attendance-mode" ? "Attendance mode updated." : "Employee updated.")), "success");
                            erReloadEmployeeRecord();
                        })
                        .catch(function (error) {
                            erManageSetBusy(false);
                            erToast(error && error.message ? error.message : "Unable to save employee changes.", "error");
                        });
                });
            }

            var erAssetForm = erAssetNode("[data-er-asset-form]");
            if (erAssetForm) {
                erAssetForm.addEventListener("submit", function (event) {
                    event.preventDefault();

                    if (!erAssetForm.checkValidity()) {
                        erAssetForm.reportValidity();
                        return;
                    }

                    var endpoint = employeeAsset.mode === "bank"
                        ? root.getAttribute("data-bank-save-url")
                        : root.getAttribute("data-document-save-url");

                    if (!endpoint) {
                        if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === "function") {
                            window.HRMS_ADMIN.showToast("This employee asset action is not available.", "error");
                        }
                        return;
                    }

                    var save = erAssetNode("[data-er-asset-save]");
                    if (save) save.disabled = true;

                    fetch(erAppendAuth(endpoint), {
                        method: "POST",
                        credentials: "same-origin",
                        headers: {
                            "X-Requested-With": "XMLHttpRequest",
                            "Accept": "application/json"
                        },
                        body: erAssetData(erAssetForm)
                    })
                        .then(erAssetParse)
                        .then(function (json) {
                            erAssetClose();

                            if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === "function") {
                                window.HRMS_ADMIN.showToast(
                                    json.message || "Employee details saved.",
                                    "success"
                                );
                            }

                            erReloadEmployeeRecord();
                        })
                        .catch(function (error) {
                            if (save) save.disabled = false;

                            if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === "function") {
                                window.HRMS_ADMIN.showToast(
                                    error && error.message ? error.message : "Unable to save employee details.",
                                    "error"
                                );
                            }
                        });
                });
            }

            var erAttendanceBackdrop = root.querySelector("[data-er-attendance-backdrop]");
            if (erAttendanceBackdrop) {
                erAttendanceBackdrop.addEventListener("click", erCloseAttendance);
            }

            document.addEventListener("keydown", function (event) {
                if (event.key !== "Escape") return;

                var manageDrawer = erManageNode("[data-er-manage-drawer]");
                if (manageDrawer && !manageDrawer.hidden) {
                    erManageClose();
                    return;
                }

                var assetDrawer = erAssetNode("[data-er-asset-drawer]");
                if (assetDrawer && !assetDrawer.hidden) {
                    erAssetClose();
                    return;
                }

                var dialog = root.querySelector("[data-er-attendance-dialog]");
                if (dialog && !dialog.hidden) erCloseAttendance();
            });

            erLoadSelfAttendance();
            refreshIcons();
        })();
    </script>
</section>
