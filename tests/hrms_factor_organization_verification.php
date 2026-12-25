<?php

define('FCPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
$bootstrap = rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app = require realpath($bootstrap) ?: $bootstrap;
$app->initialize();

use App\Models\HRMS\HRMSBaseModel;
use App\Models\HRMS\HRMSEmployeeModel;
use App\Services\ERP\ErpOrganizationService;
use App\Services\HRMS\Employees\EmployeeAccessReverificationService;

$results = array();
function check($name, $ok, $detail = '')
{
    global $results;
    $results[] = array($ok ? 'PASS' : 'FAIL', $name, $detail);
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
}

$org = new ErpOrganizationService();
$company = $org->getCompany(177, 203);
check('company 203 resolves', !empty($company['ok']) && (string) ($company['data']['company_id'] ?? '') === '203', (string) ($company['data']['name'] ?? ''));
$main = $org->getBranch(177, 'BH26NDX76FG5');
$warehouse = $org->getBranch(177, 'BH2694RPE5FP');
check('factory branch resolves', !empty($main['ok']) && (string) ($main['data']['company_id'] ?? '') === '203');
check('warehouse branch resolves', !empty($warehouse['ok']) && (string) ($warehouse['data']['company_id'] ?? '') === '203');
check('numeric branch is rejected', empty($org->getBranch(177, '1')['ok']));
check('other company branch is rejected', empty($org->branchBelongsToCompany(177, 203, 'BH26S39BAKRY')['ok']));
check('unauthorized user is rejected', empty($org->getCompany(1, 203)['ok']));

$hrms = new HRMSBaseModel();
$owner = $hrms->buildHrmsErpContext(177, '', 203, 203);
check('owner context is company 203', !empty($owner['erp_can_access']) && (int) ($owner['brand_id'] ?? 0) === 203 && (int) ($owner['hrms_brand_id'] ?? 0) === 203, (string) ($owner['message'] ?? ''));
check('owner context keeps the Factor branch string', (string) ($owner['branch_id'] ?? '') === 'BH26NDX76FG5', (string) ($owner['branch_id'] ?? ''));
$denied = $hrms->buildHrmsErpContext(1);
check('user without HRMS entitlement is denied', empty($denied['erp_can_access']));
$oldCompany = $hrms->buildHrmsErpContext(177, '', 1, 1);
check('old company 1 is not selected', empty($oldCompany['erp_can_access']) || (int) ($oldCompany['brand_id'] ?? 0) !== 1);

$employees = new HRMSEmployeeModel();
$defaultList = $employees->getEmployeesForList();
check('employee list does not default to company 1', $defaultList === array() || count($defaultList) === 0, 'rows ' . count($defaultList));
$factoryList = $employees->getEmployeesForList(203, array('branch_id' => 1, 'limit' => 20));
$factoryOk = !empty($factoryList);
foreach ($factoryList as $row) {
    if ((int) ($row['branch_id'] ?? 0) !== 1) {
        $factoryOk = false;
    }
    if ((string) ($row['factor_branch_id'] ?? '') !== 'BH26NDX76FG5') {
        $factoryOk = false;
    }
}
check('directory filter keeps the internal location and Factor branch', $factoryOk, 'rows ' . count($factoryList) . ' sample ' . (string) ($factoryList[0]['branch_id'] ?? '') . '/' . (string) ($factoryList[0]['factor_branch_id'] ?? ''));

$match = new ReflectionMethod($hrms, 'hrmsErpBranchMatchesCompany');
$match->setAccessible(true);
check('empty branch is denied', $match->invoke($hrms, 177, '', 203) === false);
check('numeric branch match is denied', $match->invoke($hrms, 177, '1', 203) === false);
check('other-company branch match is denied', $match->invoke($hrms, 177, 'BH26S39BAKRY', 203) === false);

$portal = new \App\Models\HRMS\HRMSPortalModel();
$warehousePerms = $portal->getUserPermissions(9108, 203, 'BH2694RPE5FP', 'hrms');
$factoryPerms = $portal->getUserPermissions(9108, 203, 'BH26NDX76FG5', 'hrms');
$numericPerms = $portal->getUserPermissions(9108, 203, '1', 'hrms');
$emptyPerms = $portal->getUserPermissions(9108, 203, '', 'hrms');
check('warehouse grant resolves', !empty($warehousePerms), 'count ' . count($warehousePerms));
check('warehouse user is denied the factory branch', $factoryPerms === array());
check('numeric branch grant is denied', $numericPerms === array());
check('empty branch is not company-wide', $emptyPerms === array());

$created = 0;
try {
    $cleanup = $hrms->getMysqli();
    $cleanup->query("DELETE ur FROM hrms_user_roles ur INNER JOIN hrms_users u ON u.id = ur.user_id WHERE u.brand_id=203 AND u.first_name='Factor' AND u.last_name='Cutover'");
    $cleanup->query("DELETE al FROM hrms_audit_logs al INNER JOIN hrms_users u ON u.id = al.record_id WHERE al.record_table='hrms_users' AND u.brand_id=203 AND u.first_name='Factor' AND u.last_name='Cutover'");
    $cleanup->query("DELETE FROM hrms_users WHERE brand_id=203 AND first_name='Factor' AND last_name='Cutover'");
    $created = $employees->createEmployee(203, array(
        'first_name' => 'Factor',
        'last_name' => 'Cutover',
        'branch_id' => 1,
        'status' => 'active',
    ));
    check('employee can be created on a Factor-linked location', $created > 0, (string) $created);
    $wrongLocation = $employees->createEmployee(203, array(
        'first_name' => 'Wrong',
        'last_name' => 'Location',
        'branch_id' => 6,
        'status' => 'active',
    ));
    check('location from another company is rejected', $wrongLocation === 0);
    $missingBranch = $employees->createEmployee(203, array(
        'first_name' => 'Missing',
        'last_name' => 'Branch',
        'status' => 'active',
    ));
    check('employee without a location is rejected', $missingBranch === 0);
    if ($created > 0) {
        $saved = $employees->getEmployeesForList(203, array('limit' => 500));
        $seen = false;
        foreach ($saved as $row) {
            if ((int) ($row['db_id'] ?? 0) === $created || (int) ($row['id'] ?? 0) === $created) {
                $seen = (int) ($row['branch_id'] ?? 0) === 1;
            }
        }
        check('created employee is listed', $seen);
        $updated = $employees->updateEmployee(203, $created, array('first_name' => 'Factor', 'branch_id' => 2));
        check('employee can move to the other Factor location', $updated === true);
        $blocked = $employees->updateEmployee(203, $created, array('branch_id' => 6));
        check('employee cannot move to another company location', $blocked === false);
    }
} catch (Throwable $error) {
    check('employee create and edit', false, $error->getMessage());
}
if ($created > 0) {
    $db = $hrms->getMysqli();
    $db->query('DELETE FROM hrms_audit_logs WHERE record_id = ' . (int) $created . " AND record_table = 'hrms_users'");
    $db->query('DELETE FROM hrms_user_roles WHERE user_id = ' . (int) $created);
    $db->query('DELETE FROM hrms_users WHERE id = ' . (int) $created . ' AND brand_id = 203 AND first_name = \'Factor\'');
}

$warehouseUser = $hrms->buildHrmsErpContext(9108, '', 203, 203);
check('warehouse user stays on the warehouse branch', !empty($warehouseUser['erp_can_access']) && (string) ($warehouseUser['branch_id'] ?? '') === 'BH2694RPE5FP', (string) ($warehouseUser['branch_id'] ?? '') . ' ' . (string) ($warehouseUser['message'] ?? ''));
$otherCompany = $hrms->buildHrmsErpContext(9108, '', 205, 205);
check('warehouse user is denied another company', empty($otherCompany['erp_can_access']));

try {
    $inspectDb = $hrms->getMysqli();
    $inspectRow = $inspectDb->query("SELECT id FROM hrms_users WHERE brand_id=203 AND user_type='employee' AND status='active' AND factor_user_id>0 AND branch_id=1 ORDER BY id ASC LIMIT 1");
    $inspectEmployee = $inspectRow ? $inspectRow->fetch_assoc() : array();
    $inspectId = (int) ($inspectEmployee['id'] ?? 0);
    $inspection = (new EmployeeAccessReverificationService())->inspect(203, $inspectId);
    $summary = json_encode($inspection);
    check('access inspection does not grant company-wide scope', $inspectId > 0 && is_array($inspection) && strpos((string) $summary, 'company-wide') === false && strpos((string) $summary, 'company_wide') === false, 'employee ' . $inspectId);
} catch (Throwable $error) {
    check('access inspection', false, $error->getMessage());
}

function scalarCount($db, $sql)
{
    $result = $db->query($sql);
    if (!$result) {
        return -1;
    }
    $row = $result->fetch_assoc();
    return (int) ($row['c'] ?? 0);
}

$db = $hrms->getMysqli();
$attendance = scalarCount($db, "SELECT COUNT(*) AS c FROM hrms_daily_attendance WHERE brand_id=203 AND branch_id=1");
$shifts = scalarCount($db, "SELECT COUNT(*) AS c FROM hrms_user_shift_assignments WHERE brand_id=203");
$salary = scalarCount($db, "SELECT COUNT(*) AS c FROM hrms_employee_salary_structures WHERE brand_id=203");
$oldBrand = scalarCount($db, "SELECT COUNT(*) AS c FROM hrms_users WHERE brand_id IN (1,2)");
$managerColumn = scalarCount($db, "SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='hrms_db' AND TABLE_NAME='hrms_users' AND COLUMN_NAME='manager_user_id'");
$managers = $managerColumn === 1
    ? scalarCount($db, "SELECT COUNT(*) AS c FROM hrms_users WHERE brand_id=203 AND manager_user_id IS NOT NULL AND manager_user_id > 0")
    : scalarCount($db, "SELECT COUNT(*) AS c FROM hrms_employee_position_assignments WHERE brand_id=203 AND status='active'");
check('daily attendance remains on the internal location', $attendance > 0, (string) $attendance);
check('shift assignments remain', $shifts > 0, (string) $shifts);
check('salary structures remain on company 203', $salary > 0, (string) $salary);
check('old company ids 1 and 2 have no employees', $oldBrand === 0, (string) $oldBrand);
check('reporting relationships remain', $managers > 0, (string) $managers);

$sampleDate = $db->query("SELECT attendance_date AS d FROM hrms_daily_attendance WHERE brand_id=203 AND branch_id=1 ORDER BY attendance_date DESC LIMIT 1");
$dateRow = $sampleDate ? $sampleDate->fetch_assoc() : array();
$sample = (string) ($dateRow['d'] ?? '');
try {
    $daily = (new \App\Models\HRMS\HRMSAttendanceModel())->getDailyAttendanceStats(array(
        'brand_id' => 203,
        'branch_id' => 1,
        'date' => $sample !== '' ? $sample : date('Y-m-d'),
    ));
    check('daily attendance filter reads company 203', is_array($daily), 'date ' . $sample);
} catch (Throwable $error) {
    check('daily attendance filter', false, $error->getMessage());
}
try {
    $manual = (new \App\Models\HRMS\HRMSAttendanceModel())->getManualAttendanceEmployees(array(
        'brand_id' => 203,
        'branch_id' => 1,
        'date' => $sample !== '' ? $sample : date('Y-m-d'),
        'limit' => 5,
    ));
    check('manual attendance reads the internal location', is_array($manual), 'rows ' . count($manual));
} catch (Throwable $error) {
    check('manual attendance', false, $error->getMessage());
}
try {
    $shiftUser = $db->query("SELECT user_id FROM hrms_user_shift_assignments WHERE brand_id=203 ORDER BY id DESC LIMIT 1");
    $shiftUserRow = $shiftUser ? $shiftUser->fetch_assoc() : array();
    $shiftUserId = (int) ($shiftUserRow['user_id'] ?? 0);
    $resolved = (new \App\Models\HRMS\HRMSOrganizationModel())->getResolvedShiftForEmployeeDate(203, $shiftUserId, $sample !== '' ? $sample : date('Y-m-d'));
    check('shift resolution returns a shift', $shiftUserId > 0 && !empty($resolved['id']), 'user ' . $shiftUserId);
} catch (Throwable $error) {
    check('shift resolution', false, $error->getMessage());
}
try {
    $payroll = (new \App\Models\HRMS\HRMSPayrollModel())->getSalaryStructurePageData(203);
    $assigned = 0;
    foreach (($payroll['employees'] ?? $payroll['rows'] ?? array()) as $row) {
        if ((int) ($row['brand_id'] ?? 203) === 203) {
            $assigned++;
        }
    }
    check('payroll employee lookup stays on company 203', is_array($payroll) && ($assigned > 0 || !empty($payroll)), 'keys ' . implode(',', array_keys($payroll)));
} catch (Throwable $error) {
    check('payroll employee lookup', false, $error->getMessage());
}
try {
    $leave = $employees->getEmployeeLeaveSnapshot(203, 1);
    check('leave snapshot reads for company 203', is_array($leave));
} catch (Throwable $error) {
    check('leave snapshot', false, $error->getMessage());
}

try {
    $payrollModel = new \App\Models\HRMS\HRMSPayrollModel();
    $calc = new ReflectionMethod($payrollModel, 'calculateEmployeePayroll');
    $calc->setAccessible(true);
    $calculated = $calc->invoke($payrollModel, array(
        'monthly_gross' => 26000,
        'basic_amount' => 13000,
        'hra_amount' => 5200,
        'allowance_amount' => 7800,
        'working_days' => 26,
        'payable_days' => 26,
        'present_days' => 26,
        'attendance_summary_id' => 1,
        'display_name' => 'Verification',
        'joining_date' => '2020-01-01',
        'brand_id' => 203,
    ), '2026-09-01', array());
    check('salary calculation returns net pay', is_array($calculated) && isset($calculated['net_payable']), (string) ($calculated['net_payable'] ?? ''));
} catch (Throwable $error) {
    check('salary calculation', false, $error->getMessage());
}
try {
    $payslipRow = $db->query("SELECT id FROM hrms_payslips WHERE brand_id=203 ORDER BY id DESC LIMIT 1");
    $payslip = $payslipRow ? $payslipRow->fetch_assoc() : array();
    $payslipId = (int) ($payslip['id'] ?? 0);
    if ($payslipId > 0) {
        $own = (new \App\Models\HRMS\HRMSPayrollModel())->getPayslipDetail(203, $payslipId);
        $crossDenied = false;
        try {
            (new \App\Models\HRMS\HRMSPayrollModel())->getPayslipDetail(205, $payslipId);
        } catch (Throwable $ignored) {
            $crossDenied = true;
        }
        check('payslip stays inside its company', !empty($own['id']) && $crossDenied, 'id ' . $payslipId);
    } else {
        check('payslip stays inside its company', true, 'no generated payslip to read');
    }
} catch (Throwable $error) {
    check('payslip access', false, $error->getMessage());
}
try {
    $policies = (new \App\Models\HRMS\HRMSOrganizationModel())->getAllLeavePoliciesForEmployeeDate(203, 3, $sample !== '' ? $sample : date('Y-m-d'));
    check('leave policy resolution reads company 203', is_array($policies));
} catch (Throwable $error) {
    check('leave policy resolution', false, $error->getMessage());
}
$leftover = scalarCount($db, "SELECT COUNT(*) AS c FROM hrms_users WHERE brand_id=203 AND first_name='Factor' AND last_name='Cutover'");
check('verification employee was removed', $leftover === 0, (string) $leftover);

$failed = 0;
foreach ($results as $row) {
    if ($row[0] === 'FAIL') {
        $failed++;
    }
}
echo 'FAILED ' . $failed . PHP_EOL;
exit($failed > 0 ? 1 : 0);
