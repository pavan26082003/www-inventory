<?php

/**
 * Disposable sent-offer fixture for authenticated Offer Desk browser checks.
 * Usage: php manage_manual_response_browser_fixture.php create|create-onboarding|cleanup
 * PHP 7.4 compatible.
 */

$root = require dirname(__DIR__, 2) . '/appraisals/e2e/bootstrap.php';
if (!defined('ROOTPATH')) { define('ROOTPATH', rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR); }
if (!defined('APPPATH')) { define('APPPATH', ROOTPATH . 'app' . DIRECTORY_SEPARATOR); }
if (!defined('WRITEPATH')) { define('WRITEPATH', ROOTPATH . 'writable' . DIRECTORY_SEPARATOR); }
if (!function_exists('site_url')) {
    function site_url($uri = '') { return 'http://localhost/index.php/' . ltrim((string) $uri, '/'); }
}

use App\Services\HRMS\Recruitment\OfferDocumentService;
use App\Services\HRMS\Recruitment\OfferWorkflowService;
use App\Models\HRMS\HRMSOnboardingDocumentsModel;
use App\Services\HRMS\Recruitment\RecruitmentDocumentStorage;
use Config\ERP_Database;
use Config\HRMS_Database;

$statePath = WRITEPATH . 'recruitment-manual-response-browser-fixture.json';
$personaPath = WRITEPATH . 'recruitment-setup-browser-fixture.json';
$action = isset($argv[1]) ? strtolower(trim((string) $argv[1])) : '';

function mrbf_escape(mysqli $db, string $value): string
{
    return $db->real_escape_string($value);
}

function mrbf_exec(mysqli $db, string $sql): void
{
    if (!$db->query($sql)) { throw new RuntimeException($db->error . ' SQL=' . $sql); }
}

function mrbf_rows(mysqli $db, string $sql): array
{
    $result = $db->query($sql);
    if (!$result) { throw new RuntimeException($db->error . ' SQL=' . $sql); }
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
    return $rows;
}

function mrbf_insert(mysqli $db, string $sql): int
{
    mrbf_exec($db, $sql);
    return (int) $db->insert_id;
}

function mrbf_ids(array $ids): string
{
    $ids = array_values(array_filter(array_unique(array_map('intval', $ids)), function ($id) { return $id > 0; }));
    return empty($ids) ? '0' : implode(',', $ids);
}

function mrbf_table_exists(mysqli $db, string $table): bool
{
    $rows = mrbf_rows($db, "SELECT COUNT(*) total FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='" . mrbf_escape($db, $table) . "'");
    return (int) ($rows[0]['total'] ?? 0) === 1;
}

function mrbf_save(string $path, array $state): void
{
    if (file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) === false) {
        throw new RuntimeException('Unable to save manual-response browser fixture state.');
    }
}

function mrbf_remove_owned_tree(string $relativePath): bool
{
    $root = realpath(rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'recruitment');
    $target = realpath(rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, trim($relativePath, '/')));
    if ($target === false) { return true; }
    if ($root === false || strpos(strtolower($target), strtolower($root . DIRECTORY_SEPARATOR)) !== 0) {
        throw new RuntimeException('Refusing to remove a fixture path outside Recruitment writable storage.');
    }
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($target, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($iterator as $item) {
        if ($item->isDir()) { @rmdir($item->getPathname()); }
        else { @unlink($item->getPathname()); }
    }
    @rmdir($target);
    return !is_dir($target);
}

