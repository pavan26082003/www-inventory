<?php
require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';
$db = Config\HRMS_Database::connect();
$r = $db->query('SHOW CREATE VIEW hrms_v_daily_attendance');
$row = $r->fetch_assoc();
$sql = $row['Create View'] ?? '';
file_put_contents(dirname(__DIR__) . '/writable/logs/hrms_v_daily_attendance_view.sql', $sql);
echo $sql;
