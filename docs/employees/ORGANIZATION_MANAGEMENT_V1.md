# Organization Management V1

**Date:** 2026-07-24  
**Backup:** `writable/backup/employee-organization-v1-20260724-111349/`  
**Prior Employee backups preserved:** rearchitecture + stabilization folders  
**Schema:** `writable/sql/employee_organization_v1_org_units.sql`  
**Harness:** `tests/employees/run_organization_v1_harness.php` → **23 PASS / 0 FAIL**  
**Evidence:** `writable/employee-organization-v1/harness-20260724-055212/`

**Verdict:** **ORGANIZATION MANAGEMENT V1 — READY**

---

## Architecture

Additive org-unit hierarchy under the Employees domain.

| Layer | Ownership |
|-------|-----------|
| `hrms_org_units` | Authoritative organization structure for V1 |
| `hrms_departments` / designations / branches | Unchanged operational masters (Employee Setup) |
| Org Chart UI | Renders from `hrms_org_units` only (no parallel hierarchy) |
| Reporting V1 | Organization-unit heads only (not full manager lines) |
| Positions / Seats / Employment Periods | **Not built** |

Gate order on mutations: **Permission → Brand (session) → Scope → same-brand relationships → business rules**.

Posted `brand_id` is never used for authorization.

Identity foundation constraints preserved:

- No change to employee ID semantics / ERP identity / login session
- No `manager_user_id` on `hrms_users`
- `head_employee_id` = HRMS `employee_id` only

---

## Schema

Table: `hrms_org_units` (MySQL 5.7 compatible)

| Column | Notes |
|--------|-------|
| id | PK |
| brand_id | Required; FK → `hrms_brands` |
| parent_id | Nullable; FK → self; same-brand enforced in service |
| unit_type | `company\|business_unit\|division\|department\|team\|custom` (no forced depth order) |
| code / name | Unique `(brand_id, code)` |
| legacy_department_id | Nullable; unique per brand when set; FK → `hrms_departments` |
| branch_id | Nullable; same-brand validated |
| head_employee_id | Nullable; HRMS employee id; same-brand validated |
| status | `active\|inactive` |
| sort_order, effective_from/to | |
| created_by_user_id / updated_by_user_id | HRMS actors |
| created_at / updated_at | |

Cycle prevention is application-enforced (self / descendant parent rejected).

---

## Compatibility strategy

- Existing Department / Designation / Branch routes and pages remain operational.
- Employee Directory, Setup, Movements, Positions placeholder unchanged.
- Recruitment Workforce source unchanged.
- No historical FK migration off `hrms_users.department_id`.

---

## Bootstrap mapping

Idempotent: legacy `hrms_departments` → org unit `unit_type=department` with `legacy_department_id`.

- Skips rows already mapped (`UNIQUE brand_id + legacy_department_id`)
- Does **not** invent Teams from Designations
- Maps department manager to `head_employee_id` only when that employee is in-brand
- Reviewable via `GET .../bootstrap-status` and `POST .../bootstrap-departments`

Bootstrap department mappings are intentional safe fixtures (retained after harness).

---

## Permissions

| Intent | Legacy keys |
|--------|-------------|
| `organization.view` | departments/designations/branches view (+ manage/users.view) |
| `organization.manage` | departments.manage / create / edit / update / delete / users.manage |

---

## Brand isolation

| Probe | Result |
|-------|--------|
| Brand1 read Brand2 unit | **PASS** (not found) |
| Brand1 unit → Brand2 parent | **PASS** (rejected) |
| Brand1 unit → Brand2 head | **PASS** (rejected) |
| Brand1 unit → Brand2 branch | **PASS** (rejected) |
| Payload `brand_id=2` on create | **PASS** (ignored; unit stays brand1) |
| List/tree/search | Brand-scoped only |

---

## Routes / APIs

Page: `GET /hrms/admin/page/employee-organization`

