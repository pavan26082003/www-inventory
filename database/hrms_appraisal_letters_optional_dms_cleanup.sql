-- OPTIONAL cleanup — unused DMS-specific columns on appraisal letters
-- Only run after backup and after confirming Appraisals no longer reads these columns.
-- Does NOT drop DMS module tables (dms_documents etc. in erp_db).
-- Does NOT delete letter files.

-- Inspect first:
-- SELECT COLUMN_NAME FROM information_schema.COLUMNS
-- WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_appraisal_letters'
--   AND COLUMN_NAME IN ('dms_document_id','dms_version_id');

-- Uncomment to drop (after backup):
-- ALTER TABLE `hrms_appraisal_letters` DROP COLUMN `dms_document_id`;
-- ALTER TABLE `hrms_appraisal_letters` DROP COLUMN `dms_version_id`;

SELECT 'Optional DMS appraisal-letter column cleanup is documented; columns left in place by default.' AS note;
