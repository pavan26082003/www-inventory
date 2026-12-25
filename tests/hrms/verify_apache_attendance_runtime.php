<?php
/**
 * Verify Attendance API local fallback under Apache web runtime.
 *
 * Usage: php tests/hrms/verify_apache_attendance_runtime.php
 */
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\HRMSAttendanceModel;
use App\Services\HRMS\Attendance\AttendanceApiClient;
use App\Services\HRMS\Attendance\AttendanceApiRuntime;
use Config\HRMS_Database;

$mockBase = 'http://127.0.0.1:8765';
$probeBase = 'http://localhost/tests/hrms/apache_attendance_runtime_probe.php';
$testDate = '2026-08-28';
$factorUserId = 1002;
$branchId = 1;
$brandId = 1;
$results = array();

function apache_demo_http($method, $url, $body = null)
{
    $headers = "Accept: application/json\r\n";
    if ($body !== null) {
        $headers .= "Content-Type: application/json\r\n";
    }
    $opts = array(
        'http' => array(
            'method' => strtoupper($method),
            'header' => $headers,
            'timeout' => 30,
            'ignore_errors' => true,
        ),
    );
    if ($body !== null) {
        $opts['http']['content'] = is_string($body) ? $body : json_encode($body);
    }
    $raw = @file_get_contents($url, false, stream_context_create($opts));
    $status = 0;
    if (isset($http_response_header)) {
        foreach ($http_response_header as $h) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $h, $m)) {
                $status = (int) $m[1];
                break;
            }
        }
    }
    $json = json_decode((string) $raw, true);
    return array('status' => $status, 'json' => $json, 'raw' => (string) $raw);
}

function apache_demo_pass(array &$results, $name, $ok, $detail = '')
{
    $results[$name] = $ok ? 'PASS' : 'FAIL';
    echo ($ok ? '[PASS]' : '[FAIL]') . ' ' . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
}

echo '=== Apache Attendance Runtime Verification ===' . PHP_EOL;
echo 'CLI SAPI: ' . php_sapi_name() . PHP_EOL;

// --- Production safety FIRST (before ENVIRONMENT is defined as development) ---
unset($_ENV['ATTENDANCE_API_BASE_URL'], $_SERVER['ATTENDANCE_API_BASE_URL']);
putenv('ATTENDANCE_API_BASE_URL');
unset($_ENV['CI_ENVIRONMENT'], $_SERVER['CI_ENVIRONMENT']);
putenv('CI_ENVIRONMENT');
$_SERVER['HTTP_HOST'] = 'hrms.example.com';
$_SERVER['SERVER_NAME'] = 'hrms.example.com';
$strictProd = AttendanceApiRuntime::isStrictProductionRuntime();
$prodResolved = AttendanceApiRuntime::resolveBaseUrl();
apache_demo_pass(
    $results,
    'Strict production (non-localhost) requires explicit URL',
    $strictProd && ($prodResolved['base_url'] ?? '') === '' && ($prodResolved['source'] ?? '') === 'none',
    'strict=' . ($strictProd ? 'yes' : 'no') . ' env=' . AttendanceApiRuntime::resolveEnvironmentName()
);

// --- CLI explicit development baseline ---
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SERVER_NAME'] = 'localhost';
if (!defined('ENVIRONMENT')) {
    define('ENVIRONMENT', 'development');
}
$cliClient = new AttendanceApiClient();
apache_demo_pass(
    $results,
    'CLI development resolves local fallback',
    $cliClient->isConfigured() && $cliClient->isUsingLocalDevFallback(),
    AttendanceApiRuntime::diagnostics()['resolved_base_url'] ?? ''
);

// --- Mock server + Harish payload for today ---
$payload = array(
    'mode' => 'ok',
    'force_http' => 0,
    'invalid_json' => false,
    'events' => array(
        array(
            'event_id' => 400101,
            'event_uid' => 'POSTMAN-HARISH-20260828-IN',
            'factor_user_id' => $factorUserId,
            'factor_brand_id' => '1',
            'factor_branch_id' => $branchId,
            'device_uid' => 'POSTMAN-TEST-DEVICE',
            'device_user_code' => 'EMP002',
            'event_at' => $testDate . 'T09:04:00+05:30',
            'event_type' => 'check_in',
            'verification_method' => 'fingerprint',
        ),
        array(
            'event_id' => 400102,
            'event_uid' => 'POSTMAN-HARISH-20260828-OUT',
            'factor_user_id' => $factorUserId,
            'factor_brand_id' => '1',
            'factor_branch_id' => $branchId,
            'device_uid' => 'POSTMAN-TEST-DEVICE',
            'device_user_code' => 'EMP002',
            'event_at' => $testDate . 'T15:55:00+05:30',
            'event_type' => 'check_out',
            'verification_method' => 'fingerprint',
        ),
    ),
);

$reset = apache_demo_http('POST', $mockBase . '/__mock/reset');
apache_demo_pass($results, 'Mock reset', ($reset['status'] ?? 0) === 200, $reset['json']['message'] ?? '');

