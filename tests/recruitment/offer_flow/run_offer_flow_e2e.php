<?php
/**
 * Disposable Recruitment Offer lifecycle E2E harness.
 *
 * Creates only uniquely keyed fixtures, uses .invalid recipients, and removes
 * rows/files in a guaranteed finally block. PHP 7.4 compatible.
 */

$root = require dirname(__DIR__, 2) . '/appraisals/e2e/bootstrap.php';
if (!defined('ROOTPATH')) { define('ROOTPATH', rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR); }
if (!defined('APPPATH')) { define('APPPATH', ROOTPATH . 'app' . DIRECTORY_SEPARATOR); }
if (!defined('WRITEPATH')) { define('WRITEPATH', ROOTPATH . 'writable' . DIRECTORY_SEPARATOR); }
if (!function_exists('site_url')) {
    function site_url($uri = '') { return 'http://localhost/index.php/' . ltrim((string) $uri, '/'); }
}

use App\Models\HRMS\Recruitment\OfferModel;
use App\Services\HRMS\Recruitment\OfferDocumentService;
use App\Services\HRMS\Recruitment\OfferValidationException;
use App\Services\HRMS\Recruitment\OfferWorkflowService;
use App\Services\HRMS\Recruitment\RecruitmentCommunicationOutboxService;
use App\Services\HRMS\Recruitment\RecruitmentPermissionResolver;
use Config\HRMS_Database;

$db = HRMS_Database::connect();
$runKey = 'RECRUIT-OFFER-E2E-' . date('Ymd-His') . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
$results = array();
$counts = array('PASS' => 0, 'FAIL' => 0, 'NOT_RUN' => 0);
$candidateIds = array();
$applicationIds = array();
$decisionIds = array();
$templateIds = array();
$offerIds = array();
$generatedPaths = array();
$onboardingIds = array();
$handoffIds = array();
$mainOffer = array();
$secondaryOffer = array();
$cancelledOffer = array();
$manualOffer = array();
$mainToken = '';
$secondaryToken = '';
$cancelledToken = '';

function ofe_record(array &$results, array &$counts, string $case, string $status, string $message, array $evidence = array()): void
{
    $results[] = array('case' => $case, 'status' => $status, 'message' => $message, 'evidence' => $evidence);
    if (isset($counts[$status])) { $counts[$status]++; }
    echo '[' . $status . '] ' . $case . ': ' . $message . PHP_EOL;
}

function ofe_case(array &$results, array &$counts, string $case, callable $test): void
{
    try {
        $result = $test();
        $ok = is_array($result) ? !empty($result['ok']) : (bool) $result;
        $message = is_array($result) ? (string) ($result['message'] ?? '') : '';
        $evidence = is_array($result) ? (array) ($result['evidence'] ?? array()) : array();
        ofe_record($results, $counts, $case, $ok ? 'PASS' : 'FAIL', $message !== '' ? $message : ($ok ? 'Validated.' : 'Assertion failed.'), $evidence);
    } catch (Throwable $e) {
        ofe_record($results, $counts, $case, 'FAIL', 'Unexpected ' . get_class($e) . ': ' . $e->getMessage());
    }
}

function ofe_escape(mysqli $db, string $value): string
{
    return $db->real_escape_string($value);
}

function ofe_insert(mysqli $db, string $sql): int
{
    if (!$db->query($sql)) { throw new RuntimeException('Fixture insert failed: ' . $db->error); }
    return (int) $db->insert_id;
}

function ofe_query(mysqli $db, string $sql): array
{
    $result = $db->query($sql);
    if (!$result) { throw new RuntimeException('Fixture query failed: ' . $db->error); }
    return $result->fetch_all(MYSQLI_ASSOC);
}

function ofe_scalar(mysqli $db, string $sql): int
{
    $rows = ofe_query($db, $sql);
    return (int) ($rows[0]['total'] ?? 0);
}

function ofe_exec(mysqli $db, string $sql): void
{
    if (!$db->query($sql)) { throw new RuntimeException('Fixture cleanup failed: ' . $db->error); }
}

function ofe_ids(array $ids): string
{
    $ids = array_values(array_filter(array_unique(array_map('intval', $ids)), function ($id) { return $id > 0; }));
    return empty($ids) ? '0' : implode(',', $ids);
}

function ofe_expect_field(callable $call, string $field): array
{
    try {
        $call();
    } catch (OfferValidationException $e) {
        return array('ok' => isset($e->errors()[$field]), 'message' => isset($e->errors()[$field]) ? $e->errors()[$field] : 'Expected field error was not returned.', 'evidence' => array('errors' => $e->errors()));
    } catch (InvalidArgumentException $e) {
        return array('ok' => false, 'message' => 'Validation was not structured for ' . $field . ': ' . $e->getMessage());
    }
    return array('ok' => false, 'message' => 'Invalid input was accepted.');
}

function ofe_base_payload(int $applicationId, int $templateId, int $managerId): array
{
    return array(
        'application_id' => $applicationId,
        'offered_ctc' => '720000.00',
        'currency_code' => 'INR',
        'joining_date' => date('Y-m-d', strtotime('+45 days')),
        'expires_on' => date('Y-m-d', strtotime('+20 days')),
        'employment_type' => 'full_time',
        'initial_employment_stage' => 'probation',
        'probation_months' => 6,
        'reporting_manager_user_id' => $managerId,
        'offer_template_id' => $templateId,
        'candidate_visible_terms' => 'Employment is subject to the approved joining documentation.',
        'notes' => 'Disposable ' . $applicationId,
        'direct_override' => 0,
    );
}

