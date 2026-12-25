-- =====================================================================
-- Employee Master — Legacy Department Replacement & Employee Reassignment V1
-- 02 — APPLY (guarded, transactional, idempotent)
--
-- The authoritative apply path used in this slice was the PHP service
--   App\Services\HRMS\Employees\LegacyDepartmentReplacementService
-- run through writable/scripts/run_legacy_department_replacement.php.
-- This file is the portable SQL equivalent with the same guards. It is
-- IDEMPOTENT: rerunning it after the service run is a no-op.
--
-- What it does NOT do, by design:
--   * never creates an employee position assignment (no unambiguous
--     unassigned real employee exists; assignments stay owner-approved)
--   * never touches hrms_workforce_authority
--   * never touches hrms_headcount_plans, hiring requests, recruitment
--     jobs, candidates, interviews or offers
--   * never deletes or hard-removes any historical row
--
-- Run 01-precheck.sql first and 03-verify.sql afterwards.
-- Take a backup first (see README, Phase 0).
-- =====================================================================

DROP PROCEDURE IF EXISTS hrms_apply_ldr_v1;

DELIMITER $$

CREATE PROCEDURE hrms_apply_ldr_v1()
main: BEGIN
    DECLARE v_brand           BIGINT UNSIGNED DEFAULT 1;
    DECLARE v_now             DATETIME DEFAULT NOW();
    DECLARE v_today           DATE     DEFAULT CURDATE();
    DECLARE v_reason          VARCHAR(120) DEFAULT 'Employee Master legacy department replacement V1';
    DECLARE v_count           INT DEFAULT 0;
    DECLARE v_root            BIGINT UNSIGNED DEFAULT NULL;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    -- ---------------------------------------------------------------
    -- GUARDS
    -- ---------------------------------------------------------------
    SELECT COUNT(*) INTO v_count FROM hrms_org_units
     WHERE brand_id = v_brand AND unit_type = 'company' AND status = 'active' AND code = 'AF-IOT';
    IF v_count <> 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'ABORT: expected exactly one active AF-IOT company root';
    END IF;

    SELECT COUNT(*) INTO v_count FROM hrms_org_units
     WHERE brand_id = v_brand AND status = 'active' AND code IN ('AF-PE', 'AF-OPS', 'AF-CORP');
    IF v_count <> 3 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'ABORT: approved parent divisions AF-PE/AF-OPS/AF-CORP are not all active';
    END IF;

    SELECT COUNT(*) INTO v_count FROM (
        SELECT employee_id FROM hrms_employee_position_assignments
         WHERE brand_id = v_brand AND status = 'active' AND is_primary = 1
         GROUP BY employee_id HAVING COUNT(*) > 1) x;
    IF v_count > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'ABORT: duplicate active primary assignments already exist';
    END IF;

    SELECT COUNT(*) INTO v_count FROM (
        SELECT seat_id FROM hrms_employee_position_assignments
         WHERE brand_id = v_brand AND status = 'active' AND is_primary = 1
         GROUP BY seat_id HAVING COUNT(*) > 1) x;
    IF v_count > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'ABORT: a seat is occupied by more than one active primary assignment';
    END IF;

    SELECT COUNT(*) INTO v_count
      FROM hrms_employee_position_assignments a
      INNER JOIN hrms_users u ON u.id = a.employee_id
      INNER JOIN hrms_positions p ON p.id = a.position_id
      INNER JOIN hrms_position_seats s ON s.id = a.seat_id
     WHERE a.status = 'active'
       AND (u.brand_id <> a.brand_id OR p.brand_id <> a.brand_id OR s.brand_id <> a.brand_id);
    IF v_count > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'ABORT: cross-brand assignment detected';
    END IF;

    SELECT COUNT(*) INTO v_count
      FROM hrms_employee_position_assignments a
      INNER JOIN hrms_users u ON u.id = a.employee_id AND u.brand_id = a.brand_id
     WHERE a.brand_id = v_brand AND a.status = 'active' AND a.is_primary = 1
       AND (u.status <> 'active' OR u.factor_user_id IS NULL OR u.factor_user_id <= 0
            OR u.external_user_id IS NULL OR u.external_user_id <= 0 OR u.factor_verified_at IS NULL);
    IF v_count > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'ABORT: an assigned employee is inactive or has no verified identity';
    END IF;

    -- ---------------------------------------------------------------
    -- 1. Clean operational departments beneath the approved divisions.
    --    AF-CORP-FAC is created as "planned": its only legacy evidence is
    --    the "cleanning" typo/test row with no active employees.
    -- ---------------------------------------------------------------
    INSERT INTO hrms_org_units
        (brand_id, parent_id, unit_type, code, name, description, status, sort_order, effective_from, created_at, updated_at)
    SELECT v_brand, parent.id, 'department', t.code, t.name,
           CONCAT(v_reason, ' — replaces ', t.legacy_source), t.status, t.sort_order, v_today, v_now, v_now
      FROM (
            SELECT 'AF-PE-ENG'   AS code, 'Engineering'                 AS name, 'AF-PE'   AS parent_code, 'active'  AS status, 10 AS sort_order, 'Engineering (dept 9)' AS legacy_source
      UNION SELECT 'AF-OPS-PROD',        'Production',                        'AF-OPS',            'active',           10,              'Production (dept 1)'
      UNION SELECT 'AF-OPS-WH',          'Warehouse',                         'AF-OPS',            'active',           20,              'Warehouse (dept 4)'
      UNION SELECT 'AF-CORP-HR',         'Human Resources',                   'AF-CORP',           'active',           10,              'HR (dept 2)'
      UNION SELECT 'AF-CORP-FIN',        'Finance & Accounts',                'AF-CORP',           'active',           20,              'Accounts (dept 3)'
      UNION SELECT 'AF-CORP-ADM',        'Administration',                    'AF-CORP',           'active',           30,              'Administration (dept 5)'
      UNION SELECT 'AF-CORP-FAC',        'Facilities & Administration',       'AF-CORP',           'planned',          40,              'cleanning (dept 6) - test/typo row only'
           ) t
      INNER JOIN hrms_org_units parent
              ON parent.brand_id = v_brand AND parent.code = t.parent_code AND parent.status = 'active'
     WHERE NOT EXISTS (SELECT 1 FROM hrms_org_units e WHERE e.brand_id = v_brand AND e.code = t.code)
       AND NOT EXISTS (SELECT 1 FROM hrms_org_units e WHERE e.brand_id = v_brand AND e.parent_id = parent.id
                                                        AND e.name = t.name AND e.status <> 'inactive');

    -- ---------------------------------------------------------------
    -- 2. Clean compatibility departments for every active unit that
    --    actually hosts an active position. Empty approved units get no
    --    legacy mirror until a position lands there.
    -- ---------------------------------------------------------------
    INSERT INTO hrms_departments
        (brand_id, department_code, department_name, description, status, created_at, updated_at)
    SELECT DISTINCT v_brand, ou.code, ou.name,
           CONCAT(v_reason, ' — compatibility mirror for org unit ', ou.code), 'active', v_now, v_now
      FROM hrms_positions p
      INNER JOIN hrms_org_units ou ON ou.id = p.org_unit_id AND ou.brand_id = p.brand_id
     WHERE p.brand_id = v_brand AND p.status = 'active' AND ou.status = 'active'
       AND NOT EXISTS (SELECT 1 FROM hrms_departments d
                        WHERE d.brand_id = v_brand AND d.department_code = ou.code AND d.status = 'active');

    -- 3. Point each hosting unit at its clean compatibility department.
    UPDATE hrms_org_units ou
      INNER JOIN hrms_departments d
              ON d.brand_id = ou.brand_id AND d.department_code = ou.code AND d.status = 'active'
       SET ou.legacy_department_id = d.id, ou.updated_at = v_now
     WHERE ou.brand_id = v_brand AND ou.status = 'active'
       AND (ou.legacy_department_id IS NULL OR ou.legacy_department_id <> d.id)
       AND EXISTS (SELECT 1 FROM hrms_positions p
                    WHERE p.brand_id = v_brand AND p.org_unit_id = ou.id AND p.status = 'active');

    -- ---------------------------------------------------------------
    -- 4. Clean compatibility designations for every active position whose
    --    designation is missing or retired. The designation code is the
    --    position code, so the mirror is deterministic and traceable.
    -- ---------------------------------------------------------------
    INSERT INTO hrms_designations
        (brand_id, department_id, designation_code, designation_name, description, status, created_at, updated_at)
    SELECT v_brand, d.id, p.position_code, p.position_name,
           CONCAT(v_reason, ' — compatibility mirror for position ', p.position_code), 'active', v_now, v_now
      FROM hrms_positions p
      INNER JOIN hrms_org_units ou ON ou.id = p.org_unit_id AND ou.brand_id = p.brand_id
      INNER JOIN hrms_departments d ON d.brand_id = v_brand AND d.department_code = ou.code AND d.status = 'active'
      LEFT JOIN hrms_designations cur ON cur.id = p.designation_id
     WHERE p.brand_id = v_brand AND p.status = 'active' AND ou.status = 'active'
       AND (cur.id IS NULL OR cur.status <> 'active')
       AND NOT EXISTS (SELECT 1 FROM hrms_designations g
                        WHERE g.brand_id = v_brand AND g.designation_code = p.position_code);

    -- 5. Relink active positions to the clean compatibility designation.
    UPDATE hrms_positions p
      INNER JOIN hrms_designations g
              ON g.brand_id = p.brand_id AND g.designation_code = p.position_code AND g.status = 'active'
       SET p.designation_id = g.id, p.updated_at = v_now
     WHERE p.brand_id = v_brand AND p.status = 'active'
       AND (p.designation_id IS NULL OR p.designation_id <> g.id);

    -- ---------------------------------------------------------------
    -- 6. Compatibility mirrors on hrms_users.
    --    Written ONLY for employees that already hold a fully valid
    --    authoritative assignment. The mirror is derived from the
    --    assignment, never the other way round.
    -- ---------------------------------------------------------------
    UPDATE hrms_users u
      INNER JOIN hrms_employee_position_assignments a
              ON a.employee_id = u.id AND a.brand_id = u.brand_id
             AND a.status = 'active' AND a.is_primary = 1
      INNER JOIN hrms_positions p    ON p.id = a.position_id AND p.brand_id = a.brand_id AND p.status = 'active'
      INNER JOIN hrms_org_units ou   ON ou.id = p.org_unit_id AND ou.brand_id = a.brand_id AND ou.status = 'active'
      INNER JOIN hrms_position_seats s ON s.id = a.seat_id AND s.brand_id = a.brand_id AND s.control_status IN ('active','future')
      INNER JOIN hrms_departments d  ON d.id = ou.legacy_department_id AND d.status = 'active'
      INNER JOIN hrms_designations g ON g.id = p.designation_id AND g.status = 'active'
       SET u.department_id = d.id, u.designation_id = g.id, u.updated_at = v_now
     WHERE u.brand_id = v_brand
       AND u.status = 'active'
       AND u.user_type = 'employee'
       AND u.factor_user_id > 0
       AND u.external_user_id > 0
       AND u.factor_verified_at IS NOT NULL
       AND (u.department_id IS NULL OR u.department_id <> d.id
            OR u.designation_id IS NULL OR u.designation_id <> g.id);

    -- ---------------------------------------------------------------
    -- 7. Manual-review / quarantine register.
    --    Active employees without an authoritative assignment are recorded
    --    as workforce exceptions so they stay visible in Employee Readiness
    --    instead of being guessed into a seat.
    --
    --    demo_test_quarantine : seeded demo/test identity evidence
    --    identity_review      : real-looking record with an identity mismatch
    -- ---------------------------------------------------------------
    INSERT INTO hrms_workforce_exceptions
        (brand_id, employee_id, exception_type, reason, status, created_at)
    SELECT v_brand, u.id, 'demo_test_quarantine',
           CONCAT(v_reason, ': seeded demo/test identity evidence on this record.'),
           'active', v_now
      FROM hrms_users u
     WHERE u.brand_id = v_brand AND u.user_type = 'employee' AND u.status = 'active'
       AND NOT EXISTS (SELECT 1 FROM hrms_employee_position_assignments a
                        WHERE a.employee_id = u.id AND a.brand_id = u.brand_id
                          AND a.status = 'active' AND a.is_primary = 1)
       AND (LOWER(COALESCE(u.work_email, '')) LIKE '%@efactor-payroll-demo.local'
            OR LOWER(COALESCE(u.external_email, '')) LIKE '%@efactor-payroll-demo.local'
            OR LOWER(COALESCE(u.work_email, '')) LIKE '%@demo.com'
            OR LOWER(COALESCE(u.work_email, '')) LIKE '%@demo.hrms'
            OR LOWER(COALESCE(u.work_email, '')) LIKE '%@talentdemo.test')
       AND NOT EXISTS (SELECT 1 FROM hrms_workforce_exceptions e
                        WHERE e.brand_id = v_brand AND e.employee_id = u.id
                          AND e.exception_type = 'demo_test_quarantine' AND e.status = 'active');

    INSERT INTO hrms_workforce_exceptions
        (brand_id, employee_id, exception_type, reason, status, created_at)
    SELECT v_brand, u.id, 'identity_review',
           CONCAT(v_reason, ': active verified employee with no authoritative assignment; owner decision required.'),
           'active', v_now
      FROM hrms_users u
     WHERE u.brand_id = v_brand AND u.user_type = 'employee' AND u.status = 'active'
       AND NOT EXISTS (SELECT 1 FROM hrms_employee_position_assignments a
                        WHERE a.employee_id = u.id AND a.brand_id = u.brand_id
                          AND a.status = 'active' AND a.is_primary = 1)
       AND NOT EXISTS (SELECT 1 FROM hrms_workforce_exceptions e
                        WHERE e.brand_id = v_brand AND e.employee_id = u.id AND e.status = 'active');

    -- ---------------------------------------------------------------
    -- POST-APPLY GUARDS
    -- ---------------------------------------------------------------
    SELECT COUNT(*) INTO v_count FROM (
        SELECT employee_id FROM hrms_employee_position_assignments
         WHERE brand_id = v_brand AND status = 'active' AND is_primary = 1
         GROUP BY employee_id HAVING COUNT(*) > 1) x;
    IF v_count > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'ABORT: post-apply duplicate active primary assignment';
    END IF;

    SELECT COUNT(*) INTO v_count FROM (
        SELECT department_code FROM hrms_departments WHERE brand_id = v_brand AND status = 'active'
         GROUP BY department_code HAVING COUNT(*) > 1) x;
    IF v_count > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'ABORT: post-apply duplicate active department code';
    END IF;

    SELECT COUNT(*) INTO v_count FROM (
        SELECT designation_code FROM hrms_designations WHERE brand_id = v_brand AND status = 'active'
         GROUP BY designation_code HAVING COUNT(*) > 1) x;
    IF v_count > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'ABORT: post-apply duplicate active designation code';
    END IF;

    SELECT COUNT(*) INTO v_count
      FROM hrms_users u
      INNER JOIN hrms_employee_position_assignments a
              ON a.employee_id = u.id AND a.brand_id = u.brand_id AND a.status = 'active' AND a.is_primary = 1
      LEFT JOIN hrms_departments d ON d.id = u.department_id
      LEFT JOIN hrms_designations g ON g.id = u.designation_id
     WHERE u.brand_id = v_brand
       AND (d.id IS NULL OR d.status <> 'active' OR g.id IS NULL OR g.status <> 'active');
    IF v_count > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'ABORT: post-apply assigned employee still mirrors a retired legacy master';
    END IF;

    COMMIT;
END$$

DELIMITER ;

CALL hrms_apply_ldr_v1();
DROP PROCEDURE IF EXISTS hrms_apply_ldr_v1;
