<?php
/**
 * Governed Recruitment offer/onboarding fixture test.
 *
 * This script refuses production and requires both --write-fixtures and an
 * HRMS_DB_DATABASE value beginning with codex_recruitment_offer_. It writes
 * only uniquely prefixed rows to that disposable clone and cleans them in a
 * guaranteed reverse-order phase.
 *
 * PHP 7.4 compatible.
 */

$root = dirname(__DIR__, 3);
if (!defined('APPPATH')) {
    define('APPPATH', $root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR);
}
if (!defined('WRITEPATH')) {
    define('WRITEPATH', $root . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR);
}
require $root . '/tests/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\HRMSOnboardingDocumentsModel;
use App\Models\HRMS\Recruitment\OfferModel;
use App\Services\HRMS\Recruitment\OfferDocumentService;
use App\Services\HRMS\Recruitment\OfferWorkflowService;
use App\Services\HRMS\Recruitment\RecruitmentDocumentStorage;
use App\Services\HRMS\Recruitment\RecruitmentOnboardingWorkflowService;
use Config\HRMS_Database;

final class RecruitmentFixtureUpload
{
    private $path;
    private $name;
    private $mime;
    private $moved = false;

    public function __construct(string $path, string $name, string $mime)
    {
        $this->path = $path;
        $this->name = $name;
        $this->mime = $mime;
    }

