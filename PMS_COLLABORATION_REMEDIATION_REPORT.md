# PMS Collaboration Remediation Report

**Task:** Prompt 3 — PMS Collaboration & Content Remediation (Messages → Meetings → Documents)
**Baseline:** Prompt 1 CODE PASS / Prompt 2 CODE PASS, both with live acceptance pending. All accepted Prompt 1 and Prompt 2 changes were treated as authoritative and none were reverted.
**Production target:** PHP 7.4.33
**Scope discipline:** remediation only. No new collaboration features, no redesigned pages, no new modules, no external calendar or recording integrations.

---

## Verdict

**CODE PASS — LIVE ACCEPTANCE PENDING**

Every confirmed defect in this task has a fix in place. The environment supported live verification of static-file security, the SQL constraint, the dispatch worker CLI, PHP lint and JS syntax. It did not support authenticated multi-user HTTP session testing, because this document root has no front-controller rewrite in place (`http://localhost/project-management/...` returns Apache 404 with no `.htaccess` at the root). All browser/session-dependent regression tests are therefore recorded as STATIC PASS — LIVE REQUIRED and carried forward to Prompt 6.

---

## Changed Files

| File | Change |
|---|---|
| `app/Models/ProjectManagement/ProjectManagementBaseModel.php` | Added `executeAffected()` so conditional writes can distinguish "statement ran" from "this caller won the row". |
| `app/Models/ProjectManagement/ProjectManagementMessagingModel.php` | Atomic scheduled/reminder claim with affected-rows check; transactional scheduled delivery; already-delivered short circuit; bounded retry (`MAX_DISPATCH_ATTEMPTS`); TOCTOU-safe edit/cancel; `$requireSend` now drives the reminder context; corrected worker docblock. |
| `app/Models/ProjectManagement/ProjectManagementModel.php` | Document version number allocated inside the transaction under `FOR UPDATE`; verified `root_document_id` backfill; project lifecycle rule extended to meetings and meeting action items; per-project capability flags on the meeting detail payload; attendee replacement no longer erases non-selectable historical attendees or their `attendance_status`. |
| `app/Commands/ProjectManagement/DispatchMessagingDue.php` | Per-item failures now produce a non-success exit code and stderr output instead of green text and exit 0. |
| `spark` | Propagates a command's integer return value to the process exit code. |
| `app/Views/ProjectManagement/pages/messages.php` | Page teardown (poller + global listeners); partial-send rework with attachment retry bound to the original message/thread; per-file upload isolation; visible/recoverable failed-attachment state; poller preserves in-thread search; poller starts even after a failed first load; Enter-key double-send guard. |
| `app/Views/ProjectManagement/pages/meetings.php` | Manage controls gated on the per-project capability instead of module permission only; `applyPermissionState` applied to dynamically rendered markup; load errors no longer render as "No meetings found". |
| `app/Views/ProjectManagement/pages/documents.php` | Replaced the undefined `url()` call that broke the entire document detail panel. |
| `ProjectManagementAssets/js/project-management.js` | Page teardown registry run on every page swap; `apiUrl` and `registerPageTeardown` exported; message deep link no longer opened twice. |
| `Databases/Patches/PMS_Document_Version_Uniqueness_Patch.sql` | **New.** Incremental unique-index patch (see below). |

---

## SQL Patches

**`Databases/Patches/PMS_Document_Version_Uniqueness_Patch.sql`** — one index, no data modification.

- **Why required:** document versions are rows in `pm_documents` chained by `root_document_id` + `version_no`. The existing `idx_pm_documents_root_current` covers the right columns but is **non-unique**, so nothing at the database layer rejected a duplicate `(document, version)` pair. The code fix serialises normal concurrent uploads; the constraint makes the invariant unbreakable by any other path (import, manual insert, future refactor).
- **Contents:** Step 1 preflight for duplicate `(brand_id, root_document_id, version_no)` groups; Step 2 preflight for orphaned `root_document_id IS NULL` rows; Step 3 idempotent `ALTER TABLE ... ADD UNIQUE INDEX uq_pm_document_version` guarded by an `information_schema` existence check; Step 4 verification query.
- **Preconditions:** Step 1 must return zero rows before Step 3 is applied.
- **Rollback:** `ALTER TABLE pm_documents DROP INDEX uq_pm_document_version;`
- **Applied locally:** yes. Preflight returned 0 duplicates and 0 null roots; the index now exists as `NON_UNIQUE = 0` over `(brand_id, root_document_id, version_no)`. A live insert test confirmed MySQL rejects a second `(999, 777, v4)` row with `Duplicate entry '999-777-4' for key 'pm_documents.uq_pm_document_version'`; the probe transaction was rolled back and `pm_documents` remains at 0 rows.
- **No other patch was added.** No full dump was rerun.

