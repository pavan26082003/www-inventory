# APPRAISALS_E2E_FINAL_REPORT

**Run ID:** APP-E2E-20260722-093359  
**Date:** 2026-07-22  
**Harness:** `tests/appraisals/e2e/run_final_e2e.php`  
**Artifacts:** `writable/appraisals-e2e/APP-E2E-20260722-093359/`  
**Backup:** `writable/backup/appraisals-final-e2e-20260722-093359/`  
**Verdict:** **READY WITH DOCUMENTED LIMITATIONS**  
**APR-C01 (Cycle Wizard Step 2→3):** **PARTIALLY FIXED / BROWSER REGRESSION FOUND** — see [CYCLE_WIZARD_BROWSER_FREEZE_ROOT_CAUSE.md](./CYCLE_WIZARD_BROWSER_FREEZE_ROOT_CAUSE.md)

> Broader E2E browser matrix remains **paused** until APR-C01 live Chrome confirmation passes.

---

## 1. Environment

```
Environment verified:
LOCAL / DEVELOPMENT

Hostname: DESKTOP-RS4BIDG
Database: hrms_db
Base URL: http://localhost/
```

---

## 2. Run ID

| Field | Value |
|-------|-------|
| RUN_ID | APP-E2E-20260722-093359 |
| Started | 2026-07-22T09:50:29+05:30 |
| Finished | 2026-07-22T09:50:42+05:30 |
| Mode | KEEP_TEST_RUN (cleanup not executed) |
| Manifest | `writable/appraisals-e2e/APP-E2E-20260722-093359/manifest.json` |
| Results | `writable/appraisals-e2e/APP-E2E-20260722-093359/results.json` |

---

## 3. Test users / roles

| Persona | User ID | Name / note | Dept | Roles / permissions |
|---------|---------|-------------|------|---------------------|
| MGMT / ADMIN | 1 | Praful Shah | — | Full HRMS admin context for publish/lock |
| Manager (MGR) | 3 | Harish Kumar | — | Existing manager; reviewer for workflow assignments |
| HR | 41 | Balaji Kumar | — | HR calibration / results permissions |
| EMP | 256 | E2E EMP …093359 | 38 | `employee` |
| EMPMGR | 257 | E2E EMPMGR …093359 | 38 | `employee`, `manager` |
| DEPT | 258 | E2E DEPT …093359 | 38 | `employee`, `admin` (department approver) |
| NOPERRM | 259 | E2E NOPERRM …093359 | 38 | `viewer` only — **no** `appraisals.*` |
| WF1–WF6 | 260–265 | E2E WF1–6 …093359 | 38 | Workflow employees (happy path + send-backs) |
| Perf fixture | 266–315 | 50 users, `can_login=0` | 39 | Wizard/reviewer perf only |

See `manifest.json` for full `user_ids` (256–315).

---

## 4. Test cycle / template IDs

| Entity | ID | Code / name |
|--------|-----|-------------|
| Brand | 1 | Artic Fox |
| Department (workflow) | 38 | E2E workflow dept |
| Department (perf) | 39 | E2E perf dept |
| Rating scale | 4 | RS-APP-E2E-20260722-093359 (1–10, locked on publish) |
| Weight profile | 4 | WP-APP-E2E-20260722-093359 (100% total) |
| Template | 10 | TPL-APP-E2E-20260722-093359 — 7 sections, 14 unique questions (28 template rows) |
| Cycle (workflow) | 11 | E2E-APP-20260722-093359 → `results_published` |
| Cycle (perf draft) | 12 | E2E-PERF-… — draft, **not** published |
| Happy-path result | 4 | Locked; score **81**, grade **A** |
| Assignments (cycle 11) | 74–83 | 10 assignments |

---

## 5. Scenarios executed

Service→Model→DB layer via CLI harness (`run_final_e2e.php`). **Browser / Playwright / MCP UI pass-through was NOT executed.**

