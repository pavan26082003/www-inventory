-- REVIEW ONLY. Rollback additive travel final-workflow objects.
-- Does NOT drop monthly claim / budget request core tables.
-- Does NOT delete business data in remaining columns.

START TRANSACTION;

DROP TABLE IF EXISTS hrms_field_travel_budget_request_documents;
DROP TABLE IF EXISTS hrms_field_travel_budget_request_items;

DROP PROCEDURE IF EXISTS fo_travel_final_drop_cols;
DELIMITER $$
CREATE PROCEDURE fo_travel_final_drop_cols()
BEGIN
  IF EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'hrms_field_travel_budget_requests'
      AND COLUMN_NAME = 'travel_mode'
  ) THEN
    ALTER TABLE hrms_field_travel_budget_requests DROP COLUMN travel_mode;
  END IF;
  IF EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'hrms_field_monthly_travel_claims'
      AND COLUMN_NAME = 'advance_received_amount'
  ) THEN
    ALTER TABLE hrms_field_monthly_travel_claims DROP COLUMN advance_received_amount;
  END IF;
  IF EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'hrms_field_monthly_travel_claims'
      AND COLUMN_NAME = 'net_settlement_amount'
  ) THEN
    ALTER TABLE hrms_field_monthly_travel_claims DROP COLUMN net_settlement_amount;
  END IF;
  IF EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'hrms_field_monthly_travel_claim_expenses'
      AND COLUMN_NAME = 'vendor_name'
  ) THEN
    ALTER TABLE hrms_field_monthly_travel_claim_expenses DROP COLUMN vendor_name;
  END IF;
  IF EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'hrms_field_monthly_travel_claim_expenses'
      AND COLUMN_NAME = 'invoice_number'
  ) THEN
    ALTER TABLE hrms_field_monthly_travel_claim_expenses DROP COLUMN invoice_number;
  END IF;
END$$
DELIMITER ;
CALL fo_travel_final_drop_cols();
DROP PROCEDURE IF EXISTS fo_travel_final_drop_cols;

COMMIT;
