# PMS Projects End-to-End Acceptance Report

Scope: the **Projects module only**, from project creation through the complete
project-specific workflow. Other PMS modules were touched only where a Project
workflow required it (global Work list, global Board, Messages channel).

---

## 1. Verdict

### CODE/WORKFLOW PASS — LIVE ITEMS REMAIN

**363 checks across 6 phases, 0 failures. Cleanup verified CLEAN.**

Projects works end to end. A project can be created, edited, staffed, planned,
worked, documented, discussed, completed and archived, and every one of those
transitions was driven through the real HTTP API against the running
application, not simulated.

Four defects were found and fixed during the run. Three of them were
data-integrity defects that no amount of static reading would have found,
because in each case the guarding code *existed and looked correct* — it simply
never executed.

The verdict is not FULL PASS for two reasons, both environmental rather than
product defects:

- **PHP 7.4.33 does not exist on this machine** (local runtime is 8.2.31). Per
  the standing instruction not to claim a pass on an unavailable runtime, the
  7.4 result is a static token scan only — clean across 189,160 tokens, but not
  an execution result.
- **The permission matrix could not be exercised at module-role level.** This
  environment contains exactly one fully provisioned PMS user. Project-level
  roles (Owner / Manager / Member / Viewer / removed / non-member) were all
  tested live and all enforce correctly; the PMS *module* role dimension
  (PMS Administrator vs PMS Member vs PMS Viewer) has only one live subject.

Neither blocks signing off Projects, but both should be closed on the target
environment before release.

---

## 2. Test Environment

| Item | Value |
|---|---|
| Application | PMS on CodeIgniter 4.1.1 |
| PHP (local) | 8.2.31 — **production target is 7.4.33, not available here** |
| MySQL | 8.0.46 |
| Databases | `project_management_db` (PMS), ERP identity DB, session DB |
| Base URL | `http://localhost/index.php/project-management` |
| Browser | Chromium via CDP, real authenticated session |
| Harness | `tests/pms/projects_e2e/` — 7 phase scripts + `lib.php` + `99_cleanup.php` |
| Baseline | Current working tree including all Prompt 1–6 remediation and all recently accepted Project patches |

### Baseline verification

Before any edit, the recently accepted Project changes were confirmed still
present in the working tree, and re-confirmed after all edits:

| Accepted change | Evidence | Status |
|---|---|---|
| Project Workspace `canOpenMessages` fix | 3 occurrences in `project-management.js` | Present |
| Project Workspace Board removal | 0 `project-full` tabs target `board`/`kanban`; live tab strip is exactly Overview, Work, Plan & Timeline, Milestones, Members, Meetings, Documents, Activity, Settings | Present |
| Open in Board routing from Project Work | `pm_board_project_id` present; live click opens the global Execution Board filtered to the project | Present |
| Project Milestones list-only | No project-level Timeline toggle rendered | Present |
| Project Meetings list-only | No project-level Calendar toggle rendered | Present |
| Project Members allocation/layout | Allocation semantics verified live, see §11 | Present |
| Project Work table/action fixes | Row actions render and resolve | Present |

Nothing from Prompts 1–6 was reverted.

### How authentication was handled

The PMS session cookie is `HttpOnly` and CDP cookie writes are blocked, so the
browser could not be handed a forged cookie. Instead the anonymous
`ci_sessions` row the browser created on its own visit was authenticated in
place. Every such session id was tracked and dropped during cleanup (3 dropped).
The legacy `?user_id=` URL bridge was confirmed **inert** in this environment —
it redirects to sign-in, which is the correct production behaviour.

---

## 3. Temporary Test Data Created

Single run, single project, everything prefixed and tracked by exact id.

| Field | Value |
|---|---|
| Prefix | `PMS-TEST-PROJECT-E2E-20260909120102` |
| Project id | **16** |
| Project code | `PMSTEST-E2E-20260909120102` |
| Baseline projects that had to survive | 1, 2, 3 |

Child records created and tracked by id:

