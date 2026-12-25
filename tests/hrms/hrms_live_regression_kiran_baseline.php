<?php
require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';
use Config\HRMS_Database;
$db = HRMS_Database::connect();
$uid = 93;
$date = date('Y-m-d');
foreach (array(
    "SELECT * FROM hrms_location_attendance_events WHERE brand_id=1 AND user_id={$uid} AND attendance_date='{$date}'",
    "SELECT * FROM hrms_attendance_punches WHERE brand_id=1 AND user_id={$uid} AND DATE(punch_time)='{$date}'",
    "SELECT * FROM hrms_daily_attendance WHERE brand_id=1 AND user_id={$uid} AND attendance_date='{$date}'",
) as $sql) {
    echo $sql . PHP_EOL;
    $r = $db->query($sql);
    while ($row = $r->fetch_assoc()) echo json_encode($row) . PHP_EOL;
    echo "---\n";
}
