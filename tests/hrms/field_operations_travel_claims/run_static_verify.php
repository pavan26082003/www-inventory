<?php
/** Static contract checks for the additive monthly Field Operations claims slice. */
$root = dirname(__DIR__, 3);
$files = array(
    'model' => $root . '/app/Models/HRMS/HRMSFieldTravelBudgetModel.php',
    'controller' => $root . '/API/V1/HRMS/HRMSFieldOperationsApiController.php',
    'routes' => $root . '/app/Config/HRMS_Routes.php',
    'view' => $root . '/app/Views/Hrms/pages/field-operations.php',
    'apply' => $root . '/database/field_operations_travel_claims/02-apply.sql',
    'rollback' => $root . '/database/field_operations_travel_claims/04-rollback.sql',
);
$pass = 0; $fail = 0;
function check_claim($name, $ok) { global $pass, $fail; echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL; $ok ? $pass++ : $fail++; }
$contents = array(); foreach ($files as $key => $file) { $contents[$key] = is_file($file) ? file_get_contents($file) : ''; check_claim('FILE_' . strtoupper($key), $contents[$key] !== ''); }
check_claim('MONTHLY_HEADER_AND_LINES', strpos($contents['model'], 'hrms_field_monthly_travel_claims') !== false && strpos($contents['model'], 'hrms_field_monthly_travel_claim_lines') !== false);
check_claim('RAW_AND_APPROVED_SEPARATE', strpos($contents['model'], 'gps_distance_meters') !== false && strpos($contents['model'], 'manager_approved_distance_meters') !== false && strpos($contents['model'], 'employee_claimed_distance_meters') !== false);
check_claim('DUPLICATE_GUARD', strpos($contents['apply'], 'uq_fo_monthly_claim_employee_month') !== false && strpos($contents['model'], 'duplicate_claim') !== false);
check_claim('AUTHORIZED_PROOF_REFERENCE', strpos($contents['model'], 'tracking_proofs WHERE id = ? AND session_id = ?') !== false);
check_claim('ODOMETER_EVIDENCE', strpos($contents['model'], 'odometer_start_proof_id') !== false && strpos($contents['controller'], 'monthly_claim_odometer_store') !== false);
check_claim('MANAGER_EXPENSE_ADJUSTMENT', strpos($contents['model'], 'expense_adjustments') !== false && strpos($contents['view'], 'data-fo-claim-expense-review') !== false);
check_claim('NO_FINANCE_LEDGER', strpos($contents['apply'], 'ledger_entry') === false && strpos($contents['apply'], 'payment_id') === false);
check_claim('MONTHLY_ENDPOINTS', strpos($contents['controller'], 'monthly_claim_workspace') !== false && strpos($contents['routes'], 'travel-claims/workspace') !== false);
check_claim('THREE_COLUMN_WORKSPACE', strpos($contents['view'], 'fo-claims-grid') !== false && strpos($contents['view'], 'data-fo-claims-map') !== false && strpos($contents['view'], 'data-fo-claims-detail-body') !== false);
check_claim('GPS_ROUTE_GUARD', strpos($contents['view'], 'coordinates.length >= 2') !== false && strpos($contents['view'], 'Route unavailable') !== false);
check_claim('ROLLBACK_DOCUMENTED', strpos($contents['rollback'], 'Rollback refused: monthly travel claims exist.') !== false);
echo 'TOTAL pass=' . $pass . ' fail=' . $fail . PHP_EOL;
exit($fail ? 1 : 0);
