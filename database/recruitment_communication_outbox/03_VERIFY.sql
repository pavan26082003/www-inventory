USE hrms_db;

SELECT COUNT(*) AS outbox_tables_present, 2 AS expected
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('hrms_recruitment_communication_outbox','hrms_recruitment_communication_attempts');

SELECT COUNT(*) AS configuration_columns_present, 16 AS expected
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'hrms_recruitment_communication_templates'
  AND COLUMN_NAME IN (
    'version_no','candidate_email_enabled','panel_email_enabled','recruiter_email_enabled',
    'send_immediately','delay_minutes','stage_filter_json','job_filter_json','branch_filter_json',
    'employment_type_filter_json','cc_rules_json','bcc_rules_json','max_attempts',
    'retry_delay_minutes','internal_only','candidate_visible'
  );

SELECT b.id brand_id,b.brand_name,COUNT(DISTINCT t.event_key) configured_events,20 expected_events
FROM hrms_brands b
LEFT JOIN hrms_recruitment_communication_templates t ON t.brand_id=b.id AND t.status<>'archived'
WHERE b.status='active'
GROUP BY b.id,b.brand_name
ORDER BY b.id;

SELECT event_key,COUNT(*) active_brand_configs
FROM hrms_recruitment_communication_templates
WHERE status<>'archived'
GROUP BY event_key
ORDER BY event_key;
