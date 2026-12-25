<?php
require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';
use Config\HRMS_Database;
$db = HRMS_Database::connect();
$r = $db->query("SELECT id, external_user_id, factor_user_id, employee_code, display_name, can_login, status FROM hrms_users WHERE id IN (93,94)");
while ($row = $r->fetch_assoc()) echo json_encode($row) . PHP_EOL;
