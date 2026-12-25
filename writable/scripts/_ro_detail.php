<?php
mysqli_report(MYSQLI_REPORT_OFF);
$h = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');

echo "=== brand2 employees ===\n";
$r = $h->query("SELECT id, display_name, status, employee_code, department_id, designation_id, branch_id, work_email FROM hrms_users WHERE brand_id=2 AND user_type='employee' ORDER BY id");
while ($x = $r->fetch_assoc()) echo implode('|', $x) . "\n";

echo "=== brand2 masters ===\n";
foreach (array('hrms_branches','hrms_departments','hrms_designations','hrms_org_units','hrms_positions','hrms_position_seats','hrms_employee_position_assignments','hrms_headcount_plans') as $t) {
    $c = $h->query("SELECT COUNT(*) AS c FROM {$t} WHERE brand_id=2")->fetch_assoc()['c'];
    echo "{$t}={$c}\n";
}
$r = $h->query('SELECT id, name, code, parent_id, legacy_department_id, status FROM hrms_org_units WHERE brand_id=2 ORDER BY id');
while ($x = $r->fetch_assoc()) echo 'OU '.$x['id'].'|'.$x['code'].'|'.$x['name'].'|par='.$x['parent_id'].'|leg='.$x['legacy_department_id'].'|'.$x['status']."\n";

echo "=== seats brand1 ===\n";
$r = $h->query('SELECT id, position_id, seat_code, control_status FROM hrms_position_seats WHERE brand_id=1 ORDER BY id');
while ($x = $r->fetch_assoc()) echo implode('|', $x) . "\n";

echo "=== position brand1 ===\n";
$r = $h->query('SELECT id, position_code, position_name, org_unit_id, designation_id, approved_headcount, status FROM hrms_positions WHERE brand_id=1');
while ($x = $r->fetch_assoc()) print_r($x);

echo "=== authority ===\n";
$r = $h->query('SELECT * FROM hrms_workforce_authority');
while ($x = $r->fetch_assoc()) print_r($x);

echo "=== FKs sample ===\n";
foreach (array('hrms_org_units','hrms_positions','hrms_position_seats','hrms_employee_position_assignments','hrms_users') as $t) {
    $r = $h->query("SELECT CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='{$t}' AND REFERENCED_TABLE_NAME IS NOT NULL");
    echo "-- {$t}\n";
    while ($x = $r->fetch_assoc()) echo $x['CONSTRAINT_NAME'].' '.$x['COLUMN_NAME'].'->'.$x['REFERENCED_TABLE_NAME']."\n";
}

echo "=== movements table ===\n";
$r = $h->query("SELECT COUNT(*) c FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_employee_movements'");
echo 'hrms_employee_movements exists=' . $r->fetch_assoc()['c'] . "\n";
$r = $h->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME LIKE '%movement%'");
while ($x = $r->fetch_assoc()) echo $x['TABLE_NAME']."\n";

echo "=== dept names brand1 ===\n";
$r = $h->query('SELECT id, department_name, department_code, branch_id, status FROM hrms_departments WHERE brand_id=1 ORDER BY id');
while ($x = $r->fetch_assoc()) echo implode('|', $x)."\n";

echo "=== desig brand1 ===\n";
$r = $h->query('SELECT id, department_id, designation_name, designation_code, status FROM hrms_designations WHERE brand_id=1 ORDER BY id');
while ($x = $r->fetch_assoc()) echo implode('|', $x)."\n";

echo "=== branches brand1 ===\n";
$r = $h->query('SELECT id, branch_name, branch_code, status FROM hrms_branches WHERE brand_id=1');
while ($x = $r->fetch_assoc()) echo implode('|', $x)."\n";
