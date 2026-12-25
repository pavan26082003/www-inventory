# Employee Master — Legacy Department Replacement & Employee Reassignment V1

## 1. Development-slice name and purpose

**Slice:** `legacy-department-replacement-v1`

**Purpose:** Replace retired legacy department/designation usage for Arctic Fox (brand 1) with clean operational organization units under the approved divisions, create clean compatibility masters for Attendance/Payroll/Appraisal, fix Employee Readiness KPIs so demo/test/historical records do not inflate workforce metrics, and leave ambiguous employees in manual review. Recruitment workforce authority is deliberately unchanged.

## 2. Backup path

**Source + dump backup:**

`writable/backups/employee-master-department-reassignment-20260725-133334/`

Contents:

- `source/` — pre-change copies of Employee Master services/views touched by this slice
- `db/pre-change-dump.sql` — SQL dump taken before mutation

**Database backup tables (timestamp `20260725_133334`):**

| Backup table |
|---|
| `bk_ldr_20260725_133334_hrms_users` |
| `bk_ldr_20260725_133334_hrms_org_units` |
| `bk_ldr_20260725_133334_hrms_departments` |
| `bk_ldr_20260725_133334_hrms_designations` |
| `bk_ldr_20260725_133334_hrms_positions` |
| `bk_ldr_20260725_133334_hrms_position_seats` |
| `bk_ldr_20260725_133334_hrms_employee_position_assignments` |
| `bk_ldr_20260725_133334_hrms_employee_job_assignments` |
| `bk_ldr_20260725_133334_hrms_workforce_exceptions` |
| `bk_ldr_20260725_133334_hrms_workforce_authority` |
| `bk_ldr_20260725_133334_hrms_headcount_plans` |

## 3. Exact files added

| Path |
|---|
| `app/Services/HRMS/Employees/LegacyDepartmentReplacementService.php` |
| `writable/scripts/run_legacy_department_replacement.php` |
| `writable/scripts/ldr_phase0_backup.php` |
| `writable/scripts/ldr_phase1_audit.php` |
| `writable/scripts/ldr_readiness_probe.php` |
| `writable/scripts/ldr_workspace_probe.php` |
| `tests/employees/run_legacy_department_replacement_harness.php` |
| `docs/employees/legacy-department-replacement-v1/README.md` |
| `docs/employees/legacy-department-replacement-v1/LEGACY_DEPARTMENT_REPLACEMENT_REPORT.md` |
| `docs/employees/legacy-department-replacement-v1/EMPLOYEE_REASSIGNMENT_DECISIONS.md` |
| `docs/employees/legacy-department-replacement-v1/TEST_REPORT.md` |
| `docs/employees/legacy-department-replacement-v1/sql/01-precheck.sql` |
| `docs/employees/legacy-department-replacement-v1/sql/02-apply.sql` |
| `docs/employees/legacy-department-replacement-v1/sql/03-verify.sql` |
| `docs/employees/legacy-department-replacement-v1/sql/04-rollback.sql` |

## 4. Exact files modified

| Path | Reason |
|---|---|
| `app/Services/HRMS/Employees/EmployeeMasterReadinessService.php` | Rebuild readiness KPIs, filters, and mutually exclusive classifications so demo/test/historical/non-employee records no longer inflate “active workforce” |
| `app/Services/HRMS/Employees/EmployeeAssignmentService.php` | Guard `assignPrimary` against inactive employees, unverified identity, and inactive positions |
| `app/Views/Hrms/pages/employees/positions-workforce.php` | Employee Readiness KPI cards, Active workforce default scope, classification filters, historical legacy label |

## 5. Files deliberately not changed

- `app/Config/HRMS_Routes.php`
- `app/Controllers/HRMS/HRMSBaseController.php`
- `app/Models/HRMS/HRMSEmployeeModel.php`
- `app/Views/Hrms/pages/employees/list.php`
- `app/Views/Hrms/pages/employees/details.php`
- `app/Views/Hrms/pages/employees/organization.php`
- `public/HRMS_Assets/js/hrms.js`
- Global CSS / theme tokens
- Sidebar / navigation
- Shared permissions
- All `recruitment/*` and legacy Talent files
- Metronix (brand 2) data and code paths

## 6. Current database findings (post-apply)

Arctic Fox brand 1:

- **1** active company root (`AF-IOT`)
- **6** active divisions + **1** planned (`AF-SALES`)
- **7** clean operational departments created under approved divisions (6 active + 1 planned Facilities)
- **4** authoritative primary assignments retained (employees 90, 92, 93, 94)
- **0** vacant active seats
- **11** historical legacy departments preserved as inactive (Attendance/Payroll/Appraisal history intact)
- Workforce authority still `legacy_headcount`
- Headcount plans preserved (count = 1)
- Metronix org units untouched

## 7. Legacy-to-new department mappings

