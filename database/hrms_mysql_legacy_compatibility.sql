-- =============================================================================
-- HRMS MySQL/MariaDB legacy deployment compatibility normalization
-- =============================================================================
-- Target baseline:
--   CHARACTER SET utf8mb4
--   COLLATE utf8mb4_general_ci
--
-- Scope: HRMS database only (`hrms_db` by default).
-- Safe operations only: no DROP DATABASE, TRUNCATE, DELETE, or FK removal.
--
-- Run pre-checks first (see audit doc), take a backup, then execute on staging
-- before production. Re-running after normalization is generally harmless.
--
-- Exact production compatibility still requires:
--   SELECT VERSION();
-- =============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_general_ci;

-- Adjust if your HRMS database name differs.
USE `hrms_db`;

-- -----------------------------------------------------------------------------
-- 1) Database default (does not convert existing tables by itself)
-- -----------------------------------------------------------------------------
ALTER DATABASE `hrms_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

-- -----------------------------------------------------------------------------
-- 2) Convert all base tables not already on utf8mb4_general_ci
--    Uses information_schema so only incompatible tables are touched.
-- -----------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS hrms_normalize_collations;

DELIMITER $$
CREATE PROCEDURE hrms_normalize_collations()
BEGIN
  DECLARE done INT DEFAULT FALSE;
  DECLARE tbl VARCHAR(128);
  DECLARE cur CURSOR FOR
    SELECT TABLE_NAME
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_TYPE = 'BASE TABLE'
      AND (TABLE_COLLATION IS NULL OR TABLE_COLLATION <> 'utf8mb4_general_ci');
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;

  OPEN cur;
  read_loop: LOOP
    FETCH cur INTO tbl;
    IF done THEN
      LEAVE read_loop;
    END IF;

    SET @sql = CONCAT(
      'ALTER TABLE `',
      REPLACE(tbl, '`', '``'),
      '` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci'
    );
    PREPARE stmt FROM @sql;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
  END LOOP;
  CLOSE cur;
END$$
DELIMITER ;

CALL hrms_normalize_collations();
DROP PROCEDURE hrms_normalize_collations;

-- -----------------------------------------------------------------------------
-- 3) Preserve intentional case-sensitive SHA-256 hash columns
--    (CONVERT TO may otherwise promote ascii columns to utf8mb4)
-- -----------------------------------------------------------------------------
ALTER TABLE `hrms_location_attendance_events`
  MODIFY `live_photo_sha256` CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  MODIFY `evidence_hash` CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL;

-- -----------------------------------------------------------------------------
-- 4) Attendance read view: pin TIME_FORMAT output to legacy-safe collation
--    MySQL 8+ otherwise exposes utf8mb4_0900_ai_ci on derived VARCHAR columns.
-- -----------------------------------------------------------------------------
DROP VIEW IF EXISTS `hrms_v_daily_attendance`;

CREATE VIEW `hrms_v_daily_attendance` AS
SELECT
  `da`.`id` AS `id`,
  `da`.`brand_id` AS `brand_id`,
  `da`.`branch_id` AS `branch_id`,
  `b`.`branch_name` AS `branch_name`,
  `da`.`user_id` AS `user_id`,
  `u`.`employee_code` AS `employee_code`,
  `u`.`biometric_code` AS `biometric_code`,
  `u`.`display_name` AS `display_name`,
  `u`.`work_email` AS `work_email`,
  `u`.`mobile` AS `mobile`,
  `da`.`department_id` AS `department_id`,
  `d`.`department_name` AS `department_name`,
  `da`.`designation_id` AS `designation_id`,
  `des`.`designation_name` AS `designation_name`,
  `da`.`shift_id` AS `shift_id`,
  `s`.`shift_name` AS `shift_name`,
  `s`.`shift_code` AS `shift_code`,
  `da`.`attendance_location_id` AS `attendance_location_id`,
  `al`.`location_name` AS `location_name`,
  `da`.`attendance_date` AS `attendance_date`,
  `da`.`scheduled_start_time` AS `scheduled_start_time`,
  `da`.`scheduled_end_time` AS `scheduled_end_time`,
  `da`.`check_in_at` AS `check_in_at`,
  `da`.`check_out_at` AS `check_out_at`,
  CAST(TIME_FORMAT(`da`.`check_in_at`, '%h:%i %p') AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_general_ci AS `check_in_display`,
  CAST(TIME_FORMAT(`da`.`check_out_at`, '%h:%i %p') AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_general_ci AS `check_out_display`,
  `da`.`work_minutes` AS `work_minutes`,
  `da`.`late_minutes` AS `late_minutes`,
  `da`.`early_leave_minutes` AS `early_leave_minutes`,
  `da`.`overtime_minutes` AS `overtime_minutes`,
  `da`.`status` AS `status`,
  `da`.`approval_status` AS `approval_status`,
  `da`.`source` AS `source`,
  `da`.`is_manual` AS `is_manual`,
  `da`.`is_correction_applied` AS `is_correction_applied`,
  `da`.`manual_reason` AS `manual_reason`,
  `da`.`notes` AS `notes`,
  `da`.`created_at` AS `created_at`,
  `da`.`updated_at` AS `updated_at`
FROM `hrms_daily_attendance` `da`
JOIN `hrms_users` `u` ON `u`.`id` = `da`.`user_id`
LEFT JOIN `hrms_branches` `b` ON `b`.`id` = `da`.`branch_id`
LEFT JOIN `hrms_departments` `d` ON `d`.`id` = `da`.`department_id`
LEFT JOIN `hrms_designations` `des` ON `des`.`id` = `da`.`designation_id`
LEFT JOIN `hrms_shifts` `s` ON `s`.`id` = `da`.`shift_id`
LEFT JOIN `hrms_attendance_locations` `al` ON `al`.`id` = `da`.`attendance_location_id`;

-- -----------------------------------------------------------------------------
-- 5) Post-run verification (read-only)
-- -----------------------------------------------------------------------------
-- SELECT DEFAULT_CHARACTER_SET_NAME, DEFAULT_COLLATION_NAME
-- FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = DATABASE();
--
-- SELECT TABLE_COLLATION, COUNT(*) AS table_count
-- FROM information_schema.TABLES
-- WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'
-- GROUP BY TABLE_COLLATION;
--
-- SELECT COLLATION_NAME, COUNT(*) AS column_count
-- FROM information_schema.COLUMNS
-- WHERE TABLE_SCHEMA = DATABASE()
--   AND DATA_TYPE IN ('char','varchar','text','tinytext','mediumtext','longtext','enum','set')
-- GROUP BY COLLATION_NAME;
--
-- Four-byte UTF-8 smoke test (optional):
-- SELECT CHAR_LENGTH('test emoji 🎉') AS emoji_char_length;
