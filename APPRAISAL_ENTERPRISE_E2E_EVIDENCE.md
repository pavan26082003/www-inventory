# Appraisal Enterprise — Phase 4 E2E Evidence Pack

**Program:** Appraisals Enterprise Completion  
**Date:** 2026-07-15  
**Stack:** CI4 · PHP 7.4 · MySQL 5.7

## Modified / added files (high level)

### Phase 1
- `app/Models/HRMS/Traits/AppraisalIntegrityTrait.php`
- `app/Models/HRMS/HRMSAppraisalsModel.php` (transactions, lifecycle, date/ack, integrity helpers)
- `API/V1/HRMS/HRMSAppraisalsApiController.php`
- `app/Config/HRMS_Routes.php`
- `app/Views/Hrms/pages/appraisals/cycles.php`
- `app/Views/Hrms/pages/appraisals/settings.php`
- `database/hrms_appraisal_integrity_phase1.sql`
- `APPRAISAL_IMPLEMENTATION_INVENTORY.md`, `APPRAISAL_PHASE1_TEST_REPORT.md`

### Phase 2
- Letter PDF via `App\Libraries\Pdf` + DMS `DocumentVaultService::createDocumentFromPath`
- `app/Services/HRMS/AppraisalActionRequestProcessor.php`
- Action process/retry API + Final Results UI inject
- Integrity SQL DMS/action correlation columns

### Phase 3
- `app/Views/Hrms/pages/appraisals/history.php`
- `app/Views/Hrms/pages/appraisals/reports.php`
- Nav + `HRMSController` registry entries
- `/api/v1/hrms/appraisals/templates*` aliases
- `scripts/cron_appraisal_reminders.php`
- `app/Services/HRMS/AppraisalCycleService.php` (first extract; model wrappers remain)

## Status transition map (summary)

| Entity | Key flows |
|--------|-----------|
| Cycle | draft→published→…→closed/cancelled/archived; reopen from closed |
| Assignment | not_started→self_draft→self_submitted→manager_*→hr_calibration→finalized→published |
| Action request | queued/pending→processing→completed\|failed; failed→processing (retry) |
| Letter | generated (immutable file + optional DMS ids) |
| Acknowledgement | pending→acknowledged |

Full matrix: `AppraisalIntegrityTrait::appraisalStatusTransitionMap()`.

## Route / API inventory (additive)

| Method | Path |
|--------|------|
| POST | `/hrms/admin/appraisals/cycles/close\|reopen\|cancel\|archive` |
| POST | `/hrms/admin/appraisals/assignments/reopen` |
| POST | `/hrms/admin/appraisals/final-results/actions/process` |
| GET | `/hrms/admin/appraisals/history-data` |
| GET | `/hrms/admin/appraisals/reports-data` |
| GET | `/hrms/admin/appraisals/reports/export` |
| * | `/api/v1/hrms/appraisals/...` mirrors including templates |

## Permission keys (new page usage)

- History: results view_own/team/all, overview.view, manage  
- Reports: results.view_all, results.publish, cycles.view, manage  
- Lifecycle / process: existing cycles.manage / results.publish|manage  

## 30-scenario matrix template

Fill Actual / DB / Pass during live run (roles across Employee, Manager, Dept Head, HR, Management, Brand Admin).

| # | Role | Page | Action | Endpoint | Expected | Actual | DB check | Pass/Fail | Fix |
|---|------|------|--------|----------|----------|--------|----------|-----------|-----|
| 1 | HR | Cycles | Create draft | cycles/save | Draft saved | | | | |
| 2 | HR | Cycles | Publish | cycles/publish | Assignments created | | | | |
| 3 | HR | Cycles | Close | cycles/close | Status closed | | | | |
| 4 | HR | Cycles | Reopen | cycles/reopen | Reason audited | | | | |
| 5 | HR | Cycles | Cancel | cycles/cancel | Reviews preserved | | | | |
| 6 | HR | Cycles | Archive | cycles/archive | Read-only | | | | |
| 7 | Emp | Self Review | Save outside window | self-review/save | 4xx lock msg | | | | |
| 8 | Emp | Self Review | Submit in window | self-review/submit | Submitted | | | | |
| 9 | Mgr | Team Reviews | Submit | team-reviews/submit | Approval+calibration queued | | | | |
| 10 | Dept | Approval Desk | Approve | approval-desk/action | Step completed | | | | |
| 11 | HR | Calibration | Finalize | calibration/finalize | Final result row | | | | |
| 12 | Mgmt | Approval Desk | Management approve | approval-desk/action | Released | | | | |
| 13 | HR | Final Results | Publish | final-results/publish | Employee visible | | | | |
| 14 | HR | Final Results | Lock | final-results/lock | Locked | | | | |
| 15 | Emp | Final Results | Acknowledge | acknowledge | Ack row + metadata | | | | |
| 16 | HR | Final Results | Letter generate | letters/generate | HTML+PDF; DMS id if vault up | | | | |
| 17 | HR | Final Results | Actions generate | actions/generate | status=queued | | | | |
| 18 | HR | Final Results | Process queue | actions/process | completed/failed | | | | |
| 19 | HR | Final Results | Retry failed | actions/process?retry=1 | Re-attempt | | | | |
| 20 | Emp | History | View own | history-data | No HR notes | | | | |
| 21 | HR | Reports | Filter cycle | reports-data | Aggregates | | | | |
| 22 | HR | Reports | Export CSV | reports/export | Download | | | | |
| 23 | HR | Settings | Hard deadline | settings/save | Enforced | | | | |
| 24 | HR | Settings | Ack required off | settings/save | Actions without ack | | | | |
| 25 | HR | Cycles | Reopen assignment | assignments/reopen | Audit reason | | | | |
| 26 | API | Templates | List alias | /api/v1/.../templates | Same as admin | | | | |
| 27 | Cron | CLI | Reminders | cron_appraisal_reminders.php | Dedupe 7d | | | | |
| 28 | Any | Illegal status | Repeat publish illegal | * | 4xx | | | | |
| 29 | HR | Tx rollback | Force mid-fail | multi-write | No partials | | | | |
| 30 | Brand Admin | Full path | End-to-end | * | Green | | | | |

## Remaining limitations

- DMS registration requires vault schema + writable `WRITEPATH/uploads/dms`; otherwise letter still stores local HTML/PDF with `dms_error` in metadata.
- Downstream processors write `erp_requests` when available; otherwise mark completed with module-ready bookkeeping (no silent payroll mutation).
- Cron script expects model autoload/bootstrap from project root; wire Task Scheduler/cron to `php scripts/cron_appraisal_reminders.php`.
- Live 30-row Actual/Pass columns require browser session evidence from operators.

## Rollback

1. Restore files from `writable/backup/appraisals-YYYYMMDD-HHMMSS/`.
2. Integrity SQL is additive only — indexes/columns can remain; drop unique keys only if intentionally reverting.
3. Do not delete production appraisal data.

## Ops apply order

1. Backup DB + code  
2. `SOURCE database/hrms_appraisal_integrity_phase1.sql`  
3. Deploy code  
4. Hard-refresh HRMS; re-login if permissions seeded  
5. Run Phase 1 smoke + fill this matrix
