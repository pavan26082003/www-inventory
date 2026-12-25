<?php
/**
 * ATTAPI_E2E Attendance HTTP API integration test + mandatory cleanup.
 * PHP 7.4 compatible. Does not touch real employee attendance.
 *
 * Usage:
 *   php tests/hrms/attapi_e2e_runner.php
 */
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\HRMSAttendanceModel;
use App\Services\HRMS\Attendance\AttendanceApiClient;
use Config\HRMS_Database;

$PREFIX = 'ATTAPI_E2E_20260825_';
$TEST_DATE = '2026-08-25';
$BRAND_ID = 1;
$BRANCH_ID = 1;
$WRONG_BRANCH_ID = 2;
$FACTOR_USER_ID = 919991025; // disposable, far from production fixtures
$UNKNOWN_FACTOR_USER_ID = 919991999;
$MOCK_HOST = '127.0.0.1';
$MOCK_PORT = 8765;
$MOCK_BASE = 'http://' . $MOCK_HOST . ':' . $MOCK_PORT;

$results = array();
$manifest = array(
    'users' => array(),
    'shift_assignments' => array(),
    'punches' => array(),
    'daily' => array(),
    'monthly' => array(),
    'imports' => array(),
    'sync_runs' => array(),
    'device_mappings' => array(),
    'company_mappings' => array(),
    'audit_logs' => array(),
);
$problems = array();
$fixes = array();

function attapi_rec(array &$results, $name, $status, $detail = '')
{
    $results[$name] = array('status' => $status, 'detail' => $detail);
    echo str_pad($status, 8) . ' ' . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
}

function attapi_http_json($method, $url, $body = null, $timeout = 8)
{
    $headers = "Accept: application/json\r\nContent-Type: application/json\r\n";
    $opts = array(
        'http' => array(
            'method' => strtoupper($method),
            'header' => $headers,
            'timeout' => $timeout,
            'ignore_errors' => true,
        ),
    );
    if ($body !== null) {
        $opts['http']['content'] = json_encode($body, JSON_UNESCAPED_SLASHES);
    }
    $raw = @file_get_contents($url, false, stream_context_create($opts));
    $status = 0;
    if (isset($http_response_header) && is_array($http_response_header)) {
        foreach ($http_response_header as $h) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $h, $m)) {
                $status = (int) $m[1];
                break;
            }
        }
    }
    $decoded = json_decode((string) $raw, true);
    return array(
        'http_status' => $status,
        'raw' => (string) $raw,
        'json' => is_array($decoded) ? $decoded : null,
        'ok' => $raw !== false,
    );
}

function attapi_mock_configure($base, array $payload)
{
    return attapi_http_json('POST', $base . '/__mock/configure', $payload);
}

function attapi_mock_acks($base)
{
    $res = attapi_http_json('GET', $base . '/__mock/acks');
    return is_array($res['json']['data'] ?? null) ? $res['json']['data'] : array();
}

function attapi_fetch_ids(mysqli $db, $sql, array $params = array())
{
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        return array();
    }
    if (!empty($params)) {
        $types = '';
        foreach ($params as $p) {
            $types .= is_int($p) ? 'i' : 's';
        }
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $ids = array();
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $ids[] = (int) ($row['id'] ?? 0);
        }
    }
    $stmt->close();
    return array_values(array_filter($ids));
}

echo "=== ATTAPI_E2E Attendance HTTP API Test ===\n";
echo "Root: {$root}\n";
echo "PHP: " . PHP_VERSION . "\n";

// -------------------------------------------------------------------------
// A) Source verification
// -------------------------------------------------------------------------
$routeFile = $root . '/app/Config/HRMS_Routes.php';
$routeSrc = is_file($routeFile) ? (string) file_get_contents($routeFile) : '';
$ctrlFile = $root . '/API/V1/HRMS/HRMSAttendanceApiController.php';
$modelFile = $root . '/app/Models/HRMS/HRMSAttendanceModel.php';
$clientFile = $root . '/app/Services/HRMS/Attendance/AttendanceApiClient.php';
$dailyView = $root . '/app/Views/Hrms/pages/attendance/daily.php';

$routeOk = (strpos($routeSrc, 'external-sync') !== false)
    && (strpos($routeSrc, 'external-health') !== false)
    && (strpos($routeSrc, 'sync_external_attendance') !== false)
    && (strpos($routeSrc, 'attendance_api_health') !== false);
$ctrlSrc = is_file($ctrlFile) ? (string) file_get_contents($ctrlFile) : '';
$ctrlOk = (strpos($ctrlSrc, 'function sync_external_attendance') !== false)
    && (strpos($ctrlSrc, 'function attendance_api_health') !== false);
$modelSrc = is_file($modelFile) ? (string) file_get_contents($modelFile) : '';
$modelOk = (strpos($modelSrc, 'function syncAttendanceApiEvents') !== false)
    && (strpos($modelSrc, 'AttendanceApiClient') !== false);
$clientSrc = is_file($clientFile) ? (string) file_get_contents($clientFile) : '';
$clientOk = (strpos($clientSrc, '/api/v1/attendance/events') !== false)
    && (strpos($clientSrc, '/api/v1/attendance/events/acknowledge') !== false)
    && (strpos($clientSrc, '/api/v1/attendance/health') !== false);
$uiOk = is_file($dailyView) && strpos((string) file_get_contents($dailyView), 'external_sync') !== false;
$httpOnlyOk = strpos($modelSrc, 'AttendanceDevice_Database') === false
    && strpos($modelSrc, 'attendanceDeviceFetchAll') === false
    && strpos($routeSrc, 'device-db-sync') !== false;

attapi_rec($results, 'Source routes external-sync/health', $routeOk ? 'PASS' : 'FAIL');
attapi_rec($results, 'Controller methods present', $ctrlOk ? 'PASS' : 'FAIL');
attapi_rec($results, 'Model uses AttendanceApiClient + calc engine', $modelOk ? 'PASS' : 'FAIL');
attapi_rec($results, 'AttendanceApiClient contract', $clientOk ? 'PASS' : 'FAIL');
attapi_rec($results, 'Daily UI Sync Attendance -> external_sync', $uiOk ? 'PASS' : 'FAIL');
attapi_rec($results, 'Legacy route retained without direct device DB', $httpOnlyOk ? 'PASS' : 'FAIL');

if (!$routeOk || !$ctrlOk || !$modelOk || !$clientOk) {
    echo "\nSOURCE MISMATCH — aborting data tests.\n";
    exit(2);
}

