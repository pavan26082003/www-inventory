<?php
/**
 * Positions, Seats & Assignments V1 harness.
 * Run: php tests/employees/run_positions_workforce_v1_harness.php
 */

$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\Employees\EmployeeAssignmentModel;
use App\Models\HRMS\Employees\OrganizationModel;
use App\Models\HRMS\Employees\OrgUnitModel;
use App\Models\HRMS\Employees\PositionModel;
use App\Models\HRMS\Employees\PositionSeatModel;
use App\Services\HRMS\Employees\EmployeeAssignmentService;
use App\Services\HRMS\Employees\OrganizationService;
use App\Services\HRMS\Employees\PositionService;
use App\Services\HRMS\Employees\WorkforceService;
use App\Models\HRMS\HRMSEmployeeModel;

$outDir = $root . '/writable/employee-positions-workforce-v1/harness-' . date('Ymd-His');
if (!is_dir($outDir)) {
    mkdir($outDir, 0777, true);
}

$results = array();
$pass = 0;
$fail = 0;

function pw_rec(&$results, &$pass, &$fail, $name, $ok, $detail = array())
{
    $status = $ok ? 'PASS' : 'FAIL';
    $results[] = array('name' => $name, 'status' => $status, 'detail' => $detail);
    if ($ok) {
        $pass++;
    } else {
        $fail++;
    }
    echo "[{$status}] {$name}\n";
}

$db = \Config\HRMS_Database::connect();
$brandId = 1;
$brand2 = 2;
$prefix = 'PWV1TEST-' . date('His') . '-';

$posModel = new PositionModel();
$seatModel = new PositionSeatModel();
$assignModel = new EmployeeAssignmentModel();
$posSvc = new PositionService($posModel, $seatModel);
$assignSvc = new EmployeeAssignmentService($assignModel, $posModel, $seatModel);
$wfSvc = new WorkforceService(new HRMSEmployeeModel(), null, $posSvc, $assignSvc);
$orgSvc = new OrganizationService();
$orgUnits = new OrgUnitModel();

// Ensure org unit exists for brand1
$ouList = $orgUnits->listUnits($brandId, array('status' => 'active'));
if (empty($ouList)) {
    $orgSvc->bootstrapDepartments($brandId, 1);
    $ouList = $orgUnits->listUnits($brandId, array('status' => 'active'));
}
$orgUnitId = (int) ($ouList[0]['id'] ?? 0);

// Cleanup leftovers
$leftover = $posModel->listPositions($brandId, array('q' => 'PWV1TEST-'));
$ids = array();
foreach ($posModel->listPositions($brandId, array()) as $p) {
    if (strpos((string) ($p['position_code'] ?? ''), 'PWV1TEST-') === 0) {
        $ids[] = (int) $p['id'];
    }
}
foreach ($posModel->listPositions($brand2, array()) as $p) {
    if (strpos((string) ($p['position_code'] ?? ''), 'PWV1TEST-') === 0) {
        // brand2 cleanup later
    }
}
if (!empty($ids)) {
    $assignModel->deleteByPositionIds($brandId, $ids);
    $seatModel->deleteByPositionIds($brandId, $ids);
    $posModel->deleteByCodePrefix($brandId, 'PWV1TEST-');
}
// brand2
$b2ids = array();
foreach ($posModel->listPositions($brand2, array()) as $p) {
    if (strpos((string) ($p['position_code'] ?? ''), 'PWV1TEST-') === 0) {
        $b2ids[] = (int) $p['id'];
    }
}
if (!empty($b2ids)) {
    $assignModel->deleteByPositionIds($brand2, $b2ids);
    $seatModel->deleteByPositionIds($brand2, $b2ids);
    $posModel->deleteByCodePrefix($brand2, 'PWV1TEST-');
}

pw_rec($results, $pass, $fail, 'tables_ready', $posModel->tableReady() && $seatModel->tableReady() && $assignModel->tableReady());
pw_rec($results, $pass, $fail, 'org_unit_available', $orgUnitId > 0, array('org_unit_id' => $orgUnitId));

