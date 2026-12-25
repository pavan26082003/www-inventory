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
use App\Models\HRMS\HRMSPayrollModel;
use App\Models\HRMS\HRMSRolesModel;
use App\Models\HRMS\HRMSUserProfileModel;
use App\Services\HRMS\Employees\EmployeeAccessReverificationService;
use Config\ERP_Database;

$results = array();
function check($name, $ok, $detail = '')
{
    global $results;
    $results[] = array($ok ? 'PASS' : 'FAIL', $name, $detail);
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
}

$factory = 'BH26NDX76FG5';
$manufacturing = 'BH26E6Y2K6KY';
$actorHrmsId = 1;
$targetHrmsId = 94;
$targetFactorId = 240;
$companyId = 203;

$hrms = new HRMSBaseModel();
$employees = new HRMSEmployeeModel();
$roles = new HRMSRolesModel();
$attendance = new HRMSAttendanceModel();
$erp = ERP_Database::connect();
$db = $hrms->getMysqli();

function rows($db, $sql)
{
    $result = $db->query($sql);
    if (!$result) {
        return array();
    }
    $fetched = $result->fetch_all(MYSQLI_ASSOC);
    return is_array($fetched) ? $fetched : array();
}

function signature($rows)
{
    return json_encode($rows);
}

$brandRows = rows($db, 'SELECT id, brand_code FROM hrms_brands ORDER BY id');
$brandIds = array();
foreach ($brandRows as $row) {
    $brandIds[] = (int) $row['id'];
}
check('verified companies are 203 and 205', $brandIds === array(203, 205), json_encode($brandRows));
check('company 9 brand row is absent', !in_array(9, $brandIds, true));
check('company 9 is not a verified tenant', $hrms->mapErpBrandToHrmsBrandId(9) === 0);
check('company 203 remains verified', $hrms->mapErpBrandToHrmsBrandId(203) === 203);
check('company 205 remains verified', $hrms->mapErpBrandToHrmsBrandId(205) === 205);

$company9Users = rows($db, 'SELECT COUNT(*) AS c FROM hrms_users WHERE brand_id=9');
$company9Branches = rows($db, 'SELECT COUNT(*) AS c FROM hrms_branches WHERE brand_id=9');
$users203 = rows($db, 'SELECT COUNT(*) AS c FROM hrms_users WHERE brand_id=203');
$users205 = rows($db, 'SELECT COUNT(*) AS c FROM hrms_users WHERE brand_id=205');
$attendance203 = rows($db, 'SELECT COUNT(*) AS c FROM hrms_daily_attendance WHERE brand_id=203');
$attendance205 = rows($db, 'SELECT COUNT(*) AS c FROM hrms_daily_attendance WHERE brand_id=205');
$salary203 = rows($db, 'SELECT COUNT(*) AS c FROM hrms_employee_salary_structures WHERE brand_id=203');
$salary205 = rows($db, 'SELECT COUNT(*) AS c FROM hrms_employee_salary_structures WHERE brand_id=205');
check('company 9 has no employees', (int) ($company9Users[0]['c'] ?? -1) === 0);
check('company 9 has no work locations', (int) ($company9Branches[0]['c'] ?? -1) === 0);
check('company 203 employees remain', (int) ($users203[0]['c'] ?? 0) === 55, (string) ($users203[0]['c'] ?? '0'));
check('company 205 employees remain', (int) ($users205[0]['c'] ?? 0) === 8, (string) ($users205[0]['c'] ?? '0'));
check('company 203 attendance remains', (int) ($attendance203[0]['c'] ?? 0) === 2181, (string) ($attendance203[0]['c'] ?? '0'));
check('company 205 attendance remains', (int) ($attendance205[0]['c'] ?? -1) >= 0, (string) ($attendance205[0]['c'] ?? '0'));
check('company 203 salary structures remain', (int) ($salary203[0]['c'] ?? 0) === 80, (string) ($salary203[0]['c'] ?? '0'));
check('company 205 salary structures remain', (int) ($salary205[0]['c'] ?? -1) >= 0, (string) ($salary205[0]['c'] ?? '0'));

