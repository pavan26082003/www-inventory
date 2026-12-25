<?php
/**
 * FINAL PMS → Payroll execution consistency + demo bank verification.
 * LOCAL / DEV only. PHP 7.4 compatible.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$root = 'c:/Program Files/Ampps/www';
$mysql = 'C:\\Program Files\\Ampps\\mysql\\bin\\mysql.exe';
$pass = 0;
$fail = 0;
$report = array();

function assertTrue($name, $ok, $detail = '')
{
    global $pass, $fail, $report;
    if ($ok) {
        $pass++;
        $report[] = "PASS | $name" . ($detail !== '' ? " — $detail" : '');
        echo "PASS: $name" . ($detail !== '' ? " — $detail" : '') . "\n";
    } else {
        $fail++;
        $report[] = "FAIL | $name" . ($detail !== '' ? " — $detail" : '');
        echo "FAIL: $name — $detail\n";
    }
}

function q($sql, $db = 'hrms_db')
{
    global $mysql;
    $out = array();
    $cmd = '"' . $mysql . '" -u root -N -e ' . escapeshellarg($sql) . ' ' . escapeshellarg($db);
    exec($cmd, $out);
    return $out;
}

$model = file_get_contents($root . '/app/Models/HRMS/Performance/PerformanceModel.php');
$api = file_get_contents($root . '/API/V1/HRMS/Performance/PerformanceApiController.php');
$wb = file_get_contents($root . '/HRMS_Assets/js/performance/workbench-detail.js');
$legacy = file_get_contents($root . '/HRMS_Assets/js/performance/performance-legacy-runtime.js');

assertTrue('formatSalaryRevisionNote uses CTC arrow format', strpos($model, 'Salary revision applied: ₹') !== false && strpos($model, ' → ₹') !== false);
assertTrue('salaryExecutionSummary present', strpos($model, 'function salaryExecutionSummary') !== false);
assertTrue('markOutcomeComplete persists salary_revision', strpos($model, "'salary_revision'") !== false || strpos($model, '"salary_revision"') !== false || strpos($model, 'salary_revision') !== false);
assertTrue('API uses summary when completed', strpos($api, 'salary_execution_summary') !== false && strpos($api, "execution_status") !== false);
assertTrue('Workbench badge Compensation Ready', strpos($wb, 'Compensation Ready') !== false);
assertTrue('Workbench executionAuditBlock', strpos($wb, 'function executionAuditBlock') !== false);
assertTrue('Workbench completed skips not-ready notice', strpos($wb, "completed ? 'Salary revision completed") !== false || (strpos($wb, 'Salary revision completed. Values below') !== false));
assertTrue('Open Bank Details present', strpos($wb, 'Open Bank Details') !== false);
assertTrue('Legacy Compensation Ready', strpos($legacy, 'Compensation Ready') !== false);
assertTrue('Legacy salaryExecutionAuditBlock', strpos($legacy, 'salaryExecutionAuditBlock') !== false);
assertTrue('Demo bank seed script exists', is_file($root . '/Databases/performance_pms_v2/DEV_PMS_Demo_Bank_Seed.php'));
assertTrue('Bank setup doc exists', is_file($root . '/Databases/performance_pms_v2/DEV_PMS_Bank_Account_Setup.md'));

// Authoritative salary revision #58
$struct = q("SELECT id, monthly_ctc, monthly_gross, effective_from, structure_name FROM hrms_employee_salary_structures WHERE id=58");
assertTrue('Salary structure #58 exists', !empty($struct[0]), isset($struct[0]) ? $struct[0] : 'missing');
$parts = isset($struct[0]) ? explode("\t", $struct[0]) : array();
assertTrue('Structure #58 CTC = 34500', isset($parts[1]) && abs((float)$parts[1] - 34500) < 0.01, isset($parts[1]) ? $parts[1] : '');
assertTrue('Structure #58 annual CTC = 414000', isset($parts[1]) && abs(((float)$parts[1]) * 12 - 414000) < 0.01);

$prev = q("SELECT id, monthly_ctc FROM hrms_employee_salary_structures WHERE id=51");
$pp = isset($prev[0]) ? explode("\t", $prev[0]) : array();
assertTrue('Baseline structure #51 CTC = 30000', isset($pp[1]) && abs((float)$pp[1] - 30000) < 0.01, isset($pp[1]) ? $pp[1] : '');

$out = q("SELECT id, execution_status, execution_notes, JSON_EXTRACT(approved_details_json,'$.salary_revision.new_monthly_ctc'), JSON_EXTRACT(approved_details_json,'$.salary_revision.previous_monthly_ctc'), JSON_EXTRACT(approved_details_json,'$.salary_revision.increase_amount'), JSON_EXTRACT(approved_details_json,'$.salary_revision.salary_structure_id') FROM hrms_performance_outcomes WHERE id=38");
$op = isset($out[0]) ? explode("\t", $out[0]) : array();
assertTrue('Outcome #38 completed', isset($op[1]) && $op[1] === 'completed', isset($op[1]) ? $op[1] : '');
assertTrue('Outcome #38 note uses 30000→34500 CTC', isset($op[2]) && strpos($op[2], '30,000.00') !== false && strpos($op[2], '34,500.00') !== false && strpos($op[2], '26600') === false, isset($op[2]) ? $op[2] : '');
assertTrue('Outcome #38 salary_revision new CTC 34500', isset($op[3]) && abs((float)trim($op[3], '"') - 34500) < 0.01, isset($op[3]) ? $op[3] : '');
assertTrue('Outcome #38 salary_revision previous CTC 30000', isset($op[4]) && abs((float)trim($op[4], '"') - 30000) < 0.01, isset($op[4]) ? $op[4] : '');
assertTrue('Outcome #38 salary_revision increase 4500', isset($op[5]) && abs((float)trim($op[5], '"') - 4500) < 0.01, isset($op[5]) ? $op[5] : '');
assertTrue('Outcome #38 salary_revision structure #58', isset($op[6]) && (int)trim($op[6], '"') === 58, isset($op[6]) ? $op[6] : '');
assertTrue('No stale gross note 30590 in outcome #38', isset($op[2]) && strpos($op[2], '30590') === false);

// Bank readiness
$mohitBank = q("SELECT id, bank_name, account_number_last4, verification_status, allow_payroll_credit FROM user_bank_accounts WHERE user_id=305 AND deleted=0 AND status='active' AND allow_payroll_credit=1 ORDER BY id DESC LIMIT 1", 'factor_db2');
assertTrue('Mohit has verified payroll bank', !empty($mohitBank[0]) && strpos($mohitBank[0], 'verified') !== false, isset($mohitBank[0]) ? $mohitBank[0] : 'missing');
assertTrue('Mohit bank is DEMO (last4 0305)', !empty($mohitBank[0]) && strpos($mohitBank[0], "0305") !== false, isset($mohitBank[0]) ? $mohitBank[0] : '');

$naveenBefore = q("SELECT COUNT(*) FROM user_bank_accounts WHERE user_id=9107 AND deleted=0 AND bank_name='Axis Bank'", 'factor_db2');
assertTrue('Naveen existing Axis bank preserved', (int)($naveenBefore[0] ?? 0) >= 1, isset($naveenBefore[0]) ? $naveenBefore[0] : '0');

$demoCount = q("SELECT COUNT(*) FROM user_bank_accounts WHERE bank_name='Efactor Demo Bank' AND deleted=0", 'factor_db2');
assertTrue('Demo banks created for missing-only employees', (int)($demoCount[0] ?? 0) >= 3, isset($demoCount[0]) ? $demoCount[0] : '0');

// Current effective salary for Mohit on/after 2026-09-30
$current = q("SELECT id, monthly_ctc FROM hrms_employee_salary_structures WHERE user_id=3268 AND status='active' AND effective_from<='2026-09-30' AND (effective_to IS NULL OR effective_to>='2026-09-30') ORDER BY effective_from DESC, id DESC LIMIT 1");
$cp = isset($current[0]) ? explode("\t", $current[0]) : array();
assertTrue('Effective salary after execution = structure #58 / 34500', isset($cp[0], $cp[1]) && (int)$cp[0] === 58 && abs((float)$cp[1] - 34500) < 0.01, isset($current[0]) ? $current[0] : '');

$approved = q("SELECT approved_value FROM hrms_performance_outcomes WHERE id=38");
assertTrue('Authorized decision still 15% / 4500', !empty($approved[0]) && strpos($approved[0], '15%') !== false && strpos($approved[0], '4,500') !== false, isset($approved[0]) ? $approved[0] : '');

$outPath = $root . '/Databases/performance_pms_v2/PMS_Payroll_Execution_Consistency_Test_Report.txt';
file_put_contents($outPath, implode("\n", $report) . "\n\nSUMMARY pass={$pass} fail={$fail}\nSALARY_REVISION_ID=58\nOUTCOME_ID=38\n");
echo "\nSUMMARY pass={$pass} fail={$fail}\n";
echo "Authoritative salary revision ID: 58\n";
echo "Report: {$outPath}\n";
exit($fail > 0 ? 1 : 0);
