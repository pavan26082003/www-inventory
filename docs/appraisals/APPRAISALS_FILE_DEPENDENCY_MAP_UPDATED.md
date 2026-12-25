# APPRAISALS_FILE_DEPENDENCY_MAP_UPDATED

**Date:** 2026-07-21  
**After:** Stabilization Phase 1 + Phase 2

## Runtime UI workspaces

| Route / hash | View file | Notes |
|--------------|-----------|-------|
| appraisal-dashboard | `app/Views/Hrms/pages/appraisals/appraisal-dashboard.php` | Live |
| my-appraisal | `app/Views/Hrms/pages/appraisals/my-appraisal.php` | Live |
| team-appraisals | `app/Views/Hrms/pages/appraisals/team-appraisals.php` | Live |
| appraisal-setup | `app/Views/Hrms/pages/appraisals/appraisal-setup.php` | Live |
| review-finalize | `app/Views/Hrms/pages/appraisals/review-finalize.php` | Live; `data-rf-route` present |
| `_workspace-shell.php` | `app/Views/Hrms/pages/appraisals/_workspace-shell.php` | **UNUSED / LEGACY** — zero live callers |

## Shell / navigation

| File | Role |
|------|------|
| `HRMS_Assets/js/hrms.js` | Hash rewrite, workspace tabs, page fetch (`workflow_stage` passthrough) |
| `app/Controllers/HRMS/HRMSController.php` | Page allowlist, permissions, schema empty-state messaging |

## Controllers → services → models

| Controller | Primary services/models |
|------------|-------------------------|
| AppraisalSetupApiController | AppraisalCycleService, AppraisalTemplateModel, AppraisalConfigurationModel |
| MyAppraisalApiController | AppraisalReviewService, AppraisalEmployeeResultService, AppraisalHistoryModel |
| TeamAppraisalsApiController | AppraisalManagerReviewService, AppraisalTeamResultModel |
| ReviewFinalizeApiController | AppraisalWorkflowService, AppraisalCalibrationService, AppraisalResultService, AppraisalLetterService, AppraisalActionService |
| AppraisalDashboardApiController | AppraisalDashboardModel |

## Database SQL (shipping)

| File | Role |
|------|------|
| `database/hrms_appraisal_integrity_phase1.sql` | Integrity / constraints |
| `database/hrms_appraisal_backend_hardening.sql` | Additive column patches |
| `database/hrms_appraisal_enterprise_workflow_schema.sql` | Approval/letters/ack/actions/notifications |
| `database/hrms_appraisal_letters_native.sql` | Native letters |
| `database/hrms_appraisal_letters_optional_dms_cleanup.sql` | Optional cleanup |

**Absent (do not reference):** `hrms_appraisals_workflow_schema.sql`, `hrms_appraisals_setup_backend_upgrade.sql`

## Docs

| Doc | Purpose |
|-----|---------|
| `APPRAISALS_E2E_AUDIT_REPORT.md` | Audit + FIXED markers |
| `STABILIZATION_PHASE1_REPORT.md` | Phase 1 |
| `STABILIZATION_PHASE2_REPORT.md` | Phase 2 |
| `APPRAISALS_SCHEMA_INVENTORY.md` | Live schema inventory |
| `APPRAISALS_CYCLE_STATUS_SEMANTICS.md` | Lifecycle vs operational |
| `APPRAISALS_STATE_TRANSITION_MAP.md` | Transition map |

## Deferred (not deleted)

| Item | Status |
|------|--------|
| `API/V1/HRMS/HRMSAppraisalsApiController.php` | Unrouted leftover (APR-M02) |
| Reminder job on facade | APR-M03 |
| `_workspace-shell.php` | Documented unused; delete later |
