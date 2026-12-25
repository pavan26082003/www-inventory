# Workforce Reconciliation & Authority V1

**Date:** 2026-07-24  
**Backup:** `writable/backup/employee-workforce-reconciliation-v1-20260724-114454/`  
**Schema:** `writable/sql/employee_workforce_reconciliation_v1.sql`  
**Harness:** `tests/employees/run_workforce_reconciliation_v1_harness.php` → **28 PASS / 0 FAIL / 1 NOT_TESTED**  
**Evidence:** `writable/employee-workforce-reconciliation-v1/harness-20260724-063333/`

**Verdict:** **WORKFORCE RECONCILIATION & AUTHORITY V1 — READY**

Preconditions held: Employee Identity Foundation V1 stable; Organization Management V1 ready; Positions, Seats & Assignments V1 ready. Foundations were not modified except additive wiring (permissions, workspace payload, routes).

**Production brands were not left on Positions authority.** Default remains `legacy_headcount`.

---

## Current legacy vs new parity

| Source | Tables | Role in V1 |
|--------|--------|------------|
| Legacy | `hrms_headcount_plans` | Still authoritative by default; Recruitment Workforce unchanged |
| New | `hrms_org_units`, `hrms_positions`, `hrms_position_seats`, `hrms_employee_position_assignments` | Candidate authority; reconciled and readiness-gated |

Parity view columns: Position/Group · Legacy Plan · New Approved · Filled · Vacant · Difference · Status.

Statuses:

| Status | Meaning |
|--------|---------|
| RECONCILED | Plan and approved align; no open unmapped/ambiguous/over-capacity in group |
| HEADCOUNT_MISMATCH | Legacy planned ≠ new approved |
| EMPLOYEE_UNMAPPED | Active employees in group lack primary assignment (and no exception) |
| OVER_CAPACITY | Filled > approved or unresolved over-capacity mapping |
| AMBIGUOUS | Unresolved multi-position match for employee |
| NO_LEGACY_PLAN | Position/group with no matching headcount plan |
| NO_NEW_POSITION | Headcount plan with no matching position |
| EXCLUDED_WITH_REASON | Group fully covered by approved exceptions |

Reconciliation is **read-only** unless HR runs an explicit correction (map / create position / adjust headcount / accept exception).

---

## Unresolved mappings

Migration Review workspace surfaces:

- Bootstrap classifications: AUTO_MAPPED, NEEDS_REVIEW, AMBIGUOUS, OVER_CAPACITY, NO_POSITION_MATCH, SKIPPED
- Live unmapped active employees
- Supported corrections only through services:
  - Map employee → Position/Seat (`EmployeeAssignmentService`)
  - Create missing Position (`PositionService`)
  - Adjust approved headcount (`PositionService::adjustApprovedHeadcount`)
  - Accept exception with mandatory reason (`hrms_workforce_exceptions`)

Gate order: Permission → Brand (session) → Scope → Business Rule → Reason → Audit.  
No direct ID edits, no history delete, no bypass of occupied-seat safety.

---

## Readiness rules

Per brand, `WorkforceReconciliationService::assessReadiness()` returns `READY` or `NOT_READY` with blockers:

1. Every active employee has exactly one valid active primary assignment **or** an approved exception
2. No unresolved critical AMBIGUOUS for active unmapped workforce
3. No unresolved OVER_CAPACITY affecting active workforce
4. `approved_headcount` matches countable seats on active/frozen positions
5. No cross-brand assignment references
6. No duplicate primary seat (or employee) occupancy
7. Active assignments point to valid active/frozen Position and countable Seat

Authority activation is refused while `NOT_READY`.

---

## Authority mechanism

Table: `hrms_workforce_authority` (brand PK).

| Value | Meaning |
|-------|---------|
| `legacy_headcount` | Default when no row; reconciliation mode |
| `positions` | Positions & Seats authoritative for demand |

- Existing brands are **not** auto-switched
- Activate: privileged intent `workforce.authority.manage`, readiness READY, mandatory confirmation + reason, audit `workforce.authority.activated`
- Rollback to legacy (allowed while Recruitment not permanently cut over): confirmation + reason, audit `workforce.authority.rolled_back`
- Authority brand always from authenticated server context; posted `brand_id` ignored

UI banners:

- Legacy: “Position workforce is in reconciliation mode.”
- Positions: “Positions & Seats are authoritative.”

---

## Canonical Workforce Demand contract

`WorkforceDemandService` is the single normalized demand API:

- `brand`, org/position/designation context
- `approved_capacity`, `minimum_capacity` (where relevant)
- `filled`, `vacant`
- Placeholders: `recruiting`, `joining` (null under positions until allocated)
- `unallocated_need` + `unallocated_need_meaning`