function mrbf_cleanup(mysqli $db, string $statePath): array
{
    $raw = is_file($statePath) ? file_get_contents($statePath) : '';
    $state = is_string($raw) ? json_decode($raw, true) : array();
    if (!is_array($state)) { $state = array(); }
    $offerId = (int) ($state['offer_id'] ?? 0);
    $applicationId = (int) ($state['application_id'] ?? 0);
    $candidateId = (int) ($state['candidate_id'] ?? 0);
    $templateId = (int) ($state['template_id'] ?? 0);
    $requirementId = (int) ($state['requirement_id'] ?? 0);
    $handoffIds = array();
    $onboardingIds = array();
    $ownedFileCleanupOk = true;

    if ($offerId > 0) {
        $handoffs = mrbf_rows($db, 'SELECT id,onboarding_id FROM hrms_recruitment_handoffs WHERE offer_id=' . $offerId);
        foreach ($handoffs as $row) {
            $handoffIds[] = (int) ($row['id'] ?? 0);
            $onboardingIds[] = (int) ($row['onboarding_id'] ?? 0);
        }
        $onboardingSql = mrbf_ids($onboardingIds);
        if ($onboardingSql !== '0') {
            if (mrbf_table_exists($db, 'hrms_onboarding_acknowledgements')) {
                $signedFiles = mrbf_rows($db, 'SELECT signed_file_path FROM hrms_onboarding_acknowledgements WHERE onboarding_id IN (' . $onboardingSql . ') AND signed_file_path IS NOT NULL');
                $signedStorage = new RecruitmentDocumentStorage();
                foreach ($signedFiles as $signedFile) {
                    $signedStorage->deleteSignedAcknowledgement((string) ($signedFile['signed_file_path'] ?? ''));
                }
            }
            if (mrbf_table_exists($db, 'hrms_onboarding_document_versions')) {
                $versions = mrbf_rows($db, 'SELECT storage_path FROM hrms_onboarding_document_versions WHERE onboarding_id IN (' . $onboardingSql . ')');
                $storage = new RecruitmentDocumentStorage();
                foreach ($versions as $version) {
                    $storage->deleteOnboardingFile((string) ($version['storage_path'] ?? ''));
                }
            }
            foreach ($onboardingIds as $fixtureOnboardingId) {
                $ownedFileCleanupOk = mrbf_remove_owned_tree('recruitment/onboarding-documents/1/' . (int) $fixtureOnboardingId) && $ownedFileCleanupOk;
                $ownedFileCleanupOk = mrbf_remove_owned_tree('recruitment/onboarding-signed-acknowledgements/1/' . (int) $fixtureOnboardingId) && $ownedFileCleanupOk;
            }
            foreach (array('hrms_onboarding_document_versions','hrms_onboarding_document_checklist','hrms_onboarding_tasks','hrms_onboarding_acknowledgements','hrms_onboarding_asset_handovers') as $table) {
                if (mrbf_table_exists($db, $table)) { mrbf_exec($db, 'DELETE FROM ' . $table . ' WHERE onboarding_id IN (' . $onboardingSql . ')'); }
            }
            if (mrbf_table_exists($db, 'hrms_talent_activity_timeline')) {
                mrbf_exec($db, "DELETE FROM hrms_talent_activity_timeline WHERE entity_type='onboarding' AND entity_id IN (" . $onboardingSql . ')');
            }
            mrbf_exec($db, 'DELETE FROM hrms_onboarding_records WHERE id IN (' . $onboardingSql . ')');
        }
        $handoffSql = mrbf_ids($handoffIds);
        if ($handoffSql !== '0') { mrbf_exec($db, 'DELETE FROM hrms_recruitment_handoffs WHERE id IN (' . $handoffSql . ')'); }

        $onboardingFilter = $onboardingSql !== '0' ? " OR (entity_type='onboarding' AND entity_id IN ({$onboardingSql}))" : '';
        $outbox = mrbf_rows($db, "SELECT id FROM hrms_recruitment_communication_outbox WHERE (entity_type='offer' AND entity_id={$offerId}) OR application_id={$applicationId} OR candidate_id={$candidateId}{$onboardingFilter}");
        $outboxIds = array();
        foreach ($outbox as $row) { $outboxIds[] = (int) ($row['id'] ?? 0); }
        $outboxSql = mrbf_ids($outboxIds);
        if ($outboxSql !== '0') { mrbf_exec($db, 'DELETE FROM hrms_recruitment_communication_attempts WHERE outbox_id IN (' . $outboxSql . ')'); }
        mrbf_exec($db, "DELETE FROM hrms_recruitment_communication_outbox WHERE (entity_type='offer' AND entity_id={$offerId}) OR application_id={$applicationId} OR candidate_id={$candidateId}{$onboardingFilter}");
        mrbf_exec($db, 'DELETE FROM hrms_recruitment_offer_versions WHERE offer_id=' . $offerId);
        mrbf_exec($db, 'DELETE FROM hrms_recruitment_offers WHERE id=' . $offerId);
    }
    if ($applicationId > 0) {
        mrbf_exec($db, "DELETE FROM hrms_talent_activity_timeline WHERE entity_type='application' AND entity_id={$applicationId}");
        mrbf_exec($db, 'DELETE FROM hrms_recruitment_selection_decisions WHERE application_id=' . $applicationId);
        mrbf_exec($db, 'DELETE FROM hrms_recruitment_applications WHERE id=' . $applicationId);
    }
    if ($candidateId > 0) { mrbf_exec($db, 'DELETE FROM hrms_recruitment_candidates WHERE id=' . $candidateId); }
    if ($templateId > 0) { mrbf_exec($db, 'DELETE FROM hrms_offer_letter_templates WHERE id=' . $templateId); }
    if ($requirementId > 0 && mrbf_table_exists($db, 'hrms_onboarding_document_requirements')) {
        mrbf_exec($db, 'DELETE FROM hrms_onboarding_document_requirements WHERE id=' . $requirementId . ' AND brand_id=1');
    }

    $path = (string) ($state['generated_path'] ?? '');
    $base = realpath(WRITEPATH . 'hrms' . DIRECTORY_SEPARATOR . 'recruitment' . DIRECTORY_SEPARATOR . 'offers');
    $real = $path !== '' ? realpath($path) : false;
    if ($base !== false && $real !== false && strpos(strtolower($real), strtolower($base . DIRECTORY_SEPARATOR)) === 0 && is_file($real)) {
        unlink($real);
        $directory = dirname($real);
        if (is_dir($directory) && count(scandir($directory)) === 2) { rmdir($directory); }
    }

    $remaining = array(
        'candidate' => $candidateId > 0 ? count(mrbf_rows($db, 'SELECT id FROM hrms_recruitment_candidates WHERE id=' . $candidateId)) : 0,
        'application' => $applicationId > 0 ? count(mrbf_rows($db, 'SELECT id FROM hrms_recruitment_applications WHERE id=' . $applicationId)) : 0,
        'offer' => $offerId > 0 ? count(mrbf_rows($db, 'SELECT id FROM hrms_recruitment_offers WHERE id=' . $offerId)) : 0,
        'template' => $templateId > 0 ? count(mrbf_rows($db, 'SELECT id FROM hrms_offer_letter_templates WHERE id=' . $templateId)) : 0,
        'handoff' => $offerId > 0 ? count(mrbf_rows($db, 'SELECT id FROM hrms_recruitment_handoffs WHERE offer_id=' . $offerId)) : 0,
        'onboarding' => !empty($onboardingIds) ? count(mrbf_rows($db, 'SELECT id FROM hrms_onboarding_records WHERE id IN (' . mrbf_ids($onboardingIds) . ')')) : 0,
        'requirement' => $requirementId > 0 ? count(mrbf_rows($db, 'SELECT id FROM hrms_onboarding_document_requirements WHERE id=' . $requirementId . ' AND brand_id=1')) : 0,
        'owned_files' => $ownedFileCleanupOk ? 0 : 1,
    );
    if (array_sum($remaining) === 0 && is_file($statePath)) { unlink($statePath); }
    return $remaining;
}

