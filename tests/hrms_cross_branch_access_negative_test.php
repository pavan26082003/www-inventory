<?php
/**
 * Negative + positive digital-access branch authorization tests.
 * Branch-A Admin must not Disable/Reinstate/Repair branch-B employees.
 * Company-wide Owner/Admin retains cross-branch workflows.
 * Owner with branch-A-only ERP grant must NOT manage branch B (Factor ownership alone insufficient).
 */
define('FCPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
$bootstrap = rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app = require realpath($bootstrap) ?: $bootstrap;
$app->initialize();

use App\Models\HRMS\HRMSBaseModel;
use App\Services\HRMS\Employees\EmployeeBranchAuthorizationService;
use App\Services\HRMS\Employees\EmployeeDigitalAccessService;

$pass = 0;
$fail = 0;
function check($name, $ok, $detail = '')
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo "PASS {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    } else {
        $fail++;
        echo "FAIL {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    }
}

$brand = 'BR26W3Z5V8AD';
$branchA = 'BH26NDX76FG5';
$branchB = 'BH26DLHS95Z5';
$ownerFactorId = 177;
$adminFactorId = 219; // ERP admin grant on branch A only
$adminHrmsId = 92;
$empBId = 2634; // Josee on Corporate Office
$empBFactor = 179;
$empAId = 3; // branch A employee for Owner positive path

$db = \Config\ERP_Database::connect();
$hrms = \Config\HRMS_Database::connect();
$digital = new EmployeeDigitalAccessService();
$branchAuth = new EmployeeBranchAuthorizationService();
$base = new HRMSBaseModel();

$ownerHrms = $hrms->query(
    "SELECT id FROM hrms_users WHERE factor_user_id={$ownerFactorId} AND brand_id='{$brand}' LIMIT 1"
)->fetch_assoc();
$ownerActorId = (int) ($ownerHrms['id'] ?? 0);

$adminRow = $hrms->query(
    "SELECT id, branch_id, factor_user_id, status FROM hrms_users WHERE id={$adminHrmsId} AND brand_id='{$brand}' LIMIT 1"
)->fetch_assoc();
$empB = $hrms->query(
    "SELECT id, branch_id, can_login, factor_user_id, status FROM hrms_users WHERE id={$empBId} AND brand_id='{$brand}' LIMIT 1"
)->fetch_assoc();
// Unique (user,brand,branch,module) already holds viewer for 219 — elevate to admin for the test, then restore.
$adminGrantRow = $db->query(
    "SELECT id, access_level, access_status FROM erp_user_module_access
     WHERE user_id={$adminFactorId} AND brand_id='{$brand}' AND module_key='hrms' AND branch_id='{$branchA}' LIMIT 1"
)->fetch_assoc();
$adminGrantId = (int) ($adminGrantRow['id'] ?? 0);
$adminGrantLevelBefore = (string) ($adminGrantRow['access_level'] ?? '');
$elevatedAdminGrant = false;
if ($adminGrantId > 0 && !in_array($adminGrantLevelBefore, array('owner', 'admin'), true)) {
    $db->query(
        "UPDATE erp_user_module_access SET access_level='admin', access_status='active', updated_at=NOW()
         WHERE id={$adminGrantId} AND module_key='hrms'"
    );
    $elevatedAdminGrant = true;
}

check('Fixture Branch-A Admin HRMS row', !empty($adminRow['id']) && (int) ($adminRow['factor_user_id'] ?? 0) === $adminFactorId);
check(
    'Fixture Branch-A Admin ERP HRMS grant',
    $adminGrantId > 0 && in_array(
        (string) ($db->query("SELECT access_level FROM erp_user_module_access WHERE id={$adminGrantId}")->fetch_assoc()['access_level'] ?? ''),
        array('owner', 'admin'),
        true
    ),
    'grant_id=' . $adminGrantId . ' was=' . $adminGrantLevelBefore
);
check('Fixture Branch-B employee', !empty($empB['id']) && (string) ($empB['branch_id'] ?? '') === $branchB);

$empBLoginBefore = (int) ($empB['can_login'] ?? 0);