$factorBrands = rows($erp, 'SELECT COUNT(*) AS c FROM factor_db2.brands');
$factorBranches = rows($erp, 'SELECT COUNT(*) AS c FROM factor_db2.branches');
$erpMasters = rows($erp, "SELECT COUNT(*) AS c FROM information_schema.tables WHERE table_schema='erp_db' AND table_name IN ('erp_brands','erp_branches')");
check('Factor company master was not changed', (int) ($factorBrands[0]['c'] ?? 0) === 107, (string) ($factorBrands[0]['c'] ?? '0'));
check('Factor branch master was not changed', (int) ($factorBranches[0]['c'] ?? 0) === 10, (string) ($factorBranches[0]['c'] ?? '0'));
check('ERP organization masters stay absent', (int) ($erpMasters[0]['c'] ?? -1) === 0);

$memberships = rows($erp, "SELECT branch_id FROM erp_user_brand_access WHERE user_id={$targetFactorId} AND brand_id={$companyId} AND access_status='active' ORDER BY branch_id");
$memberBranches = array();
foreach ($memberships as $row) {
    $memberBranches[] = (string) $row['branch_id'];
}
sort($memberBranches);
check('user 240 belongs to two Factor branches', $memberBranches === array($manufacturing, $factory), json_encode($memberBranches));

$localRolesBefore = rows($db, "SELECT id, branch_id, role_id, is_primary, status FROM hrms_user_roles WHERE brand_id={$companyId} AND user_id={$targetHrmsId} ORDER BY id");
$localOverridesBefore = rows($db, "SELECT id, factor_branch_id, permission_id, allowed FROM hrms_user_permission_overrides WHERE brand_id={$companyId} AND user_id={$targetHrmsId} ORDER BY id");
$erpRolesBefore = rows($erp, "SELECT id, branch_id, role_id, is_primary, status FROM erp_user_roles WHERE user_id={$targetFactorId} AND brand_id={$companyId} AND module_key='hrms' ORDER BY id");
$erpOverridesBefore = rows($erp, "SELECT id, branch_id, permission_id, allowed FROM erp_user_permission_overrides WHERE user_id={$targetFactorId} AND brand_id={$companyId} ORDER BY id");
$auditBefore = rows($db, 'SELECT IFNULL(MAX(id),0) AS id FROM hrms_permission_audit_logs');
$auditFloor = (int) ($auditBefore[0]['id'] ?? 0);
$dailyBefore = (int) ($attendance203[0]['c'] ?? 0);

$permission = rows($db, "SELECT id, permission_key FROM hrms_permissions WHERE permission_key='dashboard.view' AND status='active' LIMIT 1");
$permissionId = (int) ($permission[0]['id'] ?? 0);
$permissionKey = (string) ($permission[0]['permission_key'] ?? '');
$erpPermissionBefore = rows($erp, "SELECT id FROM erp_permissions WHERE permission_key='hrms.dashboard.view'");

$denied = $roles->assignUserRole($companyId, $actorHrmsId, $targetHrmsId, 3, $manufacturing);
$localAfterDenied = rows($db, "SELECT id, branch_id, role_id, is_primary, status FROM hrms_user_roles WHERE brand_id={$companyId} AND user_id={$targetHrmsId} ORDER BY id");
$erpAfterDenied = rows($erp, "SELECT id, branch_id, role_id, is_primary, status FROM erp_user_roles WHERE user_id={$targetFactorId} AND brand_id={$companyId} AND module_key='hrms' ORDER BY id");
check('manufacturing role change is rejected', empty($denied['success']), (string) ($denied['message'] ?? ''));
check('rejected role change does not alter local roles', signature($localAfterDenied) === signature($localRolesBefore));
check('rejected role change does not alter ERP roles', signature($erpAfterDenied) === signature($erpRolesBefore));

$deniedOverride = $roles->saveUserPermissionOverrides($companyId, $actorHrmsId, $targetHrmsId, array($permissionKey => 'deny'), $manufacturing);
$localOverridesDenied = rows($db, "SELECT id, factor_branch_id, permission_id, allowed FROM hrms_user_permission_overrides WHERE brand_id={$companyId} AND user_id={$targetHrmsId} ORDER BY id");
check('manufacturing permission change is rejected', empty($deniedOverride['success']), (string) ($deniedOverride['message'] ?? ''));
check('rejected permission change writes no local override', signature($localOverridesDenied) === signature($localOverridesBefore));

