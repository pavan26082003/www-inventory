<?php
declare(strict_types=1);

/**
 * Read-only HTTP probe for Attendance V3.3 external APIs.
 * Does not enroll, revoke, or punch.
 * Does not print the API token or image bytes.
 */

$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) {
    define('FCPATH', $root . DIRECTORY_SEPARATOR);
}
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Services\HRMS\Attendance\AttendanceFaceCrypto;
use Config\Attendance_Database;

$base = 'http://127.0.0.1/index.php';
$brand = 'BR26W3Z5V8AD';
$passed = 0;
$failed = 0;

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
    if (strpos($url, '/api/v1/hrms/attendance/') !== false && strpos($url, '/device/') === false && strpos($url, 'brand_id=') === false) {
        $url = $url . (strpos($url, '?') === false ? '?' : '&') . 'brand_id=BR26W3Z5V8AD&branch_id=BH26NDX76FG5';
        curl_setopt($ch, CURLOPT_URL, $url);
    }
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $type = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);
    $json = json_decode((string) $raw, true);
    return array('code' => $code, 'type' => $type, 'json' => is_array($json) ? $json : array(), 'raw' => (string) $raw);
}

function check(string $label, bool $ok, string $evidence = ''): void
{
    global $passed, $failed;
    echo ($ok ? 'PASS' : 'FAIL') . ' ' . $label . ($evidence !== '' ? ' - ' . $evidence : '') . PHP_EOL;
    $ok ? $passed++ : $failed++;
}

function tokens(): array
{
    $found = array();
    $current = '';
    foreach (file(WRITEPATH . 'attendance-external-api/tokens.local.txt') as $line) {
        $line = trim($line);
        if (stripos($line, 'primary') === 0) {
            $current = 'primary';
            continue;
        }
        if (stripos($line, 'read_only') === 0) {
            $current = 'read_only';
            continue;
        }
        if ($current !== '' && strpos($line, 'hrms_att_') === 0) {
            $found[$current] = $line;
            $current = '';
        }
    }
    return $found;
}

function authHeaders(string $token, string $accept): array
{
    return array('Accept: ' . $accept, 'Authorization: Bearer ' . $token);
}

$secrets = tokens();
if (empty($secrets['primary']) || empty($secrets['read_only'])) {
    fwrite(STDERR, "Local token file is missing expected labels.\n");
    exit(1);
}
$primary = $secrets['primary'];
$readOnly = $secrets['read_only'];
$jsonPrimary = authHeaders($primary, 'application/json');
$jpegPrimary = authHeaders($primary, 'image/jpeg');
$jsonRead = authHeaders($readOnly, 'application/json');

$att = Attendance_Database::ci();
$eventsBefore = (int) ($att->query('SELECT COUNT(*) AS c FROM attendance_events')->getRowArray()['c'] ?? 0);
$enrollBefore = (int) ($att->query("SELECT id FROM face_enrollments WHERE user_id = 2 AND status = 'active' ORDER BY id DESC LIMIT 1")->getRowArray()['id'] ?? 0);

$missing = http('GET', $base . '/api/v1/hrms/attendance/employees/3302/face-images');
check('Missing token on face images is 401 JSON', $missing['code'] === 401 && ($missing['json']['error_code'] ?? '') === 'MISSING_API_TOKEN' && strpos($missing['raw'], '<html') === false, 'HTTP ' . $missing['code']);

$invalid = http('GET', $base . '/api/v1/hrms/attendance/employees/3302/photo', array('Authorization: Bearer hrms_att_not_a_real_token_000000000000000000000000', 'Accept: image/jpeg'));
check('Invalid token on photo is 401 JSON', $invalid['code'] === 401 && ($invalid['json']['error_code'] ?? '') === 'INVALID_API_TOKEN', 'HTTP ' . $invalid['code']);

$denied = http('GET', $base . '/api/v1/hrms/attendance/employees/3302/face-images/1', $jsonRead);
check('Read-only token cannot read face images', $denied['code'] === 403 && ($denied['json']['error_code'] ?? '') === 'PERMISSION_DENIED', 'HTTP ' . $denied['code']);

$revokeDenied = http('DELETE', $base . '/api/v1/hrms/attendance/employees/3302/face', $jsonRead, '{"confirm":true,"reason":"probe must not revoke"}');
check('Read-only token cannot revoke', $revokeDenied['code'] === 403 && ($revokeDenied['json']['error_code'] ?? '') === 'PERMISSION_DENIED', 'HTTP ' . $revokeDenied['code']);

