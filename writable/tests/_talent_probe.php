<?php
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
require FCPATH . 'system/Test/bootstrap.php';

$db = Config\HRMS_Database::connect();

$tables = [
    'hrms_public_form_links',
    'hrms_public_form_submissions',
    'hrms_recruitment_candidates',
    'hrms_recruitment_applications',
    'hrms_recruitment_jobs',
    'hrms_recruitment_interviews',
    'hrms_recruitment_offers',
    'hrms_onboarding_records',
    'hrms_onboarding_tasks',
    'hrms_users',
];

echo "=== TABLE EXISTS ===\n";
foreach ($tables as $t) {
    $q = $db->real_escape_string($t);
    $r = $db->query("SELECT COUNT(*) AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$q}'");
    $exists = $r && (int)($r->fetch_assoc()['c'] ?? 0) > 0;
    $cnt = '';
    if ($exists) {
        $c = $db->query("SELECT COUNT(*) AS n FROM `{$t}`");
        $cnt = ' rows=' . (int)($c->fetch_assoc()['n'] ?? 0);
    }
    echo $t . ': ' . ($exists ? 'yes' . $cnt : 'NO') . "\n";
}

echo "\n=== RECENT CANDIDATES (brand 1) ===\n";
$r = $db->query("SELECT c.id, c.display_name, c.email, c.candidate_status, c.source, app.id AS app_id, app.job_id, app.application_status
    FROM hrms_recruitment_candidates c
    LEFT JOIN hrms_recruitment_applications app ON app.candidate_id = c.id AND app.brand_id = c.brand_id
    WHERE c.brand_id = 1 ORDER BY c.id DESC LIMIT 8");
while ($row = $r->fetch_assoc()) echo json_encode($row) . "\n";

echo "\n=== PUBLIC FORM SUBMISSIONS (latest) ===\n";
$r = $db->query("SELECT pfs.id, pfs.status, pfs.form_type, pfs.reference_type, pfs.reference_id, pfs.submitted_name, pfs.submitted_email, pfl.reference_type AS link_ref_type, pfl.reference_id AS link_ref_id
    FROM hrms_public_form_submissions pfs
    LEFT JOIN hrms_public_form_links pfl ON pfl.id = pfs.form_link_id
    ORDER BY pfs.id DESC LIMIT 8");
while ($row = $r->fetch_assoc()) echo json_encode($row) . "\n";

echo "\n=== SUBMISSION COLUMNS ===\n";
$r = $db->query("SHOW COLUMNS FROM hrms_public_form_submissions");
while ($row = $r->fetch_assoc()) echo $row['Field'] . "\n";

echo "\n=== ONBOARDING COLUMNS ===\n";
$r = $db->query("SHOW COLUMNS FROM hrms_onboarding_records");
while ($row = $r->fetch_assoc()) echo $row['Field'] . ' ' . $row['Type'] . "\n";
