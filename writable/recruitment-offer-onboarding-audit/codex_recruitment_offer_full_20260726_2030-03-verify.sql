-- Recruitment offer -> onboarding -> Employee Master schema verification
-- Review-only. Run after an approved 02-apply.sql in the target environment.
USE `codex_recruitment_offer_full_20260726_2030`;

SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND (
       (TABLE_NAME = 'hrms_recruitment_offers' AND COLUMN_NAME IN
        ('workforce_authority','offered_position_id','offered_seat_id','currency_code','offer_version','approved_snapshot_hash',
         'final_snapshot_hash','offer_letter_path','response_token_hash','response_token_expires_at',
         'candidate_response_snapshot_hash','candidate_response_ip','candidate_response_user_agent_hash','last_delivery_status'))
    OR (TABLE_NAME = 'hrms_recruitment_handoffs' AND COLUMN_NAME IN
        ('workforce_authority','onboarding_id','position_id','seat_id','offer_snapshot_hash','idempotency_key','employee_id'))
    OR (TABLE_NAME = 'hrms_onboarding_records' AND COLUMN_NAME IN
        ('handoff_id','job_id','workforce_authority','position_id','seat_id','erp_user_id','identity_verified_at','readiness_approved_at',
         'conversion_idempotency_key','blocking_exception'))
    OR (TABLE_NAME = 'hrms_onboarding_tasks' AND COLUMN_NAME IN
        ('is_required','blocks_conversion','can_defer','waived_by_user_id','waiver_reason'))
    OR (TABLE_NAME = 'hrms_onboarding_document_checklist' AND COLUMN_NAME IN
        ('brand_id','requirement_id','is_required','blocks_conversion','storage_driver','local_current_version_id','reviewed_by_user_id','reviewed_at','review_note','replacement_reason'))
    OR (TABLE_NAME = 'hrms_onboarding_acknowledgements' AND COLUMN_NAME IN
        ('is_required','blocks_conversion','snapshot_hash','waived_by_user_id','waiver_reason'))
    OR (TABLE_NAME = 'hrms_onboarding_asset_handovers' AND COLUMN_NAME IN
        ('is_required','blocks_conversion','may_defer','responsible_user_id','completion_evidence'))
    OR (TABLE_NAME = 'hrms_recruitment_interviews' AND COLUMN_NAME IN
        ('interview_end_at','timezone'))
  )
ORDER BY TABLE_NAME, ORDINAL_POSITION;

SELECT TABLE_NAME, ENGINE, TABLE_COLLATION
FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('hrms_recruitment_offer_versions','hrms_onboarding_document_versions');

SELECT COUNT(*) AS immutable_offer_versions,
       COUNT(DISTINCT CONCAT(brand_id, ':', offer_id, ':', version_no)) AS unique_offer_versions
FROM hrms_recruitment_offer_versions;

SELECT COUNT(*) AS secure_onboarding_document_versions,
       COUNT(DISTINCT CONCAT(brand_id, ':', onboarding_id, ':', checklist_id, ':', version_no)) AS unique_document_versions,
       SUM(sha256_hash NOT REGEXP '^[a-f0-9]{64}$') AS invalid_document_hashes
FROM hrms_onboarding_document_versions;

SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE,
       GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS indexed_columns
FROM INFORMATION_SCHEMA.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND INDEX_NAME IN (
      'idx_hrms_offer_position','idx_hrms_offer_seat','uq_hrms_offer_response_token',
      'uq_hrms_handoff_onboarding','uq_hrms_handoff_idempotency',
      'uq_hrms_onboarding_offer_brand','uq_hrms_onboarding_handoff_brand',
      'uq_hrms_onboarding_conversion_key','idx_hrms_onb_doc_brand_case'
  )
GROUP BY TABLE_NAME, INDEX_NAME, NON_UNIQUE
ORDER BY TABLE_NAME, INDEX_NAME;

SELECT permission_key, status
FROM hrms_permissions
WHERE permission_key IN (
    'recruitment.onboarding.view',
    'recruitment.onboarding.manage',
    'recruitment.onboarding.documents.verify',
    'recruitment.onboarding.identity.verify',
    'recruitment.onboarding.acknowledgements.manage',
    'recruitment.onboarding.handovers.manage',
    'recruitment.onboarding.readiness.approve',
    'recruitment.onboarding.convert',
    'recruitment.onboarding.waive',
    'recruitment.communications.retry'
)
ORDER BY permission_key;

