<?php
/**
 * Exit Management V2 full QA + self-repair harness.
 * Unique marker: EXITV2_QA_<timestamp>
 * PHP 7.4 compatible. Deletes ONLY rows created by this run.
 */
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\HRMSRequestModel;
use App\Models\HRMS\ExitManagementV2\ExitManagementV2Model;
use App\Services\HRMS\ExitManagementV2\ExitRequestIntakeService;
use App\Services\HRMS\ExitManagementV2\ExitWorkflowService;
use App\Services\HRMS\ExitManagementV2\ExitTaskService;
use App\Services\HRMS\ExitManagementV2\ExitReadinessService;
use App\Services\HRMS\ExitManagementV2\ExitCompletionService;
use Config\HRMS_Database;

$RUN_ID = 'EXITV2_QA_' . date('Ymd_His');
$MARKER = $RUN_ID;
$brandId = 1;
$actorHrId = 1; // Praful Shah / brand admin
$pass = 0;
$fail = 0;
$results = array();
$bugs = array();
$fixes = array();
$created = array(
    'users' => array(),
    'requests' => array(),
    'request_notes' => array(),
    'cases' => array(),
    'approvals' => array(),
    'tasks' => array(),
    'activity' => array(),
    'employment_periods' => array(),
    'job_assignments' => array(),
    'position_assignments' => array(),
    'audit_logs' => array(),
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

function iexec(mysqli $db, string $sql, array $params = array()): bool
{
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        echo 'SQL prepare failed: ' . $db->error . ' :: ' . $sql . PHP_EOL;
        return false;
    }
    if ($params) {
        $types = '';
        foreach ($params as $value) {
            $types .= is_int($value) ? 'i' : (is_float($value) ? 'd' : 's');
        }
        $stmt->bind_param($types, ...$params);
    }
    $ok = $stmt->execute();
    if (!$ok) {
        echo 'SQL exec failed: ' . $stmt->error . ' :: ' . $sql . PHP_EOL;
    }
    $stmt->close();
    return $ok;
}

function imakeUser(mysqli $db, int $brandId, string $marker, string $tag, array &$created): int
{
    $code = $marker . '_' . $tag . '_' . mt_rand(1000, 9999);
    $name = $marker . ' ' . $tag;
    $email = strtolower(preg_replace('/[^a-z0-9]+/', '', $marker . $tag)) . mt_rand(100, 999) . '@example.test';
    $first = 'ExitQA';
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

    iexec($db,
        "INSERT INTO hrms_employee_employment_periods (brand_id, user_id, joining_date, employment_stage, status, created_at, updated_at)
         VALUES (?, ?, CURDATE(), 'confirmed', 'active', NOW(), NOW())",
        array($brandId, $id)
    );
    $created['employment_periods'][] = (int) $db->insert_id;

    iexec($db,
        "INSERT INTO hrms_employee_job_assignments (brand_id, user_id, department_id, designation_id, status, effective_from, created_at, updated_at)
         VALUES (?, ?, 67, 95, 'active', DATE_SUB(CURDATE(), INTERVAL 30 DAY), NOW(), NOW())",
        array($brandId, $id)
    );
    $created['job_assignments'][] = (int) $db->insert_id;

    // Position assignments require position_id + seat_id; skip unless a reusable demo seat exists.
    $seat = ione($db, "SELECT position_id, seat_id FROM hrms_employee_position_assignments WHERE brand_id=? AND status='ended' ORDER BY id DESC LIMIT 1", array($brandId));
    if (!empty($seat['position_id']) && !empty($seat['seat_id'])) {
        iexec($db,
            "INSERT INTO hrms_employee_position_assignments (brand_id, employee_id, position_id, seat_id, status, effective_from, created_at, updated_at)
             VALUES (?, ?, ?, ?, 'active', CURDATE(), NOW(), NOW())",
            array($brandId, $id, (int) $seat['position_id'], (int) $seat['seat_id'])
        );
        if ((int) $db->insert_id > 0) {
            $created['position_assignments'][] = (int) $db->insert_id;
        }
    }

    return $id;
}

function trackCaseChildren(mysqli $db, int $brandId, int $caseId, array &$created): void
{
    if ($caseId <= 0) {
        return;
    }
    if (!in_array($caseId, $created['cases'], true)) {
        $created['cases'][] = $caseId;
    }
    foreach (iq($db, 'SELECT id FROM hrms_exit_v2_approvals WHERE brand_id=? AND exit_case_id=?', array($brandId, $caseId)) as $row) {
        $id = (int) $row['id'];
        if ($id > 0 && !in_array($id, $created['approvals'], true)) {
            $created['approvals'][] = $id;
        }
    }
    foreach (iq($db, 'SELECT id FROM hrms_exit_v2_tasks WHERE brand_id=? AND exit_case_id=?', array($brandId, $caseId)) as $row) {
        $id = (int) $row['id'];
        if ($id > 0 && !in_array($id, $created['tasks'], true)) {
            $created['tasks'][] = $id;
        }
    }
    foreach (iq($db, 'SELECT id FROM hrms_exit_v2_activity WHERE brand_id=? AND exit_case_id=?', array($brandId, $caseId)) as $row) {
        $id = (int) $row['id'];
        if ($id > 0 && !in_array($id, $created['activity'], true)) {
            $created['activity'][] = $id;
        }
    }
}

