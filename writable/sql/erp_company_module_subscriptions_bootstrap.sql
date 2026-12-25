-- Phase 1 Inventory <-> Procurement integration
-- Bootstraps the shared `erp_company_module_subscriptions` table that
-- App\Models\Procurement\ProcurementIntegrationModel already reads from
-- (see subscriptionRow()/moduleSubscription()), but which never existed in
-- this environment. Without this table, ProcurementIntegrationModel::
-- canDispatchToModule() always falls back to "manual_only" for INVENTORY,
-- so Procurement -> Inventory MIR dispatch (and the legacy direct-call path)
-- never actually ran, even before any Phase 1 change.
--
-- This migration ONLY touches erp_db.erp_company_module_subscriptions
-- (brand-level module activation flags). It does NOT touch erp_requests or
-- erp_module_integration_requests, and it does not affect HRMS or Finance,
-- because no other module currently reads this table.
--
-- Safe to re-run: CREATE TABLE IF NOT EXISTS + INSERT ... ON DUPLICATE KEY.

CREATE TABLE IF NOT EXISTS `erp_company_module_subscriptions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned NOT NULL DEFAULT 0,
  `module_code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subscription_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `integration_mode` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'internal_erp',
  `provider_type` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT 'internal',
  `endpoint_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fallback_behavior` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual_queue',
  `expires_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_erp_company_module_subscriptions` (`brand_id`,`branch_id`,`module_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Activate INVENTORY and PROCUREMENT as internally-integrated ERP modules
-- (branch_id=0 = applies to every branch of the brand) for every existing
-- brand. This unblocks the PO vendor-accepted -> Inventory MIR dispatch and
-- the Inventory receipt -> Procurement MIR callback in both the legacy
-- direct-call path and the new ERP_INTEGRATION_CONSUMERS=1 path.
--
-- FINANCE and HRMS are intentionally left unseeded (not_subscribed / manual)
-- so Phase 1 behavior for Finance is unchanged: Procurement continues to
-- treat Finance as unavailable/manual and defers financial completion to
-- Phase 2, exactly as before this migration.
INSERT INTO `erp_company_module_subscriptions`
  (`brand_id`, `branch_id`, `module_code`, `subscription_status`, `integration_mode`, `provider_type`, `fallback_behavior`, `created_at`, `updated_at`)
SELECT b.`id`, 0, m.`module_code`, 'active', 'internal_erp', 'internal', 'manual_queue', NOW(), NOW()
FROM `erp_brands` b, (
  SELECT 'INVENTORY' AS module_code
  UNION ALL SELECT 'PROCUREMENT'
) m
ON DUPLICATE KEY UPDATE
  `subscription_status` = 'active',
  `integration_mode` = 'internal_erp',
  `updated_at` = NOW();
