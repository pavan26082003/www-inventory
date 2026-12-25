<?php
/**
 * Hierarchy normalize + demo cleanup for Arctic Fox (brand 1).
 *
 * - Move division-level positions onto department units
 * - Add Field Operations under Customer Solutions
 * - Rebuild compatibility departments for Recruitment
 * - Soft-quarantine demo employees; hard-delete orphan junk only
 * - Reconcile Levi phone; quarantine demo #9
 *
 * Usage: php writable/scripts/run_hierarchy_normalize_demo_cleanup.php --apply --actor=1
 */
error_reporting(E_ALL & ~E_DEPRECATED);
require dirname(dirname(__DIR__)) . '/tests/appraisals/e2e/bootstrap.php';

use Config\HRMS_Database;
use App\Services\HRMS\Employees\OrganizationService;
use App\Services\HRMS\Employees\PositionService;
use App\Models\HRMS\Employees\WorkforceExceptionModel;

$args = array_slice($argv, 1);
$apply = in_array('--apply', $args, true);
$actor = 1;
foreach ($args as $arg) {
    if (strpos($arg, '--actor=') === 0) {
        $actor = (int) substr($arg, 8);
    }
}
if (!$apply) {
    fwrite(STDERR, "Pass --apply to execute.\n");
    exit(2);
}

$brandId = 1;
$now = date('Y-m-d H:i:s');
$today = date('Y-m-d');
$reason = 'Hierarchy normalize + demo cleanup for Recruitment readiness (2026-07-25).';

$db = HRMS_Database::connect();
$org = new OrganizationService();
$positions = new PositionService();
$exceptions = new WorkforceExceptionModel();
$log = array();

function q1(mysqli $db, $sql, $binds = array())
{
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException($db->error . ' | ' . $sql);
    }
    if ($binds) {
        $types = '';
        foreach ($binds as $b) {
            $types .= is_int($b) ? 'i' : 's';
        }
        $refs = array($types);
        foreach ($binds as $k => $v) {
            $refs[] = &$binds[$k];
        }
        call_user_func_array(array($stmt, 'bind_param'), $refs);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    return $row ?: array();
}

function qall(mysqli $db, $sql, $binds = array())
{
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException($db->error . ' | ' . $sql);
    }
    if ($binds) {
        $types = '';
        foreach ($binds as $b) {
            $types .= is_int($b) ? 'i' : 's';
        }
        $refs = array($types);
        foreach ($binds as $k => $v) {
            $refs[] = &$binds[$k];
        }
        call_user_func_array(array($stmt, 'bind_param'), $refs);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = array();
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
    }
    $stmt->close();
    return $rows;
}

function execSql(mysqli $db, $sql, $binds = array())
{
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException($db->error . ' | ' . $sql);
    }
    if ($binds) {
        $types = '';
        foreach ($binds as $b) {
            $types .= is_int($b) ? 'i' : 's';
        }
        $refs = array($types);
        foreach ($binds as $k => $v) {
            $refs[] = &$binds[$k];
        }
        call_user_func_array(array($stmt, 'bind_param'), $refs);
    }
    if (!$stmt->execute()) {
        $err = $stmt->error;
        $stmt->close();
        throw new RuntimeException($err);
    }
    $id = (int) $db->insert_id;
    $aff = (int) $stmt->affected_rows;
    $stmt->close();
    return array('insert_id' => $id, 'affected' => $aff);
}

function unitByCode(mysqli $db, $brandId, $code)
{
    return q1($db, 'SELECT * FROM hrms_org_units WHERE brand_id = ? AND code = ? LIMIT 1', array($brandId, $code));
}

function ensureDept(mysqli $db, $brandId, $code, $name, $now, $reason, &$log)
{
    $row = q1($db, 'SELECT id, status FROM hrms_departments WHERE brand_id = ? AND department_code = ? LIMIT 1', array($brandId, $code));
    if (!empty($row['id'])) {
        $id = (int) $row['id'];
        if ((string) $row['status'] !== 'active') {
            execSql($db, 'UPDATE hrms_departments SET status = ?, department_name = ?, updated_at = ? WHERE id = ? AND brand_id = ?', array('active', $name, $now, $id, $brandId));
            $log[] = "Reactivated dept {$code} #{$id}";
        } else {
            execSql($db, 'UPDATE hrms_departments SET department_name = ?, updated_at = ? WHERE id = ? AND brand_id = ?', array($name, $now, $id, $brandId));
            $log[] = "Reuse dept {$code} #{$id}";
        }
        return $id;
    }
    $ins = execSql($db,
        'INSERT INTO hrms_departments (brand_id, department_code, department_name, description, status, created_at, updated_at) VALUES (?,?,?,?,?,?,?)',
        array($brandId, $code, $name, $reason . ' Compatibility mirror for org unit ' . $code, 'active', $now, $now)
    );
    $id = (int) $ins['insert_id'];
    $log[] = "Created dept {$code} #{$id}";
    return $id;
}