---

## Messages

### Working (verified against current source, unchanged)

Direct/Team/Project thread resolution, replies, mentions with the `@[name](type:id)` token format, reactions, pins, saved messages, unread counters, notification fan-out, message search, contextual PMS links, scheduled composition and follow-up reminder creation are all present and structurally sound. The Prompt 1 MSG-01 guards — `state.threadLoadGeneration`, `isCurrentThreadRequest()`, `applyThreadIfCurrent()` — are intact at every call site (`openThread`, `uploadFiles`, `silentRefreshActiveThread`, `send`, `searchThread`) and were **not** modified, only built upon.

### Defects confirmed

**MSG-LIFE-A — Every visit to Messages leaked another poller and another pair of global listeners.**
The shell swaps pages with `pageHost.innerHTML = html` and re-executes the inline script (`project-management.js`, `loadPage` / `executeInlineScripts`). There was no teardown hook anywhere in the shell. `startMessagePolling()` cleared only `state.pollTimer`, which lives in the per-mount closure, so N visits left N live 25-second intervals. `window.addEventListener('resize', ...)` and `document.addEventListener('visibilitychange', ...)` were registered per mount with anonymous handlers and never removed.

**MSG-LIFE-B — Detached instances kept marking threads read.**
Mark-read is a side effect of the thread GET: `ProjectManagementMessagingModel::getThread()` calls `markRead()`, which zeroes `unread_count`, advances `last_read_message_id`, stamps `message_mentions.read_at` and clears message notifications. Combined with MSG-LIFE-A, zombie pollers silently cleared unread badges for conversations the user had navigated away from.

**MSG-LIFE-C — A failed first load left the page permanently unpolled.**
`startMessagePolling()` was only reachable inside `loadInit(false).then(...)` with no `.catch`. One failed `messages/init` disabled polling for the life of the mount.

**MSG-LIFE-D — Message deep links loaded the thread twice.**
`maybeOpenMessageDeepLink()` in the shell and the page's own bootstrap both read `pm_message_thread_id` and both called `openThread`. The MSG-01 guard correctly discarded the losing payload, but both requests hit the server and both marked read.

**MSG-PARTIAL-A — A failed attachment produced a false "Message not sent", and the retry duplicated the text.**
`send()` chained `messages/send` into `uploadFiles()` under a single `.catch`. When an upload rejected, the user saw "Message not sent" with the text still in the composer — but the text had already been committed server-side. Pressing Send again inserted a second message. There is no idempotency key anywhere in the messaging API.

**MSG-PARTIAL-B — Failed attachment state was neither visible nor recoverable.**
`uploadFiles()` built a strictly sequential chain with no per-file error isolation, so the first rejection aborted every remaining file and discarded which ones had already succeeded. `renderFiles()` had no failed state, and there was no path to attach to an existing message.

**MSG-PARTIAL-C — The Enter key bypassed the send re-entrancy guard.**
`send()` relied on `btn.disabled`, which blocks clicks but not the keydown handler. Two fast Enter presses produced two messages.

**MSG-SEARCH-A — Background refresh silently discarded in-thread search results.**
`state.threadQuery` was written by `searchThread()` but never read. `silentRefreshActiveThread()` re-requested the thread without `q` and replaced the filtered result set within 25 seconds, while the search box still showed the query.

### Fixes

- `registerPageTeardown()` / `runPageTeardowns()` added to the shell, invoked at the top of `loadPage()` so every page swap releases the outgoing page first. Exported as `PM.registerPageTeardown`.
- `teardownMessagesPage()` in the Messages page clears the interval and both search debounce timers, removes the now-named `onWindowResize` / `onVisibilityChange` handlers, sets `state.destroyed`, and releases `window.PMSMessagesPage` only if it still owns it. Registered through the shell, with a `pagehide` fallback if the shell helper is unavailable.
- `state.destroyed` is additionally checked inside the interval callback, `silentRefreshInit()` and `silentRefreshActiveThread()`, so an in-flight callback from a torn-down instance cannot issue a thread GET and therefore cannot mark anything read.
- `loadInit()` bootstrap gained a `.catch` that still starts polling.
- `maybeOpenMessageDeepLink()` returns early when `window.PMSMessagesPage.handlesDeepLink` is set, which the page now declares.
- `send()` was restructured around the fact that the text commits first: on a successful `messages/send` the composer text and reply banner are cleared immediately (only if the field still holds exactly what was sent, so anything typed meanwhile survives), so no retry path can resend it. Attachment outcomes are then applied by `applyUploadResult()`.
- `uploadFiles(messageId, files, threadId, generation)` now catches per file and returns `{ failed, error }`. Successful files are dropped; failed ones are returned for retry.
- On partial failure the toast reads "Message sent, attachment failed" and states explicitly that the text was delivered once. The failed files stay in the composer with `is-failed` styling and an inline retry hint, and `state.pendingAttachments = { message_id, thread_id }` binds the retry to the original message.
- `send()` routes to `retryAttachments()` only when the pending marker's `thread_id` matches the active thread. In any other conversation the marker is dropped, so a retry can never attach to the wrong message. The MSG-01 generation guard still governs which thread payload is applied.
- `state.sending` guards both the click and keydown paths.
- `silentRefreshActiveThread()` re-sends the active `state.threadQuery`.

