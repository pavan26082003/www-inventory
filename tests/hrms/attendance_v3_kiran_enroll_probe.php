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

use App\Services\HRMS\Attendance\AttendanceEmployeeRegistry;
use App\Services\HRMS\Attendance\AttendanceFaceEnrollment;
use App\Services\HRMS\Attendance\AttendanceJpegStorage;
use Config\Attendance_Database;

$brand = 'BR26W3Z5V8AD';
$employeeId = 3302;
$actorId = 1;

echo "GD=" . (extension_loaded('gd') ? 'yes' : 'no') . PHP_EOL;
echo "OpenSSL=" . (extension_loaded('openssl') ? 'yes' : 'no') . PHP_EOL;
echo "root=" . AttendanceJpegStorage::root() . PHP_EOL;

try {
    $status = (new AttendanceEmployeeRegistry())->status($brand, $employeeId);
    echo "status=" . json_encode($status) . PHP_EOL;
} catch (Throwable $e) {
    echo 'STATUS_FAIL ' . get_class($e) . ': ' . $e->getMessage() . PHP_EOL;
    exit(1);
}

$base = array();
for ($i = 0; $i < 128; $i++) {
    $base[$i] = sin(($i + 17) * 0.19) * 0.31;
}
$samples = array();
for ($s = 0; $s < 3; $s++) {
    $descriptor = $base;
    for ($i = 0; $i < 128; $i++) {
        $descriptor[$i] += ($s + 1) * 0.0004 * (($i % 5) - 2);
    }
    $img = imagecreatetruecolor(160, 160);
    imagefilledrectangle($img, 0, 0, 159, 159, imagecolorallocate($img, 60 + $s * 10, 100, 150));
    ob_start();
    imagejpeg($img, null, 85);
    $bytes = ob_get_clean();
    imagedestroy($img);
    $samples[] = array(
        'descriptor' => $descriptor,
        'image' => 'data:image/jpeg;base64,' . base64_encode($bytes),
    );
}

try {
    $result = (new AttendanceFaceEnrollment())->enroll($brand, $employeeId, $actorId, array(
        'samples' => $samples,
        'consent_confirmed' => true,
        'replace' => true,
    ));
    echo 'ENROLL_OK ' . json_encode($result) . PHP_EOL;
} catch (Throwable $e) {
    echo 'ENROLL_FAIL ' . get_class($e) . ': ' . $e->getMessage() . PHP_EOL;
    echo $e->getFile() . ':' . $e->getLine() . PHP_EOL;
    echo $e->getTraceAsString() . PHP_EOL;
    exit(1);
}

$row = Attendance_Database::ci()->query(
    'SELECT id, relative_path FROM face_images WHERE user_id = 2 ORDER BY id DESC LIMIT 3'
)->getResultArray();
echo 'images=' . json_encode($row) . PHP_EOL;
exit(0);
