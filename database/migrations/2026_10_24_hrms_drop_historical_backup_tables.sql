-- HRMS V3 local cleanup. MySQL 5.7 compatible.
-- Drops historical snapshot tables only. Does not touch factor_db2 or erp_db.
-- Refuses to run if another table, view, routine, or trigger still references a target.
-- Restore from hrms_db_before_v3_cleanup_20261024.sql if this must be undone.

DROP PROCEDURE IF EXISTS hrms_v3_drop_historical_backup_tables;

DELIMITER $$
CREATE PROCEDURE hrms_v3_drop_historical_backup_tables()
BEGIN
    DECLARE target_count INT DEFAULT 0;
    DECLARE dependency_count INT DEFAULT 0;

    SELECT COUNT(*) INTO target_count
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME IN (
        'backup_demo_hrms_attendance_punches',
        'backup_demo_hrms_daily_attendance',
        'backup_demo_hrms_external_attendance_imports',
        'backup_demo_hrms_external_attendance_sync_runs',
        'backup_demo_hrms_external_device_mappings',
        'backup_emv1_hrms_departments',
        'backup_emv1_hrms_designations',
        'backup_emv1_hrms_org_units',
        'backup_emv1_hrms_position_seats',
        'backup_emv1_hrms_positions',
        'backup_emv1_hrms_users'
      );

    IF target_count = 0 THEN
        SELECT 'already_absent' AS hrms_v3_backup_table_cleanup;
    ELSE
        SELECT COUNT(*) INTO dependency_count
        FROM information_schema.KEY_COLUMN_USAGE
        WHERE REFERENCED_TABLE_SCHEMA = DATABASE()
          AND REFERENCED_TABLE_NAME IN (
            'backup_demo_hrms_attendance_punches',
            'backup_demo_hrms_daily_attendance',
            'backup_demo_hrms_external_attendance_imports',
            'backup_demo_hrms_external_attendance_sync_runs',
            'backup_demo_hrms_external_device_mappings',
            'backup_emv1_hrms_departments',
            'backup_emv1_hrms_designations',
            'backup_emv1_hrms_org_units',
            'backup_emv1_hrms_position_seats',
            'backup_emv1_hrms_positions',
            'backup_emv1_hrms_users'
          );

        SELECT dependency_count + COUNT(*) INTO dependency_count
        FROM information_schema.ROUTINES
        WHERE ROUTINE_SCHEMA = DATABASE()
          AND ROUTINE_NAME <> 'hrms_v3_drop_historical_backup_tables'
          AND ROUTINE_DEFINITION REGEXP 'backup_demo_hrms_|backup_emv1_hrms_';

        SELECT dependency_count + COUNT(*) INTO dependency_count
        FROM information_schema.VIEWS
        WHERE TABLE_SCHEMA = DATABASE()
          AND VIEW_DEFINITION REGEXP 'backup_demo_hrms_|backup_emv1_hrms_';

        SELECT dependency_count + COUNT(*) INTO dependency_count
        FROM information_schema.TRIGGERS
        WHERE TRIGGER_SCHEMA = DATABASE()
          AND ACTION_STATEMENT REGEXP 'backup_demo_hrms_|backup_emv1_hrms_';

        IF dependency_count <> 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'HRMS backup-table cleanup refused because a database dependency exists.';
        END IF;

        DROP TABLE IF EXISTS
            backup_demo_hrms_attendance_punches,
            backup_demo_hrms_daily_attendance,
            backup_demo_hrms_external_attendance_imports,
            backup_demo_hrms_external_attendance_sync_runs,
            backup_demo_hrms_external_device_mappings,
            backup_emv1_hrms_departments,
            backup_emv1_hrms_designations,
            backup_emv1_hrms_org_units,
            backup_emv1_hrms_position_seats,
            backup_emv1_hrms_positions,
            backup_emv1_hrms_users;
    END IF;
END$$
DELIMITER ;

CALL hrms_v3_drop_historical_backup_tables();
DROP PROCEDURE IF EXISTS hrms_v3_drop_historical_backup_tables;
