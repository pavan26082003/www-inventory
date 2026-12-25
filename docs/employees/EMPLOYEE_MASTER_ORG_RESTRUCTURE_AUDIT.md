# EMPLOYEE MASTER / ORGANIZATION RESTRUCTURE AUDIT

**Date:** 2026-07-24  
**Mode:** Analysis only (read-only)  
**Brand under primary focus:** `hrms_brands.id = 1` — display name **Artic Fox** (spelling as stored)  
**Secondary brand inspected:** `id = 2` — **Metronix**  
**Companion SELECT dump:** `writable/employee-master-reconciliation/readonly-audit-20260724-111743.json` (partial; counts re-verified via `writable/scripts/_ro_counts.php` / `_ro_detail.php`)  
**Corrective revalidation (authoritative for eligibility):** [`EMPLOYEE_MASTER_ORG_EFACTOR_REVALIDATION.md`](EMPLOYEE_MASTER_ORG_EFACTOR_REVALIDATION.md) — dump `writable/employee-master-reconciliation/efactor-revalidation-20260724-113206.json`

---

## 0. Corrected conclusions (eFactor revalidation — 2026-07-24)

The following conclusions from this audit are **superseded**. Use the eFactor revalidation report for workforce eligibility and mappings.

| # | Earlier conclusion in this audit | Corrected conclusion |
|---|----------------------------------|----------------------|
| 1 | Several “likely legitimate” active Artic Fox employees (~6–11) can be mapped into org/positions | **Eligible Verified Employee = 0.** Names, personal emails, and `factor_verified_at` alone do not prove genuine Arctic Fox employment. |
| 2 | Proposed employee→org mappings for Rahul, Neha, Meena, Arjun, Harish, Hari, etc. | **Withdrawn.** Most are **Verified Technical Account but Demo/Test** (`@efactor-payroll-demo.local`, `@demo.com`, TM-DEMO codes). |
| 3 | Active workforce suitable for vacancy / recruitment demand denominators | **0** until owner approves an Eligible Verified list. |
| 4 | Deep IoT hierarchy sized for current headcount | Prefer **planned / not justified** units; do not activate empty departments for chart completeness. |
| 5 | Balaji (41), Violet (90), Hari (92), Kiran (93), Levi (94) as mapping candidates | **41 = Identity Mismatch**; **90/92/93/94 = Owner Review Required** only (technical HRMS–ERP–Factor chain OK; genuineness unproven). **No seats.** |
| 6 | eFactor verification implies production identity readiness | Verification proves **id + email + mobile** match against `factor_db2.users` and usability flags. It does **not** prove non-demo status or genuine employment. Linked Factor `client_id` was **0**. |
| 7 | Dependency matrix described as selected / partial | Replaced by the **complete** matrix in the eFactor revalidation report. |
| 8 | Praful Shah as normal org participant if needed | Keep as **Non-Employee Account** (`brand_admin`). No automatic employee seat. Company Head display only with owner approval. |

**Corrected classification counts (brand 1):** Non-Employee 1 · Inactive/Exited 6 · Demo/Test verified 11 · Identity Mismatch 1 · Owner Review Required 4 · Eligible Verified **0**.

---

## 1. Executive summary

The HRMS already has a **parallel structural stack** (Org Units → Positions → Seats → Assignments) beside the **legacy masters** (Branch / Department / Designation on `hrms_users`). Foundations for Organization, Positions/Seats, and Workforce Reconciliation exist in code, but **production Artic Fox data has not been cut over**:

| Fact (verified) | Value |
|-----------------|-------|
| Active primary seat assignments (brand 1) | **0** |
| Positions (brand 1) | **1** (`HR Executive — HR`) |
| Countable active seats / abolished | **5 / 11** |
| Org units (brand 1) | **11**, all **roots** (flat) |
| Workforce authority (brand 1) | **`legacy_headcount`** |
| Recruitment workforce source | Still **`hrms_headcount_plans`** via `WorkforcePlanningService` |
| **Eligible Verified Employees (corrected)** | **0** — see eFactor revalidation |

**Do not treat UI labels as read-only.** “Sync masters” and “Run mapping review” are **mutating** POSTs.

**Recommended posture:** Owner-approved **Eligible Verified** employee list + hierarchy + mapping first; then Organization page slice; then Positions/seats population; Employee Master assignment last; Recruitment vacancy cutover only after readiness. Physical deletion of legacy/demo masters is **not** safe until the dependency matrix in the eFactor revalidation is cleared.

---

## 2. Scope and read-only actions performed

### Performed
- Read routes, controllers, services, models, and Employee workspace views under `app/`, `API/V1/HRMS/`, `app/Config/HRMS_Routes.php`.
- Read-only MySQL `SELECT` / `DESCRIBE` / `information_schema` against `hrms_db`.
- Static searches for `department_id` / `designation_id` usage across HRMS modules.
- Cross-checked prior docs (`POSITIONS_WORKFORCE_V1.md`, `WORKFORCE_RECONCILIATION_AUTHORITY_V1.md`) against live schema/data.

