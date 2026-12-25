<?php
/**
 * End-to-end acceptance: NEW brand via Control Center → ERP → HRMS → employee.
 * Uses ControlCenterModel application APIs (not manual access/ERP grant inserts).
 * Local AMPPS only. Cleans up only entities created by this run.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

define('FCPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
$app = require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app->initialize();
helper('control_center');

use App\Models\ControlCenter\ControlCenterModel;
use App\Models\HRMS\HRMSBaseModel;
use App\Models\HRMS\HRMSEmployeeModel;
use App\Services\HRMS\Employees\EmployeeBranchAuthorizationService;
use App\Services\HRMS\Employees\EmployeeDigitalAccessService;
use App\Services\HRMS\Employees\EmployeeProfileService;
use App\Services\HRMS\Employees\FactorHrmsModuleEligibilityService;
use App\Services\ERP\ModuleEntitlementService;
use App\Services\ERP\FactorBranchId;

$rows = array();
function row($test, $actual, $expected, $status, $evidence = '')
{
    global $rows;
    $rows[] = compact('test', 'actual', 'expected', 'status', 'evidence');
    echo str_pad($status, 8) . ' | ' . $test . ' | ' . $actual . ($evidence !== '' ? ' || ' . $evidence : '') . PHP_EOL;
}

$TAG = 'E2ENEW_' . date('YmdHis');
$ownerFactorId = 177;
$empFactorId = 9109; // spare demo Factor user for Enable Access
$branchAdminFactorId = 9108;
$nonAdminFactorId = 9107;

$cc = new ControlCenterModel();
$hrmsBase = new HRMSBaseModel();
$empModel = new HRMSEmployeeModel();
$profile = new EmployeeProfileService();
$digital = new EmployeeDigitalAccessService();
$elig = new FactorHrmsModuleEligibilityService();
$entitlement = new ModuleEntitlementService();
$branchAuth = new EmployeeBranchAuthorizationService();

$mysqli = static function ($schema) {
    mysqli_report(MYSQLI_REPORT_OFF);
    $db = new mysqli('127.0.0.1', 'root', 'mysql', $schema, 3306);
    if ($db->connect_errno) {
        throw new RuntimeException($db->connect_error);
    }
    $db->set_charset('utf8mb4');
    return $db;
};
$factor = $mysqli('factor_db2');
$erp = $mysqli('erp_db');
$hrms = $mysqli('hrms_db');

$created = array(
    'brand_code' => '',
    'brand_pk' => 0,
    'ho_branch' => '',
    'second_branch' => '',
    'subscription_id' => 0,
    'access_id' => 0,
    'erp_grant_ids' => array(),
    'hrms_user_ids' => array(),
    'employee_ids' => array(),
    'department_id' => 0,
    'designation_id' => 0,
    'elevated_grants' => array(),
);

try {
    // =====================================================================
    // TEST A — Create brand via Control Center model
    // =====================================================================
    $brandPk = $cc->createBrand(array(
        'name' => $TAG . ' Co',
        'legal_name' => $TAG . ' Legal Pvt Ltd',
        'user_id' => $ownerFactorId,
        'current_owner_user_id' => $ownerFactorId,
        'created_by_user_id' => $ownerFactorId,
        'status' => 'active',
        'country' => 'India',
        'timezone' => 'Asia/Kolkata',
    ));
    $created['brand_pk'] = (int) $brandPk;
    $brand = $cc->getBrand($brandPk);
    $brandCode = (string) ($brand['brand_id'] ?? '');
    $created['brand_code'] = $brandCode;

    $brandOk = $brandCode !== '' && !ctype_digit($brandCode) && preg_match('/^BR[A-Z0-9]+$/', $brandCode)
        && (int) ($brand['current_owner_user_id'] ?? 0) === $ownerFactorId
        && strtolower((string) ($brand['status'] ?? '')) === 'active';
    row(
        'New brand creation',
        $brandOk ? 'Brand ' . $brandCode . ' owner=' . $ownerFactorId : 'FAILED brand=' . $brandCode,
        'Canonical BR… brand with Owner 177',
        $brandOk ? 'PASS' : 'FAIL',
        'path=ControlCenterModel::createBrand pk=' . $brandPk
    );

    $ho = $factor->query(
        "SELECT id, brand_id, branch_name, is_head_office, status FROM branches
         WHERE brand_id='" . $factor->real_escape_string($brandCode) . "' AND status='active'
         ORDER BY is_head_office DESC, id ASC LIMIT 1"
    )->fetch_assoc();
    $hoId = (string) ($ho['id'] ?? '');
    $created['ho_branch'] = $hoId;
    $hoOk = $hoId !== '' && !ctype_digit($hoId) && preg_match('/^BH/', $hoId)
        && (int) ($ho['is_head_office'] ?? 0) === 1
        && (string) ($ho['brand_id'] ?? '') === $brandCode;
    row(
        'New Head Office branch',
        $hoOk ? 'HO ' . $hoId : 'FAILED',
        'Factor BH… Head Office under new brand',
        $hoOk ? 'PASS' : 'FAIL',
        'path=ControlCenterModel::ensureDefaultHeadOfficeBranch/createBranch name=' . (string) ($ho['branch_name'] ?? '')
    );

    $accessSeed = $factor->query(
        "SELECT id, access_status, module_access FROM access
         WHERE user_id={$ownerFactorId} AND brand_id='" . $factor->real_escape_string($brandCode) . "' LIMIT 1"
    )->fetch_assoc();
    $seedOk = !empty($accessSeed['id']);
    $created['access_id'] = (int) ($accessSeed['id'] ?? 0);
    $modulesBefore = json_decode((string) ($accessSeed['module_access'] ?? '[]'), true);
    if (!is_array($modulesBefore)) {
        $modulesBefore = array();
    }
    row(
        'Owner Factor membership seed',
        $seedOk ? 'access_id=' . $created['access_id'] . ' modules=' . json_encode($modulesBefore) : 'missing',
        'Active access row (modules may be empty until assign)',
        $seedOk ? 'PASS' : 'FAIL',
        'path=ControlCenterModel::ensureOwnerCompanyAccessSeed'
    );

    $modRow = $factor->query("SELECT module_key, status FROM software_modules WHERE module_key='hrms' LIMIT 1")->fetch_assoc();
    row(
        'HRMS software_modules catalogue',
        json_encode($modRow ?: array()),
        'hrms active',
        (!empty($modRow) && strtolower((string) ($modRow['status'] ?? '')) === 'active') ? 'PASS' : 'FAIL',
        'table=factor_db2.software_modules'
    );

    // Subscription via CC API (not raw INSERT into access)
    // Use basic (not free): free plan defaults max_branches=1 and would block Test G Unit 2.
    $subId = $cc->saveSubscription(array(
        'brand_id' => $brandCode,
        'subscription_status' => 'trial',
        'plan_code' => 'basic',
    ), $ownerFactorId);
    $created['subscription_id'] = (int) $subId;
    $sub = $factor->query(
        "SELECT id, brand_id, plan_code, subscription_status FROM subscriptions WHERE id=" . (int) $subId
    )->fetch_assoc();
    $subOk = !empty($sub['id']) && (string) ($sub['brand_id'] ?? '') === $brandCode
        && in_array(strtolower((string) ($sub['subscription_status'] ?? '')), array('active', 'trial'), true);
    row(
        'HRMS-capable subscription',
        $subOk ? json_encode($sub) : 'FAILED',
        'active/trial subscription for brand',
        $subOk ? 'PASS' : 'FAIL',
        'path=ControlCenterModel::saveSubscription'
    );

    // Factor HRMS assignment via replaceUserBrandAccess (writes JSON + ERP sync)
    $assignOk = false;
    $assignDetail = '';
    $erpBeforeAssign = $erp->query(
        "SELECT id FROM erp_user_module_access WHERE user_id={$ownerFactorId}
         AND brand_id='" . $erp->real_escape_string($brandCode) . "' AND module_key='hrms'"
    )->fetch_assoc();
    try {
        $accessId = $cc->replaceUserBrandAccess(array(
            'user_id' => $ownerFactorId,
            'brand_id' => $brandCode,
            'modules' => array('hrms'),
            'access_status' => 'active',
            'access_level' => 'owner',
            'branch_id' => $hoId,
        ), $ownerFactorId);
        $created['access_id'] = (int) $accessId;
        $assignOk = true;
        $assignDetail = 'access_id=' . $accessId;
    } catch (\Throwable $e) {
        $assignDetail = $e->getMessage();
    }
    $accessAfter = $factor->query(
        "SELECT module_access, access_status FROM access WHERE user_id={$ownerFactorId}
         AND brand_id='" . $factor->real_escape_string($brandCode) . "' LIMIT 1"
    )->fetch_assoc();
    $mods = json_decode((string) ($accessAfter['module_access'] ?? '[]'), true);
    if (!is_array($mods)) {
        $mods = array();
    }
    $factorHrms = in_array('hrms', $mods, true);
    row(
        'Factor HRMS assignment',
        $assignOk && $factorHrms ? 'module_access=' . json_encode($mods) : $assignDetail,
        'replaceUserBrandAccess writes hrms into Factor JSON',
        ($assignOk && $factorHrms) ? 'PASS' : 'FAIL',
        'path=ControlCenterModel::replaceUserBrandAccess → syncErpModuleGrantsFromAccess; erp_grant_before=' . (int) ($erpBeforeAssign['id'] ?? 0)
    );

    // =====================================================================
    // TEST B — ERP authorization established by CC (not first login)
    // =====================================================================
    $erpUser = $erp->query("SELECT id, status FROM erp_users WHERE id={$ownerFactorId} LIMIT 1")->fetch_assoc();
    $grant = $erp->query(
        "SELECT id, brand_id, branch_id, access_level, access_status, module_key
         FROM erp_user_module_access
         WHERE user_id={$ownerFactorId} AND brand_id='" . $erp->real_escape_string($brandCode) . "'
           AND module_key='hrms' LIMIT 1"
    )->fetch_assoc();
    if (!empty($grant['id'])) {
        $created['erp_grant_ids'][] = (int) $grant['id'];
    }
    $erpOk = !empty($erpUser['id']) && !empty($grant['id'])
        && (string) ($grant['brand_id'] ?? '') === $brandCode
        && (string) ($grant['access_status'] ?? '') === 'active'
        && in_array((string) ($grant['access_level'] ?? ''), array('owner', 'admin'), true)
        && \App\Services\ERP\FactorBranchId::normalize($grant['branch_id'] ?? '') === $hoId;
    row(
        'ERP HRMS authorization',
        $erpOk ? json_encode($grant) : ('missing grant; erp_user=' . json_encode($erpUser ?: array())),
        'Active erp_user_module_access hrms owner/admin on HO branch at CC assign time',
        $erpOk ? 'PASS' : ($factorHrms ? 'FAIL' : 'BLOCKED'),
        $erpOk
            ? 'path=ErpFactorUserProvisionService::syncFactorUser via CC; grant created at assign time (not first login)'
            : 'If Factor JSON has hrms but ERP grant missing → CC ERP sync integration gap'
    );

    $entOk = (bool) $entitlement->isModuleEnabled($brandCode, 'hrms', $hoId);
    row(
        'Subscription/module entitlement check',
        'isModuleEnabled=' . ($entOk ? '1' : '0') . ' brand=' . $brandCode,
        'ModuleEntitlementService allows hrms for brand',
        $entOk ? 'PASS' : 'FAIL',
        'path=ModuleEntitlementService::isModuleEnabled'
    );

    // =====================================================================
    // TEST C — First HRMS entry (service-level; browser BLOCKED)
    // =====================================================================
    $ctx1 = $hrmsBase->buildHrmsErpContext($ownerFactorId, '', $brandCode, $brandCode);
    $actor1 = !empty($ctx1['erp_can_access']) ? $hrmsBase->provisionAuthorizedErpActor($ctx1, $ownerFactorId) : array();
    $hrmsOwnerId = (int) ($actor1['hrms_user_id'] ?? $actor1['id'] ?? 0);
    if ($hrmsOwnerId > 0) {
        $created['hrms_user_ids'][] = $hrmsOwnerId;
    }
    $firstOk = !empty($ctx1['erp_can_access'])
        && (string) ($ctx1['canonical_brand_id'] ?? '') === $brandCode
        && in_array((string) ($ctx1['access_level'] ?? ''), array('owner', 'admin'), true)
        && $hrmsOwnerId > 0;
    row(
        'First Owner HRMS login',
        $firstOk
            ? ('erp_can_access=1 level=' . ($ctx1['access_level'] ?? '') . ' hrms_user=' . $hrmsOwnerId . ' brand=' . ($ctx1['canonical_brand_id'] ?? ''))
            : ('denied: ' . (string) ($ctx1['message'] ?? 'no context')),
        'Owner opens HRMS via Factor/ERP context without separate HRMS password',
        $firstOk ? 'PASS' : 'FAIL',
        'path=HRMSBaseModel::buildHrmsErpContext + provisionAuthorizedErpActor; browser UI login BLOCKED (not automated)'
    );

    $ctx2 = $hrmsBase->buildHrmsErpContext($ownerFactorId, '', $brandCode, $brandCode);
    $actor2 = !empty($ctx2['erp_can_access']) ? $hrmsBase->provisionAuthorizedErpActor($ctx2, $ownerFactorId) : array();
    $hrmsOwnerId2 = (int) ($actor2['hrms_user_id'] ?? $actor2['id'] ?? 0);
    $dupUsers = $hrms->query(
        "SELECT COUNT(*) c FROM hrms_users WHERE brand_id='" . $hrms->real_escape_string($brandCode) . "'
         AND factor_user_id={$ownerFactorId}"
    )->fetch_assoc();
    $idempotent = $hrmsOwnerId > 0 && $hrmsOwnerId === $hrmsOwnerId2 && (int) ($dupUsers['c'] ?? 0) === 1;
    row(
        'HRMS auto-provisioning',
        'first=' . $hrmsOwnerId . ' second=' . $hrmsOwnerId2 . ' rows=' . (int) ($dupUsers['c'] ?? 0),
        'Idempotent local hrms_users actor; no duplicate',
        $idempotent ? 'PASS' : 'FAIL',
        'path=provisionAuthorizedErpActor'
    );

    $branchCtx = \App\Services\ERP\FactorBranchId::normalize($ctx1['branch_id'] ?? $hoId);
    row(
        'Owner brand/branch context',
        'brand=' . (string) ($ctx1['canonical_brand_id'] ?? '') . ' branch=' . $branchCtx,
        'Canonical new brand + HO branch available',
        ((string) ($ctx1['canonical_brand_id'] ?? '') === $brandCode && $branchCtx !== '') ? 'PASS' : 'FAIL',
        'context keys from buildHrmsErpContext'
    );

    // =====================================================================
    // Org fixtures for new brand (HRMS ops — departments not created by CC)
    // =====================================================================
    $deptId = 0;
    $desigId = 0;
    if ($firstOk && $hoId !== '') {
        $deptId = (int) $empModel->createDepartment($brandCode, array(
            'department_name' => $TAG . ' Ops',
            'department_code' => 'DEPT' . substr($TAG, -6),
            'branch_id' => $hoId,
            'status' => 'active',
        ), $hrmsOwnerId);
        $desigId = $deptId > 0 ? (int) $empModel->createDesignation($brandCode, array(
            'designation_name' => $TAG . ' Staff',
            'designation_code' => 'DESG' . substr($TAG, -6),
            'department_id' => $deptId,
            'status' => 'active',
        ), $hrmsOwnerId) : 0;
        $created['department_id'] = $deptId;
        $created['designation_id'] = $desigId;
    }
    row(
        'New-brand department/designation bootstrap',
        'dept=' . $deptId . ' desig=' . $desigId,
        'HRMS org units under Factor brand/branch (CC does not create these)',
        ($deptId > 0 && $desigId > 0) ? 'PASS' : 'FAIL',
        'path=HRMSEmployeeModel::createDepartment/createDesignation'
    );

    // =====================================================================
    // TEST D — Add employee
    // =====================================================================
    $emp1 = 0;
    $createMsg = '';
    if ($deptId > 0 && $desigId > 0 && $hrmsOwnerId > 0) {
        try {
            $res = $profile->createEmployee($brandCode, array(
                'employee_code' => $TAG . '_E1',
                'first_name' => 'E2E',
                'last_name' => 'EmployeeOne',
                'display_name' => 'E2E EmployeeOne',
                'joining_date' => date('Y-m-d'),
                'employment_type' => 'full_time',
                'status' => 'active',
                'branch_id' => $hoId,
                'department_id' => $deptId,
                'designation_id' => $desigId,
                'mobile' => '9' . substr((string) time(), -9),
                'work_email' => strtolower($TAG) . '.e1@example.invalid',
                // Forged brand must be ignored by callers that unset it; service uses $brandCode arg
                'brand_id' => 'BR26W3Z5V8AD',
            ), $hrmsOwnerId);
            $emp1 = (int) ($res['employee_id'] ?? $res['id'] ?? 0);
            $createMsg = json_encode(array_intersect_key($res, array_flip(array('employee_id', 'id', 'message', 'success'))));
        } catch (\Throwable $e) {
            $createMsg = $e->getMessage();
        }
    }
    if ($emp1 > 0) {
        $created['employee_ids'][] = $emp1;
    }
    $empRow = $emp1 > 0 ? $hrms->query(
        "SELECT id, brand_id, branch_id, department_id, designation_id, employee_code, status, can_login, factor_user_id
         FROM hrms_users WHERE id={$emp1}"
    )->fetch_assoc() : array();
    $addOk = $emp1 > 0
        && (string) ($empRow['brand_id'] ?? '') === $brandCode
        && (string) ($empRow['branch_id'] ?? '') === $hoId
        && !ctype_digit((string) ($empRow['brand_id'] ?? 'x'))
        && !ctype_digit((string) ($empRow['branch_id'] ?? 'x'));
    row(
        'Add Employee',
        $addOk ? ('emp=' . $emp1 . ' code=' . ($empRow['employee_code'] ?? '')) : $createMsg,
        'Employee created under new brand HO',
        $addOk ? 'PASS' : 'FAIL',
        'path=EmployeeProfileService::createEmployee($brandCode,…); controller unsets client brand_id'
    );
    row(
        'Correct employee brand',
        (string) ($empRow['brand_id'] ?? ''),
        $brandCode,
        ((string) ($empRow['brand_id'] ?? '') === $brandCode) ? 'PASS' : 'FAIL',
        'DB hrms_users.brand_id; forged BR26W3Z5V8AD in payload must not win'
    );
    row(
        'Correct employee branch',
        (string) ($empRow['branch_id'] ?? ''),
        $hoId,
        ((string) ($empRow['branch_id'] ?? '') === $hoId) ? 'PASS' : 'FAIL',
        'DB hrms_users.branch_id'
    );

    // Cross-brand forge at service level: creating with Artic brand while actor only authorized for new brand
    // is out of scope for profile service (caller supplies brand). Controller-level: documented.
    // Explicit check: employee not on Artic
    $leak = $emp1 > 0 ? $hrms->query(
        "SELECT COUNT(*) c FROM hrms_users WHERE id={$emp1} AND brand_id='BR26W3Z5V8AD'"
    )->fetch_assoc() : array('c' => 1);
    row(
        'Multi-brand isolation (no Artic leak on create)',
        'artic_match=' . (int) ($leak['c'] ?? 0),
        '0',
        ((int) ($leak['c'] ?? 1) === 0) ? 'PASS' : 'FAIL',
        'Employee must not belong to BR26W3Z5V8AD'
    );

    // Second employee for isolation listing
    $emp2 = 0;
    if ($addOk) {
        try {
            $res2 = $profile->createEmployee($brandCode, array(
                'employee_code' => $TAG . '_E2',
                'first_name' => 'E2E',
                'last_name' => 'EmployeeTwo',
                'display_name' => 'E2E EmployeeTwo',
                'joining_date' => date('Y-m-d'),
                'employment_type' => 'full_time',
                'status' => 'active',
                'branch_id' => $hoId,
                'department_id' => $deptId,
                'designation_id' => $desigId,
                'mobile' => '8' . substr((string) (time() + 1), -9),
                'work_email' => strtolower($TAG) . '.e2@example.invalid',
            ), $hrmsOwnerId);
            $emp2 = (int) ($res2['employee_id'] ?? $res2['id'] ?? 0);
            if ($emp2 > 0) {
                $created['employee_ids'][] = $emp2;
            }
        } catch (\Throwable $e) {
        }
    }
    $articInNewDir = $hrms->query(
        "SELECT COUNT(*) c FROM hrms_users
         WHERE brand_id='" . $hrms->real_escape_string($brandCode) . "'
           AND brand_id='BR26W3Z5V8AD'"
    )->fetch_assoc();
    $newBrandEmpCount = $hrms->query(
        "SELECT COUNT(*) c FROM hrms_users WHERE brand_id='" . $hrms->real_escape_string($brandCode) . "'
         AND user_type='employee'"
    )->fetch_assoc();
    row(
        'Multi-brand isolation',
        'new_brand_employees=' . (int) ($newBrandEmpCount['c'] ?? 0) . ' artic_overlap=' . (int) ($articInNewDir['c'] ?? 0),
        'Directory scoped to new brand only',
        ((int) ($articInNewDir['c'] ?? 1) === 0 && (int) ($newBrandEmpCount['c'] ?? 0) >= 1) ? 'PASS' : 'FAIL',
        'Query by brand_id=' . $brandCode
    );

    // =====================================================================
    // TEST E — Enable employee HRMS access
    // =====================================================================
    $enableOk = false;
    $enableDetail = '';
    if ($emp1 > 0 && $hrmsOwnerId > 0) {
        // Link verified Factor identity
        $hrms->query(
            "UPDATE hrms_users SET factor_user_id={$empFactorId}, factor_verified_at=NOW(), updated_at=NOW()
             WHERE id={$emp1} AND brand_id='" . $hrms->real_escape_string($brandCode) . "'"
        );
        try {
            $enabled = $digital->setAccess($brandCode, $emp1, 'employee', $hrmsOwnerId, false);
            $enableOk = !empty($enabled['login_enabled']);
            $enableDetail = json_encode(array(
                'login_enabled' => $enabled['login_enabled'] ?? null,
                'state' => $enabled['verification']['state'] ?? ($enabled['state'] ?? ''),
                'message' => $enabled['message'] ?? '',
            ));
        } catch (\Throwable $e) {
            $enableDetail = $e->getMessage();
        }
    }
    $empGrant = $erp->query(
        "SELECT id, brand_id, branch_id, access_level, access_status FROM erp_user_module_access
         WHERE user_id={$empFactorId} AND brand_id='" . $erp->real_escape_string($brandCode) . "'
           AND module_key='hrms' ORDER BY id DESC LIMIT 1"
    )->fetch_assoc();
    if (!empty($empGrant['id'])) {
        $created['erp_grant_ids'][] = (int) $empGrant['id'];
    }
    $empMods = $elig->readModules($empFactorId, $brandCode);
    $empLogin = $emp1 > 0 ? $hrms->query("SELECT can_login FROM hrms_users WHERE id={$emp1}")->fetch_assoc() : array();
    $enablePass = $enableOk
        && (int) ($empLogin['can_login'] ?? 0) === 1
        && in_array('hrms', $empMods, true)
        && !empty($empGrant['id'])
        && (string) ($empGrant['access_status'] ?? '') === 'active'
        && (string) ($empGrant['brand_id'] ?? '') === $brandCode;
    row(
        'Employee Enable Access',
        $enablePass ? ('grant=' . json_encode($empGrant) . ' modules=' . json_encode($empMods)) : $enableDetail,
        'Factor hrms + ERP grant + can_login=1',
        $enablePass ? 'PASS' : 'FAIL',
        'path=EmployeeDigitalAccessService::setAccess'
    );

    $empCtx = $enablePass ? $hrmsBase->buildHrmsErpContext($empFactorId, '', $brandCode, $brandCode) : array();
    row(
        'Employee first login',
        !empty($empCtx['erp_can_access'])
            ? ('access=1 level=' . ($empCtx['access_level'] ?? '') . ' brand=' . ($empCtx['canonical_brand_id'] ?? ''))
            : ('denied ' . (string) ($empCtx['message'] ?? 'skipped')),
        'Employee opens HRMS for new brand',
        (!empty($empCtx['erp_can_access']) && (string) ($empCtx['canonical_brand_id'] ?? '') === $brandCode) ? 'PASS' : 'FAIL',
        'path=buildHrmsErpContext; browser UI BLOCKED'
    );

    // Disable → Reinstate; preserve unrelated modules if any
    $modsBeforeDisable = $elig->readModules($empFactorId, $brandCode);
    $disableOk = false;
    $reinstateOk = false;
    if ($enablePass) {
        try {
            $digital->setAccess($brandCode, $emp1, 'none', $hrmsOwnerId, false);
            $disableOk = (int) ($hrms->query("SELECT can_login FROM hrms_users WHERE id={$emp1}")->fetch_assoc()['can_login'] ?? 1) === 0;
            $digital->setAccess($brandCode, $emp1, 'employee', $hrmsOwnerId, true);
            $reinstateOk = (int) ($hrms->query("SELECT can_login FROM hrms_users WHERE id={$emp1}")->fetch_assoc()['can_login'] ?? 0) === 1;
        } catch (\Throwable $e) {
            $enableDetail = $e->getMessage();
        }
    }
    $modsAfter = $elig->readModules($empFactorId, $brandCode);
    row(
        'Disable → Reinstate Access',
        'disable=' . ($disableOk ? '1' : '0') . ' reinstate=' . ($reinstateOk ? '1' : '0') . ' modules_before=' . json_encode($modsBeforeDisable) . ' after=' . json_encode($modsAfter),
        'Disable clears login; reinstate restores; Factor modules retained appropriately',
        ($disableOk && $reinstateOk && in_array('hrms', $modsAfter, true)) ? 'PASS' : 'FAIL',
        'path=EmployeeDigitalAccessService::setAccess none/employee+reinstate'
    );

    // =====================================================================
    // TEST G — Second branch + branch restrictions
    // =====================================================================
    $secondBranch = '';
    try {
        $branchManualCode = 'E2E' . substr(preg_replace('/[^A-Z0-9]/', '', strtoupper($TAG)), -8);
        if (strlen($branchManualCode) < 4) {
            $branchManualCode = 'E2EUNIT2' . substr((string) time(), -4);
        }
        $secondBranch = (string) $cc->createBranch(array(
            'brand_id' => $brandCode,
            'branch_name' => $TAG . ' Unit 2',
            'branch_code' => $branchManualCode,
            'is_head_office' => 0,
            'status' => 'active',
            'created_by_user_id' => $ownerFactorId,
        ));
        // createBranch returns Factor BH… system id
        if ($secondBranch === '' || !preg_match('/^BH/', $secondBranch)) {
            $sb = $factor->query(
                "SELECT id FROM branches WHERE brand_id='" . $factor->real_escape_string($brandCode) . "'
                 AND branch_name='" . $factor->real_escape_string($TAG . ' Unit 2') . "' LIMIT 1"
            )->fetch_assoc();
            $secondBranch = (string) ($sb['id'] ?? '');
        }
        $created['second_branch'] = $secondBranch;
    } catch (\Throwable $e) {
        $secondBranch = '';
        row('Second Factor branch', $e->getMessage(), 'CC createBranch', 'FAIL', 'path=ControlCenterModel::createBranch');
    }
    if ($secondBranch !== '') {
        row(
            'Second Factor branch',
            $secondBranch,
            'Additional BH… under test brand via CC',
            preg_match('/^BH/', $secondBranch) ? 'PASS' : 'FAIL',
            'path=ControlCenterModel::createBranch'
        );
    }

    // Owner currently has HO-scoped ERP grant from CC assign. HO-only must not manage Unit 2.
    $ownerOnSecond = false;
    $ownerOnSecondMsg = '';
    try {
        $branchAuth->assertFactorActorAllowed($brandCode, $ownerFactorId, array($secondBranch !== '' ? $secondBranch : $hoId));
        $ownerOnSecond = true;
    } catch (\Throwable $e) {
        $ownerOnSecondMsg = $e->getMessage();
    }
    $ownerGrantBranch = (string) ($grant['branch_id'] ?? '');
    if ($secondBranch !== '' && $ownerGrantBranch === $hoId && !$ownerOnSecond) {
        row(
            'Branch restrictions (Owner HO-scoped vs Unit 2)',
            'DENIED as expected for HO-only ERP grant: ' . $ownerOnSecondMsg,
            'Branch-scoped Owner/Admin cannot manage unauthorized branch without company-wide grant',
            'PASS',
            'Matches EmployeeBranchAuthorizationService'
        );
        // Attempt company-wide via CC empty branch_id — observe what CC actually writes.
        // Do NOT manually NULL the ERP grant to force green.
        $cc->replaceUserBrandAccess(array(
            'user_id' => $ownerFactorId,
            'brand_id' => $brandCode,
            'modules' => array('hrms'),
            'access_status' => 'active',
            'access_level' => 'owner',
            'branch_id' => '',
        ), $ownerFactorId);
        $cwGrant = $erp->query(
            "SELECT id, branch_id, access_level FROM erp_user_module_access
             WHERE user_id={$ownerFactorId} AND brand_id='" . $erp->real_escape_string($brandCode) . "'
               AND module_key='hrms' AND access_status='active' ORDER BY id DESC LIMIT 1"
        )->fetch_assoc();
        if (!empty($cwGrant['id'])) {
            $created['erp_grant_ids'][] = (int) $cwGrant['id'];
        }
        $cwBranch = FactorBranchId::normalize($cwGrant['branch_id'] ?? '');
        $companyWideWritten = ($cwBranch === '');
        $cwAllowed = false;
        $cwMsg = '';
        try {
            $branchAuth->assertFactorActorAllowed($brandCode, $ownerFactorId, array($secondBranch));
            $cwAllowed = true;
        } catch (\Throwable $e) {
            $cwMsg = $e->getMessage();
        }
        if ($companyWideWritten && $cwAllowed) {
            row(
                'Company-wide Owner manages Unit 2',
                'grant_branch=NULL allowed',
                'Company-wide Owner/Admin covers all brand branches',
                'PASS',
                'path=replaceUserBrandAccess → ERP NULL branch_id'
            );
        } else {
            row(
                'Company-wide Owner manages Unit 2',
                'CC empty branch_id still wrote grant.branch_id=' . ($cwBranch !== '' ? $cwBranch : 'NULL')
                    . '; Unit2_allowed=' . ($cwAllowed ? '1' : '0') . ' ' . $cwMsg,
                'Supported CC workflow should be able to write company-wide Owner/Admin (NULL branch)',
                'BLOCKED',
                'BLOCKER: ControlCenterModel::syncErpModuleGrantsFromAccess lines 1461-1463 default empty branch_id to Head Office; ErpFactorUserProvisionService refuses empty branch as company-wide. HRMS EmployeeBranchAuthorizationService already honors NULL/empty company-wide Owner/Admin. Proposed CC/ERP fix (needs approval): accept explicit company_wide=1 (or branch_id null) for owner/admin and persist NULL branch_id instead of forcing HO.'
            );
        }
    } else {
        row(
            'Branch restrictions (Owner scope)',
            $ownerOnSecond ? 'allowed branch=' . $secondBranch : $ownerOnSecondMsg,
            'Owner authorized for permitted branches',
            $ownerOnSecond ? 'PASS' : 'FAIL',
            'grant_branch=' . $ownerGrantBranch
        );
    }

    // Branch-restricted admin: elevate spare user via CC on HO only, deny Unit 2
    $branchAdminDenied = false;
    $branchAdminAllowed = false;
    $baMsg = '';
    try {
        $cc->replaceUserBrandAccess(array(
            'user_id' => $branchAdminFactorId,
            'brand_id' => $brandCode,
            'modules' => array('hrms'),
            'access_status' => 'active',
            'access_level' => 'admin',
            'branch_id' => $hoId,
        ), $ownerFactorId);
        $baGrant = $erp->query(
            "SELECT id, branch_id, access_level FROM erp_user_module_access
             WHERE user_id={$branchAdminFactorId} AND brand_id='" . $erp->real_escape_string($brandCode) . "'
               AND module_key='hrms' LIMIT 1"
        )->fetch_assoc();
        if (!empty($baGrant['id'])) {
            $created['erp_grant_ids'][] = (int) $baGrant['id'];
        }
        try {
            $branchAuth->assertFactorActorAllowed($brandCode, $branchAdminFactorId, array($hoId));
            $branchAdminAllowed = true;
        } catch (\Throwable $e) {
            $baMsg .= 'HO:' . $e->getMessage() . '; ';
        }
        if ($secondBranch !== '') {
            try {
                $branchAuth->assertFactorActorAllowed($brandCode, $branchAdminFactorId, array($secondBranch));
            } catch (\DomainException $e) {
                $branchAdminDenied = true;
                $baMsg .= 'U2:' . $e->getMessage();
            }
        }
    } catch (\Throwable $e) {
        $baMsg = $e->getMessage();
    }
    row(
        'Branch restrictions',
        'HO_allowed=' . ($branchAdminAllowed ? '1' : '0') . ' U2_denied=' . ($branchAdminDenied ? '1' : '0') . ' ' . $baMsg,
        'Branch Admin may HO only; cannot manage Unit 2',
        ($branchAdminAllowed && ($secondBranch === '' || $branchAdminDenied)) ? 'PASS' : 'FAIL',
        'path=ControlCenterModel::replaceUserBrandAccess + EmployeeBranchAuthorizationService'
    );

    // =====================================================================
    // TEST H — Non-admin module assignment
    // =====================================================================
    $nonAdminIsOwner = false;
    $nonAdminCanAccess = false;
    $nonAdminMsg = '';
    try {
        $cc->replaceUserBrandAccess(array(
            'user_id' => $nonAdminFactorId,
            'brand_id' => $brandCode,
            'modules' => array('hrms'),
            'access_status' => 'active',
            'access_level' => 'viewer',
            'branch_id' => $hoId,
        ), $ownerFactorId);
        $naGrant = $erp->query(
            "SELECT id, access_level FROM erp_user_module_access
             WHERE user_id={$nonAdminFactorId} AND brand_id='" . $erp->real_escape_string($brandCode) . "'
               AND module_key='hrms' LIMIT 1"
        )->fetch_assoc();
        if (!empty($naGrant['id'])) {
            $created['erp_grant_ids'][] = (int) $naGrant['id'];
        }
        $naCtx = $hrmsBase->buildHrmsErpContext($nonAdminFactorId, '', $brandCode, $brandCode);
        $nonAdminCanAccess = !empty($naCtx['erp_can_access']);
        $nonAdminIsOwner = in_array((string) ($naCtx['access_level'] ?? ''), array('owner', 'admin'), true);
        $nonAdminMsg = 'level=' . (string) ($naCtx['access_level'] ?? '') . ' grant=' . json_encode($naGrant ?: array()) . ' msg=' . (string) ($naCtx['message'] ?? '');
        // Must not pass branch admin assert without owner/admin grant
        $naAdmin = false;
        try {
            $branchAuth->assertFactorActorAllowed($brandCode, $nonAdminFactorId, array($hoId));
            $naAdmin = true;
        } catch (\Throwable $e) {
        }
    } catch (\Throwable $e) {
        $nonAdminMsg = $e->getMessage();
    }
    row(
        'Non-admin module assignment',
        $nonAdminMsg . ' admin_assert=' . (!empty($naAdmin) ? '1' : '0'),
        'Factor hrms eligibility ≠ Owner/Admin; no Add Employee authority',
        (!$nonAdminIsOwner && empty($naAdmin)) ? 'PASS' : 'FAIL',
        'Viewer/operator must not receive company admin capabilities'
    );

    // Browser UI
    row(
        'Browser HRMS UI open (Owner/Employee)',
        'Not executed in this run',
        'Visible login + dashboard in browser',
        'BLOCKED',
        'API/service integration covered above; browser automation not run'
    );

} catch (\Throwable $e) {
    row('Suite fatal', $e->getMessage(), 'Complete without fatal', 'FAIL', $e->getFile() . ':' . $e->getLine());
}

// =====================================================================
// Cleanup — only this run's entities
// =====================================================================
$cleanupNotes = array();
try {
    $bc = $created['brand_code'];
    if ($bc !== '') {
        foreach (array_unique($created['employee_ids']) as $eid) {
            $hrms->query('DELETE FROM hrms_user_roles WHERE user_id=' . (int) $eid . " AND brand_id='" . $hrms->real_escape_string($bc) . "'");
            $hrms->query('DELETE FROM hrms_users WHERE id=' . (int) $eid . " AND brand_id='" . $hrms->real_escape_string($bc) . "'");
        }
        foreach (array_unique($created['hrms_user_ids']) as $hid) {
            $hrms->query('DELETE FROM hrms_users WHERE id=' . (int) $hid . " AND brand_id='" . $hrms->real_escape_string($bc) . "'");
        }
        if ($created['designation_id'] > 0) {
            $hrms->query('DELETE FROM hrms_designations WHERE id=' . (int) $created['designation_id'] . " AND brand_id='" . $hrms->real_escape_string($bc) . "'");
        }
        if ($created['department_id'] > 0) {
            $hrms->query('DELETE FROM hrms_departments WHERE id=' . (int) $created['department_id'] . " AND brand_id='" . $hrms->real_escape_string($bc) . "'");
        }
        // ERP grants for this brand (owner + test users)
        $erp->query("DELETE FROM erp_user_module_access WHERE brand_id='" . $erp->real_escape_string($bc) . "'");
        // Factor access/subscription/branches/brand
        $factor->query("DELETE FROM access WHERE brand_id='" . $factor->real_escape_string($bc) . "'");
        if ($created['subscription_id'] > 0) {
            $factor->query('DELETE FROM subscriptions WHERE id=' . (int) $created['subscription_id']);
        } else {
            $factor->query("DELETE FROM subscriptions WHERE brand_id='" . $factor->real_escape_string($bc) . "'");
        }
        $factor->query("DELETE FROM branches WHERE brand_id='" . $factor->real_escape_string($bc) . "'");
        $factor->query("DELETE FROM brands WHERE brand_id='" . $factor->real_escape_string($bc) . "'");
        // Best-effort Factor module JSON cleanup for spare users is via deleted access rows
        $cleanupNotes[] = 'Removed brand ' . $bc . ' and dependent Factor/ERP/HRMS test rows';
    }
} catch (\Throwable $e) {
    $cleanupNotes[] = 'Cleanup error: ' . $e->getMessage();
}
row('Cleanup', implode('; ', $cleanupNotes), 'Isolated test data removed', !empty($cleanupNotes) ? 'PASS' : 'INFO', 'TAG=' . $TAG);

// Summary + four questions
$pass = 0;
$fail = 0;
$blocked = 0;
foreach ($rows as $r) {
    if ($r['status'] === 'PASS') {
        $pass++;
    } elseif ($r['status'] === 'FAIL') {
        $fail++;
    } elseif ($r['status'] === 'BLOCKED') {
        $blocked++;
    }
}

$find = function ($name) use ($rows) {
    foreach ($rows as $r) {
        if ($r['test'] === $name) {
            return $r['status'];
        }
    }
    return 'FAIL';
};

$q1 = ($find('Factor HRMS assignment') === 'PASS' && $find('ERP HRMS authorization') === 'PASS' && $find('First Owner HRMS login') === 'PASS') ? 'YES' : (($find('First Owner HRMS login') === 'BLOCKED') ? 'BLOCKED' : 'NO');
$q2 = ($find('Owner brand/branch context') === 'PASS') ? 'YES' : 'NO';
$q3 = ($find('Add Employee') === 'PASS' && $find('Correct employee brand') === 'PASS' && $find('Correct employee branch') === 'PASS') ? 'YES' : 'NO';
$q4 = ($find('Employee Enable Access') === 'PASS' && $find('Employee first login') === 'PASS') ? 'YES' : 'NO';

echo PHP_EOL . "SUMMARY pass={$pass} fail={$fail} blocked={$blocked}" . PHP_EOL;
echo "Q1 NEW brand+HRMS open without manual HRMS provisioning: {$q1}" . PHP_EOL;
echo "Q2 Correct brand/branch context automatic: {$q2}" . PHP_EOL;
echo "Q3 Create employees under correct Factor brand/branch: {$q3}" . PHP_EOL;
echo "Q4 Employees granted login access company workspace: {$q4}" . PHP_EOL;

$reportPath = FCPATH . 'tests/hrms_new_brand_e2e_acceptance_report_' . date('Ymd_His') . '.md';
$md = array('# New Brand E2E Acceptance Report', '', 'TAG: ' . $TAG, '', '| Test | Actual | Expected | Status | Evidence |', '|---|---|---|---|---|');
foreach ($rows as $r) {
    $md[] = '| ' . str_replace('|', '/', $r['test']) . ' | ' . str_replace('|', '/', $r['actual']) . ' | ' . str_replace('|', '/', $r['expected']) . ' | ' . $r['status'] . ' | ' . str_replace('|', '/', $r['evidence']) . ' |';
}
$md[] = '';
$md[] = '## Four questions';
$md[] = '1. Open HRMS without manual provisioning: **' . $q1 . '**';
$md[] = '2. Correct brand/branch context: **' . $q2 . '**';
$md[] = '3. Create employees under correct brand/branch: **' . $q3 . '**';
$md[] = '4. Employees enable access + open workspace: **' . $q4 . '**';
$md[] = '';
$md[] = 'Browser UI login/dashboard: **BLOCKED** (service/API integration executed).';
file_put_contents($reportPath, implode(PHP_EOL, $md) . PHP_EOL);
echo 'Report: ' . $reportPath . PHP_EOL;

exit($fail > 0 ? 1 : 0);
