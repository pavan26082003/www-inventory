# Attendance DB Contract — Hardening Addendum

Date: 2026-09-30  
Database: `hrms_db`  
SQL: `Databases/performance_pms_v2/DEV_Attendance_HalfDay_Leave_Schema.sql` (additive / idempotent)

## Additive columns on `hrms_daily_attendance`

| Column | Type | Meaning |
|--------|------|---------|
| `leave_session` | VARCHAR(20) NULL | `full_day` \| `first_half` \| `second_half` |
| `leave_day_units` | DECIMAL(4,2) NOT NULL DEFAULT 1.00 | `1.00` full day, `0.50` half day |

Applied safely on `hrms_db` (columns verified present).

## Unchanged payroll-facing monthly contract

- `paid_leave_days`, `unpaid_leave_days`, `lop_days`, `payable_days`
- `approved_overtime_minutes`, `full_day_overtime_days` (+ weighted multipliers where present)
- `total_overtime_minutes` remains **detected/raw** evidence on monthly summary rows

Monthly aggregation now SUMs `COALESCE(leave_day_units,1)` for leave/paid/unpaid leave days when the column exists.

## OT policy contract (runtime)

Authority: `hrms_org_rules.rule_type = overtime_policy` via Attendance Settings.  
Normalizer: `HRMSOrganizationModel::normalizeOvertimePolicyConfig()`.

Canonical keys:

- `minimum_overtime_minutes`
- `rounding_interval_minutes`
- `rounding_method`
- `max_overtime_minutes_per_day`

Legacy aliases accepted only through the normalizer.

## Leave policy contract (runtime)

Authority: `hrms_org_rules.rule_type = leave_cl_policy` (Attendance Settings).

### Legacy / orphan

`hrms_attendance_leave_policies` — **do not delete**. Not used at runtime. Documented in SQL header. Present in `hrms_db`.

## Close as No Payable OT payload markers on `hrms_requests`

When closed:

- `status = cancelled`
- payload: `ot_closed_as=no_payable_ot`, `ot_close_reason`, `ot_closed_at`, `ot_closed_by_user_id`

No new request status enum values invented.

## Money contract

`App\Services\HRMS\Payroll\PayrollAttendanceMoneyHelper`

- `rates(monthly_gross, working_days)` → per_day, per_minute
- `lopAmount`, `hourlyOtAmount`, `fullDayOtAmount`

Used by Monthly Payroll and Exit Settlement.
