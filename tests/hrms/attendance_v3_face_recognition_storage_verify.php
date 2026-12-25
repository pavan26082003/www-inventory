<?php

/**
 * Verify Attendance V3 JPEG root is files/attendance/Face_Recognition/
 * without rebuilding attendance_db. Uses brand BR26W3Z5V8AD / employee 3222 / attendance user 1.
 */

declare(strict_types=1);

$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) {
    define('FCPATH', $root . DIRECTORY_SEPARATOR);
}
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Services\HRMS\Attendance\AttendanceEmployeeRegistry;
use App\Services\HRMS\Attendance\AttendanceFaceEnrollment;
use App\Services\HRMS\Attendance\AttendanceFacePunchService;
use App\Services\HRMS\Attendance\AttendanceFaceTestService;
use App\Services\HRMS\Attendance\AttendanceJpegStorage;
use Config\Attendance_Database;
use Config\HRMS_Database;

$passed = 0;
$failed = 0;
$results = array();

function frCheck(string $label, bool $ok, string $evidence = ''): void
{
    global $passed, $failed, $results;
    $line = ($ok ? 'PASS' : 'FAIL') . ' ' . $label . ($evidence !== '' ? ' - ' . $evidence : '');
    echo $line . PHP_EOL;
    $results[] = $line;
    $ok ? $passed++ : $failed++;
}

$brand = 'BR26W3Z5V8AD';
$branch = 'BH26NDX76FG5';
$employeeId = 3222;
$attendanceUserId = 1;
$actorId = 1;

