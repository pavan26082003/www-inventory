<?php
$h = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');

function c(mysqli $h, $sql) {
    $r = $h->query($sql);
    $x = $r ? $r->fetch_assoc() : array('c' => '?');
    echo $sql . ' => ' . ($x['c'] ?? json_encode($x)) . "\n";
}

echo "=== designation ids ===\n";
$r = $h->query('SELECT id, designation_name, department_id FROM hrms_designations WHERE brand_id=1 ORDER BY id');
while ($x = $r->fetch_assoc()) echo $x['id'].'|'.$x['designation_name'].'|dept='.$x['department_id']."\n";

echo "=== E2E dept refs ===\n";
c($h, 'SELECT COUNT(*) c FROM hrms_users WHERE department_id IN (38,39)');
c($h, 'SELECT COUNT(*) c FROM hrms_positions WHERE org_unit_id IN (8,9)');
c($h, 'SELECT COUNT(*) c FROM hrms_departments WHERE id IN (38,39)');
c($h, 'SELECT COUNT(*) c FROM hrms_headcount_plans WHERE department_id IN (38,39)');

echo "=== FoundVal refs ===\n";
foreach (array(316,317,318,91) as $id) {
    c($h, "SELECT COUNT(*) c FROM hrms_employee_position_assignments WHERE employee_id={$id}");
}

echo "=== bootstrap review classes ===\n";
$r = $h->query('SELECT classification, COUNT(*) c FROM hrms_position_bootstrap_reviews WHERE brand_id=1 GROUP BY classification');
while ($x = $r->fetch_assoc()) echo $x['classification'].'='.$x['c']."\n";

echo "=== Anita desig ===\n";
$r = $h->query('SELECT u.id, u.department_id, u.designation_id, d.department_name, g.designation_name FROM hrms_users u LEFT JOIN hrms_departments d ON d.id=u.department_id LEFT JOIN hrms_designations g ON g.id=u.designation_id WHERE u.id IN (3,53)');
while ($x = $r->fetch_assoc()) print_r($x);

echo "=== brand2 ===\n";
c($h, 'SELECT COUNT(*) c FROM hrms_users WHERE brand_id=2 AND user_type=\'employee\'');
c($h, 'SELECT COUNT(*) c FROM hrms_org_units WHERE brand_id=2');