$foreign = http('GET', $base . '/api/v1/hrms/attendance/employees/3302/face-images?brand_id=BRWRONG00001&branch_id=BH26NDX76FG5', $jsonPrimary);
check('Foreign brand on face images is outside the employee scope', $foreign['code'] === 404 && ($foreign['json']['error_code'] ?? '') === 'EMPLOYEE_NOT_IN_SCOPE', 'HTTP ' . $foreign['code']);

$face = http('GET', $base . '/api/v1/hrms/attendance/employees/3302/face', $jsonPrimary);
$faceRaw = json_encode($face['json']);
check(
    'Face status hides paths and descriptors',
    $face['code'] === 200
        && !empty($face['json']['data']['face_enrolled'])
        && (int) ($face['json']['data']['sample_count'] ?? 0) === 3
        && strpos((string) $faceRaw, 'relative_path') === false
        && strpos((string) $faceRaw, 'descriptor') === false
        && strpos((string) $faceRaw, 'protected_url') === false,
    'HTTP ' . $face['code'] . ' samples=' . (int) ($face['json']['data']['sample_count'] ?? 0)
);

$meta = http('GET', $base . '/api/v1/hrms/attendance/employees/3302/face-images', $jsonPrimary);
$samples = (array) ($meta['json']['data']['samples'] ?? array());
$indexes = array();
$leaked = false;
foreach ($samples as $sample) {
    $indexes[] = (int) ($sample['sample_index'] ?? 0);
    $encoded = json_encode($sample);
    if (is_string($encoded) && (strpos($encoded, 'relative_path') !== false || strpos($encoded, ':\\') !== false || strpos($encoded, 'protected_url') !== false)) {
        $leaked = true;
    }
}
sort($indexes);
check('Face image metadata lists the one published sample', $meta['code'] === 200 && $indexes === array(1) && (int) ($samples[0]['width'] ?? 0) === 1280 && (int) ($samples[0]['height'] ?? 0) === 720 && !$leaked, 'HTTP ' . $meta['code'] . ' indexes=' . implode(',', $indexes));

$jpegOk = true;
$jpegEvidence = array();
for ($i = 1; $i <= 3; $i++) {
    $image = http('GET', $base . '/api/v1/hrms/attendance/employees/3302/face-images/' . $i, $jpegPrimary);
    $magic = substr($image['raw'], 0, 3) === "\xFF\xD8\xFF";
    $store = true;
    $header = http('GET', $base . '/api/v1/hrms/attendance/employees/3302/face-images/' . $i, $jpegPrimary);
    if (strpos($image['raw'], '<html') !== false || !$magic || strpos($image['type'], 'image/jpeg') === false) {
        $jpegOk = false;
    }
    $jpegEvidence[] = $i . ':' . $image['code'] . '/' . strlen($image['raw']);
    unset($image, $header);
}
check('Employee 3302 samples are JPEG bytes', $jpegOk, implode(' ', $jpegEvidence));

$cache = http('GET', $base . '/api/v1/hrms/attendance/employees/3302/face-images/1', $jpegPrimary);
$cacheHeader = '';
$ch = curl_init($base . '/api/v1/hrms/attendance/employees/3302/face-images/1');
curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_HTTPHEADER => $jpegPrimary, CURLOPT_TIMEOUT => 30));
$rawHeaders = (string) curl_exec($ch);
curl_close($ch);
check('Face JPEG sends no-store', stripos($rawHeaders, 'Cache-Control: no-store') !== false && strpos($rawHeaders, '<html') === false, stripos($rawHeaders, 'no-store') !== false ? 'no-store' : 'missing');
unset($cache, $rawHeaders);

$badSample = http('GET', $base . '/api/v1/hrms/attendance/employees/3302/face-images/9', $jpegPrimary);
check('Sample index 9 is rejected', $badSample['code'] === 422 && ($badSample['json']['error_code'] ?? '') === 'VALIDATION_FAILED', 'HTTP ' . $badSample['code']);

$missingEmployee = http('GET', $base . '/api/v1/hrms/attendance/employees/999999001/photo', $jpegPrimary);
check('Unknown employee photo is JSON 404', $missingEmployee['code'] === 404 && ($missingEmployee['json']['error_code'] ?? '') === 'EMPLOYEE_NOT_IN_SCOPE' && strpos($missingEmployee['raw'], '<html') === false, 'HTTP ' . $missingEmployee['code']);

$photo = http('GET', $base . '/api/v1/hrms/attendance/employees/3302/photo', $jpegPrimary);
$photoOk = ($photo['code'] === 404 && ($photo['json']['error_code'] ?? '') === 'PHOTO_NOT_FOUND')
    || ($photo['code'] === 200 && strpos($photo['type'], 'image/') === 0 && strpos($photo['raw'], '<html') === false);
