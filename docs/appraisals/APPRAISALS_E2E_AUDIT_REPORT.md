# APPRAISALS_E2E_AUDIT_REPORT

**Date:** 2026-07-21 (audit); updated 2026-07-22 (Final E2E)  
**Mode:** Inspection + CLI service-layer E2E (no broad refactor)  
**Workspace:** `c:\Program Files\Ampps\www`  
**Source of truth:** Currently installed Appraisals code (not `writable/backup/*`)

---

## Final E2E validation (2026-07-22)

| Item | Status |
|------|--------|
| Stabilization Phase 1 | **Fixed** except APR-C01 browser remainder — see [STABILIZATION_PHASE1_REPORT.md](./STABILIZATION_PHASE1_REPORT.md) |
| Stabilization Phase 2 | **Fixed** — see [STABILIZATION_PHASE2_REPORT.md](./STABILIZATION_PHASE2_REPORT.md) |
| Final E2E CLI harness | **PASS** — RUN_ID `APP-E2E-20260722-093359`; 19 pass / 0 fail / 0 skip |
| Browser TEST 1–10 + role matrix | **PAUSED** pending APR-C01 |
| **APR-C01 Cycle Wizard Step 2→3** | **PARTIALLY FIXED / BROWSER REGRESSION FOUND** — backend batching OK (`preview_ms`~33, `batch_in`); real Chrome still showed Step 2 after `step3 render`. Transition fix in `appraisal-setup.php` 2026-07-22 — **awaiting live Chrome confirmation**. [CYCLE_WIZARD_BROWSER_FREEZE_ROOT_CAUSE.md](./CYCLE_WIZARD_BROWSER_FREEZE_ROOT_CAUSE.md) |
| **Verdict** | **READY WITH DOCUMENTED LIMITATIONS** (broader browser E2E paused until APR-C01 confirmed) |

**Full report:** [APPRAISALS_E2E_FINAL_REPORT.md](./APPRAISALS_E2E_FINAL_REPORT.md)

Supporting matrices: [APPRAISALS_ROLE_E2E_MATRIX.md](./APPRAISALS_ROLE_E2E_MATRIX.md), [APPRAISALS_DYNAMIC_QUESTION_E2E_MATRIX.md](./APPRAISALS_DYNAMIC_QUESTION_E2E_MATRIX.md), [APPRAISALS_DEEP_LINK_E2E_MATRIX.md](./APPRAISALS_DEEP_LINK_E2E_MATRIX.md).

**E2E-run code fix:** `AppraisalBaseModel::executeAffectedStatement` now uses `mysqliExecute` (blocked calibration adjustment writes before fix).

**APR-C01 browser fix (2026-07-22):** `appraisal-setup.php` — paint shell Step 3 before row render, keep busy until finally, disconnect MutationObserver during `innerHTML`, defer bulk options. Broader E2E browser work stopped until confirmed.

**Data:** Test run kept (`KEEP_TEST_RUN`); manifest cleanup dry-run = 425 rows — see [APPRAISALS_DATA_CLEANUP_PLAN.md](./APPRAISALS_DATA_CLEANUP_PLAN.md).

---

## A. Executive summary

The Appraisals module has completed a major **backend domain split** (controllers / models / services) and a **five-workspace UI redesign**. Live routes already target the split controllers. `HRMSAppraisalsModel` is a deprecated compatibility facade. Self-review and manager-review forms are **template-section driven**, not fixed Basics→KRA→Competency→Reflection steppers. Cycle publish and result publish are **separate** services.

**2026-07-22 update:** Phase 1 + Phase 2 CRITICAL/HIGH items are fixed. Final E2E CLI validation passed all service-layer scenarios (happy path, send-backs, bulk partial, security, dynamic questions, custom scale, evidence hygiene, deep-link code mapping). **Browser role matrix and UI reload/deep-link navigation remain manual gaps** — verdict is **READY WITH DOCUMENTED LIMITATIONS**, not READY FOR PRODUCTION.

**Original audit pass (2026-07-21):** static + code-path audit (UI → route → controller → service → model → DB assumptions).  
**Final E2E pass (2026-07-22):** CLI harness `tests/appraisals/e2e/run_final_e2e.php` — Service→Model→DB only; browser not executed.

---

## B. Architecture found

### Layers

