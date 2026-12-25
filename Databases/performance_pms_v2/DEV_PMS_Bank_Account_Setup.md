# PMS ↔ Payroll Bank Account Setup (LOCAL / DEV)

## 1. Source of truth (discovered)

Payroll bank accounts are **not** stored in a PMS-owned table.

| Item | Value |
|------|--------|
| Table | `factor_db2.user_bank_accounts` |
| Payroll purpose | `factor_db2.user_bank_account_purposes` (`purpose_code = 'payroll'`, `is_enabled = 1`) |
| Employee link | `hrms_db.hrms_users.factor_user_id` → `user_bank_accounts.user_id` |
| Verification flag | `user_bank_accounts.verification_status` (`verified` / `pending` / …) |
| Payroll flag | `allow_payroll_credit = 1` and/or payroll purpose row |
| UI message | **"No payroll bank account found"** = no active payroll-enabled eFactor bank for that `factor_user_id` |
| Supported write path | `HRMSEmployeeModel::saveFactorUserBankAccount()` (Employee → Bank Details) |

Workbench / PMS only **reads** readiness via `PerformanceModel::employeePayrollBankSnapshot()`.

## 2. Do NOT

- Create a duplicate bank-account table in `hrms_db`
- Bypass verification / payroll-purpose rules
- Add bank fields to Manager Recommendation, Workbench Decision, or PMS Execution
- Let missing bank block **compensation** execution (salary revision)
- Expose full account numbers in PMS / Workbench / execution notes

## 3. DEMO seed (local only)

Script: `Databases/performance_pms_v2/DEV_PMS_Demo_Bank_Seed.php`

```bash
php Databases/performance_pms_v2/DEV_PMS_Demo_Bank_Seed.php
```

Behaviour:

- Resolves employees by **stable HRMS user IDs** (not name matching for writes)
- IF a valid verified/payroll bank already exists → **SKIP**
- ELSE create synthetic DEMO bank (`Efactor Demo Bank`, IFSC `DEMO0001234`, account `DEMO0000xxx`)
- Never deletes / never overwrites real Axis (or other) accounts
- Idempotent — safe to re-run

Observed local run:

| Result | Count / detail |
|--------|----------------|
| created | 3 — Mohit (305→bank #41), Y Ram Rao (303→#42), Sahithi (304→#43) |
| skipped-existing | 2 — Naveen Varma (9107), Hari kumar (219) |
| not-resolved | 0 |

## 4. Readiness model

| Salary | Bank | Compensation execution | Payroll payment |
|--------|------|------------------------|-----------------|
| Active | Verified | Ready | Ready |
| Active | Missing | Ready | Needs bank account |
| Missing | Present | Blocked | Needs salary setup |
| Missing | Missing | Blocked | Blocked |

Top Workbench badge when compensation is executable but bank is missing:

**Compensation Ready** (not a generic “Ready”)

UI when bank missing:

- Bank account → Missing
- Payroll payment → Needs bank account
- **[Open Bank Details]** → `#employee-details?id={hrms_user_id}&tab=bank`

When verified (masked only in PMS):

- Bank account → `Efactor Demo Bank · •••• 0305 (verified)`
- Payroll payment → Ready

## 5. Optional read-only audit SQL

```sql
-- HRMS
SELECT id, display_name, employee_code, factor_user_id
FROM hrms_db.hrms_users
WHERE id IN (3268,3266,3267,51,92);

-- eFactor
SELECT id, user_id, bank_name, account_number_last4, verification_status, allow_payroll_credit, status
FROM factor_db2.user_bank_accounts
WHERE user_id IN (305,303,304,9107,219) AND deleted = 0;
```
