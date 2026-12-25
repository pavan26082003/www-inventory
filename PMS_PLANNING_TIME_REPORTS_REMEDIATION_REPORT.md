# PMS Planning, Timesheets & Reports — Data Semantics and Completeness

**Prompt 4 remediation report**

| | |
|---|---|
| Scope | Planning (Overview, Calendar, Timeline, Milestones), Timesheets, Planned vs Actual, Reports |
| Baseline | PMS source containing all accepted Prompt 1, 2 and 3 changes |
| Target runtime | PHP 7.4.33 / CodeIgniter 4 / MySQL |
| Regression suite | `tests/pms/planning_time_reports/run_planning_time_reports_remediation.php` |
| Result | **102 passed, 0 failed, 1 skipped** (data-dependent skip, see Tests) |
| Verdict | **CODE PASS — LIVE ACCEPTANCE PENDING** |

No feature was added and no working page was redesigned. Planning still has exactly four pages, Timesheets was not rebuilt, and no new report type was introduced. Backend authorization remains authoritative and no permission was widened — one was narrowed.

---

## 1. Changed Files

### Modified

| File | Why it changed |
|---|---|
| `app/Config/ProjectManagement_Database.php` | Expose the configured PMS DB session timezone to PHP via a `timezone()` helper. |
| `app/Models/ProjectManagement/ProjectManagementBaseModel.php` | `now()` / `today()` now run on the PMS database clock instead of the ERP application clock. |
| `app/Models/ProjectManagement/ProjectManagementModel.php` | Archived-project scoping, hero window and status semantics, reports permission gate, fail-closed brand context, milestone status matching, workload grouping, approved-only actual effort, planned-vs-actual columns, timesheet transactions, draft privacy, truncation metadata. |
| `app/Models/ProjectManagement/ProjectManagementCalendarModel.php` | Exclude archived projects from the calendar scope. |
| `app/Models/ProjectManagement/ProjectManagementTimelineModel.php` | Exclude archived projects; always include unscheduled work; disclose project/row/warning caps; stop filter dropdowns collapsing. |
| `app/Controllers/ProjectManagement/ProjectManagementBaseController.php` | Register the Planning Overview page and place it in the Planning navigation group. |
| `API/V1/ProjectManagement/ProjectManagementApiController.php` | Return the new truncation metadata for milestones and timesheets. |
| `app/Views/ProjectManagement/pages/planning.php` | Robust root resolution, correct window label, no double-counted attention, no client re-slicing of server-limited lists. |
| `app/Views/ProjectManagement/pages/calendar.php` | Register page teardown. |
| `app/Views/ProjectManagement/pages/timeline.php` | Truncation notices, dependency KPI with hidden-edge note, page teardown. |
| `app/Views/ProjectManagement/pages/milestones.php` | Truncation notice, CSV hardening, page teardown. |
| `app/Views/ProjectManagement/pages/timesheets.php` | Week navigation bar, server-side filtering, server-authoritative totals, truncation notice, complete export, CSV hardening. |
| `app/Views/ProjectManagement/pages/reports.php` | Planned-vs-actual columns on Project Health, column totals row, truncation notice, CSV hardening. |

### Added

| File | Purpose |
|---|---|
| `Databases/Patches/PMS_Approved_Actual_Effort_Reconciliation_Patch.sql` | One-off backfill of `pm_work_items.logged_minutes` to the approved-only rule. |
| `tests/pms/planning_time_reports/run_planning_time_reports_remediation.php` | PLAN / TIME / REPORT / EXPORT / LEAK regression suite for this prompt. |

---

## 2. SQL Patches

**One patch. One column. No schema change.**

`Databases/Patches/PMS_Approved_Actual_Effort_Reconciliation_Patch.sql`

