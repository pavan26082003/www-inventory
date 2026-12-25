-- Talent retirement / Recruitment + Exit ownership cutover.
-- REVIEW ONLY. MySQL DDL commits implicitly; run 01-precheck.sql immediately before approval.
USE `hrms_db`;

SET @cutover_key := 'talent_retirement_recruitment_exit_v1';

CREATE TABLE IF NOT EXISTS `hrms_db`.`hrms_permission_cutover_audit` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `migration_key` varchar(100) NOT NULL,
    `subject_type` varchar(40) NOT NULL,
    `source_key` varchar(120) NOT NULL DEFAULT '',
    `target_key` varchar(120) NOT NULL DEFAULT '',
    `subject_id` bigint unsigned NOT NULL DEFAULT 0,
    `subject_aux_id` bigint unsigned NOT NULL DEFAULT 0,
    `metadata_json` json DEFAULT NULL,
    `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `rolled_back_at` datetime DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_hrms_permission_cutover_audit` (`migration_key`,`subject_type`,`source_key`,`target_key`,`subject_id`,`subject_aux_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- A reviewed rollback keeps the audit ledger but marks its rows. Re-activate
-- those same rows so an apply after rollback remains deterministic.
UPDATE `hrms_db`.`hrms_permission_cutover_audit`
SET `rolled_back_at` = NULL
WHERE `migration_key` = @cutover_key;

DELIMITER $$
DROP PROCEDURE IF EXISTS cutover_add_column$$
DROP PROCEDURE IF EXISTS cutover_add_index$$
DROP PROCEDURE IF EXISTS cutover_add_fk$$
CREATE PROCEDURE cutover_add_column(IN p_table varchar(128), IN p_column varchar(128), IN p_definition text)
BEGIN
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND COLUMN_NAME = p_column) THEN
        SET @ddl = CONCAT('ALTER TABLE `hrms_db`.`', REPLACE(p_table,'`','``'), '` ADD COLUMN `', REPLACE(p_column,'`','``'), '` ', p_definition);
        PREPARE cutover_stmt FROM @ddl; EXECUTE cutover_stmt; DEALLOCATE PREPARE cutover_stmt;
    END IF;
END$$
CREATE PROCEDURE cutover_add_index(IN p_table varchar(128), IN p_index varchar(128), IN p_definition text)
BEGIN
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND INDEX_NAME = p_index) THEN
        SET @ddl = CONCAT('ALTER TABLE `hrms_db`.`', REPLACE(p_table,'`','``'), '` ADD ', p_definition);
        PREPARE cutover_stmt FROM @ddl; EXECUTE cutover_stmt; DEALLOCATE PREPARE cutover_stmt;
    END IF;
END$$
CREATE PROCEDURE cutover_add_fk(IN p_table varchar(128), IN p_constraint varchar(128), IN p_definition text)
BEGIN
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND CONSTRAINT_NAME = p_constraint) THEN
        SET @ddl = CONCAT('ALTER TABLE `hrms_db`.`', REPLACE(p_table,'`','``'), '` ADD CONSTRAINT `', REPLACE(p_constraint,'`','``'), '` ', p_definition);
        PREPARE cutover_stmt FROM @ddl; EXECUTE cutover_stmt; DEALLOCATE PREPARE cutover_stmt;
    END IF;
END$$
DELIMITER ;

INSERT IGNORE INTO `hrms_db`.`hrms_permission_cutover_audit`
(`migration_key`,`subject_type`,`target_key`,`metadata_json`)
SELECT @cutover_key, 'schema_column', 'hrms_exit_checklist_items.assigned_department_id', JSON_OBJECT('created_by_cutover', 1)
WHERE NOT EXISTS (
    SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_exit_checklist_items' AND COLUMN_NAME = 'assigned_department_id'
);
INSERT IGNORE INTO `hrms_db`.`hrms_permission_cutover_audit`
(`migration_key`,`subject_type`,`target_key`,`metadata_json`)
SELECT @cutover_key, 'schema_index', 'idx_hrms_exit_checklist_assigned_department', JSON_OBJECT('created_by_cutover', 1)
WHERE NOT EXISTS (
    SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_exit_checklist_items' AND INDEX_NAME = 'idx_hrms_exit_checklist_assigned_department'
);
INSERT IGNORE INTO `hrms_db`.`hrms_permission_cutover_audit`
(`migration_key`,`subject_type`,`target_key`,`metadata_json`)
SELECT @cutover_key, 'schema_fk', 'fk_hrms_exit_checklist_assigned_department', JSON_OBJECT('created_by_cutover', 1)
WHERE NOT EXISTS (
    SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_exit_checklist_items' AND CONSTRAINT_NAME = 'fk_hrms_exit_checklist_assigned_department'
);
CALL cutover_add_column('hrms_exit_checklist_items', 'assigned_department_id', 'bigint unsigned NULL AFTER `assigned_to_user_id`');
CALL cutover_add_index('hrms_exit_checklist_items', 'idx_hrms_exit_checklist_assigned_department', 'INDEX `idx_hrms_exit_checklist_assigned_department` (`brand_id`,`assigned_department_id`,`status`)');
CALL cutover_add_fk('hrms_exit_checklist_items', 'fk_hrms_exit_checklist_assigned_department', 'FOREIGN KEY (`assigned_department_id`) REFERENCES `hrms_departments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE');

