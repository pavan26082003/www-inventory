<?php
declare(strict_types=1);

/**
 * Authorization checks for dynamic brand/branch scope.
 * Does not read another company's employees, and does not enroll, revoke, or punch.
 */

$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) {
    define('FCPATH', $root . DIRECTORY_SEPARATOR);
}
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use Config\HRMS_Database;

$base = 'http://127.0.0.1/index.php/api/v1/hrms/attendance';
$brand = 'BR26W3Z5V8AD';
$branch = 'BH26NDX76FG5';
$fixtureBrand = 'BRV34TEST0001';
$fixtureBranch = 'BHV34TEST0001';
$passed = 0;
$failed = 0;
$db = HRMS_Database::ci();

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
    ));
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $json = json_decode((string) $raw, true);
    return array('code' => $code, 'json' => is_array($json) ? $json : array(), 'raw' => (string) $raw);
}

function auth(string $token): array
{
    return array('Accept: application/json', 'Content-Type: application/json', 'Authorization: Bearer ' . $token);
}

$primary = token('primary');
$readOnly = token('read_only');
if ($primary === '' || $readOnly === '') {
    fwrite(STDERR, "Local token file is missing expected labels.\n");
    exit(1);
}
$eventsBefore = (int) ($db->query('SELECT COUNT(*) AS c FROM attendance_db.attendance_events')->getRowArray()['c'] ?? 0);
$enrollBefore = (int) ($db->query("SELECT id FROM attendance_db.face_enrollments WHERE user_id = 2 AND status = 'active' ORDER BY id DESC LIMIT 1")->getRowArray()['id'] ?? 0);

$scoped = $base . '/employees?brand_id=' . $brand . '&branch_id=' . $branch . '&page=1&limit=50';
$list = http('GET', $scoped, auth($primary));
check('Authorized company returns its employee page', $list['code'] === 200 && (int) ($list['json']['data']['total'] ?? 0) === 53 && ($list['json']['data']['brand_id'] ?? '') === $brand, 'HTTP ' . $list['code'] . ' total=' . (int) ($list['json']['data']['total'] ?? 0));

$missing = http('GET', $base . '/employees?page=1&limit=10', auth($primary));
check('Missing brand and branch is rejected', $missing['code'] === 422 && ($missing['json']['error_code'] ?? '') === 'SCOPE_REQUIRED', 'HTTP ' . $missing['code']);

$bad = http('GET', $base . '/employees?brand_id=12&branch_id=BH26NDX76FG5', auth($primary));
check('Malformed brand is rejected', $bad['code'] === 422 && ($bad['json']['error_code'] ?? '') === 'SCOPE_INVALID', 'HTTP ' . $bad['code']);

$unknown = http('GET', $base . '/employees?brand_id=BRUNKNOWN0001&branch_id=BHUNKNOWN0001', auth($primary));
check('Another company needs no integration grant', $unknown['code'] === 200 && (int) ($unknown['json']['data']['total'] ?? -1) === 0 && ($unknown['json']['data']['brand_id'] ?? '') === 'BRUNKNOWN0001', 'HTTP ' . $unknown['code'] . ' total=' . (int) ($unknown['json']['data']['total'] ?? -1));

$mismatch = http('GET', $base . '/employees?brand_id=' . $brand . '&branch_id=BHUNKNOWN0001', auth($primary));
check('A different branch returns only that branch', $mismatch['code'] === 200 && (int) ($mismatch['json']['data']['total'] ?? -1) === 0 && ($mismatch['json']['data']['branch_id'] ?? '') === 'BHUNKNOWN0001', 'HTTP ' . $mismatch['code']);

$other = $db->query(
    "SELECT brand_id, branch_id FROM hrms_users WHERE brand_id <> ? AND brand_id <> '' AND branch_id <> '' LIMIT 1",
    array($brand)
)->getRowArray();
if ($other) {
    $foreign = http('GET', $base . '/employees?brand_id=' . rawurlencode((string) $other['brand_id']) . '&branch_id=' . rawurlencode((string) $other['branch_id']) . '&limit=5', auth($primary));
    $isolated = $foreign['code'] === 200;
    foreach ((array) ($foreign['json']['data']['employees'] ?? array()) as $row) {
        if (!is_array($row) || ($row['brand_id'] ?? '') !== $other['brand_id'] || ($row['branch_id'] ?? '') !== $other['branch_id'] || (int) ($row['hrms_employee_id'] ?? 0) === 3302) {
            $isolated = false;
        }
    }
    check('A second company returns only its own rows', $isolated, 'HTTP ' . $foreign['code']);
} else {
    echo "UNTESTED Real second company - hrms_users has no other brand/branch pair\n";
}