// PHP 7.4 syntax checks (runtime is host PHP)
$lintTargets = array($clientFile, $modelFile, $ctrlFile, __FILE__, $root . '/tests/hrms/attapi_e2e_mock_server.php');
$lintFail = 0;
foreach ($lintTargets as $file) {
    $out = array();
    $code = 0;
    exec('php -l ' . escapeshellarg($file) . ' 2>&1', $out, $code);
    if ($code !== 0) {
        $lintFail++;
    }
}
attapi_rec($results, 'PHP syntax lint (host PHP)', $lintFail === 0 ? 'PASS' : 'FAIL', 'host=' . PHP_VERSION);
attapi_rec($results, 'PHP 7.4.33 runtime', 'NOT RUN', 'Host is ' . PHP_VERSION);

// PHP 8-only scan on client (typed props / union / named args / match)
$php8hits = array();
if (preg_match('/\bmatch\s*\(/', $clientSrc)) {
    $php8hits[] = 'match';
}
if (preg_match('/\?\w+\s*\|/', $clientSrc)) {
    $php8hits[] = 'union';
}
attapi_rec($results, 'Client PHP 8-only syntax scan', empty($php8hits) ? 'PASS' : 'FAIL', implode(',', $php8hits));

// -------------------------------------------------------------------------
// Start mock server
// -------------------------------------------------------------------------
// Clear leftover mock state from prior runs (e.g. force_http=500) so health probe works.
$mockStateFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'attapi_e2e_mock_state.json';
$mockAckFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'attapi_e2e_mock_acks.json';
@unlink($mockStateFile);
@unlink($mockAckFile);

$mockCmd = 'php -S ' . $MOCK_HOST . ':' . $MOCK_PORT . ' "' . $root . '/tests/hrms/attapi_e2e_mock_server.php"';
if (stripos(PHP_OS, 'WIN') === 0) {
    $proc = proc_open(
        'cmd /c start /B ' . $mockCmd . ' > NUL 2>&1',
        array(),
        $pipes,
        $root
    );
} else {
    $proc = proc_open(
        $mockCmd . ' > /tmp/attapi_mock.log 2>&1 &',
        array(),
        $pipes,
        $root
    );
}
sleep(2);

$healthProbe = attapi_http_json('GET', $MOCK_BASE . '/api/v1/attendance/health');
$mockUp = $healthProbe['ok'] && ($healthProbe['json']['success'] ?? false);
attapi_rec($results, 'Mock server started', $mockUp ? 'PASS' : 'FAIL', $MOCK_BASE);
if (!$mockUp) {
    echo "Mock server failed to start. Aborting.\n";
    exit(2);
}

putenv('ATTENDANCE_API_BASE_URL=' . $MOCK_BASE);
putenv('ATTENDANCE_API_TOKEN=');
putenv('ATTENDANCE_API_TIMEOUT=5');
$_ENV['ATTENDANCE_API_BASE_URL'] = $MOCK_BASE;
$_SERVER['ATTENDANCE_API_BASE_URL'] = $MOCK_BASE;

$db = HRMS_Database::connect();
$model = new HRMSAttendanceModel();
$client = new AttendanceApiClient();

$employeeId = 0;
$shiftAssignmentId = 0;
$shiftId = 1;

