# EMPLOYEE ORG CUTOVER IMPLEMENTATION

**Date:** 2026-07-24  
**Brand:** `brand_id = 1` (Arctic Fox IoT Technologies)  
**Mode:** Authorized controlled cutover (applied)  
**Companion audits:** `EMPLOYEE_MASTER_ORG_RESTRUCTURE_AUDIT.md`, `EMPLOYEE_MASTER_ORG_EFACTOR_REVALIDATION.md`

---

## 1. Owner-approved decision correction

Override earlier eFactor revalidation exclusions for these **intentionally maintained workflow-test employees**:

| HRMS ID | Name | Decision |
|--------:|------|----------|
| 90 | Violet Evergarden | Keep active and assign normally |
| 92 | Hari Kumar | Keep active and assign normally |
| 93 | Kiran | Keep active and assign normally |
| 94 | Levi Ackerman | Keep active; **Field Employee** |

Allowlist lives in migration data (`ArcticFoxOrgCutoverService::approvedMappings()`), not hardcoded across controllers/views. After cutover, **active primary seat assignments** are the source of truth for org people counts.

**Not assigned:** HRMS ID **41** Balaji Kumar (identity mismatch remains).  
Other demo/TM/E2E employees remain outside the active hierarchy unless separately approved.

---

## 2. Final active hierarchy

```text
Arctic Fox IoT Technologies          [company, active]  Head: Praful Shah (Company Head)
├── Executive Office                 [active]           Head: Praful Shah (Company Head)
├── Product & Engineering            [active]
├── Operations & Supply Chain        [active]
├── Customer Solutions               [active]
├── Corporate Services               [active]
└── Sales & Marketing                [planned]          (no headcount / no vacancies)
```

Legacy flat department imports (PROD, HR, ENG, TMDEMO-*, E2E-*, etc.) were **deactivated**, not deleted.

Branch remains a location dimension only (not a hierarchy level).

---

## 3. Employee mapping (applied)

| HRMS ID | Employee | Org Unit | Position | Seat |
|--------:|----------|----------|----------|------|
| 90 | Violet Evergarden | Corporate Services | People & Administration Coordinator | `AF-CORP-PAC-S001` filled |
| 92 | Hari Kumar | Operations & Supply Chain | Operations Team Lead | `AF-OPS-OTL-S001` filled |
| 93 | Kiran | Product & Engineering | IoT Software Engineer | `AF-PE-IOTSE-S001` filled |
| 94 | Levi Ackerman | Customer Solutions | Field Employee | `AF-CSOL-FE-S001` filled |

Reason recorded on assignments: `Arctic Fox IoT organization cutover`  
Assignment type: `legacy_migration` / source `arctic_fox_org_cutover`

---

## 4. Praful Shah — Company Head handling

- Remains `user_type = brand_admin` (id=1). **Not** converted to employee.
- Set as `hrms_org_units.head_employee_id` on:
  - `AF-IOT` (company)
  - `AF-EXEC` (Executive Office)
- UI labels him **Company Head / Head of Arctic Fox IoT Technologies**.
- Does **not** consume an employee seat.
- No invented employee `manager_id` edges for chart lines.

---

## 5. Levi Field Employee preservation

Verified after cutover:

| Check | Result |
|-------|--------|
| Org position | Field Employee under Customer Solutions |
| Seat | `AF-CSOL-FE-S001` |
| Special Profile `field_work` | Active (`Cite Visit`, profile id 15) |
| Field assignments | 6 rows retained (`employee_user_id=94`) |
| Identity IDs | `hrms_users.id=94`, `factor_user_id=240`, `external_user_id=240` unchanged |
| Warehouse Supervisor | Not used as org position |

Organizational position (Field Employee) and Special Profile (Field Work) remain separate and both preserved.

---

## 6. Backup locations

| Item | Path |
|------|------|
| Backup root | `writable/backup/employee-org-cutover-20260724-173027/` |
| HRMS dump | `writable/backup/employee-org-cutover-20260724-173027/hrms_db.sql` (~5.2 MB, readable) |
| ERP dump | `writable/backup/employee-org-cutover-20260724-173027/erp_db.sql` (~1.3 MB) |
| Source file copies | `writable/backup/employee-org-cutover-20260724-173027/source/` |

### Rollback procedure

1. Stop writes to Organization / Positions / Employee assignment UIs.
2. Restore HRMS:  
   `"C:\Program Files\Ampps\mysql\bin\mysql.exe" --host=127.0.0.1 --user=root --password=mysql hrms_db < writable/backup/employee-org-cutover-20260724-173027/hrms_db.sql`