| Method | Path | Purpose |
|--------|------|---------|
| GET | `/hrms/admin/employees/organization-data` | Workspace summary |
| GET | `.../organization/summary` | Counts by type |
| GET | `.../organization/tree` | Nested tree (+ people counts via legacy dept) |
| GET | `.../organization/units` | List/search/filter |
| GET | `.../organization/units/{id}` | Details |
| GET | `.../organization/reporting` | Org-head summary |
| GET | `.../organization/bootstrap-status` | Mapping status |
| POST | `.../organization/units/store` | Create |
| POST | `.../organization/units/update/{id}` | Update |
| POST | `.../organization/units/move/{id}` | Move (reason required) |
| POST | `.../organization/units/head/{id}` | Assign/clear head |
| POST | `.../organization/units/activate/{id}` | Activate |
| POST | `.../organization/units/deactivate/{id}` | Deactivate |
| POST | `.../organization/bootstrap-departments` | Idempotent bootstrap |

---

## UI

Workspace tabs:

1. **Structure** — tree table, search/type/status/branch filters, Add Child / Edit / Move / Assign Head / Activate-Deactivate / View (drawer)
2. **Org Chart** — same `hrms_org_units` tree; expand/collapse; search/branch filter; people summary for mapped departments
3. **Reporting** — organization heads only; explicit note that individual manager hierarchy is not authoritative yet

Uses `--ems-*` tokens; co-located CSS/JS; no fake success actions.

---

## Files changed

- `writable/sql/employee_organization_v1_org_units.sql`
- `app/Models/HRMS/Employees/OrgUnitModel.php` *(new)*
- `app/Models/HRMS/Employees/OrganizationModel.php` *(new)*
- `app/Services/HRMS/Employees/OrganizationService.php`
- `app/Services/HRMS/Employees/EmployeePermissionResolver.php`
- `API/V1/HRMS/Employees/OrganizationApiController.php`
- `API/V1/HRMS/Employees/EmployeeBaseApiController.php`
- `app/Config/HRMS_Routes.php`
- `app/Views/Hrms/pages/employees/organization.php`
- `tests/employees/run_organization_v1_harness.php`
- `docs/employees/ORGANIZATION_MANAGEMENT_V1.md`

---

## Tests

| Case | Status |
|------|--------|
| create root / child / nested | **PASS** |
| update | **PASS** |
| move valid | **PASS** |
| cycle prevention / self parent | **PASS** |
| cross-brand parent/unit/head/branch | **PASS** |
| head assignment | **PASS** |
| activate/deactivate | **PASS** |
| bootstrap idempotency | **PASS** |
| tree + search/filter | **PASS** |
| posted brand_id ignored | **PASS** |
| legacy masters intact | **PASS** |
| ORGV1TEST cleanup (no leftovers) | **PASS** |

### PASS / FAIL / NOT TESTED

**PASS:** All readiness criteria below; harness 23/23.

**FAIL:** None.

**NOT TESTED:**

- Browser console / full visual QA
- Restricted manager persona HTTP IDOR on org endpoints
- Authenticated HTTP smoke of every org route (service harness covers domain rules)

---

## Readiness checklist

| Criterion | Status |
|-----------|--------|
| Org tree CRUD works | **PASS** |
| Cycle prevention works | **PASS** |
| Cross-brand tests pass | **PASS** |
| Existing Employee masters operational | **PASS** |
| Bootstrap idempotent | **PASS** |
| Org Chart from same authoritative hierarchy | **PASS** |

---

## Known limitations

- Org head ≠ complete employee reporting line (Positions phase).
- People counts on chart only for units with `legacy_department_id`.
- No drag/drop org editing.
- Manager Change remains unsupported.
- Flexible types are not forced into a single corporate depth model.

---

## Next phase: Positions & Seats

Out of scope for V1 (do not create yet):

- `hrms_positions`
- `hrms_position_seats`
- `hrms_employee_position_assignments`
- `hrms_employment_periods`
- Authoritative manager reporting / Manager Change
- Recruitment Workforce cutover
