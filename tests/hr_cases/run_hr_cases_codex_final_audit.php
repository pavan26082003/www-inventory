<?php
/**
 * Focused Employee Relations single-owner regression audit.
 * Creates only CODEX-ER-FINAL-* fixtures and always removes them by exact ID.
 * PHP 7.4 compatible.
 */
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\HrCases\HrCaseModel;
use App\Services\HRMS\HrCases\HrCaseDecisionService;
use App\Services\HRMS\HrCases\HrCaseEvidenceStorageService;
use App\Services\HRMS\HrCases\HrCaseInvestigationService;
use App\Services\HRMS\HrCases\HrCasePermissionResolver;
use App\Services\HRMS\HrCases\HrCaseReadinessService;
use App\Services\HRMS\HrCases\HrCaseReferralService;
use App\Services\HRMS\HrCases\HrCaseStateMachineService;
use Config\HRMS_Database;

$prefix = 'CODEX-ER-FINAL-' . date('Ymd-His') . '-' . mt_rand(1000, 9999) . '-';
$brandId = 1;
$otherBrandId = 2;
$db = HRMS_Database::connect();
$caseIds = array();
$exitIds = array();
$userIds = array();
$documents = array();
$evidenceDirectories = array();
$temporaryFiles = array();
$manifest = array('prefix' => $prefix, 'users' => array(), 'cases' => array(), 'statements' => array(), 'actions' => array(), 'evidence' => array(), 'documents' => array(), 'evidence_directories' => array(), 'exit_records' => array());
$results = array();
$pass = 0;
$fail = 0;

final class ErFinalAuditUpload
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
        if (!$overwrite && is_file($target)) {
            throw new RuntimeException('Fixture target already exists.');
        }
        if (!@rename($this->path, $target)) {
            throw new RuntimeException('Unable to move the evidence fixture.');
        }
        $this->path = $target;
        $this->moved = true;
        return true;
    }
}

function erfaTypes(array $params): string
{
    $types = '';
    foreach ($params as $value) {
        $types .= is_int($value) ? 'i' : 's';
    }
    return $types;
}

