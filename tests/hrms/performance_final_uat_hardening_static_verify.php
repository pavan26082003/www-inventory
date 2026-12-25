<?php

declare(strict_types=1);

$root=dirname(__DIR__,2);
$files=array(
    'controller'=>file_get_contents($root.'/API/V1/HRMS/Performance/PerformanceApiController.php'),
    'model'=>file_get_contents($root.'/app/Models/HRMS/Performance/PerformanceModel.php'),
    'service'=>file_get_contents($root.'/app/Services/HRMS/Performance/PerformanceService.php'),
    'detail'=>file_get_contents($root.'/HRMS_Assets/js/performance/appraisal-detail.js'),
    'workbench'=>file_get_contents($root.'/HRMS_Assets/js/performance/workbench-detail.js'),
    'seed'=>file_get_contents($root.'/Databases/performance_pms_v2/Performance_PMS_Demo_Attendance_All_Employees.sql'),
);

$passed=0;$failed=0;
function pfuCheck(string $label,bool $condition):void
{
    global $passed,$failed;
    echo ($condition?'PASS ':'FAIL ').$label.PHP_EOL;
    $condition?$passed++:$failed++;
}

pfuCheck('employee-safe appraisal workflow projection exists',strpos($files['controller'],'employeeSafeAppraisalWorkflow')!==false
    && strpos($files['controller'],"'assignments'=>array()")!==false
    && strpos($files['controller'],"'source_scores'=>array()")!==false);
pfuCheck('employee response hides reviewer-owned scores before finalization',strpos($files['controller'],'employeeSafeAppraisalSummary')!==false
    && strpos($files['controller'],"array('team_cooperation','learning','manager_rating')")!==false);
pfuCheck('reviewer and HR tabs are permission driven',strpos($files['detail'],'permissions.can_view_reviewer_inputs')!==false
    && strpos($files['detail'],'permissions.can_view_hr_verification')!==false);
pfuCheck('HR verification endpoint remains server authorized',strpos($files['controller'],"isHrOrAdmin(\$this->ctx())")!==false
    && strpos($files['model'],'This appraisal is assigned to a different frozen HR verifier.')!==false);
pfuCheck('HR verification UI exposes governed save, return and finalize actions',strpos($files['detail'],'data-detail-hr-save')!==false
    && strpos($files['detail'],'data-detail-hr-return')!==false
    && strpos($files['detail'],'data-detail-hr-verify')!==false
    && strpos($files['detail'],"'/hr-verifications/' + id + '/verify'")!==false);
pfuCheck('calibration keeps original score separate and requires a reason',strpos($files['detail'],'data-original-score')!==false
    && strpos($files['detail'],'data-hr-approved-score')!==false
    && strpos($files['model'],'A reason is required for every calibrated component.')!==false
    && strpos($files['model'],'if($status===\'verified\'&&$adjusted===null)$adjusted=$original;')!==false);
pfuCheck('peer score requires configured minimum',strpos($files['model'],"\$policy['peer_minimum']")!==false
    && strpos($files['model'],'count($ratings) < $requiredResponses')!==false
    && strpos($files['model'],'DELETE FROM hrms_performance_appraisal_source_scores')!==false);
pfuCheck('canonical readiness includes exact blockers',strpos($files['service'],"'peer_reviews_pending'")!==false
    && strpos($files['service'],"'attendance_pending'")===false
    && strpos($files['service'],".'_pending'")!==false
    && strpos($files['service'],"'ready_for_manager_completion'")!==false);
pfuCheck('manager blocker is a business rule with actionable detail',strpos($files['service'],'Appraisal cannot be sent to HR yet.')!==false
    && strpos($files['service'],'Score every Appraisal component before completing the appraisal.')===false);
pfuCheck('manager action error stays inside Appraisal Detail',strpos($files['detail'],'page.actionError')!==false
    && strpos($files['detail'],'pv-inline-action-error')!==false
    && strpos($files['detail'],'.catch(function (error)')!==false);
pfuCheck('stage badge uses workflow stage',strpos($files['detail'],'workflowStageLabel')!==false
    && strpos($files['detail'],'P.chip(stageLabel')!==false);
pfuCheck('attendance seed is guarded and non-overwriting',strpos($files['seed'],'SET @PMS_DEMO_ATTENDANCE_ENABLE := 0;')!==false
    && strpos($files['seed'],'attendance_source_key')!==false
    && strpos($files['seed'],"'pms_uat_demo'")!==false
    && strpos($files['seed'],'NOT EXISTS')!==false
    && strpos($files['seed'],'ON DUPLICATE KEY UPDATE')===false);
pfuCheck('Workbench keeps recommendation, decision and execution separate',strpos($files['workbench'],"['Recommendation'")!==false
    && strpos($files['workbench'],"['Decision'")!==false
    && strpos($files['workbench'],"['Execution'")!==false
    && strpos($files['model'],"'execution_status' => 'pending'")!==false);
pfuCheck('salary execution is explicit, effective-dated and duplicate guarded',strpos($files['workbench'],'Apply Salary Revision')!==false
    && strpos($files['model'],'salaryIncrementPreview')!==false
    && strpos($files['model'],'A salary structure already exists on the approved effective date.')!==false
    && strpos($files['model'],"'effective_to'=>date('Y-m-d'")!==false
    && strpos($files['model'],"'execution_status' => 'completed'")!==false);

echo 'RESULT pass='.$passed.' fail='.$failed.PHP_EOL;
exit($failed===0?0:1);
