# PMS Employee Master Cleanup and Demo Organization Report

Date: 2026-09-28  
Database: `hrms_db`  
Brand: `1`

## Executive result

The Employee Master cleanup and professional demo organization rebuild is complete in the local database.

- Six employees were proven to be abandoned Exit Management automated fixtures and were removed with their fixture-owned dependencies.
- No employee was deleted only because its name looked suspicious.
- Five uncertain records were preserved because the evidence was not strong enough for automatic deletion.
- A coherent 21-person demo organization now spans Production, Human Resources, Finance & Accounts, Sales, and Warehouse.
- Every person in that 21-person roster has a reporting manager and department HOD.
- One Production employee is deliberately appraisal-applicable and has normal KRA/KPI and Attendance source data.
- A real Appraisal workflow completed from KPI evidence through Workbench without pre-seeded reviewer answers or scores.
- Exit V2, Performance V1, and Performance V2 fixture cleanup was hardened. Fresh test runs leave no temporary Employee Master records.

The database and automated-test cleanliness checks pass. Visual browser verification remains unavailable because no connected local browser session was available during this run; this is recorded under Runtime limitations.

## Before cleanup

| Measure | Before |
|---|---:|
| Employee Master rows | 32 |
| Active rows | 27 |
| Inactive rows | 5 |
| Confirmed automated fixtures | 6 |
| Departments | 23 |
| Active rows reported without manager by the original pre-clean audit | 25 |
| Active rows reported without HOD by the original pre-clean audit | 24 |

The manager/HOD figures above are the captured pre-clean values. The audit was subsequently improved to resolve active `hrms_employee_job_assignments`, so the after-state hierarchy check is more accurate than the original raw legacy-column-only count.

## Classification policy

Every brand-1 employee is classified by the read-only audit as one of:

- `CONFIRMED_AUTOMATED_FIXTURE`
- `CONFIRMED_DEMO_DATA`
- `REAL_OR_POSSIBLY_REAL`
- `UNKNOWN`

Deletion requires corroborating fixture evidence: an exact QA run identifier, generated employee-code and email pattern, matching Exit QA records, and linked fixture dependencies. Names alone are never sufficient.

## Removed fixtures

All six rows belonged to two known Exit V2 QA runs. Their exact generated employee codes, `@example.test` identities, run timestamps, role suffixes, linked Exit records, and the originating QA script jointly establish that they were automated fixtures.

| Employee ID | Employee code | Name | Pre-clean reference hits | Decision |
|---:|---|---|---:|---|
| 429 | `EXITV2_20260801102254_3727_PRIMARY` | Exit Fixture PRIMARY | 219 | Removed after dependency cleanup |
| 430 | `EXITV2_20260801102254_3727_RECIPIENT` | Exit Fixture RECIPIENT | 175 | Removed after dependency cleanup |
| 431 | `EXITV2_20260801102254_3727_APPROVER` | Exit Fixture APPROVER | 136 | Removed after dependency cleanup |
| 444 | `EXITV2_20260801103534_8546_PRIMARY` | Exit Fixture PRIMARY | 219 | Removed after dependency cleanup |
| 445 | `EXITV2_20260801103534_8546_RECIPIENT` | Exit Fixture RECIPIENT | 215 | Removed after dependency cleanup |
| 446 | `EXITV2_20260801103534_8546_APPROVER` | Exit Fixture APPROVER | 175 | Removed after dependency cleanup |

Reference-hit totals can count the same underlying business row through more than one relationship or view. The exact rollback export, rather than these diagnostic hits, is the authoritative record of saved source rows.

### Exact backup

Backup: `Databases/performance_pms_v2/backups/PMS_Demo_Cleanup_Backup_20260926.sql`

