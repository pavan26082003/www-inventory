# Appraisals Architecture — Final (Working Tree)

Source of truth: **current working tree** as of Final E2E `FINAL-E2E-20260723-091956`.

---

## Active UI workspaces

| Workspace | View |
|-----------|------|
| Appraisal Dashboard | `app/Views/Hrms/pages/appraisals/appraisal-dashboard.php` |
| My Appraisal | `app/Views/Hrms/pages/appraisals/my-appraisal.php` |
| Team Appraisals | `app/Views/Hrms/pages/appraisals/team-appraisals.php` |
| Appraisal Setup | `app/Views/Hrms/pages/appraisals/appraisal-setup.php` |
| Review & Finalize | `app/Views/Hrms/pages/appraisals/review-finalize.php` |

Page HTML is served via HRMS page embedding; JSON via split API controllers under `API/V1/HRMS/Appraisals/`.

Routes: `app/Config/HRMS_Routes.php` (admin `hrms/admin/appraisals/*` + API `appraisals/*` mirrors).

---

## End-to-end flow (active)

```
Appraisal Setup (template + rating scale + weight profile)
        ↓
Cycle wizard (scope → eligibility → reviewers → publish/launch)
        ↓
Assignments generated (idempotent on re-publish)
        ↓
My Appraisal — Employee Self Review
        ↓
Team Appraisals — Manager Review
        ↓
Review & Finalize — Department Approval
        ↓
Review & Finalize — HR Calibration (recommendations only)
        ↓
Review & Finalize — Management Approval (decisions)
        ↓
Outcome Actions sync (packages/items from approved recommendations)
        ↓
Final Results (score) → Publish → Lock → Employee Acknowledgement
        ↓
Outcome Actions: Prepare → Apply / Record
        ↓
Salary structures / designation + job history / recorded training
```

**Important:** Management approval does **not** auto-publish. Publication is a separate step. Outcomes apply via Outcome Actions, not via generic Requests.

---

## Layer map by stage

### Setup (templates, scales, weights, cycles)

| Layer | Component |
|-------|-----------|
| UI | `appraisal-setup.php` |
| API | `AppraisalSetupApiController` |
| Services | `AppraisalCycleService` (+ configuration via models) |
| Models | `AppraisalTemplateModel`, `AppraisalConfigurationModel`, `AppraisalCycleModel` |
| Tables | `hrms_appraisal_templates`, sections/questions, rating scales, weight profiles, `hrms_appraisal_cycles`, assignments, reviewers |

Key endpoints: `templates/save`, `templates/sections/save`, `templates/questions/save`, `rating-scales/save`, `weight-profiles/save`, `cycles/wizard-save`, `cycles/reviewers/batch-save`, `cycles/publish`.

### Self Review

| Layer | Component |
|-------|-----------|
| UI | `my-appraisal.php` |
| API | `MyAppraisalApiController` |
| Services | `AppraisalReviewService`, `AppraisalWorkflowService` |
| Models | `AppraisalReviewModel`, `AppraisalWorkflowModel`, `AppraisalEvidenceModel` |
| Tables | self-review answers/evidence, assignment workflow state |

Endpoints: `self-review-data`, `self-review/save`, `self-review/submit`, evidence upload; `my-results-data`, `final-results/acknowledge`.

### Manager Review

| Layer | Component |
|-------|-----------|
| UI | `team-appraisals.php` |
| API | `TeamAppraisalsApiController` |
| Services | `AppraisalManagerReviewService`, `AppraisalWorkflowService` |
| Models | `AppraisalManagerReviewModel`, `AppraisalTeamResultModel` |

Endpoints: `team-reviews-data`, `team-reviews/save`, `team-reviews/submit`, `team-reviews/send-back`.

### Department Approval / HR Calibration / Management / Results / Outcomes

| Layer | Component |
|-------|-----------|
| UI | `review-finalize.php` |
| API | `ReviewFinalizeApiController` |
| Services | `AppraisalCalibrationService`, `AppraisalResultService`, `AppraisalWorkflowService`, `AppraisalOutcomeService`, `AppraisalLetterService` |
| Models | `AppraisalCalibrationModel`, `AppraisalResultModel`, `AppraisalOutcomeModel`, `AppraisalWorkflowModel` |

Endpoints:

- Approval desk: `approval-desk-data`, `approval-desk/action`
- Calibration: `calibration-data`, `calibration/save`, `calibration/finalize`
- Results: `final-results-data`, `final-results/publish`, `publish-bulk`, `lock`, letters
- Outcomes: `outcome-actions-data`, `outcome-actions/sync`, `prepare`, `apply`, `record`

### Dashboard / leaderboard / reports

| Layer | Component |
|-------|-----------|
| UI | `appraisal-dashboard.php` |
| API | `AppraisalDashboardApiController` |
| Models | `AppraisalDashboardModel` |

Supports cycle-filtered leaderboard (`cycle_id` + `available_cycles`).

### Attendance (evidence + scoring input)

