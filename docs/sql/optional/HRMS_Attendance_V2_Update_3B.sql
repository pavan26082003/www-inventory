-- HRMS Attendance Settings V2 — Update 3B
-- Target: hrms_db only. Rerunnable. Back up first. Pause attendance writes while migrating indexes.
-- Incorporates Update 2B multiple-session requirements + reusable attendance presets.
USE `hrms_db`;

SELECT DATABASE() AS target_database;

-- ---------------------------------------------------------------------------
-- A) Multiple sessions on hrms_location_attendance_events
-- ---------------------------------------------------------------------------
SET @table_ok := (
  SELECT COUNT(*) FROM information_schema.TABLES
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'hrms_location_attendance_events'
    AND ENGINE = 'InnoDB'
);

SET @has_session := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'hrms_location_attendance_events'
    AND COLUMN_NAME = 'session_no'
);

SET @sql := IF(
  @table_ok = 1 AND @has_session = 0,
  'ALTER TABLE `hrms_location_attendance_events` ADD COLUMN `session_no` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `action`',
  'SELECT ''session_no already present or table needs review'' AS migration_note'
);
PREPARE u3b_stmt FROM @sql; EXECUTE u3b_stmt; DEALLOCATE PREPARE u3b_stmt;

-- Safe backfill: all existing rows keep session_no = 1 (DEFAULT). Ambiguous multi-pair history is not invented.

SET @column_ok := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'hrms_location_attendance_events'
    AND COLUMN_NAME = 'session_no'
    AND DATA_TYPE = 'int'
    AND COLUMN_TYPE LIKE '%unsigned%'
    AND IS_NULLABLE = 'NO'
);

SET @index_exists := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'hrms_location_attendance_events'
    AND INDEX_NAME = 'uq_hrms_location_attendance_session'
);

SET @sql := IF(
  @table_ok = 1 AND @column_ok = 1 AND @index_exists = 0,
  'ALTER TABLE `hrms_location_attendance_events` ADD UNIQUE KEY `uq_hrms_location_attendance_session` (`brand_id`,`user_id`,`attendance_date`,`session_no`,`action`)',
  'SELECT ''session unique index already exists or column needs review'' AS migration_note'
);
PREPARE u3b_stmt FROM @sql; EXECUTE u3b_stmt; DEALLOCATE PREPARE u3b_stmt;

SET @new_index := (
  SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'hrms_location_attendance_events'
    AND INDEX_NAME = 'uq_hrms_location_attendance_session'
    AND NON_UNIQUE = 0
);

SET @old_index := (
  SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'hrms_location_attendance_events'
    AND INDEX_NAME = 'uq_hrms_location_attendance_action'
    AND NON_UNIQUE = 0
);

SET @sql := IF(
  @table_ok = 1 AND @column_ok = 1
    AND @new_index = 'brand_id,user_id,attendance_date,session_no,action'
    AND @old_index = 'brand_id,user_id,attendance_date,action',
  'ALTER TABLE `hrms_location_attendance_events` DROP INDEX `uq_hrms_location_attendance_action`',
  'SELECT ''old action unique already absent or indexes need review'' AS migration_note'
);
PREPARE u3b_stmt FROM @sql; EXECUTE u3b_stmt; DEALLOCATE PREPARE u3b_stmt;

-- Ensure office is present on attendance_mode enum without destroying other values.
SET @mode_type := (
  SELECT COLUMN_TYPE FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'hrms_location_attendance_events'
    AND COLUMN_NAME = 'attendance_mode'
);
SET @has_office := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'hrms_location_attendance_events'
    AND COLUMN_NAME = 'attendance_mode'
    AND COLUMN_TYPE LIKE '%''office''%'
);
SET @sql := IF(
  @table_ok = 1 AND @has_office = 0 AND @mode_type IS NOT NULL,
  'ALTER TABLE `hrms_location_attendance_events` MODIFY COLUMN `attendance_mode` ENUM(''office'',''field'',''remote'',''hybrid'') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL',
  'SELECT ''attendance_mode already includes office or needs manual review'' AS migration_note'
);
PREPARE u3b_stmt FROM @sql; EXECUTE u3b_stmt; DEALLOCATE PREPARE u3b_stmt;

-- ---------------------------------------------------------------------------
-- B) Reusable attendance profile presets
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `hrms_attendance_profile_presets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `preset_code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `preset_name` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `attendance_mode` enum('office','field','remote','hybrid') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'office',
  `preset_version` int unsigned NOT NULL DEFAULT 1,
  `config_json` json NOT NULL,
  `status` enum('active','inactive','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_att_presets_brand_code` (`brand_id`,`preset_code`),
  KEY `idx_hrms_att_presets_brand_status` (`brand_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- C) Final status
-- ---------------------------------------------------------------------------
SET @final_index := (
  SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'hrms_location_attendance_events'
    AND INDEX_NAME = 'uq_hrms_location_attendance_session'
    AND NON_UNIQUE = 0
);
SET @old_remaining := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'hrms_location_attendance_events'
    AND INDEX_NAME = 'uq_hrms_location_attendance_action'
);
SET @final_mode := (
  SELECT COLUMN_TYPE FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'hrms_location_attendance_events'
    AND COLUMN_NAME = 'attendance_mode'
);
SET @presets_ok := (
  SELECT COUNT(*) FROM information_schema.TABLES
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'hrms_attendance_profile_presets'
);

SELECT
  IF(
    @table_ok = 1 AND @column_ok = 1
      AND @final_index = 'brand_id,user_id,attendance_date,session_no,action'
      AND @old_remaining = 0
      AND @final_mode LIKE '%''office''%'
      AND @presets_ok = 1,
    'READY',
    'STOP: CHECK SCHEMA BEFORE ENABLING MULTIPLE SESSIONS / PRESETS'
  ) AS update_3b_status,
  @final_index AS new_unique_index,
  @old_remaining AS old_index_remaining,
  @final_mode AS attendance_mode_type,
  @presets_ok AS presets_table_present;
