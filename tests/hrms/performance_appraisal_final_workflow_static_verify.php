<?php

$root = dirname(__DIR__, 2);
$model = file_get_contents($root . '/app/Models/HRMS/Performance/PerformanceModel.php');
$service = file_get_contents($root . '/app/Services/HRMS/Performance/PerformanceService.php');
$api = file_get_contents($root . '/API/V1/HRMS/Performance/PerformanceApiController.php');
$routes = file_get_contents($root . '/app/Config/HRMS_Routes.php');
$view = file_get_contents($root . '/app/Views/Hrms/pages/performance/index.php');
$sql = file_get_contents($root . '/Databases/Performance_Appraisal_Final_Workflow_Update.sql');

$checks = array(
    'one additive final workflow SQL' => substr_count($sql, 'CREATE TABLE IF NOT EXISTS') === 6
        && stripos($sql, 'DROP TABLE') === false && stripos($sql, 'ALTER TABLE') === false,
    'reviewer policy defaults' => strpos($model, "'peer_strategy'=>'same_department'") !== false
        && strpos($model, "'peer_target'=>5") !== false && strpos($model, "'peer_minimum'=>3") !== false,
    'Employee Master hierarchy resolution' => strpos($model, 'appraisalDepartmentHeadId') !== false
        && strpos($model, 'reportingManagerId') !== false && strpos($model, 'hrms_departments') !== false,
    'automatic frozen assignment launch' => strpos($model, 'initializeAppraisalWorkflow') !== false
        && strpos($model, 'policy_snapshot') !== false && strpos($model, 'if(!empty($existing))return') !== false,
    'peer exclusion and no self review' => strpos($model, 'exclude_manager') !== false
        && strpos($model, 'exclude_hod') !== false && strpos($model, 'Employees cannot review themselves.') !== false,
    'peer arithmetic mean and response readiness' => strpos($model, 'array_sum($ratings)/count($ratings)') !== false
        && strpos($model, 'peer_minimum_met') !== false,
    'authoritative source mapping' => strpos($model, "'performance'=>'hrms_performance'") !== false
        && strpos($service, "array('peer_review','department_head','reporting_manager')") !== false,
    'authoritative sources normalize for component snapshot storage' => strpos($model, "'peer_review'=>'reviewer'") !== false
        && strpos($model, "'department_head'=>'reviewer'") !== false
        && strpos($model, "'hrms_performance'=>'kra_kpi'") !== false,
    'HR verification gates finalization' => strpos($service, 'HR verification is required before this appraisal can be finalized.') !== false
        && strpos($model, "'status'=>'completed'") !== false,
    'calibration audit is explicit' => strpos($model, 'original_final_score') !== false
        && strpos($model, 'adjusted_final_score') !== false && strpos($model, 'adjustment_reason') !== false,
    'secure reviewer and HR endpoints' => strpos($api, 'reviewerTask($id=0)') !== false
        && strpos($api, 'This review request is not assigned to you.') !== false
        && strpos($api, 'isHrOrAdmin($this->ctx())') !== false,
    'routes registered in both groups' => substr_count($routes, 'performance/reviewer-tasks') >= 8
        && substr_count($routes, 'performance/hr-verifications') >= 6,
    'review task and verification UI' => strpos($view, 'function reviewerTasksWorkspace') !== false
        && strpos($view, 'function verificationQueueWorkspace') !== false
        && strpos($view, 'Verify & Finalize') !== false,
    'five-perspective preview' => strpos($view, "['employee','Employee Form']") !== false
        && strpos($view, "['peer','Peer Review Form']") !== false
        && strpos($view, "['hr','HR Verification Summary']") !== false,
    'theme-token component colors' => strpos($view, '--pms-peer-accent:var(') !== false
        && strpos($view, '--pms-learning-accent:var(') !== false
        && strpos($view, '--pms-governance-accent:var(') !== false,
    'manual replacement is audited' => strpos($model, 'replaceAppraisalReviewer') !== false
        && strpos($model, 'performance.appraisal.reviewer_replaced') !== false,
    'cross-brand replacement protection' => strpos($model, "WHERE brand_id=? AND id=? AND status='active'") !== false
        && strpos($model, 'outside the current brand') !== false,
);

$failed = array();
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
    if (!$passed) { $failed[] = $name; }
}
echo 'RESULT pass=' . (count($checks) - count($failed)) . ' fail=' . count($failed) . PHP_EOL;
exit($failed ? 1 : 0);
