<?php
/**
 * Idempotent seed: ensure HR Cases permission keys exist and are bound to system roles.
 * PHP 7.4 compatible. Safe to re-run.
 */
require dirname(__DIR__, 2) . '/tests/appraisals/e2e/bootstrap.php';

$hrms = Config\HRMS_Database::connect();

function seed_hr_one(mysqli $db, $sql, array $p = array())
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

function seed_hr_fetch(mysqli $db, $sql, array $p = array())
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
    'hr_cases.view' => 'View HR Cases / Employee Relations',
    'hr_cases.manage' => 'Manage HR Cases / Employee Relations',
    'hr_cases.self.create' => 'Create own HR Case / grievance request context',
    'hr_cases.self.view' => 'View own HR Cases',
    'hr_cases.manager.create' => 'Create manager-initiated HR Cases',
    'hr_cases.manager.view' => 'View manager HR Case queue',
    'hr_cases.triage' => 'Triage HR Cases',
    'hr_cases.investigate' => 'Investigate HR Cases',
    'hr_cases.assign' => 'Assign HR Case owners and investigators',
    'hr_cases.confidential.view' => 'View confidential HR Cases',
    'hr_cases.evidence.manage' => 'Manage HR Case evidence',
    'hr_cases.findings.manage' => 'Manage HR Case findings',
    'hr_cases.decide' => 'Record HR Case decisions and actions',
    'hr_cases.approve' => 'Approve HR Case decisions',
    'hr_cases.escalate' => 'Escalate overdue HR Cases',
    'hr_cases.settings.manage' => 'Manage HR Cases settings',
    'hr_cases.insights.view' => 'View HR Cases insights',
    'hr_cases.audit.view' => 'View HR Cases audit log',
    'hr_cases.exit_referral' => 'Refer HR Case to Exit Management',
    'hr_cases.pip_referral' => 'Refer HR Case to PIP coordination',
);

$permIds = array();
$created = 0;
foreach ($definitions as $key => $name) {
    $row = seed_hr_fetch($hrms, 'SELECT id FROM hrms_permissions WHERE permission_key=? LIMIT 1', array($key));
    if (!empty($row['id'])) {
        $permIds[$key] = (int) $row['id'];
        continue;
    }
    $permIds[$key] = seed_hr_one(
        $hrms,
        'INSERT INTO hrms_permissions (permission_key,permission_name,module_key,description,status,created_at) VALUES (?,?,?,?,\'active\',NOW())',
        array($key, $name, 'hr_cases', $name)
    );
    $created++;
}

$roleMap = array(
    'admin' => array_keys($definitions),
    'hr' => array(
        'hr_cases.view', 'hr_cases.manage', 'hr_cases.triage', 'hr_cases.investigate', 'hr_cases.assign',
        'hr_cases.confidential.view', 'hr_cases.evidence.manage', 'hr_cases.findings.manage',
        'hr_cases.decide', 'hr_cases.approve', 'hr_cases.escalate', 'hr_cases.settings.manage',
        'hr_cases.insights.view', 'hr_cases.audit.view', 'hr_cases.exit_referral', 'hr_cases.pip_referral',
        'hr_cases.self.view', 'hr_cases.manager.view', 'hr_cases.manager.create',
    ),
    'manager' => array(
        'hr_cases.manager.view', 'hr_cases.manager.create', 'hr_cases.self.view', 'hr_cases.self.create',
    ),
    'employee' => array(
        'hr_cases.self.view', 'hr_cases.self.create',
    ),
);

$linked = 0;
foreach ($roleMap as $roleKey => $keys) {
    $role = seed_hr_fetch($hrms, 'SELECT id FROM hrms_roles WHERE role_key=? LIMIT 1', array($roleKey));
    if (empty($role['id'])) {
        echo "SKIP role missing: {$roleKey}\n";
        continue;
    }
    $roleId = (int) $role['id'];
    foreach ($keys as $key) {
        if (empty($permIds[$key])) {
            continue;
        }
        $exists = seed_hr_fetch(
            $hrms,
            'SELECT id FROM hrms_role_permissions WHERE role_id=? AND permission_id=? LIMIT 1',
            array($roleId, $permIds[$key])
        );
        if (!empty($exists['id'])) {
            continue;
        }
        seed_hr_one(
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
