-- =====================================================================
-- Employee Master — Legacy Department Replacement & Employee Reassignment V1
-- 01 — PRECHECK (read-only)
--
-- Run this first. Every result set must match the expectation in its
-- `expect` column before 02-apply.sql is executed.
-- Brand scope: 1 (Arctic Fox IoT Technologies).
-- =====================================================================

SET @brand_id := 1;

-- 1. Exactly one active company root.
SELECT 'company_root' AS check_name,
       COUNT(*) AS actual,
       '1 row, code AF-IOT, status active' AS expect,
       GROUP_CONCAT(CONCAT(code, ':', status)) AS detail
FROM hrms_org_units
WHERE brand_id = @brand_id AND unit_type = 'company';

-- 2. Approved parent divisions exist and are active.
SELECT 'approved_divisions' AS check_name,
       COUNT(*) AS actual,
       '3 active rows (AF-PE, AF-OPS, AF-CORP)' AS expect,
       GROUP_CONCAT(CONCAT(code, ':', status) ORDER BY code) AS detail
FROM hrms_org_units
WHERE brand_id = @brand_id AND code IN ('AF-PE', 'AF-OPS', 'AF-CORP') AND status = 'active';

-- 3. No duplicate org unit codes in the brand.
SELECT 'duplicate_unit_codes' AS check_name, COUNT(*) AS actual, '0' AS expect, '' AS detail
FROM (
    SELECT code FROM hrms_org_units WHERE brand_id = @brand_id GROUP BY code HAVING COUNT(*) > 1
) dup;

-- 4. No employee already holds more than one active primary assignment.
SELECT 'multiple_active_primary' AS check_name, COUNT(*) AS actual, '0' AS expect,
       GROUP_CONCAT(employee_id) AS detail
FROM (
    SELECT employee_id FROM hrms_employee_position_assignments
    WHERE brand_id = @brand_id AND status = 'active' AND is_primary = 1
    GROUP BY employee_id HAVING COUNT(*) > 1
) dup;

-- 5. No seat is occupied by more than one active primary assignment.
SELECT 'shared_seat_occupancy' AS check_name, COUNT(*) AS actual, '0' AS expect,
       GROUP_CONCAT(seat_id) AS detail
FROM (
    SELECT seat_id FROM hrms_employee_position_assignments
    WHERE brand_id = @brand_id AND status = 'active' AND is_primary = 1
    GROUP BY seat_id HAVING COUNT(*) > 1
) dup;

-- 6. No cross-brand assignment exists anywhere.
SELECT 'cross_brand_assignments' AS check_name, COUNT(*) AS actual, '0' AS expect, '' AS detail
FROM hrms_employee_position_assignments a
INNER JOIN hrms_users u ON u.id = a.employee_id
INNER JOIN hrms_positions p ON p.id = a.position_id
INNER JOIN hrms_position_seats s ON s.id = a.seat_id
WHERE a.status = 'active'
  AND (u.brand_id <> a.brand_id OR p.brand_id <> a.brand_id OR s.brand_id <> a.brand_id);

-- 7. Every currently assigned employee is active with a verified identity.
SELECT 'assigned_without_verified_identity' AS check_name, COUNT(*) AS actual, '0' AS expect,
       GROUP_CONCAT(u.id) AS detail
FROM hrms_employee_position_assignments a
INNER JOIN hrms_users u ON u.id = a.employee_id AND u.brand_id = a.brand_id
WHERE a.brand_id = @brand_id AND a.status = 'active' AND a.is_primary = 1
  AND (u.status <> 'active' OR u.factor_user_id IS NULL OR u.factor_user_id <= 0
       OR u.external_user_id IS NULL OR u.external_user_id <= 0 OR u.factor_verified_at IS NULL);

-- 8. Target child unit codes must not already exist.
SELECT 'target_unit_codes_present' AS check_name, COUNT(*) AS actual,
       '0 before first apply; 7 after apply (idempotent rerun)' AS expect,
       GROUP_CONCAT(code ORDER BY code) AS detail
FROM hrms_org_units
WHERE brand_id = @brand_id
  AND code IN ('AF-PE-ENG','AF-OPS-PROD','AF-OPS-WH','AF-CORP-HR','AF-CORP-FIN','AF-CORP-ADM','AF-CORP-FAC');

