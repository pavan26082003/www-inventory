-- Module GRID companion columns only.
-- MySQL 5.7.44 / phpMyAdmin. Rerunnable. Schema only. No data updates.
-- DDL commits implicitly. This script is not one transaction and is not reversible by ROLLBACK.
-- factor_db / factor_db2 is not modified. attendance_db is not modified.
-- A missing or incompatible Factor users.grid_id column is reported and is not corrected.
-- Required privileges: ALTER, CREATE, INDEX, SELECT on the module schemas
-- and SELECT on information_schema.

-- Read-only label for the existing Factor schema. This name is never used in ALTER.
SET @factor_db = 'factor_db2';
SET @hrms_db = 'hrms_db';
SET @inventory_db = 'inventory_db';
SET @tracking_db = 'tracking_db';
SET @messaging_db = 'messaging_db';
SET @grid_abort = '';
SET @grid_missing = '';
SET @grid_incompatible = '';

SELECT 'GRID module migration starting. Factor and attendance are excluded.' AS grid_migration_note, NOW() AS started_at;
SELECT @hrms_db AS hrms_db, @inventory_db AS inventory_db, @tracking_db AS tracking_db, @messaging_db AS messaging_db;
SET @grid_abort = IF(@hrms_db REGEXP '^[A-Za-z0-9_]+$' AND @inventory_db REGEXP '^[A-Za-z0-9_]+$' AND @tracking_db REGEXP '^[A-Za-z0-9_]+$' AND @messaging_db REGEXP '^[A-Za-z0-9_]+$', '', 'module schema names must match [A-Za-z0-9_]+');
SELECT CASE
  WHEN (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @factor_db AND TABLE_NAME = 'users' AND COLUMN_NAME = 'grid_id' AND DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci')) = 1 THEN 'Factor users.grid_id is present and was not modified'
  WHEN (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @factor_db AND TABLE_NAME = 'users' AND COLUMN_NAME = 'grid_id') = 0 THEN 'REPORT ONLY: Factor users.grid_id is missing. This script does not add it.'
  ELSE 'REPORT ONLY: Factor users.grid_id is incompatible. This script does not change it.'
END AS factor_grid_schema_report;

-- preflight hrms_db
SET @grid_schema_exists = (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @hrms_db);
SELECT IF(@grid_schema_exists = 1, CONCAT(@hrms_db, ' schema present'), CONCAT('SKIP optional schema ', @hrms_db)) AS grid_migration_note;
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_users'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' hrms_db.hrms_users'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_users' AND COLUMN_NAME = 'factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' hrms_db.hrms_users.factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_users' AND COLUMN_NAME = 'grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' hrms_db.hrms_users.grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_appraisal_evidence_files'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' hrms_db.hrms_appraisal_evidence_files'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_appraisal_evidence_files' AND COLUMN_NAME = 'factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' hrms_db.hrms_appraisal_evidence_files.factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_appraisal_evidence_files' AND COLUMN_NAME = 'grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' hrms_db.hrms_appraisal_evidence_files.grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_employee_documents'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' hrms_db.hrms_employee_documents'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_employee_documents' AND COLUMN_NAME = 'factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' hrms_db.hrms_employee_documents.factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_employee_documents' AND COLUMN_NAME = 'grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' hrms_db.hrms_employee_documents.grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_main_user_sync_logs'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' hrms_db.hrms_main_user_sync_logs'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_main_user_sync_logs' AND COLUMN_NAME = 'main_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' hrms_db.hrms_main_user_sync_logs.main_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_main_user_sync_logs' AND COLUMN_NAME = 'grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' hrms_db.hrms_main_user_sync_logs.grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_onboarding_records'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' hrms_db.hrms_onboarding_records'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_onboarding_records' AND COLUMN_NAME = 'main_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' hrms_db.hrms_onboarding_records.main_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_onboarding_records' AND COLUMN_NAME = 'grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' hrms_db.hrms_onboarding_records.grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_public_form_submissions'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' hrms_db.hrms_public_form_submissions'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_public_form_submissions' AND COLUMN_NAME = 'factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' hrms_db.hrms_public_form_submissions.factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_public_form_submissions' AND COLUMN_NAME = 'grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' hrms_db.hrms_public_form_submissions.grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_rec_v2_onboarding_identity_links'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' hrms_db.hrms_rec_v2_onboarding_identity_links'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_rec_v2_onboarding_identity_links' AND COLUMN_NAME = 'factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' hrms_db.hrms_rec_v2_onboarding_identity_links.factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_rec_v2_onboarding_identity_links' AND COLUMN_NAME = 'grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' hrms_db.hrms_rec_v2_onboarding_identity_links.grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_messages'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' hrms_db.hrms_messages'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_messages' AND COLUMN_NAME = 'sender_factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' hrms_db.hrms_messages.sender_factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_messages' AND COLUMN_NAME = 'sender_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' hrms_db.hrms_messages.sender_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_messages' AND COLUMN_NAME = 'deleted_by_factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' hrms_db.hrms_messages.deleted_by_factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_messages' AND COLUMN_NAME = 'deleted_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' hrms_db.hrms_messages.deleted_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_message_attachments'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' hrms_db.hrms_message_attachments'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_message_attachments' AND COLUMN_NAME = 'uploaded_by_factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' hrms_db.hrms_message_attachments.uploaded_by_factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_message_attachments' AND COLUMN_NAME = 'uploaded_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' hrms_db.hrms_message_attachments.uploaded_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_message_reactions'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' hrms_db.hrms_message_reactions'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_message_reactions' AND COLUMN_NAME = 'factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' hrms_db.hrms_message_reactions.factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_message_reactions' AND COLUMN_NAME = 'grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' hrms_db.hrms_message_reactions.grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_message_threads'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' hrms_db.hrms_message_threads'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_message_threads' AND COLUMN_NAME = 'created_by_factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' hrms_db.hrms_message_threads.created_by_factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_message_threads' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' hrms_db.hrms_message_threads.created_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_message_thread_members'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' hrms_db.hrms_message_thread_members'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_message_thread_members' AND COLUMN_NAME = 'factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' hrms_db.hrms_message_thread_members.factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_message_thread_members' AND COLUMN_NAME = 'grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' hrms_db.hrms_message_thread_members.grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_messages'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' hrms_db.msg_messages'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_messages' AND COLUMN_NAME = 'sender_factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' hrms_db.msg_messages.sender_factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_messages' AND COLUMN_NAME = 'sender_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' hrms_db.msg_messages.sender_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_messages' AND COLUMN_NAME = 'deleted_by_factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' hrms_db.msg_messages.deleted_by_factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_messages' AND COLUMN_NAME = 'deleted_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' hrms_db.msg_messages.deleted_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_message_attachments'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' hrms_db.msg_message_attachments'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_message_attachments' AND COLUMN_NAME = 'uploaded_by_factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' hrms_db.msg_message_attachments.uploaded_by_factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_message_attachments' AND COLUMN_NAME = 'uploaded_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' hrms_db.msg_message_attachments.uploaded_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_message_reactions'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' hrms_db.msg_message_reactions'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_message_reactions' AND COLUMN_NAME = 'factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' hrms_db.msg_message_reactions.factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_message_reactions' AND COLUMN_NAME = 'grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' hrms_db.msg_message_reactions.grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_conversations'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' hrms_db.msg_conversations'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_conversations' AND COLUMN_NAME = 'created_by_factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' hrms_db.msg_conversations.created_by_factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_conversations' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' hrms_db.msg_conversations.created_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_conversation_members'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' hrms_db.msg_conversation_members'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_conversation_members' AND COLUMN_NAME = 'factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' hrms_db.msg_conversation_members.factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_conversation_members' AND COLUMN_NAME = 'grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' hrms_db.msg_conversation_members.grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_directory_profiles'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' hrms_db.msg_directory_profiles'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_directory_profiles' AND COLUMN_NAME = 'factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' hrms_db.msg_directory_profiles.factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_directory_profiles' AND COLUMN_NAME = 'grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' hrms_db.msg_directory_profiles.grid_id'), @grid_incompatible);

-- preflight inventory_db
SET @grid_schema_exists = (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db);
SELECT IF(@grid_schema_exists = 1, CONCAT(@inventory_db, ' schema present'), CONCAT('SKIP optional schema ', @inventory_db)) AS grid_migration_note;
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_adjustments'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_adjustments'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_adjustments' AND COLUMN_NAME = 'approved_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_adjustments.approved_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_adjustments' AND COLUMN_NAME = 'approved_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_adjustments.approved_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_adjustments' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_adjustments.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_adjustments' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_adjustments.created_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_audit_logs'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_audit_logs'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_audit_logs' AND COLUMN_NAME = 'user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_audit_logs.user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_audit_logs' AND COLUMN_NAME = 'grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_audit_logs.grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_barcode_tags'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_barcode_tags'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_barcode_tags' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_barcode_tags.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_barcode_tags' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_barcode_tags.created_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_batches'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_batches'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_batches' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_batches.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_batches' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_batches.created_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_version_lines'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_bom_version_lines'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_version_lines' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_bom_version_lines.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_version_lines' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_bom_version_lines.created_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_version_lines' AND COLUMN_NAME = 'updated_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_bom_version_lines.updated_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_version_lines' AND COLUMN_NAME = 'updated_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_bom_version_lines.updated_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_versions'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_bom_versions'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_versions' AND COLUMN_NAME = 'approved_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_bom_versions.approved_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_versions' AND COLUMN_NAME = 'approved_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_bom_versions.approved_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_versions' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_bom_versions.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_versions' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_bom_versions.created_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_versions' AND COLUMN_NAME = 'updated_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_bom_versions.updated_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_versions' AND COLUMN_NAME = 'updated_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_bom_versions.updated_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_boms'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_boms'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_boms' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_boms.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_boms' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_boms.created_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_boms' AND COLUMN_NAME = 'updated_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_boms.updated_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_boms' AND COLUMN_NAME = 'updated_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_boms.updated_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_categories'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_categories'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_categories' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_categories.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_categories' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_categories.created_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_categories' AND COLUMN_NAME = 'updated_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_categories.updated_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_categories' AND COLUMN_NAME = 'updated_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_categories.updated_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_document_links'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_document_links'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_document_links' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_document_links.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_document_links' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_document_links.created_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_documents'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_documents'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_documents' AND COLUMN_NAME = 'uploaded_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_documents.uploaded_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_documents' AND COLUMN_NAME = 'uploaded_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_documents.uploaded_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_employees'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_employees'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_employees' AND COLUMN_NAME = 'factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_employees.factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_employees' AND COLUMN_NAME = 'grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_employees.grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_employees' AND COLUMN_NAME = 'created_by'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_employees.created_by'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_employees' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_employees.created_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_handling_units'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_handling_units'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_handling_units' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_handling_units.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_handling_units' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_handling_units.created_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_handling_units' AND COLUMN_NAME = 'updated_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_handling_units.updated_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_handling_units' AND COLUMN_NAME = 'updated_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_handling_units.updated_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_identifier_events'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_identifier_events'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_identifier_events' AND COLUMN_NAME = 'performed_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_identifier_events.performed_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_identifier_events' AND COLUMN_NAME = 'performed_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_identifier_events.performed_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_identifiers'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_identifiers'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_identifiers' AND COLUMN_NAME = 'assigned_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_identifiers.assigned_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_identifiers' AND COLUMN_NAME = 'assigned_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_identifiers.assigned_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_identifiers' AND COLUMN_NAME = 'updated_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_identifiers.updated_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_identifiers' AND COLUMN_NAME = 'updated_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_identifiers.updated_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_identifiers' AND COLUMN_NAME = 'verified_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_identifiers.verified_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_identifiers' AND COLUMN_NAME = 'verified_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_identifiers.verified_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_batch_captures'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_inward_batch_captures'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_batch_captures' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_inward_batch_captures.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_batch_captures' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_inward_batch_captures.created_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_posting_runs'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_inward_posting_runs'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_posting_runs' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_inward_posting_runs.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_posting_runs' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_inward_posting_runs.created_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_posting_runs' AND COLUMN_NAME = 'posted_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_inward_posting_runs.posted_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_posting_runs' AND COLUMN_NAME = 'posted_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_inward_posting_runs.posted_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_inward_receipts'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts' AND COLUMN_NAME = 'assigned_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_inward_receipts.assigned_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts' AND COLUMN_NAME = 'assigned_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_inward_receipts.assigned_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_inward_receipts.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_inward_receipts.created_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts' AND COLUMN_NAME = 'posted_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_inward_receipts.posted_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts' AND COLUMN_NAME = 'posted_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_inward_receipts.posted_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts' AND COLUMN_NAME = 'reviewed_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_inward_receipts.reviewed_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts' AND COLUMN_NAME = 'reviewed_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_inward_receipts.reviewed_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts' AND COLUMN_NAME = 'submitted_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_inward_receipts.submitted_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts' AND COLUMN_NAME = 'submitted_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_inward_receipts.submitted_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_events'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_inward_rejected_events'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_events' AND COLUMN_NAME = 'actor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_inward_rejected_events.actor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_events' AND COLUMN_NAME = 'actor_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_inward_rejected_events.actor_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_goods'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_inward_rejected_goods'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_goods' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_inward_rejected_goods.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_goods' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_inward_rejected_goods.created_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_goods' AND COLUMN_NAME = 'decided_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_inward_rejected_goods.decided_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_goods' AND COLUMN_NAME = 'decided_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_inward_rejected_goods.decided_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_goods' AND COLUMN_NAME = 'placed_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_inward_rejected_goods.placed_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_goods' AND COLUMN_NAME = 'placed_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_inward_rejected_goods.placed_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_goods' AND COLUMN_NAME = 'resolved_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_inward_rejected_goods.resolved_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_goods' AND COLUMN_NAME = 'resolved_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_inward_rejected_goods.resolved_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_task_events'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_inward_task_events'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_task_events' AND COLUMN_NAME = 'actor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_inward_task_events.actor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_task_events' AND COLUMN_NAME = 'actor_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_inward_task_events.actor_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_task_events' AND COLUMN_NAME = 'from_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_inward_task_events.from_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_task_events' AND COLUMN_NAME = 'from_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_inward_task_events.from_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_task_events' AND COLUMN_NAME = 'to_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_inward_task_events.to_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_task_events' AND COLUMN_NAME = 'to_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_inward_task_events.to_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_import_jobs'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_item_import_jobs'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_import_jobs' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_item_import_jobs.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_import_jobs' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_item_import_jobs.created_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_import_maps'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_item_import_maps'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_import_maps' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_item_import_maps.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_import_maps' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_item_import_maps.created_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_import_maps' AND COLUMN_NAME = 'updated_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_item_import_maps.updated_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_import_maps' AND COLUMN_NAME = 'updated_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_item_import_maps.updated_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_uoms'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_item_uoms'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_uoms' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_item_uoms.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_uoms' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_item_uoms.created_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_uoms' AND COLUMN_NAME = 'updated_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_item_uoms.updated_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_uoms' AND COLUMN_NAME = 'updated_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_item_uoms.updated_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_items'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_items'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_items' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_items.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_items' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_items.created_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_items' AND COLUMN_NAME = 'updated_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_items.updated_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_items' AND COLUMN_NAME = 'updated_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_items.updated_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_manufacturing_integration_settings'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_manufacturing_integration_settings'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_manufacturing_integration_settings' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_manufacturing_integration_settings.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_manufacturing_integration_settings' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_manufacturing_integration_settings.created_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_manufacturing_integration_settings' AND COLUMN_NAME = 'updated_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_manufacturing_integration_settings.updated_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_manufacturing_integration_settings' AND COLUMN_NAME = 'updated_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_manufacturing_integration_settings.updated_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_notification_reads'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_notification_reads'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_notification_reads' AND COLUMN_NAME = 'user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_notification_reads.user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_notification_reads' AND COLUMN_NAME = 'grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_notification_reads.grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_notifications'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_notifications'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_notifications' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_notifications.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_notifications' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_notifications.created_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_notifications' AND COLUMN_NAME = 'target_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_notifications.target_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_notifications' AND COLUMN_NAME = 'target_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_notifications.target_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_opening_stock'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_opening_stock'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_opening_stock' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_opening_stock.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_opening_stock' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_opening_stock.created_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_opening_stock' AND COLUMN_NAME = 'posted_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_opening_stock.posted_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_opening_stock' AND COLUMN_NAME = 'posted_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_opening_stock.posted_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_outward_issues'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues' AND COLUMN_NAME = 'assigned_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_outward_issues.assigned_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues' AND COLUMN_NAME = 'assigned_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_outward_issues.assigned_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues' AND COLUMN_NAME = 'cancelled_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_outward_issues.cancelled_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues' AND COLUMN_NAME = 'cancelled_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_outward_issues.cancelled_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_outward_issues.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_outward_issues.created_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues' AND COLUMN_NAME = 'issued_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_outward_issues.issued_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues' AND COLUMN_NAME = 'issued_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_outward_issues.issued_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues' AND COLUMN_NAME = 'reviewed_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_outward_issues.reviewed_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues' AND COLUMN_NAME = 'reviewed_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_outward_issues.reviewed_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues' AND COLUMN_NAME = 'submitted_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_outward_issues.submitted_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues' AND COLUMN_NAME = 'submitted_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_outward_issues.submitted_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_pick_allocations'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_outward_pick_allocations'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_pick_allocations' AND COLUMN_NAME = 'picked_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_outward_pick_allocations.picked_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_pick_allocations' AND COLUMN_NAME = 'picked_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_outward_pick_allocations.picked_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_task_events'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_outward_task_events'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_task_events' AND COLUMN_NAME = 'actor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_outward_task_events.actor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_task_events' AND COLUMN_NAME = 'actor_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_outward_task_events.actor_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_task_events' AND COLUMN_NAME = 'from_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_outward_task_events.from_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_task_events' AND COLUMN_NAME = 'from_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_outward_task_events.from_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_task_events' AND COLUMN_NAME = 'to_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_outward_task_events.to_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_task_events' AND COLUMN_NAME = 'to_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_outward_task_events.to_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_bom_versions'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_packaging_bom_versions'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_bom_versions' AND COLUMN_NAME = 'approved_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_packaging_bom_versions.approved_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_bom_versions' AND COLUMN_NAME = 'approved_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_packaging_bom_versions.approved_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_bom_versions' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_packaging_bom_versions.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_bom_versions' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_packaging_bom_versions.created_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_bom_versions' AND COLUMN_NAME = 'updated_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_packaging_bom_versions.updated_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_bom_versions' AND COLUMN_NAME = 'updated_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_packaging_bom_versions.updated_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_boms'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_packaging_boms'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_boms' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_packaging_boms.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_boms' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_packaging_boms.created_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_boms' AND COLUMN_NAME = 'updated_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_packaging_boms.updated_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_boms' AND COLUMN_NAME = 'updated_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_packaging_boms.updated_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_physical_counts'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_physical_counts'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_physical_counts' AND COLUMN_NAME = 'approved_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_physical_counts.approved_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_physical_counts' AND COLUMN_NAME = 'approved_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_physical_counts.approved_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_physical_counts' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_physical_counts.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_physical_counts' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_physical_counts.created_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_reorder_rules'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_reorder_rules'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_reorder_rules' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_reorder_rules.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_reorder_rules' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_reorder_rules.created_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_reorder_rules' AND COLUMN_NAME = 'updated_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_reorder_rules.updated_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_reorder_rules' AND COLUMN_NAME = 'updated_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_reorder_rules.updated_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_request_comments'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_request_comments'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_request_comments' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_request_comments.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_request_comments' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_request_comments.created_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_request_supply_plans'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_request_supply_plans'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_request_supply_plans' AND COLUMN_NAME = 'generated_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_request_supply_plans.generated_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_request_supply_plans' AND COLUMN_NAME = 'generated_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_request_supply_plans.generated_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_reservations'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_reservations'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_reservations' AND COLUMN_NAME = 'released_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_reservations.released_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_reservations' AND COLUMN_NAME = 'released_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_reservations.released_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_reservations' AND COLUMN_NAME = 'reserved_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_reservations.reserved_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_reservations' AND COLUMN_NAME = 'reserved_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_reservations.reserved_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_rfid_tags'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_rfid_tags'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_rfid_tags' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_rfid_tags.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_rfid_tags' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_rfid_tags.created_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_serial_numbers'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_serial_numbers'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_serial_numbers' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_serial_numbers.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_serial_numbers' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_serial_numbers.created_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_settings'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_settings'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_settings' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_settings.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_settings' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_settings.created_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_settings' AND COLUMN_NAME = 'updated_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_settings.updated_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_settings' AND COLUMN_NAME = 'updated_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_settings.updated_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_audit_lines'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_stock_audit_lines'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_audit_lines' AND COLUMN_NAME = 'counted_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_stock_audit_lines.counted_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_audit_lines' AND COLUMN_NAME = 'counted_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_stock_audit_lines.counted_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_audits'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_stock_audits'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_audits' AND COLUMN_NAME = 'opened_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_stock_audits.opened_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_audits' AND COLUMN_NAME = 'opened_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_stock_audits.opened_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_audits' AND COLUMN_NAME = 'posted_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_stock_audits.posted_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_audits' AND COLUMN_NAME = 'posted_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_stock_audits.posted_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_audits' AND COLUMN_NAME = 'submitted_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_stock_audits.submitted_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_audits' AND COLUMN_NAME = 'submitted_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_stock_audits.submitted_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_ledger'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_stock_ledger'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_ledger' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_stock_ledger.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_ledger' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_stock_ledger.created_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_posting_idempotency'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_stock_posting_idempotency'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_posting_idempotency' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_stock_posting_idempotency.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_posting_idempotency' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_stock_posting_idempotency.created_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_vouchers'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_stock_vouchers'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_vouchers' AND COLUMN_NAME = 'approved_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_stock_vouchers.approved_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_vouchers' AND COLUMN_NAME = 'approved_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_stock_vouchers.approved_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_vouchers' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_stock_vouchers.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_vouchers' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_stock_vouchers.created_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_vouchers' AND COLUMN_NAME = 'posted_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_stock_vouchers.posted_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_vouchers' AND COLUMN_NAME = 'posted_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_stock_vouchers.posted_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_transfers'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_transfers'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_transfers' AND COLUMN_NAME = 'approved_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_transfers.approved_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_transfers' AND COLUMN_NAME = 'approved_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_transfers.approved_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_transfers' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_transfers.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_transfers' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_transfers.created_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_transfers' AND COLUMN_NAME = 'dispatched_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_transfers.dispatched_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_transfers' AND COLUMN_NAME = 'dispatched_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_transfers.dispatched_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_transfers' AND COLUMN_NAME = 'received_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_transfers.received_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_transfers' AND COLUMN_NAME = 'received_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_transfers.received_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_units'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_units'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_units' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_units.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_units' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_units.created_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_units' AND COLUMN_NAME = 'updated_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_units.updated_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_units' AND COLUMN_NAME = 'updated_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_units.updated_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouse_locations'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_warehouse_locations'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouse_locations' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_warehouse_locations.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouse_locations' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_warehouse_locations.created_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouse_locations' AND COLUMN_NAME = 'updated_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_warehouse_locations.updated_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouse_locations' AND COLUMN_NAME = 'updated_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_warehouse_locations.updated_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouses'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_warehouses'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouses' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_warehouses.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouses' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_warehouses.created_by_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouses' AND COLUMN_NAME = 'manager_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_warehouses.manager_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouses' AND COLUMN_NAME = 'manager_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_warehouses.manager_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouses' AND COLUMN_NAME = 'updated_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' inventory_db.inventory_warehouses.updated_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouses' AND COLUMN_NAME = 'updated_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' inventory_db.inventory_warehouses.updated_by_grid_id'), @grid_incompatible);

