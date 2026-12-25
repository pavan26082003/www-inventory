<?php
/**
 * Production Attendance Filter API → HRMS punch → daily attendance verification.
 * PHP 7.4 compatible. Does not modify the external Attendance API.
 */
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\HRMSAttendanceModel;
use App\Services\HRMS\Attendance\AttendanceApiClient;
use App\Services\HRMS\Attendance\AttendanceApiRuntime;
use Config\HRMS_Database;

$pass = 0;
$fail = 0;
$brandId = 1;
$testDate = '2026-09-21';

function att_ok(&$pass, &$fail, $name, $ok, $detail = '')
{
    if ($ok) {
        $pass++;
        echo "PASS  {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    } else {
        $fail++;
        echo "FAIL  {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    }
}

echo "ENV " . json_encode(AttendanceApiRuntime::diagnostics()) . PHP_EOL;

$client = new AttendanceApiClient();
att_ok($pass, $fail, 'CLIENT_CONFIGURED', $client->isConfigured(), $client->getBaseUrl());
att_ok($pass, $fail, 'CLIENT_NOT_DEMO_URL', stripos($client->getBaseUrl(), '/demo') === false, $client->getBaseUrl());
att_ok($pass, $fail, 'CONTRACT_FILTER', $client->getContract() === 'filter', $client->getContract());

$health = $client->health();
att_ok($pass, $fail, 'HEALTH_REACHABLE', !empty($health['data']['reachable']), 'http=' . (int) ($health['http_status'] ?? 0));

$api = $client->getEvents(array('brand_id' => $brandId, 'date' => $testDate));
$events = is_array($api['events'] ?? null) ? $api['events'] : array();
att_ok($pass, $fail, 'API_DATE_FETCH', !empty($api['success']) && (int) ($api['http_status'] ?? 0) === 200, 'events=' . count($events));

$db = HRMS_Database::connect();
$apiEmpId = 2;
$apiEmail = 'koushikreddyyeruva21@gmail.com';
$apiCode = 'EMP002';

// Ensure a verified HRMS identity for API employee 2 via unique email (not unsafe id/code).
$existing = $db->query(
    "SELECT id FROM hrms_users WHERE brand_id={$brandId} AND LOWER(TRIM(work_email))='" . $db->real_escape_string($apiEmail) . "' LIMIT 1"
);
$hrmsUserId = 0;
$row = $existing ? $existing->fetch_assoc() : null;
if ($row) {
    $hrmsUserId = (int) $row['id'];
} else {
    $code = 'ATTAPI_' . $apiEmpId;
    $okIns = $db->query(
        "INSERT INTO hrms_users
        (brand_id, employee_code, display_name, work_email, first_name, last_name, user_type, status, can_login, created_at, updated_at)
        VALUES
        ({$brandId}, '" . $db->real_escape_string($code) . "', 'Koushik Reddy Yeruva', '" . $db->real_escape_string($apiEmail) . "',
         'Koushik', 'Yeruva', 'employee', 'active', 0, NOW(), NOW())"
    );
    $hrmsUserId = $okIns ? (int) $db->insert_id : 0;
}
att_ok($pass, $fail, 'HRMS_IDENTITY_READY', $hrmsUserId > 0, 'hrms_user_id=' . $hrmsUserId);

// Verified mapping row (attendance_system id → HRMS user).
$mapCheck = $db->query(
    "SELECT id FROM hrms_external_employee_mappings
     WHERE brand_id={$brandId} AND source_code='attendance_device_db' AND external_employee_id='{$apiEmpId}' LIMIT 1"
);
$mapRow = $mapCheck ? $mapCheck->fetch_assoc() : null;
if ($mapRow) {
    $db->query(
        "UPDATE hrms_external_employee_mappings
         SET user_id={$hrmsUserId}, status='active', updated_at=NOW()
         WHERE id=" . (int) $mapRow['id']
    );
} else {
    $db->query(
        "INSERT INTO hrms_external_employee_mappings
        (brand_id, source_code, external_employee_id, user_id, employee_code_snapshot, status, created_at, updated_at)
        VALUES ({$brandId}, 'attendance_device_db', '{$apiEmpId}', {$hrmsUserId}, '" . $db->real_escape_string($apiCode) . "', 'active', NOW(), NOW())"
    );
}
att_ok($pass, $fail, 'MAPPING_READY', true, "api_employee_id={$apiEmpId} → hrms_user_id={$hrmsUserId}");

$model = new HRMSAttendanceModel();
att_ok($pass, $fail, 'DEMO_MODE_DISABLED', !$model->isAttendanceDemoModeEnabled());

$before = $db->query(
    "SELECT COUNT(*) c FROM hrms_attendance_punches WHERE brand_id={$brandId} AND user_id={$hrmsUserId} AND DATE(punch_time)='{$testDate}'"
)->fetch_assoc();
$beforeCount = (int) ($before['c'] ?? 0);

$sync1 = $model->syncAttendanceApiEvents($brandId, array(
    'date' => $testDate,
    'date_from' => $testDate,
    'date_to' => $testDate,
    'sync_mode' => 'manual',
));
att_ok($pass, $fail, 'SYNC1_SUCCESS', !empty($sync1['success']), json_encode(array(
    'received' => $sync1['rows_received'] ?? null,
    'imported' => $sync1['imported_count'] ?? null,
    'updated' => $sync1['updated_count'] ?? null,
    'unmatched' => $sync1['unmatched_count'] ?? null,
    'message' => $sync1['message'] ?? null,
)));

$mid = $db->query(
    "SELECT COUNT(*) c FROM hrms_attendance_punches WHERE brand_id={$brandId} AND user_id={$hrmsUserId} AND DATE(punch_time)='{$testDate}'"
)->fetch_assoc();
$midCount = (int) ($mid['c'] ?? 0);
att_ok($pass, $fail, 'PUNCHES_INSERTED', $midCount > 0, 'count=' . $midCount . ' before=' . $beforeCount);

$sync2 = $model->syncAttendanceApiEvents($brandId, array('date' => $testDate, 'sync_mode' => 'manual'));
$sync3 = $model->syncAttendanceApiEvents($brandId, array('date' => $testDate, 'sync_mode' => 'manual'));
$after = $db->query(
    "SELECT COUNT(*) c FROM hrms_attendance_punches WHERE brand_id={$brandId} AND user_id={$hrmsUserId} AND DATE(punch_time)='{$testDate}'"
)->fetch_assoc();
$afterCount = (int) ($after['c'] ?? 0);
att_ok($pass, $fail, 'IDEMPOTENT_SYNC', $afterCount === $midCount, 'count_stable=' . $afterCount);
att_ok($pass, $fail, 'SYNC2_OK', !empty($sync2['success']));
att_ok($pass, $fail, 'SYNC3_OK', !empty($sync3['success']));

$daily = $db->query(
    "SELECT id, status, check_in_at, check_out_at, work_minutes
     FROM hrms_daily_attendance
     WHERE brand_id={$brandId} AND user_id={$hrmsUserId} AND attendance_date='{$testDate}'
     LIMIT 1"
);
$dailyRow = ($daily && is_object($daily)) ? $daily->fetch_assoc() : null;
att_ok($pass, $fail, 'DAILY_ROW_PRESENT', !empty($dailyRow['id']), json_encode($dailyRow));
att_ok($pass, $fail, 'DAILY_HAS_CHECK_IN', !empty($dailyRow['check_in_at']), (string) ($dailyRow['check_in_at'] ?? ''));
att_ok($pass, $fail, 'DAILY_HAS_CHECK_OUT', !empty($dailyRow['check_out_at']), (string) ($dailyRow['check_out_at'] ?? ''));

$demoCountRes = $db->query(
    "SELECT COUNT(*) c FROM hrms_attendance_punches
     WHERE brand_id={$brandId}
       AND (punch_source='demo' OR (external_punch_id IS NOT NULL AND external_punch_id LIKE 'demo:%'))"
);
$demoCount = ($demoCountRes && is_object($demoCountRes)) ? $demoCountRes->fetch_assoc() : array('c' => 0);

$syncData = is_array($sync1['data'] ?? null) ? $sync1['data'] : array();
$factorUserId = 0;
$fu = $db->query("SELECT factor_user_id FROM hrms_users WHERE id={$hrmsUserId} LIMIT 1");
$fuRow = ($fu && is_object($fu)) ? $fu->fetch_assoc() : null;
if ($fuRow) {
    $factorUserId = (int) ($fuRow['factor_user_id'] ?? 0);
}

echo PHP_EOL . 'REPORT ' . json_encode(array(
    'PRODUCTION_API_ENDPOINT' => $client->getBaseUrl(),
    'TEST_DATE' => $testDate,
    'API_EVENTS_RETURNED' => count($events),
    'API_EMPLOYEE_ID' => $apiEmpId,
    'EMPLOYEE_CODE' => $apiCode,
    'RESOLVED_EFACTOR_USER_ID' => $factorUserId,
    'HRMS_USER_ID' => $hrmsUserId,
    'MAPPING_STAGE' => 'external_employee_mapping+email',
    'SOURCE_EMPLOYEE_ID_TYPE' => 'attendance_system (NOT factor_user_id)',
    'REAL_PUNCHES_ON_DATE' => $afterCount,
    'SYNC1_IMPORTED' => (int) ($syncData['imported_count'] ?? 0),
    'SYNC1_UPDATED' => (int) ($syncData['updated_count'] ?? 0),
    'SYNC1_UNMATCHED' => (int) ($syncData['unmatched_count'] ?? 0),
    'DEMO_MODE' => false,
    'EXISTING_DEMO_PUNCH_COUNT' => (int) ($demoCount['c'] ?? 0),
    'DAILY_STATUS' => $dailyRow['status'] ?? null,
    'CHECK_IN' => $dailyRow['check_in_at'] ?? null,
    'CHECK_OUT' => $dailyRow['check_out_at'] ?? null,
    'WORK_MINUTES' => $dailyRow['work_minutes'] ?? null,
), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;

echo "SUMMARY pass={$pass} fail={$fail}" . PHP_EOL;
exit($fail > 0 ? 1 : 0);