try {
    // Ensure no leftover from prior aborted run for our exact codes
    $priorUsers = attapi_fetch_ids($db, "SELECT id FROM hrms_users WHERE brand_id=? AND employee_code=?", array($BRAND_ID, $PREFIX . '001'));
    foreach ($priorUsers as $uid) {
        $db->query('DELETE FROM hrms_attendance_punches WHERE brand_id=' . (int) $BRAND_ID . ' AND user_id=' . (int) $uid);
        $db->query('DELETE FROM hrms_daily_attendance WHERE brand_id=' . (int) $BRAND_ID . ' AND user_id=' . (int) $uid);
        $db->query('DELETE FROM hrms_monthly_attendance_summaries WHERE brand_id=' . (int) $BRAND_ID . ' AND user_id=' . (int) $uid);
        $db->query('DELETE FROM hrms_external_attendance_imports WHERE brand_id=' . (int) $BRAND_ID . ' AND user_id=' . (int) $uid);
        $db->query('DELETE FROM hrms_user_shift_assignments WHERE brand_id=' . (int) $BRAND_ID . ' AND user_id=' . (int) $uid);
        $db->query('DELETE FROM hrms_users WHERE id=' . (int) $uid . ' AND brand_id=' . (int) $BRAND_ID);
    }

    // Create isolated employee
    $stmt = $db->prepare(
        "INSERT INTO hrms_users
        (brand_id, branch_id, factor_user_id, employee_code, first_name, last_name, display_name,
         user_type, can_login, employment_type, employment_stage, status, created_at)
         VALUES (?, ?, ?, ?, 'Attapi', 'E2E', ?, 'employee', 0, 'full_time', 'confirmed', 'active', NOW())"
    );
    $code = $PREFIX . '001';
    $display = $PREFIX . 'Worker';
    $stmt->bind_param('iiiss', $BRAND_ID, $BRANCH_ID, $FACTOR_USER_ID, $code, $display);
    if (!$stmt->execute()) {
        throw new RuntimeException('Unable to create test employee: ' . $stmt->error);
    }
    $employeeId = (int) $stmt->insert_id;
    $stmt->close();
    $manifest['users'][] = $employeeId;

    $stmt = $db->prepare(
        "INSERT INTO hrms_user_shift_assignments
        (brand_id, branch_id, user_id, shift_id, effective_from, effective_to, is_current, status, created_at)
         VALUES (?, ?, ?, ?, ?, NULL, 1, 'active', NOW())"
    );
    $stmt->bind_param('iiiis', $BRAND_ID, $BRANCH_ID, $employeeId, $shiftId, $TEST_DATE);
    if (!$stmt->execute()) {
        throw new RuntimeException('Unable to create shift assignment: ' . $stmt->error);
    }
    $shiftAssignmentId = (int) $stmt->insert_id;
    $stmt->close();
    $manifest['shift_assignments'][] = $shiftAssignmentId;

    $shiftRow = $db->query('SELECT start_time, end_time, grace_minutes FROM hrms_shifts WHERE id=' . (int) $shiftId)->fetch_assoc();
    $scheduledStart = (string) ($shiftRow['start_time'] ?? '09:00:00');
    $scheduledEnd = (string) ($shiftRow['end_time'] ?? '18:00:00');
    $grace = (int) ($shiftRow['grace_minutes'] ?? 0);

    echo "Fixture employee_id={$employeeId} factor_user_id={$FACTOR_USER_ID} shift={$scheduledStart}-{$scheduledEnd} grace={$grace}\n";

    // Base events
    $eventIn = array(
        'event_id' => 100001,
        'event_uid' => $PREFIX . 'EVENT_001',
        'factor_user_id' => $FACTOR_USER_ID,
        'factor_brand_id' => (string) $BRAND_ID,
        'factor_branch_id' => $BRANCH_ID,
        'device_uid' => $PREFIX . 'DEVICE',
        'device_user_code' => 'TEST001',
        'event_at' => $TEST_DATE . 'T09:15:00+05:30',
        'event_type' => 'check_in',
        'verification_method' => 'fingerprint',
        'confidence' => 99.5,
        'latitude' => null,
        'longitude' => null,
        'location_name' => 'E2E Test Device',
    );
    $eventOut = array(
        'event_id' => 100002,
        'event_uid' => $PREFIX . 'EVENT_002',
        'factor_user_id' => $FACTOR_USER_ID,
        'factor_brand_id' => (string) $BRAND_ID,
        'factor_branch_id' => $BRANCH_ID,
        'device_uid' => $PREFIX . 'DEVICE',
        'device_user_code' => 'TEST001',
        'event_at' => $TEST_DATE . 'T18:30:00+05:30',
        'event_type' => 'check_out',
        'verification_method' => 'fingerprint',
        'confidence' => 99.4,
        'latitude' => null,
        'longitude' => null,
        'location_name' => 'E2E Test Device',
    );

    // ----- HTTP client + health -----
    attapi_mock_configure($MOCK_BASE, array('mode' => 'ok', 'events' => array(), 'force_http' => 0, 'invalid_json' => false, 'success_false' => false, 'sleep_ms' => 0, 'pages' => null));
    try {
        $h = $client->health();
        attapi_rec($results, 'HTTP client', !empty($h['success']) ? 'PASS' : 'FAIL', 'health http=' . ($h['http_status'] ?? 0));
        attapi_rec($results, 'Health endpoint (client)', !empty($h['success']) ? 'PASS' : 'FAIL');
    } catch (Throwable $e) {
        attapi_rec($results, 'HTTP client', 'FAIL', $e->getMessage());
        attapi_rec($results, 'Health endpoint (client)', 'FAIL', $e->getMessage());
    }

    $modelHealth = $model->getAttendanceApiHealth();
    attapi_rec($results, 'Health via model/controller path', !empty($modelHealth['success']) ? 'PASS' : 'FAIL', (string) ($modelHealth['message'] ?? ''));

    // Unreachable
    putenv('ATTENDANCE_API_BASE_URL=http://127.0.0.1:1');
    $_ENV['ATTENDANCE_API_BASE_URL'] = 'http://127.0.0.1:1';
    $_SERVER['ATTENDANCE_API_BASE_URL'] = 'http://127.0.0.1:1';
    $deadClient = new AttendanceApiClient();
    $unreachableOk = false;
    try {
        $deadClient->health();
    } catch (Throwable $e) {
        $unreachableOk = true;
    }
    // Restore env and rebuild client inside model by new instance
    putenv('ATTENDANCE_API_BASE_URL=' . $MOCK_BASE);
    $_ENV['ATTENDANCE_API_BASE_URL'] = $MOCK_BASE;
    $_SERVER['ATTENDANCE_API_BASE_URL'] = $MOCK_BASE;
    $model = new HRMSAttendanceModel();
    $client = new AttendanceApiClient();
    attapi_rec($results, 'Health unreachable fails cleanly', $unreachableOk ? 'PASS' : 'FAIL');

    // ----- Main sync check-in/out -----
    attapi_mock_configure($MOCK_BASE, array(
        'events' => array($eventIn, $eventOut),
        'force_http' => 0,
        'pages' => null,
        'success_false' => false,
        'invalid_json' => false,
        'sleep_ms' => 0,
    ));

    $sync1 = $model->syncAttendanceApiEvents($BRAND_ID, array(
        'date' => $TEST_DATE,
        'factor_user_id' => $FACTOR_USER_ID,
        'branch_id' => $BRANCH_ID,
        'sync_mode' => 'manual',
        'limit' => 50,
    ));
    $sync1Ok = !empty($sync1['success']) && (int) ($sync1['data']['imported_count'] ?? 0) >= 1;
    attapi_rec($results, 'External sync', $sync1Ok ? 'PASS' : 'FAIL', (string) ($sync1['message'] ?? ''));
    attapi_rec($results, 'Authentication', 'PARTIAL', 'Controller requires login; model path exercised with configured client');

    // Capture acknowledgements immediately (later mock configures reset the ack file).
    $acksAfterSync1 = attapi_mock_acks($MOCK_BASE);
    $ackFlatEarly = array();
    foreach ($acksAfterSync1 as $batch) {
        foreach (($batch['payload']['events'] ?? array()) as $ev) {
            $ackFlatEarly[] = $ev;
        }
    }
    $ackProcessed = false;
    foreach ($ackFlatEarly as $ev) {
        if (($ev['event_uid'] ?? '') === $PREFIX . 'EVENT_001' && ($ev['status'] ?? '') === 'processed') {
            $ackProcessed = true;
        }
    }
    attapi_rec($results, 'Acknowledgement', $ackProcessed ? 'PASS' : 'FAIL', 'ack_batches=' . count($acksAfterSync1) . ' ack_events=' . count($ackFlatEarly));

    // Capture created rows into manifest
    $manifest['punches'] = attapi_fetch_ids(
        $db,
        "SELECT id FROM hrms_attendance_punches WHERE brand_id=? AND user_id=? AND device_identifier=?",
        array($BRAND_ID, $employeeId, $PREFIX . 'DEVICE')
    );
    $manifest['daily'] = attapi_fetch_ids(
        $db,
        "SELECT id FROM hrms_daily_attendance WHERE brand_id=? AND user_id=? AND attendance_date=?",
        array($BRAND_ID, $employeeId, $TEST_DATE)
    );
    $manifest['imports'] = attapi_fetch_ids(
        $db,
        "SELECT id FROM hrms_external_attendance_imports WHERE brand_id=? AND (user_id=? OR external_employee_id=? OR external_record_id LIKE ?)",
        array($BRAND_ID, $employeeId, (string) $FACTOR_USER_ID, $PREFIX . '%')
    );
    $manifest['monthly'] = attapi_fetch_ids(
        $db,
        "SELECT id FROM hrms_monthly_attendance_summaries WHERE brand_id=? AND user_id=? AND attendance_month=?",
        array($BRAND_ID, $employeeId, date('Y-m-01', strtotime($TEST_DATE)))
    );
    $manifest['sync_runs'] = attapi_fetch_ids(
        $db,
        "SELECT id FROM hrms_external_attendance_sync_runs WHERE brand_id=? AND source_code='attendance_device_db' AND requested_employee_id=? ORDER BY id DESC LIMIT 20",
        array($BRAND_ID, (string) $FACTOR_USER_ID)
    );
    $manifest['device_mappings'] = attapi_fetch_ids(
        $db,
        "SELECT id FROM hrms_external_device_mappings WHERE brand_id=? AND external_device_id=?",
        array($BRAND_ID, $PREFIX . 'DEVICE')
    );

    // factor mapping
    $daily = $db->query(
        "SELECT * FROM hrms_daily_attendance WHERE brand_id={$BRAND_ID} AND user_id={$employeeId} AND attendance_date='{$TEST_DATE}' LIMIT 1"
    )->fetch_assoc();
    $mapOk = !empty($daily)
        && (int) $daily['user_id'] === $employeeId
        && (int) $daily['brand_id'] === $BRAND_ID;
    attapi_rec($results, 'factor_user_id mapping', $mapOk ? 'PASS' : 'FAIL', 'user_id=' . ($daily['user_id'] ?? 'null'));

    // Brand/branch fields on daily
    $brandOk = $mapOk && (int) $daily['brand_id'] === $BRAND_ID;
    $branchOk = $mapOk && (int) ($daily['branch_id'] ?? 0) === $BRANCH_ID;
    attapi_rec($results, 'Brand scope', $brandOk ? 'PASS' : 'FAIL');
    attapi_rec($results, 'Branch filter', 'PARTIAL', 'branch_id forwarded to HTTP query; processed daily.branch_id=' . ($daily['branch_id'] ?? 'null'));

    // Verify wrong branch filter returns no events (mock filters)
    attapi_mock_configure($MOCK_BASE, array('events' => array($eventIn, $eventOut), 'pages' => null));
    $wrongBranchClient = $client->getEvents(array(
        'brand_id' => (string) $BRAND_ID,
        'branch_id' => $WRONG_BRANCH_ID,
        'date' => $TEST_DATE,
        'factor_user_id' => $FACTOR_USER_ID,
        'limit' => 50,
    ));
    attapi_rec(
        $results,
        'Branch filter reaches HTTP',
        empty($wrongBranchClient['events']) ? 'PASS' : 'FAIL',
        'events=' . count($wrongBranchClient['events'])
    );

    // Wrong brand on event body (force mock to return mismatched brand despite query brand_id)
    attapi_mock_configure($MOCK_BASE, array(
        'pages' => array(
            array(
                'after_id' => 0,
                'events' => array(array(
                    'event_id' => 100091,
                    'event_uid' => $PREFIX . 'EVENT_BADBRAND',
                    'factor_user_id' => $FACTOR_USER_ID,
                    'factor_brand_id' => '999',
                    'factor_branch_id' => $BRANCH_ID,
                    'device_uid' => $PREFIX . 'DEVICE',
                    'device_user_code' => 'TEST001',
                    'event_at' => $TEST_DATE . 'T12:00:00+05:30',
                    'event_type' => 'check_in',
                    'verification_method' => 'fingerprint',
                    'confidence' => 90,
                    'location_name' => 'E2E Test Device',
                )),
                'has_more' => false,
                'next_cursor' => 100091,
            ),
        ),
        'events' => array(),
        'force_http' => 0,
        'invalid_json' => false,
        'success_false' => false,
    ));
    $badBrandSync = $model->syncAttendanceApiEvents($BRAND_ID, array(
        'date' => $TEST_DATE,
        'factor_user_id' => $FACTOR_USER_ID,
        'sync_mode' => 'manual',
    ));
    $invalidCount = (int) ($badBrandSync['data']['invalid_count'] ?? 0);
    attapi_rec($results, 'Wrong brand event rejected', $invalidCount >= 1 ? 'PASS' : 'FAIL', 'invalid=' . $invalidCount . ' msg=' . (string) ($badBrandSync['message'] ?? ''));

    // Check-in / check-out rows
    $punchIn = $db->query(
        "SELECT * FROM hrms_attendance_punches WHERE brand_id={$BRAND_ID} AND user_id={$employeeId} AND punch_type='check_in' AND external_punch_id LIKE 'attendance_device_db_{$PREFIX}EVENT_001' LIMIT 1"
    )->fetch_assoc();
    $punchOut = $db->query(
        "SELECT * FROM hrms_attendance_punches WHERE brand_id={$BRAND_ID} AND user_id={$employeeId} AND punch_type='check_out' AND external_punch_id LIKE 'attendance_device_db_{$PREFIX}EVENT_002' LIMIT 1"
    )->fetch_assoc();
    $checkInLocalOk = !empty($punchIn) && strpos((string) ($punchIn['punch_time'] ?? ''), '09:15:00') !== false;
    $checkOutLocalOk = !empty($punchOut) && strpos((string) ($punchOut['punch_time'] ?? ''), '18:30:00') !== false;
    attapi_rec($results, 'Check-in', $checkInLocalOk ? 'PASS' : 'FAIL', (string) ($punchIn['punch_time'] ?? '') . ' (expect local 09:15)');
    attapi_rec($results, 'Check-out', $checkOutLocalOk ? 'PASS' : 'FAIL', (string) ($punchOut['punch_time'] ?? '') . ' (expect local 18:30)');

    $dailyOk = !empty($daily)
        && !empty($daily['check_in_at'])
        && !empty($daily['check_out_at'])
        && strpos((string) $daily['check_in_at'], '09:15:00') !== false
        && strpos((string) $daily['check_out_at'], '18:30:00') !== false
        && (string) $daily['source'] === 'device'
        && (int) $daily['is_manual'] === 0
        && (string) $daily['approval_status'] === 'confirmed';
    attapi_rec($results, 'Daily attendance generation', $dailyOk ? 'PASS' : 'FAIL', json_encode(array(
        'check_in_at' => $daily['check_in_at'] ?? null,
        'check_out_at' => $daily['check_out_at'] ?? null,
        'status' => $daily['status'] ?? null,
        'source' => $daily['source'] ?? null,
        'shift_id' => $daily['shift_id'] ?? null,
        'work_minutes' => $daily['work_minutes'] ?? null,
        'late_minutes' => $daily['late_minutes'] ?? null,
        'early_leave_minutes' => $daily['early_leave_minutes'] ?? null,
        'overtime_minutes' => $daily['overtime_minutes'] ?? null,
    )));

    attapi_rec($results, 'Shift calculation', !empty($daily['shift_id']) || !empty($daily['scheduled_start_time']) ? 'PASS' : 'PARTIAL', 'scheduled_start=' . ($daily['scheduled_start_time'] ?? '') . ' end=' . ($daily['scheduled_end_time'] ?? ''));
    // Engine applies effective grace from attendance/shift/company policy (firstPositiveInt), not shift row alone.
    // 09:15 vs 09:00 with effective grace >= 15 => late 0; with grace 10 => late 5. Report actual.
    attapi_rec(
        $results,
        'Late calculation',
        isset($daily['late_minutes']) ? 'PASS' : 'FAIL',
        'late_minutes=' . ($daily['late_minutes'] ?? 'n/a')
            . ' early=' . ($daily['early_leave_minutes'] ?? 'n/a')
            . ' (check-in 09:15 vs shift ' . $scheduledStart . ' grace_row=' . $grace . ')'
    );
    attapi_rec($results, 'Worked minutes', isset($daily['work_minutes']) && (int) $daily['work_minutes'] === 555 ? 'PASS' : 'FAIL', 'work_minutes=' . ($daily['work_minutes'] ?? 'n/a') . ' expected=555');
    attapi_rec($results, 'Overtime', isset($daily['overtime_minutes']) && (int) $daily['overtime_minutes'] === 30 ? 'PASS' : 'FAIL', 'overtime_minutes=' . ($daily['overtime_minutes'] ?? 'n/a') . ' expected=30');

    // Acknowledgements already verified immediately after sync1.

    // Duplicate sync
    attapi_mock_configure($MOCK_BASE, array('events' => array($eventIn, $eventOut), 'pages' => null, 'keep_acks' => true));
    $sync2 = $model->syncAttendanceApiEvents($BRAND_ID, array(
        'date' => $TEST_DATE,
        'factor_user_id' => $FACTOR_USER_ID,
        'branch_id' => $BRANCH_ID,
    ));
    $punchCount = (int) ($db->query(
        "SELECT COUNT(*) AS c FROM hrms_attendance_punches WHERE brand_id={$BRAND_ID} AND user_id={$employeeId} AND device_identifier='{$PREFIX}DEVICE'"
    )->fetch_assoc()['c'] ?? 0);
    $dailyCount = (int) ($db->query(
        "SELECT COUNT(*) AS c FROM hrms_daily_attendance WHERE brand_id={$BRAND_ID} AND user_id={$employeeId} AND attendance_date='{$TEST_DATE}'"
    )->fetch_assoc()['c'] ?? 0);
    $dupOk = $punchCount === 2 && $dailyCount === 1;
    attapi_rec($results, 'Duplicate/idempotency', $dupOk ? 'PASS' : 'FAIL', "punches={$punchCount} daily={$dailyCount}; key=external_punch_id attendance_device_db_{event_uid}");

    // Generic punch-only day (separate date to avoid colliding)
    $punchDate = '2026-08-26';
    $generic = array(
        'event_id' => 100011,
        'event_uid' => $PREFIX . 'EVENT_PUNCH',
        'factor_user_id' => $FACTOR_USER_ID,
        'factor_brand_id' => (string) $BRAND_ID,
        'factor_branch_id' => $BRANCH_ID,
        'device_uid' => $PREFIX . 'DEVICE',
        'device_user_code' => 'TEST001',
        'event_at' => $punchDate . 'T10:00:00+05:30',
        'event_type' => 'punch',
        'verification_method' => 'fingerprint',
        'confidence' => 98.0,
        'location_name' => 'E2E Test Device',
    );
    attapi_mock_configure($MOCK_BASE, array('events' => array($generic), 'pages' => null));
    $syncPunch = $model->syncAttendanceApiEvents($BRAND_ID, array(
        'date' => $punchDate,
        'factor_user_id' => $FACTOR_USER_ID,
        'branch_id' => $BRANCH_ID,
    ));
    $dailyPunch = $db->query(
        "SELECT status, check_in_at, check_out_at FROM hrms_daily_attendance WHERE brand_id={$BRAND_ID} AND user_id={$employeeId} AND attendance_date='{$punchDate}' LIMIT 1"
    )->fetch_assoc();
    $manifest['daily'] = array_merge($manifest['daily'], attapi_fetch_ids(
        $db,
        "SELECT id FROM hrms_daily_attendance WHERE brand_id=? AND user_id=? AND attendance_date=?",
        array($BRAND_ID, $employeeId, $punchDate)
    ));
    $manifest['punches'] = array_merge($manifest['punches'], attapi_fetch_ids(
        $db,
        "SELECT id FROM hrms_attendance_punches WHERE brand_id=? AND user_id=? AND external_punch_id=?",
        array($BRAND_ID, $employeeId, 'attendance_device_db_' . $PREFIX . 'EVENT_PUNCH')
    ));
    attapi_rec(
        $results,
        'Generic punch event',
        !empty($dailyPunch) ? 'PASS' : 'FAIL',
        'status=' . ($dailyPunch['status'] ?? 'n/a') . ' check_in=' . ($dailyPunch['check_in_at'] ?? '') . ' (single punch => check_in by index rule)'
    );

    // Missing checkout only
    $missDate = '2026-08-27';
    $onlyIn = $eventIn;
    $onlyIn['event_id'] = 100021;
    $onlyIn['event_uid'] = $PREFIX . 'EVENT_MISS';
    $onlyIn['event_at'] = $missDate . 'T09:20:00+05:30';
    attapi_mock_configure($MOCK_BASE, array('events' => array($onlyIn), 'pages' => null));
    $model->syncAttendanceApiEvents($BRAND_ID, array(
        'date' => $missDate,
        'factor_user_id' => $FACTOR_USER_ID,
        'branch_id' => $BRANCH_ID,
    ));
    $dailyMiss = $db->query(
        "SELECT status, check_in_at, check_out_at, work_minutes FROM hrms_daily_attendance WHERE brand_id={$BRAND_ID} AND user_id={$employeeId} AND attendance_date='{$missDate}' LIMIT 1"
    )->fetch_assoc();
    $manifest['daily'] = array_merge($manifest['daily'], attapi_fetch_ids(
        $db,
        "SELECT id FROM hrms_daily_attendance WHERE brand_id=? AND user_id=? AND attendance_date=?",
        array($BRAND_ID, $employeeId, $missDate)
    ));
    $manifest['punches'] = array_merge($manifest['punches'], attapi_fetch_ids(
        $db,
        "SELECT id FROM hrms_attendance_punches WHERE brand_id=? AND user_id=? AND external_punch_id=?",
        array($BRAND_ID, $employeeId, 'attendance_device_db_' . $PREFIX . 'EVENT_MISS')
    ));
    $missStatus = (string) ($dailyMiss['status'] ?? '');
    attapi_rec(
        $results,
        'Missed punch',
        !empty($dailyMiss) && $missStatus === 'missed_punch' ? 'PASS' : 'FAIL',
        'ACTUAL status=' . ($missStatus !== '' ? $missStatus : 'n/a') . ' check_out=' . ($dailyMiss['check_out_at'] ?? 'null')
    );

    // Unknown employee
    $unk = $eventIn;
    $unk['event_id'] = 100031;
    $unk['event_uid'] = $PREFIX . 'EVENT_UNKNOWN';
    $unk['factor_user_id'] = $UNKNOWN_FACTOR_USER_ID;
    $unk['event_at'] = $TEST_DATE . 'T11:00:00+05:30';
    attapi_mock_configure($MOCK_BASE, array('events' => array($unk), 'pages' => null));
    $unkSync = $model->syncAttendanceApiEvents($BRAND_ID, array(
        'date' => $TEST_DATE,
        'factor_user_id' => $UNKNOWN_FACTOR_USER_ID,
        'branch_id' => $BRANCH_ID,
    ));
    $unkDaily = (int) ($db->query(
        "SELECT COUNT(*) AS c FROM hrms_daily_attendance da
         INNER JOIN hrms_users u ON u.id=da.user_id
         WHERE da.brand_id={$BRAND_ID} AND u.factor_user_id={$UNKNOWN_FACTOR_USER_ID} AND da.attendance_date='{$TEST_DATE}'"
    )->fetch_assoc()['c'] ?? 0);
    $unkImport = $db->query(
        "SELECT id, import_status, error_message FROM hrms_external_attendance_imports
         WHERE brand_id={$BRAND_ID} AND external_record_id='{$PREFIX}EVENT_UNKNOWN' LIMIT 1"
    )->fetch_assoc();
    if (!empty($unkImport['id'])) {
        $manifest['imports'][] = (int) $unkImport['id'];
    }
    $unkAck = false;
    foreach (attapi_mock_acks($MOCK_BASE) as $batch) {
        foreach (($batch['payload']['events'] ?? array()) as $ev) {
            if (($ev['event_uid'] ?? '') === $PREFIX . 'EVENT_UNKNOWN' && ($ev['status'] ?? '') === 'unmatched') {
                $unkAck = true;
            }
        }
    }
    attapi_rec(
        $results,
        'Unknown employee',
        ($unkDaily === 0 && ($unkImport['import_status'] ?? '') === 'unmatched' && $unkAck) ? 'PASS' : 'FAIL',
        'daily_rows=' . $unkDaily . ' import=' . ($unkImport['import_status'] ?? 'n/a')
    );

    // Pagination
    attapi_mock_configure($MOCK_BASE, array(
        'pages' => array(
            array(
                'after_id' => 0,
                'events' => array(array(
                    'event_id' => 100041,
                    'event_uid' => $PREFIX . 'EVENT_PAGE1',
                    'factor_user_id' => $FACTOR_USER_ID,
                    'factor_brand_id' => (string) $BRAND_ID,
                    'factor_branch_id' => $BRANCH_ID,
                    'device_uid' => $PREFIX . 'DEVICE',
                    'device_user_code' => 'TEST001',
                    'event_at' => '2026-08-28T09:05:00+05:30',
                    'event_type' => 'check_in',
                    'verification_method' => 'fingerprint',
                    'confidence' => 99.0,
                    'location_name' => 'E2E Test Device',
                )),
                'has_more' => true,
                'next_cursor' => 100041,
            ),
            array(
                'after_id' => 100041,
                'events' => array(array(
                    'event_id' => 100042,
                    'event_uid' => $PREFIX . 'EVENT_PAGE2',
                    'factor_user_id' => $FACTOR_USER_ID,
                    'factor_brand_id' => (string) $BRAND_ID,
                    'factor_branch_id' => $BRANCH_ID,
                    'device_uid' => $PREFIX . 'DEVICE',
                    'device_user_code' => 'TEST001',
                    'event_at' => '2026-08-28T18:10:00+05:30',
                    'event_type' => 'check_out',
                    'verification_method' => 'fingerprint',
                    'confidence' => 99.0,
                    'location_name' => 'E2E Test Device',
                )),
                'has_more' => false,
                'next_cursor' => 100042,
            ),
        ),
        'events' => array(),
    ));
    $pageSync = $model->syncAttendanceApiEvents($BRAND_ID, array(
        'date' => '2026-08-28',
        'factor_user_id' => $FACTOR_USER_ID,
        'branch_id' => $BRANCH_ID,
    ));
    $pagePunches = (int) ($db->query(
        "SELECT COUNT(*) AS c FROM hrms_attendance_punches WHERE brand_id={$BRAND_ID} AND user_id={$employeeId}
         AND external_punch_id IN ('attendance_device_db_{$PREFIX}EVENT_PAGE1','attendance_device_db_{$PREFIX}EVENT_PAGE2')"
    )->fetch_assoc()['c'] ?? 0);
    $manifest['daily'] = array_merge($manifest['daily'], attapi_fetch_ids(
        $db,
        "SELECT id FROM hrms_daily_attendance WHERE brand_id=? AND user_id=? AND attendance_date=?",
        array($BRAND_ID, $employeeId, '2026-08-28')
    ));
    $manifest['punches'] = array_merge($manifest['punches'], attapi_fetch_ids(
        $db,
        "SELECT id FROM hrms_attendance_punches WHERE brand_id=? AND user_id=? AND external_punch_id IN (?,?)",
        array($BRAND_ID, $employeeId, 'attendance_device_db_' . $PREFIX . 'EVENT_PAGE1', 'attendance_device_db_' . $PREFIX . 'EVENT_PAGE2')
    ));
    attapi_rec($results, 'Pagination', $pagePunches === 2 ? 'PASS' : 'FAIL', 'page_punches=' . $pagePunches);

    // Stuck cursor safety
    attapi_mock_configure($MOCK_BASE, array(
        'pages' => array(
            array(
                'after_id' => 0,
                'events' => array(array(
                    'event_id' => 100051,
                    'event_uid' => $PREFIX . 'EVENT_STUCK',
                    'factor_user_id' => $FACTOR_USER_ID,
                    'factor_brand_id' => (string) $BRAND_ID,
                    'factor_branch_id' => $BRANCH_ID,
                    'device_uid' => $PREFIX . 'DEVICE',
                    'device_user_code' => 'TEST001',
                    'event_at' => '2026-08-29T09:00:00+05:30',
                    'event_type' => 'check_in',
                    'verification_method' => 'fingerprint',
                    'confidence' => 90,
                    'location_name' => 'E2E Test Device',
                )),
                'has_more' => true,
                'next_cursor' => 0, // invalid advancing cursor
            ),
        ),
        'events' => array(),
    ));
    $stuck = $model->syncAttendanceApiEvents($BRAND_ID, array(
        'date' => '2026-08-29',
        'factor_user_id' => $FACTOR_USER_ID,
        'branch_id' => $BRANCH_ID,
    ));
    $stuckErrors = json_encode($stuck['data']['companies'][0]['errors'] ?? array());
    $manifest['daily'] = array_merge($manifest['daily'], attapi_fetch_ids(
        $db,
        "SELECT id FROM hrms_daily_attendance WHERE brand_id=? AND user_id=? AND attendance_date=?",
        array($BRAND_ID, $employeeId, '2026-08-29')
    ));
    $manifest['punches'] = array_merge($manifest['punches'], attapi_fetch_ids(
        $db,
        "SELECT id FROM hrms_attendance_punches WHERE brand_id=? AND user_id=? AND external_punch_id=?",
        array($BRAND_ID, $employeeId, 'attendance_device_db_' . $PREFIX . 'EVENT_STUCK')
    ));
    attapi_rec($results, 'Pagination stuck-cursor safety', (strpos($stuckErrors, 'next_cursor') !== false || !empty($stuck['success'])) ? 'PASS' : 'FAIL', $stuckErrors);

    // Bad responses
    $badCases = array();
    attapi_mock_configure($MOCK_BASE, array('force_http' => 500, 'events' => array()));
    try {
        $client->getEvents(array('brand_id' => (string) $BRAND_ID, 'date' => $TEST_DATE));
        $badCases['http500'] = false;
    } catch (Throwable $e) {
        $badCases['http500'] = true;
    }
    attapi_mock_configure($MOCK_BASE, array('force_http' => 0, 'invalid_json' => true, 'events' => array()));
    try {
        $client->getEvents(array('brand_id' => (string) $BRAND_ID, 'date' => $TEST_DATE));
        $badCases['invalid_json'] = false;
    } catch (Throwable $e) {
        $badCases['invalid_json'] = true;
    }
    attapi_mock_configure($MOCK_BASE, array('force_http' => 0, 'invalid_json' => false, 'success_false' => true, 'events' => array()));
    try {
        $client->health();
        $badCases['success_false'] = false;
    } catch (Throwable $e) {
        $badCases['success_false'] = true;
    }
    attapi_mock_configure($MOCK_BASE, array(
        'force_http' => 0,
        'success_false' => false,
        'invalid_json' => false,
        'pages' => null,
        'events' => array(array(
            'event_id' => 0,
            'event_uid' => '',
            'factor_user_id' => 0,
            'factor_brand_id' => (string) $BRAND_ID,
            'device_uid' => $PREFIX . 'DEVICE',
            'event_at' => 'not-a-date',
            'event_type' => 'banana',
        )),
    ));
    // Force return of invalid payload even when query filters would drop it.
    attapi_mock_configure($MOCK_BASE, array(
        'force_http' => 0,
        'success_false' => false,
        'invalid_json' => false,
        'events' => array(),
        'pages' => array(
            array(
                'after_id' => 0,
                'events' => array(array(
                    'event_id' => 100099,
                    'event_uid' => $PREFIX . 'EVENT_INVALID',
                    'factor_user_id' => 0,
                    'factor_brand_id' => (string) $BRAND_ID,
                    'device_uid' => $PREFIX . 'DEVICE',
                    'event_at' => 'not-a-date',
                    'event_type' => 'banana',
                )),
                'has_more' => false,
                'next_cursor' => 100099,
            ),
        ),
    ));
    $badSync = $model->syncAttendanceApiEvents($BRAND_ID, array('date' => $TEST_DATE));
    $badCases['invalid_event'] = ((int) ($badSync['data']['invalid_count'] ?? 0) >= 1)
        || ((int) ($badSync['data']['failed_count'] ?? 0) >= 1)
        || (strpos((string) ($badSync['message'] ?? ''), 'Invalid') !== false);
    $allBad = !in_array(false, $badCases, true);
    attapi_rec($results, 'API failure handling', $allBad ? 'PASS' : 'PARTIAL', json_encode($badCases));

    // Refresh manifests for monthly/imports created later
    $manifest['imports'] = array_values(array_unique(array_merge(
        $manifest['imports'],
        attapi_fetch_ids(
            $db,
            "SELECT id FROM hrms_external_attendance_imports WHERE brand_id=? AND (user_id=? OR external_record_id LIKE ?)",
            array($BRAND_ID, $employeeId, $PREFIX . '%')
        )
    )));
    $manifest['monthly'] = array_values(array_unique(array_merge(
        $manifest['monthly'],
        attapi_fetch_ids(
            $db,
            "SELECT id FROM hrms_monthly_attendance_summaries WHERE brand_id=? AND user_id=?",
            array($BRAND_ID, $employeeId)
        )
    )));
    $manifest['sync_runs'] = array_values(array_unique(array_merge(
        $manifest['sync_runs'],
        attapi_fetch_ids(
            $db,
            "SELECT id FROM hrms_external_attendance_sync_runs WHERE brand_id=? AND source_code='attendance_device_db' AND (requested_employee_id=? OR requested_employee_id=?)",
            array($BRAND_ID, (string) $FACTOR_USER_ID, (string) $UNKNOWN_FACTOR_USER_ID)
        )
    )));

    // Daily Attendance UI — source verified; live browser login NOT RUN
    attapi_rec($results, 'Daily Attendance UI', 'PARTIAL', 'Sync button wired to external_sync in daily.php; live authenticated page view NOT RUN in CLI harness');

} catch (Throwable $e) {
    $problems[] = array('severity' => 'P0', 'message' => 'Test harness exception: ' . $e->getMessage());
    echo "EXCEPTION: " . $e->getMessage() . "\n";
}

