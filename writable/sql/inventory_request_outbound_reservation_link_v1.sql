-- =============================================================================
-- Inventory Request → Outbound reservation link (additive, idempotent)
-- Schema version: request_outbound_reservation_link_v1
-- Target: inventory_db / MySQL 8
--
-- Purpose:
--   Ensures the reservation-to-Outbound allocation table exists so Request Center
--   can create Outbound from open reservations without a second competing link table.
--
-- Safe to re-run. Does not alter erp_db. Does not delete or reset operational data.
-- =============================================================================

USE inventory_db;

CREATE TABLE IF NOT EXISTS `inventory_outbound_reservation_allocations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `dispatch_id` bigint unsigned NOT NULL,
  `dispatch_line_id` bigint unsigned NOT NULL,
  `reservation_id` bigint unsigned NOT NULL,
  `reservation_item_id` bigint unsigned NOT NULL,
  `item_id` bigint unsigned NOT NULL,
  `warehouse_id` bigint unsigned NOT NULL,
  `location_id` bigint unsigned DEFAULT NULL,
  `batch_id` bigint unsigned DEFAULT NULL,
  `serial_id` bigint unsigned DEFAULT NULL,
  `allocated_qty` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `consumed_qty` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `released_qty` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `allocation_status` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_outbound_reservation_item` (`brand_id`,`dispatch_line_id`,`reservation_item_id`),
  KEY `idx_outbound_reservation_dispatch` (`brand_id`,`dispatch_id`,`allocation_status`),
  KEY `idx_outbound_reservation_line` (`brand_id`,`dispatch_line_id`,`allocation_status`),
  KEY `idx_outbound_reservation_source` (`brand_id`,`reservation_id`,`reservation_item_id`),
  KEY `idx_outbound_reservation_trace` (`brand_id`,`item_id`,`warehouse_id`,`location_id`,`batch_id`,`serial_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Verify expected companion tables (created by earlier Supply Orchestration install).
-- This patch does not recreate them; it only fails soft with a SELECT diagnostic.
SELECT
  CASE WHEN EXISTS (
    SELECT 1 FROM information_schema.tables
    WHERE table_schema = DATABASE() AND table_name = 'inventory_request_supply_plans'
  ) THEN 'present' ELSE 'MISSING — install Supply Orchestration patch first' END AS supply_plans,
  CASE WHEN EXISTS (
    SELECT 1 FROM information_schema.tables
    WHERE table_schema = DATABASE() AND table_name = 'inventory_request_supply_plan_lines'
  ) THEN 'present' ELSE 'MISSING — install Supply Orchestration patch first' END AS supply_plan_lines,
  CASE WHEN EXISTS (
    SELECT 1 FROM information_schema.tables
    WHERE table_schema = DATABASE() AND table_name = 'inventory_request_supply_components'
  ) THEN 'present' ELSE 'MISSING — install Supply Orchestration patch first' END AS supply_components,
  CASE WHEN EXISTS (
    SELECT 1 FROM information_schema.tables
    WHERE table_schema = DATABASE() AND table_name = 'inventory_outbound_reservation_allocations'
  ) THEN 'present' ELSE 'MISSING' END AS outbound_reservation_allocations;
