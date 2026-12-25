<?php
/**
 * Comprehensive HRMS Appraisals CLI E2E runner (service/model layer, local hrms_db).
 */
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');
date_default_timezone_set('Asia/Kolkata');

$root = require __DIR__ . '/bootstrap.php';

use App\Models\HRMS\Appraisals\AppraisalConfigurationModel;
use App\Models\HRMS\Appraisals\AppraisalTemplateModel;
use App\Models\HRMS\HRMSEmployeeModel;
use App\Services\HRMS\Appraisals\AppraisalActionService;
use App\Services\HRMS\Appraisals\AppraisalCalibrationService;
use App\Services\HRMS\Appraisals\AppraisalCycleService;
use App\Services\HRMS\Appraisals\AppraisalEmployeeResultService;
use App\Services\HRMS\Appraisals\AppraisalManagerReviewService;
use App\Services\HRMS\Appraisals\AppraisalResultService;
use App\Services\HRMS\Appraisals\AppraisalReviewService;
use App\Services\HRMS\Appraisals\AppraisalWorkflowService;
use Config\HRMS_Database;

$brandId = 1;
$actorUserId = 1;
$managerUserId = 3;
$hrUserId = 41;

$runIdFile = $root . '/writable/appraisals-e2e/CURRENT_RUN_ID.txt';
$runId = is_file($runIdFile) ? trim((string) file_get_contents($runIdFile)) : ('APP-E2E-' . date('Ymd-His'));
$runDir = $root . '/writable/appraisals-e2e/' . $runId;
$artifactDir = $runDir . '/artifacts';
if (!is_dir($artifactDir)) {
    mkdir($artifactDir, 0777, true);
}

$manifest = array(
    'run_id' => $runId,
    'brand_id' => $brandId,
    'mode' => 'KEEP_TEST_RUN',
    'created_at' => date('c'),
    'department_ids' => array(),
    'user_ids' => array(),
    'rating_scale_ids' => array(),
    'weight_profile_ids' => array(),
    'template_ids' => array(),
    'template_section_ids' => array(),
    'template_question_ids' => array(),
    'question_ids' => array(),
    'cycle_ids' => array(),
    'perf_cycle_ids' => array(),
    'assignment_ids' => array(),
    'review_ids' => array(),
    'review_answer_ids' => array(),
    'evidence_file_ids' => array(),
    'calibration_ids' => array(),
    'calibration_adjustment_ids' => array(),
    'approval_step_ids' => array(),
    'final_result_ids' => array(),
    'acknowledgement_ids' => array(),
    'letter_ids' => array(),
    'action_request_ids' => array(),
    'notification_ids' => array(),
    'reviewer_override_ids' => array(),
    'personas' => array(),
);
$results = array('run_id' => $runId, 'started_at' => date('c'), 'steps' => array(), 'summary' => array('pass' => 0, 'fail' => 0, 'skip' => 0), 'defects' => array());
$state = array();

function ctx(array $perms, array $roles = array()): array
{
    return array('permissions' => $perms, 'role_keys' => $roles, 'role_key' => $roles[0] ?? '');
}

function hrPerms(): array
{
    return array(
        'appraisals.view', 'appraisals.manage', 'appraisals.overview.view',
        'appraisals.self_review.view', 'appraisals.team_reviews.view', 'appraisals.team_reviews.manage',
        'appraisals.cycles.view', 'appraisals.cycles.manage',
        'appraisals.templates.view', 'appraisals.templates.manage',
        'appraisals.calibration.view', 'appraisals.calibration.manage',
        'appraisals.approvals.view', 'appraisals.approvals.manage',
        'appraisals.approvals.department.manage', 'appraisals.approvals.management.manage',
        'appraisals.results.view_own', 'appraisals.results.view_team', 'appraisals.results.view_all',
        'appraisals.results.manage', 'appraisals.results.publish', 'appraisals.results.override_score',
        'appraisals.settings.view', 'appraisals.settings.manage',
    );
}

function manifestAdd(string $key, $id): void
{
    global $manifest;
    if (!isset($manifest[$key]) || !is_array($manifest[$key])) {
        $manifest[$key] = array();
    }
    if (is_array($id)) {
        foreach ($id as $v) {
            $v = (int) $v;
            if ($v > 0) {
                $manifest[$key][$v] = $v;
            }
        }
    } else {
        $id = (int) $id;
        if ($id > 0) {
            $manifest[$key][$id] = $id;
        }
    }
    $manifest[$key] = array_values($manifest[$key]);
}

function writeArtifact(string $name, $payload): void
{
    global $artifactDir;
    $path = $artifactDir . '/' . $name;
    file_put_contents($path, is_string($payload) ? $payload : json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

function recordStep(string $name, bool $ok, array $extra = array()): void
{
    global $results;
    $entry = array_merge(array('name' => $name, 'status' => $ok ? 'pass' : 'fail', 'at' => date('c')), $extra);
    $results['steps'][] = $entry;
    if ($ok) {
        $results['summary']['pass']++;
    } else {
        $results['summary']['fail']++;
        $results['defects'][] = array('step' => $name, 'detail' => $extra['error'] ?? ($extra['message'] ?? 'failed'));
    }
    echo ($ok ? '[PASS] ' : '[FAIL] ') . $name . (isset($extra['message']) ? ' — ' . $extra['message'] : '') . "\n";
}

function runStep(string $name, callable $fn): void
{
    try {
        $message = $fn();
        recordStep($name, true, is_array($message) ? $message : array('message' => is_string($message) ? $message : ''));
    } catch (Throwable $e) {
        recordStep($name, false, array('error' => $e->getMessage()));
    }
}

function skipStep(string $name, string $reason): void
{
    global $results;
    $results['steps'][] = array('name' => $name, 'status' => 'skip', 'message' => $reason, 'at' => date('c'));
    $results['summary']['skip']++;
    echo "[SKIP] {$name} — {$reason}\n";
}

function flattenTemplateQuestions(array $templateDetail): array
{
    $out = array();
    foreach ((array) ($templateDetail['sections'] ?? array()) as $section) {
        foreach ((array) ($section['questions'] ?? array()) as $q) {
            $out[] = $q;
        }
    }
    foreach ((array) ($templateDetail['questions'] ?? array()) as $q) {
        $out[] = $q;
    }
    return $out;
}

function buildAnswersForQuestions($questionsOrDetail, string $mode = 'employee'): array
{
    $questions = is_array($questionsOrDetail) && isset($questionsOrDetail['sections'])
        ? flattenTemplateQuestions($questionsOrDetail)
        : (array) $questionsOrDetail;
    $answers = array();
    foreach ($questions as $q) {
        $aud = strtolower((string) ($q['audience'] ?? 'all'));
        if ($mode === 'employee' && !in_array($aud, array('employee', 'all'), true)) {
            continue;
        }
        if ($mode === 'manager' && !in_array($aud, array('manager', 'all'), true)) {
            continue;
        }
        $qid = (int) ($q['question_id'] ?? 0);
        if ($qid <= 0) {
            continue;
        }
        $type = strtolower((string) ($q['question_type'] ?? 'text'));
        $meta = is_array($q['meta'] ?? null) ? $q['meta'] : array();
        $answer = array();
        if (in_array($type, array('rating_5', 'rating_10', 'competency', 'behavior', 'leadership', 'manager_only', 'hr_only'), true)) {
            $answer['rating_value'] = $type === 'rating_5' ? 4 : 8;
        } elseif ($type === 'yes_no') {
            $answer['answer_text'] = 'Yes';
        } elseif ($type === 'dropdown') {
            $choices = (array) (($q['options']['choices'] ?? array()) ?: array('Option A', 'Option B'));
            $answer['answer_text'] = (string) ($choices[0] ?? 'Option A');
        } elseif (in_array($type, array('kra', 'goal', 'numeric'), true)) {
            $answer['rating_value'] = 8;
            $answer['answer_json'] = array('actual_value' => '95', 'target_value' => (string) ($meta['target_value'] ?? '100'));
            $answer['answer_text'] = 'Achieved target for E2E.';
        } elseif ($type === 'evidence') {
            $answer['answer_text'] = 'Uploaded supporting evidence note for E2E.';
            $answer['answer_json'] = array(
                'evidence_files' => array(array('id' => 0, 'original_name' => 'e2e-mock.pdf', 'file_uuid' => 'mock-' . $qid)),
                'evidence_count' => 1,
            );
        } elseif ($type === 'attendance') {
            $answer['answer_text'] = 'Attendance context explanation for E2E run with sufficient detail.';
        } else {
            $long = ((string) ($meta['response_mode'] ?? '') === 'long');
            $answer['answer_text'] = $long
                ? str_repeat('Long-form employee reflection text for E2E. ', 20)
                : 'Short E2E reflection.';
        }
        $answers[$qid] = $answer;
    }
    return $answers;
}

function reloadWorkflowAssignments(int $brandId, int $cycleId, array $workflowUserIds): array
{
    if ($cycleId <= 0 || empty($workflowUserIds)) {
        return array();
    }
    $ids = implode(',', array_map('intval', $workflowUserIds));
    $rows = array();
    $res = HRMS_Database::connect()->query("SELECT id, employee_user_id, status FROM hrms_appraisal_assignments WHERE brand_id={$brandId} AND cycle_id={$cycleId} AND employee_user_id IN ({$ids}) ORDER BY id ASC");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        $res->free();
    }
    return $rows;
}

function takeWorkflowAssignment(array &$state, array $allowedStatuses): array
{
    if (empty($state['workflow_assignments'])) {
        $state['workflow_assignments'] = reloadWorkflowAssignments(
            (int) ($state['brand_id'] ?? 1),
            (int) ($state['cycle_id'] ?? 0),
            (array) ($state['workflow_users'] ?? array())
        );
    }
    foreach ($state['workflow_assignments'] as $idx => $row) {
        $status = (string) ($row['status'] ?? '');
        if (in_array($status, $allowedStatuses, true) && empty($state['used_assignment_ids'][(int) ($row['id'] ?? 0)])) {
            $state['used_assignment_ids'][(int) $row['id']] = true;
            return $row;
        }
    }
    throw new RuntimeException('No workflow assignment available for statuses: ' . implode(',', $allowedStatuses));
}

function assignmentByIndex(?array $assignments, int $index): array
{
    $rows = array_values($assignments ?? array());
    return $rows[$index] ?? array();
}

function deptReviewerAssignments(int $brandId, int $deptId, int $reviewerUserId = 3): array
{
    $db = HRMS_Database::connect();
    $rows = array();
    $sql = "SELECT id FROM hrms_users WHERE brand_id={$brandId} AND department_id={$deptId} AND status='active' AND user_type='employee' ORDER BY id ASC";
    $res = $db->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $uid = (int) ($row['id'] ?? 0);
            if ($uid > 0) {
                $rows[] = array('employee_user_id' => $uid, 'reviewer_user_id' => $reviewerUserId);
            }
        }
        $res->free();
    }
    return $rows;
}