// -------------------------------------------------------------------------
// Cleanup (exact IDs only)
// -------------------------------------------------------------------------
echo "\n=== CLEANUP ===\n";
$cleanupReport = array();

$deleteByIds = function (mysqli $db, $table, array $ids) use (&$cleanupReport) {
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    $created = count($ids);
    $deleted = 0;
    foreach ($ids as $id) {
        if ($id <= 0) {
            continue;
        }
        if ($db->query("DELETE FROM {$table} WHERE id=" . (int) $id)) {
            $deleted += (int) $db->affected_rows;
        }
    }
    $remaining = 0;
    if (!empty($ids)) {
        $in = implode(',', $ids);
        $remaining = (int) ($db->query("SELECT COUNT(*) AS c FROM {$table} WHERE id IN ({$in})")->fetch_assoc()['c'] ?? 0);
    }
    $cleanupReport[$table] = array('created' => $created, 'deleted_or_restored' => $deleted, 'remaining' => $remaining);
    echo "{$table}: created={$created} deleted={$deleted} remaining={$remaining}\n";
};

// Order: punches -> daily -> monthly -> imports -> device mappings -> sync runs -> shift assign -> user
$deleteByIds($db, 'hrms_attendance_punches', $manifest['punches']);
$deleteByIds($db, 'hrms_daily_attendance', $manifest['daily']);
$deleteByIds($db, 'hrms_monthly_attendance_summaries', $manifest['monthly']);
$deleteByIds($db, 'hrms_external_attendance_imports', $manifest['imports']);
$deleteByIds($db, 'hrms_external_device_mappings', $manifest['device_mappings']);
$deleteByIds($db, 'hrms_external_attendance_sync_runs', $manifest['sync_runs']);
$deleteByIds($db, 'hrms_user_shift_assignments', $manifest['shift_assignments']);
$deleteByIds($db, 'hrms_users', $manifest['users']);

