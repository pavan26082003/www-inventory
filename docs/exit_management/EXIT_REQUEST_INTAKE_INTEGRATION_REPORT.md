# Exit Request Intake Integration Report

**Date:** 2026-08-07  
**Project:** `C:\Program Files\Ampps\www` (live)  
**Prefix:** `EXIT-REQUEST-UAT-20260807-`

---

## 1. Final verdict

```text
PASS — REQUEST-FIRST EXIT INTAKE ACCEPTED
```

Employee resignation intake now starts in Requests. Exit Management owns separation after conversion. Employee direct Exit create is disabled. My Exit is data-aware.

---

## 2. Before vs After workflow

### Before (removed)

```text
Employee → Exit Management → My Exit → Start resignation → Exit case created directly
```

### After (authoritative)

```text
Employee → Requests → Exit / Resignation Request → Submitted
→ Manager / HR Intake → Take into Exit Management → Exit case (submitted)
→ My Exit becomes visible → Manager Review → HR Review → Approval → Notice → Offboarding → Closure
```

Employer-initiated cases (termination, redundancy, etc.) still use HR **Create exit case** in Exit Management without Requests.

---

## 3. Request status model

| Status | Meaning for `exit_request` |
|---|---|
| `pending` | Submitted / awaiting intake |
| `under_intake_review` | Under intake review (available) |
| `returned_for_information` | Returned for information |
| `converted_to_exit` | Converted to Exit Management |
| `cancelled` | Cancelled by requester (pre-conversion) |
| `approved` / `rejected` | Retained for **non-exit** request types only; blocked for `exit_request` |

Exit Management vocabulary (`manager_review`, `approved`, `notice_active`, …) is **not** used as Request statuses.

---

## 4. Request → Exit conversion

| Item | Detail |
|---|---|
| Endpoint | `POST hrms/admin/requests/convert-to-exit` (+ API v1 alias) |
| Service | `App\Services\HRMS\Exit\ExitRequestIntakeService::convertRequestToExit` |
| Authorization | `exit.intake.convert` (also satisfied by `exit.cases.create`, `requests.manage`, `requests.approve.assigned`, `exit.manage`) + assigned inbox scope |
| Transaction | MySQL transaction around create + request update |
| Duplicate protection | Unique index `uq_hrms_exit_source_request` on `hrms_exit_records.source_request_id`; idempotent second call returns existing case |
| Link structure | Request: `linked_module=talent_exit`, `linked_record_id`, `status=converted_to_exit`. Exit: `source_request_id`, `source_module=hrms_requests`, `source_reference=request_code` |
| Case seed | resignation only; reason; requested LWD; initial `submitted`; no approved LWD / rehire decision / settlement |

Return-for-info: `POST hrms/admin/requests/return-for-information`.

---

## 5. Visibility lifecycle

| Employee state | Requests | My Exit |
|---|---|---|
| No request / no case | Visible (if Requests permitted) | **Hidden** |
| Request submitted (not converted) | Visible (pending) | **Hidden** |
| Converted | Visible (`Converted to Exit Management`) | **Visible** |
| Active Exit | Visible | **Visible** |
| Completed / withdrawn / historical | Visible | **Visible if any Exit case exists for the employee** (history intentionally employee-visible) |

Direct `#exit-my-exit` with no case: permission-safe empty state directing the employee to Requests (no org-wide Exit data).

---

## 6. Permission matrix

| Actor | Requests | Exit |
|---|---|---|
| Employee | `requests.create` / `requests.view`; cancel own open intake | `exit.self.view` / `exit.self.create` (case **inputs** only) / `exit.self.withdraw`; **no** `exit.cases.create` |
| Manager / HR intake | `requests.approve.assigned` or `requests.manage` + `exit.intake.convert` | Conversion creates case; Manager Review uses `exit.manager.review` |
| HR ops | Intake convert | `exit.cases.create` for employer cases; `exit.cases.approve` for separation decisions |

`exit.cases.approve` is **not** used as the conversion permission.

---

## 7. Files changed

