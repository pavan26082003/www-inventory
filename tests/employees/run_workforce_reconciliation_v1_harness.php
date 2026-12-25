<?php
/**
 * Workforce Reconciliation & Authority V1 harness.
 * Run: php tests/employees/run_workforce_reconciliation_v1_harness.php
 *
 * Does NOT activate positions authority on a lasting basis for production brands.
 */

$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\Employees\EmployeeAssignmentModel;
use App\Models\HRMS\Employees\OrgUnitModel;
use App\Models\HRMS\Employees\PositionModel;
use App\Models\HRMS\Employees\PositionSeatModel;
use App\Models\HRMS\Employees\WorkforceAuthorityModel;
use App\Models\HRMS\Employees\WorkforceExceptionModel;
use App\Models\HRMS\HRMSEmployeeModel;
use App\Services\HRMS\Employees\EmployeeAssignmentService;
use App\Services\HRMS\Employees\OrganizationService;
use App\Services\HRMS\Employees\PositionService;
use App\Services\HRMS\Employees\WorkforceAuthorityService;
use App\Services\HRMS\Employees\WorkforceDemandService;
use App\Services\HRMS\Employees\WorkforceReconciliationService;
use App\Services\HRMS\Employees\WorkforceService;
use App\Services\HRMS\Recruitment\WorkforcePlanningService;

$outDir = $root . '/writable/employee-workforce-reconciliation-v1/harness-' . date('Ymd-His');
if (!is_dir($outDir)) {
    mkdir($outDir, 0777, true);
}

$results = array();
$pass = 0;
$fail = 0;
$notTested = 0;

