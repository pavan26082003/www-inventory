# Employee Master Rearchitecture Report

**Date:** 2026-07-24  
**Backup:** `writable/backup/employee-master-rearchitecture-20260724-102911/`  
**Plan amendments:** All 12 approved architectural amendments applied before implementation.

---

## 1. Architecture Before

- Monolithic [`HRMSEmployeeModel`](app/Models/HRMS/HRMSEmployeeModel.php) (~3815 lines) + [`HRMSEmployeesApiController`](API/V1/HRMS/HRMSEmployeesApiController.php) (~1541 lines).
- Identity: `hrms_users.id` = HRMS employee; `external_user_id` = ERP bridge; `factor_user_id` = eFactor link.
- Login/session: `hrms_user_id` = current HRMS employee (unchanged this pass).
- No central identity resolver; identity SQL scattered.
- Nav: Employee List / Departments / Designations only.

## 2. Architecture After

```
Legacy URLs → thin HRMSEmployeesApiController delegates
New workspaces → API/V1/HRMS/Employees/*
                → Services (Profile, Movement, Organization, Workforce, Identity)
                → Models (EmployeeBaseModel + existing HRMSEmployeeModel persistence)
```

- `EmployeeIdentityResolver` consumed by **new Employees domain only** (login/session not broadly refactored).
- Shared identity reads for Directory enrichment: ERP layer (`erp_users`), not Factor per-row.
- Factor remains for verify/sync + factor-assets.
- Positions & Workforce: `PositionsWorkforceApiController` → `WorkforceService` → `WorkforcePlanningService` / employee headcount models (**not** HiringJobsApiController).
- Movements: promotion/transfer/position/status/temp assignment only — **not** Exit/Onboarding; **not** appraisal action queues.
- Organization aggregates masters; **Employee Setup** is master-configuration owner.

## 3. Identity Authority Matrix

| Layer | Authority |
|-------|-----------|
| `factor_db2.users` | Upstream eFactor account source (verify/sync only) |
| `erp_db.erp_users` | Canonical ERP-consumable shared identity (name/email/phone/photo/status) |
| `erp_user_brand_access` / module / roles | Brand & module membership (not `brand_id` on `erp_users`) |
| `hrms_users` | Brand-scoped employment; stable `employee_id`; org/lifecycle fields |
| Duplicate name/email/phone on `hrms_users` | **One-way compatibility mirrors** after successful ERP/eFactor sync — not independent authority |

**Compatibility fact:** sync often sets `erp_users.id = factor_db2.users.id`. Concepts remain distinct even when numbers match.

## 4. ID Semantic Matrix

| Usage | Type |
|-------|------|
| `hrms_users.id` / most HRMS `user_id` / `employee_user_id` | **HRMS EMPLOYEE ID** |
| `hrms_users.external_user_id` / API `erp_user_id` | **ERP USER ID** |
| `hrms_users.factor_user_id` / request `efactor_user_id` | **FACTOR USER ID** |
| Session `hrms_user_id` | **HRMS EMPLOYEE ID** (preserved) |
| Login edge `user_id` | **ERP USER ID** (bridge) |
| Onboarding `main_user_id` | **FACTOR** (context-specific) |
| DMS `subject_user_id` | **ERP** (typically) |
| Attendance punch fallback Factor→`external_user_id` | **UNKNOWN risk** — documented; not migrated this pass |
| Payroll bank Factor fallbacks | **UNKNOWN risk** — documented; not migrated this pass |
| Tracking actor ID collapse | **UNKNOWN / STOP for Tracking cutover** — out of scope this pass |

## 5. Dependency Matrix (summary)

Full audit rows live in Phase 0 research. Critical operational FKs (Attendance daily, Leave requests, Payroll salary, Appraisals assignments, Exit `user_id`, Roles `hrms_user_roles`) use **HRMS employee id** and remain untouched.

## 6. Duplicate Data Audit (executed 2026-07-24)

| Metric | Count |
|--------|------:|
| `hrms_users` | 26 |
| With `external_user_id` | 26 |
| With `factor_user_id` | 26 |
| Same external=factor | 26 |
| Diff external≠factor | 0 |
| Duplicate `(brand_id, external_user_id)` | **0** |
| Drift MATCH (name+email vs ERP) | 21 |
| CONFLICT | 3 (ids 9, 41, 94) |
| ORPHAN_ERP_LINK | 2 (ids 52, 56) |

**Decision:** Do **not** add UNIQUE constraint yet. Do **not** auto-overwrite CONFLICT/ORPHAN rows. Resolve manually later.

SQL: [`writable/sql/employee_master_identity_audit.sql`](writable/sql/employee_master_identity_audit.sql)

## 7. Brand Isolation Audit

| Surface | Status |
|---------|--------|
| Employee detail by id+brand | Resolver `assertEmployeeInBrand` — SQL smoke: employee 1 brand1 OK, brand2 count 0 |
| Create/update/lifecycle | Brand from session; assert on update/lifecycle |
| Organization / Setup / Workforce pages | Brand from session via `getHrmsBrandId()` |
| Lists / search / pickers / KPIs / exports | **Partial** — existing list queries already brand-scoped; dedicated IDOR suite for pickers/exports/dashboard aggregates = **NOT TESTED** end-to-end in browser |
| Posted `brand_id` trust | New controllers ignore posted brand; use server context |

