<?php
/**
 * Recruitment Offer/Onboarding focused audit harness.
 *
 * This default mode is read-only: it validates pure services, permissions,
 * routes/source gates, live invariants, and migration readiness without
 * altering product data. Governed fixture E2E is intentionally NOT RUN until
 * the review-only SQL has been approved and applied.
 *
 * PHP 7.4 compatible.
 */

$root = require dirname(__DIR__, 2) . '/appraisals/e2e/bootstrap.php';

use App\Services\HRMS\Recruitment\OfferTemplateRenderer;
use App\Services\HRMS\Recruitment\RecruitmentPermissionResolver;
use App\Models\HRMS\HRMSOnboardingDocumentsModel;
use Config\HRMS_Database;

$results = array();
$counts = array('PASS' => 0, 'FAIL' => 0, 'NOT_RUN' => 0, 'KNOWN_EXCEPTION' => 0);

function roa_record(array &$results, array &$counts, string $case, string $status, string $message, array $evidence = array()): void
{
    $results[] = array(
        'case' => $case,
        'status' => $status,
        'message' => $message,
        'evidence' => $evidence,
    );
    if (isset($counts[$status])) {
        $counts[$status]++;
    }
    echo '[' . $status . '] ' . $case . ': ' . $message . PHP_EOL;
}

function roa_scalar(mysqli $db, string $sql): int
{
    $result = $db->query($sql);
    if (!$result) {
        throw new RuntimeException('Read-only audit query failed.');
    }
    $row = $result->fetch_row();
    return (int) ($row[0] ?? 0);
}

function roa_contains_all(string $file, array $needles): bool
{
    $source = (string) file_get_contents($file);
    foreach ($needles as $needle) {
        if (strpos($source, $needle) === false) {
            return false;
        }
    }
    return true;
}

$renderer = new OfferTemplateRenderer();
try {
    $clean = $renderer->sanitize('<p style="color:#123;position:fixed;background-image:url(javascript:alert(1))" onclick="alert(1)">Hello {{candidate_name}}</p><script>alert(1)</script><a href="javascript:alert(1)">bad</a><img src="https://example.com/tracker.png">');
    $safe = stripos($clean, '<script') === false
        && stripos($clean, 'onclick') === false
        && stripos($clean, 'javascript:') === false
        && stripos($clean, 'https://example.com') === false
        && stripos($clean, 'position:') === false
        && stripos($clean, 'background-image') === false;
    roa_record($results, $counts, 'TEMPLATE_SANITIZER', $safe ? 'PASS' : 'FAIL', $safe ? 'Dangerous elements, attributes, URLs, and styles were removed.' : 'Unsafe template content survived sanitization.', array('clean_html' => $clean));
} catch (Throwable $e) {
    roa_record($results, $counts, 'TEMPLATE_SANITIZER', 'FAIL', 'Sanitizer threw unexpectedly.', array('exception' => get_class($e)));
}

try {
    $rendered = $renderer->render('<p>Dear {{ candidate_name }}, {{job_title}}</p>', array(
        'candidate_name' => '<img src=x onerror=alert(1)>',
        'position_name' => 'Platform Engineer',
    ));
    $escaped = strpos($rendered, '&lt;img') !== false && stripos($rendered, 'onerror=alert') !== false && stripos($rendered, '<img') === false;
    roa_record($results, $counts, 'MERGE_ESCAPING', $escaped ? 'PASS' : 'FAIL', $escaped ? 'Candidate-controlled merge values are HTML escaped.' : 'Candidate-controlled merge value was not safely escaped.');
} catch (Throwable $e) {
    roa_record($results, $counts, 'MERGE_ESCAPING', 'FAIL', 'Safe merge rendering threw unexpectedly.', array('exception' => get_class($e)));
}

try {
    $rendered = $renderer->render('<p>{{today}} · {{initial_employment_stage}}</p>', array(
        'initial_employment_stage' => 'probation',
    ));
    $supported = strpos($rendered, date('Y-m-d')) !== false && strpos($rendered, 'Probation') !== false;
    roa_record($results, $counts, 'ACTIVE_TEMPLATE_MERGE_FIELDS', $supported ? 'PASS' : 'FAIL', $supported ? 'The active today and initial-employment-stage merge fields render deterministically.' : 'An active offer-template merge field did not render.');
} catch (Throwable $e) {
    roa_record($results, $counts, 'ACTIVE_TEMPLATE_MERGE_FIELDS', 'FAIL', 'Active template merge fields threw unexpectedly.', array('exception' => get_class($e)));
}

$unknownRejected = false;
try {
    $renderer->sanitize('<p>{{unknown_secret_field}}</p>');
} catch (InvalidArgumentException $e) {
    $unknownRejected = true;
}
roa_record($results, $counts, 'UNKNOWN_MERGE_FIELD', $unknownRejected ? 'PASS' : 'FAIL', $unknownRejected ? 'Unsupported merge fields are rejected.' : 'Unsupported merge field was accepted.');

