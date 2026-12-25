# HRMS Factor Employee Setup — Test Results

**Date:** 2026-11-23  
**Environment:** Local Ampps (`factor_db2`, `hrms_db`)  
**Runner:** `writable/tests/hrms_factor_setup_integration_smoke.php`

---

## Executed results

| Test | Result | Notes |
|------|--------|-------|
| Factor statutory table present | **PASS** | `user_statutory_identifiers` created on `factor_db2` |
| Sensitive cipher encrypt/decrypt | **PASS** | Round-trip `ABCDE1234F` |
| Save PAN/UAN/ESIC via Factor service | **PASS** | Self-actor authorized path |
| Masked get (no plaintext pan) | **PASS** | `pan` empty; `pan_last4=234F` |
| Reveal get for authorized actor | **PASS** | Full PAN/UAN returned only when `reveal=true` |
| Linked employee exists | **PASS** | 54 linked / 1 unlinked |
| Factor banks present | Observed | 74 active accounts |
| Factor documents present | Observed | 0 rows (upload E2E pending live UI) |

**Smoke summary:** `SMOKE_OK pass=8 fail=0`

---

## Test matrix vs task plan

### A — Factor identity linkage
- Linked employee path exercised by smoke (statutory save/get).
- Unlinked count confirmed (=1). UI state **Identity Linking Required** wired in `employee-setup-state.php`.
- Full browser click-through of identity linking UI: not re-run in this session (existing workflow preserved).

### B — Documents
- Architecture already HTTP → Factor (`FactorAssetHttpClient`).
- Failure state no longer collapses to “Missing”.
- Live upload/preview against empty `user_documents` table: **pending** when a file is uploaded through Employee Setup UI.

### C — Banking
- Existing Factor bank APIs + brand payroll destinations unchanged.
- Destination set helper added on HTTP client.
- Masked account contract unchanged.
- Live add/select destination UI: depends on linked employee with bank form (not destructively retested here).

### D — Statutory identifiers
- **PASS** via smoke (save/mask/reveal).
- Employment PF/ESI fields remain HRMS-owned.

### E — Payroll
- No payroll formula changes.
- No finalized run recalculation.
- Compatibility mirror retained after Factor identifier save.

### F — Factor API failure
- Employee Setup readiness uses `Integration Unavailable` when Factor document/bank/statutory HTTP calls return `success=false`.
- Simulated curl outage not run; code path verified by inspection + payload flags.

### G — Multi-brand security
- Factor `assertActor` still gates reads/writes (self, brand owner, or HRMS/payroll membership).
- Payroll destinations remain brand-scoped (`user_bank_payroll_destinations.brand_id`).
- Former Owner deactivation is a separate HRMS task (not reopened here).

### H — Regression surface
- Company Documents & Policies, Recruitment local docs, Salary structure paths not rewritten.
- PHP syntax lint passed on all new/changed Factor/HRMS statutory files.

---

## Stats snapshot (local)

```
hrms_statutory_profiles=54
linked_employees=54
unlinked=1
factor_banks=74
factor_docs=0
factor_statutory_rows=1
```

---

## Config fix (2026-11-23)

Employee Setup showed **“Factor API is not configured for this server”** because `FactorModuleAuthClient::apiKey()` required env / `writable/dms-secrets.local.env`, which is absent locally. Other modules already used `FactorSharedCredentials`.

**Fix:** shared-key fallback + safer CI base URL fallback in `FactorModuleAuthClient`; matching fallbacks in `FactorApiAuthTrait` and `API/V1/Factor/config.php`.

**Verified:** `GET http://localhost/index.php/api/v1/factor/bank/health` → HTTP 200 with shared key.

## Audit follow-up (post-smoke)

From [Audit Factor documents/banking](0b2c80a6-7836-42a7-889e-29a4e2c1b4f2) / [Audit HRMS Employee Setup](712f6939-4d17-4932-8a1e-8bce5f108251):

- Document number encryption on Factor write — **implemented** (code path).
- HRMS `documentArchive` client wrapper — **implemented**.
- Factor statutory table kept (task Phase Six); not reverted to HRMS-only identifiers.
- Orphaned `user_bank_account_purposes` — left as-is (destinations remain authoritative).

## Not claimed as passed

- Production `factor_db1` SQL apply
- Browser E2E document upload/download
- Browser E2E bank destination change across two brands
- Bulk historical HRMS→Factor identifier migration
- Full payroll run recalculation suite

---

## How to re-run local smoke

```bat
php writable\tests\hrms_factor_setup_integration_smoke.php
```

Requires local MySQL `factor_db2` + `hrms_db` and the Factor statutory table SQL applied.