### Tests

See the Regression Matrix. `MSG-LIFE-01`, `MSG-PARTIAL-01` and `MSG-PAIR-01` are STATIC PASS — LIVE REQUIRED.

### Remaining verification

Ten enter/leave cycles with a browser performance profile to confirm one interval and zero orphaned handlers; a two-user session for unread/reply/mention/reaction/pin/save; a forced upload failure to confirm the retry attaches to the original message id.

---

## Scheduled Messages & Reminders

### Defects confirmed

**MSG-WORKER-A — Crash between the message insert and the schedule marker re-delivered on restart.**
`sendMessage()`'s insert into `pm_messages` and the `status='sent'` write were two independent autocommitted statements with no transaction. A crash in between left the row `processing`; the 600-second stale-lock reaper flipped it back to `pending` and the next run delivered the message a second time.

**MSG-WORKER-B — A delivered message could be recorded as failed.**
The `try` block spanned all of `sendMessage()`, including post-insert work (`saveMentions`, thread summary, `incrementUnread`, `markRead`, `getThread`, `getSummaryCounts`). Because `fetchAll()` throws on a result failure, a database hiccup *after* the insert wrote `status='failed'` for a message that had actually been delivered — which the user would then retry.

**MSG-WORKER-C — The claim had no affected-rows check.**
`executeStatement()` returns `true` whenever the statement ran, including when it matched zero rows. Correctness rested entirely on the follow-up token SELECT. This was not producing double delivery, but it is a trap: any refactor to `if ($this->executeStatement(...))` would silently reintroduce it.

**MSG-WORKER-D — Edit and cancel blind-wrote over a row the worker had already claimed.**
`updateScheduledMessage()` and `cancelScheduledMessage()` read the status, then issued an unconditional `UPDATE` keyed only on brand/sender/id. If the worker claimed the row in between, the edit cleared the active lock while delivery proceeded, producing a delivered message that stayed `pending` at a new time (double delivery) or one marked "cancelled" after it had been sent.

**MSG-WORKER-E — No attempt cap.**
`attempt_count` was incremented on claim and reset on edit, but never read. A row whose processing reliably killed the worker was reclaimed by the reaper on every subsequent run, forever.

**MSG-WORKER-F — The command could never signal failure.**
Exceptions were swallowed with no return value, `spark` discarded the return, and per-item failures were printed in green. Cron exit-code alerting reported success while every dispatch failed — including the schema guard, so a half-installed messaging schema produced a permanently green cron job.

**MSG-WORKER-G — `$requireSend` was dead code and the docblock overstated revalidation.**
The parameter was declared and passed `false` by the reminder path but referenced nowhere, and the docblock claimed permission revalidation that the force-granted baseline made impossible.

### Fixes

- Scheduled delivery is now wrapped in an explicit transaction: `sendMessage()` and the `status='sent'` write commit together, or both roll back. A crash anywhere in the window leaves no message and no marker, so a restart delivers exactly once. This also resolves MSG-WORKER-B, because a post-insert exception rolls back the insert rather than recording a delivered message as failed.
- The claim uses `executeAffected()` and skips the row when zero rows changed. The claim predicate additionally requires `sent_message_id IS NULL`, and a claimed row that already carries a `sent_message_id` is marked `sent` and skipped rather than re-sent.
- The stale-lock reaper is split: rows below `MAX_DISPATCH_ATTEMPTS` (3) return to `pending`; rows at or above the cap are parked as `failed` with "Dispatch attempt limit reached. Review and reschedule." A poison row can no longer loop indefinitely.
- Edit and cancel are now single conditional statements — `... WHERE ... AND status IN ('pending','failed') AND sent_message_id IS NULL` — with an affected-rows check. Losing the race returns the existing "already being delivered" message instead of corrupting the row.
- Reminder claims use the same affected-rows check.
- `$requireSend` now controls whether `project_management.messages.send` is added to the reconstructed baseline, so the reminder path genuinely runs view-only. The docblock was rewritten to state exactly what is revalidated.
- `DispatchMessagingDue` prints failing lines through `CLI::error()` (stderr), logs a summary at error level, and terminates with `EXIT_ERROR`. `spark` now propagates an integer return value; because this CodeIgniter build does not carry a command's return value to the process exit code, the command also exits explicitly, with the return kept for builds that do.