| # | Scenario | Service step |
|---|----------|--------------|
| Seed | Departments, personas, WF employees, scale, weights, template, cycle publish, perf fixture | `seed.*` |
| TEST 1 | Happy path: self → manager → dept → calibration → mgmt → publish → ack → lock | `TEST1.happy_path` |
| TEST 2 | Manager return to employee | `TEST2.manager_return` |
| TEST 3 | Department return to employee | `TEST3.dept_return_employee` |
| TEST 4 | Department return to manager | `TEST4.dept_return_manager` |
| TEST 5 | Management return to HR calibration | `TEST5.mgmt_return_hr` |
| TEST 6 | Bulk publish partial success | `TEST6.bulk_publish_partial` |
| TEST 7 | Mixed-role / permission security | `TEST7.security` |
| TEST 8 | Dynamic question matrix persistence | `TEST8.dynamic_question_matrix` |
| TEST 9 | Custom rating scale max=10 / fail-closed | `TEST9.custom_rating_scale` |
| TEST 10 | Evidence path hygiene | `TEST10.evidence_security` |
| Validate | Cycle status `results_published` | `validate.cycle_status_published` |

---

## 6. Pass / fail per step

**Summary:** 19 pass / 0 fail / 0 skip (`results.json`)

| Step | Status | Message |
|------|--------|---------|
| seed.department | pass | department_id=38 |
| seed.personas | pass | persona users created |
| seed.workflow_employees | pass | workflow employees=6 |
| seed.rating_scale | pass | scale_id=4 |
| seed.weight_profile | pass | weight_profile_id=4 |
| seed.template | pass | template_id=10 questions=28 |
| seed.cycle_publish | pass | cycle_id=11 assignments=10 |
| seed.perf_fixture | pass | perf_users=50 preview_ms=19.5 |
| TEST1.happy_path | pass | A1 result_id=4 |
| TEST2.manager_return | pass | manager send-back cycle ok |
| TEST3.dept_return_employee | pass | dept return employee ok |
| TEST4.dept_return_manager | pass | dept return manager ok |
| TEST5.mgmt_return_hr | pass | management return HR ok |
| TEST6.bulk_publish_partial | pass | published=1 failed=3 |
| TEST7.security | pass | security checks ok |
| TEST8.dynamic_question_matrix | pass | matrix rows=28 |
| TEST9.custom_rating_scale | pass | rating scale max=10 verified |
| TEST10.evidence_security | pass | no raw storage path leaks |
| validate.cycle_status_published | pass | cycle_status=results_published |

---

## 7. Defects found

No harness failures. One **blocking defect discovered during the run** (fixed before calibration adjustments could persist):

| ID | Severity | Finding | When |
|----|----------|---------|------|
| E2E-FIX-01 | HIGH | `AppraisalBaseModel::executeAffectedStatement` did not use `mysqliExecute`; PHP 8 mysqli prepared statements failed for calibration adjustment writes | Mid-run, before TEST1 calibration path completed |

---

## 8. Fixes made

| Fix | File | Change |
|-----|------|--------|
| E2E-FIX-01 | `app/Models/HRMS/Appraisals/AppraisalBaseModel.php` | `executeAffectedStatement()` now delegates to `mysqliExecute()` for prepared statements |

Backup copy: `writable/backup/appraisals-final-e2e-20260722-093359/code/app/Models/HRMS/Appraisals/AppraisalBaseModel.php.after-e2e-fix`

Prior stabilization fixes (Phase 1 + 2) were prerequisites; see [STABILIZATION_PHASE1_REPORT.md](./STABILIZATION_PHASE1_REPORT.md) and [STABILIZATION_PHASE2_REPORT.md](./STABILIZATION_PHASE2_REPORT.md).

---

## 9. Files changed

From `writable/backup/appraisals-final-e2e-20260722-093359/FILES_CHANGED.txt`:

- `app/Models/HRMS/Appraisals/AppraisalBaseModel.php` — mysqli prepared-statement fix
- `tests/appraisals/e2e/*` — new E2E harness (`bootstrap.php`, `run_final_e2e.php`, `cleanup_run.php`, `inventory_existing_data.php`)
- `docs/appraisals/*` — final E2E reports (this pass)

---

## 10. DB changes

**Inserted by this run only** (manifest-scoped; 425 rows if cleaned — see [APPRAISALS_DATA_CLEANUP_PLAN.md](./APPRAISALS_DATA_CLEANUP_PLAN.md)):