$viewOnlyCanWrite = RecruitmentPermissionResolver::can(array('talent.view'), 'onboarding.manage')
    || RecruitmentPermissionResolver::can(array('talent.view'), 'onboarding.identity.verify')
    || RecruitmentPermissionResolver::can(array('talent.view'), 'onboarding.convert');
roa_record($results, $counts, 'VIEW_ONLY_WRITE_DENIAL', !$viewOnlyCanWrite ? 'PASS' : 'FAIL', !$viewOnlyCanWrite ? 'talent.view alone cannot mutate onboarding or convert a candidate.' : 'A view-only permission still grants an onboarding write.');

$explicitConvert = RecruitmentPermissionResolver::can(array('recruitment.onboarding.convert'), 'onboarding.convert');
$genericManageConvert = RecruitmentPermissionResolver::can(array('recruitment.onboarding.manage'), 'onboarding.convert');
roa_record($results, $counts, 'EXPLICIT_CONVERSION_PERMISSION', ($explicitConvert && !$genericManageConvert) ? 'PASS' : 'FAIL', ($explicitConvert && !$genericManageConvert) ? 'Conversion requires its explicit permission (or Recruitment administrator authority).' : 'Conversion permission intent is too broad or not recognized.');

$routeFile = $root . '/app/Config/HRMS_Routes.php';
$routesPresent = roa_contains_all($routeFile, array(
    "hrms/admin/recruitment/offers/(:num)/preview",
    "hrms/admin/recruitment/offers/(:num)/download",
    "hrms/public/recruitment/offer/(:segment)",
    "hrms/public/recruitment/offer/(:segment)/respond",
    "hrms/admin/recruitment/onboarding/readiness/(:num)",
    "hrms/admin/recruitment/onboarding/documents/local/upload",
    "hrms/admin/recruitment/interviews/notifications/retry",
    "hrms/admin/recruitment/applications/communications",
    "hrms/admin/recruitment/applications/communications/retry",
));
roa_record($results, $counts, 'ROUTE_DECLARATIONS', $routesPresent ? 'PASS' : 'FAIL', $routesPresent ? 'Admin document, public response, and centralized readiness routes are declared.' : 'One or more governed routes are missing.');

$publicController = $root . '/API/V1/HRMS/Recruitment/RecruitmentPublicApiController.php';
$publicHeaders = roa_contains_all($publicController, array('Cache-Control', 'Content-Security-Policy', 'X-Frame-Options', 'Referrer-Policy'));
roa_record($results, $counts, 'PUBLIC_RESPONSE_HEADERS', $publicHeaders ? 'PASS' : 'FAIL', $publicHeaders ? 'Public offer response endpoint declares no-store and browser isolation headers.' : 'Public response hardening headers are incomplete.');

$offerView = (string) file_get_contents($root . '/app/Views/Hrms/pages/recruitment/selection/offers.php');
$onboardingView = (string) file_get_contents($root . '/app/Views/Hrms/pages/recruitment/onboarding.php');
$noPrompt = strpos($offerView, 'window.prompt(') === false && strpos($onboardingView, 'window.prompt(') === false;
roa_record($results, $counts, 'NO_NATIVE_PROMPT_WORKFLOWS', $noPrompt ? 'PASS' : 'FAIL', $noPrompt ? 'Operational actions use governed forms/dialogs rather than prompt-driven writes.' : 'A native prompt-driven workflow remains.');

$uploadRouting = roa_contains_all($root . '/API/V1/HRMS/Recruitment/RecruitmentOnboardingApiController.php', array(
    "'upload_driver' => \$uploadDriver",
    'isSecureLocalAvailable()',
)) && roa_contains_all($root . '/app/Views/Hrms/pages/recruitment/onboarding-workspace.php', array(
    'data-upload-endpoint=',
    'data-upload-file-base=',
    'data-upload-delete=',
    '.jw-modal-backdrop[hidden]',
));
roa_record($results, $counts, 'ONBOARDING_DOCUMENT_UPLOAD_ROUTING', $uploadRouting ? 'PASS' : 'FAIL', $uploadRouting ? 'Recruitment exposes secure storage and the full-page joining workspace uses governed upload, file and delete routes with hidden-state safeguards.' : 'Onboarding upload routing or hidden-state safeguards are incomplete.');

