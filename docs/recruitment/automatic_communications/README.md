# Recruitment Automatic Communications and Cleanup

Status: implemented, database migration applied, regression tested, and disposable fixtures removed on 2026-07-31.

This delivery changes only the active HRMS Recruitment implementation and its Recruitment-owned database/test/report artifacts. Routine application, stage, interview, offer, and onboarding events now create brand-scoped communication outbox rows as part of the governed business transaction. Delivery is attempted only after commit, so an email-provider failure cannot roll back the Recruitment action.

## Operational entry points

- Process due messages: `php spark recruitment:communications --limit 50`
- Inspect/configure event delivery: HRMS → Recruitment → Recruitment Setup → Communications
- Inspect an application's messages: Candidate Pipeline → Review → Communication History
- Retry or resend: Communication History → Resend
- Exceptional message: Communication History → Send Custom Message

Run the worker from one scheduler only. The database idempotency constraint prevents the same brand/event/entity/version/recipient/template version from being queued twice, but a single scheduled worker remains the simplest operating model.

## Database state

- The additive outbox migration in `database/recruitment_communication_outbox` was applied to `hrms_db`.
- Verification reports two outbox tables, all 16 template configuration columns, and all 20 event configurations for each of the two active brands.
- Twenty-nine conclusively disposable HRMS backup tables were exported, hashed, verified, then dropped through the guarded cleanup SQL.
- Attendance-owned backups, Employee Master v1 backups referenced by `erp_db.sp_apply_employee_master_legacy_cleanup_v1`, and Factor-owned suspicious tables were retained.
- Confirmed Recruitment E2E residue and two narrowly proven orphan groups were exported and removed. Broad demo indicators and unproven historical timeline orphans remain for owner review.

## Evidence and review files

- [Root cause and design](ROOT_CAUSE_AND_DESIGN_REPORT.md)
- [Event matrix](AUTOMATIC_COMMUNICATION_EVENT_MATRIX.md)
- [Test report](TEST_REPORT.md)
- [Cleanup report](CLEANUP_REPORT.md)
- [Changed files](CHANGED_FILES.txt)
- `database/recruitment_cleanup/BACKUP_TABLE_AUDIT.csv`
- `database/recruitment_cleanup/TEST_RECORD_AUDIT.csv`
- `database/recruitment_cleanup/01_BACKUP_TABLE_PRECHECK.sql` through `09_VERIFY_CONFIRMED_ORPHAN_REMOVAL.sql`
- `database/recruitment_communication_outbox/01_PRECHECK.sql` through `04_ROLLBACK.sql`

## Backups to retain through release acceptance

- `writable/backups/hrms-recruitment-auto-communication-20260731-155057`
- `writable/backups/hrms-database-table-cleanup-20260731-160050`
- `writable/backups/hrms-recruitment-test-cleanup-20260731-163832`
- `writable/backups/hrms-recruitment-orphan-cleanup-20260731-164430`

The source pre-change manifest SHA-256 is `8C8AFD360793768960ECB093255D2DD77C42F14B7843872F42B99D36340BB725`. The exported backup-table SQL SHA-256 is `550046C6B0703B47F4D5A24136D7B6EFE590959DE2364258CF37048585624F39` and its manifest SHA-256 is `379385CFD94DE9FE445A8DE7E2E07BDD908381B5937B63D24083F56357B3AB88`.

## Scope boundaries

No Recruitment change writes Organization, Position, Seat, or Workforce Plan authority. The configured `legacy_headcount` authority was preserved; the full E2E test proved Recruitment did not create or modify Employee Master workforce rows. No Attendance, Payroll, Finance, Assets, Exit, Appraisals, Employee Master, or shared-authentication source file is included in this delivery.

The host exposes PHP 8.2.31. All changed PHP passed lint and a PHP 8-only syntax scan, but exact PHP 7.4.33 execution is `NOT RUN` because that binary is not installed.