`pm_work_items.logged_minutes` is the denormalized "actual effort" value shown on the work-item Time tab and consumed by the planned-vs-actual comparison. Before this prompt it was recomputed with the predicate `status <> 'rejected'`, so unreviewed **draft** and unapproved **submitted** time counted as actual effort. The predicate is now `status = 'approved'`.

The application only recomputes a work item's total when one of *its own* timesheet rows is written, so rows never touched again would keep the old inflated value forever. The patch performs the one-off backfill.

The patch is structured as: snapshot (step 0) → two informational preflights (steps 1–2) → apply (step 3) → verify (step 4) → documented rollback (step 5). It is idempotent because it recomputes from `pm_timesheets` on every run, and matching is on `(work_item_id, brand_id)` so brand isolation is preserved.

**Applied locally.** Preflight found 4 drifting work items totalling 185 minutes of stored actual effort with zero approved timesheet minutes behind them (seed data with no timesheet rows at all). After apply, the step 4 verification query returns **zero rows**. The snapshot table `pm_work_items_logged_minutes_backup_p4` is retained for rollback and should be dropped once the result is accepted on the target environment.

Step 2 of the patch deliberately reports how much unapproved time will stop counting as actual effort before you apply it. That time is not deleted — it stays fully visible in the Timesheets register under its own status, and approving it restores its contribution.

---

## 3. Confirmed Defects and Fixes

Each item below was reproduced before it was changed. Fixes are the smallest change that removes the root cause.

### 3.1 Planning

**P4-01 — The Planning Overview page was unreachable.**
`app/Views/ProjectManagement/pages/planning.php` existed and worked, but the `planning` slug was absent from `$pmPages` and from the Planning navigation group, so there was no way to open it and a direct request was rejected as an unknown page.
*Fix:* registered the slug with its permission set and added it as the first entry in the Planning group. The group is now exactly Overview, Calendar, Timeline, Milestones.

**P4-02 — PHP and MySQL disagreed about what day it is.**
The ERP application timezone is `America/Chicago`; the PMS database session runs at `+05:30`. Every date window built in PHP (`today()`, `now()`) was therefore computed against a clock up to 11.5 hours behind the one used by the SQL that filtered the same window with `CURDATE()`. Around the day boundary, "today" and "this week" meant two different things inside a single request, and timesheet dates could be validated against the wrong day.
*Fix:* `ProjectManagementBaseModel::pmsClock()` resolves the configured PMS database timezone once and `now()` / `today()` format against it. The ERP-wide default timezone is untouched — only PMS date arithmetic moved onto the PMS database clock. Verified by asserting `today() === CURDATE()` and `now()` within two seconds of `NOW()`.

**P4-03 — Archived projects leaked into forward-looking Planning surfaces.**
Archived projects appeared in Overview counters, on the Calendar, on the Timeline and in Reports, inflating "active", "due this week" and "at risk" figures with work nobody is doing.
*Fix:* added `activePlanningProjectIds()` and applied it to Overview, Calendar, Timeline and Reports. Prompt 2's historical-readability contract is deliberately preserved: `getReadableProjectIds()` still returns archived projects, so history, drill-through and existing links keep working. A regression case asserts both halves — archived projects disappear from all four Planning surfaces *and* remain readable.

**P4-04 — Overview hero used three different definitions of the same window and one case-sensitive status test.**
`active_projects` compared `status` case-sensitively, so any row stored as `Active` was silently missed. `at_risk_projects` counted completed, cancelled and archived projects. `due_this_week` used `DATE_ADD(CURDATE(), INTERVAL 7 DAY)`, an eight-day span, while the UI label said seven days.
*Fix:* status comparisons are now `LOWER(TRIM(COALESCE(status,'')))`; at-risk excludes terminal and archived projects; the window is `BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 6 DAY)` and the client label is driven by the server-supplied `end_date` so the number and the caption can no longer drift apart.

