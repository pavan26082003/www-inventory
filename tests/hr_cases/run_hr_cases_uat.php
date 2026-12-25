<?php
/**
 * HR Cases enterprise functional UAT.
 * Prefix: HRCASE-UAT-20260807-
 * PHP 7.4 compatible.
 */
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\ExitManagement\ExitManagementModel;
use App\Models\HRMS\HrCases\HrCaseModel;
use App\Models\HRMS\HRMSRequestModel;
use App\Services\HRMS\HrCases\HrCaseDecisionService;
use App\Services\HRMS\HrCases\HrCaseInvestigationService;
use App\Services\HRMS\HrCases\HrCaseReferralService;
use App\Services\HRMS\HrCases\HrCaseRequestIntakeService;
use App\Services\HRMS\HrCases\HrCaseStateMachineService;
use Config\HRMS_Database;

$PREFIX = 'HRCASE-UAT-20260807-';
$brandId = 1;
$pass = 0;
$fail = 0;
$results = array();
$cleanup = array(
    'users' => array(),
    'requests' => array(),
    'cases' => array(),
    'exits' => array(),
);
$hrms = HRMS_Database::connect();

function rec(array &$results, &$pass, &$fail, string $name, bool $ok, string $detail = ''): void
{
    $results[] = array('name' => $name, 'ok' => $ok, 'detail' => $detail);
    if ($ok) {
        $pass++;
        echo "PASS  {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    } else {
        $fail++;
        echo "FAIL  {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    }
}

function iq(mysqli $db, string $sql, array $params = array()): array
{
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        return array();
    }
    if ($params) {
        $types = '';
        foreach ($params as $value) {
            $types .= is_int($value) ? 'i' : 's';
        }
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : array();
    $stmt->close();
    return $rows;
}

function ione(mysqli $db, string $sql, array $params = array()): array
{
    $rows = iq($db, $sql, $params);
    return $rows[0] ?? array();
}

function iexec(mysqli $db, string $sql, array $params = array()): bool
{
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        return false;
    }
    if ($params) {
        $types = '';
        foreach ($params as $value) {
            $types .= is_int($value) ? 'i' : 's';
        }
        $stmt->bind_param($types, ...$params);
    }
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function imake(mysqli $db, int $brandId, string $prefix, string $tag, string $userType = 'employee'): int
{
    $code = $prefix . $tag . '-' . mt_rand(1000, 9999);
    $name = $prefix . $tag;
    $email = strtolower(preg_replace('/[^a-z0-9]/', '', $prefix . $tag)) . mt_rand(100, 999) . '@example.test';
    $first = 'HrCase';
    $last = $tag;
    $stmt = $db->prepare(
        "INSERT INTO hrms_users (brand_id, employee_code, first_name, last_name, display_name, work_email, user_type, status, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, 'active', NOW())"
    );
    $stmt->bind_param('issssss', $brandId, $code, $first, $last, $name, $email, $userType);
    if (!$stmt->execute()) {
        throw new RuntimeException('Unable to create fixture user: ' . $stmt->error);
    }
    $id = (int) $db->insert_id;
    $stmt->close();
    return $id;
}

function cleanupHrCase(mysqli $db, int $caseId): void
{
    if ($caseId <= 0) {
        return;
    }
    $tables = array(
        'hrms_hr_case_notifications',
        'hrms_hr_case_contact_attempts',
        'hrms_hr_case_escalations',
        'hrms_hr_case_links',
        'hrms_hr_case_approvals',
        'hrms_hr_case_actions',
        'hrms_hr_case_decisions',
        'hrms_hr_case_findings',
        'hrms_hr_case_statements',
        'hrms_hr_case_evidence',
        'hrms_hr_case_events',
        'hrms_hr_case_participants',
    );
    foreach ($tables as $table) {
        $exists = ione($db, 'SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', array($table));
        if ((int) ($exists['c'] ?? 0) > 0) {
            $db->query('DELETE FROM ' . $table . ' WHERE case_id=' . (int) $caseId);
        }
    }
    iexec($db, 'DELETE FROM hrms_hr_cases WHERE id=?', array($caseId));
}

function cleanupExit(mysqli $db, int $exitId): void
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
        $exists = ione($db, 'SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', array($table));
        if ((int) ($exists['c'] ?? 0) > 0) {
            $db->query('DELETE FROM ' . $table . ' WHERE exit_record_id=' . (int) $exitId);
        }
    }
    iexec($db, 'DELETE FROM hrms_exit_records WHERE id=?', array($exitId));
}

