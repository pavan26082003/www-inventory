-- Convert databases + all tables/columns to utf8mb4 / utf8mb4_unicode_ci
-- Safe to re-run. Run in phpMyAdmin (one database at a time) or MySQL CLI.
-- Target: MariaDB / MySQL versions that do NOT support utf8mb4_0900_ai_ci.

ALTER DATABASE `erp_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER DATABASE `hrms_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER DATABASE `tracking_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER DATABASE `inventory_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Then for EACH database, convert every table.
-- Example for hrms_db (repeat pattern for the others, or use the PHP converter):
-- USE hrms_db;
-- ALTER TABLE `table_name` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Verify:
-- SELECT SCHEMA_NAME, DEFAULT_COLLATION_NAME FROM information_schema.SCHEMATA
-- WHERE SCHEMA_NAME IN ('erp_db','hrms_db','tracking_db','inventory_db');