try {
    $branchAuth->assertAllowed($brand, $adminHrmsId, array($branchA));
    check('Branch-A Admin authorized for branch A', true);
} catch (\Throwable $e) {
    check('Branch-A Admin authorized for branch A', false, $e->getMessage());
}

$denied = false;
$denyMsg = '';
try {
    $branchAuth->assertAllowed($brand, $adminHrmsId, array($branchB));
} catch (\DomainException $e) {
    $denied = true;
    $denyMsg = $e->getMessage();
} catch (\Throwable $e) {
    $denyMsg = $e->getMessage();
}
check('Branch-A Admin denied for branch B assertAllowed', $denied, $denyMsg);

$disableDenied = false;
$disableMsg = '';
try {
    $digital->setAccess($brand, $empBId, 'none', $adminHrmsId, false);
} catch (\DomainException $e) {
    $disableDenied = true;
    $disableMsg = $e->getMessage();
} catch (\InvalidArgumentException $e) {
    $disableDenied = true;
    $disableMsg = $e->getMessage();
} catch (\Throwable $e) {
    $disableMsg = get_class($e) . ': ' . $e->getMessage();
}
$stillLogin = $hrms->query("SELECT can_login FROM hrms_users WHERE id={$empBId}")->fetch_assoc();
check(
    'Branch-A Admin cannot Disable branch-B employee',
    $disableDenied && (int) ($stillLogin['can_login'] ?? -1) === $empBLoginBefore,
    $disableMsg . ' can_login=' . (int) ($stillLogin['can_login'] ?? -1)
);

$reinDenied = false;
$reinMsg = '';
try {
    $digital->setAccess($brand, $empBId, 'employee', $adminHrmsId, true);
} catch (\DomainException $e) {
    $reinDenied = true;
    $reinMsg = $e->getMessage();
} catch (\InvalidArgumentException $e) {
    $reinDenied = true;
    $reinMsg = $e->getMessage();
} catch (\Throwable $e) {
    $reinMsg = get_class($e) . ': ' . $e->getMessage();
}
check('Branch-A Admin cannot Reinstate branch-B employee', $reinDenied, $reinMsg);

$repairDenied = false;
$repairMsg = '';
try {
    $digital->repairLegacyBranchScope($brand, $empBId, $adminHrmsId);
} catch (\DomainException $e) {
    $repairDenied = true;
    $repairMsg = $e->getMessage();
} catch (\InvalidArgumentException $e) {
    $repairDenied = true;
    $repairMsg = $e->getMessage();
} catch (\Throwable $e) {
    $repairMsg = get_class($e) . ': ' . $e->getMessage();
}
check('Branch-A Admin cannot Repair branch-B employee access', $repairDenied, $repairMsg);

// Owner has ERP owner grant on branch A only — Factor ownership must NOT bypass ERP scope.
$ownerDeniedB = false;
$ownerDenyMsg = '';
try {
    $branchAuth->assertFactorActorAllowed($brand, $ownerFactorId, array($branchB));
} catch (\DomainException $e) {
    $ownerDeniedB = true;
    $ownerDenyMsg = $e->getMessage();
} catch (\Throwable $e) {
    $ownerDenyMsg = $e->getMessage();
}
check(
    'Owner with branch-A-only ERP grant denied on branch B (no Factor-owner bypass)',
    $ownerDeniedB,
    $ownerDenyMsg
);

try {
    $branchAuth->assertFactorActorAllowed($brand, $ownerFactorId, array($branchA));
    check('Owner with ERP Owner grant authorized for branch A', true);
} catch (\Throwable $e) {
    check('Owner with ERP Owner grant authorized for branch A', false, $e->getMessage());
}

// Temporary company-wide Owner grant unlocks branch B for Owner workflows
$cwId = 0;
$insCw = $db->prepare(
    "INSERT INTO erp_user_module_access
     (user_id, brand_id, branch_id, module_key, access_status, access_level, created_by_user_id, created_at, updated_at)
     VALUES (?, ?, NULL, 'hrms', 'active', 'owner', ?, NOW(), NOW())"
);
$insCw->bind_param('isi', $ownerFactorId, $brand, $ownerFactorId);
$insCw->execute();
$cwId = (int) $db->insert_id;
$insCw->close();