| Table | Rows |
|---|---|
| `pm_projects` | 1 |
| `pm_project_configurations` | 1 |
| `pm_project_members` | 2 |
| `pm_project_plans` | 1 |
| `pm_work_items` | 8 |
| `pm_work_item_relationships` | 1 |
| `pm_work_item_checklists` | 1 |
| `pm_work_item_acceptance_criteria` | 1 |
| `pm_work_item_definition_of_done` | 1 |
| `pm_milestones` | 2 |
| `pm_milestone_work_items` | 1 |
| `pm_meetings` | 1 |
| `pm_meeting_attendees` | 1 |
| `pm_meeting_action_items` | 1 |
| `pm_documents` | 2 |
| `pm_comments` | 1 |
| `pm_comment_attachments` | 1 |
| `pm_message_threads` | 1 |
| `pm_message_thread_members` | 1 |
| `pm_notifications` | 2 |
| `pm_activity_logs` | 61 |
| **Total** | **92** |

Files on disk: 3 (one comment attachment, two document versions).
Forged sessions: 3.

No existing production project, user, company or team record was modified. The
only rows outside the test project that were written are the test project's own
member rows, whose project role was varied to exercise the permission matrix.

---

## 4. Projects Home / Portfolio — **FULL PASS** (with one advisory)

98 checks in this phase (shared with Create/Edit/Overview), 0 failures.

Verified live: page loads and renders real project data; Total / Active /
Blocked / Due Soon KPIs; search; preset, status, owner, priority and health
filters; reset; Cards/Table toggle; saved views (create, apply, update, delete,
default); New Project; Project Presets; clicking a project opens the correct
workspace; active navigation state; direct URL deep link; refresh persistence.

Responsive: clean at all six viewports (see §19).

**Advisory — `HOME-05b`: the KPI row ignores the active filters.** Total /
Active / Blocked / Due Soon always count every accessible project, not the
filtered set. Filter to one project and the KPIs still read the portfolio
totals. This is defensible as "portfolio KPIs" but it is not labelled that way,
so a user who filters will reasonably read the numbers as the filtered result.
Classified P2 — a label change, not a logic change.

---

## 5. Create Project — **FULL PASS**

Verified: project code, title, summary, template/preset, owner, start date, due
date, status, health, priority, configuration row, owner membership row and
default project role all persist exactly as submitted, and reload returns the
same values.

- Save reports success **only** after persistence succeeded.
- Validation errors surface with usable messages.
- A duplicate project code is refused (409).
- **Controlled validation failure leaves no orphan.** A deliberately invalid
  create was rejected and no partial `pm_projects`, `pm_project_configurations`
  or `pm_project_members` row was left behind.
- The project appears immediately in Projects home and the workspace opens.

One schema note worth recording: the preset the project was created from is
stored in `pm_project_configurations.source_preset_key`, not `template_key`.
That is correct, just non-obvious.

---

## 6. Edit Project — **FULL PASS**

Title, summary, priority, health, start and due dates and status all edit,
persist and survive reload with no stale UI values. Cancel discards. Invalid
edits are refused. Archived/closed lifecycle rules are respected — see §17.

---

## 7. Project Overview — **FULL PASS** (one fixed defect, one documented rule)

Every visible metric was reconciled against source data: progress, open work,
overdue, blocked, due in the next 7 days, time logged, meeting actions,
delivery attention, next checkpoint, readiness, project intent and recent
activity. Open Work and Open Activity links resolve. No duplicated or stale
counts. Empty states behave.

### Fixed during this run — P1: the fabricated "Kickoff planning" milestone

A project with **no milestones at all** displayed `Kickoff planning` as its
"Next milestone" — on the Projects home card, in the workspace, and from the
model. There was no such milestone. This is data misrepresentation: it invents a
checkpoint that does not exist and that the user cannot open, edit or delete.

The placeholder was hard-coded in three independent places, which is why it
survived earlier passes:

- `ProjectManagementModel::normalizeProjectRow()` — now returns `''`.
- `project-management.js` `normalizeProject()` — now falls back to `''`.
- `project-management.js` card and drawer rendering — now shows
  **"None scheduled"**, and the milestone drawer shows a proper "No milestones
  yet" empty state.

Verified live in the browser: the Line Upgrade Batch A card now reads
"Next milestone — None scheduled".

### Documented, not changed — `MS-18`: project health vs overdue milestone

Project health stayed `healthy` while one of its milestones was overdue.
Health is **author-set, not derived**. That is the current business rule and it
was left alone, but it should be a conscious product decision: today a project
can be red in reality and green on the dashboard, and nothing surfaces the
contradiction.

---

