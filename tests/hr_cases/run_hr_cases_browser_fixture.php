<?php
/**
 * Disposable authenticated browser fixture for the Employee Relations audit.
 *
 * Usage:
 *   php tests/hr_cases/run_hr_cases_browser_fixture.php setup
 *   php tests/hr_cases/run_hr_cases_browser_fixture.php cleanup
 *
 * PHP 7.4 compatible. The state file is deleted after verified cleanup.
 */

$root = dirname(__DIR__, 2);
require $root . '/tests/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\HrCases\HrCaseModel;
use App\Services\HRMS\HrCases\HrCaseDecisionService;
use App\Services\HRMS\HrCases\HrCaseInvestigationService;
use Config\ERP_Database;
use Config\HRMS_Database;

$mode = strtolower((string) ($argv[1] ?? ''));
$stateDir = $root . '/writable/hr-cases-browser-audit';
$stateFile = $stateDir . '/state.json';
$brandId = 1;

function erbfTypes(array $params): string
{
    $types = '';
    foreach ($params as $value) {
        $types .= is_int($value) ? 'i' : (is_float($value) ? 'd' : 's');
    }
    return $types;
}

function erbfExec(mysqli $db, string $sql, array $params = array()): bool
{
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException($db->error . ' :: ' . $sql);
    }
    if ($params) {
        $types = erbfTypes($params);
        $stmt->bind_param($types, ...$params);
    }
    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException($message . ' :: ' . $sql);
    }
    $stmt->close();
    return true;
}

function erbfOne(mysqli $db, string $sql, array $params = array()): array
{
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException($db->error . ' :: ' . $sql);
    }
    if ($params) {
        $types = erbfTypes($params);
        $stmt->bind_param($types, ...$params);
    }
    if (!$stmt->execute()) {
        $message = $stmt->error;
        $stmt->close();
        throw new RuntimeException($message . ' :: ' . $sql);
    }
    $result = $stmt->get_result();
    $row = $result ? ($result->fetch_assoc() ?: array()) : array();
    $stmt->close();
    return $row;
}

function erbfInsert(mysqli $db, string $sql, array $params = array()): int
{
    erbfExec($db, $sql, $params);
    return (int) $db->insert_id;
}

function erbfCount(mysqli $db, string $table): int
{
    $row = erbfOne($db, 'SELECT COUNT(*) AS total FROM ' . $table);
    return (int) ($row['total'] ?? 0);
}

function erbfSnapshot(mysqli $hrms, mysqli $erp, mysqli $factor): array
{
    $snapshot = array();
    foreach (array(
        'hrms_users', 'hrms_user_permission_overrides', 'hrms_hr_cases',
        'hrms_hr_case_participants', 'hrms_hr_case_events', 'hrms_hr_case_statements',
        'hrms_hr_case_findings', 'hrms_hr_case_decisions', 'hrms_hr_case_actions',
        'hrms_hr_case_approvals', 'hrms_hr_case_links', 'hrms_hr_case_notifications',
        'hrms_hr_case_contact_attempts', 'hrms_hr_case_escalations', 'hrms_hr_case_evidence',
    ) as $table) {
        $snapshot['hrms.' . $table] = erbfCount($hrms, $table);
    }
    foreach (array('erp_users', 'erp_user_module_access', 'erp_user_brand_access') as $table) {
        $snapshot['erp.' . $table] = erbfCount($erp, $table);
    }
    $snapshot['factor.users'] = erbfCount($factor, 'users');
    return $snapshot;
}

function erbfCleanupCase(mysqli $hrms, int $caseId): void
{
    if ($caseId <= 0) {
        return;
    }
    foreach (array(
        'hrms_hr_case_notifications', 'hrms_hr_case_contact_attempts', 'hrms_hr_case_escalations',
        'hrms_hr_case_links', 'hrms_hr_case_approvals', 'hrms_hr_case_actions',
        'hrms_hr_case_decisions', 'hrms_hr_case_findings', 'hrms_hr_case_statements',
        'hrms_hr_case_evidence', 'hrms_hr_case_events', 'hrms_hr_case_participants',
    ) as $table) {
        erbfExec($hrms, 'DELETE FROM ' . $table . ' WHERE case_id=?', array($caseId));
    }
    erbfExec($hrms, 'DELETE FROM hrms_hr_cases WHERE id=?', array($caseId));
}

