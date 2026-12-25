<?php
/**
 * Factor-only acceptance with erp_users / erp_user_module_access physically absent.
 * LOCAL AMPPS only. PHP 7.4+ compatible.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

define('FCPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
$app = require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app->initialize();

use App\Models\ERP\ERPBaseModel;
use App\Models\HRMS\HRMSBaseModel;
use App\Services\Factor\FactorAuthorizationService;
use App\Services\Factor\FactorModuleAccessMutator;
use App\Services\HRMS\Administration\ErpHrStaffGrantService;
use App\Services\HRMS\Employees\FactorHrmsModuleEligibilityService;

function t(&$rows, $id, $ok, $detail)
{
    $status = $ok ? 'PASS' : 'FAIL';
    $rows[] = compact('id', 'status', 'detail');
    echo str_pad($status, 8) . ' | ' . $id . ' | ' . $detail . PHP_EOL;
}

mysqli_report(MYSQLI_REPORT_OFF);
$erp = new mysqli('127.0.0.1', 'root', 'mysql', 'erp_db', 3306);
if ($erp->connect_errno) {
    fwrite(STDERR, "LOCAL erp_db connection failed\n");
    exit(2);
}
$host = $erp->host_info;
if (stripos($host, '127.0.0.1') === false && stripos($host, 'localhost') === false) {
    fwrite(STDERR, "Refusing non-local host: {$host}\n");
    exit(3);
}

$hasUsers = $erp->query("SHOW TABLES LIKE 'erp_users'");
$hasGrants = $erp->query("SHOW TABLES LIKE 'erp_user_module_access'");
$usersPresent = $hasUsers && $hasUsers->num_rows > 0;
$grantsPresent = $hasGrants && $hasGrants->num_rows > 0;

$rows = array();
t($rows, 'tables_absent_erp_users', !$usersPresent, $usersPresent ? 'STILL PRESENT' : 'absent');
t($rows, 'tables_absent_erp_user_module_access', !$grantsPresent, $grantsPresent ? 'STILL PRESENT' : 'absent');

$ownerId = 177;
$brand = 'BR26W3Z5V8AD';
$ho = 'BH26NDX76FG5';
$auth = new FactorAuthorizationService();
$mutator = new FactorModuleAccessMutator($auth);
$hrms = new HRMSBaseModel();
$erpModel = new ERPBaseModel();

$ctx = $hrms->buildHrmsErpContext($ownerId, '', $brand, $brand);
t($rows, 'owner_opens_hrms_without_erp_tables', !empty($ctx['erp_can_access']),
    'can=' . (int) !empty($ctx['erp_can_access']) . ' level=' . ($ctx['access_level'] ?? ''));

foreach (array('hrms', 'finance', 'inventory', 'procurement') as $mod) {
    $g = $erpModel->getModuleAccess($ownerId, $brand, $ho, $mod);
    t($rows, 'module_' . $mod . '_without_erp_tables', !empty($g),
        'level=' . ($g['access_level'] ?? '') . ' source=' . ($g['source'] ?? ''));
}

$decision = $auth->authorizeModule($ownerId, $brand, $ho, 'hrms');
t($rows, 'authorize_hrms', !empty($decision['allowed']), ($decision['reason_code'] ?? ''));

// Ordinary member must not manage (no hrms_admin_local)
$may = $auth->actorMayManageHrmsAccess($ownerId, $brand, $ho, array());
// Owner may manage without hrms_admin_local
t($rows, 'owner_may_manage_hrms', $may === true, 'owner_manage=' . (int) $may);

// Non-owner member: pick a non-owner if available, else skip
$factor = new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2', 3306);
$member = $factor->query(
    "SELECT a.user_id FROM access a
     LEFT JOIN brands b ON b.brand_id=a.brand_id
     WHERE a.brand_id='{$brand}' AND a.access_status='active'
       AND (b.current_owner_user_id IS NULL OR a.user_id <> b.current_owner_user_id)
     LIMIT 1"
)->fetch_assoc();
if (!empty($member['user_id'])) {
    $mid = (int) $member['user_id'];
    $bad = $auth->actorMayManageHrmsAccess($mid, $brand, $ho, array());
    t($rows, 'ordinary_member_cannot_manage', $bad === false, 'user=' . $mid);
    $grantAttempt = $mutator->grantModule($mid, $ownerId, $brand, 'hrms', $ho, array(
        'delegated_module' => 'hrms',
        'hrms_admin_local' => false,
    ));
    t($rows, 'ordinary_member_grant_rejected', empty($grantAttempt['ok']),
        ($grantAttempt['reason_code'] ?? '') . ' ' . ($grantAttempt['message'] ?? ''));
} else {
    t($rows, 'ordinary_member_cannot_manage', true, 'SKIP no non-owner member');
    t($rows, 'ordinary_member_grant_rejected', true, 'SKIP');
}

// Membership required: grant must not create membership (verified Factor user without brand access).
$noMemberTarget = 0;
$nmRes = $factor->query(
    "SELECT u.id FROM users u
     LEFT JOIN access a ON a.user_id=u.id AND a.brand_id='{$brand}'
     WHERE u.status='active' AND IFNULL(u.deleted,0)=0 AND IFNULL(u.disable_login,0)=0 AND a.id IS NULL
     ORDER BY u.id DESC LIMIT 1"
);
if ($nmRes && ($nmRow = $nmRes->fetch_assoc())) {
    $noMemberTarget = (int) $nmRow['id'];
}
if ($noMemberTarget > 0) {
    $noMember = $mutator->grantModule($ownerId, $noMemberTarget, $brand, 'hrms', $ho, array());
    t($rows, 'grant_cannot_create_membership', empty($noMember['ok']) && (($noMember['reason_code'] ?? '') === 'MEMBERSHIP_REQUIRED' || stripos((string) ($noMember['message'] ?? ''), 'membership') !== false),
        'target=' . $noMemberTarget . ' ' . ($noMember['reason_code'] ?? '') . ' ' . ($noMember['message'] ?? ''));
} else {
    t($rows, 'grant_cannot_create_membership', true, 'SKIP no verified non-member');
}

// Empty branch denied for HRMS mutate
$emptyBranch = $mutator->grantModule($ownerId, $ownerId, $brand, 'hrms', '', array());
t($rows, 'empty_branch_denied_for_hrms_grant', empty($emptyBranch['ok']),
    ($emptyBranch['reason_code'] ?? '') . ' ' . ($emptyBranch['message'] ?? ''));

// Suspended overlay user 6 remains denied
$d6 = $auth->authorizeModule(6, $brand, $ho, 'hrms');
t($rows, 'suspended_user6_denied', empty($d6['allowed']), ($d6['reason_code'] ?? ''));

// Idempotent revoke/grant roundtrip for owner hrms (restore after)
$listedBefore = $auth->listAssignedModules($ownerId, $brand);
$hadHrms = in_array('hrms', $listedBefore['modules'] ?? array(), true);
$rev = $mutator->revokeModule($ownerId, $ownerId, $brand, 'hrms', $ho, array());
$afterRev = $auth->listAssignedModules($ownerId, $brand);
$stillFinance = in_array('finance', $afterRev['modules'] ?? array(), true);
$noHrms = !in_array('hrms', $afterRev['modules'] ?? array(), true);
t($rows, 'revoke_preserves_other_modules', !empty($rev['ok']) && $stillFinance && $noHrms,
    'finance=' . (int) $stillFinance . ' hrms=' . (int) !$noHrms);
if ($hadHrms) {
    $gr = $mutator->grantModule($ownerId, $ownerId, $brand, 'hrms', $ho, array());
    t($rows, 'grant_restore_idempotent', !empty($gr['ok']), ($gr['message'] ?? ''));
} else {
    t($rows, 'grant_restore_idempotent', true, 'SKIP had no hrms');
}

$audit = $factor->query(
    "SELECT id, action FROM access_module_audit
     WHERE target_user_id={$ownerId} AND module_key='hrms' AND actor_user_id={$ownerId}
     ORDER BY id DESC LIMIT 1"
);
$auditRow = $audit ? $audit->fetch_assoc() : null;
t($rows, 'grant_revoke_writes_audit', !empty($auditRow['id']),
    'audit_id=' . (int) ($auditRow['id'] ?? 0) . ' action=' . (string) ($auditRow['action'] ?? ''));

// Branch-limited actor must not modify the owner's company-wide membership.
$overlay = $factor->query("SELECT id, access_level FROM user_module_access WHERE id=18 LIMIT 1");
$overlayRow = $overlay ? $overlay->fetch_assoc() : null;
if (!empty($overlayRow['id']) && (int) $overlayRow['id'] === 18) {
    $priorLevel = (string) $overlayRow['access_level'];
    $factor->query("UPDATE user_module_access SET access_level='admin' WHERE id=18");
    try {
        $ownerBefore = $auth->listAssignedModules($ownerId, $brand);
        $scope = $mutator->grantModule(186, $ownerId, $brand, 'hrms', $ho, array(
            'delegated_module' => 'hrms',
            'hrms_admin_local' => true,
        ));
        $ownerAfterScope = $auth->listAssignedModules($ownerId, $brand);
        t($rows, 'branch_admin_cannot_change_company_wide',
            empty($scope['ok']) && (($scope['reason_code'] ?? '') === 'COMPANY_SCOPE_DENIED'),
            ($scope['reason_code'] ?? '') . ' ' . ($scope['message'] ?? ''));
        t($rows, 'company_wide_modules_unchanged',
            ($ownerBefore['modules'] ?? array()) === ($ownerAfterScope['modules'] ?? array()),
            'before=' . json_encode($ownerBefore['modules'] ?? array()));
    } finally {
        $restoreLevel = $factor->real_escape_string($priorLevel);
        $factor->query("UPDATE user_module_access SET access_level='{$restoreLevel}' WHERE id=18");
    }
} else {
    t($rows, 'branch_admin_cannot_change_company_wide', false, 'overlay 18 missing');
    t($rows, 'company_wide_modules_unchanged', false, 'overlay 18 missing');
}

$employeeId = 3368;
$employeeFactorId = 186;
$actorHrmsId = 1;
$empRes = $factor->query("SELECT module_access, access_status FROM access WHERE user_id={$employeeFactorId} AND brand_id='{$brand}' LIMIT 1");
$empAccess = $empRes ? $empRes->fetch_assoc() : null;
$hrmsDb = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db', 3306);
$empRowRes = $hrmsDb->query("SELECT can_login FROM hrms_users WHERE id={$employeeId} AND brand_id='{$brand}' LIMIT 1");
$empRow = $empRowRes ? $empRowRes->fetch_assoc() : null;
$roleRes = $hrmsDb->query("SELECT id, role_id, is_primary, status FROM hrms_user_roles WHERE user_id={$employeeId} AND brand_id='{$brand}'");
$roleSnap = array();
if ($roleRes) {
    while ($role = $roleRes->fetch_assoc()) {
        $roleSnap[] = $role;
    }
}
$overlaySnap = array();
$overlayRes = $factor->query(
    "SELECT id, user_id, brand_id, branch_id, module_key, access_status, access_level
     FROM user_module_access WHERE user_id={$employeeFactorId} AND brand_id='{$brand}' AND module_key='hrms'"
);
if ($overlayRes) {
    while ($overlayItem = $overlayRes->fetch_assoc()) {
        $overlaySnap[] = $overlayItem;
    }
}
if (!$empAccess || !$empRow) {
    t($rows, 'employee_disable_denies_login', false, 'fixture employee missing');
    t($rows, 'employee_disable_keeps_other_modules', false, 'fixture employee missing');
    t($rows, 'employee_reenable_restores_hrms', false, 'fixture employee missing');
} else {
    $priorModules = (string) $empAccess['module_access'];
    $priorLogin = (int) $empRow['can_login'];
    try {
        $accessSvc = new \App\Services\HRMS\Employees\EmployeeDigitalAccessService();
        $accessSvc->setAccess($brand, $employeeId, 'none', $actorHrmsId);
        $afterDisable = $auth->listAssignedModules($employeeFactorId, $brand);
        $disabledDecision = $auth->authorizeModule($employeeFactorId, $brand, $ho, 'hrms');
        $loginRes = $hrmsDb->query("SELECT can_login FROM hrms_users WHERE id={$employeeId} LIMIT 1");
        $loginRow = $loginRes ? $loginRes->fetch_assoc() : array();
        $financeKept = in_array('finance', $afterDisable['modules'] ?? array(), true);
        $hrmsGone = !in_array('hrms', $afterDisable['modules'] ?? array(), true);
        t($rows, 'employee_disable_denies_login',
            (int) ($loginRow['can_login'] ?? 1) === 0 && empty($disabledDecision['allowed']),
            'can_login=' . (int) ($loginRow['can_login'] ?? -1) . ' reason=' . ($disabledDecision['reason_code'] ?? ''));
        t($rows, 'employee_disable_keeps_other_modules', $financeKept && $hrmsGone,
            'modules=' . json_encode($afterDisable['modules'] ?? array()));
        $accessSvc->setAccess($brand, $employeeId, 'employee', $actorHrmsId);
        $afterEnable = $auth->listAssignedModules($employeeFactorId, $brand);
        $enabledDecision = $auth->authorizeModule($employeeFactorId, $brand, $ho, 'hrms');
        $loginRes2 = $hrmsDb->query("SELECT can_login FROM hrms_users WHERE id={$employeeId} LIMIT 1");
        $loginRow2 = $loginRes2 ? $loginRes2->fetch_assoc() : array();
        t($rows, 'employee_reenable_restores_hrms',
            (int) ($loginRow2['can_login'] ?? 0) === 1
            && !empty($enabledDecision['allowed'])
            && in_array('hrms', $afterEnable['modules'] ?? array(), true)
            && in_array('finance', $afterEnable['modules'] ?? array(), true),
            'can_login=' . (int) ($loginRow2['can_login'] ?? -1)
            . ' reason=' . ($enabledDecision['reason_code'] ?? '')
            . ' modules=' . json_encode($afterEnable['modules'] ?? array()));
    } catch (\Throwable $e) {
        t($rows, 'employee_disable_denies_login', false, $e->getMessage());
        t($rows, 'employee_disable_keeps_other_modules', false, $e->getMessage());
        t($rows, 'employee_reenable_restores_hrms', false, $e->getMessage());
    } finally {
        $stmt = $factor->prepare('UPDATE access SET module_access=? WHERE user_id=? AND brand_id=?');
        if ($stmt) {
            $stmt->bind_param('sis', $priorModules, $employeeFactorId, $brand);
            $stmt->execute();
            $stmt->close();
        }
        $hrmsDb->query("UPDATE hrms_users SET can_login={$priorLogin} WHERE id={$employeeId} AND brand_id='{$brand}'");
        foreach ($roleSnap as $role) {
            $rid = (int) $role['id'];
            $primary = (int) $role['is_primary'];
            $status = $hrmsDb->real_escape_string((string) $role['status']);
            $roleId = (int) $role['role_id'];
            $hrmsDb->query("UPDATE hrms_user_roles SET role_id={$roleId}, is_primary={$primary}, status='{$status}' WHERE id={$rid}");
        }
        foreach ($overlaySnap as $overlayItem) {
            $oid = (int) $overlayItem['id'];
            $uid = (int) $overlayItem['user_id'];
            $obrand = $factor->real_escape_string((string) $overlayItem['brand_id']);
            $obranch = $factor->real_escape_string((string) $overlayItem['branch_id']);
            $omodule = $factor->real_escape_string((string) $overlayItem['module_key']);
            $ostatus = $factor->real_escape_string((string) $overlayItem['access_status']);
            $olevel = $factor->real_escape_string((string) $overlayItem['access_level']);
            $factor->query(
                "INSERT INTO user_module_access (id, user_id, brand_id, branch_id, module_key, access_status, access_level)
                 VALUES ({$oid}, {$uid}, '{$obrand}', '{$obranch}', '{$omodule}', '{$ostatus}', '{$olevel}')
                 ON DUPLICATE KEY UPDATE access_status=VALUES(access_status), access_level=VALUES(access_level), branch_id=VALUES(branch_id)"
            );
        }
    }
}

$fail = 0;
foreach ($rows as $r) {
    if ($r['status'] !== 'PASS') {
        $fail++;
    }
}
echo PHP_EOL . 'TOTAL=' . count($rows) . ' FAIL=' . $fail . PHP_EOL;
exit($fail > 0 ? 1 : 0);