### Not performed
- No `INSERT`/`UPDATE`/`DELETE`/`ALTER`/`DROP`/`TRUNCATE`.
- No migrations, seeders, sync, bootstrap, mapping, authority activate, or UI write clicks.
- No ERP/Factor write paths; Factor/ERP inspected only where identity columns on `hrms_users` were read.
- **No implementation after this report.**

---

## 3. Current architecture

```
Legacy (still operational authority for most modules)
  hrms_branches / hrms_departments / hrms_designations
  hrms_users.branch_id / department_id / designation_id
  hrms_headcount_plans  → Recruitment WorkforcePlanningService

New (candidate authority; not activated for Recruitment)
  hrms_org_units (+ legacy_department_id bridge)
  hrms_positions → hrms_position_seats
  hrms_employee_position_assignments (occupancy history)
  hrms_workforce_authority (legacy_headcount | positions)
  WorkforceDemandService (canonical demand contract; Recruitment not cut over)
```

**Identity (non-negotiable, preserved today):**
- `hrms_users.id` = HRMS employee ID  
- `external_user_id` = ERP link  
- `factor_user_id` = Factor link  
- `brand_id` = tenant boundary  

**Verified brand names:** Artic Fox (`1`), Metronix (`2`). Changing display name must not change `brand_id`.

---

## 4. Current Employee pages and functional status

### 4.1 Employee Directory
| Item | Detail |
|------|--------|
| Page route | `GET hrms/admin/page/employee-list` → `HRMSEmployeesApiController` / `EmployeeDirectoryApiController` patterns |
| View | `app/Views/Hrms/pages/employees/list.php` |
| Reads | `hrms_users` + legacy branch/dept/desig joins via `HRMSEmployeeModel` |
| Writes | Create/update via `POST .../employees/store`, `.../employees/update` → `EmployeeProfileService` requiring **branch_id, department_id, designation_id** |
| Org/Position/Seat | **Not** used for placement |
| Risk | Continues to deepen legacy field dependency |

### 4.2 Employee Details
| Item | Detail |
|------|--------|
| Page | `employee-details` → `app/Views/Hrms/pages/employees/details.php` |
| Writes | Same update path; form fields include `department_id`, `designation_id` selects |
| Position change | **No** dedicated position/seat workflow found in Details view (search for position-change UI: none). Competing workflow is **Employee Movements**, not Details. |
| Risk | Edits legacy placement without seat assignment |

### 4.3 Organization
| Item | Detail |
|------|--------|
| Page | `GET .../page/employee-organization` → `OrganizationApiController` |
| View | `app/Views/Hrms/pages/employees/organization.php` |
| Reads | `hrms_org_units` tree, summary, reporting, bootstrap-status |
| Writes | store/update/move/head/activate/deactivate units |
| **Sync masters** | Button → `POST .../organization/bootstrap-departments` → `OrganizationService::bootstrapDepartments()` **creates** root org units from every unmapped `hrms_departments` row (`parent_id = null`). **Not preview-only.** |
| Create company root | UI present; creates a unit — **write** |
| Risk | Re-running Sync masters can re-import E2E/demo departments as top-level units (already observed) |

### 4.4 Positions & Workforce
| Item | Detail |
|------|--------|
| Page | `GET .../page/employee-positions-workforce` → `PositionsWorkforceApiController` |
| View | `app/Views/Hrms/pages/employees/positions-workforce.php` |
| Functional | Position CRUD, headcount adjust, seat status, assign/correct/end, reconciliation GETs, authority activate/rollback |
| **Run mapping review** | Label sounds read-only; calls `POST .../bootstrap` → `WorkforceService::bootstrapFromLegacy()` which **creates positions** and **auto-assigns** when unique match + vacant seat. Also rewrites `hrms_position_bootstrap_reviews`. |
| Authority | Brand 1 currently `legacy_headcount` (activate was tested then rolled back by harness; row retained with audit fields) |
| Risk | Accidental bootstrap mutates production structure |

### 4.5 Employee Movements
| Item | Detail |
|------|--------|
| Page | `EmployeeMovementsApiController` + `movements.php` |
| Types | Promotion/transfer/position_change can call `EmployeeAssignmentService::correctPrimaryAssignment` when `seat_id` present |
| Manager change | Explicitly **unsupported** (`EmployeeMovementService` refuses writing `manager_user_id`) |
| Table | **`hrms_employee_movements` does not exist** — movements appear service/audit driven, not a dedicated history table |
| Competing path | Movements vs Directory/Details legacy field updates vs Positions assign UI |

### 4.6 Employee Setup
| Item | Detail |
|------|--------|
| Page | `EmployeeSetupApiController` — **read model only** for branches/departments/designations |
| Mutations | Still on legacy `HRMSEmployeesApiController` department/designation/branch store/update routes |
| Risk | Setup UI can still edit legacy masters that Organization Sync will re-import as roots |

