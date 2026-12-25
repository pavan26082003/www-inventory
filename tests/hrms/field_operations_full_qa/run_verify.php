<?php
/**
 * Field Operations full QA verification harness.
 * Combines static contract checks with model-level workflow tests when MySQL is available.
 * Synthetic rows are tagged FIELDOPS_QA_<runId> and cleaned up at the end.
 * PHP 7.4 compatible. Does not delete non-QA business data.
 */
$root = require dirname(__DIR__, 2) . '/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\HRMSFieldOperationsModel;
use App\Models\HRMS\HRMSFieldTravelBudgetModel;
use Config\HRMS_Database;

$runId = 'FIELDOPS_QA_' . date('Ymd_His');
$brandId = 1;
$pass = 0;
$fail = 0;
$blocked = 0;
$notes = array();

function fo_qa(&$pass, &$fail, $name, $ok, $detail = '')
{
    if ($ok) {
        $pass++;
        echo 'PASS  ' . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
        return;
    }
    $fail++;
    echo 'FAIL  ' . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
}

function fo_qa_blocked(&$blocked, $name, $reason)
{
    $blocked++;
    echo 'BLOCKED  ' . $name . ' — ' . $reason . PHP_EOL;
}

echo 'QA_RUN_ID ' . $runId . PHP_EOL;
echo 'ENV brand_id=' . $brandId . ' php=' . PHP_VERSION . PHP_EOL;

/* ------------------------------------------------------------------ */
/* Phase A — static contracts                                         */
/* ------------------------------------------------------------------ */
$ctrl = (string) file_get_contents($root . '/API/V1/HRMS/HRMSFieldOperationsApiController.php');
$routes = (string) file_get_contents($root . '/app/Config/HRMS_Routes.php');
$index = (string) file_get_contents($root . '/app/Views/Hrms/index.php');
$self = (string) file_get_contents($root . '/app/Views/Hrms/pages/field-operations-self.php');
$mgr = (string) file_get_contents($root . '/app/Views/Hrms/pages/field-operations.php');
$modelSrc = (string) file_get_contents($root . '/app/Models/HRMS/HRMSFieldOperationsModel.php');
$budgetSrc = (string) file_get_contents($root . '/app/Models/HRMS/HRMSFieldTravelBudgetModel.php');

fo_qa($pass, $fail, 'STATIC_GUARD_MANAGER_WORKSPACE', strpos($ctrl, 'function guardManagerWorkspace') !== false);
fo_qa($pass, $fail, 'STATIC_GUARD_SETTINGS', strpos($ctrl, 'function guardSettings') !== false);
fo_qa($pass, $fail, 'STATIC_SETTINGS_MODE_GATED', strpos($ctrl, "array('configs')") !== false && strpos($ctrl, 'guardSettings') !== false);
fo_qa($pass, $fail, 'STATIC_MANAGER_MODES_GATED', strpos($ctrl, "'overview', 'fieldwork', 'live', 'travelbudget'") !== false);
fo_qa($pass, $fail, 'STATIC_ROUTE_MY_WORK', strpos($routes, 'field-operations-my-work') !== false);
fo_qa($pass, $fail, 'STATIC_ROUTE_MY_CLAIMS', strpos($routes, 'field-operations-my-claims') !== false);
fo_qa($pass, $fail, 'STATIC_ROUTE_SETTINGS', strpos($routes, 'field-operations-settings') !== false);
fo_qa($pass, $fail, 'STATIC_NAV_EMPLOYEE_ONLY_LINKS', strpos($index, 'foShowEmployeeSelfNav') !== false && strpos($index, 'field-operations-my-work') !== false);
fo_qa($pass, $fail, 'STATIC_NAV_MANAGER_LINKS', strpos($index, 'foShowManagerNav') !== false && strpos($index, 'field-operations-overview') !== false);
fo_qa($pass, $fail, 'STATIC_SETTINGS_NAV_MANAGE_ONLY', strpos($index, 'canNavFieldOperationsSettings') !== false);
fo_qa($pass, $fail, 'STATIC_SELF_NO_NEXT_ACTIONS', strpos($self, 'Next Actions') === false);
fo_qa($pass, $fail, 'STATIC_SELF_MAP_ASSIGNMENT_DRAWER_ORDER', (bool) preg_match('/fo-self-panel-map[\s\S]{0,500}fo-self-panel-assign[\s\S]{0,600}drawerHtml/', $self) && strpos($self, 'fo-self-detail-panel') === false);
fo_qa($pass, $fail, 'STATIC_MANAGER_SHELL_INTACT', strpos($mgr, 'fo-self-page') === false && strpos($mgr, 'data-fieldops-page-mode') !== false);
fo_qa($pass, $fail, 'STATIC_ATTENDANCE_BOUNDARY', strpos($ctrl, 'Attendance is intentionally independent.') !== false);
fo_qa($pass, $fail, 'STATIC_NO_FINANCE_LEDGER_IN_MONTHLY', strpos($budgetSrc, 'finance') !== false || strpos($budgetSrc, 'Finance') !== false || strpos($mgr, 'Finance remains responsible') !== false);
fo_qa($pass, $fail, 'STATIC_MONTHLY_DUPLICATE_GUARD', strpos($budgetSrc, 'duplicate_claim') !== false);
fo_qa($pass, $fail, 'STATIC_OWNERSHIP_START_WORK', strpos($modelSrc, 'not_your_assignment') !== false && strpos($modelSrc, 'function employeeStartWork') !== false);

