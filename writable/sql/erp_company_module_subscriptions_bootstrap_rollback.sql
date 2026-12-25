-- Rollback for erp_company_module_subscriptions_bootstrap.sql
--
-- Option A (safe / recommended): only revert the seeded INVENTORY /
-- PROCUREMENT rows back to a disabled state, keep the table (other modules
-- may start relying on it later; dropping it just to re-add it is riskier
-- than disabling the two rows this migration added).
UPDATE `erp_company_module_subscriptions`
SET `subscription_status` = 'inactive', `integration_mode` = 'manual', `updated_at` = NOW()
WHERE `module_code` IN ('INVENTORY', 'PROCUREMENT') AND `branch_id` = 0;

-- Option B (full rollback): uncomment to drop the table entirely. Only do
-- this if you are certain no other module has started depending on it.
-- DROP TABLE IF EXISTS `erp_company_module_subscriptions`;
