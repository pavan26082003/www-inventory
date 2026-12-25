# PMS Core Execution Remediation Report

**Prompt:** 2 — Core Project Execution: Projects, Work, Dependencies, Teams, Permissions  
**Date:** 2026-09-07  
**Mode:** Inspect → confirm → smallest safe fix → regression (static) → report → **STOP**  
**Runtime target:** PHP 7.4.33  
**Baseline:** Prompt 1 CODE PASS — FINAL LIVE ACCEPTANCE PENDING (not overwritten)

---

## Verdict

**CODE PASS — LIVE ACCEPTANCE PENDING**

Confirmed P0/P1 defects in member/team mutations, relationship SQL, assignee validation, closed-project work edits, capacity fake defaults, permission read-time writes, non-atomic role saves, and archive historical readability were fixed in code.  
Follow-up closed ASSGN-04 (scoping verified, no code change) and legacy soft-delete archives (local DB clean; optional incremental repair patch added).  
Required live regression matrix items remain for Prompt 6 Final Release Acceptance.

---

## Changed Files

| File | Change |
|------|--------|
| `app/Models/ProjectManagement/ProjectManagementModel.php` | beginTransaction fix; assignee AND-match + ERP/people gates; lifecycle work locks; archive=status not soft-delete; capacity unset (no 40h invent); permission read-only; atomic role saves; createTeam txn; channel sync hooks; active project list filters |
| `app/Models/ProjectManagement/ProjectManagementWorkItemRelationshipModel.php` | Fixed literal `\\n` SQL; createRelationship transactional |
| `app/Models/ProjectManagement/ProjectManagementMessagingModel.php` | `syncSourceChannelMembers()`; exclude `completed` from active project channels |
| `app/Views/ProjectManagement/pages/teams.php` | Capacity UI: no fake 40h default messaging; unset-capacity notice |
| `Databases/Patches/PMS_Legacy_Archive_Historical_Readability_Patch.sql` | **Added** (follow-up) — repair legacy soft-delete archives |
| `PMS_CORE_EXECUTION_REMEDIATION_REPORT.md` | Updated with ASSGN-04 close + legacy archive inspection |

## SQL Patches

| Patch | Purpose |
|-------|---------|
| `Databases/Patches/PMS_Legacy_Archive_Historical_Readability_Patch.sql` | Idempotent repair for legacy soft-delete archives → `status='archived'`, `deleted_at=NULL` |

Local AMPPS inspection (2026-09-07): **0** soft-deleted project rows — patch is a no-op here; retain for other environments.
---

## Projects

### Defects confirmed

1. **ARCH-01** — `archiveProject` soft-deleted via `deleted_at`, making historical project detail/lists unreadable.  
2. **LIST-01** — Archived (and for lookups, closed) projects could remain in operational project pickers.  
3. **PROJ-01** — Completed/cancelled/archived projects still allowed work-item create/update/move.

### Root cause

Archive conflated with soft-delete; work mutations gated only on `deleted_at` / permissions, not lifecycle status.

### Fix

- Archive sets `status='archived'` (keeps `deleted_at` null) so detail remains readable to permitted users.  
- Default `getProjects` excludes `archived`; lookups use `active_only` (also excludes completed/cancelled).  
- `updateProject` rejects edits on archived projects.  
- Work create/update/move blocked when project status is completed/cancelled/archived.

### Tests

| Test | Result |
|------|--------|
| Archive does not set `deleted_at` | STATIC PASS |
| Archived project remains `getProjectDetail`-eligible (`deleted_at IS NULL`) | STATIC PASS |
| Work mutation blocked on closed lifecycle | STATIC PASS |
| Live complete→archive→planning/reports/docs/channel | **STATIC PASS — LIVE REQUIRED** |

### Remaining verification

COMPLETE-01 live end-to-end on a populated project (Prompt 6).

---

## Members & Roles

### Defects confirmed

1. **MEM-01 / TEAM-TXN-01** — `$this->begin()` undefined → remove member / team archive / team remove / team assign-unlink always failed.  
2. Owner protection / create+owner member paths were already correct (no change).

