<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$runtime = file_get_contents($root . '/HRMS_Assets/js/performance/performance-legacy-runtime.js');
$styles = file_get_contents($root . '/HRMS_Assets/css/performance/settings.css');
$navigation = file_get_contents($root . '/app/Views/Hrms/pages/performance/partials/settings_nav.php');
$routes = file_get_contents($root . '/app/Config/HRMS_Routes.php');
$controller = file_get_contents($root . '/API/V1/HRMS/Performance/PerformanceApiController.php');

$pass = 0;
$fail = 0;

function verifyGeneralUi($condition, $label)
{
    global $pass, $fail;
    if ($condition) {
        echo "PASS {$label}\n";
        $pass++;
        return;
    }

    echo "FAIL {$label}\n";
    $fail++;
}

verifyGeneralUi(strpos($runtime, 'class="pv-general-page"') !== false, 'General page owns a dedicated responsive workspace');
verifyGeneralUi(strpos($runtime, 'Performance</span>') !== false && strpos($runtime, '<strong>General</strong>') !== false, 'breadcrumb and page-specific hero are present');
verifyGeneralUi(strpos($runtime, 'Total Performance Labels') !== false && strpos($runtime, 'Active Labels') !== false && strpos($runtime, 'Model Components') !== false && strpos($runtime, 'System Status') !== false, 'four requested KPI summaries are present');
verifyGeneralUi(strpos($runtime, 'performanceBandTone') !== false && strpos($runtime, "return'green'") !== false && strpos($runtime, "return'purple'") !== false, 'semantic label tone mapping is present');
verifyGeneralUi(strpos($runtime, 'data-pv-band') !== false && strpos($runtime, "act('/bands/save',x)") !== false, 'Add and Edit retain the existing save flow');
verifyGeneralUi(strpos($runtime, "settingsWorkspaceHeader=function(active,extra){if(active==='general')return''") !== false, 'final runtime override suppresses the duplicate General heading');
verifyGeneralUi(strpos($runtime, 'Periodic Review Engine') !== false && strpos($runtime, 'Decision and execution stay manual.') !== false, 'simplified model content is present');
verifyGeneralUi(strpos($styles, '.pv-general-main') !== false && strpos($styles, '.pv-general-label-row') !== false, 'General card and label layouts are scoped');
verifyGeneralUi(strpos($styles, 'overflow-y:auto;overscroll-behavior:contain') !== false, 'settings workspace vertical scrolling is restored');
verifyGeneralUi(strpos($styles, '.pv-general-table{min-width:0;overflow-x:auto') !== false, 'horizontal scrolling is contained to the label table');
verifyGeneralUi(strpos($styles, '@media(max-width:1180px)') !== false && strpos($styles, '@media(max-width:560px)') !== false, 'desktop, tablet and mobile breakpoints are present');
verifyGeneralUi(!preg_match('/\.pv-general[^\{]*\{[^\}]*#[0-9a-f]{3,8}/i', $styles), 'General styles use theme tokens instead of hardcoded colors');
verifyGeneralUi(strpos($navigation, "'Get Started'") !== false && strpos($navigation, "'Appraisal Configuration'") !== false && strpos($navigation, "'System & Access'") !== false, 'local settings navigation remains grouped');
verifyGeneralUi(strpos($routes, "performance-settings-general") !== false && strpos($routes, "performance/bands/save") !== false, 'General page and band save routes remain registered');
verifyGeneralUi(strpos($controller, 'canManageBands') !== false, 'band writes remain permission protected');

echo "RESULT pass={$pass} fail={$fail}\n";
exit($fail > 0 ? 1 : 0);
