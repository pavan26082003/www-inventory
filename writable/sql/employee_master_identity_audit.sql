-- Employee Master identity audit (MySQL 5.7+, non-destructive, schema-qualified)
-- Run manually; do not apply as destructive migration.

-- Counts
SELECT 'hrms_users_count' AS metric, COUNT(*) AS c FROM hrms_db.hrms_users
UNION ALL SELECT 'with_external', COUNT(*) FROM hrms_db.hrms_users WHERE external_user_id IS NOT NULL AND external_user_id > 0
UNION ALL SELECT 'with_factor', COUNT(*) FROM hrms_db.hrms_users WHERE factor_user_id IS NOT NULL AND factor_user_id > 0
UNION ALL SELECT 'same_external_factor', COUNT(*) FROM hrms_db.hrms_users
  WHERE factor_user_id IS NOT NULL AND external_user_id IS NOT NULL AND factor_user_id = external_user_id
UNION ALL SELECT 'diff_external_factor', COUNT(*) FROM hrms_db.hrms_users
  WHERE factor_user_id IS NOT NULL AND external_user_id IS NOT NULL
    AND factor_user_id <> external_user_id AND external_user_id > 0 AND factor_user_id > 0;

-- Duplicate brand + ERP link (do NOT add UNIQUE until c = 0 and orphans resolved)
SELECT brand_id, external_user_id, COUNT(*) AS c, GROUP_CONCAT(id ORDER BY id) AS employee_ids
FROM hrms_db.hrms_users
WHERE external_user_id IS NOT NULL AND external_user_id > 0
GROUP BY brand_id, external_user_id
HAVING COUNT(*) > 1;

-- Drift vs ERP identity (name/email)
SELECT
  CASE
    WHEN e.id IS NULL THEN 'ORPHAN_ERP_LINK'
    WHEN LOWER(TRIM(IFNULL(COALESCE(u.external_email, u.work_email), ''))) = LOWER(TRIM(IFNULL(e.email, '')))
     AND LOWER(TRIM(IFNULL(u.first_name, ''))) = LOWER(TRIM(IFNULL(e.first_name, ''))) THEN 'MATCH'
    WHEN IFNULL(COALESCE(u.external_email, u.work_email), '') = '' AND IFNULL(u.first_name, '') = '' THEN 'ERP_VALUE_ONLY'
    WHEN IFNULL(e.email, '') = '' THEN 'HRMS_VALUE_ONLY'
    ELSE 'CONFLICT'
  END AS drift,
  COUNT(*) AS c
FROM hrms_db.hrms_users u
LEFT JOIN erp_db.erp_users e ON e.id = u.external_user_id
GROUP BY drift;