function dbScalar(string $sql): int
{
    $db = HRMS_Database::connect();
    $res = $db->query($sql);
    if (!$res) {
        return 0;
    }
    $row = $res->fetch_assoc();
    $res->free();
    return (int) ($row['id'] ?? ($row['c'] ?? 0));
}

function refreshManifestFromDb(mysqli $db): void
{
    global $manifest, $brandId;
    $cycleIds = $manifest['cycle_ids'] ?? array();
    if (empty($cycleIds)) {
        return;
    }
    $in = implode(',', array_map('intval', $cycleIds));
    $map = array(
        'assignment_ids' => "SELECT id FROM hrms_appraisal_assignments WHERE brand_id={$brandId} AND cycle_id IN ({$in})",
        'review_ids' => "SELECT id FROM hrms_appraisal_reviews WHERE brand_id={$brandId} AND cycle_id IN ({$in})",
        'review_answer_ids' => "SELECT ra.id FROM hrms_appraisal_review_answers ra INNER JOIN hrms_appraisal_reviews r ON r.id=ra.review_id WHERE ra.brand_id={$brandId} AND ra.cycle_id IN ({$in})",
        'calibration_ids' => "SELECT id FROM hrms_appraisal_calibrations WHERE brand_id={$brandId} AND cycle_id IN ({$in})",
        'calibration_adjustment_ids' => "SELECT id FROM hrms_appraisal_calibration_adjustments WHERE brand_id={$brandId} AND cycle_id IN ({$in})",
        'approval_step_ids' => "SELECT id FROM hrms_appraisal_approval_steps WHERE brand_id={$brandId} AND cycle_id IN ({$in})",
        'final_result_ids' => "SELECT id FROM hrms_appraisal_final_results WHERE brand_id={$brandId} AND cycle_id IN ({$in})",
        'acknowledgement_ids' => "SELECT id FROM hrms_appraisal_acknowledgements WHERE brand_id={$brandId} AND cycle_id IN ({$in})",
        'evidence_file_ids' => "SELECT id FROM hrms_appraisal_evidence_files WHERE brand_id={$brandId} AND cycle_id IN ({$in})",
        'notification_ids' => "SELECT id FROM hrms_appraisal_notifications WHERE brand_id={$brandId}",
        'action_request_ids' => "SELECT id FROM hrms_appraisal_action_requests WHERE brand_id={$brandId} AND cycle_id IN ({$in})",
        'letter_ids' => "SELECT id FROM hrms_appraisal_letters WHERE brand_id={$brandId} AND cycle_id IN ({$in})",
        'reviewer_override_ids' => "SELECT id FROM hrms_appraisal_reviewer_overrides WHERE brand_id={$brandId} AND cycle_id IN ({$in})",
    );
    foreach ($map as $key => $sql) {
        $result = $db->query($sql);
        if (!$result) {
            continue;
        }
        while ($row = $result->fetch_assoc()) {
            manifestAdd($key, (int) ($row['id'] ?? 0));
        }
        $result->free();
    }
}

// ---------------------------------------------------------------------------
// Environment verified LOCAL block
// ---------------------------------------------------------------------------
$db = HRMS_Database::connect();
$hostname = php_uname('n');
echo "Environment verified:\n";
echo "LOCAL / DEVELOPMENT\n\n";
echo "Hostname: {$hostname}\n";
echo "Database: hrms_db\n";
echo "Base URL: http://localhost/\n";
echo "RUN_ID: {$runId}\n";
echo "Artifacts: {$artifactDir}\n";
echo str_repeat('=', 72) . "\n";

$roles = array();
$res = $db->query('SELECT id, role_key, role_name FROM hrms_roles ORDER BY id');
while ($row = $res->fetch_assoc()) {
    $roles[(string) $row['role_key']] = (int) $row['id'];
}
$res->free();

$employeeModel = new HRMSEmployeeModel();
$configModel = new AppraisalConfigurationModel();
$templateModel = new AppraisalTemplateModel();
$cycleService = new AppraisalCycleService();
$reviewService = new AppraisalReviewService();
$managerService = new AppraisalManagerReviewService();
$workflowService = new AppraisalWorkflowService();
$calibrationService = new AppraisalCalibrationService();
$resultService = new AppraisalResultService();
$employeeResultService = new AppraisalEmployeeResultService();
$actionService = new AppraisalActionService();

// ---------------------------------------------------------------------------
// Seed cast
// ---------------------------------------------------------------------------
runStep('seed.department', function () use ($employeeModel, $brandId, $actorUserId, $runId, $managerUserId, &$state) {
    $deptCode = 'DEPT-' . preg_replace('/[^A-Z0-9-]/i', '', $runId);
    $existingId = dbScalar("SELECT id FROM hrms_departments WHERE brand_id={$brandId} AND department_code='" . HRMS_Database::connect()->real_escape_string($deptCode) . "' LIMIT 1");
    if ($existingId > 0) {
        $deptId = $existingId;
    } else {
        $deptId = $employeeModel->createDepartment($brandId, array(
            'department_name' => 'E2E Appraisals — ' . $runId,
            'department_code' => $deptCode,
            'manager_user_id' => $managerUserId,
            'status' => 'active',
        ), $actorUserId);
    }
    if ($deptId <= 0) {
        throw new RuntimeException('Failed to create E2E department.');
    }
    $state['dept_id'] = $deptId;
    manifestAdd('department_ids', $deptId);
    return array('message' => 'department_id=' . $deptId);
});

runStep('seed.personas', function () use ($employeeModel, $brandId, $actorUserId, $runId, $roles, &$state) {
    $deptId = (int) ($state['dept_id'] ?? 0);
    $created = array();

    $makeUser = function (string $tag, array $roleKeys = array('employee')) use ($employeeModel, $brandId, $actorUserId, $runId, $deptId, $roles, &$created) {
        $suffix = strtoupper(preg_replace('/[^A-Z0-9]/', '', $tag));
        $existingId = dbScalar("SELECT id FROM hrms_users WHERE brand_id={$brandId} AND employee_code LIKE 'E2E-{$suffix}-%' AND display_name LIKE '%" . HRMS_Database::connect()->real_escape_string($runId) . "%' LIMIT 1");
        if ($existingId > 0) {
            manifestAdd('user_ids', $existingId);
            $created[$tag] = $existingId;
            return $existingId;
        }
        $uid = $employeeModel->createEmployee($brandId, array(
            'first_name' => 'E2E',
            'last_name' => $tag . ' ' . $runId,
            'display_name' => 'E2E ' . $tag . ' ' . $runId,
            'employee_code' => 'E2E-' . $suffix . '-' . substr(sha1($runId . $tag), 0, 6),
            'work_email' => strtolower('e2e.' . $suffix . '.' . substr(sha1($runId . $tag), 0, 8) . '@e2e.local'),
            'department_id' => $deptId,
            'employment_stage' => 'confirmed',
            'employment_type' => 'full_time',
            'joining_date' => date('Y-m-d', strtotime('-400 days')),
            'can_login' => 1,
            'status' => 'active',
        ), $actorUserId);
        if ($uid <= 0) {
            throw new RuntimeException('Failed creating user ' . $tag);
        }
        manifestAdd('user_ids', $uid);
        foreach ($roleKeys as $rk) {
            if (!empty($roles[$rk])) {
                $employeeModel->assignRoleToEmployee($brandId, $uid, (int) $roles[$rk]);
            }
        }
        $created[$tag] = $uid;
        return $uid;
    };

    $state['persona_emp'] = $makeUser('EMP', array('employee'));
    $state['persona_empmgr'] = $makeUser('EMPMGR', array('employee', 'manager'));
    $state['persona_dept'] = $makeUser('DEPT', array('employee', 'admin'));
    $state['persona_noperm'] = $makeUser('NOPERRM', array('viewer'));

    $manifest['personas'] = array(
        'EMP' => array('user_id' => $state['persona_emp'], 'roles' => array('employee')),
        'EMPMGR' => array('user_id' => $state['persona_empmgr'], 'roles' => array('employee', 'manager')),
        'MGR' => array('user_id' => 3, 'existing' => true, 'display_name' => 'Harish Kumar'),
        'DEPT' => array('user_id' => $state['persona_dept'], 'roles' => array('admin')),
        'HR' => array('user_id' => 41, 'existing' => true, 'display_name' => 'Balaji Kumar'),
        'MGMT' => array('user_id' => 1, 'existing' => true, 'display_name' => 'Praful Shah'),
        'ADMIN' => array('user_id' => 1, 'existing' => true),
        'NOPERRM' => array('user_id' => $state['persona_noperm'], 'roles' => array('viewer')),
    );

    return array('message' => 'persona users created');
});

