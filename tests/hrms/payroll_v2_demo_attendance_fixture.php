<?php

/**
 * Controlled, idempotent Payroll V2 attendance fixture generator.
 *
 * Preview (always read-only):
 *   php tests/hrms/payroll_v2_demo_attendance_fixture.php --brand=1
 *
 * Execute only on an explicitly identified development/test/demo database:
 *   php tests/hrms/payroll_v2_demo_attendance_fixture.php --brand=1 --execute --confirm=SEED_PAYROLL_V2_DEMO
 *
 * Existing daily attendance is never overwritten. Generated rows use normal
 * Attendance model validation and are tagged PAYROLL_V2_DEMO_FIXTURE.
 * PHP 7.4 compatible.
 */

declare(strict_types=1);

$root = dirname(__DIR__, 2);
define('FCPATH', $root . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Models\HRMS\HRMSAttendanceModel;
use App\Models\HRMS\HRMSOrganizationModel;
use App\Models\HRMS\HRMSPayrollModel;

function pv2FixtureArgs(array $argv): array
{
    $args = array('brand' => 1, 'actor' => 0, 'months' => array('2026-08', '2026-09', '2026-10'), 'execute' => false, 'confirm' => '', 'simulate_full_month' => false);
    foreach (array_slice($argv, 1) as $arg) {
        if ($arg === '--execute') $args['execute'] = true;
        elseif ($arg === '--simulate-full-month') $args['simulate_full_month'] = true;
        elseif (strpos($arg, '--brand=') === 0) $args['brand'] = max(1, (int) substr($arg, 8));
        elseif (strpos($arg, '--actor=') === 0) $args['actor'] = max(0, (int) substr($arg, 8));
        elseif (strpos($arg, '--months=') === 0) $args['months'] = array_values(array_filter(array_map('trim', explode(',', substr($arg, 9)))));
        elseif (strpos($arg, '--confirm=') === 0) $args['confirm'] = (string) substr($arg, 10);
    }
    return $args;
}

function pv2FixtureAll(mysqli $db, string $sql): array
{
    $result = $db->query($sql);
    if (!$result) throw new RuntimeException($db->error);
    $rows = array();
    while ($row = $result->fetch_assoc()) $rows[] = $row;
    return $rows;
}

function pv2FixtureColumns(mysqli $db, string $table): array
{
    $safe = $db->real_escape_string($table);
    $rows = pv2FixtureAll($db, "SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='{$safe}'");
    $columns = array();
    foreach ($rows as $row) $columns[(string) $row['COLUMN_NAME']] = true;
    return $columns;
}

function pv2FixtureTime(string $value, string $fallback): string
{
    return preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d/', $value) ? substr($value, 0, 5) : $fallback;
}

function pv2FixtureAddMinutes(string $clock, int $minutes): string
{
    return date('H:i', strtotime('2000-01-01 ' . $clock . ':00 +' . $minutes . ' minutes'));
}

$args = pv2FixtureArgs($argv);
$brandId = (int) $args['brand'];
$actorId = (int) $args['actor'];
$db = \Config\HRMS_Database::connect();
$payroll = new HRMSPayrollModel();
$attendance = new HRMSAttendanceModel();
$organization = new HRMSOrganizationModel();
$server = pv2FixtureAll($db, 'SELECT DATABASE() AS database_name, @@hostname AS database_host')[0] ?? array();
$environment = defined('ENVIRONMENT') ? strtolower((string) ENVIRONMENT) : 'unknown';
$databaseName = strtolower((string) ($server['database_name'] ?? ''));
$databaseHost = strtolower((string) ($server['database_host'] ?? ''));
$nonProductionEnvironment = in_array($environment, array('development', 'testing', 'test'), true);
$localDatabase = in_array($databaseHost, array('localhost', '127.0.0.1', '::1'), true)
    || strpos($databaseName, 'demo') !== false
    || strpos($databaseName, 'test') !== false
    || is_file(FCPATH . '.hrms-demo-environment');
$today = date('Y-m-d');
$dailyColumns = pv2FixtureColumns($db, 'hrms_daily_attendance');
$existing = array();
$existingRows = pv2FixtureAll($db, "SELECT user_id,attendance_date FROM hrms_daily_attendance WHERE brand_id={$brandId} AND attendance_date BETWEEN '2026-08-01' AND '2026-10-31'");
foreach ($existingRows as $row) $existing[(int) $row['user_id'] . '|' . (string) $row['attendance_date']] = true;

$plansByDate = array();
$summary = array();
foreach ($args['months'] as $monthKey) {
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthKey)) throw new InvalidArgumentException('Invalid month: ' . $monthKey);
    $monthStart = $monthKey . '-01';
    $monthEnd = date('Y-m-t', strtotime($monthStart));
    if (!$args['simulate_full_month'] && $monthStart <= $today && $monthEnd > $today) $monthEnd = $today;
    if ($monthStart > $today && !$args['simulate_full_month']) {
        $summary[$monthKey] = array('eligible' => 0, 'planned' => 0, 'preserved_existing' => 0, 'status_mix' => array(), 'end_date' => $monthEnd, 'skipped_future_month' => true);
        continue;
    }
    $employees = $payroll->getStandalonePayrollReadinessEmployees($brandId, $monthStart);
    $monthSummary = array('eligible' => count($employees), 'planned' => 0, 'preserved_existing' => 0, 'status_mix' => array(), 'end_date' => $monthEnd, 'skipped_future_month' => false);
    foreach ($employees as $employee) {
        $userId = (int) ($employee['employee_id'] ?? 0);
        $employeeStart = max($monthStart, (string) ($employee['joining_date'] ?: $monthStart));
        $employeeEnd = $monthEnd;
        if (!empty($employee['exit_date']) && (string) $employee['exit_date'] < $employeeEnd) $employeeEnd = (string) $employee['exit_date'];
        if ($userId <= 0 || $employeeStart > $employeeEnd) continue;
        for ($date = $employeeStart; $date <= $employeeEnd; $date = date('Y-m-d', strtotime($date . ' +1 day'))) {
            $key = $userId . '|' . $date;
            if (isset($existing[$key])) {
                $monthSummary['preserved_existing']++;
                continue;
            }
            $setup = $organization->getEffectiveAttendanceSetup($brandId, $userId, $date);
            $calendarStatus = (string) ($setup['calendar']['status'] ?? 'working_day');
            $hash = (int) sprintf('%u', crc32($key));
            $leaveType = '';
            if (in_array($calendarStatus, array('holiday', 'week_off'), true)) $status = $calendarStatus;
            elseif ($hash % 29 === 0) { $status = 'on_leave'; $leaveType = 'unpaid_leave'; }
            elseif ($hash % 23 === 0) { $status = 'on_leave'; $leaveType = 'paid_leave'; }
            elseif ($hash % 19 === 0) $status = 'absent';
            elseif ($hash % 13 === 0) $status = 'half_day';
            else $status = 'present';

            $shiftStart = pv2FixtureTime((string) ($setup['shift']['start_time'] ?? ''), '09:00');
            $shiftEnd = pv2FixtureTime((string) ($setup['shift']['end_time'] ?? ''), '18:00');
            $item = array(
                'user_id' => $userId,
                'attendance_date' => $date,
                'status' => $status,
                'shift_id' => (int) ($setup['shift']['id'] ?? 0),
                'reason' => 'PAYROLL_V2_DEMO_FIXTURE controlled local attendance data',
                'notes' => 'PAYROLL_V2_DEMO_FIXTURE ' . $monthKey,
                '_leave_type' => $leaveType,
                '_approved_ot_minutes' => 0,
                '_approved_ot_multiplier' => 0,
            );
            if (in_array($status, array('present', 'half_day'), true)) {
                $item['check_in_time'] = $shiftStart;
                $item['check_out_time'] = $status === 'half_day' ? pv2FixtureAddMinutes($shiftStart, 300) : $shiftEnd;
                $otConfig = (array) ($setup['overtime_policy']['config'] ?? array());
                if ($status === 'present' && $hash % 11 === 0 && !empty($otConfig['overtime_enabled'])) {
                    $item['_approved_ot_minutes'] = max(30, (int) ($otConfig['minimum_overtime_minutes'] ?? 60));
                    $item['_approved_ot_multiplier'] = (float) ($otConfig['hourly_multiplier'] ?? 1.5);
                    $item['check_out_time'] = pv2FixtureAddMinutes($shiftEnd, (int) $item['_approved_ot_minutes']);
                }
            }
            $plansByDate[$date][] = $item;
            $monthSummary['planned']++;
            $summaryStatus = $status === 'on_leave' && $leaveType !== '' ? $leaveType : $status;
            $monthSummary['status_mix'][$summaryStatus] = (int) ($monthSummary['status_mix'][$summaryStatus] ?? 0) + 1;
            if ($item['_approved_ot_minutes'] > 0) $monthSummary['status_mix']['approved_overtime'] = (int) ($monthSummary['status_mix']['approved_overtime'] ?? 0) + 1;
        }
    }
    ksort($monthSummary['status_mix']);
    $summary[$monthKey] = $monthSummary;
}

