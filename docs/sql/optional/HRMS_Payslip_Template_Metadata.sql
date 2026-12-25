-- HRMS only. Idempotent payslip template metadata.
-- Does not delete rows or rewrite released payslip files.
-- Apply on the HRMS database before using saved template preferences.

CREATE TABLE IF NOT EXISTS hrms_payroll_payslip_preferences (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    brand_id VARCHAR(64) NOT NULL,
    template_key VARCHAR(20) NOT NULL DEFAULT 'classic',
    updated_by_user_id INT UNSIGNED NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_hrms_payslip_pref_brand (brand_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @hrms_sql = (
    SELECT IF(
        (SELECT COUNT(*) FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_payroll_runs' AND COLUMN_NAME = 'payslip_template_key') = 0,
        'ALTER TABLE hrms_payroll_runs ADD COLUMN payslip_template_key VARCHAR(20) NULL',
        'SELECT 1'
    )
);
PREPARE hrms_payslip_stmt FROM @hrms_sql;
EXECUTE hrms_payslip_stmt;
DEALLOCATE PREPARE hrms_payslip_stmt;

SET @hrms_sql = (
    SELECT IF(
        (SELECT COUNT(*) FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_payslips' AND COLUMN_NAME = 'template_key') = 0,
        'ALTER TABLE hrms_payslips ADD COLUMN template_key VARCHAR(20) NULL',
        'SELECT 1'
    )
);
PREPARE hrms_payslip_stmt FROM @hrms_sql;
EXECUTE hrms_payslip_stmt;
DEALLOCATE PREPARE hrms_payslip_stmt;

SET @hrms_sql = (
    SELECT IF(
        (SELECT COUNT(*) FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_payslips' AND COLUMN_NAME = 'template_version') = 0,
        'ALTER TABLE hrms_payslips ADD COLUMN template_version VARCHAR(10) NULL',
        'SELECT 1'
    )
);
PREPARE hrms_payslip_stmt FROM @hrms_sql;
EXECUTE hrms_payslip_stmt;
DEALLOCATE PREPARE hrms_payslip_stmt;

SET @hrms_sql = (
    SELECT IF(
        (SELECT COUNT(*) FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_payslips' AND COLUMN_NAME = 'document_sha256') = 0,
        'ALTER TABLE hrms_payslips ADD COLUMN document_sha256 CHAR(64) NULL',
        'SELECT 1'
    )
);
PREPARE hrms_payslip_stmt FROM @hrms_sql;
EXECUTE hrms_payslip_stmt;
DEALLOCATE PREPARE hrms_payslip_stmt;
