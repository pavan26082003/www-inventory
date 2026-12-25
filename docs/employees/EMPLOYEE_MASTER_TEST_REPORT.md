# Employee Master Test Report

Date: 2026-07-25  
Scope: Employee Master only  
Final result: **PASS with documented runtime limitations**

## Executive result

The active Employee Master implementation was audited and remediated without changing Recruitment, Exit, Appraisals, Payroll, Attendance, Assets, Finance, the shared HRMS shell, shared authentication contracts, or database schemas.

The final disposable integration run passed **49 of 49 tests**, with **0 failures** and **0 not-tested harness cases**. All fixture rows and fixture-uploaded files were removed. Post-run database counts and integrity invariants exactly match the pre-run baseline.

Authoritative machine-readable evidence:

- `writable/employee-master-audit/20260725-151117-ab55ceb7/audit-results.json`
- Repeat command: `php tests/employees/run_employee_master_audit.php`
- Read-only invariant command: `php tests/employees/run_employee_master_audit.php --snapshot`

Database changes: **none**. No product SQL was generated or executed.

## Environment

| Component | Audited value | Result |
|---|---:|---|
| Operating environment | Windows / AMPPS / local Apache at `http://localhost/index.php` | PASS |
| PHP CLI used | 8.2.31 | PASS for executed tests |
| Required compatibility target | PHP 7.4.33 | Static compatibility PASS; exact runtime NOT RUN |
| CodeIgniter | 4.1.1 | PASS |
| MySQL | 8.0.46 | PASS |
| JavaScript runtime for syntax checks | Node 24.15.0 | PASS |
| Browser acceptance | Codex in-app Chromium browser, authenticated disposable user | PASS |
| UI libraries | Vanilla JavaScript and Lucide | PASS for Employee pages |

No PHP 7.4.33 executable was present. `C:\Program Files\Ampps\php\php.exe` is PHP 8.2.31. The changed PHP was linted and scanned for PHP 8-only constructs (`match`, nullsafe calls, attributes, enums, readonly declarations, and PHP 8-only helper calls); none were found. Exact PHP 7.4.33 execution is therefore reported as **NOT RUN**, not simulated.

The installation has no root `spark` launcher, so `php spark routes` was unavailable. Route declarations were statically verified in `app/Config/HRMS_Routes.php`, and every affected route was exercised through authenticated HTTP tests.

## Baseline and cleanup invariants

| Invariant | Before | After | Result |
|---|---:|---:|---|
| Brand 1 active employees | 19 | 19 | PASS |
| Brand 2 active employees | 6 | 6 | PASS |
| Brand 1 active positions | 18 | 18 | PASS |
| Brand 1 seats | 26 | 26 | PASS |
| Brand 1 active primary assignments | 18 | 18 | PASS |
| Factor bank accounts | 21 | 21 | PASS |
| Factor documents | 2 | 2 | PASS |
| Employees with multiple active primary assignments | 0 | 0 | PASS |
| Seats with multiple active occupants | 0 | 0 | PASS |
| Cross-brand assignments | 0 | 0 | PASS |

The pre-run scoped source manifest contained 372 files. Re-hashing every baseline path found changes only in the Employee Master files listed in `EMPLOYEE_MASTER_CHANGED_FILES.md`. No baseline hash changed under Recruitment, Exit, Appraisals, Payroll, Attendance, Assets, Finance, HRMS shared assets, or shared configuration/routes.

Fixtures used unique `em-audit-*` identities with bcrypt passwords. The final fixture set included an explicit-permission Employee administrator without wildcard permission, a department-scoped manager, a self-service employee, a second-department employee, a second-brand decoy, an unlinked verified draft, and an inactive Factor identity. It also created fixture-owned organization units, positions, seats, assignments, bank accounts, documents, and GPS/photo attendance evidence. Cleanup ran in referential reverse order and returned:

```text
hrms_users=0, erp_users=0, factor_users=0
```

## Confirmed defects fixed

### EM-SEC-001 — arbitrary/cross-brand Factor asset access

