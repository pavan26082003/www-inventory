<?php
/**
 * Demo attendance diagnostics + apply for a date.
 * Usage: php tests/attendance/diag_demo_date.php [YYYY-MM-DD]
 */
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\HRMSAttendanceModel;
use App\Services\HRMS\Attendance\AttendanceDemoService;
use Config\HRMS_Database;
use Config\HRMS_Attendance;

$date = isset($argv[1]) ? $argv[1] : date('Y-m-d');
$brandId = 1;
$code = 'TMDEMO-SYNC-001';

$db = HRMS_Database::connect();
$model = new HRMSAttendanceModel();
$demo = new AttendanceDemoService($model);

echo "=== DEMO ATTENDANCE DIAG {$date} ===\n";
echo "demo_mode_enabled: " . (HRMS_Attendance::isDemoModeEnabled() ? 'true' : 'false') . "\n";
echo "requested_date: {$date}\n";
echo "resolved_today_date: " . date('Y-m-d') . "\n";
echo "application timezone: " . date_default_timezone_get() . "\n";
echo "php_version: " . PHP_VERSION . "\n";

$user = null;
$stmt = $db->prepare("SELECT id, employee_code, display_name FROM hrms_users WHERE brand_id=? AND (employee_code=? OR display_name LIKE ?) LIMIT 5");
$like = 'Anil Kumar%';
$stmt->bind_param('iss', $brandId, $code, $like);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    echo "employee: id={$row['id']} code={$row['employee_code']} name={$row['display_name']} pattern_idx=" . ((int)$row['id'] % 8) . "\n";
    if ($row['employee_code'] === $code || $user === null) {
        $user = $row;
    }
}
$stmt->close();

if (!$user) {
    echo "Employee not found\n";
    exit(1);
}
$userId = (int) $user['id'];

function punchStats(mysqli $db, int $brandId, int $userId, string $date): array
{
    $stmt = $db->prepare("SELECT id, punch_type, punch_time, punch_source, external_punch_id FROM hrms_attendance_punches WHERE brand_id=? AND user_id=? AND DATE(punch_time)=? ORDER BY punch_time");
    $stmt->bind_param('iis', $brandId, $userId, $date);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

function dailyRow(mysqli $db, int $brandId, int $userId, string $date): array
{
    $stmt = $db->prepare("SELECT id, status, source, check_in_at, check_out_at, work_minutes, late_minutes, notes, is_manual, is_correction_applied FROM hrms_daily_attendance WHERE brand_id=? AND user_id=? AND attendance_date=? LIMIT 1");
    $stmt->bind_param('iis', $brandId, $userId, $date);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc() ?: array();
    $stmt->close();
    return $row;
}

$prev = date('Y-m-d', strtotime($date . ' -1 day'));
echo "\n--- BEFORE FIX / CURRENT STATE ---\n";
echo "PREV {$prev} punches:\n";
foreach (punchStats($db, $brandId, $userId, $prev) as $p) {
    echo "  #{$p['id']} {$p['punch_type']} {$p['punch_time']} src={$p['punch_source']} ext={$p['external_punch_id']}\n";
}
$dPrev = dailyRow($db, $brandId, $userId, $prev);
echo "PREV daily: status=" . ($dPrev['status'] ?? 'NONE') . " in=" . ($dPrev['check_in_at'] ?? '') . " out=" . ($dPrev['check_out_at'] ?? '') . " src=" . ($dPrev['source'] ?? '') . " notes=" . substr((string)($dPrev['notes'] ?? ''), 0, 80) . "\n";

echo "DATE {$date} punches BEFORE:\n";
foreach (punchStats($db, $brandId, $userId, $date) as $p) {
    echo "  #{$p['id']} {$p['punch_type']} {$p['punch_time']} src={$p['punch_source']} ext={$p['external_punch_id']}\n";
}
$dBefore = dailyRow($db, $brandId, $userId, $date);
echo "DATE daily BEFORE: status=" . ($dBefore['status'] ?? 'NONE') . " in=" . ($dBefore['check_in_at'] ?? '') . " out=" . ($dBefore['check_out_at'] ?? '') . " src=" . ($dBefore['source'] ?? '') . " notes=" . substr((string)($dBefore['notes'] ?? ''), 0, 100) . "\n";

echo "\n--- APPLY DEMO ---\n";
$result = $demo->backfillForDate($brandId, $date);
echo json_encode($result, JSON_PRETTY_PRINT) . "\n";

echo "\n--- AFTER ---\n";
echo "DATE {$date} punches AFTER:\n";
foreach (punchStats($db, $brandId, $userId, $date) as $p) {
    echo "  #{$p['id']} {$p['punch_type']} {$p['punch_time']} src={$p['punch_source']} ext={$p['external_punch_id']}\n";
}
$dAfter = dailyRow($db, $brandId, $userId, $date);
echo "DATE daily AFTER: status=" . ($dAfter['status'] ?? 'NONE') . " in=" . ($dAfter['check_in_at'] ?? '') . " out=" . ($dAfter['check_out_at'] ?? '') . " src=" . ($dAfter['source'] ?? '') . " notes=" . substr((string)($dAfter['notes'] ?? ''), 0, 100) . "\n";

echo "\n--- IDEMPOTENT REPEAT ---\n";
$result2 = $demo->backfillForDate($brandId, $date);
echo "created=" . ($result2['demo_punches_created'] ?? 0) . " skipped=" . ($result2['demo_punches_skipped'] ?? 0) . "\n";
$punchesAfter2 = punchStats($db, $brandId, $userId, $date);
echo "punch_count=" . count($punchesAfter2) . "\n";
