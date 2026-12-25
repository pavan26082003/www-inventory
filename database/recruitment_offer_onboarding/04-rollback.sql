-- Recruitment offer -> onboarding -> Employee Master rollback instructions
-- REVIEW-ONLY. The default execution below is intentionally blocked.
-- Do not remove columns after any new workflow record uses them. Restore the timestamped
-- source checkpoint first and export all affected tables before an approved rollback.
USE `hrms_db`;

SELECT 'ROLLBACK_BLOCKED_BY_DEFAULT' AS rollback_status,
       'Review usage counts below; remove the SIGNAL only after an owner-approved rollback window and backups.' AS instruction;

SELECT
    (SELECT COUNT(*) FROM hrms_recruitment_offers
      WHERE offered_position_id IS NOT NULL OR offered_seat_id IS NOT NULL OR response_token_hash IS NOT NULL
         OR approved_snapshot_hash IS NOT NULL OR final_snapshot_hash IS NOT NULL) AS offers_using_new_columns,
    (SELECT COUNT(*) FROM hrms_recruitment_handoffs
      WHERE onboarding_id IS NOT NULL OR idempotency_key IS NOT NULL OR employee_id IS NOT NULL) AS handoffs_using_new_columns,
    (SELECT COUNT(*) FROM hrms_onboarding_records
      WHERE handoff_id IS NOT NULL OR position_id IS NOT NULL OR seat_id IS NOT NULL
         OR conversion_idempotency_key IS NOT NULL) AS onboarding_using_new_columns,
    (SELECT COUNT(*) FROM hrms_recruitment_offer_versions) AS immutable_offer_versions,
    (SELECT COUNT(*) FROM hrms_onboarding_document_versions) AS secure_onboarding_document_versions;

SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Rollback is blocked by default. Review counts, back up affected tables, and obtain explicit approval.';

-- Owner-approved rollback statements (kept below the deliberate SIGNAL):
START TRANSACTION;

DROP TABLE IF EXISTS hrms_recruitment_offer_versions;
DROP TABLE IF EXISTS hrms_onboarding_document_versions;

DELETE FROM hrms_permissions
WHERE permission_key IN (
    'recruitment.onboarding.view','recruitment.onboarding.manage',
    'recruitment.onboarding.documents.verify','recruitment.onboarding.identity.verify',
    'recruitment.onboarding.acknowledgements.manage','recruitment.onboarding.handovers.manage',
    'recruitment.onboarding.readiness.approve','recruitment.onboarding.convert',
    'recruitment.onboarding.waive','recruitment.communications.retry'
)
AND NOT EXISTS (
    SELECT 1 FROM hrms_role_permissions rp WHERE rp.permission_id = hrms_permissions.id
)
AND NOT EXISTS (
    SELECT 1 FROM hrms_user_permission_overrides upo WHERE upo.permission_id = hrms_permissions.id
);

ALTER TABLE hrms_onboarding_asset_handovers
    DROP COLUMN completion_evidence, DROP COLUMN responsible_user_id,
    DROP COLUMN defer_reason, DROP COLUMN deferred_at, DROP COLUMN deferred_by_user_id,
    DROP COLUMN may_defer, DROP COLUMN blocks_conversion, DROP COLUMN is_required;
ALTER TABLE hrms_onboarding_acknowledgements
    DROP COLUMN waiver_reason, DROP COLUMN waived_at, DROP COLUMN waived_by_user_id,
    DROP COLUMN snapshot_hash, DROP COLUMN blocks_conversion, DROP COLUMN is_required;
ALTER TABLE hrms_onboarding_document_checklist
    DROP INDEX idx_hrms_onb_doc_brand_case,
    DROP COLUMN replacement_reason, DROP COLUMN review_note, DROP COLUMN reviewed_at,
    DROP COLUMN reviewed_by_user_id, DROP COLUMN submitted_at,
    DROP COLUMN local_current_version_id, DROP COLUMN storage_driver,
    DROP COLUMN blocks_conversion, DROP COLUMN is_required, DROP COLUMN requirement_id, DROP COLUMN brand_id;
ALTER TABLE hrms_onboarding_tasks
    DROP COLUMN waiver_reason, DROP COLUMN waived_at, DROP COLUMN waived_by_user_id,
    DROP COLUMN evidence_note, DROP COLUMN can_defer, DROP COLUMN blocks_conversion, DROP COLUMN is_required;
ALTER TABLE hrms_onboarding_records
    DROP INDEX uq_hrms_onboarding_conversion_key,
    DROP INDEX uq_hrms_onboarding_handoff_brand,
    DROP INDEX uq_hrms_onboarding_offer_brand,
    DROP COLUMN blocking_exception, DROP COLUMN conversion_attempted_at,
    DROP COLUMN conversion_idempotency_key, DROP COLUMN readiness_approved_at,
    DROP COLUMN readiness_approved_by_user_id, DROP COLUMN identity_verified_at,
    DROP COLUMN identity_verified_by_user_id, DROP COLUMN erp_user_id, DROP COLUMN offer_snapshot_hash,
    DROP COLUMN hr_owner_user_id, DROP COLUMN seat_id, DROP COLUMN position_id,
    DROP COLUMN workforce_authority, DROP COLUMN job_id, DROP COLUMN handoff_id;
ALTER TABLE hrms_recruitment_handoffs
    DROP INDEX uq_hrms_handoff_idempotency,
    DROP INDEX uq_hrms_handoff_onboarding,
    DROP COLUMN last_error, DROP COLUMN completed_at, DROP COLUMN employee_id,
    DROP COLUMN idempotency_key, DROP COLUMN offer_snapshot_hash,
    DROP COLUMN seat_id, DROP COLUMN position_id, DROP COLUMN workforce_authority, DROP COLUMN onboarding_id,
    MODIFY COLUMN status enum('pending','acknowledged','imported','cancelled') NOT NULL DEFAULT 'pending';
ALTER TABLE hrms_recruitment_offers
    DROP INDEX uq_hrms_offer_response_token,
    DROP INDEX idx_hrms_offer_seat,
    DROP INDEX idx_hrms_offer_position,
    DROP COLUMN delivery_in_progress_at, DROP COLUMN last_delivery_attempt_id,
    DROP COLUMN last_delivery_status, DROP COLUMN superseded_by_offer_id,
    DROP COLUMN withdrawn_at, DROP COLUMN viewed_at, DROP COLUMN response_token_used_at,
    DROP COLUMN candidate_response_user_agent_hash, DROP COLUMN candidate_response_ip,
    DROP COLUMN candidate_response_snapshot_hash,
    DROP COLUMN response_token_expires_at, DROP COLUMN response_token_hash,
    DROP COLUMN offer_letter_path, DROP COLUMN final_snapshot_hash, DROP COLUMN approved_snapshot_hash,
    DROP COLUMN approved_snapshot_json, DROP COLUMN offer_version,
    DROP COLUMN reporting_manager_user_id, DROP COLUMN offered_seat_id,
    DROP COLUMN offered_position_id, DROP COLUMN workforce_authority, DROP COLUMN currency_code,
    MODIFY COLUMN offer_status enum('draft','sent','accepted','rejected','expired','cancelled') NOT NULL DEFAULT 'draft';

ALTER TABLE hrms_recruitment_interviews
    DROP COLUMN timezone, DROP COLUMN interview_end_at;

COMMIT;
