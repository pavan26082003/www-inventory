# PMS Messages Backend Runtime Remediation

Remediation date: 2 September 2026  
Target database: project_management_db  
Target application stack: CodeIgniter 4, PHP 7.4.33-compatible source, MySQL  
Local verification runtime: PHP 8.2.31 and MySQL 8.0.46

This pass changed only the existing PMS Messages backend, storage boundary, one incremental SQL patch, one regression harness, and this report. The Messages view, shared UI assets, routes, global ERP Filters.php, and unrelated PMS modules were not modified.

## 1. Final Verdict

**READY FOR UI REFINEMENT**

The runtime blocker is removed. The live schema now matches every table and column required by the installed Messages, reminder, and scheduled-message code. Authenticated Apache traffic changed from repeated HTTP 503 responses before remediation to HTTP 200 initialization and successful DM/channel/message operations after the patch.

The implemented backend is internally consistent enough to begin Messages UI redesign and browser testing:

- initial data and unread counts load;
- DMs, Team channels, and Project channels work through the existing architecture;
- replies, mentions, edit/delete ownership, reactions, saves, pins, reminders, scheduled messages, and Work Item sharing passed the regression harness;
- the due dispatcher loads and processes both feature families;
- new message attachments are stored outside the web document root and remain controller-authorized;
- schema failures now return a structured 503 response instead of obsolete migration instructions or SQL detail.

No React, Node.js runtime, WebSocket, Redis, duplicate model, PMS-local identity, or UI redesign was introduced.

## 2. Original Failure

ProjectManagementMessagingModel::requireMessagingSchema() treated twelve tables as one required persistence surface. The live project_management_db contained the base messaging tables and both Phase 2 tables, but not:

- pm_message_reactions
- pm_message_saves
- pm_message_pins

The guard therefore threw before getInitialData() could return any conversation list. All three were genuine absences in the correct database; they were not alternate names and were not installed in another configured database.

The old failure path had two additional problems:

1. It embedded instructions to run PMS_Messaging_Enhancements_Phase1.sql and PMS_Messaging_Enhancements_Phase2.sql, but those files did not exist in the repository.
2. It used a thrown RuntimeException as the normal missing-schema readiness result, leaving the API controller to convert it into a generic 503.

Observed runtime evidence:

- Apache logged repeated GET project-management/messages/init responses with HTTP 503 and 141-byte bodies at 16:19 on 2 September 2026.
- The remediation patch was applied at approximately 16:22.
- The same authenticated endpoint then returned HTTP 200 and continued returning 200 during DM, Team, Project, thread, send, and reminder activity.

A separate Messages-only security mismatch was also confirmed: the upload controller previously stored message bytes below the public /files/users hierarchy, even though the download endpoint performed authorization. The public hierarchy could bypass the controller if a path was discovered.

## 3. Live Schema Before Fix

The pre-fix schema was inspected directly through information_schema and live table queries.

| Table | Before fix | Required columns | Relevant index state |
|---|---|---:|---|
| pm_message_threads | Present; 4 rows | 13/13 | Direct/source uniqueness and type/last indexes present |
| pm_message_thread_members | Present; 4 rows | 12/12 | Unique brand/thread/user; user/thread unread indexes present |
| pm_messages | Present; 1 row | 12/12 | Thread/created, parent, sender, deleted indexes present |
| pm_message_attachments | Present; 0 rows | 14/14 | Message and thread indexes present |
| pm_message_mentions | Present; 0 rows | 9/9 | Unique recipient mention and user/thread indexes present |
| pm_message_contexts | Present; 0 rows | 12/12 | Unique relation and entity/message/thread indexes present |
| pm_message_reactions | **Missing** | 7 expected | Missing |
| pm_message_saves | **Missing** | 6 expected | Missing |
| pm_message_pins | **Missing** | 6 expected | Missing |
| pm_message_reminders | Present; 0 rows | 15/15 | Unique user/message and due/user/thread indexes present |
| pm_scheduled_messages | Present; 0 rows | 19/19 | Due/sender/thread/sent indexes present |

The Phase 2 implementation was therefore installed coherently:

