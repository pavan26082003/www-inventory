<?php
/**
 * Field Operations travel final-workflow static + settlement verification.
 * PHP 7.4 compatible. Does not execute reviewed SQL migration packs.
 */
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\HRMSFieldTravelBudgetModel;

$pass = 0;
$fail = 0;

function fo_ok(&$pass, &$fail, $name, $ok, $detail = '')
{
    if ($ok) {
        $pass++;
        echo "PASS  {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    } else {
        $fail++;
        echo "FAIL  {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    }
}

$modelFile = $root . '/app/Models/HRMS/HRMSFieldTravelBudgetModel.php';
$controllerFile = $root . '/API/V1/HRMS/HRMSFieldOperationsApiController.php';
$selfFile = $root . '/app/Views/Hrms/pages/field-operations-self.php';
$routesFile = $root . '/app/Config/HRMS_Routes.php';
$sqlApply = $root . '/database/field_operations_travel_budget_request/02-apply.sql';

$modelSrc = file_get_contents($modelFile);
$controllerSrc = file_get_contents($controllerFile);
$selfSrc = file_get_contents($selfFile);
$routesSrc = file_get_contents($routesFile);
$sqlSrc = file_get_contents($sqlApply);

fo_ok($pass, $fail, 'ESTIMATE_TABLE', strpos($modelSrc, 'hrms_field_travel_budget_request_items') !== false);
fo_ok($pass, $fail, 'ACTUAL_EXPENSE_TABLE', strpos($modelSrc, 'hrms_field_monthly_travel_claim_expenses') !== false);
fo_ok($pass, $fail, 'NO_ESTIMATE_AS_ACTUAL_MIX', strpos($modelSrc, 'Do not reuse') !== false || strpos($modelSrc, 'never reused') !== false || strpos($modelSrc, 'claim evidence is never reused') !== false);
fo_ok($pass, $fail, 'SERVER_TOTAL', strpos($modelSrc, 'normaliseBudgetItems') !== false);
fo_ok($pass, $fail, 'TRAVEL_MODE_SUPPORT', strpos($modelSrc, 'normaliseTravelMode') !== false);
fo_ok($pass, $fail, 'ADVANCE_SETTLEMENT', strpos($modelSrc, 'computeMonthlySettlement') !== false && strpos($modelSrc, 'resolveAdvanceReceivedForMonth') !== false);
fo_ok($pass, $fail, 'REQUEST_DETAIL_BUGFIX', strpos($modelSrc, "\$request['budget_items']") !== false && preg_match('/function getRequestById[\s\S]*?budget_items[\s\S]*?return \$request;/m', $modelSrc));
fo_ok($pass, $fail, 'POLICY_RETURN_BUGFIX', preg_match('/function getPolicyById[\s\S]*?return is_array\(\$row\) \? \$row : array\(\);/m', $modelSrc));
fo_ok($pass, $fail, 'DOC_DOWNLOAD_ROUTE', strpos($routesSrc, 'travel-budget/documents/download') !== false);
fo_ok($pass, $fail, 'DOC_DOWNLOAD_CONTROLLER', strpos($controllerSrc, 'travel_budget_document_download') !== false);
fo_ok($pass, $fail, 'SCOPED_REQUEST_DETAIL', strpos($controllerSrc, 'travel_budget_request_detail') !== false);
fo_ok($pass, $fail, 'EMPLOYEE_TRAVEL_MODES', strpos($selfSrc, 'company_vehicle') !== false && strpos($selfSrc, 'Train') !== false);
fo_ok($pass, $fail, 'EMPLOYEE_SETTLEMENT_UI', strpos($selfSrc, 'Advance balance') !== false || strpos($selfSrc, 'net_settlement') !== false);
fo_ok($pass, $fail, 'SQL_PACK_UNEXECUTED_MARKER', strpos($sqlSrc, 'REVIEW ONLY') !== false);
fo_ok($pass, $fail, 'SQL_PACK_HAS_TRAVEL_MODE', strpos($sqlSrc, 'travel_mode') !== false);
fo_ok($pass, $fail, 'SQL_PACK_HAS_SETTLEMENT', strpos($sqlSrc, 'advance_received_amount') !== false && strpos($sqlSrc, 'net_settlement_amount') !== false);

$model = new HRMSFieldTravelBudgetModel();
$settlement = $model->computeMonthlySettlement(1500.0, 7350.0, 7000.0);
fo_ok($pass, $fail, 'SETTLEMENT_QA_SCENARIO', abs($settlement['eligible_total'] - 8850.0) < 0.01 && abs($settlement['net_settlement'] - 1850.0) < 0.01, json_encode($settlement));

$overAdvance = $model->computeMonthlySettlement(0.0, 7000.0, 8000.0);
fo_ok($pass, $fail, 'SETTLEMENT_NEGATIVE_BALANCE', abs($overAdvance['net_settlement'] - (-1000.0)) < 0.01, json_encode($overAdvance));

$modes = $model->travelModeOptions();
fo_ok($pass, $fail, 'TRAVEL_MODE_OPTIONS', in_array('train', $modes, true) && in_array('flight', $modes, true));

// Trigger additive ensureSchema (bootstrap path; not the reviewed SQL pack).
$schemaOk = $model->ensureSchema();
fo_ok($pass, $fail, 'ENSURE_SCHEMA', $schemaOk === true);

echo "SUMMARY pass={$pass} fail={$fail}" . PHP_EOL;
exit($fail > 0 ? 1 : 0);
