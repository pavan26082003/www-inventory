# Positions, Seats & Assignments V1

**Date:** 2026-07-24  
**Backup:** `writable/backup/employee-positions-workforce-v1-20260724-112712/`  
**Prior backups preserved:** rearchitecture, stabilization, organization-v1  
**Schema:** `writable/sql/employee_positions_workforce_v1.sql`  
**Harness:** `tests/employees/run_positions_workforce_v1_harness.php` → **28 PASS / 0 FAIL**  
**Evidence:** `writable/employee-positions-workforce-v1/harness-20260724-061022/`

**Verdict:** **POSITIONS, SEATS & ASSIGNMENTS V1 — READY**

---

## Architecture

| Concept | Table / owner |
|---------|----------------|
| Position | `hrms_positions` — capacity + reporting structure |
| Seat | `hrms_position_seats` — countable capacity units |
| Assignment | `hrms_employee_position_assignments` — occupancy history |
| Bootstrap review | `hrms_position_bootstrap_reviews` — review output only |
| Legacy planning | `hrms_headcount_plans` — **unchanged**; Recruitment Workforce source |
| Compatibility fields | `hrms_users.branch_id/department_id/designation_id` — retained |

Occupancy is **derived**:
- active primary assignment on seat → **filled**
- otherwise countable seat → **vacant**

No editable Filled/Recruiting/Joining status on seats in V1.

Gate order: Permission → Brand (session) → Scope → Relationships → Business Rules.  
Posted `brand_id` never authorizes.

---

## Schema

### hrms_positions
Unique `(brand_id, position_code)`. FK org unit / optional designation / branch / reports_to.  
Status: `active|frozen|inactive|abolished`.  
`approved_headcount` drives seat generation.

### hrms_position_seats
Unique `(brand_id, seat_code)`. FK position.  
Control: `active|frozen|future|abolished`. Occupancy not stored.

### hrms_employee_position_assignments
Employee + position + seat same brand. Types include `legacy_migration`.  
Status: `active|scheduled|ended|cancelled`. History preserved (end ≠ delete).

---

## Position vs Designation

- Designation ≠ Position.
- Designation is an optional attribute on a Position.
- Bootstrap may map plan designation into a Position but does not treat designation as capacity authority.

---

## Seat model / headcount consistency

- Increase approved headcount → create seats via service.
- Decrease → abolish **vacant** countable seats only.
- Reject decrease that would require removing occupied seats.
- Never delete assignment history.

---

## Assignment model

- One active primary assignment per employee.
- One active primary assignment per seat.
- Seat must belong to Position; all brands must match.
- Manual assign/correct requires reason + audit.
- Unambiguous legacy field sync on assign (dept via org-unit `legacy_department_id`, designation/branch from position).

---

## Bootstrap strategy

Sources: `hrms_headcount_plans`, org-unit↔department mapping, active employees.

Classifications:

| Code | Meaning |
|------|---------|
| AUTO_MAPPED | Unique dept+desig position; vacant seat; assigned |
| NEEDS_REVIEW | Create/map issues |
| NO_POSITION_MATCH | Employee has no matching position |
| OVER_CAPACITY | Match exists but no vacant seat |
| AMBIGUOUS | Multiple positions match |
| SKIPPED | Missing data / already assigned |

Idempotent: existing position codes skipped; review rows rewritten each run.  
Does **not** mutate Recruitment Workforce or delete headcount plans.

---

## Compatibility

- Employee Directory / Organization remain operational.
- Recruitment Workforce still reads `hrms_headcount_plans`.
- Parity KPIs show legacy planned vs new approved vs filled/vacant (informational).

---

## Brand isolation

Harness covers: foreign org unit, designation, reports_to, seat, employee; posted `brand_id` ignored — all **PASS**.

---

## Audit events