- reminder status, delivery, locking, error, timezone, and ownership columns were present;
- scheduled sender/thread/parent/body/timezone/status/delivery/attempt/locking columns were present;
- due-processing indexes matched the worker queries.

No old Phase 1/Phase 2 patch containing the missing DDL existed in the repository. A small reconciliation patch was genuinely required.

## 4. Changes Applied

### Databases/Patches/PMS_Messaging_Runtime_Remediation.sql

Created exactly the three missing tables with CREATE TABLE IF NOT EXISTS:

- pm_message_reactions
- pm_message_saves
- pm_message_pins

The patch adds:

- BIGINT unsigned primary keys;
- brand, thread, message, and ERP user reference columns expected by current code;
- uniqueness for one identical reaction per user/message/reaction key;
- uniqueness for one save per user/message;
- uniqueness for one pin per conversation/message;
- list/toggle lookup indexes used by current queries;
- thread/message foreign keys with ON DELETE CASCADE;
- InnoDB and utf8mb4_unicode_ci matching the installed messaging tables.

The patch was applied twice. The first run created the tables. The second produced only MySQL “table already exists” notes, confirming non-destructive rerun behavior.

### app/Models/ProjectManagement/ProjectManagementMessagingModel.php

- Added getMessagingReadiness(), a public non-throwing status method that inspects information_schema for the active DATABASE() connection and returns:
  - ready
  - database
  - required_table_count
  - missing_count
  - missing table/column objects
  - concise missing_keys
- Centralized the required table/column definition in messagingSchemaRequirements().
- Kept requireMessagingSchema() as an internal defensive guard, now consuming the structured status and no longer mentioning obsolete patches.
- Added messaging_schema to successful bootstrap data through the controller.
- Excluded archived and cancelled Projects from list, source lookup, membership, and channel access queries.
- Added explicit HTTP 422 metadata for invalid reminder/scheduled times.
- Added getMessageForCollaborationMutation(), requiring messages.send before a collaboration operation changes a message reference.
- On message deletion, now removes message context rows and cancels pending/failed reminders in addition to existing attachment/mention/reaction/save/pin cleanup.

### API/V1/ProjectManagement/ProjectManagementMessagesApiController.php

- Added readiness preflight to all normal messaging controller operations.
- Added the same readiness preflight to authorized attachment downloads.
- Incomplete schema now returns HTTP 503 with:
  - code: PMS_MESSAGING_SCHEMA_INCOMPLETE
  - active database
  - missing_count
  - structured missing list
  - missing_keys
- Removed obsolete Phase 14D/old patch instructions from browser-facing failure text.
- Bootstrap success now includes messaging_schema.
- Message uploads now use private storage.

### app/Services/ProjectManagement/ProjectManagementCollaborationService.php

- Exposed the canonical messaging readiness status for Collaboration API preflight.
- Changed linkMessageToWorkItem() to require the new message-mutation authorization path rather than view access alone.

### API/V1/ProjectManagement/ProjectManagementCollaborationApiController.php

- Added the same structured messaging-schema preflight used by the Messages API.
- Removed obsolete Collaboration patch instructions from browser errors.

### app/Config/PMS_Storage.php

- Added PMS_PRIVATE_STORAGE_ROOT support.
- Added a default private root that is a sibling of the document root rather than a child of it.
- The verified AMPPS local value is C:\Program Files\Ampps\pms-private-storage.

### app/Services/ProjectManagement/ProjectManagementStorageService.php

- Added private/users/{factor_user_id}/pms/messages/{thread_id}/attachments/... references.
- Added private upload, jailed resolution, and removal support.
- Added a runtime assertion that rejects a configured private root that is equal to or below the web document root.
- Preserved read compatibility for existing users/... and WRITEPATH project_management/... references.

### tests/pms/messages/run_messages_runtime_remediation.php

Added a repeatable regression harness. Product mutations are transactional and rolled back; a newly created empty DM shell is removed when applicable, and the private attachment fixture is deleted.

Final result: **22 passed, 0 failed**.

## 5. Messaging Schema Matrix

