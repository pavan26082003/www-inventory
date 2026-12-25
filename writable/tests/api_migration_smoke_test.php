<?php
/**
 * API migration smoke test: autoload, routes, HTTP checks.
 * Run: php writable/tests/api_migration_smoke_test.php
 */
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
require FCPATH . 'system/Test/bootstrap.php';

$pass = 0;
$fail = 0;

function check(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo "[PASS] {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    } else {
        $fail++;
        echo "[FAIL] {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

echo "API migration smoke test\n";
echo str_repeat('=', 50) . "\n";

$apiRoot = ROOTPATH . 'API';
check('API autoload path exists', is_dir($apiRoot), $apiRoot);

$classes = array(
    'Api\\V1\\HRMS\\HRMSEmployeesApiController',
    'Api\\V1\\HRMS\\HRMSTalentApiController',
    'Api\\V1\\HRMS\\HRMSPublicTalentApiController',
    'Api\\V1\\HRMS\\HRMSAttendanceApiController',
    'Api\\V1\\Inventory\\InventoryApiController',
    'Api\\V1\\Procurement\\IncomingController',
);

foreach ($classes as $class) {
    check('Autoload ' . $class, class_exists($class));
}

$routeFile = FCPATH . 'app/Config/HRMS_Routes.php';
$routeContent = is_file($routeFile) ? file_get_contents($routeFile) : '';
$needles = array(
    'hrms/admin/talent/candidates',
    'hrms/admin/employees/verify-efactor',
    'hrms/admin/talent/public-forms/convert-candidate',
    'hrms/admin/talent/onboarding/convert-employee',
    'api/v1/hrms/employees/list',
);

foreach ($needles as $needle) {
    check('Route registered: ' . $needle, strpos($routeContent, $needle) !== false);
}

function httpProbe(string $url, string $method = 'GET', array $headers = array(), string $body = ''): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_POSTFIELDS => $body,
    ));
    $raw = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    $headerSize = 0;
    if (is_string($raw) && ($pos = strpos($raw, "\r\n\r\n")) !== false) {
        $headerSize = $pos + 4;
    }
    $respBody = is_string($raw) ? substr($raw, $headerSize) : '';
    return array('status' => $status, 'body' => $respBody, 'error' => $err);
}

$base = 'http://localhost/index.php';
$probes = array(
    array('GET employees list alias', $base . '/api/v1/hrms/employees/list'),
    array('GET talent candidates', $base . '/hrms/admin/talent/candidates'),
    array('POST verify-efactor', $base . '/hrms/admin/employees/verify-efactor', 'POST', array('Content-Type: application/json', 'X-Requested-With: XMLHttpRequest'), '{}'),
    array('POST convert-candidate', $base . '/hrms/admin/talent/public-forms/convert-candidate', 'POST', array('Content-Type: application/json', 'X-Requested-With: XMLHttpRequest'), '{}'),
);

foreach ($probes as $probe) {
  $label = $probe[0];
  $url = $probe[1];
  $method = $probe[2] ?? 'GET';
  $headers = $probe[3] ?? array('X-Requested-With: XMLHttpRequest');
  $body = $probe[4] ?? '';
  $res = httpProbe($url, $method, $headers, $body);
  $json = json_decode((string) $res['body'], true);
  $not404 = $res['status'] !== 404;
  $isJson = is_array($json) || (strpos((string) $res['body'], '{') === 0);
  check($label . ' not 404', $not404, 'HTTP ' . $res['status'] . ($res['error'] ? ' curl:' . $res['error'] : ''));
  check($label . ' JSON response', $isJson, substr(trim((string) $res['body']), 0, 120));
}

$blocked = httpProbe('http://localhost/API/V1/HRMS/HRMSTalentApiController.php');
check('Direct API PHP access blocked', in_array($blocked['status'], array(403, 404, 500), true), 'HTTP ' . $blocked['status']);

echo str_repeat('-', 50) . "\n";
echo "Result: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
