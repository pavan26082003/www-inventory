<?php
/**
 * Final Appraisals E2E — EXISTING employees only (no temp user creation).
 * One template, one cycle, June 2026 review period (real attendance coverage).
 * Outcomes via AppraisalOutcomeService (not generic Requests).
 */
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');
date_default_timezone_set('Asia/Kolkata');

$root = require __DIR__ . '/bootstrap.php';

use App\Models\HRMS\Appraisals\AppraisalConfigurationModel;
use App\Models\HRMS\Appraisals\AppraisalTemplateModel;
use App\Services\HRMS\Appraisals\AppraisalCalibrationService;
use App\Services\HRMS\Appraisals\AppraisalCycleService;
use App\Services\HRMS\Appraisals\AppraisalEmployeeResultService;
use App\Services\HRMS\Appraisals\AppraisalManagerReviewService;
use App\Services\HRMS\Appraisals\AppraisalOutcomeService;
use App\Services\HRMS\Appraisals\AppraisalResultService;
use App\Services\HRMS\Appraisals\AppraisalReviewService;
use App\Services\HRMS\Appraisals\AppraisalWorkflowService;
use Config\HRMS_Database;

$brandId = 1;
$actorUserId = 1; // Praful Shah — admin/management
$reviewerUserId = 41; // Balaji — manager reviews
$hrUserId = 1;

// Existing employees with June attendance + active salary (no temp users)
$employees = array(
    array('id' => 4, 'code' => 'EMP003', 'name' => 'Rahul Kumar', 'scenario' => 'increment_and_promotion', 'inc_pct' => 10, 'promo' => true, 'promo_designation_id' => 1),
    array('id' => 8, 'code' => 'EMP007', 'name' => 'Arjun Naik', 'scenario' => 'increment_only', 'inc_pct' => 8, 'promo' => false, 'promo_designation_id' => 0),
    array('id' => 5, 'code' => 'EMP004', 'name' => 'Neha Reddy', 'scenario' => 'training', 'inc_pct' => 0, 'promo' => false, 'promo_designation_id' => 0),
    array('id' => 7, 'code' => 'EMP006', 'name' => 'Meena Iyer', 'scenario' => 'no_change', 'inc_pct' => 0, 'promo' => false, 'promo_designation_id' => 0),
);
$employeeIds = array_map(function ($e) { return (int) $e['id']; }, $employees);
$employeeById = array();
foreach ($employees as $e) { $employeeById[(int) $e['id']] = $e; }

$runId = 'FINAL-E2E-' . date('Ymd-His');
$periodStart = '2026-06-01';
$periodEnd = '2026-06-30';
$runDir = $root . '/writable/appraisals-e2e/' . $runId;
$artifactDir = $runDir . '/artifacts';
if (!is_dir($artifactDir)) { mkdir($artifactDir, 0777, true); }
file_put_contents($root . '/writable/appraisals-e2e/CURRENT_RUN_ID.txt', $runId);

$adminCtx = array(
    'permissions' => array('*'),
    'role_keys' => array('admin', 'brand_admin'),
    'role_key' => 'admin',
    'user_type' => 'brand_admin',
);
$managerCtx = array(
    'permissions' => array('appraisals.team_reviews.view', 'appraisals.team_reviews.manage', 'appraisals.view'),
    'role_keys' => array('manager'),
    'role_key' => 'manager',
);

$results = array('run_id' => $runId, 'started_at' => date('c'), 'steps' => array(), 'summary' => array('pass' => 0, 'fail' => 0), 'defects' => array(), 'ids' => array());
$state = array();