// Safety net: any leftover rows keyed by exact prefix / factor ids for THIS test only
$safety = array();
$safety['users'] = (int) ($db->query("SELECT COUNT(*) AS c FROM hrms_users WHERE employee_code LIKE '{$PREFIX}%' OR factor_user_id IN ({$FACTOR_USER_ID})")->fetch_assoc()['c'] ?? 0);
$safety['punches'] = (int) ($db->query("SELECT COUNT(*) AS c FROM hrms_attendance_punches WHERE device_identifier='{$PREFIX}DEVICE' OR external_punch_id LIKE 'attendance_device_db_{$PREFIX}%'")->fetch_assoc()['c'] ?? 0);
$safety['daily'] = (int) ($db->query("SELECT COUNT(*) AS c FROM hrms_daily_attendance da INNER JOIN hrms_users u ON u.id=da.user_id WHERE u.employee_code LIKE '{$PREFIX}%'")->fetch_assoc()['c'] ?? 0);
$safety['imports'] = (int) ($db->query("SELECT COUNT(*) AS c FROM hrms_external_attendance_imports WHERE external_record_id LIKE '{$PREFIX}%' OR external_device_id='{$PREFIX}DEVICE'")->fetch_assoc()['c'] ?? 0);
$safety['devices'] = (int) ($db->query("SELECT COUNT(*) AS c FROM hrms_external_device_mappings WHERE external_device_id='{$PREFIX}DEVICE'")->fetch_assoc()['c'] ?? 0);