## 8. Project Work — **FULL PASS** (53 checks) with one UI-only and one missing feature

Multiple work items were created through the workspace and verified for title,
type, status, priority, assignee, dates, estimate, description, row rendering,
row click, row actions, due/overdue display and reload persistence.

Also verified: comments; comment attachments (real multipart upload and
download); checklist; acceptance criteria; Definition of Done; work item
relationships (with self-relationship refused); status change including the
completion-note requirement; invalid assignee refused; assignment to a removed
member refused.

**Project Work vs global Work is consistent** — the same item appears with the
same values in both.

**Open in Board** opens the global Execution Board filtered to this project.
Confirmed live: the click lands on `?pm_board_project_id=1#board`, the page
title becomes "Board | Project Management", the project filter is set, and 25
cards render across Backlog / To Do / In Progress / QA Review / Done.

**There is no duplicate project-specific Kanban tab.** Confirmed both statically
and in the live DOM — the workspace tab strip contains no Board or Kanban entry.

Two findings that are not failures:

- **`WORK-22` — Watchers is UI-only.** The JS renders a Watchers field, but no
  table, route or model produces watcher data. It can never show a real value.
  A companion check confirms it at least cannot display a *false* count.
- **`WORK-23` — Tags are missing entirely.** No table, no route, no UI. This is
  MISSING rather than broken; recorded so it is not mistaken for a regression.

An implementation detail worth recording: the assignee is stored denormalised on
`pm_work_items` as `owner_user_id` / `owner_name`, not `assignee_user_id`.

---

## 9. Plan & Timeline — **FULL PASS** (37 checks, shared with Milestones)

Project dates, work dates, dependency rendering, unscheduled work, filters,
timeline rows and direct links all verified. The view updates after a work item
or milestone date change. It stays scoped to this project and does not duplicate
global Planning behaviour.

---

## 10. Milestones — **FULL PASS** with one UI-only field

The intended list-only UI is what ships: **no project-level Timeline toggle**.
Milestone list renders; New Milestone, edit/open, status, health/risk, due date,
progress, linked work, detail panel, reload persistence and overdue behaviour
all verified. Milestone changes appear in Activity and stay consistent with
Planning.

**`MS-06b` — milestone owner is display-only.** The register renders an owner
slot that always says "Unassigned", because `createMilestone()` and
`updateMilestone()` accept no owner input and `pm_milestones.owner_user_id` is
never populated. The field looks like data; it is decoration. Either wire it up
or remove it — leaving it is the worst of the three options.

---

## 11. Members — **FULL PASS** (65 checks) with one selector advisory

Verified: member list, Project Owner, Assigned Teams, Avg. Project Allocation,
Add Member, person selector, Project Role, derived role access display, Manage
Teams, change role, save/reload.

**Allocation semantics are correct and the 0% → 100% display bug is gone.**
Allocations of 0%, 50% and 100% each save and re-read at exactly the submitted
value. Invalid allocations are clamped rather than rejected — recorded as
current behaviour, not a defect.

**Owner protection holds.** The project owner cannot be removed, and a member
cannot change their own role.

**Member removal is guarded by responsibility.** Removing a member who still
owns work is refused with a clear message; after the work is reassigned, the
removal succeeds. Removal is a soft `status='removed'`, and a removed member
immediately loses all project access (§18).

**`MEM-05b` — the Add Member picker lists people who are already members.**
Selecting one produces a 409 on save rather than the duplicate being filtered
out of the selector. Functionally safe, needlessly confusing. P2.

---

## 12. Meetings — **FULL PASS**

The intended list/register-only UI is what ships: **no project-level Calendar
toggle**. New Meeting, attendees, date/time, agenda, save, reopen, minutes,
decisions and follow-up actions all verified, along with reload persistence and
completed/archived lifecycle behaviour. Project association is correctly fixed
to the current project. Historical attendees are preserved.

One contract detail: meeting attendees are supplied as
`attendee_member_ids` (project member ids), not raw ERP user ids.

---

## 13. Documents — **FULL PASS** (67 checks, shared with Activity/Settings/Channel) after two fixes

Upload, detail panel, preview, download, metadata, New Version, version history,
archive, reload, authorization and missing-file behaviour all verified.
**The earlier `url()` / detail-panel failure did not return.**

### Fixed during this run — P1: document preview returned HTTP 500

