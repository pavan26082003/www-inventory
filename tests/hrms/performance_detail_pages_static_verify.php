<?php

$root = dirname(__DIR__, 2);
$view = file_get_contents($root . '/app/Views/Hrms/pages/performance/index.php');
$router = file_get_contents($root . '/HRMS_Assets/js/hrms.js');
$controller = file_get_contents($root . '/app/Controllers/HRMS/Performance/PerformanceController.php');
$routes = file_get_contents($root . '/app/Config/HRMS_Routes.php');
$pass = 0;
$fail = 0;
function detailCheck($label, $ok) {
    global $pass, $fail;
    if ($ok) { $pass++; echo "PASS {$label}\n"; }
    else { $fail++; echo "FAIL {$label}\n"; }
}
detailCheck('employee and appraisal detail hashes are dynamic', strpos($router, 'performance-(team|appraisal)-(\\d+)') !== false);
detailCheck('workbench detail hash is typed', strpos($router, 'performance-workbench-(recommendation|outcome)-(\\d+)') !== false);
detailCheck('route query is passed to partial', strpos($router, 'route.query || null') !== false);
detailCheck('appraisal detail partial exists', strpos($routes, 'performance-appraisal-detail') !== false);
detailCheck('workbench detail partial exists', strpos($routes, 'performance-workbench-detail') !== false);
detailCheck('detail IDs are server validated', strpos($controller, '$detailId') !== false && strpos($controller, 'canViewEmployee') !== false);
detailCheck('employee full page exists', strpos($view, 'function employeePage') !== false);
detailCheck('appraisal full page exists', strpos($view, 'function appraisalPage') !== false);
detailCheck('workbench full page exists', strpos($view, 'function workbenchPage') !== false);
detailCheck('legacy drawer markup removed', strpos($view, 'data-pv-drawer aria-hidden') === false);
detailCheck('reviewer ownership is explicit', strpos($view, "['Peer Review','peer']") !== false && strpos($view, "['HOD Review','hod']") !== false);
detailCheck('non-mutation warning remains', strpos($view, 'No automatic Payroll, salary, designation or Employee Master update is performed.') !== false);
echo "RESULT pass={$pass} fail={$fail}\n";
exit($fail ? 1 : 0);
