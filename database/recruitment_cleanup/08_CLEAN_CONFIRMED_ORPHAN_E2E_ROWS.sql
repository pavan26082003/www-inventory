-- Exact orphan Recruitment E2E records, exported first to:
-- writable/backups/hrms-recruitment-orphan-cleanup-20260731-164430/

DELIMITER $$
DROP PROCEDURE IF EXISTS hrms_db.sp_guard_recruit_orphan_cleanup_20260731$$
CREATE PROCEDURE hrms_db.sp_guard_recruit_orphan_cleanup_20260731()
BEGIN
  IF (SELECT COUNT(*) FROM hrms_db.hrms_recruitment_interviews
      WHERE id=16 AND brand_id=1 AND application_id=32 AND candidate_id=28 AND job_id=24
        AND round_name='RECRUIT-E2E-20260731-084720-B897 Screening') <> 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Exact E2E interview guard failed.';
  END IF;
  IF EXISTS (SELECT 1 FROM hrms_db.hrms_recruitment_applications WHERE id=32)
     OR EXISTS (SELECT 1 FROM hrms_db.hrms_recruitment_candidates WHERE id=28)
     OR EXISTS (SELECT 1 FROM hrms_db.hrms_recruitment_jobs WHERE id=24) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Interview is no longer orphaned; manual review required.';
  END IF;
  IF (SELECT COUNT(*) FROM hrms_db.hrms_talent_activity_timeline
      WHERE id IN (226,239,252,269,294,319,345,381,417,454,491,528,565,604,643,710,750)
        AND brand_id=1 AND entity_type='hiring_request'
        AND description LIKE '%RECRUIT-E2E-%') <> 17 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Exact E2E timeline guard failed.';
  END IF;
  IF EXISTS (
    SELECT 1 FROM hrms_db.hrms_talent_activity_timeline t
    JOIN hrms_db.hrms_hiring_requests r ON r.brand_id=t.brand_id AND r.id=t.entity_id
    WHERE t.id IN (226,239,252,269,294,319,345,381,417,454,491,528,565,604,643,710,750)
  ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='A timeline parent exists; manual review required.';
  END IF;
END$$
DELIMITER ;

CALL hrms_db.sp_guard_recruit_orphan_cleanup_20260731();
DROP PROCEDURE hrms_db.sp_guard_recruit_orphan_cleanup_20260731;

START TRANSACTION;
DELETE FROM hrms_db.hrms_recruitment_interviews
WHERE id=16 AND brand_id=1 AND application_id=32 AND candidate_id=28 AND job_id=24
  AND round_name='RECRUIT-E2E-20260731-084720-B897 Screening';
DELETE FROM hrms_db.hrms_talent_activity_timeline
WHERE id IN (226,239,252,269,294,319,345,381,417,454,491,528,565,604,643,710,750)
  AND brand_id=1 AND entity_type='hiring_request'
  AND description LIKE '%RECRUIT-E2E-%';
COMMIT;