### Access revalidation at dispatch (verified, no change needed)

`buildBackgroundMessagingContext()` re-reads the ERP user with `status='active'`, brand access with `access_status='active'`, and `erp_user_module_access` for `project_management` with `access_status='active'`. Thread membership is rechecked inside `sendMessage()` via `canAccessThread()`, which for direct threads requires `member_status='active'` and for Team/Project threads re-runs the live membership SQL and re-syncs channel members. A revoked Team or Project member's scheduled message is therefore not delivered.

Messaging itself remains a module-level capability (`canSend()` is `hasActivePmsAccess()`), which matches both the web request path and the Prompt 3 rule that "Messages remain available to all active PMS users, but Team/Project conversations remain membership-scoped". The worker was not made stricter than the interactive path.

### Reminders fire once (verified)

Reminder dedupe relies on `pm_notifications` uniqueness over `(brand_id, recipient_user_id, source_key)`, with the worker using the stable key `message_reminder:{id}:{sha1(remind_at_utc)}`. **Live DB check:** `uq_pm_notification_source_recipient` exists on `pm_notifications` as a real UNIQUE index over exactly those three columns, so the check-then-insert is backed by a constraint and concurrent creators cannot both insert. Combined with the atomic reminder claim, a reminder fires exactly once.

### Timezone handling (verified)

Scheduling math is correct end to end: the browser sends an IANA zone, `localDateTimeToUtc()` converts through `DateTimeImmutable` with `setTimezone('UTC')`, future-time validation uses `strtotime($utc . ' UTC')`, and every due comparison is `gmdate()` against a `*_utc` column, which is timezone-independent and DST-safe. No change was required.

### Tests

`php spark pms:messages-dispatch-due --limit=5` was executed live: clean run, both counters at zero, process exit code 0. Failure-path exit code is STATIC PASS — the code path is explicit but was not exercised against a genuinely failing row.

### Remaining verification

Two concurrent workers against one due schedule; a forced kill between the message insert and the marker; a live revocation before the due time; and a deliberately failing row to observe the non-zero exit code in the scheduler.

---

## Message Security & Attachments

No Prompt 1 protection was weakened. The following were verified **live** against the running Apache instance using a temporary probe tree, which was removed afterwards:

| Check | Result |
|---|---|
| Direct static URL to a PMS path (`/files/users/9999/pms/documents/p3probe.txt`) | **403 Forbidden** — live PASS |
| PMS directory listing (`/files/users/9999/pms/`) | **403 Forbidden** — live PASS |
| Encoded traversal out of a PMS path into a sibling module | **404**, no bytes served — live PASS |
| Shared ERP asset outside `/pms` (`/files/users/9999/hrms/p3probe.txt`) | **200 OK** — the Prompt 1 SEC-01 narrowing still serves legitimate shared assets |

`files/users/.htaccess` was re-read and confirmed unchanged: `Options -Indexes`, `RewriteRule (^|/)pms(/|$) - [F,L]`, script-handler removal, and an explicit note that the whole `/files/users` tree must not be denied. Private message attachments continue to be written through `storePrivateUploadedFile()` outside the web root.

Authorization for the attachment controller (anonymous, other-brand, non-thread-member, removed Team member, removed project member) was verified by code path only. `downloadMessageAttachment` requires an authenticated PMS session and resolves the attachment through the thread-membership check before streaming. Storage-path resolution rejects `..` and then enforces a `realpath()` prefix match against the jailed root, which is why the encoded-traversal probe above could not escape.

**Remaining verification:** authenticated negative tests for each denial class, plus MIME/size/zero-byte upload validation, require a working session and are deferred.

---

## Meetings

### Working (verified, no change)

Server-side authorization is correct throughout: every mutation calls `canProject($context, $projectId, 'meetings.manage')`, reads are scoped by `getReadableProjectIds()`, and removed members drop out because project scoping requires `pm.status = 'active'`. `validateMeetingAttendeeMemberIds()` correctly rejects any attendee who is not an active project member and fails the whole request rather than silently dropping one. `convertMeetingActionToWorkItem()` is idempotent, refuses done/cancelled actions, requires `work_items.create`, derives the initial status from the board's first column, and stamps `type_fields.source = 'meeting_action'` with `meeting_id` / `meeting_action_id`. `refreshMeetingFollowUpStatus()` correctly toggles `completed` ↔ `follow_up_due`. Calendar linkage works in both directions (`pm_meeting_id` and `pm_meeting_action_id` deep links open the detail drawer and highlight the action row). The project select **is** already disabled when editing (`hydrateMeetingProjectSelect(..., lockProject = !!meeting.id)`), so the "project cannot be changed" rule is enforced in the UI as well as the backend.

