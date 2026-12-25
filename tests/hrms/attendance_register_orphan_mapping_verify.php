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
use Config\Attendance_Database;
use Config\HRMS_Database;

$brand = 'BR26W3Z5V8AD';
$employeeId = 3222;
$orphanExternal = '999999';
$passed = 0;
$failed = 0;

function check(string $label, bool $ok, string $evidence = ''): void
{
    global $passed, $failed;
    echo ($ok ? 'PASS' : 'FAIL') . ' ' . $label . ($evidence !== '' ? ' - ' . $evidence : '') . PHP_EOL;
    $ok ? $passed++ : $failed++;
}

$hr = HRMS_Database::ci();
$att = Attendance_Database::ci();
$original = $hr->query(
    "SELECT id, external_employee_id, status FROM hrms_external_employee_mappings
     WHERE brand_id = ? AND source_code = 'attendance_system' AND user_id = ? AND status = 'active' LIMIT 1",
    array($brand, $employeeId)
)->getRowArray();
$eventsBefore = (int) ($att->query('SELECT COUNT(*) AS c FROM attendance_events')->getRowArray()['c'] ?? 0);
$usersBefore = (int) ($att->query('SELECT COUNT(*) AS c FROM users WHERE hrms_employee_id = ?', array($employeeId))->getRowArray()['c'] ?? 0);
$native = $att->query(
    'SELECT id, employee_code FROM users WHERE brand_id = ? AND hrms_employee_id = ? LIMIT 1',
    array($brand, $employeeId)
)->getRowArray();

check('Fixture has one active mapping and one Attendance user', $original && $native && $usersBefore === 1, 'map=' . (string) ($original['external_employee_id'] ?? '') . ' user=' . (string) ($native['id'] ?? ''));

if ($original && $native) {
    $mapId = (int) $original['id'];
    $hr->table('hrms_external_employee_mappings')->where('id', $mapId)->update(array(
        'external_employee_id' => $orphanExternal,
        'updated_at' => date('Y-m-d H:i:s'),
    ));
    try {
        $registry = new AttendanceEmployeeRegistry();
        $before = $registry->status($brand, $employeeId);
        check('Status treats a missing Attendance user as not registered', empty($before['registered']) && ($before['status'] ?? '') === 'not_registered');
        $after = $registry->register($brand, $employeeId);
        check('Register relinks the existing Attendance user', !empty($after['registered']) && (int) ($after['attendance_user_id'] ?? 0) === (int) $native['id']);
        $active = $hr->query(
            "SELECT external_employee_id FROM hrms_external_employee_mappings
             WHERE brand_id = ? AND source_code = 'attendance_system' AND user_id = ? AND status = 'active'",
            array($brand, $employeeId)
        )->getResultArray();
        $stale = $hr->query(
            'SELECT status FROM hrms_external_employee_mappings WHERE id = ? LIMIT 1',
            array($mapId)
        )->getRowArray();
        check('Stale mapping is inactive and one active mapping points at the real user', count($active) === 1 && (string) $active[0]['external_employee_id'] === (string) $native['id'] && ($stale['status'] ?? '') === 'inactive');
        $usersAfter = (int) ($att->query('SELECT COUNT(*) AS c FROM users WHERE hrms_employee_id = ?', array($employeeId))->getRowArray()['c'] ?? 0);
        $eventsAfter = (int) ($att->query('SELECT COUNT(*) AS c FROM attendance_events')->getRowArray()['c'] ?? 0);
        check('No Attendance user or punch was deleted or duplicated', $usersAfter === 1 && $eventsAfter === $eventsBefore, "users {$usersBefore}->{$usersAfter} events {$eventsBefore}->{$eventsAfter}");
    } catch (Throwable $e) {
        check('Register repair', false, get_class($e) . ': ' . $e->getMessage());
    } finally {
        $hr->query(
            "DELETE FROM hrms_external_employee_mappings
             WHERE brand_id = ? AND source_code = 'attendance_system' AND user_id = ? AND id <> ? AND status = 'active'",
            array($brand, $employeeId, $mapId)
        );
        $hr->table('hrms_external_employee_mappings')->where('id', $mapId)->update(array(
            'external_employee_id' => (string) $original['external_employee_id'],
            'status' => 'active',
            'updated_at' => date('Y-m-d H:i:s'),
        ));
    }
    $restored = $hr->query(
        "SELECT COUNT(*) AS c FROM hrms_external_employee_mappings
         WHERE brand_id = ? AND source_code = 'attendance_system' AND user_id = ? AND status = 'active' AND external_employee_id = ?",
        array($brand, $employeeId, (string) $original['external_employee_id'])
    )->getRowArray();
    check('Local mapping restored after the test', (int) ($restored['c'] ?? 0) === 1);
}

echo PHP_EOL . "Passed: {$passed}  Failed: {$failed}" . PHP_EOL;
exit($failed > 0 ? 1 : 0);
