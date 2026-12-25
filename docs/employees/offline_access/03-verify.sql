SELECT TABLE_NAME, ENGINE FROM INFORMATION_SCHEMA.TABLES
 WHERE TABLE_SCHEMA = 'hrms_db'
   AND TABLE_NAME IN ('hrms_employee_invitations','hrms_employee_import_batches');
SELECT COUNT(*) AS invitation_rows FROM hrms_db.hrms_employee_invitations;
SELECT COUNT(*) AS import_batch_rows FROM hrms_db.hrms_employee_import_batches;
SELECT COUNT(*) AS employees, SUM(can_login = 1 AND factor_user_id IS NULL) AS login_without_factor
 FROM hrms_db.hrms_users WHERE user_type = 'employee';