**P4-05 — Unscheduled work was silently dropped from the portfolio Timeline.**
Work items with no dates were only fetched when a single project was selected. In the portfolio view they vanished from the rows *and* from the `unscheduled_count` KPI, so the page reported zero unscheduled work while unscheduled work existed.
*Fix:* the timeline query always includes unscheduled work; the KPI now reflects it.

**P4-06 — Silent clipping across four surfaces.**
Timeline capped at 150 projects, 800 rows and 300 warnings; Milestones at 250 rows; Timesheets at 250 rows; Reports at 500 rows. None of these caps were disclosed, so a truncated page was indistinguishable from a complete one and every KPI computed over it was quietly wrong.
*Fix:* each surface now returns `row_limit` / `total` / `returned` / `truncated` metadata (Timeline additionally returns project and warning cap metadata), the API forwards it, and each view renders an explicit notice when a cap is hit. The Timeline also surfaces `hidden_dependency_count` so dependency edges dropped because an endpoint fell outside the visible range are stated rather than merely absent.

**P4-07 — Timeline filter dropdowns collapsed to the current selection.**
Status and priority options were built from the *post-filter* result set, so selecting a status left that status as the only option and the user could not get back without reloading the page.
*Fix:* option lists are built from the pre-filter rows.

**P4-08 — Planning Overview client-side issues.**
The page resolved its root element via `document.currentScript`, which is `null` when the script re-executes after async navigation; it re-sliced work and milestone lists that the server had already limited, hiding rows with no indication; and it recomputed "attention" in a way that double-counted items the server had already de-duplicated into `decisions_required`.
*Fix:* root resolution by `data-pm-page-root` selector, client re-slicing removed in favour of the disclosed server limit, and the server's de-duplicated `decisions_required` used directly. Panel subtitles now say what the list is ("Top-ranked exceptions only").

### 3.2 Timesheets

**P4-09 — Unapproved time counted as official actual effort.** *(the central defect of this prompt)*
`refreshWorkItemLoggedMinutes()` summed timesheet minutes with `status <> 'rejected'`, so a draft that nobody had even submitted immediately increased the work item's logged effort. The same shortcut appeared in the report summary's `total_logged_minutes` and in the workload report's `logged_hours`.
*Fix:* all three now use `LOWER(TRIM(COALESCE(status,''))) = 'approved'`. A regression case asserts no actual-effort sum anywhere still uses the `<> 'rejected'` shortcut, and the lifecycle test proves draft time contributes 0, submitted time contributes 0, and only approval moves the number.

**P4-10 — Timesheet writes were not atomic.**
Create, update, submit and review each performed several dependent writes (the entry, the work-item rollup, notifications) with no transaction, so a mid-sequence failure left the entry and its rollup disagreeing.
*Fix:* all four are wrapped in `beginTransaction()` / `commit()`, with rollback on the failure paths.

**P4-11 — Other people's drafts were readable.**
Any user holding `timesheets.view` could read unsubmitted draft entries, including their notes, in both the register and the summary. A draft is private working state until submitted.
*Fix:* `getTimesheets()` and `getTimesheetSummary()` restrict `draft` rows to their author. Submitted, approved and rejected entries are unaffected.

**P4-12 — There was no way to choose a week, and the totals were wrong when you filtered.**
The page always rendered the server's default period with no week control. Filters were applied client-side over the capped 250-row page, so the KPI totals described the visible slice while claiming to describe the week.
*Fix:* a Prev / This week / Next bar was added, the selected week persists in the URL, and date, project and status filters now round-trip to the server so the query — not the browser — decides the row set. KPIs use the server's `summary`. Where a genuinely local filter is active (free-text search), the page falls back to summing visible rows and says so rather than presenting a partial figure as the weekly total.

**P4-13 — Export exported the visible page, not the data.**
The CSV was generated from the same capped 250 rows on screen, so an export of a busy week silently omitted entries.
*Fix:* the export path sets an `export` flag that raises the model ceiling to 5000 rows, separate from the 250-row screen cap, and the export includes totals.