| Feature | Runtime expects | Live DB after fix | Status |
|---|---|---|---|
| Base conversations | pm_message_threads with direct/source uniqueness | Present and matched | MATCH |
| DM membership | pm_message_thread_members unique by brand/thread/user | Present and matched | MATCH |
| Team channels | thread_type=team plus live pm_teams/pm_team_members access | Present | MATCH |
| Project channels | thread_type=project plus live project owner/member and lifecycle access | Present; archived/cancelled now rejected | MATCH |
| Base messages | pm_messages with sender, parent, type, body, attachment/edit/delete timestamps | Present and matched | MATCH |
| Replies | pm_messages.parent_message_id and same-thread validation | Present | MATCH |
| Unread/read | member last_read_message_id, last_read_at, unread_count | Present | MATCH |
| Mentions | pm_message_mentions with unique recipient reference | Present | MATCH |
| Attachments | pm_message_attachments plus private storage reference | Table matched; storage path remediated | MATCH |
| PMS references | pm_message_contexts unique by message/relation/context key | Present | MATCH |
| Reactions | pm_message_reactions | Created; 7/7 columns, unique toggle key, indexes/FKs | MATCH |
| Saved messages | pm_message_saves | Created; 6/6 columns, private user uniqueness, indexes/FKs | MATCH |
| Pinned messages | pm_message_pins | Created; 6/6 columns, thread uniqueness, indexes/FKs | MATCH |
| Reminders | pm_message_reminders | Present; due/owner/status/lock/index contract matched | MATCH |
| Scheduled messages | pm_scheduled_messages | Present; sender/payload/time/status/lock/index contract matched | MATCH |

Post-fix getMessagingReadiness(true) returned:

- ready: 1
- database: project_management_db
- required_table_count: 12
- missing_count: 0
- missing: empty

## 6. API Verification

### Live Apache evidence

The existing authenticated PMS browser session produced these post-fix results in Apache access.log:

| Operation | Result |
|---|---:|
| GET project-management/messages/init | 200 |
| GET messages/users/search | 200 |
| POST messages/direct/start | 200 |
| GET messages/thread/{id} | 200 |
| POST messages/send | 200 |
| POST messages/channel/ensure for Team/Projects | 200 |
| GET messages/reminders | 200 |

The 503-to-200 transition occurred without a UI or route change.

### Controlled routed HTTP smoke

A temporary loopback-only CodeIgniter front controller established normal Factor sessions for active test identities 177 and 184. It was removed immediately after the run, and its database sessions and test rows were deleted.

| Endpoint/operation | HTTP/result |
|---|---|
| Legacy messages/init | 200, success, schema ready |
| Versioned api/v1/project-management/messages/init | 200, success |
| messages/direct/start | 200 |
| messages/send | 200 |
| messages/reaction/{id} | 200 |
| messages/save/{id} | 200 |
| messages/pin/{id} | 200 |
| messages/reminder/{id}, invalid date | 422 |
| messages/reminder/{id}, valid | 200 |
| messages/reminders/{id}/cancel | 200 |
| messages/schedule, invalid date | 422 |
| messages/schedule, valid | 200 |
| messages/scheduled/{id}/cancel | 200 |
| collaboration/context for Work Item | 200 |
| collaboration/share for Work Item | 200 |
| messages/update/{id} | 200 |
| messages/thread/{id} final retry | 200 |
| messages/read | 200 |
| messages/delete/{id} | 200 |
| messages/saved | 200 |
| messages/reminders | 200 |
| messages/scheduled | 200 |
| User 184 against a Project 1 endpoint without sufficient real permission | 403 |

php spark routes reported 55 Messages/Collaboration route entries across the legacy and versioned aliases.

The live UI remains on the existing legacy aliases; the versioned bootstrap alias was also verified successfully.

## 7. Feature Verification

The repeatable model/domain harness passed all 22 cases:

