# Exit Closure Readiness UI Contract Fix Report

**Date:** 2026-08-13  
**Real case (read-only):** `EXIT-2026-000650`  
**Defect:** Closure showed `Blocked` + `0 of 0 requirements ready` + `0 blockers`

---

## Root cause

**B + D (frontend fallback) with contributing backend omission.**

1. `ExitCaseWorkspaceModel::getCaseWorkspace()` did **not** include `closure_readiness`.
2. Many mutation endpoints returned workspace without re-attaching closure gates (notably Documents save).
3. Closure UI did:

```js
workspace.closure_readiness || {ready:false, gates:[], blockers:[], actions:[]}
```

Missing/empty payload was therefore rendered as a **valid** blocked result with zero gates — the contradictory `Blocked / 0 of 0 / 0 blockers` screen.

`ExitReadinessService::evaluate()` itself still returned **10 gates** and `ready=true` for this case. Backend rules were not weakened.

---

## Backend gate count (authoritative)

For `EXIT-2026-000650` at fix time:

- `ready`: **true**
- gate count: **10**
- blockers: **0**

All gates passed:

Decision approved, Effective date, Mandatory tasks, Knowledge Transfer, Settlement, Assets, Attendance / Leave, Documents, Acknowledgements, Employee handoff

### Documents (read-only)

- document rows: **1** (`status=not_required`)
- obligation satisfied: **yes**
- Documents gate: **PASS**

### Knowledge Transfer (read-only)

- plan status: **not_required**
- KT items: **1**
- KT gate: **PASS**

---

## Frontend previously rendered

`0 of 0` ready · `0 blockers` · `Blocked`

## Corrected rendering

When workspace includes `closure_readiness`:

`10 of 10` ready · `0 blockers` · `Ready`

When readiness is missing/malformed/empty gates:

`Unable to evaluate completion readiness` + **Retry**  
(never `0 of 0`)

---

## Fix summary

| Layer | Change |
|-------|--------|
| `ExitCaseWorkspaceModel` | Always attach `closure_readiness` from `ExitReadinessService::evaluate()` |
| API redact (task mode) | Stop blindly unsetting closure gates |
| Closure UI | `normalizeClosureReadiness()`; error+Retry; preserve prior gates on workspace merge; refresh on Closure tab if missing |

---

## Current actual blockers

*(none)*

## Current actual ready requirements

- Decision approved  
- Effective date  
- Mandatory tasks  
- Knowledge Transfer  
- Settlement  
- Assets  
- Attendance / Leave  
- Documents  
- Acknowledgements  
- Employee handoff  

---

## Case safety

Pre/post: status `offboarding_active`, version `7`, updated_at unchanged by harness; documents/KT/timeline not mutated by agent.

---

## Tests

- `tests/exit_management/run_exit_closure_ui_contract.php` — PASS  
- Closure readiness reconciliation (live assertions updated to current ready state)  
- Document create P1, Exit audit, approval workflow, full UAT, standalone settlement, interview routing  

Core Exit regressions: **0 FAIL**

PHP 7.4.33 exact runtime: **NOT RUN** (CLI 8.2.31)

---

## Operator next step

All domain gates are satisfied. Case status remains `offboarding_active`.

Continue from: **advance case to Closure Ready** (when workflow permits), then **Closure → Complete Exit**.