**P4-14 — CSV formula injection.**
Exports wrote cell values verbatim, so a note beginning `=`, `+`, `-` or `@` executed as a formula when the file was opened in a spreadsheet.
*Fix:* leading formula characters are neutralized with a prefixed tab in the Timesheets, Milestones and Reports exports.

**P4-15 — Self-review controls were rendered on your own entries.**
`reviewTimesheet()` correctly refused self-review, but `can_review` was not gated on `is_own`, so the UI offered Approve / Reject buttons that always failed.
*Fix:* `can_review` is gated on `!is_own`. The backend guard is unchanged and remains authoritative — the regression suite asserts both layers independently.

Verified as already correct and left alone: forged `work_item_id`, `project_id`, timesheet id and review-target references are all rejected with specific errors; zero and negative hours are rejected; fractional hours convert exactly (0.1h → 6, 0.25h → 15, 1.5h → 90, 7.75h → 465, 8.25h → 495) and `minutes` is an integer column, so there is no float drift; editing is limited to draft/rejected, submitting to draft/rejected, and reviewing to submitted.

### 3.3 Planned vs Actual

**P4-16 — The comparison did not exist.**
No surface put a planned estimate next to an actual.
*Fix:* the Project Health report now carries `planned_hours`, `approved_actual_hours` and `variance_hours`, computed per project from `estimateTextMinutes()` on the planned side and approved timesheet minutes on the actual side. Variance is rendered red when over and green when under.

**Story points are not converted to hours.** `estimateTextMinutes()` returns 0 for point-based estimates, which is asserted directly (`'5 pts'` → 0, `'8 story points'` → 0, while `'4h'` → 240 and `'2d'` → 960). Because a project can mix point-estimated and time-estimated items, a point-only item would otherwise silently depress the planned figure and manufacture a false overrun — so each row also reports `planned_unestimated_items` and a `planned_is_partial` flag, and the planned side is marked partial rather than presented as complete.

### 3.4 Reports

All eight currently enabled reports were audited: Project Health, Delayed Work, Milestone Progress, Workload Summary, Starting Preset Usage, Completed vs Pending, Timesheet Summary, Blocked Work. No report type was added or removed.

**P4-17 — Reports data was reachable without the reports permission.**
`getReports()` had no model-level permission gate. The page was gated, but a direct API call from a session holding only `project_management.access` returned full report data.
*Fix:* `getReports()` enforces `project_management.reports.view` itself. This narrows access; nothing was broadened.

**P4-18 — Brand context fell back instead of failing closed.**
`brandId()` in this model resolved to a fallback when the brand context could not be determined, unlike its siblings.
*Fix:* it now throws, matching the fail-closed behaviour of the other PMS models.

**P4-19 — The milestone status filter never matched anything.**
Statuses are stored underscore-separated (`in_progress`) but the filter compared `LOWER(m.status) = ?` against space-separated input, so filtering Milestone Progress by "in progress" always returned an empty report.
*Fix:* the comparison normalizes both sides (`REPLACE(LOWER(TRIM(m.status)), ' ', '_')`).

**P4-20 — Workload attributed the same time to several rows.**
Two independent bugs compounded. Minutes were indexed by both user id and display name, and the SQL grouped by `(owner_user_id, owner_name)` — so a person whose denormalized `owner_name` differed between work items was split into several rows, and *each* row then claimed that person's entire logged time. The lifecycle test caught this: 195 approved minutes were reported as 585.
*Fix:* minutes are indexed once per identity, and the query groups by a single identity key — user id where present, lower-cased name only for unassigned rows — with a representative display name selected per group. The lifecycle test now reports exactly 195.

**P4-21 — Reports had no totals and no truncation state.**
*Fix:* a column totals row sums the numeric columns for which a total is meaningful, and a notice appears when the 500-row cap is reached.

### 3.5 Cross-cutting