- Size: 1,605,235 bytes
- SHA-256: `E361C156E3E89EE85E72BE567BD0CF707DB32F4BA81523D3C4C399C248C67C1F`
- Tables covered: 23
- Exact rows exported: 829
- Scope: fixture-owned rows being removed plus pre-existing rows changed by the demo seed
- Important: the backup restores saved source rows; it does not delete newly seeded demo rows.

| Domain/table | Rows backed up |
|---|---:|
| Attendance punches | 328 |
| Daily attendance | 330 |
| Monthly attendance summaries | 24 |
| Exit case events/reviews/checklists/KT/notice/records/tasks/workstreams | 98 |
| Employee employment/job/position assignments | 14 |
| HR case notifications/participants | 2 |
| Payroll run items | 12 |
| Departments and org units | 8 |
| Performance framework applicability | 1 |
| Employee Master rows, including exact fixture rows and existing changed demo rows | 12 |

The cleanup SQL removes dependent fixture rows before Employee Master rows and is protected by an exact six-row manifest gate. A partial fixture manifest is rejected.

## Preserved suspicious records

These records were intentionally not deleted. Their names/codes are suspicious, but their real-looking email identities and/or substantial linked business history do not prove that they are disposable automated fixtures.

| ID | Code | Name | Status | Linked reference hits | Reason preserved |
|---:|---|---|---|---:|---|
| 91 | `EMP-2026-0001` | Test EMP | Active | 203 | Suspicious name, but real Gmail identity and no corroborating fixture run marker |
| 316 | `FV-053425-353-CLEANED` | FoundVal Test | Active | 194 | Real email and linked history; origin not proven |
| 317 | `FV-EDIT-053609-CLEANED` | FoundVal Test | Active | 194 | Real email and linked history; origin not proven |
| 318 | `FV-EDIT-053741-CLEANED` | FoundVal Test | Inactive | 2 | Uncertain origin; inactive and not safe to delete automatically |
| 3088 | `ATTAPI_2` | Koushik Reddy Yeruva | Active | 65 | Attendance-style code but real Gmail identity and linked Attendance mappings |

The current audit also classifies nine records as `REAL_OR_POSSIBLY_REAL`; they were not mutated by the cleanup.

## Professional demo organization

Only Naveen Varma is selected for the appraisal framework. The remaining demo people provide a realistic company hierarchy and reviewer pool without making every demo employee appraisal-applicable. `Enabled` means Employee Master has a valid reusable Factor/external identity and `can_login=1`; newly seeded organizational-only employees intentionally have no fabricated login identity.

| Employee | Department | Designation | Manager | HOD | Login | Appraisal eligible |
|---|---|---|---|---|---|---|
| Harish Kumar | Production | Production Head | Praful Shah | Harish Kumar | Enabled | No |
| Rahul Kumar | Production | Production Manager | Harish Kumar | Harish Kumar | Enabled | No |
| Naveen Varma | Production | Production Engineer | Rahul Kumar | Harish Kumar | Enabled | Yes |
| Neha Reddy | Production | Production Engineer | Rahul Kumar | Harish Kumar | Enabled | No |
| Meena Iyer | Production | Quality Engineer | Rahul Kumar | Harish Kumar | Enabled | No |
| Arjun Naik | Production | Production Technician | Rahul Kumar | Harish Kumar | Enabled | No |
| Priya Nair | Human Resources | Head of Human Resources | Praful Shah | Priya Nair | No login | No |
| Sneha Iyer | Human Resources | HR Manager | Priya Nair | Priya Nair | No login | No |
| Anita Joseph | Human Resources | HR Associate | Sneha Iyer | Priya Nair | Enabled | No |
| Pooja Shah | Finance & Accounts | Finance Head | Praful Shah | Pooja Shah | No login | No |
| Vivek Menon | Finance & Accounts | Accounts Manager | Pooja Shah | Pooja Shah | No login | No |
| Kavya Reddy | Finance & Accounts | Accountant | Vivek Menon | Pooja Shah | No login | No |
| Nikhil Joshi | Finance & Accounts | Finance Executive | Vivek Menon | Pooja Shah | No login | No |
| Aditya Rao | Sales | Sales Head | Praful Shah | Aditya Rao | No login | No |
| Karan Malhotra | Sales | Sales Manager | Aditya Rao | Aditya Rao | No login | No |
| Riya Gupta | Sales | Sales Executive | Karan Malhotra | Aditya Rao | No login | No |
| Ananya Kapoor | Sales | Sales Executive | Karan Malhotra | Aditya Rao | No login | No |
| Meera Kulkarni | Warehouse | Operations Head | Praful Shah | Meera Kulkarni | No login | No |
| Rohan Verma | Warehouse | Warehouse Manager | Meera Kulkarni | Meera Kulkarni | No login | No |
| Aarav Mehta | Warehouse | Warehouse Executive | Rohan Verma | Meera Kulkarni | No login | No |
| Arjun Patel | Warehouse | Field Associate | Rohan Verma | Meera Kulkarni | No login | No |

