-- Recruitment offer -> onboarding -> Employee Master precheck
-- Review-only. Safe read queries; no data changes.
USE `codex_recruitment_offer_full_20260726_2030`;

SELECT DATABASE() AS database_name, VERSION() AS mysql_version, NOW() AS checked_at;

SELECT required_table,
       CASE WHEN t.TABLE_NAME IS NULL THEN 'MISSING' ELSE 'PRESENT' END AS table_status
FROM (
    SELECT 'hrms_recruitment_offers' required_table UNION ALL
    SELECT 'hrms_recruitment_handoffs' UNION ALL
    SELECT 'hrms_onboarding_records' UNION ALL
    SELECT 'hrms_onboarding_tasks' UNION ALL
    SELECT 'hrms_onboarding_document_checklist' UNION ALL
    SELECT 'hrms_onboarding_document_requirements' UNION ALL
    SELECT 'hrms_recruitment_interviews' UNION ALL
    SELECT 'hrms_onboarding_acknowledgements' UNION ALL
    SELECT 'hrms_onboarding_asset_handovers' UNION ALL
    SELECT 'hrms_positions' UNION ALL
    SELECT 'hrms_position_seats' UNION ALL
    SELECT 'hrms_employee_position_assignments' UNION ALL
    SELECT 'hrms_workforce_authority' UNION ALL
    SELECT 'hrms_permissions'
) required
LEFT JOIN INFORMATION_SCHEMA.TABLES t
  ON t.TABLE_SCHEMA = DATABASE() AND t.TABLE_NAME = required.required_table
ORDER BY required_table;

SELECT 'accepted_offers_without_handoff' AS exception_key, COUNT(*) AS exception_count
FROM hrms_recruitment_offers o
LEFT JOIN hrms_recruitment_handoffs h ON h.brand_id = o.brand_id AND h.offer_id = o.id
WHERE o.offer_status = 'accepted' AND h.id IS NULL
UNION ALL
SELECT 'handoffs_without_onboarding', COUNT(*)
FROM hrms_recruitment_handoffs h
LEFT JOIN hrms_onboarding_records n ON n.brand_id = h.brand_id AND n.offer_id = h.offer_id
WHERE n.id IS NULL
UNION ALL
SELECT 'duplicate_onboarding_by_offer', COUNT(*)
FROM (
    SELECT brand_id, offer_id
    FROM hrms_onboarding_records
    WHERE offer_id IS NOT NULL
    GROUP BY brand_id, offer_id
    HAVING COUNT(*) > 1
) duplicates
UNION ALL
SELECT 'onboarding_without_accepted_offer', COUNT(*)
FROM hrms_onboarding_records n
LEFT JOIN hrms_recruitment_offers o ON o.brand_id = n.brand_id AND o.id = n.offer_id
WHERE n.onboarding_type = 'candidate_joining'
  AND (o.id IS NULL OR o.offer_status <> 'accepted')
UNION ALL
SELECT 'offer_lineage_mismatch', COUNT(*)
FROM hrms_recruitment_offers o
LEFT JOIN hrms_recruitment_candidates c ON c.id = o.candidate_id
LEFT JOIN hrms_recruitment_applications a ON a.id = o.application_id
LEFT JOIN hrms_recruitment_jobs j ON j.id = o.job_id
WHERE c.id IS NULL OR a.id IS NULL OR j.id IS NULL
   OR c.brand_id <> o.brand_id OR a.brand_id <> o.brand_id OR j.brand_id <> o.brand_id
   OR a.candidate_id <> o.candidate_id OR a.job_id <> o.job_id
UNION ALL
SELECT 'converted_onboarding_missing_identity', COUNT(*)
FROM hrms_onboarding_records n
LEFT JOIN hrms_users u ON u.id = COALESCE(n.converted_user_id, n.user_id) AND u.brand_id = n.brand_id
WHERE n.onboarding_status = 'completed'
  AND (u.id IS NULL OR u.factor_user_id IS NULL OR u.external_user_id IS NULL)
