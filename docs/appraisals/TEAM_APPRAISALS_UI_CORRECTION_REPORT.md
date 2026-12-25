# Team Appraisals UI Correction Report

**Date:** 2026-07-22  
**Scope:** Team Appraisals only (Manager Review + Team Results)  
**Source of truth:** currently installed files (no V8/V9/V10 restore)  
**Backup:** `writable/backup/team-appraisals-ui-correction-20260722-110826/`  
**Fixtures:** `writable/appraisals-e2e/team-ui-correction/`

---

## 1. Exact cause of mystery horizontal lines

**DOM class:** standalone `<progress class="tr-section-progress">` bars (and empty section chrome around them).

**Not:** missing API questions, border-only question cards, or `.tr-section` borders alone.

The previous Manager Review renderer painted section progress bars *outside* a meaningful section header, often with little/no question card content in the visible viewport (cramped/clipped layout). That produced the “multiple unexplained thin horizontal lines” between the explanatory note and Manager Overall Assessment.

**Fix:** stop rendering `.tr-section-progress`. Completion is shown only as a chip inside `.tr-section-head` (e.g. `0 / 1 complete`). Empty sections are skipped.

---

## 2. Exact reason questions were not clearly visible

**Data contract was fine** for assignment `146` (Balaji Kumar / EMP0077). Questions were present in the API payload.

| Check | Result |
|-------|--------|
| A. Employee answers in `self_sections` | **Yes** — 2/2 answered |
| B. Required manager question in `manager_sections` | **Yes** — qid `21`, unanswered → 0/1 remaining |
| C. Section IDs/names identical | `section_id` is **null**; names differ by audience (`Production / Field Output`, `Attendance…`, `Manager Feedback`) — expected |
| D. `mergeReviewSections()` losing by name | **No** for this template (distinct section names). Still hardened to merge by `section_id` when present, else name; questions by `question_id` |
| E. Question IDs | Match across sides |
| F. Cards in DOM but hidden | Layout/clipping + progress-bar shells made content hard to see; action footer clipped |
| G. Thin lines | `.tr-section-progress` |

Fixture: `writable/appraisals-e2e/team-ui-correction/assignment-146-fixture.json`  
Diagnostic TSV: `writable/appraisals-e2e/team-ui-correction/question-contract.tsv`

---

## 3. API payload before/after

### Manager review (`team-reviews-data`)

**Backend not changed** for manager review. Payload already contained:

- `self_sections` with employee answers + evidence  
- `manager_sections` with required unanswered rating question  
- usable frozen `rating_scale` (1–10, cycle snapshot)

Frontend merge/render was corrected to show audience modes and question cards.

### Team results (`team-results-data`) summary

**Before (bug):** `published_results` counted only `status === 'published'`.  
A `locked` row (post-publication) contributed to `total` but not `published`, so Pending Ack also stayed 0 when derived from published−acked.

**After:** `AppraisalTeamResultModel::teamResultSummary` treats `published` **or** `locked` (or `published_at` set) as a published outcome, and sets `pending_ack_results` for published outcomes that are not acknowledged.

---

## 4. Team Results KPI root cause

`teamResultSummary` did not treat **locked** as a published outcome.

Live row `hrms_appraisal_final_results.id=2`:

- `status = locked`
- `published_at` set
- no acknowledgement row → pending

**Unit probe** (`writable/appraisals-e2e/team-ui-correction/kpi_probe.php`):

| Case | Published | Acknowledged | Pending Ack | Total |
|------|-----------|--------------|-------------|-------|
| locked + unacked | 1 | 0 | 1 | 1 |
| locked + acked | 1 | 1 | 0 | 1 |

UI reads `summary.pending_ack_results` when present.

---

## 5. Files changed

| File | Change |
|------|--------|
| `app/Views/Hrms/pages/appraisals/team-appraisals.php` | Manager Review layout/merge/cards/rating/footer; Team Results card height, KPI field, disclosure priority, Review Responses merge |
| `app/Models/HRMS/Appraisals/AppraisalTeamResultModel.php` | KPI: published includes locked; `pending_ack_results` |

No routes, schema, permissions, scoring, or workflow changes.

---

## 6–8. Screenshots / responsive

**Automated browser acceptance blocked** on Sign In (`http://localhost/index.php/signin?redirect=…/hrms/admin`). No session cookie available in this environment.

Screenshot targets for **your** manual pass (save under `writable/appraisals-e2e/team-ui-correction/screenshots/`):

| ID | Capture |
|----|---------|
| A | Manager Review @ 1440 |
| B | Team Results @ 1440 |
| C | Manager Review shared/employee+manager question card |
| D | Team Results with **Review Responses** opened |
| E | 1366×768 |

Until those are approved, broader Appraisals E2E remains paused per your instruction.

---

## 9. Tests passed

| Test | Result |
|------|--------|
| `php -l` AppraisalTeamResultModel | OK |
| `node --check` both embedded JS blocks | OK |
| Assignment 146 data-contract fixture | Answers + required manager Q present |
| KPI probe locked+unacked → pub 1 / pending 1 | Pass |
| KPI probe locked+acked → pub 1 / pending 0 | Pass |
| Horizontal overflow / draft save / console | **Not run** (login required) |

---

## 10. Remaining issues

1. **Owner browser confirmation required** — screenshots A–E and draft save/reload smoke.  
2. Cursor browser cannot sign in; cannot prove DOM after CSS without your session.  
3. `section_id` still null in API for this template — merge falls back to section name (works here; IDs preferred when available).  
4. Manager question type on fixture is `rating_5` while cycle scale is 1–10 — existing fail-closed scale behavior preserved; rating UI uses frozen scale when usable.

---

## Manager Review UI changes (summary)

- Equal-height left queue / right detail; sticky action dock **outside** scroll (`[data-tr-actions-dock]`).  
- Audience modes: employee-only / shared / manager-only (no fake employee column for manager-only).  
- Compact 1–10 radios + “Selected: N — label” + expandable scale guide (derived from frozen anchors; skips filler “Rating N”).  
- Goto missing question; Submit disabled while required remaining.  
- Compact header + single status banner; overflow-wrap on long text.

## Team Results UI changes (summary)

- `.ar-list { align-content:start; grid-auto-rows:max-content }` + `.ar-result-card { height:auto; align-self:start }` — no giant stretched card.  
- Default visible: profile, scores, status, manager/HR comments, recommendations.  
- Collapsed: score breakdown, letters, acknowledgement, attendance.  
- **Review Responses · N** disclosure (closed by default); section + `question_id` merge; audience-aware columns.
