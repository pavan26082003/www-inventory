-- Emergency restore for the exact 29 tables removed by 03_DROP_CONFIRMED_BACKUP_TABLES.sql.
-- Run from the project root with the mysql CLI so SOURCE resolves correctly.
-- Refuses to continue if any target name already exists; resolve partial restores first.
USE hrms_db;

DELIMITER $$
DROP PROCEDURE IF EXISTS rc_assert_backup_restore_safe$$
CREATE PROCEDURE rc_assert_backup_restore_safe()
BEGIN
    DECLARE existing_count INT DEFAULT 0;
    SELECT COUNT(*) INTO existing_count
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = 'hrms_db'
      AND (TABLE_NAME LIKE 'backup_em_visible_v2\\_%' ESCAPE '\\'
           OR TABLE_NAME LIKE 'bk_ldr_20260725_133334\\_%' ESCAPE '\\'
           OR TABLE_NAME LIKE 'bk_ldr________________20260725\\_%' ESCAPE '\\');
    IF existing_count <> 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Restore refused: one or more target table names already exist.';
    END IF;
END$$
DELIMITER ;
CALL rc_assert_backup_restore_safe();
DROP PROCEDURE rc_assert_backup_restore_safe;

SOURCE writable/backups/hrms-database-table-cleanup-20260731-160050/confirmed-backup-tables.sql;

SELECT COUNT(*) AS restored_tables,
       29 AS expected
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'hrms_db'
  AND (TABLE_NAME LIKE 'backup_em_visible_v2\\_%' ESCAPE '\\'
       OR TABLE_NAME LIKE 'bk_ldr_20260725_133334\\_%' ESCAPE '\\'
       OR TABLE_NAME LIKE 'bk_ldr________________20260725\\_%' ESCAPE '\\');