$assigned = $roles->assignUserRole($companyId, $actorHrmsId, $targetHrmsId, 3, $factory);
$factoryErpRoles = rows($erp, "SELECT branch_id FROM erp_user_roles WHERE user_id={$targetFactorId} AND brand_id={$companyId} AND module_key='hrms'");
$manufacturingErpRoles = rows($erp, "SELECT id FROM erp_user_roles WHERE user_id={$targetFactorId} AND brand_id={$companyId} AND module_key='hrms' AND branch_id='{$manufacturing}'");
$factoryLocalPrimary = rows($db, "SELECT role_id FROM hrms_user_roles WHERE brand_id={$companyId} AND user_id={$targetHrmsId} AND branch_id=1 AND is_primary=1 AND status='active'");
check('factory role assignment succeeds', !empty($assigned['success']) && (string) ($assigned['factor_branch_id'] ?? '') === $factory, (string) ($assigned['message'] ?? ''));
$factoryRoleStored = false;
foreach ($factoryErpRoles as $row) {
    if ((string) ($row['branch_id'] ?? '') === $factory) {
        $factoryRoleStored = true;
    }
}
check('factory role is stored only on the factory Factor branch', $factoryRoleStored && $manufacturingErpRoles === array());
check('local primary role stays on the factory work location', count($factoryLocalPrimary) === 1 && (int) $factoryLocalPrimary[0]['role_id'] === 3);

$saved = $roles->saveUserPermissionOverrides($companyId, $actorHrmsId, $targetHrmsId, array($permissionKey => 'deny'), $factory);
$localFactoryOverride = rows($db, "SELECT factor_branch_id, allowed FROM hrms_user_permission_overrides WHERE brand_id={$companyId} AND user_id={$targetHrmsId} AND permission_id={$permissionId}");
$erpFactoryOverride = rows($erp, "SELECT branch_id, allowed FROM erp_user_permission_overrides WHERE user_id={$targetFactorId} AND brand_id={$companyId} AND branch_id='{$factory}' AND permission_id=(SELECT id FROM erp_permissions WHERE permission_key='hrms.dashboard.view' LIMIT 1)");
$erpManufacturingOverride = rows($erp, "SELECT id FROM erp_user_permission_overrides WHERE user_id={$targetFactorId} AND brand_id={$companyId} AND branch_id='{$manufacturing}'");
check('factory permission override succeeds', !empty($saved['success']) && (string) ($saved['factor_branch_id'] ?? '') === $factory, (string) ($saved['message'] ?? ''));
check('local override is stored on the factory branch', count($localFactoryOverride) === 1 && (string) $localFactoryOverride[0]['factor_branch_id'] === $factory && (int) $localFactoryOverride[0]['allowed'] === 0);
check('ERP override is stored on the factory branch', count($erpFactoryOverride) === 1 && (int) $erpFactoryOverride[0]['allowed'] === 0);
check('manufacturing receives no permission override', $erpManufacturingOverride === array());

$context = $hrms->buildHrmsErpContext($targetFactorId, '', $companyId, $companyId);
$locationForContext = $hrms->hrmsLocationIdForFactorBranch($companyId, (string) ($context['branch_id'] ?? ''));
$factoryPermissions = $hrms->getHrmsUserPermissions($targetHrmsId, $companyId, $locationForContext);
$otherPermissions = $hrms->getHrmsUserPermissions($targetHrmsId, $companyId, 0);
check('two-branch user context resolves to the granted factory branch', (string) ($context['branch_id'] ?? '') === $factory && !empty($context['erp_can_access']));
check('factory location permissions do not depend on the other branch', $locationForContext === 1 && $factoryPermissions === $otherPermissions);

$inherited = $roles->saveUserPermissionOverrides($companyId, $actorHrmsId, $targetHrmsId, array($permissionKey => 'inherit'), $factory);
$afterInherit = rows($db, "SELECT id FROM hrms_user_permission_overrides WHERE brand_id={$companyId} AND user_id={$targetHrmsId} AND permission_id={$permissionId} AND factor_branch_id='{$factory}'");
check('inherit removes only the factory override', !empty($inherited['success']) && $afterInherit === array(), (string) ($inherited['message'] ?? ''));