3. Optionally restore ERP dump the same way if needed.
4. Restore changed PHP sources from `.../source/` if code rollback is required.
5. Re-verify Levi field profile + four employee identities.

Do not overwrite this backup folder with later backups.

---

## 7. Changed schema / data

### Schema
- `hrms_org_units.status` enum extended: `active | inactive | planned`

### Brand
- `hrms_brands.id=1.brand_name` → **Arctic Fox IoT Technologies** (`brand_id` unchanged)

### Data created/updated (brand 1)
- Org units `AF-IOT`, `AF-EXEC`, `AF-PE`, `AF-OPS`, `AF-CSOL`, `AF-CORP`, `AF-SALES`
- Positions `AF-CORP-PAC`, `AF-OPS-OTL`, `AF-PE-IOTSE`, `AF-CSOL-FE` (approved_headcount=1 each)
- Four active seats `*-S001` and four active primary assignments
- Compatibility designations created for the four position titles
- Legacy dept sync on employees via unambiguous org-unit → department mapping
- Prior non-AF vacant seats abolished; prior `HR-HR-EXE` position inactivated
- Prior flat imported units deactivated

### Not changed
- Employee identity IDs / Factor / ERP mappings
- Recruitment vacancy authority (still legacy headcount plans)
- Physical deletion of departments/designations/demo employees
- Brand 2 (Metronix)

---

## 8. Migration and rollback commands

```bash
# Dry-run
php writable/scripts/run_arctic_fox_org_cutover.php --dry-run

# Apply (idempotent)
php writable/scripts/run_arctic_fox_org_cutover.php --apply

# Reconcile snapshot
php writable/scripts/run_arctic_fox_org_cutover.php --reconcile

# Tests
php tests/employees/run_arctic_fox_org_cutover_harness.php
```

Service: `app/Services/HRMS/Employees/ArcticFoxOrgCutoverService.php`

---

## 9. Before / after reconciliation

| Metric | Before | After |
|--------|-------:|------:|
| Active approved units with employees (90/92/93/94) | 0 | **4** |
| Active AF employee positions | 0 | **4** |
| Approved AF seats | 0 | **4** |
| Filled AF seats | 0 | **4** |
| Recruitable vacant seats (active unit + active seat) | 5 | **0** |
| Approved employees without primary | 90,92,93,94 | **none** |
| Duplicate active primary | 0 | **0** |
| Brand display name | Artic Fox | Arctic Fox IoT Technologies |

---

## 10. Test results

Harness: `tests/employees/run_arctic_fox_org_cutover_harness.php`  
**32 PASS / 0 FAIL**

Covered: hierarchy, four assignments, Directory/Details display, Praful Company Head, Levi Field Work + Field Employee seat, brand isolation, idempotent re-apply, forced assignment failure safety, planned units excluded from vacancies, one active seat per AF position.

---

## 11. Remaining legacy dependencies

Legacy `hrms_departments` / `hrms_designations` / `hrms_users.department_id|designation_id` still required by Attendance, Payroll, Appraisals, Recruitment planning, scope filters, documents, and Setup masters. See complete matrix in `EMPLOYEE_MASTER_ORG_EFACTOR_REVALIDATION.md` §10.

**Current authority for placement display:** Org Unit → Position → Seat → Assignment (Directory/Details overlay).  
**Compatibility:** assignment sync keeps legacy dept/desig aligned when unambiguous; profile update re-syncs from assignment so legacy edits cannot silently win.

---

## 12. Known limitations

- Field session start/stop and Field Ops nav were verified via data retention + assignment preservation, not a full browser session click-through in this harness.
- Praful is unit head via `head_employee_id`, not an employee reporting manager FK.
- Sales & Marketing is planned only; no positions/seats there.
- Recruitment still uses `hrms_headcount_plans` (by design for this slice).
- Existing organization harnesses that expected immediate Sync masters writes now get preview unless `confirm_apply=1`.

---

## 13. Recommended next development slice

1. Employee Movements UX for changing the four seats safely.  
2. Optional Field Ops browser regression pack for Levi.  
3. Recruitment vacancy cutover readiness (still blocked until owner approval).  
4. Quarantine filters for remaining demo employees in Directory KPIs (without touching IDs 90/92/93/94).  
5. Deactivate vs archive policy for legacy inactive org units.

---

## Hard stop for this slice

Recruitment was **not** cut over. Legacy departments/designations were **not** physically deleted. Identity mappings and Levi field history were preserved.