### Defects confirmed

**MEET-A — Meetings did not honour the project lifecycle rule, producing a dead-end workflow.**
Prompt 2's `projectLifecycleWorkMutationBlock()` was applied only at the three work-item call sites. On a completed, cancelled or archived project a user could still create a meeting, add action items and see the Convert button — but conversion called `createWorkItem()`, which hit the block and returned a message about work items. Users could accumulate follow-up work that could never be converted.

**MEET-B — Editing a meeting silently deleted attendees the picker could not represent.**
`pm_meeting_attendees` stores `user_id` and `display_name` but not `project_member_id`, so the edit drawer reverse-maps attendees onto current project members. Attendees stored with `user_id = NULL`, or belonging to someone since removed from the project, matched nothing and were dropped from the preselected list. Because the client always sends `attendee_member_ids`, `replaceMeetingAttendees()` always ran its delete-and-reinsert, so fixing a typo in the minutes permanently destroyed those attendee records. The same reinsert also reset every `attendance_status` to `invited`.

**MEET-C — The Meetings page offered project-privileged controls to users who lack the project role.**
`applyPermissionState()` gates on the **module** permission `project_management.meetings.manage`. A user holding that module permission but assigned a view-only role on a specific project still saw Edit Meeting, Add Action, Convert, Done and Reopen, and received a server rejection on click. `getMeetingDetail()` returned no capability flags for the page to gate on, unlike `getProjectDetail()`.

**MEET-D — Dynamically rendered meeting controls never passed through the permission filter.**
`meetings.php` renders its detail panel and action rows with `innerHTML` from its own async `loadDetail()` and never called `PM.applyPermissionState`, so even the module-level gate was unreliable on that markup.

**MEET-E — Load failures were presented as an empty register.**
On a backend error the page rendered the `calendar-x` icon under the headline "No meetings found" with the error text demoted to the subtitle, which reads as "this project has no meetings" and invites a duplicate.

### Fixes

- `projectLifecycleWorkMutationBlock()` now takes a subject noun, and a new `projectLifecycleMutationBlockById()` resolves the rule from a project id. It is applied to `createMeeting`, `updateMeeting`, `createMeetingActionItem` and `updateMeetingActionItem`, so meetings and work items agree on closed projects and the error message names the right entity. **Decision to note:** this blocks editing a meeting's minutes once a project is completed, exactly as it does for work items. If you would rather allow record-keeping on `completed` while still blocking `archived`/`cancelled`, that is a one-line change to the subject-specific call sites.
- `replaceMeetingAttendees()` now takes the selectable member list, deletes only attendee rows that the picker could actually represent, retains everyone else, and preserves each attendee's prior `attendance_status` instead of resetting it. `validateMeetingAttendeeMemberIds()` returns that list, including on the empty-selection path, so clearing all attendees also clears only selectable ones.
- `getMeetingDetail()` returns `can_manage`, `can_convert_action`, `project_locked` and `project_locked_reason`, all resolved from the per-project effective permissions and the lifecycle rule. `meetings.php` gates Add Action, Edit Meeting, Convert, Done, Reopen and action Edit on those flags, and shows the lock reason in place of the controls.
- `renderDetail()` now calls `PM.applyPermissionState` on both the detail host and the actions host.
- The empty state switches headline and icon when a load error is present.

### Tests

`MEET-01` is STATIC PASS — LIVE REQUIRED. Model, controller and route existence were verified: `meetings/data`, `meetings/(:num)`, `meetings/store`, `meetings/update/(:num)`, `meetings/action-items/store|update|convert` all resolve to existing `ProjectManagementApiController` methods, and `meeting($id)` returns the full `getMeetingDetail()` array as `data`, so the new capability flags reach the page.

### Remaining verification

A full round trip in a browser — meeting with attendees, agenda, minutes, decision, one follow-up action converted to a work item — confirming Project, Calendar and Work agree, plus an unauthorized-edit attempt from a view-only project role.

---

## Documents

### Prompt 1 behaviour preserved (verified, no change)

`documentStorageReferenceExists()` is still queried by `cleanupUncommittedDocumentUpload()` before any unlink. Both post-commit paths were re-traced after this task's edits: a throw during the `root_document_id` backfill and an enrichment failure in `createDocumentVersion` (which is wrapped in try/catch and never converted to a failure). In both cases the DB row is already committed, the existence check returns true, and the bytes are retained. No regression.

