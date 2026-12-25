<?php
/**
 * READ-ONLY end-to-end Employee Master / Organization audit probe.
 * SELECT / SHOW / information_schema only. No writes.
 */
error_reporting(E_ALL & ~E_DEPRECATED);
$h = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
if ($h->connect_errno) { fwrite(STDERR, $h->connect_error . "\n"); exit(1); }
$erp = @new mysqli('127.0.0.1', 'root', 'mysql', 'erp_db');
$factor = @new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2');

function q(mysqli $h, string $sql): array {
    $out = array();
    if ($r = $h->query($sql)) { while ($row = $r->fetch_assoc()) { $out[] = $row; } $r->free(); }
    else { $out[] = array('_error' => $h->error, '_sql' => substr($sql, 0, 120)); }
    return $out;
}
function sec(string $name, $data): void {
    echo "\n===== {$name} =====\n" . json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
}

// ---------- 1. Organization hierarchy ----------
sec('ORG_UNITS_ALL', q($h, "SELECT id, brand_id, parent_id, unit_type, code, name, legacy_department_id, branch_id, head_employee_id, status, sort_order FROM hrms_org_units ORDER BY brand_id, id"));
sec('ORG_ROOTS', q($h, "SELECT brand_id, COUNT(*) AS root_count, GROUP_CONCAT(CONCAT(id,':',code) ORDER BY id) AS roots FROM hrms_org_units WHERE parent_id IS NULL GROUP BY brand_id"));
sec('ORG_COMPANY_ROOTS', q($h, "SELECT id, brand_id, code, name, status FROM hrms_org_units WHERE unit_type='company'"));
sec('ORG_DUPLICATE_NAMES', q($h, "SELECT brand_id, LOWER(name) AS lname, COUNT(*) c, GROUP_CONCAT(CONCAT(id,':',code,':',status)) refs FROM hrms_org_units GROUP BY brand_id, LOWER(name) HAVING c > 1"));
sec('ORG_ORPHAN_PARENTS', q($h, "SELECT u.id, u.brand_id, u.code, u.parent_id FROM hrms_org_units u LEFT JOIN hrms_org_units p ON p.id = u.parent_id WHERE u.parent_id IS NOT NULL AND p.id IS NULL"));
sec('ORG_CROSS_BRAND_PARENT', q($h, "SELECT u.id, u.brand_id, u.parent_id, p.brand_id AS parent_brand FROM hrms_org_units u INNER JOIN hrms_org_units p ON p.id = u.parent_id WHERE u.brand_id <> p.brand_id"));