-- preflight tracking_db
SET @grid_schema_exists = (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @tracking_db);
SELECT IF(@grid_schema_exists = 1, CONCAT(@tracking_db, ' schema present'), CONCAT('SKIP optional schema ', @tracking_db)) AS grid_migration_note;
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_daily_summaries'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' tracking_db.tracking_daily_summaries'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_daily_summaries' AND COLUMN_NAME = 'factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' tracking_db.tracking_daily_summaries.factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_daily_summaries' AND COLUMN_NAME = 'grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' tracking_db.tracking_daily_summaries.grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_heartbeats'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' tracking_db.tracking_heartbeats'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_heartbeats' AND COLUMN_NAME = 'factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' tracking_db.tracking_heartbeats.factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_heartbeats' AND COLUMN_NAME = 'grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' tracking_db.tracking_heartbeats.grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_location_points'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' tracking_db.tracking_location_points'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_location_points' AND COLUMN_NAME = 'factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' tracking_db.tracking_location_points.factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_location_points' AND COLUMN_NAME = 'grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' tracking_db.tracking_location_points.grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_proofs'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' tracking_db.tracking_proofs'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_proofs' AND COLUMN_NAME = 'factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' tracking_db.tracking_proofs.factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_proofs' AND COLUMN_NAME = 'grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' tracking_db.tracking_proofs.grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_sessions'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' tracking_db.tracking_sessions'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_sessions' AND COLUMN_NAME = 'factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' tracking_db.tracking_sessions.factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_sessions' AND COLUMN_NAME = 'grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' tracking_db.tracking_sessions.grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_subjects'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' tracking_db.tracking_subjects'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_subjects' AND COLUMN_NAME = 'factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' tracking_db.tracking_subjects.factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_subjects' AND COLUMN_NAME = 'grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' tracking_db.tracking_subjects.grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_sync_queue_logs'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' tracking_db.tracking_sync_queue_logs'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_sync_queue_logs' AND COLUMN_NAME = 'factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' tracking_db.tracking_sync_queue_logs.factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_sync_queue_logs' AND COLUMN_NAME = 'grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' tracking_db.tracking_sync_queue_logs.grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_geofences'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' tracking_db.tracking_geofences'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_geofences' AND COLUMN_NAME = 'created_by_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' tracking_db.tracking_geofences.created_by_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_geofences' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' tracking_db.tracking_geofences.created_by_grid_id'), @grid_incompatible);