- 2 departments (38, 39)
- 60 users + 63 role rows (256–315)
- Template 10 + 7 sections + 14 questions + 28 template_question rows
- Rating scale 4, weight profile 4
- Cycles 11 (published → results_published), 12 (perf draft)
- 10 assignments, reviews, answers, calibrations, adjustments, approval steps, final results, notifications, etc.

Pre-run SQL snapshot: `writable/backup/appraisals-final-e2e-20260722-093359/sql/hrms_appraisal_tables_backup.sql`

---

## 11. Dynamic-question matrix summary

- Template 10: **7 sections**, **14 unique question types**, **28** template-question rows (matrix artifact duplicates rows for validation count).
- Persistence keys verified: `question_type` + `audience` (`employee|manager|hr|all`).
- Service layer: **PASS** (`TEST8.dynamic_question_matrix`).
- Browser render/save/reload matrix: **NOT RUN** — see [APPRAISALS_DYNAMIC_QUESTION_E2E_MATRIX.md](./APPRAISALS_DYNAMIC_QUESTION_E2E_MATRIX.md).

---

## 12. Custom rating-scale results

- Published cycle 11 uses frozen snapshot rating scale **max=10** (scale id 4).
- `TEST9`: employee self-review detail resolves `rating_scale.max === 10`; archived-scale probe and `assertValidRatingScale` fail-closed behavior verified.
- Happy-path result **81** → grade **A** via **brand default** `grade_mapping` (A = Exceeds, 80–89.99). Custom scale JSON letters E/D/C in scale configuration were **not** what drove `final_grade`.

---

## 13. Permission / security results

Service layer (`TEST7`):

- Employee cannot read another employee's published result (`employee_cross_result_blocked: true`).
- Employee cannot publish results or finalize calibration (exceptions thrown).
- Viewer (NOPERRM) context has no `appraisals.*` permissions.

Expected at HTTP layer for NOPERRM on `my_appraisal_data`: **403** (`security_notes.json`). **Browser login verification NOT RUN.**

---

## 14. Deep-link results

- Code-path mapping extracted from `HRMS_Assets/js/hrms.js` `APPRAISAL_HASH_REWRITE` and `review-finalize.php` stage defaults — artifact written; static audit **PASS**.
- Dashboard query params (`assignment_id`, `result_id`, `calibration_id`, `workflow_stage`) wired in `appraisal-dashboard.php` + RF tab host.
- **Browser navigation NOT RUN** — see [APPRAISALS_DEEP_LINK_E2E_MATRIX.md](./APPRAISALS_DEEP_LINK_E2E_MATRIX.md).

---

## 15. Performance results

Perf fixture (cycle 12, dept 39, 50 `can_login=0` users, draft not published):

| Metric | Value |
|--------|-------|
| `reviewer_preview_rows` | 50 |
| `preview_ms` | **13.2** |
| `getCycleDetail_ms` | **19.5** |
| Loader | `batch_in` (Phase 1 N+1 fix) |

Wizard Step 3 wall-clock in browser: **NOT RUN**.

---

## 16. Evidence results