| Layer | Location | Count / notes |
|-------|----------|---------------|
| Views | `app/Views/Hrms/pages/appraisals/` | 5 workspaces + unused `_workspace-shell.php` |
| Routes | `app/Config/HRMS_Routes.php` | Dual surfaces: `hrms/admin/appraisals/*` + `api/v1/hrms/appraisals/*` |
| Controllers | `API/V1/HRMS/Appraisals/` | 6 classes |
| Services | `app/Services/HRMS/Appraisals/` | 9 classes |
| Models | `app/Models/HRMS/Appraisals/` | 14 classes |
| Facade | `app/Models/HRMS/HRMSAppraisalsModel.php` | ~686 lines; mostly delegates |
| Action ERP handoff | `app/Services/HRMS/AppraisalActionRequestProcessor.php` | Wired from `AppraisalActionService` |
| Leftover monolith | `API/V1/HRMS/HRMSAppraisalsApiController.php` | **Present but unrouted** |

### Domain map

| Concern | Model | Service |
|---------|-------|---------|
| Cycles | `AppraisalCycleModel` | `AppraisalCycleService` |
| Templates / Q-bank / KRA | `AppraisalTemplateModel` | — |
| Rating scales / weights / settings | `AppraisalConfigurationModel` | — |
| Self-review | `AppraisalReviewModel` | `AppraisalReviewService` |
| Evidence | `AppraisalEvidenceModel` | — |
| Manager review | `AppraisalManagerReviewModel` | `AppraisalManagerReviewService` |
| Approval | `AppraisalWorkflowModel` | `AppraisalWorkflowService` |
| Calibration | `AppraisalCalibrationModel` | `AppraisalCalibrationService` |
| Final results (HR) | `AppraisalResultModel` | `AppraisalResultService` |
| My results | `AppraisalEmployeeResultModel` | `AppraisalEmployeeResultService` |
| Team results | `AppraisalTeamResultModel` | — |
| Letters | (via result rows) | `AppraisalLetterService` |
| Downstream actions | (via result rows) | `AppraisalActionService` + processor |
| History | `AppraisalHistoryModel` | — |
| Dashboard / reports | `AppraisalDashboardModel` | — |
| Shared infra / transitions | `AppraisalBaseModel` | — |

### Controllers

| Controller | Responsibility |
|------------|----------------|
| `AppraisalsBaseApiController` | Shared auth helpers |
| `AppraisalDashboardApiController` | Leaderboard, overview, reports, dashboard-data |
| `AppraisalSetupApiController` | Settings, templates, cycles, wizard, scales, weights |
| `MyAppraisalApiController` | Self-review, my-results, history, acknowledge |
| `TeamAppraisalsApiController` | Team queue, send-back, team results |
| `ReviewFinalizeApiController` | Approval, calibration, publish/lock, letters, actions |

### Views

| File | Tabs / surfaces |
|------|-----------------|
| `appraisal-dashboard.php` | overview, analytics |
| `appraisal-setup.php` | cycles, templates, settings |
| `my-appraisal.php` | current, result, history |
| `team-appraisals.php` | queue, results |
| `review-finalize.php` | internal: queue, results, letters |
| `_workspace-shell.php` | **Unused** (no live includes) |

---

## C. Role workflow matrix (code-expected)

| Role | Expected workspaces | Must NOT widen |
|------|---------------------|----------------|
| Employee only | Dashboard, My Appraisal | Setup, Team, Calibration, Publish |
| Employee + Manager | + Team Appraisals | My Result stays **own**; Team Results stays **team** |
| Manager only | Dashboard (manager), Team | HR publish/letters/actions unless separately permitted |
| HR + Employee | Setup / RF as permitted + My Appraisal | My Result **own-scoped** (`_force_own_results`) |
| HR + Manager | Team + Setup/RF as permitted | Team Results still reviewer-scoped |
| Department approver | RF department decisions | Calibration edit / publish / lock unless permitted |
| Management approver | RF management approve / return to calibration | Self/manager edit unless permitted |
| Admin / Owner | Permission-driven (`requireAnyHrmsPermission`) | Must not assume Admin = every HR action |

### Scoping methods (verified)

- Own results: `AppraisalEmployeeResultModel::getMyResultsPageData` / `getMyResultDetail` (`_force_own_results`)
- Team results: `AppraisalTeamResultModel::getTeamResultsPageData` post-filters `reviewer_user_id === viewer`
- Self-review detail: `employee_user_id = viewer`
- Manager detail: `reviewer_user_id = viewer` unless manage-all
- Acknowledge: rejects if `employee_user_id !== viewer`

