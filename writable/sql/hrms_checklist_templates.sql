-- HRMS checklist template tables (run on hrms_db)
-- Custom onboarding task and exit checklist requirements with system defaults.

CREATE TABLE IF NOT EXISTS `hrms_onboarding_task_requirements` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` INT UNSIGNED NOT NULL,
    `branch_id` INT UNSIGNED DEFAULT NULL,
    `department_id` INT UNSIGNED DEFAULT NULL,
    `designation_id` INT UNSIGNED DEFAULT NULL,
    `employment_type` VARCHAR(40) DEFAULT NULL,
    `task_key` VARCHAR(80) DEFAULT NULL,
    `task_title` VARCHAR(255) NOT NULL,
    `task_type` VARCHAR(40) NOT NULL DEFAULT 'general',
    `default_due_days` INT NOT NULL DEFAULT 0,
    `help_text` TEXT DEFAULT NULL,
    `is_required` TINYINT(1) NOT NULL DEFAULT 1,
    `is_system` TINYINT(1) NOT NULL DEFAULT 0,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_hrms_onb_task_req_brand` (`brand_id`),
    KEY `idx_hrms_onb_task_req_scope` (`brand_id`, `branch_id`, `department_id`, `designation_id`),
    KEY `idx_hrms_onb_task_req_key` (`brand_id`, `task_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `hrms_exit_checklist_requirements` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` INT UNSIGNED NOT NULL,
    `branch_id` INT UNSIGNED DEFAULT NULL,
    `department_id` INT UNSIGNED DEFAULT NULL,
    `item_key` VARCHAR(80) DEFAULT NULL,
    `item_title` VARCHAR(255) NOT NULL,
    `item_type` VARCHAR(40) NOT NULL DEFAULT 'general',
    `is_required` TINYINT(1) NOT NULL DEFAULT 1,
    `is_system` TINYINT(1) NOT NULL DEFAULT 0,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_hrms_exit_chk_req_brand` (`brand_id`),
    KEY `idx_hrms_exit_chk_req_scope` (`brand_id`, `branch_id`, `department_id`),
    KEY `idx_hrms_exit_chk_req_key` (`brand_id`, `item_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Optional task_key on instance rows for stable automation hooks
SET @col_exists = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_onboarding_tasks' AND COLUMN_NAME = 'task_key'
);
SET @sql = IF(@col_exists = 0,
    'ALTER TABLE `hrms_onboarding_tasks` ADD COLUMN `task_key` VARCHAR(80) DEFAULT NULL AFTER `task_type`, ADD KEY `idx_hrms_onb_task_key` (`brand_id`, `onboarding_id`, `task_key`)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_exit_checklist_items' AND COLUMN_NAME = 'item_key'
);
SET @sql = IF(@col_exists = 0,
    'ALTER TABLE `hrms_exit_checklist_items` ADD COLUMN `item_key` VARCHAR(80) DEFAULT NULL AFTER `item_type`, ADD KEY `idx_hrms_exit_chk_item_key` (`brand_id`, `exit_record_id`, `item_key`)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