function erbfCleanup(mysqli $hrms, mysqli $erp, mysqli $factor, array $state): array
{
    $manifest = is_array($state['manifest'] ?? null) ? $state['manifest'] : array();
    $prefix = (string) ($state['prefix'] ?? '');

    foreach (array_reverse((array) ($manifest['case_ids'] ?? array())) as $caseId) {
        erbfCleanupCase($hrms, (int) $caseId);
    }
    foreach ((array) ($manifest['permission_override_ids'] ?? array()) as $id) {
        erbfExec($hrms, 'DELETE FROM hrms_user_permission_overrides WHERE id=?', array((int) $id));
    }
    foreach (array_reverse((array) ($manifest['hrms_user_ids'] ?? array())) as $id) {
        erbfExec($hrms, 'DELETE FROM hrms_users WHERE id=? AND display_name LIKE ?', array((int) $id, $prefix . '%'));
    }
    foreach ((array) ($manifest['erp_module_access_ids'] ?? array()) as $id) {
        erbfExec($erp, 'DELETE FROM erp_user_module_access WHERE id=?', array((int) $id));
    }
    foreach ((array) ($manifest['erp_brand_access_ids'] ?? array()) as $id) {
        erbfExec($erp, 'DELETE FROM erp_user_brand_access WHERE id=?', array((int) $id));
    }
    foreach ((array) ($manifest['erp_user_ids'] ?? array()) as $id) {
        erbfExec($erp, "DELETE FROM erp_users WHERE id=? AND identity_source='test_fixture' AND display_name LIKE ?", array((int) $id, $prefix . '%'));
    }
    foreach ((array) ($manifest['factor_user_ids'] ?? array()) as $id) {
        erbfExec($factor, 'DELETE FROM users WHERE id=? AND email LIKE ?', array((int) $id, 'codex.er.browser.%@example.test'));
    }

    $remaining = array(
        'hrms_users' => (int) (erbfOne($hrms, 'SELECT COUNT(*) AS total FROM hrms_users WHERE display_name LIKE ?', array($prefix . '%'))['total'] ?? 0),
        'hrms_cases' => (int) (erbfOne($hrms, 'SELECT COUNT(*) AS total FROM hrms_hr_cases WHERE title LIKE ?', array($prefix . '%'))['total'] ?? 0),
        'erp_users' => (int) (erbfOne($erp, "SELECT COUNT(*) AS total FROM erp_users WHERE identity_source='test_fixture' AND display_name LIKE ?", array($prefix . '%'))['total'] ?? 0),
        'factor_users' => (int) (erbfOne($factor, 'SELECT COUNT(*) AS total FROM users WHERE email LIKE ?', array('codex.er.browser.%@example.test'))['total'] ?? 0),
    );
    return $remaining;
}

$hrms = HRMS_Database::connect();
$erp = ERP_Database::connect();
$factor = new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2', 3306);
if ($factor->connect_errno) {
    fwrite(STDERR, "BLOCKED: Factor database connection failed.\n");
    exit(2);
}