| Layer | Component |
|-------|-----------|
| Primary source | `hrms_daily_attendance` over cycle `review_period_start`–`review_period_end` (`AppraisalBaseModel::attendanceEvidenceForUserPeriod`) |
| Fallback | `hrms_appraisal_leaderboard_snapshots` if daily empty |
| Dashboard/leaderboard | Separate path via `hrms_monthly_attendance_summaries` + daily/corrections in `AppraisalDashboardModel` |
| Ownership | Appraisals **reads** attendance; does not rewrite authoritative attendance from review forms |
| Missing data | `visibility_rules.attendance_rules`: if disabled or `exclude_when_missing` (default), attendance weight is **excluded and redistributed**; if exclude off and no data → scored **0** |
| Evidence score mix | attendance%×0.55 + punctuality×0.20 + punch accuracy×0.15 + absence×0.10 → `attendance_evidence_score` |

### Salary / Promotion execution

| Layer | Component |
|-------|-----------|
| Trigger | Management approve → `syncOutcomePackageFromApprovedRecommendations()` |
| Service | `AppraisalOutcomeService` (`sync` → `prepare` → `apply` / `record`) |
| Tables | `hrms_appraisal_outcome_packages`, `hrms_appraisal_outcome_items`, `hrms_appraisal_outcome_events` |
| Salary | Effective-dated `hrms_employee_salary_structures` (new `effective_from`; prior `effective_to`) |
| Promotion | `hrms_users` designation/department + `hrms_employee_job_assignments` history |

### Legacy action path (NOT used by Final E2E)

| Component | Status |
|-----------|--------|
| `AppraisalActionService` / `AppraisalDownstreamApplyService` | Code leftover; **unwired** from live routes/UI |
| `HRMSAppraisalsApiController` monolith | File remains; **not registered** in `HRMS_Routes.php` |
| `hrms_appraisal_action_requests` | Legacy/outbox table; **0 rows** for cycle 20 |
| Active Requests UI (`app/Views/Hrms/pages/requests.php`) | **No** Appraisal Actions tab |
| Legacy copy (`Views/Hrms/pages/requests.php`) | Still has Appraisal Actions UI — **not served** (`renderHrmsPartial` uses `app/Views`) |
| Root `Views/Hrms/pages/appraisals/*` | Stale duplicate of workspaces — **not served** |
| Legacy page slugs | Still in `$allowedPages`; compat-redirect into five workspaces |
| `page/appraisals` | Still reachable as **legacy leaderboard-only** page (separate from five-workspace product) |
| Routes `appraisal-actions*` / generate-actions | **Absent** from current `HRMS_Routes.php` |

---

## Controllers (active split set)

```
API/V1/HRMS/Appraisals/
  AppraisalsBaseApiController.php
  AppraisalDashboardApiController.php
  AppraisalSetupApiController.php
  MyAppraisalApiController.php
  TeamAppraisalsApiController.php
  ReviewFinalizeApiController.php
```

---

## Services (active)

```
app/Services/HRMS/Appraisals/
  AppraisalCycleService.php
  AppraisalReviewService.php
  AppraisalManagerReviewService.php
  AppraisalWorkflowService.php
  AppraisalCalibrationService.php
  AppraisalResultService.php
  AppraisalEmployeeResultService.php
  AppraisalOutcomeService.php
  AppraisalDownstreamApplyService.php
  AppraisalLetterService.php
  AppraisalActionService.php   ← legacy downstream; prefer OutcomeService
```

---

## Models (active)

```
app/Models/HRMS/Appraisals/
  AppraisalBaseModel.php
  AppraisalTemplateModel.php
  AppraisalConfigurationModel.php
  AppraisalCycleModel.php
  AppraisalReviewModel.php
  AppraisalManagerReviewModel.php
  AppraisalWorkflowModel.php
  AppraisalCalibrationModel.php
  AppraisalResultModel.php
  AppraisalEmployeeResultModel.php
  AppraisalTeamResultModel.php
  AppraisalOutcomeModel.php
  AppraisalEvidenceModel.php
  AppraisalDashboardModel.php
  AppraisalHistoryModel.php
```

---

## Core tables (appraisal domain)

- Templates / sections / questions / bank / KRA library
- Rating scales / weight profiles / settings
- Cycles / assignments / reviewers
- Self & manager reviews / answers / evidence
- Workflow / approval / calibration / recommendations
- Final results / publications / acknowledgements / letters / notifications
- Outcome packages / items / events
- (Related) `hrms_daily_attendance`, salary structures, job assignments

Exact table names follow `hrms_appraisal_*` conventions in models.

---

## Legacy / inactive notes

- Do **not** revive monolithic appraisal pages unless an active route still points to them.
- Prefer `app/Views/...` over duplicate `Views/...` trees.
- Outcome Actions in Review & Finalize is the production execution path for increment/promotion.
- Historical appraisal request rows must not be destructively wiped; new cycles should not create them.

---

## E2E harness

`tests/appraisals/e2e/run_existing_employees_final_e2e.php` — service-layer regression against existing employees; creates one template + one cycle fixture documented in `APPRAISALS_TEST_DATA.md`.
