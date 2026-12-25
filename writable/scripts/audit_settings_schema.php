<?php
require dirname(dirname(__DIR__)) . '/tests/appraisals/e2e/bootstrap.php';
use Config\HRMS_Database;
$db = HRMS_Database::connect();
$r = $db->query('DESCRIBE hrms_recruitment_settings');
if (!$r) { echo 'ERR '.$db->error."\n"; exit(1); }
while ($row = $r->fetch_assoc()) echo $row['Field']."\t".$row['Type']."\n";
echo "\nROWS:\n";
$r2 = $db->query('SELECT id, brand_id, setting_group, setting_key, status, LEFT(value_json,180) v FROM hrms_recruitment_settings LIMIT 20');
if (!$r2) { echo 'ERR2 '.$db->error."\n"; exit(1); }
while ($row = $r2->fetch_assoc()) echo json_encode($row)."\n";
