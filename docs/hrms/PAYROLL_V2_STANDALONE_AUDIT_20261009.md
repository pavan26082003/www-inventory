# Payroll V2 standalone audit and stabilization — 2026-10-09

## Outcome

Payroll V2 already had one authoritative calculation engine and a valid standalone state machine. This pass repaired the remaining integration and UI gaps without creating a second module or changing salary values.

No database rows were changed. The connected application reports `ENVIRONMENT=production`; therefore the August/September reset and attendance fixture execution were stopped by design.

## Root causes

### Salary readiness

- The canonical month-aware lookup is `hrms_users.id -> hrms_employee_salary_structures.user_id`, scoped by brand and effective dates.
- Factor/external user IDs are not used as payroll salary foreign keys. All 29 salary rows resolve to a valid HRMS employee; there are no orphan salary links.
- October has 38 eligible employees. Exactly 17 have a salary structure effective in October and 21 have no salary history at all. The displayed `17 / 38` is therefore correct for this data; it was not caused by a broken join.
- Four employees have multiple rows whose `status` remains active, but their effective periods are adjacent rather than overlapping. The Salary Structure page used to count these historical rows as extra assignments. It now counts distinct employees with a structure effective today.
- Several historical salary snapshots contain old employee names. The salary still resolves correctly by immutable HRMS `user_id`; these names are data-quality history, not current eligibility keys.

### Bank information

- Bank data was not part of the Payroll V2 eligibility/calculation gate.
- Readiness now reports `missing`, `pending`, or `verified` bank status and exposes a filter/detail warning.
- Missing bank details are explicitly marked non-blocking. They do not affect calculation, finalization, payment confirmation, payslip generation, or release.

### Attendance readiness

- October has 38 monthly summary rows but 37 unresolved readiness cases because those summaries are not backed by recognized daily attendance evidence for the elapsed period.
- This is not fixed by changing a summary status. Payroll preparation intentionally refuses to manufacture production absences and rebuilds summaries only from underlying daily evidence.
- The controlled fixture generator uses the real employee date range and organization calendar/weekly-off rules, preserves every existing daily row, tags generated rows, rebuilds summaries from daily records, and stops October at the current date unless isolated full-month simulation is explicitly requested.

### Historical runs

- August run `13` is `calculated`, with 18 run items and 73 item components. It has no Finance/ERP/payslip evidence, but it is not explicitly marked as demo-owned.
- September run `14` is `sent_to_erp`, `payment_status=processing`, and has one Finance export. It is protected financial history and cannot be reset safely from the supplied evidence.
- Neither run carries the required `PAYROLL_V2_DEMO` ownership marker.

## Reset preview and backup

The read-only reset preview created:

`writable/backup/payroll-v2-reset-20261009-013557.json`

SHA-256:

`4f990b90c8681a25bd576ea612a6b47fe1b9c0b7bbcb385f57801709ef5bcd7d`

Captured rows:

| Table | Rows |
|---|---:|
| `hrms_payroll_runs` | 2 |
| `hrms_payroll_run_items` | 37 |
| `hrms_payroll_run_item_components` | 163 |
| `hrms_payroll_audit_logs` | 4 |
| `hrms_payroll_finance_exports` | 1 |
| `hrms_payroll_erp_exports` | 0 |
| `hrms_payroll_erp_export_items` | 0 |
| `hrms_payslips` | 0 |
| `hrms_payroll_adjustments` | 0 |
| `hrms_rec_v2_referral_rewards` | 0 |

Reset was blocked because:

1. CodeIgniter reports `production`.
2. The database name/host is not explicitly marked test/demo.
3. Demo ownership is not proven.
4. September has protected Finance/ERP/payment-processing evidence.

Do not add a demo marker merely to bypass these checks. Establish ownership independently first. A protected September run should remain historical unless the Finance/ERP evidence itself is verified to be disposable test data.

## Controlled tools

All tools default to preview/read-only mode.

```powershell
php tests/hrms/payroll_v2_full_audit.php
php tests/hrms/payroll_v2_demo_reset.php --brand=1 --months=2026-08,2026-09 --backup
php tests/hrms/payroll_v2_demo_attendance_fixture.php --brand=1 --months=2026-08,2026-09,2026-10
php tests/hrms/payroll_v2_demo_restore.php --file="writable/backup/payroll-v2-reset-20261009-013557.json"
```

Execution is available only after the environment is independently verified as development/test/demo and the corresponding confirmation token is supplied. The reset tool also requires a backup, explicit demo ownership for every run, and zero protected financial evidence.

## Attendance fixture preview

No attendance was written. The preview preserves existing data and proposes only missing employee-days:

| Month | Eligible | Existing rows preserved | Planned missing rows | End date |
|---|---:|---:|---:|---|
| August 2026 | 36 | 527 | 559 | 2026-08-31 |
| September 2026 | 37 | 748 | 324 | 2026-09-30 |
| October 2026 | 38 | 149 | 185 | 2026-10-09 |

The pattern includes present, absent, paid leave, unpaid leave, half day, weekly off and holiday classifications. Approved overtime is generated only where the resolved employee overtime policy enables it. No future October date is included in normal mode.

## Standalone workflow

Process Payroll now surfaces the complete existing state machine on one page:

1. Generate Draft
2. Download Draft/Register CSV
3. Finalize Payroll
4. Mark Payment Done
5. Generate Payslips
6. Release Payslips

The existing server actions, CSRF protection, authorization, immutable snapshots, duplicate protection, and employee-owned released-payslip checks remain in place. Payroll Records remains available for history and downloads, but is no longer required to discover the last two actions.

## Verification evidence

- PHP lint passed for the modified model, view, audit, reset, restore, fixture and verifier files.
- Node syntax compilation passed for the final inline Process Payroll JavaScript.
- Read-only standalone verifier: `20 passed, 0 failed`.
- Verified current October counts: 38 eligible, 17 configured, 21 genuinely missing.
- Verified synthetic state transitions: draft → finalize → payment → generate payslips → release.
- Verified September is classified read-only because of Finance/ERP evidence.
- Verified bank status is absent from the calculation gate.
- Verified register internal scrolling and sticky table header remain present.

## Tests intentionally not claimed as passed

The destructive reset, attendance seed execution, and live August/September/October end-to-end financial workflow were not run because the environment and historical records failed the task's safety conditions. Browser testing requiring an authenticated HRMS session was also not available from the CLI. These remain blocked, not passed.

