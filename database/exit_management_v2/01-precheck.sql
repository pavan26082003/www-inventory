-- Exit Management v2 precheck. Read-only.
USE `hrms_db`;

SELECT DATABASE() database_name, VERSION() mysql_version, NOW() checked_at;

SELECT required_table,
       CASE WHEN t.TABLE_NAME IS NULL THEN 'MISSING' ELSE 'PRESENT' END table_status
FROM (
    SELECT 'hrms_users' required_table UNION ALL
    SELECT 'hrms_exit_records' UNION ALL
    SELECT 'hrms_exit_checklist_items' UNION ALL
    SELECT 'hrms_exit_checklist_requirements' UNION ALL
    SELECT 'hrms_exit_case_reviews' UNION ALL
    SELECT 'hrms_exit_notice_details' UNION ALL
    SELECT 'hrms_exit_case_events' UNION ALL
    SELECT 'hrms_employee_position_assignments' UNION ALL
    SELECT 'hrms_positions' UNION ALL
    SELECT 'hrms_position_seats' UNION ALL
    SELECT 'hrms_permissions'
) required
LEFT JOIN information_schema.TABLES t
  ON t.TABLE_SCHEMA = DATABASE() AND t.TABLE_NAME = required.required_table
ORDER BY required.required_table;

SELECT 'exit_rows' invariant_key, COUNT(*) invariant_value FROM `hrms_exit_records`
UNION ALL SELECT 'exit_task_rows', COUNT(*) FROM `hrms_exit_checklist_items`
UNION ALL SELECT 'cross_brand_employee_links', COUNT(*)
FROM `hrms_exit_records` e
LEFT JOIN `hrms_users` u ON u.id = e.user_id AND u.brand_id = e.brand_id
WHERE u.id IS NULL
UNION ALL SELECT 'orphan_exit_checklist_rows', COUNT(*)
FROM `hrms_exit_checklist_items` i
LEFT JOIN `hrms_exit_records` e ON e.id = i.exit_record_id AND e.brand_id = i.brand_id
WHERE e.id IS NULL;

SELECT brand_id, user_id, COUNT(*) active_cases
FROM `hrms_exit_records`
WHERE status NOT IN ('completed','rejected','cancelled','withdrawn','reversed')
GROUP BY brand_id, user_id
HAVING COUNT(*) > 1;

SELECT id, brand_id, user_id, exit_type, status, requested_last_working_date,
       approved_last_working_date, created_at, updated_at
FROM `hrms_exit_records`
ORDER BY brand_id, id;

SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, COLUMN_KEY
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('hrms_exit_records','hrms_exit_checklist_items','hrms_exit_case_events','hrms_users')
ORDER BY TABLE_NAME, ORDINAL_POSITION;

