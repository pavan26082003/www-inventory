-- Local disposable database only.
-- Drops three HRMS-owned tables that were also created inside erp_db.
-- Refuses to run on erp_db, factor_db2, or any other schema.
-- MySQL 5.7 compatible. No FOREIGN_KEY_CHECKS change.

DROP PROCEDURE IF EXISTS erp_drop_misplaced_hrms_tables;

DELIMITER $$
CREATE PROCEDURE erp_drop_misplaced_hrms_tables()
BEGIN
    DECLARE v_deps INT DEFAULT 0;

    IF DATABASE() <> 'erp_db_factor_disposable' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'refusing_cleanup_outside_disposable_erp_database';
    END IF;

    SELECT COUNT(*) INTO v_deps
    FROM (
        SELECT CONSTRAINT_NAME AS obj
        FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = DATABASE()
          AND REFERENCED_TABLE_NAME IN (
              'hrms_onboarding_document_checklist',
              'hrms_onboarding_document_requirements',
              'hrms_payroll_finance_exports'
          )
        UNION ALL
        SELECT TABLE_NAME
        FROM information_schema.VIEWS
        WHERE TABLE_SCHEMA = DATABASE()
          AND (
              VIEW_DEFINITION LIKE '%hrms_onboarding_document_checklist%'
              OR VIEW_DEFINITION LIKE '%hrms_onboarding_document_requirements%'
              OR VIEW_DEFINITION LIKE '%hrms_payroll_finance_exports%'
          )
        UNION ALL
        SELECT ROUTINE_NAME
        FROM information_schema.ROUTINES
        WHERE ROUTINE_SCHEMA = DATABASE()
          AND ROUTINE_NAME <> 'erp_drop_misplaced_hrms_tables'
          AND (
              ROUTINE_DEFINITION LIKE '%hrms_onboarding_document_checklist%'
              OR ROUTINE_DEFINITION LIKE '%hrms_onboarding_document_requirements%'
              OR ROUTINE_DEFINITION LIKE '%hrms_payroll_finance_exports%'
          )
    ) deps;

    IF v_deps > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'misplaced_hrms_tables_still_have_dependencies';
    END IF;

    DROP TABLE IF EXISTS hrms_onboarding_document_checklist;
    DROP TABLE IF EXISTS hrms_onboarding_document_requirements;
    DROP TABLE IF EXISTS hrms_payroll_finance_exports;

    SELECT 'misplaced_hrms_tables_removed' AS result, DATABASE() AS schema_name;
END$$
DELIMITER ;

CALL erp_drop_misplaced_hrms_tables();
DROP PROCEDURE IF EXISTS erp_drop_misplaced_hrms_tables;
