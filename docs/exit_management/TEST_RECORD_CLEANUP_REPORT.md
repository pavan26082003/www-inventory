# Exit Management v2 Test Record Cleanup Report

## Fixture scope

The final harness used the unique prefix `EXITV2_20260801103600_5833`. It created disposable HRMS employees, permissions/context, cases, case workflow rows, tasks, knowledge-transfer rows, integration evidence, events, assignments, ERP identities, and ERP module grants required to test the end-to-end closure path.

Only fixture-owned records were deleted. Cleanup ran in referential reverse order in the harness `finally` path.

## Count reconciliation

| Table group | Before | After | Result |
|---|---:|---:|---|
| `hrms_users` | 37 | 37 | MATCH |
| `hrms_exit_records` | 8 | 8 | MATCH |
| `erp_users` | 40 | 40 | MATCH |
| `erp_user_module_access` | 64 | 64 | MATCH |

Prefix residue checks:

- Remaining fixture employees: 0
- Remaining fixture Exit records: 0
- Harness cleanup status: PASS

The current application counts can change if another local process creates records after this evidence timestamp. The reconciliation above is transaction/run-specific and was captured immediately around the final harness execution.

## Files and communications

- No fixture document/evidence file was created, so no filesystem deletion was needed.
- No email or external notification was sent.
- Safe fixture addresses used the reserved `.example.test` domain.
- The pre-migration database backup was retained and was not treated as a disposable test file.

## Pre-existing data

The SQL precheck still reports one pre-existing cross-brand Exit-to-employee link. It was present outside the final fixture prefix and was intentionally not corrected or removed.
