-- Factor authorization canonical reconciliation (local demo)
-- Date: 2026-10-30
-- PHP/MySQL: safe for MySQL 8 / MariaDB-compatible engines
--
-- Rules:
-- 1) access.module_access is the sole per-user module assignment store.
-- 2) Do not reactivate suspended/removed user_module_access grants into JSON.
-- 3) Map legacy dms → documents.
-- 4) Preserve membership rows; do not invent Factor IDs.
-- 5) Does not drop erp_users / erp_user_module_access (code retirement first).

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Audit table for Factor module grant/revoke API
CREATE TABLE IF NOT EXISTS `factor_db2`.`access_module_audit` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `actor_user_id` bigint unsigned NOT NULL,
  `target_user_id` bigint unsigned NOT NULL,
  `brand_id` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `branch_id` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `module_key` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `action` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `modules_before` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `modules_after` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `changed` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ama_target` (`target_user_id`,`brand_id`),
  KEY `idx_ama_actor` (`actor_user_id`),
  KEY `idx_ama_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Normalize legacy dms keys inside access.module_access JSON to documents
UPDATE `factor_db2`.`access`
SET module_access = REPLACE(module_access, '"dms"', '"documents"')
WHERE module_access LIKE '%"dms"%';

-- User 6: HRMS is suspended in user_module_access — remove from canonical JSON
UPDATE `factor_db2`.`access` a
JOIN `factor_db2`.`user_module_access` u
  ON u.user_id = a.user_id
 AND u.brand_id = a.brand_id
 AND u.module_key = 'hrms'
 AND u.access_status IN ('suspended','removed','inactive')
SET a.module_access = JSON_REMOVE(
        a.module_access,
        JSON_UNQUOTE(JSON_SEARCH(a.module_access, 'one', 'hrms'))
    )
WHERE a.user_id = 6
  AND JSON_SEARCH(a.module_access, 'one', 'hrms') IS NOT NULL;

-- Merge ACTIVE user_module_access keys into access.module_access when missing
-- (skips suspended/removed/inactive). Uses a procedure for MySQL 8 safety.
DROP PROCEDURE IF EXISTS `factor_db2`.`sp_merge_active_uma_into_access`;
DELIMITER $$
CREATE PROCEDURE `factor_db2`.`sp_merge_active_uma_into_access`()
BEGIN
  DECLARE done INT DEFAULT 0;
  DECLARE v_user_id BIGINT UNSIGNED;
  DECLARE v_brand_id VARCHAR(60);
  DECLARE v_module_key VARCHAR(80);
  DECLARE cur CURSOR FOR
    SELECT DISTINCT user_id, brand_id,
           CASE WHEN module_key = 'dms' THEN 'documents' ELSE module_key END AS module_key
    FROM `factor_db2`.`user_module_access`
    WHERE access_status = 'active';
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;

  OPEN cur;
  read_loop: LOOP
    FETCH cur INTO v_user_id, v_brand_id, v_module_key;
    IF done = 1 THEN
      LEAVE read_loop;
    END IF;

    UPDATE `factor_db2`.`access`
    SET module_access = CASE
          WHEN JSON_SEARCH(module_access, 'one', v_module_key) IS NULL
            THEN JSON_ARRAY_APPEND(IFNULL(module_access, JSON_ARRAY()), '$', v_module_key)
          ELSE module_access
        END,
        updated_at = NOW()
    WHERE user_id = v_user_id
      AND brand_id = v_brand_id
      AND access_status = 'active';
  END LOOP;
  CLOSE cur;
END$$
DELIMITER ;

CALL `factor_db2`.`sp_merge_active_uma_into_access`();
DROP PROCEDURE IF EXISTS `factor_db2`.`sp_merge_active_uma_into_access`;

-- Ensure brand-wide active subscription exists for BR26W3Z5V8AD (demo continuity)
INSERT INTO `factor_db2`.`subscriptions`
  (`brand_id`, `branch_id`, `module_key`, `plan_code`, `modules_json`, `subscription_status`, `expires_at`)
SELECT 'BR26W3Z5V8AD', '', '', 'enterprise', NULL, 'active', DATE_ADD(NOW(), INTERVAL 1 YEAR)
WHERE NOT EXISTS (
  SELECT 1 FROM `factor_db2`.`subscriptions`
  WHERE brand_id = 'BR26W3Z5V8AD'
    AND (branch_id IS NULL OR branch_id = '')
    AND (module_key IS NULL OR module_key = '')
    AND subscription_status IN ('active','trial')
);

SET FOREIGN_KEY_CHECKS = 1;

-- Verification helpers (run manually):
-- SELECT user_id, brand_id, module_access FROM factor_db2.access WHERE user_id IN (6,177);
-- SELECT user_id, brand_id, module_key, access_status FROM factor_db2.user_module_access WHERE user_id IN (6,177) AND module_key='hrms';
