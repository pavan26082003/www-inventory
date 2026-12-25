-- Review-only rollback. Refuses to discard delivery evidence.
USE hrms_db;

DELIMITER $$
DROP PROCEDURE IF EXISTS rc_rollback_recruitment_outbox$$
CREATE PROCEDURE rc_rollback_recruitment_outbox()
BEGIN
  DECLARE outbox_rows BIGINT DEFAULT 0;
  DECLARE attempt_rows BIGINT DEFAULT 0;
  SELECT COUNT(*) INTO outbox_rows FROM hrms_recruitment_communication_outbox;
  SELECT COUNT(*) INTO attempt_rows FROM hrms_recruitment_communication_attempts;
  IF outbox_rows <> 0 OR attempt_rows <> 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Rollback refused: export and review Recruitment communication evidence first.';
  END IF;
END$$
DELIMITER ;
CALL rc_rollback_recruitment_outbox();
DROP PROCEDURE rc_rollback_recruitment_outbox;

DROP TABLE hrms_recruitment_communication_attempts;
DROP TABLE hrms_recruitment_communication_outbox;

ALTER TABLE hrms_recruitment_communication_templates
  DROP KEY idx_hrms_recruitment_comm_dispatch,
  DROP COLUMN candidate_visible,
  DROP COLUMN internal_only,
  DROP COLUMN retry_delay_minutes,
  DROP COLUMN max_attempts,
  DROP COLUMN bcc_rules_json,
  DROP COLUMN cc_rules_json,
  DROP COLUMN employment_type_filter_json,
  DROP COLUMN branch_filter_json,
  DROP COLUMN job_filter_json,
  DROP COLUMN stage_filter_json,
  DROP COLUMN delay_minutes,
  DROP COLUMN send_immediately,
  DROP COLUMN recruiter_email_enabled,
  DROP COLUMN panel_email_enabled,
  DROP COLUMN candidate_email_enabled,
  DROP COLUMN version_no;

-- Seeded template rows are retained because Setup content is business configuration.
-- Archive or delete them separately only after a brand-owner review.