// ---------- 2. Dependency counts per org unit / legacy dept ----------
sec('DEPT_REFERENCES', q($h, "
SELECT d.id AS department_id, d.brand_id, d.department_name, d.status,
  (SELECT COUNT(*) FROM hrms_users u WHERE u.department_id = d.id) AS users_ref,
  (SELECT COUNT(*) FROM hrms_org_units ou WHERE ou.legacy_department_id = d.id) AS org_unit_ref,
  (SELECT COUNT(*) FROM hrms_designations des WHERE des.department_id = d.id) AS desig_ref
FROM hrms_departments d ORDER BY d.brand_id, d.id"));
sec('ORG_UNIT_POSITION_REFS', q($h, "SELECT ou.id, ou.brand_id, ou.code, ou.status, COUNT(p.id) AS positions FROM hrms_org_units ou LEFT JOIN hrms_positions p ON p.org_unit_id = ou.id GROUP BY ou.id ORDER BY ou.brand_id, ou.id"));

// table discovery for department_id columns
sec('TABLES_WITH_DEPARTMENT_ID', q($h, "SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='hrms_db' AND COLUMN_NAME IN ('department_id','designation_id','org_unit_id') ORDER BY TABLE_NAME"));
sec('FK_ON_ORG_TABLES', q($h, "SELECT TABLE_NAME, COLUMN_NAME, CONSTRAINT_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA='hrms_db' AND REFERENCED_TABLE_NAME IN ('hrms_org_units','hrms_departments','hrms_designations','hrms_positions','hrms_position_seats','hrms_users')"));

// ---------- 3. Identity integrity ----------
sec('ACTIVE_EMPLOYEES_IDENTITY', q($h, "
SELECT u.id, u.brand_id, u.employee_code, u.display_name, u.user_type, u.status,
       u.factor_user_id, u.factor_verified_at, u.external_user_id, u.main_user_sync_status
FROM hrms_users u WHERE u.user_type='employee' AND u.status='active' ORDER BY u.brand_id, u.id"));
sec('IDENTITY_MISSING', q($h, "
SELECT id, brand_id, employee_code, display_name,
  (factor_user_id IS NULL OR factor_user_id=0) AS no_factor,
  (factor_verified_at IS NULL) AS no_verify,
  (external_user_id IS NULL OR external_user_id=0) AS no_erp,
  main_user_sync_status
FROM hrms_users
WHERE user_type='employee' AND status='active'
  AND (factor_user_id IS NULL OR factor_user_id=0 OR factor_verified_at IS NULL
       OR external_user_id IS NULL OR external_user_id=0 OR main_user_sync_status <> 'synced')"));
sec('DUP_FACTOR_MAPPING', q($h, "SELECT factor_user_id, COUNT(*) c, GROUP_CONCAT(CONCAT(id,':b',brand_id,':',status)) refs FROM hrms_users WHERE factor_user_id IS NOT NULL AND factor_user_id > 0 GROUP BY factor_user_id HAVING c > 1"));
sec('DUP_ERP_MAPPING', q($h, "SELECT external_user_id, COUNT(*) c, GROUP_CONCAT(CONCAT(id,':b',brand_id,':',status)) refs FROM hrms_users WHERE external_user_id IS NOT NULL AND external_user_id > 0 GROUP BY external_user_id HAVING c > 1"));
sec('CROSS_BRAND_SAME_FACTOR', q($h, "SELECT factor_user_id, COUNT(DISTINCT brand_id) brands, GROUP_CONCAT(CONCAT(id,':b',brand_id)) refs FROM hrms_users WHERE factor_user_id > 0 GROUP BY factor_user_id HAVING brands > 1"));

if (!$erp->connect_errno) {
    sec('ERP_LINK_CHECK', q($h, "
    SELECT u.id, u.brand_id, u.external_user_id
    FROM hrms_users u WHERE u.user_type='employee' AND u.status='active' AND u.external_user_id > 0"));
    $ids = q($h, "SELECT DISTINCT external_user_id FROM hrms_users WHERE user_type='employee' AND status='active' AND external_user_id > 0");
    $list = array();
    foreach ($ids as $row) { $list[] = (int) $row['external_user_id']; }
    if ($list) {
        sec('ERP_USERS_STATUS', q($erp, "SELECT id, status, identity_source, external_user_id AS factor_id FROM erp_users WHERE id IN (" . implode(',', $list) . ")"));
    }
}
if (!$factor->connect_errno) {
    $ids = q($h, "SELECT DISTINCT factor_user_id FROM hrms_users WHERE user_type='employee' AND status='active' AND factor_user_id > 0");
    $list = array();
    foreach ($ids as $row) { $list[] = (int) $row['factor_user_id']; }
    if ($list) {
        sec('FACTOR_USERS_STATUS', q($factor, "SELECT id, status, deleted, disable_login, client_id FROM users WHERE id IN (" . implode(',', $list) . ")"));
    }
} else {
    sec('FACTOR_DB', array('error' => 'factor_db2 unreachable'));
}

// ---------- 4. Positions & seats ----------
sec('POSITIONS_ALL', q($h, "SELECT id, brand_id, org_unit_id, designation_id, position_code, position_name, approved_headcount, status FROM hrms_positions ORDER BY brand_id, id"));
sec('SEATS_ALL', q($h, "SELECT id, brand_id, position_id, seat_code, control_status, effective_from, effective_to FROM hrms_position_seats ORDER BY brand_id, position_id, id"));
sec('ASSIGNMENTS_ACTIVE', q($h, "SELECT id, brand_id, employee_id, position_id, seat_id, assignment_type, is_primary, status, effective_from, effective_to FROM hrms_employee_position_assignments WHERE status='active' ORDER BY brand_id, employee_id"));
sec('EMP_NO_PRIMARY', q($h, "
SELECT u.id, u.brand_id, u.employee_code, u.display_name
FROM hrms_users u
LEFT JOIN hrms_employee_position_assignments a
  ON a.employee_id = u.id AND a.brand_id = u.brand_id AND a.status='active' AND a.is_primary=1
WHERE u.user_type='employee' AND u.status='active' AND a.id IS NULL ORDER BY u.brand_id, u.id"));
sec('EMP_MULTI_PRIMARY', q($h, "SELECT employee_id, brand_id, COUNT(*) c FROM hrms_employee_position_assignments WHERE status='active' AND is_primary=1 GROUP BY employee_id, brand_id HAVING c > 1"));
sec('SEAT_MULTI_OCCUPANT', q($h, "SELECT seat_id, COUNT(*) c, GROUP_CONCAT(employee_id) emps FROM hrms_employee_position_assignments WHERE status='active' AND is_primary=1 GROUP BY seat_id HAVING c > 1"));
sec('ASSIGN_TO_INACTIVE_POSITION', q($h, "
SELECT a.id, a.employee_id, p.position_code, p.status AS pos_status
FROM hrms_employee_position_assignments a INNER JOIN hrms_positions p ON p.id=a.position_id
WHERE a.status='active' AND p.status <> 'active'"));
sec('ASSIGN_TO_BAD_SEAT', q($h, "
SELECT a.id, a.employee_id, s.seat_code, s.control_status
FROM hrms_employee_position_assignments a INNER JOIN hrms_position_seats s ON s.id=a.seat_id
WHERE a.status='active' AND s.control_status NOT IN ('active','future')"));
sec('POSITIONS_WITHOUT_SEATS', q($h, "
SELECT p.id, p.brand_id, p.position_code, p.status, p.approved_headcount
FROM hrms_positions p LEFT JOIN hrms_position_seats s ON s.position_id = p.id AND s.control_status IN ('active','frozen','future')
WHERE s.id IS NULL GROUP BY p.id"));
sec('SEAT_CAPACITY_MISMATCH', q($h, "
SELECT p.id, p.position_code, p.status, p.approved_headcount, COUNT(s.id) AS countable_seats
FROM hrms_positions p LEFT JOIN hrms_position_seats s ON s.position_id=p.id AND s.control_status IN ('active','frozen','future')
GROUP BY p.id HAVING countable_seats <> p.approved_headcount"));
sec('CROSS_BRAND_ASSIGN', q($h, "
SELECT a.id, a.brand_id AS a_brand, u.brand_id AS u_brand, p.brand_id AS p_brand, s.brand_id AS s_brand
FROM hrms_employee_position_assignments a
JOIN hrms_users u ON u.id=a.employee_id
JOIN hrms_positions p ON p.id=a.position_id
JOIN hrms_position_seats s ON s.id=a.seat_id
WHERE u.brand_id <> a.brand_id OR p.brand_id <> a.brand_id OR s.brand_id <> a.brand_id"));
sec('BAD_EFFECTIVE_DATES', q($h, "SELECT id, employee_id, effective_from, effective_to, status FROM hrms_employee_position_assignments WHERE effective_to IS NOT NULL AND effective_to < effective_from"));
sec('VACANT_ACTIVE_SEATS', q($h, "
SELECT s.id, s.seat_code, s.control_status, p.position_code, p.status AS pos_status, ou.status AS unit_status
FROM hrms_position_seats s
JOIN hrms_positions p ON p.id=s.position_id
JOIN hrms_org_units ou ON ou.id=p.org_unit_id
LEFT JOIN hrms_employee_position_assignments a ON a.seat_id=s.id AND a.status='active' AND a.is_primary=1
WHERE a.id IS NULL AND s.control_status='active'"));

// ---------- 5. Reporting hierarchy ----------
sec('USERS_MANAGER_COLS', q($h, "SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='hrms_db' AND TABLE_NAME='hrms_users' AND COLUMN_NAME LIKE '%manager%'"));
sec('ORG_HEADS', q($h, "
SELECT ou.id, ou.brand_id, ou.code, ou.status, ou.head_employee_id, u.display_name, u.user_type, u.status AS head_status, u.brand_id AS head_brand
FROM hrms_org_units ou LEFT JOIN hrms_users u ON u.id = ou.head_employee_id
WHERE ou.head_employee_id IS NOT NULL"));
sec('POSITION_REPORTING', q($h, "SELECT id, position_code, reports_to_position_id, status FROM hrms_positions WHERE reports_to_position_id IS NOT NULL"));
sec('SELF_REPORT_POSITIONS', q($h, "SELECT id, position_code FROM hrms_positions WHERE reports_to_position_id = id"));
sec('DEPT_MANAGERS', q($h, "SELECT d.id, d.brand_id, d.department_name, d.manager_user_id, u.status, u.user_type, u.brand_id AS mgr_brand FROM hrms_departments d LEFT JOIN hrms_users u ON u.id = d.manager_user_id WHERE d.manager_user_id IS NOT NULL"));

// ---------- brand isolation / misc ----------
sec('BRANDS', q($h, "SELECT id, brand_name, brand_code, status FROM hrms_brands"));
sec('WORKFORCE_AUTHORITY', q($h, "SELECT * FROM hrms_workforce_authority"));
sec('HEADCOUNT_PLAN_COLS', q($h, "SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='hrms_db' AND TABLE_NAME='hrms_headcount_plans'"));
sec('HEADCOUNT_PLANS', q($h, "SELECT * FROM hrms_headcount_plans ORDER BY brand_id, id LIMIT 40"));
sec('FIELD_ASSIGNMENTS_94', q($h, "SELECT id, status FROM hrms_field_assignments WHERE employee_user_id = 94"));
sec('ATTENDANCE_PROFILE_94', q($h, "SELECT id, profile_type, status FROM hrms_employee_attendance_profiles WHERE user_id = 94"));
sec('AUDIT_LOG_RECENT_ORG', q($h, "SELECT id, brand_id, action_key, module_key, record_table, record_id, created_at FROM hrms_audit_logs WHERE module_key IN ('employees','employees.assignments','organization') ORDER BY id DESC LIMIT 25"));

echo "\nAUDIT_PROBE_DONE\n";
