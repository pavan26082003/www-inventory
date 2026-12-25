<?php
require dirname(dirname(__DIR__)) . '/tests/appraisals/e2e/bootstrap.php';
use Config\HRMS_Database;
$db = HRMS_Database::connect();
$r = $db->query("SELECT setting_group, setting_key, status, LEFT(value_json,200) v FROM hrms_recruitment_settings WHERE brand_id=1");
while ($row = $r->fetch_assoc()) echo "{$row['setting_group']}/{$row['setting_key']} {$row['status']} {$row['v']}\n";
$r2 = $db->query("SELECT id, brand_id, title, status, reference_type, reference_id, LEFT(token,20) tok FROM hrms_public_form_links WHERE brand_id=1 ORDER BY id DESC LIMIT 15");
echo "\nFORMS:\n";
while ($row = $r2->fetch_assoc()) echo json_encode($row)."\n";
$r3 = $db->query("SELECT id, job_id, source_channel, status, LEFT(source_token,20) tok, form_link_id FROM hrms_talent_job_source_links WHERE brand_id=1 ORDER BY id DESC LIMIT 15");
echo "\nSOURCE LINKS:\n";
while ($row = $r3->fetch_assoc()) echo json_encode($row)."\n";
$r4 = $db->query("SELECT COUNT(*) c FROM hrms_public_form_submissions WHERE brand_id=1");
$row = $r4->fetch_assoc();
echo "\nsubmissions=".$row['c']."\n";
