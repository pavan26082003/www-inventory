<?php

$root = dirname(__DIR__, 2);
$model = file_get_contents($root . '/app/Models/HRMS/Performance/PerformanceModel.php');
$service = file_get_contents($root . '/app/Services/HRMS/Performance/PerformanceService.php');
$api = file_get_contents($root . '/API/V1/HRMS/Performance/PerformanceApiController.php');
$view = file_get_contents($root . '/app/Views/Hrms/pages/performance/index.php');
$migration = file_get_contents($root . '/Databases/Performance_PMS_Timeframe_Transition.sql');

$checks = array(
    'migration is additive and keeps legacy tables' => strpos($migration, 'DROP TABLE') === false && strpos($migration, 'DROP COLUMN') === false,
    'new KRA period link is nullable' => strpos($migration, 'MODIFY performance_period_id BIGINT UNSIGNED NULL') !== false,
    'KRA completion timestamp exists' => strpos($migration, 'ADD COLUMN completed_at DATETIME NULL') !== false,
    'framework owns evaluation dates' => strpos($migration, 'evaluation_from') !== false && strpos($migration, 'evaluation_to') !== false && strpos($migration, 'review_start') !== false && strpos($migration, 'review_deadline') !== false,
    'review freezes timeframe snapshots' => strpos($migration, 'evaluation_from_snapshot') !== false && strpos($migration, 'review_deadline_snapshot') !== false,
    'periodless KRA writes supported' => strpos($model, "'performance_period_id' => \$periodId > 0 ? \$periodId : null") !== false,
    'periodless KRA reads supported' => substr_count($model, 'LEFT JOIN hrms_performance_periods p ON p.id=o.performance_period_id') >= 3,
    'appraisal eligibility uses completion date window' => strpos($model, 'listCompletedObjectivesInTimeframe') !== false && strpos($model, 'COALESCE(o.completed_at,o.last_verified_at,o.updated_at,o.created_at)') !== false,
    'appraisal requires cycle dates not period' => strpos($model, 'timeframe_incomplete') !== false && strpos($model, "code'=>'missing_period'") === false,
    'annual review duplicate key is cycle based' => strpos($model, 'getReviewForEmployeeCycle') !== false && strpos($model, 'evaluation_from_snapshot=? AND evaluation_to_snapshot=?') !== false,
    'attendance future dates are capped today' => strpos($service, "min(\$evaluationTo,date('Y-m-d'))") !== false,
    'appraisal KRA source is timeframe filtered' => strpos($service, 'listCompletedObjectivesInTimeframe') !== false,
    'ongoing team and employee summaries exist' => strpos($service, 'function currentAchievementSummary') !== false,
    'appraisal API launches by framework' => strpos($api, "queryInt('framework_id')") !== false,
    'settings active navigation omits periods' => strpos($view, 'settingsNavData=function') !== false && strpos($view, "settings=function(){if(state.tab==='periods')state.tab='overview'") !== false,
    'appraisal setup starts with cycle timeframe' => strpos($view, "title:'Cycle & Timeframe'") !== false && strpos($view, 'Evaluation From') !== false,
    'assign KRA override has no period selector' => strpos($view, 'assignWizardSeed=function(){var employee=') !== false && strpos($view, "performance_period_id:''") !== false,
    'appraisal launch payload is periodless' => strpos($view, "body:{employee_id:emp,framework_id:fw.id,review_type:'annual'") !== false,
    'legacy records remain readable' => strpos($model, 'p.name AS period_name') !== false && strpos($model, 'LEFT JOIN hrms_performance_periods') !== false,
);

$failed = array();
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
    if (!$passed) $failed[] = $name;
}
echo 'RESULT pass=' . (count($checks)-count($failed)) . ' fail=' . count($failed) . PHP_EOL;
exit($failed ? 1 : 0);
