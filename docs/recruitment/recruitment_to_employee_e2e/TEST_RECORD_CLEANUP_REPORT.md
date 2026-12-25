# Recruitment test-record cleanup report

## Current run

Run key: `RECRUIT-E2E-20260731-042316-053D`.

All records created by the final run were disposable. The harness recorded their IDs for traceability, captured results, and removed them in referential reverse order from HRMS, ERP, Factor, and fixture-owned storage. It did not retain a permanent dummy employee.

Final residual map:

| Store/search | Remaining |
|---|---:|
| HRMS candidate records | 0 |
| HRMS users/employees | 0 |
| HRMS jobs | 0 |
| HRMS hiring requests | 0 |
| HRMS communication/email logs | 0 |
| ERP users | 0 |
| Factor users | 0 |
| Cleanup errors | 0 |

The disposable UI persona was cleaned separately; its cleanup returned Factor 0, ERP 0, HRMS 0 and its state file was absent.

## Previous confirmed fixtures removed

All rows below were exported before deletion and passed zero-dependency guards:

| Table | IDs | Count | Reason |
|---|---|---:|---|
| `hrms_recruitment_jobs` | 18, 19, 20 | 3 | PROBE/Phase-1 jobs, no applications/offers/interviews |
| `hrms_hiring_requests` | 19, 20 | 2 | exclusive parents of confirmed fixture jobs |
| `hrms_public_form_links` | 54-58 | 5 | exclusively referenced fixture job 20; no submissions/invites |
| `hrms_talent_job_source_links` | 21-25 | 5 | exclusively referenced fixture job 20 |
| `hrms_talent_activity_timeline` | 120-142, 152-217 | 89 | bounded Phase-1 request/job audit events |

Guard results before apply: one fixture-family guard matched; applications 0; offers 0; interviews 0; public submissions 0; form invites 0; unexpected request jobs 0. Apply counts were exactly 3, 2, 5, 5, and 89. Post-apply verification returned zero in all five groups.

Exact rollback row data is stored in `database/recruitment_to_employee_e2e/previous_fixture_rollback_data/`. `04_ROLLBACK_PREVIOUS_FIXTURE_CLEANUP.sql` is guarded and reviewed but was not executed.

## Ambiguous records retained

Eight `@talentdemo.test` candidates, five TM Demo jobs, four TM Demo requests, linked HRMS employees, Factor/ERP identities, and cross-module demo ERP personas were retained. Reasons include active applications/offers/onboarding history, attendance/payroll/exit/assignment dependencies, real-looking email addresses, inventory/finance cross-module roles, coherent demo dataset ownership, or insufficient evidence to authorize hard deletion. Details and direct dependency counts are in `PREVIOUS_TEST_RECORD_AUDIT.csv`.

Two retained HRMS rows have unresolved identity drift: HRMS employee 52 references missing ERP/Factor 9101; HRMS employee 56 references missing ERP/Factor 900099. These were not deleted or repaired.

The twelve `starter_*` acknowledgement templates are approved reusable brand-0 system data created by the reviewed migration. They were explicitly retained and are not disposable fixtures.

## Safety controls

- Pre-change schema and participating rows were backed up under `writable/backups/recruitment-to-employee-e2e-20260731-134525/`.
- Cleanup used fixed brand and primary-key guards, dependency prechecks, transactions where applicable, and expected-row-count checks.
- No generic `%test%` hard-delete was used.
- No Employee Master normalization, historical identity relinking, or cross-module cleanup was attempted.
- No rollback was run after successful cleanup.

Final state: current-run residue zero; confirmed previous fixture residue zero; ambiguous and reusable records preserved.