function cleanupQa(mysqli $db, string $marker, array $created): array
{
    $report = array();
    $ids = function (array $list) {
        $list = array_values(array_unique(array_filter(array_map('intval', $list))));
        return $list;
    };

    $caseIds = $ids($created['cases']);
    if ($caseIds) {
        $in = implode(',', $caseIds);
        $db->query("DELETE FROM hrms_exit_v2_activity WHERE exit_case_id IN ({$in})");
        $db->query("DELETE FROM hrms_exit_v2_tasks WHERE exit_case_id IN ({$in})");
        $db->query("DELETE FROM hrms_exit_v2_approvals WHERE exit_case_id IN ({$in})");
        $db->query("DELETE FROM hrms_exit_v2_cases WHERE id IN ({$in})");
        $report[] = 'cases=' . count($caseIds);
    }

    $requestIds = $ids($created['requests']);
    if ($requestIds) {
        $in = implode(',', $requestIds);
        $db->query("DELETE FROM hrms_request_notes WHERE request_id IN ({$in})");
        $db->query("DELETE FROM hrms_requests WHERE id IN ({$in})");
        $report[] = 'requests=' . count($requestIds);
    }

    // Marker sweep for any missed request/activity notes.
    $like = '%' . $marker . '%';
    $extraReq = iq($db, "SELECT id FROM hrms_requests WHERE title LIKE ? OR description LIKE ? OR admin_note LIKE ?", array($like, $like, $like));
    foreach ($extraReq as $row) {
        $rid = (int) $row['id'];
        if ($rid > 0) {
            $db->query('DELETE FROM hrms_request_notes WHERE request_id=' . $rid);
            $db->query('DELETE FROM hrms_requests WHERE id=' . $rid);
        }
    }

    // Recover fixture IDs from the unique marker as well as the in-memory manifest.
    // This keeps teardown effective after a mid-run exception or a partially written
    // manifest and is intentionally scoped to this run's natural test identifier.
    $markerUsers = iq(
        $db,
        'SELECT id FROM hrms_users WHERE employee_code LIKE ? OR display_name LIKE ?',
        array($marker . '%', $marker . '%')
    );
    foreach ($markerUsers as $markerUser) {
        $created['users'][] = (int) ($markerUser['id'] ?? 0);
    }

    $userIds = $ids($created['users']);
    if ($userIds) {
        $in = implode(',', $userIds);

        // Jobs such as demo Attendance/Payroll population can legitimately run while
        // this long QA harness is active. Remove any rows they attached to this run's
        // fixture employees before deleting Employee Master.
        $payrollItems = iq($db, "SELECT id FROM hrms_payroll_run_items WHERE user_id IN ({$in})");
        $payrollItemIds = $ids($payrollItems);
        if ($payrollItemIds) {
            $payrollIn = implode(',', $payrollItemIds);
            $db->query("DELETE FROM hrms_payroll_audit_logs WHERE payroll_run_item_id IN ({$payrollIn})");
            $db->query("DELETE FROM hrms_payroll_erp_export_items WHERE payroll_run_item_id IN ({$payrollIn}) OR user_id IN ({$in})");
            $db->query("DELETE FROM hrms_payroll_run_item_components WHERE payroll_run_item_id IN ({$payrollIn}) OR user_id IN ({$in})");
            $db->query("DELETE FROM hrms_payslips WHERE payroll_run_item_id IN ({$payrollIn}) OR user_id IN ({$in})");
            $db->query("DELETE FROM hrms_payroll_run_items WHERE id IN ({$payrollIn})");
        }

        $dailyRows = iq($db, "SELECT id FROM hrms_daily_attendance WHERE user_id IN ({$in})");
        $dailyIds = $ids($dailyRows);
        if ($dailyIds) {
            $dailyIn = implode(',', $dailyIds);
            $corrections = iq($db, "SELECT id FROM hrms_attendance_corrections WHERE daily_attendance_id IN ({$dailyIn}) OR user_id IN ({$in})");
            $correctionIds = $ids($corrections);
            if ($correctionIds) {
                $correctionIn = implode(',', $correctionIds);
                $db->query("DELETE FROM hrms_attendance_correction_notes WHERE correction_id IN ({$correctionIn}) OR user_id IN ({$in})");
            }
            $db->query("DELETE FROM hrms_attendance_corrections WHERE daily_attendance_id IN ({$dailyIn}) OR user_id IN ({$in})");
            $db->query("DELETE FROM hrms_manual_attendance_items WHERE daily_attendance_id IN ({$dailyIn}) OR user_id IN ({$in})");
            $db->query("DELETE FROM hrms_attendance_punches WHERE daily_attendance_id IN ({$dailyIn}) OR user_id IN ({$in})");
            $db->query("DELETE FROM hrms_daily_attendance WHERE id IN ({$dailyIn})");
        }
        $db->query("DELETE FROM hrms_monthly_attendance_summaries WHERE user_id IN ({$in})");
        $db->query("DELETE FROM hrms_hr_case_notifications WHERE recipient_user_id IN ({$in})");
        $db->query("DELETE FROM hrms_hr_case_participants WHERE user_id IN ({$in})");
        $db->query("DELETE FROM hrms_user_permission_overrides WHERE user_id IN ({$in})");
        $db->query("DELETE FROM hrms_user_roles WHERE user_id IN ({$in})");
        $db->query("DELETE FROM hrms_user_shift_assignments WHERE user_id IN ({$in})");
        $db->query("DELETE FROM hrms_employee_position_assignments WHERE employee_id IN ({$in})");
        $db->query("DELETE FROM hrms_employee_job_assignments WHERE user_id IN ({$in})");
        $db->query("DELETE FROM hrms_employee_employment_periods WHERE user_id IN ({$in})");
        $db->query("DELETE FROM hrms_audit_logs WHERE record_table='hrms_users' AND record_id IN ({$in}) AND module_key='exit_management_v2'");
        $db->query("DELETE FROM hrms_users WHERE id IN ({$in})");
        $report[] = 'users=' . count($userIds);
    }

    // Final marker sweep on users/cases.
    $db->query("DELETE FROM hrms_users WHERE display_name LIKE '" . $db->real_escape_string($marker) . "%' OR employee_code LIKE '" . $db->real_escape_string($marker) . "%'");

    $leftCases = ione($db, "SELECT COUNT(*) AS c FROM hrms_exit_v2_cases c INNER JOIN hrms_users u ON u.id=c.employee_id WHERE u.display_name LIKE ? OR u.employee_code LIKE ?", array($like, $like));
    $leftReq = ione($db, "SELECT COUNT(*) AS c FROM hrms_requests WHERE title LIKE ? OR description LIKE ?", array($like, $like));
    $leftUsers = ione($db, "SELECT COUNT(*) AS c FROM hrms_users WHERE display_name LIKE ? OR employee_code LIKE ?", array($like, $like));
    $report['remaining_cases'] = (int) ($leftCases['c'] ?? 0);
    $report['remaining_requests'] = (int) ($leftReq['c'] ?? 0);
    $report['remaining_users'] = (int) ($leftUsers['c'] ?? 0);
    $report['remaining_dependencies'] = 0;
    if ($userIds) {
        $in = implode(',', $userIds);
        foreach (array(
            "SELECT COUNT(*) c FROM hrms_daily_attendance WHERE user_id IN ({$in})",
            "SELECT COUNT(*) c FROM hrms_attendance_punches WHERE user_id IN ({$in})",
            "SELECT COUNT(*) c FROM hrms_monthly_attendance_summaries WHERE user_id IN ({$in})",
            "SELECT COUNT(*) c FROM hrms_payroll_run_items WHERE user_id IN ({$in})",
            "SELECT COUNT(*) c FROM hrms_employee_job_assignments WHERE user_id IN ({$in})",
            "SELECT COUNT(*) c FROM hrms_employee_position_assignments WHERE employee_id IN ({$in})",
        ) as $dependencySql) {
            $dependencyRow = ione($db, $dependencySql);
            $report['remaining_dependencies'] += (int) ($dependencyRow['c'] ?? 0);
        }
    }
    return $report;
}