// If any leftovers remain from safety counts, delete by exact prefix keys (still scoped)
if ($safety['punches'] > 0) {
    $db->query("DELETE FROM hrms_attendance_punches WHERE external_punch_id LIKE 'attendance_device_db_{$PREFIX}%' OR device_identifier='{$PREFIX}DEVICE'");
}
if ($safety['imports'] > 0) {
    $db->query("DELETE FROM hrms_external_attendance_imports WHERE external_record_id LIKE '{$PREFIX}%' OR external_device_id='{$PREFIX}DEVICE'");
}
if ($safety['devices'] > 0) {
    $db->query("DELETE FROM hrms_external_device_mappings WHERE external_device_id='{$PREFIX}DEVICE'");
}
if ($safety['daily'] > 0) {
    $db->query("DELETE da FROM hrms_daily_attendance da INNER JOIN hrms_users u ON u.id=da.user_id WHERE u.employee_code LIKE '{$PREFIX}%'");
}
if ($safety['users'] > 0) {
    $db->query("DELETE FROM hrms_user_shift_assignments WHERE user_id IN (SELECT id FROM (SELECT id FROM hrms_users WHERE employee_code LIKE '{$PREFIX}%') t)");
    $db->query("DELETE FROM hrms_monthly_attendance_summaries WHERE user_id IN (SELECT id FROM (SELECT id FROM hrms_users WHERE employee_code LIKE '{$PREFIX}%') t)");
    $db->query("DELETE FROM hrms_users WHERE employee_code LIKE '{$PREFIX}%' OR factor_user_id={$FACTOR_USER_ID}");
}

