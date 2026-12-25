# APPRAISALS_CYCLE_STATUS_SEMANTICS

**Date:** 2026-07-21  
**Stabilization:** Phase 2 (APR-H02)

## Design rule

| Layer | Owns |
|-------|------|
| **Cycle.status** | Lifecycle only |
| **Assignment / review / approval / calibration / result statuses** | Per-employee operational workflow |

A cycle can contain employees at many workflow stages simultaneously. Therefore the cycle row must **not** be rewritten to `self_review_open` / `manager_review_open` / `calibration` / `finalized` as employees progress.

## Canonical lifecycle values (new writes)

| Status | Meaning |
|--------|---------|
| `draft` | Setup / unpublished |
| `published` | Active cycle (assignments may be anywhere in workflow) |
| `results_published` | All eligible final results published/locked |
| `closed` | Lifecycle closed (may reopen) |
| `cancelled` | Cancelled |
| `archived` | Read-only history |

Services continue to **publish** cycles as `published` and move to `results_published` when every finalized/published/locked result for the cycle is published or locked (`AppraisalResultService::refreshCycleResultPublishStatus`).

## Legacy operational values (readable, not newly written)

Observed in live `hrms_db.hrms_appraisal_cycles` (example): `calibration`, `draft`, `results_published`.

Still accepted as **from-states** in `appraisalStatusTransitionMap()`:

- `self_review_open`
- `manager_review_open`
- `calibration`
- `finalized`

**Compatibility behavior:**

- Dashboard / cycle list counts treat these as **active / published lifecycle**.
- Display label uses `cycleLifecycleStatusLabel()` → `Published / Active (legacy: …)` when raw ≠ canonical.
- `normalizeCycleLifecycleStatus()` maps legacy operational → `published`.
- Historical rows are **not** bulk-rewritten.

## Allowed transitions (lifecycle writers)

```
draft → published | cancelled
published | legacy-active → results_published | closed | cancelled | archived
results_published → closed | archived
closed → archived | published (reopen)
cancelled → archived
archived → archived
```

Legacy operational from-states may also transition to the same terminal set (compatibility).

## Progress semantics

Dashboard workflow stages and Setup completion metrics are derived from:

- `hrms_appraisal_assignments.status`
- approval step rows
- calibration / final_result rows

**Not** from advancing `cycle.status` per employee event.

Example (100 assignments mixed stages): cycle remains `published` while Dashboard shows assignment-derived stage counts.

## Final-result statuses

Supported: `draft`, `finalized`, `published`, `locked`, `superseded`.

`archived` is **not** a final-result lifecycle state (removed from filters). Archive belongs on cycle/document retention.