- `app/Services/HRMS/Exit/ExitRequestIntakeService.php` *(new)*
- `app/Services/HRMS/Exit/ExitPermissionResolver.php`
- `app/Models/HRMS/HRMSRequestModel.php`
- `app/Models/HRMS/Exit/ExitManagementModel.php`
- `API/V1/HRMS/HRMSRequestsApiController.php`
- `API/V1/HRMS/Exit/ExitManagementApiController.php`
- `app/Config/HRMS_Routes.php`
- `app/Views/Hrms/pages/requests.php`
- `app/Views/Hrms/pages/exit/dashboard.php`
- `app/Views/Hrms/pages/index.php`
- `app/Views/Hrms/index.php`
- `database/exit_request_intake/01-precheck.sql`
- `database/exit_request_intake/02-apply.sql`
- `database/exit_request_intake/03-verify.sql`
- `writable/scripts/seed_exit_role_permissions.php`
- `docs/exit_management/PERMISSIONS_MATRIX.md`
- `tests/exit_management/run_exit_request_intake_uat.php` *(new)*
- `tests/exit_management/run_exit_management_full_uat.php`

---

## 8. DB / schema changes

Applied via `database/exit_request_intake/02-apply.sql`:

1. Extended `hrms_requests.status` ENUM with `under_intake_review`, `returned_for_information`, `converted_to_exit`.
2. Added unique key `uq_hrms_exit_source_request` on `hrms_exit_records.source_request_id` (NULLs allowed for legacy/direct cases).

Existing columns reused: `linked_module`, `linked_record_id`, `source_request_id`, `source_module`, `source_reference`.

---

## 9. Existing data compatibility

Legacy / HR-created Exit cases keep `source_request_id = NULL` and continue to work. My Exit remains available for employees who already have any Exit case. No forced backfill of Request links.

---

## 10. UI / flow evidence

Dedicated integration harness exercised the authoritative path end-to-end (service + DB + permissions):

```text
Employee submit exit_request
→ pending, no Exit row, My Exit hidden
→ duplicate request blocked
→ Approve/Reject blocked on Requests
→ Take into Exit Management (convert)
→ Exit EXIT-2026-XXXXXX status=submitted, source linked
→ Request converted_to_exit
→ My Exit visible
→ second convert idempotent (1 case)
→ cancel-after-convert blocked
→ cancel-before-convert → no case, My Exit hidden
→ HR direct termination without Request still works
→ cross-brand convert denied
→ Requests cannot mutate Exit status after conversion
```

Harness: `tests/exit_management/run_exit_request_intake_uat.php`  
Result: **24 PASS / 0 FAIL**, fixtures cleaned to **0**.

UI wiring present:

- Employee form: reason, requested LWD, optional attachment note (resignation only).
- Intake actions: **Take into Exit Management**, **Return for Information** (no “Approve resignation”).
- Exit create button: HR-only **Create exit case**; Start resignation removed.

Interactive browser click-through of remaining Exit browser scenarios (clearance, documents, etc.) remains listed for continuation after this intake change.

---

## 11. Security tests

| Test | Result |
|---|---|
| Employee lacks `exit.cases.create` (direct create path) | PASS |
| Duplicate conversion idempotent / one case | PASS |
| Duplicate Exit Request blocked | PASS |
| Cross-brand conversion denied | PASS |
| Requests cannot approve/reject Exit or mutate Exit status after conversion | PASS |
| Cancel after conversion blocked (use Exit withdrawal) | PASS |

---

## 12. Cleanup proof

Prefix `EXIT-REQUEST-UAT-20260807-*`:

- Remaining Requests = **0**
- Remaining Exit cases = **0**
- Remaining fixture users = **0**

---

## 13. Regression results

| Suite | Result |
|---|---|
| `run_exit_request_intake_uat.php` | **24 PASS / 0 FAIL** |
| `run_exit_management_audit.php` | **26 PASS / 0 FAIL** (1 NOT_RUN: PHP 7.4.33 runtime) |
| `run_exit_management_full_uat.php` | **47 PASS / 0 FAIL** (1 NOT_RUN: PHP 7.4.33; Requests external mutate risk now **PASS**) |

`REQUESTS_EXTERNAL_RISK` upgraded from KNOWN_EXCEPTION to **PASS** after removing Requests→Exit status writes.

---

## Product rule (confirmed)

Requests are the **intake boundary**.  
Exit Management is the **separation authority**.  
There is one resignation approval workflow — inside Exit — after conversion.
