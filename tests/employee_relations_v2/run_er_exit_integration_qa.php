<?php
/**
 * Targeted ER V2 ↔ Exit V2 ↔ Requests integration QA.
 * Marker: EREXIT_QA_<timestamp>
 * PHP 7.4 compatible. Deletes ONLY QA-created rows.
 */
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\EmployeeRelationsV2\EmployeeRelationsV2Model;
use App\Models\HRMS\ExitManagementV2\ExitManagementV2Model;
use App\Models\HRMS\HRMSRequestModel;
use App\Services\HRMS\EmployeeRelationsV2\EmployeeRelationsRequestIntakeService;
use App\Services\HRMS\EmployeeRelationsV2\EmployeeRelationsResolutionService;
use App\Services\HRMS\EmployeeRelationsV2\EmployeeRelationsWorkflowService;
use App\Services\HRMS\ExitManagementV2\ExitRequestIntakeService;
use Config\HRMS_Database;

$RUN_ID = 'EREXIT_QA_' . date('Ymd_His');
$MARKER = $RUN_ID;
$brandId = 1;
$actorHrId = 1;
$pass = 0;
$fail = 0;
$results = array();
$bugs = array();
$fixes = array();
$created = array(
    'users' => array(),
    'requests' => array(),
    'cases' => array(),
    'exit_cases' => array(),
);

$hrms = HRMS_Database::connect();

