<?php
/**
 * Idempotent seed: ensure Exit permission keys exist and are bound to system roles.
 * PHP 7.4 compatible. Safe to re-run.
 */
require dirname(__DIR__, 2) . '/tests/appraisals/e2e/bootstrap.php';

$hrms = Config\HRMS_Database::connect();

function seed_one(mysqli $db, $sql, array $p = array())
{
    $st = $db->prepare($sql);
    if (!$st) {
        throw new RuntimeException($db->error);
    }
    if ($p) {
        $t = '';
        foreach ($p as $v) {
            $t .= is_int($v) ? 'i' : (is_float($v) ? 'd' : 's');
        }
        $st->bind_param($t, ...$p);
    }
    if (!$st->execute()) {
        $m = $st->error;
        $st->close();
        throw new RuntimeException($m);
    }
    $id = (int) $db->insert_id;
    $st->close();
    return $id;
}

function seed_fetch(mysqli $db, $sql, array $p = array())
{
    $st = $db->prepare($sql);
    if (!$st) {
        throw new RuntimeException($db->error);
    }
    if ($p) {
        $t = '';
        foreach ($p as $v) {
            $t .= is_int($v) ? 'i' : (is_float($v) ? 'd' : 's');
        }
        $st->bind_param($t, ...$p);
    }
    $st->execute();
    $r = $st->get_result();
    $row = $r ? ($r->fetch_assoc() ?: array()) : array();
    $st->close();
    return $row;
}

$definitions = array(
    'exit.view' => 'View Exit Management',
    'exit.manage' => 'Manage Exit Management',
    'exit.self.view' => 'View own Exit case',
            'exit.self.create' => 'Capture employee Exit case inputs (not direct case create)',
            'exit.intake.convert' => 'Take Exit / Resignation requests into Exit Management',
            'exit.self.withdraw' => 'Request resignation withdrawal',
    'exit.manager.view' => 'View manager Exit queue',
    'exit.manager.review' => 'Submit manager Exit review',
    'exit.cases.view' => 'View HR Exit case inbox',
    'exit.cases.create' => 'Create Exit cases',
    'exit.cases.approve' => 'Approve Exit cases and HR decisions',
    'exit.cases.complete' => 'Complete Exit cases',
    'exit.cases.reverse' => 'Reverse Exit cases',
    'exit.clearance.manage' => 'Manage Exit clearances',
    'exit.tasks.manage' => 'Manage Exit tasks',
    'exit.department_tasks.view' => 'View department Exit tasks',
    'exit.department_tasks.manage' => 'Manage department Exit tasks',
    'exit.waivers.approve' => 'Approve Exit task waivers',
    'exit.settlement.manage' => 'Manage Exit settlement coordination',
    'exit.documents.view' => 'View Exit documents',
    'exit.workbench.view' => 'View Exit offboarding workbench',
    'exit.insights.view' => 'View Exit insights',
    'exit.settings.view' => 'View Exit settings',
    'exit.settings.manage' => 'Manage Exit settings',
    'exit.audit.view' => 'View Exit audit log',
    'exit.confidential.view' => 'View confidential Exit cases',
);

$permIds = array();
$created = 0;
foreach ($definitions as $key => $name) {
    $row = seed_fetch($hrms, 'SELECT id FROM hrms_permissions WHERE permission_key=? LIMIT 1', array($key));
    if (!empty($row['id'])) {
        $permIds[$key] = (int) $row['id'];
        continue;
    }
    $permIds[$key] = seed_one(
        $hrms,
        'INSERT INTO hrms_permissions (permission_key,permission_name,module_key,description,status,created_at) VALUES (?,?,?,?,\'active\',NOW())',
        array($key, $name, 'exit', $name)
    );
    $created++;
}

$roleMap = array(
    'admin' => array_keys($definitions),
    'hr' => array(
        'exit.view', 'exit.cases.view', 'exit.cases.create', 'exit.cases.approve', 'exit.cases.complete',
        'exit.clearance.manage', 'exit.tasks.manage', 'exit.waivers.approve', 'exit.settlement.manage',
        'exit.documents.view', 'exit.workbench.view', 'exit.insights.view', 'exit.settings.view',
        'exit.audit.view', 'exit.confidential.view', 'exit.self.view', 'exit.manager.view',
        'exit.intake.convert',
    ),
    'manager' => array(
        'exit.manager.view', 'exit.manager.review', 'exit.self.view', 'exit.self.create', 'exit.self.withdraw',
        'exit.intake.convert',
    ),
    'employee' => array(
        'exit.self.view', 'exit.self.create', 'exit.self.withdraw',
    ),
);

$linked = 0;
foreach ($roleMap as $roleKey => $keys) {
    $role = seed_fetch($hrms, 'SELECT id FROM hrms_roles WHERE role_key=? LIMIT 1', array($roleKey));
    if (empty($role['id'])) {
        echo "SKIP role missing: {$roleKey}\n";
        continue;
    }
    $roleId = (int) $role['id'];
    foreach ($keys as $key) {
        if (empty($permIds[$key])) {
            continue;
        }
        $exists = seed_fetch(
            $hrms,
            'SELECT id FROM hrms_role_permissions WHERE role_id=? AND permission_id=? LIMIT 1',
            array($roleId, $permIds[$key])
        );
        if (!empty($exists['id'])) {
            continue;
        }
        seed_one(
            $hrms,
            'INSERT INTO hrms_role_permissions (role_id,permission_id,created_at) VALUES (?,?,NOW())',
            array($roleId, $permIds[$key])
        );
        $linked++;
    }
}

echo json_encode(array(
    'permissions_created' => $created,
    'role_links_created' => $linked,
    'permission_count' => count($permIds),
), JSON_UNESCAPED_SLASHES) . PHP_EOL;
