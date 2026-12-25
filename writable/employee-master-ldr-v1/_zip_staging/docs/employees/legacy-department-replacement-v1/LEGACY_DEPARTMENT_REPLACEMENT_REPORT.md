# LEGACY DEPARTMENT REPLACEMENT REPORT

**Slice:** Employee Master — Legacy Department Replacement & Employee Reassignment V1  
**Brand scope:** Arctic Fox IoT Technologies (`brand_id = 1`)  
**Execution date:** 2026-07-25  
**Backup timestamp:** `20260725-133334` / `20260725_133334`

---

## Executive summary

This slice created the clean operational department structure under the approved Arctic Fox divisions, built clean compatibility masters for modules that still read `department_id` / `designation_id`, mirrored those fields for the four already-approved assigned employees, quarantined demo/test and identity-review records, and fixed Employee Readiness so workforce KPIs no longer count demo/historical/non-employee rows.

No new position, seat, or primary assignment was invented for the previously “likely unambiguous” legacy people, because live identity evidence classified them as seeded payroll-demo users. Recruitment workforce authority was not switched.

---

## Phase outcomes

### Phase 0 — Backup

Completed successfully before mutation.

- Source backup: `writable/backups/employee-master-department-reassignment-20260725-133334/`
- Eleven `bk_ldr_20260725_133334_*` tables created for every table this slice may touch

### Phase 1 — Current-state audit

Live audit (`writable/scripts/ldr_phase1_audit.php`, artifacts under `writable/employee-master-ldr-v1/`) confirmed:

- Approved company root and divisions present; previous inactive top-level mirrors already gone
- Four active primary assignments for employees 90 / 92 / 93 / 94
- Eleven inactive historical legacy departments still referenced by Attendance / Payroll / Appraisal history
- Active employees 3, 4, 5, 7, 8, 9 carry demo email domains and Factor job title `payroll demo user`
- Employee 41 has an HRMS/upstream phone mismatch
- Workforce authority = `legacy_headcount`; one headcount plan retained
- Metronix (brand 2) separate and untouched

### Phase 2 — Legacy-to-approved structure

Created under approved parents only:

```
Arctic Fox IoT Technologies
├── Product & Engineering
│   └── Engineering (AF-PE-ENG) [active]
├── Operations & Supply Chain
│   ├── Production (AF-OPS-PROD) [active]
│   └── Warehouse (AF-OPS-WH) [active]
└── Corporate Services
    ├── Human Resources (AF-CORP-HR) [active]
    ├── Finance & Accounts (AF-CORP-FIN) [active]
    ├── Administration (AF-CORP-ADM) [active]
    └── Facilities & Administration (AF-CORP-FAC) [planned]
```

Rules enforced: unique codes, brand_id, no duplicate active unit under the same parent, no reactivation of removed top-level mirrors, no TM Demo / E2E replacements, Metronix unmodified.

### Phase 3 — Employee classification

| Bucket | Count | Members |
|---|---|---|
| Real assigned | 4 | 90 Violet Evergarden, 92 Hari kumar, 93 Kiran, 94 Levi Ackerman |
| Real unassigned | 0 | — |
| Ambiguous | 1 | 41 Balaji Kumar |
| Demo/test | 6 | 3, 4, 5, 7, 8, 9 |
| Historical | 11 | resigned/inactive records |
| Non-employee | 1 | 1 Praful Shah (brand_admin) |
| Identity conflict | 0 | — |

### Phase 4 — Positions and seats

No new positions/seats/assignments created. Creating Production Manager / Payroll Executive / Admin Executive / Machine Operator / HR Executive seats for demo identities would violate the critical identity rule and the “do not create guessed seats” rule.

Existing approved seats retained and verified.

### Phase 5 — Legacy compatibility

- Created 4 clean `hrms_departments` rows keyed by org-unit code (`AF-CORP`, `AF-CSOL`, `AF-OPS`, `AF-PE`)
- Created 4 clean `hrms_designations` rows keyed by position code
- Linked org units → compatibility departments
- Relinked positions → compatibility designations
- Updated `hrms_users.department_id` / `designation_id` for employees 90, 92, 93, 94 only as mirrors after authoritative assignment proof
- Historical legacy rows left inactive (not deleted); history still renders old labels

### Phase 6 — Employee Readiness

Readiness service and Positions & Workforce UI updated so:

- Ready count = authoritative primary assignments = 4
- Demo/test quarantined and excluded from approved workforce
- Brand admin classified explicitly
- Default filter scope = Active workforce
- Historical legacy department label applied where appropriate

### Phase 7 — Safety-guarded SQL

Delivered:

1. `sql/01-precheck.sql`
2. `sql/02-apply.sql` (idempotent stored-procedure style apply; PHP apply is the primary path used)
3. `sql/03-verify.sql` — **17/17 assertions PASS**
4. `sql/04-rollback.sql`

### Phase 8 — UI / API validation

Covered by `tests/employees/run_legacy_department_replacement_harness.php` (**40 PASS / 0 FAIL**), including assignment guard scenarios 1–8, ambiguous/manual-review (9), historical label (10), Organization tree presence of clean departments, and Positions & Workforce readiness rendering.

### Phase 9 — Recruitment boundary

Confirmed unchanged:

- `hrms_workforce_authority.source` remains `legacy_headcount`
- `hrms_headcount_plans` count preserved
- No recruitment/Talent source files modified

---

## Reconciliation before → after

| Metric | Before | After |
|---|---|---|
| Org units total | 7 | 14 |
| Org units active | 6 | 12 |
| Org units planned | 1 | 2 |
| Departments active | 0 | 4 |
| Departments retired | 11 | 11 |
| Designations active | 0 | 4 |
| Positions active | 4 | 4 |
| Seats active | 4 | 4 |
| Active primary assignments | 4 | 4 |
| Active employees mirroring retired masters | 11 | 7 |
| Workforce exceptions active | 0 | 7 |
| Workforce authority | legacy_headcount | legacy_headcount |
| Headcount plans | 1 | 1 |

The remaining 7 “mirroring retired masters” rows are the quarantined demo/test + ambiguous employees who were **not** reassigned; their historical legacy pointers are preserved intentionally.

---

## Idempotency

Second apply / dry-run reused all units and compatibility masters; no duplicate rows; reconciliation stable.

---

## Safety outcomes

| Guard | Result |
|---|---|
| Refuse cross-brand assignment | PASS |
| Refuse duplicate primary | PASS |
| Refuse occupied seat reuse | PASS |
| Refuse inactive employee | PASS |
| Refuse unverified identity | PASS |
| Refuse inactive position | PASS |
| Refuse frozen seat | PASS |
| Never switch workforce authority | PASS |
| Never delete headcount plans | PASS |
| Never hard-delete historical masters | PASS |
| Metronix isolation | PASS |

---

## Conclusion

Legacy department replacement V1 is complete for structure, compatibility, readiness, and quarantine. Automatic employee reassignment beyond the four owner-approved seats was correctly blocked by identity evidence. Employee Master is ready for owner-driven manual assignments and reporting setup; it is not yet ready to hand vacancy authority to Recruitment.
