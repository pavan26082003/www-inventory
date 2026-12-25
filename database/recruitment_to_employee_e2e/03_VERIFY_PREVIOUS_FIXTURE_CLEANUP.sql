USE `hrms_db`;

SELECT
  (SELECT COUNT(*) FROM hrms_recruitment_jobs WHERE brand_id=1 AND id IN (18,19,20)) AS fixture_jobs_remaining,
  (SELECT COUNT(*) FROM hrms_hiring_requests WHERE brand_id=1 AND id IN (19,20)) AS fixture_requests_remaining,
  (SELECT COUNT(*) FROM hrms_public_form_links WHERE brand_id=1 AND id IN (54,55,56,57,58)) AS fixture_form_links_remaining,
  (SELECT COUNT(*) FROM hrms_talent_job_source_links WHERE brand_id=1 AND id IN (21,22,23,24,25)) AS fixture_source_links_remaining,
  (SELECT COUNT(*) FROM hrms_talent_activity_timeline WHERE brand_id=1 AND ((id BETWEEN 120 AND 142) OR (id BETWEEN 152 AND 217))) AS fixture_timeline_rows_remaining;

SELECT COUNT(*) AS unrelated_tm_demo_candidates_retained
FROM hrms_recruitment_candidates
WHERE brand_id=1 AND email LIKE '%@talentdemo.test';

SELECT COUNT(*) AS approved_system_ack_templates_retained
FROM hrms_onboarding_ack_templates
WHERE brand_id=0 AND template_key LIKE 'starter\_%';

