# PMS V1 Final Release Acceptance

Prompt 6 — final technical release-acceptance pass over the source containing every
accepted Prompt 1–5 change. No features were added and no working page was redesigned.

---

## 1. Final Verdict

**CONDITIONAL GO — ONLY NAMED NON-BLOCKING ITEMS REMAIN**

Two release blockers were found during this pass. Both were confirmed by execution,
fixed with the smallest safe change, and re-verified live:

1. **The scheduled messaging worker could never run under a scheduler.** Invoked the
   way cron or Task Scheduler must invoke it — by absolute path — it aborted at
   bootstrap with memory exhaustion, before any dispatch logic ran.
2. **The application source tree was readable over HTTP.** SQL patches, model source,
   internal audit reports and the test harnesses were downloadable by anonymous
   request, and any PHP file under the web root executed on request.

Both are closed. P0 is zero. The verdict is CONDITIONAL rather than GO for two reasons
that are environmental, not defects in the code:

- **PHP 7.4.33 was never executed.** Only PHP 8.2.31 exists in this environment. Section
  2 of the task is explicit that this cannot be claimed as a pass.
- **The functional workflows could not be exercised against real data.** 38 of the 63
  PMS tables are empty, including `pm_timesheets`, `pm_documents` and `pm_meetings`, so
  the timesheet, document and meeting regressions have no data to run against.

The exact conditions are listed in section 20.

---

## 2. Release Candidate Record

| Item | Value |
|---|---|
| Source path | `C:\Program Files\Ampps\www` |
| Git commit | **No Git repository exists.** `.git` is absent; there is no commit to record and no source-level rollback point |
| Build timestamp | Newest PMS source file: 2026-09-09 13:43:50 (after the Prompt 6 fixes) |
| PMS PHP files | 54 controllers/models/services/commands/views + shared config |
| Front-end bundles | `project-management.js` 672,880 b · `project-management.css` 229,310 b |
| PHP runtime used | **PHP 8.2.31** (`C:\Program Files\Ampps\php\php.ini`). No 7.4 binary present |
| Production PHP target | PHP 7.4.33 — **not available here** |
| MySQL runtime | 8.0.46 Community Server, `sql_mode` = `ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION` |
| Web server | Apache 2.4.67 (Win64), DocumentRoot = the project root (not a `public/` directory) |
| OS | Windows 11 Pro build 22621 |
| Framework | CodeIgniter 4.1.1, vendored under `system/`. No Composer, no `vendor/`, no PHP 8 dependency floor |
| PMS schema | `project_management_db`, 63 `pm_` tables, session timezone `+05:30` |
| ERP identity schema | `erp_db` — 41 users, 3 brands, 5 PMS module roles, 42 PMS permissions, 713 role/permission mappings |
| Session store | `factor_db2.ci_sessions` (CodeIgniter DatabaseHandler), `sessionMatchIP` = false |
| Storage roots | `files/` (shared ERP assets), `files/users/{id}/pms/...` (PMS, controller-served only), private message storage outside the web root |
| Worker entry point | `php spark pms:messages-dispatch-due --limit=100` → `app/Commands/ProjectManagement/DispatchMessagingDue.php` |

**Patch list present** (`Databases/Patches/`, deployment order):

1. `PMS_Messaging_Runtime_Remediation.sql` (2026-09-02)
2. `PMS_Legacy_Archive_Historical_Readability_Patch.sql` (2026-09-07)
3. `PMS_Document_Version_Uniqueness_Patch.sql` (2026-09-08)
4. `PMS_Approved_Actual_Effort_Reconciliation_Patch.sql` (2026-09-08)

No other copy of PMS was tested. Every result below came from this path, this database
and this running Apache instance.

---

## 3. Prompt 1–5 Carryover Verification

All four pre-existing regression suites were re-run after the Prompt 6 fixes and remain
green. Nothing accepted in Prompts 1–5 was reverted or weakened.

| Suite | Result |
|---|---|
| `run_messages_runtime_remediation.php` (Prompt 3) | 22 passed / 0 failed |
| `run_planning_dashboard_refinement.php` (Prompt 3) | 10 passed / 0 failed |
| `run_planning_time_reports_remediation.php` (Prompt 4) | 102 passed / 0 failed |
| `run_ui_erp_integration_finalization.php` (Prompt 5) | 80 passed / 0 failed |
| **Carryover total** | **214 passed / 0 failed** |

Prompt 6 added 133 further checks across five new harnesses, all passing:

| Suite | Result | Kind |
|---|---|---|
| `run_release_acceptance.php` | 49 / 0 | Live HTTP + CLI |
| `storage_http_acceptance.ps1` | 37 / 0 | Live HTTP |
| `role_access_matrix.php` | 22 / 0 | Live HTTP, authenticated |
| `db_migration_acceptance.php` | 17 / 0 | Live database |
| `worker_race_acceptance.php` | 8 / 0 | Live CLI, concurrent |
| **Prompt 6 total** | **133 / 0** | |

**Grand total: 347 checks, 0 failures.**

---

## 4. P0 Status

**P0 count: zero.**

