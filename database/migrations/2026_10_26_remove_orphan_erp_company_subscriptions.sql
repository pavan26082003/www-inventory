-- Remove ERP company subscriptions whose brand_id is not a Factor company.
-- Brands 8, 9 and 10 are not present in factor_db2.brands.
-- Do not map them to 203, 204 or 205.
-- Company subscriptions for 203, 204 and 205 are unchanged.
-- Reverse by restoring C:\Users\ADMIN\Downloads\erp_company_module_subscriptions_before_orphan_removal_20261026.sql

DELETE FROM erp_company_module_subscriptions
WHERE id IN (43, 44, 45, 46)
  AND brand_id IN (8, 9, 10)
  AND NOT EXISTS (
      SELECT 1 FROM factor_db2.brands b WHERE b.id = erp_company_module_subscriptions.brand_id
  );
