# HRMS Factor Employee Setup Integration

**Date:** 2026-11-23  
**Scope:** Employee Details → Employee Setup (Documents, Bank, Statutory & Tax, Salary)  
**Local Factor DB:** `factor_db2`  
**Production Factor DB:** `factor_db1`  
**HRMS DB:** `hrms_db`

---

## Verdict

Documents and bank accounts were **already Factor-centralized** through authorized HTTP APIs (`FactorAssetHttpClient` → `/api/v1/factor/...`). This work completes the ownership model by adding **Factor person-level statutory identifiers** (PAN/UAN/ESIC), keeping employment PF/ESI applicability in HRMS, and distinguishing Factor identity / API failure states in Employee Setup readiness.

---

## 1. Existing Factor table / API audit

### Tables reused (no renames)

| Table | Role |
|-------|------|
| `user_documents` | Document metadata; `user_id`, optional `brand_id`, `visibility_scope` |
| `user_document_files` | Encrypted path/hash file versions |
| `user_document_types` | Global type catalogue |
| `user_bank_accounts` | Encrypted account numbers, masked last4 |
| `user_bank_account_purposes` | Purpose flags |
| `user_bank_payroll_destinations` | Brand-scoped payroll destination |

### Existing Factor HTTP APIs (`app/Config/Factor_Routes.php`)

| Path | Controller |
|------|------------|
| `bank`, `bank/save`, `bank/archive`, `bank/verify` | `FactorBankApiController` |
| `bank/destination`, `bank/destination/current` | `FactorBankApiController` |
| `documents`, `documents/types`, `documents/save`, `documents/upload`, `documents/file`, `documents/verify` | `FactorDocumentsApiController` |

HRMS already calls these via `app/Services/HRMS/FactorAssetHttpClient.php` and `HRMSFactorAssetApi` (no direct Factor table reads in Employee Setup document/bank paths).

### Statutory gap found

- `factor_db2.users` has **no** PAN/UAN/ESIC columns.
- No prior Factor statutory/KYC identity table.
- HRMS stored PAN/UAN/ESI in `hrms_employee_statutory_profiles` (employment table).

**Decision:** add one Factor table `user_statutory_identifiers` (encrypted at rest). Do not duplicate identifiers across multiple Factor tables. Do not store Aadhaar.

---

## 2. Employee identity mapping

| Signal | Local observation |
|--------|-------------------|
| Linked employees (`factor_user_id > 0`) | 54 |
| Unlinked employees | 1 |
| Mapping key | `hrms_users.factor_user_id` only (never email alone) |

If unlinked: Employee Setup shows **Identity Linking Required** for Documents/Bank; salary/employment still work.

---

## 3–5. Integrations implemented

### Documents → Factor API → Factor storage
Already in place. Enhanced readiness so API failure ≠ “No documents uploaded”.

### Bank Details → Factor API → Factor bank + brand payroll destination
Already in place (`is_primary_payroll` via destinations). Added `bankDestinationSet` client helper. Account numbers remain masked.

### PAN/UAN/ESIC → Factor API → `user_statutory_identifiers`
New Factor model/service/controller + HRMS HTTP client + statutory service merge/save.

### PF/ESI applicability → HRMS statutory profile
Unchanged ownership: `pf_applicable`, `esi_applicable`, tax regime, effective dates, audit in HRMS.

### Salary Structure → HRMS
Unchanged.

### Payroll calculation → HRMS
Unchanged formulas. Compatibility mirror of identifiers into HRMS columns after successful Factor save so existing payroll readers keep working until they call Factor reveal.

---

## 6. HRMS Employee Setup UX

Four sections preserved. New states:

- Identity Linking Required  
- Integration Unavailable (Factor API down)  
- Missing / Needs Review / Ready (unchanged meanings)

---

## 7. Payroll compatibility

- No recalculation of finalized runs.
- Historical snapshots untouched.
- Readiness must not mark Ready when Factor bank/docs/statutory APIs are unavailable.
- Payroll continues to read HRMS mirrored identifier fields when present; Factor is authoritative for new writes when identity is linked.

---

## 8. Data reconciliation (initial)

| Source | Count |
|--------|-------|
| Factor bank accounts | 74 |
| Factor documents | 0 |
| Factor statutory rows (after smoke) | 1 |
| HRMS statutory profiles | 54 |
| Linked employees | 54 |

