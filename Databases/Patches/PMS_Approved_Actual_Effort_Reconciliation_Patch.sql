-- =====================================================================
-- PMS Approved Actual Effort Reconciliation Patch (Prompt 4 — Planning,
-- Timesheets & Reports)
--
-- Database : project_management_db
-- Table    : pm_work_items  (column: logged_minutes)
-- Purpose  : Bring the denormalized "actual effort" column in line with the
--            approved-only rule introduced in Prompt 4.
--
-- WHY THIS IS REQUIRED
--   pm_work_items.logged_minutes is the value shown as "Logged" / "Remaining"
--   on the work-item Time tab and is the intended actual-effort source for the
--   planned-vs-actual comparison. Before Prompt 4 it was recomputed by
--   ProjectManagementModel::refreshWorkItemLoggedMinutes() with the predicate
--   `status <> 'rejected'`, so unreviewed DRAFT and unapproved SUBMITTED time
--   counted as actual effort. Prompt 4 changed that predicate to
--   `status = 'approved'`.
--
--   The application only recomputes a work item's total when one of ITS OWN
--   timesheet rows is written, so rows that are never touched again keep the
--   old, inflated value indefinitely. Seed/demo data can also carry a
--   logged_minutes value with no timesheet rows behind it at all. This patch
--   performs the one-off backfill.
--
-- SCOPE     : One UPDATE against one column. No schema change. No row is
--             inserted or deleted. pm_timesheets is not modified.
-- ROLLBACK  : There is no automatic rollback: the previous values were derived,
--             not authored. Take the STEP 0 snapshot before applying, and
--             restore from it with the statement in STEP 5 if required.
-- COMPAT    : MySQL 5.7+ / MariaDB 10.2+. Safe to re-run: the statement is
--             idempotent because it recomputes from pm_timesheets each time.
-- =====================================================================

-- ---------------------------------------------------------------------
-- STEP 0 — SNAPSHOT (run first; this is the rollback source)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS pm_work_items_logged_minutes_backup_p4;

CREATE TABLE pm_work_items_logged_minutes_backup_p4 AS
SELECT id, brand_id, logged_minutes, NOW() AS captured_at
FROM pm_work_items;

-- ---------------------------------------------------------------------
-- STEP 1 — PREFLIGHT (informational)
--
-- Lists every work item whose stored actual effort disagrees with the sum of
-- its APPROVED timesheet minutes. Review this before applying STEP 3; a large
-- `stored_minutes` with `approved_minutes = 0` normally means the time was
-- logged but never approved, or the row is seed data.
-- ---------------------------------------------------------------------
SELECT w.id,
       w.brand_id,
       w.project_id,
       w.item_code,
       w.title,
       w.logged_minutes AS stored_minutes,
       COALESCE(a.approved_minutes, 0) AS approved_minutes,
       w.logged_minutes - COALESCE(a.approved_minutes, 0) AS drift_minutes
FROM pm_work_items w
LEFT JOIN (
    SELECT work_item_id, brand_id, SUM(minutes) AS approved_minutes
    FROM pm_timesheets
    WHERE work_item_id IS NOT NULL
      AND LOWER(TRIM(COALESCE(status, ''))) = 'approved'
    GROUP BY work_item_id, brand_id
) a ON a.work_item_id = w.id AND a.brand_id = w.brand_id
WHERE w.logged_minutes <> COALESCE(a.approved_minutes, 0)
ORDER BY ABS(w.logged_minutes - COALESCE(a.approved_minutes, 0)) DESC;

-- ---------------------------------------------------------------------
-- STEP 2 — PREFLIGHT (informational; unapproved time that will disappear
--          from actual effort)
--
-- Rows here are real logged time that is NOT approved. After STEP 3 they no
-- longer contribute to actual effort or to planned-vs-actual variance. They
-- remain fully visible in the Timesheets register under their own status and
-- are unaffected by this patch. Approving them restores their contribution.
-- ---------------------------------------------------------------------
SELECT LOWER(TRIM(COALESCE(status, ''))) AS timesheet_status,
       COUNT(*) AS entry_count,
       SUM(minutes) AS minutes,
       ROUND(SUM(minutes) / 60, 2) AS hours
FROM pm_timesheets
WHERE LOWER(TRIM(COALESCE(status, ''))) <> 'approved'
GROUP BY LOWER(TRIM(COALESCE(status, '')))
ORDER BY minutes DESC;

-- ---------------------------------------------------------------------
-- STEP 3 — APPLY
--
-- Recomputes logged_minutes from APPROVED timesheet rows only. Work items with
-- no approved time are reset to 0, which is the correct actual effort for them.
-- Matching is on (work_item_id, brand_id) so brand isolation is preserved.
-- ---------------------------------------------------------------------
UPDATE pm_work_items w
LEFT JOIN (
    SELECT work_item_id, brand_id, SUM(minutes) AS approved_minutes
    FROM pm_timesheets
    WHERE work_item_id IS NOT NULL
      AND LOWER(TRIM(COALESCE(status, ''))) = 'approved'
    GROUP BY work_item_id, brand_id
) a ON a.work_item_id = w.id AND a.brand_id = w.brand_id
SET w.logged_minutes = GREATEST(0, COALESCE(a.approved_minutes, 0))
WHERE w.logged_minutes <> COALESCE(a.approved_minutes, 0);

-- ---------------------------------------------------------------------
-- STEP 4 — VERIFY (must return ZERO rows)
-- ---------------------------------------------------------------------
SELECT w.id, w.brand_id, w.logged_minutes, COALESCE(a.approved_minutes, 0) AS approved_minutes
FROM pm_work_items w
LEFT JOIN (
    SELECT work_item_id, brand_id, SUM(minutes) AS approved_minutes
    FROM pm_timesheets
    WHERE work_item_id IS NOT NULL
      AND LOWER(TRIM(COALESCE(status, ''))) = 'approved'
    GROUP BY work_item_id, brand_id
) a ON a.work_item_id = w.id AND a.brand_id = w.brand_id
WHERE w.logged_minutes <> COALESCE(a.approved_minutes, 0);

-- ---------------------------------------------------------------------
-- STEP 5 — ROLLBACK (only if the backfill must be undone)
--
-- UPDATE pm_work_items w
--   JOIN pm_work_items_logged_minutes_backup_p4 b
--     ON b.id = w.id AND b.brand_id = w.brand_id
--    SET w.logged_minutes = b.logged_minutes;
--
-- Once the result is accepted, drop the snapshot:
--   DROP TABLE pm_work_items_logged_minutes_backup_p4;
-- ---------------------------------------------------------------------