### Root cause

PMS BaseModel exposes `beginTransaction()` only; team/member mutations called non-existent `begin()`.

### Fix

Replaced all broken calls with `beginTransaction()`. Eager project-channel membership sync after project member removal.

### Tests

| Test | Result |
|------|--------|
| `beginTransaction` present at former `begin()` sites | PASS (syntax + grep) |
| Remove member transaction starts | STATIC PASS |
| Live add/remove/role change/reload | **STATIC PASS — LIVE REQUIRED** (PROJECT-01) |

---

## Work Management

### Defects confirmed

1. **PROJ-01** — closed project work still editable (fixed above).  
2. List/Board/My Work agreement — no confirmed code defect forcing divergence beyond scope/permission differences (suspected only).

### Fix

Lifecycle gate on create/update/move.

### Tests

| Test | Result |
|------|--------|
| WORK-01 full create→assign→status→comment→file→checklist→tag→watcher across List/Board/My Work | **STATIC PASS — LIVE REQUIRED** |

---

## Assignee Validation

### Defects confirmed

1. **ASSGN-01** — Empty member roster accepted forged assignee IDs/names.  
2. **ASSGN-02** — Inactive people / inactive ERP users remained assignable.  
3. **ASSGN-03** — Multi-key assignee payload matched with OR (first hit wins).

### Root cause

Fallback path treated empty roster as unconstrained; assignable filter lacked people/ERP status; key matching was disjunctive.

### Fix

- Any assignee hint with empty assignable roster → reject.  
- Assignable requires active project member + active role + `can_login` + active `people.status` + active `erp_users.status` (when ERP DB available).  
- All supplied keys must agree on one member; ambiguous name collisions rejected.

### ASSGN-04 — CLOSED (no code change)

**Concern:** Historical `owner_user_id` may remain on work items after member removal; report feared My Work could expose inaccessible projects via that field.

**Required behavior (verified):**

| Rule | Result |
|------|--------|
| Historical assignee name/id may remain for audit | YES — fields are not erased on member removal |
| Removed member loses project access immediately | YES — membership row status becomes `removed`; `canProject` / effective permissions require active membership (unless portfolio/`projects.manage` / admin) |
| My Work must not expose inaccessible project data merely because `owner_user_id` matches | YES — see code path below |

**Exact My Work access path** (`getMyProjectWork`):

1. Load projects only from **active** `project_members` joined to non-deleted projects (`pm.status = 'active'`).  
2. If that membership set is empty → return empty payload immediately.  
3. Call `getWorkItems` (already scoped by `getDashboardProjectScope` + `canProject(..., 'work_items.view')`).  
4. Keep a work row only if `project_id` is in the **active membership** map (`projectIdMap`).  
5. Then additionally require `is_assigned_to_current_user` (owner **or** selected team participant).

So a removed member is absent from step 1 → cannot reach steps 4–5 for that project. Stale `owner_user_id` alone cannot reopen My Work visibility.

**Work-item readers** (`getWorkItems` / `getWorkItemDetail`):

- Explicit `project_id` requires `canProject(..., 'work_items.view')`.  
- Brand-wide list uses readable project ids from scope, each re-checked with `canProject`.  
- Detail is `getWorkItems(..., id)` — same gate.  
- Portfolio/`projects.manage` users may still read company projects by design; that is module permission, not a stale-assignee leak.

**Conclusion:** ASSGN-04 is an intentional denormalized history field, not an access bug. Closed without clearing assignee columns.

### Tests

| Case | Result |
|------|--------|
| Valid active project member | STATIC PASS (logic) |
| Inactive ERP / inactive person | STATIC PASS (filtered out) |
| Non-member / cross-brand forged id | STATIC PASS (must match assignable) |
| Mismatched `project_member_id` + `owner_user_id` | STATIC PASS (rejected) |
| Removed member My Work scoping | STATIC PASS (membership-first) |
| Reopen detail shows persisted assignee | **STATIC PASS — LIVE REQUIRED** (ASSIGNEE-01) |

