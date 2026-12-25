<?php
error_reporting(E_ALL & ~E_DEPRECATED);
$h = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
function q(mysqli $h, string $sql): array {
    $out = array();
    if ($r = $h->query($sql)) { while ($row = $r->fetch_assoc()) { $out[] = $row; } $r->free(); }
    else { $out[] = array('_error' => $h->error); }
    return $out;
}
function sec(string $n, $d): void { echo "\n### {$n}\n" . json_encode($d, JSON_PRETTY_PRINT) . "\n"; }

sec('DESIG_REPORTS_TO', q($h, "SELECT id, brand_id, designation_name, department_id, reports_to_designation_id, status FROM hrms_designations WHERE reports_to_designation_id IS NOT NULL"));
sec('DESIG_SELF_REPORT', q($h, "SELECT id FROM hrms_designations WHERE reports_to_designation_id = id"));
// two-node cycles
sec('DESIG_2CYCLE', q($h, "SELECT a.id, a.reports_to_designation_id FROM hrms_designations a JOIN hrms_designations b ON b.id = a.reports_to_designation_id WHERE b.reports_to_designation_id = a.id AND a.id < b.id"));
sec('USER_TOTALS', q($h, "SELECT brand_id, user_type, status, COUNT(*) c FROM hrms_users GROUP BY brand_id, user_type, status ORDER BY brand_id, user_type, status"));
sec('EMP_JOB_ASSIGN_LEGACY', q($h, "SELECT COUNT(*) c FROM hrms_employee_job_assignments"));
sec('MOVEMENT_TABLES', q($h, "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA='hrms_db' AND (TABLE_NAME LIKE '%movement%' OR TABLE_NAME LIKE '%transfer%' OR TABLE_NAME LIKE '%promotion%')"));
sec('NOTIF_ORG_REFS', q($h, "SELECT COLUMN_NAME, TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='hrms_db' AND TABLE_NAME LIKE '%notification%' AND COLUMN_NAME IN ('department_id','org_unit_id','position_id')"));
sec('LEAVE_ORG_REFS', q($h, "SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='hrms_db' AND TABLE_NAME LIKE '%leave%' AND COLUMN_NAME IN ('department_id','designation_id','org_unit_id')"));
sec('USER_318', q($h, "SELECT id, brand_id, employee_code, display_name, status, factor_user_id, external_user_id, department_id FROM hrms_users WHERE id IN (317, 318)"));
sec('INACTIVE_EMP_WITH_ACTIVE_ASSIGN', q($h, "SELECT a.id, a.employee_id, u.status FROM hrms_employee_position_assignments a JOIN hrms_users u ON u.id=a.employee_id WHERE a.status='active' AND u.status <> 'active'"));
echo "\nPROBE2_DONE\n";