SELECT 'accepted_offer_missing_governed_lineage' AS exception_key, COUNT(*) AS exception_count
FROM hrms_recruitment_offers
WHERE offer_status = 'accepted'
  AND (final_snapshot_hash IS NULL
       OR workforce_authority NOT IN ('legacy_headcount','positions')
       OR (workforce_authority = 'positions' AND (offered_position_id IS NULL OR offered_seat_id IS NULL))
       OR (workforce_authority = 'legacy_headcount'
           AND (offered_branch_id IS NULL OR offered_department_id IS NULL OR offered_designation_id IS NULL)))
UNION ALL
SELECT 'accepted_offer_missing_exact_candidate_acknowledgement', COUNT(*)
FROM hrms_recruitment_offers
WHERE offer_status = 'accepted'
  AND (candidate_response_snapshot_hash IS NULL
       OR final_snapshot_hash IS NULL
       OR candidate_response_snapshot_hash <> final_snapshot_hash)
UNION ALL
SELECT 'final_offer_snapshot_integrity_mismatch', COUNT(*)
FROM hrms_recruitment_offers
WHERE final_snapshot_hash IS NOT NULL
  AND (offer_letter_html IS NULL OR SHA2(offer_letter_html,256) <> final_snapshot_hash)
UNION ALL
SELECT 'active_offer_seat_claim_conflict', COUNT(*)
FROM (
    SELECT brand_id, offered_seat_id
    FROM hrms_recruitment_offers
    WHERE offered_seat_id IS NOT NULL
      AND offer_status IN ('draft','sent','accepted')
    GROUP BY brand_id, offered_seat_id
    HAVING COUNT(*) > 1
) conflicts
UNION ALL
SELECT 'onboarding_governed_lineage_missing', COUNT(*)
FROM hrms_onboarding_records
WHERE onboarding_type = 'candidate_joining'
  AND onboarding_status <> 'cancelled'
  AND (handoff_id IS NULL OR offer_snapshot_hash IS NULL
       OR workforce_authority NOT IN ('legacy_headcount','positions')
       OR (workforce_authority = 'positions' AND (position_id IS NULL OR seat_id IS NULL)))
UNION ALL
SELECT 'converted_assignment_lineage_mismatch', COUNT(*)
FROM hrms_onboarding_records n
LEFT JOIN hrms_employee_position_assignments a
  ON a.brand_id = n.brand_id AND a.employee_id = COALESCE(n.converted_user_id,n.user_id)
 AND a.status = 'active' AND a.is_primary = 1
WHERE n.onboarding_status = 'completed'
  AND n.workforce_authority = 'positions'
  AND (a.id IS NULL OR a.position_id <> n.position_id OR a.seat_id <> n.seat_id)
UNION ALL
SELECT 'cross_brand_factor_identity_reuse', COUNT(*)
FROM (
    SELECT factor_user_id
    FROM hrms_users
    WHERE user_type = 'employee' AND factor_user_id IS NOT NULL
    GROUP BY factor_user_id
    HAVING COUNT(DISTINCT brand_id) > 1
) reused;

SELECT 'unresolved_document_requirement_classification' AS exception_key, COUNT(*) AS exception_count
FROM hrms_onboarding_document_checklist
WHERE requirement_id IS NULL OR is_required IS NULL OR blocks_conversion IS NULL;

SELECT n.brand_id, n.id AS onboarding_id, t.id AS template_id, t.template_key
FROM hrms_onboarding_records n
INNER JOIN hrms_onboarding_ack_templates t ON t.status = 'active' AND t.brand_id IN (0,n.brand_id)
LEFT JOIN hrms_onboarding_acknowledgements a
  ON a.brand_id = n.brand_id AND a.onboarding_id = n.id AND a.template_id = t.id
WHERE n.onboarding_type = 'candidate_joining' AND n.onboarding_status <> 'cancelled' AND a.id IS NULL
ORDER BY n.brand_id, n.id, t.template_key;

-- Rerun 01-precheck.sql separately against the same target after reviewing
-- these results. Keeping that execution explicit prevents a SOURCE statement
-- from changing database context when this script is tested on a clone.
