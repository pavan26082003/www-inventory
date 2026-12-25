# Attendance Database Contract Audit

Date: 2026-09-29  
Database: `hrms_db`  
Migration: `database/migrations/2026_09_29_hrms_attendance_final_hardening.sql`

## Reviewed contract

| Code value / behavior | Database column | Accepted database contract | Result |
|---|---|---|---|
| Leave allocation `earned` | `hrms_leave_transactions.transaction_type` | `earned`, `used`, `reversed`, `adjustment`, `carry_forward`, `rewarded` | PASS |
| Approved paid leave `used` | `hrms_leave_transactions.transaction_type` | Same enum | FIXED |
| Effective leave date | `hrms_leave_transactions.transaction_date` | `DATE NOT NULL` | FIXED |
| Paid days and balances | `days`, `balance_before`, `balance_after` | `DECIMAL(7,2)`, `DECIMAL(8,2)`, `DECIMAL(7,2)`; non-null | PASS |
| Workbench leave reference | `reference_type`, `reference_id` | Nullable values; unique `(brand_id, reference_type, reference_id)` when a reference is present | FIXED |
| Workbench leave Daily source | `hrms_daily_attendance.source` | `device`, `manual`, `bulk_import`, `correction`, `system` | FIXED (`manual`) |
| Daily status | `hrms_daily_attendance.status` | `present`, `late`, `absent`, `half_day`, `on_leave`, `week_off`, `holiday`, `work_from_home`, `missed_punch` | PASS |
| Daily idempotency | `hrms_daily_attendance` unique key | `(brand_id,user_id,attendance_date)` | PASS |
| Leave/OT Request status | `hrms_requests.status` | `pending`, `approved`, `rejected`, `cancelled`, `under_intake_review`, `returned_for_information`, converted states | PASS |
| Correction type | `hrms_attendance_corrections.correction_type` | `check_in`, `check_out`, `both`, `status`, `shift`, `full_day` | PASS |
| Correction status | `hrms_attendance_corrections.status` | `pending`, `approved`, `rejected`, `cancelled` | PASS |
| Correction source request | correction unique key | `(brand_id,source_request_id)` | PASS |
| Monthly state | `hrms_monthly_attendance_summaries.status` | `draft`, `calculated`, `locked` | PASS |
| Monthly user idempotency | monthly unique key | `(brand_id,user_id,attendance_month)` | PASS |
| Finalization actor/time | `locked_by_user_id`, `locked_at` | Nullable until locked | PASS |
| Paid and unpaid leave totals | `paid_leave_days`, `unpaid_leave_days` | `DECIMAL(8,2) NOT NULL DEFAULT 0` | PASS |
| Total payroll LOP | `lop_days` | `DECIMAL(8,2) NOT NULL DEFAULT 0` | PASS |
| Approved hourly OT | `approved_overtime_minutes` | `INT NOT NULL DEFAULT 0` | PASS |
| Weighted hourly OT | `weighted_overtime_minutes` | `DECIMAL(12,2) NOT NULL DEFAULT 0` | PASS |
| Full-Day OT | `full_day_overtime_days` | `DECIMAL(8,2) NOT NULL DEFAULT 0` | PASS |
| Weighted Full-Day OT | `weighted_full_day_overtime_days` | `DECIMAL(10,2) NOT NULL DEFAULT 0` | PASS |

## Exact known mismatch

Before the fix, Workbench emitted:

- allocation: `transaction_type='credit'`
- consumption: `transaction_type='debit'`

Neither value exists in the column enum. MySQL correctly rejected the insert with `Data truncated for column 'transaction_type' at row 1`.

The code now emits `earned` and `used`. The enum was not widened because accepting a second vocabulary would create ambiguous ledger semantics. This preserves the established schema and historical values.

Historical rows at audit time:

| transaction_type | rows |
|---|---:|
| `used` | 4 |

## Aggregate semantics

The database stores explicit payroll-facing monthly units:

- `paid_leave_days`
- `unpaid_leave_days`
- `lop_days`
- `approved_overtime_minutes`
- `weighted_overtime_minutes`
- `full_day_overtime_days`
- `weighted_full_day_overtime_days`

`lop_days` is the governed total of absent days, half-day LOP fractions, and unpaid leave days. Payroll consumes this explicit total once. It does not use generic `leave_days` to decide pay and does not separately subtract absent/half-day values again.

Raw `overtime_minutes` remains operational evidence. Payroll consumes only the approved/weighted fields.

## Idempotency and transaction protection

- Leave and OT decision rows are selected `FOR UPDATE` and their open status is revalidated.
- Correction approve/reject rows are selected `FOR UPDATE` and their pending status is revalidated.
- `uq_awb_leave_tx_reference` prevents duplicate leave consumption ledger entries.
- The existing Daily unique key prevents duplicate employee/date rows.
- The existing Monthly unique key prevents duplicate employee/month summaries.
- Insert/update failure throws so the surrounding transaction rolls back.

## Migration review

The single migration:

`database/migrations/2026_09_29_hrms_attendance_final_hardening.sql`

does only the following:

1. Detects whether `uq_awb_leave_tx_reference` already exists.
2. Adds it only when missing.
3. Prints read-only contract verification for leave transaction types and Daily sources.

It does not delete or rewrite history, does not alter enums, and is safe to rerun. It was applied successfully to the local `hrms_db` and the unique index is present.

