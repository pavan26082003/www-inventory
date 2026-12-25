<?php
/** Read-only local regression checks for canonical Factor organization IDs. */
require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\HRMSAttendanceModel;
use App\Models\HRMS\HRMSEmployeeModel;
use App\Models\HRMS\HRMSPayrollModel;
use App\Models\HRMS\HRMSOrganizationModel;
use App\Services\HRMS\Recruitment\HiringRequestWorkflowService;
use App\Services\ERP\FactorBranchId;
use App\Services\Erp\ModuleEntitlementService;
use App\Services\HRMS\FactorOrganizationKey;
use Config\ERP_Database;
use Config\HRMS_Database;

$brand = 'BR26W3Z5V8AD';
$branch = 'BH26NDX76FG5';
$failures = 0;
$check = function ($label, $passed) use (&$failures) {
    echo ($passed ? 'PASS ' : 'FAIL ') . $label . PHP_EOL;
    if (!$passed) { $failures++; }
};

$check('canonical brand accepted', FactorOrganizationKey::id($brand) === $brand);
$check('numeric brand rejected', FactorOrganizationKey::id(203) === '');
$check('canonical branch accepted', FactorBranchId::normalize($branch) === $branch);
$check('numeric branch rejected', FactorBranchId::normalize(203) === '');

$hrms = HRMS_Database::connect();
$erp = ERP_Database::connect();
$branchRow = $hrms->query("SELECT id FROM factor_db2.branches WHERE id='BH26NDX76FG5' AND brand_id='BR26W3Z5V8AD' AND status='active' LIMIT 1")->fetch_assoc();
$check('Factor owns active branch', !empty($branchRow['id']));
$entitlement = (new ModuleEntitlementService())->subscriptionDetails($brand, 'HRMS', $branch);
$check('ERP entitlement retains canonical company and branch',
    ($entitlement['brand_id'] ?? '') === $brand && ($entitlement['branch_id'] ?? '') === $branch);

$employees = new HRMSEmployeeModel();
$scoped = $employees->getEmployeesForList($brand, array('branch_id' => $branch, 'limit' => 500));
$invalid = $employees->getEmployeesForList($brand, array('branch_id' => '203', 'limit' => 500));
$check('employee branch filter returns only requested branch', !empty($scoped)
    && count(array_filter($scoped, function ($row) use ($branch) {
        return FactorBranchId::normalize($row['branch_id'] ?? '') !== $branch;
    })) === 0);
$check('invalid employee branch does not widen results', count($invalid) === 0);

$attendance = new HRMSAttendanceModel();
$daily = $attendance->getDailyAttendanceData(array('brand_id' => $brand, 'branch_id' => $branch,
    'date' => '2026-09-10', 'limit' => 2));
$invalidDaily = $attendance->getDailyAttendanceData(array('brand_id' => $brand, 'branch_id' => '203',
    'date' => '2026-09-10', 'limit' => 2));
$monthly = $attendance->getMonthlyOverview(array('brand_id' => $brand, 'branch_id' => $branch,
    'month' => '2026-09-01'));
$invalidMonthly = $attendance->getMonthlyOverview(array('brand_id' => $brand, 'branch_id' => '203',
    'month' => '2026-09-01'));
$check('daily attendance canonical read', isset($daily['total']));
$check('invalid daily branch does not widen results', (int) ($invalidDaily['total'] ?? -1) === 0);
$check('monthly attendance canonical read', isset($monthly['total_staff']));
$check('invalid monthly branch does not widen results', (int) ($invalidMonthly['total_staff'] ?? -1) === 0);

$payroll = new HRMSPayrollModel();
$runs = $payroll->getPayrollRuns($brand, 5);
$check('payroll run canonical company read', is_array($runs));
$check('numeric company has no payroll run', count($payroll->getPayrollRuns('203', 5)) === 0);

$globalRole = $erp->query("SELECT id FROM erp_roles WHERE module_key='hrms' AND role_key='hrms_employee' AND brand_id IS NULL AND status='active' LIMIT 1")->fetch_assoc();
$check('ERP global employee role exists without legacy company lookup', !empty($globalRole['id']));

$mirror = $hrms->query("SELECT branch_id,factor_branch_id FROM hrms_users WHERE id=1 AND brand_id='BR26W3Z5V8AD' LIMIT 1")->fetch_assoc();
$check('verified employee branch mirror is consistent', is_array($mirror)
    && ($mirror['branch_id'] ?? '') === $branch && ($mirror['factor_branch_id'] ?? '') === $branch);
$branchMirrors = $hrms->query("SELECT COUNT(*) AS assigned, SUM(CASE WHEN factor_branch_id IS NULL OR factor_branch_id<>branch_id THEN 1 ELSE 0 END) AS mismatched
    FROM hrms_users WHERE brand_id='BR26W3Z5V8AD' AND branch_id IS NOT NULL")->fetch_assoc();
$check('assigned employee branch mirrors have no remaining mismatch', (int) ($branchMirrors['mismatched'] ?? -1) === 0);

$org = new HRMSOrganizationModel();
$belongs = new ReflectionMethod(HRMSOrganizationModel::class, 'entityBelongsToBrand');
$belongs->setAccessible(true);
$check('organization branch scope accepts Factor branch', $belongs->invoke($org, 'branches', $brand, $branch) === true);
$check('organization branch scope rejects numeric branch', $belongs->invoke($org, 'branches', $brand, 1) === false);

$hiring = new HiringRequestWorkflowService();
$hiringBranch = new ReflectionMethod(HiringRequestWorkflowService::class, 'factorBranchOrNull');
$hiringBranch->setAccessible(true);
$check('hiring request keeps Factor branch', $hiringBranch->invoke($hiring, $brand, $branch) === $branch);
$badHiringBranchRejected = false;
try { $hiringBranch->invoke($hiring, $brand, 1); }
catch (ReflectionException $e) { throw $e; }
catch (Throwable $e) { $badHiringBranchRejected = true; }
$check('hiring request rejects numeric branch', $badHiringBranchRejected);

$scopeRows = $hrms->query("SELECT id, assignment_scope_json FROM hrms_appraisal_cycles WHERE brand_id='BR26W3Z5V8AD'")->fetch_all(MYSQLI_ASSOC);
$scopeIdsCanonical = true;
foreach ($scopeRows as $scopeRow) {
    $scope = json_decode((string) ($scopeRow['assignment_scope_json'] ?? ''), true);
    foreach ((array) ($scope['branch_ids'] ?? array()) as $scopeBranch) {
        if (FactorBranchId::normalize($scopeBranch) !== $scopeBranch) { $scopeIdsCanonical = false; }
    }
}
$check('appraisal cycle branch scopes are canonical', $scopeIdsCanonical);

$counts = $hrms->query("SELECT (SELECT COUNT(*) FROM hrms_users WHERE brand_id='BR26W3Z5V8AD' AND user_type='employee') employees,
    (SELECT COUNT(*) FROM hrms_daily_attendance WHERE brand_id='BR26W3Z5V8AD') daily_rows,
    (SELECT COUNT(*) FROM hrms_payroll_runs WHERE brand_id='BR26W3Z5V8AD') payroll_runs")->fetch_assoc();
echo 'DATA ' . json_encode($counts) . PHP_EOL;
exit($failures > 0 ? 1 : 0);