Before remediation, Employee Factor document and bank endpoints accepted Factor user IDs without one Employee-scoped ownership decision. A user with general Employee viewing could reach arbitrary or other-brand Factor asset targets.

Fixed behavior:

- Employee create/update authority is required; `users.view` alone is insufficient.
- A linked Factor identity must resolve to exactly one employee in the authenticated brand.
- An unlinked pre-creation identity receives a 15-minute session grant only after exact Factor ID, email, and mobile verification.
- The grant is bound to authenticated Employee user, current brand, and Factor user; it expires, is cleared after employee linkage, and fails for a different actor/brand.
- Route, query, and form Factor IDs must agree.
- Bank/document IDs must belong to the authorized Factor user.
- Other-brand targets return non-enumerating `404`; missing authority returns `403`; duplicate linkage returns `409`; invalid input returns `422`.
- Exceptions remain in internal logs and client responses are generic.

Focused and full-suite reproductions pass.

### EM-PERM-002 — Employee administrator intent depended on nonexistent permission aliases

Employee Details all-employee scope and sensitive profile intent depended on `users.manage`, which is not present in the installed permission catalog. An explicit Employee administrator with `users.create`/`users.update` could manage Directory records but was incorrectly restricted to self-only details.

The Employee permission resolver now consistently recognizes the existing `users.create`, `users.edit`, and `users.update` permissions for Employee identity and Factor-asset management. View-only managers remain unable to write or verify Factor identities.

### EM-UI-003 — Add Employee modal focus entered a hidden section

The modal opened on Personal Details but attempted to focus the hidden eFactor ID field in Access & Status, leaving keyboard focus behind the modal. It now focuses visible First Name, closes with Escape, and returns focus to the invoking Add/Edit button.

### EM-UI-004 — Organization async navigation race

Leaving Organization while its tree request was in flight could execute the rejected request callback after the HRMS shell replaced the page, causing `Cannot set properties of null (setting 'innerHTML')`. The Employee Organization callback now verifies its target elements still exist. The focused navigation-race reproduction produces no new console error.

### EM-ERR-005 — Employee exception text exposure

Employee update/lifecycle/deactivate/delete and Factor bank/document failure paths could return exception details. These endpoints now log internal exception details and return generic client errors.

## Automated test results

| Area | Passed | Coverage |
|---|---:|---|
| Permissions | 6/6 | View-only identity denial, create/update intent, explicit administrator, manager same-department allow/different-department deny, Employee self-only access |
| Brand isolation | 6/6 | Actor/brand-bound grant, expiry, clearing, current-brand link, second-brand decoy, URL query hints, route/form mismatch |
| Identity | 4/4 | Exact ID/email/mobile triple, all mismatch dimensions, inactive identity, duplicate linkage `409`, stable Factor mapping |
| Organization | 5/5 | Baseline readiness, fixture hierarchy, parent/self/cycle guards, cross-brand parent denial, lifecycle and tree integrity |
| Positions and assignments | 4/4 | Position/seat lifecycle, approved headcount and vacancy creation, reporting cycle guard, single primary, single occupant, cross-brand denial |
| Movements | 1/1 | Position/seat transfer, ended-history preservation, new active primary, position lifecycle |
| Authentication/personas | 3/3 | Administrator, department manager, employee |
| Employee HTTP/UI partials | 5/5 | Directory, Employee Details, Organization, Positions & Workforce, Movements |
| Directory/profile lifecycle | 3/3 | Create, update with stable identity mapping, deactivate and disable login |
| Bank details | 3/3 | Hash/encryption/masking evidence, duplicate rejection, exactly one payroll primary, arbitrary bank ID denial |
| Documents | 3/3 | Owner binding, unsafe PHP upload rejection, arbitrary document ID denial |
| GPS/photo attendance entry point | 5/5 | Self-context eligibility, invalid coordinate range, inaccurate GPS, required live photo, posted employee ID ignored, synthetic photo check-in/out |
| Cleanup | 1/1 | Zero remaining fixture HRMS/ERP/Factor identities and restored invariants |
| **Total** | **49/49** | **PASS** |