- Happy path inserts one mock evidence row for TEST1; `getSelfReviewDetail` JSON scanned for `writable\` or absolute drive paths.
- `evidence_security.json`: `leaks: []`, `evidence_count: 0` in final probe detail (post-workflow state).
- Upload / reload / manager / HR **browser** verification: **NOT RUN**.

---

## 17. Bulk publish results

`TEST6.bulk_publish_partial`: **published=1**, **failed=3** — partial batch success without aborting entire bulk operation. Service layer **PASS**.

---

## 18. Cycle progress results

- Cycle 11 terminal status: **`results_published`** (`validate.cycle_status_published`).
- Phase 2 lifecycle semantics: cycle status is lifecycle-only; assignment states drive progress (see [APPRAISALS_CYCLE_STATUS_SEMANTICS.md](./APPRAISALS_CYCLE_STATUS_SEMANTICS.md)).
- Dashboard progress UI with live data: **NOT RUN** in browser.

---

## 19. Browser console / network errors

**Not collected.** Playwright/MCP UI pass-through was **not executed**. No screenshots or console logs were captured for this run.

---

## 20. Manual checks still required

Complete browser/login matrix for all personas and workspaces:

- [ ] TEST 1 happy path UI (draft/reload, evidence upload, lock on submit, each workspace)
- [ ] TEST 2–5 send-back / return flows in UI with audit visibility
- [ ] TEST 6 bulk publish UI feedback
- [ ] TEST 7 NOPERRM → `my_appraisal_data` returns HTTP 403
- [ ] TEST 8 question render/save/reload per type and audience
- [ ] TEST 9 rating labels show 1–10 in self/manager/RF surfaces
- [ ] TEST 10 evidence download security in browser
- [ ] Deep links from Dashboard → My Appraisal / Team / RF with `assignment_id` / `result_id` / `calibration_id` / `workflow_stage`
- [ ] Legacy hashes: `#appraisal-approval`, `#appraisal-calibration`, `#appraisal-final-results`
- [ ] **APR-C01 REQUIRED:** Setup wizard Step 2 → Next → Step 3 visible (50 employees / ~77 candidates); see [CYCLE_WIZARD_BROWSER_FREEZE_ROOT_CAUSE.md](./CYCLE_WIZARD_BROWSER_FREEZE_ROOT_CAUSE.md)
- [ ] Setup wizard Step 3 wall-clock with large reviewer lists (after APR-C01 confirmed)

See [APPRAISALS_ROLE_E2E_MATRIX.md](./APPRAISALS_ROLE_E2E_MATRIX.md) and [APPRAISALS_PRODUCTION_DEPLOYMENT_CHECKLIST.md](./APPRAISALS_PRODUCTION_DEPLOYMENT_CHECKLIST.md).

---

## 21. Remaining risks

| Risk | Severity | Notes |
|------|----------|-------|
| **APR-C01 Step 2→3 browser freeze** | **CRITICAL** | Backend OK; UI transition fix applied 2026-07-22 — **awaiting owner Chrome confirmation**. Do not mark FIXED until then. |
| Browser-only regressions | HIGH | All UI/JS/reload/deep-link behavior unverified in browser |
| APR-M02 unrouted monolith | MED | Deferred from Phase 2 |
| APR-M03 reminder job on facade | MED | Deferred from Phase 2 |
| APR-L03 settings JS default rating_5 | LOW | Editor-only default |
| Old demo cycles 2–4, template 8 | MED | Require owner approval before archive/delete |
| Grade mapping source confusion | MED | Brand default vs scale JSON letters — document for operators |

---

## 22. Production readiness verdict

### **READY WITH DOCUMENTED LIMITATIONS**

**Passed at Service→Model→DB layer:**

- Happy path + send-backs + management return + bulk partial success
- Security service checks + dynamic matrix seed + custom scale max=10
- Evidence path hygiene + deep-link code mapping
- Cycle status `results_published`
- Phase 1 + 2 stabilization fixes in place

**Not passed (explicit gap):**

- Full browser role matrix and TEST 1–10 UI pass-through

Do **not** claim **READY FOR PRODUCTION** until manual browser checklist above is completed on a non-production environment matching deployment target.

---

## Related documents

| Document | Purpose |
|----------|---------|
| [APPRAISALS_ROLE_E2E_MATRIX.md](./APPRAISALS_ROLE_E2E_MATRIX.md) | Role × scenario matrix |
| [APPRAISALS_DYNAMIC_QUESTION_E2E_MATRIX.md](./APPRAISALS_DYNAMIC_QUESTION_E2E_MATRIX.md) | Question-type matrix |
| [APPRAISALS_DEEP_LINK_E2E_MATRIX.md](./APPRAISALS_DEEP_LINK_E2E_MATRIX.md) | Hash / query deep links |
| [APPRAISALS_DATA_CLEANUP_PLAN.md](./APPRAISALS_DATA_CLEANUP_PLAN.md) | KEEP vs CLEAN |
| [APPRAISALS_E2E_AUDIT_REPORT.md](./APPRAISALS_E2E_AUDIT_REPORT.md) | Updated audit status |

*End of final E2E report.*