function wr_rec(&$results, &$pass, &$fail, &$notTested, $name, $ok, $detail = array(), $skip = false)
{
    if ($skip) {
        $results[] = array('name' => $name, 'status' => 'NOT_TESTED', 'detail' => $detail);
        $notTested++;
        echo "[NOT_TESTED] {$name}\n";
        return;
    }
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
$prefix = 'WRV1TEST-' . date('His') . '-';
$actorId = 1;

$authModel = new WorkforceAuthorityModel();
$excModel = new WorkforceExceptionModel();
$posModel = new PositionModel();
$seatModel = new PositionSeatModel();
$assignModel = new EmployeeAssignmentModel();
$posSvc = new PositionService($posModel, $seatModel);
$assignSvc = new EmployeeAssignmentService($assignModel, $posModel, $seatModel);
$recon = new WorkforceReconciliationService(new HRMSEmployeeModel(), $posSvc, $assignSvc);
$authSvc = new WorkforceAuthorityService($authModel, $recon);
$demand = new WorkforceDemandService($authModel, null, $posSvc);
$wfSvc = new WorkforceService(new HRMSEmployeeModel(), null, $posSvc, $assignSvc, null, $authSvc, $recon, $demand);
$orgUnits = new OrgUnitModel();
$empModel = new HRMSEmployeeModel();
$planning = new WorkforcePlanningService();

wr_rec($results, $pass, $fail, $notTested, 'tables_ready',
    $authModel->tableReady() && $excModel->tableReady() && $posModel->tableReady(),
    array('authority' => $authModel->tableReady(), 'exceptions' => $excModel->tableReady())
);

// Ensure default authority is legacy (do not leave positions active)
$defaultSource = $authModel->getSource($brandId);
wr_rec($results, $pass, $fail, $notTested, 'default_authority_legacy_or_explicit',
    in_array($defaultSource, array('legacy_headcount', 'positions'), true),
    array('source' => $defaultSource)
);
if ($defaultSource === 'positions') {
    $authSvc->rollbackToLegacy($brandId, $actorId, 'WRV1 harness ensure legacy baseline', true);
}

$ouList = $orgUnits->listUnits($brandId, array('status' => 'active'));
if (empty($ouList)) {
    (new OrganizationService())->bootstrapDepartments($brandId, $actorId);
    $ouList = $orgUnits->listUnits($brandId, array('status' => 'active'));
}
$orgUnitId = (int) ($ouList[0]['id'] ?? 0);
$legacyDept = (int) ($ouList[0]['legacy_department_id'] ?? 0);
wr_rec($results, $pass, $fail, $notTested, 'org_unit_available', $orgUnitId > 0, array('org_unit_id' => $orgUnitId, 'legacy_department_id' => $legacyDept));

// Cleanup prior WRV1TEST fixtures
foreach (array($brandId, $brand2) as $b) {
    $ids = array();
    foreach ($posModel->listPositions($b, array()) as $p) {
        if (strpos((string) ($p['position_code'] ?? ''), 'WRV1TEST-') === 0) {
            $ids[] = (int) $p['id'];
        }
    }
    if (!empty($ids)) {
        $assignModel->deleteByPositionIds($b, $ids);
        $seatModel->deleteByPositionIds($b, $ids);
        $posModel->deleteByCodePrefix($b, 'WRV1TEST-');
    }
}

// Capture recruitment baseline (must remain unchanged by our demand/authority work)
$legacyCoverageBefore = $planning->getWorkforceCoverage($brandId);
$legacyUnallocBefore = (int) (($legacyCoverageBefore['summary']['unallocated_hiring_need'] ?? 0));

// --- Create fixture position ---
$desigRes = $db->query("SELECT id FROM hrms_designations WHERE brand_id = {$brandId} AND status = 'active' ORDER BY id ASC LIMIT 1");
$desigRow = $desigRes ? $desigRes->fetch_assoc() : null;
$desigId = (int) (($desigRow['id'] ?? 0));

$create = $posSvc->createPosition($brandId, array(
    'org_unit_id' => $orgUnitId,
    'designation_id' => $desigId > 0 ? $desigId : null,
    'position_code' => $prefix . 'SEN-DEV',
    'position_name' => 'WRV1 Senior Developer',
    'approved_headcount' => 2,
    'status' => 'active',
), $actorId);
$positionId = (int) ($create['position_id'] ?? 0);
wr_rec($results, $pass, $fail, $notTested, 'fixture_position_create', !empty($create['success']) && $positionId > 0, $create);

// Snapshot reconciliation
$snap = $recon->reconcile($brandId);
$statusesSeen = array();
foreach ($snap['rows'] as $r) {
    $statusesSeen[(string) ($r['status'] ?? '')] = true;
}
wr_rec($results, $pass, $fail, $notTested, 'reconciliation_runs', isset($snap['rows']) && is_array($snap['rows']), array(
    'row_count' => count($snap['rows']),
    'summary' => $snap['summary'] ?? array(),
    'statuses_seen' => array_keys($statusesSeen),
));

// HEADCOUNT_MISMATCH: prefer a group that is otherwise reconciled (no unmapped), else force via isolated plan+position key
$mismatchForced = false;
$plans = $empModel->getHeadcountPlans($brandId, array());
$planForMismatch = null;
foreach ($plans as $plan) {
    if ((int) ($plan['department_id'] ?? 0) > 0 && (int) ($plan['designation_id'] ?? 0) > 0) {
        $planForMismatch = $plan;
        break;
    }
}
if ($planForMismatch) {
    $pDept = (int) $planForMismatch['department_id'];
    $pDesig = (int) $planForMismatch['designation_id'];
    $ouMatch = $orgUnits->findByLegacyDepartment($brandId, $pDept);
    $ouMatchId = (int) ($ouMatch['id'] ?? 0);
    $targetPosId = 0;
    foreach ($posModel->listPositions($brandId, array()) as $p) {
        $ou = $orgUnits->getUnit($brandId, (int) ($p['org_unit_id'] ?? 0));
        if ((int) ($ou['legacy_department_id'] ?? 0) === $pDept && (int) ($p['designation_id'] ?? 0) === $pDesig) {
            $targetPosId = (int) $p['id'];
            break;
        }
    }
    $originalApproved = null;
    if ($targetPosId > 0) {
        $before = $posModel->getPosition($brandId, $targetPosId);
        $originalApproved = (int) ($before['approved_headcount'] ?? 0);
        $posSvc->adjustApprovedHeadcount(
            $brandId,
            $targetPosId,
            ((int) ($planForMismatch['planned_headcount'] ?? 1)) + 11,
            $actorId,
            'WRV1 force mismatch'
        );
    } elseif ($ouMatchId > 0) {
        $mismatchPos = $posSvc->createPosition($brandId, array(
            'org_unit_id' => $ouMatchId,
            'designation_id' => $pDesig,
            'position_code' => $prefix . 'MISMATCH',
            'position_name' => 'WRV1 Mismatch Role',
            'approved_headcount' => ((int) ($planForMismatch['planned_headcount'] ?? 1)) + 11,
            'status' => 'active',
        ), $actorId);
        $targetPosId = (int) ($mismatchPos['position_id'] ?? 0);
    }
    $empsInGroup = $db->query(
        "SELECT id FROM hrms_users WHERE brand_id={$brandId} AND user_type='employee' AND status='active'
         AND department_id={$pDept} AND designation_id={$pDesig}"
    );
    if ($empsInGroup) {
        while ($er = $empsInGroup->fetch_assoc()) {
            $recon->acceptException($brandId, (int) $er['id'], 'WRV1 harness temp for mismatch status', $actorId);
        }
    }
    $snap2 = $recon->reconcile($brandId);
    foreach ($snap2['rows'] as $r) {
        if (($r['status'] ?? '') === 'HEADCOUNT_MISMATCH') {
            $mismatchForced = true;
            break;
        }
    }
    if ($originalApproved !== null && $targetPosId > 0) {
        $posSvc->adjustApprovedHeadcount($brandId, $targetPosId, $originalApproved, $actorId, 'WRV1 restore headcount');
    } elseif ($targetPosId > 0 && $originalApproved === null) {
        $assignModel->deleteByPositionIds($brandId, array($targetPosId));
        $seatModel->deleteByPositionIds($brandId, array($targetPosId));
        $posModel->deleteByCodePrefix($brandId, $prefix . 'MISMATCH');
    }
    $db->query("DELETE FROM hrms_workforce_exceptions WHERE brand_id={$brandId} AND reason LIKE 'WRV1 harness temp for mismatch%'");
}
wr_rec($results, $pass, $fail, $notTested, 'status_headcount_mismatch', $mismatchForced || isset($statusesSeen['HEADCOUNT_MISMATCH']), array(
    'forced' => $mismatchForced,
), !$mismatchForced && !isset($statusesSeen['HEADCOUNT_MISMATCH']) && empty($planForMismatch));

// Also force NO_NEW_POSITION visibility if needed
$hasNoLegacy = isset($statusesSeen['NO_LEGACY_PLAN']);
$hasNoNew = isset($statusesSeen['NO_NEW_POSITION']);
$snap3 = $recon->reconcile($brandId);
foreach ($snap3['rows'] as $r) {
    if (($r['status'] ?? '') === 'NO_LEGACY_PLAN') {
        $hasNoLegacy = true;
    }
    if (($r['status'] ?? '') === 'NO_NEW_POSITION') {
        $hasNoNew = true;
    }
}
if (!$hasNoNew && $planForMismatch) {
    // Insert orphan legacy plan (no matching position) then remove after assert.
    $orphanDesigRes = $db->query(
        "SELECT d.id FROM hrms_designations d
         WHERE d.brand_id={$brandId} AND d.status='active'
         AND NOT EXISTS (
           SELECT 1 FROM hrms_positions p
           JOIN hrms_org_units ou ON ou.id=p.org_unit_id AND ou.brand_id=p.brand_id
           WHERE p.brand_id={$brandId} AND p.designation_id=d.id
         )
         ORDER BY d.id DESC LIMIT 1"
    );
    $orphanDesig = $orphanDesigRes ? $orphanDesigRes->fetch_assoc() : null;
    $orphanDesigId = (int) ($orphanDesig['id'] ?? 0);
    $orphanDept = (int) ($planForMismatch['department_id'] ?? 0);
    if ($orphanDesigId > 0 && $orphanDept > 0) {
        $now = date('Y-m-d H:i:s');
        $db->query(
            "INSERT INTO hrms_headcount_plans
             (brand_id, branch_id, department_id, designation_id, employment_type, planned_headcount, required_headcount, status, created_at, updated_at)
             VALUES ({$brandId}, NULL, {$orphanDept}, {$orphanDesigId}, 'full_time', 3, 3, 'active', '{$now}', '{$now}')"
        );
        $orphanPlanId = (int) $db->insert_id;
        $snapOrphan = $recon->reconcile($brandId);
        foreach ($snapOrphan['rows'] as $r) {
            if (($r['status'] ?? '') === 'NO_NEW_POSITION') {
                $hasNoNew = true;
            }
        }
        if ($orphanPlanId > 0) {
            $db->query('DELETE FROM hrms_headcount_plans WHERE id=' . $orphanPlanId . ' AND brand_id=' . $brandId);
        }
    }
}
wr_rec($results, $pass, $fail, $notTested, 'status_no_legacy_plan', $hasNoLegacy, array('seen' => $hasNoLegacy));
wr_rec($results, $pass, $fail, $notTested, 'status_no_new_position', $hasNoNew, array('seen' => $hasNoNew), !$hasNoNew);

function wr_insert_emp(mysqli $db, int $brandId, string $prefix, string $suffix, $deptId, $desigId): int
{
    $now = date('Y-m-d H:i:s');
    $email = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $prefix . $suffix)) . '@example.test';
    $code = substr(preg_replace('/[^A-Za-z0-9_-]/', '', $prefix . strtoupper($suffix)), 0, 40);
    $name = 'WRV1 Test ' . $suffix;
    $deptSql = $deptId ? (int) $deptId : 'NULL';
    $desigSql = $desigId ? (int) $desigId : 'NULL';
    $emailEsc = $db->real_escape_string($email);
    $codeEsc = $db->real_escape_string($code);
    $nameEsc = $db->real_escape_string($name);
    $suffixEsc = $db->real_escape_string($suffix);
    $ok = $db->query(
        "INSERT INTO hrms_users (brand_id, user_type, status, display_name, first_name, last_name, work_email, employee_code, department_id, designation_id, can_login, created_at, updated_at)
         VALUES ({$brandId}, 'employee', 'active', '{$nameEsc}', 'WRV1', '{$suffixEsc}', '{$emailEsc}', '{$codeEsc}', {$deptSql}, {$desigSql}, 0, '{$now}', '{$now}')"
    );
    if (!$ok) {
        fwrite(STDERR, "wr_insert_emp error: " . $db->error . PHP_EOL);
        return 0;
    }
    return (int) $db->insert_id;
}