$cfg = apache_demo_http('POST', $mockBase . '/__mock/configure', $payload);
apache_demo_pass($results, 'Mock configure Harish ' . $testDate, ($cfg['status'] ?? 0) === 200, $cfg['json']['message'] ?? '');

$events = apache_demo_http(
    'GET',
    $mockBase . '/api/v1/attendance/events?brand_id=1&branch_id=1&date=' . $testDate . '&factor_user_id=' . $factorUserId . '&limit=500'
);
$eventCount = count($events['json']['data']['events'] ?? array());
apache_demo_pass($results, 'Mock GET events', ($events['status'] ?? 0) === 200 && $eventCount === 2, 'count=' . $eventCount);

// --- Actual Apache HTTP probe (AMPPS docroot) ---
$probe = apache_demo_http('GET', $probeBase);
$probeData = $probe['json']['data'] ?? array();
$probeClient = $probeData['client'] ?? array();
$probeRuntime = $probeData['runtime'] ?? array();
$probeOk = ($probe['status'] ?? 0) === 200
    && ($probeClient['resolved_base_url'] ?? '') === $mockBase
    && !empty($probeClient['using_local_dev_fallback'])
    && ($probeData['php_sapi'] ?? '') !== 'cli';
apache_demo_pass(
    $results,
    'Apache HTTP probe resolves 127.0.0.1:8765',
    $probeOk,
    'sapi=' . ($probeData['php_sapi'] ?? '?')
        . ' env=' . ($probeRuntime['environment'] ?? '?')
        . ' url=' . ($probeClient['resolved_base_url'] ?? '?')
);

$probeHealthOk = !empty($probeData['health']['success']);
apache_demo_pass($results, 'Apache probe health via mock', $probeHealthOk, 'http=' . ($probeData['health']['http_status'] ?? 0));

// --- Full Apache demo path (model sync under Apache SAPI) ---
$probeDemo = apache_demo_http(
    'GET',
    $probeBase . '?demo=1&date=' . rawurlencode($testDate) . '&branch_id=' . $branchId . '&factor_user_id=' . $factorUserId
);
$demo = $probeDemo['json']['data']['demo'] ?? array();
$harishRow = $demo['daily_data_harish'] ?? null;
$checkIn = (string) ($harishRow['check_in_display'] ?? '');
$checkOut = (string) ($harishRow['check_out_display'] ?? '');
apache_demo_pass(
    $results,
    'Apache demo external-sync',
    !empty($demo['external_sync']['success']),
    $demo['external_sync']['message'] ?? ''
);
apache_demo_pass(
    $results,
    'Apache demo daily-data Harish 09:04 / 03:55 PM',
    $harishRow !== null
        && stripos($checkIn, '09:04') !== false
        && (stripos($checkOut, '03:55') !== false || stripos($checkOut, '15:55') !== false),
    $checkIn . ' / ' . $checkOut
);

$acks = apache_demo_http('GET', $mockBase . '/__mock/acks');
$ackCount = is_array($acks['json']['data'] ?? null) ? count($acks['json']['data']) : 0;
apache_demo_pass($results, 'Mock acks captured', $ackCount >= 1, 'ack_batches=' . $ackCount);

// Idempotency via second Apache demo sync
$probeDemo2 = apache_demo_http(
    'GET',
    $probeBase . '?demo=1&date=' . rawurlencode($testDate) . '&branch_id=' . $branchId . '&factor_user_id=' . $factorUserId
);
$demo2 = $probeDemo2['json']['data']['demo'] ?? array();
$imported2 = (int) ($demo2['external_sync']['data']['imported_count'] ?? -1);
apache_demo_pass($results, 'Apache demo idempotency (2nd sync)', $imported2 === 0, 'imported=' . $imported2);

// CLI model path sanity (same DB, proves data landed)
$db = HRMS_Database::connect();
$user = $db->query(
    "SELECT id FROM hrms_users WHERE brand_id={$brandId} AND factor_user_id={$factorUserId} AND status='active' LIMIT 1"
)->fetch_assoc();
$uid = (int) ($user['id'] ?? 0);
$res = $db->query(
    "SELECT COUNT(*) c FROM hrms_attendance_punches WHERE brand_id={$brandId} AND user_id={$uid} AND external_punch_id IN ('attendance_device_db_POSTMAN-HARISH-20260828-IN','attendance_device_db_POSTMAN-HARISH-20260828-OUT')"
);
$punchCount = (int) ($res->fetch_assoc()['c'] ?? 0);
apache_demo_pass($results, 'DB punches after Apache demo', $punchCount === 2, 'count=' . $punchCount);

$fail = 0;
foreach ($results as $v) {
    if ($v === 'FAIL') {
        $fail++;
    }
}
echo PHP_EOL . 'SUMMARY: ' . (count($results) - $fail) . ' PASS / ' . $fail . ' FAIL' . PHP_EOL;
exit($fail > 0 ? 1 : 0);
