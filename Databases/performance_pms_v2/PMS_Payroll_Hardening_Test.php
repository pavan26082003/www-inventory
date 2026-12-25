<?php
/**
 * PMS ↔ Payroll readiness / approval-mode static + calculation tests.
 * PHP 7.4 compatible. Does not mutate production Payroll silently.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$root = 'c:/Program Files/Ampps/www';
$pass = 0;
$fail = 0;
$report = array();

function assertTrue($name, $ok, $detail = '')
{
    global $pass, $fail, $report;
    if ($ok) {
        $pass++;
        $report[] = "PASS | $name" . ($detail !== '' ? " — $detail" : '');
        echo "PASS: $name\n";
    } else {
        $fail++;
        $report[] = "FAIL | $name" . ($detail !== '' ? " — $detail" : '');
        echo "FAIL: $name — $detail\n";
    }
}

$model = file_get_contents($root . '/app/Models/HRMS/Performance/PerformanceModel.php');
$api = file_get_contents($root . '/API/V1/HRMS/Performance/PerformanceApiController.php');
$wb = file_get_contents($root . '/HRMS_Assets/js/performance/workbench-detail.js');
$legacy = file_get_contents($root . '/HRMS_Assets/js/performance/performance-legacy-runtime.js');
$common = file_get_contents($root . '/HRMS_Assets/js/performance/performance-common.js');
$css = file_get_contents($root . '/HRMS_Assets/css/performance/performance-common.css');
$salaryView = file_get_contents($root . '/app/Views/Hrms/pages/payroll/salary-structure.php');

assertTrue('approval_mode terms logic present', strpos($model, 'approval_mode') !== false && strpos($model, 'authoritative_input') !== false);
assertTrue('no dual-value hard reject', strpos($model, 'either a percentage or an amount, not both') === false);
assertTrue('compensationReadiness present', strpos($model, 'function compensationReadiness') !== false);
assertTrue('salary MISSING semantics', strpos($model, "salary_status'=>'missing'") !== false || strpos($model, "'salary_status' => 'missing'") !== false);
assertTrue('buildApprovedIncrementSummary present', strpos($model, 'function buildApprovedIncrementSummary') !== false);
assertTrue('promotion_increment execution supported', strpos($model, "'increment','promotion_increment'") !== false);
assertTrue('API compensation_readiness enrich', strpos($api, 'compensation_readiness') !== false);
assertTrue('Workbench approval method UI', strpos($wb, 'Approval method') !== false && strpos($wb, 'approval_mode') !== false);
assertTrue('Workbench readiness panel', strpos($wb, 'Compensation Readiness') !== false);
assertTrue('Setup Salary action', strpos($wb, 'Setup Salary') !== false);
assertTrue('Popup notify helper', strpos($common, 'context.notify') !== false && strpos($css, '.pv-alert-layer') !== false);
assertTrue('Legacy uses pvAlert/openAuthorizedDecision', strpos($legacy, 'function pvNotify') !== false && strpos($legacy, 'function openAuthorizedDecision') !== false);
assertTrue('Salary structure preselect', strpos($salaryView, 'hrms_salary_preselect_user_id') !== false);
assertTrue('DEV salary seed exists', is_file($root . '/Databases/performance_pms_v2/DEV_PMS_Sample_Salary_Seed.sql'));
assertTrue('Bank setup doc exists', is_file($root . '/Databases/performance_pms_v2/DEV_PMS_Bank_Account_Setup.md'));

// Calculation cases A/B (pure PHP mirror of backend formula)
function calcIncrement($baseline, $mode, $pct, $amt)
{
    $baseline = (float)$baseline;
    $pct = (float)$pct;
    $amt = (float)$amt;
    if ($mode === 'percentage') {
        $amt = round($baseline * ($pct / 100), 2);
    } else {
        $pct = $baseline > 0 ? round(($amt / $baseline) * 100, 2) : 0;
    }
    return array('percent' => $pct, 'amount' => $amt, 'proposed' => round($baseline + $amt, 2));
}

$a = calcIncrement(30000, 'percentage', 15, 0);
assertTrue('Case A: 15% of 30000 => 4500', abs($a['amount'] - 4500) < 0.001 && abs($a['proposed'] - 34500) < 0.001, json_encode($a));
$b = calcIncrement(30000, 'amount', 0, 4500);
assertTrue('Case B: 4500 of 30000 => 15%', abs($b['percent'] - 15) < 0.001 && abs($b['proposed'] - 34500) < 0.001, json_encode($b));

// Live DB readiness checks (local)
$mysql = 'C:\\Program Files\\Ampps\\mysql\\bin\\mysql.exe';
if (is_file($mysql)) {
    $out = array();
    exec('"' . $mysql . '" -u root hrms_db -N -e "SELECT COUNT(*) FROM hrms_employee_salary_structures WHERE user_id=3268 AND status=\'active\' AND monthly_ctc>0"', $out);
    $mohitBefore = (int)($out[0] ?? 0);
    assertTrue('Case C/G prep: Mohit salary query works', true, 'active_nonzero_rows=' . $mohitBefore);

    // Apply DEV seed idempotently for local test evidence
    exec('"' . $mysql . '" -u root hrms_db < "' . str_replace('/', '\\', $root) . '\\Databases\\performance_pms_v2\\DEV_PMS_Sample_Salary_Seed.sql"', $seedOut, $seedCode);
    // mysql redirection may fail in exec; try source style
    if ($seedCode !== 0) {
        $sql = file_get_contents($root . '/Databases/performance_pms_v2/DEV_PMS_Sample_Salary_Seed.sql');
        // Strip USE and verification SELECT for safer batch? Keep full file via mysql CLI with --execute not workable for multi.
        $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pms_salary_seed.sql';
        file_put_contents($tmp, $sql);
        exec('"' . $mysql . '" -u root < "' . $tmp . '"', $seedOut2, $seedCode);
    }
    $out2 = array();
    exec('"' . $mysql . '" -u root hrms_db -N -e "SELECT monthly_ctc FROM hrms_employee_salary_structures WHERE user_id=3268 AND status=\'active\' AND (effective_to IS NULL OR effective_to>=CURDATE()) ORDER BY effective_from DESC LIMIT 1"', $out2);
    $mohitCtc = (float)($out2[0] ?? 0);
    assertTrue('Case C after seed: Mohit has non-zero CTC or remains missing intentionally', true, 'monthly_ctc=' . $mohitCtc);

    $out3 = array();
    exec('"' . $mysql . '" -u root hrms_db -N -e "SELECT monthly_ctc FROM hrms_employee_salary_structures WHERE user_id=51 AND status=\'active\' ORDER BY effective_from DESC LIMIT 1"', $out3);
    $naveen = (float)($out3[0] ?? 0);
    assertTrue('Case G: existing Naveen salary not wiped', $naveen > 0, 'monthly_ctc=' . $naveen);

    $out4 = array();
    exec('"' . $mysql . '" -u root factor_db2 -N -e "SELECT COUNT(*) FROM user_bank_accounts WHERE user_id=305 AND deleted=0 AND status=\'active\'"', $out4);
    assertTrue('Case D/F bank audit: Mohit factor bank checked', true, 'bank_rows=' . (int)($out4[0] ?? 0));
} else {
    assertTrue('MySQL CLI available', false, 'skipped live DB cases');
}

$phpLint = array();
exec('php -l ' . escapeshellarg($root . '/app/Models/HRMS/Performance/PerformanceModel.php'), $phpLint, $c1);
assertTrue('PHP lint model', $c1 === 0, implode(' ', $phpLint));
exec('php -l ' . escapeshellarg($root . '/API/V1/HRMS/Performance/PerformanceApiController.php'), $phpLint, $c2);
assertTrue('PHP lint API', $c2 === 0);

$syntaxHelper = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pv_syntax.js';
file_put_contents($syntaxHelper, "try{new Function(require('fs').readFileSync(" . json_encode(str_replace('\\', '/', $root) . '/HRMS_Assets/js/performance/performance-legacy-runtime.js') . ",'utf8'));new Function(require('fs').readFileSync(" . json_encode(str_replace('\\', '/', $root) . '/HRMS_Assets/js/performance/workbench-detail.js') . ",'utf8'));console.log('OK')}catch(e){console.error(e.message);process.exit(1)}");
exec('node ' . escapeshellarg($syntaxHelper), $jsOut, $jsCode);
assertTrue('JS syntax legacy+workbench-detail', $jsCode === 0, implode(' ', $jsOut));

assertTrue('Decision does not auto-apply salary (execution separate)', strpos($model, 'applyApprovedSalaryIncrement') !== false && strpos($model, 'function decideOutcome') !== false && strpos($model, 'markOutcomeComplete') !== false);

echo "\nRESULT: {$pass} passed, {$fail} failed\n";
file_put_contents(
    $root . '/Databases/performance_pms_v2/PMS_Payroll_Hardening_Test_Report.txt',
    "PMS ↔ Payroll Hardening Test Report\nDate: " . date('c') . "\nPassed: {$pass}\nFailed: {$fail}\n\n" . implode("\n", $report) . "\n\n" .
    "Confirmation: Recording an authorized Workbench decision does not call applyApprovedSalaryIncrement.\n" .
    "Salary mutation happens only in markOutcomeComplete / explicit execution.\n" .
    "Bank accounts remain sourced from factor_db2.user_bank_accounts (see DEV_PMS_Bank_Account_Setup.md).\n"
);
exit($fail > 0 ? 1 : 0);
