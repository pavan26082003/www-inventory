-- Integration Runtime Foundation rollback for run 20260731_102927.
-- Take a fresh backup before rollback. Do not run after the new runtime tables
-- have begun processing production messages without first exporting their data.

DELETE FROM erp_db.erp_company_module_subscriptions
WHERE id IN (7, 8, 9)
  AND module_code = 'FINANCE'
  AND integration_mode = 'internal_erp'
  AND created_at = '2026-07-31 10:45:34';

DROP TABLE IF EXISTS erp_db.erp_integration_attempt_history;
DROP TABLE IF EXISTS erp_db.erp_integration_runtime_states;
DROP TABLE IF EXISTS procurement_db.proc_item_references;
