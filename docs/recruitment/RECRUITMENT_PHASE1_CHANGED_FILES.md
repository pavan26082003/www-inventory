# Recruitment Phase 1 — Changed Files

**Backup:** `writable/backup/recruitment-phase1-20260723-113640/`

| File | Reason | Major changes |
|------|--------|---------------|
| `app/Views/Hrms/pages/recruitment/hiring-jobs.php` | Fix embeds + flow | Correct nested view paths; Hiring Intake in flow strip |
| `app/Views/Hrms/pages/talent/hiring-requests.php` | Workflow UI | Return/review/intake/convert actions; workforce context; Returned for Changes label |
| `app/Views/Hrms/pages/headcount-plan.php` | Workforce Plan UX | Planned/Approved canonical field; KPI remapping |
| `app/Views/Hrms/pages/talent/job-openings.php` | Unplanned path | Wired through create-unplanned (via API) |
| `app/Views/Hrms/pages/recruitment/sourcing.php` | Unchanged functionally | Remains embedded sourcing tab |
| `API/V1/HRMS/HRMSTalentApiController.php` | API façade | `guardIntent`, new workflow endpoints, scope filter, display_status |
| `app/Config/HRMS_Routes.php` | Routes | submit/start-review/return/intake/unplanned/plan-increase |
| `app/Models/HRMS/HRMSTalentModel.php` | Delegate mutations | create/approve/reject/reopen/convert/createJob/updateJob → services |
| `app/Models/HRMS/HRMSEmployeeModel.php` | Capacity | `getWorkforceCoverage` → WorkforcePlanningService; planned_headcount canonical save |
| `app/Services/HRMS/Recruitment/RecruitmentPermissionResolver.php` | **NEW** | Central permission compatibility |
| `app/Services/HRMS/Recruitment/WorkforcePlanningService.php` | **NEW** | Mutually exclusive capacity + context |
| `app/Services/HRMS/Recruitment/HiringRequestWorkflowService.php` | **NEW** | State machine |
| `app/Services/HRMS/Recruitment/JobOpeningService.php` | **NEW** | Convert / unplanned / material edits |
| `writable/sql/recruitment_phase1_hiring_jobs.sql` | **NEW** | Idempotent schema + planned backfill |
| `tests/recruitment/phase1/run_phase1_e2e.php` | **NEW** | Cases 1–11 harness |
| `docs/recruitment/*.md` | **NEW** | Phase 1 deliverables |

Appraisals and Candidate/Offer APIs were not redesigned.