### Anomaly

- `MyAppraisalApiController::my_appraisal_data` — **login only, no permission gate** (sibling endpoints gate). Severity: HIGH.

---

## D. Route / API map (summary)

Full admin list lives in `HRMS_Routes.php` ~641–714 (mirrored under `api/v1/hrms/appraisals/*` ~847–920).

### Health

| Check | Result |
|-------|--------|
| Routes → missing methods | None |
| Split controllers wired | Yes |
| Old monolith still routed | **No** (file remains on disk) |
| Unrouted public method | `ReviewFinalizeApiController::approval_desk` (HTML deferred to `HRMSController::page`) |
| Action processor wired | Yes (`AppraisalActionService` → process/reconcile) |

### Representative contract map

| URL (admin) | Method | Controller |
|-------------|--------|------------|
| `…/cycles/wizard-save` | POST | Setup::save_cycle_wizard |
| `…/cycles/publish` | POST | Setup::publish_cycle |
| `…/self-review-data` | GET | My::self_review_data |
| `…/team-reviews/send-back` | POST | Team::send_back_team_review |
| `…/approval-desk/action` | POST | RF::save_approval_action |
| `…/calibration/adjustments/propose` | POST | RF::propose_calibration_adjustment |
| `…/final-results/publish` | POST | RF::publish_final_result |
| `…/final-results/publish-bulk` | POST | RF::publish_final_results_bulk |
| `…/final-results/letters/generate-bulk` | POST | RF::generate_final_result_letters_bulk |
| `…/final-results/acknowledge` | POST | My::acknowledge_final_result |
| `…/final-results/actions/process` | POST | RF::process_final_result_action_requests |

**Do not delete** dual admin/API routes or leftover monolith until callers are proven zero (UI currently uses admin `site_url` paths).

---

## E. State transition map (from code)

Source: `AppraisalBaseModel::appraisalStatusTransitionMap()` / `assertAppraisalStatusTransition()`.

### Cycle (allowed transitions)

```
draft → published | cancelled
published → self_review_open | manager_review_open | calibration | finalized
         | results_published | closed | cancelled | archived
(same forward set from intermediate cycle statuses)
results_published → closed | archived
closed → archived | published (reopen)
cancelled → archived
archived → (terminal)
```

**Written by services today:** primarily `published`, `closed`, `cancelled`, `archived`, reopen→`published`, and `results_published` (when all results published/locked).

**Mostly unused in writes:** `self_review_open`, `manager_review_open`, `calibration`, `finalized` on **cycles** (still counted/filtered in UI).

### Assignment (canonical strings)

`not_started` → `self_draft` → `self_submitted` → (`sent_back_to_employee`) → `manager_draft` → `manager_submitted` → `hr_calibration` → `finalized` → `published` (+ `cancelled` / `archived`)

### Review

`not_started` | `draft` | `submitted` | `sent_back` | `superseded`

### Calibration

`pending` | `calibrated` | `finalized` | `superseded`  
Adjustments: `proposed` | `applied` | `superseded`

### Approval step

`pending` | `approved` | `rejected` | `sent_back` | `skipped` | `cancelled` | `not_ready`

### Final result

`draft` | `finalized` | `published` | `locked` | `superseded`  
(Filter also allows `archived` without full transition-map support — inconsistency.)

### Send-back destinations (verified)

| Actor | Destinations | Effect |
|-------|--------------|--------|
| Manager queue | employee / manager | employee → `sent_back_to_employee`; manager → `manager_draft` |
| Department approval | employee / manager | same pattern; audited |
| Management approval | **forced `calibration`** (payload ignored) | assignment → `hr_calibration`; preserves history path |

---

## F. Dynamic-question compatibility matrix

### Concepts in code (not design-doc synonyms)

| Concept | Storage | Notes |
|---------|---------|-------|
| Answer shape | `question_type` + `options_json` | **No `answer_format` field** |
| Audience | `template_questions.audience` | `employee` \| `manager` \| `hr` \| `all` — **no `shared`**; shared ≈ `all` |
| Category / section | template sections / section types | Separate from type & audience |

### Renderer filters

| Surface | Audience included |
|---------|-------------------|
| Employee self-review | `employee`, `all` |
| Manager sections | `manager`, `all` (employee answers shown RO for employee/all) |
| HR-only questions | Stored, **not** in employee/manager render filters |

