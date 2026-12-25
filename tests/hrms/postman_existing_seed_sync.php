<?php
/**
 * Seed visual-test attendance for EXISTING employees via HTTP mock + HRMS sync.
 * Does NOT create/modify hrms_users. Leaves attendance rows for browser inspection.
 *
 * Usage:
 *   php tests/hrms/postman_existing_seed_sync.php
 */
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\HRMSAttendanceModel;
use Config\HRMS_Database;

$PREFIX = 'POSTMAN_HRMS_EXISTING_';
$TEST_DATE = '2026-08-25';
$BRAND_ID = 1;
$BRANCH_ID = 1;
$MOCK_HOST = '127.0.0.1';
$MOCK_PORT = 8766;
$MOCK_BASE = 'http://' . $MOCK_HOST . ':' . $MOCK_PORT;

$userIds = array(3, 7, 5, 4); // Harish, Meena, Neha, Rahul — existing only
$factorIds = array(1002, 9104, 74, 9103);

$eventsPath = $root . '/tests/hrms/postman_existing_events.json';
$manifestPath = $root . '/writable/logs/postman_hrms_existing_manifest.json';
$payload = json_decode((string) file_get_contents($eventsPath), true);
if (!is_array($payload) || empty($payload['events'])) {
    fwrite(STDERR, "Missing events file: {$eventsPath}\n");
    exit(1);
}

$db = HRMS_Database::connect();

// Safety: refuse if any selected employee already has daily/punches on this date
$idList = implode(',', array_map('intval', $userIds));
$dailyExisting = (int) ($db->query(
    "SELECT COUNT(*) AS c FROM hrms_daily_attendance WHERE brand_id={$BRAND_ID} AND attendance_date='{$TEST_DATE}' AND user_id IN ({$idList})"
)->fetch_assoc()['c'] ?? 0);
$punchExisting = (int) ($db->query(
    "SELECT COUNT(*) AS c FROM hrms_attendance_punches WHERE brand_id={$BRAND_ID} AND user_id IN ({$idList}) AND DATE(punch_time)='{$TEST_DATE}'"
)->fetch_assoc()['c'] ?? 0);

if ($dailyExisting > 0 || $punchExisting > 0) {
    fwrite(STDERR, "ABORT: selected employees already have attendance on {$TEST_DATE} (daily={$dailyExisting}, punches={$punchExisting}).\n");
    exit(2);
}

// Confirm users exist and are not created by us
foreach ($userIds as $uid) {
    $u = $db->query('SELECT id, employee_code, factor_user_id, display_name FROM hrms_users WHERE id=' . (int) $uid . ' AND brand_id=' . (int) $BRAND_ID)->fetch_assoc();
    if (!$u) {
        fwrite(STDERR, "ABORT: missing existing user id={$uid}\n");
        exit(3);
    }
    echo "OK existing user id={$u['id']} factor={$u['factor_user_id']} {$u['display_name']}\n";
}

// Start mock if needed
$healthRaw = @file_get_contents($MOCK_BASE . '/api/v1/attendance/health');
$healthOk = false;
if ($healthRaw !== false) {
    $h = json_decode($healthRaw, true);
    $healthOk = !empty($h['success']);
}
if (!$healthOk) {
    $mockCmd = 'php -S ' . $MOCK_HOST . ':' . $MOCK_PORT . ' "' . $root . '/tests/hrms/postman_existing_mock_server.php"';
    if (stripos(PHP_OS, 'WIN') === 0) {
        proc_open('cmd /c start /B ' . $mockCmd . ' > NUL 2>&1', array(), $pipes, $root);
    } else {
        proc_open($mockCmd . ' > /tmp/postman_existing_mock.log 2>&1 &', array(), $pipes, $root);
    }
    sleep(2);
    $healthRaw = @file_get_contents($MOCK_BASE . '/api/v1/attendance/health');
    $h = json_decode((string) $healthRaw, true);
    if (empty($h['success'])) {
        fwrite(STDERR, "Mock server failed to start at {$MOCK_BASE}\n");
        exit(4);
    }
}
echo "Mock OK {$MOCK_BASE}\n";

putenv('ATTENDANCE_API_BASE_URL=' . $MOCK_BASE);
putenv('ATTENDANCE_API_TOKEN=');
putenv('ATTENDANCE_API_TIMEOUT=10');
$_ENV['ATTENDANCE_API_BASE_URL'] = $MOCK_BASE;
$_SERVER['ATTENDANCE_API_BASE_URL'] = $MOCK_BASE;

$model = new HRMSAttendanceModel();
$sync = $model->syncAttendanceApiEvents($BRAND_ID, array(
    'date' => $TEST_DATE,
    'branch_id' => $BRANCH_ID,
    'sync_mode' => 'manual',
    'limit' => 100,
));