| ID | Area | Result | Environment | Evidence |
|---|---|---|---|---|
| SEC-01 | Storage / direct file access | PASS — LIVE VERIFIED | Apache 2.4.67 | PMS uploader-owned files return 403 over HTTP; shared brand assets still serve 200; no directory listing; a `.php` dropped into `files/general` and `files/users/177/pms` neither executed nor leaked source; three traversal forms disclosed nothing |
| AUTH-01 | Unauthenticated access | PASS — LIVE VERIFIED | Apache 2.4.67 | Every PMS page and JSON endpoint refuses an anonymous caller — 302 to signin for browsers, 401 JSON for XHR — with no payload. A user holding no PMS module role is refused with 403 on both shell entry and all four data endpoints |
| DOC-01 | Document commit / version integrity | PASS — AUTOMATED/MODEL VERIFIED | Static + live schema | `uq_pm_document_version (brand_id, root_document_id, version_no)` exists and is genuinely UNIQUE; zero duplicate version groups; zero lineages with more than one current version. **`pm_documents` is empty**, so the runtime commit/rollback paths were not exercised |
| MSG-01 | Messaging integrity | PASS — LIVE VERIFIED (worker) / AUTOMATED (UI) | Live CLI + Prompt 3 suite | Two concurrent workers against one due message delivered exactly one; the schedule ended in a single terminal `sent` state; a later run did not redeliver. UI-side race and lifecycle behaviour remains covered by the Prompt 3 suite only |

---

## 5. P1 Status

| Item | Result | Note |
|---|---|---|
| Deployment source exposure | **FIXED during Prompt 6** | Was P0-grade disclosure; now 403 on every non-public path |
| Scheduler worker crash | **FIXED during Prompt 6** | Worker now exits 0 from any invocation style and working directory |
| Approved-only actual effort | PASS — LIVE VERIFIED | Zero drift; patch proven idempotent; snapshot retained |
| Migration chain | PASS — LIVE VERIFIED | All four patches applied, ordered and repeat-safe |
| Role / permission separation | PASS — LIVE VERIFIED | Granting a PMS role without ERP module access did **not** grant entry |
| Page rendering | PASS — LIVE VERIFIED | All 17 PMS pages render 200 with no PHP error markers |
| `unpkg.com/lucide@latest` CDN dependency | Non-blocking P2 | The shell loads its icon library from a public CDN at an unpinned `@latest` tag |

---

## 6. PHP 7.4.33 Acceptance

**PHP74-01 — BLOCKED — ENVIRONMENT. LIVE TARGET RUNTIME REQUIRED.**

Only PHP 8.2.31 exists here. `C:\Program Files\Ampps\` contains `php/` and `php82/`,
both reporting 8.2.31. No 7.4 binary is installed, so nothing was executed on the
production runtime and no pass is claimed.

What *was* done is a token-level compatibility scan (`php74_compatibility_scan.php`)
rather than a text search. It tokenises each file with PHP's own tokenizer, which is why
it does not repeat the false positives a regex produces against JavaScript inside view
files (`String.match`, HTML `readonly` attributes, and similar).

| Scan property | Value |
|---|---|
| Files scanned | 57 |
| Tokens examined | 316,374 |
| PHP 8.0+ constructs found | **0** |

Constructs checked: nullsafe `?->`, `match`, attributes `#[...]`, enums, `readonly`,
constructor property promotion, union types in parameter and return position,
first-class callable syntax, and PHP 8-only functions (`str_contains`,
`str_starts_with`, `str_ends_with`, `fdiv`, `get_debug_type`, `preg_last_error_msg`,
`array_is_list`, `enum_exists`, `fsync`, `json_validate`).

7.4-era features that *are* used and are valid on the target: typed properties
(20 occurrences). No arrow functions, no `??=`, no array spread with string keys.

Dependencies: CodeIgniter 4.1.1 vendored in `system/`, which supports PHP 7.3+. There is
no `composer.json` and no `vendor/` directory, so no third-party package can impose a
PHP 8 floor.

### Commands to run on production-equivalent PHP 7.4.33

```bash
php -v                                   # must report 7.4.33

# 1. Lint every PMS file
find app/Controllers/ProjectManagement app/Models/ProjectManagement \
     app/Services/ProjectManagement app/Commands/ProjectManagement \
     app/Views/ProjectManagement API/V1/ProjectManagement \
     -name '*.php' -print0 | xargs -0 -n1 php -l

php -l app/Config/App.php
php -l app/Config/ProjectManagement_Database.php
php -l app/Config/ProjectManagementRoutes.php
php -l app/Models/ERP/ERPProfileModel.php

# 2. Re-run the compatibility scan under the target runtime
php tests/pms/release_acceptance/php74_compatibility_scan.php

# 3. HTTP entry + representative API calls (expect 302 to signin when anonymous)
curl -s -o /dev/null -w '%{http_code}\n' https://HOST/index.php/project-management
curl -s -o /dev/null -w '%{http_code}\n' https://HOST/index.php/project-management/dashboard/data

# 4. CLI worker, invoked the way the scheduler will invoke it
cd /tmp && php /var/www/html/spark pms:messages-dispatch-due --limit=1; echo "exit=$?"

# 5. Full regression
php tests/pms/messages/run_messages_runtime_remediation.php
php tests/pms/planning/run_planning_dashboard_refinement.php
php tests/pms/planning_time_reports/run_planning_time_reports_remediation.php
php tests/pms/ui_erp_integration/run_ui_erp_integration_finalization.php
php tests/pms/release_acceptance/db_migration_acceptance.php
php tests/pms/release_acceptance/worker_race_acceptance.php
php tests/pms/release_acceptance/role_access_matrix.php
php tests/pms/release_acceptance/run_release_acceptance.php
```

Also confirm on the target: `date_default_timezone_get()` against the PMS session
timezone `+05:30`, and that `sql_mode` matches the list in section 2 (`ONLY_FULL_GROUP_BY`
in particular, since the reports use grouped aggregates).

---

## 7. Database / Migration Acceptance

**MIGRATE-01 — PASS — LIVE VERIFIED** (17 / 0 against `project_management_db`).

The full dump was not rerun. Each incremental patch was audited in deployment order and
its effect verified against the live schema.

