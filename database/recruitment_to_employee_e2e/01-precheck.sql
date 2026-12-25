USE `hrms_db`;

SELECT VERSION() AS mysql_version, DATABASE() AS database_name, NOW() AS checked_at;

SELECT TABLE_NAME, ENGINE, TABLE_ROWS
FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('hrms_onboarding_ack_templates','hrms_onboarding_acknowledgements')
ORDER BY TABLE_NAME;

SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND (
    (TABLE_NAME = 'hrms_onboarding_ack_templates' AND COLUMN_NAME IN (
      'description','is_default','is_required','blocks_conversion','signature_mode',
      'applicable_employment_types_json','applicable_branch_ids_json','version_no',
      'effective_from','created_by_user_id','updated_by_user_id'
    ))
    OR
    (TABLE_NAME = 'hrms_onboarding_acknowledgements' AND COLUMN_NAME IN (
      'template_version_no','merge_values_json','snapshot_schema_version','signature_mode',
      'signature_method','evidence_hash','accepted_recorded_by_user_id','accepted_user_agent',
      'signed_file_original_name','signed_file_mime_type','signed_file_size_bytes',
      'signed_file_sha256','signed_uploaded_by_user_id','signed_uploaded_at',
      'candidate_token_hash','candidate_token_expires_at','candidate_token_used_at'
    ))
  )
ORDER BY TABLE_NAME, ORDINAL_POSITION;

SELECT COUNT(*) AS existing_template_count,
       SUM(brand_id = 0) AS existing_system_template_count,
       SUM(brand_id > 0) AS existing_brand_template_count
FROM `hrms_onboarding_ack_templates`;

SELECT COUNT(*) AS existing_acknowledgement_count,
       SUM(status IN ('accepted','signed_uploaded','waived','not_applicable')) AS resolved_acknowledgement_count
FROM `hrms_onboarding_acknowledgements`;

SELECT template_key, COUNT(*) AS rows_using_key
FROM `hrms_onboarding_ack_templates`
WHERE template_key IN (
  'starter_code_of_conduct','starter_confidentiality_nda','starter_information_security',
  'starter_data_privacy','starter_background_verification','starter_intellectual_property',
  'starter_asset_responsibility','starter_it_access','starter_remote_work',
  'starter_joining_declaration','starter_policy_statutory','starter_emergency_contact'
)
GROUP BY template_key
ORDER BY template_key;
