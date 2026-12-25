-- REVIEWED CLEANUP. Drops only 29 byte-for-byte exported redundant snapshots.
-- MySQL DDL causes implicit commits; the pre-drop guards therefore run first.
USE hrms_db;

DELIMITER $$
DROP PROCEDURE IF EXISTS rc_drop_confirmed_backup_tables$$
CREATE PROCEDURE rc_drop_confirmed_backup_tables()
BEGIN
    DECLARE target_count INT DEFAULT 0;
    DECLARE dependency_count INT DEFAULT 0;

    SELECT COUNT(*) INTO target_count
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = 'hrms_db'
      AND TABLE_NAME IN (
        'backup_em_visible_v2_hrms_departments','backup_em_visible_v2_hrms_designations',
        'backup_em_visible_v2_hrms_org_units','backup_em_visible_v2_hrms_position_seats',
        'backup_em_visible_v2_hrms_positions','backup_em_visible_v2_hrms_users',
        'backup_em_visible_v2_hrms_workforce_exceptions','bk_ldr_20260725_133334_hrms_departments',
        'bk_ldr_20260725_133334_hrms_designations','bk_ldr_20260725_133334_hrms_employee_job_assignments',
        'bk_ldr_20260725_133334_hrms_employee_position_assignments','bk_ldr_20260725_133334_hrms_headcount_plans',
        'bk_ldr_20260725_133334_hrms_org_units','bk_ldr_20260725_133334_hrms_position_seats',
        'bk_ldr_20260725_133334_hrms_positions','bk_ldr_20260725_133334_hrms_users',
        'bk_ldr_20260725_133334_hrms_workforce_authority','bk_ldr_20260725_133334_hrms_workforce_exceptions',
        'bk_ldr________________20260725_hrms_departments','bk_ldr________________20260725_hrms_designations',
        'bk_ldr________________20260725_hrms_employee_job_assignments','bk_ldr________________20260725_hrms_employee_position_assignment',
        'bk_ldr________________20260725_hrms_headcount_plans','bk_ldr________________20260725_hrms_org_units',
        'bk_ldr________________20260725_hrms_position_seats','bk_ldr________________20260725_hrms_positions',
        'bk_ldr________________20260725_hrms_users','bk_ldr________________20260725_hrms_workforce_authority',
        'bk_ldr________________20260725_hrms_workforce_exceptions'
      );
    IF target_count <> 29 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cleanup refused: expected all 29 exported tables to exist.';
    END IF;

    SELECT COUNT(*) INTO dependency_count
    FROM information_schema.KEY_COLUMN_USAGE
    WHERE REFERENCED_TABLE_SCHEMA = 'hrms_db'
      AND REFERENCED_TABLE_NAME IN (
        'backup_em_visible_v2_hrms_departments','backup_em_visible_v2_hrms_designations',
        'backup_em_visible_v2_hrms_org_units','backup_em_visible_v2_hrms_position_seats',
        'backup_em_visible_v2_hrms_positions','backup_em_visible_v2_hrms_users',
        'backup_em_visible_v2_hrms_workforce_exceptions','bk_ldr_20260725_133334_hrms_departments',
        'bk_ldr_20260725_133334_hrms_designations','bk_ldr_20260725_133334_hrms_employee_job_assignments',
        'bk_ldr_20260725_133334_hrms_employee_position_assignments','bk_ldr_20260725_133334_hrms_headcount_plans',
        'bk_ldr_20260725_133334_hrms_org_units','bk_ldr_20260725_133334_hrms_position_seats',
        'bk_ldr_20260725_133334_hrms_positions','bk_ldr_20260725_133334_hrms_users',
        'bk_ldr_20260725_133334_hrms_workforce_authority','bk_ldr_20260725_133334_hrms_workforce_exceptions',
        'bk_ldr________________20260725_hrms_departments','bk_ldr________________20260725_hrms_designations',
        'bk_ldr________________20260725_hrms_employee_job_assignments','bk_ldr________________20260725_hrms_employee_position_assignment',
        'bk_ldr________________20260725_hrms_headcount_plans','bk_ldr________________20260725_hrms_org_units',
        'bk_ldr________________20260725_hrms_position_seats','bk_ldr________________20260725_hrms_positions',
        'bk_ldr________________20260725_hrms_users','bk_ldr________________20260725_hrms_workforce_authority',
        'bk_ldr________________20260725_hrms_workforce_exceptions'
      );
    SELECT dependency_count + COUNT(*) INTO dependency_count
    FROM information_schema.ROUTINES
    WHERE ROUTINE_SCHEMA IN ('hrms_db', 'erp_db', 'factor_db2')
      AND NOT (ROUTINE_SCHEMA = 'hrms_db' AND ROUTINE_NAME = 'rc_drop_confirmed_backup_tables')
      AND ROUTINE_DEFINITION REGEXP 'backup_em_visible_v2|bk_ldr_20260725_133334|bk_ldr________________20260725';
    SELECT dependency_count + COUNT(*) INTO dependency_count
    FROM information_schema.VIEWS
    WHERE TABLE_SCHEMA IN ('hrms_db', 'erp_db', 'factor_db2')
      AND VIEW_DEFINITION REGEXP 'backup_em_visible_v2|bk_ldr_20260725_133334|bk_ldr________________20260725';
    SELECT dependency_count + COUNT(*) INTO dependency_count
    FROM information_schema.TRIGGERS
    WHERE TRIGGER_SCHEMA IN ('hrms_db', 'erp_db', 'factor_db2')
      AND ACTION_STATEMENT REGEXP 'backup_em_visible_v2|bk_ldr_20260725_133334|bk_ldr________________20260725';
    IF dependency_count <> 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cleanup refused: a database dependency was found.';
    END IF;

    IF (SELECT COUNT(*) FROM backup_em_visible_v2_hrms_departments) <> 15
       OR (SELECT COUNT(*) FROM backup_em_visible_v2_hrms_designations) <> 20
       OR (SELECT COUNT(*) FROM backup_em_visible_v2_hrms_org_units) <> 14
       OR (SELECT COUNT(*) FROM backup_em_visible_v2_hrms_position_seats) <> 4
       OR (SELECT COUNT(*) FROM backup_em_visible_v2_hrms_positions) <> 4
       OR (SELECT COUNT(*) FROM backup_em_visible_v2_hrms_users) <> 23
       OR (SELECT COUNT(*) FROM backup_em_visible_v2_hrms_workforce_exceptions) <> 7
       OR (SELECT COUNT(*) FROM bk_ldr_20260725_133334_hrms_departments) <> 17
       OR (SELECT COUNT(*) FROM bk_ldr_20260725_133334_hrms_designations) <> 26
       OR (SELECT COUNT(*) FROM bk_ldr_20260725_133334_hrms_employee_job_assignments) <> 24
       OR (SELECT COUNT(*) FROM bk_ldr_20260725_133334_hrms_employee_position_assignments) <> 4
       OR (SELECT COUNT(*) FROM bk_ldr_20260725_133334_hrms_headcount_plans) <> 1
       OR (SELECT COUNT(*) FROM bk_ldr_20260725_133334_hrms_org_units) <> 13
       OR (SELECT COUNT(*) FROM bk_ldr_20260725_133334_hrms_position_seats) <> 4
       OR (SELECT COUNT(*) FROM bk_ldr_20260725_133334_hrms_positions) <> 4
       OR (SELECT COUNT(*) FROM bk_ldr_20260725_133334_hrms_users) <> 29
       OR (SELECT COUNT(*) FROM bk_ldr_20260725_133334_hrms_workforce_authority) <> 1
       OR (SELECT COUNT(*) FROM bk_ldr_20260725_133334_hrms_workforce_exceptions) <> 0
       OR (SELECT COUNT(*) FROM bk_ldr________________20260725_hrms_departments) <> 22
       OR (SELECT COUNT(*) FROM bk_ldr________________20260725_hrms_designations) <> 31
       OR (SELECT COUNT(*) FROM bk_ldr________________20260725_hrms_employee_job_assignments) <> 24
       OR (SELECT COUNT(*) FROM bk_ldr________________20260725_hrms_employee_position_assignment) <> 5
       OR (SELECT COUNT(*) FROM bk_ldr________________20260725_hrms_headcount_plans) <> 1
       OR (SELECT COUNT(*) FROM bk_ldr________________20260725_hrms_org_units) <> 21
       OR (SELECT COUNT(*) FROM bk_ldr________________20260725_hrms_position_seats) <> 5
       OR (SELECT COUNT(*) FROM bk_ldr________________20260725_hrms_positions) <> 5
       OR (SELECT COUNT(*) FROM bk_ldr________________20260725_hrms_users) <> 29
       OR (SELECT COUNT(*) FROM bk_ldr________________20260725_hrms_workforce_authority) <> 1
       OR (SELECT COUNT(*) FROM bk_ldr________________20260725_hrms_workforce_exceptions) <> 7 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cleanup refused: row counts changed after the reviewed export.';
    END IF;

    DROP TABLE
      backup_em_visible_v2_hrms_departments,
      backup_em_visible_v2_hrms_designations,
      backup_em_visible_v2_hrms_org_units,
      backup_em_visible_v2_hrms_position_seats,
      backup_em_visible_v2_hrms_positions,
      backup_em_visible_v2_hrms_users,
      backup_em_visible_v2_hrms_workforce_exceptions,
      bk_ldr_20260725_133334_hrms_departments,
      bk_ldr_20260725_133334_hrms_designations,
      bk_ldr_20260725_133334_hrms_employee_job_assignments,
      bk_ldr_20260725_133334_hrms_employee_position_assignments,
      bk_ldr_20260725_133334_hrms_headcount_plans,
      bk_ldr_20260725_133334_hrms_org_units,
      bk_ldr_20260725_133334_hrms_position_seats,
      bk_ldr_20260725_133334_hrms_positions,
      bk_ldr_20260725_133334_hrms_users,
      bk_ldr_20260725_133334_hrms_workforce_authority,
      bk_ldr_20260725_133334_hrms_workforce_exceptions,
      bk_ldr________________20260725_hrms_departments,
      bk_ldr________________20260725_hrms_designations,
      bk_ldr________________20260725_hrms_employee_job_assignments,
      bk_ldr________________20260725_hrms_employee_position_assignment,
      bk_ldr________________20260725_hrms_headcount_plans,
      bk_ldr________________20260725_hrms_org_units,
      bk_ldr________________20260725_hrms_position_seats,
      bk_ldr________________20260725_hrms_positions,
      bk_ldr________________20260725_hrms_users,
      bk_ldr________________20260725_hrms_workforce_authority,
      bk_ldr________________20260725_hrms_workforce_exceptions;
END$$
DELIMITER ;

CALL rc_drop_confirmed_backup_tables();
DROP PROCEDURE rc_drop_confirmed_backup_tables;
