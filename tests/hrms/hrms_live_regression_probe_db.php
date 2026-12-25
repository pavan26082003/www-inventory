<?php
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';
use Config\HRMS_Database;

$db = HRMS_Database::connect();
echo "DB: " . $db->host_info . PHP_EOL;

$tables = array('hrms_users', 'hrms_daily_attendance', 'hrms_attendance_punches', 'hrms_location_attendance_events');
foreach ($tables as $t) {
    $r = $db->query("SHOW TABLES LIKE '{$t}'");
    echo $t . ': ' . (($r && $r->num_rows) ? 'yes' : 'no') . PHP_EOL;
}

$r = $db->query("SELECT COUNT(*) AS c FROM hrms_users");
if ($r) {
    echo 'hrms_users count: ' . ($r->fetch_assoc()['c'] ?? '?') . PHP_EOL;
} else {
    echo 'hrms_users query error: ' . $db->error . PHP_EOL;
}

$r = $db->query("SELECT id, external_user_id, factor_user_id, employee_code, display_name, can_login, status
 FROM hrms_users WHERE brand_id=1 AND status='active' ORDER BY id LIMIT 10");
if ($r) {
    while ($row = $r->fetch_assoc()) {
        echo json_encode($row) . PHP_EOL;
    }
} else {
    echo 'users list error: ' . $db->error . PHP_EOL;
}