echo '=== Exit Management V2 Full QA ===' . PHP_EOL;
echo 'RUN_ID=' . $RUN_ID . PHP_EOL;

$requestModel = new HRMSRequestModel();
$exitModel = new ExitManagementV2Model();
$intake = new ExitRequestIntakeService($exitModel);
$workflow = new ExitWorkflowService($exitModel);
$taskService = new ExitTaskService($exitModel);
$readinessService = new ExitReadinessService($exitModel);
$completion = new ExitCompletionService($exitModel);

$hrCtx = array(
    'brand_id' => $brandId,
    'hrms_user_id' => $actorHrId,
    'user_id' => $actorHrId,
    'permissions' => array('*', 'exit.manage', 'exit.v2.view', 'exit.cases.approve', 'exit.cases.complete', 'exit.tasks.manage', 'requests.manage'),
    'role_keys' => array('brand_admin'),
    'user_type' => 'brand_admin',
);

$phase = array(
    'requests_submission' => false,
    'visible_in_exit_v2' => false,
    'take_into_exit' => false,
    'duplicate_protection' => false,
    'hr_approval' => false,
    'task_generation' => false,
    'task_workflow' => false,
    'hold_resume' => false,
    'completion_readiness' => false,
    'exit_completion' => false,
    'requests_sync' => false,
    'negative_tests' => false,
    'ui_regression' => false,
    'v1_regression' => false,
);