| Legacy department | Replacement unit | Action |
|---|---|---|
| Production | `AF-OPS-PROD` Production under Operations & Supply Chain | Created |
| Warehouse | `AF-OPS-WH` Warehouse under Operations & Supply Chain | Created |
| Engineering | `AF-PE-ENG` Engineering under Product & Engineering | Created |
| HR | `AF-CORP-HR` Human Resources under Corporate Services | Created |
| Accounts | `AF-CORP-FIN` Finance & Accounts under Corporate Services | Created |
| Administration | `AF-CORP-ADM` Administration under Corporate Services | Created |
| cleanning | `AF-CORP-FAC` Facilities & Administration | Created as **planned** (typo/test row only) |
| TM Demo HR / TM Demo Production | — | Quarantined; no replacement |
| E2E Appraisal departments | — | Quarantined; no replacement |

## 8. Employees automatically mapped

**New position/seat/assignment creations in this slice: none.**

Live verification proved that the “likely unambiguous” candidates (Rahul, Neha, Meena, Arjun, Harish, Shiva) are seeded payroll-demo identities. No guessed seats were created.

**Compatibility mirrors updated** for the four already-approved assigned employees:

| ID | Name | Authoritative unit | Position | Seat | Compatibility dept | Compatibility designation |
|---|---|---|---|---|---|---|
| 90 | Violet Evergarden | AF-CORP | AF-CORP-PAC | AF-CORP-PAC-S001 | Corporate Services | People & Administration Coordinator |
| 92 | Hari kumar | AF-OPS | AF-OPS-OTL | AF-OPS-OTL-S001 | Operations & Supply Chain | Operations Team Lead |
| 93 | Kiran | AF-PE | AF-PE-IOTSE | AF-PE-IOTSE-S001 | Product & Engineering | IoT Software Engineer |
| 94 | Levi Ackerman | AF-CSOL | AF-CSOL-FE | AF-CSOL-FE-S001 | Customer Solutions | Field Employee |

## 9. Employees left for manual review

| ID | Name | Bucket | Exact missing decision |
|---|---|---|---|
| 41 | Balaji Kumar | Ambiguous / identity_review | HRMS mobile `9000000001` does not match upstream phone `8919313309`. Do not create a Production Manager seat until identity is reconciled and ownership confirms whether this seat is distinct from any future Production Manager role. |
| 3 | Harish Kumar | Demo/test quarantine | Seeded `@demo.hrms` + Factor job title `payroll demo user` |
| 4 | Rahul Kumar | Demo/test quarantine | Seeded `@demo.com` + Factor job title `payroll demo user` |
| 5 | Neha Reddy | Demo/test quarantine | Seeded `@demo.com` + Factor job title `payroll demo user` |
| 7 | Meena Iyer | Demo/test quarantine | Seeded `@demo.com` + Factor job title `payroll demo user` |
| 8 | Arjun Naik | Demo/test quarantine | Seeded `@demo.com` + Factor job title `payroll demo user` |
| 9 | Shiva Sai Thota | Demo/test quarantine | Seeded `@efactor-payroll-demo.local` + Factor job title `payroll demo user` |
| 1 | Praful Shah | Non-employee (brand_admin) | Remains Company Head representation; never consumes an employee seat |

## 10. Departments created

**Org units (authoritative):**

| Code | Name | Parent | Status |
|---|---|---|---|
| AF-PE-ENG | Engineering | AF-PE | active |
| AF-OPS-PROD | Production | AF-OPS | active |
| AF-OPS-WH | Warehouse | AF-OPS | active |
| AF-CORP-HR | Human Resources | AF-CORP | active |
| AF-CORP-FIN | Finance & Accounts | AF-CORP | active |
| AF-CORP-ADM | Administration | AF-CORP | active |
| AF-CORP-FAC | Facilities & Administration | AF-CORP | planned |

**Compatibility `hrms_departments` (for assigned divisions):**

| Code | Name |
|---|---|
| AF-CORP | Corporate Services |
| AF-CSOL | Customer Solutions |
| AF-OPS | Operations & Supply Chain |
| AF-PE | Product & Engineering |

## 11. Positions created

**None in this slice.** The four existing approved positions were retained and relinked to clean compatibility designations.

## 12. Seats created

**None in this slice.** Existing approved seats retained.

## 13. Assignments created

**None in this slice.** Four owner-approved primary assignments remain valid.

## 14. Compatibility fields updated

- `hrms_users.department_id` / `designation_id` for employees 90, 92, 93, 94 now point at clean active compatibility masters derived from their authoritative assignments.
- Positions 8/10/11/(OPS) relinked to new clean designations.
- Org units AF-PE / AF-OPS / AF-CSOL / AF-CORP linked via `legacy_department_id` to the new compatibility departments.
- Historical legacy department/designation rows remain inactive and preserved.

### Authority contract

**Authoritative:** `hrms_org_units` → `hrms_positions` → `hrms_position_seats` → `hrms_employee_position_assignments`

**Compatibility only:** `hrms_users.department_id`, `hrms_users.designation_id`, clean `hrms_departments` / `hrms_designations`

