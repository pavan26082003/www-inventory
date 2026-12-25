<?php
mysqli_report(MYSQLI_REPORT_OFF);
$h = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
echo "DB=" . $h->query('SELECT DATABASE() d')->fetch_assoc()['d'] . "\n";
$r = $h->query("SELECT brand_id, user_type, status, COUNT(*) AS c FROM hrms_users GROUP BY brand_id, user_type, status ORDER BY 1,2,3");
while ($x = $r->fetch_assoc()) {
    echo $x['brand_id'] . '|' . $x['user_type'] . '|' . $x['status'] . '|' . $x['c'] . "\n";
}
echo "--- brand1 employees ---\n";
$r = $h->query("SELECT id, display_name, status, employment_stage, employee_code, department_id, designation_id, branch_id, work_email, external_user_id, factor_user_id FROM hrms_users WHERE brand_id=1 AND user_type='employee' ORDER BY id");
while ($x = $r->fetch_assoc()) {
    echo implode('|', $x) . "\n";
}
echo "--- brands ---\n";
$r = $h->query('SELECT id, brand_name, status FROM hrms_brands');
while ($x = $r->fetch_assoc()) {
    print_r($x);
}
echo "--- brand1 org/pos/seat/assign counts ---\n";
foreach (array('hrms_org_units','hrms_positions','hrms_position_seats','hrms_employee_position_assignments','hrms_departments','hrms_designations','hrms_branches','hrms_headcount_plans','hrms_position_bootstrap_reviews') as $t) {
    $c = $h->query("SELECT COUNT(*) AS c FROM {$t} WHERE brand_id=1")->fetch_assoc()['c'];
    echo "{$t}={$c}\n";
}