try {
    $storageRoot = str_replace('\\', '/', AttendanceJpegStorage::root());
    frCheck(
        'Storage root is Face_Recognition',
        substr($storageRoot, -strlen('/files/attendance/Face_Recognition')) === '/files/attendance/Face_Recognition',
        $storageRoot
    );

    $db = Attendance_Database::ci();
    $user = $db->query(
        'SELECT id, brand_id, branch_id, hrms_employee_id, profile_photo_relpath FROM users WHERE id = ? LIMIT 1',
        array($attendanceUserId)
    )->getRowArray();
    frCheck(
        'Attendance user 1 maps to HRMS 3222',
        (bool) $user
        && (int) ($user['hrms_employee_id'] ?? 0) === $employeeId
        && (string) ($user['brand_id'] ?? '') === $brand
        && (string) ($user['branch_id'] ?? '') === $branch,
        json_encode($user)
    );

    $images = $db->query(
        'SELECT id, relative_path, sample_index FROM face_images WHERE user_id = ? ORDER BY sample_index',
        array($attendanceUserId)
    )->getResultArray();
    frCheck('Existing enrollment image rows present', count($images) === 3, 'count=' . count($images));

    $allResolved = true;
    foreach ($images as $image) {
        $rel = (string) $image['relative_path'];
        if (strpos($rel, 'Face_Recognition/') === 0 || preg_match('#[A-Za-z]:\\\\#', $rel)) {
            $allResolved = false;
            break;
        }
        $abs = AttendanceJpegStorage::absolute($rel);
        if (!is_file($abs) || strpos(str_replace('\\', '/', $abs), '/files/attendance/Face_Recognition/') === false) {
            $allResolved = false;
            break;
        }
    }
    frCheck('Existing enrollment images resolve under Face_Recognition', $allResolved,
        !empty($images) ? (string) $images[0]['relative_path'] : 'none');

    $enroll = new AttendanceFaceEnrollment();
    $path = $enroll->faceImagePath($brand, $employeeId, 1);
    frCheck('Protected face-image path resolves', $path !== '' && is_file($path), $path);

    // Profile photo write under Face_Recognition.
    $img = imagecreatetruecolor(120, 120);
    imagefilledrectangle($img, 0, 0, 119, 119, imagecolorallocate($img, 20, 120, 80));
    $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'att_v3_profile_' . getmypid() . '.jpg';
    imagejpeg($img, $tmp, 85);
    imagedestroy($img);
    $registry = new AttendanceEmployeeRegistry();
    $photoStatus = $registry->savePhoto($brand, $employeeId, $tmp, 'image/jpeg');
    @unlink($tmp);
    $photoAbs = $registry->photoPath($brand, $employeeId);
    frCheck(
        'Employee profile photo uses Face_Recognition',
        !empty($photoStatus['has_photo'])
        && $photoAbs !== ''
        && strpos(str_replace('\\', '/', $photoAbs), '/files/attendance/Face_Recognition/') !== false,
        $photoAbs
    );

    // Fresh enrollment JPEG write under Face_Recognition (replace existing).
    $base = array();
    for ($i = 0; $i < 128; $i++) {
        $base[$i] = cos($i * 0.13) * 0.33;
    }
    $samples = array();
    for ($s = 0; $s < 3; $s++) {
        $descriptor = $base;
        for ($i = 0; $i < 128; $i++) {
            $descriptor[$i] += ($s + 1) * 0.00035 * (($i % 7) - 3);
        }
        $frame = imagecreatetruecolor(160, 160);
        imagefilledrectangle($frame, 0, 0, 159, 159, imagecolorallocate($frame, 50 + $s * 15, 70, 160));
        ob_start();
        imagejpeg($frame, null, 85);
        $bytes = ob_get_clean();
        imagedestroy($frame);
        $samples[] = array(
            'descriptor' => $descriptor,
            'image' => 'data:image/jpeg;base64,' . base64_encode($bytes),
        );
    }
    $meta = $enroll->enroll($brand, $employeeId, $actorId, array(
        'samples' => $samples,
        'consent_confirmed' => true,
        'replace' => true,
    ));
    $newImages = $db->query(
        'SELECT relative_path FROM face_images WHERE enrollment_id = ? ORDER BY sample_index',
        array((int) $meta['enrollment_id'])
    )->getResultArray();
    $newOk = !empty($meta['face_enrolled']) && count($newImages) === 3;
    foreach ($newImages as $row) {
        $abs = AttendanceJpegStorage::absolute((string) $row['relative_path']);
        if (!is_file($abs) || strpos(str_replace('\\', '/', $abs), '/files/attendance/Face_Recognition/') === false) {
            $newOk = false;
        }
    }
    frCheck('New enrollment JPEGs created under Face_Recognition', $newOk,
        !empty($newImages) ? (string) $newImages[0]['relative_path'] : 'none');

    $recognition = (new AttendanceFaceTestService())->verify($brand, $branch, $base);
    frCheck('Face recognition still works', !empty($recognition['matched']) && (int) ($recognition['hrms_employee_id'] ?? 0) === $employeeId,
        'distance=' . (string) ($recognition['face_distance'] ?? 'n/a'));

    $punch = new AttendanceFacePunchService();
    // Clear today's events for a clean punch sequence without schema rebuild.
    $db->query(
        "DELETE FROM attendance_events WHERE user_id = ? AND event_date = CURDATE()",
        array($attendanceUserId)
    );
    $db->query(
        "DELETE FROM attendance_sessions WHERE user_id = ? AND event_date = CURDATE()",
        array($attendanceUserId)
    );
    HRMS_Database::ci()->query(
        "DELETE FROM hrms_daily_attendance WHERE brand_id = ? AND user_id = ? AND attendance_date = CURDATE() AND source = 'device'",
        array($brand, $employeeId)
    );

    $checkIn = $punch->record($brand, $branch, $actorId, 'check_in', $recognition);
    frCheck('Check In still works', !empty($checkIn['saved']) && !empty($checkIn['created']) && !empty($checkIn['daily_updated']),
        (string) ($checkIn['message'] ?? ''));

    $recognitionOut = (new AttendanceFaceTestService())->verify($brand, $branch, $base);
    $checkOut = $punch->record($brand, $branch, $actorId, 'check_out', $recognitionOut);
    frCheck('Check Out still works', !empty($checkOut['saved']) && !empty($checkOut['created']) && !empty($checkOut['daily_updated']),
        (string) ($checkOut['message'] ?? ''));

    $daily = HRMS_Database::ci()->query(
        "SELECT check_in_at, check_out_at FROM hrms_daily_attendance
         WHERE brand_id = ? AND user_id = ? AND attendance_date = CURDATE() LIMIT 1",
        array($brand, $employeeId)
    )->getRowArray();
    frCheck(
        'Daily Attendance synchronization remains correct',
        (bool) $daily && !empty($daily['check_in_at']) && !empty($daily['check_out_at']),
        json_encode($daily)
    );

    $htaccess = is_file($root . '/files/attendance/.htaccess')
        && is_file($root . '/files/attendance/Face_Recognition/.htaccess');
    frCheck('Direct public access protection files present', $htaccess);

    // Quick HTTP deny probe for direct URL (best-effort; Apache may or may not be up).
    $directUrl = 'http://localhost/files/attendance/Face_Recognition/' . (string) $newImages[0]['relative_path'];
    $ch = curl_init($directUrl);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_NOBODY => true,
    ));
    curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    frCheck('Direct public URL denied or blocked', in_array($code, array(403, 404, 0), true), 'HTTP ' . $code);

} catch (\Throwable $e) {
    frCheck('Unexpected fatal', false, get_class($e) . ': ' . $e->getMessage());
}

echo PHP_EOL . "Passed: {$passed}  Failed: {$failed}" . PHP_EOL;
@file_put_contents(
    $root . '/docs/attendance_v3/FACE_RECOGNITION_STORAGE_TEST_RESULTS.txt',
    implode(PHP_EOL, $results) . PHP_EOL . "Passed: {$passed}  Failed: {$failed}" . PHP_EOL
);
exit($failed > 0 ? 1 : 0);
