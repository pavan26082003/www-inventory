-- Every residual_count must be zero.
SELECT 'orphan_interview_16' AS check_name,COUNT(*) AS residual_count
FROM hrms_db.hrms_recruitment_interviews WHERE id=16
UNION ALL
SELECT 'orphan_hiring_request_timeline',COUNT(*)
FROM hrms_db.hrms_talent_activity_timeline
WHERE id IN (226,239,252,269,294,319,345,381,417,454,491,528,565,604,643,710,750)
UNION ALL
SELECT 'exact_e2e_timeline_text',COUNT(*)
FROM hrms_db.hrms_talent_activity_timeline
WHERE description LIKE '%RECRUIT-E2E-%' OR old_value LIKE '%RECRUIT-E2E-%' OR new_value LIKE '%RECRUIT-E2E-%';

