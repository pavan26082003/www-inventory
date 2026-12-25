# HRMS Payroll V3 — End-To-End Test Results

**Executed:** 2026-11-21  
**Runner:** `php writable/tests/hrms_payroll_v3_integration_test.php`  
**Result file:** `writable/tests/hrms_payroll_v3_integration_results.json`  
**Marker:** `HRMS_PAYROLL_V3_TEST_20261121`  
**Database:** local `hrms_db` on host `DESKTOP-RS4BIDG` (verified non-production before writes)  
**Score:** **48 PASS / 0 FAIL**

---

## Environment checks

| Check | Result |
|---|---|
| Active DB = `hrms_db` | PASS |
| Host local (DESKTOP-*) | PASS |
| Not marked production | PASS |
| Factor DB `factor_db2` connected | PASS |
| Pre-test backup JSON written | PASS |
| Pre-existing Sep 2026 run retained after cleanup | PASS (`id=15`, status `calculated`) |

---

## Scenario results

### Scenario 1 — Normal employee payroll

**Employee:** EMP002 / Harish Kumar (factor_user 1002)  
**Setup:** Active salary ₹50,000 with DA/special/conveyance/medical; statutory ready; October summary; bank destination for brand.

| Assertion | Result | Detail |
|---|---|---|
| Salary present in readiness | PASS | |
| Attendance summary ready | PASS | status `calculated` |
| Net payable computed | PASS | net=48000 |
| Gross ≥ net | PASS | |
| Full UI finalize/payment/payslip | **UNVERIFIED in browser** | Calculator path verified via `calculateEmployeePayroll` |

### Scenario 2 — Missing salary setup

**Employee:** EMP003 / Rahul Kumar  

| Assertion | Result | Detail |
|---|---|---|
| Readiness overall = blocked | PASS | |
| Reason includes “Salary structure missing” | PASS | Also reported attendance evidence gap (expected without daily rows) |
| Direct Employee Setup path exists in UI | PASS | Process Payroll “Open Salary Setup” + relocated salary page |
| `can_calculate` false while salary missing | PASS | missing_salary=1 |

### Scenario 3 — Attendance LOP + overtime

**Employee:** EMP004 / Neha Reddy  
**Inputs:** lop_days=2, approved_overtime_minutes=120, gross ₹40,000

| Assertion | Result | Detail |
|---|---|---|
| LOP deduction applied | PASS | lop_deduction=3076.92 |
| Overtime amount applied | PASS | overtime_amount=384.62 |
| No double LOP/OT in single calc | PASS | single component pass |
| Employee PF + Employer PF both > 0 | PASS | emp=1800 er=1800 |
| Employer PF separate from employee deductions | PASS | |

### Scenario 4 — One-time adjustment

**Employee:** EMP006 / Meena Iyer  
**Adjustment:** `bonus_special` ₹5,000, notes marked with fixture marker

| Assertion | Result | Detail |
|---|---|---|
| Upsert idempotent | PASS | id 60 then 60 |
| Single DB row | PASS | count=1 |
| Bonus in calculation | PASS | bonus_total=5000 |
| Recalc does not double | PASS | 5000 → 5000 |

### Scenario 5 — Multi-brand Factor bank destination

**Factor user:** 2 (Balaji Kumar / EMP0077)  

| Assertion | Result | Detail |
|---|---|---|
| Brand A destination stored | PASS | brand `BR26W3Z5V8AD`, account 1 |
| Brand B destination stored independently | PASS | brand `BR_TEST_SECOND_BRAND`, account 1 |
| Changing B does not clear A | PASS | A remained active |
| Bank pick never uses first account silently | PASS | reflection tests |
| Live Factor HTTP cross-brand rejection | **UNVERIFIED** | table isolation verified; HTTP auth needs browser/session |

---

## Additional verified cases

| Case | Result |
|---|---|
| Future-dated draft salary (2027-01-01) | PASS |
| Active Oct salary remains ₹50,000 while draft exists | PASS |
| Adjustment route registered | PASS |
| Workspace This Month + History only (Settings removed) | PASS |
| PHP 7.4-safe syntax on modified files | PASS |
| Bank pick empty when no primary / invalid explicit id | PASS |

---

## Cleanup results

After successful scenarios:

| Artifact | Deleted |
|---|---|
| Marker salary structures | 50 |
| October fixture monthly summaries (no daily evidence) | 50 |
| Marker adjustments | 1 |
| Marker statutory notes rows | 4 |
| Fixture destinations (incl. disposable second brand) | 3 |

Post-cleanup verification:

- Marker salaries left = 0  
- Marker adjustments left = 0  
- October fixture attendance left = 0  
- `BR_TEST_SECOND_BRAND` destinations left = 0  
- September run `id=15` still present  

**Intentionally retained**

- All real employees / Factor identities / bank accounts  
- Pre-existing payroll run for 2026-09  
- Component catalog, templates, company statutory policy tables  
- Inactive historical destination row that existed before tests (id=1 deactivated history), except disposable test inserts removed by id  

---

## Unverified / live-only

1. Browser light/dark mode rendering of Payroll V3 + Employee Setup salary form.  
2. Full `generatePayrollDraft` through payslip release when day-level attendance evidence exists for every employee (CLI used monthly summaries; attendance readiness still flags missing daily evidence).  
3. Authorized browser session Factor `bankList` responses for payment readiness badges.  
4. Payslip employee self-service ACL in UI.  
5. Concurrent duplicate calculate requests under load.

---

## How to re-run locally

```bat
php writable\tests\hrms_payroll_v3_integration_test.php
php writable\tests\hrms_payroll_v3_integration_test.php --cleanup-only
```

Cleanup-only is safe only on the verified local `hrms_db` host checks inside the script.
