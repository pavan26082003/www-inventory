-- Select the SERVER HRMS database in phpMyAdmin/your database manager first.
-- Read-only: version/settings and metadata only. No employee records, writes,
-- migrations, schema changes, or credentials. Return all three result sets.

SELECT DATABASE() AS selected_database,
       VERSION() AS server_version,
       @@SESSION.sql_mode AS session_sql_mode,
       @@GLOBAL.sql_mode AS global_sql_mode,
       @@SESSION.character_set_connection AS connection_charset,
       @@SESSION.collation_connection AS connection_collation;

SELECT TABLE_NAME, TABLE_TYPE, ENGINE, TABLE_COLLATION
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
    'hrms_users', 'hrms_branches', 'hrms_departments', 'hrms_designations',
    'hrms_user_roles', 'hrms_roles', 'hrms_user_settings',
    'hrms_employee_position_assignments', 'hrms_positions',
    'hrms_position_seats', 'hrms_org_units', 'hrms_position_bootstrap_reviews'
  )
ORDER BY TABLE_NAME;

SELECT TABLE_NAME, ORDINAL_POSITION, COLUMN_NAME, COLUMN_TYPE,
       IS_NULLABLE, COLUMN_KEY, CHARACTER_SET_NAME, COLLATION_NAME
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
    'hrms_users', 'hrms_branches', 'hrms_departments', 'hrms_designations',
    'hrms_user_roles', 'hrms_roles', 'hrms_user_settings',
    'hrms_employee_position_assignments', 'hrms_positions',
    'hrms_position_seats', 'hrms_org_units', 'hrms_position_bootstrap_reviews'
  )
ORDER BY TABLE_NAME, ORDINAL_POSITION;
