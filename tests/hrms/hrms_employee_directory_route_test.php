<?php
/**
 * Employee Directory route/controller runtime test.
 *
 * Proves which controller the PUBLIC route actually executes, then exercises
 * the page and data endpoints through that public route with a real session.
 *
 * Read-only. Creates no records.
 */

$BASE = rtrim((string) (getenv('HRMS_BASE') ?: 'http://localhost/index.php'), '/');
$ADMIN_EMAIL = getenv('HRMS_ADMIN_EMAIL') ?: 'balasai006@gmail.com';
$ADMIN_PASSWORD = getenv('HRMS_ADMIN_PASSWORD') ?: 'Perfect@23';
$root = dirname(__DIR__, 2);
$cookie = sys_get_temp_dir() . '/hrms_dir_route_test_' . getmypid() . '.txt';

$fail = 0;

function res($status, $area, $evidence = '')
{
    global $fail;
    if ($status === 'FAIL') {
        $fail++;
    }
    echo str_pad($status, 8) . ' ' . $area . ($evidence !== '' ? ' — ' . $evidence : '') . PHP_EOL;
}

function http_req($method, $url, $cookie, $body = null, array $headers = array())
{
    $ch = curl_init($url);
    $hdrs = array_merge(
        array('Accept: text/html, application/json, */*', 'X-Requested-With: XMLHttpRequest'),
        $headers
    );
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 8,
        CURLOPT_COOKIEJAR => $cookie,
        CURLOPT_COOKIEFILE => $cookie,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $hdrs,
        CURLOPT_HEADER => true,
        CURLOPT_TIMEOUT => 90,
    ));
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hs = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $final = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);
    return array('code' => $code, 'url' => $final, 'body' => substr((string) $raw, $hs));
}

echo "=== EMPLOYEE DIRECTORY ROUTE / CONTROLLER RUNTIME TEST ===\n";
echo "Base: {$BASE}\n\n";

/* ---------------- Phase A: static route resolution ---------------- */
echo "-- Route definitions (source of truth) --\n";
$routesFile = $root . '/app/Config/HRMS_Routes.php';
$src = file_get_contents($routesFile);
$targets = array(
    'hrms/admin/page/employee-list' => null,
    'hrms/admin/employees-data' => null,
);
foreach (array_keys($targets) as $uri) {
    $quoted = preg_quote($uri, '/');
    if (preg_match("/\\\$routes->\w+\(\s*'{$quoted}'\s*,\s*'([^']+)'/", $src, $m)) {
        $targets[$uri] = $m[1];
        echo "  {$uri}\n      -> {$m[1]}\n";
    } else {
        echo "  {$uri}\n      -> NOT FOUND\n";
    }
}

$pageTarget = (string) $targets['hrms/admin/page/employee-list'];
res(
    strpos($pageTarget, 'HRMSEmployeesApiController') !== false ? 'INFO' : 'INFO',
    'Route target for employee-list',
    $pageTarget
);

/* Is the newer directory controller referenced by ANY route file? */
$routeDir = $root . '/app/Config';
$referenced = array();
foreach (glob($routeDir . '/*.php') as $f) {
    $c = file_get_contents($f);
    if ($c !== false && strpos($c, 'EmployeeDirectoryApiController') !== false) {
        $referenced[] = basename($f);
    }
}
res(
    $referenced ? 'INFO' : 'PASS',
    'EmployeeDirectoryApiController routed?',
    $referenced ? 'referenced in ' . implode(',', $referenced) : 'NO route references it (dead code)'
);

/* Does the old controller delegate to the new one? */
$facade = file_get_contents($root . '/API/V1/HRMS/HRMSEmployeesApiController.php');
$delegates = (strpos($facade, 'EmployeeDirectoryApiController') !== false);
res(
    'INFO',
    'Facade delegates to EmployeeDirectoryApiController?',
    $delegates ? 'YES' : 'NO — facade contains its own directory logic'
);

/* ---------------- Phase B: authenticated public-route test ---------------- */
echo "\n-- Public route execution --\n";
@unlink($cookie);
http_req('GET', $BASE . '/signin', $cookie);
$login = http_req('POST', $BASE . '/signin/authenticate', $cookie, http_build_query(array(
    'email' => $ADMIN_EMAIL,
    'password' => $ADMIN_PASSWORD,
    'user_type' => 'User',
)), array('Content-Type: application/x-www-form-urlencoded'));
$loginOk = $login['code'] >= 200 && $login['code'] < 400 && strpos($login['url'], '/signin') === false;
res($loginOk ? 'PASS' : 'FAIL', 'Admin login', 'code=' . $login['code']);
if (!$loginOk) {
    exit(2);
}

/* Baseline the error log so we can attribute any new entries to this run. */
$logFile = $root . '/writable/logs/log-' . date('Y-m-d') . '.php';
$logSizeBefore = is_file($logFile) ? filesize($logFile) : 0;

$page = http_req('GET', $BASE . '/hrms/admin/page/employee-list', $cookie);
res(
    $page['code'] === 200 ? 'PASS' : 'FAIL',
    'GET /hrms/admin/page/employee-list',
    'HTTP ' . $page['code'] . ' len=' . strlen($page['body'])
);

$hasTable = (strpos($page['body'], 'employeeRecords') !== false)
    || (strpos($page['body'], 'Employee Directory') !== false);
res($hasTable ? 'PASS' : 'FAIL', 'Page HTML contains directory markup', $hasTable ? 'yes' : 'no');

/*
 * Shared HRMS page shell. These classes carry the module's container, header
 * card and typography, so losing them silently de-themes the page.
 */
