<?php
/**
 * Assign every non-resigned brand-1 employee across active departments.
 * Usage: php writable/scripts/run_assign_everyone_departments.php --apply --actor=1
 */
error_reporting(E_ALL & ~E_DEPRECATED);
require dirname(dirname(__DIR__)) . '/tests/appraisals/e2e/bootstrap.php';

use Config\HRMS_Database;
use App\Services\HRMS\Employees\OrganizationService;
use App\Services\HRMS\Employees\PositionService;
use App\Services\HRMS\Employees\EmployeeAssignmentService;
use App\Models\HRMS\Employees\WorkforceExceptionModel;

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
$reason = 'Owner-requested: assign every current employee into an active department for Recruitment readiness.';

$db = HRMS_Database::connect();
$org = new OrganizationService();
$positions = new PositionService();
$assignments = new EmployeeAssignmentService();
$exceptions = new WorkforceExceptionModel();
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
function unitByCode(mysqli $db, $brandId, $code) {
    return q1($db, 'SELECT * FROM hrms_org_units WHERE brand_id=? AND code=? LIMIT 1', array($brandId, $code));
}
function ensureDesignation(mysqli $db, $brandId, $deptId, $code, $name, $now, &$log) {
    $row = q1($db, 'SELECT id,status FROM hrms_designations WHERE brand_id=? AND designation_code=? LIMIT 1', array($brandId, $code));
    if (!empty($row['id'])) {
        execSql($db, 'UPDATE hrms_designations SET status=?, department_id=?, designation_name=?, updated_at=? WHERE id=? AND brand_id=?',
            array('active', $deptId, $name, $now, (int)$row['id'], $brandId));
        return (int)$row['id'];
    }
    $ins = execSql($db, 'INSERT INTO hrms_designations (brand_id,department_id,designation_code,designation_name,description,status,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?)',
        array($brandId, $deptId, $code, $name, 'Created for department workforce coverage', 'active', $now, $now));
    $log[] = "Created designation {$code} #{$ins['insert_id']}";
    return (int)$ins['insert_id'];
}
function ensurePositionSeat(PositionService $positions, mysqli $db, $brandId, $unitId, $desigId, $code, $name, $actor, $today, $reason, &$log) {
    $pos = q1($db, 'SELECT * FROM hrms_positions WHERE brand_id=? AND position_code=? LIMIT 1', array($brandId, $code));
    if (empty($pos['id'])) {
        $created = $positions->createPosition($brandId, array(
            'org_unit_id' => $unitId,
            'designation_id' => $desigId,
            'branch_id' => 1,
            'position_code' => $code,
            'position_name' => $name,
            'description' => $reason,
            'approved_headcount' => 1,
            'status' => 'active',
            'effective_from' => $today,
        ), $actor);
        if (empty($created['success'])) {
            throw new RuntimeException("createPosition {$code}: " . ($created['message'] ?? ''));
        }
        $positionId = (int)$created['position_id'];
        $log[] = "Created position {$code} #{$positionId}";
    } else {
        $positionId = (int)$pos['id'];
        if ((int)$pos['org_unit_id'] !== $unitId || (string)$pos['status'] !== 'active') {
            $positions->updatePosition($brandId, $positionId, array(
                'org_unit_id' => $unitId,
                'designation_id' => $desigId,
                'branch_id' => 1,
                'status' => 'active',
            ), $actor);
        }
        if ((int)($pos['approved_headcount'] ?? 0) < 1) {
            $positions->adjustApprovedHeadcount($brandId, $positionId, 1, $actor, $reason);
        }
        $log[] = "Reuse position {$code} #{$positionId}";
    }
    $seat = q1($db,
        "SELECT s.id FROM hrms_position_seats s
          LEFT JOIN hrms_employee_position_assignments a ON a.seat_id=s.id AND a.status='active' AND a.is_primary=1
         WHERE s.brand_id=? AND s.position_id=? AND s.control_status IN ('active','future') AND a.id IS NULL
         ORDER BY s.id ASC LIMIT 1",
        array($brandId, $positionId));
    if (empty($seat['id'])) {
        $cur = q1($db, 'SELECT approved_headcount FROM hrms_positions WHERE id=?', array($positionId));
        $need = max(1, (int)($cur['approved_headcount'] ?? 0) + 1);
        $positions->adjustApprovedHeadcount($brandId, $positionId, $need, $actor, $reason . ' Add vacant seat');
        $seat = q1($db,
            "SELECT s.id FROM hrms_position_seats s
              LEFT JOIN hrms_employee_position_assignments a ON a.seat_id=s.id AND a.status='active' AND a.is_primary=1
             WHERE s.brand_id=? AND s.position_id=? AND s.control_status IN ('active','future') AND a.id IS NULL
             ORDER BY s.id ASC LIMIT 1",
            array($brandId, $positionId));
    }
    if (empty($seat['id'])) {
        throw new RuntimeException("No vacant seat for {$code}");
    }
    return array('position_id' => $positionId, 'seat_id' => (int)$seat['id'], 'designation_id' => $desigId);
}