UNION ALL
SELECT 'duplicate_factor_identity_in_brand', COUNT(*)
FROM (
    SELECT brand_id, factor_user_id
    FROM hrms_users
    WHERE factor_user_id IS NOT NULL
    GROUP BY brand_id, factor_user_id
    HAVING COUNT(*) > 1
) duplicate_identity
UNION ALL
SELECT 'required_documents_unverified', COUNT(*)
FROM hrms_onboarding_document_checklist c
INNER JOIN hrms_onboarding_records n ON n.id = c.onboarding_id
INNER JOIN hrms_onboarding_document_requirements r
  ON r.brand_id = n.brand_id AND r.document_type_id = c.document_type_id AND r.is_active = 1
WHERE r.is_required = 1
  AND (c.requirement_status IN ('missing','resubmission_required') OR c.verification_status <> 'verified')
UNION ALL
SELECT 'document_checklist_without_active_requirement', COUNT(*)
FROM hrms_onboarding_document_checklist c
INNER JOIN hrms_onboarding_records n ON n.id = c.onboarding_id
LEFT JOIN hrms_onboarding_document_requirements r
  ON r.brand_id = n.brand_id AND r.document_type_id = c.document_type_id AND r.is_active = 1
WHERE r.id IS NULL
UNION ALL
SELECT 'acknowledgements_unresolved', COUNT(*)
FROM hrms_onboarding_acknowledgements
WHERE status NOT IN ('accepted', 'signed_uploaded', 'waived', 'not_applicable', 'cancelled')
UNION ALL
SELECT 'orphan_document_checklist', COUNT(*)
FROM hrms_onboarding_document_checklist c
LEFT JOIN hrms_onboarding_records n ON n.id = c.onboarding_id
WHERE n.id IS NULL;

SELECT o.id AS offer_id, o.brand_id, o.application_id, o.candidate_id, o.job_id,
       o.offer_status, o.approval_status, o.joining_date,
       h.id AS handoff_id, n.id AS onboarding_id, n.onboarding_status
FROM hrms_recruitment_offers o
LEFT JOIN hrms_recruitment_handoffs h ON h.brand_id = o.brand_id AND h.offer_id = o.id
LEFT JOIN hrms_onboarding_records n ON n.brand_id = o.brand_id AND n.offer_id = o.id
WHERE o.offer_status = 'accepted'
ORDER BY o.brand_id, o.id;

SELECT n.id AS onboarding_id, n.brand_id, n.offer_id, n.candidate_id, n.application_id,
       n.onboarding_status, n.main_user_id, n.converted_user_id, o.offer_status
FROM hrms_onboarding_records n
LEFT JOIN hrms_recruitment_offers o ON o.brand_id = n.brand_id AND o.id = n.offer_id
WHERE n.onboarding_type = 'candidate_joining'
  AND (o.id IS NULL OR o.offer_status <> 'accepted')
ORDER BY n.brand_id, n.id;

SELECT j.id AS job_id, j.brand_id, j.job_code, j.job_title, j.hiring_request_id
FROM hrms_recruitment_jobs j
LEFT JOIN hrms_hiring_requests r ON r.id = j.hiring_request_id AND r.brand_id = j.brand_id
WHERE j.hiring_request_id IS NOT NULL AND r.id IS NULL
ORDER BY j.brand_id, j.id;

SELECT b.id AS brand_id, b.brand_name,
       COALESCE(a.authority_source, 'legacy_headcount') AS workforce_authority
FROM hrms_brands b
LEFT JOIN hrms_workforce_authority a ON a.brand_id = b.id
ORDER BY b.id;

SELECT COUNT(*) AS dms_required_checklist_rows,
       SUM(dms_document_id IS NOT NULL) AS checklist_rows_with_dms_document
FROM hrms_onboarding_document_checklist;

-- Stop condition before 02-apply.sql:
-- 1. Every required table must be PRESENT.
-- 2. duplicate_onboarding_by_offer must be zero before unique indexes are added.
-- 3. Review every other exception. 02-apply.sql deliberately does not repair it.
