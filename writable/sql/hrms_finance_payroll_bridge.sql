-- HRMS → Finance payroll bridge tracking table (hrms_db)
-- Safe patch: checks INFORMATION_SCHEMA before CREATE

SET @db_name = DATABASE();

SET @table_exists = (
    SELECT COUNT(*)
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = @db_name
      AND TABLE_NAME = 'hrms_payroll_finance_exports'
);

SET @sql = IF(
    @table_exists = 0,
    'CREATE TABLE `hrms_payroll_finance_exports` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `brand_id` INT UNSIGNED NOT NULL,
        `payroll_run_id` INT UNSIGNED NOT NULL,
        `payroll_run_no` VARCHAR(120) DEFAULT NULL,
        `request_no` VARCHAR(120) NOT NULL,
        `config_snapshot_id` VARCHAR(120) DEFAULT NULL,
        `finance_request_id` INT UNSIGNED DEFAULT NULL,
        `finance_request_no` VARCHAR(120) DEFAULT NULL,
        `callback_reference` VARCHAR(120) DEFAULT NULL,
        `finance_status` VARCHAR(40) NOT NULL DEFAULT 'pending',
        `payment_status` VARCHAR(40) NOT NULL DEFAULT 'pending',
        `payload_json` LONGTEXT NULL,
        `response_json` LONGTEXT NULL,
        `callback_json` LONGTEXT NULL,
        `sent_by_user_id` INT UNSIGNED DEFAULT NULL,
        `sent_at` DATETIME DEFAULT NULL,
        `paid_at` DATETIME DEFAULT NULL,
        `failed_at` DATETIME DEFAULT NULL,
        `error_message` VARCHAR(500) DEFAULT NULL,
        `created_at` DATETIME NOT NULL,
        `updated_at` DATETIME NOT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_hrms_fin_payroll_run` (`brand_id`, `payroll_run_id`),
        UNIQUE KEY `uq_hrms_fin_request_no` (`brand_id`, `request_no`),
        KEY `idx_hrms_fin_callback` (`callback_reference`),
        KEY `idx_hrms_fin_fin_req` (`finance_request_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
    'SELECT ''hrms_payroll_finance_exports already exists'' AS message'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
