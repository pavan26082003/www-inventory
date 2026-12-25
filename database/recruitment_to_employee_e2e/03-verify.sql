USE `hrms_db`;

SELECT COUNT(*) AS required_template_columns_present
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_onboarding_ack_templates'
  AND COLUMN_NAME IN ('description','is_default','is_required','blocks_conversion','signature_mode','applicable_employment_types_json','applicable_branch_ids_json','version_no','effective_from','created_by_user_id','updated_by_user_id');

SELECT COUNT(*) AS required_instance_columns_present
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hrms_onboarding_acknowledgements'
  AND COLUMN_NAME IN ('template_version_no','merge_values_json','snapshot_schema_version','signature_mode','signature_method','evidence_hash','accepted_recorded_by_user_id','accepted_user_agent','signed_file_original_name','signed_file_mime_type','signed_file_size_bytes','signed_file_sha256','signed_uploaded_by_user_id','signed_uploaded_at','candidate_token_hash','candidate_token_expires_at','candidate_token_used_at');

SELECT COUNT(*) AS starter_templates_present,
       SUM(is_required = 1 AND blocks_conversion = 1) AS required_blocking_starters,
       SUM(is_required = 0 AND blocks_conversion = 0) AS optional_or_conditional_starters
FROM `hrms_onboarding_ack_templates`
WHERE brand_id = 0 AND template_key LIKE 'starter\_%';

SELECT template_key, template_name, template_type, status, is_required, blocks_conversion,
       signature_mode, version_no, effective_from, sort_order
FROM `hrms_onboarding_ack_templates`
WHERE brand_id = 0 AND template_key LIKE 'starter\_%'
ORDER BY sort_order, id;

SELECT COUNT(*) AS invalid_blocking_defaults
FROM `hrms_onboarding_ack_templates`
WHERE blocks_conversion = 1 AND is_required = 0;

SELECT COUNT(*) AS invalid_signature_modes
FROM `hrms_onboarding_ack_templates`
WHERE signature_mode NOT IN ('candidate_portal','witnessed_acceptance','signed_upload','portal_or_upload','witnessed_or_upload','none');

SELECT COUNT(*) AS damaged_starter_template_encoding
FROM `hrms_onboarding_ack_templates`
WHERE brand_id = 0
  AND template_key LIKE 'starter\_%'
  AND body_html LIKE '%starter template ??? subject%';
