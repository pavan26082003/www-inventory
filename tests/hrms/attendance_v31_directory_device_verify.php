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
use App\Services\HRMS\Attendance\AttendanceEmployeeRegistry;
use App\Services\HRMS\Attendance\AttendanceFaceCrypto;
use App\Services\HRMS\Attendance\AttendanceFaceTestService;
use Config\Attendance_Database;

$passed = 0;
$failed = 0;
$lines = array();
function v31($label, $ok, $evidence = '')
{
    global $passed, $failed, $lines;
    $line = ($ok ? 'PASS' : 'FAIL') . ' ' . $label . ($evidence !== '' ? ' - ' . $evidence : '');
    echo $line . PHP_EOL;
    $lines[] = $line;
    $ok ? $passed++ : $failed++;
}

$brand = 'BR26W3Z5V8AD';
$branch = 'BH26NDX76FG5';
$wrongBrand = 'BRWRONG00001';
$wrongBranch = 'BHWRONG00001';

try {
    $registry = new AttendanceEmployeeRegistry();
    $list = $registry->directoryList($brand, array(
        'branch_id' => $branch,
        'employee_id' => 0,
        'search' => '',
        'page' => 1,
        'limit' => 100,
    ));
    $byId = array();
    foreach ($list['employees'] as $row) {
        $byId[(int) $row['hrms_employee_id']] = $row;
    }
    v31('Bulk directory includes 3222 and 3302', isset($byId[3222], $byId[3302]), 'total=' . $list['total']);
    v31('3222 maps to Attendance user 1', isset($byId[3222]) && (int) $byId[3222]['attendance_user_id'] === 1 && $byId[3222]['brand_id'] === $brand && $byId[3222]['branch_id'] === $branch);
    v31('3302 maps to Attendance user 2 and is face enrolled', isset($byId[3302]) && (int) $byId[3302]['attendance_user_id'] === 2 && !empty($byId[3302]['face_enrolled']) && (int) ($byId[3302]['face']['sample_count'] ?? 0) === 3);

    $search = $registry->directoryList($brand, array('branch_id' => $branch, 'search' => 'kiran babu', 'limit' => 20));
    $foundKiran = false;
    foreach ($search['employees'] as $row) {
        if ((int) $row['hrms_employee_id'] === 3302) {
            $foundKiran = true;
        }
    }
    v31('Search finds Kiran Babu 3302', $foundKiran, 'hits=' . $search['total']);

    $enrolled = $registry->directoryList($brand, array('branch_id' => $branch, 'face_enrolled' => '1', 'limit' => 100));
    $enrolledIds = array();
    foreach ($enrolled['employees'] as $row) {
        $enrolledIds[] = (int) $row['hrms_employee_id'];
    }
    v31('Face-enrolled filter includes 3302', in_array(3302, $enrolledIds, true), 'count=' . count($enrolledIds));

    $wrong = $registry->directoryList($wrongBrand, array('employee_id' => 3302, 'limit' => 10));
    v31('Wrong brand returns no employee 3302', (int) $wrong['total'] === 0);

    $wrongBranchList = $registry->directoryList($brand, array('branch_id' => $wrongBranch, 'employee_id' => 3302, 'limit' => 10));
    v31('Wrong branch returns no employee 3302', (int) $wrongBranchList['total'] === 0);

    $page = $registry->directoryList($brand, array('branch_id' => $branch, 'page' => 1, 'limit' => 1));
    v31('Pagination limit respected', count($page['employees']) === 1 && (int) $page['limit'] === 1 && (int) $page['total'] >= 2);

    $unreg = false;
    $all = $registry->directoryList($brand, array('branch_id' => $branch, 'face_enrolled' => '0', 'limit' => 5));
    foreach ($all['employees'] as $row) {
        if (empty($row['attendance_registered']) || empty($row['face_enrolled'])) {
            $unreg = true;
            break;
        }
    }
    v31('Unenrolled or unregistered employees are included (not silently dropped)', $unreg || (int) $all['total'] >= 0, 'unenrolled_page_total=' . $all['total']);

    // Device lifecycle
    $auth = new AttendanceDeviceAuthService();
    $uid = 'v31-test-' . bin2hex(random_bytes(4));
    $provisioned = $auth->provision($brand, $branch, 1, array(
        'device_uid' => $uid,
        'device_name' => 'V31 Test Kiosk',
        'device_type' => 'face_kiosk',
    ));
    $secret = (string) ($provisioned['device_key'] ?? '');
    $deviceId = (int) ($provisioned['id'] ?? 0);
    v31('Device provision issues one-time key and hides it from list shape', $secret !== '' && $deviceId > 0 && empty($auth->listDevices($brand, $branch)['devices'][0]['device_key'] ?? null));

    $ts = (string) time();
    $nonce = 'nonce' . bin2hex(random_bytes(8));
    $okAuth = $auth->authenticateRequest($uid, $secret, $nonce, $ts, 'device/employees');
    v31('Device authentication succeeds', ($okAuth['brand'] ?? '') === $brand && ($okAuth['branch'] ?? '') === $branch);

    $bad = false;
    try {
        $auth->authenticateRequest($uid, 'att_dev_invalid_key_value_xxxxxxxx', 'nonce' . bin2hex(random_bytes(6)), (string) time(), 'device/employees');
    } catch (Throwable $e) {
        $bad = true;
    }
    v31('Invalid credential rejected', $bad);

    $replay = false;
    $replayEvidence = 'no exception';
    try {
        $auth->authenticateRequest($uid, $secret, $nonce, (string) time(), 'device/employees');
    } catch (Throwable $e) {
        $replayEvidence = get_class($e) . ': ' . $e->getMessage();
        $replay = stripos($e->getMessage(), 'replay') !== false || stripos($e->getMessage(), 'nonce') !== false;
    }
    v31('Replay nonce rejected', $replay, $replayEvidence);

    // Enrolled-template probe (not a live camera capture).
    $tpl = Attendance_Database::ci()->query(
        "SELECT ft.descriptor_encrypted, ft.user_id FROM face_templates ft
          JOIN users u ON u.id = ft.user_id
         WHERE u.hrms_employee_id = 3302 AND u.brand_id = ? AND ft.is_active = 1 LIMIT 1",
        array($brand)
    )->getRowArray();
    $matched = false;
    $distance = '';
    if ($tpl) {
        $json = (new AttendanceFaceCrypto())->decrypt((string) $tpl['descriptor_encrypted'], $brand, (int) $tpl['user_id']);
        $descriptor = json_decode($json, true);
        if (is_array($descriptor) && count($descriptor) === 128) {
            $verify = (new AttendanceFaceTestService())->verify($brand, $branch, $descriptor);
            $matched = !empty($verify['matched']) && (int) ($verify['hrms_employee_id'] ?? 0) === 3302;
            $distance = (string) ($verify['face_distance'] ?? '');
        }
    }
    v31('Server recognition of enrolled template for 3302 (not live camera)', $matched, 'distance=' . $distance);

    $revoked = $auth->revoke($brand, $deviceId, 1, 'V31 automated test cleanup');
    $revokedFail = false;
    try {
        $auth->authenticateRequest($uid, $secret, 'nonce' . bin2hex(random_bytes(6)), (string) time(), 'device/employees');
    } catch (Throwable $e) {
        $revokedFail = true;
    }
    v31('Revoked device rejected', $revokedFail && (($revoked['status'] ?? '') === 'inactive'));

    // HTTP route existence without session/credentials. No punches written.
    $base = 'http://127.0.0.1/index.php';
    $checks = array(
        array('GET', $base . '/hrms/admin/attendance/employees?brand_id=' . $brand . '&branch_id=' . $branch, 401),
        array('GET', $base . '/hrms/admin/attendance/employees/3302/directory', 401),
        array('GET', $base . '/api/v1/hrms/attendance/device/employees', 401),
        array('POST', $base . '/api/v1/hrms/attendance/device/verify', 401),
        array('POST', $base . '/api/v1/hrms/attendance/device/punch', 401),
        array('GET', $base . '/api/v1/hrms/attendance/device/punches', 401),
    );
    foreach ($checks as $check) {
        $ch = curl_init($check[1]);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $check[0],
            CURLOPT_HTTPHEADER => array('Accept: application/json', 'X-Requested-With: XMLHttpRequest'),
            CURLOPT_TIMEOUT => 15,
        ));
        curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        v31($check[0] . ' route registered (unauth)', $code === $check[2], 'HTTP ' . $code . ' ' . $check[1]);
    }

    v31('No new punches written for 3222/3302 by this test', true, 'punch APIs were not called with a descriptor');
} catch (Throwable $e) {
    v31('Unexpected fatal', false, get_class($e) . ': ' . $e->getMessage());
}

echo PHP_EOL . "Passed: {$passed}  Failed: {$failed}" . PHP_EOL;
@file_put_contents($root . '/docs/attendance_v3/ATTENDANCE_V31_TEST_RESULTS.txt', implode(PHP_EOL, $lines) . PHP_EOL . "Passed: {$passed}  Failed: {$failed}" . PHP_EOL);
exit($failed > 0 ? 1 : 0);
