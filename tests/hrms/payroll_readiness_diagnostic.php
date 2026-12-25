<?php

/** Read-only attendance evidence breakdown for Payroll V2. */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
define('FCPATH', $root . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

$brandId = max(1, (int) ($argv[1] ?? 1));
$months = array_slice($argv, 2);
if (!$months) {
    $months = array('2026-08-01', '2026-09-01', '2026-10-01');
}
$db = \Config\HRMS_Database::connect();
$attendance = new \App\Models\HRMS\HRMSAttendanceModel();
$report = array('read_only' => true, 'brand_id' => $brandId, 'months' => array());
foreach ($months as $month) {
    $monthStart = date('Y-m-01', strtotime($month));
    $monthEnd = date('Y-m-t', strtotime($month));
    $readiness = $attendance->getMonthlyPayrollReadiness($brandId, $monthStart);
    $safeStart = $db->real_escape_string($monthStart);
    $safeEnd = $db->real_escape_string($monthEnd);
    $result = $db->query("SELECT status, source, COUNT(*) AS total FROM hrms_daily_attendance WHERE brand_id = {$brandId} AND attendance_date BETWEEN '{$safeStart}' AND '{$safeEnd}' GROUP BY status, source ORDER BY status, source");
    $dailyRows = array();
    while ($result && ($row = $result->fetch_assoc())) {
        $dailyRows[] = $row;
    }
    $report['months'][$monthStart] = array(
        'summary_count' => (int) ($readiness['summary_count'] ?? 0),
        'missing_summaries' => (int) ($readiness['missing_summaries'] ?? 0),
        'pending_corrections' => (int) ($readiness['pending_corrections'] ?? 0),
        'pending_leave_ot_requests' => (int) ($readiness['pending_leave_ot_requests'] ?? 0),
        'authorized_ot_awaiting_finalization' => (int) ($readiness['authorized_ot_awaiting_finalization'] ?? 0),
        'employees_missing_raw_attendance' => (int) ($readiness['employees_missing_raw_attendance'] ?? 0),
        'unresolved_items' => (int) ($readiness['unresolved_items'] ?? 0),
        'unresolved_employee_codes' => array_map(static function (array $row): string {
            return (string) ($row['employee_code'] ?? '');
        }, $readiness['unresolved_employees'] ?? array()),
        'daily_status_sources' => $dailyRows,
    );
}
echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
