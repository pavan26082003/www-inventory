<?php
require dirname(dirname(__DIR__)) . '/tests/appraisals/e2e/bootstrap.php';
use App\Services\HRMS\Recruitment\RecruitmentReferralService;
use App\Services\HRMS\Recruitment\RecruitmentDocumentStorage;
use Config\HRMS_Database;

$db = HRMS_Database::connect();
$r = $db->query("SELECT setting_group, setting_key, status, LEFT(value_json,220) v FROM hrms_recruitment_settings WHERE brand_id=1");
echo "SETTINGS:\n";
while ($row = $r->fetch_assoc()) echo "{$row['setting_group']}/{$row['setting_key']} {$row['v']}\n";

$jobs = $db->query("SELECT id, job_code, status, is_public FROM hrms_recruitment_jobs WHERE brand_id=1 AND status='open' ORDER BY id DESC LIMIT 10");
echo "\nOPEN JOBS:\n";
while ($row = $jobs->fetch_assoc()) echo "#{$row['id']} {$row['job_code']} public={$row['is_public']}\n";

$storage = new RecruitmentDocumentStorage();
$root = $storage->resolvePublicStorageRoot();
echo "\nstorage_root=$root\n";
$testDir = $root . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR . 'hrms' . DIRECTORY_SEPARATOR . 'recruitment';
echo "recruitment_files_dir_writable=" . (is_dir($testDir) || @mkdir($testDir, 0775, true) ? (is_writable($testDir) ? 'yes' : 'no') : 'fail') . "\n";

// Simulate overview for Balaji if present
$user = $db->query("SELECT id, display_name FROM hrms_users WHERE brand_id=1 AND display_name LIKE '%Balaji%' LIMIT 1")->fetch_assoc();
if ($user) {
    $svc = new RecruitmentReferralService();
    try {
        $ov = $svc->overview(1, (int)$user['id'], array());
        echo "\nreferral_overview employee={$user['display_name']}\n";
        echo "program_enabled=" . (!empty($ov['program']['enabled']) ? '1' : '0') . " eligible=" . (!empty($ov['program']['eligible']) ? '1' : '0') . "\n";
        echo "careers_share_url=" . (($ov['careers_share']['url'] ?? '') !== '' ? 'yes' : 'no') . "\n";
        echo "shareable_jobs=" . count($ov['jobs'] ?? array()) . "\n";
        echo "program_message=" . ($ov['program']['message'] ?? '') . "\n";
    } catch (Throwable $e) {
        echo "overview_error=" . $e->getMessage() . "\n";
    }
}