// Create position
$create = $posSvc->createPosition($brandId, array(
    'org_unit_id' => $orgUnitId,
    'position_code' => $prefix . 'ENG',
    'position_name' => 'PWV1 Engineer',
    'approved_headcount' => 2,
    'status' => 'active',
), 1);
$positionId = (int) ($create['position_id'] ?? 0);
pw_rec($results, $pass, $fail, 'position_create', !empty($create['success']) && $positionId > 0 && (int) ($create['seats_created'] ?? 0) === 2, $create);

$details = $posSvc->getPositionDetails($brandId, $positionId);
pw_rec($results, $pass, $fail, 'position_details_counts', !empty($details['found']) && (int) ($details['position']['filled_count'] ?? -1) === 0 && (int) ($details['position']['vacant_count'] ?? -1) === 2, $details);

// Update
$upd = $posSvc->updatePosition($brandId, $positionId, array(
    'position_code' => $prefix . 'ENG',
    'position_name' => 'PWV1 Engineer Updated',
    'org_unit_id' => $orgUnitId,
), 1);
pw_rec($results, $pass, $fail, 'position_update', !empty($upd['success']) && ($posModel->getPosition($brandId, $positionId)['position_name'] ?? '') === 'PWV1 Engineer Updated', $upd);

// Reporting cycle prevention
$mgr = $posSvc->createPosition($brandId, array(
    'org_unit_id' => $orgUnitId,
    'position_code' => $prefix . 'MGR',
    'position_name' => 'PWV1 Manager',
    'approved_headcount' => 1,
    'status' => 'active',
), 1);
$mgrId = (int) ($mgr['position_id'] ?? 0);
$link = $posSvc->updatePosition($brandId, $positionId, array(
    'position_code' => $prefix . 'ENG',
    'position_name' => 'PWV1 Engineer Updated',
    'org_unit_id' => $orgUnitId,
    'reports_to_position_id' => $mgrId,
), 1);
$cycle = $posSvc->updatePosition($brandId, $mgrId, array(
    'position_code' => $prefix . 'MGR',
    'position_name' => 'PWV1 Manager',
    'org_unit_id' => $orgUnitId,
    'reports_to_position_id' => $positionId,
), 1);
$self = $posSvc->updatePosition($brandId, $mgrId, array(
    'position_code' => $prefix . 'MGR',
    'position_name' => 'PWV1 Manager',
    'org_unit_id' => $orgUnitId,
    'reports_to_position_id' => $mgrId,
), 1);
pw_rec($results, $pass, $fail, 'reporting_link_ok', !empty($link['success']), $link);
pw_rec($results, $pass, $fail, 'reporting_cycle_prevention', empty($cycle['success']), $cycle);
pw_rec($results, $pass, $fail, 'reporting_self_prevention', empty($self['success']), $self);

// Increase headcount
$inc = $posSvc->adjustApprovedHeadcount($brandId, $positionId, 3, 1, 'harness increase');
$seatCount = $seatModel->countCountableSeats($brandId, $positionId);
pw_rec($results, $pass, $fail, 'headcount_increase_creates_seats', !empty($inc['success']) && $seatCount === 3 && (int) ($inc['created'] ?? 0) === 1, array($inc, 'seatCount' => $seatCount));

// Assign employee to seat
$empId = 0;
$st = $db->prepare("SELECT id FROM hrms_users WHERE brand_id=1 AND user_type='employee' AND status='active' ORDER BY id ASC LIMIT 1");
if ($st) {
    $st->execute();
    $r = $st->get_result()->fetch_assoc();
    $st->close();
    $empId = (int) ($r['id'] ?? 0);
}
// End any existing active primary for this employee from prior bootstrap
$existing = $assignModel->findActivePrimaryForEmployee($brandId, $empId);
if (!empty($existing['id'])) {
    $assignSvc->endAssignment($brandId, (int) $existing['id'], 1, 'Harness cleanup prior assignment');
}
$seats = $seatModel->listVacantSeats($brandId, array('position_id' => $positionId));
$seatId = (int) ($seats[0]['id'] ?? 0);
$assign = $assignSvc->assignPrimary($brandId, array(
    'employee_id' => $empId,
    'position_id' => $positionId,
    'seat_id' => $seatId,
    'assignment_type' => 'hire',
    'reason' => 'Harness assign',
), 1);
pw_rec($results, $pass, $fail, 'assignment_primary', $empId > 0 && $seatId > 0 && !empty($assign['success']), $assign);