echo "=== HR Cases Functional UAT ({$PREFIX}) ===" . PHP_EOL;

try {
    $reporter = imake($hrms, $brandId, $PREFIX, 'REP');
    $subject = imake($hrms, $brandId, $PREFIX, 'SUB');
    $investigator = imake($hrms, $brandId, $PREFIX, 'INV');
    $approver = imake($hrms, $brandId, $PREFIX, 'APR');
    $hr = imake($hrms, $brandId, $PREFIX, 'HR');
    $alice = imake($hrms, $brandId, $PREFIX, 'ALICE');
    $bob = imake($hrms, $brandId, $PREFIX, 'BOB');
    $abscond = imake($hrms, $brandId, $PREFIX, 'ABS');
    $cleanup['users'] = array($reporter, $subject, $investigator, $approver, $hr, $alice, $bob, $abscond);

    $approvePerm = ione($hrms, "SELECT id FROM hrms_permissions WHERE permission_key='hr_cases.approve' AND status='active' LIMIT 1");
    $approvePermId = (int) ($approvePerm['id'] ?? 0);
    if ($approvePermId > 0) {
        iexec(
            $hrms,
            'INSERT INTO hrms_user_permission_overrides (brand_id,user_id,permission_id,allowed,reason,created_at) VALUES (?,?,?,1,?,NOW())',
            array($brandId, $approver, $approvePermId, $PREFIX . 'uat-approver')
        );
    }

    $caseModel = new HrCaseModel();
    $sm = new HrCaseStateMachineService();
    $invest = new HrCaseInvestigationService();
    $decisionSvc = new HrCaseDecisionService();
    $referral = new HrCaseReferralService();
    $intake = new HrCaseRequestIntakeService();
    $requestModel = new HRMSRequestModel();
    $exitModel = new ExitManagementModel();

    // --- Happy path: create → triage → assigned → investigation ---
    $case = $caseModel->createCase($brandId, $hr, array(
        'case_type_key' => 'misconduct',
        'title' => $PREFIX . 'Core investigation',
        'allegation' => $PREFIX . ' allegation body restricted',
        'summary' => $PREFIX . ' summary',
        'severity' => 'medium',
        'confidentiality' => 'restricted',
        'reporter_user_id' => $reporter,
        'primary_subject_user_id' => $subject,
        'primary_affected_user_id' => $reporter,
        'status' => 'submitted',
    ));
    $caseId = (int) ($case['id'] ?? 0);
    $cleanup['cases'][] = $caseId;
    $caseNumber = (string) ($case['case_number'] ?? '');
    rec($results, $pass, $fail, 'CREATE_CASE_ERC', $caseId > 0 && strpos($caseNumber, 'ERC-') === 0, $caseNumber);

    $parts = iq($hrms, "SELECT participant_role, user_id FROM hrms_hr_case_participants WHERE case_id=? AND status='active'", array($caseId));
    $roles = array();
    foreach ($parts as $p) {
        $roles[(string) $p['participant_role']] = (int) $p['user_id'];
    }
    rec(
        $results,
        $pass,
        $fail,
        'PARTICIPANTS_REPORTER_SUBJECT',
        isset($roles['reporter']) && $roles['reporter'] === $reporter && isset($roles['subject']) && $roles['subject'] === $subject,
        json_encode($roles)
    );

    $triaged = $caseModel->triageCase($brandId, $caseId, $hr, array(
        'severity' => 'medium',
        'reason' => $PREFIX . ' triage',
        'investigator_user_id' => $investigator,
        'case_owner_user_id' => $hr,
    ));
    rec($results, $pass, $fail, 'TRIAGE_TO_ASSIGNED', in_array((string) ($triaged['status'] ?? ''), array('triage', 'assigned'), true), (string) ($triaged['status'] ?? ''));

    // Ensure assigned then investigation
    $current = ione($hrms, 'SELECT status FROM hrms_hr_cases WHERE id=?', array($caseId));
    if ((string) ($current['status'] ?? '') === 'triage') {
        $sm->transition($brandId, $caseId, $hr, 'assigned', $PREFIX . ' assign', array('actor_role' => 'hr'));
    }
    $current = ione($hrms, 'SELECT status FROM hrms_hr_cases WHERE id=?', array($caseId));
    if ((string) ($current['status'] ?? '') === 'assigned') {
        $sm->transition($brandId, $caseId, $hr, 'investigation', $PREFIX . ' start investigation', array('actor_role' => 'hr'));
    }
    $afterInv = ione($hrms, 'SELECT status FROM hrms_hr_cases WHERE id=?', array($caseId));
    rec($results, $pass, $fail, 'INVESTIGATION_STATE', (string) ($afterInv['status'] ?? '') === 'investigation', (string) ($afterInv['status'] ?? ''));

    $ev = $invest->addEvidence($brandId, $caseId, $investigator, array(
        'title' => $PREFIX . ' evidence meta',
        'evidence_type' => 'note',
        'description' => $PREFIX . ' evidence note',
        'reference_code' => $PREFIX . 'EV-1',
        'content_hash' => hash('sha256', $PREFIX . 'blob'),
        'confidentiality' => 'restricted',
    ));
    rec($results, $pass, $fail, 'EVIDENCE_METADATA', !empty($ev['id']) && !empty($ev['content_hash']) && empty($ev['body']), 'id=' . (int) ($ev['id'] ?? 0));

    $stmtReq = $invest->requestStatement($brandId, $caseId, $investigator, array(
        'statement_type' => 'subject',
        'participant_user_id' => $subject,
        'due_at' => date('Y-m-d H:i:s', strtotime('+3 days')),
    ));
    $stmtId = (int) ($stmtReq['id'] ?? 0);
    $stmtSub = $invest->submitStatement($brandId, $caseId, $subject, array(
        'statement_id' => $stmtId,
        'body_text' => $PREFIX . ' subject statement body',
        'summary' => $PREFIX . ' stmt summary',
    ));
    rec(
        $results,
        $pass,
        $fail,
        'STATEMENT_REQUEST_SUBMIT',
        $stmtId > 0 && (string) ($stmtSub['status'] ?? '') === 'submitted' && !empty($stmtSub['has_body']) && !isset($stmtSub['body_text']),
        'stmt=' . $stmtId
    );

    $finding = $invest->recordFinding($brandId, $caseId, $investigator, array(
        'finding_code' => 'substantiated',
        'finding_summary' => $PREFIX . ' finding summary',
        'details' => $PREFIX . ' finding details restricted',
    ));
    rec($results, $pass, $fail, 'FINDING_RECORDED', !empty($finding['id']) && (string) ($finding['finding_code'] ?? '') === 'substantiated', 'id=' . (int) ($finding['id'] ?? 0));

    $recSave = $decisionSvc->saveRecommendation($brandId, $caseId, $hr, array(
        'decision_code' => 'warning',
        'decision_summary' => $PREFIX . ' written warning recommendation',
        'approver_user_ids' => array($approver),
    ));
    $decisionId = (int) ($recSave['decision']['id'] ?? 0);
    $approvals = isset($recSave['approvals']) && is_array($recSave['approvals']) ? $recSave['approvals'] : array();
    rec(
        $results,
        $pass,
        $fail,
        'RECOMMENDATION_MEDIUM_CHAIN',
        $decisionId > 0 && count($approvals) === 1,
        'decision=' . $decisionId . ' levels=' . count($approvals)
    );

    $approved = $decisionSvc->decideApproval($brandId, $caseId, $approver, array(
        'approval_id' => (int) ($approvals[0]['id'] ?? 0),
        'decision' => 'approved',
        'comments' => $PREFIX . ' approved',
    ));
    $final = ione($hrms, 'SELECT status, decision_stage FROM hrms_hr_case_decisions WHERE id=?', array($decisionId));
    rec(
        $results,
        $pass,
        $fail,
        'APPROVAL_FINALIZE',
        (string) ($approved['status'] ?? '') === 'approved' && (string) ($final['status'] ?? '') === 'finalized',
        json_encode($final)
    );

    $pip = $referral->referToPip($brandId, $caseId, $hr, array('notes' => $PREFIX . ' pip'));
    rec(
        $results,
        $pass,
        $fail,
        'PIP_REFERRAL_COORDINATION_PENDING',
        (string) ($pip['status'] ?? '') === 'coordination_pending',
        (string) ($pip['message'] ?? '')
    );

    // --- Confidentiality redaction (employee mode) ---
    $ws = $caseModel->getCaseWorkspace($brandId, $caseId, 'self');
    $allegationHidden = !isset($ws['case']['allegation']) || $ws['case']['allegation'] === null;
    rec(
        $results,
        $pass,
        $fail,
        'CONFIDENTIALITY_EMPLOYEE_REDACTION',
        $allegationHidden && empty($ws['findings']),
        'allegation_hidden=' . ($allegationHidden ? '1' : '0') . ' findings=' . count((array) ($ws['findings'] ?? array()))
    );

    // --- Cross-brand deny ---
    $crossDenied = false;
    try {
        $caseModel->getCaseStrict(99999, $caseId);
    } catch (Throwable $e) {
        $crossDenied = true;
    }
    rec($results, $pass, $fail, 'CROSS_BRAND_DENY', $crossDenied, 'foreign brand read rejected');

    // --- Duplicate convertRequestToHrCase idempotent ---
    $empCtx = array(
        'brand_id' => $brandId,
        'hrms_user_id' => $reporter,
        'user_id' => $reporter,
        'permissions' => array('requests.create', 'requests.view', 'hr_cases.self.create', 'hr_cases.self.view'),
        'role_keys' => array('employee'),
        'user_type' => 'employee',
    );
    $hrCtx = array(
        'brand_id' => $brandId,
        'hrms_user_id' => $hr,
        'user_id' => $hr,
        'permissions' => array('requests.manage', 'hr_cases.manage', 'hr_cases.triage'),
        'role_keys' => array('hr'),
        'user_type' => 'hr',
    );
    $createdReq = $requestModel->createRequest($empCtx, array(
        'request_type' => 'hr_case_request',
        'title' => $PREFIX . 'Intake request',
        'description' => $PREFIX . ' intake allegation',
        'case_type_key' => 'grievance',
        'allegation' => $PREFIX . ' intake allegation',
        'primary_subject_user_id' => $subject,
    ));
    $requestId = (int) ($createdReq['data']['id'] ?? 0);
    $cleanup['requests'][] = $requestId;
    rec($results, $pass, $fail, 'REQUEST_CREATE_HR_CASE', $requestId > 0 && !empty($createdReq['success']), (string) ($createdReq['message'] ?? ''));

    $convert1 = $intake->convertRequestToHrCase($hrCtx, $requestId, $PREFIX . ' convert');
    $convCaseId = (int) ($convert1['case_id'] ?? 0);
    $cleanup['cases'][] = $convCaseId;
    $convert2 = $intake->convertRequestToHrCase($hrCtx, $requestId, 'second');
    rec(
        $results,
        $pass,
        $fail,
        'CONVERT_IDEMPOTENT',
        $convCaseId > 0 && empty($convert1['idempotent']) && !empty($convert2['idempotent']) && (int) ($convert2['case_id'] ?? 0) === $convCaseId,
        'case_id=' . $convCaseId
    );
    $caseCount = ione($hrms, 'SELECT COUNT(*) AS c FROM hrms_hr_cases WHERE brand_id=? AND source_request_id=?', array($brandId, $requestId));
    rec($results, $pass, $fail, 'CONVERT_ONE_CASE', (int) ($caseCount['c'] ?? 0) === 1, 'count=' . (int) ($caseCount['c'] ?? 0));

    // --- Pagination ---
    $pageCases = array();
    for ($i = 0; $i < 3; $i++) {
        $pc = $caseModel->createCase($brandId, $hr, array(
            'case_type_key' => 'other_hr_concern',
            'title' => $PREFIX . 'Page ' . $i,
            'allegation' => $PREFIX . ' page allegation ' . $i,
            'severity' => 'low',
            'confidentiality' => 'standard',
            'reporter_user_id' => $reporter,
            'status' => 'submitted',
        ));
        $pageCases[] = (int) ($pc['id'] ?? 0);
        $cleanup['cases'][] = (int) ($pc['id'] ?? 0);
    }
    $list = $caseModel->getCaseList($brandId, array(
        '_scope_mode' => 'full',
        '_actor_user_id' => $hr,
        '_can_view_confidential' => true,
        '_permissions' => array('hr_cases.manage'),
        'q' => $PREFIX . 'Page',
    ), 1, 2);
    rec(
        $results,
        $pass,
        $fail,
        'PAGINATION_PAGE_SIZE',
        (int) ($list['pagination']['per_page'] ?? 0) === 2
            && count($list['rows'] ?? array()) <= 2
            && (int) ($list['pagination']['total'] ?? 0) >= 3,
        json_encode($list['pagination'] ?? array())
    );

    // --- Toxic colleague Variant A: Alice exit + HR case on Bob, no Bob exit ---
    $aliceExit = $exitModel->createExitRecord($brandId, $hr, array(
        'user_id' => $alice,
        'exit_type' => 'resignation',
        'requested_last_working_date' => date('Y-m-d', strtotime('+20 days')),
        'reason' => $PREFIX . ' Alice resignation toxic colleague context',
        'source_module' => 'exit_management',
    ));
    $aliceExitId = (int) ($aliceExit['id'] ?? 0);
    $cleanup['exits'][] = $aliceExitId;
    $aliceStatusBefore = (string) ($aliceExit['status'] ?? '');

    $fromExit = $referral->createFromExit($brandId, $aliceExitId, $hr, array(
        'subject_user_id' => $bob,
        'case_type_key' => 'workplace_conflict',
        'title' => $PREFIX . ' Toxic colleague Variant A',
        'allegation' => $PREFIX . ' Alice reported toxic behaviour by Bob during exit interview context',
        'confidentiality' => 'restricted',
        'severity' => 'high',
    ));
    $toxicCaseId = (int) ($fromExit['case']['id'] ?? 0);
    $cleanup['cases'][] = $toxicCaseId;
    $bobExitCountA = ione($hrms, 'SELECT COUNT(*) AS c FROM hrms_exit_records WHERE brand_id=? AND user_id=?', array($brandId, $bob));
    $aliceAfter = ione($hrms, 'SELECT status FROM hrms_exit_records WHERE id=?', array($aliceExitId));
    rec(
        $results,
        $pass,
        $fail,
        'TOXIC_VARIANT_A_NO_BOB_EXIT',
        $toxicCaseId > 0 && (int) ($bobExitCountA['c'] ?? 0) === 0 && (string) ($aliceAfter['status'] ?? '') === $aliceStatusBefore,
        'case=' . $toxicCaseId . ' bob_exits=' . (int) ($bobExitCountA['c'] ?? 0) . ' alice_status=' . (string) ($aliceAfter['status'] ?? '')
    );

    // --- Toxic colleague Variant B: approved separation → referToExit creates Bob Exit ---
    $toxicB = $caseModel->createCase($brandId, $hr, array(
        'case_type_key' => 'misconduct',
        'title' => $PREFIX . ' Toxic Variant B',
        'allegation' => $PREFIX . ' Bob separation path',
        'severity' => 'medium',
        'confidentiality' => 'restricted',
        'reporter_user_id' => $alice,
        'primary_subject_user_id' => $bob,
        'primary_affected_user_id' => $alice,
        'status' => 'submitted',
    ));
    $toxicBId = (int) ($toxicB['id'] ?? 0);
    $cleanup['cases'][] = $toxicBId;
    // Link Alice exit to same HR case without consuming exit_referral slot (Bob uses referToExit).
    $referral->linkRequest($brandId, $toxicBId, $hr, array(
        'linked_entity_type' => 'exit',
        'linked_entity_id' => $aliceExitId,
        'link_role' => 'related_exit',
        'notes' => $PREFIX . ' Alice exit linked',
    ));
    $sm->transition($brandId, $toxicBId, $hr, 'triage', 'triage', array('actor_role' => 'hr'));
    $sm->transition($brandId, $toxicBId, $hr, 'investigation', 'investigate', array('actor_role' => 'hr'));
    $invest->recordFinding($brandId, $toxicBId, $hr, array(
        'finding_code' => 'substantiated',
        'finding_summary' => $PREFIX . ' toxic B finding',
    ));
    $recB = $decisionSvc->saveRecommendation($brandId, $toxicBId, $hr, array(
        'decision_code' => 'separation',
        'decision_summary' => $PREFIX . ' separation of Bob',
        'approver_user_ids' => array($approver),
    ));
    $decBId = (int) ($recB['decision']['id'] ?? 0);
    $decisionSvc->decideApproval($brandId, $toxicBId, $approver, array(
        'approval_id' => (int) (($recB['approvals'][0]['id'] ?? 0)),
        'decision' => 'approved',
        'comments' => $PREFIX . ' sep approved',
    ));
    $decisionSvc->createAction($brandId, $toxicBId, $hr, array(
        'decision_id' => $decBId,
        'action_code' => 'separation',
        'action_label' => 'Separation',
        'status' => 'pending',
    ));
    $exitRef = $referral->referToExit($brandId, $toxicBId, $hr, array(
        'exit_type' => 'termination',
        'reason' => $PREFIX . ' Bob exit from HR case',
        'requested_last_working_date' => date('Y-m-d', strtotime('+7 days')),
    ));
    $bobExitId = (int) ($exitRef['exit_id'] ?? 0);
    $cleanup['exits'][] = $bobExitId;
    rec(
        $results,
        $pass,
        $fail,
        'TOXIC_VARIANT_B_BOB_EXIT',
        $bobExitId > 0 && $bobExitId !== $aliceExitId,
        'alice_exit=' . $aliceExitId . ' bob_exit=' . $bobExitId
    );
    $linksB = iq(
        $hrms,
        "SELECT linked_entity_id FROM hrms_hr_case_links WHERE case_id=? AND linked_entity_type='exit'",
        array($toxicBId)
    );
    $linkedExitIds = array();
    foreach ($linksB as $lnk) {
        $linkedExitIds[] = (int) $lnk['linked_entity_id'];
    }
    rec(
        $results,
        $pass,
        $fail,
        'TOXIC_VARIANT_B_BOTH_LINK_SAME_CASE',
        in_array($aliceExitId, $linkedExitIds, true) && in_array($bobExitId, $linkedExitIds, true),
        json_encode($linkedExitIds)
    );

    // --- Absconding ---
    $absCase = $caseModel->createCase($brandId, $hr, array(
        'case_type_key' => 'absconding_investigation',
        'title' => $PREFIX . ' Absconding',
        'allegation' => $PREFIX . ' employee unreachable',
        'severity' => 'high',
        'confidentiality' => 'restricted',
        'reporter_user_id' => $hr,
        'primary_subject_user_id' => $abscond,
        'status' => 'submitted',
    ));
    $absCaseId = (int) ($absCase['id'] ?? 0);
    $cleanup['cases'][] = $absCaseId;
    rec(
        $results,
        $pass,
        $fail,
        'ABSCONDING_CASE_TYPE',
        (string) ($absCase['case_type_key'] ?? '') === 'absconding_investigation',
        (string) ($absCase['case_type_key'] ?? '')
    );
    $c1 = $invest->addContactAttempt($brandId, $absCaseId, $hr, array(
        'method' => 'phone',
        'recipient_label' => $PREFIX . ' abs phone',
        'result_code' => 'no_response',
        'notes' => $PREFIX . ' attempt 1',
    ));
    $c2 = $invest->addContactAttempt($brandId, $absCaseId, $hr, array(
        'method' => 'email',
        'recipient_label' => $PREFIX . ' abs email',
        'result_code' => 'no_response',
        'notes' => $PREFIX . ' attempt 2',
    ));
    $contactCount = ione($hrms, 'SELECT COUNT(*) AS c FROM hrms_hr_case_contact_attempts WHERE case_id=?', array($absCaseId));
    rec(
        $results,
        $pass,
        $fail,
        'ABSCONDING_CONTACT_ATTEMPTS',
        !empty($c1['id']) && !empty($c2['id']) && (int) ($contactCount['c'] ?? 0) >= 2,
        'count=' . (int) ($contactCount['c'] ?? 0)
    );

    $sm->transition($brandId, $absCaseId, $hr, 'triage', 'triage', array('actor_role' => 'hr'));
    $sm->transition($brandId, $absCaseId, $hr, 'investigation', 'investigate', array('actor_role' => 'hr'));
    $invest->recordFinding($brandId, $absCaseId, $hr, array(
        'finding_code' => 'absconding_confirmed',
        'finding_summary' => $PREFIX . ' absconding confirmed after contact attempts',
    ));
    $approver2 = imake($hrms, $brandId, $PREFIX, 'APR2');
    $cleanup['users'][] = $approver2;
    if ($approvePermId > 0) {
        iexec(
            $hrms,
            'INSERT INTO hrms_user_permission_overrides (brand_id,user_id,permission_id,allowed,reason,created_at) VALUES (?,?,?,1,?,NOW())',
            array($brandId, $approver2, $approvePermId, $PREFIX . 'uat-approver2')
        );
    }
    $absRec = $decisionSvc->saveRecommendation($brandId, $absCaseId, $hr, array(
        'decision_code' => 'absconding',
        'decision_summary' => $PREFIX . ' absconding confirmation',
        'approver_user_ids' => array($approver, $approver2),
    ));
    // high severity => 2 approval levels; approve sequentially with assigned approvers
    $absApprovals = isset($absRec['approvals']) ? $absRec['approvals'] : array();
    usort($absApprovals, function ($a, $b) {
        return ((int) ($a['approval_level'] ?? 0)) - ((int) ($b['approval_level'] ?? 0));
    });
    foreach ($absApprovals as $ap) {
        $who = (int) ($ap['approver_user_id'] ?? 0);
        $decisionSvc->decideApproval($brandId, $absCaseId, $who, array(
            'approval_id' => (int) ($ap['id'] ?? 0),
            'decision' => 'approved',
            'comments' => $PREFIX . ' abs approve',
        ));
    }
    $decisionSvc->createAction($brandId, $absCaseId, $hr, array(
        'decision_id' => (int) ($absRec['decision']['id'] ?? 0),
        'action_code' => 'absconding',
        'action_label' => 'Absconding separation',
        'status' => 'pending',
    ));
    $absExitRef = $referral->referToExit($brandId, $absCaseId, $hr, array(
        'exit_type' => 'absconding',
        'reason' => $PREFIX . ' absconding exit',
        'requested_last_working_date' => date('Y-m-d'),
    ));
    $absExitId = (int) ($absExitRef['exit_id'] ?? 0);
    $cleanup['exits'][] = $absExitId;
    $absExitRow = ione($hrms, 'SELECT exit_type FROM hrms_exit_records WHERE id=?', array($absExitId));
    rec(
        $results,
        $pass,
        $fail,
        'ABSCONDING_EXIT_REFERRAL',
        $absExitId > 0 && (string) ($absExitRow['exit_type'] ?? '') === 'absconding',
        'exit_id=' . $absExitId
    );
} catch (Throwable $e) {
    rec($results, $pass, $fail, 'FATAL', false, $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
}

echo PHP_EOL . '--- Cleanup ---' . PHP_EOL;
foreach ($cleanup['cases'] as $id) {
    cleanupHrCase($hrms, (int) $id);
}
foreach ($cleanup['exits'] as $id) {
    cleanupExit($hrms, (int) $id);
}
foreach ($cleanup['requests'] as $id) {
    if ($id <= 0) {
        continue;
    }
    iexec($hrms, 'DELETE FROM hrms_request_notes WHERE request_id=?', array($id));
    iexec($hrms, 'DELETE FROM hrms_requests WHERE id=?', array($id));
}
// Sweep any leftover cases with prefix titles
$leftCases = iq($hrms, 'SELECT id FROM hrms_hr_cases WHERE title LIKE ? OR allegation LIKE ?', array($PREFIX . '%', $PREFIX . '%'));
foreach ($leftCases as $row) {
    cleanupHrCase($hrms, (int) $row['id']);
}
$leftExits = iq($hrms, 'SELECT id FROM hrms_exit_records WHERE reason LIKE ?', array($PREFIX . '%'));
foreach ($leftExits as $row) {
    cleanupExit($hrms, (int) $row['id']);
}
$leftReqs = iq($hrms, 'SELECT id FROM hrms_requests WHERE title LIKE ? OR description LIKE ?', array($PREFIX . '%', $PREFIX . '%'));
foreach ($leftReqs as $row) {
    iexec($hrms, 'DELETE FROM hrms_request_notes WHERE request_id=?', array((int) $row['id']));
    iexec($hrms, 'DELETE FROM hrms_requests WHERE id=?', array((int) $row['id']));
}
foreach ($cleanup['users'] as $id) {
    if ($id <= 0) {
        continue;
    }
    iexec($hrms, 'DELETE FROM hrms_user_permission_overrides WHERE user_id=?', array($id));
    iexec($hrms, 'DELETE FROM hrms_users WHERE id=? AND display_name LIKE ?', array($id, $PREFIX . '%'));
}
iexec($hrms, 'DELETE FROM hrms_users WHERE display_name LIKE ?', array($PREFIX . '%'));

$leftCaseC = ione($hrms, 'SELECT COUNT(*) AS c FROM hrms_hr_cases WHERE title LIKE ? OR allegation LIKE ?', array($PREFIX . '%', $PREFIX . '%'));
$leftExitC = ione($hrms, 'SELECT COUNT(*) AS c FROM hrms_exit_records WHERE reason LIKE ?', array($PREFIX . '%'));
$leftReqC = ione($hrms, 'SELECT COUNT(*) AS c FROM hrms_requests WHERE title LIKE ? OR description LIKE ?', array($PREFIX . '%', $PREFIX . '%'));
$leftUserC = ione($hrms, 'SELECT COUNT(*) AS c FROM hrms_users WHERE display_name LIKE ?', array($PREFIX . '%'));
$zero = ((int) ($leftCaseC['c'] ?? 0) + (int) ($leftExitC['c'] ?? 0) + (int) ($leftReqC['c'] ?? 0) + (int) ($leftUserC['c'] ?? 0)) === 0;
rec(
    $results,
    $pass,
    $fail,
    'CLEANUP_ZERO',
    $zero,
    'cases=' . (int) ($leftCaseC['c'] ?? 0)
        . ' exits=' . (int) ($leftExitC['c'] ?? 0)
        . ' req=' . (int) ($leftReqC['c'] ?? 0)
        . ' users=' . (int) ($leftUserC['c'] ?? 0)
);

echo PHP_EOL . "RESULT: {$pass} PASS / {$fail} FAIL" . PHP_EOL;
exit($fail > 0 ? 1 : 0);