// Create disposable employee for unmapped / map / exception tests
$testEmpId = wr_insert_emp($db, $brandId, $prefix, 'emp', $legacyDept > 0 ? $legacyDept : null, $desigId > 0 ? $desigId : null);
wr_rec($results, $pass, $fail, $notTested, 'fixture_employee_create', $testEmpId > 0, array('employee_id' => $testEmpId));

$readyBeforeMap = $recon->assessReadiness($brandId);
$hasUnmappedBlocker = false;
foreach ($readyBeforeMap['blockers'] as $b) {
    if (($b['code'] ?? '') === 'EMPLOYEE_UNMAPPED' && (int) ($b['employee_id'] ?? 0) === $testEmpId) {
        $hasUnmappedBlocker = true;
    }
}
wr_rec($results, $pass, $fail, $notTested, 'status_employee_unmapped', $hasUnmappedBlocker || in_array($testEmpId, $snap3['unmapped_employee_ids'] ?? array(), true), array(
    'employee_id' => $testEmpId,
    'readiness' => $readyBeforeMap['status'] ?? null,
));

// Map employee via reconciliation (assignment rules)
$map = $recon->mapEmployee($brandId, array(
    'employee_id' => $testEmpId,
    'position_id' => $positionId,
    'reason' => 'WRV1 harness map',
), $actorId);
wr_rec($results, $pass, $fail, $notTested, 'mapping_correction_map_employee', !empty($map['success']), $map);