### Defects confirmed

**DOC-A — Concurrent version uploads could allocate the same version number.**
`createDocumentVersion()` computed `$nextVersion` from `$current['version_no'] + 1`, where `$current` came from a `getDocumentDetail()` call made **before** `beginTransaction()`, with no locking read. Two uploads both saw v3 and both inserted v4. The loser was silently demoted to `is_current = 0` and appeared in history as a second v4. This is worse on the production target: `getDocumentDetail()` sorts versions with `usort`, which is not a stable sort before PHP 8.0, so tied version numbers ordered arbitrarily between requests.

**DOC-B — Nothing at the database layer rejected a duplicate version.**
Confirmed against the live schema: every index on `pm_documents` other than `PRIMARY` was `NON_UNIQUE = 1`, including `idx_pm_documents_root_current`, which covers the right columns.

**DOC-C — A failed `root_document_id` backfill produced a chain that could never be superseded.**
`createDocument()` inserts v1 with `root_document_id = NULL` and backfills it in a separate, unchecked, non-transactional `UPDATE`. If that update failed, the row kept a NULL root; `createDocumentVersion()`'s `WHERE root_document_id = ?` never matches NULL, so the old row kept `is_current = 1` alongside the new one and the register showed the document twice.

**DOC-D — Selecting any document threw a `ReferenceError` (P0).**
`documents.php` called `url('documents/preview/' + id)` in `previewMarkup()`. `url()` is not defined in the page IIFE, is not on `window.ProjectManagement`, and is not a browser global. `previewMarkup()` is called unconditionally from `renderDetail()`, which is the `.then()` of `selectDocument()`, so the `ReferenceError` rejected that promise and landed in the `.catch`. Every document click produced the toast "Document unavailable" and an empty inspector: preview, metadata, download, New Version, Edit Metadata, Archive and version history were all unreachable from the Documents page.

### Fixes

- The version number is now allocated **inside** the transaction with `SELECT MAX(version_no) ... WHERE brand_id = ? AND root_document_id = ? FOR UPDATE`, immediately before the `is_current = 0` clearing update and the insert. Concurrent uploads serialise on the row lock and receive distinct sequential numbers.
- The unique index patch above makes the invariant enforceable by the schema rather than by convention.
- `createDocument()` verifies the backfill, retries once, and logs an error identifying the document if it still fails, so a broken chain is detectable instead of silent.
- `documents.php` gained a `previewUrl()` helper that delegates to `PM.apiUrl`, which is now exported by the shell. This is the same helper the shell's own download handler uses, so the base path and auth query are constructed identically.

### Exactly one current version, and failed attempts (verified, no change)

The `is_current = 0` clearing update and the new-row insert are both inside the transaction, and `insertRow()` returning `<= 0` raises before `commit()`. `pm_documents` is InnoDB (live-verified), so the rollback is real: a failed version attempt leaves the previous current version untouched. With the allocation now inside the same transaction, this holds under concurrency too.

### Download and access (verified, no change)

`downloadDocument()` and `previewDocument()` both call `requireProjectManagementAjaxLogin()` and then route through `getDocumentDetail()` → `getDocuments()` → `getReadableProjectIds()` → `getDashboardProjectScope()`, which filters on `p.brand_id = ?` and requires either a portfolio permission or `pm.status = 'active'` membership or project ownership. Cross-brand and non-member both return 404 rather than 403, which is correct — a 403 would confirm the document exists. A removed member loses access immediately because the membership predicate requires `status = 'active'`. Missing files return an explicit controlled 404. Legacy `project_management/` storage references are jailed to `WRITEPATH/uploads` with the same `realpath()` prefix check. Direct-static access to protected PMS document paths is denied at the web-server layer, verified live above.

### Tests

`DOC-VERSION-01` constraint behaviour is a **live PASS** at the database layer (duplicate insert rejected by name). Application-level concurrency and `DOC-ACCESS-01` / `DOC-COMMIT-01` are STATIC PASS — LIVE REQUIRED.

### Remaining verification

Two genuinely simultaneous version uploads through the API against one document; an authenticated download matrix; and a document click in the browser to confirm the detail panel now renders (the fix is a one-line delegation to an existing, exercised helper, but it has not been clicked).

---

## Regression Matrix

