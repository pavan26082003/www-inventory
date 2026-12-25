<?php
/**
 * Finance API migration smoke test.
 * Run: php writable/tests/finance_api_migration_smoke_test.php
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

echo "Finance API migration smoke test\n";
echo str_repeat('=', 50) . "\n";

check('Autoload uses API singular', strpos(file_get_contents(FCPATH . 'app/Config/Autoload.php'), "ROOTPATH . 'API'") !== false);
check('Autoload does not use APIs plural', strpos(file_get_contents(FCPATH . 'app/Config/Autoload.php'), "ROOTPATH . 'APIs'") === false);

$classes = array(
    'Api\\V1\\finance\\FinanceHealthApiController',
    'Api\\V1\\finance\\FinancePostingApiController',
    'Api\\V1\\finance\\EmsPayrollBridgeApiController',
);

foreach ($classes as $class) {
    check('Autoload ' . $class, class_exists($class));
}

$routeFile = file_get_contents(FCPATH . 'app/Config/FinanceRoutes.php');
check('FinanceRoutes namespace Api\\V1\\finance', strpos($routeFile, "'namespace' => 'Api\\V1\\finance'") !== false);
check('FinanceRoutes has health route', strpos($routeFile, "'health', 'FinanceHealthApiController::index'") !== false);
check('FinanceRoutes has no APIs\\V1', strpos($routeFile, 'APIs\\V1') === false);

function httpProbe(string $url): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_TIMEOUT => 20,
    ));
    $raw = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $body = is_string($raw) ? substr($raw, strpos($raw, "\r\n\r\n") + 4) : '';
    return array('status' => $status, 'body' => $body);
}

$health = httpProbe('http://localhost/index.php/api/v1/finance/health');
$not404 = $health['status'] !== 404;
$notClassMissing = stripos((string) $health['body'], 'Class') === false || stripos((string) $health['body'], 'not found') === false;
$json = json_decode((string) $health['body'], true);
check('GET /api/v1/finance/health not 404', $not404, 'HTTP ' . $health['status']);
check('GET /api/v1/finance/health JSON', is_array($json), substr(trim((string) $health['body']), 0, 160));

$blocked = httpProbe('http://localhost/API/V1/finance/FinanceHealthApiController.php');
check('Direct Finance PHP blocked', in_array($blocked['status'], array(403, 404, 500), true), 'HTTP ' . $blocked['status']);

echo str_repeat('-', 50) . "\n";
echo "Result: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