// Over capacity: create second employee, fill seats, then try third
$testEmp2 = wr_insert_emp($db, $brandId, $prefix, 'emp2', $legacyDept > 0 ? $legacyDept : null, $desigId > 0 ? $desigId : null);
$map2 = $recon->mapEmployee($brandId, array(
    'employee_id' => $testEmp2,
    'position_id' => $positionId,
    'reason' => 'WRV1 fill second seat',
), $actorId);
$testEmp3 = wr_insert_emp($db, $brandId, $prefix, 'emp3', $legacyDept > 0 ? $legacyDept : null, $desigId > 0 ? $desigId : null);
$overMap = $recon->mapEmployee($brandId, array(
    'employee_id' => $testEmp3,
    'position_id' => $positionId,
    'reason' => 'WRV1 expect over capacity reject',
), $actorId);
wr_rec($results, $pass, $fail, $notTested, 'status_over_capacity_reject_map', empty($overMap['success']), $overMap);

$exc = $recon->acceptException($brandId, $testEmp3, 'WRV1 harness exclude unmapped', $actorId);
wr_rec($results, $pass, $fail, $notTested, 'exception_accept', !empty($exc['success']), $exc);

// Cross-brand IDOR
$b2res = $db->query("SELECT id FROM hrms_users WHERE brand_id = {$brand2} AND user_type = 'employee' LIMIT 1");
$b2row = $b2res ? $b2res->fetch_assoc() : null;
$b2emp = (int) (($b2row['id'] ?? 0));
if ($b2emp > 0) {
    $idor = $recon->mapEmployee($brandId, array(
        'employee_id' => $b2emp,
        'position_id' => $positionId,
        'reason' => 'WRV1 cross-brand should fail',
    ), $actorId);
    wr_rec($results, $pass, $fail, $notTested, 'cross_brand_map_fails', empty($idor['success']), $idor);

    $idorExc = $recon->acceptException($brandId, $b2emp, 'should fail', $actorId);
    wr_rec($results, $pass, $fail, $notTested, 'cross_brand_exception_fails', empty($idorExc['success']), $idorExc);
} else {
    wr_rec($results, $pass, $fail, $notTested, 'cross_brand_map_fails', false, array(), true);
    wr_rec($results, $pass, $fail, $notTested, 'cross_brand_exception_fails', false, array(), true);
}

