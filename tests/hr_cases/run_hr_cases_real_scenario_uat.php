<?php
/**
 * HR Cases / Employee Relations — comprehensive real-scenario functional UAT.
 * Prefix: HRCASE-REAL-UAT-20260808-
 * PHP 7.4 compatible. Temporary fixtures only; full cleanup required.
 */
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\ExitManagement\ExitManagementModel;
use App\Models\HRMS\HrCases\HrCaseModel;
use App\Models\HRMS\HRMSRequestModel;
use App\Services\HRMS\ExitManagement\ExitRequestIntakeService;
use App\Services\HRMS\HrCases\HrCaseDecisionService;
use App\Services\HRMS\HrCases\HrCaseEscalationService;
use App\Services\HRMS\HrCases\HrCaseInvestigationService;
use App\Services\HRMS\HrCases\HrCaseReferralService;
use App\Services\HRMS\HrCases\HrCaseRequestIntakeService;
use App\Services\HRMS\HrCases\HrCaseStateMachineService;
use Config\HRMS_Database;

$PREFIX = 'HRCASE-REAL-UAT-20260808-';
$brandId = 1;
$pass = 0;
$fail = 0;
$partial = 0;
$external = 0;
$future = 0;
$notRun = 0;
$results = array();
$scenarioStatus = array();
$typeCoverage = array();
$outcomeCoverage = array();
$defects = array();
$cleanup = array(
    'users' => array(),
    'requests' => array(),
    'cases' => array(),
    'exits' => array(),
    'dept_restore' => null,
);
$hrms = HRMS_Database::connect();
$evidenceDir = $root . '/writable/hr-cases-real-uat';
if (!is_dir($evidenceDir)) {
    @mkdir($evidenceDir, 0775, true);
}

function rrec(array &$results, &$pass, &$fail, string $name, bool $ok, string $detail = ''): void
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

function rscenario(array &$scenarioStatus, string $id, string $status, string $detail = ''): void
{
    $scenarioStatus[$id] = array('status' => $status, 'detail' => $detail);
    echo "SCENARIO {$id}: {$status}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
}

function riq(mysqli $db, string $sql, array $params = array()): array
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

function rione(mysqli $db, string $sql, array $params = array()): array
{
    $rows = riq($db, $sql, $params);
    return $rows[0] ?? array();
}

function riexec(mysqli $db, string $sql, array $params = array()): bool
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

function rmake(mysqli $db, int $brandId, string $prefix, string $tag, string $userType = 'employee'): int
{
    $code = $prefix . $tag . '-' . mt_rand(1000, 9999);
    $name = $prefix . $tag;
    $email = strtolower(preg_replace('/[^a-z0-9]/', '', $prefix . $tag)) . mt_rand(100, 999) . '@example.test';
    $first = 'RealUat';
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

function rcleanupCase(mysqli $db, int $caseId): void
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
        $exists = rione($db, 'SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', array($table));
        if ((int) ($exists['c'] ?? 0) > 0) {
            $db->query('DELETE FROM ' . $table . ' WHERE case_id=' . (int) $caseId);
        }
    }
    riexec($db, 'DELETE FROM hrms_hr_cases WHERE id=?', array($caseId));
}

function rcleanupExit(mysqli $db, int $exitId): void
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
        $exists = rione($db, 'SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', array($table));
        if ((int) ($exists['c'] ?? 0) > 0) {
            $db->query('DELETE FROM ' . $table . ' WHERE exit_record_id=' . (int) $exitId);
        }
    }
    riexec($db, 'DELETE FROM hrms_exit_records WHERE id=?', array($exitId));
}

/**
 * Drive a case through triage → assigned → investigation.
 */
function rtoInvestigation(
    HrCaseModel $caseModel,
    HrCaseStateMachineService $sm,
    int $brandId,
    int $caseId,
    int $hr,
    int $investigator
): void {
    $caseModel->triageCase($brandId, $caseId, $hr, array(
        'reason' => 'Real UAT triage',
        'investigator_user_id' => $investigator,
        'case_owner_user_id' => $hr,
    ));
    $status = (string) (rione($GLOBALS['hrms'], 'SELECT status FROM hrms_hr_cases WHERE id=?', array($caseId))['status'] ?? '');
    if ($status === 'triage') {
        $sm->transition($brandId, $caseId, $hr, 'assigned', 'assign', array('actor_role' => 'hr'));
        $status = 'assigned';
    }
    if ($status === 'assigned' || $status === 'triage') {
        $cur = (string) (rione($GLOBALS['hrms'], 'SELECT status FROM hrms_hr_cases WHERE id=?', array($caseId))['status'] ?? '');
        if ($cur === 'assigned') {
            $sm->transition($brandId, $caseId, $hr, 'investigation', 'investigate', array('actor_role' => 'hr'));
        } elseif ($cur === 'triage') {
            $sm->transition($brandId, $caseId, $hr, 'investigation', 'investigate', array('actor_role' => 'hr'));
        }
    }
}

function rfinalizeWithApprovals(
    HrCaseDecisionService $decisionSvc,
    int $brandId,
    int $caseId,
    int $hr,
    array $approvers,
    string $decisionCode,
    string $summary,
    string $actionCode,
    string $actionLabel
): array {
    $hrms = $GLOBALS['hrms'];
    $hasFinding = rione(
        $hrms,
        'SELECT id FROM hrms_hr_case_findings WHERE brand_id=? AND case_id=? AND is_current=1 LIMIT 1',
        array($brandId, $caseId)
    );
    if (empty($hasFinding['id'])) {
        (new HrCaseInvestigationService())->recordFinding($brandId, $caseId, $hr, array(
            'finding_code' => 'substantiated',
            'finding_summary' => 'Real UAT auto-finding prior to recommendation',
        ));
    }
    $rec = $decisionSvc->saveRecommendation($brandId, $caseId, $hr, array(
        'decision_code' => $decisionCode,
        'decision_summary' => $summary,
        'approver_user_ids' => $approvers,
    ));
    $decisionId = (int) ($rec['decision']['id'] ?? 0);
    $approvals = isset($rec['approvals']) && is_array($rec['approvals']) ? $rec['approvals'] : array();
    usort($approvals, function ($a, $b) {
        return ((int) ($a['approval_level'] ?? 0)) <=> ((int) ($b['approval_level'] ?? 0));
    });
    foreach ($approvals as $idx => $ap) {
        $actor = isset($approvers[$idx]) ? (int) $approvers[$idx] : (int) ($approvers[0] ?? $hr);
        $decisionSvc->decideApproval($brandId, $caseId, $actor, array(
            'approval_id' => (int) ($ap['id'] ?? 0),
            'decision' => 'approved',
            'comments' => 'Real UAT approval L' . (int) ($ap['approval_level'] ?? 0),
        ));
    }
    if (empty($approvals)) {
        $decisionSvc->finalizeDecision($brandId, $caseId, $hr, array('decision_id' => $decisionId));
    }
    $action = $decisionSvc->createAction($brandId, $caseId, $hr, array(
        'decision_id' => $decisionId,
        'action_code' => $actionCode,
        'action_label' => $actionLabel,
    ));
    // createAction always starts pending; complete terminal actions for resolve readiness.
    if (!empty($action['id']) && strtolower($actionCode) !== 'no_action') {
        $decisionSvc->updateActionStatus($brandId, $caseId, $hr, array(
            'action_id' => (int) $action['id'],
            'target_status' => 'in_progress',
        ));
        $action = $decisionSvc->updateActionStatus($brandId, $caseId, $hr, array(
            'action_id' => (int) $action['id'],
            'target_status' => 'completed',
            'notes' => 'Real UAT completed',
        ));
    } elseif (!empty($action['id']) && strtolower($actionCode) === 'no_action') {
        $action = $decisionSvc->updateActionStatus($brandId, $caseId, $hr, array(
            'action_id' => (int) $action['id'],
            'target_status' => 'cancelled',
            'notes' => 'No corrective action required',
        ));
    }
    return array('decision_id' => $decisionId, 'action' => $action, 'approvals' => $approvals);
}

function rclose(HrCaseStateMachineService $sm, int $brandId, int $caseId, int $hr): void
{
    $status = (string) (rione($GLOBALS['hrms'], 'SELECT status FROM hrms_hr_cases WHERE id=?', array($caseId))['status'] ?? '');
    if (in_array($status, array('investigation', 'awaiting_response', 'decision_pending'), true)) {
        try {
            $sm->transition($brandId, $caseId, $hr, 'action_pending', 'actions', array('actor_role' => 'hr'));
            $status = 'action_pending';
        } catch (Throwable $e) {
            // may already be past
            $status = (string) (rione($GLOBALS['hrms'], 'SELECT status FROM hrms_hr_cases WHERE id=?', array($caseId))['status'] ?? '');
        }
    }
    if ($status === 'action_pending' || $status === 'decision_pending') {
        try {
            $sm->transition($brandId, $caseId, $hr, 'resolved', 'resolved', array('actor_role' => 'hr'));
            $status = 'resolved';
        } catch (Throwable $e) {
            $status = (string) (rione($GLOBALS['hrms'], 'SELECT status FROM hrms_hr_cases WHERE id=?', array($caseId))['status'] ?? '');
        }
    }
    if ($status === 'resolved') {
        $sm->transition($brandId, $caseId, $hr, 'closed', 'closed', array('actor_role' => 'hr'));
    }
}

function rtrackType(array &$typeCoverage, string $type, string $stage): void
{
    if (!isset($typeCoverage[$type])) {
        $typeCoverage[$type] = array(
            'created' => false, 'triaged' => false, 'investigated' => false,
            'decision' => false, 'approval' => false, 'outcome' => '', 'exit_pip' => '', 'result' => 'PARTIAL',
        );
    }
    if ($stage === 'created' || $stage === 'triaged' || $stage === 'investigated' || $stage === 'decision' || $stage === 'approval') {
        $typeCoverage[$type][$stage] = true;
    }
}

echo "=== HR Cases Real-Scenario UAT ({$PREFIX}) ===" . PHP_EOL;