`previewDocument()` called `DownloadResponse::inline()`. **That method does not
exist in CodeIgniter 4.1.1** — it arrived in 4.2 — and 4.1.1's
`DownloadResponse::buildHeaders()` hard-codes `Content-Disposition: attachment`,
so inline preview was impossible through that class. Every preview request was a
fatal error.

Rewritten to serve the file through an ordinary `Response` with an explicit
`Content-Disposition: inline`, mirroring how shared identity media is already
served in the same controller. Download was unaffected and still works.

This one matters beyond Projects: it is a concrete case of the codebase calling
a 4.2 API on a 4.1.1 install, which the local 8.2 runtime did nothing to reveal.

### Fixed during this run — P1: archived documents contradicted the project header

After archiving a document, the project header reported `document_count = 0`
while the workspace Documents tab still listed the archived document. The count
and the list disagreed on screen at the same time.

`getProjectDetail()` now filters archived documents out of the workspace
register so it agrees with the count it is displayed next to. The **global**
Documents page keeps its own status filter and still returns archived documents
by design — verified explicitly by `DOC-23e` so the two behaviours cannot drift
apart unnoticed.

One deliberate behaviour recorded: creating a document with status `active`
stores it as `draft`. `normalizeDocumentStatus()` maps the alias on purpose.

---

## 14. Activity — **FULL PASS** with one coverage gap

Activity records and displays project creation, project edit, work create and
update, milestone create and update, meeting create and update, document
activity and lifecycle changes, in correct order with readable labels. 61
activity rows were generated by this run.

**`ACT-02` — member add/remove is not journalled.** No `pm_activity_logs` row is
written with `object_type = 'member'`. Staffing changes are the one class of
project change that leaves no audit trail. Given that member changes drive
access, this is the gap most worth closing. P1 for audit completeness, though it
breaks nothing today.

---

## 15. Project Settings — **FULL PASS** after one fix

Configuration loads and saves, project-specific configuration is editable,
owner/config rules and permission gates hold, lifecycle controls work, archive
works, and reload persists.

Validation is real: a configuration with fewer than two workflow columns is
refused.