### Page dependency order (for later implementation)
1. Organization hierarchy (approved)  
2. Positions & seats under real units  
3. Employee assignment (Directory/Details stop being sole placement writers)  
4. Movements atomicity fix  
5. Recruitment vacancy cutover  
6. Legacy master deactivation  

---

## 5. Database schema and ownership map

### Core tables (brand-scoped unless noted)

| Table | Purpose | PK | Brand | Status mechanism | Authoritative? | DB FKs |
|-------|---------|----|-------|------------------|----------------|--------|
| `hrms_users` | Employee identity + legacy placement | `id` | `brand_id` | `status`, `employment_stage` | Identity yes; structure **legacy** | Yes → brands, branches, departments, designations |
| `hrms_brands` | Tenant | `id` | — | `status` | Yes | — |
| `hrms_branches` | Location | `id` | `brand_id` | `status` | Location dimension | brand |
| `hrms_departments` | Legacy dept | `id` | `brand_id` | `status` | **Compatibility** | brand |
| `hrms_designations` | Job classification | `id` | `brand_id` | `status` | **Compatibility** | brand |
| `hrms_org_units` | Org hierarchy | `id` | `brand_id` | `status` | **Intended** structure | brand, parent, branch, legacy_dept, head |
| `hrms_positions` | Role in unit | `id` | `brand_id` | `status` | **Intended** capacity | brand, org_unit, designation, branch, reports_to |
| `hrms_position_seats` | Headcount slots | `id` | `brand_id` | `control_status` | **Intended** seats | brand, position |
| `hrms_employee_position_assignments` | Occupancy history | `id` | `brand_id` | `status`, `is_primary` | **Intended** assignment | brand, employee, position, seat |
| `hrms_position_bootstrap_reviews` | Bootstrap evidence | `id` | `brand_id` | classification | Transitional | (logical) |
| `hrms_headcount_plans` | Legacy workforce plan | `id` | `brand_id` | `status` | **Recruitment authority now** | brand (+ logical dept/desig) |
| `hrms_workforce_authority` | Authority switch | `brand_id` | PK | `authority_source` | Config | brand |
| `hrms_workforce_exceptions` | Readiness exceptions | `id` | `brand_id` | `status` | Transitional | brand, employee |

**Many module relationships remain PHP-enforced only** (appraisals, payroll, recruitment requests, etc. reference `department_id`/`designation_id` on users or request rows without always using FKs to org/position tables).

Occupancy is **derived** (active primary assignment), not stored as editable seat “Filled” status — matches intended model, with deviations noted below.

---

## 6. Current data summary by brand

### Brand 1 — Artic Fox
| Entity | Count | Notes |
|--------|------:|-------|
| Employees | 22 | 16 active, 3 inactive, 3 resigned |
| Branches | 4 | Includes TM Demo Head Office |
| Departments | 11 | Includes E2E + TM Demo + “cleanning” |
| Designations | 12 | Duplicate concept: two “HR Executive” (ids 4 and 12) |
| Org units | 11 | **All roots**; mirrors departments including fixtures |
| Positions | 1 | HR Executive — HR |
| Seats | 16 | 5 active, 11 abolished; codes skip (S001,S003,…) |
| Assignments | **0** | No employee in a seat |
| Headcount plans | 1 | HR dept + designation 12, planned 5 |
| Authority | `legacy_headcount` | |

### Brand 2 — Metronix
| Entity | Count | Notes |
|--------|------:|-------|
| Employees | 5 | All active |
| Org units | 6 | Flat roots |
| Positions / seats / assignments / plans | 0 | Structure not started |

---

## 7. Employee real / demo / unresolved classification

> **SUPERSEDED for eligibility / org mapping.** Use §0 and [`EMPLOYEE_MASTER_ORG_EFACTOR_REVALIDATION.md`](EMPLOYEE_MASTER_ORG_EFACTOR_REVALIDATION.md). Eligible Verified = **0**. Most rows below labeled “likely legitimate” are demo-linked via Factor or Owner Review only.

**Method (original):** status/stage + code/email/name patterns + department membership. **Not** a deletion decision.  
**Corrected method:** live eFactor + ERP identity join + demo pattern exclusion + owner genuineness rule.

### 7.0 Corrected eligibility overlay

| Class | HRMS IDs |
|-------|----------|
| Eligible Verified Employee | *(none)* |
| Owner Review Required | 90, 92, 93, 94 |
| Verified Technical but Demo/Test | 3, 4, 5, 7, 8, 9, 51, 53, 54, 55, 91 |
| Identity Mismatch | 41 |
| Inactive/Exited | 2, 52, 56, 316, 317, 318 |
| Non-Employee | 1 (Praful Shah) |

