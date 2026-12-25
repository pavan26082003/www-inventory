-- HRMS: default HR operational grants (Attendance Settings + employee access)
-- Target: hrms_db only. Idempotent. No brand hardcoding.
USE `hrms_db`;

SELECT DATABASE() AS target_database;

INSERT INTO hrms_role_permissions (role_id, permission_id, created_at)
SELECT r.id, p.id, NOW()
FROM hrms_roles r
INNER JOIN hrms_permissions p
  ON p.permission_key IN (
    'organization_rules.view',
    'organization_rules.manage',
    'attendance.settings.manage',
    'users.view',
    'users.update',
    'users.edit',
    'users.create'
  )
 AND p.status = 'active'
WHERE r.role_key IN ('hr', 'hr_admin', 'human_resources', 'hr_manager')
  AND r.status = 'active'
  AND NOT EXISTS (
      SELECT 1
      FROM hrms_role_permissions rp
      WHERE rp.role_id = r.id
        AND rp.permission_id = p.id
  );

SELECT r.role_key, p.permission_key
FROM hrms_roles r
JOIN hrms_role_permissions rp ON rp.role_id = r.id
JOIN hrms_permissions p ON p.id = rp.permission_id
WHERE r.role_key IN ('hr', 'hr_admin', 'human_resources', 'hr_manager')
  AND p.permission_key IN (
    'organization_rules.view',
    'organization_rules.manage',
    'attendance.settings.manage',
    'users.view',
    'users.update',
    'users.edit',
    'users.create'
  )
ORDER BY r.role_key, p.permission_key;
