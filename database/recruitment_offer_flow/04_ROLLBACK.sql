-- Recruitment Offer Flow governance migration rollback.
-- WARNING: review and export the affected columns before running. Dropping
-- columns discards governance metadata created after 02_APPLY.sql.

DELIMITER //
DROP PROCEDURE IF EXISTS hrms_db.sp_recruit_offer_drop_column//
CREATE PROCEDURE hrms_db.sp_recruit_offer_drop_column(IN p_table VARCHAR(80), IN p_column VARCHAR(80))
BEGIN
    IF EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = 'hrms_db' AND TABLE_NAME = p_table AND COLUMN_NAME = p_column
    ) THEN
        SET @ddl = CONCAT('ALTER TABLE `hrms_db`.`', p_table, '` DROP COLUMN `', p_column, '`');
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END//

CALL hrms_db.sp_recruit_offer_drop_column('hrms_recruitment_offer_versions','pdf_sha256')//
CALL hrms_db.sp_recruit_offer_drop_column('hrms_recruitment_offer_versions','terms_snapshot_json')//
CALL hrms_db.sp_recruit_offer_drop_column('hrms_recruitment_offer_versions','merge_values_json')//
CALL hrms_db.sp_recruit_offer_drop_column('hrms_recruitment_offer_versions','template_name_snapshot')//
CALL hrms_db.sp_recruit_offer_drop_column('hrms_recruitment_offer_versions','template_version')//

CALL hrms_db.sp_recruit_offer_drop_column('hrms_recruitment_offers','offer_letter_pdf_hash')//
CALL hrms_db.sp_recruit_offer_drop_column('hrms_recruitment_offers','offer_template_version')//
CALL hrms_db.sp_recruit_offer_drop_column('hrms_recruitment_offers','direct_hire_previous_state')//
CALL hrms_db.sp_recruit_offer_drop_column('hrms_recruitment_offers','direct_hire_authorized_at')//
CALL hrms_db.sp_recruit_offer_drop_column('hrms_recruitment_offers','direct_hire_authorized_by_user_id')//
CALL hrms_db.sp_recruit_offer_drop_column('hrms_recruitment_offers','approval_decided_at')//
CALL hrms_db.sp_recruit_offer_drop_column('hrms_recruitment_offers','approval_decided_by_user_id')//
CALL hrms_db.sp_recruit_offer_drop_column('hrms_recruitment_offers','material_change_reason')//
CALL hrms_db.sp_recruit_offer_drop_column('hrms_recruitment_offers','approval_version')//
CALL hrms_db.sp_recruit_offer_drop_column('hrms_recruitment_offers','candidate_visible_terms')//

CALL hrms_db.sp_recruit_offer_drop_column('hrms_offer_letter_templates','employment_types_json')//
CALL hrms_db.sp_recruit_offer_drop_column('hrms_offer_letter_templates','branch_id')//
CALL hrms_db.sp_recruit_offer_drop_column('hrms_offer_letter_templates','approved_at')//
CALL hrms_db.sp_recruit_offer_drop_column('hrms_offer_letter_templates','approved_by_user_id')//
CALL hrms_db.sp_recruit_offer_drop_column('hrms_offer_letter_templates','approval_status')//
CALL hrms_db.sp_recruit_offer_drop_column('hrms_offer_letter_templates','version_no')//
CALL hrms_db.sp_recruit_offer_drop_column('hrms_offer_letter_templates','description')//

DROP PROCEDURE IF EXISTS hrms_db.sp_recruit_offer_drop_column//
DELIMITER ;