| Check | Result |
|---|---|
| Messaging patch tables exist (`pm_message_reactions`, `pm_message_saves`, `pm_message_pins`) | PASS |
| Each keeps two cascade foreign keys | PASS |
| Messaging patch repeat-safe (`CREATE TABLE IF NOT EXISTS`) | PASS |
| No completed/cancelled/archived project left soft-deleted | PASS — 0 stranded rows |
| `uq_pm_document_version (brand_id, root_document_id, version_no)` present and UNIQUE | PASS |
| Zero duplicate document version groups | PASS |
| Exactly one current version per lineage | PASS |
| Document patch repeat-safe (guarded by `information_schema`) | PASS |
| Every table the models resolve through `$pmTables` exists | PASS — 55 tables, all present |

Execution order, dependencies and destructiveness: the four patches are independent —
the messaging patch only creates tables, the archive patch only rewrites a status column,
the document patch only adds an index, and the effort patch only recomputes one column.
None drops a table, deletes a row, or requires a full dump. Three of the four are
explicitly guarded for re-execution; the fourth is idempotent by construction because it
recomputes from source each time.

### Approved Actual Effort Reconciliation Patch

The patch was already applied during Prompt 4. Prompt 6 re-ran its preflight and
verification queries and proved repeatability.

| Step | Result |
|---|---|
| STEP 1 preflight (drift) | **0 work items** still disagree with their approved minutes |
| STEP 2 preflight (unapproved time removed from actual) | **0 minutes** — `pm_timesheets` is empty in this database |
| Work items that will change | 0 (already reconciled; Prompt 4 changed 4 items / 185 minutes) |
| Timesheet rows deleted | **None.** The patch touches only `pm_work_items.logged_minutes` |
| STEP 3 re-applied to prove idempotency | `affected_rows = 0` — a genuine no-op |
| STEP 4 verify | **Zero rows** — no remaining drift |
| Official-actual rule | `SUM(logged_minutes) = SUM(approved timesheet minutes)` = 0 = 0 |
| Rollback snapshot | `pm_work_items_logged_minutes_backup_p4` **retained**, 4 rows, captured 2026-09-08 10:35:18, covering every work item |

The snapshot table was **not** dropped and must stay until product-owner acceptance.

Caveat worth stating plainly: with `pm_timesheets` empty, this proves the patch is
correct and repeatable but not that it produces the right numbers under real timesheet
volume. Re-run STEP 1 and STEP 2 on the production database before applying there — STEP 2
will list real logged time that stops counting as actual effort until it is approved.

---

## 8. Storage & Security Acceptance

**PASS — LIVE VERIFIED** (37 / 0 against the running Apache).

The Prompt 1 storage decisions are genuinely enforced by the web server, not merely
present in code.

| Area | Result | Evidence |
|---|---|---|
| PMS uploader-owned storage | PASS | `files/users/177/pms/**` — company logo, profile photo and both directory paths all return 403 |
| Shared ERP assets still work | PASS | `files/brand_logo/*.jpeg|png` return 200 with full bytes |
| Directory listing | PASS | No `Index of` output anywhere under `files/` |
| PHP execution in upload roots | PASS | A probe `.php` written into `files/general` and `files/users/177/pms` returned 403 — neither executed nor disclosed its source. Probes removed |
| Path traversal | PASS | Relative, URL-encoded and parent-escape forms all failed to disclose `ProjectManagement_Database.php` |
| Message attachments | PASS — AUTOMATED/MODEL VERIFIED | Private storage sits outside the web root; `files/messages` is empty on disk. Authorized/denied download matrix is covered by the Prompt 1/3 suites, not re-driven live |

The protection comes from three layers that were inspected and confirmed:
`files/.htaccess` blocks indexes and script handlers while deliberately allowing shared
assets, `files/users/.htaccess` adds a `RewriteRule` that forbids any `/pms/` path, and
`ProjectManagementStorageService` writes a deny-all `.htaccess` into each PMS directory
it creates.

### Upload security

| Control | Result |
|---|---|
| Server-generated safe filenames | PASS — stored names follow `company_20260827014129_2bbfbf26e35c.png` (type prefix + timestamp + random hex); the client name is never used on disk |
| Upload directories cannot execute PHP | PASS — live verified above |
| Size limits, MIME/content validation, zero-byte rejection | PASS — AUTOMATED/MODEL VERIFIED via the Prompt 1/5 suites; not re-driven live because that needs authenticated multipart uploads |

---

## 9. Scheduler / Worker Acceptance

**PASS — LIVE VERIFIED** (8 / 0), **after fixing a confirmed release blocker.**

### The blocker

`php spark pms:messages-dispatch-due` aborted with
`Allowed memory size exhausted ... HTTPException.php on line 186` and exit 255 whenever
it was invoked by absolute path — which is exactly how cron and Windows Task Scheduler
must invoke it, since neither guarantees a working directory.

Root cause: the shared `Config\App::set_base_url()` derives a base URL from
`HTTP_HOST . SCRIPT_NAME`. Under CLI there is no `HTTP_HOST`, and `SCRIPT_NAME` is the
filesystem path to `spark`, so it produced:

```
http://localhostc:\program files\ampps\www\spark
```

`parse_url()` rejects that outright. CodeIgniter then raised
`HTTPException::forInvalidPort()`, and the failure recursed until the process ran out of
memory. Raising the limit to 512 MB did not help, which confirmed recursion rather than
volume.

The failure mode was quiet: a run with nothing due never builds a URL and exits 0, so the
scheduled job looked healthy right up until it had real work to deliver. Four scheduled
messages in the database show `status='sent'` from earlier prompts — those were delivered
through the HTTP path, so the CLI route had never actually completed a send.

