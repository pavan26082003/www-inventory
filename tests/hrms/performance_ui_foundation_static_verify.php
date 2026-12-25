<?php

$root = dirname(__DIR__, 2);
$view = file_get_contents($root . '/app/Views/Hrms/pages/performance/index.php');
$controller = file_get_contents($root . '/app/Controllers/HRMS/Performance/PerformanceController.php');
$routes = file_get_contents($root . '/app/Config/HRMS_Routes.php');
$shell = file_get_contents($root . '/app/Views/Hrms/index.php');
$client = file_get_contents($root . '/HRMS_Assets/js/hrms.js');
$api = file_get_contents($root . '/API/V1/HRMS/Performance/PerformanceApiController.php');
$model = file_get_contents($root . '/app/Models/HRMS/Performance/PerformanceModel.php');

$checks = array(
    'isolated controller namespace' => strpos($controller, 'namespace App\\Controllers\\HRMS\\Performance;') !== false,
    'live workspace boundary' => strpos($controller, 'performance_api_base') !== false,
    'employee deep-link id' => strpos($controller, 'performance_employee_id') !== false,
    'one main Performance sidebar entry' => substr_count($shell, 'data-route="performance"') === 1 || substr_count($shell, 'data-group="performance"') === 1,
    'overview route' => strpos($routes, "page/performance'") !== false || strpos($routes, 'page/performance-overview') !== false,
    'objectives route' => strpos($routes, 'page/performance-objectives') !== false,
    'team route' => strpos($routes, 'page/performance-team') !== false,
    'quarterly route' => strpos($routes, 'page/performance-quarterly') !== false,
    'appraisals route' => strpos($routes, 'page/performance-appraisals') !== false,
    'outcomes route' => strpos($routes, 'page/performance-outcomes') !== false,
    'settings route' => strpos($routes, 'page/performance-settings') !== false,
    'evidence upload route' => strpos($routes, 'kpis/evidence/upload') !== false,
    'client route registry' => strpos($client, '"performance-objectives"') !== false,
    'live role-aware navigation' => strpos($view, 'function allowedSections') !== false,
    'three role bootstrap' => strpos(file_get_contents($root . '/API/V1/HRMS/Performance/PerformanceApiController.php'), "? 'admin' :") !== false,
    'full-page Assign KRA wizard' => strpos($view, 'function assignWizardHtml') !== false && strpos($view, "['KRA Details','Add KPIs','Review & Confirm']") !== false,
    'wizard has no modal launcher' => strpos($view, 'openAssignKraModal') === false,
    'manager KRA tabs exclude self service' => strpos($view, "[['team','Team KRAs'],['assign','Assign KRA'],['history','History']]") !== false,
    'wizard responsive layout' => strpos($view, '.pv-aw-layout') !== false && strpos($view, '@media(max-width:1024px)') !== false,
    'server page authorization' => strpos($controller, 'Performance access denied') !== false && strpos($controller, 'canManageSettings') !== false,
    'shared sidebar mirrors Performance authorization' => strpos($shell, "hrms_can_view_any(\$permissions, array('*'))") !== false
        && strpos($shell, "'performance.settings.manage','performance.periods.manage'") === false
        && strpos($shell, "'performance.outcomes.manage','performance.recommendations.manage'") === false,
    'main internal navigation' => strpos($view, "['overview','Overview']") !== false && strpos($view, "['workbench','Workbench']") !== false && strpos($view, "['reviews','Appraisals']") !== false,
    'KPI workflow actions' => strpos($view, 'data-pv-kpi-progress') !== false && strpos($view, 'data-pv-kpi-verify') !== false && strpos($view, 'data-pv-kpi-submit') !== false,
    'no legacy flat objective progress UI' => strpos($view, 'data-pv-progress') === false,
    'employee profile' => strpos($view, 'function profile(') !== false,
    'employee section routing' => strpos($view, "state.section==='employee'") !== false,
    'Not Yet Evaluated empty state' => strpos($view, 'Not Yet Evaluated') !== false,
    'review recommendations by type' => strpos($view, 'function recommendationOptions') !== false,
    'outcome actions' => strpos($view, 'data-pv-decide') !== false && strpos($view, 'data-pv-complete-outcome') !== false,
    'workbench route' => strpos($routes, 'page/performance-workbench') !== false,
    'settings IA' => strpos($view, "settingsNavData=function") !== false
        && strpos($view, "key:'appraisal',label:'Appraisal Setup'") !== false
        && strpos($view, "settings=function(){if(state.tab==='periods')state.tab='overview'") !== false
        && strpos($view, "key:'kra-rules',label:'KRA / KPI Rules'") !== false,
    'local Performance Settings navigation' => strpos($view, 'function settingsLocalNav') !== false
        && strpos($view, 'pv-settings-local-layout') !== false
        && strpos($view, 'aria-label="Performance Settings sections"') !== false,
    'old Settings category tab bar removed' => strpos($view, "var tabsHtml=tabs([['overview','Settings Home']") === false
        && strpos($view, "+summary+tabsHtml+body") === false,
    'mobile Settings section selector' => strpos($view, 'function settingsMobileSelector') !== false
        && strpos($view, 'data-pv-settings-section') !== false
        && strpos($view, '@media(max-width:720px)') !== false,
    'one consistent Settings local navigation renderer' => substr_count($view, 'function settingsLocalNav(') === 1
        && strpos($view, "'<div class=\"pv-settings-local-layout\">'+settingsLocalNav") !== false
        && strpos($view, "appraisalMode?'appraisal-mode'") === false,
    'five-step Appraisal setup workspace' => strpos($view, 'function appraisalSetupWorkspaceV3') !== false
        && strpos($view, "title:'Cycle & Timeframe'") !== false
        && strpos($view, "title:'Sections & Questions'") !== false
        && strpos($view, "title:'Scoring'") !== false
        && strpos($view, "title:'Applicability'") !== false
        && strpos($view, "title:'Preview & Publish'") !== false
        && strpos($view, "body=appraisalSetupWorkspaceV3(activeAppraisal,appraisalFrameworks)") !== false,
    'Appraisal setup uses one wide independently scrolling workspace' => strpos($view, '.pv-settings-local-layout.appraisal-mode') !== false
        && strpos($view, '.pv-settings-local-layout.appraisal-mode .pv-settings-workspace{height:100%;overflow-y:auto') !== false
        && strpos($view, "'<div class=\"pv-app-workspace\">'+appSetupHeader") !== false,
    'compact Appraisal section and question rows' => strpos($view, 'function appManualSection') !== false
        && strpos($view, 'function appQuestionRow') !== false
        && strpos($view, 'data-app-question-menu') !== false
        && strpos($view, 'data-app-section-menu') !== false,
    'Appraisal builder actions' => strpos($view, 'data-ab-section-add') !== false
        && strpos($view, 'data-ab-question-add') !== false
        && strpos($view, 'data-ab-clone') !== false
        && strpos($view, 'data-ab-save="active"') !== false
        && strpos($view, 'data-ab-save="archived"') !== false,
    'Appraisal builder automatic HRMS section' => strpos($view, 'Automatic from HRMS') !== false
        && strpos($view, 'source_type===\'attendance\'') !== false
        && strpos($view, 'source_type===\'kra_kpi\'') !== false,
    'Appraisal wizard uses inline non-floating actions' => strpos($view, 'function appStepFooter') !== false
        && strpos($view, 'class="pv-app-inline-footer"') !== false
        && strpos($view, '+appStepFooter(a)+') !== false
        && strpos($view, 'function appBottomBar') === false,
    'Employee Master applicability picker' => strpos($view, 'All Active Employees') !== false
        && strpos($view, 'Selected Employees') !== false
        && strpos($view, 'data-app-employee-select') !== false
        && strpos($view, 'data-app-select-visible') !== false
        && strpos($view, 'data-app-clear-selection') !== false,
    'Appraisal applicability persisted and enforced' => strpos($model, 'function frameworkApplicability') !== false
        && strpos($model, 'function saveFrameworkApplicability') !== false
        && strpos($model, 'function isEmployeeApplicableToFramework') !== false
        && strpos($model, 'not eligible for the selected Appraisal template') !== false
        && is_file($root . '/Databases/Performance_Appraisal_Final_Workflow_Update.sql'),
    'Appraisal question validation is non-destructive' => strpos($model, "Every appraisal question needs text.") !== false
        && strpos($model, 'foreach ($questions as $question)') !== false,
    'settings read APIs require settings authority' => substr_count($api, 'canManageSettings($this->ctx())') >= 6
        && strpos($api, 'You cannot view PMS framework settings.') !== false
        && strpos($api, 'You cannot view PMS outcome rules.') !== false,
    'structured KRA rules workspace' => strpos($view, 'function kraRulesWorkspace') !== false
        && strpos($view, 'Employee Progress & Evidence') !== false
        && strpos($view, 'Manager Verification') !== false,
    'live fetch API integration' => strpos($view, 'fetch(api+path') !== false,
    'no legacy appraisals page dependency' => strpos($view, 'hrms/admin/appraisals') === false && strpos($controller, 'Appraisals\\') === false,
    'legacy Appraisals nav hidden' => strpos($shell, '$showLegacyAppraisalsNav = false') !== false,
    'responsive breakpoint' => strpos($view, '@media(max-width:620px)') !== false,
    'scoped styles' => strpos($view, '.performance-v1') !== false,
    'section renderers defined' => strpos($view, 'function objectives(') !== false && strpos($view, 'function team(') !== false && strpos($view, 'function quarterly(') !== false && strpos($view, 'function reviews(') !== false && strpos($view, 'function outcomes(') !== false && strpos($view, 'function settings(') !== false,
    'test setup sql present' => is_file($root . '/Databases/performance_pms_v2/Performance_PMS_V2_Test_Setup.sql'),
);

$failed = array();
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
    if (!$passed) { $failed[] = $name; }
}
echo 'RESULT pass=' . (count($checks) - count($failed)) . ' fail=' . count($failed) . PHP_EOL;
exit($failed ? 1 : 0);
