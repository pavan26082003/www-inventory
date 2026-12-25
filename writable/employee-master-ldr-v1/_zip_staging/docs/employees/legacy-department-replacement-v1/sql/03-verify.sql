-- =====================================================================
-- Employee Master — Legacy Department Replacement & Employee Reassignment V1
-- 03 — VERIFY (read-only)
--
-- Every row returned by the "assertions" query must show status = PASS.
-- Brand scope: 1 (Arctic Fox IoT Technologies).
-- =====================================================================

SET @brand_id := 1;

-- ---------------------------------------------------------------------
-- Assertions
-- ---------------------------------------------------------------------
SELECT assertion, actual, expected,
       CASE WHEN actual = expected THEN 'PASS' ELSE 'FAIL' END AS status
FROM (
    SELECT 'one_active_company_root' AS assertion,
           (SELECT COUNT(*) FROM hrms_org_units
             WHERE brand_id = @brand_id AND unit_type = 'company' AND status = 'active' AND code = 'AF-IOT') AS actual,
           1 AS expected
    UNION ALL
    SELECT 'clean_departments_under_approved_divisions',
           (SELECT COUNT(*) FROM hrms_org_units c
             INNER JOIN hrms_org_units p ON p.id = c.parent_id AND p.brand_id = c.brand_id
            WHERE c.brand_id = @brand_id
              AND c.code IN ('AF-PE-ENG','AF-OPS-PROD','AF-OPS-WH','AF-CORP-HR','AF-CORP-FIN','AF-CORP-ADM','AF-CORP-FAC')
              AND p.code IN ('AF-PE','AF-OPS','AF-CORP') AND p.status = 'active'), 7
    UNION ALL
    SELECT 'facilities_unit_is_planned_not_active',
           (SELECT COUNT(*) FROM hrms_org_units
             WHERE brand_id = @brand_id AND code = 'AF-CORP-FAC' AND status = 'planned'), 1
    UNION ALL
    SELECT 'no_duplicate_active_unit_under_same_parent',
           (SELECT COUNT(*) FROM (
                SELECT parent_id, name FROM hrms_org_units
                 WHERE brand_id = @brand_id AND status <> 'inactive' AND parent_id IS NOT NULL
                 GROUP BY parent_id, name HAVING COUNT(*) > 1) x), 0
    UNION ALL
    SELECT 'assigned_employee_pointing_at_retired_master',
           (SELECT COUNT(*) FROM hrms_users u
             INNER JOIN hrms_employee_position_assignments a
                     ON a.employee_id = u.id AND a.brand_id = u.brand_id AND a.status = 'active' AND a.is_primary = 1
             LEFT JOIN hrms_departments d ON d.id = u.department_id
             LEFT JOIN hrms_designations g ON g.id = u.designation_id
            WHERE u.brand_id = @brand_id
              AND (d.id IS NULL OR d.status <> 'active' OR g.id IS NULL OR g.status <> 'active')), 0
    UNION ALL
    SELECT 'duplicate_seat_occupancy',
           (SELECT COUNT(*) FROM (
                SELECT seat_id FROM hrms_employee_position_assignments
                 WHERE brand_id = @brand_id AND status = 'active' AND is_primary = 1
                 GROUP BY seat_id HAVING COUNT(*) > 1) x), 0
    UNION ALL
    SELECT 'multiple_active_primary_assignments',
           (SELECT COUNT(*) FROM (
                SELECT employee_id FROM hrms_employee_position_assignments
                 WHERE brand_id = @brand_id AND status = 'active' AND is_primary = 1
                 GROUP BY employee_id HAVING COUNT(*) > 1) x), 0
    UNION ALL
    SELECT 'cross_brand_assignments',
           (SELECT COUNT(*) FROM hrms_employee_position_assignments a
             INNER JOIN hrms_users u ON u.id = a.employee_id
             INNER JOIN hrms_positions p ON p.id = a.position_id
             INNER JOIN hrms_position_seats s ON s.id = a.seat_id
            WHERE a.status = 'active'
              AND (u.brand_id <> a.brand_id OR p.brand_id <> a.brand_id OR s.brand_id <> a.brand_id)), 0
    UNION ALL
    SELECT 'assigned_without_verified_identity',
           (SELECT COUNT(*) FROM hrms_employee_position_assignments a
             INNER JOIN hrms_users u ON u.id = a.employee_id AND u.brand_id = a.brand_id
            WHERE a.brand_id = @brand_id AND a.status = 'active' AND a.is_primary = 1
              AND (u.status <> 'active' OR u.factor_user_id IS NULL OR u.factor_user_id <= 0
                   OR u.external_user_id IS NULL OR u.external_user_id <= 0
                   OR u.factor_verified_at IS NULL)), 0
    UNION ALL
    SELECT 'four_approved_assignments_still_valid',
           (SELECT COUNT(*) FROM hrms_employee_position_assignments a
             INNER JOIN hrms_users u ON u.id = a.employee_id AND u.brand_id = a.brand_id AND u.status = 'active'
             INNER JOIN hrms_positions p ON p.id = a.position_id AND p.status = 'active'
             INNER JOIN hrms_org_units ou ON ou.id = p.org_unit_id AND ou.status = 'active'
             INNER JOIN hrms_position_seats s ON s.id = a.seat_id AND s.control_status = 'active'
            WHERE a.brand_id = @brand_id AND a.status = 'active' AND a.is_primary = 1
              AND a.employee_id IN (90, 92, 93, 94)), 4
    UNION ALL
    SELECT 'demo_test_users_have_no_assignment',
           (SELECT COUNT(*) FROM hrms_employee_position_assignments a
             INNER JOIN hrms_workforce_exceptions e
                     ON e.employee_id = a.employee_id AND e.brand_id = a.brand_id
                    AND e.exception_type = 'demo_test_quarantine' AND e.status = 'active'
            WHERE a.brand_id = @brand_id AND a.status = 'active' AND a.is_primary = 1), 0
    UNION ALL
    SELECT 'ready_kpi_matches_database',
           (SELECT COUNT(*) FROM hrms_users u
             INNER JOIN hrms_employee_position_assignments a
                     ON a.employee_id = u.id AND a.brand_id = u.brand_id AND a.status = 'active' AND a.is_primary = 1
             INNER JOIN hrms_positions p ON p.id = a.position_id AND p.status = 'active'
             INNER JOIN hrms_org_units ou ON ou.id = p.org_unit_id AND ou.status = 'active'
             INNER JOIN hrms_position_seats s ON s.id = a.seat_id AND s.control_status IN ('active','future')
            WHERE u.brand_id = @brand_id AND u.user_type = 'employee' AND u.status = 'active'
              AND u.factor_user_id > 0 AND u.external_user_id > 0 AND u.factor_verified_at IS NOT NULL), 4
    UNION ALL
    SELECT 'recruitment_authority_unchanged',
           (SELECT COUNT(*) FROM hrms_workforce_authority
             WHERE brand_id = @brand_id AND authority_source = 'legacy_headcount'), 1
    UNION ALL
    SELECT 'headcount_plans_preserved',
           (SELECT COUNT(*) FROM hrms_headcount_plans WHERE brand_id = @brand_id), 1
    UNION ALL
    SELECT 'historical_legacy_departments_preserved',
           (SELECT COUNT(*) FROM hrms_departments WHERE brand_id = @brand_id AND status = 'inactive'), 11
    UNION ALL
    SELECT 'retired_departments_not_selectable',
           (SELECT COUNT(*) FROM hrms_departments
             WHERE brand_id = @brand_id AND status = 'active'
               AND department_code IN ('PROD','HR','ACC','WH','ADMIN','66','TMDEMO-PROD','TMDEMO-HR','ENG')), 0
    UNION ALL
    SELECT 'metronix_brand_untouched',
           (SELECT COUNT(*) FROM hrms_org_units WHERE brand_id = 2), 6
) assertions;