// ---------------------------------------------------------------------------
// 1) Ensure Field Operations under Customer Solutions
// ---------------------------------------------------------------------------
$csol = unitByCode($db, $brandId, 'AF-CSOL');
if (empty($csol['id'])) {
    fwrite(STDERR, "AF-CSOL missing\n");
    exit(1);
}
$fieldOps = unitByCode($db, $brandId, 'AF-CSOL-FO');
if (empty($fieldOps['id'])) {
    $created = $org->createUnit($brandId, array(
        'parent_id' => (int) $csol['id'],
        'unit_type' => 'department',
        'code' => 'AF-CSOL-FO',
        'name' => 'Field Operations',
        'description' => $reason . ' Operational department under Customer Solutions for field seats.',
        'status' => 'active',
        'sort_order' => 10,
        'effective_from' => $today,
        'branch_id' => 1,
    ), $actor);
    if (empty($created['success'])) {
        fwrite(STDERR, 'Create Field Operations failed: ' . ($created['message'] ?? '') . "\n");
        exit(1);
    }
    $fieldOpsId = (int) $created['unit_id'];
    $log[] = "Created Field Operations unit #{$fieldOpsId}";
} else {
    $fieldOpsId = (int) $fieldOps['id'];
    if ((string) ($fieldOps['status'] ?? '') !== 'active') {
        $org->setStatus($brandId, $fieldOpsId, 'active', $actor, $reason);
        $log[] = "Reactivated Field Operations #{$fieldOpsId}";
    } else {
        $log[] = "Reuse Field Operations #{$fieldOpsId}";
    }
}

// ---------------------------------------------------------------------------
// 2) Compatibility departments for operational units
// ---------------------------------------------------------------------------
$deptSpecs = array(
    'AF-PE-ENG' => 'Engineering',
    'AF-OPS-PROD' => 'Production',
    'AF-OPS-WH' => 'Warehouse',
    'AF-CORP-HR' => 'Human Resources',
    'AF-CORP-FIN' => 'Finance & Accounts',
    'AF-CORP-ADM' => 'Administration',
    'AF-CSOL-FO' => 'Field Operations',
);
$deptIds = array();
foreach ($deptSpecs as $code => $name) {
    $deptIds[$code] = ensureDept($db, $brandId, $code, $name, $now, $reason, $log);
    $unit = unitByCode($db, $brandId, $code);
    if (!empty($unit['id']) && (int) ($unit['legacy_department_id'] ?? 0) !== $deptIds[$code]) {
        execSql($db, 'UPDATE hrms_org_units SET legacy_department_id = ?, updated_at = ? WHERE id = ? AND brand_id = ?',
            array($deptIds[$code], $now, (int) $unit['id'], $brandId));
        $log[] = "Linked {$code}.legacy_department_id -> {$deptIds[$code]}";
    }
}

// ---------------------------------------------------------------------------
// 3) Move positions onto department units + re-point designations
// ---------------------------------------------------------------------------
$moves = array(
    array('position_code' => 'AF-CORP-PAC', 'unit_code' => 'AF-CORP-ADM', 'designation_id' => 48),
    array('position_code' => 'AF-OPS-OTL', 'unit_code' => 'AF-OPS-PROD', 'designation_id' => 50),
    array('position_code' => 'AF-PE-IOTSE', 'unit_code' => 'AF-PE-ENG', 'designation_id' => 51),
    array('position_code' => 'AF-CSOL-FE', 'unit_code' => 'AF-CSOL-FO', 'designation_id' => 49),
);

