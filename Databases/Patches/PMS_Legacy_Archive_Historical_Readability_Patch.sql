-- PMS Prompt 2 follow-up — legacy archive historical readability
-- Target: project_management_db
-- Safe / idempotent: only clears soft-delete on rows that match the old archive pattern.
--
-- Background:
--   Prompt 2 changed archiveProject to set status='archived' without deleted_at.
--   The prior implementation required status IN (completed,cancelled) then set deleted_at,
--   which hid historical detail from normal readers.
--   In PMS application code, archiveProject was the only writer of pm_projects.deleted_at.
--
-- Preconditions:
--   1. Review candidates first:
--        SELECT id, brand_id, project_code, title, status, deleted_at
--        FROM pm_projects
--        WHERE deleted_at IS NOT NULL;
--   2. Confirm no non-archive soft-delete process exists in your environment.
--
-- Local AMPPS inspection (2026-09-07): 0 matching rows — applying this patch is a no-op locally.
-- Production / other environments may still have legacy soft-deleted archives.
--
-- Rollback / recovery:
--   If a row was incorrectly restored, re-hide with:
--     UPDATE pm_projects
--     SET deleted_at = <prior_deleted_at>, status = <prior_status>
--     WHERE id = ?;
--   Capture prior values from a backup before running on production.

USE `project_management_db`;

UPDATE `pm_projects` p
SET
    p.`status` = 'archived',
    p.`deleted_at` = NULL,
    p.`updated_at` = NOW()
WHERE p.`deleted_at` IS NOT NULL
  AND LOWER(TRIM(COALESCE(p.`status`, ''))) IN ('completed', 'cancelled', 'archived');
