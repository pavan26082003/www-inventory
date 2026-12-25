-- Local development only. Do not run against production.
-- hrms_users.id stays the employee record id.
-- factor_user_id is the only Factor user association.
-- Where factor_user_id is empty and external_user_id is present, copy it first.
-- Existing non-zero factor_user_id values are kept even if the old column differs.
-- MySQL 5.7 compatible. Restore the pre-change dump to roll back.

UPDATE hrms_users
SET factor_user_id = external_user_id
WHERE (factor_user_id IS NULL OR factor_user_id = 0)
  AND external_user_id IS NOT NULL
  AND external_user_id > 0;

ALTER TABLE hrms_users
  DROP INDEX idx_hrms_users_external_user,
  DROP INDEX idx_hrms_users_external_user_id,
  DROP INDEX uq_hrms_users_brand_external_user,
  DROP COLUMN external_user_id;
