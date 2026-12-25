-- =============================================================================
-- Performance / PMS V2 - ONE test setup file (additive schema + optional demo)
-- =============================================================================
-- Safe by default: demo inserts run ONLY when @PMS_TEST_ENABLE = 1 AND all
-- required IDs are non-zero.
--
-- Does NOT modify Legacy Appraisals V1.
-- Does NOT touch Payroll / Employee Master designations / automatic ESOP.
--
-- Usage (example for local AMPPS brand 1):
--   SET @PMS_TEST_ENABLE := 1;
--   SET @PMS_TEST_BRAND_ID := 1;
--   SET @PMS_TEST_ADMIN_USER_ID := 1;
--   SET @PMS_TEST_MANAGER_USER_ID := 3;
--   SET @PMS_TEST_EMPLOYEE_A_ID := 4;   -- mid-cycle (Q1/Q2 finalized, Q3 in progress)
--   SET @PMS_TEST_EMPLOYEE_B_ID := 92;  -- annual-ready (Q1-Q4 finalized)
--   SET @PMS_TEST_HOD_USER_ID := 41;
--   SET @PMS_TEST_TEAM_USER_ID := 8;
--   SET @PMS_TEST_XFUNC_USER_ID := 7;
--   SET @PMS_TEST_HR_USER_ID := 41;
--   SET @PMS_TEST_SET_DEPT_MANAGER := 1; -- optional: set employee A/B dept manager
--   SOURCE this file;
-- =============================================================================

SET NAMES utf8mb4;
SET @PMS_TEST_ENABLE := IFNULL(@PMS_TEST_ENABLE, 0);
SET @PMS_TEST_BRAND_ID := IFNULL(@PMS_TEST_BRAND_ID, 0);
SET @PMS_TEST_ADMIN_USER_ID := IFNULL(@PMS_TEST_ADMIN_USER_ID, 0);
SET @PMS_TEST_MANAGER_USER_ID := IFNULL(@PMS_TEST_MANAGER_USER_ID, 0);
SET @PMS_TEST_EMPLOYEE_A_ID := IFNULL(@PMS_TEST_EMPLOYEE_A_ID, IFNULL(@PMS_TEST_EMPLOYEE_USER_ID, 0));
SET @PMS_TEST_EMPLOYEE_B_ID := IFNULL(@PMS_TEST_EMPLOYEE_B_ID, 0);
SET @PMS_TEST_HOD_USER_ID := IFNULL(@PMS_TEST_HOD_USER_ID, 0);
SET @PMS_TEST_TEAM_USER_ID := IFNULL(@PMS_TEST_TEAM_USER_ID, 0);
SET @PMS_TEST_XFUNC_USER_ID := IFNULL(@PMS_TEST_XFUNC_USER_ID, 0);
SET @PMS_TEST_HR_USER_ID := IFNULL(@PMS_TEST_HR_USER_ID, 0);
SET @PMS_TEST_SET_DEPT_MANAGER := IFNULL(@PMS_TEST_SET_DEPT_MANAGER, 0);
SET @PMS_TEST_MARKER := 'PMSV2-TEST';
SET @PMS_NOW := NOW();

