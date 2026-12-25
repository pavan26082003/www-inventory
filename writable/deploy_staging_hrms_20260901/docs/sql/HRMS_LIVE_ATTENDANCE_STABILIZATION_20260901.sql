-- HRMS live attendance stabilization patch (idempotent where possible)
-- Apply on hrms_db only after backup. Safe to re-run column checks manually.
-- PHP 7.4 / MySQL 5.7+ compatible.

USE `hrms_db`;

-- Self-attendance daily attendance evidence columns (skip if already present)
SET @sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE `hrms_daily_attendance` ADD COLUMN `attendance_source_key` varchar(50) DEFAULT NULL AFTER `source`',
        'SELECT ''attendance_source_key exists'' AS info'
    )
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'hrms_daily_attendance'
      AND column_name = 'attendance_source_key'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE `hrms_daily_attendance` ADD COLUMN `evidence_status` varchar(50) DEFAULT NULL AFTER `attendance_source_key`',
        'SELECT ''evidence_status exists'' AS info'
    )
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'hrms_daily_attendance'
      AND column_name = 'evidence_status'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE `hrms_daily_attendance` ADD COLUMN `evidence_resolved_at` datetime DEFAULT NULL AFTER `evidence_status`',
        'SELECT ''evidence_resolved_at exists'' AS info'
    )
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'hrms_daily_attendance'
      AND column_name = 'evidence_resolved_at'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE `hrms_daily_attendance` ADD COLUMN `evidence_resolved_by_user_id` bigint unsigned DEFAULT NULL AFTER `evidence_resolved_at`',
        'SELECT ''evidence_resolved_by_user_id exists'' AS info'
    )
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'hrms_daily_attendance'
      AND column_name = 'evidence_resolved_by_user_id'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE `hrms_daily_attendance` ADD COLUMN `calculation_breakdown_json` longtext NULL AFTER `notes`',
        'SELECT ''calculation_breakdown_json exists'' AS info'
    )
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'hrms_daily_attendance'
      AND column_name = 'calculation_breakdown_json'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Ensure mobile GPS punch source is accepted when punch table exists
SET @sql := (
    SELECT IF(
        COUNT(*) > 0,
        'ALTER TABLE `hrms_attendance_punches` MODIFY `punch_source` enum(''device'',''manual'',''bulk_import'',''correction'',''mobile_gps'') NOT NULL DEFAULT ''device''',
        'SELECT ''hrms_attendance_punches missing'' AS info'
    )
    FROM information_schema.tables
    WHERE table_schema = DATABASE()
      AND table_name = 'hrms_attendance_punches'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