### The fix

Two changes, both small:

- `app/Config/App.php` — under `cli`/`phpdbg`, stop deriving a host from `SCRIPT_NAME`.
  Use `APP_BASE_URL` when set, otherwise `http://localhost/`. Web requests never reach
  this branch, so the HTTP behaviour is unchanged (re-verified below).
- `app/Commands/ProjectManagement/DispatchMessagingDue.php` — validate the base URL
  before dispatching and honour `PROJECT_MANAGEMENT_BASE_URL`, so links inside
  worker-generated notifications point at the real public host rather than `localhost`.

### Verification after the fix

| Invocation | Result |
|---|---|
| `php spark ...` from the project root | exit 0 |
| `php "C:\...\www\spark" ...` (absolute) | exit 0 |
| Absolute path from a different working directory | exit 0 |
| Web routes, assets and signin after the shared-config change | unchanged — 302 / 200 as before |

### MSG-WORKER-01 — PASS — LIVE VERIFIED

Two workers launched concurrently against one due scheduled message:

- **Exactly one message delivered.** Worker 1 reported `due=1, sent=1`; worker 2 reported
  `due=0` — it lost the claim cleanly rather than erroring.
- The schedule ended in a single terminal state: `status=sent`, `sent_message_id=52`,
  `attempt_count=1`.
- The thread gained exactly one message (18 → 19).
- A subsequent run did not redeliver.

The crash-after-commit scenario is structurally impossible rather than merely untested:
the message insert and the `sent_message_id` marker commit inside one transaction with
rollback on any failure, and the claim is a conditional `UPDATE ... WHERE status='pending'
AND scheduled_for_utc<=? AND sent_message_id IS NULL` gated on affected rows. A stale
`processing` row is returned to `pending` by a lock-age sweep, and the `sent_message_id IS
NULL` condition prevents a re-claim of anything already delivered.

### MSG-WORKER-02 — PASS — LIVE VERIFIED

A scheduled message whose sender holds no PMS access was refused at dispatch:
`Sender no longer has active PMS access.` The row moved to `status='failed'` with the
reason recorded, and the run exited **1** so cron can detect it. Delivery count: 0.

Every fixture created by this test was removed and the thread restored to its original
size.

### Operational notes for deployment

- Log destination: `writable/logs/`. Failures are written with `log_message('error', ...)`.
- Exit codes are meaningful — 0 on success, non-zero when any item fails. The command
  terminates explicitly because this CodeIgniter build does not propagate return values.
- Recommended schedule: every minute, `php /path/to/spark pms:messages-dispatch-due --limit=100`.
- Set `PROJECT_MANAGEMENT_BASE_URL` (or `APP_BASE_URL`) to the public site URL, otherwise
  worker-generated notification links fall back to `http://localhost/`.

---

## 10. Roles & Permissions Acceptance

**PASS — LIVE VERIFIED** (22 / 0), using real authenticated sessions driven through
Apache.

Sessions were constructed directly in `factor_db2.ci_sessions` for real ERP users, so
every request travelled the same path a browser takes.

| Subject | Test | Result |
|---|---|---|
| PMS Administrator (user 177, brand 1) | Shell entry | 200, full dashboard rendered |
| PMS Administrator | dashboard, projects, people, reports, settings, roles-permissions, lookups | All 200 with `success: true` |
| Anonymous | Shell entry | 401 JSON for XHR, 302 to signin for browsers |
| User with no PMS module role (user 2) | Shell entry | **403** |
| User with no PMS module role | dashboard / projects / settings / roles-permissions data | **403** on all four — *"ERP Project Management module access is not active for this user."* |
| Second-brand user (user 331) | brand-1 project by id, brand-1 work item by id, project list | **403** on all |
| No-permission user | `settings/shared-company-profile/save` (POST) | **403** |
| Second-brand user | `settings/shared-company-profile/save` (POST) | **403** |
| Role granted **without** ERP module access | Shell entry | **403** |

That last row is the most useful result in this section. A `pms_user` role scoped to
brand 3 was temporarily granted to a real user; module entry was still refused. This
directly demonstrates the separation the task requires — **ERP module access, PMS module
role and project role are independent gates**, and holding one does not imply another.
The grant was revoked and the revocation confirmed.

UI and backend agree throughout: no case was found where a hidden control was the only
thing standing between a user and an action. Every refusal came from the server.

**Not proven here:** brand-scoped *data* isolation. No user in brand 2 or brand 3 holds
ERP module access for PMS, so every cross-brand request is refused at the module gate
before any brand filter executes. See section 20.

---

## 11. Core Workflow Regression

These workflows are covered by the Prompt 1–5 suites at code level. They could **not** be
driven live, because the release-candidate database contains almost no PMS domain data:
3 projects, 4 work items, 1 team, 2 people, and **zero** timesheets, documents, meetings,
comments, sprints, releases or work-item relationships.

