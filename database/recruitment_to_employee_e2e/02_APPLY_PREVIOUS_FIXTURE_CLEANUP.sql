USE `hrms_db`;

SET @fixture_jobs = (
  SELECT COUNT(*) FROM hrms_recruitment_jobs
  WHERE brand_id=1 AND ((id=18 AND job_title='PROBE Software Engineer' AND job_description='Updated description')
    OR (id=19 AND job_title='PROBE Unplanned Role' AND is_unplanned=1)
    OR (id=20 AND job_title='RP1-20260723-065130 Within Plan' AND job_description='Phase1 CASE1'))
);
SET @fixture_requests = (
  SELECT COUNT(*) FROM hrms_hiring_requests
  WHERE brand_id=1 AND ((id=19 AND request_title='PROBE Software Engineer')
    OR (id=20 AND request_title='PROBE Change Request'))
);
SET @fixture_forms = (
  SELECT COUNT(*) FROM hrms_public_form_links
  WHERE brand_id=1 AND id IN (54,55,56,57,58)
    AND reference_type='job' AND reference_id=20
    AND form_title='RP1-20260723-065130 Within Plan Application'
);
SET @fixture_sources = (
  SELECT COUNT(*) FROM hrms_talent_job_source_links
  WHERE brand_id=1 AND id IN (21,22,23,24,25) AND job_id=20
    AND form_link_id IN (54,55,56,57,58)
);
SET @fixture_timeline = (
  SELECT COUNT(*) FROM hrms_talent_activity_timeline
  WHERE brand_id=1
    AND ((id BETWEEN 120 AND 142 AND entity_type IN ('hiring_request','job') AND entity_id IN (18,19,20))
      OR (id BETWEEN 152 AND 217 AND entity_type IN ('hiring_request','job') AND entity_id IN (20,21,27,28,29,30,31,32,33,34,35,36,37,38,39,40))
));
SET @dependent_rows =
  (SELECT COUNT(*) FROM hrms_recruitment_applications WHERE brand_id=1 AND job_id IN (18,19,20)) +
  (SELECT COUNT(*) FROM hrms_recruitment_offers WHERE brand_id=1 AND job_id IN (18,19,20)) +
  (SELECT COUNT(*) FROM hrms_recruitment_interviews i INNER JOIN hrms_recruitment_applications a ON a.id=i.application_id AND a.brand_id=i.brand_id WHERE a.brand_id=1 AND a.job_id IN (18,19,20)) +
  (SELECT COUNT(*) FROM hrms_public_form_submissions WHERE brand_id=1 AND form_link_id IN (54,55,56,57,58)) +
  (SELECT COUNT(*) FROM hrms_public_form_email_invites WHERE brand_id=1 AND form_link_id IN (54,55,56,57,58)) +
  (SELECT COUNT(*) FROM hrms_recruitment_jobs WHERE brand_id=1 AND hiring_request_id IN (19,20) AND id<>18) +
  (SELECT COUNT(*) FROM hrms_hiring_requests WHERE brand_id=1 AND id=31);
SET @cleanup_safe = IF(@fixture_jobs=3 AND @fixture_requests=2 AND @fixture_forms=5
  AND @fixture_sources=5 AND @fixture_timeline=89 AND @dependent_rows=0,1,0);

START TRANSACTION;
DELETE FROM hrms_talent_job_source_links
WHERE @cleanup_safe=1 AND brand_id=1 AND id IN (21,22,23,24,25) AND job_id=20;
SET @deleted_sources=ROW_COUNT();

DELETE FROM hrms_public_form_links
WHERE @cleanup_safe=1 AND brand_id=1 AND id IN (54,55,56,57,58)
  AND reference_type='job' AND reference_id=20
  AND form_title='RP1-20260723-065130 Within Plan Application';
SET @deleted_forms=ROW_COUNT();

DELETE FROM hrms_talent_activity_timeline
WHERE @cleanup_safe=1 AND brand_id=1
  AND ((id BETWEEN 120 AND 142 AND entity_type IN ('hiring_request','job') AND entity_id IN (18,19,20))
    OR (id BETWEEN 152 AND 217 AND entity_type IN ('hiring_request','job') AND entity_id IN (20,21,27,28,29,30,31,32,33,34,35,36,37,38,39,40)));
SET @deleted_timeline=ROW_COUNT();

DELETE FROM hrms_recruitment_jobs
WHERE @cleanup_safe=1 AND brand_id=1 AND ((id=18 AND job_title='PROBE Software Engineer' AND job_description='Updated description')
  OR (id=19 AND job_title='PROBE Unplanned Role' AND is_unplanned=1)
  OR (id=20 AND job_title='RP1-20260723-065130 Within Plan' AND job_description='Phase1 CASE1'));
SET @deleted_jobs=ROW_COUNT();

DELETE FROM hrms_hiring_requests
WHERE @cleanup_safe=1 AND brand_id=1 AND ((id=19 AND request_title='PROBE Software Engineer')
  OR (id=20 AND request_title='PROBE Change Request'));
SET @deleted_requests=ROW_COUNT();
COMMIT;

SELECT @cleanup_safe AS guard_passed, @dependent_rows AS blocking_dependencies,
       @deleted_jobs AS deleted_jobs, @deleted_requests AS deleted_requests,
       @deleted_forms AS deleted_form_links, @deleted_sources AS deleted_source_links,
       @deleted_timeline AS deleted_timeline_rows;
