-- Local development only. Do not run against production.
-- erp_users.id remains the Factor user id. This script removes the duplicate
-- external_user_id column and the unused ERP department/designation masters.
-- Request Center keeps an optional text snapshot in erp_requests.department_label.
-- MySQL 5.7 compatible. Restore the pre-change dump to roll back.

ALTER TABLE erp_requests
  ADD COLUMN department_label VARCHAR(160) NULL AFTER department_id;

UPDATE erp_requests r
LEFT JOIN erp_departments d ON d.id = r.department_id
SET r.department_label = LEFT(d.department_name, 160)
WHERE r.department_id IS NOT NULL
  AND (r.department_label IS NULL OR r.department_label = '');

ALTER TABLE erp_requests
  DROP INDEX idx_erp_requests_dept,
  DROP COLUMN department_id;

ALTER TABLE erp_user_brand_access
  DROP COLUMN department_id,
  DROP COLUMN designation_id;

DROP TABLE erp_designations;
DROP TABLE erp_departments;

ALTER TABLE erp_users
  DROP INDEX uk_erp_users_external,
  DROP COLUMN external_user_id;