-- preflight messaging_db
SET @grid_schema_exists = (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @messaging_db);
SELECT IF(@grid_schema_exists = 1, CONCAT(@messaging_db, ' schema present'), CONCAT('SKIP optional schema ', @messaging_db)) AS grid_migration_note;
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_messages'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' messaging_db.msg_messages'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_messages' AND COLUMN_NAME = 'sender_factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' messaging_db.msg_messages.sender_factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_messages' AND COLUMN_NAME = 'sender_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' messaging_db.msg_messages.sender_grid_id'), @grid_incompatible);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_messages' AND COLUMN_NAME = 'deleted_by_factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' messaging_db.msg_messages.deleted_by_factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_messages' AND COLUMN_NAME = 'deleted_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' messaging_db.msg_messages.deleted_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_message_attachments'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' messaging_db.msg_message_attachments'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_message_attachments' AND COLUMN_NAME = 'uploaded_by_factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' messaging_db.msg_message_attachments.uploaded_by_factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_message_attachments' AND COLUMN_NAME = 'uploaded_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' messaging_db.msg_message_attachments.uploaded_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_message_reactions'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' messaging_db.msg_message_reactions'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_message_reactions' AND COLUMN_NAME = 'factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' messaging_db.msg_message_reactions.factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_message_reactions' AND COLUMN_NAME = 'grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' messaging_db.msg_message_reactions.grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_conversations'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' messaging_db.msg_conversations'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_conversations' AND COLUMN_NAME = 'created_by_factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' messaging_db.msg_conversations.created_by_factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_conversations' AND COLUMN_NAME = 'created_by_grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' messaging_db.msg_conversations.created_by_grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_conversation_members'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' messaging_db.msg_conversation_members'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_conversation_members' AND COLUMN_NAME = 'factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' messaging_db.msg_conversation_members.factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_conversation_members' AND COLUMN_NAME = 'grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' messaging_db.msg_conversation_members.grid_id'), @grid_incompatible);
SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_directory_profiles'), 1);
SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' messaging_db.msg_directory_profiles'), @grid_missing);
SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_directory_profiles' AND COLUMN_NAME = 'factor_user_id'), 1);
SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' messaging_db.msg_directory_profiles.factor_user_id'), @grid_missing);
SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_directory_profiles' AND COLUMN_NAME = 'grid_id' AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);
SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' messaging_db.msg_directory_profiles.grid_id'), @grid_incompatible);

