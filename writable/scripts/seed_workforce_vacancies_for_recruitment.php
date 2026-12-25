<?php
/**
 * Seed recruitable vacancies + active workforce plans for Recruitment testing.
 * Usage: php writable/scripts/seed_workforce_vacancies_for_recruitment.php --apply --actor=1
 */
error_reporting(E_ALL & ~E_DEPRECATED);
require dirname(dirname(__DIR__)) . '/tests/appraisals/e2e/bootstrap.php';

use Config\HRMS_Database;
use App\Services\HRMS\Employees\PositionService;

$args = array_slice($argv, 1);
if (!in_array('--apply', $args, true)) {
    fwrite(STDERR, "Pass --apply\n");
    exit(2);
}
$actor = 1;
foreach ($args as $arg) {
    if (strpos($arg, '--actor=') === 0) {
        $actor = (int) substr($arg, 8);
    }
}

$brandId = 1;
$now = date('Y-m-d H:i:s');
$today = date('Y-m-d');
$reason = 'Seed recruitable vacancies and active workforce plans for Recruitment testing.';

$db = HRMS_Database::connect();
$positions = new PositionService();
$log = array();

function q1(mysqli $db, $sql, $binds = array()) {
    $stmt = $db->prepare($sql);
    if (!$stmt) throw new RuntimeException($db->error);
    if ($binds) {
        $types = '';
        foreach ($binds as $b) $types .= is_int($b) ? 'i' : 's';
        $refs = array($types);
        foreach ($binds as $k => $v) $refs[] = &$binds[$k];
        call_user_func_array(array($stmt, 'bind_param'), $refs);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    return $row ?: array();
}
function execSql(mysqli $db, $sql, $binds = array()) {
    $stmt = $db->prepare($sql);
    if (!$stmt) throw new RuntimeException($db->error);
    if ($binds) {
        $types = '';
        foreach ($binds as $b) $types .= is_int($b) ? 'i' : 's';
        $refs = array($types);
        foreach ($binds as $k => $v) $refs[] = &$binds[$k];
        call_user_func_array(array($stmt, 'bind_param'), $refs);
    }
    if (!$stmt->execute()) {
        $err = $stmt->error; $stmt->close(); throw new RuntimeException($err);
    }
    $id = (int) $db->insert_id;
    $aff = (int) $stmt->affected_rows;
    $stmt->close();
    return array('insert_id' => $id, 'affected' => $aff);
}

// Position codes to open +1 vacant seat (approved = filled + 1)
$openVacancyOn = array(
    'AF-CORP-HR-EXE',
    'AF-CORP-HR-ASC',
    'AF-PE-IOTSE',
    'AF-OPS-OTL',
    'AF-OPS-WH-OPR',
    'AF-CORP-FIN-PAY',
    'AF-CSOL-FE',
    'AF-CORP-ADM-ASC',
);

foreach ($openVacancyOn as $code) {
    $pos = q1($db, 'SELECT id, approved_headcount, position_name FROM hrms_positions WHERE brand_id=? AND position_code=? LIMIT 1', array($brandId, $code));
    if (empty($pos['id'])) {
        $log[] = "SKIP missing position {$code}";
        continue;
    }
    $filled = q1($db, "SELECT COUNT(*) c FROM hrms_employee_position_assignments WHERE brand_id=? AND position_id=? AND status='active' AND is_primary=1", array($brandId, (int)$pos['id']));
    $filledN = (int) ($filled['c'] ?? 0);
    $target = $filledN + 1;
    $current = (int) ($pos['approved_headcount'] ?? 0);
    if ($current >= $target) {
        $log[] = "OK {$code} already has spare capacity (appr={$current}, filled={$filledN})";
        continue;
    }
    $res = $positions->adjustApprovedHeadcount($brandId, (int)$pos['id'], $target, $actor, $reason);
    $log[] = "Vacancy {$code}: headcount {$current}->{$target} " . (!empty($res['success']) ? 'ok' : ($res['message'] ?? 'fail'));
}

// Active workforce plans for Recruitment (legacy authority still in force)
// planned = current active in that dept+desig + 1 vacancy
$planSpecs = array(
    array('dept_code' => 'AF-CORP-HR', 'desig_code' => 'AF-CORP-HR-EXE', 'extra' => 1),
    array('dept_code' => 'AF-CORP-HR', 'desig_code' => 'AF-CORP-HR-ASC', 'extra' => 1),
    array('dept_code' => 'AF-PE-ENG', 'desig_code' => 'AF-PE-IOTSE', 'extra' => 1),
    array('dept_code' => 'AF-OPS-PROD', 'desig_code' => 'AF-OPS-OTL', 'extra' => 1),
    array('dept_code' => 'AF-OPS-WH', 'desig_code' => 'AF-OPS-WH-OPR', 'extra' => 1),
    array('dept_code' => 'AF-CORP-FIN', 'desig_code' => 'AF-CORP-FIN-PAY', 'extra' => 1),
    array('dept_code' => 'AF-CSOL-FO', 'desig_code' => 'AF-CSOL-FE', 'extra' => 1),
    array('dept_code' => 'AF-CORP-ADM', 'desig_code' => 'AF-CORP-ADM-ASC', 'extra' => 1),
);

$branchId = 1;
foreach ($planSpecs as $spec) {
    $dept = q1($db, 'SELECT id FROM hrms_departments WHERE brand_id=? AND department_code=? AND status=\'active\' LIMIT 1', array($brandId, $spec['dept_code']));
    $desig = q1($db, 'SELECT id FROM hrms_designations WHERE brand_id=? AND designation_code=? AND status=\'active\' LIMIT 1', array($brandId, $spec['desig_code']));
    if (empty($dept['id']) || empty($desig['id'])) {
        $log[] = "SKIP plan {$spec['dept_code']}/{$spec['desig_code']} — missing masters";
        continue;
    }
    $deptId = (int) $dept['id'];
    $desigId = (int) $desig['id'];
    $active = q1($db, "SELECT COUNT(*) c FROM hrms_users WHERE brand_id=? AND user_type='employee' AND status='active' AND department_id=? AND designation_id=?",
        array($brandId, $deptId, $desigId));
    $planned = (int) ($active['c'] ?? 0) + (int) $spec['extra'];
    $existing = q1($db, "SELECT id FROM hrms_headcount_plans WHERE brand_id=? AND department_id=? AND designation_id=? AND employment_type='full_time' LIMIT 1",
        array($brandId, $deptId, $desigId));
    if (!empty($existing['id'])) {
        execSql($db, "UPDATE hrms_headcount_plans SET planned_headcount=?, required_headcount=?, minimum_headcount=?, status='active', branch_id=?, notes=?, updated_at=?, updated_by_user_id=? WHERE id=? AND brand_id=?",
            array($planned, $planned, max(1, $planned - 1), $branchId, $reason, $now, $actor, (int)$existing['id'], $brandId));
        $log[] = "Updated plan #{$existing['id']} {$spec['dept_code']}/{$spec['desig_code']} planned={$planned}";
    } else {
        $ins = execSql($db, "INSERT INTO hrms_headcount_plans (brand_id,branch_id,department_id,designation_id,employment_type,required_headcount,minimum_headcount,planned_headcount,effective_from,status,notes,created_by_user_id,updated_by_user_id,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
            array($brandId, $branchId, $deptId, $desigId, 'full_time', $planned, max(1, $planned - 1), $planned, $today, 'active', $reason, $actor, $actor, $now, $now));
        $log[] = "Created plan #{$ins['insert_id']} {$spec['dept_code']}/{$spec['desig_code']} planned={$planned}";
    }
}

// Keep legacy junk plan inactive
execSql($db, "UPDATE hrms_headcount_plans SET status='inactive', updated_at=? WHERE id=1 AND brand_id=?", array($now, $brandId));

$vac = q1($db, "SELECT COUNT(*) c FROM hrms_position_seats s
 LEFT JOIN hrms_employee_position_assignments a ON a.seat_id=s.id AND a.status='active' AND a.is_primary=1
 WHERE s.brand_id=? AND s.control_status IN ('active','future') AND a.id IS NULL", array($brandId));
$plans = q1($db, "SELECT COUNT(*) c FROM hrms_headcount_plans WHERE brand_id=? AND status='active'", array($brandId));

echo "SUCCESS\n" . implode("\n", $log) . "\n\n";
echo "vacant_seats={$vac['c']} active_plans={$plans['c']}\n";