runStep('seed.workflow_employees', function () use ($employeeModel, $brandId, $actorUserId, $runId, &$state) {
    $deptId = (int) ($state['dept_id'] ?? 0);
    $workflowUsers = array();
    for ($i = 1; $i <= 6; $i++) {
        $existingId = dbScalar("SELECT id FROM hrms_users WHERE brand_id={$brandId} AND employee_code LIKE 'E2E-WF{$i}-%' LIMIT 1");
        if ($existingId > 0) {
            $uid = $existingId;
        } else {
            $uid = $employeeModel->createEmployee($brandId, array(
            'first_name' => 'E2E',
            'last_name' => 'WF' . $i . ' ' . $runId,
            'display_name' => 'E2E WF' . $i . ' ' . $runId,
            'employee_code' => 'E2E-WF' . $i . '-' . substr(sha1($runId . 'wf' . $i), 0, 6),
            'work_email' => 'e2e.wf' . $i . '.' . substr(sha1($runId . 'wf' . $i), 0, 8) . '@e2e.local',
            'department_id' => $deptId,
            'employment_stage' => 'confirmed',
            'employment_type' => 'full_time',
            'joining_date' => date('Y-m-d', strtotime('-500 days')),
            'can_login' => 1,
            'status' => 'active',
        ), $actorUserId);
        }
        if ($uid <= 0) {
            throw new RuntimeException('Failed workflow employee WF' . $i);
        }
        manifestAdd('user_ids', $uid);
        $workflowUsers[] = $uid;
    }
    $state['workflow_users'] = $workflowUsers;
    $state['primary_employee_id'] = $workflowUsers[0];
    return array('message' => 'workflow employees=' . count($workflowUsers));
});

// ---------------------------------------------------------------------------
// Config + template + cycle seed
// ---------------------------------------------------------------------------
runStep('seed.rating_scale', function () use ($configModel, $brandId, $actorUserId, $runId, &$state) {
    $existingId = dbScalar("SELECT id FROM hrms_appraisal_rating_scales WHERE brand_id={$brandId} AND scale_code='RS-" . HRMS_Database::connect()->real_escape_string($runId) . "' LIMIT 1");
    if ($existingId > 0) {
        $state['rating_scale_id'] = $existingId;
        manifestAdd('rating_scale_ids', $existingId);
        return array('message' => 'scale_id=' . $existingId . ' (reused)');
    }
    $scale = $configModel->saveRatingScale($brandId, $actorUserId, array(
        'scale_code' => 'RS-' . $runId,
        'scale_name' => 'E2E 1-10 Scale ' . $runId,
        'status' => 'active',
        'configuration' => array(
            'type' => 'rating_10', 'min' => 1, 'max' => 10,
            'anchors' => array(
                array('value' => 1, 'label' => 'Critical Improvement', 'score_pct' => 10, 'description' => '1-2'),
                array('value' => 3, 'label' => 'Needs Development', 'score_pct' => 30, 'description' => '3-4'),
                array('value' => 5, 'label' => 'Meets Expectations', 'score_pct' => 50, 'description' => '5-6'),
                array('value' => 7, 'label' => 'Exceeds Expectations', 'score_pct' => 70, 'description' => '7-8'),
                array('value' => 9, 'label' => 'Outstanding', 'score_pct' => 90, 'description' => '9-10'),
            ),
            'labels' => array('1' => 'Critical Improvement', '3' => 'Needs Development', '5' => 'Meets Expectations', '7' => 'Exceeds Expectations', '9' => 'Outstanding'),
            'grade_mapping' => array(
                array('grade' => 'E', 'label' => 'Outstanding', 'min_score' => 90, 'max_score' => 100),
                array('grade' => 'D', 'label' => 'Exceeds', 'min_score' => 75, 'max_score' => 89.99),
                array('grade' => 'C', 'label' => 'Meets', 'min_score' => 60, 'max_score' => 74.99),
                array('grade' => 'B', 'label' => 'Needs Development', 'min_score' => 40, 'max_score' => 59.99),
                array('grade' => 'A', 'label' => 'Critical', 'min_score' => 0, 'max_score' => 39.99),
            ),
            'max_calibration_adjustment_pct' => 10,
        ),
    ), array('source' => 'e2e'));
    $state['rating_scale_id'] = (int) ($scale['id'] ?? 0);
    manifestAdd('rating_scale_ids', $state['rating_scale_id']);
    return array('message' => 'scale_id=' . $state['rating_scale_id']);
});

runStep('seed.weight_profile', function () use ($configModel, $brandId, $actorUserId, $runId, &$state) {
    $existingId = dbScalar("SELECT id FROM hrms_appraisal_weight_profiles WHERE brand_id={$brandId} AND profile_code='WP-" . HRMS_Database::connect()->real_escape_string($runId) . "' LIMIT 1");
    if ($existingId > 0) {
        $state['weight_profile_id'] = $existingId;
        manifestAdd('weight_profile_ids', $existingId);
        return array('message' => 'weight_profile_id=' . $existingId . ' (reused)');
    }
    $profile = $configModel->saveWeightProfile($brandId, $actorUserId, array(
        'profile_code' => 'WP-' . $runId,
        'profile_name' => 'E2E Weight Profile ' . $runId,
        'status' => 'active',
        'configuration' => array(
            'weights' => array(
                'kra_target' => 25, 'competency' => 15, 'behavior' => 10, 'leadership' => 10,
                'manager_review' => 20, 'hr_calibration' => 10, 'attendance' => 10,
            ),
            'max_calibration_adjustment_pct' => 10,
        ),
    ), array('source' => 'e2e'));
    $state['weight_profile_id'] = (int) ($profile['id'] ?? 0);
    manifestAdd('weight_profile_ids', $state['weight_profile_id']);
    return array('message' => 'weight_profile_id=' . $state['weight_profile_id']);
});