| Test | Result | Evidence | Remaining verification |
|---|---|---|---|
| MSG-LIFE-01 | STATIC PASS — LIVE REQUIRED | Exactly one `setInterval` in `messages.php`; both global listeners are named and removed in `teardownMessagesPage()`; teardown registered via `PM.registerPageTeardown` and executed at the top of `loadPage()`; `state.destroyed` short-circuits the interval callback, `silentRefreshInit()` and `silentRefreshActiveThread()`, so a detached instance issues no thread GET and therefore no mark-read. | Ten enter/leave cycles with a browser timer/listener profile. |
| MSG-PAIR-01 | NOT TESTABLE IN CURRENT ENVIRONMENT | Requires two authenticated sessions; no front-controller rewrite at this document root. | Full two-user pass on send, unread increment, correct-thread clear, reply, mention, reaction, pin, save. |
| MSG-FILE-01 | PARTIAL — LIVE PASS on static access, STATIC PASS on the rest | Live: PMS path 403, PMS directory listing 403, encoded traversal 404, shared non-PMS asset 200. Static: `downloadMessageAttachment` requires an authenticated session and resolves through thread membership; storage resolution rejects `..` then enforces a `realpath()` prefix match. | Authenticated anonymous/non-member/other-brand denials; MIME, size and zero-byte upload validation. |
| MSG-PARTIAL-01 | STATIC PASS — LIVE REQUIRED | Text is cleared on the `messages/send` success, before uploads start, so no retry path can resend it; `uploadFiles()` isolates per file and returns the failed set; failed files persist in the composer with `is-failed` styling; `state.pendingAttachments` binds the retry to `{message_id, thread_id}` and is dropped in any other thread; the toast states the text was delivered once. | Force an upload failure in a browser and retry. |
| MSG-WORKER-01 | STATIC PASS — LIVE REQUIRED | Claim is `UPDATE ... WHERE status='pending' AND sent_message_id IS NULL` with an `executeAffected()` check plus a token re-SELECT; delivery and the `status='sent'` marker share one transaction; a claimed row already carrying `sent_message_id` is marked sent and skipped. Command runs clean live with exit 0. | Two concurrent workers on one due row; kill between insert and marker, then restart. |
| MSG-WORKER-02 | PARTIAL — LIVE PASS on reminder-once, STATIC PASS on revocation | Live: `uq_pm_notification_source_recipient` confirmed as a real UNIQUE index over `(brand_id, recipient_user_id, source_key)`, so the reminder dedupe key cannot double-insert. Static: dispatch rebuilds the context from live ERP user/brand/module rows and rechecks thread membership through `canAccessThread()`; timezone math verified as UTC-only comparisons. Worker failure now writes to stderr, logs at error level and exits non-zero. | Live revocation before the due time; a deliberately failing row to observe the non-zero exit in the scheduler. |
| MEET-01 | STATIC PASS — LIVE REQUIRED | All meeting routes resolve to existing controller methods; `meeting($id)` returns the full detail array including the new capability flags; lifecycle rule now applied to meetings and action items; attendee replacement preserves non-selectable historical attendees and `attendance_status`; conversion path unchanged and still idempotent. | Full browser round trip plus an unauthorized-edit attempt from a view-only project role. |
| DOC-COMMIT-01 | STATIC PASS — LIVE REQUIRED | `documentStorageReferenceExists()` still gates `cleanupUncommittedDocumentUpload()`; both post-commit failure paths re-traced after this task's edits and both retain the bytes. | Induced pre-commit and post-commit failures against real uploads. |
| DOC-VERSION-01 | PARTIAL — LIVE PASS on the constraint, STATIC PASS on concurrency | Live: patch applied, `uq_pm_document_version` present with `NON_UNIQUE = 0`; a duplicate `(999, 777, v4)` insert was rejected by name; probe rolled back, table back to 0 rows. Static: allocation moved inside the transaction under `FOR UPDATE`; clearing update and insert share the transaction so a failure preserves the prior current version. | Two simultaneous version uploads through the API. |
| DOC-ACCESS-01 | PARTIAL — LIVE PASS on direct-static, STATIC PASS on the rest | Live: PMS document path 403, directory listing 403, traversal 404, shared ERP asset 200. Static: both endpoints require login then filter by brand and active membership; cross-brand and non-member return 404; missing file returns a controlled 404; legacy references jailed to `WRITEPATH/uploads`. | Authenticated download matrix across member, non-member and cross-brand users. |
| PHP lint | PASS | All eight touched PHP files plus `spark` report "No syntax errors detected". | — |
| PHP 8-only construct scan | PASS | Scanned the touched PHP files for nullsafe, `match`, named arguments, promotion, union/`mixed`/`never` types, non-capturing catch, `str_contains` family, enums and `readonly`. Two regex hits were manual false positives: a `(?:user|team)` alternation inside a mention regex and the word "never" inside a comment. | Exact runtime verification on PHP 7.4.33 — deferred to Prompt 6. Both local binaries report PHP 8.2.31. |
| JS syntax | PASS | `node --check` clean on `project-management.js` and on the extracted inline scripts of `messages.php`, `meetings.php` (after stripping PHP echo tags) and `documents.php`. | — |
| Duplicate listener/poller audit | PASS | One `setInterval` in the Messages page; zero anonymous global listeners remain; both are removed on teardown; teardown runs on every page swap. | Browser confirmation under MSG-LIFE-01. |
| Route / controller existence | PASS | Verified for `documents/preview`, `documents/download`, `documents/version`, all seven meeting routes, `messages/thread`, `messages/send`, `messages/attachments/upload`, `messages/attachments/download` and `messages/read`. | — |
| Worker CLI | PASS (success path) | `php spark pms:messages-dispatch-due --limit=5` runs clean and exits 0. Failure path is explicit in code but was not exercised. | A failing row to confirm the non-zero exit end to end. |