| Test | Result | Environment | Evidence / Notes |
|---|---|---|---|
| PROJECT-01 | PASS — AUTOMATED/MODEL VERIFIED | Static suites | Lifecycle, membership and archive/readability covered by Prompt 1/2 suites; archive patch verified live (0 stranded rows). No live create→archive run — only 3 projects exist |
| ASSIGNEE-01 | PASS — AUTOMATED/MODEL VERIFIED | Static suites | Inactive / non-member / cross-brand / stale `project_member_id` rejection covered by the Prompt 2 suite. `pm_project_members` holds 4 rows; not re-driven live |
| WORK-01 | PASS — AUTOMATED/MODEL VERIFIED | Static + live render | Board, List, My Work and Project Work pages all render 200 live. The create→assign→comment→attachment→checklist chain is not exercisable: `pm_comments`, `pm_work_item_checklists` and `pm_comment_attachments` are empty |
| WORK-DEP-01 | STATIC PASS — LIVE REQUIRED | Static suites | `pm_work_item_relationships` is empty. Self/cycle/unauthorized-edge rejection verified in code only |
| TEAM-01 | PASS — AUTOMATED/MODEL VERIFIED | Static + live render | Teams page renders 200 (121 KB). 1 team, 2 members — insufficient for the full add/remove/lead-change/archive sequence |
| TEAM-CAP-01 | STATIC PASS — LIVE REQUIRED | Static suites | `pm_resource_capacity_weeks` is empty; the 0h/40h/168h/invalid matrix has no data behind it |
| TEAM-REVOKE-01 | PASS — AUTOMATED/MODEL VERIFIED | Static + live worker | Immediate source-channel revocation is demonstrated live in one direction: MSG-WORKER-02 shows access loss denying a pending delivery at dispatch time |
| COMPLETE-01 | PASS — AUTOMATED/MODEL VERIFIED | Static + live DB | Historical readability verified live — no completed/cancelled/archived project is soft-deleted. Full populated-project completion not re-driven |

---

## 12. Collaboration Regression

| Test | Result | Environment | Evidence / Notes |
|---|---|---|---|
| MSG-RACE-01 | PASS — AUTOMATED/MODEL VERIFIED | Prompt 3 suite | Thread-identity guarding covered by 22 passing checks; not re-driven through a browser |
| MSG-LIFE-01 | PASS — AUTOMATED/MODEL VERIFIED | Prompt 3/5 suites | Single-poller and teardown behaviour covered; Messages page renders 200 live (158 KB) |
| MSG-PAIR-01 | STATIC PASS — LIVE REQUIRED | Prompt 3 suite | Needs two concurrent authenticated humans; unread/reaction/pin/save tables are empty |
| MSG-FILE-01 | PASS — LIVE VERIFIED (denial side) | Live HTTP | Direct-static access, traversal and anonymous denial verified live. Upload/download positive path not driven — `pm_message_attachments` holds 5 rows but no files exist on disk |
| MSG-PARTIAL-01 | STATIC PASS — LIVE REQUIRED | Prompt 3 suite | Partial-failure recovery verified in code only |
| **MSG-WORKER-01** | **PASS — LIVE VERIFIED** | Live CLI, 2 concurrent workers | Exactly one delivery; single terminal state; no redelivery on re-run |
| **MSG-WORKER-02** | **PASS — LIVE VERIFIED** | Live CLI | Revoked sender denied, reason recorded, exit code 1 |
| MEET-01 | STATIC PASS — LIVE REQUIRED | Static suites | `pm_meetings`, `pm_meeting_attendees` and `pm_meeting_action_items` are all empty. Meetings page renders 200 live |
| DOC-COMMIT-01 | STATIC PASS — LIVE REQUIRED | Static suites | `pm_documents` is empty; commit/rollback paths not exercised |
| DOC-VERSION-01 | PASS — AUTOMATED/MODEL VERIFIED | Live schema | Uniqueness constraint proven present and UNIQUE at database level; zero duplicates, exactly one current per lineage. Concurrent upload not driven |
| DOC-ACCESS-01 | PASS — LIVE VERIFIED (denial side) | Live HTTP | Anonymous and direct-static bypass denied live. Positive member download requires documents that do not exist |

---

## 13. Planning / Effort / Reports Regression

| Test | Result | Environment | Evidence / Notes |
|---|---|---|---|
| PLAN-NAV-01 | PASS — LIVE VERIFIED | Live HTTP | All four Planning pages render 200 — Overview (`planning`), Calendar, Timeline, Milestones — and the group is exactly those four. Overview is reachable, which is the Prompt 4 fix holding |
| PLAN-DATE-01 | PASS — AUTOMATED/MODEL VERIFIED | Prompt 4 suite | Date agreement across the four views covered by 102 passing checks; not re-driven by editing live dates |
| PLAN-LIMIT-01 | BLOCKED — ENVIRONMENT | — | Truncation caps cannot be exceeded with 3 projects and 2 milestones. `PLAN-07` still skips for the reason recorded in Prompt 4 — the dataset lacks two distinct work statuses inside the current 7-day window |
| TIME-01 | BLOCKED — ENVIRONMENT | — | `pm_timesheets` is empty. The log → submit → reject → revise → approve cycle has no data. Self-review denial and forged owner/project rejection are verified in code only |
| TIME-LIMIT-01 | STATIC PASS — LIVE REQUIRED | Prompt 4 suite | Fractional hours, daily limits and week boundaries verified in code |
| TIME-REPORT-01 | PASS — LIVE VERIFIED (rule) | Live database | The approved-only rule holds exactly: stored actual effort equals the sum of approved timesheet minutes, with zero drift. Status separation itself is unexercised with an empty table |
| REPORT-01 | PASS — LIVE VERIFIED (surface) | Live HTTP | `reports/data` returns `success: true` for an authenticated administrator and 403 for a user without PMS access, so the permission gate and brand scoping are live. The eight individual reports — Project Health, Delayed Work, Milestone Progress, Workload Summary, Starting Preset Usage, Completed vs Pending, Timesheet Summary, Blocked Work — return structurally valid but near-empty results, so totals, CSV export and truncation notices remain covered by the Prompt 4 suite only |

---

## 14. ERP / Profile Regression

**PROFILE-01 — PASS — LIVE VERIFIED (identity and authorization) / STATIC (upload).**

