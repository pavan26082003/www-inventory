# Appraisals Stabilization Phase 1 Report

**Date:** 2026-07-21  
**Workspace:** `c:\Program Files\Ampps\www`  
**Scope:** APR-C01, APR-H01, APR-H04, APR-H03 only  
**Source of truth:** Currently installed project files (not wholesale V7–V10 package restore)  
**Backup:** `writable/backup/appraisals-stabilization-phase1-20260721-180045/`

**Verdict:** Phase 1 targets are implemented and statically validated. The Appraisals module is **not** complete; schema/milestone/medium cleanup remain deferred.

**2026-07-22 update — APR-C01 reopened:** Backend reviewer batching + lazy options remain **FIXED**. Real Chrome Step 2→3 transition still **FAILED** (UI stayed on Step 2 after `step3 render`). Status: **PARTIALLY FIXED**. Transition fix applied in `appraisal-setup.php`; awaiting live confirmation. See [CYCLE_WIZARD_BROWSER_FREEZE_ROOT_CAUSE.md](./CYCLE_WIZARD_BROWSER_FREEZE_ROOT_CAUSE.md).

---

## 1. Exact root causes confirmed

| ID | Root cause |
|----|------------|
| **APR-C01** | Step 2→3 called `prepareReviewerStep()` → `wizard-save` → `getCycleDetail()` → `cycleReviewerPreviewRows()` with **per-employee user SELECTs**; UI embedded **full reviewer candidate `<option>` lists in every employee row** (O(N×M) DOM) and rendered reviewers **twice** (`prepareReviewerStep` + `setWizardStep(3)`). |
| **APR-H01** | Dashboard emitted `workflow_stage` + ids, but RF ignored stage; `hrms.js` rewrote legacy hashes to nonexistent RF tabs (`approval`/`calibration`) and did not rewrite `#appraisal-final-results`. |
| **APR-H04** | `MyAppraisalApiController::my_appraisal_data` required login only, unlike sibling My Appraisal endpoints. |
| **APR-H03** | `effectiveRatingScaleForCycle` / views / calibration paths could silently treat missing max as **5**, corrupting published-cycle interpretation. Domain split also left `teamRatingScaleFromDetail()` missing (manager overall rating path). |

---

## 2. Exact files changed

### Backend
- `app/Models/HRMS/Appraisals/AppraisalCycleModel.php` — batch reviewer user load + `reviewer_perf`
- `app/Models/HRMS/Appraisals/AppraisalBaseModel.php` — fail-closed scale resolution
- `app/Models/HRMS/Appraisals/AppraisalCalibrationModel.php` — cycle scale / no silent max=5
- `app/Models/HRMS/Appraisals/AppraisalManagerReviewModel.php` — restored `teamRatingScaleFromDetail()` fail-closed
- `app/Services/HRMS/Appraisals/AppraisalCalibrationService.php` — `assertValidRatingScale`
- `app/Services/HRMS/Appraisals/AppraisalReviewService.php` — assert before self-review persist
- `app/Services/HRMS/Appraisals/AppraisalManagerReviewService.php` — assert before manager persist
- `API/V1/HRMS/Appraisals/MyAppraisalApiController.php` — permission gate on `my_appraisal_data`

### Frontend / shell
- `app/Views/Hrms/pages/appraisals/appraisal-setup.php` — lazy reviewer selects; single Step 3 render; timing logs
- `app/Views/Hrms/pages/appraisals/review-finalize.php` — stage deep links + fail-closed rating UI
- `app/Views/Hrms/pages/appraisals/my-appraisal.php` — fail-closed rating scale UI
- `app/Views/Hrms/pages/appraisals/team-appraisals.php` — fail-closed rating scale UI
- `HRMS_Assets/js/hrms.js` — hash rewrite + `workflow_stage` query passthrough

### Docs
- `docs/appraisals/APPRAISALS_E2E_AUDIT_REPORT.md` — marked Phase 1 fixes
- `docs/appraisals/STABILIZATION_PHASE1_REPORT.md` — this file

---

## 3. Before/after performance numbers (APR-C01)

Offline fixture estimates (no artificial timeouts; mirrors confirmed complexity):

| Employees (N) | Reviewer candidates (M) | SQL queries (old ≈) | SQL queries (new ≈) | DOM `<option>` nodes (old) | DOM `<option>` nodes (new, initial) |
|---------------|-------------------------|---------------------|---------------------|----------------------------|-------------------------------------|
| 50 | 200 | 52 | 3 | 10,050 | 50 |
| 250 | 1000 | 252 | 3 | 250,250 | 250 |
| 500 | 2000 | 502 | 3 | 1,000,500 | 500 |

**Instrumentation shipped:**
- Backend `cycle.reviewer_perf`: `eligible_total`, `preview_rows`, `unique_reviewer_ids`, `preview_ms`, `loader=batch_in`
- Frontend `console.info('[appraisal-wizard] step3 render', { rows, candidates, render_ms, preview_ms, ... })`

**Browser wall-clock Step 3 duration** on a live large brand still needs manual confirmation (see §8).

---

## 4. API / route changes

