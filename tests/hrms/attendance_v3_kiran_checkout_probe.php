<?php
declare(strict_types=1);
$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) define('FCPATH', $root . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
use App\Services\HRMS\Attendance\AttendanceFacePunchService;
$match = array('matched'=>true,'attendance_user_id'=>2,'hrms_employee_id'=>3302,'face_distance'=>0.37,'recognized_at'=>date('c'));
try {
  $r = (new AttendanceFacePunchService())->record('BR26W3Z5V8AD','BH26NDX76FG5',1,'check_out',$match);
  echo 'CHECKOUT_OK ' . json_encode($r) . PHP_EOL;
} catch (Throwable $e) {
  echo 'CHECKOUT_FAIL ' . $e->getMessage() . PHP_EOL;
  exit(1);
}