### UI stepper behavior

| Surface | Finding |
|---------|---------|
| My Appraisal Current Review | `buildSteps()` = overview + **API `sections[]`** + review — **template-driven** |
| Team Review Queue | `mergeReviewSections(self_sections, manager_sections)` — **template-driven** |
| Hardcoded Basics/KRA/Competency/Reflection | **Not** the live stepper (legacy reflection optional only) |

### Type coverage (code paths exist; live E2E still required)

Rating, text, yes/no, dropdown/choice, numeric KPI, KRA/goal, evidence, attendance — handled via `question_type` formatting in `AppraisalBaseModel` / review models. Full create→save→reload→employee→manager→RF→result matrix needs browser TEST 8.

---

## G. Scoring / rating consistency findings

### Freeze path (correct design)

```
Publish cycle
  → lockPublishedCycleConfiguration
  → config_snapshot_json.rating_scale
  → cycles.rating_scale_id / weight_profile_id / attendance_weight_pct frozen
```

### Resolution order (`effectiveRatingScaleForCycle`)

1. Snapshot configuration  
2. Versioned `rating_scales` row by `rating_scale_id`  
3. Template JSON  
4. Workflow defaults → **max 5**

### Hardcoded `/5` or max=5 fallbacks (HIGH when snapshot missing)

| Location | Behavior |
|----------|----------|
| `AppraisalBaseModel` | default scale max 5 |
| `AppraisalCalibrationModel/Service` | `?? 5` |
| `my-appraisal.php` | `rating_10 ? 10 : 5` if max missing |
| `team-appraisals.php` | `max \|\| 5` |
| `review-finalize.php` | `max \|\| 5` |
| Setup settings JS defaults | `rating_5` min1 max5 |

**No literal score divisor `/5` found**; percent uses `$rating / $scaleMax`. Risk is **silent wrong scale** when freeze/snapshot incomplete.

### Cycle publish vs result publish

| Action | Owner | Must not do |
|--------|-------|-------------|
| Publish cycle | `AppraisalCycleService::publish` | Publish employee final results |
| Publish result | `AppraisalResultService::publishFinalResult` | Auto-run promotion/payroll/PIP |
| Bulk publish | `publishFinalResultsBulk` | Abort entire batch on one failure (partial success path exists — verify TEST 6) |

Letters / action requests are separate endpoints after publication.

---

## H. UI inconsistencies

| ID | Severity | Finding |
|----|----------|---------|
| UI-01 | HIGH | `APPRAISAL_HASH_REWRITE` maps approval/calibration → RF tabs that **do not exist** (`queue`/`results`/`letters` only). Falls back to queue. |
| UI-02 | MED | `workflow_stage` deep-link emitted by Dashboard but RF does not apply it to stage filter. |
| UI-03 | MED | `_workspace-shell.php` unused; live pages duplicate tab chrome (divergence risk). |
| UI-04 | MED | Wizard Step 2→3 double-calls `renderWizardReviewers`. |
| UI-05 | MED | Wizard builds O(N×M) `<option>` HTML per employee × all candidates. |
| UI-06 | MED | `appraisal-final-results` hash not rewritten into a workspace tab. |
| UI-07 | LOW | Rating max fallback 5 in multiple views. |
| UI-08 | LOW | RF missing `data-rf-route` attribute used by other hosts. |
| UI-09 | OK | Self/manager forms are template-driven (meets expected workflow C/D). |
| UI-10 | OK | Evidence disclosures in RF default collapsed. |
| UI-11 | OK | Manager queue default sort due-date urgent-first. |
| UI-12 | OK | My Result acknowledge separate from visibility; HR buttons stripped on employee result paths. |

---

## I. Backend inconsistencies

