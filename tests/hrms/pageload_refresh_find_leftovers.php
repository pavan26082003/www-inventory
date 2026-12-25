<?php
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';
use Config\HRMS_Database;
$db = HRMS_Database::connect();
$PREFIX = 'PAGELOAD_REFRESH_E2E_20260825_';

echo "=== leftover punches/imports/daily/device ===\n";
foreach (array(
    "SELECT COUNT(*) c FROM hrms_attendance_punches WHERE external_punch_id LIKE 'attendance_device_db_{$PREFIX}%' OR device_identifier='PAGELOAD_REFRESH_TEST_DEVICE'",
    "SELECT COUNT(*) c FROM hrms_external_attendance_imports WHERE external_record_id LIKE '{$PREFIX}%'",
    "SELECT COUNT(*) c FROM hrms_daily_attendance WHERE user_id IN (3,4,5,7) AND attendance_date IN ('2026-08-30','2026-08-29')",
    "SELECT COUNT(*) c FROM hrms_external_device_mappings WHERE external_device_id='PAGELOAD_REFRESH_TEST_DEVICE'",
) as $sql) {
    echo $db->query($sql)->fetch_assoc()['c'] . ' :: ' . $sql . PHP_EOL;
}

echo "=== recent sync runs today ===\n";
$r = $db->query("SELECT id, imported_count, failed_count, status, started_at, LEFT(summary_json,180) s FROM hrms_external_attendance_sync_runs WHERE brand_id=1 AND started_at >= CURDATE() ORDER BY id DESC LIMIT 15");
while ($x = $r->fetch_assoc()) {
    echo json_encode($x) . PHP_EOL;
}
