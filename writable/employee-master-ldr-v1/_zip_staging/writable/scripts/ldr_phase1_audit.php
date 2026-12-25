<?php
/**
 * LEGACY DEPARTMENT REPLACEMENT V1 — Phase 1 live current-state audit.
 * READ-ONLY. SELECT / SHOW / information_schema only.
 */
error_reporting(E_ALL & ~E_DEPRECATED);
mysqli_report(MYSQLI_REPORT_OFF);

$h = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
if ($h->connect_errno) { fwrite(STDERR, 'hrms_db: ' . $h->connect_error . "\n"); exit(1); }
$erp = @new mysqli('127.0.0.1', 'root', 'mysql', 'erp_db');
$fac = @new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2');

function q($c, string $sql, array $args = array()): array {
    if (!$c || (isset($c->connect_errno) && $c->connect_errno)) { return array(array('_skipped' => 'no connection')); }
    $out = array();
    if (!$args) {
        $r = $c->query($sql);
        if ($r === false) { return array(array('_error' => $c->error)); }
        while ($row = $r->fetch_assoc()) { $out[] = $row; }
        $r->free();
        return $out;
    }
    $st = $c->prepare($sql);
    if (!$st) { return array(array('_error' => $c->error)); }
    $types = str_repeat('s', count($args));
    $st->bind_param($types, ...$args);
    $st->execute();
    $res = $st->get_result();
    while ($row = $res->fetch_assoc()) { $out[] = $row; }
    $st->close();
    return $out;
}
function sec(string $n, $d): void { echo "\n===== {$n} =====\n" . json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n"; }

// ---- Structure ----
sec('ORG_UNITS', q($h, "SELECT id, brand_id, parent_id, unit_type, code, name, legacy_department_id, branch_id, head_employee_id, status FROM hrms_org_units ORDER BY brand_id, COALESCE(parent_id,0), id"));
sec('DEPARTMENTS', q($h, "SELECT id, brand_id, department_code, department_name, manager_user_id, status FROM hrms_departments ORDER BY brand_id, id"));
sec('DESIGNATIONS', q($h, "SELECT id, brand_id, department_id, designation_code, designation_name, reports_to_designation_id, status FROM hrms_designations ORDER BY brand_id, id"));
sec('POSITIONS', q($h, "SELECT id, brand_id, org_unit_id, designation_id, position_code, position_name, approved_headcount, reports_to_position_id, status FROM hrms_positions ORDER BY brand_id, id"));
sec('SEATS', q($h, "SELECT id, brand_id, position_id, seat_code, control_status, effective_from, effective_to FROM hrms_position_seats ORDER BY brand_id, position_id, id"));
sec('ASSIGNMENTS', q($h, "SELECT id, brand_id, employee_id, position_id, seat_id, assignment_type, is_primary, status, effective_from, effective_to FROM hrms_employee_position_assignments ORDER BY brand_id, employee_id, id"));
sec('WORKFORCE_AUTHORITY', q($h, "SELECT * FROM hrms_workforce_authority"));
sec('WORKFORCE_EXCEPTIONS', q($h, "SELECT * FROM hrms_workforce_exceptions ORDER BY id DESC LIMIT 50"));
sec('WORKFORCE_EXCEPTION_COLS', q($h, "SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='hrms_db' AND TABLE_NAME='hrms_workforce_exceptions' ORDER BY ORDINAL_POSITION"));
sec('HEADCOUNT_PLANS', q($h, "SELECT id, brand_id, department_id, designation_id, required_headcount, planned_headcount, status FROM hrms_headcount_plans"));

// ---- Column shapes we will write to ----
foreach (array('hrms_org_units','hrms_departments','hrms_designations','hrms_positions','hrms_position_seats','hrms_employee_position_assignments','hrms_employee_job_assignments') as $t) {
    sec('COLS_' . strtoupper($t), q($h, "SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='hrms_db' AND TABLE_NAME='{$t}' ORDER BY ORDINAL_POSITION"));
}

// ---- Employees ----
sec('ALL_USERS', q($h, "
SELECT u.id, u.brand_id, u.employee_code, u.display_name, u.work_email, u.external_email, u.mobile, u.user_type, u.status, u.can_login,
       u.department_id, d.department_name, d.status AS dept_status,
       u.designation_id, g.designation_name, g.status AS desig_status,
       u.branch_id, u.factor_user_id, u.factor_verified_at, u.external_user_id, u.main_user_sync_status,
       u.joining_date, u.exit_date, u.employment_stage
FROM hrms_users u
LEFT JOIN hrms_departments d ON d.id = u.department_id
LEFT JOIN hrms_designations g ON g.id = u.designation_id
ORDER BY u.brand_id, u.id"));

sec('ACTIVE_EMP_ASSIGNMENT_VIEW', q($h, "
SELECT u.id, u.brand_id, u.employee_code, u.display_name, u.status,
       a.id AS assignment_id, a.status AS assignment_status, a.is_primary,
       p.position_code, p.position_name, p.status AS position_status,
       ou.code AS unit_code, ou.name AS unit_name, ou.status AS unit_status,
       s.seat_code, s.control_status
FROM hrms_users u
LEFT JOIN hrms_employee_position_assignments a ON a.employee_id = u.id AND a.brand_id = u.brand_id AND a.status='active' AND a.is_primary=1
LEFT JOIN hrms_positions p ON p.id = a.position_id
LEFT JOIN hrms_org_units ou ON ou.id = p.org_unit_id
LEFT JOIN hrms_position_seats s ON s.id = a.seat_id
WHERE u.user_type='employee' AND u.status='active'
ORDER BY u.brand_id, u.id"));

sec('JOB_ASSIGNMENTS', q($h, "SELECT * FROM hrms_employee_job_assignments ORDER BY id DESC LIMIT 40"));

// ---- Historical usage per legacy dept/desig (to prove what must be preserved) ----
sec('DEPT_HISTORICAL_USAGE', q($h, "
SELECT d.id, d.brand_id, d.department_name, d.status,
  (SELECT COUNT(*) FROM hrms_users x WHERE x.department_id = d.id) AS users,
  (SELECT COUNT(*) FROM hrms_daily_attendance x WHERE x.department_id = d.id) AS attendance,
  (SELECT COUNT(*) FROM hrms_monthly_attendance_summaries x WHERE x.department_id = d.id) AS att_summary,
  (SELECT COUNT(*) FROM hrms_payroll_run_items x WHERE x.department_id = d.id) AS payroll_items,
  (SELECT COUNT(*) FROM hrms_appraisal_assignments x WHERE x.department_id = d.id) AS appraisals,
  (SELECT COUNT(*) FROM hrms_headcount_plans x WHERE x.department_id = d.id) AS plans,
  (SELECT COUNT(*) FROM hrms_hiring_requests x WHERE x.department_id = d.id) AS hiring,
  (SELECT COUNT(*) FROM hrms_recruitment_jobs x WHERE x.department_id = d.id) AS jobs,
  (SELECT COUNT(*) FROM hrms_field_assignments x WHERE x.department_id = d.id) AS field_assign,
  (SELECT COUNT(*) FROM hrms_employee_job_assignments x WHERE x.department_id = d.id) AS job_hist,
  (SELECT COUNT(*) FROM hrms_org_units x WHERE x.legacy_department_id = d.id) AS org_units,
  (SELECT COUNT(*) FROM hrms_designations x WHERE x.department_id = d.id) AS designations
FROM hrms_departments d ORDER BY d.brand_id, d.id"));

sec('DESIG_HISTORICAL_USAGE', q($h, "
SELECT g.id, g.brand_id, g.designation_name, g.department_id, g.status,
  (SELECT COUNT(*) FROM hrms_users x WHERE x.designation_id = g.id) AS users,
  (SELECT COUNT(*) FROM hrms_positions x WHERE x.designation_id = g.id) AS positions,
  (SELECT COUNT(*) FROM hrms_payroll_run_items x WHERE x.designation_id = g.id) AS payroll_items,
  (SELECT COUNT(*) FROM hrms_employee_job_assignments x WHERE x.designation_id = g.id) AS job_hist
FROM hrms_designations g ORDER BY g.brand_id, g.id"));

// ---- Identity upstream ----
$ids = array();
foreach (q($h, "SELECT DISTINCT external_user_id FROM hrms_users WHERE external_user_id > 0") as $r) { $ids[] = (int) $r['external_user_id']; }
if ($ids) {
    $in = implode(',', $ids);
    sec('ERP_USERS', q($erp, "SELECT id, display_name, email, phone, status, user_type, identity_source, external_user_id FROM erp_users WHERE id IN ({$in})"));
    sec('ERP_BRAND_ACCESS', q($erp, "SELECT * FROM erp_user_brand_access WHERE user_id IN ({$in})"));
    sec('FACTOR_USERS', q($fac, "SELECT id, first_name, last_name, email, phone, status, deleted, disable_login, client_id, job_title FROM users WHERE id IN ({$in})"));
}

// ---- Readiness service inputs ----
sec('READINESS_TABLES_PRESENT', q($h, "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA='hrms_db' AND TABLE_NAME LIKE 'hrms_%' AND TABLE_NAME IN ('hrms_workforce_exceptions','hrms_workforce_authority','hrms_employee_position_assignments','hrms_position_seats','hrms_positions','hrms_org_units')"));
sec('AUDIT_TABLE_COLS', q($h, "SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='hrms_db' AND TABLE_NAME='hrms_audit_logs' ORDER BY ORDINAL_POSITION"));

echo "\nLDR_PHASE1_DONE\n";