| Feature | Verification |
|---|---|
| Bootstrap | Initial direct/team/project lists and unread counts returned |
| DMs | ERP users 177 and 184 created/opened a direct conversation |
| Send | Normal message persisted |
| Replies | parent_message_id persisted; parent was required in the same thread |
| Edit | Sender succeeded; other participant was denied |
| Delete | Sender soft-delete succeeded and cleanup ran |
| Mentions | User token produced exactly one recipient mention |
| Unread/read | Recipient unread incremented and thread open cleared it |
| Team channel | Active member read/sent; non-member denied |
| Removed Team member | Live source removal immediately denied access |
| Project channel | Active member read/sent; non-member denied |
| Archived Project | Channel access denied while archived |
| Reactions | Add/count/remove passed; duplicate identical insert was rejected |
| Saved messages | Save/list/unsave passed; other user did not see private saved row |
| Pins | Pin/list/unpin passed; inaccessible user could not manipulate |
| Reminders | Invalid 422, create, reschedule, private list, cancel passed |
| Scheduled messages | Invalid 422, create, edit, cancel passed |
| Due dispatcher | One due scheduled message sent and one reminder triggered |
| Delivery integration | Scheduled delivery created a normal message and processed mention/unread logic |
| Work Item sharing | Reference persisted and canonical deep-link data returned |
| Attachments | Private file stored outside web root; participant authorized; inaccessible user denied |
| Private root | Direct HTTP request to /pms-private-storage/ returned 404 |

The transactional harness restored fixture state. After its first run, the original live counts returned to 4 threads and 1 message with zero enhancement/reminder/scheduled/context/attachment fixtures. During later verification, the real authenticated user independently created and used a DM; that user data was preserved.

## 8. Permission / IDOR Verification

### Identity and brand

- The controller continues to derive user and brand context from the authenticated Factor/ERP session and ERP access records.
- No new client-submitted sender, factor_user_id, or brand authority was added.
- The regression context uses known active ERP identities only for delivery paths that revalidate ERP access.

### Direct messages

- canAccessThread() requires an active direct thread member.
- The other active participant can read the fixture DM.
- A synthetic inaccessible identity cannot read, react, save, pin, remind, or download an attachment from the thread.

### Team channels

- Active Team member and Team lead rules remain server-side.
- A non-member was denied.
- Changing the live member status to removed immediately denied the thread; the fixture transaction restored the row.

### Project channels

- Owner/active project-member validation remains server-side.
- A non-member was denied.
- archived and cancelled status is now rejected in list, source resolution, member synchronization, and thread access.

### Message ownership and linkage

- Edit/delete remain sender-only.
- Reply parents must exist, be non-deleted, have the same brand, and belong to the same thread.
- Reaction/save/pin/reminder targets pass messageForEnhancementAction or equivalent live thread access.
- Saved/reminder/scheduled lists remain current-user scoped.
- Scheduled delivery revalidates the sender's ERP module permissions and current conversation access.

### Collaboration

- Shared entity resolution continues to recheck current domain access.
- Work Item card retrieval returned current data and a canonical PMS deep-link contract.
- linkMessageToWorkItem now requires message send/mutation authority, closing the prior view-only mutation path.

### Attachments

- Uploader identity is still resolved from the authenticated server context.
- New storage references are private/users/... and resolve only through the jailed private root.
- The configured private root is rejected if placed beneath the web root.
- getAttachment() revalidates conversation access before the controller serves bytes.
- The local private root is not mapped by Apache; direct URL probing returned 404.

## 9. Dispatcher Verification

Command:

    php spark pms:messages-dispatch-due --limit=100

Verification:

- Command registration and CI4 loading passed.
- Against an empty due queue it exited cleanly:
  - Scheduled messages: due=0, sent=0, failed=0, skipped=0
  - Message reminders: due=0, triggered=0, failed=0, skipped=0
- The transactional harness forced one scheduled row and one reminder due:
  - one scheduled message was claimed and sent;
  - sent_message_id referenced a normal pm_messages row;
  - mention/unread processing occurred at delivery;
  - one reminder notification was created;
  - both locks were cleared and statuses became sent.
- Existing stale-processing recovery, per-row lock token, access revalidation, and failure logging were preserved.

No cron, Windows Scheduled Task, systemd service, WebSocket worker, Redis worker, or Node process was created, per task scope.

## 10. PHP 7.4 Compatibility Review