| Surface | Change |
|---------|--------|
| Routes | **No route path changes.** `my-appraisal-data` still maps to `MyAppraisalApiController::my_appraisal_data`. |
| `getCycleDetail` / wizard save payload | Adds `reviewer_perf` metadata (non-breaking). |
| Review & Finalize page query | Accepts / normalizes `workflow_stage` (aliases like `department_approval`, `ready_publish`) plus existing `assignment_id` / `calibration_id` / `result_id` / `cycle_id` / `tab`. |
| Legacy hashes | `#appraisal-approval`, `#appraisal-approval-desk`, `#appraisal-calibration`, `#appraisal-final-results` → current RF workspace (`queue`/`results` + stage). Old standalone pages/tabs **not** recreated. |

---

## 5. Permission changes (APR-H04)

`my_appraisal_data` now requires **any** of:

- `appraisals.self_review.view` / `save_draft` / `submit`
- `appraisals.results.view_own` / `view` / `view_team` / `view_all`
- `appraisals.overview.view`
- `appraisals.manage`

Does **not** widen access beyond sibling My Appraisal surfaces. Own assignment / own result / owner-only acknowledgement scopes unchanged.

Expected:
- Employee with My Appraisal permission → **200**
- Logged-in user without Appraisal access → **403**
- HR+Employee / Manager+Employee → own My Appraisal still works when permitted

---

## 6. Rating-scale behavior (APR-H03)

**Resolution order:**
1. `cycle.config_snapshot_json.rating_scale` (configuration or inline)
2. Frozen `cycle.rating_scale_id` version row
3. Template/default **only** for draft/unpublished setup

**Published / non-draft:** missing or corrupt scale → `valid=false` + clear error; no silent `max=5`.

**Blocked when unsafe:**
- Self-review rating input (UI + `AppraisalReviewService`)
- Manager rating input (UI + `AppraisalManagerReviewService` / restored `teamRatingScaleFromDetail`)
- HR calibration finalize / score build (`AppraisalCalibrationService` + RF UI)

**Editor-only 1–5 default** remains for brand-new configuration editors, not published-cycle runtime data.

---

## 7. Tests passed (this phase)

| Check | Result |
|-------|--------|
| PHP lint on every changed PHP file | PASS (0 failures) |
| `node --check` on `HRMS_Assets/js/hrms.js` | PASS |
| Inline JS brace/paren balance on changed views | PASS |
| Inheritance / extends audit (Cycle, Manager, Calibration, Review services) | PASS |
| Route audit: `my-appraisal-data` → `MyAppraisalApiController` | PASS |
| APR-C01 offline fixture estimates (50/200, 250/1000, 500/2000) | PASS |
| APR-H01 stage alias normalization unit cases | PASS |
| APR-H03 scale resolution cases (1–5, 1–10, custom, missing published, draft default) | PASS |
| APR-H04 static permission-gate presence | PASS |
| Pattern audit: no `scale.max \|\| 5` left in RF / team views | PASS |

---

## 8. Tests requiring browser / manual validation

1. **Wizard Step 2→3** on a brand with ≥250 eligible employees / ≥1000 reviewer candidates — confirm UI stays responsive; note `preview_ms` / `render_ms` from network + console.
2. **Dashboard → RF deep links** for each action type:
   - Department Approval (`workflow_stage=department_approval` + `assignment_id`)
   - HR Calibration (`calibration_id` / `assignment_id`)
   - Management Approval (`assignment_id` + management stage)
   - Ready to Publish (`result_id` + `ready_publish` / results tab)
   - Published Result (`result_id`)
3. Legacy hashes `#appraisal-approval`, `#appraisal-calibration`, `#appraisal-final-results`.
4. **Permission negative:** login without Appraisals keys → `my-appraisal-data` **403**; permitted employee → **200**.
5. **Custom rating scale** end-to-end (Employee / Manager / HR Calibration / Management / Result) on 1–5, 1–10, and a custom configured version; corrupt published snapshot must block scoring actions.
6. Smoke regression: cycle create, template select, reviewer mapping, self review, manager review, Review & Finalize, result publication.

---

## 9. Rollback instructions

Restore Phase 1 backups over current files:

```text
writable/backup/appraisals-stabilization-phase1-20260721-180045/
```

Key restore targets (preserve directory structure under project root):

- `app/Models/HRMS/Appraisals/*` (changed models)
- `app/Services/HRMS/Appraisals/*` (changed services)
- `API/V1/HRMS/Appraisals/MyAppraisalApiController.php`
- `app/Views/Hrms/pages/appraisals/{appraisal-setup,review-finalize,my-appraisal,team-appraisals}.php`
- `HRMS_Assets/js/hrms.js`
- Docs under `docs/appraisals/` if needed

No database schema migrations were applied in this phase; rollback is file-copy only. Clear browser cache / hard-reload after restoring `hrms.js`.

---

## 10. Explicitly NOT fixed in this pass

Documented only (still open):

- APR-C02 missing schema file
- APR-H02 cycle milestone statuses
- APR-H05 terminology
- APR-M01 unused workspace shell
- APR-M02 old controller deletion
- APR-M03 reminder-job extraction
- APR-M04 archived transition
- Other MEDIUM/LOW items (except M05/M06 closed as side-effects of H01/C01)

**Stop here** before schema / status / medium cleanup.