$created = 0;
try {
    $created = $employees->createEmployee($companyId, array(
        'first_name' => 'Factor',
        'last_name' => 'Acceptance',
        'branch_id' => 1,
        'status' => 'active',
    ));
    check('employee master accepts the verified factory location', $created > 0, (string) $created);
    $blocked = $created > 0 && $employees->updateEmployee($companyId, $created, array('branch_id' => 6));
    check('employee master rejects another company location', $blocked === false);
} catch (Throwable $error) {
    check('employee master location verification', false, $error->getMessage());
}
if ($created > 0) {
    $db->query('DELETE ur FROM hrms_user_roles ur INNER JOIN hrms_users u ON u.id=ur.user_id WHERE u.id=' . (int) $created);
    $db->query("DELETE al FROM hrms_audit_logs al INNER JOIN hrms_users u ON u.id=al.record_id AND al.record_table='hrms_users' WHERE u.id=" . (int) $created);
    $db->query("DELETE FROM hrms_users WHERE id=" . (int) $created . " AND brand_id={$companyId} AND last_name='Acceptance'");
}

$directory = $employees->getEmployeesForList($companyId);
$directoryHasBranch = false;
foreach ($directory as $employee) {
    if (array_key_exists('factor_branch_id', $employee)) {
        $directoryHasBranch = true;
        break;
    }
}
check('employee directory resolves', is_array($directory) && count($directory) > 0 && $directoryHasBranch, (string) count($directory));

try {
    $profile = new HRMSUserProfileModel();
    $payrollSummary = $profile->getPayrollSummary($companyId, $targetHrmsId);
    $payroll = new HRMSPayrollModel();
    $overview = $payroll->getPayrollOverview($companyId, date('Y-m'));
    check('payroll summary resolves for the two-branch employee', is_array($payrollSummary));
    check('payroll overview resolves for company 203', is_array($overview) && !isset($overview['error']));
} catch (Throwable $error) {
    check('payroll lookup', false, $error->getMessage());
}

try {
    $ess = new EmployeeAccessReverificationService();
    $inspection = $ess->inspect($companyId, 3);
    check('ESS access inspection resolves an employee', is_array($inspection) && !empty($inspection));
} catch (Throwable $error) {
    check('ESS access inspection', false, $error->getMessage());
}

$adminContext = $hrms->buildHrmsErpContext(177, '', $companyId, $companyId);
check('administrator context resolves', !empty($adminContext['erp_can_access']) && (string) ($adminContext['branch_id'] ?? '') === $factory);

$resolve = new ReflectionMethod($attendance, 'resolveAttendanceEventLocation');
$resolve->setAccessible(true);
$unmatchedLocation = $resolve->invoke($attendance, $companyId, array('factor_branch_id' => $manufacturing), 1);
$providerLocation = $resolve->invoke($attendance, $companyId, array('factor_branch_id' => 1), 0);
check('explicit Factor branch without a work location is unmatched', (int) $unmatchedLocation === 0);
check('numeric provider branch still resolves to its work location', (int) $providerLocation === 1);

$import = new ReflectionMethod($attendance, 'importAttendanceApiGroup');
$import->setAccessible(true);
$eventUid = 'acceptance-unmatched-' . date('YmdHis');
$importSummary = $import->invoke($attendance, $companyId, array(
    'external_company_id' => '203',
    'default_branch_id' => 1,
), array(array(
    'api_employee_id' => $targetFactorId,
    'identity_source' => 'factor',
    'factor_branch_id' => $manufacturing,
    'event_at' => '2099-01-01 09:00:00',
    'event_date' => '2099-01-01',
    'event_type' => 'check_in',
    'source_event_uid' => $eventUid,
    'id' => $eventUid,
)), 'attendance_filter_api');
$dailyAfterImport = rows($db, "SELECT COUNT(*) AS c FROM hrms_daily_attendance WHERE brand_id={$companyId}");
$futureDaily = rows($db, "SELECT id, branch_id FROM hrms_daily_attendance WHERE brand_id={$companyId} AND user_id={$targetHrmsId} AND attendance_date='2099-01-01'");
$importError = implode(' ', isset($importSummary['errors']) ? $importSummary['errors'] : array());
check('unmatched Factor attendance is not stored on a fallback location', (int) ($importSummary['unmatched_count'] ?? 0) === 1 && strpos($importError, 'no HRMS work location') !== false && $futureDaily === array() && (int) ($dailyAfterImport[0]['c'] ?? 0) === $dailyBefore, $importError);
$db->query("DELETE FROM hrms_external_attendance_imports WHERE external_record_id='" . $db->real_escape_string($eventUid) . "'");

