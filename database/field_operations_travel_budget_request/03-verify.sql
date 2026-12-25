-- REVIEW ONLY. Verify additive travel final-workflow objects.
SELECT DATABASE() AS current_database;
SHOW TABLES LIKE 'hrms_field_travel_budget_request_items';
SHOW TABLES LIKE 'hrms_field_travel_budget_request_documents';
SHOW COLUMNS FROM hrms_field_travel_budget_requests LIKE 'travel_mode';
SHOW COLUMNS FROM hrms_field_monthly_travel_claims LIKE 'advance_received_amount';
SHOW COLUMNS FROM hrms_field_monthly_travel_claims LIKE 'net_settlement_amount';
SHOW COLUMNS FROM hrms_field_monthly_travel_claim_expenses LIKE 'vendor_name';
SHOW COLUMNS FROM hrms_field_monthly_travel_claim_expenses LIKE 'invoice_number';
