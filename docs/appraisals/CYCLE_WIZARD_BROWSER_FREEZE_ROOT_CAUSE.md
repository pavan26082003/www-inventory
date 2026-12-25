# CYCLE_WIZARD_BROWSER_FREEZE_ROOT_CAUSE

**Date:** 2026-07-22  
**Bug:** Appraisal Cycle Wizard Step 2 → Step 3 appears frozen (UI stays on Step 2)  
**ID:** APR-C01  
**Status:** **PARTIALLY FIXED** — backend performance fixed earlier; **browser transition fix applied 2026-07-22; awaiting live Chrome confirmation**

---

## 1. Why the previous fix was incomplete

Phase 1 (APR-C01) correctly fixed:

- N+1 reviewer SQL → batched `IN` lookup (`loader: batch_in`)
- O(N×M) `<option>` explosion → lazy per-row selects

Real Chrome evidence after that fix:

```
[appraisal-wizard] step3 render
rows: 50
candidates: 77
render_ms: ~58 ms
preview_ms: ~33 ms
loader: batch_in
```

…while the **visible wizard remained “Step 2 of 4 — Form & Scoring.”**

So the freeze was **not** SQL and **not** (primarily) HTML insertion duration. The previous fix never owned the **Step 2 → Step 3 transition contract** (busy lifecycle, paint order, post-render observer work).

---

## 2. Real browser reproduction

| Item | Value |
|------|--------|
| Surface | Appraisal Setup → Cycles → Create/Edit Cycle wizard |
| Action | Step 2 Form & Scoring → **Next** → Reviewers |
| Fixture | ~50 eligible rows, ~77 reviewer candidates |
| Observed | Console `step3 render` fires; badge/panel stay on Step 2; UI feels frozen |
| Console errors | None reported |
| Network | wizard-save succeeds (data path OK) |

Automation note: Cursor browser reached `http://localhost/index.php/signin` (no session). Live click verification must be completed in the project owner’s Chrome session after hard refresh.

---

## 3. Exact call sequence before fix

```
Next click (wizardStep===2)
  → prepareReviewerStep()
       setBusy(true)
       POST cycles/wizard-save
       then: state.selected = cycle (incl. reviewer_preview)
       finally: setBusy(false)          ← busy cleared WHILE still on Step 2
  → then: setWizardStep(3)
       state.wizardStep = 3
       update panel[hidden] + badge “Step 3 of 4”
       renderWizardReviewers()          ← logs step3 render (~58ms)
       icons() / lucide.createIcons()   ← full-page icon scan
  → MutationObserver (subtree:true on reviewer board)
       → populateReviewerTools()
            rebuild department <select>
            rebuild bulk reviewer <select> with ALL candidates (77 options)
            filterReviewerRows + updateReviewerCount (50 rows)
```

Critical defects in that sequence:

1. **Busy released before shell paint** — `finally { setBusy(false) }` ran before `setWizardStep(3)`.
2. **Render owned by setWizardStep while shell+rows ran in one synchronous turn** — browser often had not painted Step 3 before heavy post-work.
3. **MutationObserver re-entered tools hydration on the same turn as `innerHTML`** (`subtree:true`), scheduling more main-thread work immediately after the render log.
4. **`renderEligibilityPreview()` + full-page `icons()`** ran as side effects of Step 3 row paint.

That matches the screenshot: **renderer ran; visible step stayed 2** (no paint / busy / main-thread contention after the timing log).

---

## 4. Exact function where transition stopped (symptom)

Not inside SQL. After:

`renderWizardReviewers()` → `console.info('[appraisal-wizard] step3 render', …)`

Post-log main-thread / UX ownership failed:

- busy already false while still visually on Step 2 for a window
- observer-driven `populateReviewerTools` + lucide work competed with first paint
- no frame yield between shell activation and row paint

---

## 5. Exact root cause

**Frontend transition/state contract bug (APR-C01 remainder):**

Step 3 **data render completed** while Step 3 **shell visibility was not reliably painted and interactivity was mishandled**, due to:

1. `setBusy(false)` before `setWizardStep(3)`
2. No `requestAnimationFrame` yield between shell show and row `innerHTML`
3. Synchronous MutationObserver hydration (`subtree:true`) immediately after board replace
4. Side-effect eligibility/icons work during Step 3 row render

Backend batching (`preview_ms ~33`, `batch_in`) is **not** the remaining failure mode.