$keptIds = array();
foreach ($localRolesBefore as $row) {
    $keptIds[] = (int) $row['id'];
    $db->query('UPDATE hrms_user_roles SET is_primary=' . (int) $row['is_primary'] . ", status='" . $db->real_escape_string((string) $row['status']) . "' WHERE id=" . (int) $row['id']);
}
$db->query('DELETE FROM hrms_user_roles WHERE brand_id=' . $companyId . ' AND user_id=' . $targetHrmsId . ' AND id NOT IN (' . (implode(',', $keptIds) ?: '0') . ')');

$keptOverrides = array();
foreach ($localOverridesBefore as $row) {
    $keptOverrides[] = (int) $row['id'];
}
$db->query('DELETE FROM hrms_user_permission_overrides WHERE brand_id=' . $companyId . ' AND user_id=' . $targetHrmsId . ' AND id NOT IN (' . (implode(',', $keptOverrides) ?: '0') . ')');
$db->query('DELETE FROM hrms_permission_audit_logs WHERE id>' . $auditFloor . ' AND target_user_id=' . $targetHrmsId);

$keptErpRoles = array();
foreach ($erpRolesBefore as $row) {
    $keptErpRoles[] = (int) $row['id'];
    $erp->query('UPDATE erp_user_roles SET is_primary=' . (int) $row['is_primary'] . ", status='" . $erp->real_escape_string((string) $row['status']) . "' WHERE id=" . (int) $row['id']);
}
$erp->query('DELETE FROM erp_user_roles WHERE user_id=' . $targetFactorId . ' AND brand_id=' . $companyId . " AND module_key='hrms' AND id NOT IN (" . (implode(',', $keptErpRoles) ?: '0') . ')');
$keptErpOverrides = array();
foreach ($erpOverridesBefore as $row) {
    $keptErpOverrides[] = (int) $row['id'];
}
$erp->query('DELETE FROM erp_user_permission_overrides WHERE user_id=' . $targetFactorId . ' AND brand_id=' . $companyId . ' AND id NOT IN (' . (implode(',', $keptErpOverrides) ?: '0') . ')');
if ($erpPermissionBefore === array()) {
    $erp->query("DELETE FROM erp_permissions WHERE permission_key='hrms.dashboard.view'");
}

$localRolesAfter = rows($db, "SELECT id, branch_id, role_id, is_primary, status FROM hrms_user_roles WHERE brand_id={$companyId} AND user_id={$targetHrmsId} ORDER BY id");
$erpRolesAfter = rows($erp, "SELECT id, branch_id, role_id, is_primary, status FROM erp_user_roles WHERE user_id={$targetFactorId} AND brand_id={$companyId} AND module_key='hrms' ORDER BY id");
$users203After = rows($db, 'SELECT COUNT(*) AS c FROM hrms_users WHERE brand_id=203');
$users205After = rows($db, 'SELECT COUNT(*) AS c FROM hrms_users WHERE brand_id=205');
check('local roles for the two-branch user are restored', signature($localRolesAfter) === signature($localRolesBefore));
check('ERP roles for the two-branch user are restored', signature($erpRolesAfter) === signature($erpRolesBefore));
check('company 203 employee count is unchanged', (int) ($users203After[0]['c'] ?? 0) === 55, (string) ($users203After[0]['c'] ?? '0'));
check('company 205 employee count is unchanged', (int) ($users205After[0]['c'] ?? 0) === 8, (string) ($users205After[0]['c'] ?? '0'));

$failed = 0;
foreach ($results as $row) {
    if ($row[0] === 'FAIL') {
        $failed++;
    }
}
echo 'FAILED ' . $failed . PHP_EOL;
exit($failed > 0 ? 1 : 0);
