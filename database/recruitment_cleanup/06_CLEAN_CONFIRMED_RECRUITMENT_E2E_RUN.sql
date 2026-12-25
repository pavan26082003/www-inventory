-- Removes one conclusively disposable Recruitment E2E run after its exact rows
-- were exported to writable/backups/hrms-recruitment-test-cleanup-20260731-163832/.
-- The guard deliberately fails before any DELETE when fixture ownership changed.

DELIMITER $$
DROP PROCEDURE IF EXISTS hrms_db.sp_guard_recruit_e2e_cleanup_20260731$$
CREATE PROCEDURE hrms_db.sp_guard_recruit_e2e_cleanup_20260731()
BEGIN
  IF (SELECT COUNT(*) FROM hrms_db.hrms_recruitment_candidates
      WHERE id=46 AND brand_id=1
        AND email='recruit-e2e-recruit-e2e-20260731-060656-3e4d@example.invalid'
        AND notes='RECRUIT-E2E-20260731-060656-3E4D') <> 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Fixture candidate ownership guard failed.';
  END IF;
  IF (SELECT COUNT(*) FROM hrms_db.hrms_users
      WHERE id=393 AND brand_id=1
        AND work_email='recruiter-recruite2e202607310606563e4d@example.invalid') <> 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Fixture actor ownership guard failed.';
  END IF;
  IF (SELECT COUNT(*) FROM hrms_db.hrms_users
      WHERE id=394 AND brand_id=1 AND recruited_from_candidate_id=46
        AND work_email='recruit-e2e-recruit-e2e-20260731-060656-3e4d@example.invalid') <> 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Fixture employee ownership guard failed.';
  END IF;
  IF (SELECT COUNT(*) FROM factor_db2.users
      WHERE id=9187
        AND email='recruit-e2e-recruit-e2e-20260731-060656-3e4d@example.invalid'
        AND note='RECRUIT-E2E-20260731-060656-3E4D') <> 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Fixture Factor identity ownership guard failed.';
  END IF;
  IF (SELECT COUNT(*) FROM erp_db.erp_users
      WHERE id=9187 AND identity_source='efactor'
        AND external_email='recruit-e2e-recruit-e2e-20260731-060656-3e4d@example.invalid') <> 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Fixture ERP identity ownership guard failed.';
  END IF;
END$$
DELIMITER ;

CALL hrms_db.sp_guard_recruit_e2e_cleanup_20260731();
DROP PROCEDURE hrms_db.sp_guard_recruit_e2e_cleanup_20260731;

START TRANSACTION;

DELETE FROM hrms_db.hrms_recruitment_communication_outbox
WHERE brand_id=1 AND (
  recipient_email IN (
    'recruit-e2e-recruit-e2e-20260731-060656-3e4d@example.invalid',
    'recruiter-recruite2e202607310606563e4d@example.invalid'
  )
  OR event_payload_json LIKE '%RECRUIT-E2E-20260731-060656-3E4D%'
);

DELETE FROM hrms_db.hrms_talent_email_logs
WHERE brand_id=1 AND recipient_email IN (
  'recruit-e2e-recruit-e2e-20260731-060656-3e4d@example.invalid',
  'recruiter-recruite2e202607310606563e4d@example.invalid'
);

DELETE FROM hrms_db.hrms_onboarding_acknowledgements WHERE brand_id=1 AND onboarding_id=21;
DELETE FROM hrms_db.hrms_onboarding_asset_handovers WHERE brand_id=1 AND onboarding_id=21;
DELETE FROM hrms_db.hrms_onboarding_document_versions WHERE brand_id=1 AND onboarding_id=21;
DELETE FROM hrms_db.hrms_onboarding_document_checklist WHERE brand_id=1 AND onboarding_id=21;
DELETE FROM hrms_db.hrms_onboarding_tasks WHERE brand_id=1 AND onboarding_id=21;
DELETE FROM hrms_db.hrms_onboarding_records WHERE brand_id=1 AND id=21 AND candidate_id=46;

