# HR Cases — Enterprise Scale Report

**Date:** 2026-08-07  
**Project:** `C:\Program Files\Ampps\www`  
**Prefix:** `HRCASE-SCALE-20260807-`  
**Evidence file:** `writable/hr-cases-scale/latest.json`  
**Harness:** `tests/hr_cases/run_hr_cases_scale_test.php`  
**PHP runtime (measured):** 8.2.31 (source PHP 7.4 compatible)

---

## 1. Verdict

```text
ENTERPRISE-READY AT SCALE (local synthetic)
```

Local synthetic load reached **5,000 cases / 6,500 events**, with first-page inbox, exact case-number lookup, and overdue filter all under 100 ms in this environment. Remaining limitations are structural (LIKE search + filesort patterns, payload discipline), not blockers for enterprise structure.

If production multi-tenant volume grows far beyond this, re-run the harness and reassess — do not treat these local timings as cloud SLOs.

---

## 2. Dataset sizes (measured)

| Stage | Cases | Events | Insert time (microtime) |
|---|---|---|---|
| Stage A (baseline) | 500 | 2,000 | **442.730 ms** (0.443 s) |
| Stage B (additional) | 4,500 | 4,500 | **1,269.525 ms** (1.270 s) |
| **Total before cleanup** | **5,000** | **6,500** | Stage A+B completed under 60 s budget |

Cleanup after measurements: **0 remaining cases / 0 remaining events** for the scale prefix.

---

## 3. Query timings (microtime — not invented)

| Query | Rows returned | Elapsed |
|---|---|---|
| Inbox first page (`ORDER BY updated_at DESC, id DESC LIMIT 25`) | 25 | **31.677 ms** |
| Search by case_number (LIKE on number/title/summary) | 1 | **13.961 ms** |
| Search by case_number (exact unique) | 1 | **0.427 ms** |
| Overdue filter (`due_at < NOW()`, open statuses, LIMIT 25) | 25 | **8.762 ms** |

### List page payload estimate

| Metric | Value |
|---|---|
| JSON encode of 25 inbox rows (selected columns) | **8,677 bytes** (~**8.474 KB**) |

---

## 4. EXPLAIN notes

### Inbox first page

- Access type: `ref` on `uq_hr_cases_brand_number` (brand_id)
- Estimated rows examined: ~2500
- Extra: **Using filesort** (sort by `updated_at`, `id`)

Implication: brand filter uses an index, but sort is not covered by `idx_hr_cases_inbox` for this exact ORDER BY. Acceptable at 5k; watch at 50k+.

### Case number LIKE search

- Access type: `ref` on brand unique key + `Using where; Using filesort`
- Leading-wildcard / OR predicates prevent pure unique lookup

Implication: prefer exact `case_number` equality for operator search when the full ERC is known.

### Case number exact

- Access type: **`const`** on `uq_hr_cases_brand_number` (`brand_id`,`case_number`)
- Rows: 1 — ideal path

### Overdue filter

- Access type: `ref` on brand key + `Using where; Using filesort`
- `idx_hr_cases_inbox (brand_id, status, severity, due_at)` exists but optimizer chose brand unique key for this plan at current stats

Implication: overdue remains fast here; confirm plans after ANALYZE TABLE in production.

---

## 5. Indexes present on `hrms_hr_cases`

| Key | Columns (purpose) |
|---|---|
| PRIMARY | `id` |
| `uq_hr_cases_brand_number` | (`brand_id`,`case_number`) unique |
| `uq_hr_cases_source_request` | (`source_request_id`) unique |
| `idx_hr_cases_inbox` | (`brand_id`,`status`,`severity`,`due_at`) |
| `idx_hr_cases_owner` | (`brand_id`,`case_owner_user_id`,`status`) |
| `idx_hr_cases_investigator` | (`brand_id`,`investigator_user_id`,`status`) |
| `idx_hr_cases_subject` | (`brand_id`,`primary_subject_user_id`,`status`) |
| `idx_hr_cases_reporter` | (`brand_id`,`reporter_user_id`,`status`) |
| `idx_hr_cases_type` | (`brand_id`,`case_type_key`,`status`) |
| `idx_hr_cases_opened` | (`brand_id`,`opened_at`) |
| `idx_hr_cases_conf` | (`brand_id`,`confidentiality`,`status`) |

Events: `idx_hr_events_case (case_id, id)` supports case timelines.

---

## 6. Risks (P0–P3)

| Level | Risk |
|---|---|
| **P0** | Never leave scale fixtures in shared environments — harness must finish with CLEANUP_ZERO (verified this run). |
| **P1** | Inbox/overdue plans still use filesort; add covering `(brand_id, updated_at, id)` if inbox p95 degrades in production. |
| **P1** | LIKE/OR search will not scale like exact ERC lookup — keep UI exact-match path. |
| **P2** | List payload must stay page-size capped; allegation should remain redacted for unauthorized scopes. |
| **P2** | Multi-brand production volume may diverge from local synthetic brand_id=1 results. |
| **P3** | Measured timings are excellent locally; treat as baseline, not a cloud guarantee. |

---

## 7. How to reproduce

```bash
php tests/hr_cases/run_hr_cases_scale_test.php
```

Output: `writable/hr-cases-scale/latest.json` (+ timestamped copy).

All timings in that file are produced with `microtime(true)` around real queries/inserts.