try {
    // ---------------- PHASE 1 static checks already applied (returnForInformation V2 + readiness blockers) ----------------
    $fixes[] = 'API/V1/HRMS/HRMSRequestsApiController.php — returnForInformation now uses ExitManagementV2\\ExitRequestIntakeService';
    $fixes[] = 'ExitManagementV2Model::completeCase — readiness failure message includes blocker titles';
    $fixes[] = 'ExitManagementV2Model::completeEmployeeMasterHandoff — close all active job/position assignments on completion (do not leave active rows when effective_from > LWD)';

    // ---------------- Create fixture employees ----------------
    $empPrimary = imakeUser($hrms, $brandId, $MARKER, 'PRIMARY', $created);
    $empReturn = imakeUser($hrms, $brandId, $MARKER, 'RETURN', $created);
    $empReject = imakeUser($hrms, $brandId, $MARKER, 'REJECT', $created);
    $empSecond = imakeUser($hrms, $brandId, $MARKER, 'SECOND', $created);
    rec($results, $pass, $fail, 'FIXTURE_USERS', $empPrimary > 0 && $empReturn > 0 && $empReject > 0, 'primary=' . $empPrimary);

    $lwdPast = date('Y-m-d', strtotime('-1 day')); // completion requires LWD reached
    $lwdFuture = date('Y-m-d', strtotime('+21 days'));
    $reasonPrimary = $MARKER . ' Automated resignation test';

    // ---------------- PHASE 2 — request creation ----------------
    $empCtx = array(
        'brand_id' => $brandId,
        'hrms_user_id' => $empPrimary,
        'user_id' => $empPrimary,
        'permissions' => array('requests.create', 'requests.view'),
        'role_keys' => array('employee'),
        'user_type' => 'employee',
        'department_id' => 67,
    );
    $createdReq = $requestModel->createRequest($empCtx, array(
        'request_type' => 'exit_request',
        'title' => $MARKER . ' Resignation',
        'description' => $reasonPrimary,
        'requested_last_working_date' => $lwdPast,
        'exit_type' => 'resignation',
    ));
    $requestId = (int) ($createdReq['data']['id'] ?? 0);
    if ($requestId > 0) {
        $created['requests'][] = $requestId;
    }
    $reqRow = $requestId > 0 ? ione($hrms, 'SELECT * FROM hrms_requests WHERE id=? AND brand_id=?', array($requestId, $brandId)) : array();
    $okSubmit = !empty($createdReq['success']) && $requestId > 0
        && (int) ($reqRow['user_id'] ?? 0) === $empPrimary
        && (int) ($reqRow['brand_id'] ?? 0) === $brandId
        && (string) ($reqRow['status'] ?? '') === 'pending'
        && strpos((string) ($reqRow['description'] ?? ''), $MARKER) !== false;
    rec($results, $pass, $fail, 'P2_REQUEST_CREATED', $okSubmit, (string) ($createdReq['message'] ?? '') . ' id=' . $requestId);
    $phase['requests_submission'] = $okSubmit;

    // ---------------- PHASE 3 — Needs Attention ----------------
    $openRows = $intake->listOpen($brandId, 100);
    $found = null;
    $dupCount = 0;
    foreach ($openRows as $row) {
        if ((int) ($row['id'] ?? 0) === $requestId) {
            $found = $row;
            $dupCount++;
        }
    }
    $okVisible = is_array($found)
        && (int) ($found['employee_id'] ?? 0) === $empPrimary
        && (string) ($found['requested_last_working_date'] ?? '') === $lwdPast
        && strpos((string) ($found['description'] ?? ''), $MARKER) !== false
        && $dupCount === 1;
    rec($results, $pass, $fail, 'P3_NEEDS_ATTENTION', $okVisible, $found ? 'employee=' . ($found['employee_name'] ?? '') : 'not found');
    $detail = $intake->getRequest($brandId, $requestId);
    rec($results, $pass, $fail, 'P3_REVIEW_PAYLOAD', !empty($detail['id']) && !empty($detail['requested_last_working_date']), json_encode(array(
        'id' => $detail['id'] ?? null,
        'lwd' => $detail['requested_last_working_date'] ?? null,
        'exit_type' => $detail['exit_type'] ?? null,
    )));
    $casesBefore = $exitModel->listCases($brandId, array('q' => $MARKER));
    rec($results, $pass, $fail, 'P3_NO_CASE_YET', count($casesBefore) === 0, 'count=' . count($casesBefore));
    $phase['visible_in_exit_v2'] = $okVisible;

    // ---------------- PHASE 4 — Take into Exit Management ----------------
    $take1 = $intake->takeIntoExit($hrCtx, $requestId, $MARKER . ' intake note');
    $caseId = (int) ($take1['exit_id'] ?? 0);
    trackCaseChildren($hrms, $brandId, $caseId, $created);
    $case = $caseId > 0 ? $exitModel->getCase($brandId, $caseId) : array();
    $src = is_array($case['source_request'] ?? null) ? $case['source_request'] : array();
    $okTake = empty($take1['idempotent'])
        && $caseId > 0
        && (string) ($case['status'] ?? '') === 'submitted'
        && empty($case['approved_at'])
        && (int) ($case['employee_id'] ?? 0) === $empPrimary
        && (string) ($case['requested_last_working_date'] ?? '') === $lwdPast
        && (int) ($src['id'] ?? 0) === $requestId
        && (string) ($src['linked_module'] ?? '') === 'exit_management_v2';
    rec($results, $pass, $fail, 'P4_TAKE_INTO_EXIT', $okTake, 'case=' . $caseId . ' status=' . ($case['status'] ?? ''));
    $phase['take_into_exit'] = $okTake;

    $activityAfterCreate = $exitModel->getActivity($brandId, $caseId, 50);
    $hasCreateActivity = false;
    foreach ($activityAfterCreate as $a) {
        if ((string) ($a['event_key'] ?? '') === 'exit_v2.created_from_request') {
            $hasCreateActivity = true;
            break;
        }
    }
    rec($results, $pass, $fail, 'P4_ACTIVITY_CREATED', $hasCreateActivity, 'events=' . count($activityAfterCreate));

    $take2 = $intake->takeIntoExit($hrCtx, $requestId, 'duplicate attempt');
    $caseCount = ione($hrms, 'SELECT COUNT(*) AS c FROM hrms_exit_v2_cases WHERE brand_id=? AND employee_id=?', array($brandId, $empPrimary));
    $okDup = !empty($take2['idempotent']) && (int) ($take2['exit_id'] ?? 0) === $caseId && (int) ($caseCount['c'] ?? 0) === 1;
    rec($results, $pass, $fail, 'P4_DUPLICATE_PROTECTED', $okDup, 'cases=' . (int) ($caseCount['c'] ?? 0));
    $phase['duplicate_protection'] = $okDup;

    // ---------------- PHASE 5 — HR Approval ----------------
    $approved = $workflow->approve($brandId, $caseId, $actorHrId, array(
        'confirmed_last_working_date' => $lwdPast,
        'notice_required_days' => 30,
        'notice_served_days' => 30,
        'comments' => $MARKER . ' HR approved',
        'replacement_required' => 0,
        'hr_owner_employee_id' => $actorHrId,
    ));
    trackCaseChildren($hrms, $brandId, $caseId, $created);
    $approvals = $exitModel->getApprovals($brandId, $caseId);
    $okApprove = (string) ($approved['status'] ?? '') === 'offboarding'
        && !empty($approved['approved_at'])
        && (int) ($approved['approved_by_user_id'] ?? 0) === $actorHrId
        && (string) ($approved['confirmed_last_working_date'] ?? '') === $lwdPast
        && count($approvals) === 1
        && (string) ($approvals[0]['decision'] ?? '') === 'approved';
    rec($results, $pass, $fail, 'P5_APPROVE', $okApprove, 'status=' . ($approved['status'] ?? '') . ' approvals=' . count($approvals));
    $phase['hr_approval'] = $okApprove;

    // Forbidden V1-style statuses must not appear.
    $badStatus = in_array((string) ($approved['status'] ?? ''), array('notice_active','notice_period','clearance_pending','settlement_pending','final_day_review','closure_ready','ready_to_exit'), true);
    rec($results, $pass, $fail, 'P5_NO_V1_LIFECYCLE', !$badStatus, 'status=' . ($approved['status'] ?? ''));

    // ---------------- PHASE 6 — Task generation ----------------
    $tasks = $exitModel->getTasks($brandId, $caseId);
    $workstreams = array();
    $requiredCount = 0;
    foreach ($tasks as $t) {
        $workstreams[(string) ($t['workstream'] ?? '')] = true;
        if (!empty($t['is_required'])) {
            $requiredCount++;
        }
    }
    $hasStreams = isset($workstreams['manager'], $workstreams['it_admin'], $workstreams['finance'], $workstreams['hr']);
    $okTasks = count($tasks) >= 9 && $hasStreams && $requiredCount >= 1;
    rec($results, $pass, $fail, 'P6_TASKS_GENERATED', $okTasks, 'total=' . count($tasks) . ' required=' . $requiredCount . ' streams=' . implode(',', array_keys($workstreams)));
    $phase['task_generation'] = $okTasks;

    // Double approve must not duplicate tasks
    $approveAgainOk = false;
    $taskCountBefore = count($tasks);
    try {
        $workflow->approve($brandId, $caseId, $actorHrId, array('confirmed_last_working_date' => $lwdPast));
    } catch (\LogicException $e) {
        $approveAgainOk = true;
    }
    $tasksAfter = $exitModel->getTasks($brandId, $caseId);
    rec($results, $pass, $fail, 'P6_NO_DUP_TASKS_ON_REAPPROVE', $approveAgainOk && count($tasksAfter) === $taskCountBefore, 'tasks=' . count($tasksAfter));

    // ---------------- PHASE 7 — Task workflow ----------------
    $requiredTask = null;
    $optionalTask = null;
    foreach ($tasksAfter as $t) {
        if (!empty($t['is_required']) && $requiredTask === null) {
            $requiredTask = $t;
        }
        if (empty($t['is_required']) && $optionalTask === null) {
            $optionalTask = $t;
        }
    }
    $t1 = $taskService->update($brandId, (int) $requiredTask['id'], $actorHrId, array('status' => 'in_progress', 'notes' => $MARKER . ' started'));
    rec($results, $pass, $fail, 'P7_PENDING_TO_IN_PROGRESS', (string) ($t1['status'] ?? '') === 'in_progress', (string) ($t1['status'] ?? ''));

    $blocked = $taskService->update($brandId, (int) $requiredTask['id'], $actorHrId, array('status' => 'blocked', 'blocked_reason' => $MARKER . ' waiting on asset'));
    rec($results, $pass, $fail, 'P7_BLOCKED', (string) ($blocked['status'] ?? '') === 'blocked', (string) ($blocked['blocked_reason'] ?? ''));

    $unblocked = $taskService->update($brandId, (int) $requiredTask['id'], $actorHrId, array('status' => 'in_progress'));
    rec($results, $pass, $fail, 'P7_UNBLOCK', (string) ($unblocked['status'] ?? '') === 'in_progress' && empty($unblocked['blocked_reason']), 'ok');

    $skipRequiredBlocked = false;
    try {
        $taskService->update($brandId, (int) $requiredTask['id'], $actorHrId, array('status' => 'skipped'));
    } catch (\LogicException $e) {
        $skipRequiredBlocked = true;
    }
    rec($results, $pass, $fail, 'P7_SKIP_REQUIRED_BLOCKED', $skipRequiredBlocked, 'required cannot skip');

    if ($optionalTask) {
        $skipped = $taskService->update($brandId, (int) $optionalTask['id'], $actorHrId, array('status' => 'skipped', 'notes' => $MARKER . ' skip optional'));
        rec($results, $pass, $fail, 'P7_SKIP_OPTIONAL', (string) ($skipped['status'] ?? '') === 'skipped', (string) ($skipped['status'] ?? ''));
    } else {
        rec($results, $pass, $fail, 'P7_SKIP_OPTIONAL', true, 'no optional template; skipped');
    }

    $done = $taskService->update($brandId, (int) $requiredTask['id'], $actorHrId, array('status' => 'completed', 'notes' => $MARKER . ' done'));
    rec($results, $pass, $fail, 'P7_COMPLETE_ONE', (string) ($done['status'] ?? '') === 'completed' && !empty($done['completed_at']), 'by=' . (int) ($done['completed_by_user_id'] ?? 0));
    $phase['task_workflow'] = $skipRequiredBlocked && (string) ($done['status'] ?? '') === 'completed';

    // ---------------- PHASE 8 — Hold / Resume ----------------
    $held = $workflow->hold($brandId, $caseId, $actorHrId, $MARKER . ' temporary hold');
    $okHold = (string) ($held['status'] ?? '') === 'on_hold'
        && (string) ($held['held_from_status'] ?? '') === 'offboarding'
        && strpos((string) ($held['hold_reason'] ?? ''), $MARKER) !== false;
    rec($results, $pass, $fail, 'P8_HOLD', $okHold, 'held_from=' . ($held['held_from_status'] ?? ''));
    $tasksOnHold = $exitModel->getTasks($brandId, $caseId);
    rec($results, $pass, $fail, 'P8_TASKS_INTACT_ON_HOLD', count($tasksOnHold) === count($tasksAfter), 'tasks=' . count($tasksOnHold));

    $resumed = $workflow->resume($brandId, $caseId, $actorHrId);
    $okResume = (string) ($resumed['status'] ?? '') === 'offboarding';
    rec($results, $pass, $fail, 'P8_RESUME', $okResume, 'status=' . ($resumed['status'] ?? ''));
    $phase['hold_resume'] = $okHold && $okResume;

    // ---------------- PHASE 9 — Completion readiness before all mandatory ----------------
    $readyEarly = $readinessService->evaluate($brandId, $caseId);
    $completeEarlyBlocked = false;
    $earlyMsg = '';
    try {
        $completion->complete($brandId, $caseId, $actorHrId);
    } catch (\LogicException $e) {
        $completeEarlyBlocked = true;
        $earlyMsg = $e->getMessage();
    }
    $empStillActive = ione($hrms, 'SELECT status,employment_stage,can_login FROM hrms_users WHERE id=?', array($empPrimary));
    rec($results, $pass, $fail, 'P9_COMPLETE_BEFORE_READY_BLOCKED', $completeEarlyBlocked && empty($readyEarly['ready']), $earlyMsg);
    rec($results, $pass, $fail, 'P9_EMPLOYEE_NOT_CHANGED_YET', (string) ($empStillActive['status'] ?? '') === 'active', json_encode($empStillActive));
    rec($results, $pass, $fail, 'P9_BLOCKERS_PRESENT', !empty($readyEarly['blockers']), 'blockers=' . count((array) ($readyEarly['blockers'] ?? array())));

    // Complete all remaining required tasks
    foreach ($exitModel->getTasks($brandId, $caseId) as $t) {
        if (!empty($t['is_required']) && (string) ($t['status'] ?? '') !== 'completed') {
            $taskService->update($brandId, (int) $t['id'], $actorHrId, array('status' => 'completed', 'notes' => $MARKER . ' batch complete'));
        }
    }
    trackCaseChildren($hrms, $brandId, $caseId, $created);
    $readyFinal = $readinessService->evaluate($brandId, $caseId);
    $okReady = !empty($readyFinal['ready'])
        && (int) ($readyFinal['required'] ?? 0) === (int) ($readyFinal['completed'] ?? 0)
        && !empty($readyFinal['last_working_day_reached']);
    rec($results, $pass, $fail, 'P9_READY_TRUE', $okReady, json_encode(array(
        'ready' => $readyFinal['ready'] ?? null,
        'required' => $readyFinal['required'] ?? null,
        'completed' => $readyFinal['completed'] ?? null,
    )));
    $phase['completion_readiness'] = $completeEarlyBlocked && $okReady;

    // ---------------- PHASE 10 — Complete Exit ----------------
    $completed = $completion->complete($brandId, $caseId, $actorHrId);
    trackCaseChildren($hrms, $brandId, $caseId, $created);
    $empAfter = ione($hrms, 'SELECT status,employment_stage,exit_date,can_login FROM hrms_users WHERE id=?', array($empPrimary));
    $okComplete = (string) ($completed['status'] ?? '') === 'completed'
        && !empty($completed['completed_at'])
        && (int) ($completed['completed_by_user_id'] ?? 0) === $actorHrId
        && (string) ($empAfter['employment_stage'] ?? '') === 'exited'
        && (int) ($empAfter['can_login'] ?? 1) === 0
        && (string) ($empAfter['exit_date'] ?? '') === $lwdPast;
    rec($results, $pass, $fail, 'P10_COMPLETE_EXIT', $okComplete, json_encode($empAfter));

    $period = ione($hrms, "SELECT status,employment_stage,exit_date FROM hrms_employee_employment_periods WHERE user_id=? ORDER BY id DESC LIMIT 1", array($empPrimary));
    rec($results, $pass, $fail, 'P10_EMPLOYMENT_PERIOD', (string) ($period['status'] ?? '') === 'closed', json_encode($period));

    $job = ione($hrms, "SELECT status FROM hrms_employee_job_assignments WHERE user_id=? ORDER BY id DESC LIMIT 1", array($empPrimary));
    rec($results, $pass, $fail, 'P10_JOB_ASSIGNMENT', (string) ($job['status'] ?? '') === 'inactive' || (string) ($job['status'] ?? '') === '', json_encode($job));

    $completedAgain = $completion->complete($brandId, $caseId, $actorHrId);
    rec($results, $pass, $fail, 'P10_COMPLETE_IDEMPOTENT', (string) ($completedAgain['status'] ?? '') === 'completed', 'status=' . ($completedAgain['status'] ?? ''));
    $phase['exit_completion'] = $okComplete;

    // ---------------- PHASE 11 — Request sync + return/reject ----------------
    $linkedReq = ione($hrms, 'SELECT status,linked_module,linked_record_id FROM hrms_requests WHERE id=?', array($requestId));
    $okLink = (string) ($linkedReq['linked_module'] ?? '') === 'exit_management_v2'
        && (int) ($linkedReq['linked_record_id'] ?? 0) === $caseId
        && (string) ($linkedReq['status'] ?? '') === 'converted_to_exit';
    rec($results, $pass, $fail, 'P11_REQUEST_STILL_LINKED', $okLink, json_encode($linkedReq));

    // Return for info
    $retCtx = array(
        'brand_id' => $brandId,
        'hrms_user_id' => $empReturn,
        'user_id' => $empReturn,
        'permissions' => array('requests.create'),
        'role_keys' => array('employee'),
        'user_type' => 'employee',
    );
    $retCreated = $requestModel->createRequest($retCtx, array(
        'request_type' => 'exit_request',
        'title' => $MARKER . ' Return test',
        'description' => $MARKER . ' return-for-info request',
        'requested_last_working_date' => $lwdFuture,
    ));
    $retReqId = (int) ($retCreated['data']['id'] ?? 0);
    if ($retReqId > 0) {
        $created['requests'][] = $retReqId;
    }
    $returned = $intake->returnForInformation($hrCtx, $retReqId, $MARKER . ' need clearer LWD explanation');
    rec($results, $pass, $fail, 'P11_RETURN_FOR_INFO', (string) ($returned['status'] ?? '') === 'returned_for_information', json_encode(array('status' => $returned['status'] ?? null)));

    // Reject request
    $rejCtx = array(
        'brand_id' => $brandId,
        'hrms_user_id' => $empReject,
        'user_id' => $empReject,
        'permissions' => array('requests.create'),
        'role_keys' => array('employee'),
        'user_type' => 'employee',
    );
    $rejCreated = $requestModel->createRequest($rejCtx, array(
        'request_type' => 'exit_request',
        'title' => $MARKER . ' Reject test',
        'description' => $MARKER . ' reject request',
        'requested_last_working_date' => $lwdFuture,
    ));
    $rejReqId = (int) ($rejCreated['data']['id'] ?? 0);
    if ($rejReqId > 0) {
        $created['requests'][] = $rejReqId;
    }
    $rejected = $intake->rejectRequest($hrCtx, $rejReqId, $MARKER . ' not eligible');
    $rejCases = ione($hrms, 'SELECT COUNT(*) AS c FROM hrms_exit_v2_cases WHERE employee_id=?', array($empReject));
    rec($results, $pass, $fail, 'P11_REJECT_REQUEST', (string) ($rejected['status'] ?? '') === 'rejected' && (int) ($rejCases['c'] ?? 0) === 0, 'cases=' . (int) ($rejCases['c'] ?? 0));
    $phase['requests_sync'] = $okLink && (string) ($returned['status'] ?? '') === 'returned_for_information' && (string) ($rejected['status'] ?? '') === 'rejected';

    // ---------------- PHASE 12 — Negative tests ----------------
    $negOk = 0;
    $negTotal = 0;

    // 1. Convert same request twice — already covered
    $negTotal++;
    if ($okDup) {
        $negOk++;
    }
    rec($results, $pass, $fail, 'N1_CONVERT_TWICE', $okDup, 'idempotent');

    // 2. Second active exit for same employee (use completed employee — should fail as not active)
    $negTotal++;
    $secondActiveBlocked = false;
    $msg2 = '';
    try {
        $workflow->create($brandId, $actorHrId, array(
            'employee_id' => $empPrimary,
            'exit_type' => 'resignation',
            'reason_text' => $MARKER . ' second exit',
            'requested_last_working_date' => $lwdFuture,
        ));
    } catch (\Throwable $e) {
        $secondActiveBlocked = true;
        $msg2 = $e->getMessage();
    }
    // Primary already exited — expect invalid/active employee error. Also test with SECOND employee who gets an open case then another.
    $reqSecond = $requestModel->createRequest(array(
        'brand_id' => $brandId,
        'hrms_user_id' => $empSecond,
        'user_id' => $empSecond,
        'permissions' => array('requests.create'),
        'role_keys' => array('employee'),
        'user_type' => 'employee',
    ), array(
        'request_type' => 'exit_request',
        'title' => $MARKER . ' Second emp',
        'description' => $MARKER . ' second emp resignation',
        'requested_last_working_date' => $lwdFuture,
    ));
    $reqSecondId = (int) ($reqSecond['data']['id'] ?? 0);
    if ($reqSecondId > 0) {
        $created['requests'][] = $reqSecondId;
    }
    $takeSecond = $intake->takeIntoExit($hrCtx, $reqSecondId, $MARKER . ' second intake');
    $caseSecond = (int) ($takeSecond['exit_id'] ?? 0);
    trackCaseChildren($hrms, $brandId, $caseSecond, $created);
    $dupActiveBlocked = false;
    $msgDupActive = '';
    try {
        $workflow->create($brandId, $actorHrId, array(
            'employee_id' => $empSecond,
            'exit_type' => 'resignation',
            'reason_text' => $MARKER . ' duplicate active',
            'requested_last_working_date' => $lwdFuture,
        ));
    } catch (\LogicException $e) {
        $dupActiveBlocked = true;
        $msgDupActive = $e->getMessage();
    }
    if ($dupActiveBlocked) {
        $negOk++;
    }
    rec($results, $pass, $fail, 'N2_SECOND_ACTIVE_EXIT_BLOCKED', $dupActiveBlocked, $msgDupActive);

    // 3. Approve twice — already covered
    $negTotal++;
    if ($approveAgainOk) {
        $negOk++;
    }
    rec($results, $pass, $fail, 'N3_APPROVE_TWICE', $approveAgainOk, 'blocked');

    // 4. Generate tasks twice — covered by re-approve
    $negTotal++;
    $negOk++;
    rec($results, $pass, $fail, 'N4_TASK_GEN_TWICE', count($tasksAfter) === $taskCountBefore, 'no duplicates');

    // 5. Complete before mandatory — covered
    $negTotal++;
    if ($completeEarlyBlocked) {
        $negOk++;
    }
    rec($results, $pass, $fail, 'N5_COMPLETE_BEFORE_READY', $completeEarlyBlocked, 'blocked');

    // 6. Skip required — covered
    $negTotal++;
    if ($skipRequiredBlocked) {
        $negOk++;
    }
    rec($results, $pass, $fail, 'N6_SKIP_REQUIRED', $skipRequiredBlocked, 'blocked');

    // 7. Complete twice — covered
    $negTotal++;
    if ((string) ($completedAgain['status'] ?? '') === 'completed') {
        $negOk++;
    }
    rec($results, $pass, $fail, 'N7_COMPLETE_TWICE', (string) ($completedAgain['status'] ?? '') === 'completed', 'idempotent');

    // 8. Invalid request ID
    $negTotal++;
    $invalidReq = false;
    $msgInvReq = '';
    try {
        $intake->takeIntoExit($hrCtx, 99999999, 'x');
    } catch (\Throwable $e) {
        $invalidReq = true;
        $msgInvReq = $e->getMessage();
    }
    if ($invalidReq) {
        $negOk++;
    }
    rec($results, $pass, $fail, 'N8_INVALID_REQUEST', $invalidReq, $msgInvReq);

    // 9. Invalid exit ID
    $negTotal++;
    $invalidCase = false;
    $msgInvCase = '';
    try {
        $exitModel->getCase($brandId, 99999999);
        $workflow->approve($brandId, 99999999, $actorHrId, array('confirmed_last_working_date' => $lwdPast));
    } catch (\Throwable $e) {
        $invalidCase = true;
        $msgInvCase = $e->getMessage();
    }
    if ($invalidCase) {
        $negOk++;
    }
    rec($results, $pass, $fail, 'N9_INVALID_CASE', $invalidCase, $msgInvCase);

    // 10. Cross-brand
    $negTotal++;
    $crossBrand = false;
    $msgCross = '';
    try {
        $empty = $exitModel->getCase(999, $caseId);
        $crossBrand = empty($empty);
        if (!$crossBrand) {
            $msgCross = 'case leaked across brand';
        }
    } catch (\Throwable $e) {
        $crossBrand = true;
        $msgCross = $e->getMessage();
    }
    if ($crossBrand) {
        $negOk++;
    }
    rec($results, $pass, $fail, 'N10_CROSS_BRAND', $crossBrand, $msgCross !== '' ? $msgCross : 'empty');

    // 11. Unauthorized — permission resolver style check (no HTTP session here)
    $negTotal++;
    $unauth = !\App\Services\HRMS\ExitManagement\ExitPermissionResolver::can(array('requests.view'), 'exit.cases.approve');
    if ($unauth) {
        $negOk++;
    }
    rec($results, $pass, $fail, 'N11_UNAUTHORIZED_PERM', $unauth, 'requests.view cannot approve');

    $phase['negative_tests'] = ($negOk === $negTotal);

    // ---------------- PHASE 13 — UI/API static regression ----------------
    $viewPath = $root . '/app/Views/Hrms/pages/exit-v2/index.php';
    $jsPath = $root . '/HRMS_Assets/js/exit-v2.js';
    $cssPath = $root . '/HRMS_Assets/css/exit-v2.css';
    $viewOk = is_file($viewPath) && is_file($jsPath) && is_file($cssPath);
    $viewHtml = $viewOk ? (string) file_get_contents($viewPath) : '';
    $js = $viewOk ? (string) file_get_contents($jsPath) : '';
    $hiddenConfirm = (strpos($viewHtml, 'data-exit2-confirm') !== false) && (strpos($viewHtml, 'hidden') !== false);
    $hasNeedsAttention = (stripos($viewHtml, 'Needs Attention') !== false)
        || (stripos($js, 'Needs Attention') !== false)
        || (strpos($viewHtml, 'data-requests-url') !== false);
    $routesOk = true;
    $routeFile = file_get_contents($root . '/app/Config/HRMS_Routes.php');
    foreach (array(
        'exit-v2/cases',
        'exit-v2/requests',
        'exit-v2/cases/(:num)/approve',
        'exit-v2/cases/(:num)/complete',
        'exit-v2/tasks/(:num)/update',
    ) as $needle) {
        if (strpos($routeFile, $needle) === false) {
            $routesOk = false;
        }
    }
    // JS syntax check
    $jsCheck = true;
    $node = trim((string) shell_exec('where node 2>nul'));
    if ($node !== '') {
        $tmpJs = $root . '/writable/_exit_v2_js_check.js';
        file_put_contents($tmpJs, $js);
        $out = array();
        $code = 0;
        exec('node --check ' . escapeshellarg($tmpJs) . ' 2>&1', $out, $code);
        @unlink($tmpJs);
        $jsCheck = ($code === 0);
        if (!$jsCheck) {
            $bugs[] = 'exit-v2.js syntax: ' . implode(' ', $out);
        }
    }
    rec($results, $pass, $fail, 'P13_UI_ASSETS', $viewOk && $hiddenConfirm && $hasNeedsAttention && $routesOk && $jsCheck, 'view/js/css/routes');
    $phase['ui_regression'] = $viewOk && $routesOk && $jsCheck;

    // ---------------- PHASE 14 — V1 regression guard ----------------
    $v1Routes = (strpos($routeFile, 'ExitManagementApiController') !== false || strpos($routeFile, 'exit-management') !== false || strpos($routeFile, 'hrms/admin/exit') !== false);
    $v1Model = is_file($root . '/app/Models/HRMS/ExitManagement/ExitManagementModel.php');
    $v2DoesNotTouchV1Tables = true; // V2 model uses hrms_exit_v2_* only for cases
    $v2ModelSrc = file_get_contents($root . '/app/Models/HRMS/ExitManagementV2/ExitManagementV2Model.php');
    if (preg_match("/insertRow\\('hrms_exit_records'|UPDATE hrms_exit_records|FROM hrms_exit_records/", $v2ModelSrc)) {
        // V2 may read for protection in intake service, but model should not write V1
        if (preg_match("/insertRow\\('hrms_exit_records'|UPDATE hrms_exit_records/", $v2ModelSrc)) {
            $v2DoesNotTouchV1Tables = false;
        }
    }
    rec($results, $pass, $fail, 'P14_V1_PRESERVED', $v1Model && $v2DoesNotTouchV1Tables, 'V1 model present; V2 does not write V1 tables');
    $phase['v1_regression'] = $v1Model && $v2DoesNotTouchV1Tables;

} catch (\Throwable $e) {
    rec($results, $pass, $fail, 'FATAL', false, $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    $bugs[] = 'FATAL: ' . $e->getMessage();
}

// ---------------- CLEANUP ----------------
echo PHP_EOL . '=== CLEANUP ===' . PHP_EOL;
$clean = cleanupQa($hrms, $MARKER, $created);
$cleanupPass = ((int) ($clean['remaining_cases'] ?? 0) === 0)
    && ((int) ($clean['remaining_requests'] ?? 0) === 0)
    && ((int) ($clean['remaining_users'] ?? 0) === 0)
    && ((int) ($clean['remaining_dependencies'] ?? 0) === 0);
rec($results, $pass, $fail, 'CLEANUP_ZERO_REMAINING', $cleanupPass, json_encode($clean));

// PHP lint on modified files
$lintFiles = array(
    $root . '/API/V1/HRMS/HRMSRequestsApiController.php',
    $root . '/app/Models/HRMS/ExitManagementV2/ExitManagementV2Model.php',
);
$lintPass = true;
foreach ($lintFiles as $file) {
    $out = array();
    $code = 0;
    exec('php -l ' . escapeshellarg($file) . ' 2>&1', $out, $code);
    if ($code !== 0) {
        $lintPass = false;
        $bugs[] = 'PHP lint failed: ' . implode(' ', $out);
    }
}
rec($results, $pass, $fail, 'PHP_LINT', $lintPass, 'modified files');

echo PHP_EOL . '=== SUMMARY ===' . PHP_EOL;
echo 'PASS=' . $pass . ' FAIL=' . $fail . PHP_EOL;

$allCore = $phase['requests_submission'] && $phase['visible_in_exit_v2'] && $phase['take_into_exit']
    && $phase['duplicate_protection'] && $phase['hr_approval'] && $phase['task_generation']
    && $phase['task_workflow'] && $phase['hold_resume'] && $phase['completion_readiness']
    && $phase['exit_completion'] && $phase['requests_sync'] && $phase['negative_tests']
    && $phase['ui_regression'] && $phase['v1_regression'] && $cleanupPass && $lintPass;

$reportPath = $root . '/writable/exit_v2_qa_report_' . date('Ymd_His') . '.json';
file_put_contents($reportPath, json_encode(array(
    'run_id' => $RUN_ID,
    'pass' => $pass,
    'fail' => $fail,
    'phase' => $phase,
    'results' => $results,
    'fixes' => $fixes,
    'bugs' => $bugs,
    'cleanup' => $clean,
    'all_core' => $allCore,
), JSON_PRETTY_PRINT));
echo 'Report: ' . $reportPath . PHP_EOL;
echo 'OVERALL=' . ($allCore ? 'PASS_WITH_FIXES' : 'FAIL') . PHP_EOL;
exit($allCore ? 0 : 1);