-- ---------------------------------------------------------------------
-- Evidence: approved hierarchy
-- ---------------------------------------------------------------------
SELECT ou.id, ou.code, ou.name, ou.unit_type, ou.status,
       parent.code AS parent_code,
       d.department_code AS compatibility_department,
       (SELECT COUNT(*) FROM hrms_positions p WHERE p.org_unit_id = ou.id AND p.status = 'active') AS active_positions,
       (SELECT COUNT(*) FROM hrms_positions p
         INNER JOIN hrms_employee_position_assignments a
                 ON a.position_id = p.id AND a.status = 'active' AND a.is_primary = 1
        WHERE p.org_unit_id = ou.id) AS filled_seats
FROM hrms_org_units ou
LEFT JOIN hrms_org_units parent ON parent.id = ou.parent_id
LEFT JOIN hrms_departments d ON d.id = ou.legacy_department_id
WHERE ou.brand_id = @brand_id
ORDER BY COALESCE(ou.parent_id, 0), ou.sort_order, ou.id;

-- ---------------------------------------------------------------------
-- Evidence: employee classification and compatibility mirrors
-- ---------------------------------------------------------------------
SELECT u.id, u.employee_code, u.display_name, u.status,
       d.department_name AS compatibility_department, d.status AS department_status,
       g.designation_name AS compatibility_designation, g.status AS designation_status,
       ou.code AS authoritative_unit, p.position_code AS authoritative_position, s.seat_code,
       e.exception_type, e.reason AS exception_reason
FROM hrms_users u
LEFT JOIN hrms_departments d ON d.id = u.department_id
LEFT JOIN hrms_designations g ON g.id = u.designation_id
LEFT JOIN hrms_employee_position_assignments a
       ON a.employee_id = u.id AND a.brand_id = u.brand_id AND a.status = 'active' AND a.is_primary = 1
LEFT JOIN hrms_positions p ON p.id = a.position_id
LEFT JOIN hrms_org_units ou ON ou.id = p.org_unit_id
LEFT JOIN hrms_position_seats s ON s.id = a.seat_id
LEFT JOIN hrms_workforce_exceptions e
       ON e.employee_id = u.id AND e.brand_id = u.brand_id AND e.status = 'active'
WHERE u.brand_id = @brand_id AND u.user_type = 'employee' AND u.status = 'active'
ORDER BY u.id;

-- ---------------------------------------------------------------------
-- Evidence: historical labels still resolve for Attendance / Payroll / Appraisal
-- ---------------------------------------------------------------------
SELECT d.id, d.department_code, d.department_name, d.status,
       (SELECT COUNT(*) FROM hrms_daily_attendance x WHERE x.department_id = d.id) AS attendance_rows,
       (SELECT COUNT(*) FROM hrms_payroll_run_items x WHERE x.department_id = d.id) AS payroll_rows,
       (SELECT COUNT(*) FROM hrms_appraisal_assignments x WHERE x.department_id = d.id) AS appraisal_rows,
       (SELECT COUNT(*) FROM hrms_employee_job_assignments x WHERE x.department_id = d.id) AS job_history_rows
FROM hrms_departments d
WHERE d.brand_id = @brand_id AND d.status = 'inactive'
ORDER BY d.id;