SET @grid_abort = IF(@grid_abort = '' AND @grid_missing = '', '', IF(@grid_abort <> '', @grid_abort, CONCAT('missing required tables:', @grid_missing)));
SET @grid_abort = IF(@grid_abort = '' AND @grid_incompatible = '', '', IF(@grid_abort <> '', @grid_abort, CONCAT('incompatible companion columns:', @grid_incompatible)));
SELECT IF(@grid_abort = '', 'preflight passed', CONCAT('STOP ', @grid_abort)) AS grid_preflight;
SET @grid_sql = IF(@grid_abort = '', 'SELECT 1', 'SELECT `GRID_MIGRATION_ABORTED` FROM `__grid_migration_abort`');
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;

-- Module companion columns. Factor is not a target of these statements.

-- hrms_db
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @hrms_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_users') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_users' AND COLUMN_NAME = 'grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_users' AND COLUMN_NAME = 'factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @hrms_db, '`.`hrms_users` ADD COLUMN `grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip hrms_db.hrms_users.grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @hrms_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_appraisal_evidence_files') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_appraisal_evidence_files' AND COLUMN_NAME = 'grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_appraisal_evidence_files' AND COLUMN_NAME = 'factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @hrms_db, '`.`hrms_appraisal_evidence_files` ADD COLUMN `grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip hrms_db.hrms_appraisal_evidence_files.grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @hrms_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_employee_documents') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_employee_documents' AND COLUMN_NAME = 'grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_employee_documents' AND COLUMN_NAME = 'factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @hrms_db, '`.`hrms_employee_documents` ADD COLUMN `grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip hrms_db.hrms_employee_documents.grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @hrms_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_main_user_sync_logs') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_main_user_sync_logs' AND COLUMN_NAME = 'grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_main_user_sync_logs' AND COLUMN_NAME = 'main_user_id') = 1,
    CONCAT('ALTER TABLE `', @hrms_db, '`.`hrms_main_user_sync_logs` ADD COLUMN `grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip hrms_db.hrms_main_user_sync_logs.grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @hrms_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_onboarding_records') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_onboarding_records' AND COLUMN_NAME = 'grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_onboarding_records' AND COLUMN_NAME = 'main_user_id') = 1,
    CONCAT('ALTER TABLE `', @hrms_db, '`.`hrms_onboarding_records` ADD COLUMN `grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip hrms_db.hrms_onboarding_records.grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @hrms_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_public_form_submissions') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_public_form_submissions' AND COLUMN_NAME = 'grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_public_form_submissions' AND COLUMN_NAME = 'factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @hrms_db, '`.`hrms_public_form_submissions` ADD COLUMN `grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip hrms_db.hrms_public_form_submissions.grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @hrms_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_rec_v2_onboarding_identity_links') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_rec_v2_onboarding_identity_links' AND COLUMN_NAME = 'grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_rec_v2_onboarding_identity_links' AND COLUMN_NAME = 'factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @hrms_db, '`.`hrms_rec_v2_onboarding_identity_links` ADD COLUMN `grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip hrms_db.hrms_rec_v2_onboarding_identity_links.grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @hrms_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_messages') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_messages' AND COLUMN_NAME = 'sender_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_messages' AND COLUMN_NAME = 'sender_factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @hrms_db, '`.`hrms_messages` ADD COLUMN `sender_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip hrms_db.hrms_messages.sender_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @hrms_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_messages') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_messages' AND COLUMN_NAME = 'deleted_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_messages' AND COLUMN_NAME = 'deleted_by_factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @hrms_db, '`.`hrms_messages` ADD COLUMN `deleted_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip hrms_db.hrms_messages.deleted_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @hrms_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_message_attachments') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_message_attachments' AND COLUMN_NAME = 'uploaded_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_message_attachments' AND COLUMN_NAME = 'uploaded_by_factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @hrms_db, '`.`hrms_message_attachments` ADD COLUMN `uploaded_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip hrms_db.hrms_message_attachments.uploaded_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @hrms_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_message_reactions') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_message_reactions' AND COLUMN_NAME = 'grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_message_reactions' AND COLUMN_NAME = 'factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @hrms_db, '`.`hrms_message_reactions` ADD COLUMN `grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip hrms_db.hrms_message_reactions.grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @hrms_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_message_threads') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_message_threads' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_message_threads' AND COLUMN_NAME = 'created_by_factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @hrms_db, '`.`hrms_message_threads` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip hrms_db.hrms_message_threads.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @hrms_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_message_thread_members') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_message_thread_members' AND COLUMN_NAME = 'grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_message_thread_members' AND COLUMN_NAME = 'factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @hrms_db, '`.`hrms_message_thread_members` ADD COLUMN `grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip hrms_db.hrms_message_thread_members.grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @hrms_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_messages') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_messages' AND COLUMN_NAME = 'sender_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_messages' AND COLUMN_NAME = 'sender_factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @hrms_db, '`.`msg_messages` ADD COLUMN `sender_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip hrms_db.msg_messages.sender_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @hrms_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_messages') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_messages' AND COLUMN_NAME = 'deleted_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_messages' AND COLUMN_NAME = 'deleted_by_factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @hrms_db, '`.`msg_messages` ADD COLUMN `deleted_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip hrms_db.msg_messages.deleted_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @hrms_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_message_attachments') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_message_attachments' AND COLUMN_NAME = 'uploaded_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_message_attachments' AND COLUMN_NAME = 'uploaded_by_factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @hrms_db, '`.`msg_message_attachments` ADD COLUMN `uploaded_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip hrms_db.msg_message_attachments.uploaded_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @hrms_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_message_reactions') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_message_reactions' AND COLUMN_NAME = 'grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_message_reactions' AND COLUMN_NAME = 'factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @hrms_db, '`.`msg_message_reactions` ADD COLUMN `grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip hrms_db.msg_message_reactions.grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @hrms_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_conversations') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_conversations' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_conversations' AND COLUMN_NAME = 'created_by_factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @hrms_db, '`.`msg_conversations` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip hrms_db.msg_conversations.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @hrms_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_conversation_members') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_conversation_members' AND COLUMN_NAME = 'grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_conversation_members' AND COLUMN_NAME = 'factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @hrms_db, '`.`msg_conversation_members` ADD COLUMN `grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip hrms_db.msg_conversation_members.grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @hrms_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_directory_profiles') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_directory_profiles' AND COLUMN_NAME = 'grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'msg_directory_profiles' AND COLUMN_NAME = 'factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @hrms_db, '`.`msg_directory_profiles` ADD COLUMN `grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip hrms_db.msg_directory_profiles.grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;

