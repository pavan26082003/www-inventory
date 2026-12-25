-- REVIEW ONLY — Field Operations Travel Final Workflow additive schema.
-- Do NOT run until approved for the target HRMS database.
-- Confirms and extends the earlier travel_budget_request review pack.
-- PHP 7.4 / MySQL 5.7+ compatible. Additive only. No destructive changes.

START TRANSACTION;

CREATE TABLE IF NOT EXISTS hrms_field_travel_budget_request_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id BIGINT UNSIGNED NOT NULL,
  request_id BIGINT UNSIGNED NOT NULL,
  category VARCHAR(80) NOT NULL,
  description TEXT NULL,
  estimated_amount DECIMAL(12,2) NOT NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  created_by_user_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_fo_travel_budget_items_request (brand_id, request_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hrms_field_travel_budget_request_documents (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id BIGINT UNSIGNED NOT NULL,
  assignment_id BIGINT UNSIGNED NOT NULL,
  request_id BIGINT UNSIGNED NULL,
  employee_user_id BIGINT UNSIGNED NOT NULL,
  linked_category VARCHAR(80) NULL,
  file_original_name VARCHAR(255) NOT NULL,
  file_stored_name VARCHAR(160) NOT NULL,
  file_mime VARCHAR(100) NOT NULL,
  file_size BIGINT UNSIGNED NOT NULL DEFAULT 0,
  file_path VARCHAR(500) NOT NULL,
  file_hash VARCHAR(128) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_fo_travel_budget_docs_owner (brand_id, employee_user_id, assignment_id, request_id),
  KEY idx_fo_travel_budget_docs_request (brand_id, request_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Additive columns (idempotent via information_schema procedure)
DROP PROCEDURE IF EXISTS fo_travel_final_add_cols;
DELIMITER $$
CREATE PROCEDURE fo_travel_final_add_cols()
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'hrms_field_travel_budget_requests'
      AND COLUMN_NAME = 'travel_mode'
  ) THEN
    ALTER TABLE hrms_field_travel_budget_requests
      ADD COLUMN travel_mode VARCHAR(40) NULL AFTER reason;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'hrms_field_monthly_travel_claims'
      AND COLUMN_NAME = 'advance_received_amount'
  ) THEN
    ALTER TABLE hrms_field_monthly_travel_claims
      ADD COLUMN advance_received_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER other_expense_amount;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'hrms_field_monthly_travel_claims'
      AND COLUMN_NAME = 'net_settlement_amount'
  ) THEN
    ALTER TABLE hrms_field_monthly_travel_claims
      ADD COLUMN net_settlement_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER claim_total_amount;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'hrms_field_monthly_travel_claim_expenses'
      AND COLUMN_NAME = 'vendor_name'
  ) THEN
    ALTER TABLE hrms_field_monthly_travel_claim_expenses
      ADD COLUMN vendor_name VARCHAR(160) NULL AFTER note;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'hrms_field_monthly_travel_claim_expenses'
      AND COLUMN_NAME = 'invoice_number'
  ) THEN
    ALTER TABLE hrms_field_monthly_travel_claim_expenses
      ADD COLUMN invoice_number VARCHAR(80) NULL AFTER vendor_name;
  END IF;
END$$
DELIMITER ;
CALL fo_travel_final_add_cols();
DROP PROCEDURE IF EXISTS fo_travel_final_add_cols;

COMMIT;
