<?php

define('FCPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
$bootstrap = rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app = require realpath($bootstrap) ?: $bootstrap;
$app->initialize();

use App\Models\HRMS\HRMSAttendanceModel;
use App\Models\HRMS\HRMSBaseModel;
use App\Models\HRMS\HRMSEmployeeModel;
use App\Models\HRMS\HRMSRolesModel;
use App\Services\ERP\ErpOrganizationService;
use Config\ERP_Database;

$results = array();
function check($name, $ok, $detail = '')
{
    global $results;
    $results[] = array($ok ? 'PASS' : 'FAIL', $name, $detail);
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
}

$factory = 'BH26NDX76FG5';
$warehouse = 'BH2694RPE5FP';
$actorHrmsId = 1;
$factoryHrmsId = 3;
$warehouseHrmsId = 54;
$factoryFactorId = 1002;
$warehouseFactorId = 9108;

$hrms = new HRMSBaseModel();
$employees = new HRMSEmployeeModel();
$roles = new HRMSRolesModel();
$erp = ERP_Database::connect();
$org = new ErpOrganizationService();

check('company 203 remains verified', $hrms->mapErpBrandToHrmsBrandId(203) === 203);
check('company 205 remains verified', $hrms->mapErpBrandToHrmsBrandId(205) === 205);
check('legacy company 9 is not a Factor tenant', $hrms->mapErpBrandToHrmsBrandId(9) === 0);
check('Factor has no company 9', empty($org->getCompany(177, 9)['ok']));
check('company 9 has no employees', count($employees->getEmployeesForList(9)) === 0);
check('owner context still resolves', !empty($hrms->buildHrmsErpContext(177, '', 203, 203)['erp_can_access']));

$branchMethod = new ReflectionMethod($roles, 'verifiedFactorBranch');
$branchMethod->setAccessible(true);
$actorMethod = new ReflectionMethod($roles, 'actorMayWriteErpHrmsBranch');
$actorMethod->setAccessible(true);
check('numeric branch is rejected', $branchMethod->invoke($roles, 177, 203, '1') === '');
check('empty branch is rejected', $branchMethod->invoke($roles, 177, 203, '') === '');
check('other-company branch is rejected', $branchMethod->invoke($roles, 177, 203, 'BH26S39BAKRY') === '');
check('factory branch verifies', $branchMethod->invoke($roles, 177, 203, $factory) === $factory);
check('factory owner cannot administer the warehouse branch', $actorMethod->invoke($roles, $actorHrmsId, 203, $warehouse) === false);
check('factory owner can administer the factory branch', $actorMethod->invoke($roles, $actorHrmsId, 203, $factory) === true);

function erpRows($db, $sql)
{
    $result = $db->query($sql);
    if (!$result) {
        return array();
    }
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    return is_array($rows) ? $rows : array();
}

$beforeFactoryRoles = erpRows($erp, "SELECT id, branch_id, is_primary, status, role_id FROM erp_user_roles WHERE user_id={$factoryFactorId} AND brand_id=203 AND module_key='hrms' ORDER BY id");
$beforeWarehouseRoles = erpRows($erp, "SELECT id, branch_id, is_primary, status, role_id FROM erp_user_roles WHERE user_id={$warehouseFactorId} AND brand_id=203 AND module_key='hrms' ORDER BY id");
$beforeFactoryOverrides = erpRows($erp, "SELECT id, branch_id, permission_id, allowed FROM erp_user_permission_overrides WHERE user_id={$factoryFactorId} AND brand_id=203 ORDER BY id");
$beforeWarehouseOverrides = erpRows($erp, "SELECT id, branch_id, permission_id, allowed FROM erp_user_permission_overrides WHERE user_id={$warehouseFactorId} AND brand_id=203 ORDER BY id");

$roleRow = $hrms->getMysqli()->query("SELECT id FROM hrms_roles WHERE role_key='employee' AND status='active' ORDER BY id LIMIT 1")->fetch_assoc();
$roleId = (int) ($roleRow['id'] ?? 0);
$syncRole = new ReflectionMethod($roles, 'syncUserRoleToErp');
$syncRole->setAccessible(true);
$syncOverride = new ReflectionMethod($roles, 'syncUserPermissionOverridesToErp');
$syncOverride->setAccessible(true);

$sentinel = $erp->query(
    "INSERT INTO erp_user_permission_overrides
        (user_id, brand_id, branch_id, permission_id, allowed, reason, created_at)
     VALUES ({$warehouseFactorId}, 203, '{$warehouse}', 48, 0, 'correction sentinel', NOW())"
);
$sentinelId = (int) $erp->insert_id;

try {
    $syncRole->invoke($roles, 203, $actorHrmsId, $warehouseHrmsId, $roleId);
    $warehouseAfterDenied = erpRows($erp, "SELECT id, branch_id, is_primary, status, role_id FROM erp_user_roles WHERE user_id={$warehouseFactorId} AND brand_id=203 AND module_key='hrms' ORDER BY id");
    check('branch A admin does not change branch B roles', $warehouseAfterDenied === $beforeWarehouseRoles);

    $syncRole->invoke($roles, 203, $actorHrmsId, $factoryHrmsId, $roleId);
    $written = erpRows($erp, "SELECT branch_id FROM erp_user_roles WHERE user_id={$factoryFactorId} AND brand_id=203 AND module_key='hrms' AND role_id=(SELECT id FROM erp_roles WHERE module_key='hrms' AND role_key='hrms_employee' ORDER BY brand_id IS NULL ASC, id DESC LIMIT 1)");
    $exact = false;
    foreach ($written as $row) {
        if ((string) ($row['branch_id'] ?? '') === $factory) {
            $exact = true;
        }
    }
    check('factory role is stored as the Factor branch string', $exact, json_encode($written));
    $warehouseUntouched = erpRows($erp, "SELECT id, branch_id, is_primary, status, role_id FROM erp_user_roles WHERE user_id={$warehouseFactorId} AND brand_id=203 AND module_key='hrms' ORDER BY id");
    check('branch B roles stay unchanged after branch A assignment', $warehouseUntouched === $beforeWarehouseRoles);

    $syncOverride->invoke($roles, 203, $actorHrmsId, $factoryHrmsId, array('hrms.access' => 'allow'));
    $allowRow = erpRows($erp, "SELECT branch_id, allowed FROM erp_user_permission_overrides WHERE user_id={$factoryFactorId} AND brand_id=203 AND permission_id=48");
    $allowExact = false;
    foreach ($allowRow as $row) {
        if ((string) $row['branch_id'] === $factory && (int) $row['allowed'] === 1) {
            $allowExact = true;
        }
    }
    check('allow override is stored on branch A', $allowExact, json_encode($allowRow));
    $sentinelStill = erpRows($erp, "SELECT id FROM erp_user_permission_overrides WHERE id={$sentinelId} AND user_id={$warehouseFactorId} AND branch_id='{$warehouse}'");
    check('branch B override remains during branch A allow', $sentinelId > 0 && !empty($sentinelStill));

    $syncOverride->invoke($roles, 203, $actorHrmsId, $factoryHrmsId, array('hrms.access' => 'deny'));
    $denyRow = erpRows($erp, "SELECT branch_id, allowed FROM erp_user_permission_overrides WHERE user_id={$factoryFactorId} AND brand_id=203 AND permission_id=48 AND branch_id='{$factory}'");
    check('deny override stays on branch A', !empty($denyRow) && (int) $denyRow[0]['allowed'] === 0);

    $syncOverride->invoke($roles, 203, $actorHrmsId, $factoryHrmsId, array('hrms.access' => 'inherit'));
    $inherited = erpRows($erp, "SELECT id FROM erp_user_permission_overrides WHERE user_id={$factoryFactorId} AND brand_id=203 AND permission_id=48 AND branch_id='{$factory}'");
    $sentinelAfter = erpRows($erp, "SELECT id FROM erp_user_permission_overrides WHERE id={$sentinelId} AND branch_id='{$warehouse}'");
    check('inherit removes only branch A', $inherited === array() && !empty($sentinelAfter));

    $syncOverride->invoke($roles, 203, $actorHrmsId, $factoryHrmsId, array('hrms.access' => 'allow'));
    $syncRole->invoke($roles, 203, $actorHrmsId, $factoryHrmsId, $roleId);
    $badBranch = $branchMethod->invoke($roles, $factoryFactorId, 203, '1');
    check('invalid branch cannot verify for a role write', $badBranch === '');
    $syncOverride->invoke($roles, 203, $actorHrmsId, $warehouseHrmsId, array('hrms.access' => 'allow'));
    $warehouseOverrideCount = erpRows($erp, "SELECT id, allowed FROM erp_user_permission_overrides WHERE user_id={$warehouseFactorId} AND brand_id=203 AND permission_id=48 AND branch_id='{$warehouse}'");
    check('branch A admin cannot allow an override on branch B', count($warehouseOverrideCount) === 1 && (int) $warehouseOverrideCount[0]['allowed'] === 0);
} catch (Throwable $error) {
    check('role and override synchronization', false, $error->getMessage());
}

$erp->query("DELETE FROM erp_user_roles WHERE user_id={$factoryFactorId} AND brand_id=203 AND module_key='hrms' AND id NOT IN (" . (implode(',', array_map(function ($row) {
    return (int) $row['id'];
}, $beforeFactoryRoles)) ?: '0') . ")");
foreach ($beforeFactoryRoles as $row) {
    $id = (int) $row['id'];
    $primary = (int) $row['is_primary'];
    $status = $erp->real_escape_string((string) $row['status']);
    $erp->query("UPDATE erp_user_roles SET is_primary={$primary}, status='{$status}' WHERE id={$id}");
}
$erp->query("DELETE FROM erp_user_permission_overrides WHERE user_id={$factoryFactorId} AND brand_id=203 AND id NOT IN (" . (implode(',', array_map(function ($row) {
    return (int) $row['id'];
}, $beforeFactoryOverrides)) ?: '0') . ")");
foreach ($beforeFactoryOverrides as $row) {
    $id = (int) $row['id'];
    $allowed = (int) $row['allowed'];
    $erp->query("UPDATE erp_user_permission_overrides SET allowed={$allowed} WHERE id={$id}");
}
if ($sentinelId > 0) {
    $erp->query("DELETE FROM erp_user_permission_overrides WHERE id={$sentinelId} AND reason='correction sentinel'");
}

$created = 0;
try {
    $created = $employees->createEmployee(203, array(
        'first_name' => 'Factor',
        'last_name' => 'Correction',
        'branch_id' => 1,
        'status' => 'active',
    ));
    check('employee creation verifies the Factor branch', $created > 0, (string) $created);
    $moved = $created > 0 && $employees->updateEmployee(203, $created, array('branch_id' => 2));
    check('employee can transfer to the other verified location', $moved === true);
    $blocked = $created > 0 && $employees->updateEmployee(203, $created, array('branch_id' => 6));
    check('employee cannot transfer to another company location', $blocked === false);
} catch (Throwable $error) {
    check('employee location verification', false, $error->getMessage());
}
if ($created > 0) {
    $db = $hrms->getMysqli();
    $db->query("DELETE ur FROM hrms_user_roles ur INNER JOIN hrms_users u ON u.id=ur.user_id WHERE u.id=" . (int) $created);
    $db->query("DELETE al FROM hrms_audit_logs al INNER JOIN hrms_users u ON u.id=al.record_id AND al.record_table='hrms_users' WHERE u.id=" . (int) $created);
    $db->query("DELETE FROM hrms_users WHERE id=" . (int) $created . " AND brand_id=203 AND last_name='Correction'");
}

$attendance = new HRMSAttendanceModel();
$interpret = new ReflectionMethod($attendance, 'interpretAttendanceEventBranch');
$interpret->setAccessible(true);
$factorEvent = $interpret->invoke($attendance, 203, array('factor_branch_id' => $factory));
$providerEvent = $interpret->invoke($attendance, 203, array('factor_branch_id' => 1));
check('Factor attendance branch stays a string and maps to location 1', $factorEvent['factor_branch_id'] === $factory && (int) $factorEvent['hrms_location_id'] === 1 && $factorEvent['provider_branch_id'] === '');
check('numeric attendance contract stays a provider branch', $providerEvent['provider_branch_id'] === '1' && $providerEvent['factor_branch_id'] === '' && (int) $providerEvent['hrms_location_id'] === 1);
check('a Factor string is not converted to zero', (int) $factorEvent['factor_branch_id'] === 0 && $factorEvent['factor_branch_id'] !== '' && (int) $factorEvent['hrms_location_id'] !== 0);

$attendanceCount = $hrms->getMysqli()->query("SELECT COUNT(*) AS c FROM hrms_daily_attendance WHERE brand_id=203")->fetch_assoc();
$salaryCount = $hrms->getMysqli()->query("SELECT COUNT(*) AS c FROM hrms_employee_salary_structures WHERE brand_id=203")->fetch_assoc();
check('company 203 attendance remains', (int) ($attendanceCount['c'] ?? 0) === 2181, (string) ($attendanceCount['c'] ?? '0'));
check('company 203 salary structures remain', (int) ($salaryCount['c'] ?? 0) === 80, (string) ($salaryCount['c'] ?? '0'));

$probeReady = false;
try {
    $db = $hrms->getMysqli();
    $db->query('CREATE DATABASE hrms_factor_init_probe');
    $db->query('CREATE TABLE hrms_factor_init_probe.hrms_brands LIKE hrms_db.hrms_brands');
    $db->query('CREATE TABLE hrms_factor_init_probe.hrms_erp_brand_links LIKE hrms_db.hrms_erp_brand_links');
    $probeReady = $db->select_db('hrms_factor_init_probe');
    $init = new ReflectionMethod($hrms, 'initializeAuthorizedHrmsCompany');
    $init->setAccessible(true);
    $first = $init->invoke($hrms, 204, array('brand_name' => 'SmartWorks Demo'));
    $second = $init->invoke($hrms, 204, array('brand_name' => 'SmartWorks Demo'));
    $count = $db->query("SELECT COUNT(*) AS c FROM hrms_brands WHERE id=204")->fetch_assoc();
    $link = $db->query("SELECT COUNT(*) AS c FROM hrms_erp_brand_links WHERE erp_brand_id=204 AND hrms_brand_id=204 AND status='active'")->fetch_assoc();
    check('first initialization creates company 204', $first === 204, (string) $first);
    check('second initialization does not duplicate company 204', $second === 204 && (int) ($count['c'] ?? 0) === 1 && (int) ($link['c'] ?? 0) === 1);
    $db->query("INSERT INTO hrms_brands (id, brand_name, brand_code, status) VALUES (9, 'Not Factor Nine', 'LEGACY-9', 'active')");
    $collision = $hrms->mapErpBrandToHrmsBrandId(9);
    $rejected = $init->invoke($hrms, 9, array('brand_name' => 'Someone Else'));
    $stillOne = $db->query("SELECT COUNT(*) AS c FROM hrms_brands WHERE id=9")->fetch_assoc();
    $noLink = $db->query("SELECT COUNT(*) AS c FROM hrms_erp_brand_links WHERE erp_brand_id=9 OR hrms_brand_id=9")->fetch_assoc();
    check('an unrelated local id 9 is not adopted', $collision === 0 && $rejected === 0 && (int) ($stillOne['c'] ?? 0) === 1 && (int) ($noLink['c'] ?? 0) === 0);
} catch (Throwable $error) {
    check('company initialization', false, $error->getMessage());
} finally {
    if (isset($db) && $db instanceof mysqli) {
        $db->select_db('hrms_db');
        if ($probeReady) {
            $db->query('DROP DATABASE hrms_factor_init_probe');
        }
    }
}

$still203 = $hrms->mapErpBrandToHrmsBrandId(203);
check('live company 203 is unchanged after the probe', $still203 === 203);
$probeGone = $hrms->getMysqli()->query("SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='hrms_factor_init_probe'");
check('probe database was removed', $probeGone && $probeGone->num_rows === 0);

$failed = 0;
foreach ($results as $row) {
    if ($row[0] === 'FAIL') {
        $failed++;
    }
}
echo 'FAILED ' . $failed . PHP_EOL;
exit($failed > 0 ? 1 : 0);
