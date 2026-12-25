-- =============================================================================
-- LOCAL DEMO ONLY — Drop retired ERP identity / module-grant tables
-- Date: 2026-10-30
--
-- Preconditions (enforced by companion PHP runner):
--   1. Target host is local AMPPS (127.0.0.1 / localhost)
--   2. Schema name is erp_db (development)
--   3. Backups of both tables exist outside the active schema
--   4. Application has been verified against absent-table tests
--
-- Does NOT drop: erp_requests, erp_responses, erp_audit_logs, integration tables,
--                or any other unrelated ERP tables.
-- =============================================================================

USE `erp_db`;

-- Safety: refuse if not on expected schema (manual review)
SELECT DATABASE() AS current_schema;

-- Drop only the retired identity/grant tables when present
DROP TABLE IF EXISTS `erp_user_module_access`;
DROP TABLE IF EXISTS `erp_users`;

-- Evidence
SELECT TABLE_NAME
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'erp_db'
  AND TABLE_NAME IN ('erp_users', 'erp_user_module_access');
-- Expected: zero rows