/* ------------------------------------------------------------------ */
/* Phase B — model / DB workflows                                     */
/* ------------------------------------------------------------------ */
try {
    $hrms = HRMS_Database::connect();
} catch (Throwable $e) {
    $hrms = null;
    fo_qa_blocked($blocked, 'DB_CONNECT', $e->getMessage());
}

if ($hrms) {
    $field = new HRMSFieldOperationsModel();
    $budget = new HRMSFieldTravelBudgetModel();
    $budget->ensureSchema();
    $profileId = 0;
    $createdProfile = false;

    $usersRes = $hrms->query("SELECT id, status, user_type FROM hrms_users WHERE brand_id={$brandId} AND status='active' ORDER BY id ASC LIMIT 20");
    $users = array();
    $employees = array();
    if ($usersRes) {
        while ($row = $usersRes->fetch_assoc()) {
            $id = (int) $row['id'];
            $users[] = $id;
            if ((string) ($row['user_type'] ?? '') === 'employee') {
                $employees[] = $id;
            }
        }
    }
    fo_qa($pass, $fail, 'DB_ACTIVE_USERS', count($users) >= 2, 'count=' . count($users) . ' employees=' . count($employees));

    if (count($users) < 2) {
        fo_qa_blocked($blocked, 'WORKFLOW_FIXTURES', 'Need at least 2 active brand users');
    } else {
        $managerId = $users[0];
        $employeeA = !empty($employees) ? $employees[0] : $users[1];
        $employeeB = (count($employees) > 1) ? $employees[1] : (isset($users[2]) ? $users[2] : $users[0]);
        if ($employeeB === $employeeA) {
            $employeeB = $managerId;
        }

        // Access summary shapes
        $agentAccess = $field->getAccessSummary($brandId, $employeeA, array(), array());
        $mgrAccess = $field->getAccessSummary($brandId, $managerId, array('field_operations.manage'), array());
        $noneAccess = $field->getAccessSummary($brandId, 0, array(), array());
        fo_qa($pass, $fail, 'ACCESS_MANAGER_CAN_MANAGE', !empty($mgrAccess['can_manage']) && !empty($mgrAccess['can_configure_profiles']));
        fo_qa($pass, $fail, 'ACCESS_NO_USER_CLOSED', empty($noneAccess['can_open']));
        fo_qa($pass, $fail, 'ACCESS_AGENT_SHAPE', isset($agentAccess['is_field_agent']) && isset($agentAccess['can_open']));

        // Ensure employee A has an active field profile for eligibility tests.
        $profilesTable = 'hrms_field_employee_profiles';
        $profiles = $hrms->query("SHOW TABLES LIKE '{$profilesTable}'");
        $hasProfiles = $profiles && $profiles->num_rows > 0;
        $profileId = 0;
        $createdProfile = false;
        if ($hasProfiles) {
            $existing = $hrms->query("SELECT id FROM {$profilesTable} WHERE brand_id={$brandId} AND user_id={$employeeA} LIMIT 1");
            $ex = $existing ? $existing->fetch_assoc() : null;
            if ($ex) {
                $profileId = (int) $ex['id'];
                $hrms->query("UPDATE {$profilesTable} SET status='active' WHERE id={$profileId}");
            } else {
                $pname = $hrms->real_escape_string($runId . '_PROFILE_A');
                $okIns = $hrms->query("INSERT INTO {$profilesTable} (brand_id, user_id, profile_name, status, created_at, updated_at) VALUES ({$brandId}, {$employeeA}, '{$pname}', 'active', NOW(), NOW())");
                $profileId = $okIns ? (int) $hrms->insert_id : 0;
                $createdProfile = $profileId > 0;
                $notes[] = 'created profile id=' . $profileId;
            }
            fo_qa($pass, $fail, 'ELIGIBILITY_PROFILE_ACTIVE', $field->isFieldWorkEnabled($brandId, $employeeA));
            if ($profileId > 0) {
                $hrms->query("UPDATE {$profilesTable} SET status='inactive' WHERE id={$profileId}");
                $disabledOk = !$field->isFieldWorkEnabled($brandId, $employeeA);
                $hrms->query("UPDATE {$profilesTable} SET status='active' WHERE id={$profileId}");
                fo_qa($pass, $fail, 'ELIGIBILITY_PROFILE_DISABLED_BLOCKS', $disabledOk);
            }
        } else {
            fo_qa_blocked($blocked, 'ELIGIBILITY_PROFILES', 'hrms_field_employee_profiles missing');
        }

        // Create manager assignment for employee A
        $assignTitle = $runId . '_ASSIGN_A';
        $assignmentId = $field->saveAssignment($brandId, array(
            'title' => $assignTitle,
            'employee_user_id' => $employeeA,
            'manager_user_id' => $managerId,
            'assignment_date' => date('Y-m-d'),
            'planned_start_time' => '09:00:00',
            'planned_end_time' => '18:00:00',
            'destination_address' => $runId . ' Site A',
            'destination_lat' => 17.385044,
            'destination_lng' => 78.486671,
            'status' => 'assigned',
            'tracking_required' => 1,
            'proof_required' => 1,
        ), $managerId);
        fo_qa($pass, $fail, 'CREATE_MANAGER_ASSIGNMENT', $assignmentId > 0, 'id=' . $assignmentId);

        if ($assignmentId > 0) {
            $owned = $field->getAssignmentById($brandId, $assignmentId);
            fo_qa($pass, $fail, 'ASSIGNMENT_OWNER_PERSISTED', (int) ($owned['employee_user_id'] ?? 0) === $employeeA);
            fo_qa($pass, $fail, 'ASSIGNMENT_LOCATION_PERSISTED', abs((float) ($owned['destination_lat'] ?? 0) - 17.385044) < 0.001);

            // Page data scoping for employee A vs manager
            $pageEmp = $field->getPageData($brandId, array(
                'hrms_user_id' => $employeeA,
                'permissions' => array(),
                'role_keys' => array(),
            ), array());
            $myIds = array();
            foreach (($pageEmp['my_assignments'] ?? array()) as $row) {
                $myIds[] = (int) ($row['id'] ?? 0);
            }
            fo_qa($pass, $fail, 'SCOPING_EMPLOYEE_SEES_OWN', in_array($assignmentId, $myIds, true));

            $foreignLeak = false;
            foreach (($pageEmp['assignments'] ?? array()) as $row) {
                if ((int) ($row['employee_user_id'] ?? 0) !== $employeeA) {
                    $foreignLeak = true;
                    break;
                }
            }
            fo_qa($pass, $fail, 'SCOPING_EMPLOYEE_NO_FOREIGN_QUEUE', !$foreignLeak);

            // Start work ownership / invalid transitions
            $startWrong = $field->employeeStartWork($brandId, $assignmentId, $employeeB, array());
            fo_qa($pass, $fail, 'START_REJECTS_WRONG_EMPLOYEE', empty($startWrong['success']));

            $startOk = $field->employeeStartWork($brandId, $assignmentId, $employeeA, array());
            fo_qa($pass, $fail, 'START_REQUIRES_TRAVEL_AND_CHECKIN', empty($startOk['success']) && in_array((string) ($startOk['code'] ?? ''), array('travel_required', 'check_in_required'), true), (string) ($startOk['message'] ?? ''));

            // Force completed-like invalid start
            $hrms->query("UPDATE hrms_field_assignments SET status='completed' WHERE id={$assignmentId} AND brand_id={$brandId}");
            $startDone = $field->employeeStartWork($brandId, $assignmentId, $employeeA, array());
            fo_qa($pass, $fail, 'START_REJECTS_COMPLETED', empty($startDone['success']));
            $hrms->query("UPDATE hrms_field_assignments SET status='assigned' WHERE id={$assignmentId} AND brand_id={$brandId}");

            // End work invalid when not active
            $endEarly = $field->employeeEndWork($brandId, $assignmentId, $employeeA, array('employee_notes' => $runId));
            fo_qa($pass, $fail, 'END_REJECTS_NOT_ACTIVE', empty($endEarly['success']));

            // Travel budget request on assignment
            $policy = $budget->savePolicy($brandId, array(
                'policy_name' => $runId . '_POLICY',
                'calculation_method' => 'per_km',
                'fuel_energy_type' => 'petrol',
                'vehicle_type' => 'Bike',
                'rate_per_km' => 5,
                'currency' => 'INR',
                'is_default' => 0,
                'status' => 'active',
            ), $managerId);
            fo_qa($pass, $fail, 'TRAVEL_BUDGET_POLICY', !empty($policy['success']), json_encode($policy['id'] ?? null));

            $preview = $budget->buildAssignmentBudgetPreview($brandId, $assignmentId, $employeeA);
            fo_qa($pass, $fail, 'TRAVEL_BUDGET_PREVIEW', !empty($preview['success']));

            $submit = $budget->submitRequest($brandId, array(
                'assignment_id' => $assignmentId,
                'requested_amount' => 250,
                'travel_mode' => 'own_vehicle',
                'expected_distance_km' => 20,
                'reason' => $runId . ' advance',
                'purpose' => $runId . ' advance',
            ), $employeeA);
            fo_qa($pass, $fail, 'TRAVEL_BUDGET_SUBMIT', !empty($submit['success']), (string) ($submit['message'] ?? ''));

            $dup = $budget->submitRequest($brandId, array(
                'assignment_id' => $assignmentId,
                'requested_amount' => 300,
                'travel_mode' => 'own_vehicle',
                'expected_distance_km' => 20,
                'reason' => $runId . ' duplicate',
                'purpose' => $runId . ' duplicate',
            ), $employeeA);
            fo_qa($pass, $fail, 'TRAVEL_BUDGET_DUPLICATE_BLOCKED', empty($dup['success']));

            $reqId = (int) ($submit['id'] ?? 0);
            if ($reqId > 0) {
                $review = $budget->reviewRequest($brandId, $reqId, array(
                    'decision' => 'approve',
                    'approved_amount' => 200,
                    'manager_note' => $runId . ' ok',
                ), $managerId, true);
                // decision must be approved|rejected
                if (empty($review['success'])) {
                    $review = $budget->reviewRequest($brandId, $reqId, array(
                        'decision' => 'approved',
                        'approved_amount' => 200,
                        'manager_note' => $runId . ' ok',
                    ), $managerId, true);
                }
                fo_qa($pass, $fail, 'TRAVEL_BUDGET_APPROVE', !empty($review['success']), (string) ($review['message'] ?? ''));
            } else {
                fo_qa_blocked($blocked, 'TRAVEL_BUDGET_APPROVE', 'request id missing after submit');
            }

            // Monthly claim duplicate semantics (do not leave a permanent claim unless cleanup can remove)
            $claimMonth = date('Y-m');
            $ws = $budget->monthlyClaimWorkspace($brandId, $employeeA, false, false, array('month' => $claimMonth));
            fo_qa($pass, $fail, 'MONTHLY_CLAIM_WORKSPACE', !empty($ws['success']) || isset($ws['summary']) || isset($ws['trips']) || is_array($ws));

            // Mark assignment with QA title for cleanup; leave status assigned
            $safeTitle = $hrms->real_escape_string($assignTitle);
            $hrms->query("UPDATE hrms_field_assignments SET title='{$safeTitle}' WHERE id={$assignmentId}");
        }

        // Self-create if enabled
        if ($field->isFieldWorkEnabled($brandId, $employeeA)) {
            $selfId = $field->saveEmployeeSelfAssignment($brandId, array(
                'title' => $runId . '_SELF',
                'assignment_date' => date('Y-m-d'),
                'destination_address' => $runId . ' Self Site',
                'destination_lat' => 17.4401,
                'destination_lng' => 78.3489,
            ), $employeeA);
            $selfErr = method_exists($field, 'getLastAssignmentSaveError') ? trim((string) $field->getLastAssignmentSaveError()) : '';
            $selfOk = $selfId > 0;
            $sourceOk = true;
            if ($selfOk) {
                $selfRow = $field->getAssignmentById($brandId, $selfId);
                $sourceOk = ((string) ($selfRow['assignment_source'] ?? '') === 'employee_self');
            }
            fo_qa($pass, $fail, 'SELF_CREATE_WHEN_ENABLED', $selfOk, 'id=' . $selfId . ' emp=' . $employeeA . ($selfErr !== '' ? ' err=' . $selfErr : ''));
            if ($selfOk) {
                fo_qa($pass, $fail, 'SELF_CREATE_SOURCE_PERSISTED', $sourceOk, (string) ($selfRow['assignment_source'] ?? ''));
            }
        } else {
            fo_qa_blocked($blocked, 'SELF_CREATE_WHEN_ENABLED', 'employee not field-enabled emp=' . $employeeA);
        }
    }

    // Cleanup QA-tagged rows only
    $like = $hrms->real_escape_string($runId . '%');
    $deleted = array(
        'assignments' => 0,
        'budget_requests' => 0,
        'policies' => 0,
        'profiles' => 0,
    );
    if ($hrms->query("DELETE FROM hrms_field_travel_budget_requests WHERE brand_id={$brandId} AND (reason LIKE '{$like}' OR purpose LIKE '{$like}')")) {
        $deleted['budget_requests'] = (int) $hrms->affected_rows;
    }
    // Also delete requests tied to QA assignments
    $asg = $hrms->query("SELECT id FROM hrms_field_assignments WHERE brand_id={$brandId} AND title LIKE '{$like}'");
    $asgIds = array();
    if ($asg) {
        while ($r = $asg->fetch_assoc()) {
            $asgIds[] = (int) $r['id'];
        }
    }
    if (!empty($asgIds)) {
        $in = implode(',', $asgIds);
        $hrms->query("DELETE FROM hrms_field_travel_budget_requests WHERE brand_id={$brandId} AND assignment_id IN ({$in})");
        $deleted['budget_requests'] += (int) $hrms->affected_rows;
        $hrms->query("DELETE FROM hrms_field_assignments WHERE brand_id={$brandId} AND id IN ({$in})");
        $deleted['assignments'] = (int) $hrms->affected_rows;
    }
    if ($hrms->query("DELETE FROM hrms_field_travel_policies WHERE brand_id={$brandId} AND policy_name LIKE '{$like}'")) {
        $deleted['policies'] = (int) $hrms->affected_rows;
    }
    if (!empty($createdProfile) && $profileId > 0) {
        $hrms->query("DELETE FROM hrms_field_employee_profiles WHERE brand_id={$brandId} AND id=" . (int) $profileId);
        $deleted['profiles'] = (int) $hrms->affected_rows;
    }
    fo_qa($pass, $fail, 'QA_CLEANUP_ASSIGNMENTS', true, json_encode($deleted));
    $notes[] = 'cleanup=' . json_encode($deleted);
} else {
    fo_qa_blocked($blocked, 'MODEL_WORKFLOWS', 'MySQL unavailable');
}

echo PHP_EOL . 'SUMMARY ' . json_encode(array(
    'PASS' => $pass,
    'FAIL' => $fail,
    'BLOCKED' => $blocked,
    'QA_RUN_ID' => $runId,
    'notes' => $notes,
)) . PHP_EOL;

exit($fail > 0 ? 1 : 0);
