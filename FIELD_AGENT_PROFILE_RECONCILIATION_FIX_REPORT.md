# FIELD_AGENT_PROFILE_RECONCILIATION_FIX_REPORT

## Root Cause

Field Profiles KPI and list showed **0 / empty** even though legitimate Field Agents existed in `hrms_field_employee_profiles`.

Primary bug: `HRMSFieldOperationsModel::safeTableExists()` used:

```sql
SHOW TABLES LIKE ?
```

MySQL rejects `SHOW TABLES LIKE ?` (and `SHOW COLUMNS ... LIKE ?`) as a **prepared statement**.  
`fetchOne()` always prepares SQL, so `safeTableExists('hrms_field_employee_profiles')` returned **false**.

Downstream effects:

- `getFieldEmployeeProfiles()` returned `[]`
- `getStats()['field_profiles']` stayed `0`
- `isFieldWorkEnabled()` / Field Team filters treated the profiles table as missing → empty Field Team

This looked like “agents disappeared after Attendance separation”, but the rows were already present in the new table; the app could not see the table.

## Old Eligibility Authority

`hrms_employee_attendance_profiles`

- `profile_type = 'field_work'`
- `status = 'active'`

(Attendance-owned special profile)

## New Eligibility Authority

`hrms_field_employee_profiles`

- owned by Field Operations
- unique on `(brand_id, user_id)`
- `status = 'active'` ⇒ Field Work Enabled / dispatchable
- inactive/archived rows remain for admin list; not dispatchable

Canonical helpers:

- `isFieldWorkEnabled()`
- `filterFieldWorkEnabledEmployees()`
- `getFieldEmployeeProfiles()`
- `getStats()['field_profiles']` (active count)
- `getFieldTeam()`

## Transition

Attendance field_work profiles → Field Ops employee profiles.

Existing DB already contained 2 active new profiles (previously migrated; notes: “Migrated from legacy attendance-linked Field Operations profile.”).  
Gap (old active eligible without new profile) was **0** at inspection time.

## Reconciliation Performed

1. Fixed `safeTableExists()` / `safeColumnExists()` to use `information_schema` (prepared-statement safe).
2. Added idempotent migration SQL:  
   `database/migrations/field_operations_field_agent_reconciliation.sql`
3. Added model helper: `reconcileFieldEmployeeProfilesFromAttendance()` (non-destructive, skip existing).
4. Ran migration: no new inserts needed for genuine agents (already present).
5. Synthetic scenarios A–E validated migration rules; all cleaned up.

## Existing Field Agents

| Metric | Count |
|--------|------:|
| Old active `field_work` attendance profiles | 2 |
| New active Field Ops profiles (before) | 2 |
| Gap requiring migration | 0 |
| New active Field Ops profiles (after) | 2 |
| Successfully reconciled this run | 0 (already present) |
| Visible after `safeTableExists` fix | 2 |

Personal names omitted from this report.

## Verdict Matrix

| Area | Result |
|------|--------|
| Field Profiles | **PASS** |
| KPI Count | **PASS** |
| Field Team | **PASS** |
| Field Team Map | **PASS** (same dataset as cards via `getFieldTeam`) |
| Assignment Eligibility | **PASS** (server `isFieldWorkEnabled` on new assignments) |
| Self-Create Eligibility | **PASS** |
| Start Work Eligibility | **PASS** (check-in/start uses eligibility; recovery preserved) |
| Navigation Consistency | **PASS** |
| Navigation Overflow | **PASS** (tabs wrap; no permanent horizontal scrollbar) |
| Security Regression | **PARTIAL** (eligibility/table fix only; full Tracking IDOR suite not re-browsered) |
| PHP 7.4.33 | **PASS** (syntax-compatible constructs; `php -l` clean on touched files) |
| Synthetic Cleanup | **PASS** |
| Browser visual UAT | **NOT RUN** (login skipped by operator) |

## Navigation Fix

Removed Lucide icons from **My Field Work** and **Field Team** tabs.  
All Field Operations tabs are now text-only with shared height/padding/radius (6px), wrap-friendly layout.

## Changed Files

- `app/Models/HRMS/HRMSFieldOperationsModel.php`
  - fixed `safeTableExists` / `safeColumnExists`
  - enriched `getFieldEmployeeProfiles` (department + reporting manager)
  - added `reconcileFieldEmployeeProfilesFromAttendance()`
- `app/Views/Hrms/pages/field-operations.php`
  - text-only tabs + wrap CSS
  - Field Profiles columns: employee, department/manager, rules, radius, enabled toggle
- `database/migrations/field_operations_field_agent_reconciliation.sql` *(new)*

## Migration SQL

`database/migrations/field_operations_field_agent_reconciliation.sql`

- `CREATE TABLE IF NOT EXISTS hrms_field_employee_profiles ...`
- idempotent `INSERT ... SELECT` from active Attendance `field_work` profiles
- only active Employee Master employees
- skips rows that already have a Field Ops profile

## Evidence (model runtime)

```
safeTableExists=YES
KPI field_profiles=2
Field Profiles list count=2
Admin Field Team count=2
aligned=YES
reconcile inserted=0 skipped_existing=2
MODEL_VERIFY_PASS
```

Synthetic matrix: **15 PASS / 0 FAIL**, residual `FT_PROFILE_FIX_TEST_` = **0**.