-- inventory_db
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_adjustments') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_adjustments' AND COLUMN_NAME = 'approved_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_adjustments' AND COLUMN_NAME = 'approved_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_adjustments` ADD COLUMN `approved_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_adjustments.approved_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_adjustments') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_adjustments' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_adjustments' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_adjustments` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_adjustments.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_audit_logs') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_audit_logs' AND COLUMN_NAME = 'grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_audit_logs' AND COLUMN_NAME = 'user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_audit_logs` ADD COLUMN `grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_audit_logs.grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_barcode_tags') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_barcode_tags' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_barcode_tags' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_barcode_tags` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_barcode_tags.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_batches') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_batches' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_batches' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_batches` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_batches.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_version_lines') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_version_lines' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_version_lines' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_bom_version_lines` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_bom_version_lines.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_version_lines') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_version_lines' AND COLUMN_NAME = 'updated_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_version_lines' AND COLUMN_NAME = 'updated_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_bom_version_lines` ADD COLUMN `updated_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_bom_version_lines.updated_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_versions') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_versions' AND COLUMN_NAME = 'approved_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_versions' AND COLUMN_NAME = 'approved_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_bom_versions` ADD COLUMN `approved_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_bom_versions.approved_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_versions') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_versions' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_versions' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_bom_versions` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_bom_versions.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_versions') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_versions' AND COLUMN_NAME = 'updated_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_bom_versions' AND COLUMN_NAME = 'updated_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_bom_versions` ADD COLUMN `updated_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_bom_versions.updated_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_boms') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_boms' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_boms' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_boms` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_boms.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_boms') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_boms' AND COLUMN_NAME = 'updated_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_boms' AND COLUMN_NAME = 'updated_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_boms` ADD COLUMN `updated_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_boms.updated_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_categories') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_categories' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_categories' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_categories` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_categories.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_categories') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_categories' AND COLUMN_NAME = 'updated_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_categories' AND COLUMN_NAME = 'updated_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_categories` ADD COLUMN `updated_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_categories.updated_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_document_links') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_document_links' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_document_links' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_document_links` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_document_links.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_documents') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_documents' AND COLUMN_NAME = 'uploaded_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_documents' AND COLUMN_NAME = 'uploaded_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_documents` ADD COLUMN `uploaded_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_documents.uploaded_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_employees') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_employees' AND COLUMN_NAME = 'grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_employees' AND COLUMN_NAME = 'factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_employees` ADD COLUMN `grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_employees.grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_employees') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_employees' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_employees' AND COLUMN_NAME = 'created_by') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_employees` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_employees.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_handling_units') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_handling_units' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_handling_units' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_handling_units` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_handling_units.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_handling_units') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_handling_units' AND COLUMN_NAME = 'updated_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_handling_units' AND COLUMN_NAME = 'updated_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_handling_units` ADD COLUMN `updated_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_handling_units.updated_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_identifier_events') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_identifier_events' AND COLUMN_NAME = 'performed_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_identifier_events' AND COLUMN_NAME = 'performed_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_identifier_events` ADD COLUMN `performed_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_identifier_events.performed_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_identifiers') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_identifiers' AND COLUMN_NAME = 'assigned_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_identifiers' AND COLUMN_NAME = 'assigned_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_identifiers` ADD COLUMN `assigned_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_identifiers.assigned_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_identifiers') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_identifiers' AND COLUMN_NAME = 'updated_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_identifiers' AND COLUMN_NAME = 'updated_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_identifiers` ADD COLUMN `updated_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_identifiers.updated_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_identifiers') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_identifiers' AND COLUMN_NAME = 'verified_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_identifiers' AND COLUMN_NAME = 'verified_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_identifiers` ADD COLUMN `verified_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_identifiers.verified_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_batch_captures') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_batch_captures' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_batch_captures' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_inward_batch_captures` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_inward_batch_captures.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_posting_runs') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_posting_runs' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_posting_runs' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_inward_posting_runs` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_inward_posting_runs.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_posting_runs') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_posting_runs' AND COLUMN_NAME = 'posted_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_posting_runs' AND COLUMN_NAME = 'posted_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_inward_posting_runs` ADD COLUMN `posted_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_inward_posting_runs.posted_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts' AND COLUMN_NAME = 'assigned_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts' AND COLUMN_NAME = 'assigned_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_inward_receipts` ADD COLUMN `assigned_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_inward_receipts.assigned_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_inward_receipts` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_inward_receipts.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts' AND COLUMN_NAME = 'posted_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts' AND COLUMN_NAME = 'posted_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_inward_receipts` ADD COLUMN `posted_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_inward_receipts.posted_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts' AND COLUMN_NAME = 'reviewed_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts' AND COLUMN_NAME = 'reviewed_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_inward_receipts` ADD COLUMN `reviewed_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_inward_receipts.reviewed_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts' AND COLUMN_NAME = 'submitted_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_receipts' AND COLUMN_NAME = 'submitted_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_inward_receipts` ADD COLUMN `submitted_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_inward_receipts.submitted_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_events') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_events' AND COLUMN_NAME = 'actor_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_events' AND COLUMN_NAME = 'actor_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_inward_rejected_events` ADD COLUMN `actor_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_inward_rejected_events.actor_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_goods') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_goods' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_goods' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_inward_rejected_goods` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_inward_rejected_goods.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_goods') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_goods' AND COLUMN_NAME = 'decided_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_goods' AND COLUMN_NAME = 'decided_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_inward_rejected_goods` ADD COLUMN `decided_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_inward_rejected_goods.decided_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_goods') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_goods' AND COLUMN_NAME = 'placed_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_goods' AND COLUMN_NAME = 'placed_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_inward_rejected_goods` ADD COLUMN `placed_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_inward_rejected_goods.placed_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_goods') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_goods' AND COLUMN_NAME = 'resolved_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_rejected_goods' AND COLUMN_NAME = 'resolved_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_inward_rejected_goods` ADD COLUMN `resolved_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_inward_rejected_goods.resolved_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_task_events') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_task_events' AND COLUMN_NAME = 'actor_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_task_events' AND COLUMN_NAME = 'actor_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_inward_task_events` ADD COLUMN `actor_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_inward_task_events.actor_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_task_events') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_task_events' AND COLUMN_NAME = 'from_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_task_events' AND COLUMN_NAME = 'from_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_inward_task_events` ADD COLUMN `from_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_inward_task_events.from_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_task_events') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_task_events' AND COLUMN_NAME = 'to_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_inward_task_events' AND COLUMN_NAME = 'to_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_inward_task_events` ADD COLUMN `to_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_inward_task_events.to_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_import_jobs') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_import_jobs' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_import_jobs' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_item_import_jobs` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_item_import_jobs.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_import_maps') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_import_maps' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_import_maps' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_item_import_maps` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_item_import_maps.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_import_maps') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_import_maps' AND COLUMN_NAME = 'updated_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_import_maps' AND COLUMN_NAME = 'updated_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_item_import_maps` ADD COLUMN `updated_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_item_import_maps.updated_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_uoms') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_uoms' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_uoms' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_item_uoms` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_item_uoms.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_uoms') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_uoms' AND COLUMN_NAME = 'updated_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_item_uoms' AND COLUMN_NAME = 'updated_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_item_uoms` ADD COLUMN `updated_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_item_uoms.updated_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_items') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_items' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_items' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_items` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_items.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_items') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_items' AND COLUMN_NAME = 'updated_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_items' AND COLUMN_NAME = 'updated_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_items` ADD COLUMN `updated_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_items.updated_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_manufacturing_integration_settings') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_manufacturing_integration_settings' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_manufacturing_integration_settings' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_manufacturing_integration_settings` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_manufacturing_integration_settings.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_manufacturing_integration_settings') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_manufacturing_integration_settings' AND COLUMN_NAME = 'updated_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_manufacturing_integration_settings' AND COLUMN_NAME = 'updated_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_manufacturing_integration_settings` ADD COLUMN `updated_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_manufacturing_integration_settings.updated_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_notification_reads') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_notification_reads' AND COLUMN_NAME = 'grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_notification_reads' AND COLUMN_NAME = 'user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_notification_reads` ADD COLUMN `grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_notification_reads.grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_notifications') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_notifications' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_notifications' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_notifications` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_notifications.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_notifications') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_notifications' AND COLUMN_NAME = 'target_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_notifications' AND COLUMN_NAME = 'target_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_notifications` ADD COLUMN `target_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_notifications.target_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_opening_stock') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_opening_stock' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_opening_stock' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_opening_stock` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_opening_stock.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_opening_stock') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_opening_stock' AND COLUMN_NAME = 'posted_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_opening_stock' AND COLUMN_NAME = 'posted_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_opening_stock` ADD COLUMN `posted_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_opening_stock.posted_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues' AND COLUMN_NAME = 'assigned_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues' AND COLUMN_NAME = 'assigned_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_outward_issues` ADD COLUMN `assigned_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_outward_issues.assigned_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues' AND COLUMN_NAME = 'cancelled_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues' AND COLUMN_NAME = 'cancelled_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_outward_issues` ADD COLUMN `cancelled_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_outward_issues.cancelled_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_outward_issues` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_outward_issues.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues' AND COLUMN_NAME = 'issued_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues' AND COLUMN_NAME = 'issued_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_outward_issues` ADD COLUMN `issued_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_outward_issues.issued_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues' AND COLUMN_NAME = 'reviewed_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues' AND COLUMN_NAME = 'reviewed_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_outward_issues` ADD COLUMN `reviewed_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_outward_issues.reviewed_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues' AND COLUMN_NAME = 'submitted_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_issues' AND COLUMN_NAME = 'submitted_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_outward_issues` ADD COLUMN `submitted_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_outward_issues.submitted_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_pick_allocations') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_pick_allocations' AND COLUMN_NAME = 'picked_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_pick_allocations' AND COLUMN_NAME = 'picked_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_outward_pick_allocations` ADD COLUMN `picked_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_outward_pick_allocations.picked_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_task_events') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_task_events' AND COLUMN_NAME = 'actor_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_task_events' AND COLUMN_NAME = 'actor_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_outward_task_events` ADD COLUMN `actor_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_outward_task_events.actor_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_task_events') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_task_events' AND COLUMN_NAME = 'from_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_task_events' AND COLUMN_NAME = 'from_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_outward_task_events` ADD COLUMN `from_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_outward_task_events.from_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_task_events') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_task_events' AND COLUMN_NAME = 'to_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_outward_task_events' AND COLUMN_NAME = 'to_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_outward_task_events` ADD COLUMN `to_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_outward_task_events.to_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_bom_versions') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_bom_versions' AND COLUMN_NAME = 'approved_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_bom_versions' AND COLUMN_NAME = 'approved_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_packaging_bom_versions` ADD COLUMN `approved_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_packaging_bom_versions.approved_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_bom_versions') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_bom_versions' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_bom_versions' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_packaging_bom_versions` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_packaging_bom_versions.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_bom_versions') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_bom_versions' AND COLUMN_NAME = 'updated_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_bom_versions' AND COLUMN_NAME = 'updated_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_packaging_bom_versions` ADD COLUMN `updated_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_packaging_bom_versions.updated_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_boms') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_boms' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_boms' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_packaging_boms` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_packaging_boms.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_boms') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_boms' AND COLUMN_NAME = 'updated_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_packaging_boms' AND COLUMN_NAME = 'updated_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_packaging_boms` ADD COLUMN `updated_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_packaging_boms.updated_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_physical_counts') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_physical_counts' AND COLUMN_NAME = 'approved_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_physical_counts' AND COLUMN_NAME = 'approved_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_physical_counts` ADD COLUMN `approved_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_physical_counts.approved_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_physical_counts') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_physical_counts' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_physical_counts' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_physical_counts` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_physical_counts.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_reorder_rules') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_reorder_rules' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_reorder_rules' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_reorder_rules` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_reorder_rules.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_reorder_rules') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_reorder_rules' AND COLUMN_NAME = 'updated_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_reorder_rules' AND COLUMN_NAME = 'updated_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_reorder_rules` ADD COLUMN `updated_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_reorder_rules.updated_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_request_comments') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_request_comments' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_request_comments' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_request_comments` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_request_comments.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_request_supply_plans') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_request_supply_plans' AND COLUMN_NAME = 'generated_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_request_supply_plans' AND COLUMN_NAME = 'generated_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_request_supply_plans` ADD COLUMN `generated_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_request_supply_plans.generated_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_reservations') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_reservations' AND COLUMN_NAME = 'released_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_reservations' AND COLUMN_NAME = 'released_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_reservations` ADD COLUMN `released_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_reservations.released_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_reservations') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_reservations' AND COLUMN_NAME = 'reserved_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_reservations' AND COLUMN_NAME = 'reserved_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_reservations` ADD COLUMN `reserved_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_reservations.reserved_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_rfid_tags') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_rfid_tags' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_rfid_tags' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_rfid_tags` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_rfid_tags.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_serial_numbers') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_serial_numbers' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_serial_numbers' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_serial_numbers` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_serial_numbers.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_settings') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_settings' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_settings' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_settings` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_settings.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_settings') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_settings' AND COLUMN_NAME = 'updated_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_settings' AND COLUMN_NAME = 'updated_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_settings` ADD COLUMN `updated_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_settings.updated_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_audit_lines') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_audit_lines' AND COLUMN_NAME = 'counted_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_audit_lines' AND COLUMN_NAME = 'counted_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_stock_audit_lines` ADD COLUMN `counted_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_stock_audit_lines.counted_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_audits') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_audits' AND COLUMN_NAME = 'opened_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_audits' AND COLUMN_NAME = 'opened_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_stock_audits` ADD COLUMN `opened_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_stock_audits.opened_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_audits') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_audits' AND COLUMN_NAME = 'posted_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_audits' AND COLUMN_NAME = 'posted_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_stock_audits` ADD COLUMN `posted_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_stock_audits.posted_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_audits') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_audits' AND COLUMN_NAME = 'submitted_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_audits' AND COLUMN_NAME = 'submitted_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_stock_audits` ADD COLUMN `submitted_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_stock_audits.submitted_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_ledger') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_ledger' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_ledger' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_stock_ledger` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_stock_ledger.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_posting_idempotency') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_posting_idempotency' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_posting_idempotency' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_stock_posting_idempotency` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_stock_posting_idempotency.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_vouchers') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_vouchers' AND COLUMN_NAME = 'approved_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_vouchers' AND COLUMN_NAME = 'approved_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_stock_vouchers` ADD COLUMN `approved_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_stock_vouchers.approved_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_vouchers') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_vouchers' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_vouchers' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_stock_vouchers` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_stock_vouchers.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_vouchers') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_vouchers' AND COLUMN_NAME = 'posted_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_stock_vouchers' AND COLUMN_NAME = 'posted_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_stock_vouchers` ADD COLUMN `posted_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_stock_vouchers.posted_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_transfers') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_transfers' AND COLUMN_NAME = 'approved_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_transfers' AND COLUMN_NAME = 'approved_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_transfers` ADD COLUMN `approved_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_transfers.approved_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_transfers') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_transfers' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_transfers' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_transfers` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_transfers.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_transfers') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_transfers' AND COLUMN_NAME = 'dispatched_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_transfers' AND COLUMN_NAME = 'dispatched_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_transfers` ADD COLUMN `dispatched_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_transfers.dispatched_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_transfers') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_transfers' AND COLUMN_NAME = 'received_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_transfers' AND COLUMN_NAME = 'received_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_transfers` ADD COLUMN `received_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_transfers.received_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_units') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_units' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_units' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_units` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_units.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_units') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_units' AND COLUMN_NAME = 'updated_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_units' AND COLUMN_NAME = 'updated_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_units` ADD COLUMN `updated_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_units.updated_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouse_locations') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouse_locations' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouse_locations' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_warehouse_locations` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_warehouse_locations.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouse_locations') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouse_locations' AND COLUMN_NAME = 'updated_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouse_locations' AND COLUMN_NAME = 'updated_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_warehouse_locations` ADD COLUMN `updated_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_warehouse_locations.updated_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouses') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouses' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouses' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_warehouses` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_warehouses.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouses') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouses' AND COLUMN_NAME = 'manager_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouses' AND COLUMN_NAME = 'manager_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_warehouses` ADD COLUMN `manager_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_warehouses.manager_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @inventory_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouses') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouses' AND COLUMN_NAME = 'updated_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_warehouses' AND COLUMN_NAME = 'updated_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_warehouses` ADD COLUMN `updated_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip inventory_db.inventory_warehouses.updated_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;