**P4-22 — Planning pages leaked listeners across navigation.**
Calendar, Timeline and Milestones bound global `resize` handlers, timers and — for Milestones — a `pm:milestone-changed` listener and a `MutationObserver`, none of which were released on page change. This is the same class of defect fixed for Messages in Prompt 3.
*Fix:* each page registers a teardown with the Prompt 3 `PM.registerPageTeardown()` registry.

---

## 4. Tests

`php tests/pms/planning_time_reports/run_planning_time_reports_remediation.php`

**102 passed, 0 failed.**

| Group | Coverage |
|---|---|
| PLAN-01 | PMS PHP clock equals PMS SQL clock; ERP default timezone untouched |
| PLAN-02 | Planning navigation is exactly the four pages; each is registered and has a view |
| PLAN-03 | Overview hero reads real data; one consistent 7-day inclusive window; de-duplicated decisions |
| PLAN-04 | Archived project disappears from Overview, Timeline, Calendar, Milestones and Reports, yet stays readable for history |
| PLAN-05 | Unscheduled work is included in the portfolio timeline and counted |
| PLAN-06 | Timeline (project/row/warning), Milestones, Timesheets and Reports all disclose their caps |
| PLAN-07 | Timeline status options survive applying a status filter |
| REPORT-01…03 | Reports permission gate; brand context fails closed; project scoping |
| REPORT-04 | Planned vs actual present and correct; story points never become hours |
| REPORT-05 | Approved-only actual effort in the work-item rollup, report summary and workload; no `<> rejected` shortcut remains; no double-indexing |
| TIME-01…07 | Self-review blocked in capability and mutation; transactional writes; draft privacy and state separation; exact fractional hours; forged references rejected; zero/negative rejected; export ceiling above the screen cap |
| TIME-08 | Full lifecycle: log → draft privacy → edit → submit → self-review refused → reject → revise → resubmit → approve → actual effort → weekly summary separation → planned vs actual → workload attribution → cleanup |
| EXPORT-01 | CSV formula injection neutralized in all three exports |
| LEAK-01 | Calendar, Timeline and Milestones register teardown; Planning resolves its root by selector |

`TIME-08` is the end-to-end case worth reading: it logs 2.5h as a draft (stored as exactly 150 minutes), proves a second user cannot see it, edits it to 3.25h (195 minutes), submits it, confirms it can no longer be edited, confirms the author cannot approve their own entry, has a different user reject it, revises it back to draft with review fields cleared, resubmits, approves, and then asserts that `logged_minutes` becomes exactly 195, that the weekly summary separates the four states, that planned-vs-actual reports planned 2h / actual 3.25h / variance 1.25h, and that workload attributes 195 minutes once. It removes its own rows afterwards.

**One skip:** `PLAN-07` skips when the current 7-day window contains fewer than two distinct work statuses, which is the case in this dataset. The underlying fix is also covered statically. This needs a re-run against data with a wider status spread.

**Lint:** all 13 modified PHP files pass `php -l`. The changes use no syntax or standard-library function newer than PHP 7.4.

---

## 5. Remaining Live Verification

Static and model-level verification is complete. The following require an authenticated multi-user browser session and are not claimable from this environment:

