<?php
/**
 * READ-ONLY Employee Master / Org restructure audit dump.
 * SELECT only. No writes.
 */
mysqli_report(MYSQLI_REPORT_OFF);
$h = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
if ($h->connect_errno) {
    fwrite(STDERR, "connect fail\n");
    exit(1);
}

$out = array('generated_at' => date('c'), 'mode' => 'READ_ONLY_SELECT');

function qall(mysqli $db, string $sql): array
{
    $res = @$db->query($sql);
    if (!$res) {
        return array('_error' => $db->error, '_sql' => $sql);
    }
    $rows = array();
    while ($r = $res->fetch_assoc()) {
        $rows[] = $r;
    }
    return $rows;
}

function tableExists(mysqli $db, string $t): bool
{
    $t = $db->real_escape_string($t);
    $r = $db->query("SELECT COUNT(*) c FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='{$t}'");
    $x = $r ? $r->fetch_assoc() : array('c' => 0);
    return ((int) ($x['c'] ?? 0)) > 0;
}

function describe(mysqli $db, string $t): array
{
    if (!tableExists($db, $t)) {
        return array();
    }
    return qall($db, 'DESCRIBE `' . str_replace('`', '', $t) . '`');
}

function fks(mysqli $db, string $t): array
{
    $t = $db->real_escape_string($t);
    return qall($db, "SELECT CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
        FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='{$t}' AND REFERENCED_TABLE_NAME IS NOT NULL");
}

$tables = array(
    'hrms_users', 'hrms_brands', 'hrms_branches', 'hrms_departments', 'hrms_designations',
    'hrms_org_units', 'hrms_positions', 'hrms_position_seats', 'hrms_employee_position_assignments',
    'hrms_position_bootstrap_reviews', 'hrms_headcount_plans', 'hrms_workforce_authority',
    'hrms_workforce_exceptions', 'hrms_audit_logs', 'hrms_employee_movements',
);

$out['tables'] = array();
foreach ($tables as $t) {
    $exists = tableExists($h, $t);
    $out['tables'][$t] = array(
        'exists' => $exists,
        'columns' => $exists ? describe($h, $t) : array(),
        'fks' => $exists ? fks($h, $t) : array(),
        'count' => $exists ? (int) ((qall($h, "SELECT COUNT(*) c FROM `{$t}`")[0]['c'] ?? 0)) : 0,
    );
}

// Extra tables by pattern
$extra = qall($h, "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND (
    TABLE_NAME LIKE '%employee%' OR TABLE_NAME LIKE '%org%' OR TABLE_NAME LIKE '%position%'
    OR TABLE_NAME LIKE '%seat%' OR TABLE_NAME LIKE '%headcount%' OR TABLE_NAME LIKE '%workforce%'
    OR TABLE_NAME LIKE '%department%' OR TABLE_NAME LIKE '%designation%' OR TABLE_NAME LIKE '%movement%'
    OR TABLE_NAME LIKE '%hiring%' OR TABLE_NAME LIKE '%recruit%'
) ORDER BY TABLE_NAME");
$out['related_tables'] = $extra;

$brands = tableExists($h, 'hrms_brands') ? qall($h, 'SELECT id, brand_name, status FROM hrms_brands ORDER BY id') : array();
$out['brands'] = $brands;

foreach ($brands as $b) {
    $bid = (int) $b['id'];
    $out['brand_' . $bid] = array(
        'users_employee' => qall($h, "SELECT id, brand_id, employee_code, display_name, status, employment_stage, branch_id, department_id, designation_id, manager_user_id, external_user_id, factor_user_id, work_email, created_at FROM hrms_users WHERE brand_id={$bid} AND user_type='employee' ORDER BY id"),
        'branches' => qall($h, "SELECT id, brand_id, branch_name, branch_code, status FROM hrms_branches WHERE brand_id={$bid} ORDER BY id"),
        'departments' => qall($h, "SELECT id, brand_id, branch_id, department_name, department_code, manager_user_id, status FROM hrms_departments WHERE brand_id={$bid} ORDER BY id"),
        'designations' => qall($h, "SELECT id, brand_id, department_id, designation_name, designation_code, status FROM hrms_designations WHERE brand_id={$bid} ORDER BY id"),
        'org_units' => tableExists($h, 'hrms_org_units') ? qall($h, "SELECT * FROM hrms_org_units WHERE brand_id={$bid} ORDER BY id") : array(),
        'positions' => tableExists($h, 'hrms_positions') ? qall($h, "SELECT * FROM hrms_positions WHERE brand_id={$bid} ORDER BY id") : array(),
        'seats' => tableExists($h, 'hrms_position_seats') ? qall($h, "SELECT id, brand_id, position_id, seat_code, control_status, created_at FROM hrms_position_seats WHERE brand_id={$bid} ORDER BY id") : array(),
        'assignments' => tableExists($h, 'hrms_employee_position_assignments') ? qall($h, "SELECT * FROM hrms_employee_position_assignments WHERE brand_id={$bid} ORDER BY id") : array(),
        'reviews' => tableExists($h, 'hrms_position_bootstrap_reviews') ? qall($h, "SELECT id, brand_id, classification, source_type, source_id, employee_id, position_id, seat_id, message, created_at FROM hrms_position_bootstrap_reviews WHERE brand_id={$bid} ORDER BY id") : array(),
        'plans' => tableExists($h, 'hrms_headcount_plans') ? qall($h, "SELECT * FROM hrms_headcount_plans WHERE brand_id={$bid} ORDER BY id") : array(),
        'authority' => tableExists($h, 'hrms_workforce_authority') ? qall($h, "SELECT * FROM hrms_workforce_authority WHERE brand_id={$bid}") : array(),
        'exceptions' => tableExists($h, 'hrms_workforce_exceptions') ? qall($h, "SELECT * FROM hrms_workforce_exceptions WHERE brand_id={$bid}") : array(),
    );
}

// Seat numbering gaps for brand 1 position seats
if (tableExists($h, 'hrms_position_seats')) {
    $out['seat_codes_brand1'] = qall($h, "SELECT id, position_id, seat_code, control_status FROM hrms_position_seats WHERE brand_id=1 ORDER BY position_id, id");
}

$dir = 'c:/Program Files/Ampps/www/writable/employee-master-reconciliation';
if (!is_dir($dir)) {
    // Creating a directory for report artifacts is filesystem only; user asked not to mutate DB/app.
    // Writable evidence folder is OK for audit JSON companion.
    @mkdir($dir, 0777, true);
}
$ts = date('Ymd-His');
$path = $dir . '/readonly-audit-' . $ts . '.json';
file_put_contents($path, json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo "WROTE {$path}\n";
echo "brands=" . count($brands) . "\n";
foreach ($brands as $b) {
    $bid = (int) $b['id'];
    $u = count($out['brand_' . $bid]['users_employee']);
    $ou = count($out['brand_' . $bid]['org_units']);
    $p = count($out['brand_' . $bid]['positions']);
    $a = count($out['brand_' . $bid]['assignments']);
    echo "brand {$bid} employees={$u} org_units={$ou} positions={$p} assignments={$a}\n";
}