foreach ($moves as $m) {
    $pos = q1($db, 'SELECT * FROM hrms_positions WHERE brand_id = ? AND position_code = ? LIMIT 1', array($brandId, $m['position_code']));
    $unit = unitByCode($db, $brandId, $m['unit_code']);
    if (empty($pos['id']) || empty($unit['id'])) {
        fwrite(STDERR, "Missing position/unit for {$m['position_code']} -> {$m['unit_code']}\n");
        exit(1);
    }
    $unitId = (int) $unit['id'];
    $deptId = $deptIds[$m['unit_code']];
    if ((int) $pos['org_unit_id'] !== $unitId || (string) $pos['status'] !== 'active') {
        $upd = $positions->updatePosition($brandId, (int) $pos['id'], array(
            'org_unit_id' => $unitId,
            'designation_id' => (int) $m['designation_id'],
            'branch_id' => 1,
            'status' => 'active',
        ), $actor);
        if (empty($upd['success'])) {
            fwrite(STDERR, "Move {$m['position_code']} failed: " . ($upd['message'] ?? '') . "\n");
            exit(1);
        }
        $log[] = "Moved {$m['position_code']} -> {$m['unit_code']} (#{$unitId})";
    } else {
        $log[] = "OK {$m['position_code']} already on {$m['unit_code']}";
    }
    execSql($db, 'UPDATE hrms_designations SET department_id = ?, status = ?, updated_at = ? WHERE id = ? AND brand_id = ?',
        array($deptId, 'active', $now, (int) $m['designation_id'], $brandId));
    $log[] = "Designation #{$m['designation_id']} -> dept {$m['unit_code']} (#{$deptId})";
}

// Ensure HR designation stays linked
execSql($db, 'UPDATE hrms_designations SET department_id = ?, status = ?, updated_at = ? WHERE id = 90 AND brand_id = ?',
    array($deptIds['AF-CORP-HR'], 'active', $now, $brandId));

// ---------------------------------------------------------------------------
// 4) Sync real assigned employees' compatibility mirrors + optional unit heads
// ---------------------------------------------------------------------------
$realAssignments = qall($db,
    "SELECT a.employee_id, u.display_name, u.mobile, p.id position_id, p.designation_id, p.org_unit_id, ou.code unit_code, ou.legacy_department_id, ou.head_employee_id
       FROM hrms_employee_position_assignments a
       JOIN hrms_users u ON u.id = a.employee_id
       JOIN hrms_positions p ON p.id = a.position_id
       JOIN hrms_org_units ou ON ou.id = p.org_unit_id
      WHERE a.brand_id = ? AND a.status = 'active' AND a.is_primary = 1",
    array($brandId)
);

$headPlan = array(
    'AF-CORP-ADM' => 90,   // Violet
    'AF-OPS-PROD' => 92,   // Hari
    'AF-PE-ENG' => 93,     // Kiran
    'AF-CSOL-FO' => 94,    // Levi
    'AF-CORP-HR' => 41,    // Balaji
);

foreach ($realAssignments as $row) {
    $eid = (int) $row['employee_id'];
    $deptId = (int) ($row['legacy_department_id'] ?? 0);
    $desigId = (int) ($row['designation_id'] ?? 0);
    if ($deptId > 0 && $desigId > 0) {
        execSql($db, 'UPDATE hrms_users SET department_id = ?, designation_id = ?, branch_id = 1, updated_at = ? WHERE id = ? AND brand_id = ?',
            array($deptId, $desigId, $now, $eid, $brandId));
        $log[] = "Synced mirrors for {$row['display_name']} (#{$eid}) dept={$deptId} desig={$desigId}";
    } else {
        $log[] = "WARN skip mirror sync for #{$eid} dept={$deptId} desig={$desigId}";
    }
}

foreach ($headPlan as $unitCode => $empId) {
    $unit = unitByCode($db, $brandId, $unitCode);
    if (empty($unit['id'])) {
        continue;
    }
    if ((int) ($unit['head_employee_id'] ?? 0) === $empId) {
        $log[] = "OK head {$unitCode} already #{$empId}";
        continue;
    }
    $res = $org->assignHead($brandId, (int) $unit['id'], array(
        'head_employee_id' => $empId,
        'reason' => $reason . " Set structural head for {$unitCode}.",
    ), $actor);
    $log[] = "Head {$unitCode} -> #{$empId}: " . (!empty($res['success']) ? 'ok' : ($res['message'] ?? 'fail'));
}

// Levi phone reconcile from ERP
$levi = q1($db, 'SELECT id, mobile FROM hrms_users WHERE id = 94 AND brand_id = 1 LIMIT 1');
$erp = new mysqli('127.0.0.1', 'root', 'mysql', 'erp_db');
$erpLevi = q1($erp, 'SELECT phone, email FROM erp_users WHERE id = 240 LIMIT 1');
if (!empty($erpLevi['phone']) && (string) ($levi['mobile'] ?? '') !== (string) $erpLevi['phone']) {
    execSql($db, 'UPDATE hrms_users SET mobile = ?, updated_at = ? WHERE id = 94 AND brand_id = 1', array((string) $erpLevi['phone'], $now));
    $log[] = 'Synced Levi mobile to ERP phone ' . $erpLevi['phone'];
} else {
    $log[] = 'Levi mobile already aligned or ERP phone empty';
}

