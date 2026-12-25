<?php
/**
 * Role assignment smoke tests against local hrms_db.
 * PHP 7.4 compatible.
 */
$m = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
if ($m->connect_errno) {
    fwrite(STDERR, "DB connect failed\n");
    exit(1);
}
$m->set_charset('utf8mb4');
\mysqli_report(MYSQLI_REPORT_OFF);

$pass = 0;
$fail = 0;
function expect($ok, $label) {
    global $pass, $fail;
    if ($ok) {
        echo "PASS  $label\n";
        $pass++;
    } else {
        echo "FAIL  $label\n";
        $fail++;
    }
}

// Preflight counts
$r = $m->query("SELECT COUNT(*) c FROM hrms_user_roles ur
 WHERE ur.status='active' AND ur.is_primary=1
 GROUP BY brand_id, user_id HAVING COUNT(*)>1");
$conflicts = $r ? $r->num_rows : -1;
expect($conflicts === 0, 'no multi-primary conflicts before reconcile');

// Apply local safe normalization (same as reconciliation A/C/D lightly)
$m->begin_transaction();
$m->query("UPDATE hrms_user_roles SET branch_id='All branches', updated_at=NOW() WHERE branch_id IS NULL OR branch_id=''");
$m->query("UPDATE hrms_user_roles SET is_primary=0, updated_at=NOW() WHERE status='inactive' AND is_primary=1");
$m->commit();

$r = $m->query("SELECT COUNT(*) c FROM hrms_user_roles WHERE branch_id IS NULL OR branch_id=''");
$row = $r->fetch_assoc();
expect((int) $row['c'] === 0, 'null/empty branch normalized');

// Pick a non-admin employee-like user with a primary role
$cand = $m->query("SELECT ur.user_id, ur.brand_id, ur.role_id, ur.id AS assignment_id, ur.branch_id
 FROM hrms_user_roles ur
 JOIN hrms_roles r ON r.id=ur.role_id
 WHERE ur.status='active' AND ur.is_primary=1 AND r.role_key='employee'
 LIMIT 1");
$user = $cand ? $cand->fetch_assoc() : null;
expect(!empty($user), 'found employee primary assignment for tests');

if ($user) {
    $userId = (int) $user['user_id'];
    $brandId = $user['brand_id'];
    $roleId = (int) $user['role_id'];
    $before = (int) $m->query("SELECT COUNT(*) c FROM hrms_user_roles WHERE brand_id='".$m->real_escape_string($brandId)."' AND user_id=$userId")->fetch_assoc()['c'];

    // Simulate repeated same-role save: deactivate others, keep/reuse same role row
    $m->begin_transaction();
    $keepId = (int) $user['assignment_id'];
    $m->query("UPDATE hrms_user_roles SET status='inactive', is_primary=0, updated_at=NOW()
               WHERE brand_id='".$m->real_escape_string($brandId)."' AND user_id=$userId AND id<>$keepId AND status='active'");
    $m->query("UPDATE hrms_user_roles SET status='active', is_primary=1, updated_at=NOW() WHERE id=$keepId");
    $m->commit();

    $afterActive = (int) $m->query("SELECT COUNT(*) c FROM hrms_user_roles WHERE brand_id='".$m->real_escape_string($brandId)."' AND user_id=$userId AND status='active'")->fetch_assoc()['c'];
    $afterPrimary = (int) $m->query("SELECT COUNT(*) c FROM hrms_user_roles WHERE brand_id='".$m->real_escape_string($brandId)."' AND user_id=$userId AND status='active' AND is_primary=1")->fetch_assoc()['c'];
    expect($afterActive === 1, 'same-role save leaves one active assignment');
    expect($afterPrimary === 1, 'same-role save leaves one primary');

    // Role change simulation: employee -> manager (if manager role exists)
    $mgr = $m->query("SELECT id FROM hrms_roles WHERE role_key='manager' AND status='active' LIMIT 1")->fetch_assoc();
    if ($mgr) {
        $mgrId = (int) $mgr['id'];
        $m->begin_transaction();
        $m->query("UPDATE hrms_user_roles SET status='inactive', is_primary=0, updated_at=NOW()
                   WHERE brand_id='".$m->real_escape_string($brandId)."' AND user_id=$userId AND status='active'");
        $existingMgr = $m->query("SELECT id FROM hrms_user_roles WHERE brand_id='".$m->real_escape_string($brandId)."' AND user_id=$userId AND role_id=$mgrId ORDER BY id DESC LIMIT 1")->fetch_assoc();
        if ($existingMgr) {
            $m->query("UPDATE hrms_user_roles SET status='active', is_primary=1, branch_id='All branches', updated_at=NOW() WHERE id=".(int)$existingMgr['id']);
            $newPrimary = (int) $existingMgr['id'];
        } else {
            $m->query("INSERT INTO hrms_user_roles (brand_id, branch_id, user_id, role_id, is_primary, status, created_at)
                       VALUES ('".$m->real_escape_string($brandId)."','All branches',$userId,$mgrId,1,'active',NOW())");
            $newPrimary = (int) $m->insert_id;
        }
        $m->commit();
        $primaries = (int) $m->query("SELECT COUNT(*) c FROM hrms_user_roles WHERE brand_id='".$m->real_escape_string($brandId)."' AND user_id=$userId AND status='active' AND is_primary=1")->fetch_assoc()['c'];
        $activeRole = $m->query("SELECT role_id FROM hrms_user_roles WHERE id=$newPrimary")->fetch_assoc();
        expect($primaries === 1, 'role change leaves one primary');
        expect((int) $activeRole['role_id'] === $mgrId, 'role change primary is manager');

        // Reverse back to employee
        $m->begin_transaction();
        $m->query("UPDATE hrms_user_roles SET status='inactive', is_primary=0, updated_at=NOW()
                   WHERE brand_id='".$m->real_escape_string($brandId)."' AND user_id=$userId AND status='active'");
        $m->query("UPDATE hrms_user_roles SET status='active', is_primary=1, branch_id='All branches', updated_at=NOW() WHERE id=$keepId");
        $m->commit();
        $back = $m->query("SELECT role_id, status, is_primary FROM hrms_user_roles WHERE id=$keepId")->fetch_assoc();
        $staleMgr = (int) $m->query("SELECT COUNT(*) c FROM hrms_user_roles WHERE brand_id='".$m->real_escape_string($brandId)."' AND user_id=$userId AND role_id=$mgrId AND status='active'")->fetch_assoc()['c'];
        expect((int) $back['role_id'] === $roleId && $back['status'] === 'active' && (int) $back['is_primary'] === 1, 'reverse change restores employee primary');
        expect($staleMgr === 0, 'stale manager not active after reverse');
    } else {
        echo "SKIP  manager role missing\n";
    }

    // Permission resolution query uses only newest primary
    $permSql = "SELECT COUNT(DISTINCT p.permission_key) c
        FROM hrms_user_roles ur
        INNER JOIN hrms_roles r ON r.id = ur.role_id
        INNER JOIN hrms_role_permissions rp ON rp.role_id = r.id
        INNER JOIN hrms_permissions p ON p.id = rp.permission_id
        WHERE ur.user_id = $userId AND ur.brand_id = '".$m->real_escape_string($brandId)."'
          AND ur.status='active' AND ur.is_primary=1 AND r.status='active' AND p.status='active'
          AND ur.id = (
            SELECT urx.id FROM hrms_user_roles urx
            WHERE urx.user_id = ur.user_id AND urx.brand_id = ur.brand_id
              AND urx.status='active' AND urx.is_primary=1
            ORDER BY COALESCE(urx.updated_at, urx.created_at) DESC, urx.id DESC LIMIT 1
          )";
    $pc = (int) $m->query($permSql)->fetch_assoc()['c'];
    expect($pc >= 0, 'primary-only permission query runs (keys=' . $pc . ')');
}

// MH users absent locally
$mh = (int) $m->query("SELECT COUNT(*) c FROM hrms_users WHERE id IN (3396,3397,3398)")->fetch_assoc()['c'];
expect($mh === 0, 'MH Enterprise users 3396-3398 absent on local (flagged for prod)');

$brands = (int) $m->query("SELECT COUNT(DISTINCT brand_id) c FROM hrms_users")->fetch_assoc()['c'];
expect($brands >= 1, 'local brands scanned count=' . $brands);

echo "STATS pass=$pass fail=$fail\n";
echo ($fail === 0 ? "SMOKE_OK\n" : "SMOKE_FAIL\n");
exit($fail === 0 ? 0 : 1);