### Brand 1 — Previously labeled “likely legitimate” (active) — DO NOT MAP without Eligible promotion
| ID | Code | Name | Dept | Desig | Confidence | Evidence |
|----|------|------|------|-------|------------|----------|
| 3 | EMP002 | Harish Kumar | Production | HR Executive (12) | Medium | Real-looking identity; odd dept/desig combo |
| 4 | EMP003 | Rahul Kumar | Production | Production Manager | Medium | Seed-like email `@demo.com` |
| 5 | EMP004 | Neha Reddy | Accounts | Payroll Executive | Medium | `@demo.com` |
| 7 | EMP006 | Meena Iyer | Administration | Admin Executive | Medium | `@demo.com` |
| 8 | EMP007 | Arjun Naik | Production | Machine Operator | Medium | `@demo.com` |
| 9 | 555 | Shiva Sai Thota | *(none)* | *(none)* | Low | Known identity conflict cluster; missing org fields |
| 41 | EMP0077 | Balaji Kumar | Production | Production Manager | Medium | Known identity conflict cluster |
| 90 | EMP0184 | Violet Evergarden | Engineering | Engineer | Medium | External email; fictional name style → Review |
| 92 | EMP-2026-0002 | Hari kumar | Production | Production Manager | Medium–High | Personal email |
| 93 | EMP-2026-0003 | Kiran | Engineering | Production Manager | Medium | Personal email; odd desig vs dept |
| 94 | EMP-2026-0004 | Levi Ackerman | Warehouse | Warehouse Supervisor | Medium | Fictional name style → Review; identity conflict cluster |

### Brand 1 — Demo / talent-demo / sync fixtures (active)
| ID | Code | Name | Class | Evidence |
|----|------|------|-------|----------|
| 51 | TM-DEMO-SYNC-001 | Naveen Worker | Demo/test | Code + `@talentdemo.test` |
| 53 | TM-DEMO-EXIT-001 | Anita Joseph | Demo/test (notice) | Code + talentdemo |
| 54 | TMDEMO-SYNC-001 | Anil Kumar | Demo | TM Demo Production dept |
| 55 | TMDEMO-EXIT-001 | Meena Rao | Demo | TM Demo Production dept |
| 91 | EMP-2026-0001 | Test EMP | Test | Explicit name “Test EMP” |

### Brand 1 — Inactive / exited (preserve history)
| IDs | Class | Notes |
|-----|-------|-------|
| 2, 52, 56 | Resigned historical | 52/56 known orphan ERP/Factor cases — **do not recreate ERP users** |
| 316–318 | FoundVal Test inactive | Explicit test names; codes `FV-*-CLEANED` |

### Brand 2 — Likely legitimate (all active)
65–69 Metronix employees with personal emails — treat as real pending owner confirmation.

### Known identity anomalies (do not fuzzy-fix)
- **Conflict cluster:** employees **9, 41, 94**  
- **Orphan ERP/Factor:** **52, 56**  

Structural mapping must key only on `hrms_users.id`.

---

## 8. Master-data classification

### Departments (brand 1)
| ID | Name | Classification | Proposed action later |
|----|------|----------------|------------------------|
| 1 | Production | Valid business | Map to org unit under Operations |
| 2 | HR | Valid business | Map to People & HR |
| 3 | Accounts | Valid business | Map to Finance |
| 4 | Warehouse | Valid business | Map under Operations / Warehouse |
| 5 | Administration | Valid business | Map to Corporate Services |
| 6 | cleanning | Unresolved / obsolete spelling | Manual review; rename or archive |
| 7–8 | TM Demo * | Demo | Deactivate after dependency check |
| 9 | Engineering | Valid business | Map under Product & Engineering |
| 38–39 | E2E Appraisals/Perf | Test fixture | Deactivate dept + matching org units; no employees reference them |

### Designations (brand 1)
| ID | Name | Classification | Notes |
|----|------|----------------|-------|
| 1 | Production Manager | Valid | |
| 2 | Machine Operator | Valid (status inactive) | |
| 3 | HR Manager | Valid | |
| **4** | **HR Executive** | Valid but **duplicate** | Same label as 12 |
| **12** | **HR Executive** | Valid but **duplicate** | Used by only position |
| 5 | Payroll Executive | Valid (inactive) | |
| 6–7 | Warehouse/Admin | Valid | |
| 8–10 | TM Demo * | Demo | |
| 11 | Engineer | Valid | |

### Org units (brand 1) — all parents null
| ID | Code | Name | Classification | Action later |
|----|------|------|----------------|--------------|
| 12 | PROD | Production | Transitional import | Reparent under approved hierarchy |
| 11 | HR | HR | Transitional import | Reparent |
| 5–6,10,15 | ACC/ADMIN/ENG/WH | Transitional import | Reparent |
| 7 | 66 | cleanning | Unresolved | Review |
| 13–14 | TMDEMO-* | Demo | Deactivate |
| 8–9 | DEPT-*-E2E-* | Test fixture | Deactivate (0 positions, 0 employees on legacy 38/39) |