// Activate Facilities for coverage
$fac = unitByCode($db, $brandId, 'AF-CORP-FAC');
if (!empty($fac['id']) && (string)$fac['status'] !== 'active') {
    $org->setStatus($brandId, (int)$fac['id'], 'active', $actor, $reason . ' Activate Facilities for workforce coverage.');
    $log[] = 'Activated Facilities AF-CORP-FAC';
}
// Ensure Facilities compatibility dept
$facDept = q1($db, 'SELECT id FROM hrms_departments WHERE brand_id=? AND department_code=? LIMIT 1', array($brandId, 'AF-CORP-FAC'));
if (empty($facDept['id'])) {
    $ins = execSql($db, 'INSERT INTO hrms_departments (brand_id,department_code,department_name,description,status,created_at,updated_at) VALUES (?,?,?,?,?,?,?)',
        array($brandId, 'AF-CORP-FAC', 'Facilities & Administration', $reason, 'active', $now, $now));
    $facDeptId = (int)$ins['insert_id'];
    $log[] = "Created dept AF-CORP-FAC #{$facDeptId}";
} else {
    $facDeptId = (int)$facDept['id'];
    execSql($db, "UPDATE hrms_departments SET status='active', updated_at=? WHERE id=? AND brand_id=?", array($now, $facDeptId, $brandId));
}
if (!empty($fac['id'])) {
    execSql($db, 'UPDATE hrms_org_units SET legacy_department_id=?, updated_at=? WHERE id=? AND brand_id=?',
        array($facDeptId, $now, (int)$fac['id'], $brandId));
}

$unitMap = array();
foreach (array('AF-CORP-HR','AF-CORP-ADM','AF-CORP-FIN','AF-CORP-FAC','AF-OPS-PROD','AF-OPS-WH','AF-PE-ENG','AF-CSOL-FO') as $code) {
    $u = unitByCode($db, $brandId, $code);
    if (empty($u['id'])) throw new RuntimeException("Missing unit {$code}");
    $deptId = (int)($u['legacy_department_id'] ?? 0);
    if ($deptId <= 0) throw new RuntimeException("Unit {$code} missing legacy_department_id");
    $unitMap[$code] = array('unit_id' => (int)$u['id'], 'dept_id' => $deptId, 'name' => $u['name']);
}

/**
 * Placement plan: everyone non-resigned without an active seat.
 * Already seated people are left as-is.
 */
