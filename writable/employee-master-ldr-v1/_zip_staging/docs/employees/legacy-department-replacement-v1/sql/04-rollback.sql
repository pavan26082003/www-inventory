-- =====================================================================
-- Employee Master — Legacy Department Replacement & Employee Reassignment V1
-- 04 — ROLLBACK
--
-- Restores the exact pre-slice state of every touched table from the
-- Phase 0 backup tables, then removes the structural rows this slice
-- created. Nothing historical is deleted.
--
-- REQUIRED: set @bk to the Phase 0 backup timestamp suffix, e.g.
--   SET @bk := '20260725_133334';
-- The backup tables are named bk_ldr_<suffix>_<table>.
--
-- Two rollback modes are provided:
--   MODE A (preferred) — restore compatibility mirrors and links from the
--                        backup tables, then delete the created rows.
--   MODE B (full)      — replace the whole table contents from backup.
--                        Only safe if no other work happened since.
-- =====================================================================

SET @brand_id := 1;
SET @bk := '20260725_133334';   -- <<< EDIT ME

-- ---------------------------------------------------------------------
-- Pre-rollback confirmation: what exists now vs what the backup holds.
-- ---------------------------------------------------------------------
SET @sql := CONCAT(
    'SELECT ''org_units'' AS t, (SELECT COUNT(*) FROM hrms_org_units WHERE brand_id = ', @brand_id, ') AS live,',
    ' (SELECT COUNT(*) FROM bk_ldr_', @bk, '_hrms_org_units WHERE brand_id = ', @brand_id, ') AS backup',
    ' UNION ALL SELECT ''departments'', (SELECT COUNT(*) FROM hrms_departments WHERE brand_id = ', @brand_id, '),',
    ' (SELECT COUNT(*) FROM bk_ldr_', @bk, '_hrms_departments WHERE brand_id = ', @brand_id, ')',
    ' UNION ALL SELECT ''designations'', (SELECT COUNT(*) FROM hrms_designations WHERE brand_id = ', @brand_id, '),',
    ' (SELECT COUNT(*) FROM bk_ldr_', @bk, '_hrms_designations WHERE brand_id = ', @brand_id, ')',
    ' UNION ALL SELECT ''workforce_exceptions'', (SELECT COUNT(*) FROM hrms_workforce_exceptions WHERE brand_id = ', @brand_id, '),',
    ' (SELECT COUNT(*) FROM bk_ldr_', @bk, '_hrms_workforce_exceptions WHERE brand_id = ', @brand_id, ')'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- =====================================================================
-- MODE A — targeted rollback
-- =====================================================================
START TRANSACTION;

-- A1. Restore hrms_users compatibility mirrors from the backup.
SET @sql := CONCAT(
    'UPDATE hrms_users u INNER JOIN bk_ldr_', @bk, '_hrms_users b ON b.id = u.id ',
    'SET u.department_id = b.department_id, u.designation_id = b.designation_id, u.updated_at = NOW() ',
    'WHERE u.brand_id = ', @brand_id, ' AND (u.department_id <=> b.department_id) = 0'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := CONCAT(
    'UPDATE hrms_users u INNER JOIN bk_ldr_', @bk, '_hrms_users b ON b.id = u.id ',
    'SET u.designation_id = b.designation_id, u.updated_at = NOW() ',
    'WHERE u.brand_id = ', @brand_id, ' AND (u.designation_id <=> b.designation_id) = 0'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- A2. Restore position -> designation links.
SET @sql := CONCAT(
    'UPDATE hrms_positions p INNER JOIN bk_ldr_', @bk, '_hrms_positions b ON b.id = p.id ',
    'SET p.designation_id = b.designation_id, p.updated_at = NOW() ',
    'WHERE p.brand_id = ', @brand_id
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- A3. Restore org unit -> legacy department links.
SET @sql := CONCAT(
    'UPDATE hrms_org_units o INNER JOIN bk_ldr_', @bk, '_hrms_org_units b ON b.id = o.id ',
    'SET o.legacy_department_id = b.legacy_department_id, o.updated_at = NOW() ',
    'WHERE o.brand_id = ', @brand_id
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- A4. Remove the workforce exceptions created by this slice.
--     Revoked rather than deleted where an audit trail is preferred:
--     swap the DELETE for the UPDATE below if you want to keep them.
-- UPDATE hrms_workforce_exceptions SET status = 'revoked', revoked_at = NOW()
--  WHERE brand_id = @brand_id AND reason LIKE 'Employee Master legacy department replacement V1%';
DELETE FROM hrms_workforce_exceptions
 WHERE brand_id = @brand_id
   AND reason LIKE 'Employee Master legacy department replacement V1%';

-- A5. Remove the compatibility designations created by this slice.
DELETE g FROM hrms_designations g
 WHERE g.brand_id = @brand_id
   AND g.designation_code IN ('AF-CORP-PAC','AF-CSOL-FE','AF-OPS-OTL','AF-PE-IOTSE')
   AND NOT EXISTS (SELECT 1 FROM hrms_positions p WHERE p.designation_id = g.id)
   AND NOT EXISTS (SELECT 1 FROM hrms_users u WHERE u.designation_id = g.id);

-- A6. Remove the compatibility departments created by this slice.
DELETE d FROM hrms_departments d
 WHERE d.brand_id = @brand_id
   AND d.department_code IN ('AF-CORP','AF-CSOL','AF-OPS','AF-PE')
   AND NOT EXISTS (SELECT 1 FROM hrms_users u WHERE u.department_id = d.id)
   AND NOT EXISTS (SELECT 1 FROM hrms_designations g WHERE g.department_id = d.id)
   AND NOT EXISTS (SELECT 1 FROM hrms_org_units o WHERE o.legacy_department_id = d.id);

-- A7. Remove the clean child organization units created by this slice.
--     Guarded: a unit that has acquired positions or children is kept.
DELETE o FROM hrms_org_units o
 WHERE o.brand_id = @brand_id
   AND o.code IN ('AF-PE-ENG','AF-OPS-PROD','AF-OPS-WH','AF-CORP-HR','AF-CORP-FIN','AF-CORP-ADM','AF-CORP-FAC')
   AND NOT EXISTS (SELECT 1 FROM hrms_positions p WHERE p.org_unit_id = o.id)
   AND NOT EXISTS (SELECT 1 FROM hrms_org_units c WHERE c.parent_id = o.id);

COMMIT;

-- ---------------------------------------------------------------------
-- Post-rollback verification
-- ---------------------------------------------------------------------
SELECT 'org_units_after_rollback' AS check_name, COUNT(*) AS actual, 7 AS expected
FROM hrms_org_units WHERE brand_id = @brand_id;

SELECT 'active_departments_after_rollback' AS check_name, COUNT(*) AS actual, 0 AS expected
FROM hrms_departments WHERE brand_id = @brand_id AND status = 'active';

SELECT 'active_primary_assignments_after_rollback' AS check_name, COUNT(*) AS actual, 4 AS expected
FROM hrms_employee_position_assignments WHERE brand_id = @brand_id AND status = 'active' AND is_primary = 1;

SELECT 'workforce_authority_after_rollback' AS check_name, authority_source AS actual, 'legacy_headcount' AS expected
FROM hrms_workforce_authority WHERE brand_id = @brand_id;

-- =====================================================================
-- MODE B — full table restore (destructive; use only if nothing else
-- has changed since the backup was taken).
--
-- SET FOREIGN_KEY_CHECKS = 0;
-- DELETE FROM hrms_org_units          WHERE brand_id = @brand_id;
-- DELETE FROM hrms_departments        WHERE brand_id = @brand_id;
-- DELETE FROM hrms_designations       WHERE brand_id = @brand_id;
-- DELETE FROM hrms_workforce_exceptions WHERE brand_id = @brand_id;
-- INSERT INTO hrms_org_units            SELECT * FROM bk_ldr_<suffix>_hrms_org_units            WHERE brand_id = @brand_id;
-- INSERT INTO hrms_departments          SELECT * FROM bk_ldr_<suffix>_hrms_departments          WHERE brand_id = @brand_id;
-- INSERT INTO hrms_designations         SELECT * FROM bk_ldr_<suffix>_hrms_designations         WHERE brand_id = @brand_id;
-- INSERT INTO hrms_workforce_exceptions SELECT * FROM bk_ldr_<suffix>_hrms_workforce_exceptions WHERE brand_id = @brand_id;
-- SET FOREIGN_KEY_CHECKS = 1;
--
-- Alternatively restore the mysqldump taken in Phase 0:
--   writable/backups/employee-master-department-reassignment-<ts>/db/pre-change-dump.sql
-- =====================================================================
