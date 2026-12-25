-- =============================================================================
-- ROLLBACK guidance: inventory_request_outbound_reservation_link_v1
-- Target: inventory_db
--
-- WARNING: Dropping this table removes Outbound↔reservation linkage history.
-- Only run if you intentionally want to uninstall the link schema and have
-- confirmed no active Outbound allocations depend on it.
-- Prefer leaving the empty table in place rather than dropping in production.
-- =============================================================================

USE inventory_db;

-- Optional soft check before drop:
-- SELECT COUNT(*) AS active_allocations
-- FROM inventory_outbound_reservation_allocations
-- WHERE allocation_status IN ('active','partially_consumed');

-- DROP TABLE IF EXISTS `inventory_outbound_reservation_allocations`;
SELECT 'Rollback is intentionally commented out. Uncomment DROP TABLE only after backup and verification.' AS rollback_note;