START TRANSACTION;
DROP TEMPORARY TABLE IF EXISTS cutover_permissions;
CREATE TEMPORARY TABLE cutover_permissions (
    permission_key varchar(120) PRIMARY KEY,
    permission_name varchar(150) NOT NULL,
    module_key varchar(80) NOT NULL,
    description varchar(255) NOT NULL
) ENGINE=MEMORY;
INSERT INTO cutover_permissions VALUES
('recruitment.view','View Recruitment','recruitment','Read canonical Recruitment workspaces.'),
('recruitment.manage','Manage Recruitment','recruitment','Administer canonical Recruitment workflows.'),
('recruitment.workforce.view','View Recruitment Workforce','recruitment','Read Employee Master workforce availability.'),
('recruitment.workforce.manage','Manage Recruitment Workforce Requests','recruitment','Maintain workforce-linked Recruitment planning.'),
('recruitment.hiring_requests.view','View Hiring Requests','recruitment','Read governed hiring requests.'),
('recruitment.hiring_requests.create','Create Hiring Requests','recruitment','Create governed hiring requests.'),
('recruitment.hiring_requests.review','Review Hiring Requests','recruitment','Review governed hiring requests.'),
('recruitment.hiring_requests.approve','Approve Hiring Requests','recruitment','Approve governed hiring requests.'),
('recruitment.hiring_requests.manage','Manage Hiring Requests','recruitment','Maintain governed hiring requests.'),
('recruitment.hiring_requests.restore','Restore Hiring Requests','recruitment','Restore cancelled hiring requests.'),
('recruitment.jobs.view','View Recruitment Jobs','recruitment','Read governed jobs.'),
('recruitment.jobs.manage','Manage Recruitment Jobs','recruitment','Create and maintain governed jobs.'),
('recruitment.jobs.publish','Publish Recruitment Jobs','recruitment','Publish or close governed jobs.'),
('recruitment.jobs.unplanned','Manage Unplanned Jobs','recruitment','Use audited unplanned-job overrides.'),
('recruitment.sourcing.view','View Recruitment Sourcing','recruitment','Read sourcing channels and activity.'),
('recruitment.sourcing.manage','Manage Recruitment Sourcing','recruitment','Maintain sourcing channels and activity.'),
('recruitment.candidates.view','View Recruitment Candidates','recruitment','Read candidate profiles.'),
('recruitment.candidates.manage','Manage Recruitment Candidates','recruitment','Maintain candidate profiles.'),
('recruitment.candidate_pool.view','View Candidate Pool','recruitment','Read reusable Candidate Pool classifications.'),
('recruitment.candidate_pool.manage','Manage Candidate Pool','recruitment','Maintain reusable Candidate Pool classifications.'),
('recruitment.applications.view','View Recruitment Applications','recruitment','Read Recruitment applications.'),
('recruitment.applications.manage','Manage Recruitment Applications','recruitment','Maintain Recruitment applications.'),
('recruitment.interviews.view','View Recruitment Interviews','recruitment','Read interview schedules and evidence.'),
('recruitment.interviews.manage','Manage Recruitment Interviews','recruitment','Schedule and maintain interviews.'),
('recruitment.decisions.view','View Recruitment Decisions','recruitment','Read selection decisions.'),
('recruitment.decisions.manage','Manage Recruitment Decisions','recruitment','Record governed selection decisions.'),
('recruitment.offers.view','View Recruitment Offers','recruitment','Read governed offers.'),
('recruitment.offers.manage','Manage Recruitment Offers','recruitment','Create and maintain offers.'),
('recruitment.offers.approve','Approve Recruitment Offers','recruitment','Approve governed offers.'),
('recruitment.offers.send','Send Recruitment Offers','recruitment','Send approved immutable offers.'),
('recruitment.templates.manage','Manage Recruitment Templates','recruitment','Maintain governed Recruitment templates.'),
('recruitment.communications.manage','Manage Recruitment Communications','recruitment','Send and retry candidate communications.'),
('recruitment.forms.view','View Recruitment Forms','recruitment','Read Recruitment application-form setup.'),
('recruitment.forms.manage','Manage Recruitment Forms','recruitment','Maintain Recruitment application forms.'),
('recruitment.setup.view','View Recruitment Setup','recruitment','Read Recruitment setup.'),
('recruitment.setup.manage','Manage Recruitment Setup','recruitment','Maintain Recruitment setup.'),
('recruitment.onboarding.view','View Recruitment Onboarding','recruitment','Read pre-joining onboarding cases.'),
('recruitment.onboarding.manage','Manage Recruitment Onboarding','recruitment','Maintain pre-joining onboarding cases.'),
('recruitment.documents.verify','Verify Recruitment Documents','recruitment','Verify pre-joining documents.'),
('recruitment.identity.verify','Verify Recruitment Identity','recruitment','Verify exact eFactor and ERP identity.'),
('recruitment.requirements.waive','Waive Recruitment Requirements','recruitment','Apply audited onboarding waivers.'),
('recruitment.employee.convert','Convert Recruitment Candidate','recruitment','Invoke the Employee Master handoff.'),
('exit.view','View Exit Management','exit','Read Exit cases.'),
('exit.manage','Manage Exit Management','exit','Administer all Exit workflows.'),
('exit.cases.create','Create Exit Cases','exit','Create Exit cases.'),
('exit.cases.approve','Approve Exit Cases','exit','Approve or reject Exit cases.'),
('exit.clearance.manage','Manage Exit Clearance','exit','Start and administer clearance.'),
('exit.tasks.manage','Manage Exit Tasks','exit','Maintain Exit checklist tasks.'),
('exit.settlement.manage','Coordinate Exit Settlement','exit','Move cases into final-settlement coordination.'),
('exit.cases.complete','Complete Exit Cases','exit','Complete governed Exit cases.'),
('exit.settings.view','View Exit Settings','exit','Read Exit checklist configuration.'),
('exit.settings.manage','Manage Exit Settings','exit','Maintain Exit checklist configuration.'),
('exit.department_tasks.view','View Assigned Exit Tasks','exit','Read only assigned department clearance tasks.'),
('exit.department_tasks.manage','Manage Assigned Exit Tasks','exit','Update only assigned department clearance tasks.');

