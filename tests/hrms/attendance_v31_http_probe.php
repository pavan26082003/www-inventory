<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) {
    define('FCPATH', $root . DIRECTORY_SEPARATOR);
}
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Services\HRMS\Attendance\AttendanceDeviceAuthService;
use App\Services\HRMS\Attendance\AttendanceFaceCrypto;
use Config\Attendance_Database;

$brand = 'BR26W3Z5V8AD';
$branch = 'BH26NDX76FG5';
$base = 'http://127.0.0.1/index.php';
$passed = 0;
$failed = 0;

function http(string $method, string $url, array $headers = array(), ?string $body = null): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 30,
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

function check(string $label, bool $ok, string $evidence = ''): void
{
    global $passed, $failed;
    echo ($ok ? 'PASS' : 'FAIL') . ' ' . $label . ($evidence !== '' ? ' - ' . $evidence : '') . PHP_EOL;
    $ok ? $passed++ : $failed++;
}

$db = Attendance_Database::ci();
$eventsBefore = (int) ($db->query('SELECT COUNT(*) AS c FROM attendance_events')->getRowArray()['c'] ?? 0);
$dailyBefore = (int) ($db->query("SELECT COUNT(*) AS c FROM hrms_db.hrms_daily_attendance WHERE user_id = 3302 AND attendance_date = '2026-11-11'")->getRowArray()['c'] ?? 0);

$auth = new AttendanceDeviceAuthService();
$uid = 'v31-http-' . bin2hex(random_bytes(4));
$provisioned = $auth->provision($brand, $branch, 1, array(
    'device_uid' => $uid,
    'device_name' => 'V31 HTTP Probe',
    'device_type' => 'face_kiosk',
));
$secret = (string) $provisioned['device_key'];
$deviceRowId = (int) $provisioned['id'];

$headers = function (string $nonce) use ($uid, $secret): array {
    return array(
        'Accept: application/json',
        'Content-Type: application/json',
        'X-Requested-With: XMLHttpRequest',
        'X-Attendance-Device-Id: ' . $uid,
        'X-Attendance-Device-Key: ' . $secret,
        'X-Attendance-Nonce: ' . $nonce,
        'X-Attendance-Timestamp: ' . time(),
    );
};

$list = http('GET', $base . '/api/v1/hrms/attendance/device/employees?brand_id=BRWRONG00001&branch_id=BHWRONG00001&limit=100', $headers('n' . bin2hex(random_bytes(8))));
$ids = array();
foreach ((array) ($list['json']['data']['employees'] ?? array()) as $row) {
    $ids[] = (int) ($row['hrms_employee_id'] ?? 0);
}
check('HTTP device employees ignores client brand/branch and stays in device scope', $list['code'] === 200 && ($list['json']['data']['brand_id'] ?? '') === $brand && ($list['json']['data']['branch_id'] ?? '') === $branch && in_array(3222, $ids, true) && in_array(3302, $ids, true), 'HTTP ' . $list['code'] . ' total=' . (int) ($list['json']['data']['total'] ?? 0));

$search = http('GET', $base . '/api/v1/hrms/attendance/device/employees?search=' . rawurlencode('kiran') . '&face_enrolled=1', $headers('n' . bin2hex(random_bytes(8))));
$searchIds = array();
foreach ((array) ($search['json']['data']['employees'] ?? array()) as $row) {
    $searchIds[] = (int) ($row['hrms_employee_id'] ?? 0);
}
check('HTTP search + face_enrolled returns 3302 without templates', $search['code'] === 200 && $searchIds === array(3302) || (in_array(3302, $searchIds, true) && strpos($search['raw'], 'descriptor_encrypted') === false), 'HTTP ' . $search['code']);

$bad = http('GET', $base . '/api/v1/hrms/attendance/device/employees', array(
    'Accept: application/json',
    'X-Attendance-Device-Id: ' . $uid,
    'X-Attendance-Device-Key: att_dev_not_the_real_key_000000',
    'X-Attendance-Nonce: n' . bin2hex(random_bytes(8)),
    'X-Attendance-Timestamp: ' . time(),
));
check('HTTP invalid credential', $bad['code'] === 401, 'HTTP ' . $bad['code']);

