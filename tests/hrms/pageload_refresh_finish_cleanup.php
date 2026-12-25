<?php
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';
use Config\HRMS_Database;
$db = HRMS_Database::connect();

foreach (array(63, 64) as $id) {
    $r = $db->query('SELECT id, summary_json, status FROM hrms_external_attendance_sync_runs WHERE id=' . (int) $id)->fetch_assoc();
    echo 'before ' . json_encode($r) . PHP_EOL;
    if (!$r) {
        continue;
    }
    $sum = (string) $r['summary_json'];
    if (strpos($sum, '300102') !== false || strpos($sum, 'Mock offline') !== false || strpos($sum, '3000') !== false) {
        $db->query('DELETE FROM hrms_external_attendance_sync_runs WHERE id=' . (int) $id);
        echo "deleted {$id} affected=" . $db->affected_rows . PHP_EOL;
    }
}

$checks = array(
    'punches' => "SELECT COUNT(*) c FROM hrms_attendance_punches WHERE external_punch_id LIKE 'attendance_device_db_PAGELOAD_REFRESH_E2E_20260825_%' OR device_identifier='PAGELOAD_REFRESH_TEST_DEVICE'",
    'imports' => "SELECT COUNT(*) c FROM hrms_external_attendance_imports WHERE external_record_id LIKE 'PAGELOAD_REFRESH_E2E_20260825_%'",
    'daily' => "SELECT COUNT(*) c FROM hrms_daily_attendance WHERE user_id IN (3,4,5,7) AND attendance_date IN ('2026-08-30','2026-08-29')",
    'device' => "SELECT COUNT(*) c FROM hrms_external_device_mappings WHERE external_device_id='PAGELOAD_REFRESH_TEST_DEVICE'",
    'sync_mock_offline_or_3000' => "SELECT COUNT(*) c FROM hrms_external_attendance_sync_runs WHERE brand_id=1 AND started_at >= CURDATE() AND (summary_json LIKE '%3000%' OR summary_json LIKE '%Mock offline%' OR summary_json LIKE '%PAGELOAD_REFRESH%')",
);
foreach ($checks as $k => $sql) {
    echo $k . '=' . $db->query($sql)->fetch_assoc()['c'] . PHP_EOL;
}

$users = $db->query("SELECT id, factor_user_id, employee_code, display_name, status FROM hrms_users WHERE id IN (3,4,5,7) ORDER BY id");
while ($u = $users->fetch_assoc()) {
    echo 'user ' . json_encode($u) . PHP_EOL;
}
