-- Read-only precheck. Run against the target MySQL instance before 02-apply.sql.
SELECT DATABASE() AS connected_schema;
SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES
 WHERE TABLE_SCHEMA = 'hrms_db'
   AND TABLE_NAME IN ('hrms_users','hrms_employee_invitations','hrms_employee_import_batches');
SELECT COUNT(*) AS employees, SUM(can_login = 1 AND factor_user_id IS NULL) AS login_without_factor
 FROM hrms_db.hrms_users WHERE user_type = 'employee';
