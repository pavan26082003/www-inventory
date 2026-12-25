-- Exit V2 → Payroll Exclusion → Settlement (ADDITIVE / IDEMPOTENT)
-- LOCAL / DEV / PROD-safe: no drops, no destructive alters.
-- PHP 7.4 / MySQL 8 compatible.

-- 1) Withdrawal fields on Exit V2 cases
SET @db := DATABASE();

SET @sql := (
  SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_exit_v2_cases' AND COLUMN_NAME='withdrawal_requested_at') = 0,
    'ALTER TABLE hrms_exit_v2_cases
       ADD COLUMN withdrawal_requested_at DATETIME NULL AFTER cancel_reason,
       ADD COLUMN withdrawal_requested_by_user_id BIGINT UNSIGNED NULL AFTER withdrawal_requested_at,
       ADD COLUMN withdrawal_reason VARCHAR(1500) NULL AFTER withdrawal_requested_by_user_id,
       ADD COLUMN pre_withdrawal_status VARCHAR(30) NULL AFTER withdrawal_reason,
       ADD COLUMN withdrawal_reviewed_at DATETIME NULL AFTER pre_withdrawal_status,
       ADD COLUMN withdrawal_reviewed_by_user_id BIGINT UNSIGNED NULL AFTER withdrawal_reviewed_at,
       ADD COLUMN withdrawal_review_note VARCHAR(1500) NULL AFTER withdrawal_reviewed_by_user_id',
    'SELECT 1'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2) Payroll recalculation flag
SET @sql := (
  SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=@db AND TABLE_NAME='hrms_payroll_runs' AND COLUMN_NAME='recalculation_required') = 0,
    'ALTER TABLE hrms_payroll_runs
       ADD COLUMN recalculation_required TINYINT(1) NOT NULL DEFAULT 0 AFTER payment_status,
       ADD COLUMN recalculation_reason VARCHAR(500) NULL AFTER recalculation_required',
    'SELECT 1'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 3) Exit V2 settlements
CREATE TABLE IF NOT EXISTS hrms_exit_v2_settlements (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id BIGINT UNSIGNED NOT NULL,
  exit_case_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  confirmed_last_working_date DATE NOT NULL,
  payroll_month DATE NOT NULL COMMENT 'First day of LWD month',
  salary_structure_id BIGINT UNSIGNED NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'draft',
  attendance_ready TINYINT(1) NOT NULL DEFAULT 0,
  attendance_locked TINYINT(1) NOT NULL DEFAULT 0,
  attendance_message VARCHAR(500) NULL,
  monthly_gross DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  days_in_month SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  days_through_lwd SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  salary_through_lwd DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  lop_days DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  lop_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  approved_overtime_minutes INT NOT NULL DEFAULT 0,
  full_day_overtime_days DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  overtime_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  gross_earnings DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  total_deductions DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  net_settlement DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  calculation_snapshot_json JSON NULL,
  cancel_reason VARCHAR(1500) NULL,
  cancelled_at DATETIME NULL,
  cancelled_by_user_id BIGINT UNSIGNED NULL,
  ready_at DATETIME NULL,
  ready_by_user_id BIGINT UNSIGNED NULL,
  finalized_at DATETIME NULL,
  finalized_by_user_id BIGINT UNSIGNED NULL,
  created_by_user_id BIGINT UNSIGNED NULL,
  updated_by_user_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_exit_v2_settlement_case (brand_id, exit_case_id),
  KEY idx_exit_v2_settlement_employee (brand_id, employee_id, status),
  KEY idx_exit_v2_settlement_month (brand_id, payroll_month, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hrms_exit_v2_settlement_lines (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id BIGINT UNSIGNED NOT NULL,
  settlement_id BIGINT UNSIGNED NOT NULL,
  exit_case_id BIGINT UNSIGNED NOT NULL,
  direction VARCHAR(20) NOT NULL,
  component_key VARCHAR(80) NOT NULL,
  label VARCHAR(180) NOT NULL,
  amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  source VARCHAR(40) NOT NULL DEFAULT 'calculated',
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_exit_v2_settlement_lines_header (brand_id, settlement_id),
  KEY idx_exit_v2_settlement_lines_case (brand_id, exit_case_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