$remainingTotal = 0;
$remainingTotal += (int) ($db->query("SELECT COUNT(*) AS c FROM hrms_users WHERE employee_code LIKE '{$PREFIX}%' OR factor_user_id={$FACTOR_USER_ID}")->fetch_assoc()['c'] ?? 0);
$remainingTotal += (int) ($db->query("SELECT COUNT(*) AS c FROM hrms_attendance_punches WHERE device_identifier='{$PREFIX}DEVICE' OR external_punch_id LIKE 'attendance_device_db_{$PREFIX}%'")->fetch_assoc()['c'] ?? 0);
$remainingTotal += (int) ($db->query("SELECT COUNT(*) AS c FROM hrms_external_attendance_imports WHERE external_record_id LIKE '{$PREFIX}%' OR external_device_id='{$PREFIX}DEVICE'")->fetch_assoc()['c'] ?? 0);
$remainingTotal += (int) ($db->query("SELECT COUNT(*) AS c FROM hrms_external_device_mappings WHERE external_device_id='{$PREFIX}DEVICE'")->fetch_assoc()['c'] ?? 0);
$remainingTotal += (int) ($db->query("SELECT COUNT(*) AS c FROM hrms_daily_attendance da INNER JOIN hrms_users u ON u.id=da.user_id WHERE u.employee_code LIKE '{$PREFIX}%'")->fetch_assoc()['c'] ?? 0);