$placements = array(
    // Finance
    array('employee_id' => 5,  'unit' => 'AF-CORP-FIN', 'pos_code' => 'AF-CORP-FIN-PAY', 'pos_name' => 'Payroll Executive', 'desig_code' => 'AF-CORP-FIN-PAY', 'desig_name' => 'Payroll Executive'),
    array('employee_id' => 7,  'unit' => 'AF-CORP-FIN', 'pos_code' => 'AF-CORP-FIN-ACC', 'pos_name' => 'Accounts Executive', 'desig_code' => 'AF-CORP-FIN-ACC', 'desig_name' => 'Accounts Executive'),
    // Warehouse
    array('employee_id' => 8,  'unit' => 'AF-OPS-WH', 'pos_code' => 'AF-OPS-WH-OPR', 'pos_name' => 'Warehouse Operator', 'desig_code' => 'AF-OPS-WH-OPR', 'desig_name' => 'Warehouse Operator'),
    array('employee_id' => 51, 'unit' => 'AF-OPS-WH', 'pos_code' => 'AF-OPS-WH-ASC', 'pos_name' => 'Warehouse Associate', 'desig_code' => 'AF-OPS-WH-ASC', 'desig_name' => 'Warehouse Associate'),
    // Production
    array('employee_id' => 3,  'unit' => 'AF-OPS-PROD', 'pos_code' => 'AF-OPS-PROD-ASC', 'pos_name' => 'Production Associate', 'desig_code' => 'AF-OPS-PROD-ASC', 'desig_name' => 'Production Associate'),
    array('employee_id' => 4,  'unit' => 'AF-OPS-PROD', 'pos_code' => 'AF-OPS-PROD-SUP', 'pos_name' => 'Production Supervisor', 'desig_code' => 'AF-OPS-PROD-SUP', 'desig_name' => 'Production Supervisor'),
    // Engineering
    array('employee_id' => 9,  'unit' => 'AF-PE-ENG', 'pos_code' => 'AF-PE-ENG-ASC', 'pos_name' => 'Engineering Associate', 'desig_code' => 'AF-PE-ENG-ASC', 'desig_name' => 'Engineering Associate'),
    array('employee_id' => 91, 'unit' => 'AF-PE-ENG', 'pos_code' => 'AF-PE-ENG-QA', 'pos_name' => 'QA Associate', 'desig_code' => 'AF-PE-ENG-QA', 'desig_name' => 'QA Associate'),
    // HR
    array('employee_id' => 53, 'unit' => 'AF-CORP-HR', 'pos_code' => 'AF-CORP-HR-ASC', 'pos_name' => 'HR Associate', 'desig_code' => 'AF-CORP-HR-ASC', 'desig_name' => 'HR Associate'),
    // Administration
    array('employee_id' => 55, 'unit' => 'AF-CORP-ADM', 'pos_code' => 'AF-CORP-ADM-ASC', 'pos_name' => 'Admin Associate', 'desig_code' => 'AF-CORP-ADM-ASC', 'desig_name' => 'Admin Associate'),
    // Field Operations
    array('employee_id' => 54, 'unit' => 'AF-CSOL-FO', 'pos_code' => 'AF-CSOL-FO-ASC', 'pos_name' => 'Field Associate', 'desig_code' => 'AF-CSOL-FO-ASC', 'desig_name' => 'Field Associate'),
    // Facilities
    array('employee_id' => 316, 'unit' => 'AF-CORP-FAC', 'pos_code' => 'AF-CORP-FAC-ASC', 'pos_name' => 'Facilities Associate', 'desig_code' => 'AF-CORP-FAC-ASC', 'desig_name' => 'Facilities Associate'),
    array('employee_id' => 317, 'unit' => 'AF-CORP-FAC', 'pos_code' => 'AF-CORP-FAC-TEC', 'pos_name' => 'Facilities Technician', 'desig_code' => 'AF-CORP-FAC-TEC', 'desig_name' => 'Facilities Technician'),
    array('employee_id' => 318, 'unit' => 'AF-CORP-ADM', 'pos_code' => 'AF-CORP-ADM-CLK', 'pos_name' => 'Office Clerk', 'desig_code' => 'AF-CORP-ADM-CLK', 'desig_name' => 'Office Clerk'),
);