echo "SYNC: " . json_encode(array(
    'success' => $sync['success'] ?? false,
    'message' => $sync['message'] ?? '',
    'data' => array(
        'rows_received' => $sync['data']['rows_received'] ?? null,
        'imported_count' => $sync['data']['imported_count'] ?? null,
        'updated_count' => $sync['data']['updated_count'] ?? null,
        'unmatched_count' => $sync['data']['unmatched_count'] ?? null,
        'failed_count' => $sync['data']['failed_count'] ?? null,
        'invalid_count' => $sync['data']['invalid_count'] ?? null,
        'acknowledged_count' => $sync['data']['acknowledged_count'] ?? null,
    ),
), JSON_PRETTY_PRINT) . "\n";

if (empty($sync['success'])) {
    fwrite(STDERR, "Sync failed.\n");
    exit(5);
}

$fetchIds = function ($sql) use ($db) {
    $ids = array();
    $res = $db->query($sql);
    if ($res === false) {
        echo "WARN SQL: " . $db->error . "\n";
        return $ids;
    }
    while ($row = $res->fetch_assoc()) {
        $ids[] = (int) $row['id'];
    }
    return $ids;
};

$manifest = array(
    'prefix' => $PREFIX,
    'test_date' => $TEST_DATE,
    'brand_id' => $BRAND_ID,
    'branch_id' => $BRANCH_ID,
    'mock_base' => $MOCK_BASE,
    'employees' => $payload['employees'],
    'event_uids' => array_map(function ($e) {
        return $e['event_uid'];
    }, $payload['events']),
    'created' => array(
        'hrms_attendance_punches' => $fetchIds(
            "SELECT id FROM hrms_attendance_punches WHERE brand_id={$BRAND_ID} AND user_id IN ({$idList}) AND (external_punch_id LIKE 'attendance_device_db_{$PREFIX}%' OR device_identifier='POSTMAN-MOCK-DEVICE-01')"
        ),
        'hrms_daily_attendance' => $fetchIds(
            "SELECT id FROM hrms_daily_attendance WHERE brand_id={$BRAND_ID} AND user_id IN ({$idList}) AND attendance_date='{$TEST_DATE}'"
        ),
        'hrms_external_attendance_imports' => $fetchIds(
            "SELECT id FROM hrms_external_attendance_imports WHERE brand_id={$BRAND_ID} AND external_record_id LIKE '{$PREFIX}%'"
        ),
        'hrms_monthly_attendance_summaries' => $fetchIds(
            "SELECT id FROM hrms_monthly_attendance_summaries WHERE brand_id={$BRAND_ID} AND user_id IN ({$idList}) AND attendance_month='" . date('Y-m-01', strtotime($TEST_DATE)) . "'"
        ),
        'hrms_external_device_mappings' => $fetchIds(
            "SELECT id FROM hrms_external_device_mappings WHERE brand_id={$BRAND_ID} AND external_device_id='POSTMAN-MOCK-DEVICE-01'"
        ),
        'hrms_external_attendance_sync_runs' => $fetchIds(
            "SELECT id FROM hrms_external_attendance_sync_runs WHERE brand_id={$BRAND_ID} AND source_code='attendance_device_db' ORDER BY id DESC LIMIT 10"
        ),
    ),
    'daily_rows' => array(),
    'sync_result' => $sync,
    'created_at' => date('c'),
    'note' => 'LEAVE for visual inspection. Run cleanup script only when user asks.',
);

$dailyRes = $db->query(
    "SELECT da.id, da.user_id, u.display_name, u.factor_user_id, da.check_in_at, da.check_out_at, da.work_minutes, da.late_minutes, da.early_leave_minutes, da.overtime_minutes, da.status, da.source, da.shift_id
     FROM hrms_daily_attendance da
     INNER JOIN hrms_users u ON u.id = da.user_id
     WHERE da.brand_id={$BRAND_ID} AND da.attendance_date='{$TEST_DATE}' AND da.user_id IN ({$idList})
     ORDER BY u.display_name"
);
while ($row = $dailyRes->fetch_assoc()) {
    $manifest['daily_rows'][] = $row;
    echo sprintf(
        "DAILY %s factor=%s in=%s out=%s work=%s late=%s ot=%s status=%s\n",
        $row['display_name'],
        $row['factor_user_id'],
        $row['check_in_at'],
        $row['check_out_at'] ?: 'NULL',
        $row['work_minutes'],
        $row['late_minutes'],
        $row['overtime_minutes'],
        $row['status']
    );
}

file_put_contents($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
echo "Manifest: {$manifestPath}\n";
echo "DO NOT CLEANUP YET — open Daily Attendance for {$TEST_DATE}\n";