---

## Dependencies

### Defects confirmed

1. **REL-01 / REL-02** — Single-quoted SQL contained literal `\n` → prepare fail → relationship list/enrich/blocker gate broken.  
2. **REL-04** — Insert then reload could leave orphan edge if reload failed.

### Root cause

PHP single-quoted `\n` is not a newline; create path not transactional around reload.

### Fix

Replaced literal `\n` with real newlines; wrap create + activity + reload in transaction.

### Already correct (static)

Self-link, cycle, duplicate edge, same-project target checks.

### Tests

| Test | Result |
|------|--------|
| Relationship SQL has zero literal `\\n` | PASS |
| Blocker gate callable without prepare error | STATIC PASS |
| WORK-DEP-01 live cycle/self/unauthorized/blocker completion/Planning | **STATIC PASS — LIVE REQUIRED** |

### Note

Moving to **Cancelled** still bypasses dependency completion gate by design (cancel ≠ complete). Documented, not changed.

---

## Teams

### Defects confirmed

1. **TEAM-TXN-01** — `begin()` broke archive/remove/assign/unlink.  
2. **TEAM-01** — createTeam non-atomic (lead upsert ignored).  
3. **TEAM-REVOKE-01** — access was source-checked, but thread member rows cleaned only lazily.

### Fix

`beginTransaction`; createTeam transactional with lead upsert failure rollback; eager `syncSourceChannelMembers` after team archive/member remove.

### Tests

| Test | Result |
|------|--------|
| TEAM-01 create/add/remove/lead/assign/archive | **STATIC PASS — LIVE REQUIRED** |
| TEAM-REVOKE-01 channel revoke + membership preserve rules | **STATIC PASS — LIVE REQUIRED** |

---

## Capacity

### Defects confirmed

1. **CAP-01 / EFFORT-01** — Invented 40h default when no row; team util forced to 0% when capacity total 0 with positive allocation.  
2. Bounds 0/40/168 and reject &lt;0/&gt;168 already correct.

### Fix

Unset capacity is `null` / status `Not set` (no invented hours). Team utilization uses 999% overload signal when allocated &gt; 0 and total capacity 0. UI copy updated.

### Intentionally unchanged

No story-point→hour conversion (SP-only items remain unestimated for hour capacity).

### Tests

| Test | Result |
|------|--------|
| 0 / 40 / 168 validation path | STATIC PASS (existing server bounds) |
| Unset ≠ 40h | STATIC PASS |
| Positive work + zero capacity → overloaded signal | STATIC PASS |
| TEAM-CAP-01 live matrix | **STATIC PASS — LIVE REQUIRED** |

---

## Permission Persistence

### Defects confirmed

1. **PERM-01/02** — `ensureProjectRoleCatalog` / `ensureErpPmsSecurityCatalog` ran on ordinary reads (lookups, settings, roles center, effective permissions, member list) and rewrote system role metadata / backfilled members / could auto-assign ERP roles.  
2. **PERM-03** — Module/project role permission replace was DELETE+INSERT without transaction.

### Fix

- Removed ensure calls from read paths.  
- Ensure remains on write paths (create project, add/update member, save roles, assign module role, save module permissions).  
- Softened project role ensure: insert-missing only; no system-role meta rewrite; no always-reseed project_owner; no member backfill on ensure.  
- Atomic transactions for module + project permission matrix saves.

### Tests

| Test | Result |
|------|--------|
| `getLookups` / `getProjectMembers` / `getEffectiveProjectPermissions` no ensure write | STATIC PASS |
| Role save commits or rolls back | STATIC PASS |
| Reload/relogin role stability | **STATIC PASS — LIVE REQUIRED** |

---

## Completion / Archive

### Defects confirmed

1. **COMPLETE-01 / ARCH-01** — soft-delete archive hid history.  
2. **COMPLETE-02** — project channels still treated `completed` as active.

