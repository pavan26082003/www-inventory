<?php
/** Align the already-cut-over HRMS clone with the subsequent tested local follow-ups. */
require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';

$apply = isset($argv[1]) && $argv[1] === '--apply';
$db = \Config\HRMS_Database::connect();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$one = static function ($sql) use ($db) {
    return $db->query($sql)->fetch_assoc();
};
$hasColumn = static function ($schema, $table, $column) use ($db): bool {
    $stmt = $db->prepare('SELECT COUNT(*) n FROM information_schema.columns WHERE table_schema=? AND table_name=? AND column_name=?');
    $stmt->bind_param('sss', $schema, $table, $column);
    $stmt->execute();
    $found = (int) $stmt->get_result()->fetch_assoc()['n'] > 0;
    $stmt->close();
    return $found;
};
$hasTable = static function ($schema, $table) use ($db): bool {
    $stmt = $db->prepare('SELECT COUNT(*) n FROM information_schema.tables WHERE table_schema=? AND table_name=?');
    $stmt->bind_param('ss', $schema, $table);
    $stmt->execute();
    $found = (int) $stmt->get_result()->fetch_assoc()['n'] > 0;
    $stmt->close();
    return $found;
};

$badBranches = (int) $one("SELECT COUNT(*) n FROM hrms_org_clone.hrms_users u
    LEFT JOIN factor_db2.branches b ON b.id=u.branch_id AND b.brand_id=u.brand_id AND b.status='active'
    WHERE u.branch_id IS NOT NULL AND b.id IS NULL")['n'];
if ($badBranches > 0) { throw new RuntimeException('Clone has branches that are not active Factor company branches.'); }

$cloneColumn = $hasColumn('hrms_org_clone', 'hrms_users', 'factor_branch_id');
$liveColumn = $hasColumn('hrms_db', 'hrms_users', 'factor_branch_id');
if (!$liveColumn) { throw new RuntimeException('The verified local branch mirror is missing.'); }
$cloneExit = $one("SELECT column_type AS type FROM information_schema.columns WHERE table_schema='hrms_org_clone' AND table_name='hrms_exit_access_actions' AND column_name='erp_brand_id'");
$liveExit = $one("SELECT column_type AS type FROM information_schema.columns WHERE table_schema='hrms_db' AND table_name='hrms_exit_access_actions' AND column_name='erp_brand_id'");
if (empty($cloneExit) || ($liveExit['type'] ?? '') !== 'varchar(80)') {
    throw new RuntimeException('Unexpected exit-action company ID schema.');
}
$cloneAssignments = $hasTable('hrms_org_clone', 'hrms_employee_branch_assignments');
$liveAssignments = $hasTable('hrms_db', 'hrms_employee_branch_assignments');
if (!$liveAssignments) { throw new RuntimeException('The local employee branch assignments table is missing.'); }
$assignmentForeignKeys = (int) $one("SELECT COUNT(*) n FROM information_schema.referential_constraints
    WHERE constraint_schema='hrms_db' AND table_name='hrms_employee_branch_assignments'")['n'];
if ($assignmentForeignKeys !== 0) { throw new RuntimeException('Branch assignments have constraints that CREATE TABLE LIKE would not preserve.'); }

if ($apply) {
    if (!$cloneAssignments) {
        $db->query('CREATE TABLE hrms_org_clone.hrms_employee_branch_assignments LIKE hrms_db.hrms_employee_branch_assignments');
        $db->query('INSERT INTO hrms_org_clone.hrms_employee_branch_assignments SELECT * FROM hrms_db.hrms_employee_branch_assignments');
    }
    if (!$cloneColumn) {
        $db->query('ALTER TABLE hrms_org_clone.hrms_users ADD COLUMN factor_branch_id varchar(60) NULL AFTER branch_id, ADD KEY idx_hrms_users_factor_branch (brand_id,factor_branch_id)');
    }
    $db->query('UPDATE hrms_org_clone.hrms_users SET factor_branch_id=branch_id WHERE branch_id IS NOT NULL AND (factor_branch_id IS NULL OR factor_branch_id<>branch_id)');
    if ($cloneExit['type'] === 'bigint unsigned') {
        $db->query('ALTER TABLE hrms_org_clone.hrms_exit_access_actions MODIFY COLUMN erp_brand_id varchar(80) NOT NULL');
    } elseif ($cloneExit['type'] !== 'varchar(80)') {
        throw new RuntimeException('Unexpected clone exit-action company ID type.');
    }
}

$schemas = array();
foreach (array('hrms_org_clone', 'hrms_db') as $schema) {
    $schemas[$schema] = $one("SELECT
        (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='{$schema}') tables_count,
        (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='{$schema}') columns_count,
        (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema='{$schema}') index_parts,
        (SELECT COUNT(*) FROM information_schema.referential_constraints WHERE constraint_schema='{$schema}') foreign_keys");
}
$parity = $schemas['hrms_org_clone'] === $schemas['hrms_db'];
echo json_encode(array('mode' => $apply ? 'apply' : 'dry-run', 'clone' => $schemas['hrms_org_clone'],
    'local' => $schemas['hrms_db'], 'count_parity' => $parity, 'invalid_clone_branches' => $badBranches), JSON_UNESCAPED_SLASHES) . PHP_EOL;
if ($apply && !$parity) { exit(1); }