### Positions / seats (brand 1)
| Type | ID | Status | Occupant | Problem | Action later |
|------|-----|--------|----------|---------|--------------|
| Position | 5 | active | none | Only position in company; tied to desig 12 | Rebuild positions from approved model |
| Seats | 7–11 | active | none | Vacant | Keep until remodeled |
| Seats | 113–123 | abolished | — | Numbering gaps | Retain history; do not hard-delete |

---

## 9. Verified implementation defects and risks

| # | Concern | Verdict | Evidence |
|---|---------|---------|----------|
| 1 | Org units exist | **Verified** | Table + FK + Organization UI/API |
| 2 | Positions/seats/assignments exist | **Verified** | Tables + services; assignments empty in data |
| 3 | Flat org from legacy depts | **Verified** | 11 roots, `parent_id` null; bootstrap sets `parent_id => null` |
| 4 | Demo/E2E imported as top-level units | **Verified** | Org units 8,9,13,14 |
| 5 | Incomplete employee seat assignments | **Verified** | 0 assignment rows brand 1 |
| 6 | Sync masters writes | **Verified** | `OrganizationService::bootstrapDepartments` creates units |
| 7 | Run mapping review writes | **Verified** | `WorkforceService::bootstrapFromLegacy` creates positions + assigns |
| 8 | Seat numbering skips | **Verified** | Codes S001,S003,…; `nextSeatSequence()` = `COUNT(*)+1` including abolished |
| 9 | Frozen vs vacancy inconsistency | **Verified** | `countCountableSeats` includes `frozen`; `listVacantSeats` excludes `frozen` → KPI vacant can include frozen empty seats while Vacancies list does not |
| 10 | Employee counts from legacy dept | **Verified** | Directory/`WorkforcePlanningService` use `hrms_users.department_id` |
| 11 | Transfer ends assignment before new | **Verified** | `correctPrimaryAssignment` ends then assigns; **no DB transaction**; failed assign leaves employee unassigned |
| 12 | Directory/Details write legacy fields | **Verified** | Profile create/update requires dept/desig |
| 13 | Details competing position-change | **Not found** | Competition is Movements + Positions UI, not Details |
| 14 | Setup edits legacy masters | **Verified** | Mutations via legacy department/designation routes |
| 15 | Recruitment on legacy workforce | **Verified** | `WorkforcePlanningService` + `hrms_headcount_plans`; authority `legacy_headcount` |

---

## 10. Legacy dependency matrix (selected; not exhaustive)

| Module/Page | File or Component | Legacy Field/Table | R/W | Purpose | Cutover change | Risk |
|-------------|-------------------|--------------------|-----|---------|----------------|------|
| Employee Directory/Details | `HRMSEmployeeModel`, `EmployeeProfileService`, `list.php`, `details.php` | `hrms_users.department_id/designation_id/branch_id` | R/W | Placement & filters | Dual-write then read from assignment | High — breaks create/update if removed early |
| Employee Setup | `EmployeeSetupApiController` + legacy store routes | departments/designations/branches | R/W | Master CRUD | Freeze edits; redirect to Org | High |
| Organization Sync | `OrganizationService::bootstrapDepartments` | `hrms_departments` | R→W org_units | Import | Stop importing demo; require approved map | High |
| Positions bootstrap | `WorkforceService::bootstrapFromLegacy` | plans + user dept/desig | R/W | Seed positions/assigns | Replace with approved mapping file | High |
| Recruitment Workforce | `WorkforcePlanningService`, `workforce-plan.php` | `hrms_headcount_plans`, user dept/desig | R/W | Capacity | Later consume vacant seats | Critical if cut early |
| Hiring requests / jobs | `HiringRequestWorkflowService`, `JobOpeningService` | request `department_id/designation_id` | R/W | Reqopes | Map to position/seat ids | High |
| Appraisals | `AppraisalDashboardModel` et al. | user department | R | Scope/reviewers | Manager from seat reporting | Medium–High |
| Payroll | `HRMSPayrollModel` | department/designation | R | Grouping | Compatibility period | Medium |
| Onboarding / Exit | checklist models | department fields | R/W | Checklists | Remap carefully | Medium |
| Attendance / device | attendance APIs | employee id primary | R | Punch identity | Keep employee_id | Low if IDs stable |
| Scope/permissions | `EmployeeScopeResolver` | department | R | Data scope | Org-unit scope later | High |

**Conclusion:** Legacy departments/designations **cannot** be physically deleted while these paths remain.

---

## 11. Proposed Artic Fox IoT organization

**Constraint:** ~10–16 active people after demo exclusion. Prefer **shallow** hierarchy.