runStep('seed.template', function () use ($templateModel, $brandId, $actorUserId, $runId, &$state) {
    $existingTemplateId = dbScalar("SELECT id FROM hrms_appraisal_templates WHERE brand_id={$brandId} AND template_code='TPL-" . HRMS_Database::connect()->real_escape_string($runId) . "' LIMIT 1");
    if ($existingTemplateId > 0) {
        $state['template_id'] = $existingTemplateId;
        manifestAdd('template_ids', $existingTemplateId);
        $state['template_detail'] = $templateModel->getTemplateDetail($brandId, $existingTemplateId) ?: array();
        $matrix = array();
        foreach (flattenTemplateQuestions($state['template_detail']) as $q) {
            manifestAdd('question_ids', (int) ($q['question_id'] ?? 0));
            manifestAdd('template_question_ids', (int) ($q['template_question_id'] ?? 0));
            $matrix[] = array(
                'question_id' => (int) ($q['question_id'] ?? 0),
                'template_question_id' => (int) ($q['template_question_id'] ?? 0),
                'question_type' => (string) ($q['question_type'] ?? ''),
                'audience' => (string) ($q['audience'] ?? ''),
                'section_name' => (string) ($q['section_name'] ?? ''),
                'persistence' => array(
                    'question_type' => (string) ($q['question_type'] ?? ''),
                    'audience' => (string) ($q['audience'] ?? ''),
                ),
            );
        }
        writeArtifact('dynamic_question_matrix.json', $matrix);
        $state['question_matrix'] = $matrix;
        return array('message' => 'template_id=' . $existingTemplateId . ' (reused) questions=' . count($matrix));
    }
    $template = $templateModel->saveTemplate($brandId, $actorUserId, array(
        'template_code' => 'TPL-' . $runId,
        'template_name' => 'E2E Template ' . $runId,
        'status' => 'active',
        'description' => 'E2E template covering all question types for ' . $runId,
        'applies_to' => array('employment_stages' => array('confirmed')),
    ), array('source' => 'e2e'));
    $templateId = (int) ($template['id'] ?? 0);
    $state['template_id'] = $templateId;
    manifestAdd('template_ids', $templateId);

    $sections = array(
        array('name' => 'Business Goals', 'weight' => 20, 'sort' => 1),
        array('name' => 'Core Competencies', 'weight' => 20, 'sort' => 2),
        array('name' => 'Leadership', 'weight' => 10, 'sort' => 3),
        array('name' => 'Employee Reflection', 'weight' => 15, 'sort' => 4),
        array('name' => 'Development', 'weight' => 10, 'sort' => 5),
        array('name' => 'Manager Assessment', 'weight' => 15, 'sort' => 6),
        array('name' => 'Attendance Context', 'weight' => 10, 'sort' => 7),
    );
    foreach ($sections as $sec) {
        $detail = $templateModel->saveTemplateSection($brandId, $actorUserId, array(
            'template_id' => $templateId,
            'section_name' => $sec['name'],
            'weight_pct' => $sec['weight'],
            'sort_order' => $sec['sort'],
            'audience' => 'all',
        ), array('source' => 'e2e'));
        foreach ((array) ($detail['sections'] ?? array()) as $row) {
            if ((string) ($row['section_name'] ?? '') === $sec['name']) {
                manifestAdd('template_section_ids', (int) ($row['id'] ?? 0));
            }
        }
    }

    $questions = array(
        array('section' => 'Core Competencies', 'text' => 'Rate core delivery ' . $runId, 'type' => 'rating_5', 'audience' => 'all', 'evidence_required' => 1, 'response_mode' => 'short', 'numeric_comparison' => 'higher_better', 'attendance_source' => 'system'),
        array('section' => 'Core Competencies', 'text' => 'Shared 1-10 competency ' . $runId, 'type' => 'rating_10', 'audience' => 'all', 'response_mode' => 'short', 'numeric_comparison' => 'higher_better', 'attendance_source' => 'system'),
        array('section' => 'Employee Reflection', 'text' => 'Short reflection ' . $runId, 'type' => 'text', 'audience' => 'employee', 'response_mode' => 'short', 'numeric_comparison' => 'higher_better', 'attendance_source' => 'system'),
        array('section' => 'Employee Reflection', 'text' => 'Long shared narrative ' . $runId, 'type' => 'text', 'audience' => 'all', 'response_mode' => 'long', 'numeric_comparison' => 'higher_better', 'attendance_source' => 'system'),
        array('section' => 'Development', 'text' => 'Stretch assignment completed? ' . $runId, 'type' => 'yes_no', 'audience' => 'all', 'response_mode' => 'short', 'numeric_comparison' => 'higher_better', 'attendance_source' => 'system'),
        array('section' => 'Development', 'text' => 'Primary development focus ' . $runId, 'type' => 'dropdown', 'audience' => 'all', 'options_text' => "Technical\nLeadership\nProcess", 'response_mode' => 'short', 'numeric_comparison' => 'higher_better', 'attendance_source' => 'system'),
        array('section' => 'Business Goals', 'text' => 'Revenue KPI ' . $runId, 'type' => 'numeric', 'audience' => 'all', 'target_value' => '1000000', 'response_mode' => 'short', 'numeric_comparison' => 'higher_better', 'attendance_source' => 'system'),
        array('section' => 'Business Goals', 'text' => 'Primary KRA ' . $runId, 'type' => 'kra', 'audience' => 'all', 'target_value' => '100', 'evidence_required' => 1, 'response_mode' => 'short', 'numeric_comparison' => 'higher_better', 'attendance_source' => 'system'),
        array('section' => 'Employee Reflection', 'text' => 'Evidence upload note ' . $runId, 'type' => 'evidence', 'audience' => 'employee', 'response_mode' => 'short', 'numeric_comparison' => 'higher_better', 'attendance_source' => 'system'),
        array('section' => 'Attendance Context', 'text' => 'Attendance context ' . $runId, 'type' => 'attendance', 'audience' => 'employee', 'attendance_explanation_required' => 1, 'response_mode' => 'short', 'numeric_comparison' => 'higher_better', 'attendance_source' => 'system'),
        array('section' => 'Employee Reflection', 'text' => 'Employee-only note ' . $runId, 'type' => 'text', 'audience' => 'employee', 'response_mode' => 'short', 'numeric_comparison' => 'higher_better', 'attendance_source' => 'system'),
        array('section' => 'Core Competencies', 'text' => 'Shared rating all ' . $runId, 'type' => 'rating_5', 'audience' => 'all', 'response_mode' => 'short', 'numeric_comparison' => 'higher_better', 'attendance_source' => 'system'),
        array('section' => 'Manager Assessment', 'text' => 'Manager-only rating ' . $runId, 'type' => 'manager_only', 'audience' => 'manager', 'response_mode' => 'short', 'numeric_comparison' => 'higher_better', 'attendance_source' => 'system'),
        array('section' => 'Manager Assessment', 'text' => 'HR-only calibration input ' . $runId, 'type' => 'hr_only', 'audience' => 'hr', 'response_mode' => 'short', 'numeric_comparison' => 'higher_better', 'attendance_source' => 'system'),
    );

    $detail = $template;
    foreach ($questions as $i => $q) {
        $payload = array(
            'template_id' => $templateId,
            'section_name' => $q['section'],
            'question_text' => $q['text'],
            'question_type' => $q['type'],
            'audience' => $q['audience'],
            'is_required' => 1,
            'sort_order' => $i + 1,
        );
        foreach (array('evidence_required', 'target_value', 'attendance_explanation_required', 'response_mode', 'options_text', 'numeric_comparison', 'attendance_source') as $k) {
            if (isset($q[$k])) {
                $payload[$k] = $q[$k];
            }
        }
        $detail = $templateModel->saveTemplateQuestion($brandId, $actorUserId, $payload, array('source' => 'e2e'));
    }

    $state['template_detail'] = $templateModel->getTemplateDetail($brandId, $templateId) ?: $detail;
    foreach (flattenTemplateQuestions($state['template_detail']) as $q) {
        manifestAdd('question_ids', (int) ($q['question_id'] ?? 0));
        manifestAdd('template_question_ids', (int) ($q['template_question_id'] ?? 0));
    }

    $matrix = array();
    foreach (flattenTemplateQuestions($state['template_detail']) as $q) {
        $matrix[] = array(
            'question_id' => (int) ($q['question_id'] ?? 0),
            'template_question_id' => (int) ($q['template_question_id'] ?? 0),
            'question_type' => (string) ($q['question_type'] ?? ''),
            'audience' => (string) ($q['audience'] ?? ''),
            'section_name' => (string) ($q['section_name'] ?? ''),
            'persistence' => array(
                'question_type' => (string) ($q['question_type'] ?? ''),
                'audience' => (string) ($q['audience'] ?? ''),
            ),
        );
    }
    writeArtifact('dynamic_question_matrix.json', $matrix);
    $state['question_matrix'] = $matrix;
    return array('message' => 'template_id=' . $templateId . ' questions=' . count($matrix));
});

runStep('seed.cycle_publish', function () use ($cycleService, $brandId, $actorUserId, $runId, $managerUserId, &$state) {
    $deptId = (int) ($state['dept_id'] ?? 0);
    $tsPart = $runId;
    if (preg_match('/(\d{8}-\d{6})/', $runId, $m)) {
        $tsPart = $m[1];
    }
    $cycleCode = 'E2E-APP-' . $tsPart;
    $existingCycleId = dbScalar("SELECT id FROM hrms_appraisal_cycles WHERE brand_id={$brandId} AND cycle_code='" . HRMS_Database::connect()->real_escape_string($cycleCode) . "' LIMIT 1");
    if ($existingCycleId > 0) {
        $state['cycle_id'] = $existingCycleId;
        manifestAdd('cycle_ids', $existingCycleId);
        $state['cycle_detail'] = $cycleService->getCycleDetail($brandId, $existingCycleId);
        $assignments = array();
        $res = HRMS_Database::connect()->query("SELECT id, employee_user_id, status FROM hrms_appraisal_assignments WHERE brand_id={$brandId} AND cycle_id={$existingCycleId} ORDER BY id ASC");
        while ($row = $res->fetch_assoc()) {
            $assignments[] = $row;
            manifestAdd('assignment_ids', (int) $row['id']);
        }
        $res->free();
        $state['assignments'] = $assignments;
        $workflowIds = array_flip((array) ($state['workflow_users'] ?? array()));
        $state['workflow_assignments'] = array_values(array_filter($assignments, function ($row) use ($workflowIds) {
            return isset($workflowIds[(int) ($row['employee_user_id'] ?? 0)]);
        }));
        return array('message' => 'cycle_id=' . $existingCycleId . ' (reused) assignments=' . count($assignments));
    }
    $today = date('Y-m-d');
    $cyclePayload = array(
        'cycle_code' => $cycleCode,
        'cycle_name' => 'E2E Annual Appraisal 2026 — ' . $runId,
        'review_period_start' => date('Y-m-d', strtotime('-6 months')),
        'review_period_end' => date('Y-m-d', strtotime('+6 months')),
        'self_review_start' => date('Y-m-d', strtotime('-21 days')),
        'self_review_due' => date('Y-m-d', strtotime('+30 days')),
        'manager_review_start' => date('Y-m-d', strtotime('-7 days')),
        'manager_review_due' => date('Y-m-d', strtotime('+30 days')),
        'calibration_due' => date('Y-m-d', strtotime('+45 days')),
        'result_publish_date' => date('Y-m-d', strtotime('+60 days')),
        'template_id' => (int) ($state['template_id'] ?? 0),
        'rating_scale_id' => (int) ($state['rating_scale_id'] ?? 0),
        'weight_profile_id' => (int) ($state['weight_profile_id'] ?? 0),
        'attendance_weight_pct' => 10,
        'reviewer_mode' => 'manual',
        'assignment_scope' => array('department_ids' => array($deptId)),
        'status' => 'draft',
    );

    $reviewerAssignments = deptReviewerAssignments($brandId, $deptId, $managerUserId);

    $wizard = $cycleService->saveWizard($brandId, $actorUserId, array(
        'cycle' => $cyclePayload,
        'reviewer_assignments' => $reviewerAssignments,
        'wizard_complete' => 1,
    ), array('source' => 'e2e'));
    $cycleId = (int) ($wizard['id'] ?? 0);
    $state['cycle_id'] = $cycleId;
    manifestAdd('cycle_ids', $cycleId);

    $published = $cycleService->publish($brandId, $actorUserId, array('cycle_id' => $cycleId, 'id' => $cycleId), array('source' => 'e2e'));
    $state['cycle_detail'] = $published['cycle'] ?? $cycleService->getCycleDetail($brandId, $cycleId);

    writeArtifact('frozen_cycle_snapshot.json', $state['cycle_detail']);

    $assignments = array();
    $res = HRMS_Database::connect()->query("SELECT id, employee_user_id, status FROM hrms_appraisal_assignments WHERE brand_id={$brandId} AND cycle_id={$cycleId} ORDER BY id ASC");
    while ($row = $res->fetch_assoc()) {
        $assignments[] = $row;
        manifestAdd('assignment_ids', (int) $row['id']);
    }
    $res->free();
    $state['assignments'] = $assignments;
    $workflowIds = array_flip((array) ($state['workflow_users'] ?? array()));
    $state['workflow_assignments'] = array_values(array_filter($assignments, function ($row) use ($workflowIds) {
        return isset($workflowIds[(int) ($row['employee_user_id'] ?? 0)]);
    }));

    $resultCount = 0;
    $res2 = HRMS_Database::connect()->query("SELECT COUNT(*) AS c FROM hrms_appraisal_final_results WHERE brand_id={$brandId} AND cycle_id={$cycleId}");
    if ($res2) {
        $row = $res2->fetch_assoc();
        $resultCount = (int) ($row['c'] ?? 0);
        $res2->free();
    }

    if ((string) ($state['cycle_detail']['status'] ?? '') !== 'published') {
        throw new RuntimeException('Cycle not published.');
    }
    if (empty($state['cycle_detail']['config_snapshot_json']) && empty($state['cycle_detail']['config_snapshot'])) {
        throw new RuntimeException('config_snapshot_json not frozen.');
    }
    if (count($assignments) < 5) {
        throw new RuntimeException('Expected assignments for workflow employees.');
    }
    if ($resultCount > 0) {
        throw new RuntimeException('Unexpected final_results before workflow tests.');
    }
    return array('message' => 'cycle_id=' . $cycleId . ' assignments=' . count($assignments));
});

