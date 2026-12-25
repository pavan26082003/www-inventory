<?php

/** Static guard for the route-owned Performance frontend architecture. */
$root = dirname(__DIR__, 2);
$pass = 0;
$fail = 0;

function architectureCheck($name, $condition)
{
    global $pass, $fail;
    if ($condition) {
        $pass++;
        echo 'PASS ' . $name . PHP_EOL;
        return;
    }
    $fail++;
    echo 'FAIL ' . $name . PHP_EOL;
}

$viewRoot = $root . '/app/Views/Hrms/pages/performance';
$assetRoot = $root . '/HRMS_Assets/js/performance';
$cssRoot = $root . '/HRMS_Assets/css/performance';
$routes = file_get_contents($root . '/app/Config/HRMS_Routes.php');
$controller = file_get_contents($root . '/app/Controllers/HRMS/Performance/PerformanceController.php');
$index = file_get_contents($viewRoot . '/index.php');
$workspace = file_get_contents($viewRoot . '/partials/workspace.php');

$views = array(
    'overview.php', 'kras_kpis.php', 'team_performance.php', 'employee_performance.php',
    'appraisals.php', 'appraisal_detail.php', 'workbench.php', 'workbench_detail.php',
    'settings/overview.php', 'settings/appraisal_setup.php', 'settings/kra_kpi_rules.php',
    'settings/recommendation_rules.php', 'settings/general.php',
);
foreach ($views as $view) {
    architectureCheck('view exists: ' . $view, is_file($viewRoot . '/' . $view));
}

architectureCheck('monolithic index is compatibility-only', strlen($index) < 2000 && strpos($index, '<style>') === false && strpos($index, '<script>') === false);
architectureCheck('workspace has no inline CSS', strpos($workspace, '<style>') === false);
architectureCheck('workspace loads external scripts', strpos($workspace, '$pageScripts') !== false && strpos($workspace, '<script src=') !== false);
architectureCheck('controller maps page-specific views', strpos($controller, "'team' => 'performance/team_performance'") !== false && strpos($controller, "'settings-general' => 'performance/settings/general'") !== false);
architectureCheck('settings routes are independently registered', strpos($routes, 'performance-settings-appraisal') !== false && strpos($routes, 'performance-settings-general') !== false);
architectureCheck('shared runtime exists', is_file($assetRoot . '/performance-common.js'));
architectureCheck('overview script is isolated', is_file($assetRoot . '/overview.js'));
architectureCheck('team script is isolated', is_file($assetRoot . '/team-performance.js'));
architectureCheck('workbench script is isolated', is_file($assetRoot . '/workbench.js'));
architectureCheck('workbench detail script is isolated', is_file($assetRoot . '/workbench-detail.js'));
architectureCheck('appraisal detail script is isolated', is_file($assetRoot . '/appraisal-detail.js'));
architectureCheck('common stylesheet is bounded', is_file($cssRoot . '/performance-common.css') && filesize($cssRoot . '/performance-common.css') < 20000);
architectureCheck('settings CSS is route-owned', is_file($cssRoot . '/settings.css'));
architectureCheck('detail CSS is route-owned', is_file($cssRoot . '/detail-pages.css'));
architectureCheck('quarterly presentation CSS is not migrated', strpos(file_get_contents($cssRoot . '/performance-common.css'), '.pv-quarter-') === false);
architectureCheck('large drawer presentation CSS is not migrated', strpos(file_get_contents($cssRoot . '/performance-common.css'), '.pv-drawer-layer') === false);

echo 'RESULT pass=' . $pass . ' fail=' . $fail . PHP_EOL;
exit($fail > 0 ? 1 : 0);