INSERT IGNORE INTO `hrms_db`.`hrms_permission_cutover_audit`
(`migration_key`,`subject_type`,`target_key`,`metadata_json`)
SELECT @cutover_key, 'permission_created', proposed.permission_key, JSON_OBJECT('created_by_cutover', 1)
FROM cutover_permissions proposed
WHERE NOT EXISTS (SELECT 1 FROM `hrms_db`.`hrms_permissions` existing WHERE existing.permission_key = proposed.permission_key);

INSERT INTO `hrms_db`.`hrms_permissions`
(`permission_key`,`permission_name`,`module_key`,`description`,`status`,`created_at`)
SELECT permission_key, permission_name, module_key, description, 'active', NOW()
FROM cutover_permissions proposed
WHERE NOT EXISTS (SELECT 1 FROM `hrms_db`.`hrms_permissions` existing WHERE existing.permission_key = proposed.permission_key);

DROP TEMPORARY TABLE IF EXISTS cutover_mapping;
CREATE TEMPORARY TABLE cutover_mapping (source_key varchar(120), target_key varchar(120), PRIMARY KEY(source_key,target_key)) ENGINE=MEMORY;
INSERT INTO cutover_mapping VALUES
('recruitment.talent_pool.view','recruitment.candidate_pool.view'),
('recruitment.talent_pool.manage','recruitment.candidate_pool.manage'),
('talent.view','recruitment.view'),('talent.view','exit.view'),
('talent.hiring_requests.view','recruitment.hiring_requests.view'),
('talent.hiring_requests.manage','recruitment.hiring_requests.manage'),
('talent.hiring_requests.approve','recruitment.hiring_requests.approve'),
('talent.jobs.view','recruitment.jobs.view'),('talent.jobs.manage','recruitment.jobs.manage'),
('talent.candidates.view','recruitment.candidates.view'),('talent.candidates.view','recruitment.applications.view'),
('talent.candidates.manage','recruitment.candidates.manage'),('talent.candidates.manage','recruitment.applications.manage'),
('talent.interviews.view','recruitment.interviews.view'),('talent.interviews.manage','recruitment.interviews.manage'),
('talent.offers.view','recruitment.offers.view'),('talent.offers.manage','recruitment.offers.manage'),
('talent.offers.approve','recruitment.offers.approve'),
('talent.onboarding.view','recruitment.onboarding.view'),('talent.onboarding.manage','recruitment.onboarding.manage'),
('talent.public_forms.view','recruitment.forms.view'),('talent.public_forms.manage','recruitment.forms.manage'),
('talent.exit.view','exit.view'),('talent.exit.manage','exit.manage'),('talent.exit.approve','exit.cases.approve');