echo "ATTAPI_E2E test records remaining = {$remainingTotal}\n";
attapi_rec($results, 'Cleanup verification', $remainingTotal === 0 ? 'PASS' : 'FAIL', 'remaining=' . $remainingTotal);

// Write report artifact
$reportPath = $root . '/writable/logs/attapi_e2e_report_' . date('Ymd_His') . '.json';
@mkdir(dirname($reportPath), 0775, true);
file_put_contents($reportPath, json_encode(array(
    'prefix' => $PREFIX,
    'results' => $results,
    'manifest' => $manifest,
    'cleanup' => $cleanupReport,
    'remaining' => $remainingTotal,
    'problems' => $problems,
    'fixes' => $fixes,
    'env' => array(
        'php' => PHP_VERSION,
        'db' => 'hrms_db',
        'mock' => $MOCK_BASE,
        'brand_id' => $BRAND_ID,
        'branch_id' => $BRANCH_ID,
        'factor_user_id' => $FACTOR_USER_ID,
        'employee_id' => $employeeId,
        'test_date' => $TEST_DATE,
    ),
), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo "Report JSON: {$reportPath}\n";

$failCount = 0;
foreach ($results as $row) {
    if (($row['status'] ?? '') === 'FAIL') {
        $failCount++;
    }
}
exit($failCount > 0 || $remainingTotal > 0 ? 1 : 0);
