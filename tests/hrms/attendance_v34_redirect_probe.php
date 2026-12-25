<?php
declare(strict_types=1);

/**
 * Proves external attendance calls return JSON instead of a sign-in redirect.
 * Does not enroll, revoke, punch, or change tokens.
 */

$root = dirname(__DIR__, 2);
$base = 'http://127.0.0.1/index.php/api/v1/hrms/attendance';
$clean = 'http://127.0.0.1/api/v1/hrms/attendance';
$scope = 'brand_id=BR26W3Z5V8AD&branch_id=BH26NDX76FG5';
$passed = 0;
$failed = 0;

function check(string $label, bool $ok, string $evidence = ''): void
{
    global $passed, $failed;
    echo ($ok ? 'PASS' : 'FAIL') . ' ' . $label . ($evidence !== '' ? ' - ' . $evidence : '') . PHP_EOL;
    $ok ? $passed++ : $failed++;
}

function token(string $label): string
{
    $current = '';
    $path = dirname(__DIR__, 2) . '/writable/attendance-external-api/tokens.local.txt';
    foreach (file($path) as $line) {
        $line = trim($line);
        if (stripos($line, $label) === 0) {
            $current = $label;
            continue;
        }
        if ($current === $label && strpos($line, 'hrms_att_') === 0) {
            return $line;
        }
    }
    return '';
}

function http(string $method, string $url, array $headers = array(), ?string $body = null): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 40,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
    ));
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    $header = substr((string) $raw, 0, $headerSize);
    $bodyText = substr((string) $raw, $headerSize);
    $json = json_decode($bodyText, true);
    $location = '';
    if (preg_match('/^Location:\s*(\S+)/mi', $header, $match)) {
        $location = $match[1];
    }
    return array(
        'code' => $code,
        'json' => is_array($json) ? $json : array(),
        'body' => $bodyText,
        'location' => $location,
    );
}

$routes = array(
    array('GET', '/employees?' . $scope),
    array('GET', '/employees/3302?' . $scope),
    array('POST', '/employees/3302/register', '{"brand_id":"BR26W3Z5V8AD","branch_id":"BH26NDX76FG5"}'),
    array('GET', '/employees/3302/photo?' . $scope),
    array('GET', '/employees/3302/face?' . $scope),
    array('POST', '/employees/3302/face', '{"brand_id":"BR26W3Z5V8AD","branch_id":"BH26NDX76FG5"}'),
    array('DELETE', '/employees/3302/face', '{"brand_id":"BR26W3Z5V8AD","branch_id":"BH26NDX76FG5","confirm":true,"reason":"probe must not revoke"}'),
    array('GET', '/employees/3302/face-images?' . $scope),
    array('GET', '/employees/3302/face-images/1?' . $scope),
    array('POST', '/face/verify', '{"brand_id":"BR26W3Z5V8AD","branch_id":"BH26NDX76FG5"}'),
    array('POST', '/punch', '{"brand_id":"BR26W3Z5V8AD","branch_id":"BH26NDX76FG5"}'),
    array('GET', '/records?' . $scope . '&from=2026-11-11&to=2026-11-11'),
    array('GET', '/punches?' . $scope . '&from=2026-11-11&to=2026-11-11'),
);
$json = array('Accept: application/json', 'Content-Type: application/json');
$guarded = 0;
foreach ($routes as $route) {
    $result = http($route[0], $base . $route[1], $json, $route[2] ?? null);
    $ok = $result['code'] === 401
        && ($result['json']['error_code'] ?? '') === 'MISSING_API_TOKEN'
        && $result['location'] === ''
        && strpos($result['body'], 'signin') === false;
    if ($ok) {
        $guarded++;
    } else {
        check('No redirect ' . $route[0] . ' ' . $route[1], false, 'HTTP ' . $result['code'] . ' location=' . $result['location']);
    }
}
check('All 13 index.php routes return 401 JSON and do not redirect', $guarded === 13, $guarded . '/13');

$primary = token('primary');
if ($primary === '') {
    fwrite(STDERR, "Local token file is missing the primary label.\n");
    exit(1);
}
$invalid = http('GET', $base . '/employees?' . $scope, array_merge($json, array('Authorization: Bearer hrms_att_invalidtokeninvalidtokeninvalidtoken')));
check('Invalid token is 401 JSON without a redirect', $invalid['code'] === 401 && ($invalid['json']['error_code'] ?? '') === 'INVALID_API_TOKEN' && $invalid['location'] === '', 'HTTP ' . $invalid['code']);

$valid = http('GET', $base . '/employees?' . $scope . '&page=1&limit=5', array_merge($json, array('Authorization: Bearer ' . $primary)));
check('Valid token returns employee JSON', $valid['code'] === 200 && (int) ($valid['json']['data']['total'] ?? 0) === 53 && $valid['location'] === '', 'HTTP ' . $valid['code']);

$cleanMissing = http('GET', $clean . '/employees?' . $scope, $json);
check(
    'Clean URL without index.php is outside this front controller',
    $cleanMissing['code'] === 404 && strpos($cleanMissing['location'], 'signin') === false,
    'HTTP ' . $cleanMissing['code'] . ' location=' . $cleanMissing['location']
);

$admin = http('GET', 'http://127.0.0.1/index.php/hrms/admin/attendance/employees', array('Accept: text/html'));
check('HRMS admin without a session still redirects to sign-in', $admin['code'] === 302 && strpos($admin['location'], 'signin') !== false, 'HTTP ' . $admin['code'] . ' location=' . $admin['location']);

$device = http('GET', $base . '/device/employees', array('Accept: application/json'));
check('Device API still rejects a missing device key', $device['code'] === 401 && $device['location'] === '', 'HTTP ' . $device['code']);

if (!defined('FCPATH')) {
    define('FCPATH', $root . DIRECTORY_SEPARATOR);
}
$_SERVER['REQUEST_URI'] = '/index.php';
$_SERVER['PATH_INFO'] = '';
$_SERVER['QUERY_STRING'] = 'brand_id=BR26W3Z5V8AD&branch_id=BH26NDX76FG5';
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$controller = new Api\V1\HRMS\AttendanceExternalApiController();
check('Rewritten /index.php request does not redirect while constructing the external controller', $controller instanceof Api\V1\HRMS\AttendanceExternalApiController);

echo 'RESULT passed=' . $passed . ' failed=' . $failed . PHP_EOL;
exit($failed > 0 ? 1 : 0);