// ---------------------------------------------------------------------------
// 5) Soft-quarantine demo / test employees (active → inactive)
// ---------------------------------------------------------------------------
$demoActiveIds = array(3, 4, 5, 7, 8, 9); // seeded demo / payroll-demo (#9 ERP email proves demo)
$alreadyInactiveDemo = array(51, 53, 54, 55, 91, 316, 317, 318);
$allDemo = array_merge($demoActiveIds, $alreadyInactiveDemo);

foreach ($allDemo as $eid) {
    $emp = q1($db, 'SELECT id, status, display_name, work_email FROM hrms_users WHERE id = ? AND brand_id = ? LIMIT 1', array($eid, $brandId));
    if (empty($emp['id'])) {
        continue;
    }
    if ((string) $emp['status'] === 'active') {
        execSql($db, "UPDATE hrms_users SET status = 'inactive', can_login = 0, updated_at = ? WHERE id = ? AND brand_id = ?",
            array($now, $eid, $brandId));
        $log[] = "Deactivated demo employee #{$eid} {$emp['display_name']}";
    }
    $ex = $exceptions->accept(
        $brandId,
        $eid,
        'demo_test_quarantine',
        $reason . ' Seeded demo/test identity — excluded from workforce and Recruitment pickers.',
        $actor
    );
    $log[] = "Quarantine exception #{$eid}: " . (!empty($ex['success']) ? 'ok' : ($ex['message'] ?? 'fail'));
}

// ---------------------------------------------------------------------------
// 6) Retire division-named compatibility departments (Recruitment should use real depts)
// ---------------------------------------------------------------------------
foreach (array(40, 41, 42, 43) as $divDeptId) {
    execSql($db, "UPDATE hrms_departments SET status = 'inactive', updated_at = ? WHERE id = ? AND brand_id = ?", array($now, $divDeptId, $brandId));
    $log[] = "Retired division-named dept #{$divDeptId}";
}
// Clear division legacy links on division org units (optional — keep for history but departments inactive)
foreach (array('AF-CORP' => 28, 'AF-CSOL' => 27, 'AF-OPS' => 26, 'AF-PE' => 25) as $code => $uid) {
    // leave legacy_department_id; inactive dept won't appear in active recruitment lists
}

// ---------------------------------------------------------------------------
// 7) Hard-delete orphans only
// ---------------------------------------------------------------------------
// Bootstrap reviews — fixture junk
$br = execSql($db, 'DELETE FROM hrms_position_bootstrap_reviews WHERE brand_id = ?', array($brandId));
$log[] = 'Deleted bootstrap reviews affected=' . $br['affected'];

// Nested test HR unit #37 — check FKs
$fkPos = q1($db, 'SELECT COUNT(*) c FROM hrms_positions WHERE org_unit_id = 37');
$fkChild = q1($db, 'SELECT COUNT(*) c FROM hrms_org_units WHERE parent_id = 37');
if ((int) ($fkPos['c'] ?? 0) === 0 && (int) ($fkChild['c'] ?? 0) === 0) {
    execSql($db, 'DELETE FROM hrms_org_units WHERE id = 37 AND brand_id = 1');
    $log[] = 'Hard-deleted nested test org unit HR #37';
} else {
    $log[] = 'Kept org unit #37 (still referenced)';
}

// Clear department pointers on demo/inactive employees that point at retired demo depts,
// then hard-delete designations/depts that become unreferenced.
foreach ($allDemo as $eid) {
    execSql($db, 'UPDATE hrms_users SET department_id = NULL, designation_id = NULL, updated_at = ? WHERE id = ? AND brand_id = ? AND status IN (\'inactive\',\'resigned\')',
        array($now, $eid, $brandId));
}
// Also clear resigned demos 2,52,56
foreach (array(2, 52, 56) as $eid) {
    execSql($db, 'UPDATE hrms_users SET department_id = NULL, designation_id = NULL, updated_at = ? WHERE id = ? AND brand_id = ?',
        array($now, $eid, $brandId));
}

