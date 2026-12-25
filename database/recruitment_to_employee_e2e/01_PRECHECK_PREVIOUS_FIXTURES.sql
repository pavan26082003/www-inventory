USE `hrms_db`;

-- Confirmed Phase-1 fixture family backed up under:
-- writable/backups/recruitment-to-employee-e2e-20260731-134525/
SELECT id, brand_id, job_code, job_title, status, hiring_request_id, is_public,
       job_description, created_at
FROM hrms_recruitment_jobs
WHERE id IN (18,19,20)
ORDER BY id;

SELECT id, brand_id, request_title, status, created_at
FROM hrms_hiring_requests
WHERE id IN (19,20)
ORDER BY id;

SELECT id, brand_id, reference_type, reference_id, form_title, token, status
FROM hrms_public_form_links
WHERE id IN (54,55,56,57,58)
ORDER BY id;

SELECT id, brand_id, job_id, form_link_id, source_channel, source_token, status
FROM hrms_talent_job_source_links
WHERE id IN (21,22,23,24,25)
ORDER BY id;

SELECT
  (SELECT COUNT(*) FROM hrms_recruitment_applications WHERE brand_id=1 AND job_id IN (18,19,20)) AS applications,
  (SELECT COUNT(*) FROM hrms_recruitment_offers WHERE brand_id=1 AND job_id IN (18,19,20)) AS offers,
  (SELECT COUNT(*) FROM hrms_recruitment_interviews i INNER JOIN hrms_recruitment_applications a ON a.id=i.application_id AND a.brand_id=i.brand_id WHERE a.brand_id=1 AND a.job_id IN (18,19,20)) AS interviews,
  (SELECT COUNT(*) FROM hrms_public_form_submissions WHERE brand_id=1 AND form_link_id IN (54,55,56,57,58)) AS form_submissions,
  (SELECT COUNT(*) FROM hrms_public_form_email_invites WHERE brand_id=1 AND form_link_id IN (54,55,56,57,58)) AS form_invites,
  (SELECT COUNT(*) FROM hrms_recruitment_jobs WHERE brand_id=1 AND hiring_request_id IN (19,20) AND id<>18) AS unexpected_request_jobs,
  (SELECT COUNT(*) FROM hrms_hiring_requests WHERE brand_id=1 AND id=31) AS missing_source_request_31_should_be_zero;

SELECT COUNT(*) AS confirmed_fixture_timeline_rows
FROM hrms_talent_activity_timeline
WHERE brand_id=1
  AND ((id BETWEEN 120 AND 142 AND entity_type IN ('hiring_request','job') AND entity_id IN (18,19,20))
    OR (id BETWEEN 152 AND 217 AND entity_type IN ('hiring_request','job') AND entity_id IN (20,21,27,28,29,30,31,32,33,34,35,36,37,38,39,40)));

