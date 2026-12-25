<?php

/**
 * Attendance V3 local verification for brand BR26W3Z5V8AD / branch BH26NDX76FG5 / employee 3222.
 * Boots CodeIgniter and exercises services directly (authorized local demo only).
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

$passed = 0;
$failed = 0;
$results = array();

function v3check(string $label, bool $ok, string $evidence = ''): void
{
    global $passed, $failed, $results;
    $line = ($ok ? 'PASS' : 'FAIL') . ' ' . $label . ($evidence !== '' ? ' - ' . $evidence : '');
    echo $line . PHP_EOL;
    $results[] = array('ok' => $ok, 'label' => $label, 'evidence' => $evidence);
    $ok ? $passed++ : $failed++;
}

$brand = 'BR26W3Z5V8AD';
$branch = 'BH26NDX76FG5';
$employeeId = 3222;
$actorId = 1;
$wrongBrand = 'BRWRONG00001';

try {
    $db = \Config\Attendance_Database::ci();
    $tables = array('users', 'face_enrollments', 'face_templates', 'face_images', 'face_data', 'attendance_events', 'attendance_sessions', 'attendance_devices', 'hrms_face_enrollment_audit');
    $missing = array();
    foreach ($tables as $table) {
        if (!$db->tableExists($table)) {
            $missing[] = $table;
        }
    }
    v3check('V3 schema tables present', empty($missing), empty($missing) ? implode(',', $tables) : ('missing: ' . implode(',', $missing)));

    $device = $db->query(
        "SELECT id FROM attendance_devices WHERE brand_id = ? AND branch_id = ? AND device_uid = 'hrms-face-attendance' AND status = 'active' LIMIT 1",
        array($brand, $branch)
    )->getRowArray();
    v3check('Authorized face device seeded', (bool) $device, $device ? 'id=' . $device['id'] : 'missing');

    $maps = \Config\HRMS_Database::ci()->query(
        "SELECT COUNT(*) AS n FROM hrms_external_employee_mappings WHERE source_code = 'attendance_system'"
    )->getRowArray();
    v3check('Obsolete attendance mappings cleared before register', ((int) ($maps['n'] ?? -1)) === 0, 'count=' . (int) ($maps['n'] ?? -1));

    $registry = new \App\Services\HRMS\Attendance\AttendanceEmployeeRegistry();
    $registered = $registry->register($brand, $employeeId);
    v3check('1. Employee registration', !empty($registered['registered']) && (int) ($registered['attendance_user_id'] ?? 0) > 0,
        'attendance_user_id=' . (int) ($registered['attendance_user_id'] ?? 0));

    $attendanceUserId = (int) $registered['attendance_user_id'];
    $userRow = $db->query('SELECT brand_id, branch_id, hrms_employee_id, employee_code FROM users WHERE id = ?', array($attendanceUserId))->getRowArray();
    v3check('Fresh mapping uses Factor brand/branch + HRMS id',
        $userRow
        && (string) $userRow['brand_id'] === $brand
        && (string) $userRow['branch_id'] === $branch
        && (int) $userRow['hrms_employee_id'] === $employeeId
        && (string) $userRow['employee_code'] === 'HRMS-' . $employeeId,
        json_encode($userRow)
    );

    // Synthetic but valid-ish descriptors with small noise for 3 samples + matching probe.
    $base = array();
    for ($i = 0; $i < 128; $i++) {
        $base[$i] = sin($i * 0.17) * 0.35;
    }
    $samples = array();
    $storage = new \App\Services\HRMS\Attendance\AttendanceJpegStorage();
    for ($s = 0; $s < 3; $s++) {
        $descriptor = $base;
        for ($i = 0; $i < 128; $i++) {
            $descriptor[$i] += ($s + 1) * 0.0004 * (($i % 5) - 2);
        }
        if (!function_exists('imagecreatetruecolor')) {
            throw new RuntimeException('PHP GD is required for Attendance V3 JPEG enrollment verification.');
        }
        $img = imagecreatetruecolor(160, 160);
        $color = imagecolorallocate($img, 40 + ($s * 20), 90, 140);
        imagefilledrectangle($img, 0, 0, 159, 159, $color);
        ob_start();
        imagejpeg($img, null, 85);
        $jpegBytes = ob_get_clean();
        imagedestroy($img);
        if ($jpegBytes === false || $jpegBytes === '') {
            throw new RuntimeException('Unable to build synthetic JPEG fixture.');
        }
        $samples[] = array(
            'descriptor' => $descriptor,
            'image' => 'data:image/jpeg;base64,' . base64_encode($jpegBytes),
        );
    }

    $enrollment = new \App\Services\HRMS\Attendance\AttendanceFaceEnrollment();
    $enrolled = $enrollment->enroll($brand, $employeeId, $actorId, array(
        'samples' => $samples,
        'consent_confirmed' => true,
        'replace' => false,
    ));
    v3check('2. Three-sample JPEG enrollment', !empty($enrolled['face_enrolled']) && (int) ($enrolled['sample_count'] ?? 0) === 3,
        'enrollment_id=' . (int) ($enrolled['enrollment_id'] ?? 0));

    $imageRows = $db->query(
        'SELECT sample_index, relative_path, sha256, byte_size FROM face_images WHERE enrollment_id = ? ORDER BY sample_index',
        array((int) $enrolled['enrollment_id'])
    )->getResultArray();
    $filesOk = count($imageRows) === 3;
    foreach ($imageRows as $imageRow) {
        $abs = \App\Services\HRMS\Attendance\AttendanceJpegStorage::absolute((string) $imageRow['relative_path']);
        if (!is_file($abs) || (int) filesize($abs) <= 0) {
            $filesOk = false;
        }
    }
    v3check('3. Image file creation and database path', $filesOk,
        $filesOk ? $imageRows[0]['relative_path'] : 'missing files');

    $directory = $registry->directoryEntry($brand, $employeeId);
    $dirOk = !empty($directory['attendance']['registered'])
        && !empty($directory['face_enrollment']['enrolled'])
        && empty($directory['face_enrollment']['descriptor'] ?? null)
        && !isset($directory['templates']);
    v3check('4. Employee directory response', $dirOk,
        'attendance_user_id=' . (int) ($directory['attendance']['attendance_user_id'] ?? 0));

    $probe = $base;
    $recognition = (new \App\Services\HRMS\Attendance\AttendanceFaceTestService())->verify($brand, $branch, $probe);
    v3check('5. Face recognition', !empty($recognition['matched']) && (int) ($recognition['hrms_employee_id'] ?? 0) === $employeeId,
        'distance=' . (string) ($recognition['face_distance'] ?? 'n/a'));

    $punch = new \App\Services\HRMS\Attendance\AttendanceFacePunchService();
    $checkIn = $punch->record($brand, $branch, $actorId, 'check_in', $recognition);
    v3check('6. Check In', !empty($checkIn['saved']) && !empty($checkIn['created']) && !empty($checkIn['daily_updated']),
        (string) ($checkIn['message'] ?? ''));

    // Fresh recognition evidence for check-out.
    $recognitionOut = (new \App\Services\HRMS\Attendance\AttendanceFaceTestService())->verify($brand, $branch, $probe);
    $checkOut = $punch->record($brand, $branch, $actorId, 'check_out', $recognitionOut);
    v3check('7. Check Out', !empty($checkOut['saved']) && !empty($checkOut['created']) && !empty($checkOut['daily_updated']),
        (string) ($checkOut['message'] ?? ''));

    $dup = $punch->record($brand, $branch, $actorId, 'check_in', $recognitionOut);
    v3check('8. Duplicate punch rejection/idempotency', !empty($dup['saved']) && !empty($dup['duplicate']) && empty($dup['created']),
        (string) ($dup['message'] ?? ''));

    $wrongRejected = false;
    $wrongEvidence = '';
    try {
        $punch->record($wrongBrand, $branch, $actorId, 'check_in', $recognitionOut);
        $wrongEvidence = 'unexpectedly accepted';
    } catch (\Throwable $e) {
        $wrongRejected = true;
        $wrongEvidence = $e->getMessage();
    }
    v3check('9. Wrong-company access rejection', $wrongRejected, $wrongEvidence);

    $daily = \Config\HRMS_Database::ci()->query(
        "SELECT attendance_date, check_in_at, check_out_at, status, source
         FROM hrms_daily_attendance
         WHERE brand_id = ? AND user_id = ? AND attendance_date = CURDATE()
         LIMIT 1",
        array($brand, $employeeId)
    )->getRowArray();
    v3check('10. Daily Attendance synchronization',
        (bool) $daily && !empty($daily['check_in_at']) && !empty($daily['check_out_at']),
        $daily ? json_encode($daily) : 'daily row missing');

    $templates = $enrollment->encryptedTemplatesForBrand($brand, $branch);
    $encryptedOnly = !empty($templates)
        && strpos((string) ($templates[0]['descriptor_encrypted'] ?? ''), 'HRMSFACE1:') === 0
        && !isset($templates[0]['descriptor']);
    v3check('Encrypted template sync payload', $encryptedOnly, 'count=' . count($templates));

    $htaccess = is_file($root . '/files/attendance/.htaccess')
        && is_file($root . '/files/attendance/Face_Recognition/.htaccess');
    v3check('Protected Face_Recognition image storage present', $htaccess);

} catch (\Throwable $e) {
    v3check('Unexpected fatal during V3 verification', false, get_class($e) . ': ' . $e->getMessage());
}

echo PHP_EOL . "Passed: {$passed}  Failed: {$failed}" . PHP_EOL;
$reportPath = $root . '/docs/attendance_v3/AUTOMATED_TEST_RESULTS.txt';
@file_put_contents($reportPath, implode(PHP_EOL, array_map(static function ($r) {
    return ($r['ok'] ? 'PASS' : 'FAIL') . ' ' . $r['label'] . ($r['evidence'] !== '' ? ' - ' . $r['evidence'] : '');
}, $results)) . PHP_EOL . "Passed: {$passed}  Failed: {$failed}" . PHP_EOL);
exit($failed > 0 ? 1 : 0);