$fixture = http('GET', $base . '/employees?brand_id=' . $fixtureBrand . '&branch_id=' . $fixtureBranch . '&limit=10', auth($primary));
check('Same token can use a second empty company without a grant', $fixture['code'] === 200 && (int) ($fixture['json']['data']['total'] ?? -1) === 0 && ($fixture['json']['data']['brand_id'] ?? '') === $fixtureBrand, 'HTTP ' . $fixture['code'] . ' total=' . (int) ($fixture['json']['data']['total'] ?? -1));
try {

    $cross = http('GET', $base . '/employees/3302?brand_id=' . $fixtureBrand . '&branch_id=' . $fixtureBranch, auth($primary));
    check('Employee 3302 cannot be read through another granted company', $cross['code'] === 404 && ($cross['json']['error_code'] ?? '') === 'EMPLOYEE_NOT_IN_SCOPE', 'HTTP ' . $cross['code']);

    $enroll = http('POST', $base . '/employees/3302/face?brand_id=' . $fixtureBrand . '&branch_id=' . $fixtureBranch, auth($primary), '{}');
    check('Enrollment cannot target another company employee', $enroll['code'] === 404 && ($enroll['json']['error_code'] ?? '') === 'EMPLOYEE_NOT_IN_SCOPE', 'HTTP ' . $enroll['code']);

    $verify = http('POST', $base . '/face/verify?brand_id=' . $fixtureBrand . '&branch_id=' . $fixtureBranch, auth($primary), json_encode(array(
        'consent_confirmed' => true,
        'descriptor' => array_fill(0, 128, 0.2),
    )));
    check('Verification does not match outside the granted company', $verify['code'] !== 200 || empty($verify['json']['data']['matched']), 'HTTP ' . $verify['code'] . ' ' . ($verify['json']['error_code'] ?? ($verify['json']['data']['status'] ?? '')));

    $punch = http('POST', $base . '/punch?brand_id=' . $fixtureBrand . '&branch_id=' . $fixtureBranch, auth($primary), json_encode(array(
        'consent_confirmed' => true,
        'punch_type' => 'check_in',
        'client_event_id' => 'v34-probe-no-write',
        'descriptor' => array_fill(0, 128, 0.2),
    )));
    check('Punch does not write outside the granted company', in_array($punch['code'], array(422, 503), true) && ($punch['json']['success'] ?? true) === false, 'HTTP ' . $punch['code']);
} catch (\Throwable $e) {
    check('Second-company isolation checks completed', false, $e->getMessage());
}

$imageList = http('GET', $base . '/employees?employee_id=3302&brand_id=' . $brand . '&branch_id=' . $branch, auth($primary));
$imageUrl = (string) ($imageList['json']['data']['employees'][0]['face']['images'][0]['url'] ?? '');
check(
    'Face image URL carries the authorized scope',
    strpos($imageUrl, 'brand_id=' . $brand) !== false && strpos($imageUrl, 'branch_id=' . $branch) !== false && strpos($imageUrl, 'token') === false,
    $imageUrl !== '' ? 'url present' : 'missing url'
);
$jpeg = http('GET', $imageUrl, array('Accept: image/jpeg', 'Authorization: Bearer ' . $primary));
check('Scoped JPEG URL returns bytes', $jpeg['code'] === 200 && substr($jpeg['raw'], 0, 3) === "\xFF\xD8\xFF", 'HTTP ' . $jpeg['code']);
$jpegDenied = http('GET', preg_replace('/brand_id=[^&]+/', 'brand_id=BRUNKNOWN0001', $imageUrl), array('Accept: image/jpeg', 'Authorization: Bearer ' . $primary));
check('JPEG URL for another brand does not return the image', $jpegDenied['code'] === 404 && ($jpegDenied['json']['error_code'] ?? '') === 'EMPLOYEE_NOT_IN_SCOPE' && strpos($jpegDenied['raw'], '<html') === false && substr($jpegDenied['raw'], 0, 3) !== "\xFF\xD8\xFF", 'HTTP ' . $jpegDenied['code']);

$readPunch = http('POST', $base . '/punch?brand_id=' . $brand . '&branch_id=' . $branch, auth($readOnly), '{}');
check('Read-only token still cannot punch', $readPunch['code'] === 403 && ($readPunch['json']['error_code'] ?? '') === 'PERMISSION_DENIED', 'HTTP ' . $readPunch['code']);

$admin = http('GET', 'http://127.0.0.1/index.php/hrms/admin/attendance/employees', array('Accept: application/json', 'X-Requested-With: XMLHttpRequest'));
$device = http('GET', 'http://127.0.0.1/index.php/api/v1/hrms/attendance/device/employees', array('Accept: application/json'));
check('Admin and device routes keep their own authentication', $admin['code'] === 401 && $device['code'] === 401, 'admin ' . $admin['code'] . ' device ' . $device['code']);

$eventsAfter = (int) ($db->query('SELECT COUNT(*) AS c FROM attendance_db.attendance_events')->getRowArray()['c'] ?? 0);
$enrollAfter = (int) ($db->query("SELECT id FROM attendance_db.face_enrollments WHERE user_id = 2 AND status = 'active' ORDER BY id DESC LIMIT 1")->getRowArray()['id'] ?? 0);
check('Probe did not change punches or enrollment', $eventsAfter === $eventsBefore && $enrollAfter === $enrollBefore, 'events ' . $eventsBefore . '->' . $eventsAfter . ' enrollment ' . $enrollBefore . '->' . $enrollAfter);

echo 'RESULT passed=' . $passed . ' failed=' . $failed . PHP_EOL;
exit($failed > 0 ? 1 : 0);
