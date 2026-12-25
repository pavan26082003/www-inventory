<?php
declare(strict_types=1);

/**
 * Confirms every external Attendance route rejects missing and invalid tokens
 * with JSON before any scope or business work. Does not enroll, revoke, or punch.
 */

$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) {
    define('FCPATH', $root . DIRECTORY_SEPARATOR);
}
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

$base = 'http://127.0.0.1/index.php/api/v1/hrms/attendance';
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
    foreach (file(WRITEPATH . 'attendance-external-api/tokens.local.txt') as $line) {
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
    return array(
        'code' => $code,
        'json' => is_array($json) ? $json : array(),
        'body' => $bodyText,
        'html' => stripos($header, 'text/html') !== false || strpos($bodyText, '<html') !== false,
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
    $body = $route[2] ?? null;
    $result = http($route[0], $base . $route[1], $json, $body);
    $ok = $result['code'] === 401
        && ($result['json']['error_code'] ?? '') === 'MISSING_API_TOKEN'
        && !$result['html'];
    if ($ok) {
        $guarded++;
    } else {
        check('Unauthenticated ' . $route[0] . ' ' . $route[1], false, 'HTTP ' . $result['code'] . ' ' . substr($result['body'], 0, 180));
    }
}
check('All 13 external routes reject a missing token with JSON', $guarded === 13, $guarded . '/13');

$invalid = http('GET', $base . '/employees?' . $scope, array_merge($json, array('Authorization: Bearer hrms_att_invalidtokeninvalidtokeninvalidtoken')));
check('Invalid token is 401 JSON', $invalid['code'] === 401 && ($invalid['json']['error_code'] ?? '') === 'INVALID_API_TOKEN' && !$invalid['html'], 'HTTP ' . $invalid['code']);

$primary = token('primary');
$readOnly = token('read_only');
if ($primary === '' || $readOnly === '') {
    fwrite(STDERR, "Local token file is missing expected labels.\n");
    exit(1);
}
$valid = http('GET', $base . '/employees?' . $scope . '&page=1&limit=5', array_merge($json, array('Authorization: Bearer ' . $primary)));
check('Primary token returns employees', $valid['code'] === 200 && (int) ($valid['json']['data']['total'] ?? 0) === 53, 'HTTP ' . $valid['code'] . ' total=' . (int) ($valid['json']['data']['total'] ?? 0));

$missingScope = http('GET', $base . '/employees?page=1&limit=5', array_merge($json, array('Authorization: Bearer ' . $primary)));
check('Missing scope is 422 JSON', $missingScope['code'] === 422 && ($missingScope['json']['error_code'] ?? '') === 'SCOPE_REQUIRED', 'HTTP ' . $missingScope['code']);

$denied = http('GET', $base . '/employees?brand_id=BRUNKNOWN0001&branch_id=BHUNKNOWN0001', array_merge($json, array('Authorization: Bearer ' . $primary)));
check('Another company needs no grant and returns no foreign employees', $denied['code'] === 200 && (int) ($denied['json']['data']['total'] ?? -1) === 0 && strpos($denied['body'], '3302') === false, 'HTTP ' . $denied['code']);

$readImage = http('GET', $base . '/employees/3302/face-images/1?' . $scope, array('Accept: image/jpeg', 'Authorization: Bearer ' . $readOnly));
check('Read-only token cannot download a face image', $readImage['code'] === 403 && ($readImage['json']['error_code'] ?? '') === 'PERMISSION_DENIED', 'HTTP ' . $readImage['code']);

$image = http('GET', $base . '/employees/3302/face-images/1?' . $scope, array('Accept: image/jpeg', 'Authorization: Bearer ' . $primary));
check('Primary token can retrieve an authorized face image', $image['code'] === 200 && strncmp($image['body'], "\xFF\xD8", 2) === 0, 'HTTP ' . $image['code']);

$admin = http('GET', 'http://127.0.0.1/index.php/hrms/admin/attendance/employees', array('Accept: application/json', 'X-Requested-With: XMLHttpRequest'));
$device = http('GET', $base . '/device/employees', array('Accept: application/json'));
check('Admin and device routes keep their own authentication', $admin['code'] === 401 && $device['code'] === 401, 'admin ' . $admin['code'] . ' device ' . $device['code']);

echo 'RESULT passed=' . $passed . ' failed=' . $failed . PHP_EOL;
exit($failed > 0 ? 1 : 0);