$dupEmp = $assignSvc->assignPrimary($brandId, array(
    'employee_id' => $empId,
    'position_id' => $positionId,
    'seat_id' => (int) ($seats[1]['id'] ?? 0),
    'assignment_type' => 'hire',
    'reason' => 'dup emp',
), 1);
pw_rec($results, $pass, $fail, 'double_primary_employee_rejected', empty($dupEmp['success']), $dupEmp);

$dupSeat = $assignSvc->assignPrimary($brandId, array(
    'employee_id' => $empId + 999999,
    'position_id' => $positionId,
    'seat_id' => $seatId,
    'assignment_type' => 'hire',
    'reason' => 'dup seat',
), 1);
// foreign emp may fail brand first — use second brand1 employee if available
$emp2 = 0;
$st = $db->prepare("SELECT id FROM hrms_users WHERE brand_id=1 AND user_type='employee' AND status='active' AND id<>? ORDER BY id ASC LIMIT 1");
if ($st) {
    $st->bind_param('i', $empId);
    $st->execute();
    $r = $st->get_result()->fetch_assoc();
    $st->close();
    $emp2 = (int) ($r['id'] ?? 0);
}
if ($emp2 > 0) {
    $ex2 = $assignModel->findActivePrimaryForEmployee($brandId, $emp2);
    if (!empty($ex2['id'])) {
        $assignSvc->endAssignment($brandId, (int) $ex2['id'], 1, 'Harness cleanup emp2');
    }
    $dupSeat = $assignSvc->assignPrimary($brandId, array(
        'employee_id' => $emp2,
        'position_id' => $positionId,
        'seat_id' => $seatId,
        'assignment_type' => 'hire',
        'reason' => 'dup seat',
    ), 1);
}
pw_rec($results, $pass, $fail, 'double_seat_assignment_rejected', empty($dupSeat['success']), $dupSeat);

$filled = $seatModel->countFilledSeats($brandId, $positionId);
$vac = $posSvc->getPositionDetails($brandId, $positionId);
pw_rec($results, $pass, $fail, 'filled_vacant_derivation', $filled === 1 && (int) ($vac['position']['vacant_count'] ?? -1) === 2, array('filled' => $filled, 'vacant' => $vac['position']['vacant_count'] ?? null));

// Decrease headcount while occupied — reject if would remove occupied
$decBad = $posSvc->adjustApprovedHeadcount($brandId, $positionId, 0, 1, 'harness bad decrease');
pw_rec($results, $pass, $fail, 'occupied_seat_decrease_rejected', empty($decBad['success']), $decBad);

// Safe decrease by 1 vacant
$decOk = $posSvc->adjustApprovedHeadcount($brandId, $positionId, 2, 1, 'harness safe decrease');
pw_rec($results, $pass, $fail, 'safe_decrease_abolishes_vacant', !empty($decOk['success']) && (int) ($decOk['abolished'] ?? 0) === 1, $decOk);

// Cross-brand attacks
$b2ou = $orgUnits->listUnits($brand2, array());
if (empty($b2ou)) {
    // create temp org unit brand2 via service if departments exist
    $orgSvc->bootstrapDepartments($brand2, 1);
    $b2ou = $orgUnits->listUnits($brand2, array());
}
$b2OrgId = (int) ($b2ou[0]['id'] ?? 0);
$crossOu = $posSvc->createPosition($brandId, array(
    'org_unit_id' => $b2OrgId,
    'position_code' => $prefix . 'XOU',
    'position_name' => 'Cross OU',
    'approved_headcount' => 1,
), 1);
pw_rec($results, $pass, $fail, 'cross_brand_org_unit_rejected', $b2OrgId <= 0 || empty($crossOu['success']), $crossOu);

