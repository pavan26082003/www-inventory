-- Incremental: store Factor BH… branch keys on recruitment offer/onboarding placement.
-- Safe to re-run: MODIFY is idempotent for already-varchar columns.

ALTER TABLE hrms_db.hrms_recruitment_offers
  MODIFY COLUMN offered_branch_id VARCHAR(60) NULL;

ALTER TABLE hrms_db.hrms_onboarding_records
  MODIFY COLUMN placement_branch_id VARCHAR(60) NULL;