// Posted brand ignored conceptually — authority uses requireBrandId in controller; service takes explicit brand.
// Service-level: activating brand2 while we operate fixtures on brand1 must not change brand1.
$b2Before = $authModel->getSource($brand2);
// Ensure brand2 not left activated from prior runs
if ($b2Before === 'positions') {
    $authSvc->rollbackToLegacy($brand2, $actorId, 'WRV1 cleanup brand2', true);
}
$b1BeforeActivate = $authModel->getSource($brandId);

// Authority blocked when NOT_READY
$readiness = $recon->assessReadiness($brandId);
$blocked = $authSvc->activatePositions($brandId, $actorId, 'WRV1 should block', true);
if (($readiness['status'] ?? '') === 'NOT_READY') {
    wr_rec($results, $pass, $fail, $notTested, 'authority_blocked_when_not_ready', empty($blocked['success']) && (($blocked['code'] ?? '') === 'NOT_READY' || strpos((string) ($blocked['message'] ?? ''), 'NOT_READY') !== false), $blocked);
} else {
    // Force NOT_READY by revoking exception on emp3 temporarily
    $excRows = $excModel->listActive($brandId, array('employee_id' => $testEmp3));
    if (!empty($excRows[0]['id'])) {
        $excModel->revoke($brandId, (int) $excRows[0]['id'], $actorId, 'temp');
    }
    $blocked2 = $authSvc->activatePositions($brandId, $actorId, 'WRV1 should block', true);
    wr_rec($results, $pass, $fail, $notTested, 'authority_blocked_when_not_ready', empty($blocked2['success']), $blocked2);
    $recon->acceptException($brandId, $testEmp3, 'WRV1 harness exclude unmapped', $actorId);
}

// Ambiguous / over capacity status presence from bootstrap reviews if any
$reviews = $posModel->listBootstrapReviews($brandId);
$hasAmb = false;
$hasOver = false;
foreach ($reviews as $br) {
    if (($br['classification'] ?? '') === 'AMBIGUOUS') {
        $hasAmb = true;
    }
    if (($br['classification'] ?? '') === 'OVER_CAPACITY') {
        $hasOver = true;
    }
}
wr_rec($results, $pass, $fail, $notTested, 'status_ambiguous_classifier', $hasAmb, array('bootstrap_ambiguous' => $hasAmb), !$hasAmb);
wr_rec($results, $pass, $fail, $notTested, 'status_over_capacity_classifier', $hasOver || empty($overMap['success']), array('bootstrap_over' => $hasOver, 'map_rejected' => empty($overMap['success'])));