$b2desig = 0;
$st = $db->prepare('SELECT id FROM hrms_designations WHERE brand_id=2 ORDER BY id ASC LIMIT 1');
if ($st) {
    $st->execute();
    $r = $st->get_result()->fetch_assoc();
    $st->close();
    $b2desig = (int) ($r['id'] ?? 0);
}
$crossDesig = $posSvc->createPosition($brandId, array(
    'org_unit_id' => $orgUnitId,
    'designation_id' => $b2desig,
    'position_code' => $prefix . 'XDES',
    'position_name' => 'Cross Desig',
    'approved_headcount' => 1,
), 1);
pw_rec($results, $pass, $fail, 'cross_brand_designation_rejected', $b2desig <= 0 || empty($crossDesig['success']), $crossDesig);

$b2pos = $posSvc->createPosition($brand2, array(
    'org_unit_id' => $b2OrgId,
    'position_code' => $prefix . 'B2',
    'position_name' => 'Brand2 Pos',
    'approved_headcount' => 1,
), 1);
$b2posId = (int) ($b2pos['position_id'] ?? 0);
$crossReport = $posSvc->updatePosition($brandId, $positionId, array(
    'position_code' => $prefix . 'ENG',
    'position_name' => 'PWV1 Engineer Updated',
    'org_unit_id' => $orgUnitId,
    'reports_to_position_id' => $b2posId,
), 1);
pw_rec($results, $pass, $fail, 'cross_brand_reports_to_rejected', $b2posId <= 0 || empty($crossReport['success']), $crossReport);

$b2seat = $seatModel->listSeats($brand2, array('position_id' => $b2posId));
$b2seatId = (int) ($b2seat[0]['id'] ?? 0);
$crossAssignSeat = $assignSvc->assignPrimary($brandId, array(
    'employee_id' => $empId,
    'seat_id' => $b2seatId,
    'assignment_type' => 'hire',
    'reason' => 'cross seat',
), 1);
pw_rec($results, $pass, $fail, 'cross_brand_seat_assignment_rejected', $b2seatId <= 0 || empty($crossAssignSeat['success']), $crossAssignSeat);

$b2emp = 0;
$st = $db->prepare('SELECT id FROM hrms_users WHERE brand_id=2 ORDER BY id ASC LIMIT 1');
if ($st) {
    $st->execute();
    $r = $st->get_result()->fetch_assoc();
    $st->close();
    $b2emp = (int) ($r['id'] ?? 0);
}
$vacant2 = $seatModel->listVacantSeats($brandId, array('position_id' => $positionId));
$crossAssignEmp = $assignSvc->assignPrimary($brandId, array(
    'employee_id' => $b2emp,
    'seat_id' => (int) ($vacant2[0]['id'] ?? 0),
    'assignment_type' => 'hire',
    'reason' => 'cross emp',
), 1);
pw_rec($results, $pass, $fail, 'cross_brand_employee_assignment_rejected', $b2emp <= 0 || empty($crossAssignEmp['success']), $crossAssignEmp);

$fakeBrand = $posSvc->createPosition($brandId, array(
    'brand_id' => 2,
    'org_unit_id' => $orgUnitId,
    'position_code' => $prefix . 'IGNBR',
    'position_name' => 'Ignore Brand',
    'approved_headcount' => 1,
), 1);
$fakeId = (int) ($fakeBrand['position_id'] ?? 0);
$fakeRow = $fakeId ? $posModel->getPosition($brandId, $fakeId) : array();
pw_rec($results, $pass, $fail, 'posted_brand_id_ignored', !empty($fakeBrand['success']) && (int) ($fakeRow['brand_id'] ?? 0) === 1, $fakeBrand);

