<?php
/** Read-only checks for the active Recruitment V1 public and document boundaries. */
$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) { define('FCPATH', $root . DIRECTORY_SEPARATOR); }
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Models\HRMS\Recruitment\RecruitmentPublicModel;
use App\Services\HRMS\Recruitment\RecruitmentDocumentStorage;
use Config\HRMS_Database;

$pass = 0;
$fail = 0;
$skip = 0;
function recruitmentFinalCheck(string $name, ?bool $ok): void
{
    global $pass, $fail, $skip;
    $state = $ok === null ? 'SKIP' : ($ok ? 'PASS' : 'FAIL');
    if ($ok === null) { $skip++; } elseif ($ok) { $pass++; } else { $fail++; }
    echo '[' . $state . '] ' . $name . PHP_EOL;
}

$db = HRMS_Database::connect();
$storage = new RecruitmentDocumentStorage();
$legacyResult = $db->query("SELECT brand_id, file_path FROM hrms_documents
    WHERE owner_type='candidate' AND document_type='resume'
      AND file_path LIKE 'files/hrms/recruitment/%/forms/%'
    ORDER BY id DESC LIMIT 1");
$legacyRow = $legacyResult ? $legacyResult->fetch_assoc() : null;
$legacy = (string) ($legacyRow['file_path'] ?? '');
$legacyBrand = (int) ($legacyRow['brand_id'] ?? 0);
recruitmentFinalCheck('LEGACY_RESUME_BRAND_OWNERSHIP',
    $storage->resolvePublicFormFile('files/hrms/recruitment/1/forms/example.pdf', 2) === '');
recruitmentFinalCheck('RESUME_TRAVERSAL_REJECTED',
    $storage->resolvePublicFormFile('files/hrms/recruitment/1/forms/../other.pdf', 1) === '');
recruitmentFinalCheck('OUTSIDE_RESUME_TREE_REJECTED',
    $storage->resolvePublicFormFile('files/users/1/private/doc.pdf', 1) === '');
recruitmentFinalCheck('LEGACY_RESUME_COMPATIBILITY',
    $legacy !== '' && $legacyBrand > 0 && is_file($legacy)
        ? $storage->resolvePublicFormFile($legacy, $legacyBrand) !== '' : null);

$result = $db->query("SELECT pfl.token, j.brand_id
    FROM hrms_public_form_links pfl
    INNER JOIN hrms_recruitment_jobs j ON j.id=pfl.reference_id AND j.brand_id=pfl.brand_id
    WHERE pfl.form_type='candidate_application' AND pfl.status='active' AND j.status='open'
      AND (pfl.expires_at IS NULL OR pfl.expires_at>=NOW()) LIMIT 1");
$row = $result ? $result->fetch_assoc() : null;
$public = new RecruitmentPublicModel();
recruitmentFinalCheck('ACTIVE_PUBLIC_JOB_FORM',
    $row ? !empty($public->getActiveFormByToken((string) $row['token'])) : null);
recruitmentFinalCheck('INVALID_PUBLIC_FORM_TOKEN',
    empty($public->getActiveFormByToken('RECRUIT-AUDIT-NONEXISTENT')));

$result = $db->query("SELECT pfl.token FROM hrms_public_form_links pfl
    INNER JOIN hrms_recruitment_jobs j ON j.id=pfl.reference_id AND j.brand_id=pfl.brand_id
    WHERE pfl.form_type='candidate_application' AND pfl.status='active' AND j.status<>'open'
    LIMIT 1");
$closed = $result ? $result->fetch_assoc() : null;
recruitmentFinalCheck('CLOSED_JOB_FORM_DENIED',
    $closed ? empty($public->getActiveFormByToken((string) $closed['token'])) : null);

echo json_encode(array('PASS' => $pass, 'FAIL' => $fail, 'SKIP' => $skip), JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($fail > 0 ? 1 : 0);