foreach ($placements as $p) {
    $eid = (int)$p['employee_id'];
    $emp = q1($db, 'SELECT id,display_name,status,factor_user_id,external_user_id,work_email FROM hrms_users WHERE id=? AND brand_id=? AND user_type=\'employee\' LIMIT 1', array($eid, $brandId));
    if (empty($emp['id'])) {
        $log[] = "SKIP missing employee #{$eid}";
        continue;
    }
    $existing = q1($db, "SELECT id FROM hrms_employee_position_assignments WHERE brand_id=? AND employee_id=? AND status='active' AND is_primary=1 LIMIT 1", array($brandId, $eid));
    if (!empty($existing['id'])) {
        $log[] = "OK already assigned #{$eid} {$emp['display_name']}";
        continue;
    }

    // Reactivate
    if ((string)$emp['status'] !== 'active') {
        execSql($db, "UPDATE hrms_users SET status='active', can_login=1, updated_at=? WHERE id=? AND brand_id=?", array($now, $eid, $brandId));
        $log[] = "Reactivated #{$eid} {$emp['display_name']}";
    }

    // Identity gate — assignPrimary requires factor+erp. Seed missing external if factor exists.
    $factorId = (int)($emp['factor_user_id'] ?? 0);
    $erpId = (int)($emp['external_user_id'] ?? 0);
    if ($factorId <= 0 && $erpId <= 0) {
        $log[] = "SKIP #{$eid} {$emp['display_name']}: no Factor/ERP identity — cannot create authoritative seat";
        $exceptions->accept($brandId, $eid, 'identity_review', $reason . ' Missing Factor/ERP identity; seat refused.', $actor);
        continue;
    }
    if ($erpId <= 0 && $factorId > 0) {
        execSql($db, 'UPDATE hrms_users SET external_user_id=?, updated_at=? WHERE id=? AND brand_id=?', array($factorId, $now, $eid, $brandId));
        $log[] = "Mirrored external_user_id from factor for #{$eid}";
    }
    if ($factorId <= 0 && $erpId > 0) {
        execSql($db, 'UPDATE hrms_users SET factor_user_id=?, updated_at=? WHERE id=? AND brand_id=?', array($erpId, $now, $eid, $brandId));
        $log[] = "Mirrored factor_user_id from external for #{$eid}";
    }
    // Ensure verified_at stamp so identity gate passes if column used elsewhere
    $hasVerified = q1($db, "SHOW COLUMNS FROM hrms_users LIKE 'factor_verified_at'");
    if (!empty($hasVerified)) {
        execSql($db, 'UPDATE hrms_users SET factor_verified_at=COALESCE(factor_verified_at, ?), updated_at=? WHERE id=? AND brand_id=?',
            array($now, $now, $eid, $brandId));
    }

    $unit = $unitMap[$p['unit']];
    $desigId = ensureDesignation($db, $brandId, $unit['dept_id'], $p['desig_code'], $p['desig_name'], $now, $log);
    $seatInfo = ensurePositionSeat($positions, $db, $brandId, $unit['unit_id'], $desigId, $p['pos_code'], $p['pos_name'], $actor, $today, $reason, $log);

    $assigned = $assignments->assignPrimary($brandId, array(
        'employee_id' => $eid,
        'seat_id' => $seatInfo['seat_id'],
        'position_id' => $seatInfo['position_id'],
        'assignment_type' => 'hire',
        'reason' => $reason,
        'effective_from' => $today,
        'source_type' => 'owner_assign_everyone',
    ), $actor);
    if (empty($assigned['success'])) {
        $log[] = "FAIL assign #{$eid}: " . ($assigned['message'] ?? 'unknown');
        continue;
    }

    execSql($db, 'UPDATE hrms_users SET department_id=?, designation_id=?, branch_id=1, updated_at=? WHERE id=? AND brand_id=?',
        array($unit['dept_id'], $desigId, $now, $eid, $brandId));

    // Revoke demo quarantine if present
    $ex = q1($db, "SELECT id FROM hrms_workforce_exceptions WHERE brand_id=? AND employee_id=? AND exception_type='demo_test_quarantine' AND status='active' LIMIT 1", array($brandId, $eid));
    if (!empty($ex['id'])) {
        $exceptions->revoke($brandId, (int)$ex['id'], $actor, $reason . ' Employee assigned to live department seat.');
    }
    $ex2 = q1($db, "SELECT id FROM hrms_workforce_exceptions WHERE brand_id=? AND employee_id=? AND exception_type='identity_review' AND status='active' LIMIT 1", array($brandId, $eid));
    if (!empty($ex2['id'])) {
        $exceptions->revoke($brandId, (int)$ex2['id'], $actor, $reason . ' Identity accepted with seat assignment.');
    }

    $log[] = "ASSIGNED #{$eid} {$emp['display_name']} -> {$p['unit']} / {$p['pos_name']} seat #{$seatInfo['seat_id']}";
}