function erfaOne(mysqli $db, string $sql, array $params = array()): array
{
    $stmt = $db->prepare($sql);
    if ($params) {
        $types = erfaTypes($params);
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? ($result->fetch_assoc() ?: array()) : array();
    $stmt->close();
    return $row;
}

function erfaExec(mysqli $db, string $sql, array $params = array()): bool
{
    $stmt = $db->prepare($sql);
    if ($params) {
        $types = erfaTypes($params);
        $stmt->bind_param($types, ...$params);
    }
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function erfaRecord(array &$results, int &$pass, int &$fail, string $name, bool $ok, string $detail = ''): void
{
    $results[] = array('name' => $name, 'ok' => $ok, 'detail' => $detail);
    if ($ok) {
        $pass++;
        echo 'PASS  ' . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
        return;
    }
    $fail++;
    echo 'FAIL  ' . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
}

function erfaCreateUser(mysqli $db, int $brandId, string $prefix, string $role): int
{
    $code = substr($prefix . $role, 0, 50);
    $displayName = $prefix . $role;
    $email = strtolower(preg_replace('/[^a-z0-9]+/', '.', $prefix . $role)) . '@example.test';
    $stmt = $db->prepare(
        "INSERT INTO hrms_users
         (brand_id,employee_code,first_name,last_name,display_name,work_email,user_type,can_login,status,created_at)
         VALUES (?,?,?,?,?,?,'employee',0,'active',NOW())"
    );
    $first = 'Codex';
    $stmt->bind_param('isssss', $brandId, $code, $first, $role, $displayName, $email);
    $stmt->execute();
    $id = (int) $db->insert_id;
    $stmt->close();
    return $id;
}

function erfaCounts(mysqli $db): array
{
    $tables = array(
        'hrms_users', 'hrms_hr_cases', 'hrms_hr_case_participants', 'hrms_hr_case_events',
        'hrms_hr_case_statements', 'hrms_hr_case_evidence', 'hrms_hr_case_contact_attempts',
        'hrms_hr_case_findings', 'hrms_hr_case_decisions', 'hrms_hr_case_actions',
        'hrms_hr_case_approvals', 'hrms_hr_case_links', 'hrms_hr_case_notifications',
        'hrms_documents', 'hrms_exit_records', 'hrms_exit_case_events', 'hrms_exit_case_participants',
        'hrms_exit_notice_details', 'hrms_exit_tasks', 'hrms_exit_workstreams',
    );
    $counts = array();
    foreach ($tables as $table) {
        $exists = erfaOne(
            $db,
            'SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',
            array($table)
        );
        if ((int) ($exists['total'] ?? 0) === 0) {
            continue;
        }
        $row = erfaOne($db, 'SELECT COUNT(*) AS total FROM ' . $table);
        $counts[$table] = (int) ($row['total'] ?? 0);
    }
    return $counts;
}

function erfaCleanupExit(mysqli $db, int $exitId): void
{
    if ($exitId <= 0) {
        return;
    }
    $tables = array(
        'hrms_exit_task_evidence', 'hrms_exit_task_dependencies', 'hrms_exit_task_waivers', 'hrms_exit_tasks',
        'hrms_exit_workstreams', 'hrms_exit_knowledge_transfer_items', 'hrms_exit_knowledge_transfer_plans',
        'hrms_exit_interviews', 'hrms_exit_integration_links', 'hrms_exit_access_actions', 'hrms_exit_acknowledgements',
        'hrms_exit_documents', 'hrms_exit_replacement_links', 'hrms_exit_notification_deliveries',
        'hrms_exit_case_approvals', 'hrms_exit_case_participants', 'hrms_exit_case_reviews', 'hrms_exit_notice_details',
        'hrms_exit_case_events', 'hrms_exit_checklist_items', 'hrms_exit_events',
    );
    foreach ($tables as $table) {
        $exists = erfaOne(
            $db,
            'SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',
            array($table)
        );
        if ((int) ($exists['total'] ?? 0) > 0) {
            erfaExec($db, 'DELETE FROM ' . $table . ' WHERE exit_record_id=?', array($exitId));
        }
    }
    erfaExec($db, 'DELETE FROM hrms_exit_records WHERE id=?', array($exitId));
}

function erfaRemoveFixtureDirectory(string $path, string $allowedRoot): bool
{
    $target = realpath($path);
    $root = realpath($allowedRoot);
    if (!is_string($target) || !is_string($root) || !is_dir($target)) {
        return !is_dir($path);
    }
    $rootPrefix = rtrim($root, "\\/") . DIRECTORY_SEPARATOR;
    if (stripos($target, $rootPrefix) !== 0 || strcasecmp($target, $root) === 0) {
        throw new RuntimeException('Unsafe Employee Relations fixture directory cleanup target.');
    }
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($target, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($items as $item) {
        $itemPath = $item->getPathname();
        if ($item->isDir() && !$item->isLink()) {
            @rmdir($itemPath);
        } else {
            @unlink($itemPath);
        }
    }
    @rmdir($target);
    return !is_dir($target);
}

function erfaCleanupCase(mysqli $db, int $caseId): void
{
    if ($caseId <= 0) {
        return;
    }
    $tables = array(
        'hrms_hr_case_notifications', 'hrms_hr_case_contact_attempts', 'hrms_hr_case_escalations',
        'hrms_hr_case_links', 'hrms_hr_case_approvals', 'hrms_hr_case_actions',
        'hrms_hr_case_decisions', 'hrms_hr_case_findings', 'hrms_hr_case_statements',
        'hrms_hr_case_evidence', 'hrms_hr_case_events', 'hrms_hr_case_participants',
    );
    foreach ($tables as $table) {
        erfaExec($db, 'DELETE FROM ' . $table . ' WHERE case_id=?', array($caseId));
    }
    erfaExec($db, 'DELETE FROM hrms_hr_cases WHERE id=?', array($caseId));
}

function erfaNewCase(HrCaseModel $model, int $brandId, int $hrId, int $subjectId, string $prefix, string $tag): array
{
    return $model->createCase($brandId, $hrId, array(
        'case_type_key' => 'other_hr_concern',
        'title' => $prefix . $tag,
        'allegation' => $prefix . 'Synthetic confidential allegation for ' . $tag,
        'severity' => 'medium',
        'priority' => 'normal',
        'confidentiality' => 'restricted',
        'reporter_user_id' => $hrId,
        'primary_subject_user_id' => $subjectId,
        'status' => 'submitted',
    ));
}

$baseline = erfaCounts($db);
echo '=== Employee Relations Codex Final Audit ===' . PHP_EOL;
echo 'PREFIX ' . $prefix . PHP_EOL;
echo 'BASELINE ' . json_encode($baseline, JSON_UNESCAPED_SLASHES) . PHP_EOL;

try {
    $hrId = erfaCreateUser($db, $brandId, $prefix, 'HR');
    $subjectId = erfaCreateUser($db, $brandId, $prefix, 'SUBJECT');
    $decoyId = erfaCreateUser($db, $otherBrandId, $prefix, 'DECOY');
    $userIds = array($hrId, $subjectId, $decoyId);
    $manifest['users'] = $userIds;

    $model = new HrCaseModel();
    $investigation = new HrCaseInvestigationService();
    $evidenceStorage = new HrCaseEvidenceStorageService();
    $decision = new HrCaseDecisionService();
    $state = new HrCaseStateMachineService();
    $readiness = new HrCaseReadinessService();
    $referral = new HrCaseReferralService();

    erfaRecord(
        $results,
        $pass,
        $fail,
        'PERMISSION_INTENT_SEPARATION',
        !HrCasePermissionResolver::can(array('hr_cases.investigate'), 'hr_cases.decide')
            && HrCasePermissionResolver::can(array('hr_cases.manage'), 'hr_cases.decide'),
        'investigator cannot decide; manage can decide'
    );

    $case = erfaNewCase($model, $brandId, $hrId, $subjectId, $prefix, 'NO-ACTION');
    $caseId = (int) ($case['id'] ?? 0);
    $caseIds[] = $caseId;
    $manifest['cases'][] = $caseId;
    $opened = $model->startOwnerReview($brandId, $caseId, $hrId);
    erfaRecord(
        $results,
        $pass,
        $fail,
        'SINGLE_OWNER_REVIEW',
        (string) ($opened['status'] ?? '') === 'investigation'
            && (int) ($opened['case_owner_user_id'] ?? 0) === $hrId
            && (int) ($opened['investigator_user_id'] ?? 0) === $hrId,
        'status=' . (string) ($opened['status'] ?? '')
    );

    $held = $state->transition($brandId, $caseId, $hrId, 'on_hold', $prefix . 'controlled hold', array('actor_role' => 'hr'));
    $resumed = $state->resume($brandId, $caseId, $hrId, $prefix . 'controlled resume', array('actor_role' => 'hr'));
    erfaRecord(
        $results,
        $pass,
        $fail,
        'HOLD_RESUME_RESTORES_REVIEW',
        (string) ($held['status'] ?? '') === 'on_hold' && (string) ($resumed['status'] ?? '') === 'investigation'
    );

    $beforeDecisionBlocked = false;
    try {
        $decision->saveRecommendation($brandId, $caseId, $hrId, array(
            'decision_code' => 'no_action',
            'decision_summary' => $prefix . 'must not save before finding',
        ));
    } catch (LogicException $e) {
        $beforeDecisionBlocked = true;
    }
    erfaRecord($results, $pass, $fail, 'DECISION_REQUIRES_FINDING', $beforeDecisionBlocked);

    $statement = $investigation->recordStatementByHr($brandId, $caseId, $hrId, array(
        'manual_person_name' => $prefix . 'Manual Complainant',
        'manual_participant_role' => 'complainant',
        'statement_outcome' => 'confirmed',
        'capture_method' => 'meeting_note',
        'body_text' => $prefix . 'Statement captured by HR.',
        'summary' => $prefix . 'Confirmed in a meeting.',
        'confidentiality' => 'restricted',
    ));
    $statementId = (int) ($statement['id'] ?? 0);
    $manifest['statements'][] = $statementId;
    erfaRecord(
        $results,
        $pass,
        $fail,
        'HR_ADD_MANUAL_STATEMENT_PROVENANCE',
        $statementId > 0
            && (string) ($statement['participant_role'] ?? '') === 'reporter'
            && (string) ($statement['statement_outcome'] ?? '') === 'confirmed'
            && (string) ($statement['capture_method'] ?? '') === 'meeting_note'
            && (int) ($statement['recorded_on_behalf'] ?? 0) === 1
            && (int) ($statement['recorded_by_user_id'] ?? 0) === $hrId
            && (int) ($statement['editable'] ?? 0) === 1,
        'statement_id=' . $statementId
    );

    $detail = $investigation->getStatementDetail($brandId, $caseId, $statementId, $hrId, true);
    erfaRecord(
        $results,
        $pass,
        $fail,
        'HR_VIEW_STATEMENT_DETAIL',
        (string) ($detail['body_text'] ?? '') === $prefix . 'Statement captured by HR.'
            && (string) ($detail['source_label'] ?? '') === 'Recorded by HR on behalf of participant'
    );

    $updated = $investigation->recordStatementByHr($brandId, $caseId, $hrId, array(
        'statement_id' => $statementId,
        'participant_id' => (int) ($statement['participant_id'] ?? 0),
        'statement_outcome' => 'no_response',
        'capture_method' => 'phone',
        'body_text' => '',
        'summary' => $prefix . 'Follow-up call was not answered.',
        'confidentiality' => 'restricted',
    ));
    $statementCount = erfaOne($db, 'SELECT COUNT(*) AS total FROM hrms_hr_case_statements WHERE brand_id=? AND case_id=? AND id=?', array($brandId, $caseId, $statementId));
    $updateEvent = erfaOne($db, "SELECT COUNT(*) AS total FROM hrms_hr_case_events WHERE brand_id=? AND case_id=? AND event_key='hr_case.statement.updated_by_hr'", array($brandId, $caseId));
    erfaRecord(
        $results,
        $pass,
        $fail,
        'HR_EDIT_STATEMENT_IN_PLACE',
        (int) ($updated['id'] ?? 0) === $statementId
            && (string) ($updated['statement_outcome'] ?? '') === 'no_response'
            && (string) ($updated['capture_method'] ?? '') === 'phone'
            && (int) ($statementCount['total'] ?? 0) === 1
            && (int) ($updateEvent['total'] ?? 0) === 1
    );

    $reviewNote = $investigation->addEvidence($brandId, $caseId, $hrId, array(
        'evidence_type' => 'note',
        'title' => $prefix . 'Investigation note',
        'description' => $prefix . 'Restricted HR note captured during review.',
        'confidentiality' => 'restricted',
        'actor_role' => 'hr',
    ));
    $contact = $investigation->addContactAttempt($brandId, $caseId, $hrId, array(
        'recipient_participant_id' => (int) ($statement['participant_id'] ?? 0),
        'method' => 'phone',
        'result_code' => 'no_response',
        'notes' => $prefix . 'Follow-up attempt recorded by HR.',
    ));
    erfaRecord(
        $results,
        $pass,
        $fail,
        'REVIEW_NOTE_AND_CONTACT_OUTCOME',
        !empty($reviewNote['id'])
            && (string) ($reviewNote['evidence_type'] ?? '') === 'note'
            && !empty($contact['id'])
            && (string) ($contact['result_code'] ?? '') === 'no_response'
    );

    $uploadTemp = tempnam(sys_get_temp_dir(), 'codex-er-evidence-');
    if (!is_string($uploadTemp) || $uploadTemp === '') {
        throw new RuntimeException('Unable to allocate the evidence fixture file.');
    }
    $temporaryFiles[] = $uploadTemp;
    file_put_contents($uploadTemp, $prefix . "Evidence fixture\n");
    $stored = $evidenceStorage->storeUploadedFile(
        new ErFinalAuditUpload($uploadTemp, 'codex-er-evidence.txt', 'text/plain'),
        $brandId,
        $caseId,
        $hrId
    );
    $documentId = (int) ($stored['document_id'] ?? 0);
    $documents[] = array('id' => $documentId, 'case_id' => $caseId, 'path' => '');
    $documentIndex = count($documents) - 1;
    $manifest['documents'][] = $documentId;
    $evidenceRow = $investigation->addEvidence($brandId, $caseId, $hrId, array(
        'evidence_type' => 'document',
        'title' => $prefix . 'Secure file evidence',
        'description' => $prefix . 'Uploaded through the governed ER evidence service.',
        'document_id' => $documentId,
        'content_hash' => (string) ($stored['content_hash'] ?? ''),
        'reference_code' => (string) ($stored['reference_code'] ?? ''),
        'source_label' => 'Secure HRMS upload',
        'confidentiality' => 'restricted',
    ));
    $evidenceId = (int) ($evidenceRow['id'] ?? 0);
    $file = $evidenceStorage->getEvidenceFile($brandId, $evidenceId);
    $documents[$documentIndex]['path'] = (string) ($file['absolute_path'] ?? '');
    $manifest['evidence'][] = $evidenceId;
    $storageRoot = realpath((new \App\Services\HRMS\HRMSStorageService())->root());
    $storedPath = realpath((string) ($file['absolute_path'] ?? ''));
    $contained = is_string($storageRoot) && is_string($storedPath)
        && stripos($storedPath, rtrim($storageRoot, "\\/") . DIRECTORY_SEPARATOR) === 0;
    if ($contained) {
        $evidenceCaseDirectory = dirname(dirname($storedPath));
        $evidenceDirectories[] = $evidenceCaseDirectory;
        $manifest['evidence_directories'][] = $evidenceCaseDirectory;
    }
    $badTemp = tempnam(sys_get_temp_dir(), 'codex-er-bad-');
    if (is_string($badTemp) && $badTemp !== '') {
        $temporaryFiles[] = $badTemp;
        file_put_contents($badTemp, $prefix . 'blocked executable fixture');
    }
    $badRejected = false;
    try {
        $evidenceStorage->storeUploadedFile(
            new ErFinalAuditUpload((string) $badTemp, 'blocked.php', 'text/plain'),
            $brandId,
            $caseId,
            $hrId
        );
    } catch (InvalidArgumentException $e) {
        $badRejected = true;
    }
    erfaRecord(
        $results,
        $pass,
        $fail,
        'SECURE_EVIDENCE_UPLOAD_AND_REJECTION',
        $documentId > 0
            && $evidenceId > 0
            && !empty($stored['content_hash'])
            && is_file((string) ($file['absolute_path'] ?? ''))
            && $contained
            && $badRejected,
        'document_id=' . $documentId . ' evidence_id=' . $evidenceId
    );

    $subjectParticipant = erfaOne(
        $db,
        "SELECT id FROM hrms_hr_case_participants WHERE brand_id=? AND case_id=? AND user_id=? AND participant_role='subject' AND status='active' LIMIT 1",
        array($brandId, $caseId, $subjectId)
    );
    $requested = $investigation->requestStatement($brandId, $caseId, $hrId, array(
        'participant_id' => (int) ($subjectParticipant['id'] ?? 0),
        'summary' => $prefix . 'Optional employee self-service request.',
    ));
    $submitted = $investigation->submitStatement($brandId, $caseId, $subjectId, array(
        'statement_id' => (int) ($requested['id'] ?? 0),
        'body_text' => $prefix . 'Participant-submitted statement.',
    ));
    $manifest['statements'][] = (int) ($submitted['id'] ?? 0);
    $immutable = false;
    try {
        $investigation->recordStatementByHr($brandId, $caseId, $hrId, array(
            'statement_id' => (int) ($submitted['id'] ?? 0),
            'participant_id' => (int) ($submitted['participant_id'] ?? 0),
            'statement_outcome' => 'recorded',
            'capture_method' => 'written',
            'body_text' => $prefix . 'Forbidden overwrite.',
        ));
    } catch (LogicException $e) {
        $immutable = true;
    }
    erfaRecord($results, $pass, $fail, 'PARTICIPANT_SUBMISSION_IMMUTABLE', $immutable);

    $workspace = $model->getCaseWorkspace(
        $brandId,
        $caseId,
        'full',
        $hrId,
        array('hr_cases.manage', 'hr_cases.confidential.view')
    );
    $metadataOnly = true;
    foreach ((array) ($workspace['statements'] ?? array()) as $item) {
        if (array_key_exists('body_text', $item)) {
            $metadataOnly = false;
        }
    }
    erfaRecord($results, $pass, $fail, 'WORKSPACE_LIST_EXCLUDES_STATEMENT_BODY', $metadataOnly);

    $selfWorkspace = $model->getCaseWorkspace($brandId, $caseId, 'self', $subjectId, array('hr_cases.self.view'));
    erfaRecord(
        $results,
        $pass,
        $fail,
        'SUBJECT_WORKSPACE_REDACTED',
        empty($selfWorkspace['findings'])
            && empty($selfWorkspace['decisions'])
            && empty($selfWorkspace['evidence'])
            && count((array) ($selfWorkspace['statements'] ?? array())) === 1
    );

    $crossBrandBlocked = false;
    try {
        $investigation->getStatementDetail($otherBrandId, $caseId, $statementId, $decoyId, true);
    } catch (InvalidArgumentException $e) {
        $crossBrandBlocked = true;
    }
    erfaRecord($results, $pass, $fail, 'CROSS_BRAND_STATEMENT_IDOR_BLOCKED', $crossBrandBlocked);

    $finding = $investigation->recordFinding($brandId, $caseId, $hrId, array(
        'finding_code' => 'unsubstantiated',
        'finding_summary' => $prefix . 'No policy breach substantiated.',
        'details' => $prefix . 'Reviewed recorded outcomes.',
    ));
    $saved = $decision->saveRecommendation($brandId, $caseId, $hrId, array(
        'decision_code' => 'no_action',
        'decision_summary' => $prefix . 'No corrective action required.',
    ));
    $final = $decision->finalizeDecision($brandId, $caseId, $hrId, array(
        'decision_id' => (int) ($saved['decision']['id'] ?? 0),
        'decision_code' => 'no_action',
        'decision_summary' => $prefix . 'No corrective action required.',
    ));
    $ready = $readiness->evaluate($brandId, $caseId);
    $resolved = $state->transition($brandId, $caseId, $hrId, 'resolved', $prefix . 'HR work complete', array('actor_role' => 'hr'));
    $closed = $state->transition($brandId, $caseId, $hrId, 'closed', $prefix . 'Case closed', array('actor_role' => 'hr'));
    erfaRecord(
        $results,
        $pass,
        $fail,
        'NO_ACTION_END_TO_END_CLOSE',
        !empty($finding['id'])
            && (int) ($final['requires_approval'] ?? 0) === 0
            && !empty($ready['work_ready'])
            && (string) ($resolved['status'] ?? '') === 'resolved'
            && (string) ($closed['status'] ?? '') === 'closed'
    );

    $warningCase = erfaNewCase($model, $brandId, $hrId, $subjectId, $prefix, 'WARNING');
    $warningCaseId = (int) ($warningCase['id'] ?? 0);
    $caseIds[] = $warningCaseId;
    $manifest['cases'][] = $warningCaseId;
    $model->startOwnerReview($brandId, $warningCaseId, $hrId);
    $investigation->recordStatementByHr($brandId, $warningCaseId, $hrId, array(
        'manual_person_name' => $prefix . 'Warning Witness',
        'manual_participant_role' => 'witness',
        'statement_outcome' => 'recorded',
        'capture_method' => 'in_person',
        'body_text' => $prefix . 'Warning case witness statement.',
    ));
    $investigation->recordFinding($brandId, $warningCaseId, $hrId, array(
        'finding_code' => 'substantiated',
        'finding_summary' => $prefix . 'Warning finding.',
    ));
    $warningSaved = $decision->saveRecommendation($brandId, $warningCaseId, $hrId, array(
        'decision_code' => 'written_warning',
        'decision_summary' => $prefix . 'Written warning required.',
    ));
    $decision->finalizeDecision($brandId, $warningCaseId, $hrId, array(
        'decision_id' => (int) ($warningSaved['decision']['id'] ?? 0),
        'decision_code' => 'written_warning',
        'decision_summary' => $prefix . 'Written warning required.',
    ));
    $warningAction = erfaOne(
        $db,
        "SELECT * FROM hrms_hr_case_actions WHERE brand_id=? AND case_id=? AND action_code='written_warning' ORDER BY id DESC LIMIT 1",
        array($brandId, $warningCaseId)
    );
    $actionId = (int) ($warningAction['id'] ?? 0);
    $manifest['actions'][] = $actionId;
    $blockedBeforeIssue = empty($readiness->evaluate($brandId, $warningCaseId)['work_ready']);
    $decision->issueDisciplinaryWarning($brandId, $warningCaseId, $hrId, array(
        'action_id' => $actionId,
        'warning_message' => $prefix . 'Governed written warning.',
        'policy_reference' => 'CODEX-POLICY-ER',
    ));
    $receipt = $decision->recordDisciplinaryWarningReceiptByHr($brandId, $warningCaseId, $hrId, array(
        'action_id' => $actionId,
        'receipt_outcome' => 'documented_delivery',
        'receipt_note' => $prefix . 'Delivered in person and documented by HR.',
    ));
    $warningReady = $readiness->evaluate($brandId, $warningCaseId);
    $state->transition($brandId, $warningCaseId, $hrId, 'resolved', $prefix . 'Warning workflow complete', array('actor_role' => 'hr'));
    $warningClosed = $state->transition($brandId, $warningCaseId, $hrId, 'closed', $prefix . 'Warning case closed', array('actor_role' => 'hr'));
    erfaRecord(
        $results,
        $pass,
        $fail,
        'WARNING_HR_DELIVERY_OUTCOME_CLOSE',
        $actionId > 0
            && $blockedBeforeIssue
            && (string) ($receipt['warning']['receipt_outcome'] ?? '') === 'documented_delivery'
            && (int) ($receipt['warning']['receipt_recorded_by_hr'] ?? 0) === 1
            && !empty($warningReady['work_ready'])
            && (string) ($warningClosed['status'] ?? '') === 'closed'
    );

    $coachingCase = erfaNewCase($model, $brandId, $hrId, $subjectId, $prefix, 'COACHING');
    $coachingCaseId = (int) ($coachingCase['id'] ?? 0);
    $caseIds[] = $coachingCaseId;
    $manifest['cases'][] = $coachingCaseId;
    $model->startOwnerReview($brandId, $coachingCaseId, $hrId);
    $coachingStatement = $investigation->recordStatementByHr($brandId, $coachingCaseId, $hrId, array(
        'manual_person_name' => $prefix . 'Coaching Manager',
        'manual_participant_role' => 'manager',
        'statement_outcome' => 'recorded',
        'capture_method' => 'email',
        'body_text' => $prefix . 'Manager discussion was documented by HR.',
    ));
    $manifest['statements'][] = (int) ($coachingStatement['id'] ?? 0);
    $investigation->recordFinding($brandId, $coachingCaseId, $hrId, array(
        'finding_code' => 'partially_substantiated',
        'finding_summary' => $prefix . 'Coaching is appropriate.',
    ));
    $coachingSaved = $decision->saveRecommendation($brandId, $coachingCaseId, $hrId, array(
        'decision_code' => 'coaching',
        'decision_summary' => $prefix . 'Coaching required.',
    ));
    $decision->finalizeDecision($brandId, $coachingCaseId, $hrId, array(
        'decision_id' => (int) ($coachingSaved['decision']['id'] ?? 0),
        'decision_code' => 'coaching',
        'decision_summary' => $prefix . 'Coaching required.',
    ));
    $coachingAction = erfaOne(
        $db,
        "SELECT * FROM hrms_hr_case_actions WHERE brand_id=? AND case_id=? AND action_code='coaching' ORDER BY id DESC LIMIT 1",
        array($brandId, $coachingCaseId)
    );
    $coachingActionId = (int) ($coachingAction['id'] ?? 0);
    $manifest['actions'][] = $coachingActionId;
    $coachingBlocked = empty($readiness->evaluate($brandId, $coachingCaseId)['work_ready']);
    $decision->updateActionStatus($brandId, $coachingCaseId, $hrId, array(
        'action_id' => $coachingActionId,
        'target_status' => 'in_progress',
        'notes' => $prefix . 'Coaching discussion started by HR.',
    ));
    $coachingDone = $decision->updateActionStatus($brandId, $coachingCaseId, $hrId, array(
        'action_id' => $coachingActionId,
        'target_status' => 'completed',
        'notes' => $prefix . 'Coaching discussion completed and recorded by HR.',
    ));
    $coachingReady = $readiness->evaluate($brandId, $coachingCaseId);
    $state->transition($brandId, $coachingCaseId, $hrId, 'resolved', $prefix . 'Coaching complete', array('actor_role' => 'hr'));
    $coachingClosed = $state->transition($brandId, $coachingCaseId, $hrId, 'closed', $prefix . 'Coaching case closed', array('actor_role' => 'hr'));
    erfaRecord(
        $results,
        $pass,
        $fail,
        'HR_COMPLETES_CORRECTIVE_ACTION',
        $coachingActionId > 0
            && $coachingBlocked
            && (string) ($coachingDone['status'] ?? '') === 'completed'
            && !empty($coachingReady['work_ready'])
            && (string) ($coachingClosed['status'] ?? '') === 'closed'
    );

    $pipCase = erfaNewCase($model, $brandId, $hrId, $subjectId, $prefix, 'PIP');
    $pipCaseId = (int) ($pipCase['id'] ?? 0);
    $caseIds[] = $pipCaseId;
    $manifest['cases'][] = $pipCaseId;
    $model->startOwnerReview($brandId, $pipCaseId, $hrId);
    $pipStatement = $investigation->recordStatementByHr($brandId, $pipCaseId, $hrId, array(
        'manual_person_name' => $prefix . 'PIP Manager',
        'manual_participant_role' => 'manager',
        'statement_outcome' => 'not_required',
        'capture_method' => 'meeting_note',
        'body_text' => '',
        'summary' => $prefix . 'HR documented that no separate manager statement was required.',
    ));
    $manifest['statements'][] = (int) ($pipStatement['id'] ?? 0);
    $investigation->recordFinding($brandId, $pipCaseId, $hrId, array(
        'finding_code' => 'partially_substantiated',
        'finding_summary' => $prefix . 'Performance support is appropriate.',
    ));
    $pipSaved = $decision->saveRecommendation($brandId, $pipCaseId, $hrId, array(
        'decision_code' => 'pip_referral',
        'decision_summary' => $prefix . 'Refer for performance improvement coordination.',
    ));
    $decision->finalizeDecision($brandId, $pipCaseId, $hrId, array(
        'decision_id' => (int) ($pipSaved['decision']['id'] ?? 0),
        'decision_code' => 'pip_referral',
        'decision_summary' => $prefix . 'Refer for performance improvement coordination.',
    ));
    $pipBlocked = $readiness->evaluate($brandId, $pipCaseId);
    $pipReferral = $referral->referToPip($brandId, $pipCaseId, $hrId, array(
        'notes' => $prefix . 'Coordination recorded by HR.',
    ));
    $pipRepeat = $referral->referToPip($brandId, $pipCaseId, $hrId);
    $pipReady = $readiness->evaluate($brandId, $pipCaseId);
    $state->transition($brandId, $pipCaseId, $hrId, 'resolved', $prefix . 'PIP referral recorded', array('actor_role' => 'hr'));
    $pipClosed = $state->transition($brandId, $pipCaseId, $hrId, 'closed', $prefix . 'PIP ER case closed', array('actor_role' => 'hr'));
    erfaRecord(
        $results,
        $pass,
        $fail,
        'PIP_REFERRAL_IS_COORDINATION_ONLY',
        empty($pipBlocked['work_ready'])
            && !empty($pipBlocked['referral_requirements']['pip_required'])
            && (string) ($pipReferral['status'] ?? '') === 'coordination_pending'
            && !empty($pipRepeat['idempotent'])
            && !empty($pipReady['work_ready'])
            && (string) ($pipClosed['status'] ?? '') === 'closed'
    );

    $exitCase = erfaNewCase($model, $brandId, $hrId, $subjectId, $prefix, 'EXIT');
    $exitCaseId = (int) ($exitCase['id'] ?? 0);
    $caseIds[] = $exitCaseId;
    $manifest['cases'][] = $exitCaseId;
    $model->startOwnerReview($brandId, $exitCaseId, $hrId);
    $exitStatement = $investigation->recordStatementByHr($brandId, $exitCaseId, $hrId, array(
        'manual_person_name' => $prefix . 'Exit Witness',
        'manual_participant_role' => 'witness',
        'statement_outcome' => 'declined',
        'capture_method' => 'phone',
        'body_text' => '',
        'summary' => $prefix . 'Witness declined to comment; HR recorded the outcome.',
    ));
    $manifest['statements'][] = (int) ($exitStatement['id'] ?? 0);
    $investigation->recordFinding($brandId, $exitCaseId, $hrId, array(
        'finding_code' => 'substantiated',
        'finding_summary' => $prefix . 'Separation finding.',
    ));
    $exitSaved = $decision->saveRecommendation($brandId, $exitCaseId, $hrId, array(
        'decision_code' => 'termination',
        'decision_summary' => $prefix . 'Termination decision.',
    ));
    $decision->finalizeDecision($brandId, $exitCaseId, $hrId, array(
        'decision_id' => (int) ($exitSaved['decision']['id'] ?? 0),
        'decision_code' => 'termination',
        'decision_summary' => $prefix . 'Termination decision.',
    ));
    $exitBlocked = $readiness->evaluate($brandId, $exitCaseId);
    $exitReferral = $referral->referToExit($brandId, $exitCaseId, $hrId, array(
        'exit_type' => 'termination',
        'requested_last_working_date' => date('Y-m-d'),
        'reason' => $prefix . 'THIS CONFIDENTIAL CLIENT VALUE MUST NOT CROSS THE BOUNDARY',
        'notes' => $prefix . 'Restricted ER referral link note.',
    ));
    $exitId = (int) ($exitReferral['exit_id'] ?? 0);
    if ($exitId > 0) {
        $exitIds[] = $exitId;
        $manifest['exit_records'][] = $exitId;
    }
    $exitRepeat = $referral->referToExit($brandId, $exitCaseId, $hrId, array('exit_type' => 'termination'));
    $exitReady = $readiness->evaluate($brandId, $exitCaseId);
    $exitRow = erfaOne($db, 'SELECT reason,status,source_module,source_reference FROM hrms_exit_records WHERE brand_id=? AND id=?', array($brandId, $exitId));
    $state->transition($brandId, $exitCaseId, $hrId, 'resolved', $prefix . 'Exit referral created', array('actor_role' => 'hr'));
    $exitClosed = $state->transition($brandId, $exitCaseId, $hrId, 'closed', $prefix . 'ER work closed independently', array('actor_role' => 'hr'));
    erfaRecord(
        $results,
        $pass,
        $fail,
        'EXIT_REFERRAL_SAFE_BOUNDARY_AND_NON_BLOCKING',
        empty($exitBlocked['work_ready'])
            && !empty($exitBlocked['referral_requirements']['exit_required'])
            && $exitId > 0
            && !empty($exitRepeat['idempotent'])
            && strpos((string) ($exitRow['reason'] ?? ''), $prefix) === false
            && (string) ($exitRow['source_module'] ?? '') === 'hr_cases'
            && !empty($exitReady['work_ready'])
            && (string) ($exitClosed['status'] ?? '') === 'closed',
        'exit_id=' . $exitId . ' exit_status=' . (string) ($exitRow['status'] ?? '')
    );
} catch (Throwable $e) {
    erfaRecord(
        $results,
        $pass,
        $fail,
        'FATAL',
        false,
        $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine()
    );
} finally {
    foreach (array_reverse($documents) as $document) {
        $docId = (int) ($document['id'] ?? 0);
        $docCaseId = (int) ($document['case_id'] ?? 0);
        if ($docId > 0 && $docCaseId > 0) {
            $evidenceStorage = isset($evidenceStorage) ? $evidenceStorage : new HrCaseEvidenceStorageService();
            $evidenceStorage->discardStoredDocument($brandId, $docCaseId, $docId);
        }
    }
    $storageCasesRoot = (new \App\Services\HRMS\HRMSStorageService())->absolutePath(
        'brands/' . $brandId . '/hrms/employee-relations/cases'
    );
    foreach (array_reverse(array_values(array_unique($evidenceDirectories))) as $evidenceDirectory) {
        erfaRemoveFixtureDirectory((string) $evidenceDirectory, $storageCasesRoot);
    }
    foreach (array_reverse(array_values(array_unique($caseIds))) as $caseId) {
        erfaCleanupCase($db, (int) $caseId);
    }
    foreach (array_reverse($documents) as $document) {
        erfaExec(
            $db,
            "DELETE FROM hrms_documents WHERE id=? AND brand_id=? AND owner_type='hr_case' AND owner_id=? AND document_type='employee_relations_evidence'",
            array((int) ($document['id'] ?? 0), $brandId, (int) ($document['case_id'] ?? 0))
        );
    }
    foreach (array_reverse(array_values(array_unique($exitIds))) as $exitId) {
        erfaCleanupExit($db, (int) $exitId);
    }
    foreach (array_reverse(array_values(array_unique($userIds))) as $userId) {
        erfaExec($db, 'DELETE FROM hrms_user_permission_overrides WHERE user_id=?', array((int) $userId));
        erfaExec($db, 'DELETE FROM hrms_user_roles WHERE user_id=?', array((int) $userId));
        erfaExec($db, 'DELETE FROM hrms_users WHERE id=? AND display_name LIKE ?', array((int) $userId, $prefix . '%'));
    }
    $safeTempRoot = realpath(sys_get_temp_dir());
    foreach ($temporaryFiles as $temporaryFile) {
        if (!is_string($temporaryFile) || !is_file($temporaryFile)) {
            continue;
        }
        $tempReal = realpath($temporaryFile);
        if (is_string($safeTempRoot) && is_string($tempReal)
            && stripos($tempReal, rtrim($safeTempRoot, "\\/") . DIRECTORY_SEPARATOR) === 0) {
            @unlink($tempReal);
        }
    }
}

$remainingExit = 0;
foreach ($exitIds as $exitId) {
    $remainingExit += (int) (erfaOne($db, 'SELECT COUNT(*) AS total FROM hrms_exit_records WHERE id=?', array((int) $exitId))['total'] ?? 0);
}
$remainingDocuments = 0;
$remainingFiles = 0;
foreach ($documents as $document) {
    $remainingDocuments += (int) (erfaOne($db, 'SELECT COUNT(*) AS total FROM hrms_documents WHERE id=?', array((int) ($document['id'] ?? 0)))['total'] ?? 0);
    if (!empty($document['path']) && is_file((string) $document['path'])) {
        $remainingFiles++;
    }
}
$remainingDirectories = 0;
foreach ($evidenceDirectories as $evidenceDirectory) {
    if (is_dir((string) $evidenceDirectory)) {
        $remainingDirectories++;
    }
}
$remaining = array(
    'cases' => (int) (erfaOne($db, 'SELECT COUNT(*) AS total FROM hrms_hr_cases WHERE title LIKE ?', array($prefix . '%'))['total'] ?? 0),
    'participants' => (int) (erfaOne($db, "SELECT COUNT(*) AS total FROM hrms_hr_case_participants p INNER JOIN hrms_hr_cases c ON c.id=p.case_id WHERE c.title LIKE ?", array($prefix . '%'))['total'] ?? 0),
    'statements' => (int) (erfaOne($db, "SELECT COUNT(*) AS total FROM hrms_hr_case_statements s INNER JOIN hrms_hr_cases c ON c.id=s.case_id WHERE c.title LIKE ?", array($prefix . '%'))['total'] ?? 0),
    'actions' => (int) (erfaOne($db, "SELECT COUNT(*) AS total FROM hrms_hr_case_actions a INNER JOIN hrms_hr_cases c ON c.id=a.case_id WHERE c.title LIKE ?", array($prefix . '%'))['total'] ?? 0),
    'users' => (int) (erfaOne($db, 'SELECT COUNT(*) AS total FROM hrms_users WHERE display_name LIKE ?', array($prefix . '%'))['total'] ?? 0),
    'exit_records' => $remainingExit,
    'documents' => $remainingDocuments,
    'files' => $remainingFiles,
    'evidence_directories' => $remainingDirectories,
);
$after = erfaCounts($db);
$countsMatch = $baseline === $after;
$zero = array_sum($remaining) === 0;
erfaRecord(
    $results,
    $pass,
    $fail,
    'SYNTHETIC_CLEANUP_ZERO',
    $zero && $countsMatch,
    'remaining=' . json_encode($remaining, JSON_UNESCAPED_SLASHES) . '; baseline_restored=' . ($countsMatch ? 'yes' : 'no')
);

echo 'MANIFEST ' . json_encode($manifest, JSON_UNESCAPED_SLASHES) . PHP_EOL;
echo 'POST_CLEANUP ' . json_encode($after, JSON_UNESCAPED_SLASHES) . PHP_EOL;
echo 'RESULT ' . $pass . ' PASS / ' . $fail . ' FAIL' . PHP_EOL;
exit($fail > 0 ? 1 : 0);