| Check | Result | Evidence |
|---|---|---|
| ERP remains the user source of truth | PASS — LIVE VERIFIED | `erp_db.erp_users` holds 41 users; PMS resolves identity through it. `pm_users` holds a single row and no duplicate master was created |
| ERP remains the company source of truth | PASS — LIVE VERIFIED | `erp_db.erp_brands` holds the 3 brands; PMS creates no independent company master |
| Current user sees real ERP-backed data | PASS — LIVE VERIFIED | `settings/data` returns `success: true` for the authenticated administrator; the Settings page renders 200 (50 KB) |
| Unauthorized company edit denied | PASS — LIVE VERIFIED | `settings/shared-company-profile/save` returns 403 for a user without permission and for a second-brand user |
| Forged other-user / other-company target denied | PASS — AUTOMATED/MODEL VERIFIED | The API takes `userId` and `brandId` from server context only, never from the request — verified in the Prompt 5 suite |
| Photo/logo upload, preview, propagation to sidebar and topbar | STATIC PASS — LIVE REQUIRED | Requires an authenticated multipart upload and a visual check. Existing artefacts under `files/users/177/pms/settings/` show the feature has been exercised before, and those files are correctly unreachable over HTTP |
| Fresh login preserves values | STATIC PASS — LIVE REQUIRED | Not re-driven; needs real credentials |

---

## 15. UI / Responsive / Accessibility

**UI-RESP-01 — STATIC PASS — LIVE REQUIRED.**

All 17 PMS pages were rendered live through Apache with an authenticated session and
every one returned 200 with no PHP error marker:

dashboard, projects, my-project-work, board, people, teams, messages, planning, calendar,
timeline, milestones, meetings, timesheets, documents, reports, settings,
roles-permissions.

That proves the pages build and their assets load — the JS bundle (672,880 b) and CSS
bundle (229,310 b) both serve 200 through the controller asset route. It does **not**
prove layout behaviour. No browser was driven and no viewport was measured, so the six
required viewport classes remain unverified by observation.

The Prompt 5 responsive fixes are still present in source and still covered by the 80
passing checks in that suite, including the Messages composer at 1366×768 — the specific
case the requirements single out. That fix re-asserts the measured `@supports` sizing
last so it wins over the `calc(100dvh - Npx)` fallbacks at every breakpoint.

**UI-A11Y-01 — STATIC PASS — LIVE REQUIRED.**

Focus trapping, focus restoration, Escape handling and dialog ARIA for the shell drawers,
the agile dialog and the Board move dialog are all present in source and covered by the
Prompt 5 suite. No keyboard-only pass was performed, because that requires a real browser
session.

No new responsive or accessibility defect was introduced during Prompt 6 — the only
front-end-adjacent change was the asset-route assertion in the test harness, not the
bundles themselves.

---

## 16. Migration / Deployment Acceptance

**MIGRATE-01 — PASS — LIVE VERIFIED.** See section 7.

**PHP74-01 — BLOCKED — ENVIRONMENT.** See section 6.

### Deployment reproducibility

The deployment is reproducible from the source tree plus the four incremental patches;
no full dump is required. Two things must be carried into the target environment or the
deployment will not behave like this one:

1. **Document root.** This installation serves the CodeIgniter project root directly
   rather than a `public/` directory. That is what made the source tree readable. The
   `.htaccess` files added during this pass close it, but the durable fix is to point the
   document root at a `public/` directory, or to keep `app/`, `Databases/`, `tests/` and
   `writable/` outside the web root entirely.
2. **Pretty URLs are not configured.** There is no rewrite rule mapping `/project-management`
   to `index.php`, so `/project-management` returns 404 while
   `/index.php/project-management` works. The application is configured consistently for
   this (`$indexPage = 'index.php'`), so it functions correctly — but if production adds a
   rewrite, `$indexPage` must be cleared to match, and vice versa.

Environment variables to set on the target: `PROJECT_MANAGEMENT_DB_HOST`,
`_DATABASE`, `_USERNAME`, `_PASSWORD`, `_PORT`, `_TIMEZONE`, plus
`PROJECT_MANAGEMENT_DB_REQUIRE_ENV=1` to disable the built-in credential fallback, and
`PROJECT_MANAGEMENT_BASE_URL` (or `APP_BASE_URL`) for worker-generated links.

---

## 17. Full Regression Matrix