$db = HRMS_Database::connect();
if ($action === 'cleanup') {
    echo json_encode(array('cleanup' => mrbf_cleanup($db, $statePath)), JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(0);
}
if (!in_array($action, array('create', 'create-onboarding'), true)) {
    fwrite(STDERR, 'Usage: php manage_manual_response_browser_fixture.php create|create-onboarding|cleanup' . PHP_EOL);
    exit(2);
}
if (is_file($statePath) && array_sum(mrbf_cleanup($db, $statePath)) !== 0) {
    throw new RuntimeException('Previous manual-response browser fixture cleanup failed.');
}

$persona = is_file($personaPath) ? json_decode((string) file_get_contents($personaPath), true) : array();
$actorUserId = is_array($persona) ? (int) ($persona['hrms_id'] ?? 0) : 0;
if ($actorUserId <= 0) { throw new RuntimeException('Create the authenticated Recruitment browser persona first.'); }
$references = mrbf_rows($db, "SELECT j.id job_id,u.id manager_id FROM hrms_recruitment_jobs j JOIN hrms_users u ON u.brand_id=j.brand_id AND u.id={$actorUserId} AND u.status='active' WHERE j.brand_id=1 AND j.status='open' ORDER BY j.id LIMIT 1");
if (empty($references)) { throw new RuntimeException('Required open job and active browser actor are unavailable.'); }

$runKey = 'RESPONSE-UI-' . date('Ymd-His') . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
$jobId = (int) $references[0]['job_id'];
$managerId = (int) $references[0]['manager_id'];
$state = array('run_key' => $runKey, 'candidate_id' => 0, 'application_id' => 0, 'template_id' => 0, 'offer_id' => 0, 'onboarding_id' => 0, 'checklist_id' => 0, 'requirement_id' => 0, 'generated_path' => '');
try {
    $templateHtml = '<h2>Employment offer</h2><p>Dear {{candidate_name}},</p><p>We offer you {{job_title}} at {{company_name}}.</p><p>{{currency_code}} {{offered_ctc}} &middot; Join {{joining_date}} &middot; Respond {{expires_on}}.</p><p>Manager: {{reporting_manager}}</p>';
    $state['template_id'] = mrbf_insert($db, "INSERT INTO hrms_offer_letter_templates (brand_id,template_name,template_type,description,version_no,approval_status,approved_by_user_id,approved_at,template_html,status,is_default,created_by_user_id,created_at) VALUES (1,'" . mrbf_escape($db, $runKey . ' template') . "','general','Disposable manual-response browser template',1,'approved',{$actorUserId},NOW(),'" . mrbf_escape($db, $templateHtml) . "','active',0,{$actorUserId},NOW())");
    $email = strtolower($runKey) . '@example.invalid';
    $candidateName = $runKey . ' Candidate';
    $state['candidate_id'] = mrbf_insert($db, "INSERT INTO hrms_recruitment_candidates (brand_id,first_name,last_name,display_name,email,mobile,source,candidate_status,notes,created_by_user_id,created_at) VALUES (1,'Response','Browser','" . mrbf_escape($db, $candidateName) . "','" . mrbf_escape($db, $email) . "','9000000088','manual','selected','" . mrbf_escape($db, $runKey) . "',{$actorUserId},NOW())");
    $state['application_id'] = mrbf_insert($db, "INSERT INTO hrms_recruitment_applications (brand_id,job_id,candidate_id,application_status,inbox_status,source_channel,assigned_recruiter_user_id,applied_at,selected_at,created_at) VALUES (1,{$jobId}," . (int) $state['candidate_id'] . ",'selected','accepted','manual',{$actorUserId},NOW(),NOW(),NOW())");
    mrbf_insert($db, "INSERT INTO hrms_recruitment_selection_decisions (brand_id,application_id,candidate_id,job_id,decision_status,outcome_classification,decision_reason,decided_by_user_id,decided_at,created_at) VALUES (1," . (int) $state['application_id'] . ',' . (int) $state['candidate_id'] . ",{$jobId},'select','selected','" . mrbf_escape($db, $runKey) . "',{$actorUserId},NOW(),NOW())");
    mrbf_save($statePath, $state);

    $service = new OfferWorkflowService();
    $payload = array(
        'application_id' => (int) $state['application_id'],
        'offered_ctc' => '720000.00',
        'currency_code' => 'INR',
        'joining_date' => date('Y-m-d', strtotime('+45 days')),
        'expires_on' => date('Y-m-d', strtotime('+20 days')),
        'employment_type' => 'full_time',
        'initial_employment_stage' => 'probation',
        'probation_months' => 6,
        'reporting_manager_user_id' => $managerId,
        'offer_template_id' => (int) $state['template_id'],
        'candidate_visible_terms' => 'Employment is subject to the approved joining documentation.',
        'notes' => $runKey,
        'direct_override' => 0,
    );
    $offer = $service->create(1, $actorUserId, $payload, false);
    $state['offer_id'] = (int) $offer['id'];
    mrbf_save($statePath, $state);
    $service->requestApproval(1, (int) $state['offer_id'], $actorUserId);
    $service->approve(1, (int) $state['offer_id'], $actorUserId, array('reason' => 'Disposable browser acceptance approval'));
    $offer = $service->generateLetter(1, (int) $state['offer_id'], $actorUserId);
    $state['generated_path'] = (new OfferDocumentService())->resolve((string) $offer['offer_letter_path'])['absolute_path'];
    mrbf_save($statePath, $state);
    $offer = $service->send(1, (int) $state['offer_id'], $actorUserId);
    if ($action === 'create-onboarding') {
        $offer = $service->response(1, (int) $state['offer_id'], $actorUserId, array(
            'status' => 'accepted',
            'reason' => 'Disposable browser fixture acceptance recorded by authenticated HR.',
        ));
        $handoff = $service->createHandoff(1, (int) $state['offer_id'], $actorUserId, array());
        $state['onboarding_id'] = (int) ($handoff['onboarding']['id'] ?? 0);
        if ($state['onboarding_id'] <= 0) {
            throw new RuntimeException('Unable to create disposable onboarding case.');
        }

        $docs = new HRMSOnboardingDocumentsModel();
        $recordRows = mrbf_rows($db, 'SELECT * FROM hrms_onboarding_records WHERE brand_id=1 AND id=' . (int) $state['onboarding_id'] . ' LIMIT 1');
        $record = $recordRows[0] ?? array();
        $docs->ensureChecklistRows(1, (int) $state['onboarding_id'], (int) $state['candidate_id'], $record);
        $checklist = mrbf_rows($db, 'SELECT id FROM hrms_onboarding_document_checklist WHERE onboarding_id=' . (int) $state['onboarding_id'] . ' ORDER BY id LIMIT 1');
        if (empty($checklist)) {
            $erp = ERP_Database::connect();
            try {
                $types = mrbf_rows($erp, "SELECT id FROM dms_document_types WHERE status='active' ORDER BY id LIMIT 1");
            } finally {
                $erp->close();
            }
            $typeId = (int) ($types[0]['id'] ?? 0);
            if ($typeId <= 0) {
                throw new RuntimeException('An active DMS document type is required for the disposable onboarding checklist.');
            }
            $state['requirement_id'] = $docs->saveRequirement(1, array(
                'document_type_id' => $typeId,
                'is_required' => 1,
                'is_active' => 1,
                'sort_order' => 9999,
            ));
            $docs->ensureChecklistRows(1, (int) $state['onboarding_id'], (int) $state['candidate_id'], $record);
            $checklist = mrbf_rows($db, 'SELECT id FROM hrms_onboarding_document_checklist WHERE onboarding_id=' . (int) $state['onboarding_id'] . ' ORDER BY id LIMIT 1');
        }
        $state['checklist_id'] = (int) ($checklist[0]['id'] ?? 0);
        if ($state['checklist_id'] <= 0) {
            throw new RuntimeException('Unable to create disposable onboarding document checklist item.');
        }
        mrbf_save($statePath, $state);
    }
    echo json_encode(array(
        'run_key' => $runKey,
        'candidate_name' => $candidateName,
        'offer_id' => (int) $offer['id'],
        'status' => (string) $offer['offer_status'],
        'onboarding_id' => (int) $state['onboarding_id'],
        'checklist_id' => (int) $state['checklist_id'],
        'upload_fixture' => (string) $state['generated_path'],
    ), JSON_UNESCAPED_SLASHES) . PHP_EOL;
} catch (Throwable $exception) {
    try { mrbf_cleanup($db, $statePath); } catch (Throwable $ignored) {}
    fwrite(STDERR, get_class($exception) . ': ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
