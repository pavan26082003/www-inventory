# Exit V2 → Payroll → Settlement — DB Contract

## Additive objects

### `hrms_exit_v2_cases` columns (idempotent ALTER)
| Column | Purpose |
|---|---|
| `withdrawal_requested_at` | When withdrawal was requested |
| `withdrawal_requested_by_user_id` | Requester |
| `withdrawal_reason` | Request reason |
| `pre_withdrawal_status` | Status to restore on decline (`offboarding` / `on_hold`) |
| `withdrawal_reviewed_at` | Review timestamp |
| `withdrawal_reviewed_by_user_id` | Reviewer |
| `withdrawal_review_note` | Approve/decline note |

### `hrms_payroll_runs` columns
| Column | Purpose |
|---|---|
| `recalculation_required` | Flag draft/calculated runs after Exit side-effects |
| `recalculation_reason` | Human-readable reason (max 500) |

### `hrms_exit_v2_settlements`
- PK `id`
- UNIQUE `(brand_id, exit_case_id)` — prevents duplicate active worksheets
- Links: `brand_id`, `employee_id`, `exit_case_id`, `confirmed_last_working_date`, `payroll_month`
- Lifecycle: `draft` → `ready` → `finalized` | `cancelled`
- Stores attendance readiness, prorated salary, LOP, OT, net
- No Paid state (Finance OOS)

### `hrms_exit_v2_settlement_lines`
- Line items with `direction` = `earning` | `deduction`
- Soft audit via parent + `hrms_exit_v2_activity`

## Idempotency / safety

- Schema SQL uses information_schema guards + `CREATE TABLE IF NOT EXISTS`
- Settlement ensure is idempotent per case (unique key)
- Duplicate withdrawal approve on `withdrawn` returns current case
- Duplicate withdrawal request on `withdrawal_pending` returns current case
- Protected payroll statuses never silently rewritten
- Finalized settlement cancel requires reopen
- V1 tables (`hrms_exit_records`, V1 settlement) untouched

## Install

```bash
mysql -u root -p hrms_db < Databases/performance_pms_v2/DEV_Exit_V2_Payroll_Settlement_Schema.sql
```

(PowerShell: `Get-Content ... | & mysql ...`)
