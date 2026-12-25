# APPRAISALS_EXISTING_DATA_CLEANUP_INVENTORY

**Run ID:** APP-E2E-20260722-093359  
**Brand:** 1 Artic Fox  
**Generated from:** `tests/appraisals/e2e/inventory_existing_data.php`  
**Artifact:** `writable/appraisals-e2e/APP-E2E-20260722-093359/artifacts/existing_data_inventory.json`

Reclassified to **owner taxonomy** (not harness auto-labels):

| Code | Meaning |
|------|---------|
| **A** | PRODUCTION / UNKNOWN — unmarked or production-intent; keep unless owner confirms |
| **B** | CURRENT VALID TEST DATA — enterprise fixtures; keep |
| **C** | CLEARLY TAGGED OLD DEMO — sample/test/E2E old; archive/delete **only after approval** |
| **D** | ORPHANED — no valid parent FK / dangling refs |
| **E** | IMPOSSIBLE / INVALID — contradicts schema or transition rules |
| **F** | CURRENT E2E RUN — manifest APP-E2E-20260722-093359 |

---

## Environment

```
Environment verified:
LOCAL / DEVELOPMENT

Hostname: DESKTOP-RS4BIDG
Database: hrms_db
Base URL: http://localhost/
```

---

## Summary

| Entity | Total in brand | F (current run) | B (valid test) | C (old demo) | A | D | E |
|--------|----------------|-----------------|----------------|--------------|---|---|---|
| Cycles | 5 | 2 (11, 12) | 0 | 3 (2, 3, 4) | 0 | 0 | 0 |
| Templates | 5 | 1 (10) | 3 (5, 6, 7) | 1 (8) | 0 | 0 | 0 |
| Rating scales | — | 4 | — | — | others unlisted | — | — |
| Weight profiles | — | 4 | — | — | others unlisted | — | — |
| Departments | — | 38, 39 | — | — | — | — | — |
| Users | — | 256–315 | — | — | — | — | — |

**D / E:** No proven orphans or impossible rows in this pass — categories empty / N/A.

---

## Cycles

| ID | Code | Name | Status | Class | Action |
|----|------|------|--------|-------|--------|
| **11** | E2E-APP-20260722-093359 | E2E Annual Appraisal 2026 — APP-E2E-… | results_published | **F** | KEEP (manifest); CLEAN via `--clean` when done |
| **12** | E2E-PERF-870e916a | E2E Perf Draft APP-E2E-… | draft | **F** | KEEP (manifest); perf fixture |
| **4** | APP-CYC-ENT-E2E-TEST2 | New Test | draft | **C** | **Do not delete** without approval |
| **3** | APP-SAMPLE-APPROVAL-DESK | Sample Approval Desk Cycle | calibration | **C** | **Do not delete** without approval |
| **2** | APP-CYC-ENT-E2E-TEST | Enterprise E2E Appraisal Test Cycle | results_published | **C** | **Do not delete** without approval |

---

## Templates

| ID | Code | Name | Class | Action |
|----|------|------|-------|--------|
| **10** | TPL-APP-E2E-20260722-093359 | E2E Template APP-E2E-… | **F** | Manifest cleanup only |
| **8** | APP-TPL-APPROVAL-SAMPLE | Sample Approval Desk Template | **C** | Approval required before archive/delete |
| **7** | APP-ENT-MANAGER-LEAD-V1 | Enterprise Manager / Lead Review | **B** | **Keep** — valid enterprise fixture |
| **6** | APP-ENT-PRODUCTION-FIELD-V1 | Enterprise Production / Field Staff Review | **B** | **Keep** |
| **5** | APP-ENT-GENERAL-STAFF-V1 | Enterprise General Staff Review | **B** | **Keep** |

Treat 5–7 as **B CURRENT VALID TEST DATA** unless product owner reclassifies to production (A).

---

## Current E2E run scope (F)

All IDs in `manifest.json`:

- `cycle_ids`: 11, 12
- `template_ids`: 10
- `rating_scale_ids`: 4
- `weight_profile_ids`: 4
- `department_ids`: 38, 39
- `user_ids`: 256–315
- Plus dependent assignment/review/result/calibration/notification rows (425 total cleanup candidates)

---

## Harness vs owner taxonomy mapping

| Harness label (inventory JSON) | Owner taxonomy |
|-------------------------------|----------------|
| A (E2E tagged) | F for run 11/12/10; C for older E2E cycles 2, 4 |
| D (SAMPLE) | C |
| E (Other appraisal-tagged) | B for enterprise templates 5–7 |

---

## Next steps

1. Complete manual browser E2E while data is **KEPT**.
2. Run manifest `--clean` when browser pass is done (optional).
3. Obtain owner sign-off on [APPRAISALS_OLD_DEMO_DATA_APPROVAL_LIST.md](./APPRAISALS_OLD_DEMO_DATA_APPROVAL_LIST.md) before touching category **C** rows.

See [APPRAISALS_DATA_CLEANUP_PLAN.md](./APPRAISALS_DATA_CLEANUP_PLAN.md).