-- tracking_db
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @tracking_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_daily_summaries') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_daily_summaries' AND COLUMN_NAME = 'grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_daily_summaries' AND COLUMN_NAME = 'factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @tracking_db, '`.`tracking_daily_summaries` ADD COLUMN `grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip tracking_db.tracking_daily_summaries.grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @tracking_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_heartbeats') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_heartbeats' AND COLUMN_NAME = 'grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_heartbeats' AND COLUMN_NAME = 'factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @tracking_db, '`.`tracking_heartbeats` ADD COLUMN `grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip tracking_db.tracking_heartbeats.grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @tracking_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_location_points') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_location_points' AND COLUMN_NAME = 'grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_location_points' AND COLUMN_NAME = 'factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @tracking_db, '`.`tracking_location_points` ADD COLUMN `grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip tracking_db.tracking_location_points.grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @tracking_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_proofs') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_proofs' AND COLUMN_NAME = 'grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_proofs' AND COLUMN_NAME = 'factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @tracking_db, '`.`tracking_proofs` ADD COLUMN `grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip tracking_db.tracking_proofs.grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @tracking_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_sessions') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_sessions' AND COLUMN_NAME = 'grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_sessions' AND COLUMN_NAME = 'factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @tracking_db, '`.`tracking_sessions` ADD COLUMN `grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip tracking_db.tracking_sessions.grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @tracking_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_subjects') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_subjects' AND COLUMN_NAME = 'grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_subjects' AND COLUMN_NAME = 'factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @tracking_db, '`.`tracking_subjects` ADD COLUMN `grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip tracking_db.tracking_subjects.grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @tracking_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_sync_queue_logs') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_sync_queue_logs' AND COLUMN_NAME = 'grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_sync_queue_logs' AND COLUMN_NAME = 'factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @tracking_db, '`.`tracking_sync_queue_logs` ADD COLUMN `grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip tracking_db.tracking_sync_queue_logs.grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @tracking_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_geofences') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_geofences' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_geofences' AND COLUMN_NAME = 'created_by_user_id') = 1,
    CONCAT('ALTER TABLE `', @tracking_db, '`.`tracking_geofences` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip tracking_db.tracking_geofences.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;

-- messaging_db
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @messaging_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_messages') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_messages' AND COLUMN_NAME = 'sender_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_messages' AND COLUMN_NAME = 'sender_factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @messaging_db, '`.`msg_messages` ADD COLUMN `sender_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip messaging_db.msg_messages.sender_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @messaging_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_messages') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_messages' AND COLUMN_NAME = 'deleted_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_messages' AND COLUMN_NAME = 'deleted_by_factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @messaging_db, '`.`msg_messages` ADD COLUMN `deleted_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip messaging_db.msg_messages.deleted_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @messaging_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_message_attachments') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_message_attachments' AND COLUMN_NAME = 'uploaded_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_message_attachments' AND COLUMN_NAME = 'uploaded_by_factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @messaging_db, '`.`msg_message_attachments` ADD COLUMN `uploaded_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip messaging_db.msg_message_attachments.uploaded_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @messaging_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_message_reactions') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_message_reactions' AND COLUMN_NAME = 'grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_message_reactions' AND COLUMN_NAME = 'factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @messaging_db, '`.`msg_message_reactions` ADD COLUMN `grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip messaging_db.msg_message_reactions.grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @messaging_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_conversations') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_conversations' AND COLUMN_NAME = 'created_by_grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_conversations' AND COLUMN_NAME = 'created_by_factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @messaging_db, '`.`msg_conversations` ADD COLUMN `created_by_grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip messaging_db.msg_conversations.created_by_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @messaging_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_conversation_members') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_conversation_members' AND COLUMN_NAME = 'grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_conversation_members' AND COLUMN_NAME = 'factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @messaging_db, '`.`msg_conversation_members` ADD COLUMN `grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip messaging_db.msg_conversation_members.grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = @messaging_db) = 1
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_directory_profiles') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_directory_profiles' AND COLUMN_NAME = 'grid_id') = 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_directory_profiles' AND COLUMN_NAME = 'factor_user_id') = 1,
    CONCAT('ALTER TABLE `', @messaging_db, '`.`msg_directory_profiles` ADD COLUMN `grid_id` varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL'),
    'SELECT ''skip messaging_db.msg_directory_profiles.grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;

