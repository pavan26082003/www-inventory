-- Exit Management v2 verification. Read-only.
USE `hrms_db`;

SELECT DATABASE() database_name, VERSION() mysql_version, NOW() verified_at;

SELECT required_table,
       CASE WHEN t.TABLE_NAME IS NULL THEN 'FAIL' ELSE 'PASS' END result
FROM (
    SELECT 'hrms_exit_case_participants' required_table UNION ALL
    SELECT 'hrms_exit_case_approvals' UNION ALL
    SELECT 'hrms_exit_workstreams' UNION ALL
    SELECT 'hrms_exit_tasks' UNION ALL
    SELECT 'hrms_exit_task_dependencies' UNION ALL
    SELECT 'hrms_exit_task_evidence' UNION ALL
    SELECT 'hrms_exit_task_waivers' UNION ALL
    SELECT 'hrms_exit_knowledge_transfer_plans' UNION ALL
    SELECT 'hrms_exit_knowledge_transfer_items' UNION ALL
    SELECT 'hrms_exit_interviews' UNION ALL
    SELECT 'hrms_exit_integration_links' UNION ALL
    SELECT 'hrms_exit_access_actions' UNION ALL
    SELECT 'hrms_exit_documents' UNION ALL
    SELECT 'hrms_exit_acknowledgements' UNION ALL
    SELECT 'hrms_exit_replacement_links' UNION ALL
    SELECT 'hrms_exit_notification_deliveries'
) required
LEFT JOIN information_schema.TABLES t
  ON t.TABLE_SCHEMA=DATABASE() AND t.TABLE_NAME=required.required_table
ORDER BY required.required_table;

SELECT required_column,
       CASE WHEN c.COLUMN_NAME IS NULL THEN 'FAIL' ELSE 'PASS' END result
FROM (
    SELECT 'case_number' required_column UNION ALL SELECT 'case_owner_user_id' UNION ALL
    SELECT 'current_stage' UNION ALL SELECT 'confidentiality' UNION ALL SELECT 'priority' UNION ALL
    SELECT 'source_module' UNION ALL SELECT 'source_reference' UNION ALL SELECT 'current_blocker' UNION ALL
    SELECT 'next_action' UNION ALL SELECT 'access_cutoff_at' UNION ALL SELECT 'immediate_exit_authorized' UNION ALL
    SELECT 'separation_outcome' UNION ALL SELECT 'version_no' UNION ALL SELECT 'withdrawal_requested_at' UNION ALL
    SELECT 'reversal_of_exit_record_id'
) required
LEFT JOIN information_schema.COLUMNS c
  ON c.TABLE_SCHEMA=DATABASE() AND c.TABLE_NAME='hrms_exit_records' AND c.COLUMN_NAME=required.required_column
ORDER BY required.required_column;

SELECT 'cases_without_case_number' check_key, COUNT(*) failures FROM `hrms_exit_records` WHERE case_number IS NULL OR case_number=''
UNION ALL SELECT 'duplicate_case_numbers', COUNT(*) FROM (
    SELECT brand_id,case_number FROM `hrms_exit_records` GROUP BY brand_id,case_number HAVING COUNT(*)>1
) d
UNION ALL SELECT 'legacy_tasks_not_migrated', COUNT(*)
FROM `hrms_exit_checklist_items` i
LEFT JOIN `hrms_exit_tasks` t ON t.legacy_checklist_item_id=i.id
WHERE t.id IS NULL
UNION ALL SELECT 'cross_brand_exit_tasks', COUNT(*)
FROM `hrms_exit_tasks` t
LEFT JOIN `hrms_exit_records` e ON e.id=t.exit_record_id AND e.brand_id=t.brand_id
WHERE e.id IS NULL;

SELECT permission_key,status FROM `hrms_permissions`
WHERE permission_key LIKE 'exit.%' ORDER BY permission_key;

SELECT status,current_stage,COUNT(*) total
FROM `hrms_exit_records`
GROUP BY status,current_stage ORDER BY status,current_stage;