**Rules:** do not auto-overwrite Factor with HRMS when both exist; migrate only via verified `factor_user_id`; flag conflicts for admin review. Optional future migration: copy non-empty HRMS PAN/UAN/ESI into Factor for linked users where Factor row is empty (not executed automatically).

---

## 9. Database changes

### Factor (required on each environment)

`docs/sql/factor_statutory/Factor_User_Statutory_Identifiers.sql`  
Apply to `factor_db2` (local) / `factor_db1` (production).  
MySQL 5.7 + `utf8mb4_unicode_ci`. `CREATE TABLE IF NOT EXISTS` only.

### HRMS

No destructive DDL. Existing statutory tables retained.

---

## 10. Modified file list

### Factor
- `docs/sql/factor_statutory/Factor_User_Statutory_Identifiers.sql`
- `app/Models/Factor/FactorStatutoryIdentifierModel.php`
- `app/Services/Factor/FactorStatutoryIdentityService.php`
- `app/Services/Factor/FactorSensitiveCipher.php` (decrypt)
- `app/Services/Factor/FactorDocumentService.php` (document number encryption)
- `app/Models/Factor/FactorDocumentModel.php` (encrypted/hash columns on write)
- `API/V1/Factor/FactorStatutoryApiController.php`
- `app/Config/Factor_Routes.php`

### HRMS
- `app/Services/HRMS/FactorAssetHttpClient.php` (+ `documentArchive`, statutory, destination set)
- `app/Models/HRMS/HRMSFactorAssetApi.php`
- `app/Services/HRMS/HRMSStatutoryProfileService.php`
- `API/V1/HRMS/HRMSEmployeesApiController.php`
- `app/Views/Hrms/pages/employees/employee-setup-state.php`
- `app/Views/Hrms/pages/employees/details.php`

### Tests / reports
- `writable/tests/hrms_factor_setup_integration_smoke.php`
- `docs/reports/HRMS_Factor_Employee_Setup_Integration.md`
- `docs/reports/HRMS_Factor_Employee_Setup_Test_Results.md`

---

## 11. Production deployment checklist

1. Backup `factor_db1` and `hrms_db`.
2. Apply `Factor_User_Statutory_Identifiers.sql` to **production Factor** (`factor_db1`).
3. Deploy Factor + HRMS code (exclude `.env`, SQL dumps, uploads, secrets).
4. Confirm Factor API key config already present (`MAIN_USER_API_KEY` / `FACTOR_API_KEY`).
5. Confirm encryption key available (`FACTOR_SENSITIVE_KEY` or approved Encryption config).
6. Smoke: linked employee Documents/Bank/Statutory load; unlinked shows Identity Linking Required.
7. Save statutory identifiers; confirm Factor row + masked UI.
8. Confirm payroll readiness does not claim Ready on Factor outage.
9. Do not change Control Center Owners.

---

## 12. Audit follow-ups applied

Independent audits confirmed Documents/Bank already Factor-owned over HTTP. One audit recommended leaving PAN/UAN/ESI in HRMS only; that conflicts with Phase Six of this task (**person-level identifiers → Factor**). `user_statutory_identifiers` is retained.

Applied from audit gaps:

- Document numbers now encrypt/hash on Factor write (`document_number_encrypted` / `_hash` / `_last4`).
- HRMS Factor client now exposes `documentArchive` → Factor `documents/archive`.
- `user_bank_account_purposes` remains unused by the new API path (brand-scoped `user_bank_payroll_destinations` is authoritative); no revival.

## 13. Remaining issues / limitations

1. Historical HRMS PAN/UAN/ESI values are **not** bulk-migrated into Factor yet (reconciliation only).
2. Payroll still reads mirrored HRMS columns; full Factor-reveal payroll path is additive follow-up.
3. Document browser E2E (upload/preview) should be re-checked after deploy.
4. Cross-brand Factor authorization relies on existing `FactorBankService::assertActor` (Owner / HRMS membership).
5. Production Factor schema must be confirmed before applying SQL (`factor_db1`).

---

## Acceptance mapping

| Requirement | Status |
|-------------|--------|
| Documents → Factor API | Yes (existing + failure states) |
| Bank → Factor API | Yes (existing + destination helper) |
| PAN/UAN/ESIC → Factor API | Yes (new) |
| PF/ESI applicability → HRMS | Yes |
| Salary → HRMS | Yes |
| Payroll engine → HRMS | Yes |
| No duplicate editable authority | Yes (Factor authoritative for identifiers when linked) |
| No unnecessary tables | One Factor table only |
| No historical payroll rewrite | Yes |
| No production auto-run | Yes |