try {
    $branchAuth->assertFactorActorAllowed($brand, $ownerFactorId, array($branchB));
    check('Company-wide Owner grant covers branch B', true);
} catch (\Throwable $e) {
    check('Company-wide Owner grant covers branch B', false, $e->getMessage());
}

try {
    $before = (int) ($hrms->query("SELECT can_login FROM hrms_users WHERE id={$empBId}")->fetch_assoc()['can_login'] ?? 0);
    $digital->setAccess($brand, $empBId, 'none', $ownerActorId, false);
    $mid = (int) ($hrms->query("SELECT can_login FROM hrms_users WHERE id={$empBId}")->fetch_assoc()['can_login'] ?? 1);
    check('Company-wide Owner can Disable branch-B employee', $mid === 0, 'can_login=' . $mid);

    $hrms->query("UPDATE hrms_users SET factor_verified_at=NOW(), status='active' WHERE id={$empBId}");
    $digital->setAccess($brand, $empBId, 'employee', $ownerActorId, true);
    $after = (int) ($hrms->query("SELECT can_login FROM hrms_users WHERE id={$empBId}")->fetch_assoc()['can_login'] ?? 0);
    check('Company-wide Owner can Reinstate/Enable branch-B employee', $after === 1, 'can_login=' . $after);

    $ctx = $base->buildHrmsErpContext($empBFactor, '', $brand, $brand);
    check('Branch-B employee opens HRMS after Owner enable', !empty($ctx['erp_can_access']), (string) ($ctx['message'] ?? ''));

    // Restore prior login if originally disabled
    if ($empBLoginBefore === 0 && $after === 1) {
        $digital->setAccess($brand, $empBId, 'none', $ownerActorId, false);
    }
} catch (\Throwable $e) {
    check('Company-wide Owner can Disable branch-B employee', false, $e->getMessage());
    check('Company-wide Owner can Reinstate/Enable branch-B employee', false, 'skipped');
    check('Branch-B employee opens HRMS after Owner enable', false, 'skipped');
}

if ($cwId > 0) {
    $db->query('DELETE FROM erp_user_module_access WHERE id=' . (int) $cwId);
    check('Cleanup company-wide Owner fixture grant', true, 'id=' . $cwId);
}
if ($elevatedAdminGrant && $adminGrantId > 0 && $adminGrantLevelBefore !== '') {
    $restore = $db->real_escape_string($adminGrantLevelBefore);
    $db->query(
        "UPDATE erp_user_module_access SET access_level='{$restore}', updated_at=NOW()
         WHERE id={$adminGrantId} AND module_key='hrms'"
    );
    check('Restore Branch-A Admin HRMS grant level', true, $adminGrantLevelBefore);
}

// Owner branch-A employee workflow (no company-wide needed)
try {
    $digital->setAccess($brand, $empAId, 'none', $ownerActorId, false);
    $a1 = (int) ($hrms->query("SELECT can_login FROM hrms_users WHERE id={$empAId}")->fetch_assoc()['can_login'] ?? 1);
    check('Owner can Disable branch-A employee', $a1 === 0);
    $hrms->query("UPDATE hrms_users SET factor_verified_at=COALESCE(factor_verified_at,NOW()), status='active' WHERE id={$empAId}");
    $digital->setAccess($brand, $empAId, 'employee', $ownerActorId, true);
    $a2 = (int) ($hrms->query("SELECT can_login FROM hrms_users WHERE id={$empAId}")->fetch_assoc()['can_login'] ?? 0);
    check('Owner can Reinstate branch-A employee', $a2 === 1, 'can_login=' . $a2);
} catch (\Throwable $e) {
    check('Owner can Disable branch-A employee', false, $e->getMessage());
    check('Owner can Reinstate branch-A employee', false, 'skipped');
}

echo PHP_EOL . "SUMMARY pass={$pass} fail={$fail}" . PHP_EOL;
exit($fail > 0 ? 1 : 0);