| ID | Severity | Finding |
|----|----------|---------|
| BE-01 | CRITICAL | UX/controller still reference missing `database/hrms_appraisals_workflow_schema.sql`. Present SQL is enterprise/additive only. |
| BE-02 | HIGH | Cycle milestone statuses rarely written → dashboard progress can undercount. |
| BE-03 | HIGH | Design language “answer_format / shared” ≠ code (`question_type` / `all`). |
| BE-04 | HIGH | Scale max fallback 5 in core resolution + calibration. |
| BE-05 | HIGH | `my_appraisal_data` lacks permission gate. |
| BE-06 | MED | `final_result` filter allows `archived` outside transition map. |
| BE-07 | MED | Facade still owns reminder-job logic (`runAppraisalReminderJob`) — incomplete extraction. |
| BE-08 | MED | Leftover unrouted `HRMSAppraisalsApiController.php` confuses docs/operators. |
| BE-09 | MED | `cycleReviewerPreviewRows` N+1 `SELECT` per eligible employee. |
| BE-10 | LOW | Cycle filter whitelist omits `closed` while `cycleStatus()` allows it. |
| BE-11 | OK | Management return forced to calibration (matches expected workflow F). |
| BE-12 | OK | Cycle publish freezes template/scale/weights and creates assignments. |

---

## J. Security / permission findings

| ID | Severity | Finding |
|----|----------|---------|
| SEC-01 | HIGH | `my_appraisal_data` ungated beyond login. |
| SEC-02 | OK | My results force own scope even for HR/admin viewers. |
| SEC-03 | OK | Team results force reviewer scope; strips publish/letter admin affordances. |
| SEC-04 | OK | Acknowledge rejects non-owner. |
| SEC-05 | OK | RF actions gated by granular `appraisals.approvals.*` / `calibration.*` / `results.*` (with legacy fallbacks). |
| SEC-06 | MED | Deep links open pages; **server must still authorize** record access — verify assignment_id not guessable across roles (TEST 7/9). |
| SEC-07 | LOW | Admin ≠ automatic every HR decision (permission lists are explicit) — good; keep it that way. |

---

## K. Performance findings

| ID | Severity | Finding |
|----|----------|---------|
| PERF-01 | CRITICAL | Wizard Step 3 path: N+1 reviewer fetches in `cycleReviewerPreviewRows` + up to 1000–2000 candidates + O(N×M) DOM options → **browser freeze root cause**. |
| PERF-02 | HIGH | Double `renderWizardReviewers` on Step 2→3. |
| PERF-03 | MED | Large JSON payloads may re-embed full candidate lists on cycles-data. |
| PERF-04 | MED | Repeated schema/`hasAppraisalColumn` checks (defensive; cost on hot paths). |
| PERF-05 | LOW | History limited (good); keep bounded. |

---

## L. Known Cycle Wizard freeze — root cause

### Symptom

Clicking **Step 2 (Template) → Next → Step 3 (Reviewers)** freezes the page (especially large brands).

### Traced path

```
UI Next (step 2)
  → prepareReviewerStep()  [appraisal-setup.php ~3289]
    → POST /hrms/admin/appraisals/cycles/wizard-save
      → AppraisalSetupApiController::save_cycle_wizard
        → AppraisalCycleService::saveWizard
          → AppraisalCycleModel::saveCycleWizard
            → saveCycle(...)
            → getCycleDetail(...) 
              → cycleReviewerPreviewRows()  **N+1 SELECT per employee** (~612-648)
    → then renderWizardReviewers()  **while still on step 2**
  → setWizardStep(3)
    → renderWizardReviewers() **again**
      → for each employee: full reviewerOptions(all candidates)  **O(N×M) HTML**
```

### Root causes (not a timeout bug)

1. **Backend N+1:** one user SELECT per eligible employee in preview rows.  
2. **Frontend combinatorial DOM:** every employee `<select>` embeds the full candidate list.  
3. **Double paint** on transition amplifies cost.  
4. Candidate list can be **up to 1000–2000** active users (`activeCycleReviewerCandidates`).

### Recommended fix direction (do not implement until approved)

- Batch-load reviewers for preview IDs in one `IN (...)` query.  
- Render one shared `<datalist>` / searchable picker, **or** inject options lazily per row.  
- Call `renderWizardReviewers` once after step change.  
- Paginate / virtualize reviewer mapping for large scopes.  
- Keep loader/`setBusy` already present; **do not** add artificial timeouts.

---

## M. Prioritized issue list

### CRITICAL

