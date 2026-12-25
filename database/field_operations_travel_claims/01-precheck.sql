-- Review-only precheck. Run against the HRMS database before 02-apply.sql.
SELECT DATABASE() AS current_database;
SELECT TABLE_NAME
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('hrms_field_monthly_travel_claims', 'hrms_field_monthly_travel_claim_lines', 'hrms_field_monthly_travel_claim_expenses', 'hrms_field_monthly_travel_claim_events');
