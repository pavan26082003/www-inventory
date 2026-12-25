<?php

$root = dirname(__DIR__, 2);
$model = file_get_contents($root . '/app/Models/HRMS/Performance/PerformanceModel.php');
$api = file_get_contents($root . '/API/V1/HRMS/Performance/PerformanceApiController.php');
$view = file_get_contents($root . '/app/Views/Hrms/pages/performance/index.php');
$sql = file_get_contents($root . '/Databases/Performance_Appraisal_Final_Workflow_Update.sql');

$checks = array(
    'one additive applicability table' => substr_count($sql, 'CREATE TABLE IF NOT EXISTS `hrms_performance_framework_applicability`') === 1
        && stripos($sql, 'DROP TABLE') === false
        && stripos($sql, 'ALTER TABLE') === false,
    'all-active and selected modes stored' => strpos($sql, "ENUM('all_active','selected_employee')") !== false
        && strpos($model, "array('all_active','selected_employee')") !== false,
    'Employee Master references only' => strpos($sql, '`employee_id`') !== false
        && strpos($sql, 'employee_name') === false
        && strpos($sql, 'employee_code') === false,
    'brand-scoped active employee validation' => strpos($model, "WHERE brand_id=? AND status='active' AND user_type IN ('employee','contractor')") !== false
        && strpos($model, 'outside the current brand') !== false,
    'single and bulk appraisal enforcement' => strpos($model, 'isEmployeeApplicableToFramework($brandId, $frameworkId, $employeeId)') !== false
        && strpos($api, 'canManageReview($ctx,$employeeId)') !== false
        && strpos($api, 'createReviewsBulk') !== false,
    'duplicate protection retained' => strpos($model, 'An appraisal already exists for this employee, period and review type.') !== false
        && strpos($model, "'reason' => 'already_exists'") !== false,
    'template clone carries client applicability state' => strpos($view, "a.id=0;a.name=String(a.name||'Appraisal Template')+' Copy'") !== false
        && strpos($view, 'applicability:{scope_type:a.applicabilityScope') !== false,
    'preview includes applicability summary' => strpos($view, 'View Applicable Employees') !== false
        && strpos($view, "count+' Selected Employees'") !== false,
    'manager list intersects template applicability' => strpos($view, 'function clientFrameworkApplicable') !== false
        && strpos($view, 'appraisalTeamTableUnscoped') !== false,
    'settings remains permission guarded' => strpos($api, 'canManageSettings($this->ctx())') !== false,
);

$failed = array();
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
    if (!$passed) { $failed[] = $name; }
}
echo 'RESULT pass=' . (count($checks) - count($failed)) . ' fail=' . count($failed) . PHP_EOL;
exit($failed ? 1 : 0);