### Active now (justified)
```
Artic Fox IoT Technologies          [company root — REQUIRES NAME APPROVAL]
├── Executive Office                [planned light / optional]
├── Product & Engineering
│   ├── Embedded & Firmware         [planned if no staff]
│   ├── Hardware & Electronics      [planned]
│   ├── AI & Computer Vision        [planned]
│   ├── Cloud, Web & Applications   [map current Engineering if software]
│   └── Quality & Validation        [planned]
├── Operations & Supply Chain
│   ├── Production & Assembly       [map Production]
│   ├── Inventory & Warehouse       [map Warehouse]
│   └── Procurement                 [planned]
├── Customer Solutions              [planned unless sales staff confirmed]
└── Corporate Services
    ├── People & HR                 [map HR]
    ├── Finance                     [map Accounts]
    └── Administration & IT         [map Administration; “cleanning” review]
```

### Active vs planned
- **Active units needed now:** Company root, Product & Engineering, Operations (Production, Warehouse), Corporate (HR, Finance, Admin).  
- **Planned / inactive:** Deep specialty teams without headcount.  
- **Not justified now:** Full Sales tree, full Customer Solutions — keep planned.

### Branch recommendation
Keep **Branch as location dimension** (`org_unit.branch_id` / `hrms_users.branch_id`), **not** as hierarchy parents.  
**Evidence:** Existing model already attaches `branch_id` to org units and users; Artic Fox branches are locations (Main Factory, Warehouse, Corporate, TM Demo HO). Nesting branches inside org tree would duplicate location vs function.

---

## 12. Proposed position and seat model (target)

Matches product intent:
- Org unit = structure  
- Position = reusable role in context  
- Seat = one approved slot  
- One primary seat per active employee  
- Vacancies = unfilled **recruitable** seats (`active`/`future`, not frozen/abolished)

**Current deviations:** flat units; almost no positions; no assignments; vacant KPI vs list inconsistency; seat sequence skips; designation≠position not enforced in UX (desig attached to position optionally).

---

## 13. Employee-by-employee proposed mapping (brand 1 active)

**Rule:** No invented seats. Where only legacy dept/desig exist → **Review Required**.

| Emp ID | Code | Name | Brand | Current Dept | Current Desig | Current Manager | Proposed Org Unit | Proposed Position | Proposed Seat | Proposed Manager Seat | Confidence | Evidence | Review Required |
|--------|------|------|-------|--------------|---------------|-----------------|-------------------|-------------------|---------------|----------------------|------------|----------|-----------------|
| 3 | EMP002 | Harish Kumar | 1 | Production | HR Executive | unresolved | People & HR *(or keep Prod — conflict)* | HR Executive — People & HR | TBD | TBD | Low | Desig HR under Production | **Yes** |
| 4 | EMP003 | Rahul Kumar | 1 | Production | Production Manager | unresolved | Operations / Production & Assembly | Production Manager — Production | TBD | TBD | Medium | Dept+desig align | Yes (demo email) |
| 5 | EMP004 | Neha Reddy | 1 | Accounts | Payroll Executive | unresolved | Corporate / Finance | Payroll Executive — Finance | TBD | TBD | Medium | Aligns | Yes (demo email) |
| 7 | EMP006 | Meena Iyer | 1 | Administration | Admin Executive | unresolved | Corporate / Administration & IT | Admin Executive | TBD | TBD | Medium | Aligns | Yes |
| 8 | EMP007 | Arjun Naik | 1 | Production | Machine Operator | unresolved | Operations / Production | Machine Operator | TBD | TBD | Medium | Aligns | Yes |
| 9 | 555 | Shiva Sai Thota | 1 | *(none)* | *(none)* | unresolved | — | — | — | — | Low | Missing placement; identity conflict | **Yes** |
| 41 | EMP0077 | Balaji Kumar | 1 | Production | Production Manager | unresolved | Operations / Production | Production Manager | TBD | TBD | Medium | Aligns; identity conflict | **Yes** |
| 51 | TM-DEMO-SYNC-001 | Naveen Worker | 1 | Production | Machine Operator | — | **Do not map to production hierarchy** | — | — | — | High demo | Code/email | Exclude |
| 53 | TM-DEMO-EXIT-001 | Anita Joseph | 1 | HR | HR Executive (4) | — | Exclude from prod hierarchy | — | — | — | High demo | talentdemo | Exclude |
| 54–55 | TMDEMO-* | Anil / Meena Rao | 1 | TM Demo Production | TM Demo * | — | Exclude | — | — | — | High demo | TM Demo dept | Exclude |
| 90 | EMP0184 | Violet Evergarden | 1 | Engineering | Engineer | unresolved | Product & Engineering | Engineer — Engineering | TBD | TBD | Medium | Aligns; name review | Yes |
| 91 | EMP-2026-0001 | Test EMP | 1 | cleanning | Production Manager | — | Exclude | — | — | — | High test | Name | Exclude |
| 92 | EMP-2026-0002 | Hari kumar | 1 | Production | Production Manager | unresolved | Operations / Production | Production Manager | TBD | TBD | Medium–High | Personal email | Yes |
| 93 | EMP-2026-0003 | Kiran | 1 | Engineering | Production Manager | unresolved | Product & Engineering *or* Operations | TBD | TBD | TBD | Low | Desig/dept mismatch | **Yes** |
| 94 | EMP-2026-0004 | Levi Ackerman | 1 | Warehouse | Warehouse Supervisor | unresolved | Operations / Warehouse | Warehouse Supervisor | TBD | TBD | Medium | Aligns; name/identity review | **Yes** |

