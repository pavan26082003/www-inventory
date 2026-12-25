# Appraisals Issues Fixed (Final E2E window)

Issues discovered and addressed during / immediately before this final E2E stabilization.

---

### APR-E2E-01 — Cycle wizard blocked when only partial reviewers mapped

| Field | Detail |
|-------|--------|
| **Severity** | HIGH |
| **Symptom** | `Every eligible employee must have an explicitly confirmed active reviewer before completing the cycle wizard.` |
| **Root cause** | Eligibility expands to all employees in scoped departments; mapping reviewers only for the 4 selected employees left other eligible rows unconfirmed. |
| **Files changed** | `tests/appraisals/e2e/run_existing_employees_final_e2e.php` (test harness) |
| **DB changes** | None (process fix) |
| **Fix** | Resolve full eligible set from cycle detail, assign an active reviewer to every eligible employee (self-reviewer collision → admin), then publish. Workflow exercised only for the 4 selected employees. |
| **Retest** | PASS — cycle 20 launched; idempotent re-publish |

---

### APR-E2E-02 — Prior “+ New Template” drawer dead on Templates tab

| Field | Detail |
|-------|--------|
| **Severity** | BLOCKER (UI) |
| **Symptom** | Visible **+ New Template** did nothing on Appraisal Setup → Templates |
| **Root cause** | Shared Appraisal Setup shell script lived only inside the `cycles` PHP branch, so Templates tab never bound `data-asu-action="aft-new-template"`. Also unscoped `document.querySelector('[data-aft-page]')`. |
| **Files changed** | `app/Views/Hrms/pages/appraisals/appraisal-setup.php` |
| **DB changes** | None |
| **Fix** | Shell init outside branch; `document.currentScript.closest`; early `__aftOpenNewTemplate`; hardened `openTemplateDrawer` |
| **Retest** | Static verification PASS; backup `writable/backup/appraisal-setup-new-template-fix-20260722-144732/` |

---

### APR-E2E-03 — Leaderboard locked to latest cycle + CSS leak

| Field | Detail |
|-------|--------|
| **Severity** | MEDIUM |
| **Symptom** | Dashboard leaderboard always latest cycle; raw `@media` CSS rendered as text |
| **Root cause** | Orphan CSS after `</section>`; `publishedAppraisalLeaderboard()` always picked latest cycle |
| **Files changed** | `appraisal-dashboard.php`, `AppraisalDashboardModel.php`, `AppraisalDashboardApiController.php` |
| **DB changes** | None |
| **Fix** | Cycle select + `available_cycles` + `?cycle_id=`; CSS moved into `<style>` |
| **Retest** | PASS (prior session) |

---

### APR-E2E-04 — Unverified temp/demo employees cluttering HRMS

| Field | Detail |
|-------|--------|
| **Severity** | MEDIUM (data hygiene) |
| **Symptom** | E2E-* and unverified demo users without eFactor link |
| **Root cause** | Prior E2E harness created temporary employees |
| **Files changed** | None (data cleanup script, then removed) |
| **DB changes** | Deleted 71 unverified non-admin users + dependent attendance/payroll/role rows |
| **Fix** | Keep only `factor_user_id > 0` or `brand_admin` |
| **Retest** | 26 users remain; Violet kept |

---

## Issues found this run but **not** code defects

| ID | Note |
|----|------|
| APR-E2E-N1 | Department scope cannot pin exact employee IDs (`sanitizeCycleScope` ignores `employee_user_ids`) — product limitation; harness works around it. |
| APR-E2E-N2 | Legacy `Views/Hrms/pages/requests.php` still shows Appraisal Actions; active `app/Views` path does not. |

No BLOCKER defects remained after the successful `FINAL-E2E-20260723-091956` run.
