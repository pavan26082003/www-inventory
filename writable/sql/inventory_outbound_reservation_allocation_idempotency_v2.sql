-- =============================================================================
-- Outbound reservation allocation idempotency guard (additive)
-- Schema version: outbound_reservation_allocation_idempotency_v2
-- Target: inventory_db / MySQL 8
--
-- Ensures a unique link pair so the same Outbound line cannot receive two
-- allocation rows for the same reservation_item_id (retry drift protection).
-- Partial fulfilment remains supported: different Outbound lines / dispatches
-- may each allocate remaining open reservation quantity.
--
-- Safe to re-run. Does not alter erp_db. Does not delete operational data.
-- =============================================================================

USE inventory_db;

SET @idx_exists := (
  SELECT COUNT(1)
  FROM information_schema.statistics
  WHERE table_schema = DATABASE()
    AND table_name = 'inventory_outbound_reservation_allocations'
    AND index_name = 'uq_outbound_reservation_item'
);

SET @sql := IF(
  @idx_exists = 0,
  'ALTER TABLE `inventory_outbound_reservation_allocations`
     ADD UNIQUE KEY `uq_outbound_reservation_item` (`brand_id`,`dispatch_line_id`,`reservation_item_id`)',
  'SELECT ''uq_outbound_reservation_item already present'' AS info'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SELECT
  CASE WHEN EXISTS (
    SELECT 1 FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'inventory_outbound_reservation_allocations'
      AND index_name = 'uq_outbound_reservation_item'
  ) THEN 'present' ELSE 'MISSING' END AS uq_outbound_reservation_item;
