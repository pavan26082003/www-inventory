# Appraisal E2E Retest Checklist (Human Tester)

Use after workflow/permission fixes. Prefer a **fresh login** so permission cache refreshes.

---

## 0. Setup smoke

| Step | Role | Action | Expected UI | Expected data | If failed, capture |
|------|------|--------|-------------|---------------|--------------------|
| 0.1 | Admin | Confirm SQL tables exist | N/A | Six enterprise tables present | `SHOW TABLES LIKE 'hrms_appraisal_%'` |
| 0.2 | Admin | Confirm approval perms exist | Roles matrix shows Approvals keys | `appraisals.approvals.%` rows | Permissions query screenshot |
| 0.3 | Admin/HR | **Log out and log in** | Session has new perms | Context includes approvals.manage | Network `/hrms/admin` load |

---

## A. Cycle → self → manager

| Step | Role | Page | Action | Expected UI | Expected DB/status |
|------|------|------|--------|-------------|--------------------|
| 1 | HR/Admin | Cycles | Create cycle, set dates, template | Success toast | `hrms_appraisal_cycles` row |
| 2 | HR/Admin | Cycles | Publish + assign employee(s)/reviewer | Assigned count > 0 | Assignment `not_started` / ready |
| 3 | Employee | My Self Review | Save draft, then Submit | Status submitted; edit locked | Assignment `self_submitted` |
| 4 | Manager | Team Reviews | Open employee, add rating + recommendation, Submit | Submitted | Assignment `manager_submitted`; recommendation row; department approval step `pending` |

**Fail capture:** response JSON of submit endpoints + assignment/step `SELECT`.

---

## B. Department approval

| Step | Role | Page | Action | Expected UI | Expected DB/status |
|------|------|------|--------|-------------|--------------------|
| 5 | Admin/HR or Dept Head | Approval Desk | Filter cycle → see pending row | Chip **Approval Pending**; step = Department | `approval_steps.step_key=department_head`, `status=pending` |
| 5b | Admin/HR | Approval Desk | Build Queue (optional, with cycle selected) | Toast with created counts | No duplicate active dept steps |
| 6 | Dept-capable user | Approval Desk | Select row → Step=Department → Approve + Save | Toast success; next step Ready for HR / calibration | Dept step `approved`; assignment may move `hr_calibration` |
| 6b | Management-only user (if available) | Same | Try Department approve | Error: no permission for department step | No status change |

**Fail capture:** POST `/hrms/admin/appraisals/approval-desk/action` body + JSON error.

---

## C. HR Calibration

| Step | Role | Page | Action | Expected UI | Expected DB/status |
|------|------|------|--------|-------------|--------------------|
| 7a | HR | Calibration | Open employee **before** dept approve | **Calibration blocked** banner; Save/Finalize disabled | No finalize |
| 7 | HR | Calibration | After dept approve, open row | Banner gone; workspace editable | Can save |
| 8 | HR | Calibration | Set rating/grade/recommendation note → Finalize | Success | Calibration `finalized`; final result `finalized`; management step `pending` |

**Fail capture:** calibration save/finalize JSON; if “approval table missing”, import schema.

---

## D. Management approval → publish → lock

| Step | Role | Page | Action | Expected UI | Expected DB/status |
|------|------|------|--------|-------------|--------------------|
| 9 | Admin/Management | Approval Desk | See management pending | Step = Management Final Approval | `step_key=management`, `pending` |
| 10 | Management-capable | Approval Desk | Approve | Success | Step `approved` |
| 10b | Dept-only user | Same | Try management approve | Permission error | Unchanged |
| 11 | HR | Final Results | Open finalized row | Publish enabled only if management approved; else shows pending block note | `can_publish=true` only when clear |
| 11b | HR | Final Results | Publish | Published | Final result + assignment `published` |
| 12 | HR | Final Results | Lock | Locked chip | `locked` / `locked_at` set |

**Fail capture:** publish JSON when blocked (`Management final approval is pending`).

---

## E. Letter → acknowledgement → action requests → CSV → notifications

| Step | Role | Page | Action | Expected UI | Expected DB/status |
|------|------|------|--------|-------------|--------------------|
| 13 | HR | Final Results | Generate letter type | Letter listed; Open works | `hrms_appraisal_letters.relative_path` under `files/users/...` |
| 14 | Employee | Final Results (own) | Acknowledge | Acknowledged chip | `hrms_appraisal_acknowledgements` row; letter `acknowledged_at` if applicable |
| 15 | HR | Final Results | Create Action Requests | Labels: Queued for Payroll/Employee Master, Pending Processing | `action_requests` rows; no duplicates on second click |
| 16 | HR | Final Results | Export CSV | Recommendations readable (not `Array`) | CSV download |
| 17 | HR | Final Results | Notifications panel | Workflow events listed | `hrms_appraisal_notifications` / audit rows |

---

## Permission regression matrix

| Login as | Can open Approval Desk | Can approve Dept | Can approve Management | Can calibrate | Can publish |
|----------|------------------------|------------------|------------------------|---------------|-------------|
| Admin | Yes | Yes | Yes | Yes | Yes |
| HR | Yes | Yes (broad/role) | Yes | Yes | Yes |
| Department head (dept.manage only) | Yes | Yes | No | No | No |
| Manager (team only) | No / read if granted | No | No | No | No |
| Employee | No | No | No | No | Own ack only |

---

## Current live stuck items (this DB, before retest)

Useful for continuing mid-flight data:

- Assignments `11`, `13`: `manager_submitted`, department `pending` → approve dept first  
- Assignment `12`: `finalized`, management `pending` → approve management, then publish  

---

## Sign-off

| Tester | Date | Environment | Pass/Fail | Notes |
|--------|------|-------------|-----------|-------|
| | | | | |
