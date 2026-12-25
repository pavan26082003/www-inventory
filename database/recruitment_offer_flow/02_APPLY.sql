-- Recruitment Offer Flow governance migration.
-- This script is idempotent. MySQL DDL performs implicit commits; take the
-- documented backup before execution and use 04_ROLLBACK.sql only after review.

DELIMITER //
DROP PROCEDURE IF EXISTS hrms_db.sp_recruit_offer_add_column//
CREATE PROCEDURE hrms_db.sp_recruit_offer_add_column(
    IN p_table VARCHAR(80),
    IN p_column VARCHAR(80),
    IN p_definition TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = 'hrms_db' AND TABLE_NAME = p_table AND COLUMN_NAME = p_column
    ) THEN
        SET @ddl = CONCAT('ALTER TABLE `hrms_db`.`', p_table, '` ADD COLUMN `', p_column, '` ', p_definition);
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END//

CALL hrms_db.sp_recruit_offer_add_column('hrms_offer_letter_templates','description','VARCHAR(500) NULL AFTER `template_type`')//
CALL hrms_db.sp_recruit_offer_add_column('hrms_offer_letter_templates','version_no','INT UNSIGNED NOT NULL DEFAULT 1 AFTER `description`')//
CALL hrms_db.sp_recruit_offer_add_column('hrms_offer_letter_templates','approval_status','ENUM(''draft'',''pending'',''approved'',''rejected'') NOT NULL DEFAULT ''approved'' AFTER `version_no`')//
CALL hrms_db.sp_recruit_offer_add_column('hrms_offer_letter_templates','approved_by_user_id','BIGINT UNSIGNED NULL AFTER `approval_status`')//
CALL hrms_db.sp_recruit_offer_add_column('hrms_offer_letter_templates','approved_at','DATETIME NULL AFTER `approved_by_user_id`')//
CALL hrms_db.sp_recruit_offer_add_column('hrms_offer_letter_templates','branch_id','BIGINT UNSIGNED NULL AFTER `approved_at`')//
CALL hrms_db.sp_recruit_offer_add_column('hrms_offer_letter_templates','employment_types_json','LONGTEXT NULL AFTER `branch_id`')//

CALL hrms_db.sp_recruit_offer_add_column('hrms_recruitment_offers','candidate_visible_terms','TEXT NULL AFTER `notes`')//
CALL hrms_db.sp_recruit_offer_add_column('hrms_recruitment_offers','approval_version','INT UNSIGNED NOT NULL DEFAULT 0 AFTER `approval_status`')//
CALL hrms_db.sp_recruit_offer_add_column('hrms_recruitment_offers','material_change_reason','TEXT NULL AFTER `approval_reason`')//
CALL hrms_db.sp_recruit_offer_add_column('hrms_recruitment_offers','approval_decided_by_user_id','BIGINT UNSIGNED NULL AFTER `approved_at`')//
CALL hrms_db.sp_recruit_offer_add_column('hrms_recruitment_offers','approval_decided_at','DATETIME NULL AFTER `approval_decided_by_user_id`')//
CALL hrms_db.sp_recruit_offer_add_column('hrms_recruitment_offers','direct_hire_authorized_by_user_id','BIGINT UNSIGNED NULL AFTER `direct_hire_reason`')//
CALL hrms_db.sp_recruit_offer_add_column('hrms_recruitment_offers','direct_hire_authorized_at','DATETIME NULL AFTER `direct_hire_authorized_by_user_id`')//
CALL hrms_db.sp_recruit_offer_add_column('hrms_recruitment_offers','direct_hire_previous_state','VARCHAR(40) NULL AFTER `direct_hire_authorized_at`')//
CALL hrms_db.sp_recruit_offer_add_column('hrms_recruitment_offers','offer_template_version','INT UNSIGNED NOT NULL DEFAULT 1 AFTER `offer_template_id`')//
CALL hrms_db.sp_recruit_offer_add_column('hrms_recruitment_offers','offer_letter_pdf_hash','CHAR(64) NULL AFTER `offer_letter_path`')//

CALL hrms_db.sp_recruit_offer_add_column('hrms_recruitment_offer_versions','template_version','INT UNSIGNED NOT NULL DEFAULT 1 AFTER `template_id`')//
CALL hrms_db.sp_recruit_offer_add_column('hrms_recruitment_offer_versions','template_name_snapshot','VARCHAR(180) NULL AFTER `template_version`')//
CALL hrms_db.sp_recruit_offer_add_column('hrms_recruitment_offer_versions','merge_values_json','LONGTEXT NULL AFTER `letter_html`')//
CALL hrms_db.sp_recruit_offer_add_column('hrms_recruitment_offer_versions','terms_snapshot_json','LONGTEXT NULL AFTER `merge_values_json`')//
CALL hrms_db.sp_recruit_offer_add_column('hrms_recruitment_offer_versions','pdf_sha256','CHAR(64) NULL AFTER `document_path`')//

DROP PROCEDURE IF EXISTS hrms_db.sp_recruit_offer_add_column//
DELIMITER ;

START TRANSACTION;

UPDATE hrms_db.hrms_offer_letter_templates
SET approval_status = 'approved',
    version_no = GREATEST(1, version_no),
    approved_by_user_id = COALESCE(approved_by_user_id, created_by_user_id),
    approved_at = COALESCE(approved_at, created_at)
WHERE status = 'active'
  AND approval_status <> 'approved';

UPDATE hrms_db.hrms_recruitment_offers o
LEFT JOIN hrms_db.hrms_offer_letter_templates t
  ON t.brand_id = o.brand_id AND t.id = o.offer_template_id
SET o.offer_template_version = COALESCE(t.version_no, 1),
    o.approval_decided_by_user_id = CASE
      WHEN o.approval_status IN ('approved','rejected') THEN COALESCE(o.approval_decided_by_user_id, o.approved_by_user_id)
      ELSE o.approval_decided_by_user_id END,
    o.approval_decided_at = CASE
      WHEN o.approval_status IN ('approved','rejected') THEN COALESCE(o.approval_decided_at, o.approved_at, o.updated_at)
      ELSE o.approval_decided_at END,
    o.direct_hire_authorized_by_user_id = CASE
      WHEN o.direct_hire_override = 1 THEN COALESCE(o.direct_hire_authorized_by_user_id, o.created_by_user_id)
      ELSE o.direct_hire_authorized_by_user_id END,
    o.direct_hire_authorized_at = CASE
      WHEN o.direct_hire_override = 1 THEN COALESCE(o.direct_hire_authorized_at, o.created_at)
      ELSE o.direct_hire_authorized_at END,
    o.direct_hire_previous_state = CASE
      WHEN o.direct_hire_override = 1 THEN COALESCE(o.direct_hire_previous_state, 'legacy_unrecorded')
      ELSE o.direct_hire_previous_state END;

UPDATE hrms_db.hrms_recruitment_offer_versions v
LEFT JOIN hrms_db.hrms_offer_letter_templates t
  ON t.brand_id = v.brand_id AND t.id = v.template_id
SET v.template_version = COALESCE(t.version_no, 1),
    v.template_name_snapshot = COALESCE(v.template_name_snapshot, t.template_name);

COMMIT;