| Authority | Calculation |
|-----------|-------------|
| legacy_headcount | Safe wrap of existing `WorkforcePlanningService` (pipeline gap math) |
| positions | Position/Seat/Assignment counts; **`unallocated_need` = CURRENT VACANT CAPACITY ONLY** |

**Intended future consumers (not cut over in this task):**

- Employee Positions & Workforce page (already reads demand in workspace)
- Recruitment Dashboard
- Hiring Request service
- Recruitment Workforce page

Do not invent parallel formulas in those modules.

---

## Permissions

| Intent | Capability keys (compat maps retained) |
|--------|----------------------------------------|
| `workforce.view` | `employees.workforce.view` + legacy headcount/dept/users/recruitment view keys |
| `workforce.manage` / `workforce.reconcile` | `employees.workforce.reconcile` + manage keys |
| `workforce.authority.manage` | `employees.workforce.authority.manage` + `users.manage` (high privilege) |

---

## Brand isolation

- Reconciliation / readiness / authority scoped to session brand
- Cross-brand employee map/exception fails
- Activating Brand2 cannot authorize Brand1
- Posted `brand_id` stripped on mutating endpoints

---

## Audit

| Event | When |
|-------|------|
| `workforce.reconciliation.corrected` | Map / create position / headcount adjust / exception |
| `workforce.employee_mapping.resolved` | Employee mapped to seat |
| `workforce.exception.accepted` | Exception accepted |
| `workforce.authority.activated` | Positions authority on |
| `workforce.authority.rolled_back` | Legacy authority restored |

Payload includes brand, actor, before/after, reason.

---

## Routes / APIs

Base: `hrms/admin/employees/positions-workforce`

| Method | Path | Intent |
|--------|------|--------|
| GET | `/reconciliation` | view |
| GET | `/readiness` | view |
| GET | `/authority` | view |
| POST | `/authority/activate` | authority.manage |
| POST | `/authority/rollback` | authority.manage |
| GET | `/demand` | view (`?source=legacy_headcount\|positions` optional force for parity) |
| POST | `/reconcile/map-employee` | reconcile |
| POST | `/reconcile/create-position` | reconcile |
| POST | `/reconcile/adjust-headcount` | reconcile |
| POST | `/reconcile/accept-exception` | reconcile |

Existing Positions/Seats/Assignments/Bootstrap routes unchanged.

---

## Files changed

**New**

- `writable/sql/employee_workforce_reconciliation_v1.sql`
- `app/Models/HRMS/Employees/WorkforceAuthorityModel.php`
- `app/Models/HRMS/Employees/WorkforceExceptionModel.php`
- `app/Services/HRMS/Employees/WorkforceDemandService.php`
- `app/Services/HRMS/Employees/WorkforceReconciliationService.php`
- `app/Services/HRMS/Employees/WorkforceAuthorityService.php`
- `tests/employees/run_workforce_reconciliation_v1_harness.php`
- `docs/employees/WORKFORCE_RECONCILIATION_AUTHORITY_V1.md`

**Updated**

- `app/Services/HRMS/Employees/WorkforceService.php`
- `app/Services/HRMS/Employees/EmployeePermissionResolver.php`
- `API/V1/HRMS/Employees/PositionsWorkforceApiController.php`
- `API/V1/HRMS/Employees/EmployeeBaseApiController.php`
- `app/Config/HRMS_Routes.php`
- `app/Views/Hrms/pages/employees/positions-workforce.php`

---

## Tests

| Case | Result |
|------|--------|
| reconciled plan / headcount mismatch / employee unmapped / over capacity / no legacy plan / no new position | PASS |
| ambiguous bootstrap classifier | NOT_TESTED (no live AMBIGUOUS bootstrap rows in fixture brand) |
| readiness blockers + READY case | PASS |
| authority blocked when NOT_READY | PASS |
| authority allowed when READY + rollback | PASS |
| cross-brand IDOR / brand isolation | PASS |
| canonical demand legacy + positions | PASS |
| Recruitment coverage unchanged | PASS |
| bootstrap / exception idempotency | PASS |
| production brand left on legacy | PASS |

---

## Known limitations

- Recruitment Workforce / Dashboard / Hiring Requests still use legacy planning formulas directly (documented cutover later)
- Positions-source `unallocated_need` is vacant seats only — Recruiting/Joining seat statuses are not implemented
- Promotion / Transfer / Manager Change / Exit / Employment Periods not in scope
- `hrms_headcount_plans` retained; not deleted
- AMBIGUOUS classifier covered by readiness blockers when present; harness marks classifier presence NOT_TESTED if bootstrap has none
- Final visual redesign deferred; Migration Review extended functionally only

---

## Out of scope (unchanged)

- Employee Directory
- Organization structure
- Positions/Seats/Assignments integrity rules
- Recruitment cutover