$safetyErrors = array();
if (!$nonProductionEnvironment) $safetyErrors[] = 'CI environment is not development/testing.';
if (!$localDatabase) $safetyErrors[] = 'Database is not explicitly identified as local/test/demo.';
if ($args['execute'] && $args['confirm'] !== 'SEED_PAYROLL_V2_DEMO') $safetyErrors[] = 'Execution confirmation token is missing or invalid.';
if ($args['simulate_full_month'] && (!$nonProductionEnvironment || !$localDatabase)) $safetyErrors[] = 'Full-month simulation is allowed only in explicit local test mode.';

$result = array(
    'mode' => $args['execute'] ? 'execute' : 'preview',
    'mutated' => false,
    'environment' => array('app' => $environment, 'database' => $databaseName, 'host' => $databaseHost),
    'today' => $today,
    'future_dates_created' => false,
    'existing_rows_preserved' => true,
    'months' => $summary,
    'safety_errors' => $safetyErrors,
);
if (!$args['execute']) {
    $result['decision'] = $safetyErrors ? 'BLOCKED: preview only; no attendance changed.' : 'Preview complete. Execute requires the explicit confirmation token.';
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(0);
}
if ($safetyErrors) {
    $result['decision'] = 'BLOCKED: no attendance changed.';
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(2);
}