## After cleanup

| Measure | After |
|---|---:|
| Employee Master rows | 40 |
| Active rows | 35 |
| Inactive rows | 5 |
| Departments | 24 |
| Designations | 53 |
| Branches | 4 |
| `CONFIRMED_AUTOMATED_FIXTURE` | 0 |
| `CONFIRMED_DEMO_DATA` | 26 |
| `REAL_OR_POSSIBLY_REAL` | 9 |
| `UNKNOWN` | 5 |
| Demo roster employees | 21 |
| Demo roster missing manager | 0 |
| Demo roster missing HOD | 0 |
| Deliberately appraisal-applicable demo employees | 1 |
| `EXITV2_*` temporary employees | 0 |
| `PERFV1-*` temporary employees | 0 |
| `PMSV2-*` temporary employees | 0 |

There are still 11 active global rows without a resolved manager and 12 without a resolved HOD. These belong to pre-existing real/possibly-real or unknown data outside the controlled demo roster. They were preserved under the safety rule instead of being rewritten or deleted without authorization.

## Appraisal E2E evidence

Evidence file: `writable/performance_demo_appraisal_e2e.json`

| Item | Result |
|---|---|
| Subject | Naveen Varma (`TM-DEMO-SYNC-001`) |
| Reporting Manager | Rahul Kumar |
| HOD | Harish Kumar |
| Peer reviewers | Hari kumar, Neha Reddy, Meena Iyer, Arjun Naik |
| HR verifier | Balaji Kumar |
| Period | PMSV2-TEST DEV FY 2026 |
| Framework | Standard Appraisal Framework |
| Review | 37, finalized |
| KRA result | 100%, completed through three real KPI workflows |
| Attendance result | 25.3%, calculated from normal HRMS Attendance rows |
| Peer assignments | 4 assigned / 4 submitted |
| HOD assignment | 1 assigned / 1 submitted |
| Manager assignment | 1 assigned / 1 submitted |
| HR verification queue | 1 assigned; verified through the governed HR verification action |
| Peer aggregate | 8.3 / 10 from four submitted responses |
| HOD result | 8.6 / 10 |
| Manager result | 8.7 / 10 |
| HR result | Verified, no score adjustment |
| Final score | 7.90 / 10 (78.96%) |
| Performance band | Meets Expectations |
| Workbench result | Recommendation 29 approved and execution completed |

The configured peer target is five, while the eligible pool supplied four reviewers. The mandatory minimum of three was met, so the workflow is valid and records a transparent warning instead of fabricating a fifth reviewer.

### Final score components

| Component | Source score | Weight | Contribution |
|---|---:|---:|---:|
| KRA performance | 10.00 | 40% | 40.00 |
| Attendance | 2.53 | 20% | 5.06 |
| Peer review | 8.30 | 20% | 16.60 |
| HOD / learning perspective | 8.60 | 10% | 8.60 |
| Manager rating | 8.70 | 10% | 8.70 |
| **Total** |  | **100%** | **78.96%** |