**Inactive/exited:** keep `HISTORICAL_NO_ACTIVE_ASSIGNMENT`; no active seats.

**Reporting-line exceptions:** No reliable manager graph from seats (zero assignments). `manager_user_id` movements blocked. Self-reporting / loops: **not evaluable** until managers occupy seats — flag as unresolved.

---

## 14. Legacy department mapping (brand 1)

| Legacy Dept ID | Brand | Name | Classification | Proposed Org Unit | Action Later | Reason | Review |
|----------------|------:|------|----------------|-------------------|--------------|--------|--------|
| 1 | 1 | Production | Valid | Operations → Production & Assembly | Map and retain compatibility | Real ops dept | No |
| 2 | 1 | HR | Valid | Corporate → People & HR | Map and retain | Real | No |
| 3 | 1 | Accounts | Valid | Corporate → Finance | Map and retain | Real | No |
| 4 | 1 | Warehouse | Valid | Operations → Inventory & Warehouse | Map and retain | Real | No |
| 5 | 1 | Administration | Valid | Corporate → Administration & IT | Map and retain | Real | No |
| 6 | 1 | cleanning | Obsolete/unresolved | TBD | Manual review | Spelling/noise | Yes |
| 7 | 1 | TM Demo Production | Demo | — | Deactivate after deps | Demo brand data | Yes |
| 8 | 1 | TM Demo HR | Demo | — | Deactivate after deps | Demo | Yes |
| 9 | 1 | Engineering | Valid | Product & Engineering | Map and retain | Real | Confirm IoT sub-team |
| 38 | 1 | E2E Appraisals… | Test | — | Deactivate | Fixture; 0 employees | No |
| 39 | 1 | E2E Perf… | Test | — | Deactivate | Fixture; 0 employees | No |

---

## 15. Legacy designation mapping (brand 1)

| Legacy Desig ID | Brand | Name | Classification | Proposed Position | Org Context | Action Later | Reason | Review |
|-----------------|------:|------|----------------|-------------------|-------------|--------------|--------|--------|
| 1 | 1 | Production Manager | Valid | Production Manager — Production | Operations | Map | | No |
| 2 | 1 | Machine Operator | Valid | Machine Operator — Production | Operations | Map | inactive flag | No |
| 3 | 1 | HR Manager | Valid | HR Manager — People & HR | Corporate | Map | | No |
| 4 | 1 | HR Executive | Duplicate | Merge with 12 after approval | People & HR | Merge | Two HR Executive rows | **Yes** |
| 12 | 1 | HR Executive | Duplicate | HR Executive — People & HR | Corporate | Keep as position desig link | Used by position 5 | **Yes** |
| 5 | 1 | Payroll Executive | Valid | Payroll Executive — Finance | Corporate | Map | | No |
| 6 | 1 | Warehouse Supervisor | Valid | Warehouse Supervisor | Operations | Map | | No |
| 7 | 1 | Admin Executive | Valid | Admin Executive | Corporate | Map | | No |
| 8–10 | 1 | TM Demo * | Demo | — | — | Deactivate | Demo | Yes |
| 11 | 1 | Engineer | Valid | Engineer — Engineering | Product | Map | Specialize later | Confirm |

---

## 16. Existing org-unit / position / seat review

See §8. Summary actions later: **reparent REAL roots under approved company tree**; **deactivate** E2E/TM Demo units; **rebuild positions** (do not treat single HR Executive position as company model); **retain abolished seats** for history; **do not delete** assignment history (none yet).

---

## 17. Reporting-line exceptions

| Issue | Status |
|-------|--------|
| Manager loops / self-reporting | Not detectable — no seat-based managers |
| Missing managers | Universal for active staff |
| Cross-brand reporting | Not observed in org unit heads sample; brand FKs present |
| Manager without managerial seat | N/A until seats filled |
| `manager_change` movement | Explicitly blocked in code |

---

## 18. Recommended staged cleanup

1. **Owner approval** of legitimate employees + hierarchy + designation merge (4 vs 12).  
2. **Compatibility period:** keep legacy columns; dual-write on assignment.  
3. **Deactivate** (not delete) confirmed demo/E2E departments, designations, org units, TM Demo branch when unused.  
4. **Archive** mapping evidence JSON/SQL.  
5. **Physical delete** only after: zero FK/logical refs, regression green, rollback tested. Prefer deactivation forever for audit-linked rows.  
6. **Immutable audit** rows stay.

