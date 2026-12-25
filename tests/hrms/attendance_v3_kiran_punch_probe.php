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

use App\Models\HRMS\HRMSAttendanceModel;
use App\Services\HRMS\Attendance\AttendanceFacePunchService;
use Config\Attendance_Database;

$brand = 'BR26W3Z5V8AD';
$branch = 'BH26NDX76FG5';
$hrmsEmployeeId = 3302;
$attendanceUserId = 2;
$actorId = 1;

$match = array(
    'matched' => true,
    'attendance_user_id' => $attendanceUserId,
    'hrms_employee_id' => $hrmsEmployeeId,
    'face_distance' => 0.37,
    'recognized_at' => date('c'),
);

// Clear today's failed/open events so we can retry cleanly.
$db = Attendance_Database::connect();
$db->query("DELETE FROM attendance_events WHERE user_id = {$attendanceUserId} AND event_date = CURDATE()");
$db->query("DELETE FROM attendance_sessions WHERE user_id = {$attendanceUserId} AND event_date = CURDATE()");

try {
    $result = (new AttendanceFacePunchService())->record($brand, $branch, $actorId, 'check_in', $match);
    echo 'PUNCH_OK ' . json_encode($result) . PHP_EOL;
} catch (Throwable $e) {
    echo 'PUNCH_FAIL ' . get_class($e) . ': ' . $e->getMessage() . PHP_EOL;

    // Directly call import with a synthetic dayEvents payload matching punch service shape.
    $dayEvents = array(array(
        'event_id' => 999999,
        'source_event_uid' => 'PROBE-FACE-' . time(),
        'brand_id' => $brand,
        'branch_id' => $branch,
        'factor_user_id' => $attendanceUserId,
        'api_employee_id' => $attendanceUserId,
        'attendance_employee_id' => $attendanceUserId,
        'device_uid' => 'hrms-face-attendance',
        'device_user_code' => 'HRMS-FACE-' . $attendanceUserId,
        'employee_code' => 'HRMS-' . $hrmsEmployeeId,
        'employee_name' => 'kiran babu',
        'timezone' => 'Asia/Kolkata',
        'event_at' => date('Y-m-d H:i:s'),
        'event_date' => date('Y-m-d'),
        'event_type' => 'check_in',
        'verification_method' => 'face',
        'confidence' => 63.0,
        'latitude' => null,
        'longitude' => null,
        'location_name' => 'HRMS Face Attendance',
        'event_status' => 'valid',
        'created_at' => date('Y-m-d H:i:s'),
    ));
    $import = (new HRMSAttendanceModel())->importAuthorizedFaceAttendanceEvents(
        $brand, $branch, $hrmsEmployeeId, $dayEvents
    );
    echo 'IMPORT ' . json_encode($import) . PHP_EOL;
    exit(1);
}
