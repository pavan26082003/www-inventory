# EMPLOYEE REASSIGNMENT DECISIONS

**Slice:** Legacy Department Replacement & Employee Reassignment V1  
**Rule:** Do not invent seats for ambiguous or demo identities. Prefer manual review over guessed mapping.

---

## Decision matrix

| HRMS ID | Name | Live classification | Auto-assign? | Decision | Exact missing decision / evidence |
|---|---|---|---|---|---|
| 90 | Violet Evergarden | Real assigned | N/A (already assigned) | Keep authoritative AF-CORP / People & Administration Coordinator seat. Mirror clean compatibility dept/desig. | None |
| 92 | Hari kumar | Real assigned | N/A | Keep AF-OPS / Operations Team Lead. Mirror compatibility. | None |
| 93 | Kiran | Real assigned | N/A | Keep AF-PE / IoT Software Engineer. Mirror compatibility. | None |
| 94 | Levi Ackerman | Real assigned | N/A | Keep AF-CSOL / Field Employee. Preserve Field Work special profile. Mirror compatibility. | None |
| 1 | Praful Shah | Non-employee brand_admin | No | Remain Company Head representation. Never consume an employee seat. | None — correct non-employee classification |
| 41 | Balaji Kumar | Ambiguous / identity_review | **No** | Keep active; quarantine via `identity_review` workforce exception. Do not create Production Manager seat. | Reconcile HRMS mobile `9000000001` vs upstream phone `8919313309`. Owner must confirm whether a distinct Production Manager seat is approved (Rahul is demo and cannot fill it). |
| 3 | Harish Kumar | Demo/test | **No** | Quarantine. Do not map Production↔HR conflict. | Seeded `harish.kumar@demo.hrms` + Factor job title `payroll demo user`. Not a real workforce member. |
| 4 | Rahul Kumar | Demo/test | **No** | Quarantine. Do not create Production Manager. | Seeded `rahul@demo.com` + Factor job title `payroll demo user`. |
| 5 | Neha Reddy | Demo/test | **No** | Quarantine. Do not create Payroll Executive. | Seeded `neha@demo.com` + Factor job title `payroll demo user`. |
| 7 | Meena Iyer | Demo/test | **No** | Quarantine. Do not create Admin Executive. | Seeded `meena@demo.com` + Factor job title `payroll demo user`. |
| 8 | Arjun Naik | Demo/test | **No** | Quarantine. Do not create Machine Operator. | Seeded `arjun@demo.com` + Factor job title `payroll demo user`. |
| 9 | Shiva Sai Thota | Demo/test | **No** | Quarantine. No department/designation evidence beyond demo identity. | Seeded `hrms-demo-user-9@efactor-payroll-demo.local` + Factor job title `payroll demo user`. |

---

## Why the “likely unambiguous” mappings were refused

The brief suggested Rahul → Production Manager, Neha → Payroll Executive, Meena → Admin Executive, Arjun → Machine Operator as likely mappings **subject to live-data verification**.

Live verification against `hrms_users`, `erp_users`, and `factor_db2.users` showed every one of those accounts carries:

1. A demo/test email domain (`@demo.com`, `@demo.hrms`, or `@efactor-payroll-demo.local`)
2. Upstream Factor job title `payroll demo user`

Critical identity rule: verified ERP/eFactor IDs alone do **not** prove a genuine employee. Demo accounts can also be verified. Therefore automatic seat creation was refused.

---

## Compatibility mirror decisions (assigned employees only)

After authoritative assignment proof:

| Employee | From (retired) | To (clean compatibility) |
|---|---|---|
| 90 | inactive Administration-era masters | Corporate Services / People & Administration Coordinator |
| 92 | inactive Production | Operations & Supply Chain / Operations Team Lead |
| 93 | inactive Engineering | Product & Engineering / IoT Software Engineer |
| 94 | inactive Warehouse | Customer Solutions / Field Employee |

Authoritative source remains the position-seat assignment. Compatibility fields are write-through mirrors only.

---

## Structural decisions

| Topic | Decision |
|---|---|
| Facilities & Administration | Created as **planned** because the only legacy evidence was the typo/test department `cleanning`; no active real employees |
| TM Demo / E2E departments | No replacement units; remain retired historical rows |
| Duplicate Production Manager seats | Not created; Balaji unresolved and Rahul is demo |
| Metronix | Untouched |
| Recruitment authority | Remains `legacy_headcount` |

---

## Owner actions still required

1. **Balaji Kumar (#41):** reconcile identity phone mismatch; decide if any Production Manager seat is approved.
2. **Demo quarantines (#3–9):** confirm permanent exclusion from workforce KPIs (current evidence supports exclusion).
3. **Empty operational departments** (Engineering, Production, Warehouse, HR, Finance, Admin): create positions/seats only when real verified employees are owner-approved.
4. **Reporting relationships:** populate only where confirmed; currently approved seats have no assigned reporting manager.

---

## Exception records written

Workforce exceptions created/updated for:

- `#41` → `identity_review`
- `#3, #4, #5, #7, #8, #9` → `demo_test_quarantine`

These drive Employee Readiness Manual Review / Demo-Test filters and keep the records visible without polluting approved workforce KPIs.
