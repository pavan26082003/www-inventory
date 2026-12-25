<?php
/**
 * Safe end-to-end checks for Arctic Fox org cutover (brand_id=1).
 * Read-mostly after migration; includes idempotent re-apply and rollback probe.
 */
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\HRMSEmployeeModel;
use App\Models\HRMS\Employees\PositionSeatModel;
use App\Services\HRMS\Employees\ArcticFoxOrgCutoverService;
use App\Services\HRMS\Employees\OrganizationService;
use App\Services\HRMS\Employees\PositionService;
use App\Services\HRMS\Employees\EmployeeAssignmentService;

$pass = 0;
$fail = 0;
$results = array();

function cut_rec(array &$results, &$pass, &$fail, string $name, bool $ok, $detail = null): void
{
    $results[] = array('name' => $name, 'ok' => $ok, 'detail' => $detail);
    if ($ok) {
        $pass++;
        echo "PASS {$name}\n";
    } else {
        $fail++;
        echo "FAIL {$name}\n";
        if ($detail !== null) {
            echo '  ' . json_encode($detail) . "\n";
        }
    }
}

$cutover = new ArcticFoxOrgCutoverService();
$org = new OrganizationService();
$employees = new HRMSEmployeeModel();
$positions = new PositionService();
$assignments = new EmployeeAssignmentService();
$seats = new PositionSeatModel();

$brandId = 1;

// 1 Hierarchy
$tree = $org->getTree($brandId, array());
$flat = $tree['flat'] ?? array();
$byCode = array();
foreach ($flat as $u) {
    $byCode[(string) ($u['code'] ?? '')] = $u;
}
cut_rec($results, $pass, $fail, 'hierarchy_company_root', isset($byCode['AF-IOT']) && (string) ($byCode['AF-IOT']['unit_type'] ?? '') === 'company', $byCode['AF-IOT'] ?? null);
cut_rec($results, $pass, $fail, 'hierarchy_sales_planned', isset($byCode['AF-SALES']) && (string) ($byCode['AF-SALES']['status'] ?? '') === 'planned', $byCode['AF-SALES'] ?? null);

$expected = array(
    90 => array('AF-CORP', 'People & Administration Coordinator'),
    92 => array('AF-OPS', 'Operations Team Lead'),
    93 => array('AF-PE', 'IoT Software Engineer'),
    94 => array('AF-CSOL', 'Field Employee'),
);

foreach ($expected as $eid => $pair) {
    $found = false;
    $detail = null;
    foreach ($flat as $unit) {
        if ((string) ($unit['code'] ?? '') !== $pair[0]) {
            continue;
        }
        foreach (($unit['assigned_employees'] ?? array()) as $person) {
            if ((int) ($person['employee_id'] ?? 0) === $eid && (string) ($person['position_name'] ?? '') === $pair[1]) {
                $found = true;
                $detail = $person;
                break 2;
            }
        }
    }
    cut_rec($results, $pass, $fail, 'employee_' . $eid . '_in_unit', $found, $detail);
}

$totals = $cutover->reconcileTotals();
cut_rec($results, $pass, $fail, 'reconcile_units_with_people', ((int) $totals['active_approved_units_with_employees'] === 4), $totals);
cut_rec($results, $pass, $fail, 'reconcile_positions', ((int) $totals['active_employee_positions_af'] === 4), $totals);
cut_rec($results, $pass, $fail, 'reconcile_seats', ((int) $totals['approved_employee_seats_af'] === 4), $totals);
cut_rec($results, $pass, $fail, 'reconcile_filled', ((int) $totals['filled_seats_af'] === 4), $totals);
cut_rec($results, $pass, $fail, 'reconcile_vacant', ((int) $totals['vacant_recruitable_seats'] === 0), $totals);
cut_rec($results, $pass, $fail, 'reconcile_no_missing_primary', empty($totals['approved_employees_without_primary']), $totals);
cut_rec($results, $pass, $fail, 'reconcile_no_dup_primary', ((int) $totals['duplicate_active_primary_count'] === 0), $totals);

// Directory display
$list = $employees->getEmployeesForList($brandId, array('status' => 'active', 'limit' => 500));
$dirMap = array();
foreach ($list as $row) {
    $dirMap[(int) ($row['db_id'] ?? 0)] = $row;
}
foreach ($expected as $eid => $pair) {
    $row = $dirMap[$eid] ?? array();
    $ok = !empty($row) && (string) ($row['department'] ?? '') !== '' && (int) ($row['has_primary_assignment'] ?? 0) === 1;
    cut_rec($results, $pass, $fail, 'directory_' . $eid, $ok, $row);
}