## 15. Readiness KPI fixes

`EmployeeMasterReadinessService` now classifies every brand record into mutually exclusive buckets and exposes:

- Approved real active employees
- Verified active identities
- Authoritative primary assignments
- Organization mapping required
- Position/seat required
- Manual-review employees
- Quarantined demo/test
- Identity conflicts
- Vacant approved seats
- Recruitment integration blockers

Default table scope is **Active workforce**. Demo/test, historical, and brand_admin records are excluded from approved workforce KPIs. Historical legacy department text is labelled **Historical legacy department**.

## 16. Routes and endpoints

No routes added or changed. Existing Employee Master endpoints continue to serve Organization, Positions & Workforce, and assignment APIs.

CLI runner (not a public route):

```bash
php writable/scripts/run_legacy_department_replacement.php --dry-run
php writable/scripts/run_legacy_department_replacement.php --apply
```

## 17. Permissions

No permission keys added. Assignment guards enforce employee status + verified identity + active position/seat independently of permission breadth.

## 18. SQL execution order

1. `docs/employees/legacy-department-replacement-v1/sql/01-precheck.sql`
2. Prefer PHP apply: `php writable/scripts/run_legacy_department_replacement.php --apply`  
   (SQL alternative: `02-apply.sql`)
3. `docs/employees/legacy-department-replacement-v1/sql/03-verify.sql`
4. Only if needed: `docs/employees/legacy-department-replacement-v1/sql/04-rollback.sql`

## 19. Tests performed

See `TEST_REPORT.md`. Summary: LDR harness **40 PASS / 0 FAIL**; verify SQL **17/17 PASS**; assignment guard scenarios 1–10 covered; PHP 7.4 lint clean; idempotent dry-run/rerun confirmed; Metronix isolation confirmed; recruitment authority unchanged.

## 20. Results

- Clean operational departments created under approved divisions.
- Compatibility masters created and mirrored for the four approved assigned employees.
- Demo/test and ambiguous employees quarantined with workforce exceptions; not auto-assigned.
- Employee Readiness KPIs reconcile with the database (ready = 4 authoritative assignments).
- Recruitment authority remains `legacy_headcount`.

## 21. Known limitations

- No additional real unassigned employees currently qualify for automatic seat creation; Production / Engineering / HR / Finance / Admin seats remain empty until owner confirms real people.
- Facilities unit is planned (no active employees, legacy evidence was a typo/test row).
- Older Arctic Fox cutover harness still asserts obsolete list/details keys (`has_primary_assignment` / direct `org_unit_name` on `getEmployeeDetailsRecord`); page data comes from `getEmployeeDetailsPageData` + assignment snapshot. Not a data regression.
- Browser visual QA for light/dark/responsive was covered by static view checks + harness page-render assertions; full interactive browser pass is recommended as a follow-up.

## 22. Recruitment integration requests (future only)

Do **not** do these in this slice (documented for later):

1. Switch `hrms_workforce_authority` from `legacy_headcount` to `positions`.
2. Derive vacancies from unfilled approved seats.
3. Stop treating `hrms_headcount_plans` as demand authority.
4. Connect hiring requests / jobs to vacant seats.
5. Create employees from offers only after eFactor/ERP verification.
6. Keep Recruitment read-only consumers of Employee Master vacancy APIs.

## 23. Shared-file conflict warnings

- Shared Employee Model / Routes / Base Controller / Directory / Details / Global JS were **not** modified.
- If another stream edits `positions-workforce.php` or readiness services concurrently, merge carefully around the new KPI/filter contracts.

## 24. Rollback procedure

1. Stop applying further Employee Master mutations.
2. Run `sql/04-rollback.sql` with the backup timestamp `20260725_133334` (targeted rollback preferred).
3. Or restore each `bk_ldr_20260725_133334_*` table into its live counterpart inside a transaction.
4. Restore source files from `writable/backups/employee-master-department-reassignment-20260725-133334/source/` if code rollback is required.
5. Re-run `03-verify.sql` expectations inverted / re-audit readiness.

## 25. Recommended next step

Employee Master is ready for:

| Capability | Ready? |
|---|---|
| Completing remaining **manual** assignments (after owner identity decisions) | **Yes** — structure and guards are in place |
| Position reporting setup | **Yes** — positions/seats exist for approved employees; reporting links still need owner confirmation |
| Vacancy validation | **Partial** — vacant seats are measurable; no new empty operational seats were invented for demo people |
| Eventual Recruitment integration | **Not yet** — authority intentionally remains legacy; integrate only after manual assignments and vacancy rules are signed off |

**Immediate owner actions:**

1. Decide Balaji Kumar (#41) identity reconciliation and whether any Production Manager seat is approved.
2. Confirm whether any demo-looking accounts should ever be promoted (current evidence says no).
3. Optionally create real seats under Engineering / Production / HR / Finance / Administration only when real verified employees are approved.