// Demo designations: deactivate all not used by active positions
$activeDesigIds = array(48, 49, 50, 51, 90);
$desigs = qall($db, 'SELECT id, designation_code, designation_name, status FROM hrms_designations WHERE brand_id = ?', array($brandId));
foreach ($desigs as $g) {
    $gid = (int) $g['id'];
    if (in_array($gid, $activeDesigIds, true)) {
        continue;
    }
    if ((string) $g['status'] === 'active') {
        execSql($db, "UPDATE hrms_designations SET status = 'inactive', updated_at = ? WHERE id = ? AND brand_id = ?", array($now, $gid, $brandId));
        $log[] = "Deactivated unused designation #{$gid} {$g['designation_code']}";
    }
    $urefs = q1($db, 'SELECT COUNT(*) c FROM hrms_users WHERE designation_id = ?', array($gid));
    $prefs = q1($db, 'SELECT COUNT(*) c FROM hrms_positions WHERE designation_id = ?', array($gid));
    if ((int) $urefs['c'] === 0 && (int) $prefs['c'] === 0) {
        // Also check appraisals etc lightly — skip hard delete of designations if unsure; soft is enough
    }
}

// Soft: keep legacy/demo departments inactive (already). Don't hard-delete while historical rows may reference.

// ---------------------------------------------------------------------------
// VERIFY
// ---------------------------------------------------------------------------
$verify = array(
    'active_employees' => qall($db, "SELECT id, employee_code, display_name, status, department_id, designation_id FROM hrms_users WHERE brand_id=1 AND user_type='employee' AND status='active' ORDER BY id"),
    'assignments' => qall($db, "SELECT u.display_name, p.position_code, ou.code unit_code, ou.unit_type, d.department_name
        FROM hrms_employee_position_assignments a
        JOIN hrms_users u ON u.id=a.employee_id
        JOIN hrms_positions p ON p.id=a.position_id
        JOIN hrms_org_units ou ON ou.id=p.org_unit_id
        LEFT JOIN hrms_departments d ON d.id=ou.legacy_department_id
        WHERE a.brand_id=1 AND a.status='active' AND a.is_primary=1 ORDER BY u.id"),
    'active_departments' => qall($db, "SELECT id, department_code, department_name FROM hrms_departments WHERE brand_id=1 AND status='active' ORDER BY department_name"),
    'active_org_departments' => qall($db, "SELECT code, name, status, head_employee_id FROM hrms_org_units WHERE brand_id=1 AND unit_type='department' AND status IN ('active','planned') ORDER BY code"),
    'demo_still_active' => qall($db, "SELECT id, employee_code, display_name, work_email FROM hrms_users WHERE brand_id=1 AND user_type='employee' AND status='active' AND (
        work_email LIKE '%@demo.%' OR work_email LIKE '%@talentdemo.%' OR work_email LIKE '%efactor-payroll-demo%'
        OR employee_code LIKE 'TM-%' OR employee_code LIKE 'TMDEMO%' OR employee_code LIKE 'FV-%' OR display_name LIKE 'FoundVal%' OR display_name LIKE 'Test EMP%'
    )"),
);

$outDir = dirname(__DIR__) . '/employee-master-hierarchy-normalize';
if (!is_dir($outDir)) {
    @mkdir($outDir, 0777, true);
}
file_put_contents($outDir . '/apply-result-' . date('Ymd-His') . '.json', json_encode(array(
    'success' => true,
    'log' => $log,
    'verify' => $verify,
), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

echo "SUCCESS\n\nLOG:\n" . implode("\n", $log) . "\n\n";
echo "ACTIVE EMPLOYEES:\n";
foreach ($verify['active_employees'] as $r) {
    echo "  #{$r['id']} {$r['employee_code']} {$r['display_name']} dept={$r['department_id']} desig={$r['designation_id']}\n";
}
echo "\nASSIGNMENTS:\n";
foreach ($verify['assignments'] as $r) {
    echo "  {$r['display_name']} | {$r['position_code']} @ {$r['unit_code']} ({$r['unit_type']}) | {$r['department_name']}\n";
}
echo "\nACTIVE COMPAT DEPARTMENTS:\n";
foreach ($verify['active_departments'] as $r) {
    echo "  #{$r['id']} {$r['department_code']} | {$r['department_name']}\n";
}
echo "\nORG DEPARTMENTS:\n";
foreach ($verify['active_org_departments'] as $r) {
    echo "  {$r['code']} {$r['name']} [{$r['status']}] head={$r['head_employee_id']}\n";
}
echo "\nDEMO STILL ACTIVE: " . count($verify['demo_still_active']) . "\n";
foreach ($verify['demo_still_active'] as $r) {
    echo "  #{$r['id']} {$r['employee_code']} {$r['display_name']} {$r['work_email']}\n";
}