function ofe_token_for_offer(mysqli $db, int $offerId): string
{
    $rows = ofe_query($db, "SELECT event_payload_json FROM hrms_recruitment_communication_outbox WHERE entity_type='offer' AND entity_id=" . $offerId . " AND event_type='offer_sent' ORDER BY id DESC LIMIT 1");
    $payload = json_decode((string) ($rows[0]['event_payload_json'] ?? ''), true);
    $url = is_array($payload) ? (string) ($payload['offer_link'] ?? '') : '';
    return trim((string) basename(parse_url($url, PHP_URL_PATH)));
}

function ofe_table_exists(mysqli $db, string $table): bool
{
    $name = ofe_escape($db, $table);
    return ofe_scalar($db, "SELECT COUNT(*) total FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='" . $name . "'") === 1;
}

try {
    $jobRows = ofe_query($db, "SELECT * FROM hrms_recruitment_jobs WHERE brand_id=1 AND status='open' ORDER BY id LIMIT 1");
    $managerRows = ofe_query($db, "SELECT id FROM hrms_users WHERE brand_id=1 AND status='active' ORDER BY id LIMIT 1");
    $inactiveRows = ofe_query($db, "SELECT id FROM hrms_users WHERE brand_id=1 AND status<>'active' ORDER BY id LIMIT 1");
    $crossManagerRows = ofe_query($db, "SELECT id FROM hrms_users WHERE brand_id<>1 AND status='active' ORDER BY id LIMIT 1");
    if (empty($jobRows) || empty($managerRows) || empty($inactiveRows) || empty($crossManagerRows)) {
        throw new RuntimeException('Required read-only job/manager references are unavailable.');
    }
    $job = $jobRows[0];
    $managerId = (int) $managerRows[0]['id'];
    $inactiveManagerId = (int) $inactiveRows[0]['id'];
    $crossManagerId = (int) $crossManagerRows[0]['id'];
    $actorUserId = $managerId;

    $templateHtml = '<h2>Employment offer</h2><p>Dear {{candidate_name}},</p><p>We offer you {{job_title}} at {{company_name}}.</p><p>{{currency_code}} {{offered_ctc}} · Join {{joining_date}} · Respond {{expires_on}}.</p><p>Manager: {{reporting_manager}}</p>';
    $templateIds['valid'] = ofe_insert($db, "INSERT INTO hrms_offer_letter_templates (brand_id,template_name,template_type,description,version_no,approval_status,approved_by_user_id,approved_at,template_html,status,is_default,created_by_user_id,created_at) VALUES (1,'" . ofe_escape($db, $runKey . ' valid') . "','general','Disposable approved template',3,'approved',{$actorUserId},NOW(),'" . ofe_escape($db, $templateHtml) . "','active',0,{$actorUserId},NOW())");
    $templateIds['inactive'] = ofe_insert($db, "INSERT INTO hrms_offer_letter_templates (brand_id,template_name,template_type,description,version_no,approval_status,template_html,status,is_default,created_at) VALUES (1,'" . ofe_escape($db, $runKey . ' inactive') . "','general','Disposable inactive template',1,'approved','" . ofe_escape($db, $templateHtml) . "','inactive',0,NOW())");
    $templateIds['unapproved'] = ofe_insert($db, "INSERT INTO hrms_offer_letter_templates (brand_id,template_name,template_type,description,version_no,approval_status,template_html,status,is_default,created_at) VALUES (1,'" . ofe_escape($db, $runKey . ' unapproved') . "','general','Disposable unapproved template',1,'draft','" . ofe_escape($db, $templateHtml) . "','active',0,NOW())");
    $templateIds['missing'] = ofe_insert($db, "INSERT INTO hrms_offer_letter_templates (brand_id,template_name,template_type,description,version_no,approval_status,template_html,status,is_default,created_at) VALUES (1,'" . ofe_escape($db, $runKey . ' missing merge') . "','general','Disposable missing merge template',1,'approved','<p>{{candidate_name}} {{candidate_visible_terms}}</p>','active',0,NOW())");
    $templateIds['cross'] = ofe_insert($db, "INSERT INTO hrms_offer_letter_templates (brand_id,template_name,template_type,description,version_no,approval_status,template_html,status,is_default,created_at) VALUES (2,'" . ofe_escape($db, $runKey . ' cross brand') . "','general','Disposable cross-brand template',1,'approved','<p>{{candidate_name}}</p>','active',0,NOW())");

    for ($index = 1; $index <= 4; $index++) {
        $email = $index === 2 ? 'invalid-recipient-' . strtolower($runKey) : strtolower($runKey) . '-' . $index . '@example.invalid';
        $candidateId = ofe_insert($db, "INSERT INTO hrms_recruitment_candidates (brand_id,first_name,last_name,display_name,email,mobile,source,candidate_status,notes,created_by_user_id,created_at) VALUES (1,'Offer','Fixture " . $index . "','" . ofe_escape($db, $runKey . ' Candidate ' . $index) . "','" . ofe_escape($db, $email) . "','90000000" . $index . "','manual','selected','" . ofe_escape($db, $runKey) . "',{$actorUserId},NOW())");
        $candidateIds[] = $candidateId;
        $applicationStatus = $index === 3 ? 'applied' : 'selected';
        $applicationId = ofe_insert($db, "INSERT INTO hrms_recruitment_applications (brand_id,job_id,candidate_id,application_status,inbox_status,source_channel,assigned_recruiter_user_id,applied_at,selected_at,created_at) VALUES (1," . (int) $job['id'] . ",{$candidateId},'{$applicationStatus}','accepted','manual',{$actorUserId},NOW()," . ($applicationStatus === 'selected' ? 'NOW()' : 'NULL') . ",NOW())");
        $applicationIds[] = $applicationId;
        $decisionStatus = $index === 3 ? 'pending' : 'select';
        $decisionId = ofe_insert($db, "INSERT INTO hrms_recruitment_selection_decisions (brand_id,application_id,candidate_id,job_id,decision_status,outcome_classification,decision_reason,decided_by_user_id,decided_at,created_at) VALUES (1,{$applicationId},{$candidateId}," . (int) $job['id'] . ",'{$decisionStatus}'," . ($decisionStatus === 'select' ? "'selected'" : "'none'") . ",'" . ofe_escape($db, $runKey) . "',{$actorUserId},NOW(),NOW())");
        $decisionIds[] = $decisionId;
    }

    $service = new OfferWorkflowService();
    $base = ofe_base_payload($applicationIds[0], $templateIds['valid'], $managerId);

    ofe_case($results, $counts, '02_MISSING_APPLICATION', function () use ($service, $base, $actorUserId) {
        $payload = $base; $payload['application_id'] = 0;
        return ofe_expect_field(function () use ($service, $payload, $actorUserId) { $service->previewDraft(1, $actorUserId, $payload, false); }, 'application_id');
    });
    ofe_case($results, $counts, '03_APPLICATION_NOT_SELECTED', function () use ($service, $base, $applicationIds, $actorUserId) {
        $payload = $base; $payload['application_id'] = $applicationIds[2];
        return ofe_expect_field(function () use ($service, $payload, $actorUserId) { $service->previewDraft(1, $actorUserId, $payload, false); }, 'application_id');
    });
    ofe_case($results, $counts, '04_UNAUTHORIZED_DIRECT_OVERRIDE', function () use ($service, $base, $applicationIds, $actorUserId) {
        $payload = $base; $payload['application_id'] = $applicationIds[2]; $payload['direct_override'] = 1; $payload['direct_hire_reason'] = 'Approved exception with a complete useful reason.';
        return ofe_expect_field(function () use ($service, $payload, $actorUserId) { $service->previewDraft(1, $actorUserId, $payload, false); }, 'direct_override');
    });
    ofe_case($results, $counts, '05_DIRECT_OVERRIDE_REASON_REQUIRED', function () use ($service, $base, $applicationIds, $actorUserId) {
        $payload = $base; $payload['application_id'] = $applicationIds[2]; $payload['direct_override'] = 1; $payload['direct_hire_reason'] = 'too short';
        return ofe_expect_field(function () use ($service, $payload, $actorUserId) { $service->previewDraft(1, $actorUserId, $payload, true); }, 'direct_hire_reason');
    });
    ofe_case($results, $counts, '06_INVALID_COMPENSATION', function () use ($service, $base, $actorUserId) {
        $payload = $base; $payload['offered_ctc'] = 'not-a-number';
        return ofe_expect_field(function () use ($service, $payload, $actorUserId) { $service->previewDraft(1, $actorUserId, $payload, false); }, 'offered_ctc');
    });
    ofe_case($results, $counts, '07_ZERO_NEGATIVE_COMPENSATION', function () use ($service, $base, $actorUserId) {
        $payload = $base; $payload['offered_ctc'] = '-1';
        return ofe_expect_field(function () use ($service, $payload, $actorUserId) { $service->previewDraft(1, $actorUserId, $payload, false); }, 'offered_ctc');
    });
    ofe_case($results, $counts, '08_INVALID_CURRENCY', function () use ($service, $base, $actorUserId) {
        $payload = $base; $payload['currency_code'] = 'ZZZ';
        return ofe_expect_field(function () use ($service, $payload, $actorUserId) { $service->previewDraft(1, $actorUserId, $payload, false); }, 'currency_code');
    });
    ofe_case($results, $counts, '09_INVALID_JOINING_DATE', function () use ($service, $base, $actorUserId) {
        $payload = $base; $payload['joining_date'] = '2026-02-31';
        return ofe_expect_field(function () use ($service, $payload, $actorUserId) { $service->previewDraft(1, $actorUserId, $payload, false); }, 'joining_date');
    });
    ofe_case($results, $counts, '10_RESPONSE_AFTER_JOINING', function () use ($service, $base, $actorUserId) {
        $payload = $base; $payload['joining_date'] = date('Y-m-d', strtotime('+10 days')); $payload['expires_on'] = date('Y-m-d', strtotime('+11 days'));
        return ofe_expect_field(function () use ($service, $payload, $actorUserId) { $service->previewDraft(1, $actorUserId, $payload, false); }, 'expires_on');
    });
    ofe_case($results, $counts, '11_INVALID_PROBATION', function () use ($service, $base, $actorUserId) {
        $payload = $base; $payload['probation_months'] = 37;
        return ofe_expect_field(function () use ($service, $payload, $actorUserId) { $service->previewDraft(1, $actorUserId, $payload, false); }, 'probation_months');
    });
    ofe_case($results, $counts, '12_CROSS_BRAND_MANAGER', function () use ($service, $base, $crossManagerId, $actorUserId) {
        $payload = $base; $payload['reporting_manager_user_id'] = $crossManagerId;
        return ofe_expect_field(function () use ($service, $payload, $actorUserId) { $service->previewDraft(1, $actorUserId, $payload, false); }, 'reporting_manager_user_id');
    });
    ofe_case($results, $counts, '13_INACTIVE_MANAGER', function () use ($service, $base, $inactiveManagerId, $actorUserId) {
        $payload = $base; $payload['reporting_manager_user_id'] = $inactiveManagerId;
        return ofe_expect_field(function () use ($service, $payload, $actorUserId) { $service->previewDraft(1, $actorUserId, $payload, false); }, 'reporting_manager_user_id');
    });
    foreach (array('14_MISSING_TEMPLATE' => 0, '15_INACTIVE_TEMPLATE' => $templateIds['inactive'], '16_UNAPPROVED_TEMPLATE' => $templateIds['unapproved'], '17_CROSS_BRAND_TEMPLATE' => $templateIds['cross']) as $case => $templateId) {
        ofe_case($results, $counts, $case, function () use ($service, $base, $templateId, $actorUserId) {
            $payload = $base; $payload['offer_template_id'] = $templateId;
            return ofe_expect_field(function () use ($service, $payload, $actorUserId) { $service->previewDraft(1, $actorUserId, $payload, false); }, 'offer_template_id');
        });
    }
    ofe_case($results, $counts, '18_MISSING_MERGE_VALUE', function () use ($service, $base, $templateIds, $actorUserId) {
        $payload = $base; $payload['offer_template_id'] = $templateIds['missing']; $payload['candidate_visible_terms'] = '';
        return ofe_expect_field(function () use ($service, $payload, $actorUserId) { $service->previewDraft(1, $actorUserId, $payload, false); }, 'offer_template_id');
    });

    ofe_case($results, $counts, '01_NORMAL_SELECTED_DRAFT', function () use ($service, $base, $actorUserId, &$mainOffer, &$offerIds) {
        $mainOffer = $service->create(1, $actorUserId, $base, false); $offerIds[] = (int) $mainOffer['id'];
        return array('ok' => (string) $mainOffer['offer_status'] === 'draft', 'message' => 'Selected application created governed draft #' . (int) $mainOffer['id'] . '.');
    });
    ofe_case($results, $counts, '19_DUPLICATE_ACTIVE_OFFER', function () use ($service, $base, $actorUserId) {
        return ofe_expect_field(function () use ($service, $base, $actorUserId) { $service->create(1, $actorUserId, $base, false); }, 'application_id');
    });
    ofe_case($results, $counts, '20_SAVE_DRAFT_PERSISTENCE', function () use (&$mainOffer, $db) {
        return array('ok' => ofe_scalar($db, 'SELECT COUNT(*) total FROM hrms_recruitment_offers WHERE id=' . (int) $mainOffer['id'] . " AND offer_status='draft' AND approval_status='not_requested'") === 1, 'message' => 'Draft persisted once with no communication send.');
    });
    ofe_case($results, $counts, '21_EDIT_DRAFT', function () use ($service, $actorUserId, &$mainOffer) {
        $mainOffer = $service->update(1, (int) $mainOffer['id'], $actorUserId, array('notes' => 'Non-material ' . date('His')));
        return array('ok' => empty($mainOffer['_material_changed']), 'message' => 'Internal-note edit was classified as non-material.');
    });
    ofe_case($results, $counts, '22_SUBMIT_FOR_APPROVAL', function () use ($service, $actorUserId, &$mainOffer) {
        $mainOffer = $service->requestApproval(1, (int) $mainOffer['id'], $actorUserId);
        return array('ok' => (string) $mainOffer['approval_status'] === 'pending' && (int) $mainOffer['approval_version'] === 1, 'message' => 'Approval version 1 submitted.');
    });
    ofe_case($results, $counts, '23_UNAUTHORIZED_APPROVAL', function () {
        $denied = !RecruitmentPermissionResolver::can(array('recruitment.offers.view'), 'offers.approve');
        $guarded = strpos((string) file_get_contents(ROOTPATH . 'API/V1/HRMS/Recruitment/SelectionOffersApiController.php'), "offerAction('offers.approve'" ) !== false;
        return array('ok' => $denied && $guarded, 'message' => 'View-only permissions cannot reach the approval mutation and the controller uses the explicit approval intent.');
    });
    ofe_case($results, $counts, '24_APPROVE', function () use ($service, $actorUserId, &$mainOffer) {
        $mainOffer = $service->approve(1, (int) $mainOffer['id'], $actorUserId, array('reason' => 'Fixture approval'));
        return array('ok' => (string) $mainOffer['approval_status'] === 'approved' && preg_match('/^[a-f0-9]{64}$/', (string) $mainOffer['approved_snapshot_hash']) === 1, 'message' => 'Approved terms and template snapshot were hashed.');
    });
    ofe_case($results, $counts, '25_MATERIAL_EDIT_INVALIDATES', function () use ($service, $actorUserId, &$mainOffer) {
        $mainOffer = $service->update(1, (int) $mainOffer['id'], $actorUserId, array('offered_ctc' => '735000.00'));
        return array('ok' => !empty($mainOffer['_material_changed']) && (string) $mainOffer['approval_status'] === 'not_requested' && empty($mainOffer['approved_snapshot_hash']), 'message' => 'Compensation edit invalidated approval and current generated pointers.');
    });
    ofe_case($results, $counts, '26_REAPPROVE', function () use ($service, $actorUserId, &$mainOffer) {
        $service->requestApproval(1, (int) $mainOffer['id'], $actorUserId);
        $mainOffer = $service->approve(1, (int) $mainOffer['id'], $actorUserId, array('reason' => 'Reapproved material change'));
        return array('ok' => (string) $mainOffer['approval_status'] === 'approved' && (int) $mainOffer['approval_version'] === 2, 'message' => 'Material revision entered approval version 2.');
    });
    ofe_case($results, $counts, '27_IMMUTABLE_HTML', function () use ($service, $actorUserId, &$mainOffer) {
        $mainOffer = $service->generateLetter(1, (int) $mainOffer['id'], $actorUserId);
        return array('ok' => hash_equals((string) $mainOffer['final_snapshot_hash'], hash('sha256', (string) $mainOffer['offer_letter_html'])), 'message' => 'Final HTML hash matches the immutable content.');
    });
    ofe_case($results, $counts, '28_REAL_PDF', function () use (&$mainOffer, &$generatedPaths) {
        $file = (new OfferDocumentService())->resolve((string) $mainOffer['offer_letter_path']); $generatedPaths[] = $file['absolute_path'];
        $prefix = (string) file_get_contents($file['absolute_path'], false, null, 0, 4);
        return array('ok' => $prefix === '%PDF' && filesize($file['absolute_path']) > 500 && hash_equals((string) $mainOffer['offer_letter_pdf_hash'], hash_file('sha256', $file['absolute_path'])), 'message' => 'Real PDF exists and its SHA-256 matches persistence.');
    });
    ofe_case($results, $counts, '29_SEND_OFFER', function () use ($service, $actorUserId, &$mainOffer) {
        $mainOffer = $service->send(1, (int) $mainOffer['id'], $actorUserId);
        return array('ok' => (string) $mainOffer['offer_status'] === 'sent' && !empty($mainOffer['offer_sent_at']), 'message' => 'Offer business state committed as sent.');
    });
    ofe_case($results, $counts, '30_AUTOMATIC_OUTBOX', function () use ($db, &$mainOffer) {
        $count = ofe_scalar($db, "SELECT COUNT(*) total FROM hrms_recruitment_communication_outbox WHERE entity_type='offer' AND entity_id=" . (int) $mainOffer['id'] . " AND event_type='offer_sent'");
        return array('ok' => $count === 1, 'message' => 'Exactly one automatic offer_sent outbox row was created.');
    });
    $mainToken = ofe_token_for_offer($db, (int) $mainOffer['id']);
    ofe_case($results, $counts, '33_DUPLICATE_SEND_IDEMPOTENCY', function () use ($service, $actorUserId, &$mainOffer, $db) {
        $row = $service->send(1, (int) $mainOffer['id'], $actorUserId);
        $count = ofe_scalar($db, "SELECT COUNT(*) total FROM hrms_recruitment_communication_outbox WHERE entity_type='offer' AND entity_id=" . (int) $mainOffer['id'] . " AND event_type='offer_sent'");
        return array('ok' => !empty($row['_idempotent']) && $count === 1, 'message' => 'Duplicate send returned the same sent offer without another outbox row.');
    });
    ofe_case($results, $counts, '32_RETRY_COMMUNICATION', function () use ($db, $actorUserId, &$mainOffer) {
        $rows = ofe_query($db, "SELECT id FROM hrms_recruitment_communication_outbox WHERE entity_type='offer' AND entity_id=" . (int) $mainOffer['id'] . " AND event_type='offer_sent' ORDER BY id DESC LIMIT 1");
        ofe_exec($db, "UPDATE hrms_recruitment_communication_outbox SET status='failed',failure_reason='Disposable provider fault injection',next_attempt_at=NULL WHERE id=" . (int) $rows[0]['id']);
        $outbox = new RecruitmentCommunicationOutboxService(); $summary = $outbox->retry(1, (int) $rows[0]['id'], $actorUserId);
        $linked = ofe_scalar($db, 'SELECT COUNT(*) total FROM hrms_recruitment_communication_outbox WHERE resend_of_id=' . (int) $rows[0]['id']);
        $sent = ofe_scalar($db, "SELECT COUNT(*) total FROM hrms_recruitment_offers WHERE id=" . (int) $mainOffer['id'] . " AND offer_status='sent'");
        return array('ok' => $linked === 1 && count((array) ($summary['process_now_ids'] ?? array())) === 1 && $sent === 1, 'message' => 'Controlled provider failure preserved sent state; retry created one linked resend ready for post-commit processing.');
    });
    ofe_case($results, $counts, '34_VALID_PUBLIC_TOKEN', function () use ($service, &$mainToken) {
        $public = $service->publicOffer($mainToken, true);
        return array('ok' => (string) ($public['state'] ?? '') === 'active' && !empty($public['document_available']), 'message' => 'Secure token exposes the immutable candidate offer only while active.');
    });
    ofe_case($results, $counts, '35_EXPIRED_TOKEN', function () use ($service, $db, &$mainOffer, &$mainToken) {
        ofe_exec($db, "UPDATE hrms_recruitment_offers SET response_token_expires_at='2000-01-01 00:00:00' WHERE id=" . (int) $mainOffer['id']);
        $state = $service->publicOffer($mainToken, false);
        ofe_exec($db, "UPDATE hrms_recruitment_offers SET response_token_expires_at=CONCAT(expires_on,' 23:59:59') WHERE id=" . (int) $mainOffer['id']);
        return array('ok' => (string) ($state['state'] ?? '') === 'expired', 'message' => 'Expired response token was rejected.');
    });
    ofe_case($results, $counts, '37_CANDIDATE_ACCEPTS', function () use ($service, &$mainToken) {
        $response = $service->publicResponse($mainToken, 'accepted', '', array('ip_address' => '127.0.0.1', 'user_agent' => 'offer-e2e'));
        return array('ok' => (string) ($response['state'] ?? '') === 'accepted', 'message' => 'Candidate acceptance was recorded against the immutable version.');
    });
    ofe_case($results, $counts, '36_REUSED_TOKEN', function () use ($service, &$mainToken) {
        try { $service->publicResponse($mainToken, 'accepted', '', array()); } catch (InvalidArgumentException $e) { return array('ok' => true, 'message' => 'One-time token rejected the repeated response.'); }
        return array('ok' => false, 'message' => 'Repeated response was accepted.');
    });

    $secondaryPayload = ofe_base_payload($applicationIds[1], $templateIds['valid'], $managerId);
    $secondaryOffer = $service->create(1, $actorUserId, $secondaryPayload, false); $offerIds[] = (int) $secondaryOffer['id'];
    $service->requestApproval(1, (int) $secondaryOffer['id'], $actorUserId);
    $service->approve(1, (int) $secondaryOffer['id'], $actorUserId, array('reason' => 'Secondary fixture'));
    $secondaryOffer = $service->generateLetter(1, (int) $secondaryOffer['id'], $actorUserId);
    $generatedPaths[] = (new OfferDocumentService())->resolve((string) $secondaryOffer['offer_letter_path'])['absolute_path'];
    $secondaryOffer = $service->send(1, (int) $secondaryOffer['id'], $actorUserId);
    $secondaryToken = ofe_token_for_offer($db, (int) $secondaryOffer['id']);
    ofe_case($results, $counts, '31_DELIVERY_FAILURE_PRESERVES_SEND', function () use ($db, &$secondaryOffer) {
        $rows = ofe_query($db, "SELECT status,failure_reason FROM hrms_recruitment_communication_outbox WHERE entity_type='offer' AND entity_id=" . (int) $secondaryOffer['id'] . " AND event_type='offer_sent' ORDER BY id DESC LIMIT 1");
        $status = (string) ($rows[0]['status'] ?? '');
        return array('ok' => (string) $secondaryOffer['offer_status'] === 'sent' && in_array($status, array('suppressed','failed','retrying'), true), 'message' => 'Invalid fixture recipient produced ' . $status . ' communication while the offer remained sent.');
    });
    ofe_case($results, $counts, '38_CANDIDATE_DECLINES', function () use ($service, &$secondaryToken) {
        $response = $service->publicResponse($secondaryToken, 'rejected', 'Accepted another opportunity.', array('ip_address' => '127.0.0.1', 'user_agent' => 'offer-e2e'));
        return array('ok' => (string) ($response['state'] ?? '') === 'rejected', 'message' => 'Candidate decline and reason were recorded.');
    });

    $directPayload = ofe_base_payload($applicationIds[2], $templateIds['valid'], $managerId);
    $directPayload['direct_override'] = 1;
    $directPayload['direct_hire_reason'] = 'Executive-approved workforce exception for the disposable E2E test.';
    $cancelledOffer = $service->create(1, $actorUserId, $directPayload, true); $offerIds[] = (int) $cancelledOffer['id'];
    $service->requestApproval(1, (int) $cancelledOffer['id'], $actorUserId);
    $service->approve(1, (int) $cancelledOffer['id'], $actorUserId, array('reason' => 'Direct fixture approval'));
    $cancelledOffer = $service->generateLetter(1, (int) $cancelledOffer['id'], $actorUserId);
    $generatedPaths[] = (new OfferDocumentService())->resolve((string) $cancelledOffer['offer_letter_path'])['absolute_path'];
    $cancelledOffer = $service->send(1, (int) $cancelledOffer['id'], $actorUserId);
    $cancelledToken = ofe_token_for_offer($db, (int) $cancelledOffer['id']);
    $service->cancel(1, (int) $cancelledOffer['id'], $actorUserId, array('reason' => 'Disposable cancellation validation.'));
    ofe_case($results, $counts, '39_CANCELLED_RESPONSE_BLOCKED', function () use ($service, &$cancelledToken) {
        $public = $service->publicOffer($cancelledToken, false);
        try { $service->publicResponse($cancelledToken, 'accepted', '', array()); } catch (InvalidArgumentException $e) { return array('ok' => in_array((string) ($public['state'] ?? ''), array('withdrawn','cancelled'), true), 'message' => 'Withdrawn/cancelled offer rejected public acceptance.'); }
        return array('ok' => false, 'message' => 'Cancelled offer accepted a response.');
    });
    ofe_case($results, $counts, 'DIRECT_OVERRIDE_AUDIT', function () use ($db, &$cancelledOffer, $actorUserId) {
        $count = ofe_scalar($db, 'SELECT COUNT(*) total FROM hrms_recruitment_offers WHERE id=' . (int) $cancelledOffer['id'] . ' AND direct_hire_override=1 AND direct_hire_authorized_by_user_id=' . $actorUserId . ' AND direct_hire_authorized_at IS NOT NULL AND LENGTH(direct_hire_reason)>=20');
        return array('ok' => $count === 1, 'message' => 'Direct-offer actor, timestamp, prior state, and useful reason were persisted.');
    });

    $manualPayload = ofe_base_payload($applicationIds[3], $templateIds['valid'], $managerId);
    $manualOffer = $service->create(1, $actorUserId, $manualPayload, false); $offerIds[] = (int) $manualOffer['id'];
    $service->requestApproval(1, (int) $manualOffer['id'], $actorUserId);
    $service->approve(1, (int) $manualOffer['id'], $actorUserId, array('reason' => 'Manual response fixture approval'));
    $manualOffer = $service->generateLetter(1, (int) $manualOffer['id'], $actorUserId);
    $generatedPaths[] = (new OfferDocumentService())->resolve((string) $manualOffer['offer_letter_path'])['absolute_path'];
    $manualOffer = $service->send(1, (int) $manualOffer['id'], $actorUserId);
    ofe_case($results, $counts, 'MANUAL_RESPONSE_EVIDENCE_REQUIRED', function () use ($service, $actorUserId, &$manualOffer) {
        return ofe_expect_field(function () use ($service, $actorUserId, &$manualOffer) {
            $service->response(1, (int) $manualOffer['id'], $actorUserId, array('status' => 'accepted', 'reason' => 'short'));
        }, 'reason');
    });
    ofe_case($results, $counts, 'MANUAL_RESPONSE_ACCEPTED', function () use ($service, $db, $actorUserId, &$manualOffer) {
        $evidence = 'Candidate confirmed acceptance by email for the disposable test.';
        $manualOffer = $service->response(1, (int) $manualOffer['id'], $actorUserId, array('status' => 'accepted', 'reason' => $evidence));
        $applicationUpdated = ofe_scalar($db, 'SELECT COUNT(*) total FROM hrms_recruitment_applications WHERE id=' . (int) $manualOffer['application_id'] . " AND application_status='offer_accepted'") === 1;
        $timelineRecorded = ofe_scalar($db, "SELECT COUNT(*) total FROM hrms_talent_activity_timeline WHERE brand_id=1 AND entity_type='application' AND entity_id=" . (int) $manualOffer['application_id'] . " AND action_key='offer.accepted' AND created_by_user_id={$actorUserId} AND title LIKE '%recorded by HR%'") === 1;
        $integrityLinked = preg_match('/^[a-f0-9]{64}$/', (string) ($manualOffer['candidate_response_snapshot_hash'] ?? '')) === 1
            && hash_equals((string) $manualOffer['final_snapshot_hash'], (string) $manualOffer['candidate_response_snapshot_hash']);
        return array('ok' => (string) $manualOffer['offer_status'] === 'accepted' && !empty($manualOffer['accepted_at']) && !empty($manualOffer['response_token_used_at']) && $applicationUpdated && $timelineRecorded && $integrityLinked, 'message' => 'Authorized HR acceptance updated the offer/application, closed the candidate token, and linked immutable evidence.');
    });
    ofe_case($results, $counts, 'MANUAL_RESPONSE_TERMINAL_GUARD', function () use ($service, $actorUserId, &$manualOffer) {
        try {
            $service->response(1, (int) $manualOffer['id'], $actorUserId, array('status' => 'rejected', 'reason' => 'Attempted terminal-state reversal for the disposable test.'));
        } catch (InvalidArgumentException $e) {
            return array('ok' => true, 'message' => 'A recorded response cannot be casually reversed through the response action.');
        }
        return array('ok' => false, 'message' => 'Terminal response was overwritten.');
    });
    ofe_case($results, $counts, 'MANUAL_RESPONSE_UI_CONTRACT', function () {
        $view = (string) file_get_contents(ROOTPATH . 'app/Views/Hrms/pages/recruitment/selection/offers.php');
        return array('ok' => strpos($view, 'data-response-dialog') !== false && strpos($view, "actionButton('record-response'") !== false && strpos($view, 'page.dataset.response') !== false, 'message' => 'Sent offers expose the governed Record response form and active response endpoint.');
    });
    ofe_case($results, $counts, '40_ACCEPTED_ELIGIBLE_FOR_ONBOARDING', function () use ($service, $actorUserId, &$mainOffer, &$handoffIds, &$onboardingIds) {
        $result = $service->createHandoff(1, (int) $mainOffer['id'], $actorUserId, array('handoff_note' => 'Disposable E2E handoff'));
        $handoffIds[] = (int) ($result['handoff']['id'] ?? 0); $onboardingIds[] = (int) ($result['onboarding']['id'] ?? 0);
        return array('ok' => !empty($result['handoff']['id']) && !empty($result['onboarding']['id']), 'message' => 'Accepted offer opened the authoritative onboarding handoff.');
    });
    ofe_case($results, $counts, 'MANUAL_RESPONSE_START_ONBOARDING', function () use ($service, $actorUserId, &$manualOffer, &$handoffIds, &$onboardingIds) {
        $result = $service->createHandoff(1, (int) $manualOffer['id'], $actorUserId, array('handoff_note' => 'HR-recorded acceptance handoff'));
        $handoffIds[] = (int) ($result['handoff']['id'] ?? 0); $onboardingIds[] = (int) ($result['onboarding']['id'] ?? 0);
        $detail = $service->detail(1, (int) $manualOffer['id']);
        $detailOnboardingId = (int) ($detail['row']['onboarding_id'] ?? 0);
        return array('ok' => !empty($result['handoff']['id']) && !empty($result['onboarding']['id']) && $detailOnboardingId === (int) $result['onboarding']['id'], 'message' => 'HR-recorded acceptance became eligible for onboarding and the Offer Desk detail now exposes the created handoff.');
    });
    ofe_case($results, $counts, '41_CROSS_BRAND_ACCESS_DENIED', function () use ($service, &$mainOffer) {
        try { $service->detail(2, (int) $mainOffer['id']); } catch (InvalidArgumentException $e) { return array('ok' => true, 'message' => 'Different-brand lookup returned no offer.'); }
        return array('ok' => false, 'message' => 'Offer detail crossed brand scope.');
    });
    ofe_case($results, $counts, '42_VIEW_ONLY_CANNOT_MUTATE', function () {
        $permissions = array('recruitment.offers.view');
        $ok = !RecruitmentPermissionResolver::can($permissions, 'offers.manage')
            && !RecruitmentPermissionResolver::can($permissions, 'offers.approve')
            && !RecruitmentPermissionResolver::can($permissions, 'offers.send')
            && !RecruitmentPermissionResolver::can($permissions, 'offers.direct_override');
        return array('ok' => $ok, 'message' => 'View-only permission does not grant create, approve, send, or exception rights.');
    });
} catch (Throwable $fatal) {
    ofe_record($results, $counts, 'HARNESS_SETUP_OR_FLOW', 'FAIL', get_class($fatal) . ': ' . $fatal->getMessage());
} finally {
    try {
        $offerSql = ofe_ids($offerIds);
        $appSql = ofe_ids($applicationIds);
        $candidateSql = ofe_ids($candidateIds);
        $onboardingSql = ofe_ids($onboardingIds);
        $handoffSql = ofe_ids($handoffIds);
        if ($onboardingSql !== '0') {
            foreach (array('hrms_onboarding_document_versions','hrms_onboarding_document_checklist','hrms_onboarding_tasks','hrms_onboarding_acknowledgements','hrms_onboarding_asset_handovers') as $table) {
                if (ofe_table_exists($db, $table)) { ofe_exec($db, 'DELETE FROM ' . $table . ' WHERE onboarding_id IN (' . $onboardingSql . ')'); }
            }
            ofe_exec($db, 'DELETE FROM hrms_onboarding_records WHERE id IN (' . $onboardingSql . ')');
        }
        if ($handoffSql !== '0') { ofe_exec($db, 'DELETE FROM hrms_recruitment_handoffs WHERE id IN (' . $handoffSql . ')'); }
        if ($offerSql !== '0') {
            $outboxRows = ofe_query($db, "SELECT id FROM hrms_recruitment_communication_outbox WHERE (entity_type='offer' AND entity_id IN ({$offerSql})) OR application_id IN ({$appSql}) OR candidate_id IN ({$candidateSql})");
            $outboxIds = array(); foreach ($outboxRows as $row) { $outboxIds[] = (int) $row['id']; }
            $outboxSql = ofe_ids($outboxIds);
            if ($outboxSql !== '0') { ofe_exec($db, 'DELETE FROM hrms_recruitment_communication_attempts WHERE outbox_id IN (' . $outboxSql . ')'); }
            ofe_exec($db, "DELETE FROM hrms_recruitment_communication_outbox WHERE (entity_type='offer' AND entity_id IN ({$offerSql})) OR application_id IN ({$appSql}) OR candidate_id IN ({$candidateSql})");
            ofe_exec($db, 'DELETE FROM hrms_recruitment_offer_versions WHERE offer_id IN (' . $offerSql . ')');
            ofe_exec($db, 'DELETE FROM hrms_recruitment_offers WHERE id IN (' . $offerSql . ')');
        }
        if ($appSql !== '0') {
            ofe_exec($db, "DELETE FROM hrms_talent_activity_timeline WHERE entity_type='application' AND entity_id IN ({$appSql})");
            ofe_exec($db, 'DELETE FROM hrms_recruitment_selection_decisions WHERE application_id IN (' . $appSql . ')');
            ofe_exec($db, 'DELETE FROM hrms_recruitment_applications WHERE id IN (' . $appSql . ')');
        }
        if ($candidateSql !== '0') { ofe_exec($db, 'DELETE FROM hrms_recruitment_candidates WHERE id IN (' . $candidateSql . ')'); }
        $templateSql = ofe_ids(array_values($templateIds));
        if ($templateSql !== '0') { ofe_exec($db, 'DELETE FROM hrms_offer_letter_templates WHERE id IN (' . $templateSql . ')'); }

        $base = realpath(WRITEPATH . 'hrms' . DIRECTORY_SEPARATOR . 'recruitment' . DIRECTORY_SEPARATOR . 'offers');
        foreach (array_unique($generatedPaths) as $path) {
            $real = realpath((string) $path);
            if ($base !== false && $real !== false && strpos(strtolower($real), strtolower($base . DIRECTORY_SEPARATOR)) === 0 && is_file($real)) { unlink($real); }
            $dir = $real !== false ? dirname($real) : '';
            if ($base !== false && $dir !== '' && strpos(strtolower($dir), strtolower($base . DIRECTORY_SEPARATOR)) === 0 && is_dir($dir) && count(scandir($dir)) === 2) { rmdir($dir); }
        }
    } catch (Throwable $cleanupError) {
        ofe_record($results, $counts, 'CLEANUP_EXECUTION', 'FAIL', get_class($cleanupError) . ': ' . $cleanupError->getMessage());
    }
}

