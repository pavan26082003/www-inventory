# Appraisal Blank Slate + Downstream Actions Inbox

**Date:** 2026-07-22  
**Backup:** `writable/backup/appraisals-blank-slate-20260722-083843/`  
**Pointer:** `writable/backup/APPRAISALS_BLANK_SLATE_CURRENT.txt`  
**Seed run:** `BLANK-20260722-085020` (`writable/appraisals-e2e/blank_slate_seed_result.json`)

---

## Phase 1 — Blank slate wipe

- Script: `tests/appraisals/e2e/blank_slate_wipe.php`
- Backed up all `hrms_appraisal_%` tables (~9 MB SQL), then deleted **1043** rows across **27** tables.
- Remaining appraisal rows after wipe: **0**
- Kept: users, departments, designations, attendance, payroll structures

---

## Phase 2 — Appraisal Actions inbox + apply

### Inbox

- HRMS **Requests** → new tab **Appraisal Actions**
- Endpoints:
  - `GET hrms/admin/requests/appraisal-actions`
  - `POST hrms/admin/requests/appraisal-actions/apply`
  - `POST hrms/admin/requests/appraisal-actions/reject`
- Service: [`AppraisalDownstreamApplyService.php`](app/Services/HRMS/Appraisals/AppraisalDownstreamApplyService.php)

### Apply behavior

| Action | Effect |
|--------|--------|
| `payroll_increment` | Revises CTC/gross via `HRMSPayrollModel::saveEmployeeSalaryStructure` from recommendation `%` or amount |
| `employee_promotion` | Updates `hrms_users.designation_id` (requires `new_designation_id`) |
| Reject | Cancels action; no payroll/master change |

- Processor mapping fixed for `payroll_increment` / `employee_promotion` → correct `target_module`
- ERP `markCompleted` / `markRejected` added on [`ErpUniversalRequestService`](app/Services/ERP/ErpUniversalRequestService.php)

### Calibration

- Proposed designation (`new_designation_id`) required when promotion = recommended on finalize
- Persisted into recommendation payload for downstream actions

---

## Phase 3 — Fresh seed + apply smoke

Created:

| Entity | ID |
|--------|----|
| Rating scale | 8 |
| Weight profile | 8 |
| Template | 14 |
| Cycle | 17 (`CYC-BLANK-20260722-085020`) |
| Assignments | 4 (dept Production eligible) |

Inbox apply smoke (Balaji EMP0077 / user 41):

| Check | Result |
|-------|--------|
| Inbox pending | 2 (increment + promotion) |
| Salary increment 10% | gross **34200 → 37620** (structure id 48) |
| Promotion apply | designation updated path executed (target designation id 1) |

Scripts:

- `tests/appraisals/e2e/blank_slate_wipe.php`
- `tests/appraisals/e2e/blank_slate_seed_and_apply.php`

---

## Operator path going forward

1. Run appraisals through publish/lock  
2. Review & Finalize → **Create Downstream Actions**  
3. **Requests → Appraisal Actions → Approve & Apply** (Payroll / HR)  
4. Salary structure / designation updated only on approve  

Full Self→Manager→… browser lifecycle can continue on cycle **17** using the seeded template/assignments.