$created = 0;
$failed = array();
ksort($plansByDate);
foreach ($plansByDate as $date => $items) {
    $publicItems = array();
    $metadata = array();
    foreach ($items as $item) {
        $metadata[(int) $item['user_id']] = array(
            'leave_type' => $item['_leave_type'],
            'approved_ot_minutes' => $item['_approved_ot_minutes'],
            'approved_ot_multiplier' => $item['_approved_ot_multiplier'],
        );
        unset($item['_leave_type'], $item['_approved_ot_minutes'], $item['_approved_ot_multiplier']);
        $publicItems[] = $item;
    }
    $dayResult = $attendance->bulkSaveManualAttendance($brandId, $publicItems, array(
        'attendance_date' => $date,
        'entry_mode' => 'bulk_import',
        'source' => 'bulk_import',
        'remarks' => 'PAYROLL_V2_DEMO_FIXTURE controlled local data',
        'admin_user_id' => $actorId,
    ));
    foreach ((array) ($dayResult['results'] ?? array()) as $rowResult) {
        if (empty($rowResult['success'])) {
            $failed[] = array('date' => $date, 'user_id' => (int) ($rowResult['user_id'] ?? 0), 'message' => (string) ($rowResult['message'] ?? 'Unknown failure'));
            continue;
        }
        $dailyId = (int) ($rowResult['daily_attendance_id'] ?? 0);
        $userId = (int) ($rowResult['user_id'] ?? 0);
        if ($dailyId <= 0) continue;
        $updates = array();
        if (isset($dailyColumns['attendance_source_key'])) $updates[] = "attendance_source_key='payroll_v2_demo_fixture'";
        if (isset($dailyColumns['evidence_status'])) $updates[] = "evidence_status='verified'";
        if (isset($dailyColumns['leave_type']) && !empty($metadata[$userId]['leave_type'])) {
            $leaveType = $db->real_escape_string((string) $metadata[$userId]['leave_type']);
            $updates[] = "leave_type='{$leaveType}'";
            if (isset($dailyColumns['leave_day_units'])) $updates[] = 'leave_day_units=1.00';
            if (isset($dailyColumns['payroll_treatment'])) $updates[] = $leaveType === 'unpaid_leave' ? "payroll_treatment='lop'" : "payroll_treatment='paid'";
        }
        $otMinutes = (int) ($metadata[$userId]['approved_ot_minutes'] ?? 0);
        if ($otMinutes > 0 && isset($dailyColumns['approved_overtime_minutes'])) {
            $updates[] = 'approved_overtime_minutes=' . $otMinutes;
            if (isset($dailyColumns['approved_overtime_multiplier'])) $updates[] = 'approved_overtime_multiplier=' . (float) ($metadata[$userId]['approved_ot_multiplier'] ?? 1.5);
            if (isset($dailyColumns['overtime_approval_note'])) $updates[] = "overtime_approval_note='PAYROLL_V2_DEMO_FIXTURE approved overtime'";
        }
        if ($updates) {
            $db->query('UPDATE hrms_daily_attendance SET ' . implode(',', $updates) . " WHERE id={$dailyId} AND brand_id={$brandId}");
            if ($db->errno) throw new RuntimeException($db->error);
        }
        $created++;
    }
}
foreach ($args['months'] as $monthKey) $attendance->prepareMonthlyAttendanceForPayroll($brandId, $monthKey . '-01', $actorId > 0 ? $actorId : null);

$result['mutated'] = $created > 0;
$result['created_daily_rows'] = $created;
$result['failed_rows'] = $failed;
$result['decision'] = $failed ? 'Completed with failures; review failed_rows.' : 'Demo attendance created and monthly summaries rebuilt from daily evidence.';
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