---

## 6. Files changed

| File | Change |
|------|--------|
| `app/Views/Hrms/pages/appraisals/appraisal-setup.php` | Transition rewrite, instrumentation, observer disconnect, busy/finally |
| Backup | `writable/backup/appraisals-final-e2e-20260722-093359/code/app/Views/Hrms/pages/appraisals/appraisal-setup.php.before-c01-browser-fix` |

No My Appraisal / Team / RF / Dashboard / scale / permission / schema changes.

---

## 7. Before / after browser trace (intended)

### Before

```
T: save → setBusy(false) → setWizardStep(3)+render (one sync turn) → observer hydrate
UI: still Step 2 / unresponsive
```

### After (instrumented)

```
T1  next.click start
T2  step2 validation complete
T3  wizard-save start
T4  wizard-save response
T5  prepareReviewerStep data ready
T6  reviewer data assigned
T14 setWizardStep(3) shell only   ← badge + panels = 3, skipRender
T16 DOM step visibility updated
    requestAnimationFrame × 2
T8  renderWizardReviewers.start   ← observer disconnected
T9  render HTML complete (+ option_nodes)
T10/T11 tools hydrate (observer reconnected; bulk options deferred)
T12 render COMPLETE
T18 setBusy(false) finally
```

Console still emits `[appraisal-wizard] step3 render` with `option_nodes` and `render_call_index`.

---

## 8. Render count per transition

| Call | Required |
|------|----------|
| `renderWizardReviewers` | **exactly 1** per Step2→3 click (`state.wizardRenderCount`) |
| `setWizardStep(3)` shell | **exactly 1** (`state.wizardStepCallCount` for that transition; counters reset at transition start) |
| Delegated listeners | root-level only; **not** re-bound per row |

---

## 9. DOM option count

Lazy contract unchanged:

- After Step 3 load: **≤ ~2 options per row** (placeholder + current), **not** 50×77≈3850
- Full candidate list expands on **focus** of one select (`expandLazyReviewerSelect`)
- Bulk toolbar select expands candidates in a **deferred** timeout after paint

Verify in Chrome after transition:

```javascript
document.querySelectorAll('[data-ac-wizard-reviewers] option').length
// expect roughly rows..rows*2 (e.g. 50–100), NOT ~3850
```

---

## 10. Browser test results

| Case | Result |
|------|--------|
| Service/CLI path | N/A for this UI bug |
| Cursor browser automation | **Blocked at sign-in** (no session) |
| Owner Chrome 50/77 (pre-fix) | **FAIL** — Step 2 visible after step3 render log |
| Owner Chrome 50/77 (post-fix) | **PENDING** — hard refresh required |
| 5× repeat / Back-Next | **PENDING** |
| 5-row / 250-row | **PENDING** |

**Do not mark APR-C01 FIXED until pending Chrome cases pass.**

---

## 11. Screenshots

Pre-fix evidence: owner Chrome screenshot (Step 2 badge + `step3 render` console).  
Post-fix screenshots: capture after confirmation (Step 3 badge, reviewer board visible, console transition log ending `T18`).

---

## 12. Console / network errors

Pre-fix: no JS exception; wizard-save OK; freeze was state/paint.  
Post-fix: watch for `[appraisal-wizard][transition]` sequence; any `transitionToReviewerStep.catch` is a regression.

---

## 13. Rollback instructions

```text
copy /Y "writable\backup\appraisals-final-e2e-20260722-093359\code\app\Views\Hrms\pages\appraisals\appraisal-setup.php.before-c01-browser-fix" ^
     "app\Views\Hrms\pages\appraisals\appraisal-setup.php"
```

Hard-refresh Appraisal Setup after restore.

---

## Owner retest checklist (required)

1. Hard refresh Appraisal Setup (cache bypass).
2. Edit draft cycle with ~50 eligible employees (e.g. perf draft) **or** recreate equivalent scope.
3. Step 2 → Next.
4. Within a short time: badge **Step 3 of 4**, Reviewers tab active, rows visible, UI responsive.
5. Confirm console: one `step3 render`, `option_nodes` ≪ 3850, transition tags through `T18`.
6. Repeat Next/Back five times; no duplicate rows; no stuck `aria-busy`.
7. Open one reviewer select — only that control expands candidates.

When all pass, update this doc and `APPRAISALS_E2E_FINAL_REPORT.md` to **APR-C01 FIXED**.
