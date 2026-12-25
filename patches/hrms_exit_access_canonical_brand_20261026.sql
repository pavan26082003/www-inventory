-- Targeted HRMS-owned schema correction. MySQL 5.7 compatible.
-- Existing numeric historical values remain as strings and are NOT treated as
-- current Factor company IDs; old actions need case-by-case reconciliation.
ALTER TABLE hrms_exit_access_actions
  MODIFY erp_brand_id VARCHAR(80) NOT NULL;
