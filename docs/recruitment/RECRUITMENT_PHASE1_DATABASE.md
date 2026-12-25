# Recruitment Phase 1 — Database

## Tables used (no wipe)

- `hrms_headcount_plans` — Workforce Plan (`planned_headcount` canonical; `required_headcount` legacy mirror; `minimum_headcount` optional)
- `hrms_hiring_requests` — requests + intake + exception + return metadata
- `hrms_recruitment_jobs` — job openings + unplanned flags + intake snapshot fields
- `hrms_talent_job_source_links` / `hrms_talent_job_source_clicks` — sourcing
- `hrms_recruitment_offers` + `hrms_onboarding_records` — joining/joined seat evidence
- `hrms_users` — active employees
- `hrms_talent_activity_timeline` / `hrms_audit_logs` — audit

## Schema changes

Applied via: `writable/sql/recruitment_phase1_hiring_jobs.sql`

### Backfill

```sql
UPDATE hrms_headcount_plans
SET planned_headcount = required_headcount
WHERE (planned_headcount IS NULL OR planned_headcount = 0)
  AND required_headcount > 0;
```

Pre-change production snapshot: 1 plan, required=5, planned=5, need_backfill=0.

### `hrms_hiring_requests` added columns

returned_by_user_id, returned_at, return_reason, return_history_json,  
is_plan_exception, exception_vacancies, exception_justification, exception_type, exception_approved,  
hiring_manager_user_id, recruiter_user_id, target_hire_date, intake_json, intake_completed_at, intake_completed_by_user_id,  
converted_by_user_id, converted_at, replacement_scope_justification

### `hrms_recruitment_jobs` added columns

hiring_manager_user_id, recruiter_user_id, target_hire_date, is_unplanned, unplanned_reason, material_change_note

## Rollback notes

1. Stop using new API actions.
2. Optionally `ALTER TABLE ... DROP COLUMN` for each added column (only if no production data depends on them).
3. Restore PHP from `writable/backup/recruitment-phase1-20260723-113640/`.
4. Do **not** drop `required_headcount` or historical request/job rows.

## Capacity formula sources

See `RECRUITMENT_PHASE1_ARCHITECTURE.md` § mutually exclusive capacity.