check('Profile photo is an image or a JSON 404', $photoOk, 'HTTP ' . $photo['code'] . ' ' . $photo['type']);

$punches = http('GET', $base . '/api/v1/hrms/attendance/punches?from=2026-11-11&to=2026-11-11&employee_id=3302', $jsonPrimary);
$punchIds = array();
foreach ((array) ($punches['json']['data']['punches'] ?? array()) as $row) {
    $punchIds[] = (int) ($row['hrms_employee_id'] ?? 0);
}
check(
    'Raw punches stay on the authorized employee',
    $punches['code'] === 200
        && ($punches['json']['data']['record_type'] ?? '') === 'punch_event'
        && ($punchIds === array() || (count(array_unique($punchIds)) === 1 && $punchIds[0] === 3302)),
    'HTTP ' . $punches['code'] . ' rows=' . count($punchIds)
);

$wide = http('GET', $base . '/api/v1/hrms/attendance/punches?from=2026-10-01&to=2026-11-11', $jsonPrimary);
check('Punch history range over 31 days is rejected', $wide['code'] === 422 && ($wide['json']['error_code'] ?? '') === 'DATE_RANGE_TOO_LARGE', 'HTTP ' . $wide['code']);

$pathBody = json_encode(array(
    'consent_confirmed' => true,
    'replace' => false,
    'samples' => array(
        array('descriptor' => array_fill(0, 128, 0.1), 'image' => 'C:\\Users\\ADMIN\\face.jpg'),
        array('descriptor' => array_fill(0, 128, 0.2), 'image' => 'data:image/jpeg;base64,/9j/4AAQ'),
        array('descriptor' => array_fill(0, 128, 0.3), 'image' => 'data:image/jpeg;base64,/9j/4AAQ'),
    ),
));
$path = http('POST', $base . '/api/v1/hrms/attendance/employees/3302/face', array_merge($jsonPrimary, array('Content-Type: application/json')), $pathBody);
check('Malformed enrollment image path is rejected', $path['code'] === 422 && ($path['json']['error_code'] ?? '') === 'VALIDATION_FAILED', 'HTTP ' . $path['code']);

$template = $att->query(
    "SELECT ft.descriptor_encrypted, ft.user_id FROM face_templates ft JOIN users u ON u.id = ft.user_id WHERE u.hrms_employee_id = 3302 AND ft.is_active = 1 ORDER BY ft.id DESC LIMIT 1"
)->getRowArray();
$descriptor = null;
if ($template) {
    $decoded = json_decode((new AttendanceFaceCrypto())->decrypt((string) $template['descriptor_encrypted'], $brand, (int) $template['user_id']), true);
    if (is_array($decoded) && count($decoded) === 128) {
        $descriptor = array_values($decoded);
    }
}
if (!is_array($descriptor)) {
    check('Stored-template verification', false, 'descriptor unavailable');
} else {
    $verify = http('POST', $base . '/api/v1/hrms/attendance/face/verify', array_merge($jsonPrimary, array('Content-Type: application/json')), json_encode(array(
        'consent_confirmed' => true,
        'descriptor' => $descriptor,
    )));
    unset($descriptor);
    check('Stored-template verification does not punch', $verify['code'] === 200 && !empty($verify['json']['data']['matched']) && ($verify['json']['data']['punch_recorded'] ?? true) === false, 'HTTP ' . $verify['code']);
}

$admin = http('GET', $base . '/hrms/admin/attendance/employees', array('Accept: application/json', 'X-Requested-With: XMLHttpRequest'));
check('Admin directory still requires a session', $admin['code'] === 401, 'HTTP ' . $admin['code']);
$device = http('GET', $base . '/api/v1/hrms/attendance/device/employees', array('Accept: application/json'));
check('Device API still rejects a missing device key', $device['code'] === 401, 'HTTP ' . $device['code']);

$eventsAfter = (int) ($att->query('SELECT COUNT(*) AS c FROM attendance_events')->getRowArray()['c'] ?? 0);
$enrollAfter = (int) ($att->query("SELECT id FROM face_enrollments WHERE user_id = 2 AND status = 'active' ORDER BY id DESC LIMIT 1")->getRowArray()['id'] ?? 0);
check('Probe did not change enrollment or punches', $eventsAfter === $eventsBefore && $enrollAfter === $enrollBefore && $enrollBefore > 0, 'events ' . $eventsBefore . '->' . $eventsAfter . ' enrollment ' . $enrollBefore . '->' . $enrollAfter);

echo 'RESULT passed=' . $passed . ' failed=' . $failed . PHP_EOL;
exit($failed > 0 ? 1 : 0);