-- Non-unique companion indexes. Multiple rows may share one GRID ID.
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_users' AND COLUMN_NAME = 'grid_id') = 1
    AND (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = @hrms_db AND TABLE_NAME = 'hrms_users' AND INDEX_NAME = 'idx_hrms_users_grid_id') = 0,
    CONCAT('ALTER TABLE `', @hrms_db, '`.`hrms_users` ADD INDEX `idx_hrms_users_grid_id` (`grid_id`)'),
    'SELECT ''skip index hrms_db.hrms_users.idx_hrms_users_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_employees' AND COLUMN_NAME = 'grid_id') = 1
    AND (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = @inventory_db AND TABLE_NAME = 'inventory_employees' AND INDEX_NAME = 'idx_inventory_employees_grid_id') = 0,
    CONCAT('ALTER TABLE `', @inventory_db, '`.`inventory_employees` ADD INDEX `idx_inventory_employees_grid_id` (`grid_id`)'),
    'SELECT ''skip index inventory_db.inventory_employees.idx_inventory_employees_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_subjects' AND COLUMN_NAME = 'grid_id') = 1
    AND (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = @tracking_db AND TABLE_NAME = 'tracking_subjects' AND INDEX_NAME = 'idx_tracking_subjects_grid_id') = 0,
    CONCAT('ALTER TABLE `', @tracking_db, '`.`tracking_subjects` ADD INDEX `idx_tracking_subjects_grid_id` (`grid_id`)'),
    'SELECT ''skip index tracking_db.tracking_subjects.idx_tracking_subjects_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;