The attendance test posted a generated 200×200 PNG as synthetic camera evidence and valid GPS coordinates for one fixture-owned check-in and check-out. Both attendance rows and uploaded evidence were removed. No Attendance source was modified.

## Browser acceptance

Authenticated acceptance covered Employee Directory, My Profile, Organization, Positions & Workforce, and Employee Movements.

| Viewport | Light | Dark | Root horizontal overflow | Result |
|---|---|---|---|---|
| 1440×900 | Covered | Covered | None | PASS |
| 1024×768 | Covered | Covered | None | PASS |
| 390×844 | Covered | Covered | None | PASS |

Additional observations:

- Directory search, scope/branch/designation/department/status filters, sortable headers, page size, and three-page pagination rendered with accessible controls.
- My Profile rendered only the authenticated employee record with Overview, Employment & Organization, Attendance & Leave, Performance, Personal & Documents, Compensation, Assigned Assets, and Access tabs.
- Organization, Positions & Workforce, and Movements completed asynchronous data loads at all requested sizes.
- The 390px Add Employee modal stayed within the viewport, used internal vertical scrolling, had no horizontal overflow, moved focus inside, closed on Escape, and restored launcher focus.
- Light and dark classes and computed body colors changed correctly; no root overflow occurred in either theme.
- The final Employee-page console check reported no errors or warnings.
- Lucide icons rendered on Employee pages. A pre-existing shared Dashboard warning for `data-lucide="scope"` is listed below and was not changed.

## Preserved workflows and contracts

- Existing Employee routes and successful response shapes are unchanged.
- Directory, Employee Details/My Profile, Organization, Position/Seat/Assignment, and Movement workflows remain intact.
- The configured workforce authority remains **Legacy Headcount**; no Recruitment authority or active workforce-plan data was changed.
- Factor schemas, shared authentication/session contracts, the shared HRMS shell, inactive duplicate views, and all database schemas are unchanged.
- No existing employee, hierarchy, assignment, demo, bank, document, or attendance record was normalized or deleted.

## Unresolved Employee Master defects

No reproducible in-scope Employee Master defect remains from this audit.

## External/report-only findings

These findings were not changed because they are shared, cross-module, configuration-owned, or require a separately reviewed migration/security decision:

1. Global application CSRF protection is disabled by `app/Config/App.php` (`csrf_protection = false`). This is a shared security configuration issue.
2. Shared sign-in authentication in `app/Models/Users_model.php` still accepts a plaintext password equality fallback after bcrypt verification. This is a shared authentication contract issue.
3. Employee bank encryption falls back to the hard-coded key string `hrms_factor_bank_key_v1_change_in_production` when no environment key is supplied. Key rotation needs environment ownership and a reviewed data migration.
4. The shared HRMS Dashboard references the unsupported Lucide icon name `scope`, producing a warning before Employee navigation. The Employee pages themselves finished with a clean console.
5. Recruitment currently has active workforce plans while Employee Positions reports Legacy Headcount authority/reconciliation mode. Authority was intentionally not changed.
6. Brand 2 organization data lacks the approved production company-root readiness found in Brand 1. The audit used and removed a temporary brand-2 decoy root only for isolation testing.

No external Attendance defect was confirmed by the tested self-attendance entry points.

## Runtime limitations

- Exact PHP 7.4.33 execution: **NOT RUN** because that binary is absent. Static PHP 7.4 compatibility checks passed.
- Physical mobile camera/GPS permission prompts and real sensor accuracy were not available in the desktop test environment. Server ownership, policy, validation, photo, GPS, and persistence paths were exercised with synthetic evidence.
- Product SQL review files were not created because no database change is required.

## Acceptance decision

Employee Master satisfies this audit's acceptance gate: all final in-scope automated tests pass, requested browser sizes/themes pass, confirmed defects are fixed, cleanup is complete, database invariants match, and no out-of-scope source or schema change was made.
