<?php
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
require FCPATH . 'system/Test/bootstrap.php';
$db = Config\HRMS_Database::connect();
$cand = $db->query("SELECT * FROM hrms_recruitment_candidates WHERE id=25")->fetch_assoc();
echo "Candidate 25:\n" . json_encode($cand, JSON_PRETTY_PRINT) . "\n";
$r = $db->query("SELECT * FROM hrms_recruitment_offers WHERE candidate_id=25");
while ($row = $r->fetch_assoc()) echo "Offer: " . json_encode($row) . "\n";
$r = $db->query("SELECT * FROM hrms_onboarding_records WHERE candidate_id=25");
while ($row = $r->fetch_assoc()) echo "Onboarding: " . json_encode($row) . "\n";
$r = $db->query("SELECT id, employee_code, display_name, work_email, external_user_id, recruited_from_candidate_id FROM hrms_users WHERE recruited_from_candidate_id=25 OR work_email='ikjwala@gmail.com'");
while ($row = $r->fetch_assoc()) echo "Employee: " . json_encode($row) . "\n";
$factor = new mysqli('localhost', 'root', 'mysql', 'factor_db2');
$r = $factor->query("SELECT id, email, status, deleted, disable_login FROM users WHERE email='ikjwala@gmail.com'");
while ($row = $r->fetch_assoc()) echo "eFactor: " . json_encode($row) . "\n";
