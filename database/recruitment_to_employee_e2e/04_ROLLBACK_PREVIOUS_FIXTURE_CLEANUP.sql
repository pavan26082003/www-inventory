-- Run from C:\Program Files\Ampps\www with the MySQL client so SOURCE paths resolve.
-- The referenced INSERT-only files were exported before cleanup and contain exact IDs.
USE `hrms_db`;

DELIMITER $$
DROP PROCEDURE IF EXISTS `recruit_previous_fixture_restore_guard`$$
CREATE PROCEDURE `recruit_previous_fixture_restore_guard`()
BEGIN
  IF (SELECT COUNT(*) FROM hrms_recruitment_jobs WHERE id IN (18,19,20)) > 0
     OR (SELECT COUNT(*) FROM hrms_hiring_requests WHERE id IN (19,20)) > 0
     OR (SELECT COUNT(*) FROM hrms_public_form_links WHERE id IN (54,55,56,57,58)) > 0
     OR (SELECT COUNT(*) FROM hrms_talent_job_source_links WHERE id IN (21,22,23,24,25)) > 0
     OR (SELECT COUNT(*) FROM hrms_talent_activity_timeline WHERE (id BETWEEN 120 AND 142) OR (id BETWEEN 152 AND 217)) > 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Rollback blocked: one or more archived fixture IDs now exist.';
  END IF;
END$$
DELIMITER ;
CALL `recruit_previous_fixture_restore_guard`();
DROP PROCEDURE IF EXISTS `recruit_previous_fixture_restore_guard`;

START TRANSACTION;
SOURCE database/recruitment_to_employee_e2e/previous_fixture_rollback_data/02-hiring-requests.sql;
SOURCE database/recruitment_to_employee_e2e/previous_fixture_rollback_data/01-jobs.sql;
SOURCE database/recruitment_to_employee_e2e/previous_fixture_rollback_data/03-public-form-links.sql;
SOURCE database/recruitment_to_employee_e2e/previous_fixture_rollback_data/04-source-links.sql;
SOURCE database/recruitment_to_employee_e2e/previous_fixture_rollback_data/05-timeline.sql;
COMMIT;

SELECT
  (SELECT COUNT(*) FROM hrms_recruitment_jobs WHERE id IN (18,19,20)) AS restored_jobs,
  (SELECT COUNT(*) FROM hrms_hiring_requests WHERE id IN (19,20)) AS restored_requests,
  (SELECT COUNT(*) FROM hrms_public_form_links WHERE id IN (54,55,56,57,58)) AS restored_form_links,
  (SELECT COUNT(*) FROM hrms_talent_job_source_links WHERE id IN (21,22,23,24,25)) AS restored_source_links,
  (SELECT COUNT(*) FROM hrms_talent_activity_timeline WHERE (id BETWEEN 120 AND 142) OR (id BETWEEN 152 AND 217)) AS restored_timeline_rows;