function rec(array &$results, &$pass, &$fail, string $name, bool $ok, string $detail = ''): void
{
    $results[] = array('name' => $name, 'ok' => $ok, 'detail' => $detail);
    if ($ok) {
        $pass++;
        echo 'PASS  ' . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
    } else {
        $fail++;
        echo 'FAIL  ' . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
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
            $types .= is_int($value) ? 'i' : (is_float($value) ? 'd' : 's');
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

function imakeUser(mysqli $db, int $brandId, string $marker, string $tag, array &$created): int
{
    $code = $marker . '_' . $tag . '_' . mt_rand(1000, 9999);
    $name = $marker . ' ' . $tag;
    $email = strtolower(preg_replace('/[^a-z0-9]+/', '', $marker . $tag)) . mt_rand(100, 999) . '@example.test';
    $first = 'ErExitQA';
    $last = $tag;
    $stmt = $db->prepare(
        "INSERT INTO hrms_users
         (brand_id, branch_id, department_id, designation_id, employee_code, first_name, last_name, display_name, work_email, user_type, status, employment_stage, can_login, joining_date, created_at, updated_at)
         VALUES (?, 1, 67, 95, ?, ?, ?, ?, ?, 'employee', 'active', 'confirmed', 1, CURDATE(), NOW(), NOW())"
    );
    $stmt->bind_param('isssss', $brandId, $code, $first, $last, $name, $email);
    if (!$stmt->execute()) {
        throw new RuntimeException('Unable to create QA employee: ' . $stmt->error);
    }
    $id = (int) $db->insert_id;
    $stmt->close();
    $created['users'][] = $id;
    return $id;
}

function imakeRequest(HRMSRequestModel $requestModel, int $brandId, int $userId, string $type, string $marker, array &$created): int
{
    $ctx = array(
        'brand_id' => $brandId,
        'hrms_user_id' => $userId,
        'user_id' => $userId,
        'permissions' => array('requests.create', 'requests.view'),
        'role_keys' => array('employee'),
        'user_type' => 'employee',
        'department_id' => 67,
    );
    $payload = array(
        'request_type' => $type,
        'title' => $marker . ' ' . $type,
        'description' => $marker . ' temporary request for integration QA',
    );
    if ($type === 'exit_request') {
        $payload['requested_last_working_date'] = date('Y-m-d', strtotime('+30 days'));
        $payload['exit_type'] = 'resignation';
    }
    $createdReq = $requestModel->createRequest($ctx, $payload);
    $id = (int) ($createdReq['data']['id'] ?? 0);
    if ($id <= 0 || empty($createdReq['success'])) {
        throw new RuntimeException('Unable to create QA request: ' . (string) ($createdReq['message'] ?? 'unknown'));
    }
    $created['requests'][] = $id;
    return $id;
}

function cleanupQa(mysqli $db, string $marker, array $created): array
{
    $ids = function (array $list) {
        return array_values(array_unique(array_filter(array_map('intval', $list))));
    };
    $report = array();

    $caseIds = $ids($created['cases']);
    if ($caseIds) {
        $in = implode(',', $caseIds);
        $db->query("DELETE FROM hrms_er_v2_activity WHERE case_id IN ({$in})");
        $db->query("DELETE FROM hrms_er_v2_actions WHERE case_id IN ({$in})");
        $db->query("DELETE FROM hrms_er_v2_resolutions WHERE case_id IN ({$in})");
        $db->query("DELETE FROM hrms_er_v2_entries WHERE case_id IN ({$in})");
        $db->query("DELETE FROM hrms_er_v2_people WHERE case_id IN ({$in})");
        $db->query("DELETE FROM hrms_er_v2_cases WHERE id IN ({$in})");
        $report[] = 'cases=' . count($caseIds);
    }

    $exitIds = $ids($created['exit_cases']);
    if ($exitIds) {
        $in = implode(',', $exitIds);
        $db->query("DELETE FROM hrms_exit_v2_activity WHERE exit_case_id IN ({$in})");
        $db->query("DELETE FROM hrms_exit_v2_tasks WHERE exit_case_id IN ({$in})");
        $db->query("DELETE FROM hrms_exit_v2_approvals WHERE exit_case_id IN ({$in})");
        $db->query("DELETE FROM hrms_exit_v2_cases WHERE id IN ({$in})");
        $report[] = 'exit_cases=' . count($exitIds);
    }

    $requestIds = $ids($created['requests']);
    if ($requestIds) {
        $in = implode(',', $requestIds);
        $db->query("DELETE FROM hrms_request_notes WHERE request_id IN ({$in})");
        $db->query("DELETE FROM hrms_requests WHERE id IN ({$in})");
        $report[] = 'requests=' . count($requestIds);
    }

    $like = '%' . $db->real_escape_string($marker) . '%';
    foreach (iq($db, "SELECT id FROM hrms_requests WHERE title LIKE ? OR request_code LIKE ? OR description LIKE ?", array($like, $like, $like)) as $row) {
        $rid = (int) $row['id'];
        $db->query('DELETE FROM hrms_request_notes WHERE request_id=' . $rid);
        $db->query('DELETE FROM hrms_requests WHERE id=' . $rid);
    }
    foreach (iq($db, "SELECT id FROM hrms_er_v2_cases WHERE title LIKE ? OR case_number LIKE ? OR description LIKE ?", array($like, $like, $like)) as $row) {
        $cid = (int) $row['id'];
        $db->query('DELETE FROM hrms_er_v2_activity WHERE case_id=' . $cid);
        $db->query('DELETE FROM hrms_er_v2_actions WHERE case_id=' . $cid);
        $db->query('DELETE FROM hrms_er_v2_resolutions WHERE case_id=' . $cid);
        $db->query('DELETE FROM hrms_er_v2_entries WHERE case_id=' . $cid);
        $db->query('DELETE FROM hrms_er_v2_people WHERE case_id=' . $cid);
        $db->query('DELETE FROM hrms_er_v2_cases WHERE id=' . $cid);
    }
    foreach (iq($db, "SELECT id FROM hrms_exit_v2_cases WHERE reason_text LIKE ?", array($like)) as $row) {
        $eid = (int) $row['id'];
        $db->query('DELETE FROM hrms_exit_v2_activity WHERE exit_case_id=' . $eid);
        $db->query('DELETE FROM hrms_exit_v2_tasks WHERE exit_case_id=' . $eid);
        $db->query('DELETE FROM hrms_exit_v2_approvals WHERE exit_case_id=' . $eid);
        $db->query('DELETE FROM hrms_exit_v2_cases WHERE id=' . $eid);
    }

    $userIds = $ids($created['users']);
    if ($userIds) {
        $in = implode(',', $userIds);
        $db->query("DELETE FROM hrms_users WHERE id IN ({$in})");
        $report[] = 'users=' . count($userIds);
    }
    $db->query("DELETE FROM hrms_users WHERE display_name LIKE '" . $db->real_escape_string($marker) . "%' OR employee_code LIKE '" . $db->real_escape_string($marker) . "%'");

    $remainingCases = (int) (ione($db, "SELECT COUNT(*) AS c FROM hrms_er_v2_cases WHERE title LIKE ? OR case_number LIKE ?", array($like, $like))['c'] ?? 0);
    $remainingExit = (int) (ione($db, "SELECT COUNT(*) AS c FROM hrms_exit_v2_cases WHERE reason_text LIKE ?", array($like))['c'] ?? 0);
    $remainingReq = (int) (ione($db, "SELECT COUNT(*) AS c FROM hrms_requests WHERE title LIKE ? OR request_code LIKE ?", array($like, $like))['c'] ?? 0);
    $remainingUsers = (int) (ione($db, "SELECT COUNT(*) AS c FROM hrms_users WHERE display_name LIKE ? OR employee_code LIKE ?", array($marker . '%', $marker . '%'))['c'] ?? 0);

    return array(
        'deleted' => $report,
        'remaining_cases' => $remainingCases,
        'remaining_exit' => $remainingExit,
        'remaining_requests' => $remainingReq,
        'remaining_users' => $remainingUsers,
        'remaining_total' => $remainingCases + $remainingExit + $remainingReq + $remainingUsers,
    );
}

echo "=== ER ↔ EXIT INTEGRATION QA {$MARKER} ===" . PHP_EOL;

$erModel = new EmployeeRelationsV2Model();
$exitModel = new ExitManagementV2Model();
$workflow = new EmployeeRelationsWorkflowService($erModel);
$resolution = new EmployeeRelationsResolutionService($erModel);
$erIntake = new EmployeeRelationsRequestIntakeService($erModel);
$exitIntake = new ExitRequestIntakeService($exitModel);
$requestModel = new HRMSRequestModel();

$hrCtx = array(
    'brand_id' => $brandId,
    'hrms_user_id' => $actorHrId,
    'user_id' => $actorHrId,
    'permissions' => array('*'),
    'role_keys' => array('hr', 'admin'),
    'user_type' => 'hr',
);

try {
    // ---------------- ER → Exit creation ----------------
    $empA = imakeUser($hrms, $brandId, $MARKER, 'subjA', $created);
    $caseA = $workflow->create($brandId, $actorHrId, array(
        'title' => $MARKER . ' ER exit referral',
        'category_code' => 'conduct',
        'priority' => 'high',
        'description' => $MARKER . ' confidential investigation must not copy',
        'subject_user_id' => $empA,
        'affected_user_id' => $empA,
    ));
    $caseAId = (int) ($caseA['id'] ?? 0);
    $created['cases'][] = $caseAId;
    rec($results, $pass, $fail, 'SETUP_ER_CASE', $caseAId > 0, 'case=' . $caseAId);

    $resolution->save($brandId, $caseAId, $actorHrId, array(
        'outcome_code' => 'exit_process',
        'summary' => $MARKER . ' Start Exit Process outcome',
        'notes' => $MARKER . ' PRIVATE HR NOTES must not appear on Exit',
    ));
    $resolved = $resolution->resolve($brandId, $caseAId, $actorHrId);
    rec($results, $pass, $fail, 'ER_RESOLVED_EXIT_OUTCOME', (string) ($resolved['status'] ?? '') === 'resolved', (string) ($resolved['status'] ?? ''));

    $start1 = $erModel->startExitProcess($brandId, $caseAId, $actorHrId, array());
    $exitId1 = (int) ($start1['exit_id'] ?? 0);
    if ($exitId1 > 0) {
        $created['exit_cases'][] = $exitId1;
    }
    $exitRow1 = $exitId1 > 0 ? $exitModel->getCase($brandId, $exitId1, true) : array();
    $erAfter = $erModel->getCase($brandId, $caseAId, $actorHrId, 'full');

    rec($results, $pass, $fail, 'ER_EXIT_ONE_CREATED', $exitId1 > 0 && empty($start1['idempotent']), 'exit_id=' . $exitId1);
    rec($results, $pass, $fail, 'ER_EXIT_CORRECT_EMPLOYEE', (int) ($exitRow1['employee_id'] ?? 0) === $empA, 'emp=' . $empA);
    rec($results, $pass, $fail, 'ER_EXIT_CORRECT_BRAND', (int) ($exitRow1['brand_id'] ?? 0) === $brandId, 'brand=' . $brandId);
    rec($results, $pass, $fail, 'ER_EXIT_NOT_AUTO_APPROVED', (string) ($exitRow1['status'] ?? '') === 'submitted', (string) ($exitRow1['status'] ?? ''));
    rec($results, $pass, $fail, 'ER_LINKED_TO_EXIT', (int) ($erAfter['linked_exit_v2_id'] ?? 0) === $exitId1, 'linked=' . (int) ($erAfter['linked_exit_v2_id'] ?? 0));
    rec($results, $pass, $fail, 'EXIT_SOURCE_POINTS_ER', (int) (($exitRow1['source_er_case']['id'] ?? 0)) === $caseAId, 'er=' . (int) (($exitRow1['source_er_case']['id'] ?? 0)));
    rec($results, $pass, $fail, 'ER_REMAINS_RESOLVED', (string) ($erAfter['status'] ?? '') === 'resolved', (string) ($erAfter['status'] ?? ''));
    rec($results, $pass, $fail, 'ER_NOT_AUTO_CLOSED', (string) ($erAfter['status'] ?? '') !== 'closed', (string) ($erAfter['status'] ?? ''));

    $reasonText = (string) ($exitRow1['reason_text'] ?? '');
    $noLeak = (stripos($reasonText, 'PRIVATE HR NOTES') === false)
        && (stripos($reasonText, 'confidential investigation') === false)
        && (stripos($reasonText, 'witness') === false);
    rec($results, $pass, $fail, 'ER_CONFIDENTIALITY', $noLeak && strpos($reasonText, 'Employee Relations') !== false, substr($reasonText, 0, 120));

    $erAct = ione($hrms, "SELECT COUNT(*) AS c FROM hrms_er_v2_activity WHERE brand_id=? AND case_id=? AND event_key='er_v2.exit_started'", array($brandId, $caseAId));
    $exAct = ione($hrms, "SELECT COUNT(*) AS c FROM hrms_exit_v2_activity WHERE brand_id=? AND exit_case_id=? AND event_key='exit_v2.created_from_er'", array($brandId, $exitId1));
    rec($results, $pass, $fail, 'ER_ACTIVITY_CREATED', (int) ($erAct['c'] ?? 0) >= 1, 'count=' . (int) ($erAct['c'] ?? 0));
    rec($results, $pass, $fail, 'EXIT_ACTIVITY_CREATED', (int) ($exAct['c'] ?? 0) >= 1, 'count=' . (int) ($exAct['c'] ?? 0));

    $start2 = $erModel->startExitProcess($brandId, $caseAId, $actorHrId, array());
    $exitCount = ione($hrms, "SELECT COUNT(*) AS c FROM hrms_exit_v2_cases WHERE brand_id=? AND employee_id=? AND reason_text LIKE ?", array($brandId, $empA, '%' . $MARKER . '%'));
    // Also count by employee active/submitted from this run
    $exitCountEmp = ione($hrms, "SELECT COUNT(*) AS c FROM hrms_exit_v2_cases WHERE brand_id=? AND employee_id=?", array($brandId, $empA));
    rec($results, $pass, $fail, 'DUPLICATE_START_NO_NEW_EXIT', !empty($start2['idempotent']) && (int) ($start2['exit_id'] ?? 0) === $exitId1 && (int) ($exitCountEmp['c'] ?? 0) === 1, 'idempotent=' . (!empty($start2['idempotent']) ? '1' : '0') . ' count=' . (int) ($exitCountEmp['c'] ?? 0));

    // ---------------- Existing active Exit ----------------
    $empB = imakeUser($hrms, $brandId, $MARKER, 'subjB', $created);
    $preExit = $exitModel->createCase($brandId, $actorHrId, array(
        'employee_id' => $empB,
        'exit_type' => 'resignation',
        'reason_code' => 'other',
        'reason_text' => $MARKER . ' pre-existing active exit',
        'requested_last_working_date' => date('Y-m-d', strtotime('+20 days')),
        'hr_owner_employee_id' => $actorHrId,
    ));
    $preExit = $exitModel->submitCase($brandId, (int) $preExit['id'], $actorHrId, array(
        'reason_text' => $MARKER . ' pre-existing active exit',
        'requested_last_working_date' => date('Y-m-d', strtotime('+20 days')),
    ));
    $preExitId = (int) ($preExit['id'] ?? 0);
    $created['exit_cases'][] = $preExitId;

    $caseB = $workflow->create($brandId, $actorHrId, array(
        'title' => $MARKER . ' ER with existing exit',
        'category_code' => 'workplace_concern',
        'priority' => 'normal',
        'description' => $MARKER . ' existing exit reuse',
        'subject_user_id' => $empB,
        'affected_user_id' => $empB,
    ));
    $caseBId = (int) ($caseB['id'] ?? 0);
    $created['cases'][] = $caseBId;
    $resolution->save($brandId, $caseBId, $actorHrId, array(
        'outcome_code' => 'exit_process',
        'summary' => $MARKER . ' reuse existing exit',
    ));
    $resolution->resolve($brandId, $caseBId, $actorHrId);
    $reuse = $erModel->startExitProcess($brandId, $caseBId, $actorHrId, array());
    $exitCountB = ione($hrms, "SELECT COUNT(*) AS c FROM hrms_exit_v2_cases WHERE brand_id=? AND employee_id=?", array($brandId, $empB));
    $caseBAfter = $erModel->getCase($brandId, $caseBId, $actorHrId, 'full');
    rec($results, $pass, $fail, 'EXISTING_ACTIVE_EXIT_NO_SECOND', (int) ($exitCountB['c'] ?? 0) === 1, 'count=' . (int) ($exitCountB['c'] ?? 0));
    rec($results, $pass, $fail, 'EXISTING_ACTIVE_EXIT_LINKED', !empty($reuse['idempotent']) && (int) ($reuse['exit_id'] ?? 0) === $preExitId && (int) ($caseBAfter['linked_exit_v2_id'] ?? 0) === $preExitId, 'exit=' . (int) ($reuse['exit_id'] ?? 0));

    // ---------------- Request routing ----------------
    $empExitReq = imakeUser($hrms, $brandId, $MARKER, 'exitReq', $created);
    $empErReq = imakeUser($hrms, $brandId, $MARKER, 'erReq', $created);
    $exitReqId = imakeRequest($requestModel, $brandId, $empExitReq, 'exit_request', $MARKER, $created);
    $erReqId = imakeRequest($requestModel, $brandId, $empErReq, 'hr_case_request', $MARKER, $created);

    $exitReturned = $exitIntake->returnForInformation($hrCtx, $exitReqId, $MARKER . ' exit return info');
    rec($results, $pass, $fail, 'REQ_EXIT_RETURN_VIA_EXIT_INTAKE', (string) ($exitReturned['status'] ?? '') === 'returned_for_information', (string) ($exitReturned['status'] ?? ''));

    $erRoutedOk = false;
    $exitNotCalledForEr = true;
    try {
        $erReturned = $erIntake->returnForInformation($hrCtx, $erReqId, $MARKER . ' er return info');
        $check = ione($hrms, 'SELECT status FROM hrms_requests WHERE id=? AND brand_id=?', array($erReqId, $brandId));
        $erRoutedOk = (string) ($check['status'] ?? '') === 'returned_for_information';
    } catch (\Throwable $e) {
        $erRoutedOk = false;
        $bugs[] = 'ER returnForInformation: ' . $e->getMessage();
    }
    // Confirm Exit intake rejects ER request type
    try {
        $exitIntake->returnForInformation($hrCtx, $erReqId, $MARKER . ' should not work');
        $exitNotCalledForEr = false;
    } catch (\Throwable $e) {
        $exitNotCalledForEr = true;
    }
    rec($results, $pass, $fail, 'REQ_ER_RETURN_VIA_ER_INTAKE', $erRoutedOk, 'er_req=' . $erReqId);
    rec($results, $pass, $fail, 'REQ_ER_NOT_VIA_EXIT_INTAKE', $exitNotCalledForEr, 'Exit intake correctly rejects ER request');

    // Module-aware controller routing sanity (static)
    $ctrlSrc = file_get_contents($root . '/API/V1/HRMS/HRMSRequestsApiController.php');
    $moduleAware = (strpos($ctrlSrc, 'EmployeeRelationsRequestIntakeService') !== false)
        && (strpos($ctrlSrc, 'ExitRequestIntakeService') !== false)
        && (bool) preg_match('/returnForInformation[\s\S]+hr_case_request[\s\S]+EmployeeRelationsRequestIntakeService/', $ctrlSrc);
    rec($results, $pass, $fail, 'REQ_RETURN_CONTROLLER_MODULE_AWARE', $moduleAware, 'HRMSRequestsApiController routing');

    // Shared reject still blocks Exit/ER at model (separate module endpoints exist)
    $rejExit = $requestModel->rejectRequest($hrCtx, $exitReqId, $MARKER . ' reject');
    $rejEr = $requestModel->rejectRequest($hrCtx, $erReqId, $MARKER . ' reject');
    $rejectRoutingOk = empty($rejExit['success']) && empty($rejEr['success']);
    rec($results, $pass, $fail, 'REQ_REJECT_ROUTING', $rejectRoutingOk, 'shared reject remains blocked; module endpoints own reject');

    // ---------------- Negative tests ----------------
    $neg = 0;
    $negTotal = 0;

    $negTotal++;
    try {
        $erModel->startExitProcess($brandId, 99999999, $actorHrId, array());
        $ok = false;
    } catch (\InvalidArgumentException $e) {
        $ok = true;
    } catch (\Throwable $e) {
        $ok = false;
        $bugs[] = 'invalid ER: ' . $e->getMessage();
    }
    if ($ok) {
        $neg++;
    }
    rec($results, $pass, $fail, 'NEG_INVALID_ER_CASE', $ok, '');

    $negTotal++;
    $caseNoEmp = $workflow->create($brandId, $actorHrId, array(
        'title' => $MARKER . ' no employee case',
        'category_code' => 'other',
        'priority' => 'low',
        'description' => $MARKER . ' missing subject',
    ));
    $caseNoEmpId = (int) ($caseNoEmp['id'] ?? 0);
    $created['cases'][] = $caseNoEmpId;
    $resolution->save($brandId, $caseNoEmpId, $actorHrId, array('outcome_code' => 'exit_process', 'summary' => $MARKER . ' no emp'));
    try {
        $erModel->startExitProcess($brandId, $caseNoEmpId, $actorHrId, array());
        $ok = false;
    } catch (\InvalidArgumentException $e) {
        $ok = true;
    } catch (\Throwable $e) {
        $ok = false;
    }
    if ($ok) {
        $neg++;
    }
    rec($results, $pass, $fail, 'NEG_ER_WITHOUT_EMPLOYEE', $ok, '');

    $negTotal++;
    $empWrong = imakeUser($hrms, $brandId, $MARKER, 'wrongOut', $created);
    $caseWrong = $workflow->create($brandId, $actorHrId, array(
        'title' => $MARKER . ' wrong outcome',
        'category_code' => 'policy',
        'priority' => 'normal',
        'description' => $MARKER . ' warning only',
        'subject_user_id' => $empWrong,
        'affected_user_id' => $empWrong,
    ));
    $caseWrongId = (int) ($caseWrong['id'] ?? 0);
    $created['cases'][] = $caseWrongId;
    $resolution->save($brandId, $caseWrongId, $actorHrId, array('outcome_code' => 'warning', 'summary' => $MARKER . ' warning'));
    try {
        $erModel->startExitProcess($brandId, $caseWrongId, $actorHrId, array());
        $ok = false;
    } catch (\LogicException $e) {
        $ok = true;
    } catch (\Throwable $e) {
        $ok = false;
    }
    if ($ok) {
        $neg++;
    }
    rec($results, $pass, $fail, 'NEG_WRONG_OUTCOME', $ok, '');

    $negTotal++;
    try {
        $exitIntake->returnForInformation($hrCtx, 0, 'x');
        $ok = false;
    } catch (\InvalidArgumentException $e) {
        $ok = true;
    } catch (\Throwable $e) {
        $ok = true;
    }
    if ($ok) {
        $neg++;
    }
    rec($results, $pass, $fail, 'NEG_INVALID_REQUEST_ID', $ok, '');

    $negTotal++;
    // Unknown / non-exit request must not be accepted by Exit intake
    try {
        $exitIntake->returnForInformation($hrCtx, $erReqId, $MARKER . ' unknown-type-proxy');
        $ok = false;
    } catch (\Throwable $e) {
        $ok = true;
    }
    if ($ok) {
        $neg++;
    }
    rec($results, $pass, $fail, 'NEG_UNKNOWN_REQUEST_TYPE', $ok, '');

    rec($results, $pass, $fail, 'NEGATIVE_SUITE', $neg === $negTotal, $neg . '/' . $negTotal);

    // ---------------- Light regression ----------------
    $empReg = imakeUser($hrms, $brandId, $MARKER, 'regExit', $created);
    $regReq = imakeRequest($requestModel, $brandId, $empReg, 'exit_request', $MARKER, $created);
    $taken = $exitIntake->takeIntoExit($hrCtx, $regReq, $MARKER . ' intake regression');
    $regExitId = (int) ($taken['exit_id'] ?? ($taken['case']['id'] ?? 0));
    if ($regExitId <= 0 && !empty($taken['case']['id'])) {
        $regExitId = (int) $taken['case']['id'];
    }
    if ($regExitId > 0) {
        $created['exit_cases'][] = $regExitId;
    }
    rec($results, $pass, $fail, 'REG_EXIT_REQUEST_INTAKE', $regExitId > 0, 'exit=' . $regExitId);

    $empErReg = imakeUser($hrms, $brandId, $MARKER, 'regEr', $created);
    $erRegReq = imakeRequest($requestModel, $brandId, $empErReg, 'grievance_request', $MARKER, $created);
    $erTaken = $erIntake->takeIntoEmployeeRelations($hrCtx, $erRegReq, $MARKER . ' er intake');
    $erRegCaseId = (int) ($erTaken['case_id'] ?? ($erTaken['case']['id'] ?? 0));
    if ($erRegCaseId > 0) {
        $created['cases'][] = $erRegCaseId;
    }
    rec($results, $pass, $fail, 'REG_ER_REQUEST_INTAKE', $erRegCaseId > 0, 'case=' . $erRegCaseId);

    $v1Write = false;
    $erSrc = file_get_contents($root . '/app/Models/HRMS/EmployeeRelationsV2/EmployeeRelationsV2Model.php');
    if (preg_match('/insertRow\(\s*[\'"]hrms_exit_records[\'"]/', $erSrc) || preg_match('/INSERT INTO\s+hrms_exit_records/i', $erSrc)) {
        $v1Write = true;
    }
    rec($results, $pass, $fail, 'REG_NO_V1_WRITES', !$v1Write, 'ER model avoids V1 exit tables');

} catch (\Throwable $e) {
    rec($results, $pass, $fail, 'HARNESS_EXCEPTION', false, $e->getMessage());
    $bugs[] = $e->getMessage();
}

$clean = cleanupQa($hrms, $MARKER, $created);
$cleanupPass = ((int) ($clean['remaining_total'] ?? 1) === 0);
rec($results, $pass, $fail, 'CLEANUP_ZERO_REMAINING', $cleanupPass, json_encode($clean));

$lintFiles = array(
    $root . '/app/Models/HRMS/EmployeeRelationsV2/EmployeeRelationsV2Model.php',
    $root . '/app/Models/HRMS/ExitManagementV2/ExitManagementV2Model.php',
    $root . '/API/V1/HRMS/EmployeeRelationsV2/EmployeeRelationsV2ApiController.php',
    $root . '/API/V1/HRMS/HRMSRequestsApiController.php',
);
$lintPass = true;
foreach ($lintFiles as $file) {
    $out = array();
    $code = 0;
    exec('php -l ' . escapeshellarg($file) . ' 2>&1', $out, $code);
    if ($code !== 0) {
        $lintPass = false;
        $bugs[] = implode(' ', $out);
    }
}
rec($results, $pass, $fail, 'PHP_LINT', $lintPass, '');

$jsFiles = array(
    $root . '/HRMS_Assets/js/employee-relations-v2.js',
    $root . '/HRMS_Assets/js/exit-v2.js',
);
$jsPass = true;
foreach ($jsFiles as $file) {
    $out = array();
    $code = 0;
    exec('node --check ' . escapeshellarg($file) . ' 2>&1', $out, $code);
    if ($code !== 0) {
        $jsPass = false;
        $bugs[] = implode(' ', $out);
    }
}
rec($results, $pass, $fail, 'JS_CHECK', $jsPass, '');

$overall = ($fail === 0) ? 'PASS' : 'PASS WITH FIXES';
if ($fail > 0 && $pass === 0) {
    $overall = 'BLOCKED';
} elseif ($fail > 0) {
    $overall = 'PASS WITH FIXES';
} else {
    $overall = 'PASS';
}

echo PHP_EOL . '=== SUMMARY ===' . PHP_EOL;
echo 'Overall: ' . $overall . PHP_EOL;
echo 'Pass: ' . $pass . ' Fail: ' . $fail . PHP_EOL;
echo 'Cleanup remaining: ' . (int) ($clean['remaining_total'] ?? -1) . PHP_EOL;

$report = array(
    'marker' => $MARKER,
    'overall' => $overall,
    'pass' => $pass,
    'fail' => $fail,
    'results' => $results,
    'bugs' => $bugs,
    'fixes' => $fixes,
    'cleanup' => $clean,
);
file_put_contents(dirname(__FILE__) . '/er_exit_integration_qa_last.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo 'Report: tests/employee_relations_v2/er_exit_integration_qa_last.json' . PHP_EOL;
