-- Local development only. Do not run against production.
-- This routine is not called by the application and still names
-- hrms_users.external_user_id, which the previous phase removed.
-- MySQL 5.7 compatible.

DROP PROCEDURE IF EXISTS hrms_apply_visible_legacy_cleanup_v2;
