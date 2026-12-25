-- All counts must be zero after 06_CLEAN_CONFIRMED_RECRUITMENT_E2E_RUN.sql.
SELECT 'hrms_candidates' AS check_name, COUNT(*) AS residual_count
FROM hrms_db.hrms_recruitment_candidates
WHERE email LIKE '%recruit-e2e-%@example.invalid' OR notes LIKE 'RECRUIT-E2E-%'
UNION ALL
SELECT 'hrms_applications', COUNT(*) FROM hrms_db.hrms_recruitment_applications WHERE id IN (64,65)
UNION ALL
SELECT 'hrms_interviews', COUNT(*) FROM hrms_db.hrms_recruitment_interviews WHERE id IN (47,48)
UNION ALL
SELECT 'hrms_offers', COUNT(*) FROM hrms_db.hrms_recruitment_offers WHERE id IN (35,36)
UNION ALL
SELECT 'hrms_onboarding', COUNT(*) FROM hrms_db.hrms_onboarding_records WHERE id=21
UNION ALL
SELECT 'hrms_outbox', COUNT(*) FROM hrms_db.hrms_recruitment_communication_outbox
 WHERE recipient_email IN ('recruit-e2e-recruit-e2e-20260731-060656-3e4d@example.invalid','recruiter-recruite2e202607310606563e4d@example.invalid')
    OR event_payload_json LIKE '%RECRUIT-E2E-20260731-060656-3E4D%'
UNION ALL
SELECT 'hrms_email_logs', COUNT(*) FROM hrms_db.hrms_talent_email_logs
 WHERE recipient_email IN ('recruit-e2e-recruit-e2e-20260731-060656-3e4d@example.invalid','recruiter-recruite2e202607310606563e4d@example.invalid')
UNION ALL
SELECT 'hrms_users', COUNT(*) FROM hrms_db.hrms_users WHERE id IN (393,394)
UNION ALL
SELECT 'erp_identity', COUNT(*) FROM erp_db.erp_users WHERE id=9187
UNION ALL
SELECT 'factor_identity', COUNT(*) FROM factor_db2.users WHERE id=9187;

