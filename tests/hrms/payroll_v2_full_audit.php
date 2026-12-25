<?php

/**
 * Read-only Payroll V2 integration and reset-safety audit.
 *
 * Usage: php tests/hrms/payroll_v2_full_audit.php [brand_id]
 *
 * This script performs SELECT/SHOW queries only. It does not prepare
 * attendance, calculate payroll, seed fixtures, or alter financial records.
 */

declare(strict_types=1);

$root = dirname(__DIR__, 2);
define('FCPATH', $root . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Models\HRMS\HRMSPayrollModel;

$brandId = max(1, (int) ($argv[1] ?? 1));
$db = \Config\HRMS_Database::connect();
$payroll = new HRMSPayrollModel();

function pv2AuditOne(mysqli $db, string $sql): array
{
    $result = $db->query($sql);
    return $result ? ($result->fetch_assoc() ?: array()) : array();
}

function pv2AuditAll(mysqli $db, string $sql): array
{
    $result = $db->query($sql);
    $rows = array();
    while ($result && ($row = $result->fetch_assoc())) {
        $rows[] = $row;
    }
    return $rows;
}

function pv2AuditTableExists(mysqli $db, string $table): bool
{
    $safe = $db->real_escape_string($table);
    $row = pv2AuditOne($db, "SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$safe}'");
    return (int) ($row['total'] ?? 0) > 0;
}

function pv2AuditCount(mysqli $db, string $table, string $where): int
{
    if (!pv2AuditTableExists($db, $table)) {
        return 0;
    }
    $row = pv2AuditOne($db, "SELECT COUNT(*) AS total FROM `{$table}` WHERE {$where}");
    return (int) ($row['total'] ?? 0);
}

$databaseRow = pv2AuditOne($db, "SELECT DATABASE() AS database_name, @@hostname AS database_host");
$environment = defined('ENVIRONMENT') ? (string) ENVIRONMENT : 'unknown';
$databaseName = (string) ($databaseRow['database_name'] ?? '');
$databaseHost = strtolower((string) ($databaseRow['database_host'] ?? ''));
$looksLocal = in_array(strtolower($environment), array('development', 'testing', 'test'), true)
    || in_array($databaseHost, array('localhost', '127.0.0.1', '::1'), true)
    || strpos(strtolower($databaseName), 'test') !== false
    || strpos(strtolower($databaseName), 'demo') !== false;

$report = array(
    'generated_at' => date('c'),
    'read_only' => true,
    'brand_id' => $brandId,
    'environment' => array(
        'app_environment' => $environment,
        'database_name' => $databaseName,
        'database_host' => $databaseHost,
        'looks_local_or_demo' => $looksLocal,
        'destructive_reset_permitted' => false,
        'reason' => 'Audit never authorizes deletion. Demo ownership of each financial run must be proven separately.',
    ),
    'salary_integrity' => array(),
    'months' => array(),
);

$brand = (int) $brandId;
$report['salary_integrity'] = array(
    'total_rows' => pv2AuditCount($db, 'hrms_employee_salary_structures', "brand_id = {$brand}"),
    'active_rows' => pv2AuditCount($db, 'hrms_employee_salary_structures', "brand_id = {$brand} AND status = 'active'"),
    'archived_or_inactive_rows' => pv2AuditCount($db, 'hrms_employee_salary_structures', "brand_id = {$brand} AND status <> 'active'"),
    'zero_or_null_monthly_gross' => pv2AuditCount($db, 'hrms_employee_salary_structures', "brand_id = {$brand} AND status = 'active' AND COALESCE(monthly_gross, 0) <= 0"),
    'orphan_user_links' => (int) (pv2AuditOne($db,
        "SELECT COUNT(*) AS total FROM hrms_employee_salary_structures s
         LEFT JOIN hrms_users u ON u.id = s.user_id AND u.brand_id = s.brand_id
         WHERE s.brand_id = {$brand} AND u.id IS NULL"
    )['total'] ?? 0),
    'overlapping_active_employee_assignments' => pv2AuditAll($db,
        "SELECT user_id, COUNT(*) AS rows_count
         FROM hrms_employee_salary_structures
         WHERE brand_id = {$brand} AND status = 'active'
         GROUP BY user_id HAVING COUNT(*) > 1 ORDER BY user_id"
    ),
    'salary_like_tables' => pv2AuditAll($db,
        "SELECT TABLE_NAME AS table_name
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
           AND (TABLE_NAME LIKE '%salary%' OR TABLE_NAME LIKE '%payroll%' OR TABLE_NAME LIKE '%wage%')
         ORDER BY TABLE_NAME"
    ),
    'assignment_rows' => pv2AuditAll($db,
        "SELECT s.id, s.user_id, u.employee_code, u.display_name, u.factor_user_id, u.external_user_id,
                s.employee_code_snapshot, s.employee_name_snapshot, s.status, s.monthly_gross,
                s.effective_from, s.effective_to
         FROM hrms_employee_salary_structures s
         LEFT JOIN hrms_users u ON u.id = s.user_id AND u.brand_id = s.brand_id
         WHERE s.brand_id = {$brand}
         ORDER BY s.user_id, s.effective_from, s.id"
    ),
);

foreach (array('2026-08-01', '2026-09-01', '2026-10-01') as $month) {
    $monthSql = $db->real_escape_string($month);
    $monthEnd = date('Y-m-t', strtotime($month));
    $employees = $payroll->getStandalonePayrollReadinessEmployees($brandId, $month);
    $prerequisites = $payroll->getPayrollReviewPrerequisites($brandId, $month);

    $missingSalary = array();
    $missingAttendance = array();
    foreach ($employees as $employee) {
        if ((int) ($employee['salary_structure_id'] ?? 0) <= 0) {
            $userId = (int) ($employee['employee_id'] ?? 0);
            $history = pv2AuditAll($db,
                "SELECT id, status, monthly_gross, effective_from, effective_to
                 FROM hrms_employee_salary_structures
                 WHERE brand_id = {$brand} AND user_id = {$userId}
                 ORDER BY effective_from DESC, id DESC"
            );
            $missingSalary[] = array(
                'employee_id' => $userId,
                'employee_code' => (string) ($employee['employee_code'] ?? ''),
                'display_name' => (string) ($employee['display_name'] ?? ''),
                'salary_history' => $history,
            );
        }
        if (!in_array((string) ($employee['attendance_status'] ?? ''), array('calculated', 'locked'), true)) {
            $missingAttendance[] = array(
                'employee_id' => (int) ($employee['employee_id'] ?? 0),
                'employee_code' => (string) ($employee['employee_code'] ?? ''),
                'display_name' => (string) ($employee['display_name'] ?? ''),
                'summary_id' => (int) ($employee['attendance_summary_id'] ?? 0),
                'summary_status' => (string) ($employee['attendance_status'] ?? ''),
            );
        }
    }

    $runs = pv2AuditAll($db,
        "SELECT r.id, r.status, r.approval_status, r.erp_status, r.payment_status,
                r.total_employees, r.gross_total, r.deduction_total, r.net_payable_total,
                r.payment_date, r.payment_reference, r.payment_source, r.created_at, r.updated_at
         FROM hrms_payroll_runs r
         WHERE r.brand_id = {$brand} AND r.payroll_month = '{$monthSql}'
         ORDER BY r.id"
    );
    foreach ($runs as &$run) {
        $runId = (int) $run['id'];
        $run['dependent_counts'] = array(
            'items' => pv2AuditCount($db, 'hrms_payroll_run_items', "brand_id = {$brand} AND payroll_run_id = {$runId}"),
            'item_components' => pv2AuditCount($db, 'hrms_payroll_run_item_components', "brand_id = {$brand} AND payroll_run_id = {$runId}"),
            'payslips' => pv2AuditCount($db, 'hrms_payslips', "brand_id = {$brand} AND payroll_run_id = {$runId}"),
            'erp_exports' => pv2AuditCount($db, 'hrms_payroll_erp_exports', "brand_id = {$brand} AND payroll_run_id = {$runId}"),
            'audit_rows' => pv2AuditCount($db, 'hrms_payroll_audit_logs', "brand_id = {$brand} AND payroll_run_id = {$runId}"),
            'applied_inputs' => pv2AuditCount($db, 'hrms_payroll_adjustments', "brand_id = {$brand} AND applied_payroll_run_id = {$runId}"),
        );
        $run['protected_financial_evidence'] = in_array(strtolower((string) ($run['status'] ?? '')), array('locked', 'paid', 'completed', 'sent_to_erp', 'erp_processing', 'erp_confirmed', 'partially_paid'), true)
            || strtolower((string) ($run['payment_status'] ?? '')) === 'paid'
            || $run['dependent_counts']['payslips'] > 0
            || $run['dependent_counts']['erp_exports'] > 0;
        $run['demo_ownership_proven'] = false;
    }
    unset($run);

    $inputStats = pv2AuditAll($db,
        "SELECT status, COUNT(*) AS total, COALESCE(SUM(amount),0) AS amount_total
         FROM hrms_payroll_adjustments
         WHERE brand_id = {$brand} AND payroll_month = '{$monthSql}'
         GROUP BY status ORDER BY status"
    );

    $report['months'][] = array(
        'month' => substr($month, 0, 7),
        'eligible_employees' => count($employees),
        'salary_configured' => count($employees) - count($missingSalary),
        'salary_missing' => count($missingSalary),
        'attendance_summary_ready' => count($employees) - count($missingAttendance),
        'attendance_summary_missing_or_unready' => count($missingAttendance),
        'attendance_unresolved_cases' => (int) ($prerequisites['attendance_unresolved_cases'] ?? 0),
        'missing_salary_employees' => $missingSalary,
        'missing_or_unready_attendance_employees' => $missingAttendance,
        'payroll_inputs' => $inputStats,
        'runs' => $runs,
        'calendar_end' => $monthEnd,
    );
}

echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