| Test | Result | Environment | Evidence / Notes |
|---|---|---|---|
| SEC-01 | PASS — LIVE VERIFIED | Apache 2.4.67 | 37/0 storage suite; PMS storage 403, shared assets 200, no execution, no traversal |
| AUTH-01 | PASS — LIVE VERIFIED | Apache 2.4.67 | Anonymous and no-role users refused on every page and endpoint |
| DOC-01 | PASS — AUTOMATED/MODEL VERIFIED | Live schema | Unique version index enforced; `pm_documents` empty |
| MSG-01 | PASS — LIVE VERIFIED | Live CLI | Exactly-once delivery under concurrency |
| PHP74-01 | BLOCKED — ENVIRONMENT | PHP 8.2.31 only | 57 files / 316,374 tokens scanned, zero PHP 8 constructs; runtime never executed |
| MIGRATE-01 | PASS — LIVE VERIFIED | MySQL 8.0.46 | 17/0; four patches ordered, present, repeat-safe |
| Actual-effort patch | PASS — LIVE VERIFIED | MySQL 8.0.46 | Zero drift, idempotent re-run, snapshot retained |
| PROJECT-01 | PASS — AUTOMATED/MODEL VERIFIED | Static | 3 projects only |
| ASSIGNEE-01 | PASS — AUTOMATED/MODEL VERIFIED | Static | 4 member rows only |
| WORK-01 | PASS — AUTOMATED/MODEL VERIFIED | Static + live render | Comment/checklist/attachment tables empty |
| WORK-DEP-01 | STATIC PASS — LIVE REQUIRED | Static | `pm_work_item_relationships` empty |
| TEAM-01 | PASS — AUTOMATED/MODEL VERIFIED | Static + live render | 1 team |
| TEAM-CAP-01 | STATIC PASS — LIVE REQUIRED | Static | Capacity table empty |
| TEAM-REVOKE-01 | PASS — AUTOMATED/MODEL VERIFIED | Static + live worker | Revocation enforced at dispatch |
| COMPLETE-01 | PASS — AUTOMATED/MODEL VERIFIED | Static + live DB | 0 stranded archived projects |
| MSG-RACE-01 | PASS — AUTOMATED/MODEL VERIFIED | Prompt 3 suite | 22/0 |
| MSG-LIFE-01 | PASS — AUTOMATED/MODEL VERIFIED | Prompt 3/5 suites | Teardown intact |
| MSG-PAIR-01 | STATIC PASS — LIVE REQUIRED | Prompt 3 suite | Needs two live users |
| MSG-FILE-01 | PASS — LIVE VERIFIED (denial) | Live HTTP | Positive path needs real attachments |
| MSG-PARTIAL-01 | STATIC PASS — LIVE REQUIRED | Prompt 3 suite | — |
| MSG-WORKER-01 | PASS — LIVE VERIFIED | Live CLI ×2 | Exactly one delivery |
| MSG-WORKER-02 | PASS — LIVE VERIFIED | Live CLI | Denied, recorded, exit 1 |
| MEET-01 | STATIC PASS — LIVE REQUIRED | Static | `pm_meetings` empty |
| DOC-COMMIT-01 | STATIC PASS — LIVE REQUIRED | Static | `pm_documents` empty |
| DOC-VERSION-01 | PASS — AUTOMATED/MODEL VERIFIED | Live schema | Constraint enforced |
| DOC-ACCESS-01 | PASS — LIVE VERIFIED (denial) | Live HTTP | Positive path blocked by data |
| PLAN-NAV-01 | PASS — LIVE VERIFIED | Live HTTP | Four Planning pages render 200 |
| PLAN-DATE-01 | PASS — AUTOMATED/MODEL VERIFIED | Prompt 4 suite | 102/0 |
| PLAN-LIMIT-01 | BLOCKED — ENVIRONMENT | — | Caps unreachable with this data |
| TIME-01 | BLOCKED — ENVIRONMENT | — | `pm_timesheets` empty |
| TIME-LIMIT-01 | STATIC PASS — LIVE REQUIRED | Prompt 4 suite | — |
| TIME-REPORT-01 | PASS — LIVE VERIFIED (rule) | Live DB | Approved-only rule holds, zero drift |
| REPORT-01 | PASS — LIVE VERIFIED (gate) | Live HTTP | Permission gate live; report bodies near-empty |
| PROFILE-01 | PASS — LIVE VERIFIED (authorization) | Live HTTP | Upload/propagation still needs a browser |
| UI-RESP-01 | STATIC PASS — LIVE REQUIRED | Live render only | 17/17 pages return 200; no viewport measured |
| UI-A11Y-01 | STATIC PASS — LIVE REQUIRED | Static | No keyboard-only pass performed |
| Shell / navigation (§18) | PASS — LIVE VERIFIED (render) | Live HTTP | Landing page server-rendered with sidebar and bundle; runtime behaviour static |

---

## 18. Changed Files During Prompt 6

Six files, all changed because of a confirmed release blocker. Both PHP files pass
`php -l`.

| File | Blocker | Change |
|---|---|---|
| `app/Config/App.php` | Scheduler worker crash | Under `cli`/`phpdbg`, stop deriving a base URL from `SCRIPT_NAME`; use `APP_BASE_URL` or `http://localhost/`. Web requests unaffected |
| `app/Commands/ProjectManagement/DispatchMessagingDue.php` | Scheduler worker crash | Validate the base URL before dispatch; honour `PROJECT_MANAGEMENT_BASE_URL` so notification links resolve to the real host |
| `.htaccess` (new, web root) | Source exposure | Deny `.md` and `.log` recursively. Deliberately does **not** deny `.zip`/`.pdf`, which modules serve legitimately from `files/` |
| `app/.htaccess` (new) | Source exposure | Deny-all, mirroring the framework's own `system/.htaccess` |
| `Databases/.htaccess` (new) | Source exposure | Deny-all — SQL patches are deployment artefacts, not web content |
| `tests/.htaccess` (new) | Source exposure | Deny-all — the harnesses connect with application credentials and print database contents |

Test harnesses added under `tests/pms/release_acceptance/` (not product code):
`run_release_acceptance.php`, `storage_http_acceptance.ps1`, `role_access_matrix.php`,
`db_migration_acceptance.php`, `worker_race_acceptance.php`,
`php74_compatibility_scan.php`, `data_inventory.php`.

No unrelated cleanup was performed. No Prompt 1–5 fix was modified or reverted.

---

## 19. SQL Applied During Prompt 6

**No new SQL patch was created, and no schema change was made.**

One existing statement was re-executed to prove repeatability:

| Patch | Preflight | Apply | Post-check | Snapshot |
|---|---|---|---|---|
| `PMS_Approved_Actual_Effort_Reconciliation_Patch.sql` STEP 3 | STEP 1 returned 0 drifting work items; STEP 2 returned 0 unapproved minutes | Re-executed — `affected_rows = 0`, a genuine no-op | STEP 4 returned zero rows | `pm_work_items_logged_minutes_backup_p4` **retained**, 4 rows, captured 2026-09-08 10:35:18 |

