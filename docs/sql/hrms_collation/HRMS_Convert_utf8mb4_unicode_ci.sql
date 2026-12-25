-- Convert hrms_db to utf8mb4 / utf8mb4_unicode_ci (MySQL 5.7+/8)
-- Idempotent. Apply to local or production hrms_db only after backup.
-- Prefer running writable/tests/hrms_collation_convert_unicode_ci.php locally
-- (it converts every base table). This file documents the database-level change
-- and the per-table pattern.

ALTER DATABASE `hrms_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

-- For each base table:
-- ALTER TABLE `table_name` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Application connections must also force:
-- SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
-- SET collation_connection = 'utf8mb4_unicode_ci';
-- (HRMS_Database.php already does this.)

-- Verification:
-- SELECT DEFAULT_COLLATION_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='hrms_db';
-- SELECT TABLE_COLLATION, COUNT(*) FROM information_schema.TABLES
--  WHERE TABLE_SCHEMA='hrms_db' AND TABLE_TYPE='BASE TABLE' GROUP BY TABLE_COLLATION;
-- SELECT COLLATION_NAME, COUNT(*) FROM information_schema.COLUMNS
--  WHERE TABLE_SCHEMA='hrms_db' AND COLLATION_NAME IS NOT NULL GROUP BY COLLATION_NAME;
