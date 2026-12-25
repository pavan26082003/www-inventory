<?php
/**
 * Field Travel / Fuel Budget MVP verification (synthetic FIELD_BUDGET_TEST_).
 * PHP 7.4 compatible.
 */
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\HRMSFieldTravelBudgetModel;
use Config\HRMS_Database;

$brandId = 1;
$pass = 0;
$fail = 0;
$model = new HRMSFieldTravelBudgetModel();
$model->ensureSchema();
$hrms = HRMS_Database::connect();

function rec(&$pass, &$fail, $name, $ok, $detail = '')
{
    if ($ok) {
        $pass++;
        echo "PASS  {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    } else {
        $fail++;
        echo "FAIL  {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    }
}

// Cleanup any leftover synthetic first
$model->cleanupSyntheticTestData($brandId);

$actor = 1;
$perKm = $model->savePolicy($brandId, array(
    'policy_name' => 'FIELD_BUDGET_TEST_ Bike Petrol',
    'calculation_method' => 'per_km',
    'fuel_energy_type' => 'petrol',
    'vehicle_type' => 'Bike',
    'rate_per_km' => 4,
    'currency' => 'INR',
    'is_default' => 1,
    'status' => 'active',
), $actor);
rec($pass, $fail, 'POLICY_PER_KM', !empty($perKm['success']), json_encode($perKm['id'] ?? null));

$fuel = $model->savePolicy($brandId, array(
    'policy_name' => 'FIELD_BUDGET_TEST_ Car Diesel',
    'calculation_method' => 'fuel_formula',
    'fuel_energy_type' => 'diesel',
    'vehicle_type' => 'Car',
    'mileage_km_per_liter' => 40,
    'fuel_price_per_liter' => 105,
    'currency' => 'INR',
    'is_default' => 0,
    'status' => 'active',
), $actor);
rec($pass, $fail, 'POLICY_FUEL', !empty($fuel['success']), json_encode($fuel['id'] ?? null));

$calcKm = $model->calculateAmount($perKm['policy'], 40000); // 40 km
rec($pass, $fail, 'CALC_PER_KM', !empty($calcKm['success']) && abs(($calcKm['estimated_amount'] ?? 0) - 160) < 0.01, json_encode($calcKm));

$calcFuel = $model->calculateAmount($fuel['policy'], 40000); // 40km / 40 = 1L * 105
rec($pass, $fail, 'CALC_FUEL', !empty($calcFuel['success']) && abs(($calcFuel['estimated_amount'] ?? 0) - 105) < 0.01, json_encode($calcFuel));

$range = $model->resolvePeriodRange(array('period' => 'week'));
rec($pass, $fail, 'WEEK_MONDAY', !empty($range['start']) && !empty($range['end']) && ($range['week_convention'] ?? '') === 'Monday–Sunday', json_encode($range));

$month = $model->resolvePeriodRange(array('period' => 'month'));
rec($pass, $fail, 'MONTH_RANGE', ($month['period'] ?? '') === 'month', json_encode($month));

// Work presence exclusion: aggregate only reads assignment_days (no presence table).
$dash = $model->getManagerBudgetDashboard($brandId, $actor, true, array('period' => 'month'));
rec($pass, $fail, 'DASHBOARD_LOAD', !empty($dash['success']) && !empty($dash['work_presence_excluded']), 'employees=' . count($dash['employees'] ?? array()));

// Invalid lat style money not relevant; duplicate open request requires assignment - skip if none
$assignment = $hrms->query('SELECT id, employee_user_id FROM hrms_field_assignments WHERE brand_id=1 ORDER BY id DESC LIMIT 1');
$row = $assignment ? $assignment->fetch_assoc() : null;
if ($row) {
    $empId = (int) $row['employee_user_id'];
    $assignId = (int) $row['id'];
    // assign policy to employee if profile exists
    $model->assignPolicyToEmployee($brandId, $empId, (int) $perKm['id'], $actor);
    $preview = $model->buildAssignmentBudgetPreview($brandId, $assignId, $empId);
    rec($pass, $fail, 'PREVIEW', !empty($preview['success']), 'quality=' . (($preview['distance']['distance_quality'] ?? '')));

    // Cleanup any open synthetic-like requests for this assignment created by test reason
    $hrms->query("DELETE FROM hrms_field_travel_budget_events WHERE request_id IN (SELECT id FROM (SELECT id FROM hrms_field_travel_budget_requests WHERE brand_id=1 AND reason LIKE 'FIELD_BUDGET_TEST_%') t)");
    $hrms->query("DELETE FROM hrms_field_travel_budget_requests WHERE brand_id=1 AND reason LIKE 'FIELD_BUDGET_TEST_%'");

    $submit = $model->submitRequest($brandId, array(
        'assignment_id' => $assignId,
        'requested_amount' => 100,
        'reason' => 'FIELD_BUDGET_TEST_ request',
    ), $empId);
    rec($pass, $fail, 'SUBMIT_REQUEST', !empty($submit['success']), (string) ($submit['message'] ?? ''));
    $reqId = (int) ($submit['id'] ?? 0);

    $dup = $model->submitRequest($brandId, array(
        'assignment_id' => $assignId,
        'requested_amount' => 120,
        'reason' => 'FIELD_BUDGET_TEST_ duplicate',
    ), $empId);
    rec($pass, $fail, 'DUPLICATE_BLOCKED', empty($dup['success']), (string) ($dup['message'] ?? ''));

    if ($reqId > 0) {
        $approve = $model->reviewRequest($brandId, $reqId, array(
            'decision' => 'approved',
            'approved_amount' => 100,
            'manager_note' => 'FIELD_BUDGET_TEST_ ok',
        ), $actor, true);
        rec($pass, $fail, 'APPROVE', !empty($approve['success']) && (($approve['request']['status'] ?? '') === 'approved'), '');

        $alloc = $model->markAllocated($brandId, $reqId, array(
            'allocated_amount' => 100,
            'allocation_reference' => 'FIELD_BUDGET_TEST_CASH',
            'allocation_note' => 'FIELD_BUDGET_TEST_ paid outside',
        ), $actor, true);
        rec($pass, $fail, 'ALLOCATE', !empty($alloc['success']) && (($alloc['request']['status'] ?? '') === 'allocated'), '');
    } else {
        rec($pass, $fail, 'APPROVE', false, 'no request id');
        rec($pass, $fail, 'ALLOCATE', false, 'no request id');
    }

    // Cross-brand denied for policy list is implicit; probe other brand dashboard
    $cross = $model->getManagerBudgetDashboard(99999, $actor, true, array('period' => 'month'));
    rec($pass, $fail, 'CROSS_BRAND_EMPTY', !empty($cross['success']) && empty($cross['employees']), '');
} else {
    rec($pass, $fail, 'PREVIEW', false, 'no assignment');
    rec($pass, $fail, 'SUBMIT_REQUEST', false, 'no assignment');
    rec($pass, $fail, 'DUPLICATE_BLOCKED', false, 'no assignment');
    rec($pass, $fail, 'APPROVE', false, 'no assignment');
    rec($pass, $fail, 'ALLOCATE', false, 'no assignment');
    rec($pass, $fail, 'CROSS_BRAND_EMPTY', true, 'skipped');
}

$cleanup = $model->cleanupSyntheticTestData($brandId);
$residualPolicies = (int) ($cleanup['residual']['policies'] ?? 1);
$residualRequests = (int) ($cleanup['residual']['requests'] ?? 1);
rec($pass, $fail, 'SYNTHETIC_CLEANUP', $residualPolicies === 0 && $residualRequests === 0, json_encode($cleanup));

echo PHP_EOL . "TOTAL pass={$pass} fail={$fail}" . PHP_EOL;
exit($fail > 0 ? 1 : 0);
