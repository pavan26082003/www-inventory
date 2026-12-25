-- Integration Runtime Foundation precheck (read-only)
SELECT DATABASE() AS current_database, NOW() AS checked_at;

SELECT request_status, COUNT(*) AS message_count
FROM erp_db.erp_module_integration_requests
GROUP BY request_status
ORDER BY request_status;

SELECT brand_id, branch_id, module_code, subscription_status, integration_mode,
       provider_type, endpoint_url, fallback_behavior
FROM erp_db.erp_company_module_subscriptions
ORDER BY brand_id, branch_id, module_code;

SELECT module_key, module_name, status
FROM erp_db.erp_modules
WHERE module_key IN ('inventory', 'procurement', 'finance')
ORDER BY module_key;

SELECT 'inventory_stock_ledger' AS metric, COUNT(*) AS row_count
FROM inventory_db.inv_stock_ledger
UNION ALL
SELECT 'procurement_purchase_orders', COUNT(*)
FROM procurement_db.proc_pm_purchase_orders
UNION ALL
SELECT 'finance_vouchers', COUNT(*)
FROM finance_db.finance_vouchers
UNION ALL
SELECT 'erp_integration_messages', COUNT(*)
FROM erp_db.erp_module_integration_requests;
