-- Talent retirement / Recruitment + Exit ownership cutover rollback.
-- REVIEW ONLY. Run only after reviewing 01-precheck.sql and the implementation report.
-- DDL commits implicitly in MySQL. The script removes only objects recorded as
-- created by this cutover and preserves independently-created grants/permissions.
USE `hrms_db`;

SET @cutover_key := 'talent_retirement_recruitment_exit_v1';

START TRANSACTION;

DELETE role_grant
FROM `hrms_db`.`hrms_role_permissions` role_grant
JOIN `hrms_db`.`hrms_permissions` permission ON permission.id = role_grant.permission_id
JOIN `hrms_db`.`hrms_permission_cutover_audit` audit
  ON audit.migration_key = @cutover_key
 AND audit.subject_type = 'role_grant'
 AND audit.subject_id = role_grant.role_id
 AND audit.target_key = permission.permission_key
 AND audit.rolled_back_at IS NULL;

DELETE user_override
FROM `hrms_db`.`hrms_user_permission_overrides` user_override
JOIN `hrms_db`.`hrms_permissions` permission ON permission.id = user_override.permission_id
JOIN `hrms_db`.`hrms_permission_cutover_audit` audit
  ON audit.migration_key = @cutover_key
 AND audit.subject_type = 'user_override'
 AND audit.subject_id = user_override.user_id
 AND audit.subject_aux_id = user_override.brand_id
 AND audit.target_key = permission.permission_key
 AND audit.rolled_back_at IS NULL;

UPDATE `hrms_db`.`hrms_permissions` permission
JOIN `hrms_db`.`hrms_permission_cutover_audit` audit
  ON audit.migration_key = @cutover_key
 AND audit.subject_type = 'legacy_status'
 AND audit.source_key = permission.permission_key
 AND audit.rolled_back_at IS NULL
SET permission.status = COALESCE(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(audit.metadata_json, '$.status')), ''), 'active');

DELETE permission
FROM `hrms_db`.`hrms_permissions` permission
JOIN `hrms_db`.`hrms_permission_cutover_audit` audit
  ON audit.migration_key = @cutover_key
 AND audit.subject_type = 'permission_created'
 AND audit.target_key = permission.permission_key
 AND audit.rolled_back_at IS NULL
LEFT JOIN `hrms_db`.`hrms_role_permissions` role_grant ON role_grant.permission_id = permission.id
LEFT JOIN `hrms_db`.`hrms_user_permission_overrides` user_override ON user_override.permission_id = permission.id
WHERE role_grant.id IS NULL AND user_override.id IS NULL;

COMMIT;

DELIMITER $$
DROP PROCEDURE IF EXISTS cutover_drop_fk$$
DROP PROCEDURE IF EXISTS cutover_drop_index$$
DROP PROCEDURE IF EXISTS cutover_drop_column$$
CREATE PROCEDURE cutover_drop_fk()
BEGIN
    IF EXISTS (
        SELECT 1 FROM `hrms_db`.`hrms_permission_cutover_audit`
        WHERE migration_key = @cutover_key AND subject_type = 'schema_fk'
          AND target_key = 'fk_hrms_exit_checklist_assigned_department' AND rolled_back_at IS NULL
    ) AND EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
        WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_exit_checklist_items'
          AND CONSTRAINT_NAME = 'fk_hrms_exit_checklist_assigned_department'
    ) THEN
        ALTER TABLE `hrms_db`.`hrms_exit_checklist_items`
          DROP FOREIGN KEY `fk_hrms_exit_checklist_assigned_department`;
    END IF;
END$$
CREATE PROCEDURE cutover_drop_index()
BEGIN
    IF EXISTS (
        SELECT 1 FROM `hrms_db`.`hrms_permission_cutover_audit`
        WHERE migration_key = @cutover_key AND subject_type = 'schema_index'
          AND target_key = 'idx_hrms_exit_checklist_assigned_department' AND rolled_back_at IS NULL
    ) AND EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_exit_checklist_items'
          AND INDEX_NAME = 'idx_hrms_exit_checklist_assigned_department'
    ) THEN
        ALTER TABLE `hrms_db`.`hrms_exit_checklist_items`
          DROP INDEX `idx_hrms_exit_checklist_assigned_department`;
    END IF;
END$$
CREATE PROCEDURE cutover_drop_column()
BEGIN
    IF EXISTS (
        SELECT 1 FROM `hrms_db`.`hrms_permission_cutover_audit`
        WHERE migration_key = @cutover_key AND subject_type = 'schema_column'
          AND target_key = 'hrms_exit_checklist_items.assigned_department_id' AND rolled_back_at IS NULL
    ) AND EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_exit_checklist_items'
          AND COLUMN_NAME = 'assigned_department_id'
    ) THEN
        ALTER TABLE `hrms_db`.`hrms_exit_checklist_items`
          DROP COLUMN `assigned_department_id`;
    END IF;
END$$
DELIMITER ;

CALL cutover_drop_fk();
CALL cutover_drop_index();
CALL cutover_drop_column();

DROP PROCEDURE IF EXISTS cutover_drop_column;
DROP PROCEDURE IF EXISTS cutover_drop_index;
DROP PROCEDURE IF EXISTS cutover_drop_fk;

UPDATE `hrms_db`.`hrms_permission_cutover_audit`
SET rolled_back_at = NOW()
WHERE migration_key = @cutover_key AND rolled_back_at IS NULL;

SELECT subject_type, COUNT(*) AS rolled_back_rows
FROM `hrms_db`.`hrms_permission_cutover_audit`
WHERE migration_key = @cutover_key AND rolled_back_at IS NOT NULL
GROUP BY subject_type
ORDER BY subject_type;

SELECT permission_key, status
FROM `hrms_db`.`hrms_permissions`
WHERE permission_key LIKE 'talent.%'
   OR permission_key IN ('recruitment.talent_pool.view','recruitment.talent_pool.manage')
ORDER BY permission_key;