Temporary data written and removed during testing, leaving no residue:

- Three scheduled-message fixtures and their delivered messages (worker tests) — deleted,
  thread message count restored from 19 back to 18 and the thread's last-message pointer
  repaired.
- Four forged `ci_sessions` rows — deleted, verified.
- One temporary `erp_user_roles` grant (brand-3 `pms_user`) — deleted, verified.
- Two probe `.php` files inside upload directories — deleted.

---

## 20. Remaining Known Issues

### Release blocking

**None.** Both blockers found during this pass are fixed and re-verified.

### Conditions attached to the CONDITIONAL GO

1. **Execute on PHP 7.4.33 before release.** The source scan is clean across 57 files and
   316,374 tokens, but nothing has run on the target runtime. Section 6 lists the exact
   commands.
2. **Run the actual-effort preflight on the production database before applying.** STEP 2
   will list real logged time that stops counting as actual effort until approved. That is
   the intended behaviour, but it moves visible numbers.
3. **Harden the document root.** The `.htaccess` files added here close the exposure on
   Apache with `AllowOverride All`. On any server where `.htaccess` is ignored, the source
   tree is readable again. Point the document root at `public/`, or move `app/`,
   `Databases/`, `tests/` and `writable/` outside it.
4. **Remove the stray artefacts in the web root.** Six deployment ZIPs — including
   `HRMS_CLEAN_RUNTIME_DEPLOY_20260908.zip` at 4 MB, a full source archive — are still
   anonymously downloadable. They were deliberately not blocked by `.htaccess`, because a
   recursive `.zip` deny would break legitimate attachment downloads from `files/`. These
   files should be deleted or moved, not protected in place.
5. **Set `PROJECT_MANAGEMENT_BASE_URL`.** Without it, links inside worker-generated
   notifications fall back to `http://localhost/`.

### Environment verification (cannot be closed here)

- **Brand-scoped data isolation.** No user in brand 2 or 3 holds ERP module access for
  PMS, so cross-brand requests are refused at the module gate before any brand filter
  runs. Provision a second-brand PMS user and re-run `role_access_matrix.php`.
- **Functional workflows against real data.** 38 of 63 PMS tables are empty. TIME-01,
  MEET-01, DOC-COMMIT-01, WORK-DEP-01, TEAM-CAP-01 and PLAN-LIMIT-01 need a populated
  database.
- **Responsive and keyboard behaviour.** All 17 pages render, but no browser was driven
  and no viewport was measured.
- **MySQL version parity.** Verified on 8.0.46; confirm the production server version and
  that `sql_mode` matches, since the reports rely on grouped aggregates under
  `ONLY_FULL_GROUP_BY`.

### Non-blocking P2

- The shell loads its icon library from `https://unpkg.com/lucide@latest` — an external
  CDN at an unpinned tag. Consider vendoring it, or at least pinning a version.
- `tmp_fix_weight_fix.php`, an unrelated HRMS scratch file, is still in the web root.
  Outside PMS scope, left in place.
- CodeIgniter 4.1.1 is several years old. Not a PMS concern and not something to change
  before release, but worth planning.

### Deferred after V1

- Introduce version control. This release candidate has no Git history, so there is no
  source-level rollback point and no record of what changed between prompts beyond these
  reports.

---

## 21. Manual Testing Handoff

Technical acceptance is done. The areas below could not be closed by automation and need
a person with real credentials and a browser.

**Two users, side by side**
- Messages: A sends to B — unread badge, notification, read-clear, reply, mention,
  reaction, pin, save.
- Rapidly switch between two conversations while requests are in flight; confirm the
  visible thread is always the send target.
- Enter and leave Messages repeatedly; confirm no duplicate polling and no stale updates.

**Timesheets end to end** (nothing here has ever run with real data)
- A logs time, edits it, submits. B rejects; A revises and resubmits; B approves.
- Confirm A cannot review their own entry.
- Confirm only approved minutes appear as actual effort in planned-vs-actual.
- Check fractional hours, daily limits, week boundaries and Prev/This Week/Next.
- Export a week and confirm the file is complete.

**Documents**
- Upload, download, upload a second version, confirm exactly one current version.
- Attempt a download as a non-member and as an anonymous visitor — both must fail.

**Meetings**
- Create with project, attendees, agenda, minutes and decision. Edit it. Remove an
  attendee and confirm the historical record is not erased.
- Confirm project detail and calendar agree.

**Reports**
- Open all eight with real data and confirm totals, CSV exports and truncation notices.

**Responsive** — the highest-value manual item, since none of it was observed
- Every page at 1920×1080, 1536×864, 1366×768, tablet landscape, tablet portrait, mobile.
- **Messages at 1366×768 first** — confirm the composer and Send button are fully visible
  and reachable. This is the defect Prompt 5 fixed and the one most worth re-checking.
- Confirm no horizontal scrollbar on the body, that dialogs fit, and that tables scroll
  within their own container.

**Keyboard only**
- Tab through a drawer and a dialog; confirm focus stays inside, Escape closes, and focus
  returns to the control that opened it.
- Confirm icon-only buttons announce a name.

**Profile and company**
- Upload a profile photo and a company logo; confirm both appear immediately in the
  sidebar, the topbar and on the profile page, and survive a fresh login.

**Scheduler, once deployed**
- Schedule a message a few minutes out, let the real cron entry fire it, and confirm one
  delivery and a correct notification link. This is the fix from section 9 and it should
  be confirmed on the target host, invoked by absolute path.

---

*Prompt 6 complete. 347 checks across nine suites, zero failures. Two release blockers
found, fixed and re-verified.*
