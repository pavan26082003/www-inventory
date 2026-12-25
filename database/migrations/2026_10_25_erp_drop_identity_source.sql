-- Local development only. Do not run against production.
-- erp_users.id remains the Factor user id. Factor authentication proves it.
-- Removes disposable test_fixture accounts, then the redundant identity column.
-- Also drops the obsolete ERP cleanup routine that still names removed columns.
-- MySQL 5.7 compatible. Restore the pre-change dump to roll back.

DELETE FROM erp_user_module_access
WHERE user_id IN (SELECT id FROM (SELECT id FROM erp_users WHERE identity_source = 'test_fixture') fixture_users);

DELETE FROM erp_user_brand_access
WHERE user_id IN (SELECT id FROM (SELECT id FROM erp_users WHERE identity_source = 'test_fixture') fixture_users);

DELETE FROM erp_user_roles
WHERE user_id IN (SELECT id FROM (SELECT id FROM erp_users WHERE identity_source = 'test_fixture') fixture_users);

DELETE FROM erp_users
WHERE identity_source = 'test_fixture';

ALTER TABLE erp_users
  DROP COLUMN identity_source;

DROP PROCEDURE IF EXISTS sp_apply_employee_master_legacy_cleanup_v1;
