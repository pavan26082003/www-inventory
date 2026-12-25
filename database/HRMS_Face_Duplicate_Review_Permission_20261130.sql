-- Adds the duplicate-review permission only.
-- It does not grant the permission to any role.
-- Enrollment permission does not include this authority.
-- MySQL 5.7 and MySQL 8.

INSERT INTO hrms_permissions
    (permission_key, permission_name, module_key, description, status, created_at)
SELECT
    'attendance.face.duplicate_review',
    'Review Duplicate Face Enrollments',
    'attendance',
    'Review a suspected duplicate face enrollment. This permission does not enroll a face or approve a conflicting template.',
    'active',
    NOW()
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM hrms_permissions WHERE permission_key = 'attendance.face.duplicate_review'
);