$nonce = 'n' . bin2hex(random_bytes(8));
$first = http('GET', $base . '/api/v1/hrms/attendance/device/punches?from=2026-11-11&to=2026-11-11&employee_id=3302&device_id=hrms-face-attendance', $headers($nonce));
$second = http('GET', $base . '/api/v1/hrms/attendance/device/punches?from=2026-11-11&to=2026-11-11&employee_id=3302&device_id=hrms-face-attendance', $headers($nonce));
check('HTTP punch history read for 3302 on 2026-11-11', $first['code'] === 200, 'HTTP ' . $first['code'] . ' total=' . (int) ($first['json']['data']['total'] ?? 0));
check('HTTP replay nonce', $second['code'] === 401 && stripos((string) ($second['json']['message'] ?? ''), 'replay') !== false, 'HTTP ' . $second['code'] . ' ' . (string) ($second['json']['message'] ?? ''));

$tpl = $db->query(
    "SELECT ft.descriptor_encrypted, ft.user_id FROM face_templates ft JOIN users u ON u.id = ft.user_id WHERE u.hrms_employee_id = 3302 AND ft.is_active = 1 LIMIT 1"
)->getRowArray();
$descriptor = json_decode((new AttendanceFaceCrypto())->decrypt((string) $tpl['descriptor_encrypted'], $brand, (int) $tpl['user_id']), true);
$verify = http('POST', $base . '/api/v1/hrms/attendance/device/verify', $headers('n' . bin2hex(random_bytes(8))), json_encode(array(
    'consent_confirmed' => true,
    'descriptor' => $descriptor,
    'capture' => array('source' => 'enrolled_template_probe', 'liveness' => false),
)));
check('HTTP verify enrolled template matches 3302 (not a live camera capture)', $verify['code'] === 200 && (int) ($verify['json']['data']['hrms_employee_id'] ?? 0) === 3302 && ($verify['json']['data']['limitations']['liveness_claimed'] ?? true) === false, 'HTTP ' . $verify['code'] . ' distance=' . (string) ($verify['json']['data']['face_distance'] ?? ''));

$clientPick = http('POST', $base . '/api/v1/hrms/attendance/device/punch', $headers('n' . bin2hex(random_bytes(8))), json_encode(array(
    'consent_confirmed' => true,
    'punch_type' => 'check_in',
    'client_event_id' => 'v31http' . bin2hex(random_bytes(4)),
    'hrms_employee_id' => 3302,
    'descriptor' => $descriptor,
)));
check('HTTP punch rejects client-selected employee id', $clientPick['code'] === 422, 'HTTP ' . $clientPick['code']);

$auth->revoke($brand, $deviceRowId, 1, 'V31 HTTP probe cleanup');
$afterRevoke = http('GET', $base . '/api/v1/hrms/attendance/device/employees', $headers('n' . bin2hex(random_bytes(8))));
check('HTTP revoked device', $afterRevoke['code'] === 401, 'HTTP ' . $afterRevoke['code']);

$photo = http('GET', $base . '/hrms/admin/attendance/employees/3302/face-image/1', array(
    'Accept: image/jpeg',
    'X-Requested-With: XMLHttpRequest',
));
check('Protected enrollment JPEG requires session', $photo['code'] === 401, 'HTTP ' . $photo['code']);
$public = http('GET', 'http://127.0.0.1/files/attendance/Face_Recognition/BR26W3Z5V8AD/BH26NDX76FG5/3302/enroll/6/s3.jpg');
check('Direct Face_Recognition URL denied', $public['code'] === 403, 'HTTP ' . $public['code']);

$eventsAfter = (int) ($db->query('SELECT COUNT(*) AS c FROM attendance_events')->getRowArray()['c'] ?? 0);
$dailyAfter = (int) ($db->query("SELECT COUNT(*) AS c FROM hrms_db.hrms_daily_attendance WHERE user_id = 3302 AND attendance_date = '2026-11-11'")->getRowArray()['c'] ?? 0);
check('November 11 punch and daily rows unchanged', $eventsBefore === $eventsAfter && $dailyBefore === $dailyAfter, "events {$eventsBefore}->{$eventsAfter} daily {$dailyBefore}->{$dailyAfter}");

echo PHP_EOL . "Passed: {$passed}  Failed: {$failed}" . PHP_EOL;
exit($failed > 0 ? 1 : 0);