No peer answers, reviewer scores, frozen assignments, HR calibration, final score, or Workbench decision was seeded. They were produced through the application model/service workflow.

## Genuine defect fixed during E2E

`PerformanceModel::completeAppraisalWithComponents()` could pass runtime source labels such as `hrms_performance` and `hrms_attendance` into a constrained component-snapshot source column. The E2E exposed this as a real finalization failure.

The model now normalizes authoritative runtime sources before persistence:

- `hrms_performance` -> `kra_kpi`
- `hrms_attendance` -> `attendance`
- peer/HOD/manager reviewer sources -> `reviewer`
- employee self input -> `manual`

Unsupported sources are rejected rather than silently stored.

## Test fixture prevention

- Exit V2 teardown now re-discovers its unique run marker and removes Exit, Attendance, Payroll, Employee Relations, role, job-assignment, and Employee Master dependencies in safe order.
- Performance V1 teardown now removes reviewer workflow, KPI evidence, KPI verification, KPI updates, KPI rows, review snapshots, outcomes, recommendations, objectives, periods, and fixture employees.
- Performance V2 teardown covers reviewer assignments/answers, source scores, verification, framework applicability/policies, KPI dependencies, and fixture employees.
- The V1 acceptance fixture was migrated from the retired objective-only shortcut to the governed KPI evidence -> submit -> manager verify -> explicit KRA completion path.

## Changed files

### Product logic

- `app/Models/HRMS/Performance/PerformanceModel.php`

### Cleanup, backup, and seed

- `Databases/performance_pms_v2/Performance_PMS_Demo_Organization_Cleanup_Seed.sql`
- `Databases/performance_pms_v2/backups/PMS_Demo_Cleanup_Backup_20260926.sql`
- `tests/hrms/generate_performance_demo_cleanup_backup.php`
- `tests/hrms/performance_demo_organization_audit.php`
- `tests/hrms/performance_demo_organization_cleanup_static_verify.php`

### E2E and regression tests

- `tests/hrms/performance_demo_appraisal_e2e.php`
- `tests/hrms/performance_appraisal_final_workflow_static_verify.php`
- `tests/hrms/performance_v1_acceptance.php`
- `tests/hrms/performance_pms_v2_acceptance.php`
- `tests/exit_management_v2/run_exit_v2_full_qa.php`

### Generated evidence

- `writable/performance_demo_appraisal_e2e.json`
- `writable/exit_v2_qa_report_20260928_073556.json`

## Verification results

| Verification | Result |
|---|---|
| PHP lint on all changed PHP files | Pass, 9 files |
| Cleanup/seed static safety | 22/22 pass |
| Final Appraisal workflow static verification | 17/17 pass |
| Applicability verification | 10/10 pass |
| Performance UI/route/permission static verification | 53/53 pass |
| Performance V2 non-mutating acceptance | 27/27 pass |
| Performance V1 non-mutating acceptance | 5/5 pass |
| Performance V1 disposable database workflow | 15/15 pass, including teardown |
| Professional demo Appraisal E2E | Pass through finalized review and completed Workbench outcome |
| E2E idempotent rerun | Pass; reused governed result without duplicate workflow artifacts |
| Exit Management V2 full QA | 47/47 pass |
| Exit V2 cleanup | 0 cases, 0 requests, 0 users, 0 dependencies remaining |
| Final employee-fixture scan | 0 Exit V2, 0 Performance V1, 0 Performance V2 temporary employees |

## Runtime limitations

A connected browser session was unavailable, so the Employee Directory and Team Appraisals pages could not be visually opened or clicked during this final run. The underlying brand-scoped roster, hierarchy, applicability, reviewer readiness, route definitions, authorization guards, and UI static contract were verified. A final authenticated browser smoke check is still recommended before packaging for deployment.

