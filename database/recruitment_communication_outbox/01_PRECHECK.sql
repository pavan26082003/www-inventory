-- Read-only precheck for the Recruitment communication outbox migration.
USE hrms_db;

SELECT @@version AS mysql_version, NOW() AS checked_at;

SELECT TABLE_NAME
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
    'hrms_recruitment_communication_templates',
    'hrms_recruitment_communication_outbox',
    'hrms_recruitment_communication_attempts'
  )
ORDER BY TABLE_NAME;

SELECT COLUMN_NAME
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'hrms_recruitment_communication_templates'
  AND COLUMN_NAME IN (
    'version_no','candidate_email_enabled','panel_email_enabled','recruiter_email_enabled',
    'send_immediately','delay_minutes','stage_filter_json','job_filter_json','branch_filter_json',
    'employment_type_filter_json','cc_rules_json','bcc_rules_json','max_attempts',
    'retry_delay_minutes','internal_only','candidate_visible'
  )
ORDER BY COLUMN_NAME;

SELECT COUNT(*) AS active_brands FROM hrms_brands WHERE status = 'active';
SELECT brand_id, event_key, status, COUNT(*) AS templates
FROM hrms_recruitment_communication_templates
GROUP BY brand_id, event_key, status
ORDER BY brand_id, event_key, status;