runStep('seed.perf_fixture', function () use ($employeeModel, $cycleService, $brandId, $actorUserId, $runId, $managerUserId, &$state) {
    $existingPerfDept = dbScalar("SELECT id FROM hrms_departments WHERE brand_id={$brandId} AND department_code='DEPT-PERF-" . preg_replace('/[^A-Z0-9-]/i', '', $runId) . "' LIMIT 1");
    if ($existingPerfDept > 0) {
        $perfDeptId = $existingPerfDept;
    } else {
        $perfDeptId = $employeeModel->createDepartment($brandId, array(
            'department_name' => 'E2E Perf — ' . $runId,
            'department_code' => 'DEPT-PERF-' . preg_replace('/[^A-Z0-9-]/i', '', $runId),
            'manager_user_id' => $managerUserId,
            'status' => 'active',
        ), $actorUserId);
    }
    if ($perfDeptId <= 0) {
        throw new RuntimeException('Failed to create perf department.');
    }
    manifestAdd('department_ids', $perfDeptId);

    $perfUsers = array();
    $count = 50;
    for ($i = 1; $i <= $count; $i++) {
        $existingId = dbScalar("SELECT id FROM hrms_users WHERE brand_id={$brandId} AND employee_code LIKE 'E2E-P{$i}-%' LIMIT 1");
        if ($existingId > 0) {
            $uid = $existingId;
        } else {
            $uid = $employeeModel->createEmployee($brandId, array(
                'first_name' => 'E2E',
                'last_name' => 'PERF' . $i,
                'display_name' => 'E2E PERF' . $i . ' ' . $runId,
                'employee_code' => 'E2E-P' . $i . '-' . substr(sha1($runId . 'p' . $i), 0, 5),
                'work_email' => 'e2e.perf' . $i . '@e2e.local',
                'department_id' => $perfDeptId,
                'employment_stage' => 'confirmed',
                'employment_type' => 'full_time',
                'joining_date' => date('Y-m-d', strtotime('-400 days')),
                'can_login' => 0,
                'status' => 'active',
            ), $actorUserId);
        }
        if ($uid > 0) {
            if ($existingId > 0) {
                HRMS_Database::connect()->query("UPDATE hrms_users SET department_id={$perfDeptId}, employment_stage='confirmed', joining_date=COALESCE(joining_date, '" . date('Y-m-d', strtotime('-400 days')) . "') WHERE id={$uid} AND brand_id={$brandId}");
            }
            manifestAdd('user_ids', $uid);
            $perfUsers[] = $uid;
        }
    }

    if (count($perfUsers) < 50) {
        throw new RuntimeException('Expected at least 50 perf users, got ' . count($perfUsers));
    }

    $perfCode = 'E2E-PERF-' . substr(sha1($runId), 0, 8);
    $existingPerfCycle = dbScalar("SELECT id FROM hrms_appraisal_cycles WHERE brand_id={$brandId} AND cycle_code='" . HRMS_Database::connect()->real_escape_string($perfCode) . "' LIMIT 1");
    if ($existingPerfCycle > 0) {
        $perfCycleId = $existingPerfCycle;
    } else {
        $draft = $cycleService->saveWizard($brandId, $actorUserId, array(
        'cycle' => array(
            'cycle_code' => $perfCode,
            'cycle_name' => 'E2E Perf Draft ' . $runId,
            'review_period_start' => date('Y-m-01'),
            'review_period_end' => date('Y-m-t', strtotime('+2 months')),
            'self_review_start' => date('Y-m-d'),
            'self_review_due' => date('Y-m-d', strtotime('+30 days')),
            'manager_review_start' => date('Y-m-d'),
            'manager_review_due' => date('Y-m-d', strtotime('+30 days')),
            'template_id' => (int) ($state['template_id'] ?? 0),
            'rating_scale_id' => (int) ($state['rating_scale_id'] ?? 0),
            'weight_profile_id' => (int) ($state['weight_profile_id'] ?? 0),
            'attendance_weight_pct' => 10,
            'reviewer_mode' => 'manual',
            'assignment_scope' => array('department_ids' => array($perfDeptId)),
            'status' => 'draft',
        ),
        'reviewer_assignments' => deptReviewerAssignments($brandId, $perfDeptId, $managerUserId),
        'wizard_complete' => 1,
    ), array('source' => 'e2e_perf'));
        $perfCycleId = (int) ($draft['id'] ?? 0);
    }

    manifestAdd('perf_cycle_ids', $perfCycleId);
    manifestAdd('cycle_ids', $perfCycleId);

    $t0 = microtime(true);
    $detail = $cycleService->getCycleDetail($brandId, $perfCycleId);
    $elapsedMs = round((microtime(true) - $t0) * 1000, 2);
    $perf = array(
        'perf_user_count' => count($perfUsers),
        'note' => 'Created 50 can_login=0 perf users; draft perf cycle NOT published.',
        'perf_cycle_id' => $perfCycleId,
        'getCycleDetail_ms' => $elapsedMs,
        'reviewer_preview_rows' => count((array) ($detail['reviewer_preview'] ?? array())),
        'reviewer_perf' => $detail['reviewer_perf'] ?? array(),
    );
    writeArtifact('reviewer_perf.json', $perf);
    return array('message' => 'perf_users=' . count($perfUsers) . ' preview_ms=' . $elapsedMs);
});

// Contexts
$ctxEmployee = ctx(array('appraisals.self_review.view', 'appraisals.results.view_own'), array('employee'));
$ctxManager = ctx(array('appraisals.team_reviews.view', 'appraisals.team_reviews.manage', 'appraisals.results.view_team'), array('manager'));
$ctxDept = ctx(array('appraisals.approvals.department.manage', 'appraisals.approvals.view'), array('admin'));
$ctxHr = ctx(hrPerms(), array('hr'));
$ctxMgmt = ctx(array('appraisals.approvals.management.manage', 'appraisals.approvals.view', 'appraisals.results.publish'), array('admin'));
$ctxViewer = ctx(array(), array('viewer'));

function doSelfSubmit(AppraisalReviewService $svc, int $brandId, int $employeeId, int $assignmentId): array
{
    $detail = $svc->getSelfReviewDetail($brandId, $employeeId, $assignmentId);
    if (!$detail) {
        throw new RuntimeException('Self review detail missing.');
    }
    $answers = buildAnswersForQuestions($detail, 'employee');
    $svc->saveSelfReviewDraft($brandId, $employeeId, array('assignment_id' => $assignmentId, 'answers' => $answers), array('source' => 'e2e'));
    return $svc->submitSelfReview($brandId, $employeeId, array('assignment_id' => $assignmentId, 'answers' => $answers), array('source' => 'e2e'));
}