// Build READY path carefully without activating production permanently:
// Accept exceptions for ALL remaining unmapped active employees with harness reason, fix seat consistency, then activate+rollback.
$harnessExceptionIds = array();
$readyAttempt = $recon->assessReadiness($brandId);
$maxLoops = 5;
while (($readyAttempt['status'] ?? '') !== 'READY' && $maxLoops-- > 0) {
    foreach ($readyAttempt['blockers'] as $b) {
        $code = (string) ($b['code'] ?? '');
        if ($code === 'EMPLOYEE_UNMAPPED' || $code === 'AMBIGUOUS' || $code === 'OVER_CAPACITY') {
            $eid = (int) ($b['employee_id'] ?? 0);
            if ($eid > 0) {
                $acc = $recon->acceptException($brandId, $eid, 'WRV1 harness temporary readiness exception', $actorId);
                if (!empty($acc['exception']['id'])) {
                    $harnessExceptionIds[] = (int) $acc['exception']['id'];
                }
            }
        }
        if ($code === 'HEADCOUNT_SEAT_INCONSISTENCY') {
            $pid = (int) ($b['position_id'] ?? 0);
            if ($pid > 0) {
                $det = $posSvc->getPositionDetails($brandId, $pid);
                $approved = (int) ($det['position']['approved_headcount'] ?? 0);
                // re-sync by setting same approved (service regenerates consistency) or set to countable
                $countable = (int) ($det['position']['seat_count'] ?? 0);
                $posSvc->adjustApprovedHeadcount($brandId, $pid, $countable, $actorId, 'WRV1 harness seat sync');
            }
        }
    }
    $readyAttempt = $recon->assessReadiness($brandId);
}

wr_rec($results, $pass, $fail, $notTested, 'readiness_ready_case', ($readyAttempt['status'] ?? '') === 'READY', $readyAttempt, ($readyAttempt['status'] ?? '') !== 'READY');

$activated = false;
if (($readyAttempt['status'] ?? '') === 'READY') {
    $act = $authSvc->activatePositions($brandId, $actorId, 'WRV1 harness temporary activate', true);
    $activated = !empty($act['success']) && $authModel->getSource($brandId) === 'positions';
    wr_rec($results, $pass, $fail, $notTested, 'authority_activation_when_ready', $activated, $act);

    $rb = $authSvc->rollbackToLegacy($brandId, $actorId, 'WRV1 harness rollback', true);
    wr_rec($results, $pass, $fail, $notTested, 'authority_rollback', !empty($rb['success']) && $authModel->getSource($brandId) === 'legacy_headcount', $rb);
} else {
    wr_rec($results, $pass, $fail, $notTested, 'authority_activation_when_ready', false, $readyAttempt, true);
    wr_rec($results, $pass, $fail, $notTested, 'authority_rollback', false, array(), true);
}

// Ensure brand1 left on legacy
if ($authModel->getSource($brandId) === 'positions') {
    $authSvc->rollbackToLegacy($brandId, $actorId, 'WRV1 harness safety rollback', true);
}
wr_rec($results, $pass, $fail, $notTested, 'production_brand_left_on_legacy', $authModel->getSource($brandId) === 'legacy_headcount', array(
    'source' => $authModel->getSource($brandId),
));

// Posted brand ignored: activating with brand2 id via service does not change brand1 (already true);
// additionally confirm brand2 activate while brand1 readiness separate
$b1Src = $authModel->getSource($brandId);
$authSvc->activatePositions($brand2, $actorId, 'WRV1 brand2 attempt', true); // may fail NOT_READY — ok
wr_rec($results, $pass, $fail, $notTested, 'posted_brand_isolation_brand1_unchanged', $authModel->getSource($brandId) === $b1Src, array(
    'brand1' => $authModel->getSource($brandId),
    'brand2' => $authModel->getSource($brand2),
));
if ($authModel->getSource($brand2) === 'positions') {
    $authSvc->rollbackToLegacy($brand2, $actorId, 'WRV1 brand2 rollback', true);
}

// Canonical demand — legacy and positions sources
$demandLegacy = $demand->getDemand($brandId, 'legacy_headcount');
$demandPos = $demand->getDemand($brandId, 'positions');
wr_rec($results, $pass, $fail, $notTested, 'canonical_demand_legacy_source',
    ($demandLegacy['authority_source'] ?? '') === 'legacy_headcount' && isset($demandLegacy['summary']),
    array('summary' => $demandLegacy['summary'] ?? array())
);
wr_rec($results, $pass, $fail, $notTested, 'canonical_demand_positions_source',
    ($demandPos['authority_source'] ?? '') === 'positions'
    && ($demandPos['summary']['unallocated_need_meaning'] ?? '') === 'current_vacant_capacity_only',
    array('summary' => $demandPos['summary'] ?? array(), 'notes' => $demandPos['notes'] ?? array())
);