// Bootstrap idempotency
$boot1 = $wfSvc->bootstrapFromLegacy($brandId, 1);
$boot2 = $wfSvc->bootstrapFromLegacy($brandId, 1);
pw_rec($results, $pass, $fail, 'bootstrap_runs', !empty($boot1['success']) && !empty($boot2['success']), array('first' => $boot1['created_positions'] ?? null, 'class1' => $boot1['classifications'] ?? null));
pw_rec($results, $pass, $fail, 'bootstrap_idempotent_positions', ((int) ($boot2['created_positions'] ?? -1) === 0), array('second_created' => $boot2['created_positions'] ?? null, 'second_skipped' => $boot2['skipped_existing_positions'] ?? null));

$review = $wfSvc->getMigrationReview($brandId);
pw_rec($results, $pass, $fail, 'migration_classification_present', !empty($review['counts']), $review['counts']);

// Vacancy list
$vacs = $posSvc->listVacancies($brandId, array());
pw_rec($results, $pass, $fail, 'vacancy_derivation_list', isset($vacs['vacancies']) && is_array($vacs['vacancies']), array('count' => count($vacs['vacancies'])));

// Legacy masters intact
$deptCount = (int) ($db->query('SELECT COUNT(*) c FROM hrms_departments')->fetch_assoc()['c'] ?? 0);
$planCount = (int) ($db->query('SELECT COUNT(*) c FROM hrms_headcount_plans')->fetch_assoc()['c'] ?? 0);
$userCols = $db->query("SHOW COLUMNS FROM hrms_users LIKE 'department_id'")->num_rows;
pw_rec($results, $pass, $fail, 'legacy_fields_intact', $deptCount > 0 && $planCount > 0 && $userCols > 0, compact('deptCount', 'planCount', 'userCols'));

$orgCount = (int) ($db->query('SELECT COUNT(*) c FROM hrms_org_units WHERE brand_id=1')->fetch_assoc()['c'] ?? 0);
pw_rec($results, $pass, $fail, 'organization_still_present', $orgCount > 0, array('org_units' => $orgCount));

// Cleanup ONLY PWV1TEST fixtures (not bootstrap production mappings)
$cleanupIds = array();
foreach ($posModel->listPositions($brandId, array()) as $p) {
    if (strpos((string) ($p['position_code'] ?? ''), 'PWV1TEST-') === 0) {
        $cleanupIds[] = (int) $p['id'];
    }
}
foreach ($posModel->listPositions($brand2, array()) as $p) {
    if (strpos((string) ($p['position_code'] ?? ''), 'PWV1TEST-') === 0) {
        $cleanupIdsB2[] = (int) $p['id'];
    }
}
$cleanupIdsB2 = isset($cleanupIdsB2) ? $cleanupIdsB2 : array();
$assignModel->deleteByPositionIds($brandId, $cleanupIds);
$seatModel->deleteByPositionIds($brandId, $cleanupIds);
$posModel->deleteByCodePrefix($brandId, 'PWV1TEST-');
$assignModel->deleteByPositionIds($brand2, $cleanupIdsB2);
$seatModel->deleteByPositionIds($brand2, $cleanupIdsB2);
$posModel->deleteByCodePrefix($brand2, 'PWV1TEST-');

$left = (int) ($db->query("SELECT COUNT(*) c FROM hrms_positions WHERE position_code LIKE 'PWV1TEST-%'")->fetch_assoc()['c'] ?? 0);
pw_rec($results, $pass, $fail, 'cleanup_test_fixtures', $left === 0, array('remaining' => $left));

$ready = $fail === 0;
$report = array(
    'started' => date('c'),
    'out_dir' => $outDir,
    'pass' => $pass,
    'fail' => $fail,
    'ready' => $ready,
    'label' => $ready ? 'POSITIONS, SEATS & ASSIGNMENTS V1 — READY' : 'NOT READY',
    'tests' => $results,
);
file_put_contents($outDir . '/harness_results.json', json_encode($report, JSON_PRETTY_PRINT));
echo "\nPASS={$pass} FAIL={$fail}\n";
echo $report['label'] . "\n";
echo "OUT={$outDir}\n";
exit($fail > 0 ? 1 : 0);
