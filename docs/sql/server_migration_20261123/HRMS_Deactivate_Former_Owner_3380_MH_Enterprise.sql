-- =============================================================================
-- Deactivate former MH Enterprise Owner (ops@mhenterprise.co)
-- Target: production hrms_db (run manually after backup)
--
-- Deactivates ONLY:
--   hrms_users.id = 3380
--   brand_id = BR26T46A378J
--   factor_user_id = 766
--   external_email = ops@mhenterprise.co
--   user_type = system
--
-- Does NOT touch:
--   Employee 3396 (Chaya R) — same work_email, different id/user_type
--   Candidate Owner 3395 (yash@mhenterprise.co / factor 794)
--   Factor / Control Center databases
--   Physical DELETE (preserves audit / settings / headcount FK attribution)
-- =============================================================================

USE `hrms_db`;

-- Preflight: confirm the three related rows before change
SELECT
    id,
    brand_id,
    factor_user_id,
    external_email,
    work_email,
    user_type,
    status,
    can_login,
    display_name
FROM hrms_users
WHERE brand_id = 'BR26T46A378J'
  AND id IN (3380, 3395, 3396)
ORDER BY id;

UPDATE hrms_users
SET
    status = 'inactive',
    can_login = 0,
    updated_at = NOW()
WHERE id = 3380
  AND brand_id = 'BR26T46A378J'
  AND factor_user_id = 766
  AND external_email = 'ops@mhenterprise.co'
  AND user_type = 'system';

SELECT ROW_COUNT() AS rows_updated_expect_1;

-- Verify: 3380 inactive; 3395 unchanged; 3396 employee unchanged
SELECT
    id,
    brand_id,
    factor_user_id,
    external_email,
    work_email,
    user_type,
    status,
    can_login,
    display_name
FROM hrms_users
WHERE brand_id = 'BR26T46A378J'
  AND id IN (3380, 3395, 3396)
ORDER BY id;

-- Safety: no other active system row should share ops@ on this brand
SELECT id, user_type, status, factor_user_id, external_email, work_email
FROM hrms_users
WHERE brand_id = 'BR26T46A378J'
  AND (
        external_email = 'ops@mhenterprise.co'
     OR work_email = 'ops@mhenterprise.co'
  )
ORDER BY id;