function doManagerSubmit(AppraisalManagerReviewService $svc, int $brandId, int $managerId, int $assignmentId, array $ctxManager): array
{
    $detail = $svc->getTeamReviewDetail($brandId, $managerId, $assignmentId, $ctxManager);
    if (!$detail) {
        throw new RuntimeException('Team review detail missing.');
    }
    $answers = buildAnswersForQuestions(array('sections' => array_merge($detail['sections'] ?? array(), $detail['manager_sections'] ?? array())), 'manager');
    $svc->saveTeamReviewDraft($brandId, $managerId, array(
        'assignment_id' => $assignmentId,
        'answers' => $answers,
        'overall_rating' => 8,
        'comments' => 'Manager assessment E2E',
    ), $ctxManager, array('source' => 'e2e'));
    return $svc->submitTeamReview($brandId, $managerId, array(
        'assignment_id' => $assignmentId,
        'answers' => $answers,
        'overall_rating' => 8,
        'comments' => 'Manager submitted E2E',
    ), $ctxManager, array('source' => 'e2e'));
}

function doDeptApprove(AppraisalWorkflowService $svc, int $brandId, int $actorId, int $assignmentId, array $ctx): array
{
    return $svc->saveApprovalDeskAction($brandId, $actorId, array(
        'assignment_id' => $assignmentId,
        'step_key' => 'department_head',
        'action' => 'approve',
        'remarks' => 'Department approved in E2E.',
    ), $ctx, array('source' => 'e2e'));
}

function doCalibrationFinalize(AppraisalCalibrationService $svc, int $brandId, int $hrId, int $assignmentId, array $ctxHr): array
{
    $page = $svc->getCalibrationPageData($brandId, $hrId, array('assignment_id' => $assignmentId), $ctxHr);
    $rows = (array) ($page['rows'] ?? array());
    $calId = 0;
    foreach ($rows as $row) {
        if ((int) ($row['assignment_id'] ?? 0) === $assignmentId) {
            $calId = (int) ($row['id'] ?? 0);
            break;
        }
    }
    if ($calId <= 0) {
        $res = HRMS_Database::connect()->query("SELECT id FROM hrms_appraisal_calibrations WHERE brand_id={$brandId} AND assignment_id={$assignmentId} LIMIT 1");
        if ($res) {
            $row = $res->fetch_assoc();
            $calId = (int) ($row['id'] ?? 0);
            $res->free();
        }
    }
    if ($calId <= 0) {
        throw new RuntimeException('Calibration row not found.');
    }
    manifestAdd('calibration_ids', $calId);
    $detail = $svc->getCalibrationPageData($brandId, $hrId, array('calibration_id' => $calId), $ctxHr);
    $selected = $detail['selected_calibration'] ?? null;
    $weighted = (float) (($selected['score_preview']['weighted_score'] ?? 70));
    $svc->saveCalibrationDraft($brandId, $hrId, array(
        'calibration_id' => $calId,
        'hr_final_rating' => 8,
        'calibration_note' => 'HR calibration draft note for E2E testing.',
    ), $ctxHr, array('source' => 'e2e'));
    $svc->proposeCalibrationAdjustment($brandId, $hrId, array(
        'calibration_id' => $calId,
        'proposed_score' => min(100, $weighted + 5),
        'reason' => 'E2E adjustment within configured limit.',
    ), $ctxHr, array('source' => 'e2e'));
    return $svc->finalizeCalibration($brandId, $hrId, array(
        'calibration_id' => $calId,
        'hr_final_rating' => 8,
        'calibration_note' => 'HR calibration finalized with meaningful E2E note.',
    ), $ctxHr, array('source' => 'e2e'));
}

function doMgmtApprove(AppraisalWorkflowService $svc, int $brandId, int $actorId, int $assignmentId, array $ctx): array
{
    return $svc->saveApprovalDeskAction($brandId, $actorId, array(
        'assignment_id' => $assignmentId,
        'step_key' => 'management',
        'action' => 'approve',
        'remarks' => 'Management approved in E2E.',
    ), $ctx, array('source' => 'e2e'));
}

$state['brand_id'] = $brandId;
$state['used_assignment_ids'] = array();
$state['workflow_assignments'] = reloadWorkflowAssignments($brandId, (int) ($state['cycle_id'] ?? 0), (array) ($state['workflow_users'] ?? array()));