$documentQueue = roa_contains_all($root . '/app/Models/HRMS/Recruitment/RecruitmentOnboardingModel.php', array(
    'document_stats.pending_required_documents',
    "FROM hrms_onboarding_document_checklist",
    "verification_status = 'verified'",
)) && roa_contains_all($root . '/app/Views/Hrms/pages/recruitment/onboarding.php', array(
    'pending_required_documents',
));
roa_record($results, $counts, 'ONBOARDING_DOCUMENT_QUEUE_COUNTS', $documentQueue ? 'PASS' : 'FAIL', $documentQueue ? 'Docs Pending uses required checklist truth rather than a stale onboarding-status label.' : 'Docs Pending is not backed by the required-document checklist.');

$brandScopeSources = roa_contains_all($root . '/app/Models/HRMS/Recruitment/RecruitmentOnboardingModel.php', array(
    'c.brand_id = o.brand_id',
    'off.brand_id = o.brand_id',
    'u.brand_id = o.brand_id',
)) && roa_contains_all($root . '/app/Models/HRMS/HRMSOnboardingDocumentsModel.php', array(
    'n.brand_id = ?',
    'c.onboarding_id = ?',
));
roa_record($results, $counts, 'BRAND_SCOPED_READ_SOURCES', $brandScopeSources ? 'PASS' : 'FAIL', $brandScopeSources ? 'Onboarding and checklist reads include current-brand ownership joins.' : 'A required current-brand source guard is missing.');

$offerController = $root . '/API/V1/HRMS/Recruitment/SelectionOffersApiController.php';
$offerService = $root . '/app/Services/HRMS/Recruitment/OfferWorkflowService.php';
$offerUploadGovernance = roa_contains_all($offerController, array(
    'Offer Letter generation is no longer used. Upload the final HR-prepared PDF.',
    'public function uploadOfferLetter()',
)) && roa_contains_all($offerService, array(
    'public function uploadLetter(',
    'finalLetterIntegrityValid',
)) && roa_contains_all($root . '/app/Views/Hrms/pages/recruitment/selection/offers.php', array(
    'Upload Final Offer Letter',
    'HRMS does not generate the Offer Letter',
    'data-upload-offer',
));
roa_record($results, $counts, 'OFFER_UPLOAD_GOVERNANCE', $offerUploadGovernance ? 'PASS' : 'FAIL', $offerUploadGovernance ? 'Offer generation is retired; HR uploads the final immutable PDF and send-time integrity remains enforced.' : 'One or more governed final Offer upload controls are missing.');

