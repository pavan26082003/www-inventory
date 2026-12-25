<?php
$h = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
echo "=== positions ===\n";
$r = $h->query('SELECT id, position_code, position_name, org_unit_id, designation_id, approved_headcount, status FROM hrms_positions WHERE brand_id=1');
while ($x = $r->fetch_assoc()) print_r($x);
echo "=== seats by position ===\n";
$r = $h->query('SELECT position_id, control_status, COUNT(*) c FROM hrms_position_seats WHERE brand_id=1 GROUP BY position_id, control_status');
while ($x = $r->fetch_assoc()) print_r($x);
echo "=== employees emails/status ===\n";
$r = $h->query("SELECT id, display_name, status, employment_stage, work_email, external_email, employee_code, department_id, designation_id FROM hrms_users WHERE brand_id=1 AND user_type='employee' ORDER BY id");
while ($x = $r->fetch_assoc()) {
    echo $x['id'].'|'.$x['status'].'|'.$x['employment_stage'].'|'.$x['display_name'].'|'.$x['work_email'].'|'.$x['external_email'].'|dept='.$x['department_id'].'|desig='.$x['designation_id']."\n";
}
echo "=== plans ===\n";
$r = $h->query('SELECT * FROM hrms_headcount_plans WHERE brand_id=1');
while ($x = $r->fetch_assoc()) print_r($x);
echo "=== dept/desig of active ===\n";
$r = $h->query("SELECT u.id, u.display_name, d.department_name, g.designation_name FROM hrms_users u LEFT JOIN hrms_departments d ON d.id=u.department_id LEFT JOIN hrms_designations g ON g.id=u.designation_id WHERE u.brand_id=1 AND u.user_type='employee' AND u.status='active'");
while ($x = $r->fetch_assoc()) echo $x['id'].'|'.$x['display_name'].'|'.$x['department_name'].'|'.$x['designation_name']."\n";
echo "=== org units legacy ===\n";
$r = $h->query('SELECT id, code, name, legacy_department_id, parent_id, branch_id FROM hrms_org_units WHERE brand_id=1 ORDER BY name');
while ($x = $r->fetch_assoc()) echo $x['id'].'|'.$x['code'].'|'.$x['name'].'|leg='.$x['legacy_department_id'].'|par='.$x['parent_id'].'|br='.$x['branch_id']."\n";
