-- Rollback exit standalone settlement tables (destructive to new tables only).
USE `hrms_db`;

DROP TABLE IF EXISTS `hrms_exit_settlement_lines`;
DROP TABLE IF EXISTS `hrms_exit_settlements`;
DROP TABLE IF EXISTS `hrms_exit_clearance_assets`;
DROP TABLE IF EXISTS `hrms_exit_clearance_confirmations`;

DELETE FROM `hrms_exit_migration_audit`
WHERE `migration_key` = 'exit_standalone_settlement_20260811';
