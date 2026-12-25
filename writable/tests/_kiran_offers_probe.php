<?php
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
require FCPATH . 'system/Test/bootstrap.php';
$db = Config\HRMS_Database::connect();
$brandId = 1;

echo "=== Candidates named Kiran ===\n";
$r = $db->query("SELECT c.id, c.display_name, c.email, c.candidate_status, app.job_id, app.id AS application_id, app.application_status, j.job_title
    FROM hrms_recruitment_candidates c
    LEFT JOIN (
        SELECT a1.* FROM hrms_recruitment_applications a1
        INNER JOIN (SELECT brand_id, candidate_id, MAX(id) AS max_id FROM hrms_recruitment_applications WHERE brand_id = {$brandId} GROUP BY brand_id, candidate_id) latest ON latest.max_id = a1.id
    ) app ON app.candidate_id = c.id AND app.brand_id = c.brand_id
    LEFT JOIN hrms_recruitment_jobs j ON j.id = app.job_id
    WHERE c.brand_id = {$brandId} AND (c.display_name LIKE '%Kiran%' OR c.email LIKE '%kiran%' OR c.email LIKE '%daliraju%')
    ORDER BY c.id");
while ($row = $r->fetch_assoc()) {
    echo json_encode($row, JSON_PRETTY_PRINT) . "\n";
}

echo "\n=== Offers for Kiran candidates ===\n";
$r = $db->query("SELECT o.*, c.display_name FROM hrms_recruitment_offers o LEFT JOIN hrms_recruitment_candidates c ON c.id = o.candidate_id WHERE o.brand_id = {$brandId} AND o.candidate_id IN (SELECT id FROM hrms_recruitment_candidates WHERE display_name LIKE '%Kiran%' OR email LIKE '%daliraju%')");
while ($row = $r->fetch_assoc()) {
    echo json_encode($row) . "\n";
}
if ($r->num_rows === 0) echo "(none)\n";

echo "\n=== Offer-eligible API query ===\n";
$model = new App\Models\HRMS\HRMSTalentModel();
foreach ($model->getOfferEligibleCandidates($brandId) as $row) {
    if (stripos($row['display_name'] ?? '', 'kiran') !== false) {
        echo json_encode($row) . "\n";
    }
}

echo "\n=== Interviews for Kiran ===\n";
$r = $db->query("SELECT i.id, i.candidate_id, c.display_name, i.status, i.result, i.job_id FROM hrms_recruitment_interviews i JOIN hrms_recruitment_candidates c ON c.id = i.candidate_id WHERE c.display_name LIKE '%Kiran%' OR c.email LIKE '%daliraju%'");
while ($row = $r->fetch_assoc()) {
    echo json_encode($row) . "\n";
}