if ($mode === 'cleanup') {
    if (!is_file($stateFile)) {
        fwrite(STDERR, "BLOCKED: browser fixture state file is missing; no broad cleanup attempted.\n");
        exit(2);
    }
    $state = json_decode((string) file_get_contents($stateFile), true);
    if (!is_array($state) || empty($state['manifest']) || empty($state['baseline'])) {
        fwrite(STDERR, "BLOCKED: browser fixture manifest is invalid; no cleanup attempted.\n");
        exit(2);
    }
    $remaining = erbfCleanup($hrms, $erp, $factor, $state);
    $post = erbfSnapshot($hrms, $erp, $factor);
    $restored = $post === $state['baseline'];
    $zero = array_sum($remaining) === 0;
    echo 'CLEANUP_MANIFEST ' . json_encode($state['manifest'], JSON_UNESCAPED_SLASHES) . PHP_EOL;
    echo 'CLEANUP_REMAINING ' . json_encode($remaining, JSON_UNESCAPED_SLASHES) . PHP_EOL;
    echo 'BASELINE_RESTORED ' . ($restored ? 'YES' : 'NO') . PHP_EOL;
    if ($restored && $zero) {
        @unlink($stateFile);
        @rmdir($stateDir);
        echo 'STATE_FILE_REMOVED ' . (!is_file($stateFile) ? 'YES' : 'NO') . PHP_EOL;
        exit(0);
    }
    echo 'BASELINE ' . json_encode($state['baseline'], JSON_UNESCAPED_SLASHES) . PHP_EOL;
    echo 'POST ' . json_encode($post, JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(1);
}

if ($mode !== 'setup') {
    fwrite(STDERR, "Usage: php tests/hr_cases/run_hr_cases_browser_fixture.php setup|cleanup\n");
    exit(2);
}

if (is_file($stateFile)) {
    fwrite(STDERR, "BLOCKED: an existing browser fixture manifest must be cleaned first.\n");
    exit(2);
}
if (!is_dir($stateDir) && !mkdir($stateDir, 0770, true) && !is_dir($stateDir)) {
    throw new RuntimeException('Unable to create browser fixture state directory.');
}

$runId = date('Ymd-His') . '-' . substr(md5(uniqid((string) mt_rand(), true)), 0, 6);
$prefix = 'CODEX-ER-BROWSER-' . $runId . '-';
$email = 'codex.er.browser.' . strtolower($runId) . '@example.test';
$password = 'CodexErBrowser!29';
$baseline = erbfSnapshot($hrms, $erp, $factor);
$manifest = array(
    'factor_user_ids' => array(),
    'erp_user_ids' => array(),
    'erp_module_access_ids' => array(),
    'erp_brand_access_ids' => array(),
    'hrms_user_ids' => array(),
    'permission_override_ids' => array(),
    'case_ids' => array(),
    'statement_ids' => array(),
    'finding_ids' => array(),
    'decision_ids' => array(),
    'action_ids' => array(),
);
$state = array('prefix' => $prefix, 'baseline' => $baseline, 'manifest' => &$manifest);

try {
    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
    $factorId = 0;
    for ($attempt = 0; $attempt < 10; $attempt++) {
        $candidateEmail = $attempt === 0 ? $email : str_replace('@', '.' . $attempt . '@', $email);
        $factorId = erbfInsert(
            $factor,
            "INSERT INTO users (first_name,last_name,user_type,user_type_1,email,password,status,disable_login,deleted,phone,created_at)
             VALUES ('Codex','ERBrowser','User','staff',?,?, 'active',0,0,'9000000000',NOW())",
            array($candidateEmail, $passwordHash)
        );
        $manifest['factor_user_ids'][] = $factorId;
        if (empty(erbfOne($erp, 'SELECT id FROM erp_users WHERE id=? LIMIT 1', array($factorId)))) {
            $email = $candidateEmail;
            break;
        }
        erbfExec($factor, 'DELETE FROM users WHERE id=? AND email=?', array($factorId, $candidateEmail));
        array_pop($manifest['factor_user_ids']);
        $factorId = 0;
    }
    if ($factorId <= 0) {
        throw new RuntimeException('Unable to allocate an isolated Factor/ERP identity.');
    }

    erbfExec(
        $erp,
        "INSERT INTO erp_users (id,external_user_id,identity_source,display_name,first_name,last_name,email,user_type,status,created_at)
         VALUES (?,?, 'test_fixture',?,?,?,?, 'employee','active',NOW())",
        array($factorId, $factorId, $prefix . 'HR Administrator', 'Codex', 'ERBrowser', $email)
    );
    $manifest['erp_user_ids'][] = $factorId;
    $manifest['erp_module_access_ids'][] = erbfInsert(
        $erp,
        "INSERT INTO erp_user_module_access (user_id,brand_id,module_key,access_status,access_level,created_at)
         VALUES (?,1,'hrms','active','admin',NOW())",
        array($factorId)
    );
    $manifest['erp_brand_access_ids'][] = erbfInsert(
        $erp,
        "INSERT INTO erp_user_brand_access (user_id,brand_id,branch_id,access_status,is_default,created_at)
         VALUES (?,1,1,'active',1,NOW())",
        array($factorId)
    );

    $hrId = erbfInsert(
        $hrms,
        "INSERT INTO hrms_users
         (brand_id,external_user_id,employee_code,first_name,last_name,display_name,work_email,personal_email,user_type,can_login,joining_date,employment_type,employment_stage,status,created_at)
         VALUES (1,?,?,?,?,?,?,?,'employee',1,?,'full_time','confirmed','active',NOW())",
        array(
            $factorId,
            substr('CEB' . $runId, 0, 40),
            'Codex',
            'ERBrowser',
            $prefix . 'HR Administrator',
            $email,
            $email,
            date('Y-m-d', strtotime('-200 days')),
        )
    );
    $manifest['hrms_user_ids'][] = $hrId;
    $subjectId = erbfInsert(
        $hrms,
        "INSERT INTO hrms_users
         (brand_id,employee_code,first_name,last_name,display_name,work_email,user_type,can_login,status,created_at)
         VALUES (1,?,?,?,?,?,'employee',0,'active',NOW())",
        array(
            substr('CEBS' . $runId, 0, 40),
            'Codex',
            'ERSubject',
            $prefix . 'Subject Employee',
            'codex.er.subject.' . strtolower($runId) . '@example.test',
        )
    );
    $manifest['hrms_user_ids'][] = $subjectId;

    $permission = erbfOne($hrms, "SELECT id FROM hrms_permissions WHERE permission_key='hr_cases.manage' AND status='active' LIMIT 1");
    if (empty($permission['id'])) {
        throw new RuntimeException('Required existing permission hr_cases.manage was not found.');
    }
    $manifest['permission_override_ids'][] = erbfInsert(
        $hrms,
        "INSERT INTO hrms_user_permission_overrides
         (brand_id,user_id,permission_id,allowed,reason,created_at)
         VALUES (1,?,?,1,?,NOW())",
        array($hrId, (int) $permission['id'], $prefix . 'explicit browser audit grant')
    );

    $caseModel = new HrCaseModel();
    $investigation = new HrCaseInvestigationService();
    $decision = new HrCaseDecisionService();

    $reviewCase = $caseModel->createCase(1, $hrId, array(
        'case_type_key' => 'other_hr_concern',
        'title' => $prefix . 'Review Workspace',
        'allegation' => $prefix . 'Synthetic confidential browser-audit allegation.',
        'severity' => 'medium',
        'priority' => 'normal',
        'confidentiality' => 'restricted',
        'reporter_user_id' => $hrId,
        'primary_subject_user_id' => $subjectId,
        'status' => 'submitted',
    ));
    $reviewCaseId = (int) ($reviewCase['id'] ?? 0);
    $manifest['case_ids'][] = $reviewCaseId;
    $caseModel->startOwnerReview(1, $reviewCaseId, $hrId);
    $reviewStatement = $investigation->recordStatementByHr(1, $reviewCaseId, $hrId, array(
        'manual_person_name' => $prefix . 'Witness',
        'manual_participant_role' => 'witness',
        'statement_outcome' => 'recorded',
        'capture_method' => 'meeting_note',
        'body_text' => $prefix . 'Synthetic statement visible only in the detail modal.',
        'summary' => $prefix . 'HR-recorded browser fixture statement.',
        'confidentiality' => 'restricted',
    ));
    $manifest['statement_ids'][] = (int) ($reviewStatement['id'] ?? 0);

    $actionCase = $caseModel->createCase(1, $hrId, array(
        'case_type_key' => 'other_hr_concern',
        'title' => $prefix . 'Actions Workspace',
        'allegation' => $prefix . 'Synthetic warning-path allegation.',
        'severity' => 'medium',
        'priority' => 'high',
        'confidentiality' => 'restricted',
        'reporter_user_id' => $hrId,
        'primary_subject_user_id' => $subjectId,
        'status' => 'submitted',
    ));
    $actionCaseId = (int) ($actionCase['id'] ?? 0);
    $manifest['case_ids'][] = $actionCaseId;
    $caseModel->startOwnerReview(1, $actionCaseId, $hrId);
    $actionStatement = $investigation->recordStatementByHr(1, $actionCaseId, $hrId, array(
        'manual_person_name' => $prefix . 'Warning Witness',
        'manual_participant_role' => 'witness',
        'statement_outcome' => 'confirmed',
        'capture_method' => 'in_person',
        'body_text' => $prefix . 'Synthetic confirmed warning-path statement.',
        'summary' => $prefix . 'Warning-path material recorded by HR.',
        'confidentiality' => 'restricted',
    ));
    $manifest['statement_ids'][] = (int) ($actionStatement['id'] ?? 0);
    $finding = $investigation->recordFinding(1, $actionCaseId, $hrId, array(
        'finding_code' => 'substantiated',
        'finding_summary' => $prefix . 'Synthetic substantiated finding.',
        'details' => $prefix . 'Synthetic evidence was reviewed by HR.',
    ));
    $manifest['finding_ids'][] = (int) ($finding['id'] ?? 0);
    $saved = $decision->saveRecommendation(1, $actionCaseId, $hrId, array(
        'decision_code' => 'written_warning',
        'decision_summary' => $prefix . 'Synthetic written warning decision.',
    ));
    $manifest['decision_ids'][] = (int) ($saved['decision']['id'] ?? 0);
    $final = $decision->finalizeDecision(1, $actionCaseId, $hrId, array(
        'decision_id' => (int) ($saved['decision']['id'] ?? 0),
        'decision_code' => 'written_warning',
        'decision_summary' => $prefix . 'Synthetic written warning decision.',
    ));
    $action = erbfOne($hrms, "SELECT id FROM hrms_hr_case_actions WHERE brand_id=1 AND case_id=? AND action_code='written_warning' ORDER BY id DESC LIMIT 1", array($actionCaseId));
    $manifest['action_ids'][] = (int) ($action['id'] ?? 0);

    $state = array(
        'prefix' => $prefix,
        'created_at' => date(DATE_ATOM),
        'baseline' => $baseline,
        'credentials' => array('email' => $email, 'password' => $password),
        'actor' => array('factor_user_id' => $factorId, 'erp_user_id' => $factorId, 'hrms_user_id' => $hrId),
        'subject_hrms_user_id' => $subjectId,
        'review_case_id' => $reviewCaseId,
        'action_case_id' => $actionCaseId,
        'finalized_decision_requires_approval' => (int) ($final['requires_approval'] ?? -1),
        'manifest' => $manifest,
    );
    file_put_contents($stateFile, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    echo 'BROWSER_FIXTURE_READY ' . json_encode($state, JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(0);
} catch (Throwable $e) {
    $state['manifest'] = $manifest;
    $remaining = erbfCleanup($hrms, $erp, $factor, $state);
    @unlink($stateFile);
    @rmdir($stateDir);
    fwrite(STDERR, 'SETUP_FAILED ' . $e->getMessage() . PHP_EOL);
    fwrite(STDERR, 'ROLLBACK_REMAINING ' . json_encode($remaining, JSON_UNESCAPED_SLASHES) . PHP_EOL);
    exit(1);
}
