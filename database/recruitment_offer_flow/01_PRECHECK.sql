-- Recruitment Offer Flow governance migration: read-only precheck.
-- Target: MySQL 8 / database hrms_db.

SELECT DATABASE() AS connected_database, VERSION() AS mysql_version;

SELECT TABLE_NAME, TABLE_ROWS
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'hrms_db'
  AND TABLE_NAME IN (
    'hrms_recruitment_offers',
    'hrms_recruitment_offer_versions',
    'hrms_offer_letter_templates',
    'hrms_recruitment_communication_outbox',
    'hrms_recruitment_communication_attempts'
  )
ORDER BY TABLE_NAME;

SELECT TABLE_NAME, COLUMN_NAME
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'hrms_db'
  AND (
    (TABLE_NAME = 'hrms_recruitment_offers' AND COLUMN_NAME IN (
      'candidate_visible_terms','approval_version','material_change_reason',
      'approval_decided_by_user_id','approval_decided_at',
      'direct_hire_authorized_by_user_id','direct_hire_authorized_at',
      'direct_hire_previous_state','offer_template_version','offer_letter_pdf_hash'
    ))
    OR (TABLE_NAME = 'hrms_offer_letter_templates' AND COLUMN_NAME IN (
      'description','version_no','approval_status','approved_by_user_id',
      'approved_at','branch_id','employment_types_json'
    ))
    OR (TABLE_NAME = 'hrms_recruitment_offer_versions' AND COLUMN_NAME IN (
      'template_version','template_name_snapshot','merge_values_json',
      'terms_snapshot_json','pdf_sha256'
    ))
  )
ORDER BY TABLE_NAME, COLUMN_NAME;

SELECT brand_id, application_id, COUNT(*) AS active_offer_count
FROM hrms_db.hrms_recruitment_offers
WHERE offer_status IN ('draft','sent','accepted')
GROUP BY brand_id, application_id
HAVING COUNT(*) > 1;

SELECT id, brand_id, template_name, status, template_type, is_default
FROM hrms_db.hrms_offer_letter_templates
ORDER BY brand_id, id;

