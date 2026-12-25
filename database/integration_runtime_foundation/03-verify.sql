-- Integration Runtime Foundation verification (read-only)
SELECT table_schema, table_name
FROM information_schema.tables
WHERE (table_schema = 'erp_db' AND table_name IN (
        'erp_integration_runtime_states', 'erp_integration_attempt_history'
      ))
   OR (table_schema = 'procurement_db' AND table_name = 'proc_item_references')
ORDER BY table_schema, table_name;

SELECT brand_id, branch_id, module_code, subscription_status, integration_mode,
       provider_type, fallback_behavior
FROM erp_db.erp_company_module_subscriptions
WHERE module_code IN ('INVENTORY', 'PROCUREMENT', 'FINANCE')
ORDER BY brand_id, branch_id, module_code;

SELECT COUNT(*) AS runtime_state_rows
FROM erp_db.erp_integration_runtime_states;

SELECT COUNT(*) AS attempt_history_rows
FROM erp_db.erp_integration_attempt_history;

SELECT COUNT(*) AS procurement_item_reference_rows
FROM procurement_db.proc_item_references;