    public function isValid(): bool { return is_file($this->path) && !$this->moved; }
    public function hasMoved(): bool { return $this->moved; }
    public function getClientName(): string { return $this->name; }
    public function getSize(): int { return is_file($this->path) ? (int) filesize($this->path) : 0; }
    public function getMimeType(): string { return $this->mime; }
    public function move(string $targetDir, string $storedName, bool $overwrite = false): bool
    {
        $target = rtrim($targetDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $storedName;
        if (!$overwrite && is_file($target)) { throw new RuntimeException('Fixture target already exists.'); }
        if (!@rename($this->path, $target)) { throw new RuntimeException('Unable to move fixture upload.'); }
        $this->path = $target;
        $this->moved = true;
        return true;
    }
}

function rgo_record(array &$results, array &$counts, string $case, string $status, string $message, array $evidence = array()): void
{
    $results[] = array('case' => $case, 'status' => $status, 'message' => $message, 'evidence' => $evidence);
    if (isset($counts[$status])) { $counts[$status]++; }
    echo '[' . $status . '] ' . $case . ': ' . $message . PHP_EOL;
}

function rgo_insert(mysqli $db, string $table, array $data): int
{
    $columns = array_keys($data);
    $quoted = array_map(static function (string $column): string { return '`' . str_replace('`', '``', $column) . '`'; }, $columns);
    $sql = 'INSERT INTO `' . str_replace('`', '``', $table) . '` (' . implode(',', $quoted) . ') VALUES (' . implode(',', array_fill(0, count($columns), '?')) . ')';
    $stmt = $db->prepare($sql);
    if (!$stmt) { throw new RuntimeException('Fixture insert could not be prepared for ' . $table . '.'); }
    $values = array_values($data);
    $types = str_repeat('s', count($values));
    $bind = array($types);
    foreach ($values as $index => $value) { $bind[] = &$values[$index]; }
    call_user_func_array(array($stmt, 'bind_param'), $bind);
    if (!$stmt->execute()) { $message = $stmt->error; $stmt->close(); throw new RuntimeException('Fixture insert failed for ' . $table . ': ' . $message); }
    $id = (int) $stmt->insert_id;
    $stmt->close();
    return $id;
}

function rgo_one(mysqli $db, string $sql, array $params = array()): array
{
    $stmt = $db->prepare($sql);
    if (!$stmt) { throw new RuntimeException('Fixture query could not be prepared.'); }
    if (!empty($params)) {
        $values = array_values($params);
        $types = str_repeat('s', count($values));
        $bind = array($types);
        foreach ($values as $index => $value) { $bind[] = &$values[$index]; }
        call_user_func_array(array($stmt, 'bind_param'), $bind);
    }
    if (!$stmt->execute()) { $stmt->close(); throw new RuntimeException('Fixture query failed.'); }
    $result = $stmt->get_result();
    $row = $result ? ($result->fetch_assoc() ?: array()) : array();
    $stmt->close();
    return $row;
}

function rgo_delete(mysqli $db, string $sql, array $params = array()): void
{
    $stmt = $db->prepare($sql);
    if (!$stmt) { throw new RuntimeException('Fixture cleanup could not be prepared.'); }
    if (!empty($params)) {
        $values = array_values($params);
        $types = str_repeat('s', count($values));
        $bind = array($types);
        foreach ($values as $index => $value) { $bind[] = &$values[$index]; }
        call_user_func_array(array($stmt, 'bind_param'), $bind);
    }
    if (!$stmt->execute()) { $message = $stmt->error; $stmt->close(); throw new RuntimeException('Fixture cleanup failed: ' . $message); }
    $stmt->close();
}

function rgo_counts(mysqli $db, array $tables): array
{
    $counts = array();
    foreach ($tables as $table) {
        $row = rgo_one($db, 'SELECT COUNT(*) total FROM `' . str_replace('`', '``', $table) . '`');
        $counts[$table] = (int) ($row['total'] ?? 0);
    }
    return $counts;
}

function rgo_remove_owned_file(string $path, string $root): void
{
    $file = realpath($path);
    $safeRoot = realpath($root);
    if ($file === false || $safeRoot === false || !is_file($file)) { return; }
    $normalizedFile = strtolower(str_replace('\\', '/', $file));
    $normalizedRoot = rtrim(strtolower(str_replace('\\', '/', $safeRoot)), '/') . '/';
    if (strpos($normalizedFile, $normalizedRoot) !== 0) { throw new RuntimeException('Fixture file escaped its containment root.'); }
    @unlink($file);
    $dir = dirname($file);
    while (strtolower(str_replace('\\', '/', $dir)) !== rtrim(strtolower(str_replace('\\', '/', $safeRoot)), '/')) {
        if (!@rmdir($dir)) { break; }
        $dir = dirname($dir);
    }
}

$database = trim((string) getenv('HRMS_DB_DATABASE'));
if (!in_array('--write-fixtures', $argv, true) || strpos($database, 'codex_recruitment_offer_') !== 0 || $database === 'hrms_db') {
    fwrite(STDERR, "Refusing write mode. Use --write-fixtures with a codex_recruitment_offer_* disposable database.\n");
    exit(2);
}

$db = HRMS_Database::connect();
$actual = (string) (rgo_one($db, 'SELECT DATABASE() database_name')['database_name'] ?? '');
if ($actual !== $database) { throw new RuntimeException('Disposable database context mismatch.'); }

$tables = array(
    'hrms_recruitment_candidates','hrms_recruitment_jobs','hrms_recruitment_applications',
    'hrms_recruitment_selection_decisions','hrms_offer_letter_templates','hrms_recruitment_offers',
    'hrms_recruitment_offer_versions','hrms_recruitment_handoffs','hrms_onboarding_records',
    'hrms_onboarding_tasks','hrms_onboarding_document_checklist','hrms_onboarding_document_versions',
    'hrms_onboarding_acknowledgements','hrms_onboarding_asset_handovers','hrms_talent_activity_timeline',
);
$baseline = rgo_counts($db, $tables);
$results = array();
$counts = array('PASS' => 0, 'FAIL' => 0, 'NOT_RUN' => 0);
$ids = array('candidate' => 0, 'job' => 0, 'application' => 0, 'decision' => 0, 'template' => 0, 'offer' => 0, 'handoff' => 0, 'onboarding' => 0);
$ownedFiles = array();
$prefix = 'CODXRO_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3));
$cleanupError = '';

try {
    $actor = rgo_one($db, "SELECT id FROM hrms_users WHERE brand_id=1 AND status='active' ORDER BY id LIMIT 1");
    $branch = rgo_one($db, "SELECT id FROM hrms_branches WHERE brand_id=1 ORDER BY id LIMIT 1");
    $department = rgo_one($db, "SELECT id FROM hrms_departments WHERE brand_id=1 ORDER BY id LIMIT 1");
    $designation = rgo_one($db, "SELECT id FROM hrms_designations WHERE brand_id=1 ORDER BY id LIMIT 1");
    $actorId = (int) ($actor['id'] ?? 0);
    $branchId = (int) ($branch['id'] ?? 0);
    $departmentId = (int) ($department['id'] ?? 0);
    $designationId = (int) ($designation['id'] ?? 0);
    if ($actorId <= 0 || $branchId <= 0 || $departmentId <= 0 || $designationId <= 0) {
        throw new RuntimeException('Disposable clone lacks required brand-1 fixture dimensions.');
    }

    $ids['candidate'] = rgo_insert($db, 'hrms_recruitment_candidates', array(
        'brand_id' => 1, 'first_name' => $prefix, 'last_name' => 'Candidate',
        'display_name' => $prefix . ' Candidate', 'email' => strtolower($prefix) . '@example.invalid',
        'mobile' => '+919900' . random_int(100000, 999999), 'source' => 'manual',
        'candidate_status' => 'selected', 'created_by_user_id' => $actorId,
        'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
    ));
    $ids['job'] = rgo_insert($db, 'hrms_recruitment_jobs', array(
        'brand_id' => 1, 'branch_id' => $branchId, 'department_id' => $departmentId,
        'designation_id' => $designationId, 'job_title' => $prefix . ' Engineer',
        'job_code' => $prefix, 'openings' => 1, 'employment_type' => 'full_time',
        'status' => 'open', 'is_unplanned' => 1, 'unplanned_reason' => 'Disposable governed Recruitment test.',
        'created_by_user_id' => $actorId, 'recruiter_user_id' => $actorId,
        'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
    ));
    $ids['application'] = rgo_insert($db, 'hrms_recruitment_applications', array(
        'brand_id' => 1, 'job_id' => $ids['job'], 'candidate_id' => $ids['candidate'],
        'application_status' => 'selected', 'inbox_status' => 'accepted', 'source_channel' => 'manual',
        'assigned_recruiter_user_id' => $actorId, 'applied_at' => date('Y-m-d H:i:s'),
        'stage_changed_at' => date('Y-m-d H:i:s'), 'stage_changed_by_user_id' => $actorId,
        'selected_at' => date('Y-m-d H:i:s'), 'outcome_classification' => 'selected',
        'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
    ));
    $ids['decision'] = rgo_insert($db, 'hrms_recruitment_selection_decisions', array(
        'brand_id' => 1, 'application_id' => $ids['application'], 'candidate_id' => $ids['candidate'],
        'job_id' => $ids['job'], 'decision_status' => 'select', 'outcome_classification' => 'selected',
        'decision_reason' => 'Disposable governed Recruitment test.', 'decided_by_user_id' => $actorId,
        'decided_at' => date('Y-m-d H:i:s'), 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
    ));
    $ids['template'] = rgo_insert($db, 'hrms_offer_letter_templates', array(
        'brand_id' => 1, 'template_name' => $prefix . ' Immutable Offer', 'template_type' => 'general',
        'template_html' => '<h1>Offer</h1><p>{{today}} Dear {{candidate_name}}, join as {{job_title}} at {{company_name}} on {{joining_date}}. Stage: {{initial_employment_stage}}. CTC {{currency_code}} {{offered_ctc}}.</p>',
        'status' => 'active', 'is_default' => 0, 'created_by_user_id' => $actorId,
        'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
    ));

    $workflow = new OfferWorkflowService();
    $terms = array(
        'application_id' => $ids['application'], 'offered_branch_id' => $branchId,
        'offered_department_id' => $departmentId, 'offered_designation_id' => $designationId,
        'offered_ctc' => '720000.00', 'currency_code' => 'INR',
        'joining_date' => date('Y-m-d', strtotime('+30 days')), 'expires_on' => date('Y-m-d', strtotime('+10 days')),
        'employment_type' => 'full_time', 'initial_employment_stage' => 'probation',
        'probation_months' => 6, 'offer_template_id' => $ids['template'],
    );
    $offer = $workflow->create(1, $actorId, $terms, false);
    $ids['offer'] = (int) ($offer['id'] ?? 0);
    rgo_record($results, $counts, 'OFFER_DRAFT_LEGACY_AUTHORITY', $ids['offer'] > 0 && (string) ($offer['workforce_authority'] ?? '') === 'legacy_headcount' && empty($offer['offered_seat_id']) ? 'PASS' : 'FAIL', 'Offer draft used the configured legacy workforce dimensions without inventing a seat.', array('offer_id' => $ids['offer']));

    $duplicateBlocked = false;
    try { $workflow->create(1, $actorId, $terms, false); } catch (InvalidArgumentException $e) { $duplicateBlocked = true; }
    rgo_record($results, $counts, 'DUPLICATE_ACTIVE_OFFER', $duplicateBlocked ? 'PASS' : 'FAIL', $duplicateBlocked ? 'A second active offer for the application was rejected.' : 'Duplicate active offer was accepted.');

    $crossBrandBlocked = false;
    try { $workflow->update(2, $ids['offer'], $actorId, $terms); } catch (InvalidArgumentException $e) { $crossBrandBlocked = true; }
    rgo_record($results, $counts, 'OFFER_CROSS_BRAND_UPDATE', $crossBrandBlocked ? 'PASS' : 'FAIL', $crossBrandBlocked ? 'The second brand could not update the offer.' : 'Cross-brand offer update was not rejected.');

    $workflow->requestApproval(1, $ids['offer'], $actorId);
    $approved = $workflow->approve(1, $ids['offer'], $actorId, array('reason' => 'Fixture approval.'));
    $terms['offered_ctc'] = '730000.00';
    $reset = $workflow->update(1, $ids['offer'], $actorId, $terms);
    $resetOk = (string) ($reset['approval_status'] ?? '') === 'not_requested' && empty($reset['approved_snapshot_hash']);
    rgo_record($results, $counts, 'MATERIAL_EDIT_REAPPROVAL', $resetOk ? 'PASS' : 'FAIL', $resetOk ? 'Material edit reset approval and removed the approved snapshot.' : 'Material edit did not reset approval safely.');

    $workflow->requestApproval(1, $ids['offer'], $actorId);
    $workflow->approve(1, $ids['offer'], $actorId, array('reason' => 'Fixture final approval.'));
    $generated = $workflow->generateLetter(1, $ids['offer'], $actorId);
    $document = $workflow->document(1, $ids['offer']);
    $ownedFiles[] = (string) ($document['absolute_path'] ?? '');
    $version = rgo_one($db, 'SELECT * FROM hrms_recruitment_offer_versions WHERE brand_id=1 AND offer_id=? ORDER BY version_no DESC LIMIT 1', array($ids['offer']));
    $immutable = !empty($generated['final_snapshot_hash']) && is_file((string) ($document['absolute_path'] ?? ''))
        && hash_equals((string) $generated['final_snapshot_hash'], hash('sha256', (string) $generated['offer_letter_html']))
        && (string) ($version['final_snapshot_hash'] ?? '') === (string) $generated['final_snapshot_hash'];
    rgo_record($results, $counts, 'IMMUTABLE_OFFER_DOCUMENT', $immutable ? 'PASS' : 'FAIL', $immutable ? 'Approved HTML, immutable version row, and actual PDF were generated and hash-aligned.' : 'Immutable offer generation failed.', array('version_id' => (int) ($version['id'] ?? 0)));

    rgo_record($results, $counts, 'SMTP_DELIVERY_SUCCESS', 'NOT_RUN', 'No configured mail sandbox was available; the fixture did not send external email. Secure-response behavior was exercised with a fixture-only token in the disposable clone.');
    $token = bin2hex(random_bytes(32));
    $offerModel = new OfferModel($db);
    // Use a two-day window so a CLI timezone different from the configured
    // MySQL +05:30 session cannot make the disposable token appear expired.
    $offerModel->setResponseToken(1, $ids['offer'], hash('sha256', $token), date('Y-m-d H:i:s', strtotime('+2 days')));
    $offerModel->finishDelivery(1, $ids['offer'], 'sent');
    $offerModel->markSent(1, $ids['offer'], $actorId, strtolower($prefix) . '@example.invalid');
    $publicBefore = $workflow->publicOffer($token, false);
    $accepted = $workflow->publicResponse($token, 'accepted', '', array('ip' => '127.0.0.1', 'user_agent' => 'Codex fixture'));
    $reuseBlocked = false;
    try { $workflow->publicResponse($token, 'accepted'); } catch (InvalidArgumentException $e) { $reuseBlocked = true; }
    $secureResponse = (string) ($publicBefore['state'] ?? '') === 'active' && (string) ($accepted['state'] ?? '') === 'accepted' && $reuseBlocked;
    rgo_record($results, $counts, 'SECURE_OFFER_RESPONSE', $secureResponse ? 'PASS' : 'FAIL', $secureResponse ? 'The expiring token accepted once and refused reuse.' : 'Secure offer response behavior failed.');

    $onboardingWorkflow = new RecruitmentOnboardingWorkflowService();
    $started = $onboardingWorkflow->startFromAcceptedOffer(1, $ids['offer'], $actorId);
    $ids['handoff'] = (int) ($started['handoff']['id'] ?? 0);
    $ids['onboarding'] = (int) ($started['onboarding']['id'] ?? 0);
    $again = $onboardingWorkflow->startFromAcceptedOffer(1, $ids['offer'], $actorId);
    $idempotent = $ids['onboarding'] > 0 && !empty($again['idempotent']) && (int) ($again['onboarding']['id'] ?? 0) === $ids['onboarding'];
    rgo_record($results, $counts, 'AUTHORITATIVE_ONBOARDING_IDEMPOTENCY', $idempotent ? 'PASS' : 'FAIL', $idempotent ? 'Repeated onboarding start returned the same canonical case.' : 'Onboarding start created or returned inconsistent cases.', array('onboarding_id' => $ids['onboarding']));

    $docs = new HRMSOnboardingDocumentsModel();
    $documentRows = $docs->getChecklistWithDocuments(1, $ids['onboarding']);
    if (!empty($documentRows)) {
        $checklistId = (int) $documentRows[0]['id'];
        $temp = tempnam(sys_get_temp_dir(), 'codex-rgo-');
        file_put_contents($temp, "%PDF-1.4\n% governed recruitment fixture\n%%EOF\n");
        $storage = new RecruitmentDocumentStorage();
        $stored = $storage->storeOnboardingFile(new RecruitmentFixtureUpload($temp, $prefix . '.pdf', 'application/pdf'), 1, $ids['onboarding'], $checklistId);
        if (!empty($stored['success'])) {
            $ownedFiles[] = $storage->resolveOnboardingFile((string) $stored['storage_path']);
            $docs->attachLocalDocument(1, $ids['onboarding'], $checklistId, $actorId, $stored);
            $beforeReview = $docs->assertRequiredDocumentsReady(1, $ids['onboarding']);
            $docs->reviewLocalDocument(1, $ids['onboarding'], $checklistId, $actorId, 'verified');
            $afterReview = $docs->assertRequiredDocumentsReady(1, $ids['onboarding']);
            $documentGate = !empty($beforeReview) && empty($afterReview);
            rgo_record($results, $counts, 'SECURE_LOCAL_DOCUMENT_GATE', $documentGate ? 'PASS' : 'FAIL', $documentGate ? 'Local upload remained blocking until explicit HR verification, then passed.' : 'Local onboarding document verification gate failed.');
        } else {
            rgo_record($results, $counts, 'SECURE_LOCAL_DOCUMENT_GATE', 'FAIL', 'Secure local document storage rejected a valid PDF fixture.', array('message' => (string) ($stored['message'] ?? '')));
        }
    } else {
        rgo_record($results, $counts, 'SECURE_LOCAL_DOCUMENT_GATE', 'NOT_RUN', 'No active document requirement matched the isolated onboarding case.');
    }

    $identityBlocked = false;
    try {
        $onboardingWorkflow->verifyIdentity(1, $ids['onboarding'], $actorId, array(
            'factor_user_id' => 2147483000,
            'efactor_email' => strtolower($prefix) . '@example.invalid',
            'efactor_mobile' => (string) rgo_one($db, 'SELECT mobile FROM hrms_recruitment_candidates WHERE id=?', array($ids['candidate']))['mobile'],
        ));
    } catch (InvalidArgumentException $e) { $identityBlocked = true; }
    rgo_record($results, $counts, 'EFACTOR_UNKNOWN_IDENTITY_BLOCK', $identityBlocked ? 'PASS' : 'FAIL', $identityBlocked ? 'A nonexistent eFactor identity could not be linked.' : 'Unknown eFactor identity was accepted.');

    $readiness = $onboardingWorkflow->evaluateReadiness(1, $ids['onboarding']);
    $hasIdentityBlocker = false;
    foreach ((array) ($readiness['rules'] ?? array()) as $rule) {
        if ((string) ($rule['key'] ?? '') === 'identity' && (string) ($rule['state'] ?? '') === 'fail') { $hasIdentityBlocker = true; }
    }
    rgo_record($results, $counts, 'CENTRAL_READINESS_BLOCKERS', empty($readiness['ready']) && $hasIdentityBlocker ? 'PASS' : 'FAIL', empty($readiness['ready']) && $hasIdentityBlocker ? 'Central readiness returned the exact mandatory identity blocker.' : 'Central readiness did not expose the expected identity blocker.');

    $legacyBlocked = !class_exists('App\\Models\\HRMS\\HRMSTalentModel');
    rgo_record($results, $counts, 'LEGACY_EMPLOYEE_CONVERSION_BYPASS', $legacyBlocked ? 'PASS' : 'FAIL', $legacyBlocked ? 'The retired generic conversion model path is fail-closed.' : 'Legacy direct conversion remained callable.');

    rgo_record($results, $counts, 'EMPLOYEE_MASTER_CONVERSION_SUCCESS', 'NOT_RUN', 'A safe isolated eFactor + ERP database pair was not configured; no external identity or ERP records were mutated. The unknown-identity failure path and Employee Master handoff source contract were validated.');
} catch (Throwable $e) {
    rgo_record($results, $counts, 'GOVERNED_CLONE_E2E', 'FAIL', 'Unexpected fixture workflow exception.', array('exception' => get_class($e), 'message' => $e->getMessage()));
} finally {
    try {
        if ($ids['onboarding'] <= 0 && $ids['offer'] > 0) {
            $partial = rgo_one($db, 'SELECT id,handoff_id FROM hrms_onboarding_records WHERE brand_id=1 AND offer_id=? LIMIT 1', array($ids['offer']));
            $ids['onboarding'] = (int) ($partial['id'] ?? 0);
            $ids['handoff'] = max($ids['handoff'], (int) ($partial['handoff_id'] ?? 0));
        }
        if ($ids['handoff'] <= 0 && $ids['offer'] > 0) {
            $partialHandoff = rgo_one($db, 'SELECT id FROM hrms_recruitment_handoffs WHERE brand_id=1 AND offer_id=? LIMIT 1', array($ids['offer']));
            $ids['handoff'] = (int) ($partialHandoff['id'] ?? 0);
        }
        if ($ids['onboarding'] > 0) {
            rgo_delete($db, 'DELETE FROM hrms_onboarding_document_versions WHERE brand_id=1 AND onboarding_id=?', array($ids['onboarding']));
            rgo_delete($db, 'DELETE FROM hrms_onboarding_document_checklist WHERE onboarding_id=?', array($ids['onboarding']));
            rgo_delete($db, 'DELETE FROM hrms_onboarding_acknowledgements WHERE brand_id=1 AND onboarding_id=?', array($ids['onboarding']));
            rgo_delete($db, 'DELETE FROM hrms_onboarding_asset_handovers WHERE brand_id=1 AND onboarding_id=?', array($ids['onboarding']));
            rgo_delete($db, 'DELETE FROM hrms_onboarding_tasks WHERE brand_id=1 AND onboarding_id=?', array($ids['onboarding']));
            rgo_delete($db, "DELETE FROM hrms_talent_activity_timeline WHERE brand_id=1 AND entity_type='onboarding' AND entity_id=?", array($ids['onboarding']));
            rgo_delete($db, 'DELETE FROM hrms_onboarding_records WHERE brand_id=1 AND id=?', array($ids['onboarding']));
        }
        if ($ids['handoff'] > 0) { rgo_delete($db, 'DELETE FROM hrms_recruitment_handoffs WHERE brand_id=1 AND id=?', array($ids['handoff'])); }
        if ($ids['offer'] > 0) {
            rgo_delete($db, 'DELETE FROM hrms_recruitment_offer_versions WHERE brand_id=1 AND offer_id=?', array($ids['offer']));
            rgo_delete($db, 'DELETE FROM hrms_recruitment_offers WHERE brand_id=1 AND id=?', array($ids['offer']));
        }
        if ($ids['application'] > 0) { rgo_delete($db, "DELETE FROM hrms_talent_activity_timeline WHERE brand_id=1 AND entity_type='application' AND entity_id=?", array($ids['application'])); }
        if ($ids['decision'] > 0) { rgo_delete($db, 'DELETE FROM hrms_recruitment_selection_decisions WHERE brand_id=1 AND id=?', array($ids['decision'])); }
        if ($ids['application'] > 0) { rgo_delete($db, 'DELETE FROM hrms_recruitment_applications WHERE brand_id=1 AND id=?', array($ids['application'])); }
        if ($ids['candidate'] > 0) { rgo_delete($db, 'DELETE FROM hrms_recruitment_candidates WHERE brand_id=1 AND id=?', array($ids['candidate'])); }
        if ($ids['job'] > 0) { rgo_delete($db, 'DELETE FROM hrms_recruitment_jobs WHERE brand_id=1 AND id=?', array($ids['job'])); }
        if ($ids['template'] > 0) { rgo_delete($db, 'DELETE FROM hrms_offer_letter_templates WHERE brand_id=1 AND id=?', array($ids['template'])); }

        $offerRoot = rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'hrms' . DIRECTORY_SEPARATOR . 'recruitment' . DIRECTORY_SEPARATOR . 'offers';
        $documentRoot = rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'recruitment' . DIRECTORY_SEPARATOR . 'onboarding-documents';
        foreach ($ownedFiles as $file) {
            if ($file === '') { continue; }
            $normalized = str_replace('\\', '/', $file);
            $rootForFile = strpos($normalized, '/recruitment/onboarding-documents/') !== false ? $documentRoot : $offerRoot;
            rgo_remove_owned_file($file, $rootForFile);
        }
    } catch (Throwable $e) {
        $cleanupError = get_class($e) . ': ' . $e->getMessage();
    }
}

$after = rgo_counts($db, $tables);
$cleanupOk = $cleanupError === '' && $baseline === $after;
rgo_record($results, $counts, 'FIXTURE_CLEANUP', $cleanupOk ? 'PASS' : 'FAIL', $cleanupOk ? 'All fixture-owned table counts returned to baseline and owned files were removed.' : 'Fixture cleanup did not restore the baseline.', array('cleanup_error' => $cleanupError, 'baseline' => $baseline, 'after' => $after));

$payload = array(
    'generated_at' => date(DATE_ATOM), 'database' => $actual, 'prefix' => $prefix,
    'counts' => $counts, 'baseline' => $baseline, 'after_cleanup' => $after, 'results' => $results,
);
$output = rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'recruitment-offer-onboarding-audit' . DIRECTORY_SEPARATOR . 'clone-e2e-latest.json';
file_put_contents($output, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo json_encode(array('counts' => $counts, 'evidence' => $output), JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($counts['FAIL'] > 0 ? 1 : 0);