Gates: **Permission → Brand → Scope → Business Rule** encoded in `EmployeeBaseApiController`.

## 8. Files Changed

**New**
- `app/Services/HRMS/Employees/*` (Identity, Permission, Scope, Profile, Movement, Organization, Workforce)
- `app/Models/HRMS/Employees/EmployeeBaseModel.php`
- `API/V1/HRMS/Employees/*` (Base, Directory, Organization, PositionsWorkforce, Movements, Setup)
- Views: `organization.php`, `positions-workforce.php`, `movements.php`, `setup.php`, `branches.php`
- Docs under `docs/employees/`
- `writable/sql/employee_master_identity_audit.sql`

**Modified**
- `API/V1/HRMS/HRMSEmployeesApiController.php` — thin delegates for create/update/lifecycle/verify
- `app/Config/HRMS_Routes.php` — workspace routes
- `app/Controllers/HRMS/HRMSBaseController.php` — view map only (no login refactor)
- `app/Views/Hrms/index.php` — Employees nav
- `HRMS_Assets/js/hrms.js` — ROUTES

## 9. SQL Migrations

- None destructive.
- Audit-only SQL script added.
- No UNIQUE `(brand_id, external_user_id)` applied.

## 10. Compatibility Layer

- Legacy routes/URLs retained.
- Create/update/lifecycle/verify → `EmployeeProfileService` (single path).
- Response parity: legacy still returns `employee_id`; additive `erp_user_id` included.
- Headcount write routes still on Recruitment HiringJobs (unchanged). Employee PositionsWorkforce **reads** via WorkforceService only.
- Appraisal action requests **not** consumed by MovementService.
- Exit/Onboarding ownership unchanged.

See [`EMPLOYEE_MASTER_MIGRATION_MAP.md`](EMPLOYEE_MASTER_MIGRATION_MAP.md).

## 11. Tests Run

| Test | Result |
|------|--------|
| PHP lint all new Employees PHP files | PASS |
| Identity SQL resolve erp 177 → employee 1 brand 1 | PASS |
| Cross-brand assert employee 1 brand 2 | PASS (0 rows) |
| Drift/duplicate audit queries | PASS (executed) |
| Stabilization harness (`tests/employees/run_stabilization_harness.php`) | **18 PASS / 0 FAIL** — see [`EMPLOYEE_MASTER_STABILIZATION_REPORT.md`](EMPLOYEE_MASTER_STABILIZATION_REPORT.md) |
| Browser E2E Directory create/edit (authenticated) | NOT TESTED (Sign In wall) |
| Attendance / Leave / Shifts / Payroll / Appraisals / Recruitment / Onboarding / Exit live regression | NOT TESTED |
| Full IDOR suite (pickers/KPIs/exports HTTP) | NOT TESTED |

## 12. PASS / FAIL / NOT TESTED (Completion gates)

| Gate | Status |
|------|--------|
| A. Identity/create/edit stable employee_id + erp_user_id | **PARTIAL** — idempotency/resolver PASS; authenticated create/edit NOT TESTED |
| B. Directory/details/add/edit operational | **PARTIAL** — model payloads PASS; authenticated UI NOT TESTED |
| C. Dependent modules | **NOT TESTED** (explicit) + unresolved Attendance/Payroll/Tracking semantics |
| D. Cross-brand IDOR | **PARTIAL** — resolver/list/masters/movement PASS; pickers/exports NOT TESTED |
| E. Legacy route/API contract compatibility | **PARTIAL** — code delegates PASS; live session parity NOT TESTED |
| F. Manager change no false success | **PASS** (stabilization) |
| G. No critical identity N+1 | **PASS** (batched `getUsersByIds`) |

**Completion declaration:** **NOT COMPLETE / foundation not fully stable** for Org Units–Positions work until authenticated A/B/D/E gates pass. See Stabilization Report.

## 13. Remaining Legacy Dependencies

- Persistence still largely in `HRMSEmployeeModel` (services call it).
- Dept/desig CRUD still on legacy controller (Setup owns IA, not all mutation routes moved).
- Duplicate identity columns still present (mirrors).
- Attendance/Payroll/Tracking Factor↔external fallback risks remain.
- No employment-period table yet (documented future).
- Manager change: **explicitly unsupported** until Organization/Position reporting lines exist (no `manager_user_id` shortcut on `hrms_users`).

## 14. Safe Next Steps

1. Authenticated browser/session regression for Directory create/edit + contract parity snapshots (required for Gates A/B/E).
2. Manual resolve CONFLICT (9,41,94) and ORPHAN (52,56) identity rows.
3. Expand IDOR tests to pickers/KPIs/exports under session (Gate D remainder).
4. Only after A/B/D/E/F/G green: Design Org Units / Positions / Seats / Employment Periods schema.
5. Future: Employee Positions own capacity; Recruitment consumes Hiring Need.
6. Future: approved appraisal actions → Employee Movements (explicit wiring only).
7. After clean data: optional UNIQUE `(brand_id, external_user_id)`.

## Rehire future model (documented only)

```
ERP User (one)
  └── HR Employee (brand employment record)
        ├── Employment Period 1 (historical)
        └── Employment Period 2 (rehire)
```

Do **not** create a new ERP user on rehire. Employment periods **not** implemented this pass.