For each deletion candidate (E2E depts 38/39): references found = org units only; employees 0; plans 0; positions 0 → **deactivation safer than delete** until appraisals history checked for department name strings.

---

## 19. Migration and rollback design (later — do not build now)

Must include: full DB/file backup; dry-run; idempotent brand-scoped jobs; pre-validation; explicit approved mapping tables (employee→seat, dept→org_unit, desig→position); transactional writes; rollback scripts; exception log; **no guessed assignments**; prevent duplicate primary seats; effective dates + reasons; preserve assignment history; post totals; legacy compatibility window; cutover criteria.

**Atomic reassignment:** wrap end+assign in a single transaction (or assign-new-then-end-old with unique constraints) so a failed new seat cannot leave the employee without a primary assignment — fix before production Movements cutover.

---

## 20. Recruitment integration boundary

| Topic | Current state |
|-------|---------------|
| Authority | `hrms_headcount_plans` via `WorkforcePlanningService` |
| APIs | `HiringJobsApiController` workforce plan data/save/status; hiring requests/jobs use dept/desig |
| Vacancy today | Plan − active − joining − recruiting − pending |
| Later change | Consume approved vacant seats from Positions authority |
| Compatibility | Keep plan mirror or dual-read until cutover |
| Hire → seat | Offer/onboarding must select `seat_id`; assignment service fills seat |
| Guard | Recruitment must not create org units/positions silently |

**Do not integrate now.** Brand 1 authority must remain `legacy_headcount` until owner cutover.

---

## 21. Page-by-page implementation sequence

1. Organization (hierarchy + deactivate fixtures + company root)  
2. Positions & Seats (approved roles only)  
3. Employee Master assignment UX (Directory/Details stop sole writers)  
4. Movements atomicity + manager-from-seat  
5. Setup freeze / redirect  
6. Recruitment vacancy cutover  
7. Legacy archive  

---

## 22. Recommended first-page changes for Organization

**Slice only (do not implement in this task):**
1. Display current flat tree with classification badges (REAL / DEMO / E2E).  
2. Owner-approved **company root** create (name from approval).  
3. Controlled **reparent** of REAL units only (no Sync masters auto-import).  
4. Disable or hard-confirm Sync masters; exclude demo/E2E by default.  
5. Read-only “proposed vs current” panel fed by approved mapping file.  
6. No employee assignment in this slice.

Likely files next slice:  
`app/Views/Hrms/pages/employees/organization.php`,  
`API/V1/HRMS/Employees/OrganizationApiController.php`,  
`app/Services/HRMS/Employees/OrganizationService.php`,  
`app/Models/HRMS/Employees/OrgUnitModel.php`,  
`app/Config/HRMS_Routes.php` (only if new read endpoints needed).

---

## 23. Decisions requiring owner approval

1. Final company **display name** (DB has **Artic Fox**; target copy says Arctic Fox IoT Technologies).  
2. Which employees are **legitimate** vs demo (especially `@demo.com`, Violet/Levi names, Harish dept/desig clash).  
3. Final hierarchy depth and active vs planned units.  
4. Branch remains location-only (recommended) vs hierarchy node.  
5. Every employee’s org unit / position / seat / manager.  
6. Merge designation **4** vs **12** (both HR Executive).  
7. Fate of “cleanning” department/unit.  
8. Demo/TM/E2E deactivation vs retention for Metronix-style demos.  
9. Legacy physical deletion policy and date.  
10. Workforce/Recruitment **cutover date** and vacancy approval rules.  
11. Whether Metronix (brand 2) is in scope for the same IoT model or separate.

---

## 24. Exact files likely to change in the next implementation slice

- `app/Views/Hrms/pages/employees/organization.php`  
- `API/V1/HRMS/Employees/OrganizationApiController.php`  
- `app/Services/HRMS/Employees/OrganizationService.php`  
- `app/Models/HRMS/Employees/OrgUnitModel.php`  
- Possibly `app/Config/HRMS_Routes.php`  
- Docs under `docs/employees/` for approved mapping input  

**Out of slice:** Recruitment, Directory writes, bootstrap auto-assign, authority activate.

---

## 25. Next recommended implementation slice

**Organization page only:** approved company root + reparent REAL units + fixture deactivation controls + Sync masters safety — after owner decisions in §23.

---

## Explicit hard-stop statement

**Analysis is complete. No source code, configuration, schema, or business data was changed. Implementation is waiting for owner review and approval.**

**eFactor corrective revalidation:** See [`EMPLOYEE_MASTER_ORG_EFACTOR_REVALIDATION.md`](EMPLOYEE_MASTER_ORG_EFACTOR_REVALIDATION.md). Eligible Verified Employee count is **0**; Organization implementation remains blocked until the owner approves the eligible employee list, proposed hierarchy, employee mappings, and demo-data handling decisions. No source code, configuration, schema, identity record, organizational record, assignment, or business data was changed during revalidation.
