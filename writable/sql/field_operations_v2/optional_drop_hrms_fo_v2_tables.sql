-- Optional Field Operations V2 table cleanup.
-- NOT executed by the application removal.
-- Review the inspection results, then run only the DROP section if you decide to.
--
-- Local inspection on 2026-11-16 against database hrms_db:
--   hrms_fo_v2_assignments  ABSENT
--   hrms_fo_v2_visits       ABSENT
--   hrms_fo_v2_events       ABSENT
--   No foreign keys in hrms_db reference a table named hrms_fo_v2_%.
--
-- These tables are V2-only. They are not used by Field Operations V1.
-- Do not drop any hrms_field_* table. Those belong to Field Operations V1:
--   hrms_field_assignments
--   hrms_field_assignment_days
--   hrms_field_assignment_events
--   hrms_field_assignment_exceptions
--   hrms_field_assignment_reviews
--   hrms_field_employee_profiles
--   hrms_field_expense_claims
--   hrms_field_expense_claim_expenses
--   hrms_field_expense_claim_proofs
--   hrms_field_policy_profiles
--   hrms_field_work_types
--
-- Risk: DROP permanently deletes V2 assignment, visit and event rows on any
-- server where these tables were installed. V1 field work, expense claims,
-- tracking sessions and attendance are stored in other tables and are not
-- selected by the statements below.

USE hrms_db;

-- Inspection only. Safe to run.
SELECT TABLE_NAME, TABLE_ROWS
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
    'hrms_fo_v2_assignments',
    'hrms_fo_v2_visits',
    'hrms_fo_v2_events'
  );

SELECT TABLE_NAME, COLUMN_NAME, CONSTRAINT_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = DATABASE()
  AND (
    TABLE_NAME IN ('hrms_fo_v2_assignments', 'hrms_fo_v2_visits', 'hrms_fo_v2_events')
    OR REFERENCED_TABLE_NAME IN ('hrms_fo_v2_assignments', 'hrms_fo_v2_visits', 'hrms_fo_v2_events')
  );

-- Row counts when the tables exist. Each statement errors if that table is absent.
-- SELECT COUNT(*) AS assignments FROM hrms_fo_v2_assignments;
-- SELECT COUNT(*) AS visits FROM hrms_fo_v2_visits;
-- SELECT COUNT(*) AS events FROM hrms_fo_v2_events;

-- Deletion. Uncomment only after the inspection above.
-- Drop children before the assignment table in case foreign keys were added later.
-- DROP TABLE IF EXISTS hrms_fo_v2_events;
-- DROP TABLE IF EXISTS hrms_fo_v2_visits;
-- DROP TABLE IF EXISTS hrms_fo_v2_assignments;