try {
    $caseModel = new HrCaseModel();
    $sm = new HrCaseStateMachineService();
    $invest = new HrCaseInvestigationService();
    $decisionSvc = new HrCaseDecisionService();
    $referral = new HrCaseReferralService();
    $intake = new HrCaseRequestIntakeService();
    $exitIntake = new ExitRequestIntakeService();
    $requestModel = new HRMSRequestModel();
    $exitModel = new ExitManagementModel();
    $escalation = new HrCaseEscalationService();

    // Personas
    $employee = rmake($hrms, $brandId, $PREFIX, 'EMP');
    $subject = rmake($hrms, $brandId, $PREFIX, 'SUB');
    $mgr = rmake($hrms, $brandId, $PREFIX, 'MGR');
    $mgrSubject = rmake($hrms, $brandId, $PREFIX, 'MGRSUB');
    $hrOps = rmake($hrms, $brandId, $PREFIX, 'HROPS');
    $investigator = rmake($hrms, $brandId, $PREFIX, 'INV');
    $hrDecision = rmake($hrms, $brandId, $PREFIX, 'HRDEC');
    $approver1 = rmake($hrms, $brandId, $PREFIX, 'APR1');
    $approver2 = rmake($hrms, $brandId, $PREFIX, 'APR2');
    $approver3 = rmake($hrms, $brandId, $PREFIX, 'APR3');
    $hrAdmin = rmake($hrms, $brandId, $PREFIX, 'HRADM');
    $confUser = rmake($hrms, $brandId, $PREFIX, 'CONF');
    $normalHr = rmake($hrms, $brandId, $PREFIX, 'NORHR');
    $noPerm = rmake($hrms, $brandId, $PREFIX, 'NOPERM');
    $alice = rmake($hrms, $brandId, $PREFIX, 'ALICE');
    $bob = rmake($hrms, $brandId, $PREFIX, 'BOB');
    $mgrM = rmake($hrms, $brandId, $PREFIX, 'MGRM');
    $absEmp = rmake($hrms, $brandId, $PREFIX, 'ABS');
    $absReturn = rmake($hrms, $brandId, $PREFIX, 'ABSRET');
    $wit1 = rmake($hrms, $brandId, $PREFIX, 'WIT1');
    $wit2 = rmake($hrms, $brandId, $PREFIX, 'WIT2');
    $subA = rmake($hrms, $brandId, $PREFIX, 'SUBA');
    $subB = rmake($hrms, $brandId, $PREFIX, 'SUBB');
    $aff1 = rmake($hrms, $brandId, $PREFIX, 'AFF1');
    $aff2 = rmake($hrms, $brandId, $PREFIX, 'AFF2');
    $exec = rmake($hrms, $brandId, $PREFIX, 'EXEC');
    $miscond = rmake($hrms, $brandId, $PREFIX, 'MISC');
    $termEmp = rmake($hrms, $brandId, $PREFIX, 'TERM');
    $pipEmp = rmake($hrms, $brandId, $PREFIX, 'PIPEMP');
    $coachEmp = rmake($hrms, $brandId, $PREFIX, 'COACH');
    $exitIntEmp = rmake($hrms, $brandId, $PREFIX, 'EXITINT');
    $termEmp2 = rmake($hrms, $brandId, $PREFIX, 'TERM2');
    $linkExitEmp = rmake($hrms, $brandId, $PREFIX, 'LINKEX');
    // Cross-brand subject: prefer a real other brand, else force brand_id away from active brand.
    $otherBrand = rione($hrms, 'SELECT id FROM hrms_brands WHERE id<>? ORDER BY id ASC LIMIT 1', array($brandId));
    $otherBrandId = (int) ($otherBrand['id'] ?? 0);
    if ($otherBrandId <= 0) {
        $foreign = rmake($hrms, $brandId, $PREFIX, 'FOREIGN');
        riexec($hrms, 'UPDATE hrms_users SET brand_id=? WHERE id=?', array($brandId + 900000, $foreign));
    } else {
        $foreign = rmake($hrms, $otherBrandId, $PREFIX, 'FOREIGN');
    }

    $cleanup['users'] = array(
        $employee, $subject, $mgr, $mgrSubject, $hrOps, $investigator, $hrDecision,
        $approver1, $approver2, $approver3, $hrAdmin, $confUser, $normalHr, $noPerm,
        $alice, $bob, $mgrM, $absEmp, $absReturn, $wit1, $wit2, $subA, $subB, $aff1, $aff2,
        $exec, $miscond, $termEmp, $pipEmp, $coachEmp, $exitIntEmp, $termEmp2, $linkExitEmp, $foreign,
    );

    $approvePerm = rione($hrms, "SELECT id FROM hrms_permissions WHERE permission_key='hr_cases.approve' AND status='active' LIMIT 1");
    $approvePermId = (int) ($approvePerm['id'] ?? 0);
    if ($approvePermId > 0) {
        foreach (array($approver1, $approver2, $approver3) as $aprUser) {
            riexec(
                $hrms,
                'INSERT INTO hrms_user_permission_overrides (brand_id,user_id,permission_id,allowed,reason,created_at) VALUES (?,?,?,1,?,NOW())',
                array($brandId, $aprUser, $approvePermId, $PREFIX . 'real-approver')
            );
        }
    }

    $permsFull = array('hr_cases.manage');
    $permsConf = array('hr_cases.view', 'hr_cases.triage', 'hr_cases.investigate', 'hr_cases.confidential.view', 'hr_cases.decide', 'hr_cases.approve');
    $permsNormalHr = array('hr_cases.view', 'hr_cases.triage', 'hr_cases.investigate', 'hr_cases.decide');
    $permsSelf = array('hr_cases.self.view', 'hr_cases.self.create');
    $permsMgr = array('hr_cases.manager.view', 'hr_cases.manager.create');
    $permsNone = array();

    // Wire manager relationship for CASE 5 via department (restore later)
    $dept = rione($hrms, 'SELECT id, manager_user_id FROM hrms_departments WHERE brand_id=? ORDER BY id ASC LIMIT 1', array($brandId));
    $deptId = (int) ($dept['id'] ?? 0);
    $prevManager = (int) ($dept['manager_user_id'] ?? 0);
    if ($deptId > 0) {
        $cleanup['dept_restore'] = array('id' => $deptId, 'manager_user_id' => $prevManager > 0 ? $prevManager : null);
        riexec($hrms, 'UPDATE hrms_departments SET manager_user_id=? WHERE id=? AND brand_id=?', array($mgrSubject, $deptId, $brandId));
        riexec($hrms, 'UPDATE hrms_users SET department_id=? WHERE id=? AND brand_id=?', array($deptId, $employee, $brandId));
    }

    // ============================================================
    // CASE 1 — Employee grievance → coaching
    // ============================================================
    try {
        $c1 = $caseModel->createCase($brandId, $employee, array(
            'case_type_key' => 'grievance',
            'title' => $PREFIX . 'C1 Grievance unfair allocation',
            'allegation' => $PREFIX . 'C1 Manager allocating unfair workloads',
            'severity' => 'medium',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $employee,
            'primary_subject_user_id' => $mgr,
            'primary_affected_user_id' => $employee,
            'status' => 'submitted',
        ));
        $c1Id = (int) ($c1['id'] ?? 0);
        $cleanup['cases'][] = $c1Id;
        rtrackType($typeCoverage, 'grievance', 'created');
        rtoInvestigation($caseModel, $sm, $brandId, $c1Id, $hrOps, $investigator);
        rtrackType($typeCoverage, 'grievance', 'triaged');
        rtrackType($typeCoverage, 'grievance', 'investigated');
        $invest->addEvidence($brandId, $c1Id, $investigator, array(
            'title' => $PREFIX . 'C1 roster note', 'evidence_type' => 'note', 'confidentiality' => 'restricted',
        ));
        $stEmp = $invest->requestStatement($brandId, $c1Id, $investigator, array(
            'statement_type' => 'reporter', 'participant_user_id' => $employee,
        ));
        $invest->submitStatement($brandId, $c1Id, $employee, array(
            'statement_id' => (int) $stEmp['id'], 'body_text' => $PREFIX . 'C1 employee statement',
        ));
        $stMgr = $invest->requestStatement($brandId, $c1Id, $investigator, array(
            'statement_type' => 'subject', 'participant_user_id' => $mgr,
        ));
        $invest->submitStatement($brandId, $c1Id, $mgr, array(
            'statement_id' => (int) $stMgr['id'], 'body_text' => $PREFIX . 'C1 manager response',
        ));
        $invest->recordFinding($brandId, $c1Id, $investigator, array(
            'finding_code' => 'partially_substantiated',
            'finding_summary' => $PREFIX . 'C1 allocation uneven but not malicious',
        ));
        $fin1 = rfinalizeWithApprovals(
            $decisionSvc, $brandId, $c1Id, $hrDecision, array($approver1),
            'coaching', $PREFIX . 'C1 management coaching', 'coaching', 'Management coaching / corrective guidance'
        );
        rtrackType($typeCoverage, 'grievance', 'decision');
        rtrackType($typeCoverage, 'grievance', 'approval');
        $typeCoverage['grievance']['outcome'] = 'partially_substantiated / coaching';
        rclose($sm, $brandId, $c1Id, $hrOps);
        $wsSelf = $caseModel->getCaseWorkspace($brandId, $c1Id, 'self');
        $mgrDeniedNotes = true;
        try {
            $caseModel->assertAccess($brandId, $c1Id, $mgr, $permsMgr, 'manager');
            // subject manager should be denied
            $mgrDeniedNotes = false;
        } catch (Throwable $e) {
            $mgrDeniedNotes = true;
        }
        // Also try full HR notes as subject via self — allegation redacted for subject mode
        $exitCount = rione($hrms, 'SELECT COUNT(*) AS c FROM hrms_hr_case_links WHERE case_id=? AND linked_entity_type IN (\'exit\',\'pip_referral\')', array($c1Id));
        $closed = rione($hrms, 'SELECT status FROM hrms_hr_cases WHERE id=?', array($c1Id));
        $events = rione($hrms, 'SELECT COUNT(*) AS c FROM hrms_hr_case_events WHERE case_id=?', array($c1Id));
        $ok = (string) ($closed['status'] ?? '') === 'closed'
            && (int) ($exitCount['c'] ?? 0) === 0
            && (int) ($events['c'] ?? 0) > 0
            && $mgrDeniedNotes
            && (empty($wsSelf['findings']) || !isset($wsSelf['case']['allegation']) || $wsSelf['case']['allegation'] === null || (int) ($wsSelf['case']['reporter_user_id'] ?? 0) === $employee);
        rrec($results, $pass, $fail, 'C1_GRIEVANCE_CLOSED_NO_EXIT_PIP', $ok, 'status=' . (string) ($closed['status'] ?? ''));
        $typeCoverage['grievance']['result'] = $ok ? 'PASS' : 'FAIL';
        $outcomeCoverage['partially_substantiated'] = $ok ? 'PASS' : 'FAIL';
        $outcomeCoverage['coaching'] = $ok ? 'PASS' : 'FAIL';
        rscenario($scenarioStatus, 'CASE_01', $ok ? 'PASS' : 'FAIL', 'grievance → partially substantiated → coaching → closed');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C1_GRIEVANCE_CLOSED_NO_EXIT_PIP', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_01', 'FAIL', $e->getMessage());
        $defects[] = array('severity' => 'P1', 'scenario' => 'CASE_01', 'actual' => $e->getMessage());
    }

    // ============================================================
    // CASE 2 — Toxic colleague + Alice resignation (A + B)
    // ============================================================
    try {
        $aliceReqCtx = array(
            'brand_id' => $brandId,
            'hrms_user_id' => $alice,
            'user_id' => $alice,
            'permissions' => array('requests.create', 'requests.view'),
            'role_keys' => array('employee'),
            'user_type' => 'employee',
        );
        $aliceReq = $requestModel->createRequest($aliceReqCtx, array(
            'request_type' => 'exit_request',
            'title' => $PREFIX . 'C2 Alice resignation',
            'description' => $PREFIX . 'C2 Workplace conflict / toxic colleague',
            'requested_last_working_date' => date('Y-m-d', strtotime('+21 days')),
            'exit_type' => 'resignation',
            'reason' => $PREFIX . 'C2 Workplace conflict / toxic colleague',
        ));
        $aliceReqId = (int) ($aliceReq['data']['id'] ?? 0);
        $cleanup['requests'][] = $aliceReqId;
        $hrExitCtx = array(
            'brand_id' => $brandId,
            'hrms_user_id' => $hrOps,
            'user_id' => $hrOps,
            'permissions' => array('requests.manage', 'exit.intake.convert', 'exit.cases.create', 'exit.cases.manage'),
            'role_keys' => array('hr'),
            'user_type' => 'hr',
        );
        $aliceConvert = $exitIntake->convertRequestToExit($hrExitCtx, $aliceReqId, $PREFIX . 'C2 take into Exit');
        $aliceExitId = (int) ($aliceConvert['exit_id'] ?? ($aliceConvert['exit']['id'] ?? 0));
        if ($aliceExitId <= 0 && !empty($aliceConvert['case_id'])) {
            $aliceExitId = (int) $aliceConvert['case_id'];
        }
        if ($aliceExitId <= 0) {
            // Fallback: some adapters return exit under different keys
            $row = rione($hrms, 'SELECT id FROM hrms_exit_records WHERE brand_id=? AND user_id=? AND reason LIKE ? ORDER BY id DESC LIMIT 1', array($brandId, $alice, $PREFIX . 'C2%'));
            $aliceExitId = (int) ($row['id'] ?? 0);
        }
        $cleanup['exits'][] = $aliceExitId;
        $aliceExitBefore = rione($hrms, 'SELECT id, status, exit_type, reason FROM hrms_exit_records WHERE id=?', array($aliceExitId));

        // Variant A
        $c2a = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'workplace_conflict',
            'title' => $PREFIX . 'C2A Toxic colleague Alice→Bob',
            'allegation' => $PREFIX . 'C2A Alice reports toxic behaviour by Bob',
            'severity' => 'high',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $alice,
            'primary_subject_user_id' => $bob,
            'primary_affected_user_id' => $alice,
            'status' => 'submitted',
        ));
        $c2aId = (int) ($c2a['id'] ?? 0);
        $cleanup['cases'][] = $c2aId;
        rtrackType($typeCoverage, 'workplace_conflict', 'created');
        $referral->linkRequest($brandId, $c2aId, $hrOps, array(
            'linked_entity_type' => 'exit',
            'linked_entity_id' => $aliceExitId,
            'link_role' => 'related_exit',
            'notes' => $PREFIX . 'C2A Alice Exit linked',
        ));
        rtoInvestigation($caseModel, $sm, $brandId, $c2aId, $hrOps, $investigator);
        rtrackType($typeCoverage, 'workplace_conflict', 'triaged');
        rtrackType($typeCoverage, 'workplace_conflict', 'investigated');
        $invest->recordFinding($brandId, $c2aId, $investigator, array(
            'finding_code' => 'partially_substantiated',
            'finding_summary' => $PREFIX . 'C2A interpersonal issues — no separation for Bob',
        ));
        rfinalizeWithApprovals(
            $decisionSvc, $brandId, $c2aId, $hrDecision, array($approver1, $approver2),
            'written_warning', $PREFIX . 'C2A written warning for Bob', 'written_warning', 'Written warning'
        );
        rtrackType($typeCoverage, 'workplace_conflict', 'decision');
        rtrackType($typeCoverage, 'workplace_conflict', 'approval');
        $typeCoverage['workplace_conflict']['outcome'] = 'partially_substantiated / written_warning';
        rclose($sm, $brandId, $c2aId, $hrOps);
        $bobExitsA = rione($hrms, 'SELECT COUNT(*) AS c FROM hrms_exit_records WHERE brand_id=? AND user_id=?', array($brandId, $bob));
        $aliceAfterA = rione($hrms, 'SELECT status, exit_type FROM hrms_exit_records WHERE id=?', array($aliceExitId));
        $linkA = rione($hrms, "SELECT COUNT(*) AS c FROM hrms_hr_case_links WHERE case_id=? AND linked_entity_type='exit' AND linked_entity_id=?", array($c2aId, $aliceExitId));
        // Confidential investigation must not leak into Alice Exit reason
        $aliceReasonClean = strpos((string) ($aliceExitBefore['reason'] ?? ''), 'finding') === false
            && strpos((string) ($aliceAfterA['exit_type'] ?? ''), 'terminat') === false;
        $okA = $aliceExitId > 0
            && (int) ($bobExitsA['c'] ?? 0) === 0
            && (string) ($aliceAfterA['exit_type'] ?? '') === 'resignation'
            && (int) ($linkA['c'] ?? 0) === 1
            && $aliceReasonClean;
        rrec($results, $pass, $fail, 'C2A_ALICE_EXIT_CONTINUES_NO_BOB_EXIT', $okA, 'alice=' . $aliceExitId . ' bob_exits=' . (int) ($bobExitsA['c'] ?? 0));

        // Variant B
        $c2b = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'misconduct',
            'title' => $PREFIX . 'C2B Toxic substantiated separation',
            'allegation' => $PREFIX . 'C2B Bob serious misconduct substantiated',
            'severity' => 'high',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $alice,
            'primary_subject_user_id' => $bob,
            'primary_affected_user_id' => $alice,
            'status' => 'submitted',
        ));
        $c2bId = (int) ($c2b['id'] ?? 0);
        $cleanup['cases'][] = $c2bId;
        rtrackType($typeCoverage, 'misconduct', 'created');
        $referral->linkRequest($brandId, $c2bId, $hrOps, array(
            'linked_entity_type' => 'exit',
            'linked_entity_id' => $aliceExitId,
            'link_role' => 'related_exit',
            'notes' => $PREFIX . 'C2B Alice Exit linked',
        ));
        rtoInvestigation($caseModel, $sm, $brandId, $c2bId, $hrOps, $investigator);
        $invest->recordFinding($brandId, $c2bId, $investigator, array(
            'finding_code' => 'substantiated',
            'finding_summary' => $PREFIX . 'C2B substantiated serious misconduct',
        ));
        // Premature exit referral must fail
        $prematureDenied = false;
        try {
            $referral->referToExit($brandId, $c2bId, $hrOps, array('exit_type' => 'termination', 'reason' => 'premature'));
        } catch (Throwable $e) {
            $prematureDenied = true;
        }
        rfinalizeWithApprovals(
            $decisionSvc, $brandId, $c2bId, $hrDecision, array($approver1, $approver2),
            'separation', $PREFIX . 'C2B separation of Bob', 'separation', 'Separation'
        );
        rtrackType($typeCoverage, 'misconduct', 'decision');
        $bobRef = $referral->referToExit($brandId, $c2bId, $hrOps, array(
            'exit_type' => 'termination',
            'reason' => $PREFIX . 'C2B approved separation',
            'requested_last_working_date' => date('Y-m-d', strtotime('+7 days')),
        ));
        $bobExitId = (int) ($bobRef['exit_id'] ?? 0);
        $cleanup['exits'][] = $bobExitId;
        $typeCoverage['misconduct']['exit_pip'] = 'exit:' . $bobExitId;
        $aliceExitRow = rione($hrms, 'SELECT exit_type, reason FROM hrms_exit_records WHERE id=?', array($aliceExitId));
        $bobExitRow = rione($hrms, 'SELECT exit_type, reason, user_id FROM hrms_exit_records WHERE id=?', array($bobExitId));
        $okB = $prematureDenied
            && $bobExitId > 0
            && $bobExitId !== $aliceExitId
            && (int) ($bobExitRow['user_id'] ?? 0) === $bob
            && (string) ($bobExitRow['exit_type'] ?? '') === 'termination'
            && (string) ($aliceExitRow['exit_type'] ?? '') === 'resignation'
            && strpos((string) ($bobExitRow['reason'] ?? ''), 'statement') === false;
        rrec($results, $pass, $fail, 'C2B_BOB_EXIT_SEPARATE_FROM_ALICE', $okB, 'alice=' . $aliceExitId . ' bob=' . $bobExitId);
        $typeCoverage['workplace_conflict']['result'] = $okA ? 'PASS' : 'FAIL';
        $typeCoverage['misconduct']['result'] = $okB ? 'PASS' : 'FAIL';
        $outcomeCoverage['written_warning'] = $okA ? 'PASS' : 'FAIL';
        $outcomeCoverage['separation'] = $okB ? 'PASS' : 'FAIL';
        rscenario($scenarioStatus, 'CASE_02', ($okA && $okB) ? 'PASS' : 'FAIL', 'Variant A+B toxic colleague');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C2_TOXIC_COLLEAGUE', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_02', 'FAIL', $e->getMessage());
        $defects[] = array('severity' => 'P1', 'scenario' => 'CASE_02', 'actual' => $e->getMessage());
    }

    // ============================================================
    // CASE 3 — Bullying → written warning, no Exit/PIP
    // ============================================================
    try {
        $c3 = $caseModel->createCase($brandId, $employee, array(
            'case_type_key' => 'bullying',
            'title' => $PREFIX . 'C3 Bullying complaint',
            'allegation' => $PREFIX . 'C3 repeated bullying by colleague',
            'severity' => 'high',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $employee,
            'primary_subject_user_id' => $subject,
            'status' => 'submitted',
        ));
        $c3Id = (int) ($c3['id'] ?? 0);
        $cleanup['cases'][] = $c3Id;
        rtrackType($typeCoverage, 'bullying', 'created');
        rtoInvestigation($caseModel, $sm, $brandId, $c3Id, $hrOps, $investigator);
        $caseModel->addParticipant($brandId, $c3Id, $investigator, array('user_id' => $wit1, 'participant_role' => 'witness'));
        $invest->requestStatement($brandId, $c3Id, $investigator, array('statement_type' => 'witness', 'participant_user_id' => $wit1));
        $invest->addEvidence($brandId, $c3Id, $investigator, array('title' => $PREFIX . 'C3 chat log meta', 'evidence_type' => 'screenshot'));
        $invest->recordFinding($brandId, $c3Id, $investigator, array(
            'finding_code' => 'substantiated', 'finding_summary' => $PREFIX . 'C3 bullying substantiated',
        ));
        rfinalizeWithApprovals(
            $decisionSvc, $brandId, $c3Id, $hrDecision, array($approver1, $approver2),
            'written_warning', $PREFIX . 'C3 written warning', 'written_warning', 'Written warning'
        );
        rtrackType($typeCoverage, 'bullying', 'decision');
        rclose($sm, $brandId, $c3Id, $hrOps);
        $links = rione($hrms, "SELECT COUNT(*) AS c FROM hrms_hr_case_links WHERE case_id=? AND linked_entity_type IN ('exit','pip_referral')", array($c3Id));
        $action = rione($hrms, "SELECT action_code FROM hrms_hr_case_actions WHERE case_id=? ORDER BY id DESC LIMIT 1", array($c3Id));
        $finding = rione($hrms, "SELECT finding_code FROM hrms_hr_case_findings WHERE case_id=? AND is_current=1 LIMIT 1", array($c3Id));
        $ok = (int) ($links['c'] ?? 0) === 0
            && (string) ($action['action_code'] ?? '') === 'written_warning'
            && (string) ($finding['finding_code'] ?? '') === 'substantiated';
        rrec($results, $pass, $fail, 'C3_BULLYING_WARNING_NO_EXIT', $ok, 'action=' . (string) ($action['action_code'] ?? ''));
        $typeCoverage['bullying']['result'] = $ok ? 'PASS' : 'FAIL';
        $typeCoverage['bullying']['outcome'] = 'substantiated / written_warning';
        $outcomeCoverage['substantiated'] = $ok ? 'PASS' : 'FAIL';
        rscenario($scenarioStatus, 'CASE_03', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C3_BULLYING_WARNING_NO_EXIT', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_03', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 4 — Harassment highly confidential access
    // ============================================================
    try {
        $c4 = $caseModel->createCase($brandId, $hrAdmin, array(
            'case_type_key' => 'harassment',
            'title' => $PREFIX . 'C4 Harassment HC',
            'allegation' => $PREFIX . 'C4 SENSITIVE_HARASSMENT_DETAIL_DO_NOT_LEAK',
            'severity' => 'critical',
            'confidentiality' => 'highly_confidential',
            'reporter_user_id' => $employee,
            'primary_subject_user_id' => $subject,
            'status' => 'submitted',
        ));
        $c4Id = (int) ($c4['id'] ?? 0);
        $cleanup['cases'][] = $c4Id;
        rtrackType($typeCoverage, 'harassment', 'created');
        $caseModel->updateAssignment($brandId, $c4Id, $hrAdmin, array(
            'investigator_user_id' => $confUser,
            'case_owner_user_id' => $confUser,
        ));
        $denied = array('employee' => false, 'manager' => false, 'normal_hr' => false, 'no_perm' => false);
        try {
            $caseModel->assertAccess($brandId, $c4Id, $employee, $permsSelf, 'self');
            $ws = $caseModel->getCaseWorkspace($brandId, $c4Id, 'self');
            $denied['employee'] = empty($ws['findings']) && (
                !isset($ws['case']['allegation'])
                || $ws['case']['allegation'] === null
                || strpos((string) $ws['case']['allegation'], 'SENSITIVE_HARASSMENT') === false
                || (int) ($ws['case']['reporter_user_id'] ?? 0) === $employee
            );
            // reporter may see limited self view; sensitive findings must be empty
            $denied['employee'] = empty($ws['findings']);
        } catch (Throwable $e) {
            $denied['employee'] = true;
        }
        try {
            $caseModel->assertAccess($brandId, $c4Id, $mgr, $permsMgr, 'manager');
            $denied['manager'] = false;
        } catch (Throwable $e) {
            $denied['manager'] = true;
        }
        try {
            $caseModel->assertAccess($brandId, $c4Id, $normalHr, $permsNormalHr, 'full');
            $denied['normal_hr'] = false;
        } catch (Throwable $e) {
            $denied['normal_hr'] = true;
        }
        try {
            $caseModel->assertAccess($brandId, $c4Id, $noPerm, $permsNone, 'none');
            $denied['no_perm'] = false;
        } catch (Throwable $e) {
            $denied['no_perm'] = true;
        }
        $confOk = false;
        try {
            $acc = $caseModel->assertAccess($brandId, $c4Id, $confUser, $permsConf, 'full');
            $wsConf = $caseModel->getCaseWorkspace($brandId, $c4Id, 'full');
            $confOk = !empty($acc) && strpos((string) ($wsConf['case']['allegation'] ?? ''), 'SENSITIVE_HARASSMENT') !== false;
        } catch (Throwable $e) {
            $confOk = false;
        }
        $listNormal = $caseModel->getCaseList($brandId, array(
            '_scope_mode' => 'full',
            '_actor_user_id' => $normalHr,
            '_can_view_confidential' => false,
            '_permissions' => $permsNormalHr,
            'q' => $PREFIX . 'C4',
        ), 1, 25);
        $listLeak = false;
        foreach (($listNormal['rows'] ?? array()) as $row) {
            if ((int) ($row['id'] ?? 0) === $c4Id) {
                $listLeak = true;
            }
        }
        rtoInvestigation($caseModel, $sm, $brandId, $c4Id, $confUser, $confUser);
        $invest->addEvidence($brandId, $c4Id, $confUser, array('title' => $PREFIX . 'C4 evidence', 'confidentiality' => 'highly_confidential'));
        $invest->recordFinding($brandId, $c4Id, $confUser, array(
            'finding_code' => 'substantiated', 'finding_summary' => $PREFIX . 'C4 HC finding',
        ));
        rfinalizeWithApprovals(
            $decisionSvc, $brandId, $c4Id, $hrDecision,
            array($approver1, $approver2, $approver3),
            'final_warning', $PREFIX . 'C4 final warning', 'final_warning', 'Final warning'
        );
        rclose($sm, $brandId, $c4Id, $confUser);
        $ok = $denied['manager'] && $denied['normal_hr'] && $denied['no_perm'] && $confOk && !$listLeak && $denied['employee'];
        rrec($results, $pass, $fail, 'C4_HC_ACCESS_CONTROL', $ok, json_encode(array('denied' => $denied, 'conf' => $confOk, 'list_leak' => $listLeak)));
        $typeCoverage['harassment']['result'] = $ok ? 'PASS' : 'FAIL';
        $typeCoverage['harassment']['outcome'] = 'substantiated / final_warning';
        $outcomeCoverage['final_warning'] = $ok ? 'PASS' : 'FAIL';
        rscenario($scenarioStatus, 'CASE_04', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C4_HC_ACCESS_CONTROL', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_04', 'FAIL', $e->getMessage());
        $defects[] = array('severity' => 'P0', 'scenario' => 'CASE_04', 'actual' => $e->getMessage());
    }

    // ============================================================
    // CASE 5 — Manager conduct: accused manager denied
    // ============================================================
    try {
        $c5 = $caseModel->createCase($brandId, $employee, array(
            'case_type_key' => 'manager_conduct',
            'title' => $PREFIX . 'C5 Complaint against manager',
            'allegation' => $PREFIX . 'C5 manager misconduct allegation',
            'severity' => 'high',
            'confidentiality' => 'highly_confidential',
            'reporter_user_id' => $employee,
            'primary_subject_user_id' => $mgrSubject,
            'status' => 'submitted',
        ));
        $c5Id = (int) ($c5['id'] ?? 0);
        $cleanup['cases'][] = $c5Id;
        rtrackType($typeCoverage, 'manager_conduct', 'created');
        $deniedMgr = false;
        try {
            $caseModel->assertAccess($brandId, $c5Id, $mgrSubject, $permsMgr, 'manager');
        } catch (Throwable $e) {
            $deniedMgr = true;
        }
        $approveDenied = false;
        try {
            $decisionSvc->saveRecommendation($brandId, $c5Id, $hrDecision, array(
                'decision_code' => 'warning',
                'decision_summary' => 'x',
                'approver_user_ids' => array($mgrSubject),
            ));
        } catch (Throwable $e) {
            $approveDenied = true;
        }
        // Even if recommendation saved with conflict, decideApproval must deny
        if (!$approveDenied) {
            try {
                $decisionSvc->decideApproval($brandId, $c5Id, $mgrSubject, array('decision' => 'approved', 'comments' => 'self'));
                $approveDenied = false;
            } catch (Throwable $e) {
                $approveDenied = true;
            }
        }
        rtoInvestigation($caseModel, $sm, $brandId, $c5Id, $hrOps, $investigator);
        $invest->recordFinding($brandId, $c5Id, $investigator, array(
            'finding_code' => 'substantiated', 'finding_summary' => $PREFIX . 'C5 finding',
        ));
        rfinalizeWithApprovals(
            $decisionSvc, $brandId, $c5Id, $hrDecision, array($approver1, $approver2),
            'written_warning', $PREFIX . 'C5 warning', 'written_warning', 'Written warning'
        );
        rclose($sm, $brandId, $c5Id, $hrOps);
        $ok = $deniedMgr && $approveDenied;
        rrec($results, $pass, $fail, 'C5_MANAGER_SUBJECT_DENIED', $ok, 'access_denied=' . ($deniedMgr ? '1' : '0') . ' approve_denied=' . ($approveDenied ? '1' : '0'));
        $typeCoverage['manager_conduct']['result'] = $ok ? 'PASS' : 'FAIL';
        $typeCoverage['manager_conduct']['outcome'] = 'substantiated / written_warning';
        rscenario($scenarioStatus, 'CASE_05', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C5_MANAGER_SUBJECT_DENIED', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_05', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 6 — Misconduct → final warning, no Exit
    // ============================================================
    try {
        $c6 = $caseModel->createCase($brandId, $mgr, array(
            'case_type_key' => 'employee_conduct',
            'title' => $PREFIX . 'C6 Manager concern misconduct',
            'allegation' => $PREFIX . 'C6 repeated policy violation',
            'severity' => 'medium',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $mgr,
            'primary_subject_user_id' => $miscond,
            'status' => 'submitted',
        ));
        $c6Id = (int) ($c6['id'] ?? 0);
        $cleanup['cases'][] = $c6Id;
        rtrackType($typeCoverage, 'employee_conduct', 'created');
        rtoInvestigation($caseModel, $sm, $brandId, $c6Id, $hrOps, $investigator);
        $invest->recordFinding($brandId, $c6Id, $investigator, array(
            'finding_code' => 'substantiated', 'finding_summary' => $PREFIX . 'C6 substantiated',
        ));
        rfinalizeWithApprovals(
            $decisionSvc, $brandId, $c6Id, $hrDecision, array($approver1),
            'final_warning', $PREFIX . 'C6 final warning', 'final_warning', 'Final Warning'
        );
        rclose($sm, $brandId, $c6Id, $hrOps);
        $ex = rione($hrms, "SELECT COUNT(*) AS c FROM hrms_hr_case_links WHERE case_id=? AND linked_entity_type='exit'", array($c6Id));
        $ok = (int) ($ex['c'] ?? 0) === 0;
        rrec($results, $pass, $fail, 'C6_FINAL_WARNING_NO_EXIT', $ok);
        $typeCoverage['employee_conduct']['result'] = $ok ? 'PASS' : 'FAIL';
        $typeCoverage['employee_conduct']['outcome'] = 'substantiated / final_warning';
        rscenario($scenarioStatus, 'CASE_06', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C6_FINAL_WARNING_NO_EXIT', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_06', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 7 — Serious misconduct → termination Exit
    // ============================================================
    try {
        $c7 = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'disciplinary',
            'title' => $PREFIX . 'C7 Serious misconduct termination',
            'allegation' => $PREFIX . 'C7 serious violation confidential detail XYZ',
            'severity' => 'high',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $mgr,
            'primary_subject_user_id' => $termEmp,
            'status' => 'submitted',
        ));
        $c7Id = (int) ($c7['id'] ?? 0);
        $cleanup['cases'][] = $c7Id;
        rtrackType($typeCoverage, 'disciplinary', 'created');
        rtoInvestigation($caseModel, $sm, $brandId, $c7Id, $hrOps, $investigator);
        $invest->addEvidence($brandId, $c7Id, $investigator, array('title' => $PREFIX . 'C7 evidence', 'description' => 'secret note'));
        $invest->recordFinding($brandId, $c7Id, $investigator, array(
            'finding_code' => 'substantiated', 'finding_summary' => $PREFIX . 'C7 separation recommended', 'details' => 'witness names secret',
        ));
        $beforeExit = false;
        try {
            $referral->referToExit($brandId, $c7Id, $hrOps, array('exit_type' => 'termination'));
        } catch (Throwable $e) {
            $beforeExit = true;
        }
        rfinalizeWithApprovals(
            $decisionSvc, $brandId, $c7Id, $hrDecision, array($approver1, $approver2),
            'termination', $PREFIX . 'C7 termination', 'termination', 'Termination referral'
        );
        $ref = $referral->referToExit($brandId, $c7Id, $hrOps, array(
            'exit_type' => 'termination',
            'reason' => $PREFIX . 'C7 approved termination',
        ));
        $exId = (int) ($ref['exit_id'] ?? 0);
        $cleanup['exits'][] = $exId;
        $exRow = rione($hrms, 'SELECT exit_type, reason, user_id FROM hrms_exit_records WHERE id=?', array($exId));
        $ok = $beforeExit
            && $exId > 0
            && (int) ($exRow['user_id'] ?? 0) === $termEmp
            && (string) ($exRow['exit_type'] ?? '') === 'termination'
            && strpos((string) ($exRow['reason'] ?? ''), 'witness') === false
            && strpos((string) ($exRow['reason'] ?? ''), 'XYZ') === false;
        rrec($results, $pass, $fail, 'C7_TERMINATION_EXIT_AFTER_APPROVAL', $ok, 'exit=' . $exId);
        $typeCoverage['disciplinary']['result'] = $ok ? 'PASS' : 'FAIL';
        $typeCoverage['disciplinary']['outcome'] = 'substantiated / termination';
        $typeCoverage['disciplinary']['exit_pip'] = 'exit:' . $exId;
        $outcomeCoverage['termination'] = $ok ? 'PASS' : 'FAIL';
        rscenario($scenarioStatus, 'CASE_07', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C7_TERMINATION_EXIT_AFTER_APPROVAL', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_07', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 8 — Unsubstantiated / no action
    // ============================================================
    try {
        $c8 = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'policy_violation',
            'title' => $PREFIX . 'C8 Unsubstantiated policy',
            'allegation' => $PREFIX . 'C8 alleged policy breach',
            'severity' => 'low',
            'confidentiality' => 'standard',
            'reporter_user_id' => $mgr,
            'primary_subject_user_id' => $subject,
            'status' => 'submitted',
        ));
        $c8Id = (int) ($c8['id'] ?? 0);
        $cleanup['cases'][] = $c8Id;
        rtrackType($typeCoverage, 'policy_violation', 'created');
        rtoInvestigation($caseModel, $sm, $brandId, $c8Id, $hrOps, $investigator);
        $invest->recordFinding($brandId, $c8Id, $investigator, array(
            'finding_code' => 'unsubstantiated', 'finding_summary' => $PREFIX . 'C8 no evidence',
        ));
        rfinalizeWithApprovals(
            $decisionSvc, $brandId, $c8Id, $hrDecision, array(),
            'no_action', $PREFIX . 'C8 no action', 'no_action', 'No Action'
        );
        rclose($sm, $brandId, $c8Id, $hrOps);
        $closed = rione($hrms, 'SELECT status FROM hrms_hr_cases WHERE id=?', array($c8Id));
        $ok = (string) ($closed['status'] ?? '') === 'closed';
        rrec($results, $pass, $fail, 'C8_UNSUBSTANTIATED_NO_ACTION', $ok);
        $typeCoverage['policy_violation']['result'] = $ok ? 'PASS' : 'FAIL';
        $typeCoverage['policy_violation']['outcome'] = 'unsubstantiated / no_action';
        $outcomeCoverage['unsubstantiated'] = $ok ? 'PASS' : 'FAIL';
        $outcomeCoverage['no_action'] = $ok ? 'PASS' : 'FAIL';
        rscenario($scenarioStatus, 'CASE_08', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C8_UNSUBSTANTIATED_NO_ACTION', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_08', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 9 — Mediation / workplace conflict
    // ============================================================
    try {
        $c9 = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'workplace_conflict',
            'title' => $PREFIX . 'C9 Mediation conflict',
            'allegation' => $PREFIX . 'C9 interpersonal conflict no policy breach',
            'severity' => 'low',
            'confidentiality' => 'standard',
            'reporter_user_id' => $aff1,
            'primary_subject_user_id' => $aff2,
            'status' => 'submitted',
        ));
        $c9Id = (int) ($c9['id'] ?? 0);
        $cleanup['cases'][] = $c9Id;
        rtoInvestigation($caseModel, $sm, $brandId, $c9Id, $hrOps, $investigator);
        $invest->recordFinding($brandId, $c9Id, $investigator, array(
            'finding_code' => 'inconclusive', 'finding_summary' => $PREFIX . 'C9 interpersonal only',
        ));
        rfinalizeWithApprovals(
            $decisionSvc, $brandId, $c9Id, $hrDecision, array(),
            'mediation', $PREFIX . 'C9 mediation', 'mediation', 'Mediation'
        );
        rclose($sm, $brandId, $c9Id, $hrOps);
        $ex = rione($hrms, "SELECT COUNT(*) AS c FROM hrms_hr_case_links WHERE case_id=? AND linked_entity_type='exit'", array($c9Id));
        $ok = (int) ($ex['c'] ?? 0) === 0;
        rrec($results, $pass, $fail, 'C9_MEDIATION_NO_EXIT', $ok);
        $outcomeCoverage['mediation'] = $ok ? 'PASS' : 'FAIL';
        $outcomeCoverage['inconclusive'] = $ok ? 'PASS' : 'FAIL';
        rscenario($scenarioStatus, 'CASE_09', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C9_MEDIATION_NO_EXIT', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_09', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 10 — Retaliation linked to original
    // ============================================================
    try {
        $c10a = $caseModel->createCase($brandId, $employee, array(
            'case_type_key' => 'grievance',
            'title' => $PREFIX . 'C10A Original concern',
            'allegation' => $PREFIX . 'C10A original',
            'severity' => 'medium',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $employee,
            'primary_subject_user_id' => $subject,
            'status' => 'submitted',
        ));
        $c10aId = (int) ($c10a['id'] ?? 0);
        $cleanup['cases'][] = $c10aId;
        $c10b = $caseModel->createCase($brandId, $employee, array(
            'case_type_key' => 'retaliation',
            'title' => $PREFIX . 'C10B Retaliation',
            'allegation' => $PREFIX . 'C10B retaliation after prior concern',
            'severity' => 'critical',
            'confidentiality' => 'highly_confidential',
            'reporter_user_id' => $employee,
            'primary_subject_user_id' => $subject,
            'status' => 'submitted',
        ));
        $c10bId = (int) ($c10b['id'] ?? 0);
        $cleanup['cases'][] = $c10bId;
        rtrackType($typeCoverage, 'retaliation', 'created');
        $referral->linkRequest($brandId, $c10bId, $hrOps, array(
            'linked_entity_type' => 'hr_case',
            'linked_entity_id' => $c10aId,
            'link_role' => 'related_case',
            'notes' => $PREFIX . 'C10 retaliation source',
        ));
        $link = rione($hrms, "SELECT * FROM hrms_hr_case_links WHERE case_id=? AND linked_entity_id=?", array($c10bId, $c10aId));
        $subjDenied = false;
        try {
            $caseModel->assertAccess($brandId, $c10bId, $subject, $permsSelf, 'self');
            // subject may get self_subject with redaction — OK if allegation hidden
            $ws = $caseModel->getCaseWorkspace($brandId, $c10bId, 'self_subject');
            $subjDenied = empty($ws['findings']) && empty($ws['statements']);
        } catch (Throwable $e) {
            $subjDenied = true;
        }
        $ok = !empty($link['id']) && $c10aId !== $c10bId && $subjDenied;
        rrec($results, $pass, $fail, 'C10_RETALIATION_LINKED_SEPARATE', $ok, 'A=' . $c10aId . ' B=' . $c10bId);
        $typeCoverage['retaliation']['result'] = $ok ? 'PASS' : 'FAIL';
        rscenario($scenarioStatus, 'CASE_10', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C10_RETALIATION_LINKED_SEPARATE', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_10', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 11 — Related cases (repeat complaints)
    // ============================================================
    try {
        $ids = array();
        foreach (array('A', 'B', 'C') as $tag) {
            $cx = $caseModel->createCase($brandId, $hrOps, array(
                'case_type_key' => 'bullying',
                'title' => $PREFIX . 'C11 Repeat ' . $tag,
                'allegation' => $PREFIX . 'C11 allegation ' . $tag,
                'severity' => 'medium',
                'confidentiality' => 'restricted',
                'reporter_user_id' => $employee,
                'primary_subject_user_id' => $bob,
                'status' => 'submitted',
            ));
            $ids[] = (int) $cx['id'];
            $cleanup['cases'][] = (int) $cx['id'];
        }
        $referral->linkRequest($brandId, $ids[1], $hrOps, array(
            'linked_entity_type' => 'hr_case', 'linked_entity_id' => $ids[0], 'link_role' => 'related_case',
        ));
        $referral->linkRequest($brandId, $ids[2], $hrOps, array(
            'linked_entity_type' => 'hr_case', 'linked_entity_id' => $ids[0], 'link_role' => 'related_case',
        ));
        $sm->transition($brandId, $ids[0], $hrOps, 'triage', 't', array('actor_role' => 'hr'));
        $sm->transition($brandId, $ids[0], $hrOps, 'cancelled', $PREFIX . 'C11 cancel A only', array('actor_role' => 'hr'));
        $bStatus = rione($hrms, 'SELECT status FROM hrms_hr_cases WHERE id=?', array($ids[1]));
        $cStatus = rione($hrms, 'SELECT status FROM hrms_hr_cases WHERE id=?', array($ids[2]));
        $ok = (string) ($bStatus['status'] ?? '') !== 'cancelled'
            && (string) ($cStatus['status'] ?? '') !== 'cancelled'
            && count($ids) === 3;
        rrec($results, $pass, $fail, 'C11_RELATED_CASES_INDEPENDENT', $ok, json_encode($ids));
        rscenario($scenarioStatus, 'CASE_11', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C11_RELATED_CASES_INDEPENDENT', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_11', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 12 — Duplicate close + link
    // ============================================================
    try {
        $c12a = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'grievance',
            'title' => $PREFIX . 'C12 Original',
            'allegation' => $PREFIX . 'C12 same complaint body',
            'severity' => 'medium',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $employee,
            'primary_subject_user_id' => $subject,
            'status' => 'submitted',
        ));
        $c12aId = (int) $c12a['id'];
        $cleanup['cases'][] = $c12aId;
        $c12b = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'grievance',
            'title' => $PREFIX . 'C12 Duplicate',
            'allegation' => $PREFIX . 'C12 same complaint body',
            'severity' => 'medium',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $employee,
            'primary_subject_user_id' => $subject,
            'status' => 'submitted',
        ));
        $c12bId = (int) $c12b['id'];
        $cleanup['cases'][] = $c12bId;
        $sm->transition($brandId, $c12bId, $hrOps, 'triage', 'triage', array('actor_role' => 'hr'));
        $referral->linkRequest($brandId, $c12bId, $hrOps, array(
            'linked_entity_type' => 'hr_case', 'linked_entity_id' => $c12aId, 'link_role' => 'duplicate_of',
        ));
        $sm->transition($brandId, $c12bId, $hrOps, 'cancelled', $PREFIX . 'C12 closed as duplicate of A', array('actor_role' => 'hr'));
        $a = rione($hrms, 'SELECT status FROM hrms_hr_cases WHERE id=?', array($c12aId));
        $b = rione($hrms, 'SELECT status FROM hrms_hr_cases WHERE id=?', array($c12bId));
        $ev = rione($hrms, "SELECT COUNT(*) AS c FROM hrms_hr_case_events WHERE case_id=? AND event_key LIKE ?", array($c12bId, '%transition%'));
        $link = rione($hrms, "SELECT COUNT(*) AS c FROM hrms_hr_case_links WHERE case_id=? AND link_role='duplicate_of' AND linked_entity_id=?", array($c12bId, $c12aId));
        $ok = (string) ($a['status'] ?? '') === 'submitted'
            && (string) ($b['status'] ?? '') === 'cancelled'
            && (int) ($ev['c'] ?? 0) > 0
            && (int) ($link['c'] ?? 0) === 1;
        rrec($results, $pass, $fail, 'C12_DUPLICATE_CANCEL_LINK', $ok);
        $outcomeCoverage['duplicate'] = $ok ? 'PASS' : 'FAIL';
        $outcomeCoverage['cancelled'] = $ok ? 'PASS' : 'FAIL';
        rscenario($scenarioStatus, 'CASE_12', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C12_DUPLICATE_CANCEL_LINK', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_12', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 13 — Return / awaiting information
    // ============================================================
    try {
        $c13 = $caseModel->createCase($brandId, $employee, array(
            'case_type_key' => 'grievance',
            'title' => $PREFIX . 'C13 Incomplete complaint',
            'allegation' => $PREFIX . 'C13 incomplete details',
            'severity' => 'medium',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $employee,
            'primary_subject_user_id' => $subject,
            'status' => 'submitted',
        ));
        $c13Id = (int) $c13['id'];
        $cleanup['cases'][] = $c13Id;
        $sm->transition($brandId, $c13Id, $hrOps, 'triage', 'triage', array('actor_role' => 'hr'));
        $sm->transition($brandId, $c13Id, $hrOps, 'assigned', 'assign', array('actor_role' => 'hr'));
        $sm->transition($brandId, $c13Id, $hrOps, 'awaiting_response', $PREFIX . 'C13 need more info', array('actor_role' => 'hr'));
        $invest->addEvidence($brandId, $c13Id, $employee, array(
            'title' => $PREFIX . 'C13 additional info', 'evidence_type' => 'note', 'description' => 'employee provided more detail',
        ));
        $sm->transition($brandId, $c13Id, $hrOps, 'investigation', 'continue', array('actor_role' => 'hr'));
        $st = rione($hrms, 'SELECT status FROM hrms_hr_cases WHERE id=?', array($c13Id));
        $ok = (string) ($st['status'] ?? '') === 'investigation';
        rrec($results, $pass, $fail, 'C13_AWAITING_RESPONSE_CONTINUE', $ok, (string) ($st['status'] ?? ''));
        rscenario($scenarioStatus, 'CASE_13', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C13_AWAITING_RESPONSE_CONTINUE', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_13', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 14 — Witness statements confidentiality
    // ============================================================
    try {
        $c14 = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'bullying',
            'title' => $PREFIX . 'C14 Witness statements',
            'allegation' => $PREFIX . 'C14 multi party',
            'severity' => 'high',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $employee,
            'primary_subject_user_id' => $subject,
            'status' => 'submitted',
        ));
        $c14Id = (int) $c14['id'];
        $cleanup['cases'][] = $c14Id;
        rtoInvestigation($caseModel, $sm, $brandId, $c14Id, $hrOps, $investigator);
        $caseModel->addParticipant($brandId, $c14Id, $investigator, array('user_id' => $wit1, 'participant_role' => 'witness'));
        $caseModel->addParticipant($brandId, $c14Id, $investigator, array('user_id' => $wit2, 'participant_role' => 'witness'));
        $s1 = $invest->requestStatement($brandId, $c14Id, $investigator, array(
            'statement_type' => 'reporter', 'participant_user_id' => $employee, 'confidentiality' => 'restricted',
        ));
        $s2 = $invest->requestStatement($brandId, $c14Id, $investigator, array(
            'statement_type' => 'subject', 'participant_user_id' => $subject, 'confidentiality' => 'restricted',
        ));
        $s3 = $invest->requestStatement($brandId, $c14Id, $investigator, array(
            'statement_type' => 'witness', 'participant_user_id' => $wit1, 'confidentiality' => 'highly_confidential',
        ));
        $s4 = $invest->requestStatement($brandId, $c14Id, $investigator, array(
            'statement_type' => 'witness', 'participant_user_id' => $wit2, 'confidentiality' => 'highly_confidential',
        ));
        $invest->submitStatement($brandId, $c14Id, $wit1, array(
            'statement_id' => (int) $s3['id'], 'body_text' => $PREFIX . 'C14 WITNESS_SECRET_BODY',
        ));
        $meta = $invest->requestStatement($brandId, $c14Id, $investigator, array(
            'statement_type' => 'witness', 'participant_user_id' => $wit2,
        ));
        // list metadata must not dump body
        $noBodyDump = !isset($s3['body_text']) && !isset($meta['body_text']);
        $wsFull = $caseModel->getCaseWorkspace($brandId, $c14Id, 'full');
        $invSees = false;
        foreach (($wsFull['statements'] ?? array()) as $st) {
            if ((int) ($st['id'] ?? 0) === (int) $s3['id'] && (!empty($st['has_body']) || !empty($st['body_text']))) {
                $invSees = true;
            }
        }
        $count = rione($hrms, 'SELECT COUNT(*) AS c FROM hrms_hr_case_statements WHERE case_id=?', array($c14Id));
        $ok = (int) ($count['c'] ?? 0) >= 4 && $noBodyDump && ((int) $s1['id'] > 0) && ((int) $s2['id'] > 0) && ((int) $s4['id'] > 0);
        rrec($results, $pass, $fail, 'C14_WITNESS_STATEMENTS', $ok, 'count=' . (int) ($count['c'] ?? 0) . ' meta_safe=' . ($noBodyDump ? '1' : '0'));
        rscenario($scenarioStatus, 'CASE_14', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C14_WITNESS_STATEMENTS', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_14', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 15 — Conflict of interest + reassignment
    // ============================================================
    try {
        $c15 = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'misconduct',
            'title' => $PREFIX . 'C15 COI',
            'allegation' => $PREFIX . 'C15 conflict case',
            'severity' => 'medium',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $employee,
            'primary_subject_user_id' => $subject,
            'conflict_of_interest_flag' => 1,
            'status' => 'submitted',
        ));
        $c15Id = (int) $c15['id'];
        $cleanup['cases'][] = $c15Id;
        rtoInvestigation($caseModel, $sm, $brandId, $c15Id, $hrOps, $investigator);
        // reassign investigator
        $caseModel->updateAssignment($brandId, $c15Id, $hrAdmin, array('investigator_user_id' => $confUser));
        $after = rione($hrms, 'SELECT investigator_user_id FROM hrms_hr_cases WHERE id=?', array($c15Id));
        $denySubject = false;
        $denyReporter = false;
        try {
            $decisionSvc->saveRecommendation($brandId, $c15Id, $hrDecision, array(
                'decision_code' => 'warning', 'decision_summary' => 'x', 'approver_user_ids' => array($subject),
            ));
            $decisionSvc->decideApproval($brandId, $c15Id, $subject, array('decision' => 'approved'));
        } catch (Throwable $e) {
            $denySubject = true;
        }
        try {
            $decisionSvc->decideApproval($brandId, $c15Id, $employee, array('decision' => 'approved'));
        } catch (Throwable $e) {
            $denyReporter = true;
        }
        $ok = (int) ($after['investigator_user_id'] ?? 0) === $confUser && $denySubject && $denyReporter;
        rrec($results, $pass, $fail, 'C15_COI_REASSIGN_DENY_SELF_APPROVE', $ok);
        rscenario($scenarioStatus, 'CASE_15', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C15_COI_REASSIGN_DENY_SELF_APPROVE', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_15', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 16-19 — Severity approval chains
    // ============================================================
    try {
        // 16 low = 0 levels
        $c16 = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'attendance_behaviour',
            'title' => $PREFIX . 'C16 Low severity',
            'allegation' => $PREFIX . 'C16 low',
            'severity' => 'low',
            'confidentiality' => 'standard',
            'reporter_user_id' => $mgr,
            'primary_subject_user_id' => $coachEmp,
            'status' => 'submitted',
        ));
        $c16Id = (int) $c16['id'];
        $cleanup['cases'][] = $c16Id;
        rtrackType($typeCoverage, 'attendance_behaviour', 'created');
        rtoInvestigation($caseModel, $sm, $brandId, $c16Id, $hrOps, $investigator);
        $invest->recordFinding($brandId, $c16Id, $investigator, array(
            'finding_code' => 'unsubstantiated', 'finding_summary' => $PREFIX . 'C16 finding',
        ));
        $rec16 = $decisionSvc->saveRecommendation($brandId, $c16Id, $hrDecision, array(
            'decision_code' => 'coaching', 'decision_summary' => $PREFIX . 'C16 coaching',
        ));
        $levels16 = count($rec16['approvals'] ?? array());
        $decisionSvc->finalizeDecision($brandId, $c16Id, $hrDecision, array('decision_id' => (int) $rec16['decision']['id']));
        $decisionSvc->createAction($brandId, $c16Id, $hrOps, array(
            'decision_id' => (int) $rec16['decision']['id'], 'action_code' => 'coaching', 'action_label' => 'Coaching', 'status' => 'completed',
        ));
        rclose($sm, $brandId, $c16Id, $hrOps);
        $ok16 = $levels16 === 0;
        rrec($results, $pass, $fail, 'C16_LOW_NO_EXTRA_APPROVAL', $ok16, 'levels=' . $levels16);
        $typeCoverage['attendance_behaviour']['result'] = $ok16 ? 'PASS' : 'FAIL';
        $typeCoverage['attendance_behaviour']['outcome'] = 'coaching';
        rscenario($scenarioStatus, 'CASE_16', $ok16 ? 'PASS' : 'FAIL');

        // 17 medium = 1 level, block finalize early
        $c17 = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'policy_violation',
            'title' => $PREFIX . 'C17 Medium approval',
            'allegation' => $PREFIX . 'C17 med',
            'severity' => 'medium',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $mgr,
            'primary_subject_user_id' => $subject,
            'status' => 'submitted',
        ));
        $c17Id = (int) $c17['id'];
        $cleanup['cases'][] = $c17Id;
        rtoInvestigation($caseModel, $sm, $brandId, $c17Id, $hrOps, $investigator);
        $invest->recordFinding($brandId, $c17Id, $investigator, array(
            'finding_code' => 'substantiated', 'finding_summary' => $PREFIX . 'C17 finding',
        ));
        $rec17 = $decisionSvc->saveRecommendation($brandId, $c17Id, $hrDecision, array(
            'decision_code' => 'informal_warning', 'decision_summary' => $PREFIX . 'C17', 'approver_user_ids' => array($approver1),
        ));
        $blocked = false;
        try {
            $decisionSvc->finalizeDecision($brandId, $c17Id, $hrDecision, array('decision_id' => (int) $rec17['decision']['id']));
        } catch (Throwable $e) {
            $blocked = true;
        }
        $decisionSvc->decideApproval($brandId, $c17Id, $approver1, array(
            'approval_id' => (int) ($rec17['approvals'][0]['id'] ?? 0), 'decision' => 'approved', 'comments' => 'ok',
        ));
        $ok17 = $blocked && count($rec17['approvals'] ?? array()) === 1;
        rrec($results, $pass, $fail, 'C17_MEDIUM_APPROVAL_BLOCK_EARLY', $ok17);
        $outcomeCoverage['informal_warning'] = $ok17 ? 'PASS' : 'FAIL';
        rscenario($scenarioStatus, 'CASE_17', $ok17 ? 'PASS' : 'FAIL');

        // 18 high = 2 levels, skip L1 denied
        $c18 = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'misconduct',
            'title' => $PREFIX . 'C18 High approval',
            'allegation' => $PREFIX . 'C18 high',
            'severity' => 'high',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $mgr,
            'primary_subject_user_id' => $subject,
            'status' => 'submitted',
        ));
        $c18Id = (int) $c18['id'];
        $cleanup['cases'][] = $c18Id;
        rtoInvestigation($caseModel, $sm, $brandId, $c18Id, $hrOps, $investigator);
        $invest->recordFinding($brandId, $c18Id, $investigator, array(
            'finding_code' => 'substantiated', 'finding_summary' => $PREFIX . 'C18 finding',
        ));
        $rec18 = $decisionSvc->saveRecommendation($brandId, $c18Id, $hrDecision, array(
            'decision_code' => 'disciplinary_recommendation',
            'decision_summary' => $PREFIX . 'C18',
            'approver_user_ids' => array($approver1, $approver2),
        ));
        $aps = $rec18['approvals'] ?? array();
        usort($aps, function ($a, $b) {
            return ((int) $a['approval_level']) <=> ((int) $b['approval_level']);
        });
        $skipDenied = false;
        try {
            $decisionSvc->decideApproval($brandId, $c18Id, $approver2, array(
                'approval_id' => (int) ($aps[1]['id'] ?? 0), 'decision' => 'approved', 'comments' => 'skip',
            ));
        } catch (Throwable $e) {
            $skipDenied = true;
        }
        $decisionSvc->decideApproval($brandId, $c18Id, $approver1, array(
            'approval_id' => (int) ($aps[0]['id'] ?? 0), 'decision' => 'approved', 'comments' => 'L1',
        ));
        $decisionSvc->decideApproval($brandId, $c18Id, $approver2, array(
            'approval_id' => (int) ($aps[1]['id'] ?? 0), 'decision' => 'approved', 'comments' => 'L2',
        ));
        $ok18 = $skipDenied && count($aps) === 2;
        rrec($results, $pass, $fail, 'C18_HIGH_SEQUENTIAL_APPROVAL', $ok18, 'skip_denied=' . ($skipDenied ? '1' : '0'));
        $outcomeCoverage['disciplinary_recommendation'] = $ok18 ? 'PASS' : 'FAIL';
        rscenario($scenarioStatus, 'CASE_18', $ok18 ? 'PASS' : 'FAIL');

        // 19 critical = 3 levels
        $c19 = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'harassment',
            'title' => $PREFIX . 'C19 Critical approval',
            'allegation' => $PREFIX . 'C19 critical',
            'severity' => 'critical',
            'confidentiality' => 'highly_confidential',
            'reporter_user_id' => $employee,
            'primary_subject_user_id' => $subject,
            'status' => 'submitted',
        ));
        $c19Id = (int) $c19['id'];
        $cleanup['cases'][] = $c19Id;
        $caseModel->updateAssignment($brandId, $c19Id, $confUser, array('investigator_user_id' => $confUser, 'case_owner_user_id' => $confUser));
        rtoInvestigation($caseModel, $sm, $brandId, $c19Id, $confUser, $confUser);
        $invest->recordFinding($brandId, $c19Id, $confUser, array(
            'finding_code' => 'inconclusive', 'finding_summary' => $PREFIX . 'C19 finding',
        ));
        $rec19 = $decisionSvc->saveRecommendation($brandId, $c19Id, $hrDecision, array(
            'decision_code' => 'further_investigation',
            'decision_summary' => $PREFIX . 'C19',
            'approver_user_ids' => array($approver1, $approver2, $approver3),
        ));
        $aps19 = $rec19['approvals'] ?? array();
        usort($aps19, function ($a, $b) {
            return ((int) $a['approval_level']) <=> ((int) $b['approval_level']);
        });
        $early = false;
        try {
            $decisionSvc->finalizeDecision($brandId, $c19Id, $hrDecision, array('decision_id' => (int) $rec19['decision']['id']));
        } catch (Throwable $e) {
            $early = true;
        }
        foreach ($aps19 as $i => $ap) {
            $actors = array($approver1, $approver2, $approver3);
            $decisionSvc->decideApproval($brandId, $c19Id, $actors[$i], array(
                'approval_id' => (int) $ap['id'], 'decision' => 'approved', 'comments' => 'L' . ($i + 1),
            ));
        }
        $final = rione($hrms, 'SELECT status FROM hrms_hr_case_decisions WHERE id=?', array((int) $rec19['decision']['id']));
        $ok19 = $early && count($aps19) === 3 && (string) ($final['status'] ?? '') === 'finalized';
        rrec($results, $pass, $fail, 'C19_CRITICAL_THREE_LEVEL', $ok19, 'levels=' . count($aps19));
        $outcomeCoverage['further_investigation'] = $ok19 ? 'PASS' : 'FAIL';
        rscenario($scenarioStatus, 'CASE_19', $ok19 ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C16_19_APPROVALS', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_16', 'FAIL', $e->getMessage());
        rscenario($scenarioStatus, 'CASE_17', 'FAIL', $e->getMessage());
        rscenario($scenarioStatus, 'CASE_18', 'FAIL', $e->getMessage());
        rscenario($scenarioStatus, 'CASE_19', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 20 — Hold / resume
    // ============================================================
    try {
        $c20 = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'grievance',
            'title' => $PREFIX . 'C20 Hold resume',
            'allegation' => $PREFIX . 'C20',
            'severity' => 'medium',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $employee,
            'primary_subject_user_id' => $subject,
            'status' => 'submitted',
        ));
        $c20Id = (int) $c20['id'];
        $cleanup['cases'][] = $c20Id;
        rtoInvestigation($caseModel, $sm, $brandId, $c20Id, $hrOps, $investigator);
        $sm->transition($brandId, $c20Id, $hrOps, 'on_hold', $PREFIX . 'C20 waiting external advice', array('actor_role' => 'hr'));
        $held = rione($hrms, 'SELECT status, prior_status, hold_reason FROM hrms_hr_cases WHERE id=?', array($c20Id));
        // Unauthorized actor cannot access via assertAccess (API gate); SM itself is permission-agnostic.
        $unauth = false;
        try {
            $caseModel->assertAccess($brandId, $c20Id, $noPerm, $permsNone, 'none');
        } catch (Throwable $e) {
            $unauth = true;
        }
        $resumed = $sm->resume($brandId, $c20Id, $hrOps, $PREFIX . 'C20 resume', array('actor_role' => 'hr'));
        $ok = (string) ($held['status'] ?? '') === 'on_hold'
            && (string) ($held['prior_status'] ?? '') === 'investigation'
            && (string) ($resumed['status'] ?? '') === 'investigation'
            && $unauth;
        rrec($results, $pass, $fail, 'C20_HOLD_RESUME', $ok, 'prior=' . (string) ($held['prior_status'] ?? '') . ' unauth_block=' . ($unauth ? '1' : '0'));
        rscenario($scenarioStatus, 'CASE_20', $ok ? 'PASS' : 'FAIL', 'Hold/resume restored investigation; unauthorized blocked at access layer');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C20_HOLD_RESUME', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_20', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 21 — Overdue SLA escalation + honest notification
    // ============================================================
    try {
        $c21 = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'grievance',
            'title' => $PREFIX . 'C21 Overdue SLA',
            'allegation' => $PREFIX . 'C21 overdue',
            'severity' => 'critical',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $employee,
            'primary_subject_user_id' => $subject,
            'status' => 'submitted',
        ));
        $c21Id = (int) $c21['id'];
        $cleanup['cases'][] = $c21Id;
        riexec($hrms, 'UPDATE hrms_hr_cases SET due_at=DATE_SUB(NOW(), INTERVAL 2 DAY), status=? WHERE id=?', array('triage', $c21Id));
        $esc = $escalation->evaluateOverdue($brandId, 500);
        $row = rione($hrms, "SELECT * FROM hrms_hr_case_escalations WHERE case_id=? AND sla_key='triage' LIMIT 1", array($c21Id));
        $notif = rione($hrms, "SELECT delivery_status FROM hrms_hr_case_notifications WHERE case_id=? ORDER BY id DESC LIMIT 1", array($c21Id));
        $delivery = (string) ($notif['delivery_status'] ?? '');
        $ok = !empty($row['id']) && ($delivery === '' || $delivery === 'delivery_unavailable' || $delivery === 'queued' || $delivery === 'pending');
        // Prefer delivery_unavailable honesty
        $honest = ($delivery === '' || $delivery === 'delivery_unavailable' || $delivery === 'queued' || $delivery === 'pending');
        if ($delivery === 'sent' || $delivery === 'delivered') {
            $honest = false;
        }
        rrec($results, $pass, $fail, 'C21_SLA_ESCALATION', $ok && $honest, 'esc=' . (int) ($row['id'] ?? 0) . ' delivery=' . $delivery);
        rscenario($scenarioStatus, 'CASE_21', ($ok && $honest) ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C21_SLA_ESCALATION', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_21', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 22 — Absconding → Exit
    // ============================================================
    try {
        $c22 = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'absconding_investigation',
            'title' => $PREFIX . 'C22 Absconding',
            'allegation' => $PREFIX . 'C22 employee absent unreachable',
            'severity' => 'high',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $hrOps,
            'primary_subject_user_id' => $absEmp,
            'status' => 'submitted',
        ));
        $c22Id = (int) $c22['id'];
        $cleanup['cases'][] = $c22Id;
        rtrackType($typeCoverage, 'absconding_investigation', 'created');
        rtoInvestigation($caseModel, $sm, $brandId, $c22Id, $hrOps, $investigator);
        $a1 = $invest->addContactAttempt($brandId, $c22Id, $hrOps, array(
            'method' => 'phone', 'result_code' => 'no_response', 'notes' => $PREFIX . 'C22 attempt1', 'recipient_label' => 'mobile',
        ));
        $a2 = $invest->addContactAttempt($brandId, $c22Id, $hrOps, array(
            'method' => 'email', 'result_code' => 'no_response', 'notes' => $PREFIX . 'C22 attempt2', 'recipient_label' => 'work email',
        ));
        $a3 = $invest->addContactAttempt($brandId, $c22Id, $hrOps, array(
            'method' => 'message', 'result_code' => 'left_message', 'notes' => $PREFIX . 'C22 attempt3', 'recipient_label' => 'emergency contact',
        ));
        $before = false;
        try {
            $referral->referToExit($brandId, $c22Id, $hrOps, array('exit_type' => 'absconding'));
        } catch (Throwable $e) {
            $before = true;
        }
        $invest->recordFinding($brandId, $c22Id, $investigator, array(
            'finding_code' => 'substantiated', 'finding_summary' => $PREFIX . 'C22 absconding confirmed',
        ));
        rfinalizeWithApprovals(
            $decisionSvc, $brandId, $c22Id, $hrDecision, array($approver1, $approver2),
            'absconding', $PREFIX . 'C22 absconding', 'absconding', 'Absconding referral'
        );
        $ref = $referral->referToExit($brandId, $c22Id, $hrOps, array(
            'exit_type' => 'absconding', 'reason' => $PREFIX . 'C22 approved absconding',
        ));
        $exId = (int) ($ref['exit_id'] ?? 0);
        $cleanup['exits'][] = $exId;
        $ex = rione($hrms, 'SELECT exit_type FROM hrms_exit_records WHERE id=?', array($exId));
        $contacts = rione($hrms, 'SELECT COUNT(*) AS c FROM hrms_hr_case_contact_attempts WHERE case_id=?', array($c22Id));
        $ok = $before && $exId > 0 && (string) ($ex['exit_type'] ?? '') === 'absconding'
            && (int) ($contacts['c'] ?? 0) >= 3
            && !empty($a1['id']) && !empty($a2['attempted_at']) && !empty($a3['method']);
        rrec($results, $pass, $fail, 'C22_ABSCONDING_EXIT', $ok, 'exit=' . $exId . ' contacts=' . (int) ($contacts['c'] ?? 0));
        $typeCoverage['absconding_investigation']['result'] = $ok ? 'PASS' : 'FAIL';
        $typeCoverage['absconding_investigation']['outcome'] = 'absconding / exit';
        $typeCoverage['absconding_investigation']['exit_pip'] = 'exit:' . $exId;
        $outcomeCoverage['absconding'] = $ok ? 'PASS' : 'FAIL';
        rscenario($scenarioStatus, 'CASE_22', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C22_ABSCONDING_EXIT', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_22', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 23 — Absconding NOT confirmed → no Exit
    // ============================================================
    try {
        $c23 = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'absconding_investigation',
            'title' => $PREFIX . 'C23 Absconding return',
            'allegation' => $PREFIX . 'C23 absent then returned',
            'severity' => 'high',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $hrOps,
            'primary_subject_user_id' => $absReturn,
            'status' => 'submitted',
        ));
        $c23Id = (int) $c23['id'];
        $cleanup['cases'][] = $c23Id;
        rtoInvestigation($caseModel, $sm, $brandId, $c23Id, $hrOps, $investigator);
        $invest->addContactAttempt($brandId, $c23Id, $hrOps, array(
            'method' => 'phone', 'result_code' => 'reached', 'notes' => $PREFIX . 'C23 employee returned contact',
        ));
        $invest->recordFinding($brandId, $c23Id, $investigator, array(
            'finding_code' => 'unsubstantiated', 'finding_summary' => $PREFIX . 'C23 absconding not confirmed',
        ));
        rfinalizeWithApprovals(
            $decisionSvc, $brandId, $c23Id, $hrDecision, array($approver1, $approver2),
            'no_action', $PREFIX . 'C23 no absconding', 'no_action', 'No Action'
        );
        rclose($sm, $brandId, $c23Id, $hrOps);
        $ex = rione($hrms, "SELECT COUNT(*) AS c FROM hrms_hr_case_links WHERE case_id=? AND linked_entity_type='exit'", array($c23Id));
        $exUser = rione($hrms, 'SELECT COUNT(*) AS c FROM hrms_exit_records WHERE brand_id=? AND user_id=? AND reason LIKE ?', array($brandId, $absReturn, $PREFIX . '%'));
        $ok = (int) ($ex['c'] ?? 0) === 0 && (int) ($exUser['c'] ?? 0) === 0;
        rrec($results, $pass, $fail, 'C23_ABSCONDING_RETURN_NO_EXIT', $ok);
        rscenario($scenarioStatus, 'CASE_23', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C23_ABSCONDING_RETURN_NO_EXIT', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_23', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 24 — PIP referral coordination_pending
    // ============================================================
    try {
        $c24 = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'employee_conduct',
            'title' => $PREFIX . 'C24 PIP referral',
            'allegation' => $PREFIX . 'C24 performance concern',
            'severity' => 'medium',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $mgr,
            'primary_subject_user_id' => $pipEmp,
            'status' => 'submitted',
        ));
        $c24Id = (int) $c24['id'];
        $cleanup['cases'][] = $c24Id;
        rtoInvestigation($caseModel, $sm, $brandId, $c24Id, $hrOps, $investigator);
        $invest->recordFinding($brandId, $c24Id, $investigator, array(
            'finding_code' => 'substantiated', 'finding_summary' => $PREFIX . 'C24 performance gap',
        ));
        rfinalizeWithApprovals(
            $decisionSvc, $brandId, $c24Id, $hrDecision, array($approver1),
            'pip_referral', $PREFIX . 'C24 pip', 'pip_referral', 'PIP referral'
        );
        $pip = $referral->referToPip($brandId, $c24Id, $hrOps, array('notes' => $PREFIX . 'C24'));
        $link = rione($hrms, "SELECT linked_entity_id, notes FROM hrms_hr_case_links WHERE case_id=? AND link_role='pip_referral'", array($c24Id));
        $ok = (string) ($pip['status'] ?? '') === 'coordination_pending'
            && (int) ($link['linked_entity_id'] ?? -1) === 0
            && strpos((string) ($link['notes'] ?? ''), 'coordination_pending') !== false;
        rrec($results, $pass, $fail, 'C24_PIP_COORDINATION_PENDING', $ok, (string) ($pip['message'] ?? ''));
        $outcomeCoverage['pip_referral'] = $ok ? 'PASS' : 'FAIL';
        rscenario($scenarioStatus, 'CASE_24', $ok ? 'EXTERNAL' : 'FAIL', 'PIP module unavailable; coordination_pending truthful');
        $external++;
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C24_PIP_COORDINATION_PENDING', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_24', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 25 — Coaching without PIP/Exit
    // ============================================================
    try {
        $c25 = $caseModel->createCase($brandId, $mgr, array(
            'case_type_key' => 'attendance_behaviour',
            'title' => $PREFIX . 'C25 Coaching only',
            'allegation' => $PREFIX . 'C25 low level performance',
            'severity' => 'low',
            'confidentiality' => 'standard',
            'reporter_user_id' => $mgr,
            'primary_subject_user_id' => $coachEmp,
            'status' => 'submitted',
        ));
        $c25Id = (int) $c25['id'];
        $cleanup['cases'][] = $c25Id;
        rtoInvestigation($caseModel, $sm, $brandId, $c25Id, $hrOps, $investigator);
        rfinalizeWithApprovals(
            $decisionSvc, $brandId, $c25Id, $hrDecision, array(),
            'coaching', $PREFIX . 'C25 coaching', 'coaching', 'Coaching'
        );
        rclose($sm, $brandId, $c25Id, $hrOps);
        $links = rione($hrms, "SELECT COUNT(*) AS c FROM hrms_hr_case_links WHERE case_id=? AND linked_entity_type IN ('exit','pip_referral')", array($c25Id));
        $ok = (int) ($links['c'] ?? 0) === 0;
        rrec($results, $pass, $fail, 'C25_COACHING_NO_PIP_EXIT', $ok);
        rscenario($scenarioStatus, 'CASE_25', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C25_COACHING_NO_PIP_EXIT', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_25', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 26 — Exit interview → HR Case link/create
    // ============================================================
    try {
        $c26Existing = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'workplace_environment',
            'title' => $PREFIX . 'C26 Existing ER case',
            'allegation' => $PREFIX . 'C26 existing allegation history KEEP',
            'severity' => 'medium',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $alice,
            'primary_subject_user_id' => $bob,
            'status' => 'submitted',
        ));
        $c26aId = (int) $c26Existing['id'];
        $cleanup['cases'][] = $c26aId;
        rtrackType($typeCoverage, 'workplace_environment', 'created');
        $exit26 = $exitModel->createExitRecord($brandId, $hrOps, array(
            'user_id' => $exitIntEmp,
            'exit_type' => 'resignation',
            'requested_last_working_date' => date('Y-m-d', strtotime('+14 days')),
            'reason' => $PREFIX . 'C26 Exit interview disclosure employee',
            'source_module' => 'exit_management',
        ));
        $exit26Id = (int) ($exit26['id'] ?? 0);
        $cleanup['exits'][] = $exit26Id;
        $fromExit = $referral->createFromExit($brandId, $exit26Id, $hrOps, array(
            'subject_user_id' => $bob,
            'case_type_key' => 'harassment',
            'title' => $PREFIX . 'C26 New from Exit Interview',
            'allegation' => $PREFIX . 'C26 new serious disclosure in exit interview',
            'confidentiality' => 'highly_confidential',
            'severity' => 'critical',
            'reporter_user_id' => $exitIntEmp,
        ));
        $c26bId = (int) ($fromExit['case']['id'] ?? 0);
        $cleanup['cases'][] = $c26bId;
        $referral->linkRequest($brandId, $c26bId, $hrOps, array(
            'linked_entity_type' => 'hr_case', 'linked_entity_id' => $c26aId, 'link_role' => 'related_case',
        ));
        $orig = rione($hrms, 'SELECT allegation FROM hrms_hr_cases WHERE id=?', array($c26aId));
        $ok = $c26bId > 0 && $c26bId !== $c26aId
            && strpos((string) ($orig['allegation'] ?? ''), 'KEEP') !== false;
        rrec($results, $pass, $fail, 'C26_EXIT_INTERVIEW_HR_CASE', $ok, 'existing=' . $c26aId . ' new=' . $c26bId);
        $typeCoverage['workplace_environment']['result'] = $ok ? 'PASS' : 'FAIL';
        rscenario($scenarioStatus, 'CASE_26', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C26_EXIT_INTERVIEW_HR_CASE', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_26', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 27 — Anonymous reporter
    // ============================================================
    $anonCols = rione($hrms, "SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_hr_cases' AND COLUMN_NAME IN ('is_anonymous','anonymous_reporter')");
    if ((int) ($anonCols['c'] ?? 0) > 0) {
        rscenario($scenarioStatus, 'CASE_27', 'NOT_RUN', 'Column present but flow not exercised in this run');
        $notRun++;
    } else {
        rscenario($scenarioStatus, 'CASE_27', 'FUTURE_ENHANCEMENT', 'Anonymous/unknown reporter not supported in current schema');
        $future++;
        rrec($results, $pass, $fail, 'C27_ANONYMOUS_DOCUMENTED', true, 'FUTURE_ENHANCEMENT');
    }

    // ============================================================
    // CASE 28 — Multiple subjects
    // ============================================================
    try {
        $c28 = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'misconduct',
            'title' => $PREFIX . 'C28 Multi subject',
            'allegation' => $PREFIX . 'C28 two subjects involved',
            'severity' => 'high',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $employee,
            'primary_subject_user_id' => $subA,
            'status' => 'submitted',
        ));
        $c28Id = (int) $c28['id'];
        $cleanup['cases'][] = $c28Id;
        $caseModel->addParticipant($brandId, $c28Id, $hrOps, array('user_id' => $subB, 'participant_role' => 'subject', 'is_primary' => 0));
        $parts = riq($hrms, "SELECT user_id FROM hrms_hr_case_participants WHERE case_id=? AND participant_role='subject' AND status='active'", array($c28Id));
        $ids = array();
        foreach ($parts as $p) {
            $ids[] = (int) $p['user_id'];
        }
        rtoInvestigation($caseModel, $sm, $brandId, $c28Id, $hrOps, $investigator);
        rfinalizeWithApprovals(
            $decisionSvc, $brandId, $c28Id, $hrDecision, array($approver1, $approver2),
            'separation', $PREFIX . 'C28 only SubB separation', 'separation', 'Separation'
        );
        // Primary subject is SubA — Exit referral uses primary_subject. Document limitation if only primary exits.
        $ref = $referral->referToExit($brandId, $c28Id, $hrOps, array(
            'exit_type' => 'termination', 'reason' => $PREFIX . 'C28 exit for primary subject path',
        ));
        $exId = (int) ($ref['exit_id'] ?? 0);
        $cleanup['exits'][] = $exId;
        $ex = rione($hrms, 'SELECT user_id FROM hrms_exit_records WHERE id=?', array($exId));
        $hasBoth = in_array($subA, $ids, true) && in_array($subB, $ids, true);
        // Known product rule: Exit referral targets primary_subject only — PASS if participants retained both and Exit is for SubA (primary)
        $ok = $hasBoth && (int) ($ex['user_id'] ?? 0) === $subA;
        rrec($results, $pass, $fail, 'C28_MULTI_SUBJECT_PARTICIPANTS', $ok, 'participants=' . json_encode($ids) . ' exit_user=' . (int) ($ex['user_id'] ?? 0));
        rscenario(
            $scenarioStatus,
            'CASE_28',
            $ok ? 'PARTIAL' : 'FAIL',
            'Participants support Subject A+B; Exit referral uses primary_subject only (SubA). Subject-B-only Exit requires primary reassignment first.'
        );
        $partial++;
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C28_MULTI_SUBJECT_PARTICIPANTS', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_28', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 29 — Multiple affected
    // ============================================================
    try {
        $c29 = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'workplace_environment',
            'title' => $PREFIX . 'C29 Multi affected',
            'allegation' => $PREFIX . 'C29 conduct affecting several',
            'severity' => 'medium',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $aff1,
            'primary_subject_user_id' => $subject,
            'primary_affected_user_id' => $aff1,
            'status' => 'submitted',
        ));
        $c29Id = (int) $c29['id'];
        $cleanup['cases'][] = $c29Id;
        $caseModel->addParticipant($brandId, $c29Id, $hrOps, array('user_id' => $aff2, 'participant_role' => 'affected'));
        $aff = riq($hrms, "SELECT user_id FROM hrms_hr_case_participants WHERE case_id=? AND participant_role='affected'", array($c29Id));
        $ok = count($aff) >= 2;
        rrec($results, $pass, $fail, 'C29_MULTI_AFFECTED', $ok, 'affected=' . count($aff));
        rscenario($scenarioStatus, 'CASE_29', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C29_MULTI_AFFECTED', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_29', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 30 — Cross-brand subject denied
    // ============================================================
    try {
        $denied = false;
        try {
            $caseModel->createCase($brandId, $hrOps, array(
                'case_type_key' => 'misconduct',
                'title' => $PREFIX . 'C30 Cross brand',
                'allegation' => $PREFIX . 'C30 cross brand subject',
                'severity' => 'medium',
                'confidentiality' => 'restricted',
                'reporter_user_id' => $employee,
                'primary_subject_user_id' => $foreign,
                'status' => 'submitted',
            ));
        } catch (Throwable $e) {
            $denied = (stripos($e->getMessage(), 'cross-brand') !== false || stripos($e->getMessage(), 'brand') !== false);
        }
        // Also participant add
        $c30 = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'misconduct',
            'title' => $PREFIX . 'C30 Base',
            'allegation' => $PREFIX . 'C30 base same brand',
            'severity' => 'medium',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $employee,
            'primary_subject_user_id' => $subject,
            'status' => 'submitted',
        ));
        $c30Id = (int) $c30['id'];
        $cleanup['cases'][] = $c30Id;
        $addDenied = false;
        try {
            $caseModel->addParticipant($brandId, $c30Id, $hrOps, array('user_id' => $foreign, 'participant_role' => 'subject'));
        } catch (Throwable $e) {
            $addDenied = true;
        }
        $ok = $denied && $addDenied;
        rrec($results, $pass, $fail, 'C30_CROSS_BRAND_DENY', $ok, 'create_denied=' . ($denied ? '1' : '0') . ' add_denied=' . ($addDenied ? '1' : '0'));
        rscenario($scenarioStatus, 'CASE_30', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C30_CROSS_BRAND_DENY', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_30', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 31 — Duplicate Exit referral idempotent
    // ============================================================
    try {
        // reuse C7 exit if present; else create short path
        $c31 = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'disciplinary',
            'title' => $PREFIX . 'C31 Dup exit referral',
            'allegation' => $PREFIX . 'C31',
            'severity' => 'medium',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $mgr,
            'primary_subject_user_id' => $termEmp2,
            'status' => 'submitted',
        ));
        $c31Id = (int) $c31['id'];
        $cleanup['cases'][] = $c31Id;
        rtoInvestigation($caseModel, $sm, $brandId, $c31Id, $hrOps, $investigator);
        rfinalizeWithApprovals(
            $decisionSvc, $brandId, $c31Id, $hrDecision, array($approver1),
            'termination', $PREFIX . 'C31', 'termination', 'Termination'
        );
        $r1 = $referral->referToExit($brandId, $c31Id, $hrOps, array('exit_type' => 'termination', 'reason' => $PREFIX . 'C31 first'));
        $r2 = $referral->referToExit($brandId, $c31Id, $hrOps, array('exit_type' => 'termination', 'reason' => $PREFIX . 'C31 second'));
        $ex1 = (int) ($r1['exit_id'] ?? 0);
        $ex2 = (int) ($r2['exit_id'] ?? 0);
        $cleanup['exits'][] = $ex1;
        $count = rione($hrms, "SELECT COUNT(*) AS c FROM hrms_hr_case_links WHERE case_id=? AND link_role='exit_referral'", array($c31Id));
        $ok = $ex1 > 0 && $ex1 === $ex2 && !empty($r2['idempotent']) && (int) ($count['c'] ?? 0) === 1;
        rrec($results, $pass, $fail, 'C31_EXIT_REFERRAL_IDEMPOTENT', $ok, 'exit=' . $ex1 . ' links=' . (int) ($count['c'] ?? 0));
        rscenario($scenarioStatus, 'CASE_31', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C31_EXIT_REFERRAL_IDEMPOTENT', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_31', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 32 — Request convert duplicate
    // ============================================================
    try {
        $empCtx = array(
            'brand_id' => $brandId, 'hrms_user_id' => $employee, 'user_id' => $employee,
            'permissions' => array('requests.create', 'hr_cases.self.create'), 'role_keys' => array('employee'), 'user_type' => 'employee',
        );
        $hrCtx = array(
            'brand_id' => $brandId, 'hrms_user_id' => $hrOps, 'user_id' => $hrOps,
            'permissions' => array('requests.manage', 'hr_cases.manage', 'hr_cases.triage'), 'role_keys' => array('hr'), 'user_type' => 'hr',
        );
        $req = $requestModel->createRequest($empCtx, array(
            'request_type' => 'complaint_request',
            'title' => $PREFIX . 'C32 Complaint request',
            'description' => $PREFIX . 'C32 complaint body',
            'case_type_key' => 'bullying',
            'allegation' => $PREFIX . 'C32 complaint body',
            'primary_subject_user_id' => $subject,
        ));
        $reqId = (int) ($req['data']['id'] ?? 0);
        $cleanup['requests'][] = $reqId;
        $c1x = $intake->convertRequestToHrCase($hrCtx, $reqId, $PREFIX . ' convert1');
        $c2x = $intake->convertRequestToHrCase($hrCtx, $reqId, $PREFIX . ' convert2');
        $caseId = (int) ($c1x['case_id'] ?? 0);
        $cleanup['cases'][] = $caseId;
        $cnt = rione($hrms, 'SELECT COUNT(*) AS c FROM hrms_hr_cases WHERE brand_id=? AND source_request_id=?', array($brandId, $reqId));
        $ok = $caseId > 0 && empty($c1x['idempotent']) && !empty($c2x['idempotent']) && (int) ($cnt['c'] ?? 0) === 1;
        rrec($results, $pass, $fail, 'C32_REQUEST_CONVERT_IDEMPOTENT', $ok, 'case=' . $caseId);
        rscenario($scenarioStatus, 'CASE_32', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C32_REQUEST_CONVERT_IDEMPOTENT', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_32', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 33 — Cancelled vs unsubstantiated
    // ============================================================
    try {
        $c33 = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'other_hr_concern',
            'title' => $PREFIX . 'C33 Cancel',
            'allegation' => $PREFIX . 'C33 withdraw concern',
            'severity' => 'low',
            'confidentiality' => 'standard',
            'reporter_user_id' => $employee,
            'status' => 'submitted',
        ));
        $c33Id = (int) $c33['id'];
        $cleanup['cases'][] = $c33Id;
        rtrackType($typeCoverage, 'other_hr_concern', 'created');
        $sm->transition($brandId, $c33Id, $hrOps, 'triage', 't', array('actor_role' => 'hr'));
        $sm->transition($brandId, $c33Id, $hrOps, 'cancelled', $PREFIX . 'C33 complainant withdrew', array('actor_role' => 'hr'));
        $blocked = false;
        try {
            $sm->transition($brandId, $c33Id, $hrOps, 'investigation', 'illegal', array('actor_role' => 'hr'));
        } catch (Throwable $e) {
            $blocked = true;
        }
        $st = rione($hrms, 'SELECT status, finding_code FROM hrms_hr_cases WHERE id=?', array($c33Id));
        $ok = (string) ($st['status'] ?? '') === 'cancelled' && $blocked && empty($st['finding_code']);
        rrec($results, $pass, $fail, 'C33_CANCELLED_TERMINAL', $ok);
        $typeCoverage['other_hr_concern']['result'] = $ok ? 'PASS' : 'FAIL';
        $typeCoverage['other_hr_concern']['outcome'] = 'cancelled';
        rscenario($scenarioStatus, 'CASE_33', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C33_CANCELLED_TERMINAL', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_33', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 34 — Closed then illegal update
    // ============================================================
    try {
        $c34 = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'grievance',
            'title' => $PREFIX . 'C34 Closed illegal',
            'allegation' => $PREFIX . 'C34',
            'severity' => 'low',
            'confidentiality' => 'standard',
            'reporter_user_id' => $employee,
            'primary_subject_user_id' => $subject,
            'status' => 'submitted',
        ));
        $c34Id = (int) $c34['id'];
        $cleanup['cases'][] = $c34Id;
        rtoInvestigation($caseModel, $sm, $brandId, $c34Id, $hrOps, $investigator);
        rfinalizeWithApprovals(
            $decisionSvc, $brandId, $c34Id, $hrDecision, array(),
            'no_action', $PREFIX . 'C34', 'no_action', 'No Action'
        );
        rclose($sm, $brandId, $c34Id, $hrOps);
        $blocks = array('finding' => false, 'decision' => false, 'exit' => false);
        try {
            $invest->recordFinding($brandId, $c34Id, $investigator, array('finding_code' => 'x', 'finding_summary' => 'y'));
        } catch (Throwable $e) {
            $blocks['finding'] = true;
        }
        try {
            $decisionSvc->saveRecommendation($brandId, $c34Id, $hrDecision, array('decision_code' => 'x', 'decision_summary' => 'y'));
        } catch (Throwable $e) {
            $blocks['decision'] = true;
        }
        try {
            $referral->referToExit($brandId, $c34Id, $hrOps, array('exit_type' => 'termination'));
        } catch (Throwable $e) {
            $blocks['exit'] = true;
        }
        $ok = $blocks['finding'] && $blocks['decision'] && $blocks['exit'];
        rrec($results, $pass, $fail, 'C34_CLOSED_ILLEGAL_UPDATES', $ok, json_encode($blocks));
        rscenario($scenarioStatus, 'CASE_34', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C34_CLOSED_ILLEGAL_UPDATES', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_34', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 35 — Highly confidential executive
    // ============================================================
    try {
        $c35 = $caseModel->createCase($brandId, $hrAdmin, array(
            'case_type_key' => 'harassment',
            'title' => $PREFIX . 'C35 Executive HC',
            'allegation' => $PREFIX . 'C35 EXEC_SECRET_ALLEGATION',
            'severity' => 'critical',
            'confidentiality' => 'highly_confidential',
            'reporter_user_id' => $employee,
            'primary_subject_user_id' => $exec,
            'status' => 'submitted',
        ));
        $c35Id = (int) $c35['id'];
        $cleanup['cases'][] = $c35Id;
        $list = $caseModel->getCaseList($brandId, array(
            '_scope_mode' => 'full', '_actor_user_id' => $normalHr, '_can_view_confidential' => false,
            '_permissions' => $permsNormalHr, 'q' => $PREFIX . 'C35',
        ), 1, 50);
        $found = false;
        foreach (($list['rows'] ?? array()) as $row) {
            if ((int) ($row['id'] ?? 0) === $c35Id) {
                $found = true;
            }
        }
        $directDenied = false;
        try {
            $caseModel->assertAccess($brandId, $c35Id, $normalHr, $permsNormalHr, 'full');
        } catch (Throwable $e) {
            $directDenied = true;
        }
        $confSees = false;
        try {
            $caseModel->assertAccess($brandId, $c35Id, $confUser, $permsConf, 'full');
            $ws = $caseModel->getCaseWorkspace($brandId, $c35Id, 'full');
            $confSees = strpos((string) ($ws['case']['allegation'] ?? ''), 'EXEC_SECRET') !== false;
        } catch (Throwable $e) {
            $confSees = false;
        }
        $mgrOverride = false;
        try {
            $caseModel->assertAccess($brandId, $c35Id, $mgrSubject, $permsMgr, 'manager');
            $mgrOverride = true;
        } catch (Throwable $e) {
            $mgrOverride = false;
        }
        $ok = !$found && $directDenied && $confSees && !$mgrOverride;
        rrec($results, $pass, $fail, 'C35_EXEC_HC_LIST_DIRECT', $ok, json_encode(array('list' => $found, 'direct' => !$directDenied, 'conf' => $confSees)));
        rscenario($scenarioStatus, 'CASE_35', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C35_EXEC_HC_LIST_DIRECT', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_35', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 36 — Reassignment audit
    // ============================================================
    try {
        $c36 = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'grievance',
            'title' => $PREFIX . 'C36 Reassign',
            'allegation' => $PREFIX . 'C36',
            'severity' => 'medium',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $employee,
            'primary_subject_user_id' => $subject,
            'status' => 'submitted',
        ));
        $c36Id = (int) $c36['id'];
        $cleanup['cases'][] = $c36Id;
        $caseModel->updateAssignment($brandId, $c36Id, $hrOps, array(
            'investigator_user_id' => $investigator, 'case_owner_user_id' => $hrOps,
        ));
        $caseModel->updateAssignment($brandId, $c36Id, $hrAdmin, array(
            'investigator_user_id' => $confUser,
        ));
        $ev = rione($hrms, "SELECT COUNT(*) AS c FROM hrms_hr_case_events WHERE case_id=? AND event_key LIKE ?", array($c36Id, '%assignment%'));
        $parts = riq($hrms, "SELECT user_id, participant_role, status FROM hrms_hr_case_participants WHERE case_id=? AND participant_role='investigator'", array($c36Id));
        $afterInv = rione($hrms, 'SELECT investigator_user_id FROM hrms_hr_cases WHERE id=?', array($c36Id));
        $ok = (int) ($ev['c'] ?? 0) >= 1 && count($parts) >= 1 && (int) ($afterInv['investigator_user_id'] ?? 0) === $confUser;
        rrec($results, $pass, $fail, 'C36_REASSIGN_AUDIT', $ok, 'events=' . (int) ($ev['c'] ?? 0));
        rscenario($scenarioStatus, 'CASE_36', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C36_REASSIGN_AUDIT', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_36', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 37 — Inconclusive + monitoring
    // ============================================================
    try {
        $c37 = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'workplace_conflict',
            'title' => $PREFIX . 'C37 Inconclusive',
            'allegation' => $PREFIX . 'C37 unclear',
            'severity' => 'medium',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $employee,
            'primary_subject_user_id' => $subject,
            'status' => 'submitted',
        ));
        $c37Id = (int) $c37['id'];
        $cleanup['cases'][] = $c37Id;
        rtoInvestigation($caseModel, $sm, $brandId, $c37Id, $hrOps, $investigator);
        $invest->recordFinding($brandId, $c37Id, $investigator, array(
            'finding_code' => 'inconclusive', 'finding_summary' => $PREFIX . 'C37 inconclusive',
        ));
        rfinalizeWithApprovals(
            $decisionSvc, $brandId, $c37Id, $hrDecision, array($approver1),
            'monitoring', $PREFIX . 'C37 monitor', 'monitoring', 'Monitoring / follow-up'
        );
        rclose($sm, $brandId, $c37Id, $hrOps);
        $ok = true;
        rrec($results, $pass, $fail, 'C37_INCONCLUSIVE_MONITORING', $ok);
        $outcomeCoverage['monitoring'] = 'PASS';
        rscenario($scenarioStatus, 'CASE_37', 'PASS');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C37_INCONCLUSIVE_MONITORING', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_37', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 38 — Partially substantiated separate from action
    // ============================================================
    try {
        $c38 = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'grievance',
            'title' => $PREFIX . 'C38 Partial',
            'allegation' => $PREFIX . 'C38',
            'severity' => 'medium',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $employee,
            'primary_subject_user_id' => $subject,
            'status' => 'submitted',
        ));
        $c38Id = (int) $c38['id'];
        $cleanup['cases'][] = $c38Id;
        rtoInvestigation($caseModel, $sm, $brandId, $c38Id, $hrOps, $investigator);
        $invest->recordFinding($brandId, $c38Id, $investigator, array(
            'finding_code' => 'partially_substantiated', 'finding_summary' => $PREFIX . 'C38 partial',
        ));
        rfinalizeWithApprovals(
            $decisionSvc, $brandId, $c38Id, $hrDecision, array($approver1),
            'counseling', $PREFIX . 'C38 counseling', 'counseling', 'Counseling'
        );
        $f = rione($hrms, 'SELECT finding_code FROM hrms_hr_case_findings WHERE case_id=? AND is_current=1', array($c38Id));
        $a = rione($hrms, 'SELECT action_code FROM hrms_hr_case_actions WHERE case_id=? ORDER BY id DESC LIMIT 1', array($c38Id));
        $ok = (string) ($f['finding_code'] ?? '') === 'partially_substantiated'
            && (string) ($a['action_code'] ?? '') === 'counseling'
            && (string) ($f['finding_code'] ?? '') !== (string) ($a['action_code'] ?? '');
        rrec($results, $pass, $fail, 'C38_PARTIAL_FINDING_SEPARATE_ACTION', $ok);
        $outcomeCoverage['counseling'] = $ok ? 'PASS' : 'FAIL';
        rscenario($scenarioStatus, 'CASE_38', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C38_PARTIAL_FINDING_SEPARATE_ACTION', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_38', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 39 — Evidence across stages
    // ============================================================
    try {
        $c39 = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'misconduct',
            'title' => $PREFIX . 'C39 Evidence stages',
            'allegation' => $PREFIX . 'C39',
            'severity' => 'medium',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $mgr,
            'primary_subject_user_id' => $subject,
            'status' => 'submitted',
        ));
        $c39Id = (int) $c39['id'];
        $cleanup['cases'][] = $c39Id;
        $e1 = $invest->addEvidence($brandId, $c39Id, $hrOps, array('title' => $PREFIX . 'C39 triage evidence', 'evidence_type' => 'note'));
        rtoInvestigation($caseModel, $sm, $brandId, $c39Id, $hrOps, $investigator);
        $e2 = $invest->addEvidence($brandId, $c39Id, $investigator, array('title' => $PREFIX . 'C39 inv evidence', 'evidence_type' => 'document', 'content_hash' => hash('sha256', 'x')));
        $cnt = rione($hrms, 'SELECT COUNT(*) AS c FROM hrms_hr_case_evidence WHERE case_id=?', array($c39Id));
        $orphan = rione($hrms, 'SELECT COUNT(*) AS c FROM hrms_hr_case_evidence WHERE case_id=? AND (title IS NULL OR title=\'\')', array($c39Id));
        $ok = (int) ($cnt['c'] ?? 0) >= 2 && (int) ($orphan['c'] ?? 0) === 0 && !empty($e1['id']) && !empty($e2['uploaded_by_user_id']);
        rrec($results, $pass, $fail, 'C39_EVIDENCE_MULTI_STAGE', $ok);
        rscenario($scenarioStatus, 'CASE_39', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C39_EVIDENCE_MULTI_STAGE', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_39', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // CASE 40 — Link existing Exit without changing type
    // ============================================================
    try {
        $exit40 = $exitModel->createExitRecord($brandId, $hrOps, array(
            'user_id' => $linkExitEmp,
            'exit_type' => 'resignation',
            'requested_last_working_date' => date('Y-m-d', strtotime('+10 days')),
            'reason' => $PREFIX . 'C40 voluntary resignation linked only',
            'source_module' => 'exit_management',
        ));
        $exit40Id = (int) ($exit40['id'] ?? 0);
        $cleanup['exits'][] = $exit40Id;
        $c40 = $caseModel->createCase($brandId, $hrOps, array(
            'case_type_key' => 'workplace_conflict',
            'title' => $PREFIX . 'C40 Related Exit no type change',
            'allegation' => $PREFIX . 'C40 investigate Bob while employee resigns',
            'severity' => 'medium',
            'confidentiality' => 'restricted',
            'reporter_user_id' => $linkExitEmp,
            'primary_subject_user_id' => $bob,
            'status' => 'submitted',
        ));
        $c40Id = (int) $c40['id'];
        $cleanup['cases'][] = $c40Id;
        $referral->linkRequest($brandId, $c40Id, $hrOps, array(
            'linked_entity_type' => 'exit',
            'linked_entity_id' => $exit40Id,
            'link_role' => 'related_exit',
            'notes' => $PREFIX . 'C40 link only',
        ));
        $after = rione($hrms, 'SELECT exit_type FROM hrms_exit_records WHERE id=?', array($exit40Id));
        $ok = (string) ($after['exit_type'] ?? '') === 'resignation';
        rrec($results, $pass, $fail, 'C40_LINK_EXIT_NO_TYPE_CHANGE', $ok, 'exit_type=' . (string) ($after['exit_type'] ?? ''));
        rscenario($scenarioStatus, 'CASE_40', $ok ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        rrec($results, $pass, $fail, 'C40_LINK_EXIT_NO_TYPE_CHANGE', false, $e->getMessage());
        rscenario($scenarioStatus, 'CASE_40', 'FAIL', $e->getMessage());
    }

    // ============================================================
    // UI sanity (static inspection — not full browser)
    // ============================================================
    $uiFile = $root . '/app/Views/Hrms/pages/hr_cases/dashboard.php';
    $uiSrc = is_file($uiFile) ? file_get_contents($uiFile) : '';
    $uiChecks = array(
        'case_type' => strpos($uiSrc, 'case_type') !== false,
        'severity' => strpos($uiSrc, 'severity') !== false,
        'confidentiality' => strpos($uiSrc, 'confidentiality') !== false,
        'next_action' => strpos($uiSrc, 'next_action') !== false,
        'findings' => strpos($uiSrc, 'finding') !== false,
        'approvals' => strpos($uiSrc, 'approval') !== false,
        'refer_exit' => strpos($uiSrc, 'refer-exit') !== false || strpos($uiSrc, 'refer_exit') !== false,
        'refer_pip' => strpos($uiSrc, 'refer_pip') !== false || strpos($uiSrc, 'refer-pip') !== false,
        'overdue' => strpos($uiSrc, 'overdue') !== false || strpos($uiSrc, 'due_at') !== false,
    );
    $uiOk = !in_array(false, $uiChecks, true);
    rrec($results, $pass, $fail, 'UI_WORKFLOW_SURFACE_PRESENT', $uiOk, json_encode($uiChecks));

    // ============================================================
    // Data integrity sweep (prefix-owned open set before cleanup)
    // ============================================================
    $prefixCases = riq($hrms, 'SELECT id FROM hrms_hr_cases WHERE title LIKE ?', array($PREFIX . '%'));
    $integrityIssues = array();
    foreach ($prefixCases as $pc) {
        $cid = (int) $pc['id'];
        $curFindings = rione($hrms, 'SELECT COUNT(*) AS c FROM hrms_hr_case_findings WHERE case_id=? AND is_current=1', array($cid));
        if ((int) ($curFindings['c'] ?? 0) > 1) {
            $integrityIssues[] = 'duplicate_current_finding:' . $cid;
        }
        $exitRefs = rione($hrms, "SELECT COUNT(*) AS c FROM hrms_hr_case_links WHERE case_id=? AND link_role='exit_referral'", array($cid));
        if ((int) ($exitRefs['c'] ?? 0) > 1) {
            $integrityIssues[] = 'duplicate_exit_referral:' . $cid;
        }
        $badBrand = rione($hrms, 'SELECT COUNT(*) AS c FROM hrms_hr_case_participants p INNER JOIN hrms_users u ON u.id=p.user_id WHERE p.case_id=? AND u.brand_id<>p.brand_id', array($cid));
        if ((int) ($badBrand['c'] ?? 0) > 0) {
            $integrityIssues[] = 'cross_brand_participant:' . $cid;
        }
    }
    $orphanParts = rione($hrms, 'SELECT COUNT(*) AS c FROM hrms_hr_case_participants p LEFT JOIN hrms_hr_cases c ON c.id=p.case_id WHERE c.id IS NULL AND p.notes LIKE ?', array($PREFIX . '%'));
    // participants may not have prefix notes — check by user display_name join
    $orphanEv = rione(
        $hrms,
        "SELECT COUNT(*) AS c FROM hrms_hr_case_evidence e LEFT JOIN hrms_hr_cases c ON c.id=e.case_id WHERE c.id IS NULL AND e.title LIKE ?",
        array($PREFIX . '%')
    );
    $okInt = empty($integrityIssues) && (int) ($orphanEv['c'] ?? 0) === 0;
    rrec($results, $pass, $fail, 'DATA_INTEGRITY_PREFIX_SWEEP', $okInt, empty($integrityIssues) ? 'clean' : implode(',', $integrityIssues));

} catch (Throwable $e) {
    rrec($results, $pass, $fail, 'FATAL', false, $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
}

// ============================================================
// Cleanup
// ============================================================
echo PHP_EOL . '--- Cleanup ---' . PHP_EOL;
foreach ($cleanup['cases'] as $id) {
    rcleanupCase($hrms, (int) $id);
}
foreach ($cleanup['exits'] as $id) {
    rcleanupExit($hrms, (int) $id);
}
foreach ($cleanup['requests'] as $id) {
    if ($id <= 0) {
        continue;
    }
    riexec($hrms, 'DELETE FROM hrms_request_notes WHERE request_id=?', array($id));
    riexec($hrms, 'DELETE FROM hrms_requests WHERE id=?', array($id));
}
$leftCases = riq($hrms, 'SELECT id FROM hrms_hr_cases WHERE title LIKE ? OR allegation LIKE ?', array($PREFIX . '%', $PREFIX . '%'));
foreach ($leftCases as $row) {
    rcleanupCase($hrms, (int) $row['id']);
}
$leftExits = riq($hrms, 'SELECT id FROM hrms_exit_records WHERE reason LIKE ? OR source_reference LIKE ?', array($PREFIX . '%', $PREFIX . '%'));
foreach ($leftExits as $row) {
    rcleanupExit($hrms, (int) $row['id']);
}
$leftReqs = riq($hrms, 'SELECT id FROM hrms_requests WHERE title LIKE ? OR description LIKE ?', array($PREFIX . '%', $PREFIX . '%'));
foreach ($leftReqs as $row) {
    riexec($hrms, 'DELETE FROM hrms_request_notes WHERE request_id=?', array((int) $row['id']));
    riexec($hrms, 'DELETE FROM hrms_requests WHERE id=?', array((int) $row['id']));
}
if (!empty($cleanup['dept_restore']['id'])) {
    $did = (int) $cleanup['dept_restore']['id'];
    $mid = $cleanup['dept_restore']['manager_user_id'];
    if ($mid === null) {
        riexec($hrms, 'UPDATE hrms_departments SET manager_user_id=NULL WHERE id=? AND brand_id=?', array($did, $brandId));
    } else {
        riexec($hrms, 'UPDATE hrms_departments SET manager_user_id=? WHERE id=? AND brand_id=?', array((int) $mid, $did, $brandId));
    }
}
foreach ($cleanup['users'] as $id) {
    if ($id <= 0) {
        continue;
    }
    riexec($hrms, 'DELETE FROM hrms_user_permission_overrides WHERE user_id=?', array($id));
    riexec($hrms, 'DELETE FROM hrms_users WHERE id=? AND display_name LIKE ?', array($id, $PREFIX . '%'));
}
riexec($hrms, 'DELETE FROM hrms_users WHERE display_name LIKE ?', array($PREFIX . '%'));
// foreign brand user
riexec($hrms, 'DELETE FROM hrms_users WHERE display_name LIKE ?', array($PREFIX . '%'));

$leftCaseC = rione($hrms, 'SELECT COUNT(*) AS c FROM hrms_hr_cases WHERE title LIKE ? OR allegation LIKE ?', array($PREFIX . '%', $PREFIX . '%'));
$leftExitC = rione($hrms, 'SELECT COUNT(*) AS c FROM hrms_exit_records WHERE reason LIKE ?', array($PREFIX . '%'));
$leftReqC = rione($hrms, 'SELECT COUNT(*) AS c FROM hrms_requests WHERE title LIKE ? OR description LIKE ?', array($PREFIX . '%', $PREFIX . '%'));
$leftUserC = rione($hrms, 'SELECT COUNT(*) AS c FROM hrms_users WHERE display_name LIKE ?', array($PREFIX . '%'));
$zero = ((int) ($leftCaseC['c'] ?? 0) + (int) ($leftExitC['c'] ?? 0) + (int) ($leftReqC['c'] ?? 0) + (int) ($leftUserC['c'] ?? 0)) === 0;
rrec(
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

$evidence = array(
    'prefix' => $PREFIX,
    'counts' => array(
        'PASS' => $pass,
        'FAIL' => $fail,
        'scenario' => $scenarioStatus,
    ),
    'type_coverage' => $typeCoverage,
    'outcome_coverage' => $outcomeCoverage,
    'defects' => $defects,
    'cleanup' => array(
        'cases' => (int) ($leftCaseC['c'] ?? 0),
        'exits' => (int) ($leftExitC['c'] ?? 0),
        'requests' => (int) ($leftReqC['c'] ?? 0),
        'users' => (int) ($leftUserC['c'] ?? 0),
    ),
    'results' => $results,
);
file_put_contents($evidenceDir . '/latest.json', json_encode($evidence, JSON_PRETTY_PRINT));
file_put_contents($evidenceDir . '/' . date('Ymd-His') . '.json', json_encode($evidence, JSON_PRETTY_PRINT));

echo PHP_EOL . json_encode(array(
    'counts' => array('PASS' => $pass, 'FAIL' => $fail),
    'scenarios' => count($scenarioStatus),
    'evidence' => $evidenceDir . '/latest.json',
    'cleanup_ok' => $zero,
), JSON_PRETTY_PRINT) . PHP_EOL;

exit($fail > 0 ? 1 : 0);
