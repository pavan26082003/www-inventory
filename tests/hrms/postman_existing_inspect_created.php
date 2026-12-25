<?php
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';
use Config\HRMS_Database;
$db = HRMS_Database::connect();

echo "=== monthly ===\n";
$r = $db->query("SELECT id, user_id, attendance_month, present_days, absent_days, late_days, updated_at, created_at FROM hrms_monthly_attendance_summaries WHERE id IN (52,53,54,55)");
while ($x = $r->fetch_assoc()) {
    echo json_encode($x) . PHP_EOL;
}

echo "=== sync_runs cols ===\n";
$r = $db->query('SHOW COLUMNS FROM hrms_external_attendance_sync_runs');
while ($x = $r->fetch_assoc()) {
    echo $x['Field'] . ' ';
}
echo "\n=== recent sync runs ===\n";
$r = $db->query('SELECT * FROM hrms_external_attendance_sync_runs ORDER BY id DESC LIMIT 8');
while ($x = $r->fetch_assoc()) {
    echo json_encode($x) . PHP_EOL;
}

echo "=== punches sample ===\n";
$r = $db->query("SELECT id, user_id, punch_type, punch_time, external_punch_id FROM hrms_attendance_punches WHERE id BETWEEN 171 AND 177");
while ($x = $r->fetch_assoc()) {
    echo json_encode($x) . PHP_EOL;
}
