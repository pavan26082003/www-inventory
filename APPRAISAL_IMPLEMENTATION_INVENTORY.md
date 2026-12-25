# Appraisal Implementation Inventory

**Generated:** 2026-07-15  
**Updated:** 2026-07-15 (Enterprise Phases 1–4)  
**Backup folder:** `writable/backup/appraisals-20260715-153628/`  
**Evidence:** `APPRAISAL_PHASE1_TEST_REPORT.md`, `APPRAISAL_ENTERPRISE_E2E_EVIDENCE.md`

| Feature | Route | Controller method | Model method | Table | UI action | Status | Identified issue |
|---------|-------|-------------------|--------------|-------|-----------|--------|------------------|
| Overview | GET overview-data | `overview_data` | `getOverviewPageData` | cycles, assignments, final_results | Reload | OK | |
| Settings | settings-data / save | `settings_data`, `save_settings` | workflow settings | hrms_appraisal_settings | Save (deadlines/grace) | OK | |
| Form templates | templates* + `/api/v1/.../templates*` | `templates_*` | template CRUD | templates… | New/Edit | OK | |
| Cycles save | POST cycles/save | `save_cycle` | `saveCycle` | cycles | Save | OK | Published blocks unsafe scope/template change |
| Cycles publish | POST cycles/publish | `publish_cycle` | `publishCycle` | cycles, assignments | Publish | OK | Transaction wrapped |
| Cycle lifecycle | POST cycles/close\|reopen\|cancel\|archive | close/reopen/cancel/archive_cycle | close/reopen/cancel/archiveAppraisalCycle | cycles | Preview buttons | OK | |
| Assignment reopen | POST assignments/reopen | `reopen_assignment` | `reopenAppraisalAssignment` | assignments | Cycles preview | OK | Reason required when setting on |
| Reviewer override | POST cycles/reviewer/save | `save_cycle_reviewer` | override helper | overrides | Preview | OK | |
| Self review | self-review* | save/submit | persist + date assert | reviews | Save/Submit | OK | Window + HR override + tx |
| Team review | team-reviews* | save/submit/send-back | team persist | reviews… | Actions | OK | Tx + date window |
| Approval desk | approval-desk* | action/backfill | approval helpers | approval_steps | Approve… | OK | Tx |
| Calibration | calibration* | save/finalize | calibration helpers | calibrations… | Finalize | OK | Tx |
| Final results | final-results* | publish/lock/letter/ack/actions/process | publish/lock/letter/ack/generate/process | final_results… | Full path | OK | PDF+DMS; queued→process |
| History | history-data | `history_data` | `getEmployeeAppraisalHistory` | final_results | History page | OK | HR notes hidden for employees |
| Reports | reports-data / export | `reports_data`, `export_reports` | reports helpers | final_results… | Reports page | OK | CSV export |
| Notifications / reminders | notifications/read + CLI | mark read + cron | `runAppraisalReminderJob` | notifications | Cron | OK | `scripts/cron_appraisal_reminders.php` |
| Status transitions | — | — | `AppraisalIntegrityTrait` | — | API can_* | OK | Central map |
| DB transactions | — | — | `runInAppraisalTransaction` | — | Writers | OK | |
| Unique assignment constraint | integrity SQL | — | — | assignments | Publish | OK | Apply `hrms_appraisal_integrity_phase1.sql` |
| Service extract | — | Cycle APIs via model | `AppraisalCycleService` | — | — | OK | First extract; wrappers kept |

## Permission keys (workflow)

- `appraisals.overview.view`, `appraisals.settings.*`, `appraisals.templates.*`, `appraisals.cycles.*`
- `appraisals.self_review.*`, `appraisals.team_reviews.*`
- `appraisals.approvals.view|manage|department.manage|management.manage`
- `appraisals.calibration.*`, `appraisals.results.*`, `appraisals.manage`

## Ops notes

1. Apply `database/hrms_appraisal_integrity_phase1.sql` on a DB backup first.
2. Hard-refresh HRMS UI after deploy; logout/login if permissions changed.
3. Schedule: `php scripts/cron_appraisal_reminders.php`
