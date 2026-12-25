-- =============================================================================
-- NON-PRODUCTION QA ONLY. Do not run on a live company database.
-- Appraisal cycle readiness for brand 1. Default is OFF.
--
-- Does NOT create employees.
-- Does NOT insert reviewer ratings, source scores, or assignments.
-- Does NOT change finalized appraisal snapshots.
-- Reviewer scores must come from the real Peer -> HOD -> Manager -> HR flow.
--
-- Existing facts this script relies on (brand 1, inspected 2026-09-26):
--   Subject 92 Hari kumar, Production dept 67, completed KRA 39,
--   one verified KPI, daily attendance already present.
--   Reporting manager / department head today is user 3 Harish Kumar.
--   Production only has users 3, 4 and 92, so eligible peers are below 3.
--   HR verifiers already exist (users 41 and 90). No HR row is inserted.
--
-- When enabled, this only moves two existing active employees into
-- Production so subject 92 has three eligible peers. Harish stays excluded
-- as both reporting manager and department head. Those two roles are the
-- same person until a position hierarchy is assigned.
--
-- Enable explicitly, then SOURCE this file:
--   SET @QA_APPRAISAL_ENABLE := 1;
-- =============================================================================

SET NAMES utf8mb4;
SET @QA_APPRAISAL_ENABLE := IFNULL(@QA_APPRAISAL_ENABLE, 0);

-- Remember prior departments: 8 = Warehouse 68, 9 = Engineering 66.
UPDATE hrms_users
SET department_id = 67
WHERE @QA_APPRAISAL_ENABLE = 1
  AND brand_id = 1
  AND id IN (8, 9)
  AND status = 'active'
  AND department_id IN (66, 68);

-- Rollback, only if you enabled the update above:
-- UPDATE hrms_users SET department_id = 68 WHERE brand_id = 1 AND id = 8;
-- UPDATE hrms_users SET department_id = 66 WHERE brand_id = 1 AND id = 9;