#### APR-C01 — Cycle wizard Step 3 freeze (performance)
- **Status:** FIXED (Stabilization Phase 1 — 2026-07-21)
- **Area:** Setup / Cycles wizard  
- **Before:** Page froze entering Reviewers step on large datasets (N+1 SQL + O(N×M) `<option>` DOM + double `renderWizardReviewers`)  
- **After:** Batch `IN (...)` user load; lazy per-row reviewer options; single Step 3 render; `reviewer_perf` + console timing  
- **Files:** `AppraisalCycleModel.php` (`cycleReviewerPreviewRows`, `fetchUsersByIds`), `appraisal-setup.php` (`prepareReviewerStep`, `renderWizardReviewers`, lazy selects)  
- **Tests:** PHP lint; offline fixtures 50/200, 250/1000, 500/2000 (SQL ~N+2 → ~3; DOM options N×M → N); browser Step 3 render still required for wall-clock confirmation  
- **Regression risk:** Medium (wizard save/publish mapping) — mapping/bulk/filters preserved

#### APR-C02 — Missing base schema SQL referenced by UX
- **Status:** FIXED (Stabilization Phase 2 — 2026-07-21)
- **Area:** DB / ops messaging  
- **Before:** Empty states told operators to run missing `hrms_appraisals_workflow_schema.sql`  
- **After:** Live `hrms_db` inventory shows all 27 appraisal tables PRESENT; no fake base schema created; UX/admin messaging points to real apply order + contact admin  
- **Files:** `HRMSController.php`, `appraisal-setup.php`, `AppraisalConfigurationModel.php`, `docs/appraisals/APPRAISALS_SCHEMA_INVENTORY.md`  
- **DB migration required:** **No** (inventory-only)  
- **Tests:** Live table inventory (27); messaging pattern audit  
- **Regression risk:** Low

### HIGH

#### APR-H01 — RF deep-link / hash tab mismatch
- **Status:** FIXED (Stabilization Phase 1 — 2026-07-21)
- **Area:** Dashboard → Review & Finalize navigation  
- **Before:** Legacy hashes / pending tabs `approval`/`calibration` coerced to `queue` without stage; `workflow_stage` ignored; `#appraisal-final-results` not rewritten  
- **After:** Hash rewrite maps approval/calibration/final-results → RF `queue`/`results` + stage; RF reads `workflow_stage` + ids; filter + exact record selection  
- **Files:** `HRMS_Assets/js/hrms.js`, `review-finalize.php`  
- **Tests:** Stage alias unit checks; route/query wiring audit; browser Dashboard → RF deep-link matrix still required  
- **Regression risk:** Medium

#### APR-H02 — Cycle milestone statuses not written
- **Status:** FIXED (Stabilization Phase 2 — 2026-07-21) — design: lifecycle on cycle, progress from assignments
- **Area:** Dashboard / cycle lifecycle  
- **Before:** Transition map / filters implied operational cycle stages; Dashboard treated legacy statuses inconsistently; Setup UI pipeline mirrored employee stages on the cycle  
- **After:** Cycle writers stay lifecycle (`published` / `results_published` / `closed`…); legacy operational values readable & mapped to active; Dashboard progress assignment-derived; Setup stage rail lifecycle-only  
- **Files:** `AppraisalBaseModel.php`, `AppraisalDashboardModel.php`, `AppraisalCycleModel.php`, `AppraisalResultService.php`, `appraisal-setup.php`, `APPRAISALS_CYCLE_STATUS_SEMANTICS.md`  
- **Tests:** Offline 100-assignment fixture; legacy normalize tests; PHP lint  
- **Regression risk:** Medium

#### APR-H03 — Rating scale silent fallback to 5
- **Status:** FIXED (Stabilization Phase 1 — 2026-07-21)
- **Area:** Scoring consistency  
- **Before:** Missing max → UI/calibration silently treated as 5  
- **After:** Published/non-draft cycles resolve snapshot → versioned scale → fail-closed error; UI blocks rating inputs; calibration/self/manager services assert valid scale  
- **Files:** `AppraisalBaseModel.php`, `AppraisalCalibrationModel.php`, `AppraisalCalibrationService.php`, `AppraisalReviewService.php`, `AppraisalManagerReviewService.php`, `AppraisalManagerReviewModel.php` (`teamRatingScaleFromDetail` restored fail-closed), `my-appraisal.php`, `team-appraisals.php`, `review-finalize.php`  
- **Tests:** Offline resolution cases 1–5 / 1–10 / custom / missing published / draft default; PHP lint; browser custom-scale matrix still required  
- **Regression risk:** Medium

#### APR-H04 — `my_appraisal_data` ungated
- **Status:** FIXED (Stabilization Phase 1 — 2026-07-21)
- **Area:** Permissions  
- **Before:** Login-only  
- **After:** `requireAnyHrmsPermission` union matching sibling My Appraisal endpoints (self-review / results / history / overview / manage)  
- **Files:** `MyAppraisalApiController.php`  
- **Tests:** Static gate presence; live 200/403 role matrix still required  
- **Regression risk:** Low

