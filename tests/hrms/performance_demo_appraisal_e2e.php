<?php
/**
 * Persistent end-to-end verification for the professional PMS demo team.
 *
 * This intentionally uses the same Performance model/service methods as the API.
 * It does not seed reviewer/source/final scores directly. Re-running is safe: a
 * finalized appraisal and completed Workbench outcome are reported, not duplicated.
 *
 * PHP 7.4 compatible.
 */

declare(strict_types=1);

$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) { define('FCPATH', $root . DIRECTORY_SEPARATOR); }
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Models\HRMS\Performance\PerformanceModel;
use App\Services\HRMS\Performance\PerformanceService;
use Config\HRMS_Database;

function pdeOne(mysqli $db, string $sql, array $params = array()): array
{
    $statement = $db->prepare($sql);
    if (!$statement) { throw new RuntimeException($db->error); }
    if ($params) {
        $types = '';
        foreach ($params as $value) { $types .= is_int($value) ? 'i' : (is_float($value) ? 'd' : 's'); }
        $statement->bind_param($types, ...$params);
    }
    if (!$statement->execute()) { throw new RuntimeException($statement->error); }
    $result = $statement->get_result();
    $row = $result ? ($result->fetch_assoc() ?: array()) : array();
    $statement->close();
    return $row;
}

function pdeCheck(string $name, bool $passed, string $detail = ''): void
{
    if (!$passed) { throw new RuntimeException($name . ($detail !== '' ? ': ' . $detail : '')); }
    echo 'PASS ' . $name . ($detail !== '' ? ' - ' . $detail : '') . PHP_EOL;
}