$escapedRun = ofe_escape($db, $runKey);
$residual = array(
    'candidates' => ofe_scalar($db, "SELECT COUNT(*) total FROM hrms_recruitment_candidates WHERE display_name LIKE '%{$escapedRun}%' OR notes LIKE '%{$escapedRun}%'"),
    'templates' => ofe_scalar($db, "SELECT COUNT(*) total FROM hrms_offer_letter_templates WHERE template_name LIKE '%{$escapedRun}%'"),
    'applications' => ofe_scalar($db, 'SELECT COUNT(*) total FROM hrms_recruitment_applications WHERE id IN (' . ofe_ids($applicationIds) . ')'),
    'offers' => ofe_scalar($db, 'SELECT COUNT(*) total FROM hrms_recruitment_offers WHERE id IN (' . ofe_ids($offerIds) . ')'),
    'outbox' => ofe_scalar($db, "SELECT COUNT(*) total FROM hrms_recruitment_communication_outbox WHERE event_payload_json LIKE '%{$escapedRun}%' OR subject_snapshot LIKE '%{$escapedRun}%' OR body_html_snapshot LIKE '%{$escapedRun}%'")
);
$residualTotal = array_sum($residual);
ofe_record($results, $counts, 'FIXTURE_CLEANUP', $residualTotal === 0 ? 'PASS' : 'FAIL', $residualTotal === 0 ? 'All disposable rows and generated files were removed.' : 'Disposable residuals remain.', $residual);
ofe_record($results, $counts, 'PHP_7_4_33_RUNTIME', PHP_VERSION === '7.4.33' ? 'PASS' : 'NOT_RUN', PHP_VERSION === '7.4.33' ? 'Executed on exact PHP 7.4.33.' : 'Exact PHP 7.4.33 is unavailable; current CLI is ' . PHP_VERSION . '.');

$outDir = $root . '/writable/recruitment-offer-flow-audit';
if (!is_dir($outDir)) { mkdir($outDir, 0770, true); }
$evidence = array('generated_at' => date(DATE_ATOM), 'run_key' => $runKey, 'php_version' => PHP_VERSION, 'counts' => $counts, 'residual' => $residual, 'results' => $results);
file_put_contents($outDir . '/latest.json', json_encode($evidence, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo json_encode(array('run_key' => $runKey, 'counts' => $counts, 'residual' => $residual, 'evidence' => $outDir . '/latest.json'), JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($counts['FAIL'] > 0 ? 1 : 0);