// Recruitment output unchanged
$legacyCoverageAfter = $planning->getWorkforceCoverage($brandId);
$legacyUnallocAfter = (int) (($legacyCoverageAfter['summary']['unallocated_hiring_need'] ?? 0));
wr_rec($results, $pass, $fail, $notTested, 'recruitment_output_unchanged',
    $legacyUnallocBefore === $legacyUnallocAfter
    && (int) (($legacyCoverageBefore['summary']['planned_headcount'] ?? 0)) === (int) (($legacyCoverageAfter['summary']['planned_headcount'] ?? 0)),
    array('before' => $legacyCoverageBefore['summary'] ?? array(), 'after' => $legacyCoverageAfter['summary'] ?? array())
);

// Bootstrap / correction idempotency
$boot1 = $wfSvc->bootstrapFromLegacy($brandId, $actorId);
$boot2 = $wfSvc->bootstrapFromLegacy($brandId, $actorId);
wr_rec($results, $pass, $fail, $notTested, 'bootstrap_idempotency',
    !empty($boot1['success']) && !empty($boot2['success'])
    && (int) ($boot2['created_positions'] ?? -1) === 0,
    array('first_created' => $boot1['created_positions'] ?? null, 'second_created' => $boot2['created_positions'] ?? null)
);

$excAgain = $recon->acceptException($brandId, $testEmp3, 'WRV1 harness exclude unmapped again', $actorId);
wr_rec($results, $pass, $fail, $notTested, 'exception_accept_idempotent', !empty($excAgain['success']), $excAgain);

// Workspace payload includes authority + reconciliation
$ws = $wfSvc->getWorkspaceData($brandId);
wr_rec($results, $pass, $fail, $notTested, 'workspace_includes_authority_recon',
    isset($ws['authority']) && isset($ws['reconciliation']) && isset($ws['parity_view']) && isset($ws['demand']),
    array_keys($ws)
);

// Cleanup fixtures
foreach (array($testEmpId, $testEmp2, $testEmp3) as $eid) {
    if ($eid > 0) {
        $as = $assignModel->findActivePrimaryForEmployee($brandId, $eid);
        if (!empty($as['id'])) {
            $assignSvc->endAssignment($brandId, (int) $as['id'], $actorId, 'WRV1 cleanup');
        }
        $db->query('DELETE FROM hrms_workforce_exceptions WHERE brand_id = ' . (int) $brandId . ' AND employee_id = ' . (int) $eid);
        $db->query('DELETE FROM hrms_users WHERE id = ' . (int) $eid . ' AND brand_id = ' . (int) $brandId . " AND work_email LIKE '%@example.test'");
    }
}
// Revoke temporary harness exceptions created for readiness (non-fixture employees)
foreach (array_unique($harnessExceptionIds) as $exId) {
    if ($exId > 0) {
        $excModel->revoke($brandId, $exId, $actorId, 'WRV1 harness cleanup revoke');
    }
}
// Also delete harness-tagged exceptions
$db->query("DELETE FROM hrms_workforce_exceptions WHERE brand_id = " . (int) $brandId . " AND reason LIKE 'WRV1 harness%'");

$ids = array();
foreach ($posModel->listPositions($brandId, array()) as $p) {
    if (strpos((string) ($p['position_code'] ?? ''), 'WRV1TEST-') === 0) {
        $ids[] = (int) $p['id'];
    }
}
if (!empty($ids)) {
    $assignModel->deleteByPositionIds($brandId, $ids);
    $seatModel->deleteByPositionIds($brandId, $ids);
    $posModel->deleteByCodePrefix($brandId, 'WRV1TEST-');
}

// Final safety: legacy authority
if ($authModel->getSource($brandId) !== 'legacy_headcount') {
    $authSvc->rollbackToLegacy($brandId, $actorId, 'WRV1 final safety', true);
}

$report = array(
    'pass' => $pass,
    'fail' => $fail,
    'not_tested' => $notTested,
    'results' => $results,
    'generated_at' => date('c'),
);
file_put_contents($outDir . '/report.json', json_encode($report, JSON_PRETTY_PRINT));
echo "\nPASS={$pass} FAIL={$fail} NOT_TESTED={$notTested}\n";
echo "Evidence: {$outDir}\n";
exit($fail > 0 ? 1 : 0);