INSERT IGNORE INTO `hrms_db`.`hrms_permission_cutover_audit`
(`migration_key`,`subject_type`,`source_key`,`target_key`,`subject_id`)
SELECT @cutover_key, 'role_grant', mapping.source_key, mapping.target_key, source_grant.role_id
FROM cutover_mapping mapping
JOIN `hrms_db`.`hrms_permissions` source_permission ON source_permission.permission_key = mapping.source_key
JOIN `hrms_db`.`hrms_role_permissions` source_grant ON source_grant.permission_id = source_permission.id
JOIN `hrms_db`.`hrms_permissions` target_permission ON target_permission.permission_key = mapping.target_key
WHERE NOT EXISTS (
    SELECT 1 FROM `hrms_db`.`hrms_role_permissions` existing
    WHERE existing.role_id = source_grant.role_id AND existing.permission_id = target_permission.id
);
INSERT IGNORE INTO `hrms_db`.`hrms_role_permissions` (`role_id`,`permission_id`,`created_at`)
SELECT audit.subject_id, target_permission.id, NOW()
FROM `hrms_db`.`hrms_permission_cutover_audit` audit
JOIN `hrms_db`.`hrms_permissions` target_permission ON target_permission.permission_key = audit.target_key
WHERE audit.migration_key = @cutover_key AND audit.subject_type = 'role_grant' AND audit.rolled_back_at IS NULL;

INSERT IGNORE INTO `hrms_db`.`hrms_permission_cutover_audit`
(`migration_key`,`subject_type`,`source_key`,`target_key`,`subject_id`,`subject_aux_id`,`metadata_json`)
SELECT @cutover_key, 'user_override', mapping.source_key, mapping.target_key,
       source_override.user_id, source_override.brand_id,
       JSON_OBJECT('allowed', source_override.allowed, 'reason', source_override.reason,
                   'created_by_user_id', source_override.created_by_user_id,
                   'updated_by_user_id', source_override.updated_by_user_id)
FROM cutover_mapping mapping
JOIN `hrms_db`.`hrms_permissions` source_permission ON source_permission.permission_key = mapping.source_key
JOIN `hrms_db`.`hrms_user_permission_overrides` source_override ON source_override.permission_id = source_permission.id
JOIN `hrms_db`.`hrms_permissions` target_permission ON target_permission.permission_key = mapping.target_key
WHERE NOT EXISTS (
    SELECT 1 FROM `hrms_db`.`hrms_user_permission_overrides` existing
    WHERE existing.brand_id = source_override.brand_id AND existing.user_id = source_override.user_id
      AND existing.permission_id = target_permission.id
);
INSERT IGNORE INTO `hrms_db`.`hrms_user_permission_overrides`
(`brand_id`,`user_id`,`permission_id`,`allowed`,`reason`,`created_by_user_id`,`updated_by_user_id`,`created_at`,`updated_at`)
SELECT audit.subject_aux_id, audit.subject_id, target_permission.id,
       CAST(JSON_UNQUOTE(JSON_EXTRACT(audit.metadata_json,'$.allowed')) AS UNSIGNED),
       JSON_UNQUOTE(JSON_EXTRACT(audit.metadata_json,'$.reason')),
       CAST(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(audit.metadata_json,'$.created_by_user_id')),'null') AS UNSIGNED),
       CAST(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(audit.metadata_json,'$.updated_by_user_id')),'null') AS UNSIGNED), NOW(), NOW()
FROM `hrms_db`.`hrms_permission_cutover_audit` audit
JOIN `hrms_db`.`hrms_permissions` target_permission ON target_permission.permission_key = audit.target_key
WHERE audit.migration_key = @cutover_key AND audit.subject_type = 'user_override' AND audit.rolled_back_at IS NULL;

INSERT IGNORE INTO `hrms_db`.`hrms_permission_cutover_audit`
(`migration_key`,`subject_type`,`source_key`,`metadata_json`)
SELECT @cutover_key, 'legacy_status', p.permission_key, JSON_OBJECT('status', p.status)
FROM `hrms_db`.`hrms_permissions` p
WHERE p.permission_key LIKE 'talent.%'
   OR p.permission_key IN ('recruitment.talent_pool.view','recruitment.talent_pool.manage');
UPDATE `hrms_db`.`hrms_permissions`
SET status = 'inactive'
WHERE permission_key LIKE 'talent.%'
   OR permission_key IN ('recruitment.talent_pool.view','recruitment.talent_pool.manage');
COMMIT;

DROP TEMPORARY TABLE IF EXISTS cutover_mapping;
DROP TEMPORARY TABLE IF EXISTS cutover_permissions;
DROP PROCEDURE IF EXISTS cutover_add_fk;
DROP PROCEDURE IF EXISTS cutover_add_index;
DROP PROCEDURE IF EXISTS cutover_add_column;