-- 9. Target compatibility department codes must not collide with an active row.
SELECT 'target_department_codes_present' AS check_name, COUNT(*) AS actual,
       '0 before first apply; 4 after apply (idempotent rerun)' AS expect,
       GROUP_CONCAT(CONCAT(department_code, ':', status) ORDER BY department_code) AS detail
FROM hrms_departments
WHERE brand_id = @brand_id AND department_code IN ('AF-PE','AF-OPS','AF-CORP','AF-CSOL');

-- 10. Duplicate active department / designation codes.
SELECT 'duplicate_active_department_codes' AS check_name, COUNT(*) AS actual, '0' AS expect, '' AS detail
FROM (
    SELECT department_code FROM hrms_departments WHERE brand_id = @brand_id AND status = 'active'
    GROUP BY department_code HAVING COUNT(*) > 1
) dup;

SELECT 'duplicate_active_designation_codes' AS check_name, COUNT(*) AS actual, '0' AS expect, '' AS detail
FROM (
    SELECT designation_code FROM hrms_designations WHERE brand_id = @brand_id AND status = 'active'
    GROUP BY designation_code HAVING COUNT(*) > 1
) dup;

-- 11. Recruitment authority must be untouched by this slice.
SELECT 'workforce_authority' AS check_name, COUNT(*) AS actual,
       'authority_source stays legacy_headcount' AS expect,
       GROUP_CONCAT(authority_source) AS detail
FROM hrms_workforce_authority WHERE brand_id = @brand_id;

SELECT 'headcount_plans' AS check_name, COUNT(*) AS actual,
       'unchanged before and after' AS expect, '' AS detail
FROM hrms_headcount_plans WHERE brand_id = @brand_id;

-- 12. Current-state inventory used by the reconciliation in the README.
SELECT 'inventory' AS check_name, NULL AS actual, NULL AS expect, NULL AS detail;
SELECT
    (SELECT COUNT(*) FROM hrms_org_units WHERE brand_id = @brand_id) AS org_units_total,
    (SELECT COUNT(*) FROM hrms_org_units WHERE brand_id = @brand_id AND status = 'active') AS org_units_active,
    (SELECT COUNT(*) FROM hrms_departments WHERE brand_id = @brand_id AND status = 'active') AS departments_active,
    (SELECT COUNT(*) FROM hrms_designations WHERE brand_id = @brand_id AND status = 'active') AS designations_active,
    (SELECT COUNT(*) FROM hrms_positions WHERE brand_id = @brand_id AND status = 'active') AS positions_active,
    (SELECT COUNT(*) FROM hrms_position_seats WHERE brand_id = @brand_id AND control_status = 'active') AS seats_active,
    (SELECT COUNT(*) FROM hrms_employee_position_assignments WHERE brand_id = @brand_id AND status = 'active' AND is_primary = 1) AS active_primary_assignments,
    (SELECT COUNT(*) FROM hrms_users WHERE brand_id = @brand_id AND user_type = 'employee' AND status = 'active') AS active_employees,
    (SELECT COUNT(*) FROM hrms_workforce_exceptions WHERE brand_id = @brand_id AND status = 'active') AS active_exceptions;

-- 13. Active employees still mirroring a retired legacy master.
SELECT u.id, u.employee_code, u.display_name,
       u.department_id, d.department_name, d.status AS department_status,
       u.designation_id, g.designation_name, g.status AS designation_status,
       CASE WHEN a.id IS NULL THEN 'no authoritative assignment' ELSE 'assigned' END AS assignment_state
FROM hrms_users u
LEFT JOIN hrms_departments d ON d.id = u.department_id
LEFT JOIN hrms_designations g ON g.id = u.designation_id
LEFT JOIN hrms_employee_position_assignments a
       ON a.employee_id = u.id AND a.brand_id = u.brand_id AND a.status = 'active' AND a.is_primary = 1
WHERE u.brand_id = @brand_id AND u.user_type = 'employee' AND u.status = 'active'
  AND (d.id IS NULL OR d.status <> 'active' OR g.id IS NULL OR g.status <> 'active')
ORDER BY u.id;