---

## Remaining Issues

Unresolved Prompt 3 items only. Everything listed in the sections above is fixed.

1. **`messages/read` is dead code.** The `POST messages/read` endpoint exists and is routed but is never called by the front end. Read state is still a side effect of the thread GET. The teardown fix stops detached instances from triggering it, so the reported symptom is resolved, but making read an explicit, cancellable action would be a cleaner design. Deliberately out of scope for remediation.
2. **Searching within a thread marks the whole thread read.** `getThread()` marks read with `focusMessageId = 0` even when a search filtered the returned messages, so a search the user never scrolled through clears all unread. Low impact; the fix touches read semantics rather than a defect in this task's scope.
3. **`storage_reference` is returned verbatim in document API payloads.** No view or script consumes it, but publishing the storage key is unnecessary. It was left in place because the model reuses the normalized row internally for downloads, so removing it safely means changing where the row is stripped. Direct-static access to those paths is already denied at the web-server layer (live-verified), so this is hardening, not an open hole. Recommended for a later pass.
4. **`.htaccess`-based deny is Apache-specific.** The PMS direct-static protection depends on `mod_rewrite` and `AllowOverride`. It is verified working on this deployment, but a move to nginx would need the equivalent location block. Deployment note for Prompt 6.
5. **Application timezone is `America/Chicago`.** `$this->now()` writes `created_at` / `updated_at` in the configured app timezone while the `*_utc` columns are UTC, so operational queries comparing the two are offset. Dispatch decisions are unaffected because every due comparison is UTC-to-UTC. This looks like an unchanged framework default rather than a deliberate choice for a UTC+05:30 deployment, and it is broader than Prompt 3, so it is raised rather than changed.
6. **Meetings register truncates at 80 rows and the documents register at 250,** with all KPIs and filters computed client-side over the truncated set. Not a correctness defect in the workflows under audit, but the counters can mislead on large projects.
7. **The meetings calendar panel is current-month-only with no navigation and caps at three meetings per day.** This may be a deliberate scope decision — the panel label does say "Current-month project meeting schedule" — so it was not changed.
8. **Live acceptance backlog.** Everything marked STATIC PASS — LIVE REQUIRED above, plus exact PHP 7.4.33 runtime verification. Both local PHP binaries report 8.2.31, so no 7.4 runtime claim is made; only static compatibility was verified.

---

## Prompt 3 Final Verdict

**Prompt 3 can be accepted as CODE PASS — LIVE ACCEPTANCE PENDING.**

All confirmed defects are closed with the smallest fix that removes the root cause. Two of them were user-visible breakage rather than edge cases: the Documents detail panel was entirely non-functional, and a failed attachment upload reported "Message not sent" for a message that had already been delivered, so the natural retry duplicated it. Two more were silent data problems: repeated navigation to Messages accumulated pollers that kept clearing other conversations' unread state, and editing a meeting's minutes permanently deleted attendees the picker could no longer represent.

Existing UI, routes and permissions are unchanged in shape. No permission was broadened — the meetings page became stricter by gating on per-project capability instead of module permission alone. Prompt 1's SEC-01 narrowing was re-verified live and is intact: PMS paths return 403 while shared ERP assets still return 200. Prompt 1's document commit semantics and MSG-01 thread guards, and Prompt 2's archive, assignee, dependency, capacity and permission fixes, were all preserved; the only Prompt 2 mechanism extended was the project lifecycle rule, which now covers meetings so the closed-project workflow is no longer a dead end.

One SQL patch was added and applied locally, with preflight, idempotency and rollback documented.

The outstanding work is verification, not code: authenticated multi-user HTTP testing was not possible in this environment, and exact PHP 7.4.33 runtime verification is deferred to Prompt 6 as instructed.

**STOP.** Prompt 4 has not been started.
