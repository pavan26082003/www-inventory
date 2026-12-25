-- Local disposable erp_db only. Does not modify factor_db2.
-- Company ids 1,2,3 become Factor ids 203,204,205.
-- RETRACTED: do not set an unmatched branch_id to NULL. NULL was treated as company-wide access.
-- The repair is database/migrations/2026_10_26_erp_branch_grant_repair.sql.
-- This file already ran once. Do not run it again.
DELETE FROM erp_user_brand_access WHERE brand_id IN (8, 9, 10);
DELETE FROM erp_user_module_access WHERE brand_id IN (8, 9, 10);
DELETE FROM erp_user_roles WHERE brand_id IN (8, 9, 10);
DELETE FROM erp_user_permission_overrides WHERE brand_id IN (8, 9, 10);


UPDATE `erp_audit_logs` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_branches` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_brand_members` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_brand_ownership_history` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_company_module_subscriptions` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_document_links` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_documents` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_financial_periods` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_fiscal_years` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_module_document_refs` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_module_events` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_module_integration_requests` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_module_tenant_links` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_notifications` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_numbering_sequences` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_payroll_payment_batches` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_payroll_payment_line_events` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_payroll_payment_lines` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_request_approvals` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_request_attachments` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_request_comments` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_request_documents` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_request_events` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_request_items` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_request_module_links` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_requests` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_roles` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_settings` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_user_brand_access` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_user_module_access` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_user_permission_overrides` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_user_roles` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_user_settings` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_workflow_definitions` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `erp_workflow_instances` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `hrms_onboarding_document_requirements` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);
UPDATE `hrms_payroll_finance_exports` SET brand_id = CASE brand_id WHEN 1 THEN 203 WHEN 2 THEN 204 WHEN 3 THEN 205 ELSE brand_id END WHERE brand_id IN (1,2,3);

ALTER TABLE `erp_audit_logs` MODIFY branch_id VARCHAR(60) NULL;
UPDATE `erp_audit_logs` SET branch_id = CASE branch_id WHEN '1' THEN 'BH26NDX76FG5' WHEN '2' THEN 'BH26E6Y2K6KY' WHEN '3' THEN 'BH26S39BAKRY' WHEN '4' THEN 'BH2694RPE5FP' WHEN '5' THEN 'BH26DLHS95Z5' WHEN '6' THEN 'BH268666XV85' WHEN '9' THEN 'BH26P69MFU8F' WHEN '10' THEN 'BH26T7XE7Z2F' WHEN '11' THEN 'BH26HCTTGVD9' ELSE branch_id END WHERE branch_id REGEXP '^[0-9]+$';
ALTER TABLE `erp_company_module_subscriptions` MODIFY branch_id VARCHAR(60) NULL;
UPDATE `erp_company_module_subscriptions` SET branch_id = CASE branch_id WHEN '1' THEN 'BH26NDX76FG5' WHEN '2' THEN 'BH26E6Y2K6KY' WHEN '3' THEN 'BH26S39BAKRY' WHEN '4' THEN 'BH2694RPE5FP' WHEN '5' THEN 'BH26DLHS95Z5' WHEN '6' THEN 'BH268666XV85' WHEN '9' THEN 'BH26P69MFU8F' WHEN '10' THEN 'BH26T7XE7Z2F' WHEN '11' THEN 'BH26HCTTGVD9' ELSE branch_id END WHERE branch_id REGEXP '^[0-9]+$';
ALTER TABLE `erp_module_events` MODIFY branch_id VARCHAR(60) NULL;
UPDATE `erp_module_events` SET branch_id = CASE branch_id WHEN '1' THEN 'BH26NDX76FG5' WHEN '2' THEN 'BH26E6Y2K6KY' WHEN '3' THEN 'BH26S39BAKRY' WHEN '4' THEN 'BH2694RPE5FP' WHEN '5' THEN 'BH26DLHS95Z5' WHEN '6' THEN 'BH268666XV85' WHEN '9' THEN 'BH26P69MFU8F' WHEN '10' THEN 'BH26T7XE7Z2F' WHEN '11' THEN 'BH26HCTTGVD9' ELSE branch_id END WHERE branch_id REGEXP '^[0-9]+$';
ALTER TABLE `erp_module_integration_requests` MODIFY branch_id VARCHAR(60) NULL;
UPDATE `erp_module_integration_requests` SET branch_id = CASE branch_id WHEN '1' THEN 'BH26NDX76FG5' WHEN '2' THEN 'BH26E6Y2K6KY' WHEN '3' THEN 'BH26S39BAKRY' WHEN '4' THEN 'BH2694RPE5FP' WHEN '5' THEN 'BH26DLHS95Z5' WHEN '6' THEN 'BH268666XV85' WHEN '9' THEN 'BH26P69MFU8F' WHEN '10' THEN 'BH26T7XE7Z2F' WHEN '11' THEN 'BH26HCTTGVD9' ELSE branch_id END WHERE branch_id REGEXP '^[0-9]+$';
ALTER TABLE `erp_module_tenant_links` MODIFY branch_id VARCHAR(60) NULL;
UPDATE `erp_module_tenant_links` SET branch_id = CASE branch_id WHEN '1' THEN 'BH26NDX76FG5' WHEN '2' THEN 'BH26E6Y2K6KY' WHEN '3' THEN 'BH26S39BAKRY' WHEN '4' THEN 'BH2694RPE5FP' WHEN '5' THEN 'BH26DLHS95Z5' WHEN '6' THEN 'BH268666XV85' WHEN '9' THEN 'BH26P69MFU8F' WHEN '10' THEN 'BH26T7XE7Z2F' WHEN '11' THEN 'BH26HCTTGVD9' ELSE branch_id END WHERE branch_id REGEXP '^[0-9]+$';
ALTER TABLE `erp_notifications` MODIFY branch_id VARCHAR(60) NULL;
UPDATE `erp_notifications` SET branch_id = CASE branch_id WHEN '1' THEN 'BH26NDX76FG5' WHEN '2' THEN 'BH26E6Y2K6KY' WHEN '3' THEN 'BH26S39BAKRY' WHEN '4' THEN 'BH2694RPE5FP' WHEN '5' THEN 'BH26DLHS95Z5' WHEN '6' THEN 'BH268666XV85' WHEN '9' THEN 'BH26P69MFU8F' WHEN '10' THEN 'BH26T7XE7Z2F' WHEN '11' THEN 'BH26HCTTGVD9' ELSE branch_id END WHERE branch_id REGEXP '^[0-9]+$';
ALTER TABLE `erp_numbering_sequences` MODIFY branch_id VARCHAR(60) NULL;
UPDATE `erp_numbering_sequences` SET branch_id = CASE branch_id WHEN '1' THEN 'BH26NDX76FG5' WHEN '2' THEN 'BH26E6Y2K6KY' WHEN '3' THEN 'BH26S39BAKRY' WHEN '4' THEN 'BH2694RPE5FP' WHEN '5' THEN 'BH26DLHS95Z5' WHEN '6' THEN 'BH268666XV85' WHEN '9' THEN 'BH26P69MFU8F' WHEN '10' THEN 'BH26T7XE7Z2F' WHEN '11' THEN 'BH26HCTTGVD9' ELSE branch_id END WHERE branch_id REGEXP '^[0-9]+$';
ALTER TABLE `erp_payroll_payment_batches` MODIFY branch_id VARCHAR(60) NULL;
UPDATE `erp_payroll_payment_batches` SET branch_id = CASE branch_id WHEN '1' THEN 'BH26NDX76FG5' WHEN '2' THEN 'BH26E6Y2K6KY' WHEN '3' THEN 'BH26S39BAKRY' WHEN '4' THEN 'BH2694RPE5FP' WHEN '5' THEN 'BH26DLHS95Z5' WHEN '6' THEN 'BH268666XV85' WHEN '9' THEN 'BH26P69MFU8F' WHEN '10' THEN 'BH26T7XE7Z2F' WHEN '11' THEN 'BH26HCTTGVD9' ELSE branch_id END WHERE branch_id REGEXP '^[0-9]+$';
ALTER TABLE `erp_payroll_payment_lines` MODIFY branch_id VARCHAR(60) NULL;
UPDATE `erp_payroll_payment_lines` SET branch_id = CASE branch_id WHEN '1' THEN 'BH26NDX76FG5' WHEN '2' THEN 'BH26E6Y2K6KY' WHEN '3' THEN 'BH26S39BAKRY' WHEN '4' THEN 'BH2694RPE5FP' WHEN '5' THEN 'BH26DLHS95Z5' WHEN '6' THEN 'BH268666XV85' WHEN '9' THEN 'BH26P69MFU8F' WHEN '10' THEN 'BH26T7XE7Z2F' WHEN '11' THEN 'BH26HCTTGVD9' ELSE branch_id END WHERE branch_id REGEXP '^[0-9]+$';
ALTER TABLE `erp_requests` MODIFY branch_id VARCHAR(60) NULL;
UPDATE `erp_requests` SET branch_id = CASE branch_id WHEN '1' THEN 'BH26NDX76FG5' WHEN '2' THEN 'BH26E6Y2K6KY' WHEN '3' THEN 'BH26S39BAKRY' WHEN '4' THEN 'BH2694RPE5FP' WHEN '5' THEN 'BH26DLHS95Z5' WHEN '6' THEN 'BH268666XV85' WHEN '9' THEN 'BH26P69MFU8F' WHEN '10' THEN 'BH26T7XE7Z2F' WHEN '11' THEN 'BH26HCTTGVD9' ELSE branch_id END WHERE branch_id REGEXP '^[0-9]+$';
ALTER TABLE `erp_user_brand_access` MODIFY branch_id VARCHAR(60) NULL;
UPDATE `erp_user_brand_access` SET branch_id = CASE branch_id WHEN '1' THEN 'BH26NDX76FG5' WHEN '2' THEN 'BH26E6Y2K6KY' WHEN '3' THEN 'BH26S39BAKRY' WHEN '4' THEN 'BH2694RPE5FP' WHEN '5' THEN 'BH26DLHS95Z5' WHEN '6' THEN 'BH268666XV85' WHEN '9' THEN 'BH26P69MFU8F' WHEN '10' THEN 'BH26T7XE7Z2F' WHEN '11' THEN 'BH26HCTTGVD9' ELSE branch_id END WHERE branch_id REGEXP '^[0-9]+$';
ALTER TABLE `erp_user_module_access` MODIFY branch_id VARCHAR(60) NULL;
UPDATE `erp_user_module_access` SET branch_id = CASE branch_id WHEN '1' THEN 'BH26NDX76FG5' WHEN '2' THEN 'BH26E6Y2K6KY' WHEN '3' THEN 'BH26S39BAKRY' WHEN '4' THEN 'BH2694RPE5FP' WHEN '5' THEN 'BH26DLHS95Z5' WHEN '6' THEN 'BH268666XV85' WHEN '9' THEN 'BH26P69MFU8F' WHEN '10' THEN 'BH26T7XE7Z2F' WHEN '11' THEN 'BH26HCTTGVD9' ELSE branch_id END WHERE branch_id REGEXP '^[0-9]+$';
ALTER TABLE `erp_user_permission_overrides` MODIFY branch_id VARCHAR(60) NULL;
UPDATE `erp_user_permission_overrides` SET branch_id = CASE branch_id WHEN '1' THEN 'BH26NDX76FG5' WHEN '2' THEN 'BH26E6Y2K6KY' WHEN '3' THEN 'BH26S39BAKRY' WHEN '4' THEN 'BH2694RPE5FP' WHEN '5' THEN 'BH26DLHS95Z5' WHEN '6' THEN 'BH268666XV85' WHEN '9' THEN 'BH26P69MFU8F' WHEN '10' THEN 'BH26T7XE7Z2F' WHEN '11' THEN 'BH26HCTTGVD9' ELSE branch_id END WHERE branch_id REGEXP '^[0-9]+$';
ALTER TABLE `erp_user_roles` MODIFY branch_id VARCHAR(60) NULL;
UPDATE `erp_user_roles` SET branch_id = CASE branch_id WHEN '1' THEN 'BH26NDX76FG5' WHEN '2' THEN 'BH26E6Y2K6KY' WHEN '3' THEN 'BH26S39BAKRY' WHEN '4' THEN 'BH2694RPE5FP' WHEN '5' THEN 'BH26DLHS95Z5' WHEN '6' THEN 'BH268666XV85' WHEN '9' THEN 'BH26P69MFU8F' WHEN '10' THEN 'BH26T7XE7Z2F' WHEN '11' THEN 'BH26HCTTGVD9' ELSE branch_id END WHERE branch_id REGEXP '^[0-9]+$';
ALTER TABLE `erp_workflow_instances` MODIFY branch_id VARCHAR(60) NULL;
UPDATE `erp_workflow_instances` SET branch_id = CASE branch_id WHEN '1' THEN 'BH26NDX76FG5' WHEN '2' THEN 'BH26E6Y2K6KY' WHEN '3' THEN 'BH26S39BAKRY' WHEN '4' THEN 'BH2694RPE5FP' WHEN '5' THEN 'BH26DLHS95Z5' WHEN '6' THEN 'BH268666XV85' WHEN '9' THEN 'BH26P69MFU8F' WHEN '10' THEN 'BH26T7XE7Z2F' WHEN '11' THEN 'BH26HCTTGVD9' ELSE branch_id END WHERE branch_id REGEXP '^[0-9]+$';
ALTER TABLE `hrms_onboarding_document_requirements` MODIFY branch_id VARCHAR(60) NULL;
UPDATE `hrms_onboarding_document_requirements` SET branch_id = CASE branch_id WHEN '1' THEN 'BH26NDX76FG5' WHEN '2' THEN 'BH26E6Y2K6KY' WHEN '3' THEN 'BH26S39BAKRY' WHEN '4' THEN 'BH2694RPE5FP' WHEN '5' THEN 'BH26DLHS95Z5' WHEN '6' THEN 'BH268666XV85' WHEN '9' THEN 'BH26P69MFU8F' WHEN '10' THEN 'BH26T7XE7Z2F' WHEN '11' THEN 'BH26HCTTGVD9' ELSE branch_id END WHERE branch_id REGEXP '^[0-9]+$';