DELETE FROM hrms_db.hrms_recruitment_handoffs WHERE brand_id=1 AND id=10 AND candidate_id=46;
DELETE FROM hrms_db.hrms_recruitment_offer_versions WHERE brand_id=1 AND offer_id IN (35,36);
DELETE FROM hrms_db.hrms_recruitment_offers WHERE brand_id=1 AND id IN (35,36) AND candidate_id=46;
DELETE FROM hrms_db.hrms_recruitment_selection_decisions WHERE brand_id=1 AND application_id IN (64,65);
DELETE FROM hrms_db.hrms_recruitment_interview_scorecards WHERE brand_id=1 AND interview_id IN (47,48);
DELETE FROM hrms_db.hrms_recruitment_interview_panelists WHERE brand_id=1 AND interview_id IN (47,48);
DELETE FROM hrms_db.hrms_recruitment_interviews WHERE brand_id=1 AND id IN (47,48) AND application_id=64;

DELETE FROM hrms_db.hrms_audit_logs WHERE brand_id=1 AND record_table='hrms_users' AND record_id=394;
DELETE FROM hrms_db.hrms_employee_employment_periods WHERE brand_id=1 AND user_id=394;
DELETE FROM hrms_db.hrms_user_roles WHERE brand_id=1 AND user_id IN (393,394);
DELETE FROM hrms_db.hrms_users WHERE brand_id=1 AND id=394 AND recruited_from_candidate_id=46;

DELETE FROM hrms_db.hrms_talent_activity_timeline
WHERE brand_id=1 AND (
  (entity_type='candidate' AND entity_id=46)
  OR (entity_type='application' AND entity_id IN (64,65))
  OR (entity_type='job' AND entity_id IN (52,53))
  OR (entity_type='onboarding' AND entity_id=21)
);
DELETE FROM hrms_db.hrms_recruitment_applications WHERE brand_id=1 AND id IN (64,65) AND candidate_id=46;
DELETE FROM hrms_db.hrms_recruitment_candidates
WHERE brand_id=1 AND id=46
  AND email='recruit-e2e-recruit-e2e-20260731-060656-3e4d@example.invalid';

DELETE FROM hrms_db.hrms_talent_job_source_links WHERE brand_id=1 AND job_id IN (52,53);
DELETE FROM hrms_db.hrms_recruitment_jobs WHERE brand_id=1 AND id IN (52,53)
  AND job_title LIKE 'RECRUIT-E2E-20260731-060656-3E4D%';
DELETE FROM hrms_db.hrms_hiring_requests WHERE brand_id=1 AND id=56
  AND request_title LIKE 'RECRUIT-E2E-20260731-060656-3E4D%';
DELETE FROM hrms_db.hrms_onboarding_ack_templates WHERE brand_id=1 AND id=40
  AND description LIKE 'RECRUIT-E2E-20260731-060656-3E4D%';
DELETE FROM hrms_db.hrms_users WHERE brand_id=1 AND id=393
  AND work_email='recruiter-recruite2e202607310606563e4d@example.invalid';

DELETE FROM erp_db.erp_user_permission_overrides WHERE user_id=9187;
DELETE FROM erp_db.erp_user_roles WHERE user_id=9187;
DELETE FROM erp_db.erp_user_module_access WHERE user_id=9187;
DELETE FROM erp_db.erp_user_brand_access WHERE user_id=9187;
DELETE FROM erp_db.erp_brand_members WHERE user_id=9187;
DELETE FROM erp_db.erp_user_settings WHERE user_id=9187;
DELETE FROM erp_db.erp_users WHERE id=9187 AND identity_source='efactor'
  AND external_email='recruit-e2e-recruit-e2e-20260731-060656-3e4d@example.invalid';
DELETE FROM factor_db2.users WHERE id=9187
  AND email='recruit-e2e-recruit-e2e-20260731-060656-3e4d@example.invalid'
  AND note='RECRUIT-E2E-20260731-060656-3E4D';

COMMIT;

