-- REVIEW ONLY. Precheck before applying travel final-workflow additive schema.
SELECT DATABASE() AS current_database;
SHOW TABLES LIKE 'hrms_field_travel_budget_requests';
SHOW TABLES LIKE 'hrms_field_monthly_travel_claims';
SHOW TABLES LIKE 'hrms_field_travel_budget_request_items';
SHOW TABLES LIKE 'hrms_field_travel_budget_request_documents';
SELECT COUNT(*) AS existing_budget_requests FROM hrms_field_travel_budget_requests;
SELECT COUNT(*) AS existing_monthly_claims FROM hrms_field_monthly_travel_claims;
