<?php
/** Disposable, local-only Employee Master offline creation proof. */
$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) { define('FCPATH', $root . DIRECTORY_SEPARATOR); }
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Services\HRMS\Employees\EmployeeProfileService;
use App\Models\HRMS\HRMSPayrollModel;
use App\Models\HRMS\HRMSAttendanceModel;
use App\Models\HRMS\HRMSEmployeeModel;
use Config\HRMS_Database;

if (!in_array('--write-fixture', $argv, true)) {
    echo "NOT RUN: pass --write-fixture to create and remove one OFFLINE-EMP-* employee.\n";
    exit(0);
}
$db = HRMS_Database::connect();
$key = 'OFFLINE-EMP-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
$employeeId = 0;
$pass = 0;
$fail = 0;
function offlineCheck(string $name, bool $ok): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    echo '[' . ($ok ? 'PASS' : 'FAIL') . '] ' . $name . PHP_EOL;
}
try {
    $org = $db->query("SELECT b.id branch_id,d.id department_id,g.id designation_id
        FROM hrms_branches b
        JOIN hrms_departments d ON d.brand_id=b.brand_id AND d.status='active'
        JOIN hrms_designations g ON g.brand_id=d.brand_id AND g.department_id=d.id AND g.status='active'
        WHERE b.brand_id=1 AND b.status='active' ORDER BY b.id,d.id,g.id LIMIT 1")->fetch_assoc();
    if (!$org) { throw new RuntimeException('No active brand-1 organization fixture context.'); }
    $result = (new EmployeeProfileService())->createEmployee(1, array(
        'employee_code' => $key,
        'first_name' => 'Offline',
        'last_name' => 'Fixture',
        'joining_date' => date('Y-m-d'),
        'employment_type' => 'full_time',
        'status' => 'active',
        'branch_id' => (int) $org['branch_id'],
        'department_id' => (int) $org['department_id'],
        'designation_id' => (int) $org['designation_id'],
    ));
    $employeeId = (int) ($result['employee_id'] ?? 0);
    offlineCheck('OFFLINE_CREATE', !empty($result['success']) && $employeeId > 0);
    if ($employeeId <= 0) { throw new RuntimeException((string) ($result['message'] ?? 'Creation failed.')); }
    $stmt = $db->prepare("SELECT id,employee_code,status,can_login,factor_user_id,external_user_id,work_email,mobile FROM hrms_users WHERE id=? AND brand_id=1 LIMIT 1");
    $stmt->bind_param('i', $employeeId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    offlineCheck('EMPLOYMENT_ACTIVE', (string) ($row['status'] ?? '') === 'active');
    offlineCheck('NO_DIGITAL_IDENTITY', empty($row['factor_user_id']) && empty($row['external_user_id']));
    offlineCheck('NO_LOGIN', (int) ($row['can_login'] ?? 1) === 0);
    offlineCheck('NO_CONTACT_REQUIRED', empty($row['work_email']) && empty($row['mobile']));
    $payroll = new HRMSPayrollModel();
    $method = new ReflectionMethod($payroll, 'getPayrollEligibleEmployees');
    $method->setAccessible(true);
    $eligible = $method->invoke($payroll, 1, date('Y-m-01'));
    $found = false;
    foreach ($eligible as $candidate) {
        if ((int) ($candidate['id'] ?? 0) === $employeeId) { $found = true; break; }
    }
    offlineCheck('PAYROLL_SOURCE_ELIGIBLE', $found);
    $attendance = (new HRMSAttendanceModel())->getManualAttendanceEmployees(array(
        'brand_id' => 1, 'date' => date('Y-m-d'), 'search' => $key, 'limit' => 10,
    ));
    $attendanceFound = false;
    foreach ($attendance as $candidate) {
        if ((int) ($candidate['user_id'] ?? 0) === $employeeId) { $attendanceFound = true; break; }
    }
    offlineCheck('MANUAL_ATTENDANCE_SOURCE_ELIGIBLE', $attendanceFound);
    $leave = (new HRMSEmployeeModel())->getEmployeeLeaveSnapshot(1, $employeeId);
    offlineCheck('LEAVE_SNAPSHOT_READABLE', is_array($leave));
} catch (Throwable $e) {
    offlineCheck('FIXTURE_EXECUTION', false);
    echo $e->getMessage() . PHP_EOL;
} finally {
    if ($employeeId > 0) {
        foreach (array(
            "DELETE FROM hrms_audit_logs WHERE brand_id=1 AND record_table IN ('hrms_users','users') AND record_id=" . $employeeId,
            'DELETE FROM hrms_user_roles WHERE brand_id=1 AND user_id=' . $employeeId,
            "DELETE FROM hrms_users WHERE id=" . $employeeId . " AND brand_id=1 AND employee_code='" . $db->real_escape_string($key) . "'",
        ) as $sql) { $db->query($sql); }
    }
    $stmt = $db->prepare('SELECT COUNT(*) total FROM hrms_users WHERE brand_id=1 AND employee_code=?');
    $stmt->bind_param('s', $key);
    $stmt->execute();
    $left = (int) $stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();
    offlineCheck('FIXTURE_CLEANUP', $left === 0);
}
echo json_encode(array('PASS' => $pass, 'FAIL' => $fail, 'run_key' => $key), JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($fail ? 1 : 0);