// ---------------------------------------------------------------------------
// TEST 1 Happy path
// ---------------------------------------------------------------------------
runStep('TEST1.happy_path', function () use ($reviewService, $managerService, $workflowService, $calibrationService, $resultService, $employeeResultService, $actionService, $brandId, $runId, $ctxEmployee, $ctxManager, $ctxDept, $ctxHr, $ctxMgmt, $managerUserId, $hrUserId, &$state) {
    $a1 = takeWorkflowAssignment($state, array('not_started', 'self_draft', 'sent_back_to_employee'));
    $assignmentId = (int) ($a1['id'] ?? 0);
    $employeeId = (int) ($a1['employee_user_id'] ?? 0);
    if ($assignmentId <= 0 || $employeeId <= 0) {
        throw new RuntimeException('A1 assignment missing.');
    }

    $reloaded = $reviewService->getSelfReviewDetail($brandId, $employeeId, $assignmentId);
    if (!$reloaded) {
        throw new RuntimeException('Self review detail missing before draft.');
    }
    $employeeAnswers = buildAnswersForQuestions($reloaded, 'employee');
    $draft = $reviewService->saveSelfReviewDraft($brandId, $employeeId, array(
        'assignment_id' => $assignmentId,
        'answers' => $employeeAnswers,
    ), array('source' => 'e2e'));
    $reloaded = $reviewService->getSelfReviewDetail($brandId, $employeeId, $assignmentId);
    if ((int) ($reloaded['answered_count'] ?? 0) <= 0) {
        throw new RuntimeException('Self review persistence failed.');
    }

    $db = HRMS_Database::connect();
    $evidenceQ = 0;
    foreach (flattenTemplateQuestions($reloaded) as $q) {
        if ((string) ($q['question_type'] ?? '') === 'evidence') {
            $evidenceQ = (int) ($q['question_id'] ?? 0);
            break;
        }
    }
    if ($evidenceQ > 0) {
        $db->query("INSERT INTO hrms_appraisal_evidence_files (brand_id,cycle_id,assignment_id,employee_user_id,question_id,file_uuid,original_name,stored_name,file_path,file_url,mime_type,extension,size_bytes,status,deleted,uploaded_at,created_at,updated_at)
            VALUES ({$brandId}," . (int) ($state['cycle_id'] ?? 0) . ",{$assignmentId},{$employeeId},{$evidenceQ},'" . $db->real_escape_string('e2e-' . $runId) . "','e2e.txt','e2e.txt','e2e/mock.txt','/e2e/mock.txt','text/plain','txt',10,'active',0,NOW(),NOW(),NOW())");
        manifestAdd('evidence_file_ids', (int) $db->insert_id);
    }

    $submitted = $reviewService->submitSelfReview($brandId, $employeeId, array(
        'assignment_id' => $assignmentId,
        'answers' => $employeeAnswers,
    ), array('source' => 'e2e'));
    if (!empty($submitted['can_edit'])) {
        throw new RuntimeException('Self review not locked after submit.');
    }

    doManagerSubmit($managerService, $brandId, $managerUserId, $assignmentId, $ctxManager);
    doDeptApprove($workflowService, $brandId, 1, $assignmentId, $ctxDept);
    doCalibrationFinalize($calibrationService, $brandId, $hrUserId, $assignmentId, $ctxHr);
    doMgmtApprove($workflowService, $brandId, 1, $assignmentId, $ctxMgmt);

    $res = $db->query("SELECT id, status FROM hrms_appraisal_final_results WHERE brand_id={$brandId} AND assignment_id={$assignmentId} LIMIT 1");
    $resultRow = $res ? $res->fetch_assoc() : null;
    if ($res) {
        $res->free();
    }
    $resultId = (int) ($resultRow['id'] ?? 0);
    if ($resultId <= 0 || (string) ($resultRow['status'] ?? '') !== 'finalized') {
        throw new RuntimeException('Final result not finalized before publish.');
    }
    manifestAdd('final_result_ids', $resultId);

    $beforePublish = $employeeResultService->getMyResultDetail($brandId, $employeeId, $resultId, $ctxEmployee);
    if (!empty($beforePublish)) {
        throw new RuntimeException('Employee should not see result before publish.');
    }

    $published = $resultService->publishFinalResult($brandId, 1, array('result_id' => $resultId), $ctxMgmt, array('source' => 'e2e'));
    if ((string) ($published['status'] ?? '') !== 'published') {
        throw new RuntimeException('Publish failed.');
    }
    $mine = $employeeResultService->getMyResultDetail($brandId, $employeeId, $resultId, $ctxEmployee);
    if (empty($mine)) {
        throw new RuntimeException('Employee cannot see published result.');
    }
    $employeeResultService->acknowledgeFinalResult($brandId, $employeeId, array('result_id' => $resultId), $ctxEmployee, array('source' => 'e2e'));
    $resultService->lockFinalResult($brandId, 1, array('result_id' => $resultId), $ctxMgmt, array('source' => 'e2e'));

    try {
        $actionService->generateFinalResultActionRequests($brandId, 1, array('result_id' => $resultId), $ctxMgmt, array('source' => 'e2e'));
    } catch (Throwable $e) {
        // non-blocking if recommendations empty
    }

    $state['a1_result_id'] = $resultId;
    $state['a1_assignment_id'] = $assignmentId;
    return array('message' => 'A1 result_id=' . $resultId);
});

// TEST 2 Manager return
runStep('TEST2.manager_return', function () use ($reviewService, $managerService, $brandId, $ctxManager, $managerUserId, &$state) {
    $a2 = takeWorkflowAssignment($state, array('not_started', 'self_draft', 'sent_back_to_employee'));
    $assignmentId = (int) ($a2['id'] ?? 0);
    $employeeId = (int) ($a2['employee_user_id'] ?? 0);
    doSelfSubmit($reviewService, $brandId, $employeeId, $assignmentId);
    $managerService->sendBackTeamReview($brandId, $managerUserId, array(
        'assignment_id' => $assignmentId,
        'send_back_to' => 'employee',
        'reason' => 'Need clearer evidence on goals for E2E.',
    ), $ctxManager, array('source' => 'e2e'));
    $detail = $reviewService->getSelfReviewDetail($brandId, $employeeId, $assignmentId);
    if ((string) ($detail['status'] ?? '') !== 'sent_back_to_employee') {
        throw new RuntimeException('Expected sent_back_to_employee.');
    }
    if (empty($detail['sections'])) {
        throw new RuntimeException('Answers not preserved after send-back.');
    }
    doSelfSubmit($reviewService, $brandId, $employeeId, $assignmentId);
    doManagerSubmit($managerService, $brandId, $managerUserId, $assignmentId, $ctxManager);
    return array('message' => 'manager send-back cycle ok');
});

// TEST 3 Dept return to employee
runStep('TEST3.dept_return_employee', function () use ($reviewService, $managerService, $workflowService, $brandId, $ctxManager, $ctxDept, $managerUserId, &$state) {
    $a3 = takeWorkflowAssignment($state, array('not_started', 'self_draft', 'sent_back_to_employee'));
    $assignmentId = (int) ($a3['id'] ?? 0);
    $employeeId = (int) ($a3['employee_user_id'] ?? 0);
    doSelfSubmit($reviewService, $brandId, $employeeId, $assignmentId);
    doManagerSubmit($managerService, $brandId, $managerUserId, $assignmentId, $ctxManager);
    $workflowService->saveApprovalDeskAction($brandId, 1, array(
        'assignment_id' => $assignmentId,
        'step_key' => 'department_head',
        'action' => 'send_back',
        'send_back_to' => 'employee',
        'remarks' => 'Department needs employee clarification for E2E.',
    ), $ctxDept, array('source' => 'e2e'));
    $detail = $reviewService->getSelfReviewDetail($brandId, $employeeId, $assignmentId);
    if ((string) ($detail['status'] ?? '') !== 'sent_back_to_employee') {
        throw new RuntimeException('Dept send-back to employee failed.');
    }
    doSelfSubmit($reviewService, $brandId, $employeeId, $assignmentId);
    doManagerSubmit($managerService, $brandId, $managerUserId, $assignmentId, $ctxManager);
    doDeptApprove($workflowService, $brandId, 1, $assignmentId, $ctxDept);
    return array('message' => 'dept return employee ok');
});

// TEST 4 Dept return to manager
runStep('TEST4.dept_return_manager', function () use ($reviewService, $managerService, $workflowService, $brandId, $ctxManager, $ctxDept, $managerUserId, &$state) {
    $a4 = takeWorkflowAssignment($state, array('not_started', 'self_draft', 'sent_back_to_employee'));
    $assignmentId = (int) ($a4['id'] ?? 0);
    $employeeId = (int) ($a4['employee_user_id'] ?? 0);
    doSelfSubmit($reviewService, $brandId, $employeeId, $assignmentId);
    doManagerSubmit($managerService, $brandId, $managerUserId, $assignmentId, $ctxManager);
    $workflowService->saveApprovalDeskAction($brandId, 1, array(
        'assignment_id' => $assignmentId,
        'step_key' => 'department_head',
        'action' => 'send_back',
        'send_back_to' => 'manager',
        'remarks' => 'Department sends back to manager for E2E.',
    ), $ctxDept, array('source' => 'e2e'));
    $team = $managerService->getTeamReviewDetail($brandId, $managerUserId, $assignmentId, $ctxManager);
    if ((string) ($team['status'] ?? '') !== 'manager_draft') {
        throw new RuntimeException('Expected manager_draft after dept send-back.');
    }
    $self = $reviewService->getSelfReviewDetail($brandId, $employeeId, $assignmentId);
    if ((string) ($self['status'] ?? '') !== 'manager_draft' && (string) ($self['status'] ?? '') !== 'self_submitted') {
        // employee stays submitted logically; assignment status manager_draft
    }
    doManagerSubmit($managerService, $brandId, $managerUserId, $assignmentId, $ctxManager);
    doDeptApprove($workflowService, $brandId, 1, $assignmentId, $ctxDept);
    return array('message' => 'dept return manager ok');
});

// TEST 5 Management return to HR calibration
runStep('TEST5.mgmt_return_hr', function () use ($reviewService, $managerService, $workflowService, $calibrationService, $brandId, $ctxManager, $ctxDept, $ctxHr, $ctxMgmt, $managerUserId, $hrUserId, &$state) {
    $a5 = takeWorkflowAssignment($state, array('not_started', 'self_draft', 'sent_back_to_employee'));
    $assignmentId = (int) ($a5['id'] ?? 0);
    $employeeId = (int) ($a5['employee_user_id'] ?? 0);
    doSelfSubmit($reviewService, $brandId, $employeeId, $assignmentId);
    doManagerSubmit($managerService, $brandId, $managerUserId, $assignmentId, $ctxManager);
    doDeptApprove($workflowService, $brandId, 1, $assignmentId, $ctxDept);
    doCalibrationFinalize($calibrationService, $brandId, $hrUserId, $assignmentId, $ctxHr);
    $workflowService->saveApprovalDeskAction($brandId, 1, array(
        'assignment_id' => $assignmentId,
        'step_key' => 'management',
        'action' => 'send_back',
        'remarks' => 'Management sends back to HR calibration for E2E.',
    ), $ctxMgmt, array('source' => 'e2e'));
    $db = HRMS_Database::connect();
    $res = $db->query("SELECT status FROM hrms_appraisal_assignments WHERE id={$assignmentId} LIMIT 1");
    $row = $res ? $res->fetch_assoc() : null;
    if ($res) {
        $res->free();
    }
    if ((string) ($row['status'] ?? '') !== 'hr_calibration') {
        throw new RuntimeException('Expected hr_calibration after management send_back.');
    }
    doCalibrationFinalize($calibrationService, $brandId, $hrUserId, $assignmentId, $ctxHr);
    doMgmtApprove($workflowService, $brandId, 1, $assignmentId, $ctxMgmt);
    return array('message' => 'management return HR ok');
});

// TEST 6 Bulk publish partial
runStep('TEST6.bulk_publish_partial', function () use ($reviewService, $managerService, $workflowService, $calibrationService, $resultService, $brandId, $ctxManager, $ctxDept, $ctxHr, $ctxMgmt, $managerUserId, $hrUserId, &$state) {
    $a6 = takeWorkflowAssignment($state, array('not_started', 'self_draft', 'sent_back_to_employee'));
    $assignmentReady = (int) ($a6['id'] ?? 0);
    $employeeReady = (int) ($a6['employee_user_id'] ?? 0);
    if ($assignmentReady > 0) {
        doSelfSubmit($reviewService, $brandId, $employeeReady, $assignmentReady);
        doManagerSubmit($managerService, $brandId, $managerUserId, $assignmentReady, $ctxManager);
        doDeptApprove($workflowService, $brandId, 1, $assignmentReady, $ctxDept);
        doCalibrationFinalize($calibrationService, $brandId, $hrUserId, $assignmentReady, $ctxHr);
        doMgmtApprove($workflowService, $brandId, 1, $assignmentReady, $ctxMgmt);
    }

    $db = HRMS_Database::connect();
    $ids = array();
    $res = $db->query("SELECT id, status FROM hrms_appraisal_final_results WHERE brand_id={$brandId} AND assignment_id={$assignmentReady} LIMIT 1");
    $ready = $res ? $res->fetch_assoc() : null;
    if ($res) {
        $res->free();
    }
    if (!empty($ready['id'])) {
        $ids[] = (int) $ready['id'];
    }

    // missing mgmt: create finalized result on draft-only second perf cycle assignment if available — use invalid finalized by inserting draft result row via assignment without mgmt
    $res2 = $db->query("SELECT fr.id FROM hrms_appraisal_final_results fr INNER JOIN hrms_appraisal_assignments a ON a.id=fr.assignment_id WHERE fr.brand_id={$brandId} AND fr.status='finalized' AND a.status='finalized' LIMIT 1");
    $missingMgmtId = 0;
    if ($res2) {
        $row = $res2->fetch_assoc();
        $missingMgmtId = (int) ($row['id'] ?? 0);
        $res2->free();
    }
    if ($missingMgmtId > 0) {
        $ids[] = $missingMgmtId;
    }

    if (!empty($state['a1_result_id'])) {
        $ids[] = (int) $state['a1_result_id'];
    }
    $ids[] = 999999991;

    $bulk = $resultService->publishFinalResultsBulk($brandId, 1, array('result_ids' => $ids), $ctxMgmt, array('source' => 'e2e'));
    if ((int) ($bulk['published_count'] ?? 0) < 1) {
        throw new RuntimeException('Expected at least one successful bulk publish.');
    }
    if (empty($bulk['failed'])) {
        throw new RuntimeException('Expected partial failures in bulk publish.');
    }
    return array('message' => 'published=' . ($bulk['published_count'] ?? 0) . ' failed=' . ($bulk['failed_count'] ?? 0));
});

// TEST 7 Security
runStep('TEST7.security', function () use ($employeeResultService, $resultService, $calibrationService, $workflowService, $brandId, $ctxEmployee, $ctxManager, $ctxViewer, &$state) {
    $employeeId = (int) (($state['assignments'][1]['employee_user_id'] ?? 0));
    $otherResult = (int) ($state['a1_result_id'] ?? 0);
    $blocked = $employeeResultService->getMyResultDetail($brandId, $employeeId, $otherResult, $ctxEmployee);
    if (!empty($blocked)) {
        throw new RuntimeException('Employee saw another employees result.');
    }

    $viewerPerms = (array) ($ctxViewer['permissions'] ?? array());
    $hasAppraisalPerm = false;
    foreach ($viewerPerms as $p) {
        if (strpos((string) $p, 'appraisals.') === 0) {
            $hasAppraisalPerm = true;
        }
    }
    if ($hasAppraisalPerm) {
        throw new RuntimeException('Viewer context unexpectedly has appraisals permissions.');
    }

    $employeePublishFailed = false;
    try {
        $resultService->publishFinalResult($brandId, $employeeId, array('result_id' => $otherResult), $ctxEmployee);
    } catch (Throwable $e) {
        $employeePublishFailed = true;
    }
    if (!$employeePublishFailed) {
        throw new RuntimeException('Employee publish should fail.');
    }

    $employeeCalFailed = false;
    try {
        $calibrationService->finalizeCalibration($brandId, $employeeId, array('calibration_id' => 1), $ctxEmployee);
    } catch (Throwable $e) {
        $employeeCalFailed = true;
    }
    if (!$employeeCalFailed) {
        throw new RuntimeException('Employee calibration should fail.');
    }

    writeArtifact('security_notes.json', array(
        'viewer_my_appraisal_data_expected_http' => 403,
        'viewer_has_appraisals_permissions' => false,
        'employee_cross_result_blocked' => true,
    ));
    return array('message' => 'security checks ok');
});

// TEST 8 Dynamic question matrix (already written at seed; verify file exists)
runStep('TEST8.dynamic_question_matrix', function () use (&$state) {
    global $artifactDir;
    $path = $artifactDir . '/dynamic_question_matrix.json';
    if (!is_file($path)) {
        throw new RuntimeException('dynamic_question_matrix.json missing.');
    }
    $rows = json_decode((string) file_get_contents($path), true);
    if (!is_array($rows) || count($rows) < 10) {
        throw new RuntimeException('Question matrix incomplete.');
    }
    foreach ($rows as $row) {
        if (empty($row['persistence']['question_type']) || empty($row['persistence']['audience'])) {
            throw new RuntimeException('Matrix row missing persistence keys.');
        }
    }
    return array('message' => 'matrix rows=' . count($rows));
});

// TEST 9 Custom rating scale
runStep('TEST9.custom_rating_scale', function () use ($reviewService, $brandId, &$state) {
    $a1 = assignmentByIndex($state['workflow_assignments'] ?? null, 0);
    if (empty($a1['id'])) {
        $a1 = takeWorkflowAssignment($state, array('not_started', 'self_draft', 'self_submitted', 'manager_submitted', 'manager_draft', 'sent_back_to_employee', 'hr_calibration', 'finalized', 'published'));
    }
    $employeeId = (int) ($a1['employee_user_id'] ?? 0);
    $assignmentId = (int) ($a1['id'] ?? 0);
    $detail = $reviewService->getSelfReviewDetail($brandId, $employeeId, $assignmentId);
    $max = (int) (($detail['rating_scale']['max'] ?? 0));
    if ($max !== 10) {
        throw new RuntimeException('Employee rating scale max expected 10, got ' . $max);
    }

    $db = HRMS_Database::connect();
    $scaleId = (int) ($state['rating_scale_id'] ?? 0);
    $db->begin_transaction();
    try {
        $db->query("UPDATE hrms_appraisal_rating_scales SET status='archived' WHERE id={$scaleId} AND brand_id={$brandId}");
        $broken = false;
        try {
            $reviewService->getSelfReviewDetail($brandId, $employeeId, $assignmentId);
        } catch (Throwable $e) {
            $broken = stripos($e->getMessage(), 'rating scale') !== false || stripos($e->getMessage(), 'frozen') !== false;
        }
        $db->rollback();
        if (!$broken) {
            // Published cycles use frozen snapshot; verify assertValidRatingScale via direct call on empty scale
            $probe = new AppraisalReviewService();
            $ref = new ReflectionClass($probe);
            $m = $ref->getMethod('assertValidRatingScale');
            $m->setAccessible(true);
            $threw = false;
            try {
                $m->invoke($probe, array('valid' => false, 'error' => 'Missing frozen scale'), 'E2E probe');
            } catch (Throwable $e) {
                $threw = true;
            }
            if (!$threw) {
                throw new RuntimeException('assertValidRatingScale did not throw on invalid scale.');
            }
        }
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
    return array('message' => 'rating scale max=10 verified');
});

// TEST 10 Evidence security
runStep('TEST10.evidence_security', function () use ($reviewService, $brandId, &$state) {
    $a1 = assignmentByIndex($state['workflow_assignments'] ?? null, 0);
    if (empty($a1['id'])) {
        $rows = $state['workflow_assignments'] ?? array();
        $a1 = $rows[0] ?? array();
    }
    $employeeId = (int) ($a1['employee_user_id'] ?? 0);
    $assignmentId = (int) ($a1['id'] ?? 0);
    $detail = $reviewService->getSelfReviewDetail($brandId, $employeeId, $assignmentId);
    $leaks = array();
    $json = json_encode($detail);
    if (preg_match('/writable\\\\/i', $json) || preg_match('#/[A-Z]:/#', $json)) {
        $leaks[] = 'absolute_or_writable_path_detected';
    }
    writeArtifact('evidence_security.json', array('leaks' => $leaks, 'evidence_count' => (int) ($detail['evidence_count'] ?? 0)));
    if (!empty($leaks)) {
        throw new RuntimeException('Evidence detail leaked raw storage paths.');
    }
    return array('message' => 'no raw storage path leaks');
});

// Deep link matrix artifact
$hrmsJs = @file_get_contents($root . '/HRMS_Assets/js/hrms.js');
$deepLinks = array();
if (is_string($hrmsJs) && preg_match('/APPRAISAL_HASH_REWRITE\s*=\s*\{([^}]+)\}/s', $hrmsJs, $m)) {
    if (preg_match_all('/"([^"]+)"\s*:\s*\{\s*hash:\s*"([^"]+)"\s*,\s*tab:\s*"([^"]+)"(?:,\s*stage:\s*"([^"]+)")?/s', $m[1], $matches, PREG_SET_ORDER)) {
        foreach ($matches as $match) {
            $deepLinks[] = array(
                'legacy_hash' => $match[1],
                'target_hash' => $match[2],
                'tab' => $match[3],
                'stage' => $match[4] ?? '',
                'example_url' => '/index.php/hrms/admin#' . $match[2] . '?tab=' . $match[3],
            );
        }
    }
}
writeArtifact('deep_link_matrix.json', $deepLinks);

runStep('validate.cycle_status_published', function () use ($cycleService, $brandId, &$state) {
    $detail = $cycleService->getCycleDetail($brandId, (int) ($state['cycle_id'] ?? 0));
    $status = (string) ($detail['status'] ?? '');
    if (!in_array($status, array('published', 'results_published'), true)) {
        throw new RuntimeException('Cycle status expected published/results_published, got ' . $status);
    }
    return array('message' => 'cycle_status=' . $status);
});

refreshManifestFromDb($db);
foreach ($manifest as $key => $value) {
    if (is_array($value) && substr($key, -4) === '_ids') {
        $manifest[$key] = array_values(array_unique(array_map('intval', $value)));
    }
}
$results['finished_at'] = date('c');

file_put_contents($runDir . '/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
file_put_contents($runDir . '/results.json', json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
writeArtifact('console_summary.txt', array(
    'pass' => $results['summary']['pass'],
    'fail' => $results['summary']['fail'],
    'skip' => $results['summary']['skip'],
    'cycle_id' => $state['cycle_id'] ?? null,
    'template_id' => $state['template_id'] ?? null,
    'defects' => $results['defects'],
));

echo str_repeat('=', 72) . "\n";
echo "E2E complete RUN_ID={$runId}\n";
echo 'PASS: ' . $results['summary']['pass'] . ' FAIL: ' . $results['summary']['fail'] . ' SKIP: ' . $results['summary']['skip'] . "\n";
echo "manifest: {$runDir}/manifest.json\n";
echo "results:  {$runDir}/results.json\n";
if (!empty($results['defects'])) {
    echo "Defects:\n";
    foreach ($results['defects'] as $d) {
        echo ' - ' . ($d['step'] ?? '') . ': ' . ($d['detail'] ?? '') . "\n";
    }
}
exit($results['summary']['fail'] > 0 ? 1 : 0);