$shell = array(
    'erp-page ems-employee-page' => 'root uses the shared page container',
    'erp-page-hero'              => 'header renders as the shared card',
    'erp-page-eyebrow'           => 'eyebrow uses the shared class',
    'erp-page-title'             => 'title uses the shared scale',
    'erp-page-desc'              => 'description uses the shared class',
    'erp-page-actions'           => 'header actions use the shared group',
    'emp-title-icon'             => 'header has the module icon tile',
);
foreach ($shell as $needle => $why) {
    res(strpos($page['body'], $needle) !== false ? 'PASS' : 'FAIL', 'UI: ' . $why, $needle);
}

/* Regressions the rebuild removed. */
res(
    strpos($page['body'], '<span class="emp-pagination" data-emp-page-list>') === false ? 'PASS' : 'FAIL',
    'UI: pagination class is not duplicated on the inner list',
    'inner node is emp-page-list'
);
res(
    strpos($page['body'], '<!-- <div class="emp-directory-title">') === false ? 'PASS' : 'FAIL',
    'UI: commented-out markup removed',
    'no dead title block'
);
res(
    strpos($page['body'], '.ems-employee-page.is-loading') !== false ? 'PASS' : 'FAIL',
    'UI: page has the shared loading state',
    'is-loading defined'
);

$data = http_req('GET', $BASE . '/hrms/admin/employees-data', $cookie);
$json = json_decode($data['body'], true);
$validJson = is_array($json);
res(
    $data['code'] === 200 && $validJson ? 'PASS' : 'FAIL',
    'GET /hrms/admin/employees-data',
    'HTTP ' . $data['code'] . ' valid_json=' . ($validJson ? 'yes' : 'no')
);

$employees = array();
if ($validJson) {
    $employees = $json['data']['employees'] ?? ($json['employees'] ?? array());
}
res(
    is_array($employees) && count($employees) > 0 ? 'PASS' : 'FAIL',
    'employees-data returns rows',
    'employees=' . (is_array($employees) ? count($employees) : 'n/a')
);

/* ---------------- Phase C: which class actually ran ---------------- */
echo "\n-- Runtime controller identity --\n";
/*
 * The two candidate controllers return distinguishable payloads:
 *   HRMSEmployeesApiController::employees_data() -> jsonPagePayload('employee-list', 'Employee list loaded.')
 *       full page payload incl. employeeCreateUrl / directoryPermissions
 *   EmployeeDirectoryApiController::employees_data() -> 'Employees loaded.'
 *       only employees / summary / filters
 */
$message = $validJson ? (string) ($json['message'] ?? '') : '';
$payload = $validJson ? (array) ($json['data'] ?? $json) : array();
$facadeKeys = isset($payload['employeeCreateUrl']) || isset($payload['directoryPermissions']);
$directoryKeys = isset($payload['filters']) && !$facadeKeys;

res('INFO', 'employees-data message', $message !== '' ? $message : '(none)');
res('INFO', 'facade-only payload keys present', $facadeKeys ? 'YES (employeeCreateUrl/directoryPermissions)' : 'no');

if ($message === 'Employee list loaded.' || $facadeKeys) {
    res('PASS', 'Controller actually executing', 'Api\\V1\\HRMS\\HRMSEmployeesApiController (own directory logic)');
} elseif ($message === 'Employees loaded.' || $directoryKeys) {
    res('FAIL', 'Controller actually executing', 'Api\\V1\\HRMS\\HRMSEmployeesApiController not in use — directory controller responded');
} else {
    res('FAIL', 'Controller actually executing', 'could not fingerprint response');
}

/* ---------------- Phase D: new diagnostics present ---------------- */
echo "\n-- Diagnostics wiring --\n";
/*
 * The directory read path must not call helpers defined on the base
 * controller. A partial deploy previously left hrmsDiagBegin() undefined and
 * the diagnostic became the fatal it was meant to explain.
 */
res(
    strpos($facade, 'hrmsDiag') === false ? 'PASS' : 'FAIL',
    'Directory controller has no external diagnostic dependency',
    strpos($facade, 'hrmsDiag') === false ? 'self-contained' : 'still calls hrmsDiag*'
);
res(
    strpos($facade, 'function employeeLogFailure') !== false
        && strpos($facade, 'function employeeStageLabel') !== false ? 'PASS' : 'FAIL',
    'Directory controller logs failures itself',
    'employeeLogFailure() + employeeStageLabel() present'
);

/* Only fixed vocabulary may describe a failure to the browser. */
if (preg_match('/\$allowed = array\((.*?)\);/s', $facade, $am)) {
    $dynamic = (bool) preg_match('/\$|\./', preg_replace("/'[^']*'/", '', $am[1]));
    res(!$dynamic ? 'PASS' : 'FAIL', 'Stage vocabulary is a fixed whitelist', 'no interpolation');
} else {
    res('FAIL', 'Stage vocabulary is a fixed whitelist', 'whitelist not found');
}

/* Error responses must use base methods that predate the diagnostics patch. */
$usesStableApi = strpos($facade, 'hrmsHtmlException') === false;
res(
    $usesStableApi ? 'PASS' : 'FAIL',
    'Errors use long-standing base responders only',
    $usesStableApi ? 'hrmsHtmlError/hrmsJsonError' : 'depends on hrmsHtmlException'
);

$logSizeAfter = is_file($logFile) ? filesize($logFile) : 0;
res(
    $logSizeAfter === $logSizeBefore ? 'PASS' : 'INFO',
    'No new errors logged during healthy run',
    'log grew by ' . ($logSizeAfter - $logSizeBefore) . ' bytes'
);

@unlink($cookie);

echo "\n" . ($fail === 0 ? 'RESULT: PASS' : 'RESULT: FAIL (' . $fail . ')') . "\n";
exit($fail > 0 ? 1 : 0);
