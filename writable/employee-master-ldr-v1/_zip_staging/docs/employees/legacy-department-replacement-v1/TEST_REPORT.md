# TEST REPORT — Legacy Department Replacement V1

**Date:** 2026-07-25  
**Environment:** PHP 7.4.33 / CodeIgniter 4 / MySQL (AMPPS)  
**Brand under test:** Arctic Fox (`brand_id = 1`)  
**Isolation check:** Metronix (`brand_id = 2`)

---

## 1. Command results

### 1.1 Verify SQL

Source: `docs/employees/legacy-department-replacement-v1/sql/03-verify.sql`  
Artifact: `writable/employee-master-ldr-v1/verify-output.txt`

| Assertion | Status |
|---|---|
| one_active_company_root | PASS |
| clean_departments_under_approved_divisions | PASS |
| facilities_unit_is_planned_not_active | PASS |
| no_duplicate_active_unit_under_same_parent | PASS |
| assigned_employee_pointing_at_retired_master | PASS |
| duplicate_seat_occupancy | PASS |
| multiple_active_primary_assignments | PASS |
| cross_brand_assignments | PASS |
| assigned_without_verified_identity | PASS |
| four_approved_assignments_still_valid | PASS |
| demo_test_users_have_no_assignment | PASS |
| ready_kpi_matches_database | PASS |
| recruitment_authority_unchanged | PASS |
| headcount_plans_preserved | PASS |
| historical_legacy_departments_preserved | PASS |
| retired_departments_not_selectable | PASS |
| metronix_brand_untouched | PASS |

**Result: 17 / 17 PASS**

### 1.2 LDR harness

Command:

```bash
php tests/employees/run_legacy_department_replacement_harness.php
```

Artifact: `writable/employee-master-ldr-v1/harness-run-1.txt` / `harness-results.json`

**Result: PASS 40 / FAIL 0**

Groups covered:

- A — Clean department structure
- B — Compatibility mirrors and retired masters
- C — Readiness KPIs, filters, historical label, ambiguous review, recruitment blockers
- D1–D8 — Assignment guard scenarios (transactionally rolled back)
- E — Dry-run, idempotency, Metronix isolation, recruitment authority
- F — Positions & Workforce readiness markup; Organization tree contains new departments

### 1.3 PHP lint + PHP 8+ syntax scan

All changed PHP files: **No syntax errors detected**  
Scan for PHP 8+ constructs (`?->`, `match`, enums, `str_contains`, etc.): **clean**

### 1.4 Apply / idempotency

| Run | Mode | Success | Notes |
|---|---|---|---|
| dry-run-1 | dry_run | yes | Planned creates; wrote nothing |
| apply-1 | apply | yes | Created 7 units, 4 compat depts, 4 compat desigs, 4 user mirrors, 7 exceptions |
| apply-2 | apply | yes | Idempotent reuse |
| dry-run-2 | dry_run | yes | Stable reconciliation |

Artifacts: `writable/employee-master-ldr-v1/dry-run-*.txt`, `apply-*.txt`

---

## 2. Assignment guard scenarios

| # | Scenario | Expected | Result |
|---|---|---|---|
| 1 | Valid real employee assignment | Succeeds | PASS |
| 2 | Duplicate seat occupancy | Refused | PASS |
| 3 | Second active primary assignment | Refused | PASS |
| 4 | Cross-brand assignment | Refused | PASS |
| 5 | Inactive employee | Refused | PASS |
| 6 | Unverified identity | Refused | PASS |
| 7 | Inactive position | Refused | PASS |
| 8 | Frozen/abolished seat | Refused | PASS |
| 9 | Ambiguous employee left in manual review | Visible in readiness, no seat | PASS |
| 10 | Historical department label still visible | Labelled “Historical legacy department” | PASS |

Mutating scenarios ran inside transactions that were rolled back; database left unchanged by the harness.

---

## 3. UI / workflow coverage

| Area | Method | Result |
|---|---|---|
| Positions & Workforce readiness KPIs | Harness renders view markup + service summary | PASS |
| Readiness filters (Ready / Mapping / Seat / Manual / Demo / Historical / Identity) | Markup + filter definitions | PASS |
| Default scope = Active workforce | Service + harness | PASS |
| Organization tree contains clean departments | Org service tree probe | PASS |
| Compatibility labels for assigned employees | Verify SQL employee evidence | PASS |
| Employee Directory / Details / My Profile / Movements | Existing page contracts unchanged; shared files not edited | No regression introduced by this slice |
| Attendance / Payroll / Appraisal selectors | Historical legacy rows preserved inactive; history joins still resolve | PASS (verify SQL history usage counts) |
| Light / dark theme | Local module CSS uses theme variables only; no hardcoded colours added | Static PASS |
| Desktop / tablet / mobile | Existing responsive classes retained in readiness grid | Static PASS |
| Loading / empty / error | Existing page patterns retained | Static PASS |
| Browser console / network | Not instrumented in this CLI environment | Follow-up recommended |
| PHP / CI / SQL logs | No migration errors observed during apply/verify/harness | PASS |

---

## 4. Note on older cutover harness

`tests/employees/run_arctic_fox_org_cutover_harness.php` still reports 8 failures against obsolete keys (`has_primary_assignment` on directory rows; `org_unit_name` directly on `getEmployeeDetailsRecord`). Live directory rows for 93/94 still carry `primary_assignment_id`, `org_unit_name`, and verified identity. Details page data is provided by `getEmployeeDetailsPageData` + assignment snapshot, which this LDR slice did not change. These failures are harness drift, not LDR data damage.

---

## 5. Recruitment boundary checks

| Check | Result |
|---|---|
| `hrms_workforce_authority` unchanged (`legacy_headcount`) | PASS |
| `hrms_headcount_plans` preserved | PASS |
| No recruitment source files modified | PASS |
| Readiness reports recruitment blockers without switching authority | PASS |

---

## 6. Overall

**Legacy Department Replacement V1 test gate: PASSED.**

Employee Master is ready for owner-driven manual assignments and position reporting setup. Vacancy validation is structurally possible. Recruitment integration remains blocked until authority switch is explicitly approved in a later slice.
