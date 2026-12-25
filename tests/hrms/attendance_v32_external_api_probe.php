<?php
declare(strict_types=1);

/**
 * Local HTTP probe for Attendance V3.2 Bearer APIs.
 * Does not enroll a face and does not record a punch.
 * Does not print the API token or a biometric descriptor.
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
use Config\HRMS_Database;

$brand = 'BR26W3Z5V8AD';
$branch = 'BH26NDX76FG5';
$base = 'http://127.0.0.1/index.php';
$passed = 0;
$failed = 0;
$notes = array();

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
    $err = curl_error($ch);
    curl_close($ch);
    $json = json_decode((string) $raw, true);
    return array(
        'code' => $code,
        'json' => is_array($json) ? $json : array(),
        'raw' => (string) $raw,
        'error' => $err,
    );
}

function check(string $label, bool $ok, string $evidence = ''): void
{
    global $passed, $failed;
    echo ($ok ? 'PASS' : 'FAIL') . ' ' . $label . ($evidence !== '' ? ' - ' . $evidence : '') . PHP_EOL;
    $ok ? $passed++ : $failed++;
}

function tokens(): array
{
    $path = WRITEPATH . 'attendance-external-api/tokens.local.txt';
    $found = array();
    $current = '';
    foreach (file($path) as $line) {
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

function bearer(string $token): array
{
    return array(
        'Accept: application/json',
        'Content-Type: application/json',
        'Authorization: Bearer ' . $token,
    );
}

$secrets = tokens();
if (empty($secrets['primary']) || empty($secrets['read_only'])) {
    fwrite(STDERR, "Local token file is missing expected labels.\n");
    exit(1);
}

$att = Attendance_Database::ci();
$hrms = HRMS_Database::ci();
$eventsBefore = (int) ($att->query('SELECT COUNT(*) AS c FROM attendance_events')->getRowArray()['c'] ?? 0);
$usersBefore = (int) ($att->query('SELECT COUNT(*) AS c FROM users WHERE hrms_employee_id = 3222')->getRowArray()['c'] ?? 0);
$enrollBefore = (int) ($att->query("SELECT id FROM face_enrollments WHERE user_id = 2 AND status = 'active' ORDER BY id DESC LIMIT 1")->getRowArray()['id'] ?? 0);
$dailyBefore = (int) ($hrms->query("SELECT COUNT(*) AS c FROM hrms_daily_attendance WHERE user_id = 3302 AND attendance_date = '2026-11-11'")->getRowArray()['c'] ?? 0);

$primary = bearer($secrets['primary']);
$readOnly = bearer($secrets['read_only']);

$missing = http('GET', $base . '/api/v1/hrms/attendance/employees?limit=5');
check('Missing token is 401 JSON', $missing['code'] === 401 && ($missing['json']['error_code'] ?? '') === 'MISSING_API_TOKEN' && ($missing['json']['success'] ?? true) === false && strpos($missing['raw'], '<html') === false, 'HTTP ' . $missing['code'] . ' ' . ($missing['json']['error_code'] ?? 'not-json'));

$invalid = http('GET', $base . '/api/v1/hrms/attendance/employees', array('Authorization: Bearer hrms_att_not_a_real_token_000000000000000000000000'));
check('Invalid token is 401 JSON', $invalid['code'] === 401 && ($invalid['json']['error_code'] ?? '') === 'INVALID_API_TOKEN' && strpos($invalid['raw'], 'hrms_att_not_a_real') === false, 'HTTP ' . $invalid['code'] . ' ' . ($invalid['json']['error_code'] ?? ''));

$malformed = http('GET', $base . '/api/v1/hrms/attendance/employees', array('Authorization: Token abc'));
check('Malformed scheme is 401 JSON', $malformed['code'] === 401 && ($malformed['json']['error_code'] ?? '') === 'MALFORMED_API_TOKEN', 'HTTP ' . $malformed['code'] . ' ' . ($malformed['json']['error_code'] ?? ''));

$list = http('GET', $base . '/api/v1/hrms/attendance/employees?limit=100', $primary);
$ids = array();
$leaked = false;
foreach ((array) ($list['json']['data']['employees'] ?? array()) as $row) {
    $ids[] = (int) ($row['hrms_employee_id'] ?? 0);
    $encoded = json_encode($row);
    if (is_string($encoded) && (strpos($encoded, 'descriptor') !== false || strpos($encoded, 'protected_url') !== false || strpos($encoded, 'data:image') !== false)) {
        $leaked = true;
    }
}
check(
    'Valid token lists only the configured branch',
    $list['code'] === 200
        && ($list['json']['success'] ?? false) === true
        && ($list['json']['data']['brand_id'] ?? '') === $brand
        && ($list['json']['data']['branch_id'] ?? '') === $branch
        && in_array(3222, $ids, true)
        && in_array(3302, $ids, true)
        && !$leaked,
    'HTTP ' . $list['code'] . ' total=' . (int) ($list['json']['data']['total'] ?? 0)
);

$foreign = http('GET', $base . '/api/v1/hrms/attendance/employees?brand_id=BRWRONG00001&branch_id=' . $branch, $primary);
check('Client brand override is rejected', $foreign['code'] === 403 && ($foreign['json']['error_code'] ?? '') === 'OUT_OF_SCOPE', 'HTTP ' . $foreign['code'] . ' ' . ($foreign['json']['error_code'] ?? ''));

$one = http('GET', $base . '/api/v1/hrms/attendance/employees/3302', $primary);
check(
    'Single employee lookup',
    $one['code'] === 200
        && (int) ($one['json']['data']['hrms_employee_id'] ?? 0) === 3302
        && ($one['json']['data']['branch_id'] ?? '') === $branch
        && !empty($one['json']['data']['face_enrolled'])
        && strpos(json_encode($one['json']['data']), 'descriptor') === false,
    'HTTP ' . $one['code'] . ' enrolled=' . (int) !empty($one['json']['data']['face_enrolled'])
);

$missingEmployee = http('GET', $base . '/api/v1/hrms/attendance/employees/999999001', $primary);
check('Unknown employee is 404 JSON', $missingEmployee['code'] === 404 && ($missingEmployee['json']['error_code'] ?? '') === 'EMPLOYEE_NOT_IN_SCOPE', 'HTTP ' . $missingEmployee['code']);

$reg1 = http('POST', $base . '/api/v1/hrms/attendance/employees/3222/register', $primary, '{}');
$reg2 = http('POST', $base . '/api/v1/hrms/attendance/employees/3222/register', $primary, '{}');
$usersAfterRegister = (int) ($att->query('SELECT COUNT(*) AS c FROM users WHERE hrms_employee_id = 3222')->getRowArray()['c'] ?? 0);
check(
    'Register is idempotent for 3222',
    $reg1['code'] === 200 && $reg2['code'] === 200 && !empty($reg1['json']['data']['registered']) && $usersAfterRegister === $usersBefore && $usersAfterRegister === 1,
    'HTTP ' . $reg1['code'] . '/' . $reg2['code'] . ' users=' . $usersAfterRegister
);

$denied = http('POST', $base . '/api/v1/hrms/attendance/punch', $readOnly, '{}');
check('Read-only token cannot punch', $denied['code'] === 403 && ($denied['json']['error_code'] ?? '') === 'PERMISSION_DENIED', 'HTTP ' . $denied['code'] . ' ' . ($denied['json']['error_code'] ?? ''));

$pathBody = json_encode(array(
    'consent_confirmed' => true,
    'replace' => false,
    'samples' => array(
        array('descriptor' => array_fill(0, 128, 0.1), 'image' => 'C:\\Users\\ADMIN\\face.jpg'),
        array('descriptor' => array_fill(0, 128, 0.2), 'image' => 'data:image/jpeg;base64,/9j/4AAQ'),
        array('descriptor' => array_fill(0, 128, 0.3), 'image' => 'data:image/jpeg;base64,/9j/4AAQ'),
    ),
));
$path = http('POST', $base . '/api/v1/hrms/attendance/employees/3302/face', $primary, $pathBody);
check('Windows image path is rejected', $path['code'] === 422 && ($path['json']['error_code'] ?? '') === 'VALIDATION_FAILED' && stripos((string) ($path['json']['message'] ?? ''), 'path') !== false, 'HTTP ' . $path['code'] . ' ' . ($path['json']['message'] ?? ''));

$samples = array();
for ($i = 1; $i <= 3; $i++) {
    $vector = array();
    for ($n = 0; $n < 128; $n++) {
        $vector[] = round(($i * 0.01) + ($n * 0.0001), 6);
    }
    $samples[] = array('descriptor' => $vector, 'image' => 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAAAQABAAD/2w==');
}
$keep = http('POST', $base . '/api/v1/hrms/attendance/employees/3302/face', $primary, json_encode(array(
    'consent_confirmed' => true,
    'replace' => false,
    'samples' => $samples,
)));
$enrollAfter = (int) ($att->query("SELECT id FROM face_enrollments WHERE user_id = 2 AND status = 'active' ORDER BY id DESC LIMIT 1")->getRowArray()['id'] ?? 0);
check('Existing enrollment is not replaced', $keep['code'] === 409 && ($keep['json']['error_code'] ?? '') === 'ENROLLMENT_EXISTS' && $enrollAfter === $enrollBefore && $enrollBefore > 0, 'HTTP ' . $keep['code'] . ' enrollment=' . $enrollAfter);

$repeat = $samples;
$repeat[1]['descriptor'] = $repeat[0]['descriptor'];
$repeated = http('POST', $base . '/api/v1/hrms/attendance/employees/3302/face', $primary, json_encode(array(
    'consent_confirmed' => true,
    'replace' => false,
    'samples' => $repeat,
)));
check('Repeated descriptor is rejected', $repeated['code'] === 422 && stripos((string) ($repeated['json']['message'] ?? ''), 'independent') !== false, 'HTTP ' . $repeated['code']);

$template = $att->query(
    "SELECT ft.descriptor_encrypted, ft.user_id
       FROM face_templates ft
       JOIN users u ON u.id = ft.user_id
      WHERE u.hrms_employee_id = 3302 AND u.brand_id = ? AND ft.brand_id = ?
      ORDER BY ft.id DESC LIMIT 1",
    array($brand, $brand)
)->getRowArray();
$descriptor = null;
if ($template) {
    $decoded = json_decode((new AttendanceFaceCrypto())->decrypt((string) $template['descriptor_encrypted'], $brand, (int) $template['user_id']), true);
    if (is_array($decoded) && isset($decoded['descriptor']) && is_array($decoded['descriptor'])) {
        $descriptor = $decoded['descriptor'];
    } elseif (is_array($decoded) && count($decoded) === 128) {
        $descriptor = array_values($decoded);
    }
}
if (!is_array($descriptor)) {
    check('Face verification of stored 3302 template', false, 'descriptor unavailable');
} else {
    $verify = http('POST', $base . '/api/v1/hrms/attendance/face/verify', $primary, json_encode(array(
        'consent_confirmed' => true,
        'descriptor' => $descriptor,
    )));
    unset($descriptor);
    check(
        'Face verification of stored 3302 template',
        $verify['code'] === 200
            && !empty($verify['json']['data']['matched'])
            && (int) ($verify['json']['data']['hrms_employee_id'] ?? 0) === 3302
            && ($verify['json']['data']['punch_recorded'] ?? true) === false
            && ($verify['json']['data']['limitations']['liveness_claimed'] ?? true) === false,
        'HTTP ' . $verify['code'] . ' status=' . ($verify['json']['data']['status'] ?? '')
    );
}

$clientIdentity = http('POST', $base . '/api/v1/hrms/attendance/punch', $primary, json_encode(array(
    'consent_confirmed' => true,
    'punch_type' => 'check_in',
    'client_event_id' => 'probe-no-write-0001',
    'hrms_employee_id' => 3302,
    'descriptor' => array_fill(0, 128, 0.2),
)));
check('Punch rejects a client employee id', $clientIdentity['code'] === 422 && ($clientIdentity['json']['error_code'] ?? '') === 'CLIENT_IDENTITY_REJECTED', 'HTTP ' . $clientIdentity['code']);

$unmatched = http('POST', $base . '/api/v1/hrms/attendance/punch', $primary, json_encode(array(
    'consent_confirmed' => true,
    'punch_type' => 'check_in',
    'client_event_id' => 'probe-no-write-0002',
    'descriptor' => array_fill(0, 128, 0.2),
)));
check('Unmatched punch does not save attendance', in_array($unmatched['code'], array(422, 503), true) && ($unmatched['json']['success'] ?? true) === false, 'HTTP ' . $unmatched['code'] . ' ' . ($unmatched['json']['error_code'] ?? ''));

$records = http('GET', $base . '/api/v1/hrms/attendance/records?from=2026-11-11&to=2026-11-11&employee_id=3302', $primary);
$recordIds = array();
foreach ((array) ($records['json']['data']['records'] ?? array()) as $row) {
    $recordIds[] = (int) ($row['hrms_employee_id'] ?? 0);
}
check(
    'Daily records stay inside the authorized employee',
    $records['code'] === 200
        && ($records['json']['data']['record_type'] ?? '') === 'daily_summary'
        && $recordIds
        && count(array_unique($recordIds)) === 1
        && $recordIds[0] === 3302
        && array_key_exists('check_in_at', $records['json']['data']['records'][0]),
    'HTTP ' . $records['code'] . ' rows=' . count($recordIds)
);

$wide = http('GET', $base . '/api/v1/hrms/attendance/records?from=2026-10-01&to=2026-11-11', $primary);
check('Date range over 31 days is rejected', $wide['code'] === 422 && ($wide['json']['error_code'] ?? '') === 'DATE_RANGE_TOO_LARGE', 'HTTP ' . $wide['code']);

$admin = http('GET', $base . '/hrms/admin/attendance/employees', array('Accept: application/json', 'X-Requested-With: XMLHttpRequest'));
check('Admin directory still requires a session', $admin['code'] === 401 && stripos($admin['raw'], 'Bearer') === false, 'HTTP ' . $admin['code']);

$device = http('GET', $base . '/api/v1/hrms/attendance/device/employees', array('Accept: application/json'));
check('Device API still rejects a missing device key', $device['code'] === 401, 'HTTP ' . $device['code'] . ' ' . ($device['json']['error_code'] ?? ($device['json']['message'] ?? '')));

$clean = http('GET', 'http://127.0.0.1/api/v1/hrms/attendance/employees?limit=1', $primary);
if ($clean['code'] === 200 && ($clean['json']['success'] ?? false) === true) {
    check('Clean URL without index.php', true, 'HTTP 200');
} else {
    echo 'UNTESTED Clean URL without index.php - local Apache returned HTTP ' . $clean['code'] . '. This DocumentRoot serves many applications, so a catch-all rewrite to index.php was not added.' . PHP_EOL;
    $notes[] = 'Production clean URLs depend on the existing efactor.tech rewrite. index.php copies REDIRECT_HTTP_AUTHORIZATION, and root .htaccess sets HTTP_AUTHORIZATION when Authorization is present. That header path was tested through /index.php/.';
}

$eventsAfter = (int) ($att->query('SELECT COUNT(*) AS c FROM attendance_events')->getRowArray()['c'] ?? 0);
$dailyAfter = (int) ($hrms->query("SELECT COUNT(*) AS c FROM hrms_daily_attendance WHERE user_id = 3302 AND attendance_date = '2026-11-11'")->getRowArray()['c'] ?? 0);
check('Probe did not add punches or daily rows', $eventsAfter === $eventsBefore && $dailyAfter === $dailyBefore, 'events ' . $eventsBefore . '->' . $eventsAfter . ' daily ' . $dailyBefore . '->' . $dailyAfter);

echo 'RESULT passed=' . $passed . ' failed=' . $failed . PHP_EOL;
foreach ($notes as $note) {
    echo 'NOTE ' . $note . PHP_EOL;
}
exit($failed > 0 ? 1 : 0);
