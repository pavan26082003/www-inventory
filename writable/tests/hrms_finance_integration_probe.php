<?php
/**
 * Probe HRMS + Finance DB state for integration test.
 */
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
require FCPATH . 'system/Test/bootstrap.php';

$hrms = Config\HRMS_Database::connect();
$finance = Config\Finance_Database::connect();

echo "=== HRMS payroll runs (latest 10) ===\n";
$res = $hrms->query("SELECT id, brand_id, payroll_code, payroll_month, status, approval_status, erp_status, payment_status, total_employees, net_payable_total FROM hrms_payroll_runs ORDER BY id DESC LIMIT 10");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        echo json_encode($row) . "\n";
    }
}

echo "\n=== HRMS finance exports ===\n";
$model = new App\Models\HRMS\HRMSPayrollModel();
$model->ensureFinanceExportTable();
$res = $hrms->query('SELECT id, brand_id, payroll_run_id, request_no, finance_status, payment_status FROM hrms_payroll_finance_exports ORDER BY id DESC LIMIT 10');
if ($res) {
    while ($row = $res->fetch_assoc()) {
        echo json_encode($row) . "\n";
    }
}

echo "\n=== Finance tables ===\n";
foreach (['finance_hrms_payroll_config_snapshots', 'finance_hrms_payroll_payment_requests', 'finance_requests'] as $table) {
    $q = $hrms->real_escape_string($table);
    $check = $finance->query("SELECT COUNT(*) AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$q}'");
    $exists = $check && (int) ($check->fetch_assoc()['c'] ?? 0) > 0;
    echo $table . ': ' . ($exists ? 'yes' : 'no');
    if ($exists) {
        $cnt = $finance->query("SELECT COUNT(*) AS n FROM `{$table}`");
        echo ' rows=' . (int) ($cnt->fetch_assoc()['n'] ?? 0);
    }
    echo "\n";
}

echo "\n=== Candidate run for test ===\n";
$candidate = $hrms->query("SELECT r.id, r.brand_id, r.payroll_code, r.status, r.payment_status,
    (SELECT COUNT(*) FROM hrms_payroll_run_items i WHERE i.payroll_run_id = r.id) AS item_count
    FROM hrms_payroll_runs r
    WHERE r.status IN ('approved','locked')
      AND r.payment_status NOT IN ('paid')
    ORDER BY r.id DESC LIMIT 5");
if ($candidate) {
    while ($row = $candidate->fetch_assoc()) {
        echo json_encode($row) . "\n";
    }
}