SET @grid_sql = (
  SELECT IF(
    @grid_abort = ''
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_directory_profiles' AND COLUMN_NAME = 'grid_id') = 1
    AND (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = @messaging_db AND TABLE_NAME = 'msg_directory_profiles' AND INDEX_NAME = 'idx_msg_directory_profiles_grid_id') = 0,
    CONCAT('ALTER TABLE `', @messaging_db, '`.`msg_directory_profiles` ADD INDEX `idx_msg_directory_profiles_grid_id` (`grid_id`)'),
    'SELECT ''skip index messaging_db.msg_directory_profiles.idx_msg_directory_profiles_grid_id'' AS grid_migration_note'
  )
);
PREPARE grid_stmt FROM @grid_sql;
EXECUTE grid_stmt;
DEALLOCATE PREPARE grid_stmt;

SELECT TABLE_SCHEMA, TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLLATION_NAME
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA IN (@hrms_db, @inventory_db, @tracking_db, @messaging_db)
  AND (COLUMN_NAME = 'grid_id' OR COLUMN_NAME LIKE '%\_grid\_id')
ORDER BY TABLE_SCHEMA, TABLE_NAME, COLUMN_NAME;
SELECT 'factor database was not modified' AS grid_migration_note;
SELECT 'attendance_db was not modified' AS grid_migration_note;
SELECT 'GRID module migration finished. Population is performed by the application sync, not by this file.' AS grid_migration_note, NOW() AS finished_at;
