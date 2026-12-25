<?php
$h = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
if ($h->connect_errno) {
    fwrite(STDERR, $h->connect_error . "\n");
    exit(1);
}
$r = $h->query('SELECT id, brand_name, legal_name FROM hrms_brands');
while ($row = $r->fetch_assoc()) {
    echo 'BRAND ' . json_encode($row) . PHP_EOL;
}
$r = $h->query("SHOW COLUMNS FROM hrms_org_units LIKE 'status'");
echo 'ORG_STATUS ' . json_encode($r->fetch_assoc()) . PHP_EOL;
$r = $h->query("SHOW COLUMNS FROM hrms_positions LIKE 'status'");
echo 'POS_STATUS ' . json_encode($r->fetch_assoc()) . PHP_EOL;
$r = $h->query("SELECT id,user_id,profile_type,profile_name,status FROM hrms_employee_attendance_profiles WHERE user_id=94");
while ($row = $r->fetch_assoc()) {
    echo 'PROFILE ' . json_encode($row) . PHP_EOL;
}
$r = $h->query('SELECT COUNT(*) AS c FROM hrms_field_assignments WHERE employee_user_id=94');
echo 'FIELD_ASSIGN ' . json_encode($r->fetch_assoc()) . PHP_EOL;
$r = $h->query('SELECT id,display_name,user_type,status,department_id,designation_id,factor_user_id,external_user_id FROM hrms_users WHERE brand_id=1 AND id IN (1,90,92,93,94,41)');
while ($row = $r->fetch_assoc()) {
    echo 'USER ' . json_encode($row) . PHP_EOL;
}
$r = $h->query('SELECT id,code,name,parent_id,status,unit_type,head_employee_id FROM hrms_org_units WHERE brand_id=1 ORDER BY id');
while ($row = $r->fetch_assoc()) {
    echo 'UNIT ' . json_encode($row) . PHP_EOL;
}
$r = $h->query('SELECT id,department_name FROM hrms_departments WHERE brand_id=1 ORDER BY id');
while ($row = $r->fetch_assoc()) {
    echo 'DEPT ' . json_encode($row) . PHP_EOL;
}
echo 'MYSQLDUMP_CHECK ';
passthru('where mysqldump 2>nul');