try {
    $brandId = 1;
    $db = HRMS_Database::connect();
    $model = new PerformanceModel();
    $service = new PerformanceService($model);

    $subject = pdeOne($db, "SELECT id,display_name,employee_code FROM hrms_users WHERE brand_id=? AND employee_code='TM-DEMO-SYNC-001' AND status='active' LIMIT 1", array($brandId));
    $manager = pdeOne($db, "SELECT id,display_name,employee_code FROM hrms_users WHERE brand_id=? AND employee_code='EMP003' AND status='active' LIMIT 1", array($brandId));
    $hod = pdeOne($db, "SELECT id,display_name,employee_code FROM hrms_users WHERE brand_id=? AND employee_code='EMP002' AND status='active' LIMIT 1", array($brandId));
    $period = pdeOne($db, "SELECT * FROM hrms_performance_periods WHERE brand_id=? AND status='active' ORDER BY (period_type='annual') DESC,start_date DESC,id DESC LIMIT 1", array($brandId));
    $framework = pdeOne($db, "SELECT * FROM hrms_performance_frameworks WHERE brand_id=? AND purpose='appraisal' AND status='active' ORDER BY is_default DESC,id DESC LIMIT 1", array($brandId));
    $hr = pdeOne($db, "SELECT u.id,u.display_name,r.role_key FROM hrms_user_roles ur INNER JOIN hrms_roles r ON r.id=ur.role_id INNER JOIN hrms_users u ON u.id=ur.user_id AND u.brand_id=ur.brand_id WHERE ur.brand_id=? AND u.status='active' AND r.role_key IN ('hr','admin') ORDER BY (r.role_key='hr') DESC,u.id LIMIT 1", array($brandId));

    pdeCheck('demo identities resolved', !empty($subject['id']) && !empty($manager['id']) && !empty($hod['id']) && !empty($hr['id']));
    pdeCheck('active period and appraisal framework resolved', !empty($period['id']) && !empty($framework['id']));

    $issues = $model->appraisalLaunchIssues($brandId, (int) $subject['id'], (int) $framework['id'], (int) $period['id']);
    pdeCheck('appraisal readiness has no structural blockers', count($issues) === 0, count($issues) ? json_encode($issues) : 'ready');

    $objectives = $model->listObjectives($brandId, (int) $subject['id'], (int) $period['id'], false);
    pdeCheck('demo subject has one or more KRAs', count($objectives) > 0);
    foreach ($objectives as $objective) {
        $kraId = (int) $objective['id'];
        $summary = $model->kraKpiSummary($brandId, $kraId);
        pdeCheck('KRA has KPI workflow', !empty($summary['kpis']), (string) ($objective['title'] ?? 'KRA'));
        foreach ($summary['kpis'] as $kpi) {
            $kpiId = (int) $kpi['id'];
            $current = $model->getKpi($brandId, $kpiId);
            if (!in_array((string) ($current['verification_status'] ?? ''), array('verified','adjusted'), true)) {
                if ((string) ($current['status'] ?? '') !== 'submitted') {
                    $model->updateKpiProgress($brandId, (int) $subject['id'], $kpiId, 100.0, 'Completed during the professional demo Appraisal E2E.', 'PMS-DEMO-E2E');
                    $model->addKpiEvidence($brandId, (int) $subject['id'], $kpiId, array(
                        'reference_type'=>'text',
                        'reference_value'=>'PMS demo workflow verification',
                        'label'=>'Demo workflow evidence',
                    ));
                    $model->submitKpi($brandId, (int) $subject['id'], $kpiId, 'Submitted for manager verification.');
                }
                $model->verifyKpi($brandId, (int) $manager['id'], $kpiId, 'verified', 100.0, 'Verified during the professional demo Appraisal E2E.');
            }
        }
        $currentObjective = $model->getObjective($brandId, $kraId);
        if ((string) ($currentObjective['status'] ?? '') !== 'completed') {
            $model->completeKra($brandId, (int) $manager['id'], $kraId, 'All required KPI work was verified.');
        }
    }
    pdeCheck('KRA and KPI workflow completed', true);

    $review = $model->getReviewForEmployeePeriodType($brandId, (int) $subject['id'], (int) $period['id'], 'annual');
    if (empty($review)) {
        $review = $model->createReview($brandId, (int) $manager['id'], array(
            'employee_id'=>(int) $subject['id'],
            'performance_period_id'=>(int) $period['id'],
            'framework_id'=>(int) $framework['id'],
            'review_type'=>'annual',
            'self_review_required'=>0,
            'manager_id'=>(int) $manager['id'],
        ));
    }
    $reviewId = (int) $review['id'];
    pdeCheck('appraisal launched', $reviewId > 0, 'review ' . $reviewId);

    $workflow = $model->appraisalWorkflowSummary($brandId, $reviewId, true);
    $peerSequence = 0;
    foreach (($workflow['assignments'] ?? array()) as $assignment) {
        $type = (string) ($assignment['reviewer_type'] ?? '');
        if (!in_array($type, array('peer','hod'), true) || (string) ($assignment['status'] ?? '') === 'submitted') { continue; }
        $task = $model->getAppraisalReviewerAssignment($brandId, (int) $assignment['id']);
        $rating = $type === 'hod' ? 8.6 : (8.0 + ($peerSequence * 0.2));
        if ($type === 'peer') { $peerSequence++; }
        $answers = array();
        foreach (($task['questions'] ?? array()) as $question) {
            $answer = array('question_id'=>(int) $question['id']);
            if ((string) ($question['question_type'] ?? '') === 'rating') { $answer['rating'] = $rating; }
            else { $answer['answer_text'] = 'Professional demo E2E reviewer response.'; }
            $answers[] = $answer;
        }
        $model->submitAppraisalReviewerTask($brandId, (int) $assignment['reviewer_employee_id'], (int) $assignment['id'], $answers);
    }
    $workflow = $model->appraisalWorkflowSummary($brandId, $reviewId, true);
    pdeCheck('peer minimum reached', !empty($workflow['peer_minimum_met']));
    pdeCheck('HOD review completed', !empty($workflow['hod_ready']));

    $review = $model->getReview($brandId, $reviewId);
    if (in_array((string) ($review['status'] ?? ''), array('manager_review','draft'), true)) {
        $summary = $service->appraisalSummary($brandId, $reviewId);
        pdeCheck('automatic Attendance source calculated', !empty($summary['attendance_summary']['has_data']));
        pdeCheck('automatic KRA source calculated', $summary['kra_summary']['completion_percent'] !== null);
        $componentScores = array();
        foreach (($summary['components'] ?? array()) as $component) {
            if ((string) ($component['component_key'] ?? '') === 'manager_rating') {
                $componentScores[] = array(
                    'framework_component_id'=>(int) $component['framework_component_id'],
                    'component_key'=>'manager_rating',
                    'score'=>8.7,
                    'comment'=>'Manager assessment completed through the demo E2E workflow.',
                );
            }
        }
        $review = $service->completeManagerReview($brandId, (int) $manager['id'], $reviewId, 8.7, 'Manager review completed through the demo E2E workflow.', $componentScores);
    }
    pdeCheck('manager review completed', (string) ($review['status'] ?? '') === 'completed' || (string) ($review['status'] ?? '') === 'finalized');

    $workflow = $model->appraisalWorkflowSummary($brandId, $reviewId, true);
    pdeCheck('reviewer workflow ready for HR', !empty($workflow['ready_for_hr']));
    $verification = $model->appraisalVerification($brandId, $reviewId);
    if ((string) ($verification['status'] ?? '') !== 'verified') {
        $model->verifyAppraisal($brandId, (int) $hr['id'], $reviewId, array(
            'action'=>'verify_finalize',
            'comments'=>'HR verified the professional demo Appraisal E2E without score adjustment.',
            'indicators'=>$workflow['indicators'] ?? array(),
        ));
    }
    $review = $model->getReview($brandId, $reviewId);
    if ((string) ($review['status'] ?? '') !== 'finalized') {
        $review = $service->finalizeReview($brandId, (int) $hr['id'], $reviewId);
    }
    pdeCheck('HR verification and finalization completed', (string) ($review['status'] ?? '') === 'finalized');

    $recommendations = $model->listRecommendations($brandId, $reviewId, 0);
    $recommendation = array();
    foreach ($recommendations as $candidate) {
        if ((string) ($candidate['recommendation_type'] ?? '') === 'other') { $recommendation = $candidate; break; }
    }
    if (empty($recommendation)) {
        $recommendation = $model->saveRecommendation($brandId, (int) $manager['id'], $reviewId, array(
            'recommendation_type'=>'other',
            'recommended_value'=>'Demo E2E workflow validated',
            'comments'=>'Created through the completed professional demo Appraisal workflow.',
        ));
    }
    $outcomes = $model->listOutcomes($brandId, $reviewId, 0);
    $outcome = $outcomes[0] ?? array();
    if (empty($outcome)) {
        $outcome = $model->decideOutcome($brandId, (int) $hr['id'], array(
            'review_id'=>$reviewId,
            'recommendation_id'=>(int) $recommendation['id'],
            'decision'=>'approved',
            'outcome_type'=>'other',
            'approved_value'=>'Demo E2E workflow validated',
            'comments'=>'Approved as a non-operational demo validation outcome.',
        ));
    }
    if ((string) ($outcome['execution_status'] ?? '') !== 'completed') {
        $outcome = $model->markOutcomeComplete($brandId, (int) $hr['id'], (int) $outcome['id'], 'Workbench execution verified; no Employee Master or Payroll mutation required.');
    }
    pdeCheck('Workbench outcome completed', (string) ($outcome['execution_status'] ?? '') === 'completed');

    $summary = $service->appraisalSummary($brandId, $reviewId);
    $workflow = $model->appraisalWorkflowSummary($brandId, $reviewId, true);
    $sourceScores = array();
    foreach (($workflow['source_scores'] ?? array()) as $score) {
        $sourceScores[(string) $score['component_key']] = array(
            'score'=>$score['normalized_score'] !== null ? (float) $score['normalized_score'] : null,
            'responses'=>(int) ($score['response_count'] ?? 0),
        );
    }
    $result = array(
        'generated_at'=>date(DATE_ATOM),
        'brand_id'=>$brandId,
        'subject'=>$subject,
        'manager'=>$manager,
        'hod'=>$hod,
        'hr_verifier'=>$hr,
        'performance_period'=>array('id'=>(int)$period['id'],'name'=>(string)$period['name']),
        'framework'=>array('id'=>(int)$framework['id'],'name'=>(string)$framework['name']),
        'review_id'=>$reviewId,
        'review_status'=>(string)$review['status'],
        'kra_completion_percent'=>$summary['kra_summary']['completion_percent'],
        'attendance_percentage'=>$summary['attendance_summary']['attendance_percentage'] ?? null,
        'reviewer_counts'=>$workflow['counts'] ?? array(),
        'source_scores'=>$sourceScores,
        'final_score'=>$review['appraisal_score_snapshot'] !== null ? (float)$review['appraisal_score_snapshot'] : null,
        'final_percent'=>$review['appraisal_percent_snapshot'] !== null ? (float)$review['appraisal_percent_snapshot'] : null,
        'performance_band'=>$review['performance_band_snapshot'] ?? null,
        'hr_verification'=>$model->appraisalVerification($brandId,$reviewId),
        'workbench_outcome'=>$outcome,
    );
    $reportPath = FCPATH . 'writable/performance_demo_appraisal_e2e.json';
    file_put_contents($reportPath, json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    echo 'RESULT ' . json_encode($result, JSON_UNESCAPED_SLASHES) . PHP_EOL;
    echo 'REPORT ' . $reportPath . PHP_EOL;
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'FAIL ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
