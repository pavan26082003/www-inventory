<?php

/**
 * Read-only Attendance -> Payroll data-quality report.
 *
 * Usage:
 *   php tests/hrms/attendance_payroll_data_quality.php [brand_id] [months]
 * Example:
 *   php tests/hrms/attendance_payroll_data_quality.php 1 3
 */

$root = dirname(__DIR__, 2);
define('FCPATH', $root . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Models\HRMS\HRMSAttendanceModel;

$brandId = max(1, (int) ($argv[1] ?? 1));
$monthCount = min(12, max(1, (int) ($argv[2] ?? 3)));
$db = \Config\HRMS_Database::connect();
$attendance = new HRMSAttendanceModel();

function apdq_one(mysqli $db, string $sql): array
{
    $result = $db->query($sql);
    return $result ? ($result->fetch_assoc() ?: array()) : array();
}

function apdq_all(mysqli $db, string $sql): array
{
    $result = $db->query($sql);
    $rows = array();
    while ($result && ($row = $result->fetch_assoc())) {
        $rows[] = $row;
    }
    return $rows;
}

$report = array(
    'generated_at' => date('c'),
    'brand_id' => $brandId,
    'read_only' => true,
    'months' => array(),
);

for ($offset = 1; $offset <= $monthCount; $offset++) {
    $month = date('Y-m-01', strtotime('first day of -' . $offset . ' month'));
    $monthEnd = date('Y-m-t', strtotime($month));
    $brand = (int) $brandId;
    $monthSql = $db->real_escape_string($month);
    $monthEndSql = $db->real_escape_string($monthEnd);

    $eligibility = "u.brand_id = {$brand} AND u.user_type = 'employee'
        AND (u.joining_date IS NULL OR u.joining_date <= '{$monthEndSql}')
        AND (u.exit_date IS NULL OR u.exit_date >= '{$monthSql}')
        AND (u.status = 'active' OR (
            u.status IN ('resigned','terminated','retired','contract_completed','internship_completed','separated_absconding','mutually_separated','deceased')
            AND u.exit_date IS NOT NULL AND u.exit_date >= '{$monthSql}'
        ))";

    $employees = apdq_one($db, "SELECT COUNT(*) AS total FROM hrms_users u WHERE {$eligibility}");
    $raw = apdq_one($db, "SELECT COUNT(DISTINCT da.user_id) AS total
        FROM hrms_daily_attendance da
        INNER JOIN hrms_users u ON u.id = da.user_id AND u.brand_id = da.brand_id
        WHERE {$eligibility}
          AND da.attendance_date BETWEEN '{$monthSql}' AND '{$monthEndSql}'
          AND (
            da.check_in_at IS NOT NULL OR da.check_out_at IS NOT NULL
            OR da.source IN ('device','manual','bulk_import','correction')
            OR da.is_manual = 1 OR da.is_correction_applied = 1
            OR da.status IN ('on_leave','week_off','holiday','work_from_home')
            OR da.leave_request_id IS NOT NULL OR da.overtime_request_id IS NOT NULL
            OR NULLIF(da.attendance_source_key, '') IS NOT NULL
          )");
    $summary = apdq_one($db, "SELECT COUNT(DISTINCT ms.user_id) AS total,
            COALESCE(SUM(ms.paid_leave_days),0) AS paid_leave_days,
            COALESCE(SUM(ms.unpaid_leave_days),0) AS unpaid_leave_days,
            COALESCE(SUM(ms.approved_overtime_minutes),0) AS approved_overtime_minutes,
            COALESCE(SUM(ms.full_day_overtime_days),0) AS approved_full_day_overtime_days
        FROM hrms_monthly_attendance_summaries ms
        INNER JOIN hrms_users u ON u.id = ms.user_id AND u.brand_id = ms.brand_id
        WHERE {$eligibility} AND ms.attendance_month = '{$monthSql}'");
    $leaveRecords = apdq_one($db, "SELECT
            COALESCE(SUM(da.status = 'on_leave' AND da.payroll_treatment = 'paid'),0) AS paid,
            COALESCE(SUM(da.status = 'on_leave' AND da.payroll_treatment = 'lop'),0) AS unpaid,
            COALESCE(SUM(da.status = 'half_day'),0) AS half_days,
            COALESCE(SUM(da.approved_overtime_minutes > 0 OR da.approved_full_day_overtime > 0),0) AS approved_ot
        FROM hrms_daily_attendance da
        INNER JOIN hrms_users u ON u.id = da.user_id AND u.brand_id = da.brand_id
        WHERE {$eligibility} AND da.attendance_date BETWEEN '{$monthSql}' AND '{$monthEndSql}'");
    $rebuilt = apdq_one($db, "SELECT COALESCE(SUM(CAST(JSON_UNQUOTE(JSON_EXTRACT(new_data, '$.summaries_recalculated')) AS UNSIGNED)),0) AS total
        FROM hrms_audit_logs
        WHERE brand_id = {$brand} AND action_key = 'attendance.payroll.prepare'
          AND JSON_UNQUOTE(JSON_EXTRACT(new_data, '$.attendance_month')) = '{$monthSql}'");

    $readiness = $attendance->getMonthlyPayrollReadiness($brandId, $month);
    $cases = is_array($readiness['unresolved_employees'] ?? null) ? $readiness['unresolved_employees'] : array();

    $missingSummaries = apdq_all($db, "SELECT u.id AS user_id, u.employee_code, u.display_name
        FROM hrms_users u
        LEFT JOIN hrms_monthly_attendance_summaries ms
          ON ms.brand_id = u.brand_id AND ms.user_id = u.id AND ms.attendance_month = '{$monthSql}'
        WHERE {$eligibility} AND ms.id IS NULL
        ORDER BY u.display_name, u.id");
    foreach ($missingSummaries as $employee) {
        $cases[] = array(
            'user_id' => (int) $employee['user_id'],
            'employee_code' => (string) ($employee['employee_code'] ?? ''),
            'display_name' => (string) ($employee['display_name'] ?? 'Employee'),
            'reason' => 'Monthly attendance summary is missing.',
        );
    }

    $pendingCorrections = apdq_all($db, "SELECT c.id, u.id AS user_id, u.employee_code, u.display_name
        FROM hrms_attendance_corrections c
        INNER JOIN hrms_users u ON u.id = c.user_id AND u.brand_id = c.brand_id
        WHERE {$eligibility} AND c.status = 'pending'
          AND c.attendance_date BETWEEN '{$monthSql}' AND '{$monthEndSql}'");
    foreach ($pendingCorrections as $case) {
        $cases[] = array(
            'user_id' => (int) $case['user_id'],
            'employee_code' => (string) ($case['employee_code'] ?? ''),
            'display_name' => (string) ($case['display_name'] ?? 'Employee'),
            'reason' => 'Attendance correction #' . (int) $case['id'] . ' is pending.',
        );
    }

    $pendingRequests = apdq_all($db, "SELECT req.id, req.request_code, req.request_type, req.status,
            u.id AS user_id, u.employee_code, u.display_name
        FROM hrms_requests req
        INNER JOIN hrms_users u ON u.id = req.user_id AND u.brand_id = req.brand_id
        WHERE {$eligibility} AND req.request_type IN ('leave','overtime')
          AND req.status IN ('pending','under_intake_review','returned_for_information')
          AND COALESCE(req.from_date, req.created_at) <= '{$monthEndSql}'
          AND COALESCE(req.to_date, req.from_date, req.created_at) >= '{$monthSql}'");
    foreach ($pendingRequests as $case) {
        $cases[] = array(
            'user_id' => (int) $case['user_id'],
            'employee_code' => (string) ($case['employee_code'] ?? ''),
            'display_name' => (string) ($case['display_name'] ?? 'Employee'),
            'reason' => ucfirst((string) $case['request_type']) . ' request ' . ((string) ($case['request_code'] ?? '') ?: ('#' . (int) $case['id'])) . ' is ' . str_replace('_', ' ', (string) $case['status']) . '.',
        );
    }

    $report['months'][] = array(
        'month' => substr($month, 0, 7),
        'employee_count' => (int) ($employees['total'] ?? 0),
        'employees_with_source_attendance' => (int) ($raw['total'] ?? 0),
        'employees_with_monthly_summaries' => (int) ($summary['total'] ?? 0),
        'summaries_rebuilt_by_payroll_audit' => (int) ($rebuilt['total'] ?? 0),
        'paid_leave_records' => (int) ($leaveRecords['paid'] ?? 0),
        'paid_leave_days' => (float) ($summary['paid_leave_days'] ?? 0),
        'unpaid_leave_records' => (int) ($leaveRecords['unpaid'] ?? 0),
        'unpaid_leave_days' => (float) ($summary['unpaid_leave_days'] ?? 0),
        'half_day_records' => (int) ($leaveRecords['half_days'] ?? 0),
        'approved_ot_records' => (int) ($leaveRecords['approved_ot'] ?? 0),
        'approved_overtime_minutes' => (int) ($summary['approved_overtime_minutes'] ?? 0),
        'approved_full_day_overtime_days' => (float) ($summary['approved_full_day_overtime_days'] ?? 0),
        'pending_corrections' => (int) ($readiness['pending_corrections'] ?? 0),
        'pending_leave_ot_requests' => (int) ($readiness['pending_leave_ot_requests'] ?? 0),
        'approved_ot_awaiting_finalization' => (int) ($readiness['authorized_ot_awaiting_finalization'] ?? 0),
        'employees_missing_source_attendance' => (int) ($readiness['employees_missing_raw_attendance'] ?? 0),
        'unresolved_cases' => $cases,
    );
}

echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
