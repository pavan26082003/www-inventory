-- Recruitment Offer Flow governance migration verification.

SELECT COUNT(*) AS missing_required_columns
FROM (
    SELECT 'hrms_recruitment_offers' table_name, 'candidate_visible_terms' column_name UNION ALL
    SELECT 'hrms_recruitment_offers','approval_version' UNION ALL
    SELECT 'hrms_recruitment_offers','material_change_reason' UNION ALL
    SELECT 'hrms_recruitment_offers','approval_decided_by_user_id' UNION ALL
    SELECT 'hrms_recruitment_offers','approval_decided_at' UNION ALL
    SELECT 'hrms_recruitment_offers','direct_hire_authorized_by_user_id' UNION ALL
    SELECT 'hrms_recruitment_offers','direct_hire_authorized_at' UNION ALL
    SELECT 'hrms_recruitment_offers','direct_hire_previous_state' UNION ALL
    SELECT 'hrms_recruitment_offers','offer_template_version' UNION ALL
    SELECT 'hrms_recruitment_offers','offer_letter_pdf_hash' UNION ALL
    SELECT 'hrms_offer_letter_templates','description' UNION ALL
    SELECT 'hrms_offer_letter_templates','version_no' UNION ALL
    SELECT 'hrms_offer_letter_templates','approval_status' UNION ALL
    SELECT 'hrms_offer_letter_templates','approved_by_user_id' UNION ALL
    SELECT 'hrms_offer_letter_templates','approved_at' UNION ALL
    SELECT 'hrms_offer_letter_templates','branch_id' UNION ALL
    SELECT 'hrms_offer_letter_templates','employment_types_json' UNION ALL
    SELECT 'hrms_recruitment_offer_versions','template_version' UNION ALL
    SELECT 'hrms_recruitment_offer_versions','template_name_snapshot' UNION ALL
    SELECT 'hrms_recruitment_offer_versions','merge_values_json' UNION ALL
    SELECT 'hrms_recruitment_offer_versions','terms_snapshot_json' UNION ALL
    SELECT 'hrms_recruitment_offer_versions','pdf_sha256'
) required
LEFT JOIN information_schema.COLUMNS c
  ON c.TABLE_SCHEMA = 'hrms_db'
 AND c.TABLE_NAME = required.table_name
 AND c.COLUMN_NAME = required.column_name
WHERE c.COLUMN_NAME IS NULL;

SELECT COUNT(*) AS selectable_template_governance_failures
FROM hrms_db.hrms_offer_letter_templates
WHERE status = 'active'
  AND (approval_status <> 'approved' OR version_no < 1);

SELECT COUNT(*) AS invalid_direct_override_audit_rows
FROM hrms_db.hrms_recruitment_offers
WHERE direct_hire_override = 1
  AND (direct_hire_reason IS NULL OR direct_hire_authorized_at IS NULL);

SELECT COUNT(*) AS invalid_generated_snapshot_rows
FROM hrms_db.hrms_recruitment_offers
WHERE offer_letter_generated_at IS NOT NULL
  AND (offer_letter_html IS NULL OR final_snapshot_hash IS NULL OR offer_letter_path IS NULL);