// Details
foreach (array(90, 92, 93, 94) as $eid) {
    $details = $employees->getEmployeeDetailsRecord($brandId, $eid);
    cut_rec($results, $pass, $fail, 'details_' . $eid, !empty($details['has_primary_assignment']) && (string) ($details['org_unit_name'] ?? '') !== '', array(
        'org_unit_name' => $details['org_unit_name'] ?? null,
        'org_position_name' => $details['org_position_name'] ?? null,
        'legacy_department_name' => $details['legacy_department_name'] ?? null,
    ));
}

// Praful company head
$praful = $cutover->companyHeadSnapshot();
cut_rec($results, $pass, $fail, 'praful_company_head', !empty($praful['ok']), $praful);
cut_rec($results, $pass, $fail, 'praful_still_brand_admin', ((string) (($praful['praful']['user_type'] ?? '') === 'brand_admin')), $praful);

// Levi field
$levi = $cutover->leviFieldSnapshot();
cut_rec($results, $pass, $fail, 'levi_field_work_profile', !empty($levi['ok']) && (string) (($levi['field_work_profile']['profile_type'] ?? '') === 'field_work'), $levi);
cut_rec($results, $pass, $fail, 'levi_field_employee_seat', ((string) (($levi['org_assignment']['position_name'] ?? '') === 'Field Employee')), $levi);
cut_rec($results, $pass, $fail, 'levi_identity_preserved', ((int) ($levi['identity']['id'] ?? 0) === 94 && (int) ($levi['identity']['factor_user_id'] ?? 0) > 0), $levi);
cut_rec($results, $pass, $fail, 'levi_field_assignments_retained', ((int) ($levi['field_assignment_count'] ?? 0) >= 1), $levi);

// Brand isolation: Metronix untouched by AF codes
$brand2Units = $org->getTree(2, array());
$afOnBrand2 = false;
foreach (($brand2Units['flat'] ?? array()) as $u) {
    if (strpos((string) ($u['code'] ?? ''), 'AF-') === 0) {
        $afOnBrand2 = true;
        break;
    }
}
cut_rec($results, $pass, $fail, 'no_af_units_on_brand_2', !$afOnBrand2);

// Idempotent re-run
$rerun = $cutover->run(false, 1);
$afterRerun = $cutover->reconcileTotals();
cut_rec($results, $pass, $fail, 'idempotent_rerun', !empty($rerun['success']) && (int) $afterRerun['filled_seats_af'] === 4 && (int) $afterRerun['approved_employee_seats_af'] === 4, array(
    'rerun_success' => $rerun['success'] ?? false,
    'after' => $afterRerun,
));

// Forced assignment failure rollback probe (invalid seat)
$beforeFail = $cutover->reconcileTotals();
$failAssign = $assignments->assignPrimary($brandId, array(
    'employee_id' => 90,
    'seat_id' => 99999999,
    'position_id' => 1,
    'assignment_type' => 'position_change',
    'reason' => 'forced failure probe',
), 1);
$afterFail = $cutover->reconcileTotals();
cut_rec($results, $pass, $fail, 'forced_assign_failure_no_damage', empty($failAssign['success']) && (int) $afterFail['filled_seats_af'] === (int) $beforeFail['filled_seats_af'], array(
    'fail_message' => $failAssign['message'] ?? null,
    'before' => $beforeFail,
    'after' => $afterFail,
));

// Vacancy list excludes planned
$vac = $positions->listVacancies($brandId, array());
$plannedVac = 0;
foreach (($vac['vacancies'] ?? array()) as $v) {
    if ((string) ($v['org_unit_status'] ?? '') === 'planned') {
        $plannedVac++;
    }
}
cut_rec($results, $pass, $fail, 'planned_units_not_in_vacancies', $plannedVac === 0, array('vacancy_count' => count($vac['vacancies'] ?? array())));

// Seat numbering deterministic sample
$seqOk = true;
foreach (array('AF-CORP-PAC', 'AF-OPS-OTL', 'AF-PE-IOTSE', 'AF-CSOL-FE') as $code) {
    $seatRows = $seats->listSeats($brandId, array());
    $codes = array();
    foreach ($seatRows as $s) {
        if (strpos((string) ($s['seat_code'] ?? ''), $code . '-S') === 0 && (string) ($s['control_status'] ?? '') === 'active') {
            $codes[] = $s['seat_code'];
        }
    }
    if (count($codes) !== 1 || !preg_match('/-S001$/', $codes[0])) {
        // Allow S001 if first seat; if historical skips exist on other positions ignore.
        if (count($codes) !== 1) {
            $seqOk = false;
        }
    }
}
cut_rec($results, $pass, $fail, 'one_active_seat_per_af_position', $seqOk);

echo "\nSUMMARY pass={$pass} fail={$fail}\n";
file_put_contents(
    $root . '/writable/employee-master-reconciliation/arctic-fox-org-cutover-tests-' . date('Ymd-His') . '.json',
    json_encode(array('pass' => $pass, 'fail' => $fail, 'results' => $results), JSON_PRETTY_PRINT)
);
exit($fail > 0 ? 1 : 0);
