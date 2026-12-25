<?php
/**
 * Static regression check for the Field Operations primary-workspace shell.
 * It intentionally has no database or HTTP dependency.
 */
$root = dirname(__DIR__, 2);
$pass = 0;
$fail = 0;

function fo_workspace_source($root, $relative)
{
    $path = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    return is_file($path) ? (string) file_get_contents($path) : '';
}

function fo_workspace_check(&$pass, &$fail, $name, $condition)
{
    if ($condition) {
        $pass++;
        echo 'PASS ' . $name . PHP_EOL;
        return;
    }
    $fail++;
    echo 'FAIL ' . $name . PHP_EOL;
}

$controller = fo_workspace_source($root, 'API/V1/HRMS/HRMSFieldOperationsApiController.php');
$routes = fo_workspace_source($root, 'app/Config/HRMS_Routes.php');
$shell = fo_workspace_source($root, 'app/Views/Hrms/index.php');
$router = fo_workspace_source($root, 'HRMS_Assets/js/hrms.js');
$view = fo_workspace_source($root, 'app/Views/Hrms/pages/field-operations.php');

$pages = array(
    'field-operations-overview' => 'overview',
    'field-operations-field-work' => 'field_work',
    'field-operations-live-tracking' => 'live_tracking',
    'field-operations-travel-claims' => 'travel_claims',
    'field-operations-reviews' => 'reviews',
    'field-operations-records' => 'records',
    'field-operations-settings' => 'settings',
    'field-operations-my-work' => 'my_work',
);

foreach ($pages as $page => $method) {
    fo_workspace_check(
        $pass,
        $fail,
        'ROUTE_' . strtoupper(str_replace('-', '_', $page)),
        strpos($routes, 'page/' . $page) !== false
        && preg_match('/public\s+function\s+' . preg_quote($method, '/') . '\s*\(/', $controller) === 1
    );
}

$primary = array(
    'field-operations-overview',
    'field-operations-field-work',
    'field-operations-live-tracking',
    'field-operations-travel-claims',
);
foreach ($primary as $page) {
    fo_workspace_check(
        $pass,
        $fail,
        'PRIMARY_NAV_' . strtoupper(str_replace('-', '_', $page)),
        strpos($shell, 'data-route="' . $page . '"') !== false
        && strpos($router, '"' . $page . '"') !== false
    );
}

fo_workspace_check(
    $pass,
    $fail,
    'LEGACY_SINGLE_PAGE_ALIAS',
    strpos($router, '"field-operations": { hash: "field-operations-overview" }') !== false
);
fo_workspace_check(
    $pass,
    $fail,
    'MODE_AWARE_ACTIVE_PANEL',
    strpos($view, "'fieldwork' =>") !== false
    && strpos($view, 'data-fieldops-page-mode') !== false
    && strpos($view, 'data-fieldops-panel="overview"') !== false
);
fo_workspace_check(
    $pass,
    $fail,
    'ATTENDANCE_AND_FINANCE_BOUNDARIES_RETAINED',
    strpos($controller, 'Attendance is intentionally independent.') !== false
    && strpos($view, 'Finance remains responsible for payment and accounting.') !== false
);

echo 'SUMMARY ' . json_encode(array('PASS' => $pass, 'FAIL' => $fail)) . PHP_EOL;
exit($fail > 0 ? 1 : 0);