1. **Multi-user timesheet approval over HTTP.** The lifecycle is proven at the model layer with two distinct user contexts. The same sequence through the UI — author submits, manager approves in another session — needs a live pass, including confirming the Approve/Reject controls are absent on your own entries rather than merely non-functional.
2. **Week navigation.** Prev / This week / Next, URL persistence, and the KPI totals matching the register for the selected week.
3. **Truncation notices at real volume.** The metadata is asserted, but no surface in this dataset actually exceeds its cap. Needs a project large enough to trip the Timeline 150-project / 800-row / 300-warning caps, the 250-row Milestones and Timesheets caps and the 500-row Reports cap.
4. **CSV exports opened in Excel and LibreOffice.** Confirm completeness beyond 250 rows and that the injection guard neutralizes formulas without corrupting legitimate values such as negative variances.
5. **Reports permission negative test over HTTP.** Direct API call with a session lacking `project_management.reports.view` should be refused. Verified at the model layer.
6. **Day-boundary behaviour observed live.** Load Planning within an hour either side of local midnight and confirm "today" and the 7-day window agree between the hero, the Calendar and the Timeline.
7. **The SQL patch on the target environment.** Run step 1 and step 2 preflights and review them with the delivery owner before applying. On a live database, step 2 will list real logged time that stops counting as actual effort until it is approved — that is the intended behaviour, but it will visibly move numbers and should be an expected change, not a surprise. Drop the snapshot table only after acceptance.
8. **PHP 7.4.33 runtime.** Both local PHP binaries report 8.2.31, so only static 7.4 compatibility is claimed. Exact runtime verification remains deferred to Prompt 6, consistent with Prompt 3.

---

## 6. Remaining Issues

Open items in this prompt's scope, deliberately not changed:

1. **Planned effort is only as good as the estimate text.** `estimateTextMinutes()` parses free text (`4h`, `2d`, `90m`). A project whose items are estimated in points, or not estimated, reports a partial planned figure. This is disclosed per row via `planned_unestimated_items` and `planned_is_partial` rather than hidden, but a structured estimate field would be the real fix and that is a feature, not remediation.
2. **The 500-row report cap is not paginated.** It is now disclosed, but a report that exceeds it cannot be read past the first 500 rows except by narrowing filters. Pagination is a change in shape and out of scope.
3. **`logged_minutes` remains denormalized.** It is now correct and reconciled, but it is still a cached sum maintained by application code. Any future write path that touches `pm_timesheets` without calling `refreshWorkItemLoggedMinutes()` will drift again. The patch is re-runnable and is the reconciliation tool if that happens.
4. **Timesheet free-text search is still client-side** over the returned rows. When it is active the page states that the totals cover visible rows only, so nothing is misrepresented, but a search across a truncated register does not search the whole week.
5. **Application timezone is `America/Chicago`** for the wider ERP. PMS date arithmetic is now aligned with the PMS database clock, which closes the day-boundary defect inside this module, but the broader mismatch raised in Prompt 3 is unchanged and is still worth settling at deployment.

---

## 7. Final Verdict

**Prompt 4 is CODE PASS — LIVE ACCEPTANCE PENDING.**

Every confirmed defect is closed with the narrowest fix that removes its cause, and the regression suite runs clean at 102 passed / 0 failed.

Three of the defects were more than edge cases. The Planning Overview page was unreachable — the code existed but nothing routed to it. Official actual effort counted unapproved draft time, so a person could inflate a project's recorded effort without any manager ever seeing the entry; that one required the SQL backfill because the stored values would not have self-corrected. And the workload report attributed one person's logged time once per name variant, reporting 585 minutes for 195 — a defect the end-to-end lifecycle test caught only after the more obvious double-indexing bug had already been fixed.

The remaining changes are about honesty of the data rather than breakage: four surfaces that clipped rows without saying so now say so; the hero's counters, its window and its caption now agree; archived projects no longer pad forward-looking numbers while remaining readable for history; and the timesheet page can no longer present the totals of a truncated page as the totals of a week.

Constraints held. Planning has exactly Overview, Calendar, Timeline and Milestones. Timesheets was fixed, not rebuilt. No report type was added. Story points are never converted into hours. One permission changed and it was narrowed — Reports now enforces its own view permission at the model layer. One SQL patch was added and applied locally, with preflight, idempotency and rollback documented; step 4 verification returns zero rows.

Outstanding work is verification rather than code: authenticated multi-user HTTP testing, cap disclosure at real volume, and exact PHP 7.4.33 runtime confirmation deferred to Prompt 6.

**STOP.** Prompt 5 has not been started.