#### APR-H05 — Concept mismatch: answer_format / shared
- **Status:** FIXED (Stabilization Phase 2 — 2026-07-21) — docs/UI vocabulary only; no schema change
- **Area:** Docs vs code  
- **Before:** Specs risked inventing `answer_format` / audience `shared`  
- **After:** Canonical persistence remains `question_type` + audience `employee|manager|hr|all`; UI labels may say “Answer format” / “Employee + Manager / Shared” while value stays `all`  
- **Files:** Docs + existing Setup labels (no DB column added)  
- **Tests:** Grep — no `answer_format` persistence field  
- **Regression risk:** Low

### MEDIUM

#### APR-M01 — Unused `_workspace-shell.php` — DOCUMENTED UNUSED/LEGACY (not deleted)
#### APR-M02 — Leftover unrouted monolith controller — OPEN (deferred — Phase 2 excluded)
#### APR-M03 — Facade still owns reminder job — OPEN (deferred — Phase 2 excluded)
#### APR-M04 — `final_result` `archived` filter vs transition map — FIXED (Option B: remove impossible filter; 0 live rows)
#### APR-M05 — `appraisal-final-results` hash not rewritten — FIXED as part of APR-H01
#### APR-M06 — Double wizard reviewer render — FIXED as part of APR-C01

### LOW

#### APR-L01 — RF missing `data-rf-route` — FIXED (`data-rf-route="review-finalize"` required by `hrms.js` tab host fallback)
#### APR-L02 — Cycle filter whitelist omits `closed` — FIXED (API whitelist + Setup filter aligned)
#### APR-L03 — Settings JS default rating_5 when API empty — OPEN (deferred; editor-only default retained intentionally)

---

## Stabilization notes

- Phase 1: **APR-C01, APR-H01, APR-H03, APR-H04** (+ M05/M06). See `STABILIZATION_PHASE1_REPORT.md`.  
- Phase 2: **APR-C02, APR-H02, APR-H05, APR-M01 (document), APR-M04, APR-L01, APR-L02**. See `STABILIZATION_PHASE2_REPORT.md`.  
- Still open for later: **APR-M02, APR-M03, APR-L03** and full browser E2E matrix.  
The Appraisals module is **not** claimed complete.

---

## Tests not yet run (required before claiming “done”)

**Service layer (2026-07-22):** TEST 1–10 executed via CLI — all **pass**. See [APPRAISALS_E2E_FINAL_REPORT.md](./APPRAISALS_E2E_FINAL_REPORT.md).

**Browser layer (still required):** Same TEST 1–10 with real logins, UI reload, evidence upload, deep links, and console/network checks — **NOT RUN**.

Also: full role matrix Emp / Mgr / HR / Dept / Mgmt / Admin / NOPERRM in browser.

---

## Recommended fix order (remaining)

1. **Full browser role / E2E matrix (TEST 1–10)** — blocking READY FOR PRODUCTION  
2. Optional **APR-M02 / APR-M03** after caller proof  
3. **APR-L03** only if settings editor empty-state confuses operators  
4. Owner approval for old demo data (cycles 2–4, template 8) before archive/delete  

**Do not** start cosmetic UI rewrites unrelated to proven issues.

---

## Appendix — Key file index

```
API/V1/HRMS/Appraisals/
  AppraisalsBaseApiController.php
  AppraisalDashboardApiController.php
  AppraisalSetupApiController.php
  MyAppraisalApiController.php
  TeamAppraisalsApiController.php
  ReviewFinalizeApiController.php

app/Models/HRMS/Appraisals/          (14 domain models)
app/Models/HRMS/HRMSAppraisalsModel.php
app/Services/HRMS/Appraisals/        (9 services)
app/Services/HRMS/AppraisalActionRequestProcessor.php

app/Views/Hrms/pages/appraisals/
  appraisal-dashboard.php
  appraisal-setup.php
  my-appraisal.php
  team-appraisals.php
  review-finalize.php
  _workspace-shell.php              (unused)

app/Config/HRMS_Routes.php
HRMS_Assets/js/hrms.js
database/hrms_appraisal_*.sql
```

---

*End of audit report. Broad fixes intentionally not started.*
