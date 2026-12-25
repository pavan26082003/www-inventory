# Appraisal Phase 1 Test Report

**Date:** 2026-07-15  
**Scope:** Integrity stabilization (transactions, status/date rules, cycle lifecycle, ack gating, integrity SQL, UI wiring)

## Delivered

| Item | Status |
|------|--------|
| Timestamped backups under `writable/backup/appraisals-*` | Done |
| `APPRAISAL_IMPLEMENTATION_INVENTORY.md` | Done (refresh with this program) |
| `AppraisalIntegrityTrait` (tx / transitions / date windows) | Done |
| Multi-step writers wrapped in transactions | Done |
| Self/manager date window enforcement + HR override via context | Done |
| Cycle close / reopen / cancel / archive APIs + Cycles UI | Done |
| Assignment reopen API + Cycles preview actions | Done |
| Settings: hard/soft deadline, grace, HR override, reopen reason | Done |
| Ack gating honors `employee_acknowledgement_required` | Done |
| `database/hrms_appraisal_integrity_phase1.sql` | Done (apply in MySQL) |

## Smoke checklist (manual hard-refresh after deploy)

1. **Settings** — save deadline toggles; reload confirms values.
2. **Cycles** — publish → Close → Reopen (reason ≥8) → Cancel (reason) → Archive path on a sandbox cycle.
3. **Self review** — outside window returns API 4xx with lock message; HR override works when enabled.
4. **Final results** — with ack required OFF, Generate Action Requests succeeds after lock without ack; with ON, blocked until ack.
5. **Rollback** — force a mid-write failure (invalid payload on multi-row submit) → no partial rows (verify related tables).

## SQL apply note

```sql
SOURCE database/hrms_appraisal_integrity_phase1.sql;
```

Skip/dup guards are built-in. Apply on a backup first.

## Exit criteria

Phase 1 code exit criteria met in repo. Live browser sign-off should use `APPRAISAL_E2E_RETEST_CHECKLIST.md` and Phase 4 matrix.