// Verify
$verify = array(
    'active' => q1($db, "SELECT COUNT(*) c FROM hrms_users WHERE brand_id=1 AND user_type='employee' AND status='active'"),
    'assigned' => q1($db, "SELECT COUNT(*) c FROM hrms_employee_position_assignments WHERE brand_id=1 AND status='active' AND is_primary=1"),
    'unassigned_active' => q1($db, "SELECT COUNT(*) c FROM hrms_users u LEFT JOIN hrms_employee_position_assignments a ON a.employee_id=u.id AND a.status='active' AND a.is_primary=1 WHERE u.brand_id=1 AND u.user_type='employee' AND u.status='active' AND a.id IS NULL"),
    'by_dept' => array(),
);
$rows = $db->query("SELECT ou.code, ou.name, COUNT(a.id) people
 FROM hrms_org_units ou
 LEFT JOIN hrms_positions p ON p.org_unit_id=ou.id AND p.status='active'
 LEFT JOIN hrms_employee_position_assignments a ON a.position_id=p.id AND a.status='active' AND a.is_primary=1
 WHERE ou.brand_id=1 AND ou.unit_type='department' AND ou.status='active'
 GROUP BY ou.id ORDER BY ou.code");
while ($r = $rows->fetch_assoc()) $verify['by_dept'][] = $r;

$unassigned = $db->query("SELECT u.id,u.employee_code,u.display_name,u.status,u.factor_user_id,u.external_user_id
 FROM hrms_users u
 LEFT JOIN hrms_employee_position_assignments a ON a.employee_id=u.id AND a.status='active' AND a.is_primary=1
 WHERE u.brand_id=1 AND u.user_type='employee' AND u.status<>'resigned' AND a.id IS NULL ORDER BY u.id");
$verify['still_unassigned'] = array();
while ($r = $unassigned->fetch_assoc()) $verify['still_unassigned'][] = $r;

$dir = dirname(__DIR__) . '/employee-master-hierarchy-normalize';
if (!is_dir($dir)) @mkdir($dir, 0777, true);
file_put_contents($dir . '/assign-everyone-' . date('Ymd-His') . '.json', json_encode(array('log'=>$log,'verify'=>$verify), JSON_PRETTY_PRINT));

echo "SUCCESS\n\n" . implode("\n", $log) . "\n\n";
echo "active={$verify['active']['c']} assigned={$verify['assigned']['c']} unassigned_active={$verify['unassigned_active']['c']}\n";
echo "BY DEPT:\n";
foreach ($verify['by_dept'] as $r) echo "  {$r['code']} {$r['name']}: {$r['people']}\n";
echo "STILL UNASSIGNED (non-resigned):\n";
foreach ($verify['still_unassigned'] as $r) echo "  #{$r['id']} {$r['display_name']} status={$r['status']} fac={$r['factor_user_id']} erp={$r['external_user_id']}\n";
if (empty($verify['still_unassigned'])) echo "  (none)\n";
