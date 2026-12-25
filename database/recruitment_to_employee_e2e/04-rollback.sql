USE `hrms_db`;

-- Deliberately guarded because dropping evidence columns can destroy audit data.
-- Review the precheck and set this only in a controlled rollback window:
-- SET @ALLOW_RECRUIT_E2E_SCHEMA_ROLLBACK = 1;

DELIMITER $$
DROP PROCEDURE IF EXISTS `recruit_e2e_guarded_rollback`$$
CREATE PROCEDURE `recruit_e2e_guarded_rollback`()
BEGIN
  IF COALESCE(@ALLOW_RECRUIT_E2E_SCHEMA_ROLLBACK, 0) <> 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Rollback refused. Set @ALLOW_RECRUIT_E2E_SCHEMA_ROLLBACK=1 only after review.';
  END IF;
  IF EXISTS (
    SELECT 1 FROM `hrms_onboarding_acknowledgements`
    WHERE snapshot_schema_version >= 2 OR evidence_hash IS NOT NULL OR signed_file_sha256 IS NOT NULL OR candidate_token_hash IS NOT NULL
  ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Rollback refused: governed acknowledgement evidence exists.';
  END IF;

  DELETE t FROM `hrms_onboarding_ack_templates` t
  LEFT JOIN `hrms_onboarding_acknowledgements` a ON a.template_id = t.id
  WHERE t.brand_id = 0 AND t.template_key LIKE 'starter\_%' AND a.id IS NULL;

  ALTER TABLE `hrms_onboarding_acknowledgements`
    DROP COLUMN `candidate_token_used_at`, DROP COLUMN `candidate_token_expires_at`, DROP COLUMN `candidate_token_hash`,
    DROP COLUMN `signed_uploaded_at`, DROP COLUMN `signed_uploaded_by_user_id`, DROP COLUMN `signed_file_sha256`,
    DROP COLUMN `signed_file_size_bytes`, DROP COLUMN `signed_file_mime_type`, DROP COLUMN `signed_file_original_name`,
    DROP COLUMN `accepted_user_agent`, DROP COLUMN `accepted_recorded_by_user_id`, DROP COLUMN `evidence_hash`,
    DROP COLUMN `signature_method`, DROP COLUMN `signature_mode`, DROP COLUMN `snapshot_schema_version`,
    DROP COLUMN `merge_values_json`, DROP COLUMN `template_version_no`;

  ALTER TABLE `hrms_onboarding_ack_templates`
    DROP COLUMN `updated_by_user_id`, DROP COLUMN `created_by_user_id`, DROP COLUMN `effective_from`,
    DROP COLUMN `version_no`, DROP COLUMN `applicable_branch_ids_json`, DROP COLUMN `applicable_employment_types_json`,
    DROP COLUMN `signature_mode`, DROP COLUMN `blocks_conversion`, DROP COLUMN `is_required`,
    DROP COLUMN `is_default`, DROP COLUMN `description`;
END$$
CALL `recruit_e2e_guarded_rollback`()$$
DROP PROCEDURE IF EXISTS `recruit_e2e_guarded_rollback`$$
DELIMITER ;