**`SET-07c` — emptying the work-item-type or meeting-type list is silently
replaced by the preset defaults.** The intended guard ("Keep at least one work
item type and meeting type") is unreachable, because normalisation refills the
empty array before validation runs. The outcome is safe — a project can never
end up with an unusable configuration, and this is asserted — but the user is
told the save succeeded when their change was discarded. That is a false success
message. P2.

### Fixed during this run — see §17 for the lifecycle guard added here.

---

## 16. Project Channel — **FULL PASS**

The Project Channel action resolves to the correct channel, which is keyed on
`(thread_type='project', source_id=<project id>)` — not a `project_id` column.
The channel is bound to exactly this project, an unrelated project's channel is
not substituted, channel membership is seeded from the project team, and a
non-member is refused (`404 Conversation not found or access denied`).

Per instruction, Messages functionality was not otherwise re-audited.

---

## 17. Project Lifecycle — **FULL PASS** after three fixes (43 checks with Permissions)

The full intended path was driven end to end: **active → completed → archived**.

| Rule | Result |
|---|---|
| Completion refused while work is open | Refused: "Project cannot be completed yet: 8 open work items" |
| Closing a work item requires a completion note | Enforced |
| Blockers clearable through the normal API | Yes |
| active → completed | Succeeds once clear |
| Completion forces progress to 100 | Yes |
| Completed project remains readable | Yes |
| Archiving an active project | Refused: "Only Completed or Cancelled projects can be archived" |
| Archiving requires a real reason | Enforced |
| completed → archived | Succeeds |
| Archived project is read-only | Enforced |
| Child records preserved by archiving | 8 work items, 2 milestones, 1 meeting, 2 documents, 2 members — **nothing deleted** |
| Archived project leaves the active portfolio | Yes |
| Archived history remains readable | Yes |

### Fixed during this run — P1: the work-item lifecycle guard never ran

Work items could be **created, updated and moved on a completed, cancelled or
archived project.**

The guard was present at all three call sites and read correctly:

```php
$project = $this->getProjectDetail($context, $projectId);
$lifecycleBlock = $this->projectLifecycleWorkMutationBlock($project);
```

But `projectLifecycleWorkMutationBlock()` reads `$project['status']`, and
`getProjectDetail()` returns the **nested** workspace payload, where the project
row sits under `$project['project']`. The top-level `status` key does not exist,
so the status resolved to `''`, never matched `completed|cancelled|archived`,
and the guard returned "allowed" every single time.

Meetings were unaffected because they use `projectLifecycleMutationBlockById()`,
which selects `status` directly. That asymmetry is exactly what the live test
exposed: meetings were blocked on a completed project and work items were not.

Fixed in the shared helper so all three call sites are repaired at once:

```php
$status = strtolower(trim((string) ($project['status'] ?? ($project['project']['status'] ?? ''))));
```

### Fixed during this run — P1: milestones and project settings had no lifecycle guard at all

Independently of the above, `createMilestone()`, `updateMilestone()` and
`saveProjectConfiguration()` had no lifecycle check whatsoever. New milestones
could be added to an archived project and a closed project's workflow could be
rewritten, even though `updateProject()` declares archived projects read-only.

All three now call `projectLifecycleMutationBlockById()`, matching meetings.

### Documented, not changed

- **`LIFE-17` — the project channel closes with the project.** After archiving,
  the channel returns 404 because `canAccessChannelSource()` excludes archived
  projects. That is current policy, but it means the discussion history of a
  finished project becomes unreachable. Worth a product decision.
- **`LIFE-18b` — archive is a one-way door.** `updateProject()` is the only
  writer of `status` and it refuses archived projects, so nothing can reopen
  them. Yet the guard message tells the user to "reopen the project". The
  message describes an action the product does not offer.

---

## 18. Project Permissions — **FULL PASS** at project-role level

Authorization is an **AND of three independent gates**, all confirmed live:
ERP module access → PMS module role → project role.

| Subject | Result |
|---|---|
| No ERP `project_management` module access | **403 at module entry.** Refused before any project logic runs |
| Non-member | Project detail returns **404 "Project not found."**; project absent from their portfolio list |
| Removed member (`status='removed'`) | Identical to non-member — access lost immediately |
| **Viewer** | Can read. Refused with a specific 403 on: edit project, create work item, add member, create milestone, create meeting, save settings, archive |
| **Project Member** (contributor) | Can create work items. Refused on: edit project, manage members, rewrite settings |
| **Project Manager** | Can edit the project, create milestones, and clears the `members.manage` gate. **Cannot escalate a member into Project Owner** — refused with "You cannot assign a project role with permissions beyond your own" |
| **PMS Administrator** | Full access |

Every refusal is a real server-side denial with a specific message, not a
missing route. The harness was hardened mid-run for exactly this reason — see
"How this was verified" below.

**IDOR:** a member row belonging to a different project cannot be edited by id.
The endpoint takes only a member id, but the model re-derives the project from
the row before authorising. Attempted edit refused 403; the target row was
unchanged.

**Backend denies what the UI denies** in every case tested.

### How this was verified — a note on test integrity

The first run of this phase reported 30 passes. Most were worthless. Several
route paths were wrong, and CodeIgniter's HTML 404 page was being counted as a
"denial", so assertions of the form *"role X cannot do Y"* were passing because
the request never reached a controller at all.

`e2e_routed()` was added to the harness: any response containing the framework's
404 page is treated as a broken test, never as a refusal. All route paths were
then corrected against `ProjectManagementRoutes.php`. The 43 passes reported now
are real denials with real messages.

### Two authorization observations worth recording

- **`PERM-26` — document read is gated by membership alone.** `getDocuments()`
  scopes to projects the user belongs to but applies no `canProject()` check, so
  a project **Viewer** can read every document in the project. Milestone,
  meeting and activity reads have the same shape. Whether this is correct
  depends on whether "Viewer" is meant to be a document-level restriction; today
  it is not one. No fix applied — this is a product decision, not a bug.
- **The admin bypass is broad.** An `erp_user_module_access.access_level` of
  `owner|admin|administrator|full` sets the permission set to `['*']`, which
  passes every downstream check including all project-role checks. Correct by
  design, but it means any test subject with that level tests nothing. This is
  why user 184 (`manager`) was used for the whole matrix.

### Live coverage limit

This environment has one fully provisioned PMS user, so the **module-role**
dimension (PMS Administrator / Project Manager / PMS Member / PMS Viewer) has a
single live subject. All project-level roles were varied on the test project's
own member row and are fully covered. Module-role separation needs a second
provisioned user on the target environment.

---

## 19. UI/UX Findings

### Functional UI blockers

**None.** No dead button, unreachable action, uncloseable dialog or broken
workflow was found in the Projects module.

### Workflow problems

| # | Finding | Severity |
|---|---|---|
| W1 | Milestone owner renders an owner slot that is permanently "Unassigned" — no input exists to set it | P1 |
| W2 | Watchers renders a field no backend can populate | P1 |
| W3 | Emptying a configuration type list reports success but silently restores the defaults — a false success message | P2 |
| W4 | Add Member picker offers people who are already members; the duplicate is refused on save instead of filtered from the list | P2 |
| W5 | Projects home KPIs count the whole portfolio while filters are applied, without saying so | P2 |
| W6 | The archived-project guard tells the user to "reopen the project"; no reopen path exists | P2 |
| W7 | Member add/remove writes no activity record | P1 (audit) |

### Responsive problems

Measured in a real browser via CDP at six viewports, on Projects home and on all
nine workspace tabs. Metric: `documentElement.scrollWidth − clientWidth`, plus
per-element clipping and off-viewport action buttons, ignoring intentionally
off-canvas drawers.

| Viewport | Projects home | Workspace (all 9 tabs) |
|---|---|---|
| 1920×1080 | Clean | Clean |
| 1536×864 | Clean | Clean |
| 1366×768 | Clean | Clean |
| 1024×768 tablet landscape | Clean | Clean; tab strip and Work table become horizontal scrollers |
| 768×1024 tablet portrait | Clean | Clean; tab strip scrolls |
| 390×844 mobile | Clean | Clean; Work table scrolls inside its wrapper |

**No horizontal body overflow at any viewport on any page.** Save, close and
primary actions remained reachable throughout. The Work table exceeds the
viewport below 1024px but scrolls inside `pm-table-wrap`, which is the intended
pattern and does not leak to the body.

**One responsive defect found and fixed.** Below ~1024px the workspace tab strip
becomes a horizontal scroller, but activating a tab did not scroll it into view.
Selecting Milestones, Members, Meetings, Documents, Activity or Settings on
tablet or mobile left the selected tab off-screen, so **no tab appeared active
at all** while the content below had changed — the UI misrepresented which tab
the user was on.

Fixed in `switchLocalTab()` by scrolling the activated tab into view within its
strip, using `scrollLeft` arithmetic rather than `scrollIntoView()` so the page
does not jump vertically. Verified live at 390px: all six previously-broken tabs
now report both `inView: true` and `active: true`. The fix is generic and
applies to every local tab group, not just this one.

### Visual polish for later

- Below 1024px the Work table needs substantial horizontal scrolling to reach
  the row action column. It works, but a stacked or priority-column layout would
  serve small screens better.
- On one initial navigation the workspace briefly rendered its
  "Unable to open this project — the project route or backend data is not
  responding correctly" panel before data arrived. It was **not reproducible**
  on reload and the panel is normally hidden, so this is recorded as an
  observation rather than a defect. Worth a glance at whether that panel is the
  default pre-fetch state, since it would read as a hard failure on a slow link.

---

## 20. Backend-only Features Found

| Feature | Evidence |
|---|---|
| **Project ownership transfer** | `transferProjectOwnership()` exists in the model, and the `project.owner.transfer` capability is granted to Project Owner and deliberately withheld from Project Manager. **No route reaches it.** Four candidate URL shapes were probed; all 404. A fully implemented, permission-modelled capability that no user can invoke |
| Project role permission matrix | `pm_project_role_permissions` carries 96 seeded grants across 25 capabilities; the UI exposes only the coarse role name |
| Document status vocabulary | `normalizeDocumentStatus()` accepts aliases (`active` → `draft`) that the UI never surfaces |

---

## 21. UI-only Features Found

| Feature | Evidence |
|---|---|
| **Watchers** | Rendered on the work item; no table, route or model produces it. Can never show real data |
| **Milestone owner** | Owner slot rendered in the milestone register; permanently "Unassigned" because no create/update path accepts an owner |

**Missing entirely (neither UI nor backend): Tags.** No table, no route, no UI.
Recorded so it is not mistaken for a regression.

---

## 22. Broken/Partial Workflows

All defects in this section were **found and fixed during this run**, then
re-verified live.

| # | Defect | Root cause | Severity |
|---|---|---|---|
| D1 | Projects with no milestones displayed a fabricated "Kickoff planning" next milestone | Placeholder hard-coded in three independent places (model + two JS render paths) | P1 — data misrepresentation |
| D2 | Document preview returned HTTP 500 | `DownloadResponse::inline()` does not exist in CodeIgniter 4.1.1 | P1 — feature entirely broken |
| D3 | Archived document still listed while the header said `document_count = 0` | Workspace register did not apply the same archived filter as the count | P1 — count and list contradicted each other on screen |
| D4 | Work items could be created, updated and moved on completed/cancelled/archived projects | Guard read `$project['status']` from `getProjectDetail()`'s nested payload, where that key does not exist — the guard silently never fired | P1 — data integrity |
| D5 | Milestones could be added and settings rewritten on a closed project | No lifecycle guard at all on `createMilestone`, `updateMilestone`, `saveProjectConfiguration` | P1 — data integrity |
| D6 | Activated workspace tab invisible below 1024px | Scrollable tab strip never scrolled the active tab into view | P2 — misleading state |

**Partial, not fixed** (product decisions, recorded in §19–21): milestone owner,
Watchers, member activity journalling, empty-config false success, archived
project channel policy, one-way archive wording.

---

## 23. Improvements Recommended Before Projects Sign-off

### P0 — blocker

**None.** No P0 remains open.

### P1 — must fix

1. **Journal member add/remove to Activity** (`ACT-02`). Staffing changes drive
   access and are currently the only project change with no audit trail.
2. **Resolve the milestone owner field.** Either accept an owner in
   `createMilestone`/`updateMilestone`, or remove the slot. A permanently
   "Unassigned" field that cannot be assigned is worse than no field.
3. **Resolve Watchers.** Same choice: implement or remove. Today it is a control
   that can never reflect reality.
4. **Decide whether Viewer should read documents.** `getDocuments()` gates on
   membership only, with no project-role check, so a Viewer reads everything.
   If that is intended, say so; if not, add the capability check.
5. **Route or remove project ownership transfer.** The model, the capability and
   the role matrix all exist; no user can reach it.

### P2 — polish later

6. Label the Projects home KPIs as portfolio-wide, or make them respect filters.
7. Filter existing members out of the Add Member picker instead of rejecting on save.
8. Make the empty-configuration case report what actually happened instead of a
   false success.
9. Fix the archived-project message that offers a "reopen" that does not exist.
10. Decide the archived-project channel policy — today the discussion history of
    a finished project becomes unreachable.
11. Improve the Work table below 1024px so the row action column does not require
    long horizontal scrolling.

---

## 24. Cleanup Result

Cleanup deletes **only** the exact ids tracked during the run. No date-based or
broad-condition deletes were used anywhere.

```
=== rows deleted ===                          TOTAL 92
  pm_activity_logs                61      pm_work_items                    8
  pm_documents                     2      pm_milestones                    2
  pm_project_members               2      pm_notifications                 2
  pm_meetings                      1      pm_meeting_attendees             1
  pm_meeting_action_items          1      pm_milestone_work_items          1
  pm_comments                      1      pm_comment_attachments           1
  pm_work_item_checklists          1      pm_work_item_relationships       1
  pm_work_item_acceptance_criteria 1      pm_work_item_definition_of_done  1
  pm_project_configurations        1      pm_project_plans                 1
  pm_message_threads               1      pm_message_thread_members        1
  pm_projects                      1
  forged sessions dropped          3      files removed from disk          3
```

### Verification against the pre-test snapshot

| Check | Result |
|---|---|
| Every `pm_` table matches its pre-test row count | **Yes** |
| Temporary project code absent | Yes |
| Temporary project title absent | Yes |
| Temporary project row absent | Yes |
| Surviving projects | 1, 2, 3 (baseline 1, 2, 3) |
| Orphan rows referencing the deleted project | **None** |
| `files/` count | 414 before, 414 after |
| `writable/uploads` count | 32 before, 32 after |

**Residual records: none.** Nothing was intentionally retained — the activity
rows for the test project were removed along with it, since they referenced a
project that no longer exists.

### CLEAN

One earlier iteration reported drift from an untracked `pm_message_reactions`
row. The cause was that the project channel keys on `(thread_type, source_id)`
rather than a `project_id` column, so the channel and its children were not
being tracked. Cleanup now resolves the thread by its real key and removes all
nine child tables plus the thread itself, ordered so `last_message_id` does not
block the delete. Subsequent runs report CLEAN with zero drift.

---

## 25. Projects Module Final Status

| Area | UI | Backend | DB | Permissions | Workflow | Verdict |
|---|---|---|---|---|---|---|
| Projects Home | Pass | Pass | Pass | Pass | Pass | **FULL PASS** (KPI label advisory) |
| Create Project | Pass | Pass | Pass | Pass | Pass | **FULL PASS** |
| Edit Project | Pass | Pass | Pass | Pass | Pass | **FULL PASS** |
| Overview | Pass (fixed) | Pass (fixed) | Pass | Pass | Pass | **FULL PASS** after D1 |
| Work | Pass | Pass (fixed) | Pass | Pass | Pass | **FULL PASS** after D4; Watchers UI-only, Tags missing |
| Plan & Timeline | Pass | Pass | Pass | Pass | Pass | **FULL PASS** |
| Milestones | Partial | Pass (fixed) | Pass | Pass | Pass | **PARTIAL** — owner is UI-only |
| Members | Pass | Pass | Pass | Pass | Pass | **FULL PASS** (picker advisory) |
| Meetings | Pass | Pass | Pass | Pass | Pass | **FULL PASS** |
| Documents | Pass | Pass (fixed) | Pass | Membership-only read | Pass | **FULL PASS** after D2, D3 |
| Activity | Pass | Partial | Pass | Pass | Pass | **PARTIAL** — no member events |
| Settings | Pass | Pass (fixed) | Pass | Pass | Partial | **PARTIAL** — false success on empty type list |
| Project Channel | Pass | Pass | Pass | Pass | Pass | **FULL PASS** |
| Lifecycle | Pass | Pass (fixed) | Pass | Pass | Pass | **FULL PASS** after D4, D5 |
| Permissions | Pass | Pass | Pass | Pass | Pass | **FULL PASS** at project-role level |
| Responsive | Pass (fixed) | — | — | — | Pass | **FULL PASS** after D6 |

### Changed files

| File | Change |
|---|---|
| `app/Models/ProjectManagement/ProjectManagementModel.php` | D1 next-milestone fallback; D3 archived documents excluded from the workspace register; D4 lifecycle guard reads the nested payload shape; D5 lifecycle guards added to milestone create/update and `saveProjectConfiguration` |
| `API/V1/ProjectManagement/ProjectManagementApiController.php` | D2 `previewDocument()` rewritten for CodeIgniter 4.1.1 |
| `ProjectManagementAssets/js/project-management.js` | D1 client-side fallback, "None scheduled", milestone empty state; D6 active tab scrolled into view |
| `tests/pms/projects_e2e/*` | New 7-phase harness, cleanup, PHP 7.4 scan |

`php -l` clean on both PHP files. `node --check` clean on the JS bundle.
PHP 7.4 token scan clean across 189,160 tokens — no PHP 8.0+ syntax.

**No SQL patch was required.** Every fix is code-level; no stored data needed
reconciliation.

---

## 26. Recommended Next Action

**Projects is clean enough to sign off, with five P1 items to close first.**

The module works end to end and the database and storage are verified clean. The
five P1 items in §23 are all small and bounded — two are "implement or remove"
decisions on fields that currently cannot work (milestone owner, Watchers), one
is an audit gap (member events), one is a product decision (Viewer document
access), and one is a missing route for code that already exists (ownership
transfer). None requires redesign.

Before marking Projects complete:

1. Close the five P1 items in §23.
2. Run the harness on **PHP 7.4.33** on the target environment:
   `php tests/pms/projects_e2e/01_snapshot.php` through `07_`, then `99_cleanup.php`.
   Expect 363 passes and CLEAN.
3. Provision a **second PMS user** with a different module role so the
   PMS Administrator / Member / Viewer dimension can be exercised live, then
   re-run phase 07.

Once those three are done, Projects can be marked complete and **Work module
manual acceptance** can begin.

---

### Stopping here

Per the stop condition: Work module testing has not been started, no further
broad PMS audit was performed, and no features were added. Awaiting review.