function out($m) { echo $m . PHP_EOL; }
function art($name, $payload) {
    global $artifactDir;
    file_put_contents($artifactDir . '/' . $name, is_string($payload) ? $payload : json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}
function step($name, $ok, $extra = array()) {
    global $results;
    $entry = array_merge(array('name' => $name, 'status' => $ok ? 'pass' : 'fail', 'at' => date('c')), $extra);
    $results['steps'][] = $entry;
    if ($ok) { $results['summary']['pass']++; } else {
        $results['summary']['fail']++;
        $results['defects'][] = array('step' => $name, 'detail' => $extra['error'] ?? ($extra['message'] ?? 'failed'));
    }
    out(($ok ? '[PASS] ' : '[FAIL] ') . $name . (isset($extra['message']) ? ' — ' . $extra['message'] : (isset($extra['error']) ? ' — ' . $extra['error'] : '')));
}
function run($name, $fn) {
    try {
        $msg = $fn();
        step($name, true, is_array($msg) ? $msg : array('message' => (string) $msg));
    } catch (Throwable $e) {
        step($name, false, array('error' => $e->getMessage()));
        throw $e;
    }
}
function flattenQuestions($detail) {
    $out = array();
    foreach ((array) ($detail['sections'] ?? array()) as $section) {
        foreach ((array) ($section['questions'] ?? array()) as $q) { $out[] = $q; }
    }
    foreach ((array) ($detail['manager_sections'] ?? array()) as $section) {
        foreach ((array) ($section['questions'] ?? array()) as $q) { $out[] = $q; }
    }
    foreach ((array) ($detail['questions'] ?? array()) as $q) { $out[] = $q; }
    return $out;
}
function buildAnswers($detail, $mode = 'employee') {
    $answers = array();
    foreach (flattenQuestions($detail) as $q) {
        $aud = strtolower((string) ($q['audience'] ?? 'all'));
        if ($mode === 'employee' && !in_array($aud, array('employee', 'all'), true)) continue;
        if ($mode === 'manager' && !in_array($aud, array('manager', 'all'), true)) continue;
        $qid = (int) ($q['question_id'] ?? ($q['id'] ?? 0));
        if ($qid <= 0) continue;
        $type = strtolower((string) ($q['question_type'] ?? 'text'));
        $meta = is_array($q['meta'] ?? null) ? $q['meta'] : array();
        $answer = array();
        if (in_array($type, array('rating_5', 'rating_10', 'competency', 'behavior', 'leadership'), true)) {
            $answer['rating_value'] = $type === 'rating_5' ? 4 : 8;
        } elseif (in_array($type, array('kra', 'goal', 'numeric'), true)) {
            $answer['rating_value'] = 8;
            $answer['answer_json'] = array('actual_value' => '95', 'target_value' => (string) ($meta['target_value'] ?? '100'));
            $answer['answer_text'] = 'Achieved target for final E2E.';
        } elseif ($type === 'attendance') {
            $answer['answer_text'] = 'Attendance evidence reviewed for the June appraisal period with sufficient narrative detail.';
        } elseif ($type === 'yes_no') {
            $answer['answer_text'] = 'Yes';
        } else {
            $answer['answer_text'] = ((string) ($meta['response_mode'] ?? '') === 'long')
                ? str_repeat('Long-form reflection for final E2E verification. ', 12)
                : 'Short reflection for final E2E.';
        }
        $answers[$qid] = $answer;
    }
    return $answers;
}

$db = HRMS_Database::connect();
$configModel = new AppraisalConfigurationModel();
$templateModel = new AppraisalTemplateModel();
$cycleService = new AppraisalCycleService();
$reviewService = new AppraisalReviewService();
$managerService = new AppraisalManagerReviewService();
$workflowService = new AppraisalWorkflowService();
$calibrationService = new AppraisalCalibrationService();
$resultService = new AppraisalResultService();
$employeeResultService = new AppraisalEmployeeResultService();
$outcomeService = new AppraisalOutcomeService();

out('=== FINAL E2E (existing employees) ' . $runId . ' ===');
out('Employees: ' . implode(', ', array_map(function ($e) { return $e['name'] . '(' . $e['id'] . ')'; }, $employees)));
out('Reviewer: Balaji(41)  Actor/HR/Mgmt: Praful(1)');
out('Period: ' . $periodStart . ' → ' . $periodEnd);

try {
run('baseline.attendance_coverage', function () use ($db, $employeeIds, $periodStart, $periodEnd) {
    $in = implode(',', $employeeIds);
    $res = $db->query("SELECT user_id, COUNT(*) days FROM hrms_daily_attendance WHERE user_id IN ({$in}) AND attendance_date BETWEEN '{$periodStart}' AND '{$periodEnd}' GROUP BY user_id");
    $map = array();
    while ($row = $res->fetch_assoc()) { $map[(int) $row['user_id']] = (int) $row['days']; }
    $missing = array();
    foreach ($employeeIds as $id) {
        if (($map[$id] ?? 0) < 20) { $missing[] = $id . '=' . ($map[$id] ?? 0); }
    }
    if ($missing) { throw new RuntimeException('Insufficient June attendance for: ' . implode(',', $missing)); }
    art('attendance_coverage.json', $map);
    return array('message' => 'all selected employees have June attendance');
});

run('baseline.salary_structures', function () use ($db, $employeeIds) {
    $in = implode(',', $employeeIds);
    $res = $db->query("SELECT user_id, id, monthly_gross FROM hrms_employee_salary_structures WHERE user_id IN ({$in}) AND status='active' AND (effective_to IS NULL OR effective_to >= CURDATE()) ORDER BY user_id, id DESC");
    $map = array();
    while ($row = $res->fetch_assoc()) {
        $uid = (int) $row['user_id'];
        if (!isset($map[$uid])) { $map[$uid] = $row; }
    }
    foreach ($employeeIds as $id) {
        if (empty($map[$id])) { throw new RuntimeException('Missing active salary for user ' . $id); }
    }
    art('salary_baseline.json', $map);
    return array('message' => 'salary structures present');
});

run('setup.rating_scale', function () use ($configModel, $brandId, $actorUserId, $runId, &$state, &$results) {
    $scale = $configModel->saveRatingScale($brandId, $actorUserId, array(
        'scale_code' => 'RS-' . $runId,
        'scale_name' => 'E2E Annual Scale ' . $runId,
        'status' => 'active',
        'configuration' => array(
            'type' => 'rating_10', 'min' => 1, 'max' => 10,
            'anchors' => array(
                array('value' => 1, 'label' => 'Low', 'score_pct' => 10),
                array('value' => 5, 'label' => 'Meets', 'score_pct' => 50),
                array('value' => 9, 'label' => 'High', 'score_pct' => 90),
            ),
            'grade_mapping' => array(
                array('grade' => '9', 'label' => 'Outstanding', 'min_score' => 80, 'max_score' => 100),
                array('grade' => '7', 'label' => 'Good', 'min_score' => 60, 'max_score' => 79.99),
                array('grade' => '5', 'label' => 'Meets', 'min_score' => 40, 'max_score' => 59.99),
                array('grade' => '3', 'label' => 'Needs Work', 'min_score' => 0, 'max_score' => 39.99),
            ),
        ),
    ), array('source' => 'final_e2e'));
    $state['rating_scale_id'] = (int) ($scale['id'] ?? 0);
    $results['ids']['rating_scale_id'] = $state['rating_scale_id'];
    if ($state['rating_scale_id'] <= 0) throw new RuntimeException('scale save failed');
    return array('message' => 'scale_id=' . $state['rating_scale_id']);
});

run('setup.weight_profile', function () use ($configModel, $brandId, $actorUserId, $runId, &$state, &$results) {
    $profile = $configModel->saveWeightProfile($brandId, $actorUserId, array(
        'profile_code' => 'WP-' . $runId,
        'profile_name' => 'E2E Weights ' . $runId,
        'status' => 'active',
        'configuration' => array(
            'weights' => array(
                'kra_target' => 25, 'competency' => 15, 'behavior' => 10,
                'manager_review' => 20, 'hr_calibration' => 10, 'attendance' => 20,
            ),
        ),
    ), array('source' => 'final_e2e'));
    $state['weight_profile_id'] = (int) ($profile['id'] ?? 0);
    $results['ids']['weight_profile_id'] = $state['weight_profile_id'];
    if ($state['weight_profile_id'] <= 0) throw new RuntimeException('weight profile save failed');
    return array('message' => 'weight_profile_id=' . $state['weight_profile_id']);
});

run('setup.template', function () use ($templateModel, $brandId, $actorUserId, $runId, &$state, &$results) {
    $db = \Config\HRMS_Database::connect();
    $tplCode = 'E2E-APPRAISAL-2026';
    $existingTpl = (int) (($db->query("SELECT id FROM hrms_appraisal_templates WHERE brand_id={$brandId} AND template_code='{$tplCode}' LIMIT 1")->fetch_assoc()['id'] ?? 0));
    if ($existingTpl > 0) { $tplCode = 'E2E-APPRAISAL-2026-' . date('His'); }
    $template = $templateModel->saveTemplate($brandId, $actorUserId, array(
        'template_code' => $tplCode,
        'template_name' => 'E2E Annual Appraisal Verification',
        'status' => 'active',
        'description' => 'Final E2E controlled template — one template only',
        'rating_scale_type' => 'rating_10',
        'weight_profile_key' => 'general_staff',
        'applies_to' => array(
            'employment_stages' => array('confirmed', 'probation', 'contract_active'),
            'employment_types' => array('full_time', 'part_time', 'contract'),
            // Scope by user ids via departments of selected employees: Production(1), Accounts(3), Administration(5)
            'department_ids' => array(1, 3, 5),
        ),
    ), array('source' => 'final_e2e'));
    $tid = (int) ($template['id'] ?? 0);
    if ($tid <= 0) throw new RuntimeException('template save failed');
    $state['template_id'] = $tid;
    $results['ids']['template_id'] = $tid;

    $sections = array(
        array('section_name' => 'KRA / Goals', 'section_type' => 'kra_goals', 'weight_pct' => 25, 'audience' => 'all'),
        array('section_name' => 'Competency', 'section_type' => 'competency', 'weight_pct' => 20, 'audience' => 'all'),
        array('section_name' => 'Behavior', 'section_type' => 'behavior', 'weight_pct' => 15, 'audience' => 'all'),
        array('section_name' => 'Manager Feedback', 'section_type' => 'manager_feedback', 'weight_pct' => 20, 'audience' => 'manager'),
        array('section_name' => 'Reflection', 'section_type' => 'general', 'weight_pct' => 10, 'audience' => 'employee'),
        array('section_name' => 'Attendance Evidence', 'section_type' => 'attendance', 'weight_pct' => 10, 'audience' => 'all'),
    );
    foreach ($sections as $i => $sec) {
        $templateModel->saveTemplateSection($brandId, $actorUserId, array_merge($sec, array(
            'template_id' => $tid, 'sort_order' => $i + 1, 'is_required' => 1, 'scoring_mode' => 'rating',
        )), array('source' => 'final_e2e'));
    }

    $questions = array(
        array('KRA / Goals', 'Deliver against agreed KRAs', 'kra', 'all', 1),
        array('KRA / Goals', 'Employee KRA narrative', 'text', 'employee', 2),
        array('Competency', 'Core competency rating', 'competency', 'all', 1),
        array('Behavior', 'Workplace behavior / discipline', 'behavior', 'all', 1),
        array('Manager Feedback', 'Manager overall performance rating', 'rating_10', 'manager', 1),
        array('Manager Feedback', 'Manager development comments', 'text', 'manager', 2),
        array('Reflection', 'Employee self reflection', 'text', 'employee', 1),
        array('Attendance Evidence', 'Attendance context note', 'attendance', 'all', 1),
    );
    foreach ($questions as $q) {
        $templateModel->saveTemplateQuestion($brandId, $actorUserId, array(
            'template_id' => $tid,
            'section_name' => $q[0],
            'question_text' => $q[1],
            'question_type' => $q[2],
            'audience' => $q[3],
            'is_required' => 1,
            'sort_order' => $q[4],
            'weight_pct' => 10,
            'response_mode' => 'long',
            'evidence_required' => 0,
            'attendance_source' => 'system',
            'numeric_comparison' => 'higher_better',
            'target_value' => '100',
        ), array('source' => 'final_e2e'));
    }

    $detail = $templateModel->getTemplateDetail($brandId, $tid);
    $state['template_detail'] = $detail ?: array();
    art('template_detail.json', $state['template_detail']);
    $qCount = count(flattenQuestions($detail ?: array()));
    if ($qCount < 6) throw new RuntimeException('Template questions incomplete: ' . $qCount);
    return array('message' => 'template_id=' . $tid . ' questions=' . $qCount);
});

run('setup.template_reload_persist', function () use ($templateModel, $brandId, &$state) {
    $again = $templateModel->getTemplateDetail($brandId, (int) $state['template_id']);
    $q1 = count(flattenQuestions($state['template_detail'] ?? array()));
    $q2 = count(flattenQuestions($again ?: array()));
    if ($q1 !== $q2 || $q2 < 6) throw new RuntimeException('Template reload mismatch ' . $q1 . ' vs ' . $q2);
    return array('message' => 'persisted questions=' . $q2);
});

run('cycle.create_and_launch', function () use ($cycleService, $brandId, $actorUserId, $runId, $periodStart, $periodEnd, $employeeIds, $reviewerUserId, &$state, &$results, $db) {
    $cycleCode = 'CYC-E2E-APPRAISAL-2026';
    $existing = (int) ($db->query("SELECT id FROM hrms_appraisal_cycles WHERE brand_id={$brandId} AND cycle_code='{$cycleCode}' LIMIT 1")->fetch_assoc()['id'] ?? 0);
    if ($existing > 0) {
        $cycleCode = 'CYC-E2E-APPRAISAL-2026-' . date('His');
    }

    $wizard = $cycleService->saveWizard($brandId, $actorUserId, array(
        'cycle' => array(
            'cycle_code' => $cycleCode,
            'cycle_name' => 'E2E Appraisal Cycle 2026',
            'review_period_start' => $periodStart,
            'review_period_end' => $periodEnd,
            'template_id' => (int) $state['template_id'],
            'rating_scale_id' => (int) $state['rating_scale_id'],
            'weight_profile_id' => (int) $state['weight_profile_id'],
            'attendance_weight_pct' => 20,
            'reviewer_mode' => 'manual',
            'assignment_scope' => array(
                'department_ids' => array(1, 3, 5),
            ),
            'status' => 'draft',
            'self_review_due' => date('Y-m-d', strtotime('+14 days')),
            'manager_review_due' => date('Y-m-d', strtotime('+21 days')),
            'calibration_due' => date('Y-m-d', strtotime('+28 days')),
            'result_publish_date' => date('Y-m-d', strtotime('+35 days')),
        ),
        'reviewer_assignments' => array(),
        'wizard_complete' => 0,
    ), array('source' => 'final_e2e'));

    $cycleId = (int) ($wizard['cycle']['id'] ?? ($wizard['id'] ?? 0));
    if ($cycleId <= 0) {
        $cycleId = (int) ($db->query("SELECT id FROM hrms_appraisal_cycles WHERE brand_id=1 AND cycle_code='" . $db->real_escape_string($cycleCode) . "' LIMIT 1")->fetch_assoc()['id'] ?? 0);
    }
    if ($cycleId <= 0) throw new RuntimeException('cycle create failed');

    // Assign reviewers for ALL eligible employees in the cycle scope (wizard requires every eligible row).
    $detail = $cycleService->getCycleDetail($brandId, $cycleId);
    $eligibleIds = array();
    foreach ((array) ($detail['eligible_employees'] ?? array()) as $emp) {
        $eid = (int) (is_array($emp) ? ($emp['id'] ?? ($emp['user_id'] ?? ($emp['employee_user_id'] ?? 0))) : $emp);
        if ($eid > 0) { $eligibleIds[] = $eid; }
    }
    if (empty($eligibleIds) && !empty($detail['reviewer_preview'])) {
        foreach ((array) $detail['reviewer_preview'] as $row) {
            $eid = (int) ($row['employee_user_id'] ?? 0);
            if ($eid > 0) { $eligibleIds[] = $eid; }
        }
    }
    if (empty($eligibleIds)) {
        // Fallback: active employees in scoped departments matching template applies.
        $res = $db->query("SELECT id FROM hrms_users WHERE brand_id=1 AND department_id IN (1,3,5) AND status='active' AND user_type='employee'");
        while ($row = $res->fetch_assoc()) { $eligibleIds[] = (int) $row['id']; }
    }
    $eligibleIds = array_values(array_unique(array_filter($eligibleIds)));
    if (empty($eligibleIds)) throw new RuntimeException('No eligible employees resolved for cycle');

    $reviewers = array();
    foreach ($eligibleIds as $eid) {
        $rid = $reviewerUserId;
        if ($eid === $reviewerUserId) { $rid = $actorUserId; } // cannot self-review
        $reviewers[] = array('employee_user_id' => $eid, 'reviewer_user_id' => $rid);
    }

    $cycleService->saveWizard($brandId, $actorUserId, array(
        'id' => $cycleId,
        'cycle' => array(
            'id' => $cycleId,
            'cycle_code' => $cycleCode,
            'cycle_name' => 'E2E Appraisal Cycle 2026',
            'review_period_start' => $periodStart,
            'review_period_end' => $periodEnd,
            'template_id' => (int) $state['template_id'],
            'rating_scale_id' => (int) $state['rating_scale_id'],
            'weight_profile_id' => (int) $state['weight_profile_id'],
            'attendance_weight_pct' => 20,
            'reviewer_mode' => 'manual',
            'assignment_scope' => array(
                'department_ids' => array(1, 3, 5),
            ),
            'status' => 'draft',
        ),
        'reviewer_assignments' => $reviewers,
        'wizard_complete' => 1,
    ), array('source' => 'final_e2e'));

    $cycleService->publish($brandId, $actorUserId, array('id' => $cycleId, 'cycle_id' => $cycleId), array('source' => 'final_e2e'));

    // Idempotency check
    $before = (int) ($db->query("SELECT COUNT(*) c FROM hrms_appraisal_assignments WHERE brand_id=1 AND cycle_id={$cycleId}")->fetch_assoc()['c'] ?? 0);
    $cycleService->publish($brandId, $actorUserId, array('id' => $cycleId, 'cycle_id' => $cycleId), array('source' => 'final_e2e'));
    $after = (int) ($db->query("SELECT COUNT(*) c FROM hrms_appraisal_assignments WHERE brand_id=1 AND cycle_id={$cycleId}")->fetch_assoc()['c'] ?? 0);
    if ($before !== $after) throw new RuntimeException('Duplicate assignments on re-publish: ' . $before . '→' . $after);

    $wanted = array_flip($employeeIds);
    $assignments = array();
    $res = $db->query("SELECT id, employee_user_id, reviewer_user_id, status FROM hrms_appraisal_assignments WHERE brand_id=1 AND cycle_id={$cycleId}");
    while ($row = $res->fetch_assoc()) {
        $eid = (int) $row['employee_user_id'];
        if (isset($wanted[$eid])) { $assignments[$eid] = $row; }
    }
    if (count($assignments) < count($employeeIds)) {
        throw new RuntimeException('Expected assignments for selected employees missing. got=' . count($assignments) . ' eligible_total=' . count($eligibleIds));
    }

    $state['cycle_id'] = $cycleId;
    $state['cycle_code'] = $cycleCode;
    $state['assignments'] = $assignments;
    $state['eligible_ids'] = $eligibleIds;
    $results['ids']['cycle_id'] = $cycleId;
    $results['ids']['cycle_code'] = $cycleCode;
    $results['ids']['assignments'] = $assignments;
    $results['ids']['eligible_ids'] = $eligibleIds;
    art('cycle_assignments.json', array('selected' => $assignments, 'eligible' => $eligibleIds));
    return array('message' => 'cycle_id=' . $cycleId . ' selected_assignments=' . count($assignments) . ' eligible=' . count($eligibleIds) . ' idempotent_ok');
});

run('workflow.self_manager_dept_hr_mgmt', function () use (
    $reviewService, $managerService, $workflowService, $calibrationService, $resultService, $employeeResultService, $outcomeService,
    $brandId, $actorUserId, $reviewerUserId, $hrUserId, $adminCtx, $managerCtx, $employeeById, &$state, &$results, $db
) {
    $matrix = array();
    foreach ($state['assignments'] as $eid => $asg) {
        $assignmentId = (int) $asg['id'];
        $scenario = $employeeById[$eid]['scenario'];
        $row = array('employee_user_id' => $eid, 'assignment_id' => $assignmentId, 'scenario' => $scenario);

        // Self
        $selfDetail = $reviewService->getSelfReviewDetail($brandId, $eid, $assignmentId);
        if (!$selfDetail) throw new RuntimeException('Self detail missing for ' . $eid);
        $answers = buildAnswers($selfDetail, 'employee');
        $reviewService->saveSelfReviewDraft($brandId, $eid, array('assignment_id' => $assignmentId, 'answers' => $answers, 'comments' => 'Self draft ' . $scenario), array('source' => 'final_e2e', 'viewer_context' => $adminCtx));
        $reviewService->submitSelfReview($brandId, $eid, array('assignment_id' => $assignmentId, 'answers' => $answers, 'comments' => 'Self submitted ' . $scenario, 'strengths' => 'Delivery', 'improvement_areas' => 'Focus'), array('source' => 'final_e2e', 'viewer_context' => $adminCtx));
        $row['self'] = 'submitted';

        // Manager
        $team = $managerService->getTeamReviewDetail($brandId, $reviewerUserId, $assignmentId, $managerCtx);
        if (!$team) throw new RuntimeException('Manager detail missing for ' . $eid);
        $mAnswers = buildAnswers($team, 'manager');
        $managerService->saveTeamReviewDraft($brandId, $reviewerUserId, array(
            'assignment_id' => $assignmentId, 'answers' => $mAnswers, 'overall_rating' => 8, 'comments' => 'Manager draft',
        ), $managerCtx, array('source' => 'final_e2e'));
        $managerService->submitTeamReview($brandId, $reviewerUserId, array(
            'assignment_id' => $assignmentId, 'answers' => $mAnswers, 'overall_rating' => 8, 'comments' => 'Manager submitted',
        ), $managerCtx, array('source' => 'final_e2e'));
        $row['manager'] = 'submitted';

        // Department approve
        $workflowService->saveApprovalDeskAction($brandId, $actorUserId, array(
            'assignment_id' => $assignmentId, 'step_key' => 'department_head', 'action' => 'approve', 'remarks' => 'Dept approved final E2E',
        ), $adminCtx, array('source' => 'final_e2e'));
        $row['department'] = 'approved';

        // HR calibration with scenario recommendations
        $page = $calibrationService->getCalibrationPageData($brandId, $hrUserId, array('assignment_id' => $assignmentId), $adminCtx);
        $calId = 0;
        foreach ((array) ($page['rows'] ?? array()) as $crow) {
            if ((int) ($crow['assignment_id'] ?? 0) === $assignmentId) { $calId = (int) ($crow['id'] ?? 0); break; }
        }
        if ($calId <= 0) {
            $calId = (int) ($db->query("SELECT id FROM hrms_appraisal_calibrations WHERE brand_id=1 AND assignment_id={$assignmentId} LIMIT 1")->fetch_assoc()['id'] ?? 0);
        }
        if ($calId <= 0) throw new RuntimeException('Calibration missing for ' . $eid);
        $calPayload = array(
            'calibration_id' => $calId,
            'hr_final_rating' => 8,
            'calibration_note' => 'HR calibration finalize for ' . $scenario,
            'salary_increment_recommendation' => 'none',
            'salary_increment_percent' => '',
            'promotion_recommendation' => 'none',
            'new_designation_id' => 0,
            'training_recommendation' => 'none',
            'pip_recommendation' => 'none',
        );
        if ($scenario === 'increment_and_promotion') {
            $calPayload['salary_increment_recommendation'] = 'recommended';
            $calPayload['salary_increment_percent'] = '10';
            $calPayload['promotion_recommendation'] = 'recommended';
            $calPayload['new_designation_id'] = (int) $employeeById[$eid]['promo_designation_id'];
        } elseif ($scenario === 'increment_only') {
            $calPayload['salary_increment_recommendation'] = 'recommended';
            $calPayload['salary_increment_percent'] = '8';
        } elseif ($scenario === 'training') {
            $calPayload['training_recommendation'] = 'recommended';
        }
        $calibrationService->saveCalibrationDraft($brandId, $hrUserId, $calPayload, $adminCtx, array('source' => 'final_e2e'));
        $calibrationService->finalizeCalibration($brandId, $hrUserId, $calPayload, $adminCtx, array('source' => 'final_e2e'));
        $row['calibration'] = 'finalized';
        $row['calibration_id'] = $calId;

        // Management approve (auto syncs outcome packages)
        $mgmt = $workflowService->saveApprovalDeskAction($brandId, $actorUserId, array(
            'assignment_id' => $assignmentId, 'step_key' => 'management', 'action' => 'approve', 'remarks' => 'Management approved final E2E ' . $scenario,
        ), $adminCtx, array('source' => 'final_e2e'));
        $row['management'] = 'approved';
        $row['outcome_sync'] = $mgmt['outcome_sync'] ?? null;

        $fr = $db->query("SELECT id, final_score, final_grade, status FROM hrms_appraisal_final_results WHERE brand_id=1 AND assignment_id={$assignmentId} ORDER BY id DESC LIMIT 1")->fetch_assoc();
        $row['result_id'] = (int) ($fr['id'] ?? 0);
        $row['final_score'] = $fr['final_score'] ?? null;
        $row['final_grade'] = $fr['final_grade'] ?? null;
        $row['result_status'] = $fr['status'] ?? null;
        if ($row['result_id'] <= 0) throw new RuntimeException('Final result missing for ' . $eid);

        // Publish + lock + acknowledge
        $before = $employeeResultService->getMyResultDetail($brandId, $eid, $row['result_id'], array('permissions' => array('appraisals.results.view_own')));
        $row['visible_before_publish'] = !empty($before);
        $resultService->publishFinalResult($brandId, $actorUserId, array('result_id' => $row['result_id']), $adminCtx, array('source' => 'final_e2e'));
        $resultService->lockFinalResult($brandId, $actorUserId, array('result_id' => $row['result_id']), $adminCtx, array('source' => 'final_e2e'));
        $employeeResultService->acknowledgeFinalResult($brandId, $eid, array('result_id' => $row['result_id'], 'acknowledgement_note' => 'Acknowledged in final E2E'), array('permissions' => array('appraisals.results.view_own', 'appraisals.results.acknowledge')), array('source' => 'final_e2e'));
        $row['published_locked_acked'] = true;

        $matrix[] = $row;
    }
    $state['matrix'] = $matrix;
    $results['ids']['workflow_matrix'] = $matrix;
    art('workflow_matrix.json', $matrix);
    return array('message' => 'processed ' . count($matrix) . ' employees through publish/ack');
});

run('outcomes.prepare_and_apply', function () use ($outcomeService, $brandId, $actorUserId, $adminCtx, $employeeById, &$state, &$results, $db) {
    $outcomeLog = array();
    foreach ($state['matrix'] as $row) {
        $eid = (int) $row['employee_user_id'];
        $assignmentId = (int) $row['assignment_id'];
        $scenario = $row['scenario'];
        $sync = $outcomeService->syncApprovedOutcomes($brandId, $actorUserId, array('assignment_id' => $assignmentId), $adminCtx, array('source' => 'final_e2e'));
        $pkg = $db->query("SELECT id, package_status FROM hrms_appraisal_outcome_packages WHERE brand_id=1 AND assignment_id={$assignmentId} AND status='active' ORDER BY id DESC LIMIT 1")->fetch_assoc();
        $packageId = (int) ($pkg['id'] ?? 0);
        $items = array();
        if ($packageId > 0) {
            $res = $db->query("SELECT * FROM hrms_appraisal_outcome_items WHERE brand_id=1 AND package_id={$packageId} AND status='active'");
            while ($item = $res->fetch_assoc()) { $items[] = $item; }
        }
        $entry = array('employee_user_id' => $eid, 'scenario' => $scenario, 'package_id' => $packageId, 'items_before' => $items, 'sync' => $sync['sync'] ?? null);

        if ($scenario === 'increment_and_promotion' || $scenario === 'increment_only') {
            foreach ($items as $item) {
                $itemId = (int) $item['id'];
                $type = (string) $item['action_type'];
                if ($type === 'salary_increment') {
                    $gross = (float) ($db->query("SELECT monthly_gross FROM hrms_employee_salary_structures WHERE brand_id=1 AND user_id={$eid} AND status='active' ORDER BY id DESC LIMIT 1")->fetch_assoc()['monthly_gross'] ?? 0);
                    $pct = (float) ($employeeById[$eid]['inc_pct'] ?? 10);
                    $final = round($gross * (1 + ($pct / 100)), 2);
                    $outcomeService->saveOutcomePreparation($brandId, $actorUserId, array(
                        'item_id' => $itemId,
                        'effective_date' => date('Y-m-d'),
                        'final_monthly_gross' => $final,
                        'execution_note' => 'Final E2E salary prepare ' . $pct . '%',
                    ), $adminCtx, array('source' => 'final_e2e'));
                    $applied = $outcomeService->applyOutcomeItem($brandId, $actorUserId, array('item_id' => $itemId), $adminCtx, array('source' => 'final_e2e'));
                    $newGross = (float) ($db->query("SELECT monthly_gross FROM hrms_employee_salary_structures WHERE brand_id=1 AND user_id={$eid} AND status='active' ORDER BY id DESC LIMIT 1")->fetch_assoc()['monthly_gross'] ?? 0);
                    $entry['salary'] = array('old' => $gross, 'expected' => $final, 'new' => $newGross, 'ok' => abs($newGross - $final) < 0.02);
                    if (!$entry['salary']['ok']) throw new RuntimeException('Salary apply mismatch for ' . $eid);
                }
                if ($type === 'promotion') {
                    $oldDesig = (int) ($db->query("SELECT designation_id FROM hrms_users WHERE id={$eid}")->fetch_assoc()['designation_id'] ?? 0);
                    $newDesig = (int) $employeeById[$eid]['promo_designation_id'];
                    $outcomeService->saveOutcomePreparation($brandId, $actorUserId, array(
                        'item_id' => $itemId,
                        'effective_date' => date('Y-m-d'),
                        'new_designation_id' => $newDesig,
                        'execution_note' => 'Final E2E promotion prepare',
                    ), $adminCtx, array('source' => 'final_e2e'));
                    $outcomeService->applyOutcomeItem($brandId, $actorUserId, array('item_id' => $itemId), $adminCtx, array('source' => 'final_e2e'));
                    $afterDesig = (int) ($db->query("SELECT designation_id FROM hrms_users WHERE id={$eid}")->fetch_assoc()['designation_id'] ?? 0);
                    $entry['promotion'] = array('old' => $oldDesig, 'expected' => $newDesig, 'new' => $afterDesig, 'ok' => $afterDesig === $newDesig);
                    if (!$entry['promotion']['ok']) throw new RuntimeException('Promotion apply mismatch for ' . $eid);
                    $jobHist = (int) ($db->query("SELECT COUNT(*) c FROM hrms_employee_job_assignments WHERE user_id={$eid}")->fetch_assoc()['c'] ?? 0);
                    $entry['promotion']['job_history_rows'] = $jobHist;
                }
            }
        } elseif ($scenario === 'training') {
            foreach ($items as $item) {
                if ((string) $item['action_type'] === 'training') {
                    $outcomeService->saveOutcomePreparation($brandId, $actorUserId, array(
                        'item_id' => (int) $item['id'],
                        'effective_date' => date('Y-m-d'),
                        'execution_note' => 'Training tracked as recorded outcome for final E2E',
                    ), $adminCtx, array('source' => 'final_e2e'));
                    $outcomeService->recordOutcomeItemCompleted($brandId, $actorUserId, array(
                        'item_id' => (int) $item['id'],
                        'effective_date' => date('Y-m-d'),
                        'completion_note' => 'Training enrollment recorded outside Appraisals domain',
                    ), $adminCtx, array('source' => 'final_e2e'));
                    $entry['training'] = 'recorded';
                }
            }
        } else {
            $entry['no_change'] = empty($items) ? 'no_outcome_items' : 'items_present_without_salary_promo';
        }
        $outcomeLog[] = $entry;
    }
    $state['outcomes'] = $outcomeLog;
    $results['ids']['outcomes'] = $outcomeLog;
    art('outcomes.json', $outcomeLog);
    return array('message' => 'outcome packages prepared/applied where applicable');
});

run('security.cross_employee_ack_blocked', function () use ($employeeResultService, $brandId, &$state) {
    $row = $state['matrix'][0] ?? null;
    $other = $state['matrix'][1] ?? null;
    if (!$row || !$other) return array('message' => 'skipped_insufficient_rows');
    try {
        $employeeResultService->acknowledgeFinalResult($brandId, (int) $other['employee_user_id'], array(
            'result_id' => (int) $row['result_id'],
            'acknowledgement_note' => 'should fail',
        ), array('permissions' => array('appraisals.results.view_own')), array('source' => 'final_e2e'));
        throw new RuntimeException('Cross-employee acknowledgement was incorrectly allowed');
    } catch (Throwable $e) {
        if (stripos($e->getMessage(), 'incorrectly allowed') !== false) throw $e;
        return array('message' => 'blocked: ' . $e->getMessage());
    }
});

run('requests.legacy_path_check', function () use ($db, &$state) {
    // Outcome packages should exist; generic action_requests may still have historical rows but must not be required.
    $pkg = (int) ($db->query('SELECT COUNT(*) c FROM hrms_appraisal_outcome_packages')->fetch_assoc()['c'] ?? 0);
    $cycleId = (int) $state['cycle_id'];
    $legacyForCycle = (int) ($db->query("SELECT COUNT(*) c FROM hrms_appraisal_action_requests WHERE cycle_id={$cycleId}")->fetch_assoc()['c'] ?? 0);
    art('legacy_requests_check.json', array('outcome_packages_total' => $pkg, 'action_requests_for_cycle' => $legacyForCycle));
    if ($pkg <= 0) throw new RuntimeException('No outcome packages created — Outcome Actions path not exercised');
    return array('message' => 'outcome_packages=' . $pkg . ' legacy_action_requests_for_cycle=' . $legacyForCycle);
});

} catch (Throwable $e) {
    out('[ABORT] ' . $e->getMessage());
}

$results['finished_at'] = date('c');
$results['overall'] = ($results['summary']['fail'] === 0) ? 'PASS' : 'PASS_WITH_LIMITATIONS_OR_FAIL';
art('results.json', $results);
file_put_contents($runDir . '/results.json', json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
out('=== DONE pass=' . $results['summary']['pass'] . ' fail=' . $results['summary']['fail'] . ' ===');
out('Artifacts: ' . $artifactDir);
exit($results['summary']['fail'] > 0 ? 1 : 0);