-- -----------------------------------------------------------------------------
-- A) Additive schema guards (idempotent) - safe even when demo is disabled
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `hrms_performance_quarterly_component_snapshots` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `quarterly_review_id` bigint unsigned NOT NULL,
  `framework_component_id` bigint unsigned NOT NULL,
  `component_key` varchar(120) NOT NULL,
  `component_name` varchar(180) NOT NULL,
  `weight` decimal(6,2) NOT NULL DEFAULT 0.00,
  `source_type` enum('kra_kpi','reviewer','manual','attendance','learning','mixed') NOT NULL DEFAULT 'reviewer',
  `sort_order` int NOT NULL DEFAULT 0,
  `score` decimal(6,2) DEFAULT NULL,
  `rating_scale_max` decimal(5,2) NOT NULL DEFAULT 10.00,
  `group_scores_json` text,
  `required_groups_json` text,
  `captured_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pms_qsnap_brand_review` (`brand_id`,`quarterly_review_id`),
  KEY `idx_pms_qsnap_component` (`brand_id`,`framework_component_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Snapshot columns on appraisals (idempotent via information_schema)
SET @sql := (
  SELECT IF(COUNT(*)=0,
    'ALTER TABLE hrms_performance_reviews ADD COLUMN framework_id bigint unsigned NULL AFTER performance_period_id',
    'SELECT 1')
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='hrms_performance_reviews' AND COLUMN_NAME='framework_id'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(COUNT(*)=0,
    'ALTER TABLE hrms_performance_reviews ADD COLUMN pms_score_snapshot decimal(6,2) NULL AFTER objective_achievement_snapshot',
    'SELECT 1')
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='hrms_performance_reviews' AND COLUMN_NAME='pms_score_snapshot'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(COUNT(*)=0,
    'ALTER TABLE hrms_performance_reviews ADD COLUMN rating_scale_max_snapshot decimal(5,2) NULL AFTER pms_score_snapshot',
    'SELECT 1')
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='hrms_performance_reviews' AND COLUMN_NAME='rating_scale_max_snapshot'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(COUNT(*)=0,
    'ALTER TABLE hrms_performance_reviews ADD COLUMN quarter_count_snapshot tinyint unsigned NULL AFTER rating_scale_max_snapshot',
    'SELECT 1')
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='hrms_performance_reviews' AND COLUMN_NAME='quarter_count_snapshot'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SELECT
  @PMS_TEST_ENABLE AS pms_test_enable,
  @PMS_TEST_BRAND_ID AS brand_id,
  CASE
    WHEN @PMS_TEST_ENABLE<>1 THEN 'DEMO SKIPPED: set @PMS_TEST_ENABLE := 1'
    WHEN @PMS_TEST_BRAND_ID<=0 OR @PMS_TEST_ADMIN_USER_ID<=0 OR @PMS_TEST_MANAGER_USER_ID<=0 OR @PMS_TEST_EMPLOYEE_A_ID<=0
      THEN 'DEMO SKIPPED: required IDs missing'
    ELSE 'DEMO ENABLED'
  END AS demo_status;

-- Abort demo quietly when disabled / incomplete
SET @PMS_DEMO_OK := IF(
  @PMS_TEST_ENABLE=1
  AND @PMS_TEST_BRAND_ID>0
  AND @PMS_TEST_ADMIN_USER_ID>0
  AND @PMS_TEST_MANAGER_USER_ID>0
  AND @PMS_TEST_EMPLOYEE_A_ID>0,
  1, 0
);

-- Optional: department-manager fallback so manager scope works without position hierarchy
SET @PMS_DEPT_A := (
  SELECT department_id FROM hrms_users
  WHERE brand_id=@PMS_TEST_BRAND_ID AND id=@PMS_TEST_EMPLOYEE_A_ID LIMIT 1
);
SET @PMS_DEPT_B := (
  SELECT department_id FROM hrms_users
  WHERE brand_id=@PMS_TEST_BRAND_ID AND id=@PMS_TEST_EMPLOYEE_B_ID LIMIT 1
);

UPDATE hrms_departments
SET manager_user_id = @PMS_TEST_MANAGER_USER_ID
WHERE @PMS_DEMO_OK=1
  AND @PMS_TEST_SET_DEPT_MANAGER=1
  AND id IN (@PMS_DEPT_A, @PMS_DEPT_B)
  AND brand_id=@PMS_TEST_BRAND_ID;

-- -----------------------------------------------------------------------------
-- B) Cleanup prior demo rows for this brand/marker (idempotent re-run)
-- -----------------------------------------------------------------------------
DELETE o FROM hrms_performance_outcomes o
INNER JOIN hrms_performance_reviews r ON r.id=o.review_id AND r.brand_id=o.brand_id
WHERE @PMS_DEMO_OK=1 AND o.brand_id=@PMS_TEST_BRAND_ID
  AND r.employee_id IN (@PMS_TEST_EMPLOYEE_A_ID, @PMS_TEST_EMPLOYEE_B_ID)
  AND EXISTS (
    SELECT 1 FROM hrms_performance_periods p
    WHERE p.id=r.performance_period_id AND p.brand_id=r.brand_id AND p.name LIKE CONCAT(@PMS_TEST_MARKER, '%') COLLATE utf8mb4_unicode_ci
  );

DELETE rec FROM hrms_performance_recommendations rec
INNER JOIN hrms_performance_reviews r ON r.id=rec.review_id AND r.brand_id=rec.brand_id
WHERE @PMS_DEMO_OK=1 AND rec.brand_id=@PMS_TEST_BRAND_ID
  AND r.employee_id IN (@PMS_TEST_EMPLOYEE_A_ID, @PMS_TEST_EMPLOYEE_B_ID)
  AND EXISTS (
    SELECT 1 FROM hrms_performance_periods p
    WHERE p.id=r.performance_period_id AND p.brand_id=r.brand_id AND p.name LIKE CONCAT(@PMS_TEST_MARKER, '%') COLLATE utf8mb4_unicode_ci
  );

DELETE ro FROM hrms_performance_review_objectives ro
INNER JOIN hrms_performance_reviews r ON r.id=ro.review_id AND r.brand_id=ro.brand_id
WHERE @PMS_DEMO_OK=1 AND ro.brand_id=@PMS_TEST_BRAND_ID
  AND EXISTS (
    SELECT 1 FROM hrms_performance_periods p
    WHERE p.id=r.performance_period_id AND p.brand_id=r.brand_id AND p.name LIKE CONCAT(@PMS_TEST_MARKER, '%') COLLATE utf8mb4_unicode_ci
  );

DELETE FROM hrms_performance_reviews
WHERE @PMS_DEMO_OK=1 AND brand_id=@PMS_TEST_BRAND_ID
  AND employee_id IN (@PMS_TEST_EMPLOYEE_A_ID, @PMS_TEST_EMPLOYEE_B_ID)
  AND EXISTS (
    SELECT 1 FROM hrms_performance_periods p
    WHERE p.id=hrms_performance_reviews.performance_period_id AND p.brand_id=hrms_performance_reviews.brand_id
      AND p.name LIKE CONCAT(@PMS_TEST_MARKER, '%') COLLATE utf8mb4_unicode_ci
  );

DELETE s FROM hrms_performance_quarterly_component_snapshots s
INNER JOIN hrms_performance_quarterly_reviews q ON q.id=s.quarterly_review_id AND q.brand_id=s.brand_id
INNER JOIN hrms_performance_periods p ON p.id=q.performance_period_id AND p.brand_id=q.brand_id
WHERE @PMS_DEMO_OK=1 AND s.brand_id=@PMS_TEST_BRAND_ID AND p.name LIKE CONCAT(@PMS_TEST_MARKER, '%') COLLATE utf8mb4_unicode_ci;

DELETE rt FROM hrms_performance_quarterly_ratings rt
INNER JOIN hrms_performance_quarterly_reviews q ON q.id=rt.quarterly_review_id AND q.brand_id=rt.brand_id
INNER JOIN hrms_performance_periods p ON p.id=q.performance_period_id AND p.brand_id=q.brand_id
WHERE @PMS_DEMO_OK=1 AND rt.brand_id=@PMS_TEST_BRAND_ID AND p.name LIKE CONCAT(@PMS_TEST_MARKER, '%') COLLATE utf8mb4_unicode_ci;

DELETE qr FROM hrms_performance_quarterly_reviewers qr
INNER JOIN hrms_performance_quarterly_reviews q ON q.id=qr.quarterly_review_id AND q.brand_id=qr.brand_id
INNER JOIN hrms_performance_periods p ON p.id=q.performance_period_id AND p.brand_id=q.brand_id
WHERE @PMS_DEMO_OK=1 AND qr.brand_id=@PMS_TEST_BRAND_ID AND p.name LIKE CONCAT(@PMS_TEST_MARKER, '%') COLLATE utf8mb4_unicode_ci;

DELETE q FROM hrms_performance_quarterly_reviews q
INNER JOIN hrms_performance_periods p ON p.id=q.performance_period_id AND p.brand_id=q.brand_id
WHERE @PMS_DEMO_OK=1 AND q.brand_id=@PMS_TEST_BRAND_ID AND p.name LIKE CONCAT(@PMS_TEST_MARKER, '%') COLLATE utf8mb4_unicode_ci;

DELETE e FROM hrms_performance_kpi_evidence e
INNER JOIN hrms_performance_kpis k ON k.id=e.kpi_id AND k.brand_id=e.brand_id
INNER JOIN hrms_performance_objectives o ON o.id=k.kra_id AND o.brand_id=k.brand_id
INNER JOIN hrms_performance_periods p ON p.id=o.performance_period_id AND p.brand_id=o.brand_id
WHERE @PMS_DEMO_OK=1 AND e.brand_id=@PMS_TEST_BRAND_ID AND p.name LIKE CONCAT(@PMS_TEST_MARKER, '%') COLLATE utf8mb4_unicode_ci;

DELETE v FROM hrms_performance_kpi_verifications v
INNER JOIN hrms_performance_kpis k ON k.id=v.kpi_id AND k.brand_id=v.brand_id
INNER JOIN hrms_performance_objectives o ON o.id=k.kra_id AND o.brand_id=k.brand_id
INNER JOIN hrms_performance_periods p ON p.id=o.performance_period_id AND p.brand_id=o.brand_id
WHERE @PMS_DEMO_OK=1 AND v.brand_id=@PMS_TEST_BRAND_ID AND p.name LIKE CONCAT(@PMS_TEST_MARKER, '%') COLLATE utf8mb4_unicode_ci;

DELETE u FROM hrms_performance_kpi_updates u
INNER JOIN hrms_performance_kpis k ON k.id=u.kpi_id AND k.brand_id=u.brand_id
INNER JOIN hrms_performance_objectives o ON o.id=k.kra_id AND o.brand_id=k.brand_id
INNER JOIN hrms_performance_periods p ON p.id=o.performance_period_id AND p.brand_id=o.brand_id
WHERE @PMS_DEMO_OK=1 AND u.brand_id=@PMS_TEST_BRAND_ID AND p.name LIKE CONCAT(@PMS_TEST_MARKER, '%') COLLATE utf8mb4_unicode_ci;

DELETE k FROM hrms_performance_kpis k
INNER JOIN hrms_performance_objectives o ON o.id=k.kra_id AND o.brand_id=k.brand_id
INNER JOIN hrms_performance_periods p ON p.id=o.performance_period_id AND p.brand_id=o.brand_id
WHERE @PMS_DEMO_OK=1 AND k.brand_id=@PMS_TEST_BRAND_ID AND p.name LIKE CONCAT(@PMS_TEST_MARKER, '%') COLLATE utf8mb4_unicode_ci;

DELETE o FROM hrms_performance_objectives o
INNER JOIN hrms_performance_periods p ON p.id=o.performance_period_id AND p.brand_id=o.brand_id
WHERE @PMS_DEMO_OK=1 AND o.brand_id=@PMS_TEST_BRAND_ID AND p.name LIKE CONCAT(@PMS_TEST_MARKER, '%') COLLATE utf8mb4_unicode_ci;

DELETE FROM hrms_performance_component_reviewers
WHERE @PMS_DEMO_OK=1 AND brand_id=@PMS_TEST_BRAND_ID
  AND framework_component_id IN (
    SELECT id FROM (
      SELECT c.id FROM hrms_performance_framework_components c
      INNER JOIN hrms_performance_frameworks f ON f.id=c.framework_id AND f.brand_id=c.brand_id
      WHERE f.brand_id=@PMS_TEST_BRAND_ID AND f.name LIKE CONCAT(@PMS_TEST_MARKER, '%') COLLATE utf8mb4_unicode_ci
    ) x
  );

DELETE c FROM hrms_performance_framework_components c
INNER JOIN hrms_performance_frameworks f ON f.id=c.framework_id AND f.brand_id=c.brand_id
WHERE @PMS_DEMO_OK=1 AND c.brand_id=@PMS_TEST_BRAND_ID AND f.name LIKE CONCAT(@PMS_TEST_MARKER, '%') COLLATE utf8mb4_unicode_ci;

DELETE r FROM hrms_performance_outcome_rules r
INNER JOIN hrms_performance_frameworks f ON f.id=r.framework_id AND f.brand_id=r.brand_id
WHERE @PMS_DEMO_OK=1 AND r.brand_id=@PMS_TEST_BRAND_ID AND f.name LIKE CONCAT(@PMS_TEST_MARKER, '%') COLLATE utf8mb4_unicode_ci;

DELETE g FROM hrms_performance_review_model_groups g
INNER JOIN hrms_performance_review_models m ON m.id=g.review_model_id AND m.brand_id=g.brand_id
WHERE @PMS_DEMO_OK=1 AND g.brand_id=@PMS_TEST_BRAND_ID AND m.name LIKE CONCAT(@PMS_TEST_MARKER, '%') COLLATE utf8mb4_unicode_ci;

DELETE FROM hrms_performance_review_models
WHERE @PMS_DEMO_OK=1 AND brand_id=@PMS_TEST_BRAND_ID AND name LIKE CONCAT(@PMS_TEST_MARKER, '%') COLLATE utf8mb4_unicode_ci;

DELETE FROM hrms_performance_frameworks
WHERE @PMS_DEMO_OK=1 AND brand_id=@PMS_TEST_BRAND_ID AND name LIKE CONCAT(@PMS_TEST_MARKER, '%') COLLATE utf8mb4_unicode_ci;

DELETE FROM hrms_performance_periods
WHERE @PMS_DEMO_OK=1 AND brand_id=@PMS_TEST_BRAND_ID AND name LIKE CONCAT(@PMS_TEST_MARKER, '%') COLLATE utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- C) Seed framework / period / review model (demo only)
-- -----------------------------------------------------------------------------
INSERT INTO hrms_performance_frameworks
  (brand_id,name,rating_scale_max,review_frequency,annual_period_count,is_default,status,created_by_user_id,updated_by_user_id,created_at,updated_at)
SELECT @PMS_TEST_BRAND_ID, CONCAT(@PMS_TEST_MARKER,' DEV Standard PMS'), 10.00, 'quarterly', 4, 0, 'active',
       @PMS_TEST_ADMIN_USER_ID, @PMS_TEST_ADMIN_USER_ID, @PMS_NOW, @PMS_NOW
WHERE @PMS_DEMO_OK=1;

SET @PMS_FW := (
  SELECT id FROM hrms_performance_frameworks
  WHERE brand_id=@PMS_TEST_BRAND_ID AND name COLLATE utf8mb4_unicode_ci = CONCAT(@PMS_TEST_MARKER,' DEV Standard PMS') LIMIT 1
);

INSERT INTO hrms_performance_framework_components
  (brand_id,framework_id,component_key,name,weight,source_type,sort_order,is_active,created_by_user_id,updated_by_user_id,created_at,updated_at)
SELECT @PMS_TEST_BRAND_ID b,@PMS_FW f,'technical' k,'Technical / KRA Performance' n,60.00 w,'kra_kpi' s,1 o,1 a,@PMS_TEST_ADMIN_USER_ID c,@PMS_TEST_ADMIN_USER_ID u,@PMS_NOW t1,@PMS_NOW t2 FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_FW IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_FW,'behavioural','Behavioural',20.00,'reviewer',2,1,@PMS_TEST_ADMIN_USER_ID,@PMS_TEST_ADMIN_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_FW IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_FW,'organization_systems','Organization & Systems',10.00,'reviewer',3,1,@PMS_TEST_ADMIN_USER_ID,@PMS_TEST_ADMIN_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_FW IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_FW,'cross_functional','Cross Functional',10.00,'reviewer',4,1,@PMS_TEST_ADMIN_USER_ID,@PMS_TEST_ADMIN_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_FW IS NOT NULL;

SET @PMS_C_TECH := (SELECT id FROM hrms_performance_framework_components WHERE brand_id=@PMS_TEST_BRAND_ID AND framework_id=@PMS_FW AND component_key='technical' LIMIT 1);
SET @PMS_C_BEH := (SELECT id FROM hrms_performance_framework_components WHERE brand_id=@PMS_TEST_BRAND_ID AND framework_id=@PMS_FW AND component_key='behavioural' LIMIT 1);
SET @PMS_C_ORG := (SELECT id FROM hrms_performance_framework_components WHERE brand_id=@PMS_TEST_BRAND_ID AND framework_id=@PMS_FW AND component_key='organization_systems' LIMIT 1);
SET @PMS_C_XF := (SELECT id FROM hrms_performance_framework_components WHERE brand_id=@PMS_TEST_BRAND_ID AND framework_id=@PMS_FW AND component_key='cross_functional' LIMIT 1);

INSERT INTO hrms_performance_component_reviewers (brand_id,framework_component_id,reviewer_group,created_at)
SELECT @PMS_TEST_BRAND_ID,@PMS_C_BEH,'manager',@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_C_BEH IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_C_BEH,'hod',@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_C_BEH IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_C_ORG,'manager',@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_C_BEH IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_C_ORG,'hr',@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_C_BEH IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_C_XF,'cross_functional',@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_C_BEH IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_C_XF,'team',@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_C_BEH IS NOT NULL;

INSERT INTO hrms_performance_outcome_rules
  (brand_id,framework_id,rule_type,min_score,max_score,eligibility,recommended_value,management_quota,sort_order,is_active,created_by_user_id,updated_by_user_id,created_at,updated_at)
SELECT @PMS_TEST_BRAND_ID,@PMS_FW,'increment',0,5.99,'not_eligible',NULL,0,1,1,@PMS_TEST_ADMIN_USER_ID,@PMS_TEST_ADMIN_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_FW IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_FW,'increment',6,6.99,'eligible','5%',0,2,1,@PMS_TEST_ADMIN_USER_ID,@PMS_TEST_ADMIN_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_FW IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_FW,'increment',7,7.99,'eligible','7%',0,3,1,@PMS_TEST_ADMIN_USER_ID,@PMS_TEST_ADMIN_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_FW IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_FW,'increment',8,8.99,'eligible','7.5%',0,4,1,@PMS_TEST_ADMIN_USER_ID,@PMS_TEST_ADMIN_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_FW IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_FW,'increment',9,9.99,'eligible','15%',0,5,1,@PMS_TEST_ADMIN_USER_ID,@PMS_TEST_ADMIN_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_FW IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_FW,'increment',10,10,'eligible','15%',1,6,1,@PMS_TEST_ADMIN_USER_ID,@PMS_TEST_ADMIN_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_FW IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_FW,'promotion',0,7.99,'not_eligible',NULL,0,10,1,@PMS_TEST_ADMIN_USER_ID,@PMS_TEST_ADMIN_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_FW IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_FW,'promotion',8,10,'consideration',NULL,0,11,1,@PMS_TEST_ADMIN_USER_ID,@PMS_TEST_ADMIN_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_FW IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_FW,'esop',0,7.99,'not_eligible',NULL,0,12,1,@PMS_TEST_ADMIN_USER_ID,@PMS_TEST_ADMIN_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_FW IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_FW,'esop',8,10,'consideration',NULL,0,13,1,@PMS_TEST_ADMIN_USER_ID,@PMS_TEST_ADMIN_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_FW IS NOT NULL;

INSERT INTO hrms_performance_review_models
  (brand_id,name,review_degree,employee_level,is_default,status,created_by_user_id,updated_by_user_id,created_at,updated_at)
SELECT @PMS_TEST_BRAND_ID, CONCAT(@PMS_TEST_MARKER,' Middle / Senior 360'), '360', 'middle_senior', 0, 'active',
       @PMS_TEST_ADMIN_USER_ID, @PMS_TEST_ADMIN_USER_ID, @PMS_NOW, @PMS_NOW
WHERE @PMS_DEMO_OK=1;

SET @PMS_RM := (
  SELECT id FROM hrms_performance_review_models
  WHERE brand_id=@PMS_TEST_BRAND_ID AND name COLLATE utf8mb4_unicode_ci = CONCAT(@PMS_TEST_MARKER,' Middle / Senior 360') LIMIT 1
);

INSERT INTO hrms_performance_review_model_groups
  (brand_id,review_model_id,reviewer_group,label,is_required,sort_order,created_at)
SELECT @PMS_TEST_BRAND_ID,@PMS_RM,'self','Self',1,1,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_RM IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_RM,'manager','Manager',1,2,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_RM IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_RM,'hod','HOD',1,3,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_RM IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_RM,'team','Team',0,4,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_RM IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_RM,'cross_functional','Cross Functional',0,5,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_RM IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_RM,'hr','HR',0,6,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_RM IS NOT NULL;

-- Do not force-close other active periods; add a clearly marked demo period as active
INSERT INTO hrms_performance_periods
  (brand_id,name,description,period_type,weighting_mode,start_date,end_date,status,created_by_user_id,updated_by_user_id,created_at,updated_at)
SELECT @PMS_TEST_BRAND_ID, CONCAT(@PMS_TEST_MARKER,' DEV FY 2026'),
       'Disposable Performance PMS V2 demo period. Safe to delete by marker.',
       'annual','weighted','2026-01-01','2026-12-31','active',
       @PMS_TEST_ADMIN_USER_ID,@PMS_TEST_ADMIN_USER_ID,@PMS_NOW,@PMS_NOW
WHERE @PMS_DEMO_OK=1;

SET @PMS_PERIOD := (
  SELECT id FROM hrms_performance_periods
  WHERE brand_id=@PMS_TEST_BRAND_ID AND name COLLATE utf8mb4_unicode_ci = CONCAT(@PMS_TEST_MARKER,' DEV FY 2026') LIMIT 1
);

-- -----------------------------------------------------------------------------
-- D) Employee A - mid-cycle KRAs/KPIs + Q1/Q2 finalized, Q3 in progress, Q4 none
-- -----------------------------------------------------------------------------
-- Helper procedure-like inserts via SELECT WHERE

INSERT INTO hrms_performance_objectives
  (brand_id,performance_period_id,employee_id,manager_id,title,description,start_date,due_date,weight,employee_progress,manager_verified_progress,status,manager_verification_status,created_by_user_id,updated_by_user_id,created_at,updated_at)
SELECT @PMS_TEST_BRAND_ID,@PMS_PERIOD,@PMS_TEST_EMPLOYEE_A_ID,@PMS_TEST_MANAGER_USER_ID,'Project Delivery','Own delivery commitments for assigned programs.','2026-01-01','2026-12-15',40.00,0,NULL,'in_progress','pending',@PMS_TEST_MANAGER_USER_ID,@PMS_TEST_MANAGER_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_PERIOD IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_PERIOD,@PMS_TEST_EMPLOYEE_A_ID,@PMS_TEST_MANAGER_USER_ID,'Quality & Reliability','Defect prevention and release quality.','2026-01-01','2026-12-15',30.00,0,NULL,'in_progress','pending',@PMS_TEST_MANAGER_USER_ID,@PMS_TEST_MANAGER_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_PERIOD IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_PERIOD,@PMS_TEST_EMPLOYEE_A_ID,@PMS_TEST_MANAGER_USER_ID,'Documentation','Keep operating docs current.','2026-01-01','2026-12-15',20.00,0,NULL,'in_progress','pending',@PMS_TEST_MANAGER_USER_ID,@PMS_TEST_MANAGER_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_PERIOD IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_PERIOD,@PMS_TEST_EMPLOYEE_A_ID,@PMS_TEST_MANAGER_USER_ID,'Learning','Complete agreed learning plan.','2026-01-01','2026-12-15',10.00,0,NULL,'not_started','pending',@PMS_TEST_MANAGER_USER_ID,@PMS_TEST_MANAGER_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_PERIOD IS NOT NULL;

SET @KRA_A1 := (SELECT id FROM hrms_performance_objectives WHERE brand_id=@PMS_TEST_BRAND_ID AND performance_period_id=@PMS_PERIOD AND employee_id=@PMS_TEST_EMPLOYEE_A_ID AND title='Project Delivery' LIMIT 1);
SET @KRA_A2 := (SELECT id FROM hrms_performance_objectives WHERE brand_id=@PMS_TEST_BRAND_ID AND performance_period_id=@PMS_PERIOD AND employee_id=@PMS_TEST_EMPLOYEE_A_ID AND title='Quality & Reliability' LIMIT 1);
SET @KRA_A3 := (SELECT id FROM hrms_performance_objectives WHERE brand_id=@PMS_TEST_BRAND_ID AND performance_period_id=@PMS_PERIOD AND employee_id=@PMS_TEST_EMPLOYEE_A_ID AND title='Documentation' LIMIT 1);
SET @KRA_A4 := (SELECT id FROM hrms_performance_objectives WHERE brand_id=@PMS_TEST_BRAND_ID AND performance_period_id=@PMS_PERIOD AND employee_id=@PMS_TEST_EMPLOYEE_A_ID AND title='Learning' LIMIT 1);

INSERT INTO hrms_performance_kpis
  (brand_id,kra_id,title,description,target_text,progress_mode,weight,employee_progress,manager_verified_progress,status,verification_status,due_date,submitted_at,verified_at,created_by_user_id,updated_by_user_id,created_at,updated_at)
SELECT @PMS_TEST_BRAND_ID,@KRA_A1,'Ship Q2 milestone','','Complete Q2 delivery checklist', 'percentage',50.00,100.00,100.00,'verified','verified','2026-06-30',DATE_SUB(@PMS_NOW, INTERVAL 40 DAY),DATE_SUB(@PMS_NOW, INTERVAL 35 DAY),@PMS_TEST_MANAGER_USER_ID,@PMS_TEST_MANAGER_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @KRA_A1 IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@KRA_A1,'Stabilize release pipeline','','Zero critical release blockers', 'percentage',50.00,100.00,NULL,'submitted','pending','2026-09-30',DATE_SUB(@PMS_NOW, INTERVAL 2 DAY),NULL,@PMS_TEST_MANAGER_USER_ID,@PMS_TEST_MANAGER_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @KRA_A1 IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@KRA_A2,'Reduce regression escapes','','Escape rate under 2%', 'percentage',60.00,80.00,NULL,'returned','returned','2026-08-31',DATE_SUB(@PMS_NOW, INTERVAL 10 DAY),NULL,@PMS_TEST_MANAGER_USER_ID,@PMS_TEST_MANAGER_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @KRA_A2 IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@KRA_A2,'Pass release gate checklist','','Done/Not Done release gate', 'binary',40.00,100.00,100.00,'verified','verified','2026-07-15',DATE_SUB(@PMS_NOW, INTERVAL 50 DAY),DATE_SUB(@PMS_NOW, INTERVAL 48 DAY),@PMS_TEST_MANAGER_USER_ID,@PMS_TEST_MANAGER_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @KRA_A2 IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@KRA_A3,'Update runbooks','','Refresh top 5 runbooks', 'percentage',70.00,45.00,NULL,'in_progress','pending','2026-10-31',NULL,NULL,@PMS_TEST_MANAGER_USER_ID,@PMS_TEST_MANAGER_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @KRA_A3 IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@KRA_A3,'Architecture decision log','','Publish ADR index', 'percentage',30.00,0.00,NULL,'not_started','pending','2026-11-30',NULL,NULL,@PMS_TEST_MANAGER_USER_ID,@PMS_TEST_MANAGER_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @KRA_A3 IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@KRA_A4,'Complete advanced SQL course','','Certificate uploaded', 'binary',100.00,0.00,NULL,'not_started','pending','2026-12-01',NULL,NULL,@PMS_TEST_MANAGER_USER_ID,@PMS_TEST_MANAGER_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @KRA_A4 IS NOT NULL;

-- Evidence for verified + submitted KPIs
INSERT INTO hrms_performance_kpi_evidence
  (brand_id,kpi_id,employee_id,label,reference_type,reference_value,created_by_user_id,created_at)
SELECT @PMS_TEST_BRAND_ID, k.id, @PMS_TEST_EMPLOYEE_A_ID, 'Delivery proof', 'text',
       CONCAT('Demo evidence for ', k.title, ' - ticket #PMS-100'),
       @PMS_TEST_EMPLOYEE_A_ID, @PMS_NOW
FROM hrms_performance_kpis k
WHERE @PMS_DEMO_OK=1 AND k.brand_id=@PMS_TEST_BRAND_ID AND k.kra_id=@KRA_A1
  AND k.title IN ('Ship Q2 milestone','Stabilize release pipeline');

INSERT INTO hrms_performance_kpi_evidence
  (brand_id,kpi_id,employee_id,label,reference_type,reference_value,created_by_user_id,created_at)
SELECT @PMS_TEST_BRAND_ID, k.id, @PMS_TEST_EMPLOYEE_A_ID, 'Quality link', 'link',
       'https://example.local/demo/quality-report',
       @PMS_TEST_EMPLOYEE_A_ID, @PMS_NOW
FROM hrms_performance_kpis k
WHERE @PMS_DEMO_OK=1 AND k.brand_id=@PMS_TEST_BRAND_ID AND k.kra_id=@KRA_A2
  AND k.title='Pass release gate checklist';

INSERT INTO hrms_performance_kpi_verifications
  (brand_id,kpi_id,manager_id,employee_reported_progress,verified_progress,decision,comment,reviewed_at,created_at)
SELECT @PMS_TEST_BRAND_ID, k.id, @PMS_TEST_MANAGER_USER_ID, 100.00, 100.00, 'verified', 'Demo verified', DATE_SUB(@PMS_NOW, INTERVAL 35 DAY), @PMS_NOW
FROM hrms_performance_kpis k
WHERE @PMS_DEMO_OK=1 AND k.brand_id=@PMS_TEST_BRAND_ID AND k.status='verified' AND k.kra_id IN (@KRA_A1,@KRA_A2);

-- Sync KRA progress from KPI states (approximate weighted)
UPDATE hrms_performance_objectives
SET employee_progress=75.00, manager_verified_progress=50.00, status='in_progress', manager_verification_status='pending', updated_at=@PMS_NOW
WHERE @PMS_DEMO_OK=1 AND id=@KRA_A1;
UPDATE hrms_performance_objectives
SET employee_progress=88.00, manager_verified_progress=40.00, status='in_progress', manager_verification_status='pending', updated_at=@PMS_NOW
WHERE @PMS_DEMO_OK=1 AND id=@KRA_A2;
UPDATE hrms_performance_objectives
SET employee_progress=31.50, manager_verified_progress=NULL, status='in_progress', manager_verification_status='pending', updated_at=@PMS_NOW
WHERE @PMS_DEMO_OK=1 AND id=@KRA_A3;

-- Quarterly reviews Employee A
INSERT INTO hrms_performance_quarterly_reviews
  (brand_id,employee_id,performance_period_id,framework_id,review_model_id,quarter_no,quarter_label,quarter_start_date,quarter_end_date,kra_achievement_snapshot,final_score,rating_scale_max,status,manager_id,completed_at,finalized_at,created_by_user_id,updated_by_user_id,created_at,updated_at)
SELECT @PMS_TEST_BRAND_ID,@PMS_TEST_EMPLOYEE_A_ID,@PMS_PERIOD,@PMS_FW,@PMS_RM,1,'Q1','2026-01-01','2026-03-31',78.00,7.80,10.00,'finalized',@PMS_TEST_MANAGER_USER_ID,DATE_SUB(@PMS_NOW, INTERVAL 120 DAY),DATE_SUB(@PMS_NOW, INTERVAL 118 DAY),@PMS_TEST_MANAGER_USER_ID,@PMS_TEST_ADMIN_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_PERIOD IS NOT NULL AND @PMS_FW IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_TEST_EMPLOYEE_A_ID,@PMS_PERIOD,@PMS_FW,@PMS_RM,2,'Q2','2026-04-01','2026-06-30',81.00,8.00,10.00,'finalized',@PMS_TEST_MANAGER_USER_ID,DATE_SUB(@PMS_NOW, INTERVAL 60 DAY),DATE_SUB(@PMS_NOW, INTERVAL 58 DAY),@PMS_TEST_MANAGER_USER_ID,@PMS_TEST_ADMIN_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_PERIOD IS NOT NULL AND @PMS_FW IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_TEST_EMPLOYEE_A_ID,@PMS_PERIOD,@PMS_FW,@PMS_RM,3,'Q3','2026-07-01','2026-09-30',NULL,NULL,10.00,'in_progress',@PMS_TEST_MANAGER_USER_ID,NULL,NULL,@PMS_TEST_MANAGER_USER_ID,@PMS_TEST_MANAGER_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @PMS_PERIOD IS NOT NULL AND @PMS_FW IS NOT NULL;

SET @QA1 := (SELECT id FROM hrms_performance_quarterly_reviews WHERE brand_id=@PMS_TEST_BRAND_ID AND employee_id=@PMS_TEST_EMPLOYEE_A_ID AND performance_period_id=@PMS_PERIOD AND quarter_no=1 LIMIT 1);
SET @QA2 := (SELECT id FROM hrms_performance_quarterly_reviews WHERE brand_id=@PMS_TEST_BRAND_ID AND employee_id=@PMS_TEST_EMPLOYEE_A_ID AND performance_period_id=@PMS_PERIOD AND quarter_no=2 LIMIT 1);
SET @QA3 := (SELECT id FROM hrms_performance_quarterly_reviews WHERE brand_id=@PMS_TEST_BRAND_ID AND employee_id=@PMS_TEST_EMPLOYEE_A_ID AND performance_period_id=@PMS_PERIOD AND quarter_no=3 LIMIT 1);

-- Reviewers for Q3 (in progress) + snapshots for finalized quarters
INSERT INTO hrms_performance_quarterly_reviewers
  (brand_id,quarterly_review_id,reviewer_group,reviewer_user_id,status,created_at,updated_at)
SELECT @PMS_TEST_BRAND_ID,@QA3,'manager',@PMS_TEST_MANAGER_USER_ID,'pending',@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @QA3 IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@QA3,'hod',IF(@PMS_TEST_HOD_USER_ID>0,@PMS_TEST_HOD_USER_ID,@PMS_TEST_MANAGER_USER_ID),'pending',@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @QA3 IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@QA3,'team',IF(@PMS_TEST_TEAM_USER_ID>0,@PMS_TEST_TEAM_USER_ID,@PMS_TEST_MANAGER_USER_ID),'pending',@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @QA3 IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@QA3,'cross_functional',IF(@PMS_TEST_XFUNC_USER_ID>0,@PMS_TEST_XFUNC_USER_ID,@PMS_TEST_MANAGER_USER_ID),'pending',@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @QA3 IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@QA3,'hr',IF(@PMS_TEST_HR_USER_ID>0,@PMS_TEST_HR_USER_ID,@PMS_TEST_ADMIN_USER_ID),'pending',@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_OK=1 AND @QA3 IS NOT NULL;

INSERT INTO hrms_performance_quarterly_component_snapshots
  (brand_id,quarterly_review_id,framework_component_id,component_key,component_name,weight,source_type,sort_order,score,rating_scale_max,group_scores_json,required_groups_json,captured_at)
SELECT @PMS_TEST_BRAND_ID,@QA1,@PMS_C_TECH,'technical','Technical / KRA Performance',60.00,'kra_kpi',1,7.80,10.00,'{}','[]',DATE_SUB(@PMS_NOW, INTERVAL 120 DAY) FROM DUAL WHERE @PMS_DEMO_OK=1 AND @QA1 IS NOT NULL AND @PMS_C_TECH IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@QA1,@PMS_C_BEH,'behavioural','Behavioural',20.00,'reviewer',2,7.50,10.00,'{"manager":7.5}','["manager","hod"]',DATE_SUB(@PMS_NOW, INTERVAL 120 DAY) FROM DUAL WHERE @PMS_DEMO_OK=1 AND @QA1 IS NOT NULL AND @PMS_C_TECH IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@QA1,@PMS_C_ORG,'organization_systems','Organization & Systems',10.00,'reviewer',3,8.00,10.00,'{"manager":8}','["manager","hr"]',DATE_SUB(@PMS_NOW, INTERVAL 120 DAY) FROM DUAL WHERE @PMS_DEMO_OK=1 AND @QA1 IS NOT NULL AND @PMS_C_TECH IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@QA1,@PMS_C_XF,'cross_functional','Cross Functional',10.00,'reviewer',4,8.00,10.00,'{"team":8}','["team","cross_functional"]',DATE_SUB(@PMS_NOW, INTERVAL 120 DAY) FROM DUAL WHERE @PMS_DEMO_OK=1 AND @QA1 IS NOT NULL AND @PMS_C_TECH IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@QA2,@PMS_C_TECH,'technical','Technical / KRA Performance',60.00,'kra_kpi',1,8.00,10.00,'{}','[]',DATE_SUB(@PMS_NOW, INTERVAL 60 DAY) FROM DUAL WHERE @PMS_DEMO_OK=1 AND @QA1 IS NOT NULL AND @PMS_C_TECH IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@QA2,@PMS_C_BEH,'behavioural','Behavioural',20.00,'reviewer',2,8.00,10.00,'{"manager":8}','["manager","hod"]',DATE_SUB(@PMS_NOW, INTERVAL 60 DAY) FROM DUAL WHERE @PMS_DEMO_OK=1 AND @QA1 IS NOT NULL AND @PMS_C_TECH IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@QA2,@PMS_C_ORG,'organization_systems','Organization & Systems',10.00,'reviewer',3,8.00,10.00,'{"manager":8}','["manager","hr"]',DATE_SUB(@PMS_NOW, INTERVAL 60 DAY) FROM DUAL WHERE @PMS_DEMO_OK=1 AND @QA1 IS NOT NULL AND @PMS_C_TECH IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@QA2,@PMS_C_XF,'cross_functional','Cross Functional',10.00,'reviewer',4,8.00,10.00,'{"team":8}','["team","cross_functional"]',DATE_SUB(@PMS_NOW, INTERVAL 60 DAY) FROM DUAL WHERE @PMS_DEMO_OK=1 AND @QA1 IS NOT NULL AND @PMS_C_TECH IS NOT NULL;

-- -----------------------------------------------------------------------------
-- E) Employee B - annual ready (optional when B ID supplied)
-- -----------------------------------------------------------------------------
SET @PMS_DEMO_B := IF(@PMS_DEMO_OK=1 AND @PMS_TEST_EMPLOYEE_B_ID>0, 1, 0);

INSERT INTO hrms_performance_objectives
  (brand_id,performance_period_id,employee_id,manager_id,title,description,start_date,due_date,weight,employee_progress,manager_verified_progress,status,manager_verification_status,created_by_user_id,updated_by_user_id,created_at,updated_at)
SELECT @PMS_TEST_BRAND_ID,@PMS_PERIOD,@PMS_TEST_EMPLOYEE_B_ID,@PMS_TEST_MANAGER_USER_ID,'Delivery Excellence','Consistent delivery across quarters.','2026-01-01','2026-12-15',100.00,92.00,90.00,'completed','verified',@PMS_TEST_MANAGER_USER_ID,@PMS_TEST_MANAGER_USER_ID,@PMS_NOW,@PMS_NOW
WHERE @PMS_DEMO_B=1 AND @PMS_PERIOD IS NOT NULL;

SET @KRA_B1 := (SELECT id FROM hrms_performance_objectives WHERE brand_id=@PMS_TEST_BRAND_ID AND performance_period_id=@PMS_PERIOD AND employee_id=@PMS_TEST_EMPLOYEE_B_ID AND title='Delivery Excellence' LIMIT 1);

INSERT INTO hrms_performance_kpis
  (brand_id,kra_id,title,description,target_text,progress_mode,weight,employee_progress,manager_verified_progress,status,verification_status,due_date,submitted_at,verified_at,created_by_user_id,updated_by_user_id,created_at,updated_at)
SELECT @PMS_TEST_BRAND_ID,@KRA_B1,'Annual commitments met','','All critical OKRs closed','percentage',100.00,100.00,90.00,'verified','adjusted','2026-12-01',DATE_SUB(@PMS_NOW, INTERVAL 20 DAY),DATE_SUB(@PMS_NOW, INTERVAL 18 DAY),@PMS_TEST_MANAGER_USER_ID,@PMS_TEST_MANAGER_USER_ID,@PMS_NOW,@PMS_NOW
WHERE @PMS_DEMO_B=1 AND @KRA_B1 IS NOT NULL;

INSERT INTO hrms_performance_kpi_evidence
  (brand_id,kpi_id,employee_id,label,reference_type,reference_value,created_by_user_id,created_at)
SELECT @PMS_TEST_BRAND_ID, k.id, @PMS_TEST_EMPLOYEE_B_ID, 'Year-end summary', 'text', 'Demo annual evidence pack', @PMS_TEST_EMPLOYEE_B_ID, @PMS_NOW
FROM hrms_performance_kpis k
WHERE @PMS_DEMO_B=1 AND k.kra_id=@KRA_B1;

INSERT INTO hrms_performance_quarterly_reviews
  (brand_id,employee_id,performance_period_id,framework_id,review_model_id,quarter_no,quarter_label,quarter_start_date,quarter_end_date,kra_achievement_snapshot,final_score,rating_scale_max,status,manager_id,completed_at,finalized_at,created_by_user_id,updated_by_user_id,created_at,updated_at)
SELECT @PMS_TEST_BRAND_ID,@PMS_TEST_EMPLOYEE_B_ID,@PMS_PERIOD,@PMS_FW,@PMS_RM,1,'Q1','2026-01-01','2026-03-31',80.00,7.80,10.00,'finalized',@PMS_TEST_MANAGER_USER_ID,DATE_SUB(@PMS_NOW, INTERVAL 200 DAY),DATE_SUB(@PMS_NOW, INTERVAL 198 DAY),@PMS_TEST_MANAGER_USER_ID,@PMS_TEST_ADMIN_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_B=1 AND @PMS_PERIOD IS NOT NULL AND @PMS_FW IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_TEST_EMPLOYEE_B_ID,@PMS_PERIOD,@PMS_FW,@PMS_RM,2,'Q2','2026-04-01','2026-06-30',85.00,8.10,10.00,'finalized',@PMS_TEST_MANAGER_USER_ID,DATE_SUB(@PMS_NOW, INTERVAL 140 DAY),DATE_SUB(@PMS_NOW, INTERVAL 138 DAY),@PMS_TEST_MANAGER_USER_ID,@PMS_TEST_ADMIN_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_B=1 AND @PMS_PERIOD IS NOT NULL AND @PMS_FW IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_TEST_EMPLOYEE_B_ID,@PMS_PERIOD,@PMS_FW,@PMS_RM,3,'Q3','2026-07-01','2026-09-30',88.00,8.40,10.00,'finalized',@PMS_TEST_MANAGER_USER_ID,DATE_SUB(@PMS_NOW, INTERVAL 70 DAY),DATE_SUB(@PMS_NOW, INTERVAL 68 DAY),@PMS_TEST_MANAGER_USER_ID,@PMS_TEST_ADMIN_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_B=1 AND @PMS_PERIOD IS NOT NULL AND @PMS_FW IS NOT NULL
UNION ALL SELECT @PMS_TEST_BRAND_ID,@PMS_TEST_EMPLOYEE_B_ID,@PMS_PERIOD,@PMS_FW,@PMS_RM,4,'Q4','2026-10-01','2026-12-31',90.00,8.50,10.00,'finalized',@PMS_TEST_MANAGER_USER_ID,DATE_SUB(@PMS_NOW, INTERVAL 10 DAY),DATE_SUB(@PMS_NOW, INTERVAL 8 DAY),@PMS_TEST_MANAGER_USER_ID,@PMS_TEST_ADMIN_USER_ID,@PMS_NOW,@PMS_NOW FROM DUAL WHERE @PMS_DEMO_B=1 AND @PMS_PERIOD IS NOT NULL AND @PMS_FW IS NOT NULL;

-- Snapshots for B quarters (immutable history)
INSERT INTO hrms_performance_quarterly_component_snapshots
  (brand_id,quarterly_review_id,framework_component_id,component_key,component_name,weight,source_type,sort_order,score,rating_scale_max,group_scores_json,required_groups_json,captured_at)
SELECT q.brand_id, q.id, @PMS_C_TECH, 'technical', 'Technical / KRA Performance', 60.00, 'kra_kpi', 1, q.final_score, 10.00, '{}', '[]', q.finalized_at
FROM hrms_performance_quarterly_reviews q
WHERE @PMS_DEMO_B=1 AND q.brand_id=@PMS_TEST_BRAND_ID AND q.employee_id=@PMS_TEST_EMPLOYEE_B_ID AND q.performance_period_id=@PMS_PERIOD AND @PMS_C_TECH IS NOT NULL;

INSERT INTO hrms_performance_quarterly_component_snapshots
  (brand_id,quarterly_review_id,framework_component_id,component_key,component_name,weight,source_type,sort_order,score,rating_scale_max,group_scores_json,required_groups_json,captured_at)
SELECT q.brand_id, q.id, c.id, c.component_key, c.name, c.weight, c.source_type, c.sort_order, q.final_score, 10.00, '{"manager":8}', '["manager"]', q.finalized_at
FROM hrms_performance_quarterly_reviews q
INNER JOIN hrms_performance_framework_components c ON c.framework_id=q.framework_id AND c.brand_id=q.brand_id AND c.component_key IN ('behavioural','organization_systems','cross_functional')
WHERE @PMS_DEMO_B=1 AND q.brand_id=@PMS_TEST_BRAND_ID AND q.employee_id=@PMS_TEST_EMPLOYEE_B_ID AND q.performance_period_id=@PMS_PERIOD;

-- Annual appraisal + recommendation + outcome for Employee B
-- Annual average = (7.8+8.1+8.4+8.5)/4 = 8.20
INSERT INTO hrms_performance_reviews
  (brand_id,employee_id,performance_period_id,framework_id,review_type,manager_id,
   objective_achievement_snapshot,pms_score_snapshot,rating_scale_max_snapshot,quarter_count_snapshot,performance_band_snapshot,
   employee_achievements_comment,employee_challenges_comment,employee_self_comment,
   manager_rating,manager_comment,status,opened_at,employee_submitted_at,manager_completed_at,finalized_at,
   created_by_user_id,updated_by_user_id,created_at,updated_at)
SELECT @PMS_TEST_BRAND_ID,@PMS_TEST_EMPLOYEE_B_ID,@PMS_PERIOD,@PMS_FW,'annual',@PMS_TEST_MANAGER_USER_ID,
       90.00,8.20,10.00,4,'Exceeds Expectations',
       'Delivered across four quarters','Resource constraints in Q2','Solid year overall',
       8.20,'Recommend merit increment based on finalized quarterly PMS average 8.20/10.','completed',
       DATE_SUB(@PMS_NOW, INTERVAL 7 DAY),DATE_SUB(@PMS_NOW, INTERVAL 5 DAY),DATE_SUB(@PMS_NOW, INTERVAL 3 DAY),NULL,
       @PMS_TEST_MANAGER_USER_ID,@PMS_TEST_MANAGER_USER_ID,@PMS_NOW,@PMS_NOW
WHERE @PMS_DEMO_B=1 AND @PMS_PERIOD IS NOT NULL;

SET @REV_B := (
  SELECT id FROM hrms_performance_reviews
  WHERE brand_id=@PMS_TEST_BRAND_ID AND employee_id=@PMS_TEST_EMPLOYEE_B_ID AND performance_period_id=@PMS_PERIOD AND review_type='annual'
  ORDER BY id DESC LIMIT 1
);

INSERT INTO hrms_performance_recommendations
  (brand_id,review_id,employee_id,manager_id,recommendation_type,recommended_value,comments,status,created_at,updated_at)
SELECT @PMS_TEST_BRAND_ID,@REV_B,@PMS_TEST_EMPLOYEE_B_ID,@PMS_TEST_MANAGER_USER_ID,'increment','7.5%',
       'System eligibility suggests ~7.5% at rating 8. Manager recommends consideration.',
       'recommended',@PMS_NOW,@PMS_NOW
WHERE @PMS_DEMO_B=1 AND @REV_B IS NOT NULL;

SET @REC_B := (SELECT id FROM hrms_performance_recommendations WHERE brand_id=@PMS_TEST_BRAND_ID AND review_id=@REV_B ORDER BY id DESC LIMIT 1);

INSERT INTO hrms_performance_outcomes
  (brand_id,review_id,recommendation_id,employee_id,outcome_type,decision,approved_value,comments,decided_by_user_id,decided_at,execution_status,created_at,updated_at)
SELECT @PMS_TEST_BRAND_ID,@REV_B,@REC_B,@PMS_TEST_EMPLOYEE_B_ID,'increment','approved','7.5%',
       'HR approved for manual Payroll execution later. No automatic Employee Master change.',
       @PMS_TEST_ADMIN_USER_ID,DATE_SUB(@PMS_NOW, INTERVAL 1 DAY),'pending',@PMS_NOW,@PMS_NOW
WHERE @PMS_DEMO_B=1 AND @REC_B IS NOT NULL;

UPDATE hrms_performance_recommendations
SET status='decided', updated_at=@PMS_NOW
WHERE @PMS_DEMO_B=1 AND id=@REC_B;

-- -----------------------------------------------------------------------------
-- F) Summary
-- -----------------------------------------------------------------------------
SELECT
  @PMS_DEMO_OK AS demo_ran,
  @PMS_PERIOD AS period_id,
  @PMS_FW AS framework_id,
  @PMS_TEST_EMPLOYEE_A_ID AS employee_a,
  @PMS_TEST_EMPLOYEE_B_ID AS employee_b,
  (SELECT COUNT(*) FROM hrms_performance_objectives WHERE brand_id=@PMS_TEST_BRAND_ID AND performance_period_id=@PMS_PERIOD) AS kra_count,
  (SELECT COUNT(*) FROM hrms_performance_kpis k INNER JOIN hrms_performance_objectives o ON o.id=k.kra_id WHERE o.performance_period_id=@PMS_PERIOD) AS kpi_count,
  (SELECT COUNT(*) FROM hrms_performance_quarterly_reviews WHERE performance_period_id=@PMS_PERIOD) AS quarterly_count,
  (SELECT COUNT(*) FROM hrms_performance_reviews WHERE performance_period_id=@PMS_PERIOD) AS appraisal_count;

