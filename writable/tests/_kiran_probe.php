<?php
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
require FCPATH . 'system/Test/bootstrap.php';
$db = Config\HRMS_Database::connect();
$r = $db->query('SELECT id,job_title,branch_id,department_id,designation_id FROM hrms_recruitment_jobs WHERE id=12');
print_r($r->fetch_assoc());
$r = $db->query('SELECT id,candidate_id,status FROM hrms_recruitment_interviews WHERE candidate_id IN (21,26)');
while ($x = $r->fetch_assoc()) {
    print_r($x);
}
