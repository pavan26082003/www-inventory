<?php

/**
 * HRMS server deployment source audit — 2026-09-03.
 *
 * Read-only checks for the Employee Directory, Daily Attendance and My Profile
 * attendance entry point. This script does not connect to a remote host or
 * mutate application/database state. PHP 7.4 compatible.
 */

$root = dirname(__DIR__, 2);
$failures = 0;

function deployAuditCheck($condition, $label, $evidence = '')
{
    global $failures;
    $status = $condition ? 'PASS' : 'FAIL';
    if (!$condition) {
        $failures++;
    }
    echo str_pad($status, 6) . ' ' . $label . ($evidence !== '' ? ' — ' . $evidence : '') . PHP_EOL;
}

function deployAuditSource($root, $path)
{
    $fullPath = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
    $source = is_file($fullPath) ? file_get_contents($fullPath) : false;
    deployAuditCheck($source !== false, 'Required source exists', $path);
    return $source === false ? '' : (string) $source;
}

$shell = deployAuditSource($root, 'app/Views/Hrms/index.php');
$details = deployAuditSource($root, 'app/Views/Hrms/pages/employees/details.php');
$directory = deployAuditSource($root, 'app/Views/Hrms/pages/employees/list.php');
$daily = deployAuditSource($root, 'app/Views/Hrms/pages/attendance/daily.php');
$routes = deployAuditSource($root, 'app/Config/HRMS_Routes.php');

$logoDirectory = $root . DIRECTORY_SEPARATOR . 'HRMS_Assets' . DIRECTORY_SEPARATOR . 'images';
$exactLogo = false;
if (is_dir($logoDirectory)) {
    foreach (scandir($logoDirectory) as $entry) {
        if ($entry === 'EFactor-logo.png') {
            $exactLogo = true;
            break;
        }
    }
}
deployAuditCheck($exactLogo, 'Linux-case-exact EFactor logo asset exists', 'HRMS_Assets/images/EFactor-logo.png');
deployAuditCheck(strpos($shell, "HRMS_Assets/images/EFactor-logo.png") !== false, 'Active shell uses case-exact logo URL');
deployAuditCheck(strpos($shell, "HRMS_Assets/images/Efactor-logo.png") === false, 'Active shell has no stale mixed-case logo URL');

$csrfMarkers = array(
    'data-csrf-name=',
    'data-csrf-hash=',
    'function currentCsrfHash()',
    'function applyCsrfToFormData(',
    'function applyCsrfToPayload(',
    'function applyCsrfHeaders(',
    "headers['X-CSRF-TOKEN'] = hash",
    'applyCsrfToFormData(form)',
    'updateCsrf(response, data)',
);
foreach ($csrfMarkers as $marker) {
    deployAuditCheck(strpos($details, $marker) !== false, 'My Profile CSRF contract marker', $marker);
}

$routeMarkers = array(
    "hrms/admin/page/employee-list",
    "hrms/admin/attendance/daily-data",
    "hrms/admin/attendance/self/context",
    "hrms/admin/attendance/self/punch",
);
foreach ($routeMarkers as $marker) {
    deployAuditCheck(strpos($routes, $marker) !== false, 'Active HRMS route is registered', $marker);
}

deployAuditCheck(strpos($directory, 'data-emp-records') !== false, 'Employee Directory bootstrap data marker exists');
deployAuditCheck(strpos($daily, 'loadData(') !== false, 'Daily Attendance data loader exists');
deployAuditCheck(
    strpos($daily, 'syncResult = await syncExternalAttendance();') !== false
        && strpos($daily, 'syncError = error;') !== false
        && strpos($daily, 'await loadData();') !== false,
    'Daily Attendance external-sync failure still loads HRMS data'
);

$php74Targets = array(
    'API/V1/HRMS/HRMSEmployeesApiController.php',
    'API/V1/HRMS/HRMSAttendanceApiController.php',
    'API/V1/HRMS/HRMSSelfAttendanceApiController.php',
    'app/Models/HRMS/HRMSBaseModel.php',
    'app/Models/HRMS/HRMSEmployeeModel.php',
    'app/Models/HRMS/HRMSSelfAttendanceModel.php',
    'app/Views/Hrms/index.php',
    'app/Views/Hrms/pages/employees/list.php',
    'app/Views/Hrms/pages/employees/details.php',
    'app/Views/Hrms/pages/attendance/daily.php',
    'app/Config/HRMS_Storage.php',
    'app/Services/HRMS/HRMSStorageService.php',
);
$php8TokenTypes = array();
foreach (array('T_NULLSAFE_OBJECT_OPERATOR', 'T_MATCH', 'T_ATTRIBUTE', 'T_READONLY', 'T_ENUM') as $tokenName) {
    if (defined($tokenName)) {
        $php8TokenTypes[constant($tokenName)] = $tokenName;
    }
}
$php8Functions = array('str_contains', 'str_starts_with', 'str_ends_with', 'get_debug_type');
foreach ($php74Targets as $path) {
    $source = deployAuditSource($root, $path);
    $issues = array();
    foreach (token_get_all($source) as $token) {
        if (!is_array($token)) {
            continue;
        }
        if (isset($php8TokenTypes[$token[0]])) {
            $issues[] = $php8TokenTypes[$token[0]];
        }
        if ($token[0] === T_STRING && in_array(strtolower($token[1]), $php8Functions, true)) {
            $issues[] = 'PHP 8-only core function ' . $token[1];
        }
    }
    $issues = array_values(array_unique($issues));
    deployAuditCheck(empty($issues), 'PHP 7.4 static syntax/API scan', $path . (empty($issues) ? '' : ': ' . implode(', ', $issues)));
}

echo PHP_EOL . 'Runtime: PHP ' . PHP_VERSION . PHP_EOL;
echo 'Exact PHP 7.4.33 execution: ' . (PHP_VERSION === '7.4.33' ? 'PASS' : 'NOT RUN') . PHP_EOL;
echo 'Result: ' . ($failures === 0 ? 'PASS' : 'FAIL') . ' (' . $failures . ' failure(s))' . PHP_EOL;

exit($failures === 0 ? 0 : 1);