try {
    $db = HRMS_Database::connect();
    $migrationColumns = roa_scalar($db, "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND ((TABLE_NAME='hrms_recruitment_offers' AND COLUMN_NAME IN ('workforce_authority','offered_position_id','offered_seat_id','final_snapshot_hash','response_token_hash')) OR (TABLE_NAME='hrms_recruitment_handoffs' AND COLUMN_NAME IN ('onboarding_id','workforce_authority')) OR (TABLE_NAME='hrms_onboarding_records' AND COLUMN_NAME IN ('handoff_id','workforce_authority','position_id','seat_id','identity_verified_at','readiness_approved_at')) OR (TABLE_NAME='hrms_onboarding_document_checklist' AND COLUMN_NAME IN ('brand_id','requirement_id','is_required','blocks_conversion','storage_driver','local_current_version_id')) OR (TABLE_NAME='hrms_recruitment_interviews' AND COLUMN_NAME IN ('interview_end_at','timezone')))");
    $versionsTables = roa_scalar($db, "SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('hrms_recruitment_offer_versions','hrms_onboarding_document_versions')");
    $migrationReady = $migrationColumns === 21 && $versionsTables === 2;
    roa_record($results, $counts, 'GOVERNED_SCHEMA', $migrationReady ? 'PASS' : 'NOT_RUN', $migrationReady ? 'Reviewed governed schema is present.' : 'Reviewed SQL has not been applied; destructive/fixture workflow testing remains gated.', array('required_columns_present' => $migrationColumns, 'required_columns_expected' => 21, 'versions_tables_present' => $versionsTables, 'versions_tables_expected' => 2));

    $secureLocalAvailable = (new HRMSOnboardingDocumentsModel())->isSecureLocalAvailable();
    roa_record($results, $counts, 'SECURE_LOCAL_ONBOARDING_STORAGE', $secureLocalAvailable ? 'PASS' : 'NOT_RUN', $secureLocalAvailable ? 'The Recruitment-owned secure onboarding document store is installed and selectable.' : 'The secure local onboarding document migration is not installed.');

    $duplicateOnboarding = roa_scalar($db, "SELECT COUNT(*) FROM (SELECT brand_id,offer_id FROM hrms_onboarding_records WHERE offer_id IS NOT NULL GROUP BY brand_id,offer_id HAVING COUNT(*)>1) x");
    $lineageMismatch = roa_scalar($db, "SELECT COUNT(*) FROM hrms_recruitment_offers o LEFT JOIN hrms_recruitment_candidates c ON c.id=o.candidate_id LEFT JOIN hrms_recruitment_applications a ON a.id=o.application_id LEFT JOIN hrms_recruitment_jobs j ON j.id=o.job_id WHERE c.id IS NULL OR a.id IS NULL OR j.id IS NULL OR c.brand_id<>o.brand_id OR a.brand_id<>o.brand_id OR j.brand_id<>o.brand_id OR a.candidate_id<>o.candidate_id OR a.job_id<>o.job_id");
    roa_record($results, $counts, 'LIVE_LINEAGE_INVARIANTS', ($duplicateOnboarding === 0 && $lineageMismatch === 0) ? 'PASS' : 'FAIL', ($duplicateOnboarding === 0 && $lineageMismatch === 0) ? 'No duplicate onboarding offer or cross-brand offer lineage rows detected.' : 'Live lineage invariant violation detected.', array('duplicate_onboarding_by_offer' => $duplicateOnboarding, 'offer_lineage_mismatch' => $lineageMismatch));

    $acceptedWithoutHandoff = roa_scalar($db, "SELECT COUNT(*) FROM hrms_recruitment_offers o LEFT JOIN hrms_recruitment_handoffs h ON h.brand_id=o.brand_id AND h.offer_id=o.id WHERE o.offer_status='accepted' AND h.id IS NULL");
    $legacyOnboarding = roa_scalar($db, "SELECT COUNT(*) FROM hrms_onboarding_records n LEFT JOIN hrms_recruitment_offers o ON o.brand_id=n.brand_id AND o.id=n.offer_id WHERE n.onboarding_type='candidate_joining' AND (o.id IS NULL OR o.offer_status<>'accepted')");
    roa_record($results, $counts, 'LIVE_LEGACY_EXCEPTIONS', ($acceptedWithoutHandoff === 0 && $legacyOnboarding === 0) ? 'PASS' : 'KNOWN_EXCEPTION', ($acceptedWithoutHandoff === 0 && $legacyOnboarding === 0) ? 'No legacy offer/onboarding exceptions detected.' : 'Pre-existing accepted-offer and legacy-onboarding exceptions require owner review; no automatic repair was attempted.', array('accepted_offers_without_handoff' => $acceptedWithoutHandoff, 'onboarding_without_accepted_offer' => $legacyOnboarding));

    if (!$migrationReady) {
        roa_record($results, $counts, 'GOVERNED_FIXTURE_E2E', 'NOT_RUN', 'Disposable create/approve/upload/send/respond/onboard/convert fixtures require approved schema first; no product rows were written.');
    } else {
        roa_record($results, $counts, 'GOVERNED_FIXTURE_E2E', 'NOT_RUN', 'Write-mode fixture execution is not enabled by this read-only audit harness.');
    }
} catch (Throwable $e) {
    roa_record($results, $counts, 'DATABASE_READ_ONLY_AUDIT', 'FAIL', 'Unable to complete read-only database checks.', array('exception' => get_class($e)));
}

$sqlReady = true;
foreach (array('01-precheck.sql','02-apply.sql','03-verify.sql','04-rollback.sql') as $sqlFile) {
    $sqlReady = $sqlReady && is_file($root . '/database/recruitment_offer_onboarding/' . $sqlFile);
}
$rollback = (string) @file_get_contents($root . '/database/recruitment_offer_onboarding/04-rollback.sql');
$rollbackBlocked = strpos($rollback, "SIGNAL SQLSTATE '45000'") !== false;
roa_record($results, $counts, 'REVIEWED_SQL_SET', ($sqlReady && $rollbackBlocked) ? 'PASS' : 'FAIL', ($sqlReady && $rollbackBlocked) ? 'Precheck, apply, verify, and deliberately guarded rollback scripts are present.' : 'Reviewed SQL set is incomplete or rollback is not guarded.');

roa_record($results, $counts, 'PHP_7_4_33_RUNTIME', PHP_VERSION === '7.4.33' ? 'PASS' : 'NOT_RUN', PHP_VERSION === '7.4.33' ? 'Executed on exact PHP 7.4.33.' : 'Exact PHP 7.4.33 is unavailable; current CLI is ' . PHP_VERSION . '.');

$outDir = $root . '/writable/recruitment-offer-onboarding-audit';
if (!is_dir($outDir)) {
    mkdir($outDir, 0770, true);
}
$payload = array(
    'generated_at' => date(DATE_ATOM),
    'php_version' => PHP_VERSION,
    'mode' => 'read-only',
    'counts' => $counts,
    'results' => $results,
);
file_put_contents($outDir . '/latest.json', json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

echo json_encode(array('counts' => $counts, 'evidence' => $outDir . '/latest.json'), JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($counts['FAIL'] > 0 ? 1 : 0);