`position.created/updated/headcount_changed/reporting_changed/frozen/deactivated`  
`seat.created/frozen/activated/abolished`  
`employee.position_assigned/position_assignment_ended/position_assignment_corrected`

---

## Routes / APIs

Page: `GET /hrms/admin/page/employee-positions-workforce`

Prefix: `/hrms/admin/employees/positions-workforce/`

| Method | Path |
|--------|------|
| GET | `positions`, `positions/{id}` |
| POST | `positions/store`, `positions/update/{id}`, `positions/headcount/{id}` |
| POST | `positions/freeze|activate|deactivate/{id}` |
| GET | `seats`, `seats/{id}`, `vacancies` |
| POST | `seats/status/{id}` |
| POST | `assignments/assign`, `assignments/correct`, `assignments/end/{id}` |
| GET | `migration-review` |
| POST | `bootstrap` |
| GET | `positions-workforce-data` (workspace) |

---

## UI tabs

Positions · Seats & Headcount · Vacancies · Migration Review  
ERP `--ems-*` tokens; drawers for create/edit; no fake occupancy mutation.

---

## Files changed

- `writable/sql/employee_positions_workforce_v1.sql`
- `app/Models/HRMS/Employees/PositionModel.php`
- `app/Models/HRMS/Employees/PositionSeatModel.php`
- `app/Models/HRMS/Employees/EmployeeAssignmentModel.php`
- `app/Services/HRMS/Employees/PositionService.php`
- `app/Services/HRMS/Employees/EmployeeAssignmentService.php`
- `app/Services/HRMS/Employees/WorkforceService.php`
- `app/Services/HRMS/Employees/EmployeePermissionResolver.php`
- `API/V1/HRMS/Employees/PositionsWorkforceApiController.php`
- `API/V1/HRMS/Employees/EmployeeBaseApiController.php`
- `app/Config/HRMS_Routes.php`
- `app/Views/Hrms/pages/employees/positions-workforce.php`
- `tests/employees/run_positions_workforce_v1_harness.php`
- `docs/employees/POSITIONS_WORKFORCE_V1.md`

---

## Tests

| Area | Status |
|------|--------|
| Position CRUD | **PASS** |
| Reporting cycle/self prevention | **PASS** |
| Headcount increase / safe decrease / occupied reject | **PASS** |
| Assignment + double primary/seat prevention | **PASS** |
| Filled/vacant derivation | **PASS** |
| Cross-brand IDOR suite | **PASS** |
| Bootstrap idempotency + classifications | **PASS** |
| Legacy masters / org present / fixture cleanup | **PASS** |

### PASS / FAIL / NOT TESTED

**PASS:** Readiness criteria below; harness 28/28.

**FAIL:** None.

**NOT TESTED:**
- Browser visual QA / console
- Restricted manager persona HTTP
- Hiring Need / joining reservations
- Full Manager Change / Promotion-Transfer workflows
- Employment Periods

---

## Known limitations

- Reporting position structure exists; employee Manager Change not enabled.
- Reports-to with 0/multiple occupants is ambiguous until later resolution rules.
- Bootstrap may leave OVER_CAPACITY / AMBIGUOUS for review.
- Recruitment Workforce not cut over.
- Vacancy list excludes Recruiting/Joining statuses (no integration yet).

---

## Readiness checklist

| Criterion | Status |
|-----------|--------|
| Position CRUD | **PASS** |
| Headcount/seat consistency | **PASS** |
| Assignment integrity | **PASS** |
| Bootstrap idempotency | **PASS** |
| Cross-brand tests | **PASS** |
| Vacancy/filled calculations | **PASS** |
| Employee/Organization/Recruitment remain operational | **PASS** (smoke + harness) |

---

## Next phases (explicitly out of scope)

Hiring Need · candidate joining reservations · Manager Change · Promotion/Transfer automation · Employment Periods · Recruitment Workforce cutover · dropping legacy headcount plans / employee dept-desig-branch columns.