### Fix

Archive status semantics + historical readability; channels exclude `completed` (and archived/cancelled); sync channel members on archive.

### Legacy soft-delete archives — CLOSED

**Inspected query patterns on `project_management_db.pm_projects` (2026-09-07 local AMPPS):**

| Condition | Count |
|-----------|------:|
| `deleted_at IS NOT NULL` | 0 |
| `status='archived' AND deleted_at IS NOT NULL` | 0 |
| `status IN ('completed','cancelled') AND deleted_at IS NOT NULL` | 0 |
| `status='archived' AND deleted_at IS NULL` | 0 |

**Distinction:** In PMS model code, `archiveProject` was the only writer of `pm_projects.deleted_at`. The old path required `completed`/`cancelled` then set `deleted_at` (status unchanged). Those rows are therefore genuine archived projects, not unrelated deletes.

**Patch:** `Databases/Patches/PMS_Legacy_Archive_Historical_Readability_Patch.sql`  
Sets matching rows to `status='archived'`, `deleted_at=NULL` (idempotent). Local DB has zero candidates (no-op). Apply on environments that still have soft-deleted archives after reviewing the patch’s preview `SELECT`.

STAT-01 / CAP-02 unchanged (accepted for v1).

### Tests

| Test | Result |
|------|--------|
| COMPLETE-01 live populated project | **STATIC PASS — LIVE REQUIRED** |
| Legacy archive row inspection | PASS (0 local rows) |
| Legacy archive repair patch present | PASS |

---

## Regression Matrix

| Test | Result | Evidence |
|------|--------|----------|
| PROJECT-01 | STATIC PASS — LIVE REQUIRED | create/update/owner/member txn paths reviewed; `beginTransaction` fixed |
| ASSIGNEE-01 | STATIC PASS — LIVE REQUIRED | `resolveProjectAssignee` AND-match + ERP/people gates |
| ASSGN-04 My Work scoping | PASS (closed) | membership-first filter in `getMyProjectWork` |
| WORK-01 | STATIC PASS — LIVE REQUIRED | lifecycle gate + existing work APIs |
| WORK-DEP-01 | STATIC PASS — LIVE REQUIRED | SQL `\n` fixed; cycle/self guards present |
| TEAM-01 | STATIC PASS — LIVE REQUIRED | txn + createTeam atomic |
| TEAM-CAP-01 | STATIC PASS — LIVE REQUIRED | no fake 40h; bounds unchanged |
| TEAM-REVOKE-01 | STATIC PASS — LIVE REQUIRED | eager channel sync + source access |
| COMPLETE-01 | STATIC PASS — LIVE REQUIRED | archive status + channel policy |
| Legacy archive DB inspect | PASS | 0 soft-deleted projects locally |
| PHP syntax (touched models + teams.php) | PASS | `php -l` clean |
| Relationship literal `\\n` count | PASS | 0 remaining |

---

## Remaining Issues

Only unresolved / deferred from this task:

1. **Live acceptance matrix** for PROJECT-01, ASSIGNEE-01, WORK-01, WORK-DEP-01, TEAM-01, TEAM-CAP-01, TEAM-REVOKE-01, COMPLETE-01 (Prompt 6).  
2. **STAT-01** — Work status transitions remain free within enabled columns (no from→to matrix); accepted for v1.  
3. **CAP-02** — Story points are not converted to hours (by design); they count as unestimated for capacity hours.  
4. **Production legacy archives** — if another environment still has `pm_projects.deleted_at IS NOT NULL`, apply `PMS_Legacy_Archive_Historical_Readability_Patch.sql` after the documented preview `SELECT` (local AMPPS already clean).

---

## Prompt 2 Final Verdict

**Prompt 2 can be accepted as CODE PASS — LIVE ACCEPTANCE PENDING.**

Follow-up items ASSGN-04 and legacy archives are **closed**.  
Do **not** begin Prompt 3 until explicitly approved.  
Accumulate remaining live verification for Prompt 6 Final Release Acceptance.
