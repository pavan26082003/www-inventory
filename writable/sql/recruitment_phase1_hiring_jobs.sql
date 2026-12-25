-- Recruitment Phase 1 — Hiring & Jobs schema extensions
-- Idempotent / safe for existing hrms_db data
-- PHP/MySQL 5.7+ compatible

-- ---------------------------------------------------------------------------
-- 1) Backfill planned_headcount from legacy required_headcount
-- ---------------------------------------------------------------------------
UPDATE hrms_headcount_plans
SET planned_headcount = required_headcount
WHERE (planned_headcount IS NULL OR planned_headcount = 0)
  AND required_headcount > 0;

-- ---------------------------------------------------------------------------
-- 2) hrms_hiring_requests — return / exception / intake / conversion
-- ---------------------------------------------------------------------------
SET @db := DATABASE();

-- returned_by_user_id
SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_hiring_requests' AND COLUMN_NAME = 'returned_by_user_id'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE hrms_hiring_requests ADD COLUMN returned_by_user_id BIGINT UNSIGNED NULL AFTER review_note',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_hiring_requests' AND COLUMN_NAME = 'returned_at'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE hrms_hiring_requests ADD COLUMN returned_at DATETIME NULL AFTER returned_by_user_id',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_hiring_requests' AND COLUMN_NAME = 'return_reason'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE hrms_hiring_requests ADD COLUMN return_reason TEXT NULL AFTER returned_at',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_hiring_requests' AND COLUMN_NAME = 'return_history_json'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE hrms_hiring_requests ADD COLUMN return_history_json LONGTEXT NULL AFTER return_reason',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_hiring_requests' AND COLUMN_NAME = 'is_plan_exception'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE hrms_hiring_requests ADD COLUMN is_plan_exception TINYINT(1) NOT NULL DEFAULT 0 AFTER return_history_json',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_hiring_requests' AND COLUMN_NAME = 'exception_vacancies'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE hrms_hiring_requests ADD COLUMN exception_vacancies INT UNSIGNED NOT NULL DEFAULT 0 AFTER is_plan_exception',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_hiring_requests' AND COLUMN_NAME = 'exception_justification'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE hrms_hiring_requests ADD COLUMN exception_justification TEXT NULL AFTER exception_vacancies',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_hiring_requests' AND COLUMN_NAME = 'exception_type'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE hrms_hiring_requests ADD COLUMN exception_type ENUM(''hiring_exception'',''plan_increase'') NULL AFTER exception_justification',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_hiring_requests' AND COLUMN_NAME = 'exception_approved'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE hrms_hiring_requests ADD COLUMN exception_approved TINYINT(1) NOT NULL DEFAULT 0 AFTER exception_type',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_hiring_requests' AND COLUMN_NAME = 'hiring_manager_user_id'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE hrms_hiring_requests ADD COLUMN hiring_manager_user_id BIGINT UNSIGNED NULL AFTER exception_approved',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_hiring_requests' AND COLUMN_NAME = 'recruiter_user_id'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE hrms_hiring_requests ADD COLUMN recruiter_user_id BIGINT UNSIGNED NULL AFTER hiring_manager_user_id',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_hiring_requests' AND COLUMN_NAME = 'target_hire_date'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE hrms_hiring_requests ADD COLUMN target_hire_date DATE NULL AFTER recruiter_user_id',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_hiring_requests' AND COLUMN_NAME = 'intake_json'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE hrms_hiring_requests ADD COLUMN intake_json LONGTEXT NULL AFTER target_hire_date',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_hiring_requests' AND COLUMN_NAME = 'intake_completed_at'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE hrms_hiring_requests ADD COLUMN intake_completed_at DATETIME NULL AFTER intake_json',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_hiring_requests' AND COLUMN_NAME = 'intake_completed_by_user_id'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE hrms_hiring_requests ADD COLUMN intake_completed_by_user_id BIGINT UNSIGNED NULL AFTER intake_completed_at',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_hiring_requests' AND COLUMN_NAME = 'converted_by_user_id'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE hrms_hiring_requests ADD COLUMN converted_by_user_id BIGINT UNSIGNED NULL AFTER intake_completed_by_user_id',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_hiring_requests' AND COLUMN_NAME = 'converted_at'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE hrms_hiring_requests ADD COLUMN converted_at DATETIME NULL AFTER converted_by_user_id',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_hiring_requests' AND COLUMN_NAME = 'replacement_scope_justification'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE hrms_hiring_requests ADD COLUMN replacement_scope_justification TEXT NULL AFTER converted_at',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------------
-- 3) hrms_recruitment_jobs — intake snapshot + unplanned
-- ---------------------------------------------------------------------------
SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_recruitment_jobs' AND COLUMN_NAME = 'hiring_manager_user_id'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE hrms_recruitment_jobs ADD COLUMN hiring_manager_user_id BIGINT UNSIGNED NULL AFTER approved_at',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_recruitment_jobs' AND COLUMN_NAME = 'recruiter_user_id'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE hrms_recruitment_jobs ADD COLUMN recruiter_user_id BIGINT UNSIGNED NULL AFTER hiring_manager_user_id',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_recruitment_jobs' AND COLUMN_NAME = 'target_hire_date'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE hrms_recruitment_jobs ADD COLUMN target_hire_date DATE NULL AFTER recruiter_user_id',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_recruitment_jobs' AND COLUMN_NAME = 'is_unplanned'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE hrms_recruitment_jobs ADD COLUMN is_unplanned TINYINT(1) NOT NULL DEFAULT 0 AFTER target_hire_date',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_recruitment_jobs' AND COLUMN_NAME = 'unplanned_reason'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE hrms_recruitment_jobs ADD COLUMN unplanned_reason TEXT NULL AFTER is_unplanned',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'hrms_recruitment_jobs' AND COLUMN_NAME = 'material_change_note'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE hrms_recruitment_jobs ADD COLUMN material_change_note TEXT NULL AFTER unplanned_reason',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
