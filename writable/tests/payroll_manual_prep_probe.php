<?php
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
require FCPATH . 'system/Test/bootstrap.php';

$db = Config\HRMS_Database::connect();
$finance = Config\Finance_Database::connect();

$queries = [
    'brands' => 'SELECT id, brand_name FROM hrms_brands LIMIT 10',
    'employees_b1' => "SELECT COUNT(*) AS c FROM hrms_users WHERE brand_id=1 AND user_type='employee' AND status='active'",
    'employees_b2' => "SELECT COUNT(*) AS c FROM hrms_users WHERE brand_id=2 AND user_type='employee' AND status='active'",
    'salary_b1' => "SELECT COUNT(DISTINCT user_id) AS c FROM hrms_employee_salary_structures WHERE brand_id=1 AND status='active'",
    'salary_b2' => "SELECT COUNT(DISTINCT user_id) AS c FROM hrms_employee_salary_structures WHERE brand_id=2 AND status='active'",
    'att_june_b1' => "SELECT COUNT(*) AS c FROM hrms_monthly_attendance_summaries WHERE brand_id=1 AND attendance_month='2026-06-01'",
    'att_june_b2' => "SELECT COUNT(*) AS c FROM hrms_monthly_attendance_summaries WHERE brand_id=2 AND attendance_month='2026-06-01'",
    'att_may_b1' => "SELECT COUNT(*) AS c FROM hrms_monthly_attendance_summaries WHERE brand_id=1 AND attendance_month='2026-05-01'",
    'june_runs' => "SELECT id, brand_id, payroll_code, status, payment_status FROM hrms_payroll_runs WHERE payroll_month='2026-06-01'",
];

foreach ($queries as $label => $sql) {
    $res = $db->query($sql);
    echo $label . ': ';
    if (!$res) {
        echo 'ERR ' . $db->error . "\n";
        continue;
    }
    $rows = [];
    while ($row = $res->fetch_assoc()) {
        $rows[] = $row;
    }
    echo json_encode($rows) . "\n";
}

echo "\nJune run child counts:\n";
foreach ([2, 5] as $runId) {
    foreach (['hrms_payroll_run_items', 'hrms_payslips', 'hrms_payroll_erp_exports', 'hrms_payroll_audit_logs'] as $t) {
        $r = $db->query("SELECT COUNT(*) AS c FROM {$t} WHERE payroll_run_id={$runId}");
        echo "run {$runId} {$t}: " . (int) ($r->fetch_assoc()['c'] ?? 0) . "\n";
    }
}