All modified PHP files passed php -l under the available PHP 8.2.31 executable:

- app/Models/ProjectManagement/ProjectManagementMessagingModel.php
- API/V1/ProjectManagement/ProjectManagementMessagesApiController.php
- API/V1/ProjectManagement/ProjectManagementCollaborationApiController.php
- app/Services/ProjectManagement/ProjectManagementCollaborationService.php
- app/Services/ProjectManagement/ProjectManagementStorageService.php
- app/Config/PMS_Storage.php
- tests/pms/messages/run_messages_runtime_remediation.php

Manual PHP 7.4 review confirmed the changes use:

- ordinary typed properties/parameters supported by PHP 7.4;
- array() or compatible array syntax already used by the codebase;
- null coalescing and Throwable supported by PHP 7.4;
- no constructor property promotion;
- no union/intersection types;
- no attributes;
- no match expression;
- no nullsafe operator;
- no arrow-function dependency;
- no PHP 8-only string helpers.

An actual PHP 7.4.33 executable was not installed in this AMPPS environment, so executable 7.4 verification could not be run. This is a verification-environment limitation, not a source-level blocker found in the changes.

## 11. Remaining Gaps

No remaining gap blocks Messages UI testing.

Non-blocking operational items:

1. The due command works, but an external recurring task has not been registered. This was explicitly deferred by the task; scheduled messages/reminders require operations to invoke the command.
2. The local environment has PHP 8.2.31 only. Deployment should run the included source on a PHP 7.4.33 staging binary before release.
3. Existing legacy public storage references remain readable for backward compatibility. The live pm_message_attachments table had zero rows before remediation, so no local message file migration was required. Another environment with legacy message attachment rows should migrate those bytes to private storage and deny the old direct public path.
4. CREATE TABLE IF NOT EXISTS is intentionally scoped to the actual live absence. If another environment already has malformed same-named tables, the structured readiness response will identify missing columns; that environment would need a separately reviewed targeted ALTER rather than silently changing it here.
5. Long-term worker unification, WebSockets, polling/UI redesign, and performance pagination remain later projects and were not part of this backend runtime repair.

## 12. SQL Applied

Patch:

    Databases/Patches/PMS_Messaging_Runtime_Remediation.sql

Target:

    project_management_db

Applied:

- Yes, once for creation.
- Reapplied once to verify safe idempotent behavior.

Created:

- pm_message_reactions
- pm_message_saves
- pm_message_pins

No base table was dropped, renamed, truncated, or rebuilt. Existing thread/message IDs and rows were preserved.

## 13. Changed Files

- Databases/Patches/PMS_Messaging_Runtime_Remediation.sql
- app/Models/ProjectManagement/ProjectManagementMessagingModel.php
- API/V1/ProjectManagement/ProjectManagementMessagesApiController.php
- app/Services/ProjectManagement/ProjectManagementCollaborationService.php
- API/V1/ProjectManagement/ProjectManagementCollaborationApiController.php
- app/Config/PMS_Storage.php
- app/Services/ProjectManagement/ProjectManagementStorageService.php
- tests/pms/messages/run_messages_runtime_remediation.php
- docs/pms/PMS_MESSAGES_BACKEND_RUNTIME_REMEDIATION_REPORT.md

Not changed:

- app/Views/ProjectManagement/pages/messages.php
- ProjectManagementAssets CSS/JavaScript
- app/Config/ProjectManagementRoutes.php
- app/Config/Filters.php
- global ERP authentication/identity code

## 14. Final Recommendation

Begin the Messages UI refinement and authenticated browser testing now.

Use the repaired backend as the source of truth rather than creating new messaging services. The first UI test pass should exercise:

- bootstrap and structured failure presentation;
- DM/Team/Project navigation;
- reaction/save/pin toggles;
- reminder/scheduled dialogs;
- Work Item cards and deep links;
- private attachment upload/download;
- archived Project denial;
- narrow viewport behavior.

Before production release, register the existing dispatcher command in the planned shared ERP background scheduler, run the source on the real PHP 7.4.33 staging binary, and migrate/deny any legacy public message attachments found outside this local database.